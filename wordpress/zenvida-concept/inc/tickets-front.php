<?php
/**
 * Event page parts for tickets: the ticket card (right column), the details step and the
 * confirmation (both open on the event page with ?order=…&k=…). See inc/tickets.php.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Ticket card for the event page's right column. */
function zv_tk_card( $post ) {
	$st   = zv_tk_state( $post->ID );
	$cfg  = $st['cfg'];
	$lang = zv_lang();
	$msg  = zv_tk_flash();
	$e    = $st['e'];
	ob_start();
	?>
	<div class="tk" data-no-translation>
	<?php if ( $msg ) : ?><p class="tk-msg" role="alert"><?php echo esc_html( $msg ); ?></p><?php endif; ?>
	<?php if ( 'open' === $st['state'] ) : ?>
		<form class="tk-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-tk-card>
			<input type="hidden" name="action" value="zv_tk_hold">
			<input type="hidden" name="event" value="<?php echo (int) $post->ID; ?>">
			<input type="hidden" name="lang" value="<?php echo esc_attr( $lang ); ?>">
			<ul class="tk-types">
			<?php foreach ( $cfg['types'] as $ty ) :
				$left = $st['left'][ $ty['id'] ] ?? 0;
				$open = zv_tk_type_open( $ty, $e ) && $left > 0;
				$id   = 'tkq-' . $ty['id'];
				?>
				<li class="tk-type<?php echo $open ? '' : ' is-off'; ?>">
					<div class="tk-type-name">
						<label for="<?php echo esc_attr( $id ); ?>"><b><?php echo esc_html( zv_tr( $ty['name'] ) ); ?></b></label>
						<span class="tk-price"><?php echo esc_html( zv_tk_money( (int) $ty['price'], $lang, true ) ); ?></span>
						<small><?php
						if ( ! $open ) {
							echo esc_html( $left > 0 ? zv__( 'Sales closed' ) : zv__( 'Sold out' ) );
						} elseif ( $left <= 3 ) {
							echo esc_html( 1 === $left ? zv__( 'Only 1 place left' ) : zv__( 'Only {n} places left', array( 'n' => $left ) ) );
						} else {
							echo esc_html( zv__( '{n} places left', array( 'n' => $left ) ) );
						}
						?></small>
					</div>
					<?php if ( $open ) : ?>
					<div class="tk-step">
						<button type="button" data-step="-1" aria-label="<?php echo esc_attr( zv__( 'One ticket less' ) ); ?>">−</button>
						<input type="number" inputmode="numeric" id="<?php echo esc_attr( $id ); ?>" name="qty[<?php echo esc_attr( $ty['id'] ); ?>]" value="<?php echo 1 === count( $cfg['types'] ) ? 1 : 0; ?>" min="0" max="<?php echo (int) min( $left, $cfg['max'] ); ?>" data-price="<?php echo (int) $ty['price']; ?>">
						<button type="button" data-step="1" aria-label="<?php echo esc_attr( zv__( 'One ticket more' ) ); ?>">+</button>
					</div>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
			</ul>

			<details class="tk-code" data-tk-code>
				<summary><?php echo esc_html( zv__( 'Have a discount code?' ) ); ?></summary>
				<div class="tk-code-row">
					<label class="screen-reader-text" for="tkCode"><?php echo esc_html( zv__( 'Discount code' ) ); ?></label>
					<input type="text" id="tkCode" name="code" autocomplete="off" autocapitalize="characters" spellcheck="false" placeholder="<?php echo esc_attr( zv__( 'Code' ) ); ?>">
					<button type="button" class="btn btn-ghost" data-tk-apply><?php echo esc_html( zv__( 'Apply' ) ); ?></button>
				</div>
				<p class="tk-code-note" aria-live="polite"></p>
			</details>

			<div class="tk-sum" aria-live="polite">
				<p class="tk-line tk-off" hidden><span data-tk-offname></span><span data-tk-off></span></p>
				<p class="tk-line tk-total"><span><?php echo esc_html( zv__( 'Total' ) ); ?></span><b data-tk-total>—</b></p>
				<p class="tk-iva"><?php echo esc_html( $cfg['iva'] ? zv__( 'IVA included' ) : zv__( 'No IVA' ) ); ?><span data-tk-iva></span></p>
			</div>
			<button type="submit" class="btn btn-dark"><?php echo esc_html( zv__( 'Continue' ) ); ?></button>
			<p class="tk-secure"><svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg><?php echo esc_html( zv__( 'Secure payment by Stripe' ) ); ?></p>
		</form>
	<?php elseif ( 'full' === $st['state'] ) : ?>
		<p class="tk-state"><b class="ev-full"><?php echo esc_html( zv__( 'Fully booked' ) ); ?></b><br><?php echo esc_html( zv__( 'Leave your email and we will write to you if a place opens up.' ) ); ?></p>
		<form class="tk-wait" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="zv_tk_wait">
			<input type="hidden" name="event" value="<?php echo (int) $post->ID; ?>">
			<input type="hidden" name="lang" value="<?php echo esc_attr( $lang ); ?>">
			<div class="zf-trap" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
			<label class="screen-reader-text" for="tkWait"><?php echo esc_html( zv__( 'Email' ) ); ?></label>
			<input type="email" id="tkWait" name="email" required placeholder="<?php echo esc_attr( zv__( 'Your email' ) ); ?>">
			<button type="submit" class="btn btn-ghost"><?php echo esc_html( zv__( 'Join the waiting list' ) ); ?></button>
		</form>
	<?php elseif ( 'cancelled' === $st['state'] ) : ?>
		<p class="tk-state"><b class="ev-full"><?php echo esc_html( zv__( 'This event is cancelled.' ) ); ?></b></p>
	<?php else : ?>
		<p class="tk-state"><?php echo esc_html( zv__( 'Ticket sales for this event are closed.' ) ); ?></p>
	<?php endif; ?>
	</div>
	<?php
	return ob_get_clean();
}

/** Data for assets/js/tickets.js. */
function zv_tk_script_data( $post_id ) {
	$cfg = zv_tk_cfg( $post_id );
	return array(
		'event' => (int) $post_id,
		'lang'  => zv_lang(),
		'iva'   => (int) $cfg['iva'],
		'max'   => (int) $cfg['max'],
		'rest'  => esc_url_raw( rest_url( 'zv/v1/tk-code' ) ),
		't'     => array(
			'max'     => zv__( 'You can book up to {n} tickets at a time.', array( 'n' => (int) $cfg['max'] ) ),
			'pick'    => zv__( 'Choose at least one ticket.' ),
			'iva'     => zv__( 'IVA included' ),
			'ran_out' => zv__( 'Your time to book ran out. Please choose your tickets again.' ),
			'remove'  => zv__( 'Remove' ),
			'free'    => zv__( 'Free' ),
		),
	);
}

/* ------------------------------------------------------ steps 2 and 3 */

/** The page for one order: details form, waiting for the payment, confirmation, ran out, or places gone. */
function zv_tk_order_page( $o ) {
	$sid = isset( $_GET['paid'] ) ? sanitize_text_field( wp_unslash( $_GET['paid'] ) ) : ''; // phpcs:ignore -- back from Stripe: the payment page that was paid
	if ( $sid && preg_match( '/^cs_[A-Za-z0-9_]+$/', $sid ) && in_array( $o['status'], array( 'held', 'expired', 'paid' ), true ) && ! in_array( $sid, (array) ( $o['settled'] ?? array() ), true ) ) {
		zv_tk_sync_session( $sid ); // also when the booking is paid already: a second payment is sent straight back
		$o = zv_tk_order_fresh( $o['id'] );
	}
	$post = get_post( $o['event'] );
	$e    = zv_event( $post->ID );
	$back = get_permalink( $post );
	nocache_headers();
	get_header();
	echo '<main id="main" class="tk-page" data-no-translation><div class="wrap">';
	echo '<a class="tk-back" href="' . esc_url( $back ) . '">← ' . esc_html( zv_tr( get_the_title( $post ) ) ) . '</a>';
	if ( 'paid' === $o['status'] ) {
		zv_tk_done( $o, $post, $e );
	} elseif ( 'held' === $o['status'] && isset( $_GET['paid'] ) ) { // phpcs:ignore
		echo '<div class="tk-wait-pay"><h1>' . esc_html( zv__( 'Confirming your payment…' ) ) . '</h1><p>' . esc_html( zv__( 'This takes a few seconds. The page refreshes by itself.' ) ) . '</p></div>';
		echo '<script>setTimeout(function(){location.reload()},4000)</script>';
	} elseif ( 'held' === $o['status'] && (int) $o['held_until'] > time() && ! zv_tk_fits( $o ) ) {
		echo '<div class="tk-wait-pay"><h1>' . esc_html( zv__( 'Sorry, these places are gone' ) ) . '</h1><p>' . esc_html( zv__( 'Someone else booked the last places. You have not paid anything.' ) ) . '</p><p><a class="btn btn-dark" href="' . esc_url( $back . '#book' ) . '">' . esc_html( zv__( 'Back to the event' ) ) . '</a></p></div>';
	} elseif ( 'held' === $o['status'] && (int) $o['held_until'] > time() ) {
		zv_tk_details( $o, $post, $e );
	} elseif ( 'refunded' === $o['status'] && ! empty( $o['oversold'] ) ) {
		echo '<div class="tk-wait-pay"><h1>' . esc_html( 'cancelled' === ( $o['why'] ?? '' ) ? zv__( 'Sorry, this event was cancelled while you were paying' ) : zv__( 'Sorry, the last places were booked while you were paying' ) ) . '</h1><p>' . esc_html( zv__( 'We refunded your payment in full. Banks usually take 5 to 10 days to show it.' ) ) . '</p><p><a class="btn btn-dark" href="' . esc_url( $back ) . '">' . esc_html( zv__( 'Back to the event' ) ) . '</a></p></div>';
	} elseif ( 'refunded' === $o['status'] ) {
		echo '<div class="tk-wait-pay"><h1>' . esc_html( zv__( 'This booking was refunded.' ) ) . '</h1><p><a class="btn btn-dark" href="' . esc_url( $back ) . '">' . esc_html( zv__( 'Back to the event' ) ) . '</a></p></div>';
	} else {
		echo '<div class="tk-wait-pay"><h1>' . esc_html( zv__( 'Your time to book ran out' ) ) . '</h1><p>' . esc_html( zv__( 'Please choose your tickets again.' ) ) . '</p><p><a class="btn btn-dark" href="' . esc_url( $back . '#book' ) . '">' . esc_html( zv__( 'Choose tickets' ) ) . '</a></p></div>';
	}
	echo '</div></main>';
	get_footer();
}

/** Order summary box (details step and confirmation). */
function zv_tk_summary( $o, $post, $e ) {
	$lang = zv_lang();
	$img  = $e['image'] ? zv_image( $e['image'], array( 'sizes' => '120px', 'alt' => '' ) ) : '';
	ob_start();
	?>
	<div class="tk-summary">
		<div class="tk-sum-ev">
			<?php echo $img; // phpcs:ignore ?>
			<div><b><?php echo esc_html( zv_tr( get_the_title( $post ) ) ); ?></b><span><?php echo esc_html( zv_event_when( $e, true ) ); ?></span><span><?php echo esc_html( zv_event_location( $e ) ); ?></span></div>
		</div>
		<?php foreach ( $o['lines'] as $l ) : ?>
			<p class="tk-line"><span><?php echo (int) $l['qty']; ?> × <?php echo esc_html( zv_tr( $l['name'] ) ); ?></span><span><?php echo esc_html( zv_tk_money( $l['unit'] * $l['qty'], $lang ) ); ?></span></p>
		<?php endforeach; ?>
		<?php if ( $o['discount'] ) : ?>
			<p class="tk-line tk-off"><span><?php echo esc_html( zv__( 'Code {code}', array( 'code' => $o['code'] ) ) ); ?></span><span><?php echo esc_html( zv_tk_money( -$o['discount'], $lang ) ); ?></span></p>
		<?php endif; ?>
		<p class="tk-line tk-total"><span><?php echo esc_html( zv__( 'Total' ) ); ?></span><b><?php echo esc_html( zv_tk_money( $o['total'], $lang ) ); ?></b></p>
		<p class="tk-iva"><?php echo esc_html( $o['iva_rate'] ? zv__( 'IVA included' ) . ' (' . $o['iva_rate'] . '%): ' . zv_tk_money( zv_tk_iva( $o['total'], $o['iva_rate'] ), $lang ) : zv__( 'No IVA' ) ); ?></p>
	</div>
	<?php
	return ob_get_clean();
}

/** Step 2: who is coming. */
function zv_tk_details( $o, $post, $e ) {
	$cfg   = zv_tk_cfg( $post->ID );
	$lang  = zv_lang();
	$count = array_sum( array_map( fn( $l ) => (int) $l['qty'], $o['lines'] ) );
	$msg   = (string) ( $o['flash'] ?? '' ); // left by the last try (zv_tk_back), shown once
	$form  = wp_parse_args( (array) ( $o['form'] ?? array() ), array( 'email' => '', 'cc' => '+34', 'phone' => '', 'names' => array(), 'terms' => false, 'bad' => '' ) );
	$bad   = $msg ? (string) $form['bad'] : '';
	$inv   = fn( $f ) => $bad === $f ? ' aria-invalid="true" autofocus' : '';
	if ( $msg || $bad ) {
		$o['flash']       = '';
		$o['form']['bad'] = '';
		zv_tk_save_order( $o );
	}
	$q     = trim( (string) ( 'es' === $lang && $cfg['question_es'] ? $cfg['question_es'] : zv_tr( $cfg['question'] ) ) );
	$pay   = zv_tk_pay();
	$pol   = trim( (string) ( 'es' === $lang && $pay['policy_es'] ? $pay['policy_es'] : $pay['policy_en'] ) );
	$terms = get_privacy_policy_url();
	$ccs   = array( '+34' => 'ES +34', '+44' => 'UK +44', '+1' => 'US +1', '+33' => 'FR +33', '+49' => 'DE +49', '+39' => 'IT +39', '+351' => 'PT +351', '+31' => 'NL +31', '+353' => 'IE +353', '+52' => 'MX +52', '+54' => 'AR +54', '+57' => 'CO +57', '+90' => 'TR +90', '' => zv__( 'Other' ) );
	?>
	<div class="tk-steps" aria-label="<?php echo esc_attr( zv__( 'Steps' ) ); ?>"><span class="done">1 <?php echo esc_html( zv__( 'Tickets' ) ); ?></span><span class="on" aria-current="step">2 <?php echo esc_html( zv__( 'Your details' ) ); ?></span><span>3 <?php echo esc_html( zv__( 'Payment' ) ); ?></span></div>
	<div class="tk-grid">
		<form class="zform tk-details" id="details" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-tk-details>
			<h1><?php echo esc_html( zv__( 'Your details' ) ); ?></h1>
			<?php if ( $msg ) : ?><p class="tk-msg" role="alert"><?php echo esc_html( $msg ); ?></p><?php endif; ?>
			<input type="hidden" name="action" value="zv_tk_pay">
			<input type="hidden" name="order" value="<?php echo (int) $o['id']; ?>">
			<input type="hidden" name="k" value="<?php echo esc_attr( $o['token'] ); ?>">
			<div class="zf-row">
				<label><?php echo esc_html( zv__( 'First name' ) ); ?> <input type="text" name="first" required autocomplete="given-name" value="<?php echo esc_attr( $o['buyer']['first'] ); ?>"<?php echo $inv( 'first' ); // phpcs:ignore ?>></label>
				<label><?php echo esc_html( zv__( 'Last name' ) ); ?> <input type="text" name="last" required autocomplete="family-name" value="<?php echo esc_attr( $o['buyer']['last'] ); ?>"<?php echo $inv( 'last' ); // phpcs:ignore ?>></label>
			</div>
			<label><?php echo esc_html( zv__( 'Email' ) ); ?> <small><?php echo esc_html( zv__( 'We send your tickets here.' ) ); ?></small><input type="email" name="email" required autocomplete="email" pattern="[^@\s]+@[^@\s]+\.[^@\s]+" title="<?php echo esc_attr( zv__( 'Please check your email address.' ) ); ?>" value="<?php echo esc_attr( $o['buyer']['email'] ?: $form['email'] ); ?>"<?php echo $inv( 'email' ); // phpcs:ignore ?>></label>
			<?php if ( $cfg['ask_wa'] ) : ?>
			<label><?php echo esc_html( zv__( 'Phone or WhatsApp' ) ); ?> <small><?php echo esc_html( zv__( 'Only if something changes on the day.' ) ); ?></small>
				<span class="tk-phone">
					<select name="cc" aria-label="<?php echo esc_attr( zv__( 'Country code' ) ); ?>"><?php foreach ( $ccs as $v => $t ) : ?><option value="<?php echo esc_attr( $v ); ?>"<?php selected( (string) $form['cc'], (string) $v ); ?>><?php echo esc_html( $t ); ?></option><?php endforeach; ?></select>
					<input type="tel" name="phone" required autocomplete="tel-national" inputmode="tel" pattern=".*\d.*\d.*\d.*\d.*\d.*\d.*" title="<?php echo esc_attr( zv__( 'Please add a phone number with at least 6 digits.' ) ); ?>" value="<?php echo esc_attr( $form['phone'] ); ?>"<?php echo $inv( 'phone' ); // phpcs:ignore ?>>
				</span>
			</label>
			<?php endif; ?>
			<?php if ( $cfg['ask_names'] && $count > 1 ) : ?>
			<fieldset class="zf-group tk-names">
				<legend><?php echo esc_html( zv__( 'Names on the tickets' ) ); ?></legend>
				<p class="tk-help"><?php echo esc_html( zv__( 'Ticket 1 is yours. Add the others if you know them, or leave them empty.' ) ); ?></p>
				<?php for ( $i = 2; $i <= $count; $i++ ) : ?>
					<label><?php echo esc_html( zv__( 'Ticket {n}', array( 'n' => $i ) ) ); ?> <input type="text" name="names[]" autocomplete="off" placeholder="<?php echo esc_attr( zv__( 'Full name (optional)' ) ); ?>" value="<?php echo esc_attr( (string) ( $form['names'][ $i - 2 ] ?? '' ) ); ?>"></label>
				<?php endfor; ?>
			</fieldset>
			<?php endif; ?>
			<?php if ( $cfg['question'] ) : ?>
			<label><?php echo esc_html( $q ); ?> <small><?php echo esc_html( zv__( 'Optional' ) ); ?></small><input type="text" name="answer" maxlength="300" value="<?php echo esc_attr( $o['answer'] ); ?>"></label>
			<?php endif; ?>
			<label class="zf-consent"><input type="checkbox" name="news" value="1"<?php checked( ! empty( $o['news'] ) ); ?>> <span><?php echo esc_html( zv__( 'Email me about new events and offers. You can stop any time.' ) ); ?></span></label>
			<label class="zf-consent"><input type="checkbox" name="terms" value="1" required<?php checked( ! empty( $form['terms'] ) ); ?><?php echo $inv( 'terms' ); // phpcs:ignore ?>> <span><?php
				echo esc_html( zv__( 'I agree to the booking terms and that ZenVida keeps my details for this booking.' ) );
				if ( $terms ) {
					echo ' <a href="' . esc_url( $terms ) . '" target="_blank" rel="noopener">' . esc_html( zv__( 'Privacy policy' ) ) . '</a>';
				}
			?></span></label>
			<?php if ( $pol ) : ?><p class="tk-policy"><b><?php echo esc_html( zv__( 'Cancellations' ) ); ?>:</b> <?php echo esc_html( $pol ); ?></p><?php endif; ?>
			<button type="submit" class="btn btn-dark tk-pay"><?php echo esc_html( $o['total'] > 0 ? zv__( 'Pay {amount}', array( 'amount' => zv_tk_money( $o['total'], $lang ) ) ) : zv__( 'Confirm booking' ) ); ?></button>
			<?php if ( $o['total'] > 0 ) : ?><p class="tk-secure"><?php echo esc_html( zv__( 'You pay on Stripe\'s secure page: card, Apple Pay or Google Pay.' ) ); ?></p><?php endif; ?>
		</form>
		<aside>
			<?php echo zv_tk_summary( $o, $post, $e ); // phpcs:ignore ?>
			<p class="tk-hold" data-tk-until="<?php echo (int) $o['held_until']; ?>"><?php echo wp_kses( zv__( 'Your tickets are confirmed when you pay. Time left to finish: {time}.', array( 'time' => '<b data-tk-left>' . esc_html( gmdate( 'i:s', max( 0, (int) $o['held_until'] - time() ) ) ) . '</b>' ) ), array( 'b' => array( 'data-tk-left' => true ) ) ); ?></p>
		</aside>
	</div>
	<?php
}

/** Step 3: you're booked. */
function zv_tk_done( $o, $post, $e ) {
	$lang  = zv_lang();
	$cal   = zv_event_times( $e )[0] && 'past' !== zv_event_state( $e );
	$more  = zv_events( 'upcoming', 1, $post->ID );
	?>
	<div class="tk-steps" aria-label="<?php echo esc_attr( zv__( 'Steps' ) ); ?>"><span class="done">1 <?php echo esc_html( zv__( 'Tickets' ) ); ?></span><span class="done">2 <?php echo esc_html( zv__( 'Your details' ) ); ?></span><span class="done">3 <?php echo esc_html( zv__( 'Payment' ) ); ?></span></div>
	<div class="tk-grid">
		<div class="tk-done">
			<span class="tk-tick" aria-hidden="true">✓</span>
			<h1><?php echo esc_html( zv__( 'You\'re booked, {name}!', array( 'name' => $o['buyer']['first'] ) ) ); ?></h1>
			<p class="lead"><?php echo esc_html( zv__( 'We emailed your tickets to {email}. Show the QR code at the door, on your phone or printed.', array( 'email' => $o['buyer']['email'] ) ) ); ?></p>
			<p class="tk-ref"><?php echo esc_html( zv__( 'Booking {n}', array( 'n' => $o['number'] ) ) ); ?></p>
			<ul class="tk-tickets">
				<?php foreach ( $o['guests'] as $g ) : ?>
				<li>
					<?php echo zv_qr_svg( zv_tk_checkin_url( $g['n'] ), 112, zv__( 'Ticket QR code' ) ); // phpcs:ignore ?>
					<div><b><?php echo esc_html( zv_tk_guest_name( $g, $o ) ); ?></b><span><?php echo esc_html( zv_tr( $g['tname'] ) ); ?></span><small><?php echo esc_html( $g['n'] ); ?></small></div>
				</li>
				<?php endforeach; ?>
			</ul>
			<div class="tk-actions">
				<?php if ( $cal ) : ?>
				<a class="btn btn-dark" href="<?php echo esc_url( zv_event_gcal( $post, $e ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( zv__( 'Add to Google Calendar' ) ); ?></a>
				<a class="btn btn-ghost" href="<?php echo esc_url( add_query_arg( 'ics', 1, get_permalink( $post ) ) ); ?>"><?php echo esc_html( zv__( 'Apple / Outlook' ) ); ?></a>
				<?php endif; ?>
				<a class="btn btn-ghost" href="<?php echo esc_url( zv_opt( 'maps_url' ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( zv__( 'Directions' ) ); ?></a>
			</div>
		</div>
		<aside>
			<?php echo zv_tk_summary( $o, $post, $e ); // phpcs:ignore ?>
			<?php if ( $o['total'] <= 0 && $o['code'] ) : ?><p class="tk-hold"><?php echo esc_html( zv__( 'Free with the code {code}', array( 'code' => $o['code'] ) ) ); ?></p>
			<?php elseif ( $o['total'] > 0 && $o['method'] ) : ?><p class="tk-hold"><?php echo esc_html( zv__( 'Paid with {method}', array( 'method' => $o['method'] ) ) ); ?></p><?php endif; ?>
			<?php if ( $more ) : list( $mp, $me ) = $more[0]; ?>
			<a class="tk-next" href="<?php echo esc_url( get_permalink( $mp ) ); ?>"><small><?php echo esc_html( zv__( 'Next event' ) ); ?></small><b><?php echo esc_html( zv_tr( get_the_title( $mp ) ) ); ?></b><span><?php echo esc_html( zv_event_when( $me, true ) ); ?></span></a>
			<?php endif; ?>
		</aside>
	</div>
	<?php
}

add_action( 'wp_enqueue_scripts', function () {
	if ( ! is_singular( 'zv_event' ) ) {
		return;
	}
	$f = '/assets/js/tickets.js';
	wp_enqueue_script( 'zv-tickets', get_template_directory_uri() . $f, array(), ZV_VERSION . '.' . filemtime( get_template_directory() . $f ), true );
	wp_add_inline_script( 'zv-tickets', 'window.ZV_TK = ' . wp_json_encode( zv_tk_script_data( get_queried_object_id() ) ) . ';', 'before' );
}, 21 );
