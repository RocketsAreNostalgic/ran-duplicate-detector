<?php
/**
 * Stable classic-editor control.
 *
 * @package RanDuplicateDetector
 */

declare(strict_types = 1);

namespace Ran\DuplicateDetector;

use WP_Post;


/** Renders the classic-editor duplicate-check control. */
final class ClassicEditor {
	/**
	 * Creates the classic editor integration.
	 *
	 * @param Settings $settings Plugin settings.
	 */
	public function __construct( private Settings $settings ) {}

	/** Registers WordPress hooks. */
	public function register(): void {
		add_action( 'edit_form_before_permalink', array( $this, 'render_control' ) );
	}

	/**
	 * Renders the check button and the place for its results, between the title and the permalink.
	 *
	 * The button starts hidden. The script moves it to the end of the title field and shows it.
	 *
	 * @param WP_Post $post Current post.
	 */
	public function render_control( WP_Post $post ): void {
		if ( use_block_editor_for_post_type( $post->post_type ) || ! in_array( $post->post_type, $this->settings->get()['post_types'], true ) || ! current_user_can( 'edit_post', $post->ID ) ) {
			return;
		}
		?>
		<div class="ran-duplicate-detector-classic" data-post-id="<?php echo esc_attr( (string) $post->ID ); ?>" data-post-type="<?php echo esc_attr( $post->post_type ); ?>">
			<button type="button" class="ran-duplicate-detector-button" title="<?php esc_attr_e( 'Check for duplicate titles', 'ran-duplicate-detector' ); ?>" aria-label="<?php esc_attr_e( 'Check for duplicate titles', 'ran-duplicate-detector' ); ?>" data-ran-duplicate-check hidden>D</button>
			<div data-ran-duplicate-result aria-live="polite"></div>
		</div>
		<?php
	}
}
