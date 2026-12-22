<?php
/**
 * Script switcher: shortcodes, block, classic widget, menu items and the floating switcher.
 *
 * @package NWP_Pismo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Switcher UI.
 */
class NWP_Pismo_Switcher {

	/**
	 * Plugin.
	 *
	 * @var NWP_Pismo
	 */
	protected $p;

	/**
	 * Frontend (URLs of the page in each script).
	 *
	 * @var NWP_Pismo_Frontend
	 */
	protected $fe;

	/**
	 * Constructor.
	 *
	 * @param NWP_Pismo         $plugin   Plugin.
	 * @param NWP_Pismo_Frontend $frontend Frontend.
	 */
	public function __construct( NWP_Pismo $plugin, NWP_Pismo_Frontend $frontend ) {
		$this->p  = $plugin;
		$this->fe = $frontend;
	}

	/* ------------------------------------------------------------------
	 * Switcher
	 * ------------------------------------------------------------------ */

	/**
	 * Link of the switcher for a script. On pages in another language (English …) the link
	 * leads to the Serbian version of the page in that script (resolved on click).
	 *
	 * @param string $script Script.
	 * @param string $clean  Current clean URL.
	 * @return string
	 */
	public function switch_url( $script, $clean ) {
		if ( NWP_Pismo_Multilingual::is_serbian() ) {
			return $this->fe->url_for( $script, $clean );
		}
		return add_query_arg( NWP_Pismo::QUERY_ARG, $script, $clean );
	}

	/**
	 * Switcher HTML.
	 *
	 * @param array $args style: links|pill|toggle|dropdown, sep, class.
	 * @return string
	 */
	public function switcher( $args = array() ) {
		if ( $this->p->ignored || ! NWP_Pismo_Multilingual::is_serbian() || NWP_Pismo_Settings::single_script() ) {
			return ''; // Pages in other languages, and a site in only one script: no script switcher at all.
		}
		$args    = wp_parse_args(
			$args,
			array(
				'style' => 'links',
				'sep'   => '|',
				'class' => '',
			)
		);
		$serbian = NWP_Pismo_Multilingual::is_serbian();
		$current = $serbian ? $this->p->script : '';
		$clean   = $this->fe->current_clean_url();
		$labels  = array(
			'cir' => NWP_Pismo_Settings::get( 'label_cir' ),
			'lat' => NWP_Pismo_Settings::get( 'label_lat' ),
		);
		$codes   = array(
			'cir' => 'sr-Cyrl',
			'lat' => 'sr-Latn',
		);
		$rel     = ( 'cookie' === NWP_Pismo_Settings::get( 'mode' ) || ! $serbian ) ? ' rel="nofollow"' : '';
		$style   = sanitize_html_class( $args['style'] );
		$classes = trim( 'nwp-pismo-switcher nwp-pismo-skip notranslate nwp-pismo-style-' . $style . ' ' . $args['class'] );

		if ( 'dropdown' === $style ) {
			wp_enqueue_script( 'nwp-pismo-front' );
			$html = '<select class="nwp-pismo-switcher-select" aria-label="' . esc_attr__( 'Script', 'nikolic-serbian-cyrillic-latin' ) . '">';
			foreach ( array( 'cir', 'lat' ) as $s ) {
				$html .= '<option value="' . esc_url( $this->switch_url( $s, $clean ) ) . '"' . selected( $current, $s, false ) . '>' . esc_html( $labels[ $s ] ) . '</option>';
			}
			$html .= '</select>';
			return '<div class="' . esc_attr( $classes ) . '" translate="no">' . $html . '</div>';
		}

		$links = array();
		foreach ( array( 'cir', 'lat' ) as $s ) {
			if ( 'toggle' === $style && $s === $current ) {
				continue;
			}
			$active  = ( $s === $current );
			$links[] = sprintf(
				'<a href="%1$s" class="nwp-pismo-%2$s%3$s" hreflang="%4$s" lang="%4$s" data-nwp-pismo-switch="1"%5$s%6$s><span>%7$s</span></a>',
				esc_url( $this->switch_url( $s, $clean ) ),
				esc_attr( $s ),
				$active ? ' nwp-pismo-active' : '',
				esc_attr( $codes[ $s ] ),
				$active ? ' aria-current="true"' : '',
				$rel,
				esc_html( $labels[ $s ] )
			);
		}
		$sep = ( 'links' === $style && '' !== $args['sep'] ) ? '<span class="nwp-pismo-sep" aria-hidden="true">' . esc_html( $args['sep'] ) . '</span>' : '';
		return '<div class="' . esc_attr( $classes ) . '" translate="no">' . implode( $sep, $links ) . '</div>';
	}

	/**
	 * [nwp_pismo_prekidac stil="links|pill|toggle|dropdown" razdvajac="|"].
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function shortcode_switcher( $atts ) {
		$atts  = shortcode_atts(
			array(
				'stil'      => 'links',
				'style'     => '',
				'razdvajac' => '|',
				'class'     => '',
			),
			$atts,
			'nwp_pismo_prekidac'
		);
		$map   = array(
			'linkovi'  => 'links',
			'dugme'    => 'pill',
			'prekidac' => 'toggle',
			'padajuci' => 'dropdown',
			'padajući' => 'dropdown',
		);
		$style = $atts['style'] ? $atts['style'] : $atts['stil'];
		$style = isset( $map[ $style ] ) ? $map[ $style ] : $style;
		if ( ! in_array( $style, array( 'links', 'pill', 'toggle', 'dropdown' ), true ) ) {
			$style = 'links';
		}
		$html = $this->switcher(
			array(
				'style' => $style,
				'sep'   => $atts['razdvajac'],
				'class' => $atts['class'],
			)
		);
		// In the content of a page a block of its own (as the block does), so the switcher starts
		// where the text starts; elsewhere the wrapper takes no room (see Frontend::css()).
		return '' === $html ? '' : '<div class="nwp-pismo-switcher-wrap is-shortcode">' . $html . '</div>';
	}

	/**
	 * [nwp_pismo_tekst cir="Текст" lat="Tekst"] – different text per script.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function shortcode_by_script( $atts ) {
		$atts = shortcode_atts(
			array(
				'cir' => '',
				'lat' => '',
			),
			$atts,
			'nwp_pismo_tekst'
		);
		$text = $atts[ $this->p->script ];
		return '<span class="nwp-pismo-skip">' . wp_kses_post( $text ) . '</span>';
	}

	/**
	 * Content written between the tags of a shortcode: what a post may hold, plus what blocks have
	 * already put there when shortcodes run (an embedded video, a form, an icon). Scripts and event
	 * attributes are removed.
	 *
	 * @param string $content Content.
	 * @return string
	 */
	public static function clean_enclosed( $content ) {
		$common  = array(
			'class'       => true,
			'id'          => true,
			'style'       => true,
			'title'       => true,
			'role'        => true,
			'aria-label'  => true,
			'aria-hidden' => true,
			'data-*'      => true,
		);
		$field   = $common + array(
			'name'         => true,
			'value'        => true,
			'type'         => true,
			'placeholder'  => true,
			'required'     => true,
			'disabled'     => true,
			'readonly'     => true,
			'checked'      => true,
			'selected'     => true,
			'multiple'     => true,
			'min'          => true,
			'max'          => true,
			'step'         => true,
			'maxlength'    => true,
			'pattern'      => true,
			'autocomplete' => true,
			'for'          => true,
			'rows'         => true,
			'cols'         => true,
			'label'        => true,
		);
		$media   = $common + array(
			'src'         => true,
			'srcset'      => true,
			'sizes'       => true,
			'type'        => true,
			'media'       => true,
			'width'       => true,
			'height'      => true,
			'controls'    => true,
			'loop'        => true,
			'muted'       => true,
			'autoplay'    => true,
			'playsinline' => true,
			'poster'      => true,
			'preload'     => true,
		);
		$shape   = $common + array(
			'xmlns'               => true,
			'viewbox'             => true,
			'width'               => true,
			'height'              => true,
			'fill'                => true,
			'stroke'              => true,
			'stroke-width'        => true,
			'stroke-linecap'      => true,
			'stroke-linejoin'     => true,
			'fill-rule'           => true,
			'clip-rule'           => true,
			'd'                   => true,
			'cx'                  => true,
			'cy'                  => true,
			'r'                   => true,
			'rx'                  => true,
			'ry'                  => true,
			'x'                   => true,
			'y'                   => true,
			'x1'                  => true,
			'y1'                  => true,
			'x2'                  => true,
			'y2'                  => true,
			'points'              => true,
			'transform'           => true,
			'opacity'             => true,
			'focusable'           => true,
			'preserveaspectratio' => true,
		);
		$allowed = wp_kses_allowed_html( 'post' );
		$extra   = array(
			'iframe'   => $common + array(
				'src'             => true,
				'width'           => true,
				'height'          => true,
				'allow'           => true,
				'allowfullscreen' => true,
				'loading'         => true,
				'frameborder'     => true,
				'referrerpolicy'  => true,
				'name'            => true,
			),
			'form'     => $common + array(
				'action'       => true,
				'method'       => true,
				'enctype'      => true,
				'name'         => true,
				'target'       => true,
				'novalidate'   => true,
				'autocomplete' => true,
			),
			'input'    => $field,
			'select'   => $field,
			'option'   => $field,
			'optgroup' => $field,
			'textarea' => $field,
			'label'    => $field,
			'fieldset' => $field,
			'legend'   => $common,
			'button'   => $field,
			'video'    => $media,
			'audio'    => $media,
			'source'   => $media,
			'picture'  => $common,
			'svg'      => $shape,
			'g'        => $shape,
			'path'     => $shape,
			'circle'   => $shape,
			'rect'     => $shape,
			'line'     => $shape,
			'polyline' => $shape,
			'polygon'  => $shape,
			'ellipse'  => $shape,
		);
		foreach ( $extra as $tag => $attrs ) {
			$allowed[ $tag ] = isset( $allowed[ $tag ] ) && is_array( $allowed[ $tag ] ) ? $allowed[ $tag ] + $attrs : $attrs;
		}
		/**
		 * Filters the HTML allowed between the tags of [nwp_pismo_samo] and [nwp_pismo_bez].
		 *
		 * @param array $allowed Tags and their attributes, as wp_kses() takes them.
		 */
		$allowed = (array) apply_filters( 'nwp_pismo_shortcode_allowed_html', $allowed );
		return wp_kses( (string) $content, $allowed );
	}

	/**
	 * [nwp_pismo_samo pismo="lat"]...[/nwp_pismo_samo] – content visible only in one script.
	 *
	 * @param array  $atts    Attributes.
	 * @param string $content Content.
	 * @return string
	 */
	public function shortcode_only( $atts, $content = '' ) {
		$atts = shortcode_atts( array( 'pismo' => 'lat' ), $atts, 'nwp_pismo_samo' );
		if ( $atts['pismo'] !== $this->p->script ) {
			return '';
		}
		return '<div class="nwp-pismo-skip">' . do_shortcode( self::clean_enclosed( $content ) ) . '</div>';
	}

	/**
	 * [nwp_pismo_bez]...[/nwp_pismo_bez] – never transliterate.
	 *
	 * @param array  $atts    Attributes.
	 * @param string $content Content.
	 * @return string
	 */
	public function shortcode_skip( $atts, $content = '' ) {
		return '<span class="nwp-pismo-skip">' . do_shortcode( self::clean_enclosed( $content ) ) . '</span>';
	}

	/**
	 * Cart and checkout pages get a body class (room for the floating switcher).
	 *
	 * @param string[] $classes Body classes.
	 * @return string[]
	 */
	public function shop_body_class( $classes ) {
		$pos = NWP_Pismo_Settings::get( 'floating' );
		if ( $this->p->ignored || ! NWP_Pismo_Multilingual::is_serbian() ) {
			return $classes;
		}
		if ( in_array( $pos, array( 'left', 'right' ), true ) && NWP_Pismo_Settings::get( 'floating_checkout' ) && ( ( function_exists( 'is_cart' ) && is_cart() ) || ( function_exists( 'is_checkout' ) && is_checkout() ) ) ) {
			$classes[] = 'nwp-pismo-shop-step';
		}
		return $classes;
	}

	/* ------------------------------------------------------------------
	 * Colors of the floating switcher
	 * ---------------------------------------------------------------- */

	/**
	 * The theme's color palette (Appearance → Editor / theme.json, or what a classic theme such as
	 * Blocksy, Astra or Kadence gives to the block editor). Empty when the theme has none.
	 *
	 * @return array slug => array( 'name' => …, 'value' => CSS value, 'hex' => #rrggbb or '' )
	 */
	public static function theme_palette() {
		static $out = null;
		if ( null !== $out ) {
			return $out;
		}
		$out  = array();
		$pal  = (array) wp_get_global_settings( array( 'color', 'palette' ) );
		$list = array();
		foreach ( array( 'custom', 'theme' ) as $origin ) {
			if ( ! empty( $pal[ $origin ] ) && is_array( $pal[ $origin ] ) ) {
				$list = array_merge( $list, $pal[ $origin ] );
			}
		}
		foreach ( $list as $c ) {
			if ( ! is_array( $c ) || empty( $c['slug'] ) || ! isset( $c['color'] ) ) {
				continue;
			}
			$slug  = sanitize_key( $c['slug'] );
			$value = self::css_color( (string) $c['color'] );
			if ( '' === $slug || '' === $value ) {
				continue;
			}
			$out[ $slug ] = array(
				'name'  => isset( $c['name'] ) && '' !== $c['name'] ? wp_strip_all_tags( (string) $c['name'] ) : $slug,
				'value' => $value,
				'hex'   => self::hex_of( $value ),
			);
		}
		/**
		 * Filters the theme palette offered for the floating switcher.
		 *
		 * @param array $out slug => array( name, value, hex ).
		 */
		$out = (array) apply_filters( 'nwp_pismo_theme_palette', $out );
		return $out;
	}

	/**
	 * A palette color that is safe to print in CSS: #hex, rgb()/hsl(), or var(--x, <one of these>).
	 *
	 * @param string $v Color.
	 * @return string
	 */
	protected static function css_color( $v ) {
		$v = trim( $v );
		if ( preg_match( '/^#[0-9a-f]{3,8}$/i', $v ) || preg_match( '/^(rgba?|hsla?)\([0-9.,%\s\/]+\)$/i', $v ) ) {
			return $v;
		}
		if ( preg_match( '/^var\(\s*(--[a-z0-9_-]+)\s*(?:,\s*([^()]+|(?:rgba?|hsla?)\([0-9.,%\s\/]+\)))?\)$/i', $v, $m ) ) {
			$fb = isset( $m[2] ) ? self::css_color( $m[2] ) : '';
			return 'var(' . $m[1] . ( '' !== $fb ? ',' . $fb : '' ) . ')';
		}
		return '';
	}

	/**
	 * The plain #rrggbb of a palette value (for the preview and the contrast check).
	 *
	 * @param string $v CSS value.
	 * @return string
	 */
	protected static function hex_of( $v ) {
		if ( preg_match( '/#([0-9a-f]{6}|[0-9a-f]{3})\b/i', $v, $m ) ) {
			$h = strtolower( $m[1] );
			return '#' . ( 3 === strlen( $h ) ? $h[0] . $h[0] . $h[1] . $h[1] . $h[2] . $h[2] : $h );
		}
		if ( preg_match( '/rgba?\(\s*(\d+)[,\s]+(\d+)[,\s]+(\d+)/i', $v, $m ) ) {
			return sprintf( '#%02x%02x%02x', min( 255, $m[1] ), min( 255, $m[2] ), min( 255, $m[3] ) );
		}
		return '';
	}

	/**
	 * Relative luminance of #rrggbb (WCAG).
	 *
	 * @param string $hex Color.
	 * @return float
	 */
	public static function luminance( $hex ) {
		$hex = ltrim( (string) $hex, '#' );
		if ( 6 !== strlen( $hex ) ) {
			return 0.5;
		}
		$l = array();
		foreach ( str_split( $hex, 2 ) as $c ) {
			$c   = hexdec( $c ) / 255;
			$l[] = $c <= 0.03928 ? $c / 12.92 : pow( ( $c + 0.055 ) / 1.055, 2.4 );
		}
		return 0.2126 * $l[0] + 0.7152 * $l[1] + 0.0722 * $l[2];
	}

	/**
	 * Contrast ratio of two #rrggbb colors (1–21).
	 *
	 * @param string $a Color.
	 * @param string $b Color.
	 * @return float
	 */
	public static function contrast( $a, $b ) {
		$x = self::luminance( $a );
		$y = self::luminance( $b );
		return ( max( $x, $y ) + 0.05 ) / ( min( $x, $y ) + 0.05 );
	}

	/**
	 * Palette colors picked when none is chosen: the lightest for the background, the darkest for
	 * the text, and the most colorful one that stands out on the background for the accent.
	 *
	 * @param array $pal Palette.
	 * @return array bg, color, accent (slugs).
	 */
	public static function palette_guess( $pal ) {
		$bg    = '';
		$fg    = '';
		$acc   = '';
		$light = -1;
		$dark  = 2;
		$best  = -1;
		foreach ( $pal as $slug => $c ) {
			if ( '' === $c['hex'] ) {
				continue;
			}
			$l = self::luminance( $c['hex'] );
			if ( $l > $light ) {
				$light = $l;
				$bg    = $slug;
			}
			if ( $l < $dark ) {
				$dark = $l;
				$fg   = $slug;
			}
		}
		foreach ( $pal as $slug => $c ) {
			if ( '' === $c['hex'] || $slug === $bg || $slug === $fg ) {
				continue;
			}
			$rgb = array_map( 'hexdec', str_split( ltrim( $c['hex'], '#' ), 2 ) );
			$sat = ( max( $rgb ) - min( $rgb ) ) / 255;
			$ok  = $bg ? self::contrast( $c['hex'], $pal[ $bg ]['hex'] ) : 3;
			$sc  = $sat * min( 1, $ok / 3 ) + ( preg_match( '/primary|accent|brand|main/', $slug ) ? 0.2 : 0 );
			if ( $sc > $best + 0.08 ) { // The first of similar colors wins: themes list their main color first.
				$best = $sc;
				$acc  = $slug;
			}
		}
		if ( $best < 0.15 ) {
			$acc = ''; // Nothing colorful: the chosen script is shown in the text color.
		}
		return array(
			'bg'     => $bg,
			'color'  => $fg,
			'accent' => $acc,
		);
	}

	/**
	 * Colors of the floating switcher, always from the theme: the lightest color of its palette for the
	 * background, the darkest for the text and its most colorful one for the chosen script (as CSS
	 * variables of the palette, so the switcher follows the palette and the theme's dark mode). A theme
	 * without a palette gives the colors of the page (Canvas, CanvasText).
	 *
	 * @return array bg, color, accent, accent_text (CSS; accent may be ''), hex => the same as #hex (preview).
	 */
	public static function floating_colors() {
		$pal = self::theme_palette();
		if ( ! $pal ) {
			return array(
				'bg'          => 'Canvas',
				'color'       => 'CanvasText',
				'accent'      => '',
				'accent_text' => '',
				'hex'         => array(
					'bg'          => '#ffffff',
					'color'       => '#111111',
					'accent'      => '',
					'accent_text' => '',
				),
			);
		}
		$g = self::palette_guess( $pal );
		// The chosen script in the accent color only when it reads well on the background (4.5:1).
		if ( $g['accent'] && $g['bg'] && $pal[ $g['accent'] ]['hex'] && $pal[ $g['bg'] ]['hex'] && self::contrast( $pal[ $g['accent'] ]['hex'], $pal[ $g['bg'] ]['hex'] ) < 4.5 ) {
			$g['accent'] = '';
		}
		$css = function ( $slug, $fallback ) use ( $pal ) {
			return $slug ? 'var(--wp--preset--color--' . $slug . ',' . $pal[ $slug ]['value'] . ')' : $fallback;
		};
		$hex = function ( $slug, $fallback ) use ( $pal ) {
			return $slug && $pal[ $slug ]['hex'] ? $pal[ $slug ]['hex'] : $fallback;
		};
		return array(
			'bg'          => $css( $g['bg'], 'Canvas' ),
			'color'       => $css( $g['color'], 'CanvasText' ),
			'accent'      => $g['accent'] ? $css( $g['accent'], '' ) : '',
			'accent_text' => $g['accent'] ? $css( $g['bg'], 'Canvas' ) : '',
			'hex'         => array(
				'bg'          => $hex( $g['bg'], '#ffffff' ),
				'color'       => $hex( $g['color'], '#111111' ),
				'accent'      => $g['accent'] ? $hex( $g['accent'], '' ) : '',
				'accent_text' => $g['accent'] ? $hex( $g['bg'], '#ffffff' ) : '',
			),
		);
	}

	/**
	 * Floating switcher.
	 */
	public function floating() {
		if ( NWP_Pismo_Multilingual::in_editor() ) {
			return;
		}
		$pos = NWP_Pismo_Settings::get( 'floating' );
		if ( ! in_array( $pos, array( 'left', 'right', 'middle-left', 'middle-right' ), true ) ) {
			return;
		}
		// Cart, checkout and payment pages: the switcher is raised above the "Place order" / "Pay"
		// button area at the bottom of the screen (phones above all), or hidden when so chosen.
		$shop_step = ( function_exists( 'is_cart' ) && is_cart() ) || ( function_exists( 'is_checkout' ) && is_checkout() );
		/**
		 * Filters whether the floating switcher is shown on the cart and checkout pages.
		 *
		 * @param bool $show Show.
		 */
		if ( $shop_step && ! apply_filters( 'nwp_pismo_floating_on_checkout', (bool) NWP_Pismo_Settings::get( 'floating_checkout' ) ) ) {
			return;
		}
		$style  = NWP_Pismo_Settings::get( 'floating_style' );
		$middle = 0 === strpos( $pos, 'middle-' );
		$side   = $middle ? substr( $pos, 7 ) : $pos;
		$attrs  = '';
		if ( ! $middle && NWP_Pismo_Settings::get( 'floating_avoid' ) ) {
			/**
			 * Filters the extra elements the floating switcher stays above (CSS selectors) – for
			 * themes and plugins whose bar is not found automatically.
			 *
			 * @param string[] $selectors Selectors.
			 */
			$sel   = apply_filters( 'nwp_pismo_floating_avoid_selectors', array_filter( explode( "\n", (string) NWP_Pismo_Settings::get( 'floating_avoid_sel' ) ) ) );
			$attrs = ' data-nwp-pismo-avoid="' . esc_attr( implode( ',', array_map( 'trim', (array) $sel ) ) ) . '"';
		}
		$html = $this->switcher( array( 'style' => $style ) );
		if ( '' === $html ) {
			return;
		}
		if ( '' !== $attrs ) {
			wp_enqueue_script( 'nwp-pismo-front' );
		}
		$cls = 'nwp-pismo-floating nwp-pismo-floating-' . $side . ( $middle ? ' nwp-pismo-floating-middle' : '' ) . ( $shop_step ? ' nwp-pismo-floating-shop' : '' ) . ' nwp-pismo-floating-' . $style;
		echo '<nav class="' . esc_attr( $cls ) . '" aria-label="' . esc_attr__( 'Script', 'nikolic-serbian-cyrillic-latin' ) . '"' . $attrs . '>' . $html . '</nav>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in switcher() and above.
	}

	/**
	 * Menu items with URL "#pismo", "#pismo-lat" or "#pismo-cir".
	 *
	 * @param array $items Menu items.
	 * @return array
	 */
	public function menu_items( $items ) {
		$serbian = ! $this->p->ignored && NWP_Pismo_Multilingual::is_serbian();
		if ( ! $serbian || NWP_Pismo_Settings::single_script() ) {
			// Other languages and a site in only one script: no script switcher items at all.
			return array_values(
				array_filter(
					$items,
					static function ( $item ) {
						return ! ( isset( $item->url ) && preg_match( '~#(pismo|nwp-pismo-prekidac)(?:-(lat|cir))?$~', $item->url ) );
					}
				)
			);
		}
		$clean = $this->fe->current_clean_url();
		foreach ( $items as $item ) {
			if ( ! isset( $item->url ) || ! preg_match( '~#(pismo|nwp-pismo-prekidac)(?:-(lat|cir))?$~', $item->url, $m ) ) {
				continue;
			}
			$target         = ! empty( $m[2] ) ? $m[2] : NWP_Pismo::other( $this->p->script );
			$item->url      = $this->switch_url( $target, $clean );
			$default_titles = array( '#pismo', 'pismo', 'Pismo', 'Script', '#' );
			if ( in_array( trim( $item->title ), $default_titles, true ) || '' === trim( $item->title ) || empty( $m[2] ) ) {
				$item->title = NWP_Pismo_Settings::get( 'label_' . $target );
			}
			$item->classes   = (array) $item->classes;
			$item->classes[] = 'nwp-pismo-skip';
			$item->classes[] = 'nwp-pismo-menu-switch';
			$item->classes[] = 'nwp-pismo-menu-' . $target;
			if ( $serbian && $target === $this->p->script ) {
				$item->classes[] = 'current-menu-item';
			}
			$item->nwp_pismo_script = $target;
		}
		return $items;
	}

	/**
	 * Mark switcher menu links.
	 *
	 * @param array   $atts Attributes.
	 * @param WP_Post $item Item.
	 * @return array
	 */
	public function menu_link_attributes( $atts, $item ) {
		if ( ! empty( $item->nwp_pismo_script ) ) {
			$atts['data-nwp-pismo-switch'] = '1';
			$atts['hreflang']              = 'lat' === $item->nwp_pismo_script ? 'sr-Latn' : 'sr-Cyrl';
			$atts['translate']             = 'no';
			if ( 'cookie' === NWP_Pismo_Settings::get( 'mode' ) ) {
				$atts['rel'] = 'nofollow';
			}
		}
		return $atts;
	}

	/* ------------------------------------------------------------------
	 * Block & widget
	 * ------------------------------------------------------------------ */

	/**
	 * Register the switcher block.
	 */
	public function register_block() {
		wp_register_script(
			'nwp-pismo-block',
			NWP_Pismo::asset( 'js/block.js' ),
			array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render', 'wp-i18n' ),
			NWP_PISMO_VERSION,
			true
		);
		wp_set_script_translations( 'nwp-pismo-block', 'nikolic-serbian-cyrillic-latin' );
		register_block_type( NWP_PISMO_DIR . 'blocks/prekidac', array( 'render_callback' => array( $this, 'render_block' ) ) );
	}

	/**
	 * Render the switcher block.
	 *
	 * @param array $attrs Attributes.
	 * @return string
	 */
	public function render_block( $attrs ) {
		$style = isset( $attrs['variant'] ) && in_array( $attrs['variant'], array( 'links', 'pill', 'toggle', 'dropdown' ), true ) ? $attrs['variant'] : 'links';
		$html  = $this->switcher( array( 'style' => $style ) );
		if ( '' === $html && NWP_Pismo_Settings::single_script() ) {
			return '';
		}
		return '<div ' . get_block_wrapper_attributes() . '>' . $html . '</div>';
	}

	/**
	 * Classic widget.
	 */
	public function register_widget() {
		require_once NWP_PISMO_DIR . 'includes/class-nwp-pismo-widget.php';
		register_widget( 'NWP_Pismo_Widget' );
	}
}
