<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\Admin;
use App\Models\Certificate;
use App\Models\Student;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CertificateSeeder extends Seeder
{
    public function run(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        DB::table('certificates')->truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        $activeYear = AcademicYear::query()->where('is_active', 1)->first();
        $adminId = Admin::query()->orderBy('id')->value('id');
        $students = Student::query()
            ->where('status', 1)
            ->when($activeYear, fn($q) => $q->where('academic_year_id', $activeYear->id))
            ->inRandomOrder()
            ->limit(140)
            ->get();

        if ($students->isEmpty()) {
            $this->command?->warn('CertificateSeeder skipped: no eligible students found.');
            return;
        }

        $sequence = 1;
        foreach ($students as $student) {
            $status = fake()->randomElement(['approved', 'approved', 'pending', 'rejected']);
            $type = fake()->randomElement(['bonafide', 'leaving']);
            $issueDate = $status === 'approved'
                ? now()->subDays(random_int(0, 180))->toDateString()
                : null;
            $certificateNo = $status === 'approved'
                ? sprintf('CERT-%s-%04d', now()->format('Y'), $sequence++)
                : null;

            Certificate::factory()->state([
                'student_id' => $student->id,
                'certificate_no' => $certificateNo,
                'certificate_type' => $type,
                'class_id' => $student->class_id,
                'academic_year_id' => $student->academic_year_id ?? $activeYear?->id,
                'issue_date' => $issueDate,
                'reason' => $type === 'bonafide'
                    ? 'Bonafide certificate required for scholarship process.'
                    : 'Leaving certificate required for transfer to another school.',
                'status' => $status,
                'approved_by' => $status === 'approved' ? $adminId : null,
                'created_by' => $adminId,
            ])->create();
        }
    }
}
