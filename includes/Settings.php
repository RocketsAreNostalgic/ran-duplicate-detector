<?php
/**
 * Settings and legacy-option migration.
 *
 * @package RanDuplicateDetector
 */

declare(strict_types = 1);

namespace Ran\DuplicateDetector;

defined( 'ABSPATH' ) || exit;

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
			esc_url( self::page_url( 'settings' ) ),
			esc_html__( 'Settings', 'ran-duplicate-detector' )
		);

		array_unshift( $links, $settings_link );

		return $links;
	}

	/** Registers the plugin option. */
	public function register_settings(): void {
		register_setting(
			'ran_duplicate_detector',
			self::OPTION,
			array(
				'sanitize_callback' => array( $this, 'sanitize' ),
				'default'           => self::defaults(),
			)
		);
	}

	/**
	 * Enqueues the small stylesheet used only by this plugin's Settings page.
	 *
	 * @param string $hook_suffix Current admin screen hook suffix.
	 */
	public function enqueue_settings_assets( string $hook_suffix ): void {
		// The first part of the hook depends on which menu the page is in.
		if ( ! str_ends_with( $hook_suffix, '_page_ran-duplicate-detector' ) ) {
			return;
		}

		wp_enqueue_style(
			'ran-duplicate-detector-admin-shell',
			RAN_DUPLICATE_DETECTOR_URL . 'assets/ran-admin-shell.css',
			array(),
			RAN_DUPLICATE_DETECTOR_VERSION
		);
		wp_enqueue_style(
			'ran-duplicate-detector-ui',
			RAN_DUPLICATE_DETECTOR_URL . 'assets/ran-duplicate-detector-ui.css',
			array(),
			RAN_DUPLICATE_DETECTOR_VERSION
		);
		wp_enqueue_style(
			'ran-duplicate-detector-settings',
			RAN_DUPLICATE_DETECTOR_URL . 'assets/dist/settings.css',
			array( 'ran-duplicate-detector-admin-shell', 'ran-duplicate-detector-ui' ),
			RAN_DUPLICATE_DETECTOR_VERSION
		);
	}

	/** Adds the page under Settings, or under RAN Apps when there are other RAN pages. */
	public function add_settings_page(): void {
		$ran_admin_shell_menu_page = array(
			'slug'        => 'ran-duplicate-detector',
			'title'       => __( 'RAN Duplicate Detector', 'ran-duplicate-detector' ),
			'short_title' => __( 'Duplicate Detector', 'ran-duplicate-detector' ),
			'capability'  => 'manage_options',
			'callback'    => array( $this, 'render_page' ),
			'parent'      => 'options-general.php',
		);
		require RAN_DUPLICATE_DETECTOR_PATH . 'includes/generated/ran-admin-shell-menu.php';
	}

	/** Renders the settings page for authorized administrators. */
	public function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$tab             = isset( $_GET['tab'] ) && 'settings' === $_GET['tab'] ? 'settings' : 'overview'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only chooses which tab to show.
		$ran_admin_shell = array(
			'name'               => __( 'RAN Duplicate Detector', 'ran-duplicate-detector' ),
			'home_url'           => self::page_url( 'overview' ),
			'strapline'          => __( 'Rockets Are Nostalgic', 'ran-duplicate-detector' ),
			'logo'               => array(
				'url'    => RAN_DUPLICATE_DETECTOR_URL . 'assets/ran-duplicate-detector-mark.svg',
				'width'  => 32,
				'height' => 32,
			),
			'background'         => array(
				'url'    => RAN_DUPLICATE_DETECTOR_URL . 'assets/ran-duplicate-detector-header.svg',
				'width'  => 1200,
				'height' => 84,
			),
			'navigation_label'   => __( 'RAN Duplicate Detector', 'ran-duplicate-detector' ),
			'navigation_variant' => 'thick',
			'navigation'         => array(
				array(
					'label'   => __( 'Overview', 'ran-duplicate-detector' ),
					'url'     => self::page_url( 'overview' ),
					'current' => 'overview' === $tab,
				),
				array(
					'label'   => __( 'Settings', 'ran-duplicate-detector' ),
					'url'     => self::page_url( 'settings' ),
					'current' => 'settings' === $tab,
				),
			),
		);

		// WordPress moves notices to this marker, so they stay above the header.
		echo '<div class="ran-admin-shell-notices"><hr class="wp-header-end"></div>';
		require RAN_DUPLICATE_DETECTOR_PATH . 'includes/generated/ran-admin-shell.php';
		?>
		<div class="wrap ran-duplicate-detector-settings">
			<?php if ( 'overview' === $tab ) : ?>
				<?php Overview::render(); ?>
			<?php else : ?>
				<form action="options.php" method="post">
					<?php settings_fields( 'ran_duplicate_detector' ); ?>
					<section class="ran-duplicate-detector-ui-card ran-duplicate-detector-ui-box-sizing">
						<div class="ran-duplicate-detector-ui-card__content">
							<h2><?php esc_html_e( 'Post types', 'ran-duplicate-detector' ); ?></h2>
							<?php $this->render_post_types(); ?>
						</div>
					</section>
					<section class="ran-duplicate-detector-ui-card ran-duplicate-detector-ui-box-sizing">
						<div class="ran-duplicate-detector-ui-card__content">
							<h2><?php esc_html_e( 'Drafts', 'ran-duplicate-detector' ); ?></h2>
							<?php $this->render_include_drafts(); ?>
						</div>
					</section>
					<section class="ran-duplicate-detector-ui-card ran-duplicate-detector-ui-box-sizing">
						<div class="ran-duplicate-detector-ui-card__content">
							<h2><?php esc_html_e( 'Exact duplicates', 'ran-duplicate-detector' ); ?></h2>
							<?php $this->render_pre_save_guard(); ?>
						</div>
					</section>
					<?php submit_button(); ?>
				</form>
			<?php endif; ?>
			<?php
			$ran_admin_shell_footer = array(
				'name'    => __( 'Duplicate Detector', 'ran-duplicate-detector' ),
				'version' => RAN_DUPLICATE_DETECTOR_VERSION,
			);
			require RAN_DUPLICATE_DETECTOR_PATH . 'includes/generated/ran-admin-shell-footer.php';
			?>
		</div>
		<?php
	}

	/**
	 * Gets the address of one tab.
	 *
	 * @param string $tab `overview` or `settings`.
	 * @return string Unescaped URL.
	 */
	private static function page_url( string $tab ): string {
		return add_query_arg(
			array(
				'page' => 'ran-duplicate-detector',
				'tab'  => $tab,
			),
			admin_url( 'admin.php' )
		);
	}

	/** Renders the table that sets which post types are checked, and against what. */
	private function render_post_types(): void {
		$settings = $this->get();
		$columns  = array(
			'post_types'          => __( 'Check titles', 'ran-duplicate-detector' ),
			'isolated_post_types' => __( 'Compare only with the same type', 'ran-duplicate-detector' ),
		);

		echo '<p>' . esc_html__( 'Compare a type only with itself if it uses titles from another, such as bookings named after their venue. This only applies to types you check.', 'ran-duplicate-detector' ) . '</p>';
		echo '<table class="widefat striped"><thead><tr><th scope="col">' . esc_html__( 'Post type', 'ran-duplicate-detector' ) . '</th>';
		foreach ( $columns as $key => $label ) {
			printf( '<th scope="col" id="%1$s">%2$s</th>', esc_attr( 'ran-duplicate-detector-' . $key ), esc_html( $label ) );
		}
		echo '</tr></thead><tbody>';
		foreach ( self::eligible_post_types() as $post_type ) {
			$object = get_post_type_object( $post_type );
			if ( ! $object ) {
				continue;
			}
			printf( '<tr><th scope="row" id="%1$s">%2$s</th>', esc_attr( 'ran-duplicate-detector-type-' . $post_type ), esc_html( $object->labels->name ) );
			foreach ( $columns as $key => $label ) {
				printf(
					'<td><input type="checkbox" name="%1$s[%2$s][]" value="%3$s" aria-labelledby="%4$s" %5$s></td>',
					esc_attr( self::OPTION ),
					esc_attr( $key ),
					esc_attr( $post_type ),
					esc_attr( "ran-duplicate-detector-type-$post_type ran-duplicate-detector-$key" ),
					checked( in_array( $post_type, $settings[ $key ], true ), true, false )
				);
			}
			echo '</tr>';
		}
		echo '</tbody></table>';
	}

	/** Renders the readable-drafts candidate option. */
	private function render_include_drafts(): void {
		echo '<p>' . esc_html__( 'Published, scheduled, pending and private posts are always checked. People only see matches they\'re allowed to read.', 'ran-duplicate-detector' ) . '</p>';
		$this->render_checkbox( 'include_drafts', __( 'Check drafts too, in case two people write the same thing', 'ran-duplicate-detector' ) );
	}

	/** Renders the exact-match confirmation option. */
	private function render_pre_save_guard(): void {
		echo '<p>' . esc_html__( 'You can still save an exact duplicate once you confirm it. Similar titles only get a warning, and autosaves aren\'t interrupted.', 'ran-duplicate-detector' ) . '</p>';
		$this->render_checkbox( 'pre_save_guard', __( 'Ask for confirmation before saving a title that\'s already in use', 'ran-duplicate-detector' ) );
	}

	/**
	 * Renders one on/off setting.
	 *
	 * @param 'include_drafts'|'pre_save_guard' $key   Settings array key.
	 * @param string                            $label Translated label.
	 */
	private function render_checkbox( string $key, string $label ): void {
		printf(
			'<p><label><input type="checkbox" name="%1$s[%2$s]" value="1" %3$s> %4$s</label></p>',
			esc_attr( self::OPTION ),
			esc_attr( $key ),
			checked( $this->get()[ $key ], true, false ),
			esc_html( $label )
		);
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
