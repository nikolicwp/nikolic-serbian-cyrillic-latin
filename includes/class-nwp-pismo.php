<?php
/**
 * Core: current script detection, shared services, permalinks, uploads and
 * Latin admin for the Serbian (Cyrillic) locale.
 *
 * @package NWP_Pismo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Main plugin class.
 */
final class NWP_Pismo {

	/** Cookie with the script the visitor chose. */
	const COOKIE = 'nwp_pismo';

	/**
	 * Address parameter that chooses the script (?nwp_pismo=lat). It has the name of the cookie on
	 * purpose (one name for the choice of the script); each is read from its own place, $_GET and
	 * $_COOKIE, never from $_REQUEST.
	 */
	const QUERY_ARG = 'nwp_pismo';

	/** Option that is there while a new installation waits for its first save of the settings. */
	const PENDING = 'nwp_pismo_pending';

	/** REST namespace. */
	const REST_NS = 'nwp-pismo/v1';

	/**
	 * Register a REST route of the plugin.
	 *
	 * @param string $route Route.
	 * @param array  $args  Arguments of register_rest_route().
	 */
	public static function rest_route( $route, $args ) {
		register_rest_route( self::REST_NS, $route, $args );
	}

	/**
	 * Instance.
	 *
	 * @var NWP_Pismo|null
	 */
	protected static $instance = null;

	/**
	 * Script of the current request: 'cir' or 'lat'.
	 *
	 * @var string
	 */
	public $script = 'cir';

	/**
	 * Did the request URL carry the script prefix (/lat/...)?
	 *
	 * @var bool
	 */
	public $prefixed = false;

	/**
	 * The request is a page in another language (/en/ …): the plugin does nothing at all.
	 *
	 * @var bool
	 */
	public $ignored = false;

	/**
	 * Texts of the current page replaced by hand-written ones (NWP_Pismo_Post): original => custom.
	 *
	 * @var array
	 */
	public $overrides = array();

	/**
	 * Original REQUEST_URI before the prefix was removed.
	 *
	 * @var string
	 */
	public $original_uri = '';

	/**
	 * Redirect the visitor to this URL on template_redirect (unneeded prefix).
	 *
	 * @var string
	 */
	public $redirect_to = '';

	/**
	 * Transliterator.
	 *
	 * @var NWP_Pismo_Transliterator|null
	 */
	protected $tr = null;

	/**
	 * Frontend.
	 *
	 * @var NWP_Pismo_Frontend
	 */
	public $frontend;

	/**
	 * True while WooCommerce sends one of its e-mails (they follow the order's script).
	 *
	 * @var bool
	 */
	public $sending_wc_email = false;

	/**
	 * Get instance.
	 *
	 * @return NWP_Pismo
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
			self::$instance->boot();
		}
		return self::$instance;
	}

	/**
	 * The address of the current request (path and query), cleaned like any URL.
	 *
	 * @return string '' when there is none.
	 */
	public static function request_uri() {
		return isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
	}

	/**
	 * The page the visitor came from, cleaned like any URL.
	 *
	 * @return string
	 */
	public static function referer() {
		return isset( $_SERVER['HTTP_REFERER'] ) ? esc_url_raw( wp_unslash( $_SERVER['HTTP_REFERER'] ) ) : '';
	}

	/**
	 * Request method in capitals (GET when unknown).
	 *
	 * @return string
	 */
	public static function request_method() {
		$m = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_key( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : '';
		return '' === $m ? 'GET' : $m;
	}

	/**
	 * A text header or server value (user agent, language list), cleaned as plain text.
	 *
	 * @param string $key Key of $_SERVER.
	 * @return string
	 */
	public static function server_text( $key ) {
		return isset( $_SERVER[ $key ] ) ? sanitize_text_field( wp_unslash( $_SERVER[ $key ] ) ) : '';
	}

	/**
	 * While the plugin is not running on the site, /lat/… and /cir/… addresses redirect (301)
	 * to the same address without the prefix, so links and search results keep working.
	 */
	public static function redirect_prefix_when_off() {
		if ( is_admin() || '' === self::request_uri() ) {
			return;
		}
		$uri  = self::request_uri();
		$home = self::home_path();
		foreach ( array( NWP_Pismo_Settings::get( 'slug_lat' ), NWP_Pismo_Settings::get( 'slug_cir' ) ) as $slug ) {
			$slug = trim( strtolower( (string) $slug ), '/' );
			if ( '' === $slug ) {
				continue;
			}
			if ( preg_match( '~^' . preg_quote( $home, '~' ) . '/' . preg_quote( $slug, '~' ) . '(?=[/?#]|$)~i', $uri, $m ) ) {
				$rest = substr( $uri, strlen( $m[0] ) );
				$rest = ( '' === $rest || '/' !== $rest[0] ) ? '/' . ltrim( $rest, '/' ) : $rest;
				wp_safe_redirect( home_url( $rest ), 301, 'Nikolic Serbian Cyrillic and Latin' );
				exit;
			}
		}
	}

	/**
	 * "Only one script": a link with ?nwp_pismo=lat|cir (old switcher links, bookmarks) opens the
	 * normal address, without the parameter and without remembering anything.
	 */
	public static function redirect_query_when_single() {
		if ( ! isset( $_GET[ self::QUERY_ARG ] ) || 'GET' !== self::request_method() || '' === self::request_uri() ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		$uri = remove_query_arg( self::QUERY_ARG, self::request_uri() );
		wp_safe_redirect( home_url( '/' . ltrim( substr( $uri, strlen( self::home_path() ) ), '/' ) ), 301, 'Nikolic Serbian Cyrillic and Latin' );
		exit;
	}

	/**
	 * Content tools (conversion of stored posts, bulk tools, the plugin's REST routes).
	 *
	 * @var NWP_Pismo_Content|null
	 */
	protected $content = null;

	/**
	 * REST answers in the visitor's script (read only for REST requests).
	 *
	 * @var NWP_Pismo_Rest_Output|null
	 */
	protected $rest_output = null;

	/**
	 * The content tools, read when they are first needed.
	 *
	 * @return NWP_Pismo_Content
	 */
	public function content() {
		if ( null === $this->content ) {
			$this->content = new NWP_Pismo_Content( $this );
		}
		return $this->content;
	}

	/**
	 * The hooks of the content tools. A visitor's page does not need the class: it is read on a
	 * REST request, when something is saved, in the dashboard and on a "page not found".
	 */
	protected function content_hooks() {
		$call = function ( $method ) {
			return function () use ( $method ) {
				return call_user_func_array( array( $this->content(), $method ), func_get_args() );
			};
		};
		add_action( 'rest_api_init', $call( 'rest_routes' ) );
		add_action( 'admin_init', $call( 'list_table_hooks' ) );
		add_action( 'admin_post_nwp_pismo_convert_post', $call( 'handle_row_action' ) );
		add_action( 'admin_notices', $call( 'list_notice' ) );
		// REST answers in the visitor's script: read only for REST requests.
		add_filter(
			'rest_pre_echo_response',
			function ( $result, $server, $request ) {
				if ( null === $this->rest_output ) {
					$this->rest_output = new NWP_Pismo_Rest_Output( $this );
				}
				return $this->rest_output->rest_response_script( $result, $server, $request );
			},
			20,
			3
		);
		// Page addresses: existing Cyrillic addresses are never changed silently; addresses changed by
		// hand keep redirecting (NWP_Pismo_Slugs is read only when a post or term is saved, or on a 404).
		add_action(
			'template_redirect',
			function () {
				if ( is_404() ) {
					NWP_Pismo_Slugs::old_slug_redirect();
				}
			},
			5
		);
		add_filter( 'wp_insert_post_data', array( 'NWP_Pismo_Slugs', 'keep_cyrillic_slug' ), 99, 2 );
		add_action( 'post_updated', array( 'NWP_Pismo_Slugs', 'remember_old_slug' ), 10, 3 );
		add_filter( 'wp_update_term_data', array( 'NWP_Pismo_Slugs', 'keep_cyrillic_term_slug' ), 99, 4 );
	}

	/**
	 * Address of a style or script of the plugin: the short file (.min), or the source file next
	 * to it while SCRIPT_DEBUG is on.
	 *
	 * @param string $file Path under assets/, e.g. "js/front.js".
	 * @return string
	 */
	public static function asset( $file ) {
		if ( ! ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) ) {
			$file = preg_replace( '/\.(js|css)$/', '.min.$1', $file );
		}
		return NWP_PISMO_URL . 'assets/' . $file;
	}

	/**
	 * Something failed and the plugin went on without it (the page is shown as it was): with
	 * WP_DEBUG on, the reason goes to the PHP error log so the owner can find it.
	 *
	 * @param \Throwable $e What was thrown.
	 */
	public static function failed( $e ) {
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			error_log( sprintf( 'Cyrillic and Latin: %s in %s:%d', $e->getMessage(), $e->getFile(), $e->getLine() ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- only with WP_DEBUG on.
		}
	}

	/**
	 * Is a flag of the plugin set? Flags are kept with the other options, so a flag that is not
	 * set costs no query.
	 *
	 * @param string $name Option name.
	 * @return bool
	 */
	public static function flag( $name ) {
		$all = wp_load_alloptions();
		return ! empty( $all[ $name ] );
	}

	/**
	 * A new installation whose settings have not been saved yet: until then the plugin changes
	 * nothing on the site.
	 *
	 * @return bool
	 */
	public static function setup_pending() {
		// Also when there are no settings at all: files put in place without the activation of
		// WordPress (an upload over another copy) never start the plugin on their own.
		return self::flag( self::PENDING ) || false === get_option( NWP_Pismo_Settings::OPTION, false );
	}

	/**
	 * The REST routes of the dashboard tools while the plugin waits for its first save.
	 */
	public function tool_routes() {
		$this->content()->rest_routes();
		NWP_Pismo_Fonts::rest();
		NWP_Pismo_Dictionary::rest_routes();
	}

	/**
	 * Boot.
	 */
	protected function boot() {
		$this->script = NWP_Pismo_Settings::get( 'default_script' );

		// Until the settings of a new installation are saved once, the plugin changes nothing on the
		// site: only its admin screens run.
		if ( self::setup_pending() ) {
			if ( is_admin() ) {
				new NWP_Pismo_Admin( $this );
			}
			// The tools of the dashboard work already (import of settings, test field, fonts, the
			// scan of words); they change nothing on the site.
			add_action( 'rest_api_init', array( $this, 'tool_routes' ) );
			// Addresses of the second script (/lat/…) that search engines may know lead to the
			// normal address instead of a 404.
			add_action( 'template_redirect', array( __CLASS__, 'redirect_prefix_when_off' ), 0 );
			return;
		}

		$this->detect_script();
		// Address bases (WooCommerce "производ", category base …) always Latin, in both scripts.
		NWP_Pismo_Bases::init();
		// Serbian translations (WordPress, WooCommerce, themes, plugins) in Latin where Latin is shown.
		add_filter( 'gettext', array( $this, 'gettext_filter' ), 20 );
		add_filter( 'ngettext', array( $this, 'gettext_filter' ), 20 );
		add_filter( 'gettext_with_context', array( $this, 'gettext_context_filter' ), 20, 3 );
		add_filter( 'ngettext_with_context', array( $this, 'ngettext_context_filter' ), 20, 5 );
		add_filter( 'load_script_translations', array( $this, 'script_translations_filter' ), 20 );

		if ( NWP_Pismo_Settings::get( 'slugs' ) ) {
			// Only where an address is made: posts and pages of every type (also the address shown in the
			// editor), categories, tags and other terms. Other uses of sanitize_title() stay as they are.
			add_filter( 'pre_wp_unique_post_slug', array( $this, 'latin_post_slug' ), 9, 6 );
			add_filter( 'wp_insert_term_data', array( $this, 'latin_term_slug' ), 9, 3 );
			add_filter( 'wp_update_term_data', array( $this, 'latin_term_slug_update' ), 9, 4 );
			add_filter( 'wp_insert_post_data', array( $this, 'latin_draft_slug' ), 9 );
			add_filter( 'sanitize_taxonomy_name', array( $this, 'latin_attribute_name' ), 9 ); // WooCommerce product attributes.
		}
		if ( NWP_Pismo_Settings::get( 'filenames' ) ) {
			add_filter( 'sanitize_file_name', array( $this, 'sanitize_file_name' ), 9 );
		}

		$this->frontend = new NWP_Pismo_Frontend( $this );
		$this->content_hooks();
		new NWP_Pismo_Woo( $this );
		new NWP_Pismo_Media( $this );
		new NWP_Pismo_SEO( $this );
		new NWP_Pismo_Mail( $this );
		new NWP_Pismo_Converter( $this );
		new NWP_Pismo_Post( $this );
		new NWP_Pismo_Compat( $this );
		new NWP_Pismo_Login( $this );
		// The REST routes of the dashboard tools: their classes are read only on a REST request.
		if ( NWP_Pismo_Settings::get( 'font_subsets' ) && ! is_admin() ) {
			add_filter( 'style_loader_src', array( 'NWP_Pismo_Fonts', 'fix_url' ), 20 );
		}
		add_action( 'rest_api_init', array( 'NWP_Pismo_Fonts', 'rest' ) );
		add_action( 'rest_api_init', array( 'NWP_Pismo_Dictionary', 'rest_routes' ) );
		if ( is_admin() ) {
			new NWP_Pismo_Admin( $this );
			new NWP_Pismo_Nav_Menus(); // Appearance → Menus: switcher items (only once the plugin works on the site).
		}
	}

	/* ------------------------------------------------------------------
	 * Script detection
	 * ------------------------------------------------------------------ */

	/**
	 * The other script.
	 *
	 * @param string $script Script.
	 * @return string
	 */
	public static function other( $script ) {
		return 'lat' === $script ? 'cir' : 'lat';
	}

	/**
	 * Is valid script code?
	 *
	 * @param mixed $s Value.
	 * @return bool
	 */
	public static function valid( $s ) {
		return 'lat' === $s || 'cir' === $s;
	}

	/**
	 * Path of the home URL without trailing slash ('' or '/blog').
	 *
	 * @return string
	 */
	public static function home_path() {
		$path = wp_parse_url( get_option( 'home' ), PHP_URL_PATH );
		return $path ? rtrim( $path, '/' ) : '';
	}

	/**
	 * Remember the visitor's script in the cookie (a year), with the path and domain of the site's
	 * own cookies.
	 *
	 * @param string $script Script.
	 */
	public static function set_cookie( $script ) {
		if ( headers_sent() ) {
			return;
		}
		setcookie(
			self::COOKIE,
			$script,
			array(
				'expires'  => time() + YEAR_IN_SECONDS,
				'path'     => self::cookie_path(),
				'domain'   => COOKIE_DOMAIN,
				'secure'   => is_ssl(),
				'httponly' => false,
				'samesite' => 'Lax',
			)
		);
		$_COOKIE[ self::COOKIE ] = $script;
	}

	/**
	 * The same cookie written by the script in the page: everything after "name=value".
	 *
	 * @return string
	 */
	public static function cookie_attributes() {
		return ';path=' . self::cookie_path() . ( COOKIE_DOMAIN ? ';domain=' . COOKIE_DOMAIN : '' ) . ';max-age=' . YEAR_IN_SECONDS . ';SameSite=Lax' . ( is_ssl() ? ';Secure' : '' );
	}

	/**
	 * Path of the cookie.
	 *
	 * @return string
	 */
	protected static function cookie_path() {
		return COOKIEPATH ? COOKIEPATH : '/';
	}

	/**
	 * Script chosen by cookie (or null).
	 *
	 * @return string|null
	 */
	public static function cookie_script() {
		if ( NWP_Pismo_Settings::single_script() ) {
			return null; // One script for everybody: an old choice of the other script means nothing.
		}
		if ( isset( $_COOKIE[ self::COOKIE ] ) ) {
			$c = sanitize_key( wp_unslash( $_COOKIE[ self::COOKIE ] ) );
			if ( self::valid( $c ) ) {
				return $c;
			}
		}
		return null;
	}

	/**
	 * Script of the page a background request (AJAX, wc-ajax, Store API) comes from, read from the
	 * Referer address – with addresses by prefix (/lat/…) that is the script the visitor is looking
	 * at, even when the cookie still holds the other one (two tabs, a stale cookie). Null when the
	 * page is not known (no Referer, another site, the dashboard, another language, cookie mode).
	 *
	 * @return string|null
	 */
	public static function referer_script() {
		if ( NWP_Pismo_Settings::single_script() || 'cookie' === NWP_Pismo_Settings::get( 'mode' ) || '' === self::referer() ) {
			return null;
		}
		$ref  = self::referer();
		$host = wp_parse_url( $ref, PHP_URL_HOST );
		$home = wp_parse_url( (string) get_option( 'home' ), PHP_URL_HOST );
		if ( ! $host || ! $home || 0 !== strcasecmp( preg_replace( '~^www\.~i', '', $host ), preg_replace( '~^www\.~i', '', $home ) ) ) {
			return null;
		}
		$path = (string) wp_parse_url( $ref, PHP_URL_PATH );
		$base = self::home_path();
		if ( '' !== $base ) {
			if ( 0 !== stripos( $path, $base . '/' ) && 0 !== strcasecmp( $path, $base ) ) {
				return null;
			}
			$path = substr( $path, strlen( $base ) );
		}
		$path = '/' . ltrim( $path, '/' );
		if ( preg_match( '~^/(wp-admin|wp-login\.php)~i', $path ) ) {
			return null;
		}
		// Optional Serbian language prefix first (/sr/lat/…).
		if ( preg_match( '~^/([a-z]{2,3}(?:[-_][a-z]{2,4})?)(?=/)~i', $path, $m ) && NWP_Pismo_Multilingual::is_serbian_code( $m[1] ) ) {
			$path = substr( $path, strlen( $m[0] ) );
		}
		foreach ( array( 'lat', 'cir' ) as $script ) {
			$slug = (string) NWP_Pismo_Settings::get( 'slug_' . $script );
			if ( '' !== $slug && preg_match( '~^/' . preg_quote( $slug, '~' ) . '(?=[/?#]|$)~i', $path ) ) {
				return $script;
			}
		}
		if ( '' !== NWP_Pismo_Multilingual::foreign_code_in_path( $path ) ) {
			return null; // A page in another language: its script is not ours to say.
		}
		return (string) NWP_Pismo_Settings::get( 'default_script' );
	}

	/**
	 * Script for a background request: the page it comes from, else the visitor's cookie.
	 *
	 * @return string|null
	 */
	public static function background_script() {
		$r = self::referer_script();
		return null !== $r ? $r : self::cookie_script();
	}

	/**
	 * Is this a request that renders the public site?
	 *
	 * @return bool
	 */
	public static function is_frontend_request() {
		if ( is_admin() || ( defined( 'DOING_CRON' ) && DOING_CRON ) || ( defined( 'WP_CLI' ) && WP_CLI ) || ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) ) {
			return false;
		}
		// The login page, when the request really runs that file. WordPress reads the page name from
		// the address on some servers, so /lat/wp-login.php (which does not exist) looks like it too:
		// that one is an address of the site and is redirected like /lat/wp-admin/.
		if ( isset( $GLOBALS['pagenow'] ) && in_array( $GLOBALS['pagenow'], array( 'wp-login.php', 'wp-register.php' ), true ) ) {
			$file = basename( self::server_text( 'SCRIPT_FILENAME' ) );
			if ( '' === $file || $file === $GLOBALS['pagenow'] ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Detect script of the current request (runs very early, before WP parses the URL).
	 */
	protected function detect_script() {
		$default = NWP_Pismo_Settings::get( 'default_script' );

		// "Only one script": every request is in the site's script; addresses of the other script
		// (/lat/…) and ?nwp_pismo= links that search engines or visitors still have lead to the normal address.
		if ( NWP_Pismo_Settings::single_script() ) {
			$this->script = $default;
			if ( self::is_frontend_request() && ! wp_doing_ajax() && ! self::is_rest_request() ) {
				add_action( 'template_redirect', array( __CLASS__, 'redirect_prefix_when_off' ), -2000 );
				add_action( 'template_redirect', array( __CLASS__, 'redirect_query_when_single' ), -2000 );
			}
			return;
		}

		// AJAX, WooCommerce wc-ajax and REST requests (Store API, cart blocks) follow the page they come
		// from (Referer), else the visitor's cookie.
		if ( wp_doing_ajax() || isset( $_GET['wc-ajax'] ) || self::is_rest_request() ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$c            = self::background_script();
			$this->script = $c ? $c : $default;
			return;
		}
		if ( ! self::is_frontend_request() ) {
			$c            = self::cookie_script();
			$this->script = $c ? $c : $default;
			return;
		}

		if ( 'cookie' === NWP_Pismo_Settings::get( 'mode' ) ) {
			$c            = self::cookie_script();
			$this->script = $c ? $c : $default;
			// Addresses from the prefix mode (/lat/…) that search engines still know → the clean address.
			add_action( 'template_redirect', array( __CLASS__, 'redirect_prefix_when_off' ), 0 );
			return;
		}

		// Prefix mode.
		if ( '' === self::request_uri() ) {
			return;
		}
		$uri  = self::request_uri();
		$path = (string) wp_parse_url( $uri, PHP_URL_PATH );

		// Another language (/en/…): step aside completely.
		if ( '' !== NWP_Pismo_Multilingual::foreign_code_in_path( $path ) ) {
			$this->ignored = true;
			$this->script  = $default;
			return;
		}
		$this->original_uri = $uri;
		$home               = self::home_path();
		$other              = self::other( $default );

		// Serbian under its own language prefix: /sr/lat/page/ → Latin, WordPress (and the
		// language plugin) see /sr/page/. /sr/cir/page/ when Cyrillic is the default → /sr/page/.
		$slugs = array(
			strtolower( (string) NWP_Pismo_Settings::get( 'slug_lat' ) ) => 'lat',
			strtolower( (string) NWP_Pismo_Settings::get( 'slug_cir' ) ) => 'cir',
		);
		if ( preg_match( '~^' . preg_quote( $home, '~' ) . '/([a-z]{2,3}(?:[-_][a-z]{2,4})?)/(' . implode( '|', array_map( 'preg_quote', array_keys( $slugs ) ) ) . ')(?=[/?#]|$)~i', $uri, $m ) && NWP_Pismo_Multilingual::is_serbian_code( $m[1] ) ) {
			$rest   = substr( $uri, strlen( $m[0] ) );
			$clean  = $home . '/' . $m[1] . ( ( '' === $rest || '/' !== $rest[0] ) ? '/' . $rest : $rest );
			$script = $slugs[ strtolower( $m[2] ) ];
			if ( $script === $default ) {
				$this->redirect_to = $clean;
				$this->script      = $default;
				return;
			}
			$this->script           = $script;
			$this->prefixed         = true;
			$_SERVER['REQUEST_URI'] = $clean;
			foreach ( array( 'PATH_INFO', 'ORIG_PATH_INFO' ) as $key ) {
				if ( ! empty( $_SERVER[ $key ] ) ) {
					$_SERVER[ $key ] = preg_replace( '~^(' . preg_quote( $home, '~' ) . ')?/' . preg_quote( $m[1], '~' ) . '/' . preg_quote( $m[2], '~' ) . '(?=/|$)~i', '$1/' . $m[1], esc_url_raw( wp_unslash( $_SERVER[ $key ] ) ) );
				}
			}
			return;
		}

		foreach ( array( $other, $default ) as $script ) {
			$slug   = NWP_Pismo_Settings::get( 'slug_' . $script );
			$prefix = $home . '/' . $slug;
			$len    = strlen( $prefix );
			if ( 0 === strncasecmp( $uri, $prefix, $len ) ) {
				$next = substr( $uri, $len, 1 );
				if ( false === $next || '' === $next || '/' === $next || '?' === $next || '#' === $next ) {
					$rest = substr( $uri, $len );
					if ( '' === $rest || '?' === $rest[0] || '#' === $rest[0] ) {
						$rest = '/' . $rest;
					}
					$clean = $home . $rest;
					// /lat/lat/… → /lat/…; /LAT/… → /lat/…; /lat/wp-admin/… → /wp-admin/….
					$again = '/' . preg_quote( $slug, '~' ) . '(?=[/?#]|$)';
					if ( preg_match( '~^' . $again . '~i', $rest ) ) {
						$this->redirect_to = $home . '/' . $slug . substr( $rest, strlen( $slug ) + 1 );
						$this->script      = $default;
						return;
					}
					if ( preg_match( '~^/(?:wp-admin|wp-login\.php|wp-json|xmlrpc\.php|wp-content|wp-includes)(?=[/?#]|$)~i', $rest ) ) {
						$this->redirect_to = $clean;
						$this->script      = $default;
						return;
					}
					if ( substr( $uri, $len - strlen( $slug ), strlen( $slug ) ) !== $slug && $script !== $default ) {
						$this->redirect_to = $home . '/' . $slug . ( '/' === $rest ? '/' : $rest );
						$this->script      = $default;
						return;
					}
					// /lat (or /lat?x=1) without the slash: one address for the home page of the script, as /lat/.
					if ( $script !== $default && ( false === $next || '' === $next || '?' === $next ) && '/' === substr( (string) get_option( 'permalink_structure' ), -1 ) ) {
						$this->redirect_to = $prefix . '/' . substr( $uri, $len );
						$this->script      = $default;
						return;
					}
					if ( $script === $default ) {
						// "/cir/..." when Cyrillic is the default: redirect to the clean URL.
						$this->redirect_to = $clean;
						$this->script      = $default;
					} else {
						$lang = NWP_Pismo_Multilingual::serbian_code_in_path( substr( (string) wp_parse_url( $clean, PHP_URL_PATH ), strlen( $home ) ) );
						if ( '' !== $lang ) {
							// Old address /lat/sr/page/ → /sr/lat/page/ (the script goes after the language).
							$this->redirect_to = $home . '/' . $lang . '/' . $slug . substr( $clean, strlen( $home ) + 1 + strlen( $lang ) );
							$this->script      = $default;
							return;
						}
						if ( '' !== NWP_Pismo_Multilingual::foreign_code_in_path( (string) wp_parse_url( $clean, PHP_URL_PATH ) ) ) {
							// /cir/en/… → /en/… (the script prefix never applies to other languages).
							$this->redirect_to = $clean;
							$this->ignored     = true;
							$this->script      = $default;
							return;
						}
						if ( preg_match( '~/(robots\.txt|[^/?#]*sitemap[^/?#]*\.(?:xml|xsl)(?:\.gz)?)$~i', (string) wp_parse_url( $clean, PHP_URL_PATH ) ) ) {
							// Sitemaps and robots.txt exist only once: /lat/sitemap_index.xml → /sitemap_index.xml (no duplicates for search engines).
							$this->redirect_to = $clean;
							$this->script      = $default;
							return;
						}
						$this->script           = $script;
						$this->prefixed         = true;
						$_SERVER['REQUEST_URI'] = $clean;
						// Some servers (nginx configs, PHP built-in server) also pass PATH_INFO, which WordPress prefers.
						foreach ( array( 'PATH_INFO', 'ORIG_PATH_INFO' ) as $key ) {
							if ( ! empty( $_SERVER[ $key ] ) ) {
								$_SERVER[ $key ] = preg_replace( '~^(' . preg_quote( $home, '~' ) . ')?/' . preg_quote( $slug, '~' ) . '(?=/|$)~i', '$1', esc_url_raw( wp_unslash( $_SERVER[ $key ] ) ) );
								if ( '' === $_SERVER[ $key ] ) {
									$_SERVER[ $key ] = '/';
								}
							}
						}
					}
					return;
				}
			}
		}
		$this->script = $default;
	}

	/**
	 * Does the current request need conversion?
	 *
	 * @return bool
	 */
	public function needs_conversion() {
		if ( $this->ignored || NWP_Pismo_Multilingual::in_editor() ) {
			return false; // Other languages, page builders, Customizer preview.
		}
		$need = ( NWP_Pismo_Settings::get( 'default_script' ) !== $this->script ) || (bool) NWP_Pismo_Settings::get( 'force_default' );
		/**
		 * Filters whether the current request output is transliterated.
		 *
		 * @param bool   $need   Whether to convert.
		 * @param string $script Target script.
		 */
		return (bool) apply_filters( 'nwp_pismo_should_convert', $need, $this->script );
	}

	/* ------------------------------------------------------------------
	 * Services
	 * ------------------------------------------------------------------ */

	/**
	 * Transliterator configured from settings.
	 *
	 * @return NWP_Pismo_Transliterator
	 */
	public function transliterator() {
		if ( null === $this->tr ) {
			$exceptions = NWP_Pismo_Transliterator::parse_exceptions( NWP_Pismo_Settings::lists()['exceptions'] );
			$ignore     = NWP_Pismo_Transliterator::parse_list( NWP_Pismo_Settings::lists()['ignore_words'] );
			$this->tr   = new NWP_Pismo_Transliterator(
				array(
					'dj_mode'    => (bool) NWP_Pismo_Settings::get( 'dj_mode' ),
					/** Filters whether the built-in Serbian dictionary (3,200,000+ word forms) is used. */
					'dictionary' => (bool) apply_filters( 'nwp_pismo_use_dictionary', true ),
					/** This filter is documented in readme.txt. */
					'exceptions' => apply_filters( 'nwp_pismo_exceptions', $exceptions ),
					/** This filter is documented in readme.txt. */
					'ignore'     => apply_filters( 'nwp_pismo_ignore_words', $ignore ),
					/**
					 * Filters exact names that are never transliterated (e.g. product or plugin names).
					 *
					 * @param string[] $names Names.
					 */
					'protected'  => apply_filters( 'nwp_pismo_protected_names', NWP_Pismo_Settings::protected_names() ),
				)
			);
		}
		return $this->tr;
	}

	/**
	 * Reset transliterator (after settings change).
	 */
	public function reset() {
		$this->tr = null;
		NWP_Pismo_Settings::flush();
	}

	/**
	 * HTML processor for a script.
	 *
	 * @param string $script 'lat' or 'cir'.
	 * @return NWP_Pismo_HTML
	 */
	public function html( $script ) {
		$html            = new NWP_Pismo_HTML(
			$this->transliterator(),
			$script,
			NWP_Pismo_Transliterator::parse_list( NWP_Pismo_Settings::get( 'skip_classes' ) ),
			(bool) NWP_Pismo_Settings::get( 'attrs' )
		);
		$html->schema    = (bool) NWP_Pismo_Settings::get( 'schema' );
		$html->overrides = $this->overrides;
		return $html;
	}

	/**
	 * Transliterate plain text.
	 *
	 * @param string $text   Text.
	 * @param string $script Target script.
	 * @return string
	 */
	public function text( $text, $script ) {
		return $this->transliterator()->convert( (string) $text, $script );
	}

	/* ------------------------------------------------------------------
	 * Permalinks & uploads
	 * ------------------------------------------------------------------ */

	/**
	 * Latin address from a Cyrillic one (новости → novosti, Ђорђе → djordje).
	 *
	 * @param string $slug Address as WordPress stores it (Cyrillic is percent-encoded).
	 * @return string Latin address, or '' when the address has no Cyrillic.
	 */
	public static function latin_slug( $slug ) {
		$text = urldecode( (string) $slug );
		if ( ! NWP_Pismo_Transliterator::has_cyrillic( $text ) ) {
			return '';
		}
		$latin = sanitize_title( str_replace( array( 'đ', 'Đ' ), array( 'dj', 'Dj' ), NWP_Pismo_Transliterator::to_latin( $text ) ) );
		if ( '' !== $latin ) {
			// Remember that this address came from Cyrillic input (see NWP_Pismo_Slugs::keep_cyrillic_slug()).
			NWP_Pismo_Slugs::$from_cyrillic[ $latin ] = true;
		}
		return $latin;
	}

	/**
	 * A post or page gets a Latin address for a Cyrillic one, unique like any other address.
	 *
	 * @param string|null $override    Address chosen by other code.
	 * @param string      $slug        Address.
	 * @param int         $post_id     Post ID.
	 * @param string      $post_status Status.
	 * @param string      $post_type   Post type.
	 * @param int         $post_parent Parent.
	 * @return string|null
	 */
	public function latin_post_slug( $override, $slug, $post_id, $post_status, $post_type, $post_parent ) {
		if ( null !== $override ) {
			return $override;
		}
		$latin = self::latin_slug( $slug );
		return '' === $latin ? null : wp_unique_post_slug( $latin, $post_id, $post_status, $post_type, $post_parent );
	}

	/**
	 * A Cyrillic address typed for a draft becomes Latin when the draft is saved (WordPress makes the
	 * address unique when the post is published).
	 *
	 * @param array $data Post data to save.
	 * @return array
	 */
	public function latin_draft_slug( $data ) {
		if ( is_array( $data ) && ! empty( $data['post_name'] ) && isset( $data['post_status'] ) && in_array( $data['post_status'], array( 'draft', 'pending', 'auto-draft' ), true ) ) {
			$latin = self::latin_slug( $data['post_name'] );
			if ( '' !== $latin ) {
				$data['post_name'] = $latin;
			}
		}
		return $data;
	}

	/**
	 * A new WooCommerce product attribute gets a Latin address (pa_boja). An attribute saved earlier
	 * with a Cyrillic address keeps it.
	 *
	 * @param string $name Name of the taxonomy as WooCommerce cleaned it.
	 * @return string
	 */
	public function latin_attribute_name( $name ) {
		static $busy = false;
		if ( $busy || ! is_string( $name ) || ! NWP_Pismo_Transliterator::has_cyrillic( $name ) ) {
			return $name;
		}
		$busy  = true;
		$known = function_exists( 'wc_get_attribute_taxonomies' ) ? wp_list_pluck( wc_get_attribute_taxonomies(), 'attribute_name' ) : array();
		$busy  = false;
		$bare  = 0 === strpos( $name, 'pa_' ) ? substr( $name, 3 ) : $name;
		if ( in_array( $bare, $known, true ) || in_array( $name, $known, true ) ) {
			return $name;
		}
		$latin = self::latin_slug( $name );
		return '' === $latin ? $name : $latin;
	}

	/**
	 * A new category, tag or other term gets a Latin address for a Cyrillic one.
	 *
	 * @param array  $data     Term data to save.
	 * @param string $taxonomy Taxonomy.
	 * @param array  $args     Arguments.
	 * @return array
	 */
	public function latin_term_slug( $data, $taxonomy, $args = array() ) {
		return self::latin_term_data( $data, $taxonomy, 0, $args );
	}

	/**
	 * The same when a term is saved again.
	 *
	 * @param array  $data     Term data to save.
	 * @param int    $term_id  Term ID.
	 * @param string $taxonomy Taxonomy.
	 * @param array  $args     Arguments.
	 * @return array
	 */
	public function latin_term_slug_update( $data, $term_id, $taxonomy, $args = array() ) {
		return self::latin_term_data( $data, $taxonomy, (int) $term_id, $args );
	}

	/**
	 * Latin, unique address of a term.
	 *
	 * @param array  $data     Term data.
	 * @param string $taxonomy Taxonomy.
	 * @param int    $term_id  Term ID (0 for a new term).
	 * @param array  $args     Arguments.
	 * @return array
	 */
	protected static function latin_term_data( $data, $taxonomy, $term_id, $args ) {
		if ( ! is_array( $data ) || empty( $data['slug'] ) ) {
			return $data;
		}
		$latin = self::latin_slug( $data['slug'] );
		if ( '' !== $latin ) {
			$data['slug'] = wp_unique_term_slug(
				$latin,
				(object) array(
					'taxonomy' => (string) $taxonomy,
					'parent'   => is_array( $args ) && isset( $args['parent'] ) ? (int) $args['parent'] : 0,
					'term_id'  => $term_id,
				)
			);
		}
		return $data;
	}

	/**
	 * Latin, accent-free upload file names.
	 *
	 * @param string $name File name.
	 * @return string
	 */
	public function sanitize_file_name( $name ) {
		if ( preg_match( '/[\x{0400}-\x{04FF}]/u', (string) $name ) ) {
			$name = NWP_Pismo_Transliterator::to_latin( $name );
		}
		return remove_accents( str_replace( array( 'đ', 'Đ' ), array( 'dj', 'Dj' ), $name ) );
	}

	/* ------------------------------------------------------------------
	 * Latin admin for sr_RS
	 * ------------------------------------------------------------------ */

	/**
	 * Admin script preference of the current user.
	 *
	 * @return string 'lat' or 'default'.
	 */
	public static function user_admin_script() {
		$user = get_current_user_id();
		if ( $user ) {
			$pref = get_user_meta( $user, 'nwp_pismo_admin_script', true );
			if ( 'lat' === $pref || 'cir' === $pref ) {
				return 'lat' === $pref ? 'lat' : 'default';
			}
		}
		return NWP_Pismo_Settings::get( 'admin_script' );
	}

	/**
	 * Cached decision for Latin translations.
	 *
	 * @var bool|null
	 */
	protected $latin_translations = null;

	/**
	 * Temporary script for translations (e.g. while a WooCommerce e-mail for a customer is built).
	 *
	 * @var string|null
	 */
	public $translations_override = null;

	/**
	 * Show the current page in another script (decided after the request was read,
	 * e.g. the order's script on the return from the bank).
	 *
	 * @param string $script Script.
	 */
	public function use_script( $script ) {
		if ( self::valid( $script ) && ! NWP_Pismo_Settings::single_script() ) {
			$this->script             = $script;
			$this->latin_translations = null;
		}
	}

	/**
	 * Is this a REST API request? (Works before WordPress parses the request.)
	 *
	 * @return bool
	 */
	public static function is_rest_request() {
		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return true;
		}
		if ( isset( $_GET['rest_route'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return true;
		}
		// The path only (a page address whose query mentions /wp-json/ is a page), at the site root.
		$uri  = self::request_uri();
		$path = (string) wp_parse_url( $uri, PHP_URL_PATH );
		return 0 === stripos( $path, self::home_path() . '/' . rest_get_url_prefix() . '/' ) || 0 === strcasecmp( $path, self::home_path() . '/' . rest_get_url_prefix() );
	}

	/**
	 * Is this admin-ajax request coming from the dashboard?
	 *
	 * @return bool
	 */
	protected static function ajax_from_admin() {
		$ref = self::referer();
		return '' !== $ref && false !== strpos( $ref, '/wp-admin/' );
	}

	/**
	 * Should WordPress, theme and plugin translations (sr_RS is Cyrillic) be shown in Latin?
	 * Public site: when the visitor sees Latin. Dashboard: per user / site setting.
	 * Replaces the "Srpski prevod na latinici" (srlatin) plugin.
	 *
	 * @return bool
	 */
	public function wants_latin_translations() {
		if ( $this->ignored ) {
			return false;
		}
		if ( null !== $this->translations_override ) {
			return 'lat' === $this->translations_override;
		}
		if ( null !== $this->latin_translations ) {
			return $this->latin_translations;
		}
		$admin_side = ( is_admin() && ( ! wp_doing_ajax() || self::ajax_from_admin() ) ) || ( self::is_rest_request() && self::ajax_from_admin() );
		if ( ! $admin_side ) {
			if ( 'lat' !== $this->script ) {
				return false;
			}
			// Only Serbian translations are converted (a Russian or Macedonian page stays Cyrillic).
			$serbian = NWP_Pismo_Multilingual::is_serbian();
			if ( did_action( 'wp' ) ) {
				$this->latin_translations = $serbian;
			}
			return $serbian;
		}
		if ( ! function_exists( 'wp_get_current_user' ) || ! did_action( 'init' ) ) {
			return 'lat' === NWP_Pismo_Settings::get( 'admin_script' ); // User not known yet: site default, not cached.
		}
		$this->latin_translations = ( 'lat' === self::user_admin_script() );
		return $this->latin_translations;
	}

	/**
	 * Gettext filter.
	 *
	 * @param string $translation Translation.
	 * @return string
	 */
	public function gettext_filter( $translation ) {
		if ( ! is_string( $translation ) || '' === $translation || ! $this->wants_latin_translations() ) {
			return $translation;
		}
		return NWP_Pismo_Transliterator::to_latin( $translation );
	}

	/**
	 * Translations with a context: URL slugs (WooCommerce "производ", rewrite slugs of plugins)
	 * are left alone here – "Address bases always Latin" handles them in both scripts, and when
	 * that is off the rewrite rules and the links must agree, whichever script built them.
	 *
	 * @param string $translation Translation.
	 * @param string $text        Original.
	 * @param string $context     Context.
	 * @return string
	 */
	public function gettext_context_filter( $translation, $text = '', $context = '' ) {
		if ( is_string( $context ) && '' !== $context && NWP_Pismo_Bases::is_slug_context( $context ) ) {
			return $translation;
		}
		return $this->gettext_filter( $translation );
	}

	public function ngettext_context_filter( $translation, $single = '', $plural = '', $number = 1, $context = '' ) {
		return $this->gettext_context_filter( $translation, $single, $context );
	}

	/**
	 * JS translations (JSON) to Latin – only translated strings are changed.
	 *
	 * @param string|false|null $json JSON.
	 * @return string|false|null
	 */
	public function script_translations_filter( $json ) {
		if ( ! is_string( $json ) || '' === $json || ! $this->wants_latin_translations() ) {
			return $json;
		}
		$data = json_decode( $json, true );
		if ( ! is_array( $data ) || empty( $data['locale_data'] ) || ! is_array( $data['locale_data'] ) ) {
			return $json;
		}
		// JED files key the strings by "messages" or by the text domain – all of them.
		foreach ( $data['locale_data'] as &$domain ) {
			if ( ! is_array( $domain ) ) {
				continue;
			}
			foreach ( $domain as $key => &$strings ) {
				if ( '' === $key || ! is_array( $strings ) ) {
					continue;
				}
				foreach ( $strings as &$str ) {
					if ( is_string( $str ) ) {
						$str = NWP_Pismo_Transliterator::to_latin( $str );
					}
				}
				unset( $str );
			}
			unset( $strings );
		}
		unset( $domain );
		$out = wp_json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP );
		return false === $out ? $json : $out;
	}
}
