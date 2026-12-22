<?php
/**
 * Bricks Builder: the "Script switcher" element.
 *
 * @package NWP_Pismo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registers the element when Bricks is the theme.
 */
class NWP_Pismo_Bricks {

	/**
	 * Hook in (Bricks loads its classes on init).
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ), 11 );
	}

	/**
	 * Register the element file with Bricks.
	 */
	public static function register() {
		if ( ! class_exists( '\Bricks\Elements' ) ) {
			return;
		}
		\Bricks\Elements::register_element( NWP_PISMO_DIR . 'includes/class-nwp-pismo-bricks-element.php' );
	}
}
