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

/** Create the events that do not exist yet. An event that is already there is left as it is. */
function zv_seed_wix_events() {
	foreach ( zv_wix_events() as $ev ) {
		if ( get_page_by_path( $ev['slug'], OBJECT, 'zv_event' ) ) {
			continue;
		}
		$blocks = array( zv_lang_group( 'en', zv_wix_event_blocks( $ev['en'] ) ), zv_lang_group( 'es', zv_wix_event_blocks( $ev['es'] ) ) );
		kses_remove_filters();
		$id = wp_insert_post( array(
			'post_type'    => 'zv_event',
			'post_status'  => 'publish',
			'post_name'    => $ev['slug'],
			'post_title'   => wp_slash( (string) $ev['title'] ),
			'post_content' => wp_slash( serialize_blocks( $blocks ) ),
		) );
		kses_init();
		if ( ! $id || is_wp_error( $id ) ) {
			continue;
		}
		update_post_meta( $id, 'zv_event', wp_slash( array_merge( zv_event_defaults(), array(
			'start'   => $ev['start'],
			'end'     => $ev['end'],
			'price'   => $ev['price'],
			'summary' => $ev['summary'],
			'image'   => $ev['image'] ? zv_img( $ev['image'], 1200, 750 ) : '',
		) ) ) );
		update_post_meta( $id, 'zv_event_start', zv_popup_time( $ev['start'] ) );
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
	if ( '1' !== get_option( 'zv_wix_events_v' ) ) {
		update_option( 'zv_wix_events_v', '1' );
		zv_seed_wix_events();
	}
	if ( '1' !== get_option( 'zv_wix_events_es_v' ) && function_exists( 'zv_es_ready' ) && zv_es_ready() ) {
		update_option( 'zv_wix_events_es_v', '1' );
		zv_wix_events_spanish();
	}
	if ( '1' === get_option( 'zv_wix_events_v' ) && ! get_option( 'zv_wix_events_img_done' ) && ! wp_next_scheduled( 'zv_wix_events_img' ) ) {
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
		$post = get_page_by_path( $ev['slug'], OBJECT, 'zv_event' );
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
