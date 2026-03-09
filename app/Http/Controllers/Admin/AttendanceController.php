<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\AcademicYear;
use App\Models\Classes;
use App\Models\Section;
use App\Models\Student;
use App\Models\ParentModel;
use App\Models\TeacherMapping;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

class AttendanceController extends Controller
{
    private function resolveSelectedParentStudent(Collection $children, ?int $requestedStudentId = null): ?Student
    {
        $selectedId = $requestedStudentId ?: (int) session('selected_parent_child_id', 0);
        $student = $selectedId > 0 ? $children->firstWhere('id', $selectedId) : null;

        if (!$student) {
            $student = $children->first();
        }

        if ($student) {
            session(['selected_parent_child_id' => (int) $student->id]);
        }

        return $student;
    }

    private function activeAcademicYearId(): ?int
    {
        $activeYearId = AcademicYear::query()
            ->where('is_active', 1)
            ->value('id');

        if ($activeYearId) {
            return (int) $activeYearId;
        }

        $sessionYearId = (int) (session('selected_academic_year_id') ?? 0);
        return $sessionYearId > 0 ? $sessionYearId : null;
    }

    private function applyStudentOrdering(Builder $query): Builder
    {
        // Keep numeric roll numbers in natural order, then fallback to lexical roll/name.
        return $query
            ->orderByRaw("CASE WHEN roll_no REGEXP '^[0-9]+$' THEN CAST(roll_no AS UNSIGNED) ELSE 999999 END ASC")
            ->orderBy('roll_no')
            ->orderBy('student_name');
    }

    private function canPermission(string $permission): bool
    {
        $user = Auth::user();
        if (!$user || !method_exists($user, 'hasPermission')) {
            return false;
        }
        return $user->hasPermission($permission);
    }

    private function isTeacher($user): bool
    {
        return $user && method_exists($user, 'hasRole') && $user->hasRole('teacher');
    }

    private function isStudent($user): bool
    {
        return $user && method_exists($user, 'hasRole') && $user->hasRole('student');
    }

    private function isParent($user): bool
    {
        return $user && method_exists($user, 'hasRole') && $user->hasRole('parent');
    }

    private function getTeacherSections($teacherId): Collection
    {
        $activeYearId = $this->activeAcademicYearId();
        return Section::whereIn('id', TeacherMapping::where('teacher_id', $teacherId)->pluck('section_id'))
            ->with('class')
            ->whereHas('class', function($q) {
                $q->when($this->activeAcademicYearId(), function($sq) {
                    $sq->where('academic_year_id', $this->activeAcademicYearId());
                });
            })
            ->get();
    }

    private function monthContext(int $month, int $year): array
    {
        $start = Carbon::createFromDate($year, $month, 1)->startOfMonth();
        $days = [];
        for ($day = 1; $day <= $start->daysInMonth; $day++) {
            $date = $start->copy()->day($day);
            $days[] = [
                'day' => $day,
                'date' => $date->toDateString(),
                'label' => $date->format('d M'),
                'isWeekend' => $date->isSunday(),
                'isToday' => $date->isToday(),
            ];
        }
        return [
            'start' => $start,
            'end' => $start->copy()->endOfMonth(),
            'days' => $days,
        ];
    }

    private function resolveAcademicYearIdByClass(?int $classId): ?int
    {
        if (!$classId) {
            return null;
        }

        $yearId = Classes::whereKey($classId)->value('academic_year_id');

        return $yearId !== null ? (int) $yearId : null;
    }

    private function resolveAttendanceAcademicYearForStudent(Student $student): ?int
    {
        // Promotion usually updates class/section first; derive year from class to avoid stale student year.
        $classBasedYearId = $this->resolveAcademicYearIdByClass((int) ($student->class_id ?? 0));

        if ($classBasedYearId) {
            return $classBasedYearId;
        }

        $studentYearId = (int) ($student->academic_year_id ?? 0);

        return $studentYearId > 0 ? $studentYearId : null;
    }

    private function preferredAcademicYearIdForStudent(Student $student): ?int
    {
        $selectedYearId = (int) (session('selected_academic_year_id') ?? 0);
        if ($selectedYearId > 0) {
            return $selectedYearId;
        }

        return $this->resolveAttendanceAcademicYearForStudent($student);
    }

    private function buildMonthlyData(
        Collection $students,
        int $month,
        int $year,
        ?int $academicYearId = null,
        ?int $classId = null,
        ?int $sectionId = null
    ): array
    {
        $context = $this->monthContext($month, $year);
        $start = $context['start'];
        $end = $context['end'];
        $attendanceMap = [];
        $counts = [
            'present' => 0,
            'absent' => 0,
        ];

        if ($students->isNotEmpty()) {
            $records = Attendance::whereBetween('date', [$start->toDateString(), $end->toDateString()])
                ->whereIn('student_id', $students->pluck('id'))
                ->when($academicYearId, function ($q) use ($academicYearId) {
                    $q->where('academic_year_id', $academicYearId);
                })
                ->when($classId, function ($q) use ($classId) {
                    $q->where('class_id', $classId);
                })
                ->when($sectionId, function ($q) use ($sectionId) {
                    $q->where('section_id', $sectionId);
                })
                ->get();

            foreach ($records as $record) {
                $attendanceMap[$record->student_id][$record->date] = $record->status;
                if (isset($counts[$record->status])) {
                    $counts[$record->status]++;
                }
            }
        }

        return [
            'days' => $context['days'],
            'start' => $start,
            'end' => $end,
            'attendanceMap' => $attendanceMap,
            'counts' => $counts,
        ];
    }

    private function buildDailyCounts(
        Collection $students,
        string $date,
        ?int $academicYearId = null,
        ?int $classId = null,
        ?int $sectionId = null
    ): array {
        $counts = [
            'present' => 0,
            'absent' => 0,
        ];

        if ($students->isEmpty()) {
            return $counts;
        }

        $records = Attendance::query()
            ->whereDate('date', $date)
            ->whereIn('student_id', $students->pluck('id'))
            ->when($academicYearId, function ($q) use ($academicYearId) {
                $q->where('academic_year_id', $academicYearId);
            })
            ->when($classId, function ($q) use ($classId) {
                $q->where('class_id', $classId);
            })
            ->when($sectionId, function ($q) use ($sectionId) {
                $q->where('section_id', $sectionId);
            })
            ->get(['status']);

        foreach ($records as $record) {
            if (isset($counts[$record->status])) {
                $counts[$record->status]++;
            }
        }

        return $counts;
    }

    private function getStudentsForAttendanceReport(
        ?int $classId,
        ?int $sectionId,
        ?int $academicYearId = null
    ): Collection {
        if (!$classId || !$sectionId) {
            return collect();
        }

        // Prefer student IDs from attendance records for the selected year/class/section.
        // This keeps historical visibility intact even after promotion changes class/section on students.
        $historicalStudentIds = Attendance::query()
            ->where('class_id', $classId)
            ->where('section_id', $sectionId)
            ->when($academicYearId, function ($q) use ($academicYearId) {
                $q->where('academic_year_id', $academicYearId);
            })
            ->distinct()
            ->pluck('student_id');

        if ($historicalStudentIds->isNotEmpty()) {
            return $this->applyStudentOrdering(
                Student::query()->whereIn('id', $historicalStudentIds)
            )->get();
        }

        // If no historical attendance exists yet, use current active students for new marking.
        return $this->applyStudentOrdering(
            Student::query()
                ->where('class_id', $classId)
                ->where('section_id', $sectionId)
                ->when($academicYearId, function ($q) use ($academicYearId) {
                    $q->where('academic_year_id', $academicYearId);
                })
                ->where('status', 1)
        )->get();
    }

    public function markForm(Request $request)
    {
        if (!$this->canPermission('attendance_mark')) {
            abort(403, 'Unauthorized access');
        }

        $request->validate([
            'month' => 'nullable|integer|min:1|max:12',
            'year' => 'nullable|integer|min:2000|max:2100',
            'class_id' => 'nullable|exists:classes,id',
            'section_id' => 'nullable|exists:sections,id',
        ]);

        $user = Auth::user();
        $month = (int) $request->get('month', Carbon::today()->month);
        $year = (int) $request->get('year', Carbon::today()->year);
        $selectedClass = $request->get('class_id');
        $selectedSection = $request->get('section_id');

        if ($this->isTeacher($user)) {
            $sections = $this->getTeacherSections($user->id);
            $classes = $sections->pluck('class')->filter()->unique('id')->values();
        } else {
            $activeYearId = $this->activeAcademicYearId();
            $classes = Classes::with('sections')
                ->when($activeYearId, function($q) use ($activeYearId) {
                    $q->where('academic_year_id', $activeYearId);
                })
                ->get();
            $sections = Section::whereHas('class', function($q) use ($activeYearId) {
                $q->when($activeYearId, function($sq) use ($activeYearId) {
                    $sq->where('academic_year_id', $activeYearId);
                });
            })->get();
        }

        if (!$selectedClass && $classes->isNotEmpty()) {
            $defaultClass = $classes->firstWhere('name', 'Class 1') ?? $classes->firstWhere('id', 1) ?? $classes->first();
            $selectedClass = $defaultClass?->id;
        }

        if (!$selectedSection && $selectedClass) {
            $preferredSection = $sections
                ->where('class_id', $selectedClass)
                ->firstWhere('name', 'A');
            $selectedSection = $preferredSection?->id
                ?? $sections->where('class_id', $selectedClass)->first()?->id;
        }

        $academicYearId = $this->resolveAcademicYearIdByClass($selectedClass ? (int) $selectedClass : null);
        $students = $this->getStudentsForAttendanceReport(
            $selectedClass ? (int) $selectedClass : null,
            $selectedSection ? (int) $selectedSection : null,
            $academicYearId
        );
        $monthlyData = $this->buildMonthlyData(
            $students,
            $month,
            $year,
            $academicYearId,
            $selectedClass ? (int) $selectedClass : null,
            $selectedSection ? (int) $selectedSection : null
        );
        $dailyCounts = $this->buildDailyCounts(
            $students,
            Carbon::today()->toDateString(),
            $academicYearId,
            $selectedClass ? (int) $selectedClass : null,
            $selectedSection ? (int) $selectedSection : null
        );
        $presentCount = (int) ($monthlyData['counts']['present'] ?? 0);
        $absentCount = (int) ($monthlyData['counts']['absent'] ?? 0);
        $markedCount = $presentCount + $absentCount;
        $percent = $markedCount > 0 ? round(($presentCount / $markedCount) * 100, 1) : 0;

        // override using daily totals so the percent card matches
        $presentCount = (int) ($dailyCounts['present'] ?? 0);
        $absentCount = (int) ($dailyCounts['absent'] ?? 0);
        $markedCount = $presentCount + $absentCount;
        $percent = $markedCount > 0 ? round(($presentCount / $markedCount) * 100, 1) : 0;

        return view('attendance.mark', compact(
            'classes',
            'sections',
            'students',
            'selectedClass',
            'selectedSection',
            'month',
            'year',
            'monthlyData',
            'dailyCounts',
            'percent'
        ));
    }

    public function markSave(Request $request)
    {
        if (!$this->canPermission('attendance_mark')) {
            abort(403, 'Unauthorized access');
        }

        $request->validate([
            'class_id' => 'required|exists:classes,id',
            'section_id' => 'required|exists:sections,id',
            'date' => 'required|date',
            'attendance' => 'required|array',
            'attendance.*' => 'required|in:present,absent',
        ]);

        $classId = (int) $request->class_id;
        $sectionId = (int) $request->section_id;
        $date = Carbon::parse($request->date)->toDateString();
        $class = Classes::findOrFail($classId);
        $academicYearId = (int) ($class->academic_year_id ?? 0);

        if ($academicYearId <= 0) {
            throw ValidationException::withMessages([
                'class_id' => 'Selected class is not mapped with any academic year.',
            ]);
        }

        $sectionBelongsToClass = Section::whereKey($sectionId)
            ->where('class_id', $classId)
            ->exists();
        if (!$sectionBelongsToClass) {
            throw ValidationException::withMessages([
                'section_id' => 'Selected section does not belong to selected class.',
            ]);
        }

        $validStudentIds = Student::where('class_id', $classId)
            ->where('section_id', $sectionId)
            ->pluck('id')
            ->map(fn($id) => (int) $id)
            ->all();

        $invalidStudentIds = collect(array_keys($request->attendance))
            ->map(fn($id) => (int) $id)
            ->reject(fn($id) => in_array($id, $validStudentIds, true))
            ->values();
        if ($invalidStudentIds->isNotEmpty()) {
            throw ValidationException::withMessages([
                'attendance' => 'Invalid student found for selected class/section: ' . $invalidStudentIds->join(', '),
            ]);
        }

        foreach ($request->attendance as $studentId => $status) {
            Attendance::updateOrCreate(
                [
                    'student_id' => (int) $studentId,
                    'academic_year_id' => $academicYearId,
                    'class_id' => $classId,
                    'section_id' => $sectionId,
                    'date' => $date,
                ],
                [
                    'status' => $status,
                ]
            );
        }

        if ($request->ajax() || $request->expectsJson()) {
            return response()->json([
                'message' => 'Attendance saved successfully.',
            ]);
        }

        return redirect()->back()->with('success', 'Attendance saved successfully.');
    }

    public function grid(Request $request)
    {
        if (!$this->canPermission('attendance_mark')) {
            abort(403, 'Unauthorized access');
        }

        $request->validate([
            'month' => 'nullable|integer|min:1|max:12',
            'year' => 'nullable|integer|min:2000|max:2100',
            'class_id' => 'nullable|exists:classes,id',
            'section_id' => 'nullable|exists:sections,id',
        ]);

        $user = Auth::user();
        $month = (int) $request->get('month', Carbon::today()->month);
        $year = (int) $request->get('year', Carbon::today()->year);
        $classId = $request->get('class_id');
        $sectionId = $request->get('section_id');

        if ($this->isTeacher($user)) {
            $allowedSections = $this->getTeacherSections($user->id)->pluck('id')->toArray();
            if ($sectionId && !in_array((int) $sectionId, $allowedSections, true)) {
                return response()->json([
                    'summary' => view('attendance.partials.monthly-summary', [
                        'daysInMonth' => 0,
                        'totalStudents' => 0,
                        'holidayCount' => 0,
                        'counts' => ['present' => 0, 'absent' => 0],
                        'percent' => 0,
                    ])->render(),
                    'html' => view('attendance.partials.monthly-grid-empty')->render(),
                ]);
            }
        }

        $classIdInt = $classId ? (int) $classId : null;
        $sectionIdInt = $sectionId ? (int) $sectionId : null;
        $academicYearId = $this->resolveAcademicYearIdByClass($classIdInt);
        $students = $this->getStudentsForAttendanceReport(
            $classIdInt,
            $sectionIdInt,
            $academicYearId
        );
        $monthlyData = $this->buildMonthlyData(
            $students,
            $month,
            $year,
            $academicYearId,
            $classIdInt,
            $sectionIdInt
        );

        // use daily totals for the summary cards
        $dailyCounts = $this->buildDailyCounts(
            $students,
            Carbon::today()->toDateString(),
            $academicYearId,
            $classIdInt,
            $sectionIdInt
        );
        $presentCount = (int) ($dailyCounts['present'] ?? 0);
        $absentCount = (int) ($dailyCounts['absent'] ?? 0);
        $markedCount = $presentCount + $absentCount;
        $percent = $markedCount > 0 ? round(($presentCount / $markedCount) * 100, 1) : 0;

        $summaryHtml = view('attendance.partials.monthly-summary', [
            'daysInMonth' => count($monthlyData['days']),
            'totalStudents' => $students->count(),
            'holidayCount' => collect($monthlyData['days'] ?? [])->where('isWeekend', true)->count(),
            'counts' => $dailyCounts,
            'percent' => $percent,
        ])->render();

        $gridHtml = view('attendance.partials.monthly-grid', [
            'students' => $students,
            'days' => $monthlyData['days'],
            'attendanceMap' => $monthlyData['attendanceMap'],
            'editableDate' => Carbon::today()->toDateString(),
            'canEdit' => true,
        ])->render();

        return response()->json([
            'summary' => $summaryHtml,
            'html' => $gridHtml,
        ]);
    }

    public function updateCell(Request $request)
    {
        if (!$this->canPermission('attendance_mark')) {
            abort(403, 'Unauthorized access');
        }

        $request->validate([
            'student_id' => 'required|exists:students,id',
            'date' => 'required|date',
            'status' => 'required|in:present,absent',
        ]);

        $user = Auth::user();
        $date = Carbon::parse($request->date)->toDateString();
        if ($this->isTeacher($user) && $date !== Carbon::today()->toDateString()) {
            return response()->json(['message' => 'Only same-day attendance is editable.'], 403);
        }

        $student = Student::findOrFail((int) $request->student_id);
        $academicYearId = (int) ($this->resolveAttendanceAcademicYearForStudent($student) ?? 0);
        $classId = (int) ($student->class_id ?? 0);
        $sectionId = (int) ($student->section_id ?? 0);
        if ($academicYearId <= 0 || $classId <= 0 || $sectionId <= 0) {
            return response()->json(['message' => 'Student academic context is missing.'], 422);
        }

        $attendance = Attendance::updateOrCreate(
            [
                'student_id' => (int) $request->student_id,
                'academic_year_id' => $academicYearId,
                'class_id' => $classId,
                'section_id' => $sectionId,
                'date' => $date,
            ],
            [
                'status' => $request->status,
            ]
        );

        return response()->json([
            'message' => 'Attendance saved successfully.',
            'status' => $attendance->status,
        ]);
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        if ($user && method_exists($user, 'hasRole') && $user->hasRole(['student', 'parent', 'teacher'])) {
            abort(403, 'Unauthorized access');
        }
        if (!$this->canPermission('attendance_view')) {
            abort(403, 'Unauthorized access');
        }

        $request->validate([
            'month' => 'nullable|integer|min:1|max:12',
            'year' => 'nullable|integer|min:2000|max:2100',
            'class_id' => 'nullable|exists:classes,id',
            'section_id' => 'nullable|exists:sections,id',
        ]);

        $activeYearId = $this->activeAcademicYearId();
        $classes = Classes::with('sections')
            ->when($activeYearId, function($q) use ($activeYearId) {
                $q->where('academic_year_id', $activeYearId);
            })
            ->get();
        $sections = Section::whereHas('class', function($q) use ($activeYearId) {
            $q->when($activeYearId, function($sq) use ($activeYearId) {
                $sq->where('academic_year_id', $activeYearId);
            });
        })->get();
        $month = (int) $request->get('month', Carbon::today()->month);
        $year = (int) $request->get('year', Carbon::today()->year);
        $selectedClass = $request->get('class_id');
        $selectedSection = $request->get('section_id');

        if (!$selectedClass && $classes->isNotEmpty()) {
            $defaultClass = $classes->firstWhere('name', 'Class 1') ?? $classes->firstWhere('id', 1) ?? $classes->first();
            $selectedClass = $defaultClass?->id;
        }

        if (!$selectedSection && $selectedClass) {
            $preferredSection = $sections
                ->where('class_id', $selectedClass)
                ->firstWhere('name', 'A');
            $selectedSection = $preferredSection?->id
                ?? $sections->where('class_id', $selectedClass)->first()?->id;
        }

        $academicYearId = $this->resolveAcademicYearIdByClass($selectedClass ? (int) $selectedClass : null);
        $students = $this->getStudentsForAttendanceReport(
            $selectedClass ? (int) $selectedClass : null,
            $selectedSection ? (int) $selectedSection : null,
            $academicYearId
        );

        $monthlyData = $this->buildMonthlyData(
            $students,
            $month,
            $year,
            $academicYearId,
            $selectedClass ? (int) $selectedClass : null,
            $selectedSection ? (int) $selectedSection : null
        );
        $dailyCounts = $this->buildDailyCounts(
            $students,
            Carbon::today()->toDateString(),
            $academicYearId,
            $selectedClass ? (int) $selectedClass : null,
            $selectedSection ? (int) $selectedSection : null
        );
        $presentCount = (int) ($dailyCounts['present'] ?? 0);
        $absentCount = (int) ($dailyCounts['absent'] ?? 0);
        $markedCount = $presentCount + $absentCount;
        $percent = $markedCount > 0 ? round(($presentCount / $markedCount) * 100, 1) : 0;

        return view('attendance.index', compact(
            'classes',
            'sections',
            'students',
            'selectedClass',
            'selectedSection',
            'month',
            'year',
            'monthlyData',
            'dailyCounts',
            'percent'
        ));
    }

    public function reportGrid(Request $request)
    {
        $user = Auth::user();
        if ($user && method_exists($user, 'hasRole') && $user->hasRole(['student', 'parent', 'teacher'])) {
            abort(403, 'Unauthorized access');
        }
        if (!$this->canPermission('attendance_view')) {
            abort(403, 'Unauthorized access');
        }

        $request->validate([
            'month' => 'nullable|integer|min:1|max:12',
            'year' => 'nullable|integer|min:2000|max:2100',
            'class_id' => 'nullable|exists:classes,id',
            'section_id' => 'nullable|exists:sections,id',
        ]);

        $month = (int) $request->get('month', Carbon::today()->month);
        $year = (int) $request->get('year', Carbon::today()->year);
        $classId = $request->get('class_id');
        $sectionId = $request->get('section_id');

        $classIdInt = $classId ? (int) $classId : null;
        $sectionIdInt = $sectionId ? (int) $sectionId : null;
        $academicYearId = $this->resolveAcademicYearIdByClass($classIdInt);
        $students = $this->getStudentsForAttendanceReport(
            $classIdInt,
            $sectionIdInt,
            $academicYearId
        );
        $monthlyData = $this->buildMonthlyData(
            $students,
            $month,
            $year,
            $academicYearId,
            $classIdInt,
            $sectionIdInt
        );

        // use today's attendance for the summary cards instead of whole month totals
        $dailyCounts = $this->buildDailyCounts(
            $students,
            Carbon::today()->toDateString(),
            $academicYearId,
            $classIdInt,
            $sectionIdInt
        );
        $presentCount = (int) ($dailyCounts['present'] ?? 0);
        $absentCount = (int) ($dailyCounts['absent'] ?? 0);
        $markedCount = $presentCount + $absentCount;
        $percent = $markedCount > 0 ? round(($presentCount / $markedCount) * 100, 1) : 0;

        $summaryHtml = view('attendance.partials.monthly-summary', [
            'daysInMonth' => count($monthlyData['days']),
            'totalStudents' => $students->count(),
            'holidayCount' => collect($monthlyData['days'] ?? [])->where('isWeekend', true)->count(),
            'counts' => $dailyCounts,
            'percent' => $percent,
        ])->render();

        $gridHtml = view('attendance.partials.monthly-grid', [
            'students' => $students,
            'days' => $monthlyData['days'],
            'attendanceMap' => $monthlyData['attendanceMap'],
            'editableDate' => Carbon::today()->toDateString(),
            'canEdit' => false,
        ])->render();

        return response()->json([
            'summary' => $summaryHtml,
            'html' => $gridHtml,
        ]);
    }

    public function update(Request $request)
    {
        $user = Auth::user();
        if ($user && method_exists($user, 'hasRole') && $user->hasRole(['student', 'parent', 'teacher'])) {
            abort(403, 'Unauthorized access');
        }
        if (!$this->canPermission('attendance_report')) {
            abort(403, 'Unauthorized access');
        }

        $request->validate([
            'attendance_id' => 'required|exists:attendances,id',
            'status' => 'required|in:present,absent',
        ]);

        $attendance = Attendance::findOrFail($request->attendance_id);
        $attendance->update(['status' => $request->status]);

        return back()->with('success', 'Attendance updated.');
    }

    public function studentView()
    {
        $user = Auth::user();
        if (!$user || !method_exists($user, 'hasRole') || !$user->hasRole('student')) {
            abort(403, 'Unauthorized access');
        }

        $student = Student::findOrFail($user->id);
        $month = (int) request()->get('month', Carbon::today()->month);
        $year = (int) request()->get('year', Carbon::today()->year);
        $students = collect([$student]);
        $academicYearId = $this->preferredAcademicYearIdForStudent($student);
        $monthlyData = $this->buildMonthlyData(
            $students,
            $month,
            $year,
            $academicYearId
        );
        $dailyCounts = $this->buildDailyCounts(
            $students,
            Carbon::today()->toDateString(),
            $academicYearId
        );
        $presentCount = (int) ($dailyCounts['present'] ?? 0);
        $percent = $students->count() > 0 ? round(($presentCount / $students->count()) * 100, 1) : 0;

        return view('attendance.student', compact('student', 'month', 'year', 'monthlyData', 'dailyCounts', 'percent'));
    }

    public function parentView()
    {
        $user = Auth::user();
        if (!$user || !method_exists($user, 'hasRole') || !$user->hasRole('parent')) {
            abort(403, 'Unauthorized access');
        }

        $parent = ParentModel::with('students')->findOrFail($user->id);
        $children = $parent->students;
        $month = (int) request()->get('month', Carbon::today()->month);
        $year = (int) request()->get('year', Carbon::today()->year);
        $selectedStudent = $this->resolveSelectedParentStudent(
            $children,
            (int) request()->get('student_id', 0)
        );
        $selectedStudentId = (int) ($selectedStudent->id ?? 0);
        $academicYearId = $selectedStudent ? $this->preferredAcademicYearIdForStudent($selectedStudent) : null;
        $monthlyData = $selectedStudent
            ? $this->buildMonthlyData(
                collect([$selectedStudent]),
                $month,
                $year,
                $academicYearId
            )
            : null;
        $dailyCounts = $selectedStudent
            ? $this->buildDailyCounts(
                collect([$selectedStudent]),
                Carbon::today()->toDateString(),
                $academicYearId
            )
            : ['present' => 0, 'absent' => 0];
        $presentCount = (int) ($dailyCounts['present'] ?? 0);
        $percent = $selectedStudent ? round(($presentCount / 1) * 100, 1) : 0;

        return view('attendance.parent', compact('parent', 'children', 'selectedStudent', 'selectedStudentId', 'month', 'year', 'monthlyData', 'dailyCounts', 'percent'));
    }

    public function studentGrid(Request $request)
    {
        $user = Auth::user();
        if (!$this->isStudent($user)) {
            abort(403, 'Unauthorized access');
        }

        $request->validate([
            'month' => 'nullable|integer|min:1|max:12',
            'year' => 'nullable|integer|min:2000|max:2100',
        ]);

        $student = Student::findOrFail($user->id);
        $month = (int) $request->get('month', Carbon::today()->month);
        $year = (int) $request->get('year', Carbon::today()->year);
        $academicYearId = $this->preferredAcademicYearIdForStudent($student);
        $monthlyData = $this->buildMonthlyData(
            collect([$student]),
            $month,
            $year,
            $academicYearId
        );
        $dailyCounts = $this->buildDailyCounts(
            collect([$student]),
            Carbon::today()->toDateString(),
            $academicYearId
        );
        $presentCount = (int) ($dailyCounts['present'] ?? 0);
        $percent = round(($presentCount / 1) * 100, 1);

        $summaryHtml = view('attendance.partials.monthly-summary', [
            'daysInMonth' => count($monthlyData['days']),
            'totalStudents' => 1,
            'holidayCount' => collect($monthlyData['days'] ?? [])->where('isWeekend', true)->count(),
            'counts' => $dailyCounts,
            'percent' => $percent,
        ])->render();

        $gridHtml = view('attendance.partials.monthly-grid', [
            'students' => collect([$student]),
            'days' => $monthlyData['days'],
            'attendanceMap' => $monthlyData['attendanceMap'],
            'editableDate' => Carbon::today()->toDateString(),
            'canEdit' => false,
        ])->render();

        return response()->json([
            'summary' => $summaryHtml,
            'html' => $gridHtml,
        ]);
    }

    public function parentGrid(Request $request)
    {
        $user = Auth::user();
        if (!$this->isParent($user)) {
            abort(403, 'Unauthorized access');
        }

        $request->validate([
            'month' => 'nullable|integer|min:1|max:12',
            'year' => 'nullable|integer|min:2000|max:2100',
            'student_id' => 'nullable|exists:students,id',
        ]);

        $parent = ParentModel::with('students')->findOrFail($user->id);
        $children = $parent->students;
        $selectedStudent = $this->resolveSelectedParentStudent(
            $children,
            (int) $request->get('student_id', 0)
        );
        if (!$selectedStudent) {
            return response()->json([
                'summary' => view('attendance.partials.monthly-summary', [
                    'daysInMonth' => 0,
                    'totalStudents' => 0,
                    'holidayCount' => 0,
                    'counts' => ['present' => 0, 'absent' => 0],
                    'percent' => 0,
                ])->render(),
                'html' => view('attendance.partials.monthly-grid-empty')->render(),
            ]);
        }

        $month = (int) $request->get('month', Carbon::today()->month);
        $year = (int) $request->get('year', Carbon::today()->year);
        $academicYearId = $this->preferredAcademicYearIdForStudent($selectedStudent);
        $monthlyData = $this->buildMonthlyData(
            collect([$selectedStudent]),
            $month,
            $year,
            $academicYearId
        );
        $dailyCounts = $this->buildDailyCounts(
            collect([$selectedStudent]),
            Carbon::today()->toDateString(),
            $academicYearId
        );
        $presentCount = (int) ($dailyCounts['present'] ?? 0);
        $percent = round(($presentCount / 1) * 100, 1);

        $summaryHtml = view('attendance.partials.monthly-summary', [
            'daysInMonth' => count($monthlyData['days']),
            'totalStudents' => 1,
            'holidayCount' => collect($monthlyData['days'] ?? [])->where('isWeekend', true)->count(),
            'counts' => $dailyCounts,
            'percent' => $percent,
        ])->render();

        $gridHtml = view('attendance.partials.monthly-grid', [
            'students' => collect([$selectedStudent]),
            'days' => $monthlyData['days'],
            'attendanceMap' => $monthlyData['attendanceMap'],
            'editableDate' => Carbon::today()->toDateString(),
            'canEdit' => false,
        ])->render();

        return response()->json([
            'summary' => $summaryHtml,
            'html' => $gridHtml,
        ]);
    }
}
