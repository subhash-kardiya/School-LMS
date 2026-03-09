<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->string('username_display')->nullable()->after('username');
            $table->string('email_display')->nullable()->after('email');
        });

        DB::table('students')->update([
            'username_display' => DB::raw('username'),
            'email_display' => DB::raw('email'),
        ]);
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn(['username_display', 'email_display']);
        });
    }
};
