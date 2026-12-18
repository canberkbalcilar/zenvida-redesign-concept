<?php
/**
 * Online sale of gift cards through Gift Up (Site settings → Contact form & gift cards).
 * With a Gift Up ID saved, the gift card builder ends in their secure checkout instead of a
 * request to the studio. Without one (for example the public demo) nothing changes.
 * Their docs: https://help.giftup.com/article/31-customizing-the-checkout-experience
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const ZV_UUID = '[0-9a-f]{8}(?:-[0-9a-f]{4}){3}-[0-9a-f]{12}';

/** The studio's public Gift Up ID, or '' while gift cards are sold by request. */
function zv_giftup_id() {
	$id = strtolower( trim( (string) zv_opt( 'giftup_id' ) ) );
	return ( preg_match( '/^' . ZV_UUID . '$/', $id ) && ! zv_demo() ) ? $id : '';
}

/** Items in Gift Up by amount, for the visitor's language: [ '50' => id, …, 'other' => id ]. */
function zv_giftup_items() {
	$col = 'es' === zv_lang() ? 2 : 1;
	$out = array();
	foreach ( explode( "\n", (string) zv_opt( 'giftup_items' ) ) as $line ) {
		$p = array_map( 'trim', explode( '|', strtolower( $line ) ) );
		$v = ( $p[ $col ] ?? '' ) ?: ( $p[1] ?? '' );
		if ( preg_match( '/^(\d+|other)$/', $p[0] ) && preg_match( '/^' . ZV_UUID . '$/', $v ) ) {
			$out[ $p[0] ] = $v;
		}
	}
	return (object) $out; // an object in the page's script, also when empty
}

/** What assets/js/forms.js needs to open the checkout; null when Gift Up is off. */
function zv_giftup_config() {
	$id = zv_giftup_id();
	return $id ? array( 'id' => $id, 'items' => zv_giftup_items() ) : null;
}

/**
 * Gift cards sold online are for an amount, so our own starter texts about "a ritual card" change
 * once, when Gift Up is first switched on. Texts the studio wrote stay as they are.
 */
add_action( 'init', function () {
	if ( wp_installing() || ! get_option( 'zv_seeded' ) || get_option( 'zv_giftup_texts' ) || ! zv_giftup_id() ) {
		return;
	}
	update_option( 'zv_giftup_texts', '1' );
	$page = get_page_by_path( 'gift-cards' );
	if ( ! $page ) {
		return;
	}
	$swap = array(
		'An amount, or a specific ritual like Deluxe Reflexology or the Couples Massage.' => 'From €50 to €300, or any other amount you like.',
		'Can they choose a different ritual?' => 'Which rituals can they choose?',
		'Yes. A ritual card can be used for any ritual of the same value; if the new one costs more, they simply pay the difference at the studio.' => 'Any ritual we offer. If it costs more than the card, they simply pay the difference at the studio.',
	);
	$new = strtr( $page->post_content, $swap );
	if ( $new !== $page->post_content ) {
		kses_remove_filters();
		wp_update_post( wp_slash( array( 'ID' => $page->ID, 'post_content' => $new ) ) ); // the old version stays under Revisions
		kses_init();
	}
}, 38 );
