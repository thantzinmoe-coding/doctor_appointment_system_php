<?php
/** @var bool $isLoggedIn */
/** @var string $profileImage */
/** @var list<\App\Appointment\Application\DTO\AppointmentItemDto> $appointments */
$activeNav = 'appointments';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DAS Healthcare — My Appointments</title>
    <?php require dirname(__DIR__, 4) . '/Shared/Presentation/Http/View/head_assets.php'; ?>
    <script src="/DAS/assets/js/vendor/jquery.min.js"></script>
</head>

<body>
    <?php require dirname(__DIR__, 4) . '/Shared/Presentation/Http/View/public_nav.php'; ?>

    <section class="das-page-header">
        <div class="container">
            <h1 data-i18n="appt_title">My Appointments</h1>
            <p data-i18n="appt_sub">Review upcoming consultations, reschedule time slots, or cancel bookings.</p>
        </div>
    </section>

    <div class="container pb-5">
        <?php if ($appointments !== []): ?>
            <div class="das-card p-3 mb-4">
                <div class="das-input-group">
                    <i class="fa-solid fa-magnifying-glass das-input-icon"></i>
                    <input
                        type="search"
                        id="myAppointmentsSearch"
                        class="form-control das-input-with-icon"
                        placeholder="Search appointments by doctor, hospital, date, or symptoms..."
                        data-das-realtime-search="#myAppointmentsGrid"
                        data-das-search-items=":scope > .das-search-item"
                        autocomplete="off"
                    >
                </div>
            </div>
            <div class="row g-4" id="myAppointmentsGrid">
                <?php foreach ($appointments as $row): ?>
                    <div class="col-md-6 das-search-item">
                        <div class="das-card das-card-hover p-4 h-100 d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                                <div>
                                    <span class="das-badge das-badge-teal mb-2">
                                        <i class="fa-regular fa-clock"></i> Upcoming
                                    </span>
                                    <h5 class="fw-bold mb-0"><?php echo htmlspecialchars($row->doctorName); ?></h5>
                                </div>
                                <span class="das-badge das-badge-slate">
                                    #<?php echo (int) $row->id; ?>
                                </span>
                            </div>

                            <div class="d-flex flex-column gap-2 small text-secondary mb-4 flex-grow-1">
                                <div>
                                    <i class="fa-solid fa-hospital me-2 text-success"></i>
                                    <strong>Hospital:</strong> <?php echo htmlspecialchars($row->hospitalName); ?>
                                </div>
                                <div>
                                    <i class="fa-regular fa-calendar me-2 text-success"></i>
                                    <strong>Date:</strong> <?php echo htmlspecialchars($row->appointmentDate); ?>
                                </div>
                                <div>
                                    <i class="fa-regular fa-clock me-2 text-success"></i>
                                    <strong>Time:</strong> <?php echo htmlspecialchars($row->startTime) . ' - ' . htmlspecialchars($row->endTime); ?>
                                </div>
                                <div>
                                    <i class="fa-solid fa-notes-medical me-2 text-success"></i>
                                    <strong>Symptoms:</strong> <?php echo htmlspecialchars($row->symptoms); ?>
                                </div>
                            </div>

                            <div class="d-flex flex-wrap gap-2 pt-3 border-top">
                                <button
                                    type="button"
                                    class="das-btn das-btn-warning-soft das-btn-sm flex-grow-1 reschedule-btn"
                                    data-bs-toggle="modal"
                                    data-bs-target="#rescheduleModal"
                                    data-id="<?php echo (int) $row->id; ?>"
                                    data-hospital="<?php echo (int) $row->hospitalId; ?>"
                                    data-doctor="<?php echo (int) $row->doctorId; ?>"
                                >
                                    <i class="fa-regular fa-calendar-days"></i>
                                    <span data-i18n="appt_reschedule">Reschedule</span>
                                </button>
                                <button
                                    type="button"
                                    class="das-btn das-btn-danger-soft das-btn-sm flex-grow-1 cancel-btn"
                                    data-bs-toggle="modal"
                                    data-bs-target="#cancelModal"
                                    data-id="<?php echo (int) $row->id; ?>"
                                >
                                    <i class="fa-solid fa-xmark"></i>
                                    <span data-i18n="appt_cancel">Cancel</span>
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="das-empty-state my-4">
                <i class="fa-regular fa-calendar-xmark"></i>
                <h5 class="fw-bold text-dark mb-1" data-i18n="appt_empty">You have no appointments booked yet.</h5>
                <p class="small mb-4" data-i18n="doc_page_sub">Search by name, specialty, or credentials and book an appointment online.</p>
                <a href="/DAS/doctor" class="das-btn das-btn-primary">
                    <i class="fa-solid fa-user-doctor"></i>
                    <span data-i18n="appt_book_cta">Find a Doctor to Book</span>
                </a>
            </div>
        <?php endif; ?>
    </div>

    <!-- Cancel Modal -->
    <div class="modal fade" id="cancelModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 shadow-lg">
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold">Cancel Appointment</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <p class="mb-0 text-secondary">Are you sure you want to cancel this appointment? This action cannot be undone.</p>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="das-btn das-btn-secondary das-btn-sm" data-bs-dismiss="modal" data-i18n="dash_close">Close</button>
                    <button type="button" class="das-btn das-btn-danger das-btn-sm" id="confirmCancel">Cancel Appointment</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Reschedule Modal -->
    <div class="modal fade" id="rescheduleModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-fullscreen-sm-down">
            <div class="modal-content rounded-4 border-0 shadow-lg">
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold" data-i18n="appt_reschedule">Reschedule Appointment</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-3 p-sm-4">
                    <input type="hidden" id="reschedule_booking_id">
                    <input type="hidden" id="reschedule_hospital_id">
                    <input type="hidden" id="reschedule_doctor_id">

                    <h6 class="fw-bold mb-3" data-i18n="book_select_date">Select Available Date</h6>
                    <div id="date-container" class="das-option-grid mb-4"></div>

                    <h6 class="fw-bold mb-3" data-i18n="book_select_time">Available Time</h6>
                    <div id="time-container" class="das-option-grid"></div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="das-btn das-btn-secondary das-btn-sm" data-bs-dismiss="modal" data-i18n="dash_close">Close</button>
                    <button type="button" class="das-btn das-btn-primary das-btn-sm" id="confirmReschedule" disabled data-i18n="appt_reschedule">Confirm Reschedule</button>
                </div>
            </div>
        </div>
    </div>

    <?php require dirname(__DIR__, 4) . '/Shared/Presentation/Http/View/public_footer.php'; ?>

    <script>
        let bookingIdToCancel = null;
        let bookingIdToReschedule = null;
        let hospitalIdToReschedule = null;
        let doctorIdToReschedule = null;
        let selectedDate = null;
        let selectedTime = null;

        $(document).ready(function () {
            $('.cancel-btn').click(function () {
                bookingIdToCancel = $(this).data('id');
            });

            $('#confirmCancel').click(function () {
                if (!bookingIdToCancel) return;
                const modalCard = document.querySelector('#cancelModal .modal-content');
                const btn = this;
                DASSkeleton.startAction(modalCard, btn, { rows: 1 });
                $.ajax({
                    url: '/DAS/api/bookings/cancel',
                    type: 'POST',
                    data: { booking_id: bookingIdToCancel },
                    dataType: 'json',
                    success: function (response) {
                        DASSkeleton.stopAction(modalCard, btn);
                        if (response.status === 'success') {
                            Notiflix.Report.success('Canceled', response.message, 'OK', function () {
                                location.reload();
                            });
                        } else {
                            Notiflix.Report.failure('Error', response.message, 'OK');
                        }
                    },
                    error: function () {
                        DASSkeleton.stopAction(modalCard, btn);
                        Notiflix.Report.failure('Error', 'An error occurred while canceling the appointment.', 'OK');
                    }
                });
            });

            $('.reschedule-btn').click(function () {
                bookingIdToReschedule = $(this).data('id');
                hospitalIdToReschedule = $(this).data('hospital');
                doctorIdToReschedule = $(this).data('doctor');
                selectedDate = null;
                selectedTime = null;
                $('#reschedule_booking_id').val(bookingIdToReschedule);
                $('#reschedule_hospital_id').val(hospitalIdToReschedule);
                $('#reschedule_doctor_id').val(doctorIdToReschedule);
                $('#date-container').html(DASSkeleton.optionTiles(4));
                $('#time-container').html('<div class="text-muted small">Pick a date first.</div>');
                $('#confirmReschedule').prop('disabled', true);
                fetchAvailableDates(hospitalIdToReschedule, doctorIdToReschedule);
            });

            $('#confirmReschedule').click(function () {
                if (!selectedDate || !selectedTime) {
                    Notiflix.Notify.failure('Please select a date and time.');
                    return;
                }
                const modalCard = document.querySelector('#rescheduleModal .modal-content');
                const btn = this;
                DASSkeleton.startAction(modalCard, btn, { rows: 2 });
                $.ajax({
                    url: '/DAS/api/bookings/reschedule',
                    type: 'POST',
                    data: {
                        booking_id: bookingIdToReschedule,
                        new_date: selectedDate,
                        new_time: selectedTime
                    },
                    dataType: 'json',
                    success: function (response) {
                        DASSkeleton.stopAction(modalCard, btn);
                        if (response.status === 'success') {
                            Notiflix.Report.success('Rescheduled', response.message, 'OK', function () {
                                location.reload();
                            });
                        } else {
                            Notiflix.Report.failure('Error', response.message, 'OK');
                        }
                    },
                    error: function () {
                        DASSkeleton.stopAction(modalCard, btn);
                        Notiflix.Report.failure('Error', 'An error occurred while rescheduling.', 'OK');
                    }
                });
            });
        });

        function fetchAvailableDates(hospitalId, doctorId) {
            $.post('/DAS/api/schedule/available-dates', { hospital_id: hospitalId, doctor_id: doctorId }, function (response) {
                const dateContainer = $('#date-container');
                dateContainer.empty();
                if (!response || response.length === 0) {
                    dateContainer.append("<p class='text-muted small mb-0'>No available dates.</p>");
                    return;
                }
                response.forEach(function (dateString) {
                    const formattedDate = new Date(dateString);
                    if (isNaN(formattedDate.getTime())) return;
                    const dateElement = $(`
                        <div class="option-box das-option-tile date-box" data-date="${dateString}">
                            <span class="month">${formattedDate.toLocaleString('en-US', { month: 'short' })}</span>
                            <span class="day">${formattedDate.getDate()}</span>
                            <span class="weekday">${formattedDate.toLocaleString('en-US', { weekday: 'short' })}</span>
                        </div>`);
                    dateElement.click(function () {
                        $('.date-box').removeClass('selected');
                        $(this).addClass('selected');
                        selectedDate = $(this).data('date');
                        $('#time-container').html(DASSkeleton.optionTiles(3));
                        selectedTime = null;
                        $('#confirmReschedule').prop('disabled', true);
                        fetchAvailableTimes(hospitalId, doctorId, selectedDate);
                    });
                    dateContainer.append(dateElement);
                });
            }, 'json');
        }

        function fetchAvailableTimes(hospitalId, doctorId, date) {
            $.post('/DAS/api/schedule/available-times', { hospital_id: hospitalId, doctor_id: doctorId, date: date }, function (response) {
                const timeContainer = $('#time-container');
                timeContainer.empty();
                if (!response || response.length === 0) {
                    timeContainer.append("<p class='text-muted small mb-0'>No available times.</p>");
                    return;
                }
                response.forEach(function (time) {
                    const timeElement = $(`
                        <div class="option-box das-option-tile time-box" data-time="${time}">
                            <i class="fa-regular fa-clock mb-1 opacity-75"></i>
                            <span>${time}</span>
                        </div>`);
                    timeElement.click(function () {
                        $('.time-box').removeClass('selected');
                        $(this).addClass('selected');
                        selectedTime = $(this).data('time');
                        $('#confirmReschedule').prop('disabled', false);
                    });
                    timeContainer.append(timeElement);
                });
            }, 'json');
        }
    </script>
</body>

</html>
