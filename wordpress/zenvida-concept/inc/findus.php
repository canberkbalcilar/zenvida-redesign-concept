<?php
/**
 * "How to find us": route steps with photos, one-tap Google / Apple Maps, copy address,
 * and a full-screen "show to the taxi driver" card. Address comes from Site settings.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', function () {
	$in_section = array( 'parent' => array( 'zv/section' ) );
	zv_register( 'directions', 'Directions & maps', 'location-alt', array(
		'transport' => "Metro: Sol (lines 1, 2 and 3), 3 minutes on foot\nTrain: Cercanías Sol\nTaxi: show the driver our address with the button below",
	), 'zv_render_directions', $in_section );
	zv_register( 'route', 'Route steps', 'location', array(), 'zv_render_route', $in_section );
	zv_register( 'route-step', 'Route step', 'flag', array(
		'image' => '',
		'icon'  => 'walk',
		'title' => '',
		'text'  => '',
		'time'  => '',
	), 'zv_render_route_step', array( 'parent' => array( 'zv/route' ) ) );
}, 20 );

/**
 * The business listing behind the "Google Maps link" setting: its name and Google place ID,
 * or null when the link is not a link to a place (then directions go to the street address).
 * A place link carries the listing as two hex numbers ("!1s0x…:0x…"); the place ID is those two, packed.
 */
function zv_maps_place() {
	$url = (string) zv_opt( 'maps_url' );
	if ( ! preg_match( '#/maps/place/([^/@?]+)#', $url, $n ) || ! preg_match( '#!1s0x([0-9a-f]{1,16}):0x([0-9a-f]{1,16})#i', $url, $m ) ) {
		return null;
	}
	$le  = fn( $hex ) => strrev( hex2bin( str_pad( $hex, 16, '0', STR_PAD_LEFT ) ) );
	$raw = "\x0a\x12\x09" . $le( $m[1] ) . "\x11" . $le( $m[2] );
	return array(
		'name' => urldecode( $n[1] ),
		'id'   => rtrim( strtr( base64_encode( $raw ), '+/', '-_' ), '=' ),
	);
}

/** Google / Apple directions links to the studio. Google opens the route to the business listing. */
function zv_maps_links() {
	$addr  = trim( zv_opt( 'address1' ) . ', 28012 Madrid, Spain' );
	$place = zv_maps_place();
	return array(
		'google' => 'https://www.google.com/maps/dir/?api=1&destination=' . ( $place ? rawurlencode( $place['name'] ) . '&destination_place_id=' . $place['id'] : rawurlencode( $addr ) ),
		'apple'  => 'https://maps.apple.com/?daddr=' . rawurlencode( $addr ),
		'addr'   => $addr,
	);
}

function zv_render_directions( $a ) {
	$m     = zv_maps_links();
	$lines = array_filter( array_map( 'trim', explode( "\n", (string) $a['transport'] ) ) );
	$icons = array( 'metro' => 'pin', 'train' => 'clock', 'taxi' => 'arrow' );
	$out   = '<div class="dir">'
		. '<a class="map-tile dir-map" href="' . esc_url( $m['google'] ) . '" target="_blank" rel="noopener"><span class="pin">Open the route ↗</span></a>'
		. '<div class="dir-info"><p class="dir-addr">' . zv_map_link( zv_e( zv_opt( 'address1' ) ) ) . '<small>' . zv_e( zv_opt( 'address2' ) ) . '</small></p>'
		. '<div class="dir-btns">'
		. '<a class="btn btn-dark" href="' . esc_url( $m['google'] ) . '" target="_blank" rel="noopener">Google Maps</a>'
		. '<a class="btn btn-ghost" href="' . esc_url( $m['apple'] ) . '" target="_blank" rel="noopener">Apple Maps</a>'
		. '<button type="button" class="btn btn-ghost" data-copy="' . esc_attr( $m['addr'] ) . '">Copy address</button>'
		. '</div>';
	if ( $lines ) {
		$out .= '<ul class="dir-ways">';
		foreach ( $lines as $l ) {
			$parts = array_map( 'trim', explode( ':', $l, 2 ) );
			$key   = strtolower( $parts[0] );
			$out  .= '<li>' . zv_icon( $icons[ $key ] ?? 'check' ) . '<span>' . ( isset( $parts[1] ) ? '<b>' . zv_e( $parts[0] ) . '</b> ' . zv_e( $parts[1] ) : zv_e( $l ) ) . '</span></li>';
		}
		$out .= '</ul>';
	}
	$out .= '<button type="button" class="link dir-taxi" data-taxi>Show to the taxi driver</button></div></div>'
		. '<dialog class="taxi" aria-label="Address for the taxi driver"><p class="taxi-k">Por favor, lléveme a</p><p class="taxi-addr">' . zv_e( zv_opt( 'address1' ) ) . '</p><p class="taxi-sub">28012 Madrid · ZenVida</p><button type="button" class="btn btn-ghost" data-taxi-close>Close</button></dialog>';
	wp_add_inline_script( 'zv-site', zv_directions_js() );
	return $out;
}

function zv_directions_js() {
	static $done = false;
	if ( $done ) {
		return '';
	}
	$done = true;
	return "document.addEventListener('click',function(e){var c=e.target.closest('[data-copy]');if(c){navigator.clipboard&&navigator.clipboard.writeText(c.dataset.copy).then(function(){window.zvToast&&zvToast(window.zvT?zvT('Address copied'):'Address copied');});}var t=e.target.closest('[data-taxi]');if(t){var d=t.closest('.dir').nextElementSibling;d&&d.showModal();}var x=e.target.closest('[data-taxi-close]');if(x){x.closest('dialog').close();}});";
}

function zv_render_route( $a, $content ) {
	return '<ol class="route">' . $content . '</ol>';
}

function zv_render_route_step( $a ) {
	if ( '' === trim( wp_strip_all_tags( $a['title'] ) ) ) {
		return '';
	}
	$media = $a['image']
		? zv_image( $a['image'], array( 'sizes' => '(max-width: 760px) 100vw, 280px', 'alt' => wp_strip_all_tags( $a['title'] ) ) )
		: '<span class="route-ph">' . zv_icon( $a['icon'] ) . '</span>';
	return '<li class="route-step"><div class="route-img">' . $media . ( $a['time'] ? '<span class="route-time">' . zv_e( $a['time'] ) . '</span>' : '' ) . '</div>'
		. '<div class="route-body"><h3>' . zv_e( $a['title'] ) . '</h3><p>' . zv_k( $a['text'] ) . '</p></div></li>';
}

/** "Getting here" and "Before you come" sections, used on the Contact page. */
function zv_findus_sections() {
	$step = fn( $icon, $t, $x, $time = '' ) => zv_b( 'zv/route-step', array( 'icon' => $icon, 'title' => $t, 'text' => $x, 'time' => $time ) );
	return array(
		zv_sec( array( 'background' => 'cream', 'anchor' => 'find-us', 'eyebrow' => 'Getting here', 'title' => 'Three minutes from <em>Sol</em>', 'text' => 'Right in the centre of Madrid. Open the route on your phone, or follow the steps below.' ), array(
			zv_b( 'zv/directions' ),
			zv_b( 'zv/route', array(), array(
				$step( 'pin', 'Take the metro to Sol', 'Lines 1, 2 and 3 and the Cercanías trains all stop at Sol, the very heart of Madrid.' ),
				$step( 'walk', 'Walk to Calle de la Cruz', 'From Puerta del Sol it is about three minutes on foot. Open the route for the exact turns.', '3 min' ),
				$step( 'home', 'Find number 16', 'Our door is at Calle de la Cruz, 16.' ),
				$step( 'clock', 'Arrive 15 minutes early', 'Time to check in, fill in a short health form and slip off your shoes.' ),
			) ),
		) ),
		zv_sec( array(), array( zv_faq( array(
			array( 'Can I just walk in?', 'Yes, walk-ins are always welcome. Booking ahead guarantees your time, especially at weekends.', true ),
			array( 'How early should I arrive?', '15 minutes before your appointment, to check in and fill in the Customer Intake Form.' ),
			array( 'I am running late. What should I do?', 'Send us a WhatsApp. Your treatment may be shorter if you arrive late, so let us know as soon as you can.' ),
		), array( 'eyebrow' => 'Good to know', 'title' => 'Before you come' ) ) ) ),
	);
}

/**
 * A page by the address the theme gave it, also after someone changed that address in the
 * editor ("Gift Cards" became /massage-gift-cards/): first the page at that address, then the
 * page that used to have it, then (gift cards) the page that holds the gift card builder.
 */
function zv_page( $slug ) {
	static $cache = array();
	if ( array_key_exists( $slug, $cache ) ) {
		return $cache[ $slug ];
	}
	$page = get_page_by_path( $slug );
	if ( ! $page || 'publish' !== $page->post_status ) {
		$ids  = get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_zv_old_slug', 'meta_value' => $slug ) ); // phpcs:ignore
		$page = $ids ? get_post( $ids[0] ) : null;
	}
	if ( ! $page && 'gift-cards' === $slug ) {
		global $wpdb;
		$id   = (int) $wpdb->get_var( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'page' AND post_status = 'publish' AND post_content LIKE '%wp:zv/gift-builder%' ORDER BY ID LIMIT 1" );
		$page = $id ? get_post( $id ) : null;
	}
	return $cache[ $slug ] = $page ?: null;
}

/** Pages that moved: old address => new address (both without slashes at the ends). Kept for half a day, rebuilt when a page is saved. */
function zv_moved_pages() {
	static $map = null;
	if ( null !== $map ) {
		return $map;
	}
	$map = get_transient( 'zv_moved_pages' );
	if ( is_array( $map ) ) {
		return $map;
	}
	global $wpdb;
	$map = array();
	foreach ( $wpdb->get_results( "SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_zv_old_slug'" ) as $r ) {
		if ( 'publish' === get_post_status( (int) $r->post_id ) && ! get_page_by_path( $r->meta_value ) ) {
			$map[ $r->meta_value ] = trim( (string) get_page_uri( (int) $r->post_id ), '/' );
		}
	}
	$gift = get_page_by_path( 'gift-cards' ) ? null : zv_page( 'gift-cards' );
	if ( $gift ) {
		$map['gift-cards'] = trim( (string) get_page_uri( $gift ), '/' );
	}
	set_transient( 'zv_moved_pages', $map, 12 * HOUR_IN_SECONDS );
	return $map;
}
add_action( 'save_post_page', fn() => delete_transient( 'zv_moved_pages' ) );
add_action( 'deleted_post', fn() => delete_transient( 'zv_moved_pages' ) );

/** Links in menus and page content that still point at a moved page go straight to its new address. */
function zv_moved_links( $html ) {
	$map = is_string( $html ) && false !== strpos( $html, 'href=' ) ? zv_moved_pages() : array();
	if ( ! $map ) {
		return $html;
	}
	$home = preg_quote( untrailingslashit( (string) get_option( 'home' ) ), '#' );
	foreach ( $map as $old => $now ) {
		$html = preg_replace( '#(href=["\'])(' . $home . ')?((?:/es)?)/' . preg_quote( $old, '#' ) . '(/?)(?=["\'\#?])#', '$1$2$3/' . $now . '$4', $html );
	}
	return $html;
}
add_filter( 'the_content', 'zv_moved_links', 99 );
add_filter( 'wp_nav_menu', 'zv_moved_links', 99 );

// Remember the old address when a page gets a new one, so links to the old one keep working.
add_action( 'post_updated', function ( $id, $after, $before ) {
	if ( 'page' !== $after->post_type || 'publish' !== $before->post_status || '' === $before->post_name || $before->post_name === $after->post_name ) {
		return;
	}
	$path = trim( (string) get_page_uri( $before ), '/' );
	if ( $path && ! in_array( $path, (array) get_post_meta( $id, '_zv_old_slug' ), true ) ) {
		add_post_meta( $id, '_zv_old_slug', $path );
	}
	delete_post_meta( $id, '_zv_old_slug', trim( (string) get_page_uri( $after ), '/' ) ); // back at an address it had before
}, 10, 3 );

// Addresses of pages that were merged, removed or renamed keep working.
add_action( 'template_redirect', function () {
	if ( ! is_404() ) {
		return;
	}
	$path = trim( (string) wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ), '/' ); // phpcs:ignore
	$es   = (bool) preg_match( '#^es(/|$)#', $path );
	$path = $es ? trim( substr( $path, 2 ), '/' ) : $path;
	$map  = array(
		'how-to-find-us'   => array( 'contact', '#find-us' ),
		'redeem-gift-card' => array( 'gift-cards', '' ),
	);
	$to   = $map[ $path ] ?? array( $path, '' );
	$page = '' !== $path && preg_match( '#^[a-z0-9/_-]+$#', $path ) ? zv_page( $to[0] ) : null;
	if ( $page ) {
		$url = get_permalink( $page );
		wp_safe_redirect( ( $es && function_exists( 'zv_tk_url' ) ? zv_tk_url( $url, 'es' ) : $url ) . $to[1], 301 );
		exit;
	}
} );

/**
 * Once: sites set up before 1.36.8 linked to the street address on Google Maps. Point the setting,
 * and the same link saved inside pages, to the business listing. A link the team changed is left alone.
 */
add_action( 'init', function () {
	if ( wp_installing() || ! get_option( 'zv_seeded' ) || get_option( 'zv_maps_place' ) ) {
		return;
	}
	update_option( 'zv_maps_place', '1' );
	$old = 'https://www.google.com/maps/search/?api=1&query=Calle+de+la+Cruz+16+28012+Madrid';
	$new = zv_defaults()['maps_url'];
	$o   = get_option( 'zv_settings', array() );
	if ( is_array( $o ) && isset( $o['maps_url'] ) && $old === html_entity_decode( (string) $o['maps_url'] ) ) {
		$o['maps_url'] = $new;
		update_option( 'zv_settings', $o );
	}
	global $wpdb;
	$ids = $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE post_status <> 'trash' AND post_type NOT IN ('revision','zv_order') AND post_content LIKE '%query=Calle+de+la+Cruz+16+28012+Madrid%'" );
	foreach ( $ids as $id ) {
		$c   = (string) get_post_field( 'post_content', $id, 'raw' );
		$fix = str_replace( array( $old, str_replace( '&', '\\u0026', $old ), str_replace( '&', '&amp;', $old ) ), $new, $c );
		if ( $fix !== $c ) {
			$wpdb->update( $wpdb->posts, array( 'post_content' => $fix ), array( 'ID' => (int) $id ) );
			clean_post_cache( (int) $id );
		}
	}
}, 30 );
