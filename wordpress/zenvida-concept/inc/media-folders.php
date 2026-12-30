<?php
/**
 * Folders for the media library (Media → Library, and every "choose a photo" window).
 *
 * - A folder is a label on a file: "Reflexology", "Events", "Team". The file itself does not move
 *   on the server, so its address stays the same and nothing on the website breaks.
 * - Choose a folder, then upload: the new files go into that folder.
 * - Move files: tick them ("Bulk select") and choose "Move to folder", or open one file and
 *   change its Folder box.
 * - Folders are added on the Library screen and renamed or deleted under Media → Folders.
 *   Deleting a folder never deletes its files.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const ZV_FOLDER      = 'zv_folder';
const ZV_FOLDER_NONE = '-'; // "not in a folder" in filters

add_action( 'init', function () {
	register_taxonomy( ZV_FOLDER, 'attachment', array(
		'labels'                => array(
			'name'              => 'Folders',
			'singular_name'     => 'Folder',
			'menu_name'         => 'Folders',
			'all_items'         => 'All folders',
			'edit_item'         => 'Rename folder',
			'view_item'         => 'See folder',
			'update_item'       => 'Save',
			'add_new_item'      => 'Add a folder',
			'new_item_name'     => 'Folder name',
			'search_items'      => 'Search folders',
			'not_found'         => 'No folders yet.',
			'no_terms'          => 'No folder',
			'back_to_items'     => '← All folders',
			'name_field_description' => 'For example Reflexology, Events or Team.',
		),
		'public'                => false,
		'show_ui'               => true,
		'show_in_menu'          => true,
		'show_admin_column'     => true,
		'show_in_quick_edit'    => false,
		'show_tagcloud'         => false,
		'meta_box_cb'           => false,
		'hierarchical'          => false,
		'rewrite'               => false,
		'query_var'             => ZV_FOLDER,
		'update_count_callback' => '_update_generic_term_count', // count every file, attached to a page or not
		'capabilities'          => array( 'manage_terms' => 'upload_files', 'edit_terms' => 'upload_files', 'delete_terms' => 'upload_files', 'assign_terms' => 'upload_files' ),
	) );
} );

/** Every folder, A to Z: id, slug, name, number of files. */
function zv_folders() {
	$terms = get_terms( array( 'taxonomy' => ZV_FOLDER, 'hide_empty' => false, 'orderby' => 'name' ) );
	$out   = array();
	foreach ( is_array( $terms ) ? $terms : array() as $t ) {
		$out[] = array( 'id' => (int) $t->term_id, 'slug' => (string) $t->slug, 'name' => html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' ), 'count' => (int) $t->count );
	}
	return $out;
}

/** Put files into a folder (term id), or take them out of every folder (0). Returns how many. */
function zv_folder_put( array $ids, $term_id ) {
	$done = 0;
	foreach ( array_unique( array_map( 'absint', $ids ) ) as $id ) {
		if ( $id && 'attachment' === get_post_type( $id ) && current_user_can( 'edit_post', $id ) ) {
			wp_set_object_terms( $id, $term_id ? array( (int) $term_id ) : array(), ZV_FOLDER );
			$done++;
		}
	}
	return $done;
}

/* ------------------------------------------------------------------ filters */

/** "Not in a folder", for a list of query arguments. */
function zv_folder_none_args( $q ) {
	if ( is_array( $q ) && ZV_FOLDER_NONE === ( $q[ ZV_FOLDER ] ?? '' ) ) {
		unset( $q[ ZV_FOLDER ] );
		$q['tax_query'] = array( array( 'taxonomy' => ZV_FOLDER, 'operator' => 'NOT EXISTS' ) ); // phpcs:ignore
	}
	return $q;
}
add_filter( 'ajax_query_attachments_args', 'zv_folder_none_args' ); // grid view and the "choose a photo" windows
add_filter( 'request', function ( $q ) { // list view
	return is_admin() ? zv_folder_none_args( $q ) : $q;
} );

// List view: a Folder box beside the other filters.
add_action( 'restrict_manage_posts', function ( $type ) {
	if ( 'attachment' !== $type || ! zv_folders() ) {
		return;
	}
	$now = sanitize_text_field( wp_unslash( (string) ( $_GET[ ZV_FOLDER ] ?? '' ) ) ); // phpcs:ignore
	echo '<label class="screen-reader-text" for="zv-folder-list">Folder</label><select name="' . esc_attr( ZV_FOLDER ) . '" id="zv-folder-list"><option value="">All folders</option>';
	foreach ( zv_folders() as $f ) {
		echo '<option value="' . esc_attr( $f['slug'] ) . '"' . selected( $now, $f['slug'], false ) . '>' . esc_html( $f['name'] . ' (' . $f['count'] . ')' ) . '</option>';
	}
	echo '<option value="' . esc_attr( ZV_FOLDER_NONE ) . '"' . selected( $now, ZV_FOLDER_NONE, false ) . '>Not in a folder</option></select>';
} );

/* ------------------------------------------------------------------ uploads */

// A file uploaded while a folder is chosen goes into that folder.
add_action( 'add_attachment', function ( $id ) {
	$slug = sanitize_title( wp_unslash( (string) ( $_REQUEST[ ZV_FOLDER ] ?? '' ) ) ); // phpcs:ignore -- the upload itself is checked by WordPress
	if ( '' === $slug || empty( $_FILES ) || ! current_user_can( 'upload_files' ) ) {
		return;
	}
	$t = get_term_by( 'slug', $slug, ZV_FOLDER );
	if ( $t ) {
		wp_set_object_terms( $id, array( (int) $t->term_id ), ZV_FOLDER );
	}
} );

// Media → Add new: a Folder box above the upload area.
add_action( 'pre-upload-ui', function () {
	$screen = get_current_screen();
	if ( ! $screen || 'media' !== $screen->id || ! zv_folders() ) {
		return;
	}
	echo '<p class="zv-folder-up"><label for="zv-folder-up"><b>Folder for these files</b></label> <select id="zv-folder-up" name="zv_folder" form="file-form"><option value="">No folder</option>';
	foreach ( zv_folders() as $f ) {
		echo '<option value="' . esc_attr( $f['slug'] ) . '">' . esc_html( $f['name'] ) . '</option>';
	}
	echo '</select></p>';
} );

/* ------------------------------------------------------------------ one file: the Folder box */

add_filter( 'attachment_fields_to_edit', function ( $fields, $post ) {
	$folders = zv_folders();
	if ( ! $folders ) {
		return $fields;
	}
	$now  = wp_get_object_terms( $post->ID, ZV_FOLDER, array( 'fields' => 'slugs' ) );
	$now  = is_array( $now ) && $now ? (string) $now[0] : '';
	$html = '<select name="attachments[' . (int) $post->ID . '][' . ZV_FOLDER . ']" id="attachments-' . (int) $post->ID . '-' . ZV_FOLDER . '"><option value="">No folder</option>';
	foreach ( $folders as $f ) {
		$html .= '<option value="' . esc_attr( $f['slug'] ) . '"' . selected( $now, $f['slug'], false ) . '>' . esc_html( $f['name'] ) . '</option>';
	}
	$fields[ ZV_FOLDER ] = array( 'label' => 'Folder', 'input' => 'html', 'html' => $html . '</select>', 'show_in_edit' => true, 'show_in_modal' => true );
	return $fields;
}, 20, 2 );

add_filter( 'attachment_fields_to_save', function ( $post, $data ) {
	if ( isset( $data[ ZV_FOLDER ] ) && ! empty( $post['ID'] ) ) {
		$t = '' === (string) $data[ ZV_FOLDER ] ? null : get_term_by( 'slug', sanitize_title( (string) $data[ ZV_FOLDER ] ), ZV_FOLDER );
		zv_folder_put( array( (int) $post['ID'] ), $t ? (int) $t->term_id : 0 );
	}
	return $post;
}, 10, 2 );

/* ------------------------------------------------------------------ many files: move */

// List view: "Move to folder: …" in the Bulk actions box.
add_filter( 'bulk_actions-upload', function ( $acts ) {
	foreach ( zv_folders() as $f ) {
		$acts[ 'zv_folder_' . $f['id'] ] = 'Move to folder: ' . $f['name'];
	}
	if ( zv_folders() ) {
		$acts['zv_folder_0'] = 'Take out of its folder';
	}
	return $acts;
} );
add_filter( 'handle_bulk_actions-upload', function ( $back, $action, $ids ) {
	if ( 0 !== strpos( (string) $action, 'zv_folder_' ) || ! current_user_can( 'upload_files' ) ) {
		return $back;
	}
	$term = absint( substr( (string) $action, 10 ) );
	if ( $term && ! term_exists( $term, ZV_FOLDER ) ) {
		return $back;
	}
	return add_query_arg( 'zv_moved', zv_folder_put( (array) $ids, $term ), remove_query_arg( 'zv_moved', $back ) );
}, 10, 3 );

// Grid view: the "Move to folder" box of Bulk select.
add_action( 'wp_ajax_zv_folder_move', function () {
	check_ajax_referer( 'zv_folders' );
	if ( ! current_user_can( 'upload_files' ) ) {
		wp_send_json_error( 'Not allowed.', 403 );
	}
	$slug = sanitize_text_field( wp_unslash( (string) ( $_POST['folder'] ?? '' ) ) );
	$t    = ZV_FOLDER_NONE === $slug ? null : get_term_by( 'slug', sanitize_title( $slug ), ZV_FOLDER );
	if ( ZV_FOLDER_NONE !== $slug && ! $t ) {
		wp_send_json_error( 'This folder no longer exists.', 404 );
	}
	$done = zv_folder_put( array_map( 'absint', (array) ( $_POST['ids'] ?? array() ) ), $t ? (int) $t->term_id : 0 );
	wp_send_json_success( array( 'moved' => $done, 'folders' => zv_folders() ) );
} );

/* ------------------------------------------------------------------ the folder bar on Media → Library */

add_action( 'all_admin_notices', function () {
	$screen = get_current_screen();
	if ( ! $screen || 'upload' !== $screen->id || ! current_user_can( 'upload_files' ) ) {
		return;
	}
	$now  = sanitize_text_field( wp_unslash( (string) ( $_GET[ ZV_FOLDER ] ?? '' ) ) ); // phpcs:ignore
	$url  = fn( $slug ) => esc_url( '' === $slug ? remove_query_arg( array( ZV_FOLDER, 'zv_moved', 'zv_folder_added', 'paged' ) ) : add_query_arg( ZV_FOLDER, rawurlencode( $slug ), remove_query_arg( array( 'zv_moved', 'zv_folder_added', 'paged' ) ) ) );
	$chip = fn( $slug, $name, $count = null ) => '<a href="' . $url( $slug ) . '" data-folder="' . esc_attr( $slug ) . '"' . ( $now === $slug ? ' class="is-on" aria-current="true"' : '' ) . '>' . esc_html( $name ) . ( null !== $count ? ' <span>' . (int) $count . '</span>' : '' ) . '</a>';
	$all  = zv_folders();
	if ( isset( $_GET['zv_moved'] ) ) { // phpcs:ignore
		echo '<div class="notice notice-success is-dismissible"><p><b>' . (int) $_GET['zv_moved'] . '</b> ' . ( 1 === (int) $_GET['zv_moved'] ? 'file' : 'files' ) . ' moved.</p></div>'; // phpcs:ignore
	}
	echo '<div class="zv-folders" id="zvFolders"><b class="zv-folders-h">Folders</b><nav aria-label="Folders">' . $chip( '', 'All files' ); // phpcs:ignore
	foreach ( $all as $f ) {
		echo $chip( $f['slug'], $f['name'], $f['count'] ); // phpcs:ignore
	}
	if ( $all ) {
		echo $chip( ZV_FOLDER_NONE, 'Not in a folder' ); // phpcs:ignore
	}
	echo '</nav><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="zv-folders-add"><input type="hidden" name="action" value="zv_folder_add">' . wp_nonce_field( 'zv_folder_add', 'zv_nonce', true, false )
		. '<label class="screen-reader-text" for="zv-folder-new">New folder name</label><input type="text" id="zv-folder-new" name="name" maxlength="40" placeholder="New folder name" required> <button class="button">Add folder</button>'
		. ( $all ? ' <a href="' . esc_url( admin_url( 'edit-tags.php?taxonomy=' . ZV_FOLDER . '&post_type=attachment' ) ) . '">Rename or delete folders</a>' : '' ) . '</form>'
		. '<p class="zv-folders-tip">' . ( $all ? 'Choose a folder, then upload: new files go into it. To move files, click <b>Bulk select</b>, tick the files and choose <b>Move to folder</b>.' : 'Folders keep your photos tidy, for example one for Reflexology and one for Events. Type a name and click <b>Add folder</b>.' ) . '</p></div>';
} );

add_action( 'admin_post_zv_folder_add', function () {
	check_admin_referer( 'zv_folder_add', 'zv_nonce' );
	if ( ! current_user_can( 'upload_files' ) ) {
		wp_die( 'Not allowed.', 403 );
	}
	$name = sanitize_text_field( wp_unslash( (string) ( $_POST['name'] ?? '' ) ) );
	$slug = '';
	if ( '' !== $name ) {
		$had  = term_exists( $name, ZV_FOLDER );
		$term = $had ?: wp_insert_term( $name, ZV_FOLDER );
		if ( ! is_wp_error( $term ) ) {
			$t    = get_term( (int) $term['term_id'], ZV_FOLDER );
			$slug = $t && ! is_wp_error( $t ) ? $t->slug : '';
		}
	}
	wp_safe_redirect( $slug ? add_query_arg( ZV_FOLDER, rawurlencode( $slug ), admin_url( 'upload.php' ) ) : admin_url( 'upload.php' ) );
	exit;
} );

/* ------------------------------------------------------------------ Media → Folders: a simpler screen */

add_filter( 'manage_edit-' . ZV_FOLDER . '_columns', fn( $c ) => array( 'cb' => $c['cb'] ?? '', 'name' => 'Folder', 'posts' => 'Files' ) );
add_action( ZV_FOLDER . '_pre_add_form', function () {
	echo '<p class="zv-folders-tip" style="max-width:640px">A folder is a label for your files. Deleting a folder does <b>not</b> delete its files: they stay in the library, without a folder.</p>';
} );
add_filter( 'manage_media_columns', function ( $c ) { // list view: "Folders" column → "Folder"
	if ( isset( $c[ 'taxonomy-' . ZV_FOLDER ] ) ) {
		$c[ 'taxonomy-' . ZV_FOLDER ] = 'Folder';
	}
	return $c;
} );

/* ------------------------------------------------------------------ script and styles */

function zv_folders_css() {
	return '.zv-folders{margin:14px 20px 4px 2px;padding:14px 16px;background:#fff;border:1px solid #dcdcde;border-radius:10px}'
		. '.zv-folders-h{display:block;font-size:14px;margin:0 0 8px}'
		. '.zv-folders nav{display:flex;flex-wrap:wrap;gap:8px;margin:0 0 12px}'
		. '.zv-folders nav a{display:inline-flex;align-items:center;gap:8px;padding:6px 14px;border:1px solid #c3c4c7;border-radius:20px;background:#f6f7f7;color:#1d2327;text-decoration:none;font-size:14px}'
		. '.zv-folders nav a:hover{border-color:#2271b1;color:#135e96}'
		. '.zv-folders nav a.is-on{background:#1d2327;border-color:#1d2327;color:#fff}'
		. '.zv-folders nav a span{font-size:12px;opacity:.7}'
		. '.zv-folders-add{display:flex;flex-wrap:wrap;align-items:center;gap:8px;margin:0}'
		. '.zv-folders-add input[type=text]{min-width:220px}'
		. '.zv-folders-tip{margin:10px 0 0;color:#50575e;font-size:13px}'
		. '.zv-folder-up{margin:0 0 14px;font-size:14px}'
		// WordPress hides and shows the toolbar's own boxes with inline styles when Bulk select starts and ends: !important keeps this one in step.
		. '.media-toolbar:not(.media-toolbar-mode-select) .zv-folder-move{display:none!important}'
		. '.media-toolbar-mode-select .zv-folder-move{display:inline-block!important;margin:11px 12px 0 0;max-width:220px;height:32px}'
		. '.media-toolbar-secondary .zv-folder-filter{max-width:200px}'
		. '.taxonomy-' . ZV_FOLDER . ' .term-slug-wrap,.taxonomy-' . ZV_FOLDER . ' .term-description-wrap,.taxonomy-' . ZV_FOLDER . ' .term-parent-wrap,.taxonomy-' . ZV_FOLDER . ' .tagcloud{display:none}';
}

function zv_folders_script( array $deps = array( 'jquery' ) ) {
	if ( wp_script_is( 'zv-folders', 'enqueued' ) ) {
		return;
	}
	$file = '/assets/js/media-folders.js';
	wp_enqueue_script( 'zv-folders', get_template_directory_uri() . $file, $deps, ZV_VERSION . '.' . filemtime( get_template_directory() . $file ), true );
	wp_localize_script( 'zv-folders', 'ZV_FOLDERS', array(
		'list'  => zv_folders(),
		'now'   => is_admin() ? sanitize_text_field( wp_unslash( (string) ( $_GET[ ZV_FOLDER ] ?? '' ) ) ) : '', // phpcs:ignore
		'none'  => ZV_FOLDER_NONE,
		'ajax'  => admin_url( 'admin-ajax.php' ),
		'nonce' => wp_create_nonce( 'zv_folders' ),
		't'     => array( 'all' => 'All folders', 'none' => 'Not in a folder', 'label' => 'Folder', 'by' => 'Filter by folder', 'move' => 'Move to folder…', 'out' => 'Take out of its folder', 'moved' => 'Moved', 'fail' => 'Could not move. Try again.' ),
	) );
}

// Wherever the media library can open: the Library screen, the editor, the theme's own photo pickers.
add_action( 'wp_enqueue_media', function () {
	if ( ! is_admin() || ! current_user_can( 'upload_files' ) ) {
		return;
	}
	zv_folders_script( array( 'jquery', 'media-views' ) );
	wp_add_inline_style( 'media-views', zv_folders_css() );
} );
add_action( 'admin_enqueue_scripts', function ( $hook ) {
	$screen = get_current_screen();
	if ( 'media-new.php' === $hook ) {
		zv_folders_script();
	}
	if ( in_array( $hook, array( 'upload.php', 'media-new.php' ), true ) || ( $screen && ZV_FOLDER === $screen->taxonomy ) ) {
		wp_add_inline_style( 'common', zv_folders_css() );
	}
} );
