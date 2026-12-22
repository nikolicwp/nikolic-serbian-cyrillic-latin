<?php
/**
 * Dashboard of the plugin: the "User guide" screen.
 *
 * @package NWP_Pismo
 */

defined( 'ABSPATH' ) || exit;

/**
 * The "User guide" screen. Read only while it is open.
 */
class NWP_Pismo_Admin_Help extends NWP_Pismo_Admin {

	/**
	 * Only the screen: the hooks of the dashboard belong to NWP_Pismo_Admin.
	 *
	 * @param NWP_Pismo $plugin Plugin.
	 */
	public function __construct( NWP_Pismo $plugin ) {
		$this->p = $plugin;
	}

	/**
	 * The tab: the chapters one under another, with their list at the top.
	 */
	public function render() {
		ob_start();
		$this->tab_help();
		echo self::chapters( (string) ob_get_clean() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in tab_help() and chapters().
	}

	/**
	 * Help tab: complete user guide.
	 */
	protected function tab_help() {
		$other  = NWP_Pismo::other( NWP_Pismo_Settings::get( 'default_script' ) );
		$prefix = '/' . NWP_Pismo_Settings::get( 'slug_' . $other ) . '/';
		?>
			<h3><?php esc_html_e( '1. Quick start', 'nikolic-serbian-cyrillic-latin' ); ?></h3>
			<ol>
				<li><?php esc_html_e( 'Cyrillic and Latin → Settings: choose the basics and click "Save Changes". Until the first save nothing on the site changes.', 'nikolic-serbian-cyrillic-latin' ); ?></li>
				<li><?php esc_html_e( 'The floating switcher is on from the start, at the bottom left: move it or turn it off in Settings. Other ways to show a switcher: Appearance → Menus (the "Script switcher" box, also in the Customizer), the "Script switcher" block or the widget.', 'nikolic-serbian-cyrillic-latin' ); ?></li>
				<li><?php esc_html_e( 'Cyrillic and Latin → Dictionary → Check words on your site: click "Scan the site" and decide about unknown words (only needed for content written in Latin).', 'nikolic-serbian-cyrillic-latin' ); ?></li>
				<li><?php esc_html_e( 'Cyrillic and Latin → Tools: click "Check fonts" to make sure your theme fonts support both scripts.', 'nikolic-serbian-cyrillic-latin' ); ?></li>
			</ol>
			<p>
			<?php
			esc_html_e( 'Works with any theme.', 'nikolic-serbian-cyrillic-latin' );
			echo ' ';
			esc_html_e( 'Fully tested on both scripts with Blocksy, Astra, Hello Elementor (with Elementor) and Twenty Twenty-Five (block theme: add the "Script switcher" block to the Navigation block): menus, footer, blog, search, WooCommerce shop, cart, checkout and My account, Customizer and Site Editor.', 'nikolic-serbian-cyrillic-latin' );
			?>
			</p>
			<p>
			<?php
			esc_html_e( 'Custom post types and fields (Meta Box Custom Post Type, Advanced Custom Fields): everything follows the visitor\'s script on the site and in the REST API. A Cyrillic post type or taxonomy slug gets a Latin address (the old one redirects, see Tools → Page addresses → Address bases).', 'nikolic-serbian-cyrillic-latin' );
			echo ' ';
			esc_html_e( '"Transliterate stored content" can convert ACF text fields too, and "Check words" reads them. Field groups and post type settings are never changed.', 'nikolic-serbian-cyrillic-latin' );
			?>
			</p>

			<h3><?php esc_html_e( '2. How it works', 'nikolic-serbian-cyrillic-latin' ); ?></h3>
			<ul>
				<li>
					<?php
					/* translators: %s: URL prefix such as /lat/ */
					echo wp_kses( sprintf( esc_html__( 'Your content stays as you wrote it. The other script is created automatically when a page is shown, at its own address (%s…), which Google indexes as a separate language version (hreflang).', 'nikolic-serbian-cyrillic-latin' ), '<code>' . esc_html( $prefix ) . '</code>' ), array( 'code' => array() ) );
					?>
				</li>
				<li><?php esc_html_e( 'Cyrillic → Latin is always 100% correct. Latin → Cyrillic uses rules, the Serbian dictionary (3,200,000+ word forms) and your exceptions; English and foreign words stay in Latin.', 'nikolic-serbian-cyrillic-latin' ); ?></li>
				<li>
				<?php
				esc_html_e( 'Sport and fitness: the dictionary knows exercises with and without weights (čučanj, potisak, mrtvo dizanje, sklekovi, zgibovi, nathvat), equipment, muscles, supplements and sports, also the words trainers write as they sound (dedlift, benč, strečing, superserija).', 'nikolic-serbian-cyrillic-latin' );
				echo ' ';
				esc_html_e( 'English names of exercises stay in Latin as a whole (hip thrust, biceps curl, Romanian deadlift, farmer walk), and so do AMRAP, EMOM, WOD, HIIT and a personal record (novi PR na čučnju).', 'nikolic-serbian-cyrillic-latin' );
				?>
				</li>
				<li><?php esc_html_e( 'A Serbian case ending after a hyphen is written in the script of the text, as the Serbian orthography asks: iPhone-а, SMS-ом and hip thrust-у on the Cyrillic version, iPhone-a on the Latin one.', 'nikolic-serbian-cyrillic-latin' ); ?></li>
				<li><?php esc_html_e( 'Texts of WordPress, WooCommerce, the theme and plugins (Serbian translation) appear in Latin on the Latin version and in Cyrillic on the Cyrillic version. The "Srpski prevod na latinici" plugin is not needed.', 'nikolic-serbian-cyrillic-latin' ); ?></li>
				<li><?php esc_html_e( 'Search finds content in both scripts, and a returning visitor sees the script they chose last time.', 'nikolic-serbian-cyrillic-latin' ); ?></li>
				<li><?php esc_html_e( 'Page builders (Elementor, Divi, Beaver Builder, Bricks, Oxygen, Breakdance, WPBakery, Flatsome …) and the Customizer: their editors are never transliterated, so the text you edit is saved exactly as you wrote it.', 'nikolic-serbian-cyrillic-latin' ); ?></li>
				<li><?php esc_html_e( 'Tools → Site Health shows whether the plugin has everything it needs and warns if another transliteration plugin is active.', 'nikolic-serbian-cyrillic-latin' ); ?></li>
			</ul>

			<h3><?php esc_html_e( 'Page addresses (URL) and email addresses', 'nikolic-serbian-cyrillic-latin' ); ?></h3>
			<p><?php esc_html_e( 'In this plugin "addresses" always means web addresses of pages (URL): the part after the domain, e.g. sajt.rs/usluge/.', 'nikolic-serbian-cyrillic-latin' ); ?></p>
			<?php self::address_rules(); ?>
			<p><?php esc_html_e( 'Where to change them: Tools → Page addresses (URL). There you also see how many addresses are still in Cyrillic and how many old addresses redirect, and you can restore the previous addresses.', 'nikolic-serbian-cyrillic-latin' ); ?></p>
			<h3><?php esc_html_e( '3. Switcher', 'nikolic-serbian-cyrillic-latin' ); ?></h3>
			<ul>
				<li><strong><?php esc_html_e( 'Floating button:', 'nikolic-serbian-cyrillic-latin' ); ?></strong> <?php esc_html_e( 'Settings → Floating switcher (position, look, hide on phones or computers; "Off" removes it). On from the start, at the bottom left. Its colors come from the theme.', 'nikolic-serbian-cyrillic-latin' ); ?></li>
				<li><strong><?php esc_html_e( 'Floating button and bars at the bottom:', 'nikolic-serbian-cyrillic-latin' ); ?></strong> 
				<?php
				esc_html_e( 'a cookie notice or a shortcuts bar (e.g. in Blocksy) no longer covers the switcher, nor the switcher them: with "Move above bars and windows at the bottom of the screen" it stands just above them and goes back down when they close.', 'nikolic-serbian-cyrillic-latin' );
				echo ' ';
				esc_html_e( 'At the end of the page it also moves clear of the texts and links of the footer.', 'nikolic-serbian-cyrillic-latin' );
				echo ' ';
				esc_html_e( 'The distance from the bottom can be set separately for computers and phones, and "Middle of the left / right edge" keeps it away from the bottom altogether.', 'nikolic-serbian-cyrillic-latin' );
				?>
				</li>
				<li><strong><?php esc_html_e( 'Menu:', 'nikolic-serbian-cyrillic-latin' ); ?></strong> <?php esc_html_e( 'Appearance → Menus → Custom link with URL #pismo (toggles), #pismo-lat or #pismo-cir.', 'nikolic-serbian-cyrillic-latin' ); ?></li>
				<li><strong><?php esc_html_e( 'Block:', 'nikolic-serbian-cyrillic-latin' ); ?></strong> <?php esc_html_e( 'add the "Script switcher" block anywhere (header, footer, sidebar).', 'nikolic-serbian-cyrillic-latin' ); ?></li>
				<li><strong><?php esc_html_e( 'Elementor and Bricks:', 'nikolic-serbian-cyrillic-latin' ); ?></strong> <?php esc_html_e( 'the "Script switcher (Cyrillic and Latin)" widget (Elementor, category NikolicWP) or element (Bricks), with style, separator and alignment; labels and colours come from Settings → Switcher.', 'nikolic-serbian-cyrillic-latin' ); ?></li>
				<li><strong><?php esc_html_e( 'Shortcode:', 'nikolic-serbian-cyrillic-latin' ); ?></strong> <code>[nwp_pismo_prekidac]</code>, <code>[nwp_pismo_prekidac stil="dugme"]</code>, <code>[nwp_pismo_prekidac stil="prekidac"]</code>, <code>[nwp_pismo_prekidac stil="padajuci"]</code></li>
				<li><strong><?php esc_html_e( 'Link:', 'nikolic-serbian-cyrillic-latin' ); ?></strong> <?php esc_html_e( 'add ?nwp_pismo=lat or ?nwp_pismo=cir to any address.', 'nikolic-serbian-cyrillic-latin' ); ?></li>
			</ul>

			<h3><?php esc_html_e( 'Converter for visitors', 'nikolic-serbian-cyrillic-latin' ); ?></h3>
			<p><?php esc_html_e( 'Add the block "Cyrillic ↔ Latin converter" or the shortcode [nwp_pismo_konvertor] to any page: visitors paste text and get it in the other script, with the same dictionary as the site. Optional: smer="cir" or smer="lat" for a fixed direction.', 'nikolic-serbian-cyrillic-latin' ); ?></p>
			<p>
			<?php
			esc_html_e( 'The converter takes the look of your theme: its buttons, fields and text size.', 'nikolic-serbian-cyrillic-latin' );
			echo ' ';
			esc_html_e( 'Shortcode options: boja="#c0392b" sets your own accent color, primer="0" hides "Try an example". The block has the same options, plus colors, font size, spacing and border in its Styles tab.', 'nikolic-serbian-cyrillic-latin' );
			?>
			</p>
			<p><?php esc_html_e( '"Try an example" fills in sample texts (brands and apps, a shop text, a text without diacritics) and under the result the visitor sees which words stayed in Latin and why. This makes a ready-made "try before you buy" page: put the shortcode on a public page of your site.', 'nikolic-serbian-cyrillic-latin' ); ?></p>
			<h3><?php esc_html_e( '4. Controlling transliteration', 'nikolic-serbian-cyrillic-latin' ); ?></h3>
			<ul>
				<li><?php esc_html_e( 'My dictionary: add a word and choose what to do with it, e.g. Nikolic → exception → Николић. The list shows how every word is written on the site now.', 'nikolic-serbian-cyrillic-latin' ); ?></li>
				<li><?php esc_html_e( 'Settings → Words that stay in Latin: brands and foreign words.', 'nikolic-serbian-cyrillic-latin' ); ?></li>
				<li>
				<?php
				esc_html_e( 'Foreign names are built in: about 500 brands, apps, companies and products stay in Latin with their case forms (or are written by pronunciation: Settings → Script → Foreign names).', 'nikolic-serbian-cyrillic-latin' );
				echo ' ';
				esc_html_e( 'About 460 names of people, cities, clubs, car models and dishes plus 480 multi-word names are written as Serbian texts write them (Barcelona → Барселона, Octavia → Октавија, Real Madrid → Реал Мадрид, Air Serbia stays).', 'nikolic-serbian-cyrillic-latin' );
				?>
				</li>
				<li><code>[nwp_pismo_bez]Nike Air[/nwp_pismo_bez]</code>: <?php esc_html_e( 'never transliterated.', 'nikolic-serbian-cyrillic-latin' ); ?></li>
				<li><code>[nwp_pismo_tekst cir="Ђорђе" lat="Djordje"]</code>: <?php esc_html_e( 'different text for each script.', 'nikolic-serbian-cyrillic-latin' ); ?></li>
				<li><code>[nwp_pismo_samo pismo="lat"]…[/nwp_pismo_samo]</code>: <?php esc_html_e( 'content shown only in one script.', 'nikolic-serbian-cyrillic-latin' ); ?></li>
				<li><?php esc_html_e( 'Scripts, styles, code examples, text typed into fields, templates of scripts (template) and text drawn inside SVG images are never transliterated. For a logo or drawing with text, upload a version for each script in the Media Library.', 'nikolic-serbian-cyrillic-latin' ); ?></li>
				<li><?php esc_html_e( 'Block editor: Advanced → Additional CSS class "nwp-pismo-skip" keeps a block unchanged.', 'nikolic-serbian-cyrillic-latin' ); ?></li>
				<li>
				<?php
				esc_html_e( 'The "Cyrillic and Latin" box on a post, page or product: "Do not transliterate this page" shows it as written on both versions.', 'nikolic-serbian-cyrillic-latin' );
				echo ' ';
				esc_html_e( 'Your own title, excerpt and meta description for the Cyrillic and the Latin version replace the automatic text on that page (page title, heading, Open Graph, Yoast SEO / Rank Math / SEOPress / AIOSEO description), for SEO-critical pages.', 'nikolic-serbian-cyrillic-latin' );
				?>
				</li>
				<li><?php esc_html_e( 'Settings → Comments and reviews: transliterate them, convert only Cyrillic → Latin, or show them exactly as the visitor wrote them.', 'nikolic-serbian-cyrillic-latin' ); ?></li>
				<li><?php esc_html_e( 'Block editor toolbar: the "Ћ/L" button converts the selected blocks; the ⋮ menu has "Transliterate whole post".', 'nikolic-serbian-cyrillic-latin' ); ?></li>
				<li><?php esc_html_e( 'While you write, the "Check words" panel in the block editor (icon ЋL in the top bar, also shown before publishing) lists the words of that post the plugin is not sure about, and you decide with one click.', 'nikolic-serbian-cyrillic-latin' ); ?></li>
				<li>
				<?php
				esc_html_e( 'Images with text (banners, product images with a label) and files (a price list or a catalogue in PDF) can have a version for each script: "Image and file versions per script in the Media Library" is on from the start (Settings → Content, store and emails).', 'nikolic-serbian-cyrillic-latin' );
				echo ' ';
				esc_html_e( 'Then open the item in the Media Library, choose its script ("Cyrillic version" or "Latin version") and pick the version for the other script. The pairing is saved on both, the partner gets the other script, and the right one is shown everywhere on each version of the site, links to files included.', 'nikolic-serbian-cyrillic-latin' );
				echo ' ';
				esc_html_e( 'A pair without a chosen script does nothing: the fields show it in red and the dashboard lists it. Items without a mark are shown as they are.', 'nikolic-serbian-cyrillic-latin' );
				?>
				</li>
			</ul>

			<h3><?php esc_html_e( '5. WooCommerce', 'nikolic-serbian-cyrillic-latin' ); ?></h3>
			<ul>
				<li><?php esc_html_e( 'Shop, cart, checkout (classic and block) and AJAX updates follow the visitor\'s script.', 'nikolic-serbian-cyrillic-latin' ); ?></li>
				<li><?php esc_html_e( 'The script is saved with each order, so customer emails (also those sent later from the dashboard) are in the customer\'s script.', 'nikolic-serbian-cyrillic-latin' ); ?></li>
				<li><?php esc_html_e( 'Product search finds products in both scripts.', 'nikolic-serbian-cyrillic-latin' ); ?></li>
				<li><?php esc_html_e( 'After paying on the bank\'s page (NestPay / Banca Intesa, PayPal …) the customer returns to the page in their own script, and messages such as "payment declined" are not lost.', 'nikolic-serbian-cyrillic-latin' ); ?></li>
				<li><?php esc_html_e( 'Cart and Checkout blocks and the mini cart get product names, variations and messages in the visitor\'s script directly from the server (Store API).', 'nikolic-serbian-cyrillic-latin' ); ?></li>
				<li><?php esc_html_e( 'PDF invoices and packing slips (PDF Invoices & Packing Slips for WooCommerce) are in the customer\'s script, like the emails.', 'nikolic-serbian-cyrillic-latin' ); ?></li>
			</ul>

			<h3><?php esc_html_e( 'Emails', 'nikolic-serbian-cyrillic-latin' ); ?></h3>
			<ul>
				<li><?php esc_html_e( 'Emails to visitors (contact form confirmations, registration, password reset) are sent in the script the visitor used on the site. It works with every form plugin that sends mail the standard WordPress way.', 'nikolic-serbian-cyrillic-latin' ); ?></li>
				<li><?php esc_html_e( 'Emails to you (administrators, editors, shop managers) are never changed.', 'nikolic-serbian-cyrillic-latin' ); ?></li>
			</ul>

			<h3><?php esc_html_e( '6. Cache and speed', 'nikolic-serbian-cyrillic-latin' ); ?></h3>
			<ul>
				<li><?php esc_html_e( 'Every script has its own URL, so every page-cache plugin stores both versions. Saving the settings clears the cache of known cache plugins; otherwise clear it yourself.', 'nikolic-serbian-cyrillic-latin' ); ?></li>
				<li><?php esc_html_e( 'Transliteration takes a few milliseconds per page and nothing when the page comes from the cache.', 'nikolic-serbian-cyrillic-latin' ); ?></li>
				<li><?php esc_html_e( 'The second script has its own sitemap (nwp-pismo-sitemap.xml, listed in robots.txt and in Yoast SEO) and its own RSS feed (/lat/feed/ or /cir/feed/).', 'nikolic-serbian-cyrillic-latin' ); ?></li>
				<li>
				<?php
				esc_html_e( 'Structured data for Google (JSON-LD of Yoast SEO, Rank Math, SEOPress, All in One SEO and WooCommerce: titles, descriptions, breadcrumbs, products) and sharing previews (Open Graph, X cards) follow the script of the page, and their links point to the same script.', 'nikolic-serbian-cyrillic-latin' );
				echo ' ';
				esc_html_e( 'Identifiers, prices, codes and image addresses are never changed.', 'nikolic-serbian-cyrillic-latin' );
				?>
				</li>
				<li><?php esc_html_e( 'Text that scripts add after the page loads (pop-ups, filters, "load more", chats) is transliterated in the visitor\'s browser.', 'nikolic-serbian-cyrillic-latin' ); ?></li>
			</ul>

			<h3><?php esc_html_e( 'Multilingual sites', 'nikolic-serbian-cyrillic-latin' ); ?></h3>
			<ul>
				<li><?php esc_html_e( 'WPML, Polylang, TranslatePress, Weglot, GTranslate and qTranslate-XT are detected automatically. The plugin works only on pages in Serbian: English and other languages are never transliterated, have no switcher and no /lat/ addresses.', 'nikolic-serbian-cyrillic-latin' ); ?></li>
				<li><?php esc_html_e( 'Addresses combine: /lat/ + the Serbian page. Links to other languages keep their own addresses, and hreflang tags of both plugins work together.', 'nikolic-serbian-cyrillic-latin' ); ?></li>
				<li><?php esc_html_e( 'Pages whose address starts with another language code (/en/, /de/, /ru/ …) are ignored completely: no switcher, no transliteration, no /lat/ or /cir/ addresses, even if the multilingual plugin is not recognized. An address like /cir/en/… redirects to /en/….', 'nikolic-serbian-cyrillic-latin' ); ?></li>
				<li><?php esc_html_e( 'TranslatePress and Weglot: when Serbian is a translated language, the translated page is transliterated too. Visual translation editors are never transliterated.', 'nikolic-serbian-cyrillic-latin' ); ?></li>
				<li><?php esc_html_e( 'An English site with Serbian as a translation (TranslatePress): the Serbian pages are at /sr/ and /sr/lat/, with the switcher, hreflang and the sitemap, and English pages stay as they are. "Check words" reads the saved translations; the tools that change saved content are not shown.', 'nikolic-serbian-cyrillic-latin' ); ?></li>
				<li><?php esc_html_e( 'Loco Translate: edit the Serbian (Cyrillic) translation as usual: the Latin version follows automatically. Do not create a separate Latin translation.', 'nikolic-serbian-cyrillic-latin' ); ?></li>
				<li><?php esc_html_e( 'Do not use two languages "Serbian Cyrillic" and "Serbian Latin" in a multilingual plugin together with this plugin. The plugin replaces that setup.', 'nikolic-serbian-cyrillic-latin' ); ?></li>
			</ul>

			<h3><?php esc_html_e( '7. Updating the plugin', 'nikolic-serbian-cyrillic-latin' ); ?></h3>
			<p><?php esc_html_e( 'Update like any other plugin (Dashboard → Updates). Settings, exceptions and backups are kept. Serbian translations of WordPress and other plugins are updated by WordPress itself; The plugin converts whatever is installed, so nothing has to be updated by hand.', 'nikolic-serbian-cyrillic-latin' ); ?></p>

			<h3><?php esc_html_e( '8. Deactivating and deleting', 'nikolic-serbian-cyrillic-latin' ); ?></h3>
			<ol>
				<li><?php esc_html_e( 'If you used "Transliterate stored content", decide whether to keep the converted text. To go back, use "Restore previous versions" (Tools) before deleting.', 'nikolic-serbian-cyrillic-latin' ); ?></li>
				<li>
					<?php
					/* translators: 1: URL prefix such as /lat/, 2: redirect pattern such as ^/lat/ */
					echo wp_kses( sprintf( esc_html__( 'After deactivation the addresses under %1$s no longer exist. If Google has already indexed them, add a 301 redirect from %2$s(.*) to /$1 (for example with the Redirection plugin), so visitors are not lost.', 'nikolic-serbian-cyrillic-latin' ), '<code>' . esc_html( $prefix ) . '</code>', '<code>^' . esc_html( $prefix ) . '</code>' ), array( 'code' => array() ) );
					?>
				</li>
				<li><?php esc_html_e( 'Remove the switcher menu item, block or widget; shortcodes of this plugin would otherwise show as plain text.', 'nikolic-serbian-cyrillic-latin' ); ?></li>
				<li><?php esc_html_e( 'Plugins → Nikolic Serbian Cyrillic and Latin → Deactivate → Delete. Your settings and dictionary stay, so a reinstalled plugin works as before. To delete everything, first turn on "Delete all data when the plugin is deleted" under Settings → Advanced.', 'nikolic-serbian-cyrillic-latin' ); ?></li>
				<li><?php esc_html_e( 'Clear the page cache.', 'nikolic-serbian-cyrillic-latin' ); ?></li>
			</ol>

			<h3><?php esc_html_e( '9. For developers', 'nikolic-serbian-cyrillic-latin' ); ?></h3>
			<ul>
				<li><code>nwp_pismo_current_script()</code>, <code>nwp_pismo_is_latin()</code>, <code>nwp_pismo_transliterate( $text, 'lat' )</code>, <code>nwp_pismo_url( 'lat' )</code>, <code>nwp_pismo_switcher( 'links' )</code></li>
				<li><?php esc_html_e( 'Filters:', 'nikolic-serbian-cyrillic-latin' ); ?> <code>nwp_pismo_should_convert</code>, <code>nwp_pismo_exceptions</code>, <code>nwp_pismo_ignore_words</code>, <code>nwp_pismo_break_patterns</code>, <code>nwp_pismo_use_dictionary</code>, <code>nwp_pismo_exclude_path</code>, <code>nwp_pismo_convert_ajax</code>, <code>nwp_pismo_page_html</code>, <code>nwp_pismo_post_types</code>, <code>nwp_pismo_in_editor</code>, <code>nwp_pismo_rest_script</code>. <?php esc_html_e( 'Action:', 'nikolic-serbian-cyrillic-latin' ); ?> <code>nwp_pismo_purge_cache</code></li>
				<li>WP-CLI: <code>wp nwp-pismo convert "tekst" --to=cir</code>, <code>wp nwp-pismo posts --to=lat --post_type=post,page</code>, <code>wp nwp-pismo slugs</code>, <code>wp nwp-pismo restore</code></li>
				<li><?php esc_html_e( 'REST routes of the plugin:', 'nikolic-serbian-cyrillic-latin' ); ?> <code>/wp-json/nwp-pismo/v1/</code></li>
				<li><?php esc_html_e( 'Body class: nwp-pismo-lat / nwp-pismo-cir. Cookie: nwp_pismo (the chosen script, no personal data).', 'nikolic-serbian-cyrillic-latin' ); ?></li>
				<li><?php esc_html_e( 'REST API: add ?nwp_pismo=lat or ?nwp_pismo=cir to any public GET request (e.g. /wp-json/wp/v2/posts?nwp_pismo=lat), or send the header "Accept-Language: sr-Latn" / "sr-Cyrl": titles, content, names and links come in that script. Useful for headless sites and mobile apps.', 'nikolic-serbian-cyrillic-latin' ); ?></li>
				<li><?php esc_html_e( 'WP-CLI check: wp nwp-pismo check --format=csv lists the questionable words of the whole site (the same as Dictionary → Check words on your site) for a spreadsheet or a CI step; --reason=unknown and --min-count=3 narrow it down.', 'nikolic-serbian-cyrillic-latin' ); ?></li>
			</ul>
		<?php
	}

	/**
	 * The guide as chapters: every h3 of the text starts a chapter.
	 *
	 * @param string $html Text of the guide (h3 + content).
	 * @return string
	 */
	protected static function chapters( $html ) {
		$slugs = self::help_slugs();
		preg_match_all( '~<h3>(.*?)</h3>(.*?)(?=<h3>|$)~s', $html, $m, PREG_SET_ORDER );
		$toc  = '';
		$body = '';
		foreach ( $m as $i => $c ) {
			$n     = $i + 1;
			$id    = 'help-' . ( isset( $slugs[ $n ] ) ? $slugs[ $n ] : 'chapter-' . $n );
			$title = trim( preg_replace( '~^\s*\d+\.\s*~u', '', $c[1] ) ); // The texts may carry old numbers ("3. Switcher").
			$toc  .= '<li><a href="#' . esc_attr( $id ) . '">' . esc_html( wp_strip_all_tags( $title ) ) . '</a></li>';
			$body .= '<h2 id="' . esc_attr( $id ) . '">' . $n . '. ' . $title . '</h2>' . $c[2];
		}
		$body = str_replace( '<ul>', '<ul class="ul-disc">', $body );
		return '<div class="nwp-pismo-guide"><h2>' . esc_html__( 'Chapters of the user guide', 'nikolic-serbian-cyrillic-latin' ) . '</h2><ol>' . $toc . '</ol>' . $body . '</div>';
	}

	/**
	 * Anchors of the guide sections (in their order): admin.php?page=nwp-pismo-help#help-cache.
	 *
	 * @return array section number => anchor
	 */
	protected static function help_slugs() {
		return array(
			1 => 'start',
			'how',
			'urls',
			'switcher',
			'converter',
			'control',
			'woocommerce',
			'emails',
			'cache',
			'multilingual',
			'update',
			'delete',
			'dev',
		);
	}
}
