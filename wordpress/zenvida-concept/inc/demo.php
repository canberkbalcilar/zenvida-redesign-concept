<?php
/**
 * Design demos: static pages to show page designs to the team before they are built.
 *
 * /?zv_demo=memberships shows the three Memberships page designs (A, B, C) with a switcher.
 * Not linked from the site, not in menus, sent as noindex. Uses the brand fonts and photos already on the site.
 * To retire a demo, delete its file in inc/demo/.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'template_redirect', function () {
	$name = isset( $_GET['zv_demo'] ) ? sanitize_key( wp_unslash( $_GET['zv_demo'] ) ) : '';
	$file = __DIR__ . '/demo/' . $name . '.html';
	if ( '' === $name || ! is_readable( $file ) ) {
		return;
	}
	$brand = get_template_directory_uri() . '/assets/brand/';
	$html  = strtr( (string) file_get_contents( $file ), array(
		'__FONTS__'      => zv_brand_font_css(),
		'__IMG_CANDLE__' => esc_url( zv_img( 'b84849_c712222e195e4824ace186914dd055df~mv2.jpg', 1000, 750 ) ),
		'__IMG_ROOM__'   => esc_url( zv_img( 'b84849_517a2c8c7d6a457bb147c3b85ec8b9e1~mv2.png', 1000, 750 ) ),
		'__IMG_ROSE__'   => esc_url( zv_img( 'b84849_f89b8ba73adb4a0f9025817ccebf6178~mv2.jpg', 1000, 750 ) ),
		'__LOGO_DARK__'  => esc_url( $brand . 'logo-primary-dark.svg' ),
		'__LOGO_LIGHT__' => esc_url( $brand . 'logo-primary-ivory.svg' ),
	) );
	nocache_headers();
	header( 'Content-Type: text/html; charset=utf-8' );
	header( 'X-Robots-Tag: noindex, nofollow' );
	echo $html; // phpcs:ignore WordPress.Security.EscapeOutput -- a fixed file from the theme.
	exit;
}, 0 );
