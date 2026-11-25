<?php
/** @var bool $isLoggedIn */
/** @var string $userEmail */
/** @var string $profileImage */
/** @var list<\App\Directory\Application\DTO\HospitalSummaryDto> $featuredHospitals */
/** @var list<\App\Directory\Application\DTO\DoctorSummaryDto> $featuredDoctors */
/** @var int $totalHospitals */
/** @var int $totalDoctors */
$activeNav = 'home';

$resolveUploadSrc = static function (?string $rawPath, string $fallback): string {
    return \App\Shared\Application\Support\MediaUrl::resolve($rawPath, $fallback);
};
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DAS Healthcare — Doctor Appointment System</title>
    <?php require dirname(__DIR__, 4) . '/Shared/Presentation/Http/View/head_assets.php'; ?>
</head>

<body>
    <?php require dirname(__DIR__, 4) . '/Shared/Presentation/Http/View/public_nav.php'; ?>

    <!-- Hero -->
    <section class="das-hero">
        <div class="container das-hero-content">
            <div class="row align-items-center g-4 g-lg-5">
                <div class="col-lg-7">
                    <span class="das-hero-pill">
                        <i class="fa-solid fa-shield-heart"></i>
                        <span data-i18n="home_badge">Trusted Digital Care Platform</span>
                    </span>
                    <h1 data-i18n="home_hero_title">Quality healthcare, right when you need it.</h1>
                    <p class="lead" data-i18n="home_hero_desc">
                        Discover verified hospitals, search specialist doctors across Myanmar, and book appointments effortlessly in seconds.
                    </p>
                    <div class="d-flex flex-column flex-sm-row flex-wrap gap-2 gap-sm-3">
                        <a href="/DAS/doctor" class="das-btn das-btn-lg bg-white text-dark fw-bold shadow">
                            <i class="fa-solid fa-user-doctor text-success"></i>
                            <span data-i18n="home_cta_doctor">Find a Doctor</span>
                        </a>
                        <a href="/DAS/hospital" class="das-btn das-btn-lg border border-white border-opacity-25 text-white" style="background: rgba(255,255,255,0.12);">
                            <i class="fa-solid fa-hospital"></i>
                            <span data-i18n="home_cta_hospital">Browse Hospitals</span>
                        </a>
                    </div>

                    <div class="das-hero-stats">
                        <div class="das-hero-stat">
                            <strong><?php echo (int) $totalDoctors; ?></strong>
                            <span data-i18n="home_stat_doctors">Specialists</span>
                        </div>
                        <div class="das-hero-stat">
                            <strong><?php echo (int) $totalHospitals; ?></strong>
                            <span data-i18n="home_stat_hospitals">Partner Hospitals</span>
                        </div>
                        <div class="das-hero-stat">
                            <strong>24/7</strong>
                            <span data-i18n="home_stat_care">Emergency Access</span>
                        </div>
                    </div>
                </div>

                <div class="col-lg-5 d-none d-lg-block">
                    <div class="das-card p-4 text-dark border-0 shadow-lg" style="background: rgba(255,255,255,0.97);">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <span class="das-badge das-badge-teal">
                                <i class="fa-solid fa-bolt"></i> Quick Care Access
                            </span>
                            <span class="text-muted small">DAS Portal</span>
                        </div>
                        <div class="d-flex flex-column gap-3">
                            <a href="/DAS/doctor" class="p-3 rounded-3 border bg-light d-flex align-items-center gap-3 text-decoration-none text-dark">
                                <span class="das-kpi-icon teal"><i class="fa-solid fa-stethoscope"></i></span>
                                <div class="flex-grow-1">
                                    <div class="fw-bold" data-i18n="nav_doctors">Find Doctors</div>
                                    <div class="small text-muted" data-i18n="home_feat1_desc">Filter by specialty, gender, and fees.</div>
                                </div>
                                <i class="fa-solid fa-chevron-right text-muted"></i>
                            </a>
                            <a href="/DAS/hospital" class="p-3 rounded-3 border bg-light d-flex align-items-center gap-3 text-decoration-none text-dark">
                                <span class="das-kpi-icon info"><i class="fa-solid fa-hospital"></i></span>
                                <div class="flex-grow-1">
                                    <div class="fw-bold" data-i18n="nav_hospitals">Find Hospitals</div>
                                    <div class="small text-muted" data-i18n="home_feat2_desc">Browse hospitals with ratings &amp; 24/7 care.</div>
                                </div>
                                <i class="fa-solid fa-chevron-right text-muted"></i>
                            </a>
                            <a href="/DAS/emergency" class="p-3 rounded-3 border border-danger-subtle bg-danger bg-opacity-10 d-flex align-items-center gap-3 text-decoration-none text-danger">
                                <span class="das-kpi-icon danger"><i class="fa-solid fa-truck-medical"></i></span>
                                <div class="flex-grow-1">
                                    <div class="fw-bold" data-i18n="nav_emergency">Emergency</div>
                                    <div class="small text-danger-emphasis" data-i18n="home_emg_btn">Open Emergency Request</div>
                                </div>
                                <i class="fa-solid fa-chevron-right"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Featured Hospitals -->
    <section class="das-section">
        <div class="container">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-4 gap-2">
                <div>
                    <h2 class="das-section-title" data-i18n="home_hospitals_title">Featured Hospitals</h2>
                    <p class="das-section-subtitle mb-0" data-i18n="home_hospitals_sub">Top-rated hospitals equipped with modern clinical facilities.</p>
                </div>
                <a href="/DAS/hospital" class="das-btn das-btn-soft das-btn-sm">
                    <span data-i18n="home_cta_hospital">Browse Hospitals</span>
                    <i class="fa-solid fa-arrow-right"></i>
                </a>
            </div>

            <div class="row g-4">
                <?php if ($featuredHospitals !== []): ?>
                    <?php foreach ($featuredHospitals as $hospital): ?>
                        <?php $hosImg = $resolveUploadSrc($hospital->profileImage, '/DAS/uploads/hospital1.jpg'); ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="das-card das-card-hover h-100 d-flex flex-column overflow-hidden">
                                <img
                                    src="<?php echo htmlspecialchars($hosImg); ?>"
                                    onerror="this.src='/DAS/uploads/hospital1.jpg'"
                                    alt="<?php echo htmlspecialchars($hospital->name); ?>"
                                    class="das-hospital-thumb"
                                >
                                <div class="das-card-body d-flex flex-column flex-grow-1">
                                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                                        <span class="das-badge das-badge-teal">
                                            <i class="fa-solid fa-location-dot"></i>
                                            <?php echo htmlspecialchars($hospital->location); ?>
                                        </span>
                                        <div class="d-flex align-items-center gap-1">
                                            <?php if ((int) ($hospital->emergencyServices ?? 0) === 1): ?>
                                                <span class="das-badge das-badge-danger"><i class="fa-solid fa-truck-medical"></i> 24/7</span>
                                            <?php endif; ?>
                                            <?php if ($hospital->rating !== null): ?>
                                                <span class="das-badge das-badge-warning"><i class="fa-solid fa-star"></i> <?php echo number_format($hospital->rating, 1); ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <h5 class="fw-bold mb-2"><?php echo htmlspecialchars($hospital->name); ?></h5>
                                    <?php if (!empty($hospital->specialty)): ?>
                                        <p class="text-muted small mb-2">
                                            <i class="fa-solid fa-stethoscope me-1 text-success"></i>
                                            <?php echo htmlspecialchars((string) $hospital->specialty); ?>
                                        </p>
                                    <?php endif; ?>
                                    <?php if (!empty($hospital->contact)): ?>
                                        <p class="text-muted small mb-3">
                                            <i class="fa-solid fa-phone me-1 text-success"></i>
                                            <?php echo htmlspecialchars((string) $hospital->contact); ?>
                                        </p>
                                    <?php endif; ?>
                                    <div class="mt-auto pt-2">
                                        <?php if ($isLoggedIn): ?>
                                            <form method="POST" action="/DAS/booking-hospital" class="m-0">
                                                <input type="hidden" name="hospital_id" value="<?php echo (int) $hospital->hospitalId; ?>">
                                                <input type="hidden" name="email" value="<?php echo htmlspecialchars($userEmail); ?>">
                                                <button type="submit" class="das-btn das-btn-soft das-btn-sm w-100">
                                                    <i class="fa-regular fa-calendar-check"></i>
                                                    <span data-i18n="hos_book_btn">Book at Hospital</span>
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <a href="/DAS/hospital" class="das-btn das-btn-soft das-btn-sm w-100">
                                                <i class="fa-regular fa-hospital"></i>
                                                <span data-i18n="home_cta_hospital">Browse Hospitals</span>
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-12">
                        <div class="das-empty-state" data-i18n="hos_no_results">No hospitals found.</div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Featured Specialists -->
    <section class="das-section bg-white border-top border-bottom">
        <div class="container">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-4 gap-2">
                <div>
                    <h2 class="das-section-title" data-i18n="home_doctors_title">Experienced Specialists</h2>
                    <p class="das-section-subtitle mb-0" data-i18n="home_doctors_sub">Consult with qualified physicians across major medical specialties.</p>
                </div>
                <a href="/DAS/doctor" class="das-btn das-btn-soft das-btn-sm">
                    <span data-i18n="home_cta_doctor">Find a Doctor</span>
                    <i class="fa-solid fa-arrow-right"></i>
                </a>
            </div>

            <div class="row g-4">
                <?php if ($featuredDoctors !== []): ?>
                    <?php foreach ($featuredDoctors as $doctor): ?>
                        <?php $docImg = $resolveUploadSrc($doctor->profileImage, '/DAS/uploads/bx-user-circle.svg'); ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="das-card das-card-hover h-100 d-flex flex-column overflow-hidden">
                                <img
                                    src="<?php echo htmlspecialchars($docImg); ?>"
                                    onerror="this.src='/DAS/uploads/bx-user-circle.svg'"
                                    alt="<?php echo htmlspecialchars($doctor->name); ?>"
                                    class="das-doctor-portrait"
                                >
                                <div class="das-card-body d-flex flex-column flex-grow-1">
                                    <div class="d-flex flex-wrap align-items-center gap-1 mb-2">
                                        <?php if ($doctor->jobType !== ''): ?>
                                            <span class="das-badge das-badge-teal"><?php echo htmlspecialchars($doctor->jobType); ?></span>
                                        <?php endif; ?>
                                        <?php if ($doctor->credential !== ''): ?>
                                            <span class="das-badge das-badge-slate"><?php echo htmlspecialchars($doctor->credential); ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <h5 class="fw-bold mb-1"><?php echo htmlspecialchars($doctor->name); ?></h5>
                                    <?php if ($doctor->profile !== ''): ?>
                                        <p class="text-muted small mb-3"><?php echo htmlspecialchars($doctor->profile); ?></p>
                                    <?php endif; ?>
                                    <div class="mt-auto pt-2 border-top d-flex align-items-center justify-content-between gap-2 flex-wrap">
                                        <div>
                                            <span class="das-fee-label" data-i18n="doc_fee">Consultation Fee</span>
                                            <span class="das-fee-value"><?php echo number_format($doctor->consultationFee); ?> MMK</span>
                                        </div>
                                        <?php if ($isLoggedIn): ?>
                                            <form method="POST" action="/DAS/booking-doctor" class="m-0">
                                                <input type="hidden" name="doctor_id" value="<?php echo (int) $doctor->doctorId; ?>">
                                                <input type="hidden" name="email" value="<?php echo htmlspecialchars($userEmail); ?>">
                                                <button type="submit" class="das-btn das-btn-primary das-btn-sm">
                                                    <i class="fa-regular fa-calendar-plus"></i>
                                                    <span data-i18n="doc_book_now">Book Appointment</span>
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <a href="/DAS/doctor" class="das-btn das-btn-soft das-btn-sm">
                                                <i class="fa-solid fa-user-doctor"></i>
                                                <span data-i18n="home_cta_doctor">Find a Doctor</span>
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-12">
                        <div class="das-empty-state" data-i18n="doc_no_results">No doctors found.</div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Why Choose DAS -->
    <section class="das-section">
        <div class="container">
            <div class="text-center mx-auto mb-5" style="max-width: 640px;">
                <h2 class="das-section-title" data-i18n="home_why_title">Why Choose DAS Healthcare?</h2>
                <p class="das-section-subtitle mb-0" data-i18n="home_why_sub">Built for patients, doctors, and hospital teams to coordinate care seamlessly.</p>
            </div>

            <div class="row g-4">
                <div class="col-md-6 col-lg-4">
                    <div class="das-card h-100 p-4">
                        <div class="das-kpi-icon teal mb-3"><i class="fa-solid fa-user-doctor"></i></div>
                        <h5 class="fw-bold mb-2" data-i18n="home_feat1_title">Verified Specialists</h5>
                        <p class="text-muted small mb-0" data-i18n="home_feat1_desc">Filter doctors by specialty, gender, credentials, and transparent consultation fees.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4">
                    <div class="das-card h-100 p-4">
                        <div class="das-kpi-icon info mb-3"><i class="fa-solid fa-hospital"></i></div>
                        <h5 class="fw-bold mb-2" data-i18n="home_feat2_title">Trusted Hospitals</h5>
                        <p class="text-muted small mb-0" data-i18n="home_feat2_desc">Browse 30+ partner hospitals with ratings, locations, and 24/7 emergency indicators.</p>
                    </div>
                </div>
                <div class="col-md-12 col-lg-4">
                    <div class="das-card h-100 p-4">
                        <div class="das-kpi-icon emerald mb-3"><i class="fa-solid fa-calendar-check"></i></div>
                        <h5 class="fw-bold mb-2" data-i18n="home_feat3_title">Instant Slot Booking</h5>
                        <p class="text-muted small mb-0" data-i18n="home_feat3_desc">Pick available days and time slots with automatic token assignment and email confirmation.</p>
                    </div>
                </div>
            </div>

            <!-- Emergency CTA -->
            <div class="das-emergency-banner mt-5">
                <div>
                    <span class="das-badge das-badge-danger mb-2">
                        <i class="fa-solid fa-circle-exclamation"></i> 24/7 Dispatch
                    </span>
                    <h3 class="fw-bold text-dark mb-1" data-i18n="home_emg_title">Need urgent medical assistance?</h3>
                    <p class="text-muted mb-0" data-i18n="home_emg_desc">Submit an emergency request with your live location directly to 24/7 emergency-ready hospitals.</p>
                </div>
                <a href="/DAS/emergency" class="das-btn das-btn-danger das-btn-lg">
                    <i class="fa-solid fa-truck-medical"></i>
                    <span data-i18n="home_emg_btn">Open Emergency Request</span>
                </a>
            </div>
        </div>
    </section>

    <?php require dirname(__DIR__, 4) . '/Shared/Presentation/Http/View/public_footer.php'; ?>
</body>

</html>
