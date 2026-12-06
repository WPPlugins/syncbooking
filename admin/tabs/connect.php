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
        <!-- Hidden field with site URL -->
        <input type="hidden" id="syncbooking_website" name="syncbooking_website" value="<?php echo esc_url(get_site_url()); ?>" />

        <div class="syncbooking-cards">
            <!-- 🟢 Card 1: API Key (with "Connect" button) + how-to-connect steps + credit -->
            <div class="syncbooking-card jetpack-style">
                <h3>1. <?php echo esc_html($validationMessage); ?></h3>
                <!-- spiegazione attivazione (spostata sopra, vicino agli step) -->
                <p><?php echo wp_kses_post( $t['activate_instructions'] ); ?></p>
                <ul class="syncbooking-steps">
                    <li><?php echo esc_html($t['connection_steps_step1']); ?></li>
                    <li><?php echo esc_html($t['connection_steps_step2']); ?></li>
                    <li><?php echo esc_html($t['connection_steps_step3']); ?></li>
                </ul>
                <p><?php echo ($lang === 'it')
                    ? 'La API Key viene compilata automaticamente cliccando “Connect to SyncBooking”; non è modificabile a mano.'
                    : 'Your API Key is filled automatically when you click “Connect to SyncBooking”; it cannot be edited manually.'; ?></p>

                <div style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
                    <input type="text"
                           id="syncbooking_api_key"
                           name="syncbooking_api_key"
                           value="<?php echo esc_attr($apiKey); ?>"
                           class="regular-text"
                           readonly
                           style="background:#f6f7f7;cursor:not-allowed;" />

                    <button type="button"
                            class="button"
                            id="syncbooking-connect-button"
                            style="background:#ffffff;color:#2271b1;border:1px solid #2271b1;">
                        Connect to SyncBooking
                    </button>
                </div>

                <!-- Visible Credit Preferences (spostato qui, sotto le istruzioni di attivazione) -->
                <p style="margin-top:6px;">
                    <label>
                       <input type="hidden" name="syncbooking_show_credit" value="0" />
                       <input type="checkbox" name="syncbooking_show_credit" value="1" <?php checked(1, get_option('syncbooking_show_credit', 0)); ?> />
                       <?php echo ($lang === 'it')
                            ? 'Mostra il link “Powered by SyncBooking” nel piè di pagina delle pagine pubbliche'
                            : 'Show “Powered by SyncBooking” link in the footer of public pages'; ?>
                    </label>
                </p>

                <div id="syncbooking-connect-result" style="margin-top:8px;"></div>
                <script>
                (function(){
                    var btn = document.getElementById('syncbooking-connect-button');
                    var inp = document.getElementById('syncbooking_api_key');
                    if (btn && inp) {
                        // La API Key è bloccata: si sblocca SOLO cliccando "Connect to SyncBooking".
                        btn.addEventListener('click', function(){
                            inp.removeAttribute('readonly');
                            inp.style.background = '#fff';
                            inp.style.cursor = 'text';
                            inp.focus();
                        });
                    }
                })();
                </script>
            </div>

            <!-- 🟢 Card 2: Booking Page Settings -->
            <div class="syncbooking-card jetpack-style">
                <h3>2. <?php echo esc_html($t['booking_page_title']); ?></h3>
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


            <!-- 🟢 Card 3: Site Colors + Booking bar (unite) -->
            <div class="syncbooking-card jetpack-style">
                <h3>3. <?php echo ($lang === 'it') ? 'Colori del Sito, Barra e Menu' : 'Site Colors & Booking bar & Menu'; ?></h3>
                <p><?php echo ($lang === 'it')
                    ? 'Scegli uno dei 3 modelli FISSI, oppure attiva il Modello Personalizzato per impostare ogni colore. Vale per Booking, Manage e la barra di prenotazione.'
                    : 'Pick one of the 3 FIXED models, or activate the Custom Model to set every colour yourself. Applies to Booking, Manage and the booking bar.'; ?></p>
                <?php
                $sb_cm = get_option('syncbooking_color_model', 'theme01');
                if (!in_array($sb_cm, array('theme01','theme02','theme03','custom'), true)) { $sb_cm = 'theme01'; }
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

                <hr style="margin:20px 0;border:0;border-top:1px solid #e6dfd2;max-width:560px;">
                <h4 style="margin:0 0 6px;"><?php echo ($lang === 'it') ? 'Stile barra di prenotazione' : 'Booking bar style'; ?></h4>
                <p style="margin-top:0;"><?php echo ($lang === 'it')
                    ? 'Scegli quale barra mostrare nelle pagine selezionate. I colori seguono il modello impostato qui sopra.'
                    : 'Choose which bar to show on the selected pages. Colours follow the model set above.'; ?></p>
                <?php
                $sb_bv = get_option('syncbooking_bar_variant', '1');
                if ($sb_bv !== '1' && $sb_bv !== '2') { $sb_bv = '1'; } // default/fallback = Bar 1
                $sb_bars = array(
                    '1' => ($lang==='it'
                        ? array('Barra 1 — Completa', 'Date, ospiti e ricerca disponibilità')
                        : array('Bar 1 — Full',     'Dates, guests and availability search')),
                    '2' => ($lang==='it'
                        ? array('Barra 2 — Semplice', 'Solo bottoni “Prenota ora” e “Contattaci”')
                        : array('Bar 2 — Simple',    'Just “Book Now” and “Contact Us” buttons')),
                );
                ?>
                <select name="syncbooking_bar_variant" id="syncbooking_bar_variant" style="max-width:440px;width:100%;">
                    <?php foreach ($sb_bars as $key => $b) : ?>
                    <option value="<?php echo esc_attr($key); ?>" <?php selected($sb_bv, $key); ?>><?php echo esc_html($key . ' — ' . $b[0]); ?></option>
                    <?php endforeach; ?>
                </select>
                <p class="description" style="max-width:440px;margin-top:8px;">
                    <b><?php echo esc_html($sb_bars['1'][0]); ?></b>: <?php echo esc_html($sb_bars['1'][1]); ?><br>
                    <b><?php echo esc_html($sb_bars['2'][0]); ?></b>: <?php echo esc_html($sb_bars['2'][1]); ?>
                </p>

                <!-- Menu del search-and-book (unito a questa card) -->
                <?php
                $sb_menu_items = get_option('syncbooking_internal_menu', array());
                if (!is_array($sb_menu_items)) { $sb_menu_items = array(); }
                // menu della struttura SyncBooking (per il bottone "Importa")
                $sb_wd = get_option('syncbooking_website_data', array());
                $sb_struct_mn = array();
                if (!empty($sb_wd['menu']) && is_array($sb_wd['menu'])) {
                    foreach ($sb_wd['menu'] as $m) {
                        $lab = $m['name_text'] ?? ($m['label'] ?? '');
                        $hrf = $m['name_link'] ?? ($m['href'] ?? '');
                        if ($lab !== '' && $hrf !== '') { $sb_struct_mn[] = array('label' => $lab, 'href' => $hrf); }
                    }
                }
                $sb_ms = get_option('syncbooking_menu_source', 'structure');
                if ($sb_ms !== 'custom' && $sb_ms !== 'structure') { $sb_ms = 'structure'; }
                // "Da SyncBooking / Tema" e' selezionabile SOLO se il tema e' davvero installato
                // e attivo su questo sito: senza tema il menu della struttura non ha piu' un
                // fallback (rimosso: caricava un menu sincronizzato/potenzialmente non aggiornato),
                // quindi selezionarlo mostrerebbe un menu vuoto.
                $sb_theme_active = function_exists('syncbooking_active_theme_prefix') && null !== syncbooking_active_theme_prefix();
                ?>
                <hr style="margin:20px 0;border:0;border-top:1px solid #e6dfd2;max-width:560px;">
                <h4 style="margin:0 0 6px;">Menu</h4>
                <p style="margin-top:0;"><?php echo ($lang === 'it')
                    ? 'Imposta il menu mostrato nella pagina search-and-book.'
                    : 'Set the menu shown on the search-and-book page.'; ?></p>

                <label style="display:flex;align-items:center;gap:8px;margin-bottom:6px;max-width:440px;<?php echo $sb_theme_active ? 'cursor:pointer;' : 'opacity:.6;'; ?>">
                    <input type="radio" name="syncbooking_menu_source" value="structure" <?php checked($sb_ms, 'structure'); ?> <?php echo $sb_theme_active ? '' : 'disabled'; ?> onchange="sbkMenuSrc(this)">
                    <span><?php echo ($lang === 'it') ? 'Da SyncBooking / Tema (menu della struttura)' : 'From SyncBooking / Theme (structure menu)'; ?></span>
                </label>
                <?php if (!$sb_theme_active) : ?>
                <p class="description" style="margin:0 0 6px 26px;max-width:440px;"><?php echo ($lang === 'it')
                    ? 'Disponibile solo se il tema SyncBooking è installato e attivo su questo sito.'
                    : 'Available only when the SyncBooking theme is installed and active on this site.'; ?></p>
                <?php endif; ?>
                <label style="display:flex;align-items:center;gap:8px;margin-bottom:6px;max-width:440px;cursor:pointer;">
                    <input type="radio" name="syncbooking_menu_source" value="custom" <?php checked($sb_ms, 'custom'); ?> onchange="sbkMenuSrc(this)">
                    <span><?php echo ($lang === 'it') ? 'Personalizzato (crea le voci qui sotto)' : 'Custom (create the items below)'; ?></span>
                </label>

                <div id="sbk-menu-builder" style="margin-top:10px;<?php echo ($sb_ms === 'custom') ? '' : 'display:none;'; ?>">
                    <?php if (!empty($sb_struct_mn)) : ?>
                    <p style="margin:0 0 10px;"><button type="button" class="button" onclick="sbkMenuCopy()"><?php echo ($lang === 'it') ? 'Importa dal menu SyncBooking' : 'Import from SyncBooking menu'; ?></button>
                    <span class="description" style="margin-left:8px;"><?php echo ($lang === 'it') ? '(poi clicca Save Changes per salvarle)' : '(then click Save Changes to store them)'; ?></span></p>
                    <?php endif; ?>
                    <div id="sbk-menu-rows">
                        <?php foreach ($sb_menu_items as $idx => $mi) : ?>
                        <div class="sbk-menu-item" data-idx="<?php echo (int)$idx; ?>">
                            <div class="sbk-menu-row" style="display:flex;gap:8px;margin-bottom:6px;max-width:440px;">
                                <input type="text" name="syncbooking_internal_menu[<?php echo (int)$idx; ?>][label]" value="<?php echo esc_attr($mi['label'] ?? ''); ?>" placeholder="<?php echo ($lang==='it'?'Etichetta':'Label'); ?>" />
                                <input type="url" name="syncbooking_internal_menu[<?php echo (int)$idx; ?>][href]" value="<?php echo esc_attr($mi['href'] ?? ''); ?>" placeholder="https://..." />
                                <button type="button" class="button" onclick="this.closest('.sbk-menu-item').remove();">&times;</button>
                            </div>
                            <div class="sbk-submenu-rows" style="margin:0 0 6px 26px;">
                                <?php foreach ((array)($mi['items'] ?? array()) as $sidx => $si) : ?>
                                <div style="display:flex;gap:8px;margin-bottom:6px;max-width:414px;">
                                    <input type="text" name="syncbooking_internal_menu[<?php echo (int)$idx; ?>][items][<?php echo (int)$sidx; ?>][label]" value="<?php echo esc_attr($si['label'] ?? ''); ?>" placeholder="<?php echo ($lang==='it'?'Etichetta sottomenu':'Submenu label'); ?>" />
                                    <input type="url" name="syncbooking_internal_menu[<?php echo (int)$idx; ?>][items][<?php echo (int)$sidx; ?>][href]" value="<?php echo esc_attr($si['href'] ?? ''); ?>" placeholder="https://..." />
                                    <button type="button" class="button" onclick="this.closest('div').remove();">&times;</button>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <p style="margin:0 0 14px 26px;"><button type="button" class="button button-small" onclick="sbkSubRow(this.closest('.sbk-menu-item'), <?php echo (int)$idx; ?>, '', '')"><?php echo ($lang === 'it') ? '+ Aggiungi voce sottomenu' : '+ Add submenu item'; ?></button></p>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <p style="margin-top:10px;"><button type="button" class="button" onclick="sbkMenuAdd()"><?php echo ($lang === 'it') ? '+ Aggiungi voce' : '+ Add item'; ?></button></p>
                </div>

                <script>
                function sbkMenuSrc(el){
                    var b = document.getElementById('sbk-menu-builder');
                    if (b) b.style.display = (el.value === 'custom') ? '' : 'none';
                }
                var SBK_STRUCT_MENU = <?php echo wp_json_encode($sb_struct_mn); ?>;
                var sbkMenuIdx = <?php echo count($sb_menu_items); ?>;
                function sbkMenuRow(label, href, items){
                    var i = sbkMenuIdx++;
                    var d = document.createElement('div'); d.className = 'sbk-menu-item';
                    d.innerHTML =
                        '<div class="sbk-menu-row" style="display:flex;gap:8px;margin-bottom:6px;max-width:440px;">'+
                            '<input type="text" name="syncbooking_internal_menu['+i+'][label]" placeholder="Label" />'+
                            '<input type="url" name="syncbooking_internal_menu['+i+'][href]" placeholder="https://..." />'+
                            '<button type="button" class="button">&times;</button>'+
                        '</div>'+
                        '<div class="sbk-submenu-rows" style="margin:0 0 6px 26px;"></div>'+
                        '<p style="margin:0 0 14px 26px;"><button type="button" class="button button-small sbk-add-sub">+ Add submenu item</button></p>';
                    d.querySelector('.sbk-menu-row input[type=text]').value = label || '';
                    d.querySelector('.sbk-menu-row input[type=url]').value = href || '';
                    d.querySelector('.sbk-menu-row button').addEventListener('click', function(){ d.remove(); });
                    d.querySelector('.sbk-add-sub').addEventListener('click', function(){ sbkSubRow(d, i, '', ''); });
                    document.getElementById('sbk-menu-rows').appendChild(d);
                    (items || []).forEach(function(s){ sbkSubRow(d, i, s.label, s.href); });
                    return d;
                }
                function sbkSubRow(parentEl, parentIdx, label, href){
                    var container = parentEl.querySelector('.sbk-submenu-rows');
                    var j = container.children.length;
                    var row = document.createElement('div');
                    row.style.cssText = 'display:flex;gap:8px;margin-bottom:6px;max-width:414px;';
                    row.innerHTML = '<input type="text" name="syncbooking_internal_menu['+parentIdx+'][items]['+j+'][label]" placeholder="Submenu label" />'+
                                     '<input type="url" name="syncbooking_internal_menu['+parentIdx+'][items]['+j+'][href]" placeholder="https://..." />'+
                                     '<button type="button" class="button">&times;</button>';
                    row.querySelector('input[type=text]').value = label || '';
                    row.querySelector('input[type=url]').value = href || '';
                    row.querySelector('button').addEventListener('click', function(){ row.remove(); });
                    container.appendChild(row);
                }
                function sbkMenuAdd(){ sbkMenuRow('', '', []); }
                function sbkMenuCopy(){
                    document.getElementById('sbk-menu-rows').innerHTML = '';
                    SBK_STRUCT_MENU.forEach(function(m){ sbkMenuRow(m.label, m.href, []); });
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