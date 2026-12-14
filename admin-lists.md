# System Administrator Reference Accounts

System administrators sign in at `/DAS/login` (`POST /DAS/api/auth/login`) with `role = 'system'` (`hospital_id = 0`) and are routed to `/DAS/adminDashboard-system` and `/DAS/admin-console`.

These accounts are seeded in both **local Docker MySQL** (`database/project(1).sql`) and **Aiven production** (`scripts/seed-production.php`). Additional system or hospital admins can be created via `/DAS/add_admin` (`POST /DAS/api/admin/create`). Hospital-specific admin accounts (`admin1@gmail.com` – `admin32@gmail.com`) are listed in [hospital-lists.md](./hospital-lists.md).

| Admin ID | Name | Role | Login Email | Password Storage |
| :---: | :--- | :---: | :--- | :--- |
| 46 | Min Thant Zaw | `system` | `minthantzaw218@gmail.com` | `bcrypt` (`$2y$10$...`) |
| 79 | Min Thant Zaw | `system` | `system-admin@gmail.com` | `bcrypt` (`$2y$10$...`) |
