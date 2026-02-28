<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            PermissionSeeder::class,
            AdminSeeder::class,
            SchoolStructureSeeder::class,
            TimetableSeeder::class,
            AttendanceSeeder::class,
            ExamSeeder::class,
            CertificateSeeder::class,
            AnnouncementSeeder::class,
        ]);
    }
}
