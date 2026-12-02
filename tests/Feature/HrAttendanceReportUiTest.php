<?php

use App\Enums\UserRole;
use App\Models\EmployeeProfile;
use App\Models\LeaveRequest;
use App\Models\OfficeHoliday;
use App\Models\Position;
use App\Models\Pt;
use App\Models\User;
use App\Services\Attendance\MonthlyAttendanceReportService;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\InstallsAttendanceEventSchema;

uses(InstallsAttendanceEventSchema::class);

function ensureAttendanceReportTestSchema(object $testCase): void
{
    $ref = new ReflectionMethod($testCase, 'installAttendanceEventSchema');
    $ref->invoke($testCase);

    if (! Schema::hasColumn('attendance_events', 'is_wita')) {
        Schema::table('attendance_events', function (Blueprint $table): void {
            $table->boolean('is_wita')->nullable();
        });
    }

}

it('allows HR roles to view /hr/reports/attendance and denies non-HR roles', function () {
    ensureAttendanceReportTestSchema($this);

    $hrd = User::factory()->create(['role' => UserRole::HRD]);
    $hrStaff = User::factory()->create(['role' => UserRole::HR_STAFF]);
    $employee = User::factory()->create(['role' => UserRole::EMPLOYEE]);

    $this->actingAs($hrd)
        ->get(route('hr.reports.attendance'))
        ->assertOk()
        ->assertSee('Rekap Kehadiran Bulanan');

    $this->actingAs($hrStaff)
        ->get(route('hr.reports.attendance'))
        ->assertOk();

    $this->actingAs($employee)
        ->get(route('hr.reports.attendance'))
        ->assertForbidden();

    $this->actingAs($employee)
        ->getJson(route('hr.reports.attendance.detail', [
            'employee' => $employee->id,
            'month' => 11,
            'year' => 2026,
            'category' => 'CUTI',
        ]))
        ->assertForbidden();
});

it('renders redesigned user-friendly UI, exact 12-column order, KPI stats, sticky table, and z-index 9999 modal', function () {
    ensureAttendanceReportTestSchema($this);

    $pt = Pt::create(['name' => 'PT Samudra Nusantara']);
    $position = Position::create(['name' => 'Staff Operasional']);

    $hrd = User::factory()->create([
        'name' => 'Admin HRD Utama',
        'role' => UserRole::HRD,
    ]);

    $lateEmployee = User::factory()->create([
        'name' => 'Budi Santoso',
        'role' => UserRole::EMPLOYEE,
        'position_id' => $position->id,
        'status' => User::STATUS_ACTIVE,
    ]);
    EmployeeProfile::create([
        'user_id' => $lateEmployee->id,
        'pt_id' => $pt->id,
    ]);

    $inactiveEmployee = User::factory()->create([
        'name' => 'Citra Lestari',
        'role' => UserRole::EMPLOYEE,
        'status' => 'INACTIVE',
    ]);

    // Insert 1 late event on 2026-10-28 (within Nov 2026 cut-off: 26 Oct 2026 - 25 Nov 2026)
    DB::table('attendance_events')->insert([
        'user_id' => $lateEmployee->id,
        'event_type' => 'CLOCK_IN',
        'type' => 'WFO',
        'occurred_at' => '2026-10-28 08:17:00',
        'work_date' => '2026-10-28',
        'shift_start_time' => '08:00:00',
        'is_overnight' => false,
        'is_wita' => false,
        'approval_status' => 'APPROVED',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    // Insert 2 approved CUTI days within period
    $leave = LeaveRequest::create([
        'user_id' => $lateEmployee->id,
        'type' => 'CUTI',
        'start_date' => '2026-11-10',
        'end_date' => '2026-11-11',
        'reason' => 'Keperluan keluarga',
        'status' => LeaveRequest::STATUS_APPROVED,
    ]);
    DB::table('leave_request_days')->insert([
        ['leave_request_id' => $leave->id, 'leave_date' => '2026-11-10', 'treatment' => 'LEAVE_BALANCE', 'deduction_amount' => 1, 'created_at' => now(), 'updated_at' => now()],
        ['leave_request_id' => $leave->id, 'leave_date' => '2026-11-11', 'treatment' => 'LEAVE_BALANCE', 'deduction_amount' => 1, 'created_at' => now(), 'updated_at' => now()],
    ]);

    $response = $this->actingAs($hrd)->get(route('hr.reports.attendance', [
        'month' => 11,
        'year' => 2026,
    ]));

    $response->assertOk()
        ->assertSee('26 Oktober 2026')
        ->assertSee('25 November 2026')
        ->assertSee('Total Hari Periode')
        ->assertSee('PT Samudra Nusantara')
        ->assertSee('Staff Operasional')
        ->assertDontSee('Citra Lestari')
        ->assertSeeInOrder([
            'NAMA',
            'JABATAN',
            'TELAT',
            'POT UM',
            'IZIN TELAT',
            'SET HARI',
            'CUTI',
            'SAKIT',
            'IZIN',
            'CUTI KHUSUS',
            'ALPHA',
            'LIBUR SPV',
        ])
        ->assertSee('aria-label="Rincian TELAT Budi Santoso"', false)
        ->assertSee('aria-label="Rincian CUTI Budi Santoso"', false)
        ->assertSee('data-report-live-search', false)
        ->assertSee('data-report-results', false)
        ->assertSee('z-index: 9999;', false);

    // Verify detail JSON endpoint for TELAT and CUTI
    $this->actingAs($hrd)
        ->getJson(route('hr.reports.attendance.detail', [
            'employee' => $lateEmployee->id,
            'month' => 11,
            'year' => 2026,
            'category' => 'TELAT',
        ]))
        ->assertOk()
        ->assertJson([
            'employee' => 'Budi Santoso',
            'category' => 'Telat',
            'start' => '2026-10-26',
            'end' => '2026-11-25',
            'total' => 1,
            'incomplete' => false,
        ]);

    $this->actingAs($hrd)
        ->getJson(route('hr.reports.attendance.detail', [
            'employee' => $lateEmployee->id,
            'month' => 11,
            'year' => 2026,
            'category' => 'CUTI',
        ]))
        ->assertOk()
        ->assertJson([
            'employee' => 'Budi Santoso',
            'category' => 'Cuti',
            'total' => 2,
        ]);
});

it('renders active filter chips, empty state when no employees match, and handles invalid parameters safely', function () {
    ensureAttendanceReportTestSchema($this);

    $hrd = User::factory()->create(['role' => UserRole::HRD]);

    $this->actingAs($hrd)
        ->get(route('hr.reports.attendance', [
            'q' => 'NamaTidakPernahAda999',
            'month' => 1,
            'year' => 2027,
        ]))
        ->assertOk()
        ->assertSee('26 Desember 2026')
        ->assertSee('25 Januari 2027')
        ->assertSee('Filter Aktif')
        ->assertSee('Belum Ada Data Karyawan');

    $this->actingAs($hrd)
        ->from(route('hr.reports.attendance'))
        ->get(route('hr.reports.attendance', ['month' => 99]))
        ->assertRedirect(route('hr.reports.attendance'));
});

it('menghitung Semua Bulan sebagai 26 Desember tahun sebelumnya sampai 25 Desember tahun terpilih', function () {
    ensureAttendanceReportTestSchema($this);

    $hrd = User::factory()->create(['role' => UserRole::HRD]);
    $employee = User::factory()->create(['name' => 'Rina Pratama', 'role' => UserRole::EMPLOYEE, 'status' => User::STATUS_ACTIVE]);

    $leave = LeaveRequest::create([
        'user_id' => $employee->id, 'type' => 'CUTI', 'start_date' => '2025-12-25', 'end_date' => '2026-12-26',
        'reason' => 'Uji batas periode', 'status' => LeaveRequest::STATUS_APPROVED,
    ]);
    // 25 Des 2025 dan 26 Des 2026 berada di luar Semua Bulan 2026; sisanya di dalam.
    foreach (['2025-12-25', '2025-12-26', '2026-01-25', '2026-01-26', '2026-12-25', '2026-12-26'] as $date) {
        DB::table('leave_request_days')->insert(['leave_request_id' => $leave->id, 'leave_date' => $date, 'treatment' => 'LEAVE_BALANCE', 'deduction_amount' => 1, 'created_at' => now(), 'updated_at' => now()]);
    }

    $detail = fn (string|int $month) => $this->actingAs($hrd)->getJson(route('hr.reports.attendance.detail', [
        'employee' => $employee->id, 'month' => $month, 'year' => 2026, 'category' => 'CUTI',
    ]));

    // Minggu 25 Januari tetap di dalam periode, tetapi tidak memotong cuti.
    $detail('all')->assertOk()->assertJson(['start' => '2025-12-26', 'end' => '2026-12-25', 'total' => 3]);
    $detail(1)->assertOk()->assertJson(['start' => '2025-12-26', 'end' => '2026-01-25', 'total' => 1]);
    $detail(2)->assertOk()->assertJson(['start' => '2026-01-26', 'end' => '2026-02-25', 'total' => 1]);

    $this->actingAs($hrd)
        ->get(route('hr.reports.attendance', ['month' => 'all', 'year' => 2026]))
        ->assertOk()
        ->assertSee('Semua Bulan 2026')
        ->assertSee('26 Desember 2025')
        ->assertSee('25 Desember 2026')
        ->assertSee('month=all', false)
        ->assertDontSee('aria-label="Navigasi periode"', false);
});

it('menolak nilai bulan yang tidak sah tanpa error 500', function () {
    ensureAttendanceReportTestSchema($this);

    $hrd = User::factory()->create(['role' => UserRole::HRD]);

    foreach (['semua', '0', '13', 'ALL'] as $invalid) {
        $this->actingAs($hrd)->from(route('hr.reports.attendance'))
            ->get(route('hr.reports.attendance', ['month' => $invalid]))
            ->assertRedirect(route('hr.reports.attendance'));
    }
});

it('menghitung cuti berbobot menurut role pada tabel dan modal', function (UserRole $role, float $expected) {
    ensureAttendanceReportTestSchema($this);
    $hrd = User::factory()->create(['role' => UserRole::HRD]);
    $employee = User::factory()->create(['role' => $role, 'status' => User::STATUS_ACTIVE, 'leave_balance' => 7]);
    $leave = LeaveRequest::create([
        'user_id' => $employee->id, 'type' => 'CUTI', 'start_date' => '2026-11-06', 'end_date' => '2026-11-20',
        'reason' => 'Cuti terjadwal', 'status' => LeaveRequest::STATUS_APPROVED,
    ]);
    for ($date = Carbon::parse('2026-11-06'); $date->lte('2026-11-20'); $date->addDay()) {
        DB::table('leave_request_days')->insert([
            'leave_request_id' => $leave->id, 'leave_date' => $date->toDateString(),
            'treatment' => 'LEAVE_BALANCE', 'deduction_amount' => 1, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    $this->actingAs($hrd);
    foreach ([11, 'all'] as $month) {
        $page = $this->get(route('hr.reports.attendance', ['month' => $month, 'year' => 2026]))->assertOk();
        $entries = $page->viewData('report')[$employee->id]['CUTI'];
        expect((float) MonthlyAttendanceReportService::categoryTotal('CUTI', $entries))->toBe($expected);
        $detail = $this->getJson(route('hr.reports.attendance.detail', [
            'employee' => $employee->id, 'month' => $month, 'year' => 2026, 'category' => 'CUTI',
        ]))->assertOk();
        expect((float) $detail->json('total'))->toBe($expected)
            ->and(collect($detail->json('entries'))->contains(fn ($entry) => Carbon::parse($entry['date'])->isSunday()))->toBeFalse();
    }
    expect((float) $employee->fresh()->leave_balance)->toBe(7.0)
        ->and(DB::table('leave_request_days')->where('leave_request_id', $leave->id)->count())->toBe(15)
        ->and(DB::table('leave_balance_transactions')->where('user_id', $employee->id)->count())->toBe(0);
})->with([
    'manager' => [UserRole::MANAGER, 11.0],
    'hrd' => [UserRole::HRD, 11.0],
    'employee' => [UserRole::EMPLOYEE, 12.0],
]);

it('mengecualikan UM dan libur dari cuti serta menjaga pecahan, tanggal unik dan kategori lain', function () {
    ensureAttendanceReportTestSchema($this);
    $hrd = User::factory()->create(['role' => UserRole::HRD]);
    $employee = User::factory()->create(['role' => UserRole::EMPLOYEE, 'leave_balance' => 7]);
    $leave = LeaveRequest::create([
        'user_id' => $employee->id, 'type' => 'CUTI', 'start_date' => '2026-11-06', 'end_date' => '2026-11-12',
        'reason' => 'Keputusan harian', 'status' => LeaveRequest::STATUS_APPROVED,
    ]);
    foreach ([
        ['2026-11-06', 'LEAVE_BALANCE', 0.5], ['2026-11-07', 'LEAVE_BALANCE', 1],
        ['2026-11-08', 'LEAVE_BALANCE', 1], ['2026-11-09', 'MEAL_ALLOWANCE', 0],
        ['2026-11-10', 'LEAVE_BALANCE', 1], ['2026-11-11', 'NONE', 0], ['2026-11-12', 'LEAVE_BALANCE', 1],
    ] as [$date, $treatment, $amount]) {
        DB::table('leave_request_days')->insert([
            'leave_request_id' => $leave->id, 'leave_date' => $date, 'treatment' => $treatment,
            'deduction_amount' => $amount, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }
    foreach ([['2026-11-06', false, false], ['2026-11-10', true, false], ['2026-11-12', true, true]] as [$date, $active, $deducts]) {
        OfficeHoliday::create([
            'holiday_date' => $date, 'name' => 'Libur kantor', 'type' => OfficeHoliday::TYPE_COMPANY,
            'is_active' => $active, 'deducts_leave' => $deducts,
        ]);
    }
    foreach ([
        ['CUTI', '2026-11-12', LeaveRequest::STATUS_APPROVED],
        ['CUTI', '2026-11-13', LeaveRequest::PENDING_HR],
        ['SAKIT', '2026-11-08', LeaveRequest::STATUS_APPROVED],
    ] as [$type, $date, $status]) {
        $extra = LeaveRequest::create([
            'user_id' => $employee->id, 'type' => $type, 'start_date' => $date, 'end_date' => $date,
            'reason' => 'Pembanding', 'status' => $status,
        ]);
        DB::table('leave_request_days')->insert([
            'leave_request_id' => $extra->id, 'leave_date' => $date, 'treatment' => 'LEAVE_BALANCE',
            'deduction_amount' => 1, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    $this->actingAs($hrd);
    $page = $this->get(route('hr.reports.attendance', ['month' => 11, 'year' => 2026]))->assertOk();
    $report = $page->viewData('report')[$employee->id];
    expect(MonthlyAttendanceReportService::categoryTotal('CUTI', $report['CUTI']))->toEqual(2)
        ->and(MonthlyAttendanceReportService::categoryTotal('SAKIT', $report['SAKIT']))->toBe(1);
    $detail = $this->getJson(route('hr.reports.attendance.detail', [
        'employee' => $employee->id, 'month' => 11, 'year' => 2026, 'category' => 'CUTI',
    ]))->assertOk();
    expect((float) $detail->json('total'))->toBe(2.0)
        ->and(array_column($detail->json('entries'), 'date'))->toBe(['2026-11-06', '2026-11-07', '2026-11-12'])
        ->and(array_column($detail->json('entries'), 'amount'))->toEqual([0.5, 0.5, 1])
        ->and($detail->json('entries.2.references'))->toHaveCount(2)
        ->and((float) $employee->fresh()->leave_balance)->toBe(7.0);
});
