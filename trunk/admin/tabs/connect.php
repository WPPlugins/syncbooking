<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<?php
// Recupera la lingua corrente (es. "en_US", "it_IT", ecc.)
$locale = get_locale();

// Array di traduzioni per 15 lingue comuni (qui ne vengono usate solo 2 come esempio)
$translations = array(
    'en' => array(
        'connect_your_website'       => 'Connect Your Website',
        'website_address'            => 'Website Address',
        'your_website_is'            => 'Your website is',
        'api_key'                    => 'API KEY',
        'insert_api_key'             => 'Enter your API Key.',
        'activate_instructions'      => 'To activate this plugin, simply retrieve your API Key by visiting <a href="%s" target="_blank">https://admin.syncbooking.com/general</a>.',
        'connection_steps_title'     => '1. How to Connect Your Site',
        'connection_steps_step1'     => 'Step 1: Retrieve your API Key from your SyncBooking profile.',
        'connection_steps_step2'     => 'Step 2: Enter the API Key in the field provided.',
        'connection_steps_step3'     => 'Step 3: Click the Save button to connect your website.',
        'support_message'            => 'If you have any issues, contact support via WhatsApp.',
        'whatsapp_button'            => 'Contact Support',
        'booking_page_info'          => 'The plugin generates a "Standard Booking Page" (where users are redirected when they start a reservation) and a standard "Manage Booking Page" (where users can manage bookings). You can change the Slug of the Page and the URL of the page as you want.',
        'booking_page_title'         => 'Booking Page Settings',
        'select_booking_page'        => 'Select the booking page:',
        'select_template'            => 'Select the template:',
        'recreate_booking_page'      => 'Recreate Booking Page',
        'connection_steps_title_2'   => '2. Create Booking Page on WP',
        'connection_steps_step1_2'   => 'Step 1: The Plugin create a Booking Page.',
        'connection_steps_step2_2'   => 'Step 2: The Booking Page has custom Template.',
        'connection_steps_step3_2'   => 'Step 3: You can custom the Booking Page in the Graphics Tab.',
        'connection_steps_title_3'   => '3. Open your Booking Page',
        'connection_steps_step1_3'   => 'Step 1: After that you connect the Plugin with Sync Booking, you can edit all Rooms details on Sync Booking.',
        'connection_steps_step2_3'   => 'Step 2: You have to set profile, prices, calendars, rooms on Sync Booking.',
        'connection_steps_step3_3'   => 'Step 3: Open the Booking Page to see if works.',
        'error_page'                 => "Booking Page don't found. Please re-create it, or contact WhatsAPP assistance",
        'api_key_valid'              => 'API Key is valid!',
        'api_key_invalid'            => 'API Key is not valid.',
        'booking_page_link'          => 'The Booking Page is working, here the Link:',
    ),
    'it' => array(
        'connect_your_website'       => '1. Collega il Tuo Sito Web',
        'website_address'            => 'Indirizzo Sito Web',
        'your_website_is'            => 'Il tuo sito Web è',
        'api_key'                    => 'API KEY',
        'insert_api_key'             => 'Inserisci la tua API Key.',
        'activate_instructions'      => 'Per attivare questo plugin, basta recuperare la tua API Key visitando <a href="%s" target="_blank">https://admin.syncbooking.com/general</a>.',
        'connection_steps_title'     => 'Come Collegare il Tuo Sito',
        'connection_steps_step1'     => 'Passo 1: Recupera la tua API Key dal profilo SyncBooking.',
        'connection_steps_step2'     => 'Passo 2: Inserisci la API Key nel campo apposito.',
        'connection_steps_step3'     => 'Passo 3: Clicca su Salva per collegare il tuo sito.',
        'support_message'            => 'In caso di problemi scrivi all’assistenza WhatsApp.',
        'whatsapp_button'            => 'Contatta Supporto',
        'booking_page_info'          => "Il plugin genera una pagina di prenotazione standard dove gli utenti vengono reindirizzati all'inizio della prenotazione. Puoi personalizzare lo Slug della pagina e l'URL finale della pagina come preferisci",
        'booking_page_title'         => 'Impostazioni Pagina di Booking',
        'select_booking_page'        => 'Seleziona la pagina di booking:',
        'select_template'            => 'Seleziona il template:',
        'recreate_booking_page'      => 'Ricrea Pagina di Booking',
        'connection_steps_title_2'   => '2. Crea una Pagina WP per le Prenotazioni',
        'connection_steps_step1_2'   => 'Step 1: Il Plugin crea una pagina WP per le prenotazioni.',
        'connection_steps_step2_2'   => 'Step 2: La pagina delle prenotazioni ha un Template personalizzato.',
        'connection_steps_step3_2'   => 'Step 3: Puoi personalizzare la pagina delle prenotazioni nel Tab Graphics.',
        'connection_steps_title_3'   => '3. Apri la tua Pagina di Booking',
        'connection_steps_step1_2'   => 'Passo 1: Dopo di che colleghi il Plugin a Sync Booking, potrai modificare tutti i dettagli delle camere su Sync Booking.',
        'connection_steps_step2_2'   => 'Passo 2: Devi impostare il profilo, i prezzi, i calendari e le camere su Sync Booking.',
        'connection_steps_step3_2'   => 'Passo 3: Apri la pagina di prenotazione per verificare se funziona.',
        'error_page'                 => "Pagine di Booking non trovata. Per piacere ricreala oppure contatta l'assistenza!",
        'api_key_valid'              => 'API Key è valida!',
        'api_key_invalid'            => 'API Key non è valida.',
        'booking_page_link'          => 'La pagina di Booking funziona correttamente. Ecco il Link: ',
    )
);

// Determina la lingua corretta
$short_lang = substr($locale, 0, 2);
$lang = isset($translations[$short_lang]) ? $short_lang : 'en';
$t = $translations[$lang];

// Recupera la API Key salvata
$apiKey = get_option('syncbooking_api_key');

// Recupera la API Key salvata
$apiKey = get_option('syncbooking_api_key');

// Nome dell’opzione di stato (0 = non valida, 1 = valida)
$status_option = 'syncbooking_api_key_valid';

// Legge lo stato già salvato
$old_status = (int) get_option( $status_option, 0 );

$validationMessage = '';
$is_valid = false;

if ( ! empty( $apiKey ) ) {
    $website = get_site_url();
    $url = add_query_arg( array(
        'website' => rawurlencode( $website ),
        'api_key' => rawurlencode( $apiKey ),
    ), 'https://admin.syncbooking.com/website_data' );

    $response = wp_remote_get( $url, array(
        'headers' => array( 'Accept' => 'application/json' ),
        'timeout' => 10,
    ) );

    if ( is_wp_error( $response ) ) {
        $validationMessage = 'Errore durante la validazione della API Key.';
    } else {
        $body = wp_remote_retrieve_body( $response );
        $data = json_decode( $body, true );

        if ( is_array( $data ) && isset( $data['id'] ) && is_numeric( $data['id'] ) && $data['id'] > 0 ) {
            $validationMessage = 'La API Key è valida.';
            $is_valid = true;
        } else {
            $validationMessage = 'Risposta non valida dal server.';
        }
    }
} else {
    $validationMessage = 'Nessuna API Key impostata.';
}

// Converte in intero 0/1
$new_status = $is_valid ? 1 : 0;

// Aggiorna nel DB solo se cambia
if ( $new_status !== $old_status ) {
    update_option( $status_option, $new_status );
}

?>

<form id="myForm" method="post" action="options.php">
    <?php settings_fields('syncbooking-connect-group'); ?>
    <?php do_settings_sections('syncbooking-connect-group'); ?>

    <div class="syncbooking-connect">
        <!-- Header con supporto WhatsApp -->
        <div class="syncbooking-header">
            <h1>Assistenza Clienti</h1>
            <p><?php echo esc_html($t['support_message']); ?></p>
            <a href="https://wa.me/393281214790" target="_blank" class="button button-primary">
                <?php echo esc_html($t['whatsapp_button']); ?>
            </a>
        </div>
        
        <h2><?php echo esc_html($t['connect_your_website']); ?></h2>
        
        <!-- Campo nascosto per l'indirizzo del sito -->
        <input type="hidden" id="syncbooking_website" name="syncbooking_website" value="<?php echo esc_url(get_site_url()); ?>" />

        <div class="syncbooking-cards">
            <!-- 🟢 Card 1: Spiegazione -->
            <div class="syncbooking-card jetpack-style">
                <h3><?php echo esc_html($t['connection_steps_title']); ?></h3>
                <ul class="syncbooking-steps">
                    <li><?php echo esc_html($t['connection_steps_step1']); ?></li>
                    <li><?php echo esc_html($t['connection_steps_step2']); ?></li>
                    <li><?php echo esc_html($t['connection_steps_step3']); ?></li>
                </ul>
            </div>
            
            <!-- 🟢 Card API Key -->
            <div class="syncbooking-card jetpack-style">
                <h3><?php echo esc_html($validationMessage); ?></h3>
                <p><?php echo esc_html(esc_html($t['insert_api_key'])); ?></p>
                <input type="text" name="syncbooking_api_key" value="<?php echo esc_attr($apiKey); ?>" class="regular-text" />
                <p class="description">
                    <?php printf(wp_kses_post($t['activate_instructions']), esc_url('https://admin.syncbooking.com/general')); ?>
                </p>
                <!-- Pulsante "Check API Key" (rimane nel markup per eventuali necessità) -->
                <!-- Mostra qui il risultato della validazione effettuata in PHP -->
                
            </div>

            <!-- 🟢 Card 2: Istruzioni per la creazione della pagina di Booking -->
            <div class="syncbooking-card jetpack-style">
                <h3><?php echo esc_html($t['connection_steps_title_2']); ?></h3>
                <ul class="syncbooking-steps">
                    <li><?php echo esc_html($t['connection_steps_step1_2']); ?></li>
                    <li><?php echo esc_html($t['connection_steps_step2_2']); ?></li>
                    <li><?php echo esc_html($t['connection_steps_step3_2']); ?></li>
                </ul>
            </div>

            <!-- 🟢 Card 3: Impostazioni Pagina Booking -->
            <div class="syncbooking-card jetpack-style">
                <h3><?php echo esc_html($t['booking_page_title']); ?></h3>
                <p><?php echo esc_html($t['booking_page_info']); ?></p>

                <?php
                // Recupera tutte le pagine e filtra quelle con il template 'syncbooking-template.php'
                $all_pages = get_pages();
                $syncbooking_pages = array();

                foreach ($all_pages as $page) {
                    $template = get_post_meta($page->ID, '_wp_page_template', true);

                    if ($template === 'syncbooking-template.php') {
                        $syncbooking_pages[] = $page;
                    } elseif ($template === 'syncbooking-template-manage.php') {
                        $manage_booking_pages[] = $page;
                    }
                }
                ?>

                    <?php if ( ! empty( $syncbooking_pages ) ) : ?>
                    <label><?php echo esc_html($t['select_booking_page']); ?></label>
                    <div class="syncbooking-select-edit-container" style="display: flex; align-items: center;">
                        <select name="syncbooking_booking_page" id="syncbooking_booking_page">
                            <?php
                            $selected_page = get_option('syncbooking_booking_page');
                            foreach ( $syncbooking_pages as $page ) {
                                echo '<option value="' . esc_attr($page->ID) . '" ' . selected($selected_page, $page->ID, false) . '>' . esc_html($page->post_title) . '</option>';
                            }
                            ?>
                        </select>
                        <?php
                        if ( ! $selected_page ) {
                            $selected_page = $syncbooking_pages[0]->ID;
                        }
                        $edit_page_url = get_edit_post_link( $selected_page );
                        ?>
                        <a href="<?php echo esc_url( $edit_page_url ); ?>" target="_blank" id="syncbooking-edit-page-link" class="button button-primary" style="margin-left: 10px;">
                            <?php echo isset($t['edit_booking_page']) ? esc_html($t['edit_booking_page']) : esc_html__('Edit', 'syncbooking'); ?>
                        </a>
                    </div>

                <?php else : ?>
                    <p><b><?php echo esc_html($t['error_page']); ?></b></p>
                <?php endif; ?>

                <?php if (!empty($manage_booking_pages)) : ?>
                    <label>Select Manage Booking Page:</label>
                    <div class="syncbooking-select-edit-container" style="display: flex; align-items: center;">
                        <select name="syncbooking_manage_booking_page" id="syncbooking_manage_booking_page">
                            <?php
                            $selected_manage_page = get_option('syncbooking_manage_booking_page');
                            foreach ($manage_booking_pages as $page) {
                                echo '<option value="' . esc_attr($page->ID) . '" ' . selected($selected_manage_page, $page->ID, false) . '>' . esc_html($page->post_title) . '</option>';
                            }
                            ?>
                        </select>
                        <?php
                        if (!$selected_manage_page) {
                            $selected_manage_page = $manage_booking_pages[0]->ID;
                        }
                        $edit_manage_page_url = get_edit_post_link($selected_manage_page);
                        ?>
                        <a href="<?php echo esc_url($edit_manage_page_url); ?>" target="_blank" id="manage-booking-edit-page-link" class="button button-primary" style="margin-left: 10px;">
                            Edit
                        </a>
                    </div>
                <?php else : ?>
                    <p><b>No Manage Booking Page found. Please create one.</b></p>
                <?php endif; ?>


                <?php
                // 🟢 Select Contact Page (pagina o articolo)
                $contact_pages = array_merge(
                    get_pages(), 
                    get_posts(array('post_type' => 'post', 'numberposts' => -1))
                );

                $selected_contact_url = get_option('syncbooking_contact_page_url');
                ?>

                <label>Select Contact Page:</label>
                <div class="syncbooking-select-edit-container" style="display: flex; align-items: center;">
                    <select name="syncbooking_contact_page_url" id="syncbooking_contact_page_url" style="max-width: 300px;">
                        <?php
                        foreach ($contact_pages as $page_or_post) {
                            $url = get_permalink($page_or_post->ID);
                            $title = $page_or_post->post_title;
                            echo '<option value="' . esc_url($url) . '" ' . selected($selected_contact_url, $url, false) . '>' . esc_html($title) . '</option>';
                        }
                        ?>
                    </select>
                    <?php if (!empty($selected_contact_url)): ?>
                        <a href="<?php echo esc_url($selected_contact_url); ?>" target="_blank" class="button button-primary" style="margin-left: 10px;">
                            View
                        </a>
                    <?php endif; ?>
                    </div>

            </div> 


            <!-- 🟢 Card 2: Istruzioni per la creazione della pagina di Booking -->
            <div class="syncbooking-card jetpack-style">
                <h3><?php echo esc_html($t['connection_steps_title_3']); ?></h3>
                <ul class="syncbooking-steps">
                    <li><?php echo esc_html($t['connection_steps_step1_3']); ?></li>
                    <li><?php echo esc_html($t['connection_steps_step2_3']); ?></li>
                    <li><?php echo esc_html($t['connection_steps_step3_3']); ?></li>
                </ul>
            </div>

            <!-- 🟢 Card API Key con Bottone per la Pagina di Booking -->
            <div class="syncbooking-card jetpack-style">
                <h3><?php echo esc_html($validationMessage); ?></h3>

                <p>
                    <?php echo sprintf( esc_html($t['booking_page_link']), esc_url('https://admin.syncbooking.com/general') ); ?>
                </p>
                <?php
                // Recupera l'ID della pagina di Booking salvata

                if (isset ($selected_page) ) {
                    // Ottiene il link pubblico della pagina di Booking
                    $booking_page_url = get_permalink( $selected_page );
                    // Testo del bottone in base alla lingua
                    $booking_page_button_text = ($lang === 'it') ? 'Vai alla pagina di Booking' : 'Go to Booking Page';
                    ?>
                    <a href="<?php echo esc_url($booking_page_url); ?>" target="_blank" class="button button-primary" style="margin-top: 10px;">
                        <?php echo esc_html($booking_page_button_text); ?>
                    </a>
                <?php } ?>
                <!-- Qui rimane il markup esistente per eventuali necessità -->
                <h3><?php echo 'Visible Credit Preferences'; ?></h3>
                <p>
                    <label>
                       <input type="hidden" name="syncbooking_show_credit" value="0" />
                       <label>
                       <input type="checkbox" name="syncbooking_show_credit" value="1" <?php checked(1, get_option('syncbooking_show_credit', 0)); ?> />
                       <?php
                        echo ($lang === 'it')
                            ? 'Mostra il link “Powered by SyncBooking” nel piè di pagina delle pagine pubbliche'
                            : 'Show “Powered by SyncBooking” link in the footer of public pages';
                        ?>
                    </label>
                </p>
            </div>

            <?php syncbooking_render_page_selection(); ?>

<?php
syncbooking_fetch_and_save_website_data();
?>
            
            
        </div>



        



        <p class="submit">
            <input type="submit" name="submit" id="submit" class="button button-primary" value="<?php esc_attr_e('Save Changes', 'syncbooking'); ?>">
        </p>   
    </div>
</form>