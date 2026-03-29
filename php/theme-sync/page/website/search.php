<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<body class="body-contrast-primary">
  <div class="page-wrapper">
    <div class="main-wrapper">
      <?php include syncbooking_PLUGIN_DIR . "php/theme-sync/page/website/include/parts/navbar-wrapper.php"; ?>
      <div class="mobile-flex">
        <section class="section z-index-10">
          <div class="w-layout-blockcontainer container w-container">
            <div class="padding-search">
              <div class="position-relative">
                <div class="search">
                  <form class="search_form">
                    <div class="search_form_second">
                      <div class="form-block-3 w-form">
                        <form id="email-form" name="email-form" data-name="Email Form" method="get" data-wf-page-id="67f58bfd7db12234d8c9dc7f" data-wf-element-id="859f5a90-a046-9912-2b09-347ea9defdeb">
                          <div class="form_second">
                            <div id="structure" class="structure_search"><label class="search_field">Structure</label>
                              <div>
                                <div><select id="structure_ID" name="Structure" data-name="Structure" required="" class="text_field_1 w-select">
                                    <option value="1">Villa Rosa Resort</option>
                                    <option value="2">Masseria Le Cerase</option>
                                  </select></div>
                              </div><i class="arrow_right_2"></i>
                              <div class="calendar_icon"><svg  aria-hidden="true" role="img" class="iconify iconify--ic" width="100%" preserveaspectratio="xMidYMid meet" viewbox="0 0 24 24">
                                  <path fill="currentColor" d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7M7 9c0-2.76 2.24-5 5-5s5 2.24 5 5c0 2.88-2.88 7.19-5 9.88C9.92 16.21 7 11.85 7 9"></path>
                                  <circle cx="12" cy="9" r="2.5" fill="currentColor"></circle>
                                </svg></div>
                            </div>
                            <div class="structure_selectdate">
                              <div id="dates" class="structure_date"><label class="search_field">Dates</label>
                                <div><input class="text_field_2 w-input" maxlength="256" name="Dates" data-name="Dates" placeholder="Select Dates" type="text" id="range_dates" required=""></div>
                                <div class="calendar_icon"><svg  aria-hidden="true" role="img" class="iconify iconify--ph" width="100%" preserveaspectratio="xMidYMid meet" viewbox="0 0 256 256">
                                    <path fill="currentColor" d="M208 32h-24v-8a8 8 0 0 0-16 0v8H88v-8a8 8 0 0 0-16 0v8H48a16 16 0 0 0-16 16v160a16 16 0 0 0 16 16h160a16 16 0 0 0 16-16V48a16 16 0 0 0-16-16M72 48v8a8 8 0 0 0 16 0v-8h80v8a8 8 0 0 0 16 0v-8h24v32H48V48Zm136 160H48V96h160z"></path>
                                  </svg></div>
                              </div>
                            </div>
                            <div class="structure_selectdate" <?php if (intval($total_rooms) == 1) echo 'style="display:none"'; ?>>
                              <div id="house_data" class="structure_date"><label class="search_field">Number of <?php echo esc_html("$need_str"); ?></label>
                                <div><select id="house_number" name="house_number" data-name="house_number" required="" class="text_field_1 w-select">
                                    <option value="1">1</option>
                                    <option value="2">2</option>
                                    <option value="3">3</option>
                                    <option value="4">4</option>
                                    <option value="5">5</option>
                                    <option value="6">6</option>
                                    <option value="7">7</option>
                                    <option value="8">8</option>
                                    <option value="9">9</option>
                                    <option value="10">10</option>
                                    <option value="+10">+10</option>
                                  </select></div>
                                <div class="calendar_icon"><svg  aria-hidden="true" role="img" class="iconify iconify--ph" width="100%" preserveaspectratio="xMidYMid meet" viewbox="0 0 256 256">
                                    <path fill="currentColor" d="M208 32h-24v-8a8 8 0 0 0-16 0v8H88v-8a8 8 0 0 0-16 0v8H48a16 16 0 0 0-16 16v160a16 16 0 0 0 16 16h160a16 16 0 0 0 16-16V48a16 16 0 0 0-16-16M72 48v8a8 8 0 0 0 16 0v-8h80v8a8 8 0 0 0 16 0v-8h24v32H48V48Zm136 160H48V96h160z"></path>
                                  </svg></div>
                              </div>
                            </div>
                            <div class="structure_selectdate">
                              <div id="guests" class="structure_date"><label class="search_field">Guests</label>
                                <div><select id="guests_number" name="Guests" data-name="Guests" required="" class="text_field_1 w-select">
                                    <option value="1">1</option>
                                    <option value="2">2</option>
                                    <option value="3">3</option>
                                    <option value="4">4</option>
                                    <option value="5">5</option>
                                    <option value="6">6</option>
                                    <option value="7">7</option>
                                    <option value="8">8</option>
                                    <option value="9">9</option>
                                    <option value="10">10</option>
                                    <option value="+10">+10</option>
                                  </select></div>
                                <div class="calendar_icon"><svg  aria-hidden="true" role="img" class="iconify iconify--ph" width="100%" preserveaspectratio="xMidYMid meet" viewbox="0 0 256 256">
                                    <path fill="currentColor" d="M208 32h-24v-8a8 8 0 0 0-16 0v8H88v-8a8 8 0 0 0-16 0v8H48a16 16 0 0 0-16 16v160a16 16 0 0 0 16 16h160a16 16 0 0 0 16-16V48a16 16 0 0 0-16-16M72 48v8a8 8 0 0 0 16 0v-8h80v8a8 8 0 0 0 16 0v-8h24v32H48V48Zm136 160H48V96h160z"></path>
                                  </svg></div>
                              </div>
                            </div><input type="submit" data-wait="Searching<?php echo esc_html($website_plugin_dir);?>." id="search" class="search_button w-node-_859f5a90-a046-9912-2b09-347ea9defe0a-d8c9dc7f w-button" value="Search"><i class="arrow_right_2 arrow_right"></i>
                          </div>
                        </form>
                        <div class="w-form-done">
                          <div>Thank you! Your submission has been received!</div>
                        </div>
                        <div class="w-form-fail">
                          <div>Oops! Something went wrong while submitting the form.</div>
                        </div>
                      </div>
                    </div>
                  </form>
                </div>
              </div>
            </div>
          </div>
        </section>
        <section class="section z-index-10">
          <div class="w-layout-blockcontainer container mobile-opx w-container">
            <div>
              <a href="#" class="w-inline-block" onclick="mostra('_structure<?php echo esc_js($structure_id); ?>')">
                <div class="booking-gallery-grid">
                  <div id="w-node-d80decd9-5d46-fb77-231d-00d8bb5aa433-d8c9dc7f" class="gallery-image-wrap"><img src="<?php echo esc_url($image_1); ?>" sizes="(max-width: 657px) 100vw, 657px" srcset="<?php echo esc_url($image_1); ?> 500w, <?php echo esc_url($image_1); ?> 657w" alt="" class="booking-gallery-image"></div>
                  <div id="w-node-d80decd9-5d46-fb77-231d-00d8bb5aa435-d8c9dc7f" class="gallery-image-wrap mobile-hide"><img src="<?php echo esc_url($image_2); ?>" sizes="(max-width: 657px) 100vw, 657px" srcset="<?php echo esc_url($image_2); ?> 500w, <?php echo esc_url($image_2); ?> 657w" alt="" class="booking-gallery-image"></div>
                  <div id="w-node-d80decd9-5d46-fb77-231d-00d8bb5aa437-d8c9dc7f" class="gallery-image-wrap mobile-hide"><img src="<?php echo esc_url($image_3); ?>" alt="" class="booking-gallery-image"></div>
                  <div id="w-node-d80decd9-5d46-fb77-231d-00d8bb5aa439-d8c9dc7f" class="gallery-image-wrap mobile-hide"><img src="<?php echo esc_url($image_4); ?>" alt="" class="booking-gallery-image"></div><button class="absolute-button"><span>
                      <div><?php echo esc_html(syncbooking_custom_translate("All photos")); ?></div>
                    </span></button>
                </div>
              </a>
            </div>
          </div>
        </section>
      </div>
      <section class="section z-index-10">
        <div class="w-layout-blockcontainer container w-container">
          <div class="padding-1-5rem">
            <div class="w-layout-grid about-grid-search">
              <div id="description_box" class="description-left w-node-_19121aad-f739-39f9-7848-cb129c928140-d8c9dc7f">
                <h2 class="h3-24px">Plan Your Stay</h2>
                <section class="box_search_room_loading">
                  <div class="box_room">
                    <a href="#" class="room-link-item w-inline-block">
                      <div class="card-border-no-place">
                        <h3 class="h3-20px">Select Dates and Guests.</h3>
                        <p class="text-16px-grey">Manager</p>
                        <p class="text-14px-grey">To view available accommodations, please select your Check-In and Check-Out dates, the number of houses required, and the number of guests in your group, then click "Search". </p>
                      </div>
                    </a>
                  </div>
                </section>
              </div>
              <div id="filter_left" class="description-right w-node-_19121aad-f739-39f9-7848-cb129c928187-d8c9dc7f">
                <div class="card-right">
                  <h3 class="h3-20px">Customer Support</h3>
                  <p class="text-16px-grey">Manager</p>
                  <p class="text-14px-grey">&quot;For any information regarding the booking, please contact the property directly at the phone number provided. You will receive an email after booking &quot;.</p>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>
      <?php include syncbooking_PLUGIN_DIR . "php/theme-sync/page/website/include/parts/footer.php"; ?>
      <?php include syncbooking_PLUGIN_DIR . "php/theme-sync/page/website/include/parts/fixed-wrapper.php"; ?>
    </div>
  </div>
  <?php if (function_exists('syncbooking_print_footer_assets')) syncbooking_print_footer_assets(); ?>
</body>