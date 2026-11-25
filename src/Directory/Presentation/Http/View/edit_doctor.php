<?php
/** @var array{doctor_id:int, name:string, job_type:string, available_day:string, available_time:string} $doctor */
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DAS Hospital Admin — Edit Doctor Schedule</title>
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
            <h1>Edit Doctor &amp; Schedule</h1>
            <p>Update doctor name, specialty, and available consultation slots.</p>
        </div>
    </section>

    <div class="container pb-5" style="max-width: 780px;">
        <div class="das-card p-3 p-sm-4 p-md-5">
            <form method="post" data-skeleton-sync>
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label class="das-label">Doctor Name</label>
                        <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($doctor['name']) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="das-label">Specialty</label>
                        <input type="text" name="job_type" class="form-control" value="<?= htmlspecialchars($doctor['job_type']) ?>" required>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="das-label mb-2">Available Days &amp; Time Windows</label>
                    <div id="available_days_container" class="d-flex flex-column gap-2">
                        <?php
                        $days = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
                        $selectedDays = array_map('trim', explode(',', $doctor['available_day'] ?? ''));
                        $selectedTimes = array_map('trim', explode(',', $doctor['available_time'] ?? ''));
                        $timeIndex = 0;
                        foreach ($days as $day):
                            $isChecked = in_array($day, $selectedDays, true);
                            $time = $isChecked ? ($selectedTimes[$timeIndex++] ?? '') : '';
                            ?>
                            <div class="available-day-container d-flex flex-column flex-sm-row align-items-stretch align-items-sm-center justify-content-between gap-2 gap-sm-3 p-3 rounded-3 bg-light border">
                                <label class="d-flex align-items-center gap-2 fw-semibold mb-0" style="min-width: 90px;">
                                    <input class="form-check-input m-0" type="checkbox" name="available_days[]" value="<?= $day ?>" onclick="toggleTextInput(this)" <?= $isChecked ? 'checked' : '' ?>>
                                    <span><?= $day ?></span>
                                </label>
                                <input type="text" name="available_times[]" class="form-control time-input" placeholder="e.g. 12pm-2pm" value="<?= htmlspecialchars($time) ?>" <?= $isChecked ? '' : 'disabled' ?>>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="row g-3 flex-column-reverse flex-sm-row">
                    <div class="col-sm-6">
                        <a href="/DAS/adminDashboard-hospital" class="das-btn das-btn-secondary das-btn-lg w-100">Cancel</a>
                    </div>
                    <div class="col-sm-6">
                        <button type="submit" class="das-btn das-btn-primary das-btn-lg w-100">
                            <i class="fa-solid fa-check"></i> Update Doctor
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/DAS/assets/js/das-ui.js?v=9"></script>
    <script>
        function toggleTextInput(checkbox) {
            const textInput = checkbox.closest('.available-day-container').querySelector('.time-input');
            textInput.disabled = !checkbox.checked;
            if (!checkbox.checked) {
                textInput.value = '';
            }
        }
    </script>
</body>

</html>
