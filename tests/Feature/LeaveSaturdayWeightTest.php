<?php

use App\Enums\LeaveType;
use App\Enums\UserRole;
use App\Models\EmployeeShift;
use App\Models\LeaveRequest;
use App\Models\LeaveRequestDay;
use App\Models\Shift;
use App\Models\ShiftDay;
use App\Models\User;
use App\Models\WorkSchedule;
use App\Services\LeaveBalanceService;
use App\Services\LeaveRequestDayService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

function saturdayShift(User $user, bool $saturdayHoliday): void
{
    $shift = Shift::factory()->create();
    ShiftDay::factory()->create([
        'shift_id' => $shift->id, 'day_of_week' => 6, 'is_holiday' => $saturdayHoliday,
        'start_time' => '08:00:00', 'end_time' => '12:00:00', 'is_overnight' => false,
    ]);
    EmployeeShift::factory()->create(['user_id' => $user->id, 'shift_id' => $shift->id]);
}

describe('bobot Sabtu cuti tahunan', function () {
    it('kasus #1754: Sabtu kerja 0,5, Minggu 0, Senin 1 untuk HRD (21-23 Nov 2026)', function () {
        $hrd = User::factory()->create(['role' => UserRole::HRD, 'leave_balance' => 12]);
        saturdayShift($hrd, false);

        $b = app(LeaveBalanceService::class)->calculateEffectiveDayBreakdownForUser($hrd, '2026-11-21', '2026-11-23');

        expect($b['saturday_days'])->toBe(0.5)->and($b['weekday_days'])->toBe(1.0)->and($b['total'])->toBe(1.5);
    });

    it('Sabtu libur di shift reguler berbobot 0 walau role 6 hari kerja', function () {
        $employee = User::factory()->create(['role' => UserRole::EMPLOYEE]);
        saturdayShift($employee, true);

        expect(app(LeaveBalanceService::class)->calculateEffectiveDaysForUser($employee, '2026-11-21', '2026-11-23'))->toBe(1.0);
    });

    it('jadwal aktif pada tanggal tersebut mengalahkan shift reguler', function () {
        $employee = User::factory()->create(['role' => UserRole::EMPLOYEE]);
        saturdayShift($employee, false);
        if (! Schema::hasTable('employee_work_schedules')) {
            Schema::create('employee_work_schedules', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->date('work_date');
                $table->unsignedBigInteger('shift_id')->nullable();
                $table->string('shift_name');
                $table->time('start_time')->nullable();
                $table->time('end_time')->nullable();
                $table->boolean('is_holiday')->default(false);
                $table->boolean('is_overnight')->default(false);
                $table->boolean('is_wita')->default(false);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();
            });
        }
        WorkSchedule::create([
            'user_id' => $employee->id, 'work_date' => '2026-11-21', 'shift_name' => 'Libur',
            'start_time' => '00:00:00', 'end_time' => '00:00:00', 'is_holiday' => true, 'is_overnight' => false, 'is_wita' => false,
        ]);

        expect(app(LeaveBalanceService::class)->calculateEffectiveDaysForUser($employee, '2026-11-21', '2026-11-23'))->toBe(1.0);
    });

    it('tanpa data jadwal memakai cadangan role', function () {
        $hrd = User::factory()->create(['role' => UserRole::HRD]);
        $employee = User::factory()->create(['role' => UserRole::EMPLOYEE]);
        $service = app(LeaveBalanceService::class);

        expect($service->calculateEffectiveDaysForUser($hrd, '2026-11-21', '2026-11-23'))->toBe(1.0)
            ->and($service->calculateEffectiveDaysForUser($employee, '2026-11-21', '2026-11-23'))->toBe(1.5);
    });

    it('default pending yang belum diputuskan mengikuti hitungan baru, keputusan eksplisit dipertahankan, dan preview tidak menulis', function () {
        $hrd = User::factory()->create(['role' => UserRole::HRD, 'leave_balance' => 12]);
        saturdayShift($hrd, false);
        $leave = LeaveRequest::factory()->forUser($hrd)->create([
            'type' => LeaveType::CUTI, 'status' => LeaveRequest::PENDING_SUPERVISOR,
            'start_date' => '2026-11-21', 'end_date' => '2026-11-23',
        ]);
        // Default lama: Sabtu 0.
        LeaveRequestDay::create(['leave_request_id' => $leave->id, 'leave_date' => '2026-11-21', 'treatment' => 'NONE', 'deduction_amount' => 0]);
        LeaveRequestDay::create(['leave_request_id' => $leave->id, 'leave_date' => '2026-11-23', 'treatment' => 'NONE', 'deduction_amount' => 0, 'decided_by' => $hrd->id, 'decided_at' => now()]);
        $service = app(LeaveRequestDayService::class);

        $preview = $service->previewDateRange($leave->fresh())->keyBy(fn ($d) => $d->leave_date->toDateString());
        expect($preview['2026-11-21']->deduction_amount)->toBe(0.5)
            ->and($preview['2026-11-23']->treatment)->toBe('NONE')
            ->and(LeaveRequestDay::whereDate('leave_date', '2026-11-21')->first()->deduction_amount)->toBe(0.0);

        $this->actingAs($hrd);
        expect($service->syncAndDeductAnnualLeave($leave->fresh()))->toBe(0.5)
            ->and((float) $hrd->fresh()->leave_balance)->toBe(11.5);
    });
});
