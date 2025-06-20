document.addEventListener("DOMContentLoaded", function () {
  // Flatpickr initialization
  const arrivalDisplay = document.getElementById("syncbooking_arrive");
  const hiddenInput = document.getElementById(
    "syncbooking_arrive_real_datepicker"
  );

  if (arrivalDisplay && hiddenInput) {
    const tomorrow = new Date();
    tomorrow.setDate(tomorrow.getDate() + 1);

    const formatDate = (date) => {
      const d = String(date.getDate()).padStart(2, "0");
      const m = String(date.getMonth() + 1).padStart(2, "0");
      const y = String(date.getFullYear()).slice(-2);
      return `${d}/${m}/${y}`;
    };

    const formattedTomorrow = formatDate(tomorrow);

    hiddenInput.value = formattedTomorrow;
    arrivalDisplay.textContent = formattedTomorrow;

    const picker = flatpickr(hiddenInput, {
      dateFormat: "d/m/y",
      minDate: tomorrow,
      defaultDate: tomorrow,
      allowInput: false,
      clickOpens: true,
      positionElement: arrivalDisplay,
      onChange: (selectedDates, dateStr) => {
        arrivalDisplay.textContent = dateStr;
      },
    });

    arrivalDisplay.addEventListener("click", () => picker.open());
  }

  // Form submission handling
  const button = document.getElementById("syncbooking_form_button");
  const form = document.getElementById("wf-form-syncbooking_form");

  if (button && form) {
    button.addEventListener("click", function (e) {
      e.preventDefault();

      const arrivalStr = document.getElementById(
        "syncbooking_arrive_real_datepicker"
      ).value;
      const nights = parseInt(
        document.getElementById("syncbooking_nights").value,
        10
      );
      const guests = document.getElementById("syncbooking_guests").value;
      const kids = document.getElementById("syncbooking_kids").value;

      if (!arrivalStr) {
        alert("Per favore seleziona una data di arrivo.");
        return;
      }

      if (isNaN(nights) || nights <= 0) {
        alert("Per favore seleziona un numero valido di notti.");
        return;
      }

      fetch(syncbooking_ajax_url)
        .then((res) => res.json())
        .then((data) => {
          const actionURL = data.url || "https://syncbooking.com";
          form.action = actionURL;
          form.method = "get";
          form.submit();
        });
    });
  }

  // Populate select options for guests and houses
  if (typeof syncbooking_totalGuests !== "undefined") {
    const guestsSelect = document.getElementById("syncbooking_guests");
    if (guestsSelect) {
      guestsSelect.innerHTML = "";
      for (let i = 1; i <= syncbooking_totalGuests; i++) {
        guestsSelect.appendChild(new Option(i, i));
      }
    }
  }

  if (typeof syncbooking_totalRooms !== "undefined") {
    const housesSelect = document.getElementById("syncbooking_houses");
    if (housesSelect) {
      housesSelect.innerHTML = "";
      for (let i = 1; i <= syncbooking_totalRooms; i++) {
        housesSelect.appendChild(new Option(i, i));
      }
    }
  }
});
