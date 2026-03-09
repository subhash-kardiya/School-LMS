@extends('layouts.admin')

@section('title', 'Exam Schedule')

@push('css')
    <link rel="stylesheet" href="{{ asset('css/exam-flow-modern.css') }}">
    <style>
        .schedule-shell .schedule-filter-card {
            border: 1px solid #e7edf4;
            border-radius: 14px;
            background: linear-gradient(180deg, #ffffff 0%, #f8fbff 100%);
            box-shadow: 0 6px 20px rgba(15, 42, 80, 0.06);
        }

        .schedule-shell .schedule-table-wrap {
            border: 1px solid #e7edf4;
            border-radius: 12px;
            overflow: hidden;
        }

        .schedule-shell .schedule-empty {
            border: 1px dashed #cdd9e8;
            border-radius: 12px;
            background: #f8fbff;
        }

        .schedule-shell .filter-label {
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .08em;
            color: #5d6d82;
        }
    </style>
@endpush

@section('content')
    <div class="container-fluid py-4 exam-flow-modern schedule-shell res-shell">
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
                @include('results.partials.print-button')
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
                            <label for="exam_name" class="form-label">Exam</label>
                            <select name="exam_name" id="exam_name" class="form-select">
                                <option value="">Select Exam</option>
                                @foreach ($examOptions ?? collect() as $opt)
                                    <option value="{{ $opt }}"
                                        {{ isset($selectedExamName) && (string) $selectedExamName === (string) $opt ? 'selected' : '' }}>
                                        {{ $opt }}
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
                @elseif ($sessionRole === 'parent')
                    <div class="d-flex justify-content-end ">
                        <form action="{{ route($scheduleRoute) }}" method="GET"
                            class="row g-2 align-items-end w-100 w-lg-50" style="max-width:560px;"
                            id="studentParentExamFilterForm">
                            <div class="col-6">
                                <select name="child_id" id="child_id" class="form-select form-select-sm">
                                    <option value="">Select Child</option>
                                    @foreach ($parentChildren ?? collect() as $child)
                                        <option value="{{ $child->id }}"
                                            data-class="{{ $child->class_id }}"
                                            data-section="{{ $child->section_id }}"
                                            {{ (int) ($selectedChildId ?? 0) === (int) $child->id ? 'selected' : '' }}>
                                            {{ $child->student_name }} ({{ $child->class->name ?? '-' }} -
                                            {{ $child->section->name ?? '-' }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-6">
                                <select name="exam_name" id="exam_name" class="form-select form-select-sm"
                                    {{ empty($selectedChildId) ? 'disabled' : '' }}>
                                    <option value="">Select Exam</option>
                                    @foreach ($examOptions ?? collect() as $name)
                                        <option value="{{ $name }}"
                                            {{ (string) ($selectedExamName ?? '') === (string) $name ? 'selected' : '' }}>
                                            {{ $name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </form>
                    </div>
                @else
                    <div class="d-flex justify-content-end ">
                        <form action="{{ route($scheduleRoute) }}" method="GET"
                            class="row g-2 align-items-end w-100 w-lg-50" style="max-width:380px;"
                            id="studentParentExamFilterForm">
                            <div class="col-12">
                                <select name="exam_name" id="exam_name" class="form-select form-select-sm">
                                    <option value="">Select Exam</option>
                                    @foreach ($examOptions ?? collect() as $name)
                                        <option value="{{ $name }}"
                                            {{ (string) ($selectedExamName ?? '') === (string) $name ? 'selected' : '' }}>
                                            {{ $name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </form>
                    </div>
                @endif
                <h5 class="mb-3">Exam List</h5>
                @php
                    $sortedExams = collect($exams ?? collect())
                        ->sortBy(function ($exam) {
                            $date = $exam->start_date ? \Carbon\Carbon::parse($exam->start_date)->format('Y-m-d') : '9999-12-31';
                            $time = $exam->start_time ? \Carbon\Carbon::parse($exam->start_time)->format('H:i:s') : '23:59:59';
                            return $date . ' ' . $time;
                        })
                        ->values();

                    if (in_array($sessionRole, ['student', 'parent'], true)) {
                        $sortedExams = $sortedExams
                            ->unique(fn($exam) => $exam->start_date ? \Carbon\Carbon::parse($exam->start_date)->format('Y-m-d') : null)
                            ->values();
                    }
                @endphp
                <div class="table-responsive schedule-table-wrap">
                        <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Exam Name</th>
                                <th>Class & Section</th>
                                <th>Subject Name</th>
                                <th>Date</th>
                                <th>Time</th>
                                <th>Room No</th>
                            </tr>
                        </thead>
                        <tbody>
                            @if (!($showScheduleData ?? false))
                                <tr>
                                    <td colspan="6" class="text-center text-muted">
                                        @if (in_array($sessionRole, ['student', 'parent']))
                                            @if ($sessionRole === 'parent' && empty($selectedChildId))
                                                Please select child to view schedule details.
                                            @else
                                                Please select exam to view schedule details.
                                            @endif
                                        @else
                                            Please select class, section and exam to view schedule details.
                                        @endif
                                    </td>
                                </tr>
                            @else
                                @forelse($sortedExams as $exam)
                                    <tr>
                                        <td>{{ $exam->name }}</td>
                                        <td>{{ $exam->class->name ?? '-' }}{{ $exam->section ? ' - ' . $exam->section->name : '' }}
                                        </td>
                                        <td>{{ $exam->subject_name }}</td>
                                        <td>{{ $exam->start_date?->format('Y-m-d') ?? '-' }}</td>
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
                                        <td colspan="6" class="text-center text-muted">No exams found for selected
                                            filters.</td>
                                    </tr>
                                @endforelse
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            if (['student', 'parent'].includes("{{ $sessionRole }}")) {
                const examField = document.getElementById('exam_name');
                const childField = document.getElementById('child_id');
                const studentParentForm = document.getElementById('studentParentExamFilterForm');
                if (examField && studentParentForm) {
                    examField.addEventListener('change', function() {
                        studentParentForm.submit();
                    });
                }
                if (childField && studentParentForm) {
                    childField.addEventListener('change', function() {
                        if (examField) {
                            examField.value = '';
                        }
                        studentParentForm.submit();
                    });
                }
                return;
            }

            const form = document.getElementById('scheduleFilterForm');
            if (!form) return;

            const role = "{{ $sessionRole }}";
            const yearField = document.getElementById('academic_year_id');
            const classField = document.getElementById('class_id');
            const sectionField = document.getElementById('section_id');
            const examField = document.getElementById('exam_name');

            const sectionOptions = sectionField ?
                Array.from(sectionField.options).map(opt => ({
                    value: opt.value,
                    text: opt.textContent,
                    classId: opt.getAttribute('data-class')
                })) : [];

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

            if (classField) {
                classField.addEventListener('change', function() {
                    filterSectionsByClass();
                    if (examField) examField.value = '';
                    form.submit();
                });
            }

            if (sectionField) {
                sectionField.addEventListener('change', function() {
                    form.submit();
                });
            }

            if (yearField) {
                yearField.addEventListener('change', function() {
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
@include('results.partials.print-script')
