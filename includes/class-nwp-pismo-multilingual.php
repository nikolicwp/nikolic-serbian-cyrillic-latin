<?php
/**
 * Compatibility with multilingual plugins: WPML, Polylang, TranslatePress,
 * Weglot, GTranslate and qTranslate-XT (Loco Translate needs nothing: it only
 * edits translation files, which the plugin converts like any other translation).
 *
 * The plugin works only on pages in Serbian. Pages in other languages are left
 * untouched: no transliteration, no switcher, no /lat/ addresses.
 *
 * @package NWP_Pismo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Multilingual integration.
 */
class NWP_Pismo_Multilingual {

	/**
	 * Cached "is the current page Serbian?" (set once the request is parsed).
	 *
	 * @var bool|null
	 */
	protected static $serbian = null;

	/**
	 * Other-language URLs and prefixes found in the page's own hreflang tags.
	 *
	 * @var array
	 */
	protected static $page_alternates = array(
		'urls'     => array(),
		'prefixes' => array(),
	);

	/** Common ISO 639-1 language codes used as URL prefixes (Serbian ones excluded). */
	const LANG_CODES = array( 'en', 'de', 'fr', 'it', 'es', 'pt', 'nl', 'ru', 'uk', 'pl', 'cs', 'sk', 'sl', 'hr', 'bs', 'mk', 'bg', 'ro', 'hu', 'el', 'tr', 'sq', 'sv', 'no', 'nb', 'da', 'fi', 'et', 'lv', 'lt', 'zh', 'ja', 'ko', 'ar', 'he', 'hi', 'fa', 'ka', 'hy', 'az', 'kk', 'be', 'is', 'ga', 'mt', 'ca', 'eu', 'gl', 'cy', 'lb', 'vi', 'th', 'id', 'ms', 'me' );

	/**
	 * Cached foreign-language path prefixes.
	 *
	 * @var string[]|null
	 */
	protected static $prefixes = null;

	/**
	 * Detected multilingual plugin.
	 *
	 * @return string wpml|polylang|translatepress|weglot|qtranslate|gtranslate|''
	 */
	public static function plugin() {
		// Called for every translated string: the answer is cached once all plugins are loaded,
		// and class_exists() never triggers autoloaders (a Composer lookup per call is slow).
		static $cached = null;
		if ( null !== $cached ) {
			return $cached;
		}
		$found = self::detect_plugin();
		if ( did_action( 'setup_theme' ) ) {
			$cached = $found;
		}
		return $found;
	}

	/**
	 * Detect the multilingual plugin.
	 *
	 * @return string
	 */
	protected static function detect_plugin() {
		// Real plugins first: TranslatePress (and others) also register WPML-compatible
		// filters such as "wpml_current_language", which must not be taken for WPML.
		if ( defined( 'ICL_SITEPRESS_VERSION' ) ) {
			return 'wpml';
		}
		if ( function_exists( 'pll_current_language' ) ) {
			return 'polylang';
		}
		if ( class_exists( 'TRP_Translate_Press', false ) ) {
			return 'translatepress';
		}
		if ( function_exists( 'weglot_get_current_language' ) ) {
			return 'weglot';
		}
		if ( function_exists( 'qtranxf_getLanguage' ) ) {
			return 'qtranslate';
		}
		if ( has_filter( 'wpml_current_language' ) ) {
			return 'wpml'; // Another plugin with the WPML language API.
		}
		if ( class_exists( 'GTranslate', false ) || defined( 'GTRANSLATE_VERSION' ) ) {
			return 'gtranslate';
		}
		return '';
	}

	/**
	 * Plugins that rewrite every internal link on a translated page to that language
	 * (TranslatePress, Weglot): a link without a language prefix leads to the Serbian page.
	 *
	 * @return bool
	 */
	public static function rewrites_links() {
		return in_array( self::plugin(), array( 'translatepress', 'weglot' ), true );
	}

	/**
	 * Serbian language code at the start of a path relative to home ("/sr/…" → "sr"), or ''.
	 *
	 * @param string $rel Path relative to home, starting with "/".
	 * @return string
	 */
	public static function serbian_code_in_path( $rel ) {
		if ( preg_match( '~^/([a-z]{2,3}(?:[-_][a-z]{2,4})?)(?=/|$)~i', (string) $rel, $m ) && self::is_serbian_code( $m[1] ) ) {
			return $m[1];
		}
		return '';
	}

	/**
	 * Human-readable plugin name.
	 *
	 * @return string
	 */
	public static function plugin_name() {
		$names = array(
			'wpml'           => 'WPML',
			'polylang'       => 'Polylang',
			'translatepress' => 'TranslatePress',
			'weglot'         => 'Weglot',
			'qtranslate'     => 'qTranslate-XT',
			'gtranslate'     => 'GTranslate',
		);
		$p     = self::plugin();
		return isset( $names[ $p ] ) ? $names[ $p ] : '';
	}

	/**
	 * Is a language code / locale Serbian (sr, sr_RS, sr-Latn, srp, cnr …)?
	 *
	 * @param string $code Code.
	 * @return bool
	 */
	public static function is_serbian_code( $code ) {
		$code = strtolower( (string) $code );
		$yes  = (bool) preg_match( '/^(sr|srp|cnr|rs)([_@-]|$)/', $code );
		/**
		 * Filters whether a language code counts as Serbian (e.g. add "bs" or "me").
		 *
		 * @param bool   $yes  Is Serbian.
		 * @param string $code Language code or locale.
		 */
		return (bool) apply_filters( 'nwp_pismo_is_serbian_language', $yes, $code );
	}

	/**
	 * Language of the current request as reported by the multilingual plugin (or null).
	 *
	 * @return string|null
	 */
	public static function current_language() {
		switch ( self::plugin() ) {
			case 'wpml':
				$l = apply_filters( 'wpml_current_language', null ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML API.
				return ( $l && 'all' !== $l ) ? (string) $l : null;
			case 'polylang':
				$l = pll_current_language( 'locale' );
				return $l ? (string) $l : null;
			case 'translatepress':
				global $TRP_LANGUAGE; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase
				return ! empty( $TRP_LANGUAGE ) ? (string) $TRP_LANGUAGE : null; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase
			case 'weglot':
				$l = weglot_get_current_language();
				return $l ? (string) $l : null;
			case 'qtranslate':
				$l = qtranxf_getLanguage();
				return $l ? (string) $l : null;
		}
		return null; // GTranslate (free) translates in the browser; the server always serves the original.
	}

	/**
	 * Is a site without a multilingual plugin in Serbian? The "Site language" setting decides; on
	 * "Automatic" the language of WordPress (not the language of the user's dashboard).
	 *
	 * @return bool
	 */
	public static function site_is_serbian() {
		$lang = NWP_Pismo_Settings::get( 'site_language' );
		if ( 'serbian' === $lang ) {
			return true;
		}
		if ( 'other' === $lang ) {
			return false;
		}
		return self::is_serbian_code( get_locale() );
	}

	/**
	 * Forget the cached answer of is_serbian() (after the settings change).
	 */
	public static function reset() {
		self::$serbian = null;
	}

	/**
	 * Is the current page in Serbian? Without a multilingual plugin, the language of the site
	 * decides (site_is_serbian()).
	 *
	 * @return bool
	 */
	public static function is_serbian() {
		if ( null !== self::$serbian ) {
			return self::$serbian;
		}
		if ( '' === self::plugin() ) {
			$yes = self::site_is_serbian();
		} else {
			$lang = self::current_language();
			$yes  = ( null === $lang ) ? true : self::is_serbian_code( $lang );
		}
		// Cache only once the request has been parsed (language plugins decide during parse_request).
		if ( did_action( 'wp' ) || is_admin() ) {
			self::$serbian = $yes;
		}
		return $yes;
	}

	/**
	 * Is the site's original content (what the editor stores) written in Serbian?
	 * False when e.g. TranslatePress / Weglot translate an English site into Serbian:
	 * then bulk tools must not touch the stored (English) content.
	 *
	 * @return bool
	 */
	public static function content_is_serbian() {
		switch ( self::plugin() ) {
			case 'translatepress':
				$s = get_option( 'trp_settings', array() );
				return empty( $s['default-language'] ) || self::is_serbian_code( $s['default-language'] );
			case 'weglot':
				return ! function_exists( 'weglot_get_original_language' ) || self::is_serbian_code( weglot_get_original_language() );
			case '':
				return self::site_is_serbian();
		}
		return true; // WPML, Polylang: every post has its own language (see query_args()).
	}

	/**
	 * Is a single post written in Serbian? (WPML / Polylang store a language per post.)
	 *
	 * @param int $post_id Post ID.
	 * @return bool
	 */
	public static function post_is_serbian( $post_id ) {
		if ( ! self::content_is_serbian() ) {
			return false;
		}
		$post_id = (int) $post_id;
		if ( $post_id ) {
			if ( 'polylang' === self::plugin() && function_exists( 'pll_get_post_language' ) ) {
				$l = pll_get_post_language( $post_id, 'locale' );
				return ! $l || self::is_serbian_code( $l );
			}
			if ( 'wpml' === self::plugin() ) {
				$d = apply_filters( 'wpml_post_language_details', null, $post_id ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML API.
				return ! is_array( $d ) || empty( $d['language_code'] ) || self::is_serbian_code( $d['language_code'] );
			}
		}
		return true;
	}

	/**
	 * Language slug of Serbian in WPML / Polylang (or null).
	 *
	 * @return string|null
	 */
	public static function serbian_slug() {
		if ( 'polylang' === self::plugin() && function_exists( 'pll_languages_list' ) ) {
			$slugs   = (array) pll_languages_list( array( 'fields' => 'slug' ) );
			$locales = (array) pll_languages_list( array( 'fields' => 'locale' ) );
			foreach ( $slugs as $i => $slug ) {
				if ( self::is_serbian_code( isset( $locales[ $i ] ) ? $locales[ $i ] : $slug ) ) {
					return $slug;
				}
			}
		}
		if ( 'wpml' === self::plugin() ) {
			$langs = apply_filters( 'wpml_active_languages', null, array( 'skip_missing' => 0 ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML API.
			foreach ( (array) $langs as $code => $l ) {
				$locale = is_array( $l ) && isset( $l['default_locale'] ) ? $l['default_locale'] : $code;
				if ( self::is_serbian_code( $code ) || self::is_serbian_code( $locale ) ) {
					return (string) $code;
				}
			}
		}
		return null;
	}

	/**
	 * Home URL of the Serbian version of the site.
	 *
	 * @return string
	 */
	public static function serbian_home_url() {
		$url  = home_url( '/' );
		$slug = self::serbian_slug();
		if ( $slug && 'polylang' === self::plugin() && function_exists( 'pll_home_url' ) ) {
			$url = pll_home_url( $slug );
		} elseif ( $slug && 'wpml' === self::plugin() ) {
			$url = apply_filters( 'wpml_permalink', $url, $slug, true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML API.
		}
		return self::serbian_url( $url );
	}

	/**
	 * Is Serbian a translation of every page of a site written in another language
	 * (TranslatePress or Weglot on an English site)? Then the Serbian pages live under /sr/.
	 *
	 * @return bool
	 */
	public static function serbian_is_translation() {
		return self::rewrites_links() && ! self::content_is_serbian() && '' !== self::serbian_prefix() && self::serbian_is_published();
	}

	/**
	 * Locale of Serbian among the languages of TranslatePress that visitors can open ("sr_RS"), or ''.
	 *
	 * @return string
	 */
	public static function translatepress_serbian_locale() {
		$s = get_option( 'trp_settings', array() );
		foreach ( isset( $s['publish-languages'] ) ? (array) $s['publish-languages'] : array() as $locale ) {
			if ( self::is_serbian_code( $locale ) ) {
				return (string) $locale;
			}
		}
		return '';
	}

	/**
	 * Can visitors open the Serbian pages? False while Serbian is a language of TranslatePress
	 * that is not published yet (only administrators see it): such pages are not announced
	 * in hreflang links and in the sitemap.
	 *
	 * @return bool
	 */
	public static function serbian_is_published() {
		return 'translatepress' !== self::plugin() || '' !== self::translatepress_serbian_locale();
	}

	/**
	 * Database tables that hold the Serbian translations of a site written in another language
	 * (TranslatePress: page texts and the texts of the theme and plugins). Empty when there are none.
	 *
	 * @return string[]
	 */
	public static function translation_tables() {
		global $wpdb;
		static $tables = null;
		if ( null !== $tables ) {
			return $tables;
		}
		$tables = array();
		if ( 'translatepress' !== self::plugin() || self::content_is_serbian() ) {
			return $tables;
		}
		$s       = get_option( 'trp_settings', array() );
		$default = isset( $s['default-language'] ) ? (string) $s['default-language'] : '';
		foreach ( isset( $s['translation-languages'] ) ? (array) $s['translation-languages'] : array() as $locale ) {
			if ( ! self::is_serbian_code( $locale ) || '' === $default ) {
				continue;
			}
			foreach ( array( 'trp_dictionary_' . $default . '_' . $locale, 'trp_gettext_' . $locale ) as $name ) {
				$name = $wpdb->prefix . strtolower( preg_replace( '/[^A-Za-z0-9_]/', '', $name ) );
				if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $name ) ) ) === $name ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- asks once per request whether the table of TranslatePress exists.
					$tables[] = $name;
				}
			}
		}
		return $tables;
	}

	/**
	 * Serbian address of a page on a site where every page exists in every language (TranslatePress,
	 * Weglot): /about-us/ and /en/about-us/ become /sr/about-us/, or /about-us/ when Serbian is the
	 * language of the site. On other sites the address is returned as it is.
	 *
	 * @param string $url Address of this site.
	 * @return string
	 */
	public static function serbian_url( $url ) {
		if ( ! self::rewrites_links() || ! is_string( $url ) || '' === $url ) {
			return $url;
		}
		$parts = wp_parse_url( $url );
		$home  = trailingslashit( NWP_Pismo::home_path() );
		$sr    = self::serbian_prefix();
		$path  = isset( $parts['path'] ) ? $parts['path'] : '/';
		if ( ! is_array( $parts ) || 0 !== strpos( trailingslashit( $path ), $home ) || ( '' !== $sr && 0 === stripos( trailingslashit( $path ), $sr ) ) ) {
			return $url; // Not an address of this site, or already Serbian.
		}
		if ( isset( $parts['host'] ) && strtolower( $parts['host'] ) !== strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) ) {
			return $url; // Another site.
		}
		// TranslatePress knows the address itself, also when it translates the words in it
		// (/about-us/ → /sr/o-nama/). The plain change of the prefix below is the fallback.
		if ( 'translatepress' === self::plugin() && isset( $parts['host'] ) ) {
			$locale = self::translatepress_serbian_locale();
			try {
				if ( '' !== $locale && class_exists( 'TRP_Translate_Press' ) && method_exists( 'TRP_Translate_Press', 'get_trp_instance' ) ) {
					$converter = TRP_Translate_Press::get_trp_instance()->get_component( 'url_converter' );
					if ( $converter && method_exists( $converter, 'get_url_for_language' ) ) {
						$own      = (string) $converter->get_url_for_language( $locale, $url, '' );
						$own_path = (string) wp_parse_url( $own, PHP_URL_PATH );
						$same     = strtolower( (string) wp_parse_url( $own, PHP_URL_HOST ) ) === strtolower( $parts['host'] );
						if ( '' !== $own && $same && ( '' === $sr ? '' === self::foreign_code_in_path( $own_path ) : 0 === stripos( trailingslashit( $own_path ), $sr ) ) ) {
							return $own;
						}
					}
				}
			} catch ( \Throwable $e ) {
				NWP_Pismo::failed( $e );
			}
		}
		$rest = substr( $path, strlen( $home ) );
		foreach ( self::foreign_prefixes() as $p ) {
			if ( 0 === stripos( trailingslashit( $path ), $p ) ) {
				$rest = (string) substr( trailingslashit( $path ), strlen( $p ) );
				$rest = '/' === substr( $path, -1 ) ? $rest : untrailingslashit( $rest );
				break;
			}
		}
		$new = ( '' !== $sr ? $sr : $home ) . ltrim( (string) $rest, '/' ); // Serbian at the site root when it has no prefix.
		$pos = isset( $parts['path'] ) ? strpos( $url, $parts['path'], isset( $parts['host'] ) ? strpos( $url, $parts['host'] ) + strlen( $parts['host'] ) : 0 ) : false;
		if ( false === $pos ) {
			// "https://example.com" without a path.
			$tail = '';
			if ( preg_match( '~[?#].*$~', $url, $m ) ) {
				$tail = $m[0];
				$url  = substr( $url, 0, -strlen( $tail ) );
			}
			return $url . $new . $tail;
		}
		return substr_replace( $url, $new, $pos, strlen( $parts['path'] ) );
	}

	/**
	 * URL of the Serbian version of the current page (used when a visitor on an English page
	 * picks Cyrillic or Latin). Falls back to the Serbian home page.
	 *
	 * @param string $current Current URL (without script prefix).
	 * @return string
	 */
	public static function serbian_url_for_current( $current ) {
		$url = '';
		try {
			switch ( self::plugin() ) {
				case 'wpml':
					$slug = self::serbian_slug();
					if ( $slug ) {
						$url = (string) apply_filters( 'wpml_permalink', $current, $slug, true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML API.
					}
					break;
				case 'polylang':
					$slug = self::serbian_slug();
					if ( $slug && function_exists( 'pll_the_languages' ) ) {
						$langs = pll_the_languages(
							array(
								'raw'                    => 1,
								'hide_if_no_translation' => 0,
								'echo'                   => 0,
							)
						);
						if ( isset( $langs[ $slug ]['url'] ) && empty( $langs[ $slug ]['no_translation'] ) ) {
							$url = (string) $langs[ $slug ]['url'];
						}
					}
					break;
				case 'translatepress':
					$s = get_option( 'trp_settings', array() );
					foreach ( isset( $s['publish-languages'] ) ? (array) $s['publish-languages'] : array() as $locale ) {
						if ( self::is_serbian_code( $locale ) && class_exists( 'TRP_Translate_Press' ) && method_exists( 'TRP_Translate_Press', 'get_trp_instance' ) ) {
							$converter = TRP_Translate_Press::get_trp_instance()->get_component( 'url_converter' );
							if ( $converter && method_exists( $converter, 'get_url_for_language' ) ) {
								$url = (string) $converter->get_url_for_language( $locale, $current, '' );
							}
						}
					}
					break;
			}
		} catch ( \Throwable $e ) {
			NWP_Pismo::failed( $e );
			$url = '';
		}
		if ( '' === $url || untrailingslashit( $url ) === untrailingslashit( $current ) ) {
			// Generic: replace the language segment (/en/page → /page or /sr/page).
			$home  = trailingslashit( NWP_Pismo::home_path() );
			$parts = wp_parse_url( $current );
			$path  = isset( $parts['path'] ) ? $parts['path'] : '/';
			$rest  = substr( $path, strlen( $home ) );
			if ( preg_match( '~^([a-z]{2,3}(?:[-_][a-z]{2,4})?)(/|$)~i', $rest, $m ) && ! self::is_serbian_code( $m[1] ) ) {
				$rest = substr( $rest, strlen( $m[1] ) + 1 );
				$sr   = self::serbian_prefix();
				$path = ( '' !== $sr ? $sr : $home ) . ltrim( (string) $rest, '/' );
				$url  = home_url( substr( $path, strlen( rtrim( NWP_Pismo::home_path(), '/' ) ) ) );
				// Translated slugs differ (/en/about-us/ ≠ /o-nama/): if the page does not exist, use the Serbian home page.
				if ( '' !== trim( (string) $rest, '/' ) && ! url_to_postid( $url ) ) {
					$url = self::serbian_home_url();
				}
			} else {
				$url = self::serbian_home_url();
			}
		}
		return remove_query_arg( NWP_Pismo::QUERY_ARG, $url );
	}

	/**
	 * Restrict content-tool queries to Serbian posts (Polylang). WPML is handled by run_in_serbian().
	 *
	 * @param array $args WP_Query args.
	 * @return array
	 */
	public static function query_args( $args ) {
		if ( 'polylang' === self::plugin() ) {
			$slug = self::serbian_slug();
			if ( $slug ) {
				$args['lang'] = $slug;
			}
		}
		if ( 'wpml' === self::plugin() ) {
			$args['suppress_filters'] = false; // Let WPML filter by the (switched) language.
		}
		return $args;
	}

	/**
	 * Run a callback with WPML switched to Serbian.
	 *
	 * @param callable $callback Callback.
	 * @return mixed
	 */
	public static function run_in_serbian( $callback ) {
		if ( 'wpml' !== self::plugin() ) {
			return call_user_func( $callback );
		}
		$slug = self::serbian_slug();
		$prev = apply_filters( 'wpml_current_language', null ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML API.
		if ( $slug ) {
			do_action( 'wpml_switch_language', $slug ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML API.
		}
		try {
			return call_user_func( $callback );
		} finally {
			do_action( 'wpml_switch_language', $prev ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML API.
		}
	}

	/**
	 * URL path prefixes of the other (non-Serbian) languages, e.g. [ '/en/', '/de/' ].
	 * Links under them never get the /lat/ prefix.
	 *
	 * @return string[]
	 */
	public static function foreign_prefixes() {
		if ( null !== self::$prefixes ) {
			return self::$prefixes;
		}
		$paths = array();
		$home  = NWP_Pismo::home_path();
		try {
			switch ( self::plugin() ) {
				case 'wpml':
					$langs = apply_filters( 'wpml_active_languages', null, array( 'skip_missing' => 0 ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML API.
					foreach ( (array) $langs as $code => $l ) {
						$locale = is_array( $l ) && isset( $l['default_locale'] ) ? $l['default_locale'] : $code;
						if ( ! self::is_serbian_code( $code ) && ! self::is_serbian_code( $locale ) ) {
							$paths[] = wp_parse_url( apply_filters( 'wpml_permalink', home_url( '/' ), $code, true ), PHP_URL_PATH ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML API.
						}
					}
					break;
				case 'polylang':
					if ( function_exists( 'pll_languages_list' ) && function_exists( 'pll_home_url' ) ) {
						$slugs   = (array) pll_languages_list( array( 'fields' => 'slug' ) );
						$locales = (array) pll_languages_list( array( 'fields' => 'locale' ) );
						foreach ( $slugs as $i => $slug ) {
							if ( ! self::is_serbian_code( isset( $locales[ $i ] ) ? $locales[ $i ] : $slug ) ) {
								$paths[] = wp_parse_url( pll_home_url( $slug ), PHP_URL_PATH );
							}
						}
					}
					break;
				case 'translatepress':
					$s       = get_option( 'trp_settings', array() );
					$default = isset( $s['default-language'] ) ? $s['default-language'] : '';
					$sub     = isset( $s['add-subdirectory-to-default-language'] ) && 'yes' === $s['add-subdirectory-to-default-language'];
					$langs   = isset( $s['publish-languages'] ) ? (array) $s['publish-languages'] : ( isset( $s['translation-languages'] ) ? (array) $s['translation-languages'] : array() );
					foreach ( $langs as $locale ) {
						if ( self::is_serbian_code( $locale ) || ( $locale === $default && ! $sub ) ) {
							continue;
						}
						$slug    = isset( $s['url-slugs'][ $locale ] ) ? $s['url-slugs'][ $locale ] : strtolower( substr( $locale, 0, 2 ) );
						$paths[] = $home . '/' . $slug . '/';
					}
					break;
				case 'weglot':
					if ( function_exists( 'weglot_get_destination_languages' ) ) {
						foreach ( (array) weglot_get_destination_languages() as $l ) {
							$code = is_array( $l ) ? ( isset( $l['public'] ) ? $l['public'] : ( isset( $l['language_to'] ) ? $l['language_to'] : '' ) ) : ( is_object( $l ) && method_exists( $l, 'getExternalCode' ) ? $l->getExternalCode() : (string) $l );
							if ( $code && ! self::is_serbian_code( $code ) ) {
								$paths[] = $home . '/' . $code . '/';
							}
						}
					}
					break;
				case 'qtranslate':
					global $q_config;
					if ( ! empty( $q_config['enabled_languages'] ) ) {
						foreach ( (array) $q_config['enabled_languages'] as $code ) {
							if ( ! self::is_serbian_code( $code ) && ( empty( $q_config['default_language'] ) || $code !== $q_config['default_language'] || empty( $q_config['hide_default_language'] ) ) ) {
								$paths[] = $home . '/' . $code . '/';
							}
						}
					}
					break;
			}
		} catch ( \Throwable $e ) {
			NWP_Pismo::failed( $e );
			$paths = array();
		}
		$clean = array();
		foreach ( $paths as $p ) {
			$p = trailingslashit( (string) $p );
			// Ignore the plain home path (language shown on the same URLs as Serbian, e.g. by domain or ?lang=).
			if ( '/' !== $p && trailingslashit( $home ) !== $p && '' !== trim( $p, '/' ) ) {
				$clean[] = $p;
			}
		}
		/**
		 * Filters URL prefixes of non-Serbian languages (links under them never get the script prefix).
		 *
		 * @param string[] $clean Prefixes like "/en/".
		 */
		self::$prefixes = array_values( array_unique( (array) apply_filters( 'nwp_pismo_foreign_prefixes', $clean ) ) );
		return self::$prefixes;
	}

	/**
	 * URL prefix of the Serbian language when Serbian is not served from the site root
	 * (e.g. "/sr/" on an English site translated by TranslatePress, WPML or Polylang), or ''.
	 *
	 * @return string
	 */
	public static function serbian_prefix() {
		static $prefix = null;
		if ( null !== $prefix ) {
			return $prefix;
		}
		$prefix = '';
		$home   = trailingslashit( NWP_Pismo::home_path() );
		try {
			switch ( self::plugin() ) {
				case 'wpml':
				case 'polylang':
					$path = trailingslashit( (string) wp_parse_url( self::serbian_home_url(), PHP_URL_PATH ) );
					if ( $path !== $home && '/' !== $path ) {
						$prefix = $path;
					}
					break;
				case 'translatepress':
					$s   = get_option( 'trp_settings', array() );
					$def = isset( $s['default-language'] ) ? $s['default-language'] : '';
					$sub = isset( $s['add-subdirectory-to-default-language'] ) && 'yes' === $s['add-subdirectory-to-default-language'];
					foreach ( isset( $s['url-slugs'] ) ? (array) $s['url-slugs'] : array() as $locale => $slug ) {
						if ( self::is_serbian_code( $locale ) && ( $locale !== $def || $sub ) ) {
							$prefix = $home . $slug . '/';
						}
					}
					break;
				case 'weglot':
					if ( function_exists( 'weglot_get_original_language' ) && ! self::is_serbian_code( weglot_get_original_language() ) ) {
						$prefix = $home . 'sr/';
					}
					break;
			}
		} catch ( \Throwable $e ) {
			NWP_Pismo::failed( $e );
			$prefix = '';
		}
		return $prefix;
	}

	/**
	 * Language codes of URL prefixes that the plugin ignores completely (/en/, /de/ …).
	 * Setting "Other languages" (empty = common ISO 639-1 codes).
	 *
	 * @return string[]
	 */
	public static function ignored_codes() {
		static $codes = null;
		if ( null === $codes ) {
			$custom = NWP_Pismo_Transliterator::parse_list( str_replace( array( '/', ' ' ), array( '', ',' ), (string) NWP_Pismo_Settings::get( 'foreign_langs' ) ) );
			$codes  = $custom ? array_map( 'strtolower', $custom ) : self::LANG_CODES;
			$codes  = array_values(
				array_filter(
					$codes,
					static function ( $c ) {
						return '' !== $c && ! self::is_serbian_code( $c ) && NWP_Pismo_Settings::get( 'slug_lat' ) !== $c && NWP_Pismo_Settings::get( 'slug_cir' ) !== $c;
					}
				)
			);
		}
		return $codes;
	}

	/**
	 * Language code at the start of a path ("/en/page" → "en"), or '' when the path is Serbian.
	 * Works without any multilingual plugin API, so the plugin steps aside on /en/ pages in every setup.
	 *
	 * @param string $path Path including the home path.
	 * @return string
	 */
	public static function foreign_code_in_path( $path ) {
		$home = trailingslashit( NWP_Pismo::home_path() );
		$path = '/' . ltrim( (string) $path, '/' );
		if ( 0 !== stripos( trailingslashit( $path ), $home ) ) {
			return '';
		}
		$rest = substr( trailingslashit( $path ), strlen( $home ) );
		if ( ! preg_match( '~^([a-z]{2,3})((?:[-_][a-z]{2,4})?)/~i', $rest, $m ) || ! in_array( strtolower( $m[1] ), self::ignored_codes(), true ) ) {
			return '';
		}
		$code = strtolower( $m[1] );
		// Without a multilingual plugin or a list of your own, the ISO list is only a guess: a Serbian page
		// called /it-tim/, /me-time/ or /no/ must keep its Latin version. A segment with a suffix is then
		// never a language, and a bare one only when no published content has that slug.
		if ( '' === self::plugin() && ! self::custom_codes() ) {
			if ( '' !== $m[2] || self::slug_exists( $code ) ) {
				return '';
			}
		}
		return $code;
	}

	/**
	 * Did the user list the other languages themselves (setting "Other languages")?
	 *
	 * @return bool
	 */
	protected static function custom_codes() {
		return '' !== trim( (string) NWP_Pismo_Settings::get( 'foreign_langs' ) );
	}

	/**
	 * Is there a published post, page or product with this slug?
	 *
	 * @param string $slug Slug.
	 * @return bool
	 */
	protected static function slug_exists( $slug ) {
		static $cache = array();
		if ( ! isset( $cache[ $slug ] ) ) {
			global $wpdb;
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- one indexed lookup, kept for the request in $cache.
			$cache[ $slug ] = (bool) $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_name = %s AND post_status = 'publish' AND post_type NOT IN ('revision','nav_menu_item','attachment') LIMIT 1", $slug ) );
		}
		return $cache[ $slug ];
	}

	/**
	 * Learn other-language URLs from the page's hreflang tags (every multilingual plugin prints them).
	 * Works even when a plugin's API is unknown.
	 *
	 * @param string $html Page HTML.
	 */
	public static function learn_from_html( $html ) {
		if ( ! preg_match_all( '~<link\b[^>]*\bhreflang\s*=\s*["\']([^"\']+)["\'][^>]*>~i', $html, $m, PREG_SET_ORDER ) ) {
			return;
		}
		$foreign = array();
		$serbian = array();
		foreach ( $m as $tag ) {
			if ( ! preg_match( '~\bhref\s*=\s*["\']([^"\']+)["\']~i', $tag[0], $h ) ) {
				continue;
			}
			$lang = strtolower( $tag[1] );
			$url  = html_entity_decode( $h[1], ENT_QUOTES );
			if ( 'x-default' === $lang ) {
				continue;
			}
			if ( self::is_serbian_code( $lang ) ) {
				$serbian[] = (string) wp_parse_url( $url, PHP_URL_PATH );
			} else {
				$foreign[] = $url;
			}
		}
		$home = trailingslashit( NWP_Pismo::home_path() );
		foreach ( $foreign as $url ) {
			self::$page_alternates['urls'][] = untrailingslashit( strtok( $url, '#' ) );
			$path                            = (string) wp_parse_url( $url, PHP_URL_PATH );
			$rest                            = substr( $path, strlen( $home ) );
			if ( preg_match( '~^([a-zA-Z]{2,3}(?:[-_][a-zA-Z]{2,4})?)/~', $rest, $seg ) ) {
				$prefix = $home . $seg[1] . '/';
				$shared = false;
				foreach ( $serbian as $sp ) {
					if ( 0 === stripos( trailingslashit( $sp ), $prefix ) ) {
						$shared = true;
					}
				}
				if ( ! $shared && ! self::is_serbian_code( $seg[1] ) ) {
					self::$page_alternates['prefixes'][] = strtolower( $prefix );
				}
			}
		}
	}

	/**
	 * Path prefixes of other languages for the "remember my script" script.
	 *
	 * @return string[]
	 */
	public static function foreign_prefix_hints() {
		$home  = trailingslashit( NWP_Pismo::home_path() );
		$hints = self::foreign_prefixes();
		if ( '' === self::serbian_prefix() ) {
			foreach ( self::LANG_CODES as $code ) {
				$hints[] = $home . $code . '/';
			}
		}
		return array_values( array_unique( array_map( 'strtolower', $hints ) ) );
	}

	/**
	 * Is the URL one of the page's other-language alternates?
	 *
	 * @param string $url URL.
	 * @return bool
	 */
	public static function is_alternate_url( $url ) {
		if ( ! self::$page_alternates['urls'] ) {
			return false;
		}
		$u = untrailingslashit( strtok( html_entity_decode( $url, ENT_QUOTES ), '#' ) );
		foreach ( self::$page_alternates['urls'] as $alt ) {
			if ( $u === $alt || untrailingslashit( (string) wp_parse_url( $alt, PHP_URL_PATH ) ) === $u ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Does the path start with a language code of another language (/en/, /de/ …)?
	 * Used as a safety net for /cir/en/… requests when the multilingual plugin's API is unknown.
	 *
	 * @param string $path Path including the home path.
	 * @return bool
	 */
	public static function path_has_language_code( $path ) {
		return '' !== self::foreign_code_in_path( $path );
	}

	/**
	 * Does a path (relative to the site root, including the home path) belong to another language?
	 *
	 * @param string $path  Path.
	 * @param string $query Query string.
	 * @return bool
	 */
	public static function is_foreign_path( $path, $query = '' ) {
		if ( '' !== self::foreign_code_in_path( $path ) ) {
			return true;
		}
		if ( '' === self::plugin() ) {
			return false;
		}
		// Serbian lives under its own prefix (/sr/): everything else is another language,
		// except with TranslatePress / Weglot, which turn links without a language prefix
		// into Serbian links on Serbian pages.
		$sr = self::serbian_prefix();
		if ( '' !== $sr ) {
			if ( 0 === stripos( trailingslashit( $path ), $sr ) ) {
				return false;
			}
			if ( ! self::rewrites_links() ) {
				return true;
			}
			foreach ( array_merge( self::foreign_prefixes(), self::$page_alternates['prefixes'] ) as $p ) {
				if ( 0 === stripos( trailingslashit( $path ), $p ) ) {
					return true;
				}
			}
			return false;
		}
		foreach ( array_merge( self::foreign_prefixes(), self::$page_alternates['prefixes'] ) as $p ) {
			if ( 0 === stripos( trailingslashit( $path ), $p ) ) {
				return true;
			}
		}
		if ( self::path_has_language_code( $path ) ) {
			return true;
		}
		// WPML / Polylang / qTranslate "language as parameter" mode (?lang=en).
		if ( $query && preg_match( '~(^|&)lang=([a-zA-Z_-]+)~', $query, $m ) && ! self::is_serbian_code( $m[2] ) ) {
			return true;
		}
		return false;
	}

	/**
	 * Is the page being edited in a visual translation editor (never transliterate there)?
	 *
	 * @return bool
	 */
	public static function in_translation_editor() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		return isset( $_GET['trp-edit-translation'] ) // TranslatePress.
			|| isset( $_GET['weglot-visual-editor'] ) // Weglot.
			|| isset( $_GET['wpml-string-translation'] ); // WPML.
		// phpcs:enable
	}

	/** Query arguments of visual editors, page builders and the Customizer preview. */
	const EDITOR_ARGS = array(
		'elementor-preview',
		'et_fb',
		'et_pb_preview',
		'fl_builder',
		'bricks',
		'ct_builder',
		'oxygen_iframe',
		'breakdance',
		'breakdance_iframe',
		'brizy-edit',
		'brizy-edit-iframe',
		'vc_editable',
		'vc_action',
		'tve',
		'uxb_iframe',
		'so_live_editor',
		'zionbuilder-preview',
		'cs-render',
		'cornerstone',
		'op3editor',
		'fb-edit',
		'customize_changeset_uuid',
		'customize_theme',
		'customize_messenger_channel',
		'wp_customize',
		'trp-edit-translation',
		'weglot-visual-editor',
		'wpml-string-translation',
		'elementor_library',
	);

	/**
	 * Is the request (or a URL) a visual editor / page builder / Customizer preview?
	 * Their content must never be transliterated: inline editing would save the converted text.
	 *
	 * @param string|null $url URL to check (null = current request).
	 * @return bool
	 */
	public static function in_editor( $url = null ) {
		if ( null === $url ) {
			static $cached = null;
			if ( null !== $cached ) {
				return $cached;
			}
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$args = array_keys( $_GET );
			$yes  = (bool) array_intersect( $args, self::EDITOR_ARGS );
			if ( ! $yes && did_action( 'setup_theme' ) && is_customize_preview() ) {
				$yes = true;
			}
			/**
			 * Filters whether the current request is a visual editor where nothing is transliterated.
			 *
			 * @param bool $yes Editor.
			 */
			$yes = (bool) apply_filters( 'nwp_pismo_in_editor', $yes );
			if ( did_action( 'setup_theme' ) ) {
				$cached = $yes;
			}
			return $yes;
		}
		$query = (string) wp_parse_url( (string) $url, PHP_URL_QUERY );
		if ( '' === $query ) {
			return false;
		}
		parse_str( $query, $q );
		return (bool) array_intersect( array_keys( $q ), self::EDITOR_ARGS );
	}
}
