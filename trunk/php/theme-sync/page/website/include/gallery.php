<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<?php
// --- Adesso crea la GALLERIA GENERALE della struttura ---
// Recupera la gallery generale direttamente dall'OPTION del plugin
$structure_data = get_option('syncbooking_website_data');
$general_gallery = $structure_data['general_gallery'] ?? "";
$general_gallery_id = $structure_data['id'] ?? "";

$generalImagesArray = json_decode($general_gallery, true);
$limitedGeneralImages = array_slice($generalImagesArray, 0, 30);

if (!empty($limitedGeneralImages)) {
    ?>
    <div id="galleriaJS_structure<?php echo esc_attr($general_gallery_id); ?>" class="hidden">
        <?php foreach ($limitedGeneralImages as $image): 
            $image_url = trim($image);
        ?>
            <a href="<?php echo esc_url($image_url); ?>" 
            class="glightbox" 
            data-gallery="gallery-structure-<?php echo esc_attr($general_gallery_id); ?>">
                <img src="<?php echo esc_url($image_url); ?>" style="display:none;">
            </a>
        <?php endforeach; ?>
    </div>
    <?php
}
?>