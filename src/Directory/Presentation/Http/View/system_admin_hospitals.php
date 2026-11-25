<?php
/** @var list<\App\Directory\Application\DTO\HospitalSummaryDto> $hospitals */
/** @var string|null $message */
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DAS System Admin — Hospitals</title>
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

    <section class="das-page-header">
        <div class="container">
            <h1 id="form-title">Add a New Hospital</h1>
            <p>Manage hospital records across the DAS system.</p>
        </div>
    </section>

    <div class="container pb-5">
        <?php if (isset($message) && $message !== ''): ?>
            <div class="alert alert-success mb-4"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <div class="das-card p-4 mb-4 mx-auto" style="max-width: 720px;">
            <form method="POST" action="" data-skeleton-sync>
                <input type="hidden" id="id" name="id">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="name" class="das-label">Hospital Name</label>
                        <input type="text" id="name" name="name" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label for="location" class="das-label">Location</label>
                        <input type="text" id="location" name="location" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label for="specialty" class="das-label">Specialty</label>
                        <input type="text" id="specialty" name="specialty" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label for="contact" class="das-label">Contact Number</label>
                        <input type="tel" id="contact" name="contact" class="form-control" required>
                    </div>
                    <div class="col-12">
                        <label class="form-check d-flex align-items-center gap-2 mt-1">
                            <input type="checkbox" class="form-check-input m-0" id="emergency_services" name="emergency_services" value="1">
                            <span class="fw-semibold">24/7 Emergency Services Available</span>
                        </label>
                    </div>
                </div>
                <button type="submit" class="das-btn das-btn-primary das-btn-lg w-100 mt-4" id="submit-btn">Add Hospital</button>
            </form>
        </div>

        <div class="das-table-wrap">
            <div class="das-table-header">
                <div class="d-flex align-items-center gap-2">
                    <h6 class="fw-bold mb-0">Hospital List</h6>
                    <span class="das-badge das-badge-teal"><?= count($hospitals) ?> total</span>
                </div>
                <div class="das-input-group" style="min-width: 220px;">
                    <i class="fa-solid fa-magnifying-glass das-input-icon"></i>
                    <input
                        type="search"
                        id="sysAdminHospitalListSearch"
                        class="form-control form-control-sm das-input-with-icon"
                        placeholder="Search hospitals..."
                        data-das-realtime-search="#sysAdminHospitalListTbody"
                        autocomplete="off"
                    >
                </div>
            </div>
            <div class="table-responsive">
                <table class="table das-table">
                    <thead>
                        <tr>
                            <th>ID</th><th>Name</th><th>Location</th><th>Specialty</th><th>Contact</th><th>Emergency</th><th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="sysAdminHospitalListTbody">
                        <?php foreach ($hospitals as $row): ?>
                            <tr>
                                <td class="text-muted">#<?= (int) $row->hospitalId ?></td>
                                <td class="fw-semibold"><?= htmlspecialchars($row->name) ?></td>
                                <td><?= htmlspecialchars($row->location) ?></td>
                                <td><?= htmlspecialchars((string) $row->specialty) ?></td>
                                <td><?= htmlspecialchars((string) $row->contact) ?></td>
                                <td>
                                    <?= $row->emergencyServices
                                        ? '<span class="das-badge das-badge-danger">Yes</span>'
                                        : '<span class="das-badge das-badge-slate">No</span>' ?>
                                </td>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-1">
                                        <button type="button" class="das-btn das-btn-warning-soft das-btn-sm" onclick="editHospital(
                                            '<?= htmlspecialchars((string) $row->hospitalId, ENT_QUOTES, 'UTF-8') ?>',
                                            '<?= htmlspecialchars($row->name, ENT_QUOTES, 'UTF-8') ?>',
                                            '<?= htmlspecialchars($row->location, ENT_QUOTES, 'UTF-8') ?>',
                                            '<?= htmlspecialchars((string) $row->specialty, ENT_QUOTES, 'UTF-8') ?>',
                                            '<?= htmlspecialchars((string) $row->contact, ENT_QUOTES, 'UTF-8') ?>',
                                            '<?= htmlspecialchars((string) $row->emergencyServices, ENT_QUOTES, 'UTF-8') ?>'
                                        )">Edit</button>
                                        <a href="?delete=<?= (int) $row->hospitalId ?>" class="das-btn das-btn-danger-soft das-btn-sm" onclick="return confirm('Are you sure you want to delete this hospital?');">
                                            Delete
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
        function editHospital(id, name, location, specialty, contact, emergencyServices) {
            document.getElementById('id').value = id;
            document.getElementById('name').value = name;
            document.getElementById('location').value = location;
            document.getElementById('specialty').value = specialty;
            document.getElementById('contact').value = contact;
            document.getElementById('emergency_services').checked = Number(emergencyServices) === 1;
            document.getElementById('form-title').innerText = 'Edit Hospital #' + id;
            document.getElementById('submit-btn').innerText = 'Update Hospital';
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
    </script>
</body>

</html>
