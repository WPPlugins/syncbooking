<?php
add_action('wp_enqueue_scripts', 'syncbooking_enqueue_assets_only_on_booking_page');

function syncbooking_enqueue_assets_only_on_booking_page() {
    if (!is_page()) return;
    global $post;
    if (!isset($post)) return;
    $template_slug = get_page_template_slug($post->ID);
    if ($template_slug === 'syncbooking-template.php' || $template_slug === 'syncbooking-template-manage.php') {
        // base paths
        $calendar_base = plugins_url('php/theme-sync/page/website/include/js_calendar/', syncbooking_PLUGIN_FILE);
        $css_base      = plugins_url('php/theme-sync/css/', syncbooking_PLUGIN_FILE);
        $calendar_app_js = plugins_url('php/theme-sync/page/website/include/js/js_calendar.js', syncbooking_PLUGIN_FILE);
        $next_app_js     = plugins_url('php/theme-sync/page/website/include/js/next.js', syncbooking_PLUGIN_FILE);

        // === CSS theme01 (niente più Webflow: i risultati api-search ora sono bk-) ===
        // Font theme01 (Cormorant Garamond + Jost)
        wp_enqueue_style('syncbooking-theme01-fonts', 'https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400;1,500&family=Jost:wght@300;400;500&display=swap', [], null);
        // Chrome theme01 (header/footer) — site.css scaricato da remoto, con fallback al bundle
        $site_css = class_exists('Syncbooking_Theme_Assets') ? Syncbooking_Theme_Assets::asset_url('assets/site.css') : '';
        if ($site_css) {
            wp_enqueue_style('syncbooking-theme01-site', $site_css, [], null);
        } else {
            wp_enqueue_style('syncbooking-theme01-site', $css_base . 'theme01-site.css', [], syncbooking_PLUGIN_VERSION);
        }
        // Skin theme01 (chrome + manage) e stili bk- del mockup (per ultimi: precedenza)
        wp_enqueue_style('syncbooking-booking-theme01', $css_base . 'booking-theme01.css', ['syncbooking-theme01-site'], syncbooking_PLUGIN_VERSION);
        wp_enqueue_style('syncbooking-booking-bk', $css_base . 'booking-bk.css', ['syncbooking-booking-theme01'], syncbooking_PLUGIN_VERSION);

        // === JS funzionali (footer) ===
        wp_enqueue_script('syncbooking-next-app', $next_app_js, ['jquery'], syncbooking_PLUGIN_VERSION, true);
        wp_enqueue_script('syncbooking-js-sendemail', plugins_url('php/theme-sync/page/website/include/js/js_sendemail.js', syncbooking_PLUGIN_FILE), ['jquery'], syncbooking_PLUGIN_VERSION, true);
        // Menu mobile theme01 (burger/drawer)
        wp_enqueue_script('syncbooking-theme01-chrome', plugins_url('php/theme-sync/js/theme01-chrome.js', syncbooking_PLUGIN_FILE), [], syncbooking_PLUGIN_VERSION, true);

        // dati email
        $syncbooking_structure_data = get_option('syncbooking_website_data');
        $website_data = $syncbooking_structure_data;
        wp_localize_script('syncbooking-js-sendemail', 'syncbooking_email_data', [
            'api_retrivedata' => esc_js($website_data['api_retrivedata'] ?? ''),
            'api_endpoint'    => 'https://booking.syncbooking.com/api-send-email/'
        ]);

        // === librerie calendario/lightbox ===
        wp_enqueue_script('jquery');
        wp_enqueue_style('flatpickr-css', $calendar_base . 'flatpickr/flatpickr.min.css', [], syncbooking_PLUGIN_VERSION);
        wp_enqueue_script('flatpickr-js', $calendar_base . 'flatpickr/flatpickr.min.js', ['jquery'], syncbooking_PLUGIN_VERSION, true);
        wp_enqueue_style('glightbox-css', $calendar_base . 'glightbox/glightbox.min.css', [], syncbooking_PLUGIN_VERSION);
        wp_enqueue_script('glightbox-js', $calendar_base . 'glightbox/glightbox.min.js', ['jquery'], syncbooking_PLUGIN_VERSION, true);

        wp_enqueue_script('syncbooking-calendar-app', $calendar_app_js, ['jquery','flatpickr-js','glightbox-js'], syncbooking_PLUGIN_VERSION, true);
        wp_localize_script('syncbooking-calendar-app', 'syncbooking_structure_data', [
            'structure_id'   => esc_js($syncbooking_structure_data['id'] ?? 1),
            'structure_name' => esc_js($syncbooking_structure_data['name'] ?? 1),
            'total_guests'   => intval($syncbooking_structure_data['total_guests'] ?? 1),
            'total_rooms'    => intval($syncbooking_structure_data['total_rooms'] ?? 1),
        ]);
        // alias $ per gli script che usano jQuery (prima usato da webflow.js, ora rimosso)
        wp_add_inline_script('jquery', 'window.$ = window.jQuery;', 'after');

        if (!empty($website_data)) {
            $brand_primary = sanitize_hex_color($website_data['brand_primary'] ?? '#a55c5b');
            $brand_secondary = sanitize_hex_color($website_data['brand_secondary'] ?? '#ffffff');
            $menu_button_link_color = sanitize_hex_color($website_data['menu_button_link_color'] ?? '#333333');
            $css = ":root{--syncbooking_maincolor:{$brand_primary}!important;--syncbooking_textcolor:{$brand_secondary}!important;--syncbooking_buttoncolor:{$menu_button_link_color}!important;--syncbooking_barfont:{$brand_secondary}!important;}";
            wp_add_inline_style('syncbooking-booking-bk', $css);
        }
    }
}

// --- Helper: riconosce le pagine con i template SyncBooking
function syncbooking_is_sync_page(): bool {
    if (!is_page()) return false;
    global $post;
    if (!$post) return false;
    $slug = get_page_template_slug($post->ID);
    return in_array($slug, ['syncbooking-template.php','syncbooking-template-manage.php'], true);
}

/**
 * Stampa SOLO i CSS/JS pensati per l'HEAD (al posto di wp_head()).
 * Usa gli handle già enqueued dalla tua funzione.
 */
function syncbooking_print_head_assets() {
    if (!syncbooking_is_sync_page()) { wp_head(); return; }

    // Allow-list: SOLO i tuoi CSS e gli script head
    $ALLOW_STYLES = [
        'syncbooking-theme01-fonts',
        'syncbooking-theme01-site',
        'syncbooking-booking-theme01',
        'syncbooking-booking-bk',
        'flatpickr-css',
        'glightbox-css',
    ];
    $ALLOW_SCRIPTS_HEAD = [
        'jquery',          // enqueued in head
        // i tuoi script "syncbooking-*" sono in footer
    ];
    // Quelli di footer (li dichiariamo qui per far conoscere dipendenze al sistema)
    $ALLOW_SCRIPTS_FOOT = [
        'flatpickr-js','glightbox-js',
        'syncbooking-calendar-app','syncbooking-next-app',
        'syncbooking-js-sendemail',
        'syncbooking-theme01-chrome',
    ];

    global $wp_styles, $wp_scripts;

    // Assicurati che l'enqueue sia avvenuto
    do_action('wp_enqueue_scripts');

    // STILI: tieni solo quelli consentiti
    if ($wp_styles instanceof WP_Styles) {
        $wp_styles->queue = array_values(array_intersect($ALLOW_STYLES, array_keys($wp_styles->registered)));
    }
    wp_print_styles(); // stampa solo i CSS in queue

    // SCRIPT: metti in queue sia head che footer, ma ora stampi solo head
    if ($wp_scripts instanceof WP_Scripts) {
        $all_my_scripts = array_unique(array_merge($ALLOW_SCRIPTS_HEAD, $ALLOW_SCRIPTS_FOOT));
        $wp_scripts->queue = array_values(array_intersect($all_my_scripts, array_keys($wp_scripts->registered)));
        $wp_scripts->in_footer = $ALLOW_SCRIPTS_FOOT; // il resto andrà nel footer
    }
    wp_print_head_scripts(); // stampa solo gli script di head
}

/**
 * Stampa SOLO i JS di footer (al posto di wp_footer()).
 */
function syncbooking_print_footer_assets() {
    if (!syncbooking_is_sync_page()) { wp_footer(); return; }
    wp_print_footer_scripts(); // stampa solo quelli marcati in_footer
}