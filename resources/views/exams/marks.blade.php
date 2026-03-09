@extends('layouts.admin')

@section('title', 'Exam Marks Entry')

@push('css')
    <link rel="stylesheet" href="{{ asset('css/timetable.css') }}">
    <link rel="stylesheet" href="{{ asset('css/exam-flow-modern.css') }}">
    <style>
        .exam-flow-modern.marks-pro {
            --mk-border: #dfe7f2;
            --mk-text: #123056;
            --mk-muted: #5f738d;
            --mk-accent: #0d8adb;
            --mk-accent-dark: #0a6eb0;
            --mk-bg: #f5f8fc;
        }

        .marks-pro .mk-card {
            border: 1px solid var(--mk-border);
            border-radius: 14px;
            box-shadow: 0 10px 26px rgba(20, 43, 73, 0.08);
            overflow: hidden;
        }

        .marks-pro .mk-card .card-header {
            background: white;
            color: #000000;
            border-bottom: 0;
        }

        .marks-pro .mk-card .card-header .btn {
            border-radius: 10px;
        }

        .marks-pro #marks-filter-form .form-label {
            font-size: 12px;
            font-weight: 700;
            letter-spacing: .08em;
            text-transform: uppercase;
            color: var(--mk-muted);
            margin-bottom: .35rem;
        }

        .marks-pro #marks-filter-form .form-select {
            border-radius: 12px;
            border-color: #cfdced;
            min-height: 48px;
            font-size: 1.05rem;
            padding-right: 2.6rem;
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, .5);
        }

        .marks-pro #marks-filter-form .mk-filter-col {
            flex: 1 1 0;
            min-width: 0;
        }

        .marks-pro #marks-filter-form.mk-filter-row {
            flex-wrap: nowrap;
        }

        .marks-pro #marks-filter-form .form-select:focus {
            border-color: #90c7ef;
            box-shadow: 0 0 0 .2rem rgba(13, 138, 219, .14);
        }

        .marks-pro .tt-grid-wrap {
            background: #fff;
        }

        .marks-pro #marks-entry-table thead th {
            position: sticky;
            top: 0;
            z-index: 2;
            background: #eef4fb;
            color: var(--mk-text);
            text-transform: uppercase;
            letter-spacing: .06em;
            font-size: 12px;
            border-bottom: 1px solid var(--mk-border);
        }

        .marks-pro #marks-entry-table tbody td {
            vertical-align: middle;
            border-color: #edf2f8;
        }

        .marks-pro #marks-entry-table th:nth-child(2),
        .marks-pro #marks-entry-table td:nth-child(2) {
            min-width: 220px;
            max-width: 280px;
        }

        .marks-pro #marks-entry-table td:nth-child(2) {
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .marks-pro #marks-entry-table tbody tr:hover {
            background: #f8fbff;
        }

        .marks-pro #marks-entry-table input[name="marks_obtained"] {
            border-radius: 10px;
            border-color: #cad8ea;
            min-height: 38px;
        }

        .marks-pro #marks-entry-table input[name="marks_obtained"]:focus {
            border-color: #8bc3ec;
            box-shadow: 0 0 0 .18rem rgba(13, 138, 219, .14);
        }

        .marks-pro .percentage-display {
            font-weight: 700;
            color: #0d4f86;
        }

        .marks-pro .edit-mark-btn,
        .marks-pro .delete-mark-btn {
            border-radius: 10px;
        }

        .marks-pro .mk-btn-uniform {
            min-width: 130px;
            justify-content: center;
            display: inline-flex;
            align-items: center;
        }

        .marks-pro .mk-loading {
            position: absolute;
            inset: 0;
            background: rgba(255, 255, 255, 0.82);
            backdrop-filter: blur(1px);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 5;
        }

        .marks-pro .mk-loading.active {
            display: flex;
        }

        .marks-pro .mk-loading .spinner-border {
            width: 2rem;
            height: 2rem;
            color: var(--mk-accent);
        }
    </style>
@endpush

@section('content')
    <div class="container-fluid py-4 tt-skin-classic exam-flow-modern marks-pro">
        @php
            $sessionRole = strtolower((string) session('role'));
            $isTeacher = $sessionRole === 'teacher';
            $examCreateRoute = $sessionRole === 'teacher' ? 'teacher.exams.type' : 'exams.createexam';
            $examScheduleRoute = $sessionRole === 'teacher' ? 'teacher.exams.schedule' : 'exams.schedule';
            $examMarksRoute = $sessionRole === 'teacher' ? 'teacher.exams.marks' : 'exams.marks';
            $examResultsRoute = $sessionRole === 'teacher' ? 'teacher.results.index' : 'results.index';
            $marksDataRoute = $sessionRole === 'teacher' ? 'teacher.exams.marks.data' : 'exams.marks.data';
            $marksStoreRoute = $sessionRole === 'teacher' ? 'teacher.exams.marks.store' : 'exams.marks.store';
            $activeYear = old('academic_year_id', $activeAcademicYearId ?? '');
        @endphp
        <div class="tt-header">
            <div class="tt-title flow-title">Marks Entry</div>

        </div>

        <div class="card mb-4 mk-card">
            <div class="card-body">
                <h5 class="card-title mb-3">Select Examination Details</h5>
                <form id="marks-filter-form" class="row g-3 align-items-end mk-filter-row">
                    <div class="col-md-2 mk-filter-col">
                        <label class="form-label">Academic Year</label>
                        <select name="academic_year_id" class="form-select">
                            <option value="">Select Year</option>
                            @foreach ($academicYears as $year)
                                <option value="{{ $year->id }}"
                                    {{ (string) $activeYear === (string) $year->id ? 'selected' : '' }}>{{ $year->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 mk-filter-col">
                        <label class="form-label">Class</label>
                        <select name="class_id" class="form-select" data-static-options="1">
                            <option value="">Select Class</option>
                            @foreach ($classes as $class)
                                <option value="{{ $class->id }}">{{ $class->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 mk-filter-col">
                        <label class="form-label">Section</label>
                        <select name="section_id" class="form-select" data-static-options="1" disabled>
                            <option value="">Select Class First</option>
                            @foreach ($sections as $section)
                                <option value="{{ $section->id }}" data-class="{{ $section->class_id }}">
                                    {{ $section->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 mk-filter-col">
                        <label class="form-label">Subject</label>
                        <select name="subject_id" class="form-select" disabled>
                            <option value="">Select Section First</option>
                            @foreach ($subjects as $subject)
                                <option value="{{ $subject->id }}" data-class="{{ $subject->class_id }}">
                                    {{ $subject->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 mk-filter-col">
                        <label class="form-label">Exam</label>
                        <select name="exam_id" class="form-select" disabled>
                            <option value="">Select Subject First</option>
                            @foreach ($exams as $exam)
                                <option value="{{ $exam->id }}" data-year="{{ $exam->academic_year_id }}"
                                    data-class="{{ $exam->class_id }}" data-section="{{ $exam->section_id }}"
                                    data-result-declared="{{ (int) ($exam->result_declared ?? 0) }}"
                                    data-subject-name="{{ strtolower(trim($exam->subject_name ?? '')) }}">
                                    {{ $exam->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </form>
            </div>
        </div>

        <div class="card d-none mk-card position-relative" id="marks-entry-card">
            <div class="mk-loading" id="marks-loading-overlay">
                <div class="d-flex flex-column align-items-center gap-2">
                    <div class="spinner-border" role="status"></div>
                    <div class="small text-muted">Loading marks...</div>
                </div>
            </div>
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0" id="marks-entry-title">Student Marks</h5>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-sm btn-info mk-btn-uniform d-none" id="edit-marks-btn"><i
                            class="fa fa-edit me-1"></i> Edit Marks</button>
                    <button type="button" class="btn btn-sm btn-primary-fancy mk-btn-uniform d-none" id="save-marks-btn"><i
                            class="fa fa-save me-1"></i> Save Marks</button>
                    <button type="button" class="btn btn-sm btn-success mk-btn-uniform d-none" id="declare-result-btn"><i
                            class="fa fa-bullhorn me-1"></i> Declare Result</button>
                    <button type="button" class="btn btn-sm btn-warning mk-btn-uniform d-none" id="unlock-result-btn"><i
                            class="fa fa-unlock me-1"></i> Unlock Result</button>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="tt-grid-wrap">
                    <table class="tt-grid" id="marks-entry-table">
                        <thead>
                            <tr>
                                <th class="ps-3" style="width: 100px;">Roll No</th>
                                <th>Student Name</th>
                                <th style="width: 150px;">Total Marks</th>
                                <th style="width: 150px;">Passing Marks</th>
                                <th style="width: 150px;">Obtain Marks</th>
                                <th style="width: 120px;">Percentage</th>
                                <th style="width: 150px;">Grade</th>
                            </tr>
                        </thead>
                        <tbody id="students-table-body">
                            <!-- Rows will be populated here -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="alert alert-info d-none text-center mt-4" id="no-students-alert">
            <i class="fas fa-info-circle me-2"></i>
            <strong>No Students Found</strong>
            <p class="mb-0 mt-1">No students are available for selected class, section, and academic year.</p>
        </div>
    </div>

@endsection

@push('scripts')
    <script>
        (function() {
            const filterForm = document.getElementById('marks-filter-form');

            // Main Filters
            const yearSelect = filterForm.querySelector('[name="academic_year_id"]');
            const classSelect = filterForm.querySelector('[name="class_id"]');
            const sectionSelect = filterForm.querySelector('[name="section_id"]');
            const subjectSelect = filterForm.querySelector('[name="subject_id"]');
            const examSelect = filterForm.querySelector('[name="exam_id"]');
            const sectionSubjects = @json($sectionSubjects ?? []);
            const gradeRules = (@json($grades ?? []))
                .map(rule => ({
                    name: String(rule.name ?? '').trim(),
                    start: parseFloat(rule.start_mark),
                    end: parseFloat(rule.end_mark),
                }))
                .filter(rule => rule.name !== '' && !Number.isNaN(rule.start) && !Number.isNaN(rule.end))
                .sort((a, b) => b.start - a.start);
            let currentExamTotalMarks = 100;
            let currentExamPassingMarks = 33;
            const sectionOptions = sectionSelect ? Array.from(sectionSelect.options).map(opt => ({
                value: opt.value,
                text: opt.textContent,
                classId: opt.getAttribute('data-class')
            })) : [];
            const subjectOptions = subjectSelect ? Array.from(subjectSelect.options).map(opt => ({
                value: opt.value,
                text: opt.textContent,
                classId: opt.getAttribute('data-class')
            })) : [];
            const examOptions = examSelect ? Array.from(examSelect.options).map(opt => ({
                value: opt.value,
                text: opt.textContent,
                year: opt.getAttribute('data-year'),
                classId: opt.getAttribute('data-class'),
                sectionId: opt.getAttribute('data-section'),
                resultDeclared: opt.getAttribute('data-result-declared'),
                subjectName: (opt.getAttribute('data-subject-name') || '').trim().toLowerCase(),
            })) : [];

            // Existing Marks Logic (using variables already declared above)
            const entryCard = document.getElementById('marks-entry-card');
            const tableBody = document.getElementById('students-table-body');
            const editBtn = document.getElementById('edit-marks-btn');
            const saveBtn = document.getElementById('save-marks-btn');
            const declareBtn = document.getElementById('declare-result-btn');
            const unlockBtn = document.getElementById('unlock-result-btn');
            const noStudentsAlert = document.getElementById('no-students-alert');
            const marksEntryTitle = document.getElementById('marks-entry-title');
            const loadingOverlay = document.getElementById('marks-loading-overlay');

            function setLoading(isLoading) {
                if (!loadingOverlay) return;
                loadingOverlay.classList.toggle('active', !!isLoading);
            }


            function selectFirstVisibleOption(selectElement, preferUndeclaredExam = false) {
                const visibleOptions = Array.from(selectElement.options).filter(opt => opt.value !== '' && !opt.hidden);
                if (!visibleOptions.length) {
                    selectElement.value = '';
                    return;
                }

                if (preferUndeclaredExam) {
                    const firstUndeclared = visibleOptions.find(opt => String(opt.getAttribute(
                        'data-result-declared') || '0') !== '1');
                    selectElement.value = firstUndeclared ? firstUndeclared.value : visibleOptions[0].value;
                    return;
                }

                selectElement.value = visibleOptions[0].value;
            }

            function selectPreferredOptionByText(selectElement, preferredTexts = []) {
                if (!selectElement) return false;
                const normalizedPreferred = preferredTexts.map(t => String(t).trim().toLowerCase());
                const candidate = Array.from(selectElement.options).find(opt => {
                    if (opt.value === '' || opt.hidden) return false;
                    const label = String(opt.textContent || '').trim().toLowerCase();
                    return normalizedPreferred.includes(label);
                });
                if (!candidate) return false;
                selectElement.value = candidate.value;
                return true;
            }

            function renderOptions(selectElement, options, placeholder, extra = null) {
                if (!selectElement) return;
                const previous = selectElement.value;
                selectElement.innerHTML = '';
                const ph = document.createElement('option');
                ph.value = '';
                ph.textContent = placeholder;
                selectElement.appendChild(ph);
                options.forEach(item => {
                    const opt = document.createElement('option');
                    opt.value = item.value;
                    opt.textContent = item.text;
                    if (typeof extra === 'function') {
                        extra(opt, item);
                    }
                    selectElement.appendChild(opt);
                });
                if (options.some(item => String(item.value) === String(previous))) {
                    selectElement.value = previous;
                }
            }

            function updateFilterActivation() {
                const hasYear = !!(yearSelect && yearSelect.value);
                const hasClass = !!(classSelect && classSelect.value);
                const hasSection = !!(sectionSelect && sectionSelect.value);
                const hasSubject = !!(subjectSelect && subjectSelect.value);

                if (classSelect) {
                    classSelect.disabled = !hasYear;
                }
                if (sectionSelect) {
                    sectionSelect.disabled = !hasClass;
                }
                if (subjectSelect) {
                    subjectSelect.disabled = !(hasClass && hasSection);
                }
                if (examSelect) {
                    examSelect.disabled = !(hasClass && hasSection && hasSubject);
                }
            }

            function applyFilters(autoSelectDependent = false) {
                const yearId = yearSelect.value;
                const classId = classSelect.value;

                if (!classId) {
                    renderOptions(sectionSelect, [], 'Select Class First');
                    renderOptions(subjectSelect, [], 'Select Section First');
                    renderOptions(examSelect, [], 'Select Subject First');
                    updateFilterActivation();
                    return;
                }

                const filteredSections = sectionOptions.filter(opt => opt.value !== '' && (!classId || String(opt
                    .classId || '') === String(classId)));
                renderOptions(sectionSelect, filteredSections, 'Select Section', function(opt, item) {
                    opt.setAttribute('data-class', item.classId || '');
                });
                if (autoSelectDependent && classId && !sectionSelect.value) {
                    selectFirstVisibleOption(sectionSelect);
                }

                const selectedSectionId = sectionSelect.value;
                if (!selectedSectionId) {
                    renderOptions(subjectSelect, [], 'Select Section First');
                    renderOptions(examSelect, [], 'Select Subject First');
                    updateFilterActivation();
                    return;
                }

                const mappedSubjectIds = sectionSubjects
                    .filter(item =>
                        String(item.class_id) === String(classId) &&
                        String(item.section_id) === String(selectedSectionId)
                    )
                    .map(item => String(item.subject_id));

                const filteredSubjects = subjectOptions.filter(opt => {
                    if (opt.value === '') return false;
                    const classMismatch = !!(classId && opt.classId && String(opt.classId) !== String(classId));
                    const notMappedForSection = !!(selectedSectionId && !mappedSubjectIds.includes(String(opt
                        .value)));
                    return !classMismatch && !notMappedForSection;
                });
                renderOptions(subjectSelect, filteredSubjects, 'Select Subject', function(opt, item) {
                    opt.setAttribute('data-class', item.classId || '');
                });
                if (classId && sectionSelect.value && !subjectSelect.value) {
                    selectFirstVisibleOption(subjectSelect);
                }

                const subjectId = subjectSelect.value;
                if (!subjectId) {
                    renderOptions(examSelect, [], 'Select Subject First');
                    updateFilterActivation();
                    return;
                }

                const selectedSubjectName = subjectSelect.selectedOptions[0] ?
                    subjectSelect.selectedOptions[0].text.trim().toLowerCase() :
                    '';

                const filteredExams = examOptions.filter(opt => {
                    if (opt.value === '') return false;
                    if (yearId && opt.year && String(opt.year) !== String(yearId)) return false;
                    if (classId && opt.classId && String(opt.classId) !== String(classId)) return false;
                    if (selectedSectionId && opt.sectionId && String(opt.sectionId) !== String(
                            selectedSectionId)) return false;
                    if (subjectId && opt.subjectName && selectedSubjectName && opt.subjectName !==
                        selectedSubjectName && opt.subjectName !== 'all subjects') return false;
                    if (subjectId && !opt.subjectName) return false;
                    return true;
                });
                renderOptions(examSelect, filteredExams, 'Select Exam', function(opt, item) {
                    opt.setAttribute('data-year', item.year || '');
                    opt.setAttribute('data-class', item.classId || '');
                    opt.setAttribute('data-section', item.sectionId || '');
                    opt.setAttribute('data-result-declared', item.resultDeclared || '0');
                    opt.setAttribute('data-subject-name', item.subjectName || '');
                });
                if (classId && sectionSelect.value && subjectId && !examSelect.value) {
                    selectFirstVisibleOption(examSelect, true);
                }

                updateFilterActivation();
            }

            function hasAllRequiredFilters() {
                return !!(
                    yearSelect.value &&
                    classSelect.value &&
                    sectionSelect.value &&
                    subjectSelect.value &&
                    examSelect.value
                );
            }

            function loadStudents() {
                applyFilters(false);

                if (!hasAllRequiredFilters()) {
                    noStudentsAlert.classList.add('d-none');
                    entryCard.classList.add('d-none');
                    saveBtn.classList.add('d-none');
                    declareBtn.classList.add('d-none');
                    unlockBtn.classList.add('d-none');
                    return;
                }

                const formData = new FormData(this);
                const params = new URLSearchParams(formData).toString();
                setLoading(true);

                fetch(`{{ route($marksDataRoute) }}?${params}`, {
                        headers: {
                            'Accept': 'application/json'
                        }
                    })
                    .then(async (response) => {
                        let payload = null;
                        try {
                            payload = await response.json();
                        } catch (e) {
                            payload = null;
                        }

                        if (!response.ok) {
                            const msg = payload?.message ||
                                payload?.error ||
                                'Failed to load students.';
                            throw new Error(msg);
                        }

                        return payload ?? {};
                    })
                    .then(data => {
                        if (!data.students || data.students.length === 0) {
                            entryCard.classList.add('d-none');
                            noStudentsAlert.classList.remove('d-none');
                            saveBtn.classList.add('d-none');
                            declareBtn.classList.add('d-none');
                            unlockBtn.classList.add('d-none');
                        } else {
                            noStudentsAlert.classList.add('d-none');
                            entryCard.classList.remove('d-none');

                            const selectedExamOption = examSelect.options[examSelect.selectedIndex];
                            const exam = @json($exams).find(e => e.id == selectedExamOption.value);
                            currentExamTotalMarks = exam ? exam.total_mark : 100;
                            currentExamPassingMarks = exam ? exam.passing_mark : 33;

                            // Update title
                            const classText = classSelect.options[classSelect.selectedIndex].text;
                            const sectionText = sectionSelect.options[sectionSelect.selectedIndex].text;
                            const examText = examSelect.options[examSelect.selectedIndex].text;
                            if (marksEntryTitle) {
                                marksEntryTitle.textContent =
                                    `Marks for ${examText} | ${classText} - ${sectionText} | Total: ${currentExamTotalMarks}`;
                            }


                            renderTable(data.students, data.is_result_declared);

                            if (data.is_result_declared) {
                                editBtn.classList.add('d-none');
                                saveBtn.classList.add('d-none');
                                declareBtn.classList.add('d-none');
                                unlockBtn.classList.remove('d-none');
                            } else {
                                editBtn.classList.remove('d-none');
                                saveBtn.classList.remove('d-none');
                                declareBtn.classList.remove('d-none');
                                unlockBtn.classList.add('d-none');
                            }
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert(error.message || 'Failed to load students.');
                        noStudentsAlert.classList.add('d-none');
                        entryCard.classList.add('d-none');
                        saveBtn.classList.add('d-none');
                        declareBtn.classList.add('d-none');
                        unlockBtn.classList.add('d-none');
                    })
                    .finally(() => {
                        setLoading(false);
                    });
            }

            filterForm.addEventListener('submit', function(e) {
                e.preventDefault();
                loadStudents.call(filterForm);
            });

            yearSelect.addEventListener('change', function() {
                applyFilters(true);
                loadStudents.call(filterForm);
            });

            classSelect.addEventListener('change', function() {
                applyFilters(true);
                loadStudents.call(filterForm);
            });

            sectionSelect.addEventListener('change', function() {
                applyFilters(true);
                loadStudents.call(filterForm);
            });

            subjectSelect.addEventListener('change', function() {
                applyFilters(false);
                loadStudents.call(filterForm);
            });

            examSelect.addEventListener('change', function() {
                loadStudents.call(filterForm);
            });

            function selectFirstIfEmpty(selectElement) {
                if (!selectElement || selectElement.value) return;
                selectFirstVisibleOption(selectElement);
            }

            function initializeAutoLoad() {
                if (!yearSelect.value && "{{ $activeYear }}" !== "") {
                    yearSelect.value = "{{ $activeYear }}";
                }
                applyFilters(false);
                loadStudents.call(filterForm);
            }

            function renderTable(students, isDeclared = false) {
                tableBody.innerHTML = '';

                const readonlyClass = isDeclared ? 'form-control-plaintext' : 'form-control';
                // Keep row inputs locked by default; Edit button unlocks marks input only.
                const defaultRowDisabled = 'disabled';


                students.forEach(student => {
                    const tr = document.createElement('tr');
                    tr.innerHTML = `
                    <td class="ps-3">${student.roll_no || '-'}</td>
                    <td>${student.student_name}</td>
                    <td class="text-center">${currentExamTotalMarks}</td>
                    <td class="text-center">${currentExamPassingMarks}</td>
                    <td>
                        <input type="number" class="${readonlyClass}" name="marks_obtained" value="${student.marks_obtained || ''}" step="0.01" min="0" max="${currentExamTotalMarks}" disabled>
                        <input type="hidden" name="student_id" value="${student.student_id}">
                        <input type="hidden" name="mark_id" value="${student.mark_id || ''}">
                    </td>
                    <td class="text-center"><span class="percentage-display"></span></td>
                    <td>
                        <input type="text" class="${readonlyClass} form-control-sm" name="grade" value="${student.grade || ''}" readonly disabled>
                    </td>
                `;
                    tableBody.appendChild(tr);
                });

                // Add event listeners for percentage calculation
                tableBody.querySelectorAll('input[name="marks_obtained"]').forEach(input => {
                    // Calculate on initial render
                    calculatePercentageAndGrade(input);

                    // Calculate on input change
                    input.addEventListener('input', () => calculatePercentageAndGrade(input));
                });

                // Add event listeners for percentage calculation
                tableBody.querySelectorAll('input[name="marks_obtained"]').forEach(input => {
                    // Calculate on initial render
                    calculatePercentageAndGrade(input);

                    // Calculate on input change
                    input.addEventListener('input', () => calculatePercentageAndGrade(input));
                });
            }

            if (editBtn) {
                editBtn.addEventListener('click', function() {
                    const inputs = tableBody.querySelectorAll('input[name="marks_obtained"]');
                    const isAnyEnabled = Array.from(inputs).some(input => !input.disabled);
                    
                    if (isAnyEnabled) {
                        inputs.forEach(input => input.disabled = true);
                        editBtn.innerHTML = '<i class="fa fa-edit me-1"></i> Edit Marks';
                        editBtn.classList.replace('btn-secondary', 'btn-info');
                    } else {
                        inputs.forEach(input => input.disabled = false);
                        editBtn.innerHTML = '<i class="fa fa-lock me-1"></i> Stop Editing';
                        editBtn.classList.replace('btn-info', 'btn-secondary');
                        if (inputs[0]) inputs[0].focus();
                    }
                });
            }

            function resolveGrade(percentage) {
                if (Number.isNaN(percentage) || percentage < 0) {
                    return '';
                }
                if (percentage < 50) {
                    return 'F';
                }

                // First try exact decimal match, then whole-number fallback
                // so ranges like 80-89 still match 89.50.
                let matched = gradeRules.find(rule => percentage >= rule.start && percentage <= rule.end);
                if (!matched) {
                    const rounded = Math.round(percentage);
                    matched = gradeRules.find(rule => rounded >= rule.start && rounded <= rule.end);
                }
                if (!matched) {
                    return '';
                }
                return String(matched.name || '').trim().toUpperCase() === 'E' ? 'F' : matched.name;
            }

            function calculatePercentageAndGrade(marksInput) {
                const marks = parseFloat(marksInput.value);
                const row = marksInput.closest('tr');
                const percentageSpan = row.querySelector('.percentage-display');
                const gradeInput = row.querySelector('[name="grade"]');
                if (!percentageSpan) return;

                // Step 1: calculate percentage from entered marks.
                if (!isNaN(marks) && currentExamTotalMarks > 0) {
                    const percentage = Number(((marks / currentExamTotalMarks) * 100).toFixed(2));
                    
                    // User Rule: If marks < passing marks, show "-" for both percentage and grade
                    if (marks < currentExamPassingMarks) {
                        percentageSpan.textContent = '-';
                        if (gradeInput) {
                            gradeInput.value = '-';
                        }
                    } else {
                        percentageSpan.textContent = `${percentage.toFixed(2)}%`;
                        // Step 2: derive grade from calculated percentage.
                        if (gradeInput) {
                            gradeInput.value = resolveGrade(percentage);
                        }
                    }
                } else {
                    percentageSpan.textContent = '-';
                    if (gradeInput) {
                        gradeInput.value = '-';
                    }
                }
            }

            saveBtn.addEventListener('click', function() {
                const rows = tableBody.querySelectorAll('tr');
                const data = {
                    academic_year_id: yearSelect.value,
                    class_id: classSelect.value,
                    section_id: sectionSelect.value,
                    subject_id: subjectSelect.value,
                    exam_id: examSelect.value,
                    marks: []
                };

                rows.forEach(row => {
                    const studentId = row.querySelector('[name="student_id"]').value;
                    const marksObtained = row.querySelector('[name="marks_obtained"]').value;
                    const grade = row.querySelector('[name="grade"]').value;


                    if (marksObtained !== '') {
                        data.marks.push({
                            student_id: studentId,
                            marks_obtained: marksObtained,
                            grade: grade,

                        });
                    }
                });

                if (data.marks.length === 0) {
                    alert('No marks entered to save.');
                    return;
                }

                fetch(`{{ route($marksStoreRoute) }}`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute(
                                'content'),
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify(data)
                    })
                    .then(response => {
                        if (!response.ok) {
                            return response.json().then(err => {
                                throw err;
                            });
                        }
                        return response.json();
                    })
                    .then(result => {
                        if (result.success) {
                            alert(result.message);
                            loadStudents.call(filterForm);
                        } else {
                            alert('Error: ' + result.message);
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        let msg = 'An error occurred while saving marks.';
                        if (error.message) msg += '\n' + error.message;
                        if (error.errors) {
                            msg += '\n' + Object.values(error.errors).flat().join('\n');
                        }
                        alert(msg);
                    });
            });

            declareBtn.addEventListener('click', function() {
                const examId = examSelect.value;
                if (!examId) {
                    alert('Please select an exam first.');
                    return;
                }

                if (!confirm(
                        'Are you sure you want to declare the result for this exam? This action cannot be undone and will lock marks entry.'
                    )) {
                    return;
                }

                fetch(`{{ url('admin/exams/declare-result') }}/${examId}`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute(
                                'content'),
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json'
                        }
                    })
                    .then(async res => {
                        const payload = await res.json().catch(() => ({}));
                        if (!res.ok) {
                            throw new Error(payload?.message || 'Failed to declare result.');
                        }
                        return payload;
                    })
                    .then(result => {
                        alert(result.message || 'Result declared successfully.');
                        if (result.success) filterForm.dispatchEvent(new Event('submit'));
                    })
                    .catch(err => alert(err.message || 'An error occurred.'));
            });

            unlockBtn.addEventListener('click', function() {
                const examId = examSelect.value;
                if (!examId) {
                    alert('Please select an exam first.');
                    return;
                }

                if (!confirm('Unlock this result? Marks entry will become editable again.')) {
                    return;
                }

                fetch(`{{ url('admin/exams/undeclare-result') }}/${examId}`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute(
                                'content'),
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json'
                        }
                    })
                    .then(async res => {
                        const payload = await res.json().catch(() => ({}));
                        if (!res.ok) {
                            throw new Error(payload?.message || 'Failed to unlock result.');
                        }
                        return payload;
                    })
                    .then(result => {
                        alert(result.message || 'Result unlocked successfully.');
                        if (result.success) {
                            loadStudents.call(filterForm);
                        }
                    })
                    .catch(err => alert(err.message || 'An error occurred.'));
            });

            initializeAutoLoad();
        })();
    </script>
@endpush
