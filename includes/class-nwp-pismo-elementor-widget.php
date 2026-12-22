<?php
/**
 * Elementor widget: script switcher.
 *
 * @package NWP_Pismo
 */

defined( 'ABSPATH' ) || exit;

/**
 * "Script switcher" for Elementor.
 */
class NWP_Pismo_Elementor_Widget extends \Elementor\Widget_Base {

	/**
	 * Name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'nwp_pismo_switcher';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Script switcher (Cyrillic and Latin)', 'nikolic-serbian-cyrillic-latin' );
	}

	/**
	 * Icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-globe';
	}

	/**
	 * Categories.
	 *
	 * @return string[]
	 */
	public function get_categories() {
		return array( 'nikolicwp', 'general' );
	}

	/**
	 * Search keywords.
	 *
	 * @return string[]
	 */
	public function get_keywords() {
		return array( 'pismo', 'ćirilica', 'latinica', 'cirilica', 'cyrillic', 'latin', 'script', 'switcher', 'prekidač', 'prekidac', 'jezik', 'language' );
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section(
			'nwp_pismo_content',
			array(
				'label' => __( 'Switcher', 'nikolic-serbian-cyrillic-latin' ),
				'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
			)
		);
		$this->add_control(
			'style',
			array(
				'label'   => __( 'Style', 'nikolic-serbian-cyrillic-latin' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => 'links',
				'options' => array(
					'links'    => __( 'Two links (Ћирилица | Latinica)', 'nikolic-serbian-cyrillic-latin' ),
					'pill'     => __( 'Pill with two halves', 'nikolic-serbian-cyrillic-latin' ),
					'toggle'   => __( 'One link to the other script', 'nikolic-serbian-cyrillic-latin' ),
					'dropdown' => __( 'Drop-down list', 'nikolic-serbian-cyrillic-latin' ),
				),
			)
		);
		$this->add_control(
			'sep',
			array(
				'label'     => __( 'Separator', 'nikolic-serbian-cyrillic-latin' ),
				'type'      => \Elementor\Controls_Manager::TEXT,
				'default'   => '|',
				'condition' => array( 'style' => 'links' ),
			)
		);
		$this->add_responsive_control(
			'align',
			array(
				'label'     => __( 'Alignment', 'nikolic-serbian-cyrillic-latin' ),
				'type'      => \Elementor\Controls_Manager::CHOOSE,
				'options'   => array(
					'left'   => array(
						'title' => __( 'Left', 'nikolic-serbian-cyrillic-latin' ),
						'icon'  => 'eicon-text-align-left',
					),
					'center' => array(
						'title' => __( 'Center', 'nikolic-serbian-cyrillic-latin' ),
						'icon'  => 'eicon-text-align-center',
					),
					'right'  => array(
						'title' => __( 'Right', 'nikolic-serbian-cyrillic-latin' ),
						'icon'  => 'eicon-text-align-right',
					),
				),
				'selectors' => array( '{{WRAPPER}} .nwp-pismo-switcher-wrap' => 'text-align: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'note',
			array(
				'type'            => \Elementor\Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'Labels and colours come from Cyrillic and Latin → Settings → Switcher. The switcher is shown only on pages in Serbian.', 'nikolic-serbian-cyrillic-latin' ),
				'content_classes' => 'elementor-descriptor',
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'nwp_pismo_style',
			array(
				'label' => __( 'Text', 'nikolic-serbian-cyrillic-latin' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 'typography',
				'selector' => '{{WRAPPER}} .nwp-pismo-switcher a, {{WRAPPER}} .nwp-pismo-switcher select',
			)
		);
		$this->add_control(
			'color',
			array(
				'label'     => __( 'Text colour', 'nikolic-serbian-cyrillic-latin' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .nwp-pismo-switcher a, {{WRAPPER}} .nwp-pismo-switcher .nwp-pismo-sep' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'color_active',
			array(
				'label'     => __( 'Current script colour', 'nikolic-serbian-cyrillic-latin' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .nwp-pismo-switcher a.nwp-pismo-active' => 'color: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s     = $this->get_settings_for_display();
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
		if ( '' === $html && \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
			// In the editor the page is never "Serbian" (the editor is never transliterated): show a sample.
			$labels = array( NWP_Pismo_Settings::get( 'label_cir' ), NWP_Pismo_Settings::get( 'label_lat' ) );
			$html   = '<div class="nwp-pismo-switcher nwp-pismo-skip nwp-pismo-style-' . esc_attr( $style ) . '"><a href="#" class="nwp-pismo-cir nwp-pismo-active"><span>' . esc_html( $labels[0] ) . '</span></a>' . ( 'links' === $style ? '<span class="nwp-pismo-sep" aria-hidden="true">' . esc_html( isset( $s['sep'] ) ? $s['sep'] : '|' ) . '</span>' : '' ) . '<a href="#" class="nwp-pismo-lat"><span>' . esc_html( $labels[1] ) . '</span></a></div>';
		}
		echo '<div class="nwp-pismo-switcher-wrap">' . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built with esc_* in switcher().
	}
}
