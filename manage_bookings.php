<?php
session_start();
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: Sat, 26 Jul 1997 05:00:00 GMT");

require_once __DIR__ . '/backend/session_guard.php';
// See backend/session_guard.php -- wipes an idle/expired session
// server-side BEFORE the role check below ever reads it, so a stale
// session restored by the browser's own cookie jar can't render this
// admin page.
session_is_expired_and_destroy();

$role = strtolower($_SESSION['role'] ?? 'user');
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || $role !== 'admin') {
    header("Location: index.html");
    exit;
}
require_once __DIR__ . '/backend/csrf.php';
$csrfToken = csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo htmlspecialchars($csrfToken); ?>">
    <title>CYBER-NET | Manage Bookings</title>
    <link rel="stylesheet" href="styles/homeStyle.css?v=21">
    <style>
        body {
            background: linear-gradient(135deg, #03001e 0%, #0d0221 100%);
            color: #fff;
            min-height: 100vh;
        }

        .page-container {
            max-width: 1100px;
            margin: 40px auto;
            padding: 24px;
        }

        .page-header {
            margin-bottom: 24px;
        }

        .page-header h2 {
            color: #ff3333;
            font-size: 1.6rem;
            letter-spacing: 2px;
            text-shadow: 0 0 10px rgba(255,51,51,0.4);
            margin: 0;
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

        .day-bookings-label {
            color: #16dbf8;
            font-size: 14px;
            letter-spacing: 2px;
            text-transform: uppercase;
            margin: 0 0 14px;
        }

        /* DAY STRIP */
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

        .cal-day:hover:not(.disabled):not(.empty) { border-color: #16dbf8; }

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

        .cal-day .day-dot {
            position: absolute;
            bottom: 5px;
            width: 5px;
            height: 5px;
            border-radius: 50%;
            background: #16dbf8;
        }

        /* CALENDAR SLOT GRID */
        .slot-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(90px, 1fr));
            gap: 10px;
            margin-top: 18px;
        }

        .slot-btn {
            padding: 10px 6px;
            background: rgba(255,255,255,0.03);
            border: 2px solid rgba(255,255,255,0.08);
            border-radius: 6px;
            color: #4a4a63;
            font-size: 12px;
            font-weight: 700;
            cursor: default;
        }

        .slot-btn.pending {
            border-color: rgba(192,136,241,0.5);
            color: #c088f1;
            background: rgba(192,136,241,0.08);
            cursor: pointer;
        }

        .slot-btn.confirmed {
            border-color: #16dbf8;
            color: #03001e;
            background: #16dbf8;
            cursor: pointer;
        }

        .slot-btn.cancelled {
            border-color: rgba(255,51,51,0.35);
            color: #ff3333;
            background: rgba(255,51,51,0.05);
            opacity: 0.6;
            cursor: pointer;
            text-decoration: line-through;
        }

        .slot-btn.pending:hover,
        .slot-btn.confirmed:hover,
        .slot-btn.cancelled:hover {
            transform: translateY(-2px);
        }

        .slot-legend {
            display: flex;
            gap: 18px;
            margin-top: 16px;
            font-size: 12px;
            color: #b7b7d5;
            flex-wrap: wrap;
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

        .legend-swatch.free { border: 2px solid rgba(255,255,255,0.15); }
        .legend-swatch.pending { border: 2px solid rgba(192,136,241,0.5); background: rgba(192,136,241,0.15); }
        .legend-swatch.confirmed { background: #16dbf8; }
        .legend-swatch.cancelled { border: 2px solid rgba(255,51,51,0.4); background: rgba(255,51,51,0.1); }

        /* BOOKING DETAIL MODAL */
        .detail-modal {
            background: #0a0118;
            border: 1px solid #16dbf8;
            border-radius: 12px;
            padding: 28px;
            width: 100%;
            max-width: 440px;
            box-shadow: 0 0 40px rgba(22,219,248,0.2);
            position: relative;
        }

        .detail-modal .modal-close {
            position: absolute;
            top: 16px; right: 20px;
            background: none;
            border: none;
            color: #ff3333;
            font-size: 22px;
            cursor: pointer;
            line-height: 1;
        }

        .detail-modal h3 {
            color: #16dbf8;
            margin: 0 0 18px;
            letter-spacing: 1.5px;
        }

        .detail-row {
            margin-bottom: 12px;
        }

        .detail-row .label {
            display: block;
            color: #7d7d9c;
            font-size: 10px;
            letter-spacing: 1px;
            text-transform: uppercase;
            margin-bottom: 3px;
        }

        .detail-row .value {
            color: #fff;
            font-size: 14px;
        }

        .detail-actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
            flex-wrap: wrap;
        }

        .detail-actions button {
            flex: 1;
            padding: 10px;
            border-radius: 4px;
            font-weight: 700;
            font-size: 12px;
            cursor: pointer;
            border: 1px solid transparent;
            transition: 0.2s;
        }

        /* FILTER TABS */
        .filter-tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 24px;
            flex-wrap: wrap;
        }

        .filter-tab {
            padding: 8px 18px;
            background: transparent;
            border: 1px solid rgba(22,219,248,0.3);
            color: #b7b7d5;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
            cursor: pointer;
            transition: 0.2s;
        }

        .filter-tab:hover {
            border-color: #16dbf8;
            color: #fff;
        }

        .filter-tab.active {
            background: #16dbf8;
            border-color: #16dbf8;
            color: #03001e;
        }

        /* BOOKING LIST */
        .booking-list {
            display: flex;
            flex-direction: column;
            gap: 14px;
        }

        .booking-row {
            background: rgba(13,2,33,0.97);
            border: 1px solid rgba(22,219,248,0.25);
            border-radius: 10px;
            padding: 18px 20px;
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 18px;
            flex-wrap: wrap;
            transition: border-color 0.2s;
        }

        .booking-row.status-pending { border-left: 3px solid #c088f1; }
        .booking-row.status-confirmed { border-left: 3px solid #16dbf8; }
        .booking-row.status-cancelled { border-left: 3px solid #ff3333; opacity: 0.6; }

        .booking-main {
            flex: 1;
            min-width: 240px;
        }

        .booking-datetime {
            color: #fff;
            font-size: 16px;
            font-weight: 700;
            letter-spacing: 1px;
            margin: 0 0 6px;
        }

        .booking-status-badge {
            display: inline-block;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
            padding: 3px 10px;
            border-radius: 12px;
            margin-left: 10px;
            vertical-align: middle;
        }

        .booking-status-badge.pending { color: #c088f1; border: 1px solid rgba(192,136,241,0.4); background: rgba(192,136,241,0.08); }
        .booking-status-badge.confirmed { color: #16dbf8; border: 1px solid rgba(22,219,248,0.4); background: rgba(22,219,248,0.08); }
        .booking-status-badge.cancelled { color: #ff3333; border: 1px solid rgba(255,51,51,0.4); background: rgba(255,51,51,0.08); }

        .booking-contact {
            color: #c088f1;
            font-size: 13px;
            margin: 0 0 4px;
        }

        .booking-account {
            color: #7d7d9c;
            font-size: 11px;
            margin: 0 0 8px;
        }

        .booking-notes {
            color: #b7b7d5;
            font-size: 12px;
            line-height: 1.5;
            background: rgba(255,255,255,0.03);
            border-radius: 6px;
            padding: 8px 10px;
            margin-top: 8px;
        }

        .booking-actions {
            display: flex;
            flex-direction: column;
            gap: 8px;
            flex-shrink: 0;
            min-width: 140px;
        }

        .booking-actions button {
            padding: 9px 14px;
            border-radius: 4px;
            font-weight: 700;
            font-size: 12px;
            letter-spacing: 0.5px;
            cursor: pointer;
            transition: 0.2s;
            border: 1px solid transparent;
        }

        .btn-confirm {
            background: transparent;
            border-color: #16dbf8;
            color: #16dbf8;
        }
        .btn-confirm:hover { background: #16dbf8; color: #03001e; }

        .btn-cancel {
            background: transparent;
            border-color: #ff3333;
            color: #ff3333;
        }
        .btn-cancel:hover { background: #ff3333; color: #fff; }

        .btn-delete {
            background: transparent;
            border-color: rgba(255,255,255,0.2);
            color: #7d7d9c;
        }
        .btn-delete:hover { border-color: #ff3333; color: #ff3333; }

        .empty-state {
            text-align: center;
            color: #b7b7d5;
            padding: 60px 0;
        }

        /* DELETE CONFIRM MODAL */
        .modal-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.75);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }

        .modal-overlay.active {
            display: flex;
        }

        .confirm-modal {
            background: #0a0118;
            border: 1px solid #ff3333;
            border-radius: 12px;
            padding: 32px;
            width: 100%;
            max-width: 400px;
            text-align: center;
            box-shadow: 0 0 40px rgba(255,51,51,0.2);
        }

        .confirm-modal h3 {
            color: #ff3333;
            margin: 0 0 10px;
        }

        .confirm-modal p {
            color: #b7b7d5;
            margin: 0 0 24px;
            font-size: 14px;
        }

        .confirm-actions {
            display: flex;
            gap: 12px;
            justify-content: center;
        }

        .btn-cancel-modal {
            padding: 10px 24px;
            background: transparent;
            border: 1px solid #16dbf8;
            color: #16dbf8;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 700;
        }
        .btn-cancel-modal:hover { background: #16dbf8; color: #03001e; }

        .btn-confirm-delete {
            padding: 10px 24px;
            background: #ff3333;
            border: none;
            color: #fff;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 700;
        }
        .btn-confirm-delete:hover { background: #cc0000; }
    </style>
</head>
<body data-protected="true">
    <div id="global-navbar"></div>

    <div class="page-container">
        <div class="page-header">
            <h2>🎙 MANAGE STUDIO BOOKINGS</h2>
        </div>

        <div class="panel">
            <h3>📅 Calendar</h3>
            <div class="cal-month-header">
                <button type="button" class="cal-nav-btn" id="calPrevBtn" onclick="shiftCalMonth(-1)">‹</button>
                <span class="cal-month-label" id="calMonthLabel"></span>
                <button type="button" class="cal-nav-btn" id="calNextBtn" onclick="shiftCalMonth(1)">›</button>
            </div>
            <div class="cal-grid" id="calDayStrip"></div>

            <div class="slot-grid" id="calSlotGrid"></div>
            <div class="slot-legend">
                <span><span class="legend-swatch free"></span> Free</span>
                <span><span class="legend-swatch pending"></span> Pending</span>
                <span><span class="legend-swatch confirmed"></span> Confirmed</span>
                <span><span class="legend-swatch cancelled"></span> Cancelled</span>
            </div>
        </div>

        <h3 class="day-bookings-label" id="dayBookingsLabel">📋 Bookings</h3>

        <div class="filter-tabs" id="filterTabs">
            <button class="filter-tab active" data-filter="all">All</button>
            <button class="filter-tab" data-filter="pending">Pending</button>
            <button class="filter-tab" data-filter="confirmed">Confirmed</button>
            <button class="filter-tab" data-filter="cancelled">Cancelled</button>
        </div>

        <div class="booking-list" id="bookingList">
            <div class="empty-state">Loading...</div>
        </div>
    </div>

    <!-- DELETE CONFIRM MODAL -->
    <div class="modal-overlay" id="deleteModal">
        <div class="confirm-modal">
            <h3>⚠ DELETE BOOKING</h3>
            <p id="deleteModalText">Permanently delete this booking? This cannot be undone.</p>
            <div class="confirm-actions">
                <button class="btn-cancel-modal" id="cancelDeleteBtn">Cancel</button>
                <button class="btn-confirm-delete" id="confirmDeleteBtn">DELETE</button>
            </div>
        </div>
    </div>

    <!-- BOOKING DETAIL MODAL (opens when clicking a booked slot on the calendar) -->
    <div class="modal-overlay" id="detailModal">
        <div class="detail-modal">
            <button class="modal-close" id="closeDetailModal">&times;</button>
            <h3>📋 Booking Details</h3>
            <div id="detailBody"></div>
        </div>
    </div>

    <script src="scripts/home.js?v=21"></script>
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
        let currentFilter = 'all';
        let deleteTargetId = null;
        let selectedCalDate = null;

        function pad(n) { return String(n).padStart(2, '0'); }

        function dateToStr(d) {
            return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
        }

        function formatDateTime(booking) {
            const d = new Date(booking.booking_date + 'T00:00:00');
            const dateLabel = d.toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric' });
            const start = booking.booking_time.substring(0, 5);
            const startHour = parseInt(booking.booking_time.substring(0, 2), 10);
            const endHour = startHour + (parseInt(booking.duration_minutes, 10) / 60);
            return `${dateLabel}, ${start} – ${pad(endHour)}:00`;
        }

        async function loadBookings() {
            const list = document.getElementById('bookingList');
            try {
                const res = await fetch('./backend/get_all_bookings.php', { cache: 'no-store' });
                const data = await res.json();
                bookings = data.bookings || [];
                renderList();

                if (!selectedCalDate) {
                    renderCalMonth();
                    selectCalDay(dateToStr(today));
                } else {
                    renderCalMonth();
                    renderCalSlots();
                }
            } catch (e) {
                list.innerHTML = '<div class="empty-state">Error loading bookings.</div>';
            }
        }

        function isSameMonth(a, b) {
            return a.getFullYear() === b.getFullYear() && a.getMonth() === b.getMonth();
        }

        function shiftCalMonth(delta) {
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

            const strip = document.getElementById('calDayStrip');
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
                const selected = dateStr === selectedCalDate;
                const hasBooking = bookings.some(b => b.booking_date === dateStr && (b.status || 'pending') !== 'cancelled');
                html += `<div class="cal-day ${disabled ? 'disabled' : ''} ${selected ? 'selected' : ''}" data-date="${dateStr}"
                            ${disabled ? '' : `onclick="selectCalDay('${dateStr}')"`}>${day}${hasBooking ? '<div class="day-dot"></div>' : ''}</div>`;
            }

            strip.innerHTML = html;
        }

        function selectCalDay(dateStr) {
            selectedCalDate = dateStr;
            document.querySelectorAll('#calDayStrip .cal-day').forEach(cell => {
                cell.classList.toggle('selected', cell.dataset.date === dateStr);
            });

            const d = new Date(dateStr + 'T00:00:00');
            const label = d.toLocaleDateString('en-US', { weekday: 'long', month: 'short', day: 'numeric' });
            document.getElementById('dayBookingsLabel').textContent = `📋 Bookings — ${label}`;

            renderCalSlots();
            renderList();
        }

        function findBookingForSlot(dateStr, hour) {
            return bookings.find(b => {
                if (b.booking_date !== dateStr) return false;
                const start = parseInt(b.booking_time.substring(0, 2), 10);
                const end = start + (parseInt(b.duration_minutes, 10) / 60);
                return hour >= start && hour < end;
            });
        }

        function renderCalSlots() {
            const grid = document.getElementById('calSlotGrid');
            if (!selectedCalDate) {
                grid.innerHTML = '';
                return;
            }

            let html = '';
            for (let h = OPEN_HOUR; h < CLOSE_HOUR; h++) {
                const booking = findBookingForSlot(selectedCalDate, h);
                const label = `${pad(h)}:00`;

                if (!booking) {
                    html += `<button type="button" class="slot-btn" disabled>${label}</button>`;
                    continue;
                }

                const status = booking.status || 'pending';
                html += `<button type="button" class="slot-btn ${status}" onclick="openBookingDetail(${booking.id})">${label}</button>`;
            }
            grid.innerHTML = html;
        }

        function openBookingDetail(bookingId) {
            const b = bookings.find(x => x.id === bookingId);
            if (!b) return;

            const status = b.status || 'pending';
            const body = document.getElementById('detailBody');
            body.innerHTML = `
                <div class="detail-row"><span class="label">Date</span><span class="value">${formatDateTime(b)}</span></div>
                <div class="detail-row"><span class="label">Status</span><span class="value booking-status-badge ${status}">${status}</span></div>
                <div class="detail-row"><span class="label">Name</span><span class="value">${esc(b.contact_name || '—')}</span></div>
                <div class="detail-row"><span class="label">Phone</span><span class="value">${esc(b.contact_phone || '—')}</span></div>
                <div class="detail-row"><span class="label">Email</span><span class="value">${esc(b.contact_email || '—')}</span></div>
                <div class="detail-row"><span class="label">Account</span><span class="value">${esc(b.username)}</span></div>
                ${b.notes ? `<div class="detail-row"><span class="label">Notes</span><span class="value">${esc(b.notes)}</span></div>` : ''}
                <div class="detail-actions">
                    ${status !== 'confirmed' ? `<button class="btn-confirm" onclick="setStatus(${b.id}, 'confirmed'); closeDetail();">✓ Confirm</button>` : ''}
                    ${status !== 'cancelled' ? `<button class="btn-cancel" onclick="setStatus(${b.id}, 'cancelled'); closeDetail();">✕ Cancel</button>` : ''}
                    <button class="btn-delete" onclick="closeDetail(); openDelete(${b.id});">🗑 Delete</button>
                </div>`;

            document.getElementById('detailModal').classList.add('active');
        }

        function closeDetail() {
            document.getElementById('detailModal').classList.remove('active');
        }

        document.getElementById('closeDetailModal').addEventListener('click', closeDetail);
        document.getElementById('detailModal').addEventListener('click', function(e) {
            if (e.target === this) closeDetail();
        });

        function renderList() {
            const list = document.getElementById('bookingList');
            const dayBookings = selectedCalDate
                ? bookings.filter(b => b.booking_date === selectedCalDate)
                : bookings;
            const filtered = currentFilter === 'all'
                ? dayBookings
                : dayBookings.filter(b => (b.status || 'pending') === currentFilter);

            if (!filtered.length) {
                list.innerHTML = '<div class="empty-state">No bookings on this day.</div>';
                return;
            }

            list.innerHTML = filtered.map(b => {
                const status = b.status || 'pending';
                const actions = [];
                if (status !== 'confirmed') {
                    actions.push(`<button class="btn-confirm" onclick="setStatus(${b.id}, 'confirmed')">✓ Confirm</button>`);
                }
                if (status !== 'cancelled') {
                    actions.push(`<button class="btn-cancel" onclick="setStatus(${b.id}, 'cancelled')">✕ Cancel</button>`);
                }
                actions.push(`<button class="btn-delete" onclick="openDelete(${b.id})">🗑 Delete</button>`);

                return `
                    <div class="booking-row status-${status}">
                        <div class="booking-main">
                            <p class="booking-datetime">${formatDateTime(b)}<span class="booking-status-badge ${status}">${status}</span></p>
                            <p class="booking-contact">${esc(b.contact_name || '—')} • ${esc(b.contact_phone || '—')} • ${esc(b.contact_email || '—')}</p>
                            <p class="booking-account">Account: ${esc(b.username)}</p>
                            ${b.notes ? `<div class="booking-notes">${esc(b.notes)}</div>` : ''}
                        </div>
                        <div class="booking-actions">${actions.join('')}</div>
                    </div>`;
            }).join('');
        }

        async function setStatus(bookingId, status) {
            try {
                const res = await fetch('./backend/update_booking_status.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ booking_id: bookingId, status: status })
                });
                const data = await res.json();
                if (data.success) {
                    const booking = bookings.find(b => b.id === bookingId);
                    if (booking) booking.status = status;
                    renderList();
                    renderCalMonth();
                    renderCalSlots();
                } else {
                    alert('Error: ' + data.message);
                }
            } catch (e) {
                alert('Connection error.');
            }
        }

        function openDelete(bookingId) {
            deleteTargetId = bookingId;
            document.getElementById('deleteModal').classList.add('active');
        }

        document.getElementById('cancelDeleteBtn').addEventListener('click', () => {
            deleteTargetId = null;
            document.getElementById('deleteModal').classList.remove('active');
        });

        document.getElementById('confirmDeleteBtn').addEventListener('click', async () => {
            if (!deleteTargetId) return;
            try {
                const res = await fetch('./backend/delete_booking.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ booking_id: deleteTargetId })
                });
                const data = await res.json();
                document.getElementById('deleteModal').classList.remove('active');
                if (data.success) {
                    bookings = bookings.filter(b => b.id !== deleteTargetId);
                    deleteTargetId = null;
                    renderList();
                    renderCalMonth();
                    renderCalSlots();
                } else {
                    alert('Error: ' + data.message);
                }
            } catch (e) {
                alert('Connection error.');
            }
        });

        document.getElementById('deleteModal').addEventListener('click', function(e) {
            if (e.target === this) this.classList.remove('active');
        });

        document.getElementById('filterTabs').addEventListener('click', (e) => {
            const btn = e.target.closest('.filter-tab');
            if (!btn) return;
            currentFilter = btn.dataset.filter;
            document.querySelectorAll('.filter-tab').forEach(t => t.classList.toggle('active', t === btn));
            renderList();
        });

        function esc(value) {
            return String(value || '')
                .replace(/&/g, '&amp;').replace(/</g, '&lt;')
                .replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
        }

        loadBookings();
    </script>
</body>
</html>
