<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Classes;
use App\Models\Exam;
use App\Models\ExamMark;
use App\Models\Section;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\AcademicYear;
use Yajra\DataTables\Facades\DataTables;

class ResultController extends Controller
{
    public function index(Request $request)
    {
        $role = strtolower(trim((string) session('role')));
        $selectedChildId = (int) $request->input('child_id', $request->query('child_id', (int) session('selected_parent_child_id', 0)));
        $parentChildren = collect();
        $selectedChildClassId = null;
        $selectedChildSectionId = null;
        $currentRoute = optional($request->route())->getName();
        $path = strtolower((string) $request->path());
        if ($role === '') {
            if (str_starts_with($path, 'student/') || str_starts_with((string) $currentRoute, 'student.')) {
                $role = 'student';
            } elseif (str_starts_with($path, 'parent/') || str_starts_with((string) $currentRoute, 'parent.')) {
                $role = 'parent';
            } elseif (str_starts_with($path, 'teacher/') || str_starts_with((string) $currentRoute, 'teacher.')) {
                $role = 'teacher';
            }
        }

        $selectedAcademicYearId = (int) ($request->query('academic_year_id') ?? session('selected_academic_year_id'));
        if ($selectedAcademicYearId <= 0) {
            $selectedAcademicYearId = (int) (AcademicYear::where('is_active', 1)->value('id') ?? 0);
        }

        if (!$request->ajax()) {
            if ($role === 'student' && $currentRoute !== 'student.results') {
                return redirect()->route('student.results');
            }
            if ($role === 'teacher' && $currentRoute !== 'teacher.results.index') {
                return redirect()->route('teacher.results.index');
            }
            if ($role === 'parent' && $currentRoute !== 'parent.results') {
                return redirect()->route('parent.results');
            }
        }

        if ($request->ajax()) {
            $isStudentLike = in_array($role, ['student', 'parent'], true);
            $query = ExamMark::with(['student.class', 'section', 'exam', 'subject'])
                ->whereHas('exam', fn($q) => $q->where('result_declared', 1))
                ->when($selectedAcademicYearId, fn($q) => $q->where('academic_year_id', $selectedAcademicYearId));

            $studentScopedId = null;
            if ($role === 'student') {
                $studentScopedId = (int) session('auth_id');
                if ($studentScopedId <= 0) {
                    $studentScopedId = (int) Auth::id();
                }
                $query->where('student_id', $studentScopedId > 0 ? $studentScopedId : -1);
            } elseif ($role === 'parent') {
                $parentAuthId = (int) session('auth_id');
                if ($parentAuthId <= 0) {
                    $parentAuthId = (int) Auth::id();
                }
                $children = Student::query()
                    ->where('parent_id', $parentAuthId)
                    ->get(['id', 'class_id', 'section_id']);
                $selectedChild = $children->firstWhere('id', $selectedChildId);
                if (!$selectedChild) {
                    $selectedChild = $children->first();
                    $selectedChildId = (int) ($selectedChild->id ?? 0);
                }
                if ($children->isEmpty() || !$selectedChild) {
                    $query->whereRaw('1 = 0');
                } else {
                    session(['selected_parent_child_id' => (int) $selectedChild->id]);
                    $query->where('student_id', (int) $selectedChild->id);
                    $effectiveClassId = (int) ($selectedChild->class_id ?? 0);
                    $effectiveSectionId = (int) ($selectedChild->section_id ?? 0);
                    if ($effectiveClassId > 0) {
                        $query->where('class_id', $effectiveClassId);
                    }
                    if ($effectiveSectionId > 0) {
                        $query->where('section_id', $effectiveSectionId);
                    }
                }
            }

            $hasRequiredFilters = in_array($role, ['student', 'parent'], true)
                ? $request->filled('exam_name')
                : ($request->filled('class_id') && $request->filled('section_id') && $request->filled('exam_name'));
            if ($role === 'parent') {
                $hasRequiredFilters = $selectedChildId > 0 && $request->filled('exam_name');
            }
            if (!$hasRequiredFilters) {
                $query->whereRaw('1 = 0');
            }

            if ($request->filled('class_id')) {
                $query->where('class_id', (int) $request->class_id);
            }
            if ($request->filled('section_id')) {
                $query->where('section_id', (int) $request->section_id);
            }
            if ($request->filled('exam_name')) {
                $examName = trim((string) $request->exam_name);
                $query->whereHas('exam', function ($q) use ($examName) {
                    $this->applyExamNameFilter($q, $examName);
                });
            }

            $summaryQuery = clone $query;

            $searchValue = trim((string) $request->input('search.value', ''));
            $searchText = trim((string) $request->input('search_text', ''));
            $search = $searchValue !== '' ? $searchValue : $searchText;
            if ($search !== '') {
                $query->where(function ($inner) use ($search) {
                    $inner->whereHas('student', function ($studentQuery) use ($search) {
                        $studentQuery->where('roll_no', 'like', "%{$search}%")
                            ->orWhere('student_name', 'like', "%{$search}%");
                    })->orWhereHas('exam', function ($examQuery) use ($search) {
                        $examQuery->where('name', 'like', "%{$search}%");
                    })->orWhereHas('subject', function ($subjectQuery) use ($search) {
                        $subjectQuery->where('name', 'like', "%{$search}%");
                    });
                });
            }

            $viewRoute = 'results.view';
            if ($role === 'teacher') {
                $viewRoute = 'teacher.results.view';
            }

            $rows = $query->get()
                ->groupBy('student_id')
                ->map(function ($studentMarks) use ($viewRoute) {
                    $first = $studentMarks->first();
                    $totalObtained = (float) $studentMarks->whereNotNull('marks_obtained')->sum('marks_obtained');
                    $totalMarks = (float) $studentMarks->sum(function ($m) {
                        return (float) ($m->exam->total_mark ?? 0);
                    });
                    $percentageNumeric = $totalMarks > 0 ? (($totalObtained / $totalMarks) * 100) : null;

                    $percentage = $totalMarks > 0
                        ? number_format((float) $percentageNumeric, 2) . '%'
                        : '-';

                    $hasPassingRules = $studentMarks->contains(fn($m) => $m->exam?->passing_mark !== null);
                    if ($hasPassingRules) {
                        $allKnown = $studentMarks->every(function ($m) {
                            return $m->marks_obtained !== null && $m->exam?->passing_mark !== null;
                        });
                        $allPass = $allKnown && $studentMarks->every(function ($m) {
                            return (float) $m->marks_obtained >= (float) $m->exam->passing_mark;
                        });
                        $resultValue = $allKnown ? ($allPass ? 'Pass' : 'Fail') : '-';
                    } else {
                        $resultValue = $percentageNumeric === null
                            ? '-'
                            : ($percentageNumeric >= 60 ? 'Pass' : 'Fail');
                    }

                    return [
                        'student_name' => $first->student->student_name ?? '-',
                        'roll_no_value' => $first->student->roll_no ?? '-',
                        'percentage_value' => ($resultValue === 'Fail') ? '-' : $percentage,
                        'result_value' => $resultValue,
                        'view_url' => route($viewRoute, [
                                'student' => $first->student_id,
                                'exam' => $first->exam_id,
                            ]),
                    ];
                })
                ->values();

            $statusFilter = $request->input('status');
            if (!empty($statusFilter)) {
                $rows = $rows->filter(function ($row) use ($statusFilter) {
                    return strtolower($row['result_value']) === strtolower($statusFilter);
                })->values();
            }

            $summaryRows = $summaryQuery->get()
                ->groupBy('student_id')
                ->map(function ($studentMarks) {
                    $totalObtained = (float) $studentMarks->whereNotNull('marks_obtained')->sum('marks_obtained');
                    $totalMarks = (float) $studentMarks->sum(function ($m) {
                        return (float) ($m->exam->total_mark ?? 0);
                    });
                    $percentageNumeric = $totalMarks > 0 ? (($totalObtained / $totalMarks) * 100) : null;

                    $hasPassingRules = $studentMarks->contains(fn($m) => $m->exam?->passing_mark !== null);
                    if ($hasPassingRules) {
                        $allKnown = $studentMarks->every(function ($m) {
                            return $m->marks_obtained !== null && $m->exam?->passing_mark !== null;
                        });
                        $allPass = $allKnown && $studentMarks->every(function ($m) {
                            return (float) $m->marks_obtained >= (float) $m->exam->passing_mark;
                        });
                        $resultValue = $allKnown ? ($allPass ? 'Pass' : 'Fail') : '-';
                    } else {
                        $resultValue = $percentageNumeric === null
                            ? '-'
                            : ($percentageNumeric >= 60 ? 'Pass' : 'Fail');
                    }

                    return [
                        'total_obtained' => $totalObtained,
                        'total_marks' => $totalMarks,
                        'percentage_numeric' => $percentageNumeric,
                        'result_value' => $resultValue,
                    ];
                })
                ->values();

            $totalStudents = (int) $summaryRows->count();
            $passStudents = (int) $summaryRows->where('result_value', 'Pass')->count();
            $failStudents = (int) $summaryRows->where('result_value', 'Fail')->count();
            $highestMarks = $totalStudents > 0
                ? number_format((float) $summaryRows->max('total_obtained'), 2)
                : '-';
            $averagePercentage = $totalStudents > 0
                ? number_format((float) $summaryRows->pluck('percentage_numeric')->filter(fn($v) => $v !== null)->avg(), 2) . '%'
                : '-';

            $dt = DataTables::of($rows)->make(true);
            $payload = $dt->getData(true);
            $overallTotalMarks = 0;
            $overallObtainedMarks = 0;
            $overallPercentage = '-';
            $overallGrade = '-';

            if ($summaryRows->count() > 0 && ($request->filled('child_id') || $request->filled('student_id') || $isStudentLike)) {
                $overallObtainedMarks = (float) $summaryRows->sum('total_obtained');
                $overallTotalMarks = (float) $summaryRows->sum('total_marks');
                
                if ($overallTotalMarks > 0) {
                    $perc = ($overallObtainedMarks / $overallTotalMarks) * 100;
                    $overallPercentage = number_format($perc, 2) . '%';
                    $overallGrade = $this->resolveGrade($perc);
                }
            }

            $payload['summary'] = [
                'total_students' => $totalStudents,
                'pass_students' => $passStudents,
                'fail_students' => $failStudents,
                'highest_marks' => $highestMarks,
                'average_percentage' => $averagePercentage,
                'overall_total_marks' => number_format($overallTotalMarks, 2),
                'overall_obtained_marks' => number_format($overallObtainedMarks, 2),
                'overall_percentage' => $overallPercentage,
                'overall_grade' => $overallGrade,
            ];

            return response()->json($payload);
        }

        $classes = Classes::where('status', 1)
            ->when($selectedAcademicYearId, fn($q) => $q->where('academic_year_id', $selectedAcademicYearId))
            ->orderBy('name')
            ->get();
        $sections = Section::where('status', 1)
            ->when($selectedAcademicYearId, fn($q) => $q->whereHas('class', fn($cq) => $cq->where('academic_year_id', $selectedAcademicYearId)))
            ->orderBy('name')
            ->get();

        $examNamesQuery = Exam::query()
            ->where('result_declared', 1)
            ->when($selectedAcademicYearId, fn($q) => $q->where('academic_year_id', $selectedAcademicYearId))
            ->orderBy('name');

        if ($role === 'student') {
            $studentId = (int) session('auth_id');
            if ($studentId <= 0) {
                $studentId = (int) Auth::id();
            }

            $student = Student::query()->find($studentId);
            if ($student) {
                $examNamesQuery
                    ->where('class_id', $student->class_id)
                    ->where(function ($q) use ($student) {
                        if (!empty($student->section_id)) {
                            $q->where('section_id', $student->section_id)
                                ->orWhereNull('section_id');
                        } else {
                            $q->whereNull('section_id');
                        }
                    });
            } else {
                $examNamesQuery->whereRaw('1 = 0');
            }
        } elseif ($role === 'parent') {
            $parentId = (int) session('auth_id');
            if ($parentId <= 0) {
                $parentId = (int) Auth::id();
            }

            $parentChildren = Student::query()
                ->with(['class:id,name', 'section:id,name'])
                ->where('parent_id', $parentId)
                ->when($selectedAcademicYearId, fn($q) => $q->where('academic_year_id', $selectedAcademicYearId))
                ->orderBy('student_name')
                ->get(['id', 'student_name', 'class_id', 'section_id']);

            $selectedChild = $parentChildren->firstWhere('id', $selectedChildId);
            if (!$selectedChild) {
                $selectedChild = $parentChildren->first();
                $selectedChildId = (int) ($selectedChild->id ?? 0);
            }
            if (!$selectedChild) {
                $examNamesQuery->whereRaw('1 = 0');
            } else {
                session(['selected_parent_child_id' => (int) $selectedChild->id]);
                $selectedChildClassId = (int) ($selectedChild->class_id ?? 0);
                $selectedChildSectionId = (int) ($selectedChild->section_id ?? 0);
                $examNamesQuery->where('class_id', $selectedChildClassId)
                    ->where(function ($q) use ($selectedChildSectionId) {
                        if ($selectedChildSectionId > 0) {
                            $q->where('section_id', $selectedChildSectionId)
                                ->orWhereNull('section_id');
                        } else {
                            $q->whereNull('section_id');
                        }
                    });
            }
        }

        $examOptions = $examNamesQuery
            ->get(['name'])
            ->pluck('name')
            ->filter(fn($name) => trim((string) $name) !== '')
            ->map(fn($name) => $this->normalizeExamName((string) $name))
            ->unique()
            ->values();

        $layout = $request->boolean('print') ? 'layouts.print' : 'layouts.admin';

        return view('results.admin', compact(
            'classes',
            'sections',
            'examOptions',
            'layout',
            'role',
            'parentChildren',
            'selectedChildId',
            'selectedChildClassId',
            'selectedChildSectionId'
        ));
    }

    public function show(Request $request, int $student, int $exam)
    {
        $referenceMark = ExamMark::with(['student.class', 'section', 'exam.academicYear'])
            ->where('student_id', $student)
            ->where('exam_id', $exam)
            ->whereHas('exam', fn($q) => $q->where('result_declared', 1))
            ->first();

        if (!$referenceMark) {
            abort(404, 'Result details not found.');
        }

        $selectedExamName = $this->normalizeExamName((string) ($referenceMark->exam?->name ?? ''));
        $selectedAcademicYearId = (int) ($referenceMark->academic_year_id ?? 0);
        $selectedClassId = (int) ($referenceMark->class_id ?? 0);
        $selectedSectionId = (int) ($referenceMark->section_id ?? 0);

        $marks = ExamMark::with(['student.class', 'section', 'exam.academicYear', 'subject'])
            ->where('student_id', $student)
            ->where('class_id', $selectedClassId)
            ->where('section_id', $selectedSectionId)
            ->where('academic_year_id', $selectedAcademicYearId)
            ->whereHas('exam', function ($q) use ($selectedExamName, $selectedClassId, $selectedSectionId) {
                $q->where('result_declared', 1)
                    ->where('class_id', $selectedClassId)
                    ->where(function ($sq) use ($selectedSectionId) {
                        $sq->where('section_id', $selectedSectionId)
                            ->orWhereNull('section_id');
                    });
                $this->applyExamNameFilter($q, $selectedExamName);
            })
            ->orderBy('subject_id')
            ->get();

        if ($marks->isEmpty()) {
            abort(404, 'Result details not found.');
        }

        $first = $marks->first();
        $studentModel = $first->student;
        $section = $first->section;
        $examModel = $first->exam;
        $academicYearName = $examModel?->academicYear?->name ?? '-';
        $declaredDate = !empty($examModel?->updated_at)
            ? \Carbon\Carbon::parse($examModel->updated_at)->format('d M Y')
            : '-';

        $subjectRows = $marks->map(function ($mark) {
            $obtained = $mark->marks_obtained;
            $passing = $mark->exam?->passing_mark;
            $status = '-';
            if ($obtained !== null && $passing !== null) {
                $status = ((float) $obtained >= (float) $passing) ? 'Pass' : 'Fail';
            }
            return (object) [
                'subject_name' => $mark->subject->name ?? '-',
                'total_mark' => $mark->exam->total_mark ?? '-',
                'passing_mark' => $passing ?? '-',
                'obtained_mark' => ($status === 'Fail') ? '-' : ($obtained ?? '-'),
                'status' => $status,
            ];
        });

        $totalObtained = (float) $marks->whereNotNull('marks_obtained')->sum('marks_obtained');
        $totalMarks = (float) $marks->sum(fn($m) => (float) ($m->exam->total_mark ?? 0));
        $overallPercentage = $totalMarks > 0 ? (($totalObtained / $totalMarks) * 100) : null;
        $hasPassingRules = $marks->contains(fn($m) => $m->exam?->passing_mark !== null);
        if ($hasPassingRules) {
            $overallPass = $marks->count() > 0
                && $marks->every(function ($m) {
                    return $m->marks_obtained !== null
                        && $m->exam?->passing_mark !== null
                        && (float) $m->marks_obtained >= (float) $m->exam->passing_mark;
                });
        } else {
            $overallPass = $marks->count() > 0 && $overallPercentage !== null && $overallPercentage >= 60;
        }
        $overallResult = $overallPass ? 'Pass' : 'Fail';

        $role = strtolower(trim((string) session('role')));
        if ($overallResult === 'Pass') {
            $resultMessage = ($role === 'student' || $role === 'parent') 
                ? 'CONGRATULATIONS!! You have passed this exam.' 
                : 'Congratulations! The student has passed this exam.';
        } else {
            $resultMessage = ($role === 'student' || $role === 'parent') 
                ? 'Sorry! You have not cleared exam.' 
                : 'Student has failed in one or more subjects. Please improve in weak subjects.';
        }

        $backRoute = route('results.index');
        $layout = $request->boolean('print') ? 'layouts.print' : 'layouts.admin';

        $overallGrade = $this->resolveGrade($overallPercentage);
        $obtainedInWords = $this->numberToWords((float) $totalObtained);

        // Adjust for fail hyphenation requirement
        $displayPercentage = ($overallResult === 'Fail') ? '-' : ($overallPercentage !== null ? number_format($overallPercentage, 2) . '%' : '-');
        $displayGrade = ($overallResult === 'Fail') ? '-' : $overallGrade;

        return view('results.teacher-view', compact(
            'studentModel',
            'section',
            'examModel',
            'academicYearName',
            'declaredDate',
            'subjectRows',
            'overallResult',
            'resultMessage',
            'backRoute',
            'layout',
            'totalObtained',
            'totalMarks',
            'displayPercentage',
            'displayGrade',
            'obtainedInWords'
        ));
    }

    private function resolveGrade($percentage)
    {
        if ($percentage === null || $percentage < 0) return '-';
        if ($percentage >= 90) return 'A+';
        if ($percentage >= 80) return 'A';
        if ($percentage >= 70) return 'B';
        if ($percentage >= 60) return 'C';
        if ($percentage >= 50) return 'D';
        if ($percentage >= 33) return 'E';
        return 'F';
    }

    private function numberToWords($number)
    {
        $hyphen      = '-';
        $conjunction = ' and ';
        $separator   = ', ';
        $negative    = 'negative ';
        $decimal     = ' point ';
        $dictionary  = array(
            0                   => 'zero',
            1                   => 'one',
            2                   => 'two',
            3                   => 'three',
            4                   => 'four',
            5                   => 'five',
            6                   => 'six',
            7                   => 'seven',
            8                   => 'eight',
            9                   => 'nine',
            10                  => 'ten',
            11                  => 'eleven',
            12                  => 'twelve',
            13                  => 'thirteen',
            14                  => 'fourteen',
            15                  => 'fifteen',
            16                  => 'sixteen',
            17                  => 'seventeen',
            18                  => 'eighteen',
            19                  => 'nineteen',
            20                  => 'twenty',
            30                  => 'thirty',
            40                  => 'fourty',
            50                  => 'fifty',
            60                  => 'sixty',
            70                  => 'seventy',
            80                  => 'eighty',
            90                  => 'ninety',
            100                 => 'hundred',
            1000                => 'thousand',
            1000000             => 'million',
            1000000000          => 'billion',
            1000000000000       => 'trillion',
            1000000000000000    => 'quadrillion',
            1000000000000000000 => 'quintillion'
        );

        if (!is_numeric($number)) {
            return false;
        }

        if (($number >= 0 && (int) $number < 0) || (int) $number < 0 - PHP_INT_MAX) {
            // overflow
            trigger_error(
                'numberToWords only accepts integers between -' . PHP_INT_MAX . ' and ' . PHP_INT_MAX,
                E_USER_WARNING
            );
            return false;
        }

        if ($number < 0) {
            return $negative . $this->numberToWords(abs($number));
        }

        $string = $fraction = null;

        if (strpos($number, '.') !== false) {
            list($number, $fraction) = explode('.', $number);
        }

        switch (true) {
            case $number < 21:
                $string = $dictionary[$number];
                break;
            case $number < 100:
                $tens   = ((int) ($number / 10)) * 10;
                $units  = $number % 10;
                $string = $dictionary[$tens];
                if ($units) {
                    $string .= $hyphen . $dictionary[$units];
                }
                break;
            case $number < 1000:
                $hundreds  = $number / 100;
                $remainder = $number % 100;
                $string = $dictionary[$hundreds] . ' ' . $dictionary[100];
                if ($remainder) {
                    $string .= $conjunction . $this->numberToWords($remainder);
                }
                break;
            default:
                $baseUnit = pow(1000, floor(log($number, 1000)));
                $numBaseUnits = (int) ($number / $baseUnit);
                $remainder = $number % $baseUnit;
                $string = $this->numberToWords($numBaseUnits) . ' ' . $dictionary[$baseUnit];
                if ($remainder) {
                    $string .= $remainder < 100 ? $conjunction : $separator;
                    $string .= $this->numberToWords($remainder);
                }
                break;
        }

        if (null !== $fraction && is_numeric($fraction)) {
            $string .= $decimal;
            $words = array();
            foreach (str_split((string) $fraction) as $number) {
                $words[] = $dictionary[$number];
            }
            $string .= implode(' ', $words);
        }

        return ucfirst($string);
    }

    private function normalizeExamName(string $name): string
    {
        $trimmed = trim($name);
        if ($trimmed === '') {
            return '';
        }

        return (string) preg_replace('/\s*-\s*[^-]+$/', '', $trimmed) ?: $trimmed;
    }

    private function applyExamNameFilter($query, string $examName): void
    {
        $normalized = $this->normalizeExamName($examName);
        $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $normalized);

        $query->where(function ($q) use ($normalized, $escaped) {
            $q->where('name', $normalized)
                ->orWhere('name', 'like', $escaped . ' - %');
        });
    }
}
