document.addEventListener("DOMContentLoaded", function () {
  const selectElement = document.getElementById("structure_ID");

  const structureId = syncbooking_structure_data.structure_id.trim();
  const structureName = syncbooking_structure_data.structure_name.trim();

  if (selectElement && structureId !== "" && structureName !== "") {
    selectElement.innerHTML = "";
    const newOption = document.createElement("option");
    newOption.value = structureId;
    newOption.textContent = structureName;
    newOption.selected = true;
    selectElement.appendChild(newOption);
  }

  const totalGuests = syncbooking_structure_data.total_guests || 1;
  const totalRooms = syncbooking_structure_data.total_rooms || 1;

  const guestsSelect = document.getElementById("guests_number");
  const housesSelect = document.getElementById("house_number");

  const urlParams = new URLSearchParams(window.location.search);
  let urlGuests = parseInt(urlParams.get("syncbooking_guests") || "1", 10);
  let urlHouses = parseInt(urlParams.get("syncbooking_houses") || "1", 10);
  const arriveStr = urlParams.get("syncbooking_arrive");
  const departStr = urlParams.get("syncbooking_depart");
  const nights = parseInt(urlParams.get("syncbooking_nights"), 10);
  const kids = urlParams.get("syncbooking_kids");

  const calendarInput = document.getElementById("dates");
  const rangeDatesInput = document.getElementById("range_dates");

  // ✅ Imposta massimo se eccedono
  if (urlGuests > totalGuests) urlGuests = totalGuests;
  if (urlHouses > totalRooms) urlHouses = totalRooms;

  if (guestsSelect) {
    guestsSelect.innerHTML = "";
    for (let i = 1; i <= totalGuests; i++) {
      const opt = document.createElement("option");
      opt.value = i;
      opt.textContent = i;
      if (i === urlGuests) opt.selected = true;
      guestsSelect.appendChild(opt);
    }
    const guestsHint = document.getElementById("max_guests_hint");
    if (guestsHint) {
      guestsHint.textContent = `Max available: ${totalGuests} guest${
        totalGuests > 1 ? "s" : ""
      }`;
    }
  }

  if (housesSelect) {
    housesSelect.innerHTML = "";
    for (let i = 1; i <= totalRooms; i++) {
      const opt = document.createElement("option");
      opt.value = i;
      opt.textContent = i;
      if (i === urlHouses) opt.selected = true;
      housesSelect.appendChild(opt);
    }
    const housesHint = document.getElementById("max_houses_hint");
    if (housesHint) {
      housesHint.textContent = `Max available: ${totalRooms} house${
        totalRooms > 1 ? "s" : ""
      }`;
    }
  }

  /* =======================================================
   *      Calendario disponibilità – Flatpickr + API
   * =======================================================*/

  console.log("📑 DOMContentLoaded: script partito.");

  /* --------------------- variabili di pagina --------------------- */
  /* =======================================================
   *      Calendario disponibilità – Flatpickr + API
   * =======================================================*/

  /* =======================================================
   *      Calendario disponibilità – Flatpickr + API
   * =======================================================*/

  console.log("📑 DOMContentLoaded: script partito.");

  /* --------------------- variabili di pagina --------------------- */

  if (!structureId) {
    console.error("❌ structureId non definito.");
    return;
  }
  if (!calendarInput) {
    console.error("❌ #dates non trovato nel DOM.");
    return;
  }

  /* --------------------- flatpickr presente? --------------------- */
  if (typeof flatpickr === "undefined") {
    console.error("❌ flatpickr non caricato.");
    return;
  }
  console.log("🟦 flatpickr rilevato:", flatpickr.version || "(versione?)");

  /* ===============================================================
   *  Inizializzazione calendario
   * ============================================================= */
  /* =======================================================
   *      Calendario disponibilità – Flatpickr + API
   * =======================================================*/

  /* --------------------- variabili di pagina --------------------- */

  if (!structureId) {
    console.error("❌ structureId non definito.");
    return;
  }
  if (!calendarInput) {
    console.error("❌ #dates non trovato.");
    return;
  }
  if (typeof flatpickr === "undefined") {
    console.error("❌ flatpickr non caricato.");
    return;
  }

  /* server endpoint */
  const API_URL = "https://booking.syncbooking.com/api-availability/";
  const formHdr = { "Content-Type": "application/x-www-form-urlencoded" };

  /* helper: epoch→Date @ mezzanotte locale */
  const toLocalMidnight = (sec) => {
    const d = new Date(sec * 1000);
    d.setMinutes(d.getMinutes() + d.getTimezoneOffset());
    return d;
  };

  /* ===============================================================
   *  Inizializzazione flatpickr
   * ============================================================= */
  /* ===============================================================
   *  Inizializzazione flatpickr
   * ============================================================= */
  /* ===============================================================
   *  Inizializzazione flatpickr   –   mantiene tutta la logica storica
   * ============================================================= */
  /* ===============================================================
   *  Flatpickr – disponibilità SyncBooking
   * ============================================================= */
  /* ===============================================================
   *  Flatpickr – disponibilità SyncBooking
   * ============================================================= */
  /* ===============================================================
   *  Flatpickr – disponibilità SyncBooking
   * ============================================================= */
  /* ============================ flatpickr ========================= */
  /* ===============================================================
   *  Calendario flatpickr – versione completa
   * ============================================================= */
  const DEFAULT_PH = "Select dates";

  let globalDisabled = []; // giorni sempre disabilitati (da unavailable_year)
  let lastCheckIn = null; // ms del click precedente (per doppio-clic)

/* -------------------------------------
   Inizializza flatpickr
------------------------------------- */
const fp = flatpickr(calendarInput, {
  mode: "range",
  dateFormat: "d/m/y",
  minDate: new Date().fp_incr(1),
  clickOpens: false,

  async onReady(_, __, inst) {
    const year = new Date().getFullYear();
    const body = `accommodation=${structureId}&unavailable_year=${year}`;

    try {
      const res = await fetch(API_URL, {
        method: "POST",
        headers: formHdr,
        body,
      });
      const json = await res.json();

      console.log("📦 Risposta PHP (unavailable_days):", json);

      if (
        json.status !== "unavailable_days" ||
        !Array.isArray(json.unavailable_days)
      ) {
        console.warn("⚠️ unavailable_days malformato.");
        return;
      }

      globalDisabled = json.unavailable_days.map(toLocalMidnight);
      inst.set("disable", globalDisabled);
      console.log(`🚫 Disabilitate ${globalDisabled.length} notti`);
    } catch (err) {
      console.error("⛔ fetch unavailable_year FAILED:", err);
    }
  },

  onOpen(_, __, inst) {
    inst.clear();
    inst.set("maxDate", null);
    inst.set("disable", globalDisabled);
    lastCheckIn = null;
  },

  async onChange(selected, dateStr, inst) {
    if (selected.length === 0) {
      calendarInput.value = "";
      calendarInput.placeholder = DEFAULT_PH;
      if (rangeDatesInput) {
        rangeDatesInput.value = "";
        rangeDatesInput.placeholder = DEFAULT_PH;
      }
      inst.set("maxDate", null);
      inst.set("disable", globalDisabled);
      lastCheckIn = null;
      return;
    }

    if (selected.length === 2) {
      if (selected[0].getTime() === selected[1].getTime()) {
        inst.clear();
        inst.set("maxDate", null);
        inst.set("disable", globalDisabled);
        calendarInput.value = "";
        calendarInput.placeholder = DEFAULT_PH;
        if (rangeDatesInput) {
          rangeDatesInput.value = "";
          rangeDatesInput.placeholder = DEFAULT_PH;
        }
        lastCheckIn = null;
        return;
      }
      calendarInput.value = dateStr;
      calendarInput.placeholder = dateStr;
      if (rangeDatesInput) {
        rangeDatesInput.value = dateStr;
        rangeDatesInput.placeholder = dateStr;
      }
      lastCheckIn = null;
      return;
    }

    if (selected.length === 1) {
      const checkIn = selected[0];

      if (lastCheckIn && checkIn.getTime() === lastCheckIn) {
        inst.clear();
        inst.set("maxDate", null);
        inst.set("disable", globalDisabled);
        calendarInput.value = "";
        calendarInput.placeholder = DEFAULT_PH;
        if (rangeDatesInput) {
          rangeDatesInput.value = "";
          rangeDatesInput.placeholder = DEFAULT_PH;
        }
        lastCheckIn = null;
        console.log("🔄 Reset per doppio clic");
        return;
      }

      lastCheckIn = checkIn.getTime();
      inst.set("maxDate", null);

      const unixCheck = Date.UTC(
        checkIn.getFullYear(),
        checkIn.getMonth(),
        checkIn.getDate()
      ) / 1000;

      const toYMD = (d) =>
        d.getFullYear() +
        "-" +
        String(d.getMonth() + 1).padStart(2, "0") +
        "-" +
        String(d.getDate()).padStart(2, "0");

      const body = `accommodation=${structureId}&arrival_day=${unixCheck}&mode=single`;

      try {
        const res = await fetch(API_URL, {
          method: "POST",
          headers: formHdr,
          body,
        });
        const json = await res.json();

        console.log("📦 Risposta PHP (available_intervals):", json);

        if (json.status !== "available_intervals") {
          console.warn("⚠️ available_intervals mancante.");
          return;
        }

        const ymd = toYMD(checkIn);
        let maxDt = null;

        for (const roomId in json.available_intervals) {
          for (const iv of json.available_intervals[roomId]) {
            if (iv.start === ymd) {
              const end = new Date(iv.end + "T00:00:00"); // checkout incluso
              console.log(`📆 Intervallo stanza ${roomId}: ${iv.start} → ${iv.end} (max notte: ${toYMD(new Date(end.getTime() - 86400000))})`);
              if (!maxDt || end > maxDt) {
                maxDt = end;
              }
            }
          }
        }

        if (!maxDt) {
          console.warn("⚠️ nessun intervallo contiguo. Solo prima notte.");
          const afterCheckIn = (d) => d > checkIn;
          inst.set("disable", globalDisabled.concat(afterCheckIn));
          inst.set("maxDate", checkIn);
          return;
        }

        const outOfRange = (d) => d < checkIn || d >= maxDt;
        const cleanedDisabled = globalDisabled.filter(
          (d) => d.getTime() !== maxDt.getTime()
        );

        inst.set("disable", cleanedDisabled.concat(outOfRange));
        inst.set("maxDate", maxDt);
        console.log("🟢 Range consentito:", ymd, "→", toYMD(maxDt));

        // ✅ Forza selezionabilità del giorno maxDt (checkout)
        setTimeout(() => {
          const cells = document.querySelectorAll(".flatpickr-day");
          const maxDtStr = toYMD(maxDt);
          cells.forEach((cell) => {
            if (cell.dateObj) {
              const dStr = toYMD(cell.dateObj);
              if (dStr === maxDtStr) {
                cell.classList.remove("flatpickr-disabled");
                cell.removeAttribute("aria-disabled");
              }
            }
          });
        }, 0);

      } catch (err) {
        console.error("⛔ fetch arrival_day FAILED:", err);
      }
    }
  },
});



/* ------------------ apertura/chiusura manuale ------------------ */
calendarInput.addEventListener("click", () => {
  if (fp.isOpen) {
    fp.close();
  } else {
    fp.open();
  }
});


  // ✅ Click su search
  document.getElementById("search").addEventListener("click", function (e) {
    e.preventDefault();
    inviaRichiesta();
  });

  function inviaRichiesta() {
    const dateRange = document.getElementById("range_dates").value;
    const accommodation = document.getElementById("structure_ID").value;
    const guests = document.getElementById("guests_number").value;
    const houses = document.getElementById("house_number").value;

    if (!dateRange.includes(" to ")) return;

    const dates = dateRange.split(" to ");
    const arrivalTimestamp = convertToTimestampUTC(dates[0].trim());
    const departureTimestamp = convertToTimestampUTC(dates[1].trim());

    const body = new URLSearchParams({
      arrival: String(arrivalTimestamp),
      departure: String(departureTimestamp),
      accommodation: String(accommodation),
      houses: String(houses),
      guests: String(guests),
    });

    const xhr = new XMLHttpRequest();
    xhr.open("POST", "https://booking.syncbooking.com/search/", true);
    xhr.setRequestHeader("Content-Type", "application/x-www-form-urlencoded; charset=UTF-8");

    xhr.onload = function () {
      const descriptionBox = document.getElementById("description_box");
      if (!descriptionBox) return;

      if (xhr.status === 200) {
        const responseText = xhr.responseText || "";
        try {
          const json = JSON.parse(responseText);
          if (json && json.error) {
            descriptionBox.innerHTML =
              '<div class="sbk-results-empty"><h3>Search unavailable</h3><p>' +
              escapeHtml(json.error) +
              "</p></div>";
            return;
          }
        } catch (_) {}

        descriptionBox.innerHTML = responseText;
        initSyncbookingTabs(descriptionBox);
        return;
      }

      descriptionBox.innerHTML =
        '<div class="sbk-results-empty"><h3>Search unavailable</h3><p>The search service returned status ' +
        xhr.status +
        ".</p></div>";
    };

    xhr.onerror = function () {
      const descriptionBox = document.getElementById("description_box");
      if (descriptionBox) {
        descriptionBox.innerHTML =
          '<div class="sbk-results-empty"><h3>Search unavailable</h3><p>Unable to contact the search service.</p></div>';
      }
    };

    xhr.send(body.toString());
  }

  function initSyncbookingTabs(root) {
    root.querySelectorAll(".w-tabs").forEach((tabs) => {
      const links = Array.from(tabs.querySelectorAll(".w-tab-link[data-w-tab]"));
      const panes = Array.from(tabs.querySelectorAll(".w-tab-pane[data-w-tab]"));

      if (!links.length || !panes.length) return;

      const activate = (tabName) => {
        links.forEach((link) => {
          link.classList.toggle("w--current", link.getAttribute("data-w-tab") === tabName);
        });
        panes.forEach((pane) => {
          const isActive = pane.getAttribute("data-w-tab") === tabName;
          pane.classList.toggle("w--tab-active", isActive);
          pane.style.display = isActive ? "" : "none";
        });
        tabs.setAttribute("data-current", tabName);
      };

      links.forEach((link) => {
        if (link.classList.contains("tab-blocco-click")) return;
        link.addEventListener("click", (event) => {
          event.preventDefault();
          activate(link.getAttribute("data-w-tab"));
        });
      });

      const currentLink = links.find((link) => link.classList.contains("w--current")) || links[0];
      activate(currentLink.getAttribute("data-w-tab"));
    });
  }

  function convertToTimestampUTC(dateStr) {
    let [day, month, year] = dateStr.split("/");
    return Math.floor(Date.UTC(`20${year}`, month - 1, day) / 1000);
  }

  function escapeHtml(value) {
    return String(value)
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;")
      .replace(/'/g, "&#039;");
  }

  if (arriveStr && urlGuests && urlHouses) {
    const [day, month, year] = arriveStr.split("/");
    const arriveDate = new Date(`20${year}`, month - 1, day);
    let departureDate = null;

    if (departStr) {
      const [departDay, departMonth, departYear] = departStr.split("/");
      departureDate = new Date(`20${departYear}`, departMonth - 1, departDay);
    } else if (nights) {
      departureDate = new Date(arriveDate);
      departureDate.setDate(arriveDate.getDate() + nights);
    }

    if (departureDate && departureDate > arriveDate) {
      const formattedArrival = formatDate(arriveDate);
      const formattedDeparture = formatDate(departureDate);
      const dateRange = `${formattedArrival} to ${formattedDeparture}`;

      if (rangeDatesInput) {
        rangeDatesInput.value = dateRange;
        rangeDatesInput.placeholder = dateRange;
      }
      if (calendarInput) {
        calendarInput.value = dateRange;
        calendarInput.placeholder = dateRange;
      }

      const kidsSelect = document.getElementById("kids_number");
      if (kidsSelect && kids !== null) kidsSelect.value = kids;

      window.setTimeout(inviaRichiesta, 0);
    }
  }

  function formatDate(date) {
    return (
      ("0" + date.getDate()).slice(-2) +
      "/" +
      ("0" + (date.getMonth() + 1)).slice(-2) +
      "/" +
      date.getFullYear().toString().slice(-2)
    );
  }

function mostra(ids) {
  console.log("Funzione mostra chiamata con:", ids);

  if (!ids) return;

  // Normalizza e splitta in array
  const idArray = String(ids)
    .split(",")
    .map(s => s.trim())
    .filter(Boolean);

  if (idArray.length === 0) {
    alert("Errore: nessun ID valido fornito!");
    return;
  }

  const elements = [];
  const seen = new Set();

  idArray.forEach(ID => {
    const galleryContainer = document.querySelector("#galleriaJS" + ID);
    if (!galleryContainer) {
      console.warn("Galleria non trovata per ID:", ID);
      return;
    }

    const links = galleryContainer.querySelectorAll("a.glightbox");
    console.log(`ID ${ID}: trovate ${links.length} immagini`);

    links.forEach(a => {
      const href = a.getAttribute("href");
      if (href && !seen.has(href)) {
        seen.add(href);
        elements.push({
          href: href,
          type: "image",
          title: a.getAttribute("data-title") || ""
        });
      }
    });
  });

  if (elements.length === 0) {
    alert("Errore: nessuna immagine trovata!");
    return;
  }

  const lightbox = GLightbox({ elements });
  lightbox.open();
  console.log("Glightbox aperto con", elements.length, "immagini combinate.");
}

// ✅ Rende la funzione accessibile globalmente
window.mostra = mostra;
});
