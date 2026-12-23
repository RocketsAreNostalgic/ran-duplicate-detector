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

	/** Common words come from WordPress's own translation, not only from English. */
	public function test_common_words_follow_the_language(): void {
		self::assertFalse( ( new TitleComparison( 'Garten und Rosen' ) )->is_similar_to( 'Garten Rosen Berlin' ) );

		$GLOBALS['ran_duplicate_detector_test_common_words'] = 'der,die,das,und,für';
		try {
			self::assertTrue( ( new TitleComparison( 'Garten und Rosen' ) )->is_similar_to( 'Garten Rosen Berlin' ) );
		} finally {
			unset( $GLOBALS['ran_duplicate_detector_test_common_words'] );
		}
	}

	/**
	 * Lists titles that follow a pattern, and a few that don't.
	 *
	 * @return array<string, array{string, string, bool}> Existing title, new title and expected result.
	 */
	public static function titles(): array {
		return array(
			'swapped letters'                  => array( 'Riverside Theater | Springfield, IL', 'Riverside Theatre | Springfield, IL', true ),
			'missing city, added article'      => array( 'Riverside Theater | Springfield, IL', 'The Riverside Theater', true ),
			'added city'                       => array( 'The Riverside Theater', 'Riverside Theater | Springfield, IL', true ),
			'same name in another city'        => array( 'Riverside Theater | Springfield, IL', 'Riverside Theater | Fairview, MA', false ),
			'one letter missing'               => array( 'Marlowe Folk Festival', 'Marlow Folk Festival', true ),
			'two edits in a long word'         => array( 'Kellerville Folk Festival', 'Killervile Folk Festival', true ),
			'straight apostrophe left out'     => array( 'Eddies Attic Bar', "Eddie's Attic", true ),
			'curly apostrophe left out'        => array( 'Eddies Attic Bar', 'Eddie’s Attic', true ),
			'similar word, other first letter' => array( 'Castle Orchard', 'Hastle Orchard', false ),
			'short words that differ'          => array( 'Folk Orchard', 'Fork Orchard', false ),
			'five-letter words'                => array( 'Grand Orchard', 'Grant Orchard', true ),
			'joined with and'                  => array( 'Rose Orchard Paris', 'Rose and Orchard', true ),
			'and in one, extra word in other'  => array( 'Rose and Orchard', 'Rose Orchard Paris', true ),
			'letter as a name'                 => array( 'Studio A Boston', 'Studio B Boston', false ),
			'apostrophe'                       => array( 'Eddie&#8217;s Attic', "Eddie's Attic", true ),
			'same venue, next day'             => array( 'May 12, 2026 – Riverside Theater', 'May 13, 2026 – Riverside Theater', false ),
			'same venue, another month'        => array( 'June 5, 2026 – Riverside Theater', 'July 5, 2026 – Riverside Theater', false ),
			'date in another order'            => array( 'May 12, 2026 – Riverside Theater', 'Riverside Theater, 12th May 2026', true ),
			'leading zero'                     => array( 'Riverside Theater, May 5', 'Riverside Theater, May 05', true ),
			'date with and without city'       => array( 'May 12, 2026 – Riverside Theater | Springfield, IL', 'May 12, 2026 – Riverside Theater', true ),
			'added time'                       => array( 'May 12, 2026 – Riverside Theater', 'May 12, 2026 – Riverside Theater: 8:00pm', true ),
			'time written another way'         => array( 'May 12, 2026 – Riverside Theater: 8:00pm', 'May 12, 2026 – Riverside Theater, 8 PM', true ),
			'half-hour shows, next day'        => array( 'October 7, 2026 – Riverside Theater: 7:30pm', 'October 8, 2026 – Riverside Theater: 7:30pm', false ),
			'half-hour shows in a day'         => array( 'January 8, 2020 – Riverside Theater: 8:30pm', 'January 8, 2020 – Riverside Theater: 7:30pm', false ),
			'half hour written another way'    => array( 'May 12, 2026 – Riverside Theater: 7:30pm', 'May 12, 2026 – Riverside Theater, 7.30 p.m.', true ),
			'time without am or pm'            => array( 'May 8, 2026 – Riverside Theater 8:30', 'May 30, 2026 – Riverside Theater', false ),
			'state code like a month'          => array( 'June 5, 2026 – Riverside Theater | Concord, MA', 'March 5, 2026 – Riverside Theater', false ),
			'24-hour times'                    => array( 'May 20, 2026 – Riverside Theater 20:00', 'May 20, 2026 – Riverside Theater 19:00', false ),
			'repeated number'                  => array( 'Riverside Theater 5/5/2026', 'Riverside Theater 5/6/2026', false ),
			'ordinals'                         => array( 'Riverside Theater, June 1, 2, 3', 'Riverside Theatre, June 1st, 2nd, 3rd', true ),
			'two shows in a day'               => array( 'May 12, 2026 – Riverside Theater: 3:00pm', 'May 12, 2026 – Riverside Theater: 8:00pm', false ),
			'added year'                       => array( 'Summer Show', 'Summer Show 2026', true ),
			'another year'                     => array( 'Summer Show 2025', 'Summer Show 2026', false ),
			'start of a longer title'          => array( 'Summer Show Opening Night', 'Summer Show', true ),
			'weekdays that are spelled alike'  => array( 'Open Mic Tuesday', 'Open Mic Thursday', false ),
			'one common word'                  => array( 'News', 'News from the Orchard', false ),
			'no letters or numbers'            => array( '&hellip;', 'Hello world', false ),
			'Cyrillic preposition'             => array( 'Выставка Киев', 'Выставка в Москве', false ),
			'only ignored words'               => array( 'The The', 'The And', false ),
			'accents'                          => array( 'Café Orchard', 'Cafe Orchard, Paris', true ),
			'no spaces between words'          => array( '東京タワー展', '東京タワー', true ),
			'one character in common'          => array( '東京 展', '京都 展示', false ),
			'Cyrillic spelling'                => array( 'Фестиваль Джаза', 'Фестевал Джаза', true ),
			'Cyrillic words that differ'       => array( 'Большой Театр', 'Большой Оркестр', false ),
			'Greek spelling'                   => array( 'Φεστιβαλ Αθηνων', 'Φεστιβλα Αθηνων', true ),
			'Arabic numbers, another year'     => array( 'مهرجان الموسيقى ٢٠٢٥', 'مهرجان الموسيقى ٢٠٢٦', false ),
			'French ordinal and time'          => array( 'Grande Salle, 1er mai, 20h30', 'Grande Salle, 1 mai, 20:30', true ),
			'state written out'                => array( 'Riverside Theater | Springfield, IL', 'Riverside Theater | Springfield, Illinois', false ),
		);
	}
}
