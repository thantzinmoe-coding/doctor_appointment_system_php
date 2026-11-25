<?php
/** @var int $totalHospitals */
/** @var int $totalDoctors */
/** @var int $totalEmergencyRequests */
/** @var list<array<string, mixed>> $hospitals */
/** @var list<array<string, mixed>> $doctors */
/** @var list<array<string, mixed>> $emergencyRequests */
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DAS System Admin — Overview Console</title>
    <?php require dirname(__DIR__, 4) . '/Shared/Presentation/Http/View/head_assets.php'; ?>
</head>

<body>
    <div class="das-shell">
        <div class="das-sidebar-backdrop" id="dasSidebarBackdrop"></div>

        <aside class="das-sidebar" id="dasSidebar">
            <div class="das-sidebar-brand">
                <span class="das-brand-mark"><i class="fa-solid fa-shield-halved"></i></span>
                <span>DAS Admin</span>
            </div>

            <nav class="das-sidebar-nav">
                <a href="/DAS/adminDashboard-system" class="das-sidebar-link">
                    <i class="fa-solid fa-table-cells-large"></i>
                    <span>Portal Hub</span>
                </a>
                <a href="#hospitalFormCard" class="das-sidebar-link active">
                    <i class="fa-solid fa-hospital"></i>
                    <span data-i18n="dash_hospitals">Hospitals</span>
                </a>
                <a href="#doctorFormCard" class="das-sidebar-link">
                    <i class="fa-solid fa-user-doctor"></i>
                    <span data-i18n="dash_doctors">Doctors</span>
                </a>
                <a href="/DAS/add_admin" class="das-sidebar-link">
                    <i class="fa-solid fa-user-shield"></i>
                    <span data-i18n="dash_add_admin">Add Admin</span>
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
                    <h5 class="fw-bold mb-0" data-i18n="dash_system_title">System Admin Console</h5>
                </div>
                <div class="das-lang-toggle" role="group" aria-label="Language switcher">
                    <button type="button" class="das-lang-btn active" data-lang="en">EN</button>
                    <button type="button" class="das-lang-btn" data-lang="my">မြန်မာ</button>
                </div>
            </header>

            <div class="das-content">
                <!-- KPIs -->
                <div class="row g-3 mb-4">
                    <div class="col-sm-6 col-lg-4">
                        <div class="das-kpi-card">
                            <span class="das-kpi-icon teal"><i class="fa-solid fa-hospital"></i></span>
                            <div>
                                <p class="das-kpi-label" data-i18n="dash_total_hospitals">Total Hospitals</p>
                                <p class="das-kpi-value"><?= (int) $totalHospitals ?></p>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6 col-lg-4">
                        <div class="das-kpi-card">
                            <span class="das-kpi-icon info"><i class="fa-solid fa-user-doctor"></i></span>
                            <div>
                                <p class="das-kpi-label" data-i18n="dash_total_doctors">Total Doctors</p>
                                <p class="das-kpi-value"><?= (int) $totalDoctors ?></p>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-12 col-lg-4">
                        <div class="das-kpi-card" style="cursor: pointer;" data-bs-toggle="modal" data-bs-target="#emergencyModal" id="emergencyBadge">
                            <span class="das-kpi-icon danger"><i class="fa-solid fa-truck-medical"></i></span>
                            <div>
                                <p class="das-kpi-label" data-i18n="dash_total_emergencies">Emergency Requests</p>
                                <p class="das-kpi-value text-danger" id="emergencyCount"><?= (int) $totalEmergencyRequests ?></p>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if (isset($message)): ?>
                    <div class="alert alert-info"><?= htmlspecialchars((string) $message) ?></div>
                <?php endif; ?>

                <!-- Forms Row -->
                <div class="row g-4 mb-4">
                    <div class="col-lg-6" id="hospitalFormCard">
                        <div class="das-card p-4 h-100">
                            <h5 class="fw-bold mb-3">Add / Edit Hospital</h5>
                            <form method="POST" data-skeleton-sync>
                                <input type="hidden" id="hospital_id" name="id">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="das-label">Hospital Name</label>
                                        <input type="text" class="form-control" id="hospital_name" name="name" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="das-label">Location</label>
                                        <input type="text" class="form-control" id="hospital_location" name="location" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="das-label">Specialty</label>
                                        <input type="text" class="form-control" id="hospital_specialty" name="specialty">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="das-label">Contact</label>
                                        <input type="tel" class="form-control" id="hospital_contact" name="contact" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="das-label">Rating</label>
                                        <input type="number" class="form-control" id="hospital_rating" name="rating" step="0.1" min="0" max="5">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="das-label">Emergency Services</label>
                                        <select class="form-select" id="hospital_emergency_services" name="emergency_services">
                                            <option value="1">Available</option>
                                            <option value="0">Not Available</option>
                                        </select>
                                    </div>
                                </div>
                                <button type="submit" name="submit_hospital" class="das-btn das-btn-primary w-100 mt-3">Save Hospital</button>
                            </form>
                        </div>
                    </div>

                    <div class="col-lg-6" id="doctorFormCard">
                        <div class="das-card p-4 h-100">
                            <h5 class="fw-bold mb-3">Add / Edit Doctor</h5>
                            <form method="POST" enctype="multipart/form-data" data-skeleton-sync>
                                <input type="hidden" id="doctor_id" name="id">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="das-label">Doctor Name</label>
                                        <input type="text" class="form-control" id="doctor_name" name="name" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="das-label">Email</label>
                                        <input type="email" class="form-control" id="doctor_email" name="email" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="das-label">Password</label>
                                        <input type="password" class="form-control" id="doctor_password" name="password" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="das-label">Job Type</label>
                                        <input type="text" class="form-control" id="doctor_job_type" name="job_type" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="das-label">Credential</label>
                                        <input type="text" class="form-control" id="doctor_credential" name="credential" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="das-label">Gender</label>
                                        <select class="form-select" id="doctor_gender" name="gender" required>
                                            <option value="Male">Male</option>
                                            <option value="Female">Female</option>
                                            <option value="Other">Other</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="das-label">Consultation Fee</label>
                                        <input type="number" class="form-control" id="doctor_consultation_fee" name="consultation_fee" step="0.01" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="das-label">Experience</label>
                                        <input type="text" class="form-control" id="doctor_experience" name="experience" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="das-label">Profile</label>
                                        <textarea class="form-control" id="doctor_profile" name="profile" rows="2" required></textarea>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="das-label">Profile Image Filename</label>
                                        <input type="file" class="form-control" id="doctor_profile_image" name="profile_image" accept="image/*">
                                    </div>
                                </div>
                                <button type="submit" name="submit_doctor" class="das-btn das-btn-primary w-100 mt-3">Save Doctor</button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Hospital Table -->
                <div class="das-table-wrap mb-4">
                    <div class="das-table-header">
                        <div class="d-flex align-items-center gap-2">
                            <h6 class="fw-bold mb-0" data-i18n="dash_hospitals">Hospitals</h6>
                            <span class="das-badge das-badge-teal"><?= count($hospitals) ?></span>
                        </div>
                        <div class="das-input-group" style="min-width: 220px;">
                            <i class="fa-solid fa-magnifying-glass das-input-icon"></i>
                            <input
                                type="search"
                                id="adminHospitalsSearch"
                                class="form-control form-control-sm das-input-with-icon"
                                placeholder="Search hospitals..."
                                data-das-realtime-search="#adminHospitalsTbody"
                                autocomplete="off"
                            >
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table das-table">
                            <thead>
                                <tr>
                                    <th>ID</th><th>Name</th><th>Location</th><th>Contact</th><th>Rating</th><th>Emergency</th><th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="adminHospitalsTbody">
                                <?php foreach ($hospitals as $row): ?>
                                    <tr>
                                        <td class="text-muted">#<?= (int) $row['hospital_id'] ?></td>
                                        <td class="fw-semibold"><?= htmlspecialchars((string) $row['name']) ?></td>
                                        <td><?= htmlspecialchars((string) $row['location']) ?></td>
                                        <td><?= htmlspecialchars((string) $row['contact']) ?></td>
                                        <td><?= htmlspecialchars((string) $row['rating']) ?></td>
                                        <td>
                                            <?= ((int) $row['emergency_services'] === 1) ? '<span class="das-badge das-badge-danger">24/7 Yes</span>' : '<span class="das-badge das-badge-slate">No</span>' ?>
                                        </td>
                                        <td class="text-end">
                                            <div class="d-inline-flex gap-1">
                                                <a href="#hospitalFormCard" class="das-btn das-btn-warning-soft das-btn-sm"
                                                    onclick="editHospital(<?= htmlspecialchars((string) json_encode($row)) ?>)">
                                                    <i class="fa-regular fa-pen-to-square"></i> Edit
                                                </a>
                                                <a href="?delete_hospital=<?= (int) $row['hospital_id'] ?>" class="das-btn das-btn-danger-soft das-btn-sm"
                                                    onclick="return confirm('Are you sure?')">
                                                    <i class="fa-regular fa-trash-can"></i> Delete
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Doctor Table -->
                <div class="das-table-wrap">
                    <div class="das-table-header">
                        <div class="d-flex align-items-center gap-2">
                            <h6 class="fw-bold mb-0" data-i18n="dash_doctors">Doctors</h6>
                            <span class="das-badge das-badge-teal"><?= count($doctors) ?></span>
                        </div>
                        <div class="das-input-group" style="min-width: 220px;">
                            <i class="fa-solid fa-magnifying-glass das-input-icon"></i>
                            <input
                                type="search"
                                id="adminDoctorsSearch"
                                class="form-control form-control-sm das-input-with-icon"
                                placeholder="Search doctors..."
                                data-das-realtime-search="#adminDoctorsTbody"
                                autocomplete="off"
                            >
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table das-table">
                            <thead>
                                <tr>
                                    <th>ID</th><th>Name</th><th>Email</th><th>Job Type</th><th>Gender</th><th>Fee</th><th>Experience</th><th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="adminDoctorsTbody">
                                <?php foreach ($doctors as $row): ?>
                                    <tr>
                                        <td class="text-muted">#<?= (int) $row['doctor_id'] ?></td>
                                        <td class="fw-semibold"><?= htmlspecialchars((string) $row['name']) ?></td>
                                        <td class="text-muted"><?= htmlspecialchars((string) $row['email']) ?></td>
                                        <td><span class="das-badge das-badge-teal"><?= htmlspecialchars((string) $row['job_type']) ?></span></td>
                                        <td><?= htmlspecialchars((string) $row['gender']) ?></td>
                                        <td><?= number_format((float) $row['consultation_fee']) ?></td>
                                        <td><?= htmlspecialchars((string) $row['experience']) ?> yrs</td>
                                        <td class="text-end">
                                            <div class="d-inline-flex gap-1">
                                                <a href="#doctorFormCard" class="das-btn das-btn-warning-soft das-btn-sm"
                                                    onclick="editDoctor(<?= htmlspecialchars((string) json_encode($row)) ?>)">
                                                    <i class="fa-regular fa-pen-to-square"></i> Edit
                                                </a>
                                                <a href="?delete_doctor=<?= (int) $row['doctor_id'] ?>" class="das-btn das-btn-danger-soft das-btn-sm"
                                                    onclick="return confirm('Are you sure?')">
                                                    <i class="fa-regular fa-trash-can"></i> Delete
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Emergency Modal -->
    <div class="modal fade" id="emergencyModal" tabindex="-1" aria-labelledby="emergencyModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-fullscreen-sm-down">
            <div class="modal-content rounded-4 border-0 shadow-lg">
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold text-danger" id="emergencyModalLabel">
                        <i class="fa-solid fa-truck-medical me-2"></i>Emergency Requests
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-0" id="emergencyTable">
                    <?php if ($totalEmergencyRequests > 0): ?>
                        <div class="table-responsive">
                            <table class="table das-table">
                                <thead>
                                    <tr><th>ID</th><th>Patient</th><th>Symptoms</th><th>Location</th><th>Submitted At</th></tr>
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
                        <div class="p-5 text-center text-muted">No emergency requests found.</div>
                    <?php endif; ?>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="das-btn das-btn-secondary das-btn-sm" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/notiflix@3.2.7/dist/notiflix-aio-3.2.7.min.js"></script>
    <script src="/DAS/assets/js/das-ui.js?v=9"></script>
    <script>
        function editHospital(hospital) {
            document.getElementById('hospital_id').value = hospital.hospital_id;
            document.getElementById('hospital_name').value = hospital.name;
            document.getElementById('hospital_location').value = hospital.location;
            document.getElementById('hospital_specialty').value = hospital.specialty || '';
            document.getElementById('hospital_contact').value = hospital.contact || '';
            document.getElementById('hospital_rating').value = hospital.rating || '';
            document.getElementById('hospital_emergency_services').value = hospital.emergency_services;
        }

        function editDoctor(doctor) {
            document.getElementById('doctor_id').value = doctor.doctor_id;
            document.getElementById('doctor_name').value = doctor.name;
            document.getElementById('doctor_email').value = doctor.email;
            document.getElementById('doctor_password').value = '';
            document.getElementById('doctor_job_type').value = doctor.job_type;
            document.getElementById('doctor_credential').value = doctor.credential;
            document.getElementById('doctor_gender').value = doctor.gender;
            document.getElementById('doctor_consultation_fee').value = doctor.consultation_fee;
            document.getElementById('doctor_profile').value = doctor.profile;
            document.getElementById('doctor_experience').value = doctor.experience;
        }

        let lastCount = <?= (int) $totalEmergencyRequests ?>;
        function checkEmergencyRequests() {
            fetch('/DAS/api/emergency/check')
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
                            if (tbody) tbody.innerHTML = tableBody;
                        }
                    }
                })
                .catch(function (error) { console.error('Error fetching emergency requests:', error); });
        }

        setInterval(checkEmergencyRequests, 5000);
        checkEmergencyRequests();
    </script>
</body>

</html>
