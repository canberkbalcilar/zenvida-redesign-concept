<?php
/**
 * Guest lists from the old (Wix) website.
 *
 * Events → Import guests: a guest list exported on the old website (event → Guests →
 * export) becomes bookings of an event here, so the people show under Events → Guests
 * with their ticket, what they paid and whether they were checked in.
 *
 * Nothing here sends email, charges or refunds anyone, or touches Mailchimp. A file can
 * be loaded twice: bookings that are already here are skipped.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=zv_event', 'Import guests', 'Import guests', 'manage_options', 'zv-guest-import', 'zv_tk_import_page' );
}, 31 );

/** "€26.91", "26,91 €", "€5 - CODE10" (the amount before the dash) as cents. */
function zv_import_cents( $v ) {
	$v = explode( ' - ', trim( (string) $v ) )[0];
	$v = str_replace( ',', '.', preg_replace( '/[^\d.,]/', '', $v ) );
	return (int) round( 100 * (float) $v );
}

/** The value of the first column whose name is one of these, or has one of these words. */
function zv_import_pick( $row, $names, $not = array() ) {
	foreach ( $names as $n ) {
		if ( isset( $row[ $n ] ) ) {
			return trim( (string) $row[ $n ] );
		}
	}
	foreach ( $row as $col => $value ) {
		foreach ( $names as $n ) {
			if ( false === strpos( $col, $n ) ) {
				continue;
			}
			foreach ( $not as $x ) {
				if ( false !== strpos( $col, $x ) ) {
					continue 2;
				}
			}
			return trim( (string) $value );
		}
	}
	return '';
}

/** A phone number as the old website exports it ('+34 600...). */
function zv_import_phone( $v ) {
	return trim( ltrim( trim( (string) $v ), "'" ) );
}

/** A date of the old website's files as Unix time (no zone in the text = Madrid time). */
function zv_import_time( $v ) {
	$v = trim( (string) $v );
	if ( '' === $v ) {
		return 0;
	}
	$d = date_create( $v, wp_timezone() );
	return $d ? $d->getTimestamp() : 0;
}

/**
 * Load the rows of a guest list into an event. One row is one ticket; rows with the same
 * order number are one booking. Returns counts: orders, guests, dupes, bad.
 */
function zv_tk_import_guests( $event_id, $rows ) {
	$res    = array( 'orders' => 0, 'guests' => 0, 'dupes' => 0, 'bad' => 0 );
	$groups = array();
	foreach ( $rows as $i => $r ) {
		$num = zv_import_pick( $r, array( 'order number', 'order no', 'order' ), array( 'date' ) );
		$groups[ '' !== $num ? $num : "\0row" . $i ][] = $r;
	}
	$cfg   = zv_tk_cfg( $event_id );
	$types = array(); // lowercased name => id
	foreach ( $cfg['types'] as $t ) {
		$types[ strtolower( $t['name'] ) ] = $t['id'];
	}
	$touched = false;
	$made    = array(); // ticket types this import added: id => guests
	foreach ( $groups as $num => $rs ) {
		$first  = $rs[0];
		$state  = strtolower( zv_import_pick( $first, array( 'payment status', 'status' ) ) );
		$email  = sanitize_email( zv_import_pick( $first, array( 'email', 'mail' ) ) );
		$when   = zv_import_time( zv_import_pick( $first, array( 'order date', 'date' ) ) );
		$number = 0 === strpos( (string) $num, "\0row" ) ? 'OLD-' . strtoupper( substr( md5( $email . '|' . $when . '|' . implode( '|', $first ) ), 0, 8 ) ) : sanitize_text_field( (string) $num );
		if ( preg_match( '/pend|declin|cancel|fail|void|offline/', $state ) || ( '' === $email && '' === zv_import_pick( $first, array( 'guest first name', 'first' ) ) ) ) {
			$res['bad'] += count( $rs );
			continue;
		}
		if ( get_posts( array( 'post_type' => 'zv_order', 'post_status' => 'any', 'title' => $number, 'numberposts' => 1, 'fields' => 'ids' ) ) ) {
			$res['dupes'] += count( $rs );
			continue;
		}
		$lines  = array();
		$guests = array();
		$total  = 0;
		$off    = 0;
		$code   = '';
		$has    = false;
		foreach ( $rs as $k => $r ) {
			$tname = sanitize_text_field( zv_import_pick( $r, array( 'ticket type', 'ticket name' ) ) ) ?: 'Ticket';
			$key   = strtolower( $tname );
			$unit  = zv_import_cents( zv_import_pick( $r, array( 'ticket price' ) ) );
			if ( ! isset( $types[ $key ] ) ) {
				$types[ $key ]  = 't' . strtolower( wp_generate_password( 6, false ) );
				$cfg['types'][] = array( 'id' => $types[ $key ], 'name' => $tname, 'price' => $unit, 'places' => 0, 'close' => 'start' );
				$touched        = true;
				$made[ $types[ $key ] ] = 0;
			}
			if ( ! isset( $lines[ $key ] ) ) {
				$lines[ $key ] = array( 't' => $types[ $key ], 'name' => $tname, 'qty' => 0, 'unit' => $unit );
			}
			$lines[ $key ]['qty']++;
			$paid = zv_import_pick( $r, array( 'total ticket price' ) );
			$cut  = zv_import_pick( $r, array( 'coupon' ) );
			$has  = $has || '' !== $paid;
			$total += zv_import_cents( $paid );
			$off   += zv_import_cents( $cut );
			if ( '' === $code && false !== strpos( $cut, ' - ' ) ) {
				$code = sanitize_text_field( trim( explode( ' - ', $cut, 2 )[1] ) );
			}
			$in       = strtolower( zv_import_pick( $r, array( 'checked in', 'checked-in', 'check-in' ) ) );
			$guests[] = array(
				'n'     => sanitize_text_field( zv_import_pick( $r, array( 'ticket number' ) ) ) ?: $number . '-' . ( $k + 1 ),
				't'     => $types[ $key ],
				'tname' => $tname,
				'name'  => sanitize_text_field( trim( zv_import_pick( $r, array( 'guest first name', 'first name', 'first' ) ) . ' ' . zv_import_pick( $r, array( 'guest last name', 'last name', 'last' ) ) ) ),
				'in'    => preg_match( '/^(yes|true|1|s[ií])/', $in ) ? ( $when ?: time() ) : 0,
			);
		}
		$sub = array_sum( array_map( fn( $l ) => $l['unit'] * $l['qty'], $lines ) );
		if ( ! $has ) {
			$total = max( 0, $sub - $off );
		}
		$id = wp_insert_post( array( 'post_type' => 'zv_order', 'post_status' => 'publish', 'post_title' => $number, 'post_date' => wp_date( 'Y-m-d H:i:s', $when ?: time() ) ) );
		if ( ! $id || is_wp_error( $id ) ) {
			$res['bad'] += count( $rs );
			continue;
		}
		zv_tk_save_order( array(
			'id'         => $id,
			'event'      => (int) $event_id,
			'status'     => false !== strpos( $state, 'refund' ) ? 'refunded' : 'paid',
			'token'      => wp_generate_password( 24, false ),
			'lines'      => array_values( $lines ),
			'code'       => $code,
			'discount'   => min( $off, $sub ),
			'subtotal'   => $sub,
			'total'      => $total,
			'iva_rate'   => (int) $cfg['iva'],
			'buyer'      => array(
				'first' => sanitize_text_field( zv_import_pick( $first, array( 'guest first name', 'first name', 'first' ) ) ),
				'last'  => sanitize_text_field( zv_import_pick( $first, array( 'guest last name', 'last name', 'last' ) ) ),
				'email' => $email,
				'phone' => sanitize_text_field( zv_import_phone( zv_import_pick( $first, array( 'phone', 'whatsapp', 'tel' ) ) ) ),
			),
			'guests'     => $guests,
			'news'       => false,
			'answer'     => '',
			'lang'       => 'en',
			'created'    => $when ?: time(),
			'held_until' => 0,
			'paid_at'    => $when ?: time(),
			'method'     => 'Old website',
			'session'    => '',
			'pi'         => '',
			'invoice'    => '',
			'reminded'   => true, // never gets a reminder email
			'by_team'    => false,
			'imported'   => 'wix',
			'log'        => array( array( time(), 'Imported from the old website by ' . wp_get_current_user()->display_name ) ),
		) );
		$res['orders']++;
		$res['guests'] += count( $guests );
		if ( 'paid' === ( false !== strpos( $state, 'refund' ) ? 'refunded' : 'paid' ) ) {
			foreach ( $guests as $g ) {
				if ( isset( $made[ $g['t'] ] ) ) {
					$made[ $g['t'] ]++;
				}
			}
		}
	}
	foreach ( $cfg['types'] as $i => $t ) { // a ticket this import added had as many places as it sold
		if ( isset( $made[ $t['id'] ] ) ) {
			$cfg['types'][ $i ]['places'] = $made[ $t['id'] ];
		}
	}
	if ( $touched ) {
		update_post_meta( $event_id, 'zv_tickets', $cfg );
	}
	return $res;
}

function zv_tk_import_page() {
	$events = get_posts( array( 'post_type' => 'zv_event', 'post_status' => array( 'publish', 'draft', 'future', 'private' ), 'numberposts' => 200, 'meta_key' => 'zv_event_start', 'orderby' => 'meta_value_num', 'order' => 'DESC' ) );
	?>
	<div class="wrap zv-settings">
		<h1>Import guests</h1>
		<?php zv_tk_admin_notice(); ?>
		<p style="max-width:720px">For events that sold tickets on the old website. Open the event there, go to <b>Guests</b>, press the export button and choose that file here. The people then show under <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=zv_event&page=zv-guests' ) ); ?>">Guests</a> with their ticket, what they paid and whether they were checked in.</p>
		<p style="max-width:720px">No emails are sent and no money moves. Loading the same file twice is safe: bookings that are already here are skipped.</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data" style="max-width:720px">
			<input type="hidden" name="action" value="zv_tk_import">
			<?php wp_nonce_field( 'zv_tk_import' ); ?>
			<table class="form-table" role="presentation">
				<tr><th scope="row"><label for="zvImpEvent">Which event?</label></th><td>
					<select name="event" id="zvImpEvent">
						<option value="0">A past event that is not on this website yet</option>
						<?php foreach ( $events as $p ) : $e = zv_event( $p->ID ); ?>
							<option value="<?php echo (int) $p->ID; ?>"><?php echo esc_html( get_the_title( $p ) . ( $e['start'] ? ' · ' . wp_date( 'j M Y', zv_popup_time( $e['start'] ) ) : '' ) ); ?></option>
						<?php endforeach; ?>
					</select>
				</td></tr>
				<tr data-new><th scope="row"><label for="zvImpName">Event name</label></th><td><input type="text" class="regular-text" name="name" id="zvImpName"><p class="description">The event is added switched off: it is not shown on the website until you open it and switch it on.</p></td></tr>
				<tr data-new><th scope="row"><label for="zvImpStart">Day and time</label></th><td><input type="datetime-local" name="start" id="zvImpStart"></td></tr>
				<tr><th scope="row"><label for="zvImpFile">Guest list file</label></th><td><input type="file" name="file" id="zvImpFile" accept=".csv,.tsv,.txt,.xls,text/csv,text/plain" required></td></tr>
			</table>
			<?php submit_button( 'Import guests' ); ?>
		</form>
		<script>
		(function(){var s=document.getElementById('zvImpEvent');function t(){document.querySelectorAll('tr[data-new]').forEach(function(r){r.hidden=s.value!=='0';});}s.addEventListener('change',t);t();})();
		</script>
	</div>
	<?php
}

add_action( 'admin_post_zv_tk_import', function () {
	check_admin_referer( 'zv_tk_import' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Not allowed.', 403 );
	}
	$in   = wp_unslash( $_POST ); // phpcs:ignore
	$back = fn( $msg, $error = false, $event = 0 ) => zv_tk_admin_back( $event && ! $error ? 'zv-guests' : 'zv-guest-import', $event && ! $error ? array( 'event' => $event ) : array(), $msg, $error );
	$file = $_FILES['file'] ?? null; // phpcs:ignore
	if ( ! $file || ! empty( $file['error'] ) || ! is_uploaded_file( $file['tmp_name'] ) ) {
		$back( 'Please choose the guest list file.', true );
	}
	if ( $file['size'] > 5 * MB_IN_BYTES ) {
		$back( 'That file is larger than 5 MB.', true );
	}
	$rows = zv_csv_rows( $file['tmp_name'] );
	if ( ! $rows || '' === zv_import_pick( $rows[0], array( 'email', 'mail' ) ) . zv_import_pick( $rows[0], array( 'guest first name', 'first' ) ) ) {
		$back( 'No guests were found in that file. It needs a first row with column names such as Order number, Guest first name, Email and Ticket type.', true );
	}
	$id = absint( $in['event'] ?? 0 );
	if ( $id && 'zv_event' !== get_post_type( $id ) ) {
		$back( 'Please choose the event again.', true );
	}
	if ( ! $id ) {
		$name  = sanitize_text_field( $in['name'] ?? '' );
		$start = preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}/', (string) ( $in['start'] ?? '' ), $m ) ? $m[0] : '';
		if ( '' === $name || '' === $start ) {
			$back( 'Please fill in the event name and its day and time.', true );
		}
		$id = wp_insert_post( wp_slash( array( 'post_type' => 'zv_event', 'post_status' => 'publish', 'post_title' => $name ) ) );
		if ( ! $id || is_wp_error( $id ) ) {
			$back( 'The event could not be added.', true );
		}
		update_post_meta( $id, 'zv_event', array_merge( zv_event_defaults(), array( 'start' => $start ) ) );
		update_post_meta( $id, 'zv_event_start', zv_popup_time( $start ) );
		update_post_meta( $id, 'zv_hidden', '1' );
	}
	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 300 ); // phpcs:ignore
	}
	$r = zv_tk_import_guests( $id, $rows );
	$back( sprintf( 'Guests added to <b>%3$s</b>: <b>%1$d</b> (bookings: %2$d). Skipped: %4$d already here, %5$d not paid or without a name.', $r['guests'], $r['orders'], esc_html( get_the_title( $id ) ), $r['dupes'], $r['bad'] ), false, $id );
} );
