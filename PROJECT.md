# Doctor Appointment System (DAS) — Project Specification

DAS Healthcare is a full-stack PHP 8.2 healthcare appointment and hospital management platform served under the `/DAS/` URL prefix. Originally built as a third-year web project, the codebase has been fully refactored into a **Modular Monolith** using **Domain-Driven Design (DDD)** and **Hexagonal (Ports & Adapters)** architecture, hardened for cloud production on **Railway**, **Aiven Managed MySQL**, **Redis Cloud**, **Cloudinary**, and **Brevo**.

---

## Tech Stack

| Component | Technology |
| :--- | :--- |
| **Language & Runtime** | PHP `8.2` (`declare(strict_types=1)`, PSR-4 autoloading via Composer) |
| **Web Server** | Apache `2.4` (`mpm_prefork`, `mod_rewrite`, isolated `/var/www/das/public` webroot, dynamic `$PORT`) |
| **Database** | MySQL `8.4` locally / **Aiven Managed MySQL 8** in production (`PDO`, `InnoDB`, `utf8mb4_unicode_ci`, TLS) |
| **OTP & Rate-Limit Store** | Redis `7` locally / **Redis Cloud** in production (zero-dependency RESP2 `RedisClient` supporting TCP, `rediss://` TLS + SNI, and Redis 6+ ACL `AUTH`) |
| **Image Storage** | **Cloudinary** signed HTTPS REST uploader (`das/doctors`, `das/hospitals`, `das/users`) with automatic fallback to local `public/uploads/` |
| **Email Delivery** | **Brevo Transactional Email REST API** (`POST https://api.brevo.com/v3/smtp/email` over port `443`) with automatic fallback to **PHPMailer `^6.9`** SMTP locally |
| **Frontend** | Server-rendered PHP views, Bootstrap 5, custom design system (`das-design-system.css`), jQuery (`jquery.min.js`), Notiflix, bilingual English/Myanmar i18n (`das-ui.js`) |
| **Hosting & CI Checks** | Docker Compose (`docker-compose.yml`), Railway (`Dockerfile` + `railway.toml`), custom `tests/run.php` + `deptrac.yaml` |

---

## Bounded Contexts & Table Ownership

Each module lives under `src/<Module>/` and communicates across boundaries exclusively through `CommandBusInterface`, `QueryBusInterface`, and `EventBusInterface`. Direct cross-module repository or SQL access is prohibited and verified by `Tests\Architecture\ArchitectureTest`.

| Module | Owned MySQL Tables / Stores | Responsibilities |
| :--- | :--- | :--- |
| **`Identity`** | `users`, `admins` + Redis `das:otp:*` | Patient registration, multi-role authentication, Redis OTP issuance/verification, password reset, verified-email-only profile updates, user avatar uploads, admin creation |
| **`Directory`** | `hospitals`, `doctors`, `doctor_hospital` | Hospital & doctor catalogs, search & specialty/gender/location filters, doctor weekly availability slots, doctor & hospital profile photo uploads |
| **`Appointment`** | `booking`, `patients` | Booking by doctor or hospital, per-slot token generation, reschedule & cancel flows, doctor appointment completion (`booking` -> `patients`), email cascading on `UserEmailChangedEvent` |
| **`Emergency`** | `emergency_requests` | Emergency assistance intake (symptoms, township/street, GPS coordinates) routed to emergency-enabled hospitals |
| **`Chat`** | `messages` | Real-time polling chat box for community/patient support (uses unified single DB in production or `chat_db` locally) |
| **`Notification`** | *(Stateless)* | Subscribes to `OtpIssuedEvent`, `PatientRegisteredEvent`, and `AppointmentBookedEvent`; renders HTML templates and dispatches via Brevo API or SMTP |
| **`Backoffice`** | *(None — orchestrator only)* | Home page (`/DAS/Home`), Hospital Admin dashboard, System Admin console, and `/DAS/health` liveness/dependency probe |
| **`Shared`** | *(Infrastructure kernel)* | DI `Container`, `Router`, in-memory buses, `PdoConnectionFactory`, `RedisClient`, `CloudinaryClient`, `SessionAuthContext`, `MediaUrl`, and `404.php` |

---

## Core Features & Security Workflows

1. **Redis-Backed OTP Verification (`RedisOtpStore`):**
   - All 4 OTP workflows (**patient registration**, **OTP resend**, **forgot/reset password**, and **profile email change**) store SHA-256 hashes in Redis (`das:otp:*`) rather than MySQL or PHP sessions.
   - Enforces strict TTL expiration (`300s`–`600s`) and automatic deletion after **5 failed attempts** to prevent brute-force guessing.
2. **Verified-Email-Only Profile Editing:**
   - Changing a patient's email on `/DAS/profile` requires requesting an inline OTP to the new address (`/DAS/api/profile/send-email-otp`) and verifying it (`/DAS/api/profile/verify-email-otp`) before `UpdateProfileHandler` accepts the change.
   - Once updated, `UserEmailChangedEvent` automatically updates matching `booking.useremail` and `patients.useremail` records.
3. **Hybrid Cloud/Local Media Resolution (`MediaUrl`):**
   - When `CLOUDINARY_*` credentials are configured, uploads go directly to `das/doctors`, `das/hospitals`, and `das/users` on Cloudinary and store full `https://res.cloudinary.com/...` URLs.
   - `MediaUrl::resolve()` transparently renders both Cloudinary HTTPS URLs and local `/DAS/uploads/*` filenames across all controllers, PHP views, and AJAX upload previews.
4. **Proxy-Aware Session Hardening (`SessionAuthContext`):**
   - Detects HTTPS behind Railway's reverse proxy (`HTTP_X_FORWARDED_PROTO=https`) and configures session cookies with `HttpOnly`, `SameSite=Lax`, and conditional `Secure`.

---

## HTTP Routes Reference

All HTTP traffic enters `public/index.php` via `public/.htaccess` (`RewriteBase /DAS/`) and is dispatched by `App\Shared\Infrastructure\Http\Router`.

### Public, Backoffice & Health
| Path | Handler | Purpose |
| :--- | :--- | :--- |
| `/`, `/DAS`, `/DAS/` | Redirect | Redirects to `/DAS/Home` |
| `/DAS/Home`, `/DAS/home` | `HomePageController` | Landing page with featured hospitals, doctors, and live counts |
| `/DAS/adminDashboard-system` | `SystemSelectionPageController` | System Admin portal launcher |
| `/DAS/admin-console` | `AdminDashboardController` | System Admin management console |
| `/DAS/adminDashboard-hospital` | `HospitalDashboardController` | Hospital Admin overview dashboard |
| `/DAS/health`, `/health` | `HealthCheckController` | Shallow `200` liveness JSON; `?check=deps` verifies MySQL, `messages`, and Redis |

### Identity & Profile
| Path | Handler | Purpose |
| :--- | :--- | :--- |
| `/DAS/login` | `StaticIdentityPageController::signIn` | Unified Sign-In / Sign-Up page |
| `/DAS/verify` | `StaticIdentityPageController::verify` | Registration & password-reset OTP verification page |
| `/DAS/forget-password` | `StaticIdentityPageController::forgetPassword` | Password reset request page |
| `/DAS/reset-password` | `StaticIdentityPageController::resetPassword` | New password submission page (guarded by Redis verified token) |
| `/DAS/profile` | `ProfilePageController` | Patient profile page & verified email-change modal |
| `/DAS/add_admin` | `StaticIdentityPageController::addAdmin` | System Admin form to create admin accounts |
| `/DAS/api/auth/register` | `RegisterPatientController` | Register patient & issue Redis OTP |
| `/DAS/api/auth/login` | `LoginController` | Authenticate patient, doctor, hospital admin, or system admin |
| `/DAS/api/auth/logout` | `LogoutController` | Destroy session |
| `/DAS/api/auth/verify-otp` | `VerifyOtpController` | Verify registration or password-reset OTP |
| `/DAS/api/auth/resend-otp` | `ResendOtpController` | Re-issue registration OTP |
| `/DAS/api/auth/request-password-reset` | `RequestPasswordResetController` | Issue password-reset OTP |
| `/DAS/api/auth/reset-password` | `ResetPasswordController` | Update password using verified Redis reset grant |
| `/DAS/api/profile/info` | `GetUserInfoController` | Fetch logged-in patient profile JSON |
| `/DAS/api/profile/send-email-otp` | `RequestEmailChangeOtpController` | Send OTP to candidate new email address |
| `/DAS/api/profile/verify-email-otp` | `VerifyEmailChangeOtpController` | Verify candidate new email OTP |
| `/DAS/api/profile/update` | `UpdateProfileController` | Save profile changes (enforces verified email) |
| `/DAS/api/profile/upload-image` | `UploadProfileImageController` | Upload patient avatar (`das/users` or local) |
| `/DAS/api/admin/create` | `CreateAdminController` | Create hospital or system admin |

### Directory (Hospitals, Doctors & Schedules)
| Path | Handler | Purpose |
| :--- | :--- | :--- |
| `/DAS/doctor` | `FindDoctorPageController` | Browse, search, and filter doctors |
| `/DAS/hospital` | `FindHospitalPageController` | Browse, search, and filter hospitals |
| `/DAS/add-hospital` | `AddHospitalController` | System Admin add-hospital page & handler |
| `/DAS/system-admin/hospitals` | `SystemAdminHospitalsController` | System Admin hospital CRUD management |
| `/DAS/add-doctor` | `AddDoctorPageController` | Add doctor form page |
| `/DAS/edit-doctor` | `EditDoctorController` | Edit doctor profile & schedule |
| `/DAS/hospital-admin` | `HospitalAdminDoctorsController` | Hospital Admin doctor directory management |
| `/DAS/add-doctor-availability` | `AddDoctorAvailabilityController` | Add weekly availability slot |
| `/DAS/delete-doctor-availability` | `DeleteDoctorAvailabilityController` | Remove availability slot |
| `/DAS/doctor/upload-profile-image` | `UploadDoctorProfileImageController` | Upload doctor photo (`das/doctors` or local) |
| `/DAS/hospital/upload-profile-image` | `UploadHospitalProfileImageController` | Upload hospital photo (`das/hospitals` or local) |
| `/DAS/api/doctors` | `GetDoctorsController` | Paginated doctors endpoint |
| `/DAS/api/doctors/search` | `SearchDoctorsController` | Search doctors by name/keyword |
| `/DAS/api/doctors/filter` | `FilterDoctorsController` | Filter doctors by specialty & gender |
| `/DAS/api/doctors/add` | `AddDoctorController` | Create doctor record + photo |
| `/DAS/api/doctors/delete` | `DeleteDoctorController` | Delete doctor & cascade schedule slots |
| `/DAS/api/hospitals` | `FetchHospitalsController` | Filter/list hospitals JSON |
| `/DAS/api/schedule/dates`, `/DAS/api/schedule/times` | `FetchDatesController`, `FetchTimesController` | Doctor-hospital day/time lookup |
| `/DAS/api/schedule/available-dates`, `/DAS/api/schedule/available-times` | `FetchAvailableDatesController`, `FetchAvailableTimesController` | Upcoming calendar dates & slot times |

### Appointment, Emergency & Chat
| Path | Handler | Purpose |
| :--- | :--- | :--- |
| `/DAS/booking-doctor` | `BookDoctorPageController` | Book appointment starting from a doctor |
| `/DAS/booking-hospital` | `BookHospitalPageController` | Book appointment starting from a hospital |
| `/DAS/view-appointment` | `MyAppointmentsPageController` | Patient active bookings, reschedule & cancel UI |
| `/DAS/doctor-dashboard` | `DoctorDashboardController` | Doctor portal (upcoming appointments & patient history) |
| `/DAS/hospital-admin/appointments` | `HospitalAdminViewAppointmentsController` | Hospital Admin appointment monitor |
| `/DAS/api/bookings/create` | `BookAppointmentController` | Create booking & send confirmation email |
| `/DAS/api/bookings/cancel` | `CancelBookingController` | Cancel active booking |
| `/DAS/api/bookings/reschedule` | `RescheduleBookingController` | Move booking to new date/slot & recalculate token |
| `/DAS/api/bookings/token`, `/DAS/api/bookings/count`, `/DAS/api/bookings/booked-dates` | `GetTokenNumberController`, `CountBookingRowController`, `FetchBookedDatesController` | Slot token & availability helpers |
| `/DAS/api/doctor/appointments`, `/DAS/api/doctor/history`, `/DAS/api/doctor/complete` | `FetchAppointmentsController`, `FetchHistoryController`, `CompleteAppointmentController` | Doctor queue & completion APIs |
| `/DAS/emergency`, `/DAS/emergency_case.php` | `EmergencyCasePageController` | Emergency request page |
| `/DAS/api/emergency/check`, `/DAS/api/emergency/hospital-check` | `CheckEmergencyController`, `CheckHospitalEmergencyController` | Emergency alert polling endpoints |
| `/DAS/chat`, `/DAS/api/chat/messages`, `/DAS/api/chat/send` | `ChatPageController`, `GetChatMessagesController`, `SendChatMessageController` | Live chat UI & JSON APIs |

---

## Database Schema & Seeding

- **Production Single-Database Schema (`database/production_schema.sql`):**
  Defines all 9 tables (`hospitals`, `admins`, `doctors`, `doctor_hospital`, `users`, `booking`, `patients`, `emergency_requests`, `messages`) in a single MySQL 8 database using `ENGINE=InnoDB`, `utf8mb4_unicode_ci`, explicit `PRIMARY KEY`s (required by Aiven `sql_require_primary_key=ON`), `profile_image VARCHAR(512)` for Cloudinary HTTPS URLs, and `useremail VARCHAR(255)`.
- **Production Seeder (`scripts/seed-production.php`):**
  Reads catalog data from local Docker MySQL or `--from-sql` (`database/project(1).sql`), uploads hospital & doctor images to Cloudinary (`das/hospitals/hospital_<id>`, `das/doctors/doctor_<id>` — or maps existing URLs via `--skip-cloudinary`), applies `database/production_schema.sql`, and upserts **only** `hospitals` (`32`), `admins` (`34`–`35`), `doctors` (`71`), and `doctor_hospital` (`352`–`353`), leaving `users`, `booking`, `patients`, `emergency_requests`, and `messages` empty (`0` rows).
- **Local Docker Compose Init:**
  Mounts `database/project(1).sql` (`project` DB) and `docker/mysql-init/02-chat-db.sql` (`chat_db` DB, selected via `CHAT_DB_NAME=chat_db` in `docker-compose.yml`).
