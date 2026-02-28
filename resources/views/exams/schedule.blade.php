@extends('layouts.admin')

@section('title', 'Exam Schedule')

@push('css')
    <link rel="stylesheet" href="{{ asset('css/exam-flow-modern.css') }}">
@endpush

@section('content')
    <div class="container-fluid py-4 exam-flow-modern">
        @php
            $sessionRole = strtolower((string) session('role'));
            $scheduleRoute = $sessionRole === 'teacher' ? 'teacher.exams.schedule' : 'exams.schedule';
            $examCreateRoute = $sessionRole === 'teacher' ? 'teacher.exams.type' : 'exams.createexam';
            $examMarksRoute = $sessionRole === 'teacher' ? 'teacher.exams.marks' : 'exams.marks';
            $examResultsRoute = $sessionRole === 'teacher' ? 'teacher.results.index' : 'results.index';
        @endphp
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0 flow-title">Exam Schedule</h5>
                <div class="flow-steps">
                    <a href="{{ route($examCreateRoute) }}" class="btn btn-sm btn-outline-primary">Exam Create</a>
                    <a href="{{ route($scheduleRoute) }}" class="btn btn-sm btn-primary">Exam Schedule</a>
                    @can('marks_entry')
                        <a href="{{ route($examMarksRoute) }}" class="btn btn-sm btn-outline-secondary">Marks Entry</a>
                    @endcan
                    @can('result_view')
                        <a href="{{ route($examResultsRoute) }}" class="btn btn-sm btn-outline-secondary">Results</a>
                    @endcan
                </div>
            </div>

            <div class="card-body">
                @if (!in_array($sessionRole, ['student', 'parent']))
                    <form id="scheduleFilterForm" action="{{ route($scheduleRoute) }}" method="GET"
                        class="row g-3 mb-4 align-items-end">
                        <div class="col-md-2 col-lg-2">
                            <label for="academic_year_id" class="form-label">Academic Year</label>
                            <select name="academic_year_id" id="academic_year_id" class="form-select">
                                <option value="">All Academic Years</option>
                                @foreach ($academicYears as $year)
                                    <option value="{{ $year->id }}"
                                        {{ isset($selectedAcademicYear) && $selectedAcademicYear == $year->id ? 'selected' : '' }}>
                                        {{ $year->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2 col-lg-2">
                            <label for="class_id" class="form-label">Class</label>
                            <select name="class_id" id="class_id" class="form-select" data-static-options="1">
                                <option value="">All Classes</option>
                                @foreach ($classes as $class)
                                    <option value="{{ $class->id }}"
                                        {{ isset($selectedClass) && (string) $selectedClass === (string) $class->id ? 'selected' : '' }}>
                                        {{ $class->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2 col-lg-2">
                            <label for="section_id" class="form-label">Section</label>
                            <select name="section_id" id="section_id" class="form-select" data-static-options="1">
                                <option value="">All Sections</option>
                                @foreach ($sections as $section)
                                    <option value="{{ $section->id }}" data-class="{{ $section->class_id }}"
                                        {{ isset($selectedSection) && (string) $selectedSection === (string) $section->id ? 'selected' : '' }}>
                                        {{ $section->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3 col-lg-3">
                            <label for="exam_id" class="form-label">Exam</label>
                            <select name="exam_id" id="exam_id" class="form-select">
                                <option value="">Select Exam</option>
                                @foreach ($examOptions ?? collect() as $opt)
                                    <option value="{{ $opt->id }}"
                                        {{ isset($selectedExam) && (string) $selectedExam === (string) $opt->id ? 'selected' : '' }}>
                                        {{ $opt->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3 col-lg-3">
                            <div class="p-3 rounded-3 border bg-light-subtle text-muted small">
                                Data will load only after selecting <strong>Class + Section + Exam</strong>.
                            </div>
                        </div>
                    </form>
                @endif
                <h5 class="mb-3">Exam List</h5>
                @if (!($showScheduleData ?? false) && !in_array($sessionRole, ['student', 'parent']))
                    <div class="text-center py-5 border rounded-3 bg-light-subtle">
                        <div class="fw-semibold mb-2">No data loaded</div>
                        <div class="text-muted">Please select class, section and exam to view schedule details.</div>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Exam Name</th>
                                    <th>Class & Section</th>
                                    <th>Subject Name</th>
                                    <th>Start Date</th>
                                    <th>End Date</th>
                                    <th>Time</th>
                                    <th>Room No</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($exams as $exam)
                                    <tr>
                                        <td>{{ $exam->name }}</td>
                                        <td>{{ $exam->class->name ?? '-' }}{{ $exam->section ? ' - ' . $exam->section->name : '' }}
                                        </td>
                                        <td>{{ $exam->subject_name }}</td>
                                        <td>{{ $exam->start_date?->format('Y-m-d') ?? '-' }}</td>
                                        <td>{{ $exam->end_date?->format('Y-m-d') ?? '-' }}</td>
                                        <td>
                                            @if ($exam->start_time)
                                                {{ \Carbon\Carbon::parse($exam->start_time)->format('h:i A') }} -
                                                {{ $exam->end_time ? \Carbon\Carbon::parse($exam->end_time)->format('h:i A') : '' }}
                                            @else
                                                -
                                            @endif
                                        </td>
                                        <td>{{ $exam->room_no ?? '-' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center text-muted">No exams found for selected
                                            filters.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            if (['student', 'parent'].includes("{{ $sessionRole }}")) return;

            const form = document.getElementById('scheduleFilterForm');
            if (!form) return;

            const classField = document.getElementById('class_id');
            const sectionField = document.getElementById('section_id');
            const yearField = document.getElementById('academic_year_id');
            const examField = document.getElementById('exam_id');

            const sectionOptions = sectionField ?
                Array.from(sectionField.options).map(opt => ({
                    value: opt.value,
                    text: opt.textContent,
                    classId: opt.getAttribute('data-class')
                })) :
                [];

            function renderSectionOptions(classId) {
                if (!sectionField) return;
                const previous = sectionField.value;
                sectionField.innerHTML = '<option value="">All Sections</option>';
                sectionOptions
                    .filter(opt => opt.value !== '' && (!classId || String(opt.classId || '') === String(classId)))
                    .forEach(opt => {
                        const el = document.createElement('option');
                        el.value = opt.value;
                        el.textContent = opt.text;
                        el.setAttribute('data-class', opt.classId || '');
                        sectionField.appendChild(el);
                    });
                if ([...sectionField.options].some(o => o.value === previous)) {
                    sectionField.value = previous;
                }
            }

            function filterSectionsByClass() {
                if (!classField || !sectionField) return;
                renderSectionOptions(classField.value || '');
            }

            if (yearField) {
                yearField.addEventListener('change', function() {
                    form.submit();
                });
            }

            if (classField) {
                classField.addEventListener('change', function() {
                    filterSectionsByClass();
                    if (examField) examField.value = '';
                    form.submit();
                });
            }

            if (sectionField) {
                sectionField.addEventListener('change', function() {
                    if (examField) examField.value = '';
                    form.submit();
                });
            }

            if (examField) {
                examField.addEventListener('change', function() {
                    form.submit();
                });
            }

            filterSectionsByClass();
        });
    </script>
@endpush
