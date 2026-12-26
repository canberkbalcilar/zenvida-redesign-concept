<?php
/**
 * Ritual prices follow ZenVida's booking system.
 *
 * Visitors pay what the booking system says, so a duration that is connected to a service
 * there (Ritual details → 5. Online booking) takes its price from it. The menu is read every
 * hour; when a price differs, the ritual is updated and the change is listed under
 * Rituals → Change prices. Durations the booking system doesn't have keep the price typed
 * in the ritual.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Site settings → Online booking → Prices from the booking system. */
function zv_price_sync_on() {
	return '1' === (string) zv_opt( 'price_sync' );
}

/**
 * The booking system's price for one duration of a ritual, or null when that duration isn't
 * connected (no such service, another length, no price, or a price with cents: the site
 * shows whole euros).
 */
function zv_price_sync_price( $base, $minutes, $svc ) {
	$want = $base . '-' . (int) $minutes;
	$slug = isset( $svc['services'][ $want ] ) ? $want : ( isset( $svc['services'][ $base ] ) ? $base : '' );
	$s    = '' === $slug ? null : $svc['services'][ $slug ];
	if ( ! $s || (int) $s['min'] !== (int) $minutes || null === $s['price'] ) {
		return null;
	}
	$p = (float) $s['price'];
	return ( $p > 0 && floor( $p ) === $p ) ? (int) $p : null;
}

/** Minutes of one ritual whose price comes from the booking system. Empty when switched off. */
function zv_price_sync_locked( $post_id ) {
	$base = (string) get_post_meta( $post_id, 'zv_widget', true );
	if ( '' === $base || ! zv_price_sync_on() ) {
		return array();
	}
	$svc = zv_widget_services();
	if ( ! $svc ) {
		return array();
	}
	$out = array();
	foreach ( zv_parse_options( get_post_meta( $post_id, 'zv_options', true ) ) as $o ) {
		if ( null !== zv_price_sync_price( $base, $o[0], $svc ) ) {
			$out[] = (int) $o[0];
		}
	}
	return $out;
}

function zv_price_sync_log() {
	$l = get_option( 'zv_price_sync_log', array() );
	return is_array( $l ) ? $l : array();
}

/**
 * Copy the booking system's prices into the rituals ($ids: only these; null: all).
 * Returns what changed: [ [ t, id, name, min, old, new ], … ].
 */
function zv_price_sync_run( $ids = null, $svc = null ) {
	if ( ! zv_price_sync_on() || ! post_type_exists( 'ritual' ) ) {
		return array();
	}
	if ( null === $ids ) {
		$ids = get_posts( array( 'post_type' => 'ritual', 'post_status' => array( 'publish', 'draft', 'pending', 'future', 'private' ), 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => 'zv_widget', 'meta_value' => '', 'meta_compare' => '!=' ) ); // phpcs:ignore
	}
	$bases = array();
	foreach ( (array) $ids as $id ) {
		$base = 'ritual' === get_post_type( $id ) ? (string) get_post_meta( $id, 'zv_widget', true ) : '';
		if ( '' !== $base && '' !== trim( (string) get_post_meta( $id, 'zv_options', true ) ) ) {
			$bases[ (int) $id ] = $base;
		}
	}
	$svc = $bases ? ( $svc ?: zv_widget_services() ) : null;
	if ( ! $svc ) {
		return array();
	}
	$changes = array();
	foreach ( $bases as $id => $base ) {
		$opts = zv_parse_options( get_post_meta( $id, 'zv_options', true ) );
		$hit  = false;
		foreach ( $opts as $i => $o ) {
			$p = zv_price_sync_price( $base, $o[0], $svc );
			if ( null !== $p && $p !== $o[1] ) {
				$changes[]     = array( 't' => time(), 'id' => $id, 'name' => html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' ), 'min' => (int) $o[0], 'old' => $o[1], 'new' => $p );
				$opts[ $i ][1] = $p;
				$hit           = true;
			}
		}
		if ( $hit ) {
			update_post_meta( $id, 'zv_options', implode( ', ', array_map( fn( $o ) => $o[0] . ':' . ( null === $o[1] ? '' : $o[1] ), $opts ) ) );
			clean_post_cache( $id );
		}
	}
	if ( $changes ) {
		update_option( 'zv_price_sync_log', array_slice( array_merge( array_reverse( $changes ), zv_price_sync_log() ), 0, 60 ), false );
	}
	return $changes;
}

// Each time the menu is read from the booking system: note the moment and bring the prices in line.
add_action( 'zv_widget_services_loaded', function ( $svc ) {
	update_option( 'zv_price_sync_state', array( 't' => time(), 'ok' => (bool) $svc ), false );
	$GLOBALS['zv_price_sync_last'] = ( $svc && did_action( 'init' ) ) ? zv_price_sync_run( null, $svc ) : array();
} );

// Read the menu every hour, so a new price shows on the website within the hour and visitors never wait for it.
add_action( 'init', function () {
	if ( wp_installing() || ! get_option( 'zv_seeded' ) ) {
		return;
	}
	if ( ! wp_next_scheduled( 'zv_widget_hourly' ) ) {
		wp_schedule_event( time() + 2 * MINUTE_IN_SECONDS, 'hourly', 'zv_widget_hourly' );
	}
} );
add_action( 'zv_widget_hourly', function () {
	zv_widget_services( true );
} );

// A ritual was saved (a new duration, another service chosen): its connected prices straight away.
add_action( 'save_post_ritual', function ( $post_id ) {
	if ( wp_is_post_revision( $post_id ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) ) {
		return;
	}
	zv_price_sync_run( array( $post_id ) );
}, 30 );

// Switched on again in Site settings: don't wait for the next hourly check.
add_action( 'update_option_zv_settings', function ( $old, $new ) {
	if ( '1' === (string) ( $new['price_sync'] ?? '1' ) && '1' !== (string) ( $old['price_sync'] ?? '1' ) ) {
		zv_price_sync_run();
	}
}, 10, 2 );

/* ------------------------------------------------------------------ panel */

/** "Swedish Massage 60 min: €70 → €90" */
function zv_price_sync_line( $c ) {
	return sprintf( '%s %d min: %s → €%d', $c['name'], $c['min'], null === $c['old'] ? 'no price' : '€' . (int) $c['old'], $c['new'] );
}

/** Rituals → Change prices: the box above the form. */
function zv_price_sync_box() {
	$state = get_option( 'zv_price_sync_state', array() );
	$log   = zv_price_sync_log();
	$seen  = (int) get_user_meta( get_current_user_id(), 'zv_price_sync_seen', true );
	update_user_meta( get_current_user_id(), 'zv_price_sync_seen', time() );
	echo '<div class="postbox zv-pc-sync"><div class="inside"><h3>Prices from the booking system</h3>';
	if ( ! zv_price_sync_on() ) {
		echo '<p>Switched off. The website shows the prices typed in each ritual. You can switch it on in <a href="' . esc_url( admin_url( 'admin.php?page=zv-settings' ) ) . '">Site settings → Online booking</a>.</p></div></div>';
		return;
	}
	$svc   = zv_widget_services();
	$mine  = array();
	$count = 0;
	foreach ( get_posts( array( 'post_type' => 'ritual', 'post_status' => array( 'publish', 'draft', 'pending', 'future', 'private' ), 'numberposts' => -1, 'orderby' => 'menu_order', 'order' => 'ASC' ) ) as $r ) {
		$lock = zv_price_sync_locked( $r->ID );
		foreach ( zv_parse_options( get_post_meta( $r->ID, 'zv_options', true ) ) as $o ) {
			if ( in_array( (int) $o[0], $lock, true ) ) {
				$count++;
			} else {
				$mine[] = html_entity_decode( get_the_title( $r ), ENT_QUOTES, 'UTF-8' ) . ' ' . (int) $o[0] . ' min (' . zv_eur( $o[1] ) . ')';
			}
		}
	}
	echo '<p>Visitors pay the price in ZenVida\'s booking system, so the website copies it. When a price changes there, the website changes by itself within an hour. To change such a price, change it in the booking system.</p>';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="zv-inline"><input type="hidden" name="action" value="zv_prices"><input type="hidden" name="sync" value="1">';
	wp_nonce_field( 'zv_prices' );
	if ( ! $svc ) {
		echo '<span class="zv-pc-bad">The booking system can\'t be reached right now. Prices stay as they are until it answers again.</span> ';
	} else {
		echo '<span><b>' . (int) $count . '</b> price' . ( 1 === $count ? '' : 's' ) . ' follow the booking system.' . ( ! empty( $state['t'] ) ? ' Last checked ' . esc_html( wp_date( 'j F, H:i', (int) $state['t'] ) ) . ( empty( $state['ok'] ) ? ' (no answer, the earlier prices are kept)' : '' ) . '.' : '' ) . '</span> ';
	}
	echo '<button class="button">Check now</button></form>';

	echo '<h4>Changed by the booking system</h4>';
	if ( $log ) {
		echo '<table class="widefat striped zv-pc-log"><tbody>';
		foreach ( array_slice( $log, 0, 12 ) as $c ) {
			echo '<tr' . ( $c['t'] > $seen ? ' class="zv-pc-new-row"' : '' ) . '><td>' . esc_html( wp_date( 'j F Y, H:i', (int) $c['t'] ) ) . '</td><td><b>' . esc_html( $c['name'] ) . '</b> ' . (int) $c['min'] . ' min</td><td>' . esc_html( null === $c['old'] ? 'no price' : '€' . (int) $c['old'] ) . ' → <b>€' . (int) $c['new'] . '</b>' . ( $c['t'] > $seen ? ' <span class="zv-pc-tag">new</span>' : '' ) . '</td></tr>';
		}
		echo '</tbody></table><p class="description">Texts that use a price code (see "Prices inside texts" below) changed along. A price typed as a number inside a text did not: after a price change, check the texts of that ritual.</p>';
	} else {
		echo '<p class="description">Nothing yet: the website and the booking system show the same prices.</p>';
	}
	if ( $mine && $svc ) {
		echo '<h4>Prices typed here</h4><p class="description">These are not in the booking system, so their price is the one in the ritual. The tool below changes only these.</p><p>' . esc_html( implode( ' · ', $mine ) ) . '</p>';
	}
	echo '</div></div>';
}

// Rituals screens: tell the team about prices the booking system changed since they last looked.
add_action( 'admin_notices', function () {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || 'ritual' !== $screen->post_type || 'ritual_page_zv-prices' === $screen->id || ! current_user_can( 'edit_others_posts' ) || ! zv_price_sync_on() ) {
		return;
	}
	$seen = (int) get_user_meta( get_current_user_id(), 'zv_price_sync_seen', true );
	$new  = array_filter( zv_price_sync_log(), fn( $c ) => $c['t'] > $seen );
	if ( ! $new ) {
		return;
	}
	$n     = count( $new );
	$lines = array_map( 'zv_price_sync_line', array_slice( $new, 0, 4 ) );
	echo '<div class="notice notice-info"><p><b>The booking system changed ' . (int) $n . ' price' . ( 1 === $n ? '' : 's' ) . '.</b> The website now shows the same: '
		. esc_html( implode( '; ', $lines ) ) . ( $n > 4 ? ' and ' . (int) ( $n - 4 ) . ' more' : '' )
		. '. <a href="' . esc_url( admin_url( 'edit.php?post_type=ritual&page=zv-prices' ) ) . '">See the changes</a></p></div>';
} );
