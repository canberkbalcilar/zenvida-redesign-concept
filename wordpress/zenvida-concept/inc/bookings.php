<?php
/**
 * Bookings: who booked a ritual in the booking widget.
 *
 * The booking widget tells the page when a guest finishes a booking (it reports
 * "cb_booking_complete" to the page's dataLayer, for analytics). assets/js/site.js passes that
 * report on to this file, which keeps it as a "Booking" for the panel. Nothing is asked from the
 * booking system: it stays the real record. A booking made by phone, changed or cancelled later,
 * or finished after the guest closed the page, is not in this list.
 *
 * The report comes from the visitor's browser, so it is checked for shape, counted per visitor
 * and saved once per booking number. It is a notice for the team, not proof of payment.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', function () {
	register_post_type( 'zv_booking', array(
		'labels'          => array(
			'name'          => 'Bookings',
			'singular_name' => 'Booking',
			'menu_name'     => 'Bookings',
			'all_items'     => 'All bookings',
			'edit_item'     => 'Booking',
			'not_found'     => 'No bookings yet. A booking appears here when a guest finishes it in the booking widget on the website.',
			'search_items'  => 'Search bookings',
		),
		'public'          => false,
		'show_ui'         => true,
		'show_in_rest'    => false,
		'menu_icon'       => 'dashicons-calendar-alt',
		'menu_position'   => 4,
		'supports'        => array( 'title' ),
		'capability_type' => 'post',
		'capabilities'    => array( 'create_posts' => 'do_not_allow' ),
		'map_meta_cap'    => true,
	) );
} );

/* ------------------------------------------------------------- receiving */

add_action( 'rest_api_init', function () {
	register_rest_route( 'zv/v1', '/booking', array(
		'methods'             => 'POST',
		'permission_callback' => '__return_true', // sent by the visitor's browser when the widget reports a finished booking
		'callback'            => 'zv_booking_receive',
	) );
} );

/** Is this request sent from a page of this website? */
function zv_booking_same_site() {
	$from = (string) ( $_SERVER['HTTP_ORIGIN'] ?? ( $_SERVER['HTTP_REFERER'] ?? '' ) ); // phpcs:ignore
	$bare = fn( $h ) => preg_replace( '/^www\./', '', strtolower( (string) $h ) );
	return '' !== $from && $bare( wp_parse_url( $from, PHP_URL_HOST ) ) === $bare( wp_parse_url( home_url(), PHP_URL_HOST ) );
}

function zv_booking_receive( WP_REST_Request $req ) {
	$in  = (array) $req->get_json_params();
	$txt = fn( $k, $max = 120 ) => mb_substr( sanitize_text_field( (string) ( $in[ $k ] ?? '' ) ), 0, $max );
	$ref = (string) ( $in['ref'] ?? '' );
	if ( ! zv_booking_same_site() || 'cb_booking_complete' !== ( $in['event'] ?? '' ) || ! preg_match( '/^[A-Za-z0-9._:-]{4,80}$/', $ref ) ) {
		return new WP_REST_Response( array( 'ok' => false ), 400 );
	}
	if ( get_posts( array( 'post_type' => 'zv_booking', 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => 'zv_bk_ref', 'meta_value' => $ref ) ) ) {
		return new WP_REST_Response( array( 'ok' => true ), 200 ); // this booking is in the list already
	}
	$key   = 'zv_bk_' . md5( ( $_SERVER['REMOTE_ADDR'] ?? '' ) . wp_salt() ); // phpcs:ignore -- the address itself is not kept
	$count = (int) get_transient( $key );
	if ( $count >= 8 ) {
		return new WP_REST_Response( array( 'ok' => false ), 429 );
	}
	set_transient( $key, $count + 1, HOUR_IN_SECONDS );

	$when = $txt( 'when', 40 );
	$ts   = '' !== $when ? strtotime( $when ) : false;
	$num  = fn( $k ) => isset( $in[ $k ] ) && is_numeric( $in[ $k ] ) ? max( 0, min( 100000, round( (float) $in[ $k ], 2 ) ) ) : null;
	$name = trim( $txt( 'first_name', 80 ) . ' ' . $txt( 'last_name', 80 ) );
	$b    = array(
		'ref'      => $ref,
		'name'     => $name,
		'email'    => sanitize_email( (string) ( $in['email'] ?? '' ) ),
		'phone'    => $txt( 'phone', 40 ),
		'service'  => $txt( 'service_name' ),
		'slug'     => preg_replace( '/[^a-z0-9-]/', '', strtolower( (string) ( $in['service_id'] ?? '' ) ) ),
		'minutes'  => max( 0, min( 600, (int) ( $in['duration_min'] ?? 0 ) ) ),
		'when'     => $ts ? $when : '',
		'total'    => $num( 'value' ),
		'deposit'  => $num( 'deposit' ),
		'currency' => preg_match( '/^[A-Z]{3}$/', (string) ( $in['currency'] ?? '' ) ) ? (string) $in['currency'] : 'EUR',
		'paid'     => in_array( $in['payment_status'] ?? '', array( 'deposit_paid', 'paid_in_full' ), true ) ? (string) $in['payment_status'] : '',
		'test'     => 'live' === ( $in['env'] ?? 'live' ) ? '' : '1',
		'lang'     => 'es' === ( $in['lang'] ?? '' ) ? 'es' : 'en',
		'page'     => mb_substr( esc_url_raw( '/' . ltrim( (string) ( $in['page'] ?? '' ), '/' ) ), 0, 200 ),
	);
	$id = wp_insert_post( array(
		'post_type'   => 'zv_booking',
		'post_status' => 'publish',
		'post_title'  => '' !== $name ? $name : 'Guest',
	), true );
	if ( is_wp_error( $id ) || ! $id ) {
		return new WP_REST_Response( array( 'ok' => false ), 500 );
	}
	update_post_meta( $id, 'zv_bk', $b );
	update_post_meta( $id, 'zv_bk_ref', $ref );
	update_post_meta( $id, 'zv_bk_when', $ts ? (int) $ts : 0 );
	update_post_meta( $id, 'zv_unread', '1' );
	return new WP_REST_Response( array( 'ok' => true ), 200 );
}

/* ------------------------------------------------------------------ helpers */

function zv_booking_money( $n, $cur = 'EUR' ) {
	if ( null === $n || '' === $n ) {
		return '';
	}
	$n = (float) $n;
	return ( 'EUR' === $cur ? '€' : $cur . ' ' ) . ( floor( $n ) === $n ? (string) (int) $n : number_format( $n, 2, '.', '' ) );
}

/** "Sat 9 January 2027, 17:30" in Madrid time, as the guest booked it. */
function zv_booking_when( $b ) {
	$ts = ! empty( $b['when'] ) ? strtotime( $b['when'] ) : false;
	return $ts ? wp_date( 'D j F Y, H:i', $ts, new DateTimeZone( 'Europe/Madrid' ) ) : '';
}

function zv_booking_paid( $b ) {
	$dep = zv_booking_money( $b['deposit'] ?? null, $b['currency'] ?? 'EUR' );
	if ( 'paid_in_full' === ( $b['paid'] ?? '' ) ) {
		return 'Paid in full' . ( $dep ? ' (' . $dep . ')' : '' );
	}
	return $dep ? 'Deposit ' . $dep : '';
}

/* --------------------------------------------------------------- the list */

add_filter( 'manage_zv_booking_posts_columns', fn( $c ) => array( 'cb' => $c['cb'], 'title' => 'Guest', 'zvb_contact' => 'Contact', 'zvb_ritual' => 'Ritual', 'zvb_when' => 'Appointment', 'zvb_paid' => 'Paid online', 'date' => 'Booked on' ) );

add_action( 'manage_zv_booking_posts_custom_column', function ( $col, $id ) {
	$b = (array) get_post_meta( $id, 'zv_bk', true );
	if ( 'zvb_contact' === $col ) {
		echo ( ! empty( $b['email'] ) ? '<a href="mailto:' . esc_attr( $b['email'] ) . '">' . esc_html( $b['email'] ) . '</a>' : '' ) . ( ! empty( $b['phone'] ) ? '<br>' . esc_html( $b['phone'] ) : '' );
	} elseif ( 'zvb_ritual' === $col ) {
		echo ( get_post_meta( $id, 'zv_unread', true ) ? '<span class="zvp-status zvp-live">New</span> ' : '' ) . ( ! empty( $b['test'] ) ? '<span class="zvp-status zvp-off">Test</span> ' : '' )
			. '<b>' . esc_html( $b['service'] ?? '' ) . '</b>' . ( ! empty( $b['minutes'] ) ? '<br>' . (int) $b['minutes'] . ' min' : '' );
	} elseif ( 'zvb_when' === $col ) {
		echo esc_html( zv_booking_when( $b ) );
	} elseif ( 'zvb_paid' === $col ) {
		$total = zv_booking_money( $b['total'] ?? null, $b['currency'] ?? 'EUR' );
		echo esc_html( zv_booking_paid( $b ) ) . ( $total ? '<br><small>Total ' . esc_html( $total ) . '</small>' : '' );
	}
}, 10, 2 );

add_filter( 'post_class', function ( $classes, $class, $id ) {
	if ( is_admin() && 'zv_booking' === get_post_type( $id ) && get_post_meta( $id, 'zv_unread', true ) ) {
		$classes[] = 'zvm-unread';
	}
	return $classes;
}, 10, 3 );

add_filter( 'post_row_actions', function ( $actions, $post ) {
	if ( 'zv_booking' === $post->post_type ) {
		unset( $actions['inline hide-if-no-js'] );
		if ( isset( $actions['edit'] ) ) {
			$actions['edit'] = str_replace( '>Edit<', '>Open<', $actions['edit'] );
		}
	}
	return $actions;
}, 10, 2 );

add_filter( 'bulk_actions-edit-zv_booking', function ( $a ) {
	unset( $a['edit'] );
	return $a;
} );

// The list explains itself; bookings seen once are no longer "New" on the next visit.
add_action( 'admin_notices', function () {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || 'edit-zv_booking' !== $screen->id ) {
		return;
	}
	echo '<div class="notice notice-info zv-bk-note"><p><b>Bookings made in the booking widget on the website.</b> The website writes a line here when a guest finishes a booking. The booking system stays the real record: a booking made by phone or WhatsApp, changed or cancelled later, is not shown here, and a booking can be missing when the guest closed the page too early.</p></div>';
} );
add_action( 'admin_footer-edit.php', function () {
	$screen = get_current_screen();
	if ( ! $screen || 'zv_booking' !== $screen->post_type ) {
		return;
	}
	global $wp_query;
	foreach ( (array) ( $wp_query->posts ?? array() ) as $p ) {
		delete_post_meta( is_object( $p ) ? $p->ID : (int) $p, 'zv_unread' );
	}
} );

// New bookings are counted next to "Bookings" in the menu.
add_action( 'admin_menu', function () {
	global $menu;
	$n = count( get_posts( array( 'post_type' => 'zv_booking', 'numberposts' => 99, 'fields' => 'ids', 'meta_key' => 'zv_unread', 'meta_value' => '1' ) ) );
	foreach ( $n ? (array) $menu : array() as $i => $item ) {
		if ( 'edit.php?post_type=zv_booking' === ( $item[2] ?? '' ) ) {
			$menu[ $i ][0] .= ' <span class="awaiting-mod"><span class="pending-count">' . (int) $n . '</span></span>'; // phpcs:ignore
		}
	}
}, 99 );

/* ------------------------------------------------------------- one booking */

add_action( 'add_meta_boxes_zv_booking', function () {
	remove_meta_box( 'submitdiv', 'zv_booking', 'side' );
	remove_meta_box( 'slugdiv', 'zv_booking', 'normal' );
	add_meta_box( 'zv_booking', 'Booking', 'zv_booking_box', 'zv_booking', 'normal', 'high' );
} );

function zv_booking_box( $post ) {
	delete_post_meta( $post->ID, 'zv_unread' );
	$b    = (array) get_post_meta( $post->ID, 'zv_bk', true );
	$rows = array(
		'Guest'          => $b['name'] ?? '',
		'Email'          => $b['email'] ?? '',
		'Phone'          => $b['phone'] ?? '',
		'Ritual'         => trim( ( $b['service'] ?? '' ) . ( ! empty( $b['minutes'] ) ? ' · ' . (int) $b['minutes'] . ' min' : '' ) ),
		'Appointment'    => zv_booking_when( $b ),
		'Total'          => zv_booking_money( $b['total'] ?? null, $b['currency'] ?? 'EUR' ),
		'Paid online'    => zv_booking_paid( $b ),
		'Booking number' => $b['ref'] ?? '',
		'Booked on'      => get_the_date( 'j F Y, H:i', $post ),
		'Page'           => ( $b['page'] ?? '' ) . ( 'es' === ( $b['lang'] ?? '' ) ? ' (Spanish)' : '' ),
	);
	echo '<table class="form-table zv-bk-table"><tbody>';
	foreach ( $rows as $k => $v ) {
		if ( '' !== (string) $v ) {
			echo '<tr><th>' . esc_html( $k ) . '</th><td>' . ( 'Email' === $k ? '<a href="mailto:' . esc_attr( $v ) . '">' . esc_html( $v ) . '</a>' : esc_html( $v ) ) . '</td></tr>';
		}
	}
	echo '</tbody></table>';
	if ( ! empty( $b['test'] ) ) {
		echo '<p class="description">This was a test booking of the booking widget, not a real one.</p>';
	}
	echo '<p class="description">Reported by the booking widget on the website. To change or cancel the booking, use the booking system. To remove this line, use "Move to Trash" in the list.</p>';
}

// The name is the guest's: it is shown, not edited.
add_action( 'admin_head-post.php', function () {
	if ( 'zv_booking' === get_current_screen()->post_type ) {
		echo '<style>#titlediv input{pointer-events:none;background:#f6f7f7}#titlediv #edit-slug-box{display:none}</style>';
	}
} );
