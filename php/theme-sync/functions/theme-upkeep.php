<?php
/**
 * Upkeep of a SyncBooking Hospitality site: the jobs a theme is not allowed to do.
 *
 * A theme may not quietly manage the site's content - wordpress.org asked for
 * exactly this on ticket #292974 - so the two jobs that still earn their keep
 * came here, where looking after a site is the whole point of the thing:
 *
 *  1. repairing navigation menu items whose target page has been trashed or
 *     deleted, which otherwise empties the header menu on the public site;
 *  2. linking existing articles to their translations by slug, which in the
 *     theme happened to you and here happens when you press the button;
 *  3. the daily push of the colours and the menu to SyncBooking, whose request
 *     this plugin was already the one making - only the alarm clock moves.
 *
 * Everything here needs the theme's own functions, so nothing runs when the
 * theme is not active.
 *
 * @package SyncBooking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** True when the theme is active AND old enough to expose what we need. */
function syncbooking_tu_theme_ready() {
	if ( ! function_exists( 'syncbooking_ta_theme_is_active' ) || ! syncbooking_ta_theme_is_active() ) {
		return false;
	}

	foreach ( array( 'syncthemehosp_page_templates', 'syncbooking_tc_enabled_languages', 'syncbooking_tc_theme_page_post' ) as $funzione ) {
		if ( ! function_exists( $funzione ) ) {
			return false;
		}
	}

	return true;
}

/**
 * Repoint navigation menu items whose target page is gone.
 *
 * WordPress hides a menu item whose target is trashed or deleted - it marks it
 * _invalid - so trashing one old duplicate page a menu item happened to point
 * at emptied the whole header on the public site. For every item whose target
 * is not published, this looks up the page the theme resolves for the same
 * slug in that menu's language; failing that, it matches the item's own label
 * against the theme's page titles; failing that too, it keeps the item alive
 * as a plain link to the address the old target used to occupy.
 *
 * Reads are cheap and it writes only when it finds something broken.
 *
 * @return int How many items it repaired.
 */
function syncbooking_tu_repair_menu_items() {
	if ( ! syncbooking_tu_theme_ready() || ! current_user_can( 'edit_theme_options' ) ) {
		return 0;
	}

	$templates = syncthemehosp_page_templates();
	$riparate  = 0;

	foreach ( syncbooking_tc_enabled_languages() as $lingua ) {
		$menu_id = function_exists( 'syncbooking_tc_wp_nav_menu_id' ) ? syncbooking_tc_wp_nav_menu_id( $lingua ) : 0;
		if ( ! $menu_id ) {
			continue;
		}

		// wp_get_nav_menu_items() filters out exactly the broken ones, so read
		// the menu-item posts raw instead.
		$voci = get_objects_in_term( $menu_id, 'nav_menu' );
		if ( is_wp_error( $voci ) || ! $voci ) {
			continue;
		}

		foreach ( $voci as $voce_id ) {
			if ( 'post_type' !== get_post_meta( $voce_id, '_menu_item_type', true ) ) {
				continue;
			}
			$oggetto_id = absint( get_post_meta( $voce_id, '_menu_item_object_id', true ) );
			if ( $oggetto_id && 'publish' === get_post_status( $oggetto_id ) ) {
				continue;
			}

			// Recover the slug the dead target lived at: WordPress renames a
			// trashed post's post_name to "<slug>__trashed(-N)".
			$slug      = '';
			$bersaglio = $oggetto_id ? get_post( $oggetto_id ) : null;
			if ( $bersaglio ) {
				$slug = preg_replace( '/__trashed(-\d+)?$/', '', $bersaglio->post_name );
			}

			$sostituta = null;
			if ( $slug && isset( $templates[ $slug ] ) ) {
				$sostituta = syncbooking_tc_theme_page_post( $slug, $lingua );
			}
			if ( ! $sostituta ) {
				$titolo_voce = get_the_title( $voce_id );
				foreach ( $templates as $slug_template => $template ) {
					$titolo_template = isset( $template['title'] ) ? $template['title'] : null;
					if ( is_string( $titolo_template ) && 0 === strcasecmp( trim( $titolo_voce ), $titolo_template ) ) {
						$sostituta = syncbooking_tc_theme_page_post( $slug_template, $lingua );
						break;
					}
				}
			}

			if ( $sostituta ) {
				update_post_meta( $voce_id, '_menu_item_object', 'page' );
				update_post_meta( $voce_id, '_menu_item_object_id', (int) $sostituta->ID );
				$riparate++;
				continue;
			}

			if ( $slug ) {
				update_post_meta( $voce_id, '_menu_item_type', 'custom' );
				update_post_meta( $voce_id, '_menu_item_url', home_url( '/' . $slug . '/' ) );
				$riparate++;
			}
		}
	}

	return $riparate;
}
add_action( 'admin_init', 'syncbooking_tu_repair_menu_items' );

/**
 * An article's language and base slug read from its own post_name.
 *
 * Mirrors the slug convention used everywhere else: no prefix for the default
 * language, "<lang>-" for the others.
 */
function syncbooking_tu_article_language_and_base_slug( $post_id ) {
	$predefinita = function_exists( 'syncbooking_tc_default_language' ) ? syncbooking_tc_default_language() : 'en';
	$slug        = (string) get_post_field( 'post_name', $post_id );

	foreach ( syncbooking_tc_enabled_languages() as $lingua ) {
		if ( $lingua === $predefinita ) {
			continue;
		}
		$prefisso = $lingua . '-';
		if ( 0 === strpos( $slug, $prefisso ) ) {
			return array( 'language' => $lingua, 'base_slug' => substr( $slug, strlen( $prefisso ) ) );
		}
	}

	return array( 'language' => $predefinita, 'base_slug' => $slug );
}

/**
 * Link existing articles to their translations by matching their slugs.
 *
 * Articles written before this site had more than one language carry none of
 * the meta the theme reads to know that two posts are the same article in two
 * languages, so its Languages column shows nothing for them. This fills that
 * meta in from the slug. Articles that already carry it are left alone, and no
 * text is ever touched.
 *
 * @return int How many articles it linked.
 */
function syncbooking_tu_link_articles_by_slug() {
	if ( ! syncbooking_tu_theme_ready() ) {
		return 0;
	}

	$ids    = get_posts( array(
		'post_type'      => 'post',
		'post_status'    => 'any',
		'posts_per_page' => -1,
		'fields'         => 'ids',
	) );
	$legati = 0;

	foreach ( $ids as $post_id ) {
		if ( get_post_meta( $post_id, '_syncthemehosp_seed_base_slug', true ) && get_post_meta( $post_id, '_syncthemehosp_language', true ) ) {
			continue;
		}

		$trovato = syncbooking_tu_article_language_and_base_slug( $post_id );
		update_post_meta( $post_id, '_syncthemehosp_seed_base_slug', $trovato['base_slug'] );
		update_post_meta( $post_id, '_syncthemehosp_language', $trovato['language'] );
		$legati++;
	}

	return $legati;
}

/**
 * The daily push of the site's colours and menu to SyncBooking.
 *
 * The booking pages do not live on this site: they are served by SyncBooking,
 * and they borrow the site's palette and menu so they do not look like a
 * stranger. The theme sends them whenever the Colours or Menu tab is saved;
 * this is the safety net, in case a save never arrived or something changed
 * elsewhere. The theme only builds the payload and fires an action - the
 * request itself has been this plugin's job since the theme stopped making
 * remote calls - so the schedule belongs here too.
 */
function syncbooking_tu_daily_colors_menu_push() {
	if ( function_exists( 'syncbooking_tc_send_colors_menu_to_api' ) ) {
		syncbooking_tc_send_colors_menu_to_api( true );
	}
}
add_action( 'syncbooking_tu_daily_colors_menu', 'syncbooking_tu_daily_colors_menu_push' );

/** Keep exactly one daily push scheduled, and only while the theme is active. */
function syncbooking_tu_schedule_daily_colors_menu() {
	// Up to 2.3.170 the theme scheduled this itself; the event it left behind
	// would keep firing at a hook nothing answers.
	if ( wp_next_scheduled( 'sbt_daily_colors_menu_sync' ) ) {
		wp_clear_scheduled_hook( 'sbt_daily_colors_menu_sync' );
	}

	$attivo    = function_exists( 'syncbooking_ta_theme_is_active' ) && syncbooking_ta_theme_is_active();
	$prossimo  = wp_next_scheduled( 'syncbooking_tu_daily_colors_menu' );

	if ( $attivo && ! $prossimo ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'syncbooking_tu_daily_colors_menu' );
	} elseif ( ! $attivo && $prossimo ) {
		wp_clear_scheduled_hook( 'syncbooking_tu_daily_colors_menu' );
	}
}
add_action( 'init', 'syncbooking_tu_schedule_daily_colors_menu' );

/**
 * The jobs this plugin runs on a schedule, described in words.
 *
 * Three things happen on this site without anyone pressing anything. Written
 * down here so the Maintenance tab can show them: a scheduled job nobody can
 * name is a scheduled job nobody can check.
 */
function syncbooking_tu_cron_jobs() {
	return array(
		'syncbooking_five_min_event' => array(
			'nome'   => __( 'Download of the booking data', 'syncbooking' ),
			'cosa'   => __( 'Brings down from SyncBooking everything the booking pages of this site need to show: the accommodations, their prices, what is still free and the texts. Without it those pages would keep showing whatever they were last told.', 'syncbooking' ),
			'quando' => __( 'Every 5 minutes', 'syncbooking' ),
		),
		'syncbooking_daily_appearance_push' => array(
			'nome'   => __( 'Send the look of the booking pages', 'syncbooking' ),
			'cosa'   => __( 'Sends SyncBooking the colours and the settings of the booking and manage pages this plugin creates, so they are rebuilt on the other side exactly as you set them here. It also happens the moment you save; this is the daily safety net.', 'syncbooking' ),
			'quando' => __( 'Once a day', 'syncbooking' ),
		),
		'syncbooking_tu_daily_colors_menu' => array(
			'nome'   => __( "Send the site's colours and menu", 'syncbooking' ),
			'cosa'   => __( 'Sends SyncBooking the palette and the menu of the SyncBooking Hospitality theme, so the booking engine looks like the rest of the site instead of a stranger. It also happens the moment you save the Colours or Menu tab; this is the daily safety net. Nothing is sent when the theme is not active.', 'syncbooking' ),
			'quando' => __( 'Once a day', 'syncbooking' ),
		),
	);
}

/** The scheduled jobs, what they do, and when they run next. */
function syncbooking_tu_render_cron_section() {
	?>
	<h2><?php esc_html_e( 'What runs on its own', 'syncbooking' ); ?></h2>
	<p style="max-width:1100px;">
		<?php esc_html_e( 'These are the jobs this plugin runs on a schedule, without anyone pressing anything. WordPress fires them when somebody visits the site, so on a quiet site they can run a little late.', 'syncbooking' ); ?>
	</p>
	<table class="widefat striped" style="max-width:1100px;">
		<thead>
			<tr>
				<th style="width:22%;"><?php esc_html_e( 'Job', 'syncbooking' ); ?></th>
				<th><?php esc_html_e( 'What it does', 'syncbooking' ); ?></th>
				<th style="width:12%;"><?php esc_html_e( 'How often', 'syncbooking' ); ?></th>
				<th style="width:14%;"><?php esc_html_e( 'Next run', 'syncbooking' ); ?></th>
				<th style="width:10%;"></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( syncbooking_tu_cron_jobs() as $gancio => $lavoro ) : ?>
				<?php
				$quando = wp_next_scheduled( $gancio );
				if ( $quando ) {
					$manca = $quando - time();
					$prossimo = $manca > 0
						/* translators: %s: human-readable time difference, e.g. "5 mins" */
						? sprintf( __( 'in %s', 'syncbooking' ), human_time_diff( time(), $quando ) )
						: __( 'at the next visit', 'syncbooking' );
				} else {
					$prossimo = __( 'not scheduled', 'syncbooking' );
				}
				?>
				<tr>
					<td><strong><?php echo esc_html( $lavoro['nome'] ); ?></strong><br><code style="font-size:11px;"><?php echo esc_html( $gancio ); ?></code></td>
					<td><?php echo esc_html( $lavoro['cosa'] ); ?></td>
					<td><?php echo esc_html( $lavoro['quando'] ); ?></td>
					<td><?php echo esc_html( $prossimo ); ?></td>
					<td>
						<form method="post">
							<?php wp_nonce_field( 'syncbooking_tu' ); ?>
							<input type="hidden" name="syncbooking_tu_gancio" value="<?php echo esc_attr( $gancio ); ?>">
							<button type="submit" class="button" name="syncbooking_tu_action" value="esegui_cron"><?php esc_html_e( 'Run now', 'syncbooking' ); ?></button>
						</form>
					</td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	<?php
}

/**
 * Languages this site has turned on but has no page of the design for.
 *
 * Turning a language on in the theme does not conjure its pages: until the
 * design is installed again - which would overwrite everything you have
 * written - that language has nowhere to live.
 */
function syncbooking_tu_lingue_da_riempire() {
	if ( ! syncbooking_tu_theme_ready() ) {
		return array();
	}

	$mancanti = array();
	foreach ( syncbooking_tc_enabled_languages() as $lingua ) {
		$presenti = get_posts( array(
			'post_type'      => 'page',
			'post_status'    => 'any',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_query'     => array(
				'relation' => 'AND',
				array( 'key' => '_syncthemehosp_base_slug', 'compare' => 'EXISTS' ),
				array( 'key' => '_syncthemehosp_language', 'value' => $lingua ),
			),
		) );
		if ( ! $presenti ) {
			$mancanti[] = $lingua;
		}
	}

	return $mancanti;
}

/**
 * Give those languages their pages, from the design's base.
 *
 * The base carries every language the theme offers: the ones nobody has
 * translated yet hold the English words, so a new language arrives with its
 * pages at the right addresses and something to translate over, rather than
 * with blank sheets. Only the missing languages are written, and only where
 * this site has nothing of its own - no text you have written is touched.
 *
 * A design with no base at all falls back to the theme's own page builder,
 * which makes the pages empty.
 *
 * @return array The languages that were filled in.
 */
function syncbooking_tu_aggiungi_lingue() {
	$lingue = syncbooking_tu_lingue_da_riempire();
	if ( ! $lingue ) {
		return array();
	}

	$dati = function_exists( 'syncbooking_ta_base_data' ) ? syncbooking_ta_base_data() : null;
	if ( $dati && function_exists( 'syncbooking_tv_restore_data' ) ) {
		$esito = syncbooking_tv_restore_data( $dati, $lingue, 'aggiungi' );
		if ( ! is_wp_error( $esito ) ) {
			return $lingue;
		}
	}

	if ( function_exists( 'syncbooking_ta_pagine_mancanti' ) ) {
		syncbooking_ta_pagine_mancanti();

		return $lingue;
	}

	return array();
}

/** The upkeep tab: the two jobs that used to happen without anyone asking. */
function syncbooking_tu_render_section() {
	syncbooking_tu_render_cron_section();
	?>
	<hr>

	<h2><?php esc_html_e( 'Add a language you have just enabled', 'syncbooking' ); ?></h2>
	<?php $sbt_da_riempire = syncbooking_tu_lingue_da_riempire(); ?>
	<p style="max-width:1100px;">
		<?php esc_html_e( 'Turning a language on in the theme does not create its pages. This gives them to it, taken from the design: at the right addresses, and carrying the English words where nobody has translated the design into that language yet - something to translate over, rather than eighteen blank pages. Nothing already on this site is touched, in any language.', 'syncbooking' ); ?>
	</p>
	<?php if ( $sbt_da_riempire ) : ?>
		<p><strong><?php echo esc_html( sprintf( /* translators: %s: list of language codes */ __( 'Waiting for their pages: %s', 'syncbooking' ), implode( ', ', array_map( 'strtoupper', $sbt_da_riempire ) ) ) ); ?></strong></p>
		<form method="post">
			<?php wp_nonce_field( 'syncbooking_tu' ); ?>
			<p><button type="submit" class="button button-primary" name="syncbooking_tu_action" value="aggiungi_lingue"><?php esc_html_e( 'Create the pages of those languages', 'syncbooking' ); ?></button></p>
		</form>
	<?php else : ?>
		<p class="description"><?php esc_html_e( 'Every language turned on here already has its pages.', 'syncbooking' ); ?></p>
	<?php endif; ?>

	<?php if ( function_exists( 'syncbooking_tf_render_section' ) ) : ?>
		<hr>
		<?php syncbooking_tf_render_section(); ?>
	<?php endif; ?>

	<hr>

	<h2><?php esc_html_e( 'Repair the menu links', 'syncbooking' ); ?></h2>
	<p style="max-width:1100px;">
		<?php esc_html_e( 'When a page a menu entry points at is trashed or deleted, WordPress hides that entry - and a header menu can empty out on the public site without anyone touching the menu. This points those entries back at the right page of the design, by slug, or keeps them alive as a plain link. It runs on its own whenever you open the admin, and only writes when it finds something broken; the button is here so you can see it happen.', 'syncbooking' ); ?>
	</p>
	<form method="post">
		<?php wp_nonce_field( 'syncbooking_tu' ); ?>
		<p><button type="submit" class="button" name="syncbooking_tu_action" value="ripara_menu"><?php esc_html_e( 'Repair the menu links now', 'syncbooking' ); ?></button></p>
	</form>

	<hr>

	<h2><?php esc_html_e( 'Link the articles across languages', 'syncbooking' ); ?></h2>
	<p style="max-width:1100px;">
		<?php esc_html_e( 'Articles written before this site had a second language are not tied to their translations, so the Languages column on the Articles list has nothing to show for them. This ties them together by reading their slug - "my-article" and "it-my-article" are the same article in two languages. No text is touched, and articles already linked are left alone. The theme used to do this by itself the first time you opened the admin; now it happens when you ask.', 'syncbooking' ); ?>
	</p>
	<form method="post">
		<?php wp_nonce_field( 'syncbooking_tu' ); ?>
		<p><button type="submit" class="button" name="syncbooking_tu_action" value="lega_articoli"><?php esc_html_e( 'Link the existing articles', 'syncbooking' ); ?></button></p>
	</form>
	<?php
}

/** Handle the two buttons above. Returns the notice to print, or ''. */
function syncbooking_tu_handle_post() {
	if ( ! isset( $_POST['syncbooking_tu_action'] ) || ! current_user_can( 'manage_options' ) ) {
		return '';
	}
	if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'syncbooking_tu' ) ) {
		return '';
	}

	$azione = sanitize_key( wp_unslash( $_POST['syncbooking_tu_action'] ) );

	if ( 'aggiungi_lingue' === $azione ) {
		$fatte = syncbooking_tu_aggiungi_lingue();
		$testo = $fatte
			/* translators: %s: list of language codes */
			? sprintf( __( 'Pages created for: %s. The words are English where the design has no translation yet.', 'syncbooking' ), implode( ', ', array_map( 'strtoupper', $fatte ) ) )
			: __( 'Nothing to do: every language turned on here already has its pages.', 'syncbooking' );
		// A new page language also needs its contact forms.
		$moduli = function_exists( 'syncbooking_tf_ensure_forms' ) ? syncbooking_tf_ensure_forms() : '';
		if ( '' !== $moduli ) {
			$testo .= ' ' . $moduli;
		}

		return '<div class="notice notice-success"><p>' . esc_html( $testo ) . '</p></div>';
	}

	if ( 'crea_moduli' === $azione && function_exists( 'syncbooking_tf_ensure_forms' ) ) {
		$testo = syncbooking_tf_ensure_forms();
		if ( '' === $testo ) {
			$testo = __( 'Nothing to do: every form the design needs is already there.', 'syncbooking' );
		}

		return '<div class="notice notice-success"><p>' . esc_html( $testo ) . '</p></div>';
	}

	if ( 'ripara_menu' === $azione ) {
		$quante = syncbooking_tu_repair_menu_items();
		$testo  = $quante
			? sprintf( /* translators: %d: number of menu entries */ _n( '%d menu entry repaired.', '%d menu entries repaired.', $quante, 'syncbooking' ), $quante )
			: __( 'Nothing to repair: every menu entry points at a page that is there.', 'syncbooking' );

		return '<div class="notice notice-success"><p>' . esc_html( $testo ) . '</p></div>';
	}

	if ( 'esegui_cron' === $azione ) {
		$gancio  = isset( $_POST['syncbooking_tu_gancio'] ) ? sanitize_key( wp_unslash( $_POST['syncbooking_tu_gancio'] ) ) : '';
		$lavori  = syncbooking_tu_cron_jobs();
		if ( ! isset( $lavori[ $gancio ] ) ) {
			return '';
		}

		// Some of these jobs print as they go; this page is not their output.
		ob_start();
		do_action( $gancio );
		ob_end_clean();

		/* translators: %s: the name of the scheduled job */
		$testo = sprintf( __( '%s: done now, without waiting for its turn.', 'syncbooking' ), $lavori[ $gancio ]['nome'] );

		return '<div class="notice notice-success"><p>' . esc_html( $testo ) . '</p></div>';
	}

	if ( 'lega_articoli' === $azione ) {
		$quanti = syncbooking_tu_link_articles_by_slug();
		$testo  = $quanti
			? sprintf( /* translators: %d: number of articles */ _n( '%d article linked.', '%d articles linked.', $quanti, 'syncbooking' ), $quanti )
			: __( 'Nothing to link: every article already knows its language.', 'syncbooking' );

		return '<div class="notice notice-success"><p>' . esc_html( $testo ) . '</p></div>';
	}

	return '';
}
