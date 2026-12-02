<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\BuildsOvertimeMasterRecap;
use App\Models\Attendance;
use App\Models\AttendanceEvent;
use App\Models\AttendanceLocation;
use App\Models\OvertimeRequest;
use App\Models\Position;
use App\Models\Pt;
use App\Models\WorkSchedule;
use App\Services\OvertimeTimezone;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class HrOvertimeController extends Controller
{
    use BuildsOvertimeMasterRecap;

    public function index()
    {
        return redirect()->route('hr.overtime-requests.master');
    }

    public function master(Request $request)
    {
        // Master Data: Tampilkan SEMUA request (History) dengan Filter
        $query = OvertimeRequest::with(['user.profile.pt', 'user.division', 'user.employeeShift.shift.days', 'user.overtimeApproverAssignment.supervisor', 'user.overtimeApproverAssignment.manager', 'approvalActions', 'supervisorApprover', 'hrdApprover'])
            ->orderByDesc('created_at');

        // Pilihan karyawan tepat (klik nama di rekap) menggantikan pencarian teks.
        $userId = filter_var($request->input('user_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;

        // Filter: Search User Name
        if ($userId) {
            $query->where('user_id', $userId);
        } elseif ($request->filled('q')) {
            $query->whereHas('user', function ($q) use ($request) {
                $q->where('name', 'like', '%'.$request->q.'%');
            });
        }

        // Filter: Status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter PT/Jabatan/Lokasi Absen: satu scope untuk riwayat, rekap per karyawan, dan ringkasan.
        $extra = [
            'pt_id' => filter_var($request->input('pt_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null,
            'position_id' => filter_var($request->input('position_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null,
            'work_location_id' => AttendanceLocation::workLocationReady()
                ? (filter_var($request->input('work_location_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null)
                : null,
        ];
        $scope = fn ($query) => $this->applyMasterFilters($query, $extra);
        $scope($query);

        // Filter tanggal: satu rentang efektif dihitung sekali dan dipakai tabel serta rekap.
        $filter = $this->resolveDateFilter($request);
        if ($filter['error'] !== null) {
            $query->whereRaw('1 = 0'); // input eksplisit tidak valid: jangan melebarkan rentang
        } else {
            $query->whereDate('overtime_date', '>=', $filter['start']->toDateString())
                ->whereDate('overtime_date', '<=', $filter['end']->toDateString());
        }

        $overtimes = $query->paginate(100)->withQueryString();
        // Rekap hanya untuk rentang valid dua tanggal; pencarian opsional memakai aturan yang sama dengan riwayat.
        $approvedRecap = $filter['error'] === null && $filter['is_range']
            ? $this->approvedRecap($request->filled('q') ? (string) $request->q : null, $filter['start'], $filter['end'], $userId, null, $scope)
            : null;
        // Ringkasan seluruh karyawan pada rentang aktif; tidak disaring q/user_id/status, ikut PT/Jabatan/Lokasi, dihitung sebelum pagination.
        $approvedSummary = $approvedRecap ? $this->approvedSummary($filter['start'], $filter['end'], $scope) : null;

        // Attendance matching untuk halaman yang ditampilkan
        $events = $this->pageAttendanceEvents($overtimes);
        $attendanceMap = $this->buildAttendanceMap($overtimes, $events);
        $workSchedules = $this->buildWorkScheduleMap($overtimes, $events);
        $recapData = [];
        foreach ($overtimes as $overtime) {
            $key = $overtime->user_id.'|'.$overtime->overtime_date->format('Y-m-d');
            $attendance = $attendanceMap[$key] ?? null;
            $recap = $this->computeRecapData($overtime, $attendance);
            $recap['clock_ins'] = $attendance && isset($attendance->clock_ins)
                ? $attendance->clock_ins
                : collect([$recap['clock_in']])->filter()->values();
            $recap['clock_outs'] = $attendance && isset($attendance->clock_outs)
                ? $attendance->clock_outs
                : collect([$recap['clock_out']])->filter()->values();
            $recap['work_schedule'] = $workSchedules[$key]['schedule'];
            $recap['work_location'] = $workSchedules[$key]['location'];
            $recapData[$overtime->id] = $recap;
        }

        // Data untuk Filter UI
        $statusOptions = [
            OvertimeRequest::STATUS_PENDING_SUPERVISOR,
            OvertimeRequest::STATUS_APPROVED_SUPERVISOR,
            OvertimeRequest::STATUS_REJECTED,
            OvertimeRequest::STATUS_CANCELLED,
        ];

        // Keep input values
        $q = $request->q;
        $selectedUserId = $userId;
        $status = $request->status;
        $overtimeDateRange = $filter['manual'];
        $dateMode = $filter['mode'];
        $periodMonth = $filter['month'];
        $periodYear = $filter['year'];
        $dateError = $filter['error'];
        $dateFilterActive = ! $filter['is_default'];
        $selectedPtId = $extra['pt_id'];
        $selectedPositionId = $extra['position_id'];
        $selectedLocation = $extra['work_location_id'];
        $ptOptions = Pt::orderBy('name')->get(['id', 'name']);
        $positionOptions = Position::orderBy('name')->get(['id', 'name']);
        // Pilihan dari Lokasi Absensi aktif, ditambah lokasi nonaktif yang masih dirujuk snapshot event agar riwayatnya
        // tetap bisa difilter; pencocokan memakai snapshot work_location_id pada event absensi.
        $locationOptions = AttendanceLocation::workLocationReady()
            ? AttendanceLocation::query()
                ->where(fn ($q) => $q->where('is_active', true)
                    ->orWhereIn('id', AttendanceEvent::query()->select('work_location_id')->whereNotNull('work_location_id')->distinct()))
                ->orderBy('name')
                ->get(['id', 'name', 'is_active'])
            : collect();

        return view('hr.overtime_requests.master', compact(
            'overtimes',
            'statusOptions',
            'q',
            'selectedUserId',
            'status',
            'overtimeDateRange',
            'dateMode',
            'periodMonth',
            'periodYear',
            'dateError',
            'dateFilterActive',
            'recapData',
            'approvedRecap',
            'approvedSummary',
            'selectedPtId',
            'selectedPositionId',
            'selectedLocation',
            'ptOptions',
            'positionOptions',
            'locationOptions'
        ));
    }

    /**
     * Filter PT, Jabatan, dan Lokasi Kerja (AND). Lokasi memakai EXISTS pada snapshot work_location_id event di tanggal kerja
     * yang sama, sehingga beberapa event yang cocok tidak menggandakan pengajuan; tanpa pilihan lokasi, pengajuan tanpa snapshot tetap masuk.
     */
    private function applyMasterFilters($query, array $filters): void
    {
        if ($filters['pt_id']) {
            $query->whereHas('user.profile', fn ($profile) => $profile->where('pt_id', $filters['pt_id']));
        }
        if ($filters['position_id']) {
            $query->whereHas('user', fn ($user) => $user->where('position_id', $filters['position_id']));
        }
        if ($filters['work_location_id'] !== null) {
            $query->whereExists(fn ($events) => $events->selectRaw('1')
                ->from('attendance_events')
                ->whereColumn('attendance_events.user_id', 'overtime_requests.user_id')
                ->whereColumn('attendance_events.work_date', 'overtime_requests.overtime_date')
                ->where('attendance_events.work_location_id', $filters['work_location_id']));
        }
    }

    /**
     * Total menit lembur Disetujui (Senin–Sabtu, Minggu, grand total) untuk semua karyawan pada rentang inklusif.
     */
    private function approvedSummary(Carbon $start, Carbon $end, callable $scope): array
    {
        $rows = OvertimeRequest::query()
            ->whereIn('status', [OvertimeRequest::STATUS_APPROVED_SUPERVISOR, OvertimeRequest::STATUS_APPROVED_HRD])
            ->whereDate('overtime_date', '>=', $start->toDateString())
            ->whereDate('overtime_date', '<=', $end->toDateString())
            ->tap($scope)
            ->get(['overtime_date', 'duration_minutes', 'break_minutes']);

        $sunday = $rows->filter(fn ($o) => $o->overtime_date->isSunday())->sum(fn ($o) => $o->working_duration_minutes);
        $weekdays = $rows->reject(fn ($o) => $o->overtime_date->isSunday())->sum(fn ($o) => $o->working_duration_minutes);

        return ['weekdays' => $weekdays, 'sunday' => $sunday, 'total' => $weekdays + $sunday];
    }

    public function show(Request $request, OvertimeRequest $overtimeRequest)
    {
        $overtimeRequest->load([
            'user.position',
            'user.division',
            'user.overtimeApproverAssignment.supervisor',
            'user.overtimeApproverAssignment.manager',
            'approvalActions',
            'attachments',
        ]);

        $view = $request->boolean('modal') ? 'hr.overtime_requests.detail-modal' : 'hr.overtime_requests.show';

        return view($view, compact('overtimeRequest'));
    }

    public function approve(Request $request, OvertimeRequest $overtimeRequest)
    {
        abort(404);
    }

    public function reject(Request $request, OvertimeRequest $overtimeRequest)
    {
        abort(404);
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    /**
     * Bangun mapping attendance berdasarkan user_id + date untuk page saat ini.
     * Hindari N+1 query.
     */
    /**
     * Event absensi (dikelompokkan per user) untuk karyawan dan tanggal pada halaman aktif, dalam satu query.
     */
    private function pageAttendanceEvents($overtimes): Collection
    {
        if ($overtimes->isEmpty()) {
            return collect();
        }

        $dates = $overtimes->pluck('overtime_date')->map(fn ($d) => $d->format('Y-m-d'));

        return AttendanceEvent::query()
            ->with(['attendanceShift', 'user.employeeShift.shift.days'])
            ->whereIn('user_id', $overtimes->pluck('user_id')->unique()->values()->all())
            ->whereBetween('occurred_at', [
                Carbon::parse($dates->min())->subDay()->startOfDay(),
                Carbon::parse($dates->max())->addDay()->endOfDay(),
            ])
            ->orderBy('user_id')
            ->orderBy('occurred_at')
            ->orderBy('id')
            ->get()
            ->groupBy('user_id');
    }

    /**
     * Jam kerja per user_id|overtime_date. Bila ada event pada tanggal kerja itu, ikuti Master Absensi
     * (snapshot Clock In pertama, atau Clock Out pertama, dengan fallback shift reguler); bila belum,
     * Jadwal Kerja aktif lalu shift reguler menurut hari kerja. Lokasi = work_location_name_snapshot dari event acuan
     * yang sama, atau dari Jadwal Kerja aktif bila belum ada event (shift reguler tidak memiliki lokasi).
     *
     * @return array<string, array{schedule: string, location: ?string}>
     */
    private function buildWorkScheduleMap($overtimes, Collection $events): array
    {
        if ($overtimes->isEmpty()) {
            return [];
        }

        $firstEvents = [];
        foreach ($events as $userEvents) {
            foreach ($userEvents as $event) {
                $slot = match ($event->event_type) {
                    AttendanceEvent::CLOCK_IN => 'in',
                    AttendanceEvent::CLOCK_OUT => 'out',
                    default => null,
                };
                if ($slot !== null) {
                    $firstEvents[$event->user_id.'|'.$this->absensiWorkDate($event)->toDateString()][$slot] ??= $event;
                }
            }
        }

        $dates = $overtimes->pluck('overtime_date')->map(fn ($d) => $d->format('Y-m-d'));
        $special = [];
        if (WorkSchedule::scheduleReadable()) {
            // Diurutkan id agar jadwal aktif terbaru pada tanggal yang sama menang.
            WorkSchedule::active()
                ->whereIn('user_id', $overtimes->pluck('user_id')->unique()->values()->all())
                ->whereDate('work_date', '>=', $dates->min())
                ->whereDate('work_date', '<=', $dates->max())
                ->orderBy('id')
                ->get()
                ->each(function (WorkSchedule $schedule) use (&$special) {
                    $special[$schedule->user_id.'|'.$schedule->work_date->toDateString()] = $schedule;
                });
        }

        $map = [];
        foreach ($overtimes as $overtime) {
            $date = $overtime->overtime_date;
            $key = $overtime->user_id.'|'.$date->format('Y-m-d');
            $days = $overtime->user?->employeeShift?->shift?->days;
            $snapshot = $firstEvents[$key]['in'] ?? $firstEvents[$key]['out'] ?? null;

            if ($snapshot) {
                $shiftDay = $days?->first(fn ($day) => (int) $day->day_of_week === $date->dayOfWeekIso && ! $day->is_holiday);
                $isHoliday = (bool) $snapshot->schedule_is_holiday;
                $start = $snapshot->shift_start_time ?? $shiftDay?->start_time;
                $end = $snapshot->shift_end_time ?? $shiftDay?->end_time;
                // Lokasi dari event acuan yang sama; kosong tetap kosong agar jadwal baru tidak mengisi ulang riwayat.
                $location = $snapshot->work_location_name_snapshot;
            } else {
                $row = $special[$key] ?? $days?->first(fn ($day) => (int) $day->day_of_week === $date->dayOfWeekIso);
                $isHoliday = (bool) $row?->is_holiday;
                $start = $row?->start_time;
                $end = $row?->end_time;
                $location = isset($special[$key]) ? $special[$key]->work_location_name_snapshot : null;
            }

            $map[$key] = [
                'schedule' => $isHoliday ? 'Libur' : ($start && $end ? substr($start, 0, 5).' - '.substr($end, 0, 5) : '—'),
                'location' => filled($location) ? $location : null,
            ];
        }

        return $map;
    }

    /** Sama dengan HRAttendanceController::workDateForEvent agar tanggal kerja cocok dengan Master Absensi. */
    private function absensiWorkDate(AttendanceEvent $event): Carbon
    {
        if ($event->work_date !== null) {
            return $event->work_date->copy()->startOfDay();
        }

        $workDate = $event->local_occurred_at->copy()->startOfDay();
        if (! ($event->is_overnight ?? $event->attendanceShift?->is_overnight)) {
            return $workDate;
        }

        $previousWorkDate = $workDate->copy()->subDay();
        $previousShiftDay = $event->user?->employeeShift?->shift?->days
            ->first(fn ($day) => (int) $day->day_of_week === $previousWorkDate->dayOfWeekIso && ! $day->is_holiday);

        if ($previousShiftDay?->is_overnight && $previousShiftDay->end_time
            && $event->occurred_at->format('H:i:s') <= $previousShiftDay->end_time) {
            return $previousWorkDate;
        }

        return $workDate;
    }

    private function buildAttendanceMap($overtimes, Collection $events): array
    {
        if ($overtimes->isEmpty()) {
            return [];
        }

        $userIds = $overtimes->pluck('user_id')->unique()->values()->all();
        $dates = $overtimes->pluck('overtime_date')->map(fn ($d) => $d->format('Y-m-d'))->unique()->values()->all();

        $attendances = Attendance::whereIn('user_id', $userIds)
            ->whereIn('date', $dates)
            ->get();

        $map = [];
        foreach ($attendances as $att) {
            $key = $att->user_id.'|'.$att->date->format('Y-m-d');
            $map[$key] = $att;
        }

        $dateLookup = array_fill_keys($dates, true);

        // Waktu disimpan sebagai waktu lokal event (sama dengan Master Absensi); instant absolutnya tidak berubah.
        $eventTimes = [];
        foreach ($events as $userEvents) {
            $openClockIn = null;
            $openDate = null;

            foreach ($userEvents as $event) {
                $ownDate = $event->work_date?->toDateString() ?? $event->local_occurred_at->toDateString();

                if ($event->event_type === AttendanceEvent::CLOCK_IN) {
                    $openClockIn = $event;
                    $openDate = $ownDate;
                    $workDate = $ownDate;
                    $side = 'clock_ins';
                } else {
                    // Clock Out hanya dikaitkan ke Clock In yang masih terbuka dalam 24 jam; selebihnya memakai tanggal kerjanya sendiri.
                    $workDate = $openClockIn && $openClockIn->occurred_at->diffInHours($event->occurred_at, true) <= 24 ? $openDate : $ownDate;
                    $side = 'clock_outs';
                    $openClockIn = null;
                }

                if (! isset($dateLookup[$workDate])) {
                    continue;
                }

                $key = $event->user_id.'|'.$workDate;
                $eventTimes[$key] ??= ['clock_ins' => collect(), 'clock_outs' => collect(), 'zones' => collect()];
                $eventTimes[$key][$side]->push($event->local_occurred_at);
                $eventTimes[$key]['zones']->push(OvertimeTimezone::eventZone($event));
            }
        }

        foreach ($eventTimes as $key => $times) {
            $legacyAttendance = $map[$key] ?? null;
            $clockIns = $times['clock_ins']->isNotEmpty()
                ? $times['clock_ins']
                : collect([$legacyAttendance?->clock_in_at])->filter();
            $clockOuts = $times['clock_outs']->isNotEmpty()
                ? $times['clock_outs']
                : collect([$legacyAttendance?->clock_out_at])->filter();
            $zones = $times['zones']->filter(fn ($zone) => $zone !== null)->unique();

            $map[$key] = (object) [
                'clock_in_at' => $clockIns->first(),
                'clock_out_at' => $clockOuts->last(),
                'clock_ins' => $clockIns,
                'clock_outs' => $clockOuts,
                // Bukti zona dari absensi; null bila tidak ada atau bertentangan.
                'event_is_wita' => $zones->count() === 1 ? $zones->first() : null,
            ];
        }

        return $map;
    }

    /**
     * Hitung data recap attendance matching untuk satu overtime request.
     *
     * Status matching:
     * 1. Cocok                 -> clock_out_at >= requested_end_at
     * 2. Kurang dari pengajuan -> clock_out_at < requested_end_at
     * 3. Belum clock out       -> attendance ada tapi clock_out_at null
     * 4. Tidak ada absensi     -> attendance tidak ditemukan
     */
    private function computeRecapData(OvertimeRequest $overtime, ?object $attendance): array
    {
        // Jam pengajuan adalah jam lokal zona lembur: snapshot pengajuan, atau bukti absensi untuk data lama.
        $stored = OvertimeTimezone::columnReady() ? $overtime->getAttribute('is_wita') : null;
        $isWita = $stored !== null ? (bool) $stored : ($attendance->event_is_wita ?? null);
        $zoneLabel = OvertimeTimezone::label($isWita);
        $timezone = $isWita === null ? null : OvertimeTimezone::zoneName($isWita);

        $requestedStart = $requestedEnd = null;
        if ($timezone !== null) {
            $date = $overtime->overtime_date->toDateString();
            $requestedStart = Carbon::parse($date.' '.$overtime->start_time->format('H:i:s'), $timezone);
            $requestedEnd = Carbon::parse($date.' '.$overtime->end_time->format('H:i:s'), $timezone);

            if ($requestedEnd->lt($requestedStart)) {
                $requestedEnd->addDay();
            }
        }

        if (! $attendance) {
            return [
                'requested_start' => $requestedStart,
                'requested_end' => $requestedEnd,
                'status' => 'Tidak ada absensi',
                'status_slug' => 'no_attendance',
                'status_color' => 'gray',
                'clock_in' => null,
                'clock_out' => null,
                'variance_minutes' => null,
                'zone_label' => $zoneLabel,
            ];
        }

        if (! $attendance->clock_out_at) {
            return [
                'requested_start' => $requestedStart,
                'requested_end' => $requestedEnd,
                'status' => 'Belum clock out',
                'status_slug' => 'missing_clock_out',
                'status_color' => 'yellow',
                'clock_in' => $attendance->clock_in_at,
                'clock_out' => null,
                'variance_minutes' => null,
                'zone_label' => $zoneLabel,
            ];
        }

        if ($timezone === null) {
            return [
                'requested_start' => null,
                'requested_end' => null,
                'status' => 'Zona waktu belum dapat dipastikan',
                'status_slug' => 'unknown_zone',
                'status_color' => 'gray',
                'clock_in' => $attendance->clock_in_at,
                'clock_out' => $attendance->clock_out_at,
                'variance_minutes' => null,
                'zone_label' => null,
            ];
        }

        $diffSeconds = $attendance->clock_out_at->timestamp - $requestedEnd->timestamp;
        $varianceMinutes = (int) round($diffSeconds / 60);

        if ($attendance->clock_out_at >= $requestedEnd) {
            return [
                'requested_start' => $requestedStart,
                'requested_end' => $requestedEnd,
                'status' => 'Cocok',
                'status_slug' => 'match',
                'status_color' => 'green',
                'clock_in' => $attendance->clock_in_at,
                'clock_out' => $attendance->clock_out_at,
                'variance_minutes' => $varianceMinutes,
                'zone_label' => $zoneLabel,
            ];
        }

        return [
            'requested_start' => $requestedStart,
            'requested_end' => $requestedEnd,
            'status' => 'Kurang dari pengajuan',
            'status_slug' => 'short',
            'status_color' => 'red',
            'clock_in' => $attendance->clock_in_at,
            'clock_out' => $attendance->clock_out_at,
            'variance_minutes' => $varianceMinutes,
            'zone_label' => $zoneLabel,
        ];
    }
}
