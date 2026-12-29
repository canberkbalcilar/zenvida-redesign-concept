<?php
/**
 * Jobs (wp-admin): one simple screen to say whether ZenVida is hiring and to add, change,
 * reorder or remove the jobs on the Work with us page. Everything is kept in the option zv_jobs.
 *
 * The page shows it through the Job openings block (inc/careers.php), and the application
 * form takes its list of roles and its required tick box from here.
 * Sites made before 1.30.0 had the jobs as blocks inside the page: they are moved here once.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const ZV_JOBS_CAP = 'edit_others_posts'; // Editors and administrators

function zv_jobs_defaults() {
	return array(
		'hiring'       => false,
		'noticeTitle'  => 'No open positions right now',
		'notice'       => 'We are not hiring at the moment, but you are welcome to send an open application below.',
		'requirements' => 'Fluent English and relevant professional qualifications are required for every role.',
		'confirmLabel' => 'I speak fluent English and hold the professional qualifications for the role I am applying for.',
		'jobs'         => array(
			array( 'title' => 'Massage therapist', 'meta' => 'Full or part time · Madrid Centro', 'text' => 'Swedish, deep tissue and Thai massage for locals and travellers.', 'needs' => "Certified massage training\nExperience with full-body massage\nSpanish and English", 'open' => true ),
			array( 'title' => 'Reflexologist', 'meta' => 'Full or part time · Madrid Centro', 'text' => 'Foot reflexology and our Deluxe Reflexology ritual, our speciality.', 'needs' => "Reflexology training\nCalm, warm way with guests\nSpanish and English", 'open' => true ),
			array( 'title' => 'Reception & guest care', 'meta' => 'Part time · weekends', 'text' => 'The first smile our guests see: bookings, WhatsApp, welcomes and gift cards.', 'needs' => "Spanish and English\nOrganised and friendly\nBooking software experience is a plus", 'open' => true ),
		),
	);
}

function zv_jobs_data() {
	$d = get_option( 'zv_jobs' );
	if ( ! is_array( $d ) ) {
		return zv_jobs_defaults();
	}
	$d         = wp_parse_args( $d, array_merge( zv_jobs_defaults(), array( 'jobs' => array() ) ) );
	$d['jobs'] = array_values( array_filter( (array) $d['jobs'], 'is_array' ) );
	return $d;
}

/** The page that shows the jobs (the one with the Job openings block). */
function zv_jobs_page_id() {
	global $wpdb;
	return (int) $wpdb->get_var( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'page' AND post_status = 'publish' AND post_content LIKE '%<!-- wp:zv/jobs%' ORDER BY ID LIMIT 1" ); // phpcs:ignore
}

/* ------------------------------------------------- one-time move from page blocks */

/** Text from a block attribute (RichText HTML) as plain text. */
function zv_jobs_plain( $s ) {
	return trim( html_entity_decode( wp_strip_all_tags( str_replace( array( '<br>', '<br/>', '<br />' ), ' ', (string) $s ) ), ENT_QUOTES, 'UTF-8' ) );
}

add_action( 'init', function () {
	if ( get_option( 'zv_jobs_setup' ) ) {
		return;
	}
	update_option( 'zv_jobs_setup', '1' );
	if ( is_array( get_option( 'zv_jobs' ) ) ) {
		return;
	}
	$data = zv_jobs_defaults();
	$id   = zv_jobs_page_id();
	if ( $id ) {
		$found  = false;
		$blocks = parse_blocks( get_post_field( 'post_content', $id ) );
		$walk   = function ( &$list ) use ( &$walk, &$data, &$found ) {
			foreach ( $list as &$b ) {
				if ( 'zv/jobs' === $b['blockName'] ) {
					$a = $b['attrs'];
					foreach ( array( 'hiring', 'noticeTitle', 'notice', 'requirements' ) as $k ) {
						if ( array_key_exists( $k, $a ) ) {
							$data[ $k ] = 'hiring' === $k ? (bool) $a[ $k ] : zv_jobs_plain( $a[ $k ] );
						}
					}
					$jobs = array();
					foreach ( $b['innerBlocks'] as $j ) {
						if ( 'zv/job' !== $j['blockName'] ) {
							continue;
						}
						$ja     = wp_parse_args( $j['attrs'], array( 'title' => '', 'meta' => '', 'text' => '', 'needs' => '', 'open' => true ) );
						$jobs[] = array(
							'title' => zv_jobs_plain( $ja['title'] ),
							'meta'  => zv_jobs_plain( $ja['meta'] ),
							'text'  => zv_jobs_plain( $ja['text'] ),
							'needs' => trim( (string) $ja['needs'] ),
							'open'  => (bool) $ja['open'],
						);
					}
					$data['jobs'] = array_values( array_filter( $jobs, fn( $x ) => '' !== $x['title'] ) );
					$found        = true;
					// The block now only shows what is set under Jobs.
					$b['attrs']        = array();
					$b['innerBlocks']  = array();
					$b['innerHTML']    = '';
					$b['innerContent'] = array();
				} elseif ( 'zv/job-form' === $b['blockName'] && array_key_exists( 'confirmLabel', $b['attrs'] ) ) {
					$data['confirmLabel'] = zv_jobs_plain( $b['attrs']['confirmLabel'] );
					unset( $b['attrs']['confirmLabel'], $b['attrs']['roles'] );
				} elseif ( ! empty( $b['innerBlocks'] ) ) {
					$walk( $b['innerBlocks'] );
				}
			}
		};
		$walk( $blocks );
		if ( $found ) {
			$kses = has_filter( 'content_save_pre', 'wp_filter_post_kses' );
			kses_remove_filters();
			wp_update_post( array( 'ID' => $id, 'post_content' => wp_slash( serialize_blocks( $blocks ) ) ) );
			if ( $kses ) {
				kses_init_filters();
			}
		}
	}
	update_option( 'zv_jobs', $data );
}, 41 );

/* ------------------------------------------------------------------ admin screen */

add_action( 'admin_menu', function () {
	add_menu_page( 'Jobs', 'Jobs', ZV_JOBS_CAP, 'zv-jobs', 'zv_jobs_page', 'dashicons-id-alt', 26 );
} );

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( false === strpos( $hook, 'zv-jobs' ) ) {
		return;
	}
	$ver = fn( $f ) => ZV_VERSION . '.' . filemtime( get_template_directory() . $f );
	wp_enqueue_script( 'zv-jobs', get_template_directory_uri() . '/assets/js/jobs-admin.js', array(), $ver( '/assets/js/jobs-admin.js' ), true );
} );

add_action( 'admin_post_zv_jobs', function () {
	check_admin_referer( 'zv_jobs' );
	if ( ! current_user_can( ZV_JOBS_CAP ) ) {
		wp_die( 'Not allowed.', 403 );
	}
	$in   = wp_unslash( $_POST ); // phpcs:ignore
	$line = fn( $k ) => trim( sanitize_text_field( (string) ( $in[ $k ] ?? '' ) ) );
	$data = array(
		'hiring'       => '1' === (string) ( $in['hiring'] ?? '' ),
		'noticeTitle'  => $line( 'noticeTitle' ),
		'notice'       => $line( 'notice' ),
		'requirements' => $line( 'requirements' ),
		'confirmLabel' => $line( 'confirmLabel' ),
		'jobs'         => array(),
	);
	foreach ( (array) ( $in['jobs'] ?? array() ) as $j ) {
		$j     = (array) $j;
		$title = trim( sanitize_text_field( (string) ( $j['title'] ?? '' ) ) );
		if ( '' === $title ) {
			continue; // an empty box is not a job
		}
		$needs            = array_filter( array_map( 'trim', explode( "\n", sanitize_textarea_field( (string) ( $j['needs'] ?? '' ) ) ) ) );
		$data['jobs'][] = array(
			'title' => $title,
			'meta'  => trim( sanitize_text_field( (string) ( $j['meta'] ?? '' ) ) ),
			'text'  => trim( sanitize_text_field( (string) ( $j['text'] ?? '' ) ) ),
			'needs' => implode( "\n", $needs ),
			'open'  => ! empty( $j['open'] ),
		);
	}
	update_option( 'zv_jobs', $data );
	update_option( 'zv_jobs_setup', '1' );
	if ( isset( $in['job_success'] ) ) {
		zv_settings_put( array( 'job_success' => (string) $in['job_success'] ) ); // kept with the site settings
	}
	wp_safe_redirect( admin_url( 'admin.php?page=zv-jobs&saved=1' ) );
	exit;
} );

function zv_jobs_page() {
	$d    = zv_jobs_data();
	$page = zv_jobs_page_id();
	$url  = $page ? get_permalink( $page ) : '';
	$jobs = $d['jobs'] ?: array( array( 'title' => '', 'meta' => '', 'text' => '', 'needs' => '', 'open' => true ) );
	?>
	<div class="wrap zvj">
		<h1>Jobs</h1>
		<?php if ( isset( $_GET['saved'] ) ) : // phpcs:ignore ?>
			<div class="notice notice-success zvj-saved"><p><b>Saved.</b> The Work with us page now shows your changes.<?php if ( $url ) : ?> <a href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener">See the page ↗</a><?php endif; ?></p></div>
		<?php endif; ?>
		<p class="zvj-intro">Here you choose what the <b>Work with us</b> page says about jobs. Change what you need, then press <b>Save changes</b> at the bottom.</p>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="zvjForm">
			<input type="hidden" name="action" value="zv_jobs">
			<?php wp_nonce_field( 'zv_jobs' ); ?>

			<section class="zvj-card">
				<h2><span class="zvj-step">1</span> Are you hiring right now?</h2>
				<div class="zvj-choice">
					<label class="zvj-opt">
						<input type="radio" name="hiring" value="1"<?php checked( $d['hiring'] ); ?>>
						<span><b>Yes, we are hiring</b><small>The jobs you switch on below show "Hiring" and an "Apply for this role" link.</small></span>
					</label>
					<label class="zvj-opt">
						<input type="radio" name="hiring" value="0"<?php checked( ! $d['hiring'] ); ?>>
						<span><b>No, not right now</b><small>A notice says there are no open positions. Every job shows "Not hiring right now". People can still send an application.</small></span>
					</label>
				</div>
				<div class="zvj-when-closed">
					<p class="zvj-help">This is the notice people see:</p>
					<label class="zvj-field"><span>Notice title</span><input type="text" name="noticeTitle" value="<?php echo esc_attr( $d['noticeTitle'] ); ?>" placeholder="For example: No open positions right now"></label>
					<label class="zvj-field"><span>Notice text</span><textarea name="notice" rows="2" placeholder="For example: We are not hiring at the moment, but you are welcome to send an open application below."><?php echo esc_textarea( $d['notice'] ); ?></textarea></label>
				</div>
			</section>

			<section class="zvj-card">
				<h2><span class="zvj-step">2</span> Your jobs</h2>
				<p class="zvj-help">Each box is one job on the page, in this order. To add a job, press <b>+ Add a job</b> under the boxes.</p>
				<div class="zvj-list" id="zvjList">
					<?php foreach ( $jobs as $i => $j ) { zv_jobs_box( $i, $j ); } ?>
				</div>
				<template id="zvjNew"><?php zv_jobs_box( '__i__', array( 'title' => '', 'meta' => '', 'text' => '', 'needs' => '', 'open' => true ) ); ?></template>
				<button type="button" class="button button-hero zvj-add" id="zvjAdd"><span aria-hidden="true">+</span> Add a job</button>
			</section>

			<section class="zvj-card">
				<h2><span class="zvj-step">3</span> Rules for every applicant</h2>
				<label class="zvj-field"><span>Requirements line</span><small>Shown above the jobs. Leave it empty to hide it.</small><input type="text" name="requirements" value="<?php echo esc_attr( $d['requirements'] ); ?>"></label>
				<label class="zvj-field"><span>Tick box on the application form</span><small>People must tick this box before they can send their application. Leave it empty to remove the box.</small><textarea name="confirmLabel" rows="2"><?php echo esc_textarea( $d['confirmLabel'] ); ?></textarea></label>
			</section>

			<section class="zvj-card">
				<h2><span class="zvj-step">4</span> After someone applies</h2>
				<label class="zvj-field"><span>Thank-you text</span><small>Shown on the page right after an application is sent. Applications are kept under <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=zv_message' ) ); ?>">Messages</a>.</small><textarea name="job_success" rows="2"><?php echo esc_textarea( zv_opt( 'job_success' ) ); ?></textarea></label>
			</section>

			<?php if ( function_exists( 'zv_es_ready' ) && zv_es_ready() ) : ?>
				<p class="zvj-help zvj-es"><span class="dashicons dashicons-translation" aria-hidden="true"></span> New or changed texts need a Spanish version too: after saving, open <a href="<?php echo esc_url( admin_url( 'admin.php?page=zv-translations' ) ); ?>">Translations</a> and search for them.</p>
			<?php endif; ?>

			<div class="zvj-bar">
				<button type="submit" class="button button-primary button-hero">Save changes</button>
				<?php if ( $url ) : ?><a href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener">See the Work with us page ↗</a><?php endif; ?>
				<span class="zvj-dirty" id="zvjDirty" hidden>You have changes that are not saved yet.</span>
			</div>
		</form>
	</div>
	<?php
}

/** One job box on the Jobs screen. */
function zv_jobs_box( $i, $j ) {
	$n = fn( $k ) => 'jobs[' . $i . '][' . $k . ']';
	?>
	<div class="zvj-job">
		<div class="zvj-job-head">
			<b class="zvj-job-name"><?php echo esc_html( '' !== $j['title'] ? $j['title'] : 'New job' ); ?></b>
			<span class="zvj-tools">
				<button type="button" class="button" data-zvj="up"><span aria-hidden="true">↑</span> Move up</button>
				<button type="button" class="button" data-zvj="down"><span aria-hidden="true">↓</span> Move down</button>
				<button type="button" class="button zvj-del" data-zvj="del">Delete</button>
			</span>
		</div>
		<div class="zvj-job-body">
			<label class="zvj-field"><span>Job title</span><input type="text" name="<?php echo esc_attr( $n( 'title' ) ); ?>" value="<?php echo esc_attr( $j['title'] ); ?>" placeholder="For example: Massage therapist" data-zvj-title></label>
			<label class="zvj-field"><span>Hours and place</span><input type="text" name="<?php echo esc_attr( $n( 'meta' ) ); ?>" value="<?php echo esc_attr( $j['meta'] ); ?>" placeholder="For example: Part time · Madrid Centro"></label>
			<label class="zvj-field"><span>A few words about the job</span><textarea name="<?php echo esc_attr( $n( 'text' ) ); ?>" rows="2" placeholder="For example: Swedish, deep tissue and Thai massage for locals and travellers."><?php echo esc_textarea( $j['text'] ); ?></textarea></label>
			<label class="zvj-field"><span>What we look for</span><small>One thing per line. Press Enter for a new line.</small><textarea name="<?php echo esc_attr( $n( 'needs' ) ); ?>" rows="4" placeholder="For example:&#10;Certified massage training&#10;Spanish and English"><?php echo esc_textarea( $j['needs'] ); ?></textarea></label>
			<label class="zvj-open"><span class="zv-switch"><input type="checkbox" name="<?php echo esc_attr( $n( 'open' ) ); ?>" value="1"<?php checked( ! empty( $j['open'] ) ); ?>><span></span></span> <b>Taking applications for this job</b></label>
			<p class="zvj-open-note">You chose "No, not right now" above, so this job shows "Not hiring right now" for now.</p>
		</div>
		<div class="zvj-gone"><span></span> <button type="button" class="button" data-zvj="undo">Undo</button></div>
	</div>
	<?php
}
