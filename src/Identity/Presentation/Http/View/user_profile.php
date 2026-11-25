<?php
/** @var \App\Identity\Application\DTO\UserProfileDto $user */
/** @var int $user_id */
/** @var string $profileImage */
$activeNav = 'profile';
$isLoggedIn = true;
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DAS Healthcare — Account Profile</title>
    <?php require dirname(__DIR__, 4) . '/Shared/Presentation/Http/View/head_assets.php'; ?>
    <script src="/DAS/assets/js/vendor/jquery.min.js"></script>
</head>

<body>
    <?php require dirname(__DIR__, 4) . '/Shared/Presentation/Http/View/public_nav.php'; ?>

    <section class="das-page-header">
        <div class="container">
            <h1 data-i18n="prof_title">Account Profile</h1>
            <p data-i18n="prof_sub">Manage your personal details, avatar, and quick links.</p>
        </div>
    </section>

    <div class="container pb-5">
        <div class="row g-4">
            <!-- Profile Avatar Card -->
            <div class="col-lg-4">
                <div class="das-card p-3 p-sm-4 text-center h-100">
                    <img
                        src="<?php echo htmlspecialchars(\App\Shared\Application\Support\MediaUrl::withCacheBuster($profileImage)); ?>"
                        onerror="this.src='/DAS/uploads/bx-user-circle.svg'"
                        alt="Profile"
                        id="profileImage"
                        class="das-avatar-lg mb-3"
                    >
                    <h4 class="fw-bold mb-1"><?php echo htmlspecialchars($user->username); ?></h4>
                    <p class="small text-muted mb-4"><?php echo htmlspecialchars($user->email); ?></p>

                    <form id="uploadForm" enctype="multipart/form-data" class="text-start">
                        <label for="profileImageInput" class="das-label" data-i18n="prof_change_photo">Change Photo</label>
                        <input type="file" name="profile_image" id="profileImageInput" class="form-control mb-3" accept="image/*" required>
                        <button type="submit" class="das-btn das-btn-primary w-100">
                            <i class="fa-solid fa-cloud-arrow-up"></i>
                            <span data-i18n="prof_change_photo">Upload Photo</span>
                        </button>
                    </form>
                </div>
            </div>

            <!-- Account Info & Quick Links -->
            <div class="col-lg-8">
                <div class="das-card p-4 mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                        <h5 class="fw-bold mb-0" data-i18n="prof_title">Account Profile</h5>
                        <button type="button" class="das-btn das-btn-soft das-btn-sm" data-bs-toggle="modal" data-bs-target="#editProfileModal">
                            <i class="fa-regular fa-pen-to-square"></i>
                            <span data-i18n="dash_edit">Edit</span>
                        </button>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="p-3 rounded-3 bg-light border">
                                <div class="small text-muted fw-semibold mb-1" data-i18n="auth_fullname">Full Name</div>
                                <div class="fw-bold text-dark"><?php echo htmlspecialchars($user->username); ?></div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 rounded-3 bg-light border">
                                <div class="small text-muted fw-semibold mb-1" data-i18n="auth_email">Email Address</div>
                                <div class="fw-bold text-dark"><?php echo htmlspecialchars($user->email); ?></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-sm-6">
                        <a href="/DAS/view-appointment" class="das-card das-card-hover p-4 d-flex align-items-center gap-3 text-decoration-none text-dark h-100">
                            <span class="das-kpi-icon teal"><i class="fa-solid fa-calendar-check"></i></span>
                            <div>
                                <div class="fw-bold" data-i18n="prof_my_appointments">My Appointments</div>
                                <div class="small text-muted" data-i18n="appt_sub">View or reschedule bookings</div>
                            </div>
                        </a>
                    </div>
                    <div class="col-sm-6">
                        <a href="/DAS/doctor" class="das-card das-card-hover p-4 d-flex align-items-center gap-3 text-decoration-none text-dark h-100">
                            <span class="das-kpi-icon info"><i class="fa-solid fa-user-doctor"></i></span>
                            <div>
                                <div class="fw-bold" data-i18n="nav_doctors">Find Doctors</div>
                                <div class="small text-muted" data-i18n="doc_page_sub">Book a new consultation</div>
                            </div>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Profile Modal -->
    <div class="modal fade" id="editProfileModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 shadow-lg">
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold">Edit Profile</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-3 p-sm-4">
                    <form id="editProfileForm">
                        <div class="mb-3">
                            <label for="username" class="das-label" data-i18n="auth_fullname">Full Name</label>
                            <input type="text" class="form-control" id="username" name="username" value="<?php echo htmlspecialchars($user->username); ?>" required>
                        </div>

                        <div class="mb-3">
                            <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                                <label for="email" class="das-label mb-0" data-i18n="auth_email">Email Address</label>
                                <span id="emailVerifyBadge" class="das-badge das-badge-teal">
                                    <i class="fa-solid fa-circle-check"></i> Verified
                                </span>
                            </div>
                            <input
                                type="email"
                                class="form-control"
                                id="email"
                                name="email"
                                value="<?php echo htmlspecialchars($user->email); ?>"
                                data-original-email="<?php echo htmlspecialchars($user->email); ?>"
                                required
                            >
                        </div>

                        <div id="emailVerificationBox" class="p-3 rounded-3 bg-light border mb-3 d-none">
                            <div class="small text-secondary mb-2">
                                <i class="fa-solid fa-shield-halved text-warning me-1"></i>
                                Only a verified email can be saved. Send a 6-digit OTP code to verify your new email address first.
                            </div>

                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <button type="button" id="sendEmailOtpBtn" class="das-btn das-btn-soft das-btn-sm">
                                    <i class="fa-regular fa-paper-plane"></i>
                                    <span>Send Verification Code</span>
                                </button>
                                <span id="emailOtpCooldownLabel" class="small text-muted"></span>
                            </div>

                            <div id="emailOtpInputRow" class="mt-3 d-none">
                                <label for="emailChangeOtp" class="das-label small mb-1">Enter 6-Digit Verification Code</label>
                                <div class="d-flex flex-column flex-sm-row gap-2">
                                    <input
                                        type="text"
                                        id="emailChangeOtp"
                                        class="form-control form-control-sm fw-bold text-center"
                                        style="letter-spacing: 0.25em;"
                                        inputmode="numeric"
                                        autocomplete="one-time-code"
                                        maxlength="6"
                                        placeholder="------"
                                    >
                                    <button type="button" id="verifyEmailOtpBtn" class="das-btn das-btn-primary das-btn-sm flex-shrink-0">
                                        <i class="fa-solid fa-circle-check"></i>
                                        <span>Verify Email</span>
                                    </button>
                                </div>
                            </div>

                            <div id="emailOtpFeedback" class="small mt-2 d-none"></div>
                        </div>

                        <input type="hidden" name="user_id" value="<?php echo (int) $user_id; ?>">
                        <button type="submit" id="saveProfileBtn" class="das-btn das-btn-primary w-100 mt-1">
                            <i class="fa-solid fa-check"></i>
                            <span data-i18n="prof_save">Save Changes</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <?php require dirname(__DIR__, 4) . '/Shared/Presentation/Http/View/public_footer.php'; ?>

    <script>
        document.getElementById('profileImageInput').addEventListener('change', function (e) {
            const file = e.target.files && e.target.files[0];
            if (file) {
                document.getElementById('profileImage').src = URL.createObjectURL(file);
            }
        });

        $(document).ready(function () {
            const emailInput = document.getElementById('email');
            const originalEmail = (emailInput.getAttribute('data-original-email') || '').trim().toLowerCase();
            const originalName = document.getElementById('username').value;
            const verifyBadge = document.getElementById('emailVerifyBadge');
            const verifyBox = document.getElementById('emailVerificationBox');
            const otpInputRow = document.getElementById('emailOtpInputRow');
            const otpInput = document.getElementById('emailChangeOtp');
            const sendOtpBtn = document.getElementById('sendEmailOtpBtn');
            const verifyOtpBtn = document.getElementById('verifyEmailOtpBtn');
            const feedbackEl = document.getElementById('emailOtpFeedback');
            const cooldownLabel = document.getElementById('emailOtpCooldownLabel');
            const modalEl = document.getElementById('editProfileModal');

            let verifiedNewEmail = '';
            let otpSentForEmail = '';
            let cooldownTimer = null;
            let cooldownSeconds = 0;

            function setFeedback(text, tone) {
                if (!text) {
                    feedbackEl.className = 'small mt-2 d-none';
                    feedbackEl.textContent = '';
                    return;
                }
                const cls = tone === 'success'
                    ? 'text-success fw-semibold'
                    : (tone === 'error' ? 'text-danger fw-semibold' : 'text-secondary');
                feedbackEl.className = 'small mt-2 ' + cls;
                feedbackEl.textContent = text;
            }

            function stopCooldown() {
                if (cooldownTimer) {
                    clearInterval(cooldownTimer);
                    cooldownTimer = null;
                }
                cooldownSeconds = 0;
                cooldownLabel.textContent = '';
                sendOtpBtn.disabled = false;
            }

            function startCooldown(seconds) {
                stopCooldown();
                cooldownSeconds = seconds;
                sendOtpBtn.disabled = true;
                cooldownLabel.textContent = 'Resend available in ' + cooldownSeconds + 's';
                cooldownTimer = setInterval(function () {
                    cooldownSeconds--;
                    if (cooldownSeconds <= 0) {
                        stopCooldown();
                    } else {
                        cooldownLabel.textContent = 'Resend available in ' + cooldownSeconds + 's';
                    }
                }, 1000);
            }

            function updateEmailVerificationUI() {
                const currentVal = emailInput.value.trim().toLowerCase();
                const isSameAsOriginal = currentVal === originalEmail;
                const isVerifiedNew = currentVal !== '' && currentVal === verifiedNewEmail;

                if (isSameAsOriginal || isVerifiedNew) {
                    verifyBadge.className = 'das-badge das-badge-teal';
                    verifyBadge.innerHTML = '<i class="fa-solid fa-circle-check"></i> Verified';
                    if (isSameAsOriginal) {
                        verifyBox.classList.add('d-none');
                        otpInputRow.classList.add('d-none');
                        setFeedback('', '');
                    } else {
                        verifyBox.classList.remove('d-none', 'border-danger');
                        verifyBox.classList.add('border-success');
                        otpInputRow.classList.add('d-none');
                    }
                    return;
                }

                verifyBadge.className = 'das-badge das-badge-warning';
                verifyBadge.innerHTML = '<i class="fa-solid fa-triangle-exclamation"></i> Unverified';
                verifyBox.classList.remove('d-none', 'border-success');
                if (currentVal !== otpSentForEmail) {
                    otpInputRow.classList.add('d-none');
                    otpInput.value = '';
                    setFeedback('', '');
                } else {
                    otpInputRow.classList.remove('d-none');
                }
            }

            emailInput.addEventListener('input', function () {
                const currentVal = emailInput.value.trim().toLowerCase();
                if (currentVal !== verifiedNewEmail) {
                    verifiedNewEmail = '';
                }
                if (currentVal !== otpSentForEmail) {
                    otpSentForEmail = '';
                    stopCooldown();
                }
                verifyBox.classList.remove('border-danger');
                updateEmailVerificationUI();
            });

            sendOtpBtn.addEventListener('click', function () {
                const candidate = emailInput.value.trim();
                if (!candidate || !emailInput.checkValidity()) {
                    setFeedback('Please enter a valid email address first.', 'error');
                    emailInput.reportValidity();
                    return;
                }
                if (candidate.toLowerCase() === originalEmail) {
                    updateEmailVerificationUI();
                    return;
                }

                sendOtpBtn.classList.add('das-btn-skeleton');
                sendOtpBtn.disabled = true;
                DASSkeleton.setTopBar(true);
                setFeedback('', '');

                $.ajax({
                    url: '/DAS/api/profile/send-email-otp',
                    type: 'POST',
                    data: { email: candidate },
                    dataType: 'json',
                    success: function (response) {
                        DASSkeleton.setTopBar(false);
                        sendOtpBtn.classList.remove('das-btn-skeleton');
                        if (response.status === 'success') {
                            otpSentForEmail = candidate.toLowerCase();
                            verifiedNewEmail = '';
                            otpInput.value = '';
                            otpInputRow.classList.remove('d-none');
                            setFeedback(response.message || 'Verification code sent. Check your inbox.', 'info');
                            Notiflix.Notify.success(response.message || 'Verification code sent.');
                            startCooldown(60);
                            otpInput.focus();
                        } else {
                            sendOtpBtn.disabled = false;
                            setFeedback(response.message || 'Failed to send verification code.', 'error');
                            Notiflix.Notify.failure(response.message || 'Failed to send verification code.');
                        }
                    },
                    error: function () {
                        DASSkeleton.setTopBar(false);
                        sendOtpBtn.classList.remove('das-btn-skeleton');
                        sendOtpBtn.disabled = false;
                        setFeedback('Could not send verification code. Please try again.', 'error');
                        Notiflix.Notify.failure('Could not send verification code.');
                    }
                });
            });

            verifyOtpBtn.addEventListener('click', function () {
                const candidate = emailInput.value.trim();
                const otp = otpInput.value.trim();
                if (!/^\d{6}$/.test(otp)) {
                    setFeedback('Please enter the 6-digit verification code sent to your new email.', 'error');
                    otpInput.focus();
                    return;
                }

                verifyOtpBtn.classList.add('das-btn-skeleton');
                verifyOtpBtn.disabled = true;
                DASSkeleton.setTopBar(true);

                $.ajax({
                    url: '/DAS/api/profile/verify-email-otp',
                    type: 'POST',
                    data: { email: candidate, otp: otp },
                    dataType: 'json',
                    success: function (response) {
                        DASSkeleton.setTopBar(false);
                        verifyOtpBtn.classList.remove('das-btn-skeleton');
                        verifyOtpBtn.disabled = false;
                        if (response.status === 'success') {
                            verifiedNewEmail = candidate.toLowerCase();
                            stopCooldown();
                            updateEmailVerificationUI();
                            setFeedback(response.message || 'New email verified! Click Save Changes to apply.', 'success');
                            Notiflix.Notify.success('Email verified!');
                        } else {
                            setFeedback(response.message || 'Invalid verification code.', 'error');
                            Notiflix.Notify.failure(response.message || 'Invalid verification code.');
                        }
                    },
                    error: function () {
                        DASSkeleton.setTopBar(false);
                        verifyOtpBtn.classList.remove('das-btn-skeleton');
                        verifyOtpBtn.disabled = false;
                        setFeedback('Failed to verify OTP code. Please try again.', 'error');
                        Notiflix.Notify.failure('Failed to verify OTP code.');
                    }
                });
            });

            if (modalEl) {
                modalEl.addEventListener('hidden.bs.modal', function () {
                    document.getElementById('username').value = originalName;
                    emailInput.value = emailInput.getAttribute('data-original-email') || '';
                    otpInput.value = '';
                    verifiedNewEmail = '';
                    otpSentForEmail = '';
                    stopCooldown();
                    verifyBox.classList.remove('border-danger', 'border-success');
                    updateEmailVerificationUI();
                });
            }

            $('#editProfileForm').on('submit', function (e) {
                e.preventDefault();
                const typedEmail = emailInput.value.trim().toLowerCase();
                const emailChanged = typedEmail !== originalEmail;
                if (emailChanged && typedEmail !== verifiedNewEmail) {
                    verifyBox.classList.remove('d-none');
                    verifyBox.classList.add('border-danger');
                    setFeedback('Unverified email cannot be saved. Please send and verify the 6-digit OTP code first.', 'error');
                    Notiflix.Notify.failure('Only a verified email address can be saved.');
                    if (otpSentForEmail === typedEmail) {
                        otpInput.focus();
                    } else {
                        sendOtpBtn.focus();
                    }
                    return;
                }

                const modalCard = document.querySelector('#editProfileModal .modal-content');
                const btn = this.querySelector('button[type="submit"]');
                DASSkeleton.startAction(modalCard, btn, { rows: 2 });
                $.ajax({
                    url: '/DAS/api/profile/update',
                    type: 'POST',
                    data: $(this).serialize(),
                    dataType: 'json',
                    success: function (response) {
                        DASSkeleton.stopAction(modalCard, btn);
                        if (response.status === 'success') {
                            Notiflix.Report.success('Success', response.message || 'Profile updated successfully.', 'OK', function () {
                                location.reload();
                            });
                        } else {
                            Notiflix.Report.failure('Error', response.message || 'Unable to update profile.', 'OK');
                        }
                    },
                    error: function () {
                        DASSkeleton.stopAction(modalCard, btn);
                        Notiflix.Report.failure('Error', 'An error occurred while updating the profile.', 'OK');
                    }
                });
            });

            $('#uploadForm').on('submit', function (e) {
                e.preventDefault();
                const profileCard = this.closest('.das-card');
                const btn = this.querySelector('button[type="submit"]');
                DASSkeleton.startAction(profileCard, btn, { rows: 3 });
                $.ajax({
                    url: '/DAS/api/profile/upload-image',
                    type: 'POST',
                    data: new FormData(this),
                    contentType: false,
                    processData: false,
                    dataType: 'json',
                    success: function (response) {
                        DASSkeleton.stopAction(profileCard, btn);
                        if (response.status === 'success') {
                            const nextSrc = /^https?:\/\//i.test(response.imagePath)
                                ? response.imagePath
                                : response.imagePath + '?t=' + Date.now();
                            $('#profileImage').attr('src', nextSrc);
                            Notiflix.Report.success('Success', 'Profile image uploaded successfully.', 'OK', function () {
                                location.reload();
                            });
                        } else {
                            Notiflix.Report.failure('Error', response.message, 'OK');
                        }
                    },
                    error: function () {
                        DASSkeleton.stopAction(profileCard, btn);
                        Notiflix.Report.failure('Error', 'An error occurred while uploading the profile image.', 'OK');
                    }
                });
            });
        });
    </script>
</body>

</html>
