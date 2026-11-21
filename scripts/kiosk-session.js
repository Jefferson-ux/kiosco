(function () {
  async function checkStatus() {
    try {
      const response = await fetch("/backend/kiosk_status.php", {
        headers: { Accept: "application/json" },
        cache: "no-store",
      });

      if (response.status === 401 || response.status === 409) {
        window.location.replace("/index.php");
      }
    } catch {
      // Network failures do not revoke the local session.
    }
  }

  window.addEventListener("load", () => {
    checkStatus();
    window.setInterval(checkStatus, 60000);
  });
})();
