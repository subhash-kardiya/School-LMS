<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Section;
use App\Models\Classes; // Your Class model
use App\Models\Student;
use App\Models\TeacherMapping;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class SectionController extends Controller
{
    private function getSectionInactiveDependencyCounts(int $sectionId): array
    {
        return [
            'students' => (int) Student::query()->where('section_id', $sectionId)->count(),
            'mappings' => (int) TeacherMapping::query()->where('section_id', $sectionId)->count(),
        ];
    }

    private function buildSectionInactiveWarningMessage(int $studentsCount, int $mappingsCount): string
    {
        $reasons = [];
        if ($studentsCount > 0) {
            $reasons[] = "{$studentsCount} student(s)";
        }
        if ($mappingsCount > 0) {
            $reasons[] = "{$mappingsCount} class mapping(s)";
        }

        if (empty($reasons)) {
            return 'Section can be set inactive.';
        }

        return 'Section cannot be set inactive because it has ' . implode(', ', $reasons) . '. Please remove linked records first.';
    }

    private function validateSectionPayload(Request $request, ?Section $section = null): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z0-9\s\-]+$/'],
            'class_id' => ['required', 'integer', 'exists:classes,id'],
            'capacity' => ['required', 'integer', 'min:1', 'max:200'],
            'status' => ['required', 'in:0,1'],
        ], [
            'name.required' => 'Please enter section name.',
            'name.max' => 'Section name must be at most 30 characters.',
            'name.regex' => 'Section name can contain only letters, numbers, spaces and hyphen.',
            'class_id.required' => 'Please select class.',
            'class_id.exists' => 'Selected class is invalid.',
            'capacity.required' => 'Please enter section capacity.',
            'capacity.integer' => 'Capacity must be a whole number.',
            'capacity.min' => 'Capacity must be at least 1.',
            'capacity.max' => 'Capacity cannot be more than 200.',
            'status.required' => 'Please select status.',
            'status.in' => 'Selected status is invalid.',
        ]);

        $validated['name'] = trim((string) preg_replace('/\s+/', ' ', $validated['name']));
        $normalizedName = strtolower($validated['name']);
        $classId = (int) $validated['class_id'];

        $duplicateName = Section::query()
            ->where('class_id', $classId)
            ->whereRaw('LOWER(TRIM(name)) = ?', [$normalizedName])
            ->when($section?->id, fn($q) => $q->where('id', '!=', $section->id))
            ->exists();

        if ($duplicateName) {
            throw ValidationException::withMessages([
                'name' => 'This section name already exists for selected class.',
            ]);
        }

        if ($section) {
            // Count by section only so capacity cannot be reduced below actual assigned students,
            // even if class_id is changed in the same update request.
            $currentStudentsCount = Student::query()
                ->where('section_id', $section->id)
                ->count();

            if ((int) $validated['capacity'] < $currentStudentsCount) {
                throw ValidationException::withMessages([
                    'capacity' => "Capacity cannot be less than currently assigned students ({$currentStudentsCount}).",
                ]);
            }
        }

        return $validated;
    }

    // List all sections
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $rawClassId = trim((string) $request->input('class_id', ''));
            $selectedClassId = ctype_digit($rawClassId) ? (int) $rawClassId : 0;
            $query = Section::with('class')
                ->withCount('students')
                ->whereHas('class', function($q) {
                    $q->when(session('selected_academic_year_id'), function($sq) {
                        $sq->where('academic_year_id', session('selected_academic_year_id'));
                    });
                })
                ->when($selectedClassId > 0, function ($q) use ($selectedClassId) {
                    $q->where('class_id', $selectedClassId);
                })
                ->latest();
            return datatables()->of($query)
                ->addIndexColumn()
                ->addColumn('class_name', function($row){
                    return $row->class ? '<span class="fw-semibold text-dark">'.$row->class->name.'</span>' : '<span class="text-muted small">N/A</span>';
                })
                ->addColumn('status', function($row){
                    return $row->status == 1
                        ? '<span class="badge-soft-success">Active</span>'
                        : '<span class="badge-soft-danger">Inactive</span>';
                })
                ->addColumn('capacity', function($row){
                    return $row->capacity !== null
                        ? '<span class="fw-semibold text-dark">'.$row->capacity.'</span>'
                        : '<span class="text-muted small">N/A</span>';
                })
                ->addColumn('action', function($row){
                    $actions = '<div class="d-flex justify-content-end gap-1">
                        <a href="'.route('section.show', $row->id).'" class="btn-action btn-view-soft" title="View"><i class="fas fa-eye"></i></a>
                        <a href="'.route('section.edit', $row->id).'" class="btn-action btn-edit-soft" title="Edit"><i class="fas fa-pen"></i></a>';

                    if ((int) $row->students_count > 0) {
                        $actions .= '<button type="button" class="btn-action btn-delete-soft js-warning-toast" title="Cannot delete: students are assigned" data-warning-message="Cannot delete this section because students are assigned. Please shift students first." style="opacity:.6;cursor:not-allowed;"><i class="fas fa-trash"></i></button>';
                    } else {
                        $actions .= '<form action="'.route('section.destroy', $row->id).'" method="POST" class="d-inline js-confirm-form" data-confirm-title="Delete Section" data-confirm-message="Delete this section?">
                            ' . csrf_field() . method_field('DELETE') . '
                            <button type="submit" class="btn-action btn-delete-soft" title="Delete"><i class="fas fa-trash"></i></button>
                        </form>';
                    }

                    $actions .= '</div>';
                    return $actions;
                })
                ->filterColumn('class_name', function($query, $keyword) {
                    $query->whereHas('class', function($q) use ($keyword) {
                        $q->where('name', 'like', "%{$keyword}%");
                    });
                })
                ->rawColumns(['status', 'action', 'class_name', 'capacity', 'DT_RowIndex'])
                ->make(true);
        }
        $classes = Classes::query()
            ->when(session('selected_academic_year_id'), function ($q) {
                $q->where('academic_year_id', session('selected_academic_year_id'));
            })
            ->orderBy('name')
            ->get(); // For dropdown in add form and list filter
        return view('section.index', compact('classes'));
    }

    public function create()
    {
        $classes = Classes::query()
            ->when(session('selected_academic_year_id'), function ($q) {
                $q->where('academic_year_id', session('selected_academic_year_id'));
            })
            ->orderBy('name')
            ->get();

        return view('section.create', compact('classes'));
    }

    public function show($id)
    {
        $section = Section::with('class')->findOrFail($id);
        return view('section.show', compact('section'));
    }

    public function edit($id)
    {
        $section = Section::findOrFail($id);
        $currentStudentsCount = Student::query()->where('section_id', $section->id)->count();
        $classes = Classes::query()
            ->when(session('selected_academic_year_id'), function ($q) {
                $q->where('academic_year_id', session('selected_academic_year_id'));
            })
            ->orderBy('name')
            ->get();
        return view('section.edit', compact('section', 'classes', 'currentStudentsCount'));
    }

    public function update(Request $request, $id)
    {
        $section = Section::findOrFail($id);
        $payload = $this->validateSectionPayload($request, $section);

        if ((int) $payload['status'] === 0 && (int) $section->status !== 0) {
            $dependencyCounts = $this->getSectionInactiveDependencyCounts((int) $section->id);
            if ((int) $dependencyCounts['students'] > 0 || (int) $dependencyCounts['mappings'] > 0) {
                throw ValidationException::withMessages([
                    'status' => $this->buildSectionInactiveWarningMessage(
                        (int) $dependencyCounts['students'],
                        (int) $dependencyCounts['mappings']
                    ),
                ]);
            }
        }

        $currentStudentsCount = Student::query()->where('section_id', $section->id)->count();
        if ((int) $payload['capacity'] < $currentStudentsCount) {
            throw ValidationException::withMessages([
                'capacity' => "Capacity cannot be less than currently assigned students ({$currentStudentsCount}).",
            ]);
        }

        $section->update([
            'name' => $payload['name'],
            'class_id' => (int) $payload['class_id'],
            'capacity' => (int) $payload['capacity'],
            'status' => (int) $payload['status'],
        ]);

        return redirect()->route('section.index')->with('success', 'Section updated successfully!');
    }

    // Store new section
    public function store(Request $request)
    {
        $payload = $this->validateSectionPayload($request);

        Section::create([
            'name' => $payload['name'],
            'class_id' => (int) $payload['class_id'],
            'capacity' => (int) $payload['capacity'],
            'status' => (int) $payload['status'],
        ]);
        return redirect()->route('section.index')->with('success', 'Section added successfully!');
    }

    // Delete section
    public function destroy($id)
    {
        $section = Section::findOrFail($id);

        $studentsCount = Student::where('section_id', $section->id)->count();
        if ($studentsCount > 0) {
            return redirect()
                ->route('section.index')
                ->with('warning', "This section has {$studentsCount} assigned student(s). Please shift students first, then delete.");
        }

        $section->delete();
        return redirect()->route('section.index')->with('success', 'Section deleted successfully!');
    }
}
