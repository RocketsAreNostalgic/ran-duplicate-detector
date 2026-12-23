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
	private const IGNORED_WORDS = array( 'a', 'an', 'and', 'the' );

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
		$this->words = self::words( $title );
	}

	/**
	 * Tells whether another title is likely to name the same thing.
	 *
	 * @param string $other Title of an existing post.
	 * @return bool Whether the titles are similar.
	 */
	public function is_similar_to( string $other ): bool {
		$other_words = self::words( $other );
		$extra       = array_diff( $this->words, $other_words );
		$missing     = array_diff( $other_words, $this->words );

		if ( array() !== array_filter( $extra, self::has_number( ... ) ) && array() !== array_filter( $missing, self::has_number( ... ) ) ) {
			return false;
		}

		foreach ( $extra as $extra_key => $word ) {
			foreach ( $missing as $missing_key => $other_word ) {
				if ( self::is_same_word( $word, $other_word ) ) {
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
	private static function words( string $title ): array {
		$title = html_entity_decode( $title, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$title = str_replace( array( "'", '’' ), '', $title );
		$title = preg_replace( '/\b(\d{1,2})(?::00)?\s*([ap])\.?m\b/i', '$1$2m', $title ) ?? $title;
		$words = array_unique( explode( ' ', DuplicateMatcher::normalise_title( $title ) ) );
		$words = preg_replace( array( '/^0+(?=\d)/', '/^(\d+)(?:st|nd|rd|th)$/' ), array( '', '$1' ), $words );
		$kept  = array_diff( $words, self::IGNORED_WORDS );

		return array_values( array() === $kept ? $words : $kept );
	}

	/**
	 * Tells whether a word has a number in it.
	 *
	 * @param string $word Word to check.
	 * @return bool Whether it has a digit.
	 */
	private static function has_number( string $word ): bool {
		return 1 === preg_match( '/\d/', $word );
	}

	/**
	 * Tells whether a title has at least two words that aren't numbers.
	 *
	 * @param array<string> $words Words of the title.
	 * @return bool Whether the title says enough to be recognized inside another.
	 */
	private static function is_specific( array $words ): bool {
		return count( array_filter( $words, static fn( string $word ): bool => ! self::has_number( $word ) ) ) > 1;
	}

	/**
	 * Tells whether two words differ only by spelling, or one shortens the other.
	 *
	 * @param string $a First word.
	 * @param string $b Second word.
	 * @return bool Whether they are likely the same word.
	 */
	private static function is_same_word( string $a, string $b ): bool {
		if ( self::has_number( $a ) || self::has_number( $b ) ) {
			return false;
		}

		// Some languages don't put spaces between words.
		if ( 1 === preg_match( '/[^\x00-\x7F]/', $a . $b ) ) {
			return str_contains( $a, $b ) || str_contains( $b, $a );
		}

		if ( $a[0] !== $b[0] ) {
			return false;
		}

		// A two-letter abbreviation, such as "MD" for "Maryland".
		list( $short, $long ) = strlen( $a ) < strlen( $b ) ? array( $a, $b ) : array( $b, $a );
		if ( 2 === strlen( $short ) ) {
			return strlen( $long ) > 3 && str_contains( substr( $long, 1 ), $short[1] );
		}
		if ( strlen( $short ) < 5 ) {
			return false;
		}

		$edits = levenshtein( $a, $b );

		// Two edits are allowed in long words, and for swapped letters, as in "theater" and "theatre".
		return 1 === $edits || ( 2 === $edits && ( strlen( $long ) > 8 || count_chars( $a, 1 ) === count_chars( $b, 1 ) ) );
	}
}
