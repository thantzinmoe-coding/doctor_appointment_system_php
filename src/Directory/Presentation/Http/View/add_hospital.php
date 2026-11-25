<?php
/** @var list<\App\Directory\Application\DTO\HospitalSummaryDto> $hospitals */
/** @var int $totalHospitals */
/** @var string|null $message */
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DAS System Admin — Manage Hospitals</title>
    <?php require dirname(__DIR__, 4) . '/Shared/Presentation/Http/View/head_assets.php'; ?>
</head>

<body>
    <nav class="das-navbar navbar navbar-expand-lg">
        <div class="container">
            <a class="das-brand" href="/DAS/adminDashboard-system">
                <span class="das-brand-mark"><i class="fa-solid fa-hospital"></i></span>
                <span>DAS System Admin</span>
            </a>
            <div class="das-nav-actions">
                <span class="das-badge das-badge-teal d-none d-sm-inline-flex">
                    <span data-i18n="dash_total_hospitals">Total Hospitals</span>: <strong class="ms-1"><?= (int) $totalHospitals ?></strong>
                </span>
                <div class="das-lang-toggle" role="group" aria-label="Language switcher">
                    <button type="button" class="das-lang-btn active" data-lang="en">EN</button>
                    <button type="button" class="das-lang-btn" data-lang="my">မြန်မာ</button>
                </div>
                <a href="/DAS/adminDashboard-system" class="das-btn das-btn-secondary das-btn-sm">
                    <i class="fa-solid fa-arrow-left"></i>
                    <span data-i18n="dash_back">Back</span>
                </a>
            </div>
        </div>
    </nav>

    <section class="das-page-header" id="top">
        <div class="container">
            <h1 data-i18n="dash_add_hospital">Manage Hospitals</h1>
            <p>Add new hospitals, update hospital details, and toggle 24/7 emergency service status.</p>
        </div>
    </section>

    <div class="container pb-5">
        <?php if (isset($message) && $message !== ''): ?>
            <div class="alert alert-info mb-4"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <div class="das-card p-3 p-sm-4 mb-4">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <h5 class="fw-bold mb-0" id="hospitalFormTitle">Add / Edit Hospital</h5>
                <button type="reset" form="hospitalManageForm" onclick="resetHospitalForm()" class="das-btn das-btn-secondary das-btn-sm">Clear</button>
            </div>
            <form method="POST" enctype="multipart/form-data" id="hospitalManageForm" data-skeleton-sync>
                <input type="hidden" id="id" name="id">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="das-label">Hospital Name</label>
                        <input type="text" class="form-control" id="name" name="name" required>
                    </div>
                    <div class="col-md-6">
                        <label class="das-label">Location</label>
                        <input type="text" class="form-control" id="location" name="location" required>
                    </div>
                    <div class="col-md-6">
                        <label class="das-label">Specialty</label>
                        <input type="text" class="form-control" id="specialty" name="specialty">
                    </div>
                    <div class="col-md-6">
                        <label class="das-label">Contact</label>
                        <input type="tel" class="form-control" id="contact" name="contact" required>
                    </div>
                    <div class="col-md-4">
                        <label class="das-label">Rating (0 - 5)</label>
                        <input type="number" class="form-control" id="rating" name="rating" step="0.1" min="0" max="5">
                    </div>
                    <div class="col-md-4">
                        <label class="das-label">Emergency Services</label>
                        <select class="form-select" id="emergency_services" name="emergency_services">
                            <option value="1">24/7 Available</option>
                            <option value="0">Not Available</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="das-label">Hospital Image</label>
                        <input type="file" name="profile_image" id="profile_image" class="form-control" accept="image/*" required>
                    </div>
                </div>
                <button type="submit" name="submit_hospital" class="das-btn das-btn-primary das-btn-lg w-100 mt-4">
                    <i class="fa-solid fa-check"></i> Save Hospital
                </button>
            </form>
        </div>

        <div class="das-table-wrap">
            <div class="das-table-header">
                <div class="d-flex align-items-center gap-2">
                    <h6 class="fw-bold mb-0" data-i18n="dash_hospitals">Hospital Directory</h6>
                    <span class="das-badge das-badge-teal"><?= count($hospitals) ?> total</span>
                </div>
                <div class="das-input-group" style="min-width: 220px;">
                    <i class="fa-solid fa-magnifying-glass das-input-icon"></i>
                    <input
                        type="search"
                        id="manageHospitalsSearch"
                        class="form-control form-control-sm das-input-with-icon"
                        placeholder="Search hospitals by name or location..."
                        data-das-realtime-search="#manageHospitalsTbody"
                        autocomplete="off"
                    >
                </div>
            </div>
            <div class="table-responsive">
                <table class="table das-table">
                    <thead>
                        <tr>
                            <th>ID</th><th>Name</th><th>Location</th><th>Contact</th><th>Rating</th><th>Emergency</th><th class="text-end" data-i18n="dash_actions">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="manageHospitalsTbody">
                        <?php foreach ($hospitals as $row): ?>
                            <?php
                            $rowArr = [
                                'hospital_id' => $row->hospitalId,
                                'name' => $row->name,
                                'location' => $row->location,
                                'specialty' => $row->specialty,
                                'contact' => $row->contact,
                                'rating' => $row->rating,
                                'emergency_services' => $row->emergencyServices,
                            ];
                            ?>
                            <tr>
                                <td class="text-muted">#<?= (int) $row->hospitalId ?></td>
                                <td class="fw-semibold"><?= htmlspecialchars($row->name) ?></td>
                                <td><?= htmlspecialchars($row->location) ?></td>
                                <td><?= htmlspecialchars((string) $row->contact) ?></td>
                                <td><span class="das-badge das-badge-warning"><i class="fa-solid fa-star"></i> <?= htmlspecialchars((string) $row->rating) ?></span></td>
                                <td>
                                    <?= ($row->emergencyServices == 1)
                                        ? '<span class="das-badge das-badge-danger"><i class="fa-solid fa-truck-medical"></i> Yes</span>'
                                        : '<span class="das-badge das-badge-slate">No</span>' ?>
                                </td>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-1">
                                        <a href="#top" class="das-btn das-btn-warning-soft das-btn-sm"
                                            onclick="editHospital(<?= htmlspecialchars((string) json_encode($rowArr)) ?>)">
                                            <i class="fa-regular fa-pen-to-square"></i> Edit
                                        </a>
                                        <a href="?delete=<?= (int) $row->hospitalId ?>" class="das-btn das-btn-danger-soft das-btn-sm"
                                            onclick="return confirm('Are you sure you want to delete this hospital?')">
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/DAS/assets/js/das-ui.js?v=9"></script>
    <script>
        function editHospital(hospital) {
            document.getElementById('id').value = hospital.hospital_id;
            document.getElementById('name').value = hospital.name;
            document.getElementById('location').value = hospital.location;
            document.getElementById('specialty').value = hospital.specialty || '';
            document.getElementById('contact').value = hospital.contact || '';
            document.getElementById('rating').value = hospital.rating || '';
            document.getElementById('emergency_services').value = hospital.emergency_services;
            document.getElementById('hospitalFormTitle').textContent = 'Edit Hospital #' + hospital.hospital_id;
        }

        function resetHospitalForm() {
            document.getElementById('id').value = '';
            document.getElementById('hospitalFormTitle').textContent = 'Add / Edit Hospital';
        }
    </script>
</body>

</html>
