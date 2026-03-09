<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Room;
use App\Models\TeacherMapping;
use App\Models\Section;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class RoomController extends Controller
{
    private function mappedSectionStudentCountsForRoom(int $roomId): array
    {
        $sectionIds = TeacherMapping::query()
            ->where('room_id', $roomId)
            ->select('section_id')
            ->pluck('section_id')
            ->filter()
            ->unique()
            ->values();

        if ($sectionIds->isEmpty()) {
            return [];
        }

        return Section::query()
            ->whereIn('id', $sectionIds)
            ->with('class:id,name')
            ->orderBy('name')
            ->get(['id', 'name', 'class_id'])
            ->map(function ($section) {
                return [
                    'id' => (int) $section->id,
                    'name' => (string) $section->name,
                    'class_name' => (string) ($section->class->name ?? 'N/A'),
                    'students' => (int) Student::query()->where('section_id', $section->id)->count(),
                ];
            })
            ->values()
            ->all();
    }

    private function canPermission(string $permission): bool
    {
        $user = Auth::user();
        if (!$user || !method_exists($user, 'hasPermission')) {
            return false;
        }

        return $user->hasPermission($permission);
    }

    public function index(Request $request)
    {
        if (!$this->canPermission('room_manage')) {
            abort(403, 'Unauthorized access');
        }

        if ($request->ajax()) {
            $query = Room::query()
                ->addSelect([
                    'teacher_mappings_count' => TeacherMapping::query()
                        ->selectRaw('COUNT(*)')
                        ->whereColumn('room_id', 'rooms.id'),
                ])
                ->latest();

            return datatables()->of($query)
                ->addIndexColumn()
                ->addColumn('status_badge', function ($row) {
                    return (int) $row->status === 1
                        ? '<span class="badge bg-success-subtle text-success">Active</span>'
                        : '<span class="badge bg-danger-subtle text-danger">Inactive</span>';
                })
                ->addColumn('action', function ($row) {
                    $hasMapping = (int) ($row->teacher_mappings_count ?? 0) > 0;

                    return '<div class="d-flex justify-content-end gap-1">
                        <a href="' . route('rooms.edit', $row->id) . '" class="btn-action btn-edit-soft" title="Edit">
                            <i class="fas fa-pen"></i>
                        </a>
                        ' . ($hasMapping
                            ? '<button type="button" class="btn-action btn-delete-soft js-warning-toast" title="Cannot delete: mapping exists" data-warning-message="Cannot delete this room because it is already used in class mapping. Please remove mapping first." style="opacity:.6;cursor:not-allowed;">
                                <i class="fas fa-trash"></i>
                              </button>'
                            : '<form action="' . route('rooms.destroy', $row->id) . '" method="POST" class="js-confirm-form" data-confirm-title="Delete Room" data-confirm-message="Delete this room?">
                                ' . csrf_field() . method_field('DELETE') . '
                                <button class="btn-action btn-delete-soft" title="Delete">
                                    <i class="fas fa-trash"></i>
                                </button>
                              </form>') . '
                    </div>';
                })
                ->rawColumns(['status_badge', 'action'])
                ->make(true);
        }

        return view('rooms.index');
    }

    public function create()
    {
        if (!$this->canPermission('room_manage')) {
            abort(403, 'Unauthorized access');
        }

        return view('rooms.create');
    }

    public function store(Request $request)
    {
        if (!$this->canPermission('room_manage')) {
            abort(403, 'Unauthorized access');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:100|unique:rooms,name',
            'capacity' => 'nullable|integer|min:1|max:5000',
            'status' => 'required|boolean',
        ]);

        Room::create($validated);

        return redirect()->route('rooms.index')->with('success', 'Room created successfully.');
    }

    public function edit($id)
    {
        if (!$this->canPermission('room_manage')) {
            abort(403, 'Unauthorized access');
        }

        $room = Room::findOrFail($id);
        return view('rooms.edit', compact('room'));
    }

    public function update(Request $request, $id)
    {
        if (!$this->canPermission('room_manage')) {
            abort(403, 'Unauthorized access');
        }

        $room = Room::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:100|unique:rooms,name,' . $room->id,
            'capacity' => 'nullable|integer|min:1|max:5000',
            'status' => 'required|boolean',
        ]);

        if ((int) ($validated['status'] ?? 1) === 0 && (int) $room->status !== 0) {
            $mappingCount = (int) TeacherMapping::query()->where('room_id', $room->id)->count();
            if ($mappingCount > 0) {
                throw ValidationException::withMessages([
                    'status' => "Room cannot be set inactive because {$mappingCount} class mapping(s) exist. Please remove mapping first.",
                ]);
            }
        }

        $sectionStudentCounts = $this->mappedSectionStudentCountsForRoom((int) $room->id);
        if (!empty($sectionStudentCounts)) {
            $requiredCapacity = (int) collect($sectionStudentCounts)->max('students');
            $newCapacity = (int) ($validated['capacity'] ?? 0);

            if ($newCapacity < $requiredCapacity) {
                $blockingSections = collect($sectionStudentCounts)
                    ->filter(fn($row) => (int) $row['students'] > $newCapacity)
                    ->map(fn($row) => $row['class_name'] . ' - ' . $row['name'] . ' (' . $row['students'] . ' students)')
                    ->implode(', ');

                return redirect()
                    ->back()
                    ->withInput()
                    ->withErrors([
                        'capacity' => 'Room capacity cannot be less than mapped section student strength. Blocking section(s): ' . $blockingSections . '.',
                    ]);
            }
        }

        $room->update($validated);

        return redirect()->route('rooms.index')->with('success', 'Room updated successfully.');
    }

    public function destroy($id)
    {
        if (!$this->canPermission('room_manage')) {
            abort(403, 'Unauthorized access');
        }

        $room = Room::findOrFail($id);
        if (TeacherMapping::where('room_id', $room->id)->exists()) {
            return redirect()->route('rooms.index')->with('error', 'Room is already assigned in class mapping.');
        }
        $room->delete();

        return redirect()->route('rooms.index')->with('success', 'Room deleted successfully.');
    }
}
