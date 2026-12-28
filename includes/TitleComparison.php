<?php
/**
 * Word-by-word title comparison.
 *
 * @package RAN_Duplicate_Detector
 */

declare(strict_types = 1);

namespace RAN\DuplicateDetector;

defined( 'ABSPATH' ) || exit;

/**
 * Decides whether two titles are likely to name the same thing.
 *
 * Built for titles that follow a pattern, such as a venue and a city, or a date
 * and a venue. One title may have extra words, but dates, times and other
 * numbers can't disagree.
 */
final class TitleComparison {
	/** WordPress's own list of common words, which its translators replace with one for their language. */
	private const COMMON_WORDS = 'about,an,are,as,at,be,by,com,for,from,how,in,is,it,of,on,or,that,the,this,to,was,what,when,where,who,will,with,www';

	/** Writes times one way, so "8:00 p.m." and "8pm" are the same word, and "7:30pm" is one word. */
	private const TIME_FORMATS = array(
		'/[:.]00(?=\s*[ap]\.?\s?m\b)/iu' => '',
		'/(?<!\d)(\d{1,2})[:.](\d\d)(?=\s*[ap]\.?\s?m\b)/iu' => '$1$2',
		'/(?<!\d)(\d{1,2})[:h](\d\d)/iu' => '$1$2',
		// Only a time, so the German "2026 am See" stays as it is.
		'/(?<!\d)((?:1[0-2]|0?[1-9])(?:[0-5]\d)?)\s*([ap])\.?\s?m\b/iu' => '$1$2m',
	);

	/** Scripts that don't put spaces between words. */
	private const UNSPACED = '[\p{Han}\p{Hiragana}\p{Katakana}\p{Thai}ー]';

	/** Nouns that say something else than the word they come from, so "Parking" isn't "Park". */
	private const SEPARATE_NOUNS = array( 'banking', 'boxing', 'clothing', 'evening', 'housing', 'lighting', 'meeting', 'morning', 'parking', 'wedding' );

	/**
	 * Words that don't tell titles apart, in the current language.
	 *
	 * @var list<string>
	 */
	private array $ignored_words;

	/**
	 * Month names in the current language, because some differ by one letter, such as "junio" and "julio".
	 *
	 * @var list<string>
	 */
	private array $months;

	/**
	 * Whether the site's language is English, the only one whose word endings are known here.
	 *
	 * @var bool
	 */
	private bool $is_english;

	/**
	 * Decimal sign in the current language, such as a dot in English and a comma in German.
	 *
	 * @var string
	 */
	private string $decimal_sign;

	/**
	 * Words of the first title, in order.
	 *
	 * @var list<string>
	 */
	private array $words;

	/**
	 * Prepares one title to compare with many others.
	 *
	 * @param string $title Title to compare.
	 */
	public function __construct( string $title ) {
		global $wp_locale;

		$common_words        = get_translations_for_domain( 'default' )->translate( self::COMMON_WORDS, 'Comma-separated list of search stopwords in your language' );
		$this->ignored_words = explode( ' ', DuplicateMatcher::normalise_title( 'and,' . $common_words ) );
		$this->months        = array_map( array( DuplicateMatcher::class, 'normalise_title' ), array_merge( array_values( $wp_locale->month ), array_values( $wp_locale->month_genitive ) ) );
		$this->is_english    = 1 === preg_match( '/^en(?:_|$)/', get_locale() );
		$this->decimal_sign  = $wp_locale->number_format['decimal_point'];
		$this->words         = $this->words( $title );
	}

	/**
	 * Tells whether another title is likely to name the same thing.
	 *
	 * @param string $other Title of an existing post.
	 * @return bool Whether the titles are similar.
	 */
	public function is_similar_to( string $other ): bool {
		$other_words = $this->words( $other );
		if ( array( '' ) === $other_words ) {
			return false;
		}

		// Join words first, while they're all still in place. Without its common words, "Plan A or B" would become "Plan AB".
		$words       = $this->distinct_words( $this->join_words( $this->words, $other_words ) );
		$other_words = $this->distinct_words( $this->join_words( $other_words, $this->words ) );
		$extra       = array_diff( $words, $other_words );
		$missing     = array_diff( $other_words, $words );

		if ( array() !== array_filter( $extra, array( self::class, 'has_number' ) ) && array() !== array_filter( $missing, array( self::class, 'has_number' ) ) ) {
			return false;
		}

		// Endings come last, so they never take a word that a spelling difference needs.
		foreach ( $this->is_english ? array( array( $this, 'is_same_word' ), array( self::class, 'differs_by_ending' ) ) : array( array( $this, 'is_same_word' ) ) as $matches ) {
			foreach ( $extra as $extra_key => $word ) {
				foreach ( $missing as $missing_key => $other_word ) {
					if ( $matches( $word, $other_word ) ) {
						unset( $extra[ $extra_key ], $missing[ $missing_key ] );
						break;
					}
				}
			}
		}

		// A single common word, such as "News", would match too much.
		return array() === $extra || ( array() === $missing && self::is_specific( $other_words ) );
	}

	/**
	 * Splits a title into words, and writes times and ordinals one way.
	 *
	 * @param string $title Title to split.
	 * @return list<string> Words in order, with common and repeated ones.
	 */
	private function words( string $title ): array {
		$title = html_entity_decode( $title, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$title = str_replace( array( "'", '’' ), '', $title );
		$title = preg_replace( array_keys( self::TIME_FORMATS ), array_values( self::TIME_FORMATS ), $title ) ?? $title;
		$title = $this->mark_decimals( $title );
		$title = DuplicateMatcher::normalise_title( $title );
		// Without spaces, a number would be part of the word next to it. The signs for year, month and day add nothing.
		$title = preg_replace( array( '/(?<=\p{N})[年月日]|(?<=' . self::UNSPACED . ')(?=\p{N})|(?<=\p{N})(?=' . self::UNSPACED . ')/u', '/ +/' ), ' ', $title ) ?? $title;
		$words = explode( ' ', trim( $title ) );

		return preg_replace( array( '/^0+(?=\d)/', '/^(\d+)(?:st|nd|rd|th|er|e)$/' ), array( '', '$1' ), $words ) ?? $words;
	}

	/**
	 * Keeps a decimal number, such as "2.5", as one word, so "2.5 oz" isn't "5 oz".
	 *
	 * Uses the decimal sign of the current language, so German dates, such as "31.12",
	 * stay as they are. With a dot, that's also true of "12.5.2026", "12.5." and "12.05".
	 *
	 * @param string $title Title to change.
	 * @return string Title with a letter that looks like a dot in each decimal number.
	 */
	private function mark_decimals( string $title ): string {
		$sign   = preg_quote( $this->decimal_sign, '/' );
		$before = '/(?<!\d)(?<!\d[.,:\/])(\d+)' . $sign;
		// Three dots end a title, but one can end a date.
		$after = '(?!\d|[.,:\/]\d|\.(?!\.))/u';

		return preg_replace(
			array(
				// ".5" is "0.5".
				'/(?<![\p{L}\p{N}.,])' . $sign . '(?=\d)/u',
				// "2.0" is "2", but three zeros are thousands.
				$before . '(?!000(?!\d))0+' . $after,
				$before . '(?!0)(\d+)' . $after,
			),
			array( '0' . $this->decimal_sign, '$1', "$1\u{A78F}$2" ),
			$title
		) ?? $title;
	}

	/**
	 * Joins words that the other title writes as one, such as "12 oz" and "12oz", or "T-Shirt" and "Tshirt".
	 *
	 * @param array<string> $words Words of a title, in order.
	 * @param array<string> $other Words of the other title.
	 * @return list<string> Words of the title, some of them joined.
	 */
	private function join_words( array $words, array $other ): array {
		// Never make a common word, such as "for" from "F or G", because it would be dropped.
		foreach ( array_diff( $other, $words, $this->ignored_words ) as $joined ) {
			// Three parts are enough for a size, such as "8 x 10".
			foreach ( array( 3, 2 ) as $count ) {
				foreach ( array_keys( $words ) as $start ) {
					$parts = array_slice( $words, $start, $count );
					// Two numbers are never one, so "June 1, 2" isn't "June 12".
					if ( implode( '', $parts ) === $joined && 1 !== preg_match( '/\p{N} \p{N}/u', implode( ' ', $parts ) ) ) {
						array_splice( $words, $start, $count, array( $joined ) );
					}
				}
			}
		}

		return $words;
	}

	/**
	 * Drops repeated and common words.
	 *
	 * @param array<string> $words Words of a title.
	 * @return list<string> Distinct words that tell titles apart.
	 */
	private function distinct_words( array $words ): array {
		$seen = array();
		foreach ( $words as $key => $word ) {
			$seen[ $word ] = ( $seen[ $word ] ?? 0 ) + 1;
			// A repeated number counts, as in 5/5/2026, so give it a name of its own.
			if ( $seen[ $word ] > 1 && self::has_number( $word ) ) {
				$words[ $key ] = $word . '*' . $seen[ $word ];
			}
		}
		$words = array_unique( $words );
		$kept  = array_diff( $words, $this->ignored_words );

		return array_values( array() === $kept ? $words : $kept );
	}

	/**
	 * Tells whether a word has a number in it.
	 *
	 * @param string $word Word to check.
	 * @return bool Whether it has a digit.
	 */
	private static function has_number( string $word ): bool {
		return 1 === preg_match( '/\p{N}/u', $word );
	}

	/**
	 * Tells whether a title has at least two words that aren't numbers, or five characters in a row in a script without spaces.
	 *
	 * @param array<string> $words Words of the title.
	 * @return bool Whether the title says enough to be recognized inside another.
	 */
	private static function is_specific( array $words ): bool {
		return count( array_filter( $words, static fn( string $word ): bool => ! self::has_number( $word ) ) ) > 1
			|| 1 === preg_match( '/' . self::UNSPACED . '{5}/u', implode( ' ', $words ) );
	}

	/**
	 * Tells whether two words differ only by spelling.
	 *
	 * @param string $a First word.
	 * @param string $b Second word.
	 * @return bool Whether they are likely the same word.
	 */
	private function is_same_word( string $a, string $b ): bool {
		if ( 1 === preg_match( '/' . self::UNSPACED . '/u', $a . $b ) ) {
			// A single character says too little.
			return min( mb_strlen( $a ), mb_strlen( $b ) ) > 1 && ( str_contains( $a, $b ) || str_contains( $b, $a ) );
		}

		if ( in_array( $a, $this->months, true ) && in_array( $b, $this->months, true ) ) {
			return false;
		}

		if ( min( mb_strlen( $a ), mb_strlen( $b ) ) < 5 || mb_substr( $a, 0, 1 ) !== mb_substr( $b, 0, 1 ) ) {
			return false;
		}

		// PHP compares bytes, so give each letter a byte of its own, whatever the alphabet.
		$letters = array_values( array_unique( mb_str_split( $a . $b ) ) );
		if ( count( $letters ) > 256 ) {
			return false;
		}

		$bytes = array_combine( $letters, array_map( 'chr', array_keys( $letters ) ) );
		$a     = strtr( $a, $bytes );
		$b     = strtr( $b, $bytes );
		$edits = levenshtein( $a, $b );

		// Two edits are allowed in long words, and for swapped letters, as in "theater" and "theatre".
		return 1 === $edits || ( 2 === $edits && ( max( strlen( $a ), strlen( $b ) ) > 8 || count_chars( $a, 1 ) === count_chars( $b, 1 ) ) );
	}

	/**
	 * Tells whether two English words differ only by their endings.
	 *
	 * A plural is only compared with its singular, so "Banks" isn't "Banking".
	 *
	 * @param string $a First word.
	 * @param string $b Second word.
	 * @return bool Whether they are likely forms of the same word.
	 */
	private static function differs_by_ending( string $a, string $b ): bool {
		return 0 === strncmp( $a, $b, 2 )
			&& ( array() !== array_intersect( self::singulars( $a ), self::singulars( $b ) ) || array() !== array_intersect( self::verbs( $a ), self::verbs( $b ) ) );
	}

	/**
	 * Lists what an English word can be the plural of.
	 *
	 * @param string $word Word in lowercase.
	 * @return list<string> Possible singulars, or the word itself.
	 */
	private static function singulars( string $word ): array {
		return match ( 1 ) {
			preg_match( '/^([a-z]+)ies$/', $word, $parts ) => array( $parts[1] . 'y', $parts[1] . 'ie' ),
			preg_match( '/^([a-z]+(?:[osxz]|[cs]h))es$/', $word, $parts ) => array( $parts[1], $parts[1] . 'e' ),
			// The s belongs to "news", and to words such as "glass", "status" and "tennis".
			// Keep the word too, because "lens" is already a singular.
			preg_match( '/^(?!news$)([a-z]{2,}[^sui])s$/', $word, $parts ) => array( $parts[1], $word ),
			default => array( $word ),
		};
	}

	/**
	 * Lists the verbs that an English word ending in -ing or -ed can come from.
	 *
	 * @param string $word Word in lowercase.
	 * @return list<string> Possible verbs, or the word itself.
	 */
	private static function verbs( string $word ): array {
		if ( in_array( $word, self::SEPARATE_NOUNS, true ) ) {
			return array( $word );
		}

		return match ( 1 ) {
			preg_match( '/^([a-z]+)ied$/', $word, $parts ) => array( $parts[1] . 'y', $parts[1] . 'ie' ),
			// "Running" is from "run", but "selling" is from "sell".
			preg_match( '/^([a-z]*[aeiouy][a-z]*([^aeiou]))\2(?:ing|ed)$/', $word, $parts ) => array( $parts[1], $parts[1] . $parts[2] ),
			// "Caring" is from "care", because "car" would double its last letter.
			preg_match( '/^([^aeiou]*[aeiouy][^aeiouwxy])(?:ing|ed)$/', $word, $parts ) => array( $parts[1] . 'e' ),
			// Not "need" or "string", where the letters aren't an ending.
			preg_match( '/^([a-z]*[aeiouy][a-z]*)(?:ing|(?<!e)ed)$/', $word, $parts ) => array( $parts[1], $parts[1] . 'e' ),
			default => array( $word ),
		};
	}
}
