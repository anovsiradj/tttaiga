# Redirect Implementation (tttaiga) — idempotent + consistent return-URL

## SSoT (dua sisi, format URL identik: `login.php?redirect=<return-uri>`)
- PHP: `app/init.php` — `tttaiga_login_url(?returnUri)`, `tttaiga_referer_return_uri()`, `tttaiga_json_unauthorized()`
- JS: `assets/auth-redirect.js` — `tttaigaCurrentReturnUrl()`, `tttaigaLoginUrl(returnUrl?)`, `tttaigaAuthRedirect(returnUrl?)`

## IDEMPOTENT RULE (kedua sisi)
- basename(path) === 'login.php' → `login.php` polos (tanpa param, anti-loop)
- JS: `tttaigaAuthRedirect()` no-op kalau sudah di login.php
- login.php: param redirect yg kosong/targetnya login.php → fallback `proyeks.php`
- BOUNCE-OUT login.php: kalau `tttaiga_is_authenticated()` → `header('Location: ' . $redirect)` (mis. login berhasil di tab lain; tab yang masih buka login.php tinggal refresh → balik ke laman asal, tak render form lagi)
- Return-URI format: PHP `REQUEST_URI`/Referer path+query (no hash); JS `pathname+search+hash`

## SERVER-SIDE (page load)
- `app/init.php` auto `tttaiga_require_auth()` untuk semua page kecuali `login.php`+`api.php` (CLI skip)
- 302 `Location: tttaiga_login_url()` = REQUEST_URI lengkap (path+querystring)

## api.php (401 XHR) — PAKAI REFERER
- `tttaiga_json_unauthorized(tttaiga_referer_return_uri())` — Referer path+query jadi return-URI (XHR tak punya REQUEST_URI halaman)
- Body: `{error, redirect}` + Location header sama
- WHY_NOT: `http_response_code(401)` SETELAH `header('Location:')` → SAPI Apache paksa 302 → XHR follow ke HTML login (flow rusak). WAJIB Location dulu, baru http_response_code.
- XHR tidak follow Location non-3xx → JS yang navigasi (aman)
- Upstream Taiga 401 (line ~198): clear session, forward status TANPA Location → JS fallback client-side

## CLIENT-SIDE (semua lewat SSoT `tttaigaAuthRedirect()`)
- `assets/auth-redirect.js`: global ajaxError — 401 && url contains `api.php` && not login.php → pakai `Location` header dari XHR (SSoT server/Referer), fallback `tttaigaAuthRedirect()` (client current URL); bind `#logoutBtn` → POST logout → always `tttaigaAuthRedirect()` (bawa current URL)
- `assets/app.js`: HANYA session globals + sanitizer (auth-clear duplikat DIHAPUS)
- `assets/taiga-core.js`: `_clearAuth()`/`_handleError()` (401/403) → delegasi `tttaigaAuthRedirect()`; binding duplikat dihapus
- Inline guard detail/form pages (index/epik/usor/task/isu/proyek/sprint): `if (!token) tttaigaAuthRedirect()`
- `assets/app-*.js` guard line 3 (epiks/usors/isus/tasks/proyeks/sprints/sprint-planning): `tttaigaAuthRedirect()`
- Login sukses: `window.location.href = redirectUrl` (redirectUrl dari `$_GET['redirect']`)

## INCLUDE ORDER (auth-redirect.js HARUS sebelum pemakainya)
- login.php: auth-redirect.js → app.js
- list pages: taiga.js → taiga-core.js → auth-redirect.js → app-*.js
- detail pages: taiga.js → auth-redirect.js → inline script
- index.php: jquery → auth-redirect.js → inline (tidak punya asset lain)

## CONSISTENCY: return-URI sama di semua jalur
- server guard: REQUEST_URI | api.php 401: Referer path+query | XHR fallback/logout/guard JS: current pathname+search+hash

## Tests
- Unit `tests/Unit/AuthRedirectTest.php`: login_url encode + idempotent + referer extract (require init.php di CLI; `ini_set('session.save_path', sys_get_temp_dir())` dulu)
- Integration: page 302 exact `login.php?redirect=<urlencoded>`; api.php 401 + Location plain (no referer); api.php 401 + Location dari Referer
- Verified live (chrome-devtools): server guard w/ query, login→back, XHR 401→login?redirect=..., logout→login?redirect=..., `?redirect=login.php`→no loop→proyeks.php
- 2-tab scenario: tab A+B di login.php (redirect=laman asal masing-masing), login di tab A → tasks; refresh tab B → bounce ke usors.php?q=abc (return-URL per tab dipertahankan); login.php tanpa param + authenticated → proyeks.php