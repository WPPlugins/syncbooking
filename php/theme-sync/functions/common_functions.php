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
?>