<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\Classes;
use App\Models\Exam;
use App\Models\ExamMark;
use App\Models\Student;
use App\Models\Subject;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ExamSeeder extends Seeder
{
    public function run(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        DB::table('exam_marks')->truncate();
        DB::table('exams')->truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        $activeYear = AcademicYear::query()->where('is_active', 1)->first();
        if (!$activeYear) {
            $this->command?->warn('ExamSeeder skipped: no active academic year found.');
            return;
        }

        $classes = Classes::query()
            ->with(['sections:id,class_id,name', 'academicYear:id'])
            ->where('academic_year_id', $activeYear->id)
            ->where('status', 1)
            ->get();

        foreach ($classes as $class) {
            $classNo = $this->extractClassNumber((string) ($class->name ?? ''));
            $performance = $this->classPerformanceProfile($classNo);

            $subjects = Subject::query()
                ->where('class_id', $class->id)
                ->where('status', 1)
                ->get();

            if ($subjects->isEmpty() || $class->sections->isEmpty()) {
                continue;
            }

            foreach ($class->sections as $section) {
                $students = Student::query()
                    ->where('class_id', $class->id)
                    ->where('section_id', $section->id)
                    ->where('academic_year_id', $activeYear->id)
                    ->where('status', 1)
                    ->get();

                if ($students->isEmpty()) {
                    continue;
                }

                // Ensure unique date+time slots per class-section in seeded data.
                $slotCounter = 0;
                foreach ($subjects as $subject) {
                    $examTypes = ['Mid Term', 'Preliminary Exam', 'Final Exam'];
                    foreach ($examTypes as $index => $examType) {
                        $examDate = now()->subDays(120 - $slotCounter);
                        $slotCounter++;
                        $exam = Exam::factory()->state([
                            'name' => $examType,
                            'academic_year_id' => $activeYear->id,
                            'class_id' => $class->id,
                            'section_id' => $section->id,
                            'subject_name' => $subject->name,
                            'start_date' => $examDate->toDateString(),
                            'end_date' => $examDate->toDateString(),
                            'start_time' => '09:00:00',
                            'end_time' => '10:00:00',
                            'room_no' => (string) (101 + (($class->id + $section->id) % 30)),
                            'total_mark' => 100,
                            'passing_mark' => 33,
                            'result_declared' => true,
                            'status' => true,
                        ])->create();

                        $studentIds = $students->pluck('id')->shuffle()->values();
                        $failCount = max(1, (int) ceil($studentIds->count() * ($performance['fail_rate'] ?? 0.10)));
                        $failedStudentIds = $studentIds->take($failCount)->all();

                        foreach ($students as $student) {
                            $isFailStudent = in_array((int) $student->id, $failedStudentIds, true);
                            $marks = $isFailStudent
                                ? random_int((int) $performance['fail_min'], (int) $performance['fail_max'])
                                : random_int((int) $performance['pass_min'], (int) $performance['pass_max']);
                            ExamMark::factory()->state([
                                'exam_id' => $exam->id,
                                'student_id' => $student->id,
                                'class_id' => $class->id,
                                'section_id' => $section->id,
                                'subject_id' => $subject->id,
                                'academic_year_id' => $activeYear->id,
                                'marks_obtained' => $marks,
                                'grades' => $this->gradeFromMarks($marks),
                                'status' => 1,
                            ])->create();
                        }
                    }
                }
            }
        }
    }

    private function gradeFromMarks(float $marks): string
    {
        return match (true) {
            $marks >= 90 => 'A',
            $marks >= 80 => 'B',
            $marks >= 70 => 'C',
            $marks >= 60 => 'D',
            default => 'F',
        };
    }

    private function extractClassNumber(string $className): int
    {
        if (preg_match('/\d+/', $className, $matches)) {
            return (int) $matches[0];
        }

        return 0;
    }

    private function classPerformanceProfile(int $classNo): array
    {
        // High performing classes
        if (in_array($classNo, [1, 5, 10], true)) {
            return [
                'pass_min' => 85,
                'pass_max' => 99,
                'fail_min' => 20,
                'fail_max' => 32,
                'fail_rate' => 0.04,
            ];
        }

        // Low performing classes
        if (in_array($classNo, [3, 7, 9], true)) {
            return [
                'pass_min' => 48,
                'pass_max' => 78,
                'fail_min' => 15,
                'fail_max' => 32,
                'fail_rate' => 0.28,
            ];
        }

        // Medium performing classes
        return [
            'pass_min' => 68,
            'pass_max' => 92,
            'fail_min' => 18,
            'fail_max' => 32,
            'fail_rate' => 0.10,
        ];
    }
}
