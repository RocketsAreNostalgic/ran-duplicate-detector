<?php
/**
 * Build and validate the RAN Duplicate Detector runtime archive.
 *
 * Usage: php scripts/build-release.php [--check] [--output=/absolute/archive.zip]
 *
 * @package RAN_Duplicate_Detector
 */

declare(strict_types = 1);

// phpcs:disable WordPress.WP.AlternativeFunctions -- This standalone CLI tool runs without WordPress or WP_Filesystem.

const RAN_DUPLICATE_DETECTOR_RELEASE_SLUG  = 'ran-duplicate-detector';
const RAN_DUPLICATE_DETECTOR_RELEASE_MTIME = 315532800;

/**
 * Read the WordPress plugin header version.
 *
 * @param string $root Plugin root.
 * @return string
 * @throws RuntimeException When the plugin header cannot be read.
 */
function ran_duplicate_detector_release_plugin_version( string $root ): string {
	$plugin_file = file_get_contents( $root . '/' . RAN_DUPLICATE_DETECTOR_RELEASE_SLUG . '.php' );

	if ( false === $plugin_file || ! preg_match( '/^ \* Version:\s*([^\r\n]+)$/m', $plugin_file, $matches ) ) {
		throw new RuntimeException( 'Unable to read the plugin header version.' );
	}

	return trim( $matches[1] );
}

/**
 * Return every explicitly shippable runtime file, in deterministic order.
 *
 * @param string $root Plugin root.
 * @return array<int,string>
 */
function ran_duplicate_detector_release_files( string $root ): array {
	$paths = array(
		'LICENSE',
		'index.php',
		'ran-duplicate-detector.php',
		'readme.txt',
		'uninstall.php',
		'assets/ran-admin-shell-transitions.css',
		'assets/ran-admin-shell.css',
		'assets/ran-duplicate-detector-header.svg',
		'assets/ran-duplicate-detector-mark.svg',
		'assets/ran-duplicate-detector-ui.css',
		'languages/index.php',
		'languages/ran-duplicate-detector.pot',
	);

	foreach ( array( 'includes', 'assets/dist', 'assets/media' ) as $directory ) {
		$iterator = new RecursiveIteratorIterator(
			new RecursiveDirectoryIterator( $root . '/' . $directory, FilesystemIterator::SKIP_DOTS )
		);

		foreach ( $iterator as $file ) {
			// The admin shell's build record is only for its own checks.
			if ( $file->isFile() && 'json' !== $file->getExtension() ) {
				$paths[] = str_replace( DIRECTORY_SEPARATOR, '/', ltrim( str_replace( $root, '', $file->getPathname() ), DIRECTORY_SEPARATOR ) );
			}
		}
	}

	sort( $paths, SORT_STRING );

	return $paths;
}

/**
 * Validate the version sources that Release Please maintains.
 *
 * @param string $root Plugin root.
 * @param string $version Expected version.
 * @return void
 * @throws RuntimeException When version sources differ.
 */
function ran_duplicate_detector_release_validate_versions( string $root, string $version ): void {
	$plugin_file = file_get_contents( $root . '/ran-duplicate-detector.php' );
	$package     = file_get_contents( $root . '/package.json' );
	$pot         = file_get_contents( $root . '/languages/ran-duplicate-detector.pot' );
	$readme      = file_get_contents( $root . '/readme.txt' );

	if (
		false === $plugin_file ||
		false === $package ||
		false === $pot ||
		false === $readme ||
		! str_contains( $plugin_file, "RAN_DUPLICATE_DETECTOR_VERSION', '" . $version . "'" ) ||
		! preg_match( '/"version"\s*:\s*"' . preg_quote( $version, '/' ) . '"/', $package ) ||
		! str_contains( $pot, 'Project-Id-Version: RAN Duplicate Detector ' . $version ) ||
		! preg_match( '/^Stable tag:\s*' . preg_quote( $version, '/' ) . '\s*$/mi', $readme )
	) {
		throw new RuntimeException( 'Plugin header, runtime constant, readme.txt, package.json, and POT project version must agree.' );
	}
}

/**
 * Read a requested archive output path.
 *
 * @param array<int,string> $arguments Command arguments.
 * @return string|null
 */
function ran_duplicate_detector_release_output_path( array $arguments ): ?string {
	foreach ( $arguments as $index => $argument ) {
		if ( 0 === strpos( $argument, '--output=' ) ) {
			return substr( $argument, strlen( '--output=' ) );
		}

		if ( '--output' === $argument && isset( $arguments[ $index + 1 ] ) ) {
			return $arguments[ $index + 1 ];
		}
	}

	return null;
}

/**
 * Validate the generated archive's exact runtime file list.
 *
 * @param string            $archive_path Archive path.
 * @param array<int,string> $files Runtime relative paths.
 * @param string            $version Expected version.
 * @return void
 * @throws RuntimeException When the archive cannot be read or is invalid.
 */
function ran_duplicate_detector_release_validate_archive( string $archive_path, array $files, string $version ): void {
	$archive = new ZipArchive();

	if ( true !== $archive->open( $archive_path ) ) {
		throw new RuntimeException( 'Unable to open the generated release archive.' );
	}

	$expected = array_map(
		static fn( string $path ): string => RAN_DUPLICATE_DETECTOR_RELEASE_SLUG . '/' . $path,
		$files
	);
	$actual   = array();

	// phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- ZipArchive API property.
	for ( $index = 0; $index < $archive->numFiles; $index++ ) {
		$name = $archive->getNameIndex( $index );

		if ( false === $name ) {
			$archive->close();
			throw new RuntimeException( 'Unable to read an archive entry.' );
		}

		if ( str_ends_with( $name, '.json' ) ) {
			$archive->close();
			throw new RuntimeException( 'Release archive contains a file that WordPress does not use: ' . $name );
		}

		$actual[] = $name;
	}

	sort( $actual, SORT_STRING );

	if ( $expected !== $actual ) {
		$archive->close();
		throw new RuntimeException( 'Release archive contents do not match the approved runtime file list.' );
	}

	$plugin_file = $archive->getFromName( RAN_DUPLICATE_DETECTOR_RELEASE_SLUG . '/ran-duplicate-detector.php' );
	$readme      = $archive->getFromName( RAN_DUPLICATE_DETECTOR_RELEASE_SLUG . '/readme.txt' );
	$archive->close();

	if (
		false === $plugin_file ||
		false === $readme ||
		! preg_match( '/^ \* Version:\s*' . preg_quote( $version, '/' ) . '\s*$/m', $plugin_file ) ||
		! preg_match( '/^Stable tag:\s*' . preg_quote( $version, '/' ) . '\s*$/mi', $readme )
	) {
		throw new RuntimeException( 'Release archive version metadata does not match the expected version.' );
	}
}

/**
 * Run the release archive builder.
 *
 * @param array<int,string> $arguments Command arguments, including the script path.
 * @return int Process exit status.
 * @throws RuntimeException When a release archive cannot be built.
 */
function ran_duplicate_detector_release_main( array $arguments ): int {
	$root       = dirname( __DIR__ );
	$arguments  = array_slice( $arguments, 1 );
	$check_only = in_array( '--check', $arguments, true );

	try {
		if ( ! class_exists( 'ZipArchive' ) ) {
			throw new RuntimeException( 'The PHP ZipArchive extension is required to build release archives.' );
		}

		$version = ran_duplicate_detector_release_plugin_version( $root );
		ran_duplicate_detector_release_validate_versions( $root, $version );
		$files = ran_duplicate_detector_release_files( $root );

		if ( empty( $files ) || ! in_array( 'assets/dist/block-editor.js', $files, true ) ) {
			throw new RuntimeException( 'Generated runtime assets are required before building a release archive.' );
		}

		$output_path = ran_duplicate_detector_release_output_path( $arguments );
		if ( $check_only ) {
			$output_path = tempnam( sys_get_temp_dir(), RAN_DUPLICATE_DETECTOR_RELEASE_SLUG . '-' );
		} elseif ( null === $output_path || '' === $output_path ) {
			$output_path = sys_get_temp_dir() . '/' . RAN_DUPLICATE_DETECTOR_RELEASE_SLUG . '-' . $version . '.zip';
		}

		if ( false === $output_path ) {
			throw new RuntimeException( 'Unable to create a release archive path.' );
		}

		$parent_directory = dirname( $output_path );
		if ( ! is_dir( $parent_directory ) || ! is_writable( $parent_directory ) ) {
			throw new RuntimeException( 'Release archive output directory must exist and be writable.' );
		}

		$archive = new ZipArchive();
		if ( true !== $archive->open( $output_path, ZipArchive::CREATE | ZipArchive::OVERWRITE ) ) {
			throw new RuntimeException( 'Unable to create the release archive.' );
		}

		foreach ( $files as $file ) {
			$archive_path = RAN_DUPLICATE_DETECTOR_RELEASE_SLUG . '/' . $file;
			if ( ! $archive->addFile( $root . '/' . $file, $archive_path ) || ! $archive->setMtimeName( $archive_path, RAN_DUPLICATE_DETECTOR_RELEASE_MTIME ) ) {
				$archive->close();
				throw new RuntimeException( 'Unable to add a runtime file to the release archive: ' . $file );
			}
		}

		$archive->close();
		ran_duplicate_detector_release_validate_archive( $output_path, $files, $version );

		if ( $check_only ) {
			unlink( $output_path );
			fwrite( STDOUT, "Release archive validation passed.\n" );
			return 0;
		}

		fwrite( STDOUT, 'Created ' . $output_path . PHP_EOL );
		return 0;
	} catch ( Throwable $exception ) {
		if ( isset( $output_path ) && is_string( $output_path ) && is_file( $output_path ) && $check_only ) {
			unlink( $output_path );
		}

		fwrite( STDERR, $exception->getMessage() . PHP_EOL );
		return 1;
	}
}

// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- This is a CLI process exit status.
exit( ran_duplicate_detector_release_main( $argv ) );
