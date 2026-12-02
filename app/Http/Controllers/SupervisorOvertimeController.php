<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\BuildsOvertimeMasterRecap;
use App\Models\OvertimeRequest;
use App\Services\OvertimeApprovalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SupervisorOvertimeController extends Controller
{
    use BuildsOvertimeMasterRecap;

    /**
     * Menampilkan rekap data lembur bawahan.
     */
    public function master(Request $request)
    {
        /** @var \App\Models\User $me */
        $me = Auth::user();

        // Batas bawahan langsung diterapkan lebih dulu pada riwayat dan rekap (sebelum pencarian, user_id, agregasi, pagination).
        $query = OvertimeRequest::with(['user.profile.pt', 'user.division'])
            ->whereHas('user', function ($q) use ($me) {
                $q->where('direct_supervisor_id', $me->id);
            })
            ->orderByDesc('created_at');

        // Pilihan karyawan tepat (klik nama di rekap) menggantikan pencarian teks.
        $userId = filter_var($request->input('user_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;

        // Filter tanggal: satu rentang efektif dipakai riwayat dan rekap. URL lama memakai date_range dengan separator " to ".
        $filter = $this->resolveDateFilter($request, 'date_range', [' to ']);
        if ($filter['error'] !== null) {
            $query->whereRaw('1 = 0'); // input eksplisit tidak valid: jangan melebarkan rentang
        } else {
            $query->whereDate('overtime_date', '>=', $filter['start']->toDateString())
                ->whereDate('overtime_date', '<=', $filter['end']->toDateString());
        }

        // Filter Status (hanya riwayat)
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Search Karyawan
        if ($userId) {
            $query->where('user_id', $userId);
        } elseif ($request->filled('q')) {
            $query->whereHas('user', function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->q . '%');
            });
        }

        $overtimes = $query->paginate(20);
        $approvedRecap = $filter['error'] === null && $filter['is_range']
            ? $this->approvedRecap($request->filled('q') ? (string) $request->q : null, $filter['start'], $filter['end'], $userId, (int) $me->id)
            : null;

        $statusOptions = [
            OvertimeRequest::STATUS_PENDING_SUPERVISOR,
            OvertimeRequest::STATUS_APPROVED_SUPERVISOR,
            OvertimeRequest::STATUS_REJECTED,
            OvertimeRequest::STATUS_CANCELLED,
        ];

        return view('supervisor.overtime_requests.master', [
            'overtimes' => $overtimes,
            'statusOptions' => $statusOptions,
            'approvedRecap' => $approvedRecap,
            'selectedUserId' => $userId,
            'overtimeDateRange' => $filter['manual'],
            'dateMode' => $filter['mode'],
            'periodMonth' => $filter['month'],
            'periodYear' => $filter['year'],
            'dateError' => $filter['error'],
            'dateFilterActive' => ! $filter['is_default'],
        ]);
    }

    /**
     * Menampilkan daftar pengajuan lembur bawahan (Satu Divisi & Satu PT)
     */
    public function index()
    {
        /** @var \App\Models\User $me */
        $me = Auth::user();
        
        $overtimes = OvertimeRequest::where('status', OvertimeRequest::STATUS_PENDING_SUPERVISOR)
            ->whereHas('user', function ($query) use ($me) {
                $query->where('direct_supervisor_id', $me->id);
            })
            ->with(['user.profile.pt', 'user.division'])
            ->orderByDesc('created_at')
            ->paginate(20);

        $subordinates = \App\Models\User::where('direct_supervisor_id', $me->id)
            ->with(['division', 'position'])
            ->orderBy('name')
            ->get();

        return view('supervisor.overtime_requests.index', compact('overtimes', 'subordinates'));
    }

    /**
     * Menampilkan detail pengajuan lembur.
     */
    public function show(OvertimeRequest $overtimeRequest)
    {
        $redirect = $this->authorizeSupervisor($overtimeRequest);
        if ($redirect) {
            return $redirect;
        }
        return view('supervisor.overtime_requests.show', compact('overtimeRequest'));
    }

    public function destroy(Request $request, OvertimeRequest $overtimeRequest, OvertimeApprovalService $service)
    {
        try {
            $service->locked($overtimeRequest, function ($locked) use ($service, $request) {
                abort_unless((int) $locked->user->direct_supervisor_id === (int) Auth::id(), 403);

                if (! in_array($locked->status, [OvertimeRequest::STATUS_PENDING_SUPERVISOR, OvertimeRequest::STATUS_APPROVED_SUPERVISOR, OvertimeRequest::STATUS_APPROVED_HRD], true)) {
                    throw new \DomainException('Pengajuan yang ditolak atau dibatalkan tidak dapat dibatalkan lagi.');
                }
                // Divalidasi setelah cek akses dan status; transaksi belum menulis apa pun bila gagal.
                $reason = $request->validate(...OvertimeApprovalService::noteRules('cancel_reason', 'Alasan pembatalan'))['cancel_reason'];

                $service->cancelLocked($locked, Auth::user(), $reason);
            });
        } catch (\DomainException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Pengajuan lembur berhasil dibatalkan.');
    }

    /**
     * Setujui pengajuan lembur.
     */
    public function approve(Request $request, OvertimeRequest $overtimeRequest, \App\Services\OvertimeApprovalService $service)
    {
        return app(OvertimeApprovalController::class)->approve($request, $overtimeRequest, $service);
    }

    /**
     * Tolak pengajuan lembur.
     */
    public function reject(Request $request, OvertimeRequest $overtimeRequest, \App\Services\OvertimeApprovalService $service)
    {
        return app(OvertimeApprovalController::class)->reject($request, $overtimeRequest, $service);
    }

    private function authorizeSupervisor(OvertimeRequest $overtime)
    {
        $me = Auth::user();
        if ($overtime->user->direct_supervisor_id !== $me->id) {
            return redirect()->back()->with('error', 'Akses Ditolak: Anda bukan atasan langsung karyawan ini.');
        }
        return null;
    }
}
