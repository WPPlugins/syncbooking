<?php

function syncbooking_enqueue_bar_assets() {
    // Controllo validità API Key
    $key_valid = (int) get_option( 'syncbooking_api_key_valid', 0 );
    if ( $key_valid !== 1 ) {
        return;
    }

    $items      = get_option( 'syncbooking_custom_bar_pages', [] );
    $current_id = get_queried_object_id();

    if ( is_singular( ['page','post'] ) && in_array( $current_id, $items, true ) ) {

        // Normalize.css
        wp_enqueue_style(
            'syncbooking-normalize',
            esc_url( syncbooking_PLUGIN_URL . 'php/bar-sync/css/normalize.css' ),
            [],
            syncbooking_PLUGIN_VERSION
        );

        // Webflow core
        wp_enqueue_style(
            'syncbooking-webflow',
            esc_url( syncbooking_PLUGIN_URL . 'php/bar-sync/css/webflow.css' ),
            [ 'syncbooking-normalize' ],
            syncbooking_PLUGIN_VERSION
        );

        // Menu bar styles
        wp_enqueue_style(
            'syncbooking-menu-bar',
            esc_url( syncbooking_PLUGIN_URL . 'php/bar-sync/css/menu-bar-4aecde.webflow.css' ),
            [ 'syncbooking-webflow' ],
            syncbooking_PLUGIN_VERSION
        );

        // Flatpickr CSS & JS
        wp_enqueue_style(
            'syncbooking-flatpickr-css',
            esc_url( syncbooking_PLUGIN_URL . 'php/theme-sync/page/website/include/js_calendar/flatpickr/flatpickr.min.css' ),
            [],
            syncbooking_PLUGIN_VERSION
        );

        wp_enqueue_script(
            'syncbooking-flatpickr-js',
            esc_url( syncbooking_PLUGIN_URL . 'php/theme-sync/page/website/include/js_calendar/flatpickr/flatpickr.min.js' ),
            [],
            syncbooking_PLUGIN_VERSION,
            true
        );

        // Inline JS per Webflow “no-JS”/“touch” class toggler
        wp_register_script(
            'syncbooking-webflow-touch',
            '',
            [],
            syncbooking_PLUGIN_VERSION,
            true
        );

        wp_add_inline_script(
            'syncbooking-webflow-touch',
            '!function(o,c){var n=c.documentElement,t=" w-mod-";n.className+=t+"js",("ontouchstart"in o||o.DocumentTouch&&c instanceof DocumentTouch)&&(n.className+=t+"touch")}(window,document);'
        );

        wp_enqueue_script( 'syncbooking-webflow-touch' );

        // Caricamento nuovo JS personalizzato
        wp_enqueue_script(
            'syncbooking-custom-bar',
            esc_url(syncbooking_PLUGIN_URL . 'php/bar-sync/js/form.js'),
            ['syncbooking-flatpickr-js'],
            syncbooking_PLUGIN_VERSION,
            true
        );

        // Passaggio variabili da PHP a JS
        $website_data = get_option('syncbooking_website_data', []);
        $totalGuests = isset($website_data['total_guests']) ? intval($website_data['total_guests']) : 10;
        $totalRooms  = isset($website_data['total_rooms']) ? intval($website_data['total_rooms']) : 10;

        wp_localize_script('syncbooking-custom-bar', 'syncbooking_totalGuests', $totalGuests);
        wp_localize_script('syncbooking-custom-bar', 'syncbooking_totalRooms', $totalRooms);
        wp_localize_script('syncbooking-custom-bar', 'syncbooking_ajax_url', admin_url('admin-ajax.php?action=syncbooking_get_booking_page'));


        // Aggiunta CSS inline con root variables
        $website_data = get_option('syncbooking_website_data');
        if (!empty($website_data)) {
            $brand_primary          = sanitize_hex_color($website_data['brand_primary'] ?? '#a55c5b');
            $brand_secondary        = sanitize_hex_color($website_data['brand_secondary'] ?? '#ffffff');
            $menu_button_link_color = sanitize_hex_color($website_data['menu_button_link_color'] ?? '#333333');

            $css = ":root {
                --syncbooking_maincolor: {$brand_primary} !important;
                --syncbooking_textcolor: {$brand_secondary} !important;
                --syncbooking_buttoncolor: {$menu_button_link_color} !important;
                --syncbooking_barfont: {$brand_secondary} !important;
            }";

            wp_add_inline_style('syncbooking-normalize', $css);
        }


    }
}
add_action( 'wp_enqueue_scripts', 'syncbooking_enqueue_bar_assets' );