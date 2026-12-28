<?php
/**
 * Overview tab of the settings page.
 *
 * @package RAN_Duplicate_Detector
 */

declare(strict_types = 1);

namespace RAN\DuplicateDetector;

defined( 'ABSPATH' ) || exit;

/** Shows what the plugin does, in a recording of each editor, and where to find help. */
final class Overview {
	/** Renders the tab. The settings page checks the capability. */
	public static function render(): void {
		?>
		<div class="ran-duplicate-detector-overview">
			<section class="ran-duplicate-detector-ui-card ran-duplicate-detector-ui-box-sizing" aria-labelledby="ran-duplicate-detector-about">
				<div class="ran-duplicate-detector-ui-card__content">
					<header>
						<img src="<?php echo esc_url( RAN_DUPLICATE_DETECTOR_URL . 'assets/ran-duplicate-detector-mark.svg' ); ?>" width="48" height="48" alt="">
						<h2 id="ran-duplicate-detector-about"><?php esc_html_e( 'Find out before you publish it twice', 'ran-duplicate-detector' ); ?></h2>
					</header>
					<p><?php esc_html_e( 'RAN Duplicate Detector checks each title as you type it, and shows you anything on your site with the same title or one very like it.', 'ran-duplicate-detector' ); ?></p>
					<?php
					self::render_editor( 'block-editor', __( 'In the block editor', 'ran-duplicate-detector' ), __( 'Matches appear above your post. The D in the toolbar gets a red badge, and opens the details.', 'ran-duplicate-detector' ) );
					self::render_editor( 'classic-editor', __( 'In the Classic Editor', 'ran-duplicate-detector' ), __( 'Matches appear below the title. Choose the D to check again.', 'ran-duplicate-detector' ) );
					?>
				</div>
			</section>
			<section class="ran-duplicate-detector-ui-card ran-duplicate-detector-ui-box-sizing" aria-labelledby="ran-duplicate-detector-similar">
				<div class="ran-duplicate-detector-ui-card__content">
					<h2 id="ran-duplicate-detector-similar"><?php esc_html_e( 'What counts as similar', 'ran-duplicate-detector' ); ?></h2>
					<p><?php esc_html_e( 'Words can be in another order, spelled a little differently, or added. If both titles have numbers or dates, they have to match.', 'ran-duplicate-detector' ); ?></p>
				</div>
			</section>
			<section class="ran-duplicate-detector-ui-card ran-duplicate-detector-ui-box-sizing" aria-labelledby="ran-duplicate-detector-support">
				<div class="ran-duplicate-detector-ui-card__content">
					<h2 id="ran-duplicate-detector-support"><?php esc_html_e( 'Documentation and support', 'ran-duplicate-detector' ); ?></h2>
					<ul>
						<li><a href="https://github.com/RocketsAreNostalgic/ran-duplicate-detector#readme"><?php esc_html_e( 'Read the documentation', 'ran-duplicate-detector' ); ?></a></li>
						<li><a href="https://github.com/RocketsAreNostalgic/ran-duplicate-detector/issues"><?php esc_html_e( 'Report an issue on GitHub', 'ran-duplicate-detector' ); ?></a></li>
					</ul>
				</div>
			</section>
		</div>
		<?php
	}

	/**
	 * Renders a short, silent recording of one editor beside its description.
	 *
	 * It only plays when asked. Until then its poster is a drawing of the editor.
	 *
	 * @param string $file  File name in assets/media, without its extension.
	 * @param string $title Translated heading, which also names the recording.
	 * @param string $text  Translated description.
	 */
	private static function render_editor( string $file, string $title, string $text ): void {
		$url = RAN_DUPLICATE_DETECTOR_URL . 'assets/media/' . $file;
		printf(
			'<div><video controls muted playsinline preload="metadata" width="1200" height="676" poster="%1$s" src="%2$s" aria-labelledby="%3$s"></video><div><h3 id="%3$s">%4$s</h3><p>%5$s</p></div></div>',
			esc_url( $url . '.svg' ),
			esc_url( $url . '.webm' ),
			esc_attr( 'ran-duplicate-detector-' . $file ),
			esc_html( $title ),
			esc_html( $text )
		);
	}
}
