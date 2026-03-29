<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
      <div class="navbar-wrapper">
        <div data-w-id="e8aa5275-2ae3-0eb1-7416-96e0536c186d" data-animation="default" data-collapse="medium" data-duration="400" data-easing="ease" data-easing2="ease" role="banner" class="navbar-header-v2 w-nav">
          <div class="container-full w-container">
            <div class="w-layout-grid navbar-grid-wrapper">
              <a id="w-node-e8aa5275-2ae3-0eb1-7416-96e0536c1870-536c186d" href="<?php echo esc_url($structure_data['website']); ?>" class="brand w-nav-brand"><img loading="lazy" height="35" alt="" src="<?php echo esc_url($structure_data['logo_link']); ?>"></a>
              <nav role="navigation" class="nav-menu-mobile w-nav-menu">
                <div class="gap-0-5-horizontal">
                  <?php
                  // Controlla se i dati sono disponibili

                      if (!empty($structure_data)) {
                          // Stampa i menu ricevuti
                          foreach ($structure_data as $key => $menu) {
                              if (strpos($key, 'menu') !== false) { // Filtra solo le voci di menu
                                  $menu_item = json_decode($menu, true);
                                  if (!empty($menu_item['name_text']) && !empty($menu_item['name_link'])) {
                                    echo '<a href="' . esc_url($menu_item['name_link']) . '" class="menu-item-menu w-nav-link">' . esc_html($menu_item['name_text']) . '</a>';
                                  }
                              }
                          }
                      }

                  ?>
                </div>
                <div class="desctop-none">
                  <div id="w-node-f11cda26-fd47-56b3-fad2-9a9acd0feae3-cd0feae3" class="navbar-button-component">
                    <a href="<?php echo esc_url($manage_page_url); ?>" class="button light-page w-button">Manage Booking</a>
                  </div>
                </div>
              </nav>
              <div id="w-node-e8aa5275-2ae3-0eb1-7416-96e0536c1897-536c186d" class="menu-button w-nav-button"><img src="<?php echo esc_url($structure_data['hamburger_icon']);?>" loading="lazy" alt="Icon" class="hamburger-icon"><img src="<?php echo esc_url($structure_data['cross_icon']); ?>" loading="lazy" alt="Icon" class="cross-icon"></div>
              <div id="w-node-a5fc73c1-b79e-2912-5cfb-d3932f041c61-536c186d" class="navbar-button-wrapper">
                <div id="w-node-f11cda26-fd47-56b3-fad2-9a9acd0feae3-cd0feae3" class="navbar-button-component">
                  <a href="<?php echo esc_url($manage_page_url); ?>" class="button light-page w-button">Manage Booking</a>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>