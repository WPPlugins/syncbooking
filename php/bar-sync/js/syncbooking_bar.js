/* ============================================================
   SyncBooking — BOOKING BAR palette  (independent from the theme)
   The bottom booking bar lives its own life: edit these to recolour
   ONLY the bar, without touching the rest of the site theme.
   Set a value to "" to fall back to the CSS default (theme accent).
   ============================================================ */
(function () {
  /* Define `window.syncbooking_BAR = {...}` BEFORE this script loads to
     override any of these per-site. If it isn't set, the defaults below
     are used. (Same pattern as window.SBTW_CONFIG in syncbooking_site.js.) */
  var BAR = window.syncbooking_BAR || {
    barBg: "#8a463f", // bar background behind the fields
    barLabel: "#e7bdb3", // field labels: Arrival→Departure, Houses, Guests, Kids
    barText: "#ffffff", // input/select values (dates, numbers)
    barSubmitBg: "#73362f", // "Check availability" / "Book Now" button background
    barSubmitText: "#ffffff", // button text
    barSubmitHover: "#5e2a24", // button hover background
  };
  var map = {
    barBg: "--sb-bar-bg",
    barLabel: "--sb-bar-label",
    barText: "--sb-bar-text",
    barSubmitBg: "--sb-submit-bg",
    barSubmitText: "--sb-submit-text",
    barSubmitHover: "--sb-submit-hover",
  };
  var css = "";
  for (var k in map) {
    if (BAR[k]) css += map[k] + ":" + BAR[k] + ";";
  }
  if (css) {
    var s = document.createElement("style");
    s.textContent = ":root{" + css + "}";
    document.head.appendChild(s);
  }
})();
