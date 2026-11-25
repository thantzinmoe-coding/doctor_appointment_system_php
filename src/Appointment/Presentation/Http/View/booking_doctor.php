<?php
/** @var \App\Directory\Application\DTO\DoctorSummaryDto|null $doctorData */
/** @var string $profileImage */
/** @var list<int> $selected_hospital_id */
/** @var list<string> $selected_hospital_name */
/** @var int $doctor_id */
/** @var string $useremail */
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DAS Healthcare — Book Doctor Appointment</title>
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
                <a href="/DAS/doctor" class="das-btn das-btn-secondary das-btn-sm">
                    <i class="fa-solid fa-arrow-left"></i>
                    <span data-i18n="dash_back">Back</span>
                </a>
            </div>
        </div>
    </nav>

    <section class="das-page-header">
        <div class="container">
            <h1 data-i18n="book_doctor_title">Book Doctor Appointment</h1>
            <p data-i18n="book_doctor_sub">Choose a hospital, date, and available time slot for your consultation.</p>
        </div>
    </section>

    <div class="container pb-5" style="max-width: 960px;">
        <div class="das-card p-3 p-sm-4 p-md-5">
            <!-- Step Indicator -->
            <div class="das-stepper">
                <div class="das-step active" id="step-1">
                    <span class="das-step-num">1</span>
                    <span data-i18n="book_select_hospital">Hospital</span>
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

            <!-- Doctor Summary -->
            <div class="d-flex flex-column flex-sm-row align-items-center gap-3 gap-sm-4 p-3 p-sm-4 rounded-4 bg-light border mb-4 text-center text-sm-start">
                <img
                    id="doctor-img"
                    src="<?php echo htmlspecialchars(\App\Shared\Application\Support\MediaUrl::withCacheBuster($profileImage)); ?>"
                    onerror="this.src='/DAS/uploads/bx-user-circle.svg'"
                    alt="Doctor Image"
                    class="das-avatar-lg"
                >
                <div class="flex-grow-1">
                    <div class="d-flex flex-wrap justify-content-center justify-content-sm-start gap-2 mb-2">
                        <?php if ($doctorData !== null && $doctorData->jobType !== ''): ?>
                            <span class="das-badge das-badge-teal"><?php echo htmlspecialchars($doctorData->jobType); ?></span>
                        <?php endif; ?>
                        <?php if ($doctorData !== null): ?>
                            <span class="das-badge das-badge-slate"><?php echo number_format($doctorData->consultationFee); ?> MMK</span>
                        <?php endif; ?>
                    </div>
                    <h3 id="doctor" class="fw-bold mb-1">
                        <?php echo htmlspecialchars($doctorData !== null ? $doctorData->name : 'Doctor Name'); ?>
                    </h3>
                    <p class="small text-muted mb-0">
                        <?php echo htmlspecialchars($doctorData !== null ? $doctorData->profile : 'Doctor Profile'); ?>
                    </p>
                </div>
            </div>

            <!-- Step 1: Select Hospital -->
            <div class="mb-4">
                <label class="das-label fs-6 mb-2" data-i18n="book_select_hospital">1. Select Hospital</label>
                <?php if ($selected_hospital_name !== []): ?>
                    <div class="hospital-box das-option-grid" id="hospital">
                        <?php foreach ($selected_hospital_name as $index => $hospital_name): ?>
                            <div class="option-box das-option-tile" data-hospital-id="<?php echo htmlspecialchars((string) ($selected_hospital_id[$index] ?? '')); ?>">
                                <i class="fa-regular fa-hospital mb-1 opacity-75"></i>
                                <span class="hospital-name"><?php echo htmlspecialchars($hospital_name ?? 'Hospital Name'); ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="das-empty-state py-4">
                        <i class="fa-solid fa-hospital"></i>
                        <p class="mb-0">No hospital schedules configured for this doctor yet.</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Step 2: Select Date -->
            <div class="mb-4">
                <label class="das-label fs-6 mb-2" data-i18n="book_select_date">2. Appointment Date</label>
                <div class="date-box das-option-grid" id="date-box">
                    <div class="text-muted small py-2" style="grid-column: 1 / -1;">
                        Select a hospital above to load available dates.
                    </div>
                </div>
            </div>

            <!-- Step 3: Select Time -->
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

                <input type="hidden" name="doctor_id" id="doctor_id" value="<?php echo (int) $doctor_id; ?>">
                <input type="hidden" name="useremail" id="useremail" value="<?php echo $useremail; ?>">
                <input type="hidden" name="hospital_id" id="hospital_id" value="">
                <input type="hidden" name="appointment_date" id="appointment_date" value="">
                <input type="hidden" name="appointment_time" id="appointment_time" value="">

                <div id="message-box" class="mb-3"></div>

                <div class="row g-3 mt-2 flex-column-reverse flex-sm-row">
                    <div class="col-sm-6">
                        <button type="button" id="btnCancel" class="das-btn das-btn-secondary das-btn-lg w-100">
                            <i class="fa-solid fa-xmark"></i>
                            <span data-i18n="appt_cancel">Cancel</span>
                        </button>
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
    <script src="/DAS/assets/js/booking-doctor.js?v=9"></script>
</body>

</html>
