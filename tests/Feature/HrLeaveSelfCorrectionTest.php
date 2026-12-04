<?php

use App\Enums\LeaveType;
use App\Enums\UserRole;
use App\Models\LeaveRequest;
use App\Models\LeaveRequestApprovalAction;
use App\Models\User;
use App\Services\LeaveBalanceService;
use App\Services\LeaveRequestDayService;

use function Pest\Laravel\actingAs;

function ownApprovedLeave(UserRole $role): array
{
    $owner = User::factory()->create(['role' => $role, 'leave_balance' => 10]);
    $leave = LeaveRequest::factory()->forUser($owner)->create([
        'status' => LeaveRequest::STATUS_APPROVED,
        'type' => LeaveType::CUTI->value,
        'start_date' => '2026-09-01',
        'end_date' => '2026-09-01',
        'reason' => 'Urusan pribadi',
    ]);
    app(LeaveRequestDayService::class)->syncDateRange($leave);
    app(LeaveBalanceService::class)->deductLeaveBalanceForLeave($leave);

    return [$owner, $leave->fresh()];
}

function ownEditPayload(LeaveRequest $leave, array $overrides = []): array
{
    return array_merge([
        'type' => LeaveType::CUTI->value,
        'start_date' => '2026-09-01',
        'end_date' => '2026-09-01',
        'reason' => 'Koreksi alasan',
    ], $overrides);
}

describe('Koreksi pengajuan APPROVED milik sendiri', function () {
    it('HRD dapat menyimpan edit, status APPROVED tetap, dan tercatat di audit HR', function () {
        [$hrd, $leave] = ownApprovedLeave(UserRole::HRD);
        actingAs($hrd, 'web');

        $this->put(route('hr.leave.update', $leave), ownEditPayload($leave))
            ->assertSessionHasNoErrors()
            ->assertSessionMissing('error');

        expect($leave->fresh()->reason)->toBe('Koreksi alasan')
            ->and($leave->fresh()->status)->toBe(LeaveRequest::STATUS_APPROVED)
            ->and(LeaveRequestApprovalAction::where('action', 'HR_EDIT')->count())->toBe(1);
    });

    it('HR STAFF ditolak pada edit dan ubah tanggal milik sendiri', function () {
        [$staff, $leave] = ownApprovedLeave(UserRole::HR_STAFF);
        actingAs($staff, 'web');

        $this->put(route('hr.leave.update', $leave), ownEditPayload($leave))
            ->assertSessionHas('error');
        $this->put(route('hr.leave.adjust-date', $leave), [
            'new_date' => '2026-09-02',
            'change_reason' => 'Geser',
        ])->assertSessionHas('error');

        expect($leave->fresh()->reason)->toBe('Urusan pribadi')
            ->and($leave->fresh()->start_date->toDateString())->toBe('2026-09-01')
            ->and(LeaveRequestApprovalAction::where('action', 'HR_EDIT')->count())->toBe(0);
    });

    it('HR STAFF tetap dapat mengedit pengajuan APPROVED karyawan lain', function () {
        [, $leave] = ownApprovedLeave(UserRole::EMPLOYEE);
        actingAs(User::factory()->create(['role' => UserRole::HR_STAFF]), 'web');

        $this->put(route('hr.leave.update', $leave), ownEditPayload($leave))
            ->assertSessionMissing('error');

        expect($leave->fresh()->reason)->toBe('Koreksi alasan');
    });

    it('tombol Edit di detail HR tersembunyi untuk HR STAFF pemilik, tampil untuk HRD pemilik', function () {
        [$staff, $staffLeave] = ownApprovedLeave(UserRole::HR_STAFF);
        actingAs($staff, 'web');
        $this->get(route('hr.leave.show', $staffLeave))
            ->assertOk()
            ->assertDontSee('data-modal-target="modal-edit-hr"', false)
            ->assertDontSee('data-modal-target="modal-adjust-approved-date"', false);

        [$hrd, $hrdLeave] = ownApprovedLeave(UserRole::HRD);
        actingAs($hrd, 'web');
        $this->get(route('hr.leave.show', $hrdLeave))
            ->assertOk()
            ->assertSee('data-modal-target="modal-edit-hr"', false);
    });

    it('detail pribadi menampilkan Edit ke alur HR hanya untuk HRD pemilik', function () {
        [$hrd, $hrdLeave] = ownApprovedLeave(UserRole::HRD);
        actingAs($hrd, 'web');
        $this->get(route('leave-requests.show', $hrdLeave))
            ->assertOk()
            ->assertSee('href="'.route('hr.leave.show', $hrdLeave).'"', false);

        [$staff, $staffLeave] = ownApprovedLeave(UserRole::HR_STAFF);
        actingAs($staff, 'web');
        $this->get(route('leave-requests.show', $staffLeave))
            ->assertOk()
            ->assertDontSee('href="'.route('hr.leave.show', $staffLeave).'"', false);
    });
});
