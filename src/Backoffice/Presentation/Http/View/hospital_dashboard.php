<?php
/** @var int $hospitalId */
/** @var int $totalDoctors */
/** @var int $totalAppointments */
/** @var int $totalEmergencies */
/** @var list<array<string, mixed>> $doctors */
/** @var list<array<string, mixed>> $emergencyRequests */
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DAS Hospital Admin — Dashboard</title>
    <?php require dirname(__DIR__, 4) . '/Shared/Presentation/Http/View/head_assets.php'; ?>
</head>

<body>
    <div class="das-shell">
        <div class="das-sidebar-backdrop" id="dasSidebarBackdrop"></div>

        <aside class="das-sidebar" id="dasSidebar">
            <div class="das-sidebar-brand">
                <span class="das-brand-mark"><i class="fa-solid fa-hospital"></i></span>
                <span>Hospital Portal</span>
            </div>

            <nav class="das-sidebar-nav">
                <a href="#overview" class="das-sidebar-link active">
                    <i class="fa-solid fa-table-cells-large"></i>
                    <span data-i18n="dash_overview">Overview</span>
                </a>
                <a href="/DAS/add-doctor-availability" class="das-sidebar-link">
                    <i class="fa-solid fa-calendar-plus"></i>
                    <span data-i18n="dash_add_availability">Add Availability</span>
                </a>
                <button type="button" class="das-sidebar-link text-danger" data-bs-toggle="modal" data-bs-target="#emergencyModal">
                    <i class="fa-solid fa-truck-medical"></i>
                    <span data-i18n="dash_emergencies">Emergency Requests</span>
                </button>
            </nav>

            <div class="das-sidebar-footer">
                <button type="button" onclick="DASUI.logout('/DAS/Home')" class="das-sidebar-link text-danger">
                    <i class="fa-solid fa-arrow-right-from-bracket"></i>
                    <span data-i18n="nav_logout">Sign Out</span>
                </button>
            </div>
        </aside>

        <div class="das-main">
            <header class="das-topbar">
                <div class="d-flex align-items-center gap-3">
                    <button type="button" id="dasSidebarToggle" class="das-btn das-btn-secondary das-btn-sm d-lg-none">
                        <i class="fa-solid fa-bars"></i>
                    </button>
                    <h5 class="fw-bold mb-0" data-i18n="dash_hospital_title">Hospital Admin Dashboard</h5>
                </div>

                <div class="d-flex align-items-center gap-2">
                    <div class="das-lang-toggle" role="group" aria-label="Language switcher">
                        <button type="button" class="das-lang-btn active" data-lang="en">EN</button>
                        <button type="button" class="das-lang-btn" data-lang="my">မြန်မာ</button>
                    </div>
                    <a href="/DAS/add-doctor-availability" class="das-btn das-btn-primary das-btn-sm">
                        <i class="fa-solid fa-plus"></i>
                        <span class="d-none d-sm-inline" data-i18n="dash_add_availability">Add Availability</span>
                    </a>
                </div>
            </header>

            <div class="das-content" id="overview">
                <!-- Hospital Profile & Photo Upload Card -->
                <div class="das-card p-3 p-sm-4 mb-4">
                    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                        <div class="d-flex align-items-center gap-3 min-w-0">
                            <img
                                src="<?php echo htmlspecialchars(\App\Shared\Application\Support\MediaUrl::withCacheBuster($hospitalProfileImage)); ?>"
                                onerror="this.src='/DAS/uploads/hospital1.jpg'"
                                alt="Hospital Profile"
                                id="hospitalProfilePreview"
                                class="das-avatar-lg flex-shrink-0"
                                style="width: 84px; height: 84px;"
                            >
                            <div class="min-w-0">
                                <?php if ($hospitalLocation !== ''): ?>
                                    <span class="das-badge das-badge-teal mb-1"><i class="fa-solid fa-location-dot me-1"></i><?php echo htmlspecialchars($hospitalLocation); ?></span>
                                <?php endif; ?>
                                <h5 class="fw-bold mb-1 text-break"><?php echo htmlspecialchars($hospitalName); ?></h5>
                                <p class="small text-muted mb-0" data-i18n="prof_change_photo">Change Photo</p>
                            </div>
                        </div>

                        <form id="hospitalPhotoForm" enctype="multipart/form-data" class="d-flex flex-column flex-sm-row align-items-stretch align-items-sm-center gap-2">
                            <input
                                type="file"
                                name="profile_image"
                                id="hospitalPhotoInput"
                                class="form-control form-control-sm"
                                accept="image/jpeg,image/png,image/gif,image/webp"
                                required
                            >
                            <button type="submit" class="das-btn das-btn-primary das-btn-sm flex-shrink-0">
                                <i class="fa-solid fa-cloud-arrow-up"></i>
                                <span data-i18n="prof_change_photo">Change Photo</span>
                            </button>
                        </form>
                    </div>
                </div>

                <!-- KPI Cards -->
                <div class="row g-3 mb-4">
                    <div class="col-sm-6 col-lg-4">
                        <div class="das-kpi-card">
                            <span class="das-kpi-icon teal"><i class="fa-solid fa-user-doctor"></i></span>
                            <div>
                                <p class="das-kpi-label" data-i18n="dash_total_doctors">Total Doctors</p>
                                <p class="das-kpi-value"><?= (int) $totalDoctors ?></p>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6 col-lg-4">
                        <div class="das-kpi-card">
                            <span class="das-kpi-icon emerald"><i class="fa-regular fa-calendar-check"></i></span>
                            <div>
                                <p class="das-kpi-label" data-i18n="dash_total_appointments">Total Appointments</p>
                                <p class="das-kpi-value"><?= (int) $totalAppointments ?></p>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-12 col-lg-4">
                        <div class="das-kpi-card cursor-pointer" style="cursor: pointer;" data-bs-toggle="modal" data-bs-target="#emergencyModal">
                            <span class="das-kpi-icon danger"><i class="fa-solid fa-truck-medical"></i></span>
                            <div>
                                <p class="das-kpi-label" data-i18n="dash_total_emergencies">Emergency Requests</p>
                                <p class="das-kpi-value text-danger" id="emergencyCount"><?= (int) $totalEmergencies ?></p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Doctor Schedule Table -->
                <div class="das-table-wrap">
                    <div class="das-table-header">
                        <div>
                            <h6 class="fw-bold mb-0" data-i18n="dash_doctors">Hospital Doctors &amp; Schedules</h6>
                            <small class="text-muted">Manage doctor shifts, view bookings, or add availability slots</small>
                        </div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <div class="das-input-group" style="min-width: 220px;">
                                <i class="fa-solid fa-magnifying-glass das-input-icon"></i>
                                <input
                                    type="search"
                                    id="hospitalDoctorsSearch"
                                    class="form-control form-control-sm das-input-with-icon"
                                    placeholder="Search doctors, specialty, day..."
                                    data-das-realtime-search="#hospitalDoctorsTbody"
                                    autocomplete="off"
                                >
                            </div>
                            <a href="/DAS/add-doctor-availability" class="das-btn das-btn-soft das-btn-sm">
                                <i class="fa-solid fa-calendar-plus"></i>
                                <span data-i18n="dash_add_availability">Add Availability</span>
                            </a>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table das-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Doctor Name</th>
                                    <th>Specialty</th>
                                    <th>Available Days</th>
                                    <th>Available Time</th>
                                    <th>Appointments</th>
                                    <th class="text-end" data-i18n="dash_actions">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="hospitalDoctorsTbody">
                                <?php if ($doctors !== []): ?>
                                    <?php foreach ($doctors as $doctor): ?>
                                        <tr>
                                            <td class="text-muted">#<?= (int) $doctor['doctor_id'] ?></td>
                                            <td class="fw-semibold"><?= htmlspecialchars((string) $doctor['name']) ?></td>
                                            <td><span class="das-badge das-badge-teal"><?= htmlspecialchars((string) $doctor['job_type']) ?></span></td>
                                            <td><?= htmlspecialchars((string) $doctor['available_day']) ?></td>
                                            <td><span class="das-badge das-badge-slate"><?= htmlspecialchars((string) $doctor['available_time']) ?></span></td>
                                            <td>
                                                <span class="fw-bold"><?= (int) $doctor['total_appointments'] ?></span>
                                            </td>
                                            <td class="text-end">
                                                <div class="d-inline-flex gap-1 flex-wrap justify-content-end">
                                                    <a href="<?= '/DAS/hospital-admin/appointments?doctor_id=' . htmlspecialchars((string) $doctor['doctor_id']) ?>"
                                                        class="das-btn das-btn-soft das-btn-sm">
                                                        <i class="fa-regular fa-eye"></i>
                                                        <span data-i18n="dash_view_appts">View</span>
                                                    </a>
                                                    <?php if ((int) $doctor['total_appointments'] === 0): ?>
                                                        <a href="<?= '/DAS/edit-doctor?doctor_id=' . htmlspecialchars((string) $doctor['doctor_id']) ?>"
                                                            class="das-btn das-btn-warning-soft das-btn-sm">
                                                            <i class="fa-regular fa-pen-to-square"></i>
                                                            <span data-i18n="dash_edit">Edit</span>
                                                        </a>
                                                        <a href="<?= '/DAS/delete-doctor-availability?id=' . htmlspecialchars((string) $doctor['id']) ?>"
                                                            class="das-btn das-btn-danger-soft das-btn-sm"
                                                            onclick="return confirm('Are you sure you want to remove this availability slot?');">
                                                            <i class="fa-regular fa-trash-can"></i>
                                                            <span data-i18n="dash_delete">Delete</span>
                                                        </a>
                                                    <?php else: ?>
                                                        <button type="button" class="das-btn das-btn-warning-soft das-btn-sm" disabled title="Cannot edit doctor with active appointments">
                                                            <i class="fa-regular fa-pen-to-square"></i>
                                                            <span data-i18n="dash_edit">Edit</span>
                                                        </button>
                                                        <button type="button" class="das-btn das-btn-danger-soft das-btn-sm" disabled title="Cannot delete doctor with active appointments">
                                                            <i class="fa-regular fa-trash-can"></i>
                                                            <span data-i18n="dash_delete">Delete</span>
                                                        </button>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" class="text-center text-muted py-5" data-i18n="dash_no_data">No doctor schedules found for this hospital.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Emergency Requests Modal -->
    <div class="modal fade" id="emergencyModal" tabindex="-1" aria-labelledby="emergencyModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-fullscreen-sm-down">
            <div class="modal-content rounded-4 border-0 shadow-lg">
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold text-danger" id="emergencyModalLabel">
                        <i class="fa-solid fa-truck-medical me-2"></i>
                        <span data-i18n="dash_emergencies">Emergency Requests</span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-0" id="emergencyTable">
                    <?php if ($totalEmergencies > 0): ?>
                        <div class="table-responsive">
                            <table class="table das-table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Patient Name</th>
                                        <th>Symptoms</th>
                                        <th>Location</th>
                                        <th>Submitted At</th>
                                    </tr>
                                </thead>
                                <tbody id="emergencyRequestsBody">
                                    <?php foreach ($emergencyRequests as $row): ?>
                                        <tr>
                                            <td>#<?= (int) $row['id'] ?></td>
                                            <td class="fw-semibold"><?= htmlspecialchars((string) $row['patient_name']) ?></td>
                                            <td><span class="das-badge das-badge-danger"><?= htmlspecialchars((string) $row['symptoms']) ?></span></td>
                                            <td class="small">
                                                <?= htmlspecialchars((string) $row['division'] . ', ' . (string) $row['township'] . ', ' . (string) $row['street']) ?><br>
                                                <span class="text-muted">Lat: <?= htmlspecialchars((string) $row['latitude']) ?>, Lon: <?= htmlspecialchars((string) $row['longitude']) ?></span>
                                            </td>
                                            <td class="small text-muted"><?= htmlspecialchars((string) $row['submitted_at']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="p-5 text-center text-muted" data-i18n="dash_no_data">No emergency requests found.</div>
                    <?php endif; ?>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="das-btn das-btn-secondary das-btn-sm" data-bs-dismiss="modal" data-i18n="dash_close">Close</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/notiflix@3.2.7/dist/notiflix-aio-3.2.7.min.js"></script>
    <script src="/DAS/assets/js/das-ui.js?v=9"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            DASUI.bindProfileImageUpload({
                formId: 'hospitalPhotoForm',
                inputId: 'hospitalPhotoInput',
                previewId: 'hospitalProfilePreview',
                endpoint: '/DAS/hospital/upload-profile-image'
            });
        });

        const hospitalId = <?php echo $hospitalId > 0 ? json_encode($hospitalId) : 'null'; ?>;
        let lastCount = <?= (int) $totalEmergencies ?>;

        function checkEmergencyRequests() {
            if (!hospitalId) return;
            fetch('/DAS/api/emergency/hospital-check?hospital_id=' + encodeURIComponent(hospitalId))
                .then(function (response) { return response.json(); })
                .then(function (data) {
                    const currentCount = Number(data.total || 0);
                    if (currentCount > lastCount) {
                        lastCount = currentCount;
                        document.getElementById('emergencyCount').innerText = currentCount;
                        Notiflix.Notify.failure('New emergency request received!');

                        if (currentCount > 0 && Array.isArray(data.requests)) {
                            let tableBody = '';
                            data.requests.forEach(function (request) {
                                tableBody += `
                                    <tr>
                                        <td>#${request.id}</td>
                                        <td class="fw-semibold">${request.patient_name}</td>
                                        <td><span class="das-badge das-badge-danger">${request.symptoms}</span></td>
                                        <td class="small">${request.division}, ${request.township}, ${request.street}<br><span class="text-muted">Lat: ${request.latitude}, Lon: ${request.longitude}</span></td>
                                        <td class="small text-muted">${request.submitted_at}</td>
                                    </tr>`;
                            });
                            const tbody = document.getElementById('emergencyRequestsBody');
                            if (tbody) {
                                tbody.innerHTML = tableBody;
                            }
                        }
                    }
                })
                .catch(function (error) {
                    console.error('Error fetching emergency requests:', error);
                });
        }

        setInterval(checkEmergencyRequests, 5000);
        checkEmergencyRequests();
    </script>
</body>

</html>
