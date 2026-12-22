# Nikolic Serbian Cyrillic and Latin

A WordPress plugin that shows the whole site in both Serbian scripts, Cyrillic (ћирилица) and Latin (latinica), without duplicating content. You write once, in the script you prefer, and the other version is created automatically at its own address.

Plugin page on WordPress.org: https://wordpress.org/plugins/nikolic-serbian-cyrillic-latin/

## Features

- Accurate transliteration with a Serbian dictionary, in both directions (nadživeti → надживети, džep → џеп).
- A separate address for the second script (`/lat/` or `/cir/`), with hreflang and its own sitemap.
- Script switcher: floating, menu item, block, widget, shortcode, Elementor and Bricks.
- WooCommerce: shop, cart, checkout, My account and customer emails in the visitor's script.
- The whole site in one script only, without a switcher, if you prefer.
- Latin page addresses (slugs) and file names for new content.

## Installation

The recommended way is from WordPress itself, so that updates arrive automatically:

1. In WordPress go to Plugins → Add New Plugin.
2. Search for `nikolicwp`.
3. Install and activate **Nikolic Serbian Cyrillic and Latin**.
4. Open Cyrillic and Latin → Settings, choose the basics and save. Until the first save nothing on the site changes.

To install from this repository, download it as a zip, rename the folder inside to `nikolic-serbian-cyrillic-latin` and upload it in Plugins → Add New Plugin → Upload Plugin.

## Translation

The Serbian (Cyrillic) translation is published on translate.wordpress.org and installed by WordPress automatically:
https://translate.wordpress.org/projects/wp-plugins/nikolic-serbian-cyrillic-latin/

The source files of that translation are in [`translations/sr_RS`](translations/sr_RS). Corrections are welcome on translate.wordpress.org.

## Requirements

- WordPress 6.9 or newer
- PHP 7.4 or newer

## Support

Questions and bug reports: https://wordpress.org/support/plugin/nikolic-serbian-cyrillic-latin/

## License

GPL-3.0-or-later. See [LICENSE](LICENSE).

The Serbian dictionary is based on hunspell-sr (Goran Rakić and contributors, GPL-2.0-or-later, also LGPL-2.1, MPL-1.1 and CC BY-SA 3.0), see `data/sr/LICENSE-dictionary.txt`. Word frequencies come from FrequencyWords by Hermit Dave (CC BY-SA 4.0), see `includes/LICENSE-wordlists.txt`. The extended dictionary in `data/sr-ext` is based on the LibreOffice Serbian spelling dictionary by Milutin Smiljanić (GPL-3.0-or-later, also LGPL-3.0 and MPL-2.0), see `data/sr-ext/LICENSE-dictionary.txt`.

Author: [NikolicWP](https://profiles.wordpress.org/nikolicwp/)
