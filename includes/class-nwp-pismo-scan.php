<?php
/**
 * Word checks: the dashboard scan for questionable words, the block editor panel
 * and adding words to "my dictionary".
 *
 * @package NWP_Pismo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Scan / check REST handlers.
 */
class NWP_Pismo_Scan {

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
	}

	/**
	 * Scan the site's Latin words (batches of posts; first batch also scans
	 * the rendered home page, site title, menus and terms).
	 *
	 * @param WP_REST_Request $req Request.
	 * @return array
	 */
	public function rest_scan( $req ) {
		if ( ! NWP_Pismo_Multilingual::content_is_serbian() ) {
			// An English site translated into Serbian: the Serbian words are in the translations.
			return NWP_Pismo_Multilingual::translation_tables() ? $this->rest_scan_translations( $req ) : NWP_Pismo_Content::not_serbian_error();
		}
		return NWP_Pismo_Multilingual::run_in_serbian(
			function () use ( $req ) {
				return $this->rest_scan_serbian( $req );
			}
		);
	}

	/**
	 * Scan Serbian content.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return array
	 */
	protected function rest_scan_serbian( $req ) {
		$offset = max( 0, (int) $req['offset'] );
		$batch  = 40;
		$texts  = array();

		if ( 0 === $offset ) {
			$texts[] = get_option( 'blogname' ) . ' ' . get_option( 'blogdescription' );
			// Rendered home page catches theme strings, menus, footer and widgets.
			$home = wp_remote_get(
				NWP_Pismo_Multilingual::serbian_home_url(),
				array(
					'timeout'   => 15,
					'cookies'   => array(),
					'sslverify' => apply_filters( 'https_local_ssl_verify', false ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- the filter of WordPress for requests to the site itself.
				)
			);
			if ( ! is_wp_error( $home ) && 200 === (int) wp_remote_retrieve_response_code( $home ) ) {
				$texts[] = self::visible_text( wp_remote_retrieve_body( $home ) );
			}
			$terms = get_terms(
				NWP_Pismo_Multilingual::query_args(
					array(
						'taxonomy'   => array_values( get_taxonomies( array( 'public' => true ) ) ),
						'hide_empty' => false,
						'fields'     => 'names',
						'number'     => 2000,
					)
				)
			);
			if ( ! is_wp_error( $terms ) ) {
				$texts[] = implode( ' ', $terms );
			}
			$items = get_posts(
				NWP_Pismo_Multilingual::query_args(
					array(
						'post_type'      => 'nav_menu_item',
						'posts_per_page' => 500, // phpcs:ignore WordPress.WP.PostsPerPage.posts_per_page_posts_per_page -- one step of the scan, in the dashboard.
						'post_status'    => 'publish',
					)
				)
			);
			foreach ( $items as $item ) {
				$texts[] = $item->post_title;
			}
		}

		$types = array_keys( get_post_types( array( 'public' => true ) ) );
		$q     = new WP_Query(
			NWP_Pismo_Multilingual::query_args(
				array(
					'post_type'              => array_diff( $types, array( 'attachment' ) ),
					'post_status'            => 'publish',
					'posts_per_page'         => $batch,
					'offset'                 => $offset,
					'orderby'                => 'ID',
					'order'                  => 'ASC',
					'update_post_meta_cache' => false,
					'update_post_term_cache' => false,
				)
			)
		);
		// Site-wide texts (home page, menus, terms) have no post: source 0.
		$texts = array_map(
			static function ( $t ) {
				return array( $t, 0 );
			},
			$texts
		);
		$acf   = function_exists( 'get_field_objects' );
		foreach ( $q->posts as $post ) {
			$text = $post->post_title . ' · ' . $post->post_excerpt . ' · ' . self::visible_text( $post->post_content );
			if ( $acf ) {
				$text .= ' · ' . NWP_Pismo_Content::acf_visible_text( $post->ID );
			}
			$texts[] = array( $text, (int) $post->ID );
		}

		list( $words, $lorem ) = $this->collect( $texts );

		$total = (int) $q->found_posts;
		$done  = $offset + count( $q->posts );
		return array(
			'words' => $words,
			'lorem' => $lorem,
			'total' => $total,
			'done'  => $done,
			'next'  => ( count( $q->posts ) > 0 && $done < $total ) ? $done : null,
		);
	}

	/**
	 * Questionable Latin words in a list of texts.
	 *
	 * @param array[] $texts Items: array( text, post ID or 0 ).
	 * @return array{0:array[],1:int[]} Words, and the posts that hold placeholder text.
	 */
	protected function collect( $texts ) {
		$tr    = $this->p->transliterator();
		$words = array();
		$lorem = array();
		foreach ( $texts as $item ) {
			list( $text, $source ) = $item;
			// Placeholder text (Lorem ipsum) is reported once per page, not word by word.
			$clean = self::without_lorem( $text );
			if ( $clean !== $text ) {
				$lorem[ (int) $source ] = true;
				$text                   = $clean;
			}
			if ( ! preg_match_all( '/[\p{L}\p{M}]+/u', $text, $m, PREG_OFFSET_CAPTURE ) ) {
				continue;
			}
			foreach ( $m[0] as $match ) {
				$w = $match[0];
				if ( ! NWP_Pismo_Transliterator::has_latin( $w ) || NWP_Pismo_Transliterator::has_cyrillic( $w ) || mb_strlen( $w ) < 2 ) {
					continue;
				}
				$key = NWP_Pismo_Transliterator::lower( $w );
				if ( isset( $words[ $key ] ) ) {
					++$words[ $key ]['count'];
					if ( $source && isset( $words[ $key ]['sources'] ) && count( $words[ $key ]['sources'] ) < 3 && ! in_array( $source, $words[ $key ]['sources'], true ) ) {
						$words[ $key ]['sources'][] = $source;
					}
					continue;
				}
				list( $result, $reason ) = $tr->explain( $w );
				if ( in_array( $reason, array( 'dictionary', 'none', 'roman', 'lorem' ), true ) ) {
					$words[ $key ] = array(
						'skip'  => true,
						'count' => 1,
					);
					continue;
				}
				$words[ $key ] = array(
					'word'    => $w,
					'result'  => $result,
					'reason'  => $reason,
					'count'   => 1,
					'context' => self::context( $text, $match[1] ),
					'sources' => $source ? array( $source ) : array(),
				);
			}
		}
		$words = array_filter(
			$words,
			static function ( $w ) {
				return empty( $w['skip'] );
			}
		);
		return array( array_values( $words ), array_keys( $lorem ) );
	}

	/**
	 * One step of the scan on a site whose Serbian text is a translation (TranslatePress): the
	 * Serbian home page as visitors see it, then the saved translations, 500 per step.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return array
	 */
	protected function rest_scan_translations( $req ) {
		global $wpdb;
		$offset = max( 0, (int) $req['offset'] );
		$batch  = 500;
		$texts  = array();
		$tables = NWP_Pismo_Multilingual::translation_tables();
		if ( 0 === $offset ) {
			$home = wp_remote_get(
				NWP_Pismo_Multilingual::serbian_home_url(),
				array(
					'timeout'   => 15,
					'cookies'   => array(),
					'sslverify' => apply_filters( 'https_local_ssl_verify', false ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- the filter of WordPress for requests to the site itself.
				)
			);
			if ( ! is_wp_error( $home ) && 200 === (int) wp_remote_retrieve_response_code( $home ) ) {
				$texts[] = array( self::visible_text( wp_remote_retrieve_body( $home ) ), 0 );
			}
		}
		// phpcs:disable WordPress.DB.DirectDatabaseQuery -- tables of TranslatePress, read only; the names are checked in translation_tables().
		$total = 0;
		$rows  = array();
		$skip  = $offset;
		foreach ( $tables as $table ) {
			$count  = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE status <> 0 AND translated <> ''", $table ) );
			$total += $count;
			if ( count( $rows ) < $batch && $skip < $count ) {
				$rows = array_merge( $rows, (array) $wpdb->get_col( $wpdb->prepare( "SELECT translated FROM %i WHERE status <> 0 AND translated <> '' ORDER BY id ASC LIMIT %d OFFSET %d", $table, $batch - count( $rows ), $skip ) ) );
			}
			$skip = max( 0, $skip - $count );
		}
		// phpcs:enable
		foreach ( $rows as $row ) {
			$texts[] = array( self::visible_text( (string) $row ), 0 );
		}
		list( $words, $lorem ) = $this->collect( $texts );
		$done                  = $offset + count( $rows );
		return array(
			'words' => $words,
			'lorem' => $lorem,
			'total' => $total,
			'done'  => $done,
			'next'  => ( count( $rows ) > 0 && $done < $total ) ? $done : null,
		);
	}

	/**
	 * Text without its placeholder (Lorem ipsum) sentences.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	public static function without_lorem( $text ) {
		if ( ! preg_match( '/\b(lorem|ipsum|dolor|amet|consectetur|adipiscing|vestibulum|pellentesque|aliquam|curabitur|voluptatem|perspiciatis)\b/i', (string) $text ) ) {
			return $text;
		}
		$parts = preg_split( '/(?<=[.!?·…\n])\s+/u', (string) $text );
		$keep  = array();
		foreach ( $parts as $part ) {
			if ( ! NWP_Pismo_Transliterator::looks_lorem( $part ) ) {
				$keep[] = $part;
			}
		}
		return implode( ' ', $keep );
	}

	/**
	 * A few words around a byte offset (for "where is this word").
	 *
	 * @param string $text   Text.
	 * @param int    $offset Byte offset of the word.
	 * @return string
	 */
	protected static function context( $text, $offset ) {
		$start   = max( 0, $offset - 40 );
		$context = trim( preg_replace( '/\s+/u', ' ', mb_strcut( $text, $start, 110 ) ) );
		if ( $start > 0 ) {
			$context = '…' . preg_replace( '/^\S*\s/u', '', $context );
		}
		return $context . ( $start + 110 < strlen( $text ) ? '…' : '' );
	}

	/**
	 * Questionable words in one post (block editor panel).
	 *
	 * @param WP_REST_Request $req Request.
	 * @return array
	 */
	public function rest_check( $req ) {
		$post_id = (int) $req['post'];
		if ( $post_id && ! current_user_can( 'edit_post', $post_id ) ) {
			return new WP_Error( 'nwp_pismo_forbidden', __( 'Sorry, you are not allowed to edit this post.', 'nikolic-serbian-cyrillic-latin' ), array( 'status' => 403 ) );
		}
		$can = current_user_can( 'manage_options' );
		if ( ! NWP_Pismo_Multilingual::post_is_serbian( $post_id ) ) {
			return array(
				'serbian'    => false,
				'can_decide' => $can,
				'words'      => array(),
			);
		}
		$text = implode( ' · ', array_filter( array( trim( (string) $req['title'] ), trim( (string) $req['excerpt'] ), trim( self::visible_text( (string) $req['content'] ) ) ) ) );
		$text = self::without_lorem( mb_substr( $text, 0, 200000 ) );
		$tr   = $this->p->transliterator();
		$user = array();
		foreach ( NWP_Pismo_Transliterator::parse_list( NWP_Pismo_Settings::lists()['ignore_words'] ) as $w ) {
			$user[ NWP_Pismo_Transliterator::lower( $w ) ] = true;
		}
		$words = array();
		if ( preg_match_all( '/[\p{L}\p{M}]+/u', $text, $m, PREG_OFFSET_CAPTURE ) ) {
			foreach ( $m[0] as $match ) {
				$w = $match[0];
				if ( mb_strlen( $w ) < 2 || ! NWP_Pismo_Transliterator::has_latin( $w ) || NWP_Pismo_Transliterator::has_cyrillic( $w ) ) {
					continue;
				}
				$key = NWP_Pismo_Transliterator::lower( $w );
				if ( isset( $words[ $key ] ) ) {
					++$words[ $key ]['count'];
					continue;
				}
				list( $result, $reason ) = $tr->explain( $w );
				if ( in_array( $reason, array( 'dictionary', 'none', 'roman', 'lorem' ), true ) || NWP_Pismo_Dictionary::is_reviewed( $w ) ) {
					$words[ $key ] = array(
						'skip'  => true,
						'count' => 1,
					);
					continue;
				}
				// A few words around the first occurrence.
				$start   = max( 0, $match[1] - 40 );
				$context = trim( preg_replace( '/\s+/u', ' ', mb_strcut( $text, $start, 110 ) ) );
				if ( $start > 0 ) {
					$context = '…' . preg_replace( '/^\S*\s/u', '', $context );
				}
				$words[ $key ] = array(
					'word'    => $w,
					'result'  => $result,
					'reason'  => $reason,
					'user'    => ( 'exception' === $reason ) || ( 'ignore' === $reason && isset( $user[ $key ] ) ),
					'suggest' => ( $result === $w ) ? $tr->plain_cyrillic( $w ) : $result,
					'context' => $context . ( $start + 110 < strlen( $text ) ? '…' : '' ),
					'count'   => 1,
				);
			}
		}
		$words = array_values(
			array_filter(
				$words,
				static function ( $w ) {
					return empty( $w['skip'] );
				}
			)
		);
		return array(
			'serbian'    => true,
			'can_decide' => $can,
			'words'      => array_slice( $words, 0, 300 ),
		);
	}

	/**
	 * Visible text of HTML (without scripts, styles, code, comments and tags).
	 *
	 * @param string $html HTML.
	 * @return string
	 */
	public static function visible_text( $html ) {
		$html = preg_replace( '~<(script|style|code|pre|noscript|svg|textarea)\b[^>]*>.*?</\1>~is', ' ', (string) $html );
		$html = preg_replace( '~<!--.*?-->~s', ' ', (string) $html );
		// Block ends become line breaks, so paragraphs stay separate sentences.
		$html = preg_replace( '~</(p|div|h[1-6]|li|dt|dd|td|th|tr|blockquote|section|article|header|footer|figcaption|button|a)>|<br\s*/?>~i', "\n", (string) $html );
		$html = preg_replace( '~\[[^\[\]]*\]~', ' ', (string) $html );
		$html = preg_replace( '~(?:https?://|www\.)\S+|\S+@\S+~', ' ', (string) $html );
		return html_entity_decode( wp_strip_all_tags( (string) $html ), ENT_QUOTES, 'UTF-8' );
	}

	/**
	 * Save a word decision from the "Check words" tool.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return array|WP_Error
	 */
	public function rest_word( $req ) {
		// Several words at once: "keep all shown words in Latin".
		if ( is_array( $req['words'] ) && 'ignore' === $req['action'] ) {
			$settings = NWP_Pismo_Settings::lists();
			$list     = NWP_Pismo_Transliterator::parse_list( $settings['ignore_words'] );
			$added    = array();
			foreach ( array_slice( $req['words'], 0, 1000 ) as $w ) {
				$w = sanitize_text_field( (string) $w );
				if ( '' !== $w && ! preg_match( '/[=\r\n,]/', $w ) ) {
					$list[]  = $w;
					$added[] = $w;
				}
			}
			NWP_Pismo_Settings::write_dictionary( array( 'ignore_words' => implode( "\n", array_values( array_unique( $list ) ) ) ) );
			$this->p->reset();
			NWP_Pismo_Admin::purge_page_caches();
			return array( 'added' => $added );
		}
		$word   = sanitize_text_field( (string) $req['word'] );
		$action = sanitize_key( (string) $req['action'] );
		$cyr    = sanitize_text_field( (string) $req['cyr'] );
		if ( '' === $word || preg_match( '/[=\r\n,]/', $word ) ) {
			return new WP_Error( 'nwp_pismo_bad_word', __( 'Invalid word.', 'nikolic-serbian-cyrillic-latin' ), array( 'status' => 400 ) );
		}
		$settings = NWP_Pismo_Settings::lists();
		$lower    = NWP_Pismo_Transliterator::lower( $word );

		// Remove the word from both lists first, so a decision can be changed.
		$ignore = array_filter(
			NWP_Pismo_Transliterator::parse_list( $settings['ignore_words'] ),
			static function ( $w ) use ( $lower ) {
				return NWP_Pismo_Transliterator::lower( $w ) !== $lower;
			}
		);
		$exc    = NWP_Pismo_Transliterator::parse_exceptions( $settings['exceptions'] );
		foreach ( array_keys( $exc ) as $k ) {
			if ( NWP_Pismo_Transliterator::lower( $k ) === $lower ) {
				unset( $exc[ $k ] );
			}
		}

		if ( 'ignore' === $action ) {
			$ignore[] = $word;
		} elseif ( 'exception' === $action ) {
			if ( '' === $cyr || ! NWP_Pismo_Transliterator::has_cyrillic( $cyr ) ) {
				return new WP_Error( 'nwp_pismo_bad_cyr', __( 'Enter the Cyrillic form.', 'nikolic-serbian-cyrillic-latin' ), array( 'status' => 400 ) );
			}
			$exc[ $word ] = $cyr;
		} elseif ( 'reset' !== $action ) {
			return new WP_Error( 'nwp_pismo_bad_action', 'Invalid action.', array( 'status' => 400 ) );
		}

		$lines = array();
		foreach ( $exc as $k => $v ) {
			$lines[] = $k . ' = ' . $v;
		}
		$settings['exceptions']   = implode( "\n", $lines );
		$settings['ignore_words'] = implode( "\n", array_values( $ignore ) );

		// A new decision replaces "checked, correct as it is".
		$reviewed = (array) get_option( NWP_Pismo_Dictionary::OPTION_REVIEWED, array() );
		$kept     = array_values(
			array_filter(
				$reviewed,
				static function ( $w ) use ( $lower ) {
					return NWP_Pismo_Transliterator::lower( $w ) !== $lower;
				}
			)
		);
		if ( count( $kept ) !== count( $reviewed ) ) {
			update_option( NWP_Pismo_Dictionary::OPTION_REVIEWED, $kept, false );
		}
		NWP_Pismo_Settings::write_dictionary( $settings );
		$this->p->reset();
		NWP_Pismo_Admin::purge_page_caches();

		list( $result, $reason ) = $this->p->transliterator()->explain( $word );
		return array(
			'word'   => $word,
			'result' => $result,
			'reason' => $reason,
		);
	}
}
