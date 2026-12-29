<?php
/**
 * Newsletter signup (home page, Journal list and every Journal post) → Mailchimp.
 *
 * - Email signups go to the Mailchimp audience set under Site settings → Newsletter, as
 *   subscribed contacts with the newsletter tag. In ZenVida's Mailchimp the welcome
 *   flow starts for new subscribers with the tag "Respiro Homepage".
 * - WhatsApp signups, and email signups while Mailchimp is not connected or does not
 *   answer, are saved under Messages (and emailed to the team), so nobody is lost.
 * - The Journal has the full form (name, email, WhatsApp, language, how they found us): the
 *   email goes to Mailchimp with the name and the chosen language, and the whole signup is kept
 *   under Messages, because the WhatsApp number and the answer have no place in Mailchimp.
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
	$full  = ! empty( $in['full'] ); // the Journal form
	$wa    = ! $full && 'wa' === ( $in['channel'] ?? '' );
	$value = trim( sanitize_text_field( $in[ $full ? 'email' : 'value' ] ?? '' ) );
	$name  = $full ? trim( sanitize_text_field( $in['name'] ?? '' ) ) : '';
	$phone = $full ? trim( sanitize_text_field( $in['phone'] ?? '' ) ) : '';
	$from  = $full ? sanitize_text_field( $in['source'] ?? '' ) : '';
	$lang  = in_array( $in['lang'] ?? '', array( 'en', 'es' ), true ) ? $in['lang'] : zv_lang(); // the page's language, sent by the form
	$say   = fn( $en ) => zv_tk__( $en, $lang );
	$send  = $full && in_array( $in['nlang'] ?? '', array( 'en', 'es' ), true ) ? $in['nlang'] : $lang; // the language they want the newsletter in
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
	if ( $full && '' === $name ) {
		$fail( $say( 'Please add your name.' ) );
	}
	if ( $wa ? ! preg_match( '/^\+?[\d\s]{8,20}$/', $value ) : ! is_email( $value ) ) {
		$fail( $say( $wa ? 'Please enter a valid WhatsApp number.' : 'Please enter a valid email address.' ) );
	}
	if ( $full && ! preg_match( '/^\+?[\d\s]{8,20}$/', $phone ) ) {
		$fail( $say( 'Please enter a valid WhatsApp number.' ) );
	}
	if ( $full && ! in_array( $from, zv_journal_sources(), true ) ) {
		$fail( $say( 'Please tell us how you heard about us.' ) );
	}
	if ( empty( $in['consent'] ) ) {
		$fail( $say( 'Please tick the box to accept the privacy policy.' ) );
	}
	set_transient( $key, $count + 1, HOUR_IN_SECONDS );

	$parts = explode( ' ', $name, 2 );
	$took  = ! $wa && zv_mc_subscribe( $value, $send, array( zv_mc_news_tag() ), $full ? array( 'FNAME' => $parts[0], 'LNAME' => $parts[1] ?? '' ) : array() );
	if ( $took && ! $full ) {
		wp_send_json_success( array( 'message' => $done ) );
	}

	// WhatsApp, or Mailchimp did not take it: keep it under Messages for the team.
	$why = $took ? 'In your Mailchimp audience with the newsletter tag. The WhatsApp number and how they found you are kept here.' : ( $wa ? 'Asked to hear from us on WhatsApp. Please add them to your WhatsApp list.' : ( zv_mc_ready() ? 'Mailchimp did not answer, so this email is not in your audience yet. Please add it by hand.' : 'Mailchimp is not connected yet (Events → Ticket settings), so this email is not in your audience. Please add it by hand.' ) );
	$id  = wp_insert_post( array( 'post_type' => 'zv_message', 'post_status' => 'publish', 'post_title' => mb_substr( ( $full ? $name : $value ) . ' · Newsletter signup', 0, 140 ), 'post_content' => $why ) );
	if ( ! $id || is_wp_error( $id ) ) {
		$fail( $say( 'Sorry, something went wrong. Please write to us on WhatsApp.' ) );
	}
	update_post_meta( $id, 'zv_msg', array(
		'kind'    => 'newsletter',
		'email'   => $wa ? '' : $value,
		'phone'   => $wa ? $value : $phone,
		'topic'   => 'Newsletter signup',
		'details' => array_filter( array( 'Language' => 'es' === $send ? 'Spanish' : 'English', 'How they found us' => $from ) ),
		'page'    => esc_url_raw( $in['page'] ?? '' ),
		'consent' => current_time( 'mysql' ),
		'cv_path' => '',
		'cv_name' => '',
	) );
	update_post_meta( $id, 'zv_unread', '1' );
	$to = zv_opt( 'contact_to' ) ?: zv_opt( 'email' );
	if ( ! $took && is_email( $to ) ) { // Mailchimp has it: no email for every signup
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

/* ------------------------------------------------------------- the Journal form */

/** "How did you hear about us?", as on the form of the old website. */
function zv_journal_sources() {
	return array( 'Facebook', 'Instagram', 'Google Search', 'Google Maps', 'Google Ad', 'Friend', 'Other' );
}

/**
 * The signup box of the Journal: full name, email, WhatsApp, language and how they found us.
 * $intro: also print the intro text (Site settings); the Journal list has it under its heading already.
 */
function zv_journal_subscribe( $intro = true ) {
	$es    = 'es' === zv_lang();
	$text  = trim( (string) zv_opt( 'journal_intro' ) );
	$links = array();
	foreach ( array( 'terms-of-use' => 'Terms of use', 'privacy-policy' => 'Privacy Policy' ) as $slug => $label ) {
		$p = get_page_by_path( $slug );
		if ( $p && 'publish' === $p->post_status ) {
			$links[] = '<a href="' . esc_url( get_permalink( $p ) ) . '">' . $label . '</a>';
		}
	}
	$opts = '<option value=""></option>';
	foreach ( zv_journal_sources() as $s ) {
		$opts .= '<option value="' . esc_attr( $s ) . '">' . esc_html( $s ) . '</option>';
	}
	return '<div class="news news-full" id="subscribe"><div><h2>Subscribe to Respiro Newsletter</h2>' . ( $intro && $text ? '<p>' . esc_html( $text ) . '</p>' : '' ) . '</div>'
		. '<form class="zform nfull" data-subscribe novalidate>'
		. '<label>Full name <input type="text" name="name" autocomplete="name" required></label>'
		. '<div class="zf-row"><label>Email <input type="email" name="email" autocomplete="email" required></label>'
		. '<label>WhatsApp <input type="tel" name="phone" placeholder="+34 600 000 000" autocomplete="tel" required></label></div>'
		. '<div class="zf-row"><fieldset class="nlang"><legend>Language</legend>'
		. '<label><input type="radio" name="nlang" value="en"' . ( $es ? '' : ' checked' ) . '> <span translate="no" data-no-translation>English</span></label>'
		. '<label><input type="radio" name="nlang" value="es"' . ( $es ? ' checked' : '' ) . '> <span translate="no" data-no-translation>Español</span></label></fieldset>'
		. '<label>How did you hear about us? <select name="source" required>' . $opts . '</select></label></div>'
		. '<label class="zf-consent"><input type="checkbox" name="consent" value="1"> <span>I accept the terms and conditions and the privacy policy.</span></label>'
		. ( $links ? '<p class="zf-terms">' . implode( ' <span aria-hidden="true">|</span> ', $links ) . '</p>' : '' )
		. '<div class="zf-trap" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>'
		. '<div class="zf-foot"><button class="btn btn-dark" type="submit">Subscribe</button></div>'
		. '<div class="nok" data-nok role="status" hidden></div></form></div>';
}

/** The English texts of the Journal signup, as the page prints them: their Spanish is in inc/data/es.json. */
function zv_journal_texts() {
	return array( 'Full name', 'Subscribe to Respiro Newsletter', zv_defaults()['journal_intro'], 'Subscribe', 'How did you hear about us?', 'Google Search', 'Google Ad', 'Friend', 'I accept the terms and conditions and the privacy policy.' );
}

/* --------------------------------------------- Site settings → Newsletter (admin) */

add_action( 'admin_menu', function () {
	add_submenu_page( 'zv-settings', 'Newsletter', 'Newsletter', 'manage_options', 'zv-newsletter', 'zv_news_page' );
}, 15 );

/** Mailchimp connection (kept with the payment keys, never shown in full) and the Journal's signup text. */
function zv_news_page() {
	$p = zv_tk_pay();
	echo '<div class="wrap zvt zvj"><h1>Newsletter</h1>';
	zv_tk_admin_notice();
	?>
	<p class="zvj-intro">Where newsletter signups go, and the text next to the signup form in the Journal.</p>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php wp_nonce_field( 'zv_newsletter' ); ?><input type="hidden" name="action" value="zv_newsletter">

		<section class="zvj-card">
			<h2><span class="zvj-step">1</span> Mailchimp</h2>
			<p class="zvt-status <?php echo zv_mc_ready() ? 'is-ok' : ''; ?>"><?php echo zv_mc_ready() ? 'Connected. New signups go to your audience.' : 'Not connected yet. Newsletter signups are kept under Messages until you connect it.'; ?></p>
			<p class="zvj-help">These people are sent to your Mailchimp audience: everyone who signs up to the newsletter on the website (home page and Journal), event guests who tick "Email me about new events" (with a tag of the event name and date, for example "New Moon circle 1/3/27, 7:00 PM"), and giveaway entries (their tag: <a href="<?php echo esc_url( admin_url( 'admin.php?page=zv-packs#zvGiveaway' ) ); ?>">Offers → Giveaway</a>). In Mailchimp: Profile → Extras → API keys, and Audience → Settings → Audience ID.</p>
			<label class="zvj-field"><span>API key</span><?php if ( $p['mc_key'] ) : ?><small>Saved: <?php echo esc_html( zv_tk_mask( $p['mc_key'] ) ); ?>. Leave empty to keep it.</small><?php endif; ?><input type="password" name="mc_key" autocomplete="off" spellcheck="false"></label>
			<label class="zvj-field"><span>Audience ID</span><input type="text" name="mc_list" value="<?php echo esc_attr( $p['mc_list'] ); ?>"></label>
			<label class="zvj-field"><span>Tag for newsletter signups</span><small>Your welcome email in Mailchimp is sent to new subscribers with this tag. Empty = Respiro Homepage.</small><input type="text" name="mc_tag" value="<?php echo esc_attr( $p['mc_tag'] ); ?>" placeholder="Respiro Homepage"></label>
		</section>

		<section class="zvj-card">
			<h2><span class="zvj-step">2</span> Journal</h2>
			<label class="zvj-field"><span>Text above the Subscribe button</span><small>Shown under the Journal heading, and next to the signup form on every post. Leave it empty to show nothing.</small><textarea name="journal_intro" rows="3"><?php echo esc_textarea( zv_opt( 'journal_intro' ) ); ?></textarea></label>
		</section>

		<p><button class="button button-primary button-hero">Save changes</button></p>
	</form>
	</div>
	<?php
}

add_action( 'admin_post_zv_newsletter', function () {
	check_admin_referer( 'zv_newsletter' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Not allowed.', 403 );
	}
	$in  = wp_unslash( $_POST ); // phpcs:ignore
	$p   = zv_tk_pay();
	$key = trim( preg_replace( '/\s+/', '', (string) ( $in['mc_key'] ?? '' ) ) );
	if ( '' !== $key ) { // empty = keep the saved key
		$p['mc_key'] = sanitize_text_field( $key );
	}
	foreach ( array( 'mc_list', 'mc_tag' ) as $k ) {
		$p[ $k ] = sanitize_text_field( $in[ $k ] ?? '' );
	}
	update_option( 'zv_pay', $p, false );
	if ( isset( $in['journal_intro'] ) ) {
		zv_settings_put( array( 'journal_intro' => (string) $in['journal_intro'] ) );
	}
	set_transient( 'zv_tk_admin_msg_' . get_current_user_id(), array( 'Saved.', false ), 60 );
	wp_safe_redirect( admin_url( 'admin.php?page=zv-newsletter' ) );
	exit;
} );
