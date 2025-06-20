<?php
add_action('wp_enqueue_scripts', 'syncbooking_enqueue_assets_only_on_booking_page');

function syncbooking_enqueue_assets_only_on_booking_page() {
    if (!is_page()) return;

    global $post;
    if (!isset($post)) return;

    $template_slug = get_page_template_slug($post->ID);

    // Agisce solo su queste due pagine
    if ($template_slug === 'syncbooking-template.php' || $template_slug === 'syncbooking-template-manage.php') {

        // ✅ JS & CSS Calendar
        wp_enqueue_script('jquery'); // Carica sempre jQuery per primo!

        $calendar_base = plugins_url('php/theme-sync/page/website/include/js_calendar/', syncbooking_PLUGIN_FILE);
        wp_enqueue_style('flatpickr-css', $calendar_base . 'flatpickr/flatpickr.min.css', [], syncbooking_PLUGIN_VERSION);
        wp_enqueue_script('flatpickr-js', $calendar_base . 'flatpickr/flatpickr.min.js', ['jquery'], syncbooking_PLUGIN_VERSION, true);

        wp_enqueue_style('glightbox-css', $calendar_base . 'glightbox/glightbox.min.css', [], syncbooking_PLUGIN_VERSION);
        wp_enqueue_script('glightbox-js', $calendar_base . 'glightbox/glightbox.min.js', ['jquery'], syncbooking_PLUGIN_VERSION, true);

        // ✅ Webflow CSS/JS per THEME
        $css_base = plugins_url('php/theme-sync/css/', syncbooking_PLUGIN_FILE);
        $js_base  = plugins_url('php/theme-sync/page/plugin/', syncbooking_PLUGIN_FILE);

        wp_enqueue_style('syncbooking-normalize', $css_base . 'normalize.css', [], syncbooking_PLUGIN_VERSION);
        wp_enqueue_style('syncbooking-webflow', $css_base . 'webflow.css', [], syncbooking_PLUGIN_VERSION);
        wp_enqueue_style('syncbooking-booking', $css_base . 'booking-8aa063.webflow.css', [], syncbooking_PLUGIN_VERSION);

        wp_enqueue_script('webfont-loader', $js_base . 'webfont.js', ['jquery'], syncbooking_PLUGIN_VERSION, false);

        $plugin_js_url = plugins_url('php/theme-sync/js/webflow.js', syncbooking_PLUGIN_FILE);
        wp_enqueue_script(
            'webflow-js',
            $plugin_js_url,
            ['jquery'],
            syncbooking_PLUGIN_VERSION,
            true
        );

        // ✅ JS personalizzati, tutti dipendono almeno da jQuery!
        $calendar_app_js = plugins_url('php/theme-sync/page/website/include/js/js_calendar.js', syncbooking_PLUGIN_FILE);
        wp_enqueue_script(
            'syncbooking-calendar-app',
            $calendar_app_js,
            ['jquery', 'flatpickr-js', 'glightbox-js', 'webflow-js'],
            syncbooking_PLUGIN_VERSION,
            true
        );

        // Next Tab/Room (nuovo)
        $next_app_js = plugins_url('php/theme-sync/page/website/include/js/next.js', syncbooking_PLUGIN_FILE);
        wp_enqueue_script(
            'syncbooking-next-app',
            $next_app_js,
            ['jquery'],
            syncbooking_PLUGIN_VERSION,
            true
        );

        // Email
        wp_enqueue_script(
            'syncbooking-js-sendemail',
            plugins_url('php/theme-sync/page/website/include/js/js_sendemail.js', syncbooking_PLUGIN_FILE),
            ['jquery'],
            syncbooking_PLUGIN_VERSION,
            true
        );

        // WebFont Loader da file locale (già sopra, ma se serve doppio, ok)
        wp_enqueue_script(
            'syncbooking-webfont-loader',
            esc_url(syncbooking_PLUGIN_URL . 'php/theme-sync/js/webfont.js'),
            ['jquery'],
            syncbooking_PLUGIN_VERSION,
            true
        );

        // Touch
        wp_enqueue_script(
            'syncbooking-webflow-touch',
            plugin_dir_url(__FILE__) . 'php/theme-sync/js/webflow-touch.js',
            ['jquery'],
            syncbooking_PLUGIN_VERSION,
            true
        );

        // Passaggio dati PHP → JS
        $syncbooking_structure_data = get_option('syncbooking_website_data');
        wp_localize_script('syncbooking-calendar-app', 'syncbooking_structure_data', [
            'structure_id'   => esc_js($syncbooking_structure_data['id'] ?? 1),
            'structure_name' => esc_js($syncbooking_structure_data['name'] ?? 1),
            'total_guests'   => intval($syncbooking_structure_data['total_guests'] ?? 1),
            'total_rooms'    => intval($syncbooking_structure_data['total_rooms'] ?? 1),
        ]);

        $website_data = get_option('syncbooking_website_data');
        wp_localize_script('syncbooking-js-sendemail', 'syncbooking_email_data', [
            'api_retrivedata' => esc_js($website_data["api_retrivedata"] ?? ''),
            'api_endpoint' => 'https://booking.syncbooking.com/api-send-email/'
        ]);

        // Script inline per Google Fonts
        wp_add_inline_script(
            'syncbooking-webfont-loader',
            'WebFont.load({
                google: {
                    families: ["DM Sans:300,regular,500,600,700,800,900","DM Mono:300,regular,500"]
                }
            });'
        );
        wp_add_inline_script(
            'webflow-js',
            'window.$ = window.jQuery;',
            'before'
        );
        // Aggiunta CSS inline con root variables
        if (!empty($website_data)) {
            $brand_primary          = sanitize_hex_color($website_data['brand_primary'] ?? '#a55c5b');
            $brand_secondary        = sanitize_hex_color($website_data['brand_secondary'] ?? '#ffffff');
            $menu_button_link_color = sanitize_hex_color($website_data['menu_button_link_color'] ?? '#333333');

            $css = ":root {
                --syncbooking_maincolor: {$brand_primary} !important;
                --syncbooking_textcolor: {$brand_secondary} !important;
                --syncbooking_buttoncolor: {$menu_button_link_color} !important;
                --syncbooking_barfont: {$brand_secondary} !important;
            }";

            wp_add_inline_style('syncbooking-normalize', $css);
        }
    }
}
