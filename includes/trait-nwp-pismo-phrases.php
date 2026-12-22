<?php
/**
 * Built-in multi-word names (Red Bull, hip thrust, leg dan): stay in Latin as a whole or are written
 * in Cyrillic by pronunciation (used by NWP_Pismo_Transliterator).
 *
 * @package NWP_Pismo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Phrases.
 */
trait NWP_Pismo_Phrases {

	/**
	 * Compiles the built-in multi-word names into one regex (longest first). The last word may carry
	 * a Serbian case ending (Air Serbiom, Rolling Stonese, u Real Madridu).
	 *
	 * @param string[] $latin Phrases that stay in Latin.
	 * @param array    $cyr   Phrase => Cyrillic.
	 * @param string[] $leads First words of the names written in lower case (hip thrust, leg dan).
	 * @return array [ regex, map, regex of the first words or '' ]
	 */
	protected function compile_phrases( array $latin, array $cyr, array $leads = array() ) {
		$map = array();
		foreach ( $latin as $p ) {
			$map[ self::lower( $p ) ] = '';
		}
		foreach ( $cyr as $p => $c ) {
			$map[ self::lower( $p ) ] = $c;
		}
		if ( ! $map ) {
			return array( '', array(), '' );
		}
		$keys = array_keys( $map );
		usort(
			$keys,
			static function ( $a, $b ) {
				$by_length = strlen( $b ) - strlen( $a );
				return $by_length ? $by_length : strcmp( $a, $b );
			}
		);
		$alts = array();
		foreach ( $keys as $k ) {
			// Spaces match any single space or hyphen variation; a case ending (1–5 Latin letters) may follow.
			$q = str_replace( array( '\ ', '\-' ), array( '[ \-]', '[ \-]' ), preg_quote( $k, '~' ) );
			if ( preg_match( '/[aeo]$/', $k ) ) {
				$q = substr( $q, 0, -1 ) . '(?:' . substr( $k, -1 ) . '|(?=[a-z]))'; // Air Serbi-om, Barcelon-u.
			}
			$alts[] = $q;
		}
		$regex = '~(?<![\p{L}\p{N}])(' . implode( '|', $alts ) . ')(-?[a-z]{1,5})?(?![\p{L}\p{N}])~iu';
		$leads = $leads ? '~(?<![\p{L}\p{N}])(?:' . implode(
			'|',
			array_map(
				static function ( $w ) {
					return preg_quote( $w, '~' );
				},
				$leads
			)
		) . ')[ \-]\p{L}~iu' : '';
		return array( $regex, $map, $leads );
	}

	/**
	 * Built-in multi-word names in a text: Latin ones stay, Cyrillic ones are written by pronunciation.
	 *
	 * @param string $text Text (already without user-protected names).
	 * @return string
	 */
	protected function apply_phrases( $text ) {
		list( $regex, $map, $leads ) = $this->phrases;
		// Cheap pre-check: names start with a capital letter followed by a space or a second word; sport
		// names are written in lower case, so the first word of one of them is enough (hip thrust, leg dan).
		if ( '' === $regex || ( ! preg_match( '/\p{Lu}[\p{L}\d\'&.]*[ \-]\S/u', $text ) && ( '' === $leads || ! preg_match( $leads, $text ) ) ) ) {
			return $this->to_cyrillic_unprotected( $text );
		}
		$out    = '';
		$cursor = 0;
		if ( preg_match_all( $regex, $text, $mm, PREG_OFFSET_CAPTURE | PREG_SET_ORDER ) ) {
			foreach ( $mm as $m ) {
				$off     = $m[0][1];
				$out    .= $this->to_cyrillic_unprotected( substr( $text, $cursor, $off - $cursor ) );
				$key     = self::lower( preg_replace( '/[ \-]+/', ' ', $m[1][0] ) );
				$cyr     = '';
				$dropped = false;
				foreach ( array( $key, $key . 'a', $key . 'e', $key . 'o' ) as $i => $k ) {
					if ( isset( $map[ $k ] ) ) {
						$cyr     = $map[ $k ];
						$dropped = $i > 0;
						break;
					}
				}
				if ( $dropped && '' !== $cyr ) {
					$cyr = mb_substr( $cyr, 0, -1 );
				}
				$end = isset( $m[2] ) && '' !== $m[2][0] ? $m[2][0] : '';
				if ( '' === $cyr ) {
					// Stays in Latin; a Serbian ending after a hyphen is written in Cyrillic, as after a single
					// name (hip thrust-у, Red Bull-а), an ending without a hyphen stays as written (Air Serbiom).
					$out .= '-' === substr( $end, 0, 1 ) ? $m[1][0] . '-' . $this->word( substr( $end, 1 ) ) : $m[0][0];
				} else {
					// Written in capitals (LEG DAN → ЛЕГ ДАН) or with a capital letter at the start of a
					// sentence (Leg dan → Лег дан).
					if ( preg_match( '/\p{Lu}{2}/u', $m[1][0] ) && mb_strtoupper( $m[1][0] ) === $m[1][0] ) {
						$cyr = mb_strtoupper( $cyr );
					} elseif ( preg_match( '/^\p{Lu}/u', $m[1][0] ) && ! preg_match( '/^\p{Lu}/u', $cyr ) ) {
						$cyr = mb_strtoupper( mb_substr( $cyr, 0, 1 ) ) . mb_substr( $cyr, 1 );
					}
					$out .= $cyr . strtr( ltrim( $end, '-' ), self::LAT_CYR );
				}
				$cursor = $off + strlen( $m[0][0] );
			}
		}
		return $out . $this->to_cyrillic_unprotected( substr( $text, $cursor ) );
	}
}
