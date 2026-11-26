# Penalis Event (WordPress Plugin)

Offline community event registration, instant QR digital tickets, and venue QR check-in console for **Penalis** (`penalis.com/event/...`).

## Features (MVP)

- **Public event routes inside the active WordPress theme (`get_header()` / `get_footer()`):**
  - `/event/` — Active & past event directory
  - `/event/<series-slug>/` — Series overview and editions
  - `/event/<series-slug>/<edition-slug>/` — Event details, live quota bar, optional QRIS donation modal, and zero-friction registration form (no account, no login, no OTP)
  - `/event/t/<token>/` — Instant digital QR ticket with Canvas 2D PNG download and share/copy link (bearer credential, stored as SHA-256 hash only, never exposes phone/email/notes)
  - `/event/check-in/` — Staff-only (`edit_others_posts`) browser camera QR check-in scanner with manual token fallback and session history
- **WP Admin console (`Penalis Event`):**
  - Manage **Seri Event** and **Fragmen** (editions)
  - Live capacity & check-in stats, quick status transitions (`upcoming`, `open`, `closed`, `finished`, `cancelled`)
  - Participant search/filter, manual check-in (lost ticket fallback), registration cancellation (atomically releases capacity), and formula-safe UTF-8 CSV export
  - **Pengaturan**: QRIS Media Library image picker, donation copy/toggle, privacy policy URL, default attendance categories, and opt-in uninstall cleanup
- **Concurrency & cache safety:**
  - Three custom InnoDB tables (`{prefix}penalis_event_series`, `{prefix}penalis_event_editions`, `{prefix}penalis_event_registrations`)
  - Per-edition MySQL `GET_LOCK` + transaction `SELECT ... FOR UPDATE` preventing last-seat overbooking and duplicate active phone registrations
  - Single conditional `UPDATE ... WHERE checked_in_at IS NULL` preventing double check-ins
  - `DONOTCACHEPAGE` + `Cache-Control: no-store, private` headers on dynamic routes and REST endpoints

## Local Development

```bash
npm install
npm run check         # TypeScript check + Vite production build (build/manifest.json)
php tests/run-tests.php
```
