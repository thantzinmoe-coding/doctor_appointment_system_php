# Patient (`users`) Reference Accounts

## Production vs. Local Development

- **Cloud Production (`PostgreSQL` via `backend/scripts/seed-production.php`):** Launches **cleanly with `0` rows** in `users` (as well as `0` rows in `booking`, `patients`, `emergency_requests`, and `messages`). Production patients sign up directly at `/login` (with immediate JWT sign-in without OTP) and store profile avatars under Cloudinary folder `das/users`.
- **Local Docker Development (`database/local_seed_postgres.sql`):** The accounts below exist only in the local Docker `project` database for local testing.

| User ID | Username | Login Email | Status | Notes |
| :---: | :--- | :--- | :---: | :--- |
| 86 | Ye Thiha | `yethihahtun1494@gmail.com` | `verified` | Seeded test account |
| 87 | Ye Thiha | `cookieplus69@gmail.com` | `verified` | Seeded test account |
| 88 | Nge Nge | `ngeyeemon2005@gmail.com` | `verified` | Seeded test account |
| 89 | Kaung Myat Htet | `thantzinmoe893@gmail.com` | `verified` | Seeded test account |
| 92 | Thiha Zaw | `zazawthz@gmail.com` | `verified` | Seeded test account |
| 93 | Kaung Myat Htet | `tmoe8123@gmail.com` | `verified` | Seeded test account |
| 94 | Min Thant Zaw | `thantzinmoe@uit.edu.mm` | `verified` | Seeded test account |
| 95 | Khant Linn Htoo | `ohmasan56@gmail.com` | `verified` | Seeded test account |
| 96 | Thu Thu | `thuzin1124@gmail.com` | `unverified` | Legacy seeded status (can sign in without OTP) |
| 97 | Shwe Shwe | `shwe104410441044@gmail.com` | `verified` | Seeded test account |
| 98 | Ye Nanda Htet | `yenandahtet@uit.edu.mm` | `verified` | Seeded test account |
| 99 | Daw KhinMar Wai | `86khinmarwai86@gmail.com` | `verified` | Seeded test account |
| 100 | Thant Zin Moe | `kling72636@gmail.com` | `verified` | Seeded test account |
