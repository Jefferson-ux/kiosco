const CONFIG = {
  API_URL: "../backend/mark_face.php",
  FRAMES_TO_RECOGNIZE: 5,
  DESCRIPTOR_FRAMES_TO_CONFIRM: 3,
  DESCRIPTOR_MAX_ATTEMPTS: 18,
  DETECTION_INTERVAL: 100,
  FACEAPI_SCRIPT:
    "https://cdn.jsdelivr.net/npm/face-api.js@0.22.2/dist/face-api.min.js",
  MODEL_URL:
    "https://cdn.jsdelivr.net/gh/justadudewhohacks/face-api.js@master/weights",
  TEXTS: {
    start: "Presiona para iniciar",
    cancel: "Cancelar",
    finish: "Finalizar",
    preparing: "Preparando cámara…",
    loadingModels: "Cargando reconocimiento facial…",
    searching: "Buscando rostro…",
    confirming: "Confirmando rostro",
    sending: "Identificando…",
    noCamera: "No se pudo acceder a la cámara. Revisa los permisos del navegador.",
    noModels: "No se pudo cargar el modelo facial",
    noDescriptor: "No se pudo analizar el rostro. Inténtalo de nuevo.",
    networkError: "No se pudo conectar con el servidor. Inténtalo de nuevo.",
    internalError: "Error interno de la página. Revisa la consola (F12).",
    genericError: (status) => `Error ${status}: no se pudo registrar la marcación.`,
  },
};

/* ---------- ELEMENTOS ---------- */
const startBtn = document.getElementById("startBtn");
const camPlaceholder = document.getElementById("camPlaceholder");
const video = document.getElementById("video");
const overlay = document.getElementById("overlay");
const camStatus = document.getElementById("camStatus");
const camDot = document.getElementById("camDot");
const camStatusText = document.getElementById("camStatusText");
const flash = document.getElementById("flash");
const employeeCodeValue = document.getElementById("employeeCodeValue");
const employeeCodeResult = document.getElementById("employeeCodeResult");

let stream = null;
let modelsReady = false;
let detecting = false;
let confirmedFrames = 0;
let detectionTimer = null;

/* ---------- UTILIDADES ---------- */
function uuid() {
  if (crypto.randomUUID) return crypto.randomUUID();
  return "xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx".replace(/[xy]/g, (c) => {
    const r = (Math.random() * 16) | 0;
    return (c === "x" ? r : (r & 0x3) | 0x8).toString(16);
  });
}

function loadScript(src) {
  return new Promise((resolve, reject) => {
    if (document.querySelector(`script[src="${src}"]`)) return resolve();
    const s = document.createElement("script");
    s.src = src;
    s.onload = resolve;
    s.onerror = reject;
    document.head.appendChild(s);
  });
}

async function ensureModels() {
  if (modelsReady) return;
  await loadScript(CONFIG.FACEAPI_SCRIPT);
  await Promise.all([
    faceapi.nets.tinyFaceDetector.loadFromUri(CONFIG.MODEL_URL),  // para el bucle (rápido)
    faceapi.nets.ssdMobilenetv1.loadFromUri(CONFIG.MODEL_URL),    // para el descriptor (igual que enroll)
    faceapi.nets.faceLandmark68Net.loadFromUri(CONFIG.MODEL_URL),
    faceapi.nets.faceRecognitionNet.loadFromUri(CONFIG.MODEL_URL),
  ]);
  modelsReady = true;
}

/* ---------- FLUJO PRINCIPAL ---------- */
startBtn.onclick = startSession;

async function startSession() {
  hideResponse();
  employeeCodeResult.classList.remove("show");
  employeeCodeValue.textContent = "";
  startBtn.disabled = true;
  startBtn.textContent = CONFIG.TEXTS.preparing;

  try {
    stream = await navigator.mediaDevices.getUserMedia({
      video: { facingMode: "user", width: { ideal: 640 }, height: { ideal: 480 } },
      audio: false,
    });
    video.srcObject = stream;
    await video.play();
  } catch (err) {
    console.error(err);
    stopCamera();
    startBtn.disabled = false;
    startBtn.textContent = CONFIG.TEXTS.start;
    alert(CONFIG.TEXTS.noCamera);
    return;
  }

  camPlaceholder.style.display = "none";
  video.style.display = "block";
  overlay.style.display = "block";
  camStatus.classList.add("show");
  camDot.className = "dot searching";
  camStatusText.textContent = CONFIG.TEXTS.loadingModels;

  try {
    await ensureModels();
  } catch (err) {
    console.error(err);
    camStatusText.textContent = CONFIG.TEXTS.noModels;
    stopCamera();
    startBtn.disabled = false;
    startBtn.textContent = CONFIG.TEXTS.start;
    return;
  }

  camStatusText.textContent = CONFIG.TEXTS.searching;
  startBtn.textContent = CONFIG.TEXTS.cancel;
  startBtn.disabled = false;
  startBtn.onclick = cancelSession;

  confirmedFrames = 0;
  detecting = true;
  runDetectionLoop();
}

function cancelSession() {
  stopCamera();
  resetButton();
}

function resetButton() {
  startBtn.disabled = false;
  startBtn.textContent = CONFIG.TEXTS.start;
  startBtn.onclick = startSession;
}

function findEmployeeCode(value) {
  if (!value || typeof value !== "object") return null;

  if ("employee_code" in value) {
    const code = value.employee_code;
    if (
      (typeof code === "string" && code.trim()) ||
      typeof code === "number"
    ) {
      return String(code);
    }
  }

  for (const nestedValue of Object.values(value)) {
    const code = findEmployeeCode(nestedValue);
    if (code !== null) return code;
  }

  return null;
}

function stopCamera() {
  detecting = false;
  clearTimeout(detectionTimer);
  if (stream) {
    stream.getTracks().forEach((t) => t.stop());
    stream = null;
  }
  video.srcObject = null;
  video.style.display = "none";
  overlay.style.display = "none";
  camPlaceholder.style.display = "flex";
  camStatus.classList.remove("show");
}

async function runDetectionLoop() {
  if (!detecting) return;

  let detection;
  try {
    const options = new faceapi.TinyFaceDetectorOptions({ inputSize: 224, scoreThreshold: 0.5 });
    detection = await faceapi.detectSingleFace(video, options);
  } catch (err) {
    if (!detecting) return;
    console.error(err);
    showResponse({ ok: false, message: CONFIG.TEXTS.internalError });
    stopCamera();
    resetButton();
    return;
  }
  if (!detecting) return; // se canceló mientras detectaba

  const ctx = overlay.getContext("2d");
  overlay.width = video.clientWidth;
  overlay.height = video.clientHeight;
  ctx.clearRect(0, 0, overlay.width, overlay.height);

  if (detection) {
    confirmedFrames++;
    camDot.className = "dot found";
    camStatusText.textContent = `Rostro detectado (${confirmedFrames}/${CONFIG.FRAMES_TO_RECOGNIZE})`;

    const scale = {
      x: overlay.width / video.videoWidth,
      y: overlay.height / video.videoHeight,
    };
    const b = detection.box;
    ctx.strokeStyle = "#2fce8f";
    ctx.lineWidth = 2;
    ctx.strokeRect(
      overlay.width - (b.x + b.width) * scale.x, // espejado
      b.y * scale.y,
      b.width * scale.x,
      b.height * scale.y,
    );

    if (confirmedFrames >= CONFIG.FRAMES_TO_RECOGNIZE) {
      detecting = false;
      await identifyAndMark();
      return;
    }
  } else {
    confirmedFrames = 0;
    camDot.className = "dot searching";
    camStatusText.textContent = CONFIG.TEXTS.searching;
  }

  detectionTimer = setTimeout(runDetectionLoop, CONFIG.DETECTION_INTERVAL);
}

/* ---------- DESCRIPTOR + ENVÍO ---------- */
async function identifyAndMark() {
  camStatusText.textContent = CONFIG.TEXTS.confirming;
  startBtn.disabled = true;

  try {
    // Mismo detector que usa enroll_test.html, para que los descriptores sean comparables
    let confirmedDetections = 0;
    let descriptor = null;

    for (let attempt = 0; attempt < CONFIG.DESCRIPTOR_MAX_ATTEMPTS; attempt++) {
      const det = await faceapi
        .detectSingleFace(video, new faceapi.SsdMobilenetv1Options({ minConfidence: 0.5 }))
        .withFaceLandmarks()
        .withFaceDescriptor();

      if (det) {
        confirmedDetections++;
        descriptor = Array.from(det.descriptor);
      } else {
        confirmedDetections = 0;
        descriptor = null;
      }

      camStatusText.textContent =
        `${CONFIG.TEXTS.confirming} (${confirmedDetections}/${CONFIG.DESCRIPTOR_FRAMES_TO_CONFIRM})`;

      if (confirmedDetections >= CONFIG.DESCRIPTOR_FRAMES_TO_CONFIRM) break;
      if (attempt + 1 < CONFIG.DESCRIPTOR_MAX_ATTEMPTS) {
        await new Promise((resolve) => setTimeout(resolve, CONFIG.DETECTION_INTERVAL));
      }
    }

    if (!descriptor || confirmedDetections < CONFIG.DESCRIPTOR_FRAMES_TO_CONFIRM) {
      camStatus.classList.remove("show");
      showResponse({ ok: false, message: CONFIG.TEXTS.noDescriptor });
      return;
    }

    flash?.classList.add("fire");
    setTimeout(() => flash?.classList.remove("fire"), 350);
    camStatusText.textContent = CONFIG.TEXTS.sending;

    const { res, body } = await markByFace(descriptor);
    if (body?.session_revoked) {
      window.location.replace("/index.php");
      return;
    }
    const employeeCode = findEmployeeCode(body);
    if (employeeCode !== null) {
      employeeCodeValue.textContent = employeeCode;
      employeeCodeResult.classList.add("show");
    }

    if (res.ok && body?.success) {
      camStatus.classList.remove("show");
      showResponse({ ok: true, message: body.message, data: body.data });
    } else {
      camStatus.classList.remove("show");
      showResponse({
        ok: false,
        message: body?.message ?? CONFIG.TEXTS.genericError(res.status),
      });
    }
  } catch (err) {
    console.error(err);
    camStatus.classList.remove("show");
    showResponse({
      ok: false,
      message: err.message === "NETWORK" ? CONFIG.TEXTS.networkError : CONFIG.TEXTS.internalError,
    });
  } finally {
    startBtn.disabled = false;
    startBtn.textContent = CONFIG.TEXTS.finish;
    startBtn.onclick = cancelSession;
  }
}

async function markByFace(descriptor) {
  let res;
  try {
    res = await fetch(CONFIG.API_URL, {
      method: "POST",
      headers: { "Content-Type": "application/json", Accept: "application/json" },
      body: JSON.stringify({
        face_descriptor: descriptor,
        request_id: uuid(), // uno nuevo por cada captura
      }),
    });
  } catch {
    throw new Error("NETWORK");
  }

  let body = null;
  try {
    body = await res.json();
  } catch {
    /* respuesta sin JSON */
  }
  return { res, body };
}

document.addEventListener("visibilitychange", () => {
  if (document.hidden && stream) cancelSession();
});