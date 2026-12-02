<?php

use App\Enums\LeaveType;
use App\Enums\UserRole;
use App\Models\LeaveBalanceTransaction;
use App\Models\LeaveRequest;
use App\Models\LeaveRequestApprovalAction;
use App\Models\LeaveRequestDay;
use App\Models\User;
use App\Services\LeaveBalanceService;
use App\Services\LeaveRequestDayService;

use function Pest\Laravel\actingAs;

function editReasonFixture(): array
{
    $hrd = User::factory()->create(['role' => UserRole::HRD]);
    $employee = User::factory()->create(['role' => UserRole::EMPLOYEE, 'leave_balance' => 10]);
    $leave = LeaveRequest::factory()->forUser($employee)->create([
        'status' => LeaveRequest::STATUS_APPROVED,
        'type' => LeaveType::CUTI->value,
        'start_date' => '2026-09-01', // Selasa
        'end_date' => '2026-09-02',
        'reason' => 'Alasan karyawan',
    ]);
    app(LeaveRequestDayService::class)->syncDateRange($leave);
    app(LeaveBalanceService::class)->deductLeaveBalanceForLeave($leave);

    return [$hrd, $employee, $leave->fresh()];
}

function editPayload(LeaveRequest $leave, array $overrides = []): array
{
    return array_merge([
        'type' => LeaveType::CUTI->value,
        'start_date' => $leave->start_date->toDateString(),
        'end_date' => $leave->end_date->toDateString(),
        'reason' => $leave->reason,
        'daily_treatments' => [
            '2026-09-01' => 'LEAVE_BALANCE_1',
            '2026-09-02' => 'LEAVE_BALANCE_1',
        ],
    ], $overrides);
}

describe('Alasan Perubahan edit HR', function () {
    it('wajib saat tanggal berubah dan tidak menyimpan apa pun bila kosong', function () {
        [$hrd, $employee, $leave] = editReasonFixture();
        actingAs($hrd, 'web');

        $this->put(route('hr.leave.update', $leave), editPayload($leave, [
            'end_date' => '2026-09-01',
            'daily_treatments' => ['2026-09-01' => 'LEAVE_BALANCE_1'],
        ]))->assertSessionHasErrors('edit_reason');

        expect($leave->fresh()->end_date->toDateString())->toBe('2026-09-02')
            ->and(LeaveRequestApprovalAction::where('action', 'HR_EDIT')->count())->toBe(0)
            ->and((float) $employee->fresh()->leave_balance)->toBe(8.0);
    });

    it('wajib saat perlakuan potongan berubah', function () {
        [$hrd, , $leave] = editReasonFixture();
        actingAs($hrd, 'web');

        $this->put(route('hr.leave.update', $leave), editPayload($leave, [
            'daily_treatments' => ['2026-09-01' => 'LEAVE_BALANCE_1', '2026-09-02' => 'NONE'],
        ]))->assertSessionHasErrors('edit_reason');
    });

    it('edit keterangan saja tidak mengubah saldo, status, atau keputusan harian namun tetap tercatat', function () {
        [$hrd, $employee, $leave] = editReasonFixture();
        $daysBefore = LeaveRequestDay::where('leave_request_id', $leave->id)->orderBy('leave_date')->get(['treatment', 'deduction_amount', 'decided_at'])->toArray();
        $ledgerBefore = LeaveBalanceTransaction::where('leave_request_id', $leave->id)->count();
        actingAs($hrd, 'web');

        $this->put(route('hr.leave.update', $leave), editPayload($leave, ['reason' => 'Keterangan baru']))
            ->assertSessionHas('success');

        expect($leave->fresh()->reason)->toBe('Keterangan baru')
            ->and($leave->fresh()->status)->toBe(LeaveRequest::STATUS_APPROVED)
            ->and((float) $employee->fresh()->leave_balance)->toBe(8.0)
            ->and(LeaveBalanceTransaction::where('leave_request_id', $leave->id)->count())->toBe($ledgerBefore)
            ->and(LeaveRequestDay::where('leave_request_id', $leave->id)->orderBy('leave_date')->get(['treatment', 'deduction_amount', 'decided_at'])->toArray())->toBe($daysBefore)
            ->and(LeaveRequestApprovalAction::where('action', 'HR_EDIT')->count())->toBe(1);
    });

    it('dua kali edit pada pengajuan yang sama mencatat kedua alasan dan tampil terpisah di detail', function () {
        [$hrd, $employee, $leave] = editReasonFixture();
        actingAs($hrd, 'web');

        $this->put(route('hr.leave.update', $leave), editPayload($leave, [
            'end_date' => '2026-09-01',
            'daily_treatments' => ['2026-09-01' => 'LEAVE_BALANCE_1'],
            'edit_reason' => 'Karyawan hanya cuti satu hari',
        ]))->assertSessionHas('success');

        $leave->refresh();
        $this->put(route('hr.leave.update', $leave), editPayload($leave, [
            'daily_treatments' => ['2026-09-01' => 'NONE'],
            'edit_reason' => 'Dialihkan tanpa potongan',
        ]))->assertSessionHas('success');

        $actions = LeaveRequestApprovalAction::where('leave_request_id', $leave->id)->where('action', 'HR_EDIT')->orderBy('id')->get();

        expect($actions)->toHaveCount(2)
            ->and($actions[0]->notes)->toBe('Karyawan hanya cuti satu hari')
            ->and($actions[1]->notes)->toBe('Dialihkan tanpa potongan')
            ->and($actions[0]->actor_id)->toBe($hrd->id)
            ->and($actions[0]->acted_at)->not->toBeNull()
            ->and($actions[0]->from_status)->toBe(LeaveRequest::STATUS_APPROVED)
            ->and((float) $employee->fresh()->leave_balance)->toBe(10.0);

        $html = $this->get(route('hr.leave.show', $leave))->assertOk()->getContent();
        expect($html)->toContain('Karyawan hanya cuti satu hari')
            ->and($html)->toContain('Dialihkan tanpa potongan');
        // Alasan edit tidak bocor ke kolom yang terlihat karyawan.
        expect((string) $leave->fresh()->notes_hrd)->not->toContain('Dialihkan')
            ->and((string) $leave->fresh()->notes)->not->toContain('Karyawan hanya cuti satu hari');
    });

    it('riwayat saldo karyawan menautkan transaksi ke detail pengajuan', function () {
        [$hrd, $employee, $leave] = editReasonFixture();
        actingAs($hrd, 'web');

        $this->getJson(route('hr.employees.leave-balance-history', $employee))
            ->assertOk()
            ->assertJsonPath('transactions.0.leave_request.url', route('hr.leave.show', $leave));
    });
});
