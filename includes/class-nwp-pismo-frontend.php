<?php
/**
 * Public site: output transliteration, script URLs, link rewriting, SEO
 * (hreflang, html lang), switcher (shortcode, block, menu item, floating
 * button) and AJAX / WooCommerce fragments.
 *
 * @package NWP_Pismo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Frontend.
 */
class NWP_Pismo_Frontend {

	/**
	 * Plugin.
	 *
	 * @var NWP_Pismo
	 */
	protected $p;

	/**
	 * Is the output buffer running?
	 *
	 * @var bool
	 */
	protected $buffering = false;

	/**
	 * Switcher (shortcodes, block, widget, menu items, floating).
	 *
	 * @var NWP_Pismo_Switcher
	 */
	public $ui;

	/**
	 * Constructor.
	 *
	 * @param NWP_Pismo $plugin Plugin.
	 */
	public function __construct( NWP_Pismo $plugin ) {
		$this->p  = $plugin;
		$this->ui = new NWP_Pismo_Switcher( $plugin, $this );

		// Search finds posts written in either script (also for AJAX / REST searches).
		if ( NWP_Pismo_Settings::get( 'search' ) ) {
			add_filter( 'posts_search', array( $this, 'search_both_scripts' ), 20, 2 );
		}

		// Shortcodes & block are needed everywhere (editor previews too).
		// Shortcodes [nwp_pismo_…].
		foreach ( array(
			'prekidac' => 'shortcode_switcher',
			'tekst'    => 'shortcode_by_script',
			'samo'     => 'shortcode_only',
			'bez'      => 'shortcode_skip',
		) as $tag => $cb ) {
			add_shortcode( 'nwp_pismo_' . $tag, array( $this->ui, $cb ) );
		}
		add_action( 'init', array( $this->ui, 'register_block' ) );
		add_action( 'widgets_init', array( $this->ui, 'register_widget' ) );

		// Page-cache integrations for cookie mode (prefix mode needs none: every script has its own URL).
		// Registered everywhere, because cache plugins write their config in the dashboard; the mode is
		// checked when they ask, and the plugin refreshes their config whenever its settings change.
		add_filter( 'rocket_cache_dynamic_cookies', array( __CLASS__, 'cache_cookies' ) );
		add_filter( 'wpo_cache_cookies', array( __CLASS__, 'cache_cookies' ) );

		if ( wp_doing_ajax() ) {
			$this->maybe_buffer_ajax();
			return;
		}
		if ( ! NWP_Pismo::is_frontend_request() ) {
			return;
		}
		if ( $plugin->ignored ) {
			// A page in another language (/en/ …): the /cir/en/ → /en/ redirect, a script chosen in the
			// address (?nwp_pismo=lat leads to the Serbian page) and the Serbian addresses in the head.
			add_action( 'template_redirect', array( $this, 'handle_query_switch' ), -1001 );
			add_action( 'template_redirect', array( $this, 'template_redirect' ), -1000 );
			add_action( 'wp_head', array( $this, 'foreign_head' ), 1 );
			return;
		}

		add_action( 'template_redirect', array( $this, 'handle_query_switch' ), -1001 );
		add_action( 'init', array( $this, 'maybe_buffer_wc_ajax' ), 0 );
		add_action( 'setup_theme', array( $this, 'start_buffer' ), 0 );
		add_action( 'template_redirect', array( $this, 'template_redirect' ), -1000 );
		add_filter( 'redirect_canonical', array( $this, 'redirect_canonical' ), 20, 2 );
		add_filter( 'wp_redirect', array( $this, 'keep_script_on_redirect' ), 20 );
		add_filter( 'woocommerce_payment_successful_result', array( $this, 'payment_result_script' ), 20 );
		add_action( 'wp_head', array( $this, 'head' ), 1 );
		if ( 'all' !== NWP_Pismo_Settings::get( 'comments' ) ) {
			add_filter( 'comment_text', array( $this, 'mark_comment' ), 99999 );
			add_filter( 'comment_author', array( $this, 'mark_comment_author' ), 99999 );
			add_filter( 'get_comment_author_link', array( $this, 'mark_comment_author' ), 99999 );
			add_filter( 'render_block_core/comment-author-name', array( $this, 'mark_author_block' ), 99999 );
			add_filter( 'get_avatar', array( $this, 'mark_comment_avatar' ), 99999, 2 );
		}
		add_action( 'wp_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'wp_footer', array( $this->ui, 'floating' ) );
		add_filter( 'body_class', array( $this->ui, 'shop_body_class' ) );
		add_filter( 'language_attributes', array( $this, 'language_attributes' ), 20 );
		add_filter( 'bloginfo_rss', array( $this, 'feed_language' ), 20, 2 );
		add_filter( 'wp_nav_menu_objects', array( $this->ui, 'menu_items' ), 20 );
		add_filter( 'nav_menu_link_attributes', array( $this->ui, 'menu_link_attributes' ), 20, 2 );
		add_filter( 'body_class', array( $this, 'body_class' ) );
		add_action( 'admin_bar_menu', array( $this, 'admin_bar' ), 100 );
	}

	/**
	 * Cookie that page caches must vary on (cookie mode only).
	 *
	 * @param array $cookies Cookies.
	 * @return array
	 */
	public static function cache_cookies( $cookies ) {
		$cookies = (array) $cookies;
		if ( 'cookie' === NWP_Pismo_Settings::get( 'mode' ) ) {
			$cookies[] = NWP_Pismo::COOKIE;
		} else {
			$cookies = array_diff( $cookies, array( NWP_Pismo::COOKIE ) );
		}
		return array_values( array_unique( $cookies ) );
	}

	/* ------------------------------------------------------------------
	 * URLs
	 * ------------------------------------------------------------------ */

	/**
	 * Current URL without script prefix.
	 *
	 * @return string
	 */
	public function current_clean_url() {
		// Scheme and host of the site itself, never the Host header: an alias host (IP, www or
		// not, a staging name) must not land in hreflang, the switcher or the remember script.
		$home   = wp_parse_url( home_url() );
		$scheme = ( isset( $home['scheme'] ) ? $home['scheme'] : ( is_ssl() ? 'https' : 'http' ) ) . '://';
		$host   = isset( $home['host'] ) ? $home['host'] . ( isset( $home['port'] ) ? ':' . $home['port'] : '' ) : NWP_Pismo::server_text( 'HTTP_HOST' );
		$uri    = '' !== NWP_Pismo::request_uri() ? NWP_Pismo::request_uri() : '/';
		$url    = $scheme . $host . $uri;
		return remove_query_arg( NWP_Pismo::QUERY_ARG, $url );
	}

	/**
	 * URL of the current page in the given script.
	 *
	 * @param string      $script Script.
	 * @param string|null $url    Clean URL (defaults to current).
	 * @return string
	 */
	public function url_for( $script, $url = null ) {
		$url = ( null === $url ) ? $this->current_clean_url() : $url;
		if ( 'cookie' === NWP_Pismo_Settings::get( 'mode' ) ) {
			return add_query_arg( NWP_Pismo::QUERY_ARG, $script, $url );
		}
		if ( NWP_Pismo_Settings::get( 'default_script' ) === $script ) {
			return $url;
		}
		return $this->add_prefix( $url, $script, true );
	}

	/**
	 * Add the script prefix to an internal URL.
	 *
	 * @param string $url    URL (absolute, protocol-relative or root-relative).
	 * @param string $script Script.
	 * @param bool   $force  Skip "excluded path" checks.
	 * @return string
	 */
	public function add_prefix( $url, $script, $force = false ) {
		$home      = home_url( '/' );
		$home_host = wp_parse_url( $home, PHP_URL_HOST );
		$hp        = NWP_Pismo::home_path();
		$slug      = NWP_Pismo_Settings::get( 'slug_' . $script );

		$raw = html_entity_decode( $url, ENT_QUOTES );
		if ( '' === $raw || '#' === $raw[0] || '?' === $raw[0] ) {
			return $url;
		}
		$parts = wp_parse_url( $raw );
		if ( false === $parts ) {
			return $url;
		}
		if ( isset( $parts['scheme'] ) && ! in_array( strtolower( $parts['scheme'] ), array( 'http', 'https' ), true ) ) {
			return $url; // Not a web address (mail, phone, script).
		}
		if ( isset( $parts['host'] ) && strtolower( $parts['host'] ) !== strtolower( $home_host ) ) {
			// The same site with or without "www." (a link typed by hand or copied from an old page):
			// prefix it and write the site's own host, so the visitor lands on the page in their
			// script without a server redirect to the default script. Other hosts stay untouched.
			if ( ! self::is_www_alias( $parts, $home ) ) {
				return $url;
			}
			$pos = stripos( $url, $parts['host'] );
			if ( false === $pos ) {
				return $url;
			}
			$canon = substr_replace( $url, $home_host, $pos, strlen( $parts['host'] ) );
			if ( isset( $parts['scheme'] ) && 'http' === strtolower( $parts['scheme'] ) && 0 === strpos( $home, 'https:' ) ) {
				$canon = preg_replace( '~^http:~i', 'https:', $canon ); // The site's own scheme, too.
			}
			$out = $this->add_prefix( $canon, $script, $force );
			return ( $out === $canon ) ? $url : $out;
		}
		if ( ! isset( $parts['host'] ) && ( ! isset( $parts['path'] ) || '/' !== substr( $parts['path'], 0, 1 ) ) ) {
			return $url; // Relative "foo/bar" – leave alone.
		}
		$path = isset( $parts['path'] ) ? $parts['path'] : '/';
		if ( '' !== $hp && 0 !== strpos( $path, $hp ) ) {
			return $url;
		}
		$rel = substr( $path, strlen( $hp ) );
		if ( '' === $rel ) {
			$rel = '/';
		}

		// Serbian under its own language prefix (TranslatePress, WPML, Polylang: /sr/…):
		// the script goes after the language – /sr/lat/page/.
		$lang = NWP_Pismo_Multilingual::serbian_code_in_path( $rel );
		if ( '' !== $lang ) {
			$rel  = substr( $rel, strlen( $lang ) + 1 );
			$rel  = ( '' === $rel ) ? '/' : $rel;
			$lang = '/' . $lang;
		}

		// Already prefixed.
		if ( preg_match( '~^/' . preg_quote( $slug, '~' ) . '(/|$)~i', $rel ) ) {
			return $url;
		}
		if ( ! $force && $this->is_excluded_path( $rel, isset( $parts['query'] ) ? $parts['query'] : '' ) ) {
			return $url;
		}
		if ( NWP_Pismo_Multilingual::is_foreign_path( $path, isset( $parts['query'] ) ? $parts['query'] : '' ) ) {
			return $url; // Link to another language (/en/...): never under /lat/.
		}
		if ( '' === $lang ) {
			// TranslatePress / Weglot add the Serbian prefix to links later: add it now, before the script.
			$sr = NWP_Pismo_Multilingual::serbian_prefix();
			if ( '' !== $sr && NWP_Pismo_Multilingual::rewrites_links() ) {
				$lang = rtrim( substr( $sr, strlen( $hp ) ), '/' );
			}
		}

		$new_path = $hp . $lang . '/' . $slug . $rel;

		// URL without a path: "https://site.rs", "https://site.rs?x=1".
		if ( ! isset( $parts['path'] ) || '' === $parts['path'] ) {
			if ( isset( $parts['host'] ) ) {
				$host_pos = stripos( $url, $parts['host'] );
				if ( false !== $host_pos ) {
					$after = $host_pos + strlen( $parts['host'] ) + ( isset( $parts['port'] ) ? strlen( ':' . $parts['port'] ) : 0 );
					return substr( $url, 0, $after ) . $new_path . substr( $url, $after );
				}
			}
			return $url;
		}

		// Replace the path right after the host (or at the start of a root-relative URL).
		$start = 0;
		if ( isset( $parts['host'] ) ) {
			$host_pos = stripos( $url, $parts['host'] );
			if ( false === $host_pos ) {
				return $url;
			}
			$start = $host_pos + strlen( $parts['host'] ) + ( isset( $parts['port'] ) ? strlen( ':' . $parts['port'] ) : 0 );
		}
		if ( substr( $url, $start, strlen( $path ) ) === $path ) {
			return substr_replace( $url, $new_path, $start, strlen( $path ) );
		}
		return $url;
	}

	/**
	 * Host of a link that is this site under its other name: "site.rs" for a site at
	 * "www.site.rs" or the other way round, on the same port. Subdomains never count.
	 * Filter "nwp_pismo_www_alias" (false) turns this off when the other name is another site.
	 *
	 * @param array  $parts Parsed link (wp_parse_url).
	 * @param string $home  Home URL.
	 * @return bool
	 */
	public static function is_www_alias( $parts, $home ) {
		$h = wp_parse_url( $home );
		if ( empty( $parts['host'] ) || empty( $h['host'] ) ) {
			return false;
		}
		$a = strtolower( $parts['host'] );
		$b = strtolower( $h['host'] );
		if ( $a === $b || ( 0 !== strpos( $a, 'www.' ) && 0 !== strpos( $b, 'www.' ) ) ) {
			return false;
		}
		if ( preg_replace( '~^www\.~', '', $a ) !== preg_replace( '~^www\.~', '', $b ) ) {
			return false;
		}
		if ( ( isset( $parts['port'] ) ? (int) $parts['port'] : 0 ) !== ( isset( $h['port'] ) ? (int) $h['port'] : 0 ) ) {
			return false;
		}
		return (bool) apply_filters( 'nwp_pismo_www_alias', true, $parts['host'] );
	}

	/**
	 * Paths that never get a prefix (admin, assets, API, feeds, files).
	 *
	 * @param string $rel   Path relative to home.
	 * @param string $query Query string.
	 * @return bool
	 */
	public function is_excluded_path( $rel, $query = '' ) {
		static $user = null;
		if ( null === $user ) {
			$user = NWP_Pismo_Transliterator::parse_list( NWP_Pismo_Settings::get( 'exclude_paths' ) );
		}
		if ( preg_match( '~^/(wp-admin|wp-login\.php|wp-content|wp-includes|wp-json|xmlrpc\.php|wp-cron\.php|wp-signup\.php|wp-activate\.php|wp-comments-post\.php|wp-trackback\.php|feed|comments/feed|sitemap|wp-sitemap|robots\.txt)(/|\.|$|\?)~i', $rel ) ) {
			return true;
		}
		if ( preg_match( '~/feed/?$~i', $rel ) ) {
			return true;
		}
		if ( preg_match( '~\.(?!html?$|php$)[a-z0-9]{2,5}$~i', $rel ) ) {
			return true;
		}
		if ( $query && preg_match( '~(^|&)(rest_route|wc-api|wc-ajax|feed|download_file)=~', $query ) ) {
			return true;
		}
		foreach ( $user as $ex ) {
			$ex = '/' . ltrim( $ex, '/' );
			if ( 0 === stripos( $rel, $ex ) ) {
				return true;
			}
		}
		/**
		 * Filters whether a path is excluded from the script prefix.
		 *
		 * @param bool   $excluded Excluded.
		 * @param string $rel      Path relative to home.
		 */
		return (bool) apply_filters( 'nwp_pismo_exclude_path', false, $rel );
	}

	/* ------------------------------------------------------------------
	 * Request handling
	 * ------------------------------------------------------------------ */

	/**
	 * ?nwp_pismo=lat|cir → remember and redirect to the proper URL.
	 */
	public function handle_query_switch() {
		if ( ! isset( $_GET[ NWP_Pismo::QUERY_ARG ] ) || NWP_Pismo_Settings::single_script() ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		// An address that is about to be redirected (/cir/en/…), and a page under another language
		// code on a site that has no Serbian version of it: nothing to switch.
		if ( $this->p->redirect_to || ( $this->p->ignored && NWP_Pismo_Multilingual::is_serbian() ) ) {
			return;
		}
		$s = sanitize_key( wp_unslash( $_GET[ NWP_Pismo::QUERY_ARG ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! NWP_Pismo::valid( $s ) || 'GET' !== NWP_Pismo::request_method() ) {
			return;
		}
		NWP_Pismo::set_cookie( $s );
		$clean = $this->current_clean_url();
		if ( ! NWP_Pismo_Multilingual::is_serbian() ) {
			// On an English (or other) page: go to the Serbian version of this page in the chosen script.
			$clean = NWP_Pismo_Multilingual::serbian_url_for_current( $clean );
		}
		if ( 'prefix' === NWP_Pismo_Settings::get( 'mode' ) ) {
			$target = ( NWP_Pismo_Settings::get( 'default_script' ) === $s ) ? $clean : $this->add_prefix( $clean, $s, true );
		} else {
			$target = $clean;
		}
		nocache_headers();
		self::$own_redirect = true;
		wp_safe_redirect( $target, 302, 'Nikolic Serbian Cyrillic and Latin' );
		exit;
	}

	/**
	 * Redirects and output buffering for normal pages.
	 */
	public function template_redirect() {
		if ( $this->p->redirect_to ) {
			self::$own_redirect = true;
			wp_safe_redirect( $this->absolute( $this->p->redirect_to ), 301, 'Nikolic Serbian Cyrillic and Latin' );
			exit;
		}
		// /lat/en/... – the script prefix belongs to Serbian pages only.
		$clean_path = (string) wp_parse_url( $this->current_clean_url(), PHP_URL_PATH );
		if ( $this->p->prefixed && ( ! NWP_Pismo_Multilingual::is_serbian() || NWP_Pismo_Multilingual::path_has_language_code( $clean_path ) ) ) {
			self::$own_redirect = true;
			$target             = $this->current_clean_url();
			// /lat/page/ on a site where Serbian is a translation (TranslatePress /sr/):
			// the visitor wants the Serbian page in that script → /sr/lat/page/.
			if ( ! NWP_Pismo_Multilingual::path_has_language_code( $clean_path ) && '' !== NWP_Pismo_Multilingual::serbian_prefix() && NWP_Pismo_Multilingual::rewrites_links() ) {
				$target = $this->add_prefix( $target, $this->p->script, true );
			}
			wp_safe_redirect( $target, 301, 'Nikolic Serbian Cyrillic and Latin' );
			exit;
		}
		$this->order_script();
		$this->remember_on_server();
		if ( 'cookie' === NWP_Pismo_Settings::get( 'mode' ) && ! headers_sent() ) {
			header( 'Vary: Cookie', false );
			header( 'X-LiteSpeed-Vary: cookie=' . NWP_Pismo::COOKIE );
		}
	}

	/**
	 * Return from the bank's payment page: the bank sends the visitor back with a POST from
	 * its own site, and browsers do not send the remembered script with it, so the thank-you
	 * page would open in the default script. When the visitor has no remembered script, the
	 * order page (thank-you, pay, view order) opens in the script used at checkout.
	 */
	protected function order_script() {
		if ( NWP_Pismo_Settings::single_script() || NWP_Pismo::cookie_script() || $this->p->prefixed || $this->p->ignored || ! function_exists( 'is_wc_endpoint_url' ) || ! function_exists( 'wc_get_order' ) ) {
			return;
		}
		$id = 0;
		foreach ( array( 'order-received', 'order-pay', 'view-order' ) as $endpoint ) {
			if ( is_wc_endpoint_url( $endpoint ) ) {
				$id = absint( get_query_var( $endpoint ) );
				break;
			}
		}
		if ( ! $id || ! NWP_Pismo_Multilingual::is_serbian() ) {
			return;
		}
		$order  = wc_get_order( $id );
		$script = $order ? $order->get_meta( NWP_Pismo_Woo::ORDER_META ) : '';
		if ( ! NWP_Pismo::valid( $script ) || $script === $this->p->script ) {
			return;
		}
		$post = 'POST' === NWP_Pismo::request_method();
		if ( 'prefix' === NWP_Pismo_Settings::get( 'mode' ) ) {
			// With addresses (/lat/): the bank's POST is answered as before (the page itself moves
			// the visitor to /lat/ in the browser); opened later without a remembered script → /lat/.
			if ( $post ) {
				return;
			}
			NWP_Pismo::set_cookie( $script );
			$target = $this->add_prefix( $this->current_clean_url(), $script, true );
			if ( $target !== $this->current_clean_url() ) {
				nocache_headers();
				self::$own_redirect = true;
				wp_safe_redirect( $target, 302, 'Nikolic Serbian Cyrillic and Latin' );
				exit;
			}
			return;
		}
		// Cookie mode: the bank's data arrived with this request – show the page here, in the order's script.
		NWP_Pismo::set_cookie( $script );
		$this->p->use_script( $script );
		$this->start_buffer();
	}

	/**
	 * Decide early (setup_theme) whether this page is converted, and hook the conversion into the
	 * output buffer of WordPress, the output filters of TranslatePress / Weglot and the feeds.
	 */
	public function start_buffer() {
		if ( $this->buffering || NWP_Pismo::is_rest_request() || isset( $_GET['wc-ajax'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		// Command line (WP-CLI, cron scripts, php wp-load.php …): output is data, never a page.
		if ( 'cli' === PHP_SAPI || ! NWP_Pismo::is_frontend_request() ) {
			return;
		}
		// File downloads streamed through PHP (WooCommerce, EDD, Download Manager …) are never a page;
		// buffering them would only hold the whole file in memory.
		$download = isset( $_GET['download_file'] ) || isset( $_GET['wc-api'] ) || isset( $_GET['edd_action'] ) || isset( $_GET['wpdmdl'] ) || isset( $_GET['wc_file'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		/**
		 * Filters whether the page buffer (transliteration of the whole page) is skipped for this request.
		 *
		 * @param bool $skip Skip.
		 */
		if ( apply_filters( 'nwp_pismo_skip_buffer', $download ) ) {
			return;
		}
		if ( $this->p->needs_conversion() || $this->p->prefixed ) {
			$this->buffering = true;
			// The whole page through the output buffer of WordPress (only HTML pages of the theme).
			add_filter( 'wp_template_enhancement_output_buffer', array( $this, 'process_template_page' ), 20 );
			// A page translated by TranslatePress or Weglot: their translation is ready only in their own
			// output filter, which runs after the one of WordPress, so the page is converted there.
			add_filter( 'trp_translated_html', array( $this, 'process_translated_page' ), 99999 );
			add_filter( 'weglot_html_treat_page', array( $this, 'process_translated_page' ), 99999 );
			// RSS and Atom feeds are not theme templates: the function of WordPress that prints a feed
			// is called from print_feed(), which collects what it prints and converts it.
			foreach ( self::FEEDS as $feed ) {
				$priority = has_action( $feed, $feed );
				if ( false !== $priority ) {
					remove_action( $feed, $feed, $priority );
					add_action( $feed, array( $this, 'print_feed' ), $priority );
				}
			}
		}
	}

	/**
	 * Absolute URL from a root-relative path.
	 *
	 * @param string $path Path.
	 * @return string
	 */
	protected function absolute( $path ) {
		$home = wp_parse_url( home_url() );
		$port = isset( $home['port'] ) ? ':' . $home['port'] : '';
		return $home['scheme'] . '://' . $home['host'] . $port . $path;
	}

	/**
	 * Set while the plugin itself redirects (switching script, /lat/en/ → /en/).
	 *
	 * @var bool
	 */
	public static $own_redirect = false;

	/**
	 * Script of the visitor for server-side redirects: the prefix of this request,
	 * otherwise the remembered choice. Null = leave the URL as it is.
	 *
	 * @return string|null
	 */
	protected function visitor_script() {
		if ( 'prefix' !== NWP_Pismo_Settings::get( 'mode' ) || $this->p->ignored || NWP_Pismo_Multilingual::in_editor() ) {
			return null;
		}
		$script = $this->p->prefixed ? $this->p->script : NWP_Pismo::referer_script(); // A form posted from /lat/… (comment, login) goes back to /lat/….
		if ( ! $script && NWP_Pismo_Settings::get( 'remember' ) ) {
			$script = NWP_Pismo::cookie_script();
		}
		return ( $script && NWP_Pismo_Settings::get( 'default_script' ) !== $script ) ? $script : null;
	}

	/**
	 * Internal redirects (after login, payment, form submit …) keep the visitor's script
	 * on the server, so WooCommerce notices such as "payment declined" are shown on the
	 * page the visitor actually sees (a browser-side redirect would lose them).
	 *
	 * @param string $location Location.
	 * @return string
	 */
	public function keep_script_on_redirect( $location ) {
		if ( self::$own_redirect || ! is_string( $location ) || '' === $location || is_admin() || wp_doing_cron() || NWP_Pismo::is_rest_request() ) {
			return $location;
		}
		$script = $this->visitor_script();
		if ( ! $script || NWP_Pismo_Multilingual::in_editor( $location ) ) {
			return $location;
		}
		return $this->add_prefix( $location, $script );
	}

	/**
	 * WooCommerce checkout (classic, AJAX): the next page (order-pay, thank-you, bank return)
	 * opens in the visitor's script.
	 *
	 * @param array $result Payment result.
	 * @return array
	 */
	public function payment_result_script( $result ) {
		if ( is_array( $result ) && ! empty( $result['redirect'] ) && is_string( $result['redirect'] ) ) {
			$script = $this->visitor_script();
			if ( $script ) {
				$result['redirect'] = $this->add_prefix( $result['redirect'], $script );
			}
		}
		return $result;
	}

	/**
	 * Pages that are never cached (cart, checkout, order received, my account):
	 * the remembered script is applied on the server, before the page is built,
	 * so one-time notices are not lost. Cached pages keep the browser-side check.
	 */
	protected function remember_on_server() {
		if ( ! defined( 'DONOTCACHEPAGE' ) || ! DONOTCACHEPAGE || $this->p->prefixed || ! NWP_Pismo_Settings::get( 'remember' ) ) {
			return;
		}
		if ( 'GET' !== NWP_Pismo::request_method() || is_admin() || ! NWP_Pismo_Multilingual::is_serbian() ) {
			return;
		}
		$script = $this->visitor_script();
		if ( ! $script || isset( $_GET[ NWP_Pismo::QUERY_ARG ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		// A link from this site to this script was followed on purpose (the switcher).
		$ref = (string) wp_parse_url( NWP_Pismo::referer(), PHP_URL_HOST );
		if ( $ref && ( strtolower( $ref ) === strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) || self::is_www_alias( wp_parse_url( NWP_Pismo::referer() ), home_url() ) ) ) {
			return;
		}
		$ua = NWP_Pismo::server_text( 'HTTP_USER_AGENT' );
		if ( preg_match( '/bot|crawl|spider|slurp/i', $ua ) ) {
			return;
		}
		$target = $this->add_prefix( $this->current_clean_url(), $script, true );
		if ( $target !== $this->current_clean_url() ) {
			nocache_headers();
			self::$own_redirect = true;
			wp_safe_redirect( $target, 302, 'Nikolic Serbian Cyrillic and Latin' );
			exit;
		}
	}

	/**
	 * Keep the prefix when WordPress redirects to a canonical URL.
	 *
	 * @param string|false $redirect  Redirect URL.
	 * @param string       $requested Requested URL.
	 * @return string|false
	 */
	public function redirect_canonical( $redirect, $requested ) {
		if ( ! $redirect || ! $this->p->prefixed ) {
			return $redirect;
		}
		$prefixed = $this->add_prefix( $redirect, $this->p->script, true );
		$orig     = $this->absolute( $this->p->original_uri );
		if ( self::same_url( strtok( $prefixed, '#' ), $orig ) ) {
			return false;
		}
		return $prefixed;
	}

	/**
	 * Same URL, ignoring scheme and port (a canonical redirect that differs only in the port would loop).
	 *
	 * @param string $a URL.
	 * @param string $b URL.
	 * @return bool
	 */
	protected static function same_url( $a, $b ) {
		$norm = static function ( $u ) {
			$p = wp_parse_url( (string) $u );
			return strtolower( isset( $p['host'] ) ? $p['host'] : '' ) . ( isset( $p['path'] ) ? $p['path'] : '/' ) . ( isset( $p['query'] ) ? '?' . $p['query'] : '' );
		};
		return $norm( $a ) === $norm( $b );
	}

	/**
	 * CSS class that marks comments and reviews: never transliterated, or only Cyrillic → Latin.
	 *
	 * @return string
	 */
	protected static function comment_class() {
		return 'off' === NWP_Pismo_Settings::get( 'comments' ) ? 'nwp-pismo-skip' : 'nwp-pismo-skip-cir';
	}

	/**
	 * Wrap comment / review text (WordPress, WooCommerce reviews, comment blocks).
	 *
	 * @param string $text Comment HTML.
	 * @return string
	 */
	public function mark_comment( $text ) {
		if ( is_admin() || is_feed() || '' === trim( (string) $text ) ) {
			return $text;
		}
		return '<div class="' . esc_attr( self::comment_class() ) . '">' . $text . '</div>';
	}

	/**
	 * Wrap the comment author's name.
	 *
	 * @param string $name Name or link HTML.
	 * @return string
	 */
	public function mark_comment_author( $name ) {
		if ( is_admin() || is_feed() || '' === trim( (string) $name ) ) {
			return $name;
		}
		return '<span class="' . esc_attr( self::comment_class() ) . '">' . $name . '</span>';
	}

	/**
	 * Block themes: the "Comment Author Name" block.
	 *
	 * @param string $html Block HTML.
	 * @return string
	 */
	public function mark_author_block( $html ) {
		$out = preg_replace( '~^(\s*<[a-z]+\b[^>]*\bclass=["\'])~i', '$1' . self::comment_class() . ' ', (string) $html, 1, $n );
		return $n ? $out : $this->mark_comment_author( $html );
	}

	/**
	 * Avatar of a comment author: its alt text holds the name.
	 *
	 * @param string $html        Avatar HTML.
	 * @param mixed  $id_or_email User, e-mail or comment.
	 * @return string
	 */
	public function mark_comment_avatar( $html, $id_or_email ) {
		if ( ! $id_or_email instanceof WP_Comment || is_admin() ) {
			return $html;
		}
		return (string) preg_replace( '~(<img\b[^>]*?\bclass=["\'])~i', '$1' . self::comment_class() . ' ', (string) $html, 1 );
	}

	/**
	 * Is the response HTML?
	 *
	 * @return bool
	 */
	protected static function response_is_html() {
		foreach ( headers_list() as $h ) {
			if ( 0 === stripos( $h, 'content-type:' ) ) {
				return false !== stripos( $h, 'html' );
			}
		}
		return true;
	}

	/**
	 * Is the page translated by TranslatePress or Weglot (a language other than the one the site is
	 * written in)? Then it is converted in their output filter, after the translation.
	 *
	 * @return bool
	 */
	protected static function translated_by_plugin() {
		switch ( NWP_Pismo_Multilingual::plugin() ) {
			case 'translatepress':
				$s = get_option( 'trp_settings', array() );
				$l = NWP_Pismo_Multilingual::current_language();
				return null !== $l && ! empty( $s['default-language'] ) && $l !== $s['default-language'];
			case 'weglot':
				$l = NWP_Pismo_Multilingual::current_language();
				return null !== $l && function_exists( 'weglot_get_original_language' ) && weglot_get_original_language() !== $l;
		}
		return false;
	}

	/**
	 * The page from the output buffer of WordPress.
	 *
	 * @param string $html Page HTML.
	 * @return string
	 */
	public function process_template_page( $html ) {
		if ( ! is_string( $html ) || self::translated_by_plugin() ) {
			return $html;
		}
		return $this->process_page( $html );
	}

	/**
	 * The page as TranslatePress or Weglot translated it.
	 *
	 * @param string $html Page HTML.
	 * @return string
	 */
	public function process_translated_page( $html ) {
		if ( ! is_string( $html ) || ! $this->buffering || ! self::translated_by_plugin() ) {
			return $html;
		}
		return $this->process_page( $html );
	}

	/** The feeds of WordPress: the action and the function that prints the feed have the same name. */
	const FEEDS = array( 'do_feed_rss', 'do_feed_rss2', 'do_feed_atom', 'do_feed_rdf' );

	/**
	 * Print a feed of WordPress converted: the buffer is opened and closed here, around the call.
	 *
	 * @param bool $for_comments A feed of comments.
	 */
	public function print_feed( $for_comments = false ) {
		$feed = current_filter();
		if ( ! in_array( $feed, self::FEEDS, true ) || ! function_exists( $feed ) ) {
			return;
		}
		$level = ob_get_level();
		ob_start();
		try {
			call_user_func( $feed, $for_comments );
		} finally {
			// A buffer the feed template opened inside this one and left open goes into this one.
			while ( ob_get_level() > $level + 1 ) {
				ob_end_flush();
			}
			$out = ob_get_level() === $level + 1 ? (string) ob_get_clean() : '';
		}
		echo $this->process_page( $out ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the feed WordPress printed, with its letters converted.
	}

	/**
	 * Output buffer callback for pages.
	 *
	 * @param string $html Page HTML.
	 * @return string
	 */
	public function process_page( $html ) {
		if ( '' === $html ) {
			return $html;
		}
		$out = $this->process_page_inner( $html );
		// An output-buffer callback that returns null makes PHP print nothing at all (a blank
		// page with status 200), so whatever goes wrong, the page itself is the fallback.
		return is_string( $out ) ? $out : $html;
	}

	protected function process_page_inner( $html ) {
		// RSS / Atom feeds: /lat/feed/ is the feed in Latin.
		if ( is_feed() ) {
			if ( NWP_Pismo_Settings::get( 'feeds' ) && ( $this->p->needs_conversion() || $this->p->prefixed ) && NWP_Pismo_Multilingual::is_serbian() ) {
				try {
					return NWP_Pismo_SEO::convert_feed( $html, $this->p );
				} catch ( \Throwable $e ) {
					NWP_Pismo::failed( $e );
					return $html;
				}
			}
			return $html;
		}
		if ( ! self::response_is_html() ) {
			return $html;
		}
		// Payment gateway callbacks (wc-api): the bank or the gateway reads the answer,
		// so only a whole page shown to the visitor is converted, never a short answer.
		if ( self::is_wc_api_request() && ! preg_match( '~<(?:html|body)\b~i', substr( $html, 0, 4000 ) ) ) {
			return $html;
		}
		$html = NWP_Pismo_Fonts::fix_html( $html ); // Google Fonts with Cyrillic and č ć š ž đ.
		if ( is_robots() || is_trackback() || get_query_var( 'sitemap' ) || get_query_var( 'sitemap-subtype' ) ) {
			return $html;
		}
		if ( NWP_Pismo_Multilingual::in_translation_editor() || ! NWP_Pismo_Multilingual::is_serbian() ) {
			return $html; // Other languages and visual translation editors stay untouched.
		}
		try {
			if ( $this->p->needs_conversion() ) {
				$html = $this->p->html( $this->p->script )->convert( $html );
			}
			if ( $this->p->prefixed ) {
				NWP_Pismo_Multilingual::learn_from_html( $html );
				$html = $this->rewrite_links( $html );
			}
		} catch ( \Throwable $e ) {
			NWP_Pismo::failed( $e );
			return $html;
		}
		/**
		 * Filters the final transliterated page HTML.
		 *
		 * @param string $html   HTML.
		 * @param string $script Script.
		 */
		return apply_filters( 'nwp_pismo_page_html', $html, $this->p->script );
	}

	/**
	 * Add the script prefix to internal links in the page.
	 *
	 * @param string $html HTML.
	 * @return string
	 */
	public function rewrite_links( $html ) {
		$script = $this->p->script;
		// Page URLs inside structured data (JSON-LD) point to the same script.
		if ( NWP_Pismo_Settings::get( 'schema' ) && false !== stripos( $html, 'ld+json' ) ) {
			$html = NWP_Pismo_SEO::json_ld(
				$html,
				null,
				function ( $url ) use ( $script ) {
					return NWP_Pismo_Multilingual::is_alternate_url( $url ) ? $url : $this->add_prefix( $url, $script );
				},
				$script
			);
		}
		$out = preg_replace_callback(
			'~<(a|area|form|link|meta)\b(?:[^>"\']|"[^"]*"|\'[^\']*\')*>~i',
			function ( $m ) use ( $script ) {
				$tag  = $m[0];
				$name = strtolower( $m[1] );
				// Feed links in <head>: point to the feed in the same script (/lat/feed/).
				if ( 'link' === $name && NWP_Pismo_Settings::get( 'feeds' ) && preg_match( '~\stype\s*=\s*["\']application/(rss|atom)\+xml~i', $tag ) ) {
					return preg_replace_callback(
						'~(\shref\s*=\s*)(["\'])(.*?)\2~is',
						function ( $a ) use ( $script ) {
							return $a[1] . $a[2] . $this->add_prefix( $a[3], $script, true ) . $a[2];
						},
						$tag,
						1
					);
				}
				if ( preg_match( '~\s(hreflang|data-nwp-pismo-switch|data-nwp-pismo-no-prefix|download)\b~i', $tag ) || preg_match( '~\srel\s*=\s*["\']?[^"\'>]*\balternate\b~i', $tag ) ) {
					return $tag;
				}
				// Language switchers of WPML, Polylang, TranslatePress, Weglot, GTranslate.
				if ( preg_match( '~\sclass\s*=\s*["\'][^"\']*(wpml-ls|lang-item|pll-|trp-|weglot|glink|gt_|language-switch|lang-switch)~i', $tag ) ) {
					return $tag;
				}
				if ( preg_match( '~\shref\s*=\s*["\']([^"\']+)["\']~i', $tag, $hm ) && NWP_Pismo_Multilingual::is_alternate_url( $hm[1] ) ) {
					return $tag; // The same page in another language.
				}
				if ( 'link' === $name ) {
					if ( ! preg_match( '~\srel\s*=\s*["\']?(canonical|next|prev|home)\b~i', $tag ) ) {
						return $tag;
					}
					$attr = 'href';
				} elseif ( 'meta' === $name ) {
					if ( ! preg_match( '~\sproperty\s*=\s*["\']?og:url\b~i', $tag ) ) {
						return $tag;
					}
					$attr = 'content';
				} elseif ( 'form' === $name ) {
					if ( preg_match( '~\smethod\s*=\s*["\']?post\b~i', $tag ) ) {
						// A POST to a page of the site (add to cart, login on My account, a form on the page itself)
						// stays in the visitor's script; handlers with their own URL (wp-comments-post.php,
						// admin-post.php, any .php file, wc-ajax, REST) are left alone.
						if ( ! preg_match( '~\saction\s*=\s*["\']([^"\']+)["\']~i', $tag, $am ) || preg_match( '~\.php(\?|#|$)~i', $am[1] ) ) {
							return $tag;
						}
					}
					$attr = 'action';
				} else {
					$attr = 'href';
				}
				return preg_replace_callback(
					'~(\s' . $attr . '\s*=\s*)(["\'])(.*?)\2~is',
					function ( $a ) use ( $script ) {
						return $a[1] . $a[2] . $this->add_prefix( $a[3], $script ) . $a[2];
					},
					$tag,
					1
				);
			},
			$html
		);
		return null === $out ? $html : $out; // A PCRE limit on a huge tag: links stay as they are.
	}

	/* ------------------------------------------------------------------
	 * AJAX / WooCommerce fragments
	 * ------------------------------------------------------------------ */

	/**
	 * Links in the AJAX answer being processed get the script prefix.
	 *
	 * @var bool
	 */
	protected $ajax_prefix = false;

	/**
	 * Start buffering an admin-ajax response coming from the public site.
	 */
	protected function maybe_buffer_ajax() {
		if ( ! NWP_Pismo_Settings::get( 'ajax' ) || ! $this->p->needs_conversion() ) {
			return;
		}
		$ref = NWP_Pismo::referer();
		if ( $ref && ( false !== strpos( $ref, '/wp-admin/' ) || NWP_Pismo_Multilingual::in_editor( $ref ) || '' !== NWP_Pismo_Multilingual::foreign_code_in_path( (string) wp_parse_url( $ref, PHP_URL_PATH ) ) ) ) {
			return; // Dashboard, a page builder (Bricks, Oxygen, Divi …) or a page in another language.
		}
		/**
		 * Filters whether an admin-ajax action is transliterated.
		 *
		 * @param bool   $convert Convert.
		 * @param string $action  AJAX action.
		 */
		$action = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! apply_filters( 'nwp_pismo_convert_ajax', true, $action ) || 0 === strpos( $action, 'heartbeat' ) ) {
			return;
		}
		$this->open_ajax_buffer();
	}

	/**
	 * WooCommerce "wc-ajax" endpoints (cart fragments, checkout review ...).
	 */
	public function maybe_buffer_wc_ajax() {
		if ( ! isset( $_GET['wc-ajax'] ) || ! NWP_Pismo_Settings::get( 'ajax' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		$ref = NWP_Pismo::referer();
		if ( $ref && ( NWP_Pismo_Multilingual::in_editor( $ref ) || '' !== NWP_Pismo_Multilingual::foreign_code_in_path( (string) wp_parse_url( $ref, PHP_URL_PATH ) ) ) ) {
			return; // Cart on a page in another language or inside a page builder.
		}
		$c = NWP_Pismo::background_script();
		if ( $c ) {
			$this->p->script = $c;
		}
		if ( $this->p->needs_conversion() ) {
			$this->open_ajax_buffer();
		}
	}

	/**
	 * Level of the buffer that collects the AJAX answer (0: none).
	 *
	 * @var int
	 */
	protected $ajax_level = 0;

	/**
	 * Collect the AJAX answer and convert it when the buffer is flushed. AJAX handlers end the request
	 * themselves (wp_die(), wp_send_json()), so the buffer is closed on "shutdown".
	 */
	protected function open_ajax_buffer() {
		if ( $this->ajax_level || ! ob_start( array( $this, 'process_ajax' ) ) ) {
			return;
		}
		$this->ajax_level = ob_get_level();
		add_action( 'shutdown', array( $this, 'close_ajax_buffer' ), 0 );
	}

	/**
	 * Close the AJAX buffer. When another plugin opened a buffer later and left it open (WooCommerce
	 * does on every admin-ajax request), that buffer is not touched: WordPress flushes the buffers in
	 * order right after this (wp_ob_end_flush_all()), and the answer passes through this one then.
	 */
	public function close_ajax_buffer() {
		$level            = $this->ajax_level;
		$this->ajax_level = 0;
		if ( $level && ob_get_level() === $level ) {
			ob_end_flush();
		}
	}

	/**
	 * Is the response text (HTML, JSON, plain text, XML) – not a file?
	 *
	 * @return bool
	 */
	protected static function response_is_text() {
		$type = '';
		foreach ( headers_list() as $h ) {
			if ( 0 === stripos( $h, 'content-disposition:' ) && false !== stripos( $h, 'attachment' ) ) {
				return false; // A download (CSV, PDF …).
			}
			if ( 0 === stripos( $h, 'content-type:' ) ) {
				$type = $h;
			}
		}
		return '' === $type || (bool) preg_match( '~(text/(html|plain|xml)|json|javascript|xml)~i', $type );
	}

	/**
	 * WooCommerce API request (payment gateway callbacks: ?wc-api=… or /wc-api/…).
	 *
	 * @return bool
	 */
	public static function is_wc_api_request() {
		if ( isset( $_GET['wc-api'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return true;
		}
		$uri = NWP_Pismo::request_uri();
		return (bool) preg_match( '~/wc-api/~i', (string) wp_parse_url( $uri, PHP_URL_PATH ) );
	}

	/**
	 * Buffer callback for AJAX responses (JSON or HTML).
	 *
	 * @param string $out Output.
	 * @return string
	 */
	public function process_ajax( $out ) {
		$this->ajax_prefix = false;
		if ( '' === $out || ! NWP_Pismo_Multilingual::is_serbian() ) {
			return $out;
		}
		// Files (PDF invoices, exports, images) are sent as they are.
		if ( 0 === strncmp( $out, '%PDF-', 5 ) || ! self::response_is_text() ) {
			return $out;
		}
		try {
			$script = $this->p->script;
			// Links in the answer lead to the same script (/lat/…), e.g. profiles in a member
			// directory, products in "load more", results of a live search.
			$this->ajax_prefix = ( 'prefix' === NWP_Pismo_Settings::get( 'mode' ) && NWP_Pismo_Settings::get( 'default_script' ) !== $script );
			$trimmed           = ltrim( $out );
			if ( '' !== $trimmed && ( '{' === $trimmed[0] || '[' === $trimmed[0] ) ) {
				// Objects stay objects ({} must not become []), 1.0 stays 1.0, big ids stay exact.
				$data = json_decode( $out, false, 512, JSON_BIGINT_AS_STRING );
				if ( null !== $data ) {
					$data = $this->convert_json( $data, $script );
					$enc  = wp_json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION );
					return false === $enc ? $out : $enc;
				}
				return $out;
			}
			if ( false !== strpos( $out, '<' ) ) {
				$out = $this->p->html( $script )->convert( $out );
				return $this->ajax_prefix ? $this->rewrite_links( $out ) : $out;
			}
			return 'lat' === $script ? NWP_Pismo_Transliterator::to_latin( $out ) : $out;
		} catch ( \Throwable $e ) {
			NWP_Pismo::failed( $e );
			return $out;
		}
	}

	/**
	 * Convert string values of decoded JSON.
	 *
	 * @param mixed  $data   Data.
	 * @param string $script Script.
	 * @return mixed
	 */
	protected function convert_json( $data, $script ) {
		if ( is_array( $data ) ) {
			foreach ( $data as $k => $v ) {
				$data[ $k ] = $this->convert_json( $v, $script );
			}
			return $data;
		}
		if ( is_object( $data ) ) {
			foreach ( get_object_vars( $data ) as $k => $v ) {
				$data->$k = $this->convert_json( $v, $script );
			}
			return $data;
		}
		if ( ! is_string( $data ) || '' === $data ) {
			return $data;
		}
		// An address (link, e-mail) is never transliterated: /услуге/ must keep working.
		if ( preg_match( '~^(?:https?:)?//[^\s]+$|^/[^\s<]*$|^[^\s@<]+@[^\s@<]+\.[^\s@<]+$~u', $data ) ) {
			return ( $this->ajax_prefix && preg_match( '~^https?://~i', $data ) ) ? $this->add_prefix( $data, $script ) : $data;
		}
		if ( false !== strpos( $data, '<' ) ) {
			$data = $this->p->html( $script )->convert( $data );
			return $this->ajax_prefix ? $this->rewrite_links( $data ) : $data;
		}
		// Plain strings: Latin→Cyrillic only for HTML, to never touch codes like "success".
		return 'lat' === $script ? NWP_Pismo_Transliterator::to_latin( $data ) : $data;
	}

	/* ------------------------------------------------------------------
	 * Head, assets, SEO
	 * ------------------------------------------------------------------ */

	/**
	 * Hreflang alternates, cookie with the visitor's script and "remember my choice".
	 */
	public function head() {
		$script  = $this->p->script;
		$default = NWP_Pismo_Settings::get( 'default_script' );
		$clean   = $this->current_clean_url();
		$prefix  = ( 'prefix' === NWP_Pismo_Settings::get( 'mode' ) );

		if ( NWP_Pismo_Multilingual::in_editor() ) {
			return; // Page builders: no script alternates, no switching.
		}
		if ( ! NWP_Pismo_Multilingual::is_serbian() ) {
			$this->foreign_head();
			return;
		}
		$multilingual = ( '' !== NWP_Pismo_Multilingual::plugin() );

		if ( $prefix && NWP_Pismo_Settings::get( 'hreflang' ) && ! is_404() && ! is_search() && ! is_preview() ) {
			$codes = array(
				'cir' => 'sr-Cyrl',
				'lat' => 'sr-Latn',
			);
			foreach ( array( 'cir', 'lat' ) as $s ) {
				printf( '<link rel="alternate" hreflang="%s" href="%s" />' . "\n", esc_attr( $codes[ $s ] ), esc_url( $this->url_for( $s, $clean ) ) );
			}
			if ( ! $multilingual ) {
				// With WPML / Polylang / TranslatePress the language plugin outputs x-default itself.
				printf( '<link rel="alternate" hreflang="x-default" href="%s" />' . "\n", esc_url( $this->url_for( $default, $clean ) ) );
			}
		}

		// Remember the script (for AJAX and for returning visitors). Works with full-page caches.
		// A returning visitor who opens the normal address is taken to the script read last time;
		// an address that names the script (/lat/…) is never redirected.
		$remember = $prefix && NWP_Pismo_Settings::get( 'remember' ) && ! is_preview();
		$urls     = array(
			'cir' => $this->url_for( 'cir', $clean ),
			'lat' => $this->url_for( 'lat', $clean ),
		);
		// First visit (no cookie yet): optionally pick the script from the browser language
		// (sr-Latn, hr, bs, cnr and foreign languages → Latin; sr-Cyrl, ru, mk, bg, uk → Cyrillic; plain "sr" → default).
		$auto = $prefix && NWP_Pismo_Settings::get( 'auto_script' ) && ! is_preview();
		$js   = sprintf(
			'(function(){var n=%1$s,c=%2$s,r=%3$s,u=%4$s,f=%6$s,a=%7$s,P=%8$s,D=%9$s,k=%10$s,d=%11$s,S=%12$s;if(window.name==="nwp-pismo-fontcheck")return;try{var m=document.cookie.match(new RegExp("(?:^|; )"+n+"=(lat|cir)"));' .
			'var q=/[?&]%5$s=/.test(location.search),b=/bot|crawl|spider|slurp|lighthouse|preview/i.test(navigator.userAgent);' .
			'var ref=document.referrer,same=false;try{var R=new URL(ref);same=R.host===location.host&&(S?R.pathname.toLowerCase().indexOf(S)===0:!f.some(function(p){return R.pathname.toLowerCase().indexOf(p)===0;}));}catch(e){}' .
			'var t=null;if(m){if(r)t=m[1];}else if(a&&!same){var L=(navigator.languages&&navigator.languages.length?navigator.languages:[navigator.language||""]);' .
			'for(var i=0;i<L.length&&!t;i++){var l=String(L[i]).toLowerCase();if(/^sr-latn|^(hr|bs|sh|cnr|sl)\b|^me\b/.test(l))t="lat";else if(/^sr-cyrl|^(ru|mk|bg|uk|be)\b/.test(l))t="cir";else if(/^sr\b/.test(l))break;else if(i===0)t="lat";}}' .
			'if(D&&t&&t!==c&&u[t]&&!q&&!b&&!same){document.cookie=n+"="+t+k;location.replace(u[t]+location.hash);return;}' .
			// The cookie is a choice: written only once the visitor reads the other script (a /lat/ page)
			// or changes back, never for a visitor who stays in the default script. In cookie mode only
			// the server writes it (the switcher), so a page shown without it never overwrites a choice.
			'if(P&&(m?m[1]!==c:c!==d))document.cookie=n+"="+c+k;}catch(e){}})();',
			wp_json_encode( NWP_Pismo::COOKIE, JSON_HEX_TAG | JSON_HEX_AMP ),
			wp_json_encode( $script, JSON_HEX_TAG | JSON_HEX_AMP ),
			$remember ? 'true' : 'false',
			wp_json_encode( $urls, JSON_HEX_TAG | JSON_HEX_AMP ),
			NWP_Pismo::QUERY_ARG,
			// Coming back from another language of the same site counts as a new visit (remember the script).
			wp_json_encode( $multilingual ? NWP_Pismo_Multilingual::foreign_prefix_hints() : array(), JSON_HEX_TAG | JSON_HEX_AMP ),
			$auto ? 'true' : 'false',
			$prefix ? 'true' : 'false',
			// Only the normal address follows the remembered choice; an address with the script prefix
			// (/lat/… from Google, a shared link or a bookmark) always opens in the script it names.
			( ! $prefix || ! $this->p->prefixed ) ? 'true' : 'false',
			// The cookie as the server writes it (path, domain, Secure), so there is only one.
			wp_json_encode( NWP_Pismo::cookie_attributes(), JSON_HEX_TAG | JSON_HEX_AMP ),
			wp_json_encode( $default, JSON_HEX_TAG | JSON_HEX_AMP ),
			// Serbian under its own prefix (/sr/ on an English site): only pages under it are Serbian.
			wp_json_encode( strtolower( NWP_Pismo_Multilingual::serbian_prefix() ), JSON_HEX_TAG | JSON_HEX_AMP )
		);
		// Must run immediately: never delayed, deferred, combined or moved by optimization plugins
		// (LiteSpeed, WP Rocket, Autoptimize, WP-Optimize, Cloudflare Rocket Loader, SiteGround, Jetpack Boost).
		wp_print_inline_script_tag(
			$js,
			array(
				'id'                      => 'nwp-pismo-remember',
				'data-no-optimize'        => '1',
				'data-no-defer'           => '1',
				'data-no-minify'          => '1',
				'data-noptimize'          => '1',
				'data-cfasync'            => 'false',
				'data-pagespeed-no-defer' => true,
				'nowprocket'              => true,
				'data-jetpack-boost'      => 'ignore',
				'data-wpo-exclude'        => '1',
			)
		);
	}

	/**
	 * Styles and scripts.
	 */
	public function assets() {
		wp_register_style( 'nwp-pismo-front', false, array(), NWP_PISMO_VERSION );
		wp_register_script( 'nwp-pismo-front', NWP_Pismo::asset( 'js/front.js' ), array(), NWP_PISMO_VERSION, true );
		if ( $this->p->ignored || ! NWP_Pismo_Multilingual::is_serbian() ) {
			return; // A page in another language has no switcher: no style and no script of the plugin on it.
		}
		wp_enqueue_style( 'nwp-pismo-front' );
		wp_add_inline_style( 'nwp-pismo-front', self::css() );

		// Text added later by scripts (pop-ups, filters, "load more", chats) is transliterated in the browser.
		if ( NWP_Pismo_Settings::get( 'dynamic' ) && $this->p->needs_conversion() && NWP_Pismo_Multilingual::is_serbian() ) {
			$cfg = array(
				'script'    => $this->p->script,
				'url'       => esc_url_raw( rest_url( NWP_Pismo::REST_NS . '/live' ) ),
				'max'       => 50,
				'maxLength' => 1000,
				'skip'      => NWP_Pismo_Transliterator::parse_list( NWP_Pismo_Settings::get( 'skip_classes' ) ),
			);
			// Latin dinar symbol for prices added by scripts (mini cart, filters) – see currency_symbol().
			if ( 'lat' === $this->p->script && function_exists( 'get_woocommerce_currency_symbol' ) ) {
				$rsd = html_entity_decode( (string) get_woocommerce_currency_symbol( 'RSD' ), ENT_QUOTES, 'UTF-8' );
				if ( '' !== $rsd && ! NWP_Pismo_Transliterator::has_cyrillic( $rsd ) ) {
					$cfg['rsd'] = $rsd;
				}
			}
			wp_enqueue_script( 'nwp-pismo-front' );
			wp_add_inline_script( 'nwp-pismo-front', 'window.nwpPismoLive=' . wp_json_encode( $cfg, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );
		}
	}

	/**
	 * Switcher CSS.
	 *
	 * @return string
	 */
	public static function css() {
		return '.nwp-pismo-switcher{display:inline-flex;align-items:center;gap:.4em;flex-wrap:wrap;line-height:1.2}'
			. '.nwp-pismo-switcher a{text-decoration:none;opacity:.7}.nwp-pismo-switcher a:hover,.nwp-pismo-switcher a:focus{opacity:1;text-decoration:underline}'
			. '.nwp-pismo-switcher a.nwp-pismo-active{opacity:1;font-weight:700;pointer-events:none}'
			. '.nwp-pismo-switcher .nwp-pismo-sep{opacity:.4}'
			. '.nwp-pismo-switcher select{max-width:100%}'
			// A link of the switcher is easy to tap (at least 24 px high) without taking more room.
			. '.nwp-pismo-switcher:not(.nwp-pismo-style-pill) a{display:inline-block;padding:.45em .25em;margin:-.45em -.25em}'
			// The shortcode is a block of its own only in the content of a page; in a row, a header or a
			// sentence it stays where it was written, as if it had no wrapper.
			. '.nwp-pismo-switcher-wrap.is-shortcode{display:contents}'
			. ':where(.entry-content,.wp-block-post-content,.is-layout-constrained,.is-layout-flow)>.nwp-pismo-switcher-wrap.is-shortcode{display:block;margin-block:1em}'
			. '.nwp-pismo-style-pill{border:1px solid currentColor;border-radius:999px;padding:2px;gap:0}'
			. '.nwp-pismo-style-pill a{padding:.25em .8em;border-radius:999px}.nwp-pismo-style-pill a.nwp-pismo-active{background:currentColor}'
			. '.nwp-pismo-style-pill a.nwp-pismo-active span{color:var(--nwp-pismo-bg,Canvas)}'
			. self::floating_css();
	}

	/**
	 * Floating switcher CSS from settings.
	 *
	 * @return string
	 */
	protected static function floating_css() {
		if ( 'none' === NWP_Pismo_Settings::get( 'floating' ) ) {
			return '';
		}
		$s      = NWP_Pismo_Settings::all();
		$col    = NWP_Pismo_Switcher::floating_colors();
		$offset = absint( $s['floating_offset'] );
		$bottom = $s['floating_bottom'];
		$bottom = '' === (string) $bottom || null === $bottom ? $offset : absint( $bottom );
		$mobile = $s['floating_bottom_mobile'];
		$mobile = '' === (string) $mobile || null === $mobile ? $bottom : absint( $mobile );
		// Everything is a custom property, so a theme or another plugin can change it with one line of
		// CSS (e.g. .nwp-pismo-floating{--nwp-pismo-bg:#000}); --nwp-pismo-lift is set by the script that keeps
		// the switcher above bottom bars. Without its own accent the chosen script uses the text color.
		$css = '.nwp-pismo-floating{--nwp-pismo-bg:' . $col['bg'] . ';--nwp-pismo-fg:' . $col['color']
			. ';--nwp-pismo-accent:' . ( '' !== $col['accent'] ? $col['accent'] : 'var(--nwp-pismo-fg)' )
			. ';--nwp-pismo-accent-fg:' . ( '' !== $col['accent'] ? $col['accent_text'] : 'var(--nwp-pismo-bg)' )
			// --nwp-pismo-side and --nwp-pismo-bottom (on the page or any parent) move the switcher.
			. ';--nwp-pismo-at-side:var(--nwp-pismo-side,' . $offset . 'px);--nwp-pismo-at-bottom:var(--nwp-pismo-bottom,' . $bottom . 'px);--nwp-pismo-radius:999px;--nwp-pismo-shadow:none'
			// The size of the text is the theme's; the frame is the text color, faint.
			. ';--nwp-pismo-fs:.875rem;--nwp-pismo-pad:.5em 1em;--nwp-pismo-pill-pad:3px'
			. ';position:fixed;bottom:calc(var(--nwp-pismo-at-bottom) + var(--nwp-pismo-lift,0px));z-index:99990;margin:0;background:var(--nwp-pismo-bg);color:var(--nwp-pismo-fg);border:1px solid color-mix(in srgb,currentColor 25%,transparent);border-radius:var(--nwp-pismo-radius);box-shadow:var(--nwp-pismo-shadow);padding:var(--nwp-pismo-pad);font-size:var(--nwp-pismo-fs);line-height:1.2;transition:bottom .2s ease,opacity .2s ease}'
			// On the floating switcher every script is in full color (it stands on its own background):
			// the chosen one is told by its weight and the accent.
			. '.nwp-pismo-floating a,.nwp-pismo-floating a:visited{color:inherit;opacity:1}'
			. '.nwp-pismo-floating a:focus-visible{outline:2px solid currentColor;outline-offset:2px;text-decoration:none;opacity:1}'
			// Pill buttons: the floating switcher itself is the pill (no second frame inside it).
			. '.nwp-pismo-floating.nwp-pismo-floating-pill{padding:var(--nwp-pismo-pill-pad)}'
			. '.nwp-pismo-floating .nwp-pismo-style-pill{border:0;padding:0;border-radius:inherit}'
			. '.nwp-pismo-floating .nwp-pismo-style-pill a{padding:.45em .95em;border-radius:999px}'
			. '.nwp-pismo-floating .nwp-pismo-style-pill a:hover{text-decoration:none;opacity:1}'
			. '.nwp-pismo-floating .nwp-pismo-style-pill a.nwp-pismo-active{background:var(--nwp-pismo-accent)}'
			. '.nwp-pismo-floating .nwp-pismo-style-pill a.nwp-pismo-active span{color:var(--nwp-pismo-accent-fg)}'
			. '.nwp-pismo-floating-links a.nwp-pismo-active{color:var(--nwp-pismo-accent)}'
			. '.nwp-pismo-floating-left{left:var(--nwp-pismo-at-side)}.nwp-pismo-floating-right{right:var(--nwp-pismo-at-side)}'
			. '.nwp-pismo-floating-middle{bottom:auto;top:50%;transform:translateY(-50%)}'
			. ( $mobile !== $bottom ? '@media (max-width:767px){.nwp-pismo-floating{--nwp-pismo-at-bottom:var(--nwp-pismo-bottom,' . $mobile . 'px)}}' : '' )
			. '@media (prefers-reduced-motion:reduce){.nwp-pismo-floating{transition:none}}';
		// Cart and checkout: smaller, half transparent until touched, and the page gets room below
		// its last button so the switcher never covers "Place order" / "Pay".
		$css .= '.nwp-pismo-floating-shop{--nwp-pismo-fs:.8125rem;--nwp-pismo-pad:.4em .85em;opacity:.72}.nwp-pismo-floating-shop:hover,.nwp-pismo-floating-shop:focus-within{opacity:1}'
			. 'body.nwp-pismo-shop-step{padding-bottom:' . ( max( $bottom, $mobile ) + 52 ) . 'px}'
			. '@media print{.nwp-pismo-floating{display:none}}';
		$hide = $s['floating_hide'];
		if ( 'mobile' === $hide ) {
			$css .= '@media (max-width:767px){.nwp-pismo-floating{display:none}}';
		} elseif ( 'desktop' === $hide ) {
			$css .= '@media (min-width:768px){.nwp-pismo-floating{display:none}}';
		}
		return $css;
	}

	/**
	 * <html lang="sr-Latn">.
	 *
	 * @param string $output Attributes.
	 * @return string
	 */
	public function language_attributes( $output ) {
		if ( ! NWP_Pismo_Settings::get( 'html_lang' ) || ! NWP_Pismo_Multilingual::is_serbian() ) {
			return $output;
		}
		$lang = ( 'lat' === $this->p->script ) ? 'sr-Latn' : 'sr-Cyrl';
		if ( preg_match( '~lang="[^"]*"~', $output ) ) {
			return preg_replace( '~lang="[^"]*"~', 'lang="' . $lang . '"', $output );
		}
		return trim( $output . ' lang="' . $lang . '"' );
	}

	/**
	 * <language> of a feed: the script of the feed, as <html lang> (sr-Latn on /lat/feed/).
	 *
	 * @param string $value Value.
	 * @param string $show  What is asked.
	 * @return string
	 */
	public function feed_language( $value, $show = '' ) {
		if ( 'language' !== $show || ! NWP_Pismo_Settings::get( 'html_lang' ) || ! NWP_Pismo_Multilingual::is_serbian() ) {
			return $value;
		}
		return 'lat' === $this->p->script ? 'sr-Latn' : 'sr-Cyrl';
	}

	/**
	 * Body class.
	 *
	 * @param string[] $classes Classes.
	 * @return string[]
	 */
	public function body_class( $classes ) {
		if ( ! $this->p->ignored && NWP_Pismo_Multilingual::is_serbian() ) {
			$classes[] = 'nwp-pismo-' . $this->p->script; // Only Serbian pages have a script.
		}
		return $classes;
	}

	/**
	 * Head of a page in another language. Where every page also has a Serbian translation
	 * (TranslatePress, Weglot) it names both Serbian addresses, as they name it.
	 */
	public function foreign_head() {
		if ( 'prefix' !== NWP_Pismo_Settings::get( 'mode' ) || ! NWP_Pismo_Settings::get( 'hreflang' ) || ! NWP_Pismo_Multilingual::rewrites_links() || NWP_Pismo_Settings::single_script() ) {
			return;
		}
		if ( NWP_Pismo_Multilingual::is_serbian() || ! NWP_Pismo_Multilingual::serbian_is_published() || NWP_Pismo_Multilingual::in_editor() || is_404() || is_search() || is_preview() ) {
			return;
		}
		$clean   = $this->current_clean_url();
		$serbian = NWP_Pismo_Multilingual::serbian_url( $clean );
		if ( $serbian !== $clean ) {
			printf( '<link rel="alternate" hreflang="sr-Cyrl" href="%s" />' . "\n", esc_url( $this->url_for( 'cir', $serbian ) ) );
			printf( '<link rel="alternate" hreflang="sr-Latn" href="%s" />' . "\n", esc_url( $this->url_for( 'lat', $serbian ) ) );
		}
	}

	/**
	 * Switcher HTML (kept here for themes and the widget that call it on the frontend object).
	 *
	 * @param array $args See NWP_Pismo_Switcher::switcher().
	 * @return string
	 */
	public function switcher( $args = array() ) {
		return $this->ui->switcher( $args );
	}

	/**
	 * Link of the switcher for a script.
	 *
	 * @param string $script Script.
	 * @param string $clean  Current clean URL.
	 * @return string
	 */
	public function switch_url( $script, $clean ) {
		return $this->ui->switch_url( $script, $clean );
	}

	/* ------------------------------------------------------------------
	 * Admin bar & search
	 * ------------------------------------------------------------------ */

	/**
	 * "View in Latin / Cyrillic" in the admin bar on the public site.
	 *
	 * @param WP_Admin_Bar $bar Admin bar.
	 */
	public function admin_bar( $bar ) {
		if ( ! NWP_Pismo_Settings::get( 'admin_bar' ) || is_admin() || ! is_object( $bar ) || ! NWP_Pismo_Multilingual::is_serbian() ) {
			return;
		}
		$other = NWP_Pismo::other( $this->p->script );
		$bar->add_node(
			array(
				'id'    => 'nwp-pismo-switch',
				'title' => '<span class="ab-icon dashicons dashicons-translation" aria-hidden="true"></span><span class="ab-label nwp-pismo-skip">' . esc_html( NWP_Pismo_Settings::get( 'label_' . $other ) ) . '</span>',
				'href'  => $this->url_for( $other ),
				'meta'  => array(
					'class' => 'nwp-pismo-skip',
					'title' => esc_attr__( 'Switch script', 'nikolic-serbian-cyrillic-latin' ),
					'rel'   => 'alternate',
					'lang'  => 'lat' === $other ? 'sr-Latn' : 'sr-Cyrl',
				),
			)
		);
	}

	/**
	 * Make search find content in both scripts: "trening" also finds "тренинг".
	 *
	 * @param string   $search Search SQL.
	 * @param WP_Query $query  Query.
	 * @return string
	 */
	public function search_both_scripts( $search, $query ) {
		if ( '' === $search || ! $query->is_search() || ( is_admin() && ! wp_doing_ajax() ) ) {
			return $search;
		}
		global $wpdb;
		$sql = $wpdb->remove_placeholder_escape( $search );
		$tr  = $this->p->transliterator();
		$new = preg_replace_callback(
			"/\\(([\\w.`]+)\\s+(NOT\\s+)?LIKE\\s+'((?:[^'\\\\]|\\\\.)*)'\\)/",
			static function ( $m ) use ( $tr, $wpdb ) {
				$col = $m[1];
				$not = trim( $m[2] );
				$val = stripslashes( $m[3] );
				// Keep the LIKE wildcards out of the transliteration ("%s…" would look like a placeholder).
				$core = trim( $val, '%' );
				$pre  = substr( $val, 0, strlen( $val ) - strlen( ltrim( $val, '%' ) ) );
				$post = substr( $val, strlen( rtrim( $val, '%' ) ) );
				$alt  = $pre . ( NWP_Pismo_Transliterator::has_cyrillic( $core ) ? NWP_Pismo_Transliterator::to_latin( $core ) : $tr->convert( $core, 'cir' ) ) . $post;
				if ( $alt === $val ) {
					return $m[0];
				}
				$alt = esc_sql( $alt );
				if ( $not ) {
					return "({$col} NOT LIKE '{$m[3]}' AND {$col} NOT LIKE '{$alt}')";
				}
				return "(({$col} LIKE '{$m[3]}') OR ({$col} LIKE '{$alt}'))";
			},
			$sql
		);
		return ( null === $new ) ? $search : $wpdb->add_placeholder_escape( $new );
	}
}
