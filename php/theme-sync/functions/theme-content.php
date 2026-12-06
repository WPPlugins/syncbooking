<?php
/**
 * SyncBooking > the content side of the SyncBooking Hospitality theme.
 *
 * Since theme 2.3.180 the theme only presents: it draws its designs from the
 * texts and photos it is given and offers filters where a page's content, its
 * language or an editing tool can come in. Everything that MANAGES content
 * lives here:
 *
 *  - the page languages: which languages the site has, the language of each
 *    page and article, the theme's pages and demo articles per language, the
 *    language switcher, the per-language menus and contact forms, the language
 *    columns of the Posts list, the translated demo content;
 *  - the editing tools: the theme fields box of the page editor and the
 *    front-end visual editor, with their saves;
 *  - the colours and menu handed to SyncBooking;
 *  - the old addresses of the designs' static sites (rewrite rules and
 *    redirects), the "syncbooking:" address of menu links and the design
 *    photos kept at their original size.
 *
 * The functions came from the theme (functions.php of 2.3.179) with their
 * behaviour unchanged, renamed syncthemehosp_* -> syncbooking_tc_*. They read
 * and write the same option, syncbooking_theme_options, so nothing saved
 * before is lost.
 *
 * Changeover: a site can still run an older theme that does all this itself.
 * The functions below always exist (the plugin's own screens use them), but
 * their hooks are added only when the theme no longer has its own - see
 * syncbooking_tc_takes_over() - so nothing ever runs twice.
 *
 * @package SyncBooking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * True when the active theme is the SyncBooking Hospitality theme in its
 * presenting-only form (2.3.180 and later), which leaves languages and editing
 * to this plugin. An older theme still has its own page fields box.
 */
function syncbooking_tc_takes_over() {
	return function_exists( 'syncthemehosp_bootstrap_content' ) && ! function_exists( 'syncthemehosp_add_page_editor_metabox' );
}

add_action( 'after_setup_theme', 'syncbooking_tc_register_hooks', 20 );

function syncbooking_tc_register_hooks() {
	if ( ! syncbooking_tc_takes_over() ) {
		return;
	}

	// What the theme used to hook itself.
	add_action( 'admin_notices', 'syncbooking_tc_language_slug_conflict_notice' );
	add_action( 'template_redirect', 'syncbooking_tc_apply_theme_page_slug_redirect', 1 );
	add_filter( 'manage_post_posts_columns', 'syncbooking_tc_post_language_columns' );
	add_action( 'manage_post_posts_custom_column', 'syncbooking_tc_render_post_language_columns', 10, 2 );
	add_action( 'pre_get_posts', 'syncbooking_tc_hide_translated_articles_from_list' );
	add_action( 'admin_init', 'syncbooking_tc_capture_new_translation_context' );
	add_action( 'save_post', 'syncbooking_tc_apply_new_translation_context', 10, 2 );
	add_filter( 'use_block_editor_for_post', 'syncbooking_tc_disable_standard_page_editor', 10, 2 );
	add_action( 'switch_theme', 'syncbooking_tc_clear_daily_colors_menu_sync' );
	add_action( 'wp_ajax_sbt_toggle_home_section', 'syncbooking_tc_ajax_toggle_home_section' );
	add_action( 'wp_ajax_sbt_toggle_home_button', 'syncbooking_tc_ajax_toggle_home_button' );
	add_action( 'wp_ajax_sbt_toggle_page_section', 'syncbooking_tc_ajax_toggle_page_section' );
	add_action( 'wp_ajax_sbt_toggle_page_button', 'syncbooking_tc_ajax_toggle_page_button' );
	add_action( 'wp_ajax_sbt_vfe_save', 'syncbooking_tc_visual_meta_editor_save' );
	add_action( 'admin_enqueue_scripts', 'syncbooking_tc_enqueue_admin_assets' );
	add_filter( 'admin_body_class', 'syncbooking_tc_admin_body_class' );
	add_action( 'add_meta_boxes', 'syncbooking_tc_add_page_editor_metabox' );
	add_action( 'save_post_page', 'syncbooking_tc_save_page_editor_metabox' );
	add_action( 'admin_notices', 'syncbooking_tc_map_embed_rejected_notice' );

	// Old addresses of the static site (/assets/..., *.html) and their redirects.
	add_filter( 'query_vars', 'syncbooking_tc_uploaded_asset_query_vars' );
	add_action( 'init', 'syncbooking_tc_uploaded_asset_rewrite_rules' );
	add_action( 'after_switch_theme', 'syncbooking_tc_maybe_flush_uploaded_asset_rewrite_rules' );
	add_action( 'template_redirect', 'syncbooking_tc_handle_uploaded_asset_compat_redirects' );

	// "syncbooking:booking" in the menu editor, and the imported photos kept unscaled.
	add_filter( 'kses_allowed_protocols', 'syncbooking_tc_allow_syncbooking_protocol' );
	add_filter( 'big_image_size_threshold', 'syncbooking_tc_keep_theme_assets_unscaled', 10, 3 );

	// The theme's menu locations: one per enabled language, as before.
	syncbooking_tc_register_wp_nav_menus();

	// The front-end editor is enqueued where the theme asks for the scripts its
	// own bundle waits for, so it loads in the same place as it always has.
	add_filter( 'syncthemehosp_site_script_dependencies', 'syncbooking_tc_filter_site_script_dependencies' );

	// What the theme asks, answered for the language of the page.
	add_filter( 'syncthemehosp_overrides', 'syncbooking_tc_filter_overrides', 10, 2 );
	add_filter( 'syncthemehosp_default_content', 'syncbooking_tc_filter_default_content' );
	add_filter( 'syncthemehosp_language_links', 'syncbooking_tc_filter_language_links' );
	add_filter( 'syncthemehosp_theme_page_url', 'syncbooking_tc_filter_theme_page_url', 10, 2 );
	add_filter( 'syncthemehosp_post_ref_url', 'syncbooking_tc_filter_post_ref_url', 10, 2 );
	add_filter( 'syncthemehosp_header_menu_id', 'syncbooking_tc_filter_header_menu_id' );
	add_filter( 'syncthemehosp_cf7_form_id', 'syncbooking_tc_filter_cf7_form_id', 10, 3 );
	add_filter( 'syncthemehosp_default_unit_label', 'syncbooking_tc_filter_default_unit_label', 10, 2 );
	add_filter( 'syncthemehosp_unit_listing_slug', 'syncbooking_tc_filter_unit_listing_slug', 10, 2 );
	add_filter( 'syncthemehosp_unit_title', 'syncbooking_tc_filter_unit_title', 10, 3 );
	add_filter( 'syncthemehosp_unit_menu_labels', 'syncbooking_tc_filter_unit_menu_labels', 10, 2 );

	// The front-end editor's marks in the theme's templates.
	add_filter( 'syncthemehosp_editing', 'syncbooking_tc_visual_meta_editor_enabled' );
	add_filter( 'syncthemehosp_editable_text', 'syncbooking_tc_filter_editable_text', 10, 3 );
	add_filter( 'syncthemehosp_edit_control', 'syncbooking_tc_filter_edit_control', 10, 7 );
	add_filter( 'syncthemehosp_editable_image', 'syncbooking_tc_filter_editable_image', 10, 5 );
	add_filter( 'syncthemehosp_editable_background_style', 'syncbooking_tc_filter_editable_background_style', 10, 3 );
	add_filter( 'syncthemehosp_home_section_toggle', 'syncbooking_tc_filter_home_section_toggle', 10, 3 );
	add_filter( 'syncthemehosp_home_button_toggle', 'syncbooking_tc_filter_home_button_toggle', 10, 3 );
	add_filter( 'syncthemehosp_page_section_toggle', 'syncbooking_tc_filter_page_section_toggle', 10, 4 );
	add_filter( 'syncthemehosp_page_button_toggle', 'syncbooking_tc_filter_page_button_toggle', 10, 4 );
}

function syncbooking_tc_available_languages() {
	return array(
		'en' => __( 'English', 'syncbooking' ),
		'it' => __( 'Italian', 'syncbooking' ),
		'fr' => __( 'Francais', 'syncbooking' ),
		'de' => __( 'Deutsch', 'syncbooking' ),
		'es' => __( 'Espanol', 'syncbooking' ),
	);
}

function syncbooking_tc_enabled_languages() {
	$raw_options = get_option( SYNCTHEMEHOSP_OPTION, array() );
	$options = syncthemehosp_get_options();
	$available = syncbooking_tc_available_languages();
	$languages = isset( $options['languages'] ) && is_array( $options['languages'] ) ? array_map( 'sanitize_key', $options['languages'] ) : array( 'en', 'it' );
	if ( ! is_array( $raw_options ) || ! array_key_exists( 'default_language', $raw_options ) ) {
		$languages[] = 'it';
	}
	$languages[] = 'en';
	$languages[] = syncbooking_tc_default_language();
	$languages = array_values( array_unique( array_filter( $languages, function( $language ) use ( $available ) {
		return isset( $available[ $language ] );
	} ) ) );

	return $languages ? $languages : array( 'en' );
}

function syncbooking_tc_default_language() {
	$options = syncthemehosp_get_options();
	$available = syncbooking_tc_available_languages();
	$language = isset( $options['default_language'] ) ? sanitize_key( $options['default_language'] ) : 'en';

	return isset( $available[ $language ] ) ? $language : 'en';
}

function syncbooking_tc_header_language_base_slug( $page_key = '', $content_key = '' ) {
	if ( function_exists( 'get_queried_object_id' ) && get_queried_object_id() ) {
		$post_slug = syncthemehosp_page_base_slug_for_post( get_queried_object_id() );
		$pages = syncthemehosp_page_templates();
		if ( isset( $pages[ $post_slug ] ) ) {
			return $post_slug;
		}
	}

	$page_key = $page_key ? sanitize_title( $page_key ) : 'home';
	$content_key = $content_key ? sanitize_key( $content_key ) : '';
	$pages = syncthemehosp_page_templates();
	if ( isset( $pages[ $page_key ] ) ) {
		return $page_key;
	}

	if ( $content_key ) {
		foreach ( $pages as $slug => $page ) {
			if ( isset( $page['content_key'] ) && $page['content_key'] === $content_key ) {
				return $slug;
			}
		}
	}

	$fallbacks = array(
		'spa'   => 'spa-wellness',
		'price' => 'price-and-condition',
		'whole' => 'whole-masseria',
	);

	return isset( $fallbacks[ $page_key ] ) && isset( $pages[ $fallbacks[ $page_key ] ] ) ? $fallbacks[ $page_key ] : 'home';
}

/**
 * The permalink of the article sharing the current article's translation
 * group (_sbt_seed_base_slug) in the given language, or '' if there is no
 * such translation yet.
 */
function syncbooking_tc_article_translation_url( $post_id, $language ) {
	$base_slug = get_post_meta( $post_id, '_syncthemehosp_seed_base_slug', true );
	if ( '' === $base_slug ) {
		$detected = syncbooking_tc_detect_article_language_and_base_slug( $post_id );
		$base_slug = $detected['base_slug'];
	}

	$siblings = get_posts( array(
		'post_type'      => 'post',
		'post_status'    => 'publish',
		'posts_per_page' => 1,
		'fields'         => 'ids',
		'meta_key'       => '_syncthemehosp_seed_base_slug',
		'meta_value'     => $base_slug,
		'meta_query'     => array(
			array( 'key' => '_syncthemehosp_language', 'value' => $language ),
		),
	) );

	return $siblings ? get_permalink( $siblings[0] ) : '';
}

function syncbooking_tc_header_language_items( $slug = '', $content_key = '' ) {
	$current_language = syncbooking_tc_current_content_language();
	$items = array();
	$is_article = is_single() && 'post' === get_post_type();
	$article_id = $is_article ? get_queried_object_id() : 0;

	if ( ! $is_article ) {
		$slug = syncbooking_tc_header_language_base_slug( $slug, $content_key );
	}

	foreach ( syncbooking_tc_enabled_languages() as $language ) {
		$url = '';
		if ( $is_article ) {
			$url = syncbooking_tc_article_translation_url( $article_id, $language );
		}
		if ( '' === $url ) {
			$url = syncbooking_tc_theme_page_public_url( $is_article ? 'home' : $slug, $language );
		}

		$items[] = array(
			'language' => $language,
			'code'     => strtoupper( $language ),
			'url'      => $url,
			'active'   => $current_language === $language,
		);
	}

	return $items;
}

function syncbooking_tc_edit_mode() {
	$options = syncthemehosp_get_options();
	return isset( $options['edit_mode'] ) && in_array( $options['edit_mode'], array( 'standard', 'visual' ), true ) ? $options['edit_mode'] : 'visual';
}

function syncbooking_tc_unit_label_for_subtheme( $subtheme = '', $language = '' ) {
	$subtheme = '' === $subtheme ? syncthemehosp_active_subtheme_key() : sanitize_key( $subtheme );
	$is_it = '' !== $language ? 'it' === $language : ( function_exists( 'syncbooking_tc_current_content_language' ) && 'it' === syncbooking_tc_current_content_language() );
	$default = in_array( $subtheme, array( 'theme02', 'theme03' ), true ) ? ( $is_it ? 'Camera' : 'Room' ) : ( $is_it ? 'Casa' : 'House' );

	return syncthemehosp_unit_label( array( 'SITE.unit_label' => syncthemehosp_structural_override_value( $subtheme, 'SITE.unit_label', $default ) ) );
}

function syncbooking_tc_unit_listing_slug( $subtheme = '', $language = '' ) {
	return sanitize_title( syncthemehosp_unit_plural_label( syncbooking_tc_unit_label_for_subtheme( $subtheme, $language ) ) );
}

function syncbooking_tc_unit_detail_slug( $unit_label, $number ) {
	return sanitize_title( syncbooking_tc_unit_default_title( $unit_label, $number ) );
}

function syncbooking_tc_unit_default_title( $unit_label, $number ) {
	$unit_label = wp_strip_all_tags( (string) $unit_label );
	$unit_label = '' !== $unit_label ? $unit_label : 'House';
	$people = absint( $number ) + 1;
	$is_it = function_exists( 'syncbooking_tc_current_content_language' ) && 'it' === syncbooking_tc_current_content_language();
	return trim( sprintf( $is_it ? '%s per %d persone' : '%s for %d people', $unit_label, $people ) );
}

function syncbooking_tc_unit_slug_from_title( $title, $number, &$used_slugs = array() ) {
	$slug = sanitize_title( $title );
	if ( '' === $slug ) {
		$slug = 'unit-' . absint( $number );
	}

	$protected = array( 'home', 'villa', 'masseria', 'houses', 'house', 'rooms', 'whole-villa', 'entire-villa', 'whole-masseria', 'price-and-condition', 'spa-wellness', 'experiences', 'weddings', 'events', 'article', 'surroundings', 'offers', 'contacts' );
	if ( in_array( $slug, $protected, true ) || in_array( $slug, $used_slugs, true ) ) {
		$slug .= '-' . absint( $number );
	}

	$used_slugs[] = $slug;
	return $slug;
}

function syncbooking_tc_desired_unit_count( $subtheme = 'theme01' ) {
	$count = absint( syncthemehosp_structural_override_value( $subtheme, 'SITE.unit_count', 3 ) );
	return max( 1, min( 20, $count ) );
}

/**
 * Text for a script, the way esc_js() used to place it inside a JavaScript
 * string: the HTML special characters encoded, apostrophes kept as they are.
 * The scripts insert these words into markup, so they stay HTML-safe.
 */
function syncbooking_tc_js_text( $text ) {
	$text = preg_replace( '/&#(x)?0*(?(1)27|39);?/i', "'", esc_html( (string) $text ) );
	return str_replace( "\r", '', (string) $text );
}

/**
 * The front-end visual editor, for administrators in Visual Edit mode only:
 * the media library, its stylesheet, its script, and the addresses and words
 * the script needs. Returns true when it was enqueued, so the bundle loads
 * after it, as it always has.
 */
function syncbooking_tc_enqueue_visual_editor() {
	if ( ! syncbooking_tc_visual_meta_editor_enabled() ) {
		return false;
	}
	if ( function_exists( 'wp_enqueue_media' ) ) {
		wp_enqueue_media();
	}
	$version = syncbooking_PLUGIN_VERSION;
	wp_enqueue_style( 'syncbooking-vfe', syncbooking_PLUGIN_URL . 'admin/css/visual-editor.css', array(), $version );
	wp_enqueue_script( 'syncbooking-vfe', syncbooking_PLUGIN_URL . 'admin/js/visual-editor.js', array(), $version, true );

	$data = array(
		'config' => array(
			'ajaxUrl'                => admin_url( 'admin-ajax.php' ),
			'nonce'                  => wp_create_nonce( 'sbt_vfe_save' ),
			'postId'                 => get_queried_object_id(),
			'language'               => syncbooking_tc_current_content_language(),
			'linkTargets'            => syncbooking_tc_link_target_options(),
			'sectionToggleNonce'     => wp_create_nonce( 'sbt_toggle_home_section' ),
			'buttonToggleNonce'      => wp_create_nonce( 'sbt_toggle_home_button' ),
			'pageSectionToggleNonce' => wp_create_nonce( 'sbt_toggle_page_section' ),
			'pageButtonToggleNonce'  => wp_create_nonce( 'sbt_toggle_page_button' ),
			'videoBase'              => syncthemehosp_asset_url( 'assets/video/' ),
		),
		'i18n'   => array(
			'edit_content' => syncbooking_tc_js_text( __( 'Edit content', 'syncbooking' ) ),
			'close' => syncbooking_tc_js_text( __( 'Close', 'syncbooking' ) ),
			'cancel' => syncbooking_tc_js_text( __( 'Cancel', 'syncbooking' ) ),
			'save' => syncbooking_tc_js_text( __( 'Save', 'syncbooking' ) ),
			'edit_heading_or_text' => syncbooking_tc_js_text( __( 'Edit heading or text', 'syncbooking' ) ),
			'edit_text' => syncbooking_tc_js_text( __( 'Edit text', 'syncbooking' ) ),
			'select_part_of_the_text_and_use_the' => syncbooking_tc_js_text( __( 'Select part of the text and use the buttons to make it bold, italic or underlined.', 'syncbooking' ) ),
			'edit_link' => syncbooking_tc_js_text( __( 'Edit link', 'syncbooking' ) ),
			'edit_image' => syncbooking_tc_js_text( __( 'Edit image', 'syncbooking' ) ),
			'choose_a_photo_from_your_media_libra' => syncbooking_tc_js_text( __( 'Choose a photo from your media library, upload a new one, or paste a direct image URL.', 'syncbooking' ) ),
			'edit_video' => syncbooking_tc_js_text( __( 'Edit video', 'syncbooking' ) ),
			'pick_a_source_on_the_left_then_paste' => syncbooking_tc_js_text( __( 'Pick a source on the left, then paste a link or choose a file to match.', 'syncbooking' ) ),
			'edit_gallery' => syncbooking_tc_js_text( __( 'Edit gallery', 'syncbooking' ) ),
			'edit_paragraph' => syncbooking_tc_js_text( __( 'Edit paragraph', 'syncbooking' ) ),
			'edit_heading' => syncbooking_tc_js_text( __( 'Edit heading', 'syncbooking' ) ),
			'image_url' => syncbooking_tc_js_text( __( 'Image URL', 'syncbooking' ) ),
			'choose_upload_image' => syncbooking_tc_js_text( __( 'Choose / upload image', 'syncbooking' ) ),
			'bold' => syncbooking_tc_js_text( __( 'Bold', 'syncbooking' ) ),
			'italic' => syncbooking_tc_js_text( __( 'Italic', 'syncbooking' ) ),
			'underline' => syncbooking_tc_js_text( __( 'Underline', 'syncbooking' ) ),
			'direct_external_link' => syncbooking_tc_js_text( __( 'Direct / external link', 'syncbooking' ) ),
			'link_target' => syncbooking_tc_js_text( __( 'Link target', 'syncbooking' ) ),
			'choose_a_page_post_above_or_type_a_d' => syncbooking_tc_js_text( __( 'Choose a page/post above, or type a direct https:// URL here.', 'syncbooking' ) ),
			'no_image_selected' => syncbooking_tc_js_text( __( 'No image selected.', 'syncbooking' ) ),
			'video_source' => syncbooking_tc_js_text( __( 'Video source', 'syncbooking' ) ),
			'video_file_url' => syncbooking_tc_js_text( __( 'Video file URL', 'syncbooking' ) ),
			'choose_upload_video' => syncbooking_tc_js_text( __( 'Choose / upload video', 'syncbooking' ) ),
			'youtube_url_or_video_id' => syncbooking_tc_js_text( __( 'YouTube URL or video ID', 'syncbooking' ) ),
			'e_g_s' => syncbooking_tc_js_text( sprintf( /* translators: %s: example address. */ __( 'e.g. %s', 'syncbooking' ), 'https://youtu.be/dQw4w9WgXcQ' ) ),
			'vimeo_url_or_video_id' => syncbooking_tc_js_text( __( 'Vimeo URL or video ID', 'syncbooking' ) ),
			'e_g_s_2' => syncbooking_tc_js_text( sprintf( /* translators: %s: example address. */ __( 'e.g. %s', 'syncbooking' ), 'https://vimeo.com/76979871' ) ),
			'no_video_selected' => syncbooking_tc_js_text( __( 'No video selected.', 'syncbooking' ) ),
			'select_video' => syncbooking_tc_js_text( __( 'Select video', 'syncbooking' ) ),
			'the_change_could_not_be_saved' => syncbooking_tc_js_text( __( 'The change could not be saved.', 'syncbooking' ) ),
			'select_image' => syncbooking_tc_js_text( __( 'Select image', 'syncbooking' ) ),
			'edit_full_gallery' => syncbooking_tc_js_text( __( 'Edit full gallery', 'syncbooking' ) ),
			'edit_this_photo' => syncbooking_tc_js_text( __( 'Edit this photo', 'syncbooking' ) ),
			'drag_a_photo_or_use_the_arrows_to_re' => syncbooking_tc_js_text( __( 'Drag a photo or use the arrows to reorder. &#9998; replaces a photo in place, &times; removes it. "Add images" appends new ones at the end.', 'syncbooking' ) ),
			'add_images' => syncbooking_tc_js_text( __( '+ Add images', 'syncbooking' ) ),
			'save_gallery' => syncbooking_tc_js_text( __( 'Save gallery', 'syncbooking' ) ),
			'image' => syncbooking_tc_js_text( __( 'image', 'syncbooking' ) ),
			'images' => syncbooking_tc_js_text( __( 'images', 'syncbooking' ) ),
			'no_images_yet_mdash_click_add_images' => syncbooking_tc_js_text( __( 'No images yet &mdash; click "Add images" below.', 'syncbooking' ) ),
			'drag_to_reorder' => syncbooking_tc_js_text( __( 'Drag to reorder', 'syncbooking' ) ),
			'move_up' => syncbooking_tc_js_text( __( 'Move up', 'syncbooking' ) ),
			'move_down' => syncbooking_tc_js_text( __( 'Move down', 'syncbooking' ) ),
			'replace_photo' => syncbooking_tc_js_text( __( 'Replace photo', 'syncbooking' ) ),
			'remove' => syncbooking_tc_js_text( __( 'Remove', 'syncbooking' ) ),
			'use_this_photo' => syncbooking_tc_js_text( __( 'Use this photo', 'syncbooking' ) ),
			'add_images_2' => syncbooking_tc_js_text( __( 'Add images', 'syncbooking' ) ),
			'add_to_gallery' => syncbooking_tc_js_text( __( 'Add to gallery', 'syncbooking' ) ),
			'edit_field' => syncbooking_tc_js_text( __( 'Edit field', 'syncbooking' ) ),
		),
	);
	wp_add_inline_script( 'syncbooking-vfe', 'window.sbtVfe = ' . wp_json_encode( $data ) . ';', 'before' );

	return true;
}

function syncbooking_tc_is_theme_page_post( $post_id ) {
	if ( ! $post_id || 'page' !== get_post_type( $post_id ) ) {
		return false;
	}

	$slug = syncthemehosp_page_base_slug_for_post( $post_id );
	$pages = syncthemehosp_page_templates();
	return isset( $pages[ $slug ] );
}

function syncbooking_tc_page_language_for_post( $post_id ) {
	$language = get_post_meta( $post_id, '_syncthemehosp_language', true );
	$language = $language ? sanitize_key( $language ) : syncbooking_tc_default_language();
	return in_array( $language, syncbooking_tc_enabled_languages(), true ) ? $language : syncbooking_tc_default_language();
}

function syncbooking_tc_current_content_language() {
	if ( is_admin() ) {
		if ( isset( $_GET['edit_lang'] ) ) {
			$language = sanitize_key( wp_unslash( $_GET['edit_lang'] ) );
			return in_array( $language, syncbooking_tc_enabled_languages(), true ) ? $language : syncbooking_tc_default_language();
		}

		if ( isset( $_POST['sbt_edit_language'] ) ) {
			$language = sanitize_key( wp_unslash( $_POST['sbt_edit_language'] ) );
			return in_array( $language, syncbooking_tc_enabled_languages(), true ) ? $language : syncbooking_tc_default_language();
		}
	}

	if ( function_exists( 'get_queried_object_id' ) && get_queried_object_id() ) {
		return syncbooking_tc_page_language_for_post( get_queried_object_id() );
	}

	return syncbooking_tc_default_language();
}

function syncbooking_tc_is_syncbooking_booking_url( $url ) {
	$url = untrailingslashit( set_url_scheme( (string) $url, 'https' ) );
	$booking_url = untrailingslashit( set_url_scheme( syncthemehosp_syncbooking_booking_url(), 'https' ) );
	return '' !== $url && $url === $booking_url;
}

function syncbooking_tc_seed_post_id( $seed_slug, $language = '' ) {
	$seed_slug = sanitize_title( $seed_slug );
	$language = '' === $language ? '' : sanitize_key( $language );
	if ( '' === $seed_slug ) {
		return 0;
	}

	if ( $language ) {
		$existing = get_posts( array(
			'post_type'      => 'post',
			'post_status'    => 'any',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_query'     => array(
				array(
					'key'   => '_syncthemehosp_seed_base_slug',
					'value' => $seed_slug,
				),
				array(
					'key'   => '_syncthemehosp_language',
					'value' => $language,
				),
			),
		) );
		if ( $existing ) {
			return (int) $existing[0];
		}
	}

	$existing = get_posts( array(
		'post_type'      => 'post',
		'post_status'    => 'any',
		'posts_per_page' => 1,
		'fields'         => 'ids',
		'meta_key'       => '_syncthemehosp_seed_slug',
		'meta_value'     => $seed_slug,
	) );
	if ( $existing ) {
		return (int) $existing[0];
	}

	// No lookup by address: a post of the owner's own that happens to share a
	// demo article's slug is not a demo article, and must never be renamed or
	// rewritten by the demo-content tools. Only the meta above identifies one.
	return 0;
}

function syncbooking_tc_editable_url_value( $url ) {
	$url = trim( (string) $url );
	if ( '' === $url ) {
		return '';
	}

	// A lone '#' is the "no link yet" placeholder the demo data ships with:
	// resolving it as a page path turned it into "home.php#" in the admin
	// fields, which would then be saved back as a real (broken) link.
	if ( '#' === $url ) {
		return '#';
	}

	if ( 'syncbooking:booking' === strtok( $url, '#' ) ) {
		return $url;
	}

	if ( preg_match( '#^https?://#i', $url ) ) {
		if ( syncbooking_tc_is_syncbooking_booking_url( $url ) || preg_match( '#/booking/?$#i', wp_parse_url( $url, PHP_URL_PATH ) ?: '' ) ) {
			return 'syncbooking:booking';
		}

		return set_url_scheme( $url, 'https' );
	}

	$resolved = syncthemehosp_url( $url );
	if ( preg_match( '#^https?://#i', $resolved ) ) {
		return set_url_scheme( $resolved, 'https' );
	}

	if ( 0 === strpos( $url, '//' ) ) {
		return set_url_scheme( $url, 'https' );
	}

	if ( 0 === strpos( $url, '/' ) ) {
		return set_url_scheme( home_url( $url ), 'https' );
	}

	if ( 0 === strpos( $url, '#' ) ) {
		return set_url_scheme( home_url( '/' . $url ), 'https' );
	}

	return set_url_scheme( home_url( '/' . ltrim( $url, '/' ) ), 'https' );
}

function syncbooking_tc_url_parts_for_editing( $url ) {
	$url = trim( (string) $url );
	$hash_position = strpos( $url, '#' );
	if ( false === $hash_position ) {
		return array( $url, '' );
	}

	return array( substr( $url, 0, $hash_position ), substr( $url, $hash_position ) );
}

function syncbooking_tc_theme_page_link_options() {
	$options = array();
	foreach ( syncthemehosp_page_templates() as $slug => $page ) {
		$ref = $slug . '.php';
		/* translators: %s: title of one of the theme's own pages. */
		$options[ $ref ] = sprintf( __( 'Theme page - %s', 'syncbooking' ), $page['title'] ?? ucwords( str_replace( '-', ' ', $slug ) ) );
	}

	return $options;
}

function syncbooking_tc_canonical_theme_page_link_ref( $url ) {
	list( $base, $hash ) = syncbooking_tc_url_parts_for_editing( $url );
	$map = syncthemehosp_page_map();

	if ( isset( $map[ $base ] ) ) {
		return sanitize_text_field( $map[ $base ] . '.php' . $hash );
	}

	if ( ! preg_match( '#^https?://#i', $base ) ) {
		return '';
	}

	$current = untrailingslashit( set_url_scheme( $base, 'https' ) );
	foreach ( syncthemehosp_page_templates() as $slug => $page ) {
		foreach ( syncbooking_tc_enabled_languages() as $language ) {
			$page_url = untrailingslashit( set_url_scheme( syncbooking_tc_theme_page_public_url( $slug, $language ), 'https' ) );
			if ( $current === $page_url ) {
				return sanitize_text_field( $slug . '.php' . $hash );
			}
		}
	}

	return '';
}

function syncbooking_tc_link_target_control_value( $url ) {
	$url = trim( (string) $url );
	if ( '' === $url ) {
		return '';
	}

	list( $base, $hash ) = syncbooking_tc_url_parts_for_editing( $url );
	if ( 'syncbooking:booking' === $base ) {
		return sanitize_text_field( 'syncbooking:booking' . $hash );
	}

	if ( 0 === strpos( $base, 'post:' ) ) {
		return sanitize_text_field( $base . $hash );
	}

	$page_ref = syncbooking_tc_canonical_theme_page_link_ref( $url );
	if ( $page_ref ) {
		return $page_ref;
	}

	return syncbooking_tc_editable_url_value( $url );
}

function syncbooking_tc_sanitize_editable_url( $url ) {
	$url = trim( (string) $url );
	if ( '' === $url ) {
		return '';
	}

	list( $base ) = syncbooking_tc_url_parts_for_editing( $url );
	$page_ref = syncbooking_tc_canonical_theme_page_link_ref( $url );
	if ( $page_ref ) {
		return $page_ref;
	}

	if ( 'syncbooking:booking' === $base || 0 === strpos( $base, 'post:' ) ) {
		return sanitize_text_field( $url );
	}

	$url = syncbooking_tc_editable_url_value( $url );
	return 0 === strpos( (string) $url, 'syncbooking:' ) ? sanitize_text_field( $url ) : esc_url_raw( $url );
}

function syncbooking_tc_sanitize_hex_color_value( $val, $default = '' ) {
	$val = is_string( $val ) ? trim( $val ) : '';
	if ( '' === $val ) {
		return $default;
	}
	if ( '#' !== substr( $val, 0, 1 ) ) {
		$val = '#' . $val;
	}
	if ( ! preg_match( '/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $val ) ) {
		return $default;
	}
	if ( 4 === strlen( $val ) ) {
		$val = '#' . $val[1] . $val[1] . $val[2] . $val[2] . $val[3] . $val[3];
	}
	return strtolower( $val );
}

/**
 * Only a Google Maps *embed* link (contains output=embed) is usable as an
 * iframe src - a normal "share" link (maps.app.goo.gl/..., or
 * maps.google.com/?q=... without output=embed) loads a blank iframe. This is
 * exactly what left the theme02 Contacts page map empty until the 2.3.30 fix.
 */
function syncbooking_tc_is_valid_map_embed_url( $url ) {
	$url = (string) $url;
	$host = wp_parse_url( $url, PHP_URL_HOST );
	if ( ! $host || false === strpos( $host, 'google.' ) ) {
		return false;
	}
	if ( false === strpos( $url, '/maps' ) ) {
		return false;
	}
	return false !== strpos( $url, 'output=embed' );
}

function syncbooking_tc_sanitize_editable_override( $path, $value ) {
	$value = wp_unslash( $value );

	// Palette colours must be valid hex — they feed CSS variables via SBTW_CONFIG.
	if ( 0 === strpos( (string) $path, 'SITE.color_' ) ) {
		return syncbooking_tc_sanitize_hex_color_value( $value, '' );
	}

	if ( 'SITE.map_embed' === $path ) {
		$value = trim( (string) $value );
		if ( '' === $value ) {
			return '';
		}
		if ( ! syncbooking_tc_is_valid_map_embed_url( $value ) ) {
			set_transient( 'sbt_map_embed_rejected_' . get_current_user_id(), 1, MINUTE_IN_SECONDS );
			$existing = syncbooking_tc_active_overrides();
			return $existing[ $path ] ?? '';
		}
		return esc_url_raw( $value );
	}

	$kind = syncbooking_tc_field_kind( $path, $value );

	if ( 'url' === $kind ) {
		return syncbooking_tc_sanitize_editable_url( $value );
	}

	if ( 'image' === $kind ) {
		return esc_url_raw( $value );
	}

	if ( 'gallery' === $kind ) {
		$urls = preg_split( '/\r\n|\r|\n/', (string) $value );
		$urls = array_filter( array_map( 'esc_url_raw', array_map( 'trim', $urls ) ) );
		return implode( "\n", $urls );
	}

	return wp_kses_post( $value );
}

function syncbooking_tc_link_target_options() {
	$options = array(
		'syncbooking:booking' => __( 'SyncBooking booking page', 'syncbooking' ),
	);
	$options = array_merge( $options, syncbooking_tc_theme_page_link_options() );
	$posts = get_posts(
		array(
			'post_type'      => array( 'page', 'post' ),
			'post_status'    => 'publish',
			'posts_per_page' => 200,
			'orderby'        => array(
				'post_type' => 'ASC',
				'title'     => 'ASC',
			),
			'order'          => 'ASC',
		)
	);

	foreach ( $posts as $post ) {
		$type_label = 'page' === $post->post_type ? __( 'Page', 'syncbooking' ) : __( 'Post', 'syncbooking' );
		$url = set_url_scheme( get_permalink( $post ), 'https' );
		$options[ $url ] = $type_label . ' - ' . get_the_title( $post );
	}

	return $options;
}

function syncbooking_tc_render_link_target_control( $name, $current ) {
	$current = syncbooking_tc_link_target_control_value( $current );
	$options = syncbooking_tc_link_target_options();
	$has_current = isset( $options[ $current ] );
	?>
	<span class="sbt-link-control">
		<input type="hidden" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $current ); ?>" class="sbt-link-value">
		<select class="sbt-link-select">
			<option value=""><?php esc_html_e( 'Direct / external link', 'syncbooking' ); ?></option>
			<?php foreach ( $options as $url => $label ) : ?>
				<option value="<?php echo esc_attr( $url ); ?>" <?php selected( $current, $url ); ?>><?php echo esc_html( $label ); ?> - <?php echo esc_html( $url ); ?></option>
			<?php endforeach; ?>
		</select>
		<input type="url" value="<?php echo esc_attr( $has_current ? '' : $current ); ?>" class="sbt-link-direct" placeholder="https://example.com/page/">
		<span class="sbt-link-hint"><?php esc_html_e( 'Choose a page/post, the SyncBooking booking page, or enter a direct https:// URL.', 'syncbooking' ); ?></span>
	</span>
	<?php
}

function syncbooking_tc_render_image_upload_control( $name, $current ) {
	$current = trim( (string) $current );
	?>
	<span class="sbt-media-control">
		<span class="sbt-media-preview">
			<?php if ( $current ) : ?>
				<img src="<?php echo esc_url( $current ); ?>" alt="">
			<?php endif; ?>
		</span>
		<input type="hidden" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $current ); ?>" class="sbt-media-value">
		<p class="sbt-media-hint"><?php echo esc_html( $current ? __( 'Image selected.', 'syncbooking' ) : __( 'No image selected.', 'syncbooking' ) ); ?></p>
		<span class="sbt-media-actions">
			<button type="button" class="button sbt-media-pick"><?php echo esc_html( $current ? __( 'Replace image', 'syncbooking' ) : __( 'Choose image', 'syncbooking' ) ); ?></button>
			<button type="button" class="button sbt-media-clear"><?php esc_html_e( 'Remove', 'syncbooking' ); ?></button>
		</span>
	</span>
	<?php
}

function syncbooking_tc_legacy_language_page_slug( $base_slug, $language ) {
	$base_slug = sanitize_title( $base_slug );
	$language = sanitize_key( $language );
	if ( 'houses' === $base_slug ) {
		// Deliberately not translated: the unit-listing slug stays the same word
		// (e.g. "houses") across every language, rather than switching to a
		// translated word (e.g. "case") for non-default languages.
		$base_slug = syncbooking_tc_unit_listing_slug( '', syncbooking_tc_default_language() );
	}

	return 'en' === $language ? $base_slug : $language . '-' . $base_slug;
}

function syncbooking_tc_language_page_post_name( $base_slug, $language ) {
	$base_slug = sanitize_title( $base_slug );
	$language = sanitize_key( $language );
	if ( 'houses' === $base_slug ) {
		// Deliberately not translated - see syncbooking_tc_legacy_language_page_slug() above.
		$base_slug = syncbooking_tc_unit_listing_slug( '', syncbooking_tc_default_language() );
	}

	if ( 'home' === $base_slug ) {
		return $language === syncbooking_tc_default_language() ? 'home' : $language;
	}

	return $base_slug;
}

function syncbooking_tc_language_parent_page_id( $language ) {
	$language = sanitize_key( $language );
	if ( $language === syncbooking_tc_default_language() ) {
		return 0;
	}

	$pages = get_posts( array(
		'post_type'      => 'page',
		'post_status'    => 'any',
		'posts_per_page' => 1,
		'fields'         => 'ids',
		'meta_query'     => array(
			array(
				'key'   => '_syncthemehosp_base_slug',
				'value' => 'home',
			),
			array(
				'key'   => '_syncthemehosp_language',
				'value' => $language,
			),
		),
	) );

	return $pages ? (int) $pages[0] : 0;
}

function syncbooking_tc_theme_slug_is_claimed_by_other_page( $page_slug, $base_slug, $language, $existing_id = 0 ) {
	$claimed = get_page_by_path( $page_slug, OBJECT, 'page' );
	if ( ! $claimed ) {
		return false;
	}

	if ( $existing_id && (int) $claimed->ID === (int) $existing_id ) {
		return false;
	}

	return syncthemehosp_page_base_slug_for_post( $claimed->ID ) !== sanitize_title( $base_slug ) || syncbooking_tc_page_language_for_post( $claimed->ID ) !== sanitize_key( $language );
}

function syncbooking_tc_note_language_slug_conflict( $language, $page_slug ) {
	$conflicts = get_option( 'sbt_language_slug_conflicts', array() );
	$conflicts = is_array( $conflicts ) ? $conflicts : array();
	$conflicts[ sanitize_key( $language ) ] = sanitize_title( $page_slug );
	update_option( 'sbt_language_slug_conflicts', $conflicts, false );
}

function syncbooking_tc_clear_language_slug_conflict( $language ) {
	$conflicts = get_option( 'sbt_language_slug_conflicts', array() );
	if ( ! is_array( $conflicts ) ) {
		return;
	}

	unset( $conflicts[ sanitize_key( $language ) ] );
	if ( $conflicts ) {
		update_option( 'sbt_language_slug_conflicts', $conflicts, false );
	} else {
		delete_option( 'sbt_language_slug_conflicts' );
	}
}

function syncbooking_tc_resolved_theme_page_slug( $base_slug, $language, $existing_id = 0 ) {
	$page_slug = syncbooking_tc_language_page_slug( $base_slug, $language );
	if ( 'home' === sanitize_title( $base_slug ) && sanitize_key( $language ) !== syncbooking_tc_default_language() ) {
		if ( syncbooking_tc_theme_slug_is_claimed_by_other_page( $page_slug, $base_slug, $language, $existing_id ) ) {
			syncbooking_tc_note_language_slug_conflict( $language, $page_slug );
			return syncbooking_tc_legacy_language_page_slug( $base_slug, $language );
		}

		syncbooking_tc_clear_language_slug_conflict( $language );
	}

	return $page_slug;
}

function syncbooking_tc_language_slug_conflict_notice() {
	$conflicts = get_option( 'sbt_language_slug_conflicts', array() );
	if ( ! is_array( $conflicts ) || ! $conflicts || ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}

	foreach ( $conflicts as $language => $slug ) {
		printf(
			'<div class="notice notice-warning"><p>%s</p></div>',
			esc_html( sprintf( /* translators: 1: page slug, 2: language code */ __( 'SyncBooking Theme: the slug /%1$s/ is already used by a page that is not managed by the theme. Free that slug to use the %2$s home page at /%1$s/.', 'syncbooking' ), $slug, strtoupper( $language ) ) )
		);
	}
}

/**
 * Page ownership.
 *
 * Every page the theme creates is stamped by syncbooking_tc_create_theme_pages()
 * with two meta fields: _syncthemehosp_base_slug (which theme page it is) and
 * _syncthemehosp_language (which language version of it). Those two fields are
 * the only proof of ownership the theme accepts before it trashes or renames a
 * page. A page that merely sits at a matching address - a "houses" page the
 * owner made by hand, for instance - belongs to the owner and is never touched.
 */
function syncbooking_tc_is_owned_theme_page( $post_id ) {
	$post_id = absint( $post_id );
	if ( ! $post_id || 'page' !== get_post_type( $post_id ) ) {
		return false;
	}

	return '' !== (string) get_post_meta( $post_id, '_syncthemehosp_base_slug', true )
		&& '' !== (string) get_post_meta( $post_id, '_syncthemehosp_language', true );
}

/**
 * IDs of the pages the theme owns for one of its pages, in one language or,
 * with $language left empty, in every language. Found through the ownership
 * meta only, never through the page address.
 */
function syncbooking_tc_owned_theme_page_ids( $base_slug, $language = '' ) {
	$base_slug = sanitize_title( $base_slug );
	if ( '' === $base_slug ) {
		return array();
	}

	$meta_query = array(
		array(
			'key'   => '_syncthemehosp_base_slug',
			'value' => $base_slug,
		),
	);
	if ( '' !== (string) $language ) {
		$meta_query[] = array(
			'key'   => '_syncthemehosp_language',
			'value' => sanitize_key( $language ),
		);
	}

	$ids = get_posts( array(
		'post_type'      => 'page',
		'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private' ),
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'no_found_rows'  => true,
		'meta_query'     => $meta_query,
	) );

	return array_values( array_filter( array_map( 'absint', $ids ), 'syncbooking_tc_is_owned_theme_page' ) );
}

/**
 * Move to the trash the pages the theme owns for one of its pages (see
 * syncbooking_tc_owned_theme_page_ids()). Returns how many were trashed.
 */
function syncbooking_tc_trash_owned_theme_pages( $base_slug, $language = '' ) {
	$trashed = 0;
	foreach ( syncbooking_tc_owned_theme_page_ids( $base_slug, $language ) as $page_id ) {
		if ( wp_trash_post( $page_id ) ) {
			$trashed++;
		}
	}

	return $trashed;
}

/**
 * Trash the structural pages that do not belong to the active rental mode:
 * in units mode the whole-estate page, in entire mode the unit listing and
 * the individual unit pages. Keeps the Pages/menu in sync with the choice.
 * Only pages the theme owns are trashed (syncbooking_tc_trash_owned_theme_pages()).
 */
function syncbooking_tc_prune_offmode_theme_pages() {
	$subtheme = syncthemehosp_active_subtheme_key();
	if ( ! in_array( $subtheme, array( 'theme01', 'theme02', 'theme03' ), true ) ) {
		return;
	}

	if ( syncthemehosp_is_entire_rental_mode( $subtheme ) ) {
		$kill = array( 'houses', 'house', 'rooms', syncbooking_tc_unit_listing_slug( $subtheme ) );
	} else {
		$kill = array( syncthemehosp_entire_page_slug( $subtheme ), 'whole-villa', 'whole-masseria', 'entire-villa' );
	}

	$kill = array_values( array_unique( array_filter( array_map( 'sanitize_title', $kill ) ) ) );
	foreach ( $kill as $slug ) {
		syncbooking_tc_trash_owned_theme_pages( $slug );
	}
}

/**
 * Build the pages of the active design, in every enabled language.
 *
 * With $solo_mancanti left false it also puts existing pages back in order -
 * title, address, parent, published - which is what Reset and Restore want.
 * Passed true it skips anything already there: used when the only thing asked
 * for is the page that went missing, with everything else left as the owner
 * made it, drafts included.
 */
function syncbooking_tc_create_theme_pages( $solo_mancanti = false ) {
	foreach ( syncbooking_tc_enabled_languages() as $language ) {
		foreach ( syncthemehosp_page_templates() as $slug => $page ) {
			if ( syncthemehosp_is_theme_page_disabled( $slug ) ) {
				continue;
			}

			$existing = get_posts( array(
				'post_type'      => 'page',
				'post_status'    => 'any',
				'posts_per_page' => 1,
				'meta_key'       => '_syncthemehosp_base_slug',
				'meta_value'     => $slug,
				'fields'         => 'ids',
				'meta_query'     => array(
					array(
						'key'   => '_syncthemehosp_language',
						'value' => $language,
					),
				),
			) );
			$page_slug = syncbooking_tc_resolved_theme_page_slug( $slug, $language, $existing ? (int) $existing[0] : 0 );
			$post_parent = ( $language !== syncbooking_tc_default_language() && 'home' !== sanitize_title( $slug ) && false !== strpos( $page_slug, '/' ) ) ? syncbooking_tc_language_parent_page_id( $language ) : 0;
			$post_name = false !== strpos( $page_slug, '/' ) ? basename( $page_slug ) : $page_slug;
			$page_title = 'en' === $language ? $page['title'] : $page['title'] . ' (' . strtoupper( $language ) . ')';

			if ( $existing ) {
				if ( $solo_mancanti ) {
					continue;
				}
				$old_permalink = get_permalink( $existing[0] );
				wp_update_post( array(
					'ID'         => $existing[0],
					'post_title' => $page_title,
					'post_name'  => $post_name,
					'post_parent'=> $post_parent,
					'post_status'=> 'publish',
				) );
				$new_permalink = get_permalink( $existing[0] );
				if ( $old_permalink && $new_permalink && $old_permalink !== $new_permalink ) {
					syncbooking_tc_record_theme_page_slug_redirect( $old_permalink, $new_permalink );
				}
				continue;
			}

			$page_id = wp_insert_post( array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => $page_title,
				'post_name'    => $post_name,
				'post_parent'  => $post_parent,
				'post_content' => '',
			) );

			if ( $page_id && ! is_wp_error( $page_id ) ) {
				update_post_meta( $page_id, '_syncthemehosp_base_slug', $slug );
				update_post_meta( $page_id, '_syncthemehosp_language', $language );
			}
		}
	}
	syncbooking_tc_prune_offmode_theme_pages();
	syncbooking_tc_sync_syncbooking_bar_pages();
	syncbooking_tc_apply_reading_page_defaults();
}

/**
 * Remember an old -> new permalink so a visitor (or search engine) hitting the
 * previous URL of a theme page gets redirected instead of a 404. Triggered
 * when syncbooking_tc_create_theme_pages() renames an existing page's slug (e.g. after a
 * language-slug computation fix changes what a page should be called).
 */
function syncbooking_tc_record_theme_page_slug_redirect( $old_permalink, $new_permalink ) {
	$old_path = wp_parse_url( $old_permalink, PHP_URL_PATH );
	$new_path = wp_parse_url( $new_permalink, PHP_URL_PATH );
	if ( ! $old_path || ! $new_path || $old_path === $new_path ) {
		return;
	}

	$redirects = get_option( 'sbt_theme_page_slug_redirects', array() );
	$redirects = is_array( $redirects ) ? $redirects : array();
	$redirects[ trim( $old_path, '/' ) ] = trim( $new_path, '/' );
	update_option( 'sbt_theme_page_slug_redirects', $redirects, false );
}

function syncbooking_tc_apply_theme_page_slug_redirect() {
	if ( ! is_404() ) {
		return;
	}

	$request_path = trim( (string) wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ), '/' );
	if ( '' === $request_path ) {
		return;
	}

	$redirects = get_option( 'sbt_theme_page_slug_redirects', array() );
	if ( is_array( $redirects ) && isset( $redirects[ $request_path ] ) ) {
		wp_safe_redirect( home_url( '/' . $redirects[ $request_path ] . '/' ), 301 );
		exit;
	}

	// A recorded redirect only exists when the rename ran through
	// record_theme_page_slug_redirect() - a "-2"-suffixed slug reclaimed
	// outside that path 404s with nothing on record (found live:
	// /contacts-2/ after its clean slug was reclaimed, while
	// /whole-masseria-2/ had its redirect). Generic safety net: strip a
	// trailing -N from the 404'd path and 301 when what remains is the
	// current address of one of the theme's own published pages.
	if ( preg_match( '/^(.+)-\d+$/', $request_path, $m ) ) {
		$clean_page = get_page_by_path( $m[1] );
		if ( $clean_page && 'publish' === get_post_status( $clean_page ) && syncbooking_tc_is_theme_page_post( $clean_page->ID ) ) {
			wp_safe_redirect( home_url( '/' . $m[1] . '/' ), 301 );
			exit;
		}
	}
}

/**
 * Whether the site owner has asked the theme to build its demo pages/articles.
 *
 * A theme must never create content on its own (WordPress.org requirement), so
 * page and article creation is opt-in: it runs from the "Create theme pages and
 * demo articles" button in Appearance > SyncBooking Theme, never on activation.
 * Sites set up before this flag existed are detected by their existing theme
 * pages and keep their previous self-healing behaviour.
 */
function syncbooking_tc_demo_content_enabled() {
	$stored = get_option( 'sbt_demo_content', '' );
	if ( '' !== $stored ) {
		return (bool) (int) $stored;
	}
	$existing = get_posts( array(
		'post_type'      => 'page',
		'post_status'    => 'any',
		'posts_per_page' => 1,
		'fields'         => 'ids',
		'meta_key'       => '_syncthemehosp_base_slug',
		'meta_compare'   => 'EXISTS',
	) );
	$enabled = ! empty( $existing );
	update_option( 'sbt_demo_content', $enabled ? 1 : 0, false );
	return $enabled;
}

/**
 * Build the theme pages and demo articles on explicit request, and remember
 * that the site opted in so the usual upkeep (new languages, restored pages)
 * keeps working from then on.
 *
 * Nothing in the theme calls this: the SyncBooking plugin does, when the owner
 * presses "Install this design" on its own page. The theme offers no button of
 * its own for it, so it never inserts content from one of its admin screens.
 */
function syncbooking_tc_create_demo_content() {
	update_option( 'sbt_demo_content', 1, false );
	syncbooking_tc_create_theme_pages();
	syncbooking_tc_sync_custom_house_pages();
	syncbooking_tc_create_seed_posts();
	syncbooking_tc_apply_reading_page_defaults();
	return '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Theme pages and demo articles created. They are ordinary pages and posts: edit or delete them like any other content.', 'syncbooking' ) . '</p></div>';
}

function syncbooking_tc_page_option_is_valid( $page_id ) {
	$page_id = absint( $page_id );
	return $page_id && 'page' === get_post_type( $page_id ) && 'trash' !== get_post_status( $page_id );
}

function syncbooking_tc_apply_reading_page_defaults() {
	// Never override the owner's Settings > Reading choice on a site that did
	// not ask for the theme's demo pages: WordPress must keep showing whatever
	// the front-page setting says (the blog index by default).
	if ( ! syncbooking_tc_demo_content_enabled() ) {
		return;
	}
	$home = syncbooking_tc_theme_page_post( 'home', syncbooking_tc_default_language() );
	if ( ! $home || 'publish' !== get_post_status( $home->ID ) ) {
		return;
	}

	if ( 'page' !== get_option( 'show_on_front' ) ) {
		update_option( 'show_on_front', 'page' );
	}

	if ( ! syncbooking_tc_page_option_is_valid( get_option( 'page_on_front' ) ) ) {
		update_option( 'page_on_front', absint( $home->ID ) );
	}

	// This used to also create an "Article" page and force it as
	// page_for_posts (the blog-index page). Nothing in the theme links to
	// that archive (article cards were migrated to direct post: links long
	// ago, and single posts render without it), but because these defaults
	// re-run on every version bump, the page kept resurrecting after the
	// site owner deleted it. A posts page is optional in WordPress - if one
	// is ever wanted it can be picked in Settings > Reading. The only thing
	// still done here is cleanup: if the stored option points at a deleted
	// or trashed page, clear it so WordPress isn't left referencing a dead
	// ID.
	if ( get_option( 'page_for_posts' ) && ! syncbooking_tc_page_option_is_valid( get_option( 'page_for_posts' ) ) ) {
		update_option( 'page_for_posts', 0 );
	}
}

function syncbooking_tc_sync_syncbooking_bar_pages() {
	if ( ! function_exists( 'syncbooking_print_bar_form' ) ) {
		return;
	}

	$page_ids = array();
	foreach ( syncthemehosp_page_templates() as $slug => $page ) {
		if ( syncthemehosp_is_theme_page_disabled( $slug ) ) {
			continue;
		}
		foreach ( syncbooking_tc_enabled_languages() as $language ) {
			$post = syncbooking_tc_theme_page_post( $slug, $language );
			if ( $post && 'publish' === get_post_status( $post->ID ) ) {
				$page_ids[] = absint( $post->ID );
			}
		}
	}

	if ( ! $page_ids ) {
		return;
	}

	// Only auto-add a theme page to the bar list the FIRST time it is ever seen (e.g.
	// right after creation). Once the admin has had a chance to see it and deselect it
	// in the plugin's settings, that choice must be respected forever, even after a
	// theme update - otherwise every sync would unconditionally re-add pages the admin
	// had deliberately removed.
	$known = get_option( 'sbt_bar_pages_known', array() );
	$known = is_array( $known ) ? array_map( 'absint', $known ) : array();
	$new_ids = array_values( array_diff( $page_ids, $known ) );

	if ( $new_ids ) {
		$current = get_option( 'syncbooking_custom_bar_pages', array() );
		$current = is_array( $current ) ? array_map( 'absint', $current ) : array();
		update_option( 'syncbooking_custom_bar_pages', array_values( array_unique( array_filter( array_merge( $current, $new_ids ) ) ) ) );
	}

	update_option( 'sbt_bar_pages_known', array_values( array_unique( array_filter( array_merge( $known, $page_ids ) ) ) ), false );
}

function syncbooking_tc_theme01_seed_articles() {
	// Demo-article images live in this site's own uploads, where the SyncBooking
	// plugin imports them; the theme never links to a remote file.
	$uploads = wp_get_upload_dir();
	$asset_base = empty( $uploads['error'] ) ? trailingslashit( $uploads['baseurl'] ) . 'syncbooking-theme/theme01/assets/images/' : '';
	$contact_url = home_url( '/contacts/' );

	return array(
		array(
			'slug'          => 'conversano',
			'title'         => __( 'Conversano, the noble heart of Puglia', 'syncbooking' ),
			'over'          => __( '2 min walk', 'syncbooking' ),
			'hero'          => $asset_base . 'conversano-town.jpg',
			'category'      => __( 'Surroundings', 'syncbooking' ),
			'category_slug' => 'surroundings',
			'group'         => 'theme01_surroundings',
			'excerpt'       => __( 'A graceful old town of stone lanes, noble palaces and quiet squares, just a short walk from Villa Rosa Resort.', 'syncbooking' ),
			'content'       => __( '<p>Conversano is the first discovery waiting beyond the gates of Villa Rosa Resort. Elegant, walkable and deeply authentic, the town keeps the rhythm of Puglia without the rush of the coast.</p><p>Its Norman-Swabian Castle dominates the historic centre, while churches, monasteries and aristocratic palaces reveal the layered history of a place that has always known how to welcome travellers.</p><h2>What to see</h2><p>Start with the castle and the cathedral, then let the small streets guide you toward hidden courtyards, local bakeries and sunset aperitifs in the old town.</p><blockquote>Conversano is close enough to become part of your daily ritual: morning coffee, evening stroll, one more gelato before returning home.</blockquote><h3>Perfect for</h3><ul><li>A slow walk after breakfast.</li><li>An easy dinner without taking the car.</li><li>Guests who want culture, shops and local life within reach.</li></ul>', 'syncbooking' ),
		),
		array(
			'slug'          => 'polignano-a-mare',
			'title'         => __( 'Polignano a Mare and the Adriatic cliffs', 'syncbooking' ),
			'over'          => __( '25 min', 'syncbooking' ),
			'hero'          => $asset_base . 'exterior-090.jpg',
			'category'      => __( 'Surroundings', 'syncbooking' ),
			'category_slug' => 'surroundings',
			'group'         => 'theme01_surroundings',
			'excerpt'       => __( 'White balconies, sea caves and dramatic cliffs make Polignano a Mare one of the essential coastal stops near Conversano.', 'syncbooking' ),
			'content'       => __( '<p>Polignano a Mare is one of the most iconic views of the Adriatic coast: houses rising above the cliffs, narrow lanes opening suddenly to blue water, and terraces where the sea feels close enough to touch.</p><p>It is a place to explore without hurry. Wander through the old centre, pause at the viewpoints, then follow the sound of the waves toward Lama Monachile, the town beach framed by stone walls.</p><h2>How to enjoy it</h2><p>Visit early in the morning for quiet streets, or arrive in the late afternoon for golden light and dinner by the sea.</p><blockquote>The best moments in Polignano are often the simplest: a balcony, the wind, and the colour of the Adriatic below.</blockquote><h3>Perfect for</h3><ul><li>Sea views and photography.</li><li>A half-day coastal trip.</li><li>Romantic dinners and aperitifs by the water.</li></ul>', 'syncbooking' ),
		),
		array(
			'slug'          => 'alberobello-itria-valley',
			'title'         => __( 'Alberobello and the Itria Valley', 'syncbooking' ),
			'over'          => __( '35 min', 'syncbooking' ),
			'hero'          => $asset_base . 'exterior-072.jpg',
			'category'      => __( 'Surroundings', 'syncbooking' ),
			'category_slug' => 'surroundings',
			'group'         => 'theme01_surroundings',
			'excerpt'       => __( 'Trulli, dry-stone walls, olive groves and whitewashed villages define one of the most recognisable landscapes in Puglia.', 'syncbooking' ),
			'content'       => __( '<p>The Itria Valley is the postcard image of inland Puglia: rolling countryside, ancient olive trees, white villages and the unmistakable silhouettes of the trulli.</p><p>Alberobello is the most famous stop, protected by UNESCO and loved for its cone-roofed houses. Around it, towns like Locorotondo, Cisternino and Martina Franca offer a quieter, equally beautiful rhythm.</p><h2>A day among villages</h2><p>Plan a relaxed itinerary with one main town and one smaller stop. The distances are short, but the pleasure is in slowing down, tasting local food and letting the landscape do the rest.</p><blockquote>The Itria Valley is not only a place to visit. It is a landscape to move through slowly.</blockquote><h3>Perfect for</h3><ul><li>Architecture and countryside drives.</li><li>Lunch in a whitewashed village.</li><li>Guests who want the classic trulli experience.</li></ul>', 'syncbooking' ),
		),
		array(
			'slug'          => 'bari',
			'title'         => __( 'Bari, between old town and seafront', 'syncbooking' ),
			'over'          => __( '40 min', 'syncbooking' ),
			'hero'          => $asset_base . 'exterior-085.jpg',
			'category'      => __( 'Surroundings', 'syncbooking' ),
			'category_slug' => 'surroundings',
			'group'         => 'theme01_surroundings',
			'excerpt'       => __( 'The regional capital mixes the charm of Bari Vecchia with elegant shopping streets, churches, theatres and a long seafront promenade.', 'syncbooking' ),
			'content'       => __( '<p>Bari is the lively capital of Puglia and a rewarding contrast to the quiet rhythm of Conversano. Its old town, Bari Vecchia, is a maze of stone alleys, shrines, laundry lines and the scent of fresh pasta.</p><p>Beyond the old centre, the city opens into broad shopping streets, historic theatres and one of the most pleasant seafront promenades in southern Italy.</p><h2>What not to miss</h2><p>Visit the Basilica di San Nicola, walk through Bari Vecchia, then continue toward the Murat district for shopping, cafes and a different side of the city.</p><blockquote>Bari is generous and direct: a city of voices, sea air, street food and daily life.</blockquote><h3>Perfect for</h3><ul><li>A full day of culture and shopping.</li><li>Street food and local markets.</li><li>Travellers arriving or departing from Bari airport.</li></ul>', 'syncbooking' ),
		),
		array(
			'slug'          => 'book-early-save-more',
			'title'         => __( 'Book Early, Save More', 'syncbooking' ),
			'over'          => __( 'Early booking', 'syncbooking' ),
			'hero'          => $asset_base . 'exterior-072.jpg',
			'category'      => __( 'Offers', 'syncbooking' ),
			'category_slug' => 'offers',
			'group'         => 'theme01_offers',
			'excerpt'       => __( 'Reserve in advance and access a dedicated early-booking rate for your favourite house at Villa Rosa Resort.', 'syncbooking' ),
			'content'       => sprintf( /* translators: %s: address of the contacts page. */ __( '<p>Planning ahead is the easiest way to secure the house you prefer and enjoy a more convenient rate. The Book Early, Save More offer is designed for guests who already know their travel period and want to reserve Villa Rosa Resort with calm, clarity and the best available conditions.</p><p>The offer can be adapted to the selected dates, house type and length of stay. It is ideal for summer holidays, family trips and special occasions that deserve to be organised without last-minute pressure.</p><h2>What the offer includes</h2><ul><li>Priority choice among available houses.</li><li>Dedicated early-booking conditions.</li><li>Personal assistance before arrival.</li></ul><p>For updated availability, conditions and a personalised quotation, <a href="%s">contact us for more information</a>. We will be happy to prepare the best proposal for your stay.</p>', 'syncbooking' ), esc_url( $contact_url ) ),
		),
		array(
			'slug'          => 'seven-nights-six',
			'title'         => __( '7 Nights = 6', 'syncbooking' ),
			'over'          => __( 'Long stay', 'syncbooking' ),
			'hero'          => $asset_base . 'exterior-081.jpg',
			'category'      => __( 'Offers', 'syncbooking' ),
			'category_slug' => 'offers',
			'group'         => 'theme01_offers',
			'excerpt'       => __( 'Stay a full week in Puglia and enjoy one night offered, subject to availability and selected periods.', 'syncbooking' ),
			'content'       => sprintf( /* translators: %s: address of the contacts page. */ __( '<p>A week at Villa Rosa Resort gives you time to truly settle into Puglia: slow breakfasts, days by the pool, evenings in Conversano and relaxed trips to the coast. With the 7 Nights = 6 offer, longer stays become even more inviting.</p><p>This promotion is perfect for guests who want to experience the region without rushing from one place to the next. Choose your house, plan your rhythm and let every day feel different.</p><h2>Why choose a long stay</h2><ul><li>More time to enjoy the resort and its spaces.</li><li>Enough days for sea, villages, food and rest.</li><li>A better value for weekly holidays.</li></ul><p>The offer is subject to dates, house availability and booking conditions. <a href="%s">Contact us for more information</a> and we will send you the best available solution.</p>', 'syncbooking' ), esc_url( $contact_url ) ),
		),
		array(
			'slug'          => 'spa-escape',
			'title'         => __( 'SPA Escape', 'syncbooking' ),
			'over'          => __( 'Wellness', 'syncbooking' ),
			'hero'          => $asset_base . 'jacuzzi.png',
			'category'      => __( 'Offers', 'syncbooking' ),
			'category_slug' => 'offers',
			'group'         => 'theme01_offers',
			'excerpt'       => __( 'A romantic wellness escape for two, with a private stay and dedicated moments in the SPA.', 'syncbooking' ),
			'content'       => sprintf( /* translators: %s: address of the contacts page. */ __( '<p>The SPA Escape offer is created for couples and guests who want to add a deeper sense of wellbeing to their stay. Between the privacy of your house and the quiet atmosphere of the wellness area, Villa Rosa Resort becomes a place to pause and recharge.</p><p>Depending on the selected period, the experience can include dedicated access to wellness spaces, romantic details and suggestions for a slow itinerary around Conversano and the coast.</p><h2>Ideal for</h2><ul><li>Romantic weekends and anniversaries.</li><li>Short wellness breaks in Puglia.</li><li>Guests looking for privacy, comfort and calm.</li></ul><p>Every wellness stay can be shaped around your dates and preferences. <a href="%s">Contact us for more information</a> and tell us how you would like to experience your escape.</p>', 'syncbooking' ), esc_url( $contact_url ) ),
		),
		array(
			'slug'          => 'spring-autumn',
			'title'         => __( 'Spring & Autumn', 'syncbooking' ),
			'over'          => __( 'Season', 'syncbooking' ),
			'hero'          => $asset_base . 'exterior-090.jpg',
			'category'      => __( 'Offers', 'syncbooking' ),
			'category_slug' => 'offers',
			'group'         => 'theme01_offers',
			'excerpt'       => __( 'Discover Puglia in its gentlest seasons with reduced shoulder-season rates and a slower local rhythm.', 'syncbooking' ),
			'content'       => sprintf( /* translators: %s: address of the contacts page. */ __( '<p>Spring and autumn are among the most beautiful moments to discover Puglia. The light is softer, the towns are quieter and the countryside around Conversano reveals colours and scents that are easy to miss in the busiest months.</p><p>This seasonal offer is made for travellers who love mild temperatures, authentic local life and a more peaceful way to explore the region. It is a smart choice for couples, small groups and remote workers who want space and comfort.</p><h2>What makes it special</h2><ul><li>Reduced rates in selected shoulder-season periods.</li><li>Excellent conditions for day trips and outdoor experiences.</li><li>A calmer version of Puglia, close to the sea and inland villages.</li></ul><p>Availability changes by date and house type. <a href="%s">Contact us for more information</a> and we will recommend the best period for your stay.</p>', 'syncbooking' ), esc_url( $contact_url ) ),
		),
		array(
			'slug'          => 'cooking-classes',
			'title'         => __( 'Cooking Classes in the heart of Puglia', 'syncbooking' ),
			'over'          => __( 'Taste', 'syncbooking' ),
			'hero'          => $asset_base . 'apulian-breakfast.jpg',
			'category'      => __( 'Experiences', 'syncbooking' ),
			'category_slug' => 'experiences',
			'group'         => 'theme01_experiences',
			'excerpt'       => __( 'A hands-on Apulian cooking class shaped around local ingredients, family recipes and the pleasure of sharing a table.', 'syncbooking' ),
			'content'       => sprintf( /* translators: %s: address of the contacts page. */ __( '<p>Live Puglia, your way: we craft bespoke experiences for every guest, shaped around your tastes and curiosities. A cooking class is one of the warmest ways to enter the region, through flour, olive oil, vegetables, herbs and the stories that turn simple ingredients into memories.</p><p>Depending on the season, the experience can focus on fresh pasta, traditional focaccia, vegetables from the local market or a full Apulian menu to prepare and enjoy together.</p><h2>What to expect</h2><ul><li>A relaxed, hands-on lesson with local flavours.</li><li>Seasonal ingredients and traditional techniques.</li><li>A shared meal or tasting moment at the end of the class.</li></ul><p>Each class can be adapted to guests, timing and preferences. <a href="%s">Contact us for more information</a> and we will help you design the right culinary experience.</p>', 'syncbooking' ), esc_url( $contact_url ) ),
		),
		array(
			'slug'          => 'wine-tastings',
			'title'         => __( 'Wine Tastings', 'syncbooking' ),
			'over'          => __( 'Cellar', 'syncbooking' ),
			'hero'          => $asset_base . 'exterior-072.jpg',
			'category'      => __( 'Experiences', 'syncbooking' ),
			'category_slug' => 'experiences',
			'group'         => 'theme01_experiences',
			'excerpt'       => __( 'Discover local labels, native grapes and the generous character of Apulian wine through a tailored tasting experience.', 'syncbooking' ),
			'content'       => sprintf( /* translators: %s: address of the contacts page. */ __( '<p>Puglia is a land of generous wines, sunlit vineyards and native grapes with a strong personality. A private tasting is the perfect way to discover this side of the region without rushing, guided by stories, pairings and the pleasure of comparison.</p><p>We can arrange an intimate tasting at the resort or suggest nearby wineries according to the style of experience you prefer: relaxed, educational, romantic or convivial.</p><h2>Designed around you</h2><ul><li>Local red, white and rose wines from selected producers.</li><li>Suggested pairings with Apulian flavours.</li><li>Options for couples, families, small groups and special occasions.</li></ul><p>Tell us your dates and what you love to drink. <a href="%s">Contact us for more information</a> and we will prepare a tasting proposal for your stay.</p>', 'syncbooking' ), esc_url( $contact_url ) ),
		),
		array(
			'slug'          => 'private-tours',
			'title'         => __( 'Private Tours', 'syncbooking' ),
			'over'          => __( 'Discover', 'syncbooking' ),
			'hero'          => $asset_base . 'exterior-078.jpg',
			'category'      => __( 'Experiences', 'syncbooking' ),
			'category_slug' => 'experiences',
			'group'         => 'theme01_experiences',
			'excerpt'       => __( 'Tailor-made tours from Conversano to the villages, landscapes and hidden corners that make Puglia unforgettable.', 'syncbooking' ),
			'content'       => sprintf( /* translators: %s: address of the contacts page. */ __( '<p>From the flavours of the Apulian table to the wonders just beyond our gates, let us design moments you will remember long after you leave. Private tours are ideal for guests who want to discover Puglia with freedom, comfort and a route shaped around personal interests.</p><p>Starting from Villa Rosa Resort, you can explore whitewashed villages, countryside roads, historic centres, artisan workshops, coastal towns and places that are easier to love with the right local guidance.</p><h2>Possible itineraries</h2><ul><li>Conversano, Polignano a Mare and the Adriatic coast.</li><li>Alberobello, Locorotondo and the Itria Valley.</li><li>Bari old town, local markets and cultural stops.</li></ul><p>Every tour can be adjusted by duration, pace and theme. <a href="%s">Contact us for more information</a> and we will help you create your private itinerary.</p>', 'syncbooking' ), esc_url( $contact_url ) ),
		),
		array(
			'slug'          => 'coast-beaches',
			'title'         => __( 'Coast & Beaches', 'syncbooking' ),
			'over'          => __( 'Sea', 'syncbooking' ),
			'hero'          => $asset_base . 'exterior-090.jpg',
			'category'      => __( 'Experiences', 'syncbooking' ),
			'category_slug' => 'experiences',
			'group'         => 'theme01_experiences',
			'excerpt'       => __( 'Reach the Adriatic coast from Conversano and discover beaches, cliffs, sea caves and relaxed seaside days.', 'syncbooking' ),
			'content'       => sprintf( /* translators: %s: address of the contacts page. */ __( '<p>The coast is one of the great pleasures of staying in Conversano. In a short drive you can reach cliffs, coves, beach clubs, fishing towns and panoramic terraces where the Adriatic becomes part of the day.</p><p>We can help you choose the right seaside experience: a quiet beach morning, a scenic stop in Polignano a Mare, a boat excursion, a long lunch by the water or a full coastal itinerary with time to swim and wander.</p><h2>Perfect for</h2><ul><li>Guests who want sea views and easy beach days.</li><li>Families looking for comfortable seaside options.</li><li>Couples planning a romantic coastal afternoon.</li></ul><p>The best beach depends on season, weather and the type of day you imagine. <a href="%s">Contact us for more information</a> and we will suggest the best coast and beach options for your stay.</p>', 'syncbooking' ), esc_url( $contact_url ) ),
		),
	);
}

function syncbooking_tc_theme03_seed_articles() {
	$img = function ( $name ) {
		return function_exists( 'syncthemehosp_asset_url' ) ? syncthemehosp_asset_url( 'assets/images/' . $name ) : $name;
	};
	$contact_url = home_url( '/contacts/' );

	return array(
		array(
			'slug'          => 'conversano',
			'title'         => __( 'Conversano, the noble heart of Puglia', 'syncbooking' ),
			'over'          => __( '10 min', 'syncbooking' ),
			'hero'          => $img( 'mf-27.jpg' ),
			'category'      => __( 'Surroundings', 'syncbooking' ),
			'category_slug' => 'surroundings',
			'group'         => 'theme03_surroundings',
			'excerpt'       => __( 'A graceful old town of stone lanes, noble palaces and quiet squares, a short drive from Masseria Montefieno.', 'syncbooking' ),
			'content'       => sprintf( /* translators: %s: address of the contacts page. */ __( '<p>Conversano is the closest discovery to Masseria Montefieno. Elegant, walkable and deeply authentic, the town keeps the slow rhythm of inland Puglia.</p><p>Its Norman-Swabian Castle dominates the historic centre, while churches, monasteries and aristocratic palaces reveal a layered history.</p><h2>What to see</h2><p>Start with the castle and the cathedral, then let the small streets guide you toward hidden courtyards, local bakeries and sunset aperitifs.</p><h3>Perfect for</h3><ul><li>A slow walk after breakfast.</li><li>An easy dinner just minutes from the masseria.</li><li>Guests who want culture and local life within reach.</li></ul><p>For tips and timings, <a href="%s">contact us</a>.</p>', 'syncbooking' ), esc_url( $contact_url ) ),
		),
		array(
			'slug'          => 'polignano-a-mare',
			'title'         => __( 'Polignano a Mare and the Adriatic cliffs', 'syncbooking' ),
			'over'          => __( '15 min', 'syncbooking' ),
			'hero'          => $img( 'mf-25.jpg' ),
			'category'      => __( 'Surroundings', 'syncbooking' ),
			'category_slug' => 'surroundings',
			'group'         => 'theme03_surroundings',
			'excerpt'       => __( 'White balconies, sea caves and dramatic cliffs make Polignano a Mare one of the essential coastal stops near Montefieno.', 'syncbooking' ),
			'content'       => __( '<p>Polignano a Mare is one of the most iconic views of the Adriatic coast: houses rising above the cliffs, narrow lanes opening suddenly to blue water, and terraces where the sea feels close enough to touch.</p><p>Wander through the old centre, pause at the viewpoints, then follow the sound of the waves toward Lama Monachile, the town beach framed by stone walls.</p><h2>How to enjoy it</h2><p>Visit early in the morning for quiet streets, or arrive in the late afternoon for golden light and dinner by the sea.</p><h3>Perfect for</h3><ul><li>Sea views and photography.</li><li>A half-day coastal trip.</li><li>Romantic dinners by the water.</li></ul>', 'syncbooking' ),
		),
		array(
			'slug'          => 'castellana-grotte',
			'title'         => __( 'Castellana Grotte, wonders underground', 'syncbooking' ),
			'over'          => __( '10 min', 'syncbooking' ),
			'hero'          => $img( 'mf-13.jpg' ),
			'category'      => __( 'Surroundings', 'syncbooking' ),
			'category_slug' => 'surroundings',
			'group'         => 'theme03_surroundings',
			'excerpt'       => __( 'One of Italy\'s most spectacular cave systems, a short drive from Masseria Montefieno.', 'syncbooking' ),
			'content'       => __( '<p>The Caves of Castellana are among the most remarkable natural wonders in Italy: a deep network of caverns, tunnels and crystalline formations carved over millions of years.</p><p>Guided tours lead through grand chambers to the famous White Cave, where alabaster concretions shine under the lights.</p><h2>Good to know</h2><p>Tours run on a fixed schedule and the temperature underground is cool year-round, so bring a light layer. It is an easy and memorable half-day from the masseria.</p><h3>Perfect for</h3><ul><li>Families and curious travellers.</li><li>A change of pace from the coast.</li><li>A cooler activity on a hot summer day.</li></ul>', 'syncbooking' ),
		),
		array(
			'slug'          => 'alberobello-itria-valley',
			'title'         => __( 'Alberobello and the Itria Valley', 'syncbooking' ),
			'over'          => __( '15 min', 'syncbooking' ),
			'hero'          => $img( 'mf-17.jpg' ),
			'category'      => __( 'Surroundings', 'syncbooking' ),
			'category_slug' => 'surroundings',
			'group'         => 'theme03_surroundings',
			'excerpt'       => __( 'Trulli, dry-stone walls, olive groves and whitewashed villages define one of the most recognisable landscapes in Puglia.', 'syncbooking' ),
			'content'       => __( '<p>The Itria Valley is the postcard image of inland Puglia: rolling countryside, ancient olive trees, white villages and the unmistakable silhouettes of the trulli.</p><p>Alberobello is the most famous stop, protected by UNESCO and loved for its cone-roofed houses. Around it, towns like Locorotondo, Cisternino and Martina Franca offer a quieter, equally beautiful rhythm.</p><h2>A day among villages</h2><p>Plan a relaxed itinerary with one main town and one smaller stop. The distances are short, but the pleasure is in slowing down.</p><h3>Perfect for</h3><ul><li>Architecture and countryside drives.</li><li>Lunch in a whitewashed village.</li><li>Guests who want the classic trulli experience.</li></ul>', 'syncbooking' ),
		),
	);
}

function syncbooking_tc_theme02_seed_articles() {
	$img = function ( $name ) {
		return function_exists( 'syncthemehosp_asset_url' ) ? syncthemehosp_asset_url( 'assets/images/' . $name ) : $name;
	};
	$contact_url = home_url( '/contacts/' );

	return array(
		array( 'slug' => 'conversano', 'title' => __( 'Conversano, the noble heart of Puglia', 'syncbooking' ), 'over' => __( '2 min walk', 'syncbooking' ), 'hero' => $img( 'conversano-castle.jpg' ), 'category' => __( 'Surroundings', 'syncbooking' ), 'category_slug' => 'surroundings', 'group' => 'theme02_surroundings', 'excerpt' => __( 'A graceful old town of stone lanes, noble palaces and quiet squares, a short stroll from Masseria Le Cerase.', 'syncbooking' ), 'content' => sprintf( /* translators: %s: address of the contacts page. */ __( '<p>Conversano is the first discovery waiting beyond the gates of Masseria Le Cerase. Elegant, walkable and deeply authentic, the town keeps the rhythm of Puglia without the rush of the coast.</p><p>Its Norman-Swabian Castle dominates the historic centre, while churches, monasteries and aristocratic palaces reveal a layered history.</p><h2>What to see</h2><p>Start with the castle and the cathedral, then let the small streets guide you toward hidden courtyards, local bakeries and sunset aperitifs.</p><h3>Perfect for</h3><ul><li>A slow walk after breakfast.</li><li>An easy dinner without taking the car.</li><li>Guests who want culture and local life within reach.</li></ul><p><a href="%s">Contact us</a> for tips.</p>', 'syncbooking' ), esc_url( $contact_url ) ) ),
		array( 'slug' => 'polignano-a-mare', 'title' => __( 'Polignano a Mare and the Adriatic cliffs', 'syncbooking' ), 'over' => __( '25 min', 'syncbooking' ), 'hero' => $img( 'masseria-dusk.jpg' ), 'category' => __( 'Surroundings', 'syncbooking' ), 'category_slug' => 'surroundings', 'group' => 'theme02_surroundings', 'excerpt' => __( 'White balconies, sea caves and dramatic cliffs make Polignano a Mare an essential coastal stop near Conversano.', 'syncbooking' ), 'content' => __( '<p>Polignano a Mare is one of the most iconic views of the Adriatic coast: houses rising above the cliffs, narrow lanes opening suddenly to blue water, and terraces where the sea feels close enough to touch.</p><p>Wander through the old centre, pause at the viewpoints, then follow the sound of the waves toward Lama Monachile, the town beach framed by stone walls.</p><h2>How to enjoy it</h2><p>Visit early for quiet streets, or arrive in the late afternoon for golden light and dinner by the sea.</p><h3>Perfect for</h3><ul><li>Sea views and photography.</li><li>A half-day coastal trip.</li><li>Romantic dinners by the water.</li></ul>', 'syncbooking' ) ),
		array( 'slug' => 'alberobello-itria-valley', 'title' => __( 'Alberobello and the Itria Valley', 'syncbooking' ), 'over' => __( '35 min', 'syncbooking' ), 'hero' => $img( 'facade-vines.jpg' ), 'category' => __( 'Surroundings', 'syncbooking' ), 'category_slug' => 'surroundings', 'group' => 'theme02_surroundings', 'excerpt' => __( 'Trulli, dry-stone walls, olive groves and whitewashed villages define one of the most recognisable landscapes in Puglia.', 'syncbooking' ), 'content' => __( '<p>The Itria Valley is the postcard image of inland Puglia: rolling countryside, ancient olive trees, white villages and the unmistakable silhouettes of the trulli.</p><p>Alberobello is the most famous stop, protected by UNESCO. Around it, towns like Locorotondo, Cisternino and Martina Franca offer a quieter, equally beautiful rhythm.</p><h2>A day among villages</h2><p>Plan a relaxed itinerary with one main town and one smaller stop. The pleasure is in slowing down.</p><h3>Perfect for</h3><ul><li>Architecture and countryside drives.</li><li>Lunch in a whitewashed village.</li><li>Guests who want the classic trulli experience.</li></ul>', 'syncbooking' ) ),
		array( 'slug' => 'bari', 'title' => __( 'Bari, between old town and seafront', 'syncbooking' ), 'over' => __( '40 min', 'syncbooking' ), 'hero' => $img( 'great-hall.jpg' ), 'category' => __( 'Surroundings', 'syncbooking' ), 'category_slug' => 'surroundings', 'group' => 'theme02_surroundings', 'excerpt' => __( 'The regional capital mixes the charm of Bari Vecchia with elegant shopping streets and a long seafront promenade.', 'syncbooking' ), 'content' => __( '<p>Bari is the lively capital of Puglia and a rewarding contrast to the quiet of Conversano. Bari Vecchia is a maze of stone alleys, shrines and the scent of fresh pasta.</p><p>Beyond the old centre, the city opens into broad shopping streets, historic theatres and one of the most pleasant seafront promenades in southern Italy.</p><h2>What not to miss</h2><p>Visit the Basilica di San Nicola, walk through Bari Vecchia, then continue toward the Murat district for shopping and cafes.</p><h3>Perfect for</h3><ul><li>A full day of culture and shopping.</li><li>Street food and local markets.</li><li>Travellers using Bari airport.</li></ul>', 'syncbooking' ) ),
		array( 'slug' => 'book-early-save-more', 'title' => __( 'Book Early, Save More', 'syncbooking' ), 'over' => __( 'Early booking', 'syncbooking' ), 'hero' => $img( 'pool-pergola.jpg' ), 'category' => __( 'Offers', 'syncbooking' ), 'category_slug' => 'offers', 'group' => 'theme02_offers', 'excerpt' => __( 'Reserve in advance and access a dedicated early-booking rate for your stay at Masseria Le Cerase.', 'syncbooking' ), 'content' => sprintf( /* translators: %s: address of the contacts page. */ __( '<p>Planning ahead is the easiest way to secure the dates you prefer and enjoy a more convenient rate at Masseria Le Cerase.</p><p>The offer adapts to your dates, room type and length of stay. Ideal for summer holidays and special occasions.</p><h2>What the offer includes</h2><ul><li>Priority choice of dates.</li><li>Dedicated early-booking conditions.</li><li>Personal assistance before arrival.</li></ul><p><a href="%s">Contact us</a> for a tailored quote.</p>', 'syncbooking' ), esc_url( $contact_url ) ) ),
		array( 'slug' => 'seven-nights-six', 'title' => __( '7 Nights = 6', 'syncbooking' ), 'over' => __( 'Long stay', 'syncbooking' ), 'hero' => $img( 'courtyard.jpg' ), 'category' => __( 'Offers', 'syncbooking' ), 'category_slug' => 'offers', 'group' => 'theme02_offers', 'excerpt' => __( 'Stay a week in Puglia and enjoy one night on us in selected periods.', 'syncbooking' ), 'content' => __( '<p>A week lets you settle into the rhythm of the masseria: slow breakfasts, the pool, the sea, nearby towns and long evenings.</p><p>With the 7 Nights = 6 offer, longer stays become even more inviting.</p><h2>Why choose it</h2><ul><li>More time to enjoy the estate.</li><li>Enough days for sea, towns and rest.</li><li>Better value for weekly holidays.</li></ul>', 'syncbooking' ) ),
		array( 'slug' => 'spa-escape', 'title' => __( 'SPA Escape', 'syncbooking' ), 'over' => __( 'Wellness', 'syncbooking' ), 'hero' => $img( 'relax-lounge.png' ), 'category' => __( 'Offers', 'syncbooking' ), 'category_slug' => 'offers', 'group' => 'theme02_offers', 'excerpt' => __( 'A romantic stay for two with dedicated time in the wellness centre.', 'syncbooking' ), 'content' => __( '<p>The SPA Escape is designed for couples who want to add a moment of wellbeing to their stay at Masseria Le Cerase.</p><p>Between privacy, quiet and the warmth of the SPA, the masseria becomes a place to pause and recharge.</p><h2>Ideal for</h2><ul><li>Romantic weekends and anniversaries.</li><li>Short wellness breaks in Puglia.</li><li>Guests seeking privacy and calm.</li></ul>', 'syncbooking' ) ),
		array( 'slug' => 'spring-autumn', 'title' => __( 'Spring & Autumn', 'syncbooking' ), 'over' => __( 'Season', 'syncbooking' ), 'hero' => $img( 'masseria-night.jpg' ), 'category' => __( 'Offers', 'syncbooking' ), 'category_slug' => 'offers', 'group' => 'theme02_offers', 'excerpt' => __( 'Discover Puglia in the gentlest seasons, with dedicated rates and a slower pace.', 'syncbooking' ), 'content' => __( '<p>Spring and autumn are wonderful times to discover Puglia: soft light, quieter towns and a countryside rich with colour.</p><p>This offer is for those who love mild temperatures and an authentic, unhurried way to explore.</p><h2>What makes it special</h2><ul><li>Reduced rates in selected periods.</li><li>Great conditions for excursions.</li><li>A calmer Puglia, between sea and inland towns.</li></ul>', 'syncbooking' ) ),
		array( 'slug' => 'cooking-classes', 'title' => __( 'Cooking Classes in the heart of Puglia', 'syncbooking' ), 'over' => __( 'Taste', 'syncbooking' ), 'hero' => $img( 'apulian-breakfast.jpg' ), 'category' => __( 'Experiences', 'syncbooking' ), 'category_slug' => 'experiences', 'group' => 'theme02_experiences', 'excerpt' => __( 'An Apulian cooking class with local ingredients, family recipes and the pleasure of sharing.', 'syncbooking' ), 'content' => __( '<p>Live Puglia your way: a cooking class is one of the warmest ways to enter the local culture, among flour, oil, vegetables, herbs and stories.</p><p>Depending on the season, the experience can focus on fresh pasta, traditional focaccia, the local market or a full Apulian menu.</p><h2>What to expect</h2><ul><li>A relaxed, hands-on lesson.</li><li>Seasonal ingredients and traditional techniques.</li><li>A final tasting or shared lunch.</li></ul>', 'syncbooking' ) ),
		array( 'slug' => 'wine-tastings', 'title' => __( 'Wine Tastings', 'syncbooking' ), 'over' => __( 'Cellar', 'syncbooking' ), 'hero' => $img( 'apulian-table.jpg' ), 'category' => __( 'Experiences', 'syncbooking' ), 'category_slug' => 'experiences', 'group' => 'theme02_experiences', 'excerpt' => __( 'Discover local labels, native grapes and the generous character of Apulian wine.', 'syncbooking' ), 'content' => __( '<p>Puglia is a land of generous wines, sun-drenched vineyards and native grapes with a bold character.</p><p>A private tasting is the ideal way to discover this side of the region with calm, stories and pairings.</p><h2>Tailored to you</h2><ul><li>Reds, whites and rosés from selected producers.</li><li>Pairings with Apulian flavours.</li><li>For couples, families and small groups.</li></ul>', 'syncbooking' ) ),
		array( 'slug' => 'private-tours', 'title' => __( 'Private Tours', 'syncbooking' ), 'over' => __( 'Discover', 'syncbooking' ), 'hero' => $img( 'conversano-castle.jpg' ), 'category' => __( 'Experiences', 'syncbooking' ), 'category_slug' => 'experiences', 'group' => 'theme02_experiences', 'excerpt' => __( 'Tailor-made itineraries from Conversano to villages, landscapes and hidden corners of Puglia.', 'syncbooking' ), 'content' => __( '<p>From the flavours of the Apulian table to the wonders just beyond our walls, we can design moments to remember.</p><p>Private tours are ideal for those who want to discover Puglia with freedom, comfort and a route built around their interests.</p><h2>Possible itineraries</h2><ul><li>Conversano, Polignano a Mare and the Adriatic coast.</li><li>Alberobello, Locorotondo and the Itria Valley.</li><li>Bari old town, markets and cultural stops.</li></ul>', 'syncbooking' ) ),
		array( 'slug' => 'coast-beaches', 'title' => __( 'Coast & Beaches', 'syncbooking' ), 'over' => __( 'Sea', 'syncbooking' ), 'hero' => $img( 'aerial-pool.jpg' ), 'category' => __( 'Experiences', 'syncbooking' ), 'category_slug' => 'experiences', 'group' => 'theme02_experiences', 'excerpt' => __( 'Reach the Adriatic coast from Conversano and discover beaches, cliffs, sea caves and relaxed seaside days.', 'syncbooking' ), 'content' => __( '<p>The coast is one of the great pleasures of staying near Conversano. In a short drive you can reach cliffs, coves, beach clubs and panoramic terraces.</p><p>We can help you choose the right seaside experience: a quiet beach morning, a scenic stop in Polignano a Mare, a boat excursion or a long lunch by the water.</p><h2>Perfect for</h2><ul><li>Guests who want sea views and easy beach days.</li><li>Families looking for comfortable seaside options.</li><li>Couples planning a romantic coastal afternoon.</li></ul>', 'syncbooking' ) ),
	);
}

function syncbooking_tc_active_seed_articles() {
	$key = syncthemehosp_active_subtheme_key();
	if ( 'theme03' === $key ) {
		return syncbooking_tc_theme03_seed_articles();
	}
	if ( 'theme02' === $key ) {
		return syncbooking_tc_theme02_seed_articles();
	}
	return syncbooking_tc_theme01_seed_articles();
}

function syncbooking_tc_theme02_seed_article_translations() {
	$translations = syncbooking_tc_italian_seed_article_translations();
	foreach ( $translations as $slug => &$entry ) {
		foreach ( array( 'title', 'excerpt', 'content' ) as $field ) {
			if ( isset( $entry[ $field ] ) ) {
				$entry[ $field ] = str_replace( 'Villa Rosa Resort', 'Masseria Le Cerase', $entry[ $field ] );
			}
		}
	}
	unset( $entry );
	return $translations;
}

function syncbooking_tc_theme03_seed_article_translations() {
	return array(
		'conversano' => array( 'title' => 'Conversano, il cuore nobile della Puglia', 'excerpt' => 'Un centro storico elegante, fatto di pietra, palazzi nobiliari e piazze tranquille, a pochi minuti da Masseria Montefieno.', 'content' => '<p>Conversano e la scoperta piu vicina a Masseria Montefieno. Elegante, autentica e facile da vivere a piedi, custodisce il ritmo lento della Puglia interna.</p><p>Il castello normanno-svevo domina il centro storico, mentre chiese, monasteri e palazzi raccontano una storia stratificata.</p><h2>Cosa vedere</h2><p>Inizia dal castello e dalla cattedrale, poi lasciati guidare dalle stradine verso cortili nascosti, forni locali e aperitivi al tramonto.</p><h3>Perfetto per</h3><ul><li>Una passeggiata lenta dopo colazione.</li><li>Una cena a pochi minuti dalla masseria.</li><li>Chi cerca cultura e vita locale a portata di mano.</li></ul>' ),
		'polignano-a-mare' => array( 'title' => 'Polignano a Mare e le scogliere adriatiche', 'excerpt' => 'Balconi bianchi, grotte marine e scogliere spettacolari rendono Polignano una tappa essenziale vicino Montefieno.', 'content' => '<p>Polignano a Mare e una delle immagini piu iconiche della costa adriatica: case sospese sulle scogliere, vicoli chiari e terrazze aperte sul blu.</p><p>Attraversa il centro storico fino a Lama Monachile, la celebre spiaggia incastonata nella pietra.</p><h2>Come viverla</h2><p>Arriva al mattino per le strade piu tranquille, oppure nel tardo pomeriggio per la luce dorata e una cena vista mare.</p><h3>Perfetto per</h3><ul><li>Panorami e fotografie.</li><li>Una mezza giornata sulla costa.</li><li>Cene romantiche sul mare.</li></ul>' ),
		'castellana-grotte' => array( 'title' => 'Castellana Grotte, meraviglie nel sottosuolo', 'excerpt' => 'Uno dei sistemi di grotte piu spettacolari d\'Italia, a pochi minuti da Masseria Montefieno.', 'content' => '<p>Le Grotte di Castellana sono tra le meraviglie naturali piu straordinarie d\'Italia: una rete profonda di caverne, gallerie e formazioni cristalline scolpite in milioni di anni.</p><p>Le visite guidate conducono tra grandi sale fino alla celebre Grotta Bianca, dove le concrezioni di alabastro brillano sotto le luci.</p><h2>Buono a sapersi</h2><p>Le visite seguono orari fissi e la temperatura nel sottosuolo e fresca tutto l\'anno: porta una giacca leggera. E una mezza giornata facile e indimenticabile dalla masseria.</p><h3>Perfetto per</h3><ul><li>Famiglie e viaggiatori curiosi.</li><li>Un cambio di ritmo rispetto alla costa.</li><li>Un\'attivita piu fresca nelle giornate calde.</li></ul>' ),
		'alberobello-itria-valley' => array( 'title' => 'Alberobello e la Valle d\'Itria', 'excerpt' => 'Trulli, muretti a secco, ulivi e borghi bianchi: uno dei paesaggi piu riconoscibili della Puglia.', 'content' => '<p>La Valle d\'Itria e la Puglia dell\'immaginario: campagne morbide, ulivi antichi, borghi bianchi e il profilo inconfondibile dei trulli.</p><p>Alberobello e la tappa piu famosa, protetta dall\'UNESCO; intorno, Locorotondo, Cisternino e Martina Franca offrono un ritmo piu quieto.</p><h2>Una giornata tra i borghi</h2><p>Scegli un itinerario lento, con una tappa principale e una secondaria. Il piacere e nel fermarsi.</p><h3>Perfetto per</h3><ul><li>Architettura e strade di campagna.</li><li>Pranzi nei borghi bianchi.</li><li>Chi vuole vivere l\'esperienza dei trulli.</li></ul>' ),
	);
}

function syncbooking_tc_active_seed_article_translations() {
	$key = syncthemehosp_active_subtheme_key();
	if ( 'theme03' === $key ) {
		return syncbooking_tc_theme03_seed_article_translations();
	}
	if ( 'theme02' === $key ) {
		return syncbooking_tc_theme02_seed_article_translations();
	}
	return syncbooking_tc_italian_seed_article_translations();
}

function syncbooking_tc_italian_seed_article_translations() {
	return array(
		'conversano' => array( 'title' => 'Conversano, il cuore nobile della Puglia', 'excerpt' => 'Un centro storico elegante, fatto di pietra, palazzi nobiliari e piazze tranquille, a pochi passi da Villa Rosa Resort.', 'content' => '<p>Conversano e la prima scoperta fuori dai cancelli di Villa Rosa Resort. Elegante, autentica e facile da vivere a piedi, custodisce il ritmo della Puglia piu vera.</p><p>Il castello normanno-svevo domina il centro storico, mentre chiese, monasteri e palazzi raccontano una storia stratificata e accogliente.</p><h2>Cosa vedere</h2><p>Inizia dal castello e dalla cattedrale, poi lasciati guidare dalle stradine verso cortili nascosti, forni locali e aperitivi al tramonto.</p><h3>Perfetto per</h3><ul><li>Una passeggiata lenta dopo colazione.</li><li>Una cena senza prendere l auto.</li><li>Chi cerca cultura e vita locale a portata di mano.</li></ul>' ),
		'polignano-a-mare' => array( 'title' => 'Polignano a Mare e le scogliere adriatiche', 'excerpt' => 'Balconi bianchi, grotte marine e scogliere spettacolari rendono Polignano una tappa essenziale vicino Conversano.', 'content' => '<p>Polignano a Mare e una delle immagini piu iconiche della costa adriatica: case sospese sulle scogliere, vicoli chiari e terrazze aperte sul blu.</p><p>Visitala senza fretta, attraversando il centro storico fino a Lama Monachile, la celebre spiaggia incastonata nella pietra.</p><h2>Come viverla</h2><p>Arriva al mattino per le strade piu tranquille, oppure nel tardo pomeriggio per la luce dorata e una cena vista mare.</p><h3>Perfetto per</h3><ul><li>Panorami e fotografie.</li><li>Una mezza giornata sulla costa.</li><li>Cene romantiche e aperitivi sul mare.</li></ul>' ),
		'alberobello-itria-valley' => array( 'title' => 'Alberobello e la Valle d Itria', 'excerpt' => 'Trulli, muretti a secco, ulivi e borghi bianchi: uno dei paesaggi piu riconoscibili della Puglia.', 'content' => '<p>La Valle d Itria e la Puglia dell immaginario: campagne morbide, ulivi antichi, borghi bianchi e il profilo inconfondibile dei trulli.</p><p>Alberobello e la tappa piu famosa, protetta dall UNESCO; intorno, Locorotondo, Cisternino e Martina Franca offrono un ritmo piu quieto e altrettanto affascinante.</p><h2>Una giornata tra i borghi</h2><p>Scegli un itinerario lento, con una tappa principale e una secondaria. Il piacere e nel fermarsi, assaggiare e guardare il paesaggio.</p><h3>Perfetto per</h3><ul><li>Architettura e strade di campagna.</li><li>Pranzi nei borghi bianchi.</li><li>Chi vuole vivere l esperienza dei trulli.</li></ul>' ),
		'bari' => array( 'title' => 'Bari, tra citta vecchia e lungomare', 'excerpt' => 'Il capoluogo regionale unisce Bari Vecchia, vie dello shopping, chiese, teatri e un grande lungomare.', 'content' => '<p>Bari e il capoluogo vivace della Puglia e un bel contrasto con la quiete di Conversano. Bari Vecchia e un labirinto di vicoli, edicole votive e profumo di pasta fresca.</p><p>Oltre il centro antico, la citta si apre in strade eleganti, teatri storici e un lungomare tra i piu piacevoli del Sud.</p><h2>Da non perdere</h2><p>Visita la Basilica di San Nicola, attraversa Bari Vecchia e continua verso il quartiere Murat per shopping e caffe.</p><h3>Perfetto per</h3><ul><li>Una giornata di cultura e shopping.</li><li>Street food e mercati locali.</li><li>Arrivi o partenze dall aeroporto di Bari.</li></ul>' ),
		'book-early-save-more' => array( 'title' => 'Prenota prima, risparmia di piu', 'excerpt' => 'Prenota in anticipo e accedi a condizioni dedicate per il tuo soggiorno preferito.', 'content' => '<p>Organizzarsi in anticipo e il modo migliore per scegliere la soluzione piu adatta e ottenere condizioni piu convenienti.</p><p>L offerta e pensata per chi conosce gia il periodo di viaggio e vuole prenotare con serenita.</p><h2>Cosa include</h2><ul><li>Scelta prioritaria tra le disponibilita.</li><li>Condizioni dedicate early booking.</li><li>Assistenza personalizzata prima dell arrivo.</li></ul><p>Contattaci per disponibilita aggiornate e un preventivo su misura.</p>' ),
		'seven-nights-six' => array( 'title' => '7 notti = 6', 'excerpt' => 'Resta una settimana in Puglia e approfitta di una notte offerta in periodi selezionati.', 'content' => '<p>Una settimana permette di entrare davvero nel ritmo della Puglia: colazioni lente, piscina, mare, borghi e serate a Conversano.</p><p>Con l offerta 7 notti = 6, i soggiorni lunghi diventano ancora piu invitanti.</p><h2>Perche sceglierla</h2><ul><li>Piu tempo per vivere la struttura.</li><li>Giorni sufficienti per mare, borghi e relax.</li><li>Maggiore valore per le vacanze settimanali.</li></ul><p>L offerta dipende da date, disponibilita e condizioni di prenotazione.</p>' ),
		'spa-escape' => array( 'title' => 'Fuga SPA', 'excerpt' => 'Un soggiorno romantico per due con momenti dedicati al benessere.', 'content' => '<p>La Fuga SPA e pensata per coppie e ospiti che desiderano aggiungere un tempo di benessere al soggiorno.</p><p>Tra privacy, quiete e atmosfere rilassanti, la struttura diventa un luogo dove fermarsi e ricaricarsi.</p><h2>Ideale per</h2><ul><li>Weekend romantici e anniversari.</li><li>Brevi pause wellness in Puglia.</li><li>Chi cerca privacy, comfort e calma.</li></ul><p>Ogni proposta puo essere modellata sulle tue date e preferenze.</p>' ),
		'spring-autumn' => array( 'title' => 'Primavera e autunno', 'excerpt' => 'Scopri la Puglia nelle stagioni piu dolci, con tariffe dedicate e un ritmo piu lento.', 'content' => '<p>Primavera e autunno sono momenti splendidi per scoprire la Puglia: luce morbida, borghi piu tranquilli e campagna ricca di colori.</p><p>Questa offerta e pensata per chi ama temperature miti, vita locale autentica e un modo piu quieto di esplorare.</p><h2>Cosa la rende speciale</h2><ul><li>Tariffe ridotte in periodi selezionati.</li><li>Ottime condizioni per escursioni e attivita all aperto.</li><li>Una Puglia piu calma, tra mare e borghi interni.</li></ul><p>Contattaci e ti consiglieremo il periodo migliore.</p>' ),
		'cooking-classes' => array( 'title' => 'Cooking class nel cuore della Puglia', 'excerpt' => 'Una lezione di cucina pugliese con ingredienti locali, ricette di famiglia e piacere della condivisione.', 'content' => '<p>Vivi la Puglia a modo tuo: una cooking class e uno dei modi piu caldi per entrare nel territorio, tra farina, olio, verdure, erbe e racconti.</p><p>In base alla stagione, l esperienza puo concentrarsi su pasta fresca, focaccia tradizionale, mercato locale o un menu pugliese completo.</p><h2>Cosa aspettarsi</h2><ul><li>Una lezione rilassata e pratica.</li><li>Ingredienti stagionali e tecniche tradizionali.</li><li>Un momento finale di assaggio o pranzo condiviso.</li></ul><p>Ogni classe puo essere adattata a ospiti, tempi e preferenze.</p>' ),
		'wine-tastings' => array( 'title' => 'Degustazioni di vino', 'excerpt' => 'Scopri etichette locali, vitigni autoctoni e il carattere generoso del vino pugliese.', 'content' => '<p>La Puglia e terra di vini generosi, vigne al sole e vitigni autoctoni dal carattere deciso.</p><p>Una degustazione privata e il modo ideale per conoscere questo lato del territorio con calma, racconti e abbinamenti.</p><h2>Su misura per te</h2><ul><li>Vini rossi, bianchi e rosati di produttori selezionati.</li><li>Abbinamenti con sapori pugliesi.</li><li>Proposte per coppie, famiglie e piccoli gruppi.</li></ul><p>Raccontaci le tue date e le tue preferenze.</p>' ),
		'private-tours' => array( 'title' => 'Tour privati', 'excerpt' => 'Itinerari su misura da Conversano verso borghi, paesaggi e angoli nascosti della Puglia.', 'content' => '<p>Dai sapori della tavola pugliese alle meraviglie oltre i nostri cancelli, possiamo disegnare momenti da ricordare.</p><p>I tour privati sono ideali per chi vuole scoprire la Puglia con liberta, comfort e un percorso costruito sui propri interessi.</p><h2>Possibili itinerari</h2><ul><li>Conversano, Polignano a Mare e costa adriatica.</li><li>Alberobello, Locorotondo e Valle d Itria.</li><li>Bari vecchia, mercati e tappe culturali.</li></ul><p>Ogni tour puo essere adattato per durata, ritmo e tema.</p>' ),
		'coast-beaches' => array( 'title' => 'Costa e spiagge', 'excerpt' => 'Raggiungi la costa adriatica e scopri spiagge, scogliere, grotte marine e giornate di mare.', 'content' => '<p>La costa e uno dei grandi piaceri di un soggiorno a Conversano. In poco tempo puoi raggiungere scogliere, calette, lidi e borghi marinari.</p><p>Possiamo aiutarti a scegliere l esperienza giusta: mattina in spiaggia, tappa panoramica a Polignano, escursione in barca o pranzo sul mare.</p><h2>Perfetto per</h2><ul><li>Chi cerca mare e panorami.</li><li>Famiglie che vogliono opzioni comode.</li><li>Coppie che immaginano un pomeriggio romantico sulla costa.</li></ul><p>La spiaggia migliore dipende da stagione, meteo e dal tipo di giornata che desideri.</p>' ),
	);
}

function syncbooking_tc_seed_article_for_language( $article, $language ) {
	$language = sanitize_key( $language );
	if ( 'it' !== $language ) {
		return $article;
	}

	$translations = syncbooking_tc_active_seed_article_translations();
	$slug = isset( $article['slug'] ) ? sanitize_title( $article['slug'] ) : '';
	if ( isset( $translations[ $slug ] ) ) {
		$article = array_merge( $article, $translations[ $slug ] );
	}

	$category_map = array(
		'experiences'  => 'Esperienze',
		'surroundings' => 'Dintorni',
		'offers'       => 'Offerte',
	);
	if ( isset( $article['category_slug'], $category_map[ $article['category_slug'] ] ) ) {
		$article['category'] = $category_map[ $article['category_slug'] ];
	}

	return $article;
}

function syncbooking_tc_create_seed_posts() {
	if ( ! in_array( syncthemehosp_active_subtheme_key(), array( 'theme01', 'theme02', 'theme03' ), true ) ) {
		return;
	}

	$category_cache = array();

	foreach ( syncbooking_tc_enabled_languages() as $language ) {
	foreach ( syncbooking_tc_active_seed_articles() as $base_article ) {
		$article = syncbooking_tc_seed_article_for_language( $base_article, $language );
		$category_name = isset( $article['category'] ) ? $article['category'] : __( 'Articles', 'syncbooking' );
		$category_slug = isset( $article['category_slug'] ) ? sanitize_title( $article['category_slug'] ) : sanitize_title( $category_name );
		if ( $language !== syncbooking_tc_default_language() ) {
			$category_slug = $language . '-' . $category_slug;
		}

		if ( ! isset( $category_cache[ $category_slug ] ) ) {
			$term = term_exists( $category_slug, 'category' );
			if ( ! $term ) {
				$term = wp_insert_term( $category_name, 'category', array( 'slug' => $category_slug ) );
			}

			if ( is_wp_error( $term ) && isset( $term->error_data['term_exists'] ) ) {
				$category_cache[ $category_slug ] = (int) $term->error_data['term_exists'];
			} elseif ( is_array( $term ) && ! is_wp_error( $term ) ) {
				$category_cache[ $category_slug ] = (int) $term['term_id'];
			} elseif ( is_numeric( $term ) ) {
				$category_cache[ $category_slug ] = (int) $term;
			} else {
				$category_cache[ $category_slug ] = 0;
			}
		}

		$category_id = $category_cache[ $category_slug ];
		$post_slug = $language === syncbooking_tc_default_language() ? $article['slug'] : $language . '-' . $article['slug'];
		$post_id = syncbooking_tc_seed_post_id( $article['slug'], $language );
		if ( $post_id ) {
			// Only keep the slug in sync (e.g. after a language-prefix fix) -
			// this runs on every admin page load, so re-writing title/excerpt/
			// content here would silently wipe out any real edit made through
			// the normal editor as soon as an admin loaded any wp-admin page.
			if ( $post_slug !== get_post_field( 'post_name', $post_id ) ) {
				wp_update_post( array(
					'ID'        => $post_id,
					'post_name' => $post_slug,
				) );
			}
			update_post_meta( $post_id, '_syncthemehosp_seed_slug', $post_slug );
			update_post_meta( $post_id, '_syncthemehosp_seed_base_slug', $article['slug'] );
			update_post_meta( $post_id, '_syncthemehosp_language', $language );
			update_post_meta( $post_id, '_syncthemehosp_seed_article', isset( $article['group'] ) ? str_replace( 'theme01_', syncthemehosp_active_subtheme_key() . '_', $article['group'] ) : syncthemehosp_active_subtheme_key() . '_article' );
			update_post_meta( $post_id, '_syncthemehosp_article_hero', esc_url_raw( $article['hero'] ) );
			if ( $category_id ) {
				wp_set_post_terms( $post_id, array( $category_id ), 'category', false );
			}
			continue;
		}

		$post_id = wp_insert_post( array(
			'post_type'    => 'post',
			'post_status'  => 'publish',
			'post_title'   => $article['title'],
			'post_name'    => $post_slug,
			'post_excerpt' => $article['excerpt'],
			'post_content' => $article['content'],
		) );

		if ( $post_id && ! is_wp_error( $post_id ) ) {
			update_post_meta( $post_id, '_syncthemehosp_seed_slug', $post_slug );
			update_post_meta( $post_id, '_syncthemehosp_seed_base_slug', $article['slug'] );
			update_post_meta( $post_id, '_syncthemehosp_language', $language );
			update_post_meta( $post_id, '_syncthemehosp_seed_article', isset( $article['group'] ) ? str_replace( 'theme01_', syncthemehosp_active_subtheme_key() . '_', $article['group'] ) : syncthemehosp_active_subtheme_key() . '_article' );
			update_post_meta( $post_id, '_syncthemehosp_article_hero', esc_url_raw( $article['hero'] ) );
			if ( $category_id ) {
				wp_set_post_terms( $post_id, array( $category_id ), 'category', false );
			}
		}
	}
	}
}

/**
 * Detect an article's language + base slug from its own post_name, for
 * articles that were never run through the demo seeder (so they never got
 * _sbt_seed_base_slug/_sbt_language set). Mirrors the "en" (no prefix) /
 * "{lang}-" (other languages) slug convention used everywhere else.
 */
function syncbooking_tc_detect_article_language_and_base_slug( $post_id ) {
	$default_language = syncbooking_tc_default_language();
	$slug = get_post_field( 'post_name', $post_id );

	foreach ( syncbooking_tc_enabled_languages() as $language ) {
		if ( $language === $default_language ) {
			continue;
		}
		$prefix = $language . '-';
		if ( 0 === strpos( $slug, $prefix ) ) {
			return array( 'language' => $language, 'base_slug' => substr( $slug, strlen( $prefix ) ) );
		}
	}

	return array( 'language' => $default_language, 'base_slug' => $slug );
}

/**
 * "Languages" column on the Articles (post) list, showing every enabled
 * language for the article's translation group (matched via
 * _sbt_seed_base_slug): existing translations link to their editor, missing
 * ones link to post-new.php pre-flagged to join the same group on save.
 */
function syncbooking_tc_language_flag_emoji( $language ) {
	$flags = array(
		'en' => '🇬🇧',
		'it' => '🇮🇹',
		'fr' => '🇫🇷',
		'de' => '🇩🇪',
		'es' => '🇪🇸',
	);

	return isset( $flags[ $language ] ) ? $flags[ $language ] : strtoupper( $language );
}

/**
 * One column per enabled language (mirrors Polylang's own language_XX
 * columns), instead of a single combined column with every flag in it.
 */
function syncbooking_tc_post_language_columns( $columns ) {
	$new = array();
	foreach ( $columns as $key => $label ) {
		$new[ $key ] = $label;
		if ( 'title' === $key ) {
			foreach ( syncbooking_tc_enabled_languages() as $language ) {
				$new[ 'sbt_lang_' . $language ] = syncbooking_tc_language_flag_emoji( $language );
			}
		}
	}

	return $new;
}

function syncbooking_tc_render_post_language_columns( $column, $post_id ) {
	if ( 0 !== strpos( $column, 'sbt_lang_' ) ) {
		return;
	}
	$language = substr( $column, strlen( 'sbt_lang_' ) );

	$base_slug = get_post_meta( $post_id, '_syncthemehosp_seed_base_slug', true );
	if ( '' === $base_slug ) {
		$detected = syncbooking_tc_detect_article_language_and_base_slug( $post_id );
		$base_slug = $detected['base_slug'];
	}

	$siblings = get_posts( array(
		'post_type'      => 'post',
		'post_status'    => 'any',
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'meta_key'       => '_syncthemehosp_seed_base_slug',
		'meta_value'     => $base_slug,
	) );

	$target_id = 0;
	foreach ( $siblings as $sibling_id ) {
		if ( $language === get_post_meta( $sibling_id, '_syncthemehosp_language', true ) ) {
			$target_id = (int) $sibling_id;
			break;
		}
	}

	$flag = syncbooking_tc_language_flag_emoji( $language );
	$code = strtoupper( $language );

	if ( $target_id ) {
		printf(
			'<a class="sbt-post-lang-badge sbt-post-lang-exists" href="%s" title="%s">%s</a>',
			esc_url( (string) get_edit_post_link( $target_id, '' ) ),
			/* translators: 1: language code, for example IT. 2: post title. */
			esc_attr( sprintf( __( 'Edit (%1$s): %2$s', 'syncbooking' ), $code, get_the_title( $target_id ) ) ),
			esc_html( $flag )
		);
	} else {
		$create_url = add_query_arg(
			array(
				'post_type'                => 'post',
				'sbt_new_translation_base' => rawurlencode( $base_slug ),
				'sbt_new_translation_lang' => $language,
			),
			admin_url( 'post-new.php' )
		);
		printf(
			'<a class="sbt-post-lang-badge sbt-post-lang-missing" href="%s" title="%s">%s<span>+</span></a>',
			esc_url( $create_url ),
			/* translators: %s: language code, for example IT. */
			esc_attr( sprintf( __( 'Create %s translation', 'syncbooking' ), $code ) ),
			esc_html( $flag )
		);
	}
}

/**
 * Only the base-language (default language) article for each translation
 * group shows as its own row on the Articles list - its language-sibling
 * posts (which the Languages column already links to) would otherwise show
 * up as separate, detached rows for the same underlying article.
 */
function syncbooking_tc_hide_translated_articles_from_list( $query ) {
	if ( ! is_admin() || ! $query->is_main_query() ) {
		return;
	}

	global $pagenow;
	$post_type = $query->get( 'post_type' );
	$post_type = $post_type ? $post_type : 'post';
	if ( 'edit.php' !== $pagenow || 'post' !== $post_type ) {
		return;
	}

	$meta_query = (array) $query->get( 'meta_query' );
	$meta_query[] = array(
		'relation' => 'OR',
		array( 'key' => '_syncthemehosp_language', 'compare' => 'NOT EXISTS' ),
		array( 'key' => '_syncthemehosp_language', 'value' => syncbooking_tc_default_language() ),
	);
	$query->set( 'meta_query', $meta_query );
}

/**
 * Carry the "create translation for group X in language Y" intent from the
 * post-new.php link (sbt_render_post_language_column()) across to the
 * article's very first save, since there is no other reliable place to
 * attach it once the block editor takes over.
 */
function syncbooking_tc_capture_new_translation_context() {
	global $pagenow;
	if ( 'post-new.php' !== $pagenow ) {
		return;
	}
	if ( ! isset( $_GET['sbt_new_translation_base'], $_GET['sbt_new_translation_lang'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return;
	}

	$base_slug = sanitize_title( wp_unslash( $_GET['sbt_new_translation_base'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
	$language = sanitize_key( wp_unslash( $_GET['sbt_new_translation_lang'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
	if ( '' === $base_slug || ! in_array( $language, syncbooking_tc_enabled_languages(), true ) ) {
		return;
	}

	set_transient(
		'sbt_new_translation_' . get_current_user_id(),
		array( 'base_slug' => $base_slug, 'language' => $language ),
		15 * MINUTE_IN_SECONDS
	);
}

function syncbooking_tc_apply_new_translation_context( $post_id, $post ) {
	if ( 'post' !== $post->post_type || wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) ) {
		return;
	}

	if ( get_post_meta( $post_id, '_syncthemehosp_seed_base_slug', true ) ) {
		return;
	}

	$transient_key = 'sbt_new_translation_' . get_current_user_id();
	$context = get_transient( $transient_key );
	if ( ! is_array( $context ) || empty( $context['base_slug'] ) || empty( $context['language'] ) ) {
		return;
	}

	update_post_meta( $post_id, '_syncthemehosp_seed_base_slug', $context['base_slug'] );
	update_post_meta( $post_id, '_syncthemehosp_language', $context['language'] );
	delete_transient( $transient_key );
}

function syncbooking_tc_language_page_slug( $base_slug, $language ) {
	$base_slug = sanitize_title( $base_slug );
	$language = sanitize_key( $language );
	$post_name = syncbooking_tc_language_page_post_name( $base_slug, $language );

	if ( 'home' === $base_slug ) {
		return $post_name;
	}

	return $language === syncbooking_tc_default_language() ? $post_name : $language . '/' . $post_name;
}

function syncbooking_tc_disable_standard_page_editor( $use_block_editor, $post ) {
	if ( $post && syncbooking_tc_is_theme_page_post( $post->ID ) ) {
		return false;
	}

	return $use_block_editor;
}

/**
 * Demo content seed: the reference content a fresh install shows before the
 * site owner changes anything, shipped per subtheme in data_demo.php as flat
 * "path => value" maps per language. It sits UNDER the owner's own saved
 * changes - anything they edit still wins - and is simply absent for a
 * subtheme that has no seed file.
 */
function syncbooking_tc_demo_seed_overrides( $subtheme, $language ) {
	static $cache = array();
	$subtheme = sanitize_key( $subtheme );
	if ( ! isset( $cache[ $subtheme ] ) ) {
		$file = syncbooking_PLUGIN_DIR . 'php/theme-sync/demo/' . $subtheme . '.php';
		$seed = array();
		if ( file_exists( $file ) ) {
			try {
				$loaded = include $file;
				$seed = is_array( $loaded ) ? $loaded : array();
			} catch ( \Throwable $e ) {
				// A damaged seed file must never take the site down: the page
				// simply falls back to the theme's own content.
				$seed = array();
			}
		}
		$cache[ $subtheme ] = $seed;
	}
	$seed = $cache[ $subtheme ];
	if ( 'en' !== $language && isset( $seed[ $language ] ) && is_array( $seed[ $language ] ) ) {
		// Each language keeps strictly its own seed: filling gaps from the base
		// language would put English sentences on an Italian page, where the
		// translated defaults belong.
		return $seed[ $language ];
	}

	// English, and a language with no seed of its own (a newly enabled one),
	// start from the theme's own seed. 'en' keeps an older theme happy too.
	return function_exists( 'syncthemehosp_demo_seed_overrides' ) ? (array) syncthemehosp_demo_seed_overrides( $subtheme, 'en' ) : array();
}

function syncbooking_tc_active_overrides( $language = '' ) {
	$options = syncthemehosp_get_options();
	$key = syncthemehosp_active_subtheme_key();
	$overrides = isset( $options['overrides'] ) && is_array( $options['overrides'] ) ? $options['overrides'] : array();
	$subtheme_overrides = isset( $overrides[ $key ] ) && is_array( $overrides[ $key ] ) ? $overrides[ $key ] : array();
	$language = '' === $language ? syncbooking_tc_current_content_language() : sanitize_key( $language );
	$legacy = array_filter( $subtheme_overrides, 'is_string' );
	$language_overrides = isset( $subtheme_overrides['_languages'][ $language ] ) && is_array( $subtheme_overrides['_languages'][ $language ] ) ? $subtheme_overrides['_languages'][ $language ] : array();

	// Contacts, social profiles, logos and the hero video are shared: take them
	// from whichever language has them saved (the editing language first, then
	// the base language, then any other) so every language shows the same
	// real values. Anything explicitly set for THIS language still wins.
	$shared = array();
	$all_languages = isset( $subtheme_overrides['_languages'] ) && is_array( $subtheme_overrides['_languages'] ) ? $subtheme_overrides['_languages'] : array();
	$lookup_order = array_unique( array_merge( array( $language, 'en' ), array_keys( $all_languages ) ) );
	foreach ( syncthemehosp_language_independent_override_keys() as $shared_key ) {
		foreach ( $lookup_order as $lookup ) {
			if ( isset( $all_languages[ $lookup ][ $shared_key ] ) && '' !== $all_languages[ $lookup ][ $shared_key ] ) {
				$shared[ $shared_key ] = $all_languages[ $lookup ][ $shared_key ];
				break;
			}
		}
	}

	$seed = syncbooking_tc_demo_seed_overrides( $key, $language );

	return array_merge( $seed, $legacy, $shared, $language_overrides );
}

function syncbooking_tc_apply_ui_language_pack( $lang, &$TEXT, &$NAV ) {
	$text_packs = array(
		'fr' => array(
			'home' => 'Accueil',
			'houses' => 'Chambres',
			'accommodation' => 'Hebergement',
			'view_house' => 'Voir la chambre',
			'discover' => 'Decouvrir',
			'discover_villa' => 'Decouvrir la Villa',
			'discover_spa' => 'Decouvrir le SPA',
			'explore_experiences' => 'Explorer les experiences',
			'show_all_photos' => 'Voir toutes les photos',
			'request_availability' => 'Demander disponibilite',
			'price_condition' => 'Tarifs et conditions',
			'contact_us' => 'Contactez-nous',
			'contacts' => 'Contact',
			'stay_in_touch' => 'Restons en contact',
			'privacy_policy' => 'Politique de confidentialite',
			'all_rights_reserved' => 'Tous droits reserves',
			'address' => 'Adresse',
			'phone' => 'Telephone',
			'email' => 'Email',
			'open_maps' => 'Ouvrir dans Google Maps ->',
			'chat_whatsapp' => 'Ecrire sur WhatsApp',
			'form_name' => 'Nom',
			'form_email' => 'Email',
			'form_phone' => 'Telephone',
			'form_message' => 'Message',
			'form_name_placeholder' => 'Votre nom',
			'form_email_placeholder' => 'vous@example.com',
			'form_phone_placeholder' => '+39 ...',
			'form_message_placeholder' => 'Indiquez dates, voyageurs et type de sejour...',
			'form_send' => 'Envoyer le message',
			'form_result' => 'Merci, votre demande a ete envoyee. Nous vous contacterons bientot.',
		),
		'de' => array(
			'home' => 'Startseite',
			'houses' => 'Zimmer',
			'accommodation' => 'Unterkunft',
			'view_house' => 'Zimmer ansehen',
			'discover' => 'Entdecken',
			'discover_villa' => 'Die Villa entdecken',
			'discover_spa' => 'Das SPA entdecken',
			'explore_experiences' => 'Erlebnisse entdecken',
			'show_all_photos' => 'Alle Fotos anzeigen',
			'request_availability' => 'Verfugbarkeit anfragen',
			'price_condition' => 'Preise und Konditionen',
			'contact_us' => 'Kontaktieren Sie uns',
			'contacts' => 'Kontakt',
			'stay_in_touch' => 'In Kontakt bleiben',
			'privacy_policy' => 'Datenschutzerklarung',
			'all_rights_reserved' => 'Alle Rechte vorbehalten',
			'address' => 'Adresse',
			'phone' => 'Telefon',
			'email' => 'E-Mail',
			'open_maps' => 'In Google Maps offnen ->',
			'chat_whatsapp' => 'Auf WhatsApp schreiben',
			'form_name' => 'Name',
			'form_email' => 'E-Mail',
			'form_phone' => 'Telefon',
			'form_message' => 'Nachricht',
			'form_name_placeholder' => 'Ihr Name',
			'form_email_placeholder' => 'sie@example.com',
			'form_phone_placeholder' => '+39 ...',
			'form_message_placeholder' => 'Nennen Sie Daten, Gaste und Art des Aufenthalts...',
			'form_send' => 'Nachricht senden',
			'form_result' => 'Danke, Ihre Anfrage wurde gesendet. Wir melden uns in Kurze.',
		),
		'es' => array(
			'home' => 'Inicio',
			'houses' => 'Habitaciones',
			'accommodation' => 'Alojamiento',
			'view_house' => 'Ver la habitacion',
			'discover' => 'Descubrir',
			'discover_villa' => 'Descubrir la Villa',
			'discover_spa' => 'Descubrir el SPA',
			'explore_experiences' => 'Explorar las experiencias',
			'show_all_photos' => 'Ver todas las fotos',
			'request_availability' => 'Solicitar disponibilidad',
			'price_condition' => 'Precios y condiciones',
			'contact_us' => 'Contactanos',
			'contacts' => 'Contacto',
			'stay_in_touch' => 'Mantente en contacto',
			'privacy_policy' => 'Politica de privacidad',
			'all_rights_reserved' => 'Todos los derechos reservados',
			'address' => 'Direccion',
			'phone' => 'Telefono',
			'email' => 'Email',
			'open_maps' => 'Abrir en Google Maps ->',
			'chat_whatsapp' => 'Escribenos por WhatsApp',
			'form_name' => 'Nombre',
			'form_email' => 'Email',
			'form_phone' => 'Telefono',
			'form_message' => 'Mensaje',
			'form_name_placeholder' => 'Tu nombre',
			'form_email_placeholder' => 'tu@example.com',
			'form_phone_placeholder' => '+39 ...',
			'form_message_placeholder' => 'Cuentanos fechas, huespedes y tipo de estancia...',
			'form_send' => 'Enviar mensaje',
			'form_result' => 'Gracias, tu solicitud ha sido enviada. Te contactaremos pronto.',
		),
	);

	$label_packs = array(
		'fr' => array(
			'home' => 'Accueil', 'villa' => 'Villa', 'houses' => 'Hebergement', 'house' => 'Hebergement',
			'rooms' => 'Hebergement', 'hospitality' => 'Hebergement', 'spa' => 'SPA & Bien-etre', 'discover' => 'Decouvrir',
			'experiences' => 'Experiences', 'weddings' => 'Mariages', 'surroundings' => 'Alentours', 'pool' => 'Piscine',
			'farm' => 'Ferme', 'offers' => 'Offres', 'contacts' => 'Contact',
		),
		'de' => array(
			'home' => 'Startseite', 'villa' => 'Villa', 'houses' => 'Unterkunft', 'house' => 'Unterkunft',
			'rooms' => 'Unterkunft', 'hospitality' => 'Unterkunft', 'spa' => 'SPA & Wellness', 'discover' => 'Entdecken',
			'experiences' => 'Erlebnisse', 'weddings' => 'Hochzeiten', 'surroundings' => 'Umgebung', 'pool' => 'Pool',
			'farm' => 'Bauernhof', 'offers' => 'Angebote', 'contacts' => 'Kontakt',
		),
		'es' => array(
			'home' => 'Inicio', 'villa' => 'Villa', 'houses' => 'Alojamiento', 'house' => 'Alojamiento',
			'rooms' => 'Alojamiento', 'hospitality' => 'Alojamiento', 'spa' => 'SPA & Bienestar', 'discover' => 'Descubrir',
			'experiences' => 'Experiencias', 'weddings' => 'Bodas', 'surroundings' => 'Alrededores', 'pool' => 'Piscina',
			'farm' => 'Granja', 'offers' => 'Ofertas', 'contacts' => 'Contacto',
		),
	);

	if ( isset( $text_packs[ $lang ] ) ) {
		$TEXT = array_replace_recursive( $TEXT, $text_packs[ $lang ] );
	}

	if ( isset( $label_packs[ $lang ] ) ) {
		$labels = $label_packs[ $lang ];
		foreach ( $NAV as &$item ) {
			if ( ! empty( $item['key'] ) && isset( $labels[ $item['key'] ] ) ) {
				$item['label'] = $labels[ $item['key'] ];
			}
			if ( ! empty( $item['sub'] ) && is_array( $item['sub'] ) ) {
				foreach ( $item['sub'] as &$sub_item ) {
					if ( ! empty( $sub_item['key'] ) && isset( $labels[ $sub_item['key'] ] ) ) {
						$sub_item['label'] = $labels[ $sub_item['key'] ];
					}
				}
				unset( $sub_item );
			}
		}
		unset( $item );
	}
}

function syncbooking_tc_apply_default_language_pack( &$SITE, &$NAV, &$C, &$TEXT ) {
	$sbt_lang = syncbooking_tc_current_content_language();
	if ( in_array( $sbt_lang, array( 'fr', 'de', 'es' ), true ) ) {
		syncbooking_tc_apply_ui_language_pack( $sbt_lang, $TEXT, $NAV );
		return;
	}
	if ( 'it' !== $sbt_lang ) {
		return;
	}

	$text_it = array(
		'home' => 'Home',
		'houses' => 'Camere',
		'accommodation' => 'Alloggi',
		'view_house' => 'Vedi camera',
		'discover' => 'Scopri',
		'discover_villa' => 'Scopri la Villa',
		'discover_spa' => 'Scopri la SPA',
		'explore_experiences' => 'Esplora le esperienze',
		'show_all_photos' => 'Mostra tutte le foto',
		'request_availability' => 'Richiedi disponibilita',
		'price_condition' => 'Prezzi e condizioni',
		'contact_us' => 'Contattaci',
		'contacts' => 'Contatti',
		'stay_in_touch' => 'Resta in contatto',
		'privacy_policy' => 'Privacy Policy',
		'all_rights_reserved' => 'Tutti i diritti riservati',
		'address' => 'Indirizzo',
		'phone' => 'Telefono',
		'email' => 'Email',
		'open_maps' => 'Apri in Google Maps ->',
		'chat_whatsapp' => 'Scrivici su WhatsApp',
		'form_name' => 'Nome',
		'form_email' => 'Email',
		'form_phone' => 'Telefono',
		'form_message' => 'Messaggio',
		'form_name_placeholder' => 'Il tuo nome',
		'form_email_placeholder' => 'tu@example.com',
		'form_phone_placeholder' => '+39 ...',
		'form_message_placeholder' => 'Raccontaci date, ospiti e tipo di soggiorno...',
		'form_send' => 'Invia messaggio',
		'form_result' => 'Grazie, la richiesta e stata inviata. Ti contatteremo a breve.',
	);
	$TEXT = array_replace_recursive( $TEXT, $text_it );

	$labels = array(
		'home' => 'Home',
		'villa' => 'Villa',
		'houses' => 'Alloggi',
		'house' => 'Alloggi',
		'rooms' => 'Alloggi',
		'hospitality' => 'Alloggi',
		'spa' => 'SPA & Wellness',
		'discover' => 'Scopri',
		'experiences' => 'Esperienze',
		'weddings' => 'Matrimoni',
		'surroundings' => 'Dintorni',
		'pool' => 'Piscina',
		'farm' => 'Fattoria',
		'offers' => 'Offerte',
		'contacts' => 'Contatti',
	);
	foreach ( $NAV as &$item ) {
		if ( ! empty( $item['key'] ) && isset( $labels[ $item['key'] ] ) ) {
			$item['label'] = $labels[ $item['key'] ];
		}
		if ( ! empty( $item['sub'] ) && is_array( $item['sub'] ) ) {
			foreach ( $item['sub'] as &$sub_item ) {
				if ( ! empty( $sub_item['key'] ) && isset( $labels[ $sub_item['key'] ] ) ) {
					$sub_item['label'] = $labels[ $sub_item['key'] ];
				}
			}
			unset( $sub_item );
		}
	}
	unset( $item );

	$theme01 = array(
		'house2' => array(
			'listing_specs' => array(
				array( 'Superficie media', '30-40 m2' ),
				array( 'Capienza massima', '2 adulti + 1 culla' ),
				array( 'Letto', 'King-size' ),
			),
		),
		'house3' => array(
			'listing_specs' => array(
				array( 'Superficie media', '40-50 m2' ),
				array( 'Capienza massima', '3 adulti + 1 culla' ),
				array( 'Letti', 'King-size + divano letto' ),
			),
		),
		'house4' => array(
			'listing_specs' => array(
				array( 'Superficie media', '50-60 m2' ),
				array( 'Capienza massima', '4 adulti + 1 culla' ),
				array( 'Letti', 'King-size + divano letto doppio' ),
			),
		),
		'home' => array(
			'title' => 'Villa Rosa Resort - Una villa in Puglia',
			'hero_over' => 'Villa Rosa Resort & SPA - Conversano',
			'hero_h1' => 'La tua casa nel<br/>cuore della Puglia',
			'hero_sub' => 'Un oasi di benessere in un parco secolare, a pochi passi dal Castello normanno-svevo.',
			'scroll_label' => 'Scorri',
			'welcome_over' => 'Benvenuti',
			'welcome_h2' => 'Una villa eclettica anni Trenta,<br/>rinata come retreat',
			'welcome_p1' => 'Villa Rosa e la tua oasi di benessere. Immersa in un grande parco con alberi secolari, a pochi passi dal Castello normanno-svevo di Conversano, accoglie residenze eleganti e una storica villa eclettica degli anni Trenta.',
			'welcome_p2' => 'Ogni dettaglio e pensato per il comfort: privacy degli alloggi, cucina attrezzata, pergola esterna, piscina, palestra e una SPA elegante.',
			'welcome_stamp' => 'Dal<br/>1930',
			'gallery_over' => 'Uno sguardo dentro',
			'gallery_h2' => 'Spazi che raccontano una storia',
			'entire_over' => 'Uso esclusivo',
			'entire_h2' => 'Prenota<br/>tutta la villa',
			'entire_p' => 'Un unica prenotazione, l intera proprieta: alloggi, parco secolare, piscina e pergole riservati solo a te e ai tuoi ospiti.',
			'entire_btn' => 'Scopri tutta la villa',
			'entire_specs' => array( array( 'Ospiti', 'Fino a 10' ), array( 'Uso', 'Intera proprieta, esclusivo' ) ),
			'houses_over' => 'Le camere',
			'houses_h2' => 'Il tuo rifugio privato',
			'houses_p' => 'La nuova idea di lusso in vacanza e avere piu liberta: spazi riservati, design raffinato e ogni comfort per vivere la Puglia con calma.',
			'services_over' => 'Comfort & cura',
			'services_h2' => 'Servizi',
			'services' => array(
				array( 'Piscina', 'Goditi la piscina nel giardino verde, perfetta per rilassarti e prendere il sole.' ),
				array( 'Parco', 'Un oasi di tranquillita, ideale per passeggiate e momenti di relax all aperto.' ),
				array( 'SPA', 'Bagno turco, vasca idromassaggio, sauna e sala massaggi per un esperienza di benessere unica.' ),
				array( 'Wi-Fi', 'Per restare, se vuoi, sempre raggiungibile in tutta la proprieta.' ),
				array( 'Cucina attrezzata', 'Ogni casa ha una cucina completa per preparare i pasti in totale autonomia.' ),
				array( 'BBQ', 'La nostra area BBQ nel parco: l esperienza della grigliata all aperto con stile.' ),
				array( 'Noleggio auto', 'Un servizio di noleggio auto per goderti ogni angolo della Puglia in autonomia.' ),
				array( 'Palestra', 'Per mantenerti perfettamente in forma anche in vacanza.' ),
			),
			'band_over' => 'Il modo pugliese di vivere',
			'band_h2' => 'Giornate lente, tavole lunghe<br/>e profumo di mare',
			'band_p' => 'Dai vicoli bianchi di Conversano ai trulli della Valle d Itria e alla costa turchese: la Puglia inizia dalla tua porta.',
			'spa_teaser_h3' => 'SPA & Wellness',
			'spa_teaser_p' => 'Risveglia mente e corpo. Il nostro centro wellness offre idromassaggio, bagno turco, sauna, docce emozionali, area relax, palestra e massaggi.',
			'experience_teaser_h3' => 'Esperienze pugliesi',
			'experience_teaser_p' => 'Costruiamo esperienze su misura: cooking class, degustazioni, tour privati e meraviglie del territorio.',
			'house_cta_over' => 'Il tuo rifugio ti aspetta',
			'house_cta_h2' => 'Scegli la tua camera<br/>a Villa Rosa',
			'house_cta_btn' => 'Esplora gli alloggi',
		),
		'villa' => array(
			'title' => 'Villa - Villa Rosa Resort',
			'over' => 'Villa Rosa Resort & SPA',
			'h1' => 'La Villa',
			'intro_over' => 'Il lusso di sentirsi a casa',
			'intro_h2' => 'In vacanza,<br/>come a casa',
			'intro_p' => array(
				'Privacy, riservatezza, serenita e comfort a cinque stelle. Il nuovo lusso in vacanza e darsi piu liberta: avere un intera casa a disposizione, per un soggiorno totalmente rilassante.',
				'Nel cuore della Puglia piu bella, nell antico centro di Conversano, nel parco di una villa storica, avere una casa a disposizione e la soluzione ideale per chi cerca un soggiorno appartato, indipendente ed esclusivo.',
				'Cura del dettaglio, design raffinato, un mix di moderno e antico, a due passi da monumenti e negozi: le case di Villa Rosa, con pergole esterne private, offrono anche i comfort tipici di un resort.',
			),
			'am_over' => 'Benessere, comfort e indipendenza',
			'am_h2' => 'Ogni dettaglio pensato per te',
			'am_p' => 'Una vasta gamma di servizi per il tuo comfort e relax, pensati per garantire la massima comodita e un esperienza unica.',
			'amenities' => array(
				array( 'spa', 'SPA e Wellness', 'Rilassati nella nostra SPA con bagno turco, sauna e sala massaggi per un esperienza di benessere unica.' ),
				array( 'pool', 'Piscina esterna', 'Goditi la piscina nel giardino, perfetta per rilassarti e prendere il sole.' ),
				array( 'park', 'Parco e Giardino', 'Un oasi di tranquillita, ideale per passeggiate e momenti di relax all aria aperta.' ),
				array( 'gym', 'Palestra', 'Una palestra attrezzata per mantenerti in forma anche in vacanza.' ),
				array( 'wifi', 'Wi-Fi gratuito', 'Connessione gratuita in tutti gli appartamenti e nelle aree comuni.' ),
				array( 'kitchen', 'Cucina attrezzata', 'Ogni appartamento ha una cucina completa per preparare i pasti in totale autonomia.' ),
			),
			'cta_over' => 'Il tuo rifugio privato ti aspetta',
			'cta_h2' => 'Scegli la tua casa a Villa Rosa',
			'cta_btn' => 'Esplora le case',
		),
		'houses' => array(
			'title' => 'Camere - Villa Rosa Resort',
			'over' => 'Villa Rosa Resort',
			'h1' => 'Camere',
			'intro_over' => 'Il tuo rifugio privato in Puglia',
			'intro_h2' => 'Spazi riservati,<br/>tutti per te',
			'intro_p' => 'Comfort, design raffinato e liberta: scegli l alloggio piu adatto al tuo soggiorno e vivi Villa Rosa con il ritmo che preferisci.',
			'gallery_over' => 'Uno sguardo dentro',
			'gallery_h2' => 'Camere e spazi',
			'gallery_p' => 'Camere, living, cucine e bagni: un assaggio degli interni che rendono ogni alloggio una casa privata.',
			'cta_over' => 'Tariffe e prenotazioni',
			'cta_h2' => 'Prezzi e condizioni',
			'cta_p' => 'Tariffe trasparenti, condizioni chiare e una calda accoglienza.',
			'cta_btn' => 'Vedi prezzi e condizioni',
		),
		'entire' => array(
			'title' => 'Tutta la Villa - Villa Rosa Resort',
			'over' => 'Uso esclusivo',
			'h1' => 'Tutta la Villa',
			'intro_over' => 'Tutta la proprieta, solo per te',
			'intro_h2' => 'Prenota<br/>Villa Rosa in esclusiva',
			'intro_p' => 'Alloggi, parco, piscina, pergole e aree comuni riservati a un unico gruppo, per vivere la liberta di una casa privata con l anima di una villa storica.',
			'specs' => array(
				array( 'Uso', 'Intera proprieta' ),
				array( 'Spazi', 'Case, piscina, parco e SPA' ),
				array( 'Stile', 'Rifugio in villa privata' ),
			),
			'book_btn' => 'Prenota tutta la villa',
			'gallery_over' => 'Uno sguardo dentro',
			'gallery_h2' => 'Spazi riservati a te',
			'gallery_p' => 'Ogni angolo della tenuta e tuo: i giardini, la piscina, i salotti all aperto e le pergole dove le giornate iniziano con la colazione e finiscono con la cena sotto le stelle.',
			'cta_over' => 'Quando vuoi tu',
			'cta_h2' => 'Richiedi disponibilita per tutta la villa',
			'cta_p' => 'Tariffe trasparenti, condizioni flessibili e una calda accoglienza per te e i tuoi ospiti.',
			'cta_btn' => 'Richiedi disponibilita',
		),
		'price' => array(
			'title' => 'Prezzi e condizioni - Villa Rosa Resort',
			'over' => 'Tariffe e termini',
			'h1' => 'Prezzi e condizioni',
			'intro_over' => 'Pianifica con chiarezza',
			'intro_h2' => 'Tariffe, check-in<br/>e condizioni',
			'intro_p' => 'Le tariffe variano in base a stagione, durata e tipologia di prenotazione. Contattaci per una proposta aggiornata.',
			'book_over' => 'Disponibilita in tempo reale',
			'book_h3' => 'Controlla le date e prenota online',
			'book_p' => 'Seleziona la tua casa, vedi i prezzi in tempo reale per le tue date e completa la prenotazione tramite il nostro sistema sicuro.',
			'book_btn' => 'Prenota il soggiorno',
			'book_note' => 'Miglior tariffa garantita prenotando diretto.',
			'cond_over' => 'Buono a sapersi',
			'cond_h2' => 'Condizioni',
			'conditions' => array(
				array( 'Check-in', 'Dalle 15:00. Arrivi in tardo orario su richiesta.' ),
				array( 'Check-out', 'Entro le 10:30 del giorno di partenza.' ),
				array( 'Soggiorno minimo', '2 notti; piu lungo in alta stagione e in periodi speciali.' ),
				array( 'Incluso', 'Pulizia finale, biancheria e asciugamani, Wi-Fi, SPA, piscina e accesso al parco.' ),
				array( 'Tassa di soggiorno', 'Applicata per persona/notte come richiesto dal Comune di Conversano.' ),
				array( 'Animali', 'Benvenuti su richiesta: segnalalo in anticipo.' ),
			),
			'cta_over' => 'Su misura per le tue date',
			'cta_h2' => 'Richiedi il tuo preventivo personalizzato',
			'cta_btn' => 'Contattaci',
		),
		'spa' => array(
			'title' => 'SPA & Wellness - Villa Rosa Resort',
			'over' => 'Villa Rosa Resort & SPA',
			'h1' => 'SPA & Wellness',
			'intro_over' => 'Risveglia corpo e mente',
			'intro_h2' => 'Un santuario<br/>di benessere',
			'intro_p' => array(
				'Dedica del tempo a te stesso nel nostro centro benessere, uno spazio intimo pensato per un relax profondo. Lascia che il calore del bagno turco, della sauna finlandese e l abbraccio dell idromassaggio sciolgano la giornata.',
				'Dalle docce emozionali alla quieta area relax, ogni elemento e pensato per ritrovare l equilibrio e farti sentire rigenerato: il complemento perfetto alla tua fuga in Puglia.',
			),
			'feat_rows' => array(
				array( 'label' => 'Acqua e calore', 'h3' => 'Idromassaggio e Bagno turco', 'p' => 'Abbandonati ai getti caldi della piscina idromassaggio e al vapore avvolgente del bagno turco: un rituale di relax senza tempo.' ),
				array( 'label' => 'Corpo e anima', 'h3' => 'Sauna, massaggi e Yoga', 'p' => 'Sauna finlandese, doccia emozionale, una serena area relax, massaggi esperti e un programma Yoga dedicato per ritrovare te stesso.' ),
			),
			'am_over' => 'L esperienza wellness',
			'am_h2' => 'Tutto per il tuo relax',
			'amenities' => array(
				array( 'spa', 'Bagno turco', 'Vapore avvolgente per purificare corpo e mente.' ),
				array( 'spa', 'Sauna finlandese', 'Calore secco per sciogliere le tensioni e ritrovare energia.' ),
				array( 'pool', 'Idromassaggio', 'Getti caldi e massaggianti per un relax totale.' ),
				array( 'wifi', 'Doccia emozionale', 'Luce, profumo e acqua per un risveglio multisensoriale.' ),
				array( 'park', 'Area relax', 'Uno spazio tranquillo per riposare tra un trattamento e l altro.' ),
				array( 'gym', 'Palestra e Yoga', 'Uno spazio fitness e un programma Yoga dedicato.' ),
			),
			'cta_over' => 'Prenota il tuo momento',
			'cta_h2' => 'Prenota la tua esperienza benessere',
			'cta_btn' => 'Contattaci',
		),
		'experiences' => array(
			'title' => 'Esperienze - Villa Rosa Resort',
			'over' => 'Villa Rosa Resort & SPA',
			'h1' => 'Esperienze',
			'intro_over' => 'Su misura per te',
			'intro_h2' => 'Vivi la Puglia,<br/>a modo tuo',
			'intro_p' => 'Creiamo esperienze personalizzate per ogni ospite: sapori, tour, mare e momenti da ricordare.',
			'cards' => array(
				array( 'over' => 'Gusto', 'h3' => 'Corsi di Cucina' ),
				array( 'over' => 'Cantina', 'h3' => 'Degustazioni di Vino' ),
				array( 'over' => 'Scopri', 'h3' => 'Tour Privati' ),
				array( 'over' => 'Mare', 'h3' => 'Costa e Spiagge' ),
			),
			'wellness_over' => 'Corpo e anima',
			'wellness_h2' => 'Wellness e SPA',
			'wellness_p' => 'Sotto antiche volte, il nostro centro benessere e un mondo a parte: sauna, bagno turco, docce emozionali, piscina idromassaggio e area relax a lume di candela, oltre a una palestra attrezzata.',
			'band_over' => 'Lento e autentico',
			'band_h2' => 'L arte di vivere,<br/>alla pugliese',
			'band_p' => 'Lunghi pranzi sotto la pergola, pietra calda di sole e la generosa accoglienza del Sud: questo e il ritmo di un soggiorno a Villa Rosa.',
			'cta_over' => 'Progetta le tue giornate',
			'cta_h2' => 'Pianifica le tue esperienze',
			'cta_btn' => 'Contattaci',
		),
		'surroundings' => array(
			'title' => 'Dintorni - Villa Rosa Resort',
			'over' => 'Conversano e oltre',
			'h1' => 'Dintorni',
			'intro_over' => 'Nel cuore della Puglia',
			'intro_h2' => 'Luoghi da scoprire<br/>giorno dopo giorno',
			'intro_p' => 'Conversano, Polignano, la Valle d Itria, Alberobello e Bari sono tutti a portata di mano.',
			'cards' => array(
				array( 'over' => '2 min a piedi', 'h3' => 'Conversano' ),
				array( 'over' => '25 min', 'h3' => 'Polignano a Mare' ),
				array( 'over' => '35 min', 'h3' => 'Alberobello e Valle d Itria' ),
				array( 'over' => '40 min', 'h3' => 'Bari' ),
			),
			'cta_over' => 'Lasciati guidare',
			'cta_h2' => 'Scopri la Puglia con noi',
			'cta_btn' => 'Le nostre esperienze',
		),
		'offers' => array(
			'title' => 'Offerte - Villa Rosa Resort',
			'over' => 'Offerte',
			'h1' => 'Offerte',
			'intro_over' => 'Proposte speciali',
			'intro_h2' => 'Soggiorni pensati<br/>per ogni stagione',
			'intro_p' => 'Scopri promozioni, formule long stay e proposte wellness in periodi selezionati.',
			'cards' => array(
				array( 'badge' => 'Prenota prima', 'h3' => 'Prenota Prima, Risparmia', 'p' => 'Prenota con largo anticipo e approfitta di una tariffa speciale sulla tua casa preferita.' ),
				array( 'badge' => 'Soggiorno lungo', 'h3' => '7 Notti = 6', 'p' => 'Soggiorna una settimana e paghi sei notti: il modo perfetto per rilassarti in Puglia.' ),
				array( 'badge' => 'Benessere', 'h3' => 'Fuga SPA', 'p' => 'Un soggiorno romantico per due con una dedicata esperienza benessere nella nostra SPA.' ),
				array( 'badge' => 'Stagione', 'h3' => 'Primavera e Autunno', 'p' => 'Scopri la Puglia nelle stagioni piu dolci con tariffe ridotte di bassa stagione.' ),
			),
			'cta_over' => 'Su misura per te',
			'cta_h2' => 'Chiedi la tua migliore tariffa',
			'cta_btn' => 'Contattaci',
		),
		'contacts' => array(
			'title' => 'Contatti - Villa Rosa Resort',
			'over' => 'Siamo qui per te',
			'h1' => 'Contatti',
			'intro_over' => 'Scrivici',
			'intro_h2' => 'Pianifica il tuo soggiorno',
			'intro_p' => 'Per disponibilita, preventivi o richieste speciali, il nostro team sara felice di aiutarti.',
		),
	);

	$theme02 = array(
		'home' => array(
			'title' => 'Masseria Le Cerase - Masseria del XVII secolo in Puglia',
			'hero_over' => 'Masseria Le Cerase - Conversano - Puglia',
			'hero_h1' => 'Una masseria<br/>del XVII secolo, solo tua',
			'hero_sub' => 'Una casa di campagna fortificata tra ulivi, ciliegi e vigneti: da vivere in esclusiva, fino a dieci ospiti.',
			'welcome_over' => 'Benvenuti',
			'welcome_h2' => 'Secoli di pietra,<br/>circondati dalla campagna',
			'welcome_p1' => 'Masseria Le Cerase e una masseria fortificata del Seicento nella campagna di Conversano, nel cuore della Puglia.',
			'welcome_p2' => 'Restaurata nel rispetto della sua storia, accoglie un solo gruppo alla volta: sale voltate, letti in ferro battuto, piscina tra gli ulivi e il silenzio della campagna.',
			'whole_h2' => 'Prenota tutta la Masseria',
			'whole_p' => 'Un unica prenotazione, l intera proprieta riservata al tuo gruppo.',
			'whole_btn' => 'Scopri tutta la masseria',
			'whole_specs' => array( array( 'Ospiti', 'Fino a 10' ), array( 'Uso', 'Intera proprieta, esclusivo' ) ),
			'houses_over' => 'Le camere',
			'houses_h2' => 'Dormire sotto le volte',
			'houses_p' => 'Camere matrimoniali sotto antiche volte in pietra, con lino caldo, dettagli d epoca e quiete di campagna.',
			'welcome_btn' => 'Scopri la Masseria',
			'welcome_stamp' => 'XVII<br/>secolo',
			'gallery_over' => 'Uno sguardo dentro',
			'gallery_h2' => 'Spazi che raccontano una storia',
			'whole_over' => 'Uso esclusivo',
			'services_over' => 'Comfort e cura',
			'services_h2' => 'La tenuta al tuo servizio',
			'services' => array(
				array( 'Piscina privata', 'Una piscina incorniciata da pergola e ulivi, riservata solo al tuo gruppo.' ),
				array( 'Uliveti', 'Ettari di ulivi biologici, ciliegi e vigneti da percorrere liberamente.' ),
				array( 'Sale voltate', 'Grandi sale in pietra sotto volte storiche, per lunghe cene e ritrovi.' ),
				array( 'Wi-Fi', 'Connessione in tutta la tenuta, quando ti serve.' ),
				array( 'Cucina di campagna', 'Una cucina completa sotto le volte, per pasti con prodotti locali.' ),
				array( 'Pranzi all aperto', 'Tavoli lunghi nel cortile e in giardino, per giornate lente al sole.' ),
				array( 'Su richiesta', 'Chef privato, transfer e noleggio auto per vivere ogni angolo della Puglia.' ),
				array( 'Sala fitness', 'Una palestra privata nella masseria, per restare attivi anche in vacanza.' ),
			),
			'band_over' => 'Il modo pugliese di vivere',
			'band_h2' => 'Giornate lente, tavole lunghe<br/>e profumo di terra',
			'band_p' => 'Dai vicoli bianchi di Conversano ai trulli della Valle d Itria e alla costa turchese: la Puglia inizia oltre le mura della masseria.',
			'weddings_h2' => 'Matrimoni ed Eventi',
			'weddings_p' => 'Una cornice esclusiva per il giorno piu importante. Scambiatevi le promesse nel giardino di ulivi, cenate sotto le volte del Salone delle Volte e festeggiate lungo il viale illuminato: l intera tenuta riservata a voi.',
			'weddings_btn' => 'Scopri i Matrimoni',
			'experience_h2' => 'Esperienza pugliese',
			'experience_p' => 'Creiamo esperienze su misura per ogni ospite: dai sapori della tavola pugliese alle degustazioni di olio e vino, fino ai tour privati delle meraviglie della Puglia.',
			'experience_btn' => 'Esplora le esperienze',
			'stay_over' => 'Ti aspetta tutta la masseria',
			'stay_h2' => 'Il tuo soggiorno alla<br/>Masseria Le Cerase',
			'stay_btn' => 'Scopri il soggiorno',
		),
		'villa' => array(
			'title' => 'Masseria - Masseria Le Cerase',
			'over' => 'Masseria Le Cerase & SPA',
			'h1' => 'La Masseria',
			'intro_over' => 'Il lusso di sentirsi a casa',
			'intro_h2' => 'In vacanza,<br/>come a casa',
			'intro_p1' => 'Privacy, riservatezza, serenita e comfort a cinque stelle. Il nuovo lusso in vacanza e concedersi piu liberta: la possibilita di avere un\'intera casa a disposizione, per godersi un soggiorno di puro relax.',
			'intro_p2' => 'Nel cuore della Puglia piu bella, nell\'antico centro di Conversano, nel parco di una villa storica, avere una casa a disposizione e la soluzione ideale per chi cerca un soggiorno appartato, indipendente e ancora piu esclusivo.',
			'intro_p3' => 'Cura del dettaglio, design raffinato, un mix di moderno e antico, a due passi da monumenti e negozi — le camere di Masseria Le Cerase, con pergolati esterni privati, offrono anche i comfort tipici di un resort.',
			'am_over' => 'Benessere, comfort e indipendenza',
			'am_h2' => 'Ogni dettaglio, pensato per te',
			'am_p' => 'Un\'ampia gamma di servizi per il tuo comfort e relax — tutto pensato per garantire il massimo comfort e un\'esperienza davvero unica.',
			'amenities' => array(
				array( 'h4' => 'SPA & Wellness', 'p' => 'Rilassati nella nostra SPA con bagno turco, sauna e sala massaggi per un\'esperienza wellness unica.' ),
				array( 'h4' => 'Piscina Esterna', 'p' => 'Goditi la nostra piscina nel giardino, perfetta per rilassarsi e prendere il sole.' ),
				array( 'h4' => 'Parco e Giardino', 'p' => 'Un\'oasi di tranquillita, ideale per passeggiate e momenti di relax all\'aria aperta.' ),
				array( 'h4' => 'Palestra', 'p' => 'Una palestra attrezzata per restare in forma anche in vacanza.' ),
				array( 'h4' => 'Wi-Fi Gratuito', 'p' => 'Connessione gratuita in tutti gli appartamenti e nelle aree comuni.' ),
				array( 'h4' => 'Cucina Attrezzata', 'p' => 'Ogni appartamento dispone di una cucina completa per preparare i pasti in totale autonomia.' ),
			),
			'cta_over' => 'Il tuo rifugio privato ti aspetta',
			'cta_h2' => 'Scegli la tua camera a Masseria Le Cerase',
			'cta_btn' => 'Esplora la masseria',
		),
		'house' => array(
			'title' => 'Camere - Masseria Le Cerase',
			'over' => 'Sotto le volte',
			'h1' => 'Camere',
			'intro_over' => 'Intime e raffinate',
			'intro_h2' => 'Dormire sotto antiche volte',
			'intro_p' => 'Cinque camere matrimoniali, ciascuna ricavata sotto volte in pietra secolari e arredata con letti in ferro battuto, armadi d\'epoca e lino caldo. Le spesse mura in pietra calcarea le mantengono fresche durante l\'estate pugliese, mentre la quiete della campagna avvolge ogni camera di notte.',
			'room_btn' => 'Vedi la camera',
			'rooms' => array(
				array( 'tag' => 'Matrimoniale', 'h3' => 'Camera degli Ulivi' ),
				array( 'tag' => 'Matrimoniale', 'h3' => 'Camera del Ciliegio' ),
				array( 'tag' => 'Matrimoniale', 'h3' => 'Camera della Vigna' ),
			),
			'gallery_over' => 'Uno sguardo all\'interno',
			'gallery_h2' => 'Le camere, nel dettaglio',
			'inc_over' => 'Cosa e incluso',
			'inc_h2' => 'Comfort in ogni angolo',
			'included' => array(
				array( 'h4' => 'Cucina Attrezzata', 'p' => 'Una cucina completa con zona pranzo per la massima autonomia.' ),
				array( 'h4' => 'Letti in Ferro Battuto', 'p' => 'Letti king-size in ferro battuto, vestiti con lino pregiato.' ),
				array( 'h4' => 'Wi-Fi Gratuito', 'p' => 'Connessione veloce e gratuita in tutta la casa e negli spazi esterni.' ),
				array( 'h4' => 'Piscina Privata', 'p' => 'Una piscina tra gli ulivi, riservata al tuo gruppo.' ),
				array( 'h4' => 'Aria Condizionata', 'p' => 'Climatizzazione indipendente per la temperatura perfetta tutto l\'anno.' ),
				array( 'h4' => 'Parcheggio Privato', 'p' => 'Parcheggio riservato in loco per un arrivo rilassato e senza pensieri.' ),
			),
			'cta_over' => 'Pronti quando lo sei tu',
			'cta_h2' => 'Prenota la tua camera',
			'cta_btn' => 'Contattaci',
		),
		'whole' => array(
			'title' => 'Tutta la Masseria - Masseria Le Cerase',
			'over' => 'Uso esclusivo',
			'h1' => 'Tutta la Masseria',
			'ov_over' => 'Una prenotazione, l\'intera proprieta',
			'ov_h2' => 'La masseria, tutta per te',
			'ov_p' => 'La proprieta si affitta nella sua interezza: tutte e cinque le camere, le sale voltate, la cucina di campagna, la piscina e i giardini — riservati esclusivamente al tuo gruppo. Nessun altro ospite, nessuno spazio condiviso. Solo la tua masseria seicentesca tra gli ulivi.',
			'specs' => array(
				array( 'Ospiti', 'Fino a 10' ),
				array( 'Camere', '5 matrimoniali' ),
				array( 'Uso', 'Intera proprieta, esclusivo' ),
			),
			'act_avail' => 'Richiedi disponibilita',
			'act_price' => 'Prezzi e condizioni',
			'gallery_over' => 'Uno sguardo intorno',
			'gallery_h2' => 'La proprieta, nel dettaglio',
			'inc_over' => 'Cosa e incluso',
			'inc_h2' => 'Tutto, esclusivamente tuo',
			'whole_included' => array(
				array( 'h4' => '5 Camere Matrimoniali', 'p' => 'Camere in pietra voltata per un massimo di dieci ospiti.' ),
				array( 'h4' => 'Piscina Privata', 'p' => 'Una piscina incorniciata da un pergolato e dagli ulivi, tutta tua.' ),
				array( 'h4' => 'Cucina di Campagna', 'p' => 'Una cucina completa con zone pranzo, interne ed esterne.' ),
				array( 'h4' => 'Sale Voltate', 'p' => 'Grandi sale in pietra per lunghe cene e momenti di convivialita.' ),
				array( 'h4' => 'Wi-Fi Gratuito', 'p' => 'Connessione veloce in tutta la proprieta.' ),
				array( 'h4' => 'Parcheggio Privato', 'p' => 'Parcheggio riservato in loco all\'interno della proprieta.' ),
			),
			'cta_over' => 'Pronti quando lo sei tu',
			'cta_h2' => 'Prenota tutta la masseria',
			'cta_btn' => 'Contattaci',
		),
		'price' => array(
			'title' => 'Prezzi e condizioni - Masseria Le Cerase',
			'over' => 'Tariffe e prenotazioni',
			'h1' => 'Prezzi e condizioni',
			'intro_over' => 'Trasparenza e flessibilita',
			'intro_h2' => 'Pianifica il soggiorno con serenita',
			'intro_p' => 'Verifica la disponibilita in tempo reale e le migliori tariffe per ogni camera, poi conferma la prenotazione in pochi passaggi sicuri — prenotazione immediata, senza attese.',
			'bc_over' => 'Disponibilita in tempo reale',
			'bc_h3' => 'Controlla le date e prenota online',
			'bc_p' => 'Scegli la camera, vedi le tariffe live per le tue date e completa la prenotazione tramite il nostro sistema sicuro.',
			'bc_btn' => 'Prenota il soggiorno',
			'bc_note' => 'Miglior tariffa garantita prenotando direttamente.',
			'cond_over' => 'Buono a sapersi',
			'cond_h2' => 'Condizioni',
			'conditions' => array(
				array( 'dt' => 'Check-in', 'dd' => 'Dalle 15:00. Arrivi in tarda serata su richiesta.' ),
				array( 'dt' => 'Check-out', 'dd' => 'Entro le 10:30 del giorno di partenza.' ),
				array( 'dt' => 'Soggiorno minimo', 'dd' => '2 notti; piu lungo in alta stagione e nei periodi speciali.' ),
				array( 'dt' => 'Incluso', 'dd' => 'Pulizia finale, biancheria da letto e da bagno, Wi-Fi, SPA, piscina e accesso al parco.' ),
				array( 'dt' => 'Tassa di soggiorno', 'dd' => 'Applicata per persona/notte come previsto dal Comune di Conversano.' ),
				array( 'dt' => 'Animali', 'dd' => 'Benvenuti su richiesta — segnalalo in anticipo.' ),
			),
			'cta_over' => 'Su misura per le tue date',
			'cta_h2' => 'Richiedi il tuo preventivo personalizzato',
			'cta_btn' => 'Contattaci',
		),
		'spa' => array(
			'title' => 'SPA & Wellness - Masseria Le Cerase',
			'over' => 'Masseria Le Cerase & SPA',
			'h1' => 'SPA & Wellness',
			'intro_over' => 'Risveglia corpo e mente',
			'intro_h2' => 'Un rifugio<br/>di benessere',
			'intro_p1' => 'Dedica tempo a te stesso nel nostro centro benessere, uno spazio intimo pensato per il relax profondo. Lascia che il calore del bagno turco, il tepore della sauna finlandese e l\'abbraccio dell\'idromassaggio sciolgano la giornata.',
			'intro_p2' => 'Dalle docce emozionali a una tranquilla area relax, ogni elemento e pensato per ritrovare l\'equilibrio e farti sentire rigenerato — il complemento perfetto alla tua fuga pugliese.',
			'feat1_label' => 'Acqua e calore',
			'feat1_h3' => 'Idromassaggio e bagno turco',
			'feat1_p' => 'Lasciati avvolgere dai getti caldi della piscina idromassaggio e dal vapore avvolgente del bagno turco — un rituale di relax senza tempo.',
			'feat2_label' => 'Corpo e anima',
			'feat2_h3' => 'Sauna, massaggi e Yoga',
			'feat2_p' => 'Sauna finlandese, doccia emozionale, una serena area relax, massaggi esperti e un programma Yoga dedicato per ritrovare se stessi.',
			'am_over' => 'L\'esperienza wellness',
			'am_h2' => 'Tutto per il tuo relax',
			'amenities' => array(
				array( 'h4' => 'Bagno Turco', 'p' => 'Vapore avvolgente per purificare corpo e mente.' ),
				array( 'h4' => 'Sauna Finlandese', 'p' => 'Calore secco per sciogliere le tensioni e ritrovare energia.' ),
				array( 'h4' => 'Idromassaggio', 'p' => 'Getti caldi e massaggianti per un relax totale.' ),
				array( 'h4' => 'Doccia Emozionale', 'p' => 'Luce, profumo e acqua per un risveglio multisensoriale.' ),
				array( 'h4' => 'Area Relax', 'p' => 'Uno spazio tranquillo per riposare tra un trattamento e l\'altro.' ),
				array( 'h4' => 'Palestra e Yoga', 'p' => 'Uno spazio fitness e un programma Yoga dedicato.' ),
			),
			'cta_over' => 'Prenota il tuo momento',
			'cta_h2' => 'Prenota la tua esperienza wellness',
			'cta_btn' => 'Contattaci',
		),
		'experiences' => array(
			'title' => 'Esperienze - Masseria Le Cerase', 'h1' => 'Esperienze', 'over' => 'Esperienza pugliese',
			'intro_over' => 'Vivi la Puglia a modo tuo', 'intro_h2' => 'Momenti costruiti<br/>intorno a te',
			'intro_p' => 'Creiamo esperienze su misura per ogni ospite, modellate sui tuoi gusti e sulle tue curiosita: dai sapori della tavola pugliese alle meraviglie appena oltre le nostre mura.',
			'cards' => array(
				array( 'over' => 'Gusto', 'h3' => 'Corsi di Cucina' ),
				array( 'over' => 'Cantina', 'h3' => 'Degustazioni di Vino' ),
				array( 'over' => 'Scopri', 'h3' => 'Tour Privati' ),
				array( 'over' => 'Mare', 'h3' => 'Costa e Spiagge' ),
			),
			'wellness_over' => 'Corpo e anima', 'wellness_h2' => 'Wellness e SPA',
			'wellness_p' => 'Sotto antiche volte, il nostro centro benessere e un mondo a parte: sauna, bagno turco, docce emozionali, piscina idromassaggio e area relax a lume di candela, oltre a una palestra attrezzata.',
			'band_over' => 'Lento e autentico', 'band_h2' => 'L arte di vivere,<br/>alla pugliese',
			'band_p' => 'Lunghi pranzi sotto la pergola, pietra calda di sole e la generosa accoglienza del Sud: questo e il ritmo di un soggiorno alla Masseria Le Cerase.',
			'cta_over' => 'Progetta le tue giornate', 'cta_h2' => 'Pianifica le tue esperienze', 'cta_btn' => 'Contattaci',
		),
		'surroundings' => array(
			'title' => 'Dintorni - Masseria Le Cerase', 'h1' => 'Dintorni', 'over' => 'Conversano e oltre',
			'intro_over' => 'Nel cuore della Puglia', 'intro_h2' => 'Una regione<br/>di cui innamorarsi',
			'intro_p' => 'Masseria Le Cerase sorge nel cuore antico di Conversano, uno dei borghi piu affascinanti della Puglia, coronato dal Castello normanno-svevo. Da qui le meraviglie della regione sono facilmente raggiungibili: borghi bianchi, i trulli della Valle d Itria e la costa turchese.',
			'cards' => array(
				array( 'over' => '2 min a piedi', 'h3' => 'Conversano' ),
				array( 'over' => '25 min', 'h3' => 'Polignano a Mare' ),
				array( 'over' => '35 min', 'h3' => 'Alberobello e Valle d Itria' ),
				array( 'over' => '40 min', 'h3' => 'Bari' ),
			),
			'band_over' => 'Lasciati guidare', 'band_h2' => 'Scopri la Puglia con noi', 'band_btn' => 'Le nostre esperienze',
		),
		'offers' => array(
			'title' => 'Offerte - Masseria Le Cerase', 'h1' => 'Offerte', 'over' => 'Le offerte della Masseria',
			'intro_over' => 'Le migliori condizioni', 'intro_h2' => 'Promozioni stagionali',
			'intro_p' => 'Prenota il tuo soggiorno nel cuore della Puglia alle migliori condizioni. Scopri le offerte attuali e contattaci per tariffe esclusive su misura.',
			'cards' => array(
				array( 'badge' => 'Prenota prima', 'h3' => 'Prenota Prima, Risparmia', 'p' => 'Prenota con largo anticipo e approfitta di una tariffa speciale sulla tua casa preferita.' ),
				array( 'badge' => 'Soggiorno lungo', 'h3' => '7 Notti = 6', 'p' => 'Soggiorna una settimana e paghi sei notti: il modo perfetto per rilassarti in Puglia.' ),
				array( 'badge' => 'Benessere', 'h3' => 'Fuga SPA', 'p' => 'Un soggiorno romantico per due con una dedicata esperienza benessere nella nostra SPA.' ),
				array( 'badge' => 'Stagione', 'h3' => 'Primavera e Autunno', 'p' => 'Scopri la Puglia nelle stagioni piu dolci con tariffe ridotte di bassa stagione.' ),
			),
			'cta_over' => 'Su misura per te', 'cta_h2' => 'Chiedi la tua migliore tariffa', 'cta_btn' => 'Contattaci',
		),
		'contacts' => array( 'title' => 'Contatti - Masseria Le Cerase', 'h1' => 'Contatti', 'intro_over' => 'Scrivici', 'intro_h2' => 'Pianifica soggiorno o evento', 'intro_p' => 'Per disponibilita, preventivi o richieste speciali, saremo felici di aiutarti.' ),
		'weddings' => array(
			'title' => 'Matrimoni - Masseria Le Cerase',
			'over' => 'Matrimoni',
			'h1' => 'Matrimoni',
			'tour_label' => 'Tour 360°',
			'gallery_btn' => 'Vedi foto · 71',
			'since' => 'Matrimoni dal 2011',
			'info_h2' => 'Emozioni in Masseria',
			'info_paras' => array(
				'<strong>Masseria Le Cerase</strong> e una location immersa nel cuore della Puglia, un luogo dove la tradizione rurale si fonde con l\'eleganza contemporanea. Tra uliveti secolari e la quiete della campagna, la Masseria offre scenari mozzafiato e la calda ospitalita per cui la regione e famosa. Il team Le Cerase, con dedizione e competenza, e pronto a guidarvi nella creazione di un matrimonio che superera le vostre aspettative piu romantiche.',
				'Masseria Le Cerase offre spazi ampi e suggestivi, in perfetto equilibrio tra architettura storica e design contemporaneo.',
				'<strong>Il Giardino degli Ulivi</strong> e lo spazio esterno che accoglie gli ospiti con la maestosita di alberi monumentali. E un ambiente autentico e rustico-chic, dove le luci soffuse che filtrano tra i rami creano un\'atmosfera magica e senza tempo per ricevimenti all\'aperto.',
				'<strong>La Sala delle Volte</strong> e l\'ambiente interno, definito da imponenti volte a botte in pietra viva, che conquista con arredi raffinati, ampie aperture sul paesaggio circostante e dettagli di design che regalano un lusso discreto.',
				'<strong>Il Camminamento delle Lanterne</strong> illumina la strada verso il cuore della Masseria con suggestive luci, offrendo lo sfondo ideale per aperitivi di benvenuto e fotografie che dureranno per sempre.',
				'<strong>L\'Antica Aia</strong> e il rifugio perfetto per scambiarsi le promesse in un\'atmosfera intima, o per allestire un banchetto tradizionale ed evocativo immerso nel fascino della tradizione pugliese.',
				'Masseria Le Cerase realizza il vostro sogno con un <strong>servizio impeccabile e personalizzato</strong>, grazie a uno staff esperto e attento, dedito alla cura di ogni dettaglio e alla soddisfazione di ogni singola esigenza.',
			),
			'list_title' => 'La sala ricevimenti propone',
			'service_items' => array(
				'Consulenza e supporto nell\'organizzazione dell\'evento',
				'Riti simbolici e civili',
				'Musica dal vivo e DJ set',
				'Allestimenti e scenografie su misura',
				'Servizio di animazione per bambini',
				'Servizio transfer e noleggio auto d\'epoca',
				'Sistemazione e suite per gli sposi',
				'Parcheggio custodito',
				'Convenzioni per alloggi nelle vicinanze',
			),
			'kitchen_title' => 'La cucina',
			'kitchen_p' => 'La cucina di Masseria Le Cerase celebra le eccellenze della terra pugliese, elevando la cultura gastronomica locale a vera e propria arte grazie alla maestria di chef innovativi. La sperimentazione culinaria e la ricerca di nuovi sapori incontrano una rigorosa selezione di <strong>ingredienti a chilometro zero</strong> e il rispetto della stagionalita, riflettendo una filosofia della piu alta qualita e sostenibilita.',
			'kitchen_p2' => 'Affidate loro i vostri momenti speciali e li trasformeranno in un ricordo indimenticabile.',
			'info_title' => 'Altre informazioni',
			'amenities_title' => 'Di quali ambienti disponi?',
			'spaces' => array( 'Sala ricevimenti', 'Cappella', 'Piscina', 'Aia', 'Terrazza', 'Giardini', 'Tensostrutture', 'Cucina catering', 'Sala da ballo', 'Parcheggio', 'Spazi cerimonia civile', 'Area giochi bambini' ),
			'offered_title' => 'Quali servizi offri?',
			'services' => array( 'Ricevimento', 'Fotografia', 'Musica', 'Allestimenti & décor', 'Cerimonia in loco', 'DJ set & intrattenimento' ),
			'lodging_title' => 'Disponi di alloggio per gli invitati?',
			'lodging_p' => 'Si, Masseria Le Cerase offre una raffinata suite dedicata agli sposi, pensata per intimita, comfort e un\'atmosfera esclusiva nel giorno delle nozze. La struttura dispone inoltre di accoglienti alloggi per le famiglie, ideali per un soggiorno perfettamente sereno. Un equilibrio ricercato tra eleganza pugliese e ospitalita contemporanea.',
			'exclusive_title' => 'Ospiti piu di un evento al giorno?',
			'exclusive_p' => 'No, tutta la Masseria e riservata esclusivamente a voi e ai vostri invitati.',
			'reviews_title' => 'Recensioni',
			'reviews_p' => 'Alcune delle coppie che hanno celebrato il loro giorno piu importante a Masseria Le Cerase.',
			'reviews' => array(
				array( 'name' => 'Giusy & Nicola', 'meta' => '108 foto · 2025' ),
				array( 'name' => 'Donato & Ada', 'meta' => '100 foto · 2025' ),
				array( 'name' => 'Flavio & Vania', 'meta' => '100 foto · 2024' ),
				array( 'name' => 'Gioia & Paolo', 'meta' => '100 foto · 2024' ),
				array( 'name' => 'Paolo & Simona', 'meta' => '100 foto · 2024' ),
				array( 'name' => 'Marco & Paolo', 'meta' => '50 foto · 2014' ),
			),
			'brochure_title' => 'Brochure',
			'brochures' => array(
				array( 'h4' => 'Brochure Galleria', 'exp' => 'Una selezione dei nostri spazi e ambienti, in alta risoluzione.', 'label' => 'Scarica PDF →' ),
				array( 'h4' => 'Brochure Matrimoni', 'exp' => 'Pacchetti, menu e servizi per il vostro matrimonio in Masseria.', 'label' => 'Scarica PDF →' ),
			),
			'map_title' => 'Mappa',
			'map_p' => 'Via Martuccello n. 8, 70014 Conversano (Bari) — Puglia.',
			'faq_title' => 'Domande frequenti',
			'faqs' => array(
				array( 'q' => 'In che contesto si trova Masseria Le Cerase?', 'a' => 'E situata tra uliveti secolari, ciliegeti e vigneti biologici: un paesaggio rurale che conserva intatta l\'atmosfera tradizionale pugliese. L\'edificio risale al diciassettesimo secolo, costruito in pietra bianca e restaurato con materiali e tecniche tipici della masseria pugliese: muri di un bianco abbagliante, archi, volte e pietra viva. La location e lontana dal trambusto urbano, immersa nella campagna: ideale per un matrimonio che cerca atmosfera autentica e scenari rurali.' ),
				array( 'q' => 'Che tipo di cucina propone per i banchetti di nozze?', 'a' => 'La cucina spazia tra stili naturale, tradizionale/regionale e mediterraneo. Specialita di terra e di mare reinterpretate attraverso la tradizione pugliese: il banchetto nuziale diventa un\'esperienza enogastronomica indimenticabile, con menu flessibili e su misura per il mood dell\'evento.' ),
				array( 'q' => 'Come funziona l\'open bar per i ricevimenti?', 'a' => 'L\'open bar e offerto con una formula a quantita totale fissa e senza limiti di tempo. In alternativa, gli sposi possono comporre il proprio open bar personalizzato.' ),
				array( 'q' => 'A quante persone puo dare servizio per un ricevimento?', 'a' => 'Da 60 a 150 invitati.' ),
				array( 'q' => 'Quali ambienti offre Masseria Le Cerase?', 'a' => 'Masseria Le Cerase dispone di ampie sale interne in pietra, giardini mediterranei tra ulivi e vigneti, una terrazza panoramica e un\'area piscina perfetta per aperitivi e feste serali. La struttura offre inoltre tensostrutture, un\'area cerimonia e spazi dedicati al banchetto. Ogni ambiente e pensato per creare un percorso elegante e autentico, tipico delle masserie pugliesi.' ),
			),
			'quote_rating' => 'Eccellente',
			'quote_reviews' => '184 recensioni',
			'quote_location' => 'Conversano, Bari',
			'quote_brochures' => 'Brochure disponibili',
			'price_wedding_label' => 'Matrimonio',
			'price_event_label' => 'Evento',
			'quote_button' => 'Preventivo gratuito',
			'quote_response' => 'Risponde entro 24 ore',
			'badges' => array( 'Tra i piu popolari a Bari', 'Scelto da piu di 1.250 coppie', 'Tra i piu consigliati a Bari' ),
			'quote_modal_over' => 'Masseria Le Cerase',
			'quote_modal_title' => 'Preventivo gratuito',
			'quote_modal_sub' => 'Compila il modulo: ti risponderemo entro 24 ore con una proposta su misura.',
			'quote_modal_notes' => 'Richiesta di informazioni per matrimonio',
			'quote_modal_ok_title' => 'Richiesta inviata!',
			'quote_modal_ok_p' => 'Grazie — ti ricontatteremo entro 24 ore all\'indirizzo indicato.',
			'f_name' => 'Nome e cognome',
			'f_email' => 'Email',
			'f_phone' => 'Telefono',
			'f_notes' => 'Note',
			'f_submit' => 'Invia richiesta',
			'mobile_bar_title' => 'Sogni un matrimonio in Masseria?',
			'mobile_bar_button' => 'Richiedi un preventivo',
			'cta_over' => 'Risposta entro 24 ore',
			'cta_h2' => 'Raccontaci il tuo<br/>giorno piu importante',
			'cta_p' => 'Compila il modulo e il nostro team ti contattera a breve con una proposta su misura. Tutti i dati saranno trattati in modo riservato.',
			'cta_btn' => 'Richiedi informazioni',
		),
	);

	$theme03 = array(
		'home' => array(
			'title' => 'Masseria Montefieno - Masseria in Puglia',
			'hero_over' => 'Masseria Montefieno · Conversano · Puglia',
			'hero_h1' => 'Silenzio, quiete<br/>e ulivi antichi',
			'hero_sub' => 'Una masseria nella campagna pugliese, circondata da sette ettari di ulivi secolari e alberi da frutto.',
			'scroll_label' => 'Scorri',
			'welcome_over' => 'Benvenuti',
			'welcome_h2' => 'Un angolo idilliaco<br/>nella campagna pugliese',
			'welcome_p1' => 'Masseria Montefieno sorge in una posizione idilliaca nella campagna pugliese, circondata da sette ettari di campagna pittoresca fatta di ulivi antichi e una selezione di alberi da frutto. Ovunque, silenzio e quiete.',
			'welcome_p2' => 'Ogni camera si ispira all\'eleganza delle tradizioni semplici della Puglia, con magnifiche viste sulla campagna circostante, fatta in gran parte di uliveti secolari.',
			'welcome_btn' => 'Scopri la Masseria',
			'welcome_stamp' => 'Sette<br/>ettari',
			'gallery_over' => 'Uno sguardo all\'interno',
			'gallery_h2' => 'Pietra, luce e tradizione',
			'houses_over' => 'La proprieta',
			'houses_h2' => 'Due case tra gli ulivi',
			'houses_p' => 'La struttura principale offre tre camere in pietra splendidamente restaurate con decorazioni tipiche della Puglia, due cucine, tre bagni, un ampio soggiorno e tre aree esterne. Una seconda casa, a 120 metri, aggiunge un\'ulteriore camera con bagno e spazio esterno privati.',
			'rooms' => array(
				array( 'tag' => 'Casa principale', 'h3' => 'Camera 1' ),
				array( 'tag' => 'Casa principale', 'h3' => 'Camera 2' ),
				array( 'tag' => 'Casa principale', 'h3' => 'Camera 3' ),
			),
			'discover_btn' => 'Scopri',
			'whole_label' => 'Uso esclusivo',
			'whole_h3' => 'Prenota tutta la Masseria',
			'whole_p' => 'Riserva tutte le camere, entrambe le case, la piscina e sette ettari di uliveti: tutta Montefieno, per te e i tuoi soltanto.',
			'whole_btn' => 'Prenota tutta la Masseria',
			'services_over' => 'Comfort e cura',
			'services_h2' => 'La proprieta al tuo servizio',
			'services' => array(
				array( 'h4' => 'Piscina', 'p' => 'Una piscina tra gli ulivi secolari, con lettini e ampi teli piscina a disposizione.' ),
				array( 'h4' => 'Uliveti', 'p' => 'Sette ettari di ulivi antichi e alberi da frutto da percorrere, in totale silenzio.' ),
				array( 'h4' => 'Due Cucine', 'p' => 'Completamente attrezzate con frigorifero, lavastoviglie, forno e piano cottura, macchina del caffe, tostapane e te.' ),
				array( 'h4' => 'Wi-Fi', 'p' => 'Connettivita in tutta la proprieta, ogni volta che ti serve.' ),
				array( 'h4' => 'Aree Esterne', 'p' => 'Tre aree esterne attorno alla casa principale, inclusa una pergola per lunghi pasti all\'ombra.' ),
				array( 'h4' => 'Biancheria e Teli', 'p' => 'Biancheria da letto piu un telo piccolo, medio e grande a persona, e un phon professionale in ogni bagno.' ),
				array( 'h4' => 'Lavanderia', 'p' => 'Lavatrice, asse da stiro e stendibiancheria a tua disposizione.' ),
				array( 'h4' => 'Posizione Strategica', 'p' => 'Tra Polignano, Conversano e Castellana Grotte, a 15 minuti da Alberobello.' ),
			),
			'band_over' => 'Nel cuore della Puglia',
			'band_h2' => 'Tra Polignano, Conversano<br/>e Castellana Grotte',
			'band_p' => 'A quindici minuti dai trulli di Alberobello, dalle spiagge di Monopoli e dalla Valle d\'Itria: esplora i capolavori di arte, architettura e gastronomia della Puglia.',
			'farm_label' => 'Masseria Montefieno',
			'farm_h3' => 'L\'Azienda Agricola',
			'farm_p' => 'La masseria e un\'azienda agricola attiva: olio extravergine dall\'uliveto secolare e vino Primitivo Vitus dai nostri vigneti, prodotti come si e sempre fatto in questo angolo di Puglia.',
			'farm_btn' => 'Scopri l\'azienda',
			'surroundings_label' => 'Masseria Montefieno',
			'surroundings_h3' => 'I Dintorni',
			'surroundings_p' => 'Il complesso si trova in un punto strategico per i viaggiatori, tra i borghi piu rappresentativi della zona — Polignano a Mare, Conversano e Castellana Grotte — e a 15 minuti dai trulli di Alberobello, dalle spiagge di Monopoli e dalla Valle d\'Itria.',
			'surroundings_btn' => 'Esplora la zona',
			'cta_over' => 'Silenzio e quiete ti aspettano',
			'cta_h2' => 'Il tuo soggiorno a<br/>Masseria Montefieno',
			'cta_btn' => 'Scopri il soggiorno',
		),
		'villa' => array(
			'title' => 'La Masseria - Masseria Montefieno',
			'over' => 'Masseria Montefieno',
			'h1' => 'La Masseria',
			'intro_over' => 'Pietra restaurata, anima pugliese',
			'intro_h2' => 'Ovunque,<br/>silenzio e quiete',
			'intro_p1' => 'Masseria Montefieno si trova in una posizione idilliaca nella campagna pugliese, circondata da sette ettari di campagna pittoresca fatta di ulivi antichi e una selezione di alberi da frutto.',
			'intro_p2' => 'La struttura principale e composta da tre camere — tutte in pietra splendidamente restaurata con decorazioni tipiche della Puglia — due cucine, tre bagni, un ampio soggiorno e tre aree esterne. La seconda casa, a 120 metri dalla masseria, e composta da una camera, un bagno e una propria area esterna.',
			'intro_p3' => 'Ogni camera si ispira all\'eleganza delle tradizioni semplici della Puglia e tutte godono di magnifiche viste sulla campagna circostante di uliveti secolari.',
			'am_over' => 'Comfort e indipendenza',
			'am_h2' => 'Ogni dettaglio, pensato per te',
			'am_p' => 'Tutto cio che serve per un soggiorno indipendente in campagna, offerto con la cura di una casa di famiglia.',
			'amenities' => array(
				array( 'h4' => 'Piscina', 'p' => 'Una piscina tra gli ulivi, con lettini e un ampio telo piscina a persona.' ),
				array( 'h4' => 'Parco e Uliveto', 'p' => 'Sette ettari di ulivi e alberi da frutto, ideali per passeggiate e momenti di quiete all\'aria aperta.' ),
				array( 'h4' => 'Cucine Attrezzate', 'p' => 'Frigorifero, lavastoviglie, forno e piano cottura, macchina del caffe, tostapane e te — in entrambe le cucine.' ),
				array( 'h4' => 'Lavanderia e Stiro', 'p' => 'Lavatrice, asse da stiro e stendibiancheria a tua disposizione.' ),
				array( 'h4' => 'Wi-Fi Gratuito', 'p' => 'Connessione nelle case e nelle aree comuni.' ),
				array( 'h4' => 'Biancheria e Teli', 'p' => 'Biancheria da letto con tre teli a persona e un phon professionale in ogni bagno.' ),
			),
			'cta_over' => 'Il tuo rifugio privato ti aspetta',
			'cta_h2' => 'Soggiorna a Masseria Montefieno',
			'cta_btn' => 'Esplora la masseria',
		),
		'house' => array(
			'title' => 'Camere - Masseria Montefieno',
			'over' => 'Pietra restaurata',
			'h1' => 'Camere',
			'intro_over' => 'Intime e raffinate',
			'intro_h2' => 'Dormire nella pietra restaurata',
			'intro_p' => 'La casa principale offre tre camere, tutte in pietra splendidamente restaurata con decorazioni tipiche della Puglia, servite da tre bagni. Ogni camera si ispira all\'eleganza delle tradizioni semplici della regione, con magnifiche viste sugli uliveti secolari.',
			'room_btn' => 'Richiedi disponibilita',
			'rooms' => array(
				array( 'tag' => 'Casa principale', 'h3' => 'Camera Uno' ),
				array( 'tag' => 'Casa principale', 'h3' => 'Camera Due' ),
				array( 'tag' => 'Casa principale', 'h3' => 'Camera Tre' ),
			),
			'second_over' => 'A 120 metri dalla masseria',
			'second_h2' => 'La Seconda Casa',
			'second_p' => 'A breve distanza tra gli ulivi dalla casa principale, la seconda casa offre una camera, un bagno e una propria area esterna — perfetta per gli ospiti che desiderano un po\' di indipendenza in piu all\'interno della proprieta.',
			'second_specs' => array(
				array( 'Camera', '1' ),
				array( 'Bagno', '1' ),
				array( 'Area esterna', 'Privata' ),
			),
			'second_btn' => 'Richiedi disponibilita',
			'inc_over' => 'Cosa e incluso',
			'inc_h2' => 'Comfort in ogni angolo',
			'included' => array(
				array( 'h4' => 'Biancheria e Teli', 'p' => 'Biancheria da letto piu un telo piccolo, medio e grande a persona.' ),
				array( 'h4' => 'Teli Piscina', 'p' => 'Un ampio telo piscina a persona.' ),
				array( 'h4' => 'Phon Professionale', 'p' => 'Disponibile in ogni bagno.' ),
				array( 'h4' => 'Cucine Attrezzate', 'p' => 'Frigorifero, lavastoviglie, forno e piano cottura, macchina del caffe, tostapane e te.' ),
				array( 'h4' => 'Lavanderia e Stiro', 'p' => 'Lavatrice, asse da stiro e stendibiancheria.' ),
				array( 'h4' => 'Wi-Fi Gratuito', 'p' => 'Connessione nelle case e negli spazi esterni.' ),
			),
			'cta_over' => 'Pronti quando lo sei tu',
			'cta_h2' => 'Prenota la tua camera',
			'cta_btn' => 'Contattaci',
		),
		'whole' => array(
			'title' => 'Tutta la Masseria - Masseria Montefieno',
			'over' => 'Uso esclusivo',
			'h1' => 'Tutta la Masseria',
			'ov_over' => 'Una prenotazione, l\'intera proprieta',
			'ov_h2' => 'La masseria, tutta per te',
			'ov_p' => 'Prenota la proprieta nella sua interezza: la casa principale con le sue tre camere in pietra, due cucine, tre bagni, ampio soggiorno e tre aree esterne — piu la seconda casa, a 120 metri, con camera, bagno e spazio esterno propri. La piscina e i sette ettari di uliveti, riservati esclusivamente al tuo gruppo.',
			'specs' => array(
				array( 'Case', '2' ),
				array( 'Camere', '3 + 1' ),
				array( 'Bagni', '3 + 1' ),
				array( 'Uso', 'Intera proprieta, esclusivo' ),
			),
			'act_avail' => 'Richiedi disponibilita',
			'act_price' => 'Prezzi e condizioni',
			'gallery_over' => 'Uno sguardo intorno',
			'gallery_h2' => 'La proprieta, nel dettaglio',
			'inc_over' => 'Cosa e incluso',
			'inc_h2' => 'Tutto, esclusivamente tuo',
			'whole_included' => array(
				array( 'h4' => 'Due Case', 'p' => 'La casa principale piu la seconda casa, a 120 metri di distanza tra gli ulivi.' ),
				array( 'h4' => 'Piscina', 'p' => 'Tra gli ulivi secolari, tutta tua.' ),
				array( 'h4' => 'Due Cucine', 'p' => 'Completamente attrezzate, con zone pranzo interne ed esterne.' ),
				array( 'h4' => 'Sette Ettari', 'p' => 'Ulivi antichi e alberi da frutto, in totale silenzio.' ),
				array( 'h4' => 'Wi-Fi Gratuito', 'p' => 'Connessione in tutta la proprieta.' ),
				array( 'h4' => 'Biancheria e Teli', 'p' => 'Biancheria da letto, tre teli a persona e un ampio telo piscina ciascuno.' ),
			),
			'cta_over' => 'Pronti quando lo sei tu',
			'cta_h2' => 'Prenota tutta la masseria',
			'cta_btn' => 'Contattaci',
		),
		'pool' => array(
			'title' => 'Piscina - Masseria Montefieno',
			'over' => 'Tra gli ulivi',
			'h1' => 'Piscina',
			'intro_over' => 'Acqua e foglie d\'argento',
			'intro_h2' => 'Una piscina<br/>nell\'uliveto',
			'intro_p1' => 'La piscina si trova a pochi passi dalle case, incorniciata da ogni lato dagli ulivi secolari della proprieta. I lettini attendono all\'ombra dei rami e un ampio telo piscina e fornito a ogni ospite.',
			'intro_p2' => 'Mattine di nuotate lente, pomeriggi di lettura sotto gli alberi, sere in cui l\'acqua riflette le luci della masseria: la piscina e il cuore quieto dell\'estate a Montefieno.',
			'action_btn' => 'Richiedi disponibilita',
			'cta_over' => 'Estate a Montefieno',
			'cta_h2' => 'L\'uliveto, l\'acqua, tu',
			'cta_btn' => 'Pianifica il soggiorno',
		),
		'farm' => array(
			'title' => 'Azienda agricola - Masseria Montefieno',
			'over' => 'Sette ettari di campagna',
			'h1' => 'L\'Azienda Agricola',
			'intro_over' => 'Una proprieta attiva',
			'intro_h2' => 'Ulivi antichi, alberi da frutto, viti',
			'intro_p' => 'Masseria Montefieno e circondata da sette ettari di campagna pittoresca — ulivi secolari e una selezione di alberi da frutto. La terra e ancora lavorata come si e sempre fatto e il suo raccolto finisce in bottiglia.',
			'oil_label' => 'Dal nostro uliveto',
			'oil_h3' => 'Olio d\'Oliva',
			'oil_p' => 'Olio extravergine d\'oliva spremuto dai frutti degli alberi secolari della proprieta — gli stessi alberi che ombreggiano le tue passeggiate e incorniciano la piscina. Disponibile nel nostro shop.',
			'oil_btn' => 'Visita lo shop',
			'wine_label' => 'Dalle nostre viti',
			'wine_h3' => 'Vino Primitivo Vitus',
			'wine_p' => 'Dai vigneti della proprieta nasce il nostro Primitivo Vitus — un vino con il calore del sole pugliese, fatto per lunghe tavolate e sere lente.',
			'wine_btn' => 'Visita lo shop',
			'cta_over' => 'Assapora la proprieta',
			'cta_h2' => 'Olio e vino,<br/>nati a pochi passi',
			'cta_btn' => 'Visita lo shop',
		),
		'price' => array(
			'title' => 'Prezzi e condizioni - Masseria Montefieno',
			'over' => 'Tariffe e prenotazioni',
			'h1' => 'Prezzi e condizioni',
			'intro_over' => 'Trasparenza e flessibilita',
			'intro_h2' => 'Pianifica il soggiorno con serenita',
			'intro_p' => 'Verifica la disponibilita in tempo reale e le migliori tariffe, poi conferma la prenotazione in pochi passaggi sicuri — prenotazione immediata, senza attese.',
			'bc_over' => 'Disponibilita in tempo reale',
			'bc_h3' => 'Controlla le date e prenota online',
			'bc_p' => 'Scegli le date, vedi le tariffe live e completa la prenotazione tramite il nostro sistema sicuro.',
			'bc_btn' => 'Prenota il soggiorno',
			'bc_note' => 'Miglior tariffa garantita prenotando direttamente.',
			'cond_over' => 'Buono a sapersi',
			'cond_h2' => 'Condizioni',
			'conditions' => array(
				array( 'dt' => 'Check-in', 'dd' => 'Dalle 15:00. Arrivi in tarda serata su richiesta.' ),
				array( 'dt' => 'Check-out', 'dd' => 'Entro le 10:30 del giorno di partenza.' ),
				array( 'dt' => 'Soggiorno minimo', 'dd' => '2 notti; piu lungo in alta stagione e nei periodi speciali.' ),
				array( 'dt' => 'Incluso', 'dd' => 'Pulizia finale, biancheria e teli, teli piscina, Wi-Fi, accesso a piscina e spazi esterni.' ),
				array( 'dt' => 'Tassa di soggiorno', 'dd' => 'Applicata per persona/notte come previsto dal Comune di Conversano.' ),
				array( 'dt' => 'Animali', 'dd' => 'Benvenuti su richiesta — segnalalo in anticipo.' ),
			),
			'cta_over' => 'Su misura per le tue date',
			'cta_h2' => 'Richiedi il tuo preventivo personalizzato',
			'cta_btn' => 'Contattaci',
		),
		'surroundings' => array(
			'title' => 'Dintorni - Masseria Montefieno',
			'over' => 'Conversano e oltre',
			'h1' => 'Dintorni',
			'intro_over' => 'Nel cuore della Puglia',
			'intro_h2' => 'Un punto strategico per i viaggiatori',
			'intro_p' => 'La masseria si trova tra i borghi piu rappresentativi della zona — Polignano a Mare, Conversano e Castellana Grotte — e a 15 minuti dai bellissimi trulli di Alberobello, dalle spiagge di Monopoli e dalla Valle d\'Itria. Esplora i capolavori di arte, architettura e gastronomia della Puglia e un\'arte di vivere senza pari.',
			'cards' => array(
				array( 'over' => '10 min', 'h3' => 'Conversano' ),
				array( 'over' => '15 min', 'h3' => 'Polignano a Mare' ),
				array( 'over' => '10 min', 'h3' => 'Castellana Grotte' ),
				array( 'over' => '15 min', 'h3' => 'Alberobello e Valle d\'Itria' ),
			),
			'band_over' => 'Lasciati guidare',
			'band_h2' => 'Scopri la Puglia da Montefieno',
			'band_btn' => 'Pianifica il soggiorno',
		),
		'contacts' => array(
			'title' => 'Contatti - Masseria Montefieno',
			'over' => 'Siamo qui per te',
			'h1' => 'Contatti',
			'intro_over' => 'Mettiti in contatto',
			'intro_h2' => 'Pianifica il soggiorno con noi',
			'intro_p' => 'Per disponibilita, preventivi su misura o qualsiasi richiesta, saremo felici di aiutarti. Contattaci per telefono, email o WhatsApp — oppure invia un messaggio con il modulo e ti risponderemo al piu presto.',
			'addr_over' => 'Indirizzo',
			'addr_lines' => 'Masseria Montefieno<br/>Conversano (Bari)<br/>Puglia, Italia',
			'maps_label' => 'Apri in Google Maps →',
			'phone_over' => 'Telefono',
			'wa_label' => 'Scrivici su WhatsApp',
			'email_over' => 'Email',
		),
	);

	$active_pack_key = syncthemehosp_active_subtheme_key();
	$pack = 'theme03' === $active_pack_key ? $theme03 : ( 'theme02' === $active_pack_key ? $theme02 : $theme01 );
	$C = array_replace_recursive( $C, $pack );
}

function syncbooking_tc_register_wp_nav_menus() {
	$locations = array();
	foreach ( syncbooking_tc_enabled_languages() as $language ) {
		/* translators: %s: language code, e.g. EN. */
		$locations[ 'syncbooking_menu_' . $language ] = sprintf( __( 'SyncBooking Menu (%s)', 'syncbooking' ), strtoupper( $language ) );
	}
	register_nav_menus( $locations );
}

/**
 * The WP menu the theme should use for a language: the one assigned to the
 * theme's own location first, else one literally named
 * "syncbooking_menu_{lang}". 0 when neither exists.
 */
function syncbooking_tc_wp_nav_menu_id( $language ) {
	$language = sanitize_key( $language );
	$locations = get_nav_menu_locations();
	$menu_id = isset( $locations[ 'syncbooking_menu_' . $language ] ) ? absint( $locations[ 'syncbooking_menu_' . $language ] ) : 0;
	if ( $menu_id && wp_get_nav_menu_object( $menu_id ) ) {
		return $menu_id;
	}
	$menu = wp_get_nav_menu_object( 'syncbooking_menu_' . $language );
	return $menu ? (int) $menu->term_id : 0;
}

/**
 * Adapt the native WP menu for a language into the theme's NAV array shape
 * (label/url/key/match/sub/book/divide) consumed by syncthemehosp_build_site_config().
 * Returns null when no theme menu exists for the language (-> caller falls
 * back to the built-in NAV). An existing-but-empty menu returns an empty
 * array on purpose: deleting every item means an empty menu, not a silent
 * fallback to defaults.
 */
function syncbooking_tc_nav_from_wp_menu( $language ) {
	$menu_id = syncbooking_tc_wp_nav_menu_id( $language );
	if ( ! $menu_id ) {
		return null;
	}
	$items = wp_get_nav_menu_items( $menu_id );
	if ( ! is_array( $items ) ) {
		return array();
	}

	$item_key = function ( $menu_item ) {
		$post_id = 0;
		if ( 'post_type' === $menu_item->type && 'page' === $menu_item->object ) {
			$post_id = (int) $menu_item->object_id;
		} elseif ( ! empty( $menu_item->url ) && 0 !== strpos( $menu_item->url, 'syncbooking:' ) ) {
			$post_id = url_to_postid( $menu_item->url );
		}
		if ( $post_id ) {
			return syncthemehosp_page_base_slug_for_post( $post_id );
		}
		return sanitize_title( $menu_item->title );
	};

	$top = array();
	$children = array();
	foreach ( $items as $menu_item ) {
		if ( empty( $menu_item->menu_item_parent ) ) {
			$top[ $menu_item->ID ] = $menu_item;
		} else {
			$children[ (int) $menu_item->menu_item_parent ][] = $menu_item;
		}
	}

	$NAV = array();
	foreach ( $top as $id => $menu_item ) {
		$classes = is_array( $menu_item->classes ) ? array_filter( $menu_item->classes ) : array();
		$entry = array(
			'key'   => $item_key( $menu_item ),
			'label' => $menu_item->title,
			'url'   => $menu_item->url,
		);
		if ( ! empty( $children[ $id ] ) ) {
			$sub = array();
			$match = array();
			foreach ( $children[ $id ] as $child ) {
				$child_classes = is_array( $child->classes ) ? array_filter( $child->classes ) : array();
				$sub_entry = array(
					'label' => $child->title,
					'url'   => $child->url,
				);
				if ( '' !== (string) $child->description ) {
					$sub_entry['desc'] = $child->description;
				}
				if ( in_array( 'divide', $child_classes, true ) ) {
					$sub_entry['divide'] = true;
				}
				if ( in_array( 'book', $child_classes, true ) || 0 === strpos( (string) $child->url, 'syncbooking:' ) ) {
					$sub_entry['book'] = true;
				}
				$child_key = $item_key( $child );
				if ( $child_key ) {
					$sub_entry['key'] = $child_key;
					$match[] = $child_key;
				}
				$sub[] = $sub_entry;
			}
			$entry['sub'] = $sub;
			if ( $match ) {
				$entry['match'] = array_values( array_unique( $match ) );
			}
		}
		$NAV[] = $entry;
	}

	return $NAV;
}

/**
 * The single decision point for what navigation a visitor (or an external
 * sync) sees: the native WP menu for the current language when one exists,
 * else the built-in NAV run through the legacy removed/disabled filters.
 */
function syncbooking_tc_resolve_public_nav( $NAV ) {
	$wp_nav = syncbooking_tc_nav_from_wp_menu( syncbooking_tc_current_content_language() );
	if ( is_array( $wp_nav ) ) {
		return $wp_nav;
	}
	syncthemehosp_filter_public_nav_items( $NAV );
	return $NAV;
}

/**
 * Build the colours + menu snapshot for the active subtheme, with admin overrides
 * applied. The booking bar inherits the site palette, so its colours are derived
 * from the palette tokens.
 */
function syncbooking_tc_colors_menu_payload() {
	$subtheme  = syncthemehosp_active_subtheme_key();
	$data      = syncthemehosp_load_active_data();
	$site      = isset( $data['SITE'] ) && is_array( $data['SITE'] ) ? $data['SITE'] : array();
	$overrides = function_exists( 'syncbooking_tc_active_overrides' ) ? syncbooking_tc_active_overrides() : array();

	// 13 site colour tokens — same names as the front-end window.SBTW_CONFIG.colors.
	$site_map = array(
		'pageBg'      => 'color_bg',
		'surface'     => 'color_surface',
		'ink'         => 'color_ink',
		'muted'       => 'color_muted',
		'line'        => 'color_line',
		'primary'     => 'color_primary',
		'primaryDeep' => 'color_primary_deep',
		'primarySoft' => 'color_primary_soft',
		'rose'        => 'color_accent',
		'gold'        => 'color_gold',
		'headerText'  => 'color_header_text',
		'footerBg'    => 'color_footer_bg',
		'footerText'  => 'color_footer_text',
	);
	$site_colors = array();
	foreach ( $site_map as $out => $key ) {
		$path = 'SITE.' . $key;
		$site_colors[ $out ] = ( isset( $overrides[ $path ] ) && '' !== $overrides[ $path ] )
			? $overrides[ $path ]
			: ( isset( $site[ $key ] ) ? $site[ $key ] : '' );
	}

	// headerText/footerBg/footerText are sent as stored: a value when set in the
	// Colours tab, or empty = "inherit the palette default" (footer bg = primary,
	// header text = warm cream, footer text = soft rose), mirroring the config.

	// 6 booking-bar colours — the bar inherits the palette, so derive them from it.
	$booking_bar = array(
		'barBg'          => $site_colors['primary'],
		'barLabel'       => $site_colors['primarySoft'],
		'barText'        => '#ffffff',
		'barSubmitBg'    => $site_colors['primaryDeep'],
		'barSubmitText'  => '#ffffff',
		'barSubmitHover' => $site_colors['primary'],
	);

	// syncthemehosp_load_active_data() already ran syncthemehosp_apply_custom_nav_items() inside
	// syncthemehosp_bootstrap_content() - re-applying it here duplicated custom items.
	$NAV = isset( $data['NAV'] ) && is_array( $data['NAV'] ) ? $data['NAV'] : array();
	$NAV = syncbooking_tc_resolve_public_nav( $NAV );
	$menu = array();
	foreach ( $NAV as $item ) {
		if ( ! is_array( $item ) ) {
			continue;
		}
		$entry = array(
			'label' => isset( $item['label'] ) ? wp_strip_all_tags( $item['label'] ) : '',
			'href'  => syncthemehosp_url( $item['url'] ?? '#' ),
		);
		if ( ! empty( $item['sub'] ) && is_array( $item['sub'] ) ) {
			$children = array();
			foreach ( $item['sub'] as $sub ) {
				if ( empty( $sub['label'] ) ) {
					continue;
				}
				$children[] = array(
					'label' => wp_strip_all_tags( $sub['label'] ),
					'href'  => syncthemehosp_url( $sub['url'] ?? '#' ),
				);
			}
			if ( $children ) {
				$entry['children'] = $children;
			}
		}
		$menu[] = $entry;
	}

	return array(
		'subtheme'         => $subtheme,
		'languages'        => array_values( syncbooking_tc_enabled_languages() ),
		'default_language' => syncbooking_tc_default_language(),
		'colors'           => array(
			'site'        => $site_colors,
			'booking_bar' => $booking_bar,
		),
		'menu'             => $menu,
	);
}

/**
 * Hand the active subtheme's colours + menu off to sync with SyncBooking.
 * Fired on every settings save (blocking never matters here, it's a local hook)
 * and once a day from cron. Skips when no API key is set, since the connected
 * key is what authenticates the request and identifies the structure on the
 * SyncBooking side.
 *
 * The theme itself no longer talks to admin.syncbooking.com - it only builds
 * the payload locally and fires this action. The SyncBooking booking-bar
 * plugin (when active) listens for it and performs the actual request, kept
 * as a separate POST from the plugin's own appearance push (different data,
 * different marker: 'THEME_SYNCBOOKING' here vs 'THEME_PLUGINSYNCBOOKING' for
 * the plugin's own booking-page colours). Without the plugin active, this is
 * a no-op - the theme has zero required third-party dependency.
 */
function syncbooking_tc_send_colors_menu_to_api( $blocking = false ) {

	do_action( 'syncthemehosp_colors_menu_ready', syncbooking_tc_colors_menu_payload(), syncbooking_tc_get_api_key(), (bool) $blocking );
}

function syncbooking_tc_clear_daily_colors_menu_sync() {
	$timestamp = wp_next_scheduled( 'sbt_daily_colors_menu_sync' );
	if ( $timestamp ) {
		wp_unschedule_event( $timestamp, 'sbt_daily_colors_menu_sync' );
	}
}

/**
 * The SyncBooking API key for this site. Mirrors the SyncBooking booking-bar
 * companion plugin, which owns and stores its own key
 * (its admin/tabs/connect.php). The theme reuses that exact key, so once the
 * plugin is connected the theme is connected too. A key saved on the theme's
 * Themes tab takes precedence (lets the theme work even without the plugin).
 */
function syncbooking_tc_get_api_key() {
	/**
	 * The companion SyncBooking plugin owns its API key: it answers this filter
	 * with the key it has connected. The theme never fetches, stores or
	 * validates a key itself, and every theme feature works without one.
	 */
	return (string) apply_filters( 'syncthemehosp_integration_api_key', '' );
}

function syncbooking_tc_visual_meta_editor_enabled() {
	return 'visual' === syncbooking_tc_edit_mode() && is_user_logged_in() && current_user_can( 'edit_theme_options' ) && ! is_admin();
}

/**
 * Inline "Hide/Show section" control rendered next to a home page section,
 * visible only to a logged-in admin with the visual editor active - visitors
 * never see it. Toggling reloads the page so the section's real on/off state
 * (and the rest of the layout around it) is always shown accurately.
 */
function syncbooking_tc_home_section_toggle( $section_key, $label ) {
	if ( ! syncbooking_tc_visual_meta_editor_enabled() || ! in_array( $section_key, syncthemehosp_home_section_keys(), true ) ) {
		return '';
	}
	$hidden = syncthemehosp_is_home_section_hidden( $section_key );
	$text = $hidden ? __( 'Show section', 'syncbooking' ) : __( 'Hide section', 'syncbooking' );
	return '<button type="button" class="sbt-section-toggle" data-sbt-section="' . esc_attr( $section_key ) . '">'
		. '&#128065; ' . esc_html( $text ) . ' <span class="sbt-section-toggle-name">(' . esc_html( $label ) . ')</span>'
		. '</button>';
}

function syncbooking_tc_ajax_toggle_home_section() {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		wp_send_json_error( 'forbidden', 403 );
	}
	check_ajax_referer( 'sbt_toggle_home_section', 'nonce' );

	$section = isset( $_POST['section'] ) ? sanitize_key( wp_unslash( $_POST['section'] ) ) : '';
	if ( ! in_array( $section, syncthemehosp_home_section_keys(), true ) ) {
		wp_send_json_error( __( 'Invalid section.', 'syncbooking' ) );
	}

	$key = syncthemehosp_active_subtheme_key();
	$now_hidden = false;

	// update_option() on this shared, frequently-written option can silently
	// lose a concurrent write (confirmed during the 2.3.26 venues-migration
	// investigation - a second request saving the same option in between can
	// clobber this one) - re-read fresh and verify the toggle actually
	// stuck, retrying a couple of times, instead of a "hide" that quietly
	// reverts back to shown.
	for ( $attempt = 0; $attempt < 3; $attempt++ ) {
		wp_cache_delete( SYNCTHEMEHOSP_OPTION, 'options' );
		$options = syncthemehosp_get_options();
		$hidden = syncthemehosp_hidden_home_sections( $key );
		$index = array_search( $section, $hidden, true );
		if ( false !== $index ) {
			array_splice( $hidden, $index, 1 );
			$now_hidden = false;
		} else {
			$hidden[] = $section;
			$now_hidden = true;
		}
		if ( ! isset( $options['hidden_home_sections'] ) || ! is_array( $options['hidden_home_sections'] ) ) {
			$options['hidden_home_sections'] = array();
		}
		$options['hidden_home_sections'][ $key ] = array_values( $hidden );
		update_option( SYNCTHEMEHOSP_OPTION, $options );

		wp_cache_delete( SYNCTHEMEHOSP_OPTION, 'options' );
		if ( in_array( $section, syncthemehosp_hidden_home_sections( $key ), true ) === $now_hidden ) {
			break;
		}
		usleep( 60000 );
	}

	wp_send_json_success( array( 'hidden' => $now_hidden ) );
}

/**
 * Small inline "hide/show this button" control, rendered right next to a
 * single CTA link - visible only to a logged-in admin with the visual
 * editor active. Unlike the section toggle, this is icon-only (no label
 * text) so it doesn't disrupt the button's inline layout.
 */
function syncbooking_tc_home_button_toggle( $button_key, $label ) {
	if ( ! syncbooking_tc_visual_meta_editor_enabled() || ! in_array( $button_key, syncthemehosp_home_button_keys(), true ) ) {
		return '';
	}
	$hidden = syncthemehosp_is_home_button_hidden( $button_key );
	if ( $hidden ) {
		/* translators: %s: name of the button on the page. */
		$title = sprintf( __( 'Show button: %s', 'syncbooking' ), $label );
	} else {
		/* translators: %s: name of the button on the page. */
		$title = sprintf( __( 'Hide button: %s', 'syncbooking' ), $label );
	}
	// Icon reflects current STATE (visible = eye, hidden = crossed-out) rather
	// than the action a click would take - clearer at a glance than the
	// reverse, which reads as "this button is currently forbidden" even when
	// it's the one still showing on the page.
	return '<button type="button" class="sbt-btn-toggle" data-sbt-btn="' . esc_attr( $button_key ) . '" aria-label="' . esc_attr( $title ) . '" title="' . esc_attr( $title ) . '">' . ( $hidden ? '&#128683;' : '&#128065;' ) . '</button>';
}

function syncbooking_tc_ajax_toggle_home_button() {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		wp_send_json_error( 'forbidden', 403 );
	}
	check_ajax_referer( 'sbt_toggle_home_button', 'nonce' );

	$button = isset( $_POST['button'] ) ? sanitize_key( wp_unslash( $_POST['button'] ) ) : '';
	if ( ! in_array( $button, syncthemehosp_home_button_keys(), true ) ) {
		wp_send_json_error( __( 'Invalid button.', 'syncbooking' ) );
	}

	$key = syncthemehosp_active_subtheme_key();
	$now_hidden = false;

	// See the matching comment in syncbooking_tc_ajax_toggle_home_section() - verify the
	// write actually stuck (update_option() on this shared option can lose a
	// concurrent write) and retry a couple of times instead of silently
	// reverting.
	for ( $attempt = 0; $attempt < 3; $attempt++ ) {
		wp_cache_delete( SYNCTHEMEHOSP_OPTION, 'options' );
		$options = syncthemehosp_get_options();
		$hidden = syncthemehosp_hidden_home_buttons( $key );
		$index = array_search( $button, $hidden, true );
		if ( false !== $index ) {
			array_splice( $hidden, $index, 1 );
			$now_hidden = false;
		} else {
			$hidden[] = $button;
			$now_hidden = true;
		}
		if ( ! isset( $options['hidden_home_buttons'] ) || ! is_array( $options['hidden_home_buttons'] ) ) {
			$options['hidden_home_buttons'] = array();
		}
		$options['hidden_home_buttons'][ $key ] = array_values( $hidden );
		update_option( SYNCTHEMEHOSP_OPTION, $options );

		wp_cache_delete( SYNCTHEMEHOSP_OPTION, 'options' );
		if ( in_array( $button, syncthemehosp_hidden_home_buttons( $key ), true ) === $now_hidden ) {
			break;
		}
		usleep( 60000 );
	}

	wp_send_json_success( array( 'hidden' => $now_hidden ) );
}

/**
 * Same inline "Hide/Show section" control as syncbooking_tc_home_section_toggle(), but
 * scoped to a specific non-home page via a data-sbt-page attribute the
 * shared click handler uses to route the AJAX call correctly.
 */
function syncbooking_tc_page_section_toggle( $page, $section_key, $label ) {
	if ( ! syncbooking_tc_visual_meta_editor_enabled() ) {
		return '';
	}
	$hidden = syncthemehosp_is_page_section_hidden( $page, $section_key );
	$text = $hidden ? __( 'Show section', 'syncbooking' ) : __( 'Hide section', 'syncbooking' );
	return '<button type="button" class="sbt-section-toggle" data-sbt-page="' . esc_attr( sanitize_key( $page ) ) . '" data-sbt-section="' . esc_attr( sanitize_key( $section_key ) ) . '">'
		. '&#128065; ' . esc_html( $text ) . ' <span class="sbt-section-toggle-name">(' . esc_html( $label ) . ')</span>'
		. '</button>';
}

function syncbooking_tc_ajax_toggle_page_section() {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		wp_send_json_error( 'forbidden', 403 );
	}
	check_ajax_referer( 'sbt_toggle_page_section', 'nonce' );

	$page = isset( $_POST['page'] ) ? sanitize_key( wp_unslash( $_POST['page'] ) ) : '';
	$section = isset( $_POST['section'] ) ? sanitize_key( wp_unslash( $_POST['section'] ) ) : '';
	if ( '' === $page || '' === $section ) {
		wp_send_json_error( __( 'Invalid section.', 'syncbooking' ) );
	}

	$key = syncthemehosp_active_subtheme_key();
	$now_hidden = false;

	// See the matching comment in syncbooking_tc_ajax_toggle_home_section() - verify the
	// write actually stuck (update_option() on this shared option can lose a
	// concurrent write) and retry a couple of times instead of silently
	// reverting.
	for ( $attempt = 0; $attempt < 3; $attempt++ ) {
		wp_cache_delete( SYNCTHEMEHOSP_OPTION, 'options' );
		$options = syncthemehosp_get_options();
		$hidden = syncthemehosp_hidden_page_sections( $page, $key );
		$index = array_search( $section, $hidden, true );
		if ( false !== $index ) {
			array_splice( $hidden, $index, 1 );
			$now_hidden = false;
		} else {
			$hidden[] = $section;
			$now_hidden = true;
		}
		if ( ! isset( $options['hidden_page_sections'] ) || ! is_array( $options['hidden_page_sections'] ) ) {
			$options['hidden_page_sections'] = array();
		}
		if ( ! isset( $options['hidden_page_sections'][ $key ] ) || ! is_array( $options['hidden_page_sections'][ $key ] ) ) {
			$options['hidden_page_sections'][ $key ] = array();
		}
		$options['hidden_page_sections'][ $key ][ $page ] = array_values( $hidden );
		update_option( SYNCTHEMEHOSP_OPTION, $options );

		wp_cache_delete( SYNCTHEMEHOSP_OPTION, 'options' );
		if ( in_array( $section, syncthemehosp_hidden_page_sections( $page, $key ), true ) === $now_hidden ) {
			break;
		}
		usleep( 60000 );
	}

	wp_send_json_success( array( 'hidden' => $now_hidden ) );
}

function syncbooking_tc_page_button_toggle( $page, $button_key, $label ) {
	if ( ! syncbooking_tc_visual_meta_editor_enabled() ) {
		return '';
	}
	$hidden = syncthemehosp_is_page_button_hidden( $page, $button_key );
	if ( $hidden ) {
		/* translators: %s: name of the button on the page. */
		$title = sprintf( __( 'Show button: %s', 'syncbooking' ), $label );
	} else {
		/* translators: %s: name of the button on the page. */
		$title = sprintf( __( 'Hide button: %s', 'syncbooking' ), $label );
	}
	// Icon reflects current STATE (visible = eye, hidden = crossed-out), same
	// reasoning as syncbooking_tc_home_button_toggle().
	return '<button type="button" class="sbt-btn-toggle" data-sbt-page="' . esc_attr( sanitize_key( $page ) ) . '" data-sbt-btn="' . esc_attr( sanitize_key( $button_key ) ) . '" aria-label="' . esc_attr( $title ) . '" title="' . esc_attr( $title ) . '">' . ( $hidden ? '&#128683;' : '&#128065;' ) . '</button>';
}

function syncbooking_tc_ajax_toggle_page_button() {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		wp_send_json_error( 'forbidden', 403 );
	}
	check_ajax_referer( 'sbt_toggle_page_button', 'nonce' );

	$page = isset( $_POST['page'] ) ? sanitize_key( wp_unslash( $_POST['page'] ) ) : '';
	$button = isset( $_POST['button'] ) ? sanitize_key( wp_unslash( $_POST['button'] ) ) : '';
	if ( '' === $page || '' === $button ) {
		wp_send_json_error( __( 'Invalid button.', 'syncbooking' ) );
	}

	$key = syncthemehosp_active_subtheme_key();
	$now_hidden = false;

	// See the matching comment in syncbooking_tc_ajax_toggle_home_section() - verify the
	// write actually stuck (update_option() on this shared option can lose a
	// concurrent write) and retry a couple of times instead of silently
	// reverting.
	for ( $attempt = 0; $attempt < 3; $attempt++ ) {
		wp_cache_delete( SYNCTHEMEHOSP_OPTION, 'options' );
		$options = syncthemehosp_get_options();
		$hidden = syncthemehosp_hidden_page_buttons( $page, $key );
		$index = array_search( $button, $hidden, true );
		if ( false !== $index ) {
			array_splice( $hidden, $index, 1 );
			$now_hidden = false;
		} else {
			$hidden[] = $button;
			$now_hidden = true;
		}
		if ( ! isset( $options['hidden_page_buttons'] ) || ! is_array( $options['hidden_page_buttons'] ) ) {
			$options['hidden_page_buttons'] = array();
		}
		if ( ! isset( $options['hidden_page_buttons'][ $key ] ) || ! is_array( $options['hidden_page_buttons'][ $key ] ) ) {
			$options['hidden_page_buttons'][ $key ] = array();
		}
		$options['hidden_page_buttons'][ $key ][ $page ] = array_values( $hidden );
		update_option( SYNCTHEMEHOSP_OPTION, $options );

		wp_cache_delete( SYNCTHEMEHOSP_OPTION, 'options' );
		if ( in_array( $button, syncthemehosp_hidden_page_buttons( $page, $key ), true ) === $now_hidden ) {
			break;
		}
		usleep( 60000 );
	}

	wp_send_json_success( array( 'hidden' => $now_hidden ) );
}

function syncbooking_tc_visual_meta_editor_allowed_roots() {
	return array( 'C', 'TEXT', 'SITE', 'NAV', 'HOUSE_CARDS', 'SERVICES', 'EXPERIENCES', 'post' );
}

function syncbooking_tc_visual_meta_editor_allowed_path( $path ) {
	$path = (string) $path;
	if ( ! preg_match( '/^[A-Za-z0-9_.-]+$/', $path ) ) {
		return false;
	}

	$root = strtok( $path, '.' );
	return in_array( $root, syncbooking_tc_visual_meta_editor_allowed_roots(), true );
}

function syncbooking_tc_vfe( $path, $value, $args = array() ) {
	if ( ! syncbooking_tc_visual_meta_editor_enabled() || ! syncbooking_tc_visual_meta_editor_allowed_path( $path ) ) {
		return $value;
	}

	$defaults = array(
		'multiline' => false,
		'context'   => '',
		'type'      => 'text',
	);
	$args = wp_parse_args( $args, $defaults );
	$tag = $args['multiline'] ? 'span' : 'span';

	return '<' . $tag . ' class="sbt-vfe-field" data-sbt-vfe-path="' . esc_attr( $path ) . '" data-sbt-vfe-multiline="' . ( $args['multiline'] ? '1' : '0' ) . '" data-sbt-vfe-type="' . esc_attr( $args['type'] ) . '" data-sbt-vfe-value="' . esc_attr( $value ) . '" data-sbt-vfe-context="' . esc_attr( $args['context'] ) . '">' . $value . '<button type="button" class="sbt-vfe-edit" aria-label="' . esc_attr__( 'Edit field', 'syncbooking' ) . '">&#9998;</button></' . $tag . '>';
}

function syncbooking_tc_vfe_control( $path, $value, $label = '', $type = 'text', $extra_class = '', $reload = false ) {
	if ( '' === (string) $label ) {
		$label = __( 'Edit', 'syncbooking' );
	}
	if ( ! syncbooking_tc_visual_meta_editor_enabled() || ! syncbooking_tc_visual_meta_editor_allowed_path( $path ) ) {
		return '';
	}

	if ( 'url' === $type ) {
		$value = syncbooking_tc_editable_url_value( $value );
	}

	$class = 'sbt-vfe-field sbt-vfe-control' . ( $extra_class ? ' ' . $extra_class : '' );

	return '<span class="' . esc_attr( $class ) . '" data-sbt-vfe-path="' . esc_attr( $path ) . '" data-sbt-vfe-multiline="0" data-sbt-vfe-type="' . esc_attr( $type ) . '" data-sbt-vfe-value="' . esc_attr( $value ) . '" data-sbt-vfe-reload="' . ( $reload ? '1' : '0' ) . '"><span class="sbt-vfe-control-label">' . esc_html( $label ) . '</span><button type="button" class="sbt-vfe-edit" aria-label="' . esc_attr( $label ) . '">&#9998;</button></span>';
}

function syncbooking_tc_vfe_is_gallery_item_path( $path ) {
	return (bool) preg_match( '/(?:^|\.)(?:gallery\d*|album\d*|imgs\d*|[A-Za-z0-9_]*_gallery|[A-Za-z0-9_]*_album|[A-Za-z0-9_]*_imgs)\.\d+$/', (string) $path );
}

function syncbooking_tc_visual_meta_editor_save() {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		wp_send_json_error( __( 'You are not allowed to do this.', 'syncbooking' ) );
	}

	check_ajax_referer( 'sbt_vfe_save', 'nonce' );

	$path = isset( $_POST['path'] ) ? sanitize_text_field( wp_unslash( $_POST['path'] ) ) : '';
	if ( ! syncbooking_tc_visual_meta_editor_allowed_path( $path ) ) {
		wp_send_json_error( __( 'This field cannot be edited here.', 'syncbooking' ) );
	}

	$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
	$type = isset( $_POST['type'] ) ? sanitize_key( wp_unslash( $_POST['type'] ) ) : 'text';
	$raw_value = isset( $_POST['value'] ) ? wp_unslash( $_POST['value'] ) : '';

	// A post's own title writes straight to post_title (the canonical field WP
	// admin, SEO plugins, etc. all read), instead of going through the theme's
	// options overrides like every other VFE field.
	if ( $post_id && 'post.' . $post_id . '.title' === $path ) {
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			wp_send_json_error( __( 'You are not allowed to edit this post.', 'syncbooking' ) );
		}

		$title = sanitize_text_field( $raw_value );
		wp_update_post( array( 'ID' => $post_id, 'post_title' => $title ) );
		wp_send_json_success( array( 'value' => $title ) );
	}

	// Likewise, an article's hero banner is read back on single.php from its
	// own dedicated postmeta key (_sbt_article_hero - also written by the
	// article importer/generator), not from the generic per-path VFE meta key
	// below. Writing there instead of the generic key keeps the save visible
	// on reload; it was previously falling through to the generic path, whose
	// key single.php never reads, so the edit silently had no visible effect.
	if ( $post_id && 'post.' . $post_id . '.banner' === $path ) {
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			wp_send_json_error( __( 'You are not allowed to edit this post.', 'syncbooking' ) );
		}

		$banner = esc_url_raw( $raw_value );
		update_post_meta( $post_id, '_syncthemehosp_article_hero', $banner );
		wp_send_json_success( array( 'value' => $banner ) );
	}

	if ( 'url' === $type ) {
		$value = syncbooking_tc_sanitize_editable_url( $raw_value );
	} elseif ( 'video' === $type && preg_match( '/^[A-Za-z0-9][A-Za-z0-9._-]*\.(?:mp4|m4v|webm|ogv|mov)$/i', trim( (string) $raw_value ) ) ) {
		// A file of the subtheme's own video folder (the default hero video is
		// "masseria.mp4") is stored as a bare name, which the templates resolve
		// to the imported file. esc_url_raw() would turn it into
		// "http://masseria.mp4", an address that never loads.
		$value = trim( (string) $raw_value );
	} elseif ( 'image' === $type || 'video' === $type ) {
		$value = esc_url_raw( $raw_value );
	} elseif ( 'gallery' === $type ) {
		$urls = preg_split( '/\r\n|\r|\n/', (string) $raw_value );
		$urls = array_filter( array_map( 'esc_url_raw', array_map( 'trim', $urls ) ) );
		$value = implode( "\n", $urls );
	} elseif ( 'richtext' === $type ) {
		// Fields with the bold/italic/underline toolbar (contenteditable on the
		// front end) - allow only inline emphasis tags, nothing structural.
		$value = wp_kses( $raw_value, array(
			'b'      => array(),
			'strong' => array(),
			'i'      => array(),
			'em'     => array(),
			'u'      => array(),
			'br'     => array(),
		) );
	} else {
		// Text/heading fields have no rich-text toolbar on the front end (plain
		// <input>/<textarea> only), so there is no legitimate reason to accept
		// HTML here. Block tags and script content entirely, keeping only a
		// bare <br> for the rare heading that intentionally forces a line break -
		// its class attribute is kept too, since some headings use a
		// responsive class (e.g. sbtw-br-desk) to hide the break on mobile.
		$value = wp_kses( $raw_value, array( 'br' => array( 'class' => true ) ) );
	}
	$options = syncthemehosp_get_options();
	$key = syncthemehosp_active_subtheme_key();
	$language = isset( $_POST['language'] ) ? sanitize_key( wp_unslash( $_POST['language'] ) ) : syncbooking_tc_current_content_language();
	$language = in_array( $language, syncbooking_tc_enabled_languages(), true ) ? $language : 'en';
	if ( $post_id ) {
		update_post_meta( $post_id, '_syncthemehosp_visual_meta_' . sanitize_key( str_replace( '.', '_', $path ) ), $value );
	}

	if ( ! isset( $options['overrides'][ $key ] ) || ! is_array( $options['overrides'][ $key ] ) ) {
		$options['overrides'][ $key ] = array();
	}
	if ( ! isset( $options['overrides'][ $key ]['_languages'] ) || ! is_array( $options['overrides'][ $key ]['_languages'] ) ) {
		$options['overrides'][ $key ]['_languages'] = array();
	}
	if ( ! isset( $options['overrides'][ $key ]['_languages'][ $language ] ) || ! is_array( $options['overrides'][ $key ]['_languages'][ $language ] ) ) {
		$options['overrides'][ $key ]['_languages'][ $language ] = array();
	}

	$options['overrides'][ $key ]['_languages'][ $language ][ $path ] = $value;
	update_option( SYNCTHEMEHOSP_OPTION, $options );

	wp_send_json_success( array( 'value' => $value ) );
}

/**
 * The look and behaviour of the theme's page fields (media pickers,
 * galleries, link pickers), wherever those fields are shown: the editor of a
 * theme page here, and the SyncBooking plugin's screens, which draw the same
 * fields and load these files through this function.
 */
function syncbooking_tc_enqueue_admin_field_assets() {
	$version = syncbooking_PLUGIN_VERSION;
	wp_enqueue_media();
	wp_enqueue_style( 'syncbooking-admin-editor', syncbooking_PLUGIN_URL . 'admin/css/admin-editor.css', array(), $version );
	wp_enqueue_script( 'syncbooking-admin-editor', syncbooking_PLUGIN_URL . 'admin/js/admin-editor.js', array( 'jquery', 'jquery-ui-sortable' ), $version, true );
	wp_add_inline_script(
		'syncbooking-admin-editor',
		'window.sbtAdminEditor = ' . wp_json_encode(
			array(
				'i18n' => array(
					'select_image'      => __( 'Select image', 'syncbooking' ),
					'image_selected'    => __( 'Image selected.', 'syncbooking' ),
					'replace_image'     => __( 'Replace image', 'syncbooking' ),
					'no_image_selected' => __( 'No image selected.', 'syncbooking' ),
					'choose_image'      => __( 'Choose image', 'syncbooking' ),
					'select_images'     => __( 'Select images', 'syncbooking' ),
				),
			)
		) . ';',
		'before'
	);
}

function syncbooking_tc_enqueue_admin_assets( $hook ) {
	if ( 'edit.php' === $hook ) {
		$post_type = isset( $_GET['post_type'] ) ? sanitize_key( wp_unslash( $_GET['post_type'] ) ) : 'post'; // phpcs:ignore WordPress.Security.NonceVerification
		if ( 'post' === $post_type ) {
			wp_enqueue_style( 'syncbooking-admin-posts', syncbooking_PLUGIN_URL . 'admin/css/admin-posts.css', array(), syncbooking_PLUGIN_VERSION );
		}
		return;
	}
	if ( 'post.php' === $hook || 'post-new.php' === $hook ) {
		syncbooking_tc_enqueue_admin_field_assets();
	}
}

/**
 * Marks the editor screen of a theme page: its content lives in the theme's
 * own fields below, so admin-editor.css hides the standard editor box there.
 */
function syncbooking_tc_admin_body_class( $classes ) {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || 'page' !== $screen->post_type || 'post' !== $screen->base ) {
		return $classes;
	}
	$post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
	if ( $post_id && syncbooking_tc_is_theme_page_post( $post_id ) ) {
		$classes .= ' sbt-theme-page-screen';
	}
	return $classes;
}

function syncbooking_tc_page_content_key( $slug ) {
	$pages = syncthemehosp_page_templates();
	if ( isset( $pages[ $slug ] ) ) {
		return isset( $pages[ $slug ]['content_key'] ) ? $pages[ $slug ]['content_key'] : $slug;
	}

	return '';
}

function syncbooking_tc_page_editor_sections( $slug, $data ) {
	$content_key = syncbooking_tc_page_content_key( $slug );
	$sections = array();

	if ( $content_key && isset( $data['C'][ $content_key ] ) ) {
		$sections = array_merge( $sections, syncbooking_tc_content_editor_sections( $content_key, $data['C'][ $content_key ] ) );
	}

	$theme = syncthemehosp_active_subtheme_key();
	if ( 'home' === $slug ) {
		$home_image_keys = 'theme01' === $theme
			? array( 'welcome', 'a1', 'a5', 'room', 'room2', 'garden', 'villa', 'apulian_table', 'jacuzzi_detail', 'room_detail' )
			: array( 'welcome', 'band', 'teaser_hospitality', 'teaser_wedding', 'teaser_events', 'exp_massage', 'exp_boat', 'exp_cooking', 'exp_dinner' );
		$home_images = array();
		foreach ( $home_image_keys as $image_key ) {
			if ( isset( $data['IMG'][ $image_key ] ) ) {
				$home_images[ $image_key ] = $data['IMG'][ $image_key ];
			}
		}
		if ( $home_images ) {
			$sections['IMG'] = array( 'title' => __( 'Home images', 'syncbooking' ), 'value' => $home_images );
		}

		$video_key = 'theme01' === $theme ? 'vimeo' : 'youtube';
		if ( isset( $data['SITE'][ $video_key ] ) ) {
			$sections['SITE'] = array( 'title' => __( 'Home video', 'syncbooking' ), 'value' => array( $video_key => $data['SITE'][ $video_key ] ) );
		}
	}

	if ( 'theme02' === $theme && 'home' !== $slug ) {
		$page_image_keys = array(
			'hospitality'         => array( 'hosp_hero', 'teaser_hospitality', 'exp_massage', 'exp_boat', 'exp_cooking', 'exp_dinner' ),
			'events-weddings'     => array( 'events_hero', 'teaser_wedding', 'partys_hero', 'band' ),
			'wedding-in-masseria' => array( 'wedding_hero', 'events_hero' ),
			'partys-meeting'      => array( 'partys_hero', 'band' ),
			'surroundings'        => array( 'surr_hero', 'band' ),
			'contacts'            => array( 'contacts_hero' ),
		);
		if ( isset( $page_image_keys[ $slug ] ) ) {
			$page_images = array();
			foreach ( $page_image_keys[ $slug ] as $image_key ) {
				if ( isset( $data['IMG'][ $image_key ] ) ) {
					$page_images[ $image_key ] = $data['IMG'][ $image_key ];
				}
			}
			if ( $page_images ) {
				$sections['IMG'] = array( 'title' => __( 'Page images', 'syncbooking' ), 'value' => $page_images );
			}
		}
	}

	if ( 'theme01' === $theme ) {
		if ( in_array( $slug, array( 'home', 'houses' ), true ) && ! empty( $data['HOUSE_CARDS'] ) ) {
			$sections['HOUSE_CARDS'] = array( 'title' => __( 'House cards', 'syncbooking' ), 'value' => $data['HOUSE_CARDS'] );
		}
		if ( 'home' === $slug && ! empty( $data['SERVICES'] ) ) {
			$sections['SERVICES'] = array( 'title' => __( 'Services', 'syncbooking' ), 'value' => $data['SERVICES'] );
		}
		$pages = syncthemehosp_page_templates();
		$is_house_detail = isset( $pages[ $slug ]['content_key'] ) && 0 === strpos( $pages[ $slug ]['content_key'], 'house' ) && 'houses' !== $slug;
		if ( ( $is_house_detail || in_array( $slug, array( 'home', 'price-and-condition' ), true ) ) && ! empty( $data['TEXT'] ) ) {
			$sections['TEXT'] = array( 'title' => __( 'Fixed texts used on this page', 'syncbooking' ), 'value' => $data['TEXT'] );
		}
		if ( 'contacts' === $slug ) {
			if ( ! empty( $data['TEXT'] ) ) {
				$form_text = array_intersect_key( $data['TEXT'], array_flip( array( 'form_name', 'form_email', 'form_dates', 'form_dates_placeholder', 'form_message', 'form_send', 'form_result', 'chat_whatsapp', 'address', 'phone', 'email' ) ) );
				if ( $form_text ) {
					$sections['TEXT.form'] = array( 'path' => 'TEXT', 'title' => __( 'Contact form', 'syncbooking' ), 'value' => $form_text );
				}
			}
			if ( ! empty( $data['SITE'] ) ) {
				$contact_site = array_intersect_key( $data['SITE'], array_flip( array( 'address', 'address_line_1', 'address_line_2', 'address_line_3', 'map', 'map_embed', 'phone1', 'phone1_t', 'phone2', 'phone2_t', 'email', 'wa' ) ) );
				if ( $contact_site ) {
					$sections['SITE.contacts'] = array( 'path' => 'SITE', 'title' => __( 'Contacts and map', 'syncbooking' ), 'value' => $contact_site );
				}
			}
		}
	}

	if ( 'theme02' === $theme ) {
		if ( 'home' === $slug && ! empty( $data['EXPERIENCES'] ) ) {
			$sections['EXPERIENCES'] = array( 'title' => __( 'Home experiences', 'syncbooking' ), 'value' => $data['EXPERIENCES'] );
		}
		if ( 'hospitality' === $slug ) {
			if ( ! empty( $data['SERVICES'] ) ) $sections['SERVICES'] = array( 'title' => __( 'Hospitality services', 'syncbooking' ), 'value' => $data['SERVICES'] );
			if ( ! empty( $data['GALLERY'] ) ) $sections['GALLERY'] = array( 'title' => __( 'Hospitality gallery', 'syncbooking' ), 'value' => $data['GALLERY'] );
		}
		if ( 'wedding-in-masseria' === $slug && ! empty( $data['WEDDING_GALLERY'] ) ) {
			$sections['WEDDING_GALLERY'] = array( 'title' => __( 'Wedding gallery', 'syncbooking' ), 'value' => $data['WEDDING_GALLERY'] );
		}
	}

	return $sections;
}

function syncbooking_tc_content_editor_sections( $content_key, $content ) {
	$path = 'C.' . $content_key;
	$sections = array();
	$groups = array(
		'hero'      => array( 'title' => __( 'Hero / banner', 'syncbooking' ), 'keys' => array( 'title', 'over', 'h1', 'hero_over', 'hero_h1', 'hero_sub', 'banner' ) ),
		'intro'     => array( 'title' => __( 'Introduction', 'syncbooking' ), 'keys' => array( 'welcome_over', 'welcome_h2', 'welcome_p1', 'welcome_p2', 'intro_over', 'intro_h2', 'intro_p', 'lead', 'p' ) ),
		'houses'    => array( 'title' => __( 'Houses section', 'syncbooking' ), 'keys' => array( 'houses_over', 'houses_h2', 'houses_p' ) ),
		'services'  => array( 'title' => __( 'Services section', 'syncbooking' ), 'keys' => array( 'services_over', 'services_h2' ) ),
		'gallery'   => array( 'title' => __( 'Gallery', 'syncbooking' ), 'keys' => array( 'gallery_over', 'gallery_h2', 'gallery', 'welcome_gallery', 'overview_gallery', 'wellness_gallery', 'spa_gallery', 'experience_gallery' ) ),
		'cards'     => array( 'title' => __( 'Cards / lists', 'syncbooking' ), 'keys' => array( 'cards', 'offers', 'feat_rows', 'amenities', 'included', 'specs' ) ),
		'band'      => array( 'title' => __( 'Band section', 'syncbooking' ), 'keys' => array( 'band_over', 'band_h2', 'band_p', 'band_bg' ) ),
		'offers'    => array( 'title' => __( 'Offers section', 'syncbooking' ), 'keys' => array( 'offers_over', 'offers_h2', 'offers_p' ) ),
		'brochure'  => array( 'title' => __( 'Brochure (PDF and link)', 'syncbooking' ), 'keys' => array( 'brochure_title', 'brochures' ) ),
		'form'      => array( 'title' => __( 'Form note', 'syncbooking' ), 'keys' => array( 'form_note' ) ),
		'cta'       => array( 'title' => __( 'Call to action', 'syncbooking' ), 'keys' => array( 'cta_over', 'cta_h2', 'cta_p', 'cta_btn', 'cta_url', 'cta_bg' ) ),
	);
	$used = array();

	foreach ( $groups as $group_key => $group ) {
		$value = array();
		foreach ( $group['keys'] as $key ) {
			if ( array_key_exists( $key, $content ) ) {
				$value[ $key ] = $content[ $key ];
				$used[ $key ] = true;
			}
		}

		if ( $value ) {
			$sections[ $path . '.' . $group_key ] = array(
				'path'  => $path,
				'title' => $group['title'],
				'value' => $value,
			);
		}
	}

	$remaining = array_diff_key( $content, $used );
	if ( $remaining ) {
		$sections[ $path . '.other' ] = array(
			'path'  => $path,
			'title' => __( 'Other content', 'syncbooking' ),
			'value' => $remaining,
		);
	}

	return $sections;
}

function syncbooking_tc_add_page_editor_metabox() {
	add_meta_box(
		'sbt-page-content',
		__( 'SyncBooking - page content', 'syncbooking' ),
		'syncbooking_tc_render_page_editor_metabox',
		'page',
		'normal',
		'high'
	);
}

function syncbooking_tc_theme_page_public_url( $slug, $language = '' ) {
	$language = '' === $language ? syncbooking_tc_current_content_language() : sanitize_key( $language );
	$page_slug = syncbooking_tc_language_page_slug( $slug, $language );
	if ( 'home' === $slug && syncbooking_tc_default_language() === $language ) {
		return home_url( '/' );
	}

	$page = syncbooking_tc_theme_page_post( $slug, $language );
	return $page ? get_permalink( $page ) : home_url( '/' . $page_slug . '/' );
}

function syncbooking_tc_theme_page_post( $slug, $language = 'en' ) {
	$slug = sanitize_title( $slug );
	$language = sanitize_key( $language );
	$posts = get_posts( array(
		'post_type'      => 'page',
		'post_status'    => 'any',
		'posts_per_page' => 1,
		'meta_query'     => array(
			array(
				'key'   => '_syncthemehosp_base_slug',
				'value' => $slug,
			),
			array(
				'key'   => '_syncthemehosp_language',
				'value' => $language,
			),
		),
	) );

	if ( $posts ) {
		return $posts[0];
	}

	return get_page_by_path( syncbooking_tc_language_page_slug( $slug, $language ) );
}

function syncbooking_tc_page_editor_language_tabs( $post_id, $slug, $active_language ) {
	$languages = syncbooking_tc_enabled_languages();
	if ( count( $languages ) < 2 ) {
		return;
	}

	echo '<div class="sbt-actions" style="margin:12px 0 18px;">';
	foreach ( $languages as $language ) {
		$url = add_query_arg( 'edit_lang', $language, get_edit_post_link( $post_id, '' ) );
		echo '<a class="button ' . ( $active_language === $language ? 'button-primary' : '' ) . '" href="' . esc_url( $url ) . '">' . esc_html( strtoupper( $language ) ) . '</a>';
	}
	echo '</div>';
}

function syncbooking_tc_render_page_editor_metabox( $post ) {
	wp_nonce_field( 'sbt_page_save', 'sbt_page_nonce' );

	$slug = syncthemehosp_page_base_slug_for_post( $post->ID );
	$edit_language = syncbooking_tc_current_content_language();
	$pages = syncthemehosp_page_templates();
	if ( ! isset( $pages[ $slug ] ) ) {
		echo '<p>' . wp_kses( __( 'This page does not belong to the active subtheme. Choose a design from <strong>Appearance &gt; Customize &gt; SyncBooking Hospitality</strong> or use a theme page slug.', 'syncbooking' ), array( 'strong' => array() ) ) . '</p>';
		return;
	}

	$data = syncthemehosp_load_active_data();
	$sections = syncbooking_tc_page_editor_sections( $slug, $data );
	$overrides = syncbooking_tc_active_overrides( $edit_language );

	echo '<p>' . sprintf(
		/* translators: 1: page title. 2: subtheme name. 3: language code, for example IT. */
		esc_html__( 'Unified editor for page %1$s of subtheme %2$s - language %3$s.', 'syncbooking' ),
		'<strong>' . esc_html( $pages[ $slug ]['title'] ) . '</strong>',
		'<strong>' . esc_html( syncthemehosp_active_subtheme()['label'] ) . '</strong>',
		'<strong>' . esc_html( strtoupper( $edit_language ) ) . '</strong>'
	) . '</p>';
	syncbooking_tc_page_editor_language_tabs( $post->ID, $slug, $edit_language );
	echo '<input type="hidden" name="sbt_page_slug" value="' . esc_attr( $slug ) . '">';
	echo '<input type="hidden" name="sbt_edit_language" value="' . esc_attr( $edit_language ) . '">';

	echo '<div class="sbt-page-editor-layout">';
	foreach ( $sections as $path => $section ) {
		echo '<div class="sbt-preview-section">';
		echo '<div class="sbt-preview-section__editor">';
		syncbooking_tc_render_admin_fields( $section['path'] ?? $path, $section['value'], $overrides, $section['title'] );
		echo '</div>';
		echo '</div>';
	}
	echo '</div>';
}

function syncbooking_tc_save_page_editor_metabox( $post_id ) {
	if ( ! isset( $_POST['sbt_page_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sbt_page_nonce'] ) ), 'sbt_page_save' ) ) {
		return;
	}

	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}

	if ( ! current_user_can( 'edit_page', $post_id ) ) {
		return;
	}

	if ( ! isset( $_POST['sbt_page_slug'], $_POST[ SYNCTHEMEHOSP_OPTION ]['overrides'] ) || ! is_array( $_POST[ SYNCTHEMEHOSP_OPTION ]['overrides'] ) ) {
		return;
	}

	$slug = sanitize_title( wp_unslash( $_POST['sbt_page_slug'] ) );
	$edit_language = isset( $_POST['sbt_edit_language'] ) ? sanitize_key( wp_unslash( $_POST['sbt_edit_language'] ) ) : 'en';
	$edit_language = in_array( $edit_language, syncbooking_tc_enabled_languages(), true ) ? $edit_language : 'en';
	$pages = syncthemehosp_page_templates();
	if ( ! isset( $pages[ $slug ] ) ) {
		return;
	}

	$options = syncthemehosp_get_options();
	$key = syncthemehosp_active_subtheme_key();
	if ( ! isset( $options['overrides'] ) || ! is_array( $options['overrides'] ) ) {
		$options['overrides'] = array();
	}
	if ( ! isset( $options['overrides'][ $key ] ) || ! is_array( $options['overrides'][ $key ] ) ) {
		$options['overrides'][ $key ] = array();
	}
	if ( ! isset( $options['overrides'][ $key ]['_languages'] ) || ! is_array( $options['overrides'][ $key ]['_languages'] ) ) {
		$options['overrides'][ $key ]['_languages'] = array();
	}
	if ( ! isset( $options['overrides'][ $key ]['_languages'][ $edit_language ] ) || ! is_array( $options['overrides'][ $key ]['_languages'][ $edit_language ] ) ) {
		$options['overrides'][ $key ]['_languages'][ $edit_language ] = array();
	}

	$data = syncthemehosp_load_active_data();
	$allowed_sections = syncbooking_tc_page_editor_sections( $slug, $data );
	$allowed_prefixes = array();
	foreach ( $allowed_sections as $section_key => $section ) {
		$allowed_prefixes[] = $section['path'] ?? $section_key;
	}
	$allowed_prefixes = array_unique( $allowed_prefixes );

	foreach ( $_POST[ SYNCTHEMEHOSP_OPTION ]['overrides'] as $path => $value ) {
		$path = sanitize_text_field( wp_unslash( $path ) );
		$allowed = false;
		foreach ( $allowed_prefixes as $prefix ) {
			if ( $path === $prefix || 0 === strpos( $path, $prefix . '.' ) ) {
				$allowed = true;
				break;
			}
		}

		if ( $allowed && is_string( $value ) ) {
			$options['overrides'][ $key ]['_languages'][ $edit_language ][ $path ] = syncbooking_tc_sanitize_editable_override( $path, $value );
		}
	}

	update_option( SYNCTHEMEHOSP_OPTION, $options );
	syncbooking_tc_sync_custom_house_pages();
}

function syncbooking_tc_map_embed_rejected_notice() {
	$uid = get_current_user_id();
	if ( ! $uid || ! get_transient( 'sbt_map_embed_rejected_' . $uid ) ) {
		return;
	}
	delete_transient( 'sbt_map_embed_rejected_' . $uid );
	echo '<div class="notice notice-error is-dismissible"><p>' . wp_kses(
		__( '<strong>Map Embed not saved:</strong> the link must be in the Google Maps embed format (it has to contain <code>output=embed</code>) - a normal share link does not work as an iframe. Example: <code>https://www.google.com/maps?q=Place+Name&amp;output=embed</code>. The previous value was kept.', 'syncbooking' ),
		array( 'strong' => array(), 'code' => array() )
	) . '</p></div>';
}

function syncbooking_tc_unique_page_slug( $base_slug ) {
	$base_slug = sanitize_title( $base_slug );
	$base_slug = $base_slug ? $base_slug : 'house-custom';
	$pages = syncthemehosp_page_templates();
	$slug = $base_slug;
	$index = 2;

	while ( isset( $pages[ $slug ] ) || get_page_by_path( $slug ) ) {
		$slug = $base_slug . '-' . $index;
		$index++;
	}

	return $slug;
}

/**
 * Follow a unit's new title with the address of its pages. Only the pages the
 * theme owns for that unit are renamed: a page that just sits at the old
 * address belongs to the owner and keeps its name. $content_key is kept for
 * the callers; the lookup no longer needs it.
 */
function syncbooking_tc_update_generated_unit_page_slugs( $old_slug, $new_slug, $content_key = '' ) {
	foreach ( syncbooking_tc_enabled_languages() as $language ) {
		$new_page_slug = syncbooking_tc_language_page_slug( $new_slug, $language );
		$new_post_name = false !== strpos( $new_page_slug, '/' ) ? basename( $new_page_slug ) : $new_page_slug;

		foreach ( syncbooking_tc_owned_theme_page_ids( $old_slug, $language ) as $page_id ) {
			wp_update_post( array(
				'ID'        => $page_id,
				'post_name' => $new_post_name,
			) );
			update_post_meta( $page_id, '_syncthemehosp_base_slug', sanitize_title( $new_slug ) );
		}
	}
}

function syncbooking_tc_sync_custom_house_pages() {
	$subtheme = syncthemehosp_active_subtheme_key();
	if ( ! in_array( $subtheme, array( 'theme01', 'theme02', 'theme03' ), true ) ) {
		return;
	}

	$options = syncthemehosp_get_options();
	$current = isset( $options['custom_house_pages'][ $subtheme ] ) && is_array( $options['custom_house_pages'][ $subtheme ] ) ? array_values( $options['custom_house_pages'][ $subtheme ] ) : array();

	// Every page trashed below is looked up through the ownership meta the
	// theme wrote when it created it (syncbooking_tc_trash_owned_theme_pages()),
	// never through its address: a page of the owner's own called "houses" or
	// "rooms" stays where it is, whatever the rental mode.
	if ( syncthemehosp_is_entire_rental_mode( $subtheme ) ) {
		foreach ( $current as $removed ) {
			if ( ! empty( $removed['slug'] ) ) {
				foreach ( syncbooking_tc_enabled_languages() as $language ) {
					syncbooking_tc_trash_owned_theme_pages( $removed['slug'], $language );
				}
			}
		}
		$listing_slugs = array_unique( array_filter( array( 'houses', 'house', 'rooms', 'units', 'apartments', syncbooking_tc_unit_listing_slug( $subtheme ) ) ) );
		foreach ( $listing_slugs as $listing_slug ) {
			foreach ( syncbooking_tc_enabled_languages() as $language ) {
				syncbooking_tc_trash_owned_theme_pages( $listing_slug, $language );
			}
		}
		$options['custom_house_pages'][ $subtheme ] = array();
		update_option( SYNCTHEMEHOSP_OPTION, $options );
		syncbooking_tc_create_theme_pages();
		return;
	}

	$unit_label = syncbooking_tc_unit_label_for_subtheme( $subtheme );
	$desired_count = syncbooking_tc_desired_unit_count( $subtheme );

	while ( count( $current ) < $desired_count ) {
		$number = count( $current ) + 1;
		$title = syncbooking_tc_unit_default_title( $unit_label, $number );
		$slug = syncbooking_tc_unit_detail_slug( $unit_label, $number );
		$current[] = array(
			'title'       => $title,
			'slug'        => $slug,
			'content_key' => syncthemehosp_unit_content_key( $number ),
			'custom_title' => false,
		);
	}

	while ( count( $current ) > $desired_count ) {
		$removed = array_pop( $current );
		if ( ! empty( $removed['slug'] ) ) {
			foreach ( syncbooking_tc_enabled_languages() as $language ) {
				syncbooking_tc_trash_owned_theme_pages( $removed['slug'], $language );
			}
		}
	}

	$used_slugs = array();
	foreach ( $current as $index => &$house_page ) {
		$number = $index + 1;
		$old_slug = isset( $house_page['slug'] ) ? sanitize_title( $house_page['slug'] ) : '';
		$default_title = syncbooking_tc_unit_default_title( $unit_label, $number );
		$title = ! empty( $house_page['custom_title'] ) && ! empty( $house_page['title'] ) ? wp_strip_all_tags( $house_page['title'] ) : $default_title;
		$new_slug = syncbooking_tc_unit_slug_from_title( $title, $number, $used_slugs );
		$house_page['title'] = $title;
		$house_page['slug'] = $new_slug;
		$house_page['content_key'] = syncthemehosp_unit_content_key( $number );
		$house_page['custom_title'] = $title !== $default_title;

		if ( $old_slug && $old_slug !== $new_slug ) {
			syncbooking_tc_update_generated_unit_page_slugs( $old_slug, $new_slug, $house_page['content_key'] );
		}
	}
	unset( $house_page );

	$options['custom_house_pages'][ $subtheme ] = $current;
	if ( ! empty( $options['disabled_theme_pages'][ $subtheme ] ) && is_array( $options['disabled_theme_pages'][ $subtheme ] ) ) {
		$unit_slugs = array_filter( array_map( function( $page ) {
			return isset( $page['slug'] ) ? sanitize_title( $page['slug'] ) : '';
		}, $current ) );
		$options['disabled_theme_pages'][ $subtheme ] = array_values( array_diff( $options['disabled_theme_pages'][ $subtheme ], $unit_slugs ) );
	}
	update_option( SYNCTHEMEHOSP_OPTION, $options );
	syncbooking_tc_create_theme_pages();
}

/**
 * Display the Contact Form 7 form the site owner picked for $key
 * ('contact'|'weddings') in the theme settings. The theme never creates a form
 * and never touches its mail settings - it only renders and styles it.
 */
function syncbooking_tc_cf7_render( $key ) {
	$key = 'weddings' === $key ? 'weddings' : 'contact';
	if ( ! syncthemehosp_cf7_is_active() ) {
		return false;
	}
	$options = syncthemehosp_get_options();
	$forms   = isset( $options['cf7_forms'] ) && is_array( $options['cf7_forms'] ) ? $options['cf7_forms'] : array();
	// A Contact Form 7 form holds one wording only, so a page language can have
	// a form of its own (e.g. "weddings_it"); without one the main form is used.
	$language = function_exists( 'syncbooking_tc_current_content_language' ) ? syncbooking_tc_current_content_language() : '';
	$id = ( $language && isset( $forms[ $key . '_' . $language ] ) ) ? absint( $forms[ $key . '_' . $language ] ) : 0;
	if ( ! $id || 'wpcf7_contact_form' !== get_post_type( $id ) ) {
		$id = isset( $forms[ $key ] ) ? absint( $forms[ $key ] ) : 0;
	}
	if ( ! $id || 'wpcf7_contact_form' !== get_post_type( $id ) ) {
		return false;
	}

	echo do_shortcode( '[contact-form-7 id="' . absint( $id ) . '"]' );
	return true;
}

function syncbooking_tc_humanize_key( $key ) {
	$labels = array(
		'cta'              => __( 'Call to action', 'syncbooking' ),
		'cta_label'        => __( 'Button text', 'syncbooking' ),
		'cta_url'          => __( 'Button link', 'syncbooking' ),
		'img'              => __( 'Image', 'syncbooking' ),
		'image'            => __( 'Image', 'syncbooking' ),
		'logo'             => __( 'Logo', 'syncbooking' ),
		'logo_foot'        => __( 'Footer logo', 'syncbooking' ),
		'supertitle'       => __( 'Supertitle', 'syncbooking' ),
		'subtitle'         => __( 'Subtitle', 'syncbooking' ),
		'body'             => __( 'Text', 'syncbooking' ),
		'text'             => __( 'Text', 'syncbooking' ),
		'desc'             => __( 'Description', 'syncbooking' ),
		'description'      => __( 'Description', 'syncbooking' ),
		'title'            => __( 'Title', 'syncbooking' ),
		'label'            => __( 'Label', 'syncbooking' ),
		'url'              => __( 'Link', 'syncbooking' ),
		'menu'             => __( 'Menu', 'syncbooking' ),
		'gallery'          => __( 'Gallery', 'syncbooking' ),
		'wedding_gallery'  => __( 'Wedding gallery', 'syncbooking' ),
		'phone'            => __( 'Phone', 'syncbooking' ),
		'email'            => __( 'Email', 'syncbooking' ),
		'address'          => __( 'Address', 'syncbooking' ),
		'whatsapp_label'   => __( 'WhatsApp text', 'syncbooking' ),
		'unit_label'       => __( 'Unit type', 'syncbooking' ),
		'unit_count'       => __( 'Number of units to sell', 'syncbooking' ),
		'rental_mode'      => __( 'Sellable structure', 'syncbooking' ),
		'entire_label'     => __( 'Entire Structure type', 'syncbooking' ),
	);

	$key = strtolower( (string) $key );
	if ( isset( $labels[ $key ] ) ) {
		return $labels[ $key ];
	}

	return ucwords( str_replace( array( '_', '-' ), ' ', (string) $key ) );
}

function syncbooking_tc_friendly_field_label( $label, $path ) {
	$parts = explode( '.', (string) $path );
	$key = '' !== (string) $label ? (string) $label : end( $parts );
	return syncbooking_tc_humanize_key( $key );
}

function syncbooking_tc_field_kind( $path, $value ) {
	$key = basename( str_replace( '.', '/', (string) $path ) );
	$key = strtolower( $key );

	if ( syncbooking_tc_is_gallery_field( $path, $value ) ) {
		return 'gallery';
	}

	if ( syncbooking_tc_is_image_field( $path, $value ) ) {
		return 'image';
	}

	$map = array(
		'h1'       => 'h1',
		'hero_h1'  => 'h1',
		'h2'       => 'h2',
		'intro_h2' => 'h2',
		'houses_h2'=> 'h2',
		'services_h2' => 'h2',
		'band_h2' => 'h2',
		'offers_h2' => 'h2',
		'cta_h2'   => 'h2',
		'title'    => 'title',
		'hero_over'=> 'overline',
		'over'     => 'overline',
		'intro_over' => 'overline',
		'cta_over' => 'overline',
		'label'    => 'label',
		'cta_label'=> 'button',
		'cta_btn'  => 'button',
		'url'      => 'url',
		'cta_url'  => 'url',
		'map'      => 'url',
		'map_embed'=> 'url',
		'unit_count' => 'number',
		'unit_label' => 'select',
		'rental_mode' => 'select',
		'entire_label' => 'select',
	);

	if ( isset( $map[ $key ] ) ) {
		return $map[ $key ];
	}

	if ( is_string( $key ) && preg_match( '/(^|_)url$/', $key ) ) {
		return 'url';
	}

	return 'text';
}

function syncbooking_tc_next_field_alias( $path, $value, &$counters ) {
	$kind = syncbooking_tc_field_kind( $path, $value );
	if ( ! isset( $counters[ $kind ] ) ) {
		$counters[ $kind ] = 0;
	}

	$counters[ $kind ]++;
	return $kind . '_' . $counters[ $kind ];
}

function syncbooking_tc_current_admin_value( $path, $value, $overrides ) {
	$current = array_key_exists( $path, $overrides ) ? $overrides[ $path ] : ( syncthemehosp_is_scalar_list( $value ) ? implode( "\n", $value ) : $value );
	return 'url' === syncbooking_tc_field_kind( $path, $value ) ? syncbooking_tc_editable_url_value( $current ) : $current;
}

function syncbooking_tc_value_lines( $value ) {
	if ( is_array( $value ) ) {
		return array_values( array_filter( array_map( 'strval', $value ) ) );
	}

	return array_values( array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', (string) $value ) ) ) );
}

function syncbooking_tc_is_image_string( $value ) {
	return is_string( $value ) && (bool) preg_match( '/\.(jpe?g|png|gif|webp|avif|svg)(\?.*)?$/i', $value );
}

function syncbooking_tc_is_image_field( $path, $value ) {
	$lower = strtolower( (string) $path );
	$last = basename( str_replace( '.', '/', $lower ) );
	$image_keys = array( 'img', 'image', 'logo', 'logo_foot', 'banner', 'main', 'cta_bg', 'welcome', 'lunch', 'spa', 'villa', 'room', 'room2', 'garden', 'a1', 'a5' );

	if ( in_array( $last, $image_keys, true ) ) {
		return true;
	}

	return syncbooking_tc_is_image_string( $value );
}

function syncbooking_tc_is_gallery_field( $path, $value ) {
	$lower = strtolower( (string) $path );
	if ( false !== strpos( $lower, 'gallery' ) ) {
		return true;
	}

	if ( ! syncthemehosp_is_scalar_list( $value ) ) {
		return false;
	}

	foreach ( $value as $item ) {
		if ( ! syncbooking_tc_is_image_string( $item ) ) {
			return false;
		}
	}

	return true;
}

function syncbooking_tc_render_admin_fields( $path, $value, $overrides, $title = '' ) {
	$counters = array();
	if ( '' !== $title ) {
		echo '<h2 class="sbt-section-title"><span>' . esc_html( $title ) . '</span></h2>';
	}

	if ( is_array( $value ) && ! syncthemehosp_is_scalar_list( $value ) ) {
		echo '<div class="sbt-editor-block">';
		foreach ( $value as $key => $child ) {
			$child_path = '' === $path ? (string) $key : $path . '.' . $key;
			if ( is_array( $child ) && ! syncthemehosp_is_scalar_list( $child ) ) {
				echo '<details open><summary><span class="sbt-section-title"><strong>' . esc_html( syncbooking_tc_humanize_key( $key ) ) . '</strong></span></summary>';
				syncbooking_tc_render_admin_fields( $child_path, $child, $overrides );
				echo '</details>';
			} else {
				syncbooking_tc_render_single_admin_field( $child_path, $key, $child, $overrides, syncbooking_tc_next_field_alias( $child_path, $child, $counters ) );
			}
		}
		echo '</div>';
		return;
	}

	syncbooking_tc_render_single_admin_field( $path, basename( str_replace( '.', '/', $path ) ), $value, $overrides, syncbooking_tc_next_field_alias( $path, $value, $counters ) );
}

function syncbooking_tc_render_single_admin_field( $path, $label, $value, $overrides, $field_alias = '' ) {
	$current = syncbooking_tc_current_admin_value( $path, $value, $overrides );
	$name = SYNCTHEMEHOSP_OPTION . '[overrides][' . $path . ']';
	$friendly_label = syncbooking_tc_friendly_field_label( $label, $path );
	$is_gallery = syncbooking_tc_is_gallery_field( $path, $value );
	$is_image = ! $is_gallery && syncbooking_tc_is_image_field( $path, $current );
	$is_long = is_string( $current ) && ( false !== strpos( $current, "\n" ) || strlen( wp_strip_all_tags( $current ) ) > 90 );
	?>
	<div class="sbt-editor-field">
		<label>
			<?php echo esc_html( $friendly_label ); ?>
		</label>
		<?php if ( 'SITE.unit_label' === $path ) : ?>
			<select name="<?php echo esc_attr( $name ); ?>" class="large-text">
				<?php foreach ( syncthemehosp_unit_label_options() as $value => $label ) : ?>
					<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $current, $value ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
		<?php elseif ( 'SITE.rental_mode' === $path ) : ?>
			<select name="<?php echo esc_attr( $name ); ?>" class="large-text">
				<option value="units" <?php selected( $current, 'units' ); ?>><?php esc_html_e( 'Units to sell (Rooms, Houses)', 'syncbooking' ); ?></option>
				<option value="entire" <?php selected( $current, 'entire' ); ?>><?php esc_html_e( 'Entire Structure', 'syncbooking' ); ?></option>
			</select>
		<?php elseif ( 'SITE.entire_label' === $path ) : ?>
			<select name="<?php echo esc_attr( $name ); ?>" class="large-text">
				<?php foreach ( syncthemehosp_entire_label_options() as $value => $label ) : ?>
					<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $current, $value ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
		<?php elseif ( 'SITE.unit_count' === $path ) : ?>
			<select name="<?php echo esc_attr( $name ); ?>" class="large-text">
				<?php for ( $count = 1; $count <= 20; $count++ ) : ?>
					<option value="<?php echo esc_attr( (string) $count ); ?>" <?php selected( (string) $current, (string) $count ); ?>><?php echo esc_html( (string) $count ); ?></option>
				<?php endfor; ?>
			</select>
		<?php elseif ( $is_gallery ) : ?>
			<?php $gallery_urls = syncbooking_tc_value_lines( $current ); ?>
			<span class="sbt-gallery-control">
				<textarea name="<?php echo esc_attr( $name ); ?>" class="sbt-gallery-value" hidden><?php echo esc_textarea( implode( "\n", $gallery_urls ) ); ?></textarea>
				<span class="sbt-gallery-list">
					<?php foreach ( $gallery_urls as $url ) : ?>
						<span class="sbt-gallery-item" data-url="<?php echo esc_attr( $url ); ?>">
							<button type="button" class="button-link-delete sbt-gallery-remove">x</button>
							<img src="<?php echo esc_url( $url ); ?>" alt="">
						</span>
					<?php endforeach; ?>
				</span>
				<span class="sbt-gallery-empty" <?php echo $gallery_urls ? 'style="display:none;"' : ''; ?>><?php esc_html_e( 'No image selected.', 'syncbooking' ); ?></span>
				<span class="sbt-gallery-actions">
					<button type="button" class="button sbt-gallery-pick"><?php esc_html_e( 'Add images', 'syncbooking' ); ?></button>
				</span>
			</span>
		<?php elseif ( $is_image ) : ?>
			<?php syncbooking_tc_render_image_upload_control( $name, $current ); ?>
		<?php elseif ( 'SITE.map_embed' === $path ) : ?>
			<input type="url" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $current ); ?>" class="large-text" placeholder="https://www.google.com/maps?q=Place+Name&output=embed">
			<p class="description"><?php
			printf(
				/* translators: 1: the word "embed" in bold. 2: the required URL part output=embed. 3: the src="..." attribute. 4: an example embed address. */
				esc_html__( 'Must be a Google Maps %1$s link (the URL has to contain %2$s) - a normal "share" link will not work and will not be saved. In Google Maps: Share > Embed a map > copy just the %3$s URL from the code, or build one as %4$s.', 'syncbooking' ),
				'<strong>embed</strong>',
				'<code>output=embed</code>',
				'<code>src="..."</code>',
				'<code>' . esc_html( 'https://www.google.com/maps?q=Place+Name&output=embed' ) . '</code>'
			);
			?></p>
		<?php elseif ( $is_long ) : ?>
			<textarea name="<?php echo esc_attr( $name ); ?>" rows="4" class="large-text"><?php echo esc_textarea( $current ); ?></textarea>
		<?php elseif ( 'url' === syncbooking_tc_field_kind( $path, $value ) ) : ?>
			<?php syncbooking_tc_render_link_target_control( $name, $current ); ?>
		<?php else : ?>
			<input type="text" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $current ); ?>" class="large-text">
		<?php endif; ?>
	</div>
	<?php
}

/* -------------------------------------------------------------------------
 * The theme's filters, answered for the language of the page.
 *
 * Each of these gives back exactly what the theme computed itself up to
 * 2.3.179, when the languages still lived there.
 * ---------------------------------------------------------------------- */

/** The saved texts and photos of the page's language, over its demo seed. */
function syncbooking_tc_filter_overrides( $overrides, $subtheme = '' ) {
	return syncbooking_tc_active_overrides();
}

/** The theme's default wording, translated for a page in another language. */
function syncbooking_tc_filter_default_content( $content ) {
	foreach ( array( 'SITE', 'NAV', 'C', 'TEXT' ) as $part ) {
		if ( ! isset( $content[ $part ] ) || ! is_array( $content[ $part ] ) ) {
			$content[ $part ] = array();
		}
	}
	syncbooking_tc_apply_default_language_pack( $content['SITE'], $content['NAV'], $content['C'], $content['TEXT'] );
	return $content;
}

/** The language switcher: one entry per enabled language, with its name. */
function syncbooking_tc_filter_language_links( $links ) {
	$names = syncbooking_tc_available_languages();
	$links = array();
	foreach ( syncbooking_tc_header_language_items() as $item ) {
		$item['name'] = isset( $names[ $item['language'] ] ) ? $names[ $item['language'] ] : $item['code'];
		$links[] = $item;
	}
	return $links;
}

/** The address of one of the design's pages, in the language of the page shown. */
function syncbooking_tc_filter_theme_page_url( $url, $slug ) {
	return syncbooking_tc_theme_page_public_url( $slug );
}

/** The address of a demo article named in the content, in the page's language. */
function syncbooking_tc_filter_post_ref_url( $url, $post_slug ) {
	$post_id = syncbooking_tc_seed_post_id( $post_slug, syncbooking_tc_current_content_language() );
	return $post_id ? get_permalink( $post_id ) : home_url( '/' . $post_slug . '/' );
}

/** The header menu of the page's language. */
function syncbooking_tc_filter_header_menu_id( $menu_id ) {
	return syncbooking_tc_wp_nav_menu_id( syncbooking_tc_current_content_language() );
}

/**
 * A Contact Form 7 form holds one wording only, so a page language can have a
 * form of its own (e.g. "weddings_it"); without one the theme uses the main form.
 */
function syncbooking_tc_filter_cf7_form_id( $id, $key, $forms ) {
	$language = syncbooking_tc_current_content_language();
	$own = ( $language && is_array( $forms ) && isset( $forms[ $key . '_' . $language ] ) ) ? absint( $forms[ $key . '_' . $language ] ) : 0;
	return ( $own && 'wpcf7_contact_form' === get_post_type( $own ) ) ? $own : $id;
}

/** The word for one unit on an Italian page, when the owner has not chosen one. */
function syncbooking_tc_filter_default_unit_label( $label, $subtheme ) {
	if ( 'it' !== syncbooking_tc_current_content_language() ) {
		return $label;
	}
	return in_array( $subtheme, array( 'theme02', 'theme03' ), true ) ? 'Camera' : 'Casa';
}

/**
 * The address of the units page is a lookup key shared by every language, so
 * it is always worked out in the site's default language.
 */
function syncbooking_tc_filter_unit_listing_slug( $slug, $subtheme ) {
	return syncbooking_tc_unit_listing_slug( $subtheme, syncbooking_tc_default_language() );
}

/** "House for 4 people" on an Italian page. */
function syncbooking_tc_filter_unit_title( $title, $unit_label, $people ) {
	if ( 'it' !== syncbooking_tc_current_content_language() ) {
		return $title;
	}
	return trim( sprintf( '%s per %d persone', $unit_label, $people ) );
}

/** The menu entries the theme builds for the units, on an Italian page. */
function syncbooking_tc_filter_unit_menu_labels( $labels, $subtheme ) {
	if ( 'it' !== syncbooking_tc_current_content_language() ) {
		return $labels;
	}
	$labels['accommodation'] = 'Alloggi';
	$labels['whole']         = in_array( $subtheme, array( 'theme02', 'theme03' ), true ) ? 'Tutta la Masseria' : 'Tutta la Villa';
	$labels['price']         = 'Prezzi e condizioni';
	$labels['book']          = 'Prenota ora';
	return $labels;
}

/* -------------------------------------------------------------------------
 * The front-end editor's marks in the theme's templates.
 * ---------------------------------------------------------------------- */

/** Enqueues the editor where the theme's bundle asks for its dependencies. */
function syncbooking_tc_filter_site_script_dependencies( $deps ) {
	if ( syncbooking_tc_enqueue_visual_editor() ) {
		$deps[] = 'syncbooking-vfe';
	}
	return $deps;
}

function syncbooking_tc_filter_editable_text( $value, $path, $args = array() ) {
	return syncbooking_tc_vfe( $path, $value, is_array( $args ) ? $args : array() );
}

function syncbooking_tc_filter_edit_control( $html, $path, $value, $label = '', $type = 'text', $extra_class = '', $reload = false ) {
	return syncbooking_tc_vfe_control( $path, $value, $label, $type, $extra_class, $reload );
}

/** A photo of the page: a pencil on it, or a place in its gallery. */
function syncbooking_tc_filter_editable_image( $image, $path, $src, $src_attr = '', $attr_string = '' ) {
	if ( ! syncbooking_tc_visual_meta_editor_enabled() || ! syncbooking_tc_visual_meta_editor_allowed_path( $path ) ) {
		return $image;
	}

	if ( syncbooking_tc_vfe_is_gallery_item_path( $path ) ) {
		$parent_path = preg_replace( '/\.\d+$/', '', (string) $path );
		return '<img' . $src_attr . $attr_string . ' data-sbt-vfe-gallery-item="1" data-sbt-vfe-path="' . esc_attr( $path ) . '" data-sbt-vfe-gallery-path="' . esc_attr( $parent_path ) . '" />';
	}

	return '<span class="sbt-vfe-image-wrap">' . $image . syncbooking_tc_vfe_control( $path, $src, __( 'Image', 'syncbooking' ), 'image' ) . '</span>';
}

function syncbooking_tc_filter_editable_background_style( $style, $path, $url = '' ) {
	if ( ! syncbooking_tc_visual_meta_editor_enabled() || ! syncbooking_tc_visual_meta_editor_allowed_path( $path ) ) {
		return $style;
	}
	return $style . ' position:relative;';
}

function syncbooking_tc_filter_home_section_toggle( $html, $section_key, $label ) {
	return syncbooking_tc_home_section_toggle( $section_key, $label );
}

function syncbooking_tc_filter_home_button_toggle( $html, $button_key, $label ) {
	return syncbooking_tc_home_button_toggle( $button_key, $label );
}

function syncbooking_tc_filter_page_section_toggle( $html, $page, $section_key, $label ) {
	return syncbooking_tc_page_section_toggle( $page, $section_key, $label );
}

function syncbooking_tc_filter_page_button_toggle( $html, $page, $button_key, $label ) {
	return syncbooking_tc_page_button_toggle( $page, $button_key, $label );
}

/*
 * Old addresses of the static site the SyncBooking designs come from: /assets/...
 * goes to the photo of the design, /contacts.html and the like to the page. The
 * theme kept these rewrite rules up to 2.3.179; rewrite rules and redirects are
 * a plugin's business, so the plugin keeps them from 1.72.90.
 */
function syncbooking_tc_uploaded_html_alias_map() {
	return array(
		'home.html'                => syncthemehosp_url( 'index.php' ),
		'index.html'               => syncthemehosp_url( 'index.php' ),
		'villa.html'               => syncthemehosp_url( 'villa.php' ),
		'masseria.html'            => syncthemehosp_url( 'villa.php' ),
		'houses.html'              => syncthemehosp_url( 'houses.php' ),
		'rooms.html'               => syncthemehosp_url( 'house.php' ),
		'whole-villa.html'         => syncthemehosp_url( 'entire.php' ),
		'whole-masseria.html'      => syncthemehosp_url( 'whole-masseria.php' ),
		'price-and-condition.html' => syncthemehosp_url( 'price-and-condition.php' ),
		'spa-wellness.html'        => syncthemehosp_url( 'spa-wellness.php' ),
		'experiences.html'         => syncthemehosp_url( 'experiences.php' ),
		'weddings.html'            => syncthemehosp_url( 'weddings.php' ),
		'surroundings.html'        => syncthemehosp_url( 'surroundings.php' ),
		'offers.html'              => syncthemehosp_url( 'offers.php' ),
		'contacts.html'            => syncthemehosp_url( 'contacts.php' ),
		'pool.html'                => syncthemehosp_url( 'pool.php' ),
		'farm.html'                => syncthemehosp_url( 'farm.php' ),
	);
}

function syncbooking_tc_uploaded_asset_query_vars( $vars ) {
	$vars[] = 'sbt_uploaded_asset';
	$vars[] = 'sbt_uploaded_html_alias';
	return $vars;
}

function syncbooking_tc_uploaded_asset_rewrite_rules() {
	add_rewrite_rule( '^assets/(.+)$', 'index.php?sbt_uploaded_asset=$matches[1]', 'top' );
	add_rewrite_rule( '^([A-Za-z0-9-]+)\.html$', 'index.php?sbt_uploaded_html_alias=$matches[1].html', 'top' );
}

function syncbooking_tc_maybe_flush_uploaded_asset_rewrite_rules() {
	if ( get_option( 'sbt_uploaded_asset_rewrite_version' ) === syncbooking_PLUGIN_VERSION ) {
		return;
	}

	syncbooking_tc_uploaded_asset_rewrite_rules();
	flush_rewrite_rules( false );
	update_option( 'sbt_uploaded_asset_rewrite_version', syncbooking_PLUGIN_VERSION, false );
}

function syncbooking_tc_handle_uploaded_asset_compat_redirects() {
	$asset = get_query_var( 'sbt_uploaded_asset' );
	if ( $asset ) {
		$asset = ltrim( str_replace( '\\', '/', sanitize_text_field( wp_unslash( $asset ) ) ), '/' );
		wp_redirect( syncthemehosp_asset_url( 'assets/' . $asset ), 302 );
		exit;
	}

	$alias = get_query_var( 'sbt_uploaded_html_alias' );
	if ( $alias ) {
		$alias = sanitize_file_name( wp_unslash( $alias ) );
		$map = syncbooking_tc_uploaded_html_alias_map();
		if ( isset( $map[ $alias ] ) ) {
			wp_safe_redirect( $map[ $alias ], 302 );
			exit;
		}
	}
}

/**
 * Allow "syncbooking:booking" as a custom-link URL in the menu editor
 * (WP strips unknown protocols on save otherwise).
 */
function syncbooking_tc_allow_syncbooking_protocol( $protocols ) {
	$protocols[] = 'syncbooking';
	return $protocols;
}

/**
 * The page templates load theme asset photos by their original file URL, so an
 * image in uploads/syncbooking-theme/ must never be swapped for a "-scaled"
 * substitute - not at import, and not when its copies are regenerated later
 * (for example with the Regenerate Thumbnails plugin). Other uploads keep
 * WordPress's normal big-image behaviour.
 */
function syncbooking_tc_keep_theme_assets_unscaled( $threshold, $imagesize = array(), $file = '' ) {
	if ( false !== strpos( wp_normalize_path( (string) $file ), '/syncbooking-theme/' ) ) {
		return false;
	}
	return $threshold;
}
