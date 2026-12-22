<?php
/**
 * Admin notices and Site Health tests.
 *
 * @package NWP_Pismo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Notices (activation, conflicting plugins, srlatin) and Tools → Site Health tests.
 */
class NWP_Pismo_Health {

	/**
	 * Hooks.
	 */
	public function __construct() {
		add_action( 'admin_notices', array( $this, 'srlatin_notice' ) );
		add_action( 'admin_notices', array( $this, 'conflict_notice' ) );
		add_filter( 'site_status_tests', array( $this, 'site_health_tests' ) );
	}

	/** Other plugins that transliterate the site (folder => name). */
	const CONFLICTS = array(
		'serbian-transliteration' => 'Transliterator (Serbian Transliteration)',
		'latin-now'               => 'Latin Now!',
		'cyr2lat'                 => 'Cyr-To-Lat',
		'cyr3lat'                 => 'Cyr3lat',
		'wp-translitera'          => 'WP Translitera',
		'rus-to-lat'              => 'Rus-To-Lat',
		'rus-to-lat-advanced'     => 'Rus-To-Lat Advanced',
		'cyrlitera'               => 'Cyrlitera',
		'srbtranslatin'           => 'SrbTransLatin – Serbian Latinisation',
	);

	/** The same plugins recognised by a constant they define (when their folder was renamed). */
	const CONFLICT_CONSTANTS = array(
		'STL_PLUGIN_FILE' => 'SrbTransLatin – Serbian Latinisation',
	);

	/**
	 * Active plugins that also transliterate content or permalinks.
	 *
	 * @return string[] Names.
	 */
	public static function conflicting_plugins() {
		$active = (array) get_option( 'active_plugins', array() );
		if ( is_multisite() ) {
			$active = array_merge( $active, array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) );
		}
		$found = array();
		foreach ( $active as $file ) {
			$dir = strtok( (string) $file, '/' );
			if ( isset( self::CONFLICTS[ $dir ] ) ) {
				$found[] = self::CONFLICTS[ $dir ];
			}
		}
		foreach ( self::CONFLICT_CONSTANTS as $constant => $name ) {
			if ( defined( $constant ) ) {
				$found[] = $name;
			}
		}
		return array_values( array_unique( $found ) );
	}

	/**
	 * The warnings about other plugins are shown only on the Plugins screen, where they can be
	 * deactivated (the plugin's own screens show them too, Site Health lists them as well).
	 *
	 * @return bool
	 */
	protected static function on_plugins_screen() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return $screen && in_array( $screen->id, array( 'plugins', 'plugins-network' ), true ) && current_user_can( 'activate_plugins' );
	}

	/**
	 * Warning when another transliteration plugin is active.
	 */
	public function conflict_notice() {
		if ( ! self::on_plugins_screen() ) {
			return;
		}
		$found = self::conflicting_plugins();
		if ( ! $found ) {
			return;
		}
		printf(
			'<div class="notice notice-error"><p><strong>Cyrillic and Latin:</strong> %s <em>%s</em>. <a href="%s">%s</a></p></div>',
			esc_html__( 'Another plugin that transliterates the site or its permalinks is active. Two such plugins convert the same text twice, slow the site down and can break links. Please deactivate:', 'nikolic-serbian-cyrillic-latin' ),
			esc_html( implode( ', ', $found ) ),
			esc_url( admin_url( 'plugins.php' ) ),
			esc_html__( 'Go to Plugins', 'nikolic-serbian-cyrillic-latin' )
		);
	}

	/**
	 * Site Health (Tools → Site Health) tests.
	 *
	 * @param array $tests Tests.
	 * @return array
	 */
	public function site_health_tests( $tests ) {
		$tests['direct']['nwp_pismo_requirements'] = array(
			'label' => 'Cyrillic and Latin',
			'test'  => array( $this, 'health_requirements' ),
		);
		$tests['direct']['nwp_pismo_conflicts']    = array(
			'label' => 'Cyrillic and Latin',
			'test'  => array( $this, 'health_conflicts' ),
		);
		$tests['direct']['nwp_pismo_cache']        = array(
			'label' => 'Cyrillic and Latin',
			'test'  => array( $this, 'health_cache' ),
		);
		return $tests;
	}

	/**
	 * Site Health result.
	 *
	 * @param string $test   Test id.
	 * @param bool   $ok     Passed.
	 * @param string $label  Label.
	 * @param string $desc   Description.
	 * @param string $status good | recommended | critical.
	 * @return array
	 */
	protected static function health( $test, $ok, $label, $desc, $status = 'recommended' ) {
		return array(
			'label'       => $label,
			'status'      => $ok ? 'good' : $status,
			'badge'       => array(
				'label' => 'Cyrillic and Latin',
				'color' => $ok ? 'blue' : 'orange',
			),
			'description' => '<p>' . esc_html( $desc ) . '</p>',
			'actions'     => $ok ? '' : sprintf( '<p><a href="%s">%s</a></p>', esc_url( admin_url( 'admin.php?page=' . NWP_Pismo_Admin::PAGE ) ), esc_html__( 'Cyrillic and Latin settings', 'nikolic-serbian-cyrillic-latin' ) ),
			'test'        => $test,
		);
	}

	/**
	 * Test: PHP extensions and dictionary files.
	 *
	 * @return array
	 */
	public function health_requirements() {
		$mb   = function_exists( 'mb_strtolower' );
		$dict = is_file( NWP_PISMO_DIR . 'data/sr/pr.php' ) && is_file( NWP_PISMO_DIR . 'data/en/th.php' );
		return self::health(
			'nwp_pismo_requirements',
			$mb && $dict,
			$mb && $dict ? __( 'The plugin has everything it needs', 'nikolic-serbian-cyrillic-latin' ) : __( 'The plugin is missing something it needs', 'nikolic-serbian-cyrillic-latin' ),
			$mb ? ( $dict ? __( 'The PHP mbstring extension and the Serbian and English dictionaries are available.', 'nikolic-serbian-cyrillic-latin' ) : __( 'Dictionary files are missing. Reinstall the plugin.', 'nikolic-serbian-cyrillic-latin' ) ) : __( 'The PHP mbstring extension is missing. Ask your host to enable it.', 'nikolic-serbian-cyrillic-latin' ),
			'critical'
		);
	}

	/**
	 * Test: other transliteration plugins.
	 *
	 * @return array
	 */
	public function health_conflicts() {
		$found = self::conflicting_plugins();
		return self::health(
			'nwp_pismo_conflicts',
			! $found,
			$found ? __( 'Two plugins transliterate the site', 'nikolic-serbian-cyrillic-latin' ) : __( 'No other transliteration plugin is active', 'nikolic-serbian-cyrillic-latin' ),
			$found ? __( 'Deactivate:', 'nikolic-serbian-cyrillic-latin' ) . ' ' . implode( ', ', $found ) : __( 'Only this plugin converts between Cyrillic and Latin.', 'nikolic-serbian-cyrillic-latin' ),
			'critical'
		);
	}

	/**
	 * Known page-cache plugins: name => [ active, varies by the script cookie on its own ].
	 * WP Rocket and WP-Optimize get the cookie through a filter, LiteSpeed through the
	 * X-LiteSpeed-Vary header; the others serve one copy of the page to everyone.
	 *
	 * @return array
	 */
	public static function cache_plugins() {
		return array(
			'WP-Optimize'      => array( class_exists( 'WP_Optimize' ), true ),
			'WP Rocket'        => array( function_exists( 'rocket_clean_domain' ), true ),
			'LiteSpeed Cache'  => array( defined( 'LSCWP_V' ), true ),
			'W3 Total Cache'   => array( function_exists( 'w3tc_flush_all' ), false ),
			'WP Super Cache'   => array( function_exists( 'wp_cache_clear_cache' ), false ),
			'SiteGround'       => array( function_exists( 'sg_cachepress_purge_cache' ), false ),
			'WP Fastest Cache' => array( class_exists( 'WpFastestCache' ), false ),
			'Cache Enabler'    => array( class_exists( 'Cache_Enabler' ), false ),
			'Breeze'           => array( class_exists( 'Breeze_Admin' ) || defined( 'BREEZE_VERSION' ), false ),
			'Hummingbird'      => array( class_exists( 'WP_Hummingbird' ), false ),
		);
	}

	/**
	 * Active cache plugins.
	 *
	 * @param bool $incompatible_only Only those that cannot vary by the script cookie.
	 * @return string[] Names.
	 */
	public static function active_caches( $incompatible_only = false ) {
		$out = array();
		foreach ( self::cache_plugins() as $name => $c ) {
			if ( $c[0] && ( ! $incompatible_only || ! $c[1] ) ) {
				$out[] = $name;
			}
		}
		return $out;
	}

	/**
	 * Test: cookie mode with a page cache.
	 *
	 * @return array
	 */
	public function health_cache() {
		$cookie = ( 'cookie' === NWP_Pismo_Settings::get( 'mode' ) );
		$bad    = self::active_caches( true );
		$cache  = ( defined( 'WP_CACHE' ) && WP_CACHE ) || self::active_caches();
		$ok     = ! ( $cookie && $cache );
		if ( $ok ) {
			$desc = __( 'Each script has its own address, so cached pages are always in the right script.', 'nikolic-serbian-cyrillic-latin' );
		} elseif ( $bad ) {
			/* translators: %s: cache plugin names */
			$desc = sprintf( __( 'In cookie mode both scripts share one address, and %s serves one cached copy of the page to everyone: visitors get the other script. Switch to the recommended "separate addresses" mode (/lat/), which works with every cache.', 'nikolic-serbian-cyrillic-latin' ), implode( ', ', $bad ) );
		} else {
			$desc = __( 'In cookie mode both scripts share one address; a page cache may show a visitor the wrong script unless it varies by the nwp_pismo cookie. The recommended "separate addresses" mode (/lat/) works with every cache.', 'nikolic-serbian-cyrillic-latin' );
		}
		return self::health(
			'nwp_pismo_cache',
			$ok,
			$ok ? __( 'Both scripts work with the page cache', 'nikolic-serbian-cyrillic-latin' ) : __( 'Cookie mode with a page cache', 'nikolic-serbian-cyrillic-latin' ),
			$desc,
			$bad ? 'critical' : 'recommended'
		);
	}

	/**
	 * "Srpski prevod na latinici" is active as well: the plugin already does its work.
	 */
	public function srlatin_notice() {
		if ( ! self::on_plugins_screen() || ! function_exists( 'is_plugin_active' ) || ! is_plugin_active( 'srlatin/srlatin.php' ) ) {
			return;
		}
		printf(
			'<div class="notice notice-warning"><p>%s <a href="%s">%s</a></p></div>',
			esc_html__( 'The plugin already shows the Serbian translation of WordPress, WooCommerce, themes and plugins in Latin (on the Latin version of the site and, if chosen, in the dashboard). Please deactivate "Srpski prevod na latinici" (srlatin), otherwise the Cyrillic version of the site also gets Latin texts.', 'nikolic-serbian-cyrillic-latin' ),
			esc_url( admin_url( 'plugins.php' ) ),
			esc_html__( 'Go to Plugins', 'nikolic-serbian-cyrillic-latin' )
		);
	}
}
