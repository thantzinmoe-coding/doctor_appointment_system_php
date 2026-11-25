<?php
/** @var int|null $doctorId */
/** @var list<array{hospital_id:int, name:string}> $hospitals */
/** @var list<\App\Appointment\Application\DTO\AppointmentItemDto> $appointments */
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DAS Doctor Portal — Dashboard</title>
    <?php require dirname(__DIR__, 4) . '/Shared/Presentation/Http/View/head_assets.php'; ?>
</head>

<body>
    <?php if ($doctorId !== null): ?>
        <form id="doctor_id_form" hidden>
            <input type="hidden" name="doctor_id" value="<?php echo (int) $doctorId; ?>">
        </form>
    <?php else: ?>
        <script>window.location.href = '/DAS/login';</script>
    <?php endif; ?>

    <div class="das-shell">
        <div class="das-sidebar-backdrop" id="dasSidebarBackdrop"></div>

        <!-- Sidebar -->
        <aside class="das-sidebar" id="dasSidebar">
            <div class="das-sidebar-brand">
                <span class="das-brand-mark"><i class="fa-solid fa-user-doctor"></i></span>
                <span>DAS Doctor</span>
            </div>

            <nav class="das-sidebar-nav">
                <a href="#overview" class="das-sidebar-link active">
                    <i class="fa-solid fa-table-cells-large"></i>
                    <span data-i18n="dash_overview">Overview</span>
                </a>
                <a href="#scheduleSection" class="das-sidebar-link">
                    <i class="fa-regular fa-calendar-check"></i>
                    <span data-i18n="dash_appointments">Appointments</span>
                </a>
                <a href="#historySection" class="das-sidebar-link">
                    <i class="fa-solid fa-clock-rotate-left"></i>
                    <span data-i18n="dash_history">Patient History</span>
                </a>
            </nav>

            <div class="das-sidebar-footer">
                <button type="button" id="logout-btn" class="das-sidebar-link text-danger">
                    <i class="fa-solid fa-arrow-right-from-bracket"></i>
                    <span data-i18n="nav_logout">Sign Out</span>
                </button>
            </div>
        </aside>

        <!-- Main Workspace -->
        <div class="das-main">
            <header class="das-topbar">
                <div class="d-flex align-items-center gap-3">
                    <button type="button" id="dasSidebarToggle" class="das-btn das-btn-secondary das-btn-sm d-lg-none">
                        <i class="fa-solid fa-bars"></i>
                    </button>
                    <h5 class="fw-bold mb-0" data-i18n="dash_doctor_title">Doctor Dashboard</h5>
                </div>

                <div class="das-lang-toggle" role="group" aria-label="Language switcher">
                    <button type="button" class="das-lang-btn active" data-lang="en">EN</button>
                    <button type="button" class="das-lang-btn" data-lang="my">မြန်မာ</button>
                </div>
            </header>

            <div class="das-content" id="overview">
                <!-- Doctor Profile & Photo Upload Card -->
                <div class="das-card p-3 p-sm-4 mb-4">
                    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                        <div class="d-flex align-items-center gap-3 min-w-0">
                            <img
                                src="<?php echo htmlspecialchars(\App\Shared\Application\Support\MediaUrl::withCacheBuster($doctorProfileImage)); ?>"
                                onerror="this.src='/DAS/uploads/bx-user-circle.svg'"
                                alt="Doctor Profile"
                                id="doctorProfilePreview"
                                class="das-avatar-lg flex-shrink-0"
                                style="width: 84px; height: 84px;"
                            >
                            <div class="min-w-0">
                                <span class="das-badge das-badge-teal mb-1"><?php echo htmlspecialchars($doctorSpecialty); ?></span>
                                <h5 class="fw-bold mb-1 text-break"><?php echo htmlspecialchars($doctorName); ?></h5>
                                <p class="small text-muted mb-0" data-i18n="prof_change_photo">Change Photo</p>
                            </div>
                        </div>

                        <form id="doctorPhotoForm" enctype="multipart/form-data" class="d-flex flex-column flex-sm-row align-items-stretch align-items-sm-center gap-2">
                            <input
                                type="file"
                                name="profile_image"
                                id="doctorPhotoInput"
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

                <!-- KPI Summary -->
                <div class="row g-3 mb-4">
                    <div class="col-sm-6">
                        <div class="das-kpi-card">
                            <span class="das-kpi-icon teal"><i class="fa-solid fa-hospital"></i></span>
                            <div>
                                <p class="das-kpi-label" data-i18n="dash_hospitals">Assigned Hospitals</p>
                                <p class="das-kpi-value"><?php echo count($hospitals); ?></p>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="das-kpi-card">
                            <span class="das-kpi-icon emerald"><i class="fa-regular fa-calendar-check"></i></span>
                            <div>
                                <p class="das-kpi-label" data-i18n="dash_total_appointments">Active Appointments</p>
                                <p class="das-kpi-value" id="activeApptsCount"><?php echo count($appointments); ?></p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Hospitals & Appointments Split -->
                <div class="row g-4" id="scheduleSection">
                    <div class="col-lg-5">
                        <div class="das-table-wrap h-100">
                            <div class="das-table-header">
                                <div class="d-flex align-items-center gap-2">
                                    <h6 class="fw-bold mb-0" data-i18n="dash_hospitals">Hospitals You Work At</h6>
                                    <span class="das-badge das-badge-teal"><?php echo count($hospitals); ?></span>
                                </div>
                                <div class="das-input-group" style="min-width: 170px;">
                                    <i class="fa-solid fa-magnifying-glass das-input-icon"></i>
                                    <input
                                        type="search"
                                        id="doctorHospitalSearch"
                                        class="form-control form-control-sm das-input-with-icon"
                                        placeholder="Search hospitals..."
                                        data-das-realtime-search="#doctorHospitalsTbody"
                                        autocomplete="off"
                                    >
                                </div>
                            </div>
                            <div class="table-responsive" style="max-height: 360px;">
                                <table class="table das-table">
                                    <thead>
                                        <tr>
                                            <th>Hospital Name</th>
                                            <th class="text-end" data-i18n="dash_actions">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody id="doctorHospitalsTbody">
                                        <?php if ($hospitals !== []): ?>
                                            <?php foreach ($hospitals as $hospital): ?>
                                                <tr data-hospital_id="<?php echo htmlspecialchars((string) $hospital['hospital_id']); ?>">
                                                    <td class="fw-semibold"><?php echo htmlspecialchars($hospital['name']); ?></td>
                                                    <td class="text-end">
                                                        <button type="button" class="das-btn das-btn-soft das-btn-sm view-btn">
                                                            <i class="fa-regular fa-eye"></i> View
                                                        </button>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr><td colspan="2" class="text-center text-muted py-4">No hospitals assigned.</td></tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-7">
                        <div class="das-table-wrap h-100">
                            <div class="das-table-header">
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <h6 class="fw-bold mb-0" data-i18n="dash_appointments">Active Appointments</h6>
                                    <span class="das-badge das-badge-slate" id="selectedHospitalBadge">All Hospitals</span>
                                </div>
                                <div class="das-input-group" style="min-width: 185px;">
                                    <i class="fa-solid fa-magnifying-glass das-input-icon"></i>
                                    <input
                                        type="search"
                                        id="doctorApptSearch"
                                        class="form-control form-control-sm das-input-with-icon"
                                        placeholder="Search patients or time..."
                                        data-das-realtime-search="#appointments-tbody"
                                        autocomplete="off"
                                    >
                                </div>
                            </div>
                            <div class="table-responsive" style="max-height: 360px;">
                                <table class="table das-table">
                                    <thead>
                                        <tr>
                                            <th>Patient Name</th>
                                            <th>Appointment Time</th>
                                            <th class="text-end" data-i18n="dash_actions">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="appointments-tbody">
                                        <?php if ($appointments !== []): ?>
                                            <?php foreach ($appointments as $row): ?>
                                                <tr data-id="<?php echo htmlspecialchars((string) $row->id); ?>">
                                                    <td class="fw-semibold"><?php echo htmlspecialchars($row->patientName); ?></td>
                                                    <td>
                                                        <span class="das-badge das-badge-slate">
                                                            <?php echo htmlspecialchars($row->startTime) . ' - ' . htmlspecialchars($row->endTime); ?>
                                                        </span>
                                                    </td>
                                                    <td class="text-end">
                                                        <div class="appointment-actions justify-content-end">
                                                            <button type="button" class="das-btn das-btn-primary das-btn-sm done-btn">
                                                                <i class="fa-solid fa-check"></i>
                                                                <span data-i18n="dash_mark_done">Done</span>
                                                            </button>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr><td colspan="3" class="text-center text-muted py-4" data-i18n="dash_no_data">No active appointments.</td></tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Completed History -->
                <div class="das-table-wrap mt-4" id="historySection">
                    <div class="das-table-header">
                        <div>
                            <h6 class="fw-bold mb-0" data-i18n="dash_history">Completed Patient Records</h6>
                            <small class="text-muted">Consultation history completed across your hospitals</small>
                        </div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <div class="das-input-group" style="min-width: 210px;">
                                <i class="fa-solid fa-magnifying-glass das-input-icon"></i>
                                <input
                                    type="search"
                                    id="doctorHistorySearch"
                                    class="form-control form-control-sm das-input-with-icon"
                                    placeholder="Search history records..."
                                    data-das-realtime-search="#doctorHistoryTbody"
                                    autocomplete="off"
                                >
                            </div>
                            <button type="button" class="das-btn das-btn-soft das-btn-sm" data-bs-toggle="collapse" data-bs-target="#patientRecords">
                                <i class="fa-solid fa-list"></i> Toggle Records
                            </button>
                        </div>
                    </div>
                    <div id="patientRecords" class="collapse show">
                        <div class="table-responsive">
                            <table class="table das-table">
                                <thead>
                                    <tr>
                                        <th>Patient Name</th>
                                        <th>Date</th>
                                        <th>Start</th>
                                        <th>End</th>
                                        <th>Hospital</th>
                                        <th>Symptoms</th>
                                    </tr>
                                </thead>
                                <tbody id="doctorHistoryTbody">
                                    <?php for ($r = 0; $r < 3; $r++): ?>
                                        <tr class="das-skeleton-item">
                                            <td><div class="das-skeleton das-skeleton-line" style="width: 72%;"></div></td>
                                            <td><div class="das-skeleton das-skeleton-line" style="width: 60%;"></div></td>
                                            <td><div class="das-skeleton das-skeleton-line" style="width: 52%;"></div></td>
                                            <td><div class="das-skeleton das-skeleton-line" style="width: 52%;"></div></td>
                                            <td><div class="das-skeleton das-skeleton-line" style="width: 75%;"></div></td>
                                            <td><div class="das-skeleton das-skeleton-line" style="width: 65%;"></div></td>
                                        </tr>
                                    <?php endfor; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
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
                formId: 'doctorPhotoForm',
                inputId: 'doctorPhotoInput',
                previewId: 'doctorProfilePreview',
                endpoint: '/DAS/doctor/upload-profile-image'
            });

            const doctorForm = document.getElementById('doctor_id_form');
            if (!doctorForm) return;
            const doctorId = doctorForm.querySelector('input[name="doctor_id"]').value;
            const form = new FormData();
            form.append('doctor_id', doctorId);

            function fetchHistory() {
                const tbody = document.querySelector('#patientRecords tbody');
                tbody.innerHTML = DASSkeleton.tableRows(3, 6);
                fetch('/DAS/api/doctor/history', { method: 'POST', body: form })
                    .then(function (response) { return response.text(); })
                    .then(function (data) {
                        tbody.innerHTML = data || '<tr><td colspan="6" class="text-center text-muted py-4">No completed consultations yet.</td></tr>';
                        const histInput = document.getElementById('doctorHistorySearch');
                        if (histInput && window.DASUI && window.DASUI.applyRealtimeFilter) {
                            window.DASUI.applyRealtimeFilter(histInput);
                        }
                    });
            }
            fetchHistory();

            // Event delegation so Done works both initially and after filtering by hospital
            document.querySelector('#appointments-tbody').addEventListener('click', function (e) {
                const button = e.target.closest('.done-btn');
                if (!button) return;
                const row = button.closest('tr');
                const id = row ? row.getAttribute('data-id') : null;
                if (!id) return;

                button.classList.add('das-btn-skeleton');
                button.disabled = true;
                DASSkeleton.setTopBar(true);

                fetch('/DAS/api/doctor/complete', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id: id })
                })
                    .then(function (response) {
                        if (!response.ok) {
                            throw new Error('Server returned HTTP ' + response.status);
                        }
                        return response.json();
                    })
                    .then(function (jsonData) {
                        DASSkeleton.setTopBar(false);
                        if (jsonData.status === 'success') {
                            row.remove();
                            const countEl = document.getElementById('activeApptsCount');
                            if (countEl) {
                                countEl.textContent = String(Math.max(0, Number(countEl.textContent) - 1));
                            }
                            Notiflix.Notify.success('Appointment marked completed');
                            fetchHistory();
                        } else {
                            button.classList.remove('das-btn-skeleton');
                            button.disabled = false;
                            Notiflix.Notify.failure(jsonData.message || 'Could not complete appointment.');
                        }
                    })
                    .catch(function (err) {
                        DASSkeleton.setTopBar(false);
                        button.classList.remove('das-btn-skeleton');
                        button.disabled = false;
                        Notiflix.Notify.failure(err.message || 'Failed to complete appointment.');
                    });
            });

            document.querySelectorAll('.view-btn').forEach(function (button) {
                button.addEventListener('click', function () {
                    const row = this.closest('tr');
                    const hospitalId = row.getAttribute('data-hospital_id');
                    const hospitalName = row.querySelector('td').textContent.trim();
                    document.getElementById('selectedHospitalBadge').textContent = hospitalName;

                    const reqForm = new FormData();
                    reqForm.append('hospital_id', hospitalId);
                    reqForm.append('doctor_id', doctorId);

                    const apptsBody = document.querySelector('#appointments-tbody');
                    apptsBody.innerHTML = DASSkeleton.tableRows(3, 3);
                    DASSkeleton.setTopBar(true);

                    fetch('/DAS/api/doctor/appointments', { method: 'POST', body: reqForm })
                        .then(function (response) { return response.text(); })
                        .then(function (data) {
                            DASSkeleton.setTopBar(false);
                            apptsBody.innerHTML = data;
                            const apptInput = document.getElementById('doctorApptSearch');
                            if (apptInput && window.DASUI && window.DASUI.applyRealtimeFilter) {
                                window.DASUI.applyRealtimeFilter(apptInput);
                            }
                        })
                        .catch(function () {
                            DASSkeleton.setTopBar(false);
                        });
                });
            });

            document.getElementById('logout-btn').addEventListener('click', function () {
                Notiflix.Confirm.show(
                    'Confirm Sign Out',
                    'Are you sure you want to sign out?',
                    'Sign Out',
                    'Cancel',
                    function okCb() {
                        DASUI.logout('/DAS/login');
                    },
                    function () {},
                    { titleColor: '#dc2626', okButtonBackground: '#dc2626', cancelButtonBackground: '#64748b' }
                );
            });
        });
    </script>
</body>

</html>
