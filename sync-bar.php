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

        // Calendario: URL del proxy che restituisce i giorni pieni del mese (same-origin, no CORS)
        wp_localize_script('syncbooking-custom-bar', 'syncbooking_avail_url', admin_url('admin-ajax.php?action=syncbooking_avail'));

        // Colori barra: seguono la palette "Site Colors" (Custom override o derivati dal primario)
        $pal     = function_exists('syncbooking_color_palette') ? syncbooking_color_palette() : array();
        $primary = sanitize_hex_color($pal['primary'] ?? '#8a463f') ?: '#8a463f';
        $deep    = sanitize_hex_color($pal['primaryDeep'] ?? '#73362f') ?: '#73362f';
        $ink     = sanitize_hex_color($pal['ink'] ?? '#2b2723') ?: '#2b2723';
        $muted   = sanitize_hex_color($pal['muted'] ?? '#7d7468') ?: '#7d7468';
        $line    = sanitize_hex_color($pal['line'] ?? '#e6dfd2') ?: '#e6dfd2';

        // variabili granulari della barra (impostabili da Custom; altrimenti derivate)
        $barBg   = sanitize_hex_color($pal['barBg'] ?? '')         ?: $primary;
        $barText = sanitize_hex_color($pal['barText'] ?? '')       ?: '#ffffff';
        $subBg   = sanitize_hex_color($pal['barSubmitBg'] ?? '')   ?: $deep;
        $subTxt  = sanitize_hex_color($pal['barSubmitText'] ?? '') ?: '#ffffff';
        $subHov  = sanitize_hex_color($pal['barSubmitHover'] ?? '')?: $deep;
        $barLbl  = sanitize_hex_color($pal['barLabel'] ?? '')      ?: '';

        $css = ".sb-bookbar{"
             . "--syncbooking_maincolor:{$barBg};--syncbooking_barfont:{$barText};"
             . "--sb-bar-bg:{$barBg};--sb-bar-text:{$barText};"
             . "--sb-submit-bg:{$subBg};--sb-submit-text:{$subTxt};--sb-submit-hover:{$subHov};"
             . "--sb-ink:{$ink};--sb-muted:{$muted};--sb-line:{$line};";
        if ($barLbl) { $css .= "--sb-bar-label:{$barLbl};"; }
        $css .= "}";

        wp_add_inline_style('syncbooking-bar', $css);
    }
}
add_action( 'wp_enqueue_scripts', 'syncbooking_enqueue_bar_assets' );

/**
 * Proxy AJAX per la disponibilità del calendario della barra.
 * Interroga server-side l'API SyncBooking (niente CORS, id struttura nascosto)
 * e restituisce il JSON così com'è. La barra (bar.js) ne ricava i giorni pieni
 * dall'array "unavailable_days".
 *
 * Endpoint: POST https://booking.syncbooking.com/api-availability/
 *   body: structure=ID & sb_year=YYYY & sb_month=M
 * Si usano gli alias sb_year/sb_month (NON year/month) perché WordPress
 * intercetta "year" come query var interna e manda la richiesta in 404.
 */
function syncbooking_ajax_availability() {
    $wd    = get_option( 'syncbooking_website_data', array() );
    $sid   = isset( $wd['id'] ) ? (string) $wd['id'] : '';
    $year  = isset( $_GET['year'] )  ? (int) $_GET['year']  : 0;
    $month = isset( $_GET['month'] ) ? (int) $_GET['month'] : 0;

    if ( $sid === '' || $year < 2000 || $month < 1 || $month > 12 ) {
        wp_send_json( array() );
    }

    $res = wp_remote_post(
        'https://booking.syncbooking.com/api-availability/',
        array(
            'timeout' => 15,
            'body'    => array(
                'structure' => $sid,
                'sb_year'   => $year,
                'sb_month'  => $month,
            ),
        )
    );
    if ( is_wp_error( $res ) || (int) wp_remote_retrieve_response_code( $res ) !== 200 ) {
        wp_send_json( array() );
    }

    $data = json_decode( wp_remote_retrieve_body( $res ), true );
    wp_send_json( is_array( $data ) ? $data : array() );
}
add_action( 'wp_ajax_syncbooking_avail', 'syncbooking_ajax_availability' );
add_action( 'wp_ajax_nopriv_syncbooking_avail', 'syncbooking_ajax_availability' );
