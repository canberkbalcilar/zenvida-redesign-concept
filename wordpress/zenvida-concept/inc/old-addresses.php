<?php
/**
 * Addresses of the old site (Wix) that do not exist here: each one is sent, for good (301), to the
 * page that holds the same content now. The table is inc/data/old-addresses.json
 * ("old address" => "new address", both without the first slash; "" is the home page).
 * Targets were chosen from what each old page showed and from the old site's own redirects.
 *
 * Only looked at when the address is not found, and before WordPress tries its own guess.
 * To add one: add a line to the table.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function zv_old_addresses() {
	$file = __DIR__ . '/data/old-addresses.json';
	return file_exists( $file ) ? (array) json_decode( (string) file_get_contents( $file ), true ) : array(); // phpcs:ignore
}

/** The asked address as the table writes it: no home folder, no slashes at the ends, small letters, accents as typed. */
function zv_old_address_asked() {
	$base = trim( (string) wp_parse_url( (string) get_option( 'home' ), PHP_URL_PATH ), '/' );
	$path = trim( rawurldecode( (string) strtok( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), '?#' ) ), '/' ); // phpcs:ignore
	if ( $base && 0 === strpos( $path, $base . '/' ) ) {
		$path = substr( $path, strlen( $base ) + 1 );
	}
	if ( ! mb_check_encoding( $path, 'UTF-8' ) ) {
		return '';
	}
	if ( class_exists( 'Normalizer' ) ) {
		$path = (string) Normalizer::normalize( $path, Normalizer::FORM_C );
	}
	return mb_strtolower( $path, 'UTF-8' );
}

/** The new address for an old one, or null. */
function zv_old_address_target( $path ) {
	if ( '' === $path ) {
		return null;
	}
	$map = zv_old_addresses();
	if ( isset( $map[ $path ] ) ) {
		return (string) $map[ $path ];
	}
	// An old event or journal address that is not in the table, when the same event or post exists here.
	if ( preg_match( '~^(es/)?(event-details|post)/([a-z0-9-]+)$~', $path, $m ) ) {
		$post = get_page_by_path( $m[3], OBJECT, 'post' === $m[2] ? 'post' : 'zv_event' );
		if ( $post && $post->post_type === ( 'post' === $m[2] ? 'post' : 'zv_event' ) && 'publish' === $post->post_status ) { // not a photo with the same name
			return $m[1] . ( 'post' === $m[2] ? '' : 'events/' ) . $m[3] . '/';
		}
	}
	return null;
}

add_action( 'template_redirect', function () {
	if ( ! is_404() ) {
		return;
	}
	$to = zv_old_address_target( zv_old_address_asked() );
	if ( null === $to ) {
		return;
	}
	$parts = explode( '#', $to, 2 );
	$url   = untrailingslashit( (string) get_option( 'home' ) ) . '/' . $parts[0];
	$query = (string) wp_parse_url( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_QUERY ); // phpcs:ignore -- ad and campaign tags travel along
	if ( '' !== $query ) {
		$url .= '?' . $query;
	}
	wp_safe_redirect( $url . ( isset( $parts[1] ) ? '#' . $parts[1] : '' ), 301 );
	exit;
}, 1 );
