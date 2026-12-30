<?php
/**
 * Promo bars: the bar above the header, and the list the team keeps of them
 * (Site settings → Promo bar).
 *
 * - Every promotion is kept: last Christmas, next Easter, the everyday bar. Nothing is typed twice.
 * - A bar is on the website while it is switched on and today is between its first and last day
 *   (both optional). When two fit, the one that started last wins, so "Christmas, 1 to 31 December"
 *   goes in front of an everyday bar without dates and hands back by itself.
 * - Switching on a bar whose last day has passed moves its days to the next year they fit.
 * - Each bar has its own bar colour and text colour: the three brand colours, any colour from the
 *   picker (with its opacity), and for the bar also a gradient.
 * - The days are checked again in the browser, so a page kept by a cache changes on time too.
 *
 * Stored in the option zv_promos (a list). Before 1.42.0 there was one bar in Site settings:
 * it becomes the first bar of the list, once.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const ZV_PROMO_CAP = 'edit_theme_options';
const ZV_PROMO_BG  = '#191919';
const ZV_PROMO_FG  = '#FFFEF8';

/** The brand colours (Assets & Guidelines → colour palette). */
function zv_promo_palette() {
	return array( '#191919' => 'Black', '#FFFEF8' => 'Ivory', '#E8E4DA' => 'Narvik' );
}

/** A colour from the picker: #RGB, #RRGGBB or #RRGGBBAA (the last two digits are the opacity). '' when it is not one. */
function zv_promo_colour( $v ) {
	$v = strtoupper( trim( (string) $v ) );
	if ( preg_match( '/^#([0-9A-F])([0-9A-F])([0-9A-F])$/', $v, $m ) ) {
		$v = '#' . $m[1] . $m[1] . $m[2] . $m[2] . $m[3] . $m[3];
	}
	if ( ! preg_match( '/^#[0-9A-F]{6}([0-9A-F]{2})?$/', $v ) ) {
		return '';
	}
	return 'FF' === substr( $v, 7 ) ? substr( $v, 0, 7 ) : $v;
}

/**
 * A gradient as the picker writes it: linear-gradient(135deg,rgb(25,25,25) 0%,#8a1f2b 100%) or
 * radial-gradient(…). It goes into a style attribute, so only what a gradient needs gets through:
 * numbers, colours and a short list of words. '' for anything else.
 */
function zv_promo_gradient( $v ) {
	$v = strtolower( trim( preg_replace( '/\s+/', ' ', (string) $v ) ) );
	if ( strlen( $v ) > 600 || ! preg_match( '/^(linear|radial)-gradient\([a-z0-9#%.,() -]+\)$/', $v ) ) {
		return '';
	}
	preg_match_all( '/[a-z]+/', preg_replace( '/#[0-9a-f]{3,8}\b/', '', $v ), $m );
	if ( array_diff( $m[0], array( 'linear', 'radial', 'gradient', 'rgb', 'rgba', 'deg', 'at', 'to', 'circle', 'ellipse', 'center', 'top', 'bottom', 'left', 'right' ) ) ) {
		return '';
	}
	$depth = 0;
	$last  = strlen( $v ) - 1;
	for ( $i = 0; $i <= $last; $i++ ) {
		$depth += '(' === $v[ $i ] ? 1 : ( ')' === $v[ $i ] ? -1 : 0 );
		if ( $depth > 2 || $depth < 0 || ( 0 === $depth && ')' === $v[ $i ] && $i < $last ) ) {
			return '';
		}
	}
	return 0 === $depth && zv_promo_colours( $v ) ? $v : '';
}

/** One colour as array( r, g, b, opacity 0 to 1 ), or null. Reads #hex and rgb()/rgba(). */
function zv_promo_rgba( $c ) {
	$c = trim( (string) $c );
	if ( preg_match( '/^#([0-9a-f]{3}|[0-9a-f]{6}|[0-9a-f]{8})$/i', $c, $m ) ) {
		$h = 3 === strlen( $m[1] ) ? $m[1][0] . $m[1][0] . $m[1][1] . $m[1][1] . $m[1][2] . $m[1][2] : $m[1];
		return array( hexdec( substr( $h, 0, 2 ) ), hexdec( substr( $h, 2, 2 ) ), hexdec( substr( $h, 4, 2 ) ), 8 === strlen( $h ) ? hexdec( substr( $h, 6, 2 ) ) / 255 : 1.0 );
	}
	if ( preg_match( '/^rgba?\(([^)]+)\)$/i', $c, $m ) ) {
		$n = preg_split( '/[\s,\/]+/', trim( $m[1] ), -1, PREG_SPLIT_NO_EMPTY );
		if ( count( $n ) >= 3 ) {
			$num = fn( $x, $full ) => '%' === substr( $x, -1 ) ? (float) $x / 100 * $full : (float) $x;
			return array( min( 255, $num( $n[0], 255 ) ), min( 255, $num( $n[1], 255 ) ), min( 255, $num( $n[2], 255 ) ), isset( $n[3] ) ? max( 0, min( 1, $num( $n[3], 1 ) ) ) : 1.0 );
		}
	}
	return null;
}

/** Every colour in a bar colour: the one colour, or each stop of a gradient. */
function zv_promo_colours( $v ) {
	preg_match_all( '/#[0-9a-f]{3,8}\b|rgba?\([^)]*\)/i', (string) $v, $m );
	return array_values( array_filter( array_map( 'zv_promo_rgba', $m[0] ) ) );
}

function zv_promo_clean( $p ) {
	$p   = is_array( $p ) ? $p : array();
	$day = fn( $k ) => preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) ( $p[ $k ] ?? '' ) ) ? (string) $p[ $k ] : '';
	$out = array(
		'id'    => preg_replace( '/[^a-z0-9]/', '', (string) ( $p['id'] ?? '' ) ) ?: strtolower( wp_generate_password( 8, false ) ),
		'name'  => sanitize_text_field( (string) ( $p['name'] ?? '' ) ),
		'title' => sanitize_text_field( (string) ( $p['title'] ?? '' ) ),
		'text'  => sanitize_text_field( (string) ( $p['text'] ?? '' ) ),
		'start' => $day( 'start' ),
		'end'   => $day( 'end' ),
		'btn'   => sanitize_text_field( (string) ( $p['btn'] ?? '' ) ),
		'url'   => esc_url_raw( trim( (string) ( $p['url'] ?? '' ) ) ),
		'bg'    => zv_promo_gradient( $p['bg'] ?? '' ) ?: ( zv_promo_colour( $p['bg'] ?? '' ) ?: ZV_PROMO_BG ),
		'fg'    => zv_promo_colour( $p['fg'] ?? '' ) ?: ZV_PROMO_FG,
		'on'    => empty( $p['on'] ) ? '' : '1',
	);
	if ( '' !== $out['start'] && '' !== $out['end'] && $out['start'] > $out['end'] ) { // typed the wrong way round
		list( $out['start'], $out['end'] ) = array( $out['end'], $out['start'] );
	}
	if ( '' === $out['name'] ) {
		$out['name'] = '' !== $out['title'] ? $out['title'] : ( wp_trim_words( $out['text'], 6, '…' ) ?: 'Promo bar' );
	}
	return $out;
}

/** Every saved bar. */
function zv_promos() {
	$all = get_option( 'zv_promos', null );
	if ( ! is_array( $all ) ) {
		// First run: the one bar of Site settings (before 1.42.0) becomes the first bar of the list.
		$o   = (array) get_option( 'zv_settings', array() );
		$all = array();
		if ( '' !== trim( (string) ( $o['promo_title'] ?? '' ) ) || '' !== trim( (string) ( $o['promo_text'] ?? '' ) ) ) {
			$all[] = zv_promo_clean( array(
				'title' => $o['promo_title'] ?? '',
				'text'  => $o['promo_text'] ?? '',
				'end'   => $o['promo_end'] ?? '',
				'btn'   => $o['promo_link_label'] ?? '',
				'url'   => $o['promo_link_url'] ?? '',
				'on'    => '1' === (string) ( $o['promo_show'] ?? '' ) ? '1' : '',
			) );
		}
		if ( did_action( 'init' ) ) {
			update_option( 'zv_promos', $all );
		}
	}
	return array_values( array_filter( array_map( 'zv_promo_clean', $all ) ) );
}

function zv_promos_save( array $all ) {
	update_option( 'zv_promos', array_values( array_map( 'zv_promo_clean', $all ) ) ); // the page cache is cleared by zv_cache_forget()
}

function zv_promo_find( $id ) {
	foreach ( zv_promos() as $p ) {
		if ( $p['id'] === (string) $id ) {
			return $p;
		}
	}
	return null;
}

function zv_promo_today() {
	return wp_date( 'Y-m-d' );
}

/** off · empty (no title and no text) · ended · soon (first day not reached) · live (its days fit today). */
function zv_promo_state( $p, $day = '' ) {
	$day = $day ?: zv_promo_today();
	if ( '' === $p['title'] && '' === $p['text'] ) {
		return 'empty';
	}
	if ( '' !== $p['end'] && $p['end'] < $day ) {
		return 'ended';
	}
	if ( '' === $p['on'] ) {
		return 'off';
	}
	return '' !== $p['start'] && $p['start'] > $day ? 'soon' : 'live';
}

/** Bars in the order they win: the one that started last first, then the one that ends first. */
function zv_promos_ranked( array $all ) {
	foreach ( $all as $i => $p ) {
		$all[ $i ]['_i'] = $i;
	}
	usort( $all, function ( $a, $b ) {
		return strcmp( $b['start'], $a['start'] ) ?: strcmp( $a['end'] ?: '9999-99-99', $b['end'] ?: '9999-99-99' ) ?: ( $a['_i'] <=> $b['_i'] );
	} );
	return $all;
}

/** The bar on the website today, or null. */
function zv_promo_now() {
	foreach ( zv_promos_ranked( zv_promos() ) as $p ) {
		if ( 'live' === zv_promo_state( $p ) ) {
			return $p;
		}
	}
	return null;
}

/**
 * How well the text reads on the bar: WCAG contrast, 1 (the same) to 21 (black on white).
 * A see-through colour is mixed with what is behind it (the page behind the bar, the bar behind
 * the text). For a gradient this is its weakest stop.
 */
function zv_promo_contrast( $bg, $fg ) {
	$over = fn( $c, $b ) => array( $c[0] * $c[3] + $b[0] * ( 1 - $c[3] ), $c[1] * $c[3] + $b[1] * ( 1 - $c[3] ), $c[2] * $c[3] + $b[2] * ( 1 - $c[3] ) );
	$lum  = function ( $c ) {
		$l = 0;
		foreach ( array( 0.2126, 0.7152, 0.0722 ) as $i => $w ) {
			$x  = $c[ $i ] / 255;
			$l += $w * ( $x <= 0.03928 ? $x / 12.92 : pow( ( $x + 0.055 ) / 1.055, 2.4 ) );
		}
		return $l;
	};
	$text  = zv_promo_rgba( $fg ) ?: array( 255, 254, 248, 1.0 );
	$worst = 21;
	foreach ( zv_promo_colours( $bg ) ?: array( array( 25, 25, 25, 1.0 ) ) as $stop ) {
		$b     = $over( $stop, array( 255, 254, 248 ) ); // the page is ivory
		$x     = $lum( $b );
		$y     = $lum( $over( $text, $b ) );
		$worst = min( $worst, ( max( $x, $y ) + 0.05 ) / ( min( $x, $y ) + 0.05 ) );
	}
	return $worst;
}

/** The bar's own colours as CSS variables; nothing for the standard black bar, which keeps its look. */
function zv_promo_style( $p ) {
	if ( ZV_PROMO_BG === $p['bg'] && ZV_PROMO_FG === $p['fg'] ) {
		return '';
	}
	return '--promo-bg:' . $p['bg'] . ';--promo-fg:' . $p['fg'] . ';--promo-hi:' . $p['fg'] . ';--promo-x:' . $p['fg'];
}

/** One bar as HTML. "Holiday Prices · Same massage, now for less. · Until 31 December  See rituals and prices →" */
function zv_promo_html( $p, $hidden = false ) {
	$title = $p['title'];
	$text  = $p['text'];
	$end   = $p['end'];
	$sep   = '<span class="promo-sep" aria-hidden="true">·</span>';
	$until = '' !== $end ? zv_seasonal_until( $end ) : '';
	$url   = $p['url'] ?: zv_rituals_url();
	$rich  = '' !== $title || '' !== $until; // bold title, "Until …" and the separators
	$html  = '' !== $title ? '<b>' . zv_e( $title ) . '</b>' : '';
	if ( '' !== $text ) {
		// With a title, phones keep the title and drop the text (assets/css/zenvida.css).
		$html .= '' !== $title ? ' <span class="promo-text">' . $sep . ' <span>' . zv_e( $text ) . '</span></span>' : ( $rich ? '<span>' . zv_e( $text ) . '</span>' : zv_e( $text ) );
	}
	if ( '' !== $until ) {
		$html .= ' ' . $sep . ' <span class="promo-until" data-no-translation>' . esc_html( $until ) . '</span>';
	}
	if ( '' !== $p['btn'] ) {
		$html .= $rich
			? ' <a href="' . esc_url( $url ) . '"><span>' . zv_e( $p['btn'] ) . '</span> <span aria-hidden="true">→</span></a>'
			: "\n  " . ' <a href="' . esc_url( $url ) . '">' . zv_e( $p['btn'] ) . ' →</a>';
	}
	$style = zv_promo_style( $p );
	return '<div class="promo' . ( $rich ? ' promo-season' : '' ) . '"'
		. ( '' !== $p['start'] ? ' data-start="' . esc_attr( $p['start'] ) . '"' : '' )
		. ( '' !== $end ? ' data-end="' . esc_attr( $end ) . '"' : '' )
		. ( $style ? ' style="' . esc_attr( $style ) . '"' : '' )
		. ( $hidden ? ' hidden' : '' ) . '>' . $html
		. '<button aria-label="Dismiss" onclick="this.parentElement.remove()">×</button></div>';
}

/**
 * The bar above the header (header.php).
 * A page can sit in a cache for a few days, so the bars that are due within the next eight days
 * are printed too, hidden, and a few lines of script show the right one for the visitor's day.
 */
function zv_promo_bar() {
	$today = zv_promo_today();
	$ahead = wp_date( 'Y-m-d', time() + 8 * DAY_IN_SECONDS );
	$out   = '';
	$dated = false;
	$shown = false;
	foreach ( zv_promos_ranked( zv_promos() ) as $p ) {
		$state = zv_promo_state( $p, $today );
		if ( 'live' !== $state && ! ( 'soon' === $state && $p['start'] <= $ahead ) ) {
			continue;
		}
		$show  = 'live' === $state && ! $shown;
		$shown = $shown || $show;
		$dated = $dated || '' !== $p['start'] || '' !== $p['end'];
		$out  .= zv_promo_html( $p, ! $show );
	}
	if ( '' === $out ) {
		return '';
	}
	if ( $dated ) {
		$out .= '<script data-cookieconsent="ignore">(function(){try{var t=new Date().toLocaleDateString("en-CA",{timeZone:' . wp_json_encode( wp_timezone_string() ) . '}),on=0,b=document.currentScript.previousElementSibling,l=[];while(b&&b.classList&&b.classList.contains("promo")){l.unshift(b);b=b.previousElementSibling}'
			. 'if(!/^\d{4}-\d\d-\d\d$/.test(t))return;l.forEach(function(b){var s=b.dataset.start||"",e=b.dataset.end||"";if(!on&&(!s||t>=s)&&(!e||t<=e)){b.hidden=false;on=1}else b.remove()})}catch(e){}})()</script>';
	}
	return $out . "\n";
}

add_action( 'init', 'zv_promos', 30 ); // the one bar of Site settings moves into the list before anything is saved

/* ------------------------------------------------------------------ the screen */

add_action( 'admin_menu', function () {
	add_submenu_page( 'zv-settings', 'Promo bar', 'Promo bar', ZV_PROMO_CAP, 'zv-promos', 'zv_promos_screen' );
}, 11 );

// The colour picker of the editor is WordPress's own (the one of the page editor).
add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( false === strpos( (string) $hook, 'zv-promos' ) || ! isset( $_GET['edit'] ) ) { // phpcs:ignore
		return;
	}
	wp_enqueue_script( 'wp-components' );
	wp_enqueue_style( 'wp-components' );
	$admin = wp_scripts()->query( 'zv-admin' );
	if ( $admin ) {
		$admin->deps = array_values( array_unique( array_merge( $admin->deps, array( 'wp-element', 'wp-components' ) ) ) );
	}
}, 20 );

function zv_promos_url( array $args = array() ) {
	return add_query_arg( array_merge( array( 'page' => 'zv-promos' ), $args ), admin_url( 'admin.php' ) );
}

function zv_promo_day( $day ) {
	return wp_date( 'j F Y', strtotime( $day . ' 12:00:00' ) );
}

/** The bar as the list and the editor show it: its real colours, in English. */
function zv_promo_preview( $p ) {
	$bits = array();
	if ( '' !== $p['title'] ) {
		$bits[] = '<b data-pv="title">' . esc_html( $p['title'] ) . '</b>';
	}
	if ( '' !== $p['text'] ) {
		$bits[] = '<span data-pv="text">' . esc_html( zv_prices_fill( $p['text'] ) ) . '</span>';
	}
	if ( '' !== $p['end'] ) {
		$bits[] = '<b data-pv="until">Until ' . esc_html( wp_date( 'j F', strtotime( $p['end'] . ' 12:00:00' ) ) ) . '</b>';
	}
	$html = implode( ' <i>·</i> ', $bits );
	if ( '' !== $p['btn'] ) {
		$html .= ' <u data-pv="btn">' . esc_html( $p['btn'] ) . ' →</u>';
	}
	return '<div class="zv-promo-pv" style="background:' . esc_attr( $p['bg'] ) . ';color:' . esc_attr( $p['fg'] ) . '">' . ( $html ?: '<span>Your bar</span>' ) . '<em>×</em></div>';
}

function zv_promos_screen() {
	if ( isset( $_GET['edit'] ) ) { // phpcs:ignore
		zv_promo_editor( sanitize_key( wp_unslash( $_GET['edit'] ) ) ); // phpcs:ignore
		return;
	}
	$all    = zv_promos();
	$now    = zv_promo_now();
	$today  = zv_promo_today();
	$order  = array( 'live' => 0, 'soon' => 1, 'off' => 2, 'empty' => 2, 'ended' => 3 );
	$states = array();
	foreach ( $all as $p ) {
		$states[ $p['id'] ] = zv_promo_state( $p, $today );
	}
	usort( $all, function ( $a, $b ) use ( $order, $states, $now ) {
		$x = $now && $now['id'] === $a['id'] ? -1 : $order[ $states[ $a['id'] ] ];
		$y = $now && $now['id'] === $b['id'] ? -1 : $order[ $states[ $b['id'] ] ];
		return ( $x <=> $y ) ?: strcmp( $a['start'] ?: $a['end'], $b['start'] ?: $b['end'] ) ?: strcasecmp( $a['name'], $b['name'] );
	} );
	$post = esc_url( admin_url( 'admin-post.php' ) );
	?>
	<div class="wrap zvt zvj zv-promos">
		<h1>Promo bar <a href="<?php echo esc_url( zv_promos_url( array( 'edit' => 'new' ) ) ); ?>" class="page-title-action">Add a promo bar</a></h1>
		<p class="zvj-intro">The bar at the very top of every page. Every promotion you make stays in this list, so next year you do not type it again: you switch it on.</p>
		<?php if ( isset( $_GET['msg'] ) ) : // phpcs:ignore ?>
			<div class="notice notice-success inline zvj-saved"><p><?php echo wp_kses( wp_unslash( (string) get_transient( 'zv_promo_msg_' . get_current_user_id() ) ) ?: '<b>Saved.</b>', array( 'b' => array() ) ); // phpcs:ignore ?></p></div>
		<?php endif; ?>

		<section class="zvj-card zv-promo-now">
			<h2>On the website now</h2>
			<?php if ( $now ) : ?>
				<?php echo zv_promo_preview( $now ); // phpcs:ignore ?>
				<p class="zvj-help"><b><?php echo esc_html( $now['name'] ); ?></b><?php echo '' !== $now['end'] ? ' · goes away by itself after ' . esc_html( zv_promo_day( $now['end'] ) ) : ' · stays until you switch it off'; ?></p>
			<?php else : ?>
				<p class="zvj-help">No bar is showing. Switch one on below, or add a new one.</p>
			<?php endif; ?>
		</section>

		<?php if ( ! $all ) : ?>
			<p><a class="button button-primary button-hero" href="<?php echo esc_url( zv_promos_url( array( 'edit' => 'new' ) ) ); ?>">Add your first promo bar</a></p>
		<?php endif; ?>

		<?php foreach ( $all as $p ) :
			$state = $states[ $p['id'] ];
			$first = $now && $now['id'] === $p['id'];
			if ( 'live' === $state && ! $first ) {
				$pill = array( 'wait', 'Switched on, waiting: “' . $now['name'] . '” is in front' );
			} elseif ( 'live' === $state ) {
				$pill = array( 'live', 'On the website now' . ( '' !== $p['end'] ? ' until ' . zv_promo_day( $p['end'] ) : '' ) );
			} elseif ( 'soon' === $state ) {
				$pill = array( 'soon', 'Switched on: starts by itself on ' . zv_promo_day( $p['start'] ) );
			} elseif ( 'ended' === $state ) {
				$pill = array( 'ended', 'Ended on ' . zv_promo_day( $p['end'] ) );
			} elseif ( 'empty' === $state ) {
				$pill = array( 'off', 'No title and no text yet' );
			} else {
				$pill = array( 'off', 'Off' );
			}
			$is_on = in_array( $state, array( 'live', 'soon' ), true );
			$days  = '' !== $p['start'] && '' !== $p['end'] ? zv_promo_day( $p['start'] ) . ' to ' . zv_promo_day( $p['end'] ) : ( '' !== $p['start'] ? 'From ' . zv_promo_day( $p['start'] ) : ( '' !== $p['end'] ? 'Until ' . zv_promo_day( $p['end'] ) : 'No dates: shows while it is switched on' ) );
			?>
			<section class="zvj-card zv-promo is-<?php echo esc_attr( $pill[0] ); ?>">
				<div class="zv-promo-top">
					<h2><?php echo esc_html( $p['name'] ); ?></h2>
					<span class="zv-promo-pill"><?php echo esc_html( $pill[1] ); ?></span>
				</div>
				<?php echo zv_promo_preview( $p ); // phpcs:ignore ?>
				<p class="zvj-help"><?php echo esc_html( $days ); ?><?php echo zv_promo_contrast( $p['bg'], $p['fg'] ) < 3 ? ' · <b class="zv-promo-warn">These colours are hard to read together</b>' : ''; ?></p>
				<div class="zv-promo-acts">
					<form method="post" action="<?php echo $post; // phpcs:ignore ?>">
						<input type="hidden" name="action" value="zv_promo_do"><input type="hidden" name="id" value="<?php echo esc_attr( $p['id'] ); ?>">
						<?php wp_nonce_field( 'zv_promo_do' ); ?>
						<?php if ( $is_on ) : ?>
							<button class="button button-large" name="do" value="off">Switch off</button>
						<?php elseif ( 'empty' !== $state ) : ?>
							<button class="button button-primary button-large" name="do" value="on"><?php echo 'ended' === $state ? 'Run it again' : 'Switch on'; ?></button>
						<?php endif; ?>
						<a class="button button-large" href="<?php echo esc_url( zv_promos_url( array( 'edit' => $p['id'] ) ) ); ?>">Change</a>
						<button class="button button-large" name="do" value="copy">Make a copy</button>
						<button class="button button-large zvj-del" name="do" value="delete" data-zv-sure="Delete “<?php echo esc_attr( $p['name'] ); ?>” from the list?">Delete</button>
					</form>
					<?php if ( 'ended' === $state ) : ?><span class="description">“Run it again” moves its days to the next year and switches it on.</span><?php endif; ?>
				</div>
			</section>
		<?php endforeach; ?>
	</div>
	<?php
}

function zv_promo_editor( $id ) {
	$new = 'new' === $id;
	$p   = $new ? zv_promo_clean( array( 'id' => 'new', 'name' => ' ', 'btn' => 'Book now', 'on' => '1' ) ) : zv_promo_find( $id );
	if ( ! $p ) {
		echo '<div class="wrap"><h1>Promo bar</h1><p>This bar is no longer in the list. <a href="' . esc_url( zv_promos_url() ) . '">Back to the list</a></p></div>';
		return;
	}
	if ( $new ) {
		$p['name'] = '';
	}
	$palette = zv_promo_palette();
	// The brand colours, then "Custom colour" and (for the bar) "Gradient": both open the picker below (assets/js/admin.js).
	$colour = function ( $key, $label, $help, $gradient ) use ( $p, $palette ) {
		$val   = $p[ $key ];
		$grad  = $gradient ? zv_promo_gradient( $val ) : '';
		$brand = isset( $palette[ $val ] );
		$pick  = $grad ? 'gradient' : ( $brand ? $val : 'custom' );
		$solid = ! $grad && ! $brand ? $val : '#8A1F2B';
		$grad  = $grad ?: 'linear-gradient(135deg,rgb(25,25,25) 0%,rgb(138,31,43) 100%)';
		echo '<div class="zvj-field zv-promo-colour" data-zv-colour="' . esc_attr( $key ) . '" data-solid="' . esc_attr( $solid ) . '"' . ( $gradient ? ' data-grad="' . esc_attr( $grad ) . '"' : '' ) . '><span>' . esc_html( $label ) . '</span><small>' . esc_html( $help ) . '</small>';
		echo '<input type="hidden" name="' . esc_attr( $key ) . '" value="' . esc_attr( $val ) . '"><div class="zv-promo-swatches">';
		foreach ( $palette as $hex => $name ) {
			echo '<label><input type="radio" name="' . esc_attr( $key ) . '_pick" value="' . esc_attr( $hex ) . '"' . checked( $pick, $hex, false ) . '><i style="background:' . esc_attr( $hex ) . '"></i><b>' . esc_html( $name ) . '</b></label>';
		}
		echo '<label><input type="radio" name="' . esc_attr( $key ) . '_pick" value="custom"' . checked( $pick, 'custom', false ) . '><i data-zv-chip="solid" style="background:' . esc_attr( $solid ) . '"></i><b>Custom colour</b></label>';
		if ( $gradient ) {
			echo '<label><input type="radio" name="' . esc_attr( $key ) . '_pick" value="gradient"' . checked( $pick, 'gradient', false ) . '><i data-zv-chip="grad" style="background:' . esc_attr( $grad ) . '"></i><b>Gradient</b></label>';
		}
		echo '</div><div class="zv-promo-picker" data-zv-picker hidden></div></div>';
	};
	?>
	<div class="wrap zvt zvj zv-promos" data-zv-promo>
		<h1><?php echo $new ? 'Add a promo bar' : 'Change the promo bar'; ?></h1>
		<p><a href="<?php echo esc_url( zv_promos_url() ); ?>">← All promo bars</a></p>
		<div class="zv-promo-sticky">
			<p class="zvj-help">This is how it will look:</p>
			<?php echo zv_promo_preview( $p ); // phpcs:ignore ?>
			<p class="zv-promo-warn" data-zv-contrast hidden>The text is hard to read on this bar. Choose a lighter or a darker text colour.</p>
		</div>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="zv_promo_save"><input type="hidden" name="id" value="<?php echo esc_attr( $p['id'] ); ?>">
			<?php wp_nonce_field( 'zv_promo_save' ); ?>
			<section class="zvj-card">
				<h2><span class="zvj-step">1</span> What it says</h2>
				<label class="zvj-field"><span>Title (optional)</span><small>Shown in bold, for example Holiday Prices. On phones a bar with a title shows the title, the last day and the link, without the text.</small><input type="text" name="title" value="<?php echo esc_attr( $p['title'] ); ?>" maxlength="60" data-pv-in="title"></label>
				<label class="zvj-field"><span>Text</span><small>A price code such as {price reflexology} shows the current price of that ritual. All codes: Rituals → Change prices.</small><input type="text" name="text" value="<?php echo esc_attr( $p['text'] ); ?>" maxlength="160" data-pv-in="text"></label>
				<div class="zvpk-2">
					<label class="zvj-field"><span>Link text</span><small>Leave empty for no link.</small><input type="text" name="btn" value="<?php echo esc_attr( $p['btn'] ); ?>" maxlength="40" data-pv-in="btn"></label>
					<label class="zvj-field"><span>The link goes to</span><small>Copy the address of a page from your browser. Empty = the rituals page.</small><input type="text" name="url" value="<?php echo esc_attr( $p['url'] ); ?>" placeholder="<?php echo esc_attr( home_url( '/rituals/' ) ); ?>"></label>
				</div>
			</section>
			<section class="zvj-card">
				<h2><span class="zvj-step">2</span> Colours</h2>
				<?php
				$colour( 'bg', 'Bar colour', 'A brand colour, your own colour, or a gradient (one colour that turns into another).', true );
				$colour( 'fg', 'Text colour', 'The text, the link and the × use this colour.', false );
				?>
			</section>
			<section class="zvj-card">
				<h2><span class="zvj-step">3</span> When it shows</h2>
				<div class="zvpk-2">
					<label class="zvj-field"><span>First day (optional)</span><small>The bar appears by itself on this day. Empty = right away.</small><input type="date" name="start" value="<?php echo esc_attr( $p['start'] ); ?>"></label>
					<label class="zvj-field"><span>Last day (optional)</span><small>The bar shows "Until 31 December" and goes away by itself after this day.</small><input type="date" name="end" value="<?php echo esc_attr( $p['end'] ); ?>" data-pv-in="end"></label>
				</div>
				<label class="zv-promo-onoff"><span class="zv-switch"><input type="checkbox" name="on" value="1"<?php checked( '1', $p['on'] ); ?>><span></span></span> <b>Switched on</b> <span class="description">Off = kept in your list, not on the website.</span></label>
			</section>
			<section class="zvj-card">
				<h2><span class="zvj-step">4</span> Name in your list</h2>
				<label class="zvj-field"><span>Name (only you see it)</span><small>For example Christmas, Easter, Everyday. Empty = the title.</small><input type="text" name="name" value="<?php echo esc_attr( $p['name'] ); ?>" maxlength="60"></label>
			</section>
			<p><button type="submit" class="button button-primary button-hero">Save</button> <a class="button button-hero" href="<?php echo esc_url( zv_promos_url() ); ?>">Cancel</a></p>
		</form>
	</div>
	<?php
}

function zv_promo_back( $msg, array $args = array() ) {
	set_transient( 'zv_promo_msg_' . get_current_user_id(), $msg, 60 );
	wp_safe_redirect( zv_promos_url( array_merge( array( 'msg' => '1' ), $args ) ) );
	exit;
}

add_action( 'admin_post_zv_promo_save', function () {
	check_admin_referer( 'zv_promo_save' );
	if ( ! current_user_can( ZV_PROMO_CAP ) ) {
		wp_die( 'Not allowed.', 403 );
	}
	$in  = wp_unslash( $_POST );
	$id  = sanitize_key( (string) ( $in['id'] ?? '' ) );
	$row = array( 'id' => 'new' === $id ? '' : $id );
	foreach ( array( 'name', 'title', 'text', 'btn', 'url', 'start', 'end', 'on' ) as $k ) {
		$row[ $k ] = (string) ( $in[ $k ] ?? '' );
	}
	foreach ( array( 'bg', 'fg' ) as $k ) {
		$pick      = (string) ( $in[ $k . '_pick' ] ?? '' );
		$row[ $k ] = isset( zv_promo_palette()[ $pick ] ) ? $pick : (string) ( $in[ $k ] ?? '' ); // a brand colour, or what the picker wrote
	}
	$row = zv_promo_clean( $row );
	$all = zv_promos();
	$hit = false;
	foreach ( $all as $i => $p ) {
		if ( $p['id'] === $row['id'] ) {
			$all[ $i ] = $row;
			$hit       = true;
		}
	}
	if ( ! $hit ) {
		$all[] = $row;
	}
	zv_promos_save( $all );
	$state = zv_promo_state( $row );
	$now   = zv_promo_now();
	$say   = array(
		'live'  => $now && $now['id'] === $row['id'] ? 'It is on the website now.' : 'It is switched on and waits: “' . ( $now['name'] ?? '' ) . '” is in front.',
		'soon'  => 'It starts by itself on ' . zv_promo_day( $row['start'] ?: zv_promo_today() ) . '.',
		'ended' => 'Its last day has passed, so it is not on the website.',
		'empty' => 'It has no title and no text yet, so it is not on the website.',
		'off'   => 'It is off: kept in your list, not on the website.',
	);
	zv_promo_back( '<b>Saved “' . esc_html( $row['name'] ) . '”.</b> ' . esc_html( $say[ $state ] ) );
} );

add_action( 'admin_post_zv_promo_do', function () {
	check_admin_referer( 'zv_promo_do' );
	if ( ! current_user_can( ZV_PROMO_CAP ) ) {
		wp_die( 'Not allowed.', 403 );
	}
	$id  = sanitize_key( wp_unslash( (string) ( $_POST['id'] ?? '' ) ) );
	$do  = sanitize_key( wp_unslash( (string) ( $_POST['do'] ?? '' ) ) );
	$all = zv_promos();
	$msg = '';
	foreach ( $all as $i => $p ) {
		if ( $p['id'] !== $id ) {
			continue;
		}
		$name = '“' . esc_html( $p['name'] ) . '”';
		if ( 'off' === $do ) {
			$all[ $i ]['on'] = '';
			$msg             = '<b>' . $name . ' is off.</b> It stays in your list.';
		} elseif ( 'on' === $do ) {
			$today = zv_promo_today();
			$moved = false;
			// Its last day has passed: move its days forward, a year at a time, until they fit again.
			for ( $n = 0; '' !== $p['end'] && $p['end'] < $today && $n < 30; $n++ ) {
				foreach ( array( 'start', 'end' ) as $k ) {
					if ( '' !== $p[ $k ] ) {
						$p[ $k ] = gmdate( 'Y-m-d', strtotime( $p[ $k ] . ' 12:00:00 UTC +1 year' ) );
					}
				}
				$moved = true;
			}
			$p['on']   = '1';
			$all[ $i ] = $p;
			$state     = zv_promo_state( $p, $today );
			$msg       = '<b>' . $name . ' is switched on.</b> '
				. ( $moved ? 'Its days moved to ' . esc_html( ( '' !== $p['start'] ? zv_promo_day( $p['start'] ) . ' to ' : 'until ' ) . zv_promo_day( $p['end'] ) ) . '. ' : '' )
				. ( 'soon' === $state ? 'It starts by itself on ' . esc_html( zv_promo_day( $p['start'] ) ) . '.' : '' );
		} elseif ( 'copy' === $do ) {
			$copy         = $p;
			$copy['id']   = '';
			$copy['on']   = '';
			$copy['name'] = $p['name'] . ' (copy)';
			$all[]        = $copy;
			$msg          = '<b>Copied.</b> The copy is off: change it, then switch it on.';
		} elseif ( 'delete' === $do ) {
			unset( $all[ $i ] );
			$msg = '<b>' . $name . ' is deleted.</b>';
		}
		break;
	}
	if ( '' !== $msg ) {
		zv_promos_save( $all );
	}
	zv_promo_back( $msg ?: 'Nothing changed.' );
} );
