<?php
/**
 * Fonts: both scripts need letters the font may not load.
 *
 * - Google Fonts loaded the old way (fonts.googleapis.com/css?family=…) send only the basic
 *   Latin letters unless the Cyrillic and č ć š ž đ parts are asked for: they are added.
 *   (The new way, /css2, already sends every part and the browser downloads only what a
 *   page uses, so the site does not get slower.)
 * - Tools → Check fonts (in the dashboard only, never on the site) reports fonts without
 *   Cyrillic or č ć š ž đ; its warnings are shown as notices on the screens of the plugin.
 *
 * @package NWP_Pismo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Fonts.
 */
class NWP_Pismo_Fonts {

	/** Option with the last font check. */
	const OPTION = 'nwp_pismo_fontcheck';

	/** Parts of Google Fonts needed for Serbian in both scripts. */
	const SUBSETS = array( 'latin', 'latin-ext', 'cyrillic', 'cyrillic-ext' );

	/**
	 * Popular Google Fonts that have Cyrillic: when one of them is missing Cyrillic on the site,
	 * the site loads it without Cyrillic (the font itself is fine).
	 */
	const WITH_CYRILLIC = array( 'roboto', 'roboto condensed', 'roboto slab', 'roboto mono', 'roboto flex', 'open sans', 'montserrat', 'inter', 'noto sans', 'noto serif', 'pt sans', 'pt serif', 'pt sans narrow', 'source sans 3', 'source sans pro', 'source serif 4', 'rubik', 'nunito', 'raleway', 'lora', 'merriweather', 'oswald', 'ubuntu', 'fira sans', 'fira sans condensed', 'exo 2', 'comfortaa', 'manrope', 'jost', 'ibm plex sans', 'ibm plex serif', 'play', 'eb garamond', 'cormorant garamond', 'cormorant', 'playfair display', 'alegreya', 'alegreya sans', 'arimo', 'tinos', 'commissioner', 'golos text', 'onest', 'unbounded', 'literata', 'montserrat alternates', 'yanone kaffeesatz', 'prata', 'philosopher', 'marmelad', 'russo one', 'kurale', 'geologica', 'wix madefor text', 'wix madefor display' );

	/**
	 * Hooks (site side).
	 */
	public static function init() {
		if ( NWP_Pismo_Settings::get( 'font_subsets' ) && ! is_admin() ) {
			add_filter( 'style_loader_src', array( __CLASS__, 'fix_url' ), 20 );
		}
		add_action( 'rest_api_init', array( __CLASS__, 'rest' ) );
	}

	/**
	 * REST: the dashboard saves the result of the font check.
	 */
	public static function rest() {
		NWP_Pismo::rest_route(
			'/fontcheck',
			array(
				'methods'             => 'POST',
				'permission_callback' => static function () {
					return current_user_can( 'manage_options' );
				},
				'callback'            => static function ( WP_REST_Request $req ) {
					$r = self::save( (array) $req->get_param( 'fonts' ) );
					return array(
						'saved'    => true,
						'warnings' => self::warnings(),
						'time'     => $r['time'],
					);
				},
			)
		);
	}

	/**
	 * Old Google Fonts address: ask also for Cyrillic and č ć š ž đ.
	 *
	 * @param string $url Stylesheet address.
	 * @return string
	 */
	public static function fix_url( $url ) {
		if ( ! is_string( $url ) || false === stripos( $url, 'fonts.googleapis.com/css?' ) ) {
			return $url;
		}
		$amp   = ( false !== strpos( $url, '&#038;' ) ) ? '&#038;' : ( ( false !== strpos( $url, '&amp;' ) ) ? '&amp;' : '&' );
		$plain = str_replace( array( '&#038;', '&amp;' ), '&', $url );
		$pos   = strpos( $plain, '?' );
		$base  = substr( $plain, 0, $pos );
		$parts = explode( '&', substr( $plain, $pos + 1 ) );
		$have  = array();
		$keep  = array();
		foreach ( $parts as $p ) {
			if ( '' === $p ) {
				continue;
			}
			if ( 0 === stripos( $p, 'text=' ) ) {
				return $url; // Only the listed letters are wanted (e.g. a logo): leave as it is.
			}
			if ( 0 === stripos( $p, 'subset=' ) ) {
				$have = array_merge( $have, explode( ',', strtolower( rawurldecode( substr( $p, 7 ) ) ) ) );
				continue;
			}
			$keep[] = $p;
		}
		$subsets = array_values( array_unique( array_filter( array_merge( array_map( 'trim', $have ), self::SUBSETS ) ) ) );
		$keep[]  = 'subset=' . implode( ',', $subsets );
		return $base . '?' . implode( $amp, $keep );
	}

	/**
	 * The same for addresses written directly in the page (and @import in <style>).
	 * Runs only inside the page processing the plugin already does – no extra pass.
	 *
	 * @param string $html Page HTML.
	 * @return string
	 */
	public static function fix_html( $html ) {
		if ( ! NWP_Pismo_Settings::get( 'font_subsets' ) || false === stripos( $html, 'fonts.googleapis.com/css?' ) ) {
			return $html;
		}
		$out = preg_replace_callback(
			'~(?:https?:)?//fonts\.googleapis\.com/css\?[^"\'\s<>)]+~i',
			static function ( $m ) {
				return self::fix_url( $m[0] );
			},
			$html
		);
		return is_string( $out ) ? $out : $html;
	}

	/* ------------------------------------------------------------------
	 * Font check (dashboard)
	 * ------------------------------------------------------------------ */

	/**
	 * What the check result belongs to: the theme and its version.
	 *
	 * @return string
	 */
	public static function signature() {
		$t = wp_get_theme();
		return get_stylesheet() . '@' . $t->get( 'Version' );
	}

	/**
	 * Save a check result sent by the dashboard.
	 *
	 * @param array $fonts Fonts: name, roles, cyr (missing letters), lat (missing letters), unknown.
	 * @return array Saved result.
	 */
	public static function save( $fonts ) {
		$clean = array();
		foreach ( array_slice( (array) $fonts, 0, 12 ) as $f ) {
			if ( ! is_array( $f ) || empty( $f['name'] ) ) {
				continue;
			}
			$letters = static function ( $v ) {
				return array_slice( array_map( 'sanitize_text_field', array_map( 'strval', (array) $v ) ), 0, 20 );
			};
			$clean[] = array(
				'name'    => sanitize_text_field( (string) $f['name'] ),
				'roles'   => $letters( isset( $f['roles'] ) ? $f['roles'] : array() ),
				'cyr'     => $letters( isset( $f['cyr'] ) ? $f['cyr'] : array() ),
				'lat'     => $letters( isset( $f['lat'] ) ? $f['lat'] : array() ),
				'unknown' => ! empty( $f['unknown'] ),
			);
		}
		$r = array(
			'time'  => time(),
			'sig'   => self::signature(),
			'fonts' => $clean,
		);
		update_option( self::OPTION, $r, false );
		return $r;
	}

	/**
	 * Does the font itself have Cyrillic (a known Google Font)?
	 *
	 * @param string $name Font name.
	 * @return bool
	 */
	public static function known_cyrillic( $name ) {
		return in_array( strtolower( trim( $name ) ), self::WITH_CYRILLIC, true );
	}

	/**
	 * Warnings from the last check.
	 *
	 * @return string[]
	 */
	public static function warnings() {
		$r = get_option( self::OPTION, array() );
		if ( empty( $r['fonts'] ) ) {
			return array();
		}
		$out = array();
		foreach ( $r['fonts'] as $f ) {
			if ( ! empty( $f['unknown'] ) || ( ! $f['cyr'] && ! $f['lat'] ) ) {
				continue;
			}
			$known   = self::known_cyrillic( $f['name'] );
			$issues  = array();
			$advice  = array();
			$letters = implode( ' ', array_values( array_unique( array_map( 'mb_strtolower', $f['lat'] ) ) ) );
			if ( $f['cyr'] ) {
				$issues[] = $known ? __( 'Cyrillic is not loaded (the font has it)', 'nikolic-serbian-cyrillic-latin' ) : __( 'no Cyrillic letters', 'nikolic-serbian-cyrillic-latin' );
			}
			if ( $f['lat'] ) {
				/* translators: %s: missing letters, e.g. č ć š ž đ */
				$issues[] = $known ? sprintf( __( '%s not loaded', 'nikolic-serbian-cyrillic-latin' ), $letters ) : sprintf( __( 'no %s', 'nikolic-serbian-cyrillic-latin' ), $letters );
			}
			if ( $known ) {
				$advice[] = __( 'Turn on Cyrillic and Latin Extended (latin-ext) where the fonts are loaded (theme settings or "load fonts locally").', 'nikolic-serbian-cyrillic-latin' );
			} else {
				$advice[] = __( 'Choose a font that has them, e.g. Roboto, Open Sans, Montserrat, Inter or Noto Sans.', 'nikolic-serbian-cyrillic-latin' );
			}
			$out[] = sprintf(
				/* translators: 1: font name, 2: where it is used, 3: what is missing, 4: what to do */
				__( 'Font %1$s%2$s: %3$s. These letters are shown in another font. %4$s', 'nikolic-serbian-cyrillic-latin' ),
				$f['name'],
				$f['roles'] ? ' (' . implode( ', ', $f['roles'] ) . ')' : '',
				implode( ', ', $issues ),
				implode( ' ', $advice )
			);
		}
		return $out;
	}
}
