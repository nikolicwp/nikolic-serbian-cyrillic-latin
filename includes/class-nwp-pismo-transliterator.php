<?php
/**
 * Serbian Cyrillic ↔ Latin transliteration engine.
 *
 * Cyrillic → Latin is lossless and always correct.
 * Latin → Cyrillic uses digraph rules plus a dictionary of exceptions
 * (nadživeti → надживети, injekcija → инјекција, ...), skips foreign words,
 * brands, Roman numerals, URLs, e-mail addresses, shortcodes and placeholders.
 *
 * @package NWP_Pismo
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/trait-nwp-pismo-wordlists.php';
require_once __DIR__ . '/trait-nwp-pismo-diacritics.php';
require_once __DIR__ . '/trait-nwp-pismo-phrases.php';

/**
 * Transliterator.
 */
class NWP_Pismo_Transliterator {

	use NWP_Pismo_Wordlists;
	use NWP_Pismo_Diacritics;
	use NWP_Pismo_Phrases;

	/** Cyrillic → Latin, lowercase. */
	const CYR_LAT = array(
		'а' => 'a',
		'б' => 'b',
		'в' => 'v',
		'г' => 'g',
		'д' => 'd',
		'ђ' => 'đ',
		'е' => 'e',
		'ж' => 'ž',
		'з' => 'z',
		'и' => 'i',
		'ј' => 'j',
		'к' => 'k',
		'л' => 'l',
		'љ' => 'lj',
		'м' => 'm',
		'н' => 'n',
		'њ' => 'nj',
		'о' => 'o',
		'п' => 'p',
		'р' => 'r',
		'с' => 's',
		'т' => 't',
		'ћ' => 'ć',
		'у' => 'u',
		'ф' => 'f',
		'х' => 'h',
		'ц' => 'c',
		'ч' => 'č',
		'џ' => 'dž',
		'ш' => 'š',
		'А' => 'A',
		'Б' => 'B',
		'В' => 'V',
		'Г' => 'G',
		'Д' => 'D',
		'Ђ' => 'Đ',
		'Е' => 'E',
		'Ж' => 'Ž',
		'З' => 'Z',
		'И' => 'I',
		'Ј' => 'J',
		'К' => 'K',
		'Л' => 'L',
		'Љ' => 'Lj',
		'М' => 'M',
		'Н' => 'N',
		'Њ' => 'Nj',
		'О' => 'O',
		'П' => 'P',
		'Р' => 'R',
		'С' => 'S',
		'Т' => 'T',
		'Ћ' => 'Ć',
		'У' => 'U',
		'Ф' => 'F',
		'Х' => 'H',
		'Ц' => 'C',
		'Ч' => 'Č',
		'Џ' => 'Dž',
		'Ш' => 'Š',
		// Macedonian.
		'ѓ' => 'ǵ',
		'Ѓ' => 'Ǵ',
		'ќ' => 'ḱ',
		'Ќ' => 'Ḱ',
		'ѕ' => 'dz',
		'Ѕ' => 'Dz',
		// Russian / other Cyrillic letters that can appear in Serbian texts (names, quotes).
		'я' => 'ja',
		'Я' => 'Ja',
		'ю' => 'ju',
		'Ю' => 'Ju',
		'ё' => 'jo',
		'Ё' => 'Jo',
		'й' => 'j',
		'Й' => 'J',
		'ы' => 'y',
		'Ы' => 'Y',
		'э' => 'e',
		'Э' => 'E',
		'щ' => 'šč',
		'Щ' => 'Šč',
		'ъ' => '',
		'Ъ' => '',
		'ь' => '',
		'Ь' => '',
		'є' => 'je',
		'Є' => 'Je',
		'і' => 'i',
		'І' => 'I',
		'ї' => 'ji',
		'Ї' => 'Ji',
		'ґ' => 'g',
		'Ґ' => 'G',
	);

	/** Latin → Cyrillic, lowercase single letters. */
	const LAT_CYR = array(
		'a' => 'а',
		'b' => 'б',
		'v' => 'в',
		'g' => 'г',
		'd' => 'д',
		'đ' => 'ђ',
		'e' => 'е',
		'ž' => 'ж',
		'z' => 'з',
		'i' => 'и',
		'j' => 'ј',
		'k' => 'к',
		'l' => 'л',
		'm' => 'м',
		'n' => 'н',
		'o' => 'о',
		'p' => 'п',
		'r' => 'р',
		's' => 'с',
		't' => 'т',
		'ć' => 'ћ',
		'u' => 'у',
		'f' => 'ф',
		'h' => 'х',
		'c' => 'ц',
		'č' => 'ч',
		'š' => 'ш',
	);

	/** English function words that always mark a fragment as English (never Serbian words). */
	const EN_STOPWORDS = array(
		'the'   => 1,
		'and'   => 1,
		'of'    => 1,
		'for'   => 1,
		'with'  => 1,
		'your'  => 1,
		'you'   => 1,
		'this'  => 1,
		'that'  => 1,
		'is'    => 1,
		'are'   => 1,
		'was'   => 1,
		'were'  => 1,
		'be'    => 1,
		'been'  => 1,
		'has'   => 1,
		'have'  => 1,
		'will'  => 1,
		'from'  => 1,
		'by'    => 1,
		'at'    => 1,
		'it'    => 1,
		'its'   => 1,
		'our'   => 1,
		'we'    => 1,
		'they'  => 1,
		'their' => 1,
		'my'    => 1,
		'in'    => 1,
		'an'    => 1,
		'not'   => 1,
		'all'   => 1,
	);

	/** Short words written the same in English and Serbian (a/а, to/то, on/он …): neutral when deciding whether a phrase is English. */
	const EN_SR_NEUTRAL = array(
		'a'       => 1,
		'to'      => 1,
		'on'      => 1,
		'do'      => 1,
		'no'      => 1,
		'me'      => 1,
		'pa'      => 1,
		'link'    => 1,
		'linkovi' => 1,
	);

	/** ISO 4217 currency codes (and a few crypto tickers) – written in Latin in Cyrillic texts too. */
	const CURRENCIES = array(
		'RSD'  => 1,
		'EUR'  => 1,
		'USD'  => 1,
		'CHF'  => 1,
		'GBP'  => 1,
		'BAM'  => 1,
		'MKD'  => 1,
		'HRK'  => 1,
		'HUF'  => 1,
		'RON'  => 1,
		'BGN'  => 1,
		'CZK'  => 1,
		'PLN'  => 1,
		'DKK'  => 1,
		'SEK'  => 1,
		'NOK'  => 1,
		'ISK'  => 1,
		'ALL'  => 1,
		'MDL'  => 1,
		'UAH'  => 1,
		'RUB'  => 1,
		'BYN'  => 1,
		'TRY'  => 1,
		'GEL'  => 1,
		'AMD'  => 1,
		'AZN'  => 1,
		'KZT'  => 1,
		'CAD'  => 1,
		'AUD'  => 1,
		'NZD'  => 1,
		'JPY'  => 1,
		'CNY'  => 1,
		'HKD'  => 1,
		'SGD'  => 1,
		'KRW'  => 1,
		'INR'  => 1,
		'IDR'  => 1,
		'THB'  => 1,
		'MYR'  => 1,
		'PHP'  => 1,
		'VND'  => 1,
		'TWD'  => 1,
		'AED'  => 1,
		'SAR'  => 1,
		'QAR'  => 1,
		'KWD'  => 1,
		'ILS'  => 1,
		'EGP'  => 1,
		'ZAR'  => 1,
		'BRL'  => 1,
		'MXN'  => 1,
		'ARS'  => 1,
		'CLP'  => 1,
		'COP'  => 1,
		'XAU'  => 1,
		'XAG'  => 1,
		'BTC'  => 1,
		'ETH'  => 1,
		'USDT' => 1,
		'USDC' => 1,
	);

	/** Latin digraphs → Cyrillic. */
	const DIGRAPHS = array(
		'lj' => 'љ',
		'nj' => 'њ',
		'dž' => 'џ',
	);

	/** Cyrillic lowercase → uppercase. */
	const CYR_UPPER = array(
		'а' => 'А',
		'б' => 'Б',
		'в' => 'В',
		'г' => 'Г',
		'д' => 'Д',
		'ђ' => 'Ђ',
		'е' => 'Е',
		'ж' => 'Ж',
		'з' => 'З',
		'и' => 'И',
		'ј' => 'Ј',
		'к' => 'К',
		'л' => 'Л',
		'љ' => 'Љ',
		'м' => 'М',
		'н' => 'Н',
		'њ' => 'Њ',
		'о' => 'О',
		'п' => 'П',
		'р' => 'Р',
		'с' => 'С',
		'т' => 'Т',
		'ћ' => 'Ћ',
		'у' => 'У',
		'ф' => 'Ф',
		'х' => 'Х',
		'ц' => 'Ц',
		'ч' => 'Ч',
		'џ' => 'Џ',
		'ш' => 'Ш',
	);

	/** Latin uppercase → lowercase for the Serbian alphabet. */
	const LAT_LOWER = array(
		'A' => 'a',
		'B' => 'b',
		'C' => 'c',
		'Č' => 'č',
		'Ć' => 'ć',
		'D' => 'd',
		'Đ' => 'đ',
		'E' => 'e',
		'F' => 'f',
		'G' => 'g',
		'H' => 'h',
		'I' => 'i',
		'J' => 'j',
		'K' => 'k',
		'L' => 'l',
		'M' => 'm',
		'N' => 'n',
		'O' => 'o',
		'P' => 'p',
		'R' => 'r',
		'S' => 's',
		'Š' => 'š',
		'T' => 't',
		'U' => 'u',
		'V' => 'v',
		'Z' => 'z',
		'Ž' => 'ž',
		'Q' => 'q',
		'W' => 'w',
		'X' => 'x',
		'Y' => 'y',
	);

	/** English function words too short for the word lists; Latin only between two Latin words. */
	const ENGLISH_SHORT = array(
		'to'  => 1,
		'of'  => 1,
		'on'  => 1,
		'in'  => 1,
		'at'  => 1,
		'by'  => 1,
		'or'  => 1,
		'and' => 1,
		'the' => 1,
		'a'   => 1,
		'an'  => 1,
		'for' => 1,
		'is'  => 1,
		'it'  => 1,
		'as'  => 1,
		'up'  => 1,
		'me'  => 1,
		'my'  => 1,
		'we'  => 1,
		'you' => 1,
		'no'  => 1,
		'so'  => 1,
		'do'  => 1,
		'go'  => 1,
		'if'  => 1,
		'be'  => 1,
		'all' => 1,
		'now' => 1,
		'new' => 1,
		'out' => 1,
	);

	/**
	 * Regex of fragments that are never transliterated to Cyrillic.
	 */
	const PROTECT_REGEX = '~
		\[nwp_pismo_bez\].*?\[/nwp_pismo_bez\]                                  # explicit "do not transliterate" region
		| \[/?[a-zA-Z0-9_-]+(?:\s[^\[\]]*)?/?\]                      # shortcode tags
		| (?:https?|ftp)://[^\s<>"\'\)\]]+                           # URLs
		| \bwww\.[^\s<>"\'\)\]]+                                    # www.domain
		| [\p{L}\p{N}._%+-]+@[\p{L}\p{N}.-]+\.[\p{L}]{2,}            # e-mail (also with č ć š ž đ or Cyrillic)
		| \b[a-zA-Z0-9-]+(?:\.[a-zA-Z0-9-]+)*\.(?:com|net|org|rs|срб|info|biz|io|co|eu|me|dev|app|shop|online|store|site|ba|hr|me|mk|si|de|at|ch|uk|us|ru)\b(?:/[^\s<>"\']*)?  # domains
		| &\#?[a-zA-Z0-9]+;                                         # HTML entities
		| %(?:\d+\$)?[-+0-9.]*[sdfuxXboceEgG%]                       # printf placeholders
		| \{\{.*?\}\}                                               # {{ templates }}
		| \{[a-zA-Z0-9_.-]+\}                                       # {placeholders}
		| \#[a-zA-Z0-9_-]+                                          # #hashtags, #anchors
		| (?<![\w.@])@[a-zA-Z0-9_.]{2,}                              # @profiles (Instagram, X …)
		| (?<![\w-])[a-z]{2,3}[-_](?:Latn|Cyrl)(?:[-_][A-Z]{2})?(?![\w-])  # language tags: sr-Latn, sr-Cyrl-RS
		| (?<![\w-])[a-z]{2}[-_][A-Z]{2}(?![\w-])                   # locales: en-US, sr_RS
		| \b(?:X{0,4}S|S|M|L|X{0,4}L|\dXL)(?:\s*[,/]\s*(?:X{0,4}S|S|M|L|X{0,4}L|\dXL)){2,}\b  # sizes: XS, S, M, L, XL, XXL
		| \b(?=[A-Z0-9]*[0-9])(?=[A-Z0-9]*[A-Z])[A-Z0-9]{2,32}\b      # codes: F2Q6, 9ABP, MP3, 5G, 3D, tracking numbers 1Z999AA10123456784
		| \b(?:wc_[a-z]+_[A-Za-z0-9]+|(?=[A-Za-z0-9_]*[0-9])[A-Za-z0-9]+(?:_[A-Za-z0-9]+)+)\b  # identifiers: wc_order_VOl2ebelw7bYR, item_42
		| \b(?=[A-Za-z]*[0-9])(?=[A-Za-z0-9]*[a-z])(?=[A-Za-z0-9]+[A-Z])[A-Za-z0-9]{6,}\b  # keys and transaction IDs: VOl2ebelw7bYR, aB3dE9fG (a capital inside the word)
		| \b[A-Z]{2}\d{2}[A-Z0-9]{11,30}\b                           # IBAN: RS35260005601001611379
		| \b(?=[a-z])(?=[a-z0-9-]*[0-9])[a-z0-9]+(?:-[a-z0-9]+)*\b    # lower-case codes with a digit: mp3, h264, utf8, a8f3kq, leto2024, ab-123 (no Serbian word has a digit; 18h, 5kg start with the digit and keep converting)
		| \b(?=[A-Za-z0-9]{6,}\b)(?!(?:[0-9]+(?:[xXh]|[cmdk]?m))+[0-9]+[a-z]{0,3}\b)[0-9]+[A-Za-z]+[0-9][A-Za-z0-9]*\b  # codes that start with a digit and carry a digit after a letter: order numbers 155523eb8189 (measures keep converting: 1000m2, 1500cm3, 12h30min, 4x100m, 50x70cm)
		| \b(?=[0-9a-f]{8,}\b)[0-9]+[a-f]+\b                          # long hexadecimal codes that end in letters: 1550abcdefab, 13394bcbd (also catches a rare joined 20000dece)
		| \b\d-D\b(?![\p{L}-])                                        # 3-D (Secure); 5-A, 7-B (school classes) keep converting
		| \b(?:og|fb|twitter|article|product):[a-z_]+(?::[a-z_]+)*\b    # meta property names: og:image, twitter:card
		| (?<![^\s(,;])\.[a-z][a-z0-9-]{1,14}\b(?![\p{L}.])         # a domain ending or file type on its own: .local, .test, .pdf
		| (?<![\p{L}\p{N}/.:\w-])/[a-z0-9_.-]+/[a-z0-9_.-]+(?:/[a-z0-9_.-]*)*(?![\p{L}\p{N}])  # paths written in the text: /dokumentacija/pismo/podesavanja/ (at least two parts; "kupac /korisnik/" keeps converting)
		| (?<![\p{L}\p{N}/.:\w-])/(?:lat|cir)/(?![\p{L}\p{N}])        # the script prefixes /lat/ and /cir/
		| \b(?:Ph\.D|M\.Sc|B\.Sc|M\.A|B\.A|D\.Sc|M\.D|LL\.M|M\.Phil|Dr\.Sc)\.?(?![\p{L}])   # academic titles with dots: Ph.D., M.Sc.
		| \b(?<ident>[a-z0-9]+(?:[._][a-z0-9]+)+)\b                    # user names with . or _: marko.petrovic, milan_nikolic (not a Serbian word with a mnemonic underscore: za_meni)
		| (?i:(?:korisni[čc]ko\s+ime|username|user\s*name|login|lozinka|[šs]ifra|password|kod|code|token|корисничко\s+име|лозинка|шифра|код|токен|пријава)\s*[:：]\s*|(?:korisni[čc]ko\s+ime|username|user\s*name|корисничко\s+име)\s+(?:je|is|је)\s+)\K[^\s<>"\'<]+  # the value after a credential label, Latin or Cyrillic: "Korisničko ime: markop", "Корисничко име: markop", "Username is markop"
		| (?i:\b(?:login|user_login|log|username|user)=)\K[^\s&<>"\']+  # the value of a login parameter in a link: ?login=markop
		~xsu';

	/**
	 * Options.
	 *
	 * @var array
	 */
	protected $opts = array(
		'dj_mode'       => false, // "Ošišana latinica": text without diacritics (dj → đ, c → č/ć ... via dictionary).
		'dictionary'    => true,  // Use the built-in Serbian dictionary.
		'exceptions'    => array(), // latin (lowercase) => cyrillic (lowercase).
		'ignore'        => array(), // lowercase words that stay in Latin.
		'apps_cyrillic' => null,  // App names in Cyrillic text: false = Latin (Viber, na Viberu), true = by pronunciation (Вајбер, на Вајберу). Null = from the settings.
	);

	/**
	 * Raw built-in data files (shared by all instances).
	 *
	 * @return array [ exceptions data, names data ]
	 */
	public static function builtin_data() {
		static $data = null;
		if ( null === $data ) {
			$data = array( include __DIR__ . '/data-exceptions.php', include __DIR__ . '/data-names.php' );
		}
		return $data;
	}

	/**
	 * Compiled data.
	 *
	 * @var array
	 */
	protected $data;

	/**
	 * Why the last word got its result (for the "Check words" tool).
	 *
	 * @var string
	 */
	protected $reason = '';

	/**
	 * Word cache.
	 *
	 * @var array
	 */
	protected $cache = array();

	/**
	 * Built-in multi-word names: [ regex, map phrase (lowercase) => cyrillic or '' (stays Latin) ].
	 *
	 * @var array
	 */
	protected $phrases = array( '', array(), '' );

	/**
	 * Regex of protected names ('' when none).
	 *
	 * @var string
	 */
	protected $protected_regex = '';

	/**
	 * Constructor.
	 *
	 * @param array $opts Options: dj_mode (bool), exceptions (array), ignore (array), protected (array of exact names).
	 */
	public function __construct( $opts = array() ) {
		$this->opts = array_merge( $this->opts, $opts );
		if ( null === $this->opts['apps_cyrillic'] ) {
			$this->opts['apps_cyrillic'] = class_exists( 'NWP_Pismo_Settings' ) && 'cir' === NWP_Pismo_Settings::get( 'app_names' );
		}
		if ( ! empty( $this->opts['dj_mode'] ) ) {
			self::$extended = true;
		}

		// Protected names: exact, case-sensitive phrases; longest first.
		$names = array_values( array_unique( array_filter( array_map( 'trim', (array) ( isset( $this->opts['protected'] ) ? $this->opts['protected'] : array() ) ), 'strlen' ) ) );
		usort(
			$names,
			static function ( $a, $b ) {
				$by_length = mb_strlen( $b ) - mb_strlen( $a );
				return $by_length ? $by_length : strcmp( $a, $b );
			}
		);
		$this->protected_regex    = $names ? '~(?<![\\p{L}\\p{N}])(' . implode(
			'|',
			array_map(
				static function ( $n ) {
					return preg_quote( $n, '~' );
				},
				$names
			)
		) . ')(?![\\p{L}\\p{N}])~u' : '';
		list( $raw, $names_data ) = self::builtin_data();
		// Foreign names: apps + brands with a pronunciation (Latin by default, pronunciation on request).
		$apps = isset( $raw['apps'] ) ? (array) $raw['apps'] : array();
		foreach ( (array) $names_data['brands'] as $lat => $cyr ) {
			if ( ! isset( $apps[ $lat ] ) ) {
				$apps[ $lat ] = $cyr;
			}
		}
		foreach ( $raw['brands'] as $lat ) {
			if ( ! isset( $apps[ $lat ] ) ) {
				$apps[ $lat ] = ''; // No pronunciation known: always Latin.
			}
		}
		$this->phrases = $this->compile_phrases( (array) $names_data['phrases_latin'], (array) $names_data['phrases_cyr'], isset( $names_data['phrase_leads'] ) ? (array) $names_data['phrase_leads'] : array() );

		// Your "Stay in Latin" words. One written with a capital letter that is also a Serbian word
		// (Temu – tema, Puma, Mango) stays Latin only when it is written with a capital letter:
		// "na Temu" is the shop, "na temu" is still the Serbian word.
		$user_ignore = array();
		$user_cap    = array();
		foreach ( (array) $this->opts['ignore'] as $w ) {
			$w     = trim( (string) $w );
			$lower = self::lower( $w );
			if ( '' === $w ) {
				continue;
			}
			if ( preg_match( '/^\p{Lu}\p{Ll}+$/u', $w ) && self::dictionary_has( $lower ) && ! self::english_also( $lower ) ) {
				$user_cap[ $lower ] = true;
			} else {
				$user_ignore[] = $lower;
			}
		}
		$ignore = array_merge( $raw['ignore'], $raw['brands'], $raw['names'] );
		$ignore = array_merge( array_map( array( __CLASS__, 'lower' ), $ignore ), $user_ignore );

		$exceptions = array();
		foreach ( (array) $this->opts['exceptions'] as $lat => $cyr ) {
			$exceptions[ self::lower( trim( $lat ) ) ] = self::lower_cyr( trim( $cyr ) );
		}

		$breaks = array_merge( $raw['dz_breaks'], $raw['nj_breaks'], $raw['lj_breaks'] );
		if ( $this->opts['dj_mode'] ) {
			$breaks = array_merge( $breaks, $raw['dj_breaks'] );
		}

		/**
		 * Filters built-in "break" patterns (see includes/data-exceptions.php).
		 *
		 * @param string[] $breaks  Patterns.
		 * @param bool     $dj_mode Whether "dj → đ" mode is enabled.
		 */
		$breaks = function_exists( 'apply_filters' ) ? apply_filters( 'nwp_pismo_break_patterns', $breaks, $this->opts['dj_mode'] ) : $breaks;

		$compiled = array();
		foreach ( $breaks as $pattern ) {
			$anchored = ( 0 === strpos( $pattern, '^' ) );
			$pattern  = ltrim( $pattern, '^' );
			$pos      = mb_strpos( $pattern, '|' );
			if ( false === $pos ) {
				continue;
			}
			$compiled[] = array(
				'needle'   => str_replace( '|', '', $pattern ),
				'offset'   => $pos,
				'anchored' => $anchored,
			);
		}

		$this->data = array(
			'context'          => $this->opts['dj_mode'] ? (array) include __DIR__ . '/data-context.php' : array(),
			'ignore'           => array_flip( $ignore ),
			'exceptions'       => $exceptions,
			// Built-in exceptions only for words written in lower case (max. 5 kg → макс.), so names
			// and brands stay as they are (iPhone 15 Pro Max, HBO Max).
			'lower_exceptions' => isset( $raw['exceptions'] ) ? (array) $raw['exceptions'] : array(),
			'breaks'           => $compiled,
			'dj_merge_words'   => array_flip( $raw['dj_merge_words'] ),
			'english'          => array_flip( array_merge( $raw['english'], isset( $raw['foreign'] ) ? $raw['foreign'] : array() ) ),
			'apps'             => $apps,
			'transcribe'       => (array) $names_data['transcribe'],
			'app_words'        => isset( $raw['app_words'] ) ? array_flip( (array) $raw['app_words'] ) : array(),
			'user_ignore'      => array_flip( $user_ignore ),
			'user_ignore_cap'  => $user_cap,
			// Brand and app names say nothing about the language of a sentence ("instagram i facebook").
			'brands'           => array_flip( array_merge( array_keys( $apps ), array( 'facebook', 'instagram', 'youtube', 'twitter', 'tiktok', 'linkedin', 'viber', 'whatsapp', 'google', 'gmail', 'wordpress', 'woocommerce' ) ) ),
		);
	}

	/**
	 * Is the (lowercase, Latin) word a Serbian word form?
	 *
	 * @param string $lower Lowercase word.
	 * @return bool|null Null when the dictionary is disabled.
	 */
	public function is_serbian( $lower ) {
		if ( empty( $this->opts['dictionary'] ) ) {
			return null;
		}
		return self::dictionary_has( $lower );
	}

	/**
	 * Apply the letter case of $source to a Latin word with the same letters
	 * (dj may become đ, so lengths can differ).
	 *
	 * @param string $source Original word.
	 * @param string $lower  New lowercase word.
	 * @return string
	 */
	protected static function case_like( $source, $lower ) {
		if ( mb_strlen( $source ) > 1 && self::upper_lat( $source ) === $source ) {
			return self::upper_lat( $lower );
		}
		$first = mb_substr( $source, 0, 1 );
		if ( self::lower( $first ) !== $first ) {
			return self::upper_lat( mb_substr( $lower, 0, 1 ) ) . mb_substr( $lower, 1 );
		}
		return $lower;
	}

	/* ------------------------------------------------------------------
	 * Helpers
	 * ------------------------------------------------------------------ */

	/**
	 * Lowercase (mbstring when available).
	 *
	 * @param string $s String.
	 * @return string
	 */
	public static function lower( $s ) {
		if ( function_exists( 'mb_strtolower' ) ) {
			return mb_strtolower( $s, 'UTF-8' );
		}
		return strtolower( strtr( $s, self::LAT_LOWER + array_flip( self::CYR_UPPER ) ) );
	}

	/**
	 * Lowercase a Cyrillic string.
	 *
	 * @param string $s String.
	 * @return string
	 */
	public static function lower_cyr( $s ) {
		return self::lower( $s );
	}

	/**
	 * Uppercase a Cyrillic string.
	 *
	 * @param string $s String.
	 * @return string
	 */
	public static function upper_cyr( $s ) {
		if ( function_exists( 'mb_strtoupper' ) ) {
			return mb_strtoupper( $s, 'UTF-8' );
		}
		return strtr( $s, self::CYR_UPPER );
	}

	/**
	 * Split to characters.
	 *
	 * @param string $s String.
	 * @return string[]
	 */
	protected static function chars( $s ) {
		return preg_split( '//u', $s, -1, PREG_SPLIT_NO_EMPTY );
	}

	/**
	 * Does the string contain Cyrillic letters?
	 *
	 * @param string $s String.
	 * @return bool
	 */
	public static function has_cyrillic( $s ) {
		return (bool) preg_match( '/[\x{0400}-\x{04FF}]/u', $s );
	}

	/**
	 * Does the string contain Latin letters?
	 *
	 * @param string $s String.
	 * @return bool
	 */
	public static function has_latin( $s ) {
		return (bool) preg_match( '/[a-zA-ZčćžšđČĆŽŠĐ]/u', $s );
	}

	/* ------------------------------------------------------------------
	 * Cyrillic → Latin
	 * ------------------------------------------------------------------ */

	/**
	 * Numeric HTML entities of Cyrillic letters (&#1088; / &#x440;) as plain letters, so they can be
	 * transliterated. WooCommerce stores the RSD symbol this way: &#1088;&#1089;&#1076; = рсд.
	 *
	 * @param string $text Text or HTML.
	 * @return string
	 */
	public static function decode_cyrillic_entities( $text ) {
		$text = (string) $text;
		if ( false === strpos( $text, '&#' ) ) {
			return $text;
		}
		return preg_replace_callback(
			'/&#(?:0*([0-9]{4})|[xX]0*([0-9a-fA-F]{3}));/',
			static function ( $m ) {
				$code = ( isset( $m[1] ) && '' !== $m[1] ) ? (int) $m[1] : hexdec( $m[2] );
				return ( $code >= 0x400 && $code <= 0x45F ) ? self::utf8( $code ) : $m[0];
			},
			$text
		);
	}

	/**
	 * Whether the text has a Cyrillic letter written as a numeric HTML entity (U+0400 to U+045F).
	 *
	 * @param string $text Text or HTML.
	 * @return bool
	 */
	public static function has_cyrillic_entities( $text ) {
		return false !== strpos( (string) $text, '&#' ) && 1 === preg_match( '/&#(?:0*(?:102[4-9]|10[3-9][0-9]|11[01][0-9])|[xX]0*4[0-5][0-9a-fA-F]);/', (string) $text );
	}

	/**
	 * A letter of two bytes in UTF-8 from its code point (U+0080 to U+07FF: Latin with diacritics
	 * and Cyrillic), without the mbstring extension.
	 *
	 * @param int $code Code point.
	 * @return string
	 */
	protected static function utf8( $code ) {
		return chr( 0xC0 | ( $code >> 6 ) ) . chr( 0x80 | ( $code & 0x3F ) );
	}

	/**
	 * Serbian Latin letters written as HTML entities (&scaron;, &#353;, &#x161; … from older
	 * editors) as plain letters, so they are transliterated like the rest of the word.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	public static function decode_latin_entities( $text ) {
		$text = (string) $text;
		if ( false === strpos( $text, '&' ) ) {
			return $text;
		}
		return preg_replace_callback(
			'/&(?:([SsCcZz]caron|[Cc]acute|[Dd]strok)|#0*([0-9]{3})|#[xX]0*([0-9a-fA-F]{3}));/',
			static function ( $m ) {
				$named = array(
					'Scaron' => 'Š',
					'scaron' => 'š',
					'Ccaron' => 'Č',
					'ccaron' => 'č',
					'Zcaron' => 'Ž',
					'zcaron' => 'ž',
					'Cacute' => 'Ć',
					'cacute' => 'ć',
					'Dstrok' => 'Đ',
					'dstrok' => 'đ',
				);
				if ( '' !== $m[1] ) {
					return $named[ $m[1] ];
				}
				$code = ( isset( $m[2] ) && '' !== $m[2] ) ? (int) $m[2] : hexdec( $m[3] );
				return in_array( $code, array( 262, 263, 268, 269, 272, 273, 352, 353, 381, 382 ), true ) ? self::utf8( $code ) : $m[0];
			},
			$text
		);
	}

	/**
	 * Web and email addresses in a text, which are never transliterated (also in Cyrillic: an
	 * address like https://пример.срб/ћир stays as written).
	 */
	const ADDRESS_REGEX = '~((?:https?|ftp)://[^\s<>"\'\)\]]+|\bwww\.[^\s<>"\'\)\]]+|[\p{L}\p{N}._%+-]+@[\p{L}\p{N}.-]+\.\p{L}{2,})~u';

	/**
	 * Cyrillic → Latin. Lossless, handles ЉУБАВ → LJUBAV and Љубав → Ljubav.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	public static function to_latin( $text ) {
		$text = self::decode_cyrillic_entities( $text );
		if ( '' === $text || ! self::has_cyrillic( $text ) ) {
			return (string) $text;
		}
		// Web and email addresses stay as written.
		if ( ( false !== strpos( $text, '://' ) || false !== strpos( $text, 'www.' ) || false !== strpos( $text, '@' ) ) && preg_match( self::ADDRESS_REGEX, $text ) ) {
			$parts = preg_split( self::ADDRESS_REGEX, $text, -1, PREG_SPLIT_DELIM_CAPTURE );
			$out   = '';
			foreach ( $parts as $i => $part ) {
				$out .= ( 1 === $i % 2 ) ? $part : self::to_latin( $part );
			}
			return $out;
		}
		// Uppercase digraph letters inside an all-caps word become LJ / NJ / DŽ.
		$text = preg_replace_callback(
			'/(?<=\p{Lu})[ЉЊЏ]|[ЉЊЏ](?=\p{Lu})/u',
			static function ( $m ) {
				$map = array(
					'Љ' => 'LJ',
					'Њ' => 'NJ',
					'Џ' => 'DŽ',
				);
				return $map[ $m[0] ];
			},
			$text
		);
		return strtr( $text, self::CYR_LAT );
	}

	/* ------------------------------------------------------------------
	 * Latin → Cyrillic
	 * ------------------------------------------------------------------ */

	/**
	 * Latin → Cyrillic (plain text).
	 *
	 * @param string $text Text.
	 * @return string
	 */
	public function to_cyrillic( $text ) {
		$text = self::decode_latin_entities( $text );
		if ( '' === $text || ! self::has_latin( $text ) ) {
			return (string) $text;
		}
		// Protected names (product, brand, plugin names) stay exactly as written.
		if ( '' !== $this->protected_regex && preg_match( $this->protected_regex, $text ) ) {
			$parts = preg_split( $this->protected_regex, $text, -1, PREG_SPLIT_DELIM_CAPTURE );
			$out   = '';
			foreach ( $parts as $i => $part ) {
				$out .= ( 1 === $i % 2 ) ? $part : $this->apply_phrases( $part );
			}
			return $out;
		}
		return $this->apply_phrases( $text );
	}

	/**
	 * Latin → Cyrillic without protected names.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	protected function to_cyrillic_unprotected( $text ) {
		if ( '' === $text || ! self::has_latin( $text ) ) {
			return (string) $text;
		}
		// Hours after a number and speed: 18h → 18ч, 9-17h → 9-17ч, 100 km/h → 100 км/ч (not "х").
		if ( false !== strpos( $text, 'h' ) ) {
			$text = (string) preg_replace( array( '~\bkm/h\b~', '~(?<=\d)(\s?)h\b~' ), array( 'км/ч', '$1ч' ), $text );
		}
		$out    = '';
		$cursor = 0;
		if ( preg_match_all( self::PROTECT_REGEX, $text, $m, PREG_OFFSET_CAPTURE | PREG_SET_ORDER ) ) {
			foreach ( $m as $set ) {
				list( $str, $off ) = $set[0];
				if ( isset( $set['ident'] ) && '' !== $set['ident'][0] && -1 !== $set['ident'][1] && false !== strpos( $str, '_' ) && $this->serbian_with_underscores( $str ) ) {
					continue; // "za_meni" (menu mnemonic), "stepeni_slobode" (Serbian words joined): not a user name.
				}
				$out   .= $this->convert_words( substr( $text, $cursor, $off - $cursor ) );
				$out   .= $str;
				$cursor = $off + strlen( $str );
			}
		}
		$out .= $this->convert_words( substr( $text, $cursor ) );
		return $out;
	}

	/**
	 * Is "za_meni" / "stepeni_slobode" Serbian text with underscores (a menu mnemonic or words
	 * joined by underscores) rather than a user name like "milan_nikolic"?
	 *
	 * @param string $str Lowercase token with underscores.
	 * @return bool
	 */
	protected function serbian_with_underscores( $str ) {
		$joined = str_replace( '_', '', $str );
		if ( true === $this->is_serbian( $joined ) || ( $this->opts['dj_mode'] && null !== $this->restore_diacritics( $joined ) ) ) {
			return true;
		}
		foreach ( explode( '_', $str ) as $part ) {
			if ( '' === $part || true !== $this->is_serbian( $part ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Convert every word in an unprotected fragment.
	 *
	 * @param string $text Fragment.
	 * @return string
	 */
	protected function convert_words( $text ) {
		if ( '' === $text || ! self::has_latin( $text ) ) {
			return $text;
		}
		if ( $this->looks_english( $text ) ) {
			// English text stays as written. A lowercase "i" between English names is the Serbian "and"
			// (goblet squat i farmer walk), but not in an English sentence (and i think it works).
			return false !== strpos( $text, ' i ' ) && ! $this->has_en_stopword( $text ) ? preg_replace( '/(?<= )i(?= )/', 'и', $text ) : $text;
		}
		$lorem = self::looks_lorem( $text );
		if ( $lorem || self::has_lorem_words( $text ) ) {
			// Placeholder text (Lorem ipsum) stays as written – sentence by sentence, so a Serbian
			// sentence next to it (plain text is one fragment) is still converted.
			$parts = preg_split( '/((?<=[.!?:;])\s+|\n+)/u', $text, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY );
			if ( ! is_array( $parts ) || count( $parts ) < 2 ) {
				if ( $lorem ) {
					return $text;
				}
			} else {
				$out = '';
				foreach ( $parts as $part ) {
					$out .= ( '' === trim( $part ) || self::looks_lorem( $part ) ) ? $part : $this->convert_words( $part );
				}
				return $out;
			}
		}
		// A token is a word, optionally with apostrophes (McDonald's) and hyphens (pre-workout, iPhone-a).
		// Fast path: when no token stays Latin, there is no brand context to resolve.
		$latin   = false;
		$context = false;
		$rules   = $this->data['context'];
		$out     = preg_replace_callback(
			self::TOKEN_REGEX,
			function ( $m ) use ( &$latin, &$context, $rules ) {
				if ( $rules && ! $context && isset( $rules[ self::lower( $m[0] ) ] ) ) {
					$context = true;
				}
				if ( isset( $this->cache[ $m[0] ] ) ) {
					$r = $this->cache[ $m[0] ]; // Plain word seen before: [ result, reason ].
					if ( isset( self::LATIN_REASONS[ $r[1] ] ) ) {
						$latin = true;
					}
					return $r[0];
				}
				$r = $this->token( $m[0] );
				if ( $r[1] ) {
					$latin = true;
				}
				return $r[0];
			},
			$text
		);
		// Text without diacritics: a capitalized word may be a name (Milos Obilic → Miloš Obilić).
		if ( $this->opts['dj_mode'] && preg_match( '/\p{Lu}\p{Ll}*[csz]|\p{Lu}\p{Ll}*dj/u', $text ) ) {
			$context = true;
		}
		$pr = false !== strpos( $text, 'PR' ) && preg_match( '/(?<![\p{L}\p{N}])PR(?![\p{L}\p{N}])/u', $text );
		if ( $pr ) {
			$latin = true; // "PR" is decided by its neighbours below.
		}
		if ( ( ! $latin && ! $context ) || null === $out ) {
			return null === $out ? $text : $out;
		}
		if ( ! preg_match_all( self::TOKEN_REGEX, $text, $m, PREG_OFFSET_CAPTURE ) ) {
			return $text;
		}
		$tokens = array();
		foreach ( $m[0] as $match ) {
			list( $result, $foreign ) = $this->token( $match[0] );
			$tokens[]                 = array( $match[0], $match[1], $result, $foreign );
		}
		if ( $latin ) {
			$this->brand_context( $tokens, $text );
		}
		if ( $context ) {
			$this->word_context( $tokens, $text );
		}
		if ( $this->opts['dj_mode'] ) {
			$this->names_context( $tokens, $text );
		}
		if ( $pr ) {
			$this->record_context( $tokens, $text );
		}

		$out    = '';
		$cursor = 0;
		foreach ( $tokens as $t ) {
			$out   .= substr( $text, $cursor, $t[1] - $cursor ) . $t[2];
			$cursor = $t[1] + strlen( $t[0] );
		}
		return $out . substr( $text, $cursor );
	}

	/** Words before "PR" that make it a personal record (novi PR, moj PR, oborio sam PR). */
	const PR_BEFORE = array(
		'novi'      => 1,
		'nov'       => 1,
		'novog'     => 1,
		'lični'     => 1,
		'licni'     => 1,
		'moj'       => 1,
		'tvoj'      => 1,
		'svoj'      => 1,
		'njegov'    => 1,
		'njen'      => 1,
		'personal'  => 1,
		'oborio'    => 1,
		'oborila'   => 1,
		'oborili'   => 1,
		'srušio'    => 1,
		'srušila'   => 1,
		'srusio'    => 1,
		'srusila'   => 1,
		'postavio'  => 1,
		'postavila' => 1,
		'popravio'  => 1,
		'popravila' => 1,
	);

	/**
	 * Words that may follow a personal record (PR je, PR na čučnju, PR od 120 kg). Any other word
	 * right after "PR" makes it a modifier: PR menadžer, PR tim, PR agencija (public relations).
	 */
	const PR_FOLLOW = array( 'je', 'sam', 'si', 'smo', 'ste', 'su', 'nije', 'bio', 'bila', 'bilo', 'će', 'ce', 'ću', 'cu', 'na', 'u', 'i', 'a', 'ali', 'od', 'za', 'sa', 's', 'iz', 'do', 'pa', 'mi', 'ti', 'mu', 'joj', 'im', 'još', 'jos', 'opet', 'ponovo', 'danas', 'juče', 'juce', 'sutra', 'ove', 'ovog', 'ovaj', 'prošle', 'prosle', 'kada', 'kad', 'posle', 'nakon', 'in', 'on', 'of', 'is', 'at' );

	/** Units after a number: a record (PR 120 kg, PR: 5 km, PR 3x10), not a year or a code. */
	const PR_UNIT = '(?:kg|kila|kilo|kilograma|lb|lbs|km|m|min|minuta|s|sek|sekundi|h|x|ponavljanj\\p{L}*|reps?)\\b';

	/** Beginnings of exercise names after "PR na / u" (PR na čučnju, PR u benču). */
	const PR_EXERCISE = '/^(?:čučn|cucn|benč|benc|mrtv|dedlift|deadlift|squat|bench|zgib|sklek|potis|trzaj|izbačaj|izbacaj|nabačaj|nabacaj|veslanj|iskorak|plank|hip|maraton|polumaraton|trčanj|trcanj)/u';

	/**
	 * "PR": public relations (ПР) in an ordinary text, a personal record (stays PR) in a training text:
	 * a number with a unit after it (PR 120 kg), a number before it (5 PR-ova), "novi", "moj",
	 * "oborio" … before it, "rekord (PR)", or "na / u" and an exercise after it. A word right after a
	 * bare "PR" that is not in PR_FOLLOW makes it public relations again (novi PR menadžer, PR 2024).
	 *
	 * @param array  $tokens Tokens [ original, offset, result, stays Latin ] (modified).
	 * @param string $text   Fragment.
	 */
	protected function record_context( array &$tokens, $text ) {
		$n = count( $tokens );
		for ( $i = 0; $i < $n; $i++ ) {
			$bare = ( 'PR' === $tokens[ $i ][0] );
			if ( ! $bare && 0 !== strpos( $tokens[ $i ][0], 'PR-' ) ) {
				continue;
			}
			$end    = $tokens[ $i ][1] + strlen( $tokens[ $i ][0] );
			$after  = (string) substr( $text, $end, 24 );
			$head   = (string) substr( $text, 0, $tokens[ $i ][1] );
			$prev   = $i > 0 ? self::lower( $tokens[ $i - 1 ][0] ) : '';
			$prev2  = $i > 1 ? self::lower( $tokens[ $i - 2 ][0] ) : '';
			$record = preg_match( '/^\s*:?\s*\d+(?:[.,]\d+)?\s*' . self::PR_UNIT . '/u', $after )
				|| preg_match( '/^\s*:?\s*\d{1,3}(?:[.,]\d+)?\s*(?:[.,;!?)]|$)/u', $after )
				|| preg_match( '/\d\s*$/', $head )
				|| preg_match( '/rekord\p{L}*\s*\(\s*$/u', $head )
				|| isset( self::PR_BEFORE[ $prev ] )
				|| ( isset( self::PR_BEFORE[ $prev2 ] ) && in_array( $prev, array( 'sam', 'si', 'je', 'smo', 'ste', 'su', 'novi', 'svoj', 'moj' ), true ) );
			if ( ! $record && $i + 2 < $n && in_array( self::lower( $tokens[ $i + 1 ][0] ), array( 'na', 'u' ), true ) ) {
				$record = (bool) preg_match( self::PR_EXERCISE, self::lower( $tokens[ $i + 2 ][0] ) );
			}
			// A word right after a bare "PR" (only a space between) names what kind of PR: public relations.
			if ( $record && $bare && $i + 1 < $n && preg_match( '/^\s+$/', (string) substr( $text, $end, $tokens[ $i + 1 ][1] - $end ) ) && ! in_array( self::lower( $tokens[ $i + 1 ][0] ), self::PR_FOLLOW, true ) ) {
				$record = false;
			}
			if ( $record ) {
				$tokens[ $i ][2] = $bare ? 'PR' : 'PR-' . $this->word( substr( $tokens[ $i ][0], 3 ) );
				$tokens[ $i ][3] = true;
			}
		}
	}

	/**
	 * Text without diacritics: names. A capitalized word that is not the first word of a sentence,
	 * or that is followed by another capitalized word (first name + surname), is read as a name
	 * when the dictionary knows such a name: Milos Obilic → Miloš Obilić, Kosta Kostic → Kosta
	 * Kostić (not "košta"), Zika → Žika. Common words stay as they were (Iz Beograda, Veza).
	 *
	 * @param array  $tokens Tokens [ original, offset, result, stays Latin ] (modified).
	 * @param string $text   Fragment.
	 */
	protected function names_context( array &$tokens, $text ) {
		if ( null === self::$freq ) {
			self::$freq = include __DIR__ . '/data-frequency.php';
		}
		$n = count( $tokens );
		for ( $i = 0; $i < $n; $i++ ) {
			$w = $tokens[ $i ][0];
			if ( $tokens[ $i ][3] || ! preg_match( '/^\p{Lu}\p{Ll}+$/u', $w ) ) {
				continue;
			}
			$lower = self::lower( $w );
			if ( preg_match( '/[čćžšđ]/u', $lower ) || ! preg_match( '/[csz]|dj/', $lower ) ) {
				continue;
			}
			if ( isset( self::$freq[ $lower ] ) && self::$freq[ $lower ] < 3000 ) {
				continue; // A common word (iz, veza, sat): not a name.
			}
			$before = rtrim( substr( $text, 0, $tokens[ $i ][1] ) );
			$start  = ( '' === $before || preg_match( '/[.!?:;"„“«(\[]$/u', $before ) );
			$next   = isset( $tokens[ $i + 1 ] ) && preg_match( '/^\p{Lu}/u', $tokens[ $i + 1 ][0] );
			if ( $start && ! $next ) {
				continue;
			}
			$name = $this->restore_diacritics( $lower, true );
			if ( null !== $name ) {
				// Convert the name as it is, without guessing diacritics again (Kosta stays Kosta).
				$dj                    = $this->opts['dj_mode'];
				$this->opts['dj_mode'] = false;
				$tokens[ $i ][2]       = $this->word_uncached( self::case_like( $w, $name ) );
				$this->opts['dj_mode'] = $dj;
			}
		}
	}

	/** Word token: letters, with inner apostrophes and hyphens. */
	const TOKEN_REGEX = '/[\p{L}\p{M}]++(?:[\'’-][\p{L}\p{M}]++)*+/u';

	/** Reasons that mean "stays in Latin". */
	/** Abbreviations written in Cyrillic (institutions, companies, parties, sport, international). */
	/** Technical and international abbreviations written in Latin in Serbian texts (only when in capitals). */
	const LATIN_ACRONYMS = array(
		'amrap' => 1,
		'emom'  => 1,
		'wod'   => 1,
		'liss'  => 1,
		'rir'   => 1,
		'tut'   => 1,
		'tdee'  => 1,
		'trx'   => 1,
		'doms'  => 1,
		'pdf'   => 1,
		'dvd'   => 1,
		'cd'    => 1,
		'usb'   => 1,
		'html'  => 1,
		'css'   => 1,
		'js'    => 1,
		'php'   => 1,
		'sql'   => 1,
		'api'   => 1,
		'url'   => 1,
		'seo'   => 1,
		'gps'   => 1,
		'gpu'   => 1,
		'cpu'   => 1,
		'ram'   => 1,
		'ssd'   => 1,
		'hdd'   => 1,
		'led'   => 1,
		'lcd'   => 1,
		'oled'  => 1,
		'hd'    => 1,
		'uhd'   => 1,
		'hdmi'  => 1,
		'vga'   => 1,
		'wifi'  => 1,
		'lan'   => 1,
		'wan'   => 1,
		'vpn'   => 1,
		'dns'   => 1,
		'ip'    => 1,
		'http'  => 1,
		'https' => 1,
		'ftp'   => 1,
		'ssl'   => 1,
		'tls'   => 1,
		'json'  => 1,
		'xml'   => 1,
		'csv'   => 1,
		'xls'   => 1,
		'xlsx'  => 1,
		'doc'   => 1,
		'docx'  => 1,
		'ppt'   => 1,
		'pptx'  => 1,
		'zip'   => 1,
		'rar'   => 1,
		'mp3'   => 1,
		'mp4'   => 1,
		'jpg'   => 1,
		'jpeg'  => 1,
		'png'   => 1,
		'gif'   => 1,
		'svg'   => 1,
		'pc'    => 1,
		'mac'   => 1,
		'ios'   => 1,
		'sim'   => 1,
		'gsm'   => 1,
		'lte'   => 1,
		'nfc'   => 1,
		'qr'    => 1,
		'atm'   => 1,
		'pos'   => 1,
		'dj'    => 1,
		'ceo'   => 1,
		'cto'   => 1,
		'cfo'   => 1,
		'hr'    => 1,
		'it'    => 1,
		'ai'    => 1,
		'vr'    => 1,
		'ar'    => 1,
		'faq'   => 1,
		'ux'    => 1,
		'ui'    => 1,
		'erp'   => 1,
		'crm'   => 1,
		'cms'   => 1,
		'b2b'   => 1,
		'b2c'   => 1,
		'iso'   => 1,
		'iban'  => 1,
		'swift' => 1,
		'bic'   => 1,
		'uv'    => 1,
		'spf'   => 1,
		'bmi'   => 1,
		'hiit'  => 1,
		'bcaa'  => 1,
		'eaa'   => 1,
		'rpe'   => 1,
		'pr'    => 0,
		'tv'    => 0,
		'sms'   => 1,
		'ajax'  => 1,
		'ibm'   => 1,
		'id'    => 1,
		'rss'   => 1,
		'cdn'   => 1,
		'vps'   => 1,
		'ssh'   => 1,
		'gdpr'  => 1,
		'pwa'   => 1,
		'cpt'   => 1,
		'acf'   => 1,
		'lms'   => 1,
		'sso'   => 1,
		'kpi'   => 1,
		'roi'   => 1,
		'ctr'   => 1,
		'cpc'   => 1,
		'cpm'   => 1,
		'saas'  => 1,
		'sdk'   => 1,
		'cli'   => 1,
	);

	const ACRONYMS = array(
		'eps'    => 'ЕПС',
		'nis'    => 'НИС',
		'rts'    => 'РТС',
		'rtv'    => 'РТВ',
		'mup'    => 'МУП',
		'bia'    => 'БИА',
		'voj'    => 'ВОЈ',
		'sns'    => 'СНС',
		'sps'    => 'СПС',
		'dss'    => 'ДСС',
		'ds'     => 'ДС',
		'pio'    => 'ПИО',
		'rfzo'   => 'РФЗО',
		'nbs'    => 'НБС',
		'ems'    => 'ЕМС',
		'jat'    => 'ЈАТ',
		'spc'    => 'СПЦ',
		'sanu'   => 'САНУ',
		'ptt'    => 'ПТТ',
		'jp'     => 'ЈП',
		'jkp'    => 'ЈКП',
		'gsp'    => 'ГСП',
		'fss'    => 'ФСС',
		'kss'    => 'КСС',
		'oss'    => 'ОСС',
		'rss'    => 'РСС',
		'oks'    => 'ОКС',
		'fk'     => 'ФК',
		'kk'     => 'КК',
		'rk'     => 'РК',
		'ok'     => 'ОК',
		'vk'     => 'ВК',
		'eu'     => 'ЕУ',
		'un'     => 'УН',
		'nato'   => 'НАТО',
		'uefa'   => 'УЕФА',
		'fifa'   => 'ФИФА',
		'nba'    => 'НБА',
		'nfl'    => 'НФЛ',
		'nhl'    => 'НХЛ',
		'wta'    => 'ВТА',
		'atp'    => 'АТП',
		'mok'    => 'МОК',
		'mts'    => 'МТС',
		'sbb'    => 'СББ',
		'pks'    => 'ПКС',
		'apr'    => 'АПР',
		'pdv'    => 'ПДВ',
		'pib'    => 'ПИБ',
		'jmbg'   => 'ЈМБГ',
		'bdp'    => 'БДП',
		'mmf'    => 'ММФ',
		'sto'    => 'СТО',
		'oebs'   => 'ОЕБС',
		'unicef' => 'УНИЦЕФ',
		'unesco' => 'УНЕСКО',
		'szo'    => 'СЗО',
		'sad'    => 'САД',
		'srj'    => 'СРЈ',
		'sfrj'   => 'СФРЈ',
		'sssr'   => 'СССР',
		'bih'    => 'БиХ',
		'rs'     => 'РС',
		'cg'     => 'ЦГ',
		'ap'     => 'АП',
		'kim'    => 'КиМ',
		'vma'    => 'ВМА',
		'kcs'    => 'КЦС',
		'kbc'    => 'КБЦ',
		'dz'     => 'ДЗ',
		'os'     => 'ОШ',
		'tv'     => 'ТВ',
		'pr'     => 'ПР',
		'vip'    => 'ВИП',
		'ddor'   => 'ДДОР',
		'uns'    => 'УНС',
		'nuns'   => 'НУНС',
		'bbc'    => 'Би-Би-Си',
		'cnn'    => 'Си-Ен-Ен',
	);

	const LATIN_REASONS = array(
		'english' => 1,
		'foreign' => 1,
		'camel'   => 1,
		'ignore'  => 1,
		'lorem'   => 1,
		'app'     => 1,
	);

	/** Serbian case endings of app names written without a hyphen (Viberu, WhatsAppom, Instagramima); longest first. */
	const APP_ENDINGS = array( 'ovima', 'ovim', 'ovih', 'ima', 'ama', 'ovi', 'ova', 'ove', 'om', 'em', 'u', 'a', 'e', 'i', 'o' );

	/** Serbian case endings written after a hyphen (iPhone-a, SMS-om, WordPress-u). */
	const CASE_ENDINGS = array(
		'a'     => 1,
		'e'     => 1,
		'i'     => 1,
		'o'     => 1,
		'u'     => 1,
		'om'    => 1,
		'em'    => 1,
		'ov'    => 1,
		'ova'   => 1,
		'ove'   => 1,
		'ovi'   => 1,
		'ovu'   => 1,
		'ovog'  => 1,
		'ovom'  => 1,
		'ima'   => 1,
		'ama'   => 1,
		'ju'    => 1,
		'ja'    => 1,
		'je'    => 1,
		'ji'    => 1,
		'evi'   => 1,
		'eva'   => 1,
		'ovima' => 1,
		'ovske' => 1,
		'ovski' => 1,
		'ovska' => 1,
		'ovsko' => 1,
	);

	/**
	 * Convert one token: [ result, stays Latin ].
	 *
	 * @param string $tok Token.
	 * @return array
	 */
	protected function token( $tok ) {
		if ( false === strpbrk( $tok, "'-\xE2" ) ) { // Plain word (\xE2 = first byte of ’).
			list( $r, $why ) = $this->word_info( $tok );
			return array( $r, isset( self::LATIN_REASONS[ $why ] ) );
		}
		// A class of the plugin written in a text (nwp-pismo-skip) stays as written.
		if ( 0 === strpos( self::lower( $tok ), 'nwp-pismo-' ) ) {
			return array( $tok, true );
		}
		// A case ending after a compound that stays in Latin (e-mail-om, Wi-Fi-ja, pre-workout-a,
		// McDonald's-u): the compound as written, the ending in the script of the text.
		$cut = strrpos( $tok, '-' );
		if ( false !== $cut && $cut > 0 && strpbrk( substr( $tok, 0, $cut ), "'-\xE2" ) && isset( self::CASE_ENDINGS[ self::lower( substr( $tok, $cut + 1 ) ) ] ) ) {
			$head              = substr( $tok, 0, $cut );
			list( $r, $latin ) = $this->token( $head );
			if ( $latin && $r === $head ) {
				return array( $head . '-' . $this->word( substr( $tok, $cut + 1 ) ), true );
			}
		}
		// English possessives and contractions never occur in Serbian: McDonald's, farmer's, don't, we'll.
		if ( preg_match( '/^[\p{L}\p{M}]+[\'’](s|t|ll|re|ve|d|m)$/iu', $tok ) ) {
			return array( $tok, true );
		}
		$parts = preg_split( '/([\'’-])/u', $tok, -1, PREG_SPLIT_DELIM_CAPTURE );
		if ( 1 === count( $parts ) ) {
			list( $r, $why ) = $this->word_info( $tok );
			return array( $r, isset( self::LATIN_REASONS[ $why ] ) );
		}
		$res     = array();
		$foreign = 0;
		$other   = array();
		foreach ( $parts as $i => $part ) {
			if ( 1 === $i % 2 ) {
				$res[] = $part; // Separator.
				continue;
			}
			list( $r, $why ) = $this->word_info( $part );
			$res[]           = $r;
			if ( isset( self::LATIN_REASONS[ $why ] ) ) {
				++$foreign;
			} else {
				$other[ $i ] = self::lower( $part );
			}
		}
		if ( $foreign && $other ) {
			// A Serbian case ending after a hyphen: the name stays as written, the ending is written in the
			// script of the text, as the Serbian orthography asks (iPhone-а, Viber-у, SMS-ом, TikTok-ом).
			$endings = true;
			foreach ( $other as $i => $l ) {
				if ( 0 === $i || ! isset( self::CASE_ENDINGS[ $l ] ) ) {
					$endings = false;
					break;
				}
			}
			if ( $endings ) {
				$out = '';
				foreach ( $parts as $i => $part ) {
					$out .= isset( $other[ $i ] ) ? $res[ $i ] : $part;
				}
				return array( $out, true );
			}
			// pre-workout, e-mail, T-shirt: a foreign word with short non-Serbian parts stays Latin as a whole.
			$whole = true;
			foreach ( $other as $i => $l ) {
				if ( mb_strlen( $l ) > 4 || ( $i > 0 && isset( self::CASE_ENDINGS[ $l ] ) ) ) {
					$whole = false;
					break;
				}
			}
			if ( $whole ) {
				return array( $tok, true );
			}
		}
		return array( implode( '', $res ), ! $other );
	}

	/**
	 * Text without diacritics: pick the less frequent form of an ambiguous word
	 * when a neighbouring word points to it (pas kuca na vrata, sto dinara, u Nisu).
	 * Rules: includes/data-context.php.
	 *
	 * @param array  $tokens Tokens [ original, offset, result, stays Latin ] (modified).
	 * @param string $text   Fragment.
	 */
	protected function word_context( array &$tokens, $text ) {
		$rules = $this->data['context'];
		$n     = count( $tokens );
		for ( $i = 0; $i < $n; $i++ ) {
			$orig  = $tokens[ $i ][0];
			$lower = self::lower( $orig );
			if ( ! isset( $rules[ $lower ] ) || isset( $this->data['exceptions'][ $lower ] ) ) {
				continue;
			}
			$list  = isset( $rules[ $lower ]['alt'] ) ? array( $rules[ $lower ] ) : $rules[ $lower ];
			$start = $tokens[ $i ][1];
			$end   = $start + strlen( $orig );
			// Neighbours in the same clause (only spaces between the words).
			$prev = ( $i > 0 && '' === trim( substr( $text, $tokens[ $i - 1 ][1] + strlen( $tokens[ $i - 1 ][0] ), $start - $tokens[ $i - 1 ][1] - strlen( $tokens[ $i - 1 ][0] ) ) ) ) ? self::lower( $tokens[ $i - 1 ][0] ) : '';
			$next = ( $i + 1 < $n && '' === trim( substr( $text, $end, $tokens[ $i + 1 ][1] - $end ) ) ) ? self::lower( $tokens[ $i + 1 ][0] ) : '';
			$prev = strtr( $prev, self::PLAIN );
			$next = strtr( $next, self::PLAIN );
			foreach ( $list as $rule ) {
				if ( ! empty( $rule['capital'] ) ) {
					// A capitalized word after a preposition inside a sentence: a place name.
					$hit = '' !== $prev && $orig !== $lower && in_array( $prev, (array) $rule['prev'], true );
				} else {
					$hit = ( '' !== $prev && ! empty( $rule['prev'] ) && in_array( $prev, $rule['prev'], true ) )
						|| ( '' !== $next && ! empty( $rule['next'] ) && in_array( $next, $rule['next'], true ) )
						|| ( ! empty( $rule['number'] ) && ( preg_match( '/\d[\d.,]*\s*$/', substr( $text, max( 0, $start - 12 ), min( 12, $start ) ) ) || preg_match( '/^\s*\d/', substr( $text, $end, 12 ) ) ) );
				}
				if ( $hit ) {
					$tokens[ $i ][2] = $this->apply_case( $orig, strtr( $rule['alt'], array_merge( self::DIGRAPHS, self::LAT_CYR ) ) );
					$tokens[ $i ][3] = false;
					break;
				}
			}
		}
	}

	/** Latin letters with diacritics → without (for comparing neighbouring words). */
	const PLAIN = array(
		'č' => 'c',
		'ć' => 'c',
		'š' => 's',
		'ž' => 'z',
		'đ' => 'dj',
	);

	/**
	 * Multi-word brands and titles: a capitalized word that is both Serbian and English stays Latin
	 * next to a word that stays Latin – Red Bull, Burger King, Life Fitness, Rank Math, Gold Standard.
	 *
	 * @param array  $tokens Tokens [ original, offset, result, stays Latin ] (modified).
	 * @param string $text   Fragment.
	 */
	protected function brand_context( array &$tokens, $text ) {
		$n = count( $tokens );
		for ( $pass = 0; $pass < 3; $pass++ ) {
			$changed = false;
			for ( $j = 0; $j < $n; $j++ ) {
				if ( ! $tokens[ $j ][3] ) {
					continue;
				}
				// Neighbours of a word that stays Latin, separated by a single space.
				foreach ( array( $j - 1, $j + 1 ) as $i ) {
					if ( $i < 0 || $i >= $n || $tokens[ $i ][3] ) {
						continue;
					}
					$a   = min( $i, $j );
					$gap = $tokens[ $a + 1 ][1] - $tokens[ $a ][1] - strlen( $tokens[ $a ][0] );
					if ( 1 !== $gap || ' ' !== $text[ $tokens[ $a ][1] + strlen( $tokens[ $a ][0] ) ] ) {
						continue;
					}
					$w = $tokens[ $i ][0];
					if ( $tokens[ $i ][2] === $w ) {
						continue;
					}
					// An abbreviation in capitals right after a Latin word is part of the name (Mercedes GLE,
					// Samsung QLED), even when the letters spell a Serbian word.
					if ( $i === $j + 1 && preg_match( '/^[A-Z][A-Z0-9]{1,5}$/', $w ) && preg_match( '/[A-Z]{2}/', $w ) ) {
						$tokens[ $i ][2] = $w;
						$tokens[ $i ][3] = true;
						$changed         = true;
						continue;
					}
					// A short English word between two Latin words belongs to the phrase (Add to cart, Sign in now).
					// A lowercase "i" is the Serbian "and" (Romanian deadlift i hip thrust): English writes "I".
					$lower = strtolower( $w );
					if ( strlen( $w ) <= 3 && $w === $lower && 'i' !== $w && isset( $tokens[ $i + ( $i > $j ? 1 : -1 ) ] ) ) {
						$k = $i + ( $i > $j ? 1 : -1 );
						$b = min( $i, $k );
						if ( $tokens[ $k ][3] && 1 === $tokens[ $b + 1 ][1] - $tokens[ $b ][1] - strlen( $tokens[ $b ][0] ) && ' ' === $text[ $tokens[ $b ][1] + strlen( $tokens[ $b ][0] ) ] && ( isset( self::ENGLISH_SHORT[ $lower ] ) || self::english_has( $lower ) || isset( $this->data['english'][ $lower ] ) ) ) {
							$tokens[ $i ][2] = $w;
							$tokens[ $i ][3] = true;
							$changed         = true;
							continue;
						}
					}
					if ( strlen( $w ) < 3 || ! preg_match( '/^[A-Z][a-z]+$/', $w ) ) {
						continue;
					}
					if ( isset( $this->data['exceptions'][ $lower ] ) || ! self::english_also( $lower ) ) {
						continue;
					}
					// The first word of a sentence that is a Serbian word stays Serbian (Hotel Hilton, Film Dune).
					$before = rtrim( substr( $text, 0, $tokens[ $i ][1] ) );
					if ( ( '' === $before || preg_match( '/[.!?:;]$/', $before ) ) && $this->is_serbian( $lower ) ) {
						continue;
					}
					$tokens[ $i ][2] = $w;
					$tokens[ $i ][3] = true;
					$changed         = true;
				}
			}
			if ( ! $changed ) {
				break;
			}
		}
	}


	/**
	 * Letter combinations that do not occur in Serbian words (hello, thanks, check, coffee ...).
	 *
	 * @param string $lower Lowercase word.
	 * @return bool
	 */
	protected static function english_shape( $lower, $strict = false ) {
		// Serbian prefixes create "th", "ph" and "ee" too: pret-hodni, op-hoditi, pot-hvat, ne-efikasan, re-eksport.
		$core = preg_replace( array( '/^(ne)?(pre|pos|po|o)[tp](?=h)/', '/^(ne|re|pre|tele|srednje|naj|polu|anti|super|nad|pod|pro)(?=e)/' ), '', $lower );
		if ( preg_match( '/(th|ph|gh|sch|ee|tion$|ould$|ck(?![aeiou])|ll|ss|tt|ff|pp|mm|rr|bb|cc|gg|kk)/', $core ) ) {
			return true; // Never Serbian, even when a dictionary lists the word (Smith, right, track).
		}
		return ! $strict && (bool) preg_match( '/(ch|oo|([dnvz])\\2)/', $core );
	}

	/**
	 * Does the fragment have an English function word (and, the, this, it …)?
	 *
	 * @param string $text Fragment.
	 * @return bool
	 */
	protected function has_en_stopword( $text ) {
		foreach ( preg_split( '/[^a-z\']+/', strtolower( $text ), -1, PREG_SPLIT_NO_EMPTY ) as $w ) {
			if ( isset( self::EN_STOPWORDS[ $w ] ) || ( isset( self::ENGLISH_SHORT[ $w ] ) && ! isset( self::EN_SR_NEUTRAL[ $w ] ) ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Is the fragment English (e.g. "Search results for:", "Leave a Reply")?
	 *
	 * @param string $text Fragment.
	 * @return bool
	 */
	protected function looks_english( $text ) {
		if ( ! preg_match_all( '/[a-zA-ZčćžšđČĆŽŠĐ\']+/u', $text, $m ) ) {
			return false;
		}
		if ( preg_match( '/\b(read|learn|see|load|show|view|find out|tell me|click|no|one|any|much|many) more\b/i', $text ) ) {
			return true;
		}
		// A Serbian case ending after a hyphen (deadlift-a, iPhone-om): a Serbian sentence.
		if ( preg_match( '/\p{L}-(?:a|e|i|u|om|em|ov|ova|ove|ovi|ovu|ima|ama)\b/u', $text ) ) {
			return false;
		}
		$words = $m[0];
		$total = count( $words );
		if ( $total < 2 ) {
			return false;
		}
		$hits    = 0;
		$serbian = 0;
		$neutral = 0;
		foreach ( $words as $w ) {
			if ( preg_match( '/[čćžšđČĆŽŠĐ]/u', $w ) ) {
				return false; // Serbian letters: not English.
			}
			if ( 'i' === $w ) {
				++$neutral; // A lowercase "i" decides nothing: the Serbian "and", or a carelessly written English "I".
				continue;
			}
			if ( preg_match( '/^[A-Z]{2,6}$/', $w ) ) {
				--$total; // Abbreviations (NWP, SEO, PDF) say nothing about the language of the sentence.
				continue;
			}
			$l = strtolower( $w );
			if ( isset( $this->data['brands'][ $l ] ) || '' !== $this->app_stem( $l ) ) {
				++$neutral; // Brand and app names (instagram, Facebooka, Twitter) say nothing about the language.
				continue;
			}
			if ( false !== strpos( $l, "'" ) || preg_match( '/[qwxy]/', $l ) || isset( self::EN_STOPWORDS[ $l ] ) || isset( $this->data['english'][ $l ] ) ) {
				++$hits;
			} elseif ( isset( self::EN_SR_NEUTRAL[ $l ] ) || ( self::english_has( $l ) && $this->is_serbian( $l ) ) || self::both_has( $l ) ) {
				++$neutral; // Written the same in both languages ("a", "to", "on", "link", "hotel"): decides nothing.
			} elseif ( ( self::english_has( $l ) || self::english_shape( $l ) ) && ! $this->is_serbian( $l ) ) {
				++$hits;
			} elseif ( strlen( $l ) > 2 && $this->is_serbian( $l ) && ! self::english_has( $l ) && ! self::english_shape( $l, true ) ) {
				++$serbian; // A clearly Serbian word ("Novi iPhone ...").
			}
		}
		$total -= $neutral;
		if ( $total < 1 ) {
			return false;
		}
		if ( $serbian && $hits / $total < 0.8 ) {
			return false; // Mixed Serbian sentence: decide word by word.
		}
		// "Search results for", "Leave a Reply", "Email a link to a friend", "Posted on" ... or a short phrase
		// made only of foreign words ("Hello world").
		return ( $hits >= 2 && $hits / $total >= 0.5 ) || ( $total <= 3 && $hits === $total );
	}

	/**
	 * Transliterate a single word to Cyrillic.
	 *
	 * @param string $word Word.
	 * @return string
	 */
	public function word( $word ) {
		$info = $this->word_info( $word );
		return $info[0];
	}

	/**
	 * Transliterate a single word: [ result, reason ] (cached).
	 *
	 * @param string $word Word.
	 * @return array
	 */
	protected function word_info( $word ) {
		if ( isset( $this->cache[ $word ] ) ) {
			return $this->cache[ $word ];
		}
		$this->reason = 'none';
		$info         = array( $this->word_uncached( $word ), $this->reason );
		if ( count( $this->cache ) < 20000 ) {
			$this->cache[ $word ] = $info;
		}
		return $info;
	}

	/**
	 * Decision table for a single Latin word, checked in this order. Each rule either decides
	 * (returns [ result, reason ]) or passes (null). Words no rule decides go on to the dictionary
	 * step (Serbian / restored diacritics / English) and then letter-by-letter conversion.
	 *
	 * Order matters: your exceptions beat everything, app names and pronunciation spellings come
	 * before the foreign-letter check (Toyota has a y), and the curated English list comes last
	 * because the dictionary step may still recognise a Serbian word.
	 */
	const WORD_RULES = array(
		'rule_exception',        // Your and built-in whole-word exceptions (max → макс).
		'rule_app',              // App names and their case forms (Viber, na Viberu).
		'rule_transcribed',      // Foreign names by pronunciation (Mozart → Моцарт).
		'rule_foreign_letters',  // q, w, x, y, ä, é … → foreign word.
		'rule_roman',            // Roman numerals (II, XIV, V).
		'rule_camel',            // CamelCase brands (iPhone, WordPress).
		'rule_ignore',           // Words you keep in Latin.
		'rule_lorem',            // Lorem ipsum placeholder text.
		'rule_currency',         // RSD, EUR.
		'rule_latin_acronym',    // PDF, USB, HTML.
		'rule_serbian_acronym',  // EPS, MUP, NATO → ЕПС, МУП, НАТО.
		'rule_english',          // Curated English words and shapes (for, reading, Smith).
	);

	/**
	 * Transliterate a single word (no cache).
	 *
	 * @param string $word Word.
	 * @return string
	 */
	protected function word_uncached( $word ) {
		if ( ! self::has_latin( $word ) ) {
			$this->reason = 'none';
			return $word;
		}
		$lower = self::lower( $word );
		foreach ( self::WORD_RULES as $rule ) {
			$hit = $this->$rule( $word, $lower );
			if ( null !== $hit ) {
				$this->reason = $hit[1];
				return $hit[0];
			}
		}
		return $this->dictionary_step( $word, $lower );
	}

	/**
	 * Rule: whole-word exceptions (yours and built-in) – also for words with q, w, x, y.
	 *
	 * @param string $word  Word.
	 * @param string $lower Lowercase word.
	 * @return array|null
	 */
	protected function rule_exception( $word, $lower ) {
		if ( isset( $this->data['exceptions'][ $lower ] ) ) {
			return array( $this->apply_case( $word, $this->data['exceptions'][ $lower ] ), 'exception' );
		}
		if ( $word === $lower && isset( $this->data['lower_exceptions'][ $lower ] ) ) {
			return array( $this->data['lower_exceptions'][ $lower ], 'exception' );
		}
		return null;
	}

	/**
	 * Rule: app names and their case forms (Viber, na Viberu, WhatsAppom).
	 *
	 * @param string $word  Word.
	 * @param string $lower Lowercase word.
	 * @return array|null
	 */
	protected function rule_app( $word, $lower ) {
		$this->app_serbian = '';
		return $this->app_word( $word, $lower );
	}

	/**
	 * Lowercase word that is a brand name and also a Serbian word form (divi se, alfa i omega): set by
	 * app_word(), so the built-in "stay in Latin" list of brands does not keep it in Latin.
	 *
	 * @var string
	 */
	protected $app_serbian = '';

	/**
	 * Rule: foreign names written by pronunciation (Octavia → Октавија, Mozart → Моцарт).
	 *
	 * @param string $word  Word.
	 * @param string $lower Lowercase word.
	 * @return array|null
	 */
	protected function rule_transcribed( $word, $lower ) {
		if ( ! empty( self::LATIN_ACRONYMS[ $lower ] ) && strtoupper( $word ) === $word && strlen( $word ) > 1 ) {
			return null; // In capitals it is the technical abbreviation (AJAX), not the name (Ajax → Ајакс).
		}
		$tr = $this->transcribe_word( $word, $lower );
		return null === $tr ? null : array( $tr, 'transcribed' );
	}

	/**
	 * Rule: letters Serbian Latin does not have → foreign word, keep.
	 *
	 * @param string $word  Word.
	 * @param string $lower Lowercase word.
	 * @return array|null
	 */
	protected function rule_foreign_letters( $word, $lower ) {
		return preg_match( '/[qwxyQWXYäöüßéèêëáàâíìîóòôúùûñçøåæœÄÖÜÉÈÁÀÍÓÚÑÇØÅÆ]/u', $word ) ? array( $word, 'foreign' ) : null;
	}

	/**
	 * Rule: Roman numerals (II, IV, XIV, MMXXVI, V, X). A single "I" is the Serbian conjunction.
	 *
	 * @param string $word  Word.
	 * @param string $lower Lowercase word.
	 * @return array|null
	 */
	protected function rule_roman( $word, $lower ) {
		if ( 'V' === $word || 'X' === $word || ( strlen( $word ) > 1 && preg_match( '/^M{0,4}(CM|CD|D?C{0,3})(XC|XL|L?X{0,3})(IX|IV|V?I{0,3})$/', $word ) ) ) {
			return array( $word, 'roman' );
		}
		return null;
	}

	/**
	 * Rule: CamelCase / brand-like (iPhone, WordPress, eBay, McDonald).
	 *
	 * @param string $word  Word.
	 * @param string $lower Lowercase word.
	 * @return array|null
	 */
	protected function rule_camel( $word, $lower ) {
		return preg_match( '/\p{Ll}\p{Lu}/u', $word ) ? array( $word, 'camel' ) : null;
	}

	/**
	 * Rule: words you keep in Latin.
	 *
	 * @param string $word  Word.
	 * @param string $lower Lowercase word.
	 * @return array|null
	 */
	protected function rule_ignore( $word, $lower ) {
		if ( isset( $this->data['user_ignore_cap'][ $lower ] ) ) {
			return $word !== $lower ? array( $word, 'ignore' ) : null;
		}
		if ( ! isset( $this->data['ignore'][ $lower ] ) ) {
			return null;
		}
		// A built-in brand written in lower case that is a Serbian word form: an ordinary word.
		// Capitalized it stays the brand (Netflix, Nike);
		// your own "Stay in Latin" list always wins.
		// Only a word the dictionary has as written (not with restored diacritics: zoom ≠ žoom) and
		// that is not also English (king, as in "king size").
		if ( $this->app_serbian === $lower && ! isset( $this->data['user_ignore'][ $lower ] ) && self::dictionary_has( $lower ) && ! self::english_also( $lower ) ) {
			return null;
		}
		return array( $word, 'ignore' );
	}

	/**
	 * Rule: placeholder text of themes and demo content (Lorem ipsum) stays Latin.
	 *
	 * @param string $word  Word.
	 * @param string $lower Lowercase word.
	 * @return array|null
	 */
	protected function rule_lorem( $word, $lower ) {
		return self::lorem_strong( $lower ) ? array( $word, 'lorem' ) : null;
	}

	/**
	 * Rule: currency codes stay Latin (2.500 RSD, 25 EUR) – an exception can override.
	 *
	 * @param string $word  Word.
	 * @param string $lower Lowercase word.
	 * @return array|null
	 */
	protected function rule_currency( $word, $lower ) {
		return isset( self::CURRENCIES[ $word ] ) ? array( $word, 'foreign' ) : null;
	}

	/**
	 * Rule: technical abbreviations in capitals (PDF, USB, HTML, GPS, SEO) stay Latin.
	 *
	 * @param string $word  Word.
	 * @param string $lower Lowercase word.
	 * @return array|null
	 */
	protected function rule_latin_acronym( $word, $lower ) {
		return ( ! empty( self::LATIN_ACRONYMS[ $lower ] ) && strtoupper( $word ) === $word ) ? array( $word, 'foreign' ) : null;
	}

	/**
	 * Rule: Serbian and well-known abbreviations in capitals (EPS, NIS, MUP, RTS, UEFA, NATO) in Cyrillic.
	 *
	 * @param string $word  Word.
	 * @param string $lower Lowercase word.
	 * @return array|null
	 */
	protected function rule_serbian_acronym( $word, $lower ) {
		return ( isset( self::ACRONYMS[ $lower ] ) && strtoupper( $word ) === $word ) ? array( self::ACRONYMS[ $lower ], 'converted' ) : null;
	}

	/**
	 * Rule: curated English words and letter combinations that never occur in Serbian words –
	 * Latin even if the dictionary lists the word (for, reading, Smith, right).
	 *
	 * @param string $word  Word.
	 * @param string $lower Lowercase word.
	 * @return array|null
	 */
	protected function rule_english( $word, $lower ) {
		// A Serbian sport word wins over the English list and the English letter shapes (sparing,
		// nathvat, strečing).
		if ( self::sport_has( $lower ) ) {
			return null;
		}
		if ( isset( $this->data['english'][ $lower ] ) || isset( self::EN_STOPWORDS[ $lower ] ) || self::english_shape( $lower, true ) ) {
			return array( $word, 'english' );
		}
		return null;
	}

	/**
	 * After the rules: is it Serbian (dictionary, restored diacritics) or English / an unknown
	 * abbreviation? Serbian and unknown words are converted letter by letter.
	 *
	 * @param string $word  Word.
	 * @param string $lower Lowercase word.
	 * @return string
	 */
	protected function dictionary_step( $word, $lower ) {
		$serbian = $this->is_serbian( $lower ); // true / false / null (dictionary off).
		if ( false === $serbian && self::dictionary_ext( $lower ) ) {
			$serbian = true; // A rarer form from the extended dictionary (poodavno, hiperbolički).
		}
		$from_dict     = ( true === $serbian );
		$restored_flag = false;

		// Text without diacritics: zivot → život, medju → među, sta → šta, cevapcici → ćevapčići.
		if ( $this->opts['dj_mode'] && null !== $serbian && ! preg_match( '/[čćžšđ]/u', $lower ) && preg_match( '/[csz]|dj/', $lower ) ) {
			$restored = $this->restore_diacritics( $lower );
			// Serbian surnames end in -ić (Petrovic → Petrović, Jovanovic → Jovanović), never -ič.
			if ( preg_match( '/^\p{Lu}/u', $word ) && strlen( $lower ) > 5 && preg_match( '/ic(a|u|em|i|ima|e)?$/', $lower, $sm ) && ! self::english_has( $lower ) && ! isset( $this->data['english'][ $lower ] ) ) {
				$suffix = isset( $sm[1] ) ? $sm[1] : '';
				$stem   = mb_substr( null !== $restored ? $restored : $lower, 0, -2 - strlen( $suffix ) );
				$base   = $stem . 'ić';
				if ( null === self::$freq ) {
					self::$freq = include __DIR__ . '/data-frequency.php';
				}
				$common_word = ( isset( self::$freq[ $lower ] ) && self::$freq[ $lower ] < 3000 ) || ( '' !== $suffix && ( self::dictionary_has( $lower ) || self::dictionary_ext( $lower ) ) );
				// A sport word at the start of a sentence is not a surname (Bucice → Bučice, not Bučiće).
				$common_word = $common_word || ( null !== $restored && self::sport_has( $restored ) );
				// A common Serbian surname in any case (Petrovica, Jovanovicu, Colic) wins unless the word is a
				// frequent common noun (granica); other surnames only in the base form the dictionary knows.
				if ( ! $common_word && self::is_common_name( $base ) ) {
					$restored = $base . $suffix;
				} elseif ( '' === $suffix && ( self::dictionary_has( $base ) || self::dictionary_ext( $base ) ) ) {
					$restored = $base;
				}
			}
			if ( null !== $restored ) {
				$word          = self::case_like( $word, $restored );
				$lower         = $restored;
				$from_dict     = true;
				$restored_flag = true;
			}
		}

		// A surname written without diacritics (Markovic, Djokovic, Ivanovicu) in a text that otherwise has
		// them: still a Serbian surname. Only a well-known one (the list of common surnames), only when the
		// word starts with a capital, and never when the dictionary knows it as a common word.
		if ( ! $from_dict && ! $this->opts['dj_mode'] && preg_match( '/^\p{Lu}/u', $word ) && strlen( $lower ) > 5 && preg_match( '/^[a-z]+ic(a|u|em|i|ima|e)?$/', $lower, $sm ) ) {
			$suffix = isset( $sm[1] ) ? $sm[1] : '';
			$stem   = mb_substr( $lower, 0, -2 - strlen( $suffix ) );
			foreach ( array( $stem, str_replace( 'dj', 'đ', $stem ) ) as $try ) {
				if ( self::is_common_name( $try . 'ić' ) ) {
					$word          = self::case_like( $word, $try . 'ić' . $suffix );
					$lower         = $try . 'ić' . $suffix;
					$from_dict     = true;
					$restored_flag = true;
					break;
				}
			}
		}

		// English / foreign word that is not Serbian: keep Latin (Hello, Commentar, shipping, coffee).
		if ( ! $from_dict && ( isset( $this->data['english'][ $lower ] ) || self::english_has( $lower ) || self::english_shape( $lower ) ) ) {
			$this->reason = 'english';
			return $word;
		}

		// An unknown abbreviation in capitals (PDF, CSS, GPS, API, SEO, CPU) stays Latin: Serbian ones are in
		// ACRONYMS above, and a real Serbian word in capitals (ZAŠTO, KUPI) is known to the dictionary.
		if ( ! $from_dict && strtoupper( $word ) === $word && preg_match( '/^[A-Z][A-Z0-9]{1,5}$/', $word ) && preg_match( '/[A-Z]{2}/', $word ) ) {
			$this->reason = 'foreign';
			return $word;
		}

		$this->reason = $from_dict ? ( $restored_flag ? 'restored' : 'dictionary' ) : ( null === $serbian ? 'converted' : 'unknown' );
		return $this->spell( $word, $lower, $from_dict );
	}

	/**
	 * Letter-by-letter Latin → Cyrillic for a word that is to be converted: digraphs (lj, nj, dž)
	 * unless a known break says otherwise (nadživeti, konjunkcija), case kept.
	 *
	 * @param string $word      Word (case as written).
	 * @param string $lower     Lowercase word (with restored diacritics).
	 * @param bool   $from_dict The dictionary knows the word.
	 * @return string
	 */
	protected function spell( $word, $lower, $from_dict ) {
		$chars  = self::chars( $word );
		$lchars = self::chars( $lower );
		$n      = count( $lchars );
		if ( count( $chars ) !== $n ) {
			$chars = $lchars; // Should never happen; be safe.
		}

		// Positions (char index) where a digraph must not be formed (break BEFORE index).
		$breaks = array();
		foreach ( $this->data['breaks'] as $b ) {
			$offset = 0;
			while ( false !== ( $p = mb_strpos( $lower, $b['needle'], $offset ) ) ) { // phpcs:ignore Generic.CodeAnalysis.AssignmentInCondition.FoundInWhileCondition -- the position of each next match.
				if ( ! $b['anchored'] || 0 === $p ) {
					$breaks[ $p + $b['offset'] ] = true;
				}
				if ( $b['anchored'] ) {
					break;
				}
				$offset = $p + 1;
			}
		}
		if ( $this->opts['dj_mode'] && isset( $this->data['dj_merge_words'][ $lower ] ) ) {
			$breaks = array();
		}

		$digraphs = self::DIGRAPHS;
		if ( $this->opts['dj_mode'] && ! $from_dict ) {
			$digraphs['dj'] = 'ђ'; // Unknown word: fall back to rules (Djordje → Ђорђе).
		}

		$all_upper = ( self::upper_lat( $word ) === $word );
		$out       = '';
		for ( $i = 0; $i < $n; $i++ ) {
			$c     = $lchars[ $i ];
			$upper = ( $chars[ $i ] !== $c );
			if ( $i + 1 < $n && empty( $breaks[ $i + 1 ] ) ) {
				$pair = $c . $lchars[ $i + 1 ];
				if ( isset( $digraphs[ $pair ] ) ) {
					$cyr  = $digraphs[ $pair ];
					$out .= ( $upper || $all_upper ) ? self::CYR_UPPER[ $cyr ] : $cyr;
					++$i;
					continue;
				}
			}
			if ( isset( self::LAT_CYR[ $c ] ) ) {
				$cyr  = self::LAT_CYR[ $c ];
				$out .= $upper ? self::CYR_UPPER[ $cyr ] : $cyr;
			} else {
				$out .= $chars[ $i ];
			}
		}
		return $out;
	}

	/**
	 * App names (Viber, WhatsApp, Instagram …) and their Serbian case forms:
	 * [ result, reason ] or null when the word is not an app name.
	 *
	 * - "Latin" (default): the name and every case form stay as written (na Viberu, WhatsAppom).
	 * - "Cyrillic by pronunciation": Вајбер, на Вајберу, Вотсапом, Инстаграму.
	 * - App names that are also Serbian words (telegram, signal) written in lower case are ordinary words.
	 *
	 * @param string $word  Word.
	 * @param string $lower Lowercase word.
	 * @return array|null
	 */
	/**
	 * App name the (lowercase) word is a form of: "viber" for viber, viberu, viberom; '' when none.
	 *
	 * @param string $lower Lowercase word.
	 * @return string
	 */
	protected function app_stem( $lower ) {
		$apps = $this->data['apps'];
		if ( ! $apps ) {
			return '';
		}
		$hit = self::name_stem( $apps, $lower );
		return null === $hit ? '' : $hit[0];
	}

	/**
	 * Stem of a foreign name in a map, allowing Serbian case endings and a dropped final vowel
	 * (barcelona: barcelonu, barceloni; corolla: corollu): [ key, ending ] or null.
	 *
	 * @param array  $map   Lowercase name => value.
	 * @param string $lower Lowercase word.
	 * @return array|null
	 */
	protected static function name_stem( array $map, $lower ) {
		if ( isset( $map[ $lower ] ) ) {
			return array( $lower, '' );
		}
		foreach ( self::APP_ENDINGS as $e ) {
			$len = strlen( $e );
			if ( strlen( $lower ) <= $len + 2 || substr( $lower, -$len ) !== $e ) {
				continue;
			}
			$stem = substr( $lower, 0, -$len );
			if ( isset( $map[ $stem ] ) ) {
				return array( $stem, $e );
			}
			foreach ( array( 'a', 'o', 'e' ) as $v ) {
				if ( isset( $map[ $stem . $v ] ) ) {
					return array( $stem . $v, $e );
				}
			}
		}
		return null;
	}

	/**
	 * Cyrillic form of a transcribed name with a case ending: [ key, ending ] → Барселону.
	 *
	 * @param string $cyr Cyrillic base (барселона).
	 * @param string $key Latin key (barcelona).
	 * @param string $end Latin ending (u).
	 * @param string $lower Whole lowercase word.
	 * @return string
	 */
	protected static function name_inflect( $cyr, $key, $end, $lower ) {
		if ( '' === $end ) {
			return $cyr;
		}
		if ( $key . $end !== $lower ) {
			$cyr = mb_substr( $cyr, 0, -1 ); // Final vowel dropped (barcelon-u → барселон-у).
		}
		return $cyr . strtr( $end, self::LAT_CYR );
	}

	/**
	 * Is the lowercase word a Serbian word, also when written without diacritics in "dj" mode (vise → više)?
	 *
	 * @param string $lower Lowercase word.
	 * @return bool
	 */
	protected function serbian_form( $lower, $frequent_only = false ) {
		if ( null === self::$freq ) {
			self::$freq = include __DIR__ . '/data-frequency.php';
		}
		$known = self::dictionary_has( $lower ) || self::dictionary_ext( $lower );
		if ( ! $known && ! empty( $this->opts['dj_mode'] ) && ! preg_match( '/[čćžšđ]/u', $lower ) && preg_match( '/[csz]|dj/', $lower ) ) {
			$restored = $this->restore_diacritics( $lower );
			if ( null !== $restored ) {
				$known = true;
				$lower = $restored;
			}
		}
		if ( ! $known ) {
			return false;
		}
		return ! $frequent_only || ( isset( self::$freq[ $lower ] ) && self::$freq[ $lower ] < 5000 );
	}

	/**
	 * Foreign names Serbian texts write by pronunciation (people, places, clubs, car models, dishes).
	 *
	 * @param string $word  Word.
	 * @param string $lower Lowercase word.
	 * @return string|null
	 */
	protected function transcribe_word( $word, $lower ) {
		$map = $this->data['transcribe'];
		if ( ! $map || isset( $this->data['user_ignore'][ $lower ] ) ) {
			return null;
		}
		$hit = self::name_stem( $map, $lower );
		if ( null === $hit ) {
			return null;
		}
		list( $key, $end ) = $hit;
		if ( isset( $this->data['user_ignore'][ $key ] ) ) {
			return null;
		}
		if ( '' !== $end && $this->serbian_form( $lower, $word !== $lower ) ) {
			return null; // A Serbian word that only looks like a case form (stilove, tipovi; Više, Treći).
		}
		return $this->apply_case( $word, self::name_inflect( $map[ $key ], $key, $end, $lower ) );
	}

	protected function app_word( $word, $lower ) {
		$apps = $this->data['apps'];
		$stem = $this->app_stem( $lower );
		if ( '' === $stem ) {
			return null;
		}
		$end = ( substr( $lower, 0, strlen( $stem ) ) === $stem ) ? substr( $lower, strlen( $stem ) ) : substr( $lower, strlen( $stem ) - 1 );
		if ( isset( $this->data['user_ignore'][ $lower ] ) || isset( $this->data['user_ignore'][ $stem ] ) ) {
			return array( $word, 'ignore' ); // Your "Stay in Latin" list wins.
		}
		$lowercase = ( $word === $lower );
		if ( $lowercase && isset( $this->data['app_words'][ $stem ] ) ) {
			// "poslao sam telegram", "telegramom", "signal za prolaz": ordinary Serbian words.
			return array( $this->plain_cyrillic( $word ), 'converted' );
		}
		if ( ( $lowercase || '' !== $end ) && $this->serbian_form( $lower, ! $lowercase ) ) {
			$this->app_serbian = $lower; // Not caught by the brand list in rule_ignore() either.
			return null; // A Serbian word (instagramu, temu, alfa; Više, Treći): as usual.
		}
		if ( empty( $this->opts['apps_cyrillic'] ) || '' === $apps[ $stem ] ) {
			return array( $word, 'app' );
		}
		return array( $this->apply_case( $word, self::name_inflect( $apps[ $stem ], $stem, $end, $lower ) ), 'app_cyr' );
	}

	/**
	 * Letter-by-letter Cyrillic form of a word (a suggestion for words that stay in Latin):
	 * Hilton → Хилтон, Wolt → Волт.
	 *
	 * @param string $word Word.
	 * @return string
	 */
	public function plain_cyrillic( $word ) {
		$lower = strtr(
			self::lower( $word ),
			array(
				'x' => 'ks',
				'w' => 'v',
				'q' => 'k',
				'y' => 'j',
			)
		);
		$out   = strtr( $lower, array_merge( self::DIGRAPHS, self::LAT_CYR ) );
		return $this->apply_case( $word, $out );
	}

	/**
	 * Explain how a word is handled: [ result, reason ].
	 * Reasons: dictionary, restored, unknown, converted, exception, ignore, english, foreign, roman, camel, none.
	 *
	 * @param string $word Word.
	 * @return array
	 */
	public function explain( $word ) {
		$this->reason = 'none';
		$result       = $this->word_uncached( $word );
		return array( $result, $this->reason );
	}

	/**
	 * Uppercase a Latin word.
	 *
	 * @param string $s String.
	 * @return string
	 */
	protected static function upper_lat( $s ) {
		if ( function_exists( 'mb_strtoupper' ) ) {
			return mb_strtoupper( $s, 'UTF-8' );
		}
		return strtoupper( strtr( $s, array_flip( self::LAT_LOWER ) ) );
	}

	/**
	 * Apply the case pattern of $source to Cyrillic $target.
	 *
	 * @param string $source Original word.
	 * @param string $target Cyrillic lowercase word.
	 * @return string
	 */
	protected function apply_case( $source, $target ) {
		if ( mb_strlen( $source ) > 1 && self::upper_lat( $source ) === $source ) {
			return self::upper_cyr( $target );
		}
		$first = mb_substr( $source, 0, 1 );
		if ( self::lower( $first ) !== $first ) {
			return self::upper_cyr( mb_substr( $target, 0, 1 ) ) . mb_substr( $target, 1 );
		}
		return $target;
	}

	/* ------------------------------------------------------------------
	 * Generic
	 * ------------------------------------------------------------------ */

	/**
	 * Transliterate plain text to a script.
	 *
	 * @param string $text   Text.
	 * @param string $script 'lat' or 'cir'.
	 * @return string
	 */
	public function convert( $text, $script ) {
		return 'lat' === $script ? self::to_latin( $text ) : $this->to_cyrillic( $text );
	}

	/**
	 * Parse a textarea of "latin = ћирилица" lines.
	 *
	 * @param string $raw Raw text.
	 * @return array
	 */
	public static function parse_exceptions( $raw ) {
		$out = array();
		foreach ( preg_split( '/\r\n|\r|\n/', (string) $raw ) as $line ) {
			$line = trim( $line );
			if ( '' === $line || 0 === strpos( $line, '#' ) || false === strpos( $line, '=' ) ) {
				continue;
			}
			list( $lat, $cyr ) = array_map( 'trim', explode( '=', $line, 2 ) );
			if ( '' !== $lat && '' !== $cyr ) {
				$out[ $lat ] = $cyr;
			}
		}
		return $out;
	}

	/**
	 * Parse a textarea / comma-separated list of words.
	 *
	 * @param string $raw Raw text.
	 * @return string[]
	 */
	public static function parse_lines( $raw ) {
		$items = preg_split( '/\r\n|\r|\n/', (string) $raw );
		$items = array_filter( array_map( 'trim', $items ), 'strlen' );
		return array_values( $items );
	}

	/**
	 * Parse a textarea / comma-separated list of words.
	 *
	 * @param string $raw Raw text.
	 * @return string[]
	 */
	public static function parse_list( $raw ) {
		$items = preg_split( '/[\r\n,]+/', (string) $raw );
		$items = array_filter( array_map( 'trim', $items ), 'strlen' );
		return array_values( $items );
	}
}
