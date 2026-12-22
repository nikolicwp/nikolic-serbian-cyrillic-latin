<?php
/**
 * Screen of the plugin: the "Settings" screen, one WordPress settings page.
 *
 * @package NWP_Pismo
 */

defined( 'ABSPATH' ) || exit;

/**
 * The "Settings" screen. Read only while it is open.
 */
class NWP_Pismo_Admin_Settings extends NWP_Pismo_Admin {

	/**
	 * Only the screen: the hooks of the dashboard belong to NWP_Pismo_Admin.
	 *
	 * @param NWP_Pismo $plugin Plugin.
	 */
	public function __construct( NWP_Pismo $plugin ) {
		$this->p = $plugin;
	}

	/**
	 * The "Help" tab of the screen: the longer explanations of the settings, one tab per part.
	 */
	public static function help_tabs() {
		$screen = get_current_screen();
		$tabs   = array(
			'script'   => array(
				__( 'Script', 'nikolic-serbian-cyrillic-latin' ),
				array(
					__( 'All switchers disappear at once: floating, menu item, block, widget, shortcode, Elementor and Bricks, admin bar and login page. There is no second version of the pages: /lat/ addresses and ?nwp_pismo= links lead to the normal address.', 'nikolic-serbian-cyrillic-latin' ),
					__( 'Texts, theme, plugins, shop and emails are still converted into this script. Your switcher settings are kept and work again when you choose "Yes".', 'nikolic-serbian-cyrillic-latin' ),
					__( 'About 500 names of apps, brands, companies, products, car makes, airlines, hotel chains, shops and media (Viber, WhatsApp, Instagram, Nike, Samsung, Toyota, Lidl, IKEA, Netflix, Booking, Hilton …) with their case forms.', 'nikolic-serbian-cyrillic-latin' ),
					__( 'Only in Cyrillic text; in Latin text the names stay as written.', 'nikolic-serbian-cyrillic-latin' ),
					__( 'Names that Serbian texts always write by pronunciation are written in Cyrillic regardless of this setting: people, cities, clubs, car models and dishes (Barcelona → Барселона, Octavia → Октавија, Mozart → Моцарт), and abbreviations too (EPS, NIS, UEFA, NATO).', 'nikolic-serbian-cyrillic-latin' ),
					__( '"telegram" and "signal" in lower case are ordinary words (послао сам телеграм). A name you add to "Stay in Latin" or as an exception in the Dictionary always wins.', 'nikolic-serbian-cyrillic-latin' ),
				),
			),
			'switcher' => array(
				__( 'Switcher and visitors', 'nikolic-serbian-cyrillic-latin' ),
				array(
					__( 'Other ways to show the switcher: Appearance → Menus (the "Script switcher" box), the "Script switcher" block, the Elementor widget and the Bricks element "Script switcher (Cyrillic and Latin)", the [nwp_pismo_prekidac] shortcode or the widget.', 'nikolic-serbian-cyrillic-latin' ),
					__( 'When a cookie notice, a shortcuts bar, an "Add to cart" bar or a chat button appears at the bottom of the screen, the switcher moves just above it and goes back down when it closes. Works with any theme and plugin, nothing has to be set up.', 'nikolic-serbian-cyrillic-latin' ),
					__( 'Developers can add selectors with the nwp_pismo_floating_avoid_selectors filter, move the switcher with the CSS variables --nwp-pismo-bottom and --nwp-pismo-side, and ask for a new check with the event nwp-pismo:floating-update.', 'nikolic-serbian-cyrillic-latin' ),
					__( 'Browsers in Croatian, Bosnian, Montenegrin, sr-Latn and foreign languages (also English, common in Serbia too) get Latin; Russian, Macedonian, Bulgarian and sr-Cyrl get Cyrillic; Serbian (sr) keeps the default script.', 'nikolic-serbian-cyrillic-latin' ),
					__( 'Under the login form (also lost password and registration), next to the WordPress language selector. Shown only when the login page is in Serbian; the choice is remembered like on the site.', 'nikolic-serbian-cyrillic-latin' ),
				),
			),
			'seo'      => array(
				__( 'Page addresses and SEO', 'nikolic-serbian-cyrillic-latin' ),
				array(
					__( 'These parts of an address come from the Serbian translation or from the Permalinks settings, not from your content, so they are changed automatically in both scripts.', 'nikolic-serbian-cyrillic-latin' ),
					__( 'The Latin bases are also written into the WooCommerce Permalinks settings, so the addresses stay the same even when the plugin is deactivated.', 'nikolic-serbian-cyrillic-latin' ),
					__( 'A shop that already has Cyrillic addresses is never changed by itself: you decide in Tools → Page addresses. The old Cyrillic addresses keep working and redirect (301) to the Latin ones.', 'nikolic-serbian-cyrillic-latin' ),
				),
			),
			'content'  => array(
				class_exists( 'WooCommerce' ) ? __( 'Content, store and emails', 'nikolic-serbian-cyrillic-latin' ) : __( 'Content and emails', 'nikolic-serbian-cyrillic-latin' ),
				array(
					__( 'Every image and file (PDF, document …) gets the fields "Script" (both, Cyrillic, Latin) and "Version for the other script"; images also what to do without a pair (show or hide). Choose the script of each item by hand: a pair without it does nothing.', 'nikolic-serbian-cyrillic-latin' ),
					__( 'The counterpart is shown on the other version of the site wherever the item appears: featured image, WooCommerce gallery, content, sharing image, backgrounds, links to the file and embedded files. Items without a mark and pages in other languages are not touched.', 'nikolic-serbian-cyrillic-latin' ),
					__( 'Confirmations of contact forms (Contact Form 7, WPForms, Fluent Forms, Forminator, Gravity Forms, Ninja Forms, Elementor forms …), registration and password reset. Emails to the site\'s administrators, editors and shop managers are never changed.', 'nikolic-serbian-cyrillic-latin' ),
					__( 'The script is saved with the order at checkout, so emails sent later from the dashboard (order completed, notes, refunds) also use it. Addresses and names typed by the customer are not changed.', 'nikolic-serbian-cyrillic-latin' ),
				),
			),
			'advanced' => array(
				__( 'Advanced', 'nikolic-serbian-cyrillic-latin' ),
				array(
					__( 'Themes and plugins that load Google Fonts the old way get only the basic Latin letters; Cyrillic and č ć š ž đ are then shown in another font. This adds the missing parts. The browser downloads them only on pages that use those letters, so the site is not slower.', 'nikolic-serbian-cyrillic-latin' ),
				),
			),
		);
		foreach ( $tabs as $id => $tab ) {
			$screen->add_help_tab(
				array(
					'id'      => 'nwp-pismo-help-' . $id,
					'title'   => $tab[0],
					'content' => '<p>' . implode( '</p><p>', array_map( 'esc_html', $tab[1] ) ) . '</p>',
				)
			);
		}
	}

	/**
	 * The screen: one form, the parts under their headings, one "Save Changes" button.
	 */
	public function render() {
		$s    = NWP_Pismo_Settings::all();
		$o    = NWP_Pismo_Settings::OPTION;
		$home = NWP_Pismo_Multilingual::serbian_home_url(); // /sr/ when Serbian is a second language of the site.
		$demo = trailingslashit( $home ) . $s[ 'slug_' . NWP_Pismo::other( $s['default_script'] ) ] . '/';
		$secs = array(
			'script'   => __( 'Script', 'nikolic-serbian-cyrillic-latin' ),
			'switcher' => __( 'Switcher and visitors', 'nikolic-serbian-cyrillic-latin' ),
			'seo'      => __( 'Page addresses and SEO', 'nikolic-serbian-cyrillic-latin' ),
			'content'  => class_exists( 'WooCommerce' ) ? __( 'Content, store and emails', 'nikolic-serbian-cyrillic-latin' ) : __( 'Content and emails', 'nikolic-serbian-cyrillic-latin' ),
			'advanced' => __( 'Advanced', 'nikolic-serbian-cyrillic-latin' ),
		);
		settings_errors();
		?>
		<form method="post" action="options.php">
			<?php settings_fields( 'nwp_pismo' ); ?>
			<input type="hidden" name="<?php echo esc_attr( NWP_Pismo_Settings::OPTION ); ?>[form]" value="1">

			<?php /* ---------------- Script ---------------- */ ?>
			<h2 class="title" id="nwp-pismo-script"><?php esc_html_e( 'Script', 'nikolic-serbian-cyrillic-latin' ); ?></h2>
				<?php if ( '' === NWP_Pismo_Multilingual::plugin() && ! NWP_Pismo_Multilingual::site_is_serbian() ) : ?>
					<div class="notice notice-info inline"><p><?php esc_html_e( 'The site language is not Serbian, so the plugin changes nothing on the site. If your content is in Serbian, choose "Serbian" under Site language.', 'nikolic-serbian-cyrillic-latin' ); ?></p></div>
				<?php endif; ?>
				<table class="form-table" role="presentation">
					<?php if ( '' === NWP_Pismo_Multilingual::plugin() ) : ?>
					<tr>
						<th scope="row"><?php esc_html_e( 'Site language', 'nikolic-serbian-cyrillic-latin' ); ?></th>
						<td>
							<fieldset><legend class="screen-reader-text"><span><?php esc_html_e( 'Site language', 'nikolic-serbian-cyrillic-latin' ); ?></span></legend>
								<label><input type="radio" name="<?php echo esc_attr( $o ); ?>[site_language]" value="auto" <?php checked( $s['site_language'], 'auto' ); ?>> <?php esc_html_e( 'Automatic (WordPress language)', 'nikolic-serbian-cyrillic-latin' ); ?></label><br>
								<label><input type="radio" name="<?php echo esc_attr( $o ); ?>[site_language]" value="serbian" <?php checked( $s['site_language'], 'serbian' ); ?>> <?php esc_html_e( 'Serbian', 'nikolic-serbian-cyrillic-latin' ); ?></label><br>
								<label><input type="radio" name="<?php echo esc_attr( $o ); ?>[site_language]" value="other" <?php checked( $s['site_language'], 'other' ); ?>> <?php esc_html_e( 'Another language', 'nikolic-serbian-cyrillic-latin' ); ?></label>
							</fieldset>
							<p class="description"><?php esc_html_e( 'The plugin works only on a site in Serbian. Choose "Serbian" if your content is in Serbian and WordPress is in another language.', 'nikolic-serbian-cyrillic-latin' ); ?></p>
						</td>
					</tr>
					<?php else : ?>
						<input type="hidden" name="<?php echo esc_attr( $o ); ?>[site_language]" value="<?php echo esc_attr( $s['site_language'] ); ?>">
					<?php endif; ?>
					<tr>
						<th scope="row"><?php esc_html_e( 'Visitors first see', 'nikolic-serbian-cyrillic-latin' ); ?></th>
						<td>
							<fieldset><legend class="screen-reader-text"><span><?php esc_html_e( 'Visitors first see', 'nikolic-serbian-cyrillic-latin' ); ?></span></legend>
								<label><input type="radio" name="<?php echo esc_attr( $o ); ?>[default_script]" value="cir" <?php checked( $s['default_script'], 'cir' ); ?>> Ћирилица</label><br>
								<label><input type="radio" name="<?php echo esc_attr( $o ); ?>[default_script]" value="lat" <?php checked( $s['default_script'], 'lat' ); ?>> Latinica</label>
							</fieldset>
							<p class="description"><?php esc_html_e( 'The default script of the site. The other script is created automatically.', 'nikolic-serbian-cyrillic-latin' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Visitors can switch the script', 'nikolic-serbian-cyrillic-latin' ); ?></th>
						<td>
							<fieldset><legend class="screen-reader-text"><span><?php esc_html_e( 'Visitors can switch the script', 'nikolic-serbian-cyrillic-latin' ); ?></span></legend>
								<label><input type="radio" name="<?php echo esc_attr( $o ); ?>[switching]" value="both" <?php checked( $s['switching'], 'both' ); ?>> <strong><?php esc_html_e( 'Yes: the site in both scripts, visitors choose', 'nikolic-serbian-cyrillic-latin' ); ?></strong> <em><?php esc_html_e( '(recommended)', 'nikolic-serbian-cyrillic-latin' ); ?></em></label>
								<p class="description"><?php esc_html_e( 'Switcher, a Latin address for every page (/lat/) for search engines, the visitor\'s choice remembered.', 'nikolic-serbian-cyrillic-latin' ); ?></p>
								<label><input type="radio" name="<?php echo esc_attr( $o ); ?>[switching]" value="single" <?php checked( $s['switching'], 'single' ); ?>> <strong><?php esc_html_e( 'No: the whole site only in the script chosen above', 'nikolic-serbian-cyrillic-latin' ); ?></strong></label>
								<p class="description"><?php esc_html_e( 'Every switcher disappears and /lat/ addresses lead to the normal address. The whole site is shown in the chosen script.', 'nikolic-serbian-cyrillic-latin' ); ?></p>
							</fieldset>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Texts on the site are written', 'nikolic-serbian-cyrillic-latin' ); ?></th>
						<td>
							<fieldset><legend class="screen-reader-text"><span><?php esc_html_e( 'Texts on the site are written', 'nikolic-serbian-cyrillic-latin' ); ?></span></legend>
								<label><input type="radio" name="<?php echo esc_attr( $o ); ?>[force_default]" value="1" <?php checked( (int) $s['force_default'], 1 ); ?>> <strong><?php esc_html_e( 'Mixed: in Cyrillic and in Latin', 'nikolic-serbian-cyrillic-latin' ); ?></strong> <em><?php esc_html_e( '(recommended)', 'nikolic-serbian-cyrillic-latin' ); ?></em></label>
								<p class="description"><?php esc_html_e( 'Texts written in the other script are converted on the default version too, so every page looks uniform.', 'nikolic-serbian-cyrillic-latin' ); ?></p>
								<label><input type="radio" name="<?php echo esc_attr( $o ); ?>[force_default]" value="0" <?php checked( (int) $s['force_default'], 0 ); ?>> <?php esc_html_e( 'Only in the script chosen above', 'nikolic-serbian-cyrillic-latin' ); ?></label>
								<p class="description"><?php esc_html_e( 'The default version is shown exactly as written; only the other version is converted.', 'nikolic-serbian-cyrillic-latin' ); ?></p>
							</fieldset>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Diacritics', 'nikolic-serbian-cyrillic-latin' ); ?></th>
						<td>
							<fieldset><legend class="screen-reader-text"><span><?php esc_html_e( 'Diacritics', 'nikolic-serbian-cyrillic-latin' ); ?></span></legend>
								<?php $this->checkbox( 'dj_mode', __( 'Latin text is written without diacritics: restore č, ć, š, ž and đ', 'nikolic-serbian-cyrillic-latin' ), __( 'Uses the Serbian dictionary and word frequency: zivot → живот, sta → шта, medju → међу, Djordje → Ђорђе, while podjednako stays подједнако. Enable only if your Latin content is written without diacritics.', 'nikolic-serbian-cyrillic-latin' ) ); ?>
							</fieldset>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Foreign names', 'nikolic-serbian-cyrillic-latin' ); ?></th>
						<td>
							<fieldset><legend class="screen-reader-text"><span><?php esc_html_e( 'Foreign names', 'nikolic-serbian-cyrillic-latin' ); ?></span></legend>
								<label><input type="radio" name="<?php echo esc_attr( $o ); ?>[app_names]" value="lat" <?php checked( $s['app_names'], 'lat' ); ?>> <?php esc_html_e( 'Stay in Latin, in every case form (recommended)', 'nikolic-serbian-cyrillic-latin' ); ?></label>
								<p class="description"><?php echo esc_html( 'Пишите нам на Viber · на Viberu · WhatsAppom · купио сам Toyotu · патике Nike · у Lidlu' ); ?></p>
								<label><input type="radio" name="<?php echo esc_attr( $o ); ?>[app_names]" value="cir" <?php checked( $s['app_names'], 'cir' ); ?>> <?php esc_html_e( 'Cyrillic by pronunciation', 'nikolic-serbian-cyrillic-latin' ); ?></label>
								<p class="description"><?php echo esc_html( 'Пишите нам на Вајбер · на Вајберу · Вотсапом · купио сам Тојоту · патике Најк · у Лидлу' ); ?></p>
							</fieldset>
							<p class="description"><?php esc_html_e( 'About 500 names of apps, brands and shops, only in Cyrillic text. A word in My dictionary always wins.', 'nikolic-serbian-cyrillic-latin' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Words and names', 'nikolic-serbian-cyrillic-latin' ); ?></th>
						<td>
							<fieldset><legend class="screen-reader-text"><span><?php esc_html_e( 'Words and names', 'nikolic-serbian-cyrillic-latin' ); ?></span></legend>
								<?php $this->checkbox( 'protect_site_name', __( 'Keep the site title as written (never transliterate it)', 'nikolic-serbian-cyrillic-latin' ), __( 'For a site title that is a brand written in Latin (e.g. "Fitnes Trener Pro"): it stays as written in page titles, email subjects and texts on the Cyrillic version too. Leave off when the title is a Serbian name you want in both scripts.', 'nikolic-serbian-cyrillic-latin' ) ); ?>
								<?php
								$nwp_pismo_counts = array_count_values( wp_list_pluck( NWP_Pismo_Dictionary::entries(), 'type' ) );
								printf(
									/* translators: 1: exceptions, 2: words in Latin, 3: protected names, 4: checked words */
									esc_html__( 'Exceptions: %1$d · Stay in Latin: %2$d · Protected names: %3$d · Checked words: %4$d', 'nikolic-serbian-cyrillic-latin' ),
									(int) ( isset( $nwp_pismo_counts['exception'] ) ? $nwp_pismo_counts['exception'] : 0 ),
									(int) ( isset( $nwp_pismo_counts['ignore'] ) ? $nwp_pismo_counts['ignore'] : 0 ),
									(int) ( isset( $nwp_pismo_counts['protected'] ) ? $nwp_pismo_counts['protected'] : 0 ),
									(int) ( isset( $nwp_pismo_counts['ok'] ) ? $nwp_pismo_counts['ok'] : 0 )
								);
								?>
								<p><a class="button" href="<?php echo esc_url( self::screen_url( 'dictionary' ) ); ?>"><?php esc_html_e( 'Open My dictionary', 'nikolic-serbian-cyrillic-latin' ); ?></a></p>
							</fieldset>
						</td>
					</tr>
				</table>

			<?php /* ---------------- Switcher and visitors ---------------- */ ?>
			<h2 class="title" id="nwp-pismo-switcher"><?php esc_html_e( 'Switcher and visitors', 'nikolic-serbian-cyrillic-latin' ); ?></h2>
				<?php if ( NWP_Pismo_Settings::single_script() ) : ?>
					<div class="notice notice-info inline"><p><?php echo esc_html( 'lat' === NWP_Pismo_Settings::single_script() ? __( 'The whole site is only in Latin (Script → Visitors can switch the script: No), so these settings do nothing now. They are kept for when you switch back.', 'nikolic-serbian-cyrillic-latin' ) : __( 'The whole site is only in Cyrillic (Script → Visitors can switch the script: No), so these settings do nothing now. They are kept for when you switch back.', 'nikolic-serbian-cyrillic-latin' ) ); ?> <a href="<?php echo esc_url( self::screen_url( 'settings' ) . '#nwp-pismo-script' ); ?>"><?php esc_html_e( 'Change', 'nikolic-serbian-cyrillic-latin' ); ?></a></p></div>
				<?php endif; ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="nwp-pismo-floating"><?php esc_html_e( 'Floating switcher', 'nikolic-serbian-cyrillic-latin' ); ?></label></th>
						<td>
							<select id="nwp-pismo-floating" name="<?php echo esc_attr( $o ); ?>[floating]">
								<option value="none" <?php selected( $s['floating'], 'none' ); ?>><?php esc_html_e( 'Off', 'nikolic-serbian-cyrillic-latin' ); ?></option>
								<option value="left" <?php selected( $s['floating'], 'left' ); ?>><?php esc_html_e( 'Bottom left', 'nikolic-serbian-cyrillic-latin' ); ?></option>
								<option value="right" <?php selected( $s['floating'], 'right' ); ?>><?php esc_html_e( 'Bottom right', 'nikolic-serbian-cyrillic-latin' ); ?></option>
								<option value="middle-left" <?php selected( $s['floating'], 'middle-left' ); ?>><?php esc_html_e( 'Middle of the left edge', 'nikolic-serbian-cyrillic-latin' ); ?></option>
								<option value="middle-right" <?php selected( $s['floating'], 'middle-right' ); ?>><?php esc_html_e( 'Middle of the right edge', 'nikolic-serbian-cyrillic-latin' ); ?></option>
							</select>
							<p class="description"><?php esc_html_e( 'Other ways to show the switcher: Appearance → Menus, a block, a widget or a shortcode.', 'nikolic-serbian-cyrillic-latin' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="nwp-pismo-floating-style"><?php esc_html_e( 'Look', 'nikolic-serbian-cyrillic-latin' ); ?></label></th>
						<td>
							<select id="nwp-pismo-floating-style" name="<?php echo esc_attr( $o ); ?>[floating_style]">
										<option value="links" <?php selected( $s['floating_style'], 'links' ); ?>><?php esc_html_e( 'Both scripts', 'nikolic-serbian-cyrillic-latin' ); ?></option>
										<option value="pill" <?php selected( $s['floating_style'], 'pill' ); ?>><?php esc_html_e( 'Pill buttons', 'nikolic-serbian-cyrillic-latin' ); ?></option>
										<option value="toggle" <?php selected( $s['floating_style'], 'toggle' ); ?>><?php esc_html_e( 'Only the other script', 'nikolic-serbian-cyrillic-latin' ); ?></option>
							</select>
							<p class="description"><?php esc_html_e( 'The switcher takes its colors from the theme\'s palette and follows the theme\'s dark mode; its text has the size of the theme\'s.', 'nikolic-serbian-cyrillic-latin' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Distance in pixels', 'nikolic-serbian-cyrillic-latin' ); ?></th>
						<td>
							<fieldset><legend class="screen-reader-text"><span><?php esc_html_e( 'Distance in pixels', 'nikolic-serbian-cyrillic-latin' ); ?></span></legend>
								<p><label for="nwp-pismo-floating-offset"><?php esc_html_e( 'From the side', 'nikolic-serbian-cyrillic-latin' ); ?></label> <input id="nwp-pismo-floating-offset" type="number" min="0" max="200" class="small-text" name="<?php echo esc_attr( $o ); ?>[floating_offset]" value="<?php echo esc_attr( $s['floating_offset'] ); ?>"></p>
								<p><label for="nwp-pismo-floating-bottom"><?php esc_html_e( 'From the bottom (computer)', 'nikolic-serbian-cyrillic-latin' ); ?></label> <input id="nwp-pismo-floating-bottom" type="number" min="0" max="400" class="small-text" name="<?php echo esc_attr( $o ); ?>[floating_bottom]" value="<?php echo esc_attr( $s['floating_bottom'] ); ?>" placeholder="<?php echo esc_attr( $s['floating_offset'] ); ?>"></p>
								<p><label for="nwp-pismo-floating-bottom-mobile"><?php esc_html_e( 'From the bottom (phone)', 'nikolic-serbian-cyrillic-latin' ); ?></label> <input id="nwp-pismo-floating-bottom-mobile" type="number" min="0" max="400" class="small-text" name="<?php echo esc_attr( $o ); ?>[floating_bottom_mobile]" value="<?php echo esc_attr( $s['floating_bottom_mobile'] ); ?>" placeholder="<?php echo esc_attr( '' !== (string) $s['floating_bottom'] ? $s['floating_bottom'] : $s['floating_offset'] ); ?>"></p>
							</fieldset>
							<p class="description"><?php esc_html_e( 'Empty distance fields: the bottom distance is the same as from the side, and on phones the same as on computers.', 'nikolic-serbian-cyrillic-latin' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="nwp-pismo-floating-hide"><?php esc_html_e( 'Hide on', 'nikolic-serbian-cyrillic-latin' ); ?></label></th>
						<td>
							<select id="nwp-pismo-floating-hide" name="<?php echo esc_attr( $o ); ?>[floating_hide]">
										<option value="none" <?php selected( $s['floating_hide'], 'none' ); ?>><?php esc_html_e( 'Never', 'nikolic-serbian-cyrillic-latin' ); ?></option>
										<option value="mobile" <?php selected( $s['floating_hide'], 'mobile' ); ?>><?php esc_html_e( 'Phones', 'nikolic-serbian-cyrillic-latin' ); ?></option>
										<option value="desktop" <?php selected( $s['floating_hide'], 'desktop' ); ?>><?php esc_html_e( 'Computers', 'nikolic-serbian-cyrillic-latin' ); ?></option>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Place on the page', 'nikolic-serbian-cyrillic-latin' ); ?></th>
						<td>
							<fieldset><legend class="screen-reader-text"><span><?php esc_html_e( 'Place on the page', 'nikolic-serbian-cyrillic-latin' ); ?></span></legend>
								<?php
								$this->checkbox( 'floating_checkout', __( 'Also on the cart and checkout pages (raised, so it never covers the "Place order" button)', 'nikolic-serbian-cyrillic-latin' ) );
								$this->checkbox( 'floating_avoid', __( 'Move above bars and windows at the bottom of the screen (recommended)', 'nikolic-serbian-cyrillic-latin' ) );
								?>
							</fieldset>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="nwp-pismo-avoid-sel"><?php esc_html_e( 'Also stay above these elements (CSS class or id, one per line)', 'nikolic-serbian-cyrillic-latin' ); ?></label></th>
						<td>
							<textarea id="nwp-pismo-avoid-sel" rows="2" class="large-text code" name="<?php echo esc_attr( $o ); ?>[floating_avoid_sel]" placeholder=".moj-baner&#10;#chat-dugme"><?php echo esc_textarea( $s['floating_avoid_sel'] ); ?></textarea>
							<p class="description"><?php esc_html_e( 'Only needed in rare cases, e.g. an element that lets clicks pass through it.', 'nikolic-serbian-cyrillic-latin' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Switcher labels', 'nikolic-serbian-cyrillic-latin' ); ?></th>
						<td>
							<fieldset><legend class="screen-reader-text"><span><?php esc_html_e( 'Switcher labels', 'nikolic-serbian-cyrillic-latin' ); ?></span></legend>
								<p><label for="nwp-pismo-label-cir"><?php esc_html_e( 'Cyrillic', 'nikolic-serbian-cyrillic-latin' ); ?></label> <input id="nwp-pismo-label-cir" type="text" class="regular-text" name="<?php echo esc_attr( $o ); ?>[label_cir]" value="<?php echo esc_attr( $s['label_cir'] ); ?>"></p>
								<p><label for="nwp-pismo-label-lat"><?php esc_html_e( 'Latin', 'nikolic-serbian-cyrillic-latin' ); ?></label> <input id="nwp-pismo-label-lat" type="text" class="regular-text" name="<?php echo esc_attr( $o ); ?>[label_lat]" value="<?php echo esc_attr( $s['label_lat'] ); ?>"></p>
							</fieldset>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Visitors', 'nikolic-serbian-cyrillic-latin' ); ?></th>
						<td>
							<fieldset><legend class="screen-reader-text"><span><?php esc_html_e( 'Visitors', 'nikolic-serbian-cyrillic-latin' ); ?></span></legend>
								<?php
								$this->checkbox( 'remember', __( 'Remember each visitor\'s choice', 'nikolic-serbian-cyrillic-latin' ), __( 'A visitor who chose Latin and later comes from Google or a link is taken to the Latin version automatically. Search engines are not affected.', 'nikolic-serbian-cyrillic-latin' ) );
								$this->checkbox( 'auto_script', __( 'First visit: choose the script from the browser language', 'nikolic-serbian-cyrillic-latin' ), __( 'Only on the first visit, never over the visitor\'s own choice; search engines always get the default script.', 'nikolic-serbian-cyrillic-latin' ) );
								$this->checkbox( 'admin_bar', __( 'Show a "switch script" link in the admin bar on the site', 'nikolic-serbian-cyrillic-latin' ) );
								$this->checkbox( 'login_switcher', __( 'Show the script switcher on the login page', 'nikolic-serbian-cyrillic-latin' ) );
								?>
							</fieldset>
						</td>
					</tr>
				</table>

			<?php /* ---------------- Addresses and SEO ---------------- */ ?>
			<h2 class="title" id="nwp-pismo-seo"><?php esc_html_e( 'Page addresses and SEO', 'nikolic-serbian-cyrillic-latin' ); ?></h2>
				<?php if ( NWP_Pismo_Settings::single_script() ) : ?>
					<div class="notice notice-info inline"><p><?php esc_html_e( 'The whole site is in one script: the second version of the addresses (/lat/), hreflang, the extra sitemap and the second feed are not made. Latin page addresses and the shop bases below still apply.', 'nikolic-serbian-cyrillic-latin' ); ?> <a href="<?php echo esc_url( self::screen_url( 'settings' ) . '#nwp-pismo-script' ); ?>"><?php esc_html_e( 'Change', 'nikolic-serbian-cyrillic-latin' ); ?></a></p></div>
				<?php endif; ?>
				<p><?php esc_html_e( '"Addresses" here always means web addresses of pages (URL). Email addresses, links in texts, phone numbers and codes are never changed.', 'nikolic-serbian-cyrillic-latin' ); ?></p>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php echo 'lat' === $s['default_script'] ? esc_html__( 'Address of the Cyrillic version', 'nikolic-serbian-cyrillic-latin' ) : esc_html__( 'Address of the Latin version', 'nikolic-serbian-cyrillic-latin' ); ?></th>
						<td>
							<fieldset><legend class="screen-reader-text"><span><?php echo 'lat' === $s['default_script'] ? esc_html__( 'Address of the Cyrillic version', 'nikolic-serbian-cyrillic-latin' ) : esc_html__( 'Address of the Latin version', 'nikolic-serbian-cyrillic-latin' ); ?></span></legend>
								<label><input type="radio" name="<?php echo esc_attr( $o ); ?>[mode]" value="prefix" <?php checked( $s['mode'], 'prefix' ); ?>> <strong><?php esc_html_e( 'Separate URLs (recommended)', 'nikolic-serbian-cyrillic-latin' ); ?></strong></label>
								<p class="description">
									<?php
									/* translators: %s: example URL */
									echo wp_kses( sprintf( esc_html__( 'The other script lives under its own address, e.g. %s. Best for SEO (Google indexes both versions) and works with every cache plugin.', 'nikolic-serbian-cyrillic-latin' ), '<code>' . esc_html( $demo ) . '</code>' ), array( 'code' => array() ) );
									?>
								</p>
								<label><input type="radio" name="<?php echo esc_attr( $o ); ?>[mode]" value="cookie" <?php checked( $s['mode'], 'cookie' ); ?>> <?php esc_html_e( 'Same URL, remembered in a cookie', 'nikolic-serbian-cyrillic-latin' ); ?></label>
								<p class="description"><?php esc_html_e( 'Simpler URLs, but search engines only see the default script and page caching must support cookie variations.', 'nikolic-serbian-cyrillic-latin' ); ?></p>
							</fieldset>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'URL prefixes', 'nikolic-serbian-cyrillic-latin' ); ?></th>
						<td>
							<fieldset><legend class="screen-reader-text"><span><?php esc_html_e( 'URL prefixes', 'nikolic-serbian-cyrillic-latin' ); ?></span></legend>
								<p><label for="nwp-pismo-slug-lat"><?php esc_html_e( 'Latin', 'nikolic-serbian-cyrillic-latin' ); ?></label> <code>/</code><input id="nwp-pismo-slug-lat" type="text" class="small-text" name="<?php echo esc_attr( $o ); ?>[slug_lat]" value="<?php echo esc_attr( $s['slug_lat'] ); ?>"><code>/</code></p>
								<p><label for="nwp-pismo-slug-cir"><?php esc_html_e( 'Cyrillic', 'nikolic-serbian-cyrillic-latin' ); ?></label> <code>/</code><input id="nwp-pismo-slug-cir" type="text" class="small-text" name="<?php echo esc_attr( $o ); ?>[slug_cir]" value="<?php echo esc_attr( $s['slug_cir'] ); ?>"><code>/</code></p>
							</fieldset>
							<p class="description"><?php esc_html_e( 'Only the non-default script uses its prefix.', 'nikolic-serbian-cyrillic-latin' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Page addresses (URL)', 'nikolic-serbian-cyrillic-latin' ); ?></th>
						<td>
							<fieldset><legend class="screen-reader-text"><span><?php esc_html_e( 'Page addresses (URL)', 'nikolic-serbian-cyrillic-latin' ); ?></span></legend>
								<?php $this->checkbox( 'slugs', __( 'New pages, posts, products and categories get Latin addresses (Услуге → /usluge/)', 'nikolic-serbian-cyrillic-latin' ) ); ?>
								<?php $this->checkbox( 'latin_bases', __( 'Address bases are always Latin: WooCommerce /proizvod/, /kategorija-proizvoda/, /oznaka-proizvoda/, the category and tag base (производ → proizvod)', 'nikolic-serbian-cyrillic-latin' ) ); ?>
								<?php self::address_status(); ?>
								<p class="description"><?php esc_html_e( 'Existing Cyrillic addresses are never changed automatically. Change them (with 301 redirects, and undo if needed) in Tools → Page addresses (URL).', 'nikolic-serbian-cyrillic-latin' ); ?></p>
								<p><a class="button" href="<?php echo esc_url( self::screen_url( 'tools' ) . '#nwp-pismo-addresses' ); ?>"><?php esc_html_e( 'Open Page addresses (URL)', 'nikolic-serbian-cyrillic-latin' ); ?></a></p>
							</fieldset>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'File names', 'nikolic-serbian-cyrillic-latin' ); ?></th>
						<td>
							<fieldset><legend class="screen-reader-text"><span><?php esc_html_e( 'File names', 'nikolic-serbian-cyrillic-latin' ); ?></span></legend>
								<?php $this->checkbox( 'filenames', __( 'Newly uploaded files get Latin names (слика.jpg → slika.jpg)', 'nikolic-serbian-cyrillic-latin' ) ); ?>
								<p class="description"><?php esc_html_e( 'Files that are already uploaded are never renamed, so no image or link breaks.', 'nikolic-serbian-cyrillic-latin' ); ?></p>
							</fieldset>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Search engines', 'nikolic-serbian-cyrillic-latin' ); ?></th>
						<td>
							<fieldset><legend class="screen-reader-text"><span><?php esc_html_e( 'Search engines', 'nikolic-serbian-cyrillic-latin' ); ?></span></legend>
								<?php
								$this->checkbox( 'hreflang', __( 'Add hreflang tags (sr-Cyrl / sr-Latn) so Google knows both versions', 'nikolic-serbian-cyrillic-latin' ) );
								$this->checkbox( 'html_lang', __( 'Set <html lang> to sr-Cyrl or sr-Latn', 'nikolic-serbian-cyrillic-latin' ) );
								$this->checkbox( 'sitemap', __( 'Sitemap of the second script with hreflang (added to robots.txt and Yoast SEO)', 'nikolic-serbian-cyrillic-latin' ) );
								if ( NWP_Pismo_Settings::get( 'sitemap' ) && 'prefix' === NWP_Pismo_Settings::get( 'mode' ) ) {
									echo '<p class="description"><a href="' . esc_url( NWP_Pismo_SEO::url() ) . '" target="_blank" rel="noopener">' . esc_html( NWP_Pismo_SEO::url() ) . '</a>: ' . esc_html__( 'submit it in Google Search Console as well.', 'nikolic-serbian-cyrillic-latin' ) . '</p>';
								}
								$this->checkbox( 'feeds', __( 'RSS feed in both scripts (/lat/feed/)', 'nikolic-serbian-cyrillic-latin' ) );
								$this->checkbox( 'schema', __( 'Structured data (Yoast SEO, Rank Math, WooCommerce …) and sharing previews (Facebook, Viber, X) in the script of the page', 'nikolic-serbian-cyrillic-latin' ) );
								?>
							</fieldset>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="nwp-pismo-exclude"><?php esc_html_e( 'Paths without prefix', 'nikolic-serbian-cyrillic-latin' ); ?></label></th>
						<td>
							<textarea id="nwp-pismo-exclude" class="large-text code" rows="3" name="<?php echo esc_attr( $o ); ?>[exclude_paths]" placeholder="/moj-nalog/&#10;/kasa/"><?php echo esc_textarea( $s['exclude_paths'] ); ?></textarea>
							<p class="description"><?php esc_html_e( 'Links starting with these paths keep their original URL. Admin, login, files, feeds and the REST API are always excluded.', 'nikolic-serbian-cyrillic-latin' ); ?></p>
						</td>
					</tr>
				</table>

			<?php /* ---------------- Content, store and e-mails ---------------- */ ?>
			<h2 class="title" id="nwp-pismo-content"><?php echo esc_html( $secs['content'] ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'What is transliterated', 'nikolic-serbian-cyrillic-latin' ); ?></th>
						<td>
							<fieldset><legend class="screen-reader-text"><span><?php esc_html_e( 'What is transliterated', 'nikolic-serbian-cyrillic-latin' ); ?></span></legend>
								<?php
								$this->checkbox( 'attrs', __( 'Also transliterate image alt text, titles, placeholders and meta description', 'nikolic-serbian-cyrillic-latin' ) );
								$this->checkbox( 'media_versions', __( 'Image and file versions per script in the Media Library', 'nikolic-serbian-cyrillic-latin' ) );
								$this->checkbox( 'ajax', __( 'Transliterate AJAX responses (WooCommerce cart, "load more" buttons, filters)', 'nikolic-serbian-cyrillic-latin' ) );
								$this->checkbox( 'dynamic', __( 'Also transliterate text that scripts add later (pop-ups, filters, "load more", chats)', 'nikolic-serbian-cyrillic-latin' ) );
								$this->checkbox( 'search', __( 'Search finds content written in either script ("trening" also finds "тренинг")', 'nikolic-serbian-cyrillic-latin' ) );
								?>
							</fieldset>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Comments and reviews', 'nikolic-serbian-cyrillic-latin' ); ?></th>
						<td>
							<fieldset><legend class="screen-reader-text"><span><?php esc_html_e( 'Comments and reviews', 'nikolic-serbian-cyrillic-latin' ); ?></span></legend>
								<?php
								$choices = array(
									'safe' => __( 'Only Cyrillic → Latin (recommended for visitors\' texts)', 'nikolic-serbian-cyrillic-latin' ),
									'all'  => __( 'Transliterate like the rest of the page', 'nikolic-serbian-cyrillic-latin' ),
									'off'  => __( 'Do not transliterate: show them exactly as written', 'nikolic-serbian-cyrillic-latin' ),
								);
								foreach ( $choices as $val => $label ) {
									printf(
										'<label><input type="radio" name="%1$s[comments]" value="%2$s" %3$s> %4$s</label><br>',
										esc_attr( $o ),
										esc_attr( $val ),
										checked( $s['comments'], $val, false ),
										esc_html( $label )
									);
								}
								?>
								<p class="description"><?php esc_html_e( 'Visitors write with slang, typos and without diacritics, so Latin → Cyrillic can make mistakes. Cyrillic → Latin is always correct. Applies to comments, WooCommerce reviews and the names of their authors.', 'nikolic-serbian-cyrillic-latin' ); ?></p>
							</fieldset>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Emails to visitors', 'nikolic-serbian-cyrillic-latin' ); ?></th>
						<td>
							<fieldset><legend class="screen-reader-text"><span><?php esc_html_e( 'Emails to visitors', 'nikolic-serbian-cyrillic-latin' ); ?></span></legend>
								<?php $this->checkbox( 'form_emails', __( 'Send emails to visitors in the script they used on the site', 'nikolic-serbian-cyrillic-latin' ) ); ?>
							</fieldset>
						</td>
					</tr>
					<tr<?php echo class_exists( 'WooCommerce' ) ? '' : ' hidden'; ?>>
						<th scope="row">WooCommerce</th>
						<td>
							<fieldset><legend class="screen-reader-text"><span>WooCommerce</span></legend>
								<?php $this->checkbox( 'wc_emails', __( 'Send order emails in the script the customer used on the site', 'nikolic-serbian-cyrillic-latin' ) ); ?>
							</fieldset>
						</td>
					</tr>
				</table>

			<?php /* ---------------- Advanced ---------------- */ ?>
			<h2 class="title" id="nwp-pismo-advanced"><?php esc_html_e( 'Advanced', 'nikolic-serbian-cyrillic-latin' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Fonts', 'nikolic-serbian-cyrillic-latin' ); ?></th>
						<td>
							<fieldset><legend class="screen-reader-text"><span><?php esc_html_e( 'Fonts', 'nikolic-serbian-cyrillic-latin' ); ?></span></legend>
								<?php $this->checkbox( 'font_subsets', __( 'Google Fonts: also load Cyrillic and č ć š ž đ', 'nikolic-serbian-cyrillic-latin' ) ); ?>
							</fieldset>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="nwp-pismo-skip"><?php esc_html_e( 'CSS classes to skip', 'nikolic-serbian-cyrillic-latin' ); ?></label></th>
						<td>
							<input id="nwp-pismo-skip" type="text" class="regular-text" name="<?php echo esc_attr( $o ); ?>[skip_classes]" value="<?php echo esc_attr( $s['skip_classes'] ); ?>" placeholder="brand-name, footer-credits">
							<p class="description"><?php esc_html_e( 'Elements with these classes are never transliterated. Always skipped: nwp-pismo-skip, notranslate, translate="no", lang="en", code, pre, scripts and styles.', 'nikolic-serbian-cyrillic-latin' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="nwp-pismo-foreign"><?php esc_html_e( 'Other languages', 'nikolic-serbian-cyrillic-latin' ); ?></label></th>
						<td>
							<input id="nwp-pismo-foreign" type="text" class="regular-text" name="<?php echo esc_attr( $o ); ?>[foreign_langs]" value="<?php echo esc_attr( $s['foreign_langs'] ); ?>" placeholder="en, de, ru">
							<p class="description"><?php esc_html_e( 'Language codes in addresses (/en/, /de/ …) where the plugin does nothing at all. Leave empty to ignore all common language codes automatically.', 'nikolic-serbian-cyrillic-latin' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="nwp-pismo-admin-script"><?php esc_html_e( 'Serbian dashboard', 'nikolic-serbian-cyrillic-latin' ); ?></label></th>
						<td>
							<select id="nwp-pismo-admin-script" name="<?php echo esc_attr( $o ); ?>[admin_script]">
								<option value="default" <?php selected( $s['admin_script'], 'default' ); ?>>Ћирилица (<?php esc_html_e( 'default translation', 'nikolic-serbian-cyrillic-latin' ); ?>)</option>
								<option value="lat" <?php selected( $s['admin_script'], 'lat' ); ?>>Latinica</option>
							</select>
							<p class="description"><?php esc_html_e( 'The official Serbian WordPress translation is in Cyrillic. Choose Latin to show the whole dashboard in Latin. Every user can override this in their profile.', 'nikolic-serbian-cyrillic-latin' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Deleting the plugin', 'nikolic-serbian-cyrillic-latin' ); ?></th>
						<td>
							<fieldset><legend class="screen-reader-text"><span><?php esc_html_e( 'Deleting the plugin', 'nikolic-serbian-cyrillic-latin' ); ?></span></legend>
								<?php
								$this->checkbox( 'delete_all', __( 'Delete all data when the plugin is deleted', 'nikolic-serbian-cyrillic-latin' ), __( 'Off (recommended): deleting the plugin keeps the settings, your dictionary, image pairs, post backups and the records that redirect old addresses, so a reinstalled plugin works as before. On: all of it is deleted together with the plugin. Your posts and pages are never changed.', 'nikolic-serbian-cyrillic-latin' ) );
								?>
							</fieldset>
						</td>
					</tr>
				</table>

			<?php submit_button(); ?>
		</form>
		<?php
	}
}
