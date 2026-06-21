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
            <!-- 🟢 Card 1: Explanation -->
            <div class="syncbooking-card jetpack-style">
                <h3><?php echo esc_html($t['connection_steps_title']); ?></h3>
                <ul class="syncbooking-steps">
                    <li><?php echo esc_html($t['connection_steps_step1']); ?></li>
                    <li><?php echo esc_html($t['connection_steps_step2']); ?></li>
                    <li><?php echo esc_html($t['connection_steps_step3']); ?></li>
                </ul>
            </div>
            
            <!-- 🟢 Card API Key (with "Connect" button) -->
            <div class="syncbooking-card jetpack-style">
                <h3><?php echo esc_html($validationMessage); ?></h3>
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

            <!-- 🟢 Card 2: How to create the Booking page -->
            <div class="syncbooking-card jetpack-style">
                <h3><?php echo esc_html($t['connection_steps_title_2']); ?></h3>
                <ul class="syncbooking-steps">
                    <li><?php echo esc_html($t['connection_steps_step1_2']); ?></li>
                    <li><?php echo esc_html($t['connection_steps_step2_2']); ?></li>
                    <li><?php echo esc_html($t['connection_steps_step3_2']); ?></li>
                </ul>
            </div>

            <!-- 🟢 Card 3: Booking Page Settings -->
            <div class="syncbooking-card jetpack-style">
                <h3><?php echo esc_html($t['booking_page_title']); ?></h3>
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


            <!-- 🟢 Card 2: Booking Page instructions -->
            <div class="syncbooking-card jetpack-style">
                <h3><?php echo esc_html($t['connection_steps_title_3']); ?></h3>
                <ul class="syncbooking-steps">
                    <li><?php echo esc_html($t['connection_steps_step1_3']); ?></li>
                    <li><?php echo esc_html($t['connection_steps_step2_3']); ?></li>
                    <li><?php echo esc_html($t['connection_steps_step3_3']); ?></li>
                </ul>
            </div>

            <!-- 🟢 Card: Booking Page link + credits -->
            <div class="syncbooking-card jetpack-style">
                <h3><?php echo esc_html($validationMessage); ?></h3>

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
                    ? 'Scegli uno dei 3 modelli di colore per le pagine di Booking e Manage.'
                    : 'Choose one of the 3 colour models for the Booking and Manage pages.'; ?></p>
                <?php
                $sb_cm = get_option('syncbooking_color_model', 'theme01');
                $sb_models = array(
                    'theme01' => array(($lang==='it'?'Modello 1 — Rosso Caldo':'Model 1 — Warm Red'),  '#8a463f', '#a8645a', '#b47e6e'),
                    'theme02' => array(($lang==='it'?'Modello 2 — Oro Tenue':'Model 2 — Soft Gold'),   '#a98c5b', '#bca06f', '#b18a5f'),
                    'theme03' => array(($lang==='it'?'Modello 3 — Oro Oliva':'Model 3 — Olive Gold'),  '#9c8a52', '#b3a468', '#a99a63'),
                );
                foreach ($sb_models as $key => $m) :
                    $active = ($sb_cm === $key);
                ?>
                <a href="?page=syncbooking-settings&amp;syncbooking_color_model=<?php echo esc_attr($key); ?>"
                   style="display:flex;align-items:center;gap:12px;padding:10px 14px;margin-bottom:8px;border:2px solid <?php echo $active ? '#2271b1' : '#e0e0e0'; ?>;border-radius:8px;text-decoration:none;color:#1d2327;max-width:440px;">
                    <span style="display:inline-flex;gap:4px;">
                        <span style="width:22px;height:22px;border-radius:50%;background:<?php echo esc_attr($m[1]); ?>;"></span>
                        <span style="width:22px;height:22px;border-radius:50%;background:<?php echo esc_attr($m[2]); ?>;"></span>
                        <span style="width:22px;height:22px;border-radius:50%;background:<?php echo esc_attr($m[3]); ?>;"></span>
                    </span>
                    <b><?php echo esc_html($m[0]); ?></b>
                    <?php if ($active) : ?><span style="margin-left:auto;color:#2271b1;font-weight:600;">&#10003; <?php echo ($lang==='it'?'Attivo':'Active'); ?></span><?php endif; ?>
                </a>
                <?php endforeach; ?>

                <?php // --- Custom model ---
                $sb_custom = get_option('syncbooking_color_custom', array());
                $cf = array('primary' => 'Primary', 'primaryDeep' => 'Primary deep', 'primarySoft' => 'Primary soft', 'rose' => ($lang==='it'?'Rosa / Accento':'Rose / Accent'));
                ?>
                <div style="border:2px solid <?php echo $sb_cm === 'custom' ? '#2271b1' : '#e0e0e0'; ?>;border-radius:8px;padding:12px 14px;max-width:440px;margin-top:4px;">
                    <b><?php echo ($lang==='it'?'Modello Personalizzato':'Custom Model'); ?></b>
                    <?php if ($sb_cm === 'custom') : ?><span style="color:#2271b1;font-weight:600;margin-left:8px;">&#10003; <?php echo ($lang==='it'?'Attivo':'Active'); ?></span><?php endif; ?>
                    <div id="sbk-custom-colors" style="display:flex;flex-wrap:wrap;gap:12px;margin-top:10px;">
                        <?php foreach ($cf as $k => $label) : $val = isset($sb_custom[$k]) ? $sb_custom[$k] : ''; ?>
                        <label style="display:flex;flex-direction:column;font-size:11px;gap:3px;align-items:center;">
                            <span><?php echo esc_html($label); ?></span>
                            <input type="color" data-k="<?php echo esc_attr($k); ?>" value="<?php echo esc_attr($val ?: '#8a463f'); ?>" style="width:48px;height:32px;padding:0;border:1px solid #ccc;cursor:pointer;">
                        </label>
                        <?php endforeach; ?>
                    </div>
                    <button type="button" class="button button-primary" style="margin-top:12px;" onclick="sbkSaveCustom()"><?php echo ($lang==='it'?'Salva colori personalizzati':'Save custom colors'); ?></button>
                    <script>
                    function sbkSaveCustom(){
                        var f=document.createElement('form'); f.method='post'; f.action='<?php echo esc_url(admin_url('admin-post.php')); ?>';
                        function add(n,v){var i=document.createElement('input');i.type='hidden';i.name=n;i.value=v;f.appendChild(i);}
                        add('action','syncbooking_save_custom_colors');
                        add('_wpnonce','<?php echo esc_attr(wp_create_nonce('syncbooking_custom_colors')); ?>');
                        document.querySelectorAll('#sbk-custom-colors input[type=color]').forEach(function(c){ add('c['+c.getAttribute('data-k')+']', c.value); });
                        document.body.appendChild(f); f.submit();
                    }
                    </script>
                </div>
            </div>

            <!-- 🟢 Card: Booking page Languages -->
            <div class="syncbooking-card jetpack-style">
                <h3><?php echo ($lang === 'it') ? 'Lingue della pagina Booking' : 'Booking page Languages'; ?></h3>
                <p><?php echo ($lang === 'it')
                    ? 'Scegli in quante lingue rendere disponibile la pagina di prenotazione. Per ogni lingua viene creata una pagina dedicata e un selettore lingua nell\'header.'
                    : 'Choose how many languages the booking page is available in. A dedicated page and a header language switcher are created for each.'; ?></p>
                <?php
                $sb_supported = function_exists('syncbooking_supported_languages') ? syncbooking_supported_languages() : array('en' => 'English');
                $sb_enabled   = function_exists('syncbooking_enabled_languages') ? syncbooking_enabled_languages() : array('en', 'it');
                foreach ($sb_supported as $code => $name) :
                    $checked = in_array($code, $sb_enabled, true);
                    $is_en   = ($code === 'en');
                ?>
                <label style="display:inline-flex;align-items:center;gap:6px;margin:4px 18px 4px 0;">
                    <input type="checkbox" class="sbk-lang-cb" value="<?php echo esc_attr($code); ?>" <?php checked($checked); ?> <?php disabled($is_en); ?>>
                    <b><?php echo esc_html(strtoupper($code)); ?></b> &ndash; <?php echo esc_html($name); ?><?php echo $is_en ? ' (base)' : ''; ?>
                </label>
                <?php endforeach; ?>
                <p style="margin-top:12px;">
                    <button type="button" class="button button-primary" onclick="sbkSaveLangs()"><?php echo ($lang === 'it') ? 'Salva lingue e crea pagine' : 'Save languages & create pages'; ?></button>
                </p>
                <script>
                function sbkSaveLangs(){
                    var f=document.createElement('form'); f.method='post'; f.action='<?php echo esc_url(admin_url('admin-post.php')); ?>';
                    function add(n,v){var i=document.createElement('input');i.type='hidden';i.name=n;i.value=v;f.appendChild(i);}
                    add('action','syncbooking_save_languages');
                    add('_wpnonce','<?php echo esc_attr(wp_create_nonce('syncbooking_languages')); ?>');
                    add('langs[]','en');
                    document.querySelectorAll('.sbk-lang-cb:checked').forEach(function(c){ if(c.value!=='en') add('langs[]', c.value); });
                    document.body.appendChild(f); f.submit();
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