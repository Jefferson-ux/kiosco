# AGENTS.md

## What this repo is
- PHP + vanilla-JS attendance kiosk UI. It is **not** the attendance backend: every data operation is proxied to an external REST API via `callKioskApi()` in `backend/api.php`.
- API base URL comes from `.env` (`API_BASE_URL`, default `http://127.0.0.1:8000/api/v1`). `.env` is gitignored and denied by `.htaccess`; copy `.env.example`. The external API must be running for login/marking.

## Run / verify
- Runtime is Laragon/Apache (`.htaccess` uses Apache `Header` + `AddType`). PHP 8+ required (`str_starts_with`, `random_bytes`).
- **No** package manager, composer/package.json, build step, linter, tests, or CI. Verify manually: start the external API, open `/index.php`, connect with the 8-digit PIN generated in the panel, then exercise face/manual/QR flows.
- The app must be served at the domain root, not a subdirectory: JS/CSS/PWA reference absolute paths (`/backend/...`, `/scripts/...`, `/sw.js`, `/manifest.json`, `/index.php`).

## Architecture / data flow
- Browser (`scripts/*.js`) → same-origin PHP endpoints in `backend/` (PHP session auth) → external API with `Authorization: Bearer <kiosk token>`.
- External endpoints used: `POST /kiosk/pair` (`login.php`, exchanges the PIN for a token), `POST /kiosk/disconnect` (`logout.php`), `GET /kiosk/info` (`kiosk_status.php`), `POST /attendance/mark` (manual + QR), `POST /attendance/mark-by-face` (`mark_face.php`).
- API `401`/`409` means the kiosk was revoked: PHP clears the session and clients redirect to `/index.php`.
- `backend/session.php` configures the session cookie (httponly, `SameSite=Strict`, `secure` only on HTTPS) and sets `Content-Security-Policy-Report-Only`. `backend/auth.php` guards kiosk pages and requires a `kiosk_`-prefixed token plus a `device_identifier`.
- Device id is generated client-side and kept in `localStorage` (`kiosk_device_id`, sent as `device_identifier` on login). Server-side `.kiosk-data/` persistence was removed; that directory and its `.gitignore` entry are leftovers.
- Pages: `kiosco/kiosco.php` (face), `kiosco/code.php` (manual), `kiosco/code-qr.php` (QR). All include `components/buttons.php` (nav; set `$active`) and `components/response.php`, and load `scripts/response.js` (global `showResponse`/`hideResponse`) plus `scripts/clock.js`.
- `kiosco/components/exit-button.php` exists but is not included by any page (logout backend still exists).

## Quirks that will bite
- `scripts/face.js` loads face-api.js and model weights from public CDNs at runtime → requires internet. The submitted descriptor must be exactly 128 floats and is produced with SsdMobilenetv1 + landmarks + recognition to match enrollment; TinyFaceDetector is only for the fast detection loop. Changing the descriptor detector breaks matching.
- `scripts/qr.js` prefers native `BarcodeDetector`, falling back to the bundled `scripts/vendor/jsQR.js`. Do not edit vendor files.
- Frontend generates a UUID `request_id` and the backend forwards it for duplicate prevention. Keep it when adding/altering mark calls.
- UI strings are Spanish (es-PE); clock timezone is hardcoded `America/Lima` in `scripts/clock.js`. Preserve both. Files are UTF-8.
- Geocamera/geolocation need a secure context. Login location is optional (`REQUIRE_LOCATION = false`), so the kiosk still connects without coordinates.
- PWA is intentionally a no-op: `sw.js` imports `scripts/pwa/sw-core.js`, which only does `skipWaiting`/`clients.claim` with an empty `fetch` handler (no caching/offline). Don't assume offline support.
- Some assets are cache-busted with `?v=filemtime(...)` (e.g. `face.js`, `camera.css`, `kiosk-login.js`); follow that pattern for edited files that use it.
