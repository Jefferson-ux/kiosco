(function () {
  const form = document.querySelector(".auth-form");
  if (!form) return;

  // true: sin ubicación no se entra (se puede reintentar).
  // false: se muestra el motivo y se entra igual, sin coordenadas.
  const REQUIRE_LOCATION = false;

  const latitude = document.getElementById("latitude");
  const longitude = document.getElementById("longitude");
  const deviceField = document.getElementById("device_identifier");
  const button = form.querySelector('[type="submit"]');

  // Identificador persistente de ESTE dispositivo (no del servidor).
  const DEVICE_ID_KEY = "kiosk_device_id";
  const DEVICE_ID_PATTERN = /^[A-Za-z0-9_-]{8,128}$/;

  function generateDeviceId() {
    if (window.crypto && typeof window.crypto.randomUUID === "function") {
      return window.crypto.randomUUID();
    }
    const bytes = new Uint8Array(16);
    if (window.crypto && typeof window.crypto.getRandomValues === "function") {
      window.crypto.getRandomValues(bytes);
    } else {
      for (let i = 0; i < bytes.length; i += 1) {
        bytes[i] = Math.floor(Math.random() * 256);
      }
    }
    return Array.from(bytes, (b) => b.toString(16).padStart(2, "0")).join("");
  }

  function getDeviceId() {
    try {
      let id = localStorage.getItem(DEVICE_ID_KEY);
      if (!id || !DEVICE_ID_PATTERN.test(id)) {
        id = generateDeviceId();
        localStorage.setItem(DEVICE_ID_KEY, id);
      }
      return id;
    } catch {
      return generateDeviceId();
    }
  }

  function syncDeviceId() {
    if (!deviceField) return;
    deviceField.value = getDeviceId();
  }

  syncDeviceId();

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
    // Se controla el envío para desactivar el botón antes de navegar.
    event.preventDefault();

    syncDeviceId();
    setBusy(true);

    // Si ya hay coordenadas, se envía de inmediato.
    if (latitude.value && longitude.value) {
      form.submit();
      return;
    }

    if (!window.isSecureContext) return fail("insecure");
    if (!navigator.geolocation) return fail("unsupported");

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