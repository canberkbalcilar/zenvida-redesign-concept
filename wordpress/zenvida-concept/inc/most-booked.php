<?php
/**
 * "Most booked": one screen (Rituals → Most booked) for every short list of favourite rituals.
 *
 * The team chooses the rituals (place 1 to 6) or leaves a place on Automatic: the website then
 * takes the most popular ritual not listed yet (Ritual details → "How popular is it?"). Each
 * spot on the website that shows the list has its own "how many". The same screen holds the rest
 * of the "What" box of the home page's booking card and the ritual named on the photo of the
 * Rituals page. Nothing saved yet = every list shows exactly what it showed before this screen.
 *
 * Option zv_most: [ 'ids' => [ritual id | 0, × 6], 'n' => [place => 1–8], 'two' => [place => '1'|''],
 *                   'areas' => '1'|'', 'help' => '1'|'', 'hero' => ritual id | 'first' | 'none' ].
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'ZV_MOST_PICKS', 6 ); // places the team can fill by hand
define( 'ZV_MOST_MAX', 8 );   // most rituals one list shows

/** Where the list shows: key => [ label, how many when nothing is saved, rituals for two in automatic places ]. */
function zv_most_places() {
	return array(
		'what'  => array( 'Home page: the "What" box of the booking card', 3, false ),
		'book'  => array( 'Booking page (Rituals & Prices), on a phone', 3, false ),
		'map'   => array( 'Home page: the body map, on a computer', 4, true ),
		'phone' => array( 'Home page: "What do you need today?", on a phone', 3, true ),
	);
}

function zv_most_conf() {
	$o = get_option( 'zv_most', array() );
	$o = is_array( $o ) ? $o : array();
	$c = array(
		'ids'   => array_pad( array_slice( array_map( 'absint', array_values( (array) ( $o['ids'] ?? array() ) ) ), 0, ZV_MOST_PICKS ), ZV_MOST_PICKS, 0 ),
		'n'     => array(),
		'two'   => array(),
		'areas' => ! isset( $o['areas'] ) || '1' === (string) $o['areas'],
		'help'  => ! isset( $o['help'] ) || '1' === (string) $o['help'],
		'hero'  => (string) ( $o['hero'] ?? '' ), // '' = as set in the block (sites that never saved the screen)
	);
	foreach ( zv_most_places() as $k => $p ) {
		$c['n'][ $k ]   = isset( $o['n'][ $k ] ) ? max( 1, min( ZV_MOST_MAX, (int) $o['n'][ $k ] ) ) : null; // null = the old number of that spot
		$c['two'][ $k ] = isset( $o['two'][ $k ] ) ? '1' === (string) $o['two'][ $k ] : $p[2];
	}
	return $c;
}

/**
 * The most booked rituals of one spot, in order (rows of zv_all_rituals()).
 *
 * @param string        $place   Key of zv_most_places().
 * @param int|null      $default How many when the screen was never saved (the body map block has its own number).
 * @param callable|null $fits    Automatic places take only rituals for which this returns true.
 */
function zv_most_booked( $place = 'book', $default = null, $fits = null ) {
	$places = zv_most_places();
	$place  = isset( $places[ $place ] ) ? $place : 'book';
	$c      = zv_most_conf();
	$n      = max( 1, min( ZV_MOST_MAX, (int) ( $c['n'][ $place ] ?? ( $default ?? $places[ $place ][1] ) ) ) );
	$all    = array();
	foreach ( zv_all_rituals() as $r ) {
		$all[ $r['id'] ] = $r;
	}
	$slots = array();
	$used  = array();
	for ( $i = 0; $i < $n; $i++ ) {
		$id          = $c['ids'][ $i ] ?? 0;
		$slots[ $i ] = ( $id && isset( $all[ $id ] ) && empty( $used[ $id ] ) ) ? $all[ $id ] : null; // hidden, deleted or chosen twice = automatic
		if ( $id ) {
			$used[ $id ] = true;
		}
	}
	$auto = array_values( array_filter( $all, fn( $r ) => empty( $used[ $r['id'] ] ) && ( $c['two'][ $place ] || ! in_array( 'two', $r['flags'], true ) ) && ( ! $fits || $fits( $r ) ) ) );
	usort( $auto, fn( $x, $y ) => $y['pop'] <=> $x['pop'] ); // same popularity: the order of the Rituals list
	foreach ( $slots as $i => $s ) {
		if ( null === $s ) {
			$slots[ $i ] = array_shift( $auto );
		}
	}
	return array_values( array_filter( $slots ) );
}

/** The ritual named on the photo of the Rituals page ("Most booked"), or null for no label. $slug: the block's own field. */
function zv_most_hero( $slug ) {
	$h = zv_most_conf()['hero'];
	if ( 'none' === $h ) {
		return null;
	}
	if ( 'first' === $h ) {
		$m = zv_most_booked( 'what' );
		return $m ? get_post( $m[0]['id'] ) : null;
	}
	$p = ctype_digit( $h ) ? get_post( (int) $h ) : null;
	if ( $p && 'ritual' === $p->post_type && 'publish' === $p->post_status ) {
		return $p;
	}
	return $slug ? get_page_by_path( $slug, OBJECT, 'ritual' ) : null;
}

/** What the photo shows now, as a value of the screen's list: a ritual id, 'first' or 'none'. */
function zv_most_hero_now() {
	$h = zv_most_conf()['hero'];
	if ( in_array( $h, array( 'first', 'none' ), true ) ) {
		return $h;
	}
	if ( '' !== $h && zv_most_hero( '' ) ) {
		return $h;
	}
	global $wpdb; // never saved: read the field of the block on the Rituals page
	$slug = 'deluxe-reflexology';
	$body = (string) $wpdb->get_var( "SELECT post_content FROM {$wpdb->posts} WHERE post_type = 'page' AND post_status = 'publish' AND post_content LIKE '%wp:zv/ritual-hero%' ORDER BY ID LIMIT 1" );
	foreach ( parse_blocks( $body ) as $b ) {
		if ( 'zv/ritual-hero' === $b['blockName'] && isset( $b['attrs']['featured'] ) ) {
			$slug = (string) $b['attrs']['featured'];
		}
	}
	$p = $slug ? get_page_by_path( $slug, OBJECT, 'ritual' ) : null;
	return $p ? (string) $p->ID : 'none';
}

/* ------------------------------------------------------------------ the screen */

add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=ritual', 'Most booked', 'Most booked', 'edit_others_posts', 'zv-most', 'zv_most_screen' );
}, 20 );

function zv_most_screen() {
	$c       = zv_most_conf();
	$rituals = zv_all_rituals();
	$name    = fn( $r ) => html_entity_decode( $r['name'], ENT_QUOTES, 'UTF-8' ) . ( in_array( 'two', $r['flags'], true ) ? ' (for two)' : '' );
	$hero    = zv_most_hero_now();
	?>
	<div class="wrap zvt zvj zv-most">
		<h1>Most booked</h1>
		<p class="zvj-intro">The short lists of favourite rituals on the website. Choose the rituals and how many each list shows. Every list follows this screen.</p>
		<?php if ( isset( $_GET['saved'] ) ) : // phpcs:ignore ?>
			<div class="notice notice-success inline zvj-saved"><p><b>Saved.</b> The website now shows your changes.</p></div>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="zv_most">
			<?php wp_nonce_field( 'zv_most' ); ?>
			<section class="zvj-card">
				<h2><span class="zvj-step">1</span> Which rituals</h2>
				<p class="zvj-help">Place 1 is shown first. <b>Automatic</b> means: the website takes the most popular ritual that is not in the list yet. How popular a ritual is, you set in the ritual itself ("How popular is it?").</p>
				<?php for ( $i = 0; $i < ZV_MOST_PICKS; $i++ ) : ?>
					<label class="zv-most-row"><span>Place <?php echo (int) ( $i + 1 ); ?></span>
						<select name="ids[]">
							<option value="0">Automatic: the most popular ritual</option>
							<?php foreach ( $rituals as $r ) : ?>
								<option value="<?php echo (int) $r['id']; ?>" <?php selected( $c['ids'][ $i ], $r['id'] ); ?>><?php echo esc_html( $name( $r ) ); ?></option>
							<?php endforeach; ?>
						</select></label>
				<?php endfor; ?>
				<p class="zvj-help">A ritual chosen twice counts once. A hidden ritual is skipped.</p>
			</section>
			<section class="zvj-card">
				<h2><span class="zvj-step">2</span> Where the list shows, and how many</h2>
				<table class="zv-most-table">
					<thead><tr><th>Where</th><th>How many</th><th>Rituals for two</th><th>Shows now</th></tr></thead>
					<tbody>
					<?php foreach ( zv_most_places() as $k => $p ) :
						$now = 'map' === $k || 'phone' === $k ? zv_most_booked( $k, null, 'zv_bm_has_zones' ) : zv_most_booked( $k );
						$n   = $c['n'][ $k ] ?? ( 'map' === $k ? count( $now ) : $p[1] );
						?>
						<tr>
							<td><?php echo esc_html( $p[0] ); ?></td>
							<td><select name="n[<?php echo esc_attr( $k ); ?>]" aria-label="How many">
								<?php for ( $v = 1; $v <= ZV_MOST_MAX; $v++ ) : ?>
									<option value="<?php echo (int) $v; ?>" <?php selected( $n, $v ); ?>><?php echo (int) $v; ?></option>
								<?php endfor; ?>
							</select></td>
							<td><label><input type="checkbox" name="two[<?php echo esc_attr( $k ); ?>]" value="1" <?php checked( $c['two'][ $k ] ); ?>> allowed in automatic places</label></td>
							<td class="zv-most-now"><?php echo esc_html( implode( ' · ', array_map( $name, $now ) ) ); ?></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
				<p class="zvj-help">A ritual you chose in box 1 is always shown, also when it is for two. On the body map, an automatic place takes only rituals that have "Where it helps" filled in.</p>
			</section>
			<section class="zvj-card">
				<h2><span class="zvj-step">3</span> The "What" box on the home page</h2>
				<p class="zvj-help">The first list of the booking card. It always starts with the most booked rituals from above.</p>
				<p><label><input type="checkbox" name="areas" value="1" <?php checked( $c['areas'] ); ?>> Then list the areas ("Browse by area")</label></p>
				<p><label><input type="checkbox" name="help" value="1" <?php checked( $c['help'] ); ?>> End with "Help me choose" (opens the short quiz)</label></p>
			</section>
			<section class="zvj-card">
				<h2><span class="zvj-step">4</span> The photo at the top of the Rituals page</h2>
				<p class="zvj-help">A small label on the photo says "Most booked" with one ritual, its price and a Book link.</p>
				<label class="zv-most-row"><span>Ritual</span>
					<select name="hero">
						<option value="first" <?php selected( $hero, 'first' ); ?>>Place 1 of the list above</option>
						<?php foreach ( $rituals as $r ) : ?>
							<option value="<?php echo (int) $r['id']; ?>" <?php selected( $hero, (string) $r['id'] ); ?>><?php echo esc_html( $name( $r ) ); ?></option>
						<?php endforeach; ?>
						<option value="none" <?php selected( $hero, 'none' ); ?>>Show no label</option>
					</select></label>
			</section>
			<p><button type="submit" class="button button-primary button-hero">Save changes</button></p>
		</form>
	</div>
	<?php
}

add_action( 'admin_post_zv_most', function () {
	check_admin_referer( 'zv_most' );
	if ( ! current_user_can( 'edit_others_posts' ) ) {
		wp_die( 'Not allowed.', 403 );
	}
	$in  = wp_unslash( $_POST );
	$ids = array();
	foreach ( array_slice( array_values( (array) ( $in['ids'] ?? array() ) ), 0, ZV_MOST_PICKS ) as $id ) {
		$id    = absint( $id );
		$ok    = $id && 'ritual' === get_post_type( $id ) && ! in_array( $id, $ids, true );
		$ids[] = $ok ? $id : 0;
	}
	$out = array( 'ids' => array_pad( $ids, ZV_MOST_PICKS, 0 ), 'n' => array(), 'two' => array(), 'areas' => empty( $in['areas'] ) ? '' : '1', 'help' => empty( $in['help'] ) ? '' : '1' );
	foreach ( zv_most_places() as $k => $p ) {
		$out['n'][ $k ]   = max( 1, min( ZV_MOST_MAX, absint( $in['n'][ $k ] ?? $p[1] ) ) );
		$out['two'][ $k ] = empty( $in['two'][ $k ] ) ? '' : '1';
	}
	$hero        = (string) ( $in['hero'] ?? 'first' );
	$out['hero'] = in_array( $hero, array( 'first', 'none' ), true ) ? $hero : ( 'ritual' === get_post_type( absint( $hero ) ) ? (string) absint( $hero ) : 'first' );
	update_option( 'zv_most', $out ); // the page cache is cleared by zv_cache_forget()
	wp_safe_redirect( admin_url( 'edit.php?post_type=ritual&page=zv-most&saved=1' ) );
	exit;
} );
