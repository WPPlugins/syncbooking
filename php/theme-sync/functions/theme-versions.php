<?php
/**
 * Saved versions of what the SyncBooking Hospitality theme shows.
 *
 * Everything the site owner writes and chooses lives in two places: the theme's single
 * option (all the per-language overrides) and ordinary WordPress pages and posts. A
 * version is a JSON file holding both, plus the menus and the few core settings the
 * theme depends on, written under uploads/syncbooking-versioni/.
 *
 * Saving only reads. Restoring writes, so it always saves the current state first,
 * under the name "prima-del-ripristino": a restore can always be undone by restoring
 * that one. Photos are not inside a version - they are files, and they come from the
 * photo import of this same page.
 *
 * @package SyncBooking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SYNCBOOKING_TV_CARTELLA', 'syncbooking-versioni' );
define( 'SYNCBOOKING_TV_FORMATO', 1 );
define( 'SYNCBOOKING_TV_META', array( '_syncthemehosp_base_slug', '_syncthemehosp_seed_base_slug' ) );

/**
 * Folder of the saved versions, created and closed to the outside on first use.
 *
 * A version carries the whole text of the site, so it must not be downloadable by
 * guessing its address: the folder denies direct access, and the download button goes
 * through admin-post with a nonce.
 */
function syncbooking_tv_dir() {
	$uploads = wp_get_upload_dir();
	if ( ! empty( $uploads['error'] ) ) {
		return new WP_Error( 'uploads', $uploads['error'] );
	}

	$dir = trailingslashit( $uploads['basedir'] ) . SYNCBOOKING_TV_CARTELLA;
	if ( ! is_dir( $dir ) && ! wp_mkdir_p( $dir ) ) {
		return new WP_Error( 'mkdir', __( 'Could not create the folder of the saved versions.', 'syncbooking' ) );
	}

	$htaccess = $dir . '/.htaccess';
	if ( ! file_exists( $htaccess ) ) {
		file_put_contents( $htaccess, "Require all denied\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
	}
	$indice = $dir . '/index.php';
	if ( ! file_exists( $indice ) ) {
		file_put_contents( $indice, "<?php\n// Silence is golden.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
	}

	return $dir;
}

/** The pages and posts the theme created: they carry one of its own meta keys. */
function syncbooking_tv_theme_posts() {
	$ids = array();
	foreach ( SYNCBOOKING_TV_META as $chiave ) {
		$trovati = get_posts( array(
			'post_type'        => array( 'page', 'post' ),
			'post_status'      => array( 'publish', 'draft', 'pending', 'private', 'future' ),
			'posts_per_page'   => -1,
			'fields'           => 'ids',
			'orderby'          => 'ID',
			'order'            => 'ASC',
			'suppress_filters' => true,
			'meta_key'         => $chiave, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_compare'     => 'EXISTS',
		) );
		$ids = array_merge( $ids, $trovati );
	}

	return array_values( array_unique( array_map( 'absint', $ids ) ) );
}

/** Every meta of a post that belongs to the theme, plus the page template. */
function syncbooking_tv_post_meta( $id ) {
	$out = array();
	foreach ( (array) get_post_meta( $id ) as $chiave => $valori ) {
		if ( 0 !== strpos( $chiave, '_syncthemehosp' ) && '_wp_page_template' !== $chiave ) {
			continue;
		}
		$out[ $chiave ] = maybe_unserialize( $valori[0] );
	}

	return $out;
}

/** The menus the theme builds, one per language, with their items in order. */
function syncbooking_tv_menus() {
	$out = array();
	foreach ( (array) wp_get_nav_menus() as $menu ) {
		if ( 0 !== strpos( $menu->name, 'syncbooking_menu_' ) ) {
			continue;
		}
		$voci = array();
		foreach ( (array) wp_get_nav_menu_items( $menu->term_id ) as $voce ) {
			$oggetto_slug = '';
			if ( 'post_type' === $voce->type && $voce->object_id ) {
				$collegato = get_post( $voce->object_id );
				$oggetto_slug = $collegato ? $collegato->post_name : '';
			}
			$voci[] = array(
				'id'            => (int) $voce->ID,
				'titolo'        => (string) $voce->title,
				'url'           => (string) $voce->url,
				'tipo'          => (string) $voce->type,
				'oggetto'       => (string) $voce->object,
				'oggetto_slug'  => $oggetto_slug,
				'genitore'      => (int) $voce->menu_item_parent,
				'ordine'        => (int) $voce->menu_order,
				'classi'        => implode( ' ', (array) $voce->classes ),
				'destinazione'  => (string) $voce->target,
			);
		}
		$out[] = array(
			'nome'  => $menu->name,
			'posti' => array_keys( array_filter( (array) get_theme_mod( 'nav_menu_locations', array() ), function ( $id ) use ( $menu ) {
				return (int) $id === (int) $menu->term_id;
			} ) ),
			'voci'  => $voci,
		);
	}

	return $out;
}

/** Reads the whole state of the site's content. Changes nothing. */
function syncbooking_tv_build() {
	$opzione = get_option( 'syncbooking_theme_options', array() );
	$opzione = is_array( $opzione ) ? $opzione : array();
	// The photo-import bookkeeping belongs to this installation, not to its content.
	unset( $opzione['assets_import_jobs'], $opzione['media_imports'] );

	$contenuti = array();
	foreach ( syncbooking_tv_theme_posts() as $id ) {
		$post = get_post( $id );
		if ( ! $post ) {
			continue;
		}
		$genitore = $post->post_parent ? get_post( $post->post_parent ) : null;
		$contenuti[] = array(
			'tipo'         => $post->post_type,
			'slug'         => $post->post_name,
			'titolo'       => $post->post_title,
			'contenuto'    => $post->post_content,
			'riassunto'    => $post->post_excerpt,
			'stato'        => $post->post_status,
			'ordine'       => (int) $post->menu_order,
			'genitore'     => $genitore ? $genitore->post_name : '',
			'in_evidenza'  => (string) get_the_post_thumbnail_url( $id, 'full' ),
			'meta'         => syncbooking_tv_post_meta( $id ),
		);
	}

	$logo = get_theme_mod( 'custom_logo' );
	$icona = (int) get_option( 'site_icon', 0 );

	return array(
		'formato'    => SYNCBOOKING_TV_FORMATO,
		'creato'     => current_time( 'mysql' ),
		'sito'       => home_url(),
		'tema'       => array(
			'nome'     => (string) wp_get_theme()->get( 'Name' ),
			'versione' => (string) wp_get_theme()->get( 'Version' ),
			'design'   => function_exists( 'syncbooking_ta_active_subtheme_key' ) ? syncbooking_ta_active_subtheme_key() : '',
		),
		'opzione_tema' => $opzione,
		'contenuti'    => $contenuti,
		'menu'         => syncbooking_tv_menus(),
		'impostazioni' => array(
			'show_on_front'   => get_option( 'show_on_front' ),
			'pagina_iniziale' => ( $p = get_post( (int) get_option( 'page_on_front' ) ) ) ? $p->post_name : '',
			'pagina_articoli' => ( $b = get_post( (int) get_option( 'page_for_posts' ) ) ) ? $b->post_name : '',
			'nome_sito'       => get_option( 'blogname' ),
			'motto_sito'      => get_option( 'blogdescription' ),
			'logo'            => $logo ? (string) wp_get_attachment_url( $logo ) : '',
			'icona'           => $icona ? (string) wp_get_attachment_url( $icona ) : '',
		),
	);
}

/** File name of a version: sortable by date, with the name the owner typed. */
function syncbooking_tv_file_name( $nome ) {
	$nome = sanitize_title( $nome );
	$nome = $nome ? substr( $nome, 0, 60 ) : 'versione';

	return gmdate( 'Ymd-His' ) . '-' . $nome . '.json';
}

/** Writes the current state to a new file. Returns the file name or a WP_Error. */
function syncbooking_tv_save( $nome = '' ) {
	$dir = syncbooking_tv_dir();
	if ( is_wp_error( $dir ) ) {
		return $dir;
	}

	$dati = syncbooking_tv_build();
	// No name to type: a version is the day it was saved, in the site's own format.
	$dati['nome'] = '' === trim( (string) $nome ) ? date_i18n( 'd/m/Y H:i' ) : sanitize_text_field( $nome );

	$file = syncbooking_tv_file_name( $nome );
	$json = wp_json_encode( $dati, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
	if ( false === $json ) {
		return new WP_Error( 'json', __( 'The version could not be encoded.', 'syncbooking' ) );
	}
	if ( false === file_put_contents( trailingslashit( $dir ) . $file, $json ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		return new WP_Error( 'scrittura', __( 'The version could not be written to the uploads folder.', 'syncbooking' ) );
	}

	return $file;
}

/** Full path of a version, only if the name is one of ours and the file is there. */
function syncbooking_tv_path( $file ) {
	$file = basename( (string) $file );
	if ( ! preg_match( '/^[0-9]{8}-[0-9]{6}-[a-z0-9\-]{1,60}\.json$/', $file ) ) {
		return new WP_Error( 'nome', __( 'Unknown version.', 'syncbooking' ) );
	}
	$dir = syncbooking_tv_dir();
	if ( is_wp_error( $dir ) ) {
		return $dir;
	}
	$path = trailingslashit( $dir ) . $file;
	if ( ! is_file( $path ) ) {
		return new WP_Error( 'mancante', __( 'That version is not here any more.', 'syncbooking' ) );
	}

	return $path;
}

/** Reads a version from disk. */
function syncbooking_tv_read( $file ) {
	$path = syncbooking_tv_path( $file );
	if ( is_wp_error( $path ) ) {
		return $path;
	}
	$dati = json_decode( (string) file_get_contents( $path ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	if ( ! is_array( $dati ) || empty( $dati['formato'] ) ) {
		return new WP_Error( 'formato', __( 'That file is not a SyncBooking version.', 'syncbooking' ) );
	}
	if ( (int) $dati['formato'] > SYNCBOOKING_TV_FORMATO ) {
		return new WP_Error( 'formato', __( 'That version was saved by a newer plugin: update SyncBooking first.', 'syncbooking' ) );
	}

	return $dati;
}

/** The saved versions, newest first, with what each one holds. */
function syncbooking_tv_list() {
	$dir = syncbooking_tv_dir();
	if ( is_wp_error( $dir ) ) {
		return array();
	}
	$out = array();
	foreach ( (array) glob( trailingslashit( $dir ) . '*.json' ) as $path ) {
		$file = basename( $path );
		$dati = json_decode( (string) file_get_contents( $path ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		if ( ! is_array( $dati ) ) {
			continue;
		}
		$out[] = array(
			'file'      => $file,
			'nome'      => isset( $dati['nome'] ) ? (string) $dati['nome'] : '',
			'creato'    => isset( $dati['creato'] ) ? (string) $dati['creato'] : '',
			'sito'      => isset( $dati['sito'] ) ? (string) $dati['sito'] : '',
			'design'    => isset( $dati['tema']['design'] ) ? (string) $dati['tema']['design'] : '',
			'pagine'    => isset( $dati['contenuti'] ) ? count( (array) $dati['contenuti'] ) : 0,
			'testi'     => syncbooking_tv_count_overrides( isset( $dati['opzione_tema'] ) ? $dati['opzione_tema'] : array() ),
			'peso'      => (int) filesize( $path ),
		);
	}
	usort( $out, function ( $a, $b ) {
		return strcmp( $b['file'], $a['file'] );
	} );

	return $out;
}

/** How many single values the owner has overridden, counted through the nesting. */
function syncbooking_tv_count_overrides( $opzione ) {
	if ( ! isset( $opzione['overrides'] ) || ! is_array( $opzione['overrides'] ) ) {
		return 0;
	}
	$conta = 0;
	$pila = array( $opzione['overrides'] );
	while ( $pila ) {
		$nodo = array_pop( $pila );
		foreach ( (array) $nodo as $valore ) {
			if ( is_array( $valore ) ) {
				$pila[] = $valore;
			} else {
				$conta++;
			}
		}
	}

	return $conta;
}

/** Rewrites the addresses of the site the version came from onto this one. */
function syncbooking_tv_rewrite_urls( $valore, $da, $a ) {
	if ( '' === $da || $da === $a ) {
		return $valore;
	}
	if ( is_array( $valore ) ) {
		foreach ( $valore as $chiave => $dentro ) {
			$valore[ $chiave ] = syncbooking_tv_rewrite_urls( $dentro, $da, $a );
		}
		return $valore;
	}
	if ( is_string( $valore ) ) {
		return str_replace( array( $da, str_replace( 'https://', 'http://', $da ) ), $a, $valore );
	}

	return $valore;
}

/** The post a saved entry belongs to on this site, by theme meta first, then by slug. */
function syncbooking_tv_find_post( $voce ) {
	$lingua = isset( $voce['meta']['_syncthemehosp_language'] ) ? (string) $voce['meta']['_syncthemehosp_language'] : '';
	foreach ( SYNCBOOKING_TV_META as $chiave ) {
		if ( empty( $voce['meta'][ $chiave ] ) ) {
			continue;
		}
		$meta = array( array( 'key' => $chiave, 'value' => (string) $voce['meta'][ $chiave ] ) );
		if ( '' !== $lingua ) {
			$meta[] = array( 'key' => '_syncthemehosp_language', 'value' => $lingua );
		}
		$trovati = get_posts( array(
			'post_type'        => $voce['tipo'],
			'post_status'      => 'any',
			'posts_per_page'   => 1,
			'fields'           => 'ids',
			'suppress_filters' => true,
			'meta_query'       => $meta, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		) );
		if ( $trovati ) {
			return (int) $trovati[0];
		}
	}

	// Last resort, by slug - but only onto a post of the same language. The theme
	// gives a page the same slug in every language (villa, it/villa), so a plain slug
	// match made the Italian page overwrite the English one, and a bilingual site came
	// out with one page per pair instead of two.
	$per_slug = get_page_by_path( $voce['slug'], OBJECT, $voce['tipo'] );
	if ( ! $per_slug ) {
		return 0;
	}
	$sua_lingua = (string) get_post_meta( $per_slug->ID, '_syncthemehosp_language', true );
	if ( $sua_lingua !== $lingua ) {
		return 0;
	}

	return (int) $per_slug->ID;
}

/** Puts a saved version back, read from one of the files saved here. */
function syncbooking_tv_restore( $file ) {
	$dati = syncbooking_tv_read( $file );
	if ( is_wp_error( $dati ) ) {
		return $dati;
	}

	return syncbooking_tv_restore_data( $dati );
}

/**
 * Puts a version back from its data, wherever it came from: a file saved here, or the
 * base of a design downloaded while installing it.
 *
 * Writes pages, posts, menus, settings and the theme option, and always saves the
 * current state first, so a restore can be undone.
 */
function syncbooking_tv_restore_data( $dati, $lingue = null, $modo = 'intero' ) {
	if ( ! is_array( $dati ) || ! isset( $dati['contenuti'] ) ) {
		return new WP_Error( 'formato', __( 'That is not a SyncBooking version.', 'syncbooking' ) );
	}

	$lingue = is_array( $lingue ) ? array_filter( array_map( 'sanitize_key', $lingue ) ) : null;
	/** True when this entry belongs to a language we are not serving right now. */
	$fuori_lingua = function ( $lingua ) use ( $lingue ) {
		return $lingue && $lingua && ! in_array( $lingua, $lingue, true );
	};

	// Safety net first: whatever happens next can be undone by restoring this one.
	$prima = syncbooking_tv_save( 'prima-del-ripristino' );

	$da = isset( $dati['sito'] ) ? untrailingslashit( (string) $dati['sito'] ) : '';
	$a = untrailingslashit( home_url() );

	// 1. the theme's option, keeping this installation's own photo bookkeeping.
	$attuale = get_option( 'syncbooking_theme_options', array() );
	$attuale = is_array( $attuale ) ? $attuale : array();
	$nuova = syncbooking_tv_rewrite_urls( (array) $dati['opzione_tema'], $da, $a );
	foreach ( array( 'assets_import_jobs', 'media_imports' ) as $chiave ) {
		if ( isset( $attuale[ $chiave ] ) ) {
			$nuova[ $chiave ] = $attuale[ $chiave ];
		}
	}

	if ( 'aggiungi' === $modo ) {
		// Only the words of the languages being added, and only where this site
		// has none of its own: everything already written here is untouchable.
		$unione = $attuale;
		foreach ( (array) ( isset( $nuova['overrides'] ) ? $nuova['overrides'] : array() ) as $design => $override ) {
			$per_lingua = isset( $override['_languages'] ) && is_array( $override['_languages'] ) ? $override['_languages'] : array();
			foreach ( $per_lingua as $lingua_override => $valori ) {
				if ( $fuori_lingua( $lingua_override ) || isset( $unione['overrides'][ $design ]['_languages'][ $lingua_override ] ) ) {
					continue;
				}
				$unione['overrides'][ $design ]['_languages'][ $lingua_override ] = $valori;
			}
		}
		update_option( 'syncbooking_theme_options', $unione );
	} else {
		// A base was photographed on a site with its own languages: installing a
		// design must not decide for this one which languages it speaks.
		if ( null !== $lingue ) {
			foreach ( array( 'languages', 'default_language' ) as $suo ) {
				if ( isset( $attuale[ $suo ] ) ) {
					$nuova[ $suo ] = $attuale[ $suo ];
				} else {
					unset( $nuova[ $suo ] );
				}
			}
		}
		update_option( 'syncbooking_theme_options', $nuova );
	}

	// 2. pages and posts: updated where they exist, created where they do not.
	$aggiornate = 0;
	$create = 0;
	$slug_id = array();
	foreach ( (array) $dati['contenuti'] as $voce ) {
		$sua_lingua = isset( $voce['meta']['_syncthemehosp_language'] ) ? (string) $voce['meta']['_syncthemehosp_language'] : '';
		if ( $fuori_lingua( $sua_lingua ) ) {
			continue;
		}
		$voce = syncbooking_tv_rewrite_urls( $voce, $da, $a );
		$id = syncbooking_tv_find_post( $voce );
		$campi = array(
			'post_type'    => $voce['tipo'],
			'post_title'   => $voce['titolo'],
			'post_name'    => $voce['slug'],
			'post_content' => $voce['contenuto'],
			'post_excerpt' => $voce['riassunto'],
			'post_status'  => $voce['stato'],
			'menu_order'   => (int) $voce['ordine'],
		);
		if ( $id ) {
			$campi['ID'] = $id;
			wp_update_post( wp_slash( $campi ) );
			$aggiornate++;
		} else {
			$id = wp_insert_post( wp_slash( $campi ) );
			if ( is_wp_error( $id ) || ! $id ) {
				continue;
			}
			$create++;
		}
		// Two pages of different languages share a slug (villa, it/villa), so the map
		// is keyed by both; the plain slug is kept too, for looking up a parent.
		$lingua_voce = isset( $voce['meta']['_syncthemehosp_language'] ) ? (string) $voce['meta']['_syncthemehosp_language'] : '';
		$slug_id[ $voce['slug'] . '|' . $lingua_voce ] = (int) $id;
		if ( ! isset( $slug_id[ $voce['slug'] ] ) ) {
			$slug_id[ $voce['slug'] ] = (int) $id;
		}

		foreach ( (array) $voce['meta'] as $chiave => $valore ) {
			update_post_meta( $id, $chiave, $valore );
		}
	}

	// parents, once every page of the version exists on this site.
	foreach ( (array) $dati['contenuti'] as $voce ) {
		$lingua_voce = isset( $voce['meta']['_syncthemehosp_language'] ) ? (string) $voce['meta']['_syncthemehosp_language'] : '';
		$chiave = $voce['slug'] . '|' . $lingua_voce;
		if ( empty( $voce['genitore'] ) || empty( $slug_id[ $chiave ] ) ) {
			continue;
		}
		$padre = isset( $slug_id[ $voce['genitore'] . '|' . $lingua_voce ] )
			? $slug_id[ $voce['genitore'] . '|' . $lingua_voce ]
			: ( isset( $slug_id[ $voce['genitore'] ] ) ? $slug_id[ $voce['genitore'] ] : 0 );
		if ( $padre ) {
			// post_name too: WordPress had to suffix it while the page was still at the
			// top level next to its English twin, and under the new parent the plain
			// slug is free again.
			wp_update_post( array(
				'ID'          => $slug_id[ $chiave ],
				'post_parent' => $padre,
				'post_name'   => $voce['slug'],
			) );
		}
	}

	// 3. menus: rebuilt item by item, in the saved order.
	$menu_rifatti = 0;
	foreach ( (array) $dati['menu'] as $menu ) {
		// The menu's own name says which language it belongs to.
		$lingua_menu = preg_match( '/^syncbooking_menu_([a-z]{2})$/', (string) $menu['nome'], $trovato ) ? $trovato[1] : '';
		if ( $fuori_lingua( $lingua_menu ) ) {
			continue;
		}
		$oggetto = wp_get_nav_menu_object( $menu['nome'] );
		$menu_id = $oggetto ? (int) $oggetto->term_id : (int) wp_create_nav_menu( $menu['nome'] );
		if ( ! $menu_id || is_wp_error( $menu_id ) ) {
			continue;
		}
		foreach ( (array) wp_get_nav_menu_items( $menu_id ) as $vecchia ) {
			wp_delete_post( $vecchia->ID, true );
		}
		$mappa = array();
		foreach ( (array) $menu['voci'] as $voce ) {
			$campi = array(
				'menu-item-title'     => $voce['titolo'],
				'menu-item-url'       => syncbooking_tv_rewrite_urls( $voce['url'], $da, $a ),
				'menu-item-status'    => 'publish',
				'menu-item-type'      => 'custom',
				'menu-item-classes'   => $voce['classi'],
				'menu-item-target'    => $voce['destinazione'],
				'menu-item-position'  => (int) $voce['ordine'],
			);
			if ( 'post_type' === $voce['tipo'] && ! empty( $voce['oggetto_slug'] ) ) {
				// By address alone, "villa" is the English page: the Italian one
				// lives under /it/ and answers to the same word. The map built
				// above knows which is which, so ask it first.
				$chiave_voce = $voce['oggetto_slug'] . '|' . $lingua_menu;
				$collegato = isset( $slug_id[ $chiave_voce ] ) ? get_post( $slug_id[ $chiave_voce ] ) : null;
				if ( ! $collegato ) {
					$collegato = get_page_by_path( $voce['oggetto_slug'], OBJECT, $voce['oggetto'] );
				}
				if ( $collegato ) {
					$campi['menu-item-type'] = 'post_type';
					$campi['menu-item-object'] = $voce['oggetto'];
					$campi['menu-item-object-id'] = (int) $collegato->ID;
					unset( $campi['menu-item-url'] );
				}
			}
			if ( ! empty( $voce['genitore'] ) && isset( $mappa[ $voce['genitore'] ] ) ) {
				$campi['menu-item-parent-id'] = $mappa[ $voce['genitore'] ];
			}
			$nuovo = wp_update_nav_menu_item( $menu_id, 0, $campi );
			if ( ! is_wp_error( $nuovo ) ) {
				$mappa[ $voce['id'] ] = (int) $nuovo;
			}
		}
		if ( ! empty( $menu['posti'] ) ) {
			$posti = get_theme_mod( 'nav_menu_locations', array() );
			foreach ( (array) $menu['posti'] as $posto ) {
				$posti[ $posto ] = $menu_id;
			}
			set_theme_mod( 'nav_menu_locations', $posti );
		}
		$menu_rifatti++;
	}

	// 4. the handful of core settings the theme leans on.
	$imp = isset( $dati['impostazioni'] ) ? (array) $dati['impostazioni'] : array();
	if ( ! empty( $imp['nome_sito'] ) ) {
		update_option( 'blogname', $imp['nome_sito'] );
	}
	if ( isset( $imp['motto_sito'] ) ) {
		update_option( 'blogdescription', $imp['motto_sito'] );
	}
	if ( ! empty( $imp['pagina_iniziale'] ) ) {
		$iniziale = get_page_by_path( $imp['pagina_iniziale'] );
		if ( $iniziale ) {
			update_option( 'show_on_front', 'page' );
			update_option( 'page_on_front', (int) $iniziale->ID );
		}
	}
	if ( ! empty( $imp['pagina_articoli'] ) ) {
		$articoli = get_page_by_path( $imp['pagina_articoli'] );
		if ( $articoli ) {
			update_option( 'page_for_posts', (int) $articoli->ID );
		}
	}
	foreach ( array( 'logo' => 'custom_logo', 'icona' => 'site_icon' ) as $chiave => $dove ) {
		if ( empty( $imp[ $chiave ] ) ) {
			continue;
		}
		$id = attachment_url_to_postid( syncbooking_tv_rewrite_urls( $imp[ $chiave ], $da, $a ) );
		if ( ! $id ) {
			continue;
		}
		if ( 'custom_logo' === $dove ) {
			set_theme_mod( 'custom_logo', $id );
		} else {
			update_option( 'site_icon', $id );
		}
	}

	$nota = is_wp_error( $prima )
		? ' ' . esc_html__( 'Warning: the state before this restore could not be saved.', 'syncbooking' )
		: ' ' . esc_html( sprintf( /* translators: %s: file name */ __( 'The previous state was saved as %s.', 'syncbooking' ), $prima ) );

	return '<div class="notice notice-success is-dismissible"><p>' . esc_html( sprintf(
		/* translators: 1: updated pages, 2: created pages, 3: menus */
		__( 'Version restored: %1$s pages updated, %2$s created, %3$s menu(s) rebuilt.', 'syncbooking' ),
		$aggiornate,
		$create,
		$menu_rifatti
	) ) . $nota . '</p></div>';
}

/** Removes one saved version. */
function syncbooking_tv_delete( $file ) {
	$path = syncbooking_tv_path( $file );
	if ( is_wp_error( $path ) ) {
		return $path;
	}

	return unlink( $path ) ? true : new WP_Error( 'elimina', __( 'That version could not be deleted.', 'syncbooking' ) );
}

/** Takes a version saved on another site and puts it among the ones here. */
function syncbooking_tv_upload( $file ) {
	if ( empty( $file['tmp_name'] ) || ! is_uploaded_file( $file['tmp_name'] ) ) {
		return new WP_Error( 'caricamento', __( 'No file arrived.', 'syncbooking' ) );
	}
	$dati = json_decode( (string) file_get_contents( $file['tmp_name'] ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	if ( ! is_array( $dati ) || empty( $dati['formato'] ) || ! isset( $dati['contenuti'] ) ) {
		return new WP_Error( 'formato', __( 'That file is not a SyncBooking version.', 'syncbooking' ) );
	}
	$dir = syncbooking_tv_dir();
	if ( is_wp_error( $dir ) ) {
		return $dir;
	}
	$nome = isset( $dati['nome'] ) ? $dati['nome'] : 'caricata';
	$destinazione = trailingslashit( $dir ) . syncbooking_tv_file_name( 'caricata-' . $nome );
	if ( ! copy( $file['tmp_name'], $destinazione ) ) {
		return new WP_Error( 'copia', __( 'The uploaded version could not be saved.', 'syncbooking' ) );
	}

	return basename( $destinazione );
}

/** Download of a version: through admin-post, so the folder itself stays closed. */
function syncbooking_tv_handle_download() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to download a version.', 'syncbooking' ) );
	}
	check_admin_referer( 'syncbooking_tv_download' );
	$file = isset( $_GET['versione'] ) ? sanitize_file_name( wp_unslash( $_GET['versione'] ) ) : '';
	$path = syncbooking_tv_path( $file );
	if ( is_wp_error( $path ) ) {
		wp_die( esc_html( $path->get_error_message() ) );
	}
	nocache_headers();
	header( 'Content-Type: application/json; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="' . basename( $path ) . '"' );
	header( 'Content-Length: ' . filesize( $path ) );
	readfile( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile
	exit;
}
add_action( 'admin_post_syncbooking_tv_download', 'syncbooking_tv_handle_download' );

/** The buttons of the versions section. Returns the notice to print, if any. */
function syncbooking_tv_handle_post() {
	if ( empty( $_POST['syncbooking_tv_action'] ) ) {
		return '';
	}
	if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'syncbooking_tv' ) ) {
		return '';
	}
	$azione = sanitize_key( wp_unslash( $_POST['syncbooking_tv_action'] ) );
	$file = isset( $_POST['versione'] ) ? sanitize_file_name( wp_unslash( $_POST['versione'] ) ) : '';

	if ( 'salva' === $azione ) {
		$esito = syncbooking_tv_save();
		return is_wp_error( $esito )
			? '<div class="notice notice-error is-dismissible"><p>' . esc_html( $esito->get_error_message() ) . '</p></div>'
			: '<div class="notice notice-success is-dismissible"><p>' . esc_html( sprintf( /* translators: %s: file name */ __( 'Version saved: %s', 'syncbooking' ), $esito ) ) . '</p></div>';
	}

	if ( 'ripristina' === $azione ) {
		$esito = syncbooking_tv_restore( $file );
		return is_wp_error( $esito )
			? '<div class="notice notice-error is-dismissible"><p>' . esc_html( $esito->get_error_message() ) . '</p></div>'
			: $esito;
	}

	if ( 'elimina' === $azione ) {
		$esito = syncbooking_tv_delete( $file );
		return is_wp_error( $esito )
			? '<div class="notice notice-error is-dismissible"><p>' . esc_html( $esito->get_error_message() ) . '</p></div>'
			: '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Version deleted.', 'syncbooking' ) . '</p></div>';
	}

	if ( 'carica' === $azione && isset( $_FILES['file_versione'] ) ) {
		$esito = syncbooking_tv_upload( $_FILES['file_versione'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- validated inside.
		return is_wp_error( $esito )
			? '<div class="notice notice-error is-dismissible"><p>' . esc_html( $esito->get_error_message() ) . '</p></div>'
			: '<div class="notice notice-success is-dismissible"><p>' . esc_html( sprintf( /* translators: %s: file name */ __( 'Version uploaded: %s. Nothing has been restored yet.', 'syncbooking' ), $esito ) ) . '</p></div>';
	}

	return '';
}

/** Section 3 of the page: save, download, upload and restore a version. */
function syncbooking_tv_render_section() {
	$versioni = syncbooking_tv_list();
	?>
	<h2><?php esc_html_e( 'Saved versions of the site', 'syncbooking' ); ?></h2>
	<p style="max-width:1100px;"><?php esc_html_e( 'A version holds everything you have written and chosen: the theme settings with all the texts and images of every language, the theme pages and articles with their content, the menus, and the few WordPress settings the theme uses. Saving only reads, so it changes nothing. Photos are not inside a version: they are files, and they come from the import above.', 'syncbooking' ); ?></p>

	<form method="post">
		<?php wp_nonce_field( 'syncbooking_tv' ); ?>
		<p>
			<button type="submit" class="button button-primary" name="syncbooking_tv_action" value="salva"><?php esc_html_e( 'Save a version now', 'syncbooking' ); ?></button>
			<span class="description"><?php esc_html_e( 'It takes the day and time it is saved as its name.', 'syncbooking' ); ?></span>
		</p>
	</form>

	<?php if ( $versioni ) : ?>
		<table class="widefat striped">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Date', 'syncbooking' ); ?></th>
					<th><?php esc_html_e( 'Name', 'syncbooking' ); ?></th>
					<th><?php esc_html_e( 'What it holds', 'syncbooking' ); ?></th>
					<th><?php esc_html_e( 'Saved from', 'syncbooking' ); ?></th>
					<th></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $versioni as $v ) : ?>
					<tr>
						<td><?php echo esc_html( $v['creato'] ); ?></td>
						<td><?php echo esc_html( $v['nome'] ); ?></td>
						<td>
							<?php
							echo esc_html( sprintf(
								/* translators: 1: pages, 2: overridden values, 3: size in KB */
								__( '%1$s pages, %2$s texts, %3$s KB', 'syncbooking' ),
								$v['pagine'],
								$v['testi'],
								max( 1, (int) round( $v['peso'] / 1024 ) )
							) );
							?>
						</td>
						<td><?php echo esc_html( $v['sito'] ); ?><?php echo $v['design'] ? ' <code>' . esc_html( $v['design'] ) . '</code>' : ''; ?></td>
						<td>
							<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=syncbooking_tv_download&versione=' . rawurlencode( $v['file'] ) ), 'syncbooking_tv_download' ) ); ?>"><?php esc_html_e( 'Download', 'syncbooking' ); ?></a>
							<form method="post" style="display:inline;">
								<?php wp_nonce_field( 'syncbooking_tv' ); ?>
								<input type="hidden" name="versione" value="<?php echo esc_attr( $v['file'] ); ?>">
								<button type="submit" class="button" name="syncbooking_tv_action" value="ripristina" onclick="return confirm('<?php echo esc_js( __( 'Put this version back? The pages and the settings of the theme are overwritten with what it holds. The state of right now is saved first, so this can be undone.', 'syncbooking' ) ); ?>');"><?php esc_html_e( 'Restore', 'syncbooking' ); ?></button>
								<button type="submit" class="button" name="syncbooking_tv_action" value="elimina" onclick="return confirm('<?php echo esc_js( __( 'Delete this saved version?', 'syncbooking' ) ); ?>');"><?php esc_html_e( 'Delete', 'syncbooking' ); ?></button>
							</form>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php else : ?>
		<p class="description"><?php esc_html_e( 'No version saved yet.', 'syncbooking' ); ?></p>
	<?php endif; ?>

	<h3><?php esc_html_e( 'Bring a version from another site', 'syncbooking' ); ?></h3>
	<p class="description" style="max-width:1100px;"><?php esc_html_e( 'Upload a version downloaded from another site to find it in the list above. Uploading restores nothing on its own: you choose when, with the Restore button. The addresses of the other site are rewritten onto this one.', 'syncbooking' ); ?></p>
	<form method="post" enctype="multipart/form-data">
		<?php wp_nonce_field( 'syncbooking_tv' ); ?>
		<p>
			<input type="file" name="file_versione" accept="application/json,.json">
			<button type="submit" class="button" name="syncbooking_tv_action" value="carica"><?php esc_html_e( 'Upload a version', 'syncbooking' ); ?></button>
		</p>
	</form>
	<?php
}
