<?php

use App\Models\OvertimeRequest;
use App\Models\User;
use App\Services\OvertimeApprovalService;

use function Pest\Laravel\actingAs;

// Hak SPV, status, dan pencatatan ada di OvertimeApprovalService (diuji di OvertimeApprovalServiceTest); di sini hanya kontrak endpoint.
function pendingOvertimeRow(): OvertimeRequest
{
    return OvertimeRequest::create([
        'user_id' => User::factory()->create()->id, 'overtime_date' => '2026-10-14', 'start_time' => '2026-10-14 17:00:00',
        'end_time' => '2026-10-14 19:00:00', 'duration_minutes' => 120, 'description' => 'Lembur',
        'status' => OvertimeRequest::STATUS_PENDING_SUPERVISOR,
    ]);
}

it('approves with one POST and passes a null note to the service when none is sent', function () {
    $supervisor = User::factory()->supervisor()->create();
    $this->mock(OvertimeApprovalService::class)->shouldReceive('decide')->once()
        ->withArgs(fn ($overtime, $actor, $decision, $note) => $actor->is($supervisor) && $decision === 'APPROVE' && $note === null);

    actingAs($supervisor)->post(route('overtime-approvals.approve', pendingOvertimeRow()))
        ->assertRedirect(route('overtime-approvals.index'))
        ->assertSessionHas('success');
});

it('treats a blank note as empty and keeps a note that is sent', function () {
    $supervisor = User::factory()->supervisor()->create();
    $this->mock(OvertimeApprovalService::class)->shouldReceive('decide')->twice()->andReturnUsing(function ($overtime, $actor, $decision, $note) {
        static $calls = [];
        $calls[] = $note;
        expect($note)->toBe(count($calls) === 1 ? null : 'Siap');
    });

    actingAs($supervisor)->post(route('overtime-approvals.approve', $overtime = pendingOvertimeRow()), ['approval_note' => '   ']);
    actingAs($supervisor)->post(route('overtime-approvals.approve', $overtime), ['approval_note' => 'Siap']);
});

it('rejects an approval note over 255 characters without calling the service', function () {
    $this->mock(OvertimeApprovalService::class)->shouldNotReceive('decide');

    actingAs(User::factory()->supervisor()->create())
        ->post(route('overtime-approvals.approve', pendingOvertimeRow()), ['approval_note' => str_repeat('a', 256)])
        ->assertSessionHasErrors('approval_note');
});

it('shows the server message when the approval is refused', function () {
    $this->mock(OvertimeApprovalService::class)->shouldReceive('decide')->once()->andThrow(new DomainException('Pengajuan sudah diproses atau dibatalkan.'));

    actingAs(User::factory()->supervisor()->create())->post(route('overtime-approvals.approve', pendingOvertimeRow()))
        ->assertSessionHas('error', 'Pengajuan sudah diproses atau dibatalkan.');
});

it('still requires a reason to reject', function () {
    $this->mock(OvertimeApprovalService::class)->shouldNotReceive('decide');

    actingAs(User::factory()->supervisor()->create())->post(route('overtime-approvals.reject', pendingOvertimeRow()))
        ->assertSessionHasErrors('rejection_note');
});
