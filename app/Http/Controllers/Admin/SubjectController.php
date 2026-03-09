<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Subject;
use App\Models\Classes;
use App\Models\AcademicYear;
use App\Models\TeacherMapping;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Validation\ValidationException;

class SubjectController extends Controller
{
    private function getSubjectInactiveDependencyCounts(int $subjectId): array
    {
        return [
            'teacher_mappings' => (int) TeacherMapping::query()->where('subject_id', $subjectId)->count(),
        ];
    }

    private function buildSubjectInactiveWarningMessage(array $counts): string
    {
        $reasons = [];
        if ((int) ($counts['teacher_mappings'] ?? 0) > 0) {
            $reasons[] = ((int) $counts['teacher_mappings']) . ' teacher mapping(s)';
        }

        if (empty($reasons)) {
            return 'Subject can be set inactive.';
        }

        return 'Subject cannot be set inactive because it has ' . implode(', ', $reasons) . '. Please remove mapping first.';
    }

    private function validateSubjectPayload(Request $request, ?Subject $subject = null): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:50', 'regex:/^[A-Za-z][A-Za-z0-9\s\-\&\(\)]*$/'],
            'subject_code' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9\-]+$/'],
            'class_id' => ['required', 'integer', 'exists:classes,id'],
            'status' => ['required', 'in:0,1'],
        ], [
            'name.required' => 'Please enter subject name.',
            'name.max' => 'Subject name must be at most 50 characters.',
            'name.regex' => 'Subject name can contain letters, numbers, spaces and - & ( ) only.',
            'subject_code.required' => 'Please enter subject code.',
            'subject_code.max' => 'Subject code must be at most 20 characters.',
            'subject_code.regex' => 'Subject code can contain only letters, numbers and hyphen.',
            'class_id.required' => 'Please select class.',
            'class_id.exists' => 'Selected class is invalid.',
            'status.required' => 'Please select status.',
            'status.in' => 'Selected status is invalid.',
        ]);

        $normalizedName = trim((string) preg_replace('/\s+/', ' ', $validated['name']));
        $normalizedCode = strtoupper(trim((string) preg_replace('/\s+/', '', $validated['subject_code'])));
        $class = Classes::query()->select('id', 'academic_year_id')->find((int) $validated['class_id']);

        if (!$class) {
            throw ValidationException::withMessages([
                'class_id' => 'Selected class is invalid.',
            ]);
        }

        $sessionYearId = (int) session('selected_academic_year_id', 0);
        if ($sessionYearId > 0 && (int) $class->academic_year_id !== $sessionYearId) {
            throw ValidationException::withMessages([
                'class_id' => 'Selected class does not belong to current academic year context.',
            ]);
        }

        $academicYearId = (int) ($class->academic_year_id ?: $sessionYearId ?: AcademicYear::where('is_active', 1)->value('id'));
        if ($academicYearId <= 0) {
            throw ValidationException::withMessages([
                'class_id' => 'No active academic year found for selected class.',
            ]);
        }

        $duplicateName = Subject::query()
            ->where('academic_year_id', $academicYearId)
            ->where('class_id', (int) $class->id)
            ->whereRaw('LOWER(TRIM(name)) = ?', [strtolower($normalizedName)])
            ->when($subject?->id, fn($q) => $q->where('id', '!=', $subject->id))
            ->exists();

        if ($duplicateName) {
            throw ValidationException::withMessages([
                'name' => 'This subject name already exists for selected class.',
            ]);
        }

        $duplicateCode = Subject::query()
            ->where('academic_year_id', $academicYearId)
            ->whereRaw('UPPER(TRIM(subject_code)) = ?', [$normalizedCode])
            ->when($subject?->id, fn($q) => $q->where('id', '!=', $subject->id))
            ->exists();

        if ($duplicateCode) {
            throw ValidationException::withMessages([
                'subject_code' => 'This subject code already exists for current academic year.',
            ]);
        }

        return [
            'name' => $normalizedName,
            'subject_code' => $normalizedCode,
            'class_id' => (int) $class->id,
            'academic_year_id' => $academicYearId,
            'status' => (int) $validated['status'],
        ];
    }

    /**
     * Subject list (Datatable)
     */
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $yearId = session('selected_academic_year_id');
            $rawClassId = trim((string) $request->input('class_id', ''));
            $selectedClassId = ctype_digit($rawClassId) ? (int) $rawClassId : 0;
            $subjects = Subject::with(['class'])
                ->withCount(['teacherMappings', 'timetables', 'homeworks', 'examMarks'])
                ->when($yearId, function ($query) use ($yearId) {
                    $query->whereHas('class', function ($q) use ($yearId) {
                        $q->where('academic_year_id', $yearId);
                    });
                })
                ->when($selectedClassId > 0, function ($query) use ($selectedClassId) {
                    $query->where('class_id', $selectedClassId);
                })
                ->latest();

            return DataTables::of($subjects)
                ->addIndexColumn()

                ->addColumn('class', function ($row) {
                    return '<span class="fw-semibold">' . ($row->class->name ?? 'N/A') . '</span>';
                })

                ->addColumn('status', function ($row) {
                    return $row->status
                        ? '<span class="badge bg-success">Active</span>'
                        : '<span class="badge bg-danger">Inactive</span>';
                })

                ->addColumn('action', function ($row) {
                    $hasMappings = ((int) $row->teacher_mappings_count > 0)
                        || ((int) $row->timetables_count > 0)
                        || ((int) $row->homeworks_count > 0)
                        || ((int) $row->exam_marks_count > 0);

                    $warningMessage = 'This subject is mapped with other records. Please remove mapping first.';
                    return '
                    <div class="d-flex justify-content-end gap-1">

                        <!-- SHOW -->
                        <a href="' . route('subjects.show', $row->id) . '"
                           class="btn-action btn-view-soft" title="View">
                            <i class="fas fa-eye"></i>
                        </a>

                        <!-- EDIT -->
                        <a href="' . route('subjects.edit', $row->id) . '"
                           class="btn-action btn-edit-soft" title="Edit">
                            <i class="fas fa-pen"></i>
                        </a>

                        <!-- DELETE -->
                        ' . ($hasMappings
                            ? '<button type="button" class="btn-action btn-delete-soft js-warning-toast" data-warning-message="' . e($warningMessage) . '" title="Cannot delete: mapping exists" style="opacity:.6;cursor:not-allowed;"><i class="fas fa-trash"></i></button>'
                            : '<form action="' . route('subjects.destroy', $row->id) . '"
                                  method="POST" class="d-inline js-confirm-form" data-confirm-title="Delete Subject" data-confirm-message="Delete this subject?">
                                ' . csrf_field() . method_field('DELETE') . '
                                <button type="submit" class="btn-action btn-delete-soft" title="Delete">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>') . '

                    </div>';
                })

                ->rawColumns(['class', 'status', 'action'])
                ->make(true);
        }

        $classes = Classes::query()
            ->when(session('selected_academic_year_id'), function ($q) {
                $q->where('academic_year_id', session('selected_academic_year_id'));
            })
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('subjects.index', compact('classes'));
    }

    public function create()
    {
        $classes = Classes::query()
            ->when(session('selected_academic_year_id'), function ($q) {
                $q->where('academic_year_id', session('selected_academic_year_id'));
            })
            ->orderBy('name')
            ->get();

        return view('subjects.create', compact('classes'));
    }

    /**
     * Store
     */
    public function store(Request $request)
    {
        $payload = $this->validateSubjectPayload($request);
        Subject::create($payload);

        return redirect()->route('subjects.index')
            ->with('success', 'Subject created successfully.');
    }

    /**
     * SHOW
     */
    public function show($id)
    {
        $subject = Subject::with(['class'])->findOrFail($id);

        return view('subjects.show', compact('subject'));
    }

    /**
     * EDIT
     */
    public function edit($id)
    {
        $subject = Subject::findOrFail($id);
        $classes = Classes::query()
            ->when(session('selected_academic_year_id'), function ($q) use ($subject) {
                $q->where(function ($sq) use ($subject) {
                    $sq->where('academic_year_id', session('selected_academic_year_id'))
                        ->orWhere('id', $subject->class_id);
                });
            })
            ->orderBy('name')
            ->get();

        return view('subjects.edit', compact('subject', 'classes'));
    }

    /**
     * UPDATE
     */
    public function update(Request $request, $id)
    {
        $subject = Subject::findOrFail($id);
        $payload = $this->validateSubjectPayload($request, $subject);

        if ((int) $payload['status'] === 0 && (int) $subject->status !== 0) {
            $dependencyCounts = $this->getSubjectInactiveDependencyCounts((int) $subject->id);
            $hasDependencies = ((int) $dependencyCounts['teacher_mappings'] > 0);

            if ($hasDependencies) {
                throw ValidationException::withMessages([
                    'status' => $this->buildSubjectInactiveWarningMessage($dependencyCounts),
                ]);
            }
        }

        $subject->update($payload);

        return redirect()->route('subjects.index')
            ->with('success', 'Subject updated successfully.');
    }

    /**
     * DELETE
     */
    public function destroy($id)
    {
        $subject = Subject::findOrFail($id);

        $isMappedInTeacherMapping = TeacherMapping::where('subject_id', $subject->id)->exists();
        $isMappedInTimetable = Timetable::where('subject_id', $subject->id)->exists();
        $isMappedInHomework = Homework::where('subject_id', $subject->id)->exists();
        $isMappedInExamMarks = ExamMark::where('subject_id', $subject->id)->exists();

        if ($isMappedInTeacherMapping || $isMappedInTimetable || $isMappedInHomework || $isMappedInExamMarks) {
            $linkedWith = [];
            if ($isMappedInTeacherMapping) {
                $linkedWith[] = 'Teacher Mapping';
            }
            if ($isMappedInTimetable) {
                $linkedWith[] = 'Timetable';
            }
            if ($isMappedInHomework) {
                $linkedWith[] = 'Homework';
            }
            if ($isMappedInExamMarks) {
                $linkedWith[] = 'Exam Marks';
            }

            return redirect()->route('subjects.index')->with(
                'warning',
                'This subject is already linked with ' . implode(', ', $linkedWith) . '. Please remove mapping first.'
            );
        }

        $subject->delete();

        return redirect()->route('subjects.index')
            ->with('success', 'Subject deleted successfully.');
    }
}
