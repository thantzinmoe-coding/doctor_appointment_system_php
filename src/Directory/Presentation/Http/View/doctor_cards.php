<?php
/** @var list<\App\Directory\Application\DTO\DoctorSummaryDto> $doctors */
/** @var bool $isLoggedIn */
/** @var string $userEmail */
foreach ($doctors as $doctor):
    $avatarSrc = \App\Shared\Application\Support\MediaUrl::resolve($doctor->profileImage, '/DAS/uploads/bx-user-circle.svg');
    ?>
<div class="col-md-6">
    <div class="das-doctor-card h-100">
        <div class="das-doctor-head">
            <img
                src="<?php echo htmlspecialchars($avatarSrc); ?>"
                onerror="this.src='/DAS/uploads/bx-user-circle.svg'"
                alt="<?php echo htmlspecialchars($doctor->name); ?>"
                class="das-doctor-avatar"
            >
            <div class="flex-grow-1 min-w-0">
                <div class="d-flex flex-wrap align-items-center gap-1 mb-1">
                    <?php if ($doctor->jobType !== ''): ?>
                        <span class="das-badge das-badge-teal"><?php echo htmlspecialchars($doctor->jobType); ?></span>
                    <?php endif; ?>
                    <?php if ($doctor->experience !== ''): ?>
                        <span class="das-badge das-badge-slate">
                            <i class="fa-regular fa-clock"></i>
                            <?php echo htmlspecialchars($doctor->experience); ?> yrs
                        </span>
                    <?php endif; ?>
                </div>
                <h5 class="fw-bold text-dark mb-1 text-truncate" title="<?php echo htmlspecialchars($doctor->name); ?>">
                    <?php echo htmlspecialchars($doctor->name); ?>
                </h5>
                <p class="small text-muted mb-0">
                    <i class="fa-solid fa-graduation-cap me-1 text-secondary"></i>
                    <?php echo htmlspecialchars($doctor->credential); ?>
                </p>
            </div>
        </div>

        <?php if ($doctor->profile !== ''): ?>
            <p class="small text-secondary mb-0 flex-grow-1">
                <?php echo htmlspecialchars($doctor->profile); ?>
            </p>
        <?php endif; ?>

        <div class="das-doctor-footer mt-auto">
            <div>
                <span class="das-fee-label" data-i18n="doc_fee">Consultation Fee</span>
                <span class="das-fee-value"><?php echo number_format($doctor->consultationFee); ?> MMK</span>
            </div>
            <?php if ($isLoggedIn): ?>
                <form method="POST" action="/DAS/booking-doctor" class="m-0 flex-grow-1 flex-sm-grow-0">
                    <input type="hidden" name="doctor_id" value="<?php echo (int) $doctor->doctorId; ?>">
                    <input type="hidden" name="email" value="<?php echo htmlspecialchars($userEmail); ?>">
                    <button type="submit" class="das-btn das-btn-primary das-btn-sm w-100">
                        <i class="fa-regular fa-calendar-plus"></i>
                        <span data-i18n="doc_book_now">Book Appointment</span>
                    </button>
                </form>
            <?php else: ?>
                <button type="button" onclick="redirectToLogin()" class="das-btn das-btn-primary das-btn-sm flex-grow-1 flex-sm-grow-0">
                    <i class="fa-regular fa-calendar-plus"></i>
                    <span data-i18n="doc_book_now">Book Appointment</span>
                </button>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php endforeach; ?>
