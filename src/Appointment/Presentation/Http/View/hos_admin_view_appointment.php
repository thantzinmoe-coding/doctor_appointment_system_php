<?php
/** @var list<\App\Appointment\Application\DTO\AppointmentItemDto> $appointments */
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DAS Hospital Admin — Doctor Appointments</title>
    <?php require dirname(__DIR__, 4) . '/Shared/Presentation/Http/View/head_assets.php'; ?>
</head>

<body>
    <nav class="das-navbar navbar navbar-expand-lg">
        <div class="container">
            <a class="das-brand" href="/DAS/adminDashboard-hospital">
                <span class="das-brand-mark"><i class="fa-solid fa-hospital"></i></span>
                <span>DAS Hospital Admin</span>
            </a>
            <div class="das-nav-actions">
                <div class="das-lang-toggle" role="group" aria-label="Language switcher">
                    <button type="button" class="das-lang-btn active" data-lang="en">EN</button>
                    <button type="button" class="das-lang-btn" data-lang="my">မြန်မာ</button>
                </div>
                <a href="/DAS/adminDashboard-hospital" class="das-btn das-btn-secondary das-btn-sm">
                    <i class="fa-solid fa-arrow-left"></i>
                    <span data-i18n="dash_back">Back to Dashboard</span>
                </a>
            </div>
        </div>
    </nav>

    <section class="das-page-header">
        <div class="container">
            <h1 data-i18n="dash_appointments">Doctor Appointments</h1>
            <p>Booked consultations scheduled with this doctor at your hospital.</p>
        </div>
    </section>

    <div class="container pb-5">
        <?php if ($appointments !== []): ?>
            <div class="das-table-wrap">
                <div class="das-table-header">
                    <div class="d-flex align-items-center gap-2">
                        <h6 class="fw-bold mb-0">Appointment Schedule</h6>
                        <span class="das-badge das-badge-teal"><?php echo count($appointments); ?> total</span>
                    </div>
                    <div class="das-input-group" style="min-width: 220px;">
                        <i class="fa-solid fa-magnifying-glass das-input-icon"></i>
                        <input
                            type="search"
                            id="hosAdminApptsSearch"
                            class="form-control form-control-sm das-input-with-icon"
                            placeholder="Search patients, email, date..."
                            data-das-realtime-search="#hosAdminApptsTbody"
                            autocomplete="off"
                        >
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table das-table">
                        <thead>
                            <tr>
                                <th>Doctor</th>
                                <th>Patient Name</th>
                                <th>Email</th>
                                <th>Date</th>
                                <th>Start Time</th>
                                <th>End Time</th>
                                <th>Symptoms</th>
                            </tr>
                        </thead>
                        <tbody id="hosAdminApptsTbody">
                            <?php foreach ($appointments as $row): ?>
                                <tr>
                                    <td class="fw-semibold"><?= htmlspecialchars($row->doctorName) ?></td>
                                    <td><?= htmlspecialchars($row->patientName) ?></td>
                                    <td class="text-muted"><?= htmlspecialchars($row->userEmail) ?></td>
                                    <td><?= htmlspecialchars($row->appointmentDate) ?></td>
                                    <td><span class="das-badge das-badge-teal"><?= htmlspecialchars($row->startTime) ?></span></td>
                                    <td><span class="das-badge das-badge-slate"><?= htmlspecialchars($row->endTime) ?></span></td>
                                    <td><?= htmlspecialchars($row->symptoms) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php else: ?>
            <div class="das-empty-state">
                <i class="fa-regular fa-calendar-xmark"></i>
                <h5 class="fw-bold text-dark mb-1" data-i18n="dash_no_data">No appointments found.</h5>
                <p class="small mb-3">There are currently no booked appointments for this doctor.</p>
                <a href="/DAS/adminDashboard-hospital" class="das-btn das-btn-primary das-btn-sm">
                    <i class="fa-solid fa-arrow-left"></i> Back to Dashboard
                </a>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/DAS/assets/js/das-ui.js?v=9"></script>
</body>

</html>
