<?php
/**
 * The events of the old site, carried over word for word (inc/data/wix-events.json, copied on
 * 28 December 2026): The Soul of Flamenco (five dates), New Moon in Sagittarius and
 * How Do We Digest What Life Brings Us? (two dates). Each keeps its old address name, so
 * /event-details/<name> of the old site goes to /events/<name>/ (inc/old-addresses.php).
 *
 * The English and the Spanish description are separate texts on the old site, so each event holds
 * both: a group for English and a group for Spanish. Visitors see the one for their language.
 * Name and short summary get their Spanish through the Translations screen, like every other text.
 * Photos are copied into the media library in the background, one at a time.
 *
 * Events made earlier by "Import guests" (name and date only, switched off) are the same events:
 * they are filled in and switched on, not added a second time (zv_sync_wix_events).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function zv_wix_events() {
	$file = __DIR__ . '/data/wix-events.json';
	return file_exists( $file ) ? (array) json_decode( (string) file_get_contents( $file ), true ) : array(); // phpcs:ignore
}

/** Parts → blocks. Texts are stored as HTML (already escaped). */
function zv_wix_event_blocks( $parts ) {
	$out = array();
	foreach ( (array) $parts as $x ) {
		if ( 'ul' === $x[0] ) {
			$out[] = zv_list( (array) $x[1] );
		} elseif ( 'img' === $x[0] ) {
			$html  = '<figure class="wp-block-image"><img src="' . esc_url( zv_img_full( $x[1] ) ) . '" alt=""/></figure>';
			$out[] = array( 'blockName' => 'core/image', 'attrs' => array(), 'innerBlocks' => array(), 'innerHTML' => $html, 'innerContent' => array( $html ) );
		} else {
			$out[] = zv_p( $x[1] );
		}
	}
	return $out;
}

/** The event with this address name, or null (a photo in the media library can carry the same name). */
function zv_wix_event_post( $slug ) {
	$post = get_page_by_path( $slug, OBJECT, 'zv_event' );
	return $post && 'zv_event' === $post->post_type ? $post : null;
}

/**
 * Bring the old site's events in line with the data: one event per date, at its old address name.
 *
 * - An event with the same name and start that is already here is kept. One that has no description yet
 *   (made by "Import guests" to hold a guest list) gets the old site's text, end time, photo and price,
 *   and is switched on. Its guests, tickets and other settings stay as they are.
 * - If such a guest-list event and a copy this theme added share a date, the guest-list event is the
 *   one that stays for that date; the copy is used for a date that has no event yet.
 * - A date with no event gets a new one.
 * Events with a description are never rewritten, so the team's edits stay.
 */
function zv_sync_wix_events() {
	$data   = zv_wix_events();
	$titles = array_unique( array_column( $data, 'title' ) );
	$pool   = array(); // events here that carry one of the old site's event names
	foreach ( get_posts( array( 'post_type' => 'zv_event', 'post_status' => array( 'publish', 'draft', 'private', 'future' ), 'numberposts' => 300, 'orderby' => 'ID', 'order' => 'ASC' ) ) as $p ) {
		if ( in_array( html_entity_decode( $p->post_title, ENT_QUOTES, 'UTF-8' ), $titles, true ) ) {
			$pool[ $p->ID ] = $p;
		}
	}
	$empty = fn( $p ) => '' === trim( (string) $p->post_content );
	global $wpdb;
	$booked = fn( $id ) => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key = 'zv_order_event' AND meta_value = %d", $id ) ); // phpcs:ignore
	$ours   = fn( $p ) => false !== strpos( (string) $p->post_content, 'zv-only-en' ) && ! $booked( $p->ID ); // a copy this theme added, nobody booked on it
	$use   = array(); // old address name => event here
	foreach ( $data as $ev ) { // same name and start: the guest-list event first, then the oldest
		$match = array_filter( $pool, fn( $p ) => html_entity_decode( $p->post_title, ENT_QUOTES, 'UTF-8' ) === $ev['title'] && zv_event( $p->ID )['start'] === $ev['start'] );
		usort( $match, fn( $a, $b ) => array( $empty( $b ), $a->ID ) <=> array( $empty( $a ), $b->ID ) );
		if ( $match ) {
			$use[ $ev['slug'] ] = $match[0];
			unset( $pool[ $match[0]->ID ] );
		}
	}
	$starts = array_column( $data, 'start' );
	$spare  = array_values( array_filter( $pool, fn( $p ) => $ours( $p ) && in_array( zv_event( $p->ID )['start'], $starts, true ) ) ); // second copies of a date
	$fresh  = array(); // events to (re)write in full
	foreach ( $data as $ev ) {
		if ( isset( $use[ $ev['slug'] ] ) ) {
			continue;
		}
		$post = array_shift( $spare );
		if ( ! $post ) {
			$id   = wp_insert_post( wp_slash( array( 'post_type' => 'zv_event', 'post_status' => 'publish', 'post_title' => (string) $ev['title'], 'post_name' => 'zv-new-' . wp_generate_password( 8, false ) ) ) );
			$post = $id && ! is_wp_error( $id ) ? get_post( $id ) : null;
		}
		if ( $post ) {
			$use[ $ev['slug'] ]  = $post;
			$fresh[ $post->ID ] = true;
		}
	}
	// Address names: first out of each other's way, then the final ones.
	$move = array_filter( $use, fn( $p, $slug ) => $p->post_name !== $slug, ARRAY_FILTER_USE_BOTH );
	foreach ( $move as $slug => $p ) {
		$wpdb->update( $wpdb->posts, array( 'post_name' => 'zv-moving-' . $p->ID ), array( 'ID' => $p->ID ) );
		clean_post_cache( $p->ID );
	}
	foreach ( $move as $slug => $p ) {
		$taken = zv_wix_event_post( $slug );
		if ( $taken && $taken->ID !== $p->ID ) { // another event of the team uses the name: leave it there
			$slug = wp_unique_post_slug( $slug, $p->ID, $p->post_status, 'zv_event', 0 );
		}
		$wpdb->update( $wpdb->posts, array( 'post_name' => $slug ), array( 'ID' => $p->ID ) );
		clean_post_cache( $p->ID );
	}
	foreach ( $data as $ev ) {
		$post = isset( $use[ $ev['slug'] ] ) ? get_post( $use[ $ev['slug'] ]->ID ) : null;
		if ( ! $post || ( ! $empty( $post ) && empty( $fresh[ $post->ID ] ) ) ) {
			continue; // has a description: leave it as it is
		}
		$blocks = array( zv_lang_group( 'en', zv_wix_event_blocks( $ev['en'] ) ), zv_lang_group( 'es', zv_wix_event_blocks( $ev['es'] ) ) );
		kses_remove_filters();
		wp_update_post( wp_slash( array( 'ID' => $post->ID, 'post_status' => 'publish', 'post_content' => serialize_blocks( $blocks ) ) ) );
		kses_init();
		$old  = get_post_meta( $post->ID, 'zv_event', true );
		$old  = is_array( $old ) ? $old : array();
		$full = ! empty( $fresh[ $post->ID ] );
		$set  = array( 'start' => $ev['start'], 'end' => $ev['end'], 'price' => $ev['price'], 'summary' => $ev['summary'], 'image' => $ev['image'] ? zv_img( $ev['image'], 1200, 750 ) : '' );
		foreach ( $set as $k => $v ) {
			if ( ! $full && '' !== (string) ( $old[ $k ] ?? '' ) ) {
				unset( $set[ $k ] ); // a guest-list event keeps what it already has
			}
		}
		update_post_meta( $post->ID, 'zv_event', wp_slash( array_merge( zv_event_defaults(), $old, $set ) ) );
		update_post_meta( $post->ID, 'zv_event_start', zv_popup_time( $ev['start'] ) );
		update_post_meta( $post->ID, 'zv_hidden', '' );
	}
}

/** Spanish names and summaries from the old site, for texts that have no Spanish yet. */
function zv_wix_events_spanish() {
	$es = array();
	foreach ( zv_wix_events() as $ev ) {
		foreach ( array( 'title', 'summary' ) as $k ) {
			foreach ( zv_tx_forms( (string) $ev[ $k ] ) as $form ) {
				$es[ $form ] = (string) $ev[ $k . '_es' ];
			}
		}
	}
	$have  = zv_tr_dictionary();
	$write = array();
	foreach ( zv_tx_insert( array_keys( $es ) ) as $en => $id ) {
		if ( '' === (string) ( $have[ zv_tr_norm( $en ) ] ?? '' ) ) { // a text the team already translated stays
			$write[ $id ] = $es[ $en ];
		}
	}
	zv_tx_write( $write );
}

/** Once on a site that is already set up: the events, then their Spanish names (when the Spanish version is on). */
add_action( 'init', function () {
	if ( wp_installing() || ! get_option( 'zv_seeded' ) ) {
		return;
	}
	if ( '2' !== get_option( 'zv_wix_events_v' ) ) {
		update_option( 'zv_wix_events_v', '2' );
		zv_sync_wix_events();
		delete_option( 'zv_wix_events_img_done' ); // photos of events filled in now
		delete_option( 'zv_wix_events_img_tries' );
	}
	if ( '1' !== get_option( 'zv_wix_events_es_v' ) && function_exists( 'zv_es_ready' ) && zv_es_ready() ) {
		update_option( 'zv_wix_events_es_v', '1' );
		zv_wix_events_spanish();
	}
	if ( ! get_option( 'zv_wix_events_img_done' ) && ! wp_next_scheduled( 'zv_wix_events_img' ) ) {
		wp_schedule_single_event( time() + 20, 'zv_wix_events_img' );
	}
}, 38 );

/**
 * Copy the events' photos from the old site into the media library: one photo per run, so a small
 * server is not kept busy. Stops when nothing is left, or after 20 runs.
 */
add_action( 'zv_wix_events_img', function () {
	$tries = (int) get_option( 'zv_wix_events_img_tries', 0 ) + 1;
	update_option( 'zv_wix_events_img_tries', $tries, false );
	$left = 0;
	$done = false; // one download per run
	$copy = function ( $wix ) use ( &$done ) {
		$map = (array) get_option( 'zv_local_images', array() );
		if ( ! empty( $map[ $wix ] ) ) {
			return (string) $map[ $wix ];
		}
		if ( $done ) {
			return '';
		}
		$done = true;
		return (string) zv_localize_image( $wix );
	};
	foreach ( zv_wix_events() as $ev ) {
		$post = zv_wix_event_post( $ev['slug'] );
		if ( ! $post ) {
			continue;
		}
		$meta = get_post_meta( $post->ID, 'zv_event', true );
		if ( $ev['image'] && is_array( $meta ) && false !== strpos( (string) ( $meta['image'] ?? '' ), 'wixstatic.com/media/' . $ev['image'] ) ) {
			$url = $copy( $ev['image'] );
			if ( $url ) {
				$meta['image'] = $url;
				update_post_meta( $post->ID, 'zv_event', wp_slash( $meta ) );
			} else {
				$left++;
			}
		}
		$old = (string) $post->post_content;
		$new = $old;
		foreach ( (array) $ev['en'] as $x ) {
			if ( 'img' !== $x[0] || false === strpos( $new, 'wixstatic.com/media/' . $x[1] ) ) {
				continue;
			}
			$url = $copy( $x[1] );
			if ( $url ) {
				$new = (string) preg_replace( '#https://static\.wixstatic\.com/media/' . preg_quote( $x[1], '#' ) . '/[^"\s]*#', $url, $new );
			} else {
				$left++;
			}
		}
		if ( $new && $new !== $old ) {
			kses_remove_filters();
			wp_update_post( wp_slash( array( 'ID' => (int) $post->ID, 'post_content' => $new ) ) );
			kses_init();
		}
	}
	if ( ! $left || $tries >= 20 ) {
		update_option( 'zv_wix_events_img_done', '1' );
	} else {
		wp_schedule_single_event( time() + 60, 'zv_wix_events_img' );
	}
} );
