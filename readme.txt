=== SyncBooking ===
Tags: booking, hotel, BNB, vacation, reservations  
Requires at least: 5.0  
Tested up to: 7.0  
Stable tag: 1.66.0
Requires PHP: 7.2  
Contributors: automaticbnb  
License: GPLv2 or later  
License URI: http://www.gnu.org/licenses/gpl-2.0.html  

SyncBooking turns your WordPress site into a direct-booking website: a floating booking bar, a self-contained booking page with real-time availability, and a booking-management page. Availability, rooms, prices, page content and design come from your SyncBooking account; guests complete the reservation on the SyncBooking checkout.

== Description ==

SyncBooking turns your WordPress site into a direct-booking website: a floating booking bar, a self-contained booking page with real-time availability, and a booking-management page. Availability, rooms, prices, page content and design come from your SyncBooking account; guests complete the reservation on the SyncBooking checkout.

== External Services ==

This plugin connects to the SyncBooking service to validate the API key, fetch availability and page content, complete the booking, and to load the booking-page fonts and map.

1. **SyncBooking Availability API**
   * **What**: returns available rooms, prices and the booking-page content as JSON
   * **Data sent**: structure id, selected dates, number of houses/rooms and guests, language
   * **When**: when the booking page loads and on each search
   * **Where**: `https://booking.syncbooking.com/api-search`
   * **Provider**: SyncBooking.com — Terms <https://syncbooking.com/terms> · Privacy <https://syncbooking.com/privacy>

2. **SyncBooking Email API**
   * **What**: emails the reservation details to the guest
   * **Data sent**: guest email address and booking code
   * **When**: when the guest requests their booking on the "Manage booking" page
   * **Where**: `https://booking.syncbooking.com/api-send-email/`
   * **Provider**: SyncBooking.com

3. **SyncBooking Checkout**
   * **What**: page where the guest completes the reservation
   * **Data sent**: selected room id, dates and price (in the redirect URL)
   * **When**: when the guest clicks "Select offer"
   * **Where**: `https://booking.syncbooking.com/cart/`
   * **Provider**: SyncBooking.com

4. **SyncBooking Account / API key**
   * **What**: validates the API key and links the site to the structure
   * **Data sent**: site URL and API key
   * **When**: when connecting the plugin (Connect tab)
   * **Where**: `https://admin.syncbooking.com`
   * **Provider**: SyncBooking.com

5. **SyncBooking Theme Assets**
   * **What**: downloads the booking-page CSS/JS into `uploads/` (images excluded)
   * **Data sent**: none (a file download)
   * **When**: from the "Theme Assets" page and on a twice-daily automatic check
   * **Where**: `https://syncbooking.com/clone-theme/theme-01/assets.zip`
   * **Provider**: SyncBooking.com

6. **Google Fonts**
   * **What**: loads the booking-page fonts (Cormorant Garamond + Jost)
   * **Data sent**: none (font files; the visitor's browser requests them)
   * **When**: on the booking, manage and booking-bar pages
   * **Where**: `https://fonts.googleapis.com`
   * **Provider**: Google LLC — Terms <https://policies.google.com/terms> · Privacy <https://policies.google.com/privacy>

7. **Google Maps (embed)**
   * **What**: shows the property location in an embedded map
   * **Data sent**: the property coordinates (no visitor data sent by the plugin)
   * **When**: in the "Location & Arrival" section of the booking page
   * **Where**: `https://www.google.com/maps`
   * **Provider**: Google LLC

No personal data is transmitted unless triggered by an explicit user action (searching availability, requesting a booking by email, or proceeding to checkout).

== Source Code ==

All JavaScript shipped with this plugin is custom and provided as readable (non-minified) source.

* `php/bar-sync/js/bar.js` – booking bar: date-range calendar and submit. Custom, readable.
* `php/theme-sync/js/theme01-site.js` – booking-page header/footer, lightbox and interactions; used as a local fallback for the site script downloaded from the SyncBooking theme. Readable.
* The booking and manage page scripts (date picker, modal, AJAX search, checkout redirect) are inline in the page templates and fully readable.

No build tools (npm, webpack, etc.) are required to use or extend this plugin. Developers may edit the provided source files directly.

== Changelog ==

= 1.66.0 =
* Admin: the descriptive "how to" step cards are merged into the cards that hold the actual controls (API key + Connect, the booking/manage/contact page selectors). Site Colors and Booking bar style are now selected without reloading the page and are saved together with the bottom "Save Changes" button (the Custom colour editor is part of the same form). Booking page: the internal date calendar now strikes through and disables sold-out days (preloaded server-side, like the home bar). Before a search the booking page now shows a friendly prompt ("Please select your dates above to see the available units.") instead of the empty-results message.

= 1.65.0 =
* Booking-bar calendar: sold-out days are now preloaded server-side for the two visible months (cached) and injected into the page, so they are struck through and disabled immediately without depending on the AJAX call; the proxy still serves further months when navigating. Admin: fixed the "Select Contact Page" row (select + View button) and the colour/bar-style selectable rows overflowing their card on mobile.

= 1.64.0 =
* Booking-bar calendar: the availability proxy now calls the correct endpoint (POST https://booking.syncbooking.com/api-availability/) using the sb_year/sb_month parameters, and reads the returned "unavailable_days" to strike through and disable sold-out days. Fixes the previous endpoint that returned 404.

= 1.63.0 =
* New "Booking bar style" setting: choose between the full bar (dates, guests and availability search) and a simple bar with just "Book Now" and "Contact Us" buttons. Both styles follow the same Site Colors model. The booking-bar calendar now marks sold-out/full days (struck through and not selectable), loaded per month from the structure's availability through a same-origin proxy. Removed unused leftover assets (Webflow scripts and badge images) from the plugin package.

= 1.62.0 =
* Admin settings are now fully responsive on phones and tablets: cards stack to full width, the EN/IT language toggle no longer overlaps the title, the page/post selector and colour swatches wrap cleanly, inputs and selects never overflow the screen, and the navigation tabs wrap. The booking-bar structure label (House/Room/Masseria…) is now derived automatically from the structure type, so the separate "What do you Sell?" admin control was removed.

= 1.61.0 =
* When a search returns no availability the section heading now reads "No accommodation available" (instead of "Select your accommodation"). Updated the readme description, External Services and Source Code sections to match the current plugin (removed the no-longer-used Webflow fonts, Cloudflare Turnstile and Google IMA references; documented the SyncBooking availability/email/checkout APIs, theme-assets download, Google Fonts and Maps).

= 1.60.0 =
* Booking page now only shows the accommodation area after an actual search: opening the page with no request shows just the search bar and gallery (no "Select your accommodation", info sections or sidebar). When a search returns no availability, only the "No accommodation available" message is shown — the amenities/location/surroundings/good-to-know/offers sections and the support sidebar are hidden (both server-side and after an AJAX search).

= 1.59.0 =
* Fix: the "Custom" colour model can now actually be activated (it was being reset to Model 1). The 3 fixed models now use the exact colours of their themes, including the bar colour. Fix: the header/footer logo on the booking and manage pages now links to the site home instead of a non-existent home.html. New "What do you Sell?" admin setting to choose the bar's structure-field label (Houses, Rooms, Masseria, House, Room, Villa).

= 1.58.0 =
* Custom Model colours are now split into "General Colors" and "Bar Colors". The booking bar exposes granular colours (background, labels, values, Search button background/text/hover) that follow the palette, with sensible fallbacks derived from the primary colour. Updated the bundled theme site.js/site.css. The bar is fully self-contained (own CSS, JS and fonts) so it works on any WordPress theme, not only the SyncBooking theme.

= 1.57.0 =
* Site Colors: the 3 built-in models are fixed presets and the "Custom Model" is now a separate option — its colour editor only appears once Custom is activated, so the preset models can't be altered by mistake.

= 1.56.0 =
* Fix: the floating booking bar (on the homepage and other pages) now follows the selected "Site Colors" palette too. Previously the bar kept the old remote brand colour. The palette helpers are now available site-wide so the bar background, the Search button, the calendar and the neutral tones all match the chosen model/custom colours.

= 1.55.0 =
* Colours now apply reliably on the live page: the chosen palette is printed as CSS variables directly in the page head (server-side), so it works even when the downloaded theme site.js is an older version. The "Custom Model" now exposes the full palette (page background, surface, text, secondary text, borders, primary / deep / soft, rose, gold). Booking page set to English only (multi-language switcher disabled for now).

= 1.54.0 =
* Multi-language booking page: a new admin "Booking page Languages" card lets you enable EN (base) + IT and optionally FR/DE/ES. For each enabled language the plugin creates a dedicated booking page (search-and-book-xx) and shows a language switcher in the header; each page requests its content from the API with the matching lang parameter.

= 1.53.0 =
* Site Colors: removed the duplicate read-only colour card; the picker is now a single card and adds a "Custom Model" where you can choose every colour yourself. Admin: the "Theme Assets" page is now in English (with the IT toggle), continuing the English-first admin.

= 1.52.0 =
* Admin: added a "Site Colors" picker to choose one of the 3 built-in palettes directly in the plugin (no longer fetched from the remote service). The "Custom Top Bar" selector is now split into separate Pages and Posts lists with Select all / Deselect all buttons. Added a "Check for updates" action on the Plugins page. The admin settings now default to English with an EN/IT language toggle at the top.

= 1.51.0 =
* Booking checkout simplified to a single room (split selection removed, to be reintroduced later). Updated the bundled theme site.js/site.css. Colours are no longer pulled from the remote service: the booking and manage pages now use one of three built-in "Site Colors" palettes (selectable per site), defaulting to the warm-red model.

= 1.50.0 =
* Booking page: the top structure gallery and each room's "All Photos" now use the photos coming from the API JSON (full galleries), opening in the theme lightbox. Clicking "Select offer" now selects the room and redirects to the booking.syncbooking.com checkout (cart) with the dates, room id and price/deposit, matching the original flow; multi-house bookings accumulate one room per house before checkout.

= 1.49.1 =
* Republish of 1.49.0 with the complete file set (a transient packaging issue could leave the booking template file missing, resulting in a blank booking page). No functional changes versus 1.49.0.

= 1.49.0 =
* Booking page search is now instant (AJAX): selecting dates/guests and clicking Search updates the accommodation list in place from the API, without reloading the whole page, and keeps the URL shareable (falls back to a normal reload if JavaScript or the request fails). Tidied the plugin folder to a flat layout (booking.php, manage.php, functions/, js/, css/).

= 1.48.0 =
* Manage-booking page rebuilt as a single self-contained template like the booking page: theme header/footer via site.js (window.SBTW_CONFIG), retrieve-by-email form with inline JS. Big cleanup: removed the old shared header/footer includes, the legacy asset-enqueue layer and the no-longer-used scripts (calendar/next/send-email/chrome) and bundled flatpickr/glightbox libraries. Both plugin pages are now self-contained and load only the theme assets plus the bundled bk- styles.

= 1.47.0 =
* Fix: the booking page inner sections were unstyled when the downloaded site.css was an older version without the bk- booking styles. The page now also loads the current bk-/sb-/co- plugin-page styles bundled with the plugin (on top of the downloaded site.css), so the layout always matches the theme. Also read the booking bar parameters (syncbooking_houses / syncbooking_guests) for availability and the search form state.

= 1.46.0 =
* Booking page header/footer now built by the theme site.js from a per-structure config (window.SBTW_CONFIG): brand/logo, navigation menu, address, contacts and socials are injected from the API JSON. Bundled the updated theme site.js/site.css as a fallback when the downloaded assets are unavailable. Cleanup: removed the now-unused booking includes (search, gallery and service popups) after the page became a single self-contained template.

= 1.45.0 =
* Booking page fully rebuilt as a single self-contained template matching the theme01 booking layout (v6.0): fixed search bar with a built-in date-range calendar, structure gallery, two-column content (accommodation, amenities, location, surroundings, good-to-know, offers) and a sticky support sidebar, plus a details modal. The page now loads only the downloaded site.css/site.js. Room availability is fetched from the external API as JSON and rendered server-side in PHP (no HTML received from the API). Only texts and photo URLs are dynamic.

= 1.44.0 =
* Big cleanup of php/theme-sync: removed the old Webflow CSS (normalize, webflow, booking-8aa063), the Webflow/webfont JS and ~90 unused bundled images. The booking/manage pages now load only the theme01 assets (downloaded site.css + theme01 skin + bk- styles) and the functional scripts (flatpickr, glightbox, calendar, next, send-email, mobile menu). Header cleaned of Webflow markup; favicon/og:image now use the structure logo.

= 1.43.0 =
* Search results now styled with the exact theme01 bk- classes (paired with the api-search backend update): room cards, info sections, tabs and empty state. The results no longer depend on the old Webflow CSS for styling.

= 1.42.0 =
* Cleanup: removed unused legacy chrome includes (navbar-wrapper, fixed-wrapper, header_functions) no longer referenced after the theme01 header/footer.

= 1.41.0 =
* Booking page rebuilt to match the theme01 mockup exactly: bk- search bar, bk- gallery grid and bk- page styles, on top of the theme header/footer. The results area (bk-page) is filled by the api-search backend.

= 1.40.0 =
* Theme assets: the download section is now a sub-page of the SyncBooking menu (not a separate menu). More robust download (longer time limit, wp_remote_get fallback) and the real error message is shown when it fails.

= 1.39.0 =
* New "SyncBooking Tema" admin page that downloads the theme CSS/JS from the remote assets.zip into uploads/syncbooking-theme01/ (images skipped) and auto-refreshes it twice a day when the remote zip changes. The booking page now loads site.css from there (falls back to the bundled copy).

= 1.38.0 =
* Booking & manage pages now use the exact theme01 header and footer (real site.css), populated with the structure's own logo, menu items and socials. Added the theme fonts (Cormorant Garamond + Jost) and a mobile menu drawer.

= 1.37.0 =
* Results polish: strip stray PHP notices from the backend response, stop a horizontal scrollbar caused by the offers slider, hide the Webflow form status messages and the duplicate mobile amenities row.

= 1.36.0 =
* Fix: the booking page search now calls the new backend endpoint (/api-search) instead of the retired /search/ (which returned 404, so no results showed). Availability calendar unchanged.

= 1.35.0 =
* Booking page: the whole section after the gallery (accommodation results, info sections and support) now comes entirely from the api-search backend; the plugin only provides the container. Added theme01 styling for the injected results (room cards, prices, amenities, info sections).

= 1.34.0 =
* Fix: the booking/manage page header was oversized (a CSS class-name collision made the "Manage Booking" link inherit the page-wrapper min-height). Renamed the wrapper class. Tidier footer (hide empty social links, show structure name).

= 1.33.0 =
* Compatibility: tested up to WordPress 7.0.

= 1.32.0 =
* Refreshed plugin admin UI (theme01 palette): cleaner cards, tabs and buttons in the SyncBooking accent colour. Settings and behaviour unchanged.

= 1.31.0 =
* New "Manage booking" page design (theme01): clean centred card with the email-retrieve form, matching header/footer. Same fields and behaviour (enter the booking email to receive the reservation details).

= 1.30.0 =
* New booking page design (theme01): refreshed header/footer, search bar, structure gallery, two-column layout with a sticky customer-support sidebar. Typography and colours follow the structure brand.
* Search, availability calendar (flatpickr) and the booking flow are unchanged: the page keeps the same fields (structure, dates, houses, guests) and still loads the availability results into the page.

= 1.29.0 =
* New booking bar design (theme01): date-range calendar, refreshed typography and layout.
* The bar now follows each structure's brand colour and no longer bundles the Webflow CSS/JS (lighter footprint on the host site).
* Functionality unchanged: it still submits arrival, nights, houses, guests and kids to the booking page.

= 1.28.0 =
* Asset cache-busting aligned with the plugin version.