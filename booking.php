<?php
session_start();
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");
require_once __DIR__ . '/backend/csrf.php';
$csrfToken = csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo htmlspecialchars($csrfToken); ?>">
    <title>CYBER-NET | Book Studio</title>
    <link rel="stylesheet" href="styles/homeStyle.css?v=17">
    <style>
        body {
            background: linear-gradient(135deg, #03001e 0%, #0d0221 100%);
            color: #fff;
            min-height: 100vh;
        }

        .booking-container {
            max-width: 900px;
            margin: 40px auto;
            padding: 24px;
        }

        .booking-header {
            text-align: center;
            margin-bottom: 36px;
        }

        .booking-title {
            color: #16dbf8;
            font-size: 2rem;
            letter-spacing: 3px;
            text-shadow: 0 0 18px rgba(22,219,248,0.5);
            margin: 0 0 8px;
        }

        .booking-subtitle {
            color: #b7b7d5;
            font-size: 14px;
            letter-spacing: 1px;
        }

        .panel {
            background: rgba(13,2,33,0.95);
            border: 1px solid rgba(22,219,248,0.3);
            border-radius: 12px;
            padding: 24px;
            margin-bottom: 24px;
        }

        .panel h3 {
            color: #16dbf8;
            font-size: 14px;
            letter-spacing: 2px;
            text-transform: uppercase;
            margin: 0 0 18px;
        }

        /* MONTHLY CALENDAR */
        .cal-month-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 14px;
        }

        .cal-month-label {
            color: #16dbf8;
            font-size: 16px;
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .cal-nav-btn {
            background: rgba(255,255,255,0.04);
            border: 1px solid rgba(22,219,248,0.3);
            color: #16dbf8;
            width: 34px;
            height: 34px;
            border-radius: 6px;
            font-size: 18px;
            cursor: pointer;
            transition: 0.2s;
        }

        .cal-nav-btn:hover:not(:disabled) {
            background: rgba(22,219,248,0.15);
            border-color: #16dbf8;
        }

        .cal-nav-btn:disabled {
            opacity: 0.25;
            cursor: not-allowed;
        }

        .cal-grid {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 6px;
        }

        .cal-weekday {
            text-align: center;
            font-size: 10px;
            letter-spacing: 1px;
            color: #7d7d9c;
            text-transform: uppercase;
            padding-bottom: 6px;
        }

        .cal-day {
            aspect-ratio: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(255,255,255,0.03);
            border: 2px solid rgba(22,219,248,0.15);
            border-radius: 8px;
            color: #b7b7d5;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: border-color 0.2s, background 0.2s;
            position: relative;
        }

        .cal-day:hover:not(.disabled):not(.empty) {
            border-color: #16dbf8;
        }

        .cal-day.selected {
            border-color: #16dbf8;
            background: rgba(22,219,248,0.15);
            color: #fff;
        }

        .cal-day.disabled {
            opacity: 0.25;
            cursor: not-allowed;
        }

        .cal-day.empty {
            background: transparent;
            border: none;
            cursor: default;
        }

        /* TIME SLOT GRID */
        .slot-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(80px, 1fr));
            gap: 10px;
        }

        .slot-btn {
            padding: 10px 6px;
            background: rgba(255,255,255,0.03);
            border: 2px solid rgba(22,219,248,0.25);
            border-radius: 6px;
            color: #16dbf8;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            transition: border-color 0.2s, background 0.2s, opacity 0.2s;
        }

        .slot-btn:hover {
            border-color: #16dbf8;
            background: rgba(22,219,248,0.1);
        }

        .slot-btn.selected {
            border-color: #16dbf8;
            background: #16dbf8;
            color: #03001e;
        }

        .slot-btn.booked {
            border-color: rgba(255,51,51,0.4);
            color: #ff3333;
            background: rgba(255,51,51,0.06);
            cursor: not-allowed;
            opacity: 0.6;
        }

        .slot-btn.booked:hover {
            background: rgba(255,51,51,0.06);
        }

        .slot-legend {
            display: flex;
            gap: 18px;
            margin-top: 16px;
            font-size: 12px;
            color: #b7b7d5;
        }

        .slot-legend span {
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .legend-swatch {
            width: 12px;
            height: 12px;
            border-radius: 3px;
            display: inline-block;
        }

        .legend-swatch.free { border: 2px solid rgba(22,219,248,0.5); }
        .legend-swatch.taken { border: 2px solid rgba(255,51,51,0.5); background: rgba(255,51,51,0.15); }
        .legend-swatch.chosen { background: #16dbf8; }

        /* FORM */
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 6px;
            color: #16dbf8;
            font-weight: bold;
            font-size: 13px;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 11px;
            background: #0d0221;
            border: 1px solid #16dbf8;
            color: #fff;
            border-radius: 4px;
            box-sizing: border-box;
            font-family: inherit;
        }

        .form-group textarea {
            resize: vertical;
            min-height: 70px;
        }

        .booking-summary {
            background: rgba(22,219,248,0.06);
            border: 1px solid rgba(22,219,248,0.25);
            border-radius: 6px;
            padding: 12px 16px;
            margin-bottom: 18px;
            font-size: 13px;
            color: #b7b7d5;
        }

        .booking-summary strong {
            color: #16dbf8;
        }

        .btn-submit {
            width: 100%;
            padding: 13px;
            background: #ff3333;
            color: #fff;
            border: none;
            font-weight: bold;
            font-size: 15px;
            letter-spacing: 1px;
            border-radius: 4px;
            cursor: pointer;
            transition: 0.3s;
        }

        .btn-submit:hover {
            background: #cc0000;
            box-shadow: 0 0 12px #ff3333;
        }

        .btn-submit:disabled {
            opacity: 0.4;
            cursor: not-allowed;
        }

        #bookingMsg {
            margin-top: 14px;
            text-align: center;
            font-weight: bold;
        }

        .login-required {
            text-align: center;
            padding: 20px;
        }

        .login-required p {
            color: #b7b7d5;
            margin-bottom: 16px;
        }

        .login-required-actions {
            display: flex;
            gap: 12px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .login-required-actions a {
            padding: 11px 22px;
            border-radius: 4px;
            font-weight: 700;
            text-decoration: none;
            letter-spacing: 1px;
            font-size: 13px;
        }

        .login-required-actions .signin {
            background: #16dbf8;
            color: #03001e;
        }

        .login-required-actions .register {
            background: transparent;
            border: 1px solid #c088f1;
            color: #c088f1;
        }

        .empty-slots {
            color: #7d7d9c;
            font-size: 13px;
            text-align: center;
            padding: 20px 0;
        }
    </style>
</head>
<body>
    <div id="global-navbar"></div>

    <div class="booking-container">
        <div class="booking-header">
            <h2 class="booking-title">BOOK THE STUDIO</h2>
            <p class="booking-subtitle">PICK A DAY, PICK A SLOT, LOCK IN YOUR SESSION</p>
        </div>

        <div class="panel">
            <h3>📅 Select a Day</h3>
            <div class="cal-month-header">
                <button type="button" class="cal-nav-btn" id="calPrevBtn" onclick="shiftMonth(-1)">‹</button>
                <span class="cal-month-label" id="calMonthLabel"></span>
                <button type="button" class="cal-nav-btn" id="calNextBtn" onclick="shiftMonth(1)">›</button>
            </div>
            <div class="cal-grid" id="calGrid"></div>
        </div>

        <div class="panel">
            <h3>⏱ Available Times — <span id="selectedDayLabel"></span></h3>
            <div class="form-group" style="max-width: 220px;">
                <label for="durationSelect">Session Duration:</label>
                <select id="durationSelect">
                    <option value="1">1 hour</option>
                    <option value="2">2 hours</option>
                    <option value="3">3 hours</option>
                    <option value="4">4 hours</option>
                </select>
            </div>
            <div class="slot-grid" id="slotGrid"></div>
            <div class="slot-legend">
                <span><span class="legend-swatch free"></span> Available</span>
                <span><span class="legend-swatch chosen"></span> Selected</span>
                <span><span class="legend-swatch taken"></span> Booked</span>
            </div>
        </div>

        <div class="panel">
            <h3>📝 Booking Details</h3>
            <div id="bookingFormArea">
                <div class="empty-slots">Pick a day and a time slot above to continue.</div>
            </div>
        </div>
    </div>

    <script src="scripts/home.js?v=12"></script>
    <script>
        const OPEN_HOUR = 10;
        const CLOSE_HOUR = 22;
        const WEEKDAY_LABELS = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];

        const today = new Date();
        today.setHours(0, 0, 0, 0);
        const maxDate = new Date(today);
        maxDate.setFullYear(maxDate.getFullYear() + 1);

        let calViewDate = new Date(today.getFullYear(), today.getMonth(), 1);

        let bookings = [];
        let selectedDate = null;
        let selectedHour = null;
        let selectedDuration = 1;
        let isLoggedIn = false;
        let currentUsername = '';
        let currentEmail = '';

        function pad(n) { return String(n).padStart(2, '0'); }

        function dateToStr(d) {
            return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
        }

        function isSameMonth(a, b) {
            return a.getFullYear() === b.getFullYear() && a.getMonth() === b.getMonth();
        }

        function shiftMonth(delta) {
            const next = new Date(calViewDate.getFullYear(), calViewDate.getMonth() + delta, 1);
            if (next < new Date(today.getFullYear(), today.getMonth(), 1)) return;
            if (next > new Date(maxDate.getFullYear(), maxDate.getMonth(), 1)) return;
            calViewDate = next;
            renderCalMonth();
        }

        function renderCalMonth() {
            document.getElementById('calMonthLabel').textContent =
                calViewDate.toLocaleDateString('en-US', { month: 'long', year: 'numeric' });

            document.getElementById('calPrevBtn').disabled =
                new Date(calViewDate.getFullYear(), calViewDate.getMonth(), 1) <= new Date(today.getFullYear(), today.getMonth(), 1);
            document.getElementById('calNextBtn').disabled =
                isSameMonth(calViewDate, maxDate);

            const grid = document.getElementById('calGrid');
            const year = calViewDate.getFullYear();
            const month = calViewDate.getMonth();
            const firstDow = new Date(year, month, 1).getDay();
            const daysInMonth = new Date(year, month + 1, 0).getDate();

            let html = WEEKDAY_LABELS.map(w => `<div class="cal-weekday">${w}</div>`).join('');

            for (let i = 0; i < firstDow; i++) {
                html += '<div class="cal-day empty"></div>';
            }

            for (let day = 1; day <= daysInMonth; day++) {
                const d = new Date(year, month, day);
                const dateStr = dateToStr(d);
                const disabled = d < today || d > maxDate;
                const selected = dateStr === selectedDate;
                html += `<div class="cal-day ${disabled ? 'disabled' : ''} ${selected ? 'selected' : ''}" data-date="${dateStr}"
                            ${disabled ? '' : `onclick="selectDay('${dateStr}')"`}>${day}</div>`;
            }

            grid.innerHTML = html;
        }

        function selectDay(dateStr) {
            selectedDate = dateStr;
            selectedHour = null;

            document.querySelectorAll('.cal-day').forEach(cell => {
                cell.classList.toggle('selected', cell.dataset.date === dateStr);
            });

            const d = new Date(dateStr + 'T00:00:00');
            document.getElementById('selectedDayLabel').textContent = d.toLocaleDateString('en-US', {
                weekday: 'long', month: 'short', day: 'numeric'
            });

            renderSlots();
            renderForm();
        }

        function isSlotBooked(dateStr, hour) {
            return bookings.some(b => {
                if (b.booking_date !== dateStr) return false;
                const start = parseInt(b.booking_time.substring(0, 2), 10);
                const end = start + (parseInt(b.duration_minutes, 10) / 60);
                return hour >= start && hour < end;
            });
        }

        // A start hour only counts as available if the WHOLE session (start
        // hour → start hour + duration) is free and fits before closing —
        // this is what stops a booking from landing inside another one.
        function isRangeAvailable(dateStr, startHour, duration) {
            if (startHour + duration > CLOSE_HOUR) return false;
            for (let h = startHour; h < startHour + duration; h++) {
                if (isSlotBooked(dateStr, h)) return false;
            }
            return true;
        }

        function renderSlots() {
            const grid = document.getElementById('slotGrid');
            if (!selectedDate) {
                grid.innerHTML = '<div class="empty-slots">Pick a day above to see available times.</div>';
                return;
            }

            let html = '';
            for (let h = OPEN_HOUR; h < CLOSE_HOUR; h++) {
                const available = isRangeAvailable(selectedDate, h, selectedDuration);
                const selected = selectedHour === h;
                const label = `${pad(h)}:00`;
                html += `<button type="button" class="slot-btn ${!available ? 'booked' : ''} ${selected ? 'selected' : ''}"
                            ${!available ? 'disabled' : `onclick="selectHour(${h})"`}>${label}</button>`;
            }
            grid.innerHTML = html;
        }

        function selectHour(hour) {
            selectedHour = hour;
            renderSlots();
            renderForm();
        }

        document.getElementById('durationSelect').addEventListener('change', (e) => {
            selectedDuration = parseInt(e.target.value, 10);
            selectedHour = null; // previous pick may no longer fit this duration
            renderSlots();
            renderForm();
        });

        function renderForm() {
            const area = document.getElementById('bookingFormArea');

            if (selectedDate === null || selectedHour === null) {
                area.innerHTML = '<div class="empty-slots">Pick a day and a time slot above to continue.</div>';
                return;
            }

            const endHour = selectedHour + selectedDuration;
            const summary = `${selectedDate}, ${pad(selectedHour)}:00 – ${pad(endHour)}:00 (${selectedDuration} hour${selectedDuration > 1 ? 's' : ''})`;

            if (!isLoggedIn) {
                area.innerHTML = `
                    <div class="booking-summary">Selected: <strong>${summary}</strong></div>
                    <div class="login-required">
                        <p>You need an account to book the studio.</p>
                        <div class="login-required-actions">
                            <a href="Log In.html" class="signin">🔐 Sign In</a>
                            <a href="Register.html" class="register">📝 Create Account</a>
                        </div>
                    </div>`;
                return;
            }

            area.innerHTML = `
                <div class="booking-summary">Selected: <strong>${summary}</strong></div>
                <form id="bookingForm">
                    <h3 style="margin-top:0;">👤 Your Details</h3>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="contactFirstName">First Name:</label>
                            <input type="text" id="contactFirstName" required>
                        </div>
                        <div class="form-group">
                            <label for="contactLastName">Last Name:</label>
                            <input type="text" id="contactLastName" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="contactPhone">Phone Number:</label>
                            <input type="tel" id="contactPhone" placeholder="e.g. 690 000 0000" required>
                        </div>
                        <div class="form-group">
                            <label for="contactEmail">Email:</label>
                            <input type="email" id="contactEmail" value="${escapeHtml(currentEmail)}" placeholder="you@example.com" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="notes">Notes (Optional):</label>
                        <textarea id="notes" placeholder="Anything the studio should know — number of people, equipment needs, etc."></textarea>
                    </div>
                    <button type="submit" class="btn-submit">Request Booking</button>
                    <div id="bookingMsg"></div>
                </form>`;

            document.getElementById('bookingForm').addEventListener('submit', submitBooking);
        }

        async function submitBooking(e) {
            e.preventDefault();
            const msgDiv = document.getElementById('bookingMsg');
            const notes = document.getElementById('notes').value.trim();
            const firstName = document.getElementById('contactFirstName').value.trim();
            const lastName = document.getElementById('contactLastName').value.trim();
            const contactEmail = document.getElementById('contactEmail').value.trim();
            const contactPhone = document.getElementById('contactPhone').value.trim();
            const contactName = `${firstName} ${lastName}`.trim();

            if (!firstName || !lastName || !contactEmail || !contactPhone) {
                msgDiv.style.color = '#ff3333';
                msgDiv.textContent = 'Please fill in your first name, last name, email and phone number.';
                return;
            }

            msgDiv.style.color = '#16dbf8';
            msgDiv.textContent = 'Sending request...';

            try {
                const res = await fetch('./backend/create_booking.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        booking_date: selectedDate,
                        booking_time: `${pad(selectedHour)}:00`,
                        duration_hours: selectedDuration,
                        notes: notes,
                        contact_name: contactName,
                        contact_email: contactEmail,
                        contact_phone: contactPhone
                    })
                });
                const data = await res.json();

                if (data.success) {
                    msgDiv.style.color = '#00ff66';
                    msgDiv.textContent = data.message;
                    selectedHour = null;
                    await loadBookings();
                    renderSlots();
                    setTimeout(() => renderForm(), 1200);
                } else {
                    msgDiv.style.color = '#ff3333';
                    msgDiv.textContent = data.message;
                }
            } catch (err) {
                msgDiv.style.color = '#ff3333';
                msgDiv.textContent = 'Connection error.';
            }
        }

        async function loadBookings() {
            try {
                const res = await fetch('./backend/get_bookings.php', { cache: 'no-store' });
                const data = await res.json();
                bookings = data.bookings || [];
            } catch (e) {
                bookings = [];
            }
        }

        async function checkLogin() {
            try {
                const res = await fetch('./backend/check_session.php', { cache: 'no-store' });
                const data = await res.json();
                isLoggedIn = data.logged_in === true;
                currentUsername = data.username || '';
                currentEmail = data.email || '';
            } catch (e) {
                isLoggedIn = false;
                currentUsername = '';
                currentEmail = '';
            }
        }

        function escapeHtml(value) {
            return String(value || '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        (async function init() {
            renderCalMonth();
            await Promise.all([loadBookings(), checkLogin()]);
            const todayStr = dateToStr(today);
            selectDay(todayStr);
        })();
    </script>

    <div id="site-footer"></div>
    <script>
        fetch('./includes/footer.html', { cache: 'no-store' })
            .then(response => response.text())
            .then(html => {
                document.getElementById('site-footer').innerHTML = html;
            });
    </script>
</body>
</html>
