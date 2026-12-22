<?php
/**
 * "My dictionary" (Rečnik tab) and saved results of "Check words on your site".
 *
 * The dictionary is only an editor: exceptions, words that stay in Latin and
 * protected names are still stored in the same settings as before
 * (exceptions, ignore_words, protected_names), so the transliterator,
 * export/import and filters work exactly as they did. The only new stored
 * data are "reviewed" words (checked, correct as they are) and the last scan.
 *
 * @package NWP_Pismo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Dictionary.
 */
class NWP_Pismo_Dictionary {

	/** Reviewed words (lowercase Latin): unknown words the admin confirmed as correct. */
	const OPTION_REVIEWED = 'nwp_pismo_reviewed';

	/** Last "Check words on your site" result. */
	const OPTION_SCAN = 'nwp_pismo_scan';

	/** Entry types. */
	const TYPES = array( 'exception', 'ignore', 'protected', 'ok' );

	/** Max. entries per type (keeps the settings option reasonable). */
	const MAX = 5000;

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'rest_routes' ) );
	}

	/* ------------------------------------------------------------------
	 * Storage
	 * ------------------------------------------------------------------ */

	/**
	 * Reviewed words, lowercase => true.
	 *
	 * @return array
	 */
	public static function reviewed() {
		$list = get_option( self::OPTION_REVIEWED, array() );
		$out  = array();
		foreach ( (array) $list as $w ) {
			$w = NWP_Pismo_Transliterator::lower( trim( (string) $w ) );
			if ( '' !== $w ) {
				$out[ $w ] = true;
			}
		}
		return $out;
	}

	/**
	 * Is the word reviewed?
	 *
	 * @param string $word Word.
	 * @return bool
	 */
	public static function is_reviewed( $word ) {
		static $set = null;
		if ( null === $set ) {
			$set = self::reviewed();
		}
		return isset( $set[ NWP_Pismo_Transliterator::lower( $word ) ] );
	}

	/**
	 * All entries: [ [ word, type, cyr ], ... ].
	 *
	 * @return array
	 */
	public static function entries() {
		$s   = NWP_Pismo_Settings::lists();
		$out = array();
		foreach ( NWP_Pismo_Transliterator::parse_exceptions( $s['exceptions'] ) as $lat => $cyr ) {
			$out[] = array(
				'word' => (string) $lat,
				'type' => 'exception',
				'cyr'  => (string) $cyr,
			);
		}
		foreach ( NWP_Pismo_Transliterator::parse_list( $s['ignore_words'] ) as $w ) {
			$out[] = array(
				'word' => $w,
				'type' => 'ignore',
				'cyr'  => '',
			);
		}
		foreach ( NWP_Pismo_Transliterator::parse_lines( $s['protected_names'] ) as $w ) {
			$out[] = array(
				'word' => $w,
				'type' => 'protected',
				'cyr'  => '',
			);
		}
		foreach ( (array) get_option( self::OPTION_REVIEWED, array() ) as $w ) {
			$w = trim( (string) $w );
			if ( '' !== $w ) {
				$out[] = array(
					'word' => $w,
					'type' => 'ok',
					'cyr'  => '',
				);
			}
		}
		return $out;
	}

	/**
	 * Save entries back to the settings.
	 *
	 * @param array $entries Entries.
	 */
	public static function save( array $entries ) {
		$exc     = array();
		$ignore  = array();
		$protect = array();
		$ok      = array();
		foreach ( $entries as $e ) {
			$word = $e['word'];
			$key  = NWP_Pismo_Transliterator::lower( $word );
			switch ( $e['type'] ) {
				case 'exception':
					$exc[ $key ] = $word . ' = ' . $e['cyr'];
					break;
				case 'ignore':
					$ignore[ $key ] = $word;
					break;
				case 'protected':
					$protect[ $word ] = $word; // Case-sensitive.
					break;
				case 'ok':
					$ok[ $key ] = $word;
					break;
			}
		}
		NWP_Pismo_Settings::write_dictionary(
			array(
				'exceptions'      => implode( "\n", array_slice( array_values( $exc ), 0, self::MAX ) ),
				'ignore_words'    => implode( "\n", array_slice( array_values( $ignore ), 0, self::MAX ) ),
				'protected_names' => implode( "\n", array_slice( array_values( $protect ), 0, self::MAX ) ),
			)
		);
		update_option( self::OPTION_REVIEWED, array_slice( array_values( $ok ), 0, self::MAX ), false );
		self::changed();
	}

	/**
	 * After a change: fresh transliterator, clear page caches.
	 */
	protected static function changed() {
		NWP_Pismo::instance()->reset();
		NWP_Pismo_Admin::purge_page_caches();
	}

	/**
	 * Clean one entry from user input. Returns null when invalid.
	 *
	 * @param array $in Raw entry (word, type, cyr).
	 * @return array|WP_Error
	 */
	protected static function clean( $in ) {
		$type = isset( $in['type'] ) ? sanitize_key( (string) $in['type'] ) : '';
		$word = isset( $in['word'] ) ? trim( sanitize_text_field( (string) $in['word'] ) ) : '';
		$cyr  = isset( $in['cyr'] ) ? trim( sanitize_text_field( (string) $in['cyr'] ) ) : '';
		if ( ! in_array( $type, self::TYPES, true ) ) {
			return new WP_Error( 'nwp_pismo_bad_type', __( 'Choose what to do with the word.', 'nikolic-serbian-cyrillic-latin' ), array( 'status' => 400 ) );
		}
		if ( '' === $word || mb_strlen( $word ) > 100 || preg_match( '/[=\r\n]/', $word ) || ( 'protected' !== $type && preg_match( '/[,\s]/u', $word ) ) ) {
			return new WP_Error( 'nwp_pismo_bad_word', __( 'Enter one word (a name of several words only as a protected name).', 'nikolic-serbian-cyrillic-latin' ), array( 'status' => 400 ) );
		}
		if ( 'exception' === $type ) {
			if ( ! NWP_Pismo_Transliterator::has_latin( $word ) ) {
				return new WP_Error( 'nwp_pismo_bad_word', __( 'An exception starts from the word in Latin.', 'nikolic-serbian-cyrillic-latin' ), array( 'status' => 400 ) );
			}
			if ( '' === $cyr || ! NWP_Pismo_Transliterator::has_cyrillic( $cyr ) || preg_match( '/[=\r\n,]/', $cyr ) ) {
				return new WP_Error( 'nwp_pismo_bad_cyr', __( 'Enter the Cyrillic form.', 'nikolic-serbian-cyrillic-latin' ), array( 'status' => 400 ) );
			}
		} else {
			$cyr = '';
		}
		return array(
			'word' => $word,
			'type' => $type,
			'cyr'  => $cyr,
		);
	}

	/**
	 * Same entry (a word has one decision; protected names are case-sensitive)?
	 *
	 * @param array $a Entry.
	 * @param array $b Entry.
	 * @return bool
	 */
	protected static function same( $a, $b ) {
		if ( 'protected' === $a['type'] || 'protected' === $b['type'] ) {
			return $a['type'] === $b['type'] && $a['word'] === $b['word'];
		}
		return NWP_Pismo_Transliterator::lower( $a['word'] ) === NWP_Pismo_Transliterator::lower( $b['word'] );
	}

	/**
	 * Remove a word's decision from the list (not protected names unless asked).
	 *
	 * @param array $entries Entries.
	 * @param array $entry   Entry to remove.
	 * @return array
	 */
	protected static function without( array $entries, array $entry ) {
		return array_values(
			array_filter(
				$entries,
				static function ( $e ) use ( $entry ) {
					return ! self::same( $e, $entry );
				}
			)
		);
	}

	/**
	 * Add current result and reason to entries / words.
	 *
	 * @param array $rows Rows with "word".
	 * @return array
	 */
	public static function with_result( array $rows ) {
		$tr = NWP_Pismo::instance()->transliterator();
		foreach ( $rows as &$r ) {
			if ( isset( $r['type'] ) && 'protected' === $r['type'] ) {
				$r['result'] = $r['word'];
				$r['reason'] = 'protected';
				continue;
			}
			if ( preg_match( '/\s/u', $r['word'] ) ) {
				$r['result'] = $tr->to_cyrillic( $r['word'] );
				$r['reason'] = 'text';
				continue;
			}
			list( $r['result'], $r['reason'] ) = $tr->explain( $r['word'] );
		}
		return $rows;
	}


	/**
	 * Add a word or change one (the form "Add a word"). $old is the row being
	 * edited: its decision goes away first.
	 *
	 * @param array      $in  Entry (word, type, cyr).
	 * @param array|null $old Row being edited (word, type).
	 * @return array|WP_Error The saved entry.
	 */
	public static function put( $in, $old = null ) {
		$entry = self::clean( $in );
		if ( is_wp_error( $entry ) ) {
			return $entry;
		}
		$entries = self::entries();
		if ( is_array( $old ) && isset( $old['word'], $old['type'] ) ) {
			$entries = self::without(
				$entries,
				array(
					'word' => trim( sanitize_text_field( (string) $old['word'] ) ),
					'type' => sanitize_key( (string) $old['type'] ),
				)
			);
		}
		$entries   = self::without( $entries, $entry );
		$entries[] = $entry;
		self::save( $entries );
		return $entry;
	}

	/**
	 * Remove rows of My dictionary.
	 *
	 * @param array $rows Rows: [ type, word ].
	 * @return int How many were removed.
	 */
	public static function remove( array $rows ) {
		$entries = self::entries();
		$before  = count( $entries );
		foreach ( $rows as $row ) {
			list( $type, $word ) = array_pad( (array) $row, 2, '' );
			$entries             = array_values(
				array_filter(
					$entries,
					static function ( $e ) use ( $type, $word ) {
						return ! ( $e['type'] === $type && self::same(
							$e,
							array(
								'type' => $type,
								'word' => (string) $word,
							)
						) );
					}
				)
			);
		}
		$gone = $before - count( $entries );
		if ( $gone ) {
			self::save( $entries );
		}
		return $gone;
	}

	/**
	 * A decision about words of "Check words": exception (with the Cyrillic form), ignore (stays in
	 * Latin), ok (it is correct) or reset (no decision). A new decision replaces the earlier one.
	 *
	 * @param string[] $words  Words.
	 * @param string   $action exception | ignore | ok | reset.
	 * @param string   $cyr    Cyrillic form of an exception.
	 * @return int|WP_Error How many words were changed.
	 */
	public static function decide( array $words, $action, $cyr = '' ) {
		if ( ! in_array( $action, array( 'exception', 'ignore', 'ok', 'reset' ), true ) ) {
			return new WP_Error( 'nwp_pismo_bad_action', 'Invalid action.', array( 'status' => 400 ) );
		}
		$entries = self::entries();
		$done    = 0;
		$error   = null;
		foreach ( array_slice( $words, 0, self::MAX ) as $word ) {
			$entry = self::clean(
				array(
					'word' => $word,
					'type' => 'reset' === $action ? 'ok' : $action,
					'cyr'  => $cyr,
				)
			);
			if ( is_wp_error( $entry ) ) {
				$error = $entry;
				continue;
			}
			$entries = self::without( $entries, $entry );
			if ( 'reset' !== $action ) {
				$entries[] = $entry;
			}
			++$done;
		}
		if ( ! $done && $error ) {
			return $error;
		}
		if ( $done ) {
			self::save( $entries );
		}
		return $done;
	}

	/**
	 * Import a CSV file into My dictionary.
	 *
	 * @param string $csv     Text of the file.
	 * @param bool   $replace Replace the whole dictionary.
	 * @return array|WP_Error [ added, skipped ].
	 */
	public static function import_csv( $csv, $replace ) {
		$entries = $replace ? array() : self::entries();
		$added   = 0;
		$skipped = 0;
		foreach ( self::parse_csv( (string) $csv ) as $row ) {
			$entry = self::clean( $row );
			if ( is_wp_error( $entry ) ) {
				++$skipped;
				continue;
			}
			$entries   = self::without( $entries, $entry );
			$entries[] = $entry;
			++$added;
		}
		if ( ! $added ) {
			return new WP_Error( 'nwp_pismo_bad_csv', __( 'No valid rows found. Expected columns: word, type, cyrillic.', 'nikolic-serbian-cyrillic-latin' ), array( 'status' => 400 ) );
		}
		self::save( $entries );
		return array( $added, $skipped );
	}

	/**
	 * My dictionary as a CSV file (opens in Excel and Google Sheets).
	 *
	 * @return string
	 */
	public static function export_csv() {
		$names = array(
			'exception' => 'izuzetak',
			'ignore'    => 'latinica',
			'protected' => 'zasticen',
			'ok'        => 'provereno',
		);
		$q     = static function ( $v ) {
			$v = self::csv_text( $v );
			return preg_match( '/[",;\n]/', $v ) ? '"' . str_replace( '"', '""', $v ) . '"' : $v;
		};
		$rows  = array( 'rec,vrsta,cirilica' );
		foreach ( self::entries() as $e ) {
			$rows[] = $q( $e['word'] ) . ',' . $names[ $e['type'] ] . ',' . $q( $e['cyr'] );
		}
		return "\xEF\xBB\xBF" . implode( "\r\n", $rows ) . "\r\n";
	}

	/**
	 * A value as text for a cell of a CSV file. A spreadsheet reads a cell that starts with = + - @
	 * (or a tab or a line break) as a formula; an apostrophe in front makes it plain text. The import
	 * takes the apostrophe off again (csv_value()).
	 *
	 * @param string $v Value.
	 * @return string
	 */
	public static function csv_text( $v ) {
		$v = (string) $v;
		return preg_match( '/^[=+\-@\t\r\n]/', $v ) ? "'" . $v : $v;
	}

	/**
	 * The value of a cell written by csv_text().
	 *
	 * @param string $v Cell.
	 * @return string
	 */
	public static function csv_value( $v ) {
		$v = (string) $v;
		return preg_match( '/^\'[=+\-@\t\r\n]/', $v ) ? substr( $v, 1 ) : $v;
	}

	/**
	 * Words of the saved scan with their current result, reason and group (unknown: transliterated
	 * although unknown; kept: stays in Latin; mine: you decided).
	 *
	 * @return array{time:int,words:array,lorem:array}
	 */
	public static function scan_words() {
		$scan = get_option( self::OPTION_SCAN, array() );
		if ( empty( $scan['words'] ) || ! is_array( $scan['words'] ) ) {
			return array(
				'time'  => 0,
				'words' => array(),
				'lorem' => array(),
			);
		}
		$reviewed = self::reviewed();
		$kept     = array( 'english', 'foreign', 'camel', 'ignore', 'app', 'app_cyr' );
		$words    = self::with_result( $scan['words'] );
		foreach ( $words as &$w ) {
			$w['reviewed'] = isset( $reviewed[ NWP_Pismo_Transliterator::lower( $w['word'] ) ] );
			if ( $w['reviewed'] || in_array( $w['reason'], array( 'exception', 'ignore' ), true ) ) {
				$w['group'] = 'mine';
			} else {
				$w['group'] = in_array( $w['reason'], $kept, true ) ? 'kept' : 'unknown';
			}
		}
		unset( $w );
		return array(
			'time'  => (int) $scan['time'],
			'words' => $words,
			'lorem' => isset( $scan['lorem'] ) ? (array) $scan['lorem'] : array(),
		);
	}

	/**
	 * Why a word is shown as it is (the reason of NWP_Pismo_Transliterator::explain()).
	 *
	 * @param string $reason Reason.
	 * @return string
	 */
	public static function reason_label( $reason ) {
		$labels = array(
			'dictionary'  => __( 'in the Serbian dictionary', 'nikolic-serbian-cyrillic-latin' ),
			'restored'    => __( 'diacritics restored', 'nikolic-serbian-cyrillic-latin' ),
			'unknown'     => __( 'not in the dictionary: transliterated by rules', 'nikolic-serbian-cyrillic-latin' ),
			'converted'   => __( 'transliterated by rules', 'nikolic-serbian-cyrillic-latin' ),
			'exception'   => __( 'your exception', 'nikolic-serbian-cyrillic-latin' ),
			'ignore'      => __( 'stays in Latin (your list or built-in list)', 'nikolic-serbian-cyrillic-latin' ),
			'english'     => __( 'English word: stays in Latin', 'nikolic-serbian-cyrillic-latin' ),
			'foreign'     => __( 'foreign letters, currency or brand: stays in Latin', 'nikolic-serbian-cyrillic-latin' ),
			'camel'       => __( 'brand name (CamelCase): stays in Latin', 'nikolic-serbian-cyrillic-latin' ),
			'roman'       => __( 'Roman numeral: stays in Latin', 'nikolic-serbian-cyrillic-latin' ),
			'app'         => __( 'foreign name: stays Latin', 'nikolic-serbian-cyrillic-latin' ),
			'app_cyr'     => __( 'foreign name: Cyrillic by pronunciation', 'nikolic-serbian-cyrillic-latin' ),
			'transcribed' => __( 'foreign name: written by pronunciation', 'nikolic-serbian-cyrillic-latin' ),
			'protected'   => __( 'protected name: never changes', 'nikolic-serbian-cyrillic-latin' ),
			'text'        => __( 'several words', 'nikolic-serbian-cyrillic-latin' ),
			'none'        => __( 'nothing to transliterate', 'nikolic-serbian-cyrillic-latin' ),
		);
		return isset( $labels[ $reason ] ) ? $labels[ $reason ] : '';
	}

	/* ------------------------------------------------------------------
	 * REST
	 * ------------------------------------------------------------------ */

	/**
	 * Routes.
	 */
	public static function rest_routes() {
		$admin = static function () {
			return current_user_can( 'manage_options' );
		};
		NWP_Pismo::rest_route(
			'/scan/last',
			array(
				'methods'             => 'POST',
				'permission_callback' => $admin,
				'callback'            => array( __CLASS__, 'rest_scan_save' ),
			)
		);
	}

	/**
	 * CSV → rows. Columns: word, type, cyrillic. Header row optional.
	 * Type accepts English keys and Serbian labels (izuzetak, latinica, zaštićen, provereno).
	 *
	 * @param string $csv CSV text.
	 * @return array
	 */
	public static function parse_csv( $csv ) {
		$csv  = preg_replace( '/^\xEF\xBB\xBF/', '', (string) $csv );
		$map  = array(
			'exception' => 'exception',
			'izuzetak'  => 'exception',
			'изузетак'  => 'exception',
			'ignore'    => 'ignore',
			'latin'     => 'ignore',
			'latinica'  => 'ignore',
			'латиница'  => 'ignore',
			'protected' => 'protected',
			'zasticen'  => 'protected',
			'zaštićen'  => 'protected',
			'заштићен'  => 'protected',
			'ok'        => 'ok',
			'provereno' => 'ok',
			'проверено' => 'ok',
		);
		$rows = array();
		foreach ( array_slice( preg_split( '/\r\n|\r|\n/', $csv ), 0, 20000 ) as $line ) {
			if ( '' === trim( $line ) ) {
				continue;
			}
			$sep  = ( substr_count( $line, ';' ) > substr_count( $line, ',' ) ) ? ';' : ',';
			$cols = array_map( 'trim', str_getcsv( $line, $sep, '"', '\\' ) );
			$cols = array_map( array( __CLASS__, 'csv_value' ), $cols );
			$type = isset( $cols[1] ) ? mb_strtolower( $cols[1], 'UTF-8' ) : '';
			if ( ! isset( $map[ $type ] ) ) {
				// Header or unknown type. "word = ћирилица" lines are exceptions too.
				if ( 1 === count( $cols ) && false !== strpos( $cols[0], '=' ) ) {
					list( $lat, $cyr ) = array_map( 'trim', explode( '=', $cols[0], 2 ) );
					$rows[]            = array(
						'word' => $lat,
						'type' => 'exception',
						'cyr'  => $cyr,
					);
				}
				continue;
			}
			$rows[] = array(
				'word' => $cols[0],
				'type' => $map[ $type ],
				'cyr'  => isset( $cols[2] ) ? $cols[2] : '',
			);
		}
		return $rows;
	}

	/* ------------------------------------------------------------------
	 * Saved scan
	 * ------------------------------------------------------------------ */

	/**
	 * POST /scan/last: save the result of a finished scan.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return array
	 */
	public static function rest_scan_save( $req ) {
		$prev  = get_option( self::OPTION_SCAN, array() );
		$known = array();
		if ( ! empty( $prev['words'] ) && is_array( $prev['words'] ) ) {
			foreach ( $prev['words'] as $w ) {
				$known[ NWP_Pismo_Transliterator::lower( $w['word'] ) ] = true;
			}
		}
		$first = empty( $known );
		$words = array();
		foreach ( array_slice( (array) $req['words'], 0, 5000 ) as $w ) {
			if ( ! is_array( $w ) || empty( $w['word'] ) ) {
				continue;
			}
			$word = trim( sanitize_text_field( (string) $w['word'] ) );
			if ( '' === $word || preg_match( '/\s/u', $word ) ) {
				continue;
			}
			$sources = array();
			foreach ( array_slice( isset( $w['sources'] ) ? (array) $w['sources'] : array(), 0, 3 ) as $id ) {
				$sources[] = absint( $id );
			}
			$words[] = array(
				'word'    => $word,
				'count'   => isset( $w['count'] ) ? absint( $w['count'] ) : 1,
				'context' => isset( $w['context'] ) ? mb_substr( sanitize_text_field( (string) $w['context'] ), 0, 160 ) : '',
				'sources' => array_values( array_filter( $sources ) ),
				'new'     => ! $first && ! isset( $known[ NWP_Pismo_Transliterator::lower( $word ) ] ),
			);
		}
		$lorem = array();
		foreach ( array_slice( (array) $req['lorem'], 0, 500 ) as $id ) {
			$lorem[] = absint( $id ); // 0 = home page, menus or categories.
		}
		$scan = array(
			'time'  => time(),
			'words' => $words,
			'lorem' => array_values( array_unique( $lorem ) ),
		);
		update_option( self::OPTION_SCAN, $scan, false );
		return array( 'saved' => count( $words ) ); // The page opens the list again and reads the scan there.
	}
}
