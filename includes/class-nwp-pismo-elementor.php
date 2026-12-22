<?php
/**
 * Elementor: the "Script switcher" widget (same switcher as the shortcode and the block).
 *
 * @package NWP_Pismo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registers the widget once Elementor is loaded.
 */
class NWP_Pismo_Elementor {

	/**
	 * Hook in.
	 */
	public static function init() {
		if ( ! did_action( 'elementor/loaded' ) ) {
			add_action( 'elementor/loaded', array( __CLASS__, 'init' ) );
			return;
		}
		add_action( 'elementor/widgets/register', array( __CLASS__, 'register' ) );
		add_action( 'elementor/elements/categories_registered', array( __CLASS__, 'category' ) );
	}

	/**
	 * Category "NikolicWP" in the widget panel.
	 *
	 * @param \Elementor\Elements_Manager $manager Manager.
	 */
	public static function category( $manager ) {
		$manager->add_category(
			'nikolicwp',
			array(
				'title' => 'NikolicWP',
				'icon'  => 'eicon-globe',
			)
		);
	}

	/**
	 * Register the widget.
	 *
	 * @param \Elementor\Widgets_Manager $manager Manager.
	 */
	public static function register( $manager ) {
		if ( ! class_exists( '\Elementor\Widget_Base' ) ) {
			return;
		}
		require_once NWP_PISMO_DIR . 'includes/class-nwp-pismo-elementor-widget.php';
		$manager->register( new NWP_Pismo_Elementor_Widget() );
	}
}
