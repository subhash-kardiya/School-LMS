@extends('layouts.admin')

@section('title', 'Create Exam')

@push('css')
    <link rel="stylesheet" href="{{ asset('css/exam-flow-modern.css') }}">
@endpush

@section('content')
    <div class="container-fluid py-4 exam-flow-modern">
        @php
            $sessionRole = strtolower((string) session('role'));
            $isTeacher =
                $sessionRole === 'teacher' ||
                request()->routeIs('teacher.*') ||
                str_starts_with((string) request()->path(), 'teacher/') ||
                auth()->user() instanceof \App\Models\Teacher;
            $examCreateRoute = $isTeacher ? 'teacher.exams.type' : 'exams.createexam';
            $examScheduleRoute = $isTeacher ? 'teacher.exams.schedule' : 'exams.schedule';
            $examMarksRoute = $isTeacher ? 'teacher.exams.marks' : 'exams.marks';
            $examResultsRoute = $isTeacher ? 'teacher.results.index' : 'results.index';
            $examStoreRoute = $isTeacher ? 'teacher.exams.type.store' : 'exams.store';
            $examDataRoute = $isTeacher ? 'teacher.exams.data' : 'exams.data';
            $teacherAllowedClassIds = collect($sectionSubjects ?? [])
                ->pluck('class_id')
                ->filter()
                ->map(fn($id) => (int) $id)
                ->unique()
                ->values();
            $teacherAllowedSectionIds = collect($sectionSubjects ?? [])
                ->pluck('section_id')
                ->filter()
                ->map(fn($id) => (int) $id)
                ->unique()
                ->values();
        @endphp

        @if (session('success'))
            <div class="alert alert-success border-0 shadow-sm mb-3">
                {{ session('success') }}
            </div>
        @endif
        @php
            $flashError = session('error');
            $formErrors = $errors->all();
            if ($flashError) {
                $formErrors = array_values(
                    array_filter($formErrors, function ($msg) use ($flashError) {
                        return $msg !== $flashError;
                    }),
                );
            }
        @endphp
        @if ($flashError)
            <div class="alert alert-danger border-0 shadow-sm mb-3">
                {{ $flashError }}
            </div>
        @endif
        @if (!empty($formErrors))
            <div class="alert alert-danger border-0 shadow-sm mb-3">
                <ul class="mb-0">
                    @foreach ($formErrors as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0 flow-title">Create Exam</h5>
                <div class="flow-steps">

                    @if (!request()->boolean('open_form'))
                        <a href="{{ route($examCreateRoute, ['open_form' => 1]) }}"
                            class="btn btn-primary-fancy btn-sm me-2">
                            Create Exam
                        </a>
                    @endif
                    <a href="{{ url()->previous() }}" class="btn btn-sm btn-secondary">Back</a>
                </div>
            </div>

            <div class="collapse {{ request()->boolean('open_form') ? 'show' : '' }}" id="createExamCollapse">
                <div class="card-body">
                    <form action="{{ route($examStoreRoute) }}" method="POST">
                        @csrf
                        <div class="row g-4">

                            {{-- Exam Name --}}
                            <div class="col-md-6">
                                <label class="form-label">Exam Name</label>
                                <select name="name" class="form-select" required>
                                    <option value="">Select Exam Type</option>
                                    <option value="Mid Term" {{ old('name') === 'Mid Term' ? 'selected' : '' }}>Mid Term
                                    </option>
                                    <option value="Preliminary Exam"
                                        {{ old('name') === 'Preliminary Exam' ? 'selected' : '' }}>Preliminary Exam
                                    </option>
                                    <option value="Final Exam" {{ old('name') === 'Final Exam' ? 'selected' : '' }}>Final
                                        Exam</option>
                                </select>
                            </div>

                            {{-- Academic Year --}}
                            <div class="col-md-6">
                                <label class="form-label">Academic Year</label>
                                <select name="academic_year_id" class="form-select" required>
                                    @isset($academicYears)
                                        @php
                                            $selectedYearId = old('academic_year_id', $activeAcademicYearId ?? null);
                                        @endphp
                                        @foreach ($academicYears as $year)
                                            <option value="{{ $year->id }}"
                                                {{ (string) $selectedYearId === (string) $year->id ? 'selected' : '' }}>
                                                {{ $year->name }}
                                            </option>
                                        @endforeach
                                    @endisset
                                </select>


                            </div>

                            {{-- Class --}}
                            <div class="col-md-6">
                                <label class="form-label">Class</label>
                                <select name="class_id" class="form-select" data-static-options="1" required>
                                    <option value="">Select Class</option>
                                    @isset($classes)
                                        @foreach ($classes as $class)
                                            @if (!$isTeacher || $teacherAllowedClassIds->contains((int) $class->id))
                                                <option value="{{ $class->id }}"
                                                    data-year="{{ $class->academic_year_id }}">{{ $class->name }}</option>
                                            @endif
                                        @endforeach
                                    @endisset
                                </select>
                            </div>

                            {{-- Section --}}
                            <div class="col-md-6">
                                <label class="form-label">Section</label>
                                <select name="section_id" class="form-select" data-static-options="1">
                                    <option value="">Select Section</option>
                                    @isset($sections)
                                        @foreach ($sections as $section)
                                            @if (!$isTeacher || $teacherAllowedSectionIds->contains((int) $section->id))
                                                <option value="{{ $section->id }}" data-class="{{ $section->class_id }}"
                                                    data-year="{{ $section->class->academic_year_id ?? '' }}">
                                                    {{ $section->name }}</option>
                                            @endif
                                        @endforeach
                                    @endisset
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Subject name</label>
                                <select name="subject_name" class="form-select" required>
                                    <option value="all_subjects" {{ old('subject_name', 'all_subjects') === 'all_subjects' ? 'selected' : '' }}>
                                        All Subjects
                                    </option>
                                    {{-- Subjects will be populated via JavaScript --}}
                                </select>
                            </div>

                            {{-- Start Date --}}
                            <div class="col-md-6">
                                <label class="form-label">Start Date</label>
                                <input type="date" name="start_date" class="form-control" required>
                            </div>

                            {{-- End Date --}}
                            <div class="col-md-6">
                                <label class="form-label">End Date</label>
                                <input type="date" name="end_date" class="form-control" required>
                            </div>

                            {{-- Time --}}
                            <div class="col-md-6">
                                <label class="form-label">Time</label>
                                <input type="time" name="start_time" class="form-control" required>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">End Time</label>
                                <input type="time" name="end_time" class="form-control" required>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Room No</label>
                                <input type="text" name="room_no" class="form-control" placeholder="Enter Room Number"
                                    required>
                            </div>

                            {{-- Total Mark --}}
                            <div class="col-md-6">
                                <label class="form-label">Total Marks</label>
                                <input type="number" name="total_mark" class="form-control" value="100" required>
                            </div>

                            {{-- Passing Mark --}}
                            <div class="col-md-6">
                                <label class="form-label">Passing Marks</label>
                                <input type="number" name="passing_mark" class="form-control" value="33" required>
                            </div>

                            {{-- Status --}}
                            <div class="col-md-12">
                                <label class="form-label">Status</label>
                                <select name="status" class="form-select" required>
                                    <option value="1">Active</option>
                                    <option value="0">Inactive</option>
                                </select>
                            </div>

                        </div>

                        <div class="mt-4 d-flex justify-content-end">
                            <button type="submit" class="btn btn-primary-fancy px-5">Create Exam</button>
                        </div>

                    </form>
                </div>
            </div>
        </div>

        @if (!request()->boolean('open_form'))
            <div class="card mt-4">
                <div class="card-header">
                    <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center">
                        <h5 class="mb-0">Exam List</h5>
                        <div class="d-flex gap-2">
                            <select id="exam-list-class-filter" class="form-select form-select-sm"
                                style="min-width: 180px;">
                                <option value="">All Classes</option>
                                @isset($classes)
                                    @foreach ($classes as $class)
                                        <option value="{{ $class->id }}">{{ $class->name }}</option>
                                    @endforeach
                                @endisset
                            </select>
                            <select id="exam-list-section-filter" class="form-select form-select-sm"
                                style="min-width: 180px;">
                                <option value="">All Sections</option>
                                @isset($sections)
                                    @foreach ($sections as $section)
                                        <option value="{{ $section->id }}" data-class="{{ $section->class_id }}">
                                            {{ $section->name }}</option>
                                    @endforeach
                                @endisset
                            </select>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped align-middle" id="exam-list-table"
                            style="width:100%">
                            <thead class="table-light">
                                <tr>
                                    <th>Exam Name</th>
                                    <th>Class & Section</th>
                                    <th>Subject Name</th>
                                    <th>Start Date</th>
                                    <th>End Date</th>
                                    <th>Time</th>
                                    <th>Room No</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const yearSelect = document.querySelector('select[name="academic_year_id"]');
            const classSelect = document.querySelector('select[name="class_id"]');
            const sectionSelect = document.querySelector('select[name="section_id"]');
            const subjectSelect = document.querySelector('select[name="subject_name"]');
            const sectionSubjects = @json($sectionSubjects ?? []);
            const isTeacher = @json($isTeacher);
            const teacherAllowedClassIds = @json(($teacherAllowedClassIds ?? collect())->values()->all());
            const teacherAllowedSectionIds = @json(($teacherAllowedSectionIds ?? collect())->values()->all());
            const listClassFilter = document.getElementById('exam-list-class-filter');
            const listSectionFilter = document.getElementById('exam-list-section-filter');
            let examTable = null;
            const classOptions = classSelect ? Array.from(classSelect.options).map(o => ({
                value: o.value,
                text: o.textContent,
                year: o.getAttribute('data-year')
            })) : [];
            const sectionOptions = sectionSelect ? Array.from(sectionSelect.options).map(o => ({
                value: o.value,
                text: o.textContent,
                classId: o.getAttribute('data-class'),
                year: o.getAttribute('data-year')
            })) : [];
            const listSectionOptions = listSectionFilter ? Array.from(listSectionFilter.options).map(o => ({
                value: o.value,
                text: o.textContent,
                classId: o.getAttribute('data-class')
            })) : [];

            function renderOptions(selectElement, options, placeholder) {
                if (!selectElement) return;
                const prev = selectElement.value;
                selectElement.innerHTML = '';
                const ph = document.createElement('option');
                ph.value = '';
                ph.textContent = placeholder;
                selectElement.appendChild(ph);
                options.forEach(item => {
                    const opt = document.createElement('option');
                    opt.value = item.value;
                    opt.textContent = item.text;
                    if (item.classId) opt.setAttribute('data-class', item.classId);
                    if (item.year) opt.setAttribute('data-year', item.year);
                    selectElement.appendChild(opt);
                });
                if (options.some(item => String(item.value) === String(prev))) {
                    selectElement.value = prev;
                }
            }

            function applyClassFilter() {
                const yearId = yearSelect ? String(yearSelect.value || '') : '';
                const filtered = classOptions.filter(item => item.value !== '' && (!yearId || String(item.year ||
                    '') === yearId));
                const teacherScoped = isTeacher ?
                    filtered.filter(item => teacherAllowedClassIds.includes(Number(item.value))) :
                    filtered;
                renderOptions(classSelect, teacherScoped, 'Select Class');
                if (classSelect && !classSelect.value && teacherScoped.length === 1) {
                    classSelect.value = teacherScoped[0].value;
                }
            }

            function applySectionFilter() {
                const classId = classSelect ? String(classSelect.value || '') : '';
                const yearId = yearSelect ? String(yearSelect.value || '') : '';
                const filtered = sectionOptions.filter(item => {
                    if (!item.value) return false;
                    if (classId && String(item.classId || '') !== classId) return false;
                    if (yearId && item.year && String(item.year) !== yearId) return false;
                    return true;
                });
                const teacherScoped = isTeacher ?
                    filtered.filter(item => teacherAllowedSectionIds.includes(Number(item.value))) :
                    filtered;
                renderOptions(sectionSelect, teacherScoped, 'Select Section');
                if (sectionSelect && !sectionSelect.value && teacherScoped.length === 1) {
                    sectionSelect.value = teacherScoped[0].value;
                }
            }

            function setAutoSubject() {
                const selectedClassId = classSelect ? String(classSelect.value || '') : '';
                const selectedSectionId = sectionSelect ? String(sectionSelect.value || '') : '';
                const selectedSubject = subjectSelect ? String(subjectSelect.value || '') : '';
                subjectSelect.innerHTML = '<option value="all_subjects">All Subjects</option>';
                if (!selectedClassId) return;

                const mappedSubjects = sectionSubjects
                    .filter(item =>
                        String(item.class_id) === selectedClassId &&
                        (!selectedSectionId || String(item.section_id) === selectedSectionId) &&
                        item.subject_name
                    )
                    .map(item => String(item.subject_name).trim())
                    .filter((name, index, arr) => name !== '' && arr.indexOf(name) === index)
                    .sort((a, b) => a.localeCompare(b));

                mappedSubjects.forEach(name => {
                    const opt = document.createElement('option');
                    opt.value = name;
                    opt.textContent = name;
                    subjectSelect.appendChild(opt);
                });

                if (mappedSubjects.includes(selectedSubject)) {
                    subjectSelect.value = selectedSubject;
                } else if (selectedSubject === 'all_subjects') {
                    subjectSelect.value = 'all_subjects';
                } else if (mappedSubjects.length === 1) {
                    subjectSelect.value = mappedSubjects[0];
                } else {
                    subjectSelect.value = 'all_subjects';
                }
            }

            function applyListSectionFilter() {
                if (!listClassFilter || !listSectionFilter) return;
                const selectedClass = String(listClassFilter.value || '');
                const filtered = listSectionOptions.filter(item => !item.value || !selectedClass || String(item
                    .classId || '') === selectedClass);
                renderOptions(listSectionFilter, filtered.filter(item => item.value), 'All Sections');
            }

            function applyExamListFilter() {
                if (examTable) {
                    examTable.draw();
                }
            }

            function initializeFormAutoSelection() {
                applyClassFilter();
                applySectionFilter();
                setAutoSubject();
            }

            if (classSelect) {
                classSelect.addEventListener('change', function() {
                    applySectionFilter();
                    setAutoSubject();
                });
            }

            if (yearSelect) {
                yearSelect.addEventListener('change', function() {
                    applyClassFilter();
                    applySectionFilter();
                    setAutoSubject();
                });
            }

            if (sectionSelect) {
                sectionSelect.addEventListener('change', setAutoSubject);
            }

            if (listClassFilter) {
                listClassFilter.addEventListener('change', function() {
                    applyListSectionFilter();
                    applyExamListFilter();
                });
            }

            if (listSectionFilter) {
                listSectionFilter.addEventListener('change', applyExamListFilter);
            }

            if (window.jQuery && $.fn.DataTable) {
                examTable = $('#exam-list-table').DataTable({
                    processing: true,
                    serverSide: true,
                    ajax: {
                        url: "{{ route($examDataRoute) }}",
                        data: function(d) {
                            d.class_id = listClassFilter ? listClassFilter.value : '';
                            d.section_id = listSectionFilter ? listSectionFilter.value : '';
                        }
                    },
                    columns: [{
                            data: 'name',
                            name: 'name'
                        },
                        {
                            data: 'class_section',
                            name: 'class_section',
                            orderable: false,
                            searchable: false
                        },
                        {
                            data: 'subject_name',
                            name: 'subject_name'
                        },
                        {
                            data: 'start_date_display',
                            name: 'start_date'
                        },
                        {
                            data: 'end_date_display',
                            name: 'end_date'
                        },
                        {
                            data: 'time_display',
                            name: 'time_display',
                            orderable: false,
                            searchable: false
                        },
                        {
                            data: 'room_no',
                            name: 'room_no'
                        },
                        {
                            data: 'status_badge',
                            name: 'status',
                            orderable: false,
                            searchable: false
                        },
                        {
                            data: 'action',
                            name: 'action',
                            orderable: false,
                            searchable: false
                        }
                    ]
                });
            }

            applyListSectionFilter();
            applyExamListFilter();
            initializeFormAutoSelection();

        });
    </script>
@endpush
