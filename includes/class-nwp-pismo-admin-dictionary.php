<?php
/**
 * Dashboard of the plugin: the "Dictionary" screen.
 *
 * @package NWP_Pismo
 */

defined( 'ABSPATH' ) || exit;

/**
 * The "Dictionary" screen: My dictionary (form on the left, list on the right, like Posts → Categories),
 * Check words on your site and Import / export. Read only while this screen is open or its forms are sent.
 */
class NWP_Pismo_Admin_Dictionary extends NWP_Pismo_Admin {

	/**
	 * Only the screen: the hooks of the dashboard belong to NWP_Pismo_Admin.
	 *
	 * @param NWP_Pismo $plugin Plugin.
	 */
	public function __construct( NWP_Pismo $plugin ) {
		$this->p = $plugin;
	}

	/**
	 * Parts of the screen.
	 *
	 * @return array
	 */
	protected static function sections() {
		return array(
			'words' => __( 'My dictionary', 'nikolic-serbian-cyrillic-latin' ),
			'scan'  => __( 'Check words on your site', 'nikolic-serbian-cyrillic-latin' ),
			'csv'   => __( 'Import / export (CSV)', 'nikolic-serbian-cyrillic-latin' ),
		);
	}

	/**
	 * Part shown now.
	 *
	 * @return string
	 */
	protected static function section() {
		$sec = isset( $_GET['sec'] ) ? sanitize_key( wp_unslash( $_GET['sec'] ) ) : 'words'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return isset( self::sections()[ $sec ] ) ? $sec : 'words';
	}

	/**
	 * Before the screen is drawn: the number of rows in Screen Options and the actions of the lists
	 * (Delete, Keep in Latin …), which come back to the list with a message.
	 */
	public static function load() {
		$scan = 'scan' === self::section();
		add_screen_option(
			'per_page',
			array(
				'label'   => __( 'Number of items per page:', 'nikolic-serbian-cyrillic-latin' ),
				'default' => 50,
				'option'  => $scan ? NWP_Pismo_List_Scan::PER_PAGE : NWP_Pismo_List_Words::PER_PAGE,
			)
		);
		$action = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( '-1' === $action || '' === $action ) {
			$action = isset( $_REQUEST['action2'] ) ? sanitize_key( wp_unslash( $_REQUEST['action2'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}
		if ( 0 !== strpos( $action, 'nwp_pismo_' ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		check_admin_referer( $scan ? 'bulk-nwp-pismo-scan-words' : 'bulk-nwp-pismo-words' );
		$words = isset( $_REQUEST['words'] ) ? array_map( 'sanitize_text_field', (array) wp_unslash( $_REQUEST['words'] ) ) : array();
		$back  = remove_query_arg( array( 'action', 'action2', 'words', '_wpnonce', '_wp_http_referer', 'nwp_pismo_msg', 'nwp_pismo_n' ), wp_get_referer() ? wp_get_referer() : self::screen_url( 'dictionary', array( 'sec' => self::section() ) ) );
		if ( $scan ) {
			$map  = array(
				'nwp_pismo_ignore' => 'ignore',
				'nwp_pismo_ok'     => 'ok',
				'nwp_pismo_reset'  => 'reset',
			);
			$done = isset( $map[ $action ] ) ? NWP_Pismo_Dictionary::decide( $words, $map[ $action ] ) : 0;
		} else {
			$rows = array();
			foreach ( $words as $key ) {
				$rows[] = explode( ':', $key, 2 );
			}
			$done = 'nwp_pismo_delete' === $action ? NWP_Pismo_Dictionary::remove( $rows ) : 0;
		}
		$done = is_wp_error( $done ) ? 0 : (int) $done;
		wp_safe_redirect(
			add_query_arg(
				array(
					'nwp_pismo_msg' => $scan ? 'decided' : 'deleted',
					'nwp_pismo_n'   => $done,
				),
				$back
			)
		);
		exit;
	}

	/**
	 * "Add a word" and "Update".
	 */
	public static function handle_add() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'nikolic-serbian-cyrillic-latin' ), 403 );
		}
		check_admin_referer( 'nwp_pismo_dict_add' );
		$in    = array(
			'word' => isset( $_POST['word'] ) ? sanitize_text_field( wp_unslash( $_POST['word'] ) ) : '',
			'type' => isset( $_POST['type'] ) ? sanitize_key( wp_unslash( $_POST['type'] ) ) : '',
			'cyr'  => isset( $_POST['cyr'] ) ? sanitize_text_field( wp_unslash( $_POST['cyr'] ) ) : '',
		);
		$old   = isset( $_POST['old_word'], $_POST['old_type'] ) && '' !== $_POST['old_word'] ? array(
			'word' => sanitize_text_field( wp_unslash( $_POST['old_word'] ) ),
			'type' => sanitize_key( wp_unslash( $_POST['old_type'] ) ),
		) : null;
		$entry = NWP_Pismo_Dictionary::put( $in, $old );
		if ( is_wp_error( $entry ) ) {
			$args = array(
				'nwp_pismo_err' => $entry->get_error_code(),
				'add'           => rawurlencode( $in['word'] ),
				'type'          => $in['type'],
				'cyr'           => rawurlencode( $in['cyr'] ),
			);
			if ( $old ) {
				$args = array_merge(
					$args,
					array(
						'edit'  => rawurlencode( $old['word'] ),
						'etype' => $old['type'],
					)
				);
			}
			wp_safe_redirect( self::screen_url( 'dictionary', $args ) . '#nwp-pismo-add' );
			exit;
		}
		wp_safe_redirect(
			self::screen_url(
				'dictionary',
				array(
					'nwp_pismo_msg' => $old ? 'updated' : 'added',
					's'             => rawurlencode( $entry['word'] ),
				)
			)
		);
		exit;
	}

	/**
	 * "Download CSV".
	 */
	public static function handle_export() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'nikolic-serbian-cyrillic-latin' ), 403 );
		}
		check_admin_referer( 'nwp_pismo_dict_export' );
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=nwp-pismo-recnik.csv' );
		echo NWP_Pismo_Dictionary::export_csv(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- a CSV file, not HTML.
		exit;
	}

	/**
	 * "Import".
	 */
	public static function handle_import() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'nikolic-serbian-cyrillic-latin' ), 403 );
		}
		check_admin_referer( 'nwp_pismo_dict_import' );
		$file = isset( $_FILES['csv']['tmp_name'] ) ? sanitize_text_field( $_FILES['csv']['tmp_name'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$args = array( 'sec' => 'csv' );
		if ( '' === $file || ! is_uploaded_file( $file ) ) {
			$args['nwp_pismo_err'] = 'nwp_pismo_no_file';
		} else {
			$done = NWP_Pismo_Dictionary::import_csv( (string) file_get_contents( $file ), ! empty( $_POST['replace'] ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			if ( is_wp_error( $done ) ) {
				$args['nwp_pismo_err'] = $done->get_error_code();
			} else {
				$args['nwp_pismo_msg']  = 'imported';
				$args['nwp_pismo_n']    = $done[0];
				$args['nwp_pismo_skip'] = $done[1];
			}
		}
		wp_safe_redirect( self::screen_url( 'dictionary', $args ) );
		exit;
	}

	/**
	 * The screen: its three parts as tabs (like Tools → Site Health), then the open part.
	 */
	public function render() {
		$cur = self::section();
		echo '<nav class="nav-tab-wrapper wp-clearfix" aria-label="' . esc_attr__( 'Dictionary', 'nikolic-serbian-cyrillic-latin' ) . '">';
		foreach ( self::sections() as $key => $name ) {
			printf(
				'<a class="nav-tab%s" href="%s"%s>%s</a>',
				$key === $cur ? ' nav-tab-active' : '',
				esc_url( self::screen_url( 'dictionary', 'words' === $key ? array() : array( 'sec' => $key ) ) ),
				$key === $cur ? ' aria-current="page"' : '',
				esc_html( $name )
			);
		}
		echo '</nav>';
		self::messages();
		$this->{ 'part_' . $cur }();
	}

	/**
	 * Messages after an action (WordPress notices).
	 */
	protected static function messages() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$msg  = isset( $_GET['nwp_pismo_msg'] ) ? sanitize_key( wp_unslash( $_GET['nwp_pismo_msg'] ) ) : '';
		$n    = isset( $_GET['nwp_pismo_n'] ) ? absint( $_GET['nwp_pismo_n'] ) : 0;
		$skip = isset( $_GET['nwp_pismo_skip'] ) ? absint( $_GET['nwp_pismo_skip'] ) : 0;
		$err  = isset( $_GET['nwp_pismo_err'] ) ? sanitize_key( wp_unslash( $_GET['nwp_pismo_err'] ) ) : '';
		// phpcs:enable
		$texts  = array(
			'added'    => __( 'The word is added. The site is updated.', 'nikolic-serbian-cyrillic-latin' ),
			'updated'  => __( 'The word is changed. The site is updated.', 'nikolic-serbian-cyrillic-latin' ),
			/* translators: %d: number of words */
			'deleted'  => sprintf( _n( '%d word deleted.', '%d words deleted.', $n, 'nikolic-serbian-cyrillic-latin' ), $n ),
			/* translators: %d: number of words */
			'decided'  => sprintf( _n( 'Decision saved for %d word. The site is updated.', 'Decision saved for %d words. The site is updated.', $n, 'nikolic-serbian-cyrillic-latin' ), $n ),
			/* translators: 1: imported words, 2: skipped words */
			'imported' => sprintf( __( 'Imported: %1$d, skipped: %2$d', 'nikolic-serbian-cyrillic-latin' ), $n, $skip ),
		);
		$errors = array(
			'nwp_pismo_bad_type' => __( 'Choose what to do with the word.', 'nikolic-serbian-cyrillic-latin' ),
			'nwp_pismo_bad_word' => __( 'Enter one word (a name of several words only as a protected name).', 'nikolic-serbian-cyrillic-latin' ),
			'nwp_pismo_bad_cyr'  => __( 'Enter the Cyrillic form.', 'nikolic-serbian-cyrillic-latin' ),
			'nwp_pismo_bad_csv'  => __( 'No valid rows found. Expected columns: word, type, cyrillic.', 'nikolic-serbian-cyrillic-latin' ),
			'nwp_pismo_no_file'  => __( 'Choose a file first.', 'nikolic-serbian-cyrillic-latin' ),
		);
		if ( isset( $texts[ $msg ] ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $texts[ $msg ] ) . '</p></div>';
		}
		if ( isset( $errors[ $err ] ) ) {
			echo '<div class="notice notice-error is-dismissible"><p>' . esc_html( $errors[ $err ] ) . '</p></div>';
		}
	}

	/**
	 * My dictionary: "Add a word" on the left, the list on the right.
	 */
	protected function part_words() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$edit  = isset( $_GET['edit'] ) ? sanitize_text_field( wp_unslash( $_GET['edit'] ) ) : '';
		$etype = isset( $_GET['etype'] ) ? sanitize_key( wp_unslash( $_GET['etype'] ) ) : '';
		$word  = isset( $_GET['add'] ) ? sanitize_text_field( wp_unslash( $_GET['add'] ) ) : $edit;
		$type  = isset( $_GET['type'] ) && isset( $_GET['add'] ) ? sanitize_key( wp_unslash( $_GET['type'] ) ) : $etype;
		$cyr   = isset( $_GET['cyr'] ) ? sanitize_text_field( wp_unslash( $_GET['cyr'] ) ) : '';
		// phpcs:enable
		if ( '' !== $edit && ! isset( $_GET['cyr'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			foreach ( NWP_Pismo_Dictionary::entries() as $e ) {
				if ( $e['type'] === $etype && $e['word'] === $edit ) {
					$cyr = $e['cyr'];
				}
			}
		}
		$list = new NWP_Pismo_List_Words();
		$list->prepare_items();
		?>
		<div id="col-container" class="wp-clearfix">
			<div id="col-left">
				<div class="col-wrap">
					<div class="form-wrap" id="nwp-pismo-add">
						<h2><?php echo '' !== $edit ? esc_html__( 'Edit word', 'nikolic-serbian-cyrillic-latin' ) : esc_html__( 'Add a word', 'nikolic-serbian-cyrillic-latin' ); ?></h2>
						<p><?php esc_html_e( 'Your decisions about words, used on the whole site: exceptions (how a Latin word is written in Cyrillic), words that stay in Latin, names that are never transliterated and words you checked.', 'nikolic-serbian-cyrillic-latin' ); ?></p>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<input type="hidden" name="action" value="nwp_pismo_dict_add">
							<?php wp_nonce_field( 'nwp_pismo_dict_add' ); ?>
							<?php if ( '' !== $edit ) : ?>
								<input type="hidden" name="old_word" value="<?php echo esc_attr( $edit ); ?>">
								<input type="hidden" name="old_type" value="<?php echo esc_attr( $etype ); ?>">
							<?php endif; ?>
							<div class="form-field form-required">
								<label for="nwp-pismo-dict-word"><?php esc_html_e( 'Word', 'nikolic-serbian-cyrillic-latin' ); ?></label>
								<input type="text" name="word" id="nwp-pismo-dict-word" value="<?php echo esc_attr( $word ); ?>" autocomplete="off" required aria-required="true" placeholder="<?php esc_attr_e( 'e.g. Nikolic', 'nikolic-serbian-cyrillic-latin' ); ?>">
							</div>
							<div class="form-field">
								<label for="nwp-pismo-dict-type"><?php esc_html_e( 'What to do', 'nikolic-serbian-cyrillic-latin' ); ?></label>
								<select name="type" id="nwp-pismo-dict-type">
									<option value="exception" <?php selected( $type, 'exception' ); ?>><?php esc_html_e( 'Exception: write it in Cyrillic like this', 'nikolic-serbian-cyrillic-latin' ); ?></option>
									<option value="ignore" <?php selected( $type, 'ignore' ); ?>><?php esc_html_e( 'Stays in Latin', 'nikolic-serbian-cyrillic-latin' ); ?></option>
									<option value="protected" <?php selected( $type, 'protected' ); ?>><?php esc_html_e( 'Protected name (exact, may have several words)', 'nikolic-serbian-cyrillic-latin' ); ?></option>
									<option value="ok" <?php selected( $type, 'ok' ); ?>><?php esc_html_e( 'Checked: correct as it is', 'nikolic-serbian-cyrillic-latin' ); ?></option>
								</select>
							</div>
							<div class="form-field">
								<label for="nwp-pismo-dict-cyr"><?php esc_html_e( 'Cyrillic', 'nikolic-serbian-cyrillic-latin' ); ?></label>
								<input type="text" name="cyr" id="nwp-pismo-dict-cyr" value="<?php echo esc_attr( $cyr ); ?>" autocomplete="off" placeholder="<?php esc_attr_e( 'e.g. Николић', 'nikolic-serbian-cyrillic-latin' ); ?>" aria-describedby="nwp-pismo-dict-cyr-desc">
								<p id="nwp-pismo-dict-cyr-desc"><?php esc_html_e( 'Only for an exception: how the word is written in Cyrillic.', 'nikolic-serbian-cyrillic-latin' ); ?></p>
							</div>
							<p class="submit">
								<?php submit_button( '' !== $edit ? __( 'Update', 'nikolic-serbian-cyrillic-latin' ) : __( 'Add', 'nikolic-serbian-cyrillic-latin' ), 'primary', 'submit', false ); ?>
								<?php if ( '' !== $edit ) : ?>
									<a class="button" href="<?php echo esc_url( self::screen_url( 'dictionary' ) ); ?>"><?php esc_html_e( 'Cancel', 'nikolic-serbian-cyrillic-latin' ); ?></a>
								<?php endif; ?>
							</p>
						</form>
					</div>
				</div>
			</div>
			<div id="col-right">
				<div class="col-wrap">
					<h2 class="screen-reader-text"><?php esc_html_e( 'My dictionary', 'nikolic-serbian-cyrillic-latin' ); ?></h2>
					<?php $list->views(); ?>
					<form method="get">
						<?php self::hidden_fields( 'words' ); ?>
						<?php $list->search_box( __( 'Search the dictionary', 'nikolic-serbian-cyrillic-latin' ), 'nwp-pismo-dict' ); ?>
						<?php $list->display(); ?>
					</form>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Fields that keep the screen when a list form is sent (search, filter, page).
	 *
	 * @param string $sec Part of the screen.
	 */
	protected static function hidden_fields( $sec ) {
		echo '<input type="hidden" name="page" value="' . esc_attr( self::PAGES['dictionary'] ) . '">';
		if ( 'words' !== $sec ) {
			echo '<input type="hidden" name="sec" value="' . esc_attr( $sec ) . '">';
		}
		foreach ( array( 'type', 'group' ) as $k ) {
			if ( isset( $_GET[ $k ] ) && ! isset( $_GET['add'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				echo '<input type="hidden" name="' . esc_attr( $k ) . '" value="' . esc_attr( sanitize_key( wp_unslash( $_GET[ $k ] ) ) ) . '">'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			}
		}
	}

	/**
	 * Check words on your site: the scan and the list of its words.
	 */
	protected function part_scan() {
		$list = new NWP_Pismo_List_Scan();
		$list->prepare_items();
		$time = $list->scan['time'];
		?>
		<h2><?php esc_html_e( 'Check words on your site', 'nikolic-serbian-cyrillic-latin' ); ?></h2>
		<p>
		<?php
		esc_html_e( 'Scans all published content, menus, categories and the home page (theme texts) and lists Latin words that are not in the Serbian dictionary: words that will be transliterated although unknown (names, typos, words without diacritics) and words that stay in Latin (English and foreign words).', 'nikolic-serbian-cyrillic-latin' );
		echo ' ';
		esc_html_e( 'Decide once per word. The site is updated immediately.', 'nikolic-serbian-cyrillic-latin' );
		?>
		</p>
		<p>
			<button type="button" class="button button-primary" id="nwp-pismo-scan"><?php echo $time ? esc_html__( 'Scan again', 'nikolic-serbian-cyrillic-latin' ) : esc_html__( 'Scan the site', 'nikolic-serbian-cyrillic-latin' ); ?></button>
			<span class="nwp-pismo-scan-status" aria-live="polite">
				<?php
				if ( $time ) {
					/* translators: 1: date and time, 2: number of words */
					echo esc_html( sprintf( __( 'Last scan: %1$s · words to review: %2$d', 'nikolic-serbian-cyrillic-latin' ), wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $time ), count( $list->scan['words'] ) ) );
				}
				?>
			</span>
		</p>
		<?php
		self::lorem_notice( $list->scan['lorem'] );
		if ( $time ) :
			?>
			<?php $list->views(); ?>
			<form method="get">
				<?php self::hidden_fields( 'scan' ); ?>
				<?php $list->search_box( __( 'Search words', 'nikolic-serbian-cyrillic-latin' ), 'nwp-pismo-scan' ); ?>
				<?php $list->display(); ?>
			</form>
			<p class="description"><?php esc_html_e( 'Words found in the Serbian dictionary are not listed. They are always transliterated correctly. "It is correct" marks a word you checked (a name, a new word): it moves to My decisions and is not offered again. The result is saved, so the list is here the next time you open this page.', 'nikolic-serbian-cyrillic-latin' ); ?></p>
			<?php
		endif;
	}

	/**
	 * Pages that still contain placeholder text (Lorem ipsum), from the last scan.
	 *
	 * @param array $ids Post IDs (0 = home page, menus or categories).
	 */
	protected static function lorem_notice( array $ids ) {
		if ( ! $ids ) {
			return;
		}
		$links = array();
		foreach ( $ids as $id ) {
			$post = $id ? get_post( $id ) : null;
			if ( $post ) {
				$links[] = '<a href="' . esc_url( (string) get_edit_post_link( $post ) ) . '">' . esc_html( wp_strip_all_tags( get_the_title( $post ) ) ) . '</a>';
			} elseif ( ! $id ) {
				$links[] = esc_html__( 'Home page, menu or categories', 'nikolic-serbian-cyrillic-latin' );
			}
		}
		/* translators: %d: number of places */
		echo '<div class="notice notice-warning inline"><p><strong>' . esc_html( sprintf( __( 'Placeholder text (Lorem ipsum) found in %d places.', 'nikolic-serbian-cyrillic-latin' ), count( $ids ) ) ) . '</strong> ' . esc_html__( 'It stays in Latin and is not listed below. Replace it with your own text before the site goes live:', 'nikolic-serbian-cyrillic-latin' ) . ' ' . implode( ' · ', $links ) . '</p></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
	}

	/**
	 * Import / export (CSV).
	 */
	protected function part_csv() {
		?>
		<h2><?php esc_html_e( 'Import / export (CSV)', 'nikolic-serbian-cyrillic-latin' ); ?></h2>
		<p><?php esc_html_e( 'A CSV file opens in Excel or Google Sheets. Columns: word, type, cyrillic. Types: izuzetak (exception), latinica (stays in Latin), zasticen (protected name), provereno (checked). Lines like "Nikolic = Николић" are also accepted.', 'nikolic-serbian-cyrillic-latin' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="nwp_pismo_dict_export">
			<?php wp_nonce_field( 'nwp_pismo_dict_export' ); ?>
			<?php submit_button( __( 'Download CSV', 'nikolic-serbian-cyrillic-latin' ), 'secondary', 'nwp-pismo-csv-export', true ); ?>
		</form>
		<h3><?php esc_html_e( 'Import', 'nikolic-serbian-cyrillic-latin' ); ?></h3>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
			<input type="hidden" name="action" value="nwp_pismo_dict_import">
			<?php wp_nonce_field( 'nwp_pismo_dict_import' ); ?>
			<p>
				<label for="nwp-pismo-dict-file"><?php esc_html_e( 'CSV file to import', 'nikolic-serbian-cyrillic-latin' ); ?></label><br>
				<input type="file" name="csv" id="nwp-pismo-dict-file" accept=".csv,.txt,text/csv,text/plain" required>
			</p>
			<p><label for="nwp-pismo-dict-replace"><input type="checkbox" name="replace" value="1" id="nwp-pismo-dict-replace"> <?php esc_html_e( 'Replace the whole dictionary (otherwise the file is added)', 'nikolic-serbian-cyrillic-latin' ); ?></label></p>
			<?php submit_button( __( 'Import', 'nikolic-serbian-cyrillic-latin' ), 'primary', 'nwp-pismo-csv-import', true ); ?>
		</form>
		<?php
	}
}
