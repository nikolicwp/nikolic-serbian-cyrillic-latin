<?php
/**
 * Public API for themes and other plugins: functions and hooks named nwp_pismo_….
 *
 * @package NWP_Pismo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Script of the current request.
 *
 * @return string 'cir' or 'lat'.
 */
function nwp_pismo_current_script() {
	return NWP_Pismo::instance()->script;
}

/**
 * Is the current page shown in Latin?
 *
 * @return bool
 */
function nwp_pismo_is_latin() {
	return 'lat' === NWP_Pismo::instance()->script;
}

/**
 * Transliterate text.
 *
 * @param string $text   Text (plain or HTML).
 * @param string $script Target: 'lat' or 'cir'. Defaults to the current script.
 * @param bool   $html   Treat as HTML (skip tags, code ...).
 * @return string
 */
function nwp_pismo_transliterate( $text, $script = '', $html = false ) {
	$p      = NWP_Pismo::instance();
	$script = NWP_Pismo::valid( $script ) ? $script : $p->script;
	return $html ? $p->html( $script )->convert( (string) $text ) : $p->text( $text, $script );
}

/**
 * URL of the current page (or given clean URL) in a script.
 *
 * @param string      $script 'lat' or 'cir'.
 * @param string|null $url    Optional URL without script prefix.
 * @return string
 */
function nwp_pismo_url( $script, $url = null ) {
	$fe = NWP_Pismo::instance()->frontend;
	if ( ! $fe ) {
		return null === $url ? esc_url_raw( home_url( add_query_arg( array() ) ) ) : $url;
	}
	return $fe->url_for( $script, $url );
}

/**
 * Print the script switcher.
 *
 * @param string $style links|pill|toggle|dropdown.
 */
function nwp_pismo_switcher( $style = 'links' ) {
	$fe = NWP_Pismo::instance()->frontend;
	if ( $fe ) {
		echo $fe->switcher( array( 'style' => $style ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}
