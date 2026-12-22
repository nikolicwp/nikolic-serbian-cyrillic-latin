<?php
/**
 * Bricks element: script switcher.
 *
 * @package NWP_Pismo
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( '\Bricks\Element' ) ) {
	return;
}

/**
 * "Script switcher" for Bricks.
 */
class NWP_Pismo_Bricks_Element extends \Bricks\Element {

	/** @var string */
	public $category = 'general';
	/** @var string */
	public $name = 'nwp-pismo-switcher';
	/** @var string */
	public $icon = 'ti-world';
	/** @var array */
	public $css_selector = '.nwp-pismo-switcher';

	/**
	 * Label.
	 *
	 * @return string
	 */
	public function get_label() {
		return esc_html__( 'Script switcher (Cyrillic and Latin)', 'nikolic-serbian-cyrillic-latin' );
	}

	/**
	 * Keywords.
	 *
	 * @return array
	 */
	public function get_keywords() {
		return array( 'pismo', 'cirilica', 'latinica', 'cyrillic', 'latin', 'switcher', 'prekidac' );
	}

	/**
	 * Controls.
	 */
	public function set_controls() {
		$this->controls['style'] = array(
			'tab'     => 'content',
			'label'   => esc_html__( 'Style', 'nikolic-serbian-cyrillic-latin' ),
			'type'    => 'select',
			'options' => array(
				'links'    => esc_html__( 'Two links (Ћирилица | Latinica)', 'nikolic-serbian-cyrillic-latin' ),
				'pill'     => esc_html__( 'Pill with two halves', 'nikolic-serbian-cyrillic-latin' ),
				'toggle'   => esc_html__( 'One link to the other script', 'nikolic-serbian-cyrillic-latin' ),
				'dropdown' => esc_html__( 'Drop-down list', 'nikolic-serbian-cyrillic-latin' ),
			),
			'default' => 'links',
			'inline'  => true,
		);
		$this->controls['sep']   = array(
			'tab'      => 'content',
			'label'    => esc_html__( 'Separator', 'nikolic-serbian-cyrillic-latin' ),
			'type'     => 'text',
			'default'  => '|',
			'inline'   => true,
			'required' => array( 'style', '=', 'links' ),
		);
		$this->controls['info']  = array(
			'tab'     => 'content',
			'type'    => 'info',
			'content' => esc_html__( 'Labels and colours come from Cyrillic and Latin → Settings → Switcher. The switcher is shown only on pages in Serbian.', 'nikolic-serbian-cyrillic-latin' ),
		);
	}

	/**
	 * Output.
	 */
	public function render() {
		$s     = $this->settings;
		$style = isset( $s['style'] ) && in_array( $s['style'], array( 'links', 'pill', 'toggle', 'dropdown' ), true ) ? $s['style'] : 'links';
		$html  = '';
		$p     = class_exists( 'NWP_Pismo' ) ? NWP_Pismo::instance() : null;
		if ( $p && isset( $p->frontend ) && isset( $p->frontend->ui ) ) {
			$html = $p->frontend->ui->switcher(
				array(
					'style' => $style,
					'sep'   => isset( $s['sep'] ) ? (string) $s['sep'] : '|',
				)
			);
		}
		if ( '' === $html && function_exists( 'bricks_is_builder' ) && bricks_is_builder() ) {
			$labels = array( NWP_Pismo_Settings::get( 'label_cir' ), NWP_Pismo_Settings::get( 'label_lat' ) );
			$html   = '<div class="nwp-pismo-switcher nwp-pismo-skip nwp-pismo-style-' . esc_attr( $style ) . '"><a href="#" class="nwp-pismo-cir nwp-pismo-active"><span>' . esc_html( $labels[0] ) . '</span></a>' . ( 'links' === $style ? '<span class="nwp-pismo-sep" aria-hidden="true">' . esc_html( isset( $s['sep'] ) ? $s['sep'] : '|' ) . '</span>' : '' ) . '<a href="#" class="nwp-pismo-lat"><span>' . esc_html( $labels[1] ) . '</span></a></div>';
		}
		echo '<div ' . $this->render_attributes( '_root' ) . '>' . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Bricks attributes + escaped switcher.
	}
}
