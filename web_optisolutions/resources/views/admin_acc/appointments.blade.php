<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.8.2/jspdf.plugin.autotable.min.js"></script>
    <title>OptiSolutions - Scheduled Visits</title>

    @vite(['resources/css/admin_css/appointments.css', 'resources/css/admin_css/sidebar.css', 'resources/css/admin_css/header.css', 'resources/css/admin_css/feedback.css'])

    <style>
        .visit-section-toggle { display: none; }

        @media (max-width: 768px) {
            .visit-section-toggle {
                display: flex;
                align-items: center;
                justify-content: space-between;
                width: 100%;
                min-height: 44px;
                margin-bottom: 0.5rem;
                padding: 0.5rem 0.75rem;
                border: 1px solid #d7dce3;
                border-radius: 8px;
                background: #fff;
                color: #062744;
                font: inherit;
                font-weight: 600;
                cursor: pointer;
            }

            body.dark-mode .visit-section-toggle {
                background: #1a2232;
                color: #e7edf5;
                border-color: #344155;
            }

            .visit-section-toggle[aria-expanded="false"] + :is(.stats-grid, .filter-bar) {
                display: none !important;
            }

            .visit-section-toggle[aria-expanded="true"] .fa-chevron-down {
                transform: rotate(180deg);
            }
        }

        /* ── Day nav row ── */
        .day-nav {
            display: flex;
            align-items: center;
            gap: 0.6rem;
        }
        .day-nav-btn {
            background: #fff;
            border: 1px solid #d7dce3;
            border-radius: 8px;
            width: 36px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-size: 0.95rem;
            color: #062744;
        }
        .day-nav-btn:hover { background: #f0f4f9; }
        .day-nav-btn:disabled { opacity: 0.5; cursor: not-allowed; }
        .day-nav-btn:disabled:hover { background: #fff; }
        .day-picker {
            border: 1px solid #d7dce3;
            border-radius: 8px;
            padding: 0.45rem 0.6rem;
            font-size: 0.85rem;
        }
        .today-btn {
            background: #eef2f7;
            border: 1px solid #d7dce3;
            border-radius: 8px;
            padding: 0.45rem 0.75rem;
            font-size: 0.8rem;
            cursor: pointer;
            color: #062744;
        }

        /* ── Day table (no more collapsible per-date groups; it's one day) ── */
        .day-panel {
            background: #fff;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 4px 15px var(--shadow);
        }
        .field-error { color: #c0392b; font-size: 0.75rem; margin-top: 0.25rem; }

        /* ── Row action buttons — soft pill style ── */
        .action-buttons {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
        }
        .btn-sm {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            border: none;
            border-radius: 999px;
            padding: 0.42rem 0.9rem;
            font-size: 0.78rem;
            font-weight: 600;
            font-family: inherit;
            cursor: pointer;
            white-space: nowrap;
            transition: background 0.15s ease, transform 0.1s ease;
        }
        .btn-sm:hover { transform: translateY(-1px); }
        .btn-sm:active { transform: translateY(0); }
        .btn-sm i { font-size: 0.82rem; }

        .btn-edit {
            background: #eaf2fb;
            color: #0E62AA;
        }
        .btn-edit:hover { background: #d9e9f8; }

        .btn-reschedule {
            background: var(--light-gray);
            color: #4a5560;
        }
        .btn-reschedule:hover { background: #dfe4e8; }

        .btn-cancel {
            background: #fdeceb;
            color: #c0392b;
        }
        .btn-cancel:hover { background: #fbdbd8; }

        #editNotesModal textarea {
            width: 100%;
            min-height: 110px;
            resize: vertical;
            border: 1px solid #d7dce3;
            border-radius: 8px;
            padding: 0.6rem 0.75rem;
            font-family: inherit;
            font-size: 0.9rem;
            box-sizing: border-box;
            margin-top: 0.3rem;
        }
        #editNotesModal textarea:focus { outline: none; border-color: #0E62AA; }

        /* ── Download button + dropdown ── */
        .download-dropdown {
            position: relative;
            display: inline-block;
        }
        .download-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            background: var(--primary-main);
            color: var(--white);
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 0.85rem;
            font-weight: 600;
            font-family: inherit;
            transition: background 0.2s ease, transform 0.1s ease;
        }
        .download-btn:hover { background: #0b4f8a; }
        .download-btn .chevron { font-size: 0.65rem; transition: transform 0.2s ease; }
        .download-dropdown.open .download-btn .chevron { transform: rotate(180deg); }
        .download-menu {
            display: none;
            position: absolute;
            top: calc(100% + 0.5rem);
            left: 0;
            background: var(--white);
            border-radius: 10px;
            box-shadow: 0 8px 24px var(--shadow);
            overflow: hidden;
            min-width: 170px;
            z-index: 50;
        }
        .download-dropdown.open .download-menu { display: block; }
        .download-menu button {
            display: flex;
            align-items: center;
            gap: 0.65rem;
            width: 100%;
            padding: 0.65rem 1rem;
            background: none;
            border: none;
            text-align: left;
            cursor: pointer;
            font-size: 0.85rem;
            font-family: inherit;
            color: var(--text-dark);
            transition: background 0.15s ease;
        }
        .download-menu button:hover { background: var(--light-gray); }
        .download-menu button i { width: 16px; color: var(--primary-main); }
        #visitMessageOverlay[data-variant="danger"] {
            background: rgba(0, 0, 0, 0.5);
        }
        #visitMessageOverlay[data-variant="danger"] .visit-message-icon {
            background: #e74c3c1a;
            color: #e74c3c;
        }
        body.dark-mode #visitMessageOverlay[data-variant="danger"] .visit-message-icon {
            background: #4a2831 !important;
            color: #ffb9c1 !important;
        }
        #visitMessageOverlay[data-variant="danger"] .visit-message-ok {
            background: #e74c3c;
        }
        #visitMessageOverlay[data-variant="danger"] .visit-message-actions {
            gap: 1rem;
        }
    </style>
    @include('admin_acc.partials.centered-toast-styles')
</head>
<body>
    <div id="visitDeleteToast" class="toast" role="status" aria-atomic="true"></div>
    <!-- Header -->
    @include('admin_acc.header')

    <div class="container admin-visits-layout">
           @include('admin_acc.sidebar')
        <div style="flex: 1; min-width: 0;">
        <div class="page-header">
            <h2>
                Scheduled Visits
            </h2>
            <p>Review and manage scheduled patient visits, one day at a time</p>
        </div>

        <button type="button" class="visit-section-toggle" aria-expanded="true" aria-controls="visitStats"
            data-show-label="Show stats" data-hide-label="Hide stats">
            <span>Hide stats</span>
            <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
        </button>
        <div class="stats-grid" id="visitStats">
            <div class="stat-card">
                <div class="stat-number" id="totalAppointments">0</div>
                <div class="stat-label">Scheduled Visits Today</div>
            </div>
            <div class="stat-card">
                <div class="stat-number" id="totalPatients">0</div>
                <div class="stat-label">Patients Scheduled</div>
            </div>
            <div class="stat-card">
                <div class="stat-number" id="totalDoctors">0</div>
                <div class="stat-label">Doctors Involved</div>
            </div>
        </div>

        <button type="button" class="visit-section-toggle" aria-expanded="true" aria-controls="visitFilters"
            data-show-label="Show filters" data-hide-label="Hide filters">
            <span>Hide filters</span>
            <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
        </button>
        <div class="filter-bar" id="visitFilters">
            <div class="filter-group">
                <input type="search" class="search-box visit-search" id="visitSearch" placeholder="Search patient, doctor or notes" aria-label="Search scheduled visits">
                <select class="filter-select" id="doctorFilter" aria-label="Filter by doctor"><option value="all">All Doctors</option></select>
                <select class="filter-select" id="serviceFilter" aria-label="Filter by doctor specialty">
                    <option value="all">All Services</option>
                </select>
            </div>
            <div class="day-nav">
                <button class="day-nav-btn" id="prevDayBtn" title="Previous day">
                    <i class="fa-solid fa-chevron-left"></i>
                </button>
                <input type="date" class="day-picker" id="dayPicker">
                <button class="day-nav-btn" id="nextDayBtn" title="Next day">
                    <i class="fa-solid fa-chevron-right"></i>
                </button>
                <button class="today-btn" id="todayBtn">Today</button>
                <div class="download-dropdown" id="downloadDropdown">
                    <button type="button" class="download-btn" id="downloadBtn">
                        <i class="fa-solid fa-download"></i> Download <i class="fa-solid fa-chevron-down chevron"></i>
                    </button>
                    <div class="download-menu">
                        <button type="button" onclick="exportPDF()"><i class="fa-regular fa-file-pdf"></i> PDF</button>
                        <button type="button" onclick="exportCSV()"><i class="fa-regular fa-file-lines"></i> CSV</button>
                        <button type="button" onclick="exportExcel()"><i class="fa-regular fa-file-excel"></i> Excel</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="appointments-container" id="appointmentsContainer"></div>
        </div>
    </div>

    <div id="rescheduleModal" class="modal">
        <div class="modal-content">
            <h3>Reschedule Appointment</h3>
            <p id="modalPatientName"></p>
            <label>New Date:</label>
            <input type="date" id="newDate">
            <div class="field-error" id="err-reschedule"></div>
            <div class="modal-buttons">
                <button onclick="closeModal()">Cancel</button>
                <button class="btn-approve" id="confirmRescheduleBtn" onclick="confirmReschedule()">Confirm</button>
            </div>
        </div>
    </div>

    <div id="editNotesModal" class="modal">
        <div class="modal-content">
            <h3>Edit Notes</h3>
            <p id="editNotesPatientName"></p>
            <label>Notes:</label>
            <textarea id="editNotesText" placeholder="Add notes for this visit..." maxlength="1000"></textarea>
            <div class="field-error" id="err-edit-notes"></div>
            <div class="modal-buttons">
                <button onclick="closeEditNotesModal()">Cancel</button>
                <button class="btn-approve" id="confirmEditNotesBtn" onclick="confirmEditNotes()">Save</button>
            </div>
        </div>
    </div>

    <script src="{{ asset('js/doctor-specialties.js') }}"></script>
    <script>
        document.querySelectorAll('.visit-section-toggle').forEach(toggle => {
            toggle.addEventListener('click', () => {
                const expanded = toggle.getAttribute('aria-expanded') === 'true';
                toggle.setAttribute('aria-expanded', String(!expanded));
                toggle.querySelector('span').textContent = expanded ? toggle.dataset.showLabel : toggle.dataset.hideLabel;
            });
        });

        const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        const DAY_URL = '/admin_acc/appointments/day';
        const VISIT_BASE = '/admin_acc/appointments';

        let visitsData = [];
        let visitDoctors = [];
        let visitServices = [];

        // Formats a Date object as a local YYYY-MM-DD string. Deliberately
        // avoids toISOString() here — that converts to UTC first, which in
        // a UTC+8 timezone silently cancelled out the "next day" shift
        // (and skipped a day on "previous"), since local midnight is
        // already the previous day in UTC.
        function toLocalDateStr(d) {
            const year = d.getFullYear();
            const month = String(d.getMonth() + 1).padStart(2, '0');
            const day = String(d.getDate()).padStart(2, '0');
            return `${year}-${month}-${day}`;
        }

        function todayStr() {
            return toLocalDateStr(new Date());
        }

        function shiftDate(dateStr, days) {
            const d = new Date(dateStr + 'T00:00:00');
            d.setDate(d.getDate() + days);
            return toLocalDateStr(d);
        }

        let currentDate = todayStr();
        let pendingRescheduleId = null;
        let pendingEditNotesId = null;

        // How many days to search in one direction before giving up (covers
        // roughly a year either way — enough for any real gap in the
        // schedule without hammering the server indefinitely).
        const MAX_DAY_SEARCH = 365;

        async function hasVisitsForDate(dateStr) {
            try {
                const res = await fetch(`${DAY_URL}?date=${dateStr}`, { headers: { 'Accept': 'application/json' } });
                const data = await res.json();
                return !!(data.success && Array.isArray(data.visits) && data.visits.length > 0);
            } catch (e) {
                return false;
            }
        }

        // Moves the day-nav in `direction` (-1 or 1), skipping over any day
        // that has no scheduled visits, and loads the first day it finds
        // that does.
        async function goToDayWithVisits(direction) {
            const prevBtn = document.getElementById('prevDayBtn');
            const nextBtn = document.getElementById('nextDayBtn');
            const container = document.getElementById('appointmentsContainer');

            prevBtn.disabled = true;
            nextBtn.disabled = true;
            container.innerHTML = '<div style="text-align:center;padding:3rem;background:#fff;border-radius:16px;">Searching...</div>';

            let candidate = currentDate;
            let found = null;

            for (let i = 0; i < MAX_DAY_SEARCH; i++) {
                candidate = shiftDate(candidate, direction);
                if (await hasVisitsForDate(candidate)) {
                    found = candidate;
                    break;
                }
            }

            prevBtn.disabled = false;
            nextBtn.disabled = false;

            if (found) {
                currentDate = found;
                loadDay();
            } else {
                container.innerHTML = `<div style="text-align:center;padding:3rem;background:#fff;border-radius:16px;">No ${direction > 0 ? 'upcoming' : 'earlier'} days with scheduled visits found.</div>`;
            }
        }

        function formatDayLabel(dateStr) {
            const d = new Date(dateStr + 'T00:00:00');
            return d.toLocaleDateString('en-US', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });
        }

        function formatBookedAt(ts) {
            if (!ts) return '';
            const d = new Date(ts.replace(' ', 'T'));
            if (isNaN(d)) return ts;
            return d.toLocaleString('en-US', { month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit' });
        }

        async function loadDay() {
            document.getElementById('dayPicker').value = currentDate;

            const container = document.getElementById('appointmentsContainer');
            container.innerHTML = '<div style="text-align:center;padding:3rem;background:#fff;border-radius:16px;">Loading...</div>';

            try {
                const res = await fetch(`${DAY_URL}?date=${currentDate}`, { headers: { 'Accept': 'application/json' } });
                const data = await res.json();
                if (!data.success) {
                    container.innerHTML = `<div style="text-align:center;padding:3rem;background:#fff;border-radius:16px;">${escapeHtml(data.message || 'Failed to load appointments.')}</div>`;
                    return;
                }
                visitsData = data.visits;
                visitDoctors = data.doctors;
                visitServices = data.services;
                const doctor = visitDoctors.find(d => String(d.doctor_id) === document.getElementById('doctorFilter').value);
                populateServiceFilter(doctorSpecialties(doctor?.specialty).length === 1 ? doctorSpecialties(doctor.specialty)[0] : document.getElementById('serviceFilter').value);
                populateDoctorFilter();
                renderDay();
            } catch (e) {
                container.innerHTML = '<div style="text-align:center;padding:3rem;background:#fff;border-radius:16px;">Could not reach the server. Please try again.</div>';
            }
        }

        function populateServiceFilter(selected = document.getElementById('serviceFilter').value) {
            const select = document.getElementById('serviceFilter');
            const doctor = visitDoctors.find(d => String(d.doctor_id) === document.getElementById('doctorFilter').value);
            const services = doctor ? doctorSpecialties(doctor.specialty).filter(s => visitServices.includes(s))
                : visitServices;
            select.replaceChildren(new Option('All Services', 'all'), ...services.map(s => new Option(s, s)));
            select.value = services.includes(selected) ? selected : 'all';
        }

        function populateDoctorFilter() {
            const select = document.getElementById('doctorFilter');
            const current = select.value;
            const specialty = document.getElementById('serviceFilter').value;
            const doctors = visitDoctors.filter(d => specialty === 'all' || doctorSpecialties(d.specialty).includes(specialty));
            select.replaceChildren(new Option('All Doctors', 'all'), ...doctors.map(d => new Option(d.doctor_name, String(d.doctor_id))));
            select.value = doctors.some(d => String(d.doctor_id) === current) ? current : 'all';
        }

        function getFiltered() {
            const serviceFilter = document.getElementById('serviceFilter').value;
            const doctor = document.getElementById('doctorFilter').value;
            const search = document.getElementById('visitSearch').value.trim().toLowerCase();
            return visitsData.filter(v => (serviceFilter === 'all' || doctorSpecialties(v.doctor_specialty).includes(serviceFilter))
                && (doctor === 'all' || String(v.doctor_id) === doctor)
                && [v.patient_name, v.doctor_name, v.service_type, v.notes].some(value => String(value || '').toLowerCase().includes(search)));
        }

        function updateStats(filtered) {
            document.getElementById('totalAppointments').innerText = filtered.length;
            document.getElementById('totalPatients').innerText = new Set(filtered.map(v => v.patient_name)).size;
            document.getElementById('totalDoctors').innerText = new Set(filtered.map(v => v.doctor_name).filter(Boolean)).size;
        }

        function escapeHtml(text) {
            if (!text) return '';
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        function philippineDate() {
            const parts = new Intl.DateTimeFormat('en-US', { timeZone: 'Asia/Manila', year: 'numeric', month: '2-digit', day: '2-digit' }).formatToParts(new Date());
            const value = type => parts.find(part => part.type === type).value;
            return `${value('year')}-${value('month')}-${value('day')}`;
        }

        function visitAttendance(v) {
            return Number(v.visited) === 1 ? 'Visited' : (v.visit_date && String(v.visit_date).slice(0, 10) < philippineDate() ? 'Did not visit' : 'Pending');
        }

        function renderDay() {
            const filtered = getFiltered();
            updateStats(filtered);

            const container = document.getElementById('appointmentsContainer');

            if (filtered.length === 0) {
                container.innerHTML = `<div class="empty-day">
                    <span class="empty-day-icon" aria-hidden="true"><i class="fa-regular fa-calendar-xmark"></i></span>
                    <strong>No scheduled visit found for this day.</strong>
                    <span>Try another date, or adjust the search and filters.</span>
                </div>`;
                return;
            }

            container.innerHTML = `
                <div class="day-panel">
                    <table class="appointments-table">
                        <thead><tr><th>Patient</th><th>Doctor</th><th>Service</th><th>Scheduled At</th><th>Notes</th><th>Visited</th><th></th></tr></thead>
                        <tbody>
                            ${filtered.map(v => `
                                <tr>
                                    <td><strong>${escapeHtml(v.patient_name || 'Unknown patient')}</strong></td>
                                    <td>${escapeHtml(v.doctor_name || '—')}</td>
                                    <td>${escapeHtml(v.service_type || '—')}</td>
                                    <td><small style="color:#7f8c8d">${v.visit_time ? escapeHtml(v.visit_date + ' ' + v.visit_time.slice(0, 5) + ' – ' + (v.visit_end_time || '').slice(0, 5)) : formatBookedAt(v.scheduled_at)}</small></td>
                                    <td>${escapeHtml((v.notes || '').length > 40 ? v.notes.substring(0, 40) + '...' : (v.notes || '—'))}</td>
                                    <td class="visited-cell">${Number(v.visited) === 1 ? '<strong style="color:#15803d">Visited</strong><br><small>' + (v.review_pass_sent_at ? 'Review pass emailed' : 'Email not sent') + '</small>' : (visitAttendance(v) === 'Did not visit' ? '<span class="visit-no-show">Did not visit</span>' : '')}
                                    </td>
                                    <td>
                                        <div class="visit-actions">
                                            ${Number(v.visited) !== 1 || !v.review_pass_sent_at ? `<button type="button" class="btn-sm btn-edit" onclick="markVisited(${v.visit_id}, this)">${Number(v.visited) === 1 ? 'Retry email' : 'Mark visited'}</button>` : ''}
                                            <details class="visit-menu">
                                                <summary aria-label="More actions for this visit">&#8942;</summary>
                                                <div class="visit-menu-items">
                                                    <button type="button" onclick="openEditNotesModal(${v.visit_id})">Edit</button>
                                                    ${Number(v.visited) !== 1 ? `<button type="button" onclick="openVisitReschedule(${v.visit_id})">Reschedule</button><button type="button" class="visit-menu-delete" onclick="cancelAppointment(${v.visit_id})">Delete</button>` : ''}
                                                </div>
                                            </details>
                                        </div>
                                    </td>
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>
                </div>
            `;
        }

        function openRescheduleModal(id) {
            const visit = visitsData.find(v => v.visit_id === id);
            if (!visit) return;
            pendingRescheduleId = id;
            document.getElementById('err-reschedule').textContent = '';
            document.getElementById('modalPatientName').innerText = `${visit.patient_name || 'Unknown patient'} — Current: ${visit.visit_date}`;
            document.getElementById('newDate').value = visit.visit_date;
            document.getElementById('rescheduleModal').style.display = 'flex';
        }

        async function confirmReschedule() {
            if (!pendingRescheduleId) return;
            const newDate = document.getElementById('newDate').value;
            const errEl = document.getElementById('err-reschedule');
            errEl.textContent = '';

            if (!newDate) {
                errEl.textContent = 'Pick a date.';
                return;
            }

            const btn = document.getElementById('confirmRescheduleBtn');
            btn.disabled = true;
            btn.textContent = 'Saving...';

            try {
                const res = await fetch(`${VISIT_BASE}/${pendingRescheduleId}`, {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({ visit_date: newDate }),
                });
                const data = await res.json();

                if (!data.success) {
                    errEl.textContent = data.message || 'Could not reschedule this appointment.';
                    return;
                }

                closeModal();
                await loadDay(); // the visit may have moved off the currently viewed day
            } catch (e) {
                errEl.textContent = 'Could not reach the server. Please try again.';
            } finally {
                btn.disabled = false;
                btn.textContent = 'Confirm';
            }
        }

        let visitDeletePending = false;
        let visitDeleteToastTimer;

        function showVisitDeleteToast(message, type = 'success') {
            const toast = document.getElementById('visitDeleteToast');
            toast.textContent = message;
            toast.className = `toast toast-${type} show`;
            clearTimeout(visitDeleteToastTimer);
            visitDeleteToastTimer = setTimeout(() => toast.classList.remove('show'), 3000);
        }

        async function cancelAppointment(id) {
            const visit = visitsData.find(v => v.visit_id === id);
            if (!visit || visitDeletePending) return;

            visitDeletePending = true;
            try {
                const confirmed = await showVisitMessage(
                    `Remove the appointment for ${visit.patient_name || 'this patient'}? This cannot be undone.`,
                    { confirm: true, variant: 'danger', title: 'Delete appointment?', confirmText: 'Delete' },
                );
                if (!confirmed) return;

                const res = await fetch(`${VISIT_BASE}/${id}`, {
                    method: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
                });
                const data = await res.json();
                if (res.ok && data.success) {
                    showVisitDeleteToast('Appointment deleted successfully!');
                    await loadDay();
                } else {
                    showVisitDeleteToast(data.message || 'Could not delete this appointment.', 'error');
                }
            } catch (e) {
                showVisitDeleteToast('Could not reach the server. Please try again.', 'error');
            } finally {
                visitDeletePending = false;
            }
        }

        function closeModal() {
            document.getElementById('rescheduleModal').style.display = 'none';
            pendingRescheduleId = null;
        }

        function openEditNotesModal(id) {
            const visit = visitsData.find(v => v.visit_id === id);
            if (!visit) return;
            pendingEditNotesId = id;
            document.getElementById('err-edit-notes').textContent = '';
            document.getElementById('editNotesPatientName').innerText = `${visit.patient_name || 'Unknown patient'} — ${visit.visit_date}`;
            document.getElementById('editNotesText').value = visit.notes || '';
            document.getElementById('editNotesModal').style.display = 'flex';
        }

        async function confirmEditNotes() {
            if (!pendingEditNotesId) return;
            const newNotes = document.getElementById('editNotesText').value;
            const errEl = document.getElementById('err-edit-notes');
            errEl.textContent = '';

            const btn = document.getElementById('confirmEditNotesBtn');
            btn.disabled = true;
            btn.textContent = 'Saving...';

            try {
                const res = await fetch(`${VISIT_BASE}/${pendingEditNotesId}`, {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({ notes: newNotes }),
                });
                const data = await res.json();

                if (!data.success) {
                    errEl.textContent = data.message || 'Could not save these notes.';
                    return;
                }

                closeEditNotesModal();
                await loadDay();
            } catch (e) {
                errEl.textContent = 'Could not reach the server. Please try again.';
            } finally {
                btn.disabled = false;
                btn.textContent = 'Save';
            }
        }

        function closeEditNotesModal() {
            document.getElementById('editNotesModal').style.display = 'none';
            pendingEditNotesId = null;
        }

        function handleLogout() {
            if (confirm('Are you sure you want to logout?')) {
                alert('Logging out... Redirecting to login page.');
            }
        }

        /* ── Download dropdown ── */
        function toggleDownloadMenu() {
            document.getElementById('downloadDropdown').classList.toggle('open');
        }

function showVisitMessage(message, { confirm = false, variant = 'primary', title = 'Mark visit as completed?', confirmText = 'Confirm' } = {}) {
        let overlay = document.getElementById('visitMessageOverlay');
        if (!overlay) {
            overlay = document.createElement('div');
            overlay.id = 'visitMessageOverlay';
            overlay.className = 'visit-message-overlay';
            overlay.hidden = true;
            overlay.innerHTML = '<section class="visit-message-dialog" role="dialog" aria-modal="true" aria-labelledby="visitMessageTitle" aria-describedby="visitMessageText"><div class="visit-message-icon" aria-hidden="true"></div><h3 id="visitMessageTitle"></h3><p id="visitMessageText"></p><div class="visit-message-actions"><button type="button" class="visit-message-cancel">Cancel</button><button type="button" class="visit-message-ok">Confirm</button></div></section>';
            document.body.appendChild(overlay);
        }
        const cancel = overlay.querySelector('.visit-message-cancel');
        const ok = overlay.querySelector('.visit-message-ok');
        const priorFocus = document.activeElement;
        const priorOverflow = document.body.style.overflow;
        overlay.dataset.variant = variant;
        const icon = overlay.querySelector('.visit-message-icon');
        icon.style.display = confirm ? 'none' : '';
        if (variant === 'danger') {
            icon.innerHTML = '<i class="fa-solid fa-trash"></i>';
        } else {
            icon.textContent = variant === 'success' ? '✓' : '!';
        }
        overlay.querySelector('#visitMessageTitle').textContent = title;
        overlay.querySelector('#visitMessageText').textContent = message;
        cancel.hidden = !confirm;
        ok.textContent = confirm ? confirmText : 'OK';
        overlay.hidden = false;
        document.body.style.overflow = 'hidden';
        (confirm ? cancel : ok).focus();
        return new Promise(resolve => {
            function close(answer) {
                overlay.hidden = true;
                document.body.style.overflow = priorOverflow;
                cancel.removeEventListener('click', onCancel);
                ok.removeEventListener('click', onOk);
                overlay.removeEventListener('click', onBackdrop);
                document.removeEventListener('keydown', onKey);
                if (priorFocus?.isConnected) priorFocus.focus();
                resolve(answer);
            }
            function onCancel() { close(false); }
            function onOk() { close(true); }
            function onBackdrop(event) { if (event.target === overlay) close(false); }
            function onKey(event) {
                if (event.key === 'Escape') { event.preventDefault(); close(false); }
                if (event.key === 'Tab') {
                    event.preventDefault();
                    if (!confirm) ok.focus();
                    else (document.activeElement === cancel ? ok : cancel).focus();
                }
            }
            cancel.addEventListener('click', onCancel);
            ok.addEventListener('click', onOk);
            overlay.addEventListener('click', onBackdrop);
            document.addEventListener('keydown', onKey);
        });
    }
        async function markVisited(id, button) {
            const visit = visitsData.find(v => v.visit_id === id);
            if (!visit || button.disabled) return;
            button.disabled = true;
            try {
                if (!await showVisitMessage(Number(visit.visited) === 1 ? 'Retry sending this patient\'s existing review pass?' : 'Confirm this patient attended the visit? A review pass will be emailed to them.', { confirm: true, title: Number(visit.visited) === 1 ? 'Retry review pass email?' : 'Mark visit as completed?' })) return;
                const response = await fetch(`${VISIT_BASE}/${id}/visited`, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                });
                const data = await response.json();
                await showVisitMessage(data.message || Object.values(data.errors || {}).flat()[0] || 'Unable to update this visit.', {
                    title: data.success ? (data.email_sent ? 'Visit completed' : 'Email needs attention') : 'Unable to update visit',
                    variant: data.success ? (data.email_sent ? 'success' : 'warning') : 'error',
                });
                if (data.success) {
                    document.dispatchEvent(new CustomEvent('visit-completed', { detail: { id } }));
                    await loadDay();
                }
            } catch (error) {
                await showVisitMessage('Could not reach the server. Please refresh to check the visit status before retrying.', { title: 'Connection problem', variant: 'error' });
            } finally { button.disabled = false; }
        }

        function getExportRows() {
            return getFiltered().map(v => ({
                Patient: v.patient_name || 'Unknown patient',
                Doctor: v.doctor_name || '—',
                Service: v.service_type || '—',
                'Scheduled At': formatBookedAt(v.scheduled_at),
                Notes: v.notes || '',
                Visited: visitAttendance(v),
            }));
        }

        function downloadBlob(blob, filename) {
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = filename;
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            URL.revokeObjectURL(url);
        }

        function exportCSV() {
            const rows = getExportRows();
            if (rows.length === 0) { alert('No appointments to export for this day.'); return; }
            const headers = Object.keys(rows[0]);
            const csvLines = [
                headers.join(','),
                ...rows.map(r => headers.map(h => `"${String(r[h]).replace(/"/g, '""')}"`).join(','))
            ];
            const blob = new Blob(["\ufeff" + csvLines.join('\n')], { type: 'text/csv;charset=utf-8;' });
            downloadBlob(blob, `appointments_${currentDate}.csv`);
            toggleDownloadMenu();
        }

        function exportExcel() {
            const rows = getExportRows();
            if (rows.length === 0) { alert('No appointments to export for this day.'); return; }
            const ws = XLSX.utils.json_to_sheet(rows);
            ws['!cols'] = [{ wch: 22 }, { wch: 20 }, { wch: 18 }, { wch: 20 }, { wch: 40 }];
            const wb = XLSX.utils.book_new();
            XLSX.utils.book_append_sheet(wb, ws, 'Appointments');
            XLSX.writeFile(wb, `appointments_${currentDate}.xlsx`);
            toggleDownloadMenu();
        }

        function exportPDF() {
            const rows = getExportRows();
            if (rows.length === 0) { alert('No appointments to export for this day.'); return; }
            const { jsPDF } = window.jspdf;
            const doc = new jsPDF();
            doc.setFontSize(14);
            doc.text(`Scheduled Visits - ${formatDayLabel(currentDate)}`, 14, 15);
            doc.autoTable({
                startY: 22,
                head: [['Patient', 'Doctor', 'Service', 'Scheduled At', 'Notes', 'Visited']],
                body: rows.map(r => [r.Patient, r.Doctor, r.Service, r['Scheduled At'], r.Notes, r.Visited]),
                styles: { fontSize: 9, cellPadding: 3 },
                headStyles: { fillColor: [14, 98, 170] },
                columnStyles: { 4: { cellWidth: 60 } },
            });
            doc.save(`appointments_${currentDate}.pdf`);
            toggleDownloadMenu();
        }

        document.getElementById('downloadBtn').addEventListener('click', (e) => {
            e.stopPropagation();
            toggleDownloadMenu();
        });
        document.addEventListener('click', (e) => {
            const dropdown = document.getElementById('downloadDropdown');
            if (dropdown.classList.contains('open') && !dropdown.contains(e.target)) {
                dropdown.classList.remove('open');
            }
        });

        document.getElementById('serviceFilter').addEventListener('change', () => {
            const specialty = document.getElementById('serviceFilter').value;
            const doctorSelect = document.getElementById('doctorFilter');
            const doctor = visitDoctors.find(d => String(d.doctor_id) === doctorSelect.value);
            if (doctor && (specialty === 'all' || !doctorSpecialties(doctor.specialty).includes(specialty))) doctorSelect.value = 'all';
            populateDoctorFilter();
            populateServiceFilter(specialty);
            renderDay();
        });
        document.getElementById('doctorFilter').addEventListener('change', () => {
            const doctor = visitDoctors.find(d => String(d.doctor_id) === document.getElementById('doctorFilter').value);
            populateServiceFilter(doctorSpecialties(doctor?.specialty).length === 1 ? doctorSpecialties(doctor.specialty)[0] : document.getElementById('serviceFilter').value);
            populateDoctorFilter();
            renderDay();
        });
        document.getElementById('visitSearch').addEventListener('input', () => renderDay());
        let attendanceDate = philippineDate();
        setInterval(() => {
            const date = philippineDate();
            if (date !== attendanceDate) {
                attendanceDate = date;
                renderDay();
            }
        }, 60000);
        document.getElementById('prevDayBtn').addEventListener('click', () => goToDayWithVisits(-1));
        document.getElementById('nextDayBtn').addEventListener('click', () => goToDayWithVisits(1));
        document.getElementById('todayBtn').addEventListener('click', () => { currentDate = todayStr(); loadDay(); });
        document.getElementById('dayPicker').addEventListener('change', (e) => {
            if (e.target.value) { currentDate = e.target.value; loadDay(); }
        });

        window.onclick = function(event) {
            const rescheduleModal = document.getElementById('rescheduleModal');
            const editNotesModal = document.getElementById('editNotesModal');
            if (event.target === rescheduleModal) closeModal();
            if (event.target === editNotesModal) closeEditNotesModal();
        }

        loadDay();
    </script>
@include('partials.visit-reschedule', ['rescheduleBase' => '/admin_acc/appointments'])
@include('partials.visit-actions')
@include('partials.visit-calendar', ['calendarInput' => 'dayPicker'])
</body>
</html>
