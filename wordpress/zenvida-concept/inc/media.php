<?php
/**
 * Images: one helper for every photo on the site.
 *
 * Photo fields store the image address. When the page is drawn, zv_image() looks the
 * address up in the media library and prints a responsive <img> (srcset/sizes, width and
 * height, and the alt text typed in the media library), so phones download small files.
 * Photos still hosted on Wix get the same treatment through Wix's own resizing.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * An address of this site's own uploads, written with the host the site uses now. Addresses saved
 * while the site answered under another form of its name (zenvida.es / www.zenvida.es, http) would
 * otherwise not be found in the media library and would load from a second host.
 */
function zv_image_here( $url ) {
	static $base = null;
	$url = (string) $url;
	if ( null === $base ) {
		$up   = wp_upload_dir( null, false );
		$base = wp_parse_url( $up['baseurl'] ) ?: array();
	}
	if ( empty( $base['host'] ) || ! preg_match( '#^https?://([^/:]+)(?::\d+)?(/.*)$#i', $url, $m ) ) {
		return $url;
	}
	$bare = fn( $h ) => preg_replace( '/^www\./', '', strtolower( $h ) );
	if ( $bare( $m[1] ) !== $bare( $base['host'] ) || false === strpos( $m[2], '/wp-content/' ) ) {
		return $url;
	}
	return ( $base['scheme'] ?? 'https' ) . '://' . $base['host'] . ( empty( $base['port'] ) ? '' : ':' . $base['port'] ) . $m[2];
}

/** Media library ID for an image address (any size variant), or 0. */
function zv_image_id( $url ) {
	static $cache = array();
	$url = zv_image_here( $url );
	if ( '' === $url || false !== strpos( $url, 'wixstatic.com' ) ) {
		return 0;
	}
	if ( isset( $cache[ $url ] ) ) {
		return $cache[ $url ];
	}
	$hit = wp_cache_get( md5( $url ), 'zv_image_ids' );
	if ( false === $hit ) {
		$hit = attachment_url_to_postid( $url );
		if ( ! $hit && preg_match( '/^(.+)-\d+x\d+(\.[a-z0-9]+)$/i', $url, $m ) ) { // a size variant, e.g. photo-1024x640.jpg
			$hit = attachment_url_to_postid( $m[1] . $m[2] ) ?: attachment_url_to_postid( $m[1] . '-scaled' . $m[2] );
		}
		if ( ! $hit && preg_match( '/^(.+)(\.[a-z0-9]+)$/i', $url, $m ) ) { // large originals are stored as photo-scaled.jpg
			$hit = attachment_url_to_postid( $m[1] . '-scaled' . $m[2] );
		}
		wp_cache_set( md5( $url ), (int) $hit, 'zv_image_ids', HOUR_IN_SECONDS );
	}
	return $cache[ $url ] = (int) $hit;
}

/** [src, srcset] for an image address. */
function zv_image_set( $url ) {
	$url = zv_image_here( $url );
	$id  = zv_image_id( $url );
	if ( $id ) {
		return array( wp_get_attachment_image_url( $id, 'large' ) ?: $url, (string) wp_get_attachment_image_srcset( $id, 'full' ) );
	}
	// Wix: .../v1/fill/w_1600,h_1000,... → the same crop at several widths.
	if ( preg_match( '#/v1/fill/w_(\d+),h_(\d+)#', $url, $m ) ) {
		$w     = (int) $m[1];
		$ratio = (int) $m[2] / max( 1, $w );
		$set   = array();
		foreach ( array( 480, 800, 1200, 1600, 2000 ) as $nw ) {
			if ( $nw <= max( $w, 800 ) ) {
				$set[] = preg_replace( '#/v1/fill/w_\d+,h_\d+#', '/v1/fill/w_' . $nw . ',h_' . (int) round( $nw * $ratio ), $url ) . ' ' . $nw . 'w';
			}
		}
		return array( $url, implode( ', ', $set ) );
	}
	return array( $url, '' );
}

/**
 * A responsive <img>.
 * $args: sizes (default 100vw), class, alt (used when the media library has none),
 *        eager (true for the first, large photo of a page), extra (raw attributes).
 */
function zv_image( $url, $args = array() ) {
	$url = (string) $url;
	if ( '' === $url ) {
		return '';
	}
	$a    = wp_parse_args( $args, array( 'sizes' => '100vw', 'class' => '', 'alt' => '', 'eager' => false, 'extra' => '' ) );
	$id   = zv_image_id( $url );
	$alt  = $id ? (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) : '';
	if ( '' === trim( $alt ) || ( 'ZenVida Foot & Body, Madrid' === $alt && '' !== $a['alt'] ) ) { // the general text every imported photo got
		$alt = $a['alt'];
	}
	list( $src, $srcset ) = zv_image_set( $url );
	if ( $id && '' === $srcset && function_exists( 'zv_webp_url' ) ) {
		$src = zv_webp_url( $src ); // a small picture with one size only: its lighter copy
	}
	$dims = '';
	if ( $id ) {
		$meta = wp_get_attachment_metadata( $id );
		if ( ! empty( $meta['width'] ) && ! empty( $meta['height'] ) ) {
			$dims = ' width="' . (int) $meta['width'] . '" height="' . (int) $meta['height'] . '"';
		}
	}
	return '<img src="' . esc_url( $src ) . '"'
		. ( $srcset ? ' srcset="' . esc_attr( $srcset ) . '" sizes="' . esc_attr( $a['sizes'] ) . '"' : '' )
		. $dims
		. ' alt="' . esc_attr( $alt ) . '"'
		. ( $a['class'] ? ' class="' . esc_attr( $a['class'] ) . '"' : '' )
		. ( $a['eager'] ? ' fetchpriority="high"' : ' loading="lazy"' )
		. ' decoding="async"'
		. ( $id ? ( false !== strpos( $srcset, '.webp' ) ? ' onerror="' . ZV_WEBP_FALLBACK . '"' : '' ) : ' onerror="this.remove()"' )
		. ( $a['extra'] ? ' ' . $a['extra'] : '' ) . '>';
}

/** Small version for admin lists. */
function zv_thumb_url( $url ) {
	$id = zv_image_id( $url );
	return $id ? ( wp_get_attachment_image_url( $id, 'thumbnail' ) ?: $url ) : $url;
}

// A browser too old for WebP (before 2020) drops the list of sizes and shows the plain file named in src.
define( 'ZV_WEBP_FALLBACK', "this.onerror=null;this.removeAttribute('srcset')" );

// Common widths, used as "sizes" hints for the browser.
define( 'ZV_SIZES_CARD', '(max-width: 760px) calc(100vw - 32px), (max-width: 1040px) 50vw, 380px' );
define( 'ZV_SIZES_HALF', '(max-width: 1040px) 100vw, 50vw' );
define( 'ZV_SIZES_MAIN', '(max-width: 1040px) 100vw, 60vw' );

/** Address of a picture in the media library by its file name (without extension), or ''. */
function zv_library_file( $name ) {
	$ids = get_posts( array(
		'post_type' => 'attachment', 'post_status' => 'inherit', 'numberposts' => 20, 'fields' => 'ids',
		'meta_query' => array( array( 'key' => '_wp_attached_file', 'value' => $name, 'compare' => 'LIKE' ) ), // phpcs:ignore
	) );
	foreach ( $ids as $id ) {
		if ( preg_match( '/^' . preg_quote( $name, '/' ) . '(-\d+)?(-scaled)?$/', pathinfo( (string) get_attached_file( $id ), PATHINFO_FILENAME ) ) ) {
			return (string) wp_get_attachment_url( $id );
		}
	}
	return '';
}

/**
 * Two photos the theme still showed straight from Wix (the photo beside "Visit us" on About and
 * the plans card on Offers): use the copy in the media library, or make one. Once, in the background.
 */
function zv_wix_leftovers() {
	return array(
		'b84849_c712222e195e4824ace186914dd055df~mv2.jpg' => array( 'zenvida-foot-reflexology-candlelight', 'zenvida-foot-massage-candlelight' ),
		'b84849_517a2c8c7d6a457bb147c3b85ec8b9e1~mv2.png' => array( 'zenvida-private-massage-room-for-two', 'zenvida-private-massage-room', 'zenvida-massage-room' ),
	);
}

add_action( 'init', function () {
	if ( wp_installing() || 'demo' === get_option( 'zv_seeded' ) || ! get_option( 'zv_seeded' ) || get_option( 'zv_wix_left_done' ) || wp_next_scheduled( 'zv_wix_left' ) ) {
		return;
	}
	wp_schedule_single_event( time() + 5, 'zv_wix_left' );
}, 40 );

add_action( 'zv_wix_left', function () {
	global $wpdb;
	$tries = (int) get_option( 'zv_wix_left_tries', 0 ) + 1;
	update_option( 'zv_wix_left_tries', $tries, false );
	$left = 0;
	foreach ( zv_wix_leftovers() as $id => $names ) {
		$map = (array) get_option( 'zv_local_images', array() );
		$url = (string) ( $map[ $id ] ?? '' );
		foreach ( $url ? array() : $names as $name ) {
			$url = $url ?: zv_library_file( $name );
		}
		if ( $url && empty( $map[ $id ] ) ) {
			$map[ $id ] = $url;
			update_option( 'zv_local_images', $map );
		}
		$url = $url ?: (string) zv_localize_image( $id ); // not in the library yet: copy it from Wix
		if ( ! $url ) {
			$left++;
			continue;
		}
		// Pages that saved the Wix address (blocks keep their photo as an address).
		$find = '#https://static\.wixstatic\.com/media/' . preg_quote( $id, '#' ) . '/v1/fill/w_\d+,h_\d+,al_c,q_80,enc_auto/' . preg_quote( $id, '#' ) . '#';
		$ids  = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type IN ('page','post') AND post_status IN ('publish','draft','private') AND post_content LIKE %s", '%' . $wpdb->esc_like( 'wixstatic.com/media/' . $id . '/v1/fill/' ) . '%' ) );
		foreach ( $ids as $pid ) {
			$old = (string) get_post_field( 'post_content', $pid, 'raw' );
			$new = preg_replace( $find, $url, $old );
			if ( $new && $new !== $old ) {
				kses_remove_filters();
				wp_update_post( wp_slash( array( 'ID' => (int) $pid, 'post_content' => $new ) ) );
				kses_init();
			}
		}
	}
	if ( ! $left || $tries >= 3 ) {
		update_option( 'zv_wix_left_done', '1' );
	} else {
		wp_schedule_single_event( time() + 60, 'zv_wix_left' );
	}
} );

/** Put a temporary file into the media library. Returns its address, or '' when it fails. */
function zv_library_add_tmp( $tmp, $file, $alt, $page ) {
	$att = media_handle_sideload( array( 'name' => $file, 'tmp_name' => $tmp ), $page->ID, $page->post_title );
	if ( is_wp_error( $att ) ) {
		wp_delete_file( $tmp );
		return '';
	}
	update_post_meta( $att, '_wp_attachment_image_alt', $alt );
	return (string) wp_get_attachment_url( $att );
}

/** Download a photo from Wix into the media library. Some originals are heavy PNGs; Wix hands them over as JPG. */
function zv_library_add_wix( $wix, $name, $alt, $page ) {
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$tmp = download_url( 'https://static.wixstatic.com/media/' . $wix . '/v1/fit/w_2000,h_2000,q_88,enc_jpg/' . $name . '.jpg', 30 );
	return is_wp_error( $tmp ) ? '' : zv_library_add_tmp( $tmp, $name . '.jpg', $alt, $page );
}

/** Copy a picture that comes with the theme into the media library. */
function zv_library_add_file( $path, $name, $alt, $page ) {
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$file = $name . '.' . pathinfo( $path, PATHINFO_EXTENSION );
	$tmp  = wp_tempnam( $file );
	return $tmp && copy( $path, $tmp ) ? zv_library_add_tmp( $tmp, $file, $alt, $page ) : '';
}

/**
 * Copy the next photo of a page from Wix into the media library and use that copy on the page.
 * One photo per run; books the next run itself. $photos: key => [Wix id, file name, alt text, address in the page].
 */
function zv_copy_next_photo( $page, $photos, $hook, $option ) {
	$tries = (array) get_option( $option, array() );
	foreach ( $photos as $key => $p ) {
		list( $wix, $name, $alt, $url ) = $p;
		if ( false === strpos( $page->post_content, $url ) || ( $tries[ $key ] ?? 0 ) >= 3 ) {
			continue; // copied already, replaced by the editor, or not reachable
		}
		$tries[ $key ] = ( $tries[ $key ] ?? 0 ) + 1;
		update_option( $option, $tries, false );
		wp_schedule_single_event( time() + 10, $hook );
		$new = zv_library_add_wix( $wix, $name, $alt, $page );
		if ( '' === $new ) {
			return;
		}
		clean_post_cache( $page->ID );
		$content = str_replace( $url, $new, get_post( $page->ID )->post_content );
		kses_remove_filters();
		wp_update_post( wp_slash( array( 'ID' => $page->ID, 'post_content' => $content ) ) );
		kses_init();
		return;
	}
}
