=== Nikolic Serbian Cyrillic and Latin ===
Contributors: nikolicwp
Tags: cyrillic, latin, transliteration, serbian, cirilica
Requires at least: 6.9
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 2.0.5
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Serbian Cyrillic and Latin on the whole site: accurate transliteration with a Serbian dictionary, SEO URLs, switcher and WooCommerce support.

== Description ==

**Nikolic Serbian Cyrillic and Latin** shows your whole site in both Serbian scripts (Cyrillic, ћирилица, and Latin, latinica) without duplicating content. Write once, in the script you prefer; the other version is created automatically, at its own address, and is indexed by search engines as a separate language version.

= Accurate transliteration, not letter-by-letter replacement =

* **Cyrillic → Latin** is lossless: Љубав → Ljubav, ЉУБАВ → LJUBAV, џеп → džep.
* **Latin → Cyrillic** knows where "dž", "lj" and "nj" are not one letter: nadživeti → надживети, podžupan → поджупан, injekcija → инјекција, konjunkcija → конјункција, while džep → џеп and odžak → оџак.
* **Built-in Serbian dictionary** with more than 3,200,000 word forms (including ijekavian forms and modern loanwords) and an **English word list** with more than 75,000 words decide for every word. Serbian words are always converted; English and foreign words (Hello, shipping, Out of stock, WordPress, iPhone) stay in Latin, also inside mixed sentences such as "Novi iPhone je stigao".
* **Multi-word brands and English compounds** stay in Latin as a whole: Red Bull, Burger King, Optimum Nutrition Gold Standard, McDonald's, pre-workout, hip thrust, biceps curl; a Serbian case ending after a hyphen follows the script of the text, as the Serbian orthography asks (iPhone-а, SMS-ом on the Cyrillic version).
* **Fitness, sport, nutrition and IT vocabulary**: exercises with and without weights, equipment, muscles, supplements and sports with all their forms (čučnjevi, nathvat, dedlift, superserija, kreatin, triceps, influenser, podkast …), English exercise names and training acronyms that stay in Latin (deadlift, hip thrust, AMRAP, HIIT, BCAA).
* **Text without diacritics** mode (optional) restores č, ć, š, ž and đ: zivot → живот, sta je to → шта је то, medju → међу, Djordje → Ђорђе.
* **Brands and foreign names** (Nike, Samsung, Xiaomi, John Smith …) stay in Latin, while Serbian names spelled the same (Marko, Ana, Martin) are converted.
* **Your own exceptions** (Nikolic = Николић) and a list of words that always stay in Latin.
* URLs, email addresses, domains, shortcodes, HTML entities, placeholders, Roman numerals (XIV) and currency codes (RSD, EUR, USD) are never touched; units and Serbian abbreviations are converted (kg → кг, PDV → ПДВ, din. → дин.).
* HTML-aware: code, scripts, styles and elements marked with the class `nwp-pismo-skip`, `notranslate`, `translate="no"` or `lang="en"` are skipped; image alt texts, titles, placeholders and meta descriptions are converted.

= Check words on your site =

One click scans your posts, pages, products, menus, categories and the rendered home page (theme texts) and lists only the questionable words: unknown words that are transliterated (names, typos) and words that stay in Latin. Decide once per word ("save as exception" or "keep in Latin") and the site is updated immediately.

Or check while you write: the **"Check words" panel in the block editor** lists the questionable words of the post you are editing, with the sentence they appear in, and also reminds you before publishing.

= SEO, speed and cache =

* The second script lives under its own prefix (`/lat/` or `/cir/`), with `hreflang` (sr-Cyrl, sr-Latn, x-default), a self-referencing canonical URL and `<html lang>`.
* Works with every page-cache plugin because each script has its own URL. Saving the settings clears the cache of WP-Optimize, WP Rocket, LiteSpeed Cache, W3 Total Cache, WP Super Cache and SiteGround Optimizer.
* Fast: the dictionary is split into small parts and only the parts needed for a page are loaded. A typical page is converted in a few milliseconds; cached pages cost nothing.
* Search finds content written in either script ("trening" also finds "тренинг").
* Sitemap of the second script with hreflang alternates (nwp-pismo-sitemap.xml, added to robots.txt and the Yoast SEO index) and RSS feeds in both scripts (/lat/feed/).
* Structured data (JSON-LD of Yoast SEO, Rank Math, SEOPress, All in One SEO, WooCommerce: titles, descriptions, breadcrumbs, products) and sharing previews (Open Graph, X cards) in the script of the page, with links to the same script.
* Text added after the page loads (pop-ups, filters, "load more", chats, WooCommerce notices) is transliterated too.
* Returning visitors see the script they chose last time (search engines are not affected).
* Optional cookie mode (same URL for both scripts) with Vary headers.
* Optional: on the first visit, the script is chosen from the browser language (Croatian, Bosnian, sr-Latn … → Latin).
* Page builders (Elementor, Divi, Beaver Builder, Bricks, Oxygen, Breakdance, WPBakery) and the Customizer are recognized: their editors are never transliterated, so edited text is always saved as written.
* Custom post types and custom fields (Meta Box Custom Post Type, Advanced Custom Fields): custom post types, taxonomies and field values follow the visitor's script on the site and in the REST API, a Cyrillic post type slug gets a Latin address with a 301 redirect, the content tools convert and check ACF text fields too, and field groups and post type settings are never touched.
* Site Health checks and a warning when another transliteration plugin is active.

= Comments and reviews =

Visitors write with slang, typos and without diacritics. Choose how their comments and WooCommerce reviews are shown: transliterated like the rest of the page, only Cyrillic → Latin (always correct), or exactly as written.

= Serbian translation of WordPress in Latin =

The official Serbian translation (sr_RS) is written in Cyrillic. The plugin shows the texts of WordPress, WooCommerce, the theme and all plugins in Latin whenever the visitor sees Latin, and in the original Cyrillic otherwise. The dashboard can be shown in Latin for the whole site or per user. The separate "Srpski prevod na latinici" plugin is no longer needed, and there is nothing to update by hand: WordPress updates the translations and the plugin converts them.

= WooCommerce =

* Shop, cart, checkout (classic and blocks), cart fragments and other AJAX updates follow the visitor's script.
* The script is saved with each order, so customer emails (also those sent later from the dashboard) are in the customer's script.
* Compatible with High-Performance Order Storage (HPOS) and the Cart & Checkout blocks.
* Cart and Checkout blocks and the mini cart receive product names and messages in the visitor's script directly from the server (Store API).
* PDF invoices and packing slips (PDF Invoices & Packing Slips for WooCommerce) in the customer's script.
* After paying on the bank's page (NestPay / Banca Intesa, PayPal …) the customer returns in their own script; redirects keep the script on the server, so messages such as "payment declined" are never lost.
* Card payments with NestPay (Banca Intesa): tested with "Intesa Nestpay WooCommerce Plugin" by HOLEST: payment form and its security hash, return from the bank (approved and declined), transaction details on the thank-you page and in emails, in both scripts and with /lat/ addresses or cookie. Order keys and transaction codes are never transliterated, and fiscal receipts are shown exactly as issued.
* Payment plugin callbacks (wc-api) get their answer unchanged.

= Multilingual sites: WPML, Polylang, TranslatePress, Weglot, GTranslate, Loco Translate =

* Detected automatically. The plugin works only on pages in Serbian: English and other languages are never transliterated and get no switcher and no /lat/ addresses (/lat/en/… redirects to /en/…).
* Addresses combine (/lat/ + the Serbian page, also when Serbian lives under /sr/), links to other languages keep their own addresses, and hreflang tags of both plugins work together.
* Pages whose address starts with another language code (/en/, /de/ …) are ignored completely (no switcher, no transliteration, no /lat/ or /cir/ addresses), even when the multilingual plugin is not recognized. /cir/en/… redirects to /en/….
* TranslatePress and Weglot: when Serbian is a translated language, the translated page is transliterated too; visual translation editors are never touched.
* An English site with Serbian as a second language (TranslatePress): the Serbian pages are at /sr/ and /sr/lat/, with the switcher, hreflang and the sitemap. English pages carry nothing of the plugin except the hreflang links to both Serbian addresses. "Check words" reads the saved translations; the tools that change saved content are not shown.
* WPML and Polylang: content tools process only Serbian posts.
* Loco Translate: edit the Serbian (Cyrillic) translation as usual, the Latin version follows automatically.
* The switcher is marked "notranslate", so Google-based translators (GTranslate) do not translate it.

= Emails to visitors =

* Confirmations of contact forms (Contact Form 7, WPForms, Fluent Forms, Gravity Forms, Ninja Forms, Elementor forms and any plugin that uses wp_mail), registration and password reset emails are sent in the script the visitor used on the site.
* Emails to the site's administrators, editors and shop managers are never changed.

= Switcher =

Floating button (on from the start at the bottom left; position, look, hide on phones or computers, or off; colors and text size from the theme), a "Script switcher" block, a widget, a menu item with the URL `#pismo`, the shortcode `[nwp_pismo_prekidac]` (styles: links, buttons, single link, dropdown), a link in the admin bar and `?nwp_pismo=lat` links.

= Content tools =

* Latin permalinks for Cyrillic titles (новости → novosti) and Latin file names for uploads.
* Images and files per script: a banner with text, a product image with a label or a PDF price list can have a Cyrillic and a Latin version in the Media Library, and each version of the site shows its own (on from the start; nothing changes until you pair two items).
* Convert existing Cyrillic slugs to Latin; old addresses redirect (301) automatically.
* Permanently convert stored titles, content and excerpts (bulk tool, row actions, bulk actions), with a backup and one-click restore.
* Block editor: convert the selected blocks or the whole post (with Undo).
* Transliteration tester, font check (does your theme font contain Cyrillic and č ć š ž đ?), settings export/import.
* WP-CLI: `wp nwp-pismo convert|posts|restore|slugs`.

= Converter for visitors =

Add the "Cyrillic ↔ Latin converter" block or the `[nwp_pismo_konvertor]` shortcode to any page. Visitors type or paste text and get it in the other script, with the same dictionary as the site (nadživeti → надживети, English words stay in Latin), an option for text without diacritics, copy, swap and download as .txt. Cyrillic → Latin runs in the browser; Latin → Cyrillic uses a rate-limited endpoint of your own site, so no text is sent to other services. It takes the look of your theme: its buttons, fields, colors and text size. The block also has its own colors, font size, spacing and border, and the shortcode accepts `boja="#hex"` and `primer="0"`. "Try an example" fills in sample texts that show what the dictionary does, and under the result the visitor sees which words stayed in Latin and why (brand or app, English word, name or English phrase, link or email), handy for a page where visitors try the dictionary.

= Shortcodes =

* `[nwp_pismo_prekidac stil="linkovi|dugme|prekidac|padajuci"]`: switcher.
* `[nwp_pismo_konvertor smer="auto|cir|lat" boja="#hex" primer="1|0"]`: converter for visitors, in the look of the theme.
* `[nwp_pismo_bez]Nike Air[/nwp_pismo_bez]`: never transliterated.
* `[nwp_pismo_tekst cir="Ђорђе" lat="Djordje"]`: different text per script.
* `[nwp_pismo_samo pismo="lat"]…[/nwp_pismo_samo]`: content visible only in one script.

= For developers =

Functions: `nwp_pismo_current_script()`, `nwp_pismo_is_latin()`, `nwp_pismo_transliterate( $text, 'lat'|'cir', $is_html )`, `nwp_pismo_url( 'lat' )`, `nwp_pismo_switcher( $style )`.

The address parameter `?nwp_pismo=` and the cookie `nwp_pismo` share one name on purpose; the plugin reads each from its own place.

Scripts, styles, `<code>`, `<pre>`, text typed into fields, `<template>` and text inside SVG are never transliterated.

REST API in either script: add `?nwp_pismo=lat` or `?nwp_pismo=cir` to any public GET request, e.g. `/wp-json/wp/v2/posts?nwp_pismo=lat`: titles, content, names and links come in that script (headless sites, mobile apps).

Filters: `nwp_pismo_in_editor`, `nwp_pismo_rest_script`, `nwp_pismo_convert_mail`, `nwp_pismo_admin_recipients`, `nwp_pismo_sitemap_post_types`, `nwp_pismo_is_serbian_language`, `nwp_pismo_foreign_prefixes`, `nwp_pismo_should_convert`, `nwp_pismo_exceptions`, `nwp_pismo_ignore_words`, `nwp_pismo_break_patterns`, `nwp_pismo_use_dictionary`, `nwp_pismo_exclude_path`, `nwp_pismo_convert_ajax`, `nwp_pismo_page_html`, `nwp_pismo_post_types`. Action: `nwp_pismo_purge_cache`.

= Privacy =

Text typed into the converter, and text that scripts add to a page after it loads, is sent only to your own site to be converted and is not stored. The plugin stores the chosen script in the cookie `nwp_pismo` ("lat" or "cir", one year), only once a visitor switches the script or opens a page in the other script; a visitor who stays in the default script gets no cookie. It contains no personal data. A suggested text is added to Settings → Privacy. No data is sent to external services; the "Check words" and "Check fonts" tools only load the site's own home page.

== Installation ==

1. Plugins → Add New Plugin, search for "Nikolic Serbian Cyrillic and Latin" → Install Now → Activate (or upload the ZIP file under Upload Plugin).
2. Cyrillic and Latin → Settings: choose the basics and click "Save Changes". Nothing on the site changes until the first save. From then on the floating switcher is at the bottom left; move it or turn it off in Settings → Switcher and visitors.
3. Other places for a switcher: menu item `#pismo`, block, widget or shortcode.
4. Content written in Latin: Cyrillic and Latin → Dictionary → Check words on your site.
5. Clear the page cache if your cache plugin is not cleared automatically.

The complete user guide is in Cyrillic and Latin → User guide.

== Frequently Asked Questions ==

= In which script should I write my content? =

Cyrillic gives a 100% correct Latin version. Latin content is also converted very accurately thanks to the dictionary, and the "Check words" tool shows every word the plugin is not sure about.

= Does it slow down the site? =

No noticeable impact: a few milliseconds per page, and nothing for pages served from the cache.

= Will my existing URLs change? =

No. Only the second script gets a prefix (for example /lat/). Converting old Cyrillic slugs to Latin is optional and adds 301 redirects.

= Does it work with my theme and page builder? =

Yes. The plugin changes only letters in the final page, not HTML, CSS, fonts or colors, so it works with any theme. Tested with the block editor, the classic editor, Elementor, GreenShift and Stackable; Divi, Bricks, Beaver Builder, Oxygen, Breakdance and WPBakery are recognised (their editors are never touched) but not yet tested page by page. Tested on WordPress 7.1.5 with WooCommerce 11.3.1. Fully tested on both scripts with the most used themes: Blocksy 2.1.61, Astra 4.14.2, Hello Elementor 3.5.2 (with Elementor) and Twenty Twenty-Five 1.5 (block theme, switcher block in the Navigation block): header, menus, mobile menu, footer, blog, archives, search, 404, WooCommerce shop, product, cart, checkout and My account (login, add to cart and comments keep the visitor's script), the Customizer and the Site Editor. Use "Check fonts" to make sure the theme font contains Cyrillic letters and č, ć, š, ž, đ.

= Is it compatible with WPML, Polylang, TranslatePress, Weglot and Loco Translate? =

Yes. The plugin detects them and works only on pages in Serbian, so other languages are never touched. Loco Translate needs nothing special: edit the Serbian translation and the Latin version follows. Do not create separate "Serbian Latin" languages or translations: the plugin replaces that setup.

= My WordPress is in English, but my content is in Serbian. Does the plugin work? =

Yes. Without a multilingual plugin, the plugin works when WordPress is in Serbian. If WordPress is in another language, open Cyrillic and Latin → Settings and choose "Serbian" under Site language.

= Do I still need "Srpski prevod na latinici" (srlatin)? =

No. Deactivate it: the plugin shows the Serbian translation in Latin on the Latin version and keeps it Cyrillic on the Cyrillic version.

= How do I keep a word or block unchanged? =

Wrap it in `[nwp_pismo_bez]…[/nwp_pismo_bez]`, add the CSS class `nwp-pismo-skip`, or add the word to "Words that stay in Latin".

= What happens when I delete the plugin? =

Your content is never changed by deleting the plugin. Settings, your dictionary, image pairs, post backups and the redirects of old addresses stay, so a reinstalled plugin works as before; to delete them too, turn on Settings → Advanced → "Delete all data when the plugin is deleted" first. If search engines indexed the /lat/ addresses, redirect them to the normal addresses (Cyrillic and Latin → User guide → Deactivating and deleting).

= Is the dashboard of the plugin in Serbian? =

The plugin is written in English. The Serbian translation comes through translate.wordpress.org and is installed by WordPress like the translations of other plugins.

= Where do I get help? =

On the support forum of the plugin on WordPress.org. The complete user guide is in the plugin (Cyrillic and Latin → User guide).

== Screenshots ==

1. Settings: one WordPress page in five parts, with the button for the site in the other script next to the title.
2. Settings → Switcher and visitors: the floating switcher and where it stands.
3. Settings → Page addresses and SEO: a second address for the other script, hreflang, sitemap and structured data.
4. Dictionary → Check words on your site: decide with one click which words stay in Latin and how unknown words are written in Cyrillic.
5. Tools → Page addresses: Latin addresses for existing Cyrillic ones, with 301 redirects.
6. Dictionary → My dictionary: "Add a word" beside the list of your words, as in Posts → Categories.
7. The site in Latin with the floating switcher.
8. The converter for visitors, in the look of the theme.

== Changelog ==

= 2.0.5 =
* First release on WordPress.org.

== Credits ==

* Serbian dictionary: hunspell-sr by Goran Rakić and contributors, used under GPL-2.0-or-later (also available under LGPL-2.1, MPL-1.1 and CC BY-SA 3.0). See data/sr/LICENSE-dictionary.txt.
* Word frequencies for text without diacritics: FrequencyWords by Hermit Dave (OpenSubtitles 2018), CC BY-SA 4.0; see includes/LICENSE-wordlists.txt.
* Extended Serbian dictionary (data/sr-ext): LibreOffice Serbian spelling dictionary by Milutin Smiljanić, used under GPL-3.0-or-later (also available under LGPL-3.0 and MPL-2.0). See data/sr-ext/LICENSE-dictionary.txt.
* English words and words written the same in English and Serbian: wordfreq by Robyn Speer and contributors, CC BY-SA 4.0; see includes/LICENSE-wordlists.txt.
* English word list: SCOWL by Kevin Atkinson (permissive license, see data/en/LICENSE-scowl.txt) and most-common-words-by-language by oprogramador (MIT, see includes/LICENSE-wordlists.txt).
