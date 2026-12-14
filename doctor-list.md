# Doctors Reference Catalog

All `71` doctors (`doctor_id` `65`–`135`) and their weekly hospital availability schedules (`doctor_hospital`) are seeded in both **local Docker MySQL** (`database/project(1).sql`) and **Aiven production** (`scripts/seed-production.php`).

- **Doctor Portal Login:** Sign in at `/DAS/login` -> redirects to `/DAS/doctor-dashboard` (manage upcoming appointments, mark consultations complete into `patients` history, and update profile photo via `/DAS/doctor/upload-profile-image`).
- **Doctor Profile Images:** Served from `/DAS/uploads/*` locally and from Cloudinary (`das/doctors/doctor_<id>.jpg`) in production.

| Doctor ID | Name | Login Email | Specialty |
| :---: | :--- | :--- | :--- |
| 65 | ဒေါက်တာ ထွန်းမြင့် | `htunmyint-doctor@gmail.com` | အထွေထွေရောဂါကု |
| 66 | ဒေါက်တာ ကိုကို | `koko-doctor@gmail.com` | နှလုံးဆရာဝန် |
| 67 | ဒေါက်တာ မိုးဇင် | `moezin-doctor@gmail.com` | အရိုးအကြောဆရာဝန် |
| 68 | ဒေါက်တာ နေထွန်း | `naytun-doctor@gmail.com` | အာရုံကြောဆရာဝန် |
| 69 | ဒေါက်တာ မင်းသူ | `minthu-doctor@gmail.com` | အသည်းနှင့်ဆေးပညာ |
| 70 | ဒေါက်တာ အောင်ကျော် | `aungkyaw-doctor@gmail.com` | ဆီးချိုနှင့်သည်းနှလုံးဆရာဝန် |
| 71 | ဒေါက်တာ ခင်မြင့် | `khinmyint-doctor@gmail.com` | ပန်းနာအထူးကု |
| 72 | ဒေါက်တာ ခင်မောင် | `khinmaung-doctor@gmail.com` | ဆီးကြိတ်နှင့် ဆီးသွားစနစ်ဆရာဝန် |
| 73 | ဒေါက်တာ မိုးမိုး | `moemoe-doctor@gmail.com` | အသည်းနှင့် ဆေးပညာ |
| 74 | ဒေါက်တာ တင်ထွန်း | `tintun-doctor@gmail.com` | သွားနှင့် အမြှေးဆရာဝန် |
| 75 | ဒေါက်တာ ထွန်းအောင် | `tunaung-doctor@gmail.com` | လေဖြတ်ခြင်းနှင့် အဆုတ်ဆရာဝန် |
| 76 | ဒေါက်တာ ကိုထွန်း | `kotun-doctor@gmail.com` | အရိုးအကြောဆရာဝန် |
| 77 | ဒေါက်တာ မိုးညို | `moenyo-doctor@gmail.com` | အရေးပေါ်ဆရာဝန် |
| 78 | ဒေါက်တာ စိုးမိုး | `soemoe-doctor@gmail.com` | ကင်ဆာဆရာဝန် |
| 79 | ဒေါက်တာ သန်းအောင် | `thanaung-doctor@gmail.com` | သွားနှင့် အမြှေးဆရာဝန် |
| 80 | ဒေါက်တာ ခင်မောင် | `khinmaung-doctor@gmail.com` | အမျိုးသမီးဆရာဝန် |
| 81 | ဒေါက်တာ ထွန်းအောင် | `tunaung-doctor@gmail.com` | ဆီးချိုနှင့်သည်းနှလုံးဆရာဝန် |
| 82 | ဒေါက်တာ တင်ထွန်း | `tintun-doctor@gmail.com` | ပန်းနာအထူးကု |
| 83 | ဒေါက်တာ မိုးသိင်္ဂ | `moetheingi-doctor@gmail.com` | စိတ်ကျန်းမာရေးဆရာဝန် |
| 84 | ဒေါက်တာ မြင့်အောင် | `myintaung-doctor@gmail.com` | နားနှင့် လျှာအထူးကု |
| 85 | ဒေါက်တာ ကိုကို | `koko-doctor@gmail.com` | ကင်ဆာဆရာဝန် |
| 86 | ဒေါက်တာ သန်းထွန်း | `thantun-doctor@gmail.com` | အသည်းနှင့် ဆေးပညာ |
| 87 | ဒေါက်တာ မင်းထက် | `minhtet-doctor@gmail.com` | အရိုးအကြောဆရာဝန် |
| 88 | ဒေါက်တာ ခင်စိုး | `khinsoe-doctor@gmail.com` | သွားနှင့် အမြှေးဆရာဝန် |
| 89 | ဒေါက်တာ ဇေယျာ | `zeya-doctor@gmail.com` | အာရုံကြောဆရာဝန် |
| 90 | ဒေါက်တာ ကိုသန်း | `kothan-doctor@gmail.com` | လေဖြတ်ခြင်းနှင့် အဆုတ်ဆရာဝန် |
| 91 | ဒေါက်တာ တင်စိုး | `tinsoe-doctor@gmail.com` | နားနှင့် လျှာအထူးကု |
| 92 | ဒေါက်တာ သူရိယရဲနိုင် | `thuriya-doctor@gmail.com` | နှလုံးဆရာဝန် |
| 93 | ဒေါက်တာ ဟန်သာထက်အောင် | `hanthara-doctor@gmail.com` | အရိုးအကြောဆရာဝန် |
| 94 | ဒေါက်တာ သန့်သီဟ | `thantthiha-doctor@gmail.com` | အာရုံကြောဆရာဝန် |
| 95 | ဒေါက်တာ ထက်ဝဏ္ဏ | `htetwunna-doctor@gmail.com` | မျက်စိအထူးကု |
| 96 | ဒေါက်တာ သန့်ပြည့်စုံထူး | `thantpyae-doctor@gmail.com` | အသည်းနှင့် ဆေးပညာ |
| 97 | ဒေါက်တာ သည်းနှင်းဇော် | `theinnyunt-doctor@gmail.com` | ဆီးချိုနှင့်သည်းနှလုံးဆရာဝန် |
| 98 | ဒေါက်တာ ဝင်းပြည့်သျှန်ထက် | `winpyae-doctor@gmail.com` | ရုခိုးဆရာဝန် |
| 99 | ဒေါက်တာ ညွှန်းဝတီလွင်မြင့် | `nyuntwati-doctor@gmail.com` | အရေးပေါ်ဆရာဝန် |
| 100 | ဒေါက်တာ နန်းစန္ဒီ | `nansandi-doctor@gmail.com` | ကလေးအထူးကု |
| 101 | ဒေါက်တာ သက်မြင့် | `thetmyint-doctor@gmail.com` | မျက်စိအထူးကု |
| 102 | ဒေါက်တာ မေထွန်း | `maytun-doctor@gmail.com` | အမျိုးသမီးဆရာဝန် |
| 103 | ဒေါက်တာ သန်းသန်း | `thanthan-doctor@gmail.com` | စိတ်ကျန်းမာရေးဆရာဝန် |
| 104 | ဒေါက်တာ မြင့်မြင့် | `myintmyint-doctor@gmail.com` | နားနှင့် လျှာအထူးကု |
| 105 | ဒေါက်တာ နန်းသက် | `nanthet-doctor@gmail.com` | ဆီးချိုနှင့်သည်းနှလုံးဆရာဝန် |
| 106 | ဒေါက်တာ ထင်ထင် | `thinthin-doctor@gmail.com` | ရုခိုးဆရာဝန် |
| 107 | ဒေါက်တာ နန်းမြင့် | `nanmyint-doctor@gmail.com` | အာရုံကြောဆရာဝန် |
| 108 | ဒေါက်တာ မေသန်း | `maythan-doctor@gmail.com` | လေဖြတ်ခြင်းနှင့် အဆုတ်ဆရာဝန် |
| 109 | ဒေါက်တာ နန်းထွေး | `nantway-doctor@gmail.com` | ရုခိုးဆရာဝန် |
| 110 | ဒေါက်တာ မေမြင့် | `maymyint-doctor@gmail.com` | မျက်စိဆရာဝန် |
| 111 | ဒေါက်တာ နွယ်နွယ် | `nwenwe-doctor@gmail.com` | အမျိုးသမီးဆရာဝန် |
| 112 | ဒေါက်တာ မိုးမြင့် | `moemyint-doctor@gmail.com` | စိတ်ကျန်းမာရေးဆရာဝန် |
| 113 | ဒေါက်တာ ဇွဲညီညာ | `zweyinya-doctor@gmail.com` | အမျိုးသမီးဆရာဝန် |
| 114 | ဒေါက်တာ ငယ်ရည်မွန်သွေး | `ngaryimon-doctor@gmail.com` | အရေပြားဆရာဝန် |
| 115 | ဒေါက်တာ စောယွန်းနွယ် | `sawyun-doctor@gmail.com` | ပန်းနာအထူးကု |
| 116 | ဒေါက်တာ ပြည့်မှူးရတီ | `pyaemu-doctor@gmail.com` | သွားနှင့် အမြှေးဆရာဝန် |
| 117 | ဒေါက်တာ အေးချမ်းမြေ့ | `ayechammyay-doctor@gmail.com` | စိတ်ကျန်းမာရေးဆရာဝန် |
| 118 | ဒေါက်တာ မိမိခိုင် | `mimikhaing-doctor@gmail.com` | ကလေးအထူးကု |
| 119 | ဒေါက်တာ ခင်နှင်းဝေ | `khinnwe-doctor@gmail.com` | မျက်စိအထူးကု |
| 120 | ဒေါက်တာ စန္ဒာထွန်း | `sandatun-doctor@gmail.com` | အမျိုးသမီးဆရာဝန် |
| 121 | ဒေါက်တာ နှင်းဝါဝင်း | `nwewarwin-doctor@gmail.com` | အာရုံကြောဆရာဝန် |
| 122 | ဒေါက်တာ ဖြူဖြူသင်း | `phyuphyuthin-doctor@gmail.com` | နားနှင့် လျှာအထူးကု |
| 123 | ဒေါက်တာ မြတ်မွန် | `myatmon-doctor@gmail.com` | ဆီးချိုနှင့်သည်းနှလုံးဆရာဝန် |
| 124 | ဒေါက်တာ အိအိစန် | `eieisan-doctor@gmail.com` | ရုခိုးဆရာဝန် |
| 125 | ဒေါက်တာ သဇင်နွယ် | `thazin-doctor@gmail.com` | လေဖြတ်ခြင်းနှင့် အဆုတ်ဆရာဝန် |
| 126 | ဒေါက်တာ ခင်မျိုးမြတ် | `khinmyomyat-doctor@gmail.com` | ပန်းနာအထူးကု |
| 127 | ဒေါက်တာ မြတ်နိုး | `myatnoe-doctor@gmail.com` | သွားနှင့် အမြှေးဆရာဝန် |
| 128 | ဒေါက်တာ ဝတ်မြတ်မွန် | `watmyatmon-doctor@gmail.com` | အရေးပေါ်ဆရာဝန် |
| 129 | ဒေါက်တာ နှင်းဧဝရီ | `nweeiwari-doctor@gmail.com` | ကင်ဆာဆရာဝန် |
| 130 | ဒေါက်တာ မေသဥ္ဇာ | `mayuizar-doctor@gmail.com` | အသည်းနှင့် ဆေးပညာ |
| 131 | ဒေါက်တာ ခင်မြတ်မွန် | `khinmyatmon-doctor@gmail.com` | အရိုးအကြောဆရာဝန် |
| 132 | ဒေါက်တာ သက်ထားဝေ | `thettharway-doctor@gmail.com` | အာရုံကြောဆရာဝန် |
| 133 | ဒေါက်တာ ပြည့်ဖြိုးရှင် | `pyaephyo-doctor@gmail.com` | စိတ်ကျန်းမာရေးဆရာဝန် |
| 134 | ဒေါက်တာ မြတ်သဇင် | `myathazin-doctor@gmail.com` | နားနှင့် လျှာအထူးကု |
| 135 | ဒေါက်တာ ရဲနန္ဒထက် | `yenanda-doctor@gmail.com` | နှလုံးဆရာဝန် |
