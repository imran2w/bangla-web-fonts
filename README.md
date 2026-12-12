![Bangla Web Fonts](.wordpress-org/banner-772x250.png)

# Bangla Web Fonts

[![WordPress Plugin Version](https://img.shields.io/wordpress/plugin/v/bangla-web-fonts)](https://wordpress.org/plugins/bangla-web-fonts/)
[![WordPress Tested](https://img.shields.io/wordpress/plugin/tested/bangla-web-fonts)](https://wordpress.org/plugins/bangla-web-fonts/)
[![Active Installs](https://img.shields.io/wordpress/plugin/installs/bangla-web-fonts)](https://wordpress.org/plugins/bangla-web-fonts/)
[![License: GPL v2+](https://img.shields.io/badge/license-GPLv2%2B-blue)](https://www.gnu.org/licenses/gpl-2.0.html)

A WordPress plugin that adds **22 Bangla/Bengali web fonts** to your site, including SolaimanLipi, Kalpurush, Siyam Rupali and Hind Siliguri. You can preview each font live before you save it. All fonts are bundled with the plugin, so your site makes no requests to Google or any other external server.

## Features

- **22 bundled Bangla fonts** in four styles: Sans Serif, Serif, Display and Handwriting.
- **Live preview** with your own text and an adjustable size, plus filters by style.
- **Separate fonts for body text and headings**, or keep your theme's body font and use a Bangla font only for headings.
- **Bangla text size** scales Bangla letters (80–150%) without changing English text or your theme's layout.
- **Block editor support**, so posts look the same while you write them (optional).
- **Admin dashboard font** (optional).
- **Privacy and GDPR friendly**: no external font requests.
- **Fast**: WOFF2 files, `font-display: swap` and optional preloading.
- **Custom CSS selectors** for theme areas that still show another font.

## Requirements

| | |
|---|---|
| WordPress | 5.8 or newer (tested up to 7.0) |
| PHP | 7.4 or newer |

## Installation

**From WordPress.org**

1. Go to **Plugins → Add New** and search for "Bangla Web Fonts".
2. Install and activate the plugin.
3. Go to **Settings → Bangla Web Fonts** to choose a font.

**From this repository**

1. Download or clone this repository into `wp-content/plugins/bangla-web-fonts`.
2. Activate **Bangla Web Fonts** under **Plugins**.
3. Go to **Settings → Bangla Web Fonts** to choose a font.

SolaimanLipi is the default font, as in earlier versions, so existing sites look the same after an upgrade.

## Included fonts

| Font | Style | Source | License |
|---|---|---|---|
| SolaimanLipi | Sans Serif | Ekushey | OFL |
| Kalpurush | Serif | Avro Font Project | OFL |
| Siyam Rupali | Sans Serif | Avro Font Project | GPL |
| Hind Siliguri | Sans Serif | Google Fonts | OFL |
| Noto Sans Bengali | Sans Serif | Google Fonts | OFL |
| Noto Serif Bengali | Serif | Google Fonts | OFL |
| AdorshoLipi | Sans Serif | Partha Sarathi Pal | GPL |
| Anek Bangla | Sans Serif | Google Fonts | OFL |
| Baloo Da 2 | Display | Google Fonts | OFL |
| Tiro Bangla | Serif | Google Fonts | OFL |
| Mina | Sans Serif | Google Fonts | OFL |
| Ekushey Lohit | Sans Serif | Ekushey | OFL |
| Mukti | Sans Serif | Mukta Bangla Font Project | GPL |
| Mukti Narrow | Sans Serif | Mukta Bangla Font Project | GPL |
| BenSen | Sans Serif | Subrata Sen | GPL |
| Akaash | Serif | Free Bangla Font Project | GPL |
| Sagar | Sans Serif | Free Bangla Font Project | GPL |
| Bangla | Serif | PfEd | GPL |
| Galada | Display | Google Fonts | OFL |
| Alkatra | Display | Google Fonts | OFL |
| Atma | Display | Google Fonts | OFL |
| BenSen Handwriting | Handwriting | Subrata Sen | GPL |

OFL = SIL Open Font License 1.1, GPL = GNU GPL v2 or later. Each font's license file is in its folder under [`fonts/`](fonts/).

## Project structure

```
bangla-web-fonts.php   Main plugin file: loads fonts and outputs the CSS rules
includes/fonts.php     Registry of bundled fonts (family, style, license, preload file)
includes/admin.php     Settings page (Settings → Bangla Web Fonts)
assets/                Settings page CSS and JS (live preview, filters)
fonts/<slug>/          One folder per font: WOFF2 files, font.css and license
uninstall.php          Removes the plugin's options on uninstall
```

## FAQ

**The font doesn't show in some parts of my theme.**
Open **Settings → Bangla Web Fonts → Advanced** and add the CSS selectors of those parts (for example `.main-menu a, .site-footer`) to "Also apply the body font to".

**Does this plugin load fonts from Google?**
No. All fonts, including the ones from Google Fonts, are bundled inside the plugin and served from your own site.

**Why isn't Nikosh included?**
Nikosh is licensed for non-commercial use only and doesn't allow modifications, so it can't be bundled in a GPL plugin.

## Changelog

### 2.0.0
- New settings page with a live font preview and style filters.
- Added 21 more Bangla fonts.
- Choose a separate font for headings.
- Bangla text size setting.
- Fonts can now apply in the block editor and the admin dashboard (both optional).
- Faster loading: WOFF2 files, `font-display: swap` and preloading.
- Removed old IE-only font formats (EOT, SVG).
- Requires PHP 7.4 or newer.

### 1.4
- Ongoing improvements.

### 1.0 – 1.3
- Initial release.

See [readme.txt](readme.txt) for the WordPress.org version of this information.

## Author

**ALI IMRAN**
- Website: [imran.link](https://imran.link)
- Email: imran4dev@gmail.com
- WordPress.org: [bangla-web-fonts](https://wordpress.org/plugins/bangla-web-fonts/)

## License

Licensed under the [GNU General Public License v2.0 or later](https://www.gnu.org/licenses/gpl-2.0.html). Bundled fonts keep their own licenses, listed above.
