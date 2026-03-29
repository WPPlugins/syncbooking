function next(
  el,
  actualtab,
  nextTabId,
  room_id,
  room_price,
  topay_percentuale,
  checkout,
  split_date, // <- opzionale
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
  }

  let roomInput = document.getElementById(`selected_room_${index}`);
  let priceInput = document.getElementById(`selected_price_${index}`);

  if (!roomInput) {
    roomInput = document.createElement("input");
    roomInput.type = "hidden";
    roomInput.name = `selected_room[${index}]`;
    roomInput.id = `selected_room_${index}`;
    form.appendChild(roomInput);
  }

  if (!priceInput) {
    priceInput = document.createElement("input");
    priceInput.type = "hidden";
    priceInput.name = `selected_price[${index}]`;
    priceInput.id = `selected_price_${index}`;
    form.appendChild(priceInput);
  }

  roomInput.value = room_id;
  priceInput.value = room_price;

  // ==============================================================
  // IL TESTO DEL TAB ATTUALE DIVENTA VERDE (COMPLETATO)
  // ==============================================================
  const currentTextTitle = document.getElementById(
    `text-room-title-${actualtab}`,
  );
  if (currentTextTitle) {
    currentTextTitle.classList.remove("text-da-completare"); // Tolgo il rosso
    currentTextTitle.classList.add("text-completato"); // Metto il verde
  }

  const currentPane = document.getElementById(`tab-${actualtab}`);
  if (currentPane) {
    const allRoomsInTab = currentPane.querySelectorAll('[id^="box_room_"]');
    allRoomsInTab.forEach((room) => {
      room.style.display = "none";
    });

    const selectedRoomBox = document.getElementById(
      `box_room_${actualtab}_${room_id}`,
    );
    if (selectedRoomBox) {
      selectedRoomBox.style.display = "block";
      const selectBtn = selectedRoomBox.querySelector(".card-button");
      if (selectBtn) selectBtn.style.display = "none";
    }
  }

  if (checkout === "1") {
    console.log("🧾 Checkout attivo. Verifico i campi...");

    const allRoomInputs = document.querySelectorAll(
      'input[id^="selected_room_"]',
    );
    const allPriceInputs = document.querySelectorAll(
      'input[id^="selected_price_"]',
    );

    let missing = false;
    allRoomInputs.forEach((input, i) => {
      if (input.value === "") {
        missing = true;
      }
    });

    if (!missing) {
      let selectedRoomIds = [];
      let totalPrice = 0;

      allRoomInputs.forEach((input) => selectedRoomIds.push(input.value));
      allPriceInputs.forEach(
        (input) => (totalPrice += parseFloat(input.value || 0)),
      );

      const totalprice = Math.round(totalPrice);
      const topay = Math.round(
        totalprice * (parseFloat(topay_percentuale) / 100),
      );
      const room_id_param = selectedRoomIds.join(",");

      const dateRange = document.getElementById("range_dates").value;
      let arriveTimestamp = "";
      let departureTimestamp = "";

      if (dateRange.includes(" to ")) {
        const [arriveStr, departureStr] = dateRange.split(" to ");
        function parseDate(dateStr) {
          const parts = dateStr.split("/");
          const day = parseInt(parts[0], 10);
          const month = parseInt(parts[1], 10) - 1;
          const year = 2000 + parseInt(parts[2], 10);
          const date = new Date(Date.UTC(year, month, day, 0, 0, 0));
          return Math.floor(date.getTime() / 1000);
        }
        arriveTimestamp = parseDate(arriveStr);
        departureTimestamp = parseDate(departureStr);
      }

      let url = `https://booking.syncbooking.com/cart/?add-to-cart=25&arrive=${arriveTimestamp}&departure=${departureTimestamp}&room_id=${room_id_param}&totalreal=${totalprice}&totaltopay=${topay}`;

      if (
        typeof split_date !== "undefined" &&
        split_date !== null &&
        String(split_date).trim() !== ""
      ) {
        url += `&split_date=${encodeURIComponent(split_date)}`;
      }

      if (
        arriveTimestamp &&
        departureTimestamp &&
        room_id_param &&
        totalprice > 0 &&
        topay > 0
      ) {
        window.location.href = url;
      } else {
        console.error("❌ Errore parametri. Redirect annullato.");
      }
    }
  } else {
    // Passo al tab successivo
    activateTab(nextTabId);
  }

  console.log("===== END NEXT() =====");
}

function activateTab(nextTabId) {
  const tabLink = document.getElementById(`tab-link-${nextTabId}`);
  if (!tabLink) return;

  document
    .querySelectorAll(".w-tab-link")
    .forEach((el) => el.classList.remove("w--current"));

  tabLink.classList.add("w--current");

  // ==============================================================
  // IL NUOVO TAB ATTIVO DIVENTA ROSSO (PERDE IL GRIGIO)
  // ==============================================================
  const newTextTitle = document.getElementById(`text-room-title-${nextTabId}`);
  if (newTextTitle) {
    newTextTitle.classList.remove("text-futuro"); // Rimuovo il grigio
    newTextTitle.classList.add("text-da-completare"); // Aggiungo il rosso
  }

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

  // Nascondi nel tab corrente tutte le box_room già selezionate altrove
  document.querySelectorAll('input[id^="selected_room_"]').forEach((input) => {
    const roomId = input.value.trim();
    if (!roomId) return;

    const targetBoxId = `box_room_${currentTab}_${roomId}`;
    const box = document.getElementById(targetBoxId);
    if (box) {
      box.style.display = "none";
    }
  });
}
