# Changelog — ReadySMS (ردی اس‌ام‌اس)

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to semantic versioning.

---

## [1.5] — 2026-11-05

- Added owner-controlled form colors and a live preview of all presets in the admin appearance screen.
- Fixed form scripts when more than one login form appears on a page and preserved AJAX error messages.
- Refreshed the RTL login and registration form presets and popup layout.
- Added the modern preset and custom SVG field icons.
- Applied the bundled YekanBakh variable font to the forms and WordPress admin UI.

## [1.4.0] — 2026-07-26

This is a major "premium/commercial" release: a full security hardening pass,
10 new optional features, an Elementor widget with 7 design presets, an
analytics dashboard, a redesigned/merged admin, WooCommerce smart login
replacement (including AJAX login forms), and a large cleanup that reduced the
plugin footprint from ~19 MB to ~424 KB.

### Security

- **Replaced insecure OTP generation** (`wp_rand()`) with cryptographically
  secure `random_int()` (with a safe fallback) — closes an OTP-prediction
  weakness.
- **OTP is now stored hashed** (`wp_hash_password()`) instead of in plain text,
  and verified with `wp_check_password()`.
- **Brute-force protection on verification**: max 5 wrong attempts per OTP, then
  the code is invalidated.
- **Rate limiting**: per-phone resend throttle (5/hour) and per-IP send throttle
  (15/hour) on OTP dispatch; per-IP throttle on password login.
- **Timing-safe comparison** (`hash_equals()`) for the admin test-OTP verify.
- **Open-redirect hardening**: all post-login redirect targets are validated to
  be same-host before use.
- **Fixed storable phone format bug**: ambiguous/international numbers could
  previously produce an empty/garbage transient key; now returns a canonical
  format or a clean failure.

### Added — Features module (`includes/features.php`)

- **Smart WooCommerce login replacement**: swaps WooCommerce's login/registration
  form with the ReadySMS form. Now intercepts **both** WooCommerce login
  templates — `myaccount/form-login.php` (My Account page) and
  `global/form-login.php` (`woocommerce_login_form()`, used by Woodmart/XTS and
  other themes for **AJAX / off-canvas** login panels). Honors the `redirect`
  argument passed by themes so users return to their origin after login.
- **Internal debug log**: opt-in logging of all plugin events/errors to
  `wp-content/uploads/readysms-debug.log`, with an admin log viewer and
  "clear log" action.
- **Force login for checkout**: guests hitting the WooCommerce checkout are
  redirected to login and returned to checkout after a successful login.
- **Legacy username/password login**: an optional login-only section for
  existing users alongside the OTP form (registration stays mobile-only).
- **Login popup (`#login-popup`)**: enable a site-wide login/registration modal
  for guests (except the account page). Any button/link with `href="#login-popup"`
  opens it. Includes a `window.readysmsOpenLogin()` JS API.
- **Auto-submit on phone completion**: in SMS-only mode the form auto-submits
  once the mobile number is fully entered (can be disabled).
- **Disable registration**: when on, only existing users can log in.
- **Automatic dummy email**: optionally generate an email from the mobile
  number for users without one (can be disabled to leave email empty).
- **Profile-completion popup**: prompts logged-in users who have no first/last
  name to complete their profile (AJAX save).
- **Default form theme selector**: choose the visual style of the
  `[readysms_login_form]` shortcode from 7 presets.

### Added — Elementor widget

- New **ReadySMS Login Form** widget (`includes/elementor/`) with **7 style
  presets** (Classic, Minimal, Card, Gradient, Glass, Dark, Split) and rich
  style controls: colors (with hover states), typography, spacing, borders,
  border-radius, box-shadow, and container width — all overridable per widget.
- Widget stylesheet (`assets/css/elementor-widget.css`) shared with the
  shortcode theme presets.

### Added — Analytics dashboard

- **Stat cards** for total SMS, IVR, messenger sends, failed sends,
  registrations, and logins (OTP / password / Google).
- **14-day send-volume bar chart** segmented by method (SMS / IVR / messenger).
  Pure CSS (no external chart library) with a graceful empty state.
- Daily-bucket tracking store (`readysms_track()`) retaining the last 30 days.

### Added — MsgWay / messaging

- **Messenger send method** (Gap, iGap, Eitaa, Bale, Rubika) via `provider`,
  plus **SMS operator selection** (Magfa 3000, Atieh 2000, Asiatech 9000,
  Armaghan 50004) per the official MsgWay docs.
- **Configurable OTP expiry** (60–3600s, default 300s).
- Centralized payload builder (`readysms_build_send_payload()`).

### Changed

- **`lineNumber` vs `provider` made mutually exclusive**: a dedicated sending
  number takes precedence over the chosen operator; the admin UI disables the
  operator dropdown and shows an explanatory notice when a line number is set.
- **MsgWay response handling**: added a shared, envelope-aware parser
  (`readysms_parse_msgway_response()`) used by **send test**, **template/get**,
  and **balance/get**. Fixes the "balance invalid/incomplete" error by locating
  the balance in `data` (and one level deeper) and surfacing MsgWay's real
  error messages instead of generic ones.
- **Admin menu merged** by function: Dashboard, SMS Settings, Login & Form
  (Google + appearance + redirects), Features, Tools. The API-test and
  per-section pages remain reachable via direct URL (hidden submenu).
- **Responsive admin dashboard**: stat grid, charts, form tables, and tab
  navigation now adapt to tablets and phones.
- **Options upgrader**: a `plugins_loaded` routine seeds any missing options on
  existing installs (no manual re-activation needed for new features).
- Replaced the bundled Yekan font with a system font stack to remove the font
  dependency.

### Fixed

- **`#login-popup` not opening**: the option didn't exist on pre-feature
  installs, and the JS used `Element.closest()` which throws on text/SVG nodes
  and bailed if the overlay wasn't present at ready-time. Rewrote with lazy
  overlay lookup, a node-safe `closest` helper, and delegated handlers.
- **Analytics charts appearing blank** on fresh installs: added an empty state
  and fixed an RTL bar-stacking bug (stable `direction: ltr` on bars,
  `min-height` on segments, render only non-zero segments).
- **WooCommerce AJAX login form not replaced** (Woodmart/XTS): see "Smart
  WooCommerce login replacement" above.

### Removed

- **Dead code and unused assets** (footprint reduced ~19 MB → ~424 KB):
  - Entire leftover copy of a different plugin: `pinova.php`, `src/`, `vendor/`
    (Composer deps), `utils/`, `templates/`.
  - Unused stylesheets (`admin.css`, `index.css(.map/.scss)`, `notyf.min.css`,
    `persian-datepicker.min.css`, `style.css(.map)`), unused scripts (`admin.js`,
    `alpine(.min).js`, `global.js`, `notyf.min.js`, `persian-date(-picker).min.js`,
    `pages/`, `woocommerce/`, `wordpress/` JS dirs), unused fonts and icon
    folders, `includes/styles.php`, and `.bak` backups.
- **No external runtime requests**: all assets are bundled locally; the only
  outbound calls are the essential MsgWay SMS and Google OAuth APIs (by design).

### Developer

- All PHP files lint clean (`php -l`); all JS passes `node --check`.

---

## [1.3.1] — prior release

- Base OTP login/registration via MsgWay SMS/IVR, Google login, admin settings,
  shortcode form, and redirect options.
