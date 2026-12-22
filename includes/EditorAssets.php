<?php
/**
 * Editor-only assets.
 *
 * @package RanDuplicateDetector
 */

declare(strict_types = 1);

namespace Ran\DuplicateDetector;

/** Enqueues editor-specific assets only on configured edit screens. */
final class EditorAssets {
	/**
	 * Creates the asset loader.
	 *
	 * @param Settings $settings Plugin settings.
	 */
	public function __construct( private Settings $settings ) {}

	/** Registers WordPress hooks. */
	public function register(): void {
		add_action( 'enqueue_block_editor_assets', array( $this, 'enqueue_block_editor_assets' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_classic_editor_assets' ) );
	}

	/** Enqueues Gutenberg assets for a configured post type. */
	public function enqueue_block_editor_assets(): void {
		$post_type = get_current_screen()?->post_type;
		if ( ! $post_type || ! $this->is_enabled( $post_type ) ) {
			return;
		}

		wp_enqueue_script(
			'ran-duplicate-detector-block-editor',
			RAN_DUPLICATE_DETECTOR_URL . 'assets/dist/block-editor.js',
			array( 'wp-api-fetch', 'wp-components', 'wp-data', 'wp-editor', 'wp-element', 'wp-hooks', 'wp-i18n', 'wp-plugins' ),
			RAN_DUPLICATE_DETECTOR_VERSION,
			true
		);
		wp_enqueue_style(
			'ran-duplicate-detector-block-editor',
			RAN_DUPLICATE_DETECTOR_URL . 'assets/dist/block-editor.css',
			array(),
			RAN_DUPLICATE_DETECTOR_VERSION
		);
		wp_set_script_translations( 'ran-duplicate-detector-block-editor', 'ran-duplicate-detector', RAN_DUPLICATE_DETECTOR_PATH . 'languages' );
		$this->add_config( 'ran-duplicate-detector-block-editor', $post_type );
	}

	/**
	 * Enqueues classic-editor assets for a configured post type.
	 *
	 * @param string $hook_suffix Current admin screen hook suffix.
	 */
	public function enqueue_classic_editor_assets( string $hook_suffix ): void {
		if ( ! in_array( $hook_suffix, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}
		$post_type = get_current_screen()?->post_type;
		if ( ! $post_type || ! $this->is_enabled( $post_type ) || use_block_editor_for_post_type( $post_type ) ) {
			return;
		}

		wp_enqueue_script(
			'ran-duplicate-detector-classic-editor',
			RAN_DUPLICATE_DETECTOR_URL . 'assets/dist/classic-editor.js',
			array( 'wp-api-fetch', 'wp-i18n' ),
			RAN_DUPLICATE_DETECTOR_VERSION,
			true
		);
		wp_enqueue_style( 'ran-duplicate-detector-classic-editor', RAN_DUPLICATE_DETECTOR_URL . 'assets/dist/classic-editor.css', array(), RAN_DUPLICATE_DETECTOR_VERSION );
		wp_set_script_translations( 'ran-duplicate-detector-classic-editor', 'ran-duplicate-detector', RAN_DUPLICATE_DETECTOR_PATH . 'languages' );
		$this->add_config( 'ran-duplicate-detector-classic-editor', $post_type );
	}

	/**
	 * Determines whether duplicate checking is configured for a post type.
	 *
	 * @param string $post_type Post type key.
	 * @return bool Whether the post type is selected in the settings.
	 */
	private function is_enabled( string $post_type ): bool {
		return in_array( $post_type, $this->settings->get()['post_types'], true );
	}

	/**
	 * Adds shared editor configuration before an asset executes.
	 *
	 * @param string $handle    Registered script handle.
	 * @param string $post_type Post type being edited.
	 */
	private function add_config( string $handle, string $post_type ): void {
		$settings = $this->settings->get();

		wp_add_inline_script(
			$handle,
			'window.ranDuplicateDetector = ' . wp_json_encode(
				array(
					'route'         => '/ran-duplicate-detector/v1/check',
					'overrideRoute' => '/ran-duplicate-detector/v1/override',
					'postsRoute'    => rest_get_route_for_post_type_items( $post_type ),
					'preSaveGuard'  => (bool) $settings['pre_save_guard'],
					'copy'          => array(
						'tooShort'                => __( 'A few more letters and I can check properly.', 'ran-duplicate-detector' ),
						'noMatches'               => __( 'All clear — no published title match.', 'ran-duplicate-detector' ),
						'exactMatch'              => __( 'Whoa there — an exact duplicate exists.', 'ran-duplicate-detector' ),
						'likelyMatch'             => __( 'Worth a look — this title is very similar.', 'ran-duplicate-detector' ),
						'truncated'               => __( 'Showing the first 20 possible matches.', 'ran-duplicate-detector' ),
						'emptyTitle'              => __( 'Add a title, then I can check it.', 'ran-duplicate-detector' ),
						'checkFailed'             => __( 'I couldn\'t check titles just now. Please try again.', 'ran-duplicate-detector' ),
						'checkTitle'              => __( 'Check title', 'ran-duplicate-detector' ),
						'checkForDuplicateTitles' => __( 'Check for duplicate titles', 'ran-duplicate-detector' ),
						'documentIntro'           => __( 'Find existing published titles before they are duplicated.', 'ran-duplicate-detector' ),
						'prePublishIntro'         => __( 'Check this title before publishing.', 'ran-duplicate-detector' ),
						'editorialSafeguard'      => __( 'A RAN editorial safeguard.', 'ran-duplicate-detector' ),
						'requiresConfirmation'    => __( 'Choose “Save anyway” only if this duplicate is intentional.', 'ran-duplicate-detector' ),
						'saveAnyway'              => __( 'Save anyway', 'ran-duplicate-detector' ),
						'publishAnyway'           => __( 'Publish anyway', 'ran-duplicate-detector' ),
						'goBackAndEdit'           => __( 'Go back and edit', 'ran-duplicate-detector' ),
						'checkingBeforeSave'      => __( 'Checking for exact duplicate titles before saving…', 'ran-duplicate-detector' ),
						'blockedSave'             => __( 'An exact duplicate needs your confirmation before this can be saved.', 'ran-duplicate-detector' ),
						'overrideFailed'          => __( 'I could not confirm that override. Please try again.', 'ran-duplicate-detector' ),
					),
				)
			) . ';',
			'before'
		);
	}
}
