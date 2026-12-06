<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<?php
$site_name = get_home_url(); // NON get_site_url()
$website_plugin_dir = get_site_url() . "/wp-content/plugins/syncbooking/php/theme-sync";

//GET OPTION FROM PLUGIN
$structure_data = get_option('syncbooking_website_data');
$structure_id = $structure_data['id'] ?? "";
$structure_name = $structure_data['name'] ?? "";
$site_url_page = $structure_data['website'] ?? "";


$logo_link = $structure_data['logo_link'] ?? "";
$structure_name = $structure_data['name'] ?? "";
$brand_primary = $structure_data['brand_primary'] ?? "";
$brand_secondary = $structure_data['brand_secondary'] ?? "";
$menu_link_color = $structure_data['menu_link_color'] ?? "";
$menu_hoverlink_color = $structure_data['menu_hoverlink_color'] ?? "";
$menu_button_link_color = $structure_data['menu_button_link_color'] ?? "";
$gmap_link = $structure_data['gmap_link'] ?? "";
$general_gallery = $structure_data['general_gallery'] ?? "";

// Rooms Numner
$total_rooms = $structure_data['total_rooms'] ?? '';
$accommodation_type = $structure_data['accommodation_type'] ?? "";

// Mappa singolare/plurale
$map = [
    'houses'   => ['sing' => 'house',   'plur' => 'houses'],
    'rooms'    => ['sing' => 'room',    'plur' => 'rooms'],
    'masserie' => ['sing' => 'masseria','plur' => 'masserie'],
    'suites'   => ['sing' => 'suite',   'plur' => 'suites'],
];

// Default di fallback
$need_str = $accommodation_type;

// Applica logica solo se l'accommodation_type è noto
if (isset($map[$accommodation_type])) {
    if ((int)$total_rooms > 1) {
        $need_str = $map[$accommodation_type]['plur'];
    } else {
        $need_str = $map[$accommodation_type]['sing'];
    }
}

// Prima lettera maiuscola
$need_str = ucfirst($need_str);

//Gallery
$decoded_gallery = json_decode($general_gallery, true);
$image_1 = $decoded_gallery['1'] ?? '';
$image_2 = $decoded_gallery['2'] ?? '';
$image_3 = $decoded_gallery['3'] ?? '';
$image_4 = $decoded_gallery['4'] ?? '';
$image_5 = $decoded_gallery['5'] ?? '';


// Footer Link
$instagram_link = $structure_data['instagram_link'] ?? "";
$facebook_link = $structure_data['facebook_link'] ?? "";
$twitter_link = $structure_data['twitter_link'] ?? "";

// Menu Tasto Laterale
$hamburger_icon = $structure_data['hamburger_icon'] ?? "";
$cross_icon = $structure_data['cross_icon'] ?? "";

// Amenities
$amenities = $structure_data['amenities'] ?? "";
$rooms_amenities = $structure_data['rooms_amenities'] ?? "";

$booking_page = get_posts([
  'post_type'      => 'page',
  'post_status'    => 'publish',
  'meta_key'       => '_wp_page_template',
  'meta_value'     => 'syncbooking-template.php',
  'posts_per_page' => 1,
  'fields'         => 'ids',
]);

$booking_page_url = ! empty( $booking_page )
  ? get_permalink( $booking_page[0] )
  : '';

$manage_page = get_posts([
  'post_type'      => 'page',
  'post_status'    => 'publish',
  'meta_key'       => '_wp_page_template',
  'meta_value'     => 'syncbooking-template-manage.php',
  'posts_per_page' => 1,
  'fields'         => 'ids',
]);


$manage_page_url = ! empty( $manage_page )
  ? get_permalink( $manage_page[0] )
  : '';

/**
 * Palette colori "Site Colors" — 3 modelli predefiniti (importati una volta dai
 * site.js dei 3 temi). L'admin sceglie il modello via opzione 'syncbooking_color_model'.
 * Le chiavi sono quelle attese da site.js (window.SBTW_CONFIG.colors).
 */
if ( ! function_exists( 'syncbooking_color_palettes' ) ) {
    function syncbooking_color_palettes() {
        return [
            'theme01' => ['label' => 'Model 1 — Warm Red',  'pageBg' => '#f6f2ea', 'surface' => '#fbf8f2', 'ink' => '#2b2723', 'muted' => '#7d7468', 'line' => '#e6dfd2', 'primary' => '#8a463f', 'primaryDeep' => '#73362f', 'primarySoft' => '#a8645a', 'rose' => '#b47e6e', 'gold' => '#a98c5b'],
            'theme02' => ['label' => 'Model 2 — Soft Gold',  'pageBg' => '#f4efe5', 'surface' => '#faf6ee', 'ink' => '#2a2521', 'muted' => '#7a7164', 'line' => '#e4dccd', 'primary' => '#a98c5b', 'primaryDeep' => '#8a7349', 'primarySoft' => '#bca06f', 'rose' => '#b18a5f', 'gold' => '#a98c5b'],
            'theme03' => ['label' => 'Model 3 — Olive Gold', 'pageBg' => '#f4efe5', 'surface' => '#faf6ee', 'ink' => '#2a2521', 'muted' => '#7a7164', 'line' => '#e4dccd', 'primary' => '#9c8a52', 'primaryDeep' => '#7e7142', 'primarySoft' => '#b3a468', 'rose' => '#a99a63', 'gold' => '#a98c5b'],
        ];
    }
}
/**
 * Genera il CSS (:root{...}) con la palette scelta, mappata sulle variabili del tema.
 * Stampato direttamente nella pagina (server-side) così i colori si applicano
 * SEMPRE, anche se il site.js scaricato è una versione vecchia.
 */
if ( ! function_exists( 'syncbooking_color_css' ) ) {
    function syncbooking_color_css() {
        $c = syncbooking_color_palette();
        $map = array(
            'pageBg' => '--bg', 'surface' => '--surface', 'ink' => '--ink', 'muted' => '--muted', 'line' => '--line',
            'primary' => '--green', 'primaryDeep' => '--green-deep', 'primarySoft' => '--green-soft',
            'rose' => '--rose', 'gold' => '--gold',
        );
        $css = '';
        foreach ( $map as $k => $var ) {
            if ( ! empty( $c[ $k ] ) ) { $css .= $var . ':' . $c[ $k ] . ';'; }
        }
        return $css ? ':root{' . $css . '}' : '';
    }
}
if ( ! function_exists( 'syncbooking_color_palette' ) ) {
    function syncbooking_color_palette() {
        $model = get_option( 'syncbooking_color_model', 'theme01' );
        if ( $model === 'custom' ) {
            $c = get_option( 'syncbooking_color_custom', array() );
            if ( is_array( $c ) && ! empty( $c['primary'] ) ) { return $c; }
            $model = 'theme01';
        }
        $p = syncbooking_color_palettes();
        $c = $p[ $model ] ?? $p['theme01'];
        unset( $c['label'] );
        return $c;
    }
}

if ( ! function_exists( 'syncbooking_img' ) ) {
    /**
     * One <img> for a photo of the design, at the size the box actually needs.
     *
     * $mappa is the API's "images" map: the photo's own URL as the key, and under
     * it the WebP copies that exist and the original's dimensions. When the map
     * says nothing about this photo - today it says nothing about any of them -
     * the tag comes out as it always did, pointing at the original. So this can
     * ship before the API does.
     *
     * data-full always stays the original: the card gets the small copy, the
     * lightbox the real thing. Until now they were the same file.
     *
     * @param string $url     The photo, as the API names it.
     * @param array  $mappa   $api['images'], or an empty array.
     * @param string $sizes   What the box measures, in CSS terms.
     * @param array  $opzioni 'alt', and 'prima' => true for the one photo that is
     *                        on screen before anything is scrolled.
     */
    function syncbooking_img( $url, $mappa, $sizes, $opzioni = array() ) {
        $url = (string) $url;
        if ( '' === $url ) {
            return '';
        }

        $voce = ( is_array( $mappa ) && isset( $mappa[ $url ] ) && is_array( $mappa[ $url ] ) ) ? $mappa[ $url ] : array();
        $webp = ( isset( $voce['webp'] ) && is_array( $voce['webp'] ) ) ? $voce['webp'] : array();
        $orig = ( isset( $voce['orig'] ) && is_array( $voce['orig'] ) ) ? $voce['orig'] : array();

        $srcset = array();
        foreach ( $webp as $larghezza => $copia ) {
            if ( $copia && (int) $larghezza > 0 ) {
                $srcset[] = esc_url( $copia ) . ' ' . (int) $larghezza . 'w';
            }
        }

        // The card shows the middle copy where there is one: 800 covers a 663px
        // box on an ordinary screen, and is a quarter of the original's weight.
        $src = isset( $webp['800'] ) ? $webp['800'] : ( isset( $webp['1600'] ) ? $webp['1600'] : $url );

        $attributi = 'data-lightbox data-full="' . esc_url( $url ) . '" src="' . esc_url( $src ) . '"';
        if ( $srcset ) {
            $attributi .= ' srcset="' . implode( ', ', $srcset ) . '" sizes="' . esc_attr( $sizes ) . '"';
        }
        if ( ! empty( $orig['w'] ) && ! empty( $orig['h'] ) ) {
            // Not for looks: it is what stops the page jumping as the photos land.
            $attributi .= ' width="' . (int) $orig['w'] . '" height="' . (int) $orig['h'] . '"';
        }
        $attributi .= ' alt="' . esc_attr( isset( $opzioni['alt'] ) ? $opzioni['alt'] : '' ) . '"';
        $attributi .= ! empty( $opzioni['prima'] )
            ? ' fetchpriority="high" decoding="async"'
            : ' loading="lazy" decoding="async"';

        return '<img ' . $attributi . ' />';
    }
}

/* ====================================================================
 *  API esterna: ritorna SOLO JSON, qui lo renderizziamo in HTML.
 *  Params: arrival/departure = timestamp UTC (mezzanotte), accommodation = id.
 *  Condivisa da booking.php e manage.php, cosi' entrambe le pagine leggono
 *  la struttura dalla STESSA fonte (nessuna divergenza header/footer).
 * ==================================================================== */
if ( ! function_exists( 'syncbooking_booking_api' ) ) {
    function syncbooking_booking_api( $structure_id, $lang = 'en' ) {
        $to_ts = function ( $d ) {
            $p = explode( '/', trim( (string) $d ) );
            if ( count( $p ) !== 3 ) { return 0; }
            $y = (int) $p[2]; if ( $y < 100 ) { $y += 2000; }
            return gmmktime( 0, 0, 0, (int) $p[1], (int) $p[0], $y );
        };
        $arr = isset( $_GET['syncbooking_arrive'] ) ? $to_ts( wp_unslash( $_GET['syncbooking_arrive'] ) ) : strtotime( 'today midnight' );
        $dep = isset( $_GET['syncbooking_depart'] ) ? $to_ts( wp_unslash( $_GET['syncbooking_depart'] ) ) : strtotime( 'tomorrow midnight' );
        if ( ! $arr || ! $dep ) { return null; }
        $resp = wp_remote_post( syncbooking_api_url( 'search' ), array(
            'timeout' => 20,
            'body'    => array(
                'arrival'       => $arr,
                'departure'     => $dep,
                'accommodation' => $structure_id,
                'lang'          => $lang,
                'houses'        => intval( $_GET['syncbooking_houses'] ?? $_GET['house_number'] ?? 1 ),
                'guests'        => intval( $_GET['syncbooking_guests'] ?? $_GET['Guests'] ?? 1 ),
            ),
        ) );
        if ( is_wp_error( $resp ) ) { return null; }
        $j = json_decode( wp_remote_retrieve_body( $resp ), true );
        return is_array( $j ) ? $j : null;
    }
}

/**
 * Config condivisa per site.js (header/footer/menu): stessa identica logica per
 * booking.php e manage.php, cosi' le due pagine mostrano SEMPRE header/footer
 * identici (stesso menu, stessi contatti, stesso brand) - nessuna duplicazione
 * che possa disallinearsi in futuro.
 */
if ( ! function_exists( 'syncbooking_build_sbtw_config' ) ) {
    function syncbooking_build_sbtw_config( $st, $structure_name, $logo_link, $booking_page_url ) {
        if ( empty( $st ) ) { return null; }

        $addr  = $st['address'] ?? array();
        $brand = $st['brand'] ?? array();

        // Menu del search-and-book: scelto in admin (Site Colors & Booking bar & Menu).
        //  - 'custom'    => voci create nel plugin (syncbooking_internal_menu), anche con sottomenu
        //  - 'structure' => menu della struttura SyncBooking/Tema (live dall'api-search)
        $nav = array();
        $menu_source = get_option( 'syncbooking_menu_source', 'structure' );
        if ( $menu_source === 'custom' ) {
            $plugin_menu = get_option( 'syncbooking_internal_menu', array() );
            if ( is_array( $plugin_menu ) ) {
                foreach ( $plugin_menu as $m ) {
                    if ( empty( $m['label'] ) ) { continue; }
                    $sub = array();
                    if ( ! empty( $m['items'] ) && is_array( $m['items'] ) ) {
                        foreach ( $m['items'] as $s ) {
                            if ( ! empty( $s['label'] ) && ! empty( $s['href'] ) ) {
                                $sub[] = array( 'label' => $s['label'], 'href' => $s['href'] );
                            }
                        }
                    }
                    if ( $sub ) {
                        $nav[] = array( 'type' => 'group', 'label' => $m['label'], 'href' => $m['href'] ?? '#', 'items' => $sub );
                    } elseif ( ! empty( $m['href'] ) ) {
                        $nav[] = array( 'type' => 'link', 'label' => $m['label'], 'href' => $m['href'] );
                    }
                }
            }
        } else {
            // "From SyncBooking / Theme": se il tema SyncBooking è attivo sullo stesso sito,
            // ricava il menu ESATTO del tema chiamando le sue funzioni (così è identico a quello
            // mostrato sul sito base: stesse voci, sottomenu e URL risolti). Il tema SyncBooking
            // Hospitality ha rinominato il proprio prefisso da sbt_ a syncthemehosp_ (richiesta
            // della review di WordPress.org) - prova prima il nuovo nome, poi il vecchio.
            $theme_prefix = null;
            if ( function_exists( 'syncthemehosp_load_active_data' )
              && function_exists( 'syncthemehosp_bootstrap_content' )
              && function_exists( 'syncthemehosp_build_site_config' ) ) {
                $theme_prefix = 'syncthemehosp';
            } elseif ( function_exists( 'sbt_load_active_data' )
              && function_exists( 'sbt_bootstrap_content' )
              && function_exists( 'sbt_build_site_config' ) ) {
                $theme_prefix = 'sbt';
            }
            if ( null !== $theme_prefix ) {
                $d = call_user_func( $theme_prefix . '_load_active_data' );
                call_user_func_array( $theme_prefix . '_bootstrap_content', array(
                    &$d['IMG'], &$d['SITE'], &$d['NAV'], &$d['C'],
                    &$d['HOUSE_CARDS'], &$d['SERVICES'], &$d['TEXT'],
                    &$d['GALLERY'], &$d['WEDDING_GALLERY'], &$d['EXPERIENCES'],
                ) );
                $theme_cfg = call_user_func( $theme_prefix . '_build_site_config', $d['NAV'], $d['SITE'], $d['IMG'] );
                if ( ! empty( $theme_cfg['nav'] ) && is_array( $theme_cfg['nav'] ) ) {
                    $nav = $theme_cfg['nav'];
                }
            }
            // Fallback: menu della struttura dal JSON live dell'api-search (se il tema non è
            // installato/attivo). Nessun fallback su dati salvati/sincronizzati altrove.
            if ( empty( $nav ) && ! empty( $st['menu'] ) && is_array( $st['menu'] ) ) {
                foreach ( $st['menu'] as $m ) {
                    $lab = $m['name_text'] ?? ( $m['label'] ?? '' );
                    $hrf = $m['name_link'] ?? ( $m['href'] ?? '' );
                    if ( $lab !== '' && $hrf !== '' ) {
                        $nav[] = array( 'type' => 'link', 'label' => $lab, 'href' => $hrf );
                    }
                }
            }
        }

        $sup_phone = $st['contact']['phone_number'] ?? '';
        $sup_wa    = preg_replace( '/[^0-9]/', '', $sup_phone );
        $phones    = array();
        if ( ! empty( $sup_phone ) ) {
            $phones[] = array( 'label' => 'T. ' . $sup_phone, 'tel' => $sup_phone );
        }
        $clean = function ( $v ) { return ( $v === '#' || $v === null ) ? '' : $v; };

        return array(
            'brand' => array(
                'name'       => $st['name'] ?? $structure_name,
                'logo'       => $brand['logo_link'] ?? $logo_link,
                'logoFooter' => $brand['logo_link'] ?? $logo_link,
                'bookingUrl' => $booking_page_url ?: ( $st['website'] ?? '#' ),
            ),
            // colori: niente dall'API. Usa la palette del tema (site.css) o quella scelta
            // in admin (Site Colors). Vuoto = default del modello tema.
            'colors' => syncbooking_color_palette(),
            'nav' => $nav,
            'languages' => array( array( 'code' => 'EN', 'name' => 'English', 'href' => '#' ) ),
            'langInlineCount' => 2,
            'footer' => array(
                'addressTitle' => $st['name'] ?? '',
                'addressHref'  => $addr['gmap_link'] ?? '#',
                'addressLines' => array_values( array_filter( array(
                    $addr['address'] ?? '',
                    trim( ( $addr['zip_code'] ?? '' ) . ' ' . ( $addr['city'] ?? '' ) ),
                    $addr['country'] ?? '',
                ) ) ),
                'contactsTitle' => 'Contacts',
                'phones'        => $phones,
                'email'         => $st['contact']['email'] ?? '',
                'socialTitle'   => 'Stay in touch',
                'whatsapp'      => $sup_wa ? ( 'https://wa.me/' . $sup_wa ) : '',
                'facebook'      => $clean( $st['social']['facebook_link'] ?? '' ),
                'instagram'     => $clean( $st['social']['instagram_link'] ?? '' ),
                'legal'         => '© ' . date( 'Y' ) . ' ' . ( $st['name'] ?? '' ),
                'privacyLabel'  => 'Privacy Policy', 'privacyHref' => '#',
                'poweredLabel'  => 'Powered by SyncBooking', 'poweredHref' => 'https://syncbooking.com',
            ),
        );
    }
}
?>