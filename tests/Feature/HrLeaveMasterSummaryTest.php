<?php

use App\Enums\LeaveType;
use App\Enums\UserRole;
use App\Models\LeaveBalanceTransaction;
use App\Models\LeaveRequest;
use App\Models\LeaveRequestDay;
use App\Models\User;

use function Pest\Laravel\actingAs;

function masterRow($test, string $name): array
{
    $html = $test->get(route('hr.leave.master', ['q' => $name]))->assertOk()->getContent();
    $dom = new DOMDocument;
    $previous = libxml_use_internal_errors(true);
    $dom->loadHTML($html);
    libxml_clear_errors();
    libxml_use_internal_errors($previous);
    $xpath = new DOMXPath($dom);
    $row = $xpath->query('//tr[@data-leave-detail][.//*[normalize-space()="'.$name.'"]]')->item(0);

    return [
        'text' => fn (string $query): string => trim(preg_replace('/\s+/', ' ', $xpath->evaluate('string('.$query.')', $row))),
        'detail' => json_decode($row->getAttribute('data-leave-detail'), true),
    ];
}

describe('Ringkasan Master Izin/Cuti HR', function () {
    it('CUTI approved menampilkan potongan bersih ledger tanpa durasi efektif dengan tanggal potong', function () {
        $hrd = User::factory()->create(['role' => UserRole::HRD]);
        $employee = User::factory()->create(['name' => 'Karyawan Cuti Campuran', 'role' => UserRole::EMPLOYEE]);
        $leave = LeaveRequest::factory()->forUser($employee)->approved()->create([
            'type' => LeaveType::CUTI->value,
            'start_date' => '2026-10-10', // Sabtu
            'end_date' => '2026-10-12',
        ]);
        foreach ([['2026-10-10', 'LEAVE_BALANCE', 0.5], ['2026-10-11', 'NONE', 0], ['2026-10-12', 'LEAVE_BALANCE', 1]] as [$date, $treatment, $amount]) {
            LeaveRequestDay::create(['leave_request_id' => $leave->id, 'leave_date' => $date, 'treatment' => $treatment, 'deduction_amount' => $amount]);
        }
        LeaveBalanceTransaction::create([
            'user_id' => $employee->id, 'leave_request_id' => $leave->id,
            'transaction_type' => LeaveBalanceTransaction::DEDUCT, 'amount' => 1.5,
            'balance_before' => 12, 'balance_after' => 10.5, 'description' => 'Potong',
            'idempotency_key' => "TEST:SUMMARY:{$leave->id}", 'created_by' => $hrd->id,
        ]);

        actingAs($hrd, 'web');
        $row = masterRow($this, 'Karyawan Cuti Campuran');

        expect($row['text']('.//*[contains(@class,"lm-date-cell")]'))->not->toContain('efektif')
            ->and($row['text']('.//*[@data-leave-deduction="leave"]'))->toBe('Potong cuti 1,5 hari · 10/10/26, 12/10/26')
            ->and($row['detail'])->not->toHaveKey('effective_days')
            ->and($row['detail']['deductions'][0]['text'])->toBe('Potong cuti 1,5 hari · 10/10/26, 12/10/26');
    });

    it('CUTI pending hanya menampilkan periode dan status menunggu tanpa durasi atau estimasi potong cuti', function () {
        $hrd = User::factory()->create(['role' => UserRole::HRD]);
        $employee = User::factory()->create(['name' => 'Karyawan Cuti Pending', 'role' => UserRole::EMPLOYEE]);
        $leave = LeaveRequest::factory()->forUser($employee)->pendingHr()->create([
            'type' => LeaveType::CUTI->value,
            'start_date' => '2026-11-21',
            'end_date' => '2026-11-23',
        ]);
        LeaveRequestDay::create(['leave_request_id' => $leave->id, 'leave_date' => '2026-11-21', 'treatment' => 'LEAVE_BALANCE', 'deduction_amount' => 0.5]);

        actingAs($hrd, 'web');
        $row = masterRow($this, 'Karyawan Cuti Pending');

        expect($row['text']('.//*[contains(@class,"lm-date-cell")]'))->toContain('21/11/2026')->toContain('23/11/2026')->not->toContain('efektif')
            ->and($row['detail']['deductions'])->toBe([])
            ->and($row['text']('.//*[@data-leave-approval]'))->toBe('Menunggu HR')
            ->and(LeaveBalanceTransaction::where('leave_request_id', $leave->id)->count())->toBe(0);
    });

    it('izin ditolak tidak menampilkan klaim potongan dari detail lama', function () {
        $hrd = User::factory()->create(['role' => UserRole::HRD]);
        $employee = User::factory()->create(['name' => 'Karyawan Ditolak']);
        $leave = LeaveRequest::factory()->forUser($employee)->rejected()->izin()->create();
        LeaveRequestDay::create(['leave_request_id' => $leave->id, 'leave_date' => $leave->start_date, 'treatment' => 'MEAL_ALLOWANCE', 'deduction_amount' => 0]);

        actingAs($hrd, 'web');

        expect(masterRow($this, 'Karyawan Ditolak')['detail']['deductions'])->toBe([]);
    });

    it('pengajuan menunggu tahap awal menampilkan Approver yang ditunjuk walau Supervisor terisi', function () {
        $hrd = User::factory()->create(['role' => UserRole::HRD]);
        $approver = User::factory()->create(['name' => 'Approver Ditunjuk', 'role' => UserRole::EMPLOYEE]);
        $supervisor = User::factory()->create(['name' => 'Supervisor Lain', 'role' => UserRole::SUPERVISOR]);
        $employee = User::factory()->create([
            'name' => 'Karyawan Dengan Approver',
            'approver_id' => $approver->id,
            'direct_supervisor_id' => $supervisor->id,
        ]);
        LeaveRequest::factory()->forUser($employee)->pendingSupervisor()->izin()->create();

        actingAs($hrd, 'web');
        $row = masterRow($this, 'Karyawan Dengan Approver');

        expect($row['text']('.//*[@data-leave-approval]'))->toBe('Menunggu: Approver Ditunjuk')
            ->and($row['detail']['approval'])->toBe('Menunggu: Approver Ditunjuk');
    });
});
