<?php
defined('ABSPATH') || exit;

/**
 * Scarica gli asset grafici del tema (site.css / site.js) da uno zip remoto,
 * li tiene in wp-content/uploads/syncbooking-theme01/ ed estrae SOLO i css/js
 * (le immagini vengono saltate). Ricontrolla 2 volte al giorno se lo zip remoto
 * e' cambiato (dimensione / Last-Modified) e in caso lo riscarica.
 *
 * Pagina admin: menu "SyncBooking Tema" (stato + download manuale).
 */
class Syncbooking_Theme_Assets {

    const URL     = 'https://syncbooking.com/clone-theme/theme-01/assets.zip';
    const DIRNAME = 'syncbooking-theme01';
    const OPT     = 'syncbooking_theme01_assets';
    const CRON    = 'syncbooking_theme01_check';

    public static function init() {
        add_action('admin_menu', array(__CLASS__, 'admin_menu'));
        add_action('admin_post_syncbooking_theme01_download', array(__CLASS__, 'handle_download'));
        add_action(self::CRON, array(__CLASS__, 'maybe_update'));
        if (!wp_next_scheduled(self::CRON)) {
            wp_schedule_event(time() + 300, 'twicedaily', self::CRON);
        }
    }

    public static function base_dir() { $u = wp_upload_dir(); return trailingslashit($u['basedir']) . self::DIRNAME; }
    public static function base_url() { $u = wp_upload_dir(); return trailingslashit($u['baseurl']) . self::DIRNAME; }

    /** URL pubblico di un file estratto (es. 'assets/site.css'); '' se non disponibile */
    public static function asset_url($rel) {
        $opt = get_option(self::OPT);
        if (empty($opt['ready'])) return '';
        $path = self::base_dir() . '/' . ltrim($rel, '/');
        if (!file_exists($path)) return '';
        $v = !empty($opt['modified']) ? substr(md5($opt['modified']), 0, 8) : (string) ($opt['time'] ?? '');
        return self::base_url() . '/' . ltrim($rel, '/') . '?v=' . $v;
    }

    private static function remote_meta() {
        $r = wp_remote_head(self::URL, array('timeout' => 20, 'redirection' => 3));
        if (is_wp_error($r) || (int) wp_remote_retrieve_response_code($r) !== 200) return null;
        return array(
            'size'     => (string) wp_remote_retrieve_header($r, 'content-length'),
            'modified' => (string) wp_remote_retrieve_header($r, 'last-modified'),
        );
    }

    /** Controllo periodico: riscarica se lo zip remoto e' cambiato */
    public static function maybe_update() {
        $meta = self::remote_meta();
        if (!$meta) return;
        $opt = get_option(self::OPT, array());
        if (empty($opt['ready'])
            || (string) ($opt['size'] ?? '')     !== $meta['size']
            || (string) ($opt['modified'] ?? '') !== $meta['modified']) {
            self::download($meta);
        }
    }

    public static function download($meta = null) {
        require_once ABSPATH . 'wp-admin/includes/file.php';
        @set_time_limit(0);
        @ini_set('memory_limit', '256M');
        if (!$meta) { $meta = self::remote_meta(); }
        $tmp = download_url(self::URL, 600);
        if (is_wp_error($tmp)) {
            // Fallback: scarica con wp_remote_get e scrivi su file temporaneo
            $resp = wp_remote_get(self::URL, array('timeout' => 600, 'redirection' => 5));
            if (is_wp_error($resp) || (int) wp_remote_retrieve_response_code($resp) !== 200) {
                $msg = is_wp_error($tmp) ? $tmp->get_error_message() : 'download_url fallito';
                if (is_wp_error($resp)) $msg .= ' / ' . $resp->get_error_message();
                return new WP_Error('download', 'Download non riuscito: ' . $msg);
            }
            $tmp = wp_tempnam('syncbooking-theme01');
            file_put_contents($tmp, wp_remote_retrieve_body($resp));
        }
        $dir = self::base_dir();
        if (!is_dir($dir)) wp_mkdir_p($dir);
        $ok = self::extract_assets($tmp, $dir);
        @unlink($tmp);
        if ($ok === true) {
            update_option(self::OPT, array(
                'ready'    => 1,
                'size'     => $meta['size'] ?? '',
                'modified' => $meta['modified'] ?? '',
                'time'     => time(),
            ));
            return true;
        }
        return is_wp_error($ok) ? $ok : new WP_Error('extract', 'Estrazione fallita.');
    }

    /** Estrae SOLO i .css/.js (niente immagini) preservando i percorsi dello zip */
    private static function extract_assets($zipfile, $dir) {
        if (!class_exists('ZipArchive')) {
            global $wp_filesystem; WP_Filesystem();
            $res = unzip_file($zipfile, $dir);
            return is_wp_error($res) ? $res : true;
        }
        $zip = new ZipArchive();
        if ($zip->open($zipfile) !== true) return new WP_Error('zip', 'Impossibile aprire lo zip.');
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if ($name === false || substr($name, -1) === '/') continue;
            if (!preg_match('/\.(css|js)$/i', $name)) continue; // solo css/js
            if (strpos($name, '..') !== false) continue;        // sicurezza
            $dest = $dir . '/' . ltrim($name, '/');
            wp_mkdir_p(dirname($dest));
            $data = $zip->getFromIndex($i);
            if ($data !== false) file_put_contents($dest, $data);
        }
        $zip->close();
        return true;
    }

    /* ================= admin ================= */
    public static function admin_menu() {
        // Sottopagina del menu SyncBooking (non un menu separato)
        $label = ( get_option('syncbooking_admin_lang', 'en') === 'it' ) ? 'Asset del tema' : 'Theme Assets';
        add_submenu_page('syncbooking-settings', $label, $label, 'manage_options',
            'syncbooking-theme01', array(__CLASS__, 'render_page'));
    }

    public static function handle_download() {
        if (!current_user_can('manage_options')) wp_die('Permessi insufficienti.');
        check_admin_referer('syncbooking_theme01_download');
        $res = self::download();
        if (is_wp_error($res)) {
            set_transient('syncbooking_theme01_err', $res->get_error_message(), 120);
            wp_safe_redirect(admin_url('admin.php?page=syncbooking-theme01&dl=err'));
        } else {
            wp_safe_redirect(admin_url('admin.php?page=syncbooking-theme01&dl=ok'));
        }
        exit;
    }

    public static function render_page() {
        $opt = get_option(self::OPT, array());
        $url = wp_nonce_url(admin_url('admin-post.php?action=syncbooking_theme01_download'), 'syncbooking_theme01_download');
        $it = ( get_option('syncbooking_admin_lang', 'en') === 'it' );
        $T = function ($en, $ita) use ($it) { return $it ? $ita : $en; };
        echo '<div class="wrap"><h1>SyncBooking &mdash; ' . esc_html($T('Theme Assets', 'Asset del tema')) . '</h1>';
        if (isset($_GET['dl'])) {
            if ($_GET['dl'] === 'ok') {
                echo '<div class="notice notice-success is-dismissible"><p>' . esc_html($T('Assets downloaded/updated.', 'Asset scaricati/aggiornati.')) . '</p></div>';
            } else {
                $err = get_transient('syncbooking_theme01_err');
                delete_transient('syncbooking_theme01_err');
                echo '<div class="notice notice-error is-dismissible"><p>' . esc_html($T('Download failed.', 'Download non riuscito.')) . ($err ? ' <code>' . esc_html($err) . '</code>' : ' ' . esc_html($T('Please try again.', 'Riprova.'))) . '</p></div>';
            }
        }
        echo '<p>' . sprintf(
            esc_html($T('Graphic CSS/JS are downloaded from %1$s and saved to %2$s (images excluded). The automatic check runs twice a day; you can force it here.', 'I CSS/JS grafici vengono scaricati da %1$s e salvati in %2$s (immagini escluse). Il controllo automatico gira 2 volte al giorno; qui puoi forzarlo.')),
            '<code>' . esc_html(self::URL) . '</code>', '<code>uploads/' . esc_html(self::DIRNAME) . '/</code>'
        ) . '</p>';
        echo '<table class="widefat" style="max-width:720px"><tbody>';
        echo '<tr><td style="width:200px"><strong>' . esc_html($T('Status', 'Stato')) . '</strong></td><td>' . (!empty($opt['ready']) ? '&#9989; ' . esc_html($T('ready', 'pronti')) : '&#9888; ' . esc_html($T('not downloaded yet', 'non ancora scaricati'))) . '</td></tr>';
        echo '<tr><td><strong>' . esc_html($T('Last download', 'Ultimo download')) . '</strong></td><td>' . (!empty($opt['time']) ? esc_html(date_i18n('d/m/Y H:i', $opt['time'])) : '&mdash;') . '</td></tr>';
        echo '<tr><td><strong>' . esc_html($T('Zip size', 'Dimensione zip')) . '</strong></td><td>' . (!empty($opt['size']) ? esc_html(size_format((int) $opt['size'])) : '&mdash;') . '</td></tr>';
        echo '<tr><td><strong>' . esc_html($T('Remote Last-Modified', 'Last-Modified remoto')) . '</strong></td><td>' . (!empty($opt['modified']) ? esc_html($opt['modified']) : '&mdash;') . '</td></tr>';
        echo '<tr><td><strong>site.css</strong></td><td>' . (self::asset_url('assets/site.css') ? '<a href="' . esc_url(self::asset_url('assets/site.css')) . '" target="_blank" rel="noopener">' . esc_html($T('available', 'disponibile')) . '</a>' : '&mdash;') . '</td></tr>';
        echo '</tbody></table>';
        echo '<p style="margin-top:16px"><a href="' . esc_url($url) . '" class="button button-primary">' . esc_html($T('Download / update now', 'Scarica / aggiorna ora')) . '</a></p>';
        echo '</div>';
    }
}
Syncbooking_Theme_Assets::init();
