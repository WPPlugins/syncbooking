<?php

/**
 * The two families of the design (Cormorant Garamond + Jost) ship with this plugin,
 * under php/theme-sync/fonts, with the SIL Open Font License 1.1. They are always
 * served from there: the plugin does not depend on any theme and downloads nothing.
 */
function syncbooking_fonts_style_src() {
    return syncbooking_PLUGIN_URL . 'php/theme-sync/fonts/fonts.css?ver=' . syncbooking_PLUGIN_VERSION;
}

/**
 * Stylesheet of the booking and manage pages, which build their own HTML and need the
 * .bk-* rules. It ships with the plugin too (php/theme-sync/css/syncbooking_site.css)
 * and is kept in step with the SyncBooking Hospitality theme at release time - see
 * scripts/allinea_assets_dal_tema.py and the release checklist in README.md.
 */
function syncbooking_booking_css_src() {
    return syncbooking_PLUGIN_URL . 'php/theme-sync/css/syncbooking_site.css?ver=' . syncbooking_PLUGIN_VERSION;
}

/**
 * True when the active theme already loads those same two families on this page.
 *
 * The SyncBooking Hospitality theme bundles and enqueues them itself, so adding the
 * plugin's identical copy would only make the browser download the same fonts twice.
 * This never applies to the plugin's own booking and manage pages: those bypass the
 * theme entirely and always link the plugin's stylesheet.
 */
function syncbooking_fonts_served_by_theme() {
    if ( function_exists( 'syncthemehosp_enqueue_theme_fonts' ) ) {
        return true;
    }

    return wp_style_is( 'syncbooking_theme-fonts', 'enqueued' ) || wp_style_is( 'syncbooking_theme-fonts', 'registered' );
}

function syncbooking_enqueue_bar_assets() {
    // Controllo validità API Key
    $key_valid = (int) get_option( 'syncbooking_api_key_valid', 0 );
    if ( $key_valid !== 1 ) {
        return;
    }

    $items      = get_option( 'syncbooking_custom_bar_pages', [] );
    $current_id = get_queried_object_id();

    if ( is_singular( ['page','post'] ) && in_array( $current_id, $items, true ) ) {

        // Font del design (Cormorant Garamond + Jost): sempre quelli del plugin, ma
        // solo se la pagina non li ha gia' dal tema - altrimenti il browser
        // scaricherebbe due volte lo stesso file.
        $sb_dipendenze_barra = [];
        if ( ! syncbooking_fonts_served_by_theme() ) {
            wp_enqueue_style(
                'syncbooking-bar-fonts',
                syncbooking_fonts_style_src(),
                [],
                null
            );
            $sb_dipendenze_barra[] = 'syncbooking-bar-fonts';
        }

        // CSS della barra: file dedicato syncbooking_bar.css, servito LOCALE dal plugin
        // (self-contained). Si aggiorna con un rilascio del plugin.
        wp_enqueue_style(
            'syncbooking-bar',
            esc_url( syncbooking_PLUGIN_URL . 'php/bar-sync/css/syncbooking_bar.css' ),
            $sb_dipendenze_barra,
            syncbooking_PLUGIN_VERSION
        );

        // JS palette della barra: applica i colori da window.syncbooking_BAR ai CSS var. LOCALE.
        wp_enqueue_script(
            'syncbooking-bar-palette',
            esc_url( syncbooking_PLUGIN_URL . 'php/bar-sync/js/syncbooking_bar.js' ),
            [],
            syncbooking_PLUGIN_VERSION,
            true
        );

        // JS della barra (calendario range + submit + giorni pieni)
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
                $mdata = syncbooking_fetch_availability($sid_pre, $yy, $mm);
                if ( isset($mdata['unavailable_days']) && is_array($mdata['unavailable_days']) ) {
                    $full_days = array_merge($full_days, array_map('strval', $mdata['unavailable_days']));
                }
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

        // Colori della barra via window.syncbooking_BAR: syncbooking_bar.js li applica ai CSS var
        // (--sb-bar-bg ecc.). Seguono la palette del modello "Site Colors". Iniettato PRIMA del JS palette.
        $bar_cfg = array(
            'barBg'          => $barBg,
            'barLabel'       => $barLbl ?: '#e7bdb3',
            'barText'        => $barText,
            'barSubmitBg'    => $subBg,
            'barSubmitText'  => $subTxt,
            'barSubmitHover' => $subHov,
        );
        wp_add_inline_script(
            'syncbooking-bar-palette',
            'window.syncbooking_BAR = ' . wp_json_encode( $bar_cfg ) . ';',
            'before'
        );

        // Fallback server-side degli stessi colori (se il JS palette non parte), + neutrali.
        $css = ".sb-bookbar{"
             . "--syncbooking_maincolor:{$barBg};--syncbooking_barfont:{$barText};"
             . "--sb-bar-bg:{$barBg};--sb-bar-text:{$barText};"
             . "--sb-submit-bg:{$subBg};--sb-submit-text:{$subTxt};--sb-submit-hover:{$subHov};"
             . "--sb-ink:{$ink};--sb-muted:{$muted};--sb-line:{$line};";
        if ($barLbl) { $css .= "--sb-bar-label:{$barLbl};"; }
        $css .= "}";

        // Giorni pieni/sold-out: sbarrati nel calendario (iniettato qui perché syncbooking_bar.css non li contiene)
        $css .= ".sb-bookbar .sb-cal-day.is-full{position:relative;color:#c9b4ae;cursor:not-allowed;"
              . "text-decoration:line-through;text-decoration-color:{$barBg};text-decoration-thickness:1.5px;}"
              . ".sb-bookbar .sb-cal-day.is-full::after{content:'';position:absolute;left:14%;right:14%;top:50%;"
              . "height:1.5px;background:{$barBg};opacity:.55;transform:rotate(-12deg);pointer-events:none;}"
              . ".sb-bookbar .sb-cal-day.is-full:hover{background:transparent;}";

        // Barra 2 (semplice): solo i 2 bottoni su tutte le larghezze (syncbooking_bar.css non ha .sb-simple)
        $css .= ".sb-bookbar.sb-simple .sb-bar{display:none!important;}"
              . ".sb-bookbar.sb-simple .sb-mobile{display:flex!important;}";

        wp_add_inline_style('syncbooking-bar', $css);
    }
}
add_action( 'wp_enqueue_scripts', 'syncbooking_enqueue_bar_assets' );

/**
 * Interroga (server-side, con cache transient) la disponibilità di un mese.
 *
 * Endpoint: POST syncbooking_api_url( 'availability' ) - dal 15/10/2026 sull'admin.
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
        syncbooking_api_url( 'availability' ),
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

/**
 * Fallback quando NON c'e' ne' una stanza singola ne' uno split_offer per le date
 * richieste: cerca, per ogni stanza della struttura, il blocco di notti libere
 * CONTINUO piu' vicino al check-in richiesto (usando la stessa mappa per-stanza
 * gia' usata dal calendario, quindi cache-friendly), raggruppa le stanze che
 * condividono lo stesso blocco esatto, e per ognuno risolve titolo/capienza con
 * UNA sola chiamata api-search (non una per stanza) per quel blocco di date.
 * Ritorna al massimo $max_windows finestre, ordinate per data di inizio.
 */
function syncbooking_nearby_availability_windows( $structure_id, $arr_ts, $dep_ts, $max_windows = 4 ) {
    $structure_id = (string) $structure_id;
    if ( $structure_id === '' || ! $arr_ts || ! $dep_ts || ! function_exists( 'syncbooking_fetch_availability' ) ) {
        return array();
    }

    $DAY = 86400;

    // Mappa per-stanza (roomId -> {"YYYY-MM-DD": true}) sui mesi coperti dal
    // range richiesto + 1 mese di margine, per catturare blocchi che iniziano
    // subito dopo la departure richiesta.
    $y = (int) gmdate( 'Y', $arr_ts );
    $m = (int) gmdate( 'n', $arr_ts );
    $y1 = (int) gmdate( 'Y', $dep_ts );
    $m1 = (int) gmdate( 'n', $dep_ts );
    $months = array();
    while ( true ) {
        $months[ $y . '-' . $m ] = array( $y, $m );
        if ( $y > $y1 || ( $y === $y1 && $m >= $m1 ) ) {
            break;
        }
        $m++;
        if ( $m > 12 ) { $m = 1; $y++; }
    }
    $m_extra = $m1 + 1; $y_extra = $y1;
    if ( $m_extra > 12 ) { $m_extra = 1; $y_extra++; }
    $months[ $y_extra . '-' . $m_extra ] = array( $y_extra, $m_extra );

    $rooms_avail = array();
    foreach ( $months as $ym ) {
        $mdata = syncbooking_fetch_availability( $structure_id, $ym[0], $ym[1] );
        if ( empty( $mdata['rooms'] ) || ! is_array( $mdata['rooms'] ) ) {
            continue;
        }
        foreach ( $mdata['rooms'] as $rid => $dates ) {
            if ( ! is_array( $dates ) ) {
                continue;
            }
            if ( ! isset( $rooms_avail[ $rid ] ) ) {
                $rooms_avail[ $rid ] = array();
            }
            foreach ( $dates as $d ) {
                $rooms_avail[ $rid ][ (string) $d ] = true;
            }
        }
    }
    if ( ! $rooms_avail ) {
        return array();
    }

    // PRIMA di guardare lontano: dentro il periodo ESATTO richiesto, qualche stanza e'
    // gia' libera anche solo in parte (es. lo stesso blocco che alimenta uno Split
    // Booking)? L'utente vuole vedere cosa c'e' di libero nei giorni che ha scelto, non
    // finestre lontane nel tempo - quindi qui NON si scarta nulla in base alla durata:
    // anche una singola notte dentro il periodo richiesto va mostrata.
    $windows = array(); // "$from-$to" => ['from'=>ts,'to'=>ts]
    foreach ( $rooms_avail as $free_map ) {
        $probe = $arr_ts;
        while ( $probe < $dep_ts ) {
            if ( empty( $free_map[ gmdate( 'Y-m-d', $probe ) ] ) ) {
                $probe += $DAY;
                continue;
            }
            $block_from = $probe;
            while ( $probe < $dep_ts && ! empty( $free_map[ gmdate( 'Y-m-d', $probe ) ] ) ) {
                $probe += $DAY;
            }
            $key = $block_from . '-' . $probe;
            if ( ! isset( $windows[ $key ] ) ) {
                $windows[ $key ] = array( 'from' => $block_from, 'to' => $probe );
            }
        }
    }

    if ( ! $windows ) {
        // Nessuna stanza libera nemmeno in parte nel periodo richiesto: allora si guarda
        // in avanti. Dal check-in richiesto (o da oggi se gia' passato), la prima notte
        // libera entro 30 giorni, poi il blocco continuo da li'.
        $today0 = (int) strtotime( 'today midnight' );
        foreach ( $rooms_avail as $free_map ) {
            $cursor = max( $arr_ts, $today0 );
            $found_start = null;
            for ( $i = 0; $i < 30; $i++ ) {
                $probe = $cursor + $i * $DAY;
                if ( ! empty( $free_map[ gmdate( 'Y-m-d', $probe ) ] ) ) {
                    $found_start = $probe;
                    break;
                }
            }
            if ( $found_start === null ) {
                continue;
            }
            $nights = 0;
            $probe   = $found_start;
            while ( $nights < 21 && ! empty( $free_map[ gmdate( 'Y-m-d', $probe ) ] ) ) {
                $nights++;
                $probe += $DAY;
            }
            $block_to = $found_start + $nights * $DAY;
            $key      = $found_start . '-' . $block_to;
            if ( ! isset( $windows[ $key ] ) ) {
                $windows[ $key ] = array( 'from' => $found_start, 'to' => $block_to );
            }
        }
        // Scarta le finestre PIU' CORTE del soggiorno richiesto: se nel mezzo del periodo
        // richiesto c'e' un giorno senza nessuna disponibilita' (es. 8->10 con il 9 pieno
        // per tutte le stanze), il blocco continuo trovato per alcune stanze puo' fermarsi
        // a 1 sola notte - un'opzione del genere non risponde alla richiesta e confonderebbe
        // piu' che aiutare, quindi non va proposta. Questo filtro si applica SOLO alle
        // finestre future: quelle dentro il periodo richiesto (sopra) vanno sempre mostrate,
        // anche se piu' corte, perche' sono la disponibilita' reale in quei giorni.
        $requested_nights = max( 1, (int) round( ( $dep_ts - $arr_ts ) / $DAY ) );
        $windows = array_filter( $windows, function ( $w ) use ( $DAY, $requested_nights ) {
            return ( ( $w['to'] - $w['from'] ) / $DAY ) >= $requested_nights;
        } );
    }
    if ( ! $windows ) {
        return array();
    }
    uasort( $windows, function ( $a, $b ) { return $a['from'] <=> $b['from']; } );
    $windows = array_slice( $windows, 0, max( 1, (int) $max_windows ) );

    // Una chiamata api-search per finestra (guests=1/houses=1: nessun filtro di
    // capienza) per ottenere titolo + capienza REALI di tutte le stanze libere
    // in quella finestra esatta.
    $out = array();
    foreach ( $windows as $win ) {
        $res = wp_remote_post(
            syncbooking_api_url( 'search' ),
            array(
                'timeout' => 10,
                'body'    => array(
                    'arrival'       => $win['from'],
                    'departure'     => $win['to'],
                    'accommodation' => $structure_id,
                    'lang'          => 'en',
                    'houses'        => 1,
                    'guests'        => 1,
                ),
            )
        );
        if ( is_wp_error( $res ) ) {
            continue;
        }
        $j = json_decode( wp_remote_retrieve_body( $res ), true );
        $rooms_here = ( isset( $j['availability']['available_rooms'] ) && is_array( $j['availability']['available_rooms'] ) )
            ? $j['availability']['available_rooms'] : array();
        $options = array();
        foreach ( $rooms_here as $r ) {
            $title = (string) ( $r['title'] ?? '' );
            if ( $title === '' || isset( $options[ $title ] ) ) {
                continue;
            }
            $options[ $title ] = array( 'title' => $title, 'people' => (int) ( $r['people'] ?? 0 ) );
        }
        if ( ! $options ) {
            continue;
        }
        $out[] = array(
            'from'         => (int) $win['from'],
            'to'           => (int) $win['to'],
            'from_display' => gmdate( 'd/m', $win['from'] ),
            'to_display'   => gmdate( 'd/m', $win['to'] ),
            // d/m/y: stesso formato di syncbooking_arrive/syncbooking_depart nell'URL di ricerca
            // (vedi bar.js), cosi' il link "cerca queste date" puo' essere costruito direttamente.
            'arrive_param' => gmdate( 'd/m/y', $win['from'] ),
            'depart_param' => gmdate( 'd/m/y', $win['to'] ),
            'options'      => array_values( $options ),
        );
    }

    return $out;
}

/**
 * Costruisce un oggetto "split_offer"-shaped (stessa forma di quello dell'api-search:
 * title/description/segments/price/select_payload) a partire da due oggetti stanza REALI
 * (gia' risolti via api-search) e dalla notte di confine tra le due tratte. Usata da
 * syncbooking_all_split_combos() per generare piu' combinazioni, con lo stesso shape
 * che booking.php gia' sa renderizzare per lo split_offer singolo dell'api-search.
 */
function syncbooking_build_split_offer( $room1, $room2, $arr_ts, $boundary_ts, $dep_ts ) {
    $DAY = 86400;
    $room_id1 = (string) ( $room1['room_id'] ?? '' );
    $room_id2 = (string) ( $room2['room_id'] ?? '' );
    $title1 = (string) ( $room1['title'] ?? '' );
    $title2 = (string) ( $room2['title'] ?? '' );
    $total  = (float) ( $room1['price']['total'] ?? 0 ) + (float) ( $room2['price']['total'] ?? 0 );
    $nights_total = max( 1, (int) round( ( $dep_ts - $arr_ts ) / $DAY ) );

    $seg1 = array(
        'room'         => $room1,
        'from'         => $arr_ts,
        'to'           => $boundary_ts,
        'from_display' => gmdate( 'd/m/y', $arr_ts ),
        'to_display'   => gmdate( 'd/m/y', $boundary_ts ),
        'nights'       => (int) round( ( $boundary_ts - $arr_ts ) / $DAY ),
        'price'        => $room1['price'] ?? array(),
    );
    $seg2 = array(
        'room'         => $room2,
        'from'         => $boundary_ts,
        'to'           => $dep_ts,
        'from_display' => gmdate( 'd/m/y', $boundary_ts ),
        'to_display'   => gmdate( 'd/m/y', $dep_ts ),
        'nights'       => (int) round( ( $dep_ts - $boundary_ts ) / $DAY ),
        'price'        => $room2['price'] ?? array(),
    );

    $sp1 = $room1['select_payload'] ?? array();

    return array(
        'title'       => 'Split Booking ' . $title1 . ' + ' . $title2,
        'description' => 'We don\'t have availability for the selected dates. We can offer one room for the first part of the stay (From '
            . gmdate( 'd/m/y', $arr_ts ) . ' to ' . gmdate( 'd/m/y', $boundary_ts ) . ' - Ref. ' . $room_id1
            . ') and a second room for the remaining part (From ' . gmdate( 'd/m/y', $boundary_ts ) . ' to ' . gmdate( 'd/m/y', $dep_ts )
            . ' - Ref. ' . $room_id2 . ').',
        'segments'    => array( $seg1, $seg2 ),
        'first_photo' => $room1['first_photo'] ?? '',
        'price'       => array(
            'total'           => $total,
            'total_formatted' => number_format( $total, 0, ',', '.' ),
            'per_night'       => $total / $nights_total,
        ),
        'select_payload' => array(
            'room_id'                   => $room_id1 . ',' . $room_id2,
            'price'                     => $total,
            'payment_inadvance_percent' => $sp1['payment_inadvance_percent'] ?? 100,
            'split_yes_timestamp'       => $boundary_ts,
        ),
    );
}

/**
 * Enumera TUTTE le combinazioni valide "split a 2 tratte" (stanza A per la prima parte
 * del soggiorno, stanza B per il resto) che coprono l'INTERO periodo richiesto - a
 * differenza del singolo split_offer dell'api-search (sempre e solo UNA proposta), qui si
 * esplorano tutti i punti di taglio possibili e, per ognuno, tutte le stanze REALMENTE
 * libere su entrambi i lati con capienza sufficiente. Usa la stessa mappa per-stanza del
 * calendario (cache-friendly) per scartare localmente i punti di taglio senza speranza,
 * poi risolve titolo/capienza/prezzo REALI con 2 chiamate api-search per punto di taglio
 * (una per lato, mai una per singola stanza). Ordina per prezzo totale crescente.
 */
function syncbooking_all_split_combos( $structure_id, $arr_ts, $dep_ts, $min_people = 1, $max_combos = 4, $max_boundaries = 6 ) {
    $structure_id = (string) $structure_id;
    if ( $structure_id === '' || ! $arr_ts || ! $dep_ts || $dep_ts <= $arr_ts || ! function_exists( 'syncbooking_fetch_availability' ) ) {
        return array();
    }

    $DAY = 86400;

    $y  = (int) gmdate( 'Y', $arr_ts );
    $m  = (int) gmdate( 'n', $arr_ts );
    $y1 = (int) gmdate( 'Y', $dep_ts );
    $m1 = (int) gmdate( 'n', $dep_ts );
    $months = array();
    while ( true ) {
        $months[ $y . '-' . $m ] = array( $y, $m );
        if ( $y > $y1 || ( $y === $y1 && $m >= $m1 ) ) {
            break;
        }
        $m++;
        if ( $m > 12 ) { $m = 1; $y++; }
    }

    $rooms_avail = array();
    foreach ( $months as $ym ) {
        $mdata = syncbooking_fetch_availability( $structure_id, $ym[0], $ym[1] );
        if ( empty( $mdata['rooms'] ) || ! is_array( $mdata['rooms'] ) ) {
            continue;
        }
        foreach ( $mdata['rooms'] as $rid => $dates ) {
            if ( ! is_array( $dates ) ) {
                continue;
            }
            if ( ! isset( $rooms_avail[ $rid ] ) ) {
                $rooms_avail[ $rid ] = array();
            }
            foreach ( $dates as $d ) {
                $rooms_avail[ $rid ][ (string) $d ] = true;
            }
        }
    }
    if ( ! $rooms_avail ) {
        return array();
    }

    // Notti richieste (check-in incluso, check-out escluso).
    $nights = array();
    for ( $t = $arr_ts; $t < $dep_ts; $t += $DAY ) {
        $nights[] = $t;
    }
    $n_nights = count( $nights );
    if ( $n_nights < 2 ) {
        return array(); // 1 sola notte: non c'e' spazio per uno split a 2 tratte.
    }

    // Per ogni notte di confine candidata (posizione 1..n-1), verifica LOCALMENTE (nessuna
    // chiamata esterna) se esiste almeno una stanza libera per tutta la prima tratta e
    // almeno una per tutta la seconda - scarta subito i confini impossibili.
    $candidate_boundaries = array();
    for ( $i = 1; $i < $n_nights; $i++ ) {
        $boundary_ts = $nights[ $i ];
        $has_first  = false;
        $has_second = false;
        foreach ( $rooms_avail as $free_map ) {
            if ( ! $has_first ) {
                $ok = true;
                for ( $k = 0; $k < $i; $k++ ) {
                    if ( empty( $free_map[ gmdate( 'Y-m-d', $nights[ $k ] ) ] ) ) { $ok = false; break; }
                }
                if ( $ok ) { $has_first = true; }
            }
            if ( ! $has_second ) {
                $ok = true;
                for ( $k = $i; $k < $n_nights; $k++ ) {
                    if ( empty( $free_map[ gmdate( 'Y-m-d', $nights[ $k ] ) ] ) ) { $ok = false; break; }
                }
                if ( $ok ) { $has_second = true; }
            }
            if ( $has_first && $has_second ) {
                break;
            }
        }
        if ( $has_first && $has_second ) {
            $candidate_boundaries[] = $boundary_ts;
            if ( count( $candidate_boundaries ) >= max( 1, (int) $max_boundaries ) ) {
                break;
            }
        }
    }
    if ( ! $candidate_boundaries ) {
        return array();
    }

    // Per ogni confine candidato: UNA chiamata api-search per lato (tutte le stanze REALMENTE
    // libere per quella tratta esatta, con titolo/capienza/prezzo veri), poi incrocio lato1 x
    // lato2 filtrando per capienza >= ospiti richiesti.
    $fetch_side_rooms = function ( $from_ts, $to_ts ) use ( $structure_id, $min_people ) {
        $res = wp_remote_post(
            syncbooking_api_url( 'search' ),
            array(
                'timeout' => 10,
                'body'    => array(
                    'arrival'       => $from_ts,
                    'departure'     => $to_ts,
                    'accommodation' => $structure_id,
                    'lang'          => 'en',
                    'houses'        => 1,
                    'guests'        => 1,
                ),
            )
        );
        if ( is_wp_error( $res ) ) {
            return array();
        }
        $j = json_decode( wp_remote_retrieve_body( $res ), true );
        $rooms = ( isset( $j['availability']['available_rooms'] ) && is_array( $j['availability']['available_rooms'] ) )
            ? $j['availability']['available_rooms'] : array();
        return array_values( array_filter( $rooms, function ( $r ) use ( $min_people ) {
            return (int) ( $r['people'] ?? 0 ) >= max( 1, (int) $min_people );
        } ) );
    };

    $combos = array();
    foreach ( $candidate_boundaries as $boundary_ts ) {
        $first_rooms  = $fetch_side_rooms( $arr_ts, $boundary_ts );
        $second_rooms = $fetch_side_rooms( $boundary_ts, $dep_ts );
        if ( ! $first_rooms || ! $second_rooms ) {
            continue;
        }
        foreach ( $first_rooms as $r1 ) {
            foreach ( $second_rooms as $r2 ) {
                if ( ( $r1['room_id'] ?? '1' ) === ( $r2['room_id'] ?? '2' ) ) {
                    continue; // mai la stessa stanza fisica sui due lati
                }
                $combos[] = syncbooking_build_split_offer( $r1, $r2, $arr_ts, $boundary_ts, $dep_ts );
            }
        }
    }
    if ( ! $combos ) {
        return array();
    }

    usort( $combos, function ( $a, $b ) {
        return ( $a['price']['total'] ?? 0 ) <=> ( $b['price']['total'] ?? 0 );
    } );

    return array_slice( $combos, 0, max( 1, (int) $max_combos ) );
}

/**
 * Proxy AJAX per il fallback "For these dates we have only these options" + le combinazioni
 * Split Booking multiple (search AJAX, senza reload pagina): stessa struttura JSON del ramo PHP.
 */
function syncbooking_ajax_nearby_availability() {
    $wd     = get_option( 'syncbooking_website_data', array() );
    $sid    = isset( $wd['id'] ) ? (string) $wd['id'] : '';
    $arr    = isset( $_GET['arrival'] )   ? (int) $_GET['arrival']   : 0;
    $dep    = isset( $_GET['departure'] ) ? (int) $_GET['departure'] : 0;
    $guests = isset( $_GET['guests'] ) ? max( 1, (int) $_GET['guests'] ) : 1;
    $houses = isset( $_GET['houses'] ) ? (int) $_GET['houses'] : 1;

    // Lo split e' sempre 1 stanza alla volta in sequenza, mai 2+ stanze simultanee: con 2+
    // case richieste (contemporaneamente) non risponde alla richiesta - vedi booking.php.
    $splits = ( $houses <= 1 ) ? syncbooking_all_split_combos( $sid, $arr, $dep, $guests ) : array();

    wp_send_json( array(
        'windows' => syncbooking_nearby_availability_windows( $sid, $arr, $dep ),
        'splits'  => $splits,
    ) );
}
add_action( 'wp_ajax_syncbooking_nearby', 'syncbooking_ajax_nearby_availability' );
add_action( 'wp_ajax_nopriv_syncbooking_nearby', 'syncbooking_ajax_nearby_availability' );
