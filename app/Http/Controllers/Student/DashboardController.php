<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Homework;
use App\Models\HomeworkSubmission;
use App\Models\Student;
use App\Models\Announcement;
use App\Models\Exam;
use App\Models\ExamMark;
use App\Models\Attendance;
use App\Models\Timetable;
use App\Models\AcademicYear;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $pendingHomework = 0;
        $assignedHomeworkCount = 0;
        $dailyAttendanceCount = 0;
        $todaysLecturesCount = 0;
        $academicAverage = 'B+';
        $recentHomework = collect();
        $topToppers = collect();
        $dashboardExams = collect();
        $upcomingDashboardExams = collect();
        $declaredDashboardExams = collect();
        $student = null;
        $user = Auth::user();
        $isStudentUser = $user && (
            $user instanceof Student ||
            (method_exists($user, 'hasRole') && ($user->hasRole('student') || $user->hasRole('Student'))) ||
            strtolower((string) session('role')) === 'student' ||
            request()->routeIs('student.*')
        );

        if ($isStudentUser) {
            $studentId = (int) (session('auth_id') ?: $user->id);
            $student = $user instanceof Student ? $user : Student::find($studentId);
            if ($student) {
                $yearId = session('selected_academic_year_id');
                if (empty($yearId)) {
                    $yearId = $student->academic_year_id
                        ?: optional(AcademicYear::where('is_active', 1)->first())->id
                        ?: optional(AcademicYear::orderBy('name')->latest('id')->first())->id;
                }
                $today = Carbon::now();
                $attendanceToday = Attendance::where('student_id', $student->id)
                    ->whereDate('date', $today->toDateString())
                    ->first();
                $dailyAttendanceCount = $attendanceToday ? 1 : 0;

                $todayName = $today->format('l');
                $todaysLecturesCount = Timetable::query()
                    ->where('class_id', $student->class_id)
                    ->where(function ($q) use ($student) {
                        if ($student->section_id) {
                            $q->where('section_id', $student->section_id)
                                ->orWhereNull('section_id');
                        } else {
                            $q->whereNull('section_id');
                        }
                    })
                    ->when($yearId, fn($q) => $q->whereHas('class', fn($classQ) => $classQ->where('academic_year_id', $yearId)))
                    ->where('day_of_week', $todayName)
                    ->where('status', 1)
                    ->count();
                $allHomeworkIds = Homework::query()
                    ->where('class_id', $student->class_id)
                    ->where(function ($q) use ($student) {
                        if ($student->section_id) {
                            $q->where('section_id', $student->section_id)
                                ->orWhereNull('section_id');
                        } else {
                            $q->whereNull('section_id')
                                ->orWhereNotNull('section_id');
                        }
                    })
                    ->where('status', 1)
                    ->when($yearId, fn($q) => $q->where('academic_year_id', $yearId))
                    ->pluck('id');
                $assignedHomeworkCount = $allHomeworkIds->count();
                $submittedIds = HomeworkSubmission::where('student_id', $student->id)
                    ->whereIn('homework_id', $allHomeworkIds)
                    ->pluck('homework_id');
                $pendingHomework = $allHomeworkIds->diff($submittedIds)->count();
            }
        }

        $latestAnnouncements = Announcement::query()
            ->activeWindow()
            ->visibleTo((string) session('role'), $user)
                ->latest()
                ->limit(6)
                ->get();

        $performanceLabels = [];
        $performanceData = [];
        $latestExamName = "";

        if (isset($student)) {
            $yearId = session('selected_academic_year_id');
            $recentExamsQuery = Exam::where('class_id', $student->class_id)
                ->where(function ($q) use ($student) {
                    if ($student->section_id) {
                        $q->where('section_id', $student->section_id)
                            ->orWhereNull('section_id');
                    } else {
                        $q->whereNull('section_id');
                    }
                })
                ->where('result_declared', 1);

            if ($yearId) {
                $recentExamsQuery->where('academic_year_id', $yearId);
            }

            $recentExams = $recentExamsQuery->latest('start_date')
                ->get()
                ->groupBy(function ($exam) {
                    return strtolower(trim((string) $exam->name));
                })
                ->take(3)
                ->reverse();

            if ($recentExams->isNotEmpty()) {
                $hasAnyData = false;
                foreach ($recentExams as $examNameGroup => $subjects) {
                    $examIds = $subjects->pluck('id');
                    $marks = ExamMark::where('student_id', $student->id)
                        ->whereIn('exam_id', $examIds)
                        ->get();

                    if ($marks->isNotEmpty()) {
                        $totalObtained = (float) $marks->sum('marks_obtained');
                        $totalPossible = (float) $subjects->sum('total_mark');

                        if ($totalPossible > 0) {
                            $percentage = ($totalObtained / $totalPossible) * 100;
                            $performanceLabels[] = $subjects->first()->name ?? $examNameGroup;
                            $performanceData[] = round($percentage, 2);
                            $hasAnyData = true;
                        }
                    }
                }
                if ($hasAnyData) {
                    $latestExamName = "Recent Performance (Last " . count($performanceData) . " Exams)";
                }
            }
        }

        if (!empty($performanceData)) {
            $avgPct = array_sum($performanceData) / count($performanceData);
            $academicAverage = $avgPct >= 85 ? 'A' : ($avgPct >= 70 ? 'B+' : ($avgPct >= 55 ? 'B' : 'C+'));
        }

        $attendanceLabels = ['Week 1', 'Week 2', 'Week 3'];
        $attendanceSeries = [0, 0, 0];
        $weeklyAttendancePresent = [0, 0, 0];
        $weeklyAttendanceAbsent = [0, 0, 0];

            if (isset($student)) {
                for ($i = 0; $i < 3; $i++) {
                    $start = Carbon::now()->subDays(($i + 1) * 7)->startOfDay()->toDateString();
                    $end = Carbon::now()->subDays($i * 7 + 1)->endOfDay()->toDateString();

                    $totalDays = Attendance::where('student_id', $student->id)
                        ->whereBetween('date', [$start, $end])
                        ->count();

                    $presentDays = Attendance::where('student_id', $student->id)
                        ->whereBetween('date', [$start, $end])
                        ->where('status', 'present')
                        ->count();

                    if ($totalDays > 0) {
                        $attendanceSeries[2 - $i] = round(($presentDays / $totalDays) * 100, 2);
                        $weeklyAttendancePresent[2 - $i] = $presentDays;
                        $weeklyAttendanceAbsent[2 - $i] = max(0, $totalDays - $presentDays);
                    }
                }

            $upcomingExamsList = Exam::where('class_id', $student->class_id)
                ->where(function ($q) use ($student) {
                    if ($student->section_id) {
                        $q->where('section_id', $student->section_id)
                            ->orWhereNull('section_id');
                    } else {
                        $q->whereNull('section_id');
                    }
                })
                ->where('result_declared', 0)
                ->where('start_date', '>=', Carbon::now()->toDateString())
                ->orderBy('start_date', 'asc')
                ->take(3)
                ->get();

            $declaredExamsList = Exam::where('class_id', $student->class_id)
                ->where(function ($q) use ($student) {
                    if ($student->section_id) {
                        $q->where('section_id', $student->section_id)
                            ->orWhereNull('section_id');
                    } else {
                        $q->whereNull('section_id');
                    }
                })
                ->where('result_declared', 1)
                ->orderBy('start_date', 'desc')
                ->take(3)
                ->get();

            $dashboardExams = $upcomingExamsList->merge($declaredExamsList);
            $upcomingDashboardExams = $upcomingExamsList;
            $declaredDashboardExams = $declaredExamsList;

            // Recent Homework Section
            $createdHomework = Homework::where('class_id', $student->class_id)
                ->where(function ($q) use ($student) {
                    if ($student->section_id) {
                        $q->where('section_id', $student->section_id)
                            ->orWhereNull('section_id');
                    } else {
                        $q->whereNull('section_id')
                            ->orWhereNotNull('section_id');
                    }
                })
                ->where('status', 1)
                ->when($yearId, fn($q) => $q->where('academic_year_id', $yearId))
                ->whereNotIn('id', HomeworkSubmission::where('student_id', $student->id)->pluck('homework_id'))
                ->with('subject')
                ->latest()
                ->take(3)
                ->get()
                ->map(function($hw) {
                    $dueDate = $hw->due_date ? Carbon::parse($hw->due_date) : null;
                    $isOverdue = $dueDate ? $dueDate->isPast() : false;
                    return [
                        'title' => $hw->title,
                        'subject' => $hw->subject->name ?? 'N/A',
                        'assigned_date' => $hw->created_at->format('d M, Y'),
                        'due_date' => $dueDate ? $dueDate->format('d M, Y') : 'N/A',
                        'raw_date' => $hw->created_at,
                        'status' => $isOverdue ? 'Overdue' : 'Created',
                        'type' => 'created'
                    ];
                });

            $submittedHomework = HomeworkSubmission::where('student_id', $student->id)
                ->whereHas('homework', function ($q) use ($student, $yearId) {
                    $q->where('class_id', $student->class_id)
                        ->where(function ($sq) use ($student) {
                            if ($student->section_id) {
                                $sq->where('section_id', $student->section_id)
                                    ->orWhereNull('section_id');
                            } else {
                                $sq->whereNull('section_id')
                                    ->orWhereNotNull('section_id');
                            }
                        })
                        ->where('status', 1)
                        ->when($yearId, fn($yq) => $yq->where('academic_year_id', $yearId));
                })
                ->with('homework.subject')
                ->latest('submitted_at')
                ->take(2)
                ->get()
                ->map(function($sub) {
                    return [
                        'title' => $sub->homework->title ?? 'N/A',
                        'subject' => $sub->homework->subject->name ?? 'N/A',
                        'assigned_date' => $sub->homework->created_at ? $sub->homework->created_at->format('d M, Y') : 'N/A',
                        'submission_date' => $sub->submitted_at->format('d M, Y'),
                        'raw_date' => $sub->submitted_at,
                        'status' => 'Submitted',
                        'type' => 'submitted'
                    ];
                });

            $recentHomework = $createdHomework->concat($submittedHomework)->sortByDesc('raw_date')->take(5);

            // Topper Performance Section (Final Exam only)
            $yearId = session('selected_academic_year_id');
            $finalExamIds = Exam::query()
                ->where('class_id', $student->class_id)
                ->where(function ($q) use ($student) {
                    if ($student->section_id) {
                        $q->where('section_id', $student->section_id)
                            ->orWhereNull('section_id');
                    } else {
                        $q->whereNull('section_id');
                    }
                })
                ->when($yearId, fn($q) => $q->where('academic_year_id', $yearId))
                ->where('result_declared', 1)
                ->whereRaw('LOWER(name) LIKE ?', ['%final%'])
                ->pluck('id');

            $topToppers = collect();
            if ($finalExamIds->isNotEmpty()) {
                $topFinalMarks = ExamMark::query()
                    ->select(
                        'students.id as student_id',
                        'students.student_name',
                        'students.profile_image',
                        DB::raw('SUM(exam_marks.marks_obtained) as total_obtained'),
                        DB::raw('SUM(exams.total_mark) as total_max')
                    )
                    ->join('exams', 'exams.id', '=', 'exam_marks.exam_id')
                    ->join('students', 'students.id', '=', 'exam_marks.student_id')
                    ->where('students.class_id', $student->class_id)
                    ->when($student->section_id, fn($q) => $q->where('students.section_id', $student->section_id))
                    ->where('students.status', 1)
                    ->whereIn('exam_marks.exam_id', $finalExamIds)
                    ->groupBy('students.id', 'students.student_name', 'students.profile_image')
                    ->orderByDesc('total_obtained')
                    ->take(3)
                    ->get();

                foreach ($topFinalMarks as $row) {
                    $totalMax = (float) $row->total_max;
                    if ($totalMax <= 0) {
                        continue;
                    }
                    $percentage = ($row->total_obtained / $totalMax) * 100;
                    $topToppers->push([
                        'name' => $row->student_name,
                        'profile_image' => $row->profile_image,
                        'percentage' => round($percentage, 2),
                        'total_obtained' => (int) $row->total_obtained,
                        'total_max' => (int) $totalMax
                    ]);
                }
            }

            // Enrich Declared Exams with personal results
            foreach ($declaredDashboardExams as $exam) {
                $mark = ExamMark::where('exam_id', $exam->id)->where('student_id', $student->id)->first();
                if ($mark && ($exam->total_mark ?? 0) > 0) {
                    $exam->student_percentage = round(($mark->marks_obtained / $exam->total_mark) * 100, 2);
                    $exam->student_score = (int)$mark->marks_obtained . '/' . (int)$exam->total_mark;
                }
            }
        }

        return view('dashboard.student', compact(
            'pendingHomework',
            'assignedHomeworkCount',
            'latestAnnouncements',
            'performanceLabels',
            'performanceData',
            'attendanceLabels',
            'attendanceSeries',
            'recentHomework',
            'topToppers',
            'dashboardExams',
            'upcomingDashboardExams',
            'declaredDashboardExams',
            'latestExamName',
            'dailyAttendanceCount',
            'todaysLecturesCount',
            'academicAverage',
            'weeklyAttendancePresent',
            'weeklyAttendanceAbsent'
        ));
    }
}
