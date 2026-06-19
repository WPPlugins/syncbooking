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

        // Google Fonts del nuovo design (Cormorant Garamond + Jost)
        wp_enqueue_style(
            'syncbooking-bar-fonts',
            'https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400;1,500&family=Jost:wght@300;400;500&display=swap',
            [],
            null
        );

        // CSS della barra (nuovo design, autosufficiente)
        wp_enqueue_style(
            'syncbooking-bar',
            esc_url( syncbooking_PLUGIN_URL . 'php/bar-sync/css/bar.css' ),
            [ 'syncbooking-bar-fonts' ],
            syncbooking_PLUGIN_VERSION
        );

        // JS della barra (calendario range + submit)
        wp_enqueue_script(
            'syncbooking-custom-bar',
            esc_url( syncbooking_PLUGIN_URL . 'php/bar-sync/js/bar.js' ),
            [],
            syncbooking_PLUGIN_VERSION,
            true
        );

        // Variabili da PHP a JS
        $website_data = get_option('syncbooking_website_data', []);
        $totalGuests  = isset($website_data['total_guests']) ? intval($website_data['total_guests']) : 10;
        $totalRooms   = isset($website_data['total_rooms'])  ? intval($website_data['total_rooms'])  : 10;

        wp_localize_script('syncbooking-custom-bar', 'syncbooking_totalGuests', $totalGuests);
        wp_localize_script('syncbooking-custom-bar', 'syncbooking_totalRooms', $totalRooms);
        wp_localize_script('syncbooking-custom-bar', 'syncbooking_ajax_url', admin_url('admin-ajax.php?action=syncbooking_get_booking_page'));

        // Variabili colore brand (la barra le usa per il proprio tema)
        if (!empty($website_data)) {
            $brand_primary          = sanitize_hex_color($website_data['brand_primary'] ?? '#a55c5b');
            $brand_secondary        = sanitize_hex_color($website_data['brand_secondary'] ?? '#ffffff');
            $menu_button_link_color = sanitize_hex_color($website_data['menu_button_link_color'] ?? '#333333');

            $css = ":root{"
                 . "--syncbooking_maincolor:{$brand_primary};"
                 . "--syncbooking_textcolor:{$brand_secondary};"
                 . "--syncbooking_buttoncolor:{$menu_button_link_color};"
                 . "--syncbooking_barfont:{$brand_secondary};"
                 . "}";

            wp_add_inline_style('syncbooking-bar', $css);
        }
    }
}
add_action( 'wp_enqueue_scripts', 'syncbooking_enqueue_bar_assets' );
