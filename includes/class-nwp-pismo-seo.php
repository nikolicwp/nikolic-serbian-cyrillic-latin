<?php
/**
 * SEO: sitemap of the second script with hreflang alternates, robots.txt entry,
 * Yoast SEO sitemap index entry, and RSS feeds in both scripts (/lat/feed/).
 *
 * @package NWP_Pismo
 */

defined( 'ABSPATH' ) || exit;

/**
 * SEO.
 */
class NWP_Pismo_SEO {

	const PER_PAGE = 2000;

	/**
	 * Plugin.
	 *
	 * @var NWP_Pismo
	 */
	protected $p;

	/**
	 * Constructor.
	 *
	 * @param NWP_Pismo $plugin Plugin.
	 */
	public function __construct( NWP_Pismo $plugin ) {
		$this->p = $plugin;
		if ( ! self::enabled() ) {
			return;
		}
		add_action( 'init', array( $this, 'maybe_output_sitemap' ), 99 );
		add_action( 'save_post', array( __CLASS__, 'forget_sitemap' ) );
		add_action( 'deleted_post', array( __CLASS__, 'forget_sitemap' ) );
		add_action( 'created_term', array( __CLASS__, 'forget_sitemap' ) );
		add_action( 'edited_term', array( __CLASS__, 'forget_sitemap' ) );
		add_action( 'delete_term', array( __CLASS__, 'forget_sitemap' ) );
		add_action( 'update_option_' . NWP_Pismo_Settings::OPTION, array( __CLASS__, 'forget_sitemap' ) );
		add_filter( 'robots_txt', array( $this, 'robots_txt' ), 20, 2 );
		add_filter( 'wpseo_sitemap_index', array( $this, 'yoast_index' ) );
		add_filter( 'rank_math/sitemap/index', array( $this, 'yoast_index' ) );
	}

	/**
	 * Is the sitemap active? (Prefix mode only: in cookie mode both scripts share one URL.)
	 *
	 * @return bool
	 */
	public static function enabled() {
		return NWP_Pismo_Settings::get( 'sitemap' ) && 'prefix' === NWP_Pismo_Settings::get( 'mode' );
	}

	/**
	 * Sitemap URL.
	 *
	 * @param int $page Page (0 = index / single file).
	 * @return string
	 */
	public static function url( $page = 0 ) {
		return home_url( $page ? '/nwp-pismo-sitemap-' . (int) $page . '.xml' : '/nwp-pismo-sitemap.xml' );
	}

	/**
	 * Post types in the sitemap.
	 *
	 * @return string[]
	 */
	protected static function post_types() {
		$types = get_post_types( array( 'public' => true ), 'names' );
		unset( $types['attachment'] );
		/**
		 * Filters post types listed in the sitemap of the plugin.
		 *
		 * @param string[] $types Post types.
		 */
		return array_values( apply_filters( 'nwp_pismo_sitemap_post_types', $types ) );
	}

	/**
	 * Drop the cached sitemap pages (content or settings changed).
	 */
	public static function forget_sitemap( $id = 0 ) {
		global $wpdb;
		if ( $id && 'save_post' === current_action() && ( wp_is_post_revision( $id ) || wp_is_post_autosave( $id ) || 'auto-draft' === get_post_status( $id ) ) ) {
			return; // Autosaves, revisions and auto-drafts do not change the sitemap.
		}
		$pages = (int) get_transient( 'nwp_pismo_sitemap_pages' );
		$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\_transient\_nwp\_pismo\_sitemap\_%' OR option_name LIKE '\_transient\_timeout\_nwp\_pismo\_sitemap\_%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		if ( wp_using_ext_object_cache() ) {
			$last = max( 20, $pages );
			for ( $i = 0; $i <= $last; $i++ ) {
				delete_transient( 'nwp_pismo_sitemap_' . $i );
			}
			delete_transient( 'nwp_pismo_sitemap_pages' );
		}
	}

	/**
	 * Serve /nwp-pismo-sitemap.xml and /nwp-pismo-sitemap-N.xml.
	 */
	public function maybe_output_sitemap() {
		if ( is_admin() || '' === NWP_Pismo::request_uri() ) {
			return;
		}
		$path = (string) wp_parse_url( NWP_Pismo::request_uri(), PHP_URL_PATH );
		$home = rtrim( NWP_Pismo::home_path(), '/' );
		if ( ! preg_match( '~^' . preg_quote( $home, '~' ) . '/nwp-pismo-sitemap(?:-(\d+))?\.xml$~', $path, $m ) ) {
			return;
		}
		if ( ! NWP_Pismo_Multilingual::content_is_serbian() && ! NWP_Pismo_Multilingual::serbian_is_translation() ) {
			status_header( 404 );
			exit;
		}
		$page = isset( $m[1] ) ? (int) $m[1] : 0;
		// The file is public: a page that the sitemap does not have is answered before anything is
		// built or stored, so asking for page after page costs neither queries nor rows in the database.
		if ( $page > $this->pages() ) {
			status_header( 404 );
			exit;
		}
		// Built once an hour (and again when a post is published or changed): the file is public and
		// crawlers ask for it often.
		$key = 'nwp_pismo_sitemap_' . $page;
		$xml = get_transient( $key );
		if ( false === $xml ) {
			$xml = NWP_Pismo_Multilingual::run_in_serbian(
				function () use ( $page ) {
					return $this->build( $page );
				}
			);
			set_transient( $key, null === $xml ? '' : $xml, HOUR_IN_SECONDS );
		}
		if ( null === $xml || '' === $xml ) {
			status_header( 404 );
			exit;
		}
		status_header( 200 );
		header( 'Content-Type: application/xml; charset=UTF-8' );
		header( 'X-Robots-Tag: noindex, follow', true );
		echo $xml; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built with esc_url / esc_xml below.
		exit;
	}

	/**
	 * All published post IDs of Serbian content.
	 *
	 * @return int[]
	 */
	protected function post_ids() {
		$q = new WP_Query(
			NWP_Pismo_Multilingual::query_args(
				array(
					'post_type'              => self::post_types(),
					'post_status'            => 'publish',
					'posts_per_page'         => 50000, // phpcs:ignore WordPress.WP.PostsPerPage.posts_per_page_posts_per_page -- the most a sitemap may list; only ids are read.
					'fields'                 => 'ids',
					'orderby'                => 'modified',
					'order'                  => 'DESC',
					'has_password'           => false,
					'no_found_rows'          => true,
					'update_post_meta_cache' => false,
					'update_post_term_cache' => false,
				)
			)
		);
		return array_map( 'intval', $q->posts );
	}

	/**
	 * Public taxonomies (category, tag, product categories …) whose archives go into the sitemap.
	 *
	 * @return string[]
	 */
	protected static function taxonomies() {
		$tax = get_taxonomies(
			array(
				'public'             => true,
				'publicly_queryable' => true,
			),
			'names'
		);
		unset( $tax['post_format'] );
		/**
		 * Filters taxonomies whose term archives are listed in the sitemap of the plugin.
		 *
		 * @param string[] $tax Taxonomies.
		 */
		return array_values( apply_filters( 'nwp_pismo_sitemap_taxonomies', $tax ) );
	}

	/**
	 * Term archives with at least one post, and author archives of users with posts.
	 *
	 * @return array Items: array( 't', term_id, taxonomy ) and array( 'a', user_id ).
	 */
	protected function archive_items() {
		$items = array();
		$tax   = self::taxonomies();
		if ( $tax ) {
			$terms = get_terms(
				array(
					'taxonomy'               => $tax,
					'hide_empty'             => true,
					'number'                 => 20000,
					'update_term_meta_cache' => false,
				)
			);
			if ( is_array( $terms ) ) {
				foreach ( $terms as $term ) {
					$items[] = array( 't', (int) $term->term_id, (string) $term->taxonomy );
				}
			}
		}
		/**
		 * Filters whether author archives are listed in the sitemap of the plugin (true by default).
		 *
		 * @param bool $yes List authors.
		 */
		if ( apply_filters( 'nwp_pismo_sitemap_authors', true ) ) {
			$authors = get_users(
				array(
					'has_published_posts' => array( 'post' ),
					'fields'              => 'ID',
					'number'              => 5000,
				)
			);
			foreach ( (array) $authors as $id ) {
				$items[] = array( 'a', (int) $id );
			}
		}
		return $items;
	}

	/**
	 * How many pages the sitemap has. Counted once an hour (and again when content changes).
	 *
	 * @return int
	 */
	protected function pages() {
		$pages = get_transient( 'nwp_pismo_sitemap_pages' );
		if ( false === $pages ) {
			$pages = NWP_Pismo_Multilingual::run_in_serbian(
				function () {
					return (int) ceil( ( count( $this->post_ids() ) + count( $this->archive_items() ) + 1 ) / self::PER_PAGE ); // + home page.
				}
			);
			set_transient( 'nwp_pismo_sitemap_pages', (int) $pages, HOUR_IN_SECONDS );
		}
		return max( 1, (int) $pages );
	}

	/**
	 * Build a sitemap (or the index when there are more than PER_PAGE URLs).
	 *
	 * @param int $page Page number (0 = first request).
	 * @return string|null
	 */
	public function build( $page ) {
		$ids      = $this->post_ids();
		$archives = $this->archive_items();
		$total    = count( $ids ) + count( $archives ) + 1; // + home page.
		$pages    = (int) ceil( $total / self::PER_PAGE );

		if ( 0 === $page && $pages > 1 ) {
			$out = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
			for ( $i = 1; $i <= $pages; $i++ ) {
				$out .= "\t<sitemap><loc>" . esc_url( self::url( $i ) ) . "</loc></sitemap>\n";
			}
			return $out . "</sitemapindex>\n";
		}
		$page = max( 1, $page );
		if ( $page > $pages ) {
			return null;
		}

		$items = array( 0 ); // 0 = home.
		$items = array_merge( $items, $ids, $archives );
		$slice = array_slice( $items, ( $page - 1 ) * self::PER_PAGE, self::PER_PAGE );
		_prime_post_caches( array_filter( $slice, 'is_int' ), false, false ); // One query for the page, not one per address.

		$fe         = $this->p->frontend;
		$default    = NWP_Pismo_Settings::get( 'default_script' );
		$other      = NWP_Pismo::other( $default );
		$translated = NWP_Pismo_Multilingual::serbian_is_translation();
		$out        = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
			. '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";
		foreach ( $slice as $item ) {
			$mod = '';
			if ( is_array( $item ) ) {
				$url = 't' === $item[0] ? get_term_link( $item[1], $item[2] ) : get_author_posts_url( $item[1] );
				if ( is_wp_error( $url ) ) {
					continue;
				}
			} elseif ( $item ) {
				$url = get_permalink( $item );
				$mod = (string) get_post_modified_time( 'c', true, $item );
			} else {
				$url = NWP_Pismo_Multilingual::serbian_home_url();
			}
			if ( ! $url ) {
				continue;
			}
			// Serbian as a translation of every page (TranslatePress on an English site): /sr/page/.
			$url = NWP_Pismo_Multilingual::serbian_url( $url );
			$alt = $fe->add_prefix( $url, $other, true );
			if ( $alt === $url ) {
				continue;
			}
			$cir = 'cir' === $default ? $url : $alt;
			$lat = 'lat' === $default ? $url : $alt;
			// The Serbian pages of a translated site are in no other sitemap: both scripts are listed.
			foreach ( $translated ? array( $url, $alt ) : array( $alt ) as $loc ) {
				$out .= "\t<url>\n\t\t<loc>" . esc_url( $loc ) . "</loc>\n";
				if ( $mod ) {
					$out .= "\t\t<lastmod>" . esc_html( $mod ) . "</lastmod>\n";
				}
				$out .= "\t\t" . '<xhtml:link rel="alternate" hreflang="sr-Cyrl" href="' . esc_url( $cir ) . '"/>' . "\n";
				$out .= "\t\t" . '<xhtml:link rel="alternate" hreflang="sr-Latn" href="' . esc_url( $lat ) . '"/>' . "\n";
				$out .= "\t</url>\n";
			}
		}
		return $out . "</urlset>\n";
	}

	/**
	 * "Sitemap:" line in robots.txt.
	 *
	 * @param string $output Robots.txt.
	 * @param bool   $is_public Site is public.
	 * @return string
	 */
	public function robots_txt( $output, $is_public ) {
		if ( ! $is_public ) {
			return $output;
		}
		return rtrim( $output ) . "\nSitemap: " . esc_url_raw( self::url() ) . "\n";
	}

	/**
	 * Entry in the Yoast SEO / Rank Math sitemap index.
	 *
	 * @param string $index Extra index XML.
	 * @return string
	 */
	public function yoast_index( $index ) {
		return $index . '<sitemap><loc>' . esc_url( self::url() ) . '</loc><lastmod>' . esc_html( gmdate( 'c' ) ) . "</lastmod></sitemap>\n";
	}

	/* ------------------------------------------------------------------
	 * Structured data (JSON-LD: Yoast SEO, Rank Math, SEOPress, AIOSEO, WooCommerce …)
	 * ------------------------------------------------------------------ */

	/** Schema.org properties that hold human-readable text. */
	const SCHEMA_TEXT = array( 'name', 'alternateName', 'headline', 'alternativeHeadline', 'description', 'disambiguatingDescription', 'abstract', 'caption', 'text', 'articleSection', 'keywords', 'slogan', 'award', 'jobTitle', 'knowsAbout', 'reviewBody', 'category', 'genre', 'about', 'recipeCategory', 'recipeCuisine', 'recipeIngredient', 'recipeYield', 'educationalLevel', 'occupationalCategory', 'streetAddress', 'addressLocality', 'addressRegion', 'areaServed', 'serviceType', 'courseMode', 'color', 'material', 'eventAttendanceMode' );

	/** Schema.org properties that hold a page URL of this site. */
	const SCHEMA_URL = array( 'url', 'item', 'mainEntityOfPage', 'target', 'urlTemplate' );

	/**
	 * Transliterate texts and/or prefix URLs in every JSON-LD block of a page.
	 * Identifiers, types, dates, codes, prices and file URLs are never changed.
	 *
	 * @param string        $html    HTML.
	 * @param callable|null $text_cb Converts a text value (null = leave texts).
	 * @param callable|null $url_cb  Converts a URL value (null = leave URLs).
	 * @param string        $script  Target script ('lat' / 'cir').
	 * @return string
	 */
	public static function json_ld( $html, $text_cb, $url_cb, $script ) {
		$lang = NWP_Pismo_Settings::get( 'html_lang' ) ? ( 'lat' === $script ? 'Latn' : 'Cyrl' ) : '';
		$out  = preg_replace_callback(
			'~(<script\b[^>]*\btype\s*=\s*["\']?application/ld\+json\b[^>]*>)(.*?)(</script>)~is',
			static function ( $m ) use ( $text_cb, $url_cb, $lang ) {
				$raw = trim( $m[2] );
				if ( 0 === strpos( $raw, '<![CDATA[' ) ) {
					return $m[0]; // Rare, leave as is.
				}
				$data = json_decode( $raw );
				if ( null === $data || JSON_ERROR_NONE !== json_last_error() ) {
					return $m[0]; // Invalid JSON: never break it further.
				}
				$changed = false;
				$data    = self::walk_schema( $data, '', '', $text_cb, $url_cb, $lang, $changed );
				if ( ! $changed ) {
					return $m[0];
				}
				$flags = JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_PRESERVE_ZERO_FRACTION;
				if ( false !== strpos( $raw, "\n" ) ) {
					$flags |= JSON_PRETTY_PRINT;
				}
				$json = wp_json_encode( $data, $flags );
				return ( false === $json ) ? $m[0] : $m[1] . $json . $m[3];
			},
			$html
		);
		return ( null === $out ) ? $html : $out;
	}

	/**
	 * Is a JSON-LD "@id" the identifier of a node of this page (not of the whole site)?
	 *
	 * @param string $id Identifier.
	 * @return bool
	 */
	protected static function is_page_node_id( $id ) {
		$hash = strpos( $id, '#' );
		if ( false === $hash ) {
			return true; // The page URL itself (Yoast WebPage).
		}
		$frag = strtolower( substr( $id, $hash + 1 ) );
		return ! preg_match( '~^/?(schema/|website$|organization$|organisation$|logo|person|author|publisher|localbusiness$|place$|brand$)~', $frag );
	}

	/**
	 * Walk a decoded JSON-LD value.
	 *
	 * @param mixed         $v       Value.
	 * @param string        $key     Property name of the value.
	 * @param string        $parent_node  Property name of the enclosing object.
	 * @param callable|null $text_cb Text converter.
	 * @param callable|null $url_cb  URL converter.
	 * @param string        $lang    'Latn' / 'Cyrl' for inLanguage, '' = leave.
	 * @param bool          $changed Set when something changed.
	 * @return mixed
	 */
	protected static function walk_schema( $v, $key, $parent_node, $text_cb, $url_cb, $lang, &$changed ) {
		if ( is_array( $v ) ) {
			foreach ( $v as $i => $item ) {
				$v[ $i ] = self::walk_schema( $item, $key, $parent_node, $text_cb, $url_cb, $lang, $changed );
			}
			return $v;
		}
		if ( is_object( $v ) ) {
			foreach ( get_object_vars( $v ) as $k => $item ) {
				$v->$k = self::walk_schema( $item, (string) $k, $key, $text_cb, $url_cb, $lang, $changed );
			}
			return $v;
		}
		if ( ! is_string( $v ) || '' === $v ) {
			return $v;
		}
		$new = $v;
		if ( $text_cb && in_array( $key, self::SCHEMA_TEXT, true ) && ! preg_match( '~^(https?:)?//~i', $v ) ) {
			$new = call_user_func( $text_cb, $v );
		} elseif ( $text_cb && 'inLanguage' === $key && $lang && preg_match( '~^sr(?:[-_](?:Cyrl|Latn))?([-_][A-Za-z]{2})?$~i', $v, $lm ) ) {
			$new = 'sr-' . $lang . ( isset( $lm[1] ) ? '-' . strtoupper( substr( $lm[1], 1 ) ) : '' );
		} elseif ( $url_cb && ( in_array( $key, self::SCHEMA_URL, true ) || ( '@id' === $key && ( 'item' === $parent_node || self::is_page_node_id( $v ) ) ) ) && preg_match( '~^(https?:)?//~i', $v ) ) {
			// Page-level nodes (WebPage, Article, BreadcrumbList, Product …) get the address of this version;
			// site-level nodes (#website, #organization, logo, people) stay shared by both scripts.
			// Breadcrumbs of Rank Math use "item": { "@id": URL }.
			$new = call_user_func( $url_cb, $v );
		}
		if ( $new !== $v ) {
			$changed = true;
		}
		return $new;
	}

	/* ------------------------------------------------------------------
	 * Feeds
	 * ------------------------------------------------------------------ */

	/**
	 * Transliterate an RSS / Atom feed: titles, descriptions, CDATA content, links.
	 *
	 * @param string   $xml Feed XML.
	 * @param NWP_Pismo $p   Plugin.
	 * @return string
	 */
	public static function convert_feed( $xml, NWP_Pismo $p ) {
		$script = $p->script;
		$html   = $p->html( $script );
		$tr     = $p->transliterator();
		// CDATA blocks hold HTML (content:encoded, description).
		$xml = preg_replace_callback(
			'~<!\[CDATA\[(.*?)\]\]>~s',
			static function ( $m ) use ( $html ) {
				return '<![CDATA[' . $html->convert( $m[1] ) . ']]>';
			},
			$xml
		);
		// Plain text elements.
		$xml = preg_replace_callback(
			'~<(title|description|category|dc:creator|summary|name|subtitle)(\s[^>]*)?>([^<]+)</\1>~',
			static function ( $m ) use ( $tr, $script ) {
				return '<' . $m[1] . $m[2] . '>' . $tr->convert( $m[3], $script ) . '</' . $m[1] . '>';
			},
			$xml
		);
		// Links to the posts and the feed itself.
		if ( $p->prefixed ) {
			$fe  = $p->frontend;
			$xml = preg_replace_callback(
				'~<(link|comments|wfw:commentRss)>([^<]+)</\1>~',
				static function ( $m ) use ( $fe, $script ) {
					return '<' . $m[1] . '>' . $fe->add_prefix( $m[2], $script, true ) . '</' . $m[1] . '>';
				},
				$xml
			);
			$xml = preg_replace_callback(
				'~(<atom:link\b[^>]*\shref=")([^"]+)(")~',
				static function ( $m ) use ( $fe, $script ) {
					return $m[1] . $fe->add_prefix( $m[2], $script, true ) . $m[3];
				},
				$xml
			);
		}
		return $xml;
	}
}
