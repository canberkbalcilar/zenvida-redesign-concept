<?php
/**
 * Site settings: site-wide details used by the header, footer and blocks.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function zv_defaults() {
	return array(
		'promo_show'   => '0',
		'promo_title'  => '',
		'promo_text'   => '',
		'promo_end'    => '',
		'promo_link_label' => 'Book now',
		'promo_link_url' => '',
		'header_label' => 'Book now',
		'header_url'   => '',
		'address1'     => 'Calle de la Cruz, 16',
		'address2'     => "Centro, 28012 Madrid · Metro Sol, 3 minutes' walk",
		'phone'        => '+34 690 829 142',
		'email'        => 'hola@zenvida.es',
		'whatsapp'     => '34690829142',
		'wa_float'     => '1',
		'wa_text'      => 'Hi ZenVida! I have a question.',
		'maps_url'     => 'https://www.google.com/maps/place/ZenVida+Foot+%26+Body+Massage/@40.4154718,-3.7019908,17z/data=!4m6!3m5!1s0xd4229afd9654517:0xb36f75706153dc9d!8m2!3d40.415473!4d-3.701994!16s%2Fg%2F11ypcqln0d', // the business listing, not the street address
		'geo'          => '',
		'social'       => "https://www.instagram.com/zenvida.spain/\nhttps://facebook.com/ZenVidaSpain",
		'rating'       => '5.0',
		'rating_count' => '450+ guests',
		'hours_mon'    => '11:30-20:30',
		'hours_tue'    => '11:30-20:30',
		'hours_wed'    => '11:30-20:30',
		'hours_thu'    => '11:30-21:30',
		'hours_fri'    => '11:00-21:30',
		'hours_sat'    => '10:30-21:30',
		'hours_sun'    => '10:30-21:30',
		'footer_about' => 'Authentically Spanish foot & body massage in Madrid Centro. Walk in or book online.',
		'copyright'    => 'ZenVida Foot & Body S.L. · Madrid',
		'book_location' => '5 min from Puerta del Sol',
		'book_group'   => 'Solo, or groups up to 8',
		'book_how'     => 'Book online / Walk in',
		'book_couples' => 'Two therapists, one room',
		'book_fine'    => 'Secure card payment · Free changes up to 4 hours before',
		'baths'        => array(
			array( 'name' => 'Relax', 'text' => 'Lavender, geranium & rose', 'price' => '5', 'color' => '#B79AC8' ),
			array( 'name' => 'Revive', 'text' => 'Citrus, fresh mint & rosemary', 'price' => '5', 'color' => '#E3B04B' ),
			array( 'name' => 'Recover', 'text' => 'Mar Menor salts for sore feet', 'price' => '5', 'color' => '#7FA392' ),
		),
		'bath_classic' => 'Herbal aromatherapy soak',
		'quiz'         => array(
			array( 'q' => 'What needs care today?', 'a' => array(
				array( 'Tired feet', 'Walking, standing, long days', 'need:feet' ),
				array( 'Back, neck & shoulders', 'Desk, screens, knots', 'need:back' ),
				array( 'Stress & sleep', 'Busy mind, poor sleep', 'need:stress' ),
				array( 'Just travelled', 'Jet lag, swollen legs', 'need:travel' ),
				array( 'Sore muscles', 'Training or a race', 'need:sport' ),
				array( 'My face & skin', 'Puffiness, dull skin', 'need:glow' ),
			) ),
			array( 'q' => 'How much time do you have?', 'a' => array(
				array( 'Under 45 min', 'A quick reset', 'time:short' ),
				array( 'About an hour', 'The classic choice', 'time:hour' ),
				array( '90 min or more', 'Fully switch off', 'time:long' ),
				array( 'Flexible', 'Show me everything', '' ),
			) ),
			array( 'q' => 'Who is coming?', 'a' => array(
				array( 'Just me', '', '' ),
				array( 'Two of us', 'Side by side', 'need:two' ),
				array( "I'm pregnant", 'Safe, adapted care', 'need:preg' ),
			) ),
		),
		'contact_to'   => '',
		'contact_success' => "Thank you! We'll reply within a day, usually much sooner.",
		'gift_success' => "Thank you! We'll email you a secure payment link within the hour (10:00–21:00). Once paid, the gift card is emailed straight away.",
		'gift_url'     => '',
		'giftup_id'    => '', // empty = gift cards by request, see inc/giftup.php
		'giftup_items' => "50 | 483e8109-b0e8-4c28-1b4a-08df520e6f7f | c86cdeab-d755-4093-1b51-08df520e6f7f\n100 | d70fde49-1643-4766-1b4b-08df520e6f7f | e276ea14-0888-48ee-1b52-08df520e6f7f\n150 | bef04488-9b46-4fb0-1b4c-08df520e6f7f | 105ac418-0187-42cc-1b53-08df520e6f7f\n200 | cf5b375c-f425-4b5b-1b4d-08df520e6f7f | 813a75d0-1752-411a-1b54-08df520e6f7f\n250 | 3eb004fc-1807-4c58-1b4e-08df520e6f7f | 6b32d029-bf19-4b7b-1b55-08df520e6f7f\n300 | f59bd7bf-16b5-4ae1-1b4f-08df520e6f7f | dbcd58ac-7fea-42a4-1b56-08df520e6f7f\nother | 3395f179-cbc0-47ec-d673-08de3d7ae36f | 943f0131-bbec-490b-2767-08df468325ec",
		'job_success'  => "Thank you for applying! We read every application and reply within a week if there is a good fit.",
		'referral_success' => "Thank you for recommending us! One of our membership advisors will contact your friend soon.",
		'giveaway_success' => 'Thank you, you are in. Good luck!',
		'giveaway_end'     => '2027-01-30',
		'giveaway_tag'     => 'Win a Year of Massages',
		'journal_intro'    => 'Subscribe to our inspirational monthly newsletter, Respiro, for a curated selection on wellness, tips from guest experts, exclusive offers and special invitations, designed to help you enjoy a good life in Spain.',
		'events_title' => 'Workshops, open days & special weeks',
		'events_intro' => 'Small groups, seasonal rituals and evenings to learn something new about looking after yourself.',
		'events_empty' => 'New events are coming soon. Follow us on Instagram or sign up to the newsletter to hear first.',
		'seo_home'     => 'Reflexology & Body Massage in Madrid Centro',
		'seo_home_desc' => 'Foot reflexology and body massage rituals in Madrid Centro, 3 minutes from Sol. Open 7 days, walk in or book online.',
		'seo_rituals'  => 'Massages in Madrid: Every Ritual & Price | ZenVida',
		'seo_rituals_desc' => 'All ZenVida rituals with prices: reflexology, foot, back and body massage, couples rituals. Filter by area and how you feel.',
		'seo_ritual_suffix' => 'in Madrid Centro',
		'seo_events_title' => '',
		'seo_events_desc'  => '',
		'demo_mode'    => '0', // the demo import switches it on; a real install starts without it
		'widget_on'    => '1',
		'price_sync'   => '1', // ritual prices follow the booking system: inc/price-sync.php
		'widget_js'    => 'https://storage.googleapis.com/zenvida-widget-staging/zenvida-widget.js',
		'widget_api'   => 'https://zenvida-api-gateway-daa7d74i.ew.gateway.dev',
		'gtm_id'       => '',
		'fb_pixel'     => '', // Meta Pixel ID, see zv_fb_pixel_id() in inc/booking.php
		'verify_google' => '',
		'verify_bing'  => '',
		'snow'         => '1', // only falls from 1 December to 6 January, see zv_snow_on()
		'rituals_page' => '',
	);
}

/**
 * A setting. Once the settings page has been saved, what the editor typed is used,
 * including an empty field (e.g. "no promo link"); before that, the defaults apply.
 * A few fields can never be empty and fall back to their default.
 */
function zv_opt( $key ) {
	$o        = get_option( 'zv_settings', array() );
	$d        = zv_defaults();
	$required = array( 'header_label', 'whatsapp', 'seo_home', 'seo_rituals', 'events_title' );
	if ( is_array( $o ) && array_key_exists( $key, $o ) && ( '' !== $o[ $key ] || ! in_array( $key, $required, true ) ) ) {
		$v = $o[ $key ];
	} else {
		$v = $d[ $key ] ?? '';
	}
	return apply_filters( 'zv_opt', $v, $key ); // e.g. the Google rating (inc/greviews.php)
}

/**
 * Read one day's opening hours as written by an editor.
 * Accepts "11:30-20:30", "11-20", "11.30 – 20.30", "11h-20h"; "Closed" (or empty) = closed.
 * Returns [open, close] in minutes, [0, 0] when closed, or null when it cannot be read.
 */
function zv_parse_hours( $v ) {
	$v = strtolower( trim( (string) $v ) );
	if ( '' === $v || preg_match( '/^(closed|cerrado|kapal[ıi]|close|-|–)$/u', $v ) ) {
		return array( 0, 0 );
	}
	if ( preg_match( '/^(\d{1,2})(?:[:.h](\d{2}))?\s*h?\s*(?:-|–|—|to|a)\s*(\d{1,2})(?:[:.h](\d{2}))?\s*h?$/u', $v, $m ) ) {
		$o = (int) $m[1] * 60 + (int) ( $m[2] ?? 0 );
		$c = (int) $m[3] * 60 + (int) ( $m[4] ?? 0 );
		if ( $c <= $o ) {
			$c += 1440; // closes after midnight
		}
		return ( $o < 1440 && $c <= 2880 ) ? array( $o, $c ) : null;
	}
	return null;
}

/** Foot-bath upgrades offered in the booking card. */
function zv_baths() {
	$o = get_option( 'zv_settings', array() );
	return ( is_array( $o ) && isset( $o['baths'] ) && is_array( $o['baths'] ) ) ? $o['baths'] : zv_defaults()['baths'];
}

/** Opening hours as [open, close] minutes, index 0 = Sunday. */
function zv_hours() {
	$keys = array( 'sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat' );
	$out  = array();
	foreach ( $keys as $k ) {
		$out[] = zv_parse_hours( zv_opt( "hours_$k" ) ) ?? zv_parse_hours( zv_defaults()[ "hours_$k" ] );
	}
	return $out;
}

/** "Help me choose" questions: [ [ 'q' => text, 'a' => [ [label, small text, filter], … ] ], … ] */
function zv_quiz() {
	$o = get_option( 'zv_settings', array() );
	$q = ( is_array( $o ) && isset( $o['quiz'] ) && is_array( $o['quiz'] ) ) ? $o['quiz'] : zv_defaults()['quiz'];
	return array_values( array_filter( $q, fn( $x ) => '' !== trim( $x['q'] ?? '' ) && ! empty( $x['a'] ) ) );
}

/** What a quiz answer can do: filter by a need or by length, or nothing. */
function zv_quiz_actions() {
	$out = array( '' => 'No filter' );
	foreach ( zv_needs() as $slug => $name ) {
		$out[ "need:$slug" ] = 'Show rituals good for: ' . $name;
	}
	return $out + array( 'time:short' => 'Length: under 45 min', 'time:hour' => 'Length: about an hour', 'time:long' => 'Length: 90 min or more' );
}

/** The studio's time zone (Settings → General), Madrid unless a named zone is set. */
function zv_tz() {
	$tz = wp_timezone_string();
	return false !== strpos( $tz, '/' ) ? $tz : 'Europe/Madrid';
}

function zv_demo() {
	return '1' === (string) zv_opt( 'demo_mode' );
}

// Demo mode: keep the concept out of search engines and hide the admin bar on the front end.
add_filter( 'wp_robots', function ( $robots ) {
	if ( zv_demo() ) {
		$robots['noindex']  = true;
		$robots['nofollow'] = true;
	}
	return $robots;
} );
add_filter( 'show_admin_bar', fn( $show ) => zv_demo() ? false : $show );

/* ------------------------------------------------------------------ promo bar */

/**
 * The dark bar above the header (Site settings → Promo bar):
 * "Holiday Prices · Same massage, now for less. · Until 31 December  See rituals and prices →".
 * It shows while it is switched on, has a title or a text, and its last day has not passed.
 * The last day is checked again in the browser, so a page kept by a cache drops the bar on time too.
 */
function zv_promo_bar() {
	$title = trim( (string) zv_opt( 'promo_title' ) );
	$text  = trim( (string) zv_opt( 'promo_text' ) );
	$end   = (string) zv_opt( 'promo_end' );
	if ( '1' !== (string) zv_opt( 'promo_show' ) || ( '' === $title && '' === $text ) || ! zv_seasonal_open( $end ) ) {
		return '';
	}
	$sep   = '<span class="promo-sep" aria-hidden="true">·</span>';
	$until = '' !== $end ? zv_seasonal_until( $end ) : '';
	$label = trim( (string) zv_opt( 'promo_link_label' ) );
	$url   = zv_opt( 'promo_link_url' ) ?: zv_rituals_url();
	$rich  = '' !== $title || '' !== $until; // bold title, "Until …" and the separators
	$html  = '' !== $title ? '<b>' . zv_e( $title ) . '</b>' : '';
	if ( '' !== $text ) {
		// With a title, phones keep the title and drop the text (assets/css/zenvida.css).
		$html .= '' !== $title ? ' <span class="promo-text">' . $sep . ' <span>' . zv_e( $text ) . '</span></span>' : ( $rich ? '<span>' . zv_e( $text ) . '</span>' : zv_e( $text ) );
	}
	if ( '' !== $until ) {
		$html .= ' ' . $sep . ' <span class="promo-until" data-no-translation>' . esc_html( $until ) . '</span>';
	}
	if ( '' !== $label ) {
		$html .= $rich
			? ' <a href="' . esc_url( $url ) . '"><span>' . zv_e( $label ) . '</span> <span aria-hidden="true">→</span></a>'
			: "\n  " . ' <a href="' . esc_url( $url ) . '">' . zv_e( $label ) . ' →</a>';
	}
	$out = '<div class="promo' . ( $rich ? ' promo-season' : '' ) . '"' . ( '' !== $end ? ' data-end="' . esc_attr( $end ) . '"' : '' ) . '>' . $html
		. '<button aria-label="Dismiss" onclick="this.parentElement.remove()">×</button></div>';
	if ( '' !== $end ) {
		$out .= '<script data-cookieconsent="ignore">(function(b){try{if(b&&b.dataset.end&&new Date().toLocaleDateString("en-CA",{timeZone:' . wp_json_encode( wp_timezone_string() ) . '})>b.dataset.end)b.remove()}catch(e){}})(document.currentScript.previousElementSibling)</script>';
	}
	return $out . "\n";
}

// 1.37.0: the dark bar has one home, Site settings → Promo bar. A seasonal special that was
// showing in the bar (the old tick under Packs → Seasonal specials) moves there once, so the
// bar on the site stays as it is.
add_action( 'init', function () {
	if ( get_option( 'zv_promo_bar_v' ) ) {
		return;
	}
	update_option( 'zv_promo_bar_v', '1', false );
	foreach ( zv_seasonal_active() as $i ) {
		if ( empty( $i['bar'] ) ) {
			continue;
		}
		$o    = get_option( 'zv_settings', array() );
		$o    = is_array( $o ) ? $o : array();
		$link = (string) $i['link'];
		$o['promo_show']       = '1';
		$o['promo_title']      = (string) $i['title'];
		$o['promo_text']       = (string) $i['text'];
		$o['promo_end']        = (string) $i['end'];
		$o['promo_link_label'] = (string) $i['btn'];
		$o['promo_link_url']   = 0 === strpos( $link, '/' ) ? untrailingslashit( (string) get_option( 'home' ) ) . $link : $link;
		update_option( 'zv_settings', $o );
		break;
	}
}, 30 );

/* ------------------------------------------------------------------ page cache */

// A host may keep whole pages for days (LiteSpeed Cache on Hostinger). What is saved on the theme's
// own screens (Site settings, Packs and Seasonal specials, Jobs, changed button texts, prices) lives
// in options, which such a cache does not watch: ask it to forget its pages, once per request.
// Without that plugin nothing listens and nothing happens.
function zv_cache_forget( $option ) {
	static $asked = false;
	$watch = array( 'zv_settings', 'zv_seasonal', 'zv_packs', 'zv_jobs', 'zv_ui_texts', 'zv_price_changes', 'zv_price_sync_log', 'zv_most' );
	if ( $asked || ! in_array( $option, $watch, true ) ) {
		return;
	}
	$asked = true;
	add_action( 'shutdown', function () {
		do_action( 'litespeed_purge_all' );
	}, 0 );
}
add_action( 'updated_option', 'zv_cache_forget' );
add_action( 'added_option', 'zv_cache_forget' );

/* ------------------------------------------------------------------ admin */

add_action( 'admin_menu', function () {
	add_menu_page( 'Site settings', 'Site settings', 'edit_theme_options', 'zv-settings', 'zv_settings_page', 'dashicons-store', 3 );
} );
// Old address (Appearance → ZenVida settings) still works.
// Saving uses the same permission as seeing the page (options.php would otherwise ask for manage_options).
add_filter( 'option_page_capability_zv_settings', fn() => 'edit_theme_options' );

add_action( 'admin_init', function () {
	register_setting( 'zv_settings', 'zv_settings', array( 'type' => 'array', 'sanitize_callback' => 'zv_settings_sanitize' ) );
} );

/**
 * Settings that are edited on another screen, next to what they belong to (saved there with
 * zv_settings_put()): the Site settings form does not send them and must leave them alone.
 */
function zv_settings_elsewhere() {
	return array(
		'rating', 'rating_count',                                  // Site settings → Google reviews
		'job_success',                                             // Jobs
		'giveaway_success', 'giveaway_end', 'giveaway_tag',        // Offers → Giveaway
		'journal_intro',                                           // Site settings → Newsletter
		'events_title', 'events_intro', 'events_empty', 'seo_events_title', 'seo_events_desc', // Events → Events page
		'seo_home', 'seo_home_desc', 'seo_ritual_suffix',          // the "Google search" box of the home page and of each ritual
	);
}

/** Save a few settings from another screen, cleaned the same way as on the Site settings form. */
function zv_settings_put( array $part ) {
	$saved = get_option( 'zv_settings', array() );
	$clean = zv_settings_sanitize( array_merge( zv_defaults(), is_array( $saved ) ? $saved : array(), $part ) );
	$twice = has_filter( 'sanitize_option_zv_settings', 'zv_settings_sanitize' ); // set by register_setting() in the admin
	if ( false !== $twice ) {
		remove_filter( 'sanitize_option_zv_settings', 'zv_settings_sanitize', $twice );
	}
	update_option( 'zv_settings', $clean );
	if ( false !== $twice ) {
		add_filter( 'sanitize_option_zv_settings', 'zv_settings_sanitize', $twice );
	}
}

function zv_settings_sanitize( $in ) {
	$in = is_array( $in ) ? $in : array();
	$out = get_option( 'zv_settings', array() );
	$out = is_array( $out ) ? $out : array();
	foreach ( zv_defaults() as $k => $d ) {
		if ( ! array_key_exists( $k, $in ) && in_array( $k, zv_settings_elsewhere(), true ) ) {
			continue; // edited on another screen: keeps its value
		}
		if ( 'quiz' === $k ) {
			$qs = array();
			foreach ( (array) ( $in['quiz'] ?? array() ) as $q ) {
				// Saved by code (starter content) rather than the form: [ 'q' => …, 'a' => [ [label, text, filter], … ] ].
				if ( isset( $q['a'] ) && is_array( $q['a'] ) ) {
					$q = array( 'q' => $q['q'] ?? '', 'label' => array_column( $q['a'], 0 ), 'text' => array_column( $q['a'], 1 ), 'action' => array_column( $q['a'], 2 ) );
				}
				$text = sanitize_text_field( $q['q'] ?? '' );
				$ans  = array();
				foreach ( (array) ( $q['label'] ?? array() ) as $i => $label ) {
					$label = sanitize_text_field( $label );
					if ( '' !== $label ) {
						$act   = sanitize_text_field( $q['action'][ $i ] ?? '' );
						$ans[] = array( $label, sanitize_text_field( $q['text'][ $i ] ?? '' ), preg_match( '/^(need|time):[a-z0-9_-]+$/', $act ) ? $act : '' );
					}
				}
				$qs[] = array( 'q' => $text, 'a' => $ans );
			}
			$out['quiz'] = $qs;
		} elseif ( 'baths' === $k ) {
			// Saved by code (starter content): a list of [ name, text, price, color ] rows → the form's shape.
			if ( isset( $in['baths'][0] ) && is_array( $in['baths'][0] ) ) {
				$in['baths'] = array( 'name' => array_column( $in['baths'], 'name' ), 'text' => array_column( $in['baths'], 'text' ), 'price' => array_column( $in['baths'], 'price' ), 'color' => array_column( $in['baths'], 'color' ) );
			}
			$rows = array();
			foreach ( (array) ( $in['baths']['name'] ?? array() ) as $i => $name ) {
				$name = sanitize_text_field( $name );
				if ( '' !== $name ) {
					$rows[] = array(
						'name'  => $name,
						'text'  => sanitize_text_field( $in['baths']['text'][ $i ] ?? '' ),
						'price' => (string) absint( $in['baths']['price'][ $i ] ?? 0 ),
						'color' => sanitize_hex_color( $in['baths']['color'][ $i ] ?? '' ) ?: '#B0956A',
					);
				}
			}
			$out['baths'] = $rows;
		} elseif ( in_array( $k, array( 'promo_show', 'demo_mode', 'wa_float', 'widget_on', 'price_sync', 'snow' ), true ) ) {
			$out[ $k ] = empty( $in[ $k ] ) ? '0' : '1';
		} elseif ( 'promo_end' === $k ) {
			$v         = trim( (string) ( $in[ $k ] ?? '' ) );
			$out[ $k ] = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $v ) ? $v : '';
		} elseif ( 'contact_to' === $k ) {
			$out[ $k ] = sanitize_email( $in[ $k ] ?? '' );
		} elseif ( in_array( $k, array( 'header_url', 'maps_url', 'promo_link_url', 'gift_url', 'widget_js', 'widget_api' ), true ) ) {
			$out[ $k ] = esc_url_raw( $in[ $k ] ?? '' );
		} elseif ( 0 === strpos( $k, 'hours_' ) ) {
			$raw    = sanitize_text_field( $in[ $k ] ?? '' );
			$parsed = zv_parse_hours( $raw );
			if ( null === $parsed ) {
				$out[ $k ] = $out[ $k ] ?? zv_defaults()[ $k ];
				add_settings_error( 'zv_settings', 'zv_' . $k, sprintf( 'Opening hours for %s were not changed: "%s" is not a time range. Write it like 11:30-20:30, or Closed. Your other changes were saved.', array( 'mon' => 'Monday', 'tue' => 'Tuesday', 'wed' => 'Wednesday', 'thu' => 'Thursday', 'fri' => 'Friday', 'sat' => 'Saturday', 'sun' => 'Sunday' )[ substr( $k, 6 ) ] ?? $k, $raw ) );
			} else {
				$fmt       = fn( $m ) => sprintf( '%02d:%02d', intdiv( $m % 1440, 60 ), $m % 60 );
				$out[ $k ] = array( 0, 0 ) === $parsed ? 'Closed' : $fmt( $parsed[0] ) . '-' . $fmt( $parsed[1] );
			}
		} elseif ( 'giftup_id' === $k ) {
			$v         = strtolower( trim( (string) ( $in[ $k ] ?? '' ) ) );
			$out[ $k ] = preg_match( '/' . ZV_UUID . '/', $v, $m ) ? $m[0] : ''; // also from their whole installation code
			if ( '' !== $v && '' === $out[ $k ] ) {
				add_settings_error( 'zv_settings', 'zv_giftup', 'The Gift Up ID was not saved: it looks like 12345678-90ab-cdef-1234-567890abcdef. Your other changes were saved.' );
			}
		} elseif ( 'giftup_items' === $k ) {
			$out[ $k ] = trim( sanitize_textarea_field( $in[ $k ] ?? '' ) ) ?: $d;
		} elseif ( 'gtm_id' === $k ) {
			$v         = strtoupper( sanitize_text_field( $in[ $k ] ?? '' ) );
			$out[ $k ] = preg_match( '/^GTM-[A-Z0-9]{4,12}$/', $v ) ? $v : '';
			if ( '' !== $v && '' === $out[ $k ] ) {
				add_settings_error( 'zv_settings', 'zv_gtm', 'The Google Tag Manager ID was not saved: it looks like GTM-XXXXXXX. Your other changes were saved.' );
			}
		} elseif ( 'fb_pixel' === $k ) {
			$v         = preg_replace( '/\s+/', '', sanitize_text_field( $in[ $k ] ?? '' ) );
			$out[ $k ] = preg_match( '/^\d{10,20}$/', $v ) ? $v : '';
			if ( '' !== $v && '' === $out[ $k ] ) {
				add_settings_error( 'zv_settings', 'zv_fb_pixel', 'The Meta Pixel ID was not saved: it is a number of about 15 digits. Your other changes were saved.' );
			}
		} elseif ( 'verify_google' === $k || 'verify_bing' === $k ) {
			// The bare code, or the whole <meta … content="code"> tag as the search engine shows it.
			$v         = trim( wp_unslash( (string) ( $in[ $k ] ?? '' ) ) );
			$v         = preg_match( '/content\s*=\s*["\']([^"\']+)["\']/i', $v, $m ) ? $m[1] : $v;
			$out[ $k ] = preg_match( '/^[A-Za-z0-9_-]{16,100}$/', $v ) ? $v : '';
			if ( '' !== $v && '' === $out[ $k ] ) {
				add_settings_error( 'zv_settings', 'zv_' . $k, 'The ' . ( 'verify_google' === $k ? 'Google' : 'Bing' ) . ' verification code was not saved: paste the code or the whole meta tag. Your other changes were saved.' );
			}
		} elseif ( 'social' === $k ) {
			$lines     = array_filter( array_map( fn( $l ) => esc_url_raw( trim( $l ) ), preg_split( '/[\r\n]+/', (string) ( $in[ $k ] ?? '' ) ) ) );
			$out[ $k ] = implode( "\n", $lines );
		} elseif ( 'geo' === $k ) {
			$v         = sanitize_text_field( $in[ $k ] ?? '' );
			$out[ $k ] = preg_match( '/^\s*(-?\d{1,2}\.\d+)\s*,\s*(-?\d{1,3}\.\d+)\s*$/', $v, $m ) ? $m[1] . ', ' . $m[2] : '';
			if ( '' !== trim( $v ) && '' === $out[ $k ] ) {
				add_settings_error( 'zv_settings', 'zv_geo', 'The map coordinates were not saved: write them like 40.41520, -3.70210. Your other changes were saved.' );
			}
		} elseif ( 'rituals_page' === $k ) {
			$out[ $k ] = isset( $in[ $k ] ) ? (string) absint( $in[ $k ] ) : ( $out[ $k ] ?? '' );
		} elseif ( ! isset( $in[ $k ] ) && ! array_key_exists( $k, $out ) && is_string( $d ) ) {
			$out[ $k ] = $d; // a text added by a later version, while the settings are saved by code: its starter wording
		} else {
			$out[ $k ] = sanitize_text_field( $in[ $k ] ?? '' );
		}
	}
	return $out;
}

function zv_settings_page() {
	$o   = wp_parse_args( (array) get_option( 'zv_settings', array() ), zv_defaults() );
	$row = function ( $k, $label, $help = '', $type = 'text' ) use ( $o ) {
		echo '<tr><th scope="row"><label for="zv_' . esc_attr( $k ) . '">' . esc_html( $label ) . '</label></th><td>';
		if ( 'checkbox' === $type ) {
			echo '<label><input type="checkbox" id="zv_' . esc_attr( $k ) . '" name="zv_settings[' . esc_attr( $k ) . ']" value="1" ' . checked( '1', (string) $o[ $k ], false ) . '> ' . esc_html( $help ) . '</label>';
		} elseif ( 'date' === $type ) {
			echo '<input type="date" id="zv_' . esc_attr( $k ) . '" name="zv_settings[' . esc_attr( $k ) . ']" value="' . esc_attr( $o[ $k ] ) . '">' . ( $help ? '<p class="description">' . esc_html( $help ) . '</p>' : '' );
		} elseif ( 'textarea' === $type ) {
			echo '<textarea class="large-text" rows="2" id="zv_' . esc_attr( $k ) . '" name="zv_settings[' . esc_attr( $k ) . ']">' . esc_textarea( $o[ $k ] ) . '</textarea>' . ( $help ? '<p class="description">' . esc_html( $help ) . '</p>' : '' );
		} else {
			echo '<input class="regular-text" type="text" id="zv_' . esc_attr( $k ) . '" name="zv_settings[' . esc_attr( $k ) . ']" value="' . esc_attr( $o[ $k ] ) . '">' . ( $help ? '<p class="description">' . esc_html( $help ) . '</p>' : '' );
		}
		echo '</td></tr>';
	};
	?>
	<div class="wrap zv-settings">
		<h1>Site settings</h1>
		<?php settings_errors(); ?>
		<p>Everything here appears on every page: header, footer, "Visit us" sections, the "Open now" label and the booking card. Change a field and click <b>Save changes</b> at the bottom.<br>
		Menus: <a href="<?php echo esc_url( admin_url( 'nav-menus.php' ) ); ?>">Appearance → Menus</a> · Logo: <a href="<?php echo esc_url( admin_url( 'customize.php?autofocus[section]=title_tagline' ) ); ?>">Appearance → Customize → Site Identity</a></p>
		<form method="post" action="options.php">
			<?php settings_fields( 'zv_settings' ); ?>
			<h2 class="title">Promo bar &amp; header</h2>
			<table class="form-table" role="presentation">
				<?php
				$row( 'promo_show', 'Promo bar', 'Show the dark bar above the header', 'checkbox' );
				$row( 'promo_title', 'Promo title (optional)', 'Shown in bold before the text, e.g. Holiday Prices. On phones a bar with a title shows the title, the last day and the link, without the text.' );
				$row( 'promo_text', 'Promo text', 'A price code such as {price reflexology} shows the current price of that ritual. All codes: Rituals → Change prices.' );
				$row( 'promo_end', 'Last day (optional)', 'The bar shows "Until 31 December" and goes away by itself after this day. Empty = no last day.', 'date' );
				$row( 'promo_link_label', 'Promo link text', 'Leave empty for no link.' );
				$row( 'promo_link_url', 'Promo link goes to', 'Copy the address of a page from your browser, e.g. ' . home_url( '/rituals/' ) . '. Empty = rituals page' );
				$row( 'header_label', 'Header button label' );
				$row( 'header_url', 'Header button link', 'Empty = the Rituals & Prices booking page (or the rituals page when online booking is off)' );
				$row( 'snow', 'Christmas snow', 'Show light snow over the top photo of the home page, every year from 1 December to 6 January', 'checkbox' );
				?>
			</table>
			<h2 class="title">Contact</h2>
			<table class="form-table" role="presentation">
				<?php
				$row( 'address1', 'Address' );
				$row( 'address2', 'Address line 2' );
				$row( 'phone', 'Phone' );
				$row( 'email', 'Email' );
				$row( 'whatsapp', 'WhatsApp number', 'International format, digits only, e.g. 34690829142' );
				$row( 'wa_float', 'WhatsApp button', 'Show the round WhatsApp button in the bottom-right corner of every page.', 'checkbox' );
				$row( 'wa_text', 'First WhatsApp message', 'Already typed for the visitor when the chat opens. Leave empty for none.' );
				$row( 'maps_url', 'Google Maps link', 'Open ZenVida on Google Maps (the business, with its name and reviews), copy the address from the browser and paste it here. Every map and directions link on the site uses it.' );
				$row( 'geo', 'Map coordinates', 'For Google. In Google Maps, right-click the ZenVida pin and click the numbers at the top to copy them, e.g. 40.41520, -3.70210' );
				$row( 'social', 'Social profiles', 'One link per line (Instagram, Facebook, TikTok…). Tells Google these accounts belong to ZenVida.', 'textarea' );
				?>
			</table>
			<h2 class="title">Opening hours</h2>
			<p>Write each day like <code>11:30-20:30</code> (or <code>11-20</code>). Write <b>Closed</b> for a day you are closed. Used for "Open now", the hours tables and booking times.</p>
			<table class="form-table" role="presentation">
				<?php
				foreach ( array( 'mon' => 'Monday', 'tue' => 'Tuesday', 'wed' => 'Wednesday', 'thu' => 'Thursday', 'fri' => 'Friday', 'sat' => 'Saturday', 'sun' => 'Sunday' ) as $k => $l ) {
					$row( "hours_$k", $l );
				}
				?>
			</table>
			<h2 class="title">Footer</h2>
			<table class="form-table" role="presentation">
				<?php
				$row( 'footer_about', 'Footer text', '', 'textarea' );
				$row( 'copyright', 'Copyright line', 'The year is added automatically.' );
				?>
			</table>
			<h2 class="title">Online booking</h2>
			<p>Ritual pages and the <a href="<?php echo esc_url( ( $zv_bp = zv_booking_page() ) ? get_permalink( $zv_bp ) : home_url( '/rituals-and-prices/' ) ); ?>">Rituals &amp; Prices</a> page show ZenVida's booking widget: live free times, client details and the card deposit. Which service each ritual opens is set in the ritual (Ritual details → 5. Online booking).</p>
			<table class="form-table" role="presentation">
				<?php
				$row( 'widget_on', 'Booking widget', 'Show the booking widget. Switched off: ritual pages show the price and a WhatsApp button instead.', 'checkbox' );
				$row( 'price_sync', 'Prices from the booking system', 'Ritual prices follow the booking system: when a price changes there, the website changes by itself within an hour. Switched off: the website shows the prices typed in each ritual.', 'checkbox' );
				$row( 'widget_js', 'Widget script address', 'Only change this if ZenVida\'s developer gives you a new address.' );
				$row( 'widget_api', 'Booking system address', 'Used to list the services in the ritual form. Only change this if the developer asks.' );
				?>
			</table>
			<h2 class="title">Tracking &amp; search engines</h2>
			<p>Codes from Google, Meta and Bing. Paste a code, save, done. Leave a field empty to switch that tool off.</p>
			<table class="form-table" role="presentation">
				<?php
				$row( 'gtm_id', 'Google Tag Manager ID', 'e.g. GTM-TG8CFXX9. The booking widget reports bookings to it (Google Analytics, Google Ads). Use it together with a cookie banner.' );
				$row( 'fb_pixel', 'Meta (Facebook) Pixel ID', 'Numbers only, e.g. 123456789012345. Counts page views for Facebook and Instagram ads. It only starts after a visitor accepts marketing cookies in the cookie banner (Cookiebot).' );
				$row( 'verify_google', 'Google Search Console code', 'Keeps the site verified in Search Console. Paste the code, or the whole meta tag from Search Console: Settings, Ownership verification, HTML tag.' );
				$row( 'verify_bing', 'Bing Webmaster code', 'Paste the code, or the whole meta tag from Bing Webmaster Tools.' );
				?>
			</table>
			<h2 class="title">Booking card on ritual pages</h2>
			<table class="form-table" role="presentation">
				<?php
				$row( 'book_location', 'Location label', 'Small label under the ritual title.' );
				$row( 'book_group', 'Group label', 'For rituals priced per person.' );
				$row( 'book_couples', 'Couples label', 'For rituals priced for two.' );
				$row( 'book_how', 'How to book label', 'Shown after the group or couples label. Leave empty to hide it.' );
				$row( 'book_fine', 'Small print under the button' );
				$row( 'bath_classic', 'Included foot bath' );
				?>
				<tr><th scope="row">Foot-bath upgrades</th><td>
					<table class="zv-rows wide" data-zv-repeat>
						<thead><tr><th>Name</th><th>Description</th><th>Price (€)</th><th>Colour</th><th></th></tr></thead>
						<tbody>
						<?php foreach ( zv_baths() ?: array( array( 'name' => '', 'text' => '', 'price' => '', 'color' => '#B0956A' ) ) as $b ) : ?>
							<tr data-zv-row>
								<td data-label="Name"><input type="text" name="zv_settings[baths][name][]" value="<?php echo esc_attr( $b['name'] ); ?>"></td>
								<td data-label="Description"><input type="text" name="zv_settings[baths][text][]" value="<?php echo esc_attr( $b['text'] ); ?>"></td>
								<td data-label="Price (€)"><input type="number" min="0" name="zv_settings[baths][price][]" value="<?php echo esc_attr( $b['price'] ); ?>" style="width:80px"></td>
								<td data-label="Colour"><input type="text" class="zv-color" name="zv_settings[baths][color][]" value="<?php echo esc_attr( $b['color'] ); ?>"></td>
								<td><button type="button" class="button-link zv-remove" data-zv-del>Remove</button></td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
					<p><button type="button" class="button" data-zv-add>+ Add foot bath</button></p>
					<p class="description">Shown on rituals where "Offer foot-bath upgrades" is ticked.</p>
				</td></tr>
			</table>
			<h2 class="title">Contact form &amp; gift cards</h2>
			<p>Messages from the contact form and gift card requests are saved under <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=zv_message' ) ); ?>">Messages</a> and emailed to you.</p>
			<table class="form-table" role="presentation">
				<?php
				$row( 'contact_to', 'Send messages to', 'Email address. Empty = the email in Contact above.' );
				$row( 'contact_success', 'Thank-you text (contact form)', '', 'textarea' );
				$row( 'gift_success', 'Thank-you text (gift card request)', '', 'textarea' );
				$row( 'referral_success', 'Thank-you text (refer a friend)', '', 'textarea' );
				$row( 'giftup_id', 'Gift Up ID', 'Sells gift cards online on the Gift Cards page. In Gift Up: Checkout code/link → All other websites → the code after data-site-id. Empty = visitors send a request and you reply with a payment link.' );
				$row( 'giftup_items', 'Gift cards in Gift Up', 'One per line: amount | item ID in English | item ID in Spanish. "other" is the item with a free amount, used for every amount without its own line. Empty = the list this theme came with.', 'textarea' );
				$row( 'gift_url', 'Gift card payment page (optional)', 'If your booking system sells gift cards online, paste its link: visitors see a "Continue to payment" button after sending the request.' );
				?>
			</table>
			<h2 class="title">"Help me choose" quiz</h2>
			<p>The short quiz on the rituals page. Each answer can narrow the list to rituals for a need, or to a length. Leave a question empty to skip it.</p>
			<?php
			$quiz    = zv_quiz();
			$actions = zv_quiz_actions();
			for ( $qi = 0; $qi < 4; $qi++ ) :
				$q   = $quiz[ $qi ] ?? array( 'q' => '', 'a' => array() );
				$ans = $q['a'] ?: array( array( '', '', '' ) );
				$n   = 'zv_settings[quiz][' . $qi . ']';
				?>
			<div class="zv-quiz-q">
				<p><label class="zv-label" for="zv_quiz_<?php echo (int) $qi; ?>">Question <?php echo (int) $qi + 1; ?></label>
					<input type="text" class="regular-text" id="zv_quiz_<?php echo (int) $qi; ?>" name="<?php echo esc_attr( $n ); ?>[q]" value="<?php echo esc_attr( $q['q'] ); ?>" placeholder="<?php echo 3 === $qi ? 'Optional extra question' : ''; ?>"></p>
				<table class="zv-rows wide" data-zv-repeat>
					<thead><tr><th>Answer</th><th>Small text (optional)</th><th>What it does</th><th></th></tr></thead>
					<tbody>
					<?php foreach ( $ans as $a ) : ?>
						<tr data-zv-row>
							<td data-label="Answer"><input type="text" name="<?php echo esc_attr( $n ); ?>[label][]" value="<?php echo esc_attr( $a[0] ); ?>"></td>
							<td data-label="Small text (optional)"><input type="text" name="<?php echo esc_attr( $n ); ?>[text][]" value="<?php echo esc_attr( $a[1] ); ?>"></td>
							<td data-label="What it does"><select name="<?php echo esc_attr( $n ); ?>[action][]">
								<?php foreach ( $actions as $v => $l ) : ?>
									<option value="<?php echo esc_attr( $v ); ?>" <?php selected( $a[2], $v ); ?>><?php echo esc_html( $l ); ?></option>
								<?php endforeach; ?>
							</select></td>
							<td><button type="button" class="button-link zv-remove" data-zv-del>Remove</button></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
				<p><button type="button" class="button" data-zv-add>+ Add answer</button></p>
			</div>
			<?php endfor; ?>
			<h2 class="title">Google</h2>
			<p>How the list of all rituals appears in Google search results: it has no edit screen of its own. Every other page has a box called <b>Google search: title &amp; description</b> at the bottom of its edit screen: the home page and other pages, each ritual, journal post and event. The events list: Events → Events page. (If you install Yoast SEO or Rank Math, these titles and descriptions are ignored and the plugin takes over.)<br>
			Structured data for Google (the studio, rituals and prices, rating and reviews, events, FAQ) is always written by the theme from your content; the SEO plugin's own schema is switched off so there is only one.</p>
			<table class="form-table" role="presentation">
				<?php
				$row( 'seo_rituals', 'Rituals page title', 'The whole title as Google shows it, up to 60 characters, e.g. "Massages in Madrid: Every Ritual & Price | ZenVida".' );
				$row( 'seo_rituals_desc', 'Rituals page description', '150 to 160 characters.', 'textarea' );
				?>
			</table>
			<h2 class="title">Demo mode</h2>
			<table class="form-table" role="presentation">
				<?php $row( 'demo_mode', 'Demo mode', 'Show the "Redesign concept" bar, hide from search engines, hide the admin bar. Turn off before going live.', 'checkbox' ); ?>
			</table>
			<?php submit_button(); ?>
		</form>
		<h2 class="title">Looking for something else?</h2>
		<p>Each of these is set on the screen it belongs to:</p>
		<ul class="ul-disc">
			<li>Newsletter and Mailchimp, the Journal's signup text: <a href="<?php echo esc_url( admin_url( 'admin.php?page=zv-newsletter' ) ); ?>">Site settings → Newsletter</a></li>
			<li>Rating and number of reviews: <a href="<?php echo esc_url( admin_url( 'admin.php?page=zv-google' ) ); ?>">Site settings → Google reviews</a></li>
			<li>Packs, seasonal specials and the giveaway: <a href="<?php echo esc_url( admin_url( 'admin.php?page=zv-packs' ) ); ?>">Offers</a></li>
			<li>Thank-you text after a job application: <a href="<?php echo esc_url( admin_url( 'admin.php?page=zv-jobs' ) ); ?>">Jobs</a></li>
			<li>Title and texts of the events list: <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=zv_event&page=zv-events-page' ) ); ?>">Events → Events page</a></li>
			<li>Siesta Club places left: on the Siesta Club page, click the block <b>The first forty</b> (the large 40) and look in the panel on the right</li>
			<li>Google title and description of the home page and of a ritual: the <b>Google search</b> box at the bottom of that page's edit screen</li>
		</ul>
	</div>
	<?php
}
