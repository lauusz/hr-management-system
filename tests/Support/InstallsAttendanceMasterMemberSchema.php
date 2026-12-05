<?php

namespace Tests\Support;

use App\Models\AttendanceMasterMember;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fixture tabel Daftar Master Absensi pada SQLite sekali pakai milik harness test.
 * Mencerminkan database/deployment/2026_12_05_attendance_master_members.sql.
 */
trait InstallsAttendanceMasterMemberSchema
{
    protected function installAttendanceMasterMemberSchema(): void
    {
        if (Schema::hasTable('attendance_master_members')) {
            return;
        }

        Schema::create('attendance_master_members', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    protected function addAttendanceMasterMembers(User ...$users): void
    {
        $this->installAttendanceMasterMemberSchema();

        foreach ($users as $user) {
            AttendanceMasterMember::query()->firstOrCreate(['user_id' => $user->id]);
        }
    }
}
