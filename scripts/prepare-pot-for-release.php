<?php
/**
 * Restore deterministic release metadata after regenerating the POT file.
 *
 * The generic Release Please updater needs a valid PO comment block around
 * the generated header. This script keeps the project version inside that
 * block while removing generation-time metadata that would otherwise create
 * unrelated diffs.
 *
 * @package RanDuplicateDetector
 */

declare(strict_types = 1);

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound, WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents, WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents, WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- This standalone CLI tool runs without WordPress or WP_Filesystem.

$plugin_root = dirname( __DIR__ );
$plugin_file = file_get_contents( $plugin_root . '/ran-duplicate-detector.php' );
$pot_path    = $plugin_root . '/languages/ran-duplicate-detector.pot';
$pot_file    = file_get_contents( $pot_path );

if ( false === $plugin_file || false === $pot_file || ! preg_match( '/^ \* Version:\s*([^\r\n]+)$/m', $plugin_file, $matches ) ) {
	fwrite( STDERR, "Unable to prepare POT release metadata.\n" );
	exit( 1 );
}

$version  = trim( $matches[1] );
$pot_file = str_replace(
	array(
		"# x-release-please-start-version\n",
		"# x-release-please-end\n",
	),
	'',
	$pot_file
);
$pot_file = preg_replace(
	'/^"Report-Msgid-Bugs-To:.*"$/m',
	'"Report-Msgid-Bugs-To: https://wordpress.org/support/plugin/ran-duplicate-detector\\n"',
	$pot_file,
	1
);
$pot_file = preg_replace( '/^"(?:POT-Creation-Date|X-Generator):.*"\R/m', '', $pot_file );
$pot_file = preg_replace(
	'/^"Project-Id-Version: RAN - Duplicate Detector .*"$/m',
	'"Project-Id-Version: RAN - Duplicate Detector ' . $version . '\\n"',
	$pot_file,
	1
);

if (
	null === $pot_file
	|| ! str_contains( $pot_file, '"Project-Id-Version: RAN - Duplicate Detector ' . $version . '\\n"' )
	|| ! str_contains( $pot_file, '"Report-Msgid-Bugs-To: https://wordpress.org/support/plugin/ran-duplicate-detector\\n"' )
) {
	fwrite( STDERR, "Unable to normalize POT release metadata.\n" );
	exit( 1 );
}

$header_start = strpos( $pot_file, "msgid \"\"\nmsgstr \"\"\n" );
$header_end   = false === $header_start ? false : strpos( $pot_file, "\n\n", $header_start );

if ( false === $header_end ) {
	fwrite( STDERR, "Unable to locate the POT header.\n" );
	exit( 1 );
}

$pot_file    = substr_replace( $pot_file, "# x-release-please-start-version\n", $header_start, 0 );
$header_end += strlen( "# x-release-please-start-version\n" );
$pot_file    = substr_replace( $pot_file, "\n# x-release-please-end", $header_end, 0 );

if ( false === file_put_contents( $pot_path, $pot_file ) ) {
	fwrite( STDERR, "Unable to write POT release metadata.\n" );
	exit( 1 );
}
