<?php
/**
 * The version the site last ran, in one place, on "init" (also on the front end, so a site updated
 * without opening the dashboard is seen on its next visit). A later version adds the steps it needs
 * here, after the check.
 *
 * @package NWP_Pismo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Upgrade.
 */
final class NWP_Pismo_Upgrade {

	/** Option: plugin version the site last ran. */
	const RELEASE = 'nwp_pismo_version';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'run' ), 5 );
	}

	/**
	 * Once per version.
	 */
	public static function run() {
		$was = get_option( self::RELEASE );
		if ( NWP_PISMO_VERSION === $was ) {
			return;
		}
		self::site_language( $was );
		update_option( self::RELEASE, NWP_PISMO_VERSION, true );
	}

	/**
	 * Before "Site language" the plugin worked on every site without a multilingual plugin, also when
	 * WordPress is in English: a site that already works keeps working ("Serbian").
	 *
	 * @param string|false $was Version the site ran before.
	 */
	protected static function site_language( $was ) {
		if ( NWP_Pismo::setup_pending() || ( $was && version_compare( (string) $was, '2.0.3-rc1', '>=' ) ) ) {
			return;
		}
		$saved = get_option( NWP_Pismo_Settings::OPTION, array() );
		if ( is_array( $saved ) && ! isset( $saved['site_language'] ) && ! NWP_Pismo_Multilingual::is_serbian_code( get_locale() ) ) {
			NWP_Pismo_Settings::update( array( 'site_language' => 'serbian' ) );
		}
	}
}
