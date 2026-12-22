<?php
/**
 * Address bases always in Latin: the fixed parts of URLs that WordPress and
 * plugins take from the Serbian translation or from settings – WooCommerce
 * "производ", "категорија-производа", "ознака-производа", the category and
 * tag bases, the slugs of post types and taxonomies registered from
 * translated strings.
 *
 * On a Serbian (Cyrillic) site those come out Cyrillic, and on the Latin
 * version of the site even mixed (/lat/производ/…). The same rule as for
 * page addresses applies: addresses are always Latin. The old Cyrillic
 * addresses keep working and redirect (301) to the Latin ones.
 *
 * @package NWP_Pismo
 */

defined( 'ABSPATH' ) || exit;

class NWP_Pismo_Bases {

	/** Option: old Cyrillic base => Latin base (for redirects). */
	const OPTION = 'nwp_pismo_latin_bases';

	/** Option: flush rewrite rules on the next request. */
	const FLUSH = 'nwp_pismo_flush_rules';

	/** Settings keys of WooCommerce bases. */
	const WC_KEYS = array( 'product_base', 'category_base', 'tag_base', 'attribute_base' );

	/** Option: the owner's decision about existing Cyrillic WooCommerce bases ( state, original ). */
	const WC_CHOICE = 'nwp_pismo_wc_bases';

	/** Known map (loaded once). */
	protected static $map = null;

	/** New pairs found in this request (saved at shutdown). */
	protected static $new = array();

	/**
	 * Hooks. Must run before post types are registered (init 5).
	 */
	public static function init() {
		if ( ! NWP_Pismo_Settings::get( 'latin_bases' ) ) {
			return;
		}
		// Slugs in translations: _x( 'product', 'slug', 'woocommerce' ) → производ → proizvod.
		add_filter( 'gettext_with_context', array( __CLASS__, 'translated_slug' ), 9, 4 );
		add_filter( 'ngettext_with_context', array( __CLASS__, 'translated_slug_plural' ), 9, 5 );
		// Bases saved in settings. A shop that already has Cyrillic bases keeps them until the owner
		// decides (Tools → Page addresses); only empty or already Latin bases are handled by themselves.
		if ( ! self::wc_undecided() ) {
			add_filter( 'option_woocommerce_permalinks', array( __CLASS__, 'wc_permalinks' ) );
		}
		add_filter( 'option_category_base', array( __CLASS__, 'core_base' ) );
		add_filter( 'option_tag_base', array( __CLASS__, 'core_base' ) );
		// Post types and taxonomies registered by plugins (Meta Box Custom Post Type, ACF, CPT UI, Pods …)
		// with a Cyrillic rewrite slug or archive slug (/услуге/ → /usluge/).
		add_filter( 'register_post_type_args', array( __CLASS__, 'post_type_args' ), 20, 2 );
		add_filter( 'register_taxonomy_args', array( __CLASS__, 'taxonomy_args' ), 20, 2 );
		// Old addresses keep working.
		add_action( 'template_redirect', array( __CLASS__, 'redirect_old' ), 1 );
		add_action( 'shutdown', array( __CLASS__, 'save_map' ) );
		add_action( 'init', array( __CLASS__, 'persist_wc_bases' ), 998 );
		add_action( 'init', array( __CLASS__, 'maybe_flush' ), 999 );
		// WooCommerce saves its bases from the Permalinks screen: refresh the rules (it flushes itself too).
		add_action( 'update_option_woocommerce_permalinks', array( __CLASS__, 'schedule_flush' ) );
	}

	/**
	 * Any Cyrillic letter (the same test as the transliterator's, without reading the transliterator).
	 *
	 * @param string $s Text.
	 * @return bool
	 */
	protected static function cyr( $s ) {
		return (bool) preg_match( '/[\x{0400}-\x{04FF}]/u', (string) $s );
	}

	/**
	 * Latin form of a base: Cyrillic → Latin, without diacritics (đ → dj), lower case.
	 *
	 * @param string $base Base.
	 * @return string
	 */
	public static function latin( $base ) {
		if ( ! is_string( $base ) || '' === $base || ! self::cyr( $base ) ) {
			return $base;
		}
		// A base seen before: its Latin form is already saved, the transliterator is not loaded for it.
		$map = self::map();
		if ( isset( $map[ $base ] ) && is_string( $map[ $base ] ) && '' !== $map[ $base ] ) {
			return $map[ $base ];
		}
		$lat = NWP_Pismo_Transliterator::to_latin( $base );
		$lat = remove_accents( str_replace( array( 'đ', 'Đ' ), array( 'dj', 'Dj' ), $lat ) );
		$lat = mb_strtolower( $lat );
		$lat = preg_replace( '~[^a-z0-9/_%.\-]+~', '-', $lat );
		$lat = trim( (string) preg_replace( '~-{2,}~', '-', $lat ), '-' );
		if ( '' !== $lat && $lat !== $base ) {
			self::remember( $base, $lat );
		}
		return '' === $lat ? $base : $lat;
	}

	/**
	 * Translation contexts that are URL slugs.
	 *
	 * @param string $context Context.
	 * @return bool
	 */
	public static function is_slug_context( $context ) {
		static $cache = array();
		if ( ! isset( $cache[ $context ] ) ) {
			$c = strtolower( $context );
			/**
			 * Filters whether a translation context is a URL slug (its translation is kept Latin).
			 *
			 * @param bool   $is      Is a slug.
			 * @param string $context Translation context.
			 */
			$cache[ $context ] = (bool) apply_filters( 'nwp_pismo_slug_context', false !== strpos( $c, 'slug' ) || 'permalink' === $c || 'rewrite' === $c, $context );
		}
		return $cache[ $context ];
	}

	/**
	 * Translated slugs stay Latin, in both scripts.
	 *
	 * @param string $translation Translation.
	 * @param string $text        Original.
	 * @param string $context     Context.
	 * @param string $domain      Text domain.
	 * @return string
	 */
	public static function translated_slug( $translation, $text, $context, $domain = '' ) {
		if ( ! is_string( $translation ) || ! is_string( $context ) || '' === $context || $translation === $text ) {
			return $translation;
		}
		if ( ! self::is_slug_context( $context ) || ! self::cyr( $translation ) ) {
			return $translation;
		}
		return self::latin( $translation );
	}

	/**
	 * @param string $translation Translation.
	 * @param string $single      Singular.
	 * @param string $plural      Plural.
	 * @param int    $number      Number.
	 * @param string $context     Context.
	 * @return string
	 */
	public static function translated_slug_plural( $translation, $single, $plural, $number, $context = '' ) {
		return self::translated_slug( $translation, $single, (string) $context );
	}

	/**
	 * WooCommerce bases saved in settings.
	 *
	 * @param mixed $value Option value.
	 * @return mixed
	 */
	public static function wc_permalinks( $value ) {
		if ( ! is_array( $value ) ) {
			return $value;
		}
		foreach ( self::WC_KEYS as $key ) {
			if ( ! empty( $value[ $key ] ) && is_string( $value[ $key ] ) && self::cyr( $value[ $key ] ) ) {
				$value[ $key ] = self::latin( $value[ $key ] );
			}
		}
		return $value;
	}

	/**
	 * The Latin WooCommerce bases are written into WooCommerce's own setting, not only shown
	 * through the filter above. WooCommerce fills empty bases from the translation the first time
	 * it needs them and keeps what it saved, so a shop installed on a Cyrillic site carries
	 * /производ/ for good, while one installed next to this plugin carries /proizvod/. Writing the
	 * Latin bases makes the addresses the same with and without the plugin; a Cyrillic base is
	 * only possible with "Address bases are always Latin" switched off.
	 */
	public static function persist_wc_bases() {
		if ( ! function_exists( 'WC' ) || self::wc_undecided() ) {
			return;
		}
		remove_filter( 'option_woocommerce_permalinks', array( __CLASS__, 'wc_permalinks' ) );
		$raw = get_option( 'woocommerce_permalinks', array() );
		$raw = is_array( $raw ) ? $raw : array();
		$new = $raw;
		// The defaults come from the site language, never from the language of the user's
		// profile: an English admin screen or a block-editor REST call (_locale=user) must not
		// write "product" into a Serbian shop for good.
		$switched = get_locale() !== determine_locale() && switch_to_locale( get_locale() );
		// The words WooCommerce itself would use, read from its translation (its texts, its domain).
		$woo      = get_translations_for_domain( 'woocommerce' );
		$defaults = array(
			'product_base'  => $woo->translate( 'product', 'slug' ),
			'category_base' => $woo->translate( 'product-category', 'slug' ),
			'tag_base'      => $woo->translate( 'product-tag', 'slug' ),
		);
		if ( $switched ) {
			restore_previous_locale();
		}
		foreach ( self::WC_KEYS as $key ) {
			$v = isset( $new[ $key ] ) && is_string( $new[ $key ] ) ? $new[ $key ] : '';
			if ( '' === trim( $v, '/' ) && isset( $defaults[ $key ] ) ) {
				$v = $defaults[ $key ]; // As WooCommerce translates it (производ); made Latin just below.
			}
			if ( '' !== $v && self::cyr( $v ) ) {
				$v = self::latin( $v );
			}
			if ( '' !== $v ) {
				$new[ $key ] = $v;
			}
		}
		if ( $new !== $raw ) {
			update_option( 'woocommerce_permalinks', $new );
			self::schedule_flush();
		}
		add_filter( 'option_woocommerce_permalinks', array( __CLASS__, 'wc_permalinks' ) );
	}

	/**
	 * The owner's decision about existing Cyrillic WooCommerce bases.
	 *
	 * @return array { state: ''|'pending'|'latin'|'cyrillic', original: array }
	 */
	public static function wc_choice() {
		$c = get_option( self::WC_CHOICE, array() );
		$c = is_array( $c ) ? $c : array();
		return array(
			'state'    => isset( $c['state'] ) ? (string) $c['state'] : '',
			'original' => isset( $c['original'] ) && is_array( $c['original'] ) ? $c['original'] : array(),
		);
	}

	/**
	 * Raw WooCommerce bases as saved, without this plugin's filter.
	 *
	 * @return array
	 */
	public static function wc_raw() {
		$had = remove_filter( 'option_woocommerce_permalinks', array( __CLASS__, 'wc_permalinks' ) );
		$raw = get_option( 'woocommerce_permalinks', array() );
		if ( $had ) {
			add_filter( 'option_woocommerce_permalinks', array( __CLASS__, 'wc_permalinks' ) );
		}
		return is_array( $raw ) ? $raw : array();
	}

	/**
	 * @param array $bases WooCommerce bases.
	 * @return bool Any Cyrillic base.
	 */
	public static function wc_has_cyrillic( $bases ) {
		foreach ( self::WC_KEYS as $key ) {
			if ( ! empty( $bases[ $key ] ) && is_string( $bases[ $key ] ) && self::cyr( $bases[ $key ] ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Are the WooCommerce bases left alone (Cyrillic ones found, owner has not decided, or chose
	 * to keep them)? A live shop with /производ/ addresses is never changed by itself: search
	 * engines, links in e-mails and ads know those addresses, and after a later removal of the
	 * plugin nothing would redirect them any more.
	 *
	 * @return bool
	 */
	public static function wc_undecided() {
		static $undecided = null;
		if ( null !== $undecided ) {
			return $undecided;
		}
		$c = self::wc_choice();
		if ( 'latin' === $c['state'] ) {
			$undecided = false;
		} elseif ( 'pending' === $c['state'] && ! self::wc_has_cyrillic( self::wc_raw() ) ) {
			// Decided elsewhere meanwhile (the bases were changed by hand on the Permalinks screen).
			update_option(
				self::WC_CHOICE,
				array(
					'state'    => 'latin',
					'original' => $c['original'],
				),
				true
			);
			$undecided = false;
		} elseif ( 'cyrillic' === $c['state'] || 'pending' === $c['state'] ) {
			$undecided = true;
		} else {
			$raw = self::wc_raw();
			if ( self::wc_has_cyrillic( $raw ) ) {
				update_option(
					self::WC_CHOICE,
					array(
						'state'    => 'pending',
						'original' => $raw,
					),
					true
				);
				$undecided = true;
			} else {
				$undecided = false; // Empty or Latin: nothing to ask about.
			}
		}
		return $undecided;
	}

	/**
	 * Pending question for the dashboard / Tools: the Cyrillic bases found.
	 *
	 * @return array key => base, empty when there is nothing to decide.
	 */
	public static function wc_pending() {
		$c = self::wc_choice();
		if ( 'pending' !== $c['state'] ) {
			return array();
		}
		$out = array();
		foreach ( self::WC_KEYS as $key ) {
			if ( ! empty( $c['original'][ $key ] ) && is_string( $c['original'][ $key ] ) && self::cyr( $c['original'][ $key ] ) ) {
				$out[ $key ] = trim( $c['original'][ $key ], '/' );
			}
		}
		return $out;
	}

	/**
	 * The owner's choice: Latin bases (written into WooCommerce, old ones redirect while the
	 * plugin is active) or the Cyrillic ones as they were.
	 *
	 * @param string $to latin|cyrillic.
	 * @return bool Changed.
	 */
	public static function wc_switch( $to ) {
		$c   = self::wc_choice();
		$raw = self::wc_raw();
		if ( ! $c['original'] ) {
			$c['original'] = $raw;
		}
		if ( 'latin' === $to ) {
			update_option(
				self::WC_CHOICE,
				array(
					'state'    => 'latin',
					'original' => $c['original'],
				),
				true
			);
			$new = $raw;
			foreach ( self::WC_KEYS as $key ) {
				if ( ! empty( $new[ $key ] ) && is_string( $new[ $key ] ) && self::cyr( $new[ $key ] ) ) {
					$new[ $key ] = self::latin( $new[ $key ] );
				}
			}
			$had     = remove_filter( 'option_woocommerce_permalinks', array( __CLASS__, 'wc_permalinks' ) );
			$changed = ( $new !== $raw ) && update_option( 'woocommerce_permalinks', $new );
			self::save_map();
			add_filter( 'option_woocommerce_permalinks', array( __CLASS__, 'wc_permalinks' ) );
			unset( $had );
		} else {
			update_option(
				self::WC_CHOICE,
				array(
					'state'    => 'cyrillic',
					'original' => $c['original'],
				),
				true
			);
			remove_filter( 'option_woocommerce_permalinks', array( __CLASS__, 'wc_permalinks' ) );
			$changed = ( $c['original'] !== $raw ) && update_option( 'woocommerce_permalinks', $c['original'] );
		}
		// Rules are rebuilt on the next request, from the bases as they are then.
		delete_option( 'rewrite_rules' );
		return (bool) $changed;
	}

	/**
	 * Core category / tag base.
	 *
	 * @param mixed $value Option value.
	 * @return mixed
	 */
	public static function core_base( $value ) {
		return is_string( $value ) ? self::latin( $value ) : $value;
	}

	/**
	 * Registered post types: Cyrillic rewrite / archive slugs become Latin (built-in types untouched).
	 *
	 * @param array  $args      Arguments.
	 * @param string $post_type Post type.
	 * @return array
	 */
	public static function post_type_args( $args, $post_type ) {
		if ( ! is_array( $args ) || ! empty( $args['_builtin'] ) ) {
			return $args;
		}
		if ( 'product' === $post_type && self::wc_undecided() ) {
			return $args; // The shop's addresses wait for the owner's decision.
		}
		if ( isset( $args['rewrite'] ) && is_array( $args['rewrite'] ) && ! empty( $args['rewrite']['slug'] ) && is_string( $args['rewrite']['slug'] ) ) {
			$args['rewrite']['slug']                = self::latin( $args['rewrite']['slug'] );
			self::$registered[ 'pt:' . $post_type ] = array( $args['rewrite']['slug'], isset( $args['labels']['name'] ) ? $args['labels']['name'] : ( isset( $args['label'] ) ? $args['label'] : $post_type ) );
		}
		if ( isset( $args['has_archive'] ) && is_string( $args['has_archive'] ) && '' !== $args['has_archive'] ) {
			$args['has_archive'] = self::latin( $args['has_archive'] );
		}
		return $args;
	}

	/**
	 * Registered taxonomies: Cyrillic rewrite slugs become Latin (built-in taxonomies untouched).
	 *
	 * @param array  $args     Arguments.
	 * @param string $taxonomy Taxonomy.
	 * @return array
	 */
	public static function taxonomy_args( $args, $taxonomy ) {
		if ( ! is_array( $args ) || ! empty( $args['_builtin'] ) ) {
			return $args;
		}
		if ( ( in_array( $taxonomy, array( 'product_cat', 'product_tag' ), true ) || 0 === strpos( $taxonomy, 'pa_' ) ) && self::wc_undecided() ) {
			return $args;
		}
		if ( isset( $args['rewrite'] ) && is_array( $args['rewrite'] ) && ! empty( $args['rewrite']['slug'] ) && is_string( $args['rewrite']['slug'] ) ) {
			$args['rewrite']['slug']                = self::latin( $args['rewrite']['slug'] );
			self::$registered[ 'tax:' . $taxonomy ] = array( $args['rewrite']['slug'], isset( $args['labels']['name'] ) ? $args['labels']['name'] : ( isset( $args['label'] ) ? $args['label'] : $taxonomy ) );
		}
		return $args;
	}

	/** Rewrite slugs of registered post types and taxonomies seen in this request: key → [ slug, label ]. */
	protected static $registered = array();

	/**
	 * Remember a Cyrillic → Latin pair for redirects.
	 *
	 * @param string $old Cyrillic base.
	 * @param string $new_base Latin base.
	 */
	protected static function remember( $old, $new_base ) {
		$map      = self::map();
		$old      = trim( $old, '/' );
		$new_base = trim( $new_base, '/' );
		if ( '' === $old || isset( $map[ $old ] ) ) {
			return;
		}
		self::$map[ $old ] = $new_base;
		self::$new[ $old ] = $new_base;
	}

	/**
	 * Known pairs.
	 *
	 * @return array
	 */
	public static function map() {
		if ( null === self::$map ) {
			$saved     = get_option( self::OPTION, array() );
			self::$map = is_array( $saved ) ? $saved : array();
		}
		return self::$map;
	}

	/**
	 * Save new pairs (once per request) and refresh the rewrite rules when a new base appeared.
	 */
	public static function save_map() {
		if ( ! self::$new ) {
			return;
		}
		update_option( self::OPTION, self::$map, true );
		self::$new = array();
	}

	/**
	 * Refresh the rewrite rules on the next request.
	 */
	public static function schedule_flush() {
		update_option( self::FLUSH, 1, true );
	}

	/**
	 * Rewrite rules are refreshed once, after every post type and taxonomy is registered.
	 */
	public static function maybe_flush() {
		if ( ! self::$new && ! NWP_Pismo::flag( self::FLUSH ) ) {
			return;
		}
		delete_option( self::FLUSH );
		flush_rewrite_rules( false );
	}

	/**
	 * An old Cyrillic address (/производ/…, /lat/категорија-производа/…) redirects to the Latin one.
	 */
	public static function redirect_old() {
		if ( ! is_404() || is_admin() ) {
			return;
		}
		$map = self::map();
		if ( ! $map ) {
			return;
		}
		$uri = NWP_Pismo::request_uri();
		if ( '' === $uri ) {
			return;
		}
		$parts = wp_parse_url( $uri );
		$path  = isset( $parts['path'] ) ? rawurldecode( $parts['path'] ) : '';
		if ( '' === $path || ! self::cyr( $path ) ) {
			return;
		}
		$new = $path;
		foreach ( $map as $old => $lat ) {
			$new = preg_replace( '~(^|/)' . preg_quote( $old, '~' ) . '(?=/|$)~u', '$1' . $lat, $new );
		}
		if ( $new === $path ) {
			return;
		}
		$target = $new . ( isset( $parts['query'] ) ? '?' . $parts['query'] : '' );
		wp_safe_redirect( $target, 301, 'Nikolic Serbian Cyrillic and Latin' );
		exit;
	}

	/**
	 * Current bases (for the Tools screen): [ label, old, new ] rows.
	 *
	 * @return array
	 */
	public static function rows() {
		$rows = array();
		if ( function_exists( 'wc_get_permalink_structure' ) ) {
			$wc     = wc_get_permalink_structure();
			$labels = array(
				'product_base'   => __( 'Product', 'nikolic-serbian-cyrillic-latin' ),
				'category_base'  => __( 'Product category', 'nikolic-serbian-cyrillic-latin' ),
				'tag_base'       => __( 'Product tag', 'nikolic-serbian-cyrillic-latin' ),
				'attribute_base' => __( 'Product attribute', 'nikolic-serbian-cyrillic-latin' ),
			);
			foreach ( $labels as $key => $label ) {
				$rows[] = array( 'WooCommerce: ' . $label, isset( $wc[ $key ] ) ? $wc[ $key ] : '' );
			}
		}
		$rows[]  = array( __( 'Category', 'nikolic-serbian-cyrillic-latin' ), (string) get_option( 'category_base' ) );
		$rows[]  = array( __( 'Tag', 'nikolic-serbian-cyrillic-latin' ), (string) get_option( 'tag_base' ) );
		$map_old = array_flip( self::map() );
		foreach ( self::$registered as $key => $r ) {
			if ( isset( $map_old[ trim( $r[0], '/' ) ] ) ) { // Only the ones that were Cyrillic.
				$rows[] = array( ( 0 === strpos( $key, 'tax:' ) ? __( 'Taxonomy', 'nikolic-serbian-cyrillic-latin' ) : __( 'Post type', 'nikolic-serbian-cyrillic-latin' ) ) . ': ' . $r[1], $r[0] );
			}
		}
		$map = array_flip( self::map() );
		$out = array();
		foreach ( $rows as $r ) {
			$cur = trim( (string) $r[1], '/' );
			if ( '' === $cur ) {
				continue;
			}
			$out[] = array( $r[0], isset( $map[ $cur ] ) ? $map[ $cur ] : '', $cur );
		}
		return $out;
	}
}
