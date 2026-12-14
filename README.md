# DAS Healthcare — Doctor Appointment System

A bilingual (English / Myanmar) healthcare platform for discovering hospitals and specialist doctors, booking appointments with real-time token numbers, submitting geolocation-assisted emergency requests, chatting live, and managing clinical operations across role-based dashboards.

Built with **PHP 8.2** as a **Modular Monolith** following **Domain-Driven Design (DDD)** and **Hexagonal (Ports & Adapters)** architecture, with an isolated `public/` webroot served at `/DAS/`.

---

## Architecture & Tech Stack

| Layer | Local Development (`docker-compose.yml`) | Production Cloud (`Railway`) |
| :--- | :--- | :--- |
| **Runtime & Web** | PHP 8.2 + Apache 2.4 (`mpm_prefork`, `mod_rewrite`) | Railway Docker container (`docker/entrypoint.sh` dynamic `$PORT`) |
| **Architecture** | 7 Bounded Contexts + `Shared` Kernel under `src/` | Enforced by `ArchitectureTest` & `deptrac.yaml` |
| **Primary Database** | MySQL 8.4 (`project` + `chat_db`) via PDO | **Aiven Managed MySQL 8** (single InnoDB DB + TLS) |
| **OTP Store** | Redis 7 (`das-redis`) via zero-dep RESP2 `RedisClient` | **Redis Cloud** (`redis://` / `rediss://` TLS + ACL) |
| **Media Storage** | Local `public/uploads/` volume (`das_uploads`) | **Cloudinary** (`das/doctors`, `das/hospitals`, `das/users`) |
| **Transactional Email** | PHPMailer SMTP (`PhpMailerMailer`) | **Brevo v3 REST API** over HTTPS `443` (`BrevoApiMailer`) |
| **Frontend** | Bootstrap 5, `das-design-system.css`, jQuery, `das-ui.js` (EN/MY i18n) | Same assets served from `/DAS/assets/*` |

---

## Bounded Contexts (`src/`)

- **`Identity`** — Patient registration, multi-role login (`user`, `doctor`, `hospital`, `system`), Redis-backed SHA-256 OTP flows (registration, resend, forgot/reset password, verified-email-only profile editing), profile avatar upload, admin creation. Owns `users` and `admins`.
- **`Directory`** — Hospital & doctor catalogs, search/filtering, weekly `doctor_hospital` availability schedules, doctor/hospital profile photo uploads. Owns `hospitals`, `doctors`, and `doctor_hospital`.
- **`Appointment`** — Doctor & hospital appointment booking, real-time token calculation, rescheduling, cancellation, doctor consultation completion (`booking` -> `patients` history), and cross-module email sync on `UserEmailChangedEvent`. Owns `booking` and `patients`.
- **`Emergency`** — Emergency intake form with browser geolocation and hospital emergency capability checks. Owns `emergency_requests`.
- **`Chat`** — Live community/support chat widget and message feed. Owns `messages`.
- **`Notification`** — Domain event listeners (`OtpIssuedEvent`, `PatientRegisteredEvent`, `AppointmentBookedEvent`) rendering HTML email templates via Brevo REST API or SMTP.
- **`Backoffice`** — Landing page (`/DAS/Home`), Hospital Admin dashboard, System Admin console, and `/DAS/health` readiness endpoint (orchestrates modules strictly via `QueryBus` and `CommandBus`, with no `Domain` layer).
- **`Shared`** — DI `Container`, `Router`, in-memory `CommandBus`/`QueryBus`/`EventBus`, `PdoConnectionFactory`, `RedisClient`, `CloudinaryClient`, `SessionAuthContext`, and `MediaUrl`.

---

## Quick Start (Local Docker Compose)

1. Copy `.env.example` to `.env` (optional: add local `SMTP_USER` / `SMTP_PASS` if testing SMTP emails):
   ```powershell
   Copy-Item .env.example .env
   ```
2. Start MySQL 8.4, Redis 7, and the PHP/Apache web container:
   ```powershell
   docker compose up -d
   ```
3. Open `http://localhost:8080/DAS/Home` (root `/` redirects automatically to `/DAS/Home`).
4. Check container & dependency health:
   ```powershell
   curl.exe http://localhost:8080/DAS/health?check=deps
   ```

---

## Automated Verification

Run the syntax linter, Hexagonal/DDD boundary verifier, and all 8 module test suites inside `das-web`:

```powershell
docker exec das-web php tests/run.php
```

This verifies:
- `php -l` syntax across all PHP files in `src/`, `public/`, `scripts/`, and `tests/`
- `Tests\Architecture\ArchitectureTest` across all PSR-4 classes (layer inward dependencies, module isolation, and strict SQL table ownership)
- Module test suites: `AppointmentModuleTest`, `BackofficeModuleTest`, `ChatModuleTest`, `DirectoryModuleTest`, `EmergencyModuleTest`, `IdentityModuleTest`, `NotificationModuleTest`, and `SharedInfrastructureTest`

---

## Cloud Production Deployment (Railway)

1. **Seed Aiven MySQL & Cloudinary (one-time, idempotent):**
   Configure an untracked `.env.production` (see `.env.example` for required keys), preview with `--dry-run`, then execute:
   ```powershell
   php scripts/seed-production.php --from-sql --dry-run --env-file=.env.production
   php scripts/seed-production.php --from-sql --env-file=.env.production
   ```
   *(Applies `database/production_schema.sql`, uploads hospital/doctor images to Cloudinary `das/hospitals` & `das/doctors`, and seeds `hospitals`, `admins`, `doctors`, and `doctor_hospital` while leaving patient/transactional tables empty.)*
2. **Configure Railway Variables:** Set `DATABASE_URL`, `REDIS_URL`, `CLOUDINARY_CLOUD_NAME`, `CLOUDINARY_API_KEY`, `CLOUDINARY_API_SECRET`, `CLOUDINARY_FOLDER=das`, `BREVO_API_KEY`, `BREVO_SENDER_EMAIL`, and `BREVO_SENDER_NAME` (omit `CHAT_DB_NAME` for single-database mode).
3. **Deploy:** Railway builds `Dockerfile` via `railway.toml` and monitors `/DAS/health`.

---

## Documentation Index

- [PROJECT.md](./PROJECT.md) — Detailed system specification, routes, database schema, Redis OTP keys, and deployment guide
- [Folder-Structure.md](./Folder-Structure.md) — Workspace layout, module anatomy, and enforced architectural rules
- [admin-lists.md](./admin-lists.md) — Seeded System Admin reference accounts
- [hospital-lists.md](./hospital-lists.md) — Seeded Hospitals & Hospital Admin reference accounts (`32` hospitals)
- [doctor-list.md](./doctor-list.md) — Seeded Doctors reference catalog (`71` doctors)
- [users-lists.md](./users-lists.md) — Local Docker patient test accounts & production clean-launch notes
