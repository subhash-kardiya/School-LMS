@extends($layout ?? 'layouts.admin')

@section('title', 'Super Admin Declared Results')

@push('css')
    <link rel="stylesheet" href="{{ asset('css/results.css') }}">
@endpush

@section('content')
    @php
        $viewerRole = strtolower(trim((string) ($role ?? session('role'))));
        $isStudentLike = in_array($viewerRole, ['student', 'parent'], true);
        $isParentViewer = $viewerRole === 'parent';
        if ($viewerRole === 'teacher') {
            $resultsAjaxRoute = route('teacher.results.index');
        } elseif ($viewerRole === 'student') {
            $resultsAjaxRoute = route('student.results');
        } elseif ($viewerRole === 'parent') {
            $resultsAjaxRoute = route('parent.results');
        } else {
            $resultsAjaxRoute = route('results.index');
        }
    @endphp
    <div class="container-fluid py-4 res-shell">
        <div class="d-flex justify-content-between align-items-center mb-3 p-3 res-title-bar">
            <div>
                <h5 class="mb-1">Super Admin Declared Results</h5>
                <div class="small opacity-75">
                    {{ $isParentViewer ? 'Select child and exam to load declared results' : ($isStudentLike ? 'Select exam to load declared results' : 'Filter by class, section, exam and search text') }}
                </div>
            </div>
            <div class="d-flex align-items-center gap-2">
                @include('results.partials.print-button')
                <span class="px-3 py-2 res-status-badge">Declared Results</span>
            </div>
        </div>

        <div class="row g-3 mb-3 res-stats-row" id="res-stats-row" style="display: none;">
            <div class="col-md-3 col-6" id="stat-col-1">
                <div class="res-stat h-100" style="background:#eff6ff;border:1px solid #bfdbfe;">
                    <div class="text-muted small stat-label" id="stat-label-1">Total Students</div>
                    <div class="fs-4 fw-bold text-dark stat-value" id="stat-value-1">0</div>
                </div>
            </div>
            <div class="col-md-3 col-6" id="stat-col-2">
                <div class="res-stat h-100" style="background:#f0fdf4;border:1px solid #bbf7d0;">
                    <div class="text-muted small stat-label" id="stat-label-2">Pass</div>
                    <div class="fs-4 fw-bold text-dark stat-value" id="stat-value-2">0</div>
                </div>
            </div>
            <div class="col-md-3 col-6" id="stat-col-3">
                <div class="res-stat h-100" style="background:#fef2f2;border:1px solid #fecaca;">
                    <div class="text-muted small stat-label" id="stat-label-3">Fail</div>
                    <div class="fs-4 fw-bold text-dark stat-value" id="stat-value-3">0</div>
                </div>
            </div>
            <div class="col-md-3 col-6" id="stat-col-4">
                <div class="res-stat h-100" style="background:#ecfeff;border:1px solid #a5f3fc;">
                    <div class="text-muted small stat-label" id="stat-label-4">Highest Marks</div>
                    <div class="fs-4 fw-bold text-dark stat-value" id="stat-value-4">-</div>
                </div>
            </div>
        </div>

        <div class="card res-card mb-3 res-filter-card">
            <div class="card-body">
                <form id="teacher-results-filter-form" class="row g-3 align-items-end">
                    @if (!$isStudentLike)
                        <div class="col-md">
                            <label class="form-label">Class</label>
                            <select name="class_id" id="teacher-result-class" class="form-select">
                                <option value="">All Classes</option>
                                @foreach ($classes ?? collect() as $class)
                                    <option value="{{ $class->id }}"
                                        {{ (string) request('class_id', '') === (string) $class->id ? 'selected' : '' }}>
                                        {{ $class->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md">
                            <label class="form-label">Section</label>
                            <select name="section_id" id="teacher-result-section" class="form-select">
                                <option value="">All Sections</option>
                                @foreach ($sections ?? collect() as $section)
                                    <option value="{{ $section->id }}" data-class="{{ $section->class_id }}"
                                        {{ (string) request('section_id', '') === (string) $section->id ? 'selected' : '' }}>
                                        {{ $section->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    @if ($isParentViewer)
                        <div class="col-md">
                            <label class="form-label">Child</label>
                            <select name="child_id" id="parent-result-child" class="form-select">
                                <option value="">Select Child</option>
                                @foreach ($parentChildren ?? collect() as $child)
                                    <option value="{{ $child->id }}" data-class="{{ $child->class_id }}"
                                        data-section="{{ $child->section_id }}"
                                        {{ (int) ($selectedChildId ?? 0) === (int) $child->id ? 'selected' : '' }}>
                                        {{ $child->student_name }} ({{ $child->class->name ?? '-' }} -
                                        {{ $child->section->name ?? '-' }})
                                    </option>
                                @endforeach
                            </select>
                            <input type="hidden" id="parent-result-class-context"
                                value="{{ (int) ($selectedChildClassId ?? 0) }}">
                            <input type="hidden" id="parent-result-section-context"
                                value="{{ (int) ($selectedChildSectionId ?? 0) }}">
                        </div>
                    @endif
                    <div class="col-md">
                        <label class="form-label">Exam</label>
                        <select name="exam_name" id="teacher-result-exam" class="form-select"
                            {{ $isParentViewer && empty($selectedChildId) ? 'disabled' : '' }}>
                            <option value="">Select Exam</option>
                            @foreach ($examOptions ?? collect() as $examName)
                                <option value="{{ $examName }}"
                                    {{ (string) request('exam_name', '') === (string) $examName ? 'selected' : '' }}>
                                    {{ $examName }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    @if (!$isStudentLike)
                        <div class="col-md">
                            <label class="form-label">Status</label>
                            <select name="status" id="teacher-result-status" class="form-select">
                                <option value="">All Status</option>
                                <option value="Pass">Pass</option>
                                <option value="Fail">Fail</option>
                            </select>
                        </div>
                        <div class="col-md">
                            <label class="form-label">Search</label>
                            <input type="text" id="teacher-result-search" class="form-control"
                                placeholder="Search..."
                                value="{{ request('search_text', '') }}">
                        </div>
                    @endif
                </form>
            </div>
        </div>

        <div class="card res-card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0" id="teacher-result-list-title">Result Details</h5>
            </div>
            <div class="card-body p-0">
                <div class="px-3 py-2 text-muted small" id="teacher-results-help">
                    {{ $isParentViewer ? 'Select child and exam to load declared results.' : ($isStudentLike ? 'Select exam to load declared results.' : 'Select Class, Section, and Exam to load declared results.') }}
                </div>
                <div class="table-responsive res-table-wrap res-teacher-no-scroll">
                    <table class="table table-hover align-middle mb-0 res-table" id="teacher-result-details-table">
                        <thead class="table-light res-head">
                            <tr>
                                <th style="width:70px;">No</th>
                                <th>Student Name</th>
                                <th>Roll No</th>
                                <th class="text-center">Percentage</th>
                                <th class="text-center">Result</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">
                                    {{ $isParentViewer ? 'Select child and exam to load result details.' : ($isStudentLike ? 'Select exam to load result details.' : 'Select Class, Section, and Exam to load result details.') }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function() {
            if (!window.jQuery || !$.fn.DataTable) return;
            const style = document.createElement('style');
            style.textContent = '@media (min-width: 768px){.col-md-2-4{flex:0 0 auto;width:20%;}}';
            document.head.appendChild(style);

            const classSelect = document.getElementById('teacher-result-class');
            const sectionSelect = document.getElementById('teacher-result-section');
            const examSelect = document.getElementById('teacher-result-exam');
            const childSelect = document.getElementById('parent-result-child');
            const parentClassContext = document.getElementById('parent-result-class-context');
            const parentSectionContext = document.getElementById('parent-result-section-context');
            const searchInput = document.getElementById('teacher-result-search');
            const statusSelect = document.getElementById('teacher-result-status');
            const isStudentLike = @json($isStudentLike);
            const isParentViewer = @json($isParentViewer);
            const tableEl = document.getElementById('teacher-result-details-table');
            const statsRow = document.getElementById('res-stats-row');
            const statLabel1 = document.getElementById('stat-label-1');
            const statValue1 = document.getElementById('stat-value-1');
            const statLabel2 = document.getElementById('stat-label-2');
            const statValue2 = document.getElementById('stat-value-2');
            const statLabel3 = document.getElementById('stat-label-3');
            const statValue3 = document.getElementById('stat-value-3');
            const statLabel4 = document.getElementById('stat-label-4');
            const statValue4 = document.getElementById('stat-value-4');

            function updateSummary(summary) {
                if (!summary || summary.total_students == 0) {
                    if (statsRow) statsRow.style.display = 'none';
                    return;
                }

                if (statsRow) statsRow.style.display = 'flex';

                if (isStudentLike) {
                    if (statLabel1) statLabel1.textContent = 'Total Marks';
                    if (statValue1) statValue1.textContent = summary.overall_total_marks ?? '-';

                    if (statLabel2) statLabel2.textContent = 'Obtained Marks';
                    if (statValue2) statValue2.textContent = summary.overall_obtained_marks ?? '-';

                    if (statLabel3) statLabel3.textContent = 'Percentage';
                    if (statValue3) statValue3.textContent = summary.overall_percentage ?? '-';

                    if (statLabel4) statLabel4.textContent = 'Grade';
                    if (statValue4) statValue4.textContent = summary.overall_grade ?? '-';
                } else {
                    if (statLabel1) statLabel1.textContent = 'Total Students';
                    if (statValue1) statValue1.textContent = summary.total_students ?? 0;

                    if (statLabel2) statLabel2.textContent = 'Pass';
                    if (statValue2) statValue2.textContent = summary.pass_students ?? 0;

                    if (statLabel3) statLabel3.textContent = 'Fail';
                    if (statValue3) statValue3.textContent = summary.fail_students ?? 0;

                    if (statLabel4) statLabel4.textContent = 'Highest Marks';
                    if (statValue4) statValue4.textContent = summary.highest_marks ?? '-';
                }
            }

            const dt = $('#teacher-result-details-table').DataTable({
                processing: true,
                serverSide: true,
                searching: false,
                paging: false,
                info: false,
                lengthChange: false,
                ajax: {
                    url: "{{ $resultsAjaxRoute }}",
                    data: function(d) {
                        d.child_id = childSelect ? childSelect.value : '';
                        d.class_id = isParentViewer ?
                            (parentClassContext ? parentClassContext.value : '') :
                            (classSelect ? classSelect.value : '');
                        d.section_id = isParentViewer ?
                            (parentSectionContext ? parentSectionContext.value : '') :
                            (sectionSelect ? sectionSelect.value : '');
                        d.exam_name = examSelect ? examSelect.value : '';
                        d.search_text = searchInput ? searchInput.value : '';
                        d.status = statusSelect ? statusSelect.value : ''; // Added status to AJAX data
                    }
                },
                columns: [{
                        data: null,
                        name: 'row_no',
                        orderable: false,
                        searchable: false,
                        render: function(data, type, row, meta) {
                            return meta.row + meta.settings._iDisplayStart + 1;
                        }
                    },
                    {
                        data: 'student_name',
                        name: 'student_name'
                    },
                    {
                        data: 'roll_no_value',
                        name: 'roll_no_value',
                        render: function(data) {
                            return data || '-';
                        }
                    },
                    {
                        data: 'percentage_value',
                        name: 'percentage_value',
                        className: 'text-center',
                        render: function(data) {
                            return data || '-';
                        }
                    },
                    {
                        data: 'result_value',
                        name: 'result_value',
                        className: 'text-center',
                        render: function(data) {
                            if ((data || '').toLowerCase() === 'pass') {
                                return '<span class="res-pill res-pill-ok">Pass</span>';
                            }
                            if ((data || '').toLowerCase() === 'fail') {
                                return '<span class="res-pill res-pill-wait">Fail</span>';
                            }
                            return data || '-';
                        }
                    },
                    {
                        data: 'view_url',
                        name: 'action',
                        className: 'text-center',
                        orderable: false,
                        searchable: false,
                        render: function(data) {
                            if (!data) return '-';
                            return '<a href="' + data +
                                '" class="btn btn-sm btn-light"><i class="fas fa-eye me-1"></i>View</a>';
                        }
                    },
                ],
                drawCallback: function() {}
            });
            $('#teacher-result-details-table').on('xhr.dt', function(e, settings, json) {
                updateSummary(json ? json.summary : null);
                const isPrintMode = new URLSearchParams(window.location.search).get('print') === '1';
                if (isPrintMode && !window.__resultPrintTriggered) {
                    window.__resultPrintTriggered = true;
                    setTimeout(function() {
                        window.print();
                    }, 350);
                }
            });

            function filterSections() {
                if (!sectionSelect || !classSelect) return;
                const classId = classSelect.value;
                Array.from(sectionSelect.options).forEach(opt => {
                    if (!opt.value) return;
                    const optClass = opt.getAttribute('data-class');
                    const hidden = classId && optClass !== classId;
                    opt.hidden = hidden;
                    opt.style.display = hidden ? 'none' : '';
                });
                if (sectionSelect.selectedOptions[0] && sectionSelect.selectedOptions[0].hidden) {
                    sectionSelect.value = '';
                }
            }

            function redraw() {
                dt.draw();
            }

            function hasRequiredFilters() {
                if (isParentViewer) {
                    return !!(childSelect && childSelect.value && examSelect && examSelect.value);
                }
                if (isStudentLike) {
                    return !!(examSelect && examSelect.value);
                }
                return !!(classSelect && classSelect.value && sectionSelect && sectionSelect.value && examSelect &&
                    examSelect.value);
            }

            function syncParentContextFromChild() {
                if (!isParentViewer || !childSelect) return;
                const selected = childSelect.options[childSelect.selectedIndex];
                if (!selected || !selected.value) {
                    if (parentClassContext) parentClassContext.value = '';
                    if (parentSectionContext) parentSectionContext.value = '';
                    return;
                }
                if (parentClassContext) parentClassContext.value = selected.getAttribute('data-class') || '';
                if (parentSectionContext) parentSectionContext.value = selected.getAttribute('data-section') || '';
            }

            function syncHelpState() {
                const help = document.getElementById('teacher-results-help');
                if (!help) return;
                help.style.display = hasRequiredFilters() ? 'none' : '';
            }
            const debouncedRedraw = (() => {
                let t = null;
                return function() {
                    clearTimeout(t);
                    t = setTimeout(function() {
                        if (hasRequiredFilters()) {
                            redraw();
                        }
                    }, 250);
                };
            })();

            classSelect && classSelect.addEventListener('change', function() {
                filterSections();
                syncHelpState();
                redraw();
            });
            sectionSelect && sectionSelect.addEventListener('change', function() {
                syncHelpState();
                redraw();
            });
            examSelect && examSelect.addEventListener('change', function() {
                syncHelpState();
                redraw();
            });
            statusSelect && statusSelect.addEventListener('change', function() {
                redraw();
            });
            childSelect && childSelect.addEventListener('change', function() {
                syncParentContextFromChild();
                const params = new URLSearchParams(window.location.search);
                if (childSelect.value) {
                    params.set('child_id', childSelect.value);
                } else {
                    params.delete('child_id');
                }
                params.delete('exam_name');
                window.location.search = params.toString();
            });
            searchInput && searchInput.addEventListener('input', function() {
                if (!hasRequiredFilters()) {
                    return;
                }
                debouncedRedraw();
            });
            filterSections();
            syncParentContextFromChild();
            syncHelpState();
        })();
    </script>
@endpush

@include('results.partials.print-script')
