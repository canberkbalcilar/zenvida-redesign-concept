<?php
/**
 * Ticket emails (in the guest's booking language) and the invoice PDF.
 * Tickets, reminder, refund, event cancelled, and a short "new booking" note to the team.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Send one HTML email. $attach: list of file paths. */
function zv_tk_mail( $to, $subject, $html, $attach = array() ) {
	$from_mail = zv_opt( 'email' );
	$headers   = array( 'Content-Type: text/html; charset=UTF-8' );
	if ( is_email( $from_mail ) ) {
		$headers[] = 'Reply-To: ZenVida <' . $from_mail . '>';
	}
	$name = fn() => 'ZenVida';
	add_filter( 'wp_mail_from_name', $name );
	$ok = wp_mail( $to, $subject, $html, $headers, $attach );
	remove_filter( 'wp_mail_from_name', $name );
	return $ok;
}

/** The shared email frame: wordmark, content, address. */
function zv_tk_mail_frame( $inner, $lang, $preheader = '' ) {
	$addr = trim( zv_opt( 'address1' ) . ', Madrid' );
	$foot = zv_tk__( 'Questions? Just reply to this email or write to us on WhatsApp.', $lang );
	return '<!doctype html><html lang="' . esc_attr( $lang ) . '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>ZenVida</title></head>'
		. '<body style="margin:0;padding:0;background:#F6F4EC;color:#191919;font-family:Helvetica,Arial,sans-serif;">'
		. ( $preheader ? '<div style="display:none;max-height:0;overflow:hidden;">' . esc_html( $preheader ) . '</div>' : '' )
		. '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F6F4EC;"><tr><td align="center" style="padding:28px 12px;">'
		. '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#FFFEF8;border:1px solid #E8E4DA;border-radius:18px;">'
		. '<tr><td style="padding:26px 32px 18px;border-bottom:1px solid #E8E4DA;font:600 20px Georgia,serif;letter-spacing:.32em;color:#191919;">ZENVIDA</td></tr>'
		. '<tr><td style="padding:28px 32px 8px;font-size:15px;line-height:1.6;">' . $inner . '</td></tr>'
		. '<tr><td style="padding:18px 32px 28px;font-size:12.5px;line-height:1.6;color:#6E6E6B;border-top:1px solid #E8E4DA;">' . esc_html( $foot ) . '<br>ZenVida · ' . esc_html( $addr ) . ' · <a href="' . esc_url( home_url( '/' ) ) . '" style="color:#6E6E6B;">' . esc_html( wp_parse_url( home_url(), PHP_URL_HOST ) ) . '</a></td></tr>'
		. '</table></td></tr></table></body></html>';
}

/** Event block for emails: name, date, place. */
function zv_tk_mail_event( $o ) {
	$post = get_post( $o['event'] );
	$e    = zv_event( $o['event'] );
	return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F6F4EC;border-radius:14px;margin:18px 0;"><tr><td style="padding:16px 18px;">'
		. '<div style="font:500 22px/1.25 Georgia,serif;margin-bottom:4px;">' . esc_html( zv_tr( zv_event_name( $post ) ) ) . '</div>'
		. '<div style="font-size:14px;color:#474746;">' . esc_html( zv_event_when( $e ) ) . '<br>' . esc_html( zv_event_location( $e ) ) . '</div>'
		. '</td></tr></table>';
}

function zv_tk_btn( $url, $label ) {
	return '<a href="' . esc_url( $url ) . '" style="display:inline-block;background:#191919;color:#FFFEF8;text-decoration:none;font-weight:600;font-size:14px;padding:12px 22px;border-radius:999px;margin:0 8px 8px 0;">' . esc_html( $label ) . '</a>';
}

/** The guest's tickets, with a QR code each, the invoice attached. Also used by "Resend". */
function zv_tk_send_tickets( $o ) {
	if ( ! $o || ! is_email( $o['buyer']['email'] ) ) {
		return false;
	}
	$lang = $o['lang'];
	return zv_tk_in( $lang, function () use ( $o, $lang ) {
		$post  = get_post( $o['event'] );
		$e     = zv_event( $o['event'] );
		$cfg   = zv_tk_cfg( $o['event'] );
		$title = zv_tr( zv_event_name( $post ) );
		$rows  = '';
		foreach ( $o['guests'] as $g ) {
			$qr    = add_query_arg( 'zv_qr', zv_tk_ticket_code( $g['n'] ), home_url( '/' ) );
			$rows .= '<tr><td style="padding:10px 0;border-top:1px solid #E8E4DA;" width="132"><img src="' . esc_url( $qr ) . '" width="120" height="120" alt="QR" style="display:block;border:0;"></td>'
				. '<td style="padding:10px 0 10px 12px;border-top:1px solid #E8E4DA;"><b style="font-size:16px;">' . esc_html( zv_tk_guest_name( $g, $o ) ) . '</b><br><span style="color:#474746;">' . esc_html( zv_tr( $g['tname'] ) ) . '</span><br><span style="font-size:12px;color:#6E6E6B;">' . esc_html( $g['n'] ) . '</span></td></tr>';
		}
		$note  = trim( (string) ( 'es' === $lang && $cfg['note_es'] ? $cfg['note_es'] : $cfg['note_en'] ) );
		$lines = '';
		foreach ( $o['lines'] as $l ) {
			$lines .= '<tr><td style="padding:3px 0;">' . (int) $l['qty'] . ' × ' . esc_html( zv_tr( $l['name'] ) ) . '</td><td align="right">' . esc_html( zv_tk_money( $l['unit'] * $l['qty'], $lang ) ) . '</td></tr>';
		}
		if ( $o['discount'] ) {
			$lines .= '<tr><td style="padding:3px 0;color:#474746;">' . esc_html( zv__( 'Code {code}', array( 'code' => $o['code'] ) ) ) . '</td><td align="right" style="color:#474746;">' . esc_html( zv_tk_money( -$o['discount'], $lang ) ) . '</td></tr>';
		}
		$lines .= '<tr><td style="padding:8px 0 0;border-top:1px solid #E8E4DA;font-weight:600;">' . esc_html( zv__( 'Total' ) ) . '</td><td align="right" style="padding:8px 0 0;border-top:1px solid #E8E4DA;font-weight:600;">' . esc_html( zv_tk_money( $o['total'], $lang ) ) . '</td></tr>';
		$lines .= '<tr><td colspan="2" align="right" style="font-size:12px;color:#6E6E6B;">' . esc_html( $o['iva_rate'] ? zv__( 'IVA included' ) . ' (' . $o['iva_rate'] . '%): ' . zv_tk_money( zv_tk_iva( $o['total'], $o['iva_rate'] ), $lang ) : zv__( 'No IVA' ) ) . '</td></tr>';

		$pdf    = $o['invoice'] ? zv_tk_invoice_file( $o ) : '';
		$times  = zv_event_times( $e );
		$inner  = '<h1 style="font:500 30px/1.15 Georgia,serif;margin:0 0 8px;">' . esc_html( zv__( 'You\'re booked, {name}!', array( 'name' => $o['buyer']['first'] ) ) ) . '</h1>'
			. '<p style="margin:0;color:#474746;">' . esc_html( zv__( 'Here are your tickets. Show the QR code at the door, on your phone or printed.' ) ) . '</p>'
			. zv_tk_mail_event( $o )
			. ( $note ? '<p style="margin:0 0 16px;padding:12px 16px;border-left:3px solid #191919;background:#fff;">' . nl2br( esc_html( $note ) ) . '</p>' : '' )
			. '<table role="presentation" width="100%" cellpadding="0" cellspacing="0">' . $rows . '</table>'
			. '<p style="margin:18px 0 8px;">' . ( $times[0] ? zv_tk_btn( zv_event_gcal( $post, $e ), zv__( 'Add to Google Calendar' ) ) . zv_tk_btn( add_query_arg( 'ics', 1, get_permalink( $post ) ), zv__( 'Apple / Outlook' ) ) : '' ) . zv_tk_btn( zv_opt( 'maps_url' ), zv__( 'Directions' ) ) . '</p>'
			. '<p style="margin:18px 0 6px;font-size:12px;font-weight:600;letter-spacing:.08em;text-transform:uppercase;color:#6E6E6B;">' . esc_html( zv__( 'Booking {n}', array( 'n' => $o['number'] ) ) ) . '</p>'
			. '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:14px;">' . $lines . '</table>'
			. ( $pdf ? '<p style="margin:14px 0 0;font-size:13px;color:#474746;">' . esc_html( zv__( 'Your invoice is attached as a PDF.' ) ) . '</p>' : '' )
			. '<p style="margin:14px 0 0;font-size:13px;"><a href="' . esc_url( zv_tk_link( $o ) ) . '" style="color:#191919;">' . esc_html( zv__( 'See your booking online' ) ) . '</a></p>';
		$ok = zv_tk_mail( $o['buyer']['email'], zv__( 'Your tickets: {event}', array( 'event' => $title ) ), zv_tk_mail_frame( $inner, $lang, zv_event_when( $e, true ) ), $pdf ? array( $pdf ) : array() );
		if ( $pdf ) {
			wp_delete_file( $pdf );
		}
		return $ok;
	} );
}

function zv_tk_send_reminder( $o ) {
	$lang = $o['lang'];
	return zv_tk_in( $lang, function () use ( $o, $lang ) {
		$post  = get_post( $o['event'] );
		$e     = zv_event( $o['event'] );
		$cfg   = zv_tk_cfg( $o['event'] );
		$note  = trim( (string) ( 'es' === $lang && $cfg['note_es'] ? $cfg['note_es'] : $cfg['note_en'] ) );
		$n     = count( $o['guests'] );
		$inner = '<h1 style="font:500 28px/1.15 Georgia,serif;margin:0 0 8px;">' . esc_html( zv__( 'See you soon, {name}', array( 'name' => $o['buyer']['first'] ) ) ) . '</h1>'
			. '<p style="margin:0;color:#474746;">' . esc_html( 1 === $n ? zv__( 'A reminder of your booking. You have 1 ticket.' ) : zv__( 'A reminder of your booking. You have {n} tickets.', array( 'n' => $n ) ) ) . '</p>'
			. zv_tk_mail_event( $o )
			. ( $note ? '<p style="margin:0 0 16px;padding:12px 16px;border-left:3px solid #191919;background:#fff;">' . nl2br( esc_html( $note ) ) . '</p>' : '' )
			. '<p style="margin:8px 0;">' . zv_tk_btn( zv_tk_link( $o ), zv__( 'Show my tickets' ) ) . zv_tk_btn( zv_opt( 'maps_url' ), zv__( 'Directions' ) ) . '</p>';
		return zv_tk_mail( $o['buyer']['email'], zv__( 'Reminder: {event}', array( 'event' => zv_tr( zv_event_name( $post ) ) ) ), zv_tk_mail_frame( $inner, $lang, zv_event_when( $e, true ) ) );
	} );
}

function zv_tk_send_refund( $o ) {
	$lang = $o['lang'];
	return zv_tk_in( $lang, function () use ( $o, $lang ) {
		$late  = ! empty( $o['oversold'] ); // paid after the last places were sold
		$post  = get_post( $o['event'] );
		$inner = '<h1 style="font:500 28px/1.15 Georgia,serif;margin:0 0 8px;">' . esc_html( $late ? zv__( 'We could not confirm your booking' ) : zv__( 'Your booking is refunded' ) ) . '</h1>'
			. ( $late ? '<p style="margin:0 0 8px;color:#474746;">' . esc_html( zv__( 'cancelled' === ( $o['why'] ?? '' ) ? 'Sorry, {name}. This event was cancelled while you were paying.' : 'Sorry, {name}. The last places were booked while you were paying.', array( 'name' => $o['buyer']['first'] ) ) ) . '</p>' : '' )
			. '<p style="margin:0;color:#474746;">' . esc_html( $o['total'] > 0 ? zv__( 'We refunded {amount} to the card you paid with. Banks usually take 5 to 10 days to show it.', array( 'amount' => zv_tk_money( $o['total'], $lang ) ) ) : zv__( 'Your booking is cancelled.' ) ) . '</p>'
			. zv_tk_mail_event( $o )
			. '<p style="margin:0;font-size:13px;color:#6E6E6B;">' . esc_html( zv__( 'Booking {n}', array( 'n' => $o['number'] ) ) ) . '</p>';
		return zv_tk_mail( $o['buyer']['email'], zv__( 'Refund: {event}', array( 'event' => zv_tr( zv_event_name( $post ) ) ) ), zv_tk_mail_frame( $inner, $lang ) );
	} );
}

/** The event is cancelled: one email to each guest (the team refunds from the guest list). */
function zv_tk_send_cancel( $o, $text = '' ) {
	$lang = $o['lang'];
	return zv_tk_in( $lang, function () use ( $o, $lang, $text ) {
		$post  = get_post( $o['event'] );
		$inner = '<h1 style="font:500 28px/1.15 Georgia,serif;margin:0 0 8px;">' . esc_html( zv__( 'This event is cancelled' ) ) . '</h1>'
			. '<p style="margin:0;color:#474746;">' . esc_html( zv__( 'We are sorry, {name}. We had to cancel this event. You get all your money back, we are sending the refund now.', array( 'name' => $o['buyer']['first'] ) ) ) . '</p>'
			. zv_tk_mail_event( $o )
			. ( $text ? '<p style="margin:0 0 16px;">' . nl2br( esc_html( $text ) ) . '</p>' : '' );
		return zv_tk_mail( $o['buyer']['email'], zv__( 'Cancelled: {event}', array( 'event' => zv_tr( zv_event_name( $post ) ) ) ), zv_tk_mail_frame( $inner, $lang ) );
	} );
}

/** "Email all guests" from the guest list: the team's own message, in plain words. */
function zv_tk_send_message( $o, $subject, $text ) {
	$inner = '<p style="margin:0 0 6px;">' . esc_html( $o['buyer']['first'] ) . ',</p><p style="margin:0;">' . nl2br( esc_html( $text ) ) . '</p>' . zv_tk_mail_event( $o );
	return zv_tk_in( $o['lang'], fn() => zv_tk_mail( $o['buyer']['email'], $subject, zv_tk_mail_frame( $inner, $o['lang'] ) ) );
}

/** Short note to the team (Ticket settings → Team email, else the contact email). */
function zv_tk_notify_team( $o ) {
	$to = zv_tk_pay()['notify'] ?: ( zv_opt( 'contact_to' ) ?: zv_opt( 'email' ) );
	if ( ! is_email( $to ) ) {
		return;
	}
	$post = get_post( $o['event'] );
	$st   = zv_tk_state( $o['event'] );
	$sold = $st['places'] - $st['left_total'];
	$what = implode( ', ', array_map( fn( $l ) => $l['qty'] . ' × ' . $l['name'], $o['lines'] ) );
	$body = array(
		'New booking: ' . zv_event_name( $post ),
		'',
		trim( $o['buyer']['first'] . ' ' . $o['buyer']['last'] ) . ' · ' . $o['buyer']['email'] . ( $o['buyer']['phone'] ? ' · ' . $o['buyer']['phone'] : '' ),
		$what . ' · ' . zv_tk_money( $o['total'], 'en' ) . ( $o['code'] ? ' (code ' . $o['code'] . ')' : '' ),
	);
	if ( $o['answer'] ) {
		$body[] = 'Answer: ' . $o['answer'];
	}
	array_push( $body, '', $sold . ' of ' . $st['places'] . ' places taken.', 'Guest list: ' . admin_url( 'admin.php?page=zv-guests&event=' . (int) $o['event'] ) );
	wp_mail( $to, '[ZenVida] New booking ' . $o['number'] . ': ' . zv_event_name( $post ), implode( "\n", $body ) );
}

/* ------------------------------------------------------- invoice PDF */

/** Seller details are filled in under Events → Ticket settings. */
function zv_tk_invoice_ready() {
	$p = zv_tk_pay();
	return '' !== trim( $p['legal_name'] ) && '' !== trim( $p['nif'] );
}

/** Write the invoice to a temporary file and return its path ('' when the seller details are missing). */
function zv_tk_invoice_file( $o ) {
	if ( ! zv_tk_invoice_ready() || ! $o['invoice'] ) {
		return '';
	}
	$dir  = trailingslashit( get_temp_dir() ) . 'zv-inv-' . wp_generate_password( 8, false );
	wp_mkdir_p( $dir );
	$path = $dir . '/ZenVida-' . sanitize_file_name( $o['invoice'] ) . '.pdf';
	file_put_contents( $path, zv_tk_invoice_pdf( $o ) ); // phpcs:ignore
	return $path;
}

/** Text for the PDF's built-in fonts (Windows-1252, so € and Spanish letters work). */
function zv_tk_pdf_txt( $s ) {
	$s = (string) $s;
	$c = function_exists( 'mb_convert_encoding' ) ? @mb_convert_encoding( $s, 'Windows-1252', 'UTF-8' ) : false; // phpcs:ignore
	if ( false === $c && function_exists( 'iconv' ) ) {
		$c = @iconv( 'UTF-8', 'Windows-1252//TRANSLIT', $s ); // phpcs:ignore
	}
	$c = false === $c ? preg_replace( '/[^\x20-\x7E]/', '?', $s ) : $c;
	return '(' . strtr( $c, array( '\\' => '\\\\', '(' => '\\(', ')' => '\\)', "\r" => '', "\n" => ' ' ) ) . ')';
}

/** Width of a text in points, from Helvetica's character widths (characters 32 to 126; others count as 556). */
function zv_tk_pdf_w( $s, $size, $bold = false ) {
	static $w = array(
		'' => array( 278, 278, 355, 556, 556, 889, 667, 191, 333, 333, 389, 584, 278, 333, 278, 278, 556, 556, 556, 556, 556, 556, 556, 556, 556, 556, 278, 278, 584, 584, 584, 556, 1015, 667, 667, 722, 722, 667, 611, 778, 722, 278, 500, 667, 556, 833, 722, 778, 667, 778, 722, 667, 611, 722, 667, 944, 667, 667, 611, 278, 278, 278, 469, 556, 333, 556, 556, 500, 556, 556, 278, 556, 556, 222, 222, 500, 222, 833, 556, 556, 556, 556, 333, 500, 278, 556, 500, 722, 500, 500, 500, 334, 260, 334, 584 ),
		'b' => array( 278, 333, 474, 556, 556, 889, 722, 238, 333, 333, 389, 584, 278, 333, 278, 278, 556, 556, 556, 556, 556, 556, 556, 556, 556, 556, 333, 333, 584, 584, 584, 611, 975, 722, 722, 722, 722, 667, 611, 778, 722, 278, 556, 722, 611, 833, 722, 778, 667, 778, 722, 667, 611, 722, 667, 944, 667, 667, 611, 333, 278, 333, 584, 556, 333, 556, 611, 556, 611, 556, 333, 611, 611, 278, 278, 556, 278, 889, 611, 611, 611, 611, 389, 556, 333, 611, 556, 778, 556, 556, 500, 389, 280, 389, 584 ),
	);
	$t = substr( zv_tk_pdf_txt( $s ), 1, -1 );
	$t = strtr( $t, array( '\\\\' => '\\', '\\(' => '(', '\\)' => ')' ) );
	$n = 0;
	foreach ( str_split( $t ) as $ch ) {
		$o  = ord( $ch );
		$n += ( $o >= 32 && $o <= 126 ) ? $w[ $bold ? 'b' : '' ][ $o - 32 ] : 556;
	}
	return $n * $size / 1000;
}

/**
 * A simplified invoice (factura simplificada), one A4 page. Labels in Spanish with English below.
 * Prices include IVA, so the base and the IVA are worked out from the total.
 */
function zv_tk_invoice_pdf( $o ) {
	$p    = zv_tk_pay();
	$post = get_post( $o['event'] );
	$e    = zv_event( $o['event'] );
	$rate = (int) $o['iva_rate'];
	$iva  = zv_tk_iva( $o['total'], $rate );
	$m    = fn( $c ) => number_format( $c / 100, 2, ',', '.' ) . ' €';
	$ops  = array();
	$text = function ( $x, $y, $s, $size = 10, $bold = false, $gray = false ) use ( &$ops ) {
		$ops[] = ( $gray ? '0.43 0.43 0.42 rg ' : '0.1 0.1 0.1 rg ' ) . 'BT /' . ( $bold ? 'F2' : 'F1' ) . ' ' . $size . ' Tf ' . round( $x, 2 ) . ' ' . round( $y, 2 ) . ' Td ' . zv_tk_pdf_txt( $s ) . ' Tj ET';
	};
	$right = function ( $x, $y, $s, $size = 10, $bold = false ) use ( $text ) {
		$text( $x - zv_tk_pdf_w( $s, $size, $bold ), $y, $s, $size, $bold );
	};
	$line = function ( $y ) use ( &$ops ) {
		$ops[] = '0.91 0.89 0.85 RG 0.8 w 56 ' . $y . ' m 539 ' . $y . ' l S';
	};

	$y = 780;
	$text( 56, $y, 'ZENVIDA', 18, true );
	$right( 539, $y, 'Factura simplificada', 14, true );
	$y -= 16;
	$right( 539, $y, 'Simplified invoice', 9 );
	$y -= 30;
	$text( 56, $y, $p['legal_name'], 10, true );
	$right( 539, $y, 'N.º ' . $o['invoice'], 10, true );
	$y -= 14;
	$text( 56, $y, 'NIF ' . $p['nif'] );
	$right( 539, $y, 'Fecha / Date: ' . wp_date( 'd/m/Y', $o['paid_at'] ?: time() ) );
	foreach ( array_filter( array_map( 'trim', explode( "\n", (string) $p['legal_address'] ) ) ) as $al ) {
		$y -= 14;
		$text( 56, $y, $al );
	}
	$y -= 30;
	$text( 56, $y, 'Cliente / Customer', 8, true, true );
	$y -= 14;
	$text( 56, $y, trim( $o['buyer']['first'] . ' ' . $o['buyer']['last'] ) . ' · ' . $o['buyer']['email'] );
	$y -= 14;
	$text( 56, $y, 'Reserva / Booking ' . $o['number'], 10, false, true );

	$y -= 34;
	$text( 56, $y, 'Concepto / Item', 8, true, true );
	$text( 330, $y, 'Cant. / Qty', 8, true, true );
	$right( 455, $y, 'Precio / Price', 8, true );
	$right( 539, $y, 'Importe / Amount', 8, true );
	$y -= 8;
	$line( $y );
	foreach ( $o['lines'] as $l ) {
		$y -= 18;
		$text( 56, $y, zv_event_name( $post ) . ' · ' . $l['name'] );
		$text( 330, $y, (string) (int) $l['qty'] );
		$right( 455, $y, $m( $l['unit'] ) );
		$right( 539, $y, $m( $l['unit'] * $l['qty'] ) );
		$y -= 12;
		$text( 56, $y, zv_event_when( $e, true ), 8, false, true );
	}
	if ( $o['discount'] ) {
		$y -= 18;
		$text( 56, $y, 'Descuento / Discount ' . $o['code'] );
		$right( 539, $y, '-' . $m( $o['discount'] ) );
	}
	$y -= 12;
	$line( $y );
	$y -= 20;
	if ( $rate ) {
		$text( 330, $y, 'Base imponible / Tax base' );
		$right( 539, $y, $m( $o['total'] - $iva ) );
		$y -= 16;
		$text( 330, $y, 'IVA ' . $rate . ' %' );
		$right( 539, $y, $m( $iva ) );
		$y -= 20;
	}
	$text( 330, $y, 'Total', 12, true );
	$right( 539, $y, $m( $o['total'] ), 12, true );
	$y -= 16;
	$right( 539, $y, $rate ? 'IVA incluido / VAT included' : 'Operación sin IVA / No VAT', 8 );
	$y -= 30;
	$text( 56, $y, 'Pagado / Paid: ' . wp_date( 'd/m/Y H:i', $o['paid_at'] ?: time() ) . ( $o['method'] ? ' · ' . $o['method'] : '' ), 9, false, true );

	$stream = implode( "\n", $ops );
	$objs   = array(
		'<< /Type /Catalog /Pages 2 0 R >>',
		'<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
		'<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R /F2 5 0 R >> >> /Contents 6 0 R >>',
		'<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
		'<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',
		'<< /Length ' . strlen( $stream ) . " >>\nstream\n" . $stream . "\nendstream",
		'<< /Title ' . zv_tk_pdf_txt( 'Factura ' . $o['invoice'] ) . ' /Producer (ZenVida) >>',
	);
	$pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
	$off = array();
	foreach ( $objs as $i => $ob ) {
		$off[] = strlen( $pdf );
		$pdf  .= ( $i + 1 ) . " 0 obj\n" . $ob . "\nendobj\n";
	}
	$xref = strlen( $pdf );
	$pdf .= "xref\n0 " . ( count( $objs ) + 1 ) . "\n0000000000 65535 f \n";
	foreach ( $off as $x ) {
		$pdf .= sprintf( "%010d 00000 n \n", $x );
	}
	$pdf .= "trailer\n<< /Size " . ( count( $objs ) + 1 ) . " /Root 1 0 R /Info 7 0 R >>\nstartxref\n" . $xref . "\n%%EOF";
	return $pdf;
}
