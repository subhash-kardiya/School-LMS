<?php

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\Announcement;
use App\Models\Classes;
use App\Models\Teacher;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AnnouncementSeeder extends Seeder
{
    public function run(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        DB::table('announcements')->truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        $admin = Admin::query()->orderBy('id')->first();
        $teacher = Teacher::query()->where('status', 1)->inRandomOrder()->first();
        $classes = Classes::query()->where('status', 1)->limit(8)->get();

        Announcement::factory()
            ->count(6)
            ->state([
                'level' => 'system',
                'school_id' => null,
                'class_id' => null,
                'created_by' => $admin?->id,
                'created_by_role' => 'admin',
                'status' => 'active',
            ])
            ->sequence(
                ['target_role' => 'all', 'role_type' => 'all', 'title' => 'System Maintenance Window'],
                ['target_role' => 'teacher', 'role_type' => 'teacher', 'title' => 'Teacher Portal Update'],
                ['target_role' => 'student', 'role_type' => 'student', 'title' => 'Exam Preparation Notice'],
                ['target_role' => 'parent', 'role_type' => 'parent', 'title' => 'Parent Meeting Schedule'],
                ['target_role' => 'all', 'role_type' => 'all', 'title' => 'Holiday Circular'],
                ['target_role' => 'all', 'role_type' => 'all', 'title' => 'Annual Day Registration'],
            )
            ->create();

        Announcement::factory()
            ->count(6)
            ->state([
                'level' => 'school',
                'school_id' => null,
                'class_id' => null,
                'created_by' => $teacher?->id ?? $admin?->id,
                'created_by_role' => $teacher ? 'teacher' : 'admin',
                'status' => 'active',
            ])
            ->sequence(
                ['target_role' => 'all', 'role_type' => 'all', 'title' => 'Morning Assembly Guidelines'],
                ['target_role' => 'teacher', 'role_type' => 'teacher', 'title' => 'Staff Meeting Agenda'],
                ['target_role' => 'student', 'role_type' => 'student', 'title' => 'Library Week Activities'],
                ['target_role' => 'parent', 'role_type' => 'parent', 'title' => 'PTM Slot Booking'],
                ['target_role' => 'student', 'role_type' => 'student', 'title' => 'Science Fair Registration'],
                ['target_role' => 'all', 'role_type' => 'all', 'title' => 'Campus Safety Advisory'],
            )
            ->create();

        foreach ($classes as $class) {
            Announcement::factory()
                ->count(2)
                ->state([
                    'level' => 'class',
                    'school_id' => null,
                    'class_id' => $class->id,
                    'created_by' => $teacher?->id ?? $admin?->id,
                    'created_by_role' => $teacher ? 'teacher' : 'admin',
                    'status' => 'active',
                ])
                ->sequence(
                    [
                        'target_role' => 'student',
                        'role_type' => 'student',
                        'title' => $class->name . ' - Weekly Test Notice',
                        'description' => 'Weekly test will be conducted on Friday. Prepare chapters shared in class.',
                    ],
                    [
                        'target_role' => 'parent',
                        'role_type' => 'parent',
                        'title' => $class->name . ' - Parent Communication',
                        'description' => 'Please review homework diary daily and sign once completed.',
                    ]
                )
                ->create();
        }
    }
}
