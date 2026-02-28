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
            $subjects = Subject::query()
                ->where('class_id', $class->id)
                ->where('status', 1)
                ->limit(3)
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

                foreach ($subjects as $subject) {
                    $examTypes = ['Mid Term', 'Preliminary Exam', 'Final Exam'];
                    foreach ($examTypes as $index => $examType) {
                        $examDate = now()->subDays(70 - ($index * 20) - random_int(0, 7));
                        $exam = Exam::factory()->state([
                            'name' => $examType . ' - ' . $subject->name,
                            'academic_year_id' => $activeYear->id,
                            'class_id' => $class->id,
                            'section_id' => $section->id,
                            'subject_name' => $subject->name,
                            'start_date' => $examDate->toDateString(),
                            'end_date' => $examDate->toDateString(),
                            'start_time' => '09:00:00',
                            'end_time' => '10:00:00',
                            'room_no' => 'Room-' . (($class->id + $section->id) % 30 + 1),
                            'total_mark' => 100,
                            'passing_mark' => 33,
                            'result_declared' => true,
                            'status' => true,
                        ])->create();

                        foreach ($students as $student) {
                            $marks = random_int(18, 99);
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
            $marks >= 90 => 'A+',
            $marks >= 80 => 'A',
            $marks >= 70 => 'B+',
            $marks >= 60 => 'B',
            $marks >= 50 => 'C',
            $marks >= 33 => 'D',
            default => 'F',
        };
    }
}
