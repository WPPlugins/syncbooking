<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<?php
// Get current locale (e.g., "en_US", "it_IT", etc.)
$locale = get_locale();

// Translation array
$translations = array(
    'en' => array(
        'connect_your_website'       => 'Connect Your Website',
        'website_address'            => 'Website Address',
        'your_website_is'            => 'Your website is',
        'api_key'                    => 'API KEY',
        'insert_api_key'             => 'Enter your API Key or use the Connect button.',
        'activate_instructions'      => 'To activate this plugin, simply click on "Connect". You need to add and complete your Account on https://admin.syncbooking.com',
        'connection_steps_title'     => '1. How to Connect Your Site',
        'connection_steps_step1'     => 'Step 1: Click on the "Connect" button below while logged into SyncBooking in this browser.',
        'connection_steps_step2'     => 'Step 2: SyncBooking will detect your structure and send the API code back to this page.',
        'connection_steps_step3'     => 'Step 3: The plugin will auto-save the settings when the connection is successful.',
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
        'insert_api_key'             => 'Inserisci la tua API Key oppure usa il pulsante Connect.',
        'activate_instructions'      => 'Per attivare questo plugin, clicca su "Connect". È necessario un account su https://admin.syncbooking.com.',
        'connection_steps_title'     => 'Come Collegare il Tuo Sito',
        'connection_steps_step1'     => 'Passo 1: Clicca sul pulsante "Connect" qui sotto mentre sei loggato su SyncBooking in questo browser.',
        'connection_steps_step2'     => 'Passo 2: SyncBooking rileverà la tua struttura e invierà il codice API a questa pagina.',
        'connection_steps_step3'     => 'Passo 3: Il plugin salverà automaticamente le impostazioni quando la connessione sarà completata.',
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

// Lingua: segue il toggle admin (default EN), non più il locale di WP
$lang = get_option('syncbooking_admin_lang', 'en');
if (!isset($translations[$lang])) { $lang = 'en'; }
$t = $translations[$lang];

// Get saved API key
$apiKey = get_option('syncbooking_api_key');

// Status option (0 = invalid, 1 = valid)
$status_option = 'syncbooking_api_key_valid';

// Read saved status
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

// Convert to 0/1
$new_status = $is_valid ? 1 : 0;

// Update in DB only if changed
if ( $new_status !== $old_status ) {
    update_option( $status_option, $new_status );
}

?>

<form id="myForm" method="post" action="options.php">
    <?php settings_fields('syncbooking-connect-group'); ?>
    <?php do_settings_sections('syncbooking-connect-group'); ?>

    <div class="syncbooking-connect">
        <!-- Header with WhatsApp support -->
        <div class="syncbooking-header">
            <h1>Assistenza Clienti</h1>
            <p><?php echo esc_html($t['support_message']); ?></p>
            <a href="https://wa.me/393281214790" target="_blank" class="button button-primary">
                <?php echo esc_html($t['whatsapp_button']); ?>
            </a>
        </div>
        
        <h2><?php echo esc_html($t['connect_your_website']); ?></h2>
        
        <!-- Hidden field with site URL -->
        <input type="hidden" id="syncbooking_website" name="syncbooking_website" value="<?php echo esc_url(get_site_url()); ?>" />

        <div class="syncbooking-cards">
            <!-- 🟢 Card API Key (with "Connect" button) + how-to-connect steps -->
            <div class="syncbooking-card jetpack-style">
                <h3><?php echo esc_html($validationMessage); ?></h3>
                <p style="margin-top:0;font-weight:600;"><?php echo esc_html($t['connection_steps_title']); ?></p>
                <ul class="syncbooking-steps">
                    <li><?php echo esc_html($t['connection_steps_step1']); ?></li>
                    <li><?php echo esc_html($t['connection_steps_step2']); ?></li>
                    <li><?php echo esc_html($t['connection_steps_step3']); ?></li>
                </ul>
                <p><?php echo esc_html($t['insert_api_key']); ?></p>

                <div style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
                    <input type="text"
                           id="syncbooking_api_key"
                           name="syncbooking_api_key"
                           value="<?php echo esc_attr($apiKey); ?>"
                           class="regular-text" />

                    <button type="button"
                            class="button"
                            id="syncbooking-connect-button"
                            style="background:#ffffff;color:#2271b1;border:1px solid #2271b1;">
                        Connect to SyncBooking
                    </button>
                </div>

                <p class="description">
                    <?php echo wp_kses_post( $t['activate_instructions'] ); ?>
                </p>

                <div id="syncbooking-connect-result" style="margin-top:8px;"></div>
            </div>

            <!-- 🟢 Card: Booking Page Settings + how-to-create steps -->
            <div class="syncbooking-card jetpack-style">
                <h3><?php echo esc_html($t['booking_page_title']); ?></h3>
                <p style="margin-top:0;font-weight:600;"><?php echo esc_html($t['connection_steps_title_2']); ?></p>
                <ul class="syncbooking-steps">
                    <li><?php echo esc_html($t['connection_steps_step1_2']); ?></li>
                    <li><?php echo esc_html($t['connection_steps_step2_2']); ?></li>
                    <li><?php echo esc_html($t['connection_steps_step3_2']); ?></li>
                </ul>
                <p><?php echo esc_html($t['booking_page_info']); ?></p>

                <?php
                // Get all pages and filter those with template 'syncbooking-template.php'
                $all_pages = get_pages();
                $syncbooking_pages = array();
                $manage_booking_pages = array();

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
                // 🟢 Select Contact Page (page or post)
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
                            $url   = get_permalink($page_or_post->ID);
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


            <!-- 🟢 Card: Booking Page link + credits + instructions -->
            <div class="syncbooking-card jetpack-style">
                <h3><?php echo esc_html($validationMessage); ?></h3>
                <p style="margin-top:0;font-weight:600;"><?php echo esc_html($t['connection_steps_title_3']); ?></p>
                <ul class="syncbooking-steps">
                    <li><?php echo esc_html($t['connection_steps_step1_3']); ?></li>
                    <li><?php echo esc_html($t['connection_steps_step2_3']); ?></li>
                    <li><?php echo esc_html($t['connection_steps_step3_3']); ?></li>
                </ul>

                <p>
                    <?php echo sprintf( esc_html($t['booking_page_link']), esc_url('https://admin.syncbooking.com/general') ); ?>
                </p>
                <?php
                // Get saved Booking Page ID
                if ( isset( $selected_page ) ) {
                    // Public URL of the Booking Page
                    $booking_page_url = get_permalink( $selected_page );
                    // Button text by language
                    $booking_page_button_text = ($lang === 'it') ? 'Vai alla pagina di Booking' : 'Go to Booking Page';
                    ?>
                    <a href="<?php echo esc_url($booking_page_url); ?>" target="_blank" class="button button-primary" style="margin-top: 10px;">
                        <?php echo esc_html($booking_page_button_text); ?>
                    </a>
                <?php } ?>
                <!-- Visible Credit Preferences -->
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

            <!-- 🟢 Card: Site Colors (3 modelli palette) -->
            <div class="syncbooking-card jetpack-style">
                <h3><?php echo ($lang === 'it') ? 'Colori del Sito' : 'Site Colors'; ?></h3>
                <p><?php echo ($lang === 'it')
                    ? 'Scegli uno dei 3 modelli FISSI, oppure attiva il Modello Personalizzato per impostare ogni colore. Vale per Booking, Manage e la barra di prenotazione.'
                    : 'Pick one of the 3 FIXED models, or activate the Custom Model to set every colour yourself. Applies to Booking, Manage and the booking bar.'; ?></p>
                <?php
                $sb_cm = get_option('syncbooking_color_model', 'theme01');
                $sb_models = array(
                    'theme01' => array(($lang==='it'?'Modello 1 — Rosso Caldo':'Model 1 — Warm Red'),  '#8a463f', '#a8645a', '#b47e6e'),
                    'theme02' => array(($lang==='it'?'Modello 2 — Oro Tenue':'Model 2 — Soft Gold'),   '#a98c5b', '#bca06f', '#b18a5f'),
                    'theme03' => array(($lang==='it'?'Modello 3 — Oro (alt)':'Model 3 — Soft Gold (alt)'),  '#a98c5b', '#bca06f', '#b18a5f'),
                );
                foreach ($sb_models as $key => $m) :
                    $active = ($sb_cm === $key);
                ?>
                <label data-sbk-model style="position:relative;display:flex;align-items:center;gap:12px;padding:10px 14px;margin-bottom:8px;border:2px solid <?php echo $active ? '#2271b1' : '#e0e0e0'; ?>;border-radius:8px;color:#1d2327;max-width:440px;cursor:pointer;">
                    <input type="radio" name="syncbooking_color_model" value="<?php echo esc_attr($key); ?>" <?php checked($sb_cm, $key); ?> onchange="sbkOnModel(this)" style="position:absolute;opacity:0;width:0;height:0;" />
                    <span style="display:inline-flex;gap:4px;">
                        <span style="width:22px;height:22px;border-radius:50%;background:<?php echo esc_attr($m[1]); ?>;"></span>
                        <span style="width:22px;height:22px;border-radius:50%;background:<?php echo esc_attr($m[2]); ?>;"></span>
                        <span style="width:22px;height:22px;border-radius:50%;background:<?php echo esc_attr($m[3]); ?>;"></span>
                    </span>
                    <b><?php echo esc_html($m[0]); ?></b>
                    <span class="sbk-active-badge" style="margin-left:auto;color:#2271b1;font-weight:600;<?php echo $active ? '' : 'display:none;'; ?>">&#10003; <?php echo ($lang==='it'?'Attivo':'Active'); ?></span>
                </label>
                <?php endforeach; ?>

                <?php // --- Custom model ---
                $sb_custom = get_option('syncbooking_color_custom', array());
                $cf = array(
                    // ---- General colors ----
                    'pageBg'      => array('g' => 'gen', 'en' => 'Page background', 'it' => 'Sfondo pagina',    'def' => '#f4efe5'),
                    'surface'     => array('g' => 'gen', 'en' => 'Surface / cards', 'it' => 'Superfici / card',  'def' => '#faf6ee'),
                    'ink'         => array('g' => 'gen', 'en' => 'Text & headings', 'it' => 'Testo e titoli',    'def' => '#2b2723'),
                    'muted'       => array('g' => 'gen', 'en' => 'Secondary text',  'it' => 'Testo secondario',  'def' => '#7d7468'),
                    'line'        => array('g' => 'gen', 'en' => 'Borders & lines', 'it' => 'Bordi e linee',     'def' => '#e3dbcf'),
                    'primary'     => array('g' => 'gen', 'en' => 'Primary accent',  'it' => 'Accento primario',  'def' => '#a98c5b'),
                    'primaryDeep' => array('g' => 'gen', 'en' => 'Primary — deep',  'it' => 'Primario — scuro',  'def' => '#8a7349'),
                    'primarySoft' => array('g' => 'gen', 'en' => 'Primary — soft',  'it' => 'Primario — tenue',  'def' => '#bca06f'),
                    'rose'        => array('g' => 'gen', 'en' => 'Rose accent',     'it' => 'Accento rosa',      'def' => '#a98c5b'),
                    'gold'        => array('g' => 'gen', 'en' => 'Gold detail',     'it' => 'Dettaglio oro',     'def' => '#a98c5b'),
                    'headerText'  => array('g' => 'gen', 'en' => 'Header text',     'it' => 'Testo header',      'def' => '#f4efe5'),
                    'footerText'  => array('g' => 'gen', 'en' => 'Footer text',     'it' => 'Testo footer',      'def' => '#f4efe5'),
                    // ---- Bar colors ----
                    'barBg'          => array('g' => 'bar', 'en' => 'Bar background', 'it' => 'Sfondo barra',     'def' => '#a98c5b'),
                    'barLabel'       => array('g' => 'bar', 'en' => 'Bar labels',    'it' => 'Etichette barra',  'def' => '#e7d8c4'),
                    'barText'        => array('g' => 'bar', 'en' => 'Bar values',    'it' => 'Valori barra',     'def' => '#ffffff'),
                    'barSubmitBg'    => array('g' => 'bar', 'en' => 'Search button', 'it' => 'Bottone Cerca',    'def' => '#8a7349'),
                    'barSubmitText'  => array('g' => 'bar', 'en' => 'Button text',   'it' => 'Testo bottone',    'def' => '#ffffff'),
                    'barSubmitHover' => array('g' => 'bar', 'en' => 'Button hover',  'it' => 'Bottone hover',    'def' => '#73362f'),
                );
                ?>
                <?php $custom_active = ($sb_cm === 'custom');
                $sw = ($custom_active && !empty($sb_custom)) ? $sb_custom : array('primary' => '#a98c5b', 'primarySoft' => '#bca06f', 'rose' => '#b18a5f'); ?>
                <!-- riga selezionabile: Modello Custom (radio, salvato col bottone Save) -->
                <label data-sbk-model style="position:relative;display:flex;align-items:center;gap:12px;padding:10px 14px;margin-bottom:8px;border:2px solid <?php echo $custom_active ? '#2271b1' : '#e0e0e0'; ?>;border-radius:8px;color:#1d2327;max-width:440px;cursor:pointer;">
                    <input type="radio" name="syncbooking_color_model" value="custom" <?php checked($sb_cm, 'custom'); ?> onchange="sbkOnModel(this)" style="position:absolute;opacity:0;width:0;height:0;" />
                    <span style="display:inline-flex;gap:4px;">
                        <span style="width:22px;height:22px;border-radius:50%;background:<?php echo esc_attr($sw['primary'] ?? '#a98c5b'); ?>;"></span>
                        <span style="width:22px;height:22px;border-radius:50%;background:<?php echo esc_attr($sw['primarySoft'] ?? '#bca06f'); ?>;"></span>
                        <span style="width:22px;height:22px;border-radius:50%;background:<?php echo esc_attr($sw['rose'] ?? '#b18a5f'); ?>;"></span>
                    </span>
                    <b><?php echo ($lang==='it'?'Modello Personalizzato':'Custom Model'); ?></b>
                    <span class="sbk-active-badge" style="margin-left:auto;color:#2271b1;font-weight:600;<?php echo $custom_active ? '' : 'display:none;'; ?>">&#10003; <?php echo ($lang==='it'?'Attivo':'Active'); ?></span>
                </label>

                <!-- editor colori personalizzati: sempre nel form, visibile quando Custom è selezionato; si salva col bottone Save Changes -->
                <div id="sbk-custom-editor" style="border:1px solid #e0e0e0;border-radius:8px;padding:14px;max-width:560px;margin:0 0 8px 0;background:#fafafa;<?php echo $custom_active ? '' : 'display:none;'; ?>">
                    <p style="margin:0 0 10px;font-size:12px;color:#555;"><?php echo ($lang==='it'?'Personalizza ogni colore. Si salva con il bottone “Save Changes” in basso.':'Customize every colour. Saved with the “Save Changes” button below.'); ?></p>
                    <div id="sbk-custom-colors">
                        <?php
                        $render_group = function ($group, $title) use ($cf, $sb_custom, $lang) {
                            echo '<h4 style="margin:0 0 8px;">' . esc_html($title) . '</h4>';
                            echo '<div style="display:flex;flex-wrap:wrap;gap:12px;margin-bottom:18px;">';
                            foreach ($cf as $k => $meta) {
                                if ($meta['g'] !== $group) continue;
                                $val = isset($sb_custom[$k]) ? $sb_custom[$k] : '';
                                echo '<label style="display:flex;flex-direction:column;font-size:11px;gap:3px;align-items:center;width:92px;">';
                                echo '<span style="text-align:center;line-height:1.2;">' . esc_html($lang === 'it' ? $meta['it'] : $meta['en']) . '</span>';
                                echo '<input type="color" name="syncbooking_color_custom[' . esc_attr($k) . ']" value="' . esc_attr($val ?: $meta['def']) . '" style="width:48px;height:32px;padding:0;border:1px solid #ccc;cursor:pointer;">';
                                echo '</label>';
                            }
                            echo '</div>';
                        };
                        $render_group('gen', $lang === 'it' ? 'Colori Generali' : 'General Colors');
                        $render_group('bar', $lang === 'it' ? 'Colori Barra' : 'Bar Colors');
                        ?>
                    </div>
                </div>
                <script>
                function sbkOnModel(el){
                    document.querySelectorAll('[data-sbk-model]').forEach(function(r){
                        var c=r.querySelector('input[type=radio]').checked;
                        r.style.borderColor=c?'#2271b1':'#e0e0e0';
                        var b=r.querySelector('.sbk-active-badge'); if(b) b.style.display=c?'':'none';
                    });
                    var ed=document.getElementById('sbk-custom-editor'); if(ed) ed.style.display=(el.value==='custom')?'':'none';
                }
                </script>
            </div>

            <!-- 🟢 Card: Booking Bar style (barra 1 completa / barra 2 semplice) -->
            <div class="syncbooking-card jetpack-style">
                <h3><?php echo ($lang === 'it') ? 'Stile barra di prenotazione' : 'Booking bar style'; ?></h3>
                <p><?php echo ($lang === 'it')
                    ? 'Scegli quale barra mostrare nelle pagine selezionate. I colori seguono il modello impostato qui sopra.'
                    : 'Choose which bar to show on the selected pages. Colours follow the model set above.'; ?></p>
                <?php
                $sb_bv = get_option('syncbooking_bar_variant', '1');
                $sb_bars = array(
                    '1' => ($lang==='it'
                        ? array('Barra 1 — Completa', 'Date, ospiti e ricerca disponibilità')
                        : array('Bar 1 — Full',     'Dates, guests and availability search')),
                    '2' => ($lang==='it'
                        ? array('Barra 2 — Semplice', 'Solo bottoni “Prenota ora” e “Contattaci”')
                        : array('Bar 2 — Simple',    'Just “Book Now” and “Contact Us” buttons')),
                );
                foreach ($sb_bars as $key => $b) :
                    $active = ($sb_bv === $key);
                ?>
                <label data-sbk-bar style="position:relative;display:flex;align-items:center;gap:12px;padding:12px 14px;margin-bottom:8px;border:2px solid <?php echo $active ? '#2271b1' : '#e0e0e0'; ?>;border-radius:8px;color:#1d2327;max-width:440px;cursor:pointer;">
                    <input type="radio" name="syncbooking_bar_variant" value="<?php echo esc_attr($key); ?>" <?php checked($sb_bv, $key); ?> onchange="sbkOnBar(this)" style="position:absolute;opacity:0;width:0;height:0;" />
                    <span style="display:inline-flex;align-items:center;justify-content:center;width:34px;height:34px;border-radius:8px;background:#8a463f;color:#fff;font-weight:700;flex:0 0 auto;"><?php echo esc_html($key); ?></span>
                    <span style="display:flex;flex-direction:column;line-height:1.3;">
                        <b><?php echo esc_html($b[0]); ?></b>
                        <span style="font-size:12px;color:#666;"><?php echo esc_html($b[1]); ?></span>
                    </span>
                    <span class="sbk-bar-badge" style="margin-left:auto;color:#2271b1;font-weight:600;<?php echo $active ? '' : 'display:none;'; ?>">&#10003; <?php echo ($lang==='it'?'Attiva':'Active'); ?></span>
                </label>
                <?php endforeach; ?>
                <script>
                function sbkOnBar(el){
                    document.querySelectorAll('[data-sbk-bar]').forEach(function(r){
                        var c=r.querySelector('input[type=radio]').checked;
                        r.style.borderColor=c?'#2271b1':'#e0e0e0';
                        var b=r.querySelector('.sbk-bar-badge'); if(b) b.style.display=c?'':'none';
                    });
                }
                </script>
            </div>

            <?php syncbooking_render_page_selection(); ?>

            <?php syncbooking_fetch_and_save_website_data(); ?>
            
        </div>

        <p class="submit">
            <input type="submit" name="submit" id="submit" class="button button-primary" value="<?php esc_attr_e('Save Changes', 'syncbooking'); ?>">
        </p>   
    </div>
</form>