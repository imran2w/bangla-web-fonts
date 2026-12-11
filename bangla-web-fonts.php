<?php
/*
Plugin Name: Bangla Web Fonts
Plugin URI: https://imran.link
Description: Use 22 beautiful Bangla web fonts (SolaimanLipi, Kalpurush, Siyam Rupali, Hind Siliguri and more) on your site, with a live preview. All fonts are bundled: no requests to external servers.
Author: ALI IMRAN
Version: 2.0.0
Requires at least: 5.8
Requires PHP: 7.4
Author URI: https://imran.link
License: GPLv2 or later
*/

/*
This program is free software; you can redistribute it and/or modify it under the terms of the GNU General Public License as published by the Free Software Foundation; either version 2 of the License, or ( at your option) any later version. This program is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the GNU General Public License for more details. You should have received a copy of the GNU General Public License along with this program; if not, write to the Free Software Foundation, Inc., 51 Franklin St, Fifth Floor, Boston, MA 02110-1301 USA. Online: http://www.gnu.org/licenses/gpl.txt;
*/

// Bismillah...

defined( 'ABSPATH' ) || exit;

define( 'BWF_VERSION', '2.0.0' );
define( 'BWF_FILE', __FILE__ );

final class Bangla_Web_Fonts {

	const OPTION = 'bwf_options';

	/** Elements that get the body font. Icon elements (i, span) are left alone so icon fonts keep working. */
	const BODY_SELECTORS = array( 'body', 'p', 'li', 'dt', 'dd', 'blockquote', 'figcaption', 'label', 'td', 'th', 'input', 'textarea', 'select', 'button' );

	/** Elements that get the heading font (links inside headings included, so post titles match). */
	const HEADING_SELECTORS = array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'h1 a', 'h2 a', 'h3 a', 'h4 a', 'h5 a', 'h6 a', '.site-title', '.site-title a' );

	/** Bangla text size (percent of the font's natural size). */
	const SIZE_MIN = 80;
	const SIZE_MAX = 150;

	/** Characters scaled by the Bangla text size: Bengali block plus the marks needed to shape it. */
	const BENGALI_RANGE = 'U+0951-0952, U+0964-0965, U+0980-09FE, U+200C-200D, U+25CC';

	/** Everything else (left at natural size). */
	const NON_BENGALI_RANGE = 'U+0000-0950, U+0953-0963, U+0966-097F, U+09FF-200B, U+200E-25CB, U+25CD-10FFFF';

	private static ?self $instance = null;

	/** @var array<string, array> */
	private array $fonts;

	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		$this->fonts = require __DIR__ . '/includes/fonts.php';

		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend' ) );
		add_action( 'wp_head', array( $this, 'print_preload_links' ), 1 );
		add_action( 'enqueue_block_assets', array( $this, 'enqueue_editor' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_area' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( BWF_FILE ), array( $this, 'action_links' ) );
	}

	/** Defaults match version 1.x: SolaimanLipi everywhere, overriding the theme. */
	public static function defaults(): array {
		return array(
			'body_font'       => 'solaiman-lipi',
			'heading_font'    => '',     // '' = same as body font.
			'override'        => '1',    // add !important so the theme's fonts are replaced.
			'editor'          => '1',    // use the fonts in the block editor.
			'admin'           => '0',    // use the body font in wp-admin.
			'preload'         => '1',    // preload the Bangla font file(s).
			'extra_selectors' => '',     // more CSS selectors that should get the body font.
			'bangla_size'     => '100',  // Bangla text size in percent (SIZE_MIN..SIZE_MAX).
		);
	}

	public function get_options(): array {
		$saved = get_option( self::OPTION, array() );
		return array_merge( self::defaults(), is_array( $saved ) ? $saved : array() );
	}

	/** @return array<string, array> */
	public function get_fonts(): array {
		return $this->fonts;
	}

	public function font_url( string $slug, string $file = 'font.css' ): string {
		return plugins_url( 'fonts/' . $slug . '/' . $file, BWF_FILE );
	}

	/** CSS font-family value for a bundled font, e.g. "'Hind Siliguri', sans-serif". */
	public function font_stack( string $slug ): string {
		$font = $this->fonts[ $slug ];
		return "'" . $font['family'] . "', " . $font['fallback'];
	}

	public function bangla_size(): int {
		$size = (int) $this->get_options()['bangla_size'];
		return max( self::SIZE_MIN, min( self::SIZE_MAX, $size ?: 100 ) );
	}

	/**
	 * The @font-face rules of a bundled font, read from its font.css, ready for size adjustment.
	 *
	 * Fonts split by Google into subsets keep their unicode ranges; only the Bengali subset is scaled.
	 * Single-file fonts are split into a Bangla face (scaled) and a face for everything else.
	 *
	 * @return array<int, array{family: string, weight: string, src: array, unicode_range: string, adjust: bool}>
	 */
	public function font_faces( string $slug ): array {
		static $cache = array();
		if ( isset( $cache[ $slug ] ) ) {
			return $cache[ $slug ];
		}
		$faces = array();
		$path  = __DIR__ . '/fonts/' . $slug . '/font.css';
		$css   = isset( $this->fonts[ $slug ] ) && is_readable( $path ) ? (string) file_get_contents( $path ) : '';

		preg_match_all( '#(?:/\*\s*([a-z-]+)\s*\*/\s*)?@font-face\s*\{(.*?)\}#s', $css, $blocks, PREG_SET_ORDER );
		foreach ( $blocks as $block ) {
			$subset = $block[1];
			$body   = $block[2];
			preg_match_all( "#url\('([^']+)'\)\s*format\('([^']+)'\)#", $body, $urls, PREG_SET_ORDER );
			$src = array();
			foreach ( $urls as $url ) {
				$src[] = array(
					'url'    => $this->font_url( $slug, $url[1] ),
					'format' => $url[2],
				);
			}
			$face = array(
				'family' => $this->fonts[ $slug ]['family'],
				'weight' => preg_match( '/font-weight:\s*([^;]+);/', $body, $m ) ? trim( $m[1] ) : '400',
				'src'    => $src,
			);
			if ( preg_match( '/unicode-range:\s*([^;]+);/', $body, $m ) ) {
				$faces[] = $face + array( 'unicode_range' => trim( $m[1] ), 'adjust' => 'bengali' === $subset );
			} else {
				$faces[] = $face + array( 'unicode_range' => self::BENGALI_RANGE, 'adjust' => true );
				$faces[] = $face + array( 'unicode_range' => self::NON_BENGALI_RANGE, 'adjust' => false );
			}
		}
		$cache[ $slug ] = $faces;
		return $faces;
	}

	/** @font-face CSS for a font with its Bangla glyphs scaled to $size percent. */
	public function font_face_css( string $slug, int $size ): string {
		$css = '';
		foreach ( $this->font_faces( $slug ) as $face ) {
			$src = array();
			foreach ( $face['src'] as $item ) {
				$src[] = "url('" . esc_url( $item['url'] ) . "') format('" . $item['format'] . "')";
			}
			$css .= "@font-face { font-family: '" . $face['family'] . "'; font-style: normal; font-weight: " . $face['weight'] . '; font-display: swap; src: ' . implode( ', ', $src ) . '; unicode-range: ' . $face['unicode_range'] . ';' . ( $face['adjust'] ? ' size-adjust: ' . $size . '%;' : '' ) . " }\n";
		}
		return $css;
	}

	/** Slugs of the selected body and heading fonts ('' when not used). */
	private function selected_fonts(): array {
		$options = $this->get_options();
		$body    = isset( $this->fonts[ $options['body_font'] ] ) ? $options['body_font'] : '';
		$heading = '' === $options['heading_font'] ? $body : $options['heading_font'];
		$heading = isset( $this->fonts[ $heading ] ) ? $heading : '';
		return array( $body, $heading );
	}

	/**
	 * Enqueue the font.css of the selected fonts and add the rules that apply them.
	 *
	 * @param string   $context frontend | editor | admin.
	 */
	private function enqueue_fonts( string $context ): void {
		list( $body, $heading ) = $this->selected_fonts();
		if ( '' === $body && '' === $heading ) {
			return;
		}

		$size    = $this->bangla_size();
		$handles = array();
		foreach ( array_unique( array_filter( array( $body, $heading ) ) ) as $slug ) {
			$handle = 'bwf-font-' . $slug;
			if ( 100 === $size ) {
				wp_enqueue_style( $handle, $this->font_url( $slug ), array(), BWF_VERSION );
			} else {
				// Resized: inline @font-face rules with size-adjust on the Bangla glyphs.
				wp_register_style( $handle, false, array(), BWF_VERSION );
				wp_enqueue_style( $handle );
				wp_add_inline_style( $handle, $this->font_face_css( $slug, $size ) );
			}
			$handles[] = $handle;
		}

		$css = $this->build_css( $context, $body, $heading );
		if ( '' !== $css ) {
			wp_register_style( 'bwf-rules', false, $handles, BWF_VERSION );
			wp_enqueue_style( 'bwf-rules' );
			wp_add_inline_style( 'bwf-rules', $css );
		}
	}

	public function build_css( string $context, string $body, string $heading ): string {
		$options   = $this->get_options();
		$important = '1' === $options['override'] ? ' !important' : '';

		if ( 'editor' === $context ) {
			$prefix        = '.editor-styles-wrapper';
			$body_sel      = array( $prefix );
			foreach ( self::BODY_SELECTORS as $sel ) {
				if ( 'body' !== $sel ) {
					$body_sel[] = $prefix . ' ' . $sel;
				}
			}
			$heading_sel = array_map(
				static function ( $sel ) use ( $prefix ) {
					return $prefix . ' ' . $sel;
				},
				self::HEADING_SELECTORS
			);
			$heading_sel[] = $prefix . ' .wp-block-post-title';
			$heading_sel[] = '.editor-post-title__input';
		} elseif ( 'admin' === $context ) {
			// Body font only: wp-admin headings stay consistent with the rest of the admin.
			$body_sel    = array( 'body.wp-admin', '.wp-admin p', '.wp-admin li', '.wp-admin td', '.wp-admin th', '.wp-admin label', '.wp-admin input', '.wp-admin textarea', '.wp-admin select', '.wp-admin button', '.wp-admin h1', '.wp-admin h2', '.wp-admin h3' );
			$heading_sel = array();
			$heading     = '';
		} else {
			$body_sel    = self::BODY_SELECTORS;
			$heading_sel = self::HEADING_SELECTORS;
		}

		$css = '';
		if ( '' !== $body ) {
			$css .= implode( ', ', $body_sel ) . ' { font-family: ' . $this->font_stack( $body ) . $important . "; }\n";
		}
		if ( '' !== $heading && $heading_sel ) {
			$css .= implode( ', ', $heading_sel ) . ' { font-family: ' . $this->font_stack( $heading ) . $important . "; }\n";
		}
		// User selectors get their own rule: one invalid selector would otherwise disable the whole body rule.
		if ( 'frontend' === $context && '' !== $body ) {
			$extra = self::parse_selectors( $options['extra_selectors'] );
			if ( $extra ) {
				$css .= implode( ', ', $extra ) . ' { font-family: ' . $this->font_stack( $body ) . $important . "; }\n";
			}
		}
		return $css;
	}

	/** Split a comma/newline separated selector list, dropping anything that could break out of a CSS rule. */
	public static function parse_selectors( string $raw ): array {
		$raw   = str_replace( array( '{', '}', '<', '>', ';', '\\', '@', '/*', '*/' ), ' ', $raw );
		$parts = preg_split( '/[,\n\r]+/', $raw );
		$out   = array();
		foreach ( $parts as $part ) {
			$part = trim( preg_replace( '/\s+/', ' ', $part ) );
			if ( '' !== $part && strlen( $part ) <= 200 ) {
				$out[] = $part;
			}
		}
		return array_values( array_unique( $out ) );
	}

	public function enqueue_frontend(): void {
		$this->enqueue_fonts( 'frontend' );
	}

	/** Block editor canvas (enqueue_block_assets also loads inside the iframed editor). */
	public function enqueue_editor(): void {
		if ( ! is_admin() ) {
			return;
		}
		$options = $this->get_options();
		if ( '1' === $options['editor'] ) {
			$this->enqueue_fonts( 'editor' );
		}
	}

	public function enqueue_admin_area(): void {
		$options = $this->get_options();
		if ( '1' === $options['admin'] ) {
			$this->enqueue_fonts( 'admin' );
		}
	}

	/** Preload the Bangla font file(s) so text renders in the right font sooner. */
	public function print_preload_links(): void {
		$options = $this->get_options();
		if ( '1' !== $options['preload'] ) {
			return;
		}
		list( $body, $heading ) = $this->selected_fonts();
		foreach ( array_unique( array_filter( array( $body, $heading ) ) ) as $slug ) {
			printf(
				'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
				esc_url( $this->font_url( $slug, $this->fonts[ $slug ]['preload'] ) )
			);
		}
	}

	public function action_links( array $links ): array {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=bangla-web-fonts' ) ) . '">Settings</a>' );
		return $links;
	}
}

Bangla_Web_Fonts::instance();

if ( is_admin() ) {
	require __DIR__ . '/includes/admin.php';
}
