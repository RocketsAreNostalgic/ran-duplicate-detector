<?php
/**
 * Direct access tests.
 *
 * @package RAN_Duplicate_Detector
 */

declare(strict_types = 1);

namespace RAN\DuplicateDetector\Tests\Unit;

use FilesystemIterator;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/** Covers the line that stops a plugin file being opened on its own. */
final class DirectAccessTest extends TestCase {
	/** Finds the line in every file in the includes folder, so a new file can't leave it out. */
	public function test_every_included_file_stops_direct_access(): void {
		$files = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( dirname( __DIR__, 2 ) . '/includes', FilesystemIterator::SKIP_DOTS ) );
		$count = 0;

		foreach ( $files as $file ) {
			if ( 'php' !== $file->getExtension() ) {
				continue;
			}

			++$count;
			self::assertMatchesRegularExpression( "/^(defined\( 'ABSPATH' \) \|\| exit;|if \( ! defined\( 'ABSPATH' \) \) \{)$/m", (string) $file->openFile()->fread( $file->getSize() ), $file->getFilename() );
		}

		self::assertGreaterThan( 0, $count );
	}
}
