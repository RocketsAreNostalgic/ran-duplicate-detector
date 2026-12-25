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
		add_settings_field( 'ran_duplicate_detector_isolated_post_types', __( 'Search only within type', 'ran-duplicate-detector' ), array( $this, 'render_isolated_post_types' ), 'ran_duplicate_detector', 'ran_duplicate_detector_where_to_check' );

		add_settings_section( 'ran_duplicate_detector_what_to_check', __( 'What to check', 'ran-duplicate-detector' ), array( $this, 'render_what_to_check_section' ), 'ran_duplicate_detector' );
		add_settings_field( 'ran_duplicate_detector_include_drafts', __( 'Include drafts you can access', 'ran-duplicate-detector' ), array( $this, 'render_include_drafts' ), 'ran_duplicate_detector', 'ran_duplicate_detector_what_to_check' );

		add_settings_section( 'ran_duplicate_detector_publishing_safeguard', __( 'Publishing safeguard', 'ran-duplicate-detector' ), array( $this, 'render_publishing_safeguard_section' ), 'ran_duplicate_detector' );
		add_settings_field( 'ran_duplicate_detector_pre_save_guard', __( 'Require confirmation for an exact duplicate', 'ran-duplicate-detector' ), array( $this, 'render_pre_save_guard' ), 'ran_duplicate_detector', 'ran_duplicate_detector_publishing_safeguard' );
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
			'ran-duplicate-detector-settings',
			RAN_DUPLICATE_DETECTOR_URL . 'assets/dist/settings.css',
			array(),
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
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'RAN Duplicate Detector', 'ran-duplicate-detector' ); ?></h1>
			<div class="notice notice-info inline ran-duplicate-detector-settings-identity">
				<p><strong aria-hidden="true" class="ran-duplicate-detector-settings-monogram">DD</strong> <span class="screen-reader-text"><?php esc_html_e( 'RAN Duplicate Detector.', 'ran-duplicate-detector' ); ?></span> <?php esc_html_e( 'A small editorial safeguard for the moments when two titles are almost the same.', 'ran-duplicate-detector' ); ?></p>
			</div>
			<div class="ran-duplicate-detector-settings-guidance" role="note">
				<h2><?php esc_html_e( 'How it works', 'ran-duplicate-detector' ); ?></h2>
				<p><?php esc_html_e( 'Titles are checked shortly after an editor stops typing. Exact title matches can require a deliberate confirmation before saving. Possible matches are always advisory: they are a prompt to review, never a block. Editors can always choose to continue when an exact match is intentional.', 'ran-duplicate-detector' ); ?></p>
			</div>
			<form action="options.php" method="post" class="ran-duplicate-detector-settings-form">
				<?php settings_fields( 'ran_duplicate_detector' ); ?>
				<?php do_settings_sections( 'ran_duplicate_detector' ); ?>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}

	/** Renders the post-type scope introduction. */
	public function render_where_to_check_section(): void {
		echo '<p>' . esc_html__( 'Choose the post types where editors can look for existing titles.', 'ran-duplicate-detector' ) . '</p>';
	}

	/** Renders the candidate-status scope introduction. */
	public function render_what_to_check_section(): void {
		echo '<p>' . esc_html__( 'Published, scheduled, pending and private titles are always checked. Editors only see matches that they can read.', 'ran-duplicate-detector' ) . '</p>';
	}

	/** Renders the deliberate-save safeguard introduction. */
	public function render_publishing_safeguard_section(): void {
		echo '<p>' . esc_html__( 'Keep manual saves moving while adding a pause only for exact title matches.', 'ran-duplicate-detector' ) . '</p>';
	}

	/** Renders eligible post type checkboxes. */
	public function render_post_types(): void {
		$this->render_post_type_checkboxes( 'post_types', $this->get()['post_types'] );
		echo '<p class="description">' . esc_html__( 'RAN Duplicate Detector appears in the Classic Editor and Gutenberg for these post types.', 'ran-duplicate-detector' ) . '</p>';
	}

	/** Renders per-post-type isolation checkboxes. */
	public function render_isolated_post_types(): void {
		$this->render_post_type_checkboxes( 'isolated_post_types', $this->get()['isolated_post_types'] );
		echo '<p class="description">' . esc_html__( 'Selected types compare titles only with posts of the same type. Other enabled types can otherwise be compared together.', 'ran-duplicate-detector' ) . '</p>';
	}

	/** Renders the readable-drafts candidate option. */
	public function render_include_drafts(): void {
		$settings = $this->get();
		printf(
			'<label><input type="checkbox" name="%1$s[include_drafts]" value="1" %2$s> %3$s</label>',
			esc_attr( self::OPTION ),
			checked( $settings['include_drafts'], true, false ),
			esc_html__( 'Check drafts too.', 'ran-duplicate-detector' )
		);
		echo '<p class="description">' . esc_html__( 'Drafts can prevent parallel work. A draft is never shown unless the current editor can read it.', 'ran-duplicate-detector' ) . '</p>';
	}

	/** Renders the exact-match confirmation option. */
	public function render_pre_save_guard(): void {
		$settings = $this->get();
		printf(
			'<label><input type="checkbox" name="%1$s[pre_save_guard]" value="1" %2$s> %3$s</label>',
			esc_attr( self::OPTION ),
			checked( $settings['pre_save_guard'], true, false ),
			esc_html__( 'Ask editors to confirm before a deliberate save with an exact duplicate title.', 'ran-duplicate-detector' )
		);
		echo '<p class="description">' . esc_html__( 'Autosaves are never paused. Possible matches remain advisory, and editors can always continue when an exact duplicate is intentional.', 'ran-duplicate-detector' ) . '</p>';
	}

	/**
	 * Renders one configured post-type checkbox group.
	 *
	 * @param string        $key      Settings array key.
	 * @param array<string> $selected Selected post type keys.
	 */
	private function render_post_type_checkboxes( string $key, array $selected ): void {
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
