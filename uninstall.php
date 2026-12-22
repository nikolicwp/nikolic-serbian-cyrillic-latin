<?php
/**
 * Uninstall the plugin.
 *
 * Nothing of yours is deleted unless "Delete all data when the plugin is deleted" (Settings →
 * Advanced) is on: settings, your dictionary, image pairs and the records that redirect old
 * addresses stay, so a reinstalled plugin works as before. Only temporary data goes.
 * With the switch on, everything is deleted. Content is never changed.
 *
 * @package NWP_Pismo
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Remove the plugin data of the current site.
 *
 * @return bool Everything was deleted (user preferences go too).
 */
$nwp_pismo_uninstall_site = static function () {
	$settings = get_option( 'nwp_pismo_settings', array() );
	$all      = is_array( $settings ) && ! empty( $settings['delete_all'] );

	// Temporary data, always: rate counters, the flags of a new installation and of the converter.
	foreach ( array( 'nwp_pismo_tool_all', 'nwp_pismo_tool_call', 'nwp_pismo_live_all', 'nwp_pismo_live_call', 'nwp_pismo_pending', 'nwp_pismo_converter' ) as $nwp_pismo_o ) {
		delete_option( $nwp_pismo_o );
	}
	global $wpdb;
	$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\_transient\_nwp\_pismo\_%' OR option_name LIKE '\_transient\_timeout\_nwp\_pismo\_%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	delete_option( 'rewrite_rules' ); // Rebuilt on the next request without the plugin.

	if ( ! $all ) {
		return false;
	}

	delete_option( 'nwp_pismo_settings' );
	delete_option( 'nwp_pismo_reviewed' );
	delete_option( 'nwp_pismo_scan' );
	delete_option( 'nwp_pismo_fontcheck' );
	delete_option( 'nwp_pismo_latin_bases' );
	delete_option( 'nwp_pismo_flush_rules' );
	delete_option( 'nwp_pismo_wc_bases' ); // The shop keeps whichever addresses were chosen.
	delete_option( 'nwp_pismo_media_map' );
	delete_option( 'nwp_pismo_dictionary' );
	delete_option( 'nwp_pismo_version' );
	delete_option( 'widget_nwp_pismo_switcher' ); // Settings of the switcher widget (WordPress removes the widget from the sidebars itself).

	delete_metadata( 'post', 0, '_nwp_pismo_backup', '', true );
	delete_metadata( 'post', 0, '_nwp_pismo_old_slug', '', true );
	delete_metadata( 'term', 0, '_nwp_pismo_old_slug', '', true );
	delete_metadata( 'post', 0, '_nwp_pismo_slug_tool', '', true );
	delete_metadata( 'term', 0, '_nwp_pismo_slug_tool', '', true );
	delete_metadata( 'post', 0, '_nwp_pismo_skip', '', true );
	// Titles, excerpts and meta descriptions written by hand for each script.
	foreach ( array( 'title', 'excerpt', 'desc' ) as $nwp_pismo_f ) {
		foreach ( array( 'cir', 'lat' ) as $nwp_pismo_s ) {
			delete_metadata( 'post', 0, '_nwp_pismo_' . $nwp_pismo_f . '_' . $nwp_pismo_s, '', true );
		}
	}
	// Switcher items of the menus (Appearance → Menus).
	$nwp_pismo_items = get_posts(
		array(
			'post_type'      => 'nav_menu_item',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'meta_key'       => '_menu_item_type', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'     => 'nwp_pismo', // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
	foreach ( $nwp_pismo_items as $nwp_pismo_item ) {
		wp_delete_post( $nwp_pismo_item, true );
	}
	delete_metadata( 'post', 0, '_nwp_pismo_script', '', true ); // Orders stored as posts.
	delete_metadata( 'post', 0, '_nwp_pismo_pair', '', true );
	delete_metadata( 'post', 0, '_nwp_pismo_missing', '', true );
	// Orders in the WooCommerce HPOS tables.
	$orders_meta = $wpdb->prefix . 'wc_orders_meta';
	if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $orders_meta ) ) === $orders_meta ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- once, when the plugin is deleted.
		$wpdb->delete( $orders_meta, array( 'meta_key' => '_nwp_pismo_script' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	}
	return true;
};

$nwp_pismo_all = false;
if ( is_multisite() ) {
	$nwp_pismo_sites = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $nwp_pismo_sites as $nwp_pismo_site ) {
		switch_to_blog( $nwp_pismo_site );
		$nwp_pismo_all = $nwp_pismo_uninstall_site() || $nwp_pismo_all;
		restore_current_blog();
	}
} else {
	$nwp_pismo_all = $nwp_pismo_uninstall_site();
}

// User preferences are network-wide: deleted once, after the sites.
if ( $nwp_pismo_all ) {
	foreach ( array( 'nwp_pismo_admin_script', 'nwp_pismo_menu_box_shown', 'nwp_pismo_words_per_page', 'nwp_pismo_scan_per_page', 'nwp_pismo_setup_dismissed' ) as $nwp_pismo_m ) {
		delete_metadata( 'user', 0, $nwp_pismo_m, '', true );
	}
}
