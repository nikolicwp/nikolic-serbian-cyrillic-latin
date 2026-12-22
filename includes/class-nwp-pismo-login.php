<?php
/**
 * Script switcher on the login page (wp-login.php: log in, lost password, reset, register, log out).
 *
 * @package NWP_Pismo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Login page switcher.
 */
class NWP_Pismo_Login {

	/**
	 * Plugin.
	 *
	 * @var NWP_Pismo
	 */
	protected $p;

	/**
	 * Constructor.
	 *
	 * @param NWP_Pismo $p Plugin.
	 */
	public function __construct( $p ) {
		$this->p = $p;
		add_action( 'login_init', array( $this, 'handle_switch' ), 1 );
		// In the line of WordPress under the form ("← Go to site"), so it takes the look of the login page.
		add_filter( 'login_site_html_link', array( $this, 'add_links' ) );
	}

	/**
	 * Is the switcher shown on this login page?
	 *
	 * @return bool
	 */
	public static function enabled() {
		global $interim_login;
		if ( ! NWP_Pismo_Settings::get( 'login_switcher' ) || ! empty( $interim_login ) ) {
			return false;
		}
		$locale = determine_locale();
		$show   = NWP_Pismo_Multilingual::is_serbian_code( $locale ) && ( '' !== NWP_Pismo_Multilingual::plugin() || NWP_Pismo_Multilingual::site_is_serbian() );
		/**
		 * Filters whether the script switcher is shown on the login page.
		 *
		 * @param bool   $show   Shown (the setting is on and the login page is in Serbian).
		 * @param string $locale Language of the login page.
		 */
		return (bool) apply_filters( 'nwp_pismo_login_switcher', $show, $locale );
	}

	/**
	 * ?nwp_pismo=lat|cir on the login page → remember the script and reload the same page without it.
	 */
	public function handle_switch() {
		if ( ! isset( $_GET[ NWP_Pismo::QUERY_ARG ] ) || 'GET' !== NWP_Pismo::request_method() ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		$s = sanitize_key( wp_unslash( $_GET[ NWP_Pismo::QUERY_ARG ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! NWP_Pismo::valid( $s ) || ! self::enabled() ) { // Switcher off (or the page not in Serbian): nothing is remembered.
			return;
		}
		if ( ! NWP_Pismo_Settings::single_script() ) {
			NWP_Pismo::set_cookie( $s );
		}
		nocache_headers();
		wp_safe_redirect( remove_query_arg( NWP_Pismo::QUERY_ARG, self::current_url() ), 302, 'Nikolic Serbian Cyrillic and Latin' );
		exit;
	}

	/**
	 * Address of the current login page (with its query: action, redirect_to, wp_lang …).
	 *
	 * @return string
	 */
	protected static function current_url() {
		$uri = NWP_Pismo::request_uri();
		$q   = (string) wp_parse_url( $uri, PHP_URL_QUERY );
		$url = wp_login_url();
		$url = (string) strtok( $url, '?' );
		return '' !== $q ? $url . '?' . $q : $url;
	}

	/**
	 * "Ћирилица | Latinica" in the line of WordPress under the login form, after "← Go to site".
	 *
	 * @param string $html The link of WordPress back to the site.
	 * @return string
	 */
	public function add_links( $html ) {
		if ( ! self::enabled() ) {
			return $html;
		}
		$current = $this->p->script;
		$url     = self::current_url();
		$codes   = array(
			'cir' => 'sr-Cyrl',
			'lat' => 'sr-Latn',
		);
		$links   = array();
		foreach ( array( 'cir', 'lat' ) as $s ) {
			$label = esc_html( NWP_Pismo_Settings::get( 'label_' . $s ) );
			// The script of the page is plain text, the other one a link.
			$links[] = $s === $current
				? sprintf( '<span lang="%1$s" aria-current="true">%2$s</span>', esc_attr( $codes[ $s ] ), $label )
				: sprintf( '<a href="%1$s" hreflang="%2$s" lang="%2$s" rel="nofollow">%3$s</a>', esc_url( add_query_arg( NWP_Pismo::QUERY_ARG, $s, $url ) ), esc_attr( $codes[ $s ] ), $label );
		}
		return $html . '<br><span class="nwp-pismo-login nwp-pismo-skip notranslate" translate="no">' . implode( ' | ', $links ) . '</span>';
	}
}
