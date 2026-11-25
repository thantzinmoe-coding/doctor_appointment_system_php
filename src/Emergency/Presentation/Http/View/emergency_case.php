<?php
/** @var list<\App\Directory\Application\DTO\HospitalSummaryDto> $hospitals */
/** @var string $submissionScript */
$activeNav = 'emergency';
$isLoggedIn = !empty($_SESSION['loggedin']);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DAS Healthcare — Emergency Assistance</title>
    <?php require dirname(__DIR__, 4) . '/Shared/Presentation/Http/View/head_assets.php'; ?>
</head>

<body>
    <?php require dirname(__DIR__, 4) . '/Shared/Presentation/Http/View/public_nav.php'; ?>

    <section class="das-page-header" style="background: linear-gradient(135deg, #7f1d1d 0%, #b91c1c 100%);">
        <div class="container">
            <span class="das-hero-pill mb-2">
                <i class="fa-solid fa-truck-medical"></i> 24/7 Urgent Response
            </span>
            <h1 data-i18n="emg_title">Emergency Medical Assistance</h1>
            <p data-i18n="emg_sub">Send an immediate alert with your symptoms and location to an emergency-capable hospital.</p>
        </div>
    </section>

    <div class="container pb-5">
        <div class="row g-4">
            <div class="col-lg-7">
                <div class="das-card p-4" id="emergencyFormCard">
                    <form id="emergencyFormData" method="POST" action="">
                        <div class="mb-3">
                            <label for="patientName" class="das-label" data-i18n="emg_patient_name">Patient Full Name</label>
                            <input
                                type="text"
                                id="patientName"
                                name="patient_name"
                                class="form-control"
                                placeholder="Enter patient name"
                                data-i18n-placeholder="emg_patient_ph"
                                required
                            >
                        </div>

                        <div class="mb-3">
                            <label for="symptoms" class="das-label" data-i18n="emg_symptoms">Describe Symptoms / Emergency</label>
                            <textarea
                                id="symptoms"
                                name="symptoms"
                                class="form-control"
                                rows="3"
                                placeholder="e.g., severe chest pain, shortness of breath"
                                data-i18n-placeholder="emg_symptoms_ph"
                                required
                            ></textarea>
                        </div>

                        <div class="mb-4">
                            <label for="hospital" class="das-label" data-i18n="emg_hospital">Select 24/7 Emergency Hospital</label>
                            <select id="hospital" name="hospital_id" class="form-select" required>
                                <?php if ($hospitals !== []): ?>
                                    <?php foreach ($hospitals as $hospital): ?>
                                        <option value="<?= (int) $hospital->hospitalId ?>">
                                            <?= htmlspecialchars($hospital->name) ?> — <?= htmlspecialchars($hospital->location) ?>
                                        </option>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <option value="" disabled>No hospitals with emergency services available</option>
                                <?php endif; ?>
                            </select>
                        </div>

                        <div class="p-3 rounded-3 bg-light border mb-4" id="locationBox">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                                <span class="fw-bold text-dark">
                                    <i class="fa-solid fa-location-crosshairs text-danger me-1"></i>
                                    <span data-i18n="emg_location_section">Patient Location</span>
                                </span>
                                <button type="button" onclick="getLocation()" id="locationBtn" class="das-btn das-btn-soft das-btn-sm">
                                    <i class="fa-solid fa-location-arrow"></i>
                                    <span data-i18n="emg_share_loc">Detect My GPS Location</span>
                                </button>
                            </div>
                            <p id="locationStatus" class="small text-muted mb-3" data-i18n="emg_loc_not_shared">
                                Location not detected yet — click above or enter address manually below.
                            </p>
                            <div class="row g-2">
                                <div class="col-md-4">
                                    <label for="division" class="das-label small" data-i18n="emg_division">Region / Division</label>
                                    <input type="text" id="division" name="division" class="form-control" placeholder="Yangon">
                                </div>
                                <div class="col-md-4">
                                    <label for="township" class="das-label small" data-i18n="emg_township">Township</label>
                                    <input type="text" id="township" name="township" class="form-control" placeholder="Sanchaung">
                                </div>
                                <div class="col-md-4">
                                    <label for="street" class="das-label small" data-i18n="emg_street">Street Address</label>
                                    <input type="text" id="street" name="street" class="form-control" placeholder="Pyay Rd">
                                </div>
                            </div>
                            <input type="hidden" id="latitude" name="latitude">
                            <input type="hidden" id="longitude" name="longitude">
                        </div>

                        <div class="d-flex flex-column-reverse flex-sm-row flex-wrap gap-2">
                            <a href="/DAS/Home" class="das-btn das-btn-secondary das-btn-lg">
                                <span data-i18n="emg_back_home">Back to Home</span>
                            </a>
                            <button type="submit" id="submitBtn" class="das-btn das-btn-danger das-btn-lg flex-grow-1">
                                <i class="fa-solid fa-paper-plane"></i>
                                <span data-i18n="emg_submit">Send Emergency Request Now</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="das-card p-4 mb-4">
                    <h5 class="fw-bold mb-3 d-flex align-items-center gap-2">
                        <i class="fa-solid fa-clipboard-list text-danger"></i>
                        <span data-i18n="emg_summary_title">Live Request Preview</span>
                    </h5>
                    <div id="patientInfo" class="small text-secondary" data-i18n="emg_summary_empty">
                        Fill in the patient details to preview your emergency dispatch.
                    </div>
                </div>

                <div id="followUpSection" class="das-card p-4 border-success d-none" style="background: #ecfdf5;">
                    <h5 class="fw-bold text-success mb-2" id="followUpTitle">
                        <i class="fa-solid fa-circle-check me-1"></i> Emergency Alert Sent
                    </h5>
                    <p id="followUpDetails" class="small text-dark mb-0"></p>
                </div>
            </div>
        </div>
    </div>

    <?php require dirname(__DIR__, 4) . '/Shared/Presentation/Http/View/public_footer.php'; ?>

    <script>
        let locationShared = false;

        function scheduleFollowUp() {
            const followUpSection = document.getElementById('followUpSection');
            followUpSection.classList.remove('d-none');
            document.getElementById('followUpDetails').innerText =
                DASUI.getLang() === 'my'
                    ? 'သင်၏အရေးပေါ်အကြောင်းကြားစာကို ဆေးရုံသို့ ပေးပို့ပြီးပါပြီ။ ဆေးရုံအဖွဲ့မှ မကြာမီ ဆက်သွယ်ပါမည်။'
                    : 'Your emergency dispatch has been logged. Hospital staff have been alerted immediately.';
        }

        function updatePreview() {
            const name = document.getElementById('patientName').value.trim();
            const symptoms = document.getElementById('symptoms').value.trim();
            const hospitalSelect = document.getElementById('hospital');
            const hospitalText = hospitalSelect && hospitalSelect.selectedIndex >= 0
                ? hospitalSelect.options[hospitalSelect.selectedIndex].text
                : '';
            const division = document.getElementById('division').value.trim();
            const township = document.getElementById('township').value.trim();
            const street = document.getElementById('street').value.trim();
            const previewEl = document.getElementById('patientInfo');

            if (!name && !symptoms && !division && !township) {
                previewEl.textContent = DASUI.t('emg_summary_empty', 'Fill in the patient details to preview your emergency dispatch.');
                return;
            }

            const addr = [street, township, division].filter(Boolean).join(', ') || document.getElementById('locationStatus').innerText;
            previewEl.innerHTML = `
                <div class="d-flex flex-column gap-2">
                    <div><strong>Patient:</strong> ${name || '—'}</div>
                    <div><strong>Symptoms:</strong> ${symptoms || '—'}</div>
                    <div><strong>Hospital:</strong> ${hospitalText || '—'}</div>
                    <div><strong>Location:</strong> ${addr}</div>
                </div>`;
        }

        ['patientName', 'symptoms', 'hospital', 'division', 'township', 'street'].forEach(function (id) {
            const el = document.getElementById(id);
            if (el) el.addEventListener('input', updatePreview);
        });

        function getLocation() {
            if (!navigator.geolocation) {
                Notiflix.Notify.warning('Geolocation is not supported by your browser. Please enter your address manually.');
                return;
            }
            const locBox = document.getElementById('locationBox');
            const locBtn = document.getElementById('locationBtn');
            DASSkeleton.startAction(locBox, locBtn, { rows: 2 });
            navigator.geolocation.getCurrentPosition(
                async function (position) {
                    const { latitude, longitude } = position.coords;
                    document.getElementById('latitude').value = latitude;
                    document.getElementById('longitude').value = longitude;
                    locationShared = true;
                    try {
                        const response = await fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${latitude}&lon=${longitude}&zoom=18&addressdetails=1`);
                        const data = await response.json();
                        const address = data.address || {};
                        const division = address.state || address.region || 'Yangon';
                        const township = address.city || address.town || address.village || '';
                        const street = address.road || address.street || '';
                        document.getElementById('division').value = division;
                        document.getElementById('township').value = township;
                        document.getElementById('street').value = street;
                        document.getElementById('locationStatus').innerHTML =
                            `<span class="text-success fw-semibold"><i class="fa-solid fa-check-circle me-1"></i>GPS detected (${latitude.toFixed(4)}, ${longitude.toFixed(4)})</span>`;
                    } catch (e) {
                        document.getElementById('locationStatus').innerHTML =
                            `<span class="text-success fw-semibold"><i class="fa-solid fa-check-circle me-1"></i>GPS coordinates attached (${latitude.toFixed(4)}, ${longitude.toFixed(4)})</span>`;
                    }
                    DASSkeleton.stopAction(locBox, locBtn);
                    updatePreview();
                },
                function () {
                    DASSkeleton.stopAction(locBox, locBtn);
                    Notiflix.Notify.warning('Could not auto-detect GPS location. You can enter your Division, Township, and Street manually.');
                }
            );
        }

        document.getElementById('emergencyFormData').onsubmit = function (event) {
            const patientName = document.getElementById('patientName').value.trim();
            const symptoms = document.getElementById('symptoms').value.trim();
            const hospitalId = document.getElementById('hospital').value;
            const hasManualAddress = document.getElementById('division').value.trim() !== ''
                || document.getElementById('township').value.trim() !== ''
                || document.getElementById('street').value.trim() !== '';

            if (!patientName || !symptoms || !hospitalId) {
                Notiflix.Notify.failure('Please fill in patient name, symptoms, and select a hospital.');
                event.preventDefault();
                return false;
            }
            if (!locationShared && !hasManualAddress) {
                Notiflix.Notify.warning('Please either detect your GPS location or enter your Township / Street address.');
                event.preventDefault();
                return false;
            }
            DASSkeleton.startAction(document.getElementById('emergencyFormCard'), document.getElementById('submitBtn'), { rows: 4, keepEnabled: true });
            return true;
        };
    </script>

    <?php echo $submissionScript; ?>
</body>

</html>
