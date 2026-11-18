(function () {
  const DEVICE_ID_KEY = "device_id";
  const LEGACY_DEVICE_ID_KEY = "kiosco.device_identifier";
  let memoryDeviceId = null;
  let locationPromise = null;

  function createId() {
    if (crypto.randomUUID) return crypto.randomUUID();
    return "xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx".replace(/[xy]/g, (c) => {
      const r = (Math.random() * 16) | 0;
      return (c === "x" ? r : (r & 0x3) | 0x8).toString(16);
    });
  }

  function getDeviceIdentifier() {
    if (memoryDeviceId) return memoryDeviceId;

    try {
      memoryDeviceId =
        localStorage.getItem(DEVICE_ID_KEY) ||
        localStorage.getItem(LEGACY_DEVICE_ID_KEY);
      if (!memoryDeviceId) {
        memoryDeviceId = createId();
      }
      localStorage.setItem(DEVICE_ID_KEY, memoryDeviceId);
    } catch {
      memoryDeviceId = createId();
    }

    return memoryDeviceId;
  }

  function getLocation() {
    if (!navigator.geolocation) return Promise.resolve({});
    if (locationPromise) return locationPromise;

    locationPromise = new Promise((resolve) => {
      try {
        navigator.geolocation.getCurrentPosition(
          ({ coords }) => resolve({
            latitude: coords.latitude,
            longitude: coords.longitude,
          }),
          () => resolve({}),
          { enableHighAccuracy: false, maximumAge: 300000, timeout: 10000 },
        );
      } catch {
        resolve({});
      }
    });

    return locationPromise;
  }

  window.getKioskAttendanceMetadata = async function () {
    return {
      device_identifier: getDeviceIdentifier(),
      ...(await getLocation()),
    };
  };
})();
