<?php
/**
 * SyncBooking > Website: the settings of a SyncBooking Hospitality site that
 * are not about its look - the page languages, what the property sells and
 * the names of its units, the header and footer texts, the contact forms, the
 * menu, and the theme's pages (disable, restore, reset to the original text).
 *
 * Up to theme 2.3.178 this was the theme's own screen under Appearance.
 * WordPress.org wants a theme to keep only appearance settings, in the
 * Customizer: from 2.3.179 the theme keeps the design, the colours, the
 * logos and the home page layout there, and this screen - moved here with the
 * same fields - manages the rest. It reads and writes the same option the
 * theme reads (syncbooking_theme_options), so nothing saved before is lost.
 *
 * The screen appears only with a theme that no longer has a screen of its own
 * (with an older theme its own screen stays the one in use, and this one
 * keeps out of the way) and that offers the functions the fields are drawn
 * with. Every function here is prefixed syncbooking_ts_.
 *
 * @package SyncBooking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** True when a SyncBooking theme without its own settings screen is active. */
function syncbooking_ts_theme_ready() {
	if ( ! function_exists( 'syncbooking_ta_theme_is_active' ) || ! syncbooking_ta_theme_is_active() ) {
		return false;
	}
	if ( function_exists( 'syncthemehosp_render_admin_page' ) ) {
		return false; // An older theme, still with its own screen under Appearance.
	}
	if ( ! defined( 'SYNCTHEMEHOSP_OPTION' ) ) {
		return false;
	}
	$needed = array(
		'syncthemehosp_get_options',
		'syncthemehosp_default_options',
		'syncthemehosp_subthemes',
		'syncthemehosp_load_active_data',
		'syncbooking_tc_active_overrides',
		'syncbooking_tc_render_admin_fields',
		'syncbooking_tc_render_link_target_control',
		'syncthemehosp_page_templates',
		'syncbooking_tc_enabled_languages',
		'syncbooking_tc_create_theme_pages',
	);
	foreach ( $needed as $function ) {
		if ( ! function_exists( $function ) ) {
			return false;
		}
	}
	return true;
}

function syncbooking_ts_admin_menu() {
	if ( ! syncbooking_ts_theme_ready() ) {
		return;
	}
	add_submenu_page(
		'syncbooking-settings',
		__( 'SyncBooking - Website', 'syncbooking' ),
		__( 'Website', 'syncbooking' ),
		'edit_theme_options',
		'syncbooking-website',
		'syncbooking_ts_render_admin_page',
		1
	);
}
add_action( 'admin_menu', 'syncbooking_ts_admin_menu', 11 );

/**
 * Bookmarks of the theme's old screen (themes.php?page=syncbooking-theme)
 * land here, on the same tab; its Colours tab now lives in the Customizer.
 * Runs on admin_menu, before WordPress turns an address it no longer knows
 * into "Sorry, you are not allowed to access this page".
 */
function syncbooking_ts_redirect_old_screen() {
	if ( ! isset( $_GET['page'] ) || 'syncbooking-theme' !== sanitize_key( wp_unslash( $_GET['page'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return;
	}
	if ( ! syncbooking_ts_theme_ready() || ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'themes'; // phpcs:ignore WordPress.Security.NonceVerification
	if ( 'colors' === $tab ) {
		wp_safe_redirect( admin_url( 'customize.php?autofocus[section]=syncthemehosp_colours' ) );
		exit;
	}
	$map = array( 'home' => 'pages', 'general' => 'themes' );
	wp_safe_redirect( syncbooking_ts_admin_tab_url( isset( $map[ $tab ] ) ? $map[ $tab ] : $tab ) );
	exit;
}
add_action( 'admin_menu', 'syncbooking_ts_redirect_old_screen', 99 );

/** The screen's look and behaviour, and the theme's field controls it draws. */
function syncbooking_ts_enqueue_assets() {
	if ( ! isset( $_GET['page'] ) || 'syncbooking-website' !== sanitize_key( wp_unslash( $_GET['page'] ) ) || ! syncbooking_ts_theme_ready() ) { // phpcs:ignore WordPress.Security.NonceVerification
		return;
	}
	if ( function_exists( 'syncbooking_tc_enqueue_admin_field_assets' ) ) {
		syncbooking_tc_enqueue_admin_field_assets();
	}
	wp_enqueue_style( 'syncbooking-website', syncbooking_PLUGIN_URL . 'admin/css/website-settings.css', array(), syncbooking_PLUGIN_VERSION );
	wp_enqueue_script( 'syncbooking-website', syncbooking_PLUGIN_URL . 'admin/js/website-settings.js', array(), syncbooking_PLUGIN_VERSION, true );
	wp_add_inline_script( 'syncbooking-website', 'window.sbtWebsite = ' . wp_json_encode( array( 'option' => SYNCTHEMEHOSP_OPTION ) ) . ';', 'before' );
}
add_action( 'admin_enqueue_scripts', 'syncbooking_ts_enqueue_assets' );

/**
 * The theme hands its colours and menu to SyncBooking after every save: the
 * theme only builds them and fires syncthemehosp_colors_menu_ready, which this
 * plugin answers (see sync-booking.php).
 */
function syncbooking_ts_send_colors_menu() {
	if ( function_exists( 'syncbooking_tc_send_colors_menu_to_api' ) ) {
		syncbooking_tc_send_colors_menu_to_api();
	}
}

/** The colours now change in the Customizer: send them when it is published. */
function syncbooking_ts_after_customizer_save() {
	if ( function_exists( 'syncbooking_ta_theme_is_active' ) && syncbooking_ta_theme_is_active() ) {
		syncbooking_ts_send_colors_menu();
	}
}
add_action( 'customize_save_after', 'syncbooking_ts_after_customizer_save' );

function syncbooking_ts_display_version() {
	// The theme's version: these settings belong to it.
	return 'V' . ( defined( 'SYNCTHEMEHOSP_VERSION' ) ? SYNCTHEMEHOSP_VERSION : '2.1.30' );
}

/**
 * Labels of the theme settings screen. They go through the WordPress
 * translation functions like every other admin string, so they follow the
 * administrator's own language; the old per-theme "admin language" switch
 * no longer picks between two hardcoded sets.
 */
function syncbooking_ts_t( $key ) {
	$labels = array(
		'choose_subtheme'  => __( 'Choose subtheme', 'syncbooking' ),
		'theme_note'       => __( 'Each subtheme keeps separate layout, header, footer, menu, pages and editable content.', 'syncbooking' ),
		'save_theme'       => __( 'Save theme settings', 'syncbooking' ),
		'admin_language'   => __( 'Admin language', 'syncbooking' ),
		'default_language' => __( 'Default site language', 'syncbooking' ),
		'site_languages'   => __( 'Page languages', 'syncbooking' ),
		'reset_template'   => __( 'Reset template', 'syncbooking' ),
		'reset_note'       => __( 'Restore the selected subtheme to its original content and remove saved changes for that subtheme.', 'syncbooking' ),
	);

	return $labels[ $key ] ?? $key;
}

function syncbooking_ts_site_address_line_value( $site, $line ) {
	$site = is_array( $site ) ? $site : array();
	$key = 'address_line_' . absint( $line );
	if ( isset( $site[ $key ] ) && '' !== trim( (string) $site[ $key ] ) ) {
		return trim( (string) $site[ $key ] );
	}

	$parts = preg_split( '#<br\s*/?>#i', (string) ( $site['address'] ?? '' ) );
	$index = max( 0, absint( $line ) - 1 );
	return isset( $parts[ $index ] ) ? trim( wp_strip_all_tags( $parts[ $index ] ) ) : '';
}

function syncbooking_ts_trash_theme_page_posts( $slug ) {
	foreach ( syncbooking_tc_enabled_languages() as $language ) {
		syncbooking_tc_trash_owned_theme_pages( $slug, $language );
	}
}

function syncbooking_ts_disable_theme_page( $slug, $subtheme = '' ) {
	$slug = sanitize_title( $slug );
	$subtheme = '' === $subtheme ? syncthemehosp_active_subtheme_key() : sanitize_key( $subtheme );
	if ( '' === $slug || in_array( $slug, array( 'home', 'contacts' ), true ) ) {
		return false;
	}

	$pages = syncthemehosp_page_templates();
	if ( ! isset( $pages[ $slug ] ) ) {
		return false;
	}
	if ( ! empty( $pages[ $slug ]['custom_house'] ) ) {
		return false;
	}

	$options = syncthemehosp_get_options();
	if ( ! isset( $options['disabled_theme_pages'] ) || ! is_array( $options['disabled_theme_pages'] ) ) {
		$options['disabled_theme_pages'] = array();
	}
	if ( ! isset( $options['disabled_theme_pages'][ $subtheme ] ) || ! is_array( $options['disabled_theme_pages'][ $subtheme ] ) ) {
		$options['disabled_theme_pages'][ $subtheme ] = array();
	}

	$options['disabled_theme_pages'][ $subtheme ][] = $slug;
	$options['disabled_theme_pages'][ $subtheme ] = array_values( array_unique( array_map( 'sanitize_title', $options['disabled_theme_pages'][ $subtheme ] ) ) );
	update_option( SYNCTHEMEHOSP_OPTION, $options );

	syncbooking_ts_trash_theme_page_posts( $slug );
	return true;
}

function syncbooking_ts_restore_theme_page( $slug, $subtheme = '' ) {
	$slug = sanitize_title( $slug );
	$subtheme = '' === $subtheme ? syncthemehosp_active_subtheme_key() : sanitize_key( $subtheme );
	if ( '' === $slug ) {
		return false;
	}

	$options = syncthemehosp_get_options();
	if ( isset( $options['disabled_theme_pages'][ $subtheme ] ) && is_array( $options['disabled_theme_pages'][ $subtheme ] ) ) {
		$options['disabled_theme_pages'][ $subtheme ] = array_values( array_diff( array_map( 'sanitize_title', $options['disabled_theme_pages'][ $subtheme ] ), array( $slug ) ) );
	}
	update_option( SYNCTHEMEHOSP_OPTION, $options );

	syncbooking_tc_create_theme_pages();
	return true;
}

/**
 * True only if $post_id is THE ONE page the theme currently resolves for its
 * own tracked slug+language - not just "some page whose slug happens to
 * match a template". Most pages on a real site have no
 * _syncthemehosp_base_slug postmeta at all (it's only ever set by
 * create_theme_pages() itself; plenty of legitimately-live pages predate
 * that or were never touched by it), so requiring that meta up front - an
 * earlier version of this function did exactly that - misclassified the
 * majority of real, currently-live theme pages as "unmanaged" right
 * alongside the orphaned duplicates this check exists to catch. Reuses
 * syncbooking_tc_is_theme_page_post()'s own lenient slug resolution (postmeta
 * if present, post_name otherwise) so a page missing that meta is judged the
 * same way the rest of the theme already judges it, then cross-checks
 * against syncbooking_tc_theme_page_post()'s resolution for that slug+
 * language - which itself falls back to get_page_by_path(), i.e. "whichever
 * page actually lives at that URL right now" - to single out the real page
 * from any orphaned duplicate sharing its recognized slug.
 */
function syncbooking_ts_is_canonical_theme_page( $post_id ) {
	if ( ! syncbooking_tc_is_theme_page_post( $post_id ) ) {
		return false;
	}

	// Checks every enabled language rather than trusting
	// syncbooking_tc_page_language_for_post()'s single guess (postmeta if
	// present, default language otherwise): a real non-default-language page
	// missing its _syncthemehosp_language meta would have that guess default
	// to the WRONG language, get compared against that other language's
	// canonical page, and read as an orphan even though it's the genuine,
	// currently-live page for its own language.
	$base_slug = syncthemehosp_page_base_slug_for_post( $post_id );
	foreach ( syncbooking_tc_enabled_languages() as $language ) {
		$canonical = syncbooking_tc_theme_page_post( $base_slug, $language );
		if ( $canonical && (int) $canonical->ID === (int) $post_id ) {
			return true;
		}
	}

	return false;
}

/**
 * Builds the list of page IDs the theme does NOT manage, using
 * syncbooking_ts_is_canonical_theme_page() above.
 */
function syncbooking_ts_unmanaged_page_ids() {
	// 'any' looks like it would cover every status, but WP_Query explicitly
	// excludes 'trash' (and 'auto-draft') from it - every status a page can
	// actually have is listed out here instead, so a trashed foreign page
	// doesn't just vanish from view.
	$ids = get_posts( array(
		'post_type'      => 'page',
		'post_status'    => array( 'publish', 'future', 'draft', 'pending', 'private', 'trash' ),
		'posts_per_page' => -1,
		'fields'         => 'ids',
	) );

	// Belt-and-suspenders on top of syncbooking_ts_is_canonical_theme_page():
	// build the exact set of post IDs the Core/Internal pages tables resolve
	// and link "Edit page fields" to, using the very same
	// syncbooking_tc_theme_page_post() calls (every known page slug x every
	// enabled language), and exclude those IDs directly. Two checks that are
	// each independently re-derived are only guaranteed to agree if one is
	// literally built from the other's inputs - this makes sure a page
	// showing as the live one up in Core/Internal pages can never also show
	// up down here, even if some future edge case made
	// is_canonical_theme_page() disagree with it.
	$canonical_ids = array();
	foreach ( syncthemehosp_page_templates() as $slug => $page ) {
		foreach ( syncbooking_tc_enabled_languages() as $language ) {
			$canonical_post = syncbooking_tc_theme_page_post( $slug, $language );
			if ( $canonical_post ) {
				$canonical_ids[ $canonical_post->ID ] = true;
			}
		}
	}

	return array_values( array_filter( $ids, function ( $id ) use ( $canonical_ids ) {
		return ! isset( $canonical_ids[ $id ] ) && ! syncbooking_ts_is_canonical_theme_page( $id );
	} ) );
}

function syncbooking_ts_sanitize_options( $raw ) {
	// Everything already saved is kept, including what other screens write
	// (the Customizer, the front-end editor, the plugin's own tools); this
	// screen changes only the fields it shows.
	$existing = syncthemehosp_get_options();
	$options = array_merge( syncthemehosp_default_options(), $existing );
	$subthemes = syncthemehosp_subthemes();
	// The design, the home hero, the colours, the logos and the hidden home
	// sections belong to the Customizer: this screen keeps what is saved.
	$subtheme = isset( $existing['subtheme'] ) ? sanitize_key( $existing['subtheme'] ) : 'theme01';
	$options['subtheme'] = isset( $subthemes[ $subtheme ] ) ? $subtheme : 'theme01';

	$options['overrides'] = isset( $existing['overrides'] ) && is_array( $existing['overrides'] ) ? $existing['overrides'] : array();
	$options['custom_house_pages'] = isset( $existing['custom_house_pages'] ) && is_array( $existing['custom_house_pages'] ) ? $existing['custom_house_pages'] : array();
	$options['disabled_theme_pages'] = isset( $existing['disabled_theme_pages'] ) && is_array( $existing['disabled_theme_pages'] ) ? $existing['disabled_theme_pages'] : array();
	$options['cf7_forms'] = isset( $existing['cf7_forms'] ) && is_array( $existing['cf7_forms'] ) ? $existing['cf7_forms'] : array();
	// The form choices are posted only by the Header & Footer tab: apply them
	// after the saved ones are carried over (they used to be read before $existing
	// existed and then overwritten by it, so a new choice was never stored).
	if ( isset( $raw['cf7_forms'] ) && is_array( $raw['cf7_forms'] ) ) {
		foreach ( syncbooking_ts_cf7_slots() as $sbt_cf7_slot ) {
			if ( isset( $raw['cf7_forms'][ $sbt_cf7_slot ] ) ) {
				$options['cf7_forms'][ $sbt_cf7_slot ] = absint( $raw['cf7_forms'][ $sbt_cf7_slot ] );
			}
		}
	}
	$options['nav_extra'] = isset( $existing['nav_extra'] ) && is_array( $existing['nav_extra'] ) ? $existing['nav_extra'] : array();
	$options['nav_removed'] = isset( $existing['nav_removed'] ) && is_array( $existing['nav_removed'] ) ? $existing['nav_removed'] : array();
	// Hide/show state for home + page sections/buttons - saved only via their own
	// AJAX toggle (sbt_ajax_toggle_*), never submitted by any settings form, so it
	// must be explicitly carried over here or every regular "Save" on any admin
	// tab silently resets everything back to visible.
	$options['hidden_home_sections'] = isset( $existing['hidden_home_sections'] ) && is_array( $existing['hidden_home_sections'] ) ? $existing['hidden_home_sections'] : array();
	$options['hidden_home_buttons'] = isset( $existing['hidden_home_buttons'] ) && is_array( $existing['hidden_home_buttons'] ) ? $existing['hidden_home_buttons'] : array();
	$options['hidden_page_sections'] = isset( $existing['hidden_page_sections'] ) && is_array( $existing['hidden_page_sections'] ) ? $existing['hidden_page_sections'] : array();
	$options['hidden_page_buttons'] = isset( $existing['hidden_page_buttons'] ) && is_array( $existing['hidden_page_buttons'] ) ? $existing['hidden_page_buttons'] : array();
	// Same reasoning as the hidden_* fields above: media_imports and
	// assets_import_jobs are only ever written by the assets importer (never
	// submitted by any settings form), and postmeta_prefix_migrated is only
	// ever written by the one-time postmeta migration - all three must be
	// carried over explicitly or any regular settings save silently erases
	// them (which is exactly what happened during testing on 2026-07-29,
	// wiping the media-import history/status for one subtheme).
	$options['media_imports'] = isset( $existing['media_imports'] ) && is_array( $existing['media_imports'] ) ? $existing['media_imports'] : array();
	$options['assets_import_jobs'] = isset( $existing['assets_import_jobs'] ) && is_array( $existing['assets_import_jobs'] ) ? $existing['assets_import_jobs'] : array();
	$options['postmeta_prefix_migrated'] = ! empty( $existing['postmeta_prefix_migrated'] );
	$options['home_variant'] = isset( $existing['home_variant'] ) && is_array( $existing['home_variant'] ) ? $existing['home_variant'] : array();
	if ( isset( $raw['nav_extra'] ) || isset( $raw['nav_removed'] ) ) {
		$nav_extra = array();
		if ( isset( $raw['nav_extra'] ) && is_array( $raw['nav_extra'] ) ) {
			foreach ( $raw['nav_extra'] as $extra_item ) {
				if ( ! is_array( $extra_item ) ) {
					continue;
				}
				$label = isset( $extra_item['label'] ) ? sanitize_text_field( wp_unslash( $extra_item['label'] ) ) : '';
				if ( '' === trim( $label ) ) {
					continue;
				}
				$url = isset( $extra_item['url'] ) ? syncbooking_tc_sanitize_editable_override( 'NAV.extra.url', wp_unslash( $extra_item['url'] ) ) : '';
				$nav_extra[] = array(
					'label' => $label,
					'url'   => $url,
					'key'   => 'extra_' . substr( md5( $label . '|' . $url ), 0, 8 ),
				);
			}
		}
		$options['nav_extra'][ $options['subtheme'] ] = $nav_extra;

		$nav_removed = array();
		if ( isset( $raw['nav_removed'] ) && is_array( $raw['nav_removed'] ) ) {
			foreach ( $raw['nav_removed'] as $removed_key ) {
				$removed_key = sanitize_key( wp_unslash( $removed_key ) );
				if ( '' !== $removed_key ) {
					$nav_removed[] = $removed_key;
				}
			}
		}
		$options['nav_removed'][ $options['subtheme'] ] = array_values( array_unique( $nav_removed ) );
	}
	$options['admin_language'] = isset( $raw['admin_language'] ) && in_array( sanitize_key( wp_unslash( $raw['admin_language'] ) ), array( 'it', 'en' ), true ) ? sanitize_key( wp_unslash( $raw['admin_language'] ) ) : ( isset( $existing['admin_language'] ) ? $existing['admin_language'] : 'en' );
	$options['edit_mode'] = isset( $raw['edit_mode'] ) && in_array( sanitize_key( wp_unslash( $raw['edit_mode'] ) ), array( 'standard', 'visual' ), true ) ? sanitize_key( wp_unslash( $raw['edit_mode'] ) ) : syncbooking_tc_edit_mode();
	$available_languages = syncbooking_tc_available_languages();
	$default_language = isset( $raw['default_language'] ) ? sanitize_key( wp_unslash( $raw['default_language'] ) ) : syncbooking_tc_default_language();
	$options['default_language'] = isset( $available_languages[ $default_language ] ) ? $default_language : 'en';
	$languages = isset( $raw['languages'] ) && is_array( $raw['languages'] ) ? array_map( 'sanitize_key', wp_unslash( $raw['languages'] ) ) : syncbooking_tc_enabled_languages();
	$languages[] = 'en';
	$languages[] = $options['default_language'];
	$options['languages'] = array_values( array_unique( array_filter( $languages, function( $language ) use ( $available_languages ) {
		return isset( $available_languages[ $language ] );
	} ) ) );
	if ( ! isset( $options['overrides'][ $options['subtheme'] ] ) || ! is_array( $options['overrides'][ $options['subtheme'] ] ) ) {
		$options['overrides'][ $options['subtheme'] ] = array();
	}

	if ( isset( $raw['overrides'] ) && is_array( $raw['overrides'] ) ) {
		$edit_language = isset( $raw['edit_language'] ) ? sanitize_key( wp_unslash( $raw['edit_language'] ) ) : 'en';
		$edit_language = in_array( $edit_language, $options['languages'], true ) ? $edit_language : 'en';
		if ( ! isset( $options['overrides'][ $options['subtheme'] ]['_languages'] ) || ! is_array( $options['overrides'][ $options['subtheme'] ]['_languages'] ) ) {
			$options['overrides'][ $options['subtheme'] ]['_languages'] = array();
		}
		if ( ! isset( $options['overrides'][ $options['subtheme'] ]['_languages'][ $edit_language ] ) || ! is_array( $options['overrides'][ $options['subtheme'] ]['_languages'][ $edit_language ] ) ) {
			$options['overrides'][ $options['subtheme'] ]['_languages'][ $edit_language ] = array();
		}
		foreach ( $raw['overrides'] as $key => $value ) {
			$key = sanitize_text_field( wp_unslash( $key ) );
			if ( is_string( $value ) && ! preg_match( '/^(SITE\.color_|IMG\.logo)/', $key ) ) {
				$options['overrides'][ $options['subtheme'] ]['_languages'][ $edit_language ][ $key ] = syncbooking_tc_sanitize_editable_override( $key, $value );
				if ( in_array( $key, array( 'SITE.rental_mode', 'SITE.entire_label', 'SITE.unit_label', 'SITE.unit_count' ), true ) ) {
					$options['overrides'][ $options['subtheme'] ]['_languages']['en'][ $key ] = syncbooking_tc_sanitize_editable_override( $key, $value );
				}
			}
		}
	}

	if ( in_array( $options['subtheme'], array( 'theme01', 'theme02', 'theme03' ), true ) && isset( $raw['unit_names'] ) && is_array( $raw['unit_names'] ) ) {
		$subtheme = $options['subtheme'];
		$theme_overrides = $options['overrides'][ $subtheme ]['_languages']['en'] ?? array();
		$unit_label = isset( $theme_overrides['SITE.unit_label'] ) && '' !== $theme_overrides['SITE.unit_label'] ? $theme_overrides['SITE.unit_label'] : syncthemehosp_structural_override_value( $subtheme, 'SITE.unit_label', in_array( $subtheme, array( 'theme02', 'theme03' ), true ) ? 'Room' : 'House' );
		$unit_count = isset( $theme_overrides['SITE.unit_count'] ) ? absint( $theme_overrides['SITE.unit_count'] ) : syncbooking_tc_desired_unit_count( $subtheme );
		$unit_count = max( 1, min( 20, $unit_count ) );
		$current = isset( $options['custom_house_pages'][ $subtheme ] ) && is_array( $options['custom_house_pages'][ $subtheme ] ) ? array_values( $options['custom_house_pages'][ $subtheme ] ) : array();
		$raw_names = wp_unslash( $raw['unit_names'] );

		if ( 'entire' !== ( $theme_overrides['SITE.rental_mode'] ?? syncthemehosp_rental_mode( $subtheme ) ) ) {
			for ( $number = 1; $number <= $unit_count; $number++ ) {
				$default_title = syncbooking_tc_unit_default_title( $unit_label, $number );
				$name = isset( $raw_names[ $number ] ) ? trim( sanitize_text_field( $raw_names[ $number ] ) ) : '';
				$title = '' !== $name ? $name : $default_title;
				if ( ! isset( $current[ $number - 1 ] ) || ! is_array( $current[ $number - 1 ] ) ) {
					$current[ $number - 1 ] = array();
				}
				$current[ $number - 1 ]['title'] = $title;
				$current[ $number - 1 ]['custom_title'] = $title !== $default_title;
				if ( empty( $current[ $number - 1 ]['content_key'] ) ) {
					$current[ $number - 1 ]['content_key'] = syncthemehosp_unit_content_key( $number );
				}
			}
		}

		$options['custom_house_pages'][ $subtheme ] = $current;
	}

	return $options;
}

function syncbooking_ts_reset_subtheme_template( $subtheme ) {
	$subthemes = syncthemehosp_subthemes();
	if ( ! isset( $subthemes[ $subtheme ] ) ) {
		return false;
	}

	$options = syncthemehosp_get_options();
	$options['subtheme'] = $subtheme;
	if ( ! isset( $options['overrides'] ) || ! is_array( $options['overrides'] ) ) {
		$options['overrides'] = array();
	}

	foreach ( syncthemehosp_custom_house_pages( $subtheme ) as $house_page ) {
		if ( ! empty( $house_page['slug'] ) ) {
			syncbooking_tc_trash_owned_theme_pages( $house_page['slug'], syncbooking_tc_default_language() );
		}
	}

	$options['overrides'][ $subtheme ] = array();
	if ( isset( $options['custom_house_pages'][ $subtheme ] ) ) {
		$options['custom_house_pages'][ $subtheme ] = array();
	}
	if ( isset( $options['disabled_theme_pages'][ $subtheme ] ) ) {
		$options['disabled_theme_pages'][ $subtheme ] = array();
	}
	update_option( SYNCTHEMEHOSP_OPTION, $options );
	syncbooking_tc_sync_custom_house_pages();
	syncbooking_tc_create_theme_pages();
	return true;
}

/**
 * Pages available to reset individually for the active subtheme: the same
 * list syncthemehosp_page_templates() already builds (built-ins + custom house pages),
 * each keyed by the content_key its overrides live under (C.<content_key>.*).
 */
function syncbooking_ts_reset_scope_pages() {
	// The home page (front-page.php) isn't part of syncthemehosp_page_templates() - that
	// list only covers sub-pages - but its content lives under C.home.* the
	// same way, so add it explicitly.
	$pages = array( array( 'content_key' => 'home', 'label' => __( 'Home', 'syncbooking' ) ) );
	foreach ( syncthemehosp_page_templates() as $page ) {
		if ( empty( $page['content_key'] ) ) {
			continue;
		}
		$pages[] = array(
			'content_key' => $page['content_key'],
			'label'       => isset( $page['title'] ) ? $page['title'] : $page['content_key'],
		);
	}
	return $pages;
}

/**
 * Article groups available to reset individually for the active subtheme:
 * one entry per seed article, with the post ID already seeded for each
 * enabled language (0 if that language's translation doesn't exist yet).
 */
function syncbooking_ts_reset_scope_articles() {
	$groups = array();
	foreach ( syncbooking_tc_active_seed_articles() as $article ) {
		if ( empty( $article['slug'] ) ) {
			continue;
		}
		$languages = array();
		foreach ( syncbooking_tc_enabled_languages() as $language ) {
			$languages[ $language ] = syncbooking_tc_seed_post_id( $article['slug'], $language );
		}
		$groups[] = array(
			'slug'      => $article['slug'],
			'label'     => isset( $article['title'] ) ? $article['title'] : $article['slug'],
			'languages' => $languages,
		);
	}
	return $groups;
}

/**
 * Remove every saved override whose flat path is $prefix or starts with
 * "$prefix.", for the given languages. Clears each requested language's own
 * bucket; when every enabled language is included, also clears the shared/
 * legacy bucket (kept only for data saved before the per-language split), so
 * nothing lingers behind after a full reset of that scope.
 */
function syncbooking_ts_clear_overrides_by_prefix( $prefix, array $languages ) {
	$options = syncthemehosp_get_options();
	$key = syncthemehosp_active_subtheme_key();
	if ( ! isset( $options['overrides'][ $key ] ) || ! is_array( $options['overrides'][ $key ] ) ) {
		return;
	}

	$matches_prefix = function ( $path ) use ( $prefix ) {
		return $path === $prefix || 0 === strpos( (string) $path, $prefix . '.' );
	};

	foreach ( $languages as $language ) {
		if ( ! isset( $options['overrides'][ $key ]['_languages'][ $language ] ) || ! is_array( $options['overrides'][ $key ]['_languages'][ $language ] ) ) {
			continue;
		}
		foreach ( array_keys( $options['overrides'][ $key ]['_languages'][ $language ] ) as $path ) {
			if ( $matches_prefix( $path ) ) {
				unset( $options['overrides'][ $key ]['_languages'][ $language ][ $path ] );
			}
		}
	}

	if ( count( $languages ) >= count( syncbooking_tc_enabled_languages() ) ) {
		foreach ( $options['overrides'][ $key ] as $path => $value ) {
			if ( is_string( $value ) && $matches_prefix( $path ) ) {
				unset( $options['overrides'][ $key ][ $path ] );
			}
		}
	}

	update_option( SYNCTHEMEHOSP_OPTION, $options );
}

/**
 * Restore one theme page's content (text/image overrides under C.<content_key>)
 * to the subtheme's original defaults, for the given languages only. Unlike
 * syncbooking_ts_reset_subtheme_template(), this never deletes the page itself.
 */
function syncbooking_ts_reset_theme_page_content( $content_key, array $languages ) {
	$content_key = sanitize_key( $content_key );
	if ( '' === $content_key || ! $languages ) {
		return false;
	}
	syncbooking_ts_clear_overrides_by_prefix( 'C.' . $content_key, $languages );
	return true;
}

/**
 * Restore one seed article's title/excerpt/content/hero to the subtheme's
 * defaults for the given languages, and clear any VFE overrides saved
 * against its post (banner, inline title edit, etc.) for those languages.
 * Languages with no existing translation post are skipped.
 */
function syncbooking_ts_reset_seed_article_content( $base_slug, array $languages ) {
	$base_slug = sanitize_title( $base_slug );
	if ( '' === $base_slug || ! $languages ) {
		return false;
	}

	$base_article = null;
	foreach ( syncbooking_tc_active_seed_articles() as $article ) {
		if ( isset( $article['slug'] ) && $base_slug === $article['slug'] ) {
			$base_article = $article;
			break;
		}
	}
	if ( ! $base_article ) {
		return false;
	}

	$did_any = false;
	foreach ( $languages as $language ) {
		$post_id = syncbooking_tc_seed_post_id( $base_slug, $language );
		if ( ! $post_id ) {
			continue;
		}
		$article = syncbooking_tc_seed_article_for_language( $base_article, $language );
		wp_update_post( array(
			'ID'           => $post_id,
			'post_title'   => $article['title'],
			'post_excerpt' => isset( $article['excerpt'] ) ? $article['excerpt'] : '',
			'post_content' => isset( $article['content'] ) ? $article['content'] : '',
		) );
		update_post_meta( $post_id, '_syncthemehosp_article_hero', esc_url_raw( $article['hero'] ) );
		syncbooking_ts_clear_overrides_by_prefix( 'post.' . $post_id, array( $language ) );
		$did_any = true;
	}

	return $did_any;
}

function syncbooking_ts_delete_custom_house_page( $slug ) {
	if ( 'theme01' !== syncthemehosp_active_subtheme_key() ) {
		return false;
	}

	$slug = sanitize_title( $slug );
	$options = syncthemehosp_get_options();
	$pages = isset( $options['custom_house_pages']['theme01'] ) && is_array( $options['custom_house_pages']['theme01'] ) ? $options['custom_house_pages']['theme01'] : array();
	$removed = false;
	$content_key = '';

	foreach ( $pages as $index => $page ) {
		if ( isset( $page['slug'] ) && $slug === $page['slug'] ) {
			$content_key = $page['content_key'] ?? '';
			unset( $pages[ $index ] );
			$removed = true;
			break;
		}
	}

	if ( ! $removed ) {
		return false;
	}

	$options['custom_house_pages']['theme01'] = array_values( $pages );
	if ( $content_key && isset( $options['overrides']['theme01'] ) && is_array( $options['overrides']['theme01'] ) ) {
		foreach ( array_keys( $options['overrides']['theme01'] ) as $override_path ) {
			$prefix = 'C.' . $content_key;
			if ( $prefix === $override_path || 0 === strpos( $override_path, $prefix . '.' ) ) {
				unset( $options['overrides']['theme01'][ $override_path ] );
			}
		}
	}

	update_option( SYNCTHEMEHOSP_OPTION, $options );

	// The unit's own pages, in every language, and only those the theme made.
	syncbooking_tc_trash_owned_theme_pages( $slug );

	return true;
}

function syncbooking_ts_admin_current_tab() {
	$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'themes';
	if ( 'home' === $tab ) {
		return 'pages';
	}

	$tab = in_array( $tab, array( 'themes', 'header', 'menu', 'pages' ), true ) ? $tab : 'themes';

	return $tab;
}

function syncbooking_ts_admin_tab_url( $tab ) {
	$base = add_query_arg( 'page', 'syncbooking-website', admin_url( 'admin.php' ) );
	return add_query_arg( 'tab', $tab, $base );
}

function syncbooking_ts_page_file_options() {
	$options = array();
	foreach ( syncthemehosp_page_templates() as $slug => $page ) {
		$page_slug = syncbooking_tc_language_page_slug( $slug, 'en' );
		$options[ $page['file'] ] = $page['title'] . ' (/' . ( 'home' === $slug ? '' : $page_slug . '/' ) . ')';
	}
	return $options;
}

function syncbooking_ts_render_admin_shell_start( $active_tab ) {
	$tabs = array(
		'themes'   => __( 'Settings', 'syncbooking' ),
		'header'   => __( 'Header & Footer', 'syncbooking' ),
		'menu'     => __( 'Menu', 'syncbooking' ),
		'pages'    => __( 'Pages', 'syncbooking' ),
	);
	?>
	<div class="wrap sbt-wrap">
		<div style="align-items:center;display:flex;flex-wrap:wrap;gap:12px;justify-content:space-between;">
			<h1 style="margin:0;"><?php esc_html_e( 'Website', 'syncbooking' ); ?> <span class="sbt-version-badge"><?php echo esc_html( syncbooking_ts_display_version() ); ?></span></h1>
			<?php if ( 'themes' === $active_tab ) : ?>
				<button type="button" class="button button-link-delete" id="sbt-reset-open"><?php echo esc_html( syncbooking_ts_t( 'reset_template' ) ); ?>&hellip;</button>
			<?php endif; ?>
		</div>
		<p class="sbt-muted"><?php esc_html_e( 'Languages, what the property sells, header and footer texts, contact forms, menu and pages of the SyncBooking Hospitality theme.', 'syncbooking' ); ?></p>
		<nav class="sbt-tabs" aria-label="<?php esc_attr_e( 'Website', 'syncbooking' ); ?>">
			<?php foreach ( $tabs as $key => $label ) : ?>
				<a class="sbt-tab <?php echo $active_tab === $key ? 'is-active' : ''; ?>" href="<?php echo esc_url( syncbooking_ts_admin_tab_url( $key ) ); ?>"><?php echo esc_html( $label ); ?></a>
			<?php endforeach; ?>
		</nav>
	<?php
}

/**
 * The plugins we recommend, with what each one adds and the button that fits the
 * state it is in. None of them is required: the theme works without them.
 */
function syncbooking_ts_render_recommended_plugins() {
	$schede = array(
		array(
			'stato'    => syncbooking_ts_cf7_plugin_status(),
			'titolo'   => __( 'Contact Form 7', 'syncbooking' ),
			'perche'   => __( 'Handles the contact and weddings forms. Until it is active the theme uses a built-in form instead, which works but cannot be edited.', 'syncbooking' ),
			'link'     => 'https://wordpress.org/plugins/contact-form-7/',
			'installa' => __( 'Install Contact Form 7', 'syncbooking' ),
			'attiva'   => __( 'Activate Contact Form 7', 'syncbooking' ),
		),
		array(
			'stato'    => syncbooking_ts_plugin_status( 'wp-mail-logging/wp-mail-logging.php', 'WP Mail Logging', 'WP Mail Logging' ),
			'titolo'   => __( 'WP Mail Logging', 'syncbooking' ),
			'perche'   => __( 'Keeps a log of every email the site sends: the quickest way to tell whether a contact request left the site or never did.', 'syncbooking' ),
			'link'     => 'https://wordpress.org/plugins/wp-mail-logging/',
			'installa' => __( 'Install WP Mail Logging', 'syncbooking' ),
			'attiva'   => __( 'Activate WP Mail Logging', 'syncbooking' ),
		),
		array(
			'stato'    => syncbooking_ts_plugin_status( 'post-smtp/postman-smtp.php', 'Post SMTP', 'Post SMTP' ),
			'titolo'   => __( 'Post SMTP', 'syncbooking' ),
			'perche'   => __( 'Sends the site email through a real mail account instead of the server default. Without something like it, contact requests often end up in the spam folder, or nowhere.', 'syncbooking' ),
			'link'     => 'https://wordpress.org/plugins/post-smtp/',
			'installa' => __( 'Install Post SMTP', 'syncbooking' ),
			'attiva'   => __( 'Activate Post SMTP', 'syncbooking' ),
		),
	);

	// Only what is still missing: a card saying "this is already active" is noise.
	$mancanti = array();
	foreach ( $schede as $scheda ) {
		if ( empty( $scheda['stato']['active'] ) ) {
			$mancanti[] = $scheda;
		}
	}
	?>
		<div class="sbt-section-card" style="margin-top:32px;">
		<h3><span class="dashicons dashicons-admin-plugins"></span><?php esc_html_e( '2. Recommended plugins', 'syncbooking' ); ?></h3>
		<?php if ( ! $mancanti ) : ?>
			<p class="sbt-muted" style="margin:-6px 0 0;"><?php esc_html_e( 'Everything we recommend is installed and active: nothing to do here.', 'syncbooking' ); ?></p>
		<?php else : ?>
			<p class="sbt-muted" style="margin:-6px 0 14px;"><?php esc_html_e( 'None of these is required. Only the ones you do not have yet are listed.', 'syncbooking' ); ?></p>
			<?php foreach ( $mancanti as $scheda ) : ?>
				<div class="sbt-status is-warning">
					<span class="sbt-status__dot" aria-hidden="true"></span>
					<div>
						<strong><a href="<?php echo esc_url( $scheda['link'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $scheda['titolo'] ); ?></a></strong>
						<span>
							<?php echo esc_html( $scheda['perche'] ); ?>
							<?php if ( ! empty( $scheda['stato']['installed'] ) ) : ?>
								<em><?php esc_html_e( 'It is installed but not active.', 'syncbooking' ); ?></em>
							<?php endif; ?>
						</span>
						<p style="margin:10px 0 0;">
							<a class="button button-primary" href="<?php echo esc_url( $scheda['stato']['action_url'] ); ?>"><?php echo esc_html( empty( $scheda['stato']['installed'] ) ? $scheda['installa'] : $scheda['attiva'] ); ?></a>
						</p>
					</div>
				</div>
			<?php endforeach; ?>
		<?php endif; ?>
		</div>
	<?php
}

/**
 * How a whole design gets onto this site: the companion plugin installs pages,
 * texts and photos in one step. The theme itself creates and downloads nothing.
 */
function syncbooking_ts_render_design_install_box() {
	// The plugin gained a page of its own for installing a design (1.72.74); older
	// copies only have the Theme Assets page, so both addresses stay supported.
	if ( function_exists( 'syncbooking_ta_render_install_page' ) ) {
		$sbt_photos_page = admin_url( 'admin.php?page=syncbooking-install-design' );
	} else {
		$sbt_photos_page = function_exists( 'syncbooking_ta_render_admin_page' ) ? admin_url( 'admin.php?page=syncbooking-theme-photos' ) : '';
	}
	?>
		<?php $sbt_demo_done = syncbooking_tc_demo_content_enabled(); ?>
		<div class="sbt-section-card" style="margin-top:32px;">
			<h3><span class="dashicons dashicons-admin-page"></span><?php esc_html_e( '3. Import demo pages &amp; assets', 'syncbooking' ); ?></h3>
			<p class="sbt-section-desc">
				<?php esc_html_e( 'The theme creates nothing and downloads nothing: its stylesheets, scripts and fonts are inside the theme package and load out of the box, and the pages you see on a fresh install are the ones you make.', 'syncbooking' ); ?>
				<?php esc_html_e( 'A whole design - the pages this subtheme is built around, the demo articles, their texts in every enabled language and the photos - is installed in one step by the free SyncBooking plugin, and only when you ask for it.', 'syncbooking' ); ?>
				<?php esc_html_e( 'Installing a design replaces the pages, the texts and the menus with the ones of that design, so it is how a site is set up, not something to press on a site already in use: the plugin saves the state of the moment before, and asks first.', 'syncbooking' ); ?>
				<?php if ( $sbt_demo_done ) : ?>
					<strong><?php esc_html_e( 'The pages of this design are already in place on this site.', 'syncbooking' ); ?></strong>
				<?php endif; ?>
				<?php esc_html_e( 'That same page of the plugin also has the smaller button for when a page goes missing - one deleted by mistake, or the pages of a language you have just enabled: it recreates only what is absent and leaves every text alone.', 'syncbooking' ); ?>
			</p>
			<?php if ( $sbt_photos_page ) : ?>
				<p><a class="button button-primary" href="<?php echo esc_url( $sbt_photos_page ); ?>"><?php esc_html_e( 'Install the design &rarr; open the wizard', 'syncbooking' ); ?></a></p>
			<?php else : ?>
				<p class="sbt-muted" style="margin:0 0 10px;"><?php esc_html_e( 'The plugin is not installed, so there is nothing to install the design with yet.', 'syncbooking' ); ?></p>
				<p>
					<a class="button button-primary" href="<?php echo esc_url( admin_url( 'plugin-install.php?s=SyncBooking&tab=search&type=term' ) ); ?>"><?php esc_html_e( 'Install the SyncBooking plugin', 'syncbooking' ); ?></a>
				</p>
			<?php endif; ?>
		</div>
	<?php
}

function syncbooking_ts_render_theme_tab( $active, $subthemes, $data = array(), $overrides = array() ) {
	$enabled_languages = syncbooking_tc_enabled_languages();
	$available_languages = syncbooking_tc_available_languages();

	?>
	<div class="sbt-panel">
		<div class="sbt-section-card">
		<h3><span class="dashicons dashicons-admin-appearance"></span><?php esc_html_e( '1. Languages & Settings', 'syncbooking' ); ?></h3>
		<p class="sbt-muted"><?php echo esc_html( syncbooking_ts_t( 'theme_note' ) ); ?></p>
		<div class="sbt-status is-ok">
			<span class="sbt-status__dot" aria-hidden="true"></span>
			<div>
				<strong><?php
				/* translators: %s: name of the design in use. */
				echo esc_html( sprintf( __( 'Design in use: %s', 'syncbooking' ), isset( $subthemes[ $active ]['label'] ) ? $subthemes[ $active ]['label'] : $active ) );
				?></strong>
				<span><?php esc_html_e( 'The design, its colours, the logos and the home page layout are set in Appearance > Customize, like any theme.', 'syncbooking' ); ?></span>
				<p style="margin:10px 0 0;"><a class="button" href="<?php echo esc_url( admin_url( 'customize.php?autofocus[panel]=syncthemehosp' ) ); ?>"><?php esc_html_e( 'Open the Customizer', 'syncbooking' ); ?></a></p>
			</div>
		</div>
		<div class="sbt-field-grid">
			<div class="sbt-field">
				<label><?php echo esc_html( syncbooking_ts_t( 'default_language' ) ); ?></label>
				<select name="<?php echo esc_attr( SYNCTHEMEHOSP_OPTION ); ?>[default_language]">
					<?php foreach ( $available_languages as $language => $label ) : ?>
						<option value="<?php echo esc_attr( $language ); ?>" <?php selected( syncbooking_tc_default_language(), $language ); ?>><?php echo esc_html( strtoupper( $language ) ); ?></option>
					<?php endforeach; ?>
				</select>
				<span class="sbt-muted"><?php esc_html_e( 'The base language uses the main / homepage; other languages get their own language homepage.', 'syncbooking' ); ?></span>
			</div>
			<div class="sbt-field">
				<label><?php echo esc_html( syncbooking_ts_t( 'site_languages' ) ); ?></label>
				<div class="sbt-actions">
					<?php foreach ( $available_languages as $language => $label ) : ?>
						<label>
							<input type="checkbox" name="<?php echo esc_attr( SYNCTHEMEHOSP_OPTION ); ?>[languages][]" value="<?php echo esc_attr( $language ); ?>" <?php checked( in_array( $language, $enabled_languages, true ) ); ?> <?php disabled( 'en', $language ); ?>>
							<?php echo esc_html( strtoupper( $language ) ); ?>
						</label>
						<?php if ( 'en' === $language ) : ?>
							<input type="hidden" name="<?php echo esc_attr( SYNCTHEMEHOSP_OPTION ); ?>[languages][]" value="en">
						<?php endif; ?>
					<?php endforeach; ?>
				</div>
			</div>
		</div>
		<?php syncbooking_ts_render_general_settings_body( $data, $overrides ); ?>
		<div class="sbt-theme-footer">
			<span class="sbt-muted"><?php esc_html_e( 'The selected subtheme controls the layout, pages and content shown in the other tabs.', 'syncbooking' ); ?></span>
			<?php submit_button( syncbooking_ts_t( 'save_theme' ), 'primary', 'submit', false ); ?>
		</div>
		</div>

		<?php syncbooking_ts_render_recommended_plugins(); ?>
		<?php syncbooking_ts_render_design_install_box(); ?>

		<div class="sbt-reset-modal" id="sbt-reset-modal">
			<div class="sbt-reset-dialog" role="dialog" aria-modal="true">
				<div class="sbt-reset-dialog-head">
					<h3><?php esc_html_e( 'Reset content', 'syncbooking' ); ?></h3>
					<button type="button" class="sbt-reset-close" id="sbt-reset-close" aria-label="<?php esc_attr_e( 'Close', 'syncbooking' ); ?>">&times;</button>
				</div>
				<div class="sbt-reset-dialog-body">
					<label class="sbt-reset-scope-opt">
						<input type="radio" name="sbt_reset_scope_ui" value="all" checked>
						<strong><?php esc_html_e( 'Reset everything', 'syncbooking' ); ?></strong>
						<span class="sbt-muted"><?php esc_html_e( 'Restore the whole subtheme to its original template. Deletes custom house pages and clears every saved edit, in every language.', 'syncbooking' ); ?></span>
					</label>
					<label class="sbt-reset-scope-opt">
						<input type="radio" name="sbt_reset_scope_ui" value="selected">
						<strong><?php esc_html_e( 'Reset specific pages or articles', 'syncbooking' ); ?></strong>
						<span class="sbt-muted"><?php esc_html_e( 'Choose exactly what to restore, and in which language(s).', 'syncbooking' ); ?></span>
					</label>

					<div class="sbt-reset-selected-panel" id="sbt-reset-selected-panel" style="display:none;">
						<div class="sbt-reset-columns">
							<div>
								<h4><?php esc_html_e( 'Pages', 'syncbooking' ); ?></h4>
								<?php foreach ( syncbooking_ts_reset_scope_pages() as $reset_page ) : ?>
									<label class="sbt-reset-check"><input type="checkbox" name="sbt_reset_pages[]" value="<?php echo esc_attr( $reset_page['content_key'] ); ?>"> <?php echo esc_html( $reset_page['label'] ); ?></label>
								<?php endforeach; ?>
							</div>
							<div>
								<h4><?php esc_html_e( 'Articles', 'syncbooking' ); ?></h4>
								<?php foreach ( syncbooking_ts_reset_scope_articles() as $reset_article ) : ?>
									<label class="sbt-reset-check"><input type="checkbox" name="sbt_reset_articles[]" value="<?php echo esc_attr( $reset_article['slug'] ); ?>"> <?php echo esc_html( $reset_article['label'] ); ?></label>
								<?php endforeach; ?>
							</div>
						</div>
						<h4><?php esc_html_e( 'Language(s)', 'syncbooking' ); ?></h4>
						<div class="sbt-reset-langs">
							<?php foreach ( syncbooking_tc_enabled_languages() as $reset_language ) : ?>
								<label class="sbt-reset-check"><input type="checkbox" name="sbt_reset_languages[]" value="<?php echo esc_attr( $reset_language ); ?>" checked> <?php echo esc_html( strtoupper( $reset_language ) ); ?></label>
							<?php endforeach; ?>
						</div>
					</div>
				</div>
				<div class="sbt-reset-actions">
					<button type="button" class="button" id="sbt-reset-cancel"><?php esc_html_e( 'Cancel', 'syncbooking' ); ?></button>
					<button
						type="submit"
						class="button button-link-delete"
						name="sbt_action"
						value="reset_active_template"
						id="sbt-reset-submit-all"
						data-sbt-confirm="<?php echo esc_attr__( 'Restore the selected subtheme to the original template? Saved edits for this subtheme will be deleted.', 'syncbooking' ); ?>"
					><?php esc_html_e( 'Reset everything', 'syncbooking' ); ?></button>
					<button
						type="submit"
						class="button button-link-delete"
						name="sbt_action"
						value="reset_selected"
						id="sbt-reset-submit-selected"
						style="display:none;"
						data-sbt-confirm="<?php echo esc_attr__( 'Restore the checked pages/articles to their original content for the checked language(s)?', 'syncbooking' ); ?>"
					><?php esc_html_e( 'Reset selected', 'syncbooking' ); ?></button>
				</div>
			</div>
		</div>
	</div>
	<?php
}

function syncbooking_ts_render_header_field( $path, $label, $value, $overrides, $type = 'text', $choices = array() ) {
	$current = array_key_exists( $path, $overrides ) ? $overrides[ $path ] : $value;
	if ( 'url' === $type ) {
		$current = syncbooking_tc_editable_url_value( $current );
	}
	$name = SYNCTHEMEHOSP_OPTION . '[overrides][' . $path . ']';
	?>
	<div class="sbt-field">
		<label><?php echo esc_html( $label ); ?></label>
		<?php if ( 'select' === $type ) : ?>
			<select name="<?php echo esc_attr( $name ); ?>">
				<?php foreach ( $choices as $choice_value => $choice_label ) : ?>
					<option value="<?php echo esc_attr( $choice_value ); ?>" <?php selected( $current, $choice_value ); ?>><?php echo esc_html( $choice_label ); ?></option>
				<?php endforeach; ?>
			</select>
		<?php elseif ( 'url' === $type ) : ?>
			<?php syncbooking_tc_render_link_target_control( $name, $current ); ?>
		<?php elseif ( 'image' === $type ) : ?>
			<?php syncbooking_tc_render_image_upload_control( $name, $current ); ?>
		<?php else : ?>
			<input type="<?php echo esc_attr( $type ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $current ); ?>">
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Whether a recommended plugin is installed and active, and where its button goes.
 *
 * Same shape for every card of the list: installed, active, its real name once it is
 * on disk, and the address that makes sense in that state - install it, activate it,
 * or open it. When a plugin is active and we do not know its own page for certain, the
 * plugins list is the honest answer.
 */
function syncbooking_ts_plugin_status( $file, $cerca, $nome, $pagina_attiva = '' ) {
	if ( ! function_exists( 'get_plugins' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}

	$plugins = function_exists( 'get_plugins' ) ? get_plugins() : array();
	$status = array(
		'installed'  => false,
		'active'     => false,
		'name'       => $nome,
		'action_url' => admin_url( 'plugin-install.php?s=' . rawurlencode( $cerca ) . '&tab=search&type=term' ),
	);

	if ( isset( $plugins[ $file ] ) ) {
		$plugin = $plugins[ $file ];
		$status['installed'] = true;
		$status['name'] = ! empty( $plugin['Name'] ) ? $plugin['Name'] : $nome;
		$status['active'] = function_exists( 'is_plugin_active' ) && is_plugin_active( $file );
		$status['action_url'] = $status['active']
			? ( $pagina_attiva ? admin_url( $pagina_attiva ) : admin_url( 'plugins.php' ) )
			: wp_nonce_url( admin_url( 'plugins.php?action=activate&plugin=' . rawurlencode( $file ) ), 'activate-plugin_' . $file );
	}

	return $status;
}

function syncbooking_ts_cf7_plugin_status() {
	if ( ! function_exists( 'get_plugins' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}

	$plugins = function_exists( 'get_plugins' ) ? get_plugins() : array();
	$status = array(
		'installed'  => false,
		'active'     => false,
		'name'       => 'Contact Form 7',
		'action_url' => admin_url( 'plugin-install.php?s=' . 'contact-form-7' . '&tab=search&type=term' ),
	);

	if ( isset( $plugins[ 'contact-form-7/wp-contact-form-7.php' ] ) ) {
		$plugin = $plugins[ 'contact-form-7/wp-contact-form-7.php' ];
		$status['installed'] = true;
		$status['name'] = ! empty( $plugin['Name'] ) ? $plugin['Name'] : 'Contact Form 7';
		$status['active'] = function_exists( 'is_plugin_active' ) && is_plugin_active( 'contact-form-7/wp-contact-form-7.php' );
		$status['action_url'] = $status['active']
			? admin_url( 'admin.php?page=wpcf7' )
			: wp_nonce_url( admin_url( 'plugins.php?action=activate&plugin=' . rawurlencode( 'contact-form-7/wp-contact-form-7.php' ) ), 'activate-plugin_' . 'contact-form-7/wp-contact-form-7.php' );
	}

	return $status;
}

/**
 * The form slots the theme settings offer: the main contacts and quote-window
 * forms, plus one optional form per page language ("contact_it", ...).
 */
function syncbooking_ts_cf7_slots() {
	$slots = array();
	foreach ( array( 'contact', 'weddings' ) as $base ) {
		$slots[] = $base;
		foreach ( array_keys( syncbooking_tc_available_languages() ) as $language ) {
			$slots[] = $base . '_' . $language;
		}
	}
	return $slots;
}

/**
 * The general options and the sellable structure, printed inside step 1 of the
 * Themes tab: choosing a design and saying what it sells is one decision, and it
 * used to be split across two tabs with a Save button each.
 */
function syncbooking_ts_render_general_settings_body( $data, $overrides ) {
	$edit_mode = syncbooking_tc_edit_mode();
	$subtheme = syncthemehosp_active_subtheme_key();
	$default_unit_label = in_array( $subtheme, array( 'theme02', 'theme03' ), true ) ? 'Room' : ( $data['SITE']['unit_label'] ?? 'House' );
	$unit_overrides = array(
		'SITE.rental_mode'  => syncthemehosp_structural_override_value( $subtheme, 'SITE.rental_mode', syncthemehosp_default_rental_mode( $subtheme ) ),
		'SITE.entire_label' => syncthemehosp_structural_override_value( $subtheme, 'SITE.entire_label', syncthemehosp_default_entire_label( $subtheme ) ),
		'SITE.unit_label'   => syncthemehosp_structural_override_value( $subtheme, 'SITE.unit_label', $default_unit_label ),
		'SITE.unit_count'   => syncthemehosp_structural_override_value( $subtheme, 'SITE.unit_count', $data['SITE']['unit_count'] ?? '3' ),
	);
	$unit_label = syncthemehosp_unit_label( $unit_overrides );
	$plural_label = syncthemehosp_unit_plural_label( $unit_label );
	$listing_slug = syncthemehosp_unit_listing_slug_for_label( $unit_label );
	$unit_count = max( 1, min( 20, absint( $unit_overrides['SITE.unit_count'] ) ) );
	$unit_pages = syncthemehosp_custom_house_pages( $subtheme );
	$is_entire = 'entire' === $unit_overrides['SITE.rental_mode'];
	$entire_slug = syncthemehosp_entire_page_slug( $subtheme );
	?>

		<div class="sbt-grid">
			<div class="sbt-card">
				<h3><span class="dashicons dashicons-edit"></span><?php esc_html_e( 'Edit mode', 'syncbooking' ); ?></h3>
				<p class="sbt-muted"><?php esc_html_e( 'Choose how page content is edited. Header and footer fields are in the Header & Footer tab; the menu is in the Menu tab.', 'syncbooking' ); ?></p>
				<div class="sbt-mode-grid">
					<label class="sbt-mode-card">
						<span class="sbt-mode-title">
							<input type="radio" name="<?php echo esc_attr( SYNCTHEMEHOSP_OPTION ); ?>[edit_mode]" value="standard" <?php checked( $edit_mode, 'standard' ); ?>>
							<?php esc_html_e( 'Edit', 'syncbooking' ); ?>
						</span>
						<p class="sbt-muted"><?php esc_html_e( 'Clean frontend. Edit text, links, buttons and images from the admin fields.', 'syncbooking' ); ?></p>
					</label>
					<label class="sbt-mode-card">
						<span class="sbt-mode-title">
							<input type="radio" name="<?php echo esc_attr( SYNCTHEMEHOSP_OPTION ); ?>[edit_mode]" value="visual" <?php checked( $edit_mode, 'visual' ); ?>>
							<?php esc_html_e( 'Visual Edit', 'syncbooking' ); ?>
						</span>
						<p class="sbt-muted"><?php esc_html_e( 'Show pencil controls to logged-in admins for inline text, image and URL editing.', 'syncbooking' ); ?></p>
					</label>
				</div>
			</div>
			<div class="sbt-card">
				<h3><span class="dashicons dashicons-cart"></span><?php esc_html_e( 'Sellable structure', 'syncbooking' ); ?></h3>
				<p class="sbt-muted"><?php esc_html_e( 'Choose Entire Structure or Units (Rooms, Houses). If you choose Entire Structure, unit count and extra accommodation pages are disabled.', 'syncbooking' ); ?></p>
				<?php syncbooking_tc_render_admin_fields( 'SITE', array(
					'rental_mode'  => $unit_overrides['SITE.rental_mode'],
					'entire_label' => $unit_overrides['SITE.entire_label'],
					'unit_label' => $unit_overrides['SITE.unit_label'],
					'unit_count' => $unit_overrides['SITE.unit_count'],
				), $unit_overrides ); ?>
			</div>
			<div class="sbt-card">
				<h3><span class="dashicons dashicons-building"></span><?php esc_html_e( 'Unit titles', 'syncbooking' ); ?></h3>
				<p class="sbt-muted"><?php echo esc_html( $is_entire ? __( 'Entire Structure mode is active: unit titles are hidden and not used until you switch back to Units.', 'syncbooking' ) : __( 'These are the sellable unit types shown on the website. If you select 3 units, the theme creates 3 detail pages; use real product names such as Room for 2 People, Deluxe Room for 3 People, Family Room for 4 People, House for 4 People or Apartment Deluxe.', 'syncbooking' ) ); ?></p>
				<div class="sbt-field-grid" data-sbt-unit-names data-sbt-unit-count="<?php echo esc_attr( (string) $unit_count ); ?>">
					<?php for ( $number = 1; $number <= 20; $number++ ) : ?>
						<?php
						$default_title = syncbooking_tc_unit_default_title( $unit_label, $number );
						$current_page = isset( $unit_pages[ $number - 1 ] ) && is_array( $unit_pages[ $number - 1 ] ) ? $unit_pages[ $number - 1 ] : array();
						$current_title = ! empty( $current_page['custom_title'] ) && ! empty( $current_page['title'] ) ? $current_page['title'] : $default_title;
						?>
						<div class="sbt-editor-field" data-sbt-unit-name-row="<?php echo esc_attr( (string) $number ); ?>" <?php echo $number > $unit_count ? 'style="display:none;"' : ''; ?>>
							<label>
								<?php
								/* translators: %d: number of the unit, from 1 to 20. */
								echo esc_html( sprintf( __( 'Unit title %d', 'syncbooking' ), $number ) );
								?>
							</label>
							<input type="text" class="large-text" name="<?php echo esc_attr( SYNCTHEMEHOSP_OPTION . '[unit_names][' . $number . ']' ); ?>" value="<?php echo esc_attr( $current_title ); ?>" placeholder="<?php echo esc_attr( $default_title ); ?>">
						</div>
					<?php endfor; ?>
				</div>
			</div>
		</div>
	<?php
}

function syncbooking_ts_render_header_menu_tab( $data, $overrides, $edit_language = 'en' ) {
	$page_options = syncbooking_ts_page_file_options();
	?>
	<?php
	$sbt_saved_options = syncthemehosp_get_options();
	$sbt_admin_email = get_option( 'admin_email' );
	?>
	<div class="sbt-panel">
		<div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:4px;">
			<h2 style="margin:0;"><?php esc_html_e( 'Header & Footer', 'syncbooking' ); ?></h2>
			<?php syncbooking_ts_render_section_language_tabs( 'header', $edit_language ); ?>
		</div>
		<p class="sbt-muted" style="margin-top:0;"><?php esc_html_e( 'Identity, contacts, footer and legal details for the active subtheme. Text fields can differ per language; links are shared.', 'syncbooking' ); ?></p>

		<div class="sbt-section-card">
			<h3><span class="dashicons dashicons-admin-home"></span><?php esc_html_e( 'Identity', 'syncbooking' ); ?></h3>
			<p class="sbt-section-desc"><?php
			printf(
				esc_html__( 'The property name and tagline shown in the header and footer.', 'syncbooking' )
			);
			?></p>
			<div class="sbt-field-grid">
				<?php
				syncbooking_ts_render_header_field( 'SITE.name', __( 'Property name', 'syncbooking' ), $data['SITE']['name'] ?? '', $overrides );
				syncbooking_ts_render_header_field( 'SITE.tagline', __( 'Tagline', 'syncbooking' ), $data['SITE']['tagline'] ?? '', $overrides );
				?>
			</div>
		</div>

		<p class="sbt-muted"><?php esc_html_e( 'The logos and the home page hero are part of the look of the site: they are in Appearance > Customize (the header logo under Site Identity).', 'syncbooking' ); ?></p>

		<div class="sbt-section-card">
			<h3><span class="dashicons dashicons-phone"></span><?php esc_html_e( 'Quick contacts', 'syncbooking' ); ?></h3>
			<p class="sbt-section-desc"><?php esc_html_e( 'WhatsApp, phone and email shown in the header bar.', 'syncbooking' ); ?></p>
			<div class="sbt-field-grid">
				<?php
				syncbooking_ts_render_header_field( 'SITE.wa', __( 'WhatsApp URL', 'syncbooking' ), $data['SITE']['wa'] ?? '', $overrides, 'url' );
				syncbooking_ts_render_header_field( 'SITE.whatsapp_label', __( 'WhatsApp text', 'syncbooking' ), $data['SITE']['whatsapp_label'] ?? __( 'WhatsApp', 'syncbooking' ), $overrides );
				syncbooking_ts_render_header_field( 'SITE.phone1', __( 'Primary phone', 'syncbooking' ), $data['SITE']['phone1'] ?? '', $overrides );
				syncbooking_ts_render_header_field( 'SITE.email', __( 'Email', 'syncbooking' ), $data['SITE']['email'] ?? '', $overrides, 'email' );
				?>
			</div>
		</div>

		<div class="sbt-section-card">
			<h3><span class="dashicons dashicons-editor-table"></span><?php esc_html_e( 'Footer text', 'syncbooking' ); ?></h3>
			<p class="sbt-section-desc"><?php esc_html_e( 'Section titles and legal labels shown in the footer.', 'syncbooking' ); ?></p>
			<div class="sbt-field-grid">
				<?php
				syncbooking_ts_render_header_field( 'TEXT.contacts', __( 'Footer contacts title', 'syncbooking' ), $data['TEXT']['contacts'] ?? __( 'Contacts', 'syncbooking' ), $overrides );
				syncbooking_ts_render_header_field( 'TEXT.stay_in_touch', __( 'Footer social title', 'syncbooking' ), $data['TEXT']['stay_in_touch'] ?? __( 'Stay in touch', 'syncbooking' ), $overrides );
				syncbooking_ts_render_header_field( 'TEXT.privacy_policy', __( 'Privacy policy label', 'syncbooking' ), $data['TEXT']['privacy_policy'] ?? __( 'Privacy Policy', 'syncbooking' ), $overrides );
				syncbooking_ts_render_header_field( 'TEXT.all_rights_reserved', __( 'All rights reserved label', 'syncbooking' ), $data['TEXT']['all_rights_reserved'] ?? __( 'All rights reserved', 'syncbooking' ), $overrides );
				?>
			</div>
		</div>

		<div class="sbt-section-card">
			<h3><span class="dashicons dashicons-location"></span><?php esc_html_e( 'Address & map', 'syncbooking' ); ?></h3>
			<p class="sbt-section-desc"><?php esc_html_e( 'Footer address lines and the Google Maps link.', 'syncbooking' ); ?></p>
			<div class="sbt-field-grid">
				<?php
				syncbooking_ts_render_header_field( 'SITE.address_line_1', __( 'Address line 1', 'syncbooking' ), syncbooking_ts_site_address_line_value( $data['SITE'] ?? array(), 1 ), $overrides );
				syncbooking_ts_render_header_field( 'SITE.address_line_2', __( 'Address line 2', 'syncbooking' ), syncbooking_ts_site_address_line_value( $data['SITE'] ?? array(), 2 ), $overrides );
				syncbooking_ts_render_header_field( 'SITE.address_line_3', __( 'Address line 3', 'syncbooking' ), syncbooking_ts_site_address_line_value( $data['SITE'] ?? array(), 3 ), $overrides );
				syncbooking_ts_render_header_field( 'SITE.map', __( 'Google Maps link', 'syncbooking' ), $data['SITE']['map'] ?? '', $overrides, 'url' );
				?>
			</div>
		</div>

		<div class="sbt-section-card">
			<h3><span class="dashicons dashicons-share"></span><?php esc_html_e( 'Social & legal', 'syncbooking' ); ?></h3>
			<p class="sbt-section-desc"><?php esc_html_e( 'Social links, VAT/CIN and copyright year. The "Powered by SyncBooking" footer credit is fixed and not editable here.', 'syncbooking' ); ?></p>
			<div class="sbt-field-grid">
				<?php
				syncbooking_ts_render_header_field( 'SITE.facebook', __( 'Facebook URL', 'syncbooking' ), $data['SITE']['facebook'] ?? '', $overrides, 'url' );
				syncbooking_ts_render_header_field( 'SITE.instagram', __( 'Instagram URL', 'syncbooking' ), $data['SITE']['instagram'] ?? '', $overrides, 'url' );
				syncbooking_ts_render_header_field( 'SITE.vat', __( 'VAT number', 'syncbooking' ), $data['SITE']['vat'] ?? '', $overrides );
				syncbooking_ts_render_header_field( 'SITE.cin', 'CIN', $data['SITE']['cin'] ?? '', $overrides );
				syncbooking_ts_render_header_field( 'SITE.year', __( 'Footer year', 'syncbooking' ), $data['SITE']['year'] ?? '', $overrides );
				?>
			</div>
		</div>

		<div class="sbt-section-card">
			<h3><span class="dashicons dashicons-email"></span><?php esc_html_e( 'Contact forms', 'syncbooking' ); ?></h3>
			<p class="sbt-section-desc"><?php esc_html_e( 'Pick the Contact Form 7 forms to display on the contacts page and in the quote window. Create and configure them (including where submissions are delivered) in Contact Form 7; the theme only displays and styles them.', 'syncbooking' ); ?></p>
			<div class="sbt-field-grid">
				<?php
				$sbt_cf7_saved = isset( $sbt_saved_options['cf7_forms'] ) && is_array( $sbt_saved_options['cf7_forms'] ) ? $sbt_saved_options['cf7_forms'] : array();
				$sbt_cf7_forms = syncthemehosp_cf7_is_active() ? get_posts( array(
					'post_type'      => 'wpcf7_contact_form',
					'posts_per_page' => 100,
					'orderby'        => 'title',
					'order'          => 'ASC',
				) ) : array();
				$sbt_cf7_slots = array(
					'contact'  => __( 'Contacts page form', 'syncbooking' ),
					'weddings' => __( 'Quote window form', 'syncbooking' ),
				);
				// One optional form per additional page language: a Contact Form 7
				// form has a single wording, so the Italian page can show an Italian form.
				foreach ( syncbooking_tc_enabled_languages() as $sbt_cf7_language ) {
					if ( syncbooking_tc_default_language() === $sbt_cf7_language ) {
						continue;
					}
					/* translators: %s: language code, for example IT. */
					$sbt_cf7_slots[ 'contact_' . $sbt_cf7_language ] = sprintf( __( 'Contacts page form (%s)', 'syncbooking' ), strtoupper( $sbt_cf7_language ) );
					/* translators: %s: language code, for example IT. */
					$sbt_cf7_slots[ 'weddings_' . $sbt_cf7_language ] = sprintf( __( 'Quote window form (%s)', 'syncbooking' ), strtoupper( $sbt_cf7_language ) );
				}
				foreach ( $sbt_cf7_slots as $sbt_cf7_key => $sbt_cf7_label ) :
					$sbt_cf7_current = isset( $sbt_cf7_saved[ $sbt_cf7_key ] ) ? absint( $sbt_cf7_saved[ $sbt_cf7_key ] ) : 0;
					$sbt_cf7_is_lang = false !== strpos( $sbt_cf7_key, '_' );
					?>
					<div class="sbt-field">
						<label for="sbt-cf7-<?php echo esc_attr( $sbt_cf7_key ); ?>"><?php echo esc_html( $sbt_cf7_label ); ?></label>
						<select id="sbt-cf7-<?php echo esc_attr( $sbt_cf7_key ); ?>" name="<?php echo esc_attr( SYNCTHEMEHOSP_OPTION ); ?>[cf7_forms][<?php echo esc_attr( $sbt_cf7_key ); ?>]">
							<option value="0"><?php echo $sbt_cf7_is_lang ? esc_html__( 'Same as the main form', 'syncbooking' ) : esc_html__( 'None', 'syncbooking' ); ?></option>
							<?php foreach ( $sbt_cf7_forms as $sbt_cf7_form ) : ?>
								<option value="<?php echo esc_attr( $sbt_cf7_form->ID ); ?>" <?php selected( $sbt_cf7_current, $sbt_cf7_form->ID ); ?>><?php echo esc_html( $sbt_cf7_form->post_title ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
				<?php endforeach; ?>
			</div>
		</div>

		<?php submit_button( __( 'Save header and footer', 'syncbooking' ) ); ?>
	</div>
	<?php
}

/**
 * Save the Menu tab's editor straight into the native WP menu for the posted
 * language. The native menu is the ONLY storage: rows present are created or
 * updated (position, nesting, label, link, description, book/divide classes),
 * and any item of the menu that is no longer present in the submission is
 * permanently deleted - nothing is remembered anywhere else. Runs inside the
 * admin page's sbt_save nonce + edit_theme_options capability gate.
 */
function syncbooking_ts_save_wp_menu_from_admin() {
	$language = isset( $_POST['sbt_menu_language'] ) ? sanitize_key( wp_unslash( $_POST['sbt_menu_language'] ) ) : '';
	if ( ! in_array( $language, syncbooking_tc_enabled_languages(), true ) ) {
		return '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'Invalid menu language.', 'syncbooking' ) . '</p></div>';
	}

	$menu_id = syncbooking_tc_wp_nav_menu_id( $language );
	if ( ! $menu_id ) {
		$menu_id = wp_create_nav_menu( 'syncbooking_menu_' . $language );
		if ( is_wp_error( $menu_id ) ) {
			return '<div class="notice notice-error is-dismissible"><p>' . esc_html( sprintf( /* translators: %s: error message */ __( 'Could not create the menu: %s', 'syncbooking' ), $menu_id->get_error_message() ) ) . '</p></div>';
		}
		$locations = get_theme_mod( 'nav_menu_locations', array() );
		$locations[ 'syncbooking_menu_' . $language ] = (int) $menu_id;
		set_theme_mod( 'nav_menu_locations', $locations );
	}

	$rows = isset( $_POST['sbt_wp_menu'] ) && is_array( $_POST['sbt_wp_menu'] ) ? wp_unslash( $_POST['sbt_wp_menu'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- each field sanitized below.
	usort( $rows, function ( $a, $b ) {
		return (int) ( $a['pos'] ?? 0 ) <=> (int) ( $b['pos'] ?? 0 );
	} );

	$existing_ids = array();
	foreach ( wp_get_nav_menu_items( $menu_id, array( 'post_status' => 'any' ) ) ?: array() as $existing_item ) {
		$existing_ids[] = (int) $existing_item->ID;
	}

	$resolve_target = function ( $link ) use ( $language ) {
		$link = trim( (string) $link );
		if ( '' === $link ) {
			return array( 'menu-item-type' => 'custom', 'menu-item-url' => '#' );
		}
		if ( 0 === strpos( $link, 'syncbooking:' ) ) {
			return array( 'menu-item-type' => 'custom', 'menu-item-url' => 'syncbooking:booking' );
		}
		// Theme-page token from the link picker (e.g. "weddings.php") - point
		// the item at the real WP page for this menu's language.
		if ( preg_match( '/^[a-z0-9_-]+\.php$/i', $link ) ) {
			$slug = syncthemehosp_page_slug_for_url_value( $link );
			if ( $slug ) {
				$page = get_page_by_path( syncbooking_tc_language_page_slug( $slug, $language ) );
				if ( $page && 'publish' === get_post_status( $page ) ) {
					return array( 'menu-item-type' => 'post_type', 'menu-item-object' => 'page', 'menu-item-object-id' => (int) $page->ID );
				}
				return array( 'menu-item-type' => 'custom', 'menu-item-url' => home_url( '/' . syncbooking_tc_language_page_slug( $slug, $language ) . '/' ) );
			}
			return array( 'menu-item-type' => 'custom', 'menu-item-url' => '#' );
		}
		$post_id = url_to_postid( $link );
		if ( $post_id ) {
			$post_type = get_post_type( $post_id );
			return array( 'menu-item-type' => 'post_type', 'menu-item-object' => $post_type ? $post_type : 'page', 'menu-item-object-id' => (int) $post_id );
		}
		return array( 'menu-item-type' => 'custom', 'menu-item-url' => esc_url_raw( $link ) );
	};

	$kept = array();
	$last_top = 0;
	$position = 1;
	foreach ( $rows as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$db_id = absint( $row['db_id'] ?? 0 );
		if ( $db_id && ! in_array( $db_id, $existing_ids, true ) ) {
			$db_id = 0; // never touch items that belong to another menu
		}
		$title = sanitize_text_field( $row['title'] ?? '' );
		// An emptied title removes the item, same as ticking Remove; a blank
		// "add" row is simply skipped.
		if ( ! empty( $row['remove'] ) || '' === trim( $title ) ) {
			continue;
		}
		$is_sub = ( 'sub' === ( $row['level'] ?? 'top' ) );
		$classes = array();
		if ( ! empty( $row['book'] ) ) {
			$classes[] = 'book';
		}
		if ( ! empty( $row['divide'] ) ) {
			$classes[] = 'divide';
		}
		$args = array_merge(
			array(
				'menu-item-title'       => $title,
				'menu-item-status'      => 'publish',
				'menu-item-position'    => $position++,
				'menu-item-parent-id'   => $is_sub ? $last_top : 0,
				'menu-item-classes'     => implode( ' ', $classes ),
				'menu-item-description' => sanitize_text_field( $row['desc'] ?? '' ),
			),
			$resolve_target( $row['url'] ?? '' )
		);
		// Verify + retry: on this host, a native menu-item write occasionally
		// doesn't stick (the same class of lost-write race already found and
		// fixed for the SYNCTHEMEHOSP_OPTION-based hide/show toggles and the venues
		// migration - here it's the post cache/DB read-after-write instead of
		// the options row). $target_id starts as $db_id (0 for a new item) but
		// is pinned to whatever wp_update_nav_menu_item() returns after the
		// first attempt, so a retry updates that same post instead of
		// creating a duplicate every time.
		global $wpdb;
		$target_id = $db_id;
		$new_id = 0;
		for ( $attempt = 0; $attempt < 3; $attempt++ ) {
			$new_id = wp_update_nav_menu_item( $menu_id, $target_id, $args );
			if ( is_wp_error( $new_id ) ) {
				break;
			}
			$target_id = (int) $new_id;
			clean_post_cache( $new_id );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- bypass the object
			// cache on purpose: it's the layer suspected of serving stale data.
			$fresh_title = $wpdb->get_var( $wpdb->prepare( "SELECT post_title FROM {$wpdb->posts} WHERE ID = %d", $new_id ) );
			if ( $fresh_title === $title ) {
				break;
			}
			if ( $attempt < 2 ) {
				usleep( 60000 );
			}
		}
		if ( is_wp_error( $new_id ) ) {
			continue;
		}
		$kept[] = (int) $new_id;
		if ( ! $is_sub ) {
			$last_top = (int) $new_id;
		}
	}

	foreach ( $existing_ids as $existing_id ) {
		if ( ! in_array( $existing_id, $kept, true ) ) {
			wp_delete_post( $existing_id, true );
		}
	}

	return '<div class="notice notice-success is-dismissible"><p>' . esc_html( sprintf( /* translators: 1: number of menu items, 2: language code */ __( 'Menu saved (%1$s items, %2$s).', 'syncbooking' ), count( $kept ), strtoupper( $language ) ) ) . '</p></div>';
}

function syncbooking_ts_render_menu_tab( $data, $overrides, $edit_language = 'en' ) {
	$language = in_array( $edit_language, syncbooking_tc_enabled_languages(), true ) ? $edit_language : 'en';
	$menu_id = syncbooking_tc_wp_nav_menu_id( $language );
	$menu_items = $menu_id ? ( wp_get_nav_menu_items( $menu_id ) ?: array() ) : array();

	$rows = array();
	foreach ( $menu_items as $menu_item ) {
		$classes = is_array( $menu_item->classes ) ? array_filter( $menu_item->classes ) : array();
		$rows[] = array(
			'db_id'  => (int) $menu_item->ID,
			'title'  => $menu_item->title,
			'url'    => set_url_scheme( (string) $menu_item->url, 'https' ),
			'desc'   => (string) $menu_item->description,
			'level'  => empty( $menu_item->menu_item_parent ) ? 'top' : 'sub',
			'book'   => in_array( 'book', $classes, true ),
			'divide' => in_array( 'divide', $classes, true ),
		);
	}

	// No native menu for this language yet (e.g. a site that updated to the
	// WP-menus system but whose menu hasn't been created/saved here before):
	// pre-fill the editor with the navigation visitors currently see (the
	// built-in fallback NAV, with the legacy removed/disabled filters
	// applied). Every row has db_id=0, so the first "Save menu" creates the
	// native menu with exactly these items - an editor-driven seed, no
	// one-time migration hook needed.
	if ( ! $menu_id ) {
		$fallback_nav = isset( $data['NAV'] ) && is_array( $data['NAV'] ) ? $data['NAV'] : array();
		syncthemehosp_filter_public_nav_items( $fallback_nav );
		foreach ( $fallback_nav as $nav_item ) {
			if ( ! is_array( $nav_item ) ) {
				continue;
			}
			$rows[] = array(
				'db_id'  => 0,
				'title'  => html_entity_decode( (string) ( $nav_item['label'] ?? '' ), ENT_QUOTES, 'UTF-8' ),
				'url'    => (string) ( $nav_item['url'] ?? '' ),
				'desc'   => '',
				'level'  => 'top',
				'book'   => false,
				'divide' => false,
			);
			if ( ! empty( $nav_item['sub'] ) && is_array( $nav_item['sub'] ) ) {
				foreach ( $nav_item['sub'] as $sub_item ) {
					if ( ! is_array( $sub_item ) ) {
						continue;
					}
					$rows[] = array(
						'db_id'  => 0,
						'title'  => html_entity_decode( (string) ( $sub_item['label'] ?? '' ), ENT_QUOTES, 'UTF-8' ),
						'url'    => (string) ( $sub_item['url'] ?? '' ),
						'desc'   => (string) ( $sub_item['desc'] ?? '' ),
						'level'  => 'sub',
						'book'   => ! empty( $sub_item['book'] ),
						'divide' => ! empty( $sub_item['divide'] ),
					);
				}
			}
		}
	}
	// Renders one editor row; also used (with the "__i__" index placeholder
	// and blank values) inside the <template> the "+ Add menu item" button
	// clones - template content is inert, so its inputs never submit.
	$render_row = function ( $ri, $row ) {
		?>
		<div class="sbt-mrow<?php echo 'sub' === $row['level'] ? ' sbt-mrow-sub' : ''; ?>" data-level="<?php echo esc_attr( $row['level'] ); ?>">
			<input type="hidden" class="sbt-mrow-pos" name="sbt_wp_menu[<?php echo esc_attr( $ri ); ?>][pos]" value="0">
			<input type="hidden" name="sbt_wp_menu[<?php echo esc_attr( $ri ); ?>][db_id]" value="<?php echo (int) $row['db_id']; ?>">
			<div class="sbt-mrow-line">
				<span class="sbt-mrow-move">
					<button type="button" class="sbt-mrow-up" title="<?php esc_attr_e( 'Move up', 'syncbooking' ); ?>" aria-label="<?php esc_attr_e( 'Move up', 'syncbooking' ); ?>">&#8593;</button>
					<button type="button" class="sbt-mrow-down" title="<?php esc_attr_e( 'Move down', 'syncbooking' ); ?>" aria-label="<?php esc_attr_e( 'Move down', 'syncbooking' ); ?>">&#8595;</button>
				</span>
				<input type="text" class="sbt-mrow-title" name="sbt_wp_menu[<?php echo esc_attr( $ri ); ?>][title]" value="<?php echo esc_attr( $row['title'] ); ?>" placeholder="<?php echo $row['db_id'] ? '' : esc_attr__( 'New item label', 'syncbooking' ); ?>">
				<select class="sbt-mrow-level" name="sbt_wp_menu[<?php echo esc_attr( $ri ); ?>][level]">
					<option value="top" <?php selected( 'top', $row['level'] ); ?>><?php esc_html_e( 'Menu item', 'syncbooking' ); ?></option>
					<option value="sub" <?php selected( 'sub', $row['level'] ); ?>><?php esc_html_e( 'Submenu', 'syncbooking' ); ?></option>
				</select>
				<label class="sbt-mrow-remove"><input type="checkbox" name="sbt_wp_menu[<?php echo esc_attr( $ri ); ?>][remove]" value="1"><span class="dashicons dashicons-trash"></span></label>
			</div>
			<div class="sbt-mrow-second">
				<?php syncbooking_tc_render_link_target_control( 'sbt_wp_menu[' . $ri . '][url]', $row['url'] ); ?>
				<div class="sbt-mrow-subonly">
					<span class="sbt-mrow-field">
						<label class="sbt-mrow-field-label"><?php esc_html_e( 'Dropdown description', 'syncbooking' ); ?></label>
						<input type="text" class="sbt-mrow-desc" name="sbt_wp_menu[<?php echo esc_attr( $ri ); ?>][desc]" value="<?php echo esc_attr( $row['desc'] ); ?>" placeholder="<?php esc_attr_e( 'e.g. Units only', 'syncbooking' ); ?>">
					</span>
					<label class="sbt-mrow-check"><input type="checkbox" name="sbt_wp_menu[<?php echo esc_attr( $ri ); ?>][book]" value="1" <?php checked( $row['book'] ); ?>> <?php esc_html_e( 'Booking style', 'syncbooking' ); ?></label>
					<label class="sbt-mrow-check"><input type="checkbox" name="sbt_wp_menu[<?php echo esc_attr( $ri ); ?>][divide]" value="1" <?php checked( $row['divide'] ); ?>> <?php esc_html_e( 'Separator above', 'syncbooking' ); ?></label>
				</div>
			</div>
		</div>
		<?php
	};
	$blank_row = array( 'db_id' => 0, 'title' => '', 'url' => '', 'desc' => '', 'level' => 'top', 'book' => false, 'divide' => false );
	?>
	<div class="sbt-panel">
		<?php syncbooking_ts_render_section_language_tabs( 'menu', $language ); ?>
		<h2><?php
		/* translators: %s: language code, for example IT. */
		echo esc_html( sprintf( __( 'Menu (%s)', 'syncbooking' ), strtoupper( $language ) ) );
		?></h2>
		<p class="sbt-muted"><?php
		printf(
			/* translators: %s: the "+ Add menu item" button label, in bold. */
			esc_html__( 'Reorder with the arrows, rename inline, choose the linked page, and tick the bin to delete - deleting removes the item for good, nothing is kept. "Submenu" nests an item under the closest normal item above it. Use %s below to add one.', 'syncbooking' ),
			'<strong>' . esc_html__( '+ Add menu item', 'syncbooking' ) . '</strong>'
		);
		?></p>
		<input type="hidden" name="sbt_menu_language" value="<?php echo esc_attr( $language ); ?>">
		<div class="sbt-mrows" id="sbt-mrows">
			<?php foreach ( $rows as $ri => $row ) : ?>
				<?php $render_row( (int) $ri, $row ); ?>
			<?php endforeach; ?>
		</div>
		<button type="button" class="button" id="sbt-mrow-add"><?php esc_html_e( '+ Add menu item', 'syncbooking' ); ?></button>
		<button type="submit" class="button button-primary" name="sbt_action" value="save_wp_menu"><?php esc_html_e( 'Save menu', 'syncbooking' ); ?></button>
		<template id="sbt-mrow-template"><?php $render_row( '__i__', $blank_row ); ?></template>
		<p class="sbt-menu-foot"><?php
		printf(
			/* translators: 1: menu name, for example syncbooking_menu_en. 2: link to Appearance > Menus. */
			esc_html__( 'Stored as the native WordPress menu %1$s - the same menu is also editable from %2$s. Other menus on this site are ignored by the theme.', 'syncbooking' ),
			'<code>syncbooking_menu_' . esc_html( $language ) . '</code>',
			'<a href="' . esc_url( $menu_id ? add_query_arg( 'menu', $menu_id, admin_url( 'nav-menus.php' ) ) : admin_url( 'nav-menus.php' ) ) . '">' . esc_html__( 'Appearance > Menus', 'syncbooking' ) . '</a>'
		);
		?></p>
	</div>
	<?php
}

function syncbooking_ts_render_section_language_tabs( $tab, $active_language ) {
	?>
	<div class="sbt-section-tabs">
		<?php foreach ( syncbooking_tc_enabled_languages() as $language ) : ?>
			<a class="button <?php echo $active_language === $language ? 'button-primary' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'edit_lang', $language, syncbooking_ts_admin_tab_url( $tab ) ) ); ?>"><?php echo esc_html( strtoupper( $language ) ); ?></a>
		<?php endforeach; ?>
	</div>
	<?php
}

/**
 * One line per language with the page's REAL address (get_page_uri() of the
 * page the theme resolves), not the slug the theme intends. The two differ
 * whenever WordPress had to append "-2" at creation time because an old
 * duplicate page still held the clean slug - showing only the intended slug
 * hid exactly that (the tab said /contacts/ while the actual page lived at
 * /contacts-2/). When they differ, say so and point at the fix: trash the
 * squatter (it's in the Unmanaged pages list below) and the next theme
 * update's page re-sync reclaims the clean slug, recording a redirect.
 */
function syncbooking_ts_page_slug_lines( $slug, $languages ) {
	$lines = array();
	foreach ( $languages as $language ) {
		$page_slug = syncbooking_tc_language_page_slug( $slug, $language );
		$post = syncbooking_tc_theme_page_post( $slug, $language );
		$actual = $post ? get_page_uri( $post ) : '';
		if ( $actual && $actual !== $page_slug ) {
			$lines[] = '<code>' . esc_html( strtoupper( $language ) . ': /' . $actual . '/' ) . '</code><br><span class="sbt-muted" style="font-size:12px;">&#9888; ' . sprintf(
				/* translators: %s: the address the page should have, for example /rooms/. */
				esc_html__( 'expected %s - that address is held by another page (listed under Unmanaged pages); trash it and the next theme update reclaims the clean address automatically', 'syncbooking' ),
				'<code>/' . esc_html( $page_slug ) . '/</code>'
			) . '</span>';
		} else {
			$lines[] = '<code>' . esc_html( strtoupper( $language ) . ': /' . $page_slug . '/' ) . '</code>';
		}
	}

	return implode( '<br>', $lines );
}

/**
 * Best-effort language guess for an unmanaged/orphan page. Its own
 * _syncthemehosp_language postmeta is unreliable here - most of these pages
 * predate that meta or never went through the code path that sets it - so
 * syncbooking_tc_page_language_for_post()'s default-language fallback would
 * mislabel every non-default-language orphan. The one signal that IS
 * reliably present is the editorial "Title (IT)" naming convention already
 * visible in the post title itself, so that's checked first; only pages
 * with no such suffix fall back to the site's default language.
 */
function syncbooking_ts_guess_unmanaged_page_language( $post ) {
	$raw_language = get_post_meta( $post->ID, '_syncthemehosp_language', true );
	if ( $raw_language && in_array( $raw_language, syncbooking_tc_enabled_languages(), true ) ) {
		return $raw_language;
	}

	$default_language = syncbooking_tc_default_language();
	foreach ( syncbooking_tc_enabled_languages() as $language ) {
		if ( $language === $default_language ) {
			continue;
		}
		if ( preg_match( '/\(\s*' . preg_quote( strtoupper( $language ), '/' ) . '\s*\)\s*$/', trim( $post->post_title ) ) ) {
			return $language;
		}
	}

	return $default_language;
}

/**
 * The first enabled language in which this page actually exists, '' if none does.
 *
 * The table used to look for the English version and nothing else: where a site
 * runs in Italian only, every row came out empty - no Edit, no Preview - as if
 * the pages were missing. An empty answer also tells the row to stop offering
 * Preview and Disable for a page that is not there.
 */
function syncbooking_ts_page_first_existing_language( $slug, $languages ) {
	foreach ( $languages as $language ) {
		if ( syncbooking_tc_theme_page_post( $slug, $language ) ) {
			return $language;
		}
	}

	return '';
}

function syncbooking_ts_render_pages_tab() {
	$pages = syncthemehosp_page_templates();
	$languages = syncbooking_tc_enabled_languages();
	$disabled_pages = syncthemehosp_disabled_theme_pages();
	$core_slugs = array( 'home', 'contacts' );
	$language_label = esc_html( implode( ' / ', array_map( 'strtoupper', $languages ) ) );
	?>
	<div class="sbt-panel">
		<h2><?php esc_html_e( 'Pages', 'syncbooking' ); ?></h2>
		<p class="sbt-muted" style="margin-top:0;"><?php esc_html_e( 'Open the complete editor for core and internal pages. Each editor contains the language tabs for the enabled languages.', 'syncbooking' ); ?></p>
		<p class="sbt-muted">
			<?php
			$sbt_tag_link    = array( 'a' => array( 'href' => array() ) );
			$sbt_link_nuova  = '<a href="' . esc_url( admin_url( 'post-new.php?post_type=page' ) ) . '">' . esc_html__( 'Pages > Add New', 'syncbooking' ) . '</a>';
			$sbt_link_design = esc_html__( 'the SyncBooking plugin', 'syncbooking' );
			if ( function_exists( 'syncbooking_ta_render_install_page' ) ) {
				$sbt_link_design = '<a href="' . esc_url( admin_url( 'admin.php?page=syncbooking-install-design' ) ) . '">' . esc_html__( 'the SyncBooking plugin', 'syncbooking' ) . '</a>';
			}
			$sbt_link_custom = '<a href="' . esc_url( admin_url( 'customize.php' ) ) . '">' . esc_html__( 'the Customizer', 'syncbooking' ) . '</a>';
			printf(
				wp_kses( /* translators: 1: link to Pages > Add New, 2: link to the SyncBooking plugin */ __( 'A page that is not created yet has two ways in: create it yourself from %1$s, giving it the slug written in this table - the theme recognises its own pages by slug and applies the right layout - or install the whole design, pages and texts together, from %2$s.', 'syncbooking' ), $sbt_tag_link ),
				$sbt_link_nuova,
				$sbt_link_design
			);
			echo ' ';
			printf(
				wp_kses( /* translators: %s: link to the Customizer */ __( 'On a site with nothing on it yet, %s also offers the whole structure of this design: nothing is written until you press Publish there.', 'syncbooking' ), $sbt_tag_link ),
				$sbt_link_custom
			);
			?>
		</p>

		<div class="sbt-section-card">
		<h3><span class="dashicons dashicons-admin-home"></span><?php esc_html_e( 'Core pages', 'syncbooking' ); ?></h3>
		<p class="sbt-section-desc"><?php esc_html_e( 'Home and Contacts are required pages for the theme. They can be edited and previewed, but they cannot be disabled.', 'syncbooking' ); ?></p>
		<table class="sbt-table">
			<thead><tr><th><?php esc_html_e( 'Page', 'syncbooking' ); ?></th><th><?php esc_html_e( 'Languages', 'syncbooking' ); ?></th><th><?php esc_html_e( 'Base slug', 'syncbooking' ); ?></th><th>ID</th><th><?php esc_html_e( 'Status', 'syncbooking' ); ?></th><th><?php esc_html_e( 'Actions', 'syncbooking' ); ?></th></tr></thead>
			<tbody>
				<?php foreach ( $core_slugs as $slug ) : ?>
					<?php if ( empty( $pages[ $slug ] ) ) : ?>
						<?php continue; ?>
					<?php endif; ?>
					<?php
					$page = $pages[ $slug ];
					$lingua_presente = syncbooking_ts_page_first_existing_language( $slug, $languages );
					$post = $lingua_presente ? syncbooking_tc_theme_page_post( $slug, $lingua_presente ) : null;
					$edit_url = $post ? add_query_arg( 'edit_lang', $lingua_presente, get_edit_post_link( $post->ID, '' ) ) : '';
					$missing_languages = array();
					$id_lines = array();
					foreach ( $languages as $language ) {
						$language_post = syncbooking_tc_theme_page_post( $slug, $language );
						if ( ! $language_post ) {
							$missing_languages[] = strtoupper( $language );
							continue;
						}
						$id_lines[] = '<code>' . esc_html( strtoupper( $language ) . ': #' . $language_post->ID ) . '</code>';
					}
					?>
					<tr>
						<td data-label="<?php esc_attr_e( 'Page', 'syncbooking' ); ?>"><strong><?php echo esc_html( $page['title'] ); ?></strong></td>
						<td data-label="<?php esc_attr_e( 'Languages', 'syncbooking' ); ?>"><?php echo $language_label; ?></td>
						<td data-label="<?php esc_attr_e( 'Slug', 'syncbooking' ); ?>"><?php echo syncbooking_ts_page_slug_lines( $slug, $languages ); ?></td>
						<td data-label="ID"><?php echo $id_lines ? implode( '<br>', $id_lines ) : '<span class="sbt-muted">&mdash;</span>'; ?></td>
						<td data-label="<?php esc_attr_e( 'Status', 'syncbooking' ); ?>">
							<?php if ( $missing_languages ) : ?>
								<?php echo esc_html( sprintf( /* translators: %s: list of language codes */ __( 'Not created yet: %s', 'syncbooking' ), implode( ', ', $missing_languages ) ) ); ?>
							<?php else : ?>
								<?php esc_html_e( 'Present', 'syncbooking' ); ?>
							<?php endif; ?>
						</td>
						<td class="sbt-actions" data-label="<?php esc_attr_e( 'Actions', 'syncbooking' ); ?>">
							<?php if ( $lingua_presente ) : ?>
								<?php if ( $edit_url ) : ?>
									<a class="button button-primary" href="<?php echo esc_url( $edit_url ); ?>"><?php esc_html_e( 'Edit page fields', 'syncbooking' ); ?></a>
								<?php endif; ?>
								<a class="button" href="<?php echo esc_url( syncbooking_tc_theme_page_public_url( $slug, $lingua_presente ) ); ?>" target="_blank"><?php esc_html_e( 'Preview', 'syncbooking' ); ?></a>
							<?php else : ?>
								<span class="sbt-muted">&mdash;</span>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		</div>

		<div class="sbt-section-card">
		<h3><span class="dashicons dashicons-admin-page"></span><?php esc_html_e( 'Internal pages', 'syncbooking' ); ?></h3>
		<p class="sbt-section-desc"><?php esc_html_e( 'These pages can be disabled when they are not needed. Disabling a page moves all its language versions to the trash; restoring it recreates the active language versions.', 'syncbooking' ); ?></p>
		<table class="sbt-table">
			<thead><tr><th><?php esc_html_e( 'Page', 'syncbooking' ); ?></th><th><?php esc_html_e( 'Languages', 'syncbooking' ); ?></th><th><?php esc_html_e( 'Base slug', 'syncbooking' ); ?></th><th>ID</th><th><?php esc_html_e( 'Status', 'syncbooking' ); ?></th><th><?php esc_html_e( 'Actions', 'syncbooking' ); ?></th></tr></thead>
			<tbody>
				<?php foreach ( $pages as $slug => $page ) : ?>
					<?php if ( ! empty( $page['custom_house'] ) || in_array( $slug, $core_slugs, true ) ) : ?>
						<?php continue; ?>
					<?php endif; ?>
					<?php
					$is_disabled = in_array( $slug, $disabled_pages, true );
					$lingua_presente = $is_disabled ? '' : syncbooking_ts_page_first_existing_language( $slug, $languages );
					$post = $lingua_presente ? syncbooking_tc_theme_page_post( $slug, $lingua_presente ) : null;
					$edit_url = $post ? add_query_arg( 'edit_lang', $lingua_presente, get_edit_post_link( $post->ID, '' ) ) : '';
					$missing_languages = array();
					$id_lines = array();
					if ( ! $is_disabled ) {
						foreach ( $languages as $language ) {
							$language_post = syncbooking_tc_theme_page_post( $slug, $language );
							if ( ! $language_post ) {
								$missing_languages[] = strtoupper( $language );
								continue;
							}
							$id_lines[] = '<code>' . esc_html( strtoupper( $language ) . ': #' . $language_post->ID ) . '</code>';
						}
					}
					?>
					<tr>
						<td data-label="<?php esc_attr_e( 'Page', 'syncbooking' ); ?>"><strong><?php echo esc_html( $page['title'] ); ?></strong></td>
						<td data-label="<?php esc_attr_e( 'Languages', 'syncbooking' ); ?>"><?php echo $language_label; ?></td>
						<td data-label="<?php esc_attr_e( 'Slug', 'syncbooking' ); ?>"><?php echo syncbooking_ts_page_slug_lines( $slug, $languages ); ?></td>
						<td data-label="ID"><?php echo $id_lines ? implode( '<br>', $id_lines ) : '<span class="sbt-muted">&mdash;</span>'; ?></td>
						<td data-label="<?php esc_attr_e( 'Status', 'syncbooking' ); ?>">
							<?php if ( $is_disabled ) : ?>
								<?php esc_html_e( 'Disabled', 'syncbooking' ); ?>
							<?php elseif ( $missing_languages ) : ?>
								<?php echo esc_html( sprintf( /* translators: %s: list of language codes */ __( 'Not created yet: %s', 'syncbooking' ), implode( ', ', $missing_languages ) ) ); ?>
							<?php else : ?>
								<?php esc_html_e( 'Present', 'syncbooking' ); ?>
							<?php endif; ?>
						</td>
						<td class="sbt-actions" data-label="<?php esc_attr_e( 'Actions', 'syncbooking' ); ?>">
							<?php if ( $is_disabled ) : ?>
								<button type="submit" class="button" name="sbt_restore_theme_page_slug" value="<?php echo esc_attr( $slug ); ?>"><?php esc_html_e( 'Restore', 'syncbooking' ); ?></button>
							<?php elseif ( $lingua_presente ) : ?>
								<?php if ( $edit_url ) : ?>
									<a class="button button-primary" href="<?php echo esc_url( $edit_url ); ?>"><?php esc_html_e( 'Edit page fields', 'syncbooking' ); ?></a>
								<?php endif; ?>
								<a class="button" href="<?php echo esc_url( syncbooking_tc_theme_page_public_url( $slug, $lingua_presente ) ); ?>" target="_blank"><?php esc_html_e( 'Preview', 'syncbooking' ); ?></a>
								<button type="submit" class="button" name="sbt_disable_theme_page_slug" value="<?php echo esc_attr( $slug ); ?>"><?php esc_html_e( 'Disable', 'syncbooking' ); ?></button>
							<?php else : ?>
								<span class="sbt-muted">&mdash;</span>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		</div>

		<div class="sbt-section-card">
		<h3><span class="dashicons dashicons-warning"></span><?php esc_html_e( 'Unmanaged pages', 'syncbooking' ); ?></h3>
		<p class="sbt-section-desc"><?php esc_html_e( 'Pages that exist on this site but aren\'t recognized as one of this theme\'s own pages - typically leftover duplicates from an old sync (sharing a slug with a real page above, but not the one actually live at that URL), or pages created by something else entirely. The native WordPress Pages screen shows every page, managed or not - this list is just the "not" part, in one place, with a quick way to clear out what\'s no longer needed. Compare the ID column with the IDs above: a row here always has a different ID than the live page it duplicates - it\'s a separate copy in the database, never the page actually serving that address.', 'syncbooking' ); ?></p>
		<table class="sbt-table">
			<thead><tr><th><?php esc_html_e( 'Page', 'syncbooking' ); ?></th><th><?php esc_html_e( 'Slug', 'syncbooking' ); ?></th><th>ID</th><th><?php esc_html_e( 'Duplicate of', 'syncbooking' ); ?></th><th><?php esc_html_e( 'Status', 'syncbooking' ); ?></th><th><?php esc_html_e( 'Actions', 'syncbooking' ); ?></th></tr></thead>
			<tbody>
				<?php
				$unmanaged_ids = syncbooking_ts_unmanaged_page_ids();
				if ( ! $unmanaged_ids ) :
				?>
					<tr><td colspan="6"><?php esc_html_e( 'No unmanaged pages found.', 'syncbooking' ); ?></td></tr>
				<?php
				endif;
				foreach ( $unmanaged_ids as $unmanaged_id ) :
					$unmanaged_post = get_post( $unmanaged_id );
					if ( ! $unmanaged_post ) {
						continue;
					}
					$unmanaged_base_slug = syncthemehosp_page_base_slug_for_post( $unmanaged_id );
					$duplicate_of = '';
					$display_slug = $unmanaged_post->post_name;
					if ( isset( $pages[ $unmanaged_base_slug ] ) ) {
						$duplicate_language = syncbooking_ts_guess_unmanaged_page_language( $unmanaged_post );
						$duplicate_of = $pages[ $unmanaged_base_slug ]['title'] . ' (' . strtoupper( $duplicate_language ) . ')';
						$display_slug = syncbooking_tc_language_page_slug( $unmanaged_base_slug, $duplicate_language );
					}
				?>
					<tr>
						<td data-label="<?php esc_attr_e( 'Page', 'syncbooking' ); ?>"><strong><?php echo esc_html( $unmanaged_post->post_title ? $unmanaged_post->post_title : __( '(no title)', 'syncbooking' ) ); ?></strong></td>
						<td data-label="<?php esc_attr_e( 'Slug', 'syncbooking' ); ?>"><code>/<?php echo esc_html( $display_slug ); ?>/</code></td>
						<td data-label="ID"><code>#<?php echo (int) $unmanaged_post->ID; ?></code></td>
						<td data-label="<?php esc_attr_e( 'Duplicate of', 'syncbooking' ); ?>"><?php echo $duplicate_of ? esc_html( $duplicate_of ) : '<span class="sbt-muted">&mdash;</span>'; ?></td>
						<td data-label="<?php esc_attr_e( 'Status', 'syncbooking' ); ?>"><?php echo esc_html( ucfirst( $unmanaged_post->post_status ) ); ?></td>
						<td class="sbt-actions" data-label="<?php esc_attr_e( 'Actions', 'syncbooking' ); ?>">
							<?php if ( 'trash' === $unmanaged_post->post_status ) : ?>
								<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'post.php?action=untrash&post=' . $unmanaged_post->ID ), 'untrash-post_' . $unmanaged_post->ID ) ); ?>"><?php esc_html_e( 'Restore', 'syncbooking' ); ?></a>
							<?php else : ?>
								<a class="button" href="<?php echo esc_url( get_edit_post_link( $unmanaged_post->ID, '' ) ); ?>"><?php esc_html_e( 'Edit', 'syncbooking' ); ?></a>
								<a class="button" href="<?php echo esc_url( get_delete_post_link( $unmanaged_post->ID ) ); ?>"><?php esc_html_e( 'Move to trash', 'syncbooking' ); ?></a>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		</div>
	</div>
	<?php
}

function syncbooking_ts_render_admin_page() {
	if ( isset( $_POST['sbt_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sbt_nonce'] ) ), 'sbt_save' ) && current_user_can( 'edit_theme_options' ) ) {
		$raw_options = $_POST[ SYNCTHEMEHOSP_OPTION ] ?? array();
		// The design is chosen in the Customizer; here it is always the one in use.
		$selected_subtheme = syncthemehosp_active_subtheme_key();

		$sbt_action = isset( $_POST['sbt_action'] ) ? sanitize_key( wp_unslash( $_POST['sbt_action'] ) ) : '';
		if ( isset( $_POST['sbt_delete_house_slug'] ) ) {
			if ( syncbooking_ts_delete_custom_house_page( sanitize_title( wp_unslash( $_POST['sbt_delete_house_slug'] ) ) ) ) {
				echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'House page deleted.', 'syncbooking' ) . '</p></div>';
			}
		} elseif ( isset( $_POST['sbt_disable_theme_page_slug'] ) ) {
			if ( syncbooking_ts_disable_theme_page( sanitize_title( wp_unslash( $_POST['sbt_disable_theme_page_slug'] ) ), $selected_subtheme ) ) {
				echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Page disabled and moved to the trash for all languages.', 'syncbooking' ) . '</p></div>';
			} else {
				echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'This page cannot be disabled.', 'syncbooking' ) . '</p></div>';
			}
		} elseif ( isset( $_POST['sbt_restore_theme_page_slug'] ) ) {
			if ( syncbooking_ts_restore_theme_page( sanitize_title( wp_unslash( $_POST['sbt_restore_theme_page_slug'] ) ), $selected_subtheme ) ) {
				echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Page restored for the active languages.', 'syncbooking' ) . '</p></div>';
			} else {
				echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'This page could not be restored.', 'syncbooking' ) . '</p></div>';
			}
		} elseif ( 'reset_active_template' === $sbt_action ) {
			if ( syncbooking_ts_reset_subtheme_template( $selected_subtheme ) ) {
				echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Original template restored for the selected subtheme.', 'syncbooking' ) . '</p></div>';
			}
		} elseif ( 'reset_selected' === $sbt_action ) {
			$selected_pages = isset( $_POST['sbt_reset_pages'] ) && is_array( $_POST['sbt_reset_pages'] )
				? array_map( 'sanitize_key', wp_unslash( $_POST['sbt_reset_pages'] ) )
				: array();
			$selected_articles = isset( $_POST['sbt_reset_articles'] ) && is_array( $_POST['sbt_reset_articles'] )
				? array_map( 'sanitize_title', wp_unslash( $_POST['sbt_reset_articles'] ) )
				: array();
			$selected_languages = isset( $_POST['sbt_reset_languages'] ) && is_array( $_POST['sbt_reset_languages'] )
				? array_values( array_intersect( array_map( 'sanitize_key', wp_unslash( $_POST['sbt_reset_languages'] ) ), syncbooking_tc_enabled_languages() ) )
				: array();
			if ( ! $selected_languages ) {
				$selected_languages = syncbooking_tc_enabled_languages();
			}

			if ( ! $selected_pages && ! $selected_articles ) {
				echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'Select at least one page or article to reset.', 'syncbooking' ) . '</p></div>';
			} else {
				foreach ( $selected_pages as $content_key ) {
					syncbooking_ts_reset_theme_page_content( $content_key, $selected_languages );
				}
				foreach ( $selected_articles as $base_slug ) {
					syncbooking_ts_reset_seed_article_content( $base_slug, $selected_languages );
				}
				echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Selected pages/articles restored to their original content for the chosen language(s).', 'syncbooking' ) . '</p></div>';
			}
		} elseif ( 'save_wp_menu' === $sbt_action ) {
			$sbt_menu_notice = syncbooking_ts_save_wp_menu_from_admin();
			echo $sbt_menu_notice; // phpcs:ignore WordPress.Security.EscapeOutput -- built from static strings below.
			syncbooking_ts_send_colors_menu();
		} else {
			update_option( SYNCTHEMEHOSP_OPTION, syncbooking_ts_sanitize_options( $raw_options ) );
			syncbooking_ts_send_colors_menu();
			// Saving settings no longer builds pages as a side effect: choosing "Units"
			// or "Entire structure" used to create the accommodation pages right here,
			// which is content creation triggered by a Save button that promised only
			// to store options. The plugin creates them when asked.
			$sbt_install_page = function_exists( 'syncbooking_ta_render_install_page' )
				? admin_url( 'admin.php?page=syncbooking-install-design' )
				: '';
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'SyncBooking settings saved.', 'syncbooking' );
			if ( $sbt_install_page ) {
				echo ' ' . esc_html__( 'If you changed the sellable structure, the pages it needs are created by the plugin:', 'syncbooking' )
					. ' <a href="' . esc_url( $sbt_install_page ) . '">' . esc_html__( 'Create the missing pages', 'syncbooking' ) . '</a>.';
			}
			echo '</p></div>';
		}
	}

	$subthemes = syncthemehosp_subthemes();
	$active = syncthemehosp_active_subtheme_key();
	$active_tab = syncbooking_ts_admin_current_tab();
	$edit_language = syncbooking_tc_current_content_language();
	$form_edit_language = $edit_language;
	$overrides = syncbooking_tc_active_overrides( $edit_language );
	$data = syncthemehosp_load_active_data();

	syncbooking_ts_render_admin_shell_start( $active_tab );
	?>
		<form method="post">
			<?php wp_nonce_field( 'sbt_save', 'sbt_nonce' ); ?>
			<input type="hidden" name="<?php echo esc_attr( SYNCTHEMEHOSP_OPTION ); ?>[edit_language]" value="<?php echo esc_attr( $form_edit_language ); ?>">
			<?php
			if ( 'themes' === $active_tab ) {
				syncbooking_ts_render_theme_tab( $active, $subthemes, $data, $overrides );
			} elseif ( 'header' === $active_tab ) {
				syncbooking_ts_render_header_menu_tab( $data, $overrides, $edit_language );
			} elseif ( 'menu' === $active_tab ) {
				syncbooking_ts_render_menu_tab( $data, $overrides, $edit_language );
			} elseif ( 'pages' === $active_tab ) {
				syncbooking_ts_render_pages_tab();
			}
			?>
		</form>
	</div>
	<?php
}
