<?php
/** @var list<\App\Directory\Application\DTO\DoctorSummaryDto> $doctors */
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DAS Hospital Admin — Add Doctor Availability</title>
    <?php require dirname(__DIR__, 4) . '/Shared/Presentation/Http/View/head_assets.php'; ?>
    <script src="/DAS/assets/js/vendor/jquery.min.js"></script>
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
            <h1 data-i18n="dash_add_availability">Add Doctor Availability</h1>
            <p>Assign weekly consultation days and time windows for a doctor at your hospital.</p>
        </div>
    </section>

    <div class="container pb-5" style="max-width: 780px;">
        <div class="das-card p-3 p-sm-4 p-md-5">
            <form method="post" data-skeleton-sync>
                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label for="doctorSearch" class="das-label mb-0">Real-Time Doctor Search</label>
                        <span class="das-badge das-badge-teal" id="doctorMatchBadge"><?= count($doctors) ?> doctors</span>
                    </div>
                    <div class="das-input-group">
                        <i class="fa-solid fa-magnifying-glass das-input-icon"></i>
                        <input type="search" id="doctorSearch" class="form-control das-input-with-icon" placeholder="Type doctor name or specialty to filter in real time..." autocomplete="off">
                    </div>
                </div>

                <div class="mb-4">
                    <label for="doctorDropdown" class="das-label">Select Doctor</label>
                    <select name="doctor_id" id="doctorDropdown" class="form-select" required>
                        <option value="">-- Select a Doctor --</option>
                        <?php foreach ($doctors as $doctor): ?>
                            <option value="<?= (int) $doctor->doctorId ?>">
                                <?= htmlspecialchars($doctor->name) ?> — <?= htmlspecialchars($doctor->jobType) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-4">
                    <label class="das-label mb-2">Available Days &amp; Time Windows</label>
                    <div id="available_days_container" class="d-flex flex-column gap-2">
                        <?php
                        $days = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
                        foreach ($days as $day):
                            ?>
                            <div class="available-day-container d-flex flex-column flex-sm-row align-items-stretch align-items-sm-center justify-content-between gap-2 gap-sm-3 p-3 rounded-3 bg-light border">
                                <label class="d-flex align-items-center gap-2 fw-semibold mb-0 cursor-pointer" style="min-width: 90px;">
                                    <input class="form-check-input m-0" type="checkbox" name="available_days[]" value="<?= $day ?>" onclick="toggleTextInput(this)">
                                    <span><?= $day ?></span>
                                </label>
                                <input type="text" name="available_times[]" class="form-control time-input" placeholder="e.g. 12PM-2PM" disabled>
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
                            <i class="fa-solid fa-check"></i> Save Availability
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/DAS/assets/js/das-ui.js?v=9"></script>
    <script>
        $(document).ready(function () {
            const dropdown = document.getElementById('doctorDropdown');
            const badge = document.getElementById('doctorMatchBadge');
            const allOptions = Array.from(dropdown.options)
                .filter(function (opt) { return opt.value !== ''; })
                .map(function (opt) {
                    return { value: opt.value, text: opt.text.trim() };
                });

            $('#doctorSearch').on('input search', function () {
                const query = ($(this).val() || '').trim().toLowerCase();
                const currentVal = dropdown.value;
                const matched = query === ''
                    ? allOptions
                    : allOptions.filter(function (item) {
                        return item.text.toLowerCase().indexOf(query) !== -1;
                    });

                dropdown.innerHTML = '';
                const placeholderOpt = document.createElement('option');
                placeholderOpt.value = '';
                placeholderOpt.textContent = matched.length > 0
                    ? '-- Select a Doctor --'
                    : '-- No matching doctors found --';
                dropdown.appendChild(placeholderOpt);

                matched.forEach(function (item) {
                    const opt = document.createElement('option');
                    opt.value = item.value;
                    opt.textContent = item.text;
                    dropdown.appendChild(opt);
                });

                if (matched.some(function (item) { return item.value === currentVal; })) {
                    dropdown.value = currentVal;
                } else if (query !== '' && matched.length > 0) {
                    dropdown.value = matched[0].value;
                }

                if (badge) {
                    badge.textContent = query === ''
                        ? allOptions.length + ' doctors'
                        : matched.length + ' matching';
                }
            });
        });

        function toggleTextInput(checkbox) {
            const textInput = checkbox.closest('.available-day-container').querySelector('.time-input');
            textInput.disabled = !checkbox.checked;
            if (!checkbox.checked) {
                textInput.value = '';
            } else {
                textInput.focus();
            }
        }
    </script>
</body>

</html>
