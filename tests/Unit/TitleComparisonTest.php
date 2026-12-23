<?php
/**
 * Title comparison tests.
 *
 * @package RanDuplicateDetector
 */

declare(strict_types = 1);

namespace Ran\DuplicateDetector\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Ran\DuplicateDetector\TitleComparison;

/** Covers which titles count as similar. */
final class TitleComparisonTest extends TestCase {
	/**
	 * Compares a new title with an existing one.
	 *
	 * @dataProvider titles
	 * @param string $existing Title of an existing post.
	 * @param string $title    Title being written.
	 * @param bool   $similar  Whether they should count as similar.
	 */
	public function test_similar_titles( string $existing, string $title, bool $similar ): void {
		self::assertSame( $similar, ( new TitleComparison( $title ) )->is_similar_to( $existing ) );
	}

	/**
	 * Lists titles that follow a pattern, and a few that don't.
	 *
	 * @return array<string, array{string, string, bool}> Existing title, new title and expected result.
	 */
	public static function titles(): array {
		return array(
			'swapped letters'                 => array( 'Riverside Theater | Springfield, IL', 'Riverside Theatre | Springfield, IL', true ),
			'state written out'               => array( 'Riverside Theater | Springfield, IL', 'Riverside Theater, Springfield, Illinois', true ),
			'missing city, added article'     => array( 'Riverside Theater | Springfield, IL', 'The Riverside Theater', true ),
			'added city'                      => array( 'The Riverside Theater', 'Riverside Theater | Springfield, IL', true ),
			'same name in another city'       => array( 'Riverside Theater | Springfield, IL', 'Riverside Theater | Fairview, MA', false ),
			'one letter missing'              => array( 'Marlowe Folk Festival', 'Marlow Folk Festival', true ),
			'two edits in a long word'        => array( 'Kellerville Folk Festival', 'Killervile Folk Festival', true ),
			'apostrophe'                      => array( 'Eddie&#8217;s Attic', "Eddie's Attic", true ),
			'same venue, next day'            => array( 'May 12, 2026 – Riverside Theater', 'May 13, 2026 – Riverside Theater', false ),
			'same venue, another month'       => array( 'June 5, 2026 – Riverside Theater', 'July 5, 2026 – Riverside Theater', false ),
			'date in another order'           => array( 'May 12, 2026 – Riverside Theater', 'Riverside Theater, 12th May 2026', true ),
			'leading zero'                    => array( 'Riverside Theater, May 5', 'Riverside Theater, May 05', true ),
			'date with and without city'      => array( 'May 12, 2026 – Riverside Theater | Springfield, IL', 'May 12, 2026 – Riverside Theater', true ),
			'added time'                      => array( 'May 12, 2026 – Riverside Theater', 'May 12, 2026 – Riverside Theater: 8:00pm', true ),
			'time written another way'        => array( 'May 12, 2026 – Riverside Theater: 8:00pm', 'May 12, 2026 – Riverside Theater, 8 PM', true ),
			'two shows in a day'              => array( 'May 12, 2026 – Riverside Theater: 3:00pm', 'May 12, 2026 – Riverside Theater: 8:00pm', false ),
			'added year'                      => array( 'Summer Show', 'Summer Show 2026', true ),
			'another year'                    => array( 'Summer Show 2025', 'Summer Show 2026', false ),
			'start of a longer title'         => array( 'Summer Show Opening Night', 'Summer Show', true ),
			'weekdays that are spelled alike' => array( 'Open Mic Tuesday', 'Open Mic Thursday', false ),
			'one common word'                 => array( 'News', 'News from the Orchard', false ),
			'only ignored words'              => array( 'The The', 'The And', false ),
			'accents'                         => array( 'Café Orchard', 'Cafe Orchard, Paris', true ),
			'no spaces between words'         => array( '東京タワー展', '東京タワー', true ),
		);
	}
}
