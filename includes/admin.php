<?php
/**
 * Settings page: Settings → Bangla Web Fonts.
 */

defined( 'ABSPATH' ) || exit;

const BWF_SAMPLE_HEADING = 'আমার সোনার বাংলা';
const BWF_SAMPLE_TEXT    = 'আমার সোনার বাংলা, আমি তোমায় ভালোবাসি। চিরদিন তোমার আকাশ, তোমার বাতাস, আমার প্রাণে বাজায় বাঁশি। ০১২৩৪৫৬৭৮৯';

add_action( 'admin_menu', 'bwf_add_settings_page' );
function bwf_add_settings_page() {
	global $bwf_page_hook;
	$bwf_page_hook = add_options_page( 'Bangla Web Fonts', 'Bangla Web Fonts', 'manage_options', 'bangla-web-fonts', 'bwf_render_settings_page' );
}

add_action( 'admin_init', 'bwf_register_settings' );
function bwf_register_settings() {
	register_setting(
		'bwf-settings',
		Bangla_Web_Fonts::OPTION,
		array(
			'type'              => 'array',
			'sanitize_callback' => 'bwf_sanitize_options',
			'default'           => Bangla_Web_Fonts::defaults(),
		)
	);
}

function bwf_sanitize_options( $input ) {
	$input = is_array( $input ) ? $input : array();
	$fonts = Bangla_Web_Fonts::instance()->get_fonts();
	$out   = Bangla_Web_Fonts::defaults();

	$body             = isset( $input['body_font'] ) ? sanitize_key( $input['body_font'] ) : '';
	$out['body_font'] = ( 'none' === $body || isset( $fonts[ $body ] ) ) ? $body : 'solaiman-lipi';

	$heading             = isset( $input['heading_font'] ) ? sanitize_key( $input['heading_font'] ) : '';
	$out['heading_font'] = ( '' === $heading || 'none' === $heading || isset( $fonts[ $heading ] ) ) ? $heading : '';

	foreach ( array( 'override', 'editor', 'admin', 'preload' ) as $key ) {
		$out[ $key ] = empty( $input[ $key ] ) ? '0' : '1';
	}

	$size               = isset( $input['bangla_size'] ) ? (int) $input['bangla_size'] : 100;
	$out['bangla_size'] = (string) max( Bangla_Web_Fonts::SIZE_MIN, min( Bangla_Web_Fonts::SIZE_MAX, $size ) );

	$extra                  = isset( $input['extra_selectors'] ) ? (string) $input['extra_selectors'] : '';
	$out['extra_selectors'] = implode( ', ', Bangla_Web_Fonts::parse_selectors( substr( $extra, 0, 2000 ) ) );

	return $out;
}

add_action( 'admin_enqueue_scripts', 'bwf_admin_assets' );
function bwf_admin_assets( $hook ) {
	global $bwf_page_hook;
	if ( $hook !== $bwf_page_hook ) {
		return;
	}
	$plugin = Bangla_Web_Fonts::instance();

	// Every bundled font, so the picker can show each one. Browsers only download a font file when text uses it.
	foreach ( array_keys( $plugin->get_fonts() ) as $slug ) {
		wp_enqueue_style( 'bwf-font-' . $slug, $plugin->font_url( $slug ), array(), BWF_VERSION );
	}
	wp_enqueue_style( 'bwf-admin', plugins_url( 'assets/admin.css', BWF_FILE ), array(), BWF_VERSION );
	wp_enqueue_script( 'bwf-admin', plugins_url( 'assets/admin.js', BWF_FILE ), array(), BWF_VERSION, true );

	// Font face data for the preview, so it can apply the Bangla text size exactly like the front end.
	$faces = array();
	foreach ( $plugin->get_fonts() as $slug => $font ) {
		$faces[ $slug ] = array(
			'fallback' => $font['fallback'],
			'faces'    => $plugin->font_faces( $slug ),
		);
	}
	wp_add_inline_script( 'bwf-admin', 'var bwfFontFaces = ' . wp_json_encode( $faces ) . ';', 'before' );
}

function bwf_render_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$plugin  = Bangla_Web_Fonts::instance();
	$fonts   = $plugin->get_fonts();
	$options = $plugin->get_options();
	$name    = Bangla_Web_Fonts::OPTION;

	$body_slug    = isset( $fonts[ $options['body_font'] ] ) ? $options['body_font'] : 'none';
	$heading_slug = $options['heading_font'];
	?>
	<div class="wrap bwf-wrap">
		<h1>Bangla Web Fonts</h1>
		<p class="bwf-intro">Choose a Bangla font for your site. All fonts are bundled with the plugin, so no requests go to external servers.</p>

		<div class="bwf-layout">
		<div class="bwf-main">

		<form method="post" action="options.php" id="bwf-form">
			<?php settings_fields( 'bwf-settings' ); ?>

			<div class="bwf-panel bwf-preview" id="bwf-preview">
				<div class="bwf-preview-toolbar">
					<label class="bwf-preview-text-label" for="bwf-sample-text">Preview text</label>
					<input type="text" id="bwf-sample-text" class="bwf-sample-input" value="<?php echo esc_attr( BWF_SAMPLE_TEXT ); ?>" placeholder="<?php echo esc_attr( BWF_SAMPLE_TEXT ); ?>">
					<label class="bwf-size-label" for="bwf-sample-size">Size <output id="bwf-size-value">20px</output></label>
					<input type="range" id="bwf-sample-size" min="14" max="40" value="20">
				</div>
				<div class="bwf-preview-stage">
					<div class="bwf-preview-heading" id="bwf-preview-heading"><?php echo esc_html( BWF_SAMPLE_HEADING ); ?></div>
					<p class="bwf-preview-body" id="bwf-preview-body"><?php echo esc_html( BWF_SAMPLE_TEXT ); ?></p>
					<p class="bwf-preview-body bwf-preview-bold" id="bwf-preview-bold"><strong><?php echo esc_html( BWF_SAMPLE_TEXT ); ?></strong></p>
				</div>
				<p class="bwf-preview-caption" id="bwf-preview-caption"></p>
			</div>

			<h2 class="bwf-section-title">Body font</h2>
			<p class="description">Used for paragraphs, lists, menus, forms and everything else.</p>
			<?php
			$categories = array();
			foreach ( $fonts as $font ) {
				$categories[ $font['category'] ] = ( $categories[ $font['category'] ] ?? 0 ) + 1;
			}
			$category_order = array( 'Sans Serif', 'Serif', 'Display', 'Handwriting' );
			uksort(
				$categories,
				static function ( $a, $b ) use ( $category_order ) {
					return array_search( $a, $category_order, true ) <=> array_search( $b, $category_order, true );
				}
			);
			?>
			<div class="bwf-filters" role="group" aria-label="Filter fonts by style">
				<button type="button" class="bwf-filter is-active" data-filter="all" aria-pressed="true">All <span class="bwf-filter-count"><?php echo (int) count( $fonts ); ?></span></button>
				<?php foreach ( $categories as $category => $count ) : ?>
					<button type="button" class="bwf-filter" data-filter="<?php echo esc_attr( sanitize_title( $category ) ); ?>" aria-pressed="false"><?php echo esc_html( $category ); ?> <span class="bwf-filter-count"><?php echo (int) $count; ?></span></button>
				<?php endforeach; ?>
			</div>
			<div class="bwf-font-grid" role="radiogroup" aria-label="Body font">
				<?php foreach ( $fonts as $slug => $font ) : ?>
					<label class="bwf-font-card<?php echo $slug === $body_slug ? ' is-selected' : ''; ?>" data-category="<?php echo esc_attr( sanitize_title( $font['category'] ) ); ?>" style="--bwf-font: <?php echo esc_attr( $plugin->font_stack( $slug ) ); ?>;">
						<span class="bwf-font-card-head">
							<input type="radio" name="<?php echo esc_attr( $name ); ?>[body_font]" value="<?php echo esc_attr( $slug ); ?>" data-font="<?php echo esc_attr( $plugin->font_stack( $slug ) ); ?>" data-name="<?php echo esc_attr( $font['family'] ); ?>" <?php checked( $body_slug, $slug ); ?>>
							<span class="bwf-font-name"><?php echo esc_html( $font['family'] ); ?></span>
							<span class="bwf-font-tag"><?php echo esc_html( $font['category'] ); ?></span>
						</span>
						<span class="bwf-font-sample" lang="bn"><?php echo esc_html( BWF_SAMPLE_HEADING ); ?></span>
						<?php
						$meta = array( $font['source'], $font['bold'] ? 'Regular & Bold' : 'Regular', $font['license'] );
						if ( ! $font['latin'] ) {
							$meta[] = 'Bangla only';
						}
						?>
						<span class="bwf-font-meta" <?php echo $font['latin'] ? '' : 'title="This font has no English letters; your fallback font is used for them."'; ?>><?php echo esc_html( implode( ' · ', $meta ) ); ?></span>
					</label>
				<?php endforeach; ?>
				<label class="bwf-font-card bwf-font-card-none<?php echo 'none' === $body_slug ? ' is-selected' : ''; ?>" data-category="all">
					<span class="bwf-font-card-head">
						<input type="radio" name="<?php echo esc_attr( $name ); ?>[body_font]" value="none" data-font="" data-name="Theme font" <?php checked( $body_slug, 'none' ); ?>>
						<span class="bwf-font-name">Theme font</span>
					</span>
					<span class="bwf-font-meta">Don't change the body font. Useful if you only want a Bangla heading font.</span>
				</label>
			</div>

			<table class="form-table" role="presentation">
				<tbody>
					<tr>
						<th scope="row"><label for="bwf-heading-font">Heading font</label></th>
						<td>
							<select id="bwf-heading-font" name="<?php echo esc_attr( $name ); ?>[heading_font]">
								<option value="" data-font="" <?php selected( $heading_slug, '' ); ?>>Same as body font</option>
								<?php foreach ( array_keys( $categories ) as $category ) : ?>
									<optgroup label="<?php echo esc_attr( $category ); ?>">
										<?php foreach ( $fonts as $slug => $font ) : ?>
											<?php if ( $font['category'] === $category ) : ?>
												<option value="<?php echo esc_attr( $slug ); ?>" data-font="<?php echo esc_attr( $plugin->font_stack( $slug ) ); ?>" <?php selected( $heading_slug, $slug ); ?>><?php echo esc_html( $font['family'] ); ?></option>
											<?php endif; ?>
										<?php endforeach; ?>
									</optgroup>
								<?php endforeach; ?>
								<option value="none" data-font="none" <?php selected( $heading_slug, 'none' ); ?>>Theme font (don't change)</option>
							</select>
							<p class="description">Titles and headings (H1–H6). A display font like Baloo Da 2 or Galada can work well here. Fonts with a real bold (Hind Siliguri, Noto, Anek Bangla, Baloo Da 2) look best in headings.</p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="bwf-bangla-size">Bangla text size</label></th>
						<td>
							<div class="bwf-size-setting">
								<input type="range" id="bwf-bangla-size" name="<?php echo esc_attr( $name ); ?>[bangla_size]" min="<?php echo (int) Bangla_Web_Fonts::SIZE_MIN; ?>" max="<?php echo (int) Bangla_Web_Fonts::SIZE_MAX; ?>" step="5" value="<?php echo (int) $plugin->bangla_size(); ?>">
								<output for="bwf-bangla-size" id="bwf-bangla-size-value"><?php echo (int) $plugin->bangla_size(); ?>%</output>
								<button type="button" class="button-link" id="bwf-bangla-size-reset">Reset to 100%</button>
							</div>
							<p class="description">Makes Bangla letters bigger or smaller. English text and your theme's layout stay the same. Useful because some fonts (like Mukti or Bangla) look smaller than others at the same size.</p>
						</td>
					</tr>
					<tr>
						<th scope="row">Use the fonts in</th>
						<td>
							<fieldset>
								<legend class="screen-reader-text"><span>Use the fonts in</span></legend>
								<label><input type="checkbox" checked disabled> Your site (front end)</label><br>
								<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[editor]" value="1" <?php checked( $options['editor'], '1' ); ?>> Block editor, so posts look the same while writing</label><br>
								<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[admin]" value="1" <?php checked( $options['admin'], '1' ); ?>> Admin dashboard (body font only)</label>
							</fieldset>
						</td>
					</tr>
				</tbody>
			</table>

			<details class="bwf-advanced"<?php echo ( '1' !== $options['override'] || '' !== $options['extra_selectors'] || '1' !== $options['preload'] ) ? ' open' : ''; ?>>
				<summary>Advanced</summary>
				<table class="form-table" role="presentation">
					<tbody>
						<tr>
							<th scope="row">Theme fonts</th>
							<td>
								<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[override]" value="1" <?php checked( $options['override'], '1' ); ?>> Override the theme's fonts</label>
								<p class="description">Recommended. Turn off only if the font is being applied to places it shouldn't be.</p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="bwf-extra-selectors">Also apply the body font to</label></th>
							<td>
								<textarea id="bwf-extra-selectors" name="<?php echo esc_attr( $name ); ?>[extra_selectors]" rows="3" class="large-text code" placeholder=".main-menu a, .site-footer"><?php echo esc_textarea( $options['extra_selectors'] ); ?></textarea>
								<p class="description">Optional CSS selectors, separated by commas, for parts of your theme that still show another font.</p>
							</td>
						</tr>
						<tr>
							<th scope="row">Performance</th>
							<td>
								<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[preload]" value="1" <?php checked( $options['preload'], '1' ); ?>> Preload the Bangla font file</label>
								<p class="description">Shows Bangla text in the chosen font sooner on page load.</p>
							</td>
						</tr>
					</tbody>
				</table>
			</details>

			<?php submit_button(); ?>
		</form>

		</div><!-- .bwf-main -->

		<div class="bwf-sidebar">
			<div class="postbox">
				<h2 class="bwf-box-title">More plugins by the author</h2>
				<div class="inside">
					<ul class="bwf-more-plugins">
						<?php
						// Static list: nothing is fetched from external sites.
						$more_plugins = array(
							array( 'Bangla Date Display', 'bangla-date-display', 'Shows Bangla, Gregorian and Hijri dates, time and season in Bangla via widgets and shortcodes.' ),
							array( 'Interactive Divisional Maps Bangladesh', 'interactive-divisional-maps-bangladesh', 'Display an interactive map of Bangladesh with 8 clickable divisional regions.' ),
							array( 'Salat Times', 'salat-times', 'Displays a Salat (Namaz) timetable for any location worldwide, with a variety of calculation methods.' ),
						);
						foreach ( $more_plugins as $item ) :
							?>
							<li>
								<a href="<?php echo esc_url( 'https://wordpress.org/plugins/' . $item[1] . '/' ); ?>" target="_blank" rel="noopener noreferrer"><strong><?php echo esc_html( $item[0] ); ?></strong></a><br>
								<span class="description"><?php echo esc_html( $item[2] ); ?></span>
							</li>
						<?php endforeach; ?>
					</ul>
				</div>
			</div>

			<div class="postbox">
				<h2 class="bwf-box-title">Credits</h2>
				<div class="inside bwf-credits">
					<a href="https://facebook.com/imran2w" target="_blank" rel="noopener noreferrer" aria-label="ALI IMRAN on Facebook" class="bwf-credits-avatar"><span class="dashicons dashicons-admin-users" aria-hidden="true"></span></a>
					<p>
						Developer: <a href="https://facebook.com/imran2w" target="_blank" rel="noopener noreferrer">ALI IMRAN</a><br>
						E-Mail: <a href="mailto:imran4dev@gmail.com">imran4dev@gmail.com</a><br>
						Web: <a href="https://imran.link" target="_blank" rel="noopener noreferrer">imran.link</a>
					</p>
				</div>
				<div class="inside bwf-font-credits">
					<p class="description">Fonts are free and open source (SIL Open Font License or GNU GPL), from Google Fonts, Ekushey, the Avro Font Project and other Bangla font projects. Each font's license is in its folder under <code>fonts/</code>.</p>
				</div>
			</div>
		</div><!-- .bwf-sidebar -->
		</div><!-- .bwf-layout -->
	</div>
	<?php
}
