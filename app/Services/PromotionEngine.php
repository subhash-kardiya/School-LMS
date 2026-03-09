<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\Classes as SchoolClass;
use App\Models\Exam;
use App\Models\ExamMark;
use App\Models\PromotionRun;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\TeacherMapping;
use App\Models\Timetable;
use App\Models\TimetableSetting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class PromotionEngine
{
    private const FINAL_EXAM_BASE_NAME = 'final exam';

    public function describePreconditions(?int $fromYearId, ?int $toYearId = null): array
    {
        $state = [
            'from_year_id' => $fromYearId,
            'to_year_id' => $toYearId,
            'from_year_exists' => false,
            'target_year_exists' => false,
            'target_year_not_active' => false,
            'target_year_not_locked' => false,
            'final_exam_declared' => false,
            'final_exam_has_marks' => false,
            'final_exam_marks_complete' => false,
            'final_exam_missing_students' => 0,
            'final_exam_null_marks' => 0,
            'students_total' => 0,
            'students_with_marks' => 0,
            'existing_run_completed' => false,
            'ready' => false,
            'errors' => [],
            'target_year' => null,
            'promotion_tables_ready' => true,
            'missing_promotion_tables' => [],
        ];

        $missingTables = $this->getMissingPromotionTables();
        $state['missing_promotion_tables'] = $missingTables;
        $state['promotion_tables_ready'] = empty($missingTables);
        if (!$state['promotion_tables_ready']) {
            $state['errors'][] = 'Promotion tables not found. Run php artisan migrate to add: ' . implode(', ', $missingTables) . '.';
            $state['ready'] = false;
            return $state;
        }

        if (!$fromYearId) {
            $state['errors'][] = 'Source academic year is not selected.';
            return $state;
        }

        $fromYear = AcademicYear::find($fromYearId);
        if (!$fromYear) {
            $state['errors'][] = 'Source academic year not found.';
            return $state;
        }

        $state['from_year_exists'] = true;

        $targetYear = $toYearId
            ? AcademicYear::find($toYearId)
            : $this->resolveNextTargetYear($fromYear);

        if ($targetYear) {
            $state['target_year_exists'] = true;
            $state['target_year'] = [
                'id' => $targetYear->id,
                'name' => $targetYear->name,
                'is_active' => (bool) $targetYear->is_active,
                'is_locked' => (bool) $targetYear->is_locked,
            ];
            $state['target_year_not_active'] = !$targetYear->is_active;
            $state['target_year_not_locked'] = !$targetYear->is_locked;
        } else {
            $state['errors'][] = 'Target academic year is not available for promotion.';
        }

        $studentsCount = Student::where('academic_year_id', $fromYearId)
            ->where('status', 1)
            ->count();
        $state['students_total'] = $studentsCount;
        if ($studentsCount === 0) {
            $state['errors'][] = 'No active students found under the selected academic year.';
        }

        $finalExamIds = $this->getFinalExamIds($fromYearId);
        if (empty($finalExamIds)) {
            $state['errors'][] = 'Final exam is not declared for the selected academic year.';
        } else {
            $state['final_exam_declared'] = true;
            $marks = ExamMark::with('exam')
                ->where('academic_year_id', $fromYearId)
                ->whereIn('exam_id', $finalExamIds)
                ->get();

            $state['final_exam_has_marks'] = $marks->isNotEmpty();
            $state['final_exam_null_marks'] = $marks->filter(fn($mark) => $mark->marks_obtained === null)->count();
            $state['students_with_marks'] = $marks->pluck('student_id')->unique()->count();
            $state['final_exam_missing_students'] = max(0, $studentsCount - $state['students_with_marks']);
            $state['final_exam_marks_complete'] =
                $state['final_exam_has_marks']
                && $state['final_exam_null_marks'] === 0
                && $state['final_exam_missing_students'] === 0;

            if (!$state['final_exam_has_marks']) {
                $state['errors'][] = 'Final exam marks have not been entered yet.';
            }
            if ($state['final_exam_null_marks'] > 0) {
                $state['errors'][] = 'Some Final Exam marks are still empty.';
            }
            if ($state['final_exam_missing_students'] > 0) {
                $state['errors'][] = $state['final_exam_missing_students'] . ' students are missing Final Exam marks.';
            }
        }

        if ($targetYear) {
            $state['existing_run_completed'] = PromotionRun::where('from_academic_year_id', $fromYearId)
                ->where('to_academic_year_id', $targetYear->id)
                ->where('status', 'completed')
                ->exists();
            if ($state['existing_run_completed']) {
                $state['errors'][] = 'An earlier promotion run already completed for the selected pair of years.';
            }
            if ($targetYear->is_active) {
                $state['errors'][] = 'Target academic year must be set as inactive before promotion.';
            }
            if ($targetYear->is_locked) {
                $state['errors'][] = 'Target academic year is locked. Unlock before running promotion.';
            }
        }

        $state['ready'] = $state['from_year_exists']
            && $state['target_year_exists']
            && $state['target_year_not_active']
            && $state['target_year_not_locked']
            && $state['final_exam_declared']
            && $state['final_exam_marks_complete']
            && $state['students_total'] > 0
            && !$state['existing_run_completed']
            && empty($state['errors']);

        return $state;
    }

    public function run(int $fromYearId, int $toYearId): array
    {
        $state = $this->describePreconditions($fromYearId, $toYearId);
        if (!$state['ready']) {
            throw ValidationException::withMessages([
                'promotion' => $state['errors'][0] ?? 'Promotion cannot be run because pre-conditions failed.',
            ]);
        }

        $run = $this->createOrResetRun($fromYearId, $toYearId);
        $finalExamIds = $this->getFinalExamIds($fromYearId);
        $marksByStudent = ExamMark::with('exam')
            ->where('academic_year_id', $fromYearId)
            ->whereIn('exam_id', $finalExamIds)
            ->get()
            ->groupBy('student_id');

        $students = Student::with(['class', 'section'])
            ->where('academic_year_id', $fromYearId)
            ->where('status', 1)
            ->get();

        $structure = $this->ensureTargetStructure($fromYearId, $toYearId);
        $targetClasses = SchoolClass::with(['sections' => fn($q) => $q->where('status', 1)])
            ->where('academic_year_id', $toYearId)
            ->where('status', 1)
            ->get();
        $targetClassesByName = $targetClasses->keyBy(fn($class) => $this->normalizeName($class->name));
        $rollCounters = $this->prepareRollCounters($toYearId);
        $maxFromClassNumber = $this->getMaxClassNumber($fromYearId);

        $summary = [
            'total' => $students->count(),
            'promoted' => 0,
            'detained' => 0,
            'graduated' => 0,
            'skipped' => 0,
        ];

        foreach ($students as $student) {
            $originalClassId = $student->class_id;
            $originalSectionId = $student->section_id;
            $originalRollNo = $student->roll_no;
            $fromClassName = (string) ($student->class->name ?? '');
            $fromSectionName = (string) ($student->section->name ?? '');
            $studentMarks = $marksByStudent->get($student->id, collect());

            $resultStatus = 'unknown';
            $decision = 'skipped';
            $message = '';
            $targetClassId = null;
            $targetSectionId = null;
            $skipped = false;

            if (!$originalClassId || !$originalSectionId) {
                $message = 'Class or section assignment is missing for this student.';
                $skipped = true;
            } elseif ($studentMarks->isEmpty()) {
                $message = 'Final Exam marks are missing for this student.';
                $skipped = true;
            } else {
                $hasNulls = $studentMarks->contains(fn($mark) => $mark->marks_obtained === null || $mark->exam === null || $mark->exam->passing_mark === null);
                if ($hasNulls) {
                    $message = 'Final Exam marks are incomplete for this student.';
                    $skipped = true;
                } else {
                    $allPass = $studentMarks->every(fn($mark) => (float) $mark->marks_obtained >= (float) $mark->exam->passing_mark);
                    $resultStatus = $allPass ? 'pass' : 'fail';
                    $isLastStandard = $allPass && $this->isLastStandard($fromClassName, $maxFromClassNumber);

                    if ($allPass && $isLastStandard) {
                        $decision = 'graduated';
                        $summary['graduated']++;
                        $message = 'Student has completed the final standard and is marked as graduated.';
                        $student->update([
                            'status' => 0,
                        ]);
                    } else {
                        $targetClassLabel = $allPass ? ($this->nextClassName($fromClassName) ?? '') : $fromClassName;
                        $targetClassKey = $this->normalizeName($targetClassLabel);
                        if ($targetClassKey === '') {
                            $message = 'Target class could not be determined for this student.';
                            $skipped = true;
                        } else {
                            $targetClass = $targetClassesByName->get($targetClassKey);
                            if (!$targetClass) {
                                $message = 'Target class not found for this student in the target academic year.';
                                $skipped = true;
                            } else {
                                $targetSection = $this->determineSectionForStudent($targetClass, $fromSectionName);
                                if (!$targetSection) {
                                    $message = 'Target section not found for this class.';
                                    $skipped = true;
                                } else {
                                    $targetClassId = $targetClass->id;
                                    $targetSectionId = $targetSection->id;
                                    $rollKey = $targetClassId . ':' . $targetSectionId;
                                    $rollCounters[$rollKey] = (($rollCounters[$rollKey] ?? 0) + 1);
                                    $newRollNo = (string) $rollCounters[$rollKey];

                                $suffix = $this->buildArchiveSuffix($fromYearId, $student);
                                $this->ensureDisplayValues($student);
                                $this->archiveStudent($student, $suffix);

                                    $student->update([
                                        'academic_year_id' => $toYearId,
                                        'class_id' => $targetClassId,
                                        'section_id' => $targetSectionId,
                                        'roll_no' => $newRollNo,
                                    ]);

                                    if ($allPass) {
                                        $decision = 'promoted';
                                        $summary['promoted']++;
                                    } else {
                                        $decision = 'detained';
                                        $summary['detained']++;
                                    }
                                }
                            }
                        }
                    }
                }
            }

            if ($skipped && $decision !== 'graduated') {
                $decision = 'skipped';
                $summary['skipped']++;
            }

            $logStudentId = $student->id;
            DB::table('student_promotions')->updateOrInsert(
                [
                    'student_id' => $logStudentId,
                    'from_academic_year_id' => $fromYearId,
                    'to_academic_year_id' => $toYearId,
                ],
                [
                    'student_name' => $student->student_name,
                    'roll_no' => (string) ($originalRollNo ?? ''),
                    'from_class_id' => $originalClassId,
                    'from_section_id' => $originalSectionId,
                    'to_class_id' => $targetClassId,
                    'to_section_id' => $targetSectionId,
                    'result_status' => $resultStatus,
                    'decision' => $decision,
                    'message' => $message,
                    'promoted_at' => now(),
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }

        $run->update([
            'status' => 'completed',
            'completed_at' => now(),
            'total_students' => $summary['total'],
            'promoted' => $summary['promoted'],
            'detained' => $summary['detained'],
            'graduated' => $summary['graduated'],
            'skipped' => $summary['skipped'],
            'message' => 'Automatic promotion run completed successfully.',
        ]);

        return ['summary' => $summary, 'run' => $run];
    }

    private function resolveNextTargetYear(AcademicYear $fromYear): ?AcademicYear
    {
        return AcademicYear::where(function ($q) use ($fromYear) {
                $q->where('start_date', '>', $fromYear->start_date)
                    ->orWhere(function ($sub) use ($fromYear) {
                        $sub->where('start_date', $fromYear->start_date)
                            ->where('id', '>', $fromYear->id);
                    });
            })
            ->where('is_active', 0)
            ->orderBy('start_date')
            ->orderBy('id')
            ->first();
    }

    private function getFinalExamIds(int $fromYearId): array
    {
        return Exam::query()
            ->where('academic_year_id', $fromYearId)
            ->where('result_declared', 1)
            ->get()
            ->filter(fn($exam) => $this->isFinalExamName($exam->name ?? ''))
            ->pluck('id')
            ->all();
    }

    private function createOrResetRun(int $fromYearId, int $toYearId): PromotionRun
    {
        try {
            $existingRun = PromotionRun::query()
                ->where('from_academic_year_id', $fromYearId)
                ->where('to_academic_year_id', $toYearId)
                ->latest('id')
                ->first();

            $payload = [
                'from_academic_year_id' => $fromYearId,
                'to_academic_year_id' => $toYearId,
                'started_at' => now(),
                'completed_at' => null,
                'status' => 'pending',
                'message' => null,
                'total_students' => 0,
                'promoted' => 0,
                'detained' => 0,
                'graduated' => 0,
                'skipped' => 0,
            ];

            if ($existingRun) {
                $existingRun->update($payload);
                return $existingRun;
            }

            return PromotionRun::create($payload);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Error in createOrResetRun: ' . $e->getMessage(), [
                'fromYearId' => $fromYearId,
                'toYearId' => $toYearId,
                'exception' => $e
            ]);

            throw $e;
        }
    }

    private function ensureTargetStructure(int $fromYearId, int $toYearId): array
    {
        try {
            $classMap = [];
            $sectionMap = [];
            $subjectCache = [];
            $subjectMap = [];

            $sourceClasses = SchoolClass::with('sections')
                ->where('academic_year_id', $fromYearId)
                ->get();
            $targetClasses = SchoolClass::with('sections')
                ->where('academic_year_id', $toYearId)
                ->get();

            foreach ($sourceClasses as $sourceClass) {
                $classKey = $this->normalizeName($sourceClass->name);
                $targetClass = $targetClasses->first(fn($class) => $this->normalizeName($class->name) === $classKey);
                if (!$targetClass) {
                    $targetClass = SchoolClass::create([
                        'name' => $sourceClass->name,
                        'academic_year_id' => $toYearId,
                        'class_teacher_id' => $sourceClass->class_teacher_id,
                        'status' => $sourceClass->status,
                    ]);
                    $targetClasses->push($targetClass);
                }

                $classMap[$sourceClass->id] = $targetClass->id;

                foreach ($sourceClass->sections as $sourceSection) {
                    $sectionKey = $this->normalizeName($sourceSection->name);
                    $targetSection = $targetClass->sections->first(fn($section) => $this->normalizeName($section->name) === $sectionKey);
                    if (!$targetSection) {
                        $targetSection = Section::create([
                            'name' => $sourceSection->name,
                            'class_id' => $targetClass->id,
                            'capacity' => $sourceSection->capacity ?? 0,
                            'status' => $sourceSection->status,
                        ]);
                    }

                    $sectionMap[$sourceSection->id] = $targetSection->id;
                }

                $sourceSubjects = Subject::where('class_id', $sourceClass->id)->get();
                foreach ($sourceSubjects as $sourceSubject) {
                    $subjectKey = $this->normalizeName($sourceSubject->name);
                    $targetSubject = Subject::query()
                        ->where('class_id', $targetClass->id)
                        ->whereRaw('LOWER(TRIM(name)) = ?', [$subjectKey])
                        ->first();
                    if (!$targetSubject) {
                        $targetSubject = Subject::create([
                            'name' => $sourceSubject->name,
                            'subject_code' => $sourceSubject->subject_code,
                            'class_id' => $targetClass->id,
                            'section_id' => $sectionMap[$sourceSubject->section_id] ?? null,
                            'academic_year_id' => $toYearId,
                            'status' => $sourceSubject->status,
                        ]);
                    }
                    $subjectCache[$targetClass->id][$subjectKey] = $targetSubject->id;
                    $subjectMap[$sourceSubject->id] = $targetSubject->id;
                }
            }

            $this->replicateTeacherMappings($fromYearId, $toYearId, $classMap, $sectionMap, $subjectCache);
            $this->replicateTimetableSettings($sectionMap);

            $this->replicateTimetableEntries($fromYearId, $toYearId, $classMap, $sectionMap, $subjectMap);

            return [
                'classMap' => $classMap,
                'sectionMap' => $sectionMap,
                'subjectMap' => $subjectMap,
            ];
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Error in ensureTargetStructure: ' . $e->getMessage(), [
                'fromYearId' => $fromYearId,
                'toYearId' => $toYearId,
                'exception' => $e
            ]);

            throw $e;
        }
    }

    private function replicateTeacherMappings(int $fromYearId, int $toYearId, array $classMap, array $sectionMap, array $subjectCache): void
    {
        $mappings = TeacherMapping::with(['section', 'subject'])
            ->whereHas('section.class', fn($q) => $q->where('academic_year_id', $fromYearId))
            ->get();

        foreach ($mappings as $mapping) {
            $sectionId = $mapping->section_id;
            $classId = $mapping->section?->class_id;
            $subject = $mapping->subject;

            if (!$sectionId || !$classId || !$subject) {
                \Illuminate\Support\Facades\Log::warning('Skipping teacher mapping due to missing data', [
                    'mapping_id' => $mapping->id,
                    'section_id' => $sectionId,
                    'class_id' => $classId,
                    'subject_id' => $subject?->id,
                ]);
                continue;
            }

            $targetSectionId = $sectionMap[$sectionId] ?? null;
            $targetClassId = $classMap[$classId] ?? null;
            $subjectKey = $this->normalizeName($subject->name);
            $targetSubjectId = $subjectCache[$targetClassId][$subjectKey] ?? null;

            if (!$targetSectionId || !$targetClassId || !$targetSubjectId) {
                \Illuminate\Support\Facades\Log::warning('Skipping teacher mapping due to missing target data', [
                    'mapping_id' => $mapping->id,
                    'target_section_id' => $targetSectionId,
                    'target_class_id' => $targetClassId,
                    'target_subject_id' => $targetSubjectId,
                ]);
                continue;
            }

            TeacherMapping::create([
                'teacher_id' => $mapping->teacher_id,
                'section_id' => $targetSectionId,
                'subject_id' => $targetSubjectId,
                'room_id' => $mapping->room_id,
                'status' => $mapping->status,
            ]);
        }
    }

    private function replicateTimetableEntries(int $fromYearId, int $toYearId, array $classMap, array $sectionMap, array $subjectMap): void
    {
        $query = Timetable::query();
        $hasAcademicYearColumn = Schema::hasColumn('timetables', 'academic_year_id');
        if ($hasAcademicYearColumn) {
            $query->where('academic_year_id', $fromYearId);
        } else {
            $sourceClassIds = array_values(array_filter(array_map('intval', array_keys($classMap))));
            if (empty($sourceClassIds)) {
                return;
            }
            $query->whereIn('class_id', $sourceClassIds);
        }

        $entries = $query->get();

        foreach ($entries as $entry) {
            $targetClassId = $classMap[$entry->class_id] ?? null;
            $targetSectionId = $sectionMap[$entry->section_id] ?? null;
            $targetSubjectId = $subjectMap[$entry->subject_id] ?? null;

            if (!$targetClassId || !$targetSectionId || !$targetSubjectId) {
                continue;
            }

            $match = [
                'class_id' => $targetClassId,
                'section_id' => $targetSectionId,
                'subject_id' => $targetSubjectId,
                'day_of_week' => $entry->day_of_week,
                'start_time' => $entry->start_time,
                'end_time' => $entry->end_time,
            ];
            if ($hasAcademicYearColumn) {
                $match['academic_year_id'] = $toYearId;
            }

            Timetable::updateOrCreate($match, [
                'teacher_id' => $entry->teacher_id,
                'room' => $entry->room,
                'status' => $entry->status,
                'type' => $entry->type,
            ]);
        }
    }

    private function replicateTimetableSettings(array $sectionMap): void
    {
        if (empty($sectionMap)) {
            return;
        }

        $sourceSectionIds = array_values(array_filter(array_map('intval', array_keys($sectionMap))));
        if (empty($sourceSectionIds)) {
            return;
        }

        $sourceSettings = TimetableSetting::query()
            ->whereIn('section_id', $sourceSectionIds)
            ->get();

        foreach ($sourceSettings as $setting) {
            $targetSectionId = $sectionMap[(int) $setting->section_id] ?? null;
            if (!$targetSectionId) {
                continue;
            }

            $targetClassId = Section::whereKey($targetSectionId)->value('class_id');
            if (!$targetClassId) {
                continue;
            }

            TimetableSetting::updateOrCreate(
                [
                    'class_id' => (int) $targetClassId,
                    'section_id' => (int) $targetSectionId,
                ],
                [
                    'days' => $setting->days ?? [],
                    'slots' => $setting->slots ?? [],
                    'status' => $setting->status ?? 'draft',
                ]
            );
        }
    }

    private function replicateTimetables(int $fromYearId, int $toYearId, array $classMap, array $sectionMap, array $subjectCache): void
    {
        $timetables = Timetable::with(['section', 'subject'])
            ->whereHas('section.class', fn($q) => $q->where('academic_year_id', $fromYearId))
            ->get();

        foreach ($timetables as $timetable) {
            $sectionId = $timetable->section_id;
            $classId = $timetable->section?->class_id;
            $subject = $timetable->subject;

            if (!$sectionId || !$classId || !$subject) {
                \Illuminate\Support\Facades\Log::warning('Skipping timetable due to missing data', [
                    'timetable_id' => $timetable->id,
                    'section_id' => $sectionId,
                    'class_id' => $classId,
                    'subject_id' => $subject?->id,
                ]);
                continue;
            }

            $targetSectionId = $sectionMap[$sectionId] ?? null;
            $targetClassId = $classMap[$classId] ?? null;
            $subjectKey = $this->normalizeName($subject->name);
            $targetSubjectId = $subjectCache[$targetClassId][$subjectKey] ?? null;

            if (!$targetSectionId || !$targetClassId || !$targetSubjectId) {
                \Illuminate\Support\Facades\Log::warning('Skipping timetable due to missing target data', [
                    'timetable_id' => $timetable->id,
                    'target_section_id' => $targetSectionId,
                    'target_class_id' => $targetClassId,
                    'target_subject_id' => $targetSubjectId,
                ]);
                continue;
            }

            Timetable::create([
                'section_id' => $targetSectionId,
                'subject_id' => $targetSubjectId,
                'teacher_id' => $timetable->teacher_id,
                'day' => $timetable->day,
                'start_time' => $timetable->start_time,
                'end_time' => $timetable->end_time,
                'status' => $timetable->status,
            ]);
        }
    }

    private function prepareRollCounters(int $yearId): array
    {
        $rollCounters = [];
        $classes = SchoolClass::with('sections')
            ->where('academic_year_id', $yearId)
            ->where('status', 1)
            ->get();

        foreach ($classes as $class) {
            foreach ($class->sections as $section) {
                $key = $class->id . ':' . $section->id;
                $maxRoll = Student::query()
                    ->where('academic_year_id', $yearId)
                    ->where('class_id', $class->id)
                    ->where('section_id', $section->id)
                    ->whereRaw("roll_no REGEXP '^[0-9]+$'")
                    ->max(DB::raw('CAST(roll_no AS UNSIGNED)'));
                $rollCounters[$key] = (int) ($maxRoll ?? 0);
            }
        }

        return $rollCounters;
    }

    private function archiveStudent(Student $student, string $suffix): Student
    {
        $archive = $student->replicate();
        $archive->username = $this->archiveUsername($student->username, $suffix);
        $archive->email = $this->archiveEmail($student->email, $suffix);
        $archive->status = 0;
        $archive->created_at = now();
        $archive->updated_at = now();
        $archive->save();
        return $archive;
    }

    private function ensureDisplayValues(Student $student): void
    {
        $updates = [];
        if (empty($student->username_display)) {
            $updates['username_display'] = $student->username;
        }
        if (empty($student->email_display)) {
            $updates['email_display'] = $student->email;
        }
        if (!empty($updates)) {
            $student->forceFill($updates)->saveQuietly();
        }
    }

    private function buildArchiveSuffix(int $fromYearId, Student $student): string
    {
        $timestamp = now()->format('YmdHis');
        $random = Str::random(4);
        return "{$fromYearId}-{$student->id}-{$timestamp}-{$random}";
    }

    private function archiveUsername(string $username, string $suffix): string
    {
        $base = Str::limit($username, 150, '');
        return rtrim($base, '_ .') . '_archived_' . $suffix;
    }

    private function archiveEmail(string $email, string $suffix): string
    {
        if (Str::contains($email, '@')) {
            [$local, $domain] = explode('@', $email, 2);
            $local = Str::limit($local, 80, '');
            return "{$local}+archived{$suffix}@{$domain}";
        }
        return Str::limit($email, 200, '') . '_archived_' . $suffix . '@archive.local';
    }

    private function determineSectionForStudent(SchoolClass $targetClass, string $sourceSectionName): ?Section
    {
        $normalizedSection = $this->normalizeName($sourceSectionName);
        if ($normalizedSection !== '') {
            $match = $targetClass->sections->first(fn($section) => $this->normalizeName($section->name) === $normalizedSection);
            if ($match) {
                return $match;
            }
        }

        return $targetClass->sections->first();
    }

    private function getMaxClassNumber(int $yearId): ?int
    {
        $values = SchoolClass::where('academic_year_id', $yearId)
            ->where('status', 1)
            ->get()
            ->map(fn($class) => $this->extractClassNumber($class->name))
            ->filter(fn($num) => $num !== null);

        return $values->max();
    }

    private function normalizeName(?string $value): string
    {
        return strtolower(trim((string) $value));
    }

    private function nextClassName(string $currentClassName): ?string
    {
        $name = trim($currentClassName);
        if ($name === '') {
            return null;
        }

        if (!preg_match('/\d+(?!.*\d)/', $name, $matches)) {
            return null;
        }

        $currentNumber = (int) $matches[0];
        $nextNumber = $currentNumber + 1;

        return preg_replace('/\d+(?!.*\d)/', (string) $nextNumber, $name, 1);
    }

    private function extractClassNumber(?string $className): ?int
    {
        $name = trim((string) ($className ?? ''));
        if ($name === '') {
            return null;
        }

        if (!preg_match('/\d+(?!.*\d)/', $name, $matches)) {
            return null;
        }

        return (int) $matches[0];
    }

    private function isFinalExamName(string $name): bool
    {
        $value = $this->normalizeName($name);
        return $value === self::FINAL_EXAM_BASE_NAME || str_starts_with($value, self::FINAL_EXAM_BASE_NAME . ' - ');
    }

    private function isLastStandard(?string $className, ?int $maxClassNumber): bool
    {
        if ($maxClassNumber === null) {
            return false;
        }

        $currentNumber = $this->extractClassNumber($className);
        if ($currentNumber === null) {
            return false;
        }

        return $currentNumber >= $maxClassNumber;
    }

    private function getMissingPromotionTables(): array
    {
        $required = ['student_promotions', 'promotion_runs'];
        $missing = [];
        foreach ($required as $table) {
            if (!Schema::hasTable($table)) {
                $missing[] = $table;
            }
        }
        return $missing;
    }
}
