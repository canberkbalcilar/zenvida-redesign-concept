<?php
/**
 * Speed. Nothing here changes what a page shows; it changes how fast it arrives.
 *
 *  1. Lighter photos: every photo in the media library gets a WebP copy beside it
 *     (photo-1024x683.jpg → photo-1024x683.jpg.webp), made in the background, a few per minute.
 *     Pages then offer the WebP files to the browser. The original files are never touched;
 *     deleting the .webp files brings everything back to how it was.
 *  2. Early connections: pages with the booking widget open the connection to the booking
 *     system while the page is still loading; brand fonts start loading with the page.
 *  3. A page cache that stays warm: after the cache was emptied, the main pages are opened
 *     once by the site itself, one after another, so the next visitor gets the saved copy.
 *     Each night the cache starts fresh, so dates (events, seasonal texts) are never old.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ------------------------------------------------------------------ 1. WebP copies */

function zv_webp_on() {
	return (bool) apply_filters( 'zv_webp_on', true );
}

/** Every file of a picture in the media library: the original and its smaller sizes. JPEG and PNG only. */
function zv_webp_files( $id ) {
	$mime = (string) get_post_mime_type( $id );
	if ( 'image/jpeg' !== $mime && 'image/png' !== $mime ) {
		return array();
	}
	$main = (string) get_attached_file( $id );
	if ( '' === $main ) {
		return array();
	}
	$dir   = trailingslashit( dirname( $main ) );
	$files = array( $main );
	$meta  = wp_get_attachment_metadata( $id );
	foreach ( (array) ( $meta['sizes'] ?? array() ) as $s ) {
		if ( ! empty( $s['file'] ) ) {
			$files[] = $dir . $s['file'];
		}
	}
	return array_values( array_unique( $files ) );
}

/** Make the missing WebP copies of one picture. Returns how many files were written. */
function zv_webp_make( $id ) {
	$made = 0;
	foreach ( zv_webp_files( $id ) as $file ) {
		$to = $file . '.webp';
		if ( ! is_readable( $file ) || ( file_exists( $to ) && filemtime( $to ) >= filemtime( $file ) ) ) {
			continue;
		}
		$ed = wp_get_image_editor( $file );
		if ( is_wp_error( $ed ) || ! $ed::supports_mime_type( 'image/webp' ) ) {
			continue;
		}
		$ed->set_quality( 76 );
		$tmp = $file . '.zvtmp.webp';
		$res = $ed->save( $tmp, 'image/webp' );
		$out = is_wp_error( $res ) ? '' : (string) ( $res['path'] ?? '' );
		if ( '' === $out || ! file_exists( $out ) ) {
			continue;
		}
		// Keep the copy only when it really is lighter (flat graphics saved as PNG often are not).
		if ( filesize( $out ) > 0 && filesize( $out ) < 0.95 * filesize( $file ) ) {
			rename( $out, $to ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			$made++;
		} else {
			wp_delete_file( $out );
		}
	}
	return $made;
}

// In the background: a few pictures per run, the next run a little later, until all are done.
add_action( 'zv_webp_run', function () {
	if ( ! zv_webp_on() ) {
		return;
	}
	$start = microtime( true );
	$made  = 0;
	$left  = false;
	$ids   = get_posts( array(
		'post_type' => 'attachment', 'post_status' => 'inherit', 'post_mime_type' => array( 'image/jpeg', 'image/png' ),
		'numberposts' => 12, 'fields' => 'ids', 'orderby' => 'ID', 'order' => 'DESC',
		'meta_query' => array( array( 'key' => '_zv_webp', 'compare' => 'NOT EXISTS' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
	) );
	foreach ( $ids as $id ) {
		if ( microtime( true ) - $start > 8 ) {
			$left = true;
			break;
		}
		$made += zv_webp_make( $id );
		update_post_meta( $id, '_zv_webp', time() );
	}
	if ( $made ) {
		update_option( 'zv_webp_new', (int) get_option( 'zv_webp_new', 0 ) + $made, false );
	}
	if ( $left || 12 === count( $ids ) ) {
		wp_schedule_single_event( time() + 30, 'zv_webp_run' );
		return;
	}
	// All done. Pages saved by the page cache still name the old files: let it start again, once.
	if ( (int) get_option( 'zv_webp_new', 0 ) > 0 ) {
		update_option( 'zv_webp_new', 0, false );
		zv_cache_fresh();
	}
} );

function zv_webp_soon( $in = 20 ) {
	if ( zv_webp_on() && ! wp_next_scheduled( 'zv_webp_run' ) ) {
		wp_schedule_single_event( time() + $in, 'zv_webp_run' );
	}
}

// Once after this version arrives, and for every picture added or changed later.
add_action( 'init', function () {
	if ( wp_installing() || '1' === get_option( 'zv_webp_started' ) ) {
		return;
	}
	update_option( 'zv_webp_started', '1', false );
	zv_webp_soon( 60 );
}, 50 );
add_filter( 'wp_generate_attachment_metadata', function ( $meta, $id ) {
	delete_post_meta( $id, '_zv_webp' );
	zv_webp_soon();
	return $meta;
}, 20, 2 );
add_action( 'delete_attachment', function ( $id ) {
	foreach ( zv_webp_files( $id ) as $file ) {
		if ( file_exists( $file . '.webp' ) ) {
			wp_delete_file( $file . '.webp' );
		}
	}
} );

/** The WebP copy of a picture address when there is one, else the address itself. */
function zv_webp_url( $url ) {
	static $up = null, $seen = array();
	$url = (string) $url;
	if ( isset( $seen[ $url ] ) ) {
		return $seen[ $url ];
	}
	if ( null === $up ) {
		$up = wp_upload_dir( null, false );
	}
	$out = $url;
	if ( zv_webp_on() && 0 === strpos( $url, $up['baseurl'] . '/' ) && preg_match( '/\.(jpe?g|png)$/i', $url ) ) {
		$file = $up['basedir'] . substr( $url, strlen( $up['baseurl'] ) ) . '.webp';
		if ( false === strpos( $file, '..' ) && file_exists( $file ) && filesize( $file ) > 0 ) {
			$out = $url . '.webp';
		}
	}
	return $seen[ $url ] = $out;
}

// Every list of sizes the site offers to browsers (the theme's photos and pictures inside posts).
add_filter( 'wp_calculate_image_srcset', function ( $sources ) {
	if ( is_admin() || ! is_array( $sources ) || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ( did_action( 'wp' ) && is_feed() ) ) {
		return $sources;
	}
	foreach ( $sources as $w => $s ) {
		if ( ! empty( $s['url'] ) ) {
			$sources[ $w ]['url'] = zv_webp_url( $s['url'] );
		}
	}
	return $sources;
}, 20 );

// Pictures inside posts: the same safety net the theme's own photos have.
add_filter( 'wp_content_img_tag', function ( $img ) {
	if ( false !== strpos( $img, '.webp' ) && false === strpos( $img, ' onerror=' ) && false !== strpos( $img, ' srcset=' ) ) {
		$img = preg_replace( '/^<img /', '<img onerror="' . ZV_WEBP_FALLBACK . '" ', $img, 1 );
	}
	return $img;
}, 20 );

/* ------------------------------------------------------------------ 2. early connections */

/** Will this page show the booking widget? Asked before the page is drawn. */
function zv_widget_expected() {
	if ( ! function_exists( 'zv_widget_on' ) || ! zv_widget_on() ) {
		return false;
	}
	if ( is_singular( 'ritual' ) ) {
		return true;
	}
	$p = is_singular() ? get_queried_object() : null;
	return $p instanceof WP_Post && false !== strpos( (string) $p->post_content, 'wp:zv/booking-widget' );
}

add_action( 'wp_head', function () {
	// Brand fonts: start loading with the page instead of after the stylesheet was read.
	if ( function_exists( 'zv_brand_fonts' ) ) {
		$f = zv_brand_fonts();
		foreach ( array_filter( array( $f['riccione'], $f['averta'][400] ?? '' ) ) as $url ) {
			echo '<link rel="preload" href="' . esc_url( $url ) . '" as="font" type="font/woff2" crossorigin>' . "\n";
		}
	}
	// Booking widget: its program file and the booking system's answers come from two other servers.
	if ( zv_widget_expected() ) {
		$hosts = array();
		foreach ( array( (string) ( zv_opt( 'widget_js' ) ?: ZV_WIDGET_JS ) => '', (string) ( zv_opt( 'widget_api' ) ?: ZV_WIDGET_API ) => ' crossorigin' ) as $url => $attr ) {
			$p = wp_parse_url( $url );
			if ( ! empty( $p['host'] ) && 'https' === ( $p['scheme'] ?? '' ) && $p['host'] !== wp_parse_url( home_url(), PHP_URL_HOST ) ) {
				$hosts[ 'https://' . $p['host'] ] = $attr;
			}
		}
		foreach ( $hosts as $origin => $attr ) {
			echo '<link rel="preconnect" href="' . esc_url( $origin ) . '"' . $attr . '>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput
		}
	}
}, 1 );

/* ------------------------------------------------------------------ 3. page cache */

// The site's own small services (ticket codes, payment notices, bookings) always answer fresh.
add_filter( 'rest_post_dispatch', function ( $res, $server, $req ) {
	if ( 0 === strpos( (string) $req->get_route(), '/zv/v1/' ) ) {
		do_action( 'litespeed_control_set_nocache', 'zenvida service' );
		if ( $res instanceof WP_HTTP_Response ) {
			$res->header( 'Cache-Control', 'no-store' );
		}
	}
	return $res;
}, 10, 3 );

/** The pages most visitors open first, most important first, in both languages. */
function zv_warm_urls() {
	$urls = array( home_url( '/' ) );
	foreach ( get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'numberposts' => 5, 's' => 'wp:zv/booking-widget', 'search_columns' => array( 'post_content' ), 'fields' => 'ids' ) ) as $id ) {
		$urls[] = get_permalink( $id );
	}
	if ( post_type_exists( 'ritual' ) ) {
		$urls[] = get_post_type_archive_link( 'ritual' );
		if ( function_exists( 'zv_all_rituals' ) ) {
			$rows = zv_all_rituals();
			usort( $rows, fn( $a, $b ) => (int) ( $b['pop'] ?? 0 ) <=> (int) ( $a['pop'] ?? 0 ) );
			foreach ( $rows as $r ) {
				$urls[] = $r['url'];
			}
		}
	}
	$menu = get_nav_menu_locations()['primary'] ?? 0;
	foreach ( $menu ? (array) wp_get_nav_menu_items( $menu ) : array() as $item ) {
		if ( ! empty( $item->url ) && 0 === strpos( $item->url, home_url( '/' ) ) ) {
			$urls[] = $item->url;
		}
	}
	$urls = array_values( array_unique( array_filter( array_map( fn( $u ) => strtok( (string) $u, '#' ), $urls ) ) ) );
	$all  = array();
	foreach ( $urls as $u ) { // English and Spanish side by side, so the top pages of both come first
		$all[] = $u;
		$es    = function_exists( 'zv_tk_url' ) ? zv_tk_url( $u, 'es' ) : $u;
		if ( $es !== $u ) {
			$all[] = $es;
		}
	}
	return array_slice( array_values( array_unique( $all ) ), 0, 80 );
}

/**
 * Empty the page cache (saved pages only; styles, scripts and the server's other caches stay) and
 * open the main pages again. False when this server has no page cache.
 */
function zv_cache_fresh() {
	if ( ! has_action( 'litespeed_purge' ) ) {
		return false;
	}
	do_action( 'litespeed_purge', '*' );
	zv_warm_soon();
	return true;
}

function zv_warm_soon() {
	if ( zv_demo() || ! has_action( 'litespeed_purge' ) ) {
		return; // no page cache on this server
	}
	update_option( 'zv_warm_at', -1, false );
	if ( ! wp_next_scheduled( 'zv_warm' ) ) {
		wp_schedule_single_event( time() + 45, 'zv_warm' );
	}
}
add_action( 'litespeed_purged_all', 'zv_warm_soon' );

// One page at a time, never two at once: the hosting plan is small.
add_action( 'zv_warm', function () {
	$urls  = zv_warm_urls();
	$at    = (int) get_option( 'zv_warm_at', -1 );
	$start = microtime( true );
	// The same request a phone or computer browser sends, so the copy saved is the one visitors get.
	$ask   = array(
		'timeout' => 15, 'redirection' => 0, 'user-agent' => 'Mozilla/5.0 (compatible; ZenVida page cache)',
		'headers' => array( 'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,*/*;q=0.8', 'Accept-Encoding' => 'br, gzip' ),
	);
	if ( $at < 0 ) {
		// A clean-up asked for by a background job reaches the page cache with the next page that is
		// really built. This address is never saved, so it always is one.
		wp_remote_get( add_query_arg( 'zv_fresh', time(), home_url( '/' ) ), $ask );
		$at = 0;
		update_option( 'zv_warm_at', 0, false );
	}
	while ( $at < count( $urls ) && microtime( true ) - $start < 20 ) {
		wp_remote_get( $urls[ $at ], $ask );
		$at++;
		update_option( 'zv_warm_at', $at, false );
		usleep( 300000 );
	}
	if ( $at < count( $urls ) ) {
		wp_schedule_single_event( time() + 40, 'zv_warm' );
	}
} );

// Every night, shortly after midnight in Madrid: a fresh start, then the main pages again.
add_action( 'init', function () {
	if ( wp_installing() || wp_next_scheduled( 'zv_night' ) ) {
		return;
	}
	$t = new DateTime( 'tomorrow 00:10', new DateTimeZone( zv_tz() ) );
	wp_schedule_event( $t->getTimestamp(), 'daily', 'zv_night' );
}, 50 );
add_action( 'zv_night', 'zv_cache_fresh' );

// The address the warm-up opens first is never kept by the page cache.
add_action( 'init', function () {
	if ( isset( $_GET['zv_fresh'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		do_action( 'litespeed_control_set_nocache', 'zenvida warm-up' );
	}
}, 5 );
