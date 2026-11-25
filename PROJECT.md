# Hospital Management System (DAS)

A third-year web project: a PHP/MySQL web app for finding hospitals and doctors, booking appointments, and managing hospitals, doctors and bookings through role-based dashboards. The app is served under the `/DAS/` URL prefix.

## Tech Stack

| Layer | Technology |
|---|---|
| Backend | Plain PHP (no framework), `mysqli` and `PDO` |
| Database | MySQL / MariaDB, database name `project` |
| Frontend | HTML, CSS, vanilla JS, jQuery (`JS/jquery.js`) |
| Email | PHPMailer `^6.9` (Composer), Gmail SMTP, used for OTP and appointment mails |
| Local server | WAMP (`C:/wamp64/www/DAS`) with Apache `mod_rewrite` |

## Folder Structure

```
Web-Project/
├── index.php          # Redirects to /DAS/Home
├── router.php         # Front controller: maps /DAS/* URLs to PHP/HTML files
├── .htaccess          # Rewrites unknown paths to router.php (RewriteBase /DAS/)
├── 404.php
├── composer.json      # phpmailer/phpmailer
├── PHP/               # Backend logic and server-rendered pages
├── Html/              # Static pages (sign-in, verify, password reset, chat, forms)
├── CSS/               # Stylesheets (and a stray book/Find_Hospital.css)
├── JS/                # Client scripts (booking, sign-in, account creation, home)
├── Sql/               # Database dumps
├── image/             # Doctor and hospital images (doctor1-N.jpg, doctor2-N.jpg, ...)
└── vendor/            # Composer dependencies (PHPMailer is a git submodule)
```

## Features

- **Accounts:** sign-up, email OTP verification (`verify.php`, `email-verify.php`, `resend_otp.php`), login (`login.php`, `logout.php`), forgot and reset password, profile editing and profile image upload.
- **Find hospitals and doctors:** `Find_Hospital.php`, `Find_Doctor.php`, `search_doctors.php`, `filter_doctors.php`, `fetch_hospitals.php`.
- **Appointment booking:** pick a doctor or hospital, then an available date and time (`fetch_available_dates.php`, `fetch_available_times.php`, `fetch_booked_dates.php`, `get_token_number.php`). Booking, cancelling and rescheduling are in `booking_appointment.php`, `cancel_booking.php` and `reschedule_booking.php`. Confirmation emails are sent by `appointment_mail.php`.
- **Booking history:** `fetch_history.php`, `make_history.php`, `view_appointment.php`.
- **Emergency cases:** `emergency_case.php`, `check_emergency.php`, `check_hospital_emergency.php`. Hospitals have an `emergency_services` flag.
- **Chat:** `Html/chat_box.html` with `send_message.php` and `get_messages.php`, backed by the `messages` table.
- **Dashboards by role:**
  - Patient/user: `dashboard.php`.
  - Doctor: `doctor.php`, `add_doctor_availability.php`, `delete_doctor_availability.php`.
  - Hospital admin: `hospital_dashboard.php`, `hospital_admin.php`, `hos_admin_view_appointment.php`.
  - System admin: `admin_dashboard.php`, `admin_security_check.php`, `add_admin.php`, `add_hospital.php`, `add_doctor.php`, `edit_doctor.php`, `delete_doctor.php`.

## Routes (`router.php`)

| URL | Target |
|---|---|
| `/DAS/Home` | `PHP/Home_page.php` |
| `/DAS/login` | `Html/Sign_In.html` |
| `/DAS/verify` | `Html/verify.html` |
| `/DAS/forget-password`, `/DAS/reset-password` | `Html/forget-password.html`, `Html/reset-password.html` |
| `/DAS/doctor`, `/DAS/hospital` | `PHP/Find_Doctor.php`, `PHP/Find_Hospital.php` |
| `/DAS/booking-doctor`, `/DAS/booking-hospital` | `PHP/booking.php`, `PHP/booking_hospitals.php` |
| `/DAS/doctor-dashboard` | `PHP/doctor.php` |
| `/DAS/adminDashboard-system` | `Html/select_registration.html` |
| `/DAS/adminDashboard-hospital` | `PHP/hospital_dashboard.php` |
| `/DAS/add-hospital`, `/DAS/add-doctor`, `/DAS/add_admin`, `/DAS/add-doctor-availability` | Admin forms |
| `/DAS/profile` | `PHP/user_profile.php` |
| `/DAS/view-appointment` | `PHP/view_appointment.php` |

The list is not exhaustive. See `router.php` for the full table.

## Database

Import `Sql/project(1).sql`. It is the full dump and creates the `project` database with these tables: `users`, `patients`, `doctors`, `hospitals`, `doctor_hospital` (doctor-to-hospital link), `booking`, `admins`, `emergency_requests` and `messages`. The other `.sql` files (`booking.sql`, `doctors.sql`, `hospitals.sql`, `users.sql`, `*(2).sql`) are per-table or older versions of the same schema.

## Setup

1. Install WAMP (or XAMPP) and enable Apache `mod_rewrite`.
2. Put the project at `C:/wamp64/www/DAS` so it is served at `http://localhost/DAS/`.
3. Create the `project` database and import `Sql/project(1).sql`.
4. Run `composer install`. If the submodule is missing, run `git submodule update --init`.
5. Check the database credentials: `root` with an empty password on `localhost`. They are hard-coded in `PHP/config.php`, `PHP/connection.php` and several other files.
6. Set your own SMTP account in `PHP/mail.php` and `PHP/send_mail.php`. They currently use Gmail SMTP.
7. Open `http://localhost/DAS/`.

## Known Issues and Cleanup Ideas

- **Hard-coded credentials:** the database login and the Gmail SMTP username (and likely its password) are in the source. Move them to a config or `.env` file kept out of git, and rotate the Gmail credentials if they were ever pushed to GitHub.
- **SQL injection risk:** `system_admin_login.php` builds queries by string concatenation. Its `$_GET['delete']` handler uses an unescaped id, and the update and delete branches use `$id` unescaped. Use prepared statements, as `login.php` already does.
- **Misplaced delete handler:** in `system_admin_login.php` the delete handler sits inside the POST-only block, so it only runs on a POST request.
- **Duplicates and leftovers:** `Hospital copy.php`, `abc.php`, `aafind.php`, `test.php`, `testDB.php`, `home2.php`, `add_doctor1.php`, `Html/file1.html`, `Html/file2.html`, `CSS/test*.css`, and `PHP/router.php` / `PHP/server.php` (a second router). Also two home pages (`Home_Page` and `Homepage`) and two sets of home and hospital CSS files.
- **Image tooling:** `PHP/test.py` is a one-off script that renames doctor images and has a hard-coded WAMP path.
- **Mixed DB layers:** `mysqli` and `PDO` are both used. Standardise on one, ideally through a single shared connection file.
- **Encoding:** some files show garbled characters (for example `âœ…`). Save them as UTF-8.
- **README:** `README.md` contains only "2025 Third Year Web Project".
