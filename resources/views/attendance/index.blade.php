@extends('layouts.admin')

@section('title', 'Attendance Report')

@push('css')
    <link rel="stylesheet" href="{{ asset('css/resize/attendance-compact.css') }}">
@endpush

@section('content')
    <div class="container-fluid py-4 attendance-monthly-wrap att-view--report"
        data-grid-url="{{ route('attendance.report.grid') }}">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-3">
            <div>
                <h4 class="mb-1">Attendance Report</h4>
                <div class="att-filter-note">Monthly report (read-only)</div>
            </div>

        </div>
        @if ($errors->any())
            <div class="alert alert-danger">
                Please fix the highlighted fields and try again.
            </div>
        @endif
        <div id="attm-filter-error" class="alert alert-danger d-none"></div>
        <div id="attm-summary">
            @include('attendance.partials.monthly-summary', [
                'daysInMonth' => count($monthlyData['days']),
                'totalStudents' => $students->count(),
                'holidayCount' => collect($monthlyData['days'] ?? [])->where('isWeekend', true)->count(),
                'counts' => $dailyCounts ?? $monthlyData['counts'],
                'percent' => $percent,
            ])
        </div>

        <div class="row g-3 mb-3 align-items-end bg-white p-3 rounded shadow-sm mt-3">

            <!-- Class -->
            <div class="col-md-3">
                <label class="form-label mb-1">Class</label>
                <select class="form-select" id="attm-class">
                    <option value="">Select Class</option>
                    @foreach ($classes as $class)
                        <option value="{{ $class->id }}"
                            {{ (string) $selectedClass === (string) $class->id ? 'selected' : '' }}>
                            {{ $class->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Section -->
            <div class="col-md-3">
                <label class="form-label mb-1">Section</label>
                <select class="form-select" id="attm-section">
                    <option value="">Select Section</option>
                    @foreach ($sections as $section)
                        <option value="{{ $section->id }}" data-class-id="{{ $section->class_id }}"
                            {{ (string) $selectedSection === (string) $section->id ? 'selected' : '' }}>
                            {{ $section->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Month -->
            <div class="col-md-3">
                <label class="form-label mb-1">Month</label>
                <select class="form-select" id="attm-month">
                    @foreach (range(1, 12) as $m)
                        <option value="{{ $m }}" {{ $month === $m ? 'selected' : '' }}>
                            {{ \Illuminate\Support\Carbon::createFromDate(null, $m, 1)->format('F') }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Search Button -->
            <div class="col-md-3">
                <button type="button" class="btn btn-primary w-100" id="attm-search">
                    Search
                </button>
            </div>

            <input type="hidden" id="attm-year" value="{{ $year }}">

        </div>

        @php
            $totalDays = count($monthlyData['days'] ?? []);
            $holidayCount = collect($monthlyData['days'] ?? [])
                ->where('isWeekend', true)
                ->count();
            $workingDays = max($totalDays - $holidayCount, 0);
        @endphp


        <div class="attm-report-panel mb-3" id="attm-compact-report">
            <div class="attm-report-head">
                <div class="attm-report-head-left">
                    <h5 class="mb-1">Smart Attendance Snapshot</h5>
                    <div class="attm-report-meta">
                        <span class="attm-report-chip" id="attm-report-class">Class: -</span>
                        <span class="attm-report-chip" id="attm-report-section">Section: -</span>
                        <span class="attm-report-chip" id="attm-report-month">Month: -</span>
                    </div>
                </div>
                <div class="attm-report-head-right">
                    <small class="attm-report-subtitle">PDF style summary with live insights</small>
                    <button type="button" class="attm-search-btn" id="attm-export-pdf">Export PDF</button>
                </div>
            </div>

            <div class="attm-report-insights">
                <div class="attm-insight-card">
                    <div class="attm-insight-label">Total Students</div>
                    <div class="attm-insight-value" id="attm-insight-students">0</div>
                </div>
                <div class="attm-insight-card">
                    <div class="attm-insight-label">Total Days</div>
                    <div class="attm-insight-value" id="attm-insight-total-days">0</div>
                </div>
                <div class="attm-insight-card">
                    <div class="attm-insight-label">Holidays</div>
                    <div class="attm-insight-value text-danger" id="attm-insight-holidays">0</div>
                </div>
                <div class="attm-insight-card">
                    <div class="attm-insight-label">Working Days</div>
                    <div class="attm-insight-value text-success" id="attm-insight-working-days">0</div>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table align-middle mb-0 attm-modern-table">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Student</th>
                            <th>Roll No.</th>
                            <th>Present</th>
                            <th>Absent</th>
                            <th>Attendance</th>
                        </tr>
                    </thead>
                    <tbody id="attm-compact-body">
                        <tr>
                            <td colspan="6" class="text-muted text-center py-3">No data available.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div id="attm-grid" class="d-none">
            @include('attendance.partials.monthly-grid', [
                'students' => $students,
                'days' => $monthlyData['days'],
                'attendanceMap' => $monthlyData['attendanceMap'],
                'editableDate' => \Illuminate\Support\Carbon::today()->toDateString(),
                'canEdit' => false,
            ])
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function() {
            const wrapper = document.querySelector('.attendance-monthly-wrap');
            if (!wrapper) return;

            const gridUrl = wrapper.getAttribute('data-grid-url');
            const gridEl = document.getElementById('attm-grid');
            const summaryEl = document.getElementById('attm-summary');
            const classSelect = document.getElementById('attm-class');
            const sectionSelect = document.getElementById('attm-section');
            const monthSelect = document.getElementById('attm-month');
            const yearSelect = document.getElementById('attm-year');
            const searchBtn = document.getElementById('attm-search');
            const exportPdfBtn = document.getElementById('attm-export-pdf');
            const filterError = document.getElementById('attm-filter-error');
            const totalDaysEl = document.getElementById('attm-total-days');
            const holidaysEl = document.getElementById('attm-holidays');
            const workingDaysEl = document.getElementById('attm-working-days');
            const compactBodyEl = document.getElementById('attm-compact-body');
            const reportClassEl = document.getElementById('attm-report-class');
            const reportSectionEl = document.getElementById('attm-report-section');
            const reportMonthEl = document.getElementById('attm-report-month');
            const insightStudentsEl = document.getElementById('attm-insight-students');
            const insightTotalDaysEl = document.getElementById('attm-insight-total-days');
            const insightHolidaysEl = document.getElementById('attm-insight-holidays');
            const insightWorkingDaysEl = document.getElementById('attm-insight-working-days');

            const collectStudentSummary = () => {
                const table = gridEl?.querySelector('table');
                if (!table) return [];

                return Array.from(table.querySelectorAll('tbody tr')).map((tr) => {
                    const studentCell = tr.querySelector('td.attm-student-cell');
                    const name = studentCell?.querySelector('.attm-name')?.textContent?.trim() || 'N/A';
                    const rollText = studentCell?.querySelector('.attm-sub')?.textContent?.trim() ||
                        'Roll: N/A';
                    const rollNo = rollText.replace(/^Roll:\s*/i, '').trim();
                    const dayCells = Array.from(tr.querySelectorAll('td.attm-cell'));

                    let present = 0;
                    let absent = 0;
                    dayCells.forEach((cell) => {
                        const status = String(cell.getAttribute('data-status') || '').trim()
                            .toLowerCase();
                        if (status === 'present') present++;
                        if (status === 'absent') absent++;
                    });

                    const totalMarked = present + absent;
                    const percentNumber = totalMarked > 0 ? (present / totalMarked) * 100 : 0;
                    const percent = percentNumber.toFixed(1);

                    return {
                        name,
                        rollNo,
                        present,
                        absent,
                        percentNumber,
                        percent,
                    };
                });
            };

            const updateCompactMeta = () => {
                const classLabel = classSelect?.selectedOptions?.[0]?.textContent?.trim() || '-';
                const sectionLabel = sectionSelect?.selectedOptions?.[0]?.textContent?.trim() || '-';
                const monthLabel = monthSelect?.selectedOptions?.[0]?.textContent?.trim() || '-';
                const yearLabel = yearSelect?.value || '';
                if (reportClassEl) reportClassEl.textContent = `Class: ${classLabel}`;
                if (reportSectionEl) reportSectionEl.textContent = `Section: ${sectionLabel}`;
                if (reportMonthEl) reportMonthEl.textContent = `Month: ${monthLabel} ${yearLabel}`.trim();
            };

            const renderCompactReport = () => {
                if (!compactBodyEl) return;
                const rows = collectStudentSummary();
                if (insightStudentsEl) insightStudentsEl.textContent = String(rows.length);
                if (!rows.length) {
                    compactBodyEl.innerHTML =
                        '<tr><td colspan="6" class="text-muted text-center py-3">No data available.</td></tr>';
                    return;
                }

                compactBodyEl.innerHTML = rows.map((row, index) => `
                    <tr>
                        <td>${index + 1}</td>
                        <td>
                            <div class="attm-row-student">
                                <span class="attm-row-avatar">${row.name.split(' ').map((part) => part[0] || '').slice(0, 2).join('').toUpperCase()}</span>
                                <span class="fw-semibold">${row.name}</span>
                            </div>
                        </td>
                        <td><span class="attm-roll-pill">${row.rollNo}</span></td>
                        <td><span class="badge bg-success-subtle text-success">${row.present}</span></td>
                        <td><span class="badge bg-danger-subtle text-danger">${row.absent}</span></td>
                        <td>
                            <div class="attm-progress-wrap">
                                <div class="attm-progress-line">
                                    <span style="width:${Math.min(row.percentNumber, 100)}%"></span>
                                </div>
                                <span class="attm-progress-value">${row.percent}%</span>
                            </div>
                        </td>
                    </tr>
                `).join('');
            };

            const updateDayMeta = () => {
                const table = gridEl?.querySelector('table');
                if (!table) return;
                const dayHeaders = Array.from(table.querySelectorAll('thead th')).slice(1);
                const totalDays = dayHeaders.length;
                const holidays = dayHeaders.filter((th) => th.classList.contains('attm-day-weekend')).length;
                const workingDays = Math.max(totalDays - holidays, 0);
                if (totalDaysEl) totalDaysEl.textContent = String(totalDays);
                if (holidaysEl) holidaysEl.textContent = String(holidays);
                if (workingDaysEl) workingDaysEl.textContent = String(workingDays);
                if (insightTotalDaysEl) insightTotalDaysEl.textContent = String(totalDays);
                if (insightHolidaysEl) insightHolidaysEl.textContent = String(holidays);
                if (insightWorkingDaysEl) insightWorkingDaysEl.textContent = String(workingDays);
            };

            const setLoading = () => {
                if (!gridEl) return;
                gridEl.innerHTML = `
                    <div class="attm-grid-wrap">
                        <div class="p-3">
                            <div class="attm-skeleton mb-2"></div>
                            <div class="attm-skeleton mb-2"></div>
                            <div class="attm-skeleton mb-2"></div>
                            <div class="attm-skeleton"></div>
                        </div>
                    </div>
                `;
            };

            const loadGrid = () => {
                if (!gridUrl) return;
                if (!classSelect?.value || !sectionSelect?.value) {
                    if (filterError) {
                        filterError.textContent = 'Please select both Class and Section.';
                        filterError.classList.remove('d-none');
                    }
                    classSelect?.classList.toggle('is-invalid', !classSelect?.value);
                    sectionSelect?.classList.toggle('is-invalid', !sectionSelect?.value);
                    return;
                }
                if (filterError) filterError.classList.add('d-none');
                classSelect?.classList.remove('is-invalid');
                sectionSelect?.classList.remove('is-invalid');
                setLoading();
                const params = new URLSearchParams({
                    class_id: classSelect?.value || '',
                    section_id: sectionSelect?.value || '',
                    month: monthSelect?.value || '',
                    year: yearSelect?.value || '',
                });
                fetch(`${gridUrl}?${params.toString()}`)
                    .then(response => response.json())
                    .then(data => {
                        if (summaryEl && data.summary) summaryEl.innerHTML = data.summary;
                        if (gridEl && data.html) gridEl.innerHTML = data.html;
                        updateCompactMeta();
                        updateDayMeta();
                        renderCompactReport();
                    })
                    .catch(() => {
                        if (gridEl) gridEl.innerHTML =
                            '<div class="attm-empty">Unable to load attendance.</div>';
                        if (compactBodyEl) {
                            compactBodyEl.innerHTML =
                                '<tr><td colspan="6" class="text-muted text-center py-3">Unable to load report.</td></tr>';
                        }
                    });
            };

            const filterSections = (autoPick = true) => {
                if (!sectionSelect || !classSelect) return;
                const classId = classSelect.value;
                Array.from(sectionSelect.options).forEach(option => {
                    if (!option.value) {
                        option.hidden = false;
                        return;
                    }
                    const optionClass = option.getAttribute('data-class-id');
                    option.hidden = classId && optionClass !== classId;
                });
                const selectedHidden = classId && sectionSelect.selectedOptions.length && sectionSelect
                    .selectedOptions[0].hidden;
                if (selectedHidden) {
                    sectionSelect.value = '';
                }
                if (autoPick && classId && !sectionSelect.value) {
                    const firstVisible = Array.from(sectionSelect.options).find(opt => opt.value && !opt.hidden);
                    if (firstVisible) {
                        sectionSelect.value = firstVisible.value;
                    }
                }
            };

            const exportPdf = () => {
                const table = gridEl?.querySelector('table');
                if (!table) return;

                const rows = collectStudentSummary();

                const summaryRows = rows.map((row, index) => `
                    <tr>
                        <td>${index + 1}</td>
                        <td>${row.name}</td>
                        <td>${row.rollNo}</td>
                        <td>${row.present}</td>
                        <td>${row.absent}</td>
                        <td>${row.percent}%</td>
                    </tr>
                `).join('');

                const win = window.open('', '_blank');
                if (!win) return;
                const title = 'Attendance Report';
                const classLabel = classSelect?.selectedOptions?.[0]?.textContent?.trim() || 'N/A';
                const sectionLabel = sectionSelect?.selectedOptions?.[0]?.textContent?.trim() || 'N/A';
                const monthLabel = monthSelect?.selectedOptions?.[0]?.textContent?.trim() || '';
                const yearLabel = yearSelect?.value || '{{ $year }}';
                const totalDays = table.querySelectorAll('thead th').length > 1 ? table.querySelectorAll('thead th')
                    .length - 1 : 0;
                const holidayCount = table.querySelectorAll('thead th.attm-day-weekend').length;
                const workingDays = Math.max(totalDays - holidayCount, 0);
                win.document.write(`
                    <html>
                        <head>
                            <title>${title}</title>
                            <style>
                                body { font-family: Arial, sans-serif; padding: 16px; }
                                h3 { margin: 0 0 8px; }
                                .meta { margin: 0 0 12px; color: #374151; font-size: 13px; }
                                table { width: 100%; border-collapse: collapse; font-size: 12px; }
                                th, td { border: 1px solid #e5e7eb; padding: 4px 6px; text-align: center; }
                                th:nth-child(2), td:nth-child(2) { text-align: left; min-width: 180px; }
                                thead th { background: #f3f4f6; }
                            </style>
                        </head>
                        <body>
                            <h3>${title}</h3>
                            <div class="meta"><strong>Class:</strong> ${classLabel} &nbsp; <strong>Section:</strong> ${sectionLabel} &nbsp; <strong>Month:</strong> ${monthLabel} ${yearLabel} &nbsp; <strong>Total Days:</strong> ${totalDays} &nbsp; <strong>Holidays:</strong> ${holidayCount} &nbsp; <strong>Working Days:</strong> ${workingDays}</div>
                            <table>
                                <thead>
                                    <tr>
                                        <th>No.</th>
                                        <th>Student Name</th>
                                        <th>Roll No.</th>
                                        <th>Present</th>
                                        <th>Absent</th>
                                        <th>Attendance %</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    ${summaryRows || '<tr><td colspan="6">No data found.</td></tr>'}
                                </tbody>
                            </table>
                        </body>
                    </html>
                `);
                win.document.close();
                win.focus();
                win.print();
                win.close();
            };

            classSelect?.addEventListener('change', () => {
                filterSections(true);
                updateCompactMeta();
                loadGrid();
            });
            sectionSelect?.addEventListener('change', () => {
                updateCompactMeta();
                loadGrid();
            });
            monthSelect?.addEventListener('change', () => {
                updateCompactMeta();
                loadGrid();
            });
            yearSelect?.addEventListener?.('change', () => {
                updateCompactMeta();
                loadGrid();
            });
            searchBtn?.addEventListener('click', loadGrid);
            exportPdfBtn?.addEventListener('click', exportPdf);
            filterSections(true);
            updateCompactMeta();
            if (classSelect?.value && sectionSelect?.value) {
                loadGrid();
            }
            updateDayMeta();
            renderCompactReport();
        })();
    </script>
@endpush
