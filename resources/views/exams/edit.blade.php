@extends('layouts.admin')

@section('title', 'Edit Exam')

@section('content')
<div class="container-fluid py-4">
    @php
        $flashError = session('error');
        $formErrors = $errors->all();
        if ($flashError) {
            $formErrors = array_values(array_filter($formErrors, function ($msg) use ($flashError) {
                return $msg !== $flashError;
            }));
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
            <h5 class="mb-0">Edit Exam</h5>
            <a href="{{ route('exams.createexam') }}" class="btn btn-sm btn-secondary">Back</a>
        </div>

        <div class="card-body">
            <form action="{{ route('exams.update', $exam->id) }}" method="POST" novalidate>
                @csrf
                @method('PUT')  

                <div class="row g-4">

                    {{-- Exam Name --}}
                    <div class="col-md-6">
                        <label class="form-label">Exam Name</label>
                        <select name="name" class="form-select shadow-sm @error('name') is-invalid @enderror">
                            <option value="">Select Exam Type</option>
                            <option value="Mid Term" {{ old('name', $exam->name) === 'Mid Term' ? 'selected' : '' }}>Mid Term</option>
                            <option value="Preliminary Exam" {{ old('name', $exam->name) === 'Preliminary Exam' ? 'selected' : '' }}>Preliminary Exam</option>
                            <option value="Final Exam" {{ old('name', $exam->name) === 'Final Exam' ? 'selected' : '' }}>Final Exam</option>
                        </select>
                        @error('name')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Academic Year --}}
                    <div class="col-md-6">
                        <label class="form-label">Academic Year</label>
                        <select name="academic_year_id" class="form-select shadow-sm @error('academic_year_id') is-invalid @enderror">
                            <option value="">Select Academic Year</option>
                            @foreach($academicYears as $year)
                                <option value="{{ $year->id }}" {{ (string) old('academic_year_id', $exam->academic_year_id) === (string) $year->id ? 'selected' : '' }}>{{ $year->name }}</option>
                            @endforeach
                        </select>
                        @error('academic_year_id')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Class --}}
                    <div class="col-md-6">
                        <label class="form-label">Class</label>
                        <select name="class_id" class="form-select shadow-sm @error('class_id') is-invalid @enderror">
                            <option value="">Select Class</option>
                            @foreach($classes as $class)
                                <option value="{{ $class->id }}" data-year="{{ $class->academic_year_id }}" {{ (string) old('class_id', $exam->class_id) === (string) $class->id ? 'selected' : '' }}>{{ $class->name }}</option>
                            @endforeach
                        </select>
                        @error('class_id')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Section --}}
                    <div class="col-md-6">
                        <label class="form-label">Section</label>
                        <select name="section_id" class="form-select shadow-sm @error('section_id') is-invalid @enderror">
                            <option value="">Select Section</option>
                            @foreach($sections as $section)
                                <option value="{{ $section->id }}" data-class="{{ $section->class_id }}" data-year="{{ $section->class->academic_year_id ?? '' }}" {{ (string) old('section_id', $exam->section_id) === (string) $section->id ? 'selected' : '' }}>{{ $section->name }}</option>
                            @endforeach
                        </select>
                        @error('section_id')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>
                     
                    <div class="col-md-6">
                        <label class="form-label">Subject Name (Optional)</label>
                        <select name="subject_name" class="form-select shadow-sm @error('subject_name') is-invalid @enderror" data-current="{{ old('subject_name', $exam->subject_name) }}">
                            <option value="all_subjects" {{ old('subject_name', $exam->subject_name) === 'all_subjects' || old('subject_name', $exam->subject_name) === 'All Subjects' ? 'selected' : '' }}>
                                All Subjects
                            </option>
                        </select>x1
                        @error('subject_name')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>
                  


                    {{-- Start Date --}}
                    <div class="col-md-6">
                        <label class="form-label">Start Date</label>
                        <input type="date" name="start_date" class="form-control shadow-sm @error('start_date') is-invalid @enderror" value="{{ old('start_date', $exam->start_date->format('Y-m-d')) }}">
                        @error('start_date')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- End Date --}}
                    <div class="col-md-6">
                        <label class="form-label">End Date</label>
                        <input type="date" name="end_date" class="form-control shadow-sm @error('end_date') is-invalid @enderror" value="{{ old('end_date', $exam->end_date->format('Y-m-d')) }}">
                        @error('end_date')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Time --}}
                    <div class="col-md-6">
                        <label class="form-label">Start Time</label>
                        <input type="time" name="start_time" class="form-control shadow-sm @error('start_time') is-invalid @enderror" value="{{ old('start_time', $exam->start_time ? \Carbon\Carbon::parse($exam->start_time)->format('H:i') : '') }}">
                        @error('start_time')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">End Time</label>
                        <input type="time" name="end_time" class="form-control shadow-sm @error('end_time') is-invalid @enderror" value="{{ old('end_time', $exam->end_time ? \Carbon\Carbon::parse($exam->end_time)->format('H:i') : '') }}">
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
                                    <option value="{{ $room->name }}" {{ old('room_no', $exam->room_no) == $room->name ? 'selected' : '' }}>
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
                        <input type="number" name="total_mark" class="form-control shadow-sm @error('total_mark') is-invalid @enderror" value="{{ old('total_mark', $exam->total_mark) }}">
                        @error('total_mark')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Passing Mark --}}
                    <div class="col-md-6">
                        <label class="form-label">Passing Marks</label>
                        <input type="number" name="passing_mark" class="form-control shadow-sm @error('passing_mark') is-invalid @enderror" value="{{ old('passing_mark', $exam->passing_mark) }}">
                        @error('passing_mark')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Status --}}
                    <div class="col-md-12">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select shadow-sm @error('status') is-invalid @enderror">
                            <option value="1" {{ (string) old('status', $exam->status) === '1' ? 'selected' : '' }}>Active</option>
                            <option value="0" {{ (string) old('status', $exam->status) === '0' ? 'selected' : '' }}>Inactive</option>
                        </select>
                        @error('status')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                </div>

                <div class="mt-4 d-flex justify-content-end">
                    <button type="submit" class="btn btn-primary-fancy px-5">Update Exam</button>
                </div>

            </form>
        </div>
    </div>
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
        const currentSubject = subjectSelect ? (subjectSelect.dataset.current || '') : '';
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
            const filtered = classOptions.filter(item => item.value !== '' && (!yearId || String(item.year || '') === yearId));
            renderOptions(classSelect, filtered, 'Select Class');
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
            renderOptions(sectionSelect, filtered, 'Select Section');
        }

        function setAutoSubject() {
            const selectedClassId = classSelect ? String(classSelect.value || '') : '';
            const selectedSectionId = sectionSelect ? String(sectionSelect.value || '') : '';

            subjectSelect.innerHTML = '<option value="all_subjects">All Subjects</option>';

            if (!selectedClassId) {
                return;
            }

            const mappedSubjects = sectionSubjects
                .filter(item =>
                    String(item.class_id) === String(selectedClassId) &&
                    (!selectedSectionId || String(item.section_id) === String(selectedSectionId)) &&
                    item.subject_name
                )
                .map(item => String(item.subject_name).trim())
                .filter((name, index, arr) => name !== '' && arr.indexOf(name) === index)
                .sort((a, b) => a.localeCompare(b));

            if (!mappedSubjects.length) {
                return;
            }

            const preferredSubject = (typeof currentSubject !== 'undefined' && currentSubject) ? currentSubject : 'all_subjects';

            mappedSubjects.forEach(subjectName => {
                const option = document.createElement('option');
                option.value = subjectName;
                option.textContent = subjectName;
                option.selected = (subjectName === preferredSubject);
                subjectSelect.appendChild(option);
            });

            if (preferredSubject === 'all_subjects' || preferredSubject === 'All Subjects') {
                subjectSelect.value = 'all_subjects';
            }
        }

        const startDateInput = document.querySelector('input[name="start_date"]');
        const endDateInput = document.querySelector('input[name="end_date"]');
        const startTimeInput = document.querySelector('input[name="start_time"]');
        const endTimeInput = document.querySelector('input[name="end_time"]');
        const roomSelect = document.querySelector('select[name="room_no"]');
        const examId = "{{ $exam->id }}";

        function fetchAvailableRooms() {
            const startDate = startDateInput ? startDateInput.value : '';
            const endDate = endDateInput ? endDateInput.value : '';
            const startTime = startTimeInput ? startTimeInput.value : '';
            const endTime = endTimeInput ? endTimeInput.value : '';

            if (startDate && endDate && startTime && endTime) {
                const originalRoom = roomSelect.value;
                roomSelect.innerHTML = '<option value="">Loading available rooms...</option>';
                roomSelect.disabled = true;

                fetch(`{{ route('exams.available_rooms') }}?start_date=${startDate}&end_date=${endDate}&start_time=${startTime}&end_time=${endTime}&ignore_exam_id=${examId}`)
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

        applyClassFilter();
        applySectionFilter();
        setAutoSubject();
    });
</script>
@endpush



