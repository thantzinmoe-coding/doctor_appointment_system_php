/**
 * DAS Shared UI Utilities & Bilingual (EN / MY) Controller
 * Persists selected language in localStorage ('das_lang') and translates
 * elements annotated with data-i18n, data-i18n-placeholder, and data-i18n-title.
 */
(function () {
    'use strict';

    const STORAGE_KEY = 'das_lang';

    const DICTIONARY = {
        en: {
            // Brand & Navigation
            brand_tagline: 'Healthcare Made Simple',
            nav_home: 'Home',
            nav_doctors: 'Find Doctors',
            nav_hospitals: 'Find Hospitals',
            nav_appointments: 'My Appointments',
            nav_emergency: 'Emergency',
            nav_chat: 'Live Chat',
            nav_profile: 'My Profile',
            nav_login: 'Sign In',
            nav_logout: 'Sign Out',

            // Home Page
            home_badge: 'Trusted Digital Care Platform',
            home_hero_title: 'Quality healthcare, right when you need it.',
            home_hero_desc: 'Discover verified hospitals, search specialist doctors across Myanmar, and book appointments effortlessly in seconds.',
            home_cta_doctor: 'Find a Doctor',
            home_cta_hospital: 'Browse Hospitals',
            home_stat_doctors: 'Specialists',
            home_stat_hospitals: 'Partner Hospitals',
            home_stat_care: 'Emergency Access',
            home_hospitals_title: 'Featured Hospitals',
            home_hospitals_sub: 'Top-rated hospitals equipped with modern clinical facilities.',
            home_doctors_title: 'Experienced Specialists',
            home_doctors_sub: 'Consult with qualified physicians across major medical specialties.',
            home_why_title: 'Why Choose DAS Healthcare?',
            home_why_sub: 'Built for patients, doctors, and hospital teams to coordinate care seamlessly.',
            home_feat1_title: 'Verified Specialists',
            home_feat1_desc: 'Filter doctors by specialty, gender, credentials, and transparent consultation fees.',
            home_feat2_title: 'Trusted Hospitals',
            home_feat2_desc: 'Browse 30+ partner hospitals with ratings, locations, and 24/7 emergency indicators.',
            home_feat3_title: 'Instant Slot Booking',
            home_feat3_desc: 'Pick available days and time slots with automatic token assignment and email confirmation.',
            home_emg_title: 'Need urgent medical assistance?',
            home_emg_desc: 'Submit an emergency request with your live location directly to 24/7 emergency-ready hospitals.',
            home_emg_btn: 'Open Emergency Request',
            footer_rights: '© 2026 DAS Healthcare. All rights reserved.',
            footer_quick_links: 'Quick Links',
            footer_contact: 'Contact Us',
            footer_address: '123 Min Street, Yangon, Myanmar',

            // Find Doctor
            doc_page_title: 'Find Your Specialist',
            doc_page_sub: 'Search by name, specialty, or credentials and book an appointment online.',
            doc_filters: 'Filters',
            doc_specialty: 'Specialty',
            doc_gender: 'Gender',
            doc_all: 'All',
            doc_male: 'Male',
            doc_female: 'Female',
            doc_search_ph: 'Search doctors by name, specialty, or credentials...',
            doc_results_title: 'Available Doctors',
            doc_fee: 'Consultation Fee',
            doc_experience: 'Experience',
            doc_book_now: 'Book Appointment',
            doc_load_more: 'Load More Doctors',
            doc_no_results: 'No doctors matched your criteria.',
            doc_login_required_title: 'Sign In Required',
            doc_login_required_msg: 'Please sign in to your account to book an appointment.',

            // Find Hospital
            hos_page_title: 'Find Partner Hospitals',
            hos_page_sub: 'Search hospitals by name or township and view emergency availability.',
            hos_search_ph: 'Search by hospital name...',
            hos_location_ph: 'Filter by township or city...',
            hos_search_btn: 'Search',
            hos_location: 'Location',
            hos_specialty: 'Specialty',
            hos_contact: 'Contact',
            hos_rating: 'Rating',
            hos_emg_yes: '24/7 Emergency Available',
            hos_emg_no: 'Standard Care Only',
            hos_no_results: 'No hospitals found matching your search.',
            hos_book_btn: 'Book at Hospital',

            // Emergency
            emg_title: 'Emergency Medical Assistance',
            emg_sub: 'Send an immediate alert with your symptoms and location to an emergency-capable hospital.',
            emg_patient_name: 'Patient Full Name',
            emg_patient_ph: 'Enter patient name',
            emg_symptoms: 'Describe Symptoms / Emergency',
            emg_symptoms_ph: 'e.g., severe chest pain, shortness of breath, accident injury',
            emg_hospital: 'Select 24/7 Emergency Hospital',
            emg_location_section: 'Patient Location',
            emg_share_loc: 'Detect My GPS Location',
            emg_loc_not_shared: 'Location not detected yet — click above or enter address manually below.',
            emg_division: 'Region / Division',
            emg_township: 'Township',
            emg_street: 'Street Address',
            emg_submit: 'Send Emergency Request Now',
            emg_summary_title: 'Live Request Preview',
            emg_summary_empty: 'Fill in the patient details to preview your emergency dispatch.',
            emg_back_home: 'Back to Home',

            // Auth (Sign In / Sign Up / Verify / Reset)
            auth_welcome_title: 'Your health journey, simplified.',
            auth_welcome_desc: 'Access appointments, specialist schedules, and hospital services from one secure clinical portal.',
            auth_feat_1: 'Instant doctor & hospital booking',
            auth_feat_2: 'Real-time schedule & token tracking',
            auth_feat_3: 'Role-based portals for patients, doctors & admins',
            auth_tab_signin: 'Sign In',
            auth_tab_signup: 'Create Account',
            auth_signin_title: 'Welcome back',
            auth_signin_sub: 'Sign in with your email and password to continue.',
            auth_signup_title: 'Create your account',
            auth_signup_sub: 'Register as a patient to book and manage appointments.',
            auth_fullname: 'Full Name',
            auth_email: 'Email Address',
            auth_password: 'Password',
            auth_new_password: 'New Password',
            auth_confirm_password: 'Confirm Password',
            auth_forgot: 'Forgot password?',
            auth_signin_btn: 'Sign In',
            auth_signup_btn: 'Create Account',
            auth_verify_title: 'Verify Your Email',
            auth_verify_sub: 'Enter the 6-digit OTP code sent to your email address.',
            auth_otp_label: '6-Digit Verification Code',
            auth_verify_btn: 'Verify Code',
            auth_resend_otp: 'Resend OTP',
            auth_forgot_title: 'Forgot Password',
            auth_forgot_sub: 'Enter your registered email and we will send you a verification code.',
            auth_send_code: 'Send Verification Code',
            auth_reset_title: 'Set New Password',
            auth_reset_sub: 'Choose a strong password for your account.',
            auth_reset_btn: 'Update Password',
            auth_back_login: 'Back to Sign In',

            // Booking
            book_doctor_title: 'Book Doctor Appointment',
            book_doctor_sub: 'Choose a hospital, date, and available time slot for your consultation.',
            book_hospital_title: 'Book at Hospital',
            book_hospital_sub: 'Choose a specialist doctor, available date, and consultation time.',
            book_select_hospital: 'Select Hospital',
            book_select_doctor: 'Select Doctor',
            book_select_date: 'Appointment Date',
            book_select_time: 'Available Time Slot',
            book_patient_name: 'Patient Name',
            book_symptoms: 'Symptoms / Reason for Visit',
            book_token: 'Assigned Token Number',
            book_confirm_btn: 'Confirm Appointment',
            book_view_my: 'View My Appointments',

            // My Appointments
            appt_title: 'My Appointments',
            appt_sub: 'Review upcoming consultations, reschedule time slots, or cancel bookings.',
            appt_reschedule: 'Reschedule',
            appt_cancel: 'Cancel',
            appt_empty: 'You have no appointments booked yet.',
            appt_book_cta: 'Find a Doctor to Book',

            // Profile
            prof_title: 'Account Profile',
            prof_sub: 'Manage your personal details, avatar, and quick links.',
            prof_change_photo: 'Change Photo',
            prof_save: 'Save Changes',
            prof_my_appointments: 'My Appointments',

            // Dashboards
            dash_doctor_title: 'Doctor Dashboard',
            dash_hospital_title: 'Hospital Admin Dashboard',
            dash_system_title: 'System Admin Portal',
            dash_overview: 'Overview',
            dash_appointments: 'Appointments',
            dash_history: 'Patient History',
            dash_doctors: 'Doctors',
            dash_hospitals: 'Hospitals',
            dash_emergencies: 'Emergency Requests',
            dash_add_availability: 'Add Availability',
            dash_add_doctor: 'Add Doctor',
            dash_add_hospital: 'Manage Hospitals',
            dash_add_admin: 'Add Admin',
            dash_total_doctors: 'Total Doctors',
            dash_total_appointments: 'Total Appointments',
            dash_total_emergencies: 'Emergency Requests',
            dash_total_hospitals: 'Total Hospitals',
            dash_actions: 'Actions',
            dash_back: 'Back',
            dash_edit: 'Edit',
            dash_delete: 'Delete',
            dash_save: 'Save',
            dash_view_appts: 'View Appointments',
            dash_mark_done: 'Complete',
            dash_close: 'Close',
            dash_no_data: 'No records found.'
        },
        my: {
            // Brand & Navigation
            brand_tagline: 'သင့်ကျန်းမာရေးအတွက် ယုံကြည်စိတ်ချရသော စနစ်',
            nav_home: 'ပင်မစာမျက်နှာ',
            nav_doctors: 'ဆရာဝန်ရှာရန်',
            nav_hospitals: 'ဆေးရုံရှာရန်',
            nav_appointments: 'ချိန်းဆိုမှုများ',
            nav_emergency: 'အရေးပေါ်',
            nav_chat: 'တိုက်ရိုက်စကားပြောရန်',
            nav_profile: 'ပရိုဖိုင်း',
            nav_login: 'အကောင့်ဝင်ရန်',
            nav_logout: 'ထွက်ရန်',

            // Home Page
            home_badge: 'ယုံကြည်စိတ်ချရသော ကျန်းမာရေးဝန်ဆောင်မှု',
            home_hero_title: 'သင့်ကျန်းမာရေးစောင့်ရှောက်မှုကို တစ်နေရာတည်းတွင် လွယ်ကူစွာ ရယူပါ။',
            home_hero_desc: 'ယုံကြည်စိတ်ချရသော ဆေးရုံများနှင့် အထူးကုဆရာဝန်များကို ရှာဖွေပြီး စက္ကန့်ပိုင်းအတွင်း ရက်ချိန်းရယူနိုင်ပါသည်။',
            home_cta_doctor: 'ဆရာဝန်ရှာဖွေရန်',
            home_cta_hospital: 'ဆေးရုံများကြည့်ရန်',
            home_stat_doctors: 'အထူးကုဆရာဝန်များ',
            home_stat_hospitals: 'မိတ်ဖက်ဆေးရုံများ',
            home_stat_care: 'အရေးပေါ်ဝန်ဆောင်မှု',
            home_hospitals_title: 'ထိပ်တန်းဆေးရုံများ',
            home_hospitals_sub: 'ခေတ်မီဆေးဘက်ဆိုင်ရာ ပစ္စည်းကိရိယာများဖြင့် ဝန်ဆောင်မှုပေးနေသော ဆေးရုံများ။',
            home_doctors_title: 'ကျွမ်းကျင်အထူးကုဆရာဝန်များ',
            home_doctors_sub: 'အတွေ့အကြုံရင့် အထူးကုဆရာဝန်ကြီးများနှင့် တိုင်ပင်ဆွေးနွေးနိုင်ပါသည်။',
            home_why_title: 'DAS ကို ဘာကြောင့် ရွေးချယ်သင့်သလဲ။',
            home_why_sub: 'လူနာများ၊ ဆရာဝန်များနှင့် ဆေးရုံဝန်ထမ်းများအတွက် လွယ်ကူမြန်ဆန်စေရန် တည်ဆောက်ထားပါသည်။',
            home_feat1_title: 'ကျွမ်းကျင်ဆရာဝန်များ',
            home_feat1_desc: 'အထူးပြုဘာသာရပ်၊ ကျား/မ နှင့် ဆွေးနွေးခနှုန်းထားများအလိုက် အလွယ်တကူ ရှာဖွေနိုင်ပါသည်။',
            home_feat2_title: 'ယုံကြည်စိတ်ချရသော ဆေးရုံများ',
            home_feat2_desc: 'တည်နေရာ၊ အဆင့်သတ်မှတ်ချက်နှင့် ၂၄/၇ အရေးပေါ်ဝန်ဆောင်မှုရှိသော ဆေးရုံ ၃၀ ကျော်ကို ကြည့်ရှုပါ။',
            home_feat3_title: 'လွယ်ကူမြန်ဆန်သော ချိန်းဆိုမှု',
            home_feat3_desc: 'အားလပ်သော နေ့ရက်နှင့် အချိန်ကို ရွေးချယ်ပြီး တိုကင်နံပါတ်နှင့် အီးမေးလ်အတည်ပြုချက် ရယူပါ။',
            home_emg_title: 'အရေးပေါ်ကျန်းမာရေးအကူအညီ လိုအပ်ပါသလား။',
            home_emg_desc: 'သင့်တည်နေရာနှင့် ရောဂါလက္ခဏာများကို ၂၄/၇ အရေးပေါ်ဆေးရုံများသို့ ချက်ချင်းပေးပို့နိုင်ပါသည်။',
            home_emg_btn: 'အရေးပေါ်အကူအညီတောင်းရန်',
            footer_rights: '© ၂၀၂၆ DAS Healthcare. မူပိုင်ခွင့်များအားလုံးရှိသည်။',
            footer_quick_links: 'အမြန်လင့်ခ်များ',
            footer_contact: 'ဆက်သွယ်ရန်',
            footer_address: '၁၂၃ မင်းလမ်း၊ ရန်ကုန်မြို့',

            // Find Doctor
            doc_page_title: 'အထူးကုဆရာဝန်ရှာဖွေရန်',
            doc_page_sub: 'အမည်၊ အထူးပြုမှု သို့မဟုတ် ဘွဲ့ဒီဂရီဖြင့် ရှာဖွေပြီး ရက်ချိန်းရယူပါ။',
            doc_filters: 'စစ်ထုတ်ရန်',
            doc_specialty: 'အထူးပြုမှုများ',
            doc_gender: 'လိင်',
            doc_all: 'အားလုံး',
            doc_male: 'ကျား',
            doc_female: 'မ',
            doc_search_ph: 'ဆရာဝန်အမည်၊ အထူးပြုမှုဖြင့် ရှာရန်...',
            doc_results_title: 'ဆရာဝန် ရှာဖွေမှုရလဒ်များ',
            doc_fee: 'ဆွေးနွေးခ',
            doc_experience: 'အတွေ့အကြုံ',
            doc_book_now: 'ချိန်းဆိုရန်',
            doc_load_more: 'ဆက်လက်ကြည့်ရှုရန်',
            doc_no_results: 'ဆရာဝန်များ မတွေ့ရှိပါ။',
            doc_login_required_title: 'သတိပေးချက်',
            doc_login_required_msg: 'ချိန်းဆိုမှုပြုလုပ်ရန် အကောင့်ဝင်ရန်လိုအပ်ပါသည်။',

            // Find Hospital
            hos_page_title: 'ဆေးရုံများရှာဖွေရန်',
            hos_page_sub: 'ဆေးရုံအမည် သို့မဟုတ် မြို့နယ်ဖြင့် ရှာဖွေပြီး ဝန်ဆောင်မှုများကို ကြည့်ရှုပါ။',
            hos_search_ph: 'ဆေးရုံအမည်ဖြင့် ရှာရန်...',
            hos_location_ph: 'မြို့နယ် သို့မဟုတ် ဒေသထည့်ပါ...',
            hos_search_btn: 'ရှာရန်',
            hos_location: 'တည်နေရာ',
            hos_specialty: 'အထူးပြုမှု',
            hos_contact: 'ဆက်သွယ်ရန်',
            hos_rating: 'အဆင့်သတ်မှတ်ချက်',
            hos_emg_yes: '၂၄/၇ အရေးပေါ်ဝန်ဆောင်မှုရှိသည်',
            hos_emg_no: 'ပုံမှန်ဝန်ဆောင်မှုသာ',
            hos_no_results: 'ဆေးရုံများ မတွေ့ရှိပါ။',
            hos_book_btn: 'ဤဆေးရုံတွင် ချိန်းဆိုရန်',

            // Emergency
            emg_title: 'အရေးပေါ်ကျန်းမာရေးအကူအညီ',
            emg_sub: 'လူနာ၏လက္ခဏာနှင့် တည်နေရာကို ၂၄/၇ အရေးပေါ်ဆေးရုံသို့ ချက်ချင်းပေးပို့ပါ။',
            emg_patient_name: 'လူနာအမည်',
            emg_patient_ph: 'လူနာအမည်ထည့်ပါ',
            emg_symptoms: 'ရောဂါလက္ခဏာများ ဖော်ပြပါ',
            emg_symptoms_ph: 'ဥပမာ - ရင်ဘတ်အောင့်ခြင်း၊ အသက်ရှူကျပ်ခြင်း',
            emg_hospital: 'အရေးပေါ်ဆေးရုံရွေးချယ်ပါ',
            emg_location_section: 'လူနာ၏တည်နေရာ',
            emg_share_loc: 'GPS ဖြင့် တည်နေရာရယူရန်',
            emg_loc_not_shared: 'တည်နေရာမရယူရသေးပါ — အထက်ပါခလုတ်ကိုနှိပ်ပါ သို့မဟုတ် အောက်တွင်လိပ်စာထည့်ပါ။',
            emg_division: 'တိုင်းဒေသကြီး / ပြည်နယ်',
            emg_township: 'မြို့နယ်',
            emg_street: 'လမ်းလိပ်စာ',
            emg_submit: 'အရေးပေါ်အကူအညီ ပေးပို့ရန်',
            emg_summary_title: 'ပေးပို့မည့်အချက်အလက် အကျဉ်းချုပ်',
            emg_summary_empty: 'အချက်အလက်များဖြည့်သွင်းပါက ဤနေရာတွင် ကြိုတင်မြင်ရပါမည်။',
            emg_back_home: 'ပင်မစာမျက်နှာသို့',

            // Auth
            auth_welcome_title: 'သင့်ကျန်းမာရေးအတွက် လုံခြုံမြန်ဆန်သော စနစ်။',
            auth_welcome_desc: 'ဆရာဝန်ချိန်းဆိုမှုများ၊ အချိန်ဇယားများနှင့် ဆေးရုံဝန်ဆောင်မှုများကို တစ်နေရာတည်းမှ စီမံခန့်ခွဲပါ။',
            auth_feat_1: 'ဆရာဝန်နှင့် ဆေးရုံ အမြန်ချိန်းဆိုနိုင်ခြင်း',
            auth_feat_2: 'တိုကင်နံပါတ်နှင့် အချိန်ဇယား စစ်ဆေးနိုင်ခြင်း',
            auth_feat_3: 'လူနာ၊ ဆရာဝန်နှင့် စီမံခန့်ခွဲသူ ပေါ်တယ်လ်များ',
            auth_tab_signin: 'အကောင့်ဝင်ရန်',
            auth_tab_signup: 'အကောင့်အသစ်ဖွင့်ရန်',
            auth_signin_title: 'ပြန်လည်ကြိုဆိုပါသည်',
            auth_signin_sub: 'ဆက်လက်အသုံးပြုရန် အီးမေးလ်နှင့် စကားဝှက်ထည့်ပါ။',
            auth_signup_title: 'အကောင့်အသစ်ပြုလုပ်ရန်',
            auth_signup_sub: 'ချိန်းဆိုမှုများပြုလုပ်ရန် လူနာအကောင့် စာရင်းသွင်းပါ။',
            auth_fullname: 'အမည်အပြည့်အစုံ',
            auth_email: 'အီးမေးလ်လိပ်စာ',
            auth_password: 'စကားဝှက်',
            auth_new_password: 'စကားဝှက်အသစ်',
            auth_confirm_password: 'စကားဝှက်အတည်ပြုပါ',
            auth_forgot: 'စကားဝှက်မေ့နေပါသလား?',
            auth_signin_btn: 'အကောင့်ဝင်ရန်',
            auth_signup_btn: 'စာရင်းသွင်းရန်',
            auth_verify_title: 'အီးမေးလ်အတည်ပြုရန်',
            auth_verify_sub: 'သင့်အီးမေးလ်သို့ ပေးပို့ထားသော ဂဏန်း ၆ လုံး OTP ကုဒ်ကို ထည့်သွင်းပါ။',
            auth_otp_label: 'ဂဏန်း ၆ လုံး OTP ကုဒ်',
            auth_verify_btn: 'အတည်ပြုရန်',
            auth_resend_otp: 'OTP ပြန်ပို့ရန်',
            auth_forgot_title: 'စကားဝှက်ပြန်လည်ရယူရန်',
            auth_forgot_sub: 'မှတ်ပုံတင်ထားသော အီးမေးလ်ထည့်ပါက အတည်ပြုကုဒ် ပေးပို့ပါမည်။',
            auth_send_code: 'အတည်ပြုကုဒ်ပို့ရန်',
            auth_reset_title: 'စကားဝှက်အသစ်သတ်မှတ်ရန်',
            auth_reset_sub: 'သင့်အကောင့်အတွက် လုံခြုံသော စကားဝှက်အသစ် ထည့်သွင်းပါ။',
            auth_reset_btn: 'စကားဝှက်ပြောင်းလဲရန်',
            auth_back_login: 'အကောင့်ဝင်ရန် စာမျက်နှာသို့',

            // Booking
            book_doctor_title: 'ဆရာဝန်နှင့် ချိန်းဆိုရန်',
            book_doctor_sub: 'ဆေးရုံ၊ နေ့ရက်နှင့် အားလပ်သော အချိန်ကို ရွေးချယ်ပါ။',
            book_hospital_title: 'ဆေးရုံတွင် ချိန်းဆိုရန်',
            book_hospital_sub: 'ဆရာဝန်၊ နေ့ရက်နှင့် အချိန်ကို ရွေးချယ်ပြီး အတည်ပြုပါ။',
            book_select_hospital: 'ဆေးရုံရွေးချယ်ပါ',
            book_select_doctor: 'ဆရာဝန်ရွေးချယ်ပါ',
            book_select_date: 'ချိန်းဆိုမည့်နေ့ရက်',
            book_select_time: 'အားလပ်သောအချိန်',
            book_patient_name: 'လူနာအမည်',
            book_symptoms: 'ရောဂါလက္ခဏာများ',
            book_token: 'တိုကင်နံပါတ်',
            book_confirm_btn: 'ချိန်းဆိုမှုအတည်ပြုရန်',
            book_view_my: 'ကျွန်ုပ်၏ချိန်းဆိုမှုများကြည့်ရန်',

            // My Appointments
            appt_title: 'ကျွန်ုပ်၏ ချိန်းဆိုမှုများ',
            appt_sub: 'ချိန်းဆိုထားသော ရက်ချိန်းများကို ကြည့်ရှုခြင်း၊ ရက်ပြောင်းခြင်း သို့မဟုတ် ဖျက်သိမ်းခြင်း ပြုလုပ်နိုင်ပါသည်။',
            appt_reschedule: 'အချိန်ပြောင်းရန်',
            appt_cancel: 'ဖျက်သိမ်းရန်',
            appt_empty: 'ချိန်းဆိုထားသော ရက်ချိန်းများ မရှိသေးပါ။',
            appt_book_cta: 'ဆရာဝန်ရှာပြီး ချိန်းဆိုရန်',

            // Profile
            prof_title: 'ကိုယ်ရေးအချက်အလက်',
            prof_sub: 'သင့်အမည်၊ ပရိုဖိုင်းပုံနှင့် ချိန်းဆိုမှုများကို စီမံခန့်ခွဲပါ။',
            prof_change_photo: 'ပုံပြောင်းရန်',
            prof_save: 'သိမ်းဆည်းရန်',
            prof_my_appointments: 'ကျွန်ုပ်၏ ချိန်းဆိုမှုများ',

            // Dashboards
            dash_doctor_title: 'ဆရာဝန် ဒက်ရှ်ဘုတ်',
            dash_hospital_title: 'ဆေးရုံစီမံခန့်ခွဲမှု ဒက်ရှ်ဘုတ်',
            dash_system_title: 'စနစ်စီမံခန့်ခွဲမှု ပေါ်တယ်လ်',
            dash_overview: 'အကျဉ်းချုပ်',
            dash_appointments: 'ချိန်းဆိုမှုများ',
            dash_history: 'လူနာမှတ်တမ်း',
            dash_doctors: 'ဆရာဝန်များ',
            dash_hospitals: 'ဆေးရုံများ',
            dash_emergencies: 'အရေးပေါ်တောင်းဆိုမှုများ',
            dash_add_availability: 'အချိန်ဇယားထည့်ရန်',
            dash_add_doctor: 'ဆရာဝန်အသစ်ထည့်ရန်',
            dash_add_hospital: 'ဆေးရုံများစီမံရန်',
            dash_add_admin: 'စီမံခန့်ခွဲသူထည့်ရန်',
            dash_total_doctors: 'စုစုပေါင်း ဆရာဝန်များ',
            dash_total_appointments: 'စုစုပေါင်း ချိန်းဆိုမှုများ',
            dash_total_emergencies: 'အရေးပေါ်တောင်းဆိုမှုများ',
            dash_total_hospitals: 'စုစုပေါင်း ဆေးရုံများ',
            dash_actions: 'လုပ်ဆောင်ချက်များ',
            dash_back: 'နောက်သို့',
            dash_edit: 'ပြင်ဆင်ရန်',
            dash_delete: 'ဖျက်ရန်',
            dash_save: 'သိမ်းဆည်းရန်',
            dash_view_appts: 'ချိန်းဆိုမှုကြည့်ရန်',
            dash_mark_done: 'ပြီးစီးပြီ',
            dash_close: 'ပိတ်ရန်',
            dash_no_data: 'အချက်အလက်မရှိပါ။'
        }
    };

    function getLang() {
        const saved = localStorage.getItem(STORAGE_KEY);
        return saved === 'my' || saved === 'en' ? saved : 'en';
    }

    function t(key, fallback) {
        const lang = getLang();
        return (DICTIONARY[lang] && DICTIONARY[lang][key]) || (DICTIONARY.en && DICTIONARY.en[key]) || fallback || key;
    }

    function applyTranslations(root) {
        const scope = root || document;
        const lang = getLang();
        document.documentElement.lang = lang;

        scope.querySelectorAll('[data-i18n]').forEach(function (el) {
            const key = el.getAttribute('data-i18n');
            if (key && DICTIONARY[lang] && DICTIONARY[lang][key] !== undefined) {
                el.textContent = DICTIONARY[lang][key];
            }
        });

        scope.querySelectorAll('[data-i18n-placeholder]').forEach(function (el) {
            const key = el.getAttribute('data-i18n-placeholder');
            if (key && DICTIONARY[lang] && DICTIONARY[lang][key] !== undefined) {
                el.setAttribute('placeholder', DICTIONARY[lang][key]);
            }
        });

        scope.querySelectorAll('[data-i18n-title]').forEach(function (el) {
            const key = el.getAttribute('data-i18n-title');
            if (key && DICTIONARY[lang] && DICTIONARY[lang][key] !== undefined) {
                el.setAttribute('title', DICTIONARY[lang][key]);
            }
        });

        document.querySelectorAll('.das-lang-btn').forEach(function (btn) {
            btn.classList.toggle('active', btn.getAttribute('data-lang') === lang);
        });
    }

    function setLang(lang) {
        if (lang !== 'en' && lang !== 'my') return;
        localStorage.setItem(STORAGE_KEY, lang);
        applyTranslations(document);
        window.dispatchEvent(new CustomEvent('das:langchange', { detail: { lang: lang } }));
    }

    function bindLanguageButtons() {
        document.querySelectorAll('.das-lang-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                setLang(btn.getAttribute('data-lang'));
            });
        });
    }

    function bindPasswordToggles() {
        document.querySelectorAll('[data-password-toggle]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const targetId = btn.getAttribute('data-password-toggle');
                const input = document.getElementById(targetId);
                if (!input) return;
                const isPwd = input.type === 'password';
                input.type = isPwd ? 'text' : 'password';
                const icon = btn.querySelector('i');
                if (icon) {
                    icon.classList.toggle('fa-eye', !isPwd);
                    icon.classList.toggle('fa-eye-slash', isPwd);
                }
            });
        });
    }

    function bindSidebarDrawer() {
        const sidebar = document.getElementById('dasSidebar');
        const backdrop = document.getElementById('dasSidebarBackdrop');
        const openBtn = document.getElementById('dasSidebarToggle');
        if (!sidebar) return;

        function closeDrawer() {
            sidebar.classList.remove('open');
            if (backdrop) backdrop.classList.remove('show');
            document.body.classList.remove('das-drawer-open');
        }

        if (openBtn) {
            openBtn.addEventListener('click', function () {
                const isOpen = sidebar.classList.toggle('open');
                if (backdrop) backdrop.classList.toggle('show', isOpen);
                document.body.classList.toggle('das-drawer-open', isOpen);
            });
        }

        if (backdrop) {
            backdrop.addEventListener('click', closeDrawer);
        }

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && sidebar.classList.contains('open')) {
                closeDrawer();
            }
        });

        window.addEventListener('resize', function () {
            if (window.innerWidth >= 992 && sidebar.classList.contains('open')) {
                closeDrawer();
            }
        });

        sidebar.querySelectorAll('.das-sidebar-link').forEach(function (link) {
            link.addEventListener('click', function () {
                const href = link.getAttribute('href') || '';
                if (href.startsWith('#')) {
                    sidebar.querySelectorAll('.das-sidebar-link').forEach(function (item) {
                        if ((item.getAttribute('href') || '').startsWith('#')) {
                            item.classList.remove('active');
                        }
                    });
                    link.classList.add('active');
                }
                closeDrawer();
            });
        });
    }

    /* ---------- Skeleton Loading System ---------- */
    function ensureTopBar() {
        let bar = document.getElementById('dasGlobalSkeletonBar');
        if (!bar) {
            bar = document.createElement('div');
            bar.id = 'dasGlobalSkeletonBar';
            bar.className = 'das-top-skeleton-bar';
            document.body.appendChild(bar);
        }
        return bar;
    }

    function setTopBar(active) {
        const bar = ensureTopBar();
        bar.classList.toggle('active', Boolean(active));
    }

    function buildDoctorCardsSkeleton(count) {
        let html = '';
        for (let i = 0; i < (count || 4); i++) {
            html += `
                <div class="col-md-6 das-skeleton-item">
                    <div class="das-doctor-card h-100">
                        <div class="das-doctor-head">
                            <div class="das-skeleton das-skeleton-avatar"></div>
                            <div class="flex-grow-1 d-flex flex-column gap-2">
                                <div class="d-flex gap-2">
                                    <div class="das-skeleton das-skeleton-badge"></div>
                                    <div class="das-skeleton das-skeleton-badge" style="width: 64px;"></div>
                                </div>
                                <div class="das-skeleton das-skeleton-line lg" style="width: 72%;"></div>
                                <div class="das-skeleton das-skeleton-line sm" style="width: 48%;"></div>
                            </div>
                        </div>
                        <div class="das-skeleton das-skeleton-line" style="width: 92%;"></div>
                        <div class="das-skeleton das-skeleton-line" style="width: 68%;"></div>
                        <div class="das-doctor-footer mt-auto">
                            <div class="d-flex flex-column gap-1" style="width: 110px;">
                                <div class="das-skeleton das-skeleton-line xs" style="width: 70%;"></div>
                                <div class="das-skeleton das-skeleton-line lg" style="width: 100%;"></div>
                            </div>
                            <div class="das-skeleton das-skeleton-btn"></div>
                        </div>
                    </div>
                </div>`;
        }
        return html;
    }

    function buildHospitalCardsSkeleton(count) {
        let html = '';
        for (let i = 0; i < (count || 6); i++) {
            html += `
                <div class="col-md-6 col-lg-4 das-skeleton-item">
                    <div class="das-card h-100 overflow-hidden d-flex flex-column">
                        <div class="das-skeleton das-skeleton-thumb"></div>
                        <div class="das-card-body d-flex flex-column gap-2 flex-grow-1">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <div class="das-skeleton das-skeleton-badge" style="width: 130px;"></div>
                                <div class="das-skeleton das-skeleton-badge" style="width: 52px;"></div>
                            </div>
                            <div class="das-skeleton das-skeleton-line lg mb-1" style="width: 78%;"></div>
                            <div class="das-skeleton das-skeleton-line sm" style="width: 88%;"></div>
                            <div class="das-skeleton das-skeleton-line sm" style="width: 72%;"></div>
                            <div class="das-skeleton das-skeleton-line sm mb-3" style="width: 64%;"></div>
                            <div class="das-skeleton das-skeleton-btn w-100 mt-auto"></div>
                        </div>
                    </div>
                </div>`;
        }
        return html;
    }

    function buildOptionTilesSkeleton(count) {
        let html = '';
        for (let i = 0; i < (count || 5); i++) {
            html += `
                <div class="das-skeleton-tile das-skeleton-item">
                    <div class="das-skeleton das-skeleton-line xs" style="width: 42%;"></div>
                    <div class="das-skeleton das-skeleton-line title" style="width: 56%;"></div>
                    <div class="das-skeleton das-skeleton-line xs" style="width: 48%;"></div>
                </div>`;
        }
        return html;
    }

    function buildTableRowsSkeleton(rows, cols) {
        const rCount = rows || 4;
        const cCount = cols || 3;
        const widths = ['68%', '54%', '76%', '46%', '62%', '80%'];
        let html = '';
        for (let r = 0; r < rCount; r++) {
            html += '<tr class="das-skeleton-item">';
            for (let c = 0; c < cCount; c++) {
                const w = widths[(r + c) % widths.length];
                html += `<td><div class="das-skeleton das-skeleton-line" style="width: ${w};"></div></td>`;
            }
            html += '</tr>';
        }
        return html;
    }

    function buildChatBubblesSkeleton(count) {
        const widths = ['62%', '48%', '74%', '55%'];
        let html = '';
        for (let i = 0; i < (count || 4); i++) {
            html += `
                <div class="p-3 rounded-3 border bg-white das-skeleton-item" style="max-width: ${widths[i % widths.length]};">
                    <div class="das-skeleton das-skeleton-line xs mb-2" style="width: 90px;"></div>
                    <div class="das-skeleton das-skeleton-line" style="width: 100%;"></div>
                </div>`;
        }
        return html;
    }

    function startAction(hostEl, triggerBtn, options) {
        setTopBar(true);
        const opts = options || {};
        if (triggerBtn) {
            triggerBtn.classList.add('das-btn-skeleton');
            if (!opts.keepEnabled) {
                triggerBtn.dataset.wasDisabled = triggerBtn.disabled ? '1' : '0';
                triggerBtn.disabled = true;
            }
        }
        if (hostEl) {
            hostEl.classList.add('das-skeleton-host');
            if (!hostEl.querySelector(':scope > .das-card-skeleton-overlay')) {
                const mask = document.createElement('div');
                mask.className = 'das-card-skeleton-overlay';
                const rows = opts.rows || 3;
                let linesHtml = `
                    <div class="d-flex align-items-center gap-3 mb-1">
                        <div class="das-skeleton das-skeleton-circle" style="width: 42px; height: 42px;"></div>
                        <div class="flex-grow-1 d-flex flex-column gap-2">
                            <div class="das-skeleton das-skeleton-line lg" style="width: 55%;"></div>
                            <div class="das-skeleton das-skeleton-line xs" style="width: 35%;"></div>
                        </div>
                    </div>`;
                for (let i = 0; i < rows; i++) {
                    linesHtml += `<div class="das-skeleton das-skeleton-line" style="height: 36px; border-radius: 10px;"></div>`;
                }
                linesHtml += `<div class="das-skeleton das-skeleton-btn w-100 mt-1" style="height: 44px;"></div>`;
                mask.innerHTML = linesHtml;
                hostEl.appendChild(mask);
            }
        }
    }

    function stopAction(hostEl, triggerBtn) {
        setTopBar(false);
        if (triggerBtn) {
            triggerBtn.classList.remove('das-btn-skeleton');
            if (triggerBtn.dataset.wasDisabled === '0') {
                triggerBtn.disabled = false;
            }
            delete triggerBtn.dataset.wasDisabled;
        }
        if (hostEl) {
            const mask = hostEl.querySelector(':scope > .das-card-skeleton-overlay');
            if (mask) mask.remove();
        }
    }

    function showPageSkeleton() {
        setTopBar(true);
        if (document.getElementById('dasPageSkeletonOverlay')) return;
        const overlay = document.createElement('div');
        overlay.id = 'dasPageSkeletonOverlay';
        overlay.className = 'das-page-skeleton-overlay';
        overlay.innerHTML = `
            <div class="das-page-skeleton-nav">
                <div class="d-flex align-items-center gap-2">
                    <div class="das-skeleton" style="width: 38px; height: 38px; border-radius: 10px;"></div>
                    <div class="das-skeleton das-skeleton-line lg" style="width: 140px;"></div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <div class="das-skeleton das-skeleton-badge" style="width: 84px;"></div>
                    <div class="das-skeleton das-skeleton-circle" style="width: 34px; height: 34px;"></div>
                </div>
            </div>
            <div class="das-page-skeleton-body">
                <div class="das-skeleton" style="height: 140px; border-radius: 16px;"></div>
                <div class="row g-3">
                    <div class="col-md-4"><div class="das-card p-4"><div class="das-skeleton das-skeleton-line lg mb-3" style="width: 60%;"></div><div class="das-skeleton das-skeleton-line mb-2"></div><div class="das-skeleton das-skeleton-line" style="width: 75%;"></div></div></div>
                    <div class="col-md-4"><div class="das-card p-4"><div class="das-skeleton das-skeleton-line lg mb-3" style="width: 60%;"></div><div class="das-skeleton das-skeleton-line mb-2"></div><div class="das-skeleton das-skeleton-line" style="width: 75%;"></div></div></div>
                    <div class="col-md-4"><div class="das-card p-4"><div class="das-skeleton das-skeleton-line lg mb-3" style="width: 60%;"></div><div class="das-skeleton das-skeleton-line mb-2"></div><div class="das-skeleton das-skeleton-line" style="width: 75%;"></div></div></div>
                </div>
            </div>`;
        document.body.appendChild(overlay);
    }

    function hidePageSkeleton() {
        setTopBar(false);
        const overlay = document.getElementById('dasPageSkeletonOverlay');
        if (overlay) overlay.remove();
    }

    function bindSyncSkeletonForms() {
        document.querySelectorAll('form[data-skeleton-sync]').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                if (event.defaultPrevented) return;
                const host = form.closest('.das-card, .das-auth-card, .modal-content') || form;
                const btn = event.submitter || form.querySelector('button[type="submit"]');
                startAction(host, btn, { keepEnabled: true });
            });
        });
    }

    function logout(redirectTo) {
        const target = redirectTo || '/DAS/Home';
        showPageSkeleton();
        fetch('/DAS/api/auth/logout', { method: 'POST' })
            .then(function (r) { return r.json().catch(function () { return { status: 'success' }; }); })
            .then(function () {
                window.location.href = target;
            })
            .catch(function () {
                hidePageSkeleton();
                window.location.href = target;
            });
    }

    function bindProfileImageUpload(options) {
        if (!options) return;
        const form = document.getElementById(options.formId);
        const input = document.getElementById(options.inputId);
        const preview = document.getElementById(options.previewId);
        if (!form || !input || !preview || !options.endpoint) return;

        input.addEventListener('change', function (e) {
            const file = e.target.files && e.target.files[0];
            if (file) {
                preview.src = URL.createObjectURL(file);
            }
        });

        form.addEventListener('submit', function (e) {
            e.preventDefault();
            if (!input.files || input.files.length === 0) {
                Notiflix.Notify.warning('Please select an image file first.');
                return;
            }
            const hostCard = form.closest('.das-card') || form;
            const submitBtn = form.querySelector('button[type="submit"]');
            DASSkeleton.startAction(hostCard, submitBtn, { rows: 2 });

            fetch(options.endpoint, {
                method: 'POST',
                body: new FormData(form)
            })
                .then(function (response) {
                    return response.json().catch(function () {
                        return { status: 'error', message: 'Invalid server response.' };
                    });
                })
                .then(function (data) {
                    DASSkeleton.stopAction(hostCard, submitBtn);
                    if (data && data.status === 'success') {
                        if (data.imagePath) {
                            preview.src = /^https?:\/\//i.test(data.imagePath)
                                ? data.imagePath
                                : data.imagePath + '?t=' + Date.now();
                        }
                        form.reset();
                        Notiflix.Report.success(
                            'Success',
                            data.message || 'Profile photo updated successfully.',
                            'OK'
                        );
                    } else {
                        Notiflix.Notify.failure((data && data.message) || 'Failed to upload profile photo.');
                    }
                })
                .catch(function () {
                    DASSkeleton.stopAction(hostCard, submitBtn);
                    Notiflix.Notify.failure('Network error while uploading profile photo.');
                });
        });
    }

    function applyRealtimeFilter(inputEl) {
        if (!inputEl) return;
        const targetSel = inputEl.getAttribute('data-das-realtime-search');
        if (!targetSel) return;
        const container = document.querySelector(targetSel);
        if (!container) return;

        const itemSel = inputEl.getAttribute('data-das-search-items') || ':scope > tr, :scope > .das-search-item';
        const query = (inputEl.value || '').trim().toLowerCase();
        const items = Array.from(container.querySelectorAll(itemSel)).filter(function (el) {
            return !el.classList.contains('das-realtime-empty') && !el.classList.contains('das-skeleton-item');
        });

        if (items.length === 1 && items[0].tagName === 'TR' && items[0].querySelector('td[colspan]')) {
            return;
        }

        let visibleCount = 0;
        items.forEach(function (item) {
            const text = (item.textContent || '').toLowerCase();
            const match = query === '' || text.indexOf(query) !== -1;
            item.classList.toggle('d-none', !match);
            if (match) visibleCount++;
        });

        const existingEmpty = container.querySelector(':scope > .das-realtime-empty');
        if (items.length > 0 && visibleCount === 0 && query !== '') {
            if (!existingEmpty) {
                const isTable = container.tagName === 'TBODY' || container.tagName === 'TABLE';
                const emptyEl = document.createElement(isTable ? 'tr' : 'div');
                emptyEl.className = isTable ? 'das-realtime-empty' : 'col-12 das-realtime-empty';
                if (isTable) {
                    const table = container.closest('table');
                    const colCount = (table && table.querySelectorAll('thead th').length) || 8;
                    emptyEl.innerHTML = `<td colspan="${colCount}" class="text-center text-muted py-4">${t('dash_no_data', 'No matching records found.')}</td>`;
                } else {
                    emptyEl.innerHTML = `<div class="das-empty-state py-4"><i class="fa-solid fa-magnifying-glass"></i><p class="mb-0 fw-semibold">${t('dash_no_data', 'No matching records found.')}</p></div>`;
                }
                container.appendChild(emptyEl);
            }
        } else if (existingEmpty) {
            existingEmpty.remove();
        }
    }

    function bindRealtimeSearch(root) {
        const scope = root || document;
        scope.querySelectorAll('[data-das-realtime-search]').forEach(function (inputEl) {
            if (inputEl.dataset.realtimeBound === '1') return;
            inputEl.dataset.realtimeBound = '1';
            inputEl.addEventListener('input', function () {
                applyRealtimeFilter(inputEl);
            });
            inputEl.addEventListener('search', function () {
                applyRealtimeFilter(inputEl);
            });
        });
    }

    window.DASSkeleton = {
        setTopBar: setTopBar,
        doctorCards: buildDoctorCardsSkeleton,
        hospitalCards: buildHospitalCardsSkeleton,
        optionTiles: buildOptionTilesSkeleton,
        tableRows: buildTableRowsSkeleton,
        chatBubbles: buildChatBubblesSkeleton,
        startAction: startAction,
        stopAction: stopAction,
        showPage: showPageSkeleton,
        hidePage: hidePageSkeleton
    };

    window.DASUI = {
        getLang: getLang,
        setLang: setLang,
        t: t,
        applyTranslations: applyTranslations,
        logout: logout,
        bindPasswordToggles: bindPasswordToggles,
        bindProfileImageUpload: bindProfileImageUpload,
        bindRealtimeSearch: bindRealtimeSearch,
        applyRealtimeFilter: applyRealtimeFilter
    };

    document.addEventListener('DOMContentLoaded', function () {
        bindLanguageButtons();
        bindPasswordToggles();
        bindSidebarDrawer();
        bindSyncSkeletonForms();
        bindRealtimeSearch(document);
        applyTranslations(document);
    });
})();
