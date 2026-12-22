<?php
/**
 * Loads the plugin.
 *
 * @package NWP_Pismo
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'mb_strtolower' ) || ! function_exists( 'mb_strpos' ) ) {
	add_action(
		'admin_notices',
		static function () {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'Nikolic Serbian Cyrillic and Latin requires the PHP mbstring extension. Please ask your host to enable it.', 'nikolic-serbian-cyrillic-latin' ) . '</p></div>';
		}
	);
	return;
}

// Classes are read when they are first used: a visitor's page does not load the screens of the
// dashboard or the tools of the dictionary.
spl_autoload_register(
	static function ( $class_name ) {
		if ( 'NWP_Pismo' === $class_name ) {
			require NWP_PISMO_DIR . 'includes/class-nwp-pismo.php';
		} elseif ( 0 === strpos( $class_name, 'NWP_Pismo_' ) && preg_match( '/^NWP_Pismo_[A-Za-z_]+$/', $class_name ) ) {
			$file = NWP_PISMO_DIR . 'includes/class-nwp-pismo-' . str_replace( '_', '-', strtolower( substr( $class_name, 10 ) ) ) . '.php';
			if ( is_file( $file ) ) {
				require $file;
			}
		}
	}
);
require_once NWP_PISMO_DIR . 'includes/functions.php';

/**
 * What every site needs on activation: settings, fresh rewrite rules.
 */
function nwp_pismo_activate_site() {
	// A first installation does nothing on the site until its settings are saved once (must run
	// before the settings are added).
	if ( false === get_option( 'nwp_pismo_settings', false ) ) {
		add_option( NWP_Pismo::PENDING, 1, '', true );
	}
	// Read on every page: kept with the other options, so it costs no query of its own.
	add_option( NWP_Pismo_Bases::WC_CHOICE, array(), '', true );
	add_option( NWP_Pismo_Settings::DICTIONARY, NWP_Pismo_Settings::empty_dictionary(), '', true );
	// Only values that differ from the defaults are stored.
	$changes = array();
	// Coming from "Srpski prevod na latinici" (srlatin): keep the dashboard in Latin.
	if ( ! function_exists( 'is_plugin_active' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}
	if ( is_plugin_active( 'srlatin/srlatin.php' ) ) {
		$changes['admin_script'] = 'lat';
	}
	add_option( 'nwp_pismo_settings', $changes );
	// Address bases (/proizvod/ instead of /производ/) need fresh rewrite rules.
	NWP_Pismo_Bases::schedule_flush();
}

register_activation_hook(
	NWP_PISMO_FILE,
	static function ( $network_wide = false ) {
		// Network activation on a multisite: every site gets its settings and rewrite rules.
		if ( $network_wide && is_multisite() ) {
			foreach ( get_sites(
				array(
					'fields' => 'ids',
					'number' => 0,
				)
			) as $site_id ) {
				switch_to_blog( $site_id );
				nwp_pismo_activate_site();
				restore_current_blog();
			}
		} else {
			nwp_pismo_activate_site();
		}
	}
);

// A site created later on a network where the plugin is active for the whole network.
add_action(
	'wp_initialize_site',
	static function ( $site ) {
		if ( ! function_exists( 'is_plugin_active_for_network' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		if ( is_plugin_active_for_network( plugin_basename( NWP_PISMO_FILE ) ) ) {
			switch_to_blog( (int) $site->blog_id );
			nwp_pismo_activate_site();
			restore_current_blog();
		}
	},
	20
);

// Without the plugin the address bases come from the translation again (/производ/): the saved
// rewrite rules still point at /proizvod/ and every product would be a 404. Dropping the rules
// makes WordPress rebuild them on the next request, from whatever is active then.
register_deactivation_hook(
	NWP_PISMO_FILE,
	static function ( $network_wide = false ) {
		if ( $network_wide && is_multisite() ) {
			foreach ( get_sites(
				array(
					'fields' => 'ids',
					'number' => 0,
				)
			) as $site_id ) {
				switch_to_blog( $site_id );
				delete_option( 'rewrite_rules' );
				restore_current_blog();
			}
			return;
		}
		delete_option( 'rewrite_rules' );
	}
);

NWP_Pismo_Upgrade::init();
add_action( 'switch_blog', array( 'NWP_Pismo_Settings', 'flush' ) ); // Each site of a network has its own settings.
NWP_Pismo::instance();
NWP_Pismo_Elementor::init();
NWP_Pismo_Bricks::init();

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	require_once NWP_PISMO_DIR . 'includes/class-nwp-pismo-cli.php';
}
