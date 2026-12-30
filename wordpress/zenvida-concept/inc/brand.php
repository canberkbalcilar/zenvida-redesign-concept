<?php
/**
 * ZenVida brand assets (Brand Guidelines, Dec 2025): logo, isotype, icons, brand fonts.
 * Files live in assets/brand/ (SVGs take the text colour) and assets/fonts/.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * An SVG from assets/brand/ inlined, e.g. zv_brand_svg( 'logo-primary', 'logo-svg' ).
 * Decorative by default (aria-hidden); pass a label to make it an image with a name.
 */
function zv_brand_svg( $name, $class = '', $label = '' ) {
	static $cache = array();
	if ( ! isset( $cache[ $name ] ) ) {
		$f              = get_template_directory() . '/assets/brand/' . sanitize_file_name( $name ) . '.svg';
		$cache[ $name ] = file_exists( $f ) ? trim( (string) file_get_contents( $f ) ) : ''; // phpcs:ignore
	}
	if ( '' === $cache[ $name ] ) {
		return '';
	}
	$attrs = ( $class ? ' class="' . esc_attr( $class ) . '"' : '' )
		. ( $label ? ' role="img" aria-label="' . esc_attr( $label ) . '"' : ' aria-hidden="true"' ) . ' focusable="false"';
	return preg_replace( '/^<svg\b/', '<svg' . $attrs, $cache[ $name ], 1 );
}

/** Storytelling icons from the brand set (pillars: Sanctuary, Ritual, Culture…). */
function zv_brand_icons() {
	return array( 'sanctuary' => 'Sanctuary', 'ritual' => 'Ritual', 'culture' => 'Culture', 'herbal' => 'Herbal spring', 'hands' => 'Hands massage', 'sun' => 'Sun', 'bag' => 'Shopping bag' );
}

// Browser tab and home-screen icon: the isotype, unless one is set in Customize → Site Identity.
add_action( 'wp_head', 'zv_brand_favicon', 2 );
add_action( 'admin_head', 'zv_brand_favicon', 2 );
function zv_brand_favicon() {
	if ( has_site_icon() ) {
		return;
	}
	$u = get_template_directory_uri() . '/assets/brand/';
	echo '<link rel="icon" href="' . esc_url( $u . 'favicon.svg' ) . '" type="image/svg+xml">' . "\n"
		. '<link rel="apple-touch-icon" href="' . esc_url( $u . 'apple-touch-icon.png' ) . '">' . "\n";
}

/**
 * Brand fonts. Averta PE (text) and Riccione (titles) are licensed fonts that are not in the theme yet.
 * With the web files present under these names the site switches to them by itself:
 *   averta-pe-regular.woff2, averta-pe-semibold.woff2, averta-pe-bold.woff2, riccione-regular.woff2
 * Added under Site settings → Brand fonts. They live in wp-content/uploads/zenvida-fonts/ (kept by theme updates);
 * the theme's assets/fonts/ is looked in second. Never commit them: the theme is public, the fonts are licensed.
 * Until then the stand-ins (Figtree, Cormorant Garamond) are used.
 */
function zv_brand_fonts() {
	static $f = null;
	if ( null !== $f ) {
		return $f;
	}
	$up    = wp_upload_dir( null, false );
	$where = array(
		array( trailingslashit( $up['basedir'] ) . 'zenvida-fonts/', trailingslashit( $up['baseurl'] ) . 'zenvida-fonts/' ),
		array( get_template_directory() . '/assets/fonts/', get_template_directory_uri() . '/assets/fonts/' ),
	);
	$find  = function ( $name ) use ( $where ) {
		foreach ( $where as $w ) {
			if ( file_exists( $w[0] . $name ) ) {
				return $w[1] . $name . '?v=' . filemtime( $w[0] . $name );
			}
		}
		return '';
	};
	$f = array(
		'averta'   => array_filter( array( 400 => $find( 'averta-pe-regular.woff2' ), 600 => $find( 'averta-pe-semibold.woff2' ), 700 => $find( 'averta-pe-bold.woff2' ) ) ),
		'riccione' => $find( 'riccione-regular.woff2' ),
	);
	return $f;
}

function zv_brand_font_css() {
	$f   = zv_brand_fonts();
	$css = '';
	foreach ( $f['averta'] as $w => $url ) {
		$css .= "@font-face{font-family:'Averta PE';src:url('" . esc_url( $url ) . "') format('woff2');font-weight:$w;font-style:normal;font-display:swap}";
	}
	if ( $f['riccione'] ) {
		// Riccione has one cut. Naming it for italic and 400-700 too stops browsers from faking a slant or a bold.
		// It runs about 10% wider than the sizes in zenvida.css were set for, hence size-adjust.
		foreach ( array( 'normal', 'italic' ) as $style ) {
			$css .= "@font-face{font-family:'Riccione';src:url('" . esc_url( $f['riccione'] ) . "') format('woff2');font-weight:400 700;font-style:$style;font-display:swap;size-adjust:91%}";
		}
	}
	// While a brand font is still on its way the text shows in a font of the device. These stand-ins are
	// that font, sized to take the same room, so lines do not jump when the brand font arrives.
	if ( $f['averta'] ) {
		$css .= "@font-face{font-family:'Averta Stand-in';src:local('Arial');size-adjust:102.6%}";
	}
	if ( $f['riccione'] ) {
		$css .= "@font-face{font-family:'Riccione Stand-in';src:local('Georgia');size-adjust:89.8%}";
	}
	$vars = ( $f['averta'] ? "--sans:'Averta PE','Averta Stand-in',Figtree,system-ui,-apple-system,sans-serif;" : '' )
		. ( $f['riccione'] ? "--serif:'Riccione','Riccione Stand-in',Georgia,serif;" : '' );
	return $css . ( $vars ? ':root{' . $vars . '}' : '' );
}

add_action( 'wp_enqueue_scripts', function () {
	$css = zv_brand_font_css();
	if ( $css ) {
		wp_add_inline_style( 'zv-site', $css );
	}
}, 25 );

/** Google Fonts for the stand-ins still needed, or '' when both brand fonts are in place. */
function zv_google_fonts_url() {
	$f   = zv_brand_fonts();
	$fam = array();
	if ( ! $f['riccione'] ) {
		$fam[] = 'family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400';
	}
	if ( ! $f['averta'] ) {
		$fam[] = 'family=Figtree:wght@400;500;600';
	}
	return $fam ? 'https://fonts.googleapis.com/css2?' . implode( '&', $fam ) . '&display=swap' : '';
}

// The same fonts on the block editor canvas.
add_filter( 'block_editor_settings_all', function ( $settings ) {
	$css = zv_brand_font_css();
	if ( $css ) {
		$settings['styles'][] = array( 'css' => $css );
	}
	return $settings;
} );

/* ------------------------------------------------------------------ Site settings → Brand fonts */

function zv_font_files() {
	return array(
		'riccione-regular.woff2'   => 'Riccione Regular (titles)',
		'averta-pe-regular.woff2'  => 'Averta PE Regular (text)',
		'averta-pe-semibold.woff2' => 'Averta PE SemiBold (buttons, accents)',
		'averta-pe-bold.woff2'     => 'Averta PE Bold (optional)',
	);
}

/** Which of our files an uploaded file name stands for, e.g. "AvertaPE-Semibold.woff2" → averta-pe-semibold.woff2. */
function zv_font_match( $name ) {
	$n = strtolower( $name );
	if ( false !== strpos( $n, 'trial' ) || false !== strpos( $n, 'italic' ) ) { // trial cuts lack the euro sign and accents
		return '';
	}
	if ( false !== strpos( $n, 'riccione' ) ) {
		return false !== strpos( $n, 'regular' ) ? 'riccione-regular.woff2' : '';
	}
	if ( preg_match( '/averta.*?(regular|semi-?bold|extra-?bold|bold)/', $n, $m ) ) {
		$cut = str_replace( '-', '', $m[1] );
		return 'extrabold' === $cut ? '' : "averta-pe-$cut.woff2";
	}
	return '';
}

add_action( 'admin_menu', function () {
	add_submenu_page( 'zv-settings', 'Brand fonts', 'Brand fonts', 'manage_options', 'zv-fonts', 'zv_fonts_page' );
}, 20 );

function zv_fonts_page() {
	$up  = wp_upload_dir( null, false );
	$dir = trailingslashit( $up['basedir'] ) . 'zenvida-fonts/';
	$res = get_transient( 'zv_fonts_result_' . get_current_user_id() );
	delete_transient( 'zv_fonts_result_' . get_current_user_id() );
	?>
	<div class="wrap zv-settings">
		<h1>Brand fonts</h1>
		<?php foreach ( (array) ( $res['ok'] ?? array() ) as $m ) : ?>
			<div class="notice notice-success"><p><?php echo esc_html( $m ); ?></p></div>
		<?php endforeach; ?>
		<?php foreach ( (array) ( $res['bad'] ?? array() ) as $m ) : ?>
			<div class="notice notice-error"><p><?php echo esc_html( $m ); ?></p></div>
		<?php endforeach; ?>
		<p>Choose all the font files at once and click <b>Upload fonts</b>. The whole site switches to them straight away. Theme updates do not remove them.</p>
		<table class="widefat striped" style="max-width:640px">
			<thead><tr><th>Font</th><th>Status</th></tr></thead>
			<tbody>
			<?php foreach ( zv_font_files() as $file => $label ) : ?>
				<tr><td><?php echo esc_html( $label ); ?></td><td><?php echo file_exists( $dir . $file ) ? '<b style="color:#00a32a">In use</b>' : 'Not uploaded'; ?></td></tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:20px">
			<input type="hidden" name="action" value="zv_fonts">
			<?php wp_nonce_field( 'zv_fonts' ); ?>
			<p><label for="zv_fonts_files"><b>Font files (.woff2)</b></label><br>
			<input type="file" id="zv_fonts_files" name="fonts[]" accept=".woff2" multiple required></p>
			<?php submit_button( 'Upload fonts' ); ?>
		</form>
	</div>
	<?php
}

add_action( 'admin_post_zv_fonts', function () {
	check_admin_referer( 'zv_fonts' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Not allowed.', 403 );
	}
	$up  = wp_upload_dir( null, false );
	$dir = trailingslashit( $up['basedir'] ) . 'zenvida-fonts/';
	$res = array( 'ok' => array(), 'bad' => array() );
	$in  = $_FILES['fonts'] ?? array(); // phpcs:ignore
	$all = zv_font_files();
	wp_mkdir_p( $dir );
	foreach ( (array) ( $in['name'] ?? array() ) as $i => $name ) {
		$name = sanitize_file_name( $name );
		$tmp  = $in['tmp_name'][ $i ] ?? '';
		if ( '' === $name ) {
			continue;
		}
		$to = zv_font_match( $name );
		if ( UPLOAD_ERR_OK !== (int) ( $in['error'][ $i ] ?? 1 ) || ! is_uploaded_file( $tmp ) ) {
			$res['bad'][] = "$name could not be uploaded. Please try again.";
		} elseif ( '' === $to ) {
			$res['bad'][] = "$name was skipped. Needed: Riccione Regular, Averta PE Regular, SemiBold or Bold (not a trial or italic cut).";
		} elseif ( 'wOF2' !== file_get_contents( $tmp, false, null, 0, 4 ) || filesize( $tmp ) > 2 * MB_IN_BYTES ) { // phpcs:ignore
			$res['bad'][] = "$name was skipped: it is not a .woff2 web font.";
		} elseif ( ! move_uploaded_file( $tmp, $dir . $to ) ) { // phpcs:ignore
			$res['bad'][] = "$name could not be saved on the server.";
		} else {
			chmod( $dir . $to, 0644 ); // phpcs:ignore
			$res['ok'][] = $all[ $to ] . ' is in use.';
		}
	}
	set_transient( 'zv_fonts_result_' . get_current_user_id(), $res, 5 * MINUTE_IN_SECONDS );
	wp_safe_redirect( admin_url( 'admin.php?page=zv-fonts' ) );
	exit;
} );
