<?php
/**
 * Newsletter signup (home page, Journal list and every Journal post) → Mailchimp.
 *
 * - Email signups go to the Mailchimp audience set under Events → Ticket settings, as
 *   subscribed contacts with the newsletter tag. In ZenVida's Mailchimp the welcome
 *   flow starts for new subscribers with the tag "Respiro Homepage".
 * - WhatsApp signups, and email signups while Mailchimp is not connected or does not
 *   answer, are saved under Messages (and emailed to the team), so nobody is lost.
 * - Event guests who tick "Email me about new events" use the same helper, with the
 *   event's own tag (inc/tickets.php).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Mailchimp is connected: API key (ends with -us15 or similar) and Audience ID are saved. */
function zv_mc_ready() {
	$p = zv_tk_pay();
	return $p['mc_key'] && $p['mc_list'] && preg_match( '/-[a-z]+\d+$/', $p['mc_key'] );
}

/** The tag for newsletter signups on the website. */
function zv_mc_news_tag() {
	return trim( (string) ( zv_tk_pay()['mc_tag'] ?? '' ) ) ?: 'Respiro Homepage';
}

/**
 * Add (or update) a subscribed contact with tags. True when Mailchimp took it.
 * A contact who unsubscribed before stays unsubscribed: only Mailchimp's own form can undo that.
 */
function zv_mc_subscribe( $email, $lang, $tags, $merge = array() ) {
	$p = zv_tk_pay();
	if ( ! zv_mc_ready() || ! is_email( $email ) || ! preg_match( '/-(\w+)$/', $p['mc_key'], $dc ) ) {
		return false;
	}
	$tags = array_values( array_filter( array_map( fn( $t ) => mb_substr( trim( (string) $t ), 0, 100 ), (array) $tags ) ) );
	$base = 'https://' . $dc[1] . '.api.mailchimp.com/3.0/lists/' . rawurlencode( $p['mc_list'] ) . '/members/' . md5( strtolower( $email ) );
	$auth = array( 'Authorization' => 'Basic ' . base64_encode( 'zv:' . $p['mc_key'] ), 'Content-Type' => 'application/json' ); // phpcs:ignore
	$body = array( 'email_address' => $email, 'status_if_new' => 'subscribed', 'language' => 'es' === $lang ? 'es' : 'en', 'tags' => $tags ); // tags here: a new contact has them the moment the welcome flow looks
	if ( array_filter( $merge ) ) {
		$body['merge_fields'] = array_filter( $merge );
	}
	$r = wp_remote_request( $base, array( 'method' => 'PUT', 'timeout' => 15, 'headers' => $auth, 'body' => wp_json_encode( $body ) ) );
	if ( is_wp_error( $r ) || wp_remote_retrieve_response_code( $r ) >= 300 ) {
		return false;
	}
	if ( $tags ) { // a contact who was already in the audience gets the tags here
		wp_remote_post( $base . '/tags', array( 'timeout' => 15, 'headers' => $auth, 'body' => wp_json_encode( array( 'tags' => array_map( fn( $t ) => array( 'name' => $t, 'status' => 'active' ), $tags ) ) ) ) );
	}
	return true;
}

/** The Mailchimp tag of an event, as the team is used to: "Event name 12/9/26, 7:30 PM". */
function zv_mc_event_tag( $event_id ) {
	$start = zv_event_times( zv_event( $event_id ) )[0];
	$when  = $start ? ' ' . wp_date( 'n/j/y, g:i A', $start ) : '';
	return mb_substr( zv_event_name( get_post( $event_id ) ), 0, 100 - strlen( $when ) ) . $when;
}

/* ------------------------------------------------------------- receiving */

add_action( 'wp_ajax_zv_newsletter', 'zv_receive_newsletter' );
add_action( 'wp_ajax_nopriv_zv_newsletter', 'zv_receive_newsletter' );

function zv_receive_newsletter() {
	$in    = wp_unslash( $_POST ); // phpcs:ignore -- public form; protected by trap field, timing and rate limit
	$fail  = fn( $msg ) => wp_send_json_error( array( 'message' => $msg ), 400 );
	$wa    = 'wa' === ( $in['channel'] ?? '' );
	$value = trim( sanitize_text_field( $in['value'] ?? '' ) );
	$lang  = in_array( $in['lang'] ?? '', array( 'en', 'es' ), true ) ? $in['lang'] : zv_lang(); // the page's language, sent by the form
	$say   = fn( $en ) => zv_tk__( $en, $lang );
	$done  = $say( $wa ? 'Thank you! We will write to you on WhatsApp soon.' : 'Thank you! Your welcome email is on its way.' );

	// Spam traps: a filled hidden field, or a form sent within 2 seconds of loading.
	if ( ! empty( $in['website'] ) || ( isset( $in['ts'] ) && ( time() * 1000 - (int) $in['ts'] ) < 2000 ) ) {
		wp_send_json_success( array( 'message' => $done ) ); // look successful, save nothing
	}
	$key   = 'zv_news_' . md5( ( $_SERVER['REMOTE_ADDR'] ?? '' ) . wp_salt() ); // phpcs:ignore
	$count = (int) get_transient( $key );
	if ( $count >= 5 ) {
		$fail( $say( 'You have tried several times. Please try again in an hour.' ) );
	}
	if ( $wa ? ! preg_match( '/^\+?[\d\s]{8,20}$/', $value ) : ! is_email( $value ) ) {
		$fail( $say( $wa ? 'Please enter a valid WhatsApp number.' : 'Please enter a valid email address.' ) );
	}
	if ( empty( $in['consent'] ) ) {
		$fail( $say( 'Please tick the box to accept the privacy policy.' ) );
	}
	set_transient( $key, $count + 1, HOUR_IN_SECONDS );

	if ( ! $wa && zv_mc_subscribe( $value, $lang, array( zv_mc_news_tag() ) ) ) {
		wp_send_json_success( array( 'message' => $done ) );
	}

	// WhatsApp, or Mailchimp did not take it: keep it under Messages for the team.
	$why = $wa ? 'Asked to hear from us on WhatsApp. Please add them to your WhatsApp list.' : ( zv_mc_ready() ? 'Mailchimp did not answer, so this email is not in your audience yet. Please add it by hand.' : 'Mailchimp is not connected yet (Events → Ticket settings), so this email is not in your audience. Please add it by hand.' );
	$id  = wp_insert_post( array( 'post_type' => 'zv_message', 'post_status' => 'publish', 'post_title' => mb_substr( $value . ' · Newsletter signup', 0, 140 ), 'post_content' => $why ) );
	if ( ! $id || is_wp_error( $id ) ) {
		$fail( $say( 'Sorry, something went wrong. Please write to us on WhatsApp.' ) );
	}
	update_post_meta( $id, 'zv_msg', array(
		'kind'    => 'newsletter',
		'email'   => $wa ? '' : $value,
		'phone'   => $wa ? $value : '',
		'topic'   => 'Newsletter signup',
		'details' => array( 'Language' => 'es' === $lang ? 'Spanish' : 'English' ),
		'page'    => esc_url_raw( $in['page'] ?? '' ),
		'consent' => current_time( 'mysql' ),
		'cv_path' => '',
		'cv_name' => '',
	) );
	update_post_meta( $id, 'zv_unread', '1' );
	$to = zv_opt( 'contact_to' ) ?: zv_opt( 'email' );
	if ( is_email( $to ) ) {
		wp_mail( $to, '[ZenVida] Newsletter signup', implode( "\n", array( 'Newsletter signup', '', ( $wa ? 'WhatsApp: ' : 'Email: ' ) . $value, '', $why, '', 'Open in WordPress: ' . admin_url( 'post.php?post=' . $id . '&action=edit' ) ) ) );
	}
	wp_send_json_success( array( 'message' => $done ) );
}

/* ------------------------------------------------------------- the form */

/**
 * The signup box for the Journal pages: the same texts as the box on the home page,
 * so the team edits it in one place (Pages → Home → Newsletter signup).
 */
function zv_newsletter_box() {
	$attrs = array();
	$front = (int) get_option( 'page_on_front' );
	$find  = function ( $blocks ) use ( &$find, &$attrs ) {
		foreach ( $blocks as $b ) {
			if ( 'zv/newsletter' === $b['blockName'] ) {
				$attrs = (array) $b['attrs'];
				return true;
			}
			if ( ! empty( $b['innerBlocks'] ) && $find( $b['innerBlocks'] ) ) {
				return true;
			}
		}
		return false;
	};
	if ( $front ) {
		$find( parse_blocks( (string) get_post_field( 'post_content', $front ) ) );
	}
	return render_block( array( 'blockName' => 'zv/newsletter', 'attrs' => $attrs, 'innerBlocks' => array(), 'innerHTML' => '', 'innerContent' => array() ) );
}
