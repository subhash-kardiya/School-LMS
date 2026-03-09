<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Attendance;
use App\Models\Exam;
use App\Models\ExamMark;
use App\Models\Homework;
use App\Models\HomeworkSubmission;
use App\Models\Timetable;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    private function resolveSelectedChild($children, ?int $requestedChildId = null)
    {
        $selectedChildId = $requestedChildId ?: (int) session('selected_parent_child_id', 0);
        $child = $selectedChildId > 0
            ? $children->firstWhere('id', $selectedChildId)
            : null;

        if (!$child) {
            $child = $children->first();
        }

        if ($child) {
            session(['selected_parent_child_id' => (int) $child->id]);
        }

        return $child;
    }

    public function index()
    {
        $latestAnnouncements = Announcement::query()
            ->activeWindow()
            ->visibleTo((string) session('role'), auth()->user())
            ->latest()
            ->limit(3)
            ->get();

        $assignHomeworkCount = 0;
        $pendingHomeworkCount = 0;
        $todayLecturesCount = 0;
        $examGrade = 'N/A';
        $attendanceWeekLabels = [];
        $attendanceWeekPresent = [];
        $attendanceWeekAbsent = [];
        $performanceLabels = [];
        $performanceData = [];
        $latestExamName = '';
        $recentHomework = collect();

        $parent = auth()->user();
        $children = $parent?->students()->where('status', 1)->get() ?? collect();
        
        $requestedChildId = (int) request('child_id', 0);
        $child = $this->resolveSelectedChild($children, $requestedChildId > 0 ? $requestedChildId : null);
        $selectedChildId = $child ? (int) $child->id : 0;

        $declaredChildExams = collect();
        $upcomingChildExams = collect();
        $topToppers = collect();

        if ($child) {
            $yearId = session('selected_academic_year_id');
            $homeworkBase = Homework::query()
                ->where('class_id', $child->class_id)
                ->where('section_id', $child->section_id)
                ->when($yearId, fn ($q) => $q->where('academic_year_id', $yearId));

            $assignHomeworkCount = (clone $homeworkBase)->count();
            $submittedHomeworkIds = HomeworkSubmission::where('student_id', $child->id)->pluck('homework_id');
            $pendingHomeworkCount = (clone $homeworkBase)->whereNotIn('id', $submittedHomeworkIds)->count();

            $todayName = Carbon::now()->format('l');
            $todayLecturesCount = Timetable::query()
                ->where('class_id', $child->class_id)
                ->where(function ($q) use ($child) {
                    if ($child->section_id) {
                        $q->where('section_id', $child->section_id)->orWhereNull('section_id');
                    } else {
                        $q->whereNull('section_id');
                    }
                })
                ->where('day_of_week', $todayName)
                ->count();

            $finalExamIds = Exam::query()
                ->where('class_id', $child->class_id)
                ->where(function ($q) use ($child) {
                    if ($child->section_id) {
                        $q->where('section_id', $child->section_id)->orWhereNull('section_id');
                    } else {
                        $q->whereNull('section_id');
                    }
                })
                ->when($yearId, fn ($q) => $q->where('academic_year_id', $yearId))
                ->where('result_declared', 1)
                ->whereRaw('LOWER(name) LIKE ?', ['%final%'])
                ->pluck('id');

            if ($finalExamIds->isNotEmpty()) {
                $finalMarks = ExamMark::query()
                    ->select(
                        DB::raw('SUM(marks_obtained) as total_obtained'),
                        DB::raw('SUM(exams.total_mark) as total_max')
                    )
                    ->join('exams', 'exams.id', '=', 'exam_marks.exam_id')
                    ->where('student_id', $child->id)
                    ->whereIn('exam_id', $finalExamIds)
                    ->first();

                if ($finalMarks && $finalMarks->total_max > 0) {
                    $percentage = ($finalMarks->total_obtained / $finalMarks->total_max) * 100;
                    $examGrade = round($percentage, 2) . '%';
                }
            }

            $recentExamsQuery = Exam::where('class_id', $child->class_id)
                ->where(function ($q) use ($child) {
                    if ($child->section_id) {
                        $q->where('section_id', $child->section_id)->orWhereNull('section_id');
                    } else {
                        $q->whereNull('section_id');
                    }
                })
                ->where('result_declared', 1)
                ->when($yearId, fn ($q) => $q->where('academic_year_id', $yearId))
                ->latest('start_date')
                ->get()
                ->groupBy(fn ($exam) => strtolower(trim((string) $exam->name)))
                ->take(3)
                ->reverse();

            if ($recentExamsQuery->isNotEmpty()) {
                $hasAnyData = false;
                foreach ($recentExamsQuery as $examNameGroup => $subjects) {
                    $examIds = $subjects->pluck('id');
                    $marks = ExamMark::where('student_id', $child->id)->whereIn('exam_id', $examIds)->get();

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
                    $latestExamName = 'Recent Performance (Last ' . count($performanceData) . ' Exams)';
                }
            }

            $childExamBase = Exam::query()
                ->where('class_id', $child->class_id)
                ->where(function ($q) use ($child) {
                    if ($child->section_id) {
                        $q->where('section_id', $child->section_id)->orWhereNull('section_id');
                    } else {
                        $q->whereNull('section_id');
                    }
                })
                ->when($yearId, fn ($q) => $q->where('academic_year_id', $yearId));

            $declaredChildExams = (clone $childExamBase)
                ->where('result_declared', 1)
                ->orderBy('start_date', 'desc')
                ->take(3)
                ->get();

            $upcomingChildExams = (clone $childExamBase)
                ->where('result_declared', 0)
                ->where('start_date', '>=', Carbon::now()->toDateString())
                ->orderBy('start_date', 'asc')
                ->take(3)
                ->get();

            foreach ($declaredChildExams as $exam) {
                $mark = ExamMark::where('exam_id', $exam->id)
                    ->where('student_id', $child->id)
                    ->first();
                if ($mark && ($exam->total_mark ?? 0) > 0) {
                    $exam->student_percentage = round(($mark->marks_obtained / $exam->total_mark) * 100, 2);
                    $exam->student_score = (int) $mark->marks_obtained . '/' . (int) $exam->total_mark;
                }
            }

            $weeksToShow = 3;
            $weekReference = Carbon::today()->startOfWeek();
            for ($weekOffset = $weeksToShow - 1; $weekOffset >= 0; $weekOffset--) {
                $weekStart = (clone $weekReference)->subWeeks($weekOffset);
                $weekEnd = (clone $weekStart)->endOfWeek();

                $weekLabel = 'Week ' . ($weeksToShow - $weekOffset);
                $attendanceWeekLabels[] = $weekLabel;

                $presentCount = Attendance::where('student_id', $child->id)
                    ->whereBetween('date', [$weekStart->toDateString(), $weekEnd->toDateString()])
                    ->where('status', 'present')
                    ->count();
                $absentCount = Attendance::where('student_id', $child->id)
                    ->whereBetween('date', [$weekStart->toDateString(), $weekEnd->toDateString()])
                    ->where('status', 'absent')
                    ->count();

                $attendanceWeekPresent[] = $presentCount;
                $attendanceWeekAbsent[] = $absentCount;
            }

            $createdHomework = Homework::query()
                ->where('class_id', $child->class_id)
                ->where('section_id', $child->section_id)
                ->whereNotIn('id', HomeworkSubmission::where('student_id', $child->id)->pluck('homework_id'))
                ->with('subject')
                ->latest()
                ->take(3)
                ->get()
                ->map(function ($hw) {
                    $dueDate = $hw->due_date ? Carbon::parse($hw->due_date) : null;
                    $isOverdue = $dueDate ? $dueDate->isPast() : false;
                    return [
                        'title' => $hw->title,
                        'subject' => $hw->subject->name ?? 'N/A',
                        'assigned_date' => $hw->created_at ? $hw->created_at->format('d M, Y') : 'N/A',
                        'due_date' => $dueDate ? $dueDate->format('d M, Y') : 'N/A',
                        'submission_date' => null,
                        'raw_date' => $hw->created_at,
                        'status' => $isOverdue ? 'Overdue' : 'Created',
                        'badge_class' => $isOverdue ? 'badge-overdue' : 'badge-created'
                    ];
                });

            $submittedHomework = HomeworkSubmission::query()
                ->where('student_id', $child->id)
                ->with('homework.subject')
                ->latest('submitted_at')
                ->take(2)
                ->get()
                ->map(function ($sub) {
                    $homework = $sub->homework;
                    $dueDate = $homework && $homework->due_date ? Carbon::parse($homework->due_date) : null;
                    return [
                        'title' => $homework->title ?? 'N/A',
                        'subject' => $homework->subject->name ?? 'N/A',
                        'assigned_date' => $homework && $homework->created_at ? $homework->created_at->format('d M, Y') : 'N/A',
                        'due_date' => $dueDate ? $dueDate->format('d M, Y') : 'N/A',
                        'submission_date' => $sub->submitted_at ? $sub->submitted_at->format('d M, Y') : 'N/A',
                        'raw_date' => $sub->submitted_at,
                        'status' => 'Submitted',
                        'badge_class' => 'badge-submitted'
                    ];
                });

            $recentHomework = $createdHomework
                ->concat($submittedHomework)
                ->sortByDesc(fn ($item) => $item['raw_date'] ?? now())
                ->take(3);

            if ($finalExamIds->isNotEmpty()) {
                $topFinalMarks = ExamMark::query()
                    ->select(
                        'students.id as student_id',
                        'students.student_name',
                        DB::raw('SUM(exam_marks.marks_obtained) as total_obtained'),
                        DB::raw('SUM(exams.total_mark) as total_max')
                    )
                    ->join('exams', 'exams.id', '=', 'exam_marks.exam_id')
                    ->join('students', 'students.id', '=', 'exam_marks.student_id')
                    ->where('students.class_id', $child->class_id)
                    ->when($child->section_id, fn ($q) => $q->where('students.section_id', $child->section_id))
                    ->where('students.status', 1)
                    ->whereIn('exam_marks.exam_id', $finalExamIds)
                    ->groupBy('students.id', 'students.student_name')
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
                        'total_obtained' => (int) $row->total_obtained,
                        'total_max' => (int) $totalMax,
                        'percentage' => round($percentage, 2)
                    ]);
                }
            }

        }

        return view('dashboard.parent', compact(
            'children',
            'selectedChildId',
            'latestAnnouncements',
            'recentHomework',
            'assignHomeworkCount',
            'pendingHomeworkCount',
            'todayLecturesCount',
            'examGrade',
            'attendanceWeekLabels',
            'attendanceWeekPresent',
            'attendanceWeekAbsent',
            'declaredChildExams',
            'upcomingChildExams',
            'performanceLabels',
            'performanceData',
            'latestExamName',
            'topToppers'
        ));
    }
}
