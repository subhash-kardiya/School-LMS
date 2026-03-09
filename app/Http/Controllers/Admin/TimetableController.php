<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Timetable;
use App\Models\Classes;
use App\Models\Section;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeacherMapping;
use App\Models\TimetableSetting;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Collection;

class TimetableController extends Controller
{
    private function resolveSelectedParentStudent(Collection $students, ?int $requestedStudentId = null): ?Student
    {
        $selectedId = $requestedStudentId ?: (int) session('selected_parent_child_id', 0);
        $student = $selectedId > 0 ? $students->firstWhere('id', $selectedId) : null;

        if (!$student) {
            $student = $students->first();
        }

        if ($student) {
            session(['selected_parent_child_id' => (int) $student->id]);
        }

        return $student;
    }

    private function uniqueClassesByName(Collection $classes): Collection
    {
        return $classes
            ->filter(fn($class) => !empty($class->name))
            ->sortBy('id')
            ->unique(function ($class) {
                return strtolower(trim((string) $class->name));
            })
            ->values();
    }

    private function normalizeTimeValue(?string $time): string
    {
        $time = trim((string) $time);
        if ($time === '') {
            return '';
        }

        return date('H:i', strtotime($time));
    }

    private function canPermission(string $permission): bool
    {
        $user = Auth::user();
        if (!$user || !method_exists($user, 'hasPermission')) {
            return false;
        }
        return $user->hasPermission($permission);
    }

    private function hasTimeConflict(array $data, ?int $ignoreId = null): ?string
    {
        $classOverlap = Timetable::query()
            ->where('day_of_week', $data['day_of_week'])
            ->where('class_id', $data['class_id'])
            ->where('section_id', $data['section_id'])
            ->where(function ($q) use ($data) {
                $q->where('start_time', '<', $data['end_time'])
                    ->where('end_time', '>', $data['start_time']);
            });

        if ($ignoreId) {
            $classOverlap->where('id', '!=', $ignoreId);
        }

        if ($classOverlap->exists()) {
            return 'This class already has an entry in the selected time slot. Please choose a different slot.';
        }

        if (empty($data['teacher_id']) && empty($data['room'])) {
            return null;
        }

        $query = Timetable::query()
            ->where('day_of_week', $data['day_of_week'])
            ->where(function ($q) use ($data) {
                if (!empty($data['teacher_id'])) {
                    $q->where('teacher_id', $data['teacher_id']);
                }
                if (!empty($data['room'])) {
                    if (!empty($data['teacher_id'])) {
                        $q->orWhere('room', $data['room']);
                    } else {
                        $q->where('room', $data['room']);
                    }
                }
            })
            ->where(function ($q) use ($data) {
                $q->where('start_time', '<', $data['end_time'])
                    ->where('end_time', '>', $data['start_time']);
            });

        if ($ignoreId) {
            $query->where('id', '!=', $ignoreId);
        }

        $conflict = $query->first();
        if (!$conflict) {
            return null;
        }

        if ($conflict->teacher_id === (int) $data['teacher_id']) {
            return 'Selected teacher is already assigned in another class at this time. Please choose a different slot.';
        }
        return 'Selected room is already occupied at this time. Please choose a different slot.';
    }

    private function getSetting(?int $classId, ?int $sectionId): ?TimetableSetting
    {
        if (!$classId || !$sectionId) {
            return null;
        }

        return TimetableSetting::where('class_id', $classId)
            ->where('section_id', $sectionId)
            ->latest('id')
            ->first();
    }

    public function classIndex(Request $request)
    {
        if (!$this->canPermission('timetable.manage_all')) {
            abort(403, 'Unauthorized access');
        }

        $query = Timetable::with(['class', 'section', 'subject', 'teacher'])
            ->latest();

        if ($request->filled('class_id')) {
            $query->where('class_id', $request->class_id);
        }
        if ($request->filled('section_id')) {
            $query->where('section_id', $request->section_id);
        }

        $classes = $this->uniqueClassesByName(Classes::with(['sections'])->get());
        $sections = Section::whereHas('class')->get();
        $subjects = Subject::query()
            ->orderBy('name')
            ->get();
        $subjectMappings = TeacherMapping::with(['subject', 'teacher', 'section', 'room'])
            ->get()
            ->map(function ($map) {
                return [
                    'section_id' => $map->section_id,
                    'subject_id' => $map->subject_id,
                    'subject_name' => $map->subject?->name,
                    'teacher_id' => $map->teacher_id,
                    'teacher_name' => $map->teacher?->name,
                    'class_id' => $map->section?->class_id,
                    'room' => $map->room?->name,
                ];
            });
        $teacherIds = $subjectMappings->pluck('teacher_id')->filter()->unique()->values();
        $teachers = $teacherIds->isEmpty()
            ? collect()
            : Teacher::whereIn('id', $teacherIds)->orderBy('name')->get();
        return view('timetable.class', compact(
            'classes',
            'sections',
            'subjects',
            'teachers',
            'subjectMappings'
        ));
    }

    public function store(Request $request)
    {
        if (!$this->canPermission('timetable.manage_all')) {
            abort(403, 'Unauthorized access');
        }

        $payload = $request->validate([
            'class_id' => 'required|exists:classes,id',
            'section_id' => 'required|exists:sections,id',
            'subject_id' => 'required|exists:subjects,id',
            'teacher_id' => 'nullable|exists:teachers,id',
            'day_of_week' => 'required|in:Monday,Tuesday,Wednesday,Thursday,Friday,Saturday',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'room' => 'nullable|string|max:50',
            'status' => 'required|in:0,1',
        ]);

        $payload['status'] = filter_var($payload['status'], FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
        if (!Section::whereKey($payload['section_id'])->where('class_id', $payload['class_id'])->exists()) {
            return back()->withErrors(['section_id' => 'Selected section is not mapped to selected class.'])->withInput();
        }

        $setting = $this->getSetting((int) $payload['class_id'], (int) $payload['section_id']);
        if (!$setting) {
            return back()->withErrors(['schedule' => 'Please configure time slots first.'])->withInput();
        }

        $payload['type'] = 'lecture';
        $subject = Subject::find($payload['subject_id']);
        if (!$subject || (int) $subject->class_id !== (int) $payload['class_id']) {
            return back()->withErrors(['subject_id' => 'Subject must be mapped to the selected class.'])->withInput();
        }
        $mapping = TeacherMapping::with('room')
            ->where('section_id', $payload['section_id'])
            ->where('subject_id', $payload['subject_id'])
            ->first();
        if (!$mapping) {
            return back()->withErrors(['subject_id' => 'No teacher mapping found for this subject/section.'])->withInput();
        }
        $payload['teacher_id'] = $mapping->teacher_id;
        if (empty($mapping->room?->name)) {
            return back()->withErrors(['room' => 'Room is not assigned in class mapping for this section.'])->withInput();
        }
        $payload['room'] = $mapping->room->name;

        $slots = collect($setting->slots ?? [])->values();
        $slotIndex = $slots->search(function ($slot) use ($payload) {
            $s1 = date('H:i', strtotime($slot['start'] ?? ''));
            $s2 = date('H:i', strtotime($payload['start_time']));
            $e1 = date('H:i', strtotime($slot['end'] ?? ''));
            $e2 = date('H:i', strtotime($payload['end_time']));
            return $s1 === $s2 && $e1 === $e2;
        });
        if ($slotIndex === false) {
            return back()->withErrors(['schedule' => 'Selected time slot is not in schedule settings.'])->withInput();
        }

        $slot = $slots[$slotIndex] ?? null;
        if (!$slot || ($slot['type'] ?? 'period') !== 'period') {
            return back()->withErrors(['schedule' => 'Selected slot must be a period.'])->withInput();
        }

        $payload['start_time'] = $slot['start'];
        $payload['end_time'] = $slot['end'];
        $conflictMessage = $this->hasTimeConflict($payload);
        if ($conflictMessage) {
            return back()->withErrors(['schedule' => $conflictMessage])->withInput();
        }

        Timetable::create($payload);

        return redirect()->route('timetable.class')->with('success', 'Timetable created.');
    }

    public function edit($id)
    {
        if (!$this->canPermission('timetable.manage_all')) {
            abort(403, 'Unauthorized access');
        }

        $timetable = Timetable::findOrFail($id);
        $classes = Classes::with('sections')->get();
        $sections = Section::query()->get();
        $subjects = Subject::query()->orderBy('name')->get();
        $subjectMappings = TeacherMapping::with(['subject', 'teacher', 'section', 'room'])->get()
            ->map(function ($map) {
                return [
                    'section_id' => $map->section_id,
                    'subject_id' => $map->subject_id,
                    'subject_name' => $map->subject?->name,
                    'teacher_id' => $map->teacher_id,
                    'teacher_name' => $map->teacher?->name,
                    'class_id' => $map->section?->class_id,
                    'room' => $map->room?->name,
                ];
            });
        $teacherIds = $subjectMappings->pluck('teacher_id')->filter()->unique()->values();
        $teachers = $teacherIds->isEmpty()
            ? collect()
            : Teacher::whereIn('id', $teacherIds)->orderBy('name')->get();

        return view('timetable.edit', compact(
            'timetable',
            'classes',
            'sections',
            'subjects',
            'teachers',
            'subjectMappings'
        ));
    }

    public function update(Request $request, $id)
    {
        if (!$this->canPermission('timetable.manage_all')) {
            abort(403, 'Unauthorized access');
        }

        $payload = $request->validate([
            'class_id' => 'required|exists:classes,id',
            'section_id' => 'required|exists:sections,id',
            'subject_id' => 'required|exists:subjects,id',
            'teacher_id' => 'nullable|exists:teachers,id',
            'day_of_week' => 'required|in:Monday,Tuesday,Wednesday,Thursday,Friday,Saturday',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'room' => 'nullable|string|max:50',
            'status' => 'required|in:0,1',
        ]);

        $payload['status'] = filter_var($payload['status'], FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
        $payload['start_time'] = date('H:i', strtotime($payload['start_time']));
        $payload['end_time'] = date('H:i', strtotime($payload['end_time']));
        if (!Section::whereKey($payload['section_id'])->where('class_id', $payload['class_id'])->exists()) {
            return back()->withErrors(['section_id' => 'Selected section is not mapped to selected class.'])->withInput();
        }

        $setting = $this->getSetting((int) $payload['class_id'], (int) $payload['section_id']);
        if (!$setting) {
            return back()->withErrors(['schedule' => 'Please configure time slots first.'])->withInput();
        }

        $payload['type'] = 'lecture';
        $subject = Subject::find($payload['subject_id']);
        if (!$subject || (int) $subject->class_id !== (int) $payload['class_id']) {
            return back()->withErrors(['subject_id' => 'Subject must be mapped to the selected class.'])->withInput();
        }
        $mapping = TeacherMapping::with('room')
            ->where('section_id', $payload['section_id'])
            ->where('subject_id', $payload['subject_id'])
            ->first();
        if (!$mapping) {
            return back()->withErrors(['subject_id' => 'No teacher mapping found for this subject/section.'])->withInput();
        }
        $payload['teacher_id'] = $mapping->teacher_id;
        if (empty($mapping->room?->name)) {
            return back()->withErrors(['room' => 'Room is not assigned in class mapping for this section.'])->withInput();
        }
        $payload['room'] = $mapping->room->name;

        $conflictMessage = $this->hasTimeConflict($payload, (int) $id);
        if ($conflictMessage) {
            return back()->withErrors(['schedule' => $conflictMessage])->withInput();
        }

        $timetable = Timetable::findOrFail($id);
        $timetable->update($payload);

        return redirect()->route('timetable.class')->with('success', 'Timetable updated.');
    }

    public function destroy($id)
    {
        if (!$this->canPermission('timetable.manage_all')) {
            abort(403, 'Unauthorized access');
        }

        $timetable = Timetable::findOrFail($id);
        $setting = $this->getSetting($timetable->class_id, $timetable->section_id);
        if ($setting && $setting->status === 'published') {
            abort(403, 'Timetable is published and locked.');
        }

        $timetable->delete();
        return redirect()->route('timetable.class')->with('success', 'Timetable deleted.');
    }

    public function teacherIndex()
    {
        if (session('role') === 'teacher' && request()->is('admin/timetable/teacher')) {
            return redirect()->route('teacher.timetable', request()->query());
        }

        if (!$this->canPermission('timetable.view_own')) {
            abort(403, 'Unauthorized access');
        }

        $teacherId = Auth::id();
        if (!$teacherId && session('role') === 'teacher') {
            $teacherId = session('auth_id');
        }
        $isAdminView = $this->canPermission('timetable.manage_all');

        $timetables = Timetable::with(['class', 'section', 'subject'])
            ->latest();
        if (!$isAdminView) {
            $timetables->where('teacher_id', $teacherId);
        }
        $timetables = $timetables->get();

        $classIds = $timetables->pluck('class_id')->unique()->filter();
        $sectionIds = $timetables->pluck('section_id')->unique()->filter();
        $classes = $classIds->isEmpty() ? collect() : Classes::whereIn('id', $classIds)->get();
        $classes = $this->uniqueClassesByName($classes);
        $sections = $sectionIds->isEmpty() ? collect() : Section::whereIn('id', $sectionIds)->get();

        if ($isAdminView) {
            $teacherIds = $timetables->pluck('teacher_id')->filter()->unique()->values();
            $teachers = $teacherIds->isEmpty()
                ? collect()
                : Teacher::whereIn('id', $teacherIds)->orderBy('name')->get();
        } else {
            $teachers = Teacher::where('id', $teacherId)->get();
        }
        $defaultTeacherId = $isAdminView ? null : $teacherId;

        return view('timetable.teacher', compact('timetables', 'classes', 'sections', 'teachers', 'defaultTeacherId'));
    }

    public function studentIndex()
    {
        if (!$this->canPermission('timetable.view_class')) {
            abort(403, 'Unauthorized access');
        }

        $user = Auth::user();
        if (!$user) {
            abort(403, 'Unauthorized access');
        }

        return view('timetable.student');
    }

    public function parentIndex(Request $request)
    {
        // dd($request->all());
        if (!$this->canPermission('timetable.view_child')) {
            abort(403, 'Unauthorized access');
        }

        $parent = Auth::user();
        if (!$parent || !method_exists($parent, 'students')) {
            abort(403, 'Unauthorized access');
        }

        $students = $parent->students()->where('status', 1)->get();
        $selectedStudent = $this->resolveSelectedParentStudent(
            $students,
            (int) $request->get('student_id', 0)
        );
        $selectedStudentId = (int) ($selectedStudent->id ?? 0);

        $timetables = collect();

        return view('timetable.parent', compact('students', 'selectedStudentId'));
    }

    public function data(Request $request)
    {
        if (!$this->canPermission('timetable.manage_all')) {
            abort(403, 'Unauthorized access');
        }

        $query = Timetable::with(['class', 'section', 'subject', 'teacher'])
            ->latest();

        if (!$request->filled('class_id') || !$request->filled('section_id')) {
            return response()->json(['entries' => [], 'settings' => null]);
        }

        if ($request->filled('class_id')) {
            $query->where('class_id', $request->class_id);
        }
        if ($request->filled('section_id')) {
            $query->where('section_id', $request->section_id);
        }
        if ($request->filled('teacher_id')) {
            $query->where('teacher_id', $request->teacher_id);
        }

        $canEdit = $this->canPermission('timetable.manage_all');
        $canDelete = $this->canPermission('timetable.manage_all');

        $rows = $query->get()->map(function ($row) use ($canEdit, $canDelete) {
            $row->can_edit = $canEdit;
            $row->can_delete = $canDelete;
            $row->edit_url = $canEdit ? route('timetable.edit', $row->id) : null;
            $row->update_url = $canEdit ? route('timetable.update', $row->id) : null;
            $row->delete_url = $canDelete ? route('timetable.destroy', $row->id) : null;
            return $row;
        });

        $first = $rows->first();
        $setting = $first
            ? $this->getSetting($first->class_id, $first->section_id)
            : null;
        return response()->json([
            'entries' => $rows,
            'settings' => $setting,
        ]);
    }

    public function saveSettings(Request $request)
    {
        if (!$this->canPermission('timetable.manage_all')) {
            abort(403, 'Unauthorized access');
        }

        $data = $request->validateWithBag('settings', [
            'class_id' => 'required|exists:classes,id',
            'section_id' => 'required|exists:sections,id',
            'days' => 'required|array|min:1',
            'days.*' => 'string',
            'slots' => 'required|array|min:1',
            'slots.*.start' => 'required|string',
            'slots.*.end' => 'required|string',
            'slots.*.type' => 'required|in:period,break,lunch',
            'status' => 'required|in:draft,published',
        ]);
        if (!Section::whereKey($data['section_id'])->where('class_id', $data['class_id'])->exists()) {
            return back()->withErrors(['section_id' => 'Selected section is not mapped to selected class.'])->withInput();
        }

        $setting = $this->getSetting((int) $data['class_id'], (int) $data['section_id']);
        if ($setting && $setting->status === 'published') {
            abort(403, 'Timetable is published and locked.');
        }

        $normalizedSlots = collect($data['slots'])->map(function ($slot) {
            return [
                'start' => $this->normalizeTimeValue($slot['start'] ?? ''),
                'end' => $this->normalizeTimeValue($slot['end'] ?? ''),
                'type' => $slot['type'] ?? 'period',
            ];
        })->filter(function ($slot) {
            return !empty($slot['start']) && !empty($slot['end']);
        })->values();

        $slotKeys = $normalizedSlots->map(function ($slot) {
            return $slot['start'] . '-' . $slot['end'];
        })->values();

        $outOfRange = Timetable::where('class_id', $data['class_id'])
            ->where('section_id', $data['section_id'])
            ->get()
            ->filter(function ($row) use ($slotKeys) {
                $key = $this->normalizeTimeValue($row->start_time) . '-' . $this->normalizeTimeValue($row->end_time);
                return !$slotKeys->contains($key);
            });

        if ($outOfRange->isNotEmpty()) {
            $ids = $outOfRange->pluck('id')->all();
            Timetable::whereIn('id', $ids)->delete();
        }

        TimetableSetting::updateOrCreate(
            [
                'class_id' => $data['class_id'],
                'section_id' => $data['section_id'],
            ],
            [
                'days' => $data['days'],
                'slots' => $normalizedSlots->all(),
                'status' => $data['status'],
            ]
        );

        return redirect()->route('timetable.class')->with('success', 'Time slots saved.');
    }

    public function teacherData(Request $request)
    {
        if (session('role') === 'teacher' && $request->is('admin/timetable/teacher/data')) {
            return redirect()->route('teacher.timetable.data', $request->query());
        }

        if (!$this->canPermission('timetable.view_own')) {
            abort(403, 'Unauthorized access');
        }

        $teacherId = Auth::id();
        if (!$teacherId && session('role') === 'teacher') {
            $teacherId = session('auth_id');
        }
        $isAdminView = $this->canPermission('timetable.manage_all');

        $baseQuery = Timetable::with(['class', 'section', 'subject', 'teacher'])
            ->where('status', 1)
            ->latest();

        if ($isAdminView) {
            if ($request->filled('teacher_id')) {
                $baseQuery->where('teacher_id', $request->teacher_id);
            }
        } else {
            $baseQuery->where('teacher_id', $teacherId);
        }

        if ($request->filled('class_id')) {
            $baseQuery->where('class_id', $request->class_id);
        }
        if ($request->filled('section_id')) {
            $baseQuery->where('section_id', $request->section_id);
        }

        $rows = (clone $baseQuery)->get()->map(function ($row) {
            $row->can_edit = false;
            $row->can_delete = false;
            return $row;
        });

        $first = $rows->first();
        $setting = $first
            ? $this->getSetting($first->class_id, $first->section_id)
            : null;

        return response()->json([
            'entries' => $rows,
            'settings' => $setting,
        ]);
    }

    public function studentData()
    {
        if (!$this->canPermission('timetable.view_class')) {
            abort(403, 'Unauthorized access');
        }

        $user = Auth::user();
        if (!$user) {
            abort(403, 'Unauthorized access');
        }

        $studentProfile = Student::find($user->id);
        $classId = (int) (($studentProfile->display_class_id ?? null) ?: ($studentProfile->class_id ?? null) ?: ($user->class_id ?? 0));
        $sectionId = (int) (($studentProfile->display_section_id ?? null) ?: ($studentProfile->section_id ?? null) ?: ($user->section_id ?? 0));

        $baseQuery = Timetable::with(['class', 'section', 'subject', 'teacher'])
            ->where('status', 1)
            ->latest();

        if ($classId > 0) {
            $baseQuery->where('class_id', $classId);
        }
        if ($sectionId > 0) {
            $baseQuery->where(function ($q) use ($sectionId) {
                $q->where('section_id', $sectionId)
                    ->orWhereNull('section_id');
            });
        }

        // Do not restrict by academic year for student timetable listing.
        $rows = (clone $baseQuery)->get()->map(function ($row) {
            $row->can_edit = false;
            $row->can_delete = false;
            return $row;
        });

        $setting = $this->getSetting($classId > 0 ? $classId : null, $sectionId > 0 ? $sectionId : null);

        return response()->json([
            'entries' => $rows,
            'settings' => $setting,
        ]);
    }

    public function parentData(Request $request)
    {
        if (!$this->canPermission('timetable.view_child')) {
            abort(403, 'Unauthorized access');
        }

        $parent = Auth::user();
        if (!$parent || !method_exists($parent, 'students')) {
            abort(403, 'Unauthorized access');
        }

        $students = $parent->students()->where('status', 1)->get();
        $selectedStudent = $this->resolveSelectedParentStudent(
            $students,
            (int) $request->get('student_id', 0)
        );
        $selectedStudentId = (int) ($selectedStudent->id ?? 0);
        if (!$selectedStudentId) {
            return response()->json([
                'entries' => [],
                'settings' => null,
            ]);
        }

        $student = $selectedStudent;
        $classId = (int) (($student->display_class_id ?? null) ?: ($student->class_id ?? 0));
        $sectionId = (int) (($student->display_section_id ?? null) ?: ($student->section_id ?? 0));
        $baseQuery = Timetable::with(['class', 'section', 'subject', 'teacher'])
            ->where('status', 1)
            ->latest();

        if ($classId > 0) {
            $baseQuery->where('class_id', $classId);
        }
        if ($sectionId > 0) {
            $baseQuery->where(function ($q) use ($sectionId) {
                $q->where('section_id', $sectionId)
                    ->orWhereNull('section_id');
            });
        }

        // Do not restrict by academic year for child timetable listing.
        $rows = (clone $baseQuery)->get()->map(function ($row) {
            $row->can_edit = false;
            $row->can_delete = false;
            return $row;
        });

        $setting = $this->getSetting($classId > 0 ? $classId : null, $sectionId > 0 ? $sectionId : null);

        return response()->json([
            'entries' => $rows,
            'settings' => $setting,
        ]);
    }
}
