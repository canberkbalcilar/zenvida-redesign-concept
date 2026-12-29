<?php
/**
 * Seasonal specials and the giveaway.
 *
 * Seasonal specials: cards at the top of the Offers page for things that run for a while
 * (holiday prices, a competition). A card shows while it is switched on and its last day has
 * not passed (Madrid time). With no card to show, the section and its shortcut are not on the
 * page. Edited under Offers → Seasonal specials.
 *
 * Giveaway: the page "Win a Year of Massages" with its entry form and its terms page. An entry
 * is saved in Messages as "Giveaway entry", emailed like the other forms and added to the
 * Mailchimp audience with a tag. The form closes by itself after the last day to enter
 * (Offers → Giveaway).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'ZV_GIVEAWAY_SLUG', 'win-a-year-of-massages' );

/* ------------------------------------------------------------ seasonal specials */

function zv_seasonal_defaults() {
	return array(
		'eyebrow' => 'Seasonal specials',
		'title'   => 'This season at ZenVida',
		'items'   => array(
			array( 'title' => 'Holiday Prices', 'text' => 'Same massage, now for less. Rituals reduced 15-25% off regular prices (discount already applied).', 'end' => '2026-12-31', 'btn' => 'See rituals and prices', 'link' => '/rituals/', 'on' => true, 'bar' => true ), // bar: only read once, by the move to Site settings (inc/settings.php)
			array( 'title' => 'Win a Year of Massages', 'text' => '12 massages. 12 months. Free to enter.', 'end' => '2027-01-30', 'btn' => 'Enter now', 'link' => '/' . ZV_GIVEAWAY_SLUG . '/', 'on' => true ),
		),
	);
}

function zv_seasonal_data() {
	$d = get_option( 'zv_seasonal' );
	$d = ( is_array( $d ) ? $d : array() ) + zv_seasonal_defaults();
	$d['items'] = array_values( array_map( fn( $i ) => (array) $i + array( 'title' => '', 'text' => '', 'end' => '', 'btn' => '', 'link' => '', 'on' => false, 'bar' => false ), array_filter( (array) $d['items'], 'is_array' ) ) );
	return $d;
}

/** True while a day (YYYY-MM-DD, empty = no last day) has not passed, in the site's time zone. */
function zv_seasonal_open( $end ) {
	return '' === (string) $end || (string) $end >= wp_date( 'Y-m-d' );
}

/** The cards on the page right now. */
function zv_seasonal_active() {
	return array_values( array_filter( zv_seasonal_data()['items'], fn( $i ) => ! empty( $i['on'] ) && '' !== trim( $i['title'] ) && zv_seasonal_open( $i['end'] ) ) );
}

/** "Until 31 December", in the page's language. */
function zv_seasonal_until( $end ) {
	$t = strtotime( $end . ' 12:00:00' );
	return $t ? zv__( 'Until {date}', array( 'date' => wp_date( 'es' === zv_lang() ? 'j \d\e F' : 'j F', $t ) ) ) : '';
}

add_action( 'init', function () {
	zv_register( 'seasonal', 'Seasonal specials', 'megaphone', array(), 'zv_render_seasonal' );
	zv_register( 'giveaway-form', 'Giveaway entry form', 'awards', array(
		'buttonLabel' => 'Enter',
		'consent'     => 'I am 18+ and agree to receive ZenVida’s newsletter and marketing messages by email. I accept the Terms & Conditions and Privacy Policy. I can unsubscribe at any time but understand that I must still be subscribed on 31 January 2027 to be eligible to win.',
		'note'        => 'Enter and get 15% off a ritual in February.',
		'closedText'  => 'This giveaway has closed. Thank you to everyone who entered.',
		'termsUrl'    => '',
	), 'zv_render_giveaway_form', array( 'parent' => array( 'zv/section', 'zv/split' ) ) );
}, 20 );

function zv_render_seasonal() {
	$d     = zv_seasonal_data();
	$cards = '';
	foreach ( zv_seasonal_active() as $i ) {
		$url    = 0 === strpos( $i['link'], '/' ) ? home_url( $i['link'] ) : $i['link'];
		$until  = '' !== $i['end'] ? zv_seasonal_until( $i['end'] ) : '';
		$cards .= '<article class="season-card">'
			. ( $until ? '<span class="k" data-no-translation>' . esc_html( $until ) . '</span>' : '' )
			. '<h3>' . zv_e( $i['title'] ) . '</h3>'
			. ( '' !== $i['text'] ? '<p>' . zv_e( $i['text'] ) . '</p>' : '' )
			. ( $url && '' !== $i['btn'] ? zv_btn( $i['btn'], $url, 'sand', 0 !== strpos( $url, home_url() ) ? ' target="_blank" rel="noopener"' : '' ) : '' )
			. '</article>';
	}
	if ( '' === $cards ) {
		return '';
	}
	return '<section class="block bg-paper seasonal" id="seasonal"><div class="wrap"><div class="sec-head"><div>'
		. ( '' !== $d['eyebrow'] ? '<span class="eyebrow">' . zv_e( $d['eyebrow'] ) . '</span>' : '' )
		. ( '' !== $d['title'] ? '<h2>' . zv_e( $d['title'] ) . '</h2>' : '' )
		. '</div></div><div class="season-cards">' . $cards . '</div></div></section>';
}

/** The box on the Offers screen. */
function zv_seasonal_box() {
	$d     = zv_seasonal_data();
	$items = array_merge( $d['items'], array( array( 'title' => '', 'text' => '', 'end' => '', 'btn' => '', 'link' => '', 'on' => true ) ) );
	?>
	<div class="zvpk-old zvpk-season" id="zvSeason">
		<div class="zvpk-old-top">
			<div><h2>Seasonal specials</h2><p>Cards at the top of the Offers page for things that run for a while: holiday prices, a competition. A card is on the site while <b>Show</b> is ticked and its last day has not passed. When no card is showing, the section is not on the page at all. The dark bar at the top of every page is set in <a href="<?php echo esc_url( admin_url( 'admin.php?page=zv-settings' ) ); ?>">Site settings</a>, under Promo bar.</p></div>
		</div>
		<?php foreach ( $items as $i => $it ) : $n = fn( $k ) => esc_attr( 'seasonal[items][' . $i . '][' . $k . ']' ); $new = '' === $it['title']; ?>
		<div class="zvpk-old-edit">
			<p class="zvpk-season-state"><b><?php echo $new ? 'Add another special' : esc_html( $it['title'] ); ?></b>
				<?php if ( ! $new ) : ?><span><?php echo empty( $it['on'] ) ? 'Hidden' : ( zv_seasonal_open( $it['end'] ) ? 'On the site' . ( $it['end'] ? ' until ' . esc_html( wp_date( 'j F Y', strtotime( $it['end'] . ' 12:00:00' ) ) ) : '' ) : 'Not on the site: its last day has passed' ); ?></span><?php endif; ?>
			</p>
			<div class="zvpk-2">
				<label class="zvj-field"><span>Title<?php echo $new ? ' (leave empty to add nothing)' : ''; ?></span><input type="text" name="<?php echo $n( 'title' ); // phpcs:ignore ?>" value="<?php echo esc_attr( $it['title'] ); ?>" maxlength="60"></label>
				<label class="zvj-field"><span>Last day on the site (optional)</span><input type="date" name="<?php echo $n( 'end' ); // phpcs:ignore ?>" value="<?php echo esc_attr( $it['end'] ); ?>"></label>
			</div>
			<label class="zvj-field"><span>Text</span><textarea rows="2" name="<?php echo $n( 'text' ); // phpcs:ignore ?>"><?php echo esc_textarea( $it['text'] ); ?></textarea></label>
			<div class="zvpk-2">
				<label class="zvj-field"><span>Button (optional)</span><input type="text" name="<?php echo $n( 'btn' ); // phpcs:ignore ?>" value="<?php echo esc_attr( $it['btn'] ); ?>" maxlength="40"></label>
				<label class="zvj-field"><span>Where the button goes</span><input type="text" name="<?php echo $n( 'link' ); // phpcs:ignore ?>" value="<?php echo esc_attr( $it['link'] ); ?>" placeholder="/rituals/ or a full link"></label>
			</div>
			<label class="zvpk-tick"><input type="checkbox" name="<?php echo $n( 'on' ); // phpcs:ignore ?>" value="1"<?php checked( ! empty( $it['on'] ) ); ?>> Show on the website</label>
			<?php if ( ! $new ) : ?><label class="zvpk-tick"><input type="checkbox" name="<?php echo $n( 'del' ); // phpcs:ignore ?>" value="1"> Delete this special when I save</label><?php endif; ?>
		</div>
		<?php endforeach; ?>
		<div class="zvpk-2 zvpk-old-head">
			<label class="zvj-field"><span>Small heading</span><input type="text" name="seasonal[eyebrow]" value="<?php echo esc_attr( $d['eyebrow'] ); ?>" maxlength="40"></label>
			<label class="zvj-field"><span>Title</span><input type="text" name="seasonal[title]" value="<?php echo esc_attr( $d['title'] ); ?>" maxlength="60"></label>
		</div>
	</div>
	<?php
}

/** The Giveaway box on the Offers screen: last day, Mailchimp tag, thank-you text (kept with the site settings). */
function zv_giveaway_box() {
	$end  = (string) zv_opt( 'giveaway_end' );
	$page = get_page_by_path( ZV_GIVEAWAY_SLUG );
	$day  = $end ? wp_date( 'j F Y', strtotime( $end . ' 12:00:00' ) ) : '';
	?>
	<div class="zvpk-old zvpk-season" id="zvGiveaway">
		<div class="zvpk-old-top">
			<div><h2>Giveaway</h2><p>The entry form on the page<?php if ( $page ) : ?> <a href="<?php echo esc_url( get_permalink( $page ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $page->post_title ); ?> ↗</a><?php else : ?> Win a Year of Massages<?php endif; ?>. Entries are kept under <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=zv_message' ) ); ?>">Messages</a>. The card that leads to the form is a seasonal special, above; the texts of the page itself are changed on that page.</p></div>
		</div>
		<div class="zvpk-old-edit">
			<p class="zvpk-season-state"><b>Entry form</b> <span><?php echo esc_html( '' === $end ? 'Always open' : ( zv_seasonal_open( $end ) ? 'Open until ' . $day : 'Closed: the last day (' . $day . ') has passed' ) ); ?></span></p>
			<div class="zvpk-2">
				<label class="zvj-field"><span>Last day to enter</span><small>After this day the form closes by itself. Empty = always open.</small><input type="date" name="giveaway[end]" value="<?php echo esc_attr( $end ); ?>"></label>
				<label class="zvj-field"><span>Mailchimp tag</span><small>Every entry goes to your Mailchimp audience with the newsletter tag and this tag.</small><input type="text" name="giveaway[tag]" value="<?php echo esc_attr( zv_opt( 'giveaway_tag' ) ); ?>" maxlength="80"></label>
			</div>
			<label class="zvj-field"><span>Thank-you text</span><small>Shown after someone enters.</small><textarea rows="2" name="giveaway[success]"><?php echo esc_textarea( zv_opt( 'giveaway_success' ) ); ?></textarea></label>
		</div>
	</div>
	<?php
}

function zv_giveaway_save( $in ) {
	if ( ! is_array( $in ) ) {
		return;
	}
	$end = (string) ( $in['end'] ?? '' );
	zv_settings_put( array(
		'giveaway_end'     => preg_match( '/^\d{4}-\d{2}-\d{2}$/', $end ) ? $end : '',
		'giveaway_tag'     => (string) ( $in['tag'] ?? '' ),
		'giveaway_success' => (string) ( $in['success'] ?? '' ),
	) );
}

/** Save the box (called when the Offers screen is saved). */
function zv_seasonal_save( $in ) {
	if ( ! is_array( $in ) ) {
		return;
	}
	$out = array( 'eyebrow' => sanitize_text_field( (string) ( $in['eyebrow'] ?? '' ) ), 'title' => sanitize_text_field( (string) ( $in['title'] ?? '' ) ), 'items' => array() );
	foreach ( (array) ( $in['items'] ?? array() ) as $row ) {
		$row   = (array) $row;
		$title = sanitize_text_field( (string) ( $row['title'] ?? '' ) );
		if ( '' === $title || ! empty( $row['del'] ) ) {
			continue;
		}
		$end  = (string) ( $row['end'] ?? '' );
		$link = trim( (string) ( $row['link'] ?? '' ) );
		$out['items'][] = array(
			'title' => $title,
			'text'  => sanitize_text_field( (string) ( $row['text'] ?? '' ) ),
			'end'   => preg_match( '/^\d{4}-\d{2}-\d{2}$/', $end ) ? $end : '',
			'btn'   => sanitize_text_field( (string) ( $row['btn'] ?? '' ) ),
			'link'  => 0 === strpos( $link, '/' ) ? '/' . ltrim( sanitize_text_field( $link ), '/' ) : esc_url_raw( $link, array( 'http', 'https' ) ),
			'on'    => ! empty( $row['on'] ),
		);
	}
	update_option( 'zv_seasonal', $out );
}

/* ------------------------------------------------------------ giveaway */

function zv_render_giveaway_form( $a ) {
	if ( ! zv_seasonal_open( zv_opt( 'giveaway_end' ) ) ) {
		return '<p class="zf-closed">' . zv_e( $a['closedText'] ) . '</p>';
	}
	zv_forms_script();
	$uid     = 'zg' . wp_rand( 100, 999 );
	$terms   = $a['termsUrl'] ?: ( ( $p = get_page_by_path( 'year-of-massages-terms-and-conditions' ) ) ? get_permalink( $p ) : '' );
	$privacy = get_privacy_policy_url();
	$links   = array_filter( array(
		$terms ? '<a href="' . esc_url( $terms ) . '" target="_blank" rel="noopener">Terms and Conditions</a>' : '',
		$privacy ? '<a href="' . esc_url( $privacy ) . '" target="_blank" rel="noopener">Privacy Policy</a>' : '',
	) );
	return '<form class="zform giveaway-form" data-zv-form="giveaway" novalidate>'
		. '<div class="zf-row"><label>First name<input type="text" name="name" required autocomplete="given-name" maxlength="60"></label>'
		. '<label>Last name<input type="text" data-k="Last name" required autocomplete="family-name" maxlength="60"></label></div>'
		. '<div class="zf-row"><label>Email<input type="email" name="email" required autocomplete="email" maxlength="120"></label>'
		. '<label>WhatsApp<input type="tel" name="phone" required autocomplete="tel" maxlength="40"></label></div>'
		. '<label>Post code<input type="text" data-k="Post code" required autocomplete="postal-code" maxlength="12"></label>'
		. '<label class="zf-consent" for="' . esc_attr( $uid . '-m' ) . '"><input type="checkbox" id="' . esc_attr( $uid . '-m' ) . '" name="madrid" value="1" required> <span>I live in Madrid.</span></label>'
		. '<label class="zf-consent" for="' . esc_attr( $uid . '-c' ) . '"><input type="checkbox" id="' . esc_attr( $uid . '-c' ) . '" name="consent" value="1" required> <span>' . zv_e( $a['consent'] ) . '</span></label>'
		. '<div class="zf-trap" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>'
		. '<input type="hidden" name="ts" value="">'
		. '<div class="zf-foot"><button class="btn btn-dark" type="submit">' . zv_e( $a['buttonLabel'] ) . '</button><p class="zf-status" role="status" aria-live="polite"></p></div>'
		. ( $a['note'] ? '<p class="zf-note">' . zv_e( $a['note'] ) . '</p>' : '' )
		. ( $links ? '<p class="zf-terms">' . implode( ' <span aria-hidden="true">|</span> ', $links ) . '</p>' : '' )
		. '</form>';
}

/** Extra checks for this form, called from zv_receive_message(). */
/** This email has an entry already (from the form, or imported from the old website). */
function zv_giveaway_has( $email ) {
	global $wpdb;
	return (bool) $wpdb->get_var( $wpdb->prepare( "SELECT meta_id FROM {$wpdb->postmeta} WHERE meta_key = 'zv_msg' AND meta_value LIKE %s AND meta_value LIKE %s LIMIT 1", '%' . $wpdb->esc_like( '"giveaway"' ) . '%', '%' . $wpdb->esc_like( '"' . strtolower( $email ) . '"' ) . '%' ) );
}

function zv_giveaway_check( $in, $fail ) {
	$d = (array) ( $in['details'] ?? array() );
	if ( ! zv_seasonal_open( zv_opt( 'giveaway_end' ) ) ) {
		$fail( zv__( 'This giveaway has closed.' ) );
	}
	if ( '' === trim( (string) ( $d['Last name'] ?? '' ) ) ) {
		$fail( zv__( 'Please add your last name.' ) );
	}
	if ( '' === trim( (string) ( $in['phone'] ?? '' ) ) ) {
		$fail( zv__( 'Please add your WhatsApp number.' ), 'phone' );
	}
	if ( '' === trim( (string) ( $d['Post code'] ?? '' ) ) ) {
		$fail( zv__( 'Please add your post code.' ) );
	}
	if ( empty( $in['madrid'] ) ) {
		$fail( zv__( 'Please confirm that you live in Madrid.' ), 'madrid' );
	}
	if ( empty( $in['consent'] ) ) {
		$fail( zv__( 'Please tick the box to enter.' ), 'consent' );
	}
	$email = sanitize_email( (string) ( $in['email'] ?? '' ) ); // one entry per person
	if ( $email && zv_giveaway_has( $email ) ) {
		$fail( zv__( 'You have already entered. Good luck!' ), 'email' );
	}
}

/** After an entry is saved: into the Mailchimp audience, with the newsletter tag and the giveaway's own. */
function zv_giveaway_entered( $email, $first, $last ) {
	if ( function_exists( 'zv_mc_ready' ) && zv_mc_ready() ) {
		zv_mc_subscribe( $email, zv_lang(), array( zv_mc_news_tag(), zv_opt( 'giveaway_tag' ) ), array( 'FNAME' => $first, 'LNAME' => $last ) );
	}
}

/** Create the giveaway page and its terms page (only when they do not exist yet). Returns their ids. */
function zv_seed_giveaway_pages() {
	$make = function ( $slug, $title, $blocks ) {
		$have = get_page_by_path( $slug );
		if ( $have ) {
			return (int) $have->ID;
		}
		kses_remove_filters();
		$id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => $title, 'post_name' => $slug, 'post_content' => wp_slash( serialize_blocks( $blocks ) ) ) );
		kses_init();
		return $id && ! is_wp_error( $id ) ? (int) $id : 0;
	};
	$file  = __DIR__ . '/data/giveaway-terms.json';
	$parts = file_exists( $file ) ? (array) json_decode( (string) file_get_contents( $file ), true ) : array(); // phpcs:ignore
	$terms = $make( 'year-of-massages-terms-and-conditions', 'Win a Year of Massages: Terms & Conditions', zv_doc( array_map( fn( $x ) => array( $x[0], esc_html( $x[1] ) ), $parts ) ) );
	$page  = $make( ZV_GIVEAWAY_SLUG, 'Win a Year of Massages', array(
		zv_sec( array( 'eyebrow' => 'Giveaway', 'title' => 'Win a Year of Massages', 'text' => 'First prize valued at €1,080.' ), array( zv_b( 'zv/prose', array(), array(
			zv_h( 'About the contest', 3 ),
			zv_p( 'One winner receives twelve 60-minute massages at ZenVida, one per calendar month from March 2027 to February 2028.' ),
			zv_p( 'Prize drawing on 31 January 2027.' ),
			zv_p( 'All entries receive 15% discount on any ritual in February 2027.' ),
			zv_p( 'Each month, choose between 60 minute (a) Swedish massage: long, flowing strokes for full-body relaxation or (b) Deep Tissue massage: firmer, focused pressure to ease muscle tension in the back, neck and shoulders.' ),
			zv_p( 'Prize has no cash value.' ),
			zv_p( 'That’s it. One entry per person, and entry is completely free.' ),
		) ) ) ),
		zv_sec( array( 'anchor' => 'enter', 'background' => 'cream', 'eyebrow' => 'Enter', 'title' => '12 massages. 12 months. Free to enter.' ), array( zv_b( 'zv/giveaway-form' ) ) ),
	) );
	if ( $page && ! get_post_meta( $page, 'rank_math_description', true ) ) {
		update_post_meta( $page, 'rank_math_title', 'Win a Year of Massages in Madrid | ZenVida' );
		update_post_meta( $page, 'rank_math_description', 'Win twelve 60-minute massages at ZenVida in Madrid, one a month from March 2027. Free to enter until 30 January 2027, for people who live in Madrid.' );
	}
	return array( 'page' => $page, 'terms' => $terms );
}

/** The English texts of this file's cards, pages and form, as the page prints them: their Spanish is in inc/data/es.json. */
function zv_specials_texts() {
	$d = zv_seasonal_defaults();
	return array(
		$d['eyebrow'], $d['title'], 'Holiday Prices', 'Same massage, now for less.', $d['items'][0]['text'], 'See rituals and prices', 'Massage Specials',
		'Win a Year of Massages',
		'12 massages. 12 months. Free to enter.',
		'Enter now',
		'Giveaway',
		'First prize valued at €1,080.',
		'About the contest',
		'Enter',
		'One winner receives twelve 60-minute massages at ZenVida, one per calendar month from March 2027 to February 2028.',
		'Prize drawing on 31 January 2027.',
		'All entries receive 15% discount on any ritual in February 2027.',
		'Each month, choose between 60 minute (a) Swedish massage: long, flowing strokes for full-body relaxation or (b) Deep Tissue massage: firmer, focused pressure to ease muscle tension in the back, neck and shoulders.',
		'Prize has no cash value.',
		'That’s it. One entry per person, and entry is completely free.',
		'First name',
		'Last name',
		'Post code',
		'I live in Madrid.',
		'Enter and get 15% off a ritual in February.',
		'Terms and Conditions',
		'This giveaway has closed. Thank you to everyone who entered.',
		'I am 18+ and agree to receive ZenVida’s newsletter and marketing messages by email. I accept the Terms & Conditions and Privacy Policy. I can unsubscribe at any time but understand that I must still be subscribed on 31 January 2027 to be eligible to win.',
		'Thank you, you are in. Good luck!',
		'Win a Year of Massages in Madrid | ZenVida',
		'Win twelve 60-minute massages at ZenVida in Madrid, one a month from March 2027. Free to enter until 30 January 2027, for people who live in Madrid.',
		'Win a Year of Massages: Terms & Conditions',
	);
}

/* ------------------------------------------------------------- entries from the old website */

/**
 * Messages → Import giveaway entries: the entries collected on the old website, from its
 * export file (CSV). They are saved like entries from the form, so the list is whole and
 * the same person cannot enter twice. No email is sent and Mailchimp is not touched: the
 * old form already added these people there. The file is read and not kept.
 */
add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=zv_message', 'Import giveaway entries', 'Import giveaway entries', 'manage_options', 'zv-giveaway-import', 'zv_giveaway_import_page' );
} );

function zv_giveaway_import_page() {
	$r = get_transient( 'zv_giveaway_import_' . get_current_user_id() );
	delete_transient( 'zv_giveaway_import_' . get_current_user_id() );
	?>
	<div class="wrap zv-settings">
		<h1>Import giveaway entries</h1>
		<?php if ( is_array( $r ) ) : ?>
			<div class="notice <?php echo empty( $r['error'] ) ? 'notice-success' : 'notice-error'; ?>"><p><?php echo esc_html( $r['error'] ?? sprintf( 'Added %d entries. Skipped: %d already on the list, %d rows without a valid email.', $r['added'], $r['dupes'], $r['bad'] ) ); ?></p></div>
		<?php endif; ?>
		<p style="max-width:720px">For the entries of "Win a Year of Massages" that were collected on the old website. Export them there as a CSV file and choose that file here. Each row becomes an entry under <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=zv_message' ) ); ?>">Messages</a>, with its own date. Someone who is already on the list is skipped, so you can import the same file twice without harm.</p>
		<p style="max-width:720px">No emails are sent and nothing is added to Mailchimp: the old form already put these people there.</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
			<input type="hidden" name="action" value="zv_giveaway_import">
			<?php wp_nonce_field( 'zv_giveaway_import' ); ?>
			<p><input type="file" name="csv" accept=".csv,text/csv" required></p>
			<p class="description">The file needs a first row with column names. Used: email, first name, last name (or one name column), WhatsApp or phone, post code, and the date it was sent.</p>
			<?php submit_button( 'Import entries' ); ?>
		</form>
	</div>
	<?php
}

/** Rows of a CSV file as arrays keyed by the lowercased column names. Comma, semicolon or tab; UTF-8 or UTF-16. */
function zv_csv_rows( $path ) {
	$text = (string) file_get_contents( $path ); // phpcs:ignore
	foreach ( array( "\xFF\xFE" => 'UTF-16LE', "\xFE\xFF" => 'UTF-16BE' ) as $bom => $enc ) {
		if ( 0 === strpos( $text, $bom ) ) {
			$text = function_exists( 'mb_convert_encoding' ) ? mb_convert_encoding( substr( $text, 2 ), 'UTF-8', $enc ) : (string) iconv( $enc, 'UTF-8//IGNORE', substr( $text, 2 ) );
		}
	}
	$text  = preg_replace( '/^\xEF\xBB\xBF/', '', $text );
	$first = (string) strtok( $text, "\n" );
	$sep   = substr_count( $first, ';' ) > substr_count( $first, ',' ) ? ';' : ',';
	$sep   = substr_count( $first, "\t" ) > substr_count( $first, $sep ) ? "\t" : $sep;
	$h    = fopen( 'php://temp', 'r+' ); // phpcs:ignore
	fwrite( $h, $text ); // phpcs:ignore
	rewind( $h );
	$head = null;
	$rows = array();
	while ( false !== ( $line = fgetcsv( $h, 0, $sep, '"', '\\' ) ) ) { // phpcs:ignore
		if ( null === $head ) {
			$head = array_map( fn( $c ) => strtolower( trim( (string) $c ) ), $line );
			continue;
		}
		if ( array_filter( $line, fn( $c ) => '' !== trim( (string) $c ) ) ) {
			$rows[] = array_combine( $head, array_pad( array_slice( $line, 0, count( $head ) ), count( $head ), '' ) );
		}
	}
	fclose( $h ); // phpcs:ignore
	return $rows;
}

/** One entry of the old website. 'added', 'dupes' or 'bad'. */
function zv_giveaway_import_row( $row ) {
	$pick = function ( $words, $not = array() ) use ( $row ) { // the first column whose name has one of the words
		foreach ( $row as $col => $value ) {
			foreach ( $words as $w ) {
				if ( false !== strpos( $col, $w ) && ! array_filter( $not, fn( $n ) => false !== strpos( $col, $n ) ) ) {
					return trim( sanitize_text_field( (string) $value ) );
				}
			}
		}
		return '';
	};
	$email = strtolower( sanitize_email( $pick( array( 'mail', 'correo' ) ) ) );
	if ( ! is_email( $email ) ) {
		return 'bad';
	}
	if ( zv_giveaway_has( $email ) ) {
		return 'dupes';
	}
	$first = $pick( array( 'first', 'nombre' ) );
	$last  = $pick( array( 'last', 'surname', 'apellido' ) );
	$name  = trim( $first . ' ' . $last ) ?: $pick( array( 'name' ) ) ?: $email;
	$sent  = $pick( array( 'date', 'time', 'submitted', 'created', 'fecha' ), array( 'update' ) );
	$when  = '' !== $sent ? date_create( $sent, wp_timezone() ) : false; // a time without a zone is Madrid time
	$date  = $when ? $when->setTimezone( wp_timezone() )->format( 'Y-m-d H:i:s' ) : current_time( 'mysql' );
	$id    = wp_insert_post( array( 'post_type' => 'zv_message', 'post_status' => 'publish', 'post_title' => mb_substr( $name . ' · Win a Year of Massages', 0, 140 ), 'post_content' => '', 'post_date' => $date ) );
	if ( ! $id || is_wp_error( $id ) ) {
		return 'bad';
	}
	update_post_meta( $id, 'zv_msg', array(
		'kind'    => 'giveaway',
		'email'   => $email,
		'phone'   => $pick( array( 'whatsapp', 'phone', 'tel', 'móvil', 'movil' ) ),
		'topic'   => 'Win a Year of Massages',
		'details' => array_filter( array( 'Last name' => $last, 'Post code' => $pick( array( 'post', 'zip', 'postal' ) ), 'Came from' => 'The form on the old website' ) ),
		'page'    => '',
		'consent' => $date,
		'cv_path' => '',
		'cv_name' => '',
	) );
	return 'added';
}

add_action( 'admin_post_zv_giveaway_import', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'You are not allowed to do this.' );
	}
	check_admin_referer( 'zv_giveaway_import' );
	$f = $_FILES['csv'] ?? array(); // phpcs:ignore
	$r = array( 'added' => 0, 'dupes' => 0, 'bad' => 0 );
	if ( empty( $f['tmp_name'] ) || ! empty( $f['error'] ) || ! is_readable( $f['tmp_name'] ) ) {
		$r = array( 'error' => 'No file arrived. Please choose the CSV file and try again.' );
	} elseif ( (int) $f['size'] > 5 * MB_IN_BYTES ) {
		$r = array( 'error' => 'This file is larger than 5 MB. Please check that it is the export of the entries.' );
	} else {
		$rows = zv_csv_rows( $f['tmp_name'] );
		if ( ! $rows || ! array_filter( array_keys( $rows[0] ), fn( $c ) => false !== strpos( $c, 'mail' ) || false !== strpos( $c, 'correo' ) ) ) {
			$r = array( 'error' => 'No column with email addresses was found. The first row of the file must hold the column names.' );
		} else {
			foreach ( $rows as $row ) {
				++$r[ zv_giveaway_import_row( $row ) ];
			}
		}
	}
	set_transient( 'zv_giveaway_import_' . get_current_user_id(), $r, 5 * MINUTE_IN_SECONDS );
	wp_safe_redirect( admin_url( 'edit.php?post_type=zv_message&page=zv-giveaway-import' ) );
	exit;
} );

/**
 * One-time (1.36.13): the Holiday Prices special also says how much the rituals are reduced.
 * A saved special that still has the first text gets the new one; an edited one is left alone.
 * The Spanish of the new text is added to the site's dictionary.
 */
add_action( 'init', function () {
	if ( wp_installing() || ! get_option( 'zv_seeded' ) || '1' === get_option( 'zv_holiday_note_v' ) ) {
		return;
	}
	update_option( 'zv_holiday_note_v', '1' );
	$new = zv_seasonal_defaults()['items'][0]['text'];
	$d   = get_option( 'zv_seasonal' );
	if ( is_array( $d ) && ! empty( $d['items'] ) ) {
		$changed = false;
		foreach ( $d['items'] as $k => $i ) {
			if ( is_array( $i ) && 'Holiday Prices' === ( $i['title'] ?? '' ) && 'Same massage, now for less.' === ( $i['text'] ?? '' ) ) {
				$d['items'][ $k ]['text'] = $new;
				$changed                  = true;
			}
		}
		if ( $changed ) {
			update_option( 'zv_seasonal', $d );
		}
	}
	$file = get_template_directory() . '/inc/data/es.json';
	$json = file_exists( $file ) ? (array) json_decode( (string) file_get_contents( $file ), true ) : array(); // phpcs:ignore
	$en   = esc_html( $new );
	if ( function_exists( 'zv_es_ready' ) && zv_es_ready() && isset( $json[ $en ] ) && '' === (string) ( zv_tr_dictionary()[ $en ] ?? '' ) ) {
		$write = array();
		foreach ( zv_tx_insert( array( $en ) ) as $id ) {
			$write[ $id ] = (string) $json[ $en ];
		}
		zv_tx_write( $write );
	}
}, 41 );
