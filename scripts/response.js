const RESPONSE_CONFIG = {
  DURATION_MS: 4200,
  INCOMPLETE_VALUE: "incomplete",
};

const STATE_CLASSES = ["state-success", "state-warn", "state-error"];

const responseIcon = document.getElementById("responseIcon");
const responseText = document.getElementById("responseText");
const responseMessage = responseText?.querySelector(".response_message");
const responseEmployee = responseText?.querySelector(".response_employee");
const responseClock = document.getElementById("clockTime");
const responseDate = document.getElementById("clockDate");
const responsePanel = document.querySelector(".panel");

const responseParts = [responseIcon, responseText]; // los dos bloques se tratan igual

let hideTimer = null;

function getState(ok, data) {
  if (!ok) return "error";
  const status = data?.attendance?.punctuality?.status;
  if (status === "late" || status === RESPONSE_CONFIG.INCOMPLETE_VALUE) return "warn";
  return "success";
}

function setState(el, state) {
  if (!el) return;
  el.classList.remove(...STATE_CLASSES);
  if (state) el.classList.add(`state-${state}`);
}

function hideResponse() {
  responseParts.forEach((el) => el?.classList.remove("show"));
  setState(responseClock, null);
  setState(responseDate, null);
  setState(responsePanel, null);
}

function showResponse({ ok, message, data }) {
  if (!responseIcon || !responseText) return;

  const state = getState(ok, data);

  responseMessage.textContent = message ?? "";
  responseEmployee.textContent = ok && data?.employee ? data.employee.full_name : "";

  responseParts.forEach((el) => {
    setState(el, state);
    el.classList.add("show");
  });
  setState(responseClock, state);
  setState(responseDate, state);
  setState(responsePanel, state);

  clearTimeout(hideTimer);
  hideTimer = setTimeout(hideResponse, RESPONSE_CONFIG.DURATION_MS);
}