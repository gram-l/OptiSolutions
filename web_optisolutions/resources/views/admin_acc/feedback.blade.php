<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.8.2/jspdf.plugin.autotable.min.js"></script>
    <title>OptiSolutions - Feedback & Sentiment Analysis</title>
    @vite(['resources/css/admin_css/feedback.css', 'resources/css/admin_css/sidebar.css', 'resources/css/admin_css/header.css'])

    <style>
        [data-feedback-panel][hidden], #feedbackFilters[hidden] { display: none !important; }
        #feedbackDoctorFilter, #feedbackServiceFilter { max-width: min(100%, 15rem); min-width: 0; }

        .reported-reason-item { margin-bottom: .6rem; }
        .reported-reasons-toggle {
            display: block; padding: 0; border: 0; background: none;
            color: var(--primary-main, #0e62aa); font-family: inherit;
            font-size: .85rem; font-weight: 600; cursor: pointer;
        }
        .reported-reasons-toggle:focus-visible { outline: 2px solid #0e62aa; outline-offset: 3px; }
        /* ── Date filter inputs ── */
        .date-filter {
            border: 1px solid #d7dce3;
            border-radius: 8px;
            padding: 0.5rem 0.75rem;
            font-size: 0.85rem;
            font-family: inherit;
            color: var(--text-dark);
        }
        .date-filter-sep {
            font-size: 0.8rem;
            color: #7f8c8d;
        }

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

        /* ── Pagination ── */
        .pagination-wrap {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 0.75rem;
            padding: 0.9rem;
            border-top: 1px solid var(--light-gray);
        }
        .pagination-wrap .page-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 32px;
            height: 32px;
            padding: 0 0.5rem;
            border: 1px solid #d7dce3;
            border-radius: 6px;
            background: var(--white);
            color: var(--text-dark);
            font-size: 0.82rem;
            font-family: inherit;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.15s ease, color 0.15s ease, border-color 0.15s ease;
        }
        .pagination-wrap .page-btn:hover:not(:disabled) {
            background: var(--primary-main);
            border-color: var(--primary-main);
            color: var(--white);
        }
        .pagination-wrap .page-btn:disabled {
            opacity: 0.4;
            cursor: not-allowed;
        }
        .pagination-wrap .page-info {
            font-size: 0.82rem;
            color: #7f8c8d;
        }

        /* ── Section header (title + per-table download button) ── */
        .section-title {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 1rem;
        }
        .section-title .download-btn {
            padding: 0.4rem 0.9rem;
            font-size: 0.8rem;
        }
    </style>
</head>
<body>
    @include('admin_acc.header')

    <div class="container">
        @include('admin_acc.sidebar')
        <div style="flex: 1; min-width: 0;">
            <div class="page-header">
                <h2>
                    Feedback & Sentiment Analysis
                </h2>
                <p>Review patient feedback, analyze sentiment, and identify recurring issues</p>
                <div class="page-header-actions">
                    <a class="action-btn" href="{{ route('admin_acc.feedback.doctors') }}"
                       title="Compare doctor ratings and recurring complaints">
                        <i class="fa-solid fa-scale-balanced" aria-hidden="true"></i>
                        Compare doctors
                    </a>
                </div>
            </div>

            <div class="admin-tabs" id="feedbackTabs" role="tablist" aria-label="Feedback sections">
                <button type="button" role="tab" id="overviewTab" aria-controls="overviewPanel" aria-selected="true">Overview</button>
                <button type="button" role="tab" id="patientFeedbackTab" aria-controls="patientFeedbackPanel" aria-selected="false" tabindex="-1">Patient feedback</button>
                <button type="button" role="tab" id="complaintsTab" aria-controls="complaintsPanel" aria-selected="false" tabindex="-1">Complaints</button>
            </div>

            <div class="filter-bar" id="feedbackFilters">
                <div class="filter-group">
                    <input type="text" class="search-box" id="searchInput" placeholder="Search comment, doctor or service...">
                    <select class="filter-select" id="sentimentFilter">
                        <option value="all">All Sentiments</option>
                        <option value="positive">Positive <i class="fa-regular fa-face-smile-beam"></i></option>
                        <option value="neutral">Neutral <i class="fa-regular fa-face-meh"></i></option>
                        <option value="negative">Negative <i class="fa-regular fa-face-frown"></i></option>
                    </select>
                    <select class="filter-select" id="feedbackDoctorFilter" aria-label="Filter feedback by doctor">
                        <option value="">All Doctors</option>
                    </select>
                    <select class="filter-select" id="feedbackServiceFilter" aria-label="Filter feedback by service">
                        <option value="">All Services</option>
                    </select>
                    <div class="date-range">
                        <input type="date" class="date-filter" id="dateFromFilter" title="From date">
                        <span class="date-filter-sep">to</span>
                        <input type="date" class="date-filter" id="dateToFilter" title="To date">
                    </div>
                </div>
            </div>

            <section id="overviewPanel" role="tabpanel" aria-labelledby="overviewTab" data-feedback-panel tabindex="0">
                <!-- Overview: sentiment distribution and recurring patterns -->
                <div class="overview-grid">
                    <div class="analytics-card card-sentiment">
                        <div class="analytics-title"><i class="fa-solid fa-chart-pie"></i> Sentiment Distribution</div>
                        <div class="sentiment-summary" id="sentimentSummary"></div>
                        <div class="sentiment-split" id="sentimentSplit" role="img" aria-label="Sentiment share"></div>
                        <div class="sentiment-rating">
                            <div class="rating-stars" id="avgRating" aria-hidden="true"></div>
                            <div class="sentiment-rating-text">Average rating <strong><span id="avgRatingValue">0</span>/5</strong></div>
                        </div>
                    </div>
                    <div class="pattern-card card-pattern">
                        <div class="analytics-title" id="negativePatternsTitle"><i class="fa-solid fa-arrow-trend-down" aria-hidden="true"></i> Recurring Negative Patterns</div>
                        <div id="negativePatterns" role="region" aria-labelledby="negativePatternsTitle" tabindex="0"></div>
                        <p class="visit-ratings-note" id="filteredPatternsNote" hidden>Doctor and service filters use visit-linked feedback. Standalone complaints are available in the Complaints tab.</p>
                    </div>
                </div>

                <div class="visit-ratings-grid">
                    <div class="analytics-card">
                        <div class="analytics-title">
                            <span class="analytics-title-text"><i class="fa-solid fa-user-doctor" aria-hidden="true"></i> Doctor Star Ratings</span>
                            <a class="card-link" href="{{ route('admin_acc.feedback.doctors') }}">Full comparison <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
                        </div>
                        <div id="doctorRatings"></div>
                    </div>
                    <div class="analytics-card">
                        <div class="analytics-title"><i class="fa-solid fa-stethoscope"></i> Service Overall Ratings</div>
                        <div id="serviceRatings"></div>
                    </div>
                </div>
                <p class="visit-ratings-note">Doctor and service averages use reviews linked to completed visits and follow the selected filters. A visit's overall rating contributes to both averages.</p>
            </section>

            <section class="feedback-section" id="patientFeedbackPanel" role="tabpanel" aria-labelledby="patientFeedbackTab" data-feedback-panel tabindex="0" hidden>
                <div class="section-title">
                    <span>All Patient Feedback</span>
                    <div class="download-dropdown" id="downloadDropdownFeedback">
                        <button type="button" class="download-btn" id="downloadBtnFeedback">
                            <i class="fa-solid fa-download"></i> Download <i class="fa-solid fa-chevron-down chevron"></i>
                        </button>
                        <div class="download-menu">
                            <button type="button" onclick="exportPDF('feedback')"><i class="fa-regular fa-file-pdf"></i> PDF</button>
                            <button type="button" onclick="exportCSV('feedback')"><i class="fa-regular fa-file-lines"></i> CSV</button>
                            <button type="button" onclick="exportExcel('feedback')"><i class="fa-regular fa-file-excel"></i> Excel</button>
                        </div>
                    </div>
                </div>
                <table class="feedback-table" id="feedbackTable">
                    <thead>
                        <tr>
                            <th>Rating</th>
                            <th>Comment</th>
                            <th>Doctor</th>
                            <th>Service</th>
                            <th>Sentiment</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody id="feedbackTableBody"></tbody>
                </table>
                <div class="pagination-wrap" id="feedbackPaginationWrap">
                    <button type="button" class="page-btn" id="feedbackPrevBtn" onclick="changePage('feedback', -1)"><i class="fa-solid fa-chevron-left"></i></button>
                    <span class="page-info" id="feedbackPageInfo"></span>
                    <button type="button" class="page-btn" id="feedbackNextBtn" onclick="changePage('feedback', 1)"><i class="fa-solid fa-chevron-right"></i></button>
                </div>
            </section>

            <section class="feedback-section" id="complaintsPanel" role="tabpanel" aria-labelledby="complaintsTab" data-feedback-panel tabindex="0" hidden>
                <div class="section-title">
                    <span>Complaint List</span>
                    <div class="download-dropdown" id="downloadDropdownComplaint">
                        <button type="button" class="download-btn" id="downloadBtnComplaint">
                            <i class="fa-solid fa-download"></i> Download <i class="fa-solid fa-chevron-down chevron"></i>
                        </button>
                        <div class="download-menu">
                            <button type="button" onclick="exportPDF('complaint')"><i class="fa-regular fa-file-pdf"></i> PDF</button>
                            <button type="button" onclick="exportCSV('complaint')"><i class="fa-regular fa-file-lines"></i> CSV</button>
                            <button type="button" onclick="exportExcel('complaint')"><i class="fa-regular fa-file-excel"></i> Excel</button>
                        </div>
                    </div>
                </div>
                <table class="feedback-table" id="complaintTable">
                    <thead>
                        <tr>
                            <th>Complaint</th>
                            <th>Concern</th>
                            <th>Reported reason</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody id="complaintTableBody"></tbody>
                </table>
                <div class="pagination-wrap" id="complaintPaginationWrap">
                    <button type="button" class="page-btn" id="complaintPrevBtn" onclick="changePage('complaint', -1)"><i class="fa-solid fa-chevron-left"></i></button>
                    <span class="page-info" id="complaintPageInfo"></span>
                    <button type="button" class="page-btn" id="complaintNextBtn" onclick="changePage('complaint', 1)"><i class="fa-solid fa-chevron-right"></i></button>
                </div>
            </section>
        </div>
    </div>

    <script>
        // Sorts an array of records newest-first by the given date field.
        // Handles "YYYY-MM-DD HH:mm:ss" style strings (from Laravel) and missing/invalid dates.
        function sortByDateDesc(arr, field) {
            return (arr || []).slice().sort((a, b) => {
                const parse = (v) => {
                    if (!v) return 0;
                    const d = new Date(String(v).replace(' ', 'T'));
                    return isNaN(d) ? 0 : d.getTime();
                };
                return parse(b[field]) - parse(a[field]);
            });
        }

        const feedbackData = sortByDateDesc(@json($feedbackData), 'date');
        const complaintData = sortByDateDesc(@json($complaintData), 'created_at');
        const doctorFilter = document.getElementById('feedbackDoctorFilter');
        const serviceFilter = document.getElementById('feedbackServiceFilter');
        const serviceKey = value => (value || '').trim().toLowerCase();

        function populateReviewFilter(select, keyFor, labelFor) {
            const options = new Map();
            for (const review of feedbackData) {
                const key = keyFor(review);
                const label = (labelFor(review) || '').trim();
                if (key && label && !options.has(key)) options.set(key, label);
            }
            for (const [key, label] of [...options].sort((a, b) => a[1].localeCompare(b[1]))) {
                select.add(new Option(label, key));
            }
        }

        populateReviewFilter(doctorFilter, review => String(review.doctor_id ?? ''), review => review.doctor);
        populateReviewFilter(serviceFilter, review => serviceKey(review.service), review => review.service);

        const ROWS_PER_PAGE = 10;
        let feedbackCurrentPage = 1;
        let complaintCurrentPage = 1;

        function changePage(section, delta) {
            if (section === 'feedback') {
                feedbackCurrentPage += delta;
                renderFeedbackTable(getFilteredData());
            } else {
                complaintCurrentPage += delta;
                renderComplaintTable(complaintData);
            }
        }

        function renderStars(rating) {
            let stars = '';
            for (let i = 1; i <= 5; i++) {
                stars += i <= rating ? '<span class="star-filled">★</span>' : '<span class="star-empty">☆</span>';
            }
            return stars;
        }

        function groupVisitRatings(data, key, label) {
            const groups = new Map();
            data.forEach(entry => {
                const rating = Number(entry.rating);
                const name = String(entry[label] || '').trim();
                if (!entry[key] || !name || !Number.isInteger(rating) || rating < 1 || rating > 5) return;
                const id = key === 'service' ? serviceKey(name) : String(entry[key]);
                const group = groups.get(id) || { name, total: 0, count: 0, sentiments: { positive: 0, neutral: 0, negative: 0, pending: 0, no_comment: 0 } };
                group.total += rating;
                group.count++;
                const sentiment = Object.hasOwn(group.sentiments, entry.sentiment) ? entry.sentiment : 'pending';
                group.sentiments[sentiment]++;
                groups.set(id, group);
            });
            return [...groups.values()].map(group => ({ ...group, average: group.total / group.count }))
                .sort((a, b) => b.average - a.average || b.count - a.count || a.name.localeCompare(b.name));
        }

        function renderVisitSentiments(group) {
            const labels = { positive: 'Positive', neutral: 'Neutral', negative: 'Negative', pending: 'Pending', no_comment: 'No comment' };
            const segments = Object.entries(group.sentiments).filter(([, count]) => count > 0);
            const description = segments.map(([category, count]) => `${labels[category]}: ${count} (${(count / group.count * 100).toFixed(1)}%)`).join(', ');
            return `<div class="visit-sentiments">
                <div class="visit-sentiment-bar" role="img" aria-label="${escapeHtml(description)}">${segments.map(([category, count]) =>
                    `<span class="visit-sentiment-${category}" style="width:${count / group.count * 100}%" title="${labels[category]}: ${count}"></span>`).join('')}</div>
                <div class="visit-sentiment-legend">${Object.entries(labels).filter(([category]) => ['positive', 'neutral', 'negative'].includes(category) || group.sentiments[category] > 0).map(([category, label]) =>
                    `<span><i class="visit-sentiment-${category}" aria-hidden="true"></i>${label} <strong>${group.sentiments[category]}</strong></span>`).join('')}</div>
            </div>`;
        }

        function renderVisitRatings(data, elementId, key, label) {
            const groups = groupVisitRatings(data, key, label);
            document.getElementById(elementId).innerHTML = groups.length ? groups.map(group => `
                <div class="visit-rating-row">
                    <div class="visit-rating-name">${escapeHtml(group.name)}</div>
                    <div class="visit-rating-score"><span class="star-filled" aria-hidden="true">★</span> ${group.average.toFixed(1)}<span>/5</span></div>
                    <div class="visit-rating-count">${group.count} ${group.count === 1 ? 'review' : 'reviews'}</div>
                    ${renderVisitSentiments(group)}
                </div>
            `).join('') : '<p class="visit-ratings-empty">No linked visit reviews for the selected filters.</p>';
        }

        function renderAnalytics(filteredData) {
            renderVisitRatings(filteredData, 'doctorRatings', 'doctor_id', 'doctor');
            renderVisitRatings(filteredData, 'serviceRatings', 'service', 'service');
            const total = filteredData.length;
            const positive = filteredData.filter(f => f.sentiment === 'positive').length;
            const neutral = filteredData.filter(f => f.sentiment === 'neutral').length;
            const negative = filteredData.filter(f => f.sentiment === 'negative').length;
            const avgRating = total ? (filteredData.reduce((sum, f) => sum + f.rating, 0) / total).toFixed(1) : 0;

            const share = count => total ? Math.round(count / total * 100) : 0;
            const tiles = [
                ['positive', 'Positive', 'fa-regular fa-face-smile', positive],
                ['neutral', 'Neutral', 'fa-regular fa-face-meh', neutral],
                ['negative', 'Negative', 'fa-regular fa-face-frown', negative]
            ];
            document.getElementById('sentimentSummary').innerHTML = tiles.map(([key, label, icon, count]) => `
                <div class="sentiment-item is-${key}">
                    <span class="sentiment-icon" aria-hidden="true"><i class="${icon}"></i></span>
                    <div class="sentiment-count">${count}</div>
                    <div class="sentiment-label">${label} <span class="sentiment-share">${share(count)}%</span></div>
                </div>`).join('');

            const split = document.getElementById('sentimentSplit');
            split.innerHTML = total ? tiles.filter(t => t[3] > 0).map(([key, label, , count]) =>
                `<span class="split-${key}" style="width:${count / total * 100}%" title="${label}: ${count}"></span>`).join('') : '';
            split.setAttribute('aria-label', tiles.map(([, label, , count]) => `${label}: ${count} (${share(count)}%)`).join(', '));

            document.getElementById('avgRatingValue').innerText = avgRating;
            document.getElementById('avgRating').innerHTML = renderStars(Math.round(Number(avgRating)));

            // Use the shared diagnosis categories, including complaints.
            const search = document.getElementById('searchInput').value.trim().toLowerCase();
            const from = document.getElementById('dateFromFilter').value;
            const to = document.getElementById('dateToFilter').value;
            const visitFilterActive = Boolean(doctorFilter.value || serviceFilter.value);
            document.getElementById('filteredPatternsNote').hidden = !visitFilterActive;
            const complaints = visitFilterActive ? [] : complaintData.filter(c => {
                const date = toDateOnly(c.created_at);
                return (c.complaint_text || '').toLowerCase().includes(search)
                    && (!from || (date && date >= from)) && (!to || (date && date <= to));
            });
            const entries = [...filteredData.filter(f => f.sentiment === 'negative' && (f.comment || '').trim()),
                ...complaints.filter(c => (c.complaint_text || '').trim())];
            const totals = {};
            entries.forEach(entry => {
                const categories = [...new Set(entry.issue_categories || [])];
                if (!categories.length) categories.push(entry.issues_analyzed ? 'other' : 'unclassified');
                categories.forEach(category => totals[category] = (totals[category] || 0) + 1);
            });
            const counts = Object.entries(totals).map(([category, count]) => ({ message: categoryLabel(category), count }))
                .sort((a, b) => b.count - a.count || a.message.localeCompare(b.message));

            document.getElementById('negativePatterns').innerHTML = counts.length ? counts.map(p => {
                const percent = entries.length ? ((p.count / entries.length) * 100).toFixed(0) : 0;
                return `
                    <div class="pattern-item">
                        <div class="pattern-name">${escapeHtml(p.message)}</div>
                        <div class="pattern-stats">
                            <span class="negative-count">${p.count} ${p.count === 1 ? 'mention' : 'mentions'}</span>
                            <div class="progress-bar"><div class="progress-fill fill-negative" style="width: ${percent}%"></div></div>
                            <span class="pattern-percent">${percent}%</span>
                        </div>
                    </div>
                `;
            }).join('') + `<p class="pattern-note">Based on ${visitFilterActive ? 'negative visit feedback' : 'negative feedback and complaints'}. One entry can mention multiple categories; percentages may total more than 100%. Unclassified entries need the analysis service.</p>`
                : `<div class="empty-state is-compact">No ${visitFilterActive ? 'negative visit feedback' : 'negative feedback or complaints'} for selected filters</div>`;
        }

        function renderFeedbackTable(filteredData) {
            const tbody = document.getElementById('feedbackTableBody');
            const paginationWrap = document.getElementById('feedbackPaginationWrap');
            const pageInfo = document.getElementById('feedbackPageInfo');
            const prevBtn = document.getElementById('feedbackPrevBtn');
            const nextBtn = document.getElementById('feedbackNextBtn');

            if (filteredData.length === 0) {
                tbody.innerHTML = '<tr><td colspan="6" class="empty-state">No feedback entries found</td></tr>';
                paginationWrap.style.display = 'none';
                return;
            }

            const totalPages = Math.max(1, Math.ceil(filteredData.length / ROWS_PER_PAGE));
            if (feedbackCurrentPage > totalPages) feedbackCurrentPage = totalPages;
            if (feedbackCurrentPage < 1) feedbackCurrentPage = 1;

            const startIdx = (feedbackCurrentPage - 1) * ROWS_PER_PAGE;
            const rowsToShow = filteredData.slice(startIdx, startIdx + ROWS_PER_PAGE);

            tbody.innerHTML = rowsToShow.map(f => `
                <tr>
                    <td data-label="Rating"><span class="rating-stars">${renderStars(f.rating)}</span></td>
                    <td data-label="Comment" class="feedback-comment">${f.comment ? escapeHtml(f.comment) : '<span class="muted-text">No comment</span>'}</td>
                    <td data-label="Doctor">${linkedCell(f.doctor, 'doctor-name')}</td>
                    <td data-label="Service">${linkedCell(f.service, 'service-name')}</td>
                    <td data-label="Sentiment">${sentimentTag(f.sentiment)}</td>
                    <td data-label="Date" class="feedback-date">${formatDate(f.date)}</td>
                </tr>
            `).join('');

            paginationWrap.style.display = totalPages > 1 ? 'flex' : 'none';
            pageInfo.textContent = `Page ${feedbackCurrentPage} of ${totalPages}`;
            prevBtn.disabled = feedbackCurrentPage <= 1;
            nextBtn.disabled = feedbackCurrentPage >= totalPages;
        }

        function renderComplaintTable(data) {
            const tbody = document.getElementById('complaintTableBody');
            const paginationWrap = document.getElementById('complaintPaginationWrap');
            const pageInfo = document.getElementById('complaintPageInfo');
            const prevBtn = document.getElementById('complaintPrevBtn');
            const nextBtn = document.getElementById('complaintNextBtn');

            if (!data || data.length === 0) {
                tbody.innerHTML = '<tr><td colspan="4" class="empty-state">No complaints found</td></tr>';
                paginationWrap.style.display = 'none';
                return;
            }

            const totalPages = Math.max(1, Math.ceil(data.length / ROWS_PER_PAGE));
            if (complaintCurrentPage > totalPages) complaintCurrentPage = totalPages;
            if (complaintCurrentPage < 1) complaintCurrentPage = 1;

            const startIdx = (complaintCurrentPage - 1) * ROWS_PER_PAGE;
            const rowsToShow = data.slice(startIdx, startIdx + ROWS_PER_PAGE);

            tbody.innerHTML = rowsToShow.map(c => `
                <tr>
                    <td data-label="Complaint" class="feedback-comment">${escapeHtml(c.complaint_text)}</td>
                    <td data-label="Concern">${concernChip(c.category)}</td>
                    <td data-label="Reported reason">${renderComplaintEvidence(c)}</td>
                    <td data-label="Date" class="feedback-date">${formatDate(c.created_at)}</td>
                </tr>
            `).join('');

            paginationWrap.style.display = totalPages > 1 ? 'flex' : 'none';
            pageInfo.textContent = `Page ${complaintCurrentPage} of ${totalPages}`;
            prevBtn.disabled = complaintCurrentPage <= 1;
            nextBtn.disabled = complaintCurrentPage >= totalPages;
        }

        function complaintFindings(c) {
            if (!c.issues_analyzed) return [{ category: 'unclassified', reported_reason: 'Analysis unavailable', evidence: '' }];
            if (c.issue_findings?.length) return c.issue_findings.map(finding => {
                const reason = (finding.reported_reason || '').replace(/;\s*underlying reason unspecified$/i, '');
                return {
                    ...finding,
                    reported_reason: !reason || /^unspecified\b/i.test(reason) ? 'No additional detail provided' : reason,
                };
            });
            const category = c.category || 'other';
            return [{ category, reported_reason: category === 'other' ? 'No specific issue described' : 'No additional detail provided', evidence: '' }];
        }

        function renderComplaintEvidence(c) {
            const findings = complaintFindings(c);
            const renderReason = f => `<div class="reported-reason-item">
                <strong>${escapeHtml(categoryLabel(f.category))}</strong><br>
                ${escapeHtml(f.reported_reason)}
            </div>`;
            if (findings.length < 2) return findings.map(renderReason).join('');
            const moreId = `complaint-reasons-${Number(c.complaint_id)}`;
            return `${renderReason(findings[0])}
                <div id="${moreId}" hidden>${findings.slice(1).map(renderReason).join('')}</div>
                <button type="button" class="reported-reasons-toggle" aria-expanded="false"
                    aria-controls="${moreId}" data-remaining="${findings.length - 1}"
                    onclick="toggleComplaintReasons(this)">+ ${findings.length - 1} more</button>`;
        }

        function toggleComplaintReasons(button) {
            const expanded = button.getAttribute('aria-expanded') !== 'true';
            button.previousElementSibling.hidden = !expanded;
            button.setAttribute('aria-expanded', String(expanded));
            button.textContent = expanded ? 'Show less' : `+ ${button.dataset.remaining} more`;
        }

        function linkedCell(value, cls) {
            return value ? `<span class="${cls}">${escapeHtml(value)}</span>` : '<span class="not-linked">Not linked</span>';
        }

        function concernChip(category) {
            const muted = !category || ['unclassified', 'other'].includes(String(category).toLowerCase());
            return `<span class="concern-chip${muted ? ' is-muted' : ''}">${escapeHtml(categoryLabel(category))}</span>`;
        }

        function categoryLabel(category) {
            if (category === 'other') return 'Needs clarification';
            const text = String(category || 'Uncategorized').trim().replace(/_/g, ' ');
            return text.replace(/\b\w/g, letter => letter.toUpperCase());
        }

        function sentimentTag(sentiment) {
            if (sentiment === 'no_comment') {
                return '<span class="sentiment-tag sentiment-none">—</span>';
            }
            const map = {
                positive: '<i class="fa-regular fa-face-smile" aria-hidden="true"></i> Positive',
                neutral: '<i class="fa-regular fa-face-meh" aria-hidden="true"></i> Neutral',
                negative: '<i class="fa-regular fa-face-frown" aria-hidden="true"></i> Negative',
                pending: '<i class="fa-regular fa-clock" aria-hidden="true"></i> Pending'
            };
            return `<span class="sentiment-tag sentiment-${sentiment}">${map[sentiment] || sentiment}</span>`;
        }

        function escapeHtml(text) {
            if (!text) return '';
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        function formatDate(dateStr) {
            if (!dateStr) return '—';
            const date = new Date(dateStr.replace(' ', 'T'));
            if (isNaN(date)) return dateStr;
            return date.toLocaleString('en-US', { month: 'short', day: 'numeric', year: 'numeric', hour: 'numeric', minute: '2-digit' });
        }

        // Returns just the YYYY-MM-DD part of a feedback date, for range comparisons
        function toDateOnly(dateStr) {
            if (!dateStr) return null;
            const date = new Date(dateStr.replace(' ', 'T'));
            if (isNaN(date)) return null;
            return date.toISOString().slice(0, 10);
        }

        function getFilteredData() {
            const searchTerm = document.getElementById('searchInput').value.toLowerCase();
            const sentimentFilter = document.getElementById('sentimentFilter').value;
            const selectedDoctor = doctorFilter.value;
            const selectedService = serviceFilter.value;
            const dateFrom = document.getElementById('dateFromFilter').value;
            const dateTo = document.getElementById('dateToFilter').value;

            return feedbackData.filter(f => {
                const matchesSearch = [f.comment, f.doctor, f.service].some(value => (value || '').toLowerCase().includes(searchTerm));
                const matchesSentiment = sentimentFilter === 'all' || f.sentiment === sentimentFilter;
                const matchesDoctor = !selectedDoctor || String(f.doctor_id ?? '') === selectedDoctor;
                const matchesService = !selectedService || serviceKey(f.service) === selectedService;

                const entryDate = toDateOnly(f.date);
                const matchesFrom = !dateFrom || (entryDate && entryDate >= dateFrom);
                const matchesTo = !dateTo || (entryDate && entryDate <= dateTo);

                return matchesSearch && matchesSentiment && matchesDoctor && matchesService && matchesFrom && matchesTo;
            });
        }

        function refreshAll() {
            const filtered = getFilteredData();
            feedbackCurrentPage = 1;
            renderAnalytics(filtered);
            renderFeedbackTable(filtered);
            renderComplaintTable(complaintData);
        }

        document.getElementById('searchInput').addEventListener('input', refreshAll);
        document.getElementById('sentimentFilter').addEventListener('change', refreshAll);
        doctorFilter.addEventListener('change', refreshAll);
        serviceFilter.addEventListener('change', refreshAll);
        document.getElementById('dateFromFilter').addEventListener('change', refreshAll);
        document.getElementById('dateToFilter').addEventListener('change', refreshAll);

        /* ── Download dropdown ── */
        function toggleDownloadMenu(section) {
            document.getElementById(`downloadDropdown${section === 'feedback' ? 'Feedback' : 'Complaint'}`).classList.toggle('open');
        }

        function getExportRows(section) {
            if (section === 'complaint') {
                return complaintData.map(c => ({
                    Complaint: c.complaint_text || '',
                    Category: categoryLabel(c.category),
                    'Reported reason': complaintFindings(c).map(f => `${categoryLabel(f.category)}: ${f.reported_reason}`).join('; '),
                    Evidence: complaintFindings(c).map(f => f.evidence).filter(Boolean).join('; '),
                    Date: formatDate(c.created_at),
                }));
            }
            return getFilteredData().map(f => ({
                Rating: f.rating,
                Comment: f.comment || '',
                Doctor: f.doctor || 'Not linked',
                Service: f.service || 'Not linked',
                Sentiment: f.sentiment,
                'Issue categories': (f.issue_categories || []).map(categoryLabel).join(', '),
                'Reported reasons': (f.issue_findings || []).map(finding =>
                    `${categoryLabel(finding.category)}: ${finding.reported_reason || ''}`).join('; '),
                Date: formatDate(f.date),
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

        function exportFilenameSuffix() {
            const dateFrom = document.getElementById('dateFromFilter').value;
            const dateTo = document.getElementById('dateToFilter').value;
            if (dateFrom || dateTo) {
                return `_${dateFrom || 'start'}_to_${dateTo || 'now'}`;
            }
            return `_${new Date().toISOString().slice(0, 10)}`;
        }

        function exportCSV(section) {
            const rows = getExportRows(section);
            if (rows.length === 0) { alert(`No ${section} to export for the selected filters.`); return; }
            const headers = Object.keys(rows[0]);
            const csvLines = [
                headers.join(','),
                ...rows.map(r => headers.map(h => `"${String(r[h]).replace(/"/g, '""')}"`).join(','))
            ];
            const blob = new Blob(["\ufeff" + csvLines.join('\n')], { type: 'text/csv;charset=utf-8;' });
            downloadBlob(blob, `${section}${exportFilenameSuffix()}.csv`);
            toggleDownloadMenu(section);
        }

        function exportExcel(section) {
            const rows = getExportRows(section);
            if (rows.length === 0) { alert(`No ${section} to export for the selected filters.`); return; }
            const ws = XLSX.utils.json_to_sheet(rows);
            ws['!cols'] = section === 'complaint'
                ? [{ wch: 50 }, { wch: 20 }, { wch: 50 }, { wch: 50 }, { wch: 20 }]
                : [{ wch: 10 }, { wch: 50 }, { wch: 14 }, { wch: 20 }];
            const wb = XLSX.utils.book_new();
            XLSX.utils.book_append_sheet(wb, ws, section === 'complaint' ? 'Complaints' : 'Feedback');
            XLSX.writeFile(wb, `${section}${exportFilenameSuffix()}.xlsx`);
            toggleDownloadMenu(section);
        }

        function exportPDF(section) {
            const rows = getExportRows(section);
            if (rows.length === 0) { alert(`No ${section} to export for the selected filters.`); return; }
            const { jsPDF } = window.jspdf;
            const doc = new jsPDF();
            doc.setFontSize(14);
            doc.text(section === 'complaint' ? 'Complaint List' : 'Feedback & Sentiment Analysis', 14, 15);
            if (section === 'complaint') {
                doc.autoTable({
                    startY: 22,
                    head: [['Complaint', 'Concern', 'Reported reason', 'Evidence', 'Date']],
                    body: rows.map(r => [r.Complaint, r.Category, r['Reported reason'], r.Evidence, r.Date]),
                    styles: { fontSize: 8, cellPadding: 2 },
                    headStyles: { fillColor: [14, 98, 170] },
                    columnStyles: { 0: { cellWidth: 45 }, 2: { cellWidth: 45 }, 3: { cellWidth: 45 } },
                });
            } else {
                doc.autoTable({
                    startY: 22,
                    head: [['Rating', 'Comment', 'Doctor', 'Service', 'Sentiment', 'Date']],
                    body: rows.map(r => [r.Rating, r.Comment, r.Doctor, r.Service, r.Sentiment, r.Date]),
                    styles: { fontSize: 8, cellPadding: 2 },
                    headStyles: { fillColor: [14, 98, 170] },
                    columnStyles: { 1: { cellWidth: 45 } },
                });
            }
            doc.save(`${section}${exportFilenameSuffix()}.pdf`);
            toggleDownloadMenu(section);
        }

        document.getElementById('downloadBtnFeedback').addEventListener('click', (e) => {
            e.stopPropagation();
            toggleDownloadMenu('feedback');
        });
        document.getElementById('downloadBtnComplaint').addEventListener('click', (e) => {
            e.stopPropagation();
            toggleDownloadMenu('complaint');
        });
        document.addEventListener('click', (e) => {
            ['downloadDropdownFeedback', 'downloadDropdownComplaint'].forEach(id => {
                const dropdown = document.getElementById(id);
                if (dropdown.classList.contains('open') && !dropdown.contains(e.target)) {
                    dropdown.classList.remove('open');
                }
            });
        });

        refreshAll();
    </script>
    <script>
        (() => {
            const tabs = [...document.querySelectorAll('#feedbackTabs [role="tab"]')];
            const filters = document.getElementById('feedbackFilters');

            function selectTab(selected) {
                tabs.forEach(tab => {
                    const active = tab === selected;
                    tab.setAttribute('aria-selected', String(active));
                    tab.tabIndex = active ? 0 : -1;
                    document.getElementById(tab.getAttribute('aria-controls')).hidden = !active;
                });
                filters.hidden = selected.id === 'complaintsTab';
            }

            tabs.forEach((tab, index) => {
                tab.addEventListener('click', () => selectTab(tab));
                tab.addEventListener('keydown', event => {
                    const nextIndex = {
                        ArrowLeft: (index + tabs.length - 1) % tabs.length,
                        ArrowRight: (index + 1) % tabs.length,
                        Home: 0,
                        End: tabs.length - 1,
                    }[event.key];
                    if (nextIndex === undefined) return;
                    event.preventDefault();
                    const next = tabs[nextIndex];
                    selectTab(next);
                    next.focus();
                });
            });
        })();
    </script>
</body>
</html>