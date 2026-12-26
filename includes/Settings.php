<?php
/**
 * Settings and legacy-option migration.
 *
 * @package RanDuplicateDetector
 */

declare(strict_types = 1);

namespace Ran\DuplicateDetector;

/** Stores scope configuration and imports the legacy option once. */
final class Settings {
	private const OPTION = 'ran_duplicate_detector_settings';

	/** Statuses that are always checked. Drafts are added by a setting. */
	private const STATUSES = array( 'publish', 'future', 'pending', 'private' );

	/**
	 * Gets normalized settings.
	 *
	 * @return array{post_types: list<string>, isolated_post_types: list<string>, statuses: list<string>, include_drafts: bool, pre_save_guard: bool} Settings.
	 */
	public function get(): array {
		$settings = get_option( self::OPTION, array() );
		$settings = is_array( $settings ) ? $settings : array();
		$settings = wp_parse_args( $settings, self::defaults() );

		return array(
			'post_types'          => self::sanitize_post_types( $settings['post_types'] ),
			'isolated_post_types' => array_values( array_intersect( self::sanitize_post_types( $settings['isolated_post_types'] ), self::sanitize_post_types( $settings['post_types'] ) ) ),
			'statuses'            => ! empty( $settings['include_drafts'] ) ? array( ...self::STATUSES, 'draft' ) : self::STATUSES,
			'include_drafts'      => ! empty( $settings['include_drafts'] ),
			'pre_save_guard'      => ! empty( $settings['pre_save_guard'] ),
		);
	}

	/**
	 * Gets default scope settings.
	 *
	 * @return array{post_types: list<string>, isolated_post_types: list<string>, include_drafts: bool, pre_save_guard: bool} Defaults.
	 */
	public static function defaults(): array {
		return array(
			'post_types'          => array( 'post', 'page' ),
			'isolated_post_types' => array(),
			'include_drafts'      => false,
			'pre_save_guard'      => false,
		);
	}

	/**
	 * Saves the first settings for a site, importing legacy post types if it has any.
	 *
	 * Runs on activation and on admin_init, because network activation only reaches
	 * the main site. Once a site has settings, this only reads its autoloaded option.
	 */
	public static function activate(): void {
		if ( false !== get_option( self::OPTION, false ) ) {
			return;
		}

		$legacy   = get_option( 'orionrush_duplicate_detector', get_option( 'dupdetect', array() ) );
		$legacy   = is_array( $legacy ) ? $legacy : array();
		$settings = self::defaults();

		if ( isset( $legacy['post_types'] ) && is_array( $legacy['post_types'] ) ) {
			$settings['post_types'] = self::sanitize_post_types( $legacy['post_types'] );
		}
		if ( isset( $legacy['post_types_isolate'] ) && is_array( $legacy['post_types_isolate'] ) ) {
			$settings['isolated_post_types'] = self::sanitize_post_types( $legacy['post_types_isolate'] );
		}

		add_option( self::OPTION, $settings );
	}

	/** Registers settings and settings-page hooks. */
	public function register(): void {
		add_action( 'admin_init', array( self::class, 'activate' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_menu', array( $this, 'add_settings_page' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_settings_assets' ) );
		add_filter(
			'plugin_action_links_' . plugin_basename( RAN_DUPLICATE_DETECTOR_FILE ),
			array( $this, 'add_settings_link' )
		);
	}

	/**
	 * Adds a direct link to this plugin's settings page on the Plugins screen.
	 *
	 * @param array<string> $links Existing plugin action links.
	 * @return array<string> Plugin action links.
	 */
	public function add_settings_link( array $links ): array {
		$settings_link = sprintf(
			'<a href="%1$s">%2$s</a>',
			esc_url( admin_url( 'options-general.php?page=ran-duplicate-detector' ) ),
			esc_html__( 'Settings', 'ran-duplicate-detector' )
		);

		array_unshift( $links, $settings_link );

		return $links;
	}

	/** Registers the plugin option and settings fields. */
	public function register_settings(): void {
		register_setting(
			'ran_duplicate_detector',
			self::OPTION,
			array(
				'sanitize_callback' => array( $this, 'sanitize' ),
				'default'           => self::defaults(),
			)
		);

		add_settings_section( 'ran_duplicate_detector_where_to_check', __( 'Where to check', 'ran-duplicate-detector' ), array( $this, 'render_where_to_check_section' ), 'ran_duplicate_detector' );
		add_settings_field( 'ran_duplicate_detector_post_types', __( 'Post types', 'ran-duplicate-detector' ), array( $this, 'render_post_types' ), 'ran_duplicate_detector', 'ran_duplicate_detector_where_to_check' );
		add_settings_field( 'ran_duplicate_detector_isolated_post_types', __( 'Compare only with the same type', 'ran-duplicate-detector' ), array( $this, 'render_isolated_post_types' ), 'ran_duplicate_detector', 'ran_duplicate_detector_where_to_check' );

		add_settings_section( 'ran_duplicate_detector_what_to_check', __( 'What to check', 'ran-duplicate-detector' ), array( $this, 'render_what_to_check_section' ), 'ran_duplicate_detector' );
		add_settings_field( 'ran_duplicate_detector_include_drafts', __( 'Drafts', 'ran-duplicate-detector' ), array( $this, 'render_include_drafts' ), 'ran_duplicate_detector', 'ran_duplicate_detector_what_to_check' );

		add_settings_section( 'ran_duplicate_detector_publishing_safeguard', __( 'Publishing safeguard', 'ran-duplicate-detector' ), array( $this, 'render_publishing_safeguard_section' ), 'ran_duplicate_detector' );
		add_settings_field( 'ran_duplicate_detector_pre_save_guard', __( 'Exact duplicates', 'ran-duplicate-detector' ), array( $this, 'render_pre_save_guard' ), 'ran_duplicate_detector', 'ran_duplicate_detector_publishing_safeguard' );
	}

	/**
	 * Enqueues the small stylesheet used only by this plugin's Settings page.
	 *
	 * @param string $hook_suffix Current admin screen hook suffix.
	 */
	public function enqueue_settings_assets( string $hook_suffix ): void {
		if ( 'settings_page_ran-duplicate-detector' !== $hook_suffix ) {
			return;
		}

		wp_enqueue_style(
			'ran-duplicate-detector-admin-shell',
			RAN_DUPLICATE_DETECTOR_URL . 'assets/ran-admin-shell.css',
			array(),
			RAN_DUPLICATE_DETECTOR_VERSION
		);
		wp_enqueue_style(
			'ran-duplicate-detector-settings',
			RAN_DUPLICATE_DETECTOR_URL . 'assets/dist/settings.css',
			array( 'ran-duplicate-detector-admin-shell' ),
			RAN_DUPLICATE_DETECTOR_VERSION
		);
	}

	/** Adds the Settings submenu page. */
	public function add_settings_page(): void {
		add_options_page( __( 'RAN Duplicate Detector', 'ran-duplicate-detector' ), __( 'RAN Duplicate Detector', 'ran-duplicate-detector' ), 'manage_options', 'ran-duplicate-detector', array( $this, 'render_page' ) );
	}

	/** Renders the settings page for authorized administrators. */
	public function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$ran_admin_shell = array(
			'name'       => __( 'RAN Duplicate Detector', 'ran-duplicate-detector' ),
			'strapline'  => __( 'Rockets Are Nostalgic', 'ran-duplicate-detector' ),
			'logo'       => array(
				'url'    => RAN_DUPLICATE_DETECTOR_URL . 'assets/ran-duplicate-detector-mark.svg',
				'width'  => 32,
				'height' => 32,
			),
			'background' => array(
				'url'    => RAN_DUPLICATE_DETECTOR_URL . 'assets/ran-duplicate-detector-header.svg',
				'width'  => 1200,
				'height' => 112,
			),
		);

		// WordPress moves notices to this marker, so they stay above the header.
		echo '<div class="ran-admin-shell-notices"><hr class="wp-header-end"></div>';
		require RAN_DUPLICATE_DETECTOR_PATH . 'includes/generated/ran-admin-shell.php';
		?>
		<div class="wrap ran-duplicate-detector-settings">
			<form action="options.php" method="post">
				<?php settings_fields( 'ran_duplicate_detector' ); ?>
				<?php do_settings_sections( 'ran_duplicate_detector' ); ?>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}

	/** Renders the post-type scope introduction. */
	public function render_where_to_check_section(): void {
		echo '<p>' . esc_html__( 'Titles of these post types are checked as you type, in the block editor and the Classic Editor.', 'ran-duplicate-detector' ) . '</p>';
	}

	/** Renders the candidate-status scope introduction. */
	public function render_what_to_check_section(): void {
		echo '<p>' . esc_html__( 'Published, scheduled, pending and private posts are always checked. People only see matches they\'re allowed to read.', 'ran-duplicate-detector' ) . '</p>';
	}

	/** Renders the deliberate-save safeguard introduction. */
	public function render_publishing_safeguard_section(): void {
		echo '<p>' . esc_html__( 'You can still save an exact duplicate once you confirm it. Similar titles only get a warning, and autosaves aren\'t interrupted.', 'ran-duplicate-detector' ) . '</p>';
	}

	/** Renders eligible post type checkboxes. */
	public function render_post_types(): void {
		$this->render_post_type_checkboxes( 'post_types', __( 'Post types', 'ran-duplicate-detector' ), $this->get()['post_types'] );
	}

	/** Renders per-post-type isolation checkboxes. */
	public function render_isolated_post_types(): void {
		$this->render_post_type_checkboxes( 'isolated_post_types', __( 'Compare only with the same type', 'ran-duplicate-detector' ), $this->get()['isolated_post_types'], true );
		echo '<p class="description" id="ran-duplicate-detector-isolated_post_types">' . esc_html__( 'Choose a type if it uses titles from another, such as bookings named after their venue. The rest are compared with every type chosen above.', 'ran-duplicate-detector' ) . '</p>';
	}

	/** Renders the readable-drafts candidate option. */
	public function render_include_drafts(): void {
		$settings = $this->get();
		printf(
			'<label><input type="checkbox" name="%1$s[include_drafts]" value="1" %2$s> %3$s</label>',
			esc_attr( self::OPTION ),
			checked( $settings['include_drafts'], true, false ),
			esc_html__( 'Check drafts too, in case two people write the same thing', 'ran-duplicate-detector' )
		);
	}

	/** Renders the exact-match confirmation option. */
	public function render_pre_save_guard(): void {
		$settings = $this->get();
		printf(
			'<label><input type="checkbox" name="%1$s[pre_save_guard]" value="1" %2$s> %3$s</label>',
			esc_attr( self::OPTION ),
			checked( $settings['pre_save_guard'], true, false ),
			esc_html__( 'Ask for confirmation before saving a title that\'s already in use', 'ran-duplicate-detector' )
		);
	}

	/**
	 * Renders one configured post-type checkbox group.
	 *
	 * @param string        $key       Settings array key.
	 * @param string        $label     Name of the group, for screen readers.
	 * @param array<string> $selected  Selected post type keys.
	 * @param bool          $described Whether an explanation with the group's ID follows.
	 */
	private function render_post_type_checkboxes( string $key, string $label, array $selected, bool $described = false ): void {
		printf( '<fieldset%1$s><legend class="screen-reader-text">%2$s</legend>', $described ? ' aria-describedby="' . esc_attr( 'ran-duplicate-detector-' . $key ) . '"' : '', esc_html( $label ) );
		foreach ( self::eligible_post_types() as $post_type ) {
			$object = get_post_type_object( $post_type );
			if ( ! $object ) {
				continue;
			}
			printf(
				'<label><input type="checkbox" name="%1$s[%2$s][]" value="%3$s" %4$s> %5$s</label><br>',
				esc_attr( self::OPTION ),
				esc_attr( $key ),
				esc_attr( $post_type ),
				checked( in_array( $post_type, $selected, true ), true, false ),
				esc_html( $object->labels->name )
			);
		}
		echo '</fieldset>';
	}

	/**
	 * Validates submitted scope settings.
	 *
	 * @param mixed $input Submitted settings.
	 * @return array{post_types: list<string>, isolated_post_types: list<string>, include_drafts: bool, pre_save_guard: bool} Sanitized settings.
	 */
	public function sanitize( mixed $input ): array {
		$input      = is_array( $input ) ? $input : array();
		$post_types = self::sanitize_post_types( $input['post_types'] ?? array() );

		return array(
			'post_types'          => $post_types,
			'isolated_post_types' => array_values( array_intersect( self::sanitize_post_types( $input['isolated_post_types'] ?? array() ), $post_types ) ),
			'include_drafts'      => ! empty( $input['include_drafts'] ),
			'pre_save_guard'      => ! empty( $input['pre_save_guard'] ),
		);
	}

	/**
	 * Keeps only eligible post type keys.
	 *
	 * @param mixed $post_types Submitted post types.
	 * @return list<string> Eligible post type keys.
	 */
	private static function sanitize_post_types( mixed $post_types ): array {
		$eligible = self::eligible_post_types();
		$values   = is_array( $post_types ) ? array_map( 'sanitize_key', $post_types ) : array();

		return array_values( array_intersect( $eligible, $values ) );
	}

	/**
	 * Lists post types that can use duplicate checks.
	 *
	 * Includes types that only have admin screens, such as bookings, but none of
	 * WordPress's own, such as menus and patterns.
	 *
	 * @return list<string> Eligible post type keys.
	 */
	private static function eligible_post_types(): array {
		$types      = get_post_types( array( 'public' => true ), 'names' );
		$admin_only = get_post_types(
			array(
				'public'   => false,
				'show_ui'  => true,
				'_builtin' => false,
			),
			'names'
		);
		unset( $types['attachment'] );

		return array_values( array_merge( $types, array_filter( $admin_only, static fn( string $type ): bool => post_type_supports( $type, 'title' ) ) ) );
	}
}
