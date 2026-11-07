/* =========================================================
   RELOJ
   ========================================================= */
const TZ = "America/Lima";

// Pantalla grande (desktop): muestra segundos y fecha completa
const bigScreen = window.matchMedia("(min-width: 1280px)");

const MESES_CORTOS = [
  "Ene", "Feb", "Mar", "Abr", "May", "Jun",
  "Jul", "Ago", "Sep", "Oct", "Nov", "Dic",
];

const clockTime = document.getElementById("clockTime");
const clockDate = document.getElementById("clockDate");

const cap = (s) => s.charAt(0).toUpperCase() + s.slice(1);

function tick() {
  const now = new Date();
  const big = bigScreen.matches;

  /* ---------- Hora ---------- */
  const timeOptions = {
    timeZone: TZ,
    hour: "numeric",
    minute: "2-digit",
    hour12: true,
  };
  if (big) timeOptions.second = "2-digit"; // segundos solo en pantallas grandes

  clockTime.textContent = now
    .toLocaleTimeString("en-US", timeOptions)
    .replace(/\u202f/g, " ");

  /* ---------- Fecha ---------- */
  if (big) {
    // Larga: "Lunes, 14 de octubre de 2026"
    const largo = now.toLocaleDateString("es-PE", {
      timeZone: TZ,
      weekday: "long",
      day: "numeric",
      month: "long",
      year: "numeric",
    });
    clockDate.textContent = cap(largo);
  } else {
    // Corta: "Lunes, 14 Oct 2026"
    const p = new Intl.DateTimeFormat("es-PE", {
      timeZone: TZ,
      weekday: "long",
      day: "numeric",
      month: "numeric",
      year: "numeric",
    }).formatToParts(now);

    const get = (type) => p.find((x) => x.type === type).value;
    const mes = MESES_CORTOS[Number(get("month")) - 1];

    clockDate.textContent = `${cap(get("weekday"))}, ${get("day")} ${mes} ${get("year")}`;
  }
}

tick();
setInterval(tick, 1000);

// Al cambiar el tamaño de pantalla, actualiza al instante sin esperar al siguiente segundo
bigScreen.addEventListener("change", tick);