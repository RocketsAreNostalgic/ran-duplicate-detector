<?php
/**
 * Plugin Name: RAN - Duplicate Detector
 * Plugin URI: https://github.com/RocketsAreNostalgic/ran-duplicate-detector
 * Description: Finds exact and likely duplicate post titles in the block and classic editors.
 * x-release-please-start-version
 * Version: 0.1.0
 * x-release-please-end
 * Requires at least: 7.0
 * Requires PHP: 8.4
 * Author: Rockets Are Nostalgic
 * Author URI: https://github.com/RocketsAreNostalgic
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: ran-duplicate-detector
 * Domain Path: /languages
 * Update URI: https://github.com/RocketsAreNostalgic/ran-duplicate-detector
 *
 * @package RanDuplicateDetector
 */

declare(strict_types = 1);

namespace Ran\DuplicateDetector;

defined( 'ABSPATH' ) || exit;

define( 'RAN_DUPLICATE_DETECTOR_FILE', __FILE__ );
define( 'RAN_DUPLICATE_DETECTOR_PATH', plugin_dir_path( __FILE__ ) );
define( 'RAN_DUPLICATE_DETECTOR_URL', plugin_dir_url( __FILE__ ) );
// x-release-please-start-version.
define( 'RAN_DUPLICATE_DETECTOR_VERSION', '0.1.0' );
// x-release-please-end.

require_once RAN_DUPLICATE_DETECTOR_PATH . 'includes/Settings.php';
require_once RAN_DUPLICATE_DETECTOR_PATH . 'includes/DuplicateMatcher.php';
require_once RAN_DUPLICATE_DETECTOR_PATH . 'includes/SaveGuard.php';
require_once RAN_DUPLICATE_DETECTOR_PATH . 'includes/RestController.php';
require_once RAN_DUPLICATE_DETECTOR_PATH . 'includes/EditorAssets.php';
require_once RAN_DUPLICATE_DETECTOR_PATH . 'includes/ClassicEditor.php';
require_once RAN_DUPLICATE_DETECTOR_PATH . 'includes/Plugin.php';

register_activation_hook( __FILE__, array( Settings::class, 'activate' ) );

add_action(
	'plugins_loaded',
	static function (): void {
		load_plugin_textdomain( 'ran-duplicate-detector', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
		( new Plugin() )->register();
	}
);
