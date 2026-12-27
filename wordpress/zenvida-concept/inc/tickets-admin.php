<?php
/**
 * wp-admin for tickets:
 * - the event editor's "Price and booking" section (sell tickets here, or a button),
 * - Events → Guests (who is coming, check-in, refunds, CSV, email everyone, add a guest),
 * - Events → Event codes (discount codes),
 * - Events → Ticket settings (Stripe, invoice details, team email, Mailchimp, cancellations).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const ZV_TK_CLOSE = array(
	'after30' => '30 min after it starts',
	'start'   => 'When it starts',
	'day'     => 'The day before',
);

/** "30" / "30,50" / "€30.5" → cents. */
function zv_tk_cents( $v ) {
	$v = preg_replace( '/[^\d,.]/', '', (string) $v );
	if ( preg_match( '/^(\d+)[,.](\d{1,2})$/', $v, $m ) ) {
		return (int) $m[1] * 100 + (int) str_pad( $m[2], 2, '0' );
	}
	return (int) preg_replace( '/\D/', '', $v ) * 100;
}

function zv_tk_price_field( $cents ) {
	return '' === $cents ? '' : ( 0 === (int) $cents % 100 ? (string) ( (int) $cents / 100 ) : number_format( $cents / 100, 2, ',', '' ) );
}

/* ------------------------------------------------------ event editor */

function zv_tk_editor( $post ) {
	$c     = zv_tk_cfg( $post->ID );
	$types = $c['types'] ?: array( array( 'id' => '', 'name' => 'Ticket', 'price' => '', 'places' => '', 'close' => 'after30' ) );
	$taken = zv_tk_taken( $post->ID );
	$paid  = zv_tk_orders( $post->ID );
	$sold  = array_sum( array_map( fn( $o ) => count( $o['guests'] ), $paid ) );
	$money = array_sum( array_map( fn( $o ) => (int) $o['total'], $paid ) );
	wp_nonce_field( 'zv_tk_editor', 'zv_tk_nonce' );
	?>
	<div class="zvt-mode zvj-choice">
		<label class="zvj-opt"><input type="radio" name="zv_tk[on]" value="1"<?php checked( (bool) $c['on'] ); ?>><span><b>Sell tickets on the website</b><small>Guests choose tickets, pay by card or Apple Pay and get their tickets by email. You see everyone under Events → Guests.</small></span></label>
		<label class="zvj-opt"><input type="radio" name="zv_tk[on]" value=""<?php checked( ! $c['on'] ); ?>><span><b>Just a button</b><small>A button that opens WhatsApp or a link. No payment on the site.</small></span></label>
	</div>

	<div class="zvt-tickets">
		<?php if ( ! zv_tk_ready() ) : ?>
			<p class="zvt-warn">Payments are not connected yet, so the page still shows the button. Connect Stripe under <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=zv_event&page=zv-tickets-setup' ) ); ?>">Events → Ticket settings</a>.</p>
		<?php elseif ( zv_tk_test_mode() ) : ?>
			<p class="zvt-note">Stripe is in <b>test mode</b>: no real money is taken.</p>
		<?php endif; ?>
		<?php if ( $sold || $c['cancelled'] ) : ?>
			<p class="zvt-sales"><?php echo $c['cancelled'] ? '<b>Cancelled.</b> ' : ''; ?><b><?php echo (int) $sold; ?></b> tickets sold · <b><?php echo esc_html( zv_tk_money( $money, 'en' ) ); ?></b> <a class="button" href="<?php echo esc_url( admin_url( 'edit.php?post_type=zv_event&page=zv-guests&event=' . $post->ID ) ); ?>">See the guest list</a></p>
		<?php endif; ?>

		<h4>Tickets</h4>
		<div class="zvt-scroll"><table class="zvt-types widefat">
			<thead><tr><th>Ticket name</th><th>Price (€, IVA incl.)</th><th>Places</th><th>Sold</th><th>Sales close</th><th></th></tr></thead>
			<tbody id="zvtTypes">
			<?php foreach ( $types as $i => $t ) { zv_tk_type_row( $i, $t, $taken[ $t['id'] ] ?? 0 ); } ?>
			</tbody>
		</table></div>
		<template id="zvtTypeNew"><?php zv_tk_type_row( '__i__', array( 'id' => '', 'name' => '', 'price' => '', 'places' => '', 'close' => 'after30' ), 0 ); ?></template>
		<p><button type="button" class="button" id="zvtAddType">+ Add a ticket type</button> <span class="description">For example: General, Early bird, Couples.</span></p>

		<p class="zv-inline">
			<label>IVA <select name="zv_tk[iva]"><?php foreach ( array( 21 => '21 %', 10 => '10 %', 0 => 'No IVA' ) as $v => $l ) : ?><option value="<?php echo (int) $v; ?>"<?php selected( (int) $c['iva'], $v ); ?>><?php echo esc_html( $l ); ?></option><?php endforeach; ?></select></label>
			<label>Most tickets in one order <input type="number" min="1" max="50" name="zv_tk[max]" value="<?php echo (int) $c['max']; ?>" style="width:70px"></label>
		</p>
		<p class="description">Prices include IVA. The invoice shows the IVA you choose here.</p>

		<h4>What we ask guests</h4>
		<p><label><input type="checkbox" checked disabled> First name, last name and email</label><br>
		<label><input type="checkbox" name="zv_tk[ask_wa]" value="1"<?php checked( (bool) $c['ask_wa'] ); ?>> Phone or WhatsApp</label><br>
		<label><input type="checkbox" name="zv_tk[ask_names]" value="1"<?php checked( (bool) $c['ask_names'] ); ?>> A name on each ticket (when someone books more than one)</label></p>
		<p><label class="zv-label">One extra question (optional)</label><input type="text" class="widefat" name="zv_tk[question]" value="<?php echo esc_attr( $c['question'] ); ?>" placeholder="e.g. Any injuries or allergies we should know about?"></p>
		<p><label class="zv-label">The same question in Spanish</label><input type="text" class="widefat" name="zv_tk[question_es]" value="<?php echo esc_attr( $c['question_es'] ); ?>" placeholder="e.g. ¿Alguna lesión o alergia que debamos saber?"><span class="description">Shown on the Spanish page. Empty: the English question is shown there too.</span></p>

		<h4>Emails to guests</h4>
		<p class="description" style="margin-top:-4px">The tickets email (with QR codes and the invoice) always goes out right after payment, in the language the guest booked in.</p>
		<p class="zv-inline"><label>Reminder <select name="zv_tk[reminder]"><?php foreach ( array( '1d' => '1 day before', '2h' => '2 hours before', '3d' => '3 days before', 'off' => 'No reminder' ) as $v => $l ) : ?><option value="<?php echo esc_attr( $v ); ?>"<?php selected( $c['reminder'], $v ); ?>><?php echo esc_html( $l ); ?></option><?php endforeach; ?></select></label></p>
		<div class="zvt-two">
			<p><label class="zv-label">Extra message in the emails (English)</label><textarea class="widefat" rows="2" name="zv_tk[note_en]" placeholder="e.g. Wear comfortable clothes."><?php echo esc_textarea( $c['note_en'] ); ?></textarea></p>
			<p><label class="zv-label">Extra message in the emails (Spanish)</label><textarea class="widefat" rows="2" name="zv_tk[note_es]" placeholder="p. ej. Ven con ropa cómoda."><?php echo esc_textarea( $c['note_es'] ); ?></textarea></p>
		</div>
		<p><label><input type="checkbox" name="zv_tk[mailchimp]" value="1"<?php checked( (bool) $c['mailchimp'] ); ?>> Add guests who tick "Email me about new events" to Mailchimp, tagged with this event and its date</label></p>
	</div>
	<?php
}

function zv_tk_type_row( $i, $t, $sold ) {
	$n = fn( $k ) => 'zv_tk[types][' . $i . '][' . $k . ']';
	?>
	<tr>
		<td><input type="hidden" name="<?php echo esc_attr( $n( 'id' ) ); ?>" value="<?php echo esc_attr( $t['id'] ); ?>"><input type="text" name="<?php echo esc_attr( $n( 'name' ) ); ?>" value="<?php echo esc_attr( $t['name'] ); ?>" placeholder="General" class="widefat"></td>
		<td><input type="text" inputmode="decimal" name="<?php echo esc_attr( $n( 'price' ) ); ?>" value="<?php echo esc_attr( zv_tk_price_field( $t['price'] ) ); ?>" placeholder="30" style="width:80px"></td>
		<td><input type="number" min="0" name="<?php echo esc_attr( $n( 'places' ) ); ?>" value="<?php echo esc_attr( $t['places'] ); ?>" placeholder="12" style="width:70px"></td>
		<td><?php echo (int) $sold; ?></td>
		<td><select name="<?php echo esc_attr( $n( 'close' ) ); ?>"><?php foreach ( ZV_TK_CLOSE as $v => $l ) : ?><option value="<?php echo esc_attr( $v ); ?>"<?php selected( $t['close'], $v ); ?>><?php echo esc_html( $l ); ?></option><?php endforeach; ?></select></td>
		<td><button type="button" class="button-link zvt-del" aria-label="Remove this ticket type"<?php disabled( $sold > 0 ); ?>>Remove</button></td>
	</tr>
	<?php
}

add_action( 'save_post_zv_event', function ( $id ) {
	if ( ! isset( $_POST['zv_tk_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['zv_tk_nonce'] ) ), 'zv_tk_editor' ) || ! current_user_can( 'edit_post', $id ) || wp_is_post_revision( $id ) ) {
		return;
	}
	$in  = (array) wp_unslash( $_POST['zv_tk'] ?? array() ); // phpcs:ignore
	$old = zv_tk_cfg( $id );
	$ids = array();
	$types = array();
	foreach ( (array) ( $in['types'] ?? array() ) as $t ) {
		$name = trim( sanitize_text_field( (string) ( $t['name'] ?? '' ) ) );
		if ( '' === $name && '' === trim( (string) ( $t['price'] ?? '' ) ) ) {
			continue;
		}
		$tid = preg_replace( '/[^a-z0-9]/', '', strtolower( (string) ( $t['id'] ?? '' ) ) );
		if ( ! $tid || isset( $ids[ $tid ] ) ) {
			$tid = 't' . strtolower( wp_generate_password( 6, false ) );
		}
		$ids[ $tid ] = true;
		$types[]     = array(
			'id'     => $tid,
			'name'   => '' !== $name ? $name : 'Ticket',
			'price'  => zv_tk_cents( $t['price'] ?? '' ),
			'places' => max( 0, (int) ( $t['places'] ?? 0 ) ),
			'close'  => isset( ZV_TK_CLOSE[ $t['close'] ?? '' ] ) ? $t['close'] : 'after30',
		);
	}
	update_post_meta( $id, 'zv_tickets', array_merge( $old, array(
		'on'        => empty( $in['on'] ) ? '' : '1',
		'types'     => $types,
		'iva'       => in_array( (int) ( $in['iva'] ?? 21 ), array( 0, 10, 21 ), true ) ? (int) $in['iva'] : 21,
		'max'       => max( 1, min( 50, (int) ( $in['max'] ?? 8 ) ) ),
		'ask_wa'    => empty( $in['ask_wa'] ) ? '' : '1',
		'ask_names' => empty( $in['ask_names'] ) ? '' : '1',
		'question'  => sanitize_text_field( $in['question'] ?? '' ),
		'question_es' => sanitize_text_field( $in['question_es'] ?? '' ),
		'reminder'  => in_array( $in['reminder'] ?? '', array( '1d', '2h', '3d', 'off' ), true ) ? $in['reminder'] : '1d',
		'note_en'   => sanitize_textarea_field( $in['note_en'] ?? '' ),
		'note_es'   => sanitize_textarea_field( $in['note_es'] ?? '' ),
		'mailchimp' => empty( $in['mailchimp'] ) ? '' : '1',
	) ) );
}, 20 );

/* -------------------------------------------------------------- menus */

add_action( 'admin_menu', function () {
	$parent = 'edit.php?post_type=zv_event';
	add_submenu_page( $parent, 'Guests', 'Guests', ZV_TK_CAP, 'zv-guests', 'zv_tk_guests_page' );
	add_submenu_page( $parent, 'Event codes', 'Event codes', ZV_TK_CAP, 'zv-codes', 'zv_tk_codes_page' );
	add_submenu_page( $parent, 'Ticket settings', 'Ticket settings', 'manage_options', 'zv-tickets-setup', 'zv_tk_setup_page' );
}, 30 );

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	$s = get_current_screen();
	if ( ! ( $s && 'zv_event' === $s->post_type ) ) {
		return;
	}
	$f = '/assets/js/tickets-admin.js';
	wp_enqueue_script( 'zv-tickets-admin', get_template_directory_uri() . $f, array(), ZV_VERSION . '.' . filemtime( get_template_directory() . $f ), true );
	wp_localize_script( 'zv-tickets-admin', 'ZV_TKA', array( 'ajax' => admin_url( 'admin-ajax.php' ), 'nonce' => wp_create_nonce( 'zv_tk_admin' ) ) );
}, 20 );

/** Back to an admin page with a message. */
function zv_tk_admin_back( $page, $args, $msg, $error = false ) {
	set_transient( 'zv_tk_admin_msg_' . get_current_user_id(), array( $msg, $error ), 60 );
	wp_safe_redirect( add_query_arg( $args, admin_url( 'edit.php?post_type=zv_event&page=' . $page ) ) );
	exit;
}

function zv_tk_admin_notice() {
	$k = 'zv_tk_admin_msg_' . get_current_user_id();
	$m = get_transient( $k );
	if ( $m ) {
		delete_transient( $k );
		echo '<div class="notice notice-' . ( $m[1] ? 'error' : 'success' ) . ' is-dismissible"><p>' . wp_kses( $m[0], array( 'b' => array(), 'a' => array( 'href' => true ) ) ) . '</p></div>';
	}
}

function zv_tk_admin_check( $cap = ZV_TK_CAP ) {
	check_admin_referer( 'zv_tk_admin' );
	if ( ! current_user_can( $cap ) ) {
		wp_die( 'Not allowed.', 403 );
	}
	return wp_unslash( $_POST ); // phpcs:ignore
}

/* ------------------------------------------------------------- guests */

/** Events that sell tickets, newest first. */
function zv_tk_ticket_events() {
	$out = array();
	foreach ( get_posts( array( 'post_type' => 'zv_event', 'post_status' => array( 'publish', 'draft', 'future', 'private' ), 'numberposts' => 200, 'meta_key' => 'zv_event_start', 'orderby' => 'meta_value_num', 'order' => 'DESC' ) ) as $p ) {
		$c = zv_tk_cfg( $p->ID );
		if ( $c['on'] || $c['types'] ) {
			$out[] = $p;
		}
	}
	return $out;
}

function zv_tk_guests_page() {
	$events = zv_tk_ticket_events();
	$id     = absint( $_GET['event'] ?? 0 ); // phpcs:ignore
	if ( ! $id && $events ) {
		$next = array_filter( $events, fn( $p ) => 'past' !== zv_event_state( zv_event( $p->ID ) ) );
		$id   = $next ? end( $next )->ID : $events[0]->ID;
	}
	echo '<div class="wrap zvt"><h1>Guests</h1>';
	zv_tk_admin_notice();
	if ( ! $events ) {
		echo '<div class="zvj-card"><p class="zvj-help">No event sells tickets yet. Open an event, choose <b>Sell tickets on the website</b> under "Price and booking", add a ticket and save.</p><a class="button button-primary" href="' . esc_url( admin_url( 'edit.php?post_type=zv_event' ) ) . '">Open events</a></div></div>';
		return;
	}
	$post   = get_post( $id );
	$e      = zv_event( $id );
	$cfg    = zv_tk_cfg( $id );
	$orders = zv_tk_orders( $id, array( 'paid', 'refunded' ) );
	$held   = zv_tk_orders( $id, array( 'held' ) );
	$held   = array_filter( $held, fn( $o ) => (int) $o['held_until'] > time() );
	$st     = zv_tk_state( $id );
	$paid   = array_filter( $orders, fn( $o ) => 'paid' === $o['status'] );
	$sold   = array_sum( array_map( fn( $o ) => count( $o['guests'] ), $paid ) );
	$money  = array_sum( array_map( fn( $o ) => (int) $o['total'], $paid ) );
	$in     = 0;
	foreach ( $paid as $o ) {
		foreach ( $o['guests'] as $g ) {
			$in += $g['in'] ? 1 : 0;
		}
	}
	$nonce = wp_nonce_field( 'zv_tk_admin', '_wpnonce', true, false );
	$post_url = esc_url( admin_url( 'admin-post.php' ) );
	?>
	<form class="zvt-pick" method="get" action="<?php echo esc_url( admin_url( 'edit.php' ) ); ?>">
		<input type="hidden" name="post_type" value="zv_event"><input type="hidden" name="page" value="zv-guests">
		<label for="zvtEvent" class="screen-reader-text">Event</label>
		<select id="zvtEvent" name="event" onchange="this.form.submit()"><?php foreach ( $events as $p ) : ?><option value="<?php echo (int) $p->ID; ?>"<?php selected( $p->ID, $id ); ?>><?php echo esc_html( get_the_title( $p ) . ' · ' . zv_event_when( zv_event( $p->ID ), true ) ); ?></option><?php endforeach; ?></select>
		<noscript><button class="button">Show</button></noscript>
		<a class="button" href="<?php echo esc_url( get_edit_post_link( $id ) ); ?>">Edit event</a>
		<a class="button" href="<?php echo esc_url( get_permalink( $id ) ); ?>" target="_blank" rel="noopener">View page ↗</a>
	</form>
	<?php if ( $cfg['cancelled'] ) : ?><p class="zvt-warn"><b>This event is cancelled.</b> Ticket sales are closed.</p><?php endif; ?>

	<div class="zvt-stats">
		<div><small>Tickets sold</small><b><?php echo (int) $sold; ?> <span>of <?php echo (int) $st['places']; ?></span></b></div>
		<div><small>Money in</small><b><?php echo esc_html( zv_tk_money( $money, 'en' ) ); ?></b></div>
		<div><small>Checked in</small><b><span data-zvt-in><?php echo (int) $in; ?></span> <span>of <?php echo (int) $sold; ?></span></b></div>
		<div><small>Waiting list</small><b><?php echo count( (array) $cfg['waitlist'] ); ?></b></div>
	</div>
	<?php if ( $held ) : ?><p class="description"><?php echo (int) array_sum( array_map( fn( $o ) => array_sum( array_column( $o['lines'], 'qty' ) ), $held ) ); ?> places are in open orders right now. They are not paid yet, so they are still free for everyone.</p><?php endif; ?>

	<div class="zvt-bar">
		<input type="search" id="zvtSearch" placeholder="Search name, email, phone or booking" aria-label="Search guests">
		<div class="zvt-filters" role="group" aria-label="Show">
			<button type="button" class="button is-on" data-f="all">All</button>
			<button type="button" class="button" data-f="out">Not checked in</button>
			<button type="button" class="button" data-f="in">Checked in</button>
			<button type="button" class="button" data-f="refunded">Refunded</button>
		</div>
		<span class="zvt-bar-end">
			<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=zv_tk_csv&event=' . $id ), 'zv_tk_admin' ) ); ?>">Download CSV</a>
			<button type="button" class="button" data-open="zvtMail">Email all guests</button>
			<button type="button" class="button button-primary" data-open="zvtAdd">+ Add a guest</button>
		</span>
	</div>

	<form id="zvtAdd" class="zvj-card zvt-panel" method="post" action="<?php echo $post_url; // phpcs:ignore ?>" hidden>
		<h2>Add a guest</h2>
		<p class="zvj-help">For someone who paid at the studio or is invited. They get the tickets email with QR codes, no payment.</p>
		<?php echo $nonce; // phpcs:ignore ?><input type="hidden" name="action" value="zv_tk_add_guest"><input type="hidden" name="event" value="<?php echo (int) $id; ?>">
		<div class="zvt-grid">
			<label class="zvj-field"><span>First name</span><input type="text" name="first" required></label>
			<label class="zvj-field"><span>Last name</span><input type="text" name="last" required></label>
			<label class="zvj-field"><span>Email</span><input type="email" name="email" required></label>
			<label class="zvj-field"><span>Phone (optional)</span><input type="text" name="phone"></label>
			<label class="zvj-field"><span>Ticket</span><select name="type"><?php foreach ( $cfg['types'] as $t ) : ?><option value="<?php echo esc_attr( $t['id'] ); ?>"><?php echo esc_html( $t['name'] ); ?> (<?php echo (int) ( $st['left'][ $t['id'] ] ?? 0 ); ?> left)</option><?php endforeach; ?></select></label>
			<label class="zvj-field"><span>How many</span><input type="number" name="qty" value="1" min="1" max="50"></label>
			<label class="zvj-field"><span>Language of the email</span><select name="lang"><option value="en">English</option><option value="es">Spanish</option></select></label>
		</div>
		<p><button class="button button-primary">Add and send tickets</button> <button type="button" class="button-link" data-close>Cancel</button></p>
	</form>

	<form id="zvtMail" class="zvj-card zvt-panel" method="post" action="<?php echo $post_url; // phpcs:ignore ?>" hidden>
		<h2>Email all guests</h2>
		<p class="zvj-help">Goes to the <?php echo count( $paid ); ?> people who booked (one email per booking). The event name, date and place are added below your message.</p>
		<?php echo $nonce; // phpcs:ignore ?><input type="hidden" name="action" value="zv_tk_email_all"><input type="hidden" name="event" value="<?php echo (int) $id; ?>">
		<label class="zvj-field"><span>Subject</span><input type="text" name="subject" required value="<?php echo esc_attr( 'About ' . get_the_title( $post ) ); ?>"></label>
		<label class="zvj-field"><span>Message</span><textarea name="message" rows="5" required></textarea></label>
		<p><button class="button button-primary">Send to <?php echo count( $paid ); ?> guests</button> <button type="button" class="button-link" data-close>Cancel</button></p>
	</form>

	<table class="widefat striped zvt-list">
		<thead><tr><th>Here</th><th>Guest</th><th>Booked by</th><th>Paid</th><th></th></tr></thead>
		<tbody>
		<?php if ( ! $orders ) : ?><tr><td colspan="5">No bookings yet.</td></tr><?php endif; ?>
		<?php foreach ( $orders as $o ) :
			$refunded = 'refunded' === $o['status'];
			foreach ( $o['guests'] as $i => $g ) :
				$find = strtolower( implode( ' ', array( zv_tk_guest_name( $g, $o ), $o['buyer']['first'], $o['buyer']['last'], $o['buyer']['email'], $o['buyer']['phone'], $o['number'] ) ) );
				?>
			<tr data-find="<?php echo esc_attr( $find ); ?>" data-state="<?php echo $refunded ? 'refunded' : ( $g['in'] ? 'in' : 'out' ); ?>"<?php echo $refunded ? ' class="is-refunded"' : ''; ?>>
				<td><?php if ( ! $refunded ) : ?><label class="zv-switch" title="Checked in"><input type="checkbox" data-checkin data-order="<?php echo (int) $o['id']; ?>" data-i="<?php echo (int) $i; ?>"<?php checked( (bool) $g['in'] ); ?> aria-label="Checked in: <?php echo esc_attr( zv_tk_guest_name( $g, $o ) ); ?>"><span></span></label><?php else : ?>—<?php endif; ?></td>
				<td><b><?php echo esc_html( zv_tk_guest_name( $g, $o ) ); ?></b><br><span class="description"><?php echo esc_html( $g['tname'] . ' · ' . $g['n'] ); ?></span></td>
				<td><?php if ( 0 === $i ) : ?><?php echo esc_html( trim( $o['buyer']['first'] . ' ' . $o['buyer']['last'] ) ); ?><br><a href="mailto:<?php echo esc_attr( $o['buyer']['email'] ); ?>"><?php echo esc_html( $o['buyer']['email'] ); ?></a><?php if ( $o['buyer']['phone'] ) : ?><br><a href="https://wa.me/<?php echo esc_attr( preg_replace( '/\D/', '', $o['buyer']['phone'] ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $o['buyer']['phone'] ); ?></a><?php endif; ?><?php if ( $o['answer'] ) : ?><br><i><?php echo esc_html( $o['answer'] ); ?></i><?php endif; ?><?php else : ?><span class="description">same booking</span><?php endif; ?></td>
				<td><?php if ( 0 === $i ) : ?><?php echo esc_html( zv_tk_money( $o['total'], 'en' ) ); ?><?php echo $refunded ? ' <b class="zvt-refunded">Refunded</b>' : ''; ?><br><span class="description"><?php echo esc_html( $o['number'] . ' · ' . ( $o['method'] ?: '—' ) . ( $o['code'] ? ' · ' . $o['code'] : '' ) . ' · ' . wp_date( 'j M H:i', $o['paid_at'] ?: $o['created'] ) . ( 'es' === $o['lang'] ? ' · ES' : '' ) ); ?></span><?php endif; ?></td>
				<td class="zvt-acts"><?php if ( 0 === $i && ! $refunded && empty( $o['imported'] ) ) : ?>
					<form method="post" action="<?php echo $post_url; // phpcs:ignore ?>"><?php echo $nonce; // phpcs:ignore ?><input type="hidden" name="action" value="zv_tk_resend"><input type="hidden" name="order" value="<?php echo (int) $o['id']; ?>"><button class="button button-small">Resend tickets</button></form>
					<form method="post" action="<?php echo $post_url; // phpcs:ignore ?>" data-confirm="<?php echo esc_attr( 'Refund ' . zv_tk_money( $o['total'], 'en' ) . ' to ' . trim( $o['buyer']['first'] . ' ' . $o['buyer']['last'] ) . '? The money goes back to their card and their tickets stop working.' ); ?>"><?php echo $nonce; // phpcs:ignore ?><input type="hidden" name="action" value="zv_tk_refund"><input type="hidden" name="order" value="<?php echo (int) $o['id']; ?>"><button class="button button-small zvj-del">Refund</button></form>
				<?php endif; ?></td>
			</tr>
		<?php endforeach; endforeach; ?>
		</tbody>
	</table>

	<?php if ( $cfg['waitlist'] ) : ?>
	<div class="zvj-card">
		<h2>Waiting list</h2>
		<p class="zvj-help">People who asked to hear if a place opens up, first come first.</p>
		<ol class="zvt-wait"><?php foreach ( $cfg['waitlist'] as $w ) : ?><li><a href="mailto:<?php echo esc_attr( $w['email'] ); ?>"><?php echo esc_html( $w['email'] ); ?></a> <span class="description"><?php echo esc_html( wp_date( 'j M H:i', $w['at'] ) . ( 'es' === ( $w['lang'] ?? '' ) ? ' · ES' : '' ) ); ?></span></li><?php endforeach; ?></ol>
	</div>
	<?php endif; ?>

	<?php if ( ! $cfg['cancelled'] && 'past' !== zv_event_state( $e ) ) : ?>
	<details class="zvj-card zvt-danger">
		<summary>Cancel this event</summary>
		<form method="post" action="<?php echo $post_url; // phpcs:ignore ?>" data-confirm="Cancel the event, refund every guest and email them? This cannot be undone.">
			<?php echo $nonce; // phpcs:ignore ?><input type="hidden" name="action" value="zv_tk_cancel_event"><input type="hidden" name="event" value="<?php echo (int) $id; ?>">
			<p class="zvj-help">Ticket sales stop, every guest gets their money back in full and an email that the event is cancelled.</p>
			<label class="zvj-field"><span>Extra message for the guests (optional)</span><textarea name="message" rows="3" placeholder="e.g. We will announce a new date soon."></textarea></label>
			<p><button class="button zvj-del">Cancel the event and refund <?php echo count( $paid ); ?> bookings</button></p>
		</form>
	</details>
	<?php endif; ?>
	</div>
	<?php
}

add_action( 'wp_ajax_zv_tk_checkin', function () {
	check_ajax_referer( 'zv_tk_admin' );
	if ( ! current_user_can( ZV_TK_CAP ) ) {
		wp_send_json_error( null, 403 );
	}
	$o = zv_tk_set_checkin( absint( $_POST['order'] ?? 0 ), absint( $_POST['i'] ?? 0 ), ! empty( $_POST['on'] ) );
	$o ? wp_send_json_success() : wp_send_json_error();
} );

add_action( 'admin_post_zv_tk_resend', function () {
	$in = zv_tk_admin_check();
	$o  = zv_tk_order( absint( $in['order'] ?? 0 ) );
	$ok = $o && 'paid' === $o['status'] && zv_tk_send_tickets( $o );
	zv_tk_admin_back( 'zv-guests', array( 'event' => $o['event'] ?? 0 ), $ok ? 'Tickets sent again to <b>' . esc_html( $o['buyer']['email'] ) . '</b>.' : 'The email could not be sent.', ! $ok );
} );

add_action( 'admin_post_zv_tk_refund', function () {
	$in = zv_tk_admin_check();
	$o  = zv_tk_order( absint( $in['order'] ?? 0 ) );
	$r  = $o ? zv_tk_refund( $o['id'] ) : new WP_Error( 'x', 'Booking not found.' );
	zv_tk_admin_back( 'zv-guests', array( 'event' => $o['event'] ?? 0 ), is_wp_error( $r ) ? 'Refund failed: ' . esc_html( $r->get_error_message() ) : 'Refunded <b>' . esc_html( zv_tk_money( $o['total'], 'en' ) ) . '</b> to ' . esc_html( $o['buyer']['first'] ) . '. They got an email.', is_wp_error( $r ) );
} );

add_action( 'admin_post_zv_tk_add_guest', function () {
	$in    = zv_tk_admin_check();
	$id    = absint( $in['event'] ?? 0 );
	$cfg   = zv_tk_cfg( $id );
	$type  = null;
	foreach ( $cfg['types'] as $t ) {
		$type = $t['id'] === ( $in['type'] ?? '' ) ? $t : $type;
	}
	$email = sanitize_email( (string) ( $in['email'] ?? '' ) );
	$qty   = max( 1, min( 50, (int) ( $in['qty'] ?? 1 ) ) );
	if ( ! $type || ! is_email( $email ) ) {
		zv_tk_admin_back( 'zv-guests', array( 'event' => $id ), 'Please fill in a valid email and choose a ticket.', true );
	}
	$o = zv_tk_new_order( $id, array( array( 't' => $type['id'], 'name' => $type['name'], 'qty' => $qty, 'unit' => 0 ) ), '', 0, sanitize_key( $in['lang'] ?? 'en' ) );
	$o['buyer']   = array( 'first' => sanitize_text_field( $in['first'] ?? '' ), 'last' => sanitize_text_field( $in['last'] ?? '' ), 'email' => $email, 'phone' => sanitize_text_field( $in['phone'] ?? '' ) );
	$o['guests']  = zv_tk_make_guests( $o, array( trim( $o['buyer']['first'] . ' ' . $o['buyer']['last'] ) ) );
	$o['by_team'] = wp_get_current_user()->display_name;
	zv_tk_save_order( $o );
	$o = zv_tk_mark_paid( $o['id'], 'Added by ' . wp_get_current_user()->display_name );
	zv_tk_admin_back( 'zv-guests', array( 'event' => $id ), 'Added <b>' . esc_html( $o['buyer']['first'] ) . '</b> and sent the tickets.' );
} );

add_action( 'admin_post_zv_tk_email_all', function () {
	$in   = zv_tk_admin_check();
	$id   = absint( $in['event'] ?? 0 );
	$subj = sanitize_text_field( $in['subject'] ?? '' );
	$text = sanitize_textarea_field( $in['message'] ?? '' );
	$n    = 0;
	if ( $subj && $text ) {
		foreach ( zv_tk_orders( $id ) as $o ) {
			$n += zv_tk_send_message( $o, $subj, $text ) ? 1 : 0;
		}
	}
	zv_tk_admin_back( 'zv-guests', array( 'event' => $id ), 'Sent to <b>' . $n . '</b> guests.', ! $n );
} );

add_action( 'admin_post_zv_tk_cancel_event', function () {
	$in  = zv_tk_admin_check();
	$id  = absint( $in['event'] ?? 0 );
	$cfg = zv_tk_cfg( $id );
	$cfg['cancelled'] = time();
	update_post_meta( $id, 'zv_tickets', $cfg );
	$text = sanitize_textarea_field( $in['message'] ?? '' );
	$fail = 0;
	$done = 0;
	foreach ( zv_tk_orders( $id, array( 'held' ) ) as $o ) { // guests in the middle of booking: close their payment page, nothing was paid
		if ( $o['session'] ) {
			zv_tk_stripe( 'POST', 'checkout/sessions/' . rawurlencode( $o['session'] ) . '/expire' ); // a page paid this very second is refunded by zv_tk_sync_session()
		}
		$o['status'] = 'expired';
		zv_tk_log( $o, 'The event was cancelled before paying' );
		zv_tk_save_order( $o );
	}
	foreach ( zv_tk_orders( $id ) as $o ) {
		$r = zv_tk_refund( $o['id'], false );
		if ( is_wp_error( $r ) ) {
			$fail++;
			continue;
		}
		zv_tk_send_cancel( $o, $text );
		$done++;
	}
	zv_tk_admin_back( 'zv-guests', array( 'event' => $id ), 'Event cancelled. <b>' . $done . '</b> bookings refunded and emailed.' . ( $fail ? ' <b>' . $fail . ' refunds failed</b>: refund them one by one below.' : '' ), (bool) $fail );
} );

add_action( 'admin_post_zv_tk_csv', function () {
	check_admin_referer( 'zv_tk_admin' );
	if ( ! current_user_can( ZV_TK_CAP ) ) {
		wp_die( 'Not allowed.', 403 );
	}
	$id = absint( $_GET['event'] ?? 0 );
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="guests-' . sanitize_title( get_the_title( $id ) ) . '.csv"' );
	$f = fopen( 'php://output', 'w' );
	fwrite( $f, "\xEF\xBB\xBF" ); // Excel reads the accents right
	fputcsv( $f, array( 'Ticket', 'Guest', 'Ticket type', 'Booking', 'First name', 'Last name', 'Email', 'Phone', 'Paid', 'Paid with', 'Code', 'Status', 'Checked in', 'Answer', 'News emails', 'Language', 'Booked on' ) );
	foreach ( zv_tk_orders( $id, array( 'paid', 'refunded' ) ) as $o ) {
		foreach ( $o['guests'] as $i => $g ) {
			fputcsv( $f, array( $g['n'], zv_tk_guest_name( $g, $o ), $g['tname'], $o['number'], $o['buyer']['first'], $o['buyer']['last'], $o['buyer']['email'], $o['buyer']['phone'], 0 === $i ? number_format( $o['total'] / 100, 2, '.', '' ) : '', $o['method'], $o['code'], $o['status'], $g['in'] ? wp_date( 'Y-m-d H:i', $g['in'] ) : '', $o['answer'], $o['news'] ? 'yes' : 'no', $o['lang'], wp_date( 'Y-m-d H:i', $o['paid_at'] ?: $o['created'] ) ) );
		}
	}
	fclose( $f ); // phpcs:ignore
	exit;
} );

/* -------------------------------------------------------------- codes */

function zv_tk_codes_page() {
	$codes  = zv_tk_codes();
	$events = zv_tk_ticket_events();
	$nonce  = wp_nonce_field( 'zv_tk_admin', '_wpnonce', true, false );
	$url    = esc_url( admin_url( 'admin-post.php' ) );
	echo '<div class="wrap zvt"><h1>Event codes</h1>';
	zv_tk_admin_notice();
	?>
	<p class="zvj-intro">Discount codes guests type on the ticket card. Hotels and partners can each have their own code, so you see who sends guests.</p>
	<table class="widefat striped zvt-codes">
		<thead><tr><th>On</th><th>Code</th><th>Discount</th><th>Works for</th><th>Partner</th><th>Used</th><th>Ends</th><th></th></tr></thead>
		<tbody>
		<?php if ( ! $codes ) : ?><tr><td colspan="8">No codes yet. Make one below.</td></tr><?php endif; ?>
		<?php foreach ( $codes as $i => $c ) :
			$ended = ( $c['ends'] && wp_date( 'Y-m-d' ) > $c['ends'] ) || ( (int) $c['max'] && (int) $c['used'] >= (int) $c['max'] );
			?>
			<tr<?php echo ( $ended || empty( $c['on'] ) ) ? ' class="is-off"' : ''; ?>>
				<td><form method="post" action="<?php echo $url; // phpcs:ignore ?>"><?php echo $nonce; // phpcs:ignore ?><input type="hidden" name="action" value="zv_tk_code_toggle"><input type="hidden" name="i" value="<?php echo (int) $i; ?>"><label class="zv-switch"><input type="checkbox" onchange="this.form.submit()"<?php checked( ! empty( $c['on'] ) ); ?> aria-label="Code <?php echo esc_attr( $c['code'] ); ?> on"><span></span></label></form></td>
				<td><code><?php echo esc_html( $c['code'] ); ?></code><?php echo $ended ? ' <span class="description">ended</span>' : ''; ?></td>
				<td><?php echo esc_html( zv_tk_code_label( $c, 'en' ) ); ?></td>
				<td><?php echo esc_html( $c['event'] ? get_the_title( (int) $c['event'] ) : 'All events' ); ?></td>
				<td><?php echo esc_html( $c['partner'] ?: '—' ); ?></td>
				<td><?php echo (int) $c['used']; ?><?php echo (int) $c['max'] ? ' of ' . (int) $c['max'] : ''; ?></td>
				<td><?php echo esc_html( $c['ends'] ? wp_date( 'j M Y', strtotime( $c['ends'] . ' 12:00' ) ) : '—' ); ?></td>
				<td><form method="post" action="<?php echo $url; // phpcs:ignore ?>" data-confirm="<?php echo esc_attr( 'Delete the code ' . $c['code'] . '?' ); ?>"><?php echo $nonce; // phpcs:ignore ?><input type="hidden" name="action" value="zv_tk_code_delete"><input type="hidden" name="i" value="<?php echo (int) $i; ?>"><button class="button-link zvt-del">Delete</button></form></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>

	<form class="zvj-card" method="post" action="<?php echo $url; // phpcs:ignore ?>">
		<h2>New code</h2>
		<?php echo $nonce; // phpcs:ignore ?><input type="hidden" name="action" value="zv_tk_code_add">
		<div class="zvt-grid">
			<label class="zvj-field"><span>Code</span><small>Letters and numbers, e.g. URBAN5</small><input type="text" name="code" required pattern="[A-Za-z0-9_\-]{3,30}" style="text-transform:uppercase"></label>
			<div class="zvj-field"><span>Discount</span><small>&nbsp;</small>
				<label><input type="radio" name="type" value="amount" checked> € off</label>&nbsp;&nbsp;
				<label><input type="radio" name="type" value="percent"> % off</label>&nbsp;&nbsp;
				<label><input type="radio" name="type" value="free"> Free ticket</label>
			</div>
			<label class="zvj-field"><span>Amount</span><small>Euros or percent. Empty for a free ticket.</small><input type="text" name="value" inputmode="decimal" placeholder="5"></label>
			<label class="zvj-field"><span>Works for</span><small>&nbsp;</small><select name="event"><option value="0">All events</option><?php foreach ( $events as $p ) : ?><option value="<?php echo (int) $p->ID; ?>"><?php echo esc_html( get_the_title( $p ) . ' · ' . zv_event_when( zv_event( $p->ID ), true ) ); ?></option><?php endforeach; ?></select></label>
			<label class="zvj-field"><span>Partner (optional)</span><small>e.g. Hotel Urban</small><input type="text" name="partner"></label>
			<label class="zvj-field"><span>Most uses (optional)</span><small>Empty = no limit</small><input type="number" name="max" min="0"></label>
			<label class="zvj-field"><span>Ends on (optional)</span><small>Last day it works</small><input type="date" name="ends"></label>
		</div>
		<p><button class="button button-primary">Save code</button></p>
	</form>
	</div>
	<?php
}

add_action( 'admin_post_zv_tk_code_add', function () {
	$in   = zv_tk_admin_check();
	$code = strtoupper( preg_replace( '/[^A-Za-z0-9_\-]/', '', (string) ( $in['code'] ?? '' ) ) );
	$type = in_array( $in['type'] ?? '', array( 'amount', 'percent', 'free' ), true ) ? $in['type'] : 'amount';
	$all  = zv_tk_codes();
	if ( strlen( $code ) < 3 ) {
		zv_tk_admin_back( 'zv-codes', array(), 'The code needs at least 3 letters or numbers.', true );
	}
	foreach ( $all as $c ) {
		if ( strtoupper( $c['code'] ) === $code ) {
			zv_tk_admin_back( 'zv-codes', array(), 'The code <b>' . esc_html( $code ) . '</b> already exists.', true );
		}
	}
	$value = 'percent' === $type ? max( 1, min( 100, (int) ( $in['value'] ?? 0 ) ) ) : ( 'amount' === $type ? zv_tk_cents( $in['value'] ?? '' ) : 0 );
	if ( 'amount' === $type && $value < 1 ) {
		zv_tk_admin_back( 'zv-codes', array(), 'Please write how many euros the code takes off.', true );
	}
	$all[] = array(
		'code'    => $code,
		'type'    => $type,
		'value'   => $value,
		'event'   => absint( $in['event'] ?? 0 ),
		'partner' => sanitize_text_field( $in['partner'] ?? '' ),
		'max'     => max( 0, (int) ( $in['max'] ?? 0 ) ),
		'ends'    => preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) ( $in['ends'] ?? '' ) ) ? $in['ends'] : '',
		'used'    => 0,
		'on'      => 1,
	);
	update_option( 'zv_tk_codes', $all, false );
	zv_tk_admin_back( 'zv-codes', array(), 'Saved the code <b>' . esc_html( $code ) . '</b>.' );
} );

add_action( 'admin_post_zv_tk_code_toggle', function () {
	$in  = zv_tk_admin_check();
	$all = zv_tk_codes();
	$i   = (int) ( $in['i'] ?? -1 );
	if ( isset( $all[ $i ] ) ) {
		$all[ $i ]['on'] = empty( $all[ $i ]['on'] ) ? 1 : 0;
		update_option( 'zv_tk_codes', $all, false );
	}
	wp_safe_redirect( admin_url( 'edit.php?post_type=zv_event&page=zv-codes' ) );
	exit;
} );

add_action( 'admin_post_zv_tk_code_delete', function () {
	$in  = zv_tk_admin_check();
	$all = zv_tk_codes();
	$i   = (int) ( $in['i'] ?? -1 );
	if ( isset( $all[ $i ] ) ) {
		array_splice( $all, $i, 1 );
		update_option( 'zv_tk_codes', $all, false );
	}
	zv_tk_admin_back( 'zv-codes', array(), 'Code deleted.' );
} );

/* ----------------------------------------------------------- settings */

function zv_tk_mask( $v ) {
	return $v ? substr( $v, 0, 8 ) . '••••' . substr( $v, -4 ) : '';
}

function zv_tk_setup_page() {
	$p   = zv_tk_pay();
	$hook = rest_url( 'zv/v1/stripe' );
	echo '<div class="wrap zvt zvj"><h1>Ticket settings</h1>';
	zv_tk_admin_notice();
	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php wp_nonce_field( 'zv_tk_admin' ); ?><input type="hidden" name="action" value="zv_tk_setup">

		<section class="zvj-card">
			<h2><span class="zvj-step">1</span> Stripe (card payments)</h2>
			<p class="zvt-status <?php echo zv_tk_ready() ? 'is-ok' : ''; ?>"><?php echo zv_tk_ready() ? ( zv_tk_test_mode() ? 'Connected in <b>test mode</b>: no real money is taken.' : 'Connected. Payments are <b>live</b>.' ) : 'Not connected yet. Events keep their button until Stripe is connected.'; ?></p>
			<p class="zvj-help">In Stripe: Developers → API keys. Paste the <b>Secret key</b> (starts with sk_live_ or sk_test_). It is stored on this site only and never shown again in full.</p>
			<label class="zvj-field"><span>Secret key</span><?php if ( $p['sk'] ) : ?><small>Saved: <?php echo esc_html( zv_tk_mask( $p['sk'] ) ); ?>. Leave empty to keep it.</small><?php endif; ?><input type="password" name="sk" autocomplete="off" spellcheck="false"></label>
			<p class="zvj-help">Then Developers → Webhooks → Add endpoint. Endpoint URL:<br><code class="zvt-copy"><?php echo esc_html( $hook ); ?></code><br>Events to send: <code>checkout.session.completed</code>, <code>checkout.session.async_payment_succeeded</code>, <code>checkout.session.expired</code>. Paste its <b>Signing secret</b> (starts with whsec_) here:</p>
			<label class="zvj-field"><span>Webhook signing secret</span><?php if ( $p['whsec'] ) : ?><small>Saved: <?php echo esc_html( zv_tk_mask( $p['whsec'] ) ); ?>. Leave empty to keep it.</small><?php endif; ?><input type="password" name="whsec" autocomplete="off" spellcheck="false"></label>
			<?php if ( $p['sk'] || $p['whsec'] ) : ?><label><input type="checkbox" name="forget" value="1"> Remove the saved Stripe keys</label><?php endif; ?>
		</section>

		<section class="zvj-card">
			<h2><span class="zvj-step">2</span> Invoice details</h2>
			<p class="zvj-help">Every paid booking gets a simplified invoice (factura simplificada) as a PDF in the tickets email. <?php echo zv_tk_invoice_ready() ? '' : '<b>Fill in the company name and NIF, or no invoice is attached.</b>'; ?></p>
			<label class="zvj-field"><span>Company name</span><input type="text" name="legal_name" value="<?php echo esc_attr( $p['legal_name'] ); ?>" placeholder="ZenVida Foot &amp; Body S.L."></label>
			<label class="zvj-field"><span>NIF / CIF</span><input type="text" name="nif" value="<?php echo esc_attr( $p['nif'] ); ?>"></label>
			<label class="zvj-field"><span>Address</span><textarea name="legal_address" rows="2"><?php echo esc_textarea( $p['legal_address'] ); ?></textarea></label>
		</section>

		<section class="zvj-card">
			<h2><span class="zvj-step">3</span> Emails</h2>
			<label class="zvj-field"><span>Team email</span><small>Gets a short note for every new booking. Empty = <?php echo esc_html( zv_opt( 'contact_to' ) ?: zv_opt( 'email' ) ); ?></small><input type="email" name="notify" value="<?php echo esc_attr( $p['notify'] ); ?>"></label>
		</section>

		<section class="zvj-card">
			<h2><span class="zvj-step">4</span> Cancellations</h2>
			<p class="zvj-help">Shown above the Pay button. Leave empty to show nothing.</p>
			<label class="zvj-field"><span>English</span><textarea name="policy_en" rows="2"><?php echo esc_textarea( $p['policy_en'] ); ?></textarea></label>
			<label class="zvj-field"><span>Spanish</span><textarea name="policy_es" rows="2"><?php echo esc_textarea( $p['policy_es'] ); ?></textarea></label>
		</section>

		<section class="zvj-card">
			<h2><span class="zvj-step">5</span> Mailchimp (newsletter)</h2>
			<p class="zvt-status <?php echo zv_mc_ready() ? 'is-ok' : ''; ?>"><?php echo zv_mc_ready() ? 'Connected. New signups go to your audience.' : 'Not connected yet. Newsletter signups are kept under Messages until you connect it.'; ?></p>
			<p class="zvj-help">Two things are sent to your Mailchimp audience: people who sign up to the newsletter on the website (home page and Journal), and event guests who tick "Email me about new events". Event guests get a tag with the event name and date, for example "New Moon circle 1/3/27, 7:00 PM". In Mailchimp: Profile → Extras → API keys, and Audience → Settings → Audience ID.</p>
			<label class="zvj-field"><span>API key</span><?php if ( $p['mc_key'] ) : ?><small>Saved: <?php echo esc_html( zv_tk_mask( $p['mc_key'] ) ); ?>. Leave empty to keep it.</small><?php endif; ?><input type="password" name="mc_key" autocomplete="off" spellcheck="false"></label>
			<label class="zvj-field"><span>Audience ID</span><input type="text" name="mc_list" value="<?php echo esc_attr( $p['mc_list'] ); ?>"></label>
			<label class="zvj-field"><span>Tag for newsletter signups</span><small>Your welcome email in Mailchimp is sent to new subscribers with this tag. Empty = Respiro Homepage.</small><input type="text" name="mc_tag" value="<?php echo esc_attr( $p['mc_tag'] ); ?>" placeholder="Respiro Homepage"></label>
		</section>

		<p><button class="button button-primary button-hero">Save settings</button></p>
	</form>
	</div>
	<?php
}

add_action( 'admin_post_zv_tk_setup', function () {
	$in  = zv_tk_admin_check( 'manage_options' );
	$p   = zv_tk_pay();
	$key = fn( $k ) => trim( preg_replace( '/\s+/', '', (string) ( $in[ $k ] ?? '' ) ) );
	foreach ( array( 'sk', 'whsec', 'mc_key' ) as $k ) {
		if ( '' !== $key( $k ) ) {
			$p[ $k ] = sanitize_text_field( $key( $k ) );
		}
	}
	if ( ! empty( $in['forget'] ) ) {
		$p['sk']    = '';
		$p['whsec'] = '';
	}
	$err = '';
	if ( $p['sk'] && ! preg_match( '/^(sk|rk)_(test|live)_\w+$/', $p['sk'] ) ) {
		$err     = 'That does not look like a Stripe secret key (it starts with sk_live_ or sk_test_). It was not saved.';
		$p['sk'] = zv_tk_pay()['sk'];
	}
	foreach ( array( 'legal_name', 'nif', 'mc_list', 'mc_tag' ) as $k ) {
		$p[ $k ] = sanitize_text_field( $in[ $k ] ?? '' );
	}
	foreach ( array( 'legal_address', 'policy_en', 'policy_es' ) as $k ) {
		$p[ $k ] = sanitize_textarea_field( $in[ $k ] ?? '' );
	}
	$p['notify'] = sanitize_email( $in['notify'] ?? '' );
	update_option( 'zv_pay', $p, false );
	zv_tk_admin_back( 'zv-tickets-setup', array(), $err ?: 'Saved.', (bool) $err );
} );
