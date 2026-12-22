<?php
/**
 * Plugin Name:       Nikolic Serbian Cyrillic and Latin
 * Description:       Serbian Cyrillic and Latin on the whole site: accurate transliteration (Serbian dictionary, exceptions), SEO-friendly URLs, script switcher, WooCommerce support and WordPress translations in Latin.
 * Version:           2.0.5
 * Requires at least: 6.9
 * Requires PHP:      7.4
 * Author:            NikolicWP
 * Author URI:        https://profiles.wordpress.org/nikolicwp/
 * License:           GPL-3.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain:       nikolic-serbian-cyrillic-latin
 *
 * @package NWP_Pismo
 */

defined( 'ABSPATH' ) || exit;

// Another copy of the plugin is already loaded (two folders): this one does nothing.
if ( defined( 'NWP_PISMO_VERSION' ) ) {
	return;
}

define( 'NWP_PISMO_VERSION', '2.0.5' );
define( 'NWP_PISMO_FILE', __FILE__ );
define( 'NWP_PISMO_DIR', plugin_dir_path( __FILE__ ) );
define( 'NWP_PISMO_URL', plugin_dir_url( __FILE__ ) );

require_once NWP_PISMO_DIR . 'includes/load.php';
