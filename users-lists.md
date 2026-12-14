# Patient (`users`) Reference Accounts

## Production vs. Local Development

- **Cloud Production (`Aiven MySQL` via `scripts/seed-production.php`):** Launches **cleanly with `0` rows** in `users` (as well as `0` rows in `booking`, `patients`, `emergency_requests`, and `messages`). Production patients sign up live at `/DAS/login` -> `/DAS/verify`, receive OTP emails via **Brevo REST API**, and store profile avatars under Cloudinary folder `das/users`.
- **OTP Storage (`RedisOtpStore`):** One-time passwords for registration, resend, password reset, and profile email changes are **no longer stored in the MySQL `users.otp` column**. All active OTPs are stored as **SHA-256 hashes in Redis** (`das:otp:*`) with automatic TTL expiration and a 5-attempt lockout.
- **Local Docker Development (`database/project(1).sql`):** The accounts below exist only in the local Docker `project` database for local testing.

| User ID | Username | Login Email | Status | OTP Storage |
| :---: | :--- | :--- | :---: | :--- |
| 86 | Ye Thiha | `yethihahtun1494@gmail.com` | `verified` | Ephemeral in Redis (`das:otp:*`) |
| 87 | Ye Thiha | `cookieplus69@gmail.com` | `verified` | Ephemeral in Redis (`das:otp:*`) |
| 88 | Nge Nge | `ngeyeemon2005@gmail.com` | `verified` | Ephemeral in Redis (`das:otp:*`) |
| 89 | Kaung Myat Htet | `thantzinmoe893@gmail.com` | `verified` | Ephemeral in Redis (`das:otp:*`) |
| 92 | Thiha Zaw | `zazawthz@gmail.com` | `verified` | Ephemeral in Redis (`das:otp:*`) |
| 93 | Kaung Myat Htet | `tmoe8123@gmail.com` | `verified` | Ephemeral in Redis (`das:otp:*`) |
| 94 | Min Thant Zaw | `thantzinmoe@uit.edu.mm` | `verified` | Ephemeral in Redis (`das:otp:*`) |
| 95 | Khant Linn Htoo | `ohmasan56@gmail.com` | `verified` | Ephemeral in Redis (`das:otp:*`) |
| 96 | Thu Thu | `thuzin1124@gmail.com` | `unverified` | Ephemeral in Redis (`das:otp:*`) |
| 97 | Shwe Shwe | `shwe104410441044@gmail.com` | `verified` | Ephemeral in Redis (`das:otp:*`) |
| 98 | Ye Nanda Htet | `yenandahtet@uit.edu.mm` | `verified` | Ephemeral in Redis (`das:otp:*`) |
| 99 | Daw KhinMar Wai | `86khinmarwai86@gmail.com` | `verified` | Ephemeral in Redis (`das:otp:*`) |
| 100 | Thant Zin Moe | `kling72636@gmail.com` | `verified` | Ephemeral in Redis (`das:otp:*`) |
