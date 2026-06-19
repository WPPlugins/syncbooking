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
?>