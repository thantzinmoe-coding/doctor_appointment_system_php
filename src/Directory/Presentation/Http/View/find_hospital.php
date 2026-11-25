<?php
/** @var bool $isLoggedIn */
/** @var string $userEmail */
/** @var string $profileImage */
$activeNav = 'hospital';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DAS Healthcare — Find Hospitals</title>
    <?php require dirname(__DIR__, 4) . '/Shared/Presentation/Http/View/head_assets.php'; ?>
</head>

<body>
    <?php require dirname(__DIR__, 4) . '/Shared/Presentation/Http/View/public_nav.php'; ?>

    <section class="das-page-header">
        <div class="container">
            <h1 data-i18n="hos_page_title">Find Partner Hospitals</h1>
            <p data-i18n="hos_page_sub">Search hospitals by name or township and view emergency availability.</p>
        </div>
    </section>

    <input type="hidden" name="useremail" id="useremail" value="<?php echo htmlspecialchars($userEmail); ?>">

    <div class="container pb-5">
        <!-- Search & Filter Bar -->
        <div class="das-card p-3 p-md-4 mb-4">
            <div class="row g-3 align-items-center">
                <div class="col-md-5">
                    <div class="das-input-group">
                        <i class="fa-solid fa-hospital das-input-icon"></i>
                        <input
                            type="search"
                            id="searchHospital"
                            class="form-control das-input-with-icon"
                            placeholder="Search by hospital name or specialty..."
                            data-i18n-placeholder="hos_search_ph"
                            autocomplete="off"
                        >
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="das-input-group">
                        <i class="fa-solid fa-location-dot das-input-icon"></i>
                        <input
                            type="search"
                            id="filterLocation"
                            class="form-control das-input-with-icon"
                            placeholder="Filter by township or city..."
                            data-i18n-placeholder="hos_location_ph"
                            autocomplete="off"
                        >
                    </div>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="button" onclick="fetchHospitals()" class="das-btn das-btn-primary flex-grow-1">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <span data-i18n="hos_search_btn">Search</span>
                    </button>
                    <button type="button" id="resetHospitalSearchBtn" class="das-btn das-btn-secondary" title="Reset filters">
                        <i class="fa-solid fa-rotate-left"></i>
                    </button>
                </div>
            </div>
            <div class="mt-3 pt-2 border-top d-flex align-items-center justify-content-between flex-wrap gap-2">
                <label class="form-check form-switch m-0 d-flex align-items-center gap-2 cursor-pointer">
                    <input class="form-check-input m-0" type="checkbox" id="emergencyOnlyToggle">
                    <span class="small fw-semibold text-danger">
                        <i class="fa-solid fa-truck-medical me-1"></i>
                        <span data-i18n="hos_emg_yes">24/7 Emergency Available</span>
                    </span>
                </label>
                <span class="small text-muted" id="hospitalCountLabel"></span>
            </div>
        </div>

        <!-- Hospital Cards Grid (pre-rendered skeleton on initial paint) -->
        <div id="hospitalList" class="row g-4">
            <?php for ($i = 0; $i < 6; $i++): ?>
                <div class="col-md-6 col-lg-4 das-skeleton-item">
                    <div class="das-card h-100 overflow-hidden d-flex flex-column">
                        <div class="das-skeleton das-skeleton-thumb"></div>
                        <div class="das-card-body d-flex flex-column gap-2 flex-grow-1">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <div class="das-skeleton das-skeleton-badge" style="width: 130px;"></div>
                                <div class="das-skeleton das-skeleton-badge" style="width: 52px;"></div>
                            </div>
                            <div class="das-skeleton das-skeleton-line lg mb-1" style="width: 78%;"></div>
                            <div class="das-skeleton das-skeleton-line sm" style="width: 88%;"></div>
                            <div class="das-skeleton das-skeleton-line sm" style="width: 72%;"></div>
                            <div class="das-skeleton das-skeleton-line sm mb-3" style="width: 64%;"></div>
                            <div class="das-skeleton das-skeleton-btn w-100 mt-auto"></div>
                        </div>
                    </div>
                </div>
            <?php endfor; ?>
        </div>
    </div>

    <?php require dirname(__DIR__, 4) . '/Shared/Presentation/Http/View/public_footer.php'; ?>

    <script>
        let cachedHospitals = [];
        let allHospitalsCache = [];
        let hospitalSearchTimer = null;
        let hospitalReqSeq = 0;

        function escapeHtml(val) {
            return String(val ?? '').replace(/[&<>"']/g, function (c) {
                return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[c];
            });
        }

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

        function fetchHospitals(isRealtimeKeystroke) {
            const search = document.getElementById('searchHospital').value.trim();
            const location = document.getElementById('filterLocation').value.trim();
            const hospitalList = document.getElementById('hospitalList');
            const reqId = ++hospitalReqSeq;

            DASSkeleton.setTopBar(true);
            if (!isRealtimeKeystroke || allHospitalsCache.length === 0) {
                hospitalList.innerHTML = DASSkeleton.hospitalCards(6);
            }

            fetch('/DAS/api/hospitals?search=' + encodeURIComponent(search) + '&location=' + encodeURIComponent(location))
                .then(function (response) { return response.json(); })
                .then(function (data) {
                    if (reqId !== hospitalReqSeq) return;
                    DASSkeleton.setTopBar(false);
                    cachedHospitals = Array.isArray(data) ? data : [];
                    if (search === '' && location === '') {
                        allHospitalsCache = cachedHospitals.slice();
                    }
                    renderFilteredHospitals();
                })
                .catch(function (error) {
                    if (reqId !== hospitalReqSeq) return;
                    DASSkeleton.setTopBar(false);
                    console.error('Error fetching hospitals:', error);
                });
        }

        function renderFilteredHospitals() {
            const emgOnly = document.getElementById('emergencyOnlyToggle').checked;
            const search = document.getElementById('searchHospital').value.trim().toLowerCase();
            const location = document.getElementById('filterLocation').value.trim().toLowerCase();

            const list = cachedHospitals.filter(function (h) {
                if (emgOnly && Number(h.emergency_services) !== 1) return false;
                if (search !== '') {
                    const nameMatch = String(h.name || '').toLowerCase().indexOf(search) !== -1;
                    const specMatch = String(h.specialty || '').toLowerCase().indexOf(search) !== -1;
                    if (!nameMatch && !specMatch) return false;
                }
                if (location !== '') {
                    const locMatch = String(h.location || '').toLowerCase().indexOf(location) !== -1;
                    if (!locMatch) return false;
                }
                return true;
            });
            displayHospitals(list);
        }

        function displayHospitals(hospitals) {
            const hospitalList = document.getElementById('hospitalList');
            const countLabel = document.getElementById('hospitalCountLabel');
            countLabel.textContent = hospitals.length + ' ' + (DASUI.getLang() === 'my' ? 'ဆေးရုံ' : 'hospitals');

            if (hospitals.length === 0) {
                hospitalList.innerHTML = `
                    <div class="col-12">
                        <div class="das-empty-state">
                            <i class="fa-solid fa-hospital"></i>
                            <p class="mb-0 fw-semibold">${DASUI.t('hos_no_results', 'No hospitals found matching your search.')}</p>
                        </div>
                    </div>`;
                return;
            }

            const useremail = document.getElementById('useremail').value;
            const labelLoc = DASUI.t('hos_location', 'Location');
            const labelSpec = DASUI.t('hos_specialty', 'Specialty');
            const labelContact = DASUI.t('hos_contact', 'Contact');
            const labelEmgYes = DASUI.t('hos_emg_yes', '24/7 Emergency Available');
            const labelEmgNo = DASUI.t('hos_emg_no', 'Standard Care Only');
            const labelBook = DASUI.t('hos_book_btn', 'Book at Hospital');

            let html = '';
            hospitals.forEach(function (hospital) {
                const rawImg = String(hospital.profile_image || '').trim();
                const thumbSrc = rawImg
                    ? (/^(https?:\/\/|\/)/i.test(rawImg) ? rawImg : '/DAS/uploads/' + rawImg)
                    : '/DAS/assets/images/hospital1.jpg';
                const emgBadge = Number(hospital.emergency_services) === 1
                    ? `<span class="das-badge das-badge-danger"><i class="fa-solid fa-truck-medical"></i> ${labelEmgYes}</span>`
                    : `<span class="das-badge das-badge-slate">${labelEmgNo}</span>`;
                const ratingVal = hospital.rating ? Number(hospital.rating).toFixed(1) : '—';

                const actionHtml = <?php echo $isLoggedIn ? 'true' : 'false'; ?>
                    ? `<form method="POST" action="/DAS/booking-hospital" class="m-0">
                           <input type="hidden" name="hospital_id" value="${escapeHtml(hospital.hospital_id)}">
                           <input type="hidden" name="email" value="${escapeHtml(useremail)}">
                           <button type="submit" class="das-btn das-btn-primary w-100">
                               <i class="fa-regular fa-calendar-check"></i> ${labelBook}
                           </button>
                       </form>`
                    : `<button type="button" onclick="redirectToLogin()" class="das-btn das-btn-primary w-100">
                           <i class="fa-regular fa-calendar-check"></i> ${labelBook}
                       </button>`;

                html += `
                    <div class="col-md-6 col-lg-4">
                        <div class="das-card das-card-hover h-100 d-flex flex-column overflow-hidden">
                            <img src="${escapeHtml(thumbSrc)}" onerror="this.src='/DAS/assets/images/hospital1.jpg'" class="das-hospital-thumb" alt="${escapeHtml(hospital.name)}">
                            <div class="das-card-body d-flex flex-column flex-grow-1">
                                <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                                    ${emgBadge}
                                    <span class="das-badge das-badge-warning"><i class="fa-solid fa-star"></i> ${escapeHtml(ratingVal)}</span>
                                </div>
                                <h5 class="fw-bold text-dark mb-2">${escapeHtml(hospital.name)}</h5>
                                <div class="small text-secondary d-flex flex-column gap-1 mb-3 flex-grow-1">
                                    <div><i class="fa-solid fa-location-dot me-2 text-success"></i><strong>${labelLoc}:</strong> ${escapeHtml(hospital.location)}</div>
                                    <div><i class="fa-solid fa-stethoscope me-2 text-success"></i><strong>${labelSpec}:</strong> ${escapeHtml(hospital.specialty || '—')}</div>
                                    <div><i class="fa-solid fa-phone me-2 text-success"></i><strong>${labelContact}:</strong> ${escapeHtml(hospital.contact || '—')}</div>
                                </div>
                                <div class="mt-auto">${actionHtml}</div>
                            </div>
                        </div>
                    </div>`;
            });
            hospitalList.innerHTML = html;
        }

        function handleRealtimeHospitalInput() {
            if (allHospitalsCache.length > 0) {
                cachedHospitals = allHospitalsCache;
                renderFilteredHospitals();
            }
            clearTimeout(hospitalSearchTimer);
            hospitalSearchTimer = setTimeout(function () {
                fetchHospitals(true);
            }, 160);
        }

        ['input', 'search'].forEach(function (evtName) {
            document.getElementById('searchHospital').addEventListener(evtName, handleRealtimeHospitalInput);
            document.getElementById('filterLocation').addEventListener(evtName, handleRealtimeHospitalInput);
        });

        document.getElementById('resetHospitalSearchBtn').addEventListener('click', function () {
            document.getElementById('searchHospital').value = '';
            document.getElementById('filterLocation').value = '';
            document.getElementById('emergencyOnlyToggle').checked = false;
            clearTimeout(hospitalSearchTimer);
            if (allHospitalsCache.length > 0) {
                cachedHospitals = allHospitalsCache;
                renderFilteredHospitals();
            } else {
                fetchHospitals(false);
            }
        });

        document.getElementById('emergencyOnlyToggle').addEventListener('change', renderFilteredHospitals);
        window.addEventListener('das:langchange', renderFilteredHospitals);

        document.addEventListener('DOMContentLoaded', function () {
            fetchHospitals(false);
        });
    </script>
</body>

</html>
