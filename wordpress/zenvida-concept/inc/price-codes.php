<?php
/**
 * Prices inside texts.
 *
 * A text can hold a price code where a price would be typed. The website shows the current
 * price there, so the text never goes out of date when a price changes:
 *
 *   {price swedish-massage 60}   Swedish Massage, 60 minutes
 *   {price swedish-massage}      the lowest price of Swedish Massage ("from €70")
 *   {price-from massage}         the lowest price in the category Massage
 *   {price-from}                 the lowest price of all rituals
 *
 * Codes work in every text of the site: page texts, ritual intros and highlights, the promo
 * bar, Google titles and descriptions. A code that matches no price shows nothing
 * (Rituals → Change prices lists such codes).
 *
 * Spanish: TranslatePress looks a text up word for word, so a text with a new price would lose
 * its translation. zv_price_tr() finds the same text with other numbers and moves the numbers
 * ("60 minutes for €70" => "60 minutos por 70 €" gives "60 minutes for €90" => "60 minutos por 90 €").
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// A ritual's address is needed, so the theme's own "{price}" in button texts is not a code.
const ZV_PRICE_CODE = '/\{price(?:(-from)(?:(?:\s|&nbsp;|\xC2\xA0)+([a-z0-9][a-z0-9-]*))?|(?:\s|&nbsp;|\xC2\xA0)+([a-z0-9][a-z0-9-]*)(?:(?:\s|&nbsp;|\xC2\xA0)+(\d{1,3}))?)\s*\}/i';

/* ------------------------------------------------------------------ the prices */

/** Prices by ritual and minutes, the lowest price per category and of all (hidden rituals don't count there). */
function zv_price_codes_table() {
	static $t = null;
	if ( null === $t || ! empty( $GLOBALS['zv_price_codes_stale'] ) ) {
		unset( $GLOBALS['zv_price_codes_stale'] );
		$t = array( 'r' => array(), 'name' => array(), 'a' => array(), 'all' => null );
		foreach ( get_posts( array( 'post_type' => 'ritual', 'numberposts' => -1, 'orderby' => 'menu_order', 'order' => 'ASC' ) ) as $p ) {
			$prices = array();
			foreach ( zv_parse_options( get_post_meta( $p->ID, 'zv_options', true ) ) as $o ) {
				if ( null !== $o[1] ) {
					$prices[ (int) $o[0] ] = (int) $o[1];
				}
			}
			$t['r'][ $p->post_name ]    = $prices;
			$t['name'][ $p->post_name ] = html_entity_decode( get_the_title( $p ), ENT_QUOTES, 'UTF-8' );
			if ( ! $prices || get_post_meta( $p->ID, 'zv_hidden', true ) ) {
				continue;
			}
			$low      = min( $prices );
			$t['all'] = null === $t['all'] ? $low : min( $t['all'], $low );
			$terms    = get_the_terms( $p, 'area' );
			foreach ( is_array( $terms ) ? $terms : array() as $term ) {
				$t['a'][ $term->slug ] = min( $t['a'][ $term->slug ] ?? $low, $low );
			}
		}
	}
	return $t;
}
foreach ( array( 'updated_post_meta', 'added_post_meta', 'deleted_post_meta' ) as $zv_h ) {
	add_action( $zv_h, function ( $mid, $post_id, $key ) {
		if ( in_array( $key, array( 'zv_options', 'zv_hidden' ), true ) ) {
			$GLOBALS['zv_price_codes_stale'] = true;
		}
	}, 10, 3 );
}
unset( $zv_h );
add_action( 'save_post_ritual', function () {
	$GLOBALS['zv_price_codes_stale'] = true;
} );

/** The price one code stands for (a match of ZV_PRICE_CODE), or null. */
function zv_price_code_value( $m ) {
	$t = zv_price_codes_table();
	if ( ! empty( $m[1] ) ) {
		$area = strtolower( (string) ( $m[2] ?? '' ) );
		return '' === $area ? $t['all'] : ( $t['a'][ $area ] ?? null );
	}
	$slug = strtolower( (string) ( $m[3] ?? '' ) );
	$min  = (int) ( $m[4] ?? 0 );
	if ( '' !== $slug && ! isset( $t['r'][ $slug ] ) ) { // the ritual's address was changed: its earlier one still works
		static $old = array();
		if ( ! isset( $old[ $slug ] ) ) {
			$ids          = get_posts( array( 'post_type' => 'ritual', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_wp_old_slug', 'meta_value' => $slug ) );
			$old[ $slug ] = $ids ? (string) get_post_field( 'post_name', $ids[0] ) : '';
		}
		$slug = $old[ $slug ];
	}
	$p = $t['r'][ $slug ] ?? array();
	if ( ! $p ) {
		return null;
	}
	return $min ? ( $p[ $min ] ?? null ) : min( $p );
}

/** True when the code matches a price on this site. */
function zv_price_code_ok( $code ) {
	return (bool) preg_match( ZV_PRICE_CODE, (string) $code, $m ) && null !== zv_price_code_value( $m );
}

/** A text with its price codes filled in. */
function zv_prices_fill( $text ) {
	if ( ! is_string( $text ) || false === stripos( $text, '{price' ) ) {
		return $text;
	}
	$out = preg_replace_callback( ZV_PRICE_CODE, function ( $m ) {
		$v = zv_price_code_value( $m );
		return null === $v ? '' : '€' . $v;
	}, $text );
	return null === $out ? $text : $out;
}

/**
 * The codes of this site: code => [ ritual or category name, what it stands for, price ].
 * A ritual with one duration is listed by its short code only; $all adds the longer one.
 */
function zv_price_codes_list( $all = false ) {
	$t   = zv_price_codes_table();
	$out = array();
	foreach ( $t['r'] as $slug => $prices ) {
		if ( ! $prices ) {
			continue;
		}
		$one = 1 === count( $prices );
		foreach ( $prices as $min => $price ) {
			if ( ! $one || $all ) {
				$out[ '{price ' . $slug . ' ' . $min . '}' ] = array( $t['name'][ $slug ], $min . ' min', $price );
			}
		}
		$out[ '{price ' . $slug . '}' ] = array( $t['name'][ $slug ], $one ? array_key_first( $prices ) . ' min' : 'lowest price', min( $prices ) );
	}
	foreach ( $t['a'] as $slug => $price ) {
		$term = get_term_by( 'slug', $slug, 'area' );
		$out[ '{price-from ' . $slug . '}' ] = array( 'Category: ' . ( $term ? $term->name : $slug ), 'lowest price', $price );
	}
	if ( null !== $t['all'] ) {
		$out['{price-from}'] = array( 'All rituals', 'lowest price', $t['all'] );
	}
	return $out;
}

/** Changes when any price changes (the Translations screen reads the pages again). */
function zv_prices_stamp() {
	return md5( (string) wp_json_encode( zv_price_codes_table()['r'] ) );
}

/**
 * A text that was typed again with its prices as numbers: the codes of the earlier text are
 * put back where their price stands, so the text keeps following the prices.
 */
function zv_prices_keep( $old, $new ) {
	if ( ! is_string( $new ) || ! preg_match_all( ZV_PRICE_CODE, (string) $old, $m ) ) {
		return $new;
	}
	$shown = array();
	foreach ( array_unique( $m[0] ) as $code ) {
		$shown[ zv_prices_fill( $code ) ][] = $code;
	}
	foreach ( $shown as $price => $codes ) {
		$re = '/' . preg_quote( $price, '/' ) . '(?![.,]?\d)/';
		if ( '' !== $price && 1 === count( $codes ) && 1 === preg_match_all( $re, $new ) ) {
			$new = preg_replace( $re, $codes[0], $new, 1 );
		}
	}
	return $new;
}

/* ------------------------------------------------------------------ on the website */

// The whole page, before TranslatePress reads it (its own buffer starts earlier, so it runs after this one).
add_filter( 'template_include', function ( $template ) {
	ob_start( fn( $html ) => zv_prices_fill( $html ) );
	$GLOBALS['zv_price_tr_on'] = true;
	return $template;
}, 9999 );

// Places that cut or pass on a text before the page is ready: excerpts, feeds, the editor's block previews.
add_filter( 'the_content', 'zv_prices_fill', 1 );
add_filter( 'get_the_excerpt', 'zv_prices_fill', 1 );
add_filter( 'the_content_feed', 'zv_prices_fill' );
add_filter( 'the_excerpt_rss', 'zv_prices_fill' );
add_filter( 'render_block', 'zv_prices_fill' );

/* ------------------------------------------------------------------ Spanish */

/**
 * Spanish for a text that has no translation of its own but only differs in its numbers from
 * one that has. The result is saved in the dictionary, so it is found directly next time and
 * can be edited under Translations. Null when there is nothing to go by.
 */
function zv_price_tr( $text ) {
	static $done = array();
	if ( ! is_string( $text ) || false === strpos( $text, '€' ) || false !== strpos( $text, '<' ) || ! zv_trp() || ! function_exists( 'zv_tx_by_numbers' ) ) {
		return null;
	}
	$key = md5( $text );
	if ( array_key_exists( $key, $done ) ) {
		return $done[ $key ];
	}
	$miss = get_transient( 'zv_price_tr_miss' );
	$miss = is_array( $miss ) ? $miss : array();
	if ( isset( $miss[ $key ] ) ) {
		return $done[ $key ] = null;
	}
	$es = zv_tx_by_numbers( zv_tx_plain( $text ) );
	if ( null === $es || '' === $es ) {
		$miss[ $key ] = 1; // asked again in an hour: the text may have been translated by then
		set_transient( 'zv_price_tr_miss', array_slice( $miss, -400, null, true ), HOUR_IN_SECONDS );
		return $done[ $key ] = null;
	}
	$write = array();
	foreach ( zv_tx_insert( array( $text ) ) as $id ) {
		$write[ $id ] = htmlspecialchars( $es, ENT_NOQUOTES, 'UTF-8' );
	}
	zv_tx_write( $write );
	return $done[ $key ] = $es;
}

// TranslatePress, while it translates a page: texts it has no Spanish for.
add_filter( 'trp_get_existing_translations', function ( $dictionary, $query, $strings, $language = '' ) {
	if ( ! is_array( $dictionary ) || empty( $GLOBALS['zv_price_tr_on'] ) || ZV_ES !== $language ) {
		return $dictionary;
	}
	foreach ( (array) $strings as $s ) {
		if ( ! is_string( $s ) || isset( $dictionary[ $s ] ) || false === strpos( $s, '€' ) ) {
			continue;
		}
		$es = zv_price_tr( $s );
		if ( null !== $es ) {
			$dictionary[ $s ] = (object) array( 'original' => $s, 'translated' => htmlspecialchars( $es, ENT_NOQUOTES, 'UTF-8' ), 'status' => '2' );
		}
	}
	return $dictionary;
}, 10, 4 );

/* ------------------------------------------------------------------ typed prices become codes, once */

/** "€70" => its code, for the amounts in $map (amount => code). A code that matches no price here is skipped. */
function zv_price_codes_swap( $text, $map ) {
	if ( ! is_string( $text ) || false === strpos( $text, '€' ) ) {
		return $text;
	}
	foreach ( (array) $map as $amount => $code ) {
		if ( zv_price_code_ok( $code ) ) {
			$text = preg_replace( '/€' . preg_quote( (string) $amount, '/' ) . '(?![.,]?\d)/', $code, $text ) ?? $text;
		}
	}
	return $text;
}

/**
 * Change attributes of every block of one kind in a saved page text. $fn gets the block's
 * attributes and returns the ones to change. Everything else stays exactly as it was saved.
 */
function zv_price_codes_blocks( $content, $name, $fn ) {
	if ( ! is_string( $content ) || false === strpos( $content, '<!-- wp:' . $name . ' ' ) ) {
		return $content;
	}
	$out = preg_replace_callback( '~<!-- wp:' . preg_quote( $name, '~' ) . ' (\{.*?\}) (/?)-->~s', function ( $m ) use ( $name, $fn ) {
		$attrs = json_decode( $m[1], true );
		if ( ! is_array( $attrs ) ) {
			return $m[0];
		}
		$json = $m[1];
		foreach ( (array) $fn( $attrs ) as $k => $new ) {
			if ( ! isset( $attrs[ $k ] ) || ! is_string( $attrs[ $k ] ) || ! is_string( $new ) || $new === $attrs[ $k ] ) {
				continue;
			}
			$old_s = substr( serialize_block_attributes( array( $k => $attrs[ $k ] ) ), 1, -1 ); // "key":"value" as saved
			$new_s = substr( serialize_block_attributes( array( $k => $new ) ), 1, -1 );
			$at    = strpos( $json, $old_s );
			if ( false !== $at ) {
				$json = substr_replace( $json, $new_s, $at, strlen( $old_s ) );
			}
		}
		return '<!-- wp:' . $name . ' ' . $json . ' ' . $m[2] . '-->';
	}, $content );
	return null === $out ? $content : $out;
}

/** The prices we wrote into the starter texts (inc/data/price-codes.json) become codes. */
function zv_price_codes_convert( $d ) {
	global $wpdb;
	$blocks = array(); // ritual id => block name => attribute => amount => code
	foreach ( (array) ( $d['rituals'] ?? array() ) as $slug => $r ) {
		$post = get_page_by_path( $slug, OBJECT, 'ritual' );
		if ( ! $post ) {
			continue;
		}
		foreach ( (array) ( $r['meta'] ?? array() ) as $key => $map ) {
			$v = get_post_meta( $post->ID, $key, true );
			$n = zv_price_codes_swap( $v, $map );
			if ( $n !== $v ) {
				update_post_meta( $post->ID, $key, wp_slash( $n ) );
			}
		}
		$blocks[ $post->ID ] = (array) ( $r['blocks'] ?? array() );
	}
	// A box that points to a ritual and shows its price ("See Thai Andaluz · €135").
	$callout = function ( $a ) {
		if ( ! preg_match( '/^€(\d+)$/', trim( (string) ( $a['price'] ?? '' ) ), $m ) ) {
			return array();
		}
		$slug   = basename( (string) wp_parse_url( (string) ( $a['linkUrl'] ?? '' ), PHP_URL_PATH ) );
		$prices = zv_price_codes_table()['r'][ $slug ] ?? array();
		$min    = array_search( (int) $m[1], $prices, true );
		if ( false === $min ) {
			return array();
		}
		return array( 'price' => (int) $m[1] === min( $prices ) ? '{price ' . $slug . '}' : '{price ' . $slug . ' ' . $min . '}' );
	};
	$pairs = array_values( array_filter( (array) ( $d['text'] ?? array() ), fn( $p ) => preg_match_all( ZV_PRICE_CODE, $p[1], $m ) && ! array_filter( $m[0], fn( $c ) => ! zv_price_code_ok( $c ) ) ) );
	$ids   = get_posts( array( 'post_type' => array( 'page', 'post', 'ritual', 'zv_event', 'zv_popup', 'wp_block' ), 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ) );
	foreach ( $ids as $id ) {
		$p = get_post( $id );
		$c = $p->post_content;
		if ( false === strpos( $c, '€' ) ) {
			continue;
		}
		foreach ( $blocks[ $id ] ?? array() as $name => $keys ) {
			$c = zv_price_codes_blocks( $c, $name, function ( $a ) use ( $keys ) {
				$out = array();
				foreach ( (array) $keys as $k => $map ) {
					if ( isset( $a[ $k ] ) && is_string( $a[ $k ] ) ) {
						$out[ $k ] = zv_price_codes_swap( $a[ $k ], $map );
					}
				}
				return $out;
			} );
		}
		$c = zv_price_codes_blocks( $c, 'zv/callout', $callout );
		$c = zv_price_replace( $c, $pairs );
		if ( $c !== $p->post_content ) { // straight to the table: "last edited" stays as it was
			$wpdb->update( $wpdb->posts, array( 'post_content' => $c ), array( 'ID' => $id ) );
			clean_post_cache( $id );
		}
	}
	foreach ( (array) ( $d['areas'] ?? array() ) as $slug => $keys ) {
		$term = get_term_by( 'slug', $slug, 'area' );
		foreach ( $term ? (array) $keys : array() as $key => $map ) {
			$v = get_term_meta( $term->term_id, $key, true );
			$n = zv_price_codes_swap( $v, $map );
			if ( $n !== $v ) {
				update_term_meta( $term->term_id, $key, wp_slash( $n ) );
			}
		}
	}
	$opts = get_option( 'zv_settings', array() );
	if ( is_array( $opts ) ) {
		$new = $opts;
		foreach ( (array) ( $d['settings'] ?? array() ) as $key => $map ) {
			if ( isset( $new[ $key ] ) ) {
				$new[ $key ] = zv_price_codes_swap( $new[ $key ], $map );
			}
		}
		if ( $new !== $opts ) {
			update_option( 'zv_settings', $new );
		}
	}
}

add_action( 'init', function () {
	$f = __DIR__ . '/data/price-codes.json';
	if ( wp_installing() || ! get_option( 'zv_seeded' ) || ! file_exists( $f ) ) {
		return;
	}
	$d = json_decode( (string) file_get_contents( $f ), true ); // phpcs:ignore
	if ( ! is_array( $d ) || (string) get_option( 'zv_price_codes_v' ) === (string) ( $d['version'] ?? '' ) ) {
		return;
	}
	update_option( 'zv_price_codes_v', (string) ( $d['version'] ?? '' ), false );
	zv_price_codes_convert( $d );
}, 36 );

/* ------------------------------------------------------------------ wp-admin */

/** Every code used in a text of the site: [ code, where, edit link ]. */
function zv_price_codes_used() {
	global $wpdb;
	$out  = array();
	$find = function ( $text, $where, $link ) use ( &$out ) {
		if ( is_string( $text ) && preg_match_all( ZV_PRICE_CODE, $text, $m ) ) {
			foreach ( $m[0] as $code ) {
				$out[] = array( $code, $where, $link );
			}
		}
	};
	$like = '%' . $wpdb->esc_like( '{price' ) . '%';
	$name = fn( $id ) => html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' );
	foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT ID, post_content, post_excerpt FROM {$wpdb->posts} WHERE post_status IN ('publish','draft','pending','future','private') AND post_type IN ('page','post','ritual','zv_event','zv_popup','wp_block') AND ( post_content LIKE %s OR post_excerpt LIKE %s )", $like, $like ) ) as $p ) { // phpcs:ignore
		$find( $p->post_content . ' ' . $p->post_excerpt, $name( $p->ID ), get_edit_post_link( $p->ID, 'raw' ) );
	}
	foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT m.post_id, m.meta_value FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE p.post_status IN ('publish','draft','pending','future','private') AND p.post_type <> 'revision' AND m.meta_value LIKE %s", $like ) ) as $r ) { // phpcs:ignore
		$find( $r->meta_value, $name( $r->post_id ), get_edit_post_link( $r->post_id, 'raw' ) );
	}
	foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT term_id, meta_value FROM {$wpdb->termmeta} WHERE meta_value LIKE %s", $like ) ) as $r ) { // phpcs:ignore
		$term = get_term( (int) $r->term_id );
		if ( $term && ! is_wp_error( $term ) ) {
			$find( $r->meta_value, 'Category: ' . $term->name, get_edit_term_link( $term, $term->taxonomy ) );
		}
	}
	foreach ( (array) get_option( 'zv_settings', array() ) as $v ) {
		$find( $v, 'Site settings', admin_url( 'admin.php?page=zv-settings' ) );
	}
	foreach ( zv_promos() as $p ) {
		$find( $p['title'] . ' ' . $p['text'] . ' ' . $p['btn'], 'Promo bar: ' . $p['name'], admin_url( 'admin.php?page=zv-promos&edit=' . $p['id'] ) );
	}
	return $out;
}

/** Rituals → Change prices: what price codes are, which are in use, the list to copy from. */
function zv_price_codes_box() {
	$used = zv_price_codes_used();
	$bad  = array();
	foreach ( $used as $u ) {
		if ( ! zv_price_code_ok( $u[0] ) ) {
			$bad[ $u[0] . '|' . $u[1] ] = $u;
		}
	}
	$n = count( $used );
	echo '<div class="postbox zv-pc-sync"><div class="inside"><h3>Prices inside texts</h3>';
	echo '<p>A text can hold a <b>price code</b> where you would type a price, for example <code>60 minutes for {price swedish-massage 60}</code>. The website shows the current price there, also in Google titles and descriptions and in Spanish, so the text is still right after a price change. A price typed as a number (€70) stays as you typed it.</p>';
	echo '<p><b>' . (int) $n . '</b> price code' . ( 1 === $n ? ' is' : 's are' ) . ' in use in the texts of the site.</p>';
	if ( $bad ) {
		echo '<p class="zv-pc-bad"><b>These codes match no price, so nothing is shown in their place.</b> Check the spelling, or whether the ritual still has that duration:</p><ul class="ul-disc">';
		foreach ( $bad as $u ) {
			echo '<li><code>' . esc_html( $u[0] ) . '</code> in ' . ( $u[2] ? '<a href="' . esc_url( $u[2] ) . '">' . esc_html( $u[1] ) . '</a>' : esc_html( $u[1] ) ) . '</li>';
		}
		echo '</ul>';
	}
	echo '<details class="zv-pc-codes"><summary>Show all codes</summary><p class="description">Copy a code and paste it into a text, with the curly brackets.</p><table class="widefat striped"><thead><tr><th>Ritual</th><th>Price of</th><th>Code</th><th>Shows now</th></tr></thead><tbody>';
	foreach ( zv_price_codes_list() as $code => $c ) {
		echo '<tr><td>' . esc_html( $c[0] ) . '</td><td>' . esc_html( $c[1] ) . '</td><td><code>' . esc_html( $code ) . '</code></td><td>€' . (int) $c[2] . '</td></tr>';
	}
	echo '</tbody></table></details></div></div>';
}

// The ritual form: this ritual's own codes, under its prices.
add_action( 'zv_ritual_price_codes', function ( $post ) {
	$prices = zv_price_codes_table()['r'][ $post->post_name ] ?? array();
	if ( ! $prices || 'publish' !== $post->post_status ) {
		return;
	}
	$codes = array();
	foreach ( $prices as $min => $price ) {
		$codes[] = '<code>{price ' . esc_html( $post->post_name ) . ( count( $prices ) > 1 ? ' ' . (int) $min : '' ) . '}</code> shows €' . (int) $price;
	}
	if ( count( $prices ) > 1 ) {
		$codes[] = '<code>{price ' . esc_html( $post->post_name ) . '}</code> shows the lowest price';
	}
	echo '<p class="description zv-bs-note"><b>In a text, write a price code instead of the number</b>, and the text follows the price: ' . implode( ' · ', $codes ) . '. <a href="' . esc_url( admin_url( 'edit.php?post_type=ritual&page=zv-prices' ) ) . '">All codes</a></p>'; // phpcs:ignore
} );
