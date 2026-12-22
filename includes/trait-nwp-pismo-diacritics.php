<?php
/**
 * Text without diacritics: zivot → život, medju → među, sta → šta (used by NWP_Pismo_Transliterator).
 *
 * @package NWP_Pismo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Diacritics.
 */
trait NWP_Pismo_Diacritics {

	/**
	 * Restore diacritics of a word written without them (zivot → život, medju → među),
	 * using the dictionary. Returns null when no Serbian form is found.
	 *
	 * @param string $lower Lowercase word without diacritics.
	 * @return string|null
	 */
	protected function restore_diacritics( $lower, $name = false ) {
		// Split into options per position: c → c/č/ć, s → s/š, z → z/ž, dj → dj/đ.
		$chars = self::chars( $lower );
		$slots = array();
		$n     = count( $chars );
		for ( $i = 0; $i < $n; $i++ ) {
			$c = $chars[ $i ];
			if ( 'd' === $c && $i + 1 < $n && 'j' === $chars[ $i + 1 ] ) {
				$slots[] = array( 'dj', 'đ' );
				++$i;
			} elseif ( 'c' === $c ) {
				$slots[] = array( 'c', 'č', 'ć' );
			} elseif ( 's' === $c ) {
				$slots[] = array( 's', 'š' );
			} elseif ( 'z' === $c ) {
				$slots[] = array( 'z', 'ž' );
			} else {
				$slots[] = array( $c );
			}
		}
		$combos = 1;
		foreach ( $slots as $opts ) {
			$combos *= count( $opts );
			if ( $combos > 729 ) {
				return null; // Too many possibilities; do not guess.
			}
		}
		if ( 1 === $combos ) {
			return null;
		}
		// Breadth-first by number of changed letters, so the smallest correction wins.
		$variants = array( array( '', 0 ) );
		foreach ( $slots as $opts ) {
			$next = array();
			foreach ( $variants as $v ) {
				foreach ( $opts as $k => $o ) {
					$next[] = array( $v[0] . $o, $v[1] + ( $k > 0 ? 1 : 0 ) );
				}
			}
			$variants = $next;
		}
		// Stable order (same result on PHP 7 and 8): fewer changes first, then the order generated.
		foreach ( $variants as $i => $v ) {
			$variants[ $i ][2] = $i;
		}
		usort(
			$variants,
			static function ( $a, $b ) {
				$by_first = $a[1] - $b[1];
				return $by_first ? $by_first : $a[2] - $b[2];
			}
		);
		// Names only (see names_context()): a common Serbian name first (Čolić, not Colić; Petrović, not
		// Petrovič), then any known name with the smallest change; -ić wins over -ič for surnames.
		if ( $name ) {
			$found = array();
			foreach ( $variants as $v ) {
				if ( self::is_name( $v[0] ) ) {
					if ( self::is_common_name( $v[0] ) ) {
						return $v[0];
					}
					$found[] = $v[0];
				}
			}
			if ( ! $found ) {
				return null;
			}
			foreach ( $found as $f ) {
				if ( 'ić' === mb_substr( $f, -2 ) ) {
					return $f;
				}
			}
			return $found[0];
		}
		// A sport word wins over a rarer ordinary one (bucice → bučice, not bučiće).
		if ( ! self::sport_has( $lower ) ) {
			foreach ( $variants as $v ) {
				if ( $v[1] > 0 && self::sport_has( $v[0] ) ) {
					return $v[0];
				}
			}
		}
		if ( null === self::$freq ) {
			self::$freq = include __DIR__ . '/data-frequency.php';
		}
		$best      = null;
		$best_rank = PHP_INT_MAX;
		$first     = null;
		foreach ( $variants as $v ) {
			if ( ! self::dictionary_has( $v[0] ) ) {
				continue;
			}
			if ( null === $first && $v[1] > 0 ) {
				$first = $v[0];
			}
			$rank = isset( self::$freq[ $v[0] ] ) ? self::$freq[ $v[0] ] : PHP_INT_MAX;
			if ( $rank < $best_rank ) {
				$best      = $v[0];
				$best_rank = $rank;
			}
		}
		if ( null !== $best ) {
			return $best === $lower ? null : $best; // The most frequent form wins (sta → šta, kuca → kuća).
		}
		// No frequency data: keep a valid original, otherwise the smallest correction.
		return self::dictionary_has( $lower ) ? null : $first;
	}
}
