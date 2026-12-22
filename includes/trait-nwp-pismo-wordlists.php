<?php
/**
 * Word lists of the transliterator: the Serbian dictionary (in shards, read when needed), the
 * extended dictionary, newer and sport words, names and places, English words, lorem ipsum.
 * Used by NWP_Pismo_Transliterator; the lists are shared by all its instances in a request.
 *
 * @package NWP_Pismo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Wordlists.
 */
trait NWP_Pismo_Wordlists {

	/**
	 * Loaded dictionary shards.
	 *
	 * @var array
	 */
	protected static $shards = array();

	/**
	 * Word frequency ranks (lazy).
	 *
	 * @var array|null
	 */
	protected static $freq = null;

	/**
	 * Dictionary lookup: 264,000+ common word forms (sharded by the first two letters), plus the
	 * extended dictionary when it is on.
	 *
	 * @param string $lower Lowercase word.
	 * @return bool
	 */
	public static function dictionary_has( $lower ) {
		if ( self::shard_has( 'sr', $lower ) || self::modern_has( $lower ) ) {
			return true;
		}
		return self::$extended && self::dictionary_ext( $lower );
	}

	/**
	 * Use the extended dictionary too (3,000,000+ forms). On for text without diacritics,
	 * where every form counts (verovatnoce → verovatnoće), and for "Check words"; normal
	 * conversion does not need it, so pages are not slowed down.
	 *
	 * @var bool
	 */
	public static $extended = false;

	/**
	 * Extended dictionary only for words that are not English, so English words keep their
	 * behaviour (horse, input, editing stay Latin).
	 *
	 * @param string $lower Lowercase word.
	 * @return bool
	 */
	public static function dictionary_ext( $lower ) {
		return ! self::english_has( $lower ) && self::extended_has( $lower );
	}

	/**
	 * Serbian first names, surnames and places (from the extended dictionary).
	 *
	 * @var string|null
	 */
	protected static $names = null;

	/**
	 * Is the word a Serbian name (first name, surname, place)?
	 *
	 * @param string $lower Lowercase word.
	 * @return bool
	 */
	public static function is_name( $lower ) {
		if ( null === self::$names ) {
			$file        = dirname( __DIR__ ) . '/data/sr-ext/names.php';
			self::$names = is_file( $file ) ? (string) include $file : '';
		}
		return false !== strpos( self::$names, "\n" . $lower . "\n" );
	}

	/**
	 * Common Serbian first names and surnames (lazy).
	 *
	 * @var string|null
	 */
	protected static $common_names = null;

	/**
	 * Is the word a common Serbian first name or surname?
	 *
	 * @param string $lower Lowercase word.
	 * @return bool
	 */
	public static function is_common_name( $lower ) {
		if ( null === self::$common_names ) {
			$file               = dirname( __DIR__ ) . '/data/sr-ext/names-common.php';
			self::$common_names = is_file( $file ) ? (string) include $file : '';
		}
		return false !== strpos( self::$common_names, "\n" . $lower . "\n" );
	}

	/**
	 * Extended dictionary rules (lazy).
	 *
	 * @var array|null
	 */
	protected static $ext_rules = null;

	/**
	 * Results of the extended dictionary in this request.
	 *
	 * @var array
	 */
	protected static $ext_cache = array();

	/**
	 * Loaded stem lists of the extended dictionary.
	 *
	 * @var array
	 */
	protected static $ext_shards = array();

	/**
	 * Is the word a form of a word in the extended Serbian dictionary? Stems are stored with the
	 * endings they take (like a spelling dictionary), so millions of forms take little space:
	 * the word is split into stem + ending and the stem is looked up.
	 *
	 * @param string $lower Lowercase word.
	 * @return bool
	 */
	public static function extended_has( $lower ) {
		if ( isset( self::$ext_cache[ $lower ] ) ) {
			return self::$ext_cache[ $lower ];
		}
		if ( ! preg_match( '/^[a-zčćžšđ]{2,40}$/u', $lower ) ) {
			return false;
		}
		if ( null === self::$ext_rules ) {
			$file            = dirname( __DIR__ ) . '/data/sr-ext/rules.php';
			self::$ext_rules = is_file( $file ) ? (array) include $file : array();
		}
		$found = false;
		if ( self::$ext_rules ) {
			$found = self::ext_match( $lower, null );
			foreach ( self::$ext_rules['pfx'] as $prefix => $flag ) {
				if ( ! $found && 0 === strpos( $lower, $prefix ) && strlen( $lower ) > strlen( $prefix ) + 1 ) {
					$found = self::ext_match( substr( $lower, strlen( $prefix ) ), $flag );
				}
			}
		}
		if ( count( self::$ext_cache ) < 50000 ) {
			self::$ext_cache[ $lower ] = $found;
		}
		return $found;
	}

	/**
	 * Stem + ending lookup.
	 *
	 * @param string      $word Word (without a prefix).
	 * @param string|null $need Flag the stem must also have (prefix).
	 * @return bool
	 */
	protected static function ext_match( $word, $need ) {
		$len   = strlen( $word );
		$sfx   = self::$ext_rules['sfx'];
		$flags = self::ext_flags( $word );
		if ( null !== $flags && ( null === $need || isset( $flags[ $need ] ) ) ) {
			return true;
		}
		$max = min( (int) self::$ext_rules['max'], $len - 1 );
		for ( $k = 0; $k <= $max; $k++ ) {
			$end = 0 === $k ? '' : substr( $word, -$k );
			if ( ! isset( $sfx[ $end ] ) ) {
				continue;
			}
			$base = substr( $word, 0, $len - $k );
			foreach ( $sfx[ $end ] as $strip => $allowed ) {
				$flags = self::ext_flags( $base . $strip );
				if ( null === $flags || ( null !== $need && ! isset( $flags[ $need ] ) ) ) {
					continue;
				}
				foreach ( $flags as $f => $unused ) {
					if ( false !== strpos( $allowed, ',' . $f . ',' ) ) {
						return true;
					}
				}
			}
		}
		return false;
	}

	/**
	 * Flags of a stem in the extended dictionary (null: no such stem).
	 *
	 * @param string $stem Stem.
	 * @return array|null
	 */
	protected static function ext_flags( $stem ) {
		static $memo = array();
		if ( isset( $memo[ $stem ] ) || array_key_exists( $stem, $memo ) ) {
			return $memo[ $stem ];
		}
		$flags = null;
		if ( preg_match( '/^[a-zčćžšđ]{2,}$/u', $stem ) ) {
			$key = 'sr-ext/' . strtr(
				mb_substr( $stem, 0, 2 ),
				array(
					'č' => 'c1',
					'ć' => 'c2',
					'š' => 's1',
					'ž' => 'z1',
					'đ' => 'd1',
				)
			);
			if ( ! isset( self::$ext_shards[ $key ] ) ) {
				$file                     = dirname( __DIR__ ) . '/data/' . $key . '.php';
				self::$ext_shards[ $key ] = is_file( $file ) ? (array) include $file : array();
			}
			if ( isset( self::$ext_shards[ $key ][ $stem ] ) ) {
				$list  = self::$ext_shards[ $key ][ $stem ];
				$flags = '' === $list ? array() : array_flip( explode( ',', $list ) );
			}
		}
		if ( count( $memo ) < 50000 ) {
			$memo[ $stem ] = $flags;
		}
		return $flags;
	}

	/**
	 * Newer Serbian words (includes/data-modern.php).
	 *
	 * @var string|null
	 */
	protected static $modern = null;

	/**
	 * Is the word in the list of newer Serbian words?
	 *
	 * @param string $lower Lowercase word.
	 * @return bool
	 */
	public static function modern_has( $lower ) {
		if ( null === self::$modern ) {
			$file         = __DIR__ . '/data-modern.php';
			self::$modern = is_file( $file ) ? (string) include $file : '';
		}
		return false !== strpos( self::$modern, "\n" . $lower . "\n" );
	}

	/**
	 * Is the word one of the Serbian sport and fitness words (the "sport" block of data-modern.php,
	 * made by dev/tools/build_sport.py)?
	 *
	 * @param string $lower Lowercase word.
	 * @return bool
	 */
	public static function sport_has( $lower ) {
		static $sport = null;
		if ( null === $sport ) {
			self::modern_has( '' );
			$at    = strpos( self::$modern, "\n=sport=\n" );
			$sport = false === $at ? '' : substr( self::$modern, $at + 8 );
		}
		return false !== strpos( $sport, "\n" . $lower . "\n" );
	}

	/**
	 * Is the word in the English word list (75,000+ words that are not Serbian)?
	 *
	 * @param string $lower Lowercase word.
	 * @return bool
	 */
	public static function english_has( $lower ) {
		return strlen( $lower ) > 2 && self::shard_has( 'en', $lower );
	}

	/**
	 * Common English words that are also Serbian word forms (red, king, life, gold, standard).
	 *
	 * @var string|null
	 */
	protected static $both = null;

	/**
	 * Is the word a common English word that is also a Serbian word form (file, data, format, table)?
	 * Such words decide nothing when telling an English sentence from a Serbian one.
	 *
	 * @param string $lower Lowercase word.
	 * @return bool
	 */
	public static function both_has( $lower ) {
		if ( null === self::$neutral ) {
			$file          = dirname( __DIR__ ) . '/data/en/neutral.php';
			self::$neutral = is_file( $file ) ? (string) include $file : '';
		}
		return false !== strpos( self::$neutral, "\n" . $lower . "\n" );
	}

	/**
	 * Words written the same in English and Serbian (data/en/neutral.php).
	 *
	 * @var string|null
	 */
	protected static $neutral = null;

	/**
	 * Is the word also a common English word (used only next to other English words)?
	 *
	 * @param string $lower Lowercase word.
	 * @return bool
	 */
	public static function english_also( $lower ) {
		if ( null === self::$both ) {
			$file       = dirname( __DIR__ ) . '/data/en/both.php';
			self::$both = is_file( $file ) ? (string) include $file : '';
		}
		return false !== strpos( self::$both, "\n" . $lower . "\n" ) || self::english_has( $lower );
	}

	/**
	 * Look a word up in a sharded word list (data/{lang}/{first two letters}.php).
	 *
	 * @param string $lang  'sr' or 'en'.
	 * @param string $lower Lowercase word.
	 * @return bool
	 */
	protected static function shard_has( $lang, $lower ) {
		if ( ! preg_match( '/^[a-zčćžšđ]{2,}$/u', $lower ) ) {
			return false;
		}
		$key = $lang . '/' . strtr(
			mb_substr( $lower, 0, 2 ),
			array(
				'č' => 'c1',
				'ć' => 'c2',
				'š' => 's1',
				'ž' => 'z1',
				'đ' => 'd1',
			)
		);
		if ( ! isset( self::$shards[ $key ] ) ) {
			$file                 = dirname( __DIR__ ) . '/data/' . $key . '.php';
			self::$shards[ $key ] = is_file( $file ) ? (string) include $file : '';
		}
		return '' !== self::$shards[ $key ] && false !== strpos( self::$shards[ $key ], "\n" . $lower . "\n" );
	}

	/**
	 * Lorem ipsum word lists (lazy).
	 *
	 * @var array|null
	 */
	protected static $lorem = null;

	/**
	 * Lorem ipsum lists: [ strong, weak ] as "\nword\n" strings.
	 *
	 * @return array
	 */
	protected static function lorem() {
		if ( null === self::$lorem ) {
			$data        = include __DIR__ . '/data-lorem.php';
			self::$lorem = is_array( $data ) ? $data : array(
				'strong' => '',
				'weak'   => '',
			);
		}
		return self::$lorem;
	}

	/**
	 * A word that exists only in placeholder text (lorem, ipsum, consectetur …).
	 *
	 * @param string $lower Lowercase word.
	 * @return bool
	 */
	public static function lorem_strong( $lower ) {
		$l = self::lorem();
		return strlen( $lower ) > 2 && false !== strpos( $l['strong'], "\n" . $lower . "\n" );
	}

	/**
	 * Is the fragment placeholder text (Lorem ipsum)? Most of its words are Lorem ipsum
	 * words and at least two of them never occur in Serbian or English.
	 *
	 * @param string $text Text.
	 * @return bool
	 */
	public static function looks_lorem( $text ) {
		if ( false === stripos( (string) $text, 'or' ) && false === stripos( (string) $text, 'um' ) && false === stripos( (string) $text, 'is' ) ) {
			return false; // Fast path: almost every Lorem ipsum text contains one of these.
		}
		if ( ! preg_match_all( '/[a-zA-Z]+/', (string) $text, $m ) ) {
			return false;
		}
		$l      = self::lorem();
		$total  = 0;
		$lorem  = 0;
		$strong = array();
		foreach ( $m[0] as $w ) {
			$w = strtolower( $w );
			++$total;
			if ( strlen( $w ) > 2 && false !== strpos( $l['strong'], "\n" . $w . "\n" ) ) {
				++$lorem;
				$strong[ $w ] = true;
			} elseif ( false !== strpos( $l['weak'], "\n" . $w . "\n" ) ) {
				++$lorem;
			}
		}
		if ( ! $strong ) {
			return false;
		}
		return ( count( $strong ) >= 2 || $total <= 2 ) && $lorem / $total >= 0.6;
	}

	/**
	 * Does the fragment contain at least two words that occur only in placeholder text?
	 *
	 * @param string $text Text.
	 * @return bool
	 */
	public static function has_lorem_words( $text ) {
		if ( false === stripos( (string) $text, 'or' ) && false === stripos( (string) $text, 'um' ) && false === stripos( (string) $text, 'is' ) ) {
			return false;
		}
		if ( ! preg_match_all( '/[a-zA-Z]{3,}/', (string) $text, $m ) ) {
			return false;
		}
		$l = self::lorem();
		$n = 0;
		foreach ( array_unique( array_map( 'strtolower', $m[0] ) ) as $w ) {
			if ( false !== strpos( $l['strong'], "\n" . $w . "\n" ) && ++$n >= 2 ) {
				return true;
			}
		}
		return false;
	}
}
