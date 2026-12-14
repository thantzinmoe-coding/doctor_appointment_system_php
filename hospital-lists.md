# Hospitals & Hospital Administrator Reference Catalog

All `32` hospitals and their corresponding Hospital Administrator accounts (`role = 'hospital'`) are seeded in both **local Docker MySQL** (`database/project(1).sql`) and **Aiven production** (`scripts/seed-production.php`).

- **Hospital Admin Login:** Sign in at `/DAS/login` -> redirects to `/DAS/adminDashboard-hospital` (with doctor schedule management at `/DAS/hospital-admin` and appointment monitoring at `/DAS/hospital-admin/appointments`).
- **Hospital Profile Images:** Served from `/DAS/uploads/hospital<id>.jpg` locally and from Cloudinary (`das/hospitals/hospital_<id>.jpg`) in production.

| Hospital ID | Hospital Name | Admin ID | Hospital Admin Login Email | Password Storage |
| :---: | :--- | :---: | :--- | :--- |
| 1 | ရန်ကုန်အထွေထွေရောဂါကုဆေးရုံ | 47 | `admin1@gmail.com` | `bcrypt` hash |
| 2 | သန်လျင်ဆေးရုံ | 48 | `admin2@gmail.com` | `bcrypt` hash |
| 3 | ရွှေဂုံတိုင်အထူးကုဆေးရုံ | 49 | `admin3@gmail.com` | `bcrypt` hash |
| 4 | လှိုင်သာယာဆေးရုံ | 50 | `admin4@gmail.com` | `bcrypt` hash |
| 5 | ဒဂုံဆေးရုံ | 51 | `admin5@gmail.com` | `bcrypt` hash |
| 6 | တောင်ဥက္ကလာဆေးရုံ | 52 | `admin6@gmail.com` | `bcrypt` hash |
| 7 | မြောက်ဥက္ကလာဆေးရုံ | 53 | `admin7@gmail.com` | `bcrypt` hash |
| 8 | အင်းစိန်ဆေးရုံ | 54 | `admin8@gmail.com` | `bcrypt` hash |
| 9 | လသာဆေးရုံ | 55 | `admin9@gmail.com` | `bcrypt` hash |
| 10 | ဗဟန်းဆေးရုံ | 56 | `admin10@gmail.com` | `bcrypt` hash |
| 11 | မင်္ဂလာဒုံဆေးရုံ | 57 | `admin11@gmail.com` | `bcrypt` hash |
| 12 | တောင်ဒဂုံဆေးရုံ | 58 | `admin12@gmail.com` | `bcrypt` hash |
| 13 | ဒဂုံမြို့သစ်ဆေးရုံ | 59 | `admin13@gmail.com` | `bcrypt` hash |
| 14 | ကျောက်တံတားဆေးရုံ | 60 | `admin14@gmail.com` | `bcrypt` hash |
| 15 | မြောက်ဒဂုံဆေးရုံ | 61 | `admin15@gmail.com` | `bcrypt` hash |
| 16 | သင်္ဃန်းကျွန်းဆေးရုံ | 62 | `admin16@gmail.com` | `bcrypt` hash |
| 17 | ပန်းဘဲတန်းဆေးရုံ | 63 | `admin17@gmail.com` | `bcrypt` hash |
| 18 | မရမ်းကုန်းဆေးရုံ | 64 | `admin18@gmail.com` | `bcrypt` hash |
| 19 | ရန်ကင်းဆေးရုံ | 65 | `admin19@gmail.com` | `bcrypt` hash |
| 20 | လှိုင်ဆေးရုံ | 66 | `admin20@gmail.com` | `bcrypt` hash |
| 21 | တောင်သူလယ်သမားဆေးရုံ | 67 | `admin21@gmail.com` | `bcrypt` hash |
| 22 | မင်္ဂလာတောင်ညွန့်ဆေးရုံ | 68 | `admin22@gmail.com` | `bcrypt` hash |
| 23 | စမ်းချောင်းဆေးရုံ | 69 | `admin23@gmail.com` | `bcrypt` hash |
| 24 | ဒေါပုံဆေးရုံ | 70 | `admin24@gmail.com` | `bcrypt` hash |
| 25 | သာကေတဆေးရုံ | 71 | `admin25@gmail.com` | `bcrypt` hash |
| 26 | လှိုင်မြို့သစ်ဆေးရုံ | 72 | `admin26@gmail.com` | `bcrypt` hash |
| 27 | ရွှေပြည်သာဆေးရုံ | 73 | `admin27@gmail.com` | `bcrypt` hash |
| 28 | အလုံဆေးရုံ | 74 | `admin28@gmail.com` | `bcrypt` hash |
| 29 | မင်္ဂလာတောင်ညွန့်ဆေးရုံ | 75 | `admin29@gmail.com` | `bcrypt` hash |
| 30 | ကမာရွတ်ဆေးရုံ | 76 | `admin30@gmail.com` | `bcrypt` hash |
| 31 | Sakura | 77 | `admin31@gmail.com` | `bcrypt` hash |
| 32 | စူးရှသစ် | 78 | `admin32@gmail.com` | `bcrypt` hash |
