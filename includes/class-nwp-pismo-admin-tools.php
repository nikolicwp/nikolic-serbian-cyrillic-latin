<?php
/**
 * Dashboard of the plugin: the "Tools" screen.
 *
 * @package NWP_Pismo
 */

defined( 'ABSPATH' ) || exit;

/**
 * The "Tools" screen. Read only while it is open.
 */
class NWP_Pismo_Admin_Tools extends NWP_Pismo_Admin {

	/**
	 * Only the screen: the hooks of the dashboard belong to NWP_Pismo_Admin.
	 *
	 * @param NWP_Pismo $plugin Plugin.
	 */
	public function __construct( NWP_Pismo $plugin ) {
		$this->p = $plugin;
	}

	/**
	 * The tab.
	 */
	public function render() {
		$this->tab_tools();
	}

	/**
	 * Tools screen.
	 */
	protected function tab_tools() {
		$types = NWP_Pismo_Content::post_types();
		if ( NWP_Pismo_Multilingual::plugin_name() ) {
			$msg = NWP_Pismo_Multilingual::content_is_serbian()
				/* translators: %s: plugin name such as WPML */
				? sprintf( __( '%s is active: the tools below process only content in Serbian.', 'nikolic-serbian-cyrillic-latin' ), NWP_Pismo_Multilingual::plugin_name() )
				/* translators: %1$s: plugin name such as TranslatePress */
				: sprintf( __( 'This site is written in another language and %1$s translates it into Serbian. The plugin works on the Serbian pages. The tools that change saved content are not shown here: the translations are edited in %1$s.', 'nikolic-serbian-cyrillic-latin' ), NWP_Pismo_Multilingual::plugin_name() );
			echo '<div class="notice notice-info inline"><p>' . esc_html( $msg ) . '</p></div>';
		}
		$pending = NWP_Pismo_Bases::wc_pending();
		// The saved content of a translated site is in another language: nothing there for these tools to change.
		if ( NWP_Pismo_Multilingual::content_is_serbian() ) {
			$this->content_tools( $types, $pending );
		}
		?>

		<h2 class="title" id="nwp-pismo-test"><?php esc_html_e( 'Test transliteration', 'nikolic-serbian-cyrillic-latin' ); ?></h2>
		<p><?php esc_html_e( 'Type or paste any text (HTML allowed) and check the result with your current settings.', 'nikolic-serbian-cyrillic-latin' ); ?></p>
		<div class="nwp-pismo-tester">
			<p><textarea id="nwp-pismo-test-in" rows="6" class="large-text" aria-label="<?php esc_attr_e( 'Text to test', 'nikolic-serbian-cyrillic-latin' ); ?>">Nadživeti, podžupan, džep, injekcija, konj, LJUBAV. WordPress sajt https://primer.rs, XIV vek.</textarea></p>
			<p><label><input type="checkbox" id="nwp-pismo-test-dj"> <?php esc_html_e( '"dj" → "đ"', 'nikolic-serbian-cyrillic-latin' ); ?></label></p>
			<p>
				<button type="button" class="button" data-nwp-pismo-test="cir"><?php esc_html_e( 'Latin → Cyrillic', 'nikolic-serbian-cyrillic-latin' ); ?></button>
				<button type="button" class="button" data-nwp-pismo-test="lat"><?php esc_html_e( 'Cyrillic → Latin', 'nikolic-serbian-cyrillic-latin' ); ?></button>
			</p>
			<p><textarea id="nwp-pismo-test-out" rows="6" class="large-text" readonly aria-label="<?php esc_attr_e( 'Result', 'nikolic-serbian-cyrillic-latin' ); ?>"></textarea></p>
			<p><button type="button" class="button" id="nwp-pismo-test-copy"><?php esc_html_e( 'Copy result', 'nikolic-serbian-cyrillic-latin' ); ?></button></p>
		</div>

		<h2 class="title" id="nwp-pismo-fonts"><?php esc_html_e( 'Check fonts', 'nikolic-serbian-cyrillic-latin' ); ?></h2>
		<p><?php esc_html_e( 'Checks whether the fonts your theme uses contain Cyrillic letters and Latin letters with diacritics (č, ć, š, ž, đ). A font without them is replaced by a fallback font, and that version of the site looks different.', 'nikolic-serbian-cyrillic-latin' ); ?></p>
		<?php
		$nwp_pismo_fc = get_option( NWP_Pismo_Fonts::OPTION, array() );
		$nwp_pismo_ff = ! empty( $nwp_pismo_fc['fonts'] ) ? $nwp_pismo_fc['fonts'] : array();
		?>
		<p><button type="button" class="button" id="nwp-pismo-fontcheck" data-url="<?php echo esc_url( NWP_Pismo_Multilingual::serbian_home_url() ); ?>"><?php esc_html_e( 'Check fonts', 'nikolic-serbian-cyrillic-latin' ); ?></button> <span class="nwp-pismo-font-status">
		<?php
		if ( ! empty( $nwp_pismo_fc['time'] ) ) {
			/* translators: %s: date */
			echo esc_html( sprintf( __( 'Last check: %s', 'nikolic-serbian-cyrillic-latin' ), wp_date( get_option( 'date_format' ), (int) $nwp_pismo_fc['time'] ) ) );
		}
		?>
		</span></p>
		<table class="widefat striped nwp-pismo-fonts"<?php echo $nwp_pismo_ff ? '' : ' hidden'; ?>>
			<thead><tr><th><?php esc_html_e( 'Font', 'nikolic-serbian-cyrillic-latin' ); ?></th><th><?php esc_html_e( 'Used for', 'nikolic-serbian-cyrillic-latin' ); ?></th><th><?php esc_html_e( 'Cyrillic', 'nikolic-serbian-cyrillic-latin' ); ?></th><th><?php esc_html_e( 'Latin č ć š ž đ', 'nikolic-serbian-cyrillic-latin' ); ?></th></tr></thead>
			<tbody>
				<?php foreach ( $nwp_pismo_ff as $f ) : ?>
					<tr>
						<td><?php echo esc_html( $f['name'] ); ?></td>
						<td><?php echo esc_html( implode( ', ', $f['roles'] ) ); ?></td>
						<?php if ( ! empty( $f['unknown'] ) ) : ?>
							<td><?php esc_html_e( 'not loaded: cannot check', 'nikolic-serbian-cyrillic-latin' ); ?></td><td>–</td>
						<?php else : ?>
							<td><?php echo $f['cyr'] ? esc_html__( 'missing', 'nikolic-serbian-cyrillic-latin' ) . ': ' . esc_html( implode( ' ', $f['cyr'] ) ) : '✓'; ?></td>
							<td><?php echo $f['lat'] ? esc_html__( 'missing', 'nikolic-serbian-cyrillic-latin' ) . ': ' . esc_html( implode( ' ', $f['lat'] ) ) : '✓'; ?></td>
						<?php endif; ?>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php if ( NWP_Pismo_Fonts::warnings() ) : ?>
			<div class="notice notice-warning inline nwp-pismo-font-warnings">
				<?php foreach ( NWP_Pismo_Fonts::warnings() as $w ) : ?>
					<p><?php echo esc_html( $w ); ?></p>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
		<p class="description nwp-pismo-font-tip" hidden><?php esc_html_e( 'Tip: fonts with full support include Roboto, Open Sans, Montserrat, Inter, Noto Sans, PT Sans and Source Sans 3. With Google Fonts, the "cyrillic" and "latin-ext" subsets must be loaded.', 'nikolic-serbian-cyrillic-latin' ); ?></p>

		<h2 class="title" id="nwp-pismo-settings-file"><?php esc_html_e( 'Export / import settings', 'nikolic-serbian-cyrillic-latin' ); ?></h2>
		<p><?php esc_html_e( 'Move settings, your exceptions and words to another site.', 'nikolic-serbian-cyrillic-latin' ); ?></p>
		<p><button type="button" class="button" id="nwp-pismo-export"><?php esc_html_e( 'Download settings (JSON)', 'nikolic-serbian-cyrillic-latin' ); ?></button></p>
		<p><label for="nwp-pismo-import-file"><?php esc_html_e( 'Settings file to import', 'nikolic-serbian-cyrillic-latin' ); ?></label><br>
			<input type="file" id="nwp-pismo-import-file" accept=".json,application/json"></p>
		<p><label><input type="checkbox" id="nwp-pismo-import-merge" checked> <?php esc_html_e( 'Only add exceptions and words (keep this site\'s other settings)', 'nikolic-serbian-cyrillic-latin' ); ?></label></p>
		<p><button type="button" class="button" id="nwp-pismo-import"><?php esc_html_e( 'Import', 'nikolic-serbian-cyrillic-latin' ); ?></button> <span class="nwp-pismo-import-status"></span></p>

		<h2 class="title" id="nwp-pismo-cache"><?php esc_html_e( 'Page cache', 'nikolic-serbian-cyrillic-latin' ); ?></h2>
		<p><?php esc_html_e( 'If a page still shows the old script, clear the page cache.', 'nikolic-serbian-cyrillic-latin' ); ?></p>
		<form method="post">
			<?php wp_nonce_field( 'nwp_pismo_purge', 'nwp_pismo_purge_nonce' ); ?>
			<p>
				<button type="submit" class="button" name="nwp_pismo_purge" value="1"><?php esc_html_e( 'Clear page cache', 'nikolic-serbian-cyrillic-latin' ); ?></button>
				<?php
				if ( isset( $_POST['nwp_pismo_purge'], $_POST['nwp_pismo_purge_nonce'] ) && wp_verify_nonce( sanitize_key( $_POST['nwp_pismo_purge_nonce'] ), 'nwp_pismo_purge' ) ) {
					self::purge_page_caches();
					echo '<strong>' . esc_html__( 'Done.', 'nikolic-serbian-cyrillic-latin' ) . '</strong>';
				}
				?>
			</p>
		</form>
		<?php
	}


	/**
	 * The tools that change saved content: page addresses and the script of saved posts.
	 *
	 * @param WP_Post_Type[] $types   Content types.
	 * @param array          $pending Shop bases that wait for a decision.
	 */
	protected function content_tools( $types, $pending ) {
		?>
		<h2 class="title" id="nwp-pismo-addresses"><?php esc_html_e( 'Page addresses (URL)', 'nikolic-serbian-cyrillic-latin' ); ?></h2>
		<p><?php esc_html_e( 'The address of a page is the part after the domain: sajt.rs/usluge/ or sajt.rs/услуге/. Latin addresses are easier to share, type and read in every program.', 'nikolic-serbian-cyrillic-latin' ); ?></p>
		<?php self::address_rules(); ?>
		<?php self::address_status(); ?>
		<?php self::wc_bases_box(); ?>
		<?php self::bases_table(); ?>
		<div class="nwp-pismo-bulk">
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Change existing Cyrillic addresses to Latin', 'nikolic-serbian-cyrillic-latin' ); ?></th>
					<td>
						<fieldset><legend class="screen-reader-text"><span><?php esc_html_e( 'Content types:', 'nikolic-serbian-cyrillic-latin' ); ?></span></legend>
							<?php foreach ( $types as $key => $type ) : ?>
								<label><input type="checkbox" class="nwp-pismo-types" value="<?php echo esc_attr( $key ); ?>" <?php checked( ! empty( $type->public ) ); ?>> <?php echo esc_html( $type->labels->name ); ?></label><br>
							<?php endforeach; ?>
						</fieldset>
						<?php // One main action on the screen: the shop addresses while they wait for a decision, otherwise this one. ?>
						<p>
							<button type="button" class="button" data-nwp-pismo-run="slugs" data-dry="1"><?php esc_html_e( 'Count', 'nikolic-serbian-cyrillic-latin' ); ?></button>
							<button type="button" class="button<?php echo $pending ? '' : ' button-primary'; ?>" data-nwp-pismo-run="slugs" data-confirm="1"><?php esc_html_e( 'Change post and page addresses', 'nikolic-serbian-cyrillic-latin' ); ?></button>
						</p>
						<p>
							<button type="button" class="button" data-nwp-pismo-run="terms" data-dry="1"><?php esc_html_e( 'Count category / tag addresses', 'nikolic-serbian-cyrillic-latin' ); ?></button>
							<button type="button" class="button" data-nwp-pismo-run="terms" data-confirm="1"><?php esc_html_e( 'Change category / tag addresses', 'nikolic-serbian-cyrillic-latin' ); ?></button>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Restore previous addresses', 'nikolic-serbian-cyrillic-latin' ); ?></th>
					<td>
						<p class="nwp-pismo-restore-slugs">
							<button type="button" class="button" data-nwp-pismo-run="slugs_restore" data-confirm="1"><?php esc_html_e( 'Restore post addresses', 'nikolic-serbian-cyrillic-latin' ); ?></button>
							<button type="button" class="button" data-nwp-pismo-run="terms_restore" data-confirm="1"><?php esc_html_e( 'Restore category / tag addresses', 'nikolic-serbian-cyrillic-latin' ); ?></button>
						</p>
						<p class="description"><?php esc_html_e( 'Puts back the Cyrillic addresses that the plugin changed. The Latin addresses keep working and redirect to them.', 'nikolic-serbian-cyrillic-latin' ); ?></p>
					</td>
				</tr>
			</table>
			<div class="nwp-pismo-progress" hidden><progress class="nwp-pismo-bar" max="100" value="0"></progress><p class="nwp-pismo-status"></p></div>
		</div>

		<h2 class="title" id="nwp-pismo-content"><?php esc_html_e( 'Transliterate stored content', 'nikolic-serbian-cyrillic-latin' ); ?></h2>
		<p><?php esc_html_e( 'Permanently changes the script of titles, content and excerpts in the database. Not needed for showing the site in both scripts. Use it when you want to change the script your content is written in. The previous version of every post is saved and can be restored below.', 'nikolic-serbian-cyrillic-latin' ); ?></p>
		<div class="nwp-pismo-bulk" data-op="content">
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Content types:', 'nikolic-serbian-cyrillic-latin' ); ?></th>
					<td>
						<fieldset><legend class="screen-reader-text"><span><?php esc_html_e( 'Content types:', 'nikolic-serbian-cyrillic-latin' ); ?></span></legend>
							<?php foreach ( $types as $key => $type ) : ?>
								<label><input type="checkbox" class="nwp-pismo-types" value="<?php echo esc_attr( $key ); ?>" <?php checked( in_array( $key, array( 'post', 'page' ), true ) ); ?>> <?php echo esc_html( $type->labels->name ); ?></label><br>
							<?php endforeach; ?>
						</fieldset>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Fields:', 'nikolic-serbian-cyrillic-latin' ); ?></th>
					<td>
						<fieldset><legend class="screen-reader-text"><span><?php esc_html_e( 'Fields:', 'nikolic-serbian-cyrillic-latin' ); ?></span></legend>
							<label><input type="checkbox" class="nwp-pismo-fields" value="title" checked> <?php esc_html_e( 'Title', 'nikolic-serbian-cyrillic-latin' ); ?></label><br>
							<label><input type="checkbox" class="nwp-pismo-fields" value="content" checked> <?php esc_html_e( 'Content', 'nikolic-serbian-cyrillic-latin' ); ?></label><br>
							<label><input type="checkbox" class="nwp-pismo-fields" value="excerpt" checked> <?php esc_html_e( 'Excerpt', 'nikolic-serbian-cyrillic-latin' ); ?></label><br>
							<?php if ( function_exists( 'get_field_objects' ) ) : ?>
								<label><input type="checkbox" class="nwp-pismo-fields" value="acf" checked> <?php esc_html_e( 'ACF fields (text, text area, editor)', 'nikolic-serbian-cyrillic-latin' ); ?></label><br>
							<?php endif; ?>
						</fieldset>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Direction:', 'nikolic-serbian-cyrillic-latin' ); ?></th>
					<td>
						<fieldset><legend class="screen-reader-text"><span><?php esc_html_e( 'Direction:', 'nikolic-serbian-cyrillic-latin' ); ?></span></legend>
							<label><input type="radio" name="nwp-pismo-bulk-to" value="lat" checked> <?php esc_html_e( 'Cyrillic → Latin', 'nikolic-serbian-cyrillic-latin' ); ?></label><br>
							<label><input type="radio" name="nwp-pismo-bulk-to" value="cir"> <?php esc_html_e( 'Latin → Cyrillic', 'nikolic-serbian-cyrillic-latin' ); ?></label>
						</fieldset>
					</td>
				</tr>
			</table>
			<p>
				<button type="button" class="button" data-nwp-pismo-run="content" data-dry="1"><?php esc_html_e( 'Count posts to change', 'nikolic-serbian-cyrillic-latin' ); ?></button>
				<button type="button" class="button" data-nwp-pismo-run="content" data-confirm="1"><?php esc_html_e( 'Transliterate', 'nikolic-serbian-cyrillic-latin' ); ?></button>
				<button type="button" class="button" data-nwp-pismo-run="restore" data-confirm="1"><?php esc_html_e( 'Restore previous versions', 'nikolic-serbian-cyrillic-latin' ); ?></button>
			</p>
			<div class="nwp-pismo-progress" hidden><progress class="nwp-pismo-bar" max="100" value="0"></progress><p class="nwp-pismo-status"></p></div>
		</div>
		<p class="description">
		<?php
		esc_html_e( 'Block builders (GreenShift, Stackable and other blocks that keep text in their settings) are converted together with the text, so the editor shows them without errors.', 'nikolic-serbian-cyrillic-latin' );
		echo ' ';
		esc_html_e( 'Page builders that store content outside the editor (Elementor, Divi data) are shown correctly on the site, but are not changed by this tool. Single posts can also be converted from the posts list (row and bulk actions) and inside the block editor.', 'nikolic-serbian-cyrillic-latin' );
		?>
		</p>
		<?php
	}

	/**
	 * Existing Cyrillic WooCommerce bases: the owner decides, the plugin never switches them by itself.
	 */
	public static function wc_bases_box() {
		if ( ! NWP_Pismo_Settings::get( 'latin_bases' ) || ! function_exists( 'WC' ) ) {
			return;
		}
		$choice  = NWP_Pismo_Bases::wc_choice();
		$pending = NWP_Pismo_Bases::wc_pending();
		$has_old = NWP_Pismo_Bases::wc_has_cyrillic( $choice['original'] );
		if ( ! $pending && ! $has_old ) {
			return;
		}
		$done = isset( $_GET['nwp_pismo_wc'] ) ? sanitize_key( wp_unslash( $_GET['nwp_pismo_wc'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$url  = admin_url( 'admin-post.php' );
		?>
		<div class="nwp-pismo-wcbases<?php echo $pending ? ' is-pending' : ''; ?>">
			<?php if ( 'latin' === $done ) : ?>
				<div class="notice notice-success inline"><p><?php esc_html_e( 'The shop addresses are Latin now. The old Cyrillic addresses redirect (301) to them while the plugin is active.', 'nikolic-serbian-cyrillic-latin' ); ?></p></div>
			<?php elseif ( 'cyrillic' === $done ) : ?>
				<div class="notice notice-info inline"><p><?php esc_html_e( 'The shop keeps its Cyrillic addresses. You can switch them to Latin here at any time.', 'nikolic-serbian-cyrillic-latin' ); ?></p></div>
			<?php endif; ?>
			<h3><?php esc_html_e( 'Shop addresses (WooCommerce)', 'nikolic-serbian-cyrillic-latin' ); ?></h3>
			<?php if ( $pending ) : ?>
				<div class="notice notice-warning inline"><p><strong><?php esc_html_e( 'Your shop already uses Cyrillic addresses:', 'nikolic-serbian-cyrillic-latin' ); ?></strong>
					<?php foreach ( $pending as $base ) : ?>
						<code>/<?php echo esc_html( $base ); ?>/</code>
					<?php endforeach; ?>
				</p></div>
				<p>
				<?php
				esc_html_e( 'The plugin has not changed them: search engines, links in emails, ads and other sites know these addresses. If you switch to Latin, the old addresses redirect (301) to the new ones while the plugin is active, and the Latin addresses stay even after the plugin is deactivated.', 'nikolic-serbian-cyrillic-latin' );
				echo ' ';
				esc_html_e( 'Should you remove the plugin one day, keep the redirects with another plugin or switch back to Cyrillic here before removing it.', 'nikolic-serbian-cyrillic-latin' );
				?>
				</p>
				<form method="post" action="<?php echo esc_url( $url ); ?>">
					<?php wp_nonce_field( 'nwp_pismo_wc_bases' ); ?>
					<input type="hidden" name="action" value="nwp_pismo_wc_bases">
					<button type="submit" class="button button-primary" name="to" value="latin"><?php esc_html_e( 'Switch the shop addresses to Latin (recommended)', 'nikolic-serbian-cyrillic-latin' ); ?></button>
					<button type="submit" class="button" name="to" value="cyrillic"><?php esc_html_e( 'Keep Cyrillic', 'nikolic-serbian-cyrillic-latin' ); ?></button>
				</form>
			<?php elseif ( 'cyrillic' === $choice['state'] ) : ?>
				<div class="notice notice-info inline"><p><?php esc_html_e( 'The shop keeps its Cyrillic addresses (your choice). The Latin version of the site uses them too.', 'nikolic-serbian-cyrillic-latin' ); ?></p></div>
				<form method="post" action="<?php echo esc_url( $url ); ?>">
					<?php wp_nonce_field( 'nwp_pismo_wc_bases' ); ?>
					<input type="hidden" name="action" value="nwp_pismo_wc_bases">
					<button type="submit" class="button" name="to" value="latin"><?php esc_html_e( 'Switch the shop addresses to Latin', 'nikolic-serbian-cyrillic-latin' ); ?></button>
				</form>
			<?php else : ?>
				<div class="notice notice-success inline"><p><?php esc_html_e( 'The shop addresses are Latin; the previous Cyrillic ones redirect (301) while the plugin is active.', 'nikolic-serbian-cyrillic-latin' ); ?></p></div>
				<form method="post" action="<?php echo esc_url( $url ); ?>" data-confirm="<?php esc_attr_e( 'Put the Cyrillic shop addresses back? The Latin addresses stop working.', 'nikolic-serbian-cyrillic-latin' ); ?>">
					<?php wp_nonce_field( 'nwp_pismo_wc_bases' ); ?>
					<input type="hidden" name="action" value="nwp_pismo_wc_bases">
					<button type="submit" class="button" name="to" value="cyrillic"><?php esc_html_e( 'Restore the Cyrillic shop addresses', 'nikolic-serbian-cyrillic-latin' ); ?></button>
				</form>
			<?php endif; ?>
		</div>
		<?php
	}

	public static function bases_table() {
		if ( ! NWP_Pismo_Settings::get( 'latin_bases' ) ) {
			return;
		}
		$rows = NWP_Pismo_Bases::rows();
		if ( ! $rows ) {
			return;
		}
		?>
		<h3><?php esc_html_e( 'Address bases', 'nikolic-serbian-cyrillic-latin' ); ?></h3>
		<p class="description"><?php esc_html_e( 'Fixed parts of addresses that come from the translation or the Permalinks settings. They are always Latin; the Cyrillic form, where there was one, redirects (301) to the Latin one.', 'nikolic-serbian-cyrillic-latin' ); ?>
		<?php if ( NWP_Pismo_Bases::wc_undecided() ) : ?>
			<?php esc_html_e( 'The WooCommerce bases are the exception: they stay as they are until you choose above.', 'nikolic-serbian-cyrillic-latin' ); ?>
		<?php endif; ?></p>
		<table class="widefat striped nwp-pismo-bases">
			<thead><tr><th><?php esc_html_e( 'Base', 'nikolic-serbian-cyrillic-latin' ); ?></th><th><?php esc_html_e( 'Address', 'nikolic-serbian-cyrillic-latin' ); ?></th><th><?php esc_html_e( 'Old address (redirects)', 'nikolic-serbian-cyrillic-latin' ); ?></th></tr></thead>
			<tbody>
			<?php foreach ( $rows as $r ) : ?>
				<tr><td><?php echo esc_html( $r[0] ); ?></td><td><code>/<?php echo esc_html( $r[2] ); ?>/</code></td><td><?php echo '' !== $r[1] ? '<code>/' . esc_html( $r[1] ) . '/</code>' : '—'; ?></td></tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<?php
	}
}
