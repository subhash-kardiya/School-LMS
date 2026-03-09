<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Exam;
use App\Models\AcademicYear;
use App\Models\Classes;
use App\Models\Subject;
use App\Models\Section;
use App\Models\TeacherMapping;
use App\Models\Student;
use App\Models\Timetable;
use Illuminate\Validation\Rule;



use App\Models\Room;
use Yajra\DataTables\Facades\DataTables;

class ExamController extends Controller
{
    private function isTeacherUser(): bool
    {
        if (request()->routeIs('teacher.*') || str_starts_with((string) request()->path(), 'teacher/')) {
            return true;
        }

        // Admin URL should always use admin scope filters.
        if (str_starts_with((string) request()->path(), 'admin/')) {
            return false;
        }

        return false;
    }

    // 📄 List page + DataTable
    public function index(Request $request)
    {
        $query = Exam::with(['academicYear', 'class', 'section'])->latest();

        if ($this->isTeacherUser()) {
            $teacherId = (int) (session('auth_id') ?: auth()->id());
            $mappings = TeacherMapping::with(['section', 'subject'])
                ->where('teacher_id', $teacherId)
                ->get();

            if ($mappings->isEmpty()) {
                $query->whereRaw('1 = 0');
            } else {
                $query->where(function ($q) use ($mappings) {
                    foreach ($mappings as $mapping) {
                        if ($mapping->section && $mapping->subject) {
                            $q->orWhere(function ($subQuery) use ($mapping) {
                                $subQuery->where('class_id', $mapping->section->class_id)
                                    ->where(function ($subjectQuery) use ($mapping) {
                                        $subjectQuery->where('subject_name', $mapping->subject->name)
                                            ->orWhereRaw('LOWER(TRIM(subject_name)) = ?', ['all subjects']);
                                    })
                                    ->where(function ($sq) use ($mapping) {
                                        $sq->where('section_id', $mapping->section_id)
                                            ->orWhereNull('section_id');
                                    });
                            });
                        }
                    }
                });
            }
        }

        $classFilter = $this->resolveFilterId($request->input('class_id'));
        $sectionFilter = $this->resolveFilterId($request->input('section_id'));
        $classFilterIds = collect();

        if ($classFilter !== null) {
            $selectedClass = Classes::find($classFilter);
            if ($selectedClass && trim((string) $selectedClass->name) !== '') {
                $normalizedClassName = strtolower(trim((string) $selectedClass->name));
                $classFilterIds = Classes::query()
                    ->whereRaw('LOWER(TRIM(name)) = ?', [$normalizedClassName])
                    ->pluck('id');
            }

            if ($classFilterIds->isEmpty()) {
                $classFilterIds = collect([(int) $classFilter]);
            }

            $query->whereIn('class_id', $classFilterIds->all());
        }
        if ($sectionFilter !== null) {
            $selectedSection = Section::find($sectionFilter);
            if ($selectedSection && trim((string) $selectedSection->name) !== '') {
                $normalizedSectionName = strtolower(trim((string) $selectedSection->name));
                $equivalentSections = Section::query()
                    ->when($classFilterIds->isNotEmpty(), function ($q) use ($classFilterIds) {
                        $q->whereIn('class_id', $classFilterIds->all());
                    })
                    ->whereRaw('LOWER(TRIM(name)) = ?', [$normalizedSectionName])
                    ->pluck('id');

                if ($equivalentSections->isNotEmpty()) {
                    $query->whereIn('section_id', $equivalentSections->all());
                } else {
                    $query->where('section_id', $sectionFilter);
                }
            } else {
                $query->where('section_id', $sectionFilter);
            }
        }

        if ($request->ajax()) {
            return DataTables::of($query)
                ->addColumn('class_section', function ($row) {
                    return ($row->class->name ?? '-') . ($row->section ? ' - ' . $row->section->name : '');
                })
                ->addColumn('start_date_display', function ($row) {
                    return $row->start_date ? $row->start_date->format('Y-m-d') : '-';
                })
                ->addColumn('end_date_display', function ($row) {
                    return $row->end_date ? $row->end_date->format('Y-m-d') : '-';
                })
                ->addColumn('time_display', function ($row) {
                    if (!$row->start_time) {
                        return '-';
                    }
                    $start = \Carbon\Carbon::parse($row->start_time)->format('h:i A');
                    $end = $row->end_time ? \Carbon\Carbon::parse($row->end_time)->format('h:i A') : '';
                    return trim($start . ' - ' . $end, ' -');
                })
                ->addColumn('status_badge', function ($row) {
                    return ((int) $row->status === 1)
                        ? '<span class="badge bg-success">Active</span>'
                        : '<span class="badge bg-secondary">Inactive</span>';
                })
                ->addColumn('action', function ($row) {
                    $showUrl = route('exams.show', $row->id);
                    $editUrl = route('exams.edit', $row->id);
                    $deleteUrl = route('exams.destroy', $row->id);
                    $csrf = csrf_token();

                    return '
                        <a href="' . $showUrl . '" class="btn btn-sm btn-info"><i class="fas fa-eye"></i></a>
                        <a href="' . $editUrl . '" class="btn btn-sm btn-primary"><i class="fas fa-edit"></i></a>
                        <form action="' . $deleteUrl . '" method="POST" class="d-inline" onsubmit="return confirm(\'Are you sure you want to delete this exam?\')">
                            <input type="hidden" name="_token" value="' . $csrf . '">
                            <input type="hidden" name="_method" value="DELETE">
                            <button type="submit" class="btn btn-sm btn-danger"><i class="fas fa-trash"></i></button>
                        </form>';
                })
                ->rawColumns(['status_badge', 'action'])
                ->make(true);
        }

        return redirect()->route($this->isTeacherUser() ? 'teacher.exams.type' : 'exams.createexam');
    }

    // ➕ Create form
  public function create()
{
    $activeAcademicYear = AcademicYear::where('is_active', 1)->first();
    $activeAcademicYearId = $activeAcademicYear?->id;
    $academicYears = AcademicYear::where('is_active', 1)->get();

    if ($this->isTeacherUser()) {
        $teacherId = (int) (session('auth_id') ?: auth()->id());
        $mappingsQuery = TeacherMapping::with(['section.class', 'subject', 'room'])->where('teacher_id', $teacherId);
        if ($activeAcademicYearId) {
            $mappingsQuery->whereHas('section.class', function ($q) use ($activeAcademicYearId) {
                $q->where('academic_year_id', $activeAcademicYearId);
            });
        }
        $mappings = $mappingsQuery->get();

        $lectureAssignments = Timetable::query()
            ->where('teacher_id', $teacherId)
            ->where('status', 1)
            ->where('type', 'lecture')
            ->when($activeAcademicYearId, function ($q) use ($activeAcademicYearId) {
                // timetables don't currently store year; restrict via related class
                $q->whereHas('section.class', function ($classQ) use ($activeAcademicYearId) {
                    $classQ->where('academic_year_id', $activeAcademicYearId);
                });
            });

        $lectureAssignments = $lectureAssignments->get(['class_id', 'section_id', 'subject_id']);

        if ($lectureAssignments->isNotEmpty()) {
            $lectureClassIds = $lectureAssignments->pluck('class_id')->filter()->unique()->values();
            $lectureSectionIds = $lectureAssignments->pluck('section_id')->filter()->unique()->values();
            $lectureSubjectIds = $lectureAssignments->pluck('subject_id')->filter()->unique()->values();

            $mappings = $mappings->filter(function ($mapping) use ($lectureClassIds, $lectureSectionIds, $lectureSubjectIds) {
                $classId = $mapping->section->class_id ?? null;
                $sectionId = $mapping->section_id ?? null;
                $subjectId = $mapping->subject_id ?? null;

                if (!$classId || !$sectionId) {
                    return false;
                }

                $classOk = $lectureClassIds->contains((int) $classId);
                $sectionOk = $lectureSectionIds->contains((int) $sectionId);
                $subjectOk = $lectureSubjectIds->isEmpty() || $lectureSubjectIds->contains((int) $subjectId);

                return $classOk && $sectionOk && $subjectOk;
            })->values();
        } else {
            $mappings = collect();
        }

        $classIds = $mappings->pluck('section.class_id')->unique();
        $allClassIds = $classIds->unique();

        $classes = Classes::whereIn('id', $allClassIds)
            ->when($activeAcademicYearId, function ($q) use ($activeAcademicYearId) {
                $q->where('academic_year_id', $activeAcademicYearId);
            })
            ->where('status', 1)
            ->get();
        $sectionIds = $mappings->pluck('section_id')->unique();
        $sections = Section::with('class')->whereIn('id', $sectionIds)->where('status', 1)->get();

        $subjectIds = $mappings->pluck('subject_id')->unique();
        $subjects = Subject::with('class')->whereIn('id', $subjectIds)->where('status', 1)->get();

        $sectionSubjects = $mappings->map(function ($mapping) {
            return [
                'section_id' => $mapping->section_id,
                'class_id' => $mapping->section->class_id ?? null,
                'subject_id' => $mapping->subject_id,
                'subject_name' => $mapping->subject->name ?? null,
                'room_name' => $mapping->room->name ?? null,
            ];
        })->values();

        $examsQuery = Exam::with(['academicYear', 'class', 'section']);

        if ($mappings->isEmpty()) {
            $exams = collect();
        } else {
            $examsQuery->where(function($q) use ($mappings) {
                foreach ($mappings as $mapping) {
                    if ($mapping->section && $mapping->subject) {
                        $q->orWhere(function($subQuery) use ($mapping) {
                            $subQuery->where('class_id', $mapping->section->class_id)
                                     ->where(function ($subjectQuery) use ($mapping) {
                                         $subjectQuery->where('subject_name', $mapping->subject->name)
                                             ->orWhereRaw('LOWER(TRIM(subject_name)) = ?', ['all subjects']);
                                     })
                                     ->where(function($s) use ($mapping) {
                                         $s->where('section_id', $mapping->section_id)
                                           ->orWhereNull('section_id');
                                     });
                        });
                    }
                }
            });
            $exams = $examsQuery->get();
        }
    } else {
        // For Super Admin, load all classes and sections, not just from the active year.
        // This ensures the "All Classes" and "All Sections" filters work as expected.
        $classes = Classes::where('status', 1)->get();
        $sections = Section::with('class')->where('status', 1)->get();
        $exams = Exam::with(['academicYear', 'class', 'section'])->latest()->get();
        $subjects = Subject::with('class')->where('status', 1)->get();

        $sectionSubjects = TeacherMapping::with(['section:id,class_id', 'subject:id,name,class_id', 'room:id,name'])
            ->get()
            ->map(function ($mapping) {
                return [
                    'section_id' => $mapping->section_id,
                    'class_id' => $mapping->section->class_id ?? null,
                    'subject_id' => $mapping->subject_id,
                    'subject_name' => $mapping->subject->name ?? null,
                    'room_name' => $mapping->room->name ?? null,
                ];
            })
            ->filter(function ($item) {
                return !empty($item['section_id']) && !empty($item['class_id']) && !empty($item['subject_name']);
            })
            ->values();
    }

    $forceTeacherScope = $this->isTeacherUser();

    if ($forceTeacherScope) {
        $teacherId = (int) (session('auth_id') ?: auth()->id());
        $strictMappings = TeacherMapping::with(['section.class', 'subject', 'room'])
            ->where('teacher_id', $teacherId)
            ->when($activeAcademicYearId, function ($q) use ($activeAcademicYearId) {
                $q->whereHas('section.class', function ($sub) use ($activeAcademicYearId) {
                    $sub->where('academic_year_id', $activeAcademicYearId);
                });
            })
            ->get();

        $strictClassIds = $strictMappings->pluck('section.class_id')->filter()->unique()->values();
        $strictSectionIds = $strictMappings->pluck('section_id')->filter()->unique()->values();
        $strictSubjectIds = $strictMappings->pluck('subject_id')->filter()->unique()->values();

        $classes = Classes::query()
            ->when($strictClassIds->isEmpty(), fn ($q) => $q->whereRaw('1 = 0'))
            ->when($strictClassIds->isNotEmpty(), fn ($q) => $q->whereIn('id', $strictClassIds))
            ->where('status', 1)
            ->get();

        $sections = Section::query()
            ->with('class')
            ->when($strictSectionIds->isEmpty(), fn ($q) => $q->whereRaw('1 = 0'))
            ->when($strictSectionIds->isNotEmpty(), fn ($q) => $q->whereIn('id', $strictSectionIds))
            ->where('status', 1)
            ->get();

        $subjects = Subject::query()
            ->with('class')
            ->when($strictSubjectIds->isEmpty(), fn ($q) => $q->whereRaw('1 = 0'))
            ->when($strictSubjectIds->isNotEmpty(), fn ($q) => $q->whereIn('id', $strictSubjectIds))
            ->where('status', 1)
            ->get();

        $sectionSubjects = $strictMappings->map(function ($mapping) {
            return [
                'section_id' => $mapping->section_id,
                'class_id' => $mapping->section->class_id ?? null,
                'subject_id' => $mapping->subject_id,
                'subject_name' => $mapping->subject->name ?? null,
                'room_name' => $mapping->room->name ?? null,
            ];
        })->values();
    }

    $rooms = Room::where('status', 1)->orderBy('name')->get();

    return view('exams.createexam', compact('academicYears', 'classes', 'sections', 'exams', 'subjects', 'sectionSubjects', 'activeAcademicYearId', 'rooms'));
}

public function getAvailableRooms(Request $request)
{
    $request->validate([
        'start_date' => 'required|date',
        'end_date' => 'required|date|after_or_equal:start_date',
        'start_time' => 'required',
        'end_time' => 'required|after:start_time',
        'ignore_exam_id' => 'nullable|integer'
    ]);

    $data = $request->only(['start_date', 'end_date', 'start_time', 'end_time']);
    $ignoreId = $request->input('ignore_exam_id');

    // Logic to find BOOKED rooms
    $bookedRoomNos = Exam::query()
        ->when($ignoreId, fn($q) => $q->where('id', '!=', $ignoreId))
        ->where(function ($q) use ($data) {
            $q->whereDate('start_date', '<=', $data['end_date'])
                ->whereDate('end_date', '>=', $data['start_date']);
        })
        ->where(function ($q) use ($data) {
            $q->whereNull('start_time')
                ->orWhereNull('end_time')
                ->orWhere(function ($timeQuery) use ($data) {
                    $timeQuery->whereTime('start_time', '<', $data['end_time'])
                        ->whereTime('end_time', '>', $data['start_time']);
                });
        })
        ->pluck('room_no')
        ->unique()
        ->toArray();

    $availableRooms = Room::where('status', 1)
        ->whereNotIn('name', $bookedRoomNos)
        ->orderBy('name')
        ->get();

    return response()->json($availableRooms);
}



    // 💾 Store
    public function store(Request $request)
    {
        \Illuminate\Support\Facades\Log::info('Exam Store Request:', $request->all());

        try {
            $data = $request->validate([
                'name'             => ['required', 'string', 'max:255', Rule::in(['Mid Term', 'Preliminary Exam', 'Final Exam'])],
                'academic_year_id' => [
                    'required',
                    Rule::exists('academic_years', 'id')->where(fn($q) => $q->where('is_active', 1)),
                ],
                'class_id'         => 'required|exists:classes,id',
                'section_id'       => 'nullable|exists:sections,id',
                'subject_name'     => 'required|string',
                'start_date'       => 'required|date|after_or_equal:today',
                'end_date'         => 'required|date|after_or_equal:start_date',
                'start_time'       => 'required|date_format:H:i',
                'end_time'         => 'required|date_format:H:i|after:start_time',
                'room_no'          => 'required|string|max:255',
                'total_mark'       => 'required|integer|min:0',
                'passing_mark'     => 'required|integer|min:0',
                'status'           => 'required|boolean',
            ], [
                'start_date.after_or_equal' => 'Exam start date cannot be in the past.',
            ]);

            $class = Classes::findOrFail((int) $data['class_id']);
            if ((int) $class->academic_year_id !== (int) $data['academic_year_id']) {
                return $this->buildConflictResponse($request, 'Selected class does not belong to selected academic year.');
            }

            $subjectInput = strtolower(trim((string) ($data['subject_name'] ?? '')));
            $isAllSubjectsExam = in_array($subjectInput, ['all_subjects', 'all subjects'], true);
            $data['subject_name'] = $isAllSubjectsExam ? 'All Subjects' : trim((string) $data['subject_name']);

            if (!empty($data['section_id'])) {
                $sectionMatchesClass = Section::where('id', $data['section_id'])
                    ->where('class_id', $data['class_id'])
                    ->exists();
                if (!$sectionMatchesClass) {
                    return $this->buildConflictResponse($request, 'Selected section does not belong to selected class.');
                }
            }

            $subjectName = strtolower(trim((string) $data['subject_name']));
            $subjectId = null;
            if (!$isAllSubjectsExam) {
                $subjectExistsInClass = Subject::where('class_id', $data['class_id'])
                    ->whereRaw('LOWER(TRIM(name)) = ?', [$subjectName])
                    ->first();
                if (!$subjectExistsInClass) {
                    return $this->buildConflictResponse($request, 'Selected subject is not available for this class.');
                }
                $subjectId = (int) $subjectExistsInClass->id;
            }

            if ($this->isTeacherUser()) {
                $teacherId = (int) (session('auth_id') ?: auth()->id());

                if (empty($data['section_id'])) {
                    return $this->buildConflictResponse($request, 'Section is required for teacher exam creation.');
                }

                $mappingQuery = TeacherMapping::where('teacher_id', $teacherId)
                    ->where('section_id', $data['section_id'])
                    ->whereHas('section', function ($q) use ($data) {
                        $q->where('class_id', $data['class_id']);
                    });
                if (!$isAllSubjectsExam) {
                    $mappingQuery->whereHas('subject', function ($q) use ($subjectName) {
                        $q->whereRaw('LOWER(TRIM(name)) = ?', [$subjectName]);
                    });
                }
                $hasTeacherMapping = $mappingQuery->exists();

                if (!$hasTeacherMapping) {
                    return $this->buildConflictResponse($request, 'You can create exam only for your mapped class, section and subject.');
                }

                $lectureQuery = Timetable::query()
                    ->where('teacher_id', $teacherId)
                    ->where('class_id', $data['class_id'])
                    ->where('section_id', $data['section_id'])
                    ->where('status', 1)
                    ->where('type', 'lecture')
                    ->when($data['academic_year_id'], function ($q) use ($data) {
                        $q->whereHas('section.class', function ($classQ) use ($data) {
                            $classQ->where('academic_year_id', $data['academic_year_id']);
                        });
                    });
                if (!$isAllSubjectsExam && $subjectId) {
                    $lectureQuery->where('subject_id', $subjectId);
                }
                $hasLectureAssignment = $lectureQuery->exists();

                if (!$hasLectureAssignment) {
                    return $this->buildConflictResponse($request, 'You can create exam only for classes/sections where you have lecture assignment.');
                }
            }

            $blockedDateMessage = $this->findBlockedDateMessage($data);
            if ($blockedDateMessage) {
                return $this->buildConflictResponse($request, $blockedDateMessage);
            }

            $conflictMessage = $this->findExamConflictMessage($data, null, true);
            if ($conflictMessage) {
                return $this->buildConflictResponse($request, $conflictMessage);
            }

            $exam = Exam::create($data);

            \Illuminate\Support\Facades\Log::info('Exam Created:', $exam->toArray());

            if ($request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Exam created successfully!',
                    'exam' => $exam
                ]);
            }

            return redirect()->route('exams.createexam')->with('success', 'Exam created successfully!');

        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Exam Store Error: ' . $e->getMessage());
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Server Error: ' . $e->getMessage()
                ], 500);
            }
            throw $e;
        }
    }

    public function edit($id)
    {
        $exam = Exam::findOrFail($id);
        $academicYears = AcademicYear::all();

        if ($this->isTeacherUser()) {
            $teacherId = (int) (session('auth_id') ?: auth()->id());
            $mappings = TeacherMapping::with(['section.class', 'subject'])->where('teacher_id', $teacherId)->get();

            $classIds = $mappings->pluck('section.class_id')->unique();
            $allClassIds = $classIds->unique();

            $classes = Classes::whereIn('id', $allClassIds)->where('status', 1)->get();
            $sectionIds = $mappings->pluck('section_id')->unique();
            $sections = Section::with('class')->whereIn('id', $sectionIds)->where('status', 1)->get();

            $subjectIds = $mappings->pluck('subject_id')->unique();
            $subjects = Subject::with('class')->whereIn('id', $subjectIds)->where('status', 1)->get();

            $sectionSubjects = $mappings->map(function ($mapping) {
                return [
                    'section_id' => $mapping->section_id,
                    'class_id' => $mapping->section->class_id ?? null,
                    'subject_name' => $mapping->subject->name ?? null,
                ];
            })->values();
        } else {
            $classes = Classes::where('status', 1)->get();
            $sections = Section::with('class')->where('status', 1)->get();
            $subjects = Subject::with('class')->where('status', 1)->get();

            $sectionSubjects = TeacherMapping::with(['section:id,class_id', 'subject:id,name,class_id'])
                ->get()
                ->map(function ($mapping) {
                    return [
                        'section_id' => $mapping->section_id,
                        'class_id' => $mapping->section->class_id ?? null,
                        'subject_name' => $mapping->subject->name ?? null,
                    ];
                })
                ->filter(function ($item) {
                    return !empty($item['section_id']) && !empty($item['class_id']) && !empty($item['subject_name']);
                })
                ->values();
        }

        return view('exams.edit', compact('exam', 'academicYears', 'classes', 'sections','subjects', 'sectionSubjects'));
    }

    public function update(Request $request, $id)
    {
        $exam = Exam::findOrFail($id);

        $data = $request->validate([
            'name'             => ['required', 'string', 'max:255', Rule::in(['Mid Term', 'Preliminary Exam', 'Final Exam'])],
            'academic_year_id' => 'required|exists:academic_years,id',
            'class_id'         => 'required|exists:classes,id',
            'section_id'       => 'nullable|exists:sections,id',
            'subject_name'     => 'required|string',
            'start_date'       => 'required|date|after_or_equal:today',
            'end_date'         => 'required|date|after_or_equal:start_date',
            'start_time'       => 'required|date_format:H:i',
            'end_time'         => 'required|date_format:H:i|after:start_time',
                'room_no'          => 'required|string|max:255',
            'total_mark'       => 'required|integer|min:0',
            'passing_mark'     => 'required|integer|min:0',
            'status'           => 'required|boolean',
        ], [
            'start_date.after_or_equal' => 'Exam start date cannot be in the past.',
        ]);

        $subjectInput = strtolower(trim((string) ($data['subject_name'] ?? '')));
        if (in_array($subjectInput, ['all_subjects', 'all subjects'], true)) {
            $data['subject_name'] = 'All Subjects';
        }

        $existingStartDate = $exam->start_date ? $exam->start_date->format('Y-m-d') : null;
        $existingEndDate = $exam->end_date ? $exam->end_date->format('Y-m-d') : null;
        $isDateChanged = ((string) $existingStartDate !== (string) $data['start_date'])
            || ((string) $existingEndDate !== (string) $data['end_date']);

        // Only enforce Sunday/holiday/festival date restriction when date is changed.
        if ($isDateChanged) {
            $blockedDateMessage = $this->findBlockedDateMessage($data);
            if ($blockedDateMessage) {
                return $this->buildConflictResponse($request, $blockedDateMessage);
            }
        }

        $conflictMessage = $this->findExamConflictMessage($data, (int) $id, false);
        if ($conflictMessage) {
            return $this->buildConflictResponse($request, $conflictMessage);
        }

        $exam->update($data);

        return redirect()->route('exams.createexam')->with('success', 'Exam updated successfully.');
    }

    public function schedule(Request $request)
    {
        $selectedAcademicYear = $request->query('academic_year_id');
        $selectedClass = $request->query('class_id');
        $selectedSection = $request->query('section_id');
        $selectedExam = $request->query('exam_id');
        $selectedExamName = trim((string) $request->query('exam_name', ''));
        if ($selectedExamName === '' && !empty($selectedExam)) {
            $selectedExamName = trim((string) (Exam::query()->whereKey((int) $selectedExam)->value('name') ?? ''));
        }
        $selectedChildId = (int) $request->input('child_id', $request->query('child_id', 0));
        $parentChildren = collect();

        $examsQuery = Exam::with(['academicYear', 'class', 'section'])->latest();
        $classesQuery = Classes::where('status', 1);
        $sectionsQuery = Section::with('class')->where('status', 1);

        $role = $this->currentRole();
        $authId = (int) (session('auth_id') ?: auth()->id());

        if ($role === 'teacher') {
            $teacherId = $authId;
            $mappings = TeacherMapping::with(['section', 'subject'])->where('teacher_id', $teacherId)->get();

            if ($mappings->isEmpty()) {
                $examsQuery->whereRaw('1 = 0');
                $classesQuery->whereRaw('1 = 0');
                $sectionsQuery->whereRaw('1 = 0');
            } else {
                $examsQuery->where(function ($q) use ($mappings) {
                    foreach ($mappings as $mapping) {
                        if ($mapping->section && $mapping->subject) {
                            $q->orWhere(function ($subQuery) use ($mapping) {
                                $subQuery->where('class_id', $mapping->section->class_id)
                                    ->where(function ($subjectQuery) use ($mapping) {
                                        $subjectQuery->where('subject_name', $mapping->subject->name)
                                            ->orWhereRaw('LOWER(TRIM(subject_name)) = ?', ['all subjects']);
                                    })
                                    ->where(function ($s) use ($mapping) {
                                        $s->where('section_id', $mapping->section_id)
                                            ->orWhereNull('section_id');
                                    });
                            });
                        }
                    }
                });

                $allowedClassIds = $mappings->pluck('section.class_id')
                    ->filter()
                    ->unique()
                    ->values();
                $allowedSectionIds = $mappings->pluck('section_id')
                    ->filter()
                    ->unique()
                    ->values();

                if ($allowedClassIds->isEmpty()) {
                    $classesQuery->whereRaw('1 = 0');
                } else {
                    $classesQuery->whereIn('id', $allowedClassIds);
                }

                if ($allowedSectionIds->isEmpty()) {
                    $sectionsQuery->whereRaw('1 = 0');
                } else {
                    $sectionsQuery->whereIn('id', $allowedSectionIds);
                }
            }
        } elseif ($role === 'student') {
            $student = Student::find($authId);

            if (!$student) {
                $examsQuery->whereRaw('1 = 0');
                $classesQuery->whereRaw('1 = 0');
                $sectionsQuery->whereRaw('1 = 0');
            } else {
                // Force student context so manual/stale query params don't hide valid exams.
                $selectedAcademicYear = $student->academic_year_id;
                $selectedClass = $student->class_id;

                $isSectionInClass = !empty($student->section_id) && Section::where('id', $student->section_id)
                    ->where('class_id', $student->class_id)
                    ->exists();

                $selectedSection = $isSectionInClass ? $student->section_id : null;

                $examsQuery->where('class_id', $student->class_id);
                if ($isSectionInClass) {
                    $examsQuery->where(function ($q) use ($student) {
                        $q->where('section_id', $student->section_id)
                            ->orWhereNull('section_id');
                    });
                }

                if (!empty($student->academic_year_id)) {
                    $examsQuery->where('academic_year_id', $student->academic_year_id);
                }

                $classesQuery->where('id', $student->class_id);
                if ($isSectionInClass) {
                    $sectionsQuery->where('id', $student->section_id);
                } else {
                    $sectionsQuery->where('class_id', $student->class_id);
                }
            }
        } elseif ($role === 'parent') {
            $parentChildren = Student::query()
                ->with(['class:id,name', 'section:id,name'])
                ->where('parent_id', $authId)
                ->orderBy('student_name')
                ->get([
                    'id',
                    'student_name',
                    'class_id',
                    'section_id',
                    'academic_year_id',
                ]);

            if ($parentChildren->isEmpty()) {
                $examsQuery->whereRaw('1 = 0');
                $classesQuery->whereRaw('1 = 0');
                $sectionsQuery->whereRaw('1 = 0');
            } else {
                $selectedChild = $parentChildren->firstWhere('id', $selectedChildId);
                if (!$selectedChild) {
                    $selectedAcademicYear = null;
                    $selectedClass = null;
                    $selectedSection = null;
                    $selectedChildId = 0;
                    $examsQuery->whereRaw('1 = 0');
                    $classesQuery->whereRaw('1 = 0');
                    $sectionsQuery->whereRaw('1 = 0');
                } else {
                    $selectedAcademicYear = $selectedChild->academic_year_id;
                    $selectedClass = $selectedChild->class_id;
                    $selectedSection = $selectedChild->section_id;

                    $examsQuery->where('class_id', $selectedClass);
                    if (!empty($selectedSection)) {
                        $examsQuery->where(function ($q) use ($selectedSection) {
                            $q->where('section_id', $selectedSection)
                                ->orWhereNull('section_id');
                        });
                    } else {
                        $examsQuery->whereNull('section_id');
                    }

                    if (!empty($selectedAcademicYear)) {
                        $examsQuery->where('academic_year_id', $selectedAcademicYear);
                    }

                    $classesQuery->where('id', $selectedClass);
                    if (!empty($selectedSection)) {
                        $sectionsQuery->where('id', $selectedSection);
                    } else {
                        $sectionsQuery->where('class_id', $selectedClass);
                    }
                }
            }
        }

        if (!empty($selectedAcademicYear)) {
            $examsQuery->where('academic_year_id', $selectedAcademicYear);
        }

        if (!empty($selectedClass)) {
            $examsQuery->where('class_id', $selectedClass);
        }

        if (!empty($selectedSection)) {
            $examsQuery->where('section_id', $selectedSection);
        }

        $showScheduleData = true;
        if (in_array($role, ['student', 'parent'], true)) {
            $showScheduleData = !empty($selectedExamName);
            if ($role === 'parent') {
                $showScheduleData = $selectedChildId > 0 && !empty($selectedExamName);
            }
        } else {
            $showScheduleData = !empty($selectedClass) && !empty($selectedSection) && !empty($selectedExamName);
        }

        $examOptions = collect();
        if (in_array($role, ['student', 'parent'], true)) {
            $examOptions = (clone $examsQuery)
                ->select('name')
                ->orderBy('name')
                ->get()
                ->pluck('name')
                ->filter(fn($name) => trim((string) $name) !== '')
                ->map(fn($name) => $this->normalizeExamName((string) $name))
                ->unique()
                ->values();
            if ($role === 'parent' && $selectedChildId <= 0) {
                $examOptions = collect();
            }
        } elseif (!empty($selectedClass) && !empty($selectedSection)) {
            $examOptions = (clone $examsQuery)
                ->select('name')
                ->orderBy('name')
                ->get()
                ->pluck('name')
                ->filter(fn($name) => trim((string) $name) !== '')
                ->map(fn($name) => $this->normalizeExamName((string) $name))
                ->unique()
                ->values();
        }

        if ($selectedExamName !== '') {
            $this->applyExamNameFilter($examsQuery, $selectedExamName);
        }

        $exams = $showScheduleData
            ? $examsQuery
                ->orderBy('start_date', 'asc')
                ->orderBy('start_time', 'asc')
                ->orderBy('name', 'asc')
                ->get()
            : collect();
        $academicYears = AcademicYear::all();

        if (!empty($selectedAcademicYear)) {
            $classesQuery->where('academic_year_id', $selectedAcademicYear);
        }
        $classes = $classesQuery->get();

        if (!empty($selectedClass)) {
            $sectionsQuery->where('class_id', $selectedClass);
        } elseif (!empty($selectedAcademicYear)) {
            $sectionsQuery->whereHas('class', function ($q) use ($selectedAcademicYear) {
                $q->where('academic_year_id', $selectedAcademicYear);
            });
        }
        $sections = $sectionsQuery->get();

        if (!empty($selectedSection) && !$sections->contains('id', (int) $selectedSection)) {
            $selectedSection = null;
        }

        return view('exams.schedule', compact(
            'exams',
            'examOptions',
            'academicYears',
            'classes',
            'sections',
            'selectedAcademicYear',
            'selectedClass',
            'selectedSection',
            'selectedExam',
            'selectedExamName',
            'selectedChildId',
            'parentChildren',
            'showScheduleData'
        ));
    }
    public function show($id)
    {
        $exam = Exam::with(['academicYear', 'class', 'section'])->findOrFail($id);
        return view('exams.show', compact('exam'));
    }

    public function destroy(Request $request, $id)
    {
        Exam::findOrFail($id)->delete();
        if (!$request->ajax()) {
            return redirect()->back()->with('success', 'Exam deleted successfully.');
        }
        return response()->json(['success' => true]);
    }

    // 🔍 Get Exams by Context (for Create Panel list)
    public function getExamsByContext(Request $request)
    {
        // ... existing code ...
        $exams = Exam::where('academic_year_id', $request->academic_year_id)
            ->where('class_id', $request->class_id)
            ->latest()
            ->get();

        return response()->json($exams);
    }

    // 📦 Batch Store
    public function batchStore(Request $request)
    {
        \Illuminate\Support\Facades\Log::info('Batch Store Request:', $request->all());

        $data = $request->validate([
            'exams' => 'required|array',
            'exams.*.name' => ['required', 'string', Rule::in(['Mid Term', 'Preliminary Exam', 'Final Exam'])],
            'exams.*.start_date' => 'required|date|after_or_equal:today',
            'exams.*.end_date' => 'required|date|after_or_equal:exams.*.start_date',
            'exams.*.start_time' => 'required|date_format:H:i',
            'exams.*.end_time' => 'required|date_format:H:i|after:exams.*.start_time',
            'exams.*.room_no' => 'required|string|max:255',
            'exams.*.section_id' => 'nullable|exists:sections,id',
            'exams.*.subject_name' => 'required|string',
            'exams.*.total_mark' => 'required|integer',
            'exams.*.passing_mark' => 'required|integer',
            'exams.*.academic_year_id' => 'required|exists:academic_years,id',
            'exams.*.class_id' => 'required|exists:classes,id',
            'exams.*.status' => 'required',
        ], [
            'exams.*.start_date.after_or_equal' => 'One or more exam start dates are in the past.',
        ]);

        try {
            \Illuminate\Support\Facades\DB::beginTransaction();

            foreach ($data['exams'] as $examData) {
                $subjectInput = strtolower(trim((string) ($examData['subject_name'] ?? '')));
                if (in_array($subjectInput, ['all_subjects', 'all subjects'], true)) {
                    $examData['subject_name'] = 'All Subjects';
                }

                $blockedDateMessage = $this->findBlockedDateMessage($examData);
                if ($blockedDateMessage) {
                    \Illuminate\Support\Facades\DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => $blockedDateMessage
                    ], 422);
                }

                $conflictMessage = $this->findExamConflictMessage($examData, null, true);
                if ($conflictMessage) {
                    \Illuminate\Support\Facades\DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => $conflictMessage
                    ], 422);
                }

                Exam::create($examData);
            }

            \Illuminate\Support\Facades\DB::commit();

            return response()->json(['success' => true, 'message' => 'Exams created successfully!']);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\DB::rollBack();
            \Illuminate\Support\Facades\Log::error('Batch Store Error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function declareResult(Request $request, $id)
    {
        $exam = Exam::findOrFail($id);
        $exam->update(['result_declared' => 1]);
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Result declared successfully.']);
        }
        return redirect()->back()->with('success', 'Result declared successfully.');
    }

    public function undeclareResult(Request $request, $id)
    {
        $exam = Exam::findOrFail($id);
        $exam->update(['result_declared' => 0]);
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Result unlocked successfully.']);
        }
        return redirect()->back()->with('success', 'Result unlocked successfully.');
    }

    private function buildConflictResponse(Request $request, string $message)
    {
        if ($request->ajax() || $request->expectsJson()) {
            return response()->json([
                'success' => false,
                'message' => $message,
            ], 422);
        }

        return redirect()->back()
            ->withInput()
            ->with('error', $message)
            ->withErrors([
                'exam_conflict' => $message,
            ]);
    }

    private function findExamConflictMessage(array $data, ?int $ignoreExamId = null, bool $checkClassSectionSlot = true): ?string
    {
        $sectionId = !empty($data['section_id']) ? (int) $data['section_id'] : null;
        $examName = trim((string) ($data['name'] ?? ''));
        $subjectName = strtolower(trim((string) ($data['subject_name'] ?? '')));
        $roomNo = trim((string) ($data['room_no'] ?? ''));
        $newStartDate = (string) $data['start_date'];
        $newEndDate = (string) $data['end_date'];
        $newStartTime = !empty($data['start_time']) ? (string) $data['start_time'] : null;
        $newEndTime = !empty($data['end_time']) ? (string) $data['end_time'] : null;

        $applyDateOverlap = function ($query) use ($newStartDate, $newEndDate) {
            $query->whereDate('start_date', '<=', $newEndDate)
                ->whereDate('end_date', '>=', $newStartDate);
        };

        $applyTimeOverlap = function ($query) use ($newStartTime, $newEndTime) {
            if (empty($newStartTime) || empty($newEndTime)) {
                // If time is missing on new exam, treat as full-day block for overlapping dates.
                return;
            }

            $query->where(function ($q) use ($newStartTime, $newEndTime) {
                $q->whereNull('start_time')
                    ->orWhereNull('end_time')
                    ->orWhere(function ($timeQuery) use ($newStartTime, $newEndTime) {
                        $timeQuery->whereTime('start_time', '<', $newEndTime)
                            ->whereTime('end_time', '>', $newStartTime);
                    });
            });
        };

        $baseQuery = function () use ($ignoreExamId) {
            return Exam::query()
                ->when($ignoreExamId, function ($q) use ($ignoreExamId) {
                    $q->where('id', '!=', $ignoreExamId);
                });
        };

        // Prevent re-creating the same exam template for the same context.
        $templateExistsQuery = $baseQuery()
            ->where('academic_year_id', $data['academic_year_id'])
            ->where('class_id', $data['class_id'])
            ->where(function ($q) use ($sectionId) {
                if ($sectionId) {
                    $q->where('section_id', $sectionId);
                } else {
                    $q->whereNull('section_id');
                }
            })
            ->whereRaw('LOWER(TRIM(name)) = ?', [strtolower($examName)])
            ->whereRaw('LOWER(TRIM(subject_name)) = ?', [$subjectName]);

        if ($templateExistsQuery->exists()) {
            return 'This exam is already created for the selected class, section and subject.';
        }

        // Exact duplicate in same academic context.
        $duplicateQuery = $baseQuery()
            ->where('academic_year_id', $data['academic_year_id'])
            ->where('class_id', $data['class_id'])
            ->where(function ($q) use ($sectionId) {
                if ($sectionId) {
                    $q->where('section_id', $sectionId);
                } else {
                    $q->whereNull('section_id');
                }
            })
            ->whereRaw('LOWER(TRIM(subject_name)) = ?', [$subjectName])
            ->whereDate('start_date', '=', $newStartDate)
            ->whereDate('end_date', '=', $newEndDate);

        if (!empty($newStartTime) && !empty($newEndTime)) {
            $duplicateQuery
                ->whereTime('start_time', '=', $newStartTime)
                ->whereTime('end_time', '=', $newEndTime);
        } else {
            $duplicateQuery
                ->whereNull('start_time')
                ->whereNull('end_time');
        }

        if ($duplicateQuery->exists()) {
            return 'This exam is already scheduled for the same class, section, subject, date and time.';
        }

        // Room availability check.
        $roomQuery = $baseQuery()->where('room_no', $roomNo);
        $applyDateOverlap($roomQuery);
        $applyTimeOverlap($roomQuery);
        if ($roomQuery->exists()) {
            return 'Room is not available for the selected date/time. Please choose another room or slot.';
        }

        // Class/Section slot clash check.
        if ($checkClassSectionSlot) {
            $classSectionQuery = $baseQuery()
                ->where('academic_year_id', $data['academic_year_id'])
                ->where('class_id', $data['class_id'])
                ->where(function ($q) use ($sectionId) {
                    if ($sectionId) {
                        $q->where('section_id', $sectionId);
                    } else {
                        $q->whereNull('section_id');
                    }
                });
            $applyDateOverlap($classSectionQuery);
            if ($classSectionQuery->exists()) {
                return 'One date one paper allowed. Another paper is already scheduled for this class/section on selected date.';
            }
        }

        return null;
    }

    private function findBlockedDateMessage(array $data): ?string
    {
        $startDate = \Carbon\Carbon::parse((string) $data['start_date'])->startOfDay();
        $endDate = \Carbon\Carbon::parse((string) $data['end_date'])->startOfDay();

        $holidayDate = $this->findBlockedDateFromTable('holidays', $startDate, $endDate);
        if ($holidayDate) {
            return 'Exam date falls on a holiday (' . $holidayDate . '). Please choose another date.';
        }

        $festivalDate = $this->findBlockedDateFromTable('festivals', $startDate, $endDate);
        if ($festivalDate) {
            return 'Exam date falls on a festival (' . $festivalDate . '). Please choose another date.';
        }

        return null;
    }

    private function findBlockedDateFromTable(string $table, \Carbon\Carbon $startDate, \Carbon\Carbon $endDate): ?string
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable($table)) {
            return null;
        }

        $columns = \Illuminate\Support\Facades\Schema::getColumnListing($table);

        $singleDateColumn = collect(['date', 'event_date', 'holiday_date', 'festival_date'])
            ->first(fn($col) => in_array($col, $columns, true));

        if ($singleDateColumn) {
            $row = \Illuminate\Support\Facades\DB::table($table)
                ->whereDate($singleDateColumn, '>=', $startDate->toDateString())
                ->whereDate($singleDateColumn, '<=', $endDate->toDateString())
                ->orderBy($singleDateColumn)
                ->first([$singleDateColumn]);

            if ($row && !empty($row->{$singleDateColumn})) {
                return (string) $row->{$singleDateColumn};
            }
        }

        $rangeStartColumn = collect(['start_date', 'from_date', 'date_from'])
            ->first(fn($col) => in_array($col, $columns, true));
        $rangeEndColumn = collect(['end_date', 'to_date', 'date_to'])
            ->first(fn($col) => in_array($col, $columns, true));

        if ($rangeStartColumn && $rangeEndColumn) {
            $row = \Illuminate\Support\Facades\DB::table($table)
                ->whereDate($rangeStartColumn, '<=', $endDate->toDateString())
                ->whereDate($rangeEndColumn, '>=', $startDate->toDateString())
                ->orderBy($rangeStartColumn)
                ->first([$rangeStartColumn, $rangeEndColumn]);

            if ($row && !empty($row->{$rangeStartColumn}) && !empty($row->{$rangeEndColumn})) {
                $blockedStart = \Carbon\Carbon::parse((string) $row->{$rangeStartColumn})->startOfDay();
                if ($blockedStart->greaterThanOrEqualTo($startDate) && $blockedStart->lessThanOrEqualTo($endDate)) {
                    return $blockedStart->toDateString();
                }

                return $startDate->toDateString();
            }
        }

        return null;
    }

    private function currentRole(): string
    {
        $route = request()->route();
        if ($route) {
            if (request()->routeIs('teacher.*')) {
                return 'teacher';
            }
            if (request()->routeIs('student.*')) {
                return 'student';
            }
            if (request()->routeIs('parent.*')) {
                return 'parent';
            }
        }

        $sessionRole = strtolower(trim((string) session('role')));
        if ($sessionRole !== '') {
            return $sessionRole;
        }

        $user = auth()->user();
        if ($user && method_exists($user, 'hasRole')) {
            if ($user->hasRole('teacher') || $user->hasRole('Teacher')) {
                return 'teacher';
            }
            if ($user->hasRole('student') || $user->hasRole('Student')) {
                return 'student';
            }
            if ($user->hasRole('parent') || $user->hasRole('Parent')) {
                return 'parent';
            }
            if ($user->hasRole('admin') || $user->hasRole('Admin')) {
                return 'admin';
            }
        }

        return '';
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

    private function isTeacherContext(): bool
    {
        if (request()->routeIs('teacher.*')) {
            return true;
        }

        $sessionRole = strtolower(trim((string) session('role')));
        if ($sessionRole === 'teacher') {
            return true;
        }

        $user = auth()->user();
        if ($user instanceof \App\Models\Teacher) {
            return true;
        }
        if ($user && method_exists($user, 'hasRole')) {
            return $user->hasRole('teacher') || $user->hasRole('Teacher');
        }

        return false;
    }

    private function resolveFilterId(?string $value): ?int
    {
        if ($value === null) {
            return null;
        }
        $trimmed = trim((string) $value);
        if ($trimmed === '') {
            return null;
        }
        $lower = strtolower($trimmed);
        if (str_starts_with($lower, 'all')) {
            return null;
        }
        if (ctype_digit($trimmed)) {
            return (int) $trimmed;
        }
        if (is_numeric($trimmed)) {
            return (int) $trimmed;
        }
        return null;
    }
}
