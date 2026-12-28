<?php
/**
 * Title comparison tests.
 *
 * @package RAN_Duplicate_Detector
 */

declare(strict_types = 1);

namespace RAN\DuplicateDetector\Tests\Unit;

use PHPUnit\Framework\TestCase;
use RAN\DuplicateDetector\DuplicateMatcher;
use RAN\DuplicateDetector\TitleComparison;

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

	/** Word endings are only known for English, and never make two titles the same. */
	public function test_word_endings_are_for_english_sites(): void {
		self::assertTrue( ( new TitleComparison( 'Growing Tomatoes' ) )->is_similar_to( 'How to Grow Tomatoes' ) );
		self::assertNotSame( DuplicateMatcher::normalise_title( 'Growing Tomatoes' ), DuplicateMatcher::normalise_title( 'Grow Tomatoes' ) );

		$GLOBALS['ran_duplicate_detector_test_locale'] = 'de_DE';
		try {
			self::assertFalse( ( new TitleComparison( 'Growing Tomatoes' ) )->is_similar_to( 'How to Grow Tomatoes' ) );
		} finally {
			unset( $GLOBALS['ran_duplicate_detector_test_locale'] );
		}
	}

	/** The decimal sign comes from WordPress's own translation. With a comma, dots are left for dates, times and thousands. */
	public function test_the_decimal_sign_follows_the_language(): void {
		$GLOBALS['wp_locale']->number_format['decimal_point'] = ',';
		try {
			self::assertFalse( ( new TitleComparison( 'Kaffee Orchard 1,5 kg' ) )->is_similar_to( 'Kaffee Orchard 5 kg' ) );
			self::assertTrue( ( new TitleComparison( 'Kaffee Orchard 1,5 kg' ) )->is_similar_to( 'Kaffee Orchard 1,5kg' ) );
			self::assertTrue( ( new TitleComparison( 'Konzert Orchard 31.12.' ) )->is_similar_to( 'Konzert Orchard 31.12' ) );
			self::assertTrue( ( new TitleComparison( 'Konzert Orchard 31.12' ) )->is_similar_to( 'Konzert Orchard 31.12.2026' ) );
			self::assertTrue( ( new TitleComparison( 'Konzert Orchard 19.30-21.00 Uhr' ) )->is_similar_to( 'Konzert Orchard 19.30 – 21.00 Uhr' ) );
			self::assertFalse( ( new TitleComparison( 'Orchard Lauf 10,000 km' ) )->is_similar_to( 'Orchard Lauf 10 km Kinder' ) );
		} finally {
			$GLOBALS['wp_locale']->number_format['decimal_point'] = '.';
		}
	}

	/** Marks that belong to a word count, but loose accents don't. */
	public function test_normalized_titles(): void {
		self::assertNotSame( DuplicateMatcher::normalise_title( 'ปีใหม่ไทย' ), DuplicateMatcher::normalise_title( 'ปูใหม่ไทย' ) );
		self::assertNotSame( DuplicateMatcher::normalise_title( 'दिल की बात' ), DuplicateMatcher::normalise_title( 'दाल का बीत' ) );
		self::assertSame( DuplicateMatcher::normalise_title( "ශ්\u{200D}රී ලංකා" ), DuplicateMatcher::normalise_title( 'ශ්රී ලංකා' ) );
		self::assertSame( DuplicateMatcher::normalise_title( "র\u{200D}্যালি ঢাকা" ), DuplicateMatcher::normalise_title( 'র্যালি ঢাকা' ) );
		self::assertSame( 'ο δρομοσ', DuplicateMatcher::normalise_title( 'Ο ΔΡΟΜΟΣ' ) );
		self::assertSame( 'ο δρομοσ', DuplicateMatcher::normalise_title( 'Ο Δρομος' ) );
		self::assertSame( 'resume', DuplicateMatcher::normalise_title( "Re\u{301}sume\u{301}" ) );
		self::assertSame( 'summer show', DuplicateMatcher::normalise_title( "\u{2764}\u{FE0F} Summer Show" ) );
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
			'Japanese date, added word'        => array( '東京ドーム5月12日', '東京ドーム5月12日公演', true ),
			'Japanese date, next day'          => array( '東京ドーム5月12日', '東京ドーム5月13日公演', false ),
			'Japanese numbers'                 => array( '東京ドーム1', '東京ドーム12', false ),
			'Japanese date in another place'   => array( '大阪公演 5月12日', '5月12日東京公演', false ),
			'Japanese date without signs'      => array( '東京ドーム 5/12 公演', '東京ドーム5月12日', true ),
			'one short Japanese word'          => array( 'ニュース', 'ニュース 東京', false ),
			'Japanese venue and time'          => array( '東京ドーム 18:30', '東京ドーム18:30', true ),
			'Hindi spelling'                   => array( 'दिल्ली पुस्तकालय', 'दिल्ली पुस्तखालय', true ),
			'year before the German am'        => array( 'Konzert 2026 am See', 'Konzert am See 2026', true ),
			'narrow space in a time'           => array( "Riverside Theater, 7:30\u{202F}PM", 'Riverside Theater, 7:30pm', true ),
			'one character in common'          => array( '東京 展', '京都 展示', false ),
			'Cyrillic spelling'                => array( 'Фестиваль Джаза', 'Фестевал Джаза', true ),
			'Cyrillic words that differ'       => array( 'Большой Театр', 'Большой Оркестр', false ),
			'Greek spelling'                   => array( 'Φεστιβαλ Αθηνων', 'Φεστιβλα Αθηνων', true ),
			'Arabic numbers, another year'     => array( 'مهرجان الموسيقى ٢٠٢٥', 'مهرجان الموسيقى ٢٠٢٦', false ),
			'months that are spelled alike'    => array( 'Sala Apolo 12 junio 2026', 'Sala Apolo 12 julio 2026', false ),
			'same month, spelling'             => array( 'Sala Apolo 12 junio 2026', 'Sala Apollo 12 junio 2026', true ),
			'French ordinal and time'          => array( 'Grande Salle, 1er mai, 20h30', 'Grande Salle, 1 mai, 20:30', true ),
			'state written out'                => array( 'Riverside Theater | Springfield, IL', 'Riverside Theater | Springfield, Illinois', false ),
			'ending -ing'                      => array( 'How to Plant Garlic in Fall', 'Planting Garlic in Fall', true ),
			'ending -ing, letter doubled'      => array( 'How to Run Your First Marathon', 'Running Your First Marathon', true ),
			'ending -ing, letter kept'         => array( 'How to Sell a Boat', 'Selling a Boat', true ),
			'ending -ing, dropped e'           => array( 'How to Bake Bread with Kids', 'Baking Bread with Kids', true ),
			'ending -ing, long word'           => array( 'How to Choose a Web Host', 'Choosing a Web Host', true ),
			'endings -ing and -ed'             => array( 'Painting Kitchen Cabinets', 'Painted Kitchen Cabinets', true ),
			'ending -ied'                      => array( 'How to Dry Orchard Herbs', 'Dried Orchard Herbs', true ),
			'plural of a short word'           => array( 'Dog Walks in Fairview', 'Dogs Walk in Fairview', true ),
			'plural ending in -ies'            => array( 'Cherry Orchard', 'Cherries Orchard', true ),
			'plural ending in -es'             => array( 'Church Concert, May 5', 'Churches Concert, May 5', true ),
			'plural ending in -oes'            => array( 'Tomato Soup', 'Tomatoes Soup', true ),
			'singular ending in -s'            => array( 'Lens Guide', 'Lenses Guide', true ),
			'endings after spelling'           => array( 'Paint Paintings', 'Painting Paints', true ),
			'plural and -ing'                  => array( 'Banks in Spain', 'Banking in Spain', false ),
			'noun ending in -ing'              => array( 'Park in Lisbon', 'Parking in Lisbon', false ),
			'-ing from another word'           => array( 'Cars for Cats', 'Caring for Cats', false ),
			'-ing from a shorter word'         => array( 'Car for Cats', 'Caring for Cats', false ),
			'news is not a plural'             => array( 'Riverside Theater News', 'Riverside Theater New', false ),
			'-ing in a short word'             => array( 'Orchard Str', 'Orchard String', false ),
			'word endings, another date'       => array( 'Bake Sale, May 12, 2026', 'Baking Sale, May 13, 2026', false ),
			'word endings, same date'          => array( 'Bake Sale, May 12, 2026', 'Baking Sale, 12 May 2026', true ),
			'size without a space'             => array( 'Blue Ceramic Mug, 12 oz', 'Blue Ceramic Mug 12oz', true ),
			'size with a space added'          => array( 'Blue Ceramic Mug 12oz', 'Ceramic Mug – Blue (12 oz)', true ),
			'another size without a space'     => array( 'Blue Ceramic Mug, 12 oz', 'Blue Ceramic Mug 16oz', false ),
			'same number, another unit'        => array( 'Walnut Shelf, 12 in', 'Walnut Shelf 12cm', false ),
			'Cyrillic unit without a space'    => array( 'Забег в парке, 5 км', 'Забег в парке 5км', true ),
			'number after a letter'            => array( 'Vitamin B12 Drops', 'Vitamin B 12 Drops', true ),
			'hyphen left out'                  => array( "Men's Cotton T-Shirt, Navy", 'Mens Cotton Tshirt Navy', true ),
			'hyphen added'                     => array( 'Email Newsletter Tips', 'E-mail Newsletter Tips', true ),
			'joined word, another word added'  => array( 'Cotton Tshirt', 'Cotton T-Shirt, Navy', true ),
			'joined word, another color'       => array( 'Cotton Tshirt, Navy', 'Cotton T-Shirt, Green', false ),
			'joined word in another order'     => array( 'Cotton Tshirt', 'Cotton Shirt T', false ),
			'two dates are not joined'         => array( 'Riverside Theater, June 12', 'Riverside Theater, June 1, 2', false ),
			'part of a set'                    => array( 'Piano Lesson 3', 'Piano Lesson 3a', false ),
			'size in inches'                   => array( 'Walnut Shelf, 12 in', 'Walnut Shelf 12in', true ),
			'common word after a hyphen'       => array( 'Hotel Check-in Guide', 'Hotel Checkin Guide', true ),
			'size and the same number'         => array( 'Blue Mug 12 oz, 12 pack', 'Blue Mug 12oz, 12 pack', true ),
			'size in three parts'              => array( 'Canvas Print 8 x 10', 'Canvas Print 8x10', true ),
			'another size in three parts'      => array( 'Canvas Print 8 x 10', 'Canvas Print 8x12', false ),
			'initials'                         => array( 'U.S.A. Orchard Tour', 'USA Orchard Tour', true ),
			'common word between two others'   => array( 'Plan A or B Review', 'Plan AB Review', false ),
			'and between a number and letter'  => array( 'Class 3 and B Photos', 'Class 3B Photos', false ),
			'letters that spell a common word' => array( 'Plan F or G Review', 'Plan G Review for Kids', false ),
			'three dates are not joined'       => array( 'Riverside Theater, June 1, 2, 3', 'Riverside Theater, June 123', false ),
			'decimal size'                     => array( 'Rose Perfume 2.5 oz', 'Rose Perfume 5 oz', false ),
			'decimal size without a space'     => array( 'Rose Perfume 2.5 oz', 'Perfume, Rose (2.5oz)', true ),
			'another decimal size'             => array( 'Rose Perfume 2.5 oz', 'Rose Perfume 3.5 oz', false ),
			'decimal and part of it'           => array( 'Water Bottle 1.5 L', 'Water Bottle 1 L', false ),
			'version numbers'                  => array( 'What Is New in WordPress 6.7', 'What Is New in WordPress 7', false ),
			'decimal without its zero'         => array( 'Rose Perfume 0.5 oz', 'Rose Perfume .5oz', true ),
			'decimal that is a whole number'   => array( 'Rose Perfume 2.0 oz', 'Rose Perfume 2 oz', true ),
			'range with a hyphen or a dash'    => array( 'Rose Perfume Set 2.5-3 oz', 'Rose Perfume Set 2.5 – 3 oz', true ),
			'decimal in a range'               => array( 'Rose Perfume Set 2.5-3 oz', 'Rose Perfume Set 5 oz, 3 oz', false ),
			'three zeros are thousands'        => array( 'Orchard Run 10.000 Meters', 'Orchard Run 10 Meters for Kids', false ),
			'decimal before three dots'        => array( 'What Is New in WordPress 6.7...', 'What Is New in WordPress 6.7', true ),
			'date with dots'                   => array( 'Riverside Theater 12.05.2026', 'Riverside Theater 12.5.2026', true ),
			'date with dots, next day'         => array( 'Riverside Theater 12.05.2026', 'Riverside Theater 13.05.2026', false ),
			'date with dots and slashes'       => array( 'Riverside Theater 12.5.2026', 'Riverside Theater 12/5/2026', true ),
			'date with dots, no year'          => array( 'Riverside Theater 12.5.2026', 'Riverside Theater, 12.5.', true ),
			'date with dots and a zero'        => array( 'Riverside Theater 12.5.2026', 'Riverside Theater 12.05', true ),
			'time with a dot'                  => array( 'Riverside Theater, 7:30pm', 'Riverside Theater, 7.30pm', true ),
			'list of numbers'                  => array( 'Riverside Theater, June 1, 2', 'Riverside Theater, June 1,2', true ),
			'decade is not a plural'           => array( 'Songs of 1980', 'Songs of the 1980s', false ),
		);
	}

	/** Treats words as different when they have more letters than PHP can compare. */
	public function test_words_with_too_many_different_letters_are_different(): void {
		$letters = implode( '', array_map( 'mb_chr', range( 0xAC00, 0xAC00 + 254 ) ) );

		self::assertTrue( ( new TitleComparison( $letters ) )->is_similar_to( $letters . '가' ) );
		self::assertFalse( ( new TitleComparison( $letters . '힐' ) )->is_similar_to( $letters . '힣' ) );
	}
}
