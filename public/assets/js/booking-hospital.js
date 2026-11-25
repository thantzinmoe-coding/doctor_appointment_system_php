document.addEventListener('DOMContentLoaded', function () {
    const dateBox = document.getElementById('date-box');
    const timeBox = document.getElementById('time-box');
    const doctorBoxes = document.querySelectorAll('.doctor-box .option-box');
    const messageBox = document.querySelector('#message-box');
    const bookingForm = document.getElementById('booking-form');
    const hospitalId = document.getElementById('hospital_id').value;

    function setStep(activeNum) {
        for (let i = 1; i <= 4; i++) {
            const step = document.getElementById('step-' + i);
            if (!step) continue;
            step.classList.remove('active', 'done');
            if (i < activeNum) step.classList.add('done');
            if (i === activeNum) step.classList.add('active');
        }
    }

    doctorBoxes.forEach(function (box) {
        box.addEventListener('click', function () {
            doctorBoxes.forEach(function (b) { b.classList.remove('selected'); });
            this.classList.add('selected');
            const doctorId = this.getAttribute('data-doctor-id');
            document.getElementById('doctor_id').value = doctorId;
            messageBox.innerHTML = '';
            setStep(2);
            fetchDates(doctorId);
        });
    });

    async function fetchDates(doctorId) {
        dateBox.innerHTML = DASSkeleton.optionTiles(5);
        timeBox.innerHTML = '<div class="text-muted small py-2" style="grid-column: 1 / -1;">Select a date above to see time slots.</div>';
        DASSkeleton.setTopBar(true);

        try {
            const [bookedDates, rowCount] = await Promise.all([
                fetchBookedDates(doctorId),
                getRowCount(hospitalId, doctorId)
            ]);

            const response = await fetch(`/DAS/api/schedule/dates?hospital_id=${hospitalId}&doctor_id=${doctorId}`);
            const jsonData = await response.json();
            DASSkeleton.setTopBar(false);

            if (!Array.isArray(jsonData) || jsonData.length === 0) {
                dateBox.innerHTML = '<div class="text-danger small py-2" style="grid-column: 1 / -1;">No available dates found for this doctor.</div>';
                return;
            }

            const nextSevenDays = generateAvailableDates(jsonData, bookedDates, rowCount);
            if (nextSevenDays.length === 0) {
                dateBox.innerHTML = '<div class="text-danger small py-2" style="grid-column: 1 / -1;">No valid available days found.</div>';
                return;
            }

            renderDates(nextSevenDays, doctorId);
        } catch (error) {
            DASSkeleton.setTopBar(false);
            console.error('Error fetching dates:', error);
            dateBox.innerHTML = '<div class="text-danger small py-2" style="grid-column: 1 / -1;">Something went wrong. Please try again.</div>';
        }
    }

    function generateAvailableDates(availableData, bookedDates, rowCount) {
        const today = new Date();
        const uniqueDays = new Set();
        const nextSevenDays = [];

        for (let i = 0; i < 60; i++) {
            const tempDate = new Date();
            tempDate.setDate(today.getDate() + i);
            const dateStr = tempDate.toISOString().slice(0, 10);
            const weekday = tempDate.toLocaleString('en-US', { weekday: 'short' });

            if (availableData.includes(dateStr) || availableData.some(function (d) { return d.toLowerCase() === weekday.toLowerCase(); })) {
                if (!uniqueDays.has(dateStr) && (!bookedDates.includes(dateStr) || rowCount < 5)) {
                    uniqueDays.add(dateStr);
                    nextSevenDays.push({ date: dateStr, d: tempDate });
                }
            }
            if (nextSevenDays.length === 7) break;
        }
        return nextSevenDays;
    }

    function renderDates(dates, doctorId) {
        dateBox.innerHTML = '';
        dates.forEach(function ({ date, d }) {
            const dateElement = document.createElement('div');
            dateElement.className = 'option-box das-option-tile';
            dateElement.setAttribute('data-date', date);
            dateElement.innerHTML = `
                <span class="month">${d.toLocaleString('en-US', { month: 'short' })}</span>
                <span class="day">${d.getDate()}</span>
                <span class="weekday">${d.toLocaleString('en-US', { weekday: 'short' })}</span>
            `;
            dateElement.addEventListener('click', function () {
                dateBox.querySelectorAll('.option-box').forEach(function (b) { b.classList.remove('selected'); });
                this.classList.add('selected');
                document.getElementById('appointment_date').value = date;
                setStep(3);
                fetchTimes(doctorId, date, d);
            });
            dateBox.appendChild(dateElement);
        });
    }

    async function fetchTimes(doctorId, date, d) {
        timeBox.innerHTML = DASSkeleton.optionTiles(4);
        DASSkeleton.setTopBar(true);
        try {
            const dayShort = d.toLocaleString('en-US', { weekday: 'short' });
            const response = await fetch(`/DAS/api/schedule/times?hospital_id=${hospitalId}&date=${encodeURIComponent(date)}&doctor_id=${doctorId}&day=${encodeURIComponent(dayShort)}`);
            const data = await response.json();
            DASSkeleton.setTopBar(false);

            timeBox.innerHTML = '';
            if (!Array.isArray(data) || data.length === 0) {
                timeBox.innerHTML = '<div class="text-danger small py-2" style="grid-column: 1 / -1;">No available time slots.</div>';
                return;
            }
            data.forEach(function (time) {
                const timeElement = document.createElement('div');
                timeElement.className = 'option-box das-option-tile';
                timeElement.setAttribute('data-time', time);
                timeElement.innerHTML = `<i class="fa-regular fa-clock mb-1 opacity-75"></i><span class="time">${time}</span>`;
                timeElement.addEventListener('click', function () {
                    timeBox.querySelectorAll('.option-box').forEach(function (b) { b.classList.remove('selected'); });
                    this.classList.add('selected');
                    document.getElementById('appointment_time').value = time;
                    setStep(4);
                });
                timeBox.appendChild(timeElement);
            });
        } catch (error) {
            console.error('Error fetching times:', error);
            timeBox.innerHTML = '<div class="text-danger small py-2" style="grid-column: 1 / -1;">Failed to fetch available times.</div>';
        }
    }

    async function getToken(hospId, docId) {
        const response = await fetch(`/DAS/api/bookings/token?hospital_id=${hospId}&doctor_id=${docId}`);
        return response.json();
    }

    bookingForm.addEventListener('submit', async function (event) {
        event.preventDefault();

        const doctorId = document.querySelector('#doctor_id').value;
        const selectedDate = document.querySelector('.date-box .option-box.selected')?.dataset.date;
        const selectedTimeElement = document.querySelector('.time-box .option-box.selected');
        const selectedTime = selectedTimeElement ? (selectedTimeElement.dataset.time || selectedTimeElement.innerText.trim()) : null;

        if (!doctorId || !selectedDate || !selectedTime) {
            messageBox.innerHTML = '<div class="alert alert-warning mb-0">Please select a doctor, date, and time slot.</div>';
            Notiflix.Notify.warning('Please select a doctor, date, and time slot.');
            return;
        }

        const submitBtn = bookingForm.querySelector('button[type="submit"]');
        DASSkeleton.startAction(bookingForm, submitBtn, { rows: 2 });
        let bookedToken = 1;
        try {
            const tokens = await getToken(hospitalId, doctorId);
            for (let i = 1; i <= 5; i++) {
                if (!tokens.includes(i)) {
                    bookedToken = i;
                    break;
                }
            }
        } catch (_) {}

        const formData = new FormData(bookingForm);
        formData.append('date', selectedDate);
        formData.append('time', selectedTime);
        formData.append('token_number', bookedToken);

        try {
            const response = await fetch('/DAS/api/bookings/create', {
                method: 'POST',
                body: formData
            });
            const data = await response.json();
            DASSkeleton.stopAction(bookingForm, submitBtn);

            if (data.error) {
                messageBox.innerHTML = `<div class="alert alert-danger mb-0">${data.error}</div>`;
            } else {
                bookingForm.reset();
                doctorBoxes.forEach(function (b) { b.classList.remove('selected'); });
                dateBox.innerHTML = '';
                timeBox.innerHTML = '';
                messageBox.innerHTML = `
                    <div class="alert alert-success d-flex flex-wrap justify-content-between align-items-center gap-2 mb-0">
                        <span><i class="fa-solid fa-circle-check me-2"></i>${data.message}</span>
                        <a href="/DAS/view-appointment" class="das-btn das-btn-primary das-btn-sm">View My Appointments</a>
                    </div>`;
                Notiflix.Report.success('Appointment Booked', data.message, 'View Appointments', function () {
                    window.location.href = '/DAS/view-appointment';
                });
            }
        } catch (error) {
            DASSkeleton.stopAction(bookingForm, submitBtn);
            messageBox.innerHTML = '<div class="alert alert-danger mb-0">Something went wrong. Please try again.</div>';
        }
    });

    async function fetchBookedDates(doctorId) {
        const response = await fetch(`/DAS/api/bookings/booked-dates?hospital_id=${hospitalId}&doctor_id=${doctorId}`);
        const data = await response.json();
        return data.available_dates || [];
    }

    async function getRowCount(hospId, docId) {
        const response = await fetch(`/DAS/api/bookings/count?hospital_id=${hospId}&doctor_id=${docId}`);
        const data = await response.json();
        return parseInt(data.total, 10) || 0;
    }
});
