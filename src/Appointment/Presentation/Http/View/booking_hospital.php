<?php
/** @var \App\Directory\Application\DTO\HospitalSummaryDto|null $hospitalData */
/** @var string $profileImage */
/** @var list<int> $selected_doctor_id */
/** @var list<string> $selected_doctor_name */
/** @var int $hospital_id */
/** @var string $useremail */
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DAS Healthcare — Book at Hospital</title>
    <?php require dirname(__DIR__, 4) . '/Shared/Presentation/Http/View/head_assets.php'; ?>
</head>

<body>
    <nav class="das-navbar navbar navbar-expand-lg">
        <div class="container">
            <a class="das-brand" href="/DAS/Home">
                <span class="das-brand-mark"><i class="fa-solid fa-heart-pulse"></i></span>
                <span>DAS <span class="das-brand-sub" data-i18n="brand_tagline">Healthcare Made Simple</span></span>
            </a>
            <div class="das-nav-actions">
                <div class="das-lang-toggle" role="group" aria-label="Language switcher">
                    <button type="button" class="das-lang-btn active" data-lang="en">EN</button>
                    <button type="button" class="das-lang-btn" data-lang="my">မြန်မာ</button>
                </div>
                <a href="/DAS/hospital" class="das-btn das-btn-secondary das-btn-sm">
                    <i class="fa-solid fa-arrow-left"></i>
                    <span data-i18n="dash_back">Back</span>
                </a>
            </div>
        </div>
    </nav>

    <section class="das-page-header">
        <div class="container">
            <h1 data-i18n="book_hospital_title">Book at Hospital</h1>
            <p data-i18n="book_hospital_sub">Choose a specialist doctor, available date, and consultation time.</p>
        </div>
    </section>

    <div class="container pb-5" style="max-width: 960px;">
        <div class="das-card p-3 p-sm-4 p-md-5">
            <!-- Stepper -->
            <div class="das-stepper">
                <div class="das-step active" id="step-1">
                    <span class="das-step-num">1</span>
                    <span data-i18n="book_select_doctor">Doctor</span>
                </div>
                <div class="das-step" id="step-2">
                    <span class="das-step-num">2</span>
                    <span data-i18n="book_select_date">Date</span>
                </div>
                <div class="das-step" id="step-3">
                    <span class="das-step-num">3</span>
                    <span data-i18n="book_select_time">Time</span>
                </div>
                <div class="das-step" id="step-4">
                    <span class="das-step-num">4</span>
                    <span data-i18n="book_confirm_btn">Confirm</span>
                </div>
            </div>

            <!-- Hospital Info Card -->
            <div class="p-3 p-sm-4 rounded-4 bg-light border mb-4">
                <div class="d-flex flex-column flex-sm-row align-items-center gap-3 gap-sm-4 text-center text-sm-start mb-3">
                    <img
                        id="hospital-img"
                        src="<?php echo htmlspecialchars(\App\Shared\Application\Support\MediaUrl::withCacheBuster($profileImage)); ?>"
                        onerror="this.src='/DAS/assets/images/hospital1.jpg'"
                        alt="Hospital Image"
                        class="das-avatar-lg"
                    >
                    <div class="flex-grow-1">
                        <div class="d-flex flex-wrap justify-content-center justify-content-sm-start gap-2 mb-2">
                            <span class="das-badge das-badge-warning">
                                <i class="fa-solid fa-star"></i>
                                <?php echo htmlspecialchars($hospitalData !== null && $hospitalData->rating !== null ? (string) $hospitalData->rating : '—'); ?>
                            </span>
                            <?php if ($hospitalData !== null && $hospitalData->emergencyServices === 1): ?>
                                <span class="das-badge das-badge-danger"><i class="fa-solid fa-truck-medical"></i> 24/7 Emergency</span>
                            <?php endif; ?>
                        </div>
                        <h3 id="hospital" class="fw-bold mb-1">
                            <?php echo htmlspecialchars($hospitalData !== null ? $hospitalData->name : 'Hospital Name'); ?>
                        </h3>
                        <p class="small text-muted mb-0">
                            <i class="fa-solid fa-location-dot me-1 text-success"></i>
                            <?php echo htmlspecialchars($hospitalData !== null ? $hospitalData->location : 'Location'); ?>
                        </p>
                    </div>
                </div>

                <div class="row g-2 small">
                    <div class="col-md-6">
                        <div class="p-2 px-3 bg-white rounded-3 border">
                            <span class="text-muted me-1" data-i18n="hos_specialty">Specialty:</span>
                            <strong><?php echo htmlspecialchars($hospitalData !== null ? ($hospitalData->specialty ?? '—') : '—'); ?></strong>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="p-2 px-3 bg-white rounded-3 border">
                            <span class="text-muted me-1" data-i18n="hos_contact">Contact:</span>
                            <strong><?php echo htmlspecialchars($hospitalData !== null ? ($hospitalData->contact ?? '—') : '—'); ?></strong>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Step 1: Select Doctor -->
            <div class="mb-4">
                <label class="das-label fs-6 mb-2" data-i18n="book_select_doctor">1. Select Doctor</label>
                <?php if ($selected_doctor_name !== []): ?>
                    <div class="doctor-box das-option-grid" id="doctor">
                        <?php foreach ($selected_doctor_name as $index => $doctor_name): ?>
                            <div class="option-box das-option-tile" data-doctor-id="<?php echo htmlspecialchars((string) ($selected_doctor_id[$index] ?? '')); ?>">
                                <i class="fa-solid fa-user-doctor mb-1 opacity-75"></i>
                                <span class="doctor-name"><?php echo htmlspecialchars($doctor_name ?? 'Doctor Name'); ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="das-empty-state py-4">
                        <i class="fa-solid fa-user-doctor"></i>
                        <p class="mb-0">No doctors currently scheduled at this hospital.</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Step 2: Date -->
            <div class="mb-4">
                <label class="das-label fs-6 mb-2" data-i18n="book_select_date">2. Appointment Date</label>
                <div class="date-box das-option-grid" id="date-box">
                    <div class="text-muted small py-2" style="grid-column: 1 / -1;">
                        Select a doctor above to load available dates.
                    </div>
                </div>
            </div>

            <!-- Step 3: Time -->
            <div class="mb-4">
                <label class="das-label fs-6 mb-2" data-i18n="book_select_time">3. Available Time Slot</label>
                <div class="time-box das-option-grid" id="time-box">
                    <div class="text-muted small py-2" style="grid-column: 1 / -1;">
                        Select a date above to see time slots.
                    </div>
                </div>
            </div>

            <!-- Step 4: Patient Details -->
            <form id="booking-form" class="pt-3 border-top">
                <div class="row g-3 mb-3">
                    <div class="col-md-12">
                        <label for="patient_name" class="das-label" data-i18n="book_patient_name">Patient Name</label>
                        <input type="text" class="form-control" name="patient_name" id="patient_name" required placeholder="Enter patient's full name">
                    </div>
                    <div class="col-md-12">
                        <label for="symptoms" class="das-label" data-i18n="book_symptoms">Symptoms / Reason for Visit</label>
                        <textarea class="form-control" name="symptoms" id="symptoms" rows="3" required placeholder="Briefly describe symptoms or consultation reason"></textarea>
                    </div>
                </div>

                <input type="hidden" name="hospital_id" id="hospital_id" value="<?php echo (int) $hospital_id; ?>">
                <input type="hidden" name="useremail" id="useremail" value="<?php echo $useremail; ?>">
                <input type="hidden" name="doctor_id" id="doctor_id" value="">
                <input type="hidden" name="appointment_date" id="appointment_date" value="">
                <input type="hidden" name="appointment_time" id="appointment_time" value="">
                <div id="message-box" class="mb-3"></div>

                <div class="row g-3 mt-2 flex-column-reverse flex-sm-row">
                    <div class="col-sm-6">
                        <a href="/DAS/hospital" id="btnCancel" class="das-btn das-btn-secondary das-btn-lg w-100">
                            <i class="fa-solid fa-xmark"></i>
                            <span data-i18n="appt_cancel">Cancel</span>
                        </a>
                    </div>
                    <div class="col-sm-6">
                        <button type="submit" class="das-btn das-btn-primary das-btn-lg w-100">
                            <i class="fa-solid fa-check"></i>
                            <span data-i18n="book_confirm_btn">Confirm Appointment</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/notiflix@3.2.7/dist/notiflix-aio-3.2.7.min.js"></script>
    <script src="/DAS/assets/js/das-ui.js?v=9"></script>
    <script src="/DAS/assets/js/booking-hospital.js?v=9"></script>
</body>

</html>
