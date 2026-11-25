(function () {
  const form = document.querySelector(".auth-form");
  if (!form) return;

  // true: sin ubicación no se entra (se puede reintentar).
  // false: se muestra el motivo y se entra igual, sin coordenadas.
  const REQUIRE_LOCATION = false;

  const latitude = document.getElementById("latitude");
  const longitude = document.getElementById("longitude");
  const button = form.querySelector('[type="submit"]');

  const status = document.createElement("p");
  status.className = "kiosk-location-status kiosk-location-status--info";
  status.setAttribute("role", "status");
  form.appendChild(status);

  const MESSAGES = {
    insecure: "El navegador solo da la ubicación en páginas seguras (HTTPS).",
    unsupported: "Este navegador no permite obtener la ubicación.",
    1: "El permiso de ubicación está bloqueado. Haz clic en el icono junto a la dirección, permite «Ubicación» y recarga la página.",
    2: "No se pudo determinar la ubicación. Revisa que el equipo tenga la ubicación activada.",
    3: "La ubicación tardó demasiado. Inténtalo de nuevo.",
  };

  function show(text, variant = "info") {
    status.textContent = text;
    status.className = `kiosk-location-status kiosk-location-status--${variant}`;
  }

  function setBusy(busy) {
    if (button) button.disabled = busy;
  }

  function fail(key) {
    show(MESSAGES[key] ?? MESSAGES[2], "error");

    if (REQUIRE_LOCATION) {
      setBusy(false);
      return;
    }

    // Entra igual, pero deja leer el motivo antes
    setBusy(true);
    window.setTimeout(() => form.submit(), 2500);
  }

  // Muestra el estado del permiso desde que carga la página y lo actualiza si cambia
  if (navigator.permissions?.query) {
    navigator.permissions
      .query({ name: "geolocation" })
      .then((perm) => {
        const refresh = () => {
          if (perm.state === "denied") show(MESSAGES[1], "error");
          else if (perm.state === "granted") show("Ubicación permitida.", "success");
          else show("Al conectar, el navegador te pedirá permiso de ubicación.", "info");
        };
        refresh();
        perm.addEventListener("change", refresh);
      })
      .catch(() => {});
  }

  form.addEventListener("submit", (event) => {
    // Si ya hay coordenadas, el envío sigue normal
    if (latitude.value && longitude.value) return;

    event.preventDefault();

    if (!window.isSecureContext) return fail("insecure");
    if (!navigator.geolocation) return fail("unsupported");

    setBusy(true);
    show("Obteniendo la ubicación… si aparece un aviso del navegador, acéptalo.", "info");

    navigator.geolocation.getCurrentPosition(
      ({ coords }) => {
        latitude.value = coords.latitude;
        longitude.value = coords.longitude;
        show("Ubicación obtenida. Conectando…", "success");
        form.submit();
      },
      (error) => fail(error.code),
      { enableHighAccuracy: false, maximumAge: 300000, timeout: 20000 },
    );
  });
})();