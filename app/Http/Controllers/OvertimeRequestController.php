<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\BuildsOvertimeMasterRecap;
use App\Models\OvertimeRequest;
use App\Models\OvertimeRequestAttachment;
use App\Services\OvertimeEvidenceStorage;
use App\Services\OvertimeApprovalService;
use App\Services\OvertimeTimezone;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\HeaderUtils;

class OvertimeRequestController extends Controller
{
    use BuildsOvertimeMasterRecap;

    /**
     * Menampilkan daftar pengajuan lembur saya.
     */
    public function index(Request $request)
    {
        $userId = Auth::id();

        // Filter tanggal: input halaman ini (period=YYYY-MM, start_date/end_date) dipetakan ke resolveDateFilter() Master Lembur.
        $default = $this->resolveDateFilter(new Request);
        $text = fn (string $key) => is_string($v = $request->input($key)) ? trim($v) : '';
        $startDate = $text('start_date');
        $endDate = $text('end_date');
        if ($request->input('date_mode') === 'manual') {
            $filter = $startDate === '' || $endDate === ''
                ? ['mode' => 'manual', 'start' => null, 'end' => null, 'error' => 'Lengkapi tanggal awal dan tanggal akhir.'] + $default
                : $this->resolveDateFilter(new Request(['date_mode' => 'manual', 'overtime_date_range' => $startDate.' sampai '.$endDate]));
        } else {
            $params = ['date_mode' => $request->input('date_mode', 'period')];
            if ($request->has('period_month') || $request->has('period_year')) {
                $params += ['period_month' => $text('period_month'), 'period_year' => $text('period_year')];
            } elseif (($period = $text('period')) !== '') { // URL lama period=YYYY-MM
                [$params['period_year'], $params['period_month']] = array_pad(explode('-', $period, 2), 2, '');
            }
            $filter = $this->resolveDateFilter(new Request($params));
        }

        $query = OvertimeRequest::with(['attachments', 'approvalActions', 'user.overtimeApproverAssignment.supervisor', 'user.overtimeApproverAssignment.manager'])
            ->where('user_id', $userId);
        if ($filter['error'] !== null) {
            $query->whereRaw('1 = 0'); // input tidak valid: jangan melebarkan rentang
        } else {
            $query->whereDate('overtime_date', '>=', $filter['start']->toDateString())
                ->whereDate('overtime_date', '<=', $filter['end']->toDateString());
        }
        $overtimes = $query->orderByDesc('created_at')->paginate(20)->withQueryString();

        // Ringkasan Lembur Disetujui seluruh rentang (sebelum pagination), aturan sama dengan Master Lembur.
        $approvedSummary = $filter['error'] === null
            ? ($this->approvedRecap(null, $filter['start'], $filter['end'], $userId)->first() ?? ['weekdays' => 0, 'sunday' => 0, 'total' => 0])
            : null;

        // Pilihan tahun: tahun dari 24 periode terakhir s/d 1 periode ke depan dari periode berjalan, ditambah tahun terpilih.
        $current = Carbon::create($default['year'], $default['month'], 1);
        $yearOptions = collect([$current->copy()->subMonths(24)->year, $current->copy()->addMonth()->year, $filter['year']]);
        $yearOptions = range($yearOptions->max(), $yearOptions->min());
        $monthOptions = collect(range(1, 12))->mapWithKeys(fn ($m) => [$m => Carbon::create(2000, $m, 1)->translatedFormat('F')])->all();

        return view('overtime_requests.index', compact('overtimes', 'filter', 'approvedSummary', 'monthOptions', 'yearOptions', 'startDate', 'endDate'));
    }

    /**
     * Menampilkan detail pengajuan lembur milik pengguna yang sedang masuk.
     */
    public function show(OvertimeRequest $overtimeRequest)
    {
        if ((int) $overtimeRequest->user_id !== (int) Auth::id()) {
            return redirect()->route('overtime-requests.index')
                ->with('error', 'Anda tidak berhak melihat data pengajuan ini.');
        }

        $overtimeRequest->load([
            'attachments',
            'approvalActions',
            'user.overtimeApproverAssignment.supervisor',
            'user.overtimeApproverAssignment.manager',
        ]);

        return view('overtime_requests.show', ['overtime' => $overtimeRequest]);
    }

    /**
     * Form perubahan pengajuan lembur yang masih menunggu persetujuan SPV.
     */
    public function edit(OvertimeRequest $overtimeRequest)
    {
        if ((int) $overtimeRequest->user_id !== (int) Auth::id()) {
            return redirect()->route('overtime-requests.index')
                ->with('error', 'Anda tidak berhak mengubah data pengajuan ini.');
        }

        if ($overtimeRequest->status !== OvertimeRequest::STATUS_PENDING_SUPERVISOR) {
            return redirect()->route('overtime-requests.index')
                ->with('error', 'Pengajuan sudah diproses SPV, tidak dapat diubah.');
        }

        return view('overtime_requests.edit', [
            'overtime' => $overtimeRequest,
            'zoneLabel' => $overtimeRequest->zone_label ?: $this->zoneHint((int) $overtimeRequest->user_id, $overtimeRequest->overtime_date->toDateString()),
        ]);
    }

    /** Petunjuk zona pada form; zona final tetap ditentukan server saat disimpan. */
    private function zoneHint(int $userId, string $date): ?string
    {
        if (! OvertimeTimezone::columnReady()) {
            return null;
        }

        try {
            return OvertimeTimezone::label(OvertimeTimezone::resolveForNew($userId, $date));
        } catch (ValidationException) {
            return null;
        }
    }

    /**
     * Form pengajuan lembur baru.
     */
    public function create()
    {
        return view('overtime_requests.create', ['zoneLabel' => $this->zoneHint((int) Auth::id(), now()->toDateString())]);
    }

    /**
     * Simpan pengajuan lembur.
     */
    public function store(Request $request, OvertimeEvidenceStorage $evidenceStorage)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'overtime_date' => 'required|date',
            'start_time' => ['required', 'date_format:H:i', 'regex:/:(00|30)$/'],
            'end_time' => ['required', 'date_format:H:i', 'regex:/:(00|30)$/', 'different:start_time'],
            'break_duration_minutes' => 'nullable|integer|in:0,30,60,90,120,150,180,210,240,270,300',
            'description' => 'required|string|max:5000',
            'photos' => 'nullable|array|max:3',
            'photos.*' => 'file|mimes:jpg,jpeg,png,webp,heic,heif,pdf,doc,docx,xls,xlsx|max:8192',
        ], [
            'start_time.regex' => 'Menit jam lembur hanya boleh 00 atau 30.',
            'end_time.regex' => 'Menit jam lembur hanya boleh 00 atau 30.',
            'end_time.different' => 'Jam selesai lembur tidak boleh sama dengan jam mulai.',
            'break_duration_minutes.integer' => 'Durasi istirahat tidak valid.',
            'break_duration_minutes.in' => 'Durasi istirahat tidak valid.',
            'photos.max' => 'Maksimal 3 bukti pendukung per pengajuan.',
            'photos.*.max' => 'Ukuran tiap file bukti pendukung tidak boleh lebih dari 8 MB.',
            'photos.*.uploaded' => 'File gagal diunggah. Pastikan ukurannya tidak lebih dari 8 MB.',
            'photos.*.mimes' => 'Format file bukti pendukung tidak didukung.',
            'photos.*.file' => 'File bukti pendukung tidak valid.',
        ]);

        $durationMinutes = $this->calculateDurationMinutes($validated['start_time'], $validated['end_time']);
        $breakMinutes = (int) ($validated['break_duration_minutes'] ?? 0);
        $this->validateBreakDuration($breakMinutes, $durationMinutes, 'break_duration_minutes');

        // Zona ditentukan server (bukan input browser); snapshot hanya disimpan bila kolomnya sudah ada.
        $zone = OvertimeTimezone::columnReady()
            ? ['is_wita' => OvertimeTimezone::resolveForNew($user->id, Carbon::parse($validated['overtime_date'])->toDateString())]
            : [];

        $files = [];
        try {
            foreach ($request->file('photos', []) as $file) {
                $files[] = $evidenceStorage->store($file);
            }

            DB::transaction(function () use ($user, $validated, $durationMinutes, $breakMinutes, $files, $zone) {
                $overtime = OvertimeRequest::create($zone + [
                    'user_id' => $user->id,
                    'overtime_date' => $validated['overtime_date'],
                    'start_time' => $validated['start_time'],
                    'end_time' => $validated['end_time'],
                    'duration_minutes' => $durationMinutes,
                    'break_minutes' => $breakMinutes,
                    'description' => $validated['description'],
                    'status' => OvertimeRequest::STATUS_PENDING_SUPERVISOR,
                ]);
                foreach ($files as $file) {
                    $overtime->attachments()->create($file);
                }
            });
        } catch (\Throwable $exception) {
            foreach ($files as $file) {
                try {
                    $evidenceStorage->delete($file['file_path']);
                } catch (\Throwable $cleanupException) {
                    report($cleanupException);
                }
            }

            if ($exception instanceof ValidationException) {
                throw $exception;
            }

            report($exception);

            return back()->withInput()->with('error', 'Pengajuan atau bukti lembur gagal disimpan. Silakan coba lagi.');
        }

        return redirect()->route('overtime-requests.index')
            ->with('success', 'Pengajuan lembur berhasil dibuat.');
    }

    public function attachment(OvertimeRequest $overtimeRequest, OvertimeRequestAttachment $attachment, OvertimeEvidenceStorage $evidenceStorage)
    {
        abort_unless((int) $attachment->overtime_request_id === (int) $overtimeRequest->id, 404);
        abort_unless($overtimeRequest->canViewEvidence(Auth::user()), 403);
        abort_unless(Storage::disk('overtime_evidence')->exists($attachment->file_path), 404);

        $mime = in_array($attachment->mime_type, ['image/jpeg', 'application/pdf'], true)
            ? $attachment->mime_type : 'application/octet-stream';
        $name = basename(str_replace('\\', '/', $attachment->original_name)) ?: 'bukti';
        if ($mime === 'image/jpeg') {
            $name = pathinfo($name, PATHINFO_FILENAME).'.jpg';
        }
        $fallback = preg_replace('/[^a-zA-Z0-9._-]/', '_', $name) ?: 'bukti';
        $response = response($evidenceStorage->read($attachment->file_path), 200, [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
        ]);
        $response->headers->set('Content-Disposition', HeaderUtils::makeDisposition(
            $mime === 'application/octet-stream' ? 'attachment' : 'inline', $name, $fallback
        ));

        return $response;
    }
    public function update(Request $request, OvertimeRequest $overtimeRequest, OvertimeApprovalService $approvalService)
    {
        $user = Auth::user();
        $isOwner = (int) $user->id === (int) $overtimeRequest->user_id;

        $roleStr = strtoupper($user->role instanceof \App\Enums\UserRole ? $user->role->value : $user->role);
        $isHRD = in_array($roleStr, ['HRD', 'HR STAFF', 'MANAGER']);

        if (!$isOwner && !$isHRD) {
            return redirect()->back()->with('error', 'Anda tidak berhak mengubah data ini.');
        }

        if ($isOwner) {
            if ($overtimeRequest->status !== OvertimeRequest::STATUS_PENDING_SUPERVISOR) {
                return redirect()->back()->with('error', 'Pengajuan sudah diproses, tidak dapat diubah sendiri. Hubungi supervisor atau HRD untuk koreksi data.');
            }
        }

        $validated = $request->validate([
            'overtime_date' => 'required|date',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|different:start_time',
            'break_hours' => 'nullable|integer|min:0|max:23',
            'break_minutes' => 'nullable|integer|min:0|max:59',
            'description' => 'required|string|max:5000',
        ], [
            'end_time.different' => 'Jam selesai lembur tidak boleh sama dengan jam mulai.',
        ]);

        $durationMinutes = $this->calculateDurationMinutes($validated['start_time'], $validated['end_time']);
        $breakMinutes = $this->calculateBreakMinutes($validated);
        $this->validateBreakDuration($breakMinutes, $durationMinutes);

        // Snapshot zona yang sudah pasti dipertahankan selama tanggal sama; tanggal baru/zona belum ada ditentukan ulang oleh server.
        $date = Carbon::parse($validated['overtime_date'])->toDateString();
        $oldZone = OvertimeTimezone::columnReady() ? $overtimeRequest->getAttribute('is_wita') : null;
        $zone = [];
        $zoneChanged = false;
        if (OvertimeTimezone::columnReady()) {
            $newZone = ($oldZone !== null && $overtimeRequest->overtime_date->toDateString() === $date)
                ? (bool) $oldZone
                : OvertimeTimezone::resolveForNew((int) $overtimeRequest->user_id, $date);
            $zone = ['is_wita' => $newZone];
            $zoneChanged = $oldZone !== null && (bool) $oldZone !== $newZone;
        }

        try {
            $approvalService->locked($overtimeRequest, function ($locked) use ($isOwner, $user, $validated, $durationMinutes, $breakMinutes, $approvalService, $zone, $zoneChanged) {
                if ($isOwner && $locked->status !== OvertimeRequest::STATUS_PENDING_SUPERVISOR) {
                    throw new \DomainException('Pengajuan sudah diproses, tidak dapat diubah sendiri.');
                }
                $changed = $locked->overtime_date->format('Y-m-d') !== $validated['overtime_date']
                    || $locked->start_time->format('H:i') !== $validated['start_time']
                    || $locked->end_time->format('H:i') !== $validated['end_time']
                    || (int) ($locked->break_minutes ?? 0) !== $breakMinutes
                    || $locked->description !== $validated['description']
                    || $zoneChanged;
                if ($changed && $locked->status === OvertimeRequest::STATUS_PENDING_SUPERVISOR && $locked->currentApprovalActions()->contains('action', 'APPROVE')) {
                    if ($isOwner) {
                        throw new \DomainException('Pengajuan tidak dapat diubah setelah ada persetujuan.');
                    }
                    $approvalService->resetIfApproved($locked, $user);
                }
                $locked->update($zone + [
                    'overtime_date' => $validated['overtime_date'],
                    'start_time' => $validated['start_time'],
                    'end_time' => $validated['end_time'],
                    'duration_minutes' => $durationMinutes,
                    'break_minutes' => $breakMinutes,
                    'description' => $validated['description'],
                ]);
            });
        } catch (\DomainException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        $message = 'Data lembur berhasil diperbarui.';
        if ($zoneChanged) {
            $message .= ' Zona waktu jam lembur berubah menjadi '.OvertimeTimezone::label($zone['is_wita']).' mengikuti tanggal baru.';
        }

        if ($isOwner) {
            return redirect()->route('overtime-requests.index')
                ->with('success', $message);
        }

        return back()->with('success', $message);
    }

    private function calculateDurationMinutes(string $startTime, string $endTime): int
    {
        $start = Carbon::createFromFormat('Y-m-d H:i', '2000-01-01 '.$startTime);
        $end = Carbon::createFromFormat('Y-m-d H:i', '2000-01-01 '.$endTime);

        if ($end->lessThan($start)) {
            $end->addDay();
        }

        return $start->diffInMinutes($end);
    }

    private function calculateBreakMinutes(array $validated): int
    {
        return ((int) ($validated['break_hours'] ?? 0) * 60) + (int) ($validated['break_minutes'] ?? 0);
    }

    private function validateBreakDuration(int $breakMinutes, int $durationMinutes, string $field = 'break_hours'): void
    {
        if ($breakMinutes >= $durationMinutes) {
            throw ValidationException::withMessages([
                $field => 'Istirahat harus lebih singkat dari durasi lembur.',
            ]);
        }
    }

    public function destroy(Request $request, OvertimeRequest $overtimeRequest, OvertimeApprovalService $approvalService)
    {
        $user = Auth::user();
        $isOwner = (int) $user->id === (int) $overtimeRequest->user_id;
        $roleStr = strtoupper($user->role instanceof \App\Enums\UserRole ? $user->role->value : $user->role);
        $isHRD = in_array($roleStr, ['HRD', 'HR STAFF', 'MANAGER']);

        if (!$isOwner && !$isHRD) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Anda tidak berhak membatalkan pengajuan ini.'], 403);
            }
            return redirect()->back()->with('error', 'Anda tidak berhak menghapus data ini.');
        }

        // Owner hanya bisa hapus jika status masih pending supervisor
        if ($isOwner) {
             if ($overtimeRequest->status !== OvertimeRequest::STATUS_PENDING_SUPERVISOR) {
                if ($request->expectsJson()) {
                    return response()->json(['message' => 'Hanya pengajuan yang belum diproses atasan yang bisa dibatalkan.'], 422);
                }
                return back()->with('error', 'Hanya pengajuan yang belum diproses atasan yang bisa dibatalkan.');
            }
        }
        
        // Gagal validasi: JSON 422 untuk modal HR (AJAX), redirect dengan error untuk form biasa.
        $reason = $request->validate(...OvertimeApprovalService::noteRules('cancel_reason', 'Alasan pembatalan'))['cancel_reason'];

        // Update status to CANCELLED instead of deleting
        try {
            $approvalService->locked($overtimeRequest, function ($locked) use ($isOwner, $approvalService, $user, $reason) {
                if ($isOwner && $locked->status !== OvertimeRequest::STATUS_PENDING_SUPERVISOR) {
                    throw new \DomainException('Hanya pengajuan yang masih menunggu yang dapat dibatalkan.');
                }
                $approvalService->cancelLocked($locked, $user, $reason);
            });
        } catch (\DomainException $exception) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $exception->getMessage()], 422);
            }
            return back()->with('error', $exception->getMessage());
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Pengajuan lembur berhasil dibatalkan.']);
        }

        if ($isHRD && !$isOwner) return redirect()->route('hr.overtime-requests.master')->with('success', 'Pengajuan lembur berhasil dibatalkan oleh HRD.');
        return redirect()->route('overtime-requests.index')->with('success', 'Pengajuan lembur berhasil dibatalkan.');
    }
}
