<?php
if ( ! defined( 'ABSPATH' ) ) exit;

// Funzione per richiedere e salvare i dati dall'endpoint esterno
function syncbooking_fetch_and_save_website_data() {
    // Ottieni il site_name direttamente dal sito WordPress
    $site_name = get_site_url();
    $api_key = get_option('syncbooking_api_key');

    if (empty($api_key)) {
        echo esc_html("Errore: api_key non impostata") . '<br>';
        return;
    }

    $saved_data = get_option('syncbooking_website_data');
    if (empty($saved_data)) {
        //echo "syncbooking_website_data vuoto, avvio comunque richiesta API...<br>";
    } else {
        //echo "syncbooking_website_data già popolato, procedo con aggiornamento quotidiano...<br>";
    }

    // URL del tuo endpoint esterno corretto
    $url = "https://admin.syncbooking.com/website_data?site_name=" . urlencode($site_name) . "&api_key=" . urlencode($api_key);

    // Effettua la richiesta GET tramite wp_remote_get()
    $response = wp_remote_get($url);

    // Controlla eventuali errori
    if (is_wp_error($response)) {
        echo esc_html("Errore richiesta API: " . $response->get_error_message()) . '<br>';
        return;
    }


    // Decodifica la risposta JSON
    $body = wp_remote_retrieve_body($response);
    //echo "Risposta API: $body<br>";

    $data = json_decode($body, true);

    // Controlla che i dati siano validi
    if (!empty($data)) {
        update_option('syncbooking_website_data', $data);
        echo esc_html("Data Received from Sync Booking!") . '<br>';
    } else {
        echo esc_html("Error: API Response null, contact Assistance!") . '<br>';
    }

    syncbooking_fetch_and_save_website_data2();
}

function syncbooking_find_and_save_template_pages() {
    // Trova una pagina con template "syncbooking-template.php"
    $booking_args = array(
        'post_type'      => 'page',
        'post_status'    => 'publish',
        'meta_key'       => '_wp_page_template',
        'meta_value'     => 'syncbooking-template.php',
        'posts_per_page' => 1,
        'fields'         => 'ids',
    );
    $booking_pages = get_posts( $booking_args );
    if ( ! empty( $booking_pages ) ) {
        $booking_page_id = $booking_pages[0];
        update_option( 'syncbooking_booking_page', $booking_page_id );
    }

    // Trova una pagina con template "syncbooking-template-manage.php"
    $manage_args = array(
        'post_type'      => 'page',
        'post_status'    => 'publish',
        'meta_key'       => '_wp_page_template',
        'meta_value'     => 'syncbooking-template-manage.php',
        'posts_per_page' => 1,
        'fields'         => 'ids',
    );
    $manage_pages = get_posts( $manage_args );
    if ( ! empty( $manage_pages ) ) {
        $manage_booking_page_id = $manage_pages[0];
        update_option( 'syncbooking_manage_booking_page', $manage_booking_page_id );
    }
}
add_action( 'init', 'syncbooking_find_and_save_template_pages' );


function syncbooking_fetch_and_save_website_data2() {
    $site_name = get_site_url();
    $api_key   = get_option('syncbooking_api_key');

    if (empty($api_key)) {
        echo '<div style="color:red;">Errore: api_key non impostata</div>';
        return;
    }

    $url = "https://admin.syncbooking.com/api/website_data_wp";

    // Recupera le pagine personalizzate
    $booking_page_id        = get_option('syncbooking_booking_page');
    $manage_booking_page_id = get_option('syncbooking_manage_booking_page');
    $contact_page_url       = get_option('syncbooking_contact_page_url');

    $custom_pages = [];

    if (!empty($booking_page_id)) {
        $custom_pages['booking'] = [
            'id'    => $booking_page_id,
            'title' => get_the_title($booking_page_id),
            'url'   => get_permalink($booking_page_id),
        ];
    }

    if (!empty($manage_booking_page_id)) {
        $custom_pages['manage'] = [
            'id'    => $manage_booking_page_id,
            'title' => get_the_title($manage_booking_page_id),
            'url'   => get_permalink($manage_booking_page_id),
        ];
    }

    if (!empty($contact_page_url)) {
        $custom_pages['contact'] = [
            'id'    => null,
            'title' => null,
            'url'   => esc_url_raw($contact_page_url),
        ];
    }

    // Prepara i dati in JSON
    $json_data = [
        'api_key'      => $api_key,
        'site_name'    => $site_name,
        'custom_pages' => $custom_pages,
    ];

    // Esegui la richiesta POST JSON
    $response = wp_remote_post($url, [
        'headers' => [
            'Content-Type' => 'application/json',
        ],
        'body'    => json_encode($json_data),
        'timeout' => 10,
    ]);

    // Gestione errore
    if (is_wp_error($response)) {
        return;
    }

    // Recupera la risposta e stampa il risultato
    $body = wp_remote_retrieve_body($response);
    $code = wp_remote_retrieve_response_code($response);
}




// Puoi eseguire questa funzione in un hook specifico
/* 1.  — Aggiungi l’intervallo di 5 minuti
-------------------------------------------------------------- */
/* 1. — Aggiungi l’intervallo di 5 minuti
-------------------------------------------------------------- */
add_filter( 'cron_schedules', function ( $schedules ) {
    $schedules['five_minutes'] = array(
        'interval' => 300, // 300 secondi = 5 minuti
        'display'  => __( 'Every 5 Minutes', 'syncbooking' ),
    );
    return $schedules;
});

/* 2. — Aggancia il job all’intervallo nuovo
-------------------------------------------------------------- */
add_action( 'syncbooking_five_min_event', 'syncbooking_fetch_and_save_website_data' );

/* 3. — Attivazione
-------------------------------------------------------------- */
register_activation_hook( __FILE__, 'syncbooking_activate_cron' );
function syncbooking_activate_cron() {

    // Rimuove eventuali hook obsoleti
    wp_clear_scheduled_hook( 'syncbooking_daily_event' );

    // Registra il nuovo evento se non già pianificato
    if ( ! wp_next_scheduled( 'syncbooking_five_min_event' ) ) {
        wp_schedule_event( time(), 'five_minutes', 'syncbooking_five_min_event' );
    }
}

/* 4. — Disattivazione
-------------------------------------------------------------- */
register_deactivation_hook( __FILE__, 'syncbooking_deactivate_cron' );
function syncbooking_deactivate_cron() {
    wp_clear_scheduled_hook( 'syncbooking_five_min_event' );
}