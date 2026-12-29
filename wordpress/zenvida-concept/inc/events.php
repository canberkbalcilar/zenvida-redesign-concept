<?php
/**
 * Events: workshops, open days, special weeks…
 *
 * Admin: Events → Add new event. A short form (photo, dates in Madrid time, place,
 * price, places, button) and a plain text editor for the description.
 * Site: /events/ lists what is coming up (past events folded away), each event has
 * its own page with "Add to calendar", and the "Upcoming events" block can go on any page.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ------------------------------------------------------------- post type */

add_action( 'init', function () {
	register_post_type( 'zv_event', array(
		'labels'        => array(
			'name'          => 'Events',
			'singular_name' => 'Event',
			'menu_name'     => 'Events',
			'all_items'     => 'All events',
			'add_new'       => 'Add new event',
			'add_new_item'  => 'Add new event',
			'edit_item'     => 'Edit event',
			'view_item'     => 'View event',
			'not_found'     => 'No events yet. Click "Add new event" to create one.',
		),
		'public'        => true,
		'show_in_rest'  => false, // plain form + classic text editor
		'menu_icon'     => 'dashicons-calendar-alt',
		'menu_position' => 6,
		'has_archive'   => 'events',
		'rewrite'       => array( 'slug' => 'events', 'with_front' => false ),
		'supports'      => array( 'title', 'editor', 'revisions' ),
	) );
} );

add_filter( 'enter_title_here', fn( $t, $post ) => 'zv_event' === $post->post_type ? 'Event name, e.g. Reflexology for beginners' : $t, 10, 2 );

function zv_event_defaults() {
	return array( 'image' => '', 'label' => '', 'summary' => '', 'start' => '', 'end' => '', 'location' => '', 'price' => '', 'places' => '', 'soldout' => '', 'btn' => '', 'url' => '', 'cancelled' => '' );
}

function zv_event( $id ) {
	$m = get_post_meta( $id, 'zv_event', true );
	return apply_filters( 'zv_event', wp_parse_args( is_array( $m ) ? $m : array(), zv_event_defaults() ), $id ); // tickets fill in price and places (inc/tickets.php)
}

/** [start, end] as Unix time. No end = the start day until 23:59. */
function zv_event_times( $e ) {
	$s = zv_popup_time( $e['start'] );
	$x = zv_popup_time( $e['end'] );
	if ( $s && ( ! $x || $x < $s ) ) {
		$x = ( new DateTimeImmutable( '@' . $s ) )->setTimezone( wp_timezone() )->setTime( 23, 59 )->getTimestamp();
	}
	return array( $s, $x );
}

/** upcoming | now | past */
function zv_event_state( $e ) {
	list( $s, $x ) = zv_event_times( $e );
	$t = time();
	return $x && $x < $t ? 'past' : ( $s && $s <= $t ? 'now' : 'upcoming' );
}

/** "Saturday 5 December · 18:30–20:00" or "1 December – 24 December" (Madrid time). */
function zv_event_when( $e, $short = false ) {
	list( $s, $x ) = zv_event_times( $e );
	if ( ! $s ) {
		return 'Date to be announced';
	}
	$same    = wp_date( 'Ymd', $s ) === wp_date( 'Ymd', $x );
	$timed   = '00:00' !== wp_date( 'H:i', $s );
	$endtime = $e['end'] && '23:59' !== wp_date( 'H:i', $x );
	if ( $same ) {
		$day = wp_date( $short ? 'D j M' : 'l j F', $s );
		return $day . ( $timed ? ' · ' . wp_date( 'H:i', $s ) . ( $endtime ? '–' . wp_date( 'H:i', $x ) : '' ) : '' );
	}
	$f = $short ? 'j M' : 'j F';
	return wp_date( $f, $s ) . ' – ' . wp_date( $f, $x );
}

/** The event name as plain text (no HTML entities) for WhatsApp, calendars and Google. */
function zv_event_name( $post ) {
	return trim( wp_strip_all_tags( html_entity_decode( wp_strip_all_tags( get_the_title( $post ) ), ENT_QUOTES, 'UTF-8' ) ) ); // plain text, no tags: TranslatePress wraps titles on Spanish pages
}

function zv_event_location( $e ) {
	return $e['location'] ?: trim( zv_opt( 'address1' ) . ', Madrid' );
}

/** Book button: the event's own link, or a WhatsApp message with the event's name and date. */
function zv_event_button( $post, $e ) {
	if ( $e['url'] ) {
		return $e['url'];
	}
	$msg = sprintf( "Hi! I'd like to join \"%s\" (%s).", zv_event_name( $post ), zv_event_when( $e, true ) );
	return 'https://wa.me/' . preg_replace( '/\D/', '', zv_opt( 'whatsapp' ) ) . '?text=' . rawurlencode( $msg );
}

/** Published, switched-on events. $scope: upcoming (incl. happening now) | past. */
function zv_events( $scope = 'upcoming', $limit = -1, $exclude = 0 ) {
	$out = array();
	foreach ( get_posts( array( 'post_type' => 'zv_event', 'post_status' => 'publish', 'numberposts' => 200, 'exclude' => $exclude ? array( $exclude ) : array() ) ) as $p ) {
		if ( get_post_meta( $p->ID, 'zv_hidden', true ) ) {
			continue;
		}
		$e     = zv_event( $p->ID );
		$state = zv_event_state( $e );
		if ( ( 'past' === $scope ) === ( 'past' === $state ) ) {
			$out[] = array( $p, $e, $state, zv_event_times( $e )[0] );
		}
	}
	usort( $out, fn( $a, $b ) => 'past' === $scope ? $b[3] <=> $a[3] : $a[3] <=> $b[3] );
	return $limit > 0 ? array_slice( $out, 0, $limit ) : $out;
}

function zv_event_card( $row ) {
	list( $p, $e, $state, $s ) = $row;
	$img   = $e['image'];
	$badge = $e['cancelled'] ? zv__( 'Cancelled' ) : ( $e['soldout'] ? 'Fully booked' : ( 'now' === $state ? 'On now' : '' ) );
	$meta  = array_filter( array( $e['label'], zv_event_when( $e, true ) ) );
	$foot  = $e['cancelled'] ? array( zv__( 'Cancelled' ) ) : array_filter( array( $e['price'], $e['places'] && ! $e['soldout'] ? $e['places'] : '' ) );
	return '<a class="ev ev-' . esc_attr( $state ) . '" href="' . esc_url( get_permalink( $p ) ) . '">'
		. '<div class="ev-img">' . zv_image( $img, array( 'sizes' => ZV_SIZES_CARD ) )
		. ( $s ? '<span class="ev-date"><b>' . esc_html( wp_date( 'j', $s ) ) . '</b>' . esc_html( wp_date( 'M', $s ) ) . '</span>' : '' )
		. ( $badge ? '<span class="ev-badge">' . zv_e( $badge ) . '</span>' : '' ) . '</div>'
		. '<div class="ev-body"><span class="k">' . zv_e( implode( ' · ', $meta ) ) . '</span><h2>' . zv_e( get_the_title( $p ) ) . '</h2>'
		. ( $e['summary'] ? '<p>' . zv_e( $e['summary'] ) . '</p>' : '' )
		. '<div class="ev-foot"><span>' . zv_e( implode( ' · ', $foot ) ) . '</span><span class="go">Details →</span></div></div></a>';
}

function zv_event_grid( $rows ) {
	return '<div class="ev-grid">' . implode( '', array_map( 'zv_event_card', $rows ) ) . '</div>';
}

/* ------------------------------------------------- "Upcoming events" block */

add_action( 'init', function () {
	zv_register( 'events', 'Upcoming events', 'calendar-alt', array( 'count' => 3, 'empty' => 'New events are coming soon. Follow us on Instagram to hear first.' ), 'zv_render_events', array( 'parent' => array( 'zv/section' ) ) );
}, 20 );

function zv_render_events( $a ) {
	$rows = zv_events( 'upcoming', max( 1, (int) $a['count'] ) );
	return $rows ? zv_event_grid( $rows ) : '<p class="ev-empty">' . zv_e( $a['empty'] ) . '</p>';
}

/* ---------------------------------------------- calendar file, Google data */

add_action( 'template_redirect', function () {
	if ( ! is_singular( 'zv_event' ) || ! isset( $_GET['ics'] ) ) { // phpcs:ignore
		return;
	}
	$p = get_queried_object();
	$e = zv_event( $p->ID );
	list( $s, $x ) = zv_event_times( $e );
	if ( ! $s ) {
		return;
	}
	$esc = fn( $t ) => str_replace( array( '\\', ';', ',', "\n" ), array( '\\\\', '\;', '\,', '\n' ), wp_strip_all_tags( $t ) );
	$utc = fn( $t ) => gmdate( 'Ymd\THis\Z', $t );
	nocache_headers();
	header( 'Content-Type: text/calendar; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( $p->post_name ) . '.ics"' );
	echo implode( "\r\n", array(
		'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//ZenVida//Events//EN', 'CALSCALE:GREGORIAN', 'BEGIN:VEVENT',
		'UID:zvevent-' . $p->ID . '@' . wp_parse_url( home_url(), PHP_URL_HOST ),
		'DTSTAMP:' . $utc( time() ), 'DTSTART:' . $utc( $s ), 'DTEND:' . $utc( $x ),
		'SUMMARY:' . $esc( zv_event_name( $p ) ),
		'DESCRIPTION:' . $esc( ( $e['summary'] ? $e['summary'] . ' ' : '' ) . get_permalink( $p ) ),
		'LOCATION:' . $esc( zv_event_location( $e ) ),
		'URL:' . get_permalink( $p ),
		'END:VEVENT', 'END:VCALENDAR', '',
	) ); // phpcs:ignore
	exit;
} );

function zv_event_gcal( $p, $e ) {
	list( $s, $x ) = zv_event_times( $e );
	return add_query_arg( array(
		'action'   => 'TEMPLATE',
		'text'     => rawurlencode( zv_event_name( $p ) ),
		'dates'    => gmdate( 'Ymd\THis\Z', $s ) . '/' . gmdate( 'Ymd\THis\Z', $x ),
		'details'  => rawurlencode( ( $e['summary'] ? $e['summary'] . "\n" : '' ) . get_permalink( $p ) ),
		'location' => rawurlencode( zv_event_location( $e ) ),
	), 'https://calendar.google.com/calendar/render' );
}

/** The event for Google (date, place, price): a node of the page's structured data (inc/schema.php). */
function zv_event_schema( $p ) {
	$e = zv_event( $p->ID );
	list( $s, $x ) = zv_event_times( $e );
	if ( ! $s ) {
		return null;
	}
	$url  = zv_sd_url( get_permalink( $p ) );
	$own  = ! $e['location'];
	$data = array(
		'@type'               => 'Event',
		'@id'                 => $url . '#event',
		'name'                => zv_sd_text( zv_event_name( $p ) ),
		'startDate'           => wp_date( 'c', $s ),
		'endDate'             => wp_date( 'c', $x ),
		'eventStatus'         => $e['cancelled'] ? 'https://schema.org/EventCancelled' : 'https://schema.org/EventScheduled',
		'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
		'location'            => $own ? array( '@type' => 'Place', 'name' => 'ZenVida', 'address' => zv_sd_address() ) : array( '@type' => 'Place', 'name' => $e['location'], 'address' => $e['location'] ),
		'description'         => zv_sd_text( $e['summary'] ?: wp_trim_words( wp_strip_all_tags( $p->post_content ), 40 ) ),
		'organizer'           => array( '@id' => zv_sd_id( 'business' ) ),
		'url'                 => $url,
	);
	if ( $e['image'] ) {
		$data['image'] = array( $e['image'] );
	}
	if ( ! $e['cancelled'] && ( preg_match( '/(\d+(?:[.,]\d+)?)/', (string) $e['price'], $m ) || preg_match( '/free|gratis/i', (string) $e['price'] ) ) ) {
		$data['offers'] = array( '@type' => 'Offer', 'price' => isset( $m[1] ) ? str_replace( ',', '.', $m[1] ) : '0', 'priceCurrency' => 'EUR', 'url' => $url, 'availability' => $e['soldout'] ? 'https://schema.org/SoldOut' : 'https://schema.org/InStock', 'validFrom' => get_post_time( 'c', true, $p ) );
	}
	return $data;
}

// Hidden events are not shown to visitors.
add_action( 'template_redirect', function () {
	if ( is_singular( 'zv_event' ) && get_post_meta( get_queried_object_id(), 'zv_hidden', true ) && ! current_user_can( 'edit_post', get_queried_object_id() ) ) {
		global $wp_query;
		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
	}
}, 5 );

add_filter( 'document_title_parts', function ( $parts ) {
	if ( defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) ) {
		return $parts;
	}
	if ( is_post_type_archive( 'zv_event' ) ) {
		$parts['title'] = zv_tr( zv_opt( 'events_title' ) ) . ' ' . zv__( 'at ZenVida Madrid' );
	} elseif ( is_singular( 'zv_event' ) ) {
		$parts['title'] = zv_tr( get_the_title() ) . ' · ' . zv_event_when( zv_event( get_queried_object_id() ), true );
	}
	return $parts;
}, 20 );

/* ------------------------------------------------------------------ admin */

// The form sits right under the event name; the description editor comes after it.
add_action( 'edit_form_after_title', function ( $post ) {
	if ( 'zv_event' !== $post->post_type ) {
		return;
	}
	wp_nonce_field( 'zv_event', 'zv_event_nonce' );
	$e = zv_event( $post->ID );
	$n = fn( $k ) => 'zv_event[' . $k . ']';
	?>
	<div class="postbox zv-event-box"><div class="inside zv-box">
		<div class="zv-visible">
			<label class="zv-switch"><input type="checkbox" name="zv_event_visible" value="1" <?php checked( ! get_post_meta( $post->ID, 'zv_hidden', true ) ); ?>><span></span></label>
			<div><b>Show on the website</b><br><span class="description">Past events move to "Past events" by themselves. Switch off to hide this event completely.</span></div>
		</div>

		<h3>1. When</h3>
		<p class="zv-inline">
			<label>Starts <input type="datetime-local" name="<?php echo esc_attr( $n( 'start' ) ); ?>" value="<?php echo esc_attr( $e['start'] ); ?>" required></label>
			<label>Ends <input type="datetime-local" name="<?php echo esc_attr( $n( 'end' ) ); ?>" value="<?php echo esc_attr( $e['end'] ); ?>"></label>
		</p>
		<p class="description">Madrid time. For a several-day event (e.g. a special week), set the first and last day. Leave "Ends" empty for a one-day event.</p>

		<h3>2. About the event</h3>
		<div class="zv-popup-grid">
			<div><?php zv_media_field( $n( 'image' ), $e['image'], 'Photo', 'Landscape photos look best.' ); ?></div>
			<div>
				<p><label class="zv-label">Type (small label)</label>
					<input type="text" class="regular-text" list="zv-event-types" name="<?php echo esc_attr( $n( 'label' ) ); ?>" value="<?php echo esc_attr( $e['label'] ); ?>" placeholder="e.g. Workshop">
					<datalist id="zv-event-types"><option value="Workshop"><option value="Open day"><option value="Special week"><option value="Group session"><option value="Couples evening"><option value="Holiday opening"></datalist></p>
				<p><label class="zv-label">Short summary (for the events list)</label>
					<textarea class="widefat" rows="2" name="<?php echo esc_attr( $n( 'summary' ) ); ?>" placeholder="One or two sentences."><?php echo esc_textarea( $e['summary'] ); ?></textarea></p>
				<p><label class="zv-label">Place</label>
					<input type="text" class="widefat" name="<?php echo esc_attr( $n( 'location' ) ); ?>" value="<?php echo esc_attr( $e['location'] ); ?>" placeholder="<?php echo esc_attr( zv_event_location( zv_event_defaults() ) ); ?> (our studio)"></p>
			</div>
		</div>

		<h3>3. Price and booking</h3>
		<?php zv_tk_editor( $post ); // tickets sold on the site (inc/tickets-admin.php) ?>
		<div class="zv-tk-button-mode">
		<p class="zv-inline">
			<label>Price <input type="text" name="<?php echo esc_attr( $n( 'price' ) ); ?>" value="<?php echo esc_attr( $e['price'] ); ?>" placeholder="e.g. €35 or Free"></label>
			<label>Places <input type="text" name="<?php echo esc_attr( $n( 'places' ) ); ?>" value="<?php echo esc_attr( $e['places'] ); ?>" placeholder="e.g. 8 places"></label>
			<label><input type="checkbox" name="<?php echo esc_attr( $n( 'soldout' ) ); ?>" value="1" <?php checked( (bool) $e['soldout'] ); ?>> Fully booked</label>
		</p>
		<p class="zv-inline">
			<label>Button text <input type="text" name="<?php echo esc_attr( $n( 'btn' ) ); ?>" value="<?php echo esc_attr( $e['btn'] ); ?>" placeholder="Reserve your place"></label>
			<label>Button goes to <input type="text" name="<?php echo esc_attr( $n( 'url' ) ); ?>" value="<?php echo esc_attr( $e['url'] ); ?>" placeholder="Empty = WhatsApp message" style="min-width:280px"></label>
		</p>
		<p class="description">Leave the link empty and the button opens WhatsApp with a ready message: event name and date.</p>
		</div>

		<h3>4. Description</h3>
		<p class="description" style="margin-top:-4px">Everything about the event, in the editor below: what happens, what to bring, who it is for. You can add photos and lists.</p>
	</div></div>
	<?php
} );

add_action( 'save_post_zv_event', function ( $id ) {
	if ( ! zv_box_can_save( $id, 'zv_event_nonce', 'zv_event' ) ) {
		return;
	}
	$in = (array) wp_unslash( $_POST['zv_event'] ?? array() );
	$dt = fn( $v ) => preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', (string) $v ) ? $v : '';
	update_post_meta( $id, 'zv_event', array(
		'image'    => esc_url_raw( $in['image'] ?? '' ),
		'label'    => sanitize_text_field( $in['label'] ?? '' ),
		'summary'  => sanitize_textarea_field( $in['summary'] ?? '' ),
		'start'    => $dt( $in['start'] ?? '' ),
		'end'      => $dt( $in['end'] ?? '' ),
		'location' => sanitize_text_field( $in['location'] ?? '' ),
		'price'    => sanitize_text_field( $in['price'] ?? '' ),
		'places'   => sanitize_text_field( $in['places'] ?? '' ),
		'soldout'  => empty( $in['soldout'] ) ? '' : '1',
		'btn'      => sanitize_text_field( $in['btn'] ?? '' ),
		'url'      => esc_url_raw( $in['url'] ?? '' ),
	) );
	update_post_meta( $id, 'zv_hidden', empty( $_POST['zv_event_visible'] ) ? '1' : '' );
	update_post_meta( $id, 'zv_event_start', zv_popup_time( $dt( $in['start'] ?? '' ) ) ); // for sorting the admin list
} );

add_action( 'admin_notices', function () {
	$s = get_current_screen();
	if ( $s && 'zv_event' === $s->id && ! empty( $_GET['post'] ) ) { // phpcs:ignore
		$e = zv_event( absint( $_GET['post'] ) ); // phpcs:ignore
		if ( ! $e['start'] ) {
			echo '<div class="notice notice-warning"><p>This event has no start date yet, so it shows as "Date to be announced".</p></div>';
		} elseif ( $e['end'] && zv_popup_time( $e['end'] ) < zv_popup_time( $e['start'] ) ) {
			echo '<div class="notice notice-error"><p><b>The end is before the start.</b> Please check the dates.</p></div>';
		}
	}
} );

add_filter( 'post_updated_messages', function ( $m ) {
	global $post;
	$view = $post ? ' <a href="' . esc_url( get_permalink( $post ) ) . '">View event</a>' : '';
	$m['zv_event'] = array_fill( 0, 11, 'Event saved.' . $view );
	$m['zv_event'][6] = 'Event published.' . $view;
	return $m;
} );

add_filter( 'manage_zv_event_posts_columns', fn( $c ) => array( 'cb' => $c['cb'], 'zv_thumb' => 'Photo', 'title' => 'Event', 'zve_when' => 'When', 'zve_state' => 'Status', 'zv_visible' => 'On website' ) );
add_action( 'manage_zv_event_posts_custom_column', function ( $col, $id ) {
	$e = zv_event( $id );
	if ( 'zv_thumb' === $col ) {
		echo $e['image'] ? '<img class="zv-thumb" src="' . esc_url( zv_thumb_url( $e['image'] ) ) . '" alt="">' : '<span class="zv-thumb empty"></span>';
	} elseif ( 'zve_when' === $col ) {
		echo esc_html( zv_event_when( $e, true ) );
	} elseif ( 'zve_state' === $col ) {
		$st = array( 'upcoming' => array( 'scheduled', 'Upcoming' ), 'now' => array( 'live', 'On now' ), 'past' => array( 'ended', 'Past' ) )[ zv_event_state( $e ) ];
		echo '<span class="zvp-status zvp-' . esc_attr( $st[0] ) . '">' . esc_html( $st[1] ) . '</span>' . ( $e['soldout'] ? ' <span class="zvp-status zvp-off">Fully booked</span>' : '' );
	} elseif ( 'zv_visible' === $col ) {
		printf( '<label class="zv-switch" title="Show or hide on the website"><input type="checkbox" data-zv-visible="%d" %s><span></span></label>', (int) $id, checked( ! get_post_meta( $id, 'zv_hidden', true ) && 'publish' === get_post_status( $id ), true, false ) );
	}
}, 10, 2 );

// Admin list: newest dates first.
add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() && $q->is_main_query() && 'zv_event' === $q->get( 'post_type' ) && ! $q->get( 'orderby' ) ) {
		$q->set( 'meta_query', array(
			'relation' => 'OR',
			'zv_start' => array( 'key' => 'zv_event_start', 'compare' => 'EXISTS', 'type' => 'NUMERIC' ),
			array( 'key' => 'zv_event_start', 'compare' => 'NOT EXISTS' ),
		) );
		$q->set( 'orderby', array( 'zv_start' => 'DESC', 'date' => 'DESC' ) );
	}
} );

/**
 * One-time (1.36.15): Spanish for the "no events" texts on an existing site
 * (they were never seen while the sample events were online).
 */
add_action( 'init', function () {
	if ( wp_installing() || ! get_option( 'zv_seeded' ) || '1' === get_option( 'zv_events_empty_v' ) ) {
		return;
	}
	update_option( 'zv_events_empty_v', '1' );
	if ( ! function_exists( 'zv_es_ready' ) || ! zv_es_ready() ) {
		return;
	}
	$file = get_template_directory() . '/inc/data/es.json';
	$json = file_exists( $file ) ? (array) json_decode( (string) file_get_contents( $file ), true ) : array(); // phpcs:ignore
	$have = zv_tr_dictionary();
	$need = array();
	foreach ( array( 'Nothing planned right now', 'New events are coming soon. Follow us on Instagram or sign up to the newsletter to hear first.', 'New events are coming soon. Follow us on Instagram to hear first.' ) as $en ) {
		if ( isset( $json[ $en ] ) && '' === (string) ( $have[ $en ] ?? '' ) ) {
			$need[] = $en;
		}
	}
	if ( $need ) {
		$write = array();
		foreach ( zv_tx_insert( $need ) as $en => $id ) {
			$write[ $id ] = (string) $json[ $en ];
		}
		zv_tx_write( $write );
	}
}, 41 );

/* ------------------------------------------------- Events → Events page (admin) */

add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=zv_event', 'Events page', 'Events page', 'edit_others_posts', 'zv-events-page', 'zv_events_page_screen' );
}, 25 );

/** Title, intro and Google texts of the list of all events (kept with the site settings). */
function zv_events_page_screen() {
	$url = get_post_type_archive_link( 'zv_event' );
	?>
	<div class="wrap zvt zvj">
		<h1>Events page</h1>
		<p class="zvj-intro">The top of the page that lists all events<?php if ( $url ) : ?>: <a href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener">see the page ↗</a><?php endif; ?>. The events themselves are added under <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=zv_event' ) ); ?>">Events</a>.</p>
		<?php if ( isset( $_GET['saved'] ) ) : // phpcs:ignore ?>
			<div class="notice notice-success inline zvj-saved"><p><b>Saved.</b> The events page now shows your changes.</p></div>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="zv_events_page">
			<?php wp_nonce_field( 'zv_events_page' ); ?>
			<section class="zvj-card">
				<h2><span class="zvj-step">1</span> Top of the page</h2>
				<label class="zvj-field"><span>Title</span><input type="text" name="events_title" value="<?php echo esc_attr( zv_opt( 'events_title' ) ); ?>"></label>
				<label class="zvj-field"><span>Intro</span><small>One or two sentences under the title. Leave it empty to show nothing.</small><textarea name="events_intro" rows="2"><?php echo esc_textarea( zv_opt( 'events_intro' ) ); ?></textarea></label>
				<label class="zvj-field"><span>Text when nothing is planned</span><textarea name="events_empty" rows="2"><?php echo esc_textarea( zv_opt( 'events_empty' ) ); ?></textarea></label>
			</section>
			<section class="zvj-card">
				<h2><span class="zvj-step">2</span> In Google</h2>
				<p class="zvj-help">How this page appears in Google search results. Each event has its own box for this, at the bottom of its edit screen.</p>
				<label class="zvj-field"><span>Title in Google</span><small>The whole title as Google shows it, up to 60 characters. Empty = the title above, followed by "at ZenVida Madrid".</small><input type="text" name="seo_events_title" value="<?php echo esc_attr( zv_opt( 'seo_events_title' ) ); ?>"></label>
				<label class="zvj-field"><span>Description in Google</span><small>150 to 160 characters.</small><textarea name="seo_events_desc" rows="3"><?php echo esc_textarea( zv_opt( 'seo_events_desc' ) ); ?></textarea></label>
			</section>
			<?php if ( function_exists( 'zv_es_ready' ) && zv_es_ready() ) : ?>
				<p class="zvj-help zvj-es"><span class="dashicons dashicons-translation" aria-hidden="true"></span> New or changed texts need a Spanish version too: after saving, open <a href="<?php echo esc_url( admin_url( 'admin.php?page=zv-translations' ) ); ?>">Translations</a> and search for them.</p>
			<?php endif; ?>
			<p><button type="submit" class="button button-primary button-hero">Save changes</button></p>
		</form>
	</div>
	<?php
}

add_action( 'admin_post_zv_events_page', function () {
	check_admin_referer( 'zv_events_page' );
	if ( ! current_user_can( 'edit_others_posts' ) ) {
		wp_die( 'Not allowed.', 403 );
	}
	$in   = wp_unslash( $_POST ); // phpcs:ignore
	$part = array();
	foreach ( array( 'events_title', 'events_intro', 'events_empty', 'seo_events_title', 'seo_events_desc' ) as $k ) {
		if ( isset( $in[ $k ] ) ) {
			$part[ $k ] = (string) $in[ $k ];
		}
	}
	zv_settings_put( $part );
	wp_safe_redirect( admin_url( 'edit.php?post_type=zv_event&page=zv-events-page&saved=1' ) );
	exit;
} );
