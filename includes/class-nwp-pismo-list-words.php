<?php
/**
 * Dictionary → My dictionary: the WordPress list of your words.
 *
 * @package NWP_Pismo
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

/**
 * My dictionary: search, a filter per decision, Edit and Delete in the row, bulk delete, pages.
 */
class NWP_Pismo_List_Words extends WP_List_Table {

	/**
	 * Option of the screen with the number of rows on a page.
	 */
	const PER_PAGE = 'nwp_pismo_words_per_page';

	/**
	 * Counts per decision.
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
				'singular' => 'nwp-pismo-word',
				'plural'   => 'nwp-pismo-words',
				'ajax'     => false,
			)
		);
	}

	/**
	 * Names of the decisions.
	 *
	 * @return array
	 */
	public static function type_labels() {
		return array(
			'exception' => __( 'Exception', 'nikolic-serbian-cyrillic-latin' ),
			'ignore'    => __( 'Stays in Latin', 'nikolic-serbian-cyrillic-latin' ),
			'protected' => __( 'Protected name', 'nikolic-serbian-cyrillic-latin' ),
			'ok'        => __( 'Checked', 'nikolic-serbian-cyrillic-latin' ),
		);
	}

	/**
	 * Filter shown now.
	 *
	 * @return string
	 */
	protected function current_type() {
		$type = isset( $_GET['type'] ) ? sanitize_key( wp_unslash( $_GET['type'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return isset( self::type_labels()[ $type ] ) ? $type : '';
	}

	/**
	 * Rows of this page.
	 */
	public function prepare_items() {
		$all          = NWP_Pismo_Dictionary::entries();
		$type         = $this->current_type();
		$q            = isset( $_GET['s'] ) ? NWP_Pismo_Transliterator::lower( trim( sanitize_text_field( wp_unslash( $_GET['s'] ) ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$this->counts = array_fill_keys( array_keys( self::type_labels() ), 0 );
		foreach ( $all as $e ) {
			++$this->counts[ $e['type'] ];
		}
		$rows    = array_values(
			array_filter(
				$all,
				static function ( $e ) use ( $type, $q ) {
					return ( '' === $type || $e['type'] === $type ) && ( '' === $q || false !== mb_strpos( NWP_Pismo_Transliterator::lower( $e['word'] . ' ' . $e['cyr'] ), $q ) );
				}
			)
		);
		$orderby = isset( $_GET['orderby'] ) && 'type' === $_GET['orderby'] ? 'type' : 'word'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$desc    = isset( $_GET['order'] ) && 'desc' === strtolower( sanitize_key( wp_unslash( $_GET['order'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$order   = array_flip( array_keys( self::type_labels() ) );
		usort(
			$rows,
			static function ( $a, $b ) use ( $orderby, $order ) {
				$by = 'type' === $orderby ? $order[ $a['type'] ] - $order[ $b['type'] ] : 0;
				return $by ? $by : strcasecmp( $a['word'], $b['word'] );
			}
		);
		if ( $desc ) {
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
		$this->items           = NWP_Pismo_Dictionary::with_result( array_slice( $rows, ( $page - 1 ) * $per, $per ) );
		$this->_column_headers = array( $this->get_columns(), array(), $this->get_sortable_columns(), 'word' );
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
			'type'   => __( 'Decision', 'nikolic-serbian-cyrillic-latin' ),
			'result' => __( 'On the site in Cyrillic', 'nikolic-serbian-cyrillic-latin' ),
		);
	}

	/**
	 * Sortable columns.
	 *
	 * @return array
	 */
	protected function get_sortable_columns() {
		return array(
			'word' => array( 'word', false ),
			'type' => array( 'type', false ),
		);
	}

	/**
	 * Filters with their counts.
	 *
	 * @return array
	 */
	protected function get_views() {
		$cur   = $this->current_type();
		$base  = NWP_Pismo_Admin::screen_url( 'dictionary' );
		$names = array(
			''          => __( 'All', 'nikolic-serbian-cyrillic-latin' ),
			'exception' => __( 'Exceptions', 'nikolic-serbian-cyrillic-latin' ),
			'ignore'    => __( 'Stay in Latin', 'nikolic-serbian-cyrillic-latin' ),
			'protected' => __( 'Protected names', 'nikolic-serbian-cyrillic-latin' ),
			'ok'        => __( 'Checked words', 'nikolic-serbian-cyrillic-latin' ),
		);
		$views = array();
		foreach ( $names as $key => $name ) {
			$n = '' === $key ? array_sum( $this->counts ) : $this->counts[ $key ];
			if ( '' !== $key && ! $n ) {
				continue;
			}
			$views[ '' === $key ? 'all' : $key ] = sprintf(
				'<a href="%s"%s>%s <span class="count">(%s)</span></a>',
				esc_url( '' === $key ? $base : add_query_arg( 'type', $key, $base ) ),
				$key === $cur ? ' class="current" aria-current="page"' : '',
				esc_html( $name ),
				esc_html( number_format_i18n( $n ) )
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
		return array( 'nwp_pismo_delete' => __( 'Delete', 'nikolic-serbian-cyrillic-latin' ) );
	}

	/**
	 * Key of a row: type and word.
	 *
	 * @param array $item Row.
	 * @return string
	 */
	protected static function key( $item ) {
		return $item['type'] . ':' . $item['word'];
	}

	/**
	 * Checkbox of a row.
	 *
	 * @param array $item Row.
	 * @return string
	 */
	protected function column_cb( $item ) {
		return sprintf(
			'<label class="screen-reader-text" for="nwp-pismo-w-%1$s">%2$s</label><input type="checkbox" id="nwp-pismo-w-%1$s" name="words[]" value="%3$s">',
			esc_attr( md5( self::key( $item ) ) ),
			/* translators: %s: word */
			esc_html( sprintf( __( 'Select %s', 'nikolic-serbian-cyrillic-latin' ), $item['word'] ) ),
			esc_attr( self::key( $item ) )
		);
	}

	/**
	 * The word with Edit and Delete.
	 *
	 * @param array $item Row.
	 * @return string
	 */
	protected function column_word( $item ) {
		$edit    = add_query_arg(
			array(
				'edit'  => rawurlencode( $item['word'] ),
				'etype' => $item['type'],
			),
			NWP_Pismo_Admin::screen_url( 'dictionary' )
		);
		$del     = wp_nonce_url(
			add_query_arg(
				array(
					'action'  => 'nwp_pismo_delete',
					'words[]' => rawurlencode( self::key( $item ) ),
				),
				NWP_Pismo_Admin::screen_url( 'dictionary' )
			),
			'bulk-nwp-pismo-words'
		);
		$actions = array(
			'edit'   => '<a href="' . esc_url( $edit . '#nwp-pismo-add' ) . '">' . esc_html__( 'Edit', 'nikolic-serbian-cyrillic-latin' ) . '</a>',
			'delete' => '<a class="submitdelete" href="' . esc_url( $del ) . '">' . esc_html__( 'Delete', 'nikolic-serbian-cyrillic-latin' ) . '</a>',
		);
		return '<strong>' . esc_html( $item['word'] ) . '</strong>' . $this->row_actions( $actions );
	}

	/**
	 * The decision.
	 *
	 * @param array $item Row.
	 * @return string
	 */
	protected function column_type( $item ) {
		return esc_html( self::type_labels()[ $item['type'] ] ); // The Cyrillic of an exception is in the next column.
	}

	/**
	 * How the word is shown on the Cyrillic version now, and why.
	 *
	 * @param array $item Row.
	 * @return string
	 */
	protected function column_result( $item ) {
		$why = NWP_Pismo_Dictionary::reason_label( $item['reason'] );
		return esc_html( $item['result'] ) . ( $why && 'exception' !== $item['type'] ? '<br><span class="description">' . esc_html( $why ) . '</span>' : '' );
	}

	/**
	 * Text of an empty list.
	 */
	public function no_items() {
		esc_html_e( 'No words yet. Words you add here or decide about in "Check words" are listed here.', 'nikolic-serbian-cyrillic-latin' );
	}
}
