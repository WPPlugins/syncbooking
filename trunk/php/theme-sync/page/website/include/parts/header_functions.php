<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<?php 
/**
 * Example code demonstrating:
 * - Replacing cURL with wp_remote_get()
 * - Validation, sanitization, and escaping
 * - Nonce verification for form data
 */

// --------------------------------
$site_base = get_site_url(null, '/wp-content/plugins/syncbooking/php/theme-new/', 'https');
$site_url = "https://booking.syncbooking.com";

// Prevent direct file access
defined( 'ABSPATH' ) || exit;

// --------------------------------
// 1) Process form data with a nonce check
// --------------------------------
$selectedStructure = '';
if ( ! empty( $_POST['my_accommodation_nonce_field'] ) ) {
    $nonce = sanitize_text_field( wp_unslash( $_POST['my_accommodation_nonce_field'] ) );
    if ( wp_verify_nonce( $nonce, 'my_accommodation_nonce_action' ) ) {
        // Sanitize the user input
        $selectedStructure = ! empty( $_POST['structure'] )
            ? sanitize_text_field( wp_unslash( $_POST['structure'] ) )
            : '';
    }
}

// --------------------------------
// 2) Prepare data via wp_remote_get()
//    (same as your existing logic)
// --------------------------------

// Sanitize the hostname
$website = '';
if ( isset( $_SERVER['HTTP_HOST'] ) ) {
    $website = sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) );
}

$pass = get_option('syncbooking_api_key'); // nome del campo definito in register_setting()

// Oppure, se vuoi un default vuoto se non settato:
$pass = get_option('syncbooking_api_key', '');

$url  = 'https://booking.syncbooking.com/log_sync/data.php';

$args = array(
    'method'  => 'GET',
    'timeout' => 10,
    // Imposta i dati da inviare, se necessari
    'body'    => array(
        'pass'    => $pass,
        'website' => $website,
    ),
    // Prova a disabilitare temporaneamente la verifica SSL se necessario:
    // 'sslverify' => false,
);

$response = wp_remote_request( $url, $args );

if ( is_wp_error( $response ) ) {
    echo 'WP Error: ' . esc_html( $response->get_error_message() );
    return;
}

// Se non è un errore WP, ottieni il codice di stato HTTP
$status_code = wp_remote_retrieve_response_code( $response );
$body        = wp_remote_retrieve_body( $response );

// Controlla il codice di stato
if ( 200 !== $status_code ) {
    echo esc_html("Risposta HTTP non valida: $status_code!") . '<br>';
    return;
}

$structures = json_decode( $body, true );

if (json_last_error() !== JSON_ERROR_NONE) {
    echo esc_html("Risposta HTTP non valida: $status_code!" . json_last_error_msg()) . '<br>';

} else {
}

if ( ! is_array( $structures ) ) {
    echo esc_html("Risposta HTTP non valida: $status_code!") . '<br>';
    echo esc_html("Risposta HTTP non valida: $status_code!") . '<br>';
    echo esc_html("Risposta HTTP non valida: $status_code!") . '<br>';
    $structures = array();
}

// --------------------------------
// 3) Start outputting the form/HTML
// --------------------------------
?>