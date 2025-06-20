document.addEventListener("DOMContentLoaded", function () {
  const requestEmailBtn = document.getElementById("request_email_booking");

  if (!requestEmailBtn) return;

  requestEmailBtn.addEventListener("click", function (event) {
    event.preventDefault();

    const emailField = document.getElementById("email_reset");
    const email = emailField.value.trim();
    const successBox = document.querySelector(
      "#email_request_details .w-form-done"
    );
    const errorBox = document.querySelector(
      "#email_request_details .w-form-fail"
    );

    if (successBox) successBox.style.display = "none";
    if (errorBox) errorBox.style.display = "none";

    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!email || !emailRegex.test(email)) {
      if (errorBox) errorBox.style.display = "block";
      return;
    }

    const formData = new URLSearchParams({
      email: email,
      code: syncbooking_email_data.api_retrivedata,
    });

    fetch(syncbooking_email_data.api_endpoint, {
      method: "POST",
      headers: {
        "Content-Type": "application/x-www-form-urlencoded",
      },
      body: formData.toString(),
    })
      .then(function (response) {
        if (response.ok) {
          if (successBox) successBox.style.display = "block";
        } else {
          if (errorBox) errorBox.style.display = "block";
        }
      })
      .catch(function () {
        if (errorBox) errorBox.style.display = "block";
      });
  });
});
