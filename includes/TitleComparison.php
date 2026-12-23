<?php
/**
 * Word-by-word title comparison.
 *
 * @package RanDuplicateDetector
 */

declare(strict_types = 1);

namespace Ran\DuplicateDetector;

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
	 * Words of the first title.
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
		$this->months        = array_map( DuplicateMatcher::normalise_title( ... ), array_merge( array_values( $wp_locale->month ), array_values( $wp_locale->month_genitive ) ) );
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

		$extra   = array_diff( $this->words, $other_words );
		$missing = array_diff( $other_words, $this->words );

		if ( array() !== array_filter( $extra, self::has_number( ... ) ) && array() !== array_filter( $missing, self::has_number( ... ) ) ) {
			return false;
		}

		foreach ( $extra as $extra_key => $word ) {
			foreach ( $missing as $missing_key => $other_word ) {
				if ( $this->is_same_word( $word, $other_word ) ) {
					unset( $extra[ $extra_key ], $missing[ $missing_key ] );
					break;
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
	 * @return list<string> Distinct words.
	 */
	private function words( string $title ): array {
		$title = html_entity_decode( $title, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$title = str_replace( array( "'", '’' ), '', $title );
		$title = preg_replace( array_keys( self::TIME_FORMATS ), array_values( self::TIME_FORMATS ), $title ) ?? $title;
		$title = DuplicateMatcher::normalise_title( $title );
		// Without spaces, a number would be part of the word next to it. The signs for year, month and day add nothing.
		$title = preg_replace( array( '/(?<=\p{N})[年月日]|(?<=' . self::UNSPACED . ')(?=\p{N})|(?<=\p{N})(?=' . self::UNSPACED . ')/u', '/ +/' ), ' ', $title ) ?? $title;
		$words = explode( ' ', trim( $title ) );
		$words = preg_replace( array( '/^0+(?=\d)/', '/^(\d+)(?:st|nd|rd|th|er|e)$/' ), array( '', '$1' ), $words );
		$seen  = array();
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
		$bytes   = array_combine( $letters, array_map( 'chr', array_keys( $letters ) ) );
		$a       = strtr( $a, $bytes );
		$b       = strtr( $b, $bytes );
		$edits   = levenshtein( $a, $b );

		// Two edits are allowed in long words, and for swapped letters, as in "theater" and "theatre".
		return 1 === $edits || ( 2 === $edits && ( max( strlen( $a ), strlen( $b ) ) > 8 || count_chars( $a, 1 ) === count_chars( $b, 1 ) ) );
	}
}
