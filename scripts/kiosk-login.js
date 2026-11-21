(function () {
  const form = document.querySelector(".auth-form");
  if (!form) return;

  form.addEventListener("submit", (event) => {
    event.preventDefault();
    const latitude = document.getElementById("latitude");
    const longitude = document.getElementById("longitude");
    if (!navigator.geolocation) {
      form.submit();
      return;
    }

    let finished = false;
    const submit = () => {
      if (finished) return;
      finished = true;
      form.submit();
    };

    navigator.geolocation.getCurrentPosition(
      ({ coords }) => {
        latitude.value = coords.latitude;
        longitude.value = coords.longitude;
        submit();
      },
      submit,
      { enableHighAccuracy: false, maximumAge: 300000, timeout: 5000 },
    );
    window.setTimeout(submit, 5500);
  });
})();
