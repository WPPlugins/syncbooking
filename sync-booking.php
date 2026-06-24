<?php
/*
Plugin Name: SyncBooking
Plugin URI: http://syncbooking.com/plugin
Description: Sync All Booking of your Hotel or BnB, and get new bookings!.
Version: 1.66.0
Author: SyncBooking.com
Author URI: http://syncbooking.com/
License: GPLv2 or later
*/

// Evita l'accesso diretto al file
if ( ! defined( 'ABSPATH' ) ) exit;

// Definizioni globali del plugin
define( 'syncbooking_PLUGIN_FILE', __FILE__ );
define( 'syncbooking_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'syncbooking_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'syncbooking_PLUGIN_VERSION', "1.66.0" );

global $syncbooking_structure_data;


/**
 * Crea la pagina del plugin nel menu di amministrazione
 */
function syncbooking_create_menu() {
    add_menu_page(
        __('SyncBooking Settings', 'syncbooking'),    // Titolo della pagina
        __('SyncBooking', 'syncbooking'),             // Nome nel menu
        'manage_options',                              // Capacità richiesta
        'syncbooking-settings',                        // Slug della pagina
        'syncbooking_settings_page',                  // Funzione di callback
        'dashicons-admin-generic',                     // Icona del menu
        80                                             // Posizione nel menu
    );
}
add_action('admin_menu', 'syncbooking_create_menu');

/**
 * Registra le impostazioni del plugin
 */
function syncbooking_register_settings() {
    // ✅ Gruppo per Connect
    register_setting('syncbooking-connect-group', 'syncbooking_site_name', 'sanitize_text_field');
    register_setting('syncbooking-connect-group', 'syncbooking_api_key', 'sanitize_text_field');


    // ✅ Gruppo per Graphics (Header Settings)
    register_setting('syncbooking-graphics-group', 'syncbooking_header_logo', 'esc_url_raw');
    register_setting('syncbooking-graphics-group', 'syncbooking_logo_position', 'sanitize_text_field');
    register_setting('syncbooking-graphics-group', 'syncbooking_header_height', 'intval');
    register_setting('syncbooking-graphics-group', 'syncbooking_menu_bg_color', 'sanitize_text_field');
    register_setting('syncbooking-graphics-group', 'syncbooking_page_font', 'sanitize_text_field');
    register_setting('syncbooking-graphics-group', 'syncbooking_menu_font_size', 'intval');
    register_setting('syncbooking-graphics-group', 'syncbooking_menu_item_spacing', 'intval');
    register_setting('syncbooking-graphics-group', 'syncbooking_menu_text_color', 'sanitize_text_field');
    register_setting('syncbooking-graphics-group', 'syncbooking_menu_items', 'syncbooking_sanitize_menu_items');
    register_setting('syncbooking-graphics-group', 'syncbooking_menu_font', 'sanitize_text_field');
    register_setting('syncbooking-graphics-group', 'syncbooking_menu_color', 'sanitize_text_field');
    register_setting('syncbooking-graphics-group', 'syncbooking_menu_spacing', 'sanitize_text_field');
    register_setting('syncbooking-graphics-group', 'syncbooking_header_height', 'sanitize_text_field');
    register_setting('syncbooking-graphics-group', 'syncbooking_color_model', 'sanitize_text_field'); // Site Colors: theme01|theme02|theme03
    register_setting('syncbooking-connect-group', 'syncbooking_contact_page_url', 'esc_url_raw');
    register_setting('syncbooking-connect-group','syncbooking_api_key_valid', 'intval');
    register_setting('syncbooking-connect-group', 'syncbooking_show_credit', 'intval'); // ✅ AGGIUNTO QUI
    // Site Colors + Bar style salvati col bottone "Save Changes" del form Connect (niente reload)
    register_setting('syncbooking-connect-group', 'syncbooking_color_model',  'sanitize_text_field');
    register_setting('syncbooking-connect-group', 'syncbooking_bar_variant',  'sanitize_text_field');
    register_setting('syncbooking-connect-group', 'syncbooking_color_custom', 'syncbooking_sanitize_custom_colors');

}

/* Sanitizza la palette personalizzata (array chiave=>hex), preservando le chiavi camelCase. */
function syncbooking_sanitize_custom_colors( $input ) {
    $allowed = array('pageBg','surface','ink','muted','line','primary','primaryDeep','primarySoft','rose','gold','headerText','footerText','barBg','barLabel','barText','barSubmitBg','barSubmitText','barSubmitHover');
    $out = array();
    if ( is_array( $input ) ) {
        foreach ( $allowed as $k ) {
            if ( isset( $input[ $k ] ) ) {
                $hex = sanitize_hex_color( $input[ $k ] );
                if ( $hex ) { $out[ $k ] = $hex; }
            }
        }
    }
    return $out;
}
add_action('admin_init', 'syncbooking_register_settings');

function syncbooking_sanitize_menu_items($input) {
    $sanitized = array();
    if (is_array($input)) {
        foreach ($input as $index => $menu) {
            $sanitized[$index] = array(
                'title' => sanitize_text_field($menu['title']),
                'link'  => esc_url_raw($menu['link']),
            );
        }
    }
    return $sanitized;
}


/**
 * Funzioni di sanitizzazione personalizzate
 */

// Sanitizza le stanze e i loro iCal links
function syncbooking_sanitize_rooms($input) {
    $sanitized = array();
    if (is_array($input)) {
        foreach ($input as $room_id => $links) {
            $sanitized[$room_id] = array(
                'airbnb' => esc_url_raw($links['airbnb']),
                'booking' => esc_url_raw($links['booking']),
                'vrbo'    => esc_url_raw($links['vrbo']),
            );
        }
    }
    return $sanitized;
}

// Sanitizza i prezzi per anno
function syncbooking_sanitize_prices($input) {
    $sanitized = array();
    if (is_array($input)) {
        foreach ($input as $year => $price) {
            $sanitized[$year] = floatval($price);
        }
    }
    return $sanitized;
}

// Sanitizza i periodi di chiusura
function syncbooking_sanitize_closing_periods($input) {
    $sanitized = array();
    if (is_array($input)) {
        foreach ($input as $period) {
            $sanitized[] = array(
                'start' => sanitize_text_field($period['start']),
                'end'   => sanitize_text_field($period['end']),
            );
        }
    }
    return $sanitized;
}

// Sanitizza le informazioni delle stanze
function syncbooking_sanitize_rooms_info($input) {
    $sanitized = array();
    if (is_array($input)) {
        foreach ($input as $room_id => $info) {
            $sanitized[$room_id] = array(
                'name'        => sanitize_text_field($info['name']),
                'description' => sanitize_textarea_field($info['description']),
                'capacity'    => intval($info['capacity']),
                // Aggiungi ulteriori campi se necessario
            );
        }
    }
    return $sanitized;
}

/**
 * Carica stili personalizzati nella pagina delle impostazioni
 */
function syncbooking_admin_styles($hook) {
    if ($hook != 'toplevel_page_syncbooking-settings') {
        return;
    }
    // Carica il file CSS esterno
    wp_enqueue_style('syncbooking-admin-css', plugin_dir_url(__FILE__) . 'admin/css/syncbooking-admin.css', array(), syncbooking_PLUGIN_VERSION);
}
add_action('admin_enqueue_scripts', 'syncbooking_admin_styles');

/**
 * Tasto "Check for updates" nella riga del plugin in plugins.php.
 * Forza WordPress a ricontrollare gli aggiornamenti (utile dopo un rilascio nuovo).
 */
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'syncbooking_plugin_action_links' );
function syncbooking_plugin_action_links( $links ) {
    $url = wp_nonce_url( admin_url( 'admin-post.php?action=syncbooking_check_update' ), 'syncbooking_check_update' );
    $label = ( substr( get_locale(), 0, 2 ) === 'it' && get_option( 'syncbooking_admin_lang', 'en' ) === 'it' ) ? 'Controlla aggiornamenti' : 'Check for updates';
    $links[] = '<a href="' . esc_url( $url ) . '" style="font-weight:600;color:#2271b1;">' . esc_html( $label ) . '</a>';
    return $links;
}
/**
 * Salvataggio del modello colori "Custom" (l'utente sceglie tutti i colori).
 */
add_action( 'admin_post_syncbooking_save_custom_colors', 'syncbooking_save_custom_colors' );
function syncbooking_save_custom_colors() {
    if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'syncbooking_custom_colors' ) ) {
        wp_die( 'Not allowed' );
    }
    $keys = array(
        'primary', 'primaryDeep', 'primarySoft', 'rose', 'gold', 'pageBg', 'surface', 'ink', 'muted', 'line', 'headerText', 'footerBg', 'footerText',
        'barBg', 'barLabel', 'barText', 'barSubmitBg', 'barSubmitText', 'barSubmitHover',
    );
    $custom = array();
    foreach ( $keys as $k ) {
        $v = isset( $_POST['c'][ $k ] ) ? sanitize_hex_color( wp_unslash( $_POST['c'][ $k ] ) ) : '';
        if ( $v ) { $custom[ $k ] = $v; }
    }
    update_option( 'syncbooking_color_custom', $custom );
    update_option( 'syncbooking_color_model', 'custom' );
    wp_safe_redirect( admin_url( 'admin.php?page=syncbooking-settings' ) );
    exit;
}

/* ============================================================
 *  PALETTE "Site Colors" — definite qui (file caricato OVUNQUE)
 *  così sono disponibili anche per la barra in homepage.
 *  (Le stesse funzioni guardate in common_functions.php restano
 *   inattive perché questo file viene caricato prima.)
 * ============================================================ */
if ( ! function_exists( 'syncbooking_color_palettes' ) ) {
    function syncbooking_color_palettes() {
        $bar = array('barBg' => '#8a463f', 'barLabel' => '#e7bdb3', 'barText' => '#ffffff', 'barSubmitBg' => '#73362f', 'barSubmitText' => '#ffffff', 'barSubmitHover' => '#5e2a24');
        return array(
            'theme01' => array_merge(array('label' => 'Model 1 — Warm Red',  'pageBg' => '#f6f2ea', 'surface' => '#fbf8f2', 'ink' => '#2b2723', 'muted' => '#7d7468', 'line' => '#e6dfd2', 'primary' => '#8a463f', 'primaryDeep' => '#73362f', 'primarySoft' => '#a8645a', 'rose' => '#b47e6e', 'gold' => '#a98c5b'), $bar),
            'theme02' => array_merge(array('label' => 'Model 2 — Soft Gold',  'pageBg' => '#f4efe5', 'surface' => '#faf6ee', 'ink' => '#2a2521', 'muted' => '#7a7164', 'line' => '#e4dccd', 'primary' => '#a98c5b', 'primaryDeep' => '#8a7349', 'primarySoft' => '#bca06f', 'rose' => '#b18a5f', 'gold' => '#a98c5b'), $bar),
            'theme03' => array_merge(array('label' => 'Model 3 — Soft Gold (alt)', 'pageBg' => '#f4efe5', 'surface' => '#faf6ee', 'ink' => '#2a2521', 'muted' => '#7a7164', 'line' => '#e4dccd', 'primary' => '#a98c5b', 'primaryDeep' => '#8a7349', 'primarySoft' => '#bca06f', 'rose' => '#b18a5f', 'gold' => '#a98c5b'), $bar),
        );
    }
}
if ( ! function_exists( 'syncbooking_color_palette' ) ) {
    function syncbooking_color_palette() {
        $model = get_option( 'syncbooking_color_model', 'theme01' );
        if ( $model === 'custom' ) {
            $c = get_option( 'syncbooking_color_custom', array() );
            if ( is_array( $c ) && ! empty( $c['primary'] ) ) { return $c; }
            $model = 'theme01';
        }
        $p = syncbooking_color_palettes();
        $c = $p[ $model ] ?? $p['theme01'];
        unset( $c['label'] );
        return $c;
    }
}
if ( ! function_exists( 'syncbooking_color_css' ) ) {
    function syncbooking_color_css() {
        $c = syncbooking_color_palette();
        $map = array(
            'pageBg' => '--bg', 'surface' => '--surface', 'ink' => '--ink', 'muted' => '--muted', 'line' => '--line',
            'primary' => '--green', 'primaryDeep' => '--green-deep', 'primarySoft' => '--green-soft',
            'rose' => '--rose', 'gold' => '--gold',
            'headerText' => '--sbtw-header-text', 'footerBg' => '--sbtw-footer-bg', 'footerText' => '--sbtw-footer-text',
        );
        $css = '';
        foreach ( $map as $k => $var ) {
            if ( ! empty( $c[ $k ] ) ) { $css .= $var . ':' . $c[ $k ] . ';'; }
        }
        return $css ? ':root{' . $css . '}' : '';
    }
}

/* ============================================================
 *  LINGUE DELLA PAGINA BOOKING
 *  EN sempre attiva; IT di default; FR/DE/ES opzionali.
 *  Per ogni lingua selezionata viene creata una pagina
 *  "search-and-book-{lang}" (template booking + meta _syncbooking_lang).
 * ============================================================ */
if ( ! function_exists( 'syncbooking_supported_languages' ) ) {
    function syncbooking_supported_languages() {
        return array( 'en' => 'English', 'it' => 'Italiano', 'fr' => 'Français', 'de' => 'Deutsch', 'es' => 'Español' );
    }
}
if ( ! function_exists( 'syncbooking_enabled_languages' ) ) {
    function syncbooking_enabled_languages() {
        $l = get_option( 'syncbooking_languages', array( 'en', 'it' ) );
        if ( ! is_array( $l ) || empty( $l ) ) { $l = array( 'en' ); }
        if ( ! in_array( 'en', $l, true ) ) { array_unshift( $l, 'en' ); }
        return array_values( array_intersect( array_keys( syncbooking_supported_languages() ), $l ) );
    }
}
if ( ! function_exists( 'syncbooking_language_page_url' ) ) {
    function syncbooking_language_page_url( $lang ) {
        if ( $lang === 'en' ) {
            $p = get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'meta_key' => '_wp_page_template', 'meta_value' => 'syncbooking-template.php', 'posts_per_page' => 1, 'fields' => 'ids', 'meta_query' => array( array( 'key' => '_syncbooking_lang', 'compare' => 'NOT EXISTS' ) ) ) );
            if ( empty( $p ) ) {
                $p = get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'meta_key' => '_wp_page_template', 'meta_value' => 'syncbooking-template.php', 'posts_per_page' => 1, 'fields' => 'ids' ) );
            }
            return ! empty( $p ) ? get_permalink( $p[0] ) : '';
        }
        $p = get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'meta_key' => '_syncbooking_lang', 'meta_value' => $lang, 'posts_per_page' => 1, 'fields' => 'ids' ) );
        return ! empty( $p ) ? get_permalink( $p[0] ) : '';
    }
}
if ( ! function_exists( 'syncbooking_create_language_pages' ) ) {
    function syncbooking_create_language_pages( $langs ) {
        $base = get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'meta_key' => '_wp_page_template', 'meta_value' => 'syncbooking-template.php', 'posts_per_page' => 1, 'fields' => 'ids' ) );
        $base_slug = ! empty( $base ) ? get_post_field( 'post_name', $base[0] ) : 'search-and-book';
        foreach ( $langs as $lang ) {
            if ( $lang === 'en' ) { continue; }
            $ex = get_posts( array( 'post_type' => 'page', 'post_status' => array( 'publish', 'draft' ), 'meta_key' => '_syncbooking_lang', 'meta_value' => $lang, 'posts_per_page' => 1, 'fields' => 'ids' ) );
            if ( ! empty( $ex ) ) { continue; }
            $page_id = wp_insert_post( array(
                'post_title'  => 'Search and Book (' . strtoupper( $lang ) . ')',
                'post_name'   => $base_slug . '-' . $lang,
                'post_status' => 'publish',
                'post_type'   => 'page',
            ) );
            if ( $page_id && ! is_wp_error( $page_id ) ) {
                update_post_meta( $page_id, '_wp_page_template', 'syncbooking-template.php' );
                update_post_meta( $page_id, '_syncbooking_lang', $lang );
            }
        }
    }
}
add_action( 'admin_post_syncbooking_save_languages', 'syncbooking_save_languages' );
function syncbooking_save_languages() {
    if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'syncbooking_languages' ) ) {
        wp_die( 'Not allowed' );
    }
    $sel = ( isset( $_POST['langs'] ) && is_array( $_POST['langs'] ) ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['langs'] ) ) : array();
    $sel = array_values( array_intersect( array_keys( syncbooking_supported_languages() ), $sel ) );
    if ( ! in_array( 'en', $sel, true ) ) { array_unshift( $sel, 'en' ); }
    update_option( 'syncbooking_languages', $sel );
    syncbooking_create_language_pages( $sel );
    wp_safe_redirect( admin_url( 'admin.php?page=syncbooking-settings' ) );
    exit;
}

add_action( 'admin_post_syncbooking_check_update', 'syncbooking_do_check_update' );
function syncbooking_do_check_update() {
    if ( ! current_user_can( 'update_plugins' ) || ! check_admin_referer( 'syncbooking_check_update' ) ) {
        wp_die( 'Not allowed' );
    }
    delete_site_transient( 'update_plugins' );
    if ( function_exists( 'wp_clean_plugins_cache' ) ) { wp_clean_plugins_cache( true ); }
    wp_update_plugins();
    wp_safe_redirect( admin_url( 'plugins.php?syncbooking_checked=1' ) );
    exit;
}

/**
 * Registra il template personalizzato
 */
function syncbooking_register_page_template($templates) {
    $templates['syncbooking-template.php'] = __('SyncBooking Template', 'syncbooking');
    return $templates;
}
add_filter('theme_page_templates', 'syncbooking_register_page_template');

/**
 * Aggiungi il percorso del template personalizzato
 */
function syncbooking_page_template($template) {
    if (get_page_template_slug() == 'syncbooking-template.php') {
        $template = plugin_dir_path(__FILE__) . 'php/syncbooking-template.php';
    }
    return $template;
}
add_filter('template_include', 'syncbooking_page_template');

function syncbooking_create_booking_page() {
    // Verifica se esiste già una pagina con il template personalizzato
    $args = array(
        'post_type'      => 'page',
        'post_status'    => 'publish',
        'meta_key'       => '_wp_page_template',
        'meta_value'     => 'syncbooking-template.php',
        'posts_per_page' => 1,
        'fields'         => 'ids',
    );
    $pages_with_template = get_posts( $args );
    if ( ! empty( $pages_with_template ) ) {
        // Esiste già almeno una pagina che usa il template: non fare nulla.
        return;
    }

    // Lista dei nomi e slug preferiti in ordine
    $preferred_pages = array(
        array('title' => 'Search and Book',    'slug' => 'search-and-book'),
        array('title' => 'Booking Direct',       'slug' => 'booking-direct'),
        array('title' => 'Booking Website',      'slug' => 'booking-website'),
        array('title' => 'Search',               'slug' => 'search'),
        array('title' => 'Booking Sync',         'slug' => 'booking-sync'),
        array('title' => 'Booking Search',       'slug' => 'booking-search'),
    );

    $page_data = false;
    // Prova a utilizzare i nomi preferiti
    foreach ( $preferred_pages as $page_option ) {
        // Utilizza get_page_by_path per verificare se esiste già una pagina con lo slug scelto
        $existing_page = get_page_by_path( $page_option['slug'] );
        if ( ! $existing_page ) {
            $page_data = $page_option;
            break;
        }
    }

    // Se nessuno dei nomi preferiti è disponibile, prova a cercare uno slug con un numero
    if ( ! $page_data ) {
        for ( $i = 1; $i <= 100; $i++ ) {
            $slug = 'search-and-book-' . $i;
            $existing_page = get_page_by_path( $slug );
            if ( ! $existing_page ) {
                $page_data = array(
                    'title' => 'Search and Book ' . $i,
                    'slug'  => $slug
                );
                break;
            }
        }
    }

    // Se abbiamo trovato uno slug libero, crea la pagina
    if ( $page_data ) {
        $new_page = array(
            'post_title'   => $page_data['title'],
            'post_name'    => $page_data['slug'],
            'post_content' => '',
            'post_status'  => 'publish',
            'post_type'    => 'page',
        );
        $page_id = wp_insert_post( $new_page );
        if ( $page_id && ! is_wp_error( $page_id ) ) {
            // Imposta il template personalizzato per la pagina creata
            update_post_meta( $page_id, '_wp_page_template', 'syncbooking-template.php' );
        }
    }
}
add_action('wp_loaded', 'syncbooking_create_booking_page');


/**
 * Funzione per mostrare la pagina delle impostazioni del plugin con le 5 schede
 */
function syncbooking_settings_page() {
    // Lingua admin: default English, con toggle EN/IT (salvato in opzione).
    if ( isset($_GET['syncbooking_lang']) && current_user_can('manage_options') ) {
        $l = sanitize_text_field( wp_unslash($_GET['syncbooking_lang']) );
        update_option( 'syncbooking_admin_lang', in_array($l, array('en','it'), true) ? $l : 'en' );
    }
    $admin_lang = get_option( 'syncbooking_admin_lang', 'en' );

    // Site Colors: scelta del modello palette (theme01|theme02|theme03)
    if ( isset($_GET['syncbooking_color_model']) && current_user_can('manage_options') ) {
        $m = sanitize_text_field( wp_unslash($_GET['syncbooking_color_model']) );
        update_option( 'syncbooking_color_model', in_array($m, array('theme01','theme02','theme03','custom'), true) ? $m : 'theme01' );
    }

    // Booking bar: scelta stile barra (1 = completa con ricerca, 2 = semplice 2 bottoni)
    if ( isset($_GET['syncbooking_bar_variant']) && current_user_can('manage_options') ) {
        $bv = sanitize_text_field( wp_unslash($_GET['syncbooking_bar_variant']) );
        update_option( 'syncbooking_bar_variant', in_array($bv, array('1','2'), true) ? $bv : '1' );
    }

    // Ottieni le istruzioni tradotte
    $instructions = syncbooking_get_instructions();

    // La lingua segue il toggle admin (non più il locale di WP)
    $locale = ($admin_lang === 'it') ? 'it_IT' : 'en_US';
    if (!array_key_exists($locale, $instructions)) {
        $locale = 'en_US';
    }

    $locale_instructions = $instructions[$locale];

    // Determina la scheda attiva
    if (isset($_GET['tab']) && isset($_GET['_wpnonce'])) {
        // Unslash and sanitize _wpnonce explicitly
        $nonce = sanitize_text_field(wp_unslash($_GET['_wpnonce']));

        if (wp_verify_nonce($nonce, 'your_action')) {
            $active_tab = sanitize_text_field(wp_unslash($_GET['tab']));
        } else {
            $active_tab = 'connect';
        }
    } else {
        $active_tab = 'connect';
    }
    
    // Mappa dei tab ai file corrispondenti
    $tab_files = array(
        'connect'    => 'connect.php',
        'graphics' => 'graphics.php',
    );

    // Verifica se il tab attivo esiste nella mappa
    if (!array_key_exists($active_tab, $tab_files)) {
        $active_tab = 'connect'; // Scheda predefinita
    }

    // Percorso del file della scheda
    $tab_file = plugin_dir_path(__FILE__) . 'admin/tabs/' . $tab_files[$active_tab];
    ?>
    <div class="wrap syncbooking-settings">
        <div style="float:right;margin-top:10px;">
            <a href="?page=syncbooking-settings&syncbooking_lang=en" class="button button-small <?php echo $admin_lang === 'en' ? 'button-primary' : ''; ?>">EN</a>
            <a href="?page=syncbooking-settings&syncbooking_lang=it" class="button button-small <?php echo $admin_lang === 'it' ? 'button-primary' : ''; ?>">IT</a>
        </div>
        <h1><?php echo esc_html($locale_instructions['title']); ?></h1>
        
        <?php
        // Mostra le notifiche se ci sono
        settings_errors('syncbooking_messages');
        ?>

        <h2 class="nav-tab-wrapper">
            <a href="?page=syncbooking-settings&tab=connect" class="nav-tab <?php echo esc_html($active_tab) == 'connect' ? 'nav-tab-active' : ''; ?>">
                <?php esc_html_e('Connect', 'syncbooking'); ?>
            </a>
            <a href="https://admin.syncbooking.com/dashboard" class="nav-tab" target="_blank">
                <?php esc_html_e('Bookings', 'syncbooking'); ?>
            </a>
            <a href="https://admin.syncbooking.com/general" class="nav-tab" target="_blank">
                <?php esc_html_e('Structure', 'syncbooking'); ?>
            </a>
            <a href="https://admin.syncbooking.com/website" class="nav-tab" target="_blank">
                <?php esc_html_e('Graphics', 'syncbooking'); ?>
            </a>
            <a href="https://admin.syncbooking.com/rooms" class="nav-tab" target="_blank">
                <?php esc_html_e('Room Data', 'syncbooking'); ?>
            </a>
            <a href="https://admin.syncbooking.com/prices" class="nav-tab" target="_blank">
                <?php esc_html_e('Prices', 'syncbooking'); ?>
            </a>
            <a href="https://admin.syncbooking.com/calendar" class="nav-tab" target="_blank">
                <?php esc_html_e('Calendar', 'syncbooking'); ?>
            </a>
        </h2>


        <form method="post" action="options.php">
            <?php settings_fields('syncbooking-settings-group'); ?>
            <?php do_settings_sections('syncbooking-settings-group'); ?>
            <?php wp_nonce_field('syncbooking_save_custom_bar_pages', 'syncbooking_nonce'); ?>

            <?php
            // Debugging: mostra il percorso del file
            // Commenta o rimuovi questa linea dopo aver verificato
            echo '<!-- Debug: tab_file = ' . esc_html($tab_file) . ' -->';

            // Include la scheda attiva
            if (file_exists($tab_file)) {
                include $tab_file;
            } else {
                echo '<p>' . esc_html('La scheda richiesta non esiste.', 'syncbooking') . '</p>';
            }
            ?>
        </form>
    </div>
    <?php
}

/**
 * Array di istruzioni tradotte
 */
function syncbooking_get_instructions() {
    $instructions = array(
        'en_US' => array(
            'title' => 'SyncBooking Settings',
            'site_name' => 'Website Name',
            'api_key' => 'API Key',
            'usage_instructions' => 'We synchronize bookings with your website.',
            'default_site_name' => 'The website name is automatically set as <strong>%s</strong>. If you want to change this value, you can do it by modifying the URL of the website in your WordPress settings.',
            'page_creation' => 'After configuring the settings, the plugin will create a page with a custom template named "Booking" or "SyncBooking" (if the "Booking" page already exists) to manage bookings.',
            'api_key_instructions' => 'To get your API Key, visit <a href="https://app.syncbooking.com/api-key" target="_blank">app.syncbooking.com/api-key</a> after logging in. This will allow you to connect your website to the booking system.'
        ),
        'it_IT' => array(
            'title' => 'Impostazioni SyncBooking',
            'site_name' => 'Nome del Sito Web',
            'api_key' => 'Chiave API',
            'usage_instructions' => 'Sincronizza le prenotazioni con il tuo sito web.',
            'default_site_name' => 'Il nome del sito web è impostato automaticamente come <strong>%s</strong>. Se desideri modificare questo valore, puoi farlo modificando l\'URL del sito nelle impostazioni di WordPress.',
            'page_creation' => 'Dopo aver configurato le impostazioni, il plugin creerà una pagina con un template personalizzato chiamato "Booking" o "SyncBooking" (se la pagina "Booking" esiste già) per gestire le prenotazioni.',
            'api_key_instructions' => 'Per ottenere la tua Chiave API, visita <a href="https://app.syncbooking.com/api-key" target="_blank">app.syncbooking.com/api-key</a> dopo aver effettuato il login. Questo ti permetterà di collegare il tuo sito al sistema di prenotazioni.'
        ),
        'es_ES' => array(
            'title' => 'Configuración de SyncBooking',
            'site_name' => 'Nombre del Sitio Web',
            'api_key' => 'Clave API',
            'usage_instructions' => 'Para sincronizar las reservas con tu sitio web, ingresa tu <strong>Nombre del Sitio Web</strong> y <strong>Clave API</strong> en el formulario de arriba.',
            'default_site_name' => 'El nombre del sitio web se establece automáticamente como <strong>%s</strong>. Si deseas cambiar este valor, puedes hacerlo modificando la URL del sitio en la configuración de WordPress.',
            'page_creation' => 'Después de configurar los ajustes, el plugin creará una página con un template personalizado llamado "Booking" o "SyncBooking" (si la página "Booking" ya existe) para gestionar las reservas.',
            'api_key_instructions' => 'Para obtener tu Clave API, visita <a href="https://app.syncbooking.com/api-key" target="_blank">app.syncbooking.com/api-key</a> después de iniciar sesión. Esto te permitirá conectar tu sitio web al sistema de reservas.'
        ),
        'fr_FR' => array(
            'title' => 'Paramètres SyncBooking',
            'site_name' => 'Nom du Site Web',
            'api_key' => 'Clé API',
            'usage_instructions' => 'Pour synchroniser les réservations avec votre site web, saisissez votre <strong>Nom du Site Web</strong> et votre <strong>Clé API</strong> dans le formulaire ci-dessus.',
            'default_site_name' => 'Le nom du site web est automatiquement défini comme <strong>%s</strong>. Si vous souhaitez modifier cette valeur, vous pouvez le faire en modifiant l\'URL du site dans les paramètres de WordPress.',
            'page_creation' => 'Après avoir configuré les paramètres, le plugin créera une page avec un modèle personnalisé nommé "Booking" ou "SyncBooking" (si la page "Booking" existe déjà) pour gérer les réservations.',
            'api_key_instructions' => 'Pour obtenir votre Clé API, visitez <a href="https://app.syncbooking.com/api-key" target="_blank">app.syncbooking.com/api-key</a> après vous être connecté. Cela vous permettra de connecter votre site web au système de réservation.'
        ),
        // Aggiungi altre lingue qui
    );

    return $instructions;
}

/**
 * Implementazione delle funzionalità aggiuntive come la gestione degli ordini,
 * sincronizzazione delle stanze, ecc., andrebbe qui.
 * Questo dipende da come intendi integrare SyncBooking con il tuo sistema.
 */

// Carica gli script e stili necessari nella pagina di amministrazione
function syncbooking_enqueue_admin_scripts($hook) {
    if ($hook != 'toplevel_page_syncbooking-settings') {
        return;
    }

    // WordPress Media Uploader
    wp_enqueue_media();

    // Color Picker
    wp_enqueue_style('wp-color-picker');
    wp_enqueue_script('wp-color-picker');

    // Script personalizzati per il plugin
    wp_enqueue_script('syncbooking-admin-js', plugin_dir_url(__FILE__) . 'admin/js/syncbooking-admin.js', array('jquery', 'wp-color-picker'), '1.0.0', true);
}
add_action('admin_enqueue_scripts', 'syncbooking_enqueue_admin_scripts');


function syncbooking_create_retrieve_booking_page() {
    // Verifica se esiste già una pagina con il template personalizzato
    $args = array(
        'post_type'      => 'page',
        'post_status'    => 'publish',
        'meta_key'       => '_wp_page_template',
        'meta_value'     => 'syncbooking-template-manage.php',
        'posts_per_page' => 1,
        'fields'         => 'ids',
    );
    $pages_with_template = get_posts($args);
    if (!empty($pages_with_template)) {
        return; // Esiste già
    }

    // Lista di titoli e slug preferiti
    $preferred_pages = array(
        array('title' => 'Retrieve Booking',       'slug' => 'retrieve-booking'),
        array('title' => 'Retrieve My Booking',    'slug' => 'retrieve-my-booking'),
        array('title' => 'Retrieve MyBooking',     'slug' => 'retrieve-mybooking'),
        array('title' => 'SyncBooking Retrieve',   'slug' => 'syncbooking-retrieve-booking'),
    );

    $page_data = false;

    // Trova un titolo e slug disponibili
    foreach ($preferred_pages as $page_option) {
        $existing_page = get_page_by_path($page_option['slug']);
        if (!$existing_page) {
            $page_data = $page_option;
            break;
        }
    }

    // Se tutti occupati, crea uno slug con numero
    if (!$page_data) {
        for ($i = 1; $i <= 100; $i++) {
            $slug = 'syncbooking-retrieve-booking-' . $i;
            if (!get_page_by_path($slug)) {
                $page_data = array(
                    'title' => 'Retrieve Booking ' . $i,
                    'slug'  => $slug,
                );
                break;
            }
        }
    }

    // Crea la pagina se abbiamo trovato uno slug libero
    if ($page_data) {
        $new_page = array(
            'post_title'   => $page_data['title'],
            'post_name'    => $page_data['slug'],
            'post_content' => '',
            'post_status'  => 'publish',
            'post_type'    => 'page',
        );
        $page_id = wp_insert_post($new_page);
        if ($page_id && !is_wp_error($page_id)) {
            update_post_meta($page_id, '_wp_page_template', 'syncbooking-template-manage.php');
        }
    }
}
add_action('wp_loaded', 'syncbooking_create_retrieve_booking_page');

// Registra il template personalizzato
function syncbooking_register_manage_template($templates) {
    $templates['syncbooking-template-manage.php'] = __('Manage Booking Template', 'syncbooking');
    return $templates;
}
add_filter('theme_page_templates', 'syncbooking_register_manage_template');

// Aggiunge il percorso del template personalizzato
function syncbooking_manage_page_template($template) {
    if (get_page_template_slug() == 'syncbooking-template-manage.php') {
        $template = plugin_dir_path(__FILE__) . 'php/syncbooking-template-manage.php';
    }
    return $template;
}
add_filter('template_include', 'syncbooking_manage_page_template');



include plugin_dir_path(__FILE__) . 'admin/sync-booking-retrivedata.php';




/**
 * Output the form.php markup in the footer of those same pages.
 */
function syncbooking_print_bar_form() {
    // Controllo validità API Key
    $key_valid = (int) get_option( 'syncbooking_api_key_valid', 0 );
    if ( $key_valid !== 1 ) {
        return;
    }

    $items      = get_option( 'syncbooking_custom_bar_pages', [] );
    $current_id = get_queried_object_id();

    // Controllo: singolo Page o Post selezionato
    if ( is_singular( ['page','post'] ) && in_array( $current_id, $items, true ) ) {
        $form_path = plugin_dir_path( __FILE__ ) . 'php/bar-sync/form.php';
        if ( file_exists( $form_path ) ) {
            include $form_path;
        }
    }
}
add_action( 'wp_footer', 'syncbooking_print_bar_form' );



/* ---------------------- Register option to store selected pages ---------------------- */
function syncbooking_register_bar_settings() {
    // Aggiungi una funzione di sanitizzazione, come sanitize_text_field o una funzione personalizzata
    register_setting('syncbooking-connect-group', 'syncbooking_custom_bar_pages', 'syncbooking_custom_bar_pages_sanitization');
}
add_action('admin_init', 'syncbooking_register_bar_settings');

// Funzione di sanitizzazione per 'syncbooking_custom_bar_pages'
function syncbooking_custom_bar_pages_sanitization($input) {
    // Assicurati che l'input sia un array
    if (!is_array($input)) {
        return [];
    }

    // Sanitizza ogni elemento dell'array (verifica ogni ID pagina)
    $sanitized_input = array_map('intval', $input);

    return $sanitized_input;
}
add_action('admin_init', 'syncbooking_register_bar_settings');

/* ---------------------- Admin card for page selection ---------------------- */
function syncbooking_render_page_selection() {
    $selected = get_option('syncbooking_custom_bar_pages', []);
    if (!is_array($selected)) $selected = [];

    $lang = get_option('syncbooking_admin_lang', 'en');
    $L = function ($en, $it) use ($lang) { return $lang === 'it' ? $it : $en; };
    $excl = array('syncbooking-template.php', 'syncbooking-template-manage.php');

    $render_items = function ($posts) use ($selected, $excl) {
        foreach ($posts as $p) {
            $tpl = get_post_meta($p->ID, '_wp_page_template', true);
            if (in_array($tpl, $excl, true)) continue;
            echo '<li style="break-inside:avoid;"><label><input type="checkbox" class="sbk-bar-cb" name="syncbooking_custom_bar_pages[]" value="' . esc_attr($p->ID) . '" ' . checked(in_array($p->ID, $selected), true, false) . '> ' . esc_html(get_the_title($p->ID)) . '</label></li>';
        }
    };
    $pages = get_posts(array('post_type' => 'page', 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC'));
    $posts = get_posts(array('post_type' => 'post', 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC'));

    echo '<div class="syncbooking-card jetpack-style">';
    echo '<h3>' . esc_html($L('4. Select Pages or Posts for Custom Top Bar', '4. Seleziona Pagine o Articoli per la Top Bar personalizzata')) . '</h3>';
    echo '<ul class="syncbooking-steps">';
    echo '<li>' . esc_html($L('Select which pages or posts should display the custom navigation bar.', 'Seleziona quali pagine o articoli devono mostrare la barra di navigazione personalizzata.')) . '</li>';
    echo '<li>' . esc_html($L('If none is selected, the Home page will be used by default.', 'Se non selezioni nulla, verrà usata la Home di default.')) . '</li>';
    echo '</ul>';

    echo '<p style="margin:6px 0 14px;">';
    echo '<button type="button" class="button" onclick="sbkBarToggle(true)">' . esc_html($L('Select all', 'Seleziona tutto')) . '</button> ';
    echo '<button type="button" class="button" onclick="sbkBarToggle(false)">' . esc_html($L('Deselect all', 'Deseleziona tutto')) . '</button>';
    echo '</p>';

    $box = 'max-height:300px;overflow:auto;border:1px solid #e0e0e0;border-radius:6px;padding:10px 10px 10px 26px;margin:0;';
    echo '<div style="display:flex;gap:26px;flex-wrap:wrap;">';
    echo '<div style="flex:1;min-width:240px;"><h4 style="margin:0 0 6px;">' . esc_html($L('Pages', 'Pagine')) . ' (' . count($pages) . ')</h4>';
    echo '<ul style="' . $box . '">';
    $render_items($pages);
    echo '</ul></div>';
    echo '<div style="flex:1;min-width:240px;"><h4 style="margin:0 0 6px;">' . esc_html($L('Posts', 'Articoli')) . ' (' . count($posts) . ')</h4>';
    echo '<ul style="' . $box . '">';
    $render_items($posts);
    echo '</ul></div>';
    echo '</div>';
    echo '<script>function sbkBarToggle(v){document.querySelectorAll(".sbk-bar-cb").forEach(function(c){c.checked=v;});}</script>';
    echo '</div>';
    // (Vecchia card "Site Colors" rimossa: i colori ora si scelgono dal picker "Site Colors" sopra.)

    // Fallback automatico alla homepage se nulla è selezionato
    if (empty($selected)) {
        $home_id = get_option('syncbooking_page_on_front');
        if ($home_id) {
            update_option('syncbooking_custom_bar_pages', [$home_id]);
        }
    }
}



add_action('wp_ajax_syncbooking_get_booking_page', 'syncbooking_get_booking_page_url');
add_action('wp_ajax_nopriv_syncbooking_get_booking_page', 'syncbooking_get_booking_page_url');

function syncbooking_get_booking_page_url() {
    // Proviamo con una query più leggera usando get_posts()
    $args = array(
        'post_type'      => 'page',
        'post_status'    => 'publish',
        'meta_key'       => '_wp_page_template',
        'meta_value'     => 'syncbooking-template.php',
        'posts_per_page' => 1,
        'fields'         => 'ids',
    );
    $pages = get_posts( $args );

    if ( ! empty( $pages ) ) {
        $url = get_permalink( $pages[0] );
    } else {
        $url = 'https://syncbooking.com'; // fallback
    }

    wp_send_json( array( 'url' => esc_url_raw( $url ) ) );
}



//NORMALIZZAZIONE DEGLI STILE E LIBRERIE ESTERNE!

function syncbooking_custom_translate($text) {
    return $text;
}

//----------------------BARRA---------------------------------------------------//
include plugin_dir_path(__FILE__) . 'sync-bar.php';
//----------------------ASSET TEMA (download da remoto)-------------------------//
include plugin_dir_path(__FILE__) . 'php/theme-sync/functions/theme-assets.php';

function syncbooking_dequeue_unwanted_assets() {
    global $post;
    if (!isset($post)) return;

    $template_slug = get_page_template_slug($post->ID);

    // Agisce solo su queste due pagine
    if ($template_slug !== 'syncbooking-template.php' && $template_slug !== 'syncbooking-template-manage.php') {
        return;
    }

    // ✅ Lista degli stili che vuoi TENERE
    // ✅ Lista degli stili che vuoi TENERE
    $allowed_styles = [
        'flatpickr-css',
        'glightbox-css',
        'syncbooking-normalize',
        'syncbooking-webflow',
        'syncbooking-booking',
        'syncbooking-theme01-fonts',
        'syncbooking-theme01-site',
        'syncbooking-booking-theme01',
        'syncbooking-booking-bk',
        'syncbooking-menu-bar',
        'syncbooking-flatpickr-css'
    ];

    // ✅ Lista degli script JS che vuoi TENERE
    $allowed_scripts = [
        'flatpickr-js',
        'syncbooking-flatpickr-js',
        'glightbox-js',
        'webfont-loader',
        'jquery',
        'webflow-jquery', // se lo registri così
        'webflow-js',
        'syncbooking-calendar-app',
        'syncbooking-webflow-touch',
        'syncbooking-custom-bar',
        'syncbooking-js-sendemail',
        'syncbooking-next-app',
        'syncbooking-theme01-chrome'
    ];

    // ❌ Rimuove tutti gli altri stili
    global $wp_styles;
    foreach ($wp_styles->queue as $handle) {
        if (!in_array($handle, $allowed_styles)) {
            wp_dequeue_style($handle);
            wp_deregister_style($handle);
        }
    }

    // ❌ Rimuove tutti gli altri script
    global $wp_scripts;
    foreach ($wp_scripts->queue as $handle) {
        if (!in_array($handle, $allowed_scripts)) {
            wp_dequeue_script($handle);
            wp_deregister_script($handle);
        }
    }
}

add_action('wp_enqueue_scripts', 'syncbooking_dequeue_unwanted_assets', 9999);

//Cron per aggiornamento del plugin da Syncbooking
add_filter('cron_schedules', function ($schedules) {
    $schedules['five_minutes'] = array(
        'interval' => 300,
        'display'  => __('Every 5 Minutes', 'syncbooking'),
    );
    return $schedules;
});

add_action('syncbooking_five_min_event', 'syncbooking_fetch_and_save_website_data');

function syncbooking_activate_cron() {
    wp_clear_scheduled_hook('syncbooking_hourly_event');
    wp_clear_scheduled_hook('syncbooking_five_min_event');

    if (! wp_next_scheduled('syncbooking_five_min_event')) {
        wp_schedule_event(time(), 'five_minutes', 'syncbooking_five_min_event');
    }
}
register_activation_hook(syncbooking_PLUGIN_FILE, 'syncbooking_activate_cron');

function syncbooking_deactivate_cron() {
    wp_clear_scheduled_hook('syncbooking_five_min_event');
}
register_deactivation_hook(syncbooking_PLUGIN_FILE, 'syncbooking_deactivate_cron');

function syncbooking_ensure_five_min_cron() {
    if (! wp_next_scheduled('syncbooking_five_min_event')) {
        wp_schedule_event(time(), 'five_minutes', 'syncbooking_five_min_event');
    }
}
add_action('init', 'syncbooking_ensure_five_min_cron');