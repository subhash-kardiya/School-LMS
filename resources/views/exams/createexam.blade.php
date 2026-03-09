@extends('layouts.admin')

@section('title', 'Create Exam')

@push('css')
    <link rel="stylesheet" href="{{ asset('css/exam-flow-modern.css') }}">
    <style>
        .exam-flow-modern #exam-list-table {
            font-size: 0.92rem;
        }

        .exam-flow-modern #exam-list-table thead th {
            font-size: 0.72rem;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            padding: 0.7rem 0.65rem;
            white-space: nowrap;
        }

        .exam-flow-modern #exam-list-table tbody td {
            padding: 0.62rem 0.65rem;
            vertical-align: middle;
        }

        .exam-flow-modern #exam-list-table th:last-child,
        .exam-flow-modern #exam-list-table td:last-child {
            min-width: 140px;
            white-space: nowrap;
        }

        .exam-flow-modern #exam-list-table td:last-child form {
            display: inline-block;
            margin: 0;
        }

        .exam-flow-modern #exam-list-table td:last-child .btn {
            padding: 0.3rem 0.5rem;
            line-height: 1.1;
        }
    </style>
@endpush

@section('content')
    <div class="container-fluid py-4 exam-flow-modern">
        @php
            $isTeacher =
                request()->routeIs('teacher.*') ||
                str_starts_with((string) request()->path(), 'teacher/');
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
        @if ($errors->any())
            <div class="alert alert-danger mb-3">
                Please fix the highlighted fields and try again.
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
                    <form id="examCreateForm" action="{{ route($examStoreRoute) }}" method="POST" novalidate>
                        @csrf
                        <div class="row g-4">

                            {{-- Exam Name --}}
                            <div class="col-md-6">
                                <label class="form-label">Exam Name</label>
                                <select name="name" class="form-select shadow-sm @error('name') is-invalid @enderror" required>
                                    <option value="">Select Exam Type</option>
                                    <option value="Mid Term" {{ old('name') === 'Mid Term' ? 'selected' : '' }}>Mid Term
                                    </option>
                                    <option value="Preliminary Exam"
                                        {{ old('name') === 'Preliminary Exam' ? 'selected' : '' }}>Preliminary Exam
                                    </option>
                                    <option value="Final Exam" {{ old('name') === 'Final Exam' ? 'selected' : '' }}>Final
                                        Exam</option>
                                </select>
                                @error('name')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- Academic Year --}}
                            <div class="col-md-6">
                                <label class="form-label">Academic Year</label>
                                <select name="academic_year_id" class="form-select shadow-sm @error('academic_year_id') is-invalid @enderror" required>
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
                                @error('academic_year_id')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- Class --}}
                            <div class="col-md-6">
                                <label class="form-label">Class</label>
                                <select name="class_id" class="form-select shadow-sm @error('class_id') is-invalid @enderror" data-static-options="1" required>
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
                                @error('class_id')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- Section --}}
                            <div class="col-md-6">
                                <label class="form-label">Section</label>
                                <select name="section_id" class="form-select shadow-sm @error('section_id') is-invalid @enderror" data-static-options="1">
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
                                @error('section_id')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Subject Name</label>
                                <select name="subject_name" class="form-select shadow-sm @error('subject_name') is-invalid @enderror" required>
                                    <option value="">Select Subject name</option>
                                    {{-- Subjects will be populated via JavaScript --}}
                                </select>
                                @error('subject_name')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- Start Date --}}
                            <div class="col-md-6">
                                <label class="form-label">Start Date</label>
                                <input type="date" name="start_date"
                                    class="form-control shadow-sm @error('start_date') is-invalid @enderror"
                                    value="{{ old('start_date') }}" required>
                                @error('start_date')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- End Date --}}
                            <div class="col-md-6">
                                <label class="form-label">End Date</label>
                                <input type="date" name="end_date"
                                    class="form-control shadow-sm @error('end_date') is-invalid @enderror"
                                    value="{{ old('end_date') }}" required>
                                @error('end_date')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- Time --}}
                            <div class="col-md-6">
                                <label class="form-label">Time</label>
                                <input type="time" name="start_time"
                                    class="form-control shadow-sm @error('start_time') is-invalid @enderror"
                                    value="{{ old('start_time') }}" required>
                                @error('start_time')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">End Time</label>
                                <input type="time" name="end_time"
                                    class="form-control shadow-sm @error('end_time') is-invalid @enderror"
                                    value="{{ old('end_time') }}" required>
                                @error('end_time')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Room No</label>
                                <select name="room_no" class="form-select shadow-sm @error('room_no') is-invalid @enderror" required>
                                    <option value="">Select Room</option>
                                    @isset($rooms)
                                        @foreach($rooms as $room)
                                            <option value="{{ $room->name }}" {{ old('room_no') == $room->name ? 'selected' : '' }}>
                                                {{ $room->name }}
                                            </option>
                                        @endforeach
                                    @endisset
                                </select>
                                @error('room_no')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- Total Mark --}}
                            <div class="col-md-6">
                                <label class="form-label">Total Marks</label>
                                <input type="number" name="total_mark"
                                    class="form-control shadow-sm @error('total_mark') is-invalid @enderror"
                                    value="{{ old('total_mark', 100) }}" required>
                                @error('total_mark')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- Passing Mark --}}
                            <div class="col-md-6">
                                <label class="form-label">Passing Marks</label>
                                <input type="number" name="passing_mark"
                                    class="form-control shadow-sm @error('passing_mark') is-invalid @enderror"
                                    value="{{ old('passing_mark', 33) }}" required>
                                @error('passing_mark')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- Status --}}
                            <div class="col-md-12">
                                <label class="form-label">Status</label>
                                <select name="status" class="form-select shadow-sm @error('status') is-invalid @enderror" required>
                                    <option value="1" {{ old('status', '1') == '1' ? 'selected' : '' }}>Active</option>
                                    <option value="0" {{ old('status') == '0' ? 'selected' : '' }}>Inactive</option>
                                </select>
                                @error('status')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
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
                                style="min-width: 180px;" disabled>
                                <option value="">Select Class First</option>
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
            const roomInput = document.querySelector('input[name="room_no"]');
            const examForm = document.getElementById('examCreateForm');
            const sectionSubjects = @json($sectionSubjects ?? []);
            const subjectCatalog = @json(($subjects ?? collect())->map(fn($s) => ['id' => $s->id, 'name' => $s->name, 'class_id' => $s->class_id])->values()->all());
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
            }

            function setAutoSubject(forceFirst = false) {
                const selectedClassId = classSelect ? String(classSelect.value || '') : '';
                const selectedSectionId = sectionSelect ? String(sectionSelect.value || '') : '';
                const selectedSubject = subjectSelect ? String(subjectSelect.value || '') : '';
                subjectSelect.innerHTML = '<option value="">Select Subject name</option>';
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

                const fallbackSubjects = subjectCatalog
                    .filter(item => String(item.class_id) === selectedClassId && item.name)
                    .map(item => String(item.name).trim())
                    .filter((name, index, arr) => name !== '' && arr.indexOf(name) === index)
                    .sort((a, b) => a.localeCompare(b));

                const finalSubjects = mappedSubjects.length > 0 ? mappedSubjects : fallbackSubjects;

                finalSubjects.forEach(name => {
                    const opt = document.createElement('option');
                    opt.value = name;
                    opt.textContent = name;
                    subjectSelect.appendChild(opt);
                });

                if (forceFirst && finalSubjects.length > 0) {
                    subjectSelect.value = finalSubjects[0];
                } else if (finalSubjects.includes(selectedSubject)) {
                    subjectSelect.value = selectedSubject;
                } else if (finalSubjects.length > 0) {
                    subjectSelect.value = finalSubjects[0];
                } else {
                    subjectSelect.value = '';
                }
            }

            function setAutoRoom() {
                if (!roomInput) return;

                const selectedClassId = classSelect ? String(classSelect.value || '') : '';
                const selectedSectionId = sectionSelect ? String(sectionSelect.value || '') : '';
                const selectedSubject = subjectSelect ? String(subjectSelect.value || '') : '';

                if (!selectedClassId || !selectedSectionId) {
                    roomInput.value = '';
                    return;
                }

                const normalizedSubject = selectedSubject.toLowerCase().trim();
                const roomBySubject = sectionSubjects.find(item =>
                    String(item.class_id) === selectedClassId &&
                    String(item.section_id) === selectedSectionId &&
                    String(item.subject_name || '').toLowerCase().trim() === normalizedSubject &&
                    String(item.room_name || '').trim() !== ''
                );

                const roomFallback = sectionSubjects.find(item =>
                    String(item.class_id) === selectedClassId &&
                    String(item.section_id) === selectedSectionId &&
                    String(item.room_name || '').trim() !== ''
                );

                const selectedRoom = (roomBySubject && roomBySubject.room_name) ||
                    (roomFallback && roomFallback.room_name) || '';

                roomInput.value = selectedRoom;
            }

            function applyListSectionFilter() {
                if (!listClassFilter || !listSectionFilter) return;
                const selectedClass = String(listClassFilter.value || '');
                const previousSection = listSectionFilter.value;

                if (!selectedClass) {
                    listSectionFilter.disabled = true;
                    renderOptions(listSectionFilter, [], 'Select Class First');
                    listSectionFilter.value = '';
                    return;
                }

                const filtered = listSectionOptions.filter(item => !item.value || String(item.classId || '') ===
                    selectedClass);
                listSectionFilter.disabled = false;
                renderOptions(listSectionFilter, filtered.filter(item => item.value), 'All Sections');

                if (selectedClass && filtered.some(o => o.value === previousSection)) {
                    listSectionFilter.value = previousSection;
                } else {
                    listSectionFilter.value = '';
                }
            }

            function applyExamListFilter() {
                if (examTable) {
                    // Class/section filter should be authoritative; clear any lingering text search.
                    examTable.search('');
                    const tableSearchInput = document.querySelector('#exam-list-table_filter input[type="search"]');
                    if (tableSearchInput) {
                        tableSearchInput.value = '';
                    }
                    examTable.ajax.reload(null, true);
                }
            }

            function initializeFormAutoSelection() {
                applyClassFilter();
                applySectionFilter();
                setAutoSubject();
                setAutoRoom();
            }


            const startDateInput = document.querySelector('input[name="start_date"]');
            const endDateInput = document.querySelector('input[name="end_date"]');
            const startTimeInput = document.querySelector('input[name="start_time"]');
            const endTimeInput = document.querySelector('input[name="end_time"]');
            const roomSelect = document.querySelector('select[name="room_no"]');

            function fetchAvailableRooms() {
                const startDate = startDateInput ? startDateInput.value : '';
                const endDate = endDateInput ? endDateInput.value : '';
                const startTime = startTimeInput ? startTimeInput.value : '';
                const endTime = endTimeInput ? endTimeInput.value : '';

                if (startDate && endDate && startTime && endTime) {
                    const originalRoom = roomSelect.value;
                    roomSelect.innerHTML = '<option value="">Loading available rooms...</option>';
                    roomSelect.disabled = true;

                    fetch(`{{ route('exams.available_rooms') }}?start_date=${startDate}&end_date=${endDate}&start_time=${startTime}&end_time=${endTime}`)
                        .then(response => response.json())
                        .then(rooms => {
                            roomSelect.innerHTML = '<option value="">Select Room</option>';
                            rooms.forEach(room => {
                                const opt = document.createElement('option');
                                opt.value = room.name;
                                opt.textContent = room.name;
                                roomSelect.appendChild(opt);
                            });
                            roomSelect.disabled = false;
                            if (rooms.some(r => r.name === originalRoom)) {
                                roomSelect.value = originalRoom;
                            }
                        })
                        .catch(err => {
                            console.error('Error fetching rooms:', err);
                            roomSelect.innerHTML = '<option value="">Error loading rooms</option>';
                            roomSelect.disabled = false;
                        });
                }
            }

            [startDateInput, endDateInput, startTimeInput, endTimeInput].forEach(input => {
                if (input) {
                    input.addEventListener('change', fetchAvailableRooms);
                }
            });

            const sequentialFields = [
                document.querySelector('select[name="name"]'),
                document.querySelector('select[name="academic_year_id"]'),
                document.querySelector('select[name="class_id"]'),
                document.querySelector('select[name="section_id"]'),
                document.querySelector('select[name="subject_name"]'),
                startDateInput,
                endDateInput,
                startTimeInput,
                endTimeInput,
                roomSelect,
                document.querySelector('input[name="total_mark"]'),
                document.querySelector('input[name="passing_mark"]'),
                document.querySelector('select[name="status"]')
            ].filter(el => el !== null);

            function updateSequentialFields() {
                let allPreviousFilled = true;
                sequentialFields.forEach((field, index) => {
                    if (index === 0) {
                        field.disabled = false;
                    } else {
                        field.disabled = !allPreviousFilled;
                    }

                    // Check if current field is filled to determine next field's state
                    // section_id is nullable in backend, but we treat it as sequential step
                    const val = field.value ? String(field.value).trim() : '';
                    if (val === '') {
                        allPreviousFilled = false;
                    }
                });
            }

            sequentialFields.forEach(field => {
                field.addEventListener('change', updateSequentialFields);
                field.addEventListener('input', updateSequentialFields);
            });

            if (classSelect) {
                classSelect.addEventListener('change', function() {
                    applySectionFilter();
                    setAutoSubject(true);
                    setAutoRoom();
                    updateSequentialFields();
                });
            }

            if (yearSelect) {
                yearSelect.addEventListener('change', function() {
                    applyClassFilter();
                    applySectionFilter();
                    setAutoSubject();
                    setAutoRoom();
                    updateSequentialFields();
                });
            }

            if (sectionSelect) {
                sectionSelect.addEventListener('change', function() {
                    setAutoSubject(true);
                    setAutoRoom();
                    updateSequentialFields();
                });
            }

            if (subjectSelect) {
                subjectSelect.addEventListener('change', () => {
                   setAutoRoom();
                   updateSequentialFields();
                });
            }

            // Validation UI follows master-module pattern:
            // server-side error blocks + is-invalid classes in Blade.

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
                    dom: 'lfrtip',
                    paging: true,
                    lengthChange: true,
                    pageLength: 20,
                    stateSave: false,
                    ajax: {
                        url: "{{ route($examDataRoute) }}",
                        type: "GET",
                        data: function(d) {
                            d.class_id = listClassFilter ? listClassFilter.value : '';
                            d.section_id = listSectionFilter ? listSectionFilter.value : '';
                            d._t = Date.now(); // avoid stale cached responses on rapid filter changes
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
            initializeFormAutoSelection();
            updateSequentialFields();

        });
    </script>
@endpush
