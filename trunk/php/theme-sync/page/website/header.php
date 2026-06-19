<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Booking</title>
  <meta content="Booking direct at the best price on the Web. Complete the booking direct from the Website of the Host." name="description">
  <meta content="Booking" property="og:title">
  <meta content="Booking direct at the best price on the Web. Complete the booking direct from the Website of the Host." property="og:description">
  <meta content="Booking" property="twitter:title">
  <meta content="Booking direct at the best price on the Web. Complete the booking direct from the Website of the Host." property="twitter:description">
  <meta property="og:type" content="website">
  <meta content="summary_large_image" name="twitter:card">
  <meta content="width=device-width, initial-scale=1" name="viewport">
  <link href="<?php echo esc_html($website_plugin_dir);?>/images/favicon.png" rel="shortcut icon" type="image/x-icon">
  <link href="<?php echo esc_html($website_plugin_dir);?>/images/webclip.png" rel="apple-touch-icon">
  <?php if (function_exists('syncbooking_print_head_assets')) syncbooking_print_head_assets(); ?>
</head>
