<?php
/**
 * Event tickets: sold on the event page, paid with Stripe Checkout, sent by email.
 *
 * - An event sells tickets when "Sell tickets on the site" is chosen in its editor and
 *   Stripe is set up (Events → Ticket settings). Until then the page keeps its button.
 * - Flow: the ticket card opens an order (status "held", open for 30 minutes), the guest
 *   fills in their details, pays on Stripe's page, comes back to the confirmation.
 *   Stripe also tells us by webhook, so a closed tab still ends in a paid order.
 * - A place is taken only when it is paid. An open order takes none. If the last places
 *   are paid twice at the same moment, the later payment is refunded by itself.
 * - Orders are private posts (zv_order). Event codes are one option (zv_tk_codes).
 * - Emails, QR codes and invoices: inc/tickets-mail.php. Admin screens: inc/tickets-admin.php.
 *   Event page parts: inc/tickets-front.php.
 * Money is kept in cents.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const ZV_TK_HOLD = 30 * MINUTE_IN_SECONDS; // an order stays open this long (Stripe's shortest checkout is also 30 minutes); it takes no places until paid
const ZV_TK_CAP  = 'edit_others_posts';      // who sees guests, codes and sales

/* --------------------------------------------------------------- settings */

function zv_tk_defaults() {
	return array(
		'on'        => '',
		'types'     => array(),
		'iva'       => 21,
		'max'       => 8,
		'ask_wa'    => '1',
		'ask_names' => '1',
		'question'  => '',
		'question_es' => '',
		'reminder'  => '1d',
		'note_en'   => '',
		'note_es'   => '',
		'mailchimp' => '1',
		'cancelled' => '',
		'waitlist'  => array(),
	);
}

/** One event's ticket settings. */
function zv_tk_cfg( $event_id ) {
	$c = get_post_meta( $event_id, 'zv_tickets', true );
	return wp_parse_args( is_array( $c ) ? $c : array(), zv_tk_defaults() );
}

/** Events → Ticket settings: Stripe, invoice details, team email, refund rules. The Mailchimp keys (Site settings → Newsletter) are kept here too. */
function zv_tk_pay() {
	return wp_parse_args( (array) get_option( 'zv_pay', array() ), array(
		'sk'            => '',
		'whsec'         => '',
		'legal_name'    => '',
		'nif'           => '',
		'legal_address' => '',
		'notify'        => '',
		'mc_key'        => '',
		'mc_list'       => '',
		'mc_tag'        => '',
		'policy_en'     => '',
		'policy_es'     => '',
	) );
}

function zv_tk_ready() {
	return (bool) preg_match( '/^(sk|rk)_(test|live)_\w+$/', (string) zv_tk_pay()['sk'] );
}

function zv_tk_test_mode() {
	return false !== strpos( (string) zv_tk_pay()['sk'], '_test_' );
}

/** Tickets are on sale for this event right now (or would be, but for dates and places). */
function zv_tk_selling( $event_id ) {
	$c = zv_tk_cfg( $event_id );
	return $c['on'] && $c['types'] && ! $c['cancelled'] && zv_tk_ready();
}

/* ------------------------------------------------------------- language */

/** Run $fn with the site in one language (emails are sent outside the guest's page). */
function zv_tk_in( $lang, $fn ) {
	$old                       = $GLOBALS['zv_lang_force'] ?? '';
	$GLOBALS['zv_lang_force'] = 'es' === $lang ? 'es' : 'en';
	$sw                        = 'es' === $lang && switch_to_locale( ZV_ES ); // Spanish month and day names
	$es                        = 'es' === $lang ? 'zv_tk_es_date' : null;      // …also without WordPress's Spanish language files
	if ( $es ) {
		add_filter( 'wp_date', $es );
	}
	try {
		return $fn();
	} finally {
		$GLOBALS['zv_lang_force'] = $old;
		if ( $es ) {
			remove_filter( 'wp_date', $es );
		}
		if ( $sw ) {
			restore_previous_locale();
		}
	}
}

/** English day and month names in a date → Spanish. */
function zv_tk_es_date( $d ) {
	static $map = null;
	if ( null === $map ) {
		$en  = array( 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday', 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December' );
		$es  = array( 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado', 'domingo', 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre' );
		$map = array_combine( $en, $es );
		foreach ( $en as $i => $w ) {
			$map[ substr( $w, 0, 3 ) ] = mb_substr( $es[ $i ], 0, 3 ); // Mon → lun, Dec → dic
		}
	}
	return preg_replace_callback( '/\b[A-Z][a-z]+\b/', fn( $m ) => $map[ $m[0] ] ?? $m[0], (string) $d );
}

/** A theme text in a given language. */
function zv_tk__( $en, $lang, $vars = array() ) {
	return zv_tk_in( $lang, fn() => zv__( $en, $vars ) );
}

/** A link on this site in a language (TranslatePress puts Spanish under /es/). */
function zv_tk_url( $url, $lang ) {
	if ( 'es' === $lang && zv_trp() ) {
		$conv = zv_trp()->get_component( 'url_converter' );
		if ( $conv ) {
			return $conv->get_url_for_language( ZV_ES, $url, '' );
		}
	}
	return $url;
}

/** €30.00 / 30,00 €. $short drops ".00" on whole euros. */
function zv_tk_money( $cents, $lang = null, $short = false ) {
	$lang = $lang ?: zv_lang();
	$neg  = $cents < 0;
	$c    = abs( (int) $cents );
	$dec  = ( $short && 0 === $c % 100 ) ? 0 : 2;
	$n    = 'es' === $lang ? number_format( $c / 100, $dec, ',', '.' ) . ' €' : '€' . number_format( $c / 100, $dec, '.', ',' );
	return ( $neg ? '−' : '' ) . $n;
}

/** VAT included in a price. */
function zv_tk_iva( $cents, $rate ) {
	return $rate > 0 ? (int) round( $cents - $cents / ( 1 + $rate / 100 ) ) : 0;
}

/** On the website, an event that sells tickets shows its real price and places (cards, schema). */
add_filter( 'zv_event', function ( $e, $id ) {
	if ( is_admin() ) {
		return $e;
	}
	$cfg = zv_tk_cfg( $id );
	if ( $cfg['on'] && $cfg['cancelled'] ) { // cancelled from the guest list: no price, no places, no booking button
		$e['cancelled'] = '1';
		$e['places']    = '';
		$e['soldout']   = '';
		return $e;
	}
	if ( ! zv_tk_selling( $id ) ) {
		return $e;
	}
	$prices = array_map( fn( $t ) => (int) $t['price'], $cfg['types'] );
	$min    = min( $prices );
	$left   = zv_tk_left( $id, $cfg );
	$open   = array_filter( $cfg['types'], fn( $t ) => zv_tk_type_open( $t, $e ) );
	$n      = array_sum( array_map( fn( $t ) => $left[ $t['id'] ] ?? 0, $open ) );
	$money        = zv_tk_money( $min, zv_lang(), true );
	$e['price']   = $min <= 0 && 1 === count( array_unique( $prices ) ) ? zv__( 'Free' ) : ( count( array_unique( $prices ) ) > 1 ? zv__( 'From {price}', array( 'price' => $money ) ) : $money );
	$e['places']  = $open && $n > 0 && $n <= 5 ? ( 1 === $n ? zv__( 'Only 1 place left' ) : zv__( 'Only {n} places left', array( 'n' => $n ) ) ) : '';
	$e['soldout'] = $open && $n < 1 ? '1' : '';
	return $e;
}, 10, 2 );

/* ----------------------------------------------------------------- orders */

add_action( 'init', function () {
	register_post_type( 'zv_order', array(
		'labels'   => array( 'name' => 'Ticket orders', 'singular_name' => 'Ticket order' ),
		'public'   => false,
		'show_ui'  => false,
		'rewrite'  => false,
		'supports' => array( 'title' ),
	) );
} );

function zv_tk_order( $id ) {
	$id = (int) $id;
	$o  = $id && 'zv_order' === get_post_type( $id ) ? get_post_meta( $id, 'zv_order', true ) : null;
	if ( ! is_array( $o ) ) {
		return null;
	}
	$o['id']     = $id;
	$o['number'] = (string) get_post_field( 'post_title', $id ); // the raw title: no filters, no wrappers
	return $o;
}

function zv_tk_save_order( $o ) {
	$id = (int) $o['id'];
	unset( $o['id'], $o['number'] );
	update_post_meta( $id, 'zv_order', $o );
	update_post_meta( $id, 'zv_order_status', $o['status'] );
	update_post_meta( $id, 'zv_order_event', (int) $o['event'] );
	update_post_meta( $id, 'zv_order_code', strtoupper( (string) ( $o['code'] ?? '' ) ) );
}

/**
 * One at a time: a lock in the database, so two requests that arrive together (Stripe's
 * webhook and the guest coming back from the payment page, or two guests after the last
 * place) are handled one after the other. False when it stays taken for $wait seconds.
 */
function zv_tk_lock( $name, $wait = 10 ) {
	global $wpdb;
	$key = 'zv_tk_lock_' . $name;
	$end = microtime( true ) + $wait;
	do {
		if ( $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'no')", $key, (string) time() ) ) ) {
			return true;
		}
		$at = (int) $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", $key ) );
		if ( $at && $at < time() - 60 ) { // left behind by a request that stopped half way
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name = %s AND option_value = %s", $key, (string) $at ) );
			continue;
		}
		usleep( 200000 );
	} while ( microtime( true ) < $end );
	return false;
}

function zv_tk_unlock( $name ) {
	global $wpdb;
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name = %s", 'zv_tk_lock_' . $name ) );
}

/** The order as it is in the database right now (not this request's copy). */
function zv_tk_order_fresh( $id ) {
	wp_cache_delete( (int) $id, 'post_meta' );
	return zv_tk_order( $id );
}

/** Orders of an event with one of these statuses. */
function zv_tk_orders( $event_id, $status = array( 'paid' ), $fresh = false ) {
	if ( $fresh ) { // inside a lock: ask the database, not this request's cache
		global $wpdb;
		$in  = implode( ',', array_fill( 0, count( (array) $status ), '%s' ) );
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT e.post_id FROM {$wpdb->postmeta} e JOIN {$wpdb->postmeta} s ON s.post_id = e.post_id AND s.meta_key = 'zv_order_status' WHERE e.meta_key = 'zv_order_event' AND e.meta_value = %s AND s.meta_value IN ($in) ORDER BY e.post_id DESC", array_merge( array( (string) (int) $event_id ), array_values( (array) $status ) ) ) ); // phpcs:ignore
		return array_values( array_filter( array_map( 'zv_tk_order_fresh', $ids ) ) );
	}
	$q = array(
		'post_type'   => 'zv_order',
		'post_status' => 'any',
		'numberposts' => -1,
		'orderby'     => 'ID',
		'order'       => 'DESC',
		'meta_query'  => array(
			array( 'key' => 'zv_order_event', 'value' => (int) $event_id ),
			array( 'key' => 'zv_order_status', 'value' => (array) $status, 'compare' => 'IN' ),
		),
	);
	$out = array();
	foreach ( get_posts( $q ) as $p ) {
		$o = zv_tk_order( $p->ID );
		if ( $o ) {
			$out[] = $o;
		}
	}
	return $out;
}

/** Places taken per ticket type: paid orders only. An order that is not paid yet takes no place. */
function zv_tk_taken( $event_id, $fresh = false ) {
	$t = array();
	foreach ( zv_tk_orders( $event_id, array( 'paid' ), $fresh ) as $o ) {
		foreach ( $o['lines'] as $l ) {
			$t[ $l['t'] ] = ( $t[ $l['t'] ] ?? 0 ) + (int) $l['qty'];
		}
	}
	return $t;
}

/** Places left per ticket type (0 or more). */
function zv_tk_left( $event_id, $cfg = null, $fresh = false ) {
	$cfg   = $cfg ?: zv_tk_cfg( $event_id );
	$taken = zv_tk_taken( $event_id, $fresh );
	$left  = array();
	foreach ( $cfg['types'] as $ty ) {
		$left[ $ty['id'] ] = max( 0, (int) $ty['places'] - ( $taken[ $ty['id'] ] ?? 0 ) );
	}
	return $left;
}

/** There are still places for every ticket of this (not yet paid) order. */
function zv_tk_fits( $o, $fresh = false ) {
	$left = zv_tk_left( $o['event'], null, $fresh );
	foreach ( $o['lines'] as $l ) {
		if ( (int) $l['qty'] > ( $left[ $l['t'] ] ?? 0 ) ) {
			return false;
		}
	}
	return true;
}

/** Sales of a ticket type are still open (by the "Sales close" rule). */
function zv_tk_type_open( $ty, $e ) {
	$start = zv_event_times( $e )[0];
	if ( ! $start ) {
		return true;
	}
	$close = array( 'after30' => $start + 30 * MINUTE_IN_SECONDS, 'start' => $start, 'day' => $start - DAY_IN_SECONDS )[ $ty['close'] ?? 'after30' ] ?? $start;
	return time() < $close;
}

/** The ticket card's state: on sale, few left, fully booked, closed. Plus places left per type. */
function zv_tk_state( $event_id ) {
	$e    = zv_event( $event_id );
	$cfg  = zv_tk_cfg( $event_id );
	$left = zv_tk_left( $event_id, $cfg );
	$open = array_filter( $cfg['types'], fn( $ty ) => zv_tk_type_open( $ty, $e ) );
	$sum  = array_sum( array_map( fn( $ty ) => $left[ $ty['id'] ] ?? 0, $open ) );
	$all  = array_sum( array_map( fn( $ty ) => (int) $ty['places'], $cfg['types'] ) );
	if ( $cfg['cancelled'] ) {
		$st = 'cancelled';
	} elseif ( ! $open ) {
		$st = 'closed';
	} elseif ( $sum < 1 ) {
		$st = 'full';
	} else {
		$st = 'open';
	}
	return array( 'state' => $st, 'left' => $left, 'left_total' => $sum, 'places' => $all, 'cfg' => $cfg, 'e' => $e );
}

/** Next order number: ZV-1001, ZV-1002… */
function zv_tk_next_number() {
	$lock = zv_tk_lock( 'seq', 5 );
	wp_cache_delete( 'zv_tk_seq', 'options' );
	$n = (int) get_option( 'zv_tk_seq', 1000 ) + 1;
	update_option( 'zv_tk_seq', $n, false );
	if ( $lock ) {
		zv_tk_unlock( 'seq' );
	}
	return 'ZV-' . $n;
}

function zv_tk_new_order( $event_id, $lines, $code, $discount, $lang ) {
	$cfg   = zv_tk_cfg( $event_id );
	$sub   = array_sum( array_map( fn( $l ) => $l['unit'] * $l['qty'], $lines ) );
	$total = max( 0, $sub - $discount );
	$id    = wp_insert_post( array( 'post_type' => 'zv_order', 'post_status' => 'publish', 'post_title' => zv_tk_next_number() ) );
	if ( ! $id || is_wp_error( $id ) ) {
		return null;
	}
	$o = array(
		'id'         => $id,
		'event'      => (int) $event_id,
		'status'     => 'held',
		'token'      => wp_generate_password( 24, false ),
		'lines'      => $lines,
		'code'       => $code,
		'discount'   => min( $discount, $sub ),
		'subtotal'   => $sub,
		'total'      => $total,
		'iva_rate'   => (int) $cfg['iva'],
		'buyer'      => array( 'first' => '', 'last' => '', 'email' => '', 'phone' => '' ),
		'guests'     => array(),
		'news'       => false,
		'answer'     => '',
		'lang'       => 'es' === $lang ? 'es' : 'en',
		'created'    => time(),
		'held_until' => time() + ZV_TK_HOLD,
		'paid_at'    => 0,
		'method'     => '',
		'session'    => '',
		'pi'         => '',
		'invoice'    => '',
		'reminded'   => false,
		'by_team'    => false,
		'log'        => array(),
	);
	zv_tk_save_order( $o );
	return zv_tk_order( $id );
}

function zv_tk_log( &$o, $text ) {
	$o['log'][] = array( time(), $text );
}

/** The guest's private link to their order (details step, then confirmation). */
function zv_tk_link( $o, $args = array() ) {
	$url = zv_tk_url( get_permalink( $o['event'] ), $o['lang'] );
	return add_query_arg( array_merge( array( 'order' => $o['id'], 'k' => $o['token'] ), $args ), $url );
}

/** The order the page was opened for (?order=…&k=…), or null. */
function zv_tk_request_order() {
	$id = absint( $_GET['order'] ?? 0 ); // phpcs:ignore
	$k  = sanitize_text_field( wp_unslash( $_GET['k'] ?? '' ) ); // phpcs:ignore
	$o  = $id ? zv_tk_order( $id ) : null;
	return ( $o && $k && hash_equals( $o['token'], $k ) && (int) $o['event'] === get_queried_object_id() ) ? $o : null;
}

/** Ticket numbers: ZV-1042-1, ZV-1042-2… with the guest names (empty = "Guest of …"). */
function zv_tk_make_guests( $o, $names ) {
	$out = array();
	$i   = 0;
	foreach ( $o['lines'] as $l ) {
		for ( $q = 0; $q < (int) $l['qty']; $q++ ) {
			$name  = trim( (string) ( $names[ $i ] ?? '' ) );
			$out[] = array( 'n' => $o['number'] . '-' . ( $i + 1 ), 't' => $l['t'], 'tname' => $l['name'], 'name' => $name, 'in' => 0 );
			$i++;
		}
	}
	return $out;
}

function zv_tk_guest_name( $g, $o ) {
	if ( '' !== $g['name'] ) {
		return $g['name'];
	}
	return zv_tk__( 'Guest of {name}', $o['lang'], array( 'name' => trim( $o['buyer']['first'] . ' ' . $o['buyer']['last'] ) ) );
}

/** Secret part of a ticket's QR code, so ticket numbers cannot be guessed. */
function zv_tk_ticket_code( $n ) {
	return $n . '.' . substr( hash_hmac( 'sha256', $n, wp_salt( 'auth' ) . 'zv-ticket' ), 0, 10 );
}

/** What the QR code opens: the check-in screen for the team. */
function zv_tk_checkin_url( $n ) {
	return add_query_arg( 'zvci', zv_tk_ticket_code( $n ), home_url( '/' ) );
}

/* ---------------------------------------------------------------- codes */

/** Event codes: code, type (amount|percent|free), value (cents or %), event (0 = all), partner, max, ends (Y-m-d), used, on. */
function zv_tk_codes() {
	$c = get_option( 'zv_tk_codes', array() );
	return is_array( $c ) ? $c : array();
}

/** A code for this event, or WP_Error with a message for the guest. */
function zv_tk_find_code( $code, $event_id, $lang = null, $except = 0 ) {
	$code = strtoupper( preg_replace( '/\s+/', '', (string) $code ) );
	foreach ( zv_tk_codes() as $i => $c ) {
		if ( strtoupper( $c['code'] ) !== $code ) {
			continue;
		}
		// "Most uses": paid orders, plus orders that are at the payment page right now ($except: the guest's own order).
		if ( empty( $c['on'] ) || ( $c['ends'] && wp_date( 'Y-m-d' ) > $c['ends'] ) || ( (int) $c['max'] > 0 && (int) $c['used'] + zv_tk_code_held( $code, $except ) >= (int) $c['max'] ) ) {
			return new WP_Error( 'ended', zv_tk__( 'This code has ended.', $lang ?: zv_lang() ) );
		}
		if ( (int) $c['event'] && (int) $c['event'] !== (int) $event_id ) {
			return new WP_Error( 'other', zv_tk__( 'This code is for another event.', $lang ?: zv_lang() ) );
		}
		$c['index'] = $i;
		return $c;
	}
	return new WP_Error( 'none', zv_tk__( 'We could not find this code.', $lang ?: zv_lang() ) );
}

/**
 * Orders with this code that are at the payment page right now (not paid yet, time not run out).
 * An order that only picked tickets does not count: a guest who goes back to choose again would lock themselves out.
 */
function zv_tk_code_held( $code, $except = 0 ) {
	global $wpdb;
	$n   = 0;
	$ids = $wpdb->get_col( $wpdb->prepare( "SELECT c.post_id FROM {$wpdb->postmeta} c JOIN {$wpdb->postmeta} s ON s.post_id = c.post_id AND s.meta_key = 'zv_order_status' AND s.meta_value = 'held' WHERE c.meta_key = 'zv_order_code' AND c.meta_value = %s", strtoupper( (string) $code ) ) );
	foreach ( $ids as $id ) {
		$o = (int) $id === (int) $except ? null : zv_tk_order_fresh( $id );
		$n += $o && $o['session'] && (int) $o['held_until'] > time() ? 1 : 0;
	}
	return $n;
}

function zv_tk_code_off( $c, $subtotal ) {
	if ( 'free' === $c['type'] ) {
		return $subtotal;
	}
	if ( 'percent' === $c['type'] ) {
		return (int) min( $subtotal, round( $subtotal * min( 100, (int) $c['value'] ) / 100 ) );
	}
	return (int) min( $subtotal, (int) $c['value'] );
}

function zv_tk_code_label( $c, $lang ) {
	if ( 'free' === $c['type'] ) {
		return zv_tk__( 'Free ticket', $lang );
	}
	return 'percent' === $c['type'] ? zv_tk__( '{n}% off', $lang, array( 'n' => (int) $c['value'] ) ) : zv_tk__( '{n} off', $lang, array( 'n' => zv_tk_money( (int) $c['value'], $lang, true ) ) );
}

function zv_tk_code_used( $code, $delta = 1 ) {
	wp_cache_delete( 'zv_tk_codes', 'options' );
	$all = zv_tk_codes();
	foreach ( $all as $i => $c ) {
		if ( strtoupper( $c['code'] ) === strtoupper( (string) $code ) ) {
			$all[ $i ]['used'] = max( 0, (int) $c['used'] + $delta );
			update_option( 'zv_tk_codes', $all, false );
			return;
		}
	}
}

/* --------------------------------------------------------------- Stripe */

/**
 * One call to Stripe's API. Tests can answer instead of Stripe with the
 * zv_tk_stripe_pre filter (return an array or WP_Error).
 */
function zv_tk_stripe( $method, $path, $params = array() ) {
	$pre = apply_filters( 'zv_tk_stripe_pre', null, $method, $path, $params );
	if ( null !== $pre ) {
		return $pre;
	}
	if ( ! zv_tk_ready() ) {
		return new WP_Error( 'stripe', 'Stripe is not set up.' );
	}
	$url  = 'https://api.stripe.com/v1/' . ltrim( $path, '/' );
	$args = array(
		'timeout' => 25,
		'headers' => array( 'Authorization' => 'Bearer ' . zv_tk_pay()['sk'], 'Stripe-Version' => '2024-06-20' ),
	);
	if ( 'GET' === $method ) {
		$r = wp_remote_get( $params ? $url . '?' . http_build_query( $params ) : $url, $args );
	} else {
		$args['body'] = http_build_query( $params );
		$r            = wp_remote_post( $url, $args );
	}
	if ( is_wp_error( $r ) ) {
		return $r;
	}
	$data = json_decode( (string) wp_remote_retrieve_body( $r ), true );
	if ( wp_remote_retrieve_response_code( $r ) >= 400 || ! is_array( $data ) ) {
		return new WP_Error( 'stripe', (string) ( $data['error']['message'] ?? 'Stripe did not answer.' ) );
	}
	return $data;
}

/** A Stripe Checkout page for a held order. Returns its URL or WP_Error. */
function zv_tk_checkout( &$o ) {
	$post  = get_post( $o['event'] );
	$e     = zv_event( $o['event'] );
	$what  = implode( ', ', array_map( fn( $l ) => $l['qty'] . ' × ' . $l['name'], $o['lines'] ) );
	$when  = zv_tk_in( $o['lang'], fn() => zv_event_when( $e, true ) ); // the date in the guest's language
	$exp   = time() + ZV_TK_HOLD + MINUTE_IN_SECONDS; // a minute more than Stripe's shortest
	$s     = zv_tk_stripe( 'POST', 'checkout/sessions', array(
		'mode'                => 'payment',
		'customer_email'      => $o['buyer']['email'],
		'locale'              => 'es' === $o['lang'] ? 'es' : 'en',
		'client_reference_id' => $o['id'],
		'expires_at'          => $exp,
		'success_url'         => zv_tk_link( $o ) . '&paid={CHECKOUT_SESSION_ID}',
		'cancel_url'          => zv_tk_link( $o ),
		'line_items'          => array( array(
			'quantity'   => 1,
			'price_data' => array(
				'currency'     => 'eur',
				'unit_amount'  => (int) $o['total'],
				'product_data' => array( 'name' => zv_event_name( $post ), 'description' => $what . ' · ' . $when . ( $o['code'] ? ' · ' . $o['code'] : '' ) ),
			),
		) ),
		'metadata'            => array( 'order' => $o['id'], 'number' => $o['number'] ),
		'payment_intent_data' => array( 'description' => $o['number'] . ' · ' . zv_event_name( $post ), 'metadata' => array( 'order' => $o['id'], 'number' => $o['number'] ) ),
	) );
	if ( is_wp_error( $s ) ) {
		return $s;
	}
	$o['session']    = (string) $s['id'];
	$o['held_until'] = max( (int) $o['held_until'], $exp );
	zv_tk_log( $o, 'Sent to Stripe to pay' );
	zv_tk_save_order( $o );
	return (string) $s['url'];
}

/**
 * Close the payment page this order opened before, so the guest cannot pay the same booking
 * twice from an old tab. True when that page turns out to be paid already: the order is then
 * settled here and no new payment page is needed.
 */
function zv_tk_close_session( $o ) {
	if ( ! $o['session'] ) {
		return false;
	}
	$x = zv_tk_stripe( 'POST', 'checkout/sessions/' . rawurlencode( $o['session'] ) . '/expire' );
	if ( ! is_wp_error( $x ) ) {
		return false;
	}
	$s = zv_tk_stripe( 'GET', 'checkout/sessions/' . rawurlencode( $o['session'] ) ); // Stripe will not close a page that is paid
	if ( is_wp_error( $s ) || 'paid' !== ( $s['payment_status'] ?? '' ) ) {
		return false;
	}
	$p = zv_tk_sync_session( $o['session'] );
	return ! is_wp_error( $p ) && $p && in_array( $p['status'], array( 'paid', 'refunded' ), true );
}

/**
 * Ask Stripe about a checkout and settle the order. Safe to call many times and from two
 * requests at once (Stripe's webhook and the guest's return): one waits for the other.
 */
function zv_tk_sync_session( $session_id ) {
	$s = zv_tk_stripe( 'GET', 'checkout/sessions/' . rawurlencode( $session_id ), array( 'expand' => array( 'payment_intent.latest_charge' ) ) );
	if ( is_wp_error( $s ) ) {
		return $s;
	}
	$id = (int) ( $s['metadata']['order'] ?? 0 );
	$o  = zv_tk_order( $id );
	if ( ! $o ) {
		return new WP_Error( 'order', 'No order for this payment.' );
	}
	if ( 'paid' === ( $s['payment_status'] ?? '' ) ) {
		$pi     = $s['payment_intent'] ?? array();
		$ch     = is_array( $pi ) ? ( $pi['latest_charge'] ?? array() ) : array();
		$pm     = is_array( $ch ) ? ( $ch['payment_method_details'] ?? array() ) : array();
		$wallet = $pm['card']['wallet']['type'] ?? '';
		$method = array( 'apple_pay' => 'Apple Pay', 'google_pay' => 'Google Pay', 'link' => 'Link' )[ $wallet ] ?? ( 'card' === ( $pm['type'] ?? 'card' ) ? 'Card' : ucfirst( str_replace( '_', ' ', (string) $pm['type'] ) ) );
		if ( 'Card' === $method && ! empty( $pm['card']['brand'] ) ) {
			$method = ucfirst( $pm['card']['brand'] ) . ' ···· ' . ( $pm['card']['last4'] ?? '' );
		}
		$pi_id = is_array( $pi ) ? (string) ( $pi['id'] ?? '' ) : (string) $pi;
		if ( ! zv_tk_lock( 'pay' ) ) {
			return new WP_Error( 'busy', 'Another payment is being confirmed. Please try again.' ); // Stripe tries again; the guest's page refreshes
		}
		$o    = zv_tk_order_fresh( $id );
		$paid = null;
		if ( in_array( $o['status'], array( 'paid', 'refunded' ), true ) ) {
			if ( $pi_id && $pi_id !== (string) $o['pi'] && ! in_array( $pi_id, array_merge( (array) ( $o['extra'] ?? array() ), (array) ( $o['extra_failed'] ?? array() ) ), true ) ) {
				zv_tk_extra_payment( $o, $pi_id, (int) ( $s['amount_total'] ?? $o['total'] ) ); // the same booking paid again from an older payment page
			}
		} else {
			$why = zv_tk_cfg( $o['event'] )['cancelled'] ? 'cancelled' : ( zv_tk_fits( $o, true ) ? '' : 'full' );
			if ( ! $why || ! zv_tk_oversold( $o, $pi_id, $method, $why ) ) { // no place or no event any more: refunded, unless Stripe could not
				$paid = zv_tk_mark_paid( $id, $method, $pi_id, false );
			}
		}
		$f = zv_tk_order_fresh( $id ); // remember this payment page is dealt with (the guest's page asks only once)
		if ( $f && in_array( $f['status'], array( 'paid', 'refunded' ), true ) && ! in_array( (string) $session_id, (array) ( $f['settled'] ?? array() ), true ) ) {
			$f['settled'] = array_merge( (array) ( $f['settled'] ?? array() ), array( (string) $session_id ) );
			zv_tk_save_order( $f );
		}
		zv_tk_unlock( 'pay' );
		if ( $paid && 'paid' === $paid['status'] ) {
			zv_tk_paid_notify( $paid ); // emails after the lock, so the next payment does not wait for them
		}
	} elseif ( 'expired' === ( $s['status'] ?? '' ) && 'held' === $o['status'] && (string) $o['session'] === (string) $session_id ) { // an older, closed payment page does not end the order
		$o['status'] = 'expired';
		zv_tk_log( $o, 'Payment page expired' );
		zv_tk_save_order( $o );
	}
	return zv_tk_order_fresh( $id );
}

/**
 * Paid, but there is no place any more (someone paid first) or the event was cancelled in the
 * meantime. The money goes straight back and the guest gets an email. False when Stripe could
 * not refund: the booking is then kept and the team is told, so nobody pays for nothing.
 */
function zv_tk_oversold( $o, $pi, $method, $why = 'full' ) {
	$post = get_post( $o['event'] );
	$to   = zv_tk_pay()['notify'] ?: ( zv_opt( 'contact_to' ) ?: zv_opt( 'email' ) );
	$who  = trim( $o['buyer']['first'] . ' ' . $o['buyer']['last'] ) . ' · ' . $o['buyer']['email'];
	$list = 'Guest list: ' . admin_url( 'admin.php?page=zv-guests&event=' . (int) $o['event'] );
	$gone = 'cancelled' === $why;
	$when = $gone ? 'after the event was cancelled' : 'after the last places were sold';
	if ( $o['total'] > 0 ) {
		$r = $pi ? zv_tk_stripe( 'POST', 'refunds', array( 'payment_intent' => $pi, 'metadata' => array( 'order' => $o['id'] ) ) ) : new WP_Error( 'pi', 'No payment to refund.' );
		if ( is_wp_error( $r ) ) {
			zv_tk_log( $o, 'Paid ' . $when . '. The refund did not work: booking kept' . ( $gone ? '' : ', one place too many' ) );
			zv_tk_save_order( $o );
			if ( is_email( $to ) ) {
				wp_mail( $to, '[ZenVida] ' . ( $gone ? 'Paid for a cancelled event ' : 'Overbooked ' ) . $o['number'] . ': ' . zv_event_name( $post ), implode( "\n", array( 'This guest paid ' . $when . ' and the automatic refund did not work.', $gone ? 'The booking is kept. Please refund it from the guest list.' : 'The booking is kept, so the event has more guests than places. Please refund it from the guest list or make room.', '', $who, $list ) ) );
			}
			return false;
		}
	}
	$o['status']   = 'refunded';
	$o['oversold'] = true;
	$o['why']      = $why;
	$o['paid_at']  = time();
	$o['method']   = $method;
	$o['pi']       = $pi;
	zv_tk_log( $o, 'Paid ' . $when . ' · refunded by itself' . ( $o['total'] ? ' · ' . zv_tk_money( $o['total'], 'en' ) : '' ) );
	zv_tk_save_order( $o );
	zv_tk_send_refund( zv_tk_order( $o['id'] ) );
	if ( is_email( $to ) ) {
		wp_mail( $to, '[ZenVida] Refunded ' . $o['number'] . ': ' . zv_event_name( $post ), implode( "\n", array( $gone ? 'This guest paid just after the event was cancelled.' : 'This guest paid at the same moment as someone else, after the last places were sold.', 'The payment was refunded by itself and the guest got an email. Nothing to do.', '', $who, $list ) ) );
	}
	return true;
}

/**
 * A booking that is already paid was paid a second time (an older payment page was still
 * open in another tab). The second payment goes straight back; the tickets stay as they are.
 */
function zv_tk_extra_payment( $o, $pi, $amount ) {
	$post = get_post( $o['event'] );
	$to   = zv_tk_pay()['notify'] ?: ( zv_opt( 'contact_to' ) ?: zv_opt( 'email' ) );
	$who  = trim( $o['buyer']['first'] . ' ' . $o['buyer']['last'] ) . ' · ' . $o['buyer']['email'];
	$r    = zv_tk_stripe( 'POST', 'refunds', array( 'payment_intent' => $pi, 'metadata' => array( 'order' => $o['id'], 'why' => 'paid twice' ) ) );
	$ok   = ! is_wp_error( $r );
	$key  = $ok ? 'extra' : 'extra_failed';
	$o[ $key ] = array_merge( (array) ( $o[ $key ] ?? array() ), array( $pi ) );
	zv_tk_log( $o, 'Paid a second time · ' . zv_tk_money( $amount, 'en' ) . ( $ok ? ' · refunded by itself' : ' · the refund did not work, refund it in Stripe' ) );
	zv_tk_save_order( $o );
	if ( is_email( $to ) ) {
		wp_mail( $to, '[ZenVida] Paid twice ' . $o['number'] . ': ' . zv_event_name( $post ), implode( "\n", array( 'This guest paid the same booking a second time (' . zv_tk_money( $amount, 'en' ) . ').', $ok ? 'The second payment was refunded by itself and the guest got an email. Nothing to do.' : 'The automatic refund did not work. Please refund the second payment in Stripe: ' . $pi, '', $who, 'Guest list: ' . admin_url( 'admin.php?page=zv-guests&event=' . (int) $o['event'] ) ) ) );
	}
	if ( $ok ) {
		zv_tk_in( $o['lang'], function () use ( $o, $post, $amount ) {
			zv_tk_send_message( $o, zv__( 'Refund: {event}', array( 'event' => zv_tr( zv_event_name( $post ) ) ) ), zv__( 'We received a second payment of {amount} for this booking and refunded it in full. Banks usually take 5 to 10 days to show it. Your tickets stay valid.', array( 'amount' => zv_tk_money( $amount, $o['lang'] ) ) ) );
		} );
	}
}

/** The order is paid: tickets, invoice number, code use. Runs once per order. $notify false: call zv_tk_paid_notify() yourself. */
function zv_tk_mark_paid( $id, $method, $pi = '', $notify = true ) {
	$o = zv_tk_order_fresh( $id );
	if ( ! $o || in_array( $o['status'], array( 'paid', 'refunded' ), true ) ) {
		return $o;
	}
	$o['status']  = 'paid';
	$o['paid_at'] = time();
	$o['method']  = $method;
	$o['pi']      = $pi;
	if ( ! $o['guests'] ) {
		$o['guests'] = zv_tk_make_guests( $o, array() );
	}
	if ( $o['total'] > 0 ) {
		$o['invoice'] = zv_tk_invoice_number();
	}
	zv_tk_log( $o, 'Paid' . ( $method ? ' · ' . $method : '' ) );
	zv_tk_save_order( $o );
	if ( $o['code'] ) {
		zv_tk_code_used( $o['code'] );
	}
	$o = zv_tk_order( $id );
	if ( $notify ) {
		zv_tk_paid_notify( $o );
	}
	return $o;
}

/** Tickets email with the invoice, a note to the team, Mailchimp. */
function zv_tk_paid_notify( $o ) {
	zv_tk_send_tickets( $o );
	zv_tk_notify_team( $o );
	zv_tk_mailchimp( $o );
}

/** Invoice numbers per year: 2027-0001… (simplified invoices, "factura simplificada"). */
function zv_tk_invoice_number() {
	$y = wp_date( 'Y' );
	$lock = zv_tk_lock( 'seq', 5 );
	wp_cache_delete( 'zv_tk_invoice_seq', 'options' );
	$seq = (array) get_option( 'zv_tk_invoice_seq', array() );
	$n   = (int) ( $seq[ $y ] ?? 0 ) + 1;
	$seq[ $y ] = $n;
	update_option( 'zv_tk_invoice_seq', $seq, false );
	if ( $lock ) {
		zv_tk_unlock( 'seq' );
	}
	return 'E' . $y . '-' . str_pad( (string) $n, 4, '0', STR_PAD_LEFT );
}

/** Give the money back through Stripe (all of it). $notify: email the guest about the refund. */
function zv_tk_refund( $id, $notify = true ) {
	$o = zv_tk_order( $id );
	if ( ! $o || 'paid' !== $o['status'] ) {
		return new WP_Error( 'state', 'Only paid orders can be refunded.' );
	}
	if ( $o['total'] > 0 ) {
		if ( ! $o['pi'] ) {
			return new WP_Error( 'pi', 'This order has no Stripe payment to refund.' );
		}
		$r = zv_tk_stripe( 'POST', 'refunds', array( 'payment_intent' => $o['pi'], 'metadata' => array( 'order' => $o['id'] ) ) );
		if ( is_wp_error( $r ) ) {
			return $r;
		}
	}
	$o['status'] = 'refunded';
	zv_tk_log( $o, 'Refunded' . ( $o['total'] ? ' · ' . zv_tk_money( $o['total'], 'en' ) : '' ) );
	zv_tk_save_order( $o );
	if ( $o['code'] ) {
		zv_tk_code_used( $o['code'], -1 );
	}
	if ( $notify ) {
		zv_tk_send_refund( zv_tk_order( $id ) );
	}
	return true;
}

/** The paid order that belongs to a Stripe payment (pi_…), or null. */
function zv_tk_order_by_pi( $pi ) {
	global $wpdb;
	if ( ! preg_match( '/^pi_[A-Za-z0-9]+$/', (string) $pi ) ) {
		return null;
	}
	$ids = $wpdb->get_col( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = 'zv_order' AND meta_value LIKE %s LIMIT 5", '%' . $wpdb->esc_like( '"' . $pi . '"' ) . '%' ) );
	foreach ( (array) $ids as $id ) {
		$o = zv_tk_order( $id );
		if ( $o && (string) $o['pi'] === (string) $pi ) {
			return $o;
		}
	}
	return null;
}

/**
 * Stripe says money went back on a payment (charge.refunded).
 *
 * Refunds the site makes itself (the Refund button, a cancelled event, a payment that came too
 * late or twice) arrive here too and change nothing: they carry the site's mark and the site has
 * already done its part. A refund made in Stripe itself:
 * - all of the money: the booking becomes "refunded", its places are free again, the discount
 *   code gets its use back and the guest receives the refund email;
 * - a part of the money: the booking and its places stay, and the guest list shows the amount.
 */
function zv_tk_stripe_refunded( array $ch ) {
	$pi = (string) ( $ch['payment_intent'] ?? '' );
	$o  = zv_tk_order( (int) ( $ch['metadata']['order'] ?? 0 ) );
	if ( ! $o || (string) $o['pi'] !== $pi ) { // a second payment of the same booking, or a payment without the mark
		$o = zv_tk_order_by_pi( $pi );
	}
	if ( ! $o || 'paid' !== $o['status'] ) {
		return true; // not a ticket of this site, or already refunded
	}
	$list = zv_tk_stripe( 'GET', 'refunds', array( 'payment_intent' => $pi, 'limit' => 50 ) );
	if ( is_wp_error( $list ) ) {
		return $list;
	}
	$back  = 0;
	$other = false; // a refund that was not made by this site
	foreach ( (array) ( $list['data'] ?? array() ) as $r ) {
		if ( in_array( (string) ( $r['status'] ?? '' ), array( 'failed', 'canceled' ), true ) ) {
			continue;
		}
		$back += (int) ( $r['amount'] ?? 0 );
		$other = $other || empty( $r['metadata']['order'] );
	}
	if ( ! $other || $back <= 0 ) {
		return true;
	}
	if ( ! zv_tk_lock( 'pay' ) ) {
		return new WP_Error( 'busy', 'Busy, try again.' );
	}
	$o = zv_tk_order_fresh( $o['id'] );
	if ( ! $o || 'paid' !== $o['status'] ) {
		zv_tk_unlock( 'pay' );
		return true;
	}
	$paid = max( (int) $o['total'], (int) ( $ch['amount'] ?? 0 ) );
	if ( ! empty( $ch['refunded'] ) || $back >= $paid ) {
		$o['status']     = 'refunded';
		$o['refund_via'] = 'stripe';
		unset( $o['part_refunded'] );
		zv_tk_log( $o, 'Refunded in Stripe · ' . zv_tk_money( $back, 'en' ) );
		zv_tk_save_order( $o );
		zv_tk_unlock( 'pay' );
		if ( $o['code'] ) {
			zv_tk_code_used( $o['code'], -1 );
		}
		zv_tk_send_refund( zv_tk_order( $o['id'] ) );
		return true;
	}
	if ( (int) ( $o['part_refunded'] ?? 0 ) !== $back ) {
		$o['part_refunded'] = $back;
		zv_tk_log( $o, 'Part refunded in Stripe · ' . zv_tk_money( $back, 'en' ) . ' of ' . zv_tk_money( $paid, 'en' ) . ' · the booking stays' );
		zv_tk_save_order( $o );
	}
	zv_tk_unlock( 'pay' );
	return true;
}

/* ------------------------------------------------------- Stripe webhook */

add_action( 'rest_api_init', function () {
	register_rest_route( 'zv/v1', '/stripe', array(
		'methods'             => 'POST',
		'permission_callback' => '__return_true', // checked by Stripe's signature
		'callback'            => 'zv_tk_webhook',
	) );
	register_rest_route( 'zv/v1', '/tk-code', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'callback'            => function ( WP_REST_Request $r ) {
			$lang = 'es' === $r['lang'] ? 'es' : 'en';
			$c    = zv_tk_find_code( (string) $r['code'], (int) $r['event'], $lang );
			if ( is_wp_error( $c ) ) {
				return array( 'ok' => false, 'message' => $c->get_error_message() );
			}
			return array( 'ok' => true, 'code' => strtoupper( $c['code'] ), 'type' => $c['type'], 'value' => (int) $c['value'], 'label' => zv_tk_code_label( $c, $lang ) );
		},
	) );
} );

function zv_tk_webhook( WP_REST_Request $req ) {
	$secret = (string) zv_tk_pay()['whsec'];
	$body   = $req->get_body();
	$sig    = (string) $req->get_header( 'stripe-signature' );
	$parts  = array();
	foreach ( explode( ',', $sig ) as $kv ) {
		$kv = explode( '=', $kv, 2 );
		if ( 2 === count( $kv ) ) {
			$parts[ trim( $kv[0] ) ][] = trim( $kv[1] );
		}
	}
	$t  = (int) ( $parts['t'][0] ?? 0 );
	$ok = false;
	if ( $secret && $t && abs( time() - $t ) < 600 ) {
		$want = hash_hmac( 'sha256', $t . '.' . $body, $secret );
		foreach ( $parts['v1'] ?? array() as $v ) {
			$ok = $ok || hash_equals( $want, $v );
		}
	}
	if ( ! $ok ) {
		return new WP_REST_Response( array( 'error' => 'bad signature' ), 400 );
	}
	$ev   = json_decode( $body, true );
	$type = (string) ( $ev['type'] ?? '' );
	$obj  = $ev['data']['object'] ?? array();
	if ( in_array( $type, array( 'checkout.session.completed', 'checkout.session.async_payment_succeeded', 'checkout.session.expired' ), true ) && ! empty( $obj['id'] ) && ! empty( $obj['metadata']['order'] ) ) { // only our ticket payments
		$r = zv_tk_sync_session( (string) $obj['id'] );
		if ( is_wp_error( $r ) && 'order' !== $r->get_error_code() ) {
			return new WP_REST_Response( array( 'error' => $r->get_error_message() ), 500 ); // Stripe tries again later
		}
	}
	if ( 'charge.refunded' === $type && ! empty( $obj['payment_intent'] ) ) {
		$r = zv_tk_stripe_refunded( $obj );
		if ( is_wp_error( $r ) ) {
			return new WP_REST_Response( array( 'error' => $r->get_error_message() ), 500 ); // Stripe tries again later
		}
	}
	return array( 'received' => true );
}

/* ------------------------------------------------- guest steps (forms) */

/** Back to the event page with a message for the guest. */
function zv_tk_back( $event_id, $msg, $lang, $order = null ) {
	if ( $order ) { // the details step: the message waits on the order itself, for this guest only
		$o = zv_tk_order_fresh( $order['id'] );
		if ( $o ) {
			$o['flash'] = $msg;
			zv_tk_save_order( $o );
		}
		wp_safe_redirect( zv_tk_link( $order ) . '#details' );
		exit;
	}
	set_transient( 'zv_tk_msg_' . md5( zv_tk_ip() ), $msg, 120 );
	wp_safe_redirect( zv_tk_url( get_permalink( $event_id ), $lang ) . '#book' );
	exit;
}

function zv_tk_ip() {
	return (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ); // phpcs:ignore
}

/** A message left for this visitor by the last form (shown once). */
function zv_tk_flash() {
	$k = 'zv_tk_msg_' . md5( zv_tk_ip() );
	$m = get_transient( $k );
	if ( $m ) {
		delete_transient( $k );
	}
	return (string) $m;
}

/** Step 1: the ticket card. Opens an order and the details step. No place is taken yet. */
function zv_tk_post_hold() {
	$in       = wp_unslash( $_POST ); // phpcs:ignore -- public form, checked below
	$event_id = absint( $in['event'] ?? 0 );
	$lang     = 'es' === ( $in['lang'] ?? '' ) ? 'es' : 'en';
	if ( ! $event_id || 'zv_event' !== get_post_type( $event_id ) || ! zv_tk_selling( $event_id ) ) {
		wp_safe_redirect( home_url( '/' ) );
		exit;
	}
	$rate = 'zv_tk_rate_' . md5( zv_tk_ip() );
	$n    = (int) get_transient( $rate );
	if ( $n > 30 ) {
		zv_tk_back( $event_id, zv_tk__( 'Too many tries. Please wait a few minutes.', $lang ), $lang );
	}
	set_transient( $rate, $n + 1, HOUR_IN_SECONDS );

	$st    = zv_tk_state( $event_id );
	$cfg   = $st['cfg'];
	$qty   = (array) ( $in['qty'] ?? array() );
	$lines = array();
	$count = 0;
	foreach ( $cfg['types'] as $ty ) {
		$q = max( 0, min( 50, (int) ( $qty[ $ty['id'] ] ?? 0 ) ) );
		if ( ! $q ) {
			continue;
		}
		if ( ! zv_tk_type_open( $ty, $st['e'] ) || $q > ( $st['left'][ $ty['id'] ] ?? 0 ) ) {
			zv_tk_back( $event_id, zv_tk__( 'Sorry, there are not enough places left for {name}.', $lang, array( 'name' => $ty['name'] ) ), $lang );
		}
		$lines[] = array( 't' => $ty['id'], 'name' => $ty['name'], 'qty' => $q, 'unit' => (int) $ty['price'] );
		$count  += $q;
	}
	if ( ! $count ) {
		zv_tk_back( $event_id, zv_tk__( 'Choose at least one ticket.', $lang ), $lang );
	}
	if ( $count > (int) $cfg['max'] ) {
		zv_tk_back( $event_id, zv_tk__( 'You can book up to {n} tickets at a time.', $lang, array( 'n' => (int) $cfg['max'] ) ), $lang );
	}
	$code = strtoupper( trim( sanitize_text_field( (string) ( $in['code'] ?? '' ) ) ) );
	$off  = 0;
	if ( '' !== $code ) {
		$c = zv_tk_find_code( $code, $event_id, $lang );
		if ( is_wp_error( $c ) ) {
			zv_tk_back( $event_id, $c->get_error_message(), $lang );
		}
		$off = zv_tk_code_off( $c, array_sum( array_map( fn( $l ) => $l['unit'] * $l['qty'], $lines ) ) );
	}
	$o = zv_tk_new_order( $event_id, $lines, $code, $off, $lang );
	if ( ! $o ) {
		zv_tk_back( $event_id, zv_tk__( 'Something went wrong. Please try again.', $lang ), $lang );
	}
	wp_safe_redirect( zv_tk_link( $o ) . '#top' );
	exit;
}
add_action( 'admin_post_nopriv_zv_tk_hold', 'zv_tk_post_hold' );
add_action( 'admin_post_zv_tk_hold', 'zv_tk_post_hold' );

/** Step 2: the details form. Saves the guest's details and opens Stripe (or ends here when free). */
function zv_tk_post_pay() {
	$in = wp_unslash( $_POST ); // phpcs:ignore
	$o  = zv_tk_order( absint( $in['order'] ?? 0 ) );
	if ( ! $o || ! hash_equals( $o['token'], (string) ( $in['k'] ?? '' ) ) ) {
		wp_safe_redirect( home_url( '/' ) );
		exit;
	}
	$lang = $o['lang'];
	if ( 'paid' === $o['status'] ) {
		wp_safe_redirect( zv_tk_link( $o ) );
		exit;
	}
	if ( 'held' !== $o['status'] || (int) $o['held_until'] < time() ) {
		zv_tk_back( $o['event'], zv_tk__( 'Your time to book ran out. Please choose your tickets again.', $lang ), $lang );
	}
	$cfg = zv_tk_cfg( $o['event'] );
	if ( $cfg['cancelled'] ) { // cancelled while the guest was filling in the form
		$o['status'] = 'expired';
		zv_tk_log( $o, 'The event was cancelled before paying' );
		zv_tk_save_order( $o );
		zv_tk_back( $o['event'], zv_tk__( 'This event is cancelled.', $lang ), $lang );
	}
	if ( ! zv_tk_fits( $o ) ) { // someone else paid for these places in the meantime
		$o['status'] = 'expired';
		zv_tk_log( $o, 'The places were sold to someone else before paying' );
		zv_tk_save_order( $o );
		zv_tk_back( $o['event'], zv_tk__( 'Sorry, the last places were just booked by someone else. Please choose your tickets again.', $lang ), $lang );
	}
	$first = trim( sanitize_text_field( (string) ( $in['first'] ?? '' ) ) );
	$last  = trim( sanitize_text_field( (string) ( $in['last'] ?? '' ) ) );
	$raw   = trim( sanitize_text_field( (string) ( $in['email'] ?? '' ) ) );
	$email = sanitize_email( $raw );
	$cc    = trim( preg_replace( '/[^\d+]/', '', (string) ( $in['cc'] ?? '' ) ) );
	$local = trim( preg_replace( '/[^\d+ ]/', '', (string) ( $in['phone'] ?? '' ) ) );
	$phone = trim( $cc . ' ' . $local );
	$names = array( $first . ' ' . $last );
	foreach ( (array) ( $in['names'] ?? array() ) as $nm ) {
		$names[] = trim( sanitize_text_field( (string) $nm ) );
	}
	$bad = '';
	if ( '' === $first ) {
		$bad = 'first';
	} elseif ( '' === $last ) {
		$bad = 'last';
	} elseif ( ! is_email( $email ) ) {
		$bad = 'email';
	} elseif ( $cfg['ask_wa'] && strlen( preg_replace( '/\D/', '', $local ) ) < 6 ) {
		$bad = 'phone';
	} elseif ( empty( $in['terms'] ) ) {
		$bad = 'terms';
	}
	// What the guest typed is kept on the order, so the form comes back filled in (after a mistake, or after leaving Stripe without paying).
	$o['buyer']  = array( 'first' => $first, 'last' => $last, 'email' => is_email( $email ) ? $email : '', 'phone' => $cfg['ask_wa'] ? $phone : '' );
	$o['news']   = ! empty( $in['news'] );
	$o['answer'] = $cfg['question'] ? trim( sanitize_text_field( (string) ( $in['answer'] ?? '' ) ) ) : '';
	$o['form']   = array( 'email' => $raw, 'cc' => $cc, 'phone' => $local, 'names' => array_slice( $names, 1 ), 'terms' => ! empty( $in['terms'] ), 'bad' => $bad );
	if ( $bad ) {
		zv_tk_save_order( $o );
		$msg = array(
			'first' => 'Please add your first name.',
			'last'  => 'Please add your last name.',
			'email' => 'Please check your email address.',
			'phone' => 'Please add a phone number with at least 6 digits.',
			'terms' => 'Please tick the box to agree to the booking terms.',
		)[ $bad ];
		zv_tk_back( $o['event'], zv_tk__( $msg, $lang ), $lang, $o );
	}
	$o['guests'] = zv_tk_make_guests( $o, $names );
	zv_tk_log( $o, 'Details filled in' );
	zv_tk_save_order( $o );

	// A code with a limit: two guests who reach this step together are checked one after the other.
	$coded = $o['code'] && zv_tk_lock( 'code', 8 );
	if ( $o['code'] && is_wp_error( zv_tk_find_code( $o['code'], $o['event'], $lang, $o['id'] ) ) ) { // used up or switched off since step 1
		if ( $coded ) {
			zv_tk_unlock( 'code' );
		}
		$o['status'] = 'expired';
		zv_tk_log( $o, 'The code ' . $o['code'] . ' stopped working before paying' );
		zv_tk_save_order( $o );
		zv_tk_back( $o['event'], zv_tk__( 'The code {code} no longer works. Please choose your tickets again.', $lang, array( 'code' => $o['code'] ) ), $lang );
	}
	$done = function () use ( $coded ) {
		if ( $coded ) {
			zv_tk_unlock( 'code' );
		}
	};

	if ( (int) $o['total'] <= 0 ) { // free: no payment page
		if ( ! zv_tk_lock( 'pay' ) ) {
			$done();
			zv_tk_back( $o['event'], zv_tk__( 'Something went wrong. Please try again.', $lang ), $lang, $o );
		}
		$f    = zv_tk_order_fresh( $o['id'] );
		$full = $f && 'held' === $f['status'] && ! zv_tk_fits( $f, true );
		if ( $full ) {
			$f['status'] = 'expired';
			zv_tk_log( $f, 'The places were sold to someone else before confirming' );
			zv_tk_save_order( $f );
		}
		$paid = $full ? null : zv_tk_mark_paid( $o['id'], $o['code'] ? 'Code ' . $o['code'] : 'Free', '', false );
		zv_tk_unlock( 'pay' );
		$done();
		if ( $full ) {
			zv_tk_back( $o['event'], zv_tk__( 'Sorry, the last places were just booked by someone else. Please choose your tickets again.', $lang ), $lang );
		}
		if ( $paid && 'paid' === $paid['status'] && empty( $f['paid_at'] ) ) {
			zv_tk_paid_notify( $paid );
		}
		wp_safe_redirect( zv_tk_link( $o ) . '#top' );
		exit;
	}
	if ( zv_tk_close_session( $o ) ) { // the payment page opened before was paid after all
		$done();
		wp_safe_redirect( zv_tk_link( $o ) . '#top' );
		exit;
	}
	$o   = zv_tk_order_fresh( $o['id'] );
	$url = zv_tk_checkout( $o );
	$done();
	if ( is_wp_error( $url ) ) {
		zv_tk_back( $o['event'], zv_tk__( 'We could not open the payment page. Please try again in a moment.', $lang ), $lang, $o );
	}
	wp_redirect( $url ); // phpcs:ignore -- Stripe's own page
	exit;
}
add_action( 'admin_post_nopriv_zv_tk_pay', 'zv_tk_post_pay' );
add_action( 'admin_post_zv_tk_pay', 'zv_tk_post_pay' );

/** Fully booked: leave an email for the waiting list. */
function zv_tk_post_wait() {
	$in       = wp_unslash( $_POST ); // phpcs:ignore
	$event_id = absint( $in['event'] ?? 0 );
	$lang     = 'es' === ( $in['lang'] ?? '' ) ? 'es' : 'en';
	$email    = sanitize_email( (string) ( $in['email'] ?? '' ) );
	if ( ! $event_id || 'zv_event' !== get_post_type( $event_id ) ) {
		wp_safe_redirect( home_url( '/' ) );
		exit;
	}
	if ( ! is_email( $email ) || ! empty( $in['website'] ) ) {
		zv_tk_back( $event_id, zv_tk__( 'Please enter a valid email.', $lang ), $lang );
	}
	$cfg  = zv_tk_cfg( $event_id );
	$list = (array) $cfg['waitlist'];
	if ( ! in_array( strtolower( $email ), array_map( fn( $w ) => strtolower( $w['email'] ), $list ), true ) && count( $list ) < 500 ) {
		$list[] = array( 'email' => $email, 'at' => time(), 'lang' => $lang );
	}
	$cfg['waitlist'] = $list;
	update_post_meta( $event_id, 'zv_tickets', $cfg );
	zv_tk_back( $event_id, zv_tk__( 'You are on the waiting list. We will email you if a place opens up.', $lang ), $lang );
}
add_action( 'admin_post_nopriv_zv_tk_wait', 'zv_tk_post_wait' );
add_action( 'admin_post_zv_tk_wait', 'zv_tk_post_wait' );

/* ------------------------------------------------- QR images, check-in */

add_action( 'template_redirect', function () {
	// QR image for emails: /?zv_qr=ZV-1042-1.abcdef1234
	if ( isset( $_GET['zv_qr'] ) ) { // phpcs:ignore
		$code = sanitize_text_field( wp_unslash( $_GET['zv_qr'] ) ); // phpcs:ignore
		$n    = explode( '.', $code )[0];
		if ( ! hash_equals( zv_tk_ticket_code( $n ), $code ) ) {
			status_header( 404 );
			exit;
		}
		header( 'Content-Type: image/png' );
		header( 'Cache-Control: public, max-age=31536000, immutable' );
		echo zv_qr_png( zv_tk_checkin_url( $n ), 8 ); // phpcs:ignore
		exit;
	}
	// The team scans a ticket: /?zvci=ZV-1042-1.abcdef1234
	if ( isset( $_GET['zvci'] ) ) { // phpcs:ignore
		$code = sanitize_text_field( wp_unslash( $_GET['zvci'] ) ); // phpcs:ignore
		if ( ! is_user_logged_in() ) {
			auth_redirect();
		}
		zv_tk_checkin_screen( $code );
		exit;
	}
}, 1 );

/** Find a ticket by its number: [order, guest index] or null. */
function zv_tk_find_ticket( $n ) {
	if ( ! preg_match( '/^(ZV-\d+)-(\d+)$/', $n, $m ) ) {
		return null;
	}
	$p = get_posts( array( 'post_type' => 'zv_order', 'post_status' => 'any', 'title' => $m[1], 'numberposts' => 1 ) );
	$o = $p ? zv_tk_order( $p[0]->ID ) : null;
	$i = (int) $m[2] - 1;
	return ( $o && isset( $o['guests'][ $i ] ) ) ? array( $o, $i ) : null;
}

function zv_tk_set_checkin( $order_id, $i, $on ) {
	$o = zv_tk_order( $order_id );
	if ( ! $o || ! isset( $o['guests'][ $i ] ) ) {
		return null;
	}
	$o['guests'][ $i ]['in'] = $on ? time() : 0;
	zv_tk_save_order( $o );
	return $o;
}

function zv_tk_checkin_screen( $code ) {
	$n  = explode( '.', $code )[0];
	$ok = hash_equals( zv_tk_ticket_code( $n ), $code );
	$f  = $ok ? zv_tk_find_ticket( $n ) : null;
	$st = 'bad';
	$msg = 'This QR code is not a ZenVida ticket.';
	$sub = '';
	if ( ! current_user_can( ZV_TK_CAP ) ) {
		$msg = 'Your account cannot check guests in.';
	} elseif ( $f ) {
		list( $o, $i ) = $f;
		$g    = $o['guests'][ $i ];
		$name = zv_tk_guest_name( $g, $o );
		$sub  = zv_event_name( get_post( $o['event'] ) ) . ' · ' . $g['tname'] . ' · ' . $g['n'];
		if ( 'paid' !== $o['status'] ) {
			$msg = $name . ': this ticket is ' . ( 'refunded' === $o['status'] ? 'refunded' : 'not paid' ) . '.';
		} elseif ( $g['in'] ) {
			$st  = 'again';
			$msg = $name . ' was already checked in at ' . wp_date( 'H:i', $g['in'] ) . '.';
		} else {
			zv_tk_set_checkin( $o['id'], $i, true );
			$st  = 'ok';
			$msg = $name . ' is checked in.';
		}
	}
	$colors = array( 'ok' => '#191919', 'again' => '#8a5a00', 'bad' => '#9a3b2c' );
	nocache_headers();
	header( 'Content-Type: text/html; charset=utf-8' );
	echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>Check-in · ZenVida</title>'
		. '<style>body{margin:0;font:400 17px/1.5 -apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;background:#FFFEF8;color:#191919;display:grid;place-items:center;min-height:100vh;padding:24px;box-sizing:border-box;text-align:center}'
		. '.c{max-width:420px}.i{width:88px;height:88px;border-radius:50%;display:grid;place-items:center;margin:0 auto 18px;color:#fff;font-size:44px;background:' . esc_attr( $colors[ $st ] ) . '}h1{font-size:24px;margin:0 0 6px}p{margin:0 0 22px;color:#474746}a{display:inline-block;padding:14px 22px;border-radius:999px;background:#191919;color:#fff;text-decoration:none;font-weight:600}</style></head><body><div class="c">'
		. '<div class="i" aria-hidden="true">' . ( 'ok' === $st ? '✓' : '!' ) . '</div><h1>' . esc_html( $msg ) . '</h1><p>' . esc_html( $sub ) . '</p>'
		. ( $f ? '<a href="' . esc_url( admin_url( 'admin.php?page=zv-guests&event=' . (int) $f[0]['event'] ) ) . '">Open the guest list</a>' : '' )
		. '</div></body></html>'; // phpcs:ignore
}

/* ---------------------------------------------------- reminders, tidy */

add_action( 'init', function () {
	if ( ! wp_next_scheduled( 'zv_tk_hourly' ) ) {
		wp_schedule_event( time() + 300, 'hourly', 'zv_tk_hourly' );
	}
} );

add_action( 'zv_tk_hourly', 'zv_tk_cron' );

/** Reminder emails, and open orders that ran out become "expired". */
function zv_tk_cron() {
	$before = array( '1d' => DAY_IN_SECONDS, '2h' => 2 * HOUR_IN_SECONDS, '3d' => 3 * DAY_IN_SECONDS );
	foreach ( get_posts( array( 'post_type' => 'zv_event', 'post_status' => 'publish', 'numberposts' => 100, 'meta_key' => 'zv_event_start', 'meta_value' => time() - DAY_IN_SECONDS, 'meta_compare' => '>', 'meta_type' => 'NUMERIC' ) ) as $p ) {
		$cfg   = zv_tk_cfg( $p->ID );
		$start = zv_event_times( zv_event( $p->ID ) )[0];
		if ( ! $cfg['on'] || $cfg['cancelled'] || ! $start || ! isset( $before[ $cfg['reminder'] ] ) ) {
			continue;
		}
		if ( time() < $start - $before[ $cfg['reminder'] ] || time() > $start ) {
			continue;
		}
		foreach ( zv_tk_orders( $p->ID ) as $o ) {
			if ( empty( $o['reminded'] ) && $o['paid_at'] < $start - $before[ $cfg['reminder'] ] ) {
				zv_tk_send_reminder( $o );
				$o['reminded'] = true;
				zv_tk_save_order( $o );
			}
		}
	}
	foreach ( get_posts( array( 'post_type' => 'zv_order', 'post_status' => 'any', 'numberposts' => 200, 'meta_key' => 'zv_order_status', 'meta_value' => 'held' ) ) as $p ) {
		$o = zv_tk_order( $p->ID );
		if ( $o && (int) $o['held_until'] < time() - HOUR_IN_SECONDS ) {
			$o['status'] = 'expired';
			zv_tk_save_order( $o );
		}
	}
}

/* ------------------------------------------------------- Mailchimp */

/** Guests who ticked "Email me about new events": into the audience, tagged with the event. */
function zv_tk_mailchimp( $o ) {
	$cfg = zv_tk_cfg( $o['event'] );
	if ( empty( $o['news'] ) || ! $cfg['mailchimp'] ) {
		return;
	}
	zv_mc_subscribe( $o['buyer']['email'], $o['lang'], array( zv_mc_event_tag( $o['event'] ) ), array( 'FNAME' => $o['buyer']['first'], 'LNAME' => $o['buyer']['last'] ) );
}
