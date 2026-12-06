<?php
/**
 * Theme assets importer and Media Library cleanup for the SyncBooking Hospitality theme.
 *
 * These two features used to live in the theme. WordPress.org does not allow demo
 * imports, external calls or site-wide media management inside a theme, so they were
 * moved here (theme review ticket #292974). Option names, meta keys, job state and the
 * uploads/syncbooking-theme/<subtheme>/ layout are unchanged: a site that imported with
 * the theme keeps everything it already has.
 *
 * @package SyncBooking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SYNCBOOKING_TA_OPTION', 'syncbooking_theme_options' );
define( 'SYNCBOOKING_TA_MEDIA_OPTION', 'syncbooking_theme_media_imports' );
define( 'SYNCBOOKING_TA_JOB_PREFIX', 'syncbooking_theme_assets_import_job_' );
define( 'SYNCBOOKING_TA_DOWNLOAD_CHUNK', 2097152 );
define( 'SYNCBOOKING_TA_EXTRACT_BATCH', 30 );
define( 'SYNCBOOKING_TA_REGISTER_BATCH', 20 );

/** The theme's saved settings, read straight from its own option. */
function syncbooking_ta_get_options() {
	$options = get_option( SYNCBOOKING_TA_OPTION, array() );
	return is_array( $options ) ? $options : array();
}

/** Which subtheme the theme is currently showing. */
function syncbooking_ta_active_subtheme_key() {
	$options = syncbooking_ta_get_options();
	$key     = isset( $options['subtheme'] ) ? sanitize_key( $options['subtheme'] ) : '';
	return preg_match( '/^theme[0-9]{2,}$/', $key ) ? $key : 'theme01';
}

/** True when the SyncBooking Hospitality theme (or a child of it) is active. */
function syncbooking_ta_theme_is_active() {
	$theme = wp_get_theme();
	if ( ! $theme ) {
		return false;
	}
	$names = array( (string) $theme->get( 'Name' ), (string) $theme->get_template() );
	foreach ( $names as $name ) {
		if ( false !== stripos( $name, 'syncbooking' ) ) {
			return true;
		}
	}
	return false;
}

function syncbooking_ta_remote_assets_zip_url( $subtheme_key = '' ) {
	$key = $subtheme_key ? sanitize_key( $subtheme_key ) : syncbooking_ta_active_subtheme_key();
	$urls = array(
		'theme01' => 'https://syncbooking.com/clone-theme/theme-01/assets.zip',
		'theme02' => 'https://syncbooking.com/clone-theme/theme-02/assets.zip',
		'theme03' => 'https://syncbooking.com/clone-theme/theme-03/assets.zip',
	);

	return isset( $urls[ $key ] ) ? $urls[ $key ] : '';
}

function syncbooking_ta_remote_assets_base_url( $subtheme_key = '' ) {
	$key = $subtheme_key ? sanitize_key( $subtheme_key ) : syncbooking_ta_active_subtheme_key();
	$bases = array(
		'theme01' => 'https://syncbooking.com/clone-theme/theme-01/',
		'theme02' => 'https://syncbooking.com/clone-theme/theme-02/',
		'theme03' => 'https://syncbooking.com/clone-theme/theme-03/',
	);

	return isset( $bases[ $key ] ) ? $bases[ $key ] : '';
}

function syncbooking_ta_register_upload_assets( $directory, $subtheme_key ) {
	if ( ! function_exists( 'wp_insert_attachment' ) || ! is_dir( $directory ) ) {
		return;
	}

	require_once ABSPATH . 'wp-admin/includes/image.php';

	$iterator = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $directory, RecursiveDirectoryIterator::SKIP_DOTS ) );
	foreach ( $iterator as $file ) {
		if ( ! $file->isFile() ) {
			continue;
		}

		syncbooking_ta_register_upload_asset_file( $file->getPathname(), $directory, $subtheme_key );
	}
}

/**
 * Register one extracted asset image in the Media Library.
 *
 * $registered_lookup, when passed (an array used as a set keyed by normalized
 * '_syncthemehosp_bundled_media_path' value), lets the caller pre-resolve which files are
 * already registered with a single batch query instead of one get_posts() per
 * file. When null, the per-file query is used (back-compat).
 */
function syncbooking_ta_register_upload_asset_file( $path, $directory, $subtheme_key, $registered_lookup = null ) {
	if ( ! function_exists( 'wp_insert_attachment' ) || ! is_file( $path ) ) {
		return 'ignored';
	}

	$type = wp_check_filetype( $path );
	if ( empty( $type['type'] ) || 0 !== strpos( $type['type'], 'image/' ) ) {
		return 'ignored';
	}

	// Registering an image here also runs wp_generate_attachment_metadata(),
	// which writes WordPress's own "-{width}x{height}" resized copies as
	// sibling files in this same directory. Without this guard, the next time
	// this scan runs it finds those resized copies too, has no record of
	// THEM specifically (only the original was ever registered), and
	// re-imports each one as if it were a brand new source image - which
	// then gets its own resized copies generated, compounding with every
	// re-run. None of the theme's bundled asset filenames use this pattern,
	// so it's safe to treat any file matching it as an already-generated
	// derivative rather than a genuine asset.
	if ( preg_match( '/-\d+x\d+\.[A-Za-z0-9]+$/', wp_basename( $path ) ) ) {
		return 'ignored';
	}

	require_once ABSPATH . 'wp-admin/includes/image.php';

	$relative = wp_normalize_path( trim( $subtheme_key . '/' . str_replace( trailingslashit( $directory ), '', $path ), '/' ) );

	if ( is_array( $registered_lookup ) ) {
		if ( isset( $registered_lookup[ $relative ] ) ) {
			return 'skipped';
		}
	} else {
		$existing = get_posts( array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'posts_per_page' => 1,
			'meta_key'       => '_syncthemehosp_bundled_media_path',
			'meta_value'     => $relative,
			'fields'         => 'ids',
		) );

		if ( $existing ) {
			return 'skipped';
		}
	}

	$attachment_id = wp_insert_attachment( array(
		'post_mime_type' => $type['type'],
		'post_title'     => sanitize_file_name( pathinfo( $path, PATHINFO_FILENAME ) ),
		'post_content'   => '',
		'post_status'    => 'inherit',
	), $path );

	if ( is_wp_error( $attachment_id ) ) {
		return 'failed';
	}

	update_post_meta( $attachment_id, '_syncthemehosp_bundled_media_path', $relative );
	// WordPress's resized copies are the responsive srcset candidates, so they
	// are generated here as for any upload. The re-import compounding that
	// once made this dangerous is closed off above: -WxH files are never taken
	// for new source images, and an original already registered is skipped.
	// The big-image threshold stays off so the attachment keeps pointing at
	// the original file the templates load by URL (no -scaled substitute).
	add_filter( 'big_image_size_threshold', '__return_false', 999 );
	wp_update_attachment_metadata( $attachment_id, wp_generate_attachment_metadata( $attachment_id, $path ) );
	remove_filter( 'big_image_size_threshold', '__return_false', 999 );

	return 'registered';
}

/**
 * Build a set (keyed by normalized relative path) of the bundled-media files in
 * $rel_paths that are already registered, using a single query for the whole batch.
 */
function syncbooking_ta_assets_import_registered_lookup( $rel_paths ) {
	global $wpdb;
	$rel_paths = array_values( array_filter( array_map( 'strval', (array) $rel_paths ) ) );
	if ( ! $rel_paths || ! isset( $wpdb ) ) {
		return array();
	}

	$placeholders = implode( ',', array_fill( 0, count( $rel_paths ), '%s' ) );
	$sql = $wpdb->prepare(
		"SELECT meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_syncthemehosp_bundled_media_path' AND meta_value IN ( $placeholders )", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rel_paths
	);
	$found = $wpdb->get_col( $sql ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

	$lookup = array();
	foreach ( (array) $found as $value ) {
		$lookup[ $value ] = true;
	}

	return $lookup;
}

function syncbooking_ta_assets_import_job_option( $subtheme_key ) {
	return SYNCBOOKING_TA_JOB_PREFIX . sanitize_key( $subtheme_key );
}

function syncbooking_ta_get_assets_import_job( $subtheme_key ) {
	$key = sanitize_key( $subtheme_key );
	$options = syncbooking_ta_get_options();
	if ( isset( $options['assets_import_jobs'][ $key ] ) && is_array( $options['assets_import_jobs'][ $key ] ) ) {
		return $options['assets_import_jobs'][ $key ];
	}

	$legacy = get_option( syncbooking_ta_assets_import_job_option( $key ), array() );
	return is_array( $legacy ) ? $legacy : array();
}

function syncbooking_ta_update_assets_import_job( $subtheme_key, $job ) {
	$key = sanitize_key( $subtheme_key );
	$options = syncbooking_ta_get_options();
	if ( ! isset( $options['assets_import_jobs'] ) || ! is_array( $options['assets_import_jobs'] ) ) {
		$options['assets_import_jobs'] = array();
	}
	$options['assets_import_jobs'][ $key ] = $job;
	update_option( SYNCBOOKING_TA_OPTION, $options );
	delete_option( syncbooking_ta_assets_import_job_option( $key ) );
}

function syncbooking_ta_delete_assets_import_job( $subtheme_key ) {
	$key = sanitize_key( $subtheme_key );
	$options = syncbooking_ta_get_options();
	if ( isset( $options['assets_import_jobs'][ $key ] ) ) {
		unset( $options['assets_import_jobs'][ $key ] );
		update_option( SYNCBOOKING_TA_OPTION, $options );
	}
	delete_option( syncbooking_ta_assets_import_job_option( $key ) );
}

function syncbooking_ta_assets_import_uploads_path_allowed( $path ) {
	$uploads = wp_get_upload_dir();
	if ( ! empty( $uploads['error'] ) ) {
		return false;
	}

	$base = wp_normalize_path( trailingslashit( $uploads['basedir'] ) );
	$path = wp_normalize_path( $path );

	return 0 === strpos( $path, $base );
}

function syncbooking_ta_assets_import_error_response( $message ) {
	wp_send_json_error( array(
		'message' => $message,
	) );
}

function syncbooking_ta_assets_import_progress( $job ) {
	$stage = isset( $job['stage'] ) ? $job['stage'] : 'download';
	if ( 'download' === $stage ) {
		$total = ! empty( $job['total_bytes'] ) ? absint( $job['total_bytes'] ) : 0;
		$done = ! empty( $job['bytes_downloaded'] ) ? absint( $job['bytes_downloaded'] ) : 0;
		$download_percent = $total > 0 ? min( 1, $done / $total ) : 0;
		return min( 50, (int) floor( $download_percent * 50 ) );
	}

	if ( 'extract' === $stage ) {
		$total = ! empty( $job['total_entries'] ) ? absint( $job['total_entries'] ) : 1;
		$done = ! empty( $job['extract_index'] ) ? absint( $job['extract_index'] ) : 0;
		return 50 + min( 35, (int) floor( min( 1, $done / max( 1, $total ) ) * 35 ) );
	}

	if ( 'register' === $stage ) {
		$total = ! empty( $job['register_total'] ) ? absint( $job['register_total'] ) : 1;
		$done = ! empty( $job['register_index'] ) ? absint( $job['register_index'] ) : 0;
		return 85 + min( 14, (int) floor( min( 1, $done / max( 1, $total ) ) * 14 ) );
	}

	return 'complete' === $stage ? 100 : 0;
}

function syncbooking_ta_assets_import_response_data( $job, $message, $done = false ) {
	return array(
		'done'             => (bool) $done,
		'job_id'           => $job['id'] ?? '',
		'stage'            => $job['stage'] ?? '',
		'message'          => $message,
		'progress'         => $done ? 100 : syncbooking_ta_assets_import_progress( $job ),
		'bytes_downloaded' => absint( $job['bytes_downloaded'] ?? 0 ),
		'total_bytes'      => absint( $job['total_bytes'] ?? 0 ),
		'extract_index'    => absint( $job['extract_index'] ?? 0 ),
		'total_entries'    => absint( $job['total_entries'] ?? 0 ),
		'register_index'   => absint( $job['register_index'] ?? 0 ),
		'register_total'   => absint( $job['register_total'] ?? 0 ),
		'extracted'        => absint( $job['extracted'] ?? 0 ),
		'unchanged'        => absint( $job['unchanged'] ?? 0 ),
		'registered'       => absint( $job['registered'] ?? 0 ),
		'skipped'          => absint( $job['skipped'] ?? 0 ),
		'failed'           => count( $job['failed'] ?? array() ),
	);
}

function syncbooking_ta_assets_import_collect_files( $directory ) {
	$files = array();
	if ( ! is_dir( $directory ) ) {
		return $files;
	}

	$base = trailingslashit( $directory );
	$iterator = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $directory, RecursiveDirectoryIterator::SKIP_DOTS ) );
	foreach ( $iterator as $file ) {
		if ( $file->isFile() ) {
			$relative = str_replace( $base, '', $file->getPathname() );
			$files[] = wp_normalize_path( $relative );
		}
	}

	sort( $files );

	return $files;
}

function syncbooking_ta_assets_import_prepare_extract( &$job ) {
	$zip = new ZipArchive();
	$open_result = $zip->open( $job['zip_path'] );
	if ( true !== $open_result ) {
		// Surface enough detail to diagnose *why* - the actual file size on disk
		// vs what the server reported (reveals truncation, or the remote file
		// changing mid-download) and the raw ZipArchive error code (reveals
		// whether it isn't a zip at all vs. a consistency/CRC failure) - rather
		// than only the generic message, which gives no way to tell those apart
		// after the fact.
		$actual_size = file_exists( $job['zip_path'] ) ? filesize( $job['zip_path'] ) : false;
		return new WP_Error(
			'sbt_zip_open_failed',
			sprintf(
				/* translators: 1: ZipArchive error code, 2: actual file size in bytes or "missing", 3: expected total size in bytes */
				__( 'The downloaded assets.zip could not be opened (code %1$s, size %2$s of %3$s bytes expected).', 'syncbooking' ),
				$open_result,
				false === $actual_size ? 'missing' : $actual_size,
				absint( $job['total_bytes'] ?? 0 )
			)
		);
	}

	$job['stage'] = 'extract';
	$job['extract_index'] = 0;
	$job['total_entries'] = absint( $zip->numFiles );
	$zip->close();

	return true;
}

/**
 * Entries of the zip that must not be extracted: the stylesheets and scripts.
 *
 * The zip is the design package, so it also carries syncbooking_site.css/js and
 * syncbooking_bar.css/js. The theme loads those from its own package and this plugin
 * from its own folder, so a copy in uploads is dead weight: it is skipped here and,
 * with the same rule, in the verification that compares the zip with the disk.
 */
function syncbooking_ta_assets_import_skip_entry( $name ) {
	return (bool) preg_match( '/\.(css|js|map)$/i', (string) $name );
}

function syncbooking_ta_assets_import_extract_zip_entry( ZipArchive $zip, $index, $target_base ) {
	$name = (string) $zip->getNameIndex( $index );
	$name = str_replace( '\\', '/', $name );
	$name = ltrim( $name, '/' );

	if ( '' === $name || false !== strpos( $name, '../' ) || '..' === basename( $name ) || preg_match( '/^[A-Za-z]:/', $name ) ) {
		return 'failed';
	}

	if ( '/' === substr( $name, -1 ) ) {
		wp_mkdir_p( trailingslashit( $target_base ) . $name );
		return 'ignored';
	}

	if ( syncbooking_ta_assets_import_skip_entry( $name ) ) {
		return 'ignored';
	}

	$target = trailingslashit( $target_base ) . $name;
	if ( ! syncbooking_ta_assets_import_uploads_path_allowed( $target ) ) {
		return 'failed';
	}

	// Skip files that are already present and identical to the zip entry (same size
	// and modified time). This avoids rewriting thousands of unchanged images on
	// every re-import. The extracted file is stamped below with the entry's mtime,
	// so this comparison stays stable across subsequent imports.
	$stat        = $zip->statIndex( $index );
	$entry_size  = ( is_array( $stat ) && isset( $stat['size'] ) ) ? (int) $stat['size'] : -1;
	$entry_mtime = ( is_array( $stat ) && isset( $stat['mtime'] ) ) ? (int) $stat['mtime'] : 0;
	if ( $entry_size >= 0 && $entry_mtime > 0 && is_file( $target )
		&& (int) filesize( $target ) === $entry_size
		&& (int) filemtime( $target ) === $entry_mtime ) {
		return 'unchanged';
	}

	wp_mkdir_p( dirname( $target ) );
	$contents = $zip->getFromName( $name );
	if ( false === $contents ) {
		return 'failed';
	}

	$filesystem = syncbooking_ta_assets_import_filesystem();
	if ( ! $filesystem || ! $filesystem->put_contents( $target, $contents, FS_CHMOD_FILE ) ) {
		return 'failed';
	}

	// Stamp the file with the zip entry's mtime so future imports detect it as
	// unchanged (size + mtime match) and skip the rewrite.
	if ( $entry_mtime > 0 ) {
		$filesystem->touch( $target, $entry_mtime );
	}

	return 'extracted';
}

/**
 * Lazily initialised WP_Filesystem instance for the assets importer, used
 * instead of raw fopen()/fwrite() to extract demo images to uploads.
 */
function syncbooking_ta_assets_import_filesystem() {
	global $wp_filesystem;

	if ( $wp_filesystem instanceof WP_Filesystem_Base ) {
		return $wp_filesystem;
	}

	if ( ! function_exists( 'WP_Filesystem' ) ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
	}

	return WP_Filesystem() ? $wp_filesystem : null;
}

function syncbooking_ta_assets_import_download_step( &$job ) {
	$start = absint( $job['bytes_downloaded'] ?? 0 );
	$chunk = max( 262144, absint( apply_filters( 'sbt_assets_import_download_chunk', SYNCBOOKING_TA_DOWNLOAD_CHUNK ) ) );
	$end = $start + $chunk - 1;
	$response = wp_remote_get( $job['url'], array(
		'timeout'     => 25,
		'redirection' => 3,
		'headers'     => array(
			'Range' => 'bytes=' . $start . '-' . $end,
		),
	) );

	if ( is_wp_error( $response ) ) {
		return $response;
	}

	$code = absint( wp_remote_retrieve_response_code( $response ) );
	if ( 206 !== $code ) {
		return new WP_Error( 'sbt_range_not_supported', __( 'The online assets.zip server must support HTTP byte ranges for the progressive importer.', 'syncbooking' ) );
	}

	$body = wp_remote_retrieve_body( $response );
	if ( '' === $body ) {
		return new WP_Error( 'sbt_empty_range', __( 'The online assets.zip returned an empty chunk.', 'syncbooking' ) );
	}

	$filesystem = syncbooking_ta_assets_import_filesystem();
	if ( ! $filesystem ) {
		return new WP_Error( 'sbt_filesystem_unavailable', __( 'The filesystem API could not be initialised.', 'syncbooking' ) );
	}

	// Each chunk is written to its own small file (one put_contents() call, no
	// append) instead of repeatedly appending to a single growing file - which
	// would need WP_Filesystem to re-read and rewrite the whole thing on every
	// single step, since it has no append mode. The chunks are stitched
	// together into the final zip once, when the download completes.
	$chunk_index = absint( $job['chunk_count'] ?? 0 );
	$chunk_path = $job['zip_path'] . '.part' . $chunk_index;
	if ( ! $filesystem->put_contents( $chunk_path, $body, FS_CHMOD_FILE ) ) {
		return new WP_Error( 'sbt_zip_write_failed', __( 'The assets.zip chunk could not be written to uploads.', 'syncbooking' ) );
	}
	$job['chunk_count'] = $chunk_index + 1;

	$content_range = wp_remote_retrieve_header( $response, 'content-range' );
	if ( $content_range && preg_match( '/bytes\s+(\d+)-(\d+)\/(\d+)/i', $content_range, $matches ) ) {
		$job['bytes_downloaded'] = absint( $matches[2] ) + 1;
		$job['total_bytes'] = absint( $matches[3] );
	} else {
		$job['bytes_downloaded'] = $start + strlen( $body );
	}

	if ( ! empty( $job['total_bytes'] ) && absint( $job['bytes_downloaded'] ) >= absint( $job['total_bytes'] ) ) {
		$assembled = syncbooking_ta_assets_import_assemble_chunks( $job, $filesystem );
		if ( is_wp_error( $assembled ) ) {
			return $assembled;
		}

		$prepared = syncbooking_ta_assets_import_prepare_extract( $job );
		if ( is_wp_error( $prepared ) ) {
			return $prepared;
		}
	}

	return true;
}

/**
 * Stitches the per-chunk files written by syncbooking_ta_assets_import_download_step()
 * into the final zip_path in one put_contents() call, then removes the chunk
 * files. Runs once, when the download completes - a bounded, one-time cost
 * instead of the repeated whole-file rewrite a naive append emulation would
 * need on every chunk.
 */
function syncbooking_ta_assets_import_assemble_chunks( &$job, $filesystem ) {
	$chunk_count = absint( $job['chunk_count'] ?? 0 );

	// The final put_contents() call needs the complete assets.zip in memory at
	// once (WP_Filesystem has no streaming/append API) - raise the memory
	// limit the way WordPress core does for other large admin-side file
	// operations, instead of risking a silently truncated multi-ten-megabyte
	// package on hosts with a low default limit.
	wp_raise_memory_limit( 'admin' );

	// Concatenate incrementally and drop each chunk's string as soon as it is
	// folded in, rather than keeping every chunk plus the joined result alive
	// at once (what an array-of-chunks + implode() would do) - roughly halves
	// the peak memory needed to assemble the file.
	$assembled = '';
	for ( $i = 0; $i < $chunk_count; $i++ ) {
		$chunk_body = $filesystem->get_contents( $job['zip_path'] . '.part' . $i );
		if ( false === $chunk_body ) {
			return new WP_Error( 'sbt_zip_chunk_missing', __( 'A downloaded assets.zip chunk could not be read.', 'syncbooking' ) );
		}
		$assembled .= $chunk_body;
		unset( $chunk_body );
	}

	if ( ! empty( $job['total_bytes'] ) && strlen( $assembled ) !== absint( $job['total_bytes'] ) ) {
		return new WP_Error(
			'sbt_zip_size_mismatch',
			sprintf(
				/* translators: 1: assembled size in bytes, 2: expected total size in bytes */
				__( 'The assembled assets.zip size (%1$s bytes) does not match what the server reported (%2$s bytes) - the source file likely changed while it was being downloaded. Please try again.', 'syncbooking' ),
				strlen( $assembled ),
				absint( $job['total_bytes'] )
			)
		);
	}

	if ( ! $filesystem->put_contents( $job['zip_path'], $assembled, FS_CHMOD_FILE ) ) {
		return new WP_Error( 'sbt_zip_write_failed', __( 'The assembled assets.zip could not be written to uploads.', 'syncbooking' ) );
	}
	unset( $assembled );

	for ( $i = 0; $i < $chunk_count; $i++ ) {
		$filesystem->delete( $job['zip_path'] . '.part' . $i );
	}

	return true;
}

/**
 * Cross-checks the zip's own file list against what actually ended up on
 * disk once extraction finishes. The per-entry extraction loop already
 * reports extracted/unchanged/failed per file, but that only covers entries
 * it actually iterated - it can't catch a zip that silently had fewer
 * usable entries than expected (e.g. downloaded mid-write on the origin, so
 * ZipArchive::open() succeeds but the archive is truncated part-way
 * through its file list). Comparing "every non-directory name in the zip"
 * against "every file collected from target_base" surfaces that gap
 * explicitly instead of the import quietly reporting success on a partial
 * archive.
 */
function syncbooking_ta_assets_import_verify_extraction( &$job ) {
	$zip = new ZipArchive();
	if ( true !== $zip->open( $job['zip_path'] ) ) {
		return;
	}

	$zip_names = array();
	for ( $i = 0, $n = $zip->numFiles; $i < $n; $i++ ) {
		$name = (string) $zip->getNameIndex( $i );
		$name = str_replace( '\\', '/', $name );
		$name = ltrim( $name, '/' );
		if ( '' === $name || '/' === substr( $name, -1 ) ) {
			continue; // directory entry, not a file.
		}
		if ( false !== strpos( $name, '../' ) || '..' === basename( $name ) || preg_match( '/^[A-Za-z]:/', $name ) ) {
			continue; // same unsafe-path filter syncbooking_ta_assets_import_extract_zip_entry() applies.
		}
		if ( syncbooking_ta_assets_import_skip_entry( $name ) ) {
			continue; // stylesheets and scripts are never extracted, so they cannot be missing.
		}
		$zip_names[] = $name;
	}
	$zip->close();

	$disk_files = isset( $job['register_files'] ) && is_array( $job['register_files'] ) ? $job['register_files'] : array();
	$disk_set = array_flip( $disk_files );

	$missing = array();
	foreach ( $zip_names as $name ) {
		if ( ! isset( $disk_set[ $name ] ) ) {
			$missing[] = $name;
		}
	}

	$job['verify'] = array(
		'zip_entries'   => count( $zip_names ),
		'disk_files'    => count( $disk_files ),
		'missing_total' => count( $missing ),
		'missing'       => array_slice( $missing, 0, 50 ),
	);
}

function syncbooking_ta_assets_import_extract_step( &$job ) {
	$zip = new ZipArchive();
	$open_result = $zip->open( $job['zip_path'] );
	if ( true !== $open_result ) {
		// Same diagnostic detail as syncbooking_ta_assets_import_prepare_extract() - this is
		// a separate ZipArchive::open() call on a later request (extraction is
		// batched across steps), so it needs its own error detail rather than
		// silently falling back to the generic message.
		$actual_size = file_exists( $job['zip_path'] ) ? filesize( $job['zip_path'] ) : false;
		return new WP_Error(
			'sbt_zip_open_failed',
			sprintf(
				/* translators: 1: ZipArchive error code, 2: actual file size in bytes or "missing", 3: expected total size in bytes */
				__( 'The downloaded assets.zip could not be opened (code %1$s, size %2$s of %3$s bytes expected).', 'syncbooking' ),
				$open_result,
				false === $actual_size ? 'missing' : $actual_size,
				absint( $job['total_bytes'] ?? 0 )
			)
		);
	}

	$batch = max( 1, absint( apply_filters( 'sbt_assets_import_extract_batch', SYNCBOOKING_TA_EXTRACT_BATCH ) ) );
	$index = absint( $job['extract_index'] ?? 0 );
	$total = absint( $job['total_entries'] ?? $zip->numFiles );
	$limit = min( $total, $index + $batch );

	for ( ; $index < $limit; $index++ ) {
		$result = syncbooking_ta_assets_import_extract_zip_entry( $zip, $index, $job['target_base'] );
		if ( 'extracted' === $result ) {
			$job['extracted'] = absint( $job['extracted'] ?? 0 ) + 1;
		} elseif ( 'unchanged' === $result ) {
			$job['unchanged'] = absint( $job['unchanged'] ?? 0 ) + 1;
		} elseif ( 'failed' === $result ) {
			$job['failed'][] = $zip->getNameIndex( $index );
		}
	}

	$job['extract_index'] = $index;
	$zip->close();

	if ( $index >= $total ) {
		$files = syncbooking_ta_assets_import_collect_files( $job['target_base'] );
		$job['stage'] = 'register';
		$job['register_files'] = $files;
		$job['register_total'] = count( $files );
		$job['register_index'] = 0;
		syncbooking_ta_assets_import_verify_extraction( $job );
	}

	return true;
}

function syncbooking_ta_assets_import_register_step( &$job ) {
	$files = isset( $job['register_files'] ) && is_array( $job['register_files'] ) ? $job['register_files'] : array();
	$total = count( $files );
	$index = absint( $job['register_index'] ?? 0 );
	$batch = max( 1, absint( apply_filters( 'sbt_assets_import_register_batch', SYNCBOOKING_TA_REGISTER_BATCH ) ) );
	$limit = min( $total, $index + $batch );

	// Resolve which files in this batch are already in the Media Library with a
	// single query, so the per-file registration check is an in-memory lookup
	// instead of one DB query per file (huge win when re-importing ~5800 files).
	$rel_paths = array();
	for ( $i = $index; $i < $limit; $i++ ) {
		$rel_paths[] = wp_normalize_path( trim( $job['subtheme'] . '/' . $files[ $i ], '/' ) );
	}
	$registered_lookup = syncbooking_ta_assets_import_registered_lookup( $rel_paths );

	// Registering now also writes the resized copies, which takes real time
	// per image: stop a step after ~8 seconds so it stays well under the
	// gateway timeout, and carry on from the same file on the next step.
	$step_started = microtime( true );
	$step_first   = $index;
	for ( ; $index < $limit; $index++ ) {
		if ( $index > $step_first && ( microtime( true ) - $step_started ) > 8 ) {
			break;
		}
		$path = trailingslashit( $job['target_base'] ) . $files[ $index ];
		$result = syncbooking_ta_register_upload_asset_file( $path, $job['target_base'], $job['subtheme'], $registered_lookup );
		if ( 'registered' === $result ) {
			$job['registered'] = absint( $job['registered'] ?? 0 ) + 1;
		} elseif ( 'skipped' === $result ) {
			$job['skipped'] = absint( $job['skipped'] ?? 0 ) + 1;
		} elseif ( 'failed' === $result ) {
			$job['failed'][] = $files[ $index ];
		}
	}

	$job['register_index'] = $index;

	if ( $index >= $total ) {
		$job['stage'] = 'complete';
	}

	return true;
}

function syncbooking_ta_assets_import_finish( $job ) {
	if ( ! empty( $job['zip_path'] ) && syncbooking_ta_assets_import_uploads_path_allowed( $job['zip_path'] ) && file_exists( $job['zip_path'] ) ) {
		@unlink( $job['zip_path'] );
	}

	$verify = isset( $job['verify'] ) && is_array( $job['verify'] ) ? $job['verify'] : array();

	$imports = syncbooking_ta_get_media_imports();
	$imports[ $job['subtheme'] ] = array(
		'downloaded'      => absint( $job['extracted'] ?? 0 ),
		'unchanged'       => absint( $job['unchanged'] ?? 0 ),
		'registered'      => absint( $job['registered'] ?? 0 ),
		'skipped'         => absint( $job['skipped'] ?? 0 ),
		'failed'          => count( $job['failed'] ?? array() ),
		'updated_at'      => current_time( 'mysql' ),
		'source'          => $job['url'],
		'method'          => 'progressive',
		'total_bytes'     => absint( $job['total_bytes'] ?? 0 ),
		'remote_length'   => absint( $job['total_bytes'] ?? 0 ),
		'remote_modified' => (string) ( $job['remote_modified'] ?? '' ),
		'remote_etag'     => (string) ( $job['remote_etag'] ?? '' ),
		'verify_zip_entries'   => absint( $verify['zip_entries'] ?? 0 ),
		'verify_disk_files'    => absint( $verify['disk_files'] ?? 0 ),
		'verify_missing_total' => absint( $verify['missing_total'] ?? 0 ),
		'verify_missing'       => is_array( $verify['missing'] ?? null ) ? array_map( 'sanitize_text_field', $verify['missing'] ) : array(),
	);
	syncbooking_ta_update_media_imports( $imports );
	syncbooking_ta_delete_assets_import_job( $job['subtheme'] );
	delete_transient( syncbooking_ta_remote_assets_signature_transient( $job['subtheme'] ) );
}

/**
 * Transient key that caches the last HEAD signature of a subtheme's online assets.zip.
 */
function syncbooking_ta_remote_assets_signature_transient( $subtheme_key ) {
	return 'sbt_assets_sig_' . sanitize_key( $subtheme_key );
}

/**
 * Cached remote signature for a subtheme's assets.zip. Cached for 15 minutes so
 * admin page loads don't hammer the asset host; pass $force on explicit actions.
 */
function syncbooking_ta_remote_assets_signature( $subtheme_key, $force = false ) {
	$key = sanitize_key( $subtheme_key );
	$url = syncbooking_ta_remote_assets_zip_url( $key );
	if ( ! $url ) {
		return array();
	}
	$tkey = syncbooking_ta_remote_assets_signature_transient( $key );
	if ( ! $force ) {
		$cached = get_transient( $tkey );
		if ( is_array( $cached ) ) {
			return $cached;
		}
	}
	$sig = syncbooking_ta_fetch_remote_assets_signature( $url );
	set_transient( $tkey, $sig, 15 * MINUTE_IN_SECONDS );
	return $sig;
}

/**
 * Fetch the online assets.zip size / modified date / ETag via a HEAD request.
 * Returns an empty array when the signature cannot be determined (offline, HEAD
 * unsupported, error response) so callers can avoid forcing a needless re-download.
 */
function syncbooking_ta_fetch_remote_assets_signature( $url ) {
	if ( ! $url ) {
		return array();
	}
	$head = wp_remote_head( $url, array(
		'timeout'     => 12,
		'redirection' => 3,
	) );
	if ( is_wp_error( $head ) ) {
		return array();
	}
	$code = absint( wp_remote_retrieve_response_code( $head ) );
	if ( $code < 200 || $code >= 400 ) {
		return array();
	}
	return array(
		'length'   => absint( wp_remote_retrieve_header( $head, 'content-length' ) ),
		'modified' => (string) wp_remote_retrieve_header( $head, 'last-modified' ),
		'etag'     => (string) wp_remote_retrieve_header( $head, 'etag' ),
	);
}

/**
 * Whether the online assets.zip has changed (size or date, or ETag when both
 * sides expose one) since the last successful import for this subtheme. Returns
 * false when nothing has been imported yet or the remote signature is unknown,
 * so we never trigger a re-download we can't justify.
 */
function syncbooking_ta_remote_assets_changed( $subtheme_key, $force = false ) {
	$key = sanitize_key( $subtheme_key );
	$status = syncbooking_ta_media_import_status( $key );
	if ( empty( $status['updated_at'] ) ) {
		return false;
	}
	$remote = syncbooking_ta_remote_assets_signature( $key, $force );
	if ( empty( $remote ) ) {
		return false;
	}

	$stored_etag = isset( $status['remote_etag'] ) ? (string) $status['remote_etag'] : '';
	if ( '' !== $stored_etag && '' !== (string) $remote['etag'] ) {
		return $stored_etag !== (string) $remote['etag'];
	}

	$stored_len = isset( $status['remote_length'] ) ? absint( $status['remote_length'] ) : absint( $status['total_bytes'] ?? 0 );
	$stored_mod = isset( $status['remote_modified'] ) ? (string) $status['remote_modified'] : '';

	$len_changed = ( $remote['length'] > 0 && $stored_len > 0 && $remote['length'] !== $stored_len );
	$mod_changed = ( '' !== $stored_mod && '' !== (string) $remote['modified'] && $stored_mod !== (string) $remote['modified'] );

	// Fallback for imports made before signatures were recorded (no stored
	// ETag/Last-Modified): if the online zip's Last-Modified is newer than the
	// import timestamp, treat it as changed. Catches the case where the byte
	// size is coincidentally identical.
	$date_changed = false;
	if ( '' === $stored_etag && '' === $stored_mod && '' !== (string) $remote['modified'] ) {
		$remote_ts = strtotime( (string) $remote['modified'] );
		$import_ts = strtotime( (string) $status['updated_at'] );
		if ( $remote_ts && $import_ts && $remote_ts > $import_ts ) {
			$date_changed = true;
		}
	}

	return $len_changed || $mod_changed || $date_changed;
}

function syncbooking_ta_assets_import_completed( $subtheme_key = '' ) {
	$key = $subtheme_key ? sanitize_key( $subtheme_key ) : syncbooking_ta_active_subtheme_key();
	$status = syncbooking_ta_media_import_status( $key );
	if ( empty( $status['updated_at'] ) || 0 !== absint( $status['failed'] ?? 0 ) || empty( $status['downloaded'] ) ) {
		return false;
	}

	if ( ! empty( $status['source'] ) && $status['source'] !== syncbooking_ta_remote_assets_zip_url( $key ) ) {
		return false;
	}

	$uploads = wp_get_upload_dir();
	if ( ! empty( $uploads['error'] ) ) {
		return false;
	}

	$target_base = trailingslashit( $uploads['basedir'] ) . 'syncbooking-theme/' . $key . '/assets/';
	return is_dir( $target_base ) && 0 < syncbooking_ta_count_files_in_directory( $target_base );
}

function syncbooking_ta_assets_import_resume_job( $subtheme_key ) {
	$key = sanitize_key( $subtheme_key );
	$job = syncbooking_ta_get_assets_import_job( $key );
	if ( empty( $job['id'] ) || empty( $job['stage'] ) || 'complete' === $job['stage'] ) {
		return array();
	}

	if ( ! empty( $job['subtheme'] ) && $job['subtheme'] !== $key ) {
		return array();
	}

	if ( in_array( $job['stage'], array( 'download', 'extract' ), true ) ) {
		$zip_path = $job['zip_path'] ?? '';
		if ( ! $zip_path || ! syncbooking_ta_assets_import_uploads_path_allowed( $zip_path ) ) {
			return array();
		}
		if ( 'download' === $job['stage'] && 0 < absint( $job['bytes_downloaded'] ?? 0 ) ) {
			// The final zip isn't assembled until the download completes -
			// while downloading, progress is instead represented by the
			// latest numbered chunk file still being present on disk.
			$chunk_count = absint( $job['chunk_count'] ?? 0 );
			if ( 0 === $chunk_count || ! file_exists( $zip_path . '.part' . ( $chunk_count - 1 ) ) ) {
				return array();
			}

			// The remote assets.zip can be rebuilt/replaced while a job sits
			// stuck (e.g. right after a design update adds more images) - if
			// its current size no longer matches what this job started with,
			// the chunks already on disk are bytes from a version of the file
			// that no longer exists in that exact form. Assembling them would
			// produce a zip whose total length looks right but whose content
			// is internally inconsistent (this is what caused the "could not
			// be opened" failures). Treat it as unresumable so the caller
			// starts a fresh job against the current file instead.
			$current = syncbooking_ta_fetch_remote_assets_signature( $job['url'] ?? '' );
			if ( ! empty( $current['length'] ) && absint( $current['length'] ) !== absint( $job['total_bytes'] ?? 0 ) ) {
				return array();
			}
		}
		if ( 'extract' === $job['stage'] && ! file_exists( $zip_path ) ) {
			return array();
		}
	}

	if ( in_array( $job['stage'], array( 'extract', 'register' ), true ) && empty( $job['target_base'] ) ) {
		return array();
	}

	return $job;
}

function syncbooking_ta_ajax_start_assets_import() {
	check_ajax_referer( 'sbtp_assets_import', 'nonce' );
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		syncbooking_ta_assets_import_error_response( __( 'You are not allowed to import assets.', 'syncbooking' ) );
	}

	if ( ! class_exists( 'ZipArchive' ) ) {
		syncbooking_ta_assets_import_error_response( __( 'The PHP ZipArchive extension is required to import assets.zip.', 'syncbooking' ) );
	}

	$key = isset( $_POST['subtheme'] ) ? sanitize_key( wp_unslash( $_POST['subtheme'] ) ) : syncbooking_ta_active_subtheme_key();
	$force = ! empty( $_POST['force'] );
	$url = syncbooking_ta_remote_assets_zip_url( $key );
	if ( ! $url ) {
		syncbooking_ta_assets_import_error_response( __( 'No remote assets.zip is configured for this subtheme.', 'syncbooking' ) );
	}

	// A forced re-download bypasses both the "already imported" gate and any
	// resumable job: clear stale state and pull the online zip fresh.
	if ( $force ) {
		delete_transient( syncbooking_ta_remote_assets_signature_transient( $key ) );
		syncbooking_ta_delete_assets_import_job( $key );
	} elseif ( syncbooking_ta_assets_import_completed( $key ) && ! syncbooking_ta_remote_assets_changed( $key, true ) ) {
		$job = array(
			'id'       => '',
			'subtheme' => $key,
			'url'      => $url,
			'stage'    => 'complete',
		);
		wp_send_json_success( syncbooking_ta_assets_import_response_data( $job, __( 'Assets already imported. No new download needed.', 'syncbooking' ), true ) );
	}

	$uploads = wp_get_upload_dir();
	if ( ! empty( $uploads['error'] ) ) {
		syncbooking_ta_assets_import_error_response( $uploads['error'] );
	}

	$target_base = trailingslashit( $uploads['basedir'] ) . 'syncbooking-theme/' . $key . '/';
	$tmp_base = trailingslashit( $uploads['basedir'] ) . 'syncbooking-theme/tmp/';
	wp_mkdir_p( $target_base );
	wp_mkdir_p( $tmp_base );

	$old_job = $force ? array() : syncbooking_ta_assets_import_resume_job( $key );
	if ( $old_job ) {
		wp_send_json_success( syncbooking_ta_assets_import_response_data( $old_job, __( 'Resuming assets import in the background.', 'syncbooking' ) ) );
	}

	$job_id = wp_generate_password( 16, false, false );
	$zip_path = $tmp_base . $key . '-' . $job_id . '.zip';
	@unlink( $zip_path );

	$head = wp_remote_head( $url, array(
		'timeout'     => 15,
		'redirection' => 3,
	) );
	$total_bytes = is_wp_error( $head ) ? 0 : absint( wp_remote_retrieve_header( $head, 'content-length' ) );
	$remote_modified = is_wp_error( $head ) ? '' : (string) wp_remote_retrieve_header( $head, 'last-modified' );
	$remote_etag = is_wp_error( $head ) ? '' : (string) wp_remote_retrieve_header( $head, 'etag' );

	$job = array(
		'id'               => $job_id,
		'subtheme'         => $key,
		'url'              => $url,
		'stage'            => 'download',
		'zip_path'         => $zip_path,
		'target_base'      => $target_base,
		'bytes_downloaded' => 0,
		'total_bytes'      => $total_bytes,
		'remote_modified'  => $remote_modified,
		'remote_etag'      => $remote_etag,
		'extract_index'    => 0,
		'total_entries'    => 0,
		'register_index'   => 0,
		'register_total'   => 0,
		'extracted'        => 0,
		'registered'       => 0,
		'skipped'          => 0,
		'failed'           => array(),
		'started_at'       => current_time( 'mysql' ),
		'updated_at'       => current_time( 'mysql' ),
	);
	syncbooking_ta_update_assets_import_job( $key, $job );

	wp_send_json_success( syncbooking_ta_assets_import_response_data( $job, __( 'assets.zip download started.', 'syncbooking' ) ) );
}

function syncbooking_ta_ajax_step_assets_import() {
	check_ajax_referer( 'sbtp_assets_import', 'nonce' );
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		syncbooking_ta_assets_import_error_response( __( 'You are not allowed to import assets.', 'syncbooking' ) );
	}

	$key = isset( $_POST['subtheme'] ) ? sanitize_key( wp_unslash( $_POST['subtheme'] ) ) : syncbooking_ta_active_subtheme_key();
	$job = syncbooking_ta_get_assets_import_job( $key );
	$job_id = isset( $_POST['job_id'] ) ? sanitize_text_field( wp_unslash( $_POST['job_id'] ) ) : '';
	if ( empty( $job ) || empty( $job['id'] ) || $job['id'] !== $job_id ) {
		syncbooking_ta_assets_import_error_response( __( 'Import job not found. Please start again.', 'syncbooking' ) );
	}

	if ( 'download' === $job['stage'] ) {
		$result = syncbooking_ta_assets_import_download_step( $job );
		$message = __( 'Downloading assets.zip...', 'syncbooking' );
	} elseif ( 'extract' === $job['stage'] ) {
		$result = syncbooking_ta_assets_import_extract_step( $job );
		$message = __( 'Extracting assets...', 'syncbooking' );
	} elseif ( 'register' === $job['stage'] ) {
		$result = syncbooking_ta_assets_import_register_step( $job );
		$message = __( 'Registering images in the Media Library...', 'syncbooking' );
	} else {
		$result = true;
		$message = __( 'Assets import completed.', 'syncbooking' );
	}

	// Persist whatever progress this step made - e.g. chunks written to disk -
	// before responding, success or failure. syncbooking_ta_assets_import_error_response()
	// ends the request immediately, so this must happen first or a failure on
	// the very last download step (chunks already assembled/consumed) would
	// leave the saved job pointing at stale state a later resume can't use.
	$job['updated_at'] = current_time( 'mysql' );
	syncbooking_ta_update_assets_import_job( $key, $job );

	if ( is_wp_error( $result ) ) {
		syncbooking_ta_assets_import_error_response( $result->get_error_message() );
	}

	if ( 'complete' === $job['stage'] ) {
		syncbooking_ta_assets_import_finish( $job );
		wp_send_json_success( syncbooking_ta_assets_import_response_data( $job, __( 'Assets import completed.', 'syncbooking' ), true ) );
	}

	wp_send_json_success( syncbooking_ta_assets_import_response_data( $job, $message ) );
}

function syncbooking_ta_media_import_status( $subtheme_key = '' ) {
	$key = $subtheme_key ? sanitize_key( $subtheme_key ) : syncbooking_ta_active_subtheme_key();
	$imports = syncbooking_ta_get_media_imports();
	return isset( $imports[ $key ] ) && is_array( $imports[ $key ] ) ? $imports[ $key ] : array();
}

/**
 * Media-import status/history and in-progress import jobs used to live in
 * their own separate wp_options rows (SYNCBOOKING_TA_MEDIA_OPTION, and one
 * SYNCBOOKING_TA_JOB_PREFIX-keyed row per subtheme) -
 * WordPress.org's theme requirements only allow a single database option per
 * theme, so both now live nested inside the theme's one option instead. Each
 * getter below falls back to the old separate option when the nested key
 * isn't present yet, so a site that already has import history or a job
 * mid-flight from before this change keeps it rather than silently losing
 * it; each setter writes only to the new nested location and removes the
 * legacy option once that's done, so a site is migrated automatically the
 * first time it reads or writes after upgrading.
 */
function syncbooking_ta_get_media_imports() {
	$options = syncbooking_ta_get_options();
	if ( isset( $options['media_imports'] ) && is_array( $options['media_imports'] ) ) {
		return $options['media_imports'];
	}

	$legacy = get_option( SYNCBOOKING_TA_MEDIA_OPTION, array() );
	return is_array( $legacy ) ? $legacy : array();
}

function syncbooking_ta_update_media_imports( $imports ) {
	$options = syncbooking_ta_get_options();
	$options['media_imports'] = $imports;
	update_option( SYNCBOOKING_TA_OPTION, $options );
	delete_option( SYNCBOOKING_TA_MEDIA_OPTION );
}

function syncbooking_ta_count_files_in_directory( $directory ) {
	if ( ! is_dir( $directory ) ) {
		return 0;
	}

	$count = 0;
	$iterator = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $directory, RecursiveDirectoryIterator::SKIP_DOTS ) );
	foreach ( $iterator as $file ) {
		if ( $file->isFile() ) {
			$count++;
		}
	}

	return $count;
}

/**
 * Media cleanup (temporary tool): quarantine every image attachment the site
 * doesn't reference anywhere, by MOVING its files into uploads/cest/ - never
 * deleting. The site owner verifies /cest/ by hand and deletes it themselves;
 * until then everything is restorable with one click (the moves are recorded
 * in the sbt_media_quarantine option).
 *
 * "Used" is decided as conservatively as possible - a photo survives if its
 * filename (or any of its resized/-scaled variants, normalized back to the
 * root name) appears in ANY of:
 *   - post_content of every post/page/CPT in every status (trash included)
 *   - any postmeta value (covers article hero/CTA meta, menu item URLs, ...)
 *   - any option value (covers the theme's overrides for every subtheme and
 *     language, widgets, customizer, plugin settings, transients)
 * or if its attachment ID is referenced as a featured image (_thumbnail_id),
 * the site icon, or a theme_mods custom logo. The imported theme assets
 * (uploads/syncbooking-theme/..., _syncthemehosp_bundled_media_path meta) are never
 * touched: page templates load those files directly by URL.
 */
function syncbooking_ta_media_cleanup_normalize_name( $file ) {
	$file = strtolower( rawurldecode( basename( (string) $file ) ) );
	$dot = strrpos( $file, '.' );
	if ( false === $dot ) {
		return $file;
	}
	$stem = substr( $file, 0, $dot );
	$ext = substr( $file, $dot );
	$stem = preg_replace( '/-\d+x\d+$/', '', $stem );
	$stem = preg_replace( '/-scaled$/', '', $stem );
	// Repeat once: "-300x200-150x150" thumbnails of thumbnails exist on these
	// sites (the assets re-import bug of old), and "-scaled-1024x683" too.
	$stem = preg_replace( '/-\d+x\d+$/', '', $stem );
	$stem = preg_replace( '/-scaled$/', '', $stem );
	if ( '.jpeg' === $ext ) {
		$ext = '.jpg';
	}
	return $stem . $ext;
}

function syncbooking_ta_media_cleanup_used_references() {
	global $wpdb;
	$names = array();
	$exact = array();
	$ids = array();

	$collect = function ( $text ) use ( &$names, &$exact ) {
		if ( ! is_string( $text ) || '' === $text ) {
			return;
		}
		if ( preg_match_all( '/[A-Za-z0-9_@%\.\-]+\.(?:jpe?g|png|gif|webp|avif|svg)/i', $text, $matches ) ) {
			foreach ( $matches[0] as $file ) {
				$names[ syncbooking_ta_media_cleanup_normalize_name( $file ) ] = true;
				$exact[ strtolower( rawurldecode( $file ) ) ] = true;
			}
		}
	};

	// LIVE-ONLY criteria: what counts as "used" is what the CURRENT site
	// needs. Three stale protectors are deliberately excluded - each was
	// observed keeping long-dead photos alive:
	//   - revisions: every past version of every page carries its full old
	//     content, so any photo ever used stayed "referenced" forever;
	//   - trashed posts (and their meta);
	//   - the overrides of the NON-active subthemes (every site stores
	//     customisations for theme01+02+03 but runs only one).
	// phpcs:disable WordPress.DB.DirectDatabaseQuery -- one-off admin scan, LIKE prefilters keep the result sets small.
	foreach ( $wpdb->get_col( "SELECT post_content FROM {$wpdb->posts} WHERE post_type NOT IN ('attachment','revision') AND post_status NOT IN ('trash','auto-draft') AND post_content != ''" ) as $content ) {
		$collect( $content );
	}
	// The self-describing attachment meta keys MUST be excluded: every
	// attachment's own _wp_attached_file/_wp_attachment_metadata contains its
	// own filename, so scanning them marks every photo in the library as
	// "used by itself" and the cleanup finds nothing (observed live: 0 moved,
	// 1779 kept on the first run).
	$meta_like = "pm.meta_value LIKE '%.jpg%' OR pm.meta_value LIKE '%.jpeg%' OR pm.meta_value LIKE '%.png%' OR pm.meta_value LIKE '%.gif%' OR pm.meta_value LIKE '%.webp%' OR pm.meta_value LIKE '%.avif%' OR pm.meta_value LIKE '%.svg%'";
	$self_meta = "'_wp_attached_file','_wp_attachment_metadata','_wp_attachment_backup_sizes','_wp_attachment_image_alt','_syncthemehosp_bundled_media_path'";
	foreach ( $wpdb->get_col( "SELECT pm.meta_value FROM {$wpdb->postmeta} pm INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE ({$meta_like}) AND pm.meta_key NOT IN ({$self_meta}) AND p.post_type NOT IN ('attachment','revision') AND p.post_status NOT IN ('trash','auto-draft')" ) as $meta_value ) {
		$collect( $meta_value );
	}
	// Transients are regenerable caches (sitemap caches in particular list
	// every uploaded image just because it exists) - not real usage. The
	// theme's own option row is excluded here and re-added below with only
	// the ACTIVE subtheme's overrides in it.
	$option_like = str_replace( 'pm.meta_value', 'option_value', $meta_like );
	// Bookkeeping options are excluded: this tool's own quarantine record and
	// the legacy assets-import rows merely CATALOG filenames (found live: on
	// one site the import-job bookkeeping enumerated all 1647 resized
	// variants, marking every one of them "referenced").
	foreach ( $wpdb->get_col( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE ({$option_like}) AND option_name NOT LIKE '\_transient%' AND option_name NOT LIKE '\_site\_transient%' AND option_name != %s AND option_name != 'sbt_media_quarantine' AND option_name != %s AND option_name NOT LIKE %s", SYNCBOOKING_TA_OPTION, SYNCBOOKING_TA_MEDIA_OPTION, $wpdb->esc_like( SYNCBOOKING_TA_JOB_PREFIX ) . '%' ) ) as $option_value ) {
		$collect( $option_value );
	}
	$live_theme_options = syncbooking_ta_get_options();
	if ( isset( $live_theme_options['overrides'] ) && is_array( $live_theme_options['overrides'] ) ) {
		$active_subtheme_key = syncbooking_ta_active_subtheme_key();
		$live_theme_options['overrides'] = isset( $live_theme_options['overrides'][ $active_subtheme_key ] )
			? array( $active_subtheme_key => $live_theme_options['overrides'][ $active_subtheme_key ] )
			: array();
	}
	// Same reason: the import bookkeeping nested inside the theme option is a
	// file catalog, not usage.
	unset( $live_theme_options['media_imports'], $live_theme_options['assets_import_jobs'] );
	$collect( serialize( $live_theme_options ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize -- only regex-scanned for filenames, never unserialized.
	foreach ( $wpdb->get_col( "SELECT meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_thumbnail_id'" ) as $thumb_id ) {
		$ids[ absint( $thumb_id ) ] = true;
	}
	foreach ( $wpdb->get_col( "SELECT option_value FROM {$wpdb->options} WHERE option_name LIKE 'theme_mods_%'" ) as $mods_raw ) {
		$mods = maybe_unserialize( $mods_raw );
		if ( is_array( $mods ) && ! empty( $mods['custom_logo'] ) ) {
			$ids[ absint( $mods['custom_logo'] ) ] = true;
		}
	}
	// phpcs:enable
	$ids[ absint( get_option( 'site_icon' ) ) ] = true;

	// Every file belonging to an ID-referenced attachment (featured image,
	// logo, site icon) also counts as exactly-referenced by name, so the
	// assets-area sweep below can never touch it either.
	foreach ( array_keys( $ids ) as $used_id ) {
		if ( ! $used_id ) {
			continue;
		}
		$attached = (string) get_post_meta( $used_id, '_wp_attached_file', true );
		if ( $attached ) {
			$exact[ strtolower( basename( $attached ) ) ] = true;
			$names[ syncbooking_ta_media_cleanup_normalize_name( $attached ) ] = true;
		}
		$id_meta = wp_get_attachment_metadata( $used_id );
		if ( is_array( $id_meta ) && ! empty( $id_meta['sizes'] ) && is_array( $id_meta['sizes'] ) ) {
			foreach ( $id_meta['sizes'] as $size ) {
				if ( ! empty( $size['file'] ) ) {
					$exact[ strtolower( basename( $size['file'] ) ) ] = true;
				}
			}
		}
	}

	return array( 'names' => $names, 'exact' => $exact, 'ids' => $ids );
}

function syncbooking_ta_media_cleanup_quarantine() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'Not allowed.', 'syncbooking' ) . '</p></div>';
	}
	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 300 );
	}

	$used = syncbooking_ta_media_cleanup_used_references();
	$uploads = wp_get_upload_dir();
	$attachment_ids = get_posts( array(
		'post_type'      => 'attachment',
		'post_status'    => 'any',
		'post_mime_type' => 'image',
		'posts_per_page' => -1,
		'fields'         => 'ids',
	) );

	$record = get_option( 'sbt_media_quarantine', array() );
	$record = is_array( $record ) ? $record : array();
	$moved = 0;
	$moved_names = array();
	$kept_referenced = 0;
	$kept_assets = 0;
	$errors = 0;

	foreach ( $attachment_ids as $att_id ) {
		if ( isset( $used['ids'][ (int) $att_id ] ) || isset( $record[ $att_id ] ) ) {
			$kept_referenced++;
			continue;
		}
		if ( get_post_meta( $att_id, '_syncthemehosp_bundled_media_path', true ) ) {
			$kept_assets++;
			continue;
		}
		$relative = (string) get_post_meta( $att_id, '_wp_attached_file', true );
		if ( '' === $relative || false !== strpos( $relative, 'syncbooking-theme' ) || 0 === strpos( $relative, 'cest/' ) ) {
			$kept_assets++;
			continue;
		}

		$dir = dirname( $relative );
		$dir = ( '.' === $dir ) ? '' : trailingslashit( $dir );
		$files = array( $relative );
		$meta = wp_get_attachment_metadata( $att_id );
		if ( is_array( $meta ) ) {
			if ( ! empty( $meta['original_image'] ) ) {
				$files[] = $dir . $meta['original_image'];
			}
			if ( ! empty( $meta['sizes'] ) && is_array( $meta['sizes'] ) ) {
				foreach ( $meta['sizes'] as $size ) {
					if ( ! empty( $size['file'] ) ) {
						$files[] = $dir . $size['file'];
					}
				}
			}
		}
		$files = array_values( array_unique( $files ) );

		$is_used = false;
		foreach ( $files as $file ) {
			if ( isset( $used['names'][ syncbooking_ta_media_cleanup_normalize_name( $file ) ] ) ) {
				$is_used = true;
				break;
			}
		}
		if ( $is_used ) {
			$kept_referenced++;
			continue;
		}

		$moves = array();
		foreach ( $files as $file ) {
			$from = $uploads['basedir'] . '/' . $file;
			if ( ! file_exists( $from ) ) {
				continue;
			}
			$to = $uploads['basedir'] . '/cest/' . $file;
			wp_mkdir_p( dirname( $to ) );
			if ( @rename( $from, $to ) ) {
				$moves[] = $file;
			} else {
				$errors++;
			}
		}
		if ( $moves ) {
			$record[ $att_id ] = $moves;
			$moved++;
			$moved_names[] = basename( $relative );
		}
	}

	// Phase 2: the theme assets area (uploads/syncbooking-theme/). The
	// originals there are loaded directly by the page templates and are
	// never touched - but the historic assets re-import bug generated
	// resized copies of resized copies ("-300x200-150x150.jpg") as extra
	// FILES, hundreds of times over. A resized variant is junk unless its
	// exact filename is referenced somewhere (gallery overrides do point at
	// specific variants when one was picked from the media library), so:
	// keep every original (no -WxH suffix), keep every exactly-referenced
	// variant, quarantine the rest - same move-only rules, restorable.
	$moved_assets = 0;
	$variants_total = 0;
	$variants_kept_sample = array();
	// Copies WordPress generated for a registered theme image are that image's
	// responsive srcset candidates, not debris from the old re-import bug:
	// every file an attachment's own metadata lists is kept.
	global $wpdb;
	$registered_sizes = array();
	$size_rows = $wpdb->get_col( "SELECT pm.meta_value FROM {$wpdb->postmeta} pm INNER JOIN {$wpdb->postmeta} f ON f.post_id = pm.post_id AND f.meta_key = '_wp_attached_file' AND f.meta_value LIKE 'syncbooking-theme/%' WHERE pm.meta_key = '_wp_attachment_metadata'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	foreach ( (array) $size_rows as $size_row ) {
		$size_meta = maybe_unserialize( $size_row );
		if ( is_array( $size_meta ) && ! empty( $size_meta['sizes'] ) && is_array( $size_meta['sizes'] ) ) {
			foreach ( $size_meta['sizes'] as $size_entry ) {
				if ( ! empty( $size_entry['file'] ) ) {
					$registered_sizes[ strtolower( $size_entry['file'] ) ] = true;
				}
			}
		}
	}
	$asset_moves = isset( $record['__files'] ) && is_array( $record['__files'] ) ? $record['__files'] : array();
	$assets_root = $uploads['basedir'] . '/syncbooking-theme';
	if ( is_dir( $assets_root ) ) {
		$iterator = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $assets_root, RecursiveDirectoryIterator::SKIP_DOTS ) );
		foreach ( $iterator as $file_info ) {
			if ( ! $file_info->isFile() ) {
				continue;
			}
			$base = strtolower( $file_info->getFilename() );
			if ( ! preg_match( '/-\d+x\d+\.(?:jpe?g|png|gif|webp|avif)$/i', $base ) ) {
				continue; // an original - templates may load it directly, never touched.
			}
			$variants_total++;
			if ( isset( $registered_sizes[ $base ] ) ) {
				$kept_referenced++;
				continue; // a responsive copy listed in its image's metadata.
			}
			if ( isset( $used['exact'][ $base ] ) ) {
				$kept_referenced++;
				if ( count( $variants_kept_sample ) < 10 ) {
					$variants_kept_sample[] = $base;
				}
				continue; // this exact variant is referenced (e.g. picked in a gallery).
			}
			$rel = ltrim( str_replace( '\\', '/', substr( $file_info->getPathname(), strlen( $uploads['basedir'] ) ) ), '/' );
			$to = $uploads['basedir'] . '/cest/' . $rel;
			wp_mkdir_p( dirname( $to ) );
			if ( @rename( $file_info->getPathname(), $to ) ) {
				$asset_moves[] = $rel;
				$moved_assets++;
			} else {
				$errors++;
			}
		}
	}
	if ( $asset_moves ) {
		$record['__files'] = $asset_moves;
	}

	// Phase 3 + 4: the assets re-import bug also piled up thousands of
	// media-library REGISTRATIONS (attachment rows) for the assets area -
	// multi-suffix junk rows whose files were purged (they now point at
	// nothing) and several rows all pointing at the same existing original.
	// Rows referencing a missing file are removed outright (there is no file
	// to quarantine); duplicate rows for an existing file are removed
	// keeping one survivor - with the file pointers stripped first, so
	// wp_delete_attachment() can never unlink the shared file that the
	// survivor (and the page templates) still need. ID-referenced rows
	// (featured image, logo, site icon) are always the survivor.
	global $wpdb;
	$removed_broken = 0;
	$removed_dupes = 0;
	$registrations_left = 0;
	// Deleting an attachment row runs a stack of hooks and queries; a few
	// thousand in one request blows past the gateway timeout (observed
	// live). Capped per run - each pass commits row by row, so clicking the
	// button again simply continues where the last run got cut off.
	$row_budget = 500;
	$asset_rows = $wpdb->get_results( "SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_wp_attached_file' AND meta_value LIKE 'syncbooking-theme/%' ORDER BY post_id ASC" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$seen_files = array();
	foreach ( $asset_rows as $asset_row ) {
		if ( isset( $used['ids'][ (int) $asset_row->post_id ] ) ) {
			$seen_files[ $asset_row->meta_value ] = true;
		}
	}
	foreach ( $asset_rows as $asset_row ) {
		$row_id = (int) $asset_row->post_id;
		if ( isset( $used['ids'][ $row_id ] ) ) {
			continue;
		}
		$row_file = $asset_row->meta_value;
		$file_missing = ! file_exists( $uploads['basedir'] . '/' . $row_file );
		$is_dupe = ! $file_missing && isset( $seen_files[ $row_file ] );
		if ( ! $file_missing && ! $is_dupe ) {
			$seen_files[ $row_file ] = true;
			continue;
		}
		if ( $removed_broken + $removed_dupes >= $row_budget ) {
			$registrations_left++;
			continue;
		}
		delete_post_meta( $row_id, '_wp_attached_file' );
		delete_post_meta( $row_id, '_wp_attachment_metadata' );
		if ( wp_delete_attachment( $row_id, true ) ) {
			if ( $file_missing ) {
				$removed_broken++;
			} else {
				$removed_dupes++;
			}
		}
	}

	update_option( 'sbt_media_quarantine', $record, false );

	$list = $moved_names ? '<details><summary>' . esc_html( sprintf( /* translators: %s: number of photos */ __( 'Moved library photos (%s)', 'syncbooking' ), $moved ) ) . '</summary><p style="max-height:220px;overflow-y:auto;margin:6px 0 0;">' . esc_html( implode( ', ', $moved_names ) ) . '</p></details>' : '';
	$list .= '<p class="description">' . esc_html( sprintf( /* translators: 1: variant count, 2: kept count, 3: reference count, 4: sample list */ __( 'Diagnostics: %1$s resized variants in the assets area, %2$s kept as exactly-referenced; reference set holds %3$s exact filenames. Sample of kept variants: %4$s', 'syncbooking' ), $variants_total, count( $variants_kept_sample ) ? ( $variants_total - $moved_assets ) : 0, count( $used['exact'] ), $variants_kept_sample ? implode( ', ', $variants_kept_sample ) : '(none)' ) ) . '</p>';
	$error_note = $errors ? ' <strong>' . esc_html( sprintf( /* translators: %s: number of files */ __( '%s file(s) could not be moved (permissions?).', 'syncbooking' ), $errors ) ) . '</strong>' : '';
	$registrations_note = ( $removed_broken || $removed_dupes ) ? ' ' . wp_kses( sprintf( /* translators: 1: broken count, 2: duplicate count */ __( 'Also cleaned the media library: <strong>%1$s</strong> broken registration(s) (pointing at already-purged files) and <strong>%2$s</strong> duplicate registration(s) of existing asset files removed - database rows only, no file was touched by this part.', 'syncbooking' ), $removed_broken, $removed_dupes ), array( 'strong' => array() ) ) : '';
	if ( $registrations_left ) {
		$registrations_note .= ' ' . wp_kses( sprintf( /* translators: %s: number of registrations */ __( '<strong>%s junk registration(s) still left</strong> - click the button again to continue (capped per run to stay under the server timeout).', 'syncbooking' ), $registrations_left ), array( 'strong' => array() ) );
	}
	return '<div class="notice notice-success is-dismissible"><p>' . wp_kses( sprintf( /* translators: 1: moved photos, 2: moved junk copies, 3: kept referenced, 4: kept asset originals */ __( 'Moved to <code>uploads/cest/</code>: <strong>%1$s</strong> unused media-library photo(s) and <strong>%2$s</strong> junk resized cop(ies) from the theme assets area. Kept: <strong>%3$s</strong> referenced somewhere (or already quarantined) and <strong>%4$s</strong> theme asset originals/registrations (never touched - the page templates load those files directly).', 'syncbooking' ), $moved, $moved_assets, $kept_referenced, $kept_assets ), array( 'strong' => array(), 'code' => array() ) ) . $registrations_note . ' ' . esc_html__( 'Nothing else was deleted - verify the cest folder, then delete it by hand, or restore everything with the button.', 'syncbooking' ) . $error_note . '</p>' . $list . '</div>';
}

/**
 * Final, irreversible step of the media cleanup - only ever reached from the
 * red "Delete permanently" button behind its own confirmation modal. Deletes
 * the quarantined files from uploads/cest/, removes the media-library rows of
 * the quarantined library photos, prunes the emptied cest directories and
 * clears the quarantine record.
 */
function syncbooking_ta_media_cleanup_purge() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'Not allowed.', 'syncbooking' ) . '</p></div>';
	}
	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 300 );
	}
	$uploads = wp_get_upload_dir();
	$record = get_option( 'sbt_media_quarantine', array() );
	$record = is_array( $record ) ? $record : array();
	$scan_notice = '';
	if ( ! $record ) {
		// Direct mode: the red button with an empty quarantine means "scan
		// and delete right away" - run the same scan Delete Temporary runs,
		// then fall through and purge what it just collected.
		$scan_notice = syncbooking_ta_media_cleanup_quarantine();
		$record = get_option( 'sbt_media_quarantine', array() );
		$record = is_array( $record ) ? $record : array();
		if ( ! $record ) {
			return $scan_notice . '<div class="notice notice-warning is-dismissible"><p>' . esc_html__( 'Nothing to permanently delete - the scan found no unused images.', 'syncbooking' ) . '</p></div>';
		}
	}
	$deleted_files = 0;
	$deleted_attachments = 0;
	$errors = 0;
	foreach ( $record as $att_id => $files ) {
		foreach ( (array) $files as $file ) {
			$path = $uploads['basedir'] . '/cest/' . $file;
			if ( file_exists( $path ) ) {
				if ( @unlink( $path ) ) {
					$deleted_files++;
				} else {
					$errors++;
				}
			}
		}
		if ( '__files' !== (string) $att_id && absint( $att_id ) ) {
			if ( wp_delete_attachment( absint( $att_id ), true ) ) {
				$deleted_attachments++;
			}
		}
	}
	$cest_dir = $uploads['basedir'] . '/cest';
	if ( is_dir( $cest_dir ) ) {
		$dir_iterator = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $cest_dir, RecursiveDirectoryIterator::SKIP_DOTS ), RecursiveIteratorIterator::CHILD_FIRST );
		foreach ( $dir_iterator as $entry ) {
			if ( $entry->isDir() ) {
				@rmdir( $entry->getPathname() );
			}
		}
		@rmdir( $cest_dir );
	}
	update_option( 'sbt_media_quarantine', array(), false );
	$error_note = $errors ? ' <strong>' . esc_html( sprintf( /* translators: %s: number of files */ __( '%s file(s) could not be deleted (permissions?).', 'syncbooking' ), $errors ) ) . '</strong>' : '';
	return $scan_notice . '<div class="notice notice-success is-dismissible"><p>' . wp_kses( sprintf( /* translators: 1: deleted file count, 2: removed media-library entries */ __( '<strong>%1$s</strong> file(s) permanently deleted from <code>uploads/cest/</code> and <strong>%2$s</strong> media-library entr(ies) removed. The quarantine is now empty.', 'syncbooking' ), $deleted_files, $deleted_attachments ), array( 'strong' => array(), 'code' => array() ) ) . $error_note . '</p></div>';
}

function syncbooking_ta_media_cleanup_restore() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'Not allowed.', 'syncbooking' ) . '</p></div>';
	}
	$uploads = wp_get_upload_dir();
	$record = get_option( 'sbt_media_quarantine', array() );
	$record = is_array( $record ) ? $record : array();
	$restored = 0;
	$errors = 0;
	foreach ( $record as $att_id => $files ) {
		foreach ( (array) $files as $file ) {
			$from = $uploads['basedir'] . '/cest/' . $file;
			if ( ! file_exists( $from ) ) {
				continue;
			}
			$to = $uploads['basedir'] . '/' . $file;
			wp_mkdir_p( dirname( $to ) );
			if ( @rename( $from, $to ) ) {
				$restored++;
			} else {
				$errors++;
			}
		}
	}
	update_option( 'sbt_media_quarantine', array(), false );
	$error_note = $errors ? ' <strong>' . esc_html( sprintf( /* translators: %s: number of files */ __( '%s file(s) could not be moved back.', 'syncbooking' ), $errors ) ) . '</strong>' : '';
	return '<div class="notice notice-success is-dismissible"><p>' . wp_kses( sprintf( /* translators: %s: number of restored files */ __( '<strong>%s</strong> file(s) restored from <code>uploads/cest/</code> to their original locations.', 'syncbooking' ), $restored ), array( 'strong' => array(), 'code' => array() ) ) . $error_note . '</p></div>';
}

/** The file holding the ready-made content of a design, inside this plugin. */
function syncbooking_ta_base_file( $subtheme_key = '' ) {
	$key = $subtheme_key ? sanitize_key( $subtheme_key ) : syncbooking_ta_active_subtheme_key();
	if ( ! preg_match( '/^theme[0-9]{2}$/', $key ) ) {
		return '';
	}
	$file = syncbooking_PLUGIN_DIR . 'php/theme-sync/basi/' . $key . '.json';

	return is_readable( $file ) ? $file : '';
}

/** The content of that file, decoded, or an empty array when there is no base. */
function syncbooking_ta_base_data( $subtheme_key = '' ) {
	$file = syncbooking_ta_base_file( $subtheme_key );
	if ( ! $file ) {
		return array();
	}
	$dati = json_decode( (string) file_get_contents( $file ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents

	return ( is_array( $dati ) && isset( $dati['contenuti'] ) ) ? $dati : array();
}

/** Option holding, per design, which base this site installed and when. */
define( 'SYNCBOOKING_TA_BASE_OPTION', 'syncbooking_base_installata' );

/**
 * What the base of a design holds: version, date and a line about its contents.
 *
 * Read straight from the file shipped with the plugin, so the page can say what it is
 * about to install without asking anything of the network.
 */
function syncbooking_ta_base_meta( $subtheme_key = '' ) {
	$key = $subtheme_key ? sanitize_key( $subtheme_key ) : syncbooking_ta_active_subtheme_key();
	$dati = syncbooking_ta_base_data( $key );
	if ( ! $dati ) {
		return array();
	}
	$timbro = isset( $dati['base'] ) && is_array( $dati['base'] ) ? $dati['base'] : array();

	return array(
		'design'   => $key,
		'versione' => isset( $timbro['versione'] ) ? (int) $timbro['versione'] : 1,
		'data'     => isset( $timbro['data'] ) ? sanitize_text_field( $timbro['data'] ) : substr( (string) ( $dati['creato'] ?? '' ), 0, 10 ),
		'note'     => isset( $timbro['note'] ) ? sanitize_text_field( $timbro['note'] ) : '',
		'pagine'   => count( (array) $dati['contenuti'] ),
	);
}

/** Which base this site installed for a design, if any. */
function syncbooking_ta_base_installata( $subtheme_key = '' ) {
	$key = $subtheme_key ? sanitize_key( $subtheme_key ) : syncbooking_ta_active_subtheme_key();
	$tutte = get_option( SYNCBOOKING_TA_BASE_OPTION, array() );

	return ( is_array( $tutte ) && isset( $tutte[ $key ] ) && is_array( $tutte[ $key ] ) ) ? $tutte[ $key ] : array();
}

/** Writes down which base was just installed, so the page can say what is on the site. */
function syncbooking_ta_ricorda_base( $subtheme_key, $meta ) {
	$key = sanitize_key( $subtheme_key );
	$tutte = get_option( SYNCBOOKING_TA_BASE_OPTION, array() );
	$tutte = is_array( $tutte ) ? $tutte : array();
	$tutte[ $key ] = array(
		'versione'     => isset( $meta['versione'] ) ? (int) $meta['versione'] : 0,
		'data'         => isset( $meta['data'] ) ? (string) $meta['data'] : '',
		'installata_il' => current_time( 'mysql' ),
	);
	update_option( SYNCBOOKING_TA_BASE_OPTION, $tutte, false );
}

/**
 * Puts the content of the design in place: the pages, the articles and the texts.
 *
 * The content travels with the plugin, in php/theme-sync/basi: nothing is fetched for
 * it. When a design has no base yet, the theme is asked to build its own pages - it
 * still knows how, it just no longer offers the button itself.
 */
function syncbooking_ta_install_content( $subtheme_key = '' ) {
	$key = $subtheme_key ? sanitize_key( $subtheme_key ) : syncbooking_ta_active_subtheme_key();
	$dati = syncbooking_ta_base_data( $key );

	if ( $dati && function_exists( 'syncbooking_tv_restore_data' ) ) {
		// The base carries every language the theme offers; this site gets the
		// ones it has turned on, and its choice of languages is left alone.
		$lingue = function_exists( 'syncbooking_tc_enabled_languages' ) ? syncbooking_tc_enabled_languages() : null;
		$esito = syncbooking_tv_restore_data( $dati, $lingue );
		if ( ! is_wp_error( $esito ) ) {
			$timbro = isset( $dati['base'] ) && is_array( $dati['base'] ) ? $dati['base'] : array();
			syncbooking_ta_ricorda_base( $key, $timbro );

			return syncbooking_ta_with_forms(
				isset( $timbro['versione'] )
					? sprintf(
						/* translators: 1: base version, 2: its date */
						__( 'Content installed from base version %1$s of %2$s.', 'syncbooking' ),
						(int) $timbro['versione'],
						isset( $timbro['data'] ) ? $timbro['data'] : ''
					)
					: __( 'Content of the design installed.', 'syncbooking' ),
				$key
			);
		}
	}

	if ( function_exists( 'syncbooking_tc_create_demo_content' ) ) {
		syncbooking_tc_create_demo_content();

		return syncbooking_ta_with_forms( __( 'Pages and articles of the design created.', 'syncbooking' ), $key );
	}

	return __( 'The photos are in place. The content of this design is not available: update the SyncBooking Hospitality theme.', 'syncbooking' );
}

/**
 * The installed design also needs its contact forms: the pages that show one
 * would otherwise stay without (see theme-forms.php). Adds that line to $message.
 */
function syncbooking_ta_with_forms( $message, $subtheme_key = '' ) {
	$moduli = function_exists( 'syncbooking_tf_ensure_forms' ) ? syncbooking_tf_ensure_forms( $subtheme_key ) : '';

	return '' === $moduli ? $message : $message . ' ' . $moduli;
}

/** Second half of the single button: it runs once the photos are in. */
function syncbooking_ta_ajax_install_content() {
	check_ajax_referer( 'sbtp_assets_import', 'nonce' );
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		syncbooking_ta_assets_import_error_response( __( 'You are not allowed to install the design.', 'syncbooking' ) );
	}
	$key = isset( $_POST['subtheme'] ) ? sanitize_key( wp_unslash( $_POST['subtheme'] ) ) : '';

	wp_send_json_success( array( 'message' => syncbooking_ta_install_content( $key ) ) );
}
add_action( 'wp_ajax_sbtp_install_content', 'syncbooking_ta_ajax_install_content' );

add_action( 'wp_ajax_sbtp_start_assets_import', 'syncbooking_ta_ajax_start_assets_import' );
add_action( 'wp_ajax_sbtp_step_assets_import', 'syncbooking_ta_ajax_step_assets_import' );

/**
 * One page under the SyncBooking menu holds everything about the theme's files:
 * the booking-page CSS/JS this plugin keeps in sync, the Hospitality theme's
 * photos, and the unused photos of the Media Library. The older address of the
 * first section, syncbooking-theme01, redirects here (see below).
 */
function syncbooking_ta_admin_menu() {
	// Registered without a parent: the page opens from the theme's button, so it needs
	// an address, not a line in the menu. (A parent plus remove_submenu_page() would
	// answer "you are not allowed": WordPress checks access against the submenu it
	// would have just removed.)
	add_submenu_page(
		'',
		__( 'Install the design', 'syncbooking' ),
		__( 'Install design', 'syncbooking' ),
		'manage_options',
		'syncbooking-install-design',
		'syncbooking_ta_render_install_page'
	);
	// The theme's own screen, first under SyncBooking. WordPress only lets a theme
	// put its screen under Appearance, so this line is a link to it rather than a
	// second copy of it: the theme builds its tab addresses from where it really
	// lives, and a copy would bounce you back to Appearance at the first tab you
	// clicked. syncbooking_ta_evidenzia_parent_menu() keeps this menu lit while
	// that screen is open.
	if ( syncbooking_ta_theme_is_active() && function_exists( 'syncthemehosp_render_admin_page' ) ) {
		add_submenu_page(
			'syncbooking-settings',
			__( 'Theme', 'syncbooking' ),
			__( 'Theme', 'syncbooking' ),
			'edit_theme_options',
			'themes.php?page=syncbooking-theme'
		);
	}

	add_submenu_page(
		'syncbooking-settings',
		__( 'SyncBooking - Theme Backup & Settings', 'syncbooking' ),
		__( 'Backup & Settings', 'syncbooking' ),
		'manage_options',
		'syncbooking-theme-photos',
		'syncbooking_ta_render_admin_page'
	);
}

/** True while the theme's own settings screen is the page being shown. */
function syncbooking_ta_siamo_sulla_pagina_del_tema() {
	if ( ! isset( $_GET['page'] ) ) {
		return false;
	}

	return 'syncbooking-theme' === sanitize_key( wp_unslash( $_GET['page'] ) ) && syncbooking_ta_theme_is_active();
}

/**
 * Keep the SyncBooking menu open while the theme's screen is being shown.
 *
 * WordPress decides which menu to open from where a page was registered, and a
 * theme may only register its screen under Appearance - so opening it from the
 * SyncBooking menu threw the sidebar over to Appearance, which is the opposite
 * of having everything in one place. These two filters say where the screen
 * should look as though it lives. The address is not touched, so the theme's own
 * tab links keep working and the entry under Appearance still opens it too.
 */
function syncbooking_ta_evidenzia_parent_menu( $parent_file ) {
	return syncbooking_ta_siamo_sulla_pagina_del_tema() ? 'syncbooking-settings' : $parent_file;
}
add_filter( 'parent_file', 'syncbooking_ta_evidenzia_parent_menu' );

function syncbooking_ta_evidenzia_voce_menu( $submenu_file ) {
	return syncbooking_ta_siamo_sulla_pagina_del_tema() ? 'themes.php?page=syncbooking-theme' : $submenu_file;
}
add_filter( 'submenu_file', 'syncbooking_ta_evidenzia_voce_menu' );
add_action( 'admin_menu', 'syncbooking_ta_admin_menu', 11 );

/**
 * The address the first section used to have keeps working: it lands on the single
 * page. This runs inside admin_menu, before WordPress checks whether the requested
 * page is in the menu, so nothing has been printed yet and the redirect is clean.
 */
function syncbooking_ta_legacy_page_redirect() {
	if ( ! isset( $_GET['page'] ) || 'syncbooking-theme01' !== sanitize_key( wp_unslash( $_GET['page'] ) ) ) {
		return;
	}
	$query = array( 'page' => 'syncbooking-theme-photos' );
	if ( isset( $_GET['dl'] ) ) {
		$query['dl'] = sanitize_key( wp_unslash( $_GET['dl'] ) );
	}
	wp_safe_redirect( add_query_arg( $query, admin_url( 'admin.php' ) ) );
	exit;
}
add_action( 'admin_menu', 'syncbooking_ta_legacy_page_redirect', 12 );

/**
 * A theme that still links to the old photos tab must not land on a tab that is not
 * there any more: it is the install page it is after.
 */
function syncbooking_ta_photos_tab_redirect() {
	if ( ! isset( $_GET['page'], $_GET['tab'] ) ) {
		return;
	}
	if ( 'syncbooking-theme-photos' !== sanitize_key( wp_unslash( $_GET['page'] ) ) || 'foto' !== sanitize_key( wp_unslash( $_GET['tab'] ) ) ) {
		return;
	}
	wp_safe_redirect( add_query_arg( array( 'page' => 'syncbooking-install-design' ), admin_url( 'admin.php' ) ) );
	exit;
}
add_action( 'admin_menu', 'syncbooking_ta_photos_tab_redirect', 12 );

/**
 * The twice-daily download of the booking pages' CSS/JS is gone (1.72.68): its files
 * now ship with the theme and with this plugin. Sites that already had the event
 * scheduled must not keep waking up for a job nobody handles any more.
 */
function syncbooking_ta_cleanup_legacy_cron() {
	if ( wp_next_scheduled( 'syncbooking_theme01_check' ) ) {
		wp_clear_scheduled_hook( 'syncbooking_theme01_check' );
	}
}
add_action( 'admin_init', 'syncbooking_ta_cleanup_legacy_cron' );

/**
 * Recreates the pages of the design that are not on the site: one deleted by mistake,
 * or the whole set of a language just enabled. Touches no text: it is the upkeep the
 * theme used to do by itself on every admin screen.
 */
function syncbooking_ta_pagine_mancanti() {
	if ( ! function_exists( 'syncbooking_tc_create_theme_pages' ) ) {
		return '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'The SyncBooking Hospitality theme is not active, so there are no pages to create.', 'syncbooking' ) . '</p></div>';
	}

	// true: only what is missing. An older theme ignores the argument and keeps
	// its old behaviour, so the plugin can say this to any version.
	syncbooking_tc_create_theme_pages( true );
	if ( function_exists( 'syncbooking_tc_sync_custom_house_pages' ) ) {
		syncbooking_tc_sync_custom_house_pages();
	}
	if ( function_exists( 'syncbooking_tc_create_seed_posts' ) ) {
		syncbooking_tc_create_seed_posts();
	}
	if ( function_exists( 'syncbooking_tc_apply_reading_page_defaults' ) ) {
		syncbooking_tc_apply_reading_page_defaults();
	}

	return '<div class="notice notice-success is-dismissible"><p>' . esc_html( syncbooking_ta_with_forms( __( 'The missing pages and articles of this design have been recreated. Nothing you have written was touched.', 'syncbooking' ) ) ) . '</p></div>';
}

/** Handles the buttons of the unused-photos tab and of the install page. */
function syncbooking_ta_handle_post() {
	if ( empty( $_POST['syncbooking_ta_action'] ) ) {
		return '';
	}
	if ( ! current_user_can( 'manage_options' ) ) {
		return '';
	}
	if ( 'pagine_mancanti' === sanitize_key( wp_unslash( $_POST['syncbooking_ta_action'] ) ) ) {
		check_admin_referer( 'syncbooking_ta_pagine' );

		return syncbooking_ta_pagine_mancanti();
	}
	if ( ! check_admin_referer( 'syncbooking_ta_media' ) ) {
		return '';
	}
	$action = sanitize_key( wp_unslash( $_POST['syncbooking_ta_action'] ) );
	if ( 'quarantine' === $action ) {
		return syncbooking_ta_media_cleanup_quarantine();
	}
	if ( 'restore' === $action ) {
		return syncbooking_ta_media_cleanup_restore();
	}
	if ( 'purge' === $action ) {
		return syncbooking_ta_media_cleanup_purge();
	}
	return '';
}

/** How many files are sitting in the uploads/cest/ quarantine right now. */
function syncbooking_ta_quarantine_count() {
	$uploads = wp_get_upload_dir();
	if ( ! empty( $uploads['error'] ) ) {
		return 0;
	}
	return syncbooking_ta_count_files_in_directory( trailingslashit( $uploads['basedir'] ) . 'cest' );
}

/** Tab 1 - the photos of the active Hospitality design. */
function syncbooking_ta_render_photos_section() {
	$subtheme = syncbooking_ta_active_subtheme_key();
	$stato    = syncbooking_ta_media_import_status( $subtheme );
	$base_disponibile = syncbooking_ta_base_meta( $subtheme );
	$base_installata = syncbooking_ta_base_installata( $subtheme );
	$base_piu_recente = $base_disponibile && $base_installata
		&& (int) $base_disponibile['versione'] > (int) $base_installata['versione'];
	?>
	<h2><?php esc_html_e( 'Photos of the theme design', 'syncbooking' ); ?></h2>
	<p style="max-width:1100px;">
		<?php esc_html_e( 'Installs the whole design on this site: the photos of the package are downloaded from syncbooking.com into your Media Library, in small steps so the server cannot time out, and then the pages, the articles and the texts - which travel inside this plugin - are put in place.', 'syncbooking' ); ?>
		<strong><?php esc_html_e( 'The content of the design replaces what is on the site: the pages, the texts and the menus of the theme are overwritten.', 'syncbooking' ); ?></strong>
		<?php esc_html_e( 'The state of the moment before is saved first, so a wrong press can be undone from Backup & Settings.', 'syncbooking' ); ?>
		<br>
		<?php esc_html_e( 'Active design:', 'syncbooking' ); ?> <code><?php echo esc_html( $subtheme ); ?></code>
		<br>
		<?php if ( $base_disponibile ) : ?>
			<?php
			echo esc_html( sprintf(
				/* translators: 1: version, 2: date, 3: note */
				__( 'Available base: version %1$s of %2$s - %3$s', 'syncbooking' ),
				(int) $base_disponibile['versione'],
				(string) $base_disponibile['data'],
				(string) $base_disponibile['note']
			) );
			?>
			<br>
		<?php endif; ?>
		<?php if ( $base_installata ) : ?>
			<?php
			echo esc_html( sprintf(
				/* translators: 1: version, 2: date of the base, 3: when it was installed */
				__( 'Installed here: version %1$s of %2$s, on %3$s.', 'syncbooking' ),
				(int) $base_installata['versione'],
				(string) $base_installata['data'],
				(string) $base_installata['installata_il']
			) );
			?>
			<?php if ( $base_piu_recente ) : ?>
				<strong><?php esc_html_e( 'A newer base has been published: install it to bring the texts up to date.', 'syncbooking' ); ?></strong>
			<?php endif; ?>
			<br>
		<?php endif; ?>
		<?php if ( ! empty( $stato['updated_at'] ) ) : ?>
			<?php
			echo esc_html(
				sprintf(
					/* translators: 1: date and time, 2: number of files, 3: number of photos, 4: number of errors */
					__( 'Last import: %1$s - %2$s files written, %3$s photos added to the library, %4$s errors.', 'syncbooking' ),
					$stato['updated_at'],
					absint( isset( $stato['downloaded'] ) ? $stato['downloaded'] : 0 ),
					absint( isset( $stato['registered'] ) ? $stato['registered'] : 0 ),
					absint( isset( $stato['failed'] ) ? $stato['failed'] : 0 )
				)
			);
			?>
		<?php else : ?>
			<?php esc_html_e( 'The photos of this design have not been imported yet.', 'syncbooking' ); ?>
		<?php endif; ?>
	</p>
	<p>
		<button type="button" class="button button-primary" id="syncbooking-ta-import"><?php echo esc_html( $base_piu_recente ? __( 'Update the content from the base', 'syncbooking' ) : __( 'Install Design & Create All Pages', 'syncbooking' ) ); ?></button>
		<button type="button" class="button" id="syncbooking-ta-force"><?php esc_html_e( 'Download the photos again', 'syncbooking' ); ?></button>
	</p>
	<p class="description" style="max-width:1100px;"><?php esc_html_e( 'The first button does the whole job: it brings the photos in, then puts the pages, the articles and the texts of this design in place, in every language this site has turned on. The second one only pulls the photos again, for when the package has changed.', 'syncbooking' ); ?></p>
	<p id="syncbooking-ta-message" class="description"></p>
	<script>
	( function () {
		var messaggio = document.getElementById( 'syncbooking-ta-message' );
		var bottoni = [ document.getElementById( 'syncbooking-ta-import' ), document.getElementById( 'syncbooking-ta-force' ) ];
		var soloFoto = false;
		var dati = <?php echo wp_json_encode( array(
			'ajax'              => admin_url( 'admin-ajax.php' ),
			'nonce'             => wp_create_nonce( 'sbtp_assets_import' ),
			'subtheme'          => $subtheme,
			'lavoro'            => __( 'Working...', 'syncbooking' ),
			'contenuti_in_corso' => __( 'Photos done. Putting the content of the design in place...', 'syncbooking' ),
			'contenuti_falliti'  => __( 'The photos are in, but the content could not be installed. Try the button again.', 'syncbooking' ),
			'conferma'          => $base_installata || $stato
				? __( 'This replaces the pages, the texts and the menus of the theme with the content of the design. The state of right now is saved first, so it can be undone. Go ahead?', 'syncbooking' )
				: '',
		) ); ?>;
		function blocca( stato ) { bottoni.forEach( function ( b ) { if ( b ) { b.disabled = stato; } } ); }
		function chiama( azione, extra ) {
			var corpo = new FormData();
			corpo.append( 'action', azione );
			corpo.append( 'nonce', dati.nonce );
			corpo.append( 'subtheme', dati.subtheme );
			if ( extra ) { Object.keys( extra ).forEach( function ( k ) { corpo.append( k, extra[ k ] ); } ); }
			return fetch( dati.ajax, { method: 'POST', credentials: 'same-origin', body: corpo } ).then( function ( r ) { return r.json(); } );
		}
		function contenuti() {
			messaggio.textContent = dati.contenuti_in_corso;
			chiama( 'sbtp_install_content', null ).then( function ( res ) {
				messaggio.textContent = ( res && res.success && res.data ) ? res.data.message : dati.contenuti_falliti;
				blocca( false );
			} ).catch( function () {
				messaggio.textContent = dati.contenuti_falliti;
				blocca( false );
			} );
		}
		function passo( jobId ) {
			chiama( 'sbtp_step_assets_import', { job_id: jobId } ).then( function ( res ) {
				if ( ! res || ! res.success ) { throw new Error( res && res.data ? res.data.message : 'error' ); }
				messaggio.textContent = res.data.message + ( res.data.progress ? ' (' + res.data.progress + '%)' : '' );
				if ( res.data.done ) { if ( soloFoto ) { blocca( false ); } else { contenuti(); } return; }
				passo( res.data.job_id || jobId );
			} ).catch( function ( e ) {
				messaggio.textContent = e.message;
				blocca( false );
			} );
		}
		function avvia( forza ) {
			blocca( true );
			soloFoto = forza;
			messaggio.textContent = dati.lavoro;
			chiama( 'sbtp_start_assets_import', forza ? { force: '1' } : null ).then( function ( res ) {
				if ( ! res || ! res.success ) { throw new Error( res && res.data ? res.data.message : 'error' ); }
				messaggio.textContent = res.data.message;
				if ( res.data.done ) { if ( soloFoto ) { blocca( false ); } else { contenuti(); } return; }
				passo( res.data.job_id || '' );
			} ).catch( function ( e ) {
				messaggio.textContent = e.message;
				blocca( false );
			} );
		}
		if ( bottoni[0] ) { bottoni[0].addEventListener( 'click', function () { if ( dati.conferma && ! window.confirm( dati.conferma ) ) { return; } avvia( false ); } ); }
		if ( bottoni[1] ) { bottoni[1].addEventListener( 'click', function () { avvia( true ); } ); }
	} )();
	</script>
	<?php
}

/** Tab 2 - photos in the Media Library that nothing uses any more. */
function syncbooking_ta_render_cleanup_section() {
	$in_quarantena = syncbooking_ta_quarantine_count();
	?>
	<h2><?php esc_html_e( 'Unused photos', 'syncbooking' ); ?></h2>
	<p style="max-width:1100px;"><?php esc_html_e( 'Finds the photos in the Media Library that no page, article, gallery, menu, widget or setting uses any more, and moves them to uploads/cest/ keeping the folder structure. Nothing is deleted: check that folder, then either bring everything back or delete it for good.', 'syncbooking' ); ?></p>
	<form method="post">
		<?php wp_nonce_field( 'syncbooking_ta_media' ); ?>
		<p>
			<button type="submit" class="button button-primary" name="syncbooking_ta_action" value="quarantine" onclick="return confirm('<?php echo esc_js( __( 'Move every unused photo to uploads/cest/? Nothing is deleted and everything can be restored.', 'syncbooking' ) ); ?>');"><?php esc_html_e( 'Move unused photos to /cest/', 'syncbooking' ); ?></button>
			<?php if ( $in_quarantena ) : ?>
				<button type="submit" class="button" name="syncbooking_ta_action" value="restore"><?php echo esc_html( sprintf( /* translators: %d: number of files */ __( 'Restore everything (%d files)', 'syncbooking' ), $in_quarantena ) ); ?></button>
				<button type="submit" class="button" name="syncbooking_ta_action" value="purge" onclick="return confirm('<?php echo esc_js( __( 'Delete the quarantined photos permanently? This cannot be undone.', 'syncbooking' ) ); ?>');"><?php esc_html_e( 'Delete permanently', 'syncbooking' ); ?></button>
			<?php else : ?>
				<span class="description"><?php esc_html_e( 'The quarantine is empty.', 'syncbooking' ); ?></span>
			<?php endif; ?>
		</p>
	</form>
	<?php
}

/** The tabs of the upkeep page: installing a design has a page of its own. */
function syncbooking_ta_tabs() {
	return array(
		'versioni'     => __( 'Saved versions', 'syncbooking' ),
		'pulizia'      => __( 'Unused photos', 'syncbooking' ),
		'manutenzione' => __( 'Maintenance', 'syncbooking' ),
	);
}

/** Which tab is open; the first one when the address says nothing. */
function syncbooking_ta_current_tab() {
	$schede = syncbooking_ta_tabs();
	$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';

	return isset( $schede[ $tab ] ) ? $tab : 'versioni';
}

/**
 * A page with no parent has no title in the browser tab either, because WordPress
 * builds that from the menu it is not in. This puts it back.
 */
function syncbooking_ta_install_admin_title( $admin_title ) {
	if ( isset( $_GET['page'] ) && 'syncbooking-install-design' === sanitize_key( wp_unslash( $_GET['page'] ) ) ) {
		return __( 'Install the design', 'syncbooking' ) . ' ' . $admin_title;
	}

	return $admin_title;
}
add_filter( 'admin_title', 'syncbooking_ta_install_admin_title' );

/** The page that installs a whole design: photos first, then pages, articles and texts. */
function syncbooking_ta_render_install_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to install a design.', 'syncbooking' ) );
	}
	$messaggio = syncbooking_ta_handle_post();
	$tema_attivo = syncbooking_ta_theme_is_active();
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Install the design', 'syncbooking' ); ?></h1>
		<?php
		if ( $messaggio ) {
			echo $messaggio; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped where it is built.
		}
		?>
		<?php if ( $tema_attivo ) : ?>
			<?php syncbooking_ta_render_photos_section(); ?>
		<?php else : ?>
			<p style="max-width:1100px;"><?php esc_html_e( 'This page installs the design of the SyncBooking Hospitality theme, which is not the active theme right now. Activate it first, then come back here.', 'syncbooking' ); ?></p>
		<?php endif; ?>
	</div>
	<?php
}

/** The upkeep page: one tab per job, so none of them buries the others. */
function syncbooking_ta_render_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to manage theme assets.', 'syncbooking' ) );
	}
	$messaggio = syncbooking_ta_handle_post();
	if ( '' === $messaggio && function_exists( 'syncbooking_tv_handle_post' ) ) {
		$messaggio = syncbooking_tv_handle_post();
	}
	if ( '' === $messaggio && function_exists( 'syncbooking_tu_handle_post' ) ) {
		$messaggio = syncbooking_tu_handle_post();
	}
	$tema_attivo = syncbooking_ta_theme_is_active();
	$tab = syncbooking_ta_current_tab();
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'SyncBooking - Theme Backup & Settings', 'syncbooking' ); ?></h1>
		<p class="description" style="max-width:1100px;">
			<?php esc_html_e( 'The saved versions of this site and the photos nobody uses any more. To put a design on it - photos, pages and texts - use', 'syncbooking' ); ?>
			<a href="<?php echo esc_url( add_query_arg( array( 'page' => 'syncbooking-install-design' ), admin_url( 'admin.php' ) ) ); ?>"><?php esc_html_e( 'Install design', 'syncbooking' ); ?></a>.
		</p>

		<?php if ( $tema_attivo ) : ?>
			<h2 class="nav-tab-wrapper">
				<?php foreach ( syncbooking_ta_tabs() as $chiave => $etichetta ) : ?>
					<a class="nav-tab <?php echo $chiave === $tab ? 'nav-tab-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( array( 'page' => 'syncbooking-theme-photos', 'tab' => $chiave ), admin_url( 'admin.php' ) ) ); ?>"><?php echo esc_html( $etichetta ); ?></a>
				<?php endforeach; ?>
			</h2>
		<?php endif; ?>

		<?php
		if ( $messaggio ) {
			echo $messaggio; // phpcs:ignore WordPress.Security.EscapeOutput -- the sections escape their own output.
		}
		?>

		<?php if ( ! $tema_attivo ) : ?>
			<p style="max-width:1100px;"><?php esc_html_e( 'This page works with the SyncBooking Hospitality theme, which is not the active theme right now. Activate it to clean up the photos nobody uses and to save versions of everything you have written.', 'syncbooking' ); ?></p>
		<?php elseif ( 'pulizia' === $tab ) : ?>
			<?php syncbooking_ta_render_cleanup_section(); ?>
		<?php elseif ( 'manutenzione' === $tab && function_exists( 'syncbooking_tu_render_section' ) ) : ?>
			<?php syncbooking_tu_render_section(); ?>
		<?php elseif ( function_exists( 'syncbooking_tv_render_section' ) ) : ?>
			<?php syncbooking_tv_render_section(); ?>
		<?php endif; ?>
	</div>
	<?php
}
