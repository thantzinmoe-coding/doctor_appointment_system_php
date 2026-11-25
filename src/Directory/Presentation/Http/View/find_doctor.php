<?php
/** @var list<string> $jobTypes */
/** @var list<\App\Directory\Application\DTO\DoctorSummaryDto> $initialDoctors */
/** @var bool $isLoggedIn */
/** @var string $userEmail */
/** @var string $profileImage */
$activeNav = 'doctor';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DAS Healthcare — Find Doctors</title>
    <?php require dirname(__DIR__, 4) . '/Shared/Presentation/Http/View/head_assets.php'; ?>
    <script src="/DAS/assets/js/vendor/jquery.min.js"></script>
</head>

<body>
    <?php require dirname(__DIR__, 4) . '/Shared/Presentation/Http/View/public_nav.php'; ?>

    <section class="das-page-header">
        <div class="container">
            <h1 data-i18n="doc_page_title">Find Your Specialist</h1>
            <p data-i18n="doc_page_sub">Search by name, specialty, or credentials and book an appointment online.</p>
        </div>
    </section>

    <div class="container pb-5">
        <div class="row g-4">
            <!-- Mobile Filter Toggle -->
            <div class="col-12 d-lg-none">
                <button
                    class="das-btn das-btn-secondary w-100 justify-content-between"
                    type="button"
                    data-bs-toggle="collapse"
                    data-bs-target="#doctorFilterCollapse"
                    aria-expanded="false"
                    aria-controls="doctorFilterCollapse"
                >
                    <span class="d-inline-flex align-items-center gap-2">
                        <i class="fa-solid fa-sliders text-success"></i>
                        <span data-i18n="doc_filters">Filters</span>
                    </span>
                    <i class="fa-solid fa-chevron-down small"></i>
                </button>
            </div>

            <!-- Left Filter Panel -->
            <aside class="col-lg-3 collapse d-lg-block" id="doctorFilterCollapse">
                <div class="das-filter-panel">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <h5 class="fw-bold mb-0 d-flex align-items-center gap-2">
                            <i class="fa-solid fa-sliders text-success"></i>
                            <span data-i18n="doc_filters">Filters</span>
                        </h5>
                        <button type="button" id="reset-filters-btn" class="btn btn-link btn-sm text-decoration-none p-0 text-muted">
                            <i class="fa-solid fa-rotate-left me-1"></i>Reset
                        </button>
                    </div>

                    <div class="mb-4">
                        <div class="small fw-bold text-uppercase text-muted mb-2" data-i18n="doc_specialty">Specialty</div>
                        <div class="das-input-group mb-2">
                            <i class="fa-solid fa-magnifying-glass das-input-icon"></i>
                            <input
                                type="search"
                                id="specialty-filter-input"
                                class="form-control form-control-sm das-input-with-icon"
                                placeholder="Filter specialties..."
                                autocomplete="off"
                            >
                        </div>
                        <div class="das-filter-scroll" id="specialty-chip-list">
                            <label class="das-radio-chip">
                                <input type="radio" name="specialty" value="All" checked>
                                <span data-i18n="doc_all">All</span>
                            </label>
                            <?php if ($jobTypes !== []): ?>
                                <?php foreach ($jobTypes as $jobType): ?>
                                    <?php $escapedJobType = htmlspecialchars($jobType); ?>
                                    <label class="das-radio-chip" data-specialty-chip="<?php echo strtolower($escapedJobType); ?>">
                                        <input type="radio" name="specialty" value="<?php echo $escapedJobType; ?>">
                                        <span><?php echo $escapedJobType; ?></span>
                                    </label>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div>
                        <div class="small fw-bold text-uppercase text-muted mb-2" data-i18n="doc_gender">Gender</div>
                        <label class="das-radio-chip">
                            <input type="radio" name="gender" value="All" checked>
                            <span data-i18n="doc_all">All</span>
                        </label>
                        <label class="das-radio-chip">
                            <input type="radio" name="gender" value="Male">
                            <span data-i18n="doc_male">Male</span>
                        </label>
                        <label class="das-radio-chip">
                            <input type="radio" name="gender" value="Female">
                            <span data-i18n="doc_female">Female</span>
                        </label>
                    </div>
                </div>
            </aside>

            <!-- Search & Results Grid -->
            <main class="col-lg-9">
                <div class="das-card p-3 mb-4">
                    <div class="das-input-group">
                        <i class="fa-solid fa-magnifying-glass das-input-icon"></i>
                        <input
                            type="text"
                            id="search-box"
                            class="form-control das-input-with-icon"
                            placeholder="Search doctors by name, specialty, or credentials..."
                            data-i18n-placeholder="doc_search_ph"
                        >
                    </div>
                </div>

                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h4 class="fw-bold mb-0" data-i18n="doc_results_title">Available Doctors</h4>
                </div>

                <div id="doctor-list" class="row g-3">
                    <?php if ($initialDoctors !== []): ?>
                        <?php $doctors = $initialDoctors; ?>
                        <?php require __DIR__ . '/doctor_cards.php'; ?>
                    <?php else: ?>
                        <div class="col-12">
                            <div class="das-empty-state">
                                <i class="fa-solid fa-user-doctor"></i>
                                <p class="mb-0 fw-semibold" data-i18n="doc_no_results">No doctors matched your criteria.</p>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="text-center mt-4">
                    <button id="load-more" class="das-btn das-btn-soft das-btn-lg">
                        <i class="fa-solid fa-chevron-down"></i>
                        <span data-i18n="doc_load_more">Load More Doctors</span>
                    </button>
                </div>
            </main>
        </div>
    </div>

    <?php require dirname(__DIR__, 4) . '/Shared/Presentation/Http/View/public_footer.php'; ?>

    <script>
        function redirectToLogin() {
            Notiflix.Report.warning(
                DASUI.t('doc_login_required_title', 'Sign In Required'),
                DASUI.t('doc_login_required_msg', 'Please sign in to your account to book an appointment.'),
                'OK',
                function () {
                    window.location.href = '/DAS/login';
                }
            );
        }

        $(document).ready(function () {
            let offset = 20;

            function refreshCardTranslations() {
                if (window.DASUI) {
                    DASUI.applyTranslations(document.getElementById('doctor-list'));
                }
            }

            $('#load-more').click(function () {
                const btn = $(this);
                const list = $('#doctor-list');
                btn.prop('disabled', true).addClass('das-btn-skeleton');
                DASSkeleton.setTopBar(true);
                list.append(DASSkeleton.doctorCards(2));
                $.ajax({
                    url: '/DAS/api/doctors',
                    type: 'POST',
                    data: { offset: offset },
                    success: function (data) {
                        DASSkeleton.setTopBar(false);
                        list.find('.das-skeleton-item').remove();
                        btn.prop('disabled', false).removeClass('das-btn-skeleton');
                        if ($.trim(data) !== '') {
                            list.append(data);
                            refreshCardTranslations();
                            offset += 20;
                        } else {
                            btn.hide();
                        }
                    },
                    error: function () {
                        DASSkeleton.setTopBar(false);
                        list.find('.das-skeleton-item').remove();
                        btn.prop('disabled', false).removeClass('das-btn-skeleton');
                    }
                });
            });

            let searchTimer = null;
            let doctorSearchSeq = 0;

            function runRealtimeDoctorSearch() {
                const query = $('#search-box').val().trim();
                const selectedJobType = $("input[name='specialty']:checked").val() || 'All';
                const selectedGender = $("input[name='gender']:checked").val() || 'All';
                const reqId = ++doctorSearchSeq;

                DASSkeleton.setTopBar(true);
                $('#doctor-list').html(DASSkeleton.doctorCards(4));

                if (query === '' && selectedJobType === 'All' && selectedGender === 'All') {
                    $.ajax({
                        url: '/DAS/api/doctors',
                        type: 'POST',
                        data: { offset: 0 },
                        success: function (data) {
                            if (reqId !== doctorSearchSeq) return;
                            DASSkeleton.setTopBar(false);
                            $('#doctor-list').html(data);
                            refreshCardTranslations();
                            $('#load-more').show();
                            offset = 20;
                        },
                        error: function () {
                            if (reqId !== doctorSearchSeq) return;
                            DASSkeleton.setTopBar(false);
                        }
                    });
                    return;
                }

                $.ajax({
                    url: '/DAS/api/doctors/search',
                    type: 'POST',
                    data: {
                        search: query,
                        job_type: selectedJobType,
                        gender: selectedGender
                    },
                    success: function (data) {
                        if (reqId !== doctorSearchSeq) return;
                        DASSkeleton.setTopBar(false);
                        $('#doctor-list').html(data);
                        refreshCardTranslations();
                        $('#load-more').hide();
                    },
                    error: function () {
                        if (reqId !== doctorSearchSeq) return;
                        DASSkeleton.setTopBar(false);
                    }
                });
            }

            $('#search-box').on('input search', function () {
                clearTimeout(searchTimer);
                searchTimer = setTimeout(runRealtimeDoctorSearch, 150);
            });

            $("input[name='specialty'], input[name='gender']").on('change', function () {
                clearTimeout(searchTimer);
                runRealtimeDoctorSearch();
            });

            $('#specialty-filter-input').on('input search', function () {
                const term = ($(this).val() || '').trim().toLowerCase();
                $('#specialty-chip-list [data-specialty-chip]').each(function () {
                    const chipVal = ($(this).attr('data-specialty-chip') || '').toLowerCase();
                    $(this).toggleClass('d-none', term !== '' && chipVal.indexOf(term) === -1);
                });
            });

            $('#reset-filters-btn').on('click', function () {
                $('#search-box').val('');
                $('#specialty-filter-input').val('').trigger('input');
                $("input[name='specialty'][value='All']").prop('checked', true);
                $("input[name='gender'][value='All']").prop('checked', true).trigger('change');
            });
        });
    </script>
</body>

</html>
