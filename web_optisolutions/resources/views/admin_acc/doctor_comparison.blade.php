<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <title>OptiSolutions - Doctor Rating Comparison</title>
    @vite(['resources/css/admin_css/feedback.css', 'resources/css/admin_css/sidebar.css', 'resources/css/admin_css/header.css'])
    <style>
        .dc-wrap { flex: 1; min-width: 0; }

        /* Filters */
        .dc-filters { display: flex; flex-wrap: wrap; gap: 1rem; align-items: flex-end; margin-bottom: 1.25rem; padding: 1rem 1.35rem; background: var(--white); border-radius: 15px; box-shadow: 0 2px 10px var(--shadow); }
        .dc-filters label { display: flex; flex-direction: column; gap: 0.35rem; color: #566a7c; font-size: 0.78rem; font-weight: 600; }
        .dc-filters select { height: 42px; min-width: 170px; padding: 0 2.4rem 0 0.9rem; border: 1px solid #d3deea; border-radius: 10px; background: #f8fafc url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='14' viewBox='0 0 24 24' fill='none' stroke='%235f7385' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E") no-repeat right 0.85rem center; color: var(--text-dark); font: inherit; font-size: 0.9rem; font-weight: 400; -webkit-appearance: none; appearance: none; cursor: pointer; }
        .dc-filters select:hover { border-color: #b4c6d8; }
        .dc-filters select:focus { border-color: var(--primary-main); background-color: #fff; outline: 0; box-shadow: 0 0 0 3px rgb(14 98 170 / 15%); }
        .dc-filters .action-btn { height: 42px; }

        /* Notices */
        .dc-banner { display: flex; align-items: flex-start; gap: 0.65rem; margin-bottom: 0.75rem; padding: 0.75rem 1rem; border: 1px solid #f1dfae; border-left: 4px solid #d99a00; border-radius: 10px; background: #fff8e6; color: #6b4e00; font-size: 0.88rem; line-height: 1.45; }
        .dc-banner i { margin-top: 0.15rem; color: #b27c00; }
        .dc-banner:last-of-type { margin-bottom: 1.25rem; }

        /* Cards */
        .dc-card { margin-bottom: 1.25rem; padding: 1.25rem 1.4rem; background: var(--white); border-radius: 14px; box-shadow: 0 2px 10px var(--shadow); }
        .dc-card h3 { margin: 0; color: var(--primary-dark); font-size: 1.05rem; font-weight: 700; }
        .dc-note { margin: 0.3rem 0 1rem; color: #566a7c; font-size: 0.88rem; line-height: 1.55; max-width: 90ch; }
        .dc-note strong { color: var(--primary-dark); }
        .dc-help { margin: -0.4rem 0 1rem; font-size: 0.85rem; color: #566a7c; }
        .dc-help summary { display: inline-flex; align-items: center; gap: 0.4rem; color: var(--primary-main); font-weight: 600; cursor: pointer; }
        .dc-help summary:focus-visible { outline: 2px solid var(--primary-main); outline-offset: 3px; border-radius: 4px; }
        .dc-help ul { margin: 0.5rem 0 0 1.1rem; display: grid; gap: 0.3rem; line-height: 1.5; max-width: 90ch; }

        /* Tables */
        .dc-scroll { overflow-x: auto; border-radius: 12px; }
        .dc-table { width: 100%; border-collapse: collapse; font-size: 0.9rem; }
        .dc-table th, .dc-table td { padding: 0.75rem 0.9rem; border-bottom: 1px solid var(--light-gray); text-align: left; vertical-align: top; }
        .dc-table tbody tr:last-child td { border-bottom: 0; }
        .dc-table tbody tr:hover { background: #f5f9fc; }
        .dc-table thead th { font-size: 0.78rem; line-height: 1.25; vertical-align: bottom; }
        .dc-table td.num, .dc-table th.num { text-align: right; font-variant-numeric: tabular-nums; }
        .dc-table td.num { white-space: nowrap; }
        .dc-table th.num { min-width: 4.5rem; }
        .dc-table .is-pos { color: var(--primary-main); font-weight: 600; }
        .dc-table .is-neg { color: var(--danger); font-weight: 600; }
        .dc-low-sample { opacity: 0.65; }
        .dc-dist { color: #566a7c; font-size: 0.82rem; white-space: nowrap; font-variant-numeric: tabular-nums; }
        .dc-doctor { font-weight: 600; color: var(--primary-dark); }
        .dc-tags { display: flex; flex-wrap: wrap; gap: 0.3rem; margin-top: 0.35rem; }

        .dc-pill { display: inline-block; padding: 0.12rem 0.6rem; border-radius: 999px; background: #eef2f6; color: #556677; font-size: 0.72rem; font-weight: 600; white-space: nowrap; }
        .dc-pill.differs { background: #fdeaea; color: var(--danger); }
        .dc-muted { color: #7f8c9a; }

        .dc-empty { display: flex; align-items: center; justify-content: center; gap: 0.6rem; padding: 1.75rem 1rem; color: #7f8c9a; font-size: 0.9rem; text-align: center; }
        .dc-table td.dc-empty-cell { padding: 0; }
        .dc-table tbody tr:has(.dc-empty-cell):hover { background: transparent; }

        /* Per-doctor details */
        .dc-details { border-top: 1px solid var(--light-gray); padding: 0.75rem 0; }
        .dc-details:first-of-type { border-top: 0; }
        .dc-details summary { cursor: pointer; font-weight: 600; color: var(--primary-dark); }
        .dc-details summary:focus-visible { outline: 2px solid var(--primary-main); outline-offset: 3px; border-radius: 4px; }
        .dc-details summary .dc-muted { font-weight: 400; }
        .dc-details ul { margin: 0.6rem 0 0.6rem 1.25rem; line-height: 1.55; font-size: 0.9rem; }
        .dc-details .dc-note { margin: 0.75rem 0 0; }

        @media (max-width: 768px) {
            .dc-filters { padding: 0.85rem; gap: 0.75rem; }
            .dc-filters label { flex: 1 1 100%; }
            .dc-filters select { width: 100%; }
            .dc-filters .action-btn { width: 100%; justify-content: center; }
            .dc-card { padding: 1rem; }
        }

        body.dark-mode :is(.dc-filters, .dc-card) { background: var(--dm-surface, #1a2232); border-color: var(--dm-border, #45556e); }
        body.dark-mode .dc-filters select { background-color: var(--dm-raised, #222d3e); border-color: var(--dm-border, #45556e); color: var(--dm-text, #e7edf5); }
        body.dark-mode :is(.dc-card h3, .dc-doctor, .dc-note strong, .dc-details summary) { color: var(--dm-text, #e7edf5); }
        body.dark-mode :is(.dc-note, .dc-help, .dc-filters label, .dc-dist, .dc-muted, .dc-empty) { color: var(--dm-muted, #afbdce); }
        body.dark-mode .dc-help summary { color: var(--dm-link, #8bc9ff); }
        body.dark-mode .dc-scroll { border-color: var(--dm-border, #45556e); }
        body.dark-mode .dc-table th, body.dark-mode .dc-table td, body.dark-mode .dc-details { border-color: var(--dm-border, #45556e); }
        body.dark-mode .dc-table tbody tr:hover { background: var(--dm-raised, #222d3e); }
        body.dark-mode .dc-table .is-pos { color: var(--dm-link, #8bc9ff); }
        body.dark-mode .dc-table .is-neg { color: #ff9c89; }
        body.dark-mode .dc-pill { background: rgb(175 189 206 / 16%); color: #c3cfdc; }
        body.dark-mode .dc-pill.differs { background: rgb(231 76 60 / 18%); color: #ff9c89; }
        body.dark-mode .dc-banner { background: rgb(217 154 0 / 14%); border-color: rgb(217 154 0 / 40%); color: #f0d68a; }
    </style>
</head>
<body>
@php
    $label = fn ($category) => \App\Support\IssueCategoryScope::label($category);
    $scopeLabel = fn ($scope) => \App\Support\IssueCategoryScope::scopeLabel($scope);
    $num = fn ($value, $digits = 2) => $value === null ? '—' : number_format($value, $digits);
    $signed = fn ($value) => $value === null ? '—' : sprintf('%+.2f', $value);
    $tone = fn ($value) => $value === null ? '' : ($value > 0 ? 'is-pos' : ($value < 0 ? 'is-neg' : ''));
    $pct = fn ($value) => $value === null ? '—' : number_format($value * 100, 0) . '%';
    $comparison = $data['comparison'];
    $clinic = $comparison['clinic'];
    $rules = $data['recurring_rules'];
@endphp
    @include('admin_acc.header')

    <div class="container">
        @include('admin_acc.sidebar')
        <div class="dc-wrap">
            <div class="page-header">
                <h2>Doctor Rating Comparison</h2>
                <p>Compare ratings across doctors and spot complaints that keep coming back.</p>
                <div class="page-header-actions">
                    <a class="action-btn" href="{{ route('admin_acc.feedback.index') }}">
                        <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                        Back to feedback
                    </a>
                </div>
            </div>

            <form method="GET" action="{{ route('admin_acc.feedback.doctors') }}" class="dc-filters">
                <label>Period
                    <select name="days">
                        @foreach(['all' => 'All time', '30' => 'Last 30 days', '90' => 'Last 90 days', '180' => 'Last 180 days', '365' => 'Last 365 days'] as $value => $text)
                            <option value="{{ $value }}" @selected($data['filters']['days'] === (string) $value)>{{ $text }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Specialty
                    <select name="specialty">
                        <option value="">All specialties</option>
                        @foreach($data['specialties'] as $specialty)
                            <option value="{{ $specialty }}" @selected($data['filters']['specialty'] === $specialty)>{{ $specialty }}</option>
                        @endforeach
                    </select>
                </label>
                <button type="submit" class="action-btn">Apply</button>
            </form>

            @if($data['unlinked'] > 0)
                <div class="dc-banner" role="note">
                    <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
                    <span>{{ $data['unlinked'] }} of {{ $data['total_reviews'] }} {{ Str::plural('review', $data['total_reviews']) }} in this period
                    {{ $data['unlinked'] === 1 ? 'is' : 'are' }} not linked to a doctor and {{ $data['unlinked'] === 1 ? 'is' : 'are' }} left out of the doctor rows.</span>
                </div>
            @endif
            @if($data['pending_issues'] > 0)
                <div class="dc-banner" role="status">
                    <i class="fa-solid fa-hourglass-half" aria-hidden="true"></i>
                    <span>Issue analysis is still pending for {{ $data['pending_issues'] }} {{ Str::plural('comment', $data['pending_issues']) }}.
                    Issue categories below reflect the results available so far.</span>
                </div>
            @endif

            <section class="dc-card" aria-labelledby="dc-compare">
                <h3 id="dc-compare">Ratings by doctor</h3>
                <p class="dc-note">
                    Clinic average: <strong>{{ $num($clinic['average']) }}</strong> from {{ $clinic['rated'] }} rated {{ Str::plural('review', $clinic['rated']) }}.
                    Doctors with fewer than {{ $comparison['min_reviews'] }} rated reviews are dimmed and listed last.
                </p>
                <details class="dc-help">
                    <summary><i class="fa-regular fa-circle-question" aria-hidden="true"></i> How to read this table</summary>
                    <ul>
                        <li><strong>Adjusted</strong> pulls small samples toward the clinic average so a few reviews cannot outrank many.</li>
                        <li><strong>Gap on same services</strong> compares each doctor only with other doctors rated on the same services. It is blank when too few others share them.</li>
                    </ul>
                </details>
                <div class="dc-scroll">
                    <table class="dc-table">
                        <thead>
                            <tr>
                                <th>Doctor</th>
                                <th class="num">Rated</th>
                                <th class="num">Average</th>
                                <th class="num">95% range</th>
                                <th class="num">Adjusted</th>
                                <th class="num">vs clinic</th>
                                <th class="num">Gap on same services</th>
                                <th class="num">vs same specialty</th>
                                <th class="num" style="white-space:nowrap">Low (1–3★)</th>
                                <th class="num">Negative comments</th>
                                <th style="white-space:nowrap">Ratings (1★ to 5★)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($comparison['doctors'] as $doctor)
                                <tr class="{{ $doctor['reliable'] ? '' : 'dc-low-sample' }}">
                                    <td>
                                        <div class="dc-doctor">{{ $doctor['name'] }}</div>
                                        @if($doctor['specialty'] !== '')<div class="dc-muted">{{ $doctor['specialty'] }}</div>@endif
                                        @if(! $doctor['reliable'] || $doctor['differs_from_clinic'])
                                            <div class="dc-tags">
                                                @unless($doctor['reliable'])<span class="dc-pill">Low sample</span>@endunless
                                                @if($doctor['differs_from_clinic'])<span class="dc-pill differs">Differs from clinic average</span>@endif
                                            </div>
                                        @endif
                                    </td>
                                    <td class="num">{{ $doctor['rated'] }}</td>
                                    <td class="num">{{ $num($doctor['average']) }}</td>
                                    <td class="num">{{ $doctor['reliable'] && $doctor['ci'] ? $num($doctor['ci'][0]) . ' – ' . $num($doctor['ci'][1]) : '—' }}</td>
                                    <td class="num">{{ $num($doctor['adjusted_average']) }}</td>
                                    <td class="num {{ $tone($doctor['vs_clinic']) }}">{{ $signed($doctor['vs_clinic']) }}</td>
                                    <td class="num {{ $tone($doctor['service_adjusted_gap']) }}">{{ $signed($doctor['service_adjusted_gap']) }}</td>
                                    <td class="num {{ $tone($doctor['vs_peers']) }}">{{ $signed($doctor['vs_peers']) }}</td>
                                    <td class="num">{{ $doctor['low'] }} ({{ $pct($doctor['low_rate']) }})</td>
                                    <td class="num">{{ $doctor['negative'] }} ({{ $pct($doctor['negative_rate']) }})</td>
                                    <td class="dc-dist">{{ implode(' / ', $doctor['distribution']) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="11" class="dc-empty-cell"><div class="dc-empty"><i class="fa-regular fa-comment-dots" aria-hidden="true"></i> No reviews linked to a doctor in this period.</div></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="dc-card" aria-labelledby="dc-reasons">
                <h3 id="dc-reasons">Possible reasons for differences</h3>
                <p class="dc-note">
                    These are patterns in what patients wrote, not proven causes. A clinic-level issue such as waiting time
                    lowers every doctor's ratings; "Doctor or staff" issues need the comments read to tell who they concern.
                </p>
                @forelse($comparison['doctors'] as $doctor)
                    <details class="dc-details" @if($doctor['observations'] && $doctor['reliable']) open @endif>
                        <summary>{{ $doctor['name'] }} <span class="dc-muted">· {{ $doctor['rated'] }} rated · {{ $num($doctor['average']) }}★</span></summary>
                        @if($doctor['observations'])
                            <ul>
                                @foreach($doctor['observations'] as $observation)
                                    <li>{{ $observation }}</li>
                                @endforeach
                            </ul>
                        @else
                            <p class="dc-muted">Nothing notable stands out for this doctor in the available data.</p>
                        @endif
                        @if($doctor['categories'])
                            <div class="dc-scroll">
                                <table class="dc-table">
                                    <thead><tr><th>Issue category (from negative or low-rated comments)</th><th>Relates to</th><th class="num">Reviews</th></tr></thead>
                                    <tbody>
                                        @foreach(array_slice($doctor['categories'], 0, 5, true) as $category => $count)
                                            <tr>
                                                <td>{{ $label($category) }}</td>
                                                <td>{{ $scopeLabel(\App\Support\IssueCategoryScope::of($category)) }}</td>
                                                <td class="num">{{ $count }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                        @if($doctor['services'])
                            <p class="dc-note">
                                Services rated:
                                @foreach($doctor['services'] as $service => $stats)
                                    {{ $service }} ({{ $stats['n'] }}, {{ $num($stats['average']) }}★, clinic {{ $num($comparison['service_averages'][$service] ?? null) }}★){{ $loop->last ? '' : ' · ' }}
                                @endforeach
                            </p>
                        @endif
                    </details>
                @empty
                    <div class="dc-empty"><i class="fa-solid fa-user-doctor" aria-hidden="true"></i> No doctors to show for this period.</div>
                @endforelse
            </section>

            <section class="dc-card" aria-labelledby="dc-recurring">
                <h3 id="dc-recurring">Recurring complaints</h3>
                <p class="dc-note">
                    Flagged when a complaint category appears in at least {{ $rules['reviews'] }} negative or low-rated reviews
                    from at least {{ $rules['patients'] }} different patients across at least {{ $rules['weeks'] }} different weeks
                    (last {{ $rules['days'] }} days, independent of the period above). Checked daily; new patterns raise an admin notification.
                    A flag means "worth reading the comments", not a conclusion about a person.
                </p>
                <div class="dc-scroll">
                    <table class="dc-table">
                        <thead>
                            <tr><th>Doctor / service</th><th>Issue</th><th>Relates to</th><th class="num">Reviews</th><th class="num">Patients</th><th class="num">Weeks</th><th class="num">Avg rating</th><th>First to last seen</th></tr>
                        </thead>
                        <tbody>
                            @forelse($data['recurring'] as $item)
                                <tr>
                                    <td><span class="dc-doctor">{{ $item['entity'] }}</span> <span class="dc-pill">{{ $item['type'] }}</span></td>
                                    <td>{{ $label($item['category']) }}</td>
                                    <td>{{ $scopeLabel($item['scope']) }}</td>
                                    <td class="num">{{ $item['reviews'] }}</td>
                                    <td class="num">{{ $item['patients'] }}</td>
                                    <td class="num">{{ $item['weeks'] }}</td>
                                    <td class="num">{{ $num($item['average_rating'], 1) }}</td>
                                    <td>{{ substr($item['first_seen'], 0, 10) }} to {{ substr($item['last_seen'], 0, 10) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="dc-empty-cell"><div class="dc-empty"><i class="fa-regular fa-circle-check" aria-hidden="true"></i> No recurring complaints met the thresholds.</div></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
</body>
</html>