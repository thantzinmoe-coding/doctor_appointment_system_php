document.addEventListener('DOMContentLoaded', function () {
    const dateBox = document.getElementById('date-box');
    const timeBox = document.getElementById('time-box');
    const hospitalBoxes = document.querySelectorAll('.hospital-box .option-box');
    const messageBox = document.querySelector('#message-box');
    const doctorId = document.getElementById('doctor_id').value;

    function setStep(activeNum) {
        for (let i = 1; i <= 4; i++) {
            const step = document.getElementById('step-' + i);
            if (!step) continue;
            step.classList.remove('active', 'done');
            if (i < activeNum) step.classList.add('done');
            if (i === activeNum) step.classList.add('active');
        }
    }

    hospitalBoxes.forEach(function (box) {
        box.addEventListener('click', function () {
            hospitalBoxes.forEach(function (b) { b.classList.remove('selected'); });
            this.classList.add('selected');
            const hospitalId = this.getAttribute('data-hospital-id');
            document.getElementById('hospital_id').value = hospitalId;
            messageBox.innerHTML = '';
            setStep(2);
            fetchDates(hospitalId);
        });
    });

    async function rowCount(hospitalId, docId) {
        const response = await fetch(`/DAS/api/bookings/count?hospital_id=${hospitalId}&doctor_id=${docId}`);
        const jsonData = await response.json();
        return parseInt(jsonData.total, 10) || 0;
    }

    async function fetchBookedDates(hospitalId) {
        try {
            const response = await fetch(`/DAS/api/bookings/booked-dates?hospital_id=${hospitalId}&doctor_id=${doctorId}`);
            const jsonData = await response.json();
            return jsonData && jsonData.available_dates ? jsonData.available_dates : [];
        } catch (error) {
            console.error('Error:', error.message);
            return [];
        }
    }

    function isValidDateList(dateList) {
        const dates = dateList.map(function (date) { return new Date(date); });
        return dates.every(function (date) { return !isNaN(date.getTime()); });
    }

    async function fetchDates(hospitalId) {
        dateBox.innerHTML = DASSkeleton.optionTiles(5);
        timeBox.innerHTML = '<div class="text-muted small py-2" style="grid-column: 1 / -1;">Select a date above to see time slots.</div>';

        DASSkeleton.setTopBar(true);
        try {
            const [bookedList, row] = await Promise.all([
                fetchBookedDates(hospitalId),
                rowCount(hospitalId, doctorId)
            ]);

            const bookDateObjects = bookedList.map(function (date) { return new Date(date); });
            const bookDayStr = isValidDateList(bookedList)
                ? bookDateObjects.map(function (date) { return date.toISOString().slice(0, 10); })
                : [];

            const response = await fetch(`/DAS/api/schedule/dates?hospital_id=${hospitalId}&doctor_id=${doctorId}`);
            const jsonData = await response.json();
            DASSkeleton.setTopBar(false);

            if (!Array.isArray(jsonData) || jsonData.length === 0) {
                dateBox.innerHTML = '<div class="text-danger small py-2" style="grid-column: 1 / -1;">No available schedule found for this hospital.</div>';
                return;
            }

            const today = new Date();
            const uniqueDays = new Set();
            const nextSevenDays = [];

            for (let i = 0; i < 60; i++) {
                const tempDate = new Date();
                tempDate.setDate(today.getDate() + i);
                const dateStr = tempDate.toISOString().slice(0, 10);
                const weekday = tempDate.toLocaleString('en-US', { weekday: 'short' });

                if (jsonData.includes(dateStr) || jsonData.some(function (d) { return d.toLowerCase() === weekday.toLowerCase(); })) {
                    const isEligible = isValidDateList(bookedList)
                        ? (!uniqueDays.has(dateStr) && (!bookDayStr.includes(dateStr) || row < 5))
                        : !uniqueDays.has(dateStr);
                    if (isEligible) {
                        uniqueDays.add(dateStr);
                        nextSevenDays.push({ date: dateStr, d: tempDate });
                    }
                }
                if (nextSevenDays.length === 7) break;
            }

            if (nextSevenDays.length === 0) {
                dateBox.innerHTML = '<div class="text-danger small py-2" style="grid-column: 1 / -1;">No upcoming available days found.</div>';
                return;
            }

            dateBox.innerHTML = '';
            nextSevenDays.forEach(function ({ date, d }) {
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
                    fetchTimes(hospitalId, date, d);
                });
                dateBox.appendChild(dateElement);
            });
        } catch (err) {
            DASSkeleton.setTopBar(false);
            dateBox.innerHTML = '<div class="text-danger small py-2" style="grid-column: 1 / -1;">Could not load dates. Please try again.</div>';
        }
    }

    async function getToken(hospitalId, docId) {
        const response = await fetch(`/DAS/api/bookings/token?hospital_id=${hospitalId}&doctor_id=${docId}`);
        return response.json();
    }

    function fetchTimes(hospitalId, date, d) {
        timeBox.innerHTML = DASSkeleton.optionTiles(4);
        DASSkeleton.setTopBar(true);
        const dayShort = d.toLocaleString('en-US', { weekday: 'short' });
        fetch(`/DAS/api/schedule/times?hospital_id=${hospitalId}&date=${encodeURIComponent(date)}&doctor_id=${doctorId}&day=${encodeURIComponent(dayShort)}`)
            .then(function (response) { return response.json(); })
            .then(function (data) {
                DASSkeleton.setTopBar(false);
                timeBox.innerHTML = '';
                if (!Array.isArray(data) || data.length === 0) {
                    timeBox.innerHTML = '<div class="text-danger small py-2" style="grid-column: 1 / -1;">No time slots available for this date.</div>';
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
            });
    }

    document.getElementById('booking-form').addEventListener('submit', async function (event) {
        event.preventDefault();

        const useremail = document.querySelector('#useremail').value;
        const hospitalId = document.querySelector('#hospital_id').value;
        const selectedDate = document.querySelector('.date-box .option-box.selected')?.dataset.date;
        const selectedTimeElement = document.querySelector('.time-box .option-box.selected');
        const selectedTime = selectedTimeElement ? (selectedTimeElement.dataset.time || selectedTimeElement.innerText.trim()) : null;
        const patientName = document.querySelector('#patient_name').value.trim();
        const symptoms = document.querySelector('#symptoms').value.trim();

        if (!hospitalId || !selectedDate || !selectedTime) {
            messageBox.innerHTML = '<div class="alert alert-warning mb-0">Please select a hospital, date, and time slot first.</div>';
            Notiflix.Notify.warning('Please select a hospital, date, and time slot.');
            return;
        }

        const bookingForm = document.getElementById('booking-form');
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

        const formData = new FormData();
        formData.append('doctor_id', doctorId);
        formData.append('useremail', useremail);
        formData.append('hospital_id', hospitalId);
        formData.append('date', selectedDate);
        formData.append('time', selectedTime);
        formData.append('patient_name', patientName);
        formData.append('symptoms', symptoms);
        formData.append('token_number', bookedToken);

        fetch('/DAS/api/bookings/create', {
            method: 'POST',
            body: formData
        })
            .then(function (response) { return response.json(); })
            .then(function (jsonData) {
                DASSkeleton.stopAction(bookingForm, submitBtn);
                if (jsonData.error) {
                    messageBox.innerHTML = `<div class="alert alert-danger mb-0">${jsonData.error}</div>`;
                } else {
                    document.getElementById('booking-form').reset();
                    hospitalBoxes.forEach(function (b) { b.classList.remove('selected'); });
                    dateBox.innerHTML = '';
                    timeBox.innerHTML = '';
                    messageBox.innerHTML = `
                        <div class="alert alert-success d-flex flex-wrap justify-content-between align-items-center gap-2 mb-0">
                            <span><i class="fa-solid fa-circle-check me-2"></i>${jsonData.message}</span>
                            <a href="/DAS/view-appointment" class="das-btn das-btn-primary das-btn-sm">View My Appointments</a>
                        </div>`;
                    Notiflix.Report.success('Appointment Booked', jsonData.message, 'View Appointments', function () {
                        window.location.href = '/DAS/view-appointment';
                    });
                }
            })
            .catch(function () {
                DASSkeleton.stopAction(bookingForm, submitBtn);
                messageBox.innerHTML = '<div class="alert alert-danger mb-0">Something went wrong. Please try again.</div>';
            });
    });

    document.getElementById('btnCancel').addEventListener('click', function (e) {
        e.preventDefault();
        window.location.href = '/DAS/doctor';
    });
});
