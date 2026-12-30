<?php
/**
 * Services in the booking system that the website does not show yet.
 *
 * The booking widget reads its menu live, so a new service can be booked there at once. Its
 * page on the website (texts, photo, the card in the list of rituals) is written by the team,
 * so it is never made by itself. This file tells the team instead: a box on the Dashboard and
 * on the Rituals screens lists
 *  - services with no ritual connected: "Create a draft page" makes a draft ritual with the
 *    name, durations and prices of the booking system, already connected to that service;
 *  - durations that a connected ritual does not list yet: "Add it to the ritual".
 * "Not needed" hides a line for good (option zv_widget_skip); "Show them again" brings all back.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'ZV_GAPS_CAP', 'edit_others_posts' );

/** The booking system's price as the website shows it: whole euros, else no price. */
function zv_widget_gap_price( $p ) {
	$p = null === $p ? 0.0 : (float) $p;
	return ( $p > 0 && floor( $p ) === $p ) ? (int) $p : null;
}

/**
 * What the booking system has and the website does not. Null when the menu can't be read.
 *   'new'    => [ base => [ 'name', 'program', 'opts' => [ [min, price|null], … ], 'text' ] ]
 *   'min'    => [ "base:min" => [ 'id' (ritual), 'title', 'min', 'price' ] ]
 *   'hidden' => number of lines hidden with "Not needed"
 */
function zv_widget_gaps() {
	$svc = zv_widget_on() ? zv_widget_services() : null;
	if ( ! $svc ) {
		return null;
	}
	$skip = array_fill_keys( array_map( 'strval', (array) get_option( 'zv_widget_skip', array() ) ), true );
	$have = array(); // base => [ 'slugs' => services covered, 'ritual' => first ritual connected to the whole service ]
	foreach ( get_posts( array( 'post_type' => 'ritual', 'post_status' => array( 'publish', 'draft', 'pending', 'future', 'private' ), 'numberposts' => -1, 'orderby' => 'menu_order', 'order' => 'ASC' ) ) as $r ) {
		$m = (string) get_post_meta( $r->ID, 'zv_widget', true );
		if ( '' === $m ) {
			continue;
		}
		if ( isset( $svc['bases'][ $m ] ) ) { // connected to every duration of the service
			$mins = array_map( fn( $o ) => (int) $o[0], zv_parse_options( get_post_meta( $r->ID, 'zv_options', true ) ) );
			foreach ( $svc['bases'][ $m ] as $slug ) {
				if ( in_array( (int) $svc['services'][ $slug ]['min'], $mins, true ) ) {
					$have[ $m ]['slugs'][ $slug ] = true;
				}
			}
			$have[ $m ]['ritual'] = $have[ $m ]['ritual'] ?? $r;
		} elseif ( isset( $svc['services'][ $m ] ) ) { // connected to one duration only
			$have[ preg_replace( '/-\d+$/', '', $m ) ]['slugs'][ $m ] = true;
		}
	}
	$names = array_column( $svc['programs'], 1, 0 );
	$out   = array( 'new' => array(), 'min' => array(), 'hidden' => 0 );
	foreach ( $svc['bases'] as $base => $slugs ) {
		$open = array_values( array_filter( $slugs, fn( $s ) => empty( $have[ $base ]['slugs'][ $s ] ) ) );
		if ( ! $open ) {
			continue;
		}
		$ritual = $have[ $base ]['ritual'] ?? null;
		if ( $ritual ) { // the ritual exists: these durations are not on it yet
			foreach ( $open as $s ) {
				$key = $base . ':' . (int) $svc['services'][ $s ]['min'];
				if ( isset( $skip[ $key ] ) ) {
					$out['hidden']++;
					continue;
				}
				$out['min'][ $key ] = array(
					'id'    => $ritual->ID,
					'title' => html_entity_decode( get_the_title( $ritual ), ENT_QUOTES, 'UTF-8' ),
					'min'   => (int) $svc['services'][ $s ]['min'],
					'price' => zv_widget_gap_price( $svc['services'][ $s ]['price'] ),
				);
			}
			continue;
		}
		if ( isset( $skip[ $base ] ) ) {
			$out['hidden']++;
			continue;
		}
		$first               = $svc['services'][ $open[0] ];
		$out['new'][ $base ] = array(
			'name'    => zv_widget_clean_name( $first['name'] ),
			'program' => (string) ( $names[ $first['program'] ] ?? '' ),
			'opts'    => array_map( fn( $s ) => array( (int) $svc['services'][ $s ]['min'], zv_widget_gap_price( $svc['services'][ $s ]['price'] ) ), $open ),
			'text'    => (string) ( $first['text'] ?? '' ),
		);
	}
	return $out;
}

/** "60 min €70 · 90 min €100" */
function zv_widget_gap_opts( $opts ) {
	return implode( ' · ', array_map( fn( $o ) => (int) $o[0] . ' min' . ( null === $o[1] ? '' : ' €' . (int) $o[1] ), $opts ) );
}

/** [ [min, price], … ] as the ritual keeps it: "60:70, 90:100". */
function zv_widget_gap_pack( $opts ) {
	usort( $opts, fn( $x, $y ) => $x[0] <=> $y[0] );
	return implode( ', ', array_map( fn( $o ) => (int) $o[0] . ':' . ( null === $o[1] ? '' : (int) $o[1] ), $opts ) );
}

/** One block of the new-ritual template ([name, fields, inner]) as a saved block. */
function zv_widget_gap_block( $t ) {
	return zv_b( $t[0], (array) ( $t[1] ?? array() ), array_map( 'zv_widget_gap_block', (array) ( $t[2] ?? array() ) ) );
}

/**
 * The area for a draft: the one most rituals of the same group in the booking system are in
 * (a new "Full Body Massage" service starts in the area of the other full body massages).
 * No such ritual: the first area, as with "Add new ritual".
 */
function zv_widget_gap_area( $base ) {
	$svc   = zv_widget_services();
	$group = $svc['services'][ $svc['bases'][ $base ][0] ?? '' ]['program'] ?? null;
	$votes = array();
	foreach ( null === $group ? array() : get_posts( array( 'post_type' => 'ritual', 'post_status' => 'publish', 'numberposts' => -1 ) ) as $r ) {
		$m    = (string) get_post_meta( $r->ID, 'zv_widget', true );
		$slug = $svc['bases'][ $m ][0] ?? ( isset( $svc['services'][ $m ] ) ? $m : '' );
		$t    = '' === $slug || $svc['services'][ $slug ]['program'] !== $group ? null : get_the_terms( $r, 'area' );
		if ( $t && ! is_wp_error( $t ) ) {
			$votes[ $t[0]->term_id ] = 1 + ( $votes[ $t[0]->term_id ] ?? 0 );
		}
	}
	arsort( $votes );
	$first = zv_terms_ordered( 'area' );
	return $votes ? (int) array_key_first( $votes ) : ( $first ? (int) $first[0]->term_id : 0 );
}

/* ------------------------------------------------------------------- the box */

function zv_widget_gap_link( $do, $key ) {
	return wp_nonce_url( admin_url( 'admin-post.php?action=zv_widget_gap&do=' . $do . '&key=' . rawurlencode( $key ) ), 'zv_widget_gap' );
}

add_action( 'admin_notices', function () {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || ! in_array( $screen->id, array( 'dashboard', 'edit-ritual', 'ritual_page_zv-prices' ), true ) || ! current_user_can( ZV_GAPS_CAP ) ) {
		return;
	}
	$k   = 'zv_widget_gap_msg_' . get_current_user_id();
	$msg = get_transient( $k );
	if ( $msg ) {
		delete_transient( $k );
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $msg ) . '</p></div>';
	}
	$g = zv_widget_gaps();
	if ( ! $g || ( ! $g['new'] && ! $g['min'] && ! $g['hidden'] ) ) {
		return;
	}
	if ( ! $g['new'] && ! $g['min'] ) { // everything is hidden: one quiet line on the Rituals screens only
		if ( 'dashboard' !== $screen->id ) {
			echo '<p class="zv-gaps-quiet">' . (int) $g['hidden'] . ( 1 === $g['hidden'] ? ' service of the booking system is' : ' services of the booking system are' ) . ' marked "Not needed" for the website. <a href="' . esc_url( zv_widget_gap_link( 'unskip', 'all' ) ) . '">Show them again</a></p>';
		}
		return;
	}
	echo '<div class="notice notice-info zv-gaps"><p><b>In the booking system, but not on the website yet.</b> Visitors can already book these in the booking widget. A page on the website needs your texts and a photo, so it is not made by itself.</p><ul>';
	foreach ( $g['new'] as $base => $n ) {
		echo '<li><span><b>' . esc_html( $n['name'] ) . '</b> · ' . esc_html( zv_widget_gap_opts( $n['opts'] ) ) . ( '' !== $n['program'] ? ' <small>(' . esc_html( $n['program'] ) . ')</small>' : '' ) . '<br><small>No page on the website.</small></span>'
			. '<a class="button button-primary" href="' . esc_url( zv_widget_gap_link( 'draft', $base ) ) . '">Create a draft page</a>'
			. '<a class="button" href="' . esc_url( zv_widget_gap_link( 'skip', $base ) ) . '">Not needed</a></li>';
	}
	foreach ( $g['min'] as $key => $m ) {
		echo '<li><span><b>' . esc_html( $m['title'] ) . '</b> · ' . esc_html( zv_widget_gap_opts( array( array( $m['min'], $m['price'] ) ) ) ) . '<br><small>The ritual is on the website, this duration is not.</small></span>'
			. '<a class="button button-primary" href="' . esc_url( zv_widget_gap_link( 'add', $key ) ) . '">Add ' . (int) $m['min'] . ' min to the ritual</a>'
			. '<a class="button" href="' . esc_url( zv_widget_gap_link( 'skip', $key ) ) . '">Not needed</a></li>';
	}
	echo '</ul>';
	if ( $g['hidden'] ) {
		echo '<p class="description">' . (int) $g['hidden'] . ' more marked "Not needed". <a href="' . esc_url( zv_widget_gap_link( 'unskip', 'all' ) ) . '">Show them again</a></p>';
	}
	echo '</div>';
} );

/* --------------------------------------------------------------- the buttons */

add_action( 'admin_post_zv_widget_gap', function () {
	check_admin_referer( 'zv_widget_gap' );
	if ( ! current_user_can( ZV_GAPS_CAP ) ) {
		wp_die( 'Not allowed.', 403 );
	}
	$do   = sanitize_key( $_GET['do'] ?? '' ); // phpcs:ignore
	$key  = preg_replace( '/[^a-z0-9:-]/', '', strtolower( (string) wp_unslash( $_GET['key'] ?? '' ) ) ); // phpcs:ignore
	$back = wp_get_referer() ?: admin_url( 'edit.php?post_type=ritual' );
	$say  = fn( $m ) => set_transient( 'zv_widget_gap_msg_' . get_current_user_id(), $m, 60 );
	$g    = zv_widget_gaps();

	if ( 'unskip' === $do ) {
		delete_option( 'zv_widget_skip' );
	} elseif ( 'skip' === $do && '' !== $key ) {
		$skip   = array_map( 'strval', (array) get_option( 'zv_widget_skip', array() ) );
		$skip[] = $key;
		update_option( 'zv_widget_skip', array_values( array_unique( $skip ) ), false );
		$say( 'Hidden. It stays bookable in the booking widget.' );
	} elseif ( 'add' === $do && isset( $g['min'][ $key ] ) ) {
		$m      = $g['min'][ $key ];
		$opts   = get_post_meta( $m['id'], 'zv_options', true ) ? zv_parse_options( get_post_meta( $m['id'], 'zv_options', true ) ) : array();
		$opts[] = array( $m['min'], $m['price'] );
		update_post_meta( $m['id'], 'zv_options', zv_widget_gap_pack( $opts ) );
		clean_post_cache( $m['id'] );
		do_action( 'litespeed_purge_all' ); // the page cache of the host, when there is one
		$say( $m['min'] . ' min added to ' . $m['title'] . '. Its price follows the booking system.' );
	} elseif ( 'draft' === $do && isset( $g['new'][ $key ] ) ) {
		$n = $g['new'][ $key ];
		kses_remove_filters(); // the blocks below are the theme's own
		$id = wp_insert_post( array(
			'post_type'    => 'ritual',
			'post_status'  => 'draft',
			'post_title'   => $n['name'],
			'post_content' => wp_slash( serialize_blocks( array_map( 'zv_widget_gap_block', zv_ritual_template() ) ) ),
		), true );
		kses_init_filters();
		if ( ! is_wp_error( $id ) && $id ) {
			update_post_meta( $id, 'zv_options', zv_widget_gap_pack( $n['opts'] ) );
			update_post_meta( $id, 'zv_widget', $key );
			update_post_meta( $id, 'zv_popularity', 5 );
			update_post_meta( $id, 'zv_from_widget', '1' );
			update_post_meta( $id, 'zv_from_widget_text', $n['text'] );
			$area = zv_widget_gap_area( $key );
			if ( $area ) {
				wp_set_object_terms( $id, array( $area ), 'area' );
			}
			wp_safe_redirect( get_edit_post_link( $id, 'raw' ) );
			exit;
		}
		$say( 'The draft could not be made. Please try again.' );
	}
	wp_safe_redirect( $back );
	exit;
} );

// The draft's edit screen: what is filled in, and what is still to do.
add_action( 'zv_ritual_details_top', function ( $post ) {
	if ( '1' !== (string) get_post_meta( $post->ID, 'zv_from_widget', true ) || ! in_array( $post->post_status, array( 'draft', 'pending', 'auto-draft' ), true ) ) {
		return;
	}
	$text = trim( (string) get_post_meta( $post->ID, 'zv_from_widget_text', true ) );
	echo '<div class="zv-from-widget"><p><b>This draft was made from the booking system.</b> The name, the durations, the prices and the booking connection are filled in. Nobody sees the page until you press <b>Publish</b>. Before that:</p>'
		. '<ol><li>Check the area below and choose a photo.</li><li>Write the short description and the texts of the page.</li><li>After publishing, write the Spanish texts under <b>Translations</b>.</li></ol>';
	if ( '' !== $text ) {
		echo '<details><summary>The text of this service in the booking system, to help you write</summary><p>' . esc_html( $text ) . '</p></details>';
	}
	echo '</div>';
} );
