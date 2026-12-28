<?php
/**
 * Contacts: the people list of the business inside WordPress.
 *
 * Starts with the list of the old (Wix) website: Contacts → Import contacts takes its
 * exported contact list, or the submissions of one of its forms. A person who is already
 * here (same email, or same phone when there is no email) is not added twice: missing
 * details are filled in and the new label is added.
 *
 * Each contact can be opened, changed and deleted; the list can be searched and
 * downloaded as CSV. Editors and administrators only. Nothing here sends email or
 * touches Mailchimp.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const ZV_CONTACT_CAP = 'edit_others_posts'; // Editors and administrators

add_action( 'init', function () {
	$cap = ZV_CONTACT_CAP;
	register_post_type( 'zv_contact', array(
		'labels'        => array(
			'name'               => 'Contacts',
			'singular_name'      => 'Contact',
			'menu_name'          => 'Contacts',
			'all_items'          => 'All contacts',
			'add_new'            => 'Add contact',
			'add_new_item'       => 'Add contact',
			'edit_item'          => 'Contact',
			'search_items'       => 'Search contacts',
			'not_found'          => 'No contacts yet. Use "Import contacts" to load the list of the old website.',
			'not_found_in_trash' => 'No contacts in the Trash.',
		),
		'public'        => false,
		'show_ui'       => true,
		'show_in_rest'  => false,
		'menu_icon'     => 'dashicons-groups',
		'menu_position' => 5,
		'supports'      => array( 'title' ),
		'map_meta_cap'  => false,
		'capabilities'  => array(
			'edit_post' => $cap, 'read_post' => $cap, 'delete_post' => $cap, 'edit_posts' => $cap, 'edit_others_posts' => $cap, 'delete_posts' => $cap,
			'publish_posts' => $cap, 'read_private_posts' => $cap, 'create_posts' => $cap, 'delete_others_posts' => $cap, 'delete_published_posts' => $cap,
			'delete_private_posts' => $cap, 'edit_published_posts' => $cap, 'edit_private_posts' => $cap,
		),
	) );
} );

function zv_contact_defaults() {
	return array( 'first' => '', 'last' => '', 'email' => '', 'phone' => '', 'labels' => array(), 'news' => '', 'lang' => '', 'source' => '', 'note' => '', 'extra' => array() );
}

function zv_contact( $id ) {
	$c = get_post_meta( $id, 'zv_contact', true );
	$c = wp_parse_args( is_array( $c ) ? $c : array(), zv_contact_defaults() );
	$c['labels'] = array_values( array_filter( (array) $c['labels'], 'strlen' ) );
	$c['extra']  = (array) $c['extra'];
	return $c;
}

/** Digits of a phone number, for comparing. */
function zv_contact_digits( $phone ) {
	return ltrim( preg_replace( '/\D/', '', (string) $phone ), '0' );
}

/** Save a contact's details, with the fields the list searches and compares by. */
function zv_contact_save( $id, $c ) {
	$c           = wp_parse_args( $c, zv_contact_defaults() );
	$c['email']  = strtolower( sanitize_email( $c['email'] ) );
	$c['labels'] = array_values( array_unique( array_filter( array_map( 'sanitize_text_field', (array) $c['labels'] ), 'strlen' ) ) );
	update_post_meta( $id, 'zv_contact', wp_slash( $c ) );
	update_post_meta( $id, 'zv_contact_email', $c['email'] );
	update_post_meta( $id, 'zv_contact_phone', zv_contact_digits( $c['phone'] ) );
	update_post_meta( $id, 'zv_contact_find', wp_slash( mb_strtolower( implode( ' ', array( $c['first'], $c['last'], $c['email'], $c['phone'], zv_contact_digits( $c['phone'] ), implode( ' ', $c['labels'] ), $c['source'] ) ) ) ) );
}

function zv_contact_title( $c ) {
	return trim( $c['first'] . ' ' . $c['last'] ) ?: ( $c['email'] ?: ( $c['phone'] ?: 'Contact' ) );
}

/* ------------------------------------------------------------------ list */

add_filter( 'manage_zv_contact_posts_columns', fn() => array( 'cb' => '<input type="checkbox">', 'title' => 'Name', 'zvc_email' => 'Email', 'zvc_phone' => 'Phone', 'zvc_labels' => 'Labels', 'zvc_news' => 'Newsletter', 'date' => 'Added' ) );

add_action( 'manage_zv_contact_posts_custom_column', function ( $col, $id ) {
	$c = zv_contact( $id );
	if ( 'zvc_email' === $col ) {
		echo $c['email'] ? '<a href="mailto:' . esc_attr( $c['email'] ) . '">' . esc_html( $c['email'] ) . '</a>' : '—';
	} elseif ( 'zvc_phone' === $col ) {
		echo $c['phone'] ? esc_html( $c['phone'] ) : '—';
	} elseif ( 'zvc_labels' === $col ) {
		echo $c['labels'] ? esc_html( implode( ', ', $c['labels'] ) ) : '—';
	} elseif ( 'zvc_news' === $col ) {
		echo esc_html( array( 'yes' => 'Subscribed', 'no' => 'Unsubscribed' )[ $c['news'] ] ?? '—' );
	}
}, 10, 2 );

/** The search box looks in name, email, phone and labels. */
add_action( 'pre_get_posts', function ( $q ) {
	if ( ! is_admin() || ! $q->is_main_query() || 'zv_contact' !== $q->get( 'post_type' ) ) {
		return;
	}
	$s = trim( (string) $q->get( 's' ) );
	if ( '' !== $s ) {
		$q->set( 's', '' );
		$q->set( 'meta_query', array( array( 'key' => 'zv_contact_find', 'value' => mb_strtolower( $s ), 'compare' => 'LIKE' ) ) );
	}
	$label = isset( $_GET['zvc_label'] ) ? sanitize_text_field( wp_unslash( $_GET['zvc_label'] ) ) : ''; // phpcs:ignore
	if ( '' !== $label ) {
		$q->set( 'meta_query', array_merge( (array) $q->get( 'meta_query' ), array( array( 'key' => 'zv_contact_label', 'value' => $label ) ) ) );
	}
} );

/** One row per label, so the list can be narrowed to a label. */
add_action( 'updated_post_meta', 'zv_contact_sync_labels', 10, 3 );
add_action( 'added_post_meta', 'zv_contact_sync_labels', 10, 3 );
function zv_contact_sync_labels( $meta_id, $id, $key ) {
	if ( 'zv_contact' !== $key ) {
		return;
	}
	delete_post_meta( $id, 'zv_contact_label' );
	foreach ( zv_contact( $id )['labels'] as $l ) {
		add_post_meta( $id, 'zv_contact_label', wp_slash( $l ) );
	}
}

function zv_contact_labels() {
	global $wpdb;
	return (array) $wpdb->get_col( "SELECT DISTINCT meta_value FROM {$wpdb->postmeta} WHERE meta_key = 'zv_contact_label' AND meta_value <> '' ORDER BY meta_value" );
}

add_action( 'restrict_manage_posts', function ( $type ) {
	if ( 'zv_contact' !== $type ) {
		return;
	}
	$now = isset( $_GET['zvc_label'] ) ? sanitize_text_field( wp_unslash( $_GET['zvc_label'] ) ) : ''; // phpcs:ignore
	echo '<select name="zvc_label"><option value="">All labels</option>';
	foreach ( zv_contact_labels() as $l ) {
		echo '<option value="' . esc_attr( $l ) . '"' . selected( $now, $l, false ) . '>' . esc_html( $l ) . '</option>';
	}
	echo '</select>';
} );

add_filter( 'post_date_column_status', fn( $status, $post ) => 'zv_contact' === $post->post_type ? '' : $status, 10, 2 ); // just the date, not "Published"
add_filter( 'months_dropdown_results', fn( $m, $type ) => 'zv_contact' === $type ? array() : $m, 10, 2 );
add_filter( 'post_row_actions', function ( $actions, $post ) {
	if ( 'zv_contact' === $post->post_type ) {
		unset( $actions['inline hide-if-no-js'], $actions['view'] );
	}
	return $actions;
}, 10, 2 );
add_filter( 'bulk_actions-edit-zv_contact', function ( $a ) {
	unset( $a['edit'] );
	return $a;
} );

/** Buttons above the list: import, download. */
add_action( 'admin_notices', function () {
	$s = get_current_screen();
	if ( ! $s || 'edit-zv_contact' !== $s->id ) {
		return;
	}
	$dl = wp_nonce_url( admin_url( 'admin-post.php?action=zv_contacts_export' ), 'zv_contacts_export' );
	echo '<p style="margin:14px 0 0"><a class="button" href="' . esc_url( admin_url( 'edit.php?post_type=zv_contact&page=zv-contact-import' ) ) . '">Import contacts</a> <a class="button" href="' . esc_url( $dl ) . '">Download all as CSV</a> <span class="description" style="margin-left:8px">Personal details: only Editors and Administrators see this list.</span></p>';
} );

/* ------------------------------------------------------------ one contact */

add_action( 'add_meta_boxes_zv_contact', function () {
	add_meta_box( 'zv_contact_box', 'Contact details', 'zv_contact_box', 'zv_contact', 'normal', 'high' );
} );

function zv_contact_box( $post ) {
	$c = zv_contact( $post->ID );
	wp_nonce_field( 'zv_contact', 'zv_contact_nonce' );
	$f = fn( $label, $name, $value, $type = 'text' ) => '<p><label><b>' . esc_html( $label ) . '</b><br><input type="' . $type . '" class="regular-text" name="zvc[' . $name . ']" value="' . esc_attr( $value ) . '"></label></p>';
	echo '<style>#titlediv{display:none}#zv_contact_box .inside{max-width:640px}</style>';
	echo $f( 'First name', 'first', $c['first'] ) . $f( 'Last name', 'last', $c['last'] ) . $f( 'Email', 'email', $c['email'], 'email' ) . $f( 'Phone or WhatsApp', 'phone', $c['phone'] ); // phpcs:ignore -- escaped above
	echo '<p><label><b>Labels</b><br><input type="text" class="regular-text" name="zvc[labels]" value="' . esc_attr( implode( ', ', $c['labels'] ) ) . '"><br><span class="description">Separate labels with commas, for example: Newsletter, Giveaway.</span></label></p>';
	echo '<p><label><b>Newsletter</b><br><select name="zvc[news]">';
	foreach ( array( '' => 'Not known', 'yes' => 'Subscribed', 'no' => 'Unsubscribed' ) as $k => $l ) {
		echo '<option value="' . esc_attr( $k ) . '"' . selected( $c['news'], $k, false ) . '>' . esc_html( $l ) . '</option>';
	}
	echo '</select><br><span class="description">A note for the team. Changing it here does not change Mailchimp.</span></label></p>';
	echo '<p><label><b>Note</b><br><textarea name="zvc[note]" rows="3" class="large-text">' . esc_textarea( $c['note'] ) . '</textarea></label></p>';
	if ( $c['source'] || $c['lang'] || $c['extra'] ) {
		echo '<h4 style="margin:18px 0 6px">From the import</h4><table class="widefat striped" style="max-width:640px"><tbody>';
		foreach ( array_merge( array_filter( array( 'Came from' => $c['source'], 'Language' => $c['lang'] ) ), $c['extra'] ) as $k => $v ) {
			echo '<tr><td style="width:40%">' . esc_html( $k ) . '</td><td>' . esc_html( $v ) . '</td></tr>';
		}
		echo '</tbody></table>';
	}
}

/** A contact has no title box: its name (or email) is the title. */
add_filter( 'wp_insert_post_empty_content', fn( $empty, $arr ) => 'zv_contact' === ( $arr['post_type'] ?? '' ) ? false : $empty, 10, 2 );
add_filter( 'wp_insert_post_data', function ( $data ) {
	if ( 'zv_contact' === $data['post_type'] && isset( $_POST['zvc'], $_POST['zv_contact_nonce'] ) && wp_verify_nonce( sanitize_key( $_POST['zv_contact_nonce'] ), 'zv_contact' ) ) {
		$in                 = wp_unslash( (array) $_POST['zvc'] ); // phpcs:ignore
		$data['post_title'] = wp_slash( zv_contact_title( array( 'first' => sanitize_text_field( $in['first'] ?? '' ), 'last' => sanitize_text_field( $in['last'] ?? '' ), 'email' => sanitize_email( $in['email'] ?? '' ), 'phone' => sanitize_text_field( $in['phone'] ?? '' ) ) ) );
	}
	return $data;
} );

add_action( 'save_post_zv_contact', function ( $id ) {
	if ( ! isset( $_POST['zv_contact_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['zv_contact_nonce'] ), 'zv_contact' ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( ZV_CONTACT_CAP ) ) {
		return;
	}
	$in = wp_unslash( (array) ( $_POST['zvc'] ?? array() ) ); // phpcs:ignore
	$c  = zv_contact( $id );
	foreach ( array( 'first', 'last', 'phone' ) as $k ) {
		$c[ $k ] = sanitize_text_field( $in[ $k ] ?? '' );
	}
	$c['email']  = sanitize_email( $in['email'] ?? '' );
	$c['labels'] = array_map( 'trim', explode( ',', (string) ( $in['labels'] ?? '' ) ) );
	$c['news']   = in_array( $in['news'] ?? '', array( 'yes', 'no' ), true ) ? $in['news'] : '';
	$c['note']   = sanitize_textarea_field( $in['note'] ?? '' );
	zv_contact_save( $id, $c );
} );

/* ---------------------------------------------------------------- import */

add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=zv_contact', 'Import contacts', 'Import contacts', 'manage_options', 'zv-contact-import', 'zv_contact_import_page' );
} );

function zv_contact_import_page() {
	$k = 'zv_contact_import_' . get_current_user_id();
	$r = get_transient( $k );
	delete_transient( $k );
	?>
	<div class="wrap zv-settings">
		<h1>Import contacts</h1>
		<?php if ( is_array( $r ) ) : ?>
			<div class="notice <?php echo empty( $r['error'] ) ? 'notice-success' : 'notice-error'; ?>"><p><?php echo esc_html( $r['error'] ?? sprintf( 'Added: %d new. Already here: %d (they got their missing details and the label). Skipped: %d without an email or phone.', $r['added'], $r['updated'], $r['bad'] ) ); ?> <?php if ( empty( $r['error'] ) ) : ?><a href="<?php echo esc_url( admin_url( 'edit.php?post_type=zv_contact' ) ); ?>">See the contacts</a><?php endif; ?></p></div>
		<?php endif; ?>
		<p style="max-width:720px">For the people list of the old website. Export the contact list there (or the submissions of a form) as a CSV file and choose that file here. Each row becomes a contact.</p>
		<p style="max-width:720px">Someone who is already here (same email, or same phone when there is no email) is not added twice: missing details are filled in and the label is added. No emails are sent and nothing is added to Mailchimp.</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data" style="max-width:720px">
			<input type="hidden" name="action" value="zv_contact_import">
			<?php wp_nonce_field( 'zv_contact_import' ); ?>
			<table class="form-table" role="presentation">
				<tr><th scope="row"><label for="zvcFile">File</label></th><td><input type="file" name="file" id="zvcFile" accept=".csv,.tsv,.txt,text/csv,text/plain" required><p class="description">The first row holds the column names. Used: email, first and last name (or one name column), phone or WhatsApp, labels, newsletter status, language and the date. Every other column is kept under "From the import".</p></td></tr>
				<tr><th scope="row"><label for="zvcLabel">Label for everyone in this file</label></th><td><input type="text" class="regular-text" name="label" id="zvcLabel" placeholder="For example: Homepage Subscribe"><p class="description">Optional. Handy for a form's submissions, so you can later find these people in the list.</p></td></tr>
				<tr><th scope="row">Newsletter</th><td><label><input type="checkbox" name="subscribed" value="1"> Everyone in this file signed up for the newsletter</label><p class="description">Tick it for the submissions of a newsletter form. Leave it empty for the full contact list: its own column says who is subscribed.</p></td></tr>
			</table>
			<?php submit_button( 'Import contacts' ); ?>
		</form>
	</div>
	<?php
}

/** Existing contacts by email and by phone digits: [ 'e' => [email => id], 'p' => [digits => id] ]. */
function zv_contact_index() {
	global $wpdb;
	$out = array( 'e' => array(), 'p' => array() );
	foreach ( (array) $wpdb->get_results( "SELECT m.post_id, m.meta_key, m.meta_value FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id AND p.post_type = 'zv_contact' AND p.post_status <> 'trash' WHERE m.meta_key IN ('zv_contact_email','zv_contact_phone') AND m.meta_value <> ''" ) as $r ) {
		$out[ 'zv_contact_email' === $r->meta_key ? 'e' : 'p' ][ $r->meta_value ] = (int) $r->post_id;
	}
	return $out;
}

/** One row of a file. 'added', 'updated' or 'bad'. $index is kept up to date. */
function zv_contact_import_row( $row, $label, $subscribed, &$index ) {
	$used = array();
	$last = ''; // the column the last pick came from
	$pick = function ( $names, $not = array() ) use ( $row, &$used, &$last ) {
		foreach ( $row as $col => $value ) {
			foreach ( $names as $n ) {
				if ( $col !== $n && false === strpos( $col, $n ) ) {
					continue;
				}
				foreach ( $not as $x ) {
					if ( false !== strpos( $col, $x ) ) {
						continue 2;
					}
				}
				if ( '' === trim( (string) $value ) ) {
					$used[ $col ] = true; // an empty match: keep looking (Email 1, Email 2)
					continue 2;
				}
				$used[ $col ] = true;
				$last         = $col;
				return trim( (string) $value );
			}
		}
		return '';
	};
	$email = strtolower( sanitize_email( $pick( array( 'mail', 'correo' ), array( 'status', 'subscri', 'consent', 'agree', 'accept' ) ) ) );
	$first = $pick( array( 'first', 'nombre' ), array( 'last' ) );
	$last  = $pick( array( 'last', 'surname', 'apellido' ) );
	if ( '' === $first && '' === $last ) {
		$name  = $pick( array( 'name' ), array( 'company', 'user', 'file' ) );
		$parts = preg_split( '/\s+/', $name, 2 );
		$first = $parts[0] ?? '';
		$last  = $parts[1] ?? '';
	}
	$phone = zv_import_phone( $pick( array( 'phone', 'whatsapp', 'mobile', 'tel', 'móvil', 'movil' ), array( 'status', 'subscri' ) ) );
	$tags  = $pick( array( 'label', 'etiqueta', 'tag' ) );
	$news  = strtolower( $pick( array( 'email subscriber status', 'subscriber status', 'subscri', 'suscri', 'newsletter', 'mailing list', 'boletín', 'boletin' ), array( 'sms', 'phone' ) ) );
	// What the file says about the newsletter: a status word, or a ticked box of a form.
	$told = preg_match( '/unsub/', $news ) ? 'no' : ( preg_match( '/^(sub|yes|true|checked|1$|s[ií]$)/', $news ) ? 'yes' : '' );
	if ( '' !== $news && '' === $told ) {
		unset( $used[ $last ] ); // not a clear yes or no ("Unchecked", "Never subscribed"): kept as it is under "From the import"
	}
	$lang  = $pick( array( 'language', 'idioma' ) );
	$when  = zv_import_time( $pick( array( 'created', 'submission', 'submitted', 'date', 'fecha' ), array( 'update', 'birth', 'activity', 'login' ) ) );
	$from  = $pick( array( 'source' ), array( 'referral' ) );
	if ( ! is_email( $email ) ) {
		$email = '';
	}
	$digits = zv_contact_digits( $phone );
	if ( '' === $email && strlen( $digits ) < 6 ) {
		return 'bad';
	}
	$extra = array();
	foreach ( $row as $col => $value ) {
		$value = trim( (string) $value );
		if ( ! isset( $used[ $col ] ) && '' !== $value && '' !== trim( (string) $col ) && count( $extra ) < 30 ) {
			$extra[ mb_substr( sanitize_text_field( ucfirst( $col ) ), 0, 80 ) ] = mb_substr( sanitize_text_field( $value ), 0, 300 );
		}
	}
	$labels = array_filter( array_map( 'trim', preg_split( '/[,;|]/', $tags ) ), 'strlen' );
	if ( '' !== $label ) {
		$labels[] = $label;
	}
	$state = 'no' === $told ? 'no' : ( $subscribed ? 'yes' : $told ); // "unsubscribed" in the file always wins
	$id    = '' !== $email && isset( $index['e'][ $email ] ) ? $index['e'][ $email ] : ( '' === $email && isset( $index['p'][ $digits ] ) ? $index['p'][ $digits ] : 0 );
	if ( $id ) {
		$c = zv_contact( $id );
		foreach ( array( 'first' => $first, 'last' => $last, 'phone' => $phone, 'lang' => $lang, 'source' => $from ) as $k => $v ) {
			$c[ $k ] = '' !== $c[ $k ] ? $c[ $k ] : sanitize_text_field( $v );
		}
		$c['labels'] = array_merge( $c['labels'], $labels );
		$c['news']   = 'no' === $state || 'no' === $c['news'] ? 'no' : ( 'yes' === $state ? 'yes' : $c['news'] ); // once unsubscribed, a form file does not undo it
		$c['extra']  = $c['extra'] + $extra;
		zv_contact_save( $id, $c );
		if ( $digits ) {
			$index['p'][ $digits ] = $id;
		}
		return 'updated';
	}
	$c  = array_merge( zv_contact_defaults(), array( 'first' => sanitize_text_field( $first ), 'last' => sanitize_text_field( $last ), 'email' => $email, 'phone' => sanitize_text_field( $phone ), 'labels' => $labels, 'news' => $state, 'lang' => sanitize_text_field( $lang ), 'source' => sanitize_text_field( $from ) ?: 'The old website', 'extra' => $extra ) );
	$id = wp_insert_post( wp_slash( array( 'post_type' => 'zv_contact', 'post_status' => 'publish', 'post_title' => zv_contact_title( $c ), 'post_date' => wp_date( 'Y-m-d H:i:s', $when ?: time() ) ) ) );
	if ( ! $id || is_wp_error( $id ) ) {
		return 'bad';
	}
	zv_contact_save( $id, $c );
	if ( '' !== $email ) {
		$index['e'][ $email ] = $id;
	}
	if ( $digits ) {
		$index['p'][ $digits ] = $id;
	}
	return 'added';
}

add_action( 'admin_post_zv_contact_import', function () {
	check_admin_referer( 'zv_contact_import' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Not allowed.', 403 );
	}
	$k    = 'zv_contact_import_' . get_current_user_id();
	$back = function ( $r ) use ( $k ) {
		set_transient( $k, $r, 120 );
		wp_safe_redirect( admin_url( 'edit.php?post_type=zv_contact&page=zv-contact-import' ) );
		exit;
	};
	$file = $_FILES['file'] ?? null; // phpcs:ignore
	if ( ! $file || ! empty( $file['error'] ) || ! is_uploaded_file( $file['tmp_name'] ) ) {
		$back( array( 'error' => 'Please choose a file.' ) );
	}
	if ( $file['size'] > 10 * MB_IN_BYTES ) {
		$back( array( 'error' => 'That file is larger than 10 MB.' ) );
	}
	$rows = zv_csv_rows( $file['tmp_name'] );
	if ( ! $rows ) {
		$back( array( 'error' => 'No rows were found in that file. It needs a first row with column names.' ) );
	}
	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 600 ); // phpcs:ignore
	}
	$label = sanitize_text_field( wp_unslash( $_POST['label'] ?? '' ) ); // phpcs:ignore
	$index = zv_contact_index();
	$res   = array( 'added' => 0, 'updated' => 0, 'bad' => 0 );
	wp_defer_term_counting( true );
	foreach ( $rows as $row ) {
		$res[ zv_contact_import_row( $row, $label, ! empty( $_POST['subscribed'] ), $index ) ]++; // phpcs:ignore
	}
	wp_defer_term_counting( false );
	$back( $res );
} );

/* ---------------------------------------------------------------- export */

add_action( 'admin_post_zv_contacts_export', function () {
	check_admin_referer( 'zv_contacts_export' );
	if ( ! current_user_can( ZV_CONTACT_CAP ) ) {
		wp_die( 'Not allowed.', 403 );
	}
	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="zenvida-contacts-' . wp_date( 'Y-m-d' ) . '.csv"' );
	$f = fopen( 'php://output', 'w' ); // phpcs:ignore
	fwrite( $f, "\xEF\xBB\xBF" ); // phpcs:ignore
	fputcsv( $f, array( 'First name', 'Last name', 'Email', 'Phone', 'Labels', 'Newsletter', 'Language', 'Came from', 'Added', 'Note' ), ',', '"', '\\' );
	$page = 1;
	do {
		$ids = get_posts( array( 'post_type' => 'zv_contact', 'post_status' => 'publish', 'fields' => 'ids', 'posts_per_page' => 500, 'paged' => $page++, 'orderby' => 'ID', 'order' => 'ASC' ) );
		foreach ( $ids as $id ) {
			$c = zv_contact( $id );
			fputcsv( $f, array_map( fn( $v ) => preg_match( '/^[=+\-@]/', (string) $v ) && ! preg_match( '/^\+?[\d\s]+$/', (string) $v ) ? "'" . $v : $v, array( $c['first'], $c['last'], $c['email'], $c['phone'], implode( ', ', $c['labels'] ), array( 'yes' => 'Subscribed', 'no' => 'Unsubscribed' )[ $c['news'] ] ?? '', $c['lang'], $c['source'], get_the_date( 'Y-m-d', $id ), $c['note'] ) ), ',', '"', '\\' );
		}
	} while ( $ids );
	fclose( $f ); // phpcs:ignore
	exit;
} );
