<?php
/**
 * WP-CLI commands.
 *
 * @package NWP_Pismo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Serbian Cyrillic ↔ Latin transliteration.
 */
class NWP_Pismo_CLI {

	/**
	 * Transliterate text.
	 *
	 * ## OPTIONS
	 *
	 * <text>
	 * : Text to convert.
	 *
	 * [--to=<script>]
	 * : lat or cir.
	 * ---
	 * default: lat
	 * ---
	 *
	 * ## EXAMPLES
	 *
	 *     wp nwp-pismo convert "Nadživeti džep" --to=cir
	 *
	 * @param array $args  Args.
	 * @param array $assoc Assoc args.
	 */
	public function convert( $args, $assoc ) {
		$to = 'cir' === $assoc['to'] ? 'cir' : 'lat';
		WP_CLI::line( NWP_Pismo::instance()->text( $args[0], $to ) );
	}

	/**
	 * Transliterate stored posts (title, content, excerpt). A backup is kept.
	 *
	 * ## OPTIONS
	 *
	 * --to=<script>
	 * : lat or cir.
	 *
	 * [--post_type=<types>]
	 * : Comma-separated post types.
	 * ---
	 * default: post,page
	 * ---
	 *
	 * [--dry-run]
	 * : Only count.
	 *
	 * @param array $args  Args.
	 * @param array $assoc Assoc args.
	 */
	public function posts( $args, $assoc ) {
		if ( ! NWP_Pismo_Multilingual::content_is_serbian() ) {
			WP_CLI::error( 'The original content of this site is not in Serbian.' );
		}
		$to      = 'cir' === $assoc['to'] ? 'cir' : 'lat';
		$dry     = ! empty( $assoc['dry-run'] );
		$content = NWP_Pismo::instance()->content();
		$ids     = get_posts(
			NWP_Pismo_Multilingual::query_args(
				array(
					'post_type'      => array_map( 'trim', explode( ',', $assoc['post_type'] ) ),
					'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
					'posts_per_page' => -1,
					'fields'         => 'ids',
				)
			)
		);
		$n       = 0;
		$bar     = \WP_CLI\Utils\make_progress_bar( 'Converting', count( $ids ) );
		foreach ( $ids as $id ) {
			if ( true === $content->convert_post( $id, $to, array( 'title', 'content', 'excerpt' ), $dry ) ) {
				++$n;
			}
			$bar->tick();
		}
		$bar->finish();
		WP_CLI::success( sprintf( '%s: %d / %d', $dry ? 'Would change' : 'Changed', $n, count( $ids ) ) );
	}

	/**
	 * Restore posts from the backup saved before transliteration.
	 *
	 * @param array $args  Args.
	 * @param array $assoc Assoc args.
	 */
	public function restore( $args, $assoc ) {
		$content = NWP_Pismo::instance()->content();
		$ids     = get_posts(
			NWP_Pismo_Multilingual::query_args(
				array(
					'post_type'      => 'any',
					'post_status'    => 'any',
					'posts_per_page' => -1,
					'fields'         => 'ids',
					'meta_key'       => NWP_Pismo_Content::BACKUP_META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- only posts with a backup copy (admin tool).
				)
			)
		);
		$n       = 0;
		foreach ( $ids as $id ) {
			$n += $content->restore_post( $id ) ? 1 : 0;
		}
		WP_CLI::success( sprintf( 'Restored: %d', $n ) );
	}

	/**
	 * Convert Cyrillic slugs of posts and terms to Latin (old URLs redirect with 301).
	 *
	 * [--post_type=<types>]
	 * : Comma-separated post types.
	 * ---
	 * default: post,page
	 * ---
	 *
	 * [--terms]
	 * : Also convert category/tag slugs.
	 *
	 * [--dry-run]
	 * : Only count.
	 *
	 * @param array $args  Args.
	 * @param array $assoc Assoc args.
	 */
	public function slugs( $args, $assoc ) {
		$dry = ! empty( $assoc['dry-run'] );
		$ids = get_posts(
			NWP_Pismo_Multilingual::query_args(
				array(
					'post_type'      => array_map( 'trim', explode( ',', $assoc['post_type'] ) ),
					'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
					'posts_per_page' => -1,
					'fields'         => 'ids',
				)
			)
		);
		$n   = 0;
		foreach ( $ids as $id ) {
			$n += NWP_Pismo_Slugs::convert_post_slug( $id, $dry ) ? 1 : 0;
		}
		WP_CLI::log( sprintf( 'Posts: %d', $n ) );
		if ( ! empty( $assoc['terms'] ) ) {
			$terms = get_terms(
				NWP_Pismo_Multilingual::query_args(
					array(
						'taxonomy'   => array_values( get_taxonomies( array( 'public' => true ) ) ),
						'hide_empty' => false,
					)
				)
			);
			$t     = 0;
			foreach ( is_wp_error( $terms ) ? array() : $terms as $term ) {
				$t += NWP_Pismo_Slugs::convert_term_slug( $term->term_id, $term->taxonomy, $dry ) ? 1 : 0;
			}
			WP_CLI::log( sprintf( 'Terms: %d', $t ) );
		}
		WP_CLI::success( $dry ? 'Dry run finished.' : 'Done.' );
	}

	/**
	 * Check the site's words: Latin words the dictionary does not know and words that would stay in
	 * Latin or be converted by guess (the same check as Dictionary → Check words on your site), for agencies and CI.
	 *
	 * ## OPTIONS
	 *
	 * [--format=<format>]
	 * : table, csv, json, count or ids.
	 * ---
	 * default: table
	 * ---
	 *
	 * [--reason=<reasons>]
	 * : Only these reasons, comma-separated (unknown, english, foreign, restored, converted …).
	 *
	 * [--min-count=<n>]
	 * : Only words that appear at least n times.
	 * ---
	 * default: 1
	 * ---
	 *
	 * ## EXAMPLES
	 *
	 *     wp nwp-pismo check --format=csv > reci.csv
	 *     wp nwp-pismo check --reason=unknown --min-count=3
	 *
	 * @param array $args  Args.
	 * @param array $assoc Assoc args.
	 */
	public function check( $args, $assoc ) {
		if ( ! NWP_Pismo_Multilingual::content_is_serbian() && ! NWP_Pismo_Multilingual::translation_tables() ) {
			WP_CLI::error( 'The content of this site is not Serbian, so there is nothing to check.' );
		}
		$scan    = new NWP_Pismo_Scan( NWP_Pismo::instance() );
		$reasons = isset( $assoc['reason'] ) ? array_filter( array_map( 'trim', explode( ',', (string) $assoc['reason'] ) ) ) : array();
		$min     = max( 1, (int) ( isset( $assoc['min-count'] ) ? $assoc['min-count'] : 1 ) );
		$words   = array();
		$offset  = 0;
		do {
			$req = new WP_REST_Request( 'GET', '/' . NWP_Pismo::REST_NS . '/scan' );
			$req->set_param( 'offset', $offset );
			$res = $scan->rest_scan( $req );
			if ( is_wp_error( $res ) ) {
				WP_CLI::error( $res->get_error_message() );
			}
			foreach ( (array) $res['words'] as $w ) {
				$key = NWP_Pismo_Transliterator::lower( $w['word'] );
				if ( isset( $words[ $key ] ) ) {
					$words[ $key ]['count'] += (int) $w['count'];
					$words[ $key ]['posts']  = array_values( array_unique( array_merge( $words[ $key ]['posts'], (array) $w['sources'] ) ) );
				} else {
					$words[ $key ] = array(
						'word'    => $w['word'],
						'result'  => $w['result'],
						'reason'  => $w['reason'],
						'count'   => (int) $w['count'],
						'context' => $w['context'],
						'posts'   => array_values( (array) $w['sources'] ),
					);
				}
			}
			$offset = isset( $res['next'] ) ? $res['next'] : null;
		} while ( null !== $offset );

		$rows = array();
		foreach ( $words as $w ) {
			if ( $w['count'] < $min || ( $reasons && ! in_array( $w['reason'], $reasons, true ) ) ) {
				continue;
			}
			$w['posts'] = implode( ' ', $w['posts'] );
			$rows[]     = $w;
		}
		usort(
			$rows,
			static function ( $a, $b ) {
				$by_count = $b['count'] <=> $a['count'];
				return $by_count ? $by_count : strcmp( $a['word'], $b['word'] );
			}
		);
		$format = isset( $assoc['format'] ) ? $assoc['format'] : 'table';
		if ( 'count' === $format ) {
			WP_CLI::line( count( $rows ) );
			return;
		}
		if ( 'ids' === $format ) {
			WP_CLI::line( implode( ' ', wp_list_pluck( $rows, 'word' ) ) );
			return;
		}
		WP_CLI\Utils\format_items( $format, $rows, array( 'word', 'result', 'reason', 'count', 'posts', 'context' ) );
	}
}

WP_CLI::add_command( 'nwp-pismo', 'NWP_Pismo_CLI' );
