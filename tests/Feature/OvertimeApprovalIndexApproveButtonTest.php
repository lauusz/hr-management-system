<?php

use App\Models\OvertimeRequest;
use App\Models\User;
use Illuminate\Filesystem\Filesystem;
use Illuminate\View\Compilers\BladeCompiler;
use Illuminate\View\Concerns\ManagesLoops;
use Illuminate\View\Concerns\ManagesStacks;

use function Pest\Laravel\actingAs;

// Render daftar dengan model di memori: tabel approver tidak ada di skema test.
function renderOvertimeApprovalIndex(array $overtimes): string
{
    $overtimes = new \Illuminate\Pagination\LengthAwarePaginator($overtimes, count($overtimes), 20);
    $__env = new class
    {
        use ManagesLoops, ManagesStacks;

        protected $renderCount = 0;

        public function make($view, $data = [], $mergeData = [])
        {
            return new class
            {
                public function render()
                {
                    return '';
                }
            };
        }
    };
    $compiler = new BladeCompiler(new Filesystem, sys_get_temp_dir());
    $compiler->withoutComponentTags();
    $compiled = $compiler->compileString(file_get_contents('resources/views/overtime_approvals/index.blade.php'));
    ob_start();
    try {
        eval('?>'.$compiled);

        return ob_get_contents();
    } finally {
        ob_end_clean();
    }
}

function indexOvertime(int $supervisorId, string $status = OvertimeRequest::STATUS_PENDING_SUPERVISOR, array $actions = []): OvertimeRequest
{
    static $id = 0;
    $employee = (new User)->forceFill(['id' => 1, 'name' => 'Karyawan']);
    $employee->setRelation('overtimeApproverAssignment', (object) ['supervisor_id' => $supervisorId]);
    $overtime = new OvertimeRequest;
    $overtime->setDateFormat('Y-m-d H:i:s');
    $overtime->setRawAttributes([
        'id' => ++$id, 'user_id' => 1, 'status' => $status, 'overtime_date' => '2026-10-14',
        'start_time' => '2026-10-14 17:00:00', 'end_time' => '2026-10-14 19:00:00', 'duration_minutes' => 120,
        'created_at' => '2026-10-15 13:05:00',
    ]);
    $overtime->setRelation('user', $employee);
    $overtime->setRelation('approvalActions', collect($actions));

    return $overtime;
}

function approveForms(string $html): int
{
    return substr_count($html, 'data-apv-approve-form>');
}

it('offers Setujui next to the detail link only on pending requests assigned to the logged-in supervisor', function () {
    $me = User::factory()->supervisor()->create();
    actingAs($me);
    $done = [(object) ['approval_round' => 1, 'action' => 'APPROVE', 'decision_slot' => 'SUPERVISOR']];

    $html = renderOvertimeApprovalIndex([
        indexOvertime($me->id),
        indexOvertime($me->id + 1000),
        indexOvertime($me->id, OvertimeRequest::STATUS_APPROVED_SUPERVISOR, $done),
        indexOvertime($me->id, OvertimeRequest::STATUS_PENDING_SUPERVISOR, $done),
        indexOvertime($me->id, OvertimeRequest::STATUS_REJECTED),
    ]);

    expect(approveForms($html))->toBe(1)
        ->and(substr_count($html, 'class="apv-card-action"'))->toBe(5)
        ->and($html)->toContain('name="_token"');
});
