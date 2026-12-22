<?php
/**
 * Compatibility with other plugins (Jetpack, …): texts and addresses they build
 * outside the page HTML follow the script the visitor sees.
 *
 * @package NWP_Pismo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Third-party compatibility.
 */
class NWP_Pismo_Compat {

	/**
	 * Plugin.
	 *
	 * @var NWP_Pismo
	 */
	protected $p;

	/**
	 * Constructor.
	 *
	 * @param NWP_Pismo $plugin Plugin.
	 */
	public function __construct( NWP_Pismo $plugin ) {
		$this->p = $plugin;

		// Jetpack sharing buttons: the shared address and title are those of the version the visitor reads.
		add_filter( 'sharing_permalink', array( $this, 'share_url' ), 20 );
		add_filter( 'sharing_title', array( $this, 'share_title' ), 20 );

		// Contact Form 7 marks each form with the language it was created in (often en-US when the
		// site was first set up in English). On a Serbian page the form is part of the page.
		add_filter( 'do_shortcode_tag', array( $this, 'cf7_lang' ), 20, 2 );
	}

	/**
	 * Contact Form 7 on a Serbian page: drop a non-Serbian lang attribute from the form wrapper,
	 * so the form is shown in the visitor's script and takes the language of the page.
	 *
	 * @param string $output Shortcode output.
	 * @param string $tag    Shortcode name.
	 * @return string
	 */
	public function cf7_lang( $output, $tag ) {
		if ( ( 'contact-form-7' !== $tag && 'contact-form' !== $tag ) || ! is_string( $output ) || is_admin() || ! NWP_Pismo_Multilingual::is_serbian() ) {
			return $output;
		}
		$out = preg_replace_callback(
			'~(<div\s[^>]*class="wpcf7\s[^"]*"[^>]*?)\s(?:xml:)?lang="([a-zA-Z-]+)"~',
			static function ( $m ) {
				return NWP_Pismo_Multilingual::is_serbian_code( $m[2] ) ? $m[0] : $m[1];
			},
			$output,
			1
		);
		return is_string( $out ) ? $out : $output;
	}

	/**
	 * Is the visitor on the non-default script of a Serbian page?
	 *
	 * @return bool
	 */
	protected function on_other_script() {
		return $this->p->needs_conversion() && NWP_Pismo_Multilingual::is_serbian();
	}

	/**
	 * Shared address: /lat/… on the Latin version (/cir/… on the Cyrillic one).
	 *
	 * @param string $url URL.
	 * @return string
	 */
	public function share_url( $url ) {
		if ( ! is_string( $url ) || '' === $url || NWP_Pismo_Settings::get( 'default_script' ) === $this->p->script || ! $this->p->frontend ) {
			return $url;
		}
		return $this->p->frontend->url_for( $this->p->script, $url );
	}

	/**
	 * Shared title in the script of the page.
	 *
	 * @param string $title Title.
	 * @return string
	 */
	public function share_title( $title ) {
		if ( ! is_string( $title ) || '' === $title || ! $this->on_other_script() ) {
			return $title;
		}
		return $this->p->text( $title, $this->p->script );
	}
}
