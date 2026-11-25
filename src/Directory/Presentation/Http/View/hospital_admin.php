<?php
/** @var string $hospital_name */
/** @var list<\App\Directory\Application\DTO\DoctorSummaryDto> $doctors */
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DAS Hospital Admin — Manage Doctors</title>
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
                    <span data-i18n="dash_back">Back</span>
                </a>
            </div>
        </div>
    </nav>

    <section class="das-page-header">
        <div class="container">
            <h1>Search Doctors by Hospital</h1>
            <p>Look up doctors associated with a hospital ID to update details or remove profiles.</p>
        </div>
    </section>

    <div class="container pb-5">
        <div class="das-card p-3 p-sm-4 mb-4 mx-auto" style="max-width: 720px;">
            <form method="post" id="hospitalSearchForm" class="row g-3 align-items-end" data-skeleton-sync>
                <div class="col-sm-5">
                    <label for="hospital_id" class="das-label">Hospital ID (Real-Time)</label>
                    <div class="das-input-group">
                        <i class="fa-solid fa-hospital das-input-icon"></i>
                        <input
                            type="number"
                            name="hospital_id"
                            id="hospital_id"
                            class="form-control das-input-with-icon"
                            placeholder="Type ID e.g. 1..."
                            min="1"
                            value="<?= isset($_POST['hospital_id']) ? htmlspecialchars((string) $_POST['hospital_id']) : (isset($_GET['hospital_id']) ? htmlspecialchars((string) $_GET['hospital_id']) : '') ?>"
                            required
                        >
                    </div>
                </div>
                <div class="col-sm-7">
                    <label for="hospitalDoctorFilter" class="das-label">Filter Doctors in Hospital</label>
                    <div class="das-input-group">
                        <i class="fa-solid fa-magnifying-glass das-input-icon"></i>
                        <input
                            type="search"
                            id="hospitalDoctorFilter"
                            class="form-control das-input-with-icon"
                            placeholder="Filter by doctor name, specialty, or gender..."
                            data-das-realtime-search="#hospitalDoctorsGrid"
                            data-das-search-items=":scope > .das-search-item"
                            autocomplete="off"
                        >
                    </div>
                </div>
            </form>
        </div>

        <div id="hospitalDoctorsResultWrap">
        <?php if (!empty($hospital_name)): ?>
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <h4 class="fw-bold mb-0" id="hospitalResultTitle"><?= htmlspecialchars($hospital_name) ?></h4>
                <span class="das-badge das-badge-teal" id="hospitalResultCount"><?= count($doctors) ?> doctors</span>
            </div>

            <?php if ($doctors !== []): ?>
                <div class="row g-4" id="hospitalDoctorsGrid">
                    <?php foreach ($doctors as $doctor): ?>
                        <div class="col-md-6 col-lg-4 das-search-item">
                            <div class="das-card das-card-hover p-4 h-100 d-flex flex-column">
                                <span class="das-badge das-badge-teal align-self-start mb-2"><?= htmlspecialchars($doctor->jobType) ?></span>
                                <h5 class="fw-bold mb-3"><?= htmlspecialchars($doctor->name) ?></h5>
                                <div class="small text-secondary d-flex flex-column gap-1 mb-4 flex-grow-1">
                                    <div><strong>Gender:</strong> <?= htmlspecialchars($doctor->gender) ?></div>
                                    <div><strong>Experience:</strong> <?= htmlspecialchars($doctor->experience) ?> years</div>
                                    <div><strong>Consultation Fee:</strong> <?= number_format($doctor->consultationFee) ?> MMK</div>
                                </div>
                                <div class="d-flex flex-wrap gap-2 pt-3 border-top">
                                    <button type="button" class="das-btn das-btn-warning-soft das-btn-sm flex-grow-1" data-bs-toggle="modal" data-bs-target="#editDoctorModal<?= (int) $doctor->doctorId ?>">
                                        <i class="fa-regular fa-pen-to-square"></i> Edit
                                    </button>
                                    <a href="?delete_id=<?= (int) $doctor->doctorId ?>" class="das-btn das-btn-danger-soft das-btn-sm flex-grow-1" onclick="return confirm('Are you sure you want to delete this doctor?');">
                                        <i class="fa-regular fa-trash-can"></i> Delete
                                    </a>
                                </div>
                            </div>
                        </div>

                        <div class="modal fade" id="editDoctorModal<?= (int) $doctor->doctorId ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content rounded-4 border-0 shadow-lg">
                                    <form method="post">
                                        <div class="modal-header border-bottom">
                                            <h5 class="modal-title fw-bold">Edit Doctor Info</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body p-4 d-flex flex-column gap-3">
                                            <input type="hidden" name="edit_doctor_id" value="<?= (int) $doctor->doctorId ?>">
                                            <div>
                                                <label class="das-label">Name</label>
                                                <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($doctor->name) ?>" required>
                                            </div>
                                            <div>
                                                <label class="das-label">Job Type</label>
                                                <input type="text" name="job_type" class="form-control" value="<?= htmlspecialchars($doctor->jobType) ?>" required>
                                            </div>
                                            <div>
                                                <label class="das-label">Gender</label>
                                                <input type="text" name="gender" class="form-control" value="<?= htmlspecialchars($doctor->gender) ?>" required>
                                            </div>
                                            <div>
                                                <label class="das-label">Experience (Years)</label>
                                                <input type="number" name="experience" class="form-control" value="<?= htmlspecialchars($doctor->experience) ?>" required>
                                            </div>
                                            <div>
                                                <label class="das-label">Consultation Fee</label>
                                                <input type="number" name="consultation_fee" class="form-control" value="<?= htmlspecialchars((string) $doctor->consultationFee) ?>" required>
                                            </div>
                                        </div>
                                        <div class="modal-footer border-top">
                                            <button type="button" class="das-btn das-btn-secondary das-btn-sm" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" class="das-btn das-btn-primary das-btn-sm">Save Changes</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="das-empty-state">
                    <i class="fa-solid fa-user-doctor"></i>
                    <p class="mb-0">No doctors found for this hospital.</p>
                </div>
            <?php endif; ?>
        <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/DAS/assets/js/das-ui.js?v=9"></script>
    <script>
        (function () {
            const hospitalIdInput = document.getElementById('hospital_id');
            const docFilterInput = document.getElementById('hospitalDoctorFilter');
            const resultWrap = document.getElementById('hospitalDoctorsResultWrap');
            let timer = null;
            let reqSeq = 0;

            function escapeHtml(val) {
                return String(val ?? '').replace(/[&<>"']/g, function (c) {
                    return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[c];
                });
            }

            function renderHospitalDoctors(data) {
                const hospitalName = data && data.hospital_name ? String(data.hospital_name) : '';
                const doctors = (data && Array.isArray(data.doctors)) ? data.doctors : [];
                if (!hospitalName) {
                    resultWrap.innerHTML = `
                        <div class="das-empty-state">
                            <i class="fa-solid fa-hospital"></i>
                            <p class="mb-0">No hospital found for that ID.</p>
                        </div>`;
                    return;
                }

                if (doctors.length === 0) {
                    resultWrap.innerHTML = `
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                            <h4 class="fw-bold mb-0">${escapeHtml(hospitalName)}</h4>
                            <span class="das-badge das-badge-teal">0 doctors</span>
                        </div>
                        <div class="das-empty-state">
                            <i class="fa-solid fa-user-doctor"></i>
                            <p class="mb-0">No doctors found for this hospital.</p>
                        </div>`;
                    return;
                }

                let cardsHtml = '';
                doctors.forEach(function (doc) {
                    const id = Number(doc.doctor_id);
                    const fee = Number(doc.consultation_fee || 0).toLocaleString();
                    cardsHtml += `
                        <div class="col-md-6 col-lg-4 das-search-item">
                            <div class="das-card das-card-hover p-4 h-100 d-flex flex-column">
                                <span class="das-badge das-badge-teal align-self-start mb-2">${escapeHtml(doc.job_type)}</span>
                                <h5 class="fw-bold mb-3">${escapeHtml(doc.name)}</h5>
                                <div class="small text-secondary d-flex flex-column gap-1 mb-4 flex-grow-1">
                                    <div><strong>Gender:</strong> ${escapeHtml(doc.gender)}</div>
                                    <div><strong>Experience:</strong> ${escapeHtml(doc.experience)} years</div>
                                    <div><strong>Consultation Fee:</strong> ${escapeHtml(fee)} MMK</div>
                                </div>
                                <div class="d-flex flex-wrap gap-2 pt-3 border-top">
                                    <button type="button" class="das-btn das-btn-warning-soft das-btn-sm flex-grow-1" data-bs-toggle="modal" data-bs-target="#editDoctorModal${id}">
                                        <i class="fa-regular fa-pen-to-square"></i> Edit
                                    </button>
                                    <a href="?delete_id=${id}" class="das-btn das-btn-danger-soft das-btn-sm flex-grow-1" onclick="return confirm('Are you sure you want to delete this doctor?');">
                                        <i class="fa-regular fa-trash-can"></i> Delete
                                    </a>
                                </div>
                            </div>
                        </div>`;
                });

                resultWrap.innerHTML = `
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                        <h4 class="fw-bold mb-0" id="hospitalResultTitle">${escapeHtml(hospitalName)}</h4>
                        <span class="das-badge das-badge-teal" id="hospitalResultCount">${doctors.length} doctors</span>
                    </div>
                    <div class="row g-4" id="hospitalDoctorsGrid">${cardsHtml}</div>`;

                if (docFilterInput && window.DASUI && window.DASUI.applyRealtimeFilter) {
                    window.DASUI.applyRealtimeFilter(docFilterInput);
                }
            }

            if (hospitalIdInput) {
                hospitalIdInput.addEventListener('input', function () {
                    clearTimeout(timer);
                    const val = hospitalIdInput.value.trim();
                    if (!val) {
                        resultWrap.innerHTML = '';
                        return;
                    }
                    timer = setTimeout(function () {
                        const seq = ++reqSeq;
                        DASSkeleton.setTopBar(true);
                        fetch('/DAS/hospital-admin?ajax=1&hospital_id=' + encodeURIComponent(val))
                            .then(function (r) { return r.json(); })
                            .then(function (data) {
                                if (seq !== reqSeq) return;
                                DASSkeleton.setTopBar(false);
                                renderHospitalDoctors(data);
                            })
                            .catch(function () {
                                if (seq !== reqSeq) return;
                                DASSkeleton.setTopBar(false);
                            });
                    }, 160);
                });
            }
        })();
    </script>
</body>

</html>
