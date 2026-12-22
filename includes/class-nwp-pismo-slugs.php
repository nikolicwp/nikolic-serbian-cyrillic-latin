<?php
/**
 * Page addresses (slugs): existing Cyrillic addresses are never changed silently, addresses changed
 * by hand keep redirecting (301), and the address tools change Cyrillic addresses to Latin and back.
 *
 * @package NWP_Pismo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Slugs.
 */
final class NWP_Pismo_Slugs {

	/** Post and term meta: the old (Cyrillic) address that redirects to the new one. */
	const OLD_SLUG = '_nwp_pismo_old_slug';

	/** Set when the tool (not the user) changed the slug: only those are put back. */
	const TOOL_SLUG = '_nwp_pismo_slug_tool';

	/**
	 * Set while the address tools change addresses on purpose.
	 *
	 * @var bool
	 */
	public static $converting = false;

	/**
	 * Latin addresses made from Cyrillic input during this request (address → true).
	 *
	 * @var array
	 */
	public static $from_cyrillic = array();

	/**
	 * Did this address come from Cyrillic input (the old address sent back by a form)?
	 *
	 * @param string $slug Slug.
	 * @return bool
	 */
	public static function came_from_cyrillic( $slug ) {
		$slug = (string) $slug;
		return isset( self::$from_cyrillic[ $slug ] ) || isset( self::$from_cyrillic[ preg_replace( '~-\d+$~', '', $slug ) ] );
	}

	/**
	 * Is a stored (percent-encoded) slug Cyrillic?
	 *
	 * @param string $slug Slug.
	 * @return bool
	 */
	public static function is_cyrillic_slug( $slug ) {
		return '' !== (string) $slug && NWP_Pismo_Transliterator::has_cyrillic( urldecode( (string) $slug ) );
	}

	/**
	 * Would the new slug be only our automatic Latin form of the old Cyrillic one?
	 *
	 * @param string $old Old slug (stored form).
	 * @param string $new_slug New slug.
	 * @return bool
	 */
	public static function is_automatic_latin( $old, $new_slug ) {
		$expected = sanitize_title( NWP_Pismo_Transliterator::to_latin( urldecode( $old ) ) );
		return '' !== $expected && ( $new_slug === $expected || (bool) preg_match( '~^' . preg_quote( $expected, '~' ) . '-\d+$~', (string) $new_slug ) );
	}

	/**
	 * Saving a post with an existing Cyrillic address (classic editor, Quick Edit, REST) keeps that address.
	 * Only the address tools or a real change by the user change it.
	 *
	 * @param array $data    Post data to save.
	 * @param array $postarr Raw post data.
	 * @return array
	 */
	public static function keep_cyrillic_slug( $data, $postarr ) {
		$id = isset( $postarr['ID'] ) ? (int) $postarr['ID'] : 0;
		if ( self::$converting || ! $id || empty( $data['post_name'] ) ) {
			return $data;
		}
		$old = get_post_field( 'post_name', $id, 'raw' );
		$raw = isset( $postarr['post_name'] ) ? (string) $postarr['post_name'] : '';
		// The form sent the old Cyrillic address back unchanged (a Latin address typed by the user is respected).
		$echo = ( '' === $raw || $raw === $old || NWP_Pismo_Transliterator::has_cyrillic( urldecode( $raw ) ) || self::came_from_cyrillic( $data['post_name'] ) );
		if ( $echo && self::is_cyrillic_slug( $old ) && $data['post_name'] !== $old && self::is_automatic_latin( $old, $data['post_name'] ) ) {
			$data['post_name'] = $old;
		}
		return $data;
	}

	/**
	 * An address changed by hand from Cyrillic: the old address keeps working (301).
	 * WordPress does this itself only for posts, not for pages and other hierarchical types.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $after   Post after.
	 * @param WP_Post $before  Post before.
	 */
	public static function remember_old_slug( $post_id, $after, $before ) {
		if ( self::$converting || ! $before || 'publish' !== $before->post_status || $before->post_name === $after->post_name || ! self::is_cyrillic_slug( $before->post_name ) ) {
			return;
		}
		if ( ! in_array( $before->post_name, (array) get_post_meta( $post_id, self::OLD_SLUG, false ), true ) ) {
			add_post_meta( $post_id, self::OLD_SLUG, $before->post_name );
		}
	}

	/**
	 * Same for categories, tags and other terms.
	 *
	 * @param array  $data     Term data to save.
	 * @param int    $term_id  Term ID.
	 * @param string $taxonomy Taxonomy.
	 * @param array  $args     Raw arguments.
	 * @return array
	 */
	public static function keep_cyrillic_term_slug( $data, $term_id, $taxonomy, $args = array() ) {
		if ( self::$converting || empty( $data['slug'] ) ) {
			return $data;
		}
		$term = get_term( $term_id, $taxonomy );
		if ( ! $term || is_wp_error( $term ) || ! self::is_cyrillic_slug( $term->slug ) || $data['slug'] === $term->slug ) {
			return $data;
		}
		$raw  = isset( $args['slug'] ) ? (string) $args['slug'] : '';
		$echo = ( '' === $raw || $raw === $term->slug || NWP_Pismo_Transliterator::has_cyrillic( urldecode( $raw ) ) || self::came_from_cyrillic( $data['slug'] ) );
		if ( $echo && self::is_automatic_latin( $term->slug, $data['slug'] ) ) {
			$data['slug'] = $term->slug;
		} elseif ( ! in_array( $term->slug, (array) get_term_meta( $term_id, self::OLD_SLUG, false ), true ) ) {
			add_term_meta( $term_id, self::OLD_SLUG, $term->slug );
		}
		return $data;
	}

	/**
	 * Convert a Cyrillic post slug to Latin (old URL keeps working via 301).
	 *
	 * @param int  $post_id Post ID.
	 * @param bool $dry_run Only report.
	 * @return bool
	 */
	public static function convert_post_slug( $post_id, $dry_run = false ) {
		$post = get_post( $post_id );
		if ( ! $post || '' === $post->post_name ) {
			return false;
		}
		$decoded = urldecode( $post->post_name );
		if ( ! NWP_Pismo_Transliterator::has_cyrillic( $decoded ) ) {
			return false;
		}
		if ( $dry_run ) {
			return true;
		}
		$slug = sanitize_title( NWP_Pismo_Transliterator::to_latin( $decoded ) );
		$slug = wp_unique_post_slug( $slug, $post_id, $post->post_status, $post->post_type, $post->post_parent );
		add_post_meta( $post_id, self::OLD_SLUG, $post->post_name );
		update_post_meta( $post_id, self::TOOL_SLUG, 1 );
		self::$converting = true;
		$res              = wp_update_post(
			array(
				'ID'        => $post_id,
				'post_name' => $slug,
			),
			true
		);
		self::$converting = false;
		return ! is_wp_error( $res );
	}

	/**
	 * Convert a Cyrillic term slug to Latin.
	 *
	 * @param int    $term_id  Term ID.
	 * @param string $taxonomy Taxonomy.
	 * @param bool   $dry_run  Only report.
	 * @return bool
	 */
	public static function convert_term_slug( $term_id, $taxonomy, $dry_run = false ) {
		$term = get_term( $term_id, $taxonomy );
		if ( ! $term || is_wp_error( $term ) ) {
			return false;
		}
		$decoded = urldecode( $term->slug );
		if ( ! NWP_Pismo_Transliterator::has_cyrillic( $decoded ) ) {
			return false;
		}
		if ( $dry_run ) {
			return true;
		}
		$slug = sanitize_title( NWP_Pismo_Transliterator::to_latin( $decoded ) );
		add_term_meta( $term_id, self::OLD_SLUG, $term->slug );
		update_term_meta( $term_id, self::TOOL_SLUG, 1 );
		self::$converting = true;
		$res              = wp_update_term( $term_id, $taxonomy, array( 'slug' => $slug ) );
		if ( is_wp_error( $res ) ) {
			$res = wp_update_term( $term_id, $taxonomy, array( 'slug' => $slug . '-' . $term_id ) );
		}
		self::$converting = false;
		return ! is_wp_error( $res );
	}

	/**
	 * Put back the Cyrillic addresses changed by the plugin (posts or terms), in batches.
	 *
	 * @param bool $terms Terms instead of posts.
	 * @param bool $dry   Only count.
	 * @return array
	 */
	public static function restore_slugs( $terms, $dry ) {
		global $wpdb;
		$batch = 20;
		// phpcs:disable WordPress.DB.DirectDatabaseQuery -- admin tool; slugs are written directly so the Latin-slug filter does not change them again.
		if ( $terms ) {
			// Only slugs the tool changed (TOOL_SLUG); an address the user changed by hand stays.
			$total = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(DISTINCT term_id) FROM {$wpdb->termmeta} WHERE meta_key = %s", self::TOOL_SLUG ) );
			$ids   = $dry ? array() : $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT term_id FROM {$wpdb->termmeta} WHERE meta_key = %s ORDER BY term_id ASC LIMIT %d", self::TOOL_SLUG, $batch ) );
		} else {
			$total = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(DISTINCT post_id) FROM {$wpdb->postmeta} WHERE meta_key = %s", self::TOOL_SLUG ) );
			$ids   = $dry ? array() : $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s ORDER BY post_id ASC LIMIT %d", self::TOOL_SLUG, $batch ) );
		}
		$chg = 0;
		foreach ( $ids as $id ) {
			$id = (int) $id;
			if ( $terms ) {
				$old  = get_term_meta( $id, self::OLD_SLUG, false );
				$term = get_term( $id );
				if ( $old && '' !== (string) $old[0] && $term && ! is_wp_error( $term ) ) {
					$slug = wp_unique_term_slug( (string) $old[0], $term ); // Another term may have taken it meanwhile.
					$wpdb->update( $wpdb->terms, array( 'slug' => $slug ), array( 'term_id' => $id ) );
					clean_term_cache( $id );
					++$chg;
				}
				delete_term_meta( $id, self::OLD_SLUG );
				delete_term_meta( $id, self::TOOL_SLUG );
			} else {
				$old = get_post_meta( $id, self::OLD_SLUG, false );
				if ( $old && '' !== (string) $old[0] ) {
					$post = get_post( $id );
					if ( $post ) {
						// Keep the Latin address working as well (WordPress redirects old slugs).
						add_post_meta( $id, '_wp_old_slug', $post->post_name );
					}
					$slug = $post ? wp_unique_post_slug( (string) $old[0], $id, $post->post_status, $post->post_type, $post->post_parent ) : (string) $old[0];
					$wpdb->update( $wpdb->posts, array( 'post_name' => $slug ), array( 'ID' => $id ) );
					clean_post_cache( $id );
					++$chg;
				}
				delete_post_meta( $id, self::OLD_SLUG );
				delete_post_meta( $id, self::TOOL_SLUG );
			}
		}
		// phpcs:enable
		return array(
			'total'   => $total,
			'done'    => $dry ? $total : $chg,
			'changed' => $dry ? $total : $chg,
			'next'    => ( ! $dry && $ids && $total > count( $ids ) ) ? 0 : null,
		);
	}

	/**
	 * 301 from old Cyrillic slugs.
	 */
	public static function old_slug_redirect() {
		if ( ! is_404() ) {
			return;
		}
		$path = wp_parse_url( NWP_Pismo::request_uri(), PHP_URL_PATH );
		if ( ! $path ) {
			return;
		}
		$segments = array_values( array_filter( explode( '/', trim( $path, '/' ) ), 'strlen' ) );
		if ( ! $segments ) {
			return;
		}
		$last    = end( $segments );
		$encoded = strtolower( rawurlencode( urldecode( $last ) ) );
		$slug    = strtolower( $last );
		if ( ! preg_match( '/%d[01]/i', $encoded ) ) {
			return;
		}
		$posts = get_posts(
			array(
				'post_type'        => 'any',
				'post_status'      => 'publish',
				'posts_per_page'   => 1,
				'fields'           => 'ids',
				'suppress_filters' => false,
				'meta_query'       => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- only on 404 pages with Cyrillic slugs.
					array(
						'key'     => self::OLD_SLUG,
						'value'   => array( $encoded, $slug ),
						'compare' => 'IN',
					),
				),
			)
		);
		$url   = $posts ? get_permalink( $posts[0] ) : '';
		if ( ! $url ) {
			$terms = get_terms(
				array(
					'hide_empty' => false,
					'number'     => 1,
					'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- only on 404 pages with Cyrillic slugs.
						array(
							'key'     => self::OLD_SLUG,
							'value'   => array( $encoded, $slug ),
							'compare' => 'IN',
						),
					),
				)
			);
			if ( ! is_wp_error( $terms ) && $terms ) {
				$link = get_term_link( $terms[0] );
				$url  = is_wp_error( $link ) ? '' : $link;
			}
		}
		if ( $url ) {
			if ( NWP_Pismo::instance()->prefixed ) {
				$url = NWP_Pismo::instance()->frontend->add_prefix( $url, NWP_Pismo::instance()->script, true );
			}
			NWP_Pismo_Frontend::$own_redirect = true;
			wp_safe_redirect( $url, 301, 'Nikolic Serbian Cyrillic and Latin' );
			exit;
		}
	}
}
