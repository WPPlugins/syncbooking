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
    clickOpens: false, // lo apriamo manualmente noi

    /* 1. carica tutte le notti già piene (una sola volta) ---------- */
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

    /* 2. onOpen: ogni volta riparti “pulito” ----------------------- */
    onOpen(_, __, inst) {
      inst.clear(); // rimuove highlight visivo
      inst.set("maxDate", null);
      inst.set("disable", globalDisabled);
      lastCheckIn = null; // reset doppio-clic
    },

    /* 3. Gestione selezione --------------------------------------- */
    async onChange(selected, dateStr, inst) {
      /* --- A. Nessuna data -------------------------------------- */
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

      /* --- B. Range completo (2 date) --------------------------- */
      if (selected.length === 2) {
        if (selected[0].getTime() === selected[1].getTime()) {
          // due clic sulla stessa data → reset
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
        // range valido → popola input
        calendarInput.value = dateStr;
        calendarInput.placeholder = dateStr;
        if (rangeDatesInput) {
          rangeDatesInput.value = dateStr;
          rangeDatesInput.placeholder = dateStr;
        }
        lastCheckIn = null;
        return;
      }

      /* --- C. Solo check-in ------------------------------------- */
      if (selected.length === 1) {
        const checkIn = selected[0];

        /* doppio-clic sulla stessa data → reset ------------------ */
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
        lastCheckIn = checkIn.getTime(); // salva

        /* non scrivere nulla nell’input */
        inst.set("maxDate", null);

        /* timestamp a mezzanotte UTC */
        const unixCheck =
          Date.UTC(
            checkIn.getFullYear(),
            checkIn.getMonth(),
            checkIn.getDate()
          ) / 1000;

        /* helper per yyyy-mm-dd (locale) */
        const toYMD = (d) =>
          d.getFullYear() +
          "-" +
          String(d.getMonth() + 1).padStart(2, "0") +
          "-" +
          String(d.getDate()).padStart(2, "0");

        /* fetch intervallo consentito ----------------------------- */
        const body = `accommodation=${structureId}&arrival_day=${unixCheck}&mode=single`;
        try {
          const res = await fetch(API_URL, {
            method: "POST",
            headers: formHdr,
            body,
          });
          const json = await res.json();
          if (json.status !== "available_intervals") {
            console.warn("⚠️ available_intervals mancante.");
            return;
          }

          const ymd = toYMD(checkIn);
          let maxDt = null;

          Object.values(json.available_intervals).forEach((arr) => {
            arr.forEach((iv) => {
              if (iv.start === ymd) {
                const end = new Date(iv.end + "T00:00:00");
                if (!maxDt || end > maxDt) maxDt = end;
              }
            });
          });

          /* se il PHP NON ha intervallo → consenti solo check-in ---- */
          if (!maxDt) {
            console.warn("⚠️ nessun intervallo contiguo. Solo prima notte.");
            const afterCheckIn = (d) => d > checkIn;
            inst.set("disable", globalDisabled.concat(afterCheckIn));
            inst.set("maxDate", checkIn);
            return;
          }

          /* imposta limiti normali ------------------------------- */
          const outOfRange = (d) => d < checkIn || d > maxDt;
          inst.set("disable", globalDisabled.concat(outOfRange));
          inst.set("maxDate", maxDt);
          console.log("🟢 Range consentito:", ymd, "→", toYMD(maxDt));
        } catch (err) {
          console.error("⛔ fetch arrival_day FAILED:", err);
        }
      }
    },
  });

  /* ------------------ apertura/chiusura manuale ------------------ */
  calendarInput.addEventListener("click", () => {
    if (fp.isOpen) {
      fp.close(); // richiude se già aperto
    } else {
      fp.open(); // altrimenti apre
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

    const xhr = new XMLHttpRequest();
    xhr.open("POST", "https://booking.syncbooking.com/search/", true);
    xhr.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");

    xhr.onload = function () {
      if (xhr.status === 200) {
        document.getElementById("description_box").innerHTML = xhr.responseText;
        if (typeof Webflow !== "undefined") {
          Webflow.destroy();
          Webflow.ready();
          Webflow.require("ix2")?.init();
        }
      }
    };

    xhr.send(
      "arrival=" +
        encodeURIComponent(arrivalTimestamp) +
        "&departure=" +
        encodeURIComponent(departureTimestamp) +
        "&accommodation=" +
        encodeURIComponent(accommodation) +
        "&houses=" +
        encodeURIComponent(houses) +
        "&guests=" +
        encodeURIComponent(guests)
    );
  }

  function convertToTimestampUTC(dateStr) {
    let [day, month, year] = dateStr.split("/");
    return Math.floor(Date.UTC(`20${year}`, month - 1, day) / 1000);
  }

  if (arriveStr && nights && urlGuests && urlHouses && kids !== null) {
    const [day, month, year] = arriveStr.split("/");
    const arriveDate = new Date(`20${year}`, month - 1, day);
    const departureDate = new Date(arriveDate);
    departureDate.setDate(arriveDate.getDate() + nights);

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
    if (kidsSelect) kidsSelect.value = kids;

    inviaRichiesta();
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

  function mostra(ID) {
    console.log("Funzione mostra chiamata con ID:", ID);

    const galleryContainer = document.querySelector("#galleriaJS" + ID);
    if (!galleryContainer) {
      console.error("Errore: Galleria non trovata per ID:", ID);
      alert("Errore: Galleria non trovata!");
      return;
    }

    const links = galleryContainer.querySelectorAll("a.glightbox");
    console.log("Numero di immagini trovate:", links.length);

    if (links.length === 0) {
      console.error("Errore: Nessuna immagine trovata per ID:", ID);
      alert("Errore: Nessuna immagine trovata!");
      return;
    }

    const lightbox = GLightbox({ selector: ".glightbox" });

    console.log("Glightbox inizializzato con successo per ID:", ID);

    setTimeout(() => {
      links[0].click();
    }, 500);
  }

  // ✅ Rende la funzione accessibile globalmente
  window.mostra = mostra;
});
