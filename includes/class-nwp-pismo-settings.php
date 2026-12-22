<?php
/**
 * Settings storage.
 *
 * @package NWP_Pismo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Settings.
 */
class NWP_Pismo_Settings {

	const OPTION = 'nwp_pismo_settings';

	/** "My dictionary" (exceptions, words that stay Latin, protected names): an option of its own. */
	const DICTIONARY = 'nwp_pismo_dictionary';

	/** The lists of My dictionary, kept in their own option (not settings). */
	const DICTIONARY_KEYS = array( 'exceptions', 'ignore_words', 'protected_names' );

	/**
	 * Saved even when equal to the default: they describe the site itself, so a later change of a
	 * default never changes the script or the addresses of an existing site.
	 */
	const ALWAYS_SAVED = array( 'default_script', 'switching', 'slug_lat', 'slug_cir' );

	/**
	 * Positions of the floating switcher ('none' = off).
	 */
	const FLOATING = array( 'none', 'left', 'right', 'middle-left', 'middle-right' );

	/**
	 * Language of a site without a multilingual plugin: from the WordPress language, Serbian, another.
	 */
	const SITE_LANGUAGES = array( 'auto', 'serbian', 'other' );

	/**
	 * Cached settings.
	 *
	 * @var array|null
	 */
	protected static $cache = null;

	/**
	 * Cached lists of My dictionary.
	 *
	 * @var array|null
	 */
	protected static $lists = null;

	/**
	 * The lists of My dictionary: exceptions ("Latin = Cyrillic" per line), words that stay in Latin
	 * and protected names. Read here, not in NWP_Pismo_Dictionary, because every page that is
	 * transliterated needs them and the tools of the Dictionary are not loaded for visitors.
	 *
	 * @return array{exceptions:string,ignore_words:string,protected_names:string}
	 */
	public static function lists() {
		if ( null === self::$lists ) {
			$saved = get_option( self::DICTIONARY, null );
			if ( null === $saved && ! wp_installing() ) {
				// Made on activation. A site where it is missing (deleted by hand or by a cleanup tool)
				// gets it back once, empty and read with the other options, so no page asks the
				// database for it again.
				$saved = self::empty_dictionary();
				add_option( self::DICTIONARY, $saved, '', true );
			}
			self::$lists = array();
			foreach ( self::DICTIONARY_KEYS as $k ) {
				self::$lists[ $k ] = is_array( $saved ) && isset( $saved[ $k ] ) ? (string) $saved[ $k ] : '';
			}
		}
		return self::$lists;
	}

	/**
	 * The lists of My dictionary with nothing in them.
	 *
	 * @return array<string,string>
	 */
	public static function empty_dictionary() {
		return array_fill_keys( self::DICTIONARY_KEYS, '' );
	}

	/**
	 * Protected names from the settings, plus the site title when "Keep the site title" is on.
	 *
	 * @return string[]
	 */
	public static function protected_names() {
		$names = NWP_Pismo_Transliterator::parse_lines( self::lists()['protected_names'] );
		if ( self::get( 'protect_site_name' ) ) {
			$title = trim( wp_specialchars_decode( (string) get_option( 'blogname' ), ENT_QUOTES ) );
			if ( '' !== $title ) {
				$names[] = $title;
			}
		}
		return $names;
	}

	/**
	 * Default settings, which are the recommended ones.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'site_language'          => 'auto',    // Without a multilingual plugin: auto (the WordPress language decides) | serbian | other.
			'default_script'         => 'cir',     // Script shown by default: cir|lat.
			'mode'                   => 'prefix',  // prefix (recommended) | cookie.
			'slug_lat'               => 'lat',
			'slug_cir'               => 'cir',
			'label_cir'              => 'Ћирилица',
			'label_lat'              => 'Latinica',
			'switching'              => 'both',    // both (visitors choose the script) | single (whole site only in the default script, no switchers).
			'force_default'          => 1,         // Also transliterate pages shown in the default script ("Mixed – in Cyrillic and in Latin").
			'dj_mode'                => 0,         // "dj" → "đ" (texts without diacritics).
			'protect_site_name'      => 0,      // The site title is never transliterated.
			'app_names'              => 'lat',     // App names in Cyrillic text: lat (Viber, na Viberu) | cir (Вајбер, на Вајберу).
			'attrs'                  => 1,         // alt, title, placeholder, meta description ...
			'ajax'                   => 1,         // Frontend AJAX / WooCommerce fragments.
			'hreflang'               => 1,
			'html_lang'              => 1,
			'slugs'                  => 1,         // Latin permalinks for Cyrillic titles.
			'latin_bases'            => 1,         // Address bases (WooCommerce product/category/tag, category/tag base) always Latin.
			'media_versions'         => 1,         // Cyrillic / Latin versions of images and files in the Media Library (nothing changes until a pair is made).
			'filenames'              => 1,         // Latin file names for uploads.
			'floating'               => 'left',    // none|left|right (bottom corners)|middle-left|middle-right.
			'floating_style'         => 'links',   // links|pill|toggle.
			'floating_hide'          => 'none',    // none|mobile|desktop.
			'floating_offset'        => 20,       // Distance from the side of the screen (px).
			'floating_bottom'        => '',       // Distance from the bottom on computers (px; '' = as from the side).
			'floating_bottom_mobile' => '', // Distance from the bottom on phones (px; '' = as on computers).
			'floating_avoid'         => 1,        // Move above bars and windows fixed at the bottom of the screen (cookie notices, shortcut bars …).
			'floating_avoid_sel'     => '',    // Extra elements to stay above (CSS selectors, one per line or comma separated).
			'floating_checkout'      => 1,      // Floating switcher also on the cart and checkout pages (raised).
			'remember'               => 1,         // Visitors coming back from search engines / links see their chosen script.
			'search'                 => 1,         // Search finds content in both scripts.
			'wc_emails'              => 1,         // WooCommerce customer e-mails in the script the customer used.
			'admin_bar'              => 1,         // "View in Latin / Cyrillic" link in the admin bar.
			'login_switcher'         => 1,         // Script switcher on the login page (wp-login.php) when it is in Serbian.
			'delete_all'             => 0,         // On uninstall also delete post backups and old-slug redirect records.
			'foreign_langs'          => '',        // Language URL prefixes ignored completely (empty = common ISO codes).
			'sitemap'                => 1,         // nwp-pismo-sitemap.xml with the second script + hreflang.
			'feeds'                  => 1,         // /lat/feed/ in Latin.
			'schema'                 => 1,         // Structured data (JSON-LD) in the page's script.
			'font_subsets'           => 1,         // Google Fonts: also load Cyrillic and č ć š ž đ.
			'auto_script'            => 0,         // First visit: script from the browser language.
			'comments'               => 'safe',    // Comments and reviews: safe (Cyrillic → Latin only) | all | off.
			'dynamic'                => 1,         // Transliterate text added later by scripts.
			'form_emails'            => 1,         // E-mails to visitors in the script they used (forms, registration, password).
			'admin_script'           => 'default', // Admin UI script for sr_RS: default|lat.
			'exclude_paths'          => '',
			'skip_classes'           => '',
		);
	}

	/**
	 * Get all settings.
	 *
	 * @return array
	 */
	public static function all() {
		if ( null === self::$cache ) {
			$saved       = get_option( self::OPTION, array() );
			self::$cache = array_merge( self::defaults(), is_array( $saved ) ? $saved : array() );
			// A position written past the settings screen (WP-CLI, other code) that this version does
			// not know: the default, so the switcher is never half there (style without the button).
			if ( ! in_array( self::$cache['floating'], self::FLOATING, true ) ) {
				self::$cache['floating'] = self::defaults()['floating'];
			}
		}
		return self::$cache;
	}

	/**
	 * What is stored: only the values that differ from the defaults (plus the few that describe the
	 * site, ALWAYS_SAVED). A later version can then improve a default and every site gets it.
	 * Unknown keys are left out.
	 *
	 * @param array $all All settings.
	 * @return array
	 */
	public static function changed_only( array $all ) {
		$d   = self::defaults();
		$out = array();
		foreach ( $all as $k => $v ) {
			if ( ! array_key_exists( $k, $d ) ) {
				continue;
			}
			if ( in_array( $k, self::ALWAYS_SAVED, true ) || wp_json_encode( $v ) !== wp_json_encode( $d[ $k ] ) ) {
				$out[ $k ] = $v;
			}
		}
		return $out;
	}

	/**
	 * Change some settings from code: merged with the current ones, cleaned and stored.
	 *
	 * @param array $changes Key => value.
	 * @return array All settings after the change.
	 */
	public static function update( array $changes ) {
		self::write( self::sanitize( array_merge( self::all(), $changes ) ) );
		return self::all();
	}

	/**
	 * Store cleaned settings (only the changed values).
	 *
	 * @param array $clean Cleaned settings (all keys).
	 */
	public static function write( array $clean ) {
		update_option( self::OPTION, self::changed_only( $clean ) ); // The values pass from_code() unchanged.
		self::flush();
	}

	/**
	 * Store the lists of My dictionary (exceptions, words that stay Latin, protected names); a list
	 * that is not given stays as it is.
	 *
	 * @param array $lists Values (other keys are ignored).
	 */
	public static function write_dictionary( array $lists ) {
		$out = self::lists();
		foreach ( self::DICTIONARY_KEYS as $k ) {
			if ( isset( $lists[ $k ] ) ) {
				$out[ $k ] = sanitize_textarea_field( (string) $lists[ $k ] );
			}
		}
		update_option( self::DICTIONARY, $out, true ); // Read on every request that transliterates.
		self::flush();
	}

	/**
	 * Settings from the Settings form: cleaned (an empty checkbox is off) and reduced to the changed
	 * values. WordPress calls the filter a second time when the option does not exist yet; that call
	 * holds the result without the "form" mark and goes through from_code(), which keeps it as it is.
	 *
	 * @param mixed $in Submitted value.
	 * @return array
	 */
	public static function from_form( $in ) {
		return self::changed_only( self::sanitize( $in ) );
	}

	/**
	 * CSS selectors typed by the user: one per line or comma separated; only characters a selector
	 * needs (no braces, no "<"), at most 20.
	 *
	 * @param string $v Text.
	 * @return string One per line.
	 */
	public static function clean_selectors( $v ) {
		$out = array();
		foreach ( preg_split( '/[\r\n]+/', $v ) as $sel ) { // One per line (a comma may belong to :is(.a,.b)).
			$sel = trim( preg_replace( '/[^a-zA-Z0-9_\-\.#\[\]="\'\s:>~+*()^$|]/', '', $sel ) );
			if ( '' !== $sel && strlen( $sel ) <= 120 ) {
				$out[] = $sel;
			}
		}
		return implode( "\n", array_slice( array_unique( $out ), 0, 20 ) );
	}

	/**
	 * Get one setting.
	 *
	 * @param string $key Key.
	 * @return mixed
	 */
	public static function get( $key ) {
		$all = self::all();
		if ( 'single' === $all['switching'] && array_key_exists( $key, self::SINGLE_OFF ) ) {
			return self::SINGLE_OFF[ $key ];
		}
		return isset( $all[ $key ] ) ? $all[ $key ] : null;
	}

	/**
	 * Settings that have no meaning when the whole site is in one script ("Only one script"): every
	 * switcher, remembering the visitor's choice and the second script's addresses for search engines.
	 * The saved values stay untouched (the settings screen shows them) and work again in "Both scripts".
	 */
	const SINGLE_OFF = array(
		'floating'       => 'none',
		'admin_bar'      => 0,
		'login_switcher' => 0,
		'remember'       => 0,
		'auto_script'    => 0,
		'hreflang'       => 0,
		'sitemap'        => 0,
		'feeds'          => 0,
		'mode'           => 'prefix',
	);

	/**
	 * The script of the whole site when visitors cannot switch ("Only one script"), else null.
	 *
	 * @return string|null 'cir', 'lat' or null.
	 */
	public static function single_script() {
		$all = self::all();
		return 'single' === $all['switching'] ? ( 'lat' === $all['default_script'] ? 'lat' : 'cir' ) : null;
	}

	/**
	 * Saved value, without the "Only one script" overrides (for the settings screen).
	 *
	 * @param string $key Key.
	 * @return mixed
	 */
	public static function raw( $key ) {
		$all = self::all();
		return isset( $all[ $key ] ) ? $all[ $key ] : null;
	}

	/**
	 * Flush cache.
	 */
	public static function flush() {
		self::$cache = null;
		self::$lists = null;
		NWP_Pismo_Multilingual::reset();
	}

	/**
	 * Settings written by other code while the dashboard runs (an import, a restore): values that are
	 * missing are the defaults (never "off", as in the form), the result is reduced to the changes.
	 * Writes outside the dashboard (WP-CLI) are not checked here; all() keeps them safe to read.
	 *
	 * @param mixed $in Value written.
	 * @return array
	 */
	public static function from_code( $in ) {
		$in = is_array( $in ) ? $in : array();
		return self::changed_only( self::sanitize( array_merge( self::defaults(), $in ) ) );
	}

	/**
	 * Sanitize settings from the form.
	 *
	 * @param array $in Raw input.
	 * @return array
	 */
	public static function sanitize( $in ) {
		$d   = self::defaults();
		$in  = is_array( $in ) ? $in : array();
		$out = array();

		$out['site_language']  = ( isset( $in['site_language'] ) && in_array( $in['site_language'], self::SITE_LANGUAGES, true ) ) ? $in['site_language'] : $d['site_language'];
		$out['default_script'] = ( isset( $in['default_script'] ) && 'lat' === $in['default_script'] ) ? 'lat' : 'cir';
		$out['mode']           = ( isset( $in['mode'] ) && 'cookie' === $in['mode'] ) ? 'cookie' : 'prefix';
		$out['switching']      = ( isset( $in['switching'] ) && 'single' === $in['switching'] ) ? 'single' : 'both';

		// A prefix must not shadow a real path of the site.
		$reserved = array( 'wp-admin', 'wp-content', 'wp-includes', 'wp-json', 'wp-login', 'feed', 'rss', 'rss2', 'atom', 'comments', 'page', 'search', 'author', 'category', 'tag', 'attachment', 'embed', 'sitemap', 'shop', 'product', 'cart', 'checkout', 'my-account', 'xmlrpc', 'robots', 'favicon', 'index' );
		foreach ( array( 'slug_lat', 'slug_cir' ) as $k ) {
			$v         = isset( $in[ $k ] ) ? sanitize_title( $in[ $k ] ) : '';
			$out[ $k ] = ( '' !== $v && ! in_array( $v, $reserved, true ) ) ? $v : $d[ $k ];
		}
		if ( $out['slug_lat'] === $out['slug_cir'] ) {
			$out['slug_lat'] = 'lat';
			$out['slug_cir'] = 'cir';
		}
		foreach ( array( 'label_cir', 'label_lat' ) as $k ) {
			$v         = isset( $in[ $k ] ) ? sanitize_text_field( $in[ $k ] ) : '';
			$out[ $k ] = ( '' !== $v ) ? $v : $d[ $k ];
		}
		foreach ( array( 'force_default', 'dj_mode', 'protect_site_name', 'attrs', 'ajax', 'hreflang', 'html_lang', 'slugs', 'latin_bases', 'floating_checkout', 'media_versions', 'filenames', 'remember', 'search', 'wc_emails', 'admin_bar', 'login_switcher', 'delete_all', 'sitemap', 'feeds', 'dynamic', 'form_emails', 'schema', 'auto_script', 'font_subsets', 'floating_avoid' ) as $k ) {
			$out[ $k ] = empty( $in[ $k ] ) ? 0 : 1;
		}
		$out['app_names']       = ( isset( $in['app_names'] ) && 'cir' === $in['app_names'] ) ? 'cir' : 'lat';
		$out['comments']        = ( isset( $in['comments'] ) && in_array( $in['comments'], array( 'all', 'off' ), true ) ) ? $in['comments'] : 'safe';
		$out['floating']        = ( isset( $in['floating'] ) && in_array( $in['floating'], self::FLOATING, true ) ) ? $in['floating'] : $d['floating'];
		$out['floating_style']  = ( isset( $in['floating_style'] ) && in_array( $in['floating_style'], array( 'links', 'pill', 'toggle' ), true ) ) ? $in['floating_style'] : 'links';
		$out['floating_hide']   = ( isset( $in['floating_hide'] ) && in_array( $in['floating_hide'], array( 'mobile', 'desktop' ), true ) ) ? $in['floating_hide'] : 'none';
		$out['floating_offset'] = isset( $in['floating_offset'] ) ? max( 0, min( 200, absint( $in['floating_offset'] ) ) ) : $d['floating_offset'];
		foreach ( array( 'floating_bottom', 'floating_bottom_mobile' ) as $k ) {
			$v         = isset( $in[ $k ] ) ? trim( (string) $in[ $k ] ) : '';
			$out[ $k ] = '' === $v || ! is_numeric( $v ) ? '' : (string) max( 0, min( 400, absint( $v ) ) );
		}
		$out['floating_avoid_sel'] = isset( $in['floating_avoid_sel'] ) ? self::clean_selectors( (string) $in['floating_avoid_sel'] ) : '';
		$out['admin_script']       = ( isset( $in['admin_script'] ) && 'lat' === $in['admin_script'] ) ? 'lat' : 'default';
		$out['foreign_langs']      = isset( $in['foreign_langs'] ) ? preg_replace( '/[^a-zA-Z_,\s-]/', '', (string) $in['foreign_langs'] ) : '';
		foreach ( array( 'exclude_paths', 'skip_classes' ) as $k ) {
			$out[ $k ] = isset( $in[ $k ] ) ? sanitize_textarea_field( $in[ $k ] ) : '';
		}
		self::flush();
		return $out;
	}
}
