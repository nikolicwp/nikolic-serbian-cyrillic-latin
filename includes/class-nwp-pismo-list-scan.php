<?php
/**
 * Dictionary → Check words on your site: the WordPress list of the words of the last scan.
 *
 * @package NWP_Pismo
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

/**
 * Words of the last scan: a filter per group, search, the decision in the row and for many rows at once.
 */
class NWP_Pismo_List_Scan extends WP_List_Table {

	/**
	 * Option of the screen with the number of rows on a page.
	 */
	const PER_PAGE = 'nwp_pismo_scan_per_page';

	/**
	 * The saved scan (NWP_Pismo_Dictionary::scan_words()).
	 *
	 * @var array
	 */
	public $scan = array();

	/**
	 * Counts per group.
	 *
	 * @var array
	 */
	protected $counts = array();

	/**
	 * Constructor.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'singular' => 'nwp-pismo-scan-word',
				'plural'   => 'nwp-pismo-scan-words',
				'ajax'     => false,
			)
		);
	}

	/**
	 * Group shown now.
	 *
	 * @return string
	 */
	protected function current_group() {
		$g = isset( $_GET['group'] ) ? sanitize_key( wp_unslash( $_GET['group'] ) ) : 'unknown'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return in_array( $g, array( 'unknown', 'kept', 'mine', 'new' ), true ) ? $g : 'unknown';
	}

	/**
	 * Rows of this page.
	 */
	public function prepare_items() {
		$this->scan   = NWP_Pismo_Dictionary::scan_words();
		$group        = $this->current_group();
		$q            = isset( $_GET['s'] ) ? NWP_Pismo_Transliterator::lower( trim( sanitize_text_field( wp_unslash( $_GET['s'] ) ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$this->counts = array(
			'unknown' => 0,
			'kept'    => 0,
			'mine'    => 0,
			'new'     => 0,
		);
		foreach ( $this->scan['words'] as $w ) {
			++$this->counts[ $w['group'] ];
			if ( ! empty( $w['new'] ) ) {
				++$this->counts['new'];
			}
		}
		$rows    = array_values(
			array_filter(
				$this->scan['words'],
				static function ( $w ) use ( $group, $q ) {
					$in = 'new' === $group ? ! empty( $w['new'] ) : $w['group'] === $group;
					return $in && ( '' === $q || false !== mb_strpos( NWP_Pismo_Transliterator::lower( $w['word'] ), $q ) );
				}
			)
		);
		$orderby = isset( $_GET['orderby'] ) && 'word' === $_GET['orderby'] ? 'word' : 'count'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$order   = isset( $_GET['order'] ) ? strtolower( sanitize_key( wp_unslash( $_GET['order'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		usort(
			$rows,
			static function ( $a, $b ) use ( $orderby ) {
				return 'word' === $orderby ? strcasecmp( $a['word'], $b['word'] ) : ( $b['count'] - $a['count'] ? $b['count'] - $a['count'] : strcasecmp( $a['word'], $b['word'] ) );
			}
		);
		if ( ( 'word' === $orderby && 'desc' === $order ) || ( 'count' === $orderby && 'asc' === $order ) ) {
			$rows = array_reverse( $rows );
		}
		$per = $this->get_items_per_page( self::PER_PAGE, 50 );
		$this->set_pagination_args(
			array(
				'total_items' => count( $rows ),
				'per_page'    => $per,
			)
		);
		$page                  = min( $this->get_pagenum(), max( 1, (int) ceil( count( $rows ) / $per ) ) );
		$this->items           = self::with_links( array_slice( $rows, ( $page - 1 ) * $per, $per ) );
		$this->_column_headers = array( $this->get_columns(), array(), $this->get_sortable_columns(), 'word' );
	}

	/**
	 * Titles and links of the pages where the words of this page were found.
	 *
	 * @param array $rows Rows.
	 * @return array
	 */
	protected static function with_links( array $rows ) {
		foreach ( $rows as &$w ) {
			$w['links'] = array();
			foreach ( isset( $w['sources'] ) ? (array) $w['sources'] : array() as $id ) {
				$post = get_post( $id );
				if ( $post ) {
					$w['links'][] = $post;
				}
			}
		}
		return $rows;
	}

	/**
	 * Columns.
	 *
	 * @return array
	 */
	public function get_columns() {
		return array(
			'cb'     => '<input type="checkbox">',
			'word'   => __( 'Word', 'nikolic-serbian-cyrillic-latin' ),
			'count'  => __( 'Times', 'nikolic-serbian-cyrillic-latin' ),
			'where'  => __( 'Where', 'nikolic-serbian-cyrillic-latin' ),
			'result' => __( 'In Cyrillic it is shown as', 'nikolic-serbian-cyrillic-latin' ),
		);
	}

	/**
	 * Sortable columns.
	 *
	 * @return array
	 */
	protected function get_sortable_columns() {
		return array(
			'word'  => array( 'word', false ),
			'count' => array( 'count', true ),
		);
	}

	/**
	 * Groups with their counts.
	 *
	 * @return array
	 */
	protected function get_views() {
		$cur   = $this->current_group();
		$base  = NWP_Pismo_Admin::screen_url( 'dictionary', array( 'sec' => 'scan' ) );
		$names = array(
			'unknown' => __( 'Unknown words (transliterated)', 'nikolic-serbian-cyrillic-latin' ),
			'kept'    => __( 'Stay in Latin', 'nikolic-serbian-cyrillic-latin' ),
			'mine'    => __( 'My decisions', 'nikolic-serbian-cyrillic-latin' ),
			'new'     => __( 'Only new since the previous scan', 'nikolic-serbian-cyrillic-latin' ),
		);
		$views = array();
		foreach ( $names as $key => $name ) {
			if ( 'new' === $key && ! $this->counts['new'] ) {
				continue;
			}
			$views[ $key ] = sprintf(
				'<a href="%s"%s>%s <span class="count">(%s)</span></a>',
				esc_url( 'unknown' === $key ? $base : add_query_arg( 'group', $key, $base ) ),
				$key === $cur ? ' class="current" aria-current="page"' : '',
				esc_html( $name ),
				esc_html( number_format_i18n( $this->counts[ $key ] ) )
			);
		}
		return $views;
	}

	/**
	 * Bulk actions.
	 *
	 * @return array
	 */
	protected function get_bulk_actions() {
		return array(
			'nwp_pismo_ignore' => __( 'Keep in Latin', 'nikolic-serbian-cyrillic-latin' ),
			'nwp_pismo_ok'     => __( 'It is correct', 'nikolic-serbian-cyrillic-latin' ),
			'nwp_pismo_reset'  => __( 'Reset', 'nikolic-serbian-cyrillic-latin' ),
		);
	}

	/**
	 * Checkbox of a row.
	 *
	 * @param array $item Row.
	 * @return string
	 */
	protected function column_cb( $item ) {
		return sprintf(
			'<label class="screen-reader-text" for="nwp-pismo-s-%1$s">%2$s</label><input type="checkbox" id="nwp-pismo-s-%1$s" name="words[]" value="%3$s">',
			esc_attr( md5( $item['word'] ) ),
			/* translators: %s: word */
			esc_html( sprintf( __( 'Select %s', 'nikolic-serbian-cyrillic-latin' ), $item['word'] ) ),
			esc_attr( $item['word'] )
		);
	}

	/**
	 * Link of a decision in the row.
	 *
	 * @param string $action Action.
	 * @param string $word   Word.
	 * @return string
	 */
	protected function action_url( $action, $word ) {
		$args = array(
			'sec'     => 'scan',
			'action'  => $action,
			'words[]' => rawurlencode( $word ),
		);
		foreach ( array( 'group', 's', 'paged', 'orderby', 'order' ) as $k ) {
			if ( isset( $_GET[ $k ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$args[ $k ] = rawurlencode( sanitize_text_field( wp_unslash( $_GET[ $k ] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			}
		}
		return wp_nonce_url( NWP_Pismo_Admin::screen_url( 'dictionary', $args ), 'bulk-nwp-pismo-scan-words' );
	}

	/**
	 * The word with the decisions.
	 *
	 * @param array $item Row.
	 * @return string
	 */
	protected function column_word( $item ) {
		$mine    = $item['reviewed'] || in_array( $item['reason'], array( 'exception', 'ignore' ), true );
		$cyr     = 'exception' === $item['reason'] || 'unknown' === $item['group'] ? $item['result'] : '';
		$exc     = add_query_arg(
			array(
				'add'  => rawurlencode( $item['word'] ),
				'cyr'  => rawurlencode( $cyr ),
				'type' => 'exception',
			),
			NWP_Pismo_Admin::screen_url( 'dictionary' )
		);
		$actions = array( 'exception' => '<a href="' . esc_url( $exc . '#nwp-pismo-add' ) . '">' . esc_html__( 'Save as exception', 'nikolic-serbian-cyrillic-latin' ) . '</a>' );
		if ( 'ignore' !== $item['reason'] ) {
			$actions['ignore'] = '<a href="' . esc_url( $this->action_url( 'nwp_pismo_ignore', $item['word'] ) ) . '">' . esc_html__( 'Keep in Latin', 'nikolic-serbian-cyrillic-latin' ) . '</a>';
		}
		if ( ! $mine ) {
			$actions['ok'] = '<a href="' . esc_url( $this->action_url( 'nwp_pismo_ok', $item['word'] ) ) . '">' . esc_html__( 'It is correct', 'nikolic-serbian-cyrillic-latin' ) . '</a>';
		} else {
			$actions['reset'] = '<a href="' . esc_url( $this->action_url( 'nwp_pismo_reset', $item['word'] ) ) . '">' . esc_html__( 'Reset', 'nikolic-serbian-cyrillic-latin' ) . '</a>';
		}
		$new = ! empty( $item['new'] ) ? ' <span class="description">(' . esc_html__( 'new', 'nikolic-serbian-cyrillic-latin' ) . ')</span>' : '';
		return '<strong>' . esc_html( $item['word'] ) . '</strong>' . $new . $this->row_actions( $actions );
	}

	/**
	 * How many times.
	 *
	 * @param array $item Row.
	 * @return string
	 */
	protected function column_count( $item ) {
		return esc_html( number_format_i18n( (int) $item['count'] ) );
	}

	/**
	 * Where: a piece of the text and the pages.
	 *
	 * @param array $item Row.
	 * @return string
	 */
	protected function column_where( $item ) {
		$out   = '' !== $item['context'] ? '<span class="description">' . esc_html( $item['context'] ) . '</span>' : '';
		$links = array();
		foreach ( $item['links'] as $post ) {
			$title   = wp_strip_all_tags( get_the_title( $post ) );
			$links[] = '<a href="' . esc_url( (string) get_edit_post_link( $post ) ) . '">' . esc_html( '' !== $title ? $title : __( '(no title)', 'nikolic-serbian-cyrillic-latin' ) ) . '</a>';
		}
		return $out . ( $links ? ( $out ? '<br>' : '' ) . implode( ', ', $links ) : '' );
	}

	/**
	 * How the word is shown on the Cyrillic version now, and why.
	 *
	 * @param array $item Row.
	 * @return string
	 */
	protected function column_result( $item ) {
		$why = $item['reviewed'] ? __( 'checked: correct', 'nikolic-serbian-cyrillic-latin' ) : NWP_Pismo_Dictionary::reason_label( $item['reason'] );
		return esc_html( $item['result'] ) . ( $why ? '<br><span class="description">' . esc_html( $why ) . '</span>' : '' );
	}

	/**
	 * Text of an empty list.
	 */
	public function no_items() {
		if ( empty( $this->scan['time'] ) ) {
			esc_html_e( 'The site has not been scanned yet. Click "Scan the site".', 'nikolic-serbian-cyrillic-latin' );
		} else {
			esc_html_e( 'Nothing here.', 'nikolic-serbian-cyrillic-latin' );
		}
	}
}
