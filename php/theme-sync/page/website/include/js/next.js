function next(
  el,
  actualtab,
  nextTabId,
  room_id,
  room_price,
  topay_percentuale,
  checkout,
  split_date // <- opzionale
) {
  console.log("===== START NEXT() =====");
  console.log("Actual Tab ID:", actualtab);
  console.log("Next Tab ID:", nextTabId);
  console.log("Room ID:", room_id);
  console.log("Room Price:", room_price);
  console.log("Topay Percentuale:", topay_percentuale);
  console.log("Checkout:", checkout);
  console.log("split_date (raw):", split_date);

  const index = parseInt(actualtab);

  const form = document.getElementById("form_accommodations");
  if (!form) {
    console.error("❌ Errore: form_accommodations non trovato");
    //throw new Error("Form non trovato");
  }

  let roomInput = document.getElementById(`selected_room_${index}`);
  let priceInput = document.getElementById(`selected_price_${index}`);

  if (!roomInput) {
    roomInput = document.createElement("input");
    roomInput.type = "hidden";
    roomInput.name = `selected_room[${index}]`;
    roomInput.id = `selected_room_${index}`;
    form.appendChild(roomInput);
    console.log(`✅ Creato input: selected_room_${index}`);
  } else {
    console.log(`ℹ️ input già presente: selected_room_${index}`);
  }

  if (!priceInput) {
    priceInput = document.createElement("input");
    priceInput.type = "hidden";
    priceInput.name = `selected_price[${index}]`;
    priceInput.id = `selected_price_${index}`;
    form.appendChild(priceInput);
    console.log(`✅ Creato input: selected_price_${index}`);
  } else {
    console.log(`ℹ️ input già presente: selected_price_${index}`);
  }

  // Imposta i valori
  roomInput.value = room_id;
  console.log(`💾 Salvato: ${roomInput.id} = ${room_id}`);

  priceInput.value = room_price;
  console.log(`💾 Salvato: ${priceInput.id} = ${room_price}`);

  if (checkout === "1") {
    console.log("🧾 Checkout attivo. Verifico i campi...");

    const allRoomInputs = document.querySelectorAll(
      'input[id^="selected_room_"]'
    );
    const allPriceInputs = document.querySelectorAll(
      'input[id^="selected_price_"]'
    );

    console.log("🔢 Numero campi stanza trovati:", allRoomInputs.length);
    console.log("🔢 Numero campi prezzo trovati:", allPriceInputs.length);

    let missing = false;
    allRoomInputs.forEach((input, i) => {
      console.log(`selected_room_${i + 1}:`, input.value);
      if (input.value === "") {
        missing = true;
        console.warn(`❌ Campo stanza ${i + 1} vuoto.`);
      }
    });

    if (!missing) {
      let selectedRoomIds = [];
      let totalPrice = 0;

      allRoomInputs.forEach((input) => {
        selectedRoomIds.push(input.value);
      });

      allPriceInputs.forEach((input) => {
        totalPrice += parseFloat(input.value || 0);
      });

      const totalprice = Math.round(totalPrice);
      const topay = Math.round(
        totalprice * (parseFloat(topay_percentuale) / 100)
      );
      const room_id_param = selectedRoomIds.join(",");

      // 🗓️ Leggo le date
      const dateRange = document.getElementById("range_dates").value;
      console.log("📅 Range date:", dateRange);

      let arriveTimestamp = "";
      let departureTimestamp = "";

      if (dateRange.includes(" to ")) {
        const [arriveStr, departureStr] = dateRange.split(" to ");

        // Funzione di supporto per trasformare 'gg/mm/aa' in timestamp UTC
        function parseDate(dateStr) {
          const parts = dateStr.split("/");
          const day = parseInt(parts[0], 10);
          const month = parseInt(parts[1], 10) - 1; // Javascript: gennaio = 0
          const year = 2000 + parseInt(parts[2], 10); // '25' -> 2025
          const date = new Date(Date.UTC(year, month, day, 0, 0, 0)); // 00:00:00 UTC
          return Math.floor(date.getTime() / 1000); // ritorno in secondi
        }

        arriveTimestamp = parseDate(arriveStr);
        departureTimestamp = parseDate(departureStr);

        console.log("📆 Arrive Timestamp:", arriveTimestamp);
        console.log("📆 Departure Timestamp:", departureTimestamp);
      } else {
        console.warn("⚠️ Range date non valido:", dateRange);
      }

      let url = `https://booking.syncbooking.com/cart/?add-to-cart=25&arrive=${arriveTimestamp}&departure=${departureTimestamp}&room_id=${room_id_param}&totalreal=${totalprice}&totaltopay=${topay}`;

      if (typeof split_date !== "undefined" && split_date !== null && String(split_date).trim() !== "") {
        url += `&split_date=${encodeURIComponent(split_date)}`;
        console.log("🧩 Parametro split_date aggiunto all'URL.");
      } else {
        console.log("🧩 Nessun split_date aggiunto all'URL.");
      }

      if (
        arriveTimestamp &&
        departureTimestamp &&
        room_id_param &&
        totalprice > 1 &&
        topay > 1
      ) {
        console.log("✅ Tutti i dati sono completi.");
        console.log("➡️ Redirecting to:", url);
        window.location.href = url;
      } else {
        console.error(
          "❌ Errore: alcuni parametri sono mancanti o non validi. Nessun redirect."
        );
        console.error({
          arriveTimestamp,
          departureTimestamp,
          room_id_param,
          totalprice,
          topay,
        });
      }
    } else {
      console.warn(
        "⚠️ Alcuni campi non sono stati compilati. Nessun redirect."
      );
    }
  } else {
    const tabLink = document.getElementById(`tab-link-${nextTabId}`);
    if (tabLink) {
      console.log("✅ Trovato il tab link:", tabLink);
      activateTab(nextTabId); // Passa solo il numero
    } else {
      console.warn(`❌ Tab link per #tab-${nextTabId} non trovato.`);
    }
  }

  console.log("===== END NEXT() =====");
}

function activateTab(nextTabId) {
  const tabLink = document.getElementById(`tab-link-${nextTabId}`);
  if (!tabLink) {
    console.warn(`❌ Tab link per #tab-${nextTabId} non trovato.`);
    return;
  }
  console.log("✅ Attivo tab link:", tabLink);

  document
    .querySelectorAll(".w-tab-link")
    .forEach((el) => el.classList.remove("w--current"));
  tabLink.classList.add("w--current");

  const tabLinks = Array.from(document.querySelectorAll(".w-tab-link"));
  const tabIndex = tabLinks.indexOf(tabLink);
  const currentTab = tabIndex + 1;

  document.querySelectorAll(".w-tab-pane").forEach((pane, i) => {
    if (i === tabIndex) {
      pane.style.display = "";
      pane.classList.add("w--tab-active");
    } else {
      pane.style.display = "none";
      pane.classList.remove("w--tab-active");
    }
  });

  console.log(`🧭 Tab attivo corrente: ${currentTab}`);

  // Nascondi nel tab corrente tutte le box_room corrispondenti ai selected_room_X
  document.querySelectorAll('input[id^="selected_room_"]').forEach((input) => {
    const roomId = input.value.trim();
    if (!roomId) return;

    // Cerco la stanza del TAB CORRENTE con il valore selezionato in QUALSIASI tab
    const targetBoxId = `box_room_${currentTab}_${roomId}`;
    const box = document.getElementById(targetBoxId);
    if (box) {
      box.style.display = "none";
      console.log(`🚫 Nascosto: #${targetBoxId} (perché selezionato altrove)`);
    } else {
      console.log(`ℹ️ Nessuna box da nascondere con id: #${targetBoxId}`);
    }
  });
}
