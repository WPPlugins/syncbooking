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

        // Calendario: PRECARICO server-side i giorni pieni dei mesi visibili (mese corrente + successivo),
        // così sono marcati subito senza dipendere dalla fetch ajax. La navigazione oltre usa il proxy.
        $sid_pre   = isset($website_data['id']) ? (string) $website_data['id'] : '';
        $full_days = array();
        if ($sid_pre !== '') {
            $y0 = (int) current_time('Y');
            $m0 = (int) current_time('n');
            for ($i = 0; $i < 2; $i++) {
                $mm = $m0 + $i; $yy = $y0;
                if ($mm > 12) { $mm -= 12; $yy++; }
                $full_days = array_merge($full_days, syncbooking_unavailable_days($sid_pre, $yy, $mm));
            }
        }
        wp_localize_script('syncbooking-custom-bar', 'syncbooking_full_days', array_values(array_unique($full_days)));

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
 * Interroga (server-side, con cache transient) la disponibilità di un mese.
 *
 * Endpoint: POST https://booking.syncbooking.com/api-availability/
 *   body: structure=ID & sb_year=YYYY & sb_month=M
 * Si usano gli alias sb_year/sb_month (NON year/month) perché WordPress
 * intercetta "year" come query var interna e manda la richiesta in 404.
 *
 * @return array JSON decodificato dell'API ({success, unavailable_days[], ...}) o array() in errore.
 */
function syncbooking_fetch_availability( $sid, $year, $month ) {
    $sid   = (string) $sid;
    $year  = (int) $year;
    $month = (int) $month;
    if ( $sid === '' || $year < 2000 || $month < 1 || $month > 12 ) {
        return array();
    }

    $cache_key = 'sbk_avail_' . md5( $sid . '_' . $year . '_' . $month );
    $cached    = get_transient( $cache_key );
    if ( is_array( $cached ) ) {
        return $cached;
    }

    $res = wp_remote_post(
        'https://booking.syncbooking.com/api-availability/',
        array(
            'timeout' => 12,
            'body'    => array(
                'structure' => $sid,
                'sb_year'   => $year,
                'sb_month'  => $month,
            ),
        )
    );
    if ( is_wp_error( $res ) || (int) wp_remote_retrieve_response_code( $res ) !== 200 ) {
        return array();
    }

    $data = json_decode( wp_remote_retrieve_body( $res ), true );
    $data = is_array( $data ) ? $data : array();
    set_transient( $cache_key, $data, 30 * MINUTE_IN_SECONDS );
    return $data;
}

/**
 * Solo l'elenco dei giorni pieni (ISO YYYY-MM-DD) di un mese.
 */
function syncbooking_unavailable_days( $sid, $year, $month ) {
    $data = syncbooking_fetch_availability( $sid, $year, $month );
    $days = ( isset( $data['unavailable_days'] ) && is_array( $data['unavailable_days'] ) ) ? $data['unavailable_days'] : array();
    return array_values( array_filter( array_map( 'strval', $days ) ) );
}

/**
 * Proxy AJAX (same-origin, id struttura nascosto) per la navigazione del calendario
 * oltre i mesi precaricati. Restituisce il JSON dell'API così com'è.
 */
function syncbooking_ajax_availability() {
    $wd    = get_option( 'syncbooking_website_data', array() );
    $sid   = isset( $wd['id'] ) ? (string) $wd['id'] : '';
    $year  = isset( $_GET['year'] )  ? (int) $_GET['year']  : 0;
    $month = isset( $_GET['month'] ) ? (int) $_GET['month'] : 0;

    wp_send_json( syncbooking_fetch_availability( $sid, $year, $month ) );
}
add_action( 'wp_ajax_syncbooking_avail', 'syncbooking_ajax_availability' );
add_action( 'wp_ajax_nopriv_syncbooking_avail', 'syncbooking_ajax_availability' );
