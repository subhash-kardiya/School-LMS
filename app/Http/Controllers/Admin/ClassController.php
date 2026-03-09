<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Classes;
use Illuminate\Http\Request;
use App\Models\AcademicYear;
use App\Models\Teacher;
use App\Models\Student;
use App\Models\Section;
use App\Models\TeacherMapping;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;

class ClassController extends Controller
{
    private function getClassDeleteDependencyCounts(int $classId): array
    {
        $studentsCount = Student::query()->where('class_id', $classId)->count();
        $sectionsCount = Section::query()->where('class_id', $classId)->count();
        $teacherMappingsCount = TeacherMapping::query()
            ->whereIn('section_id', Section::query()->select('id')->where('class_id', $classId))
            ->count();

        return [
            'students' => $studentsCount,
            'sections' => $sectionsCount,
            'mappings' => $teacherMappingsCount,
        ];
    }

    private function buildClassDeleteWarningMessage(int $studentsCount, int $sectionsCount, int $teacherMappingsCount): string
    {
        $reasons = [];
        if ($studentsCount > 0) {
            $reasons[] = "{$studentsCount} student(s)";
        }
        if ($sectionsCount > 0) {
            $reasons[] = "{$sectionsCount} section(s)";
        }
        if ($teacherMappingsCount > 0) {
            $reasons[] = "{$teacherMappingsCount} teacher mapping(s)";
        }

        if (empty($reasons)) {
            return 'Delete this class?';
        }

        return 'Cannot delete this class because it has ' . implode(', ', $reasons) . '. Please remove linked records first.';
    }

    private function buildClassInactiveWarningMessage(int $studentsCount, int $sectionsCount, int $teacherMappingsCount): string
    {
        $reasons = [];
        if ($studentsCount > 0) {
            $reasons[] = "{$studentsCount} student(s)";
        }
        if ($sectionsCount > 0) {
            $reasons[] = "{$sectionsCount} section(s)";
        }
        if ($teacherMappingsCount > 0) {
            $reasons[] = "{$teacherMappingsCount} class mapping(s)";
        }

        if (empty($reasons)) {
            return 'Class can be set inactive.';
        }

        return 'Class cannot be set inactive because it has ' . implode(', ', $reasons) . '. Please remove linked records first.';
    }

    private function validateClassPayload(Request $request, ?int $ignoreClassId = null): array
    {
        $activeYearId = (int) (AcademicYear::where('is_active', 1)->where('is_locked', 0)->value('id') ?? 0);
        if ($activeYearId <= 0) {
            abort(422, 'No active academic year available.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'regex:/^[A-Za-z0-9\s\-]+$/'],
            'academic_year_id' => [
                'required',
                'integer',
                Rule::exists('academic_years', 'id')->where(fn ($q) => $q->where('is_active', 1)->where('is_locked', 0)),
            ],
            'class_teacher_id' => ['required', 'integer', 'exists:teachers,id'],
            'status' => ['required', 'integer', 'in:0,1'],
        ], [
            'name.required' => 'Class name is required.',
            'name.regex' => 'Class name may contain only letters, numbers, spaces and hyphen.',
            'academic_year_id.required' => 'Academic year is required.',
            'academic_year_id.exists' => 'Selected academic year is invalid or inactive.',
            'class_teacher_id.required' => 'Class teacher is required.',
            'class_teacher_id.exists' => 'Selected teacher not found.',
            'status.required' => 'Status is required.',
            'status.in' => 'Invalid status selected.',
        ]);

        $normalizedName = trim((string) preg_replace('/\s+/', ' ', (string) $validated['name']));
        $validated['name'] = $normalizedName;

        $duplicateName = Classes::query()
            ->where('academic_year_id', $activeYearId)
            ->whereRaw('LOWER(TRIM(name)) = ?', [strtolower($normalizedName)])
            ->when($ignoreClassId, fn($q) => $q->where('id', '!=', $ignoreClassId))
            ->exists();

        if ($duplicateName) {
            throw ValidationException::withMessages([
                'name' => 'This class name already exists for active academic year.',
            ]);
        }

        $teacherAlreadyAssigned = Classes::query()
            ->where('academic_year_id', $activeYearId)
            ->where('class_teacher_id', (int) $validated['class_teacher_id'])
            ->when($ignoreClassId, fn($q) => $q->where('id', '!=', $ignoreClassId))
            ->exists();

        if ($teacherAlreadyAssigned) {
            throw ValidationException::withMessages([
                'class_teacher_id' => 'This teacher is already assigned as class teacher in active academic year.',
            ]);
        }

        $validated['academic_year_id'] = $activeYearId;
        return $validated;
    }

    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = Classes::with(['teacher', 'academicYear'])
                ->addSelect([
                    'students_count' => Student::query()
                        ->selectRaw('COUNT(*)')
                        ->whereColumn('class_id', 'classes.id'),
                    'sections_count' => Section::query()
                        ->selectRaw('COUNT(*)')
                        ->whereColumn('class_id', 'classes.id'),
                    'teacher_mappings_count' => TeacherMapping::query()
                        ->selectRaw('COUNT(*)')
                        ->whereIn(
                            'section_id',
                            Section::query()
                                ->select('id')
                                ->whereColumn('class_id', 'classes.id')
                        ),
                ])
                ->when(session('selected_academic_year_id'), function($q) {
                    $q->where('academic_year_id', session('selected_academic_year_id'));
                })
                ->when($request->filled('class_name'), function ($q) use ($request) {
                    $q->where('name', $request->input('class_name'));
                })
                ->latest();
            return datatables()->of($query)
                ->addIndexColumn()
                ->addColumn('academic_year', function($row){
                    return $row->academicYear ? '<span class="fw-semibold text-dark">'.$row->academicYear->name.'</span>' : '<span class="text-muted small">N/A</span>';
                })
                ->addColumn('teacher', function($row){
                    return $row->teacher ? '<div class="d-flex align-items-center">
                                <div class="fw-bold text-dark">'.$row->teacher->name.'</div>
                            </div>' : '<span class="text-muted small">N/A</span>';
                })
                ->addColumn('status', function($row){
                    return $row->status == 1 
                        ? '<span class="badge-soft-success">Active</span>' 
                        : '<span class="badge-soft-danger">Inactive</span>';
                })
                ->addColumn('action', function($row){
                    $studentsCount = (int) ($row->students_count ?? 0);
                    $sectionsCount = (int) ($row->sections_count ?? 0);
                    $teacherMappingsCount = (int) ($row->teacher_mappings_count ?? 0);
                    $hasDeleteDependencies = ($studentsCount > 0) || ($sectionsCount > 0) || ($teacherMappingsCount > 0);
                    $warningMessage = $this->buildClassDeleteWarningMessage($studentsCount, $sectionsCount, $teacherMappingsCount);

                    return '<div class="d-flex justify-content-end gap-1">
                        <a href="'.route('classes.show', $row->id).'" class="btn-action btn-view-soft" title="View"><i class="fas fa-eye"></i></a>
                        <a href="'.route('classes.edit', $row->id).'" class="btn-action btn-edit-soft" title="Edit"><i class="fas fa-pen"></i></a>
                        ' . ($hasDeleteDependencies
                            ? '<button type="button" class="btn-action btn-delete-soft js-warning-toast" data-warning-message="' . e($warningMessage) . '" title="Cannot delete: dependencies exist" style="opacity:.6;cursor:not-allowed;"><i class="fas fa-trash"></i></button>'
                            : '<form action="'.route('classes.destroy', $row->id).'" method="POST" class="d-inline js-confirm-form" data-confirm-title="Delete Class" data-confirm-message="Delete this class?">
                                ' . csrf_field() . method_field('DELETE') . '
                                <button type="submit" class="btn-action btn-delete-soft" title="Delete"><i class="fas fa-trash"></i></button>
                            </form>') . '
                    </div>';
                })
                ->filterColumn('academic_year', function($query, $keyword) {
                    $query->whereHas('academicYear', function($q) use ($keyword) {
                        $q->where('name', 'like', "%{$keyword}%");
                    });
                })
                ->filterColumn('teacher', function($query, $keyword) {
                    $query->whereHas('teacher', function($q) use ($keyword) {
                        $q->where('name', 'like', "%{$keyword}%");
                    });
                })
                ->rawColumns(['status', 'action', 'academic_year', 'teacher', 'DT_RowIndex'])
                ->make(true);
        }
        $classes = Classes::query()
            ->when(session('selected_academic_year_id'), function ($q) {
                $q->where('academic_year_id', session('selected_academic_year_id'));
            })
            ->select('name')
            ->distinct()
            ->orderBy('name')
            ->get();
        return view('classes.index', compact('classes'));
    }

   public function create()
{
    $academicYears = AcademicYear::where('is_active', 1)->where('is_locked', 0)->orderBy('name')->get(); // Active academic year only
    $teachers = Teacher::all(); // Teachers fetch

    return view('classes.create', compact('academicYears', 'teachers'));
}
    public function store(Request $request)
    {
        $payload = $this->validateClassPayload($request);
        $payload = [
            'name' => $payload['name'],
            'academic_year_id' => $payload['academic_year_id'],
            'class_teacher_id' => $payload['class_teacher_id'],
            'status' => $payload['status'],
        ];
        Classes::create($payload);

        return redirect()->route('classes.index')->with('success', 'Class added successfully.');
    }

    public function show($id)
    {
        $class = Classes::findOrFail($id);
        $academicYears = AcademicYear::where('is_active', 1)->where('is_locked', 0)->orderBy('name')->get();
        $teachers = Teacher::all();

        return view('classes.show', compact('class', 'academicYears', 'teachers'));
    }

    public function edit($id) {
        $class = Classes::findOrFail($id);
        $academicYears = AcademicYear::where('is_active', 1)->where('is_locked', 0)->orderBy('name')->get();
        $teachers = Teacher::all();

        return view('classes.edit', compact('class', 'academicYears', 'teachers'));
    }

public function update(Request $request, $id) {
    $payload = $this->validateClassPayload($request, (int) $id);

    $class = Classes::findOrFail($id);
    if ((int) $payload['status'] === 0 && (int) $class->status !== 0) {
        $dependencyCounts = $this->getClassDeleteDependencyCounts((int) $class->id);
        if (
            (int) $dependencyCounts['students'] > 0 ||
            (int) $dependencyCounts['sections'] > 0 ||
            (int) $dependencyCounts['mappings'] > 0
        ) {
            throw ValidationException::withMessages([
                'status' => $this->buildClassInactiveWarningMessage(
                    (int) $dependencyCounts['students'],
                    (int) $dependencyCounts['sections'],
                    (int) $dependencyCounts['mappings']
                ),
            ]);
        }
    }

    $payload = [
        'name' => $payload['name'],
        'academic_year_id' => $payload['academic_year_id'],
        'class_teacher_id' => $payload['class_teacher_id'],
        'status' => $payload['status'],
    ];
    $class->update($payload);
    return redirect()->route('classes.index')->with('success', 'Class updated successfully.');
}

public function destroy($id) {
    $class = Classes::findOrFail($id);

    $dependencyCounts = $this->getClassDeleteDependencyCounts((int) $class->id);
    if (
        (int) $dependencyCounts['students'] > 0 ||
        (int) $dependencyCounts['sections'] > 0 ||
        (int) $dependencyCounts['mappings'] > 0
    ) {
        return redirect()
            ->route('classes.index')
            ->with(
                'warning',
                $this->buildClassDeleteWarningMessage(
                    (int) $dependencyCounts['students'],
                    (int) $dependencyCounts['sections'],
                    (int) $dependencyCounts['mappings']
                )
            );
    }

    $class->delete();
    return redirect()->route('classes.index')->with('success', 'Class deleted successfully.');
}

}
