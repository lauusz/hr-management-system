<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\BuildsOvertimeMasterRecap;
use App\Models\AttendanceEvent;
use App\Models\AttendanceLocation;
use App\Models\EmployeeShift;
use App\Models\OfficeHoliday;
use App\Models\User;
use App\Models\WorkSchedule;
use App\Services\Attendance\AllowedAttendanceLocationResolver;
use App\Services\Attendance\AttendanceActionStateService;
use App\Services\Attendance\AttendanceHistoryService;
use App\Services\Image\ImageCompressor;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class AttendanceController extends Controller
{
    use BuildsOvertimeMasterRecap; // resolveDateFilter(): periode 26–25 WIB / rentang manual, dipakai bersama Master Lembur

    private const EVENT_COOLDOWN_MINUTES = 5;

    private const MAX_LOCATION_ACCURACY_METERS = 100;

    public function __construct(
        protected ImageCompressor $imageCompressor,
        protected AllowedAttendanceLocationResolver $allowedAttendanceLocationResolver,
        protected AttendanceHistoryService $attendanceHistoryService,
    ) {}

    public function dashboard()
    {
        $events = AttendanceEvent::query()
            ->with(['attendanceShift', 'user.employeeShift.shift'])
            ->where('user_id', Auth::id())
            ->whereBetween('occurred_at', [now()->startOfDay()->subHour(), now()->endOfDay()])
            ->latest('occurred_at')
            ->get()
            ->filter(fn (AttendanceEvent $event) => $event->local_occurred_at->toDateString() === now($event->attendanceTimezone())->toDateString());

        $latestAttendanceEvent = AttendanceEvent::query()
            ->with(['attendanceShift', 'user.employeeShift.shift'])
            ->where('user_id', Auth::id())
            ->latest('occurred_at')
            ->first();

        return view('attendance.dashboard', [
            'events' => $events,
            'latestAttendanceEvent' => $latestAttendanceEvent,
            'actionState' => app(AttendanceActionStateService::class)->resolve(Auth::id()),
            'attendance' => null,
            'activeAttendance' => null,
            'activeAttendanceEndAt' => null,
            'previousIncompleteAttendance' => null,
        ]);
    }

    public function history(Request $request)
    {
        $userId = Auth::id();

        // Filter: Periode Cut-off (period_month/period_year = bulan akhir periode) atau Rentang Tanggal (start_date/end_date).
        // Tautan lama date_start/date_end diperlakukan sebagai rentang manual.
        $default = $this->resolveDateFilter(new Request);
        $text = fn (string $key) => is_string($v = $request->query($key)) ? trim($v) : '';
        $mode = $request->query('date_mode');
        $startDate = $text('start_date');
        $endDate = $text('end_date');
        if ($mode === null && ($request->has('date_start') || $request->has('date_end'))) {
            [$mode, $startDate, $endDate] = ['manual', $text('date_start'), $text('date_end')];
        }

        if ($mode === 'manual') {
            $filter = $startDate === '' || $endDate === ''
                ? ['mode' => 'manual', 'start' => null, 'end' => null, 'error' => 'Lengkapi tanggal awal dan tanggal akhir.'] + $default
                : $this->resolveDateFilter(new Request(['date_mode' => 'manual', 'overtime_date_range' => $startDate.' sampai '.$endDate]));
        } else {
            $filter = $this->resolveDateFilter(new Request(array_filter([
                'date_mode' => $mode ?? 'period',
                'period_month' => $request->has('period_month') ? $text('period_month') : null,
                'period_year' => $request->has('period_year') ? $text('period_year') : null,
            ], fn ($v) => $v !== null)));
        }

        if ($filter['error'] !== null) {
            $filter['error'] = str_replace('Tanggal lembur', 'Tanggal', $filter['error']); // pesan bersama Master Lembur
        }

        // Riwayat per tanggal kerja (Clock Out lewat tengah malam tetap di sesi shift asal); input tidak valid = daftar kosong.
        $sessions = $filter['error'] === null
            ? $this->attendanceHistoryService->getHistory($userId, $filter['start'], $filter['end'])
            : collect();

        $current = Carbon::create($default['year'], $default['month'], 1);
        $years = collect([$current->copy()->subMonths(24)->year, $current->copy()->addMonth()->year, $filter['year']]);

        return view('attendance.history', [
            'sessions' => $sessions,
            'filter' => $filter,
            'isDefaultFilter' => $filter['error'] === null && $filter['mode'] === 'period' && $filter['is_default'],
            'startDate' => $startDate,
            'endDate' => $endDate,
            'monthOptions' => collect(range(1, 12))->mapWithKeys(fn ($m) => [$m => Carbon::create(2000, $m, 1)->translatedFormat('F')])->all(),
            'yearOptions' => range($years->max(), $years->min()),
        ]);
    }

    public function showClockInForm()
    {
        return view('attendance.clock_in', [
            'windowKey' => app(AttendanceActionStateService::class)->windowKey(Auth::id()),
            'officeHoliday' => $this->activeOfficeHoliday(),
            ...$this->flexibleAttendanceContext(),
        ]);
    }

    public function showClockOutForm()
    {
        return view('attendance.clock_out', [
            'attendance' => null,
            'windowKey' => app(AttendanceActionStateService::class)->windowKey(Auth::id()),
            ...$this->flexibleAttendanceContext(),
        ]);
    }

    public function remoteIndex()
    {
        $events = AttendanceEvent::query()
            ->with(['attendanceShift', 'user.employeeShift.shift'])
            ->where('user_id', Auth::id())
            ->where('type', 'DINAS_LUAR')
            ->latest('occurred_at')
            ->limit(10)
            ->get();

        return view('attendance.remote.index', [
            'events' => $events,
            'history' => $events,
            'todayAttendance' => null,
            'activeAttendance' => null,
            'activeRemoteAttendance' => null,
            'previousIncompleteAttendance' => null,
        ]);
    }

    public function remoteClockIn(Request $request)
    {
        return $this->recordEvent($request, AttendanceEvent::CLOCK_IN, true);
    }

    public function remotePurpose()
    {
        return view('attendance.remote.purpose');
    }

    public function remotePhoto()
    {
        return view('attendance.remote.photo', [
            'mode' => 'in',
            'officeHoliday' => $this->activeOfficeHoliday(),
        ]);
    }

    public function showRemoteClockOutForm()
    {
        return view('attendance.remote.photo', ['mode' => 'out']);
    }

    public function remoteClockOut(Request $request)
    {
        return $this->recordEvent($request, AttendanceEvent::CLOCK_OUT, true);
    }

    public function clockIn(Request $request)
    {
        return $this->recordEvent($request, AttendanceEvent::CLOCK_IN);
    }

    public function clockOut(Request $request)
    {
        return $this->recordEvent($request, AttendanceEvent::CLOCK_OUT);
    }

    private function recordEvent(Request $request, string $eventType, bool $isRemote = false)
    {
        $request->validate([
            'photo' => ['required', 'image', 'max:8192'],
            'lat' => ['required', 'numeric'],
            'lng' => ['required', 'numeric'],
            'accuracy' => ['required', 'numeric', 'min:0', 'max:'.self::MAX_LOCATION_ACCURACY_METERS],
            'notes' => $isRemote && $eventType === AttendanceEvent::CLOCK_IN ? ['required', 'string'] : ['nullable', 'string'],
            'window_key' => ['nullable', 'string'],
        ], [
            'accuracy.required' => 'Aktifkan Lokasi Presisi sebelum melakukan presensi.',
            'accuracy.max' => 'Akurasi lokasi terlalu lemah. Aktifkan Lokasi Presisi, lalu coba lagi.',
        ]);

        $user = Auth::user();
        $photoPath = null;

        // Satu hasil jendela untuk validasi dan penyimpanan: formulir terikat shift + tanggal kerja saat dibuka (klien lama tanpa
        // window_key dilewati), dan Clock In ganda/di luar jendela selalu ditolak. Fallback (libur) tetap dua tombol.
        $states = app(AttendanceActionStateService::class);
        $now = now();
        $state = $states->resolve($user->id, $now);
        // Fallback (libur/tanpa jadwal) memakai alur tanggal existing, bukan jendela terdekat.
        $targetWorkDate = $state['mode'] === 'fallback' ? null : $states->windowWorkDate($user->id, $now);
        // Clock In reguler terjadwal: boleh berulang di dalam jendela, selalu ditolak di luarnya (dengan atau tanpa window_key) dan tanpa cooldown.
        $windowedClockIn = ! $isRemote && $eventType === AttendanceEvent::CLOCK_IN && $state['mode'] !== 'fallback';
        if ($state['mode'] !== 'fallback') {
            $bound = $request->filled('window_key');
            $keyStale = $bound && (string) $request->input('window_key') !== $states->windowKey($user->id, $now);
            $wrongAction = $windowedClockIn
                ? $state['action'] !== 'clock_in'
                : $bound && $state['action'] !== null && $state['action'] !== strtolower($eventType);
            if ($keyStale || $wrongAction) {
                return response()->json(['message' => 'Jadwal presensi berubah. Muat ulang halaman dan coba lagi.'], 409);
            }
        }

        if (! $windowedClockIn && $cooldownEvent = $this->blockingEvent($user->id, $eventType, $isRemote, now())) {
            return $this->cooldownResponse($cooldownEvent);
        }

        try {
            $employeeShift = EmployeeShift::with($this->employeeShiftRelations(true))
                ->where('user_id', $user->id)
                ->first();

            if (! $employeeShift || ! $employeeShift->shift) {
                return response()->json(['message' => 'Jadwal shift belum diatur. Hubungi HR.'], 400);
            }

            $hasTimezoneSnapshot = Schema::hasColumn('attendance_events', 'is_wita');
            if ($employeeShift->shift->is_wita && ! $hasTimezoneSnapshot) {
                return response()->json(['message' => 'Pembaruan absensi belum tersedia. Hubungi HR atau IT.'], 503);
            }

            foreach (['work_date', 'attendance_shift_id', 'shift_start_time', 'shift_end_time', 'is_overnight', 'attendance_location_scope'] as $column) {
                if (! Schema::hasColumn('attendance_events', $column)) {
                    return response()->json(['message' => 'Pembaruan absensi belum tersedia. Hubungi HR atau IT.'], 503);
                }
            }

            if (! $isRemote && (! Schema::hasColumn('attendance_events', 'is_flexible') || ! Schema::hasColumn('attendance_events', 'is_outside_reference_location'))) {
                return response()->json(['message' => 'Pembaruan absensi belum tersedia. Hubungi HR atau IT.'], 503);
            }

            // Waktu yang sama dengan validasi jendela, agar event terikat pada jendela yang diperiksa.
            $occurredAt = $now;
            $shiftSnapshot = $this->attendanceShiftSnapshot($employeeShift, $occurredAt, $targetWorkDate);

            $matchedLocation = null;
            $distance = 0;
            $isFlexibleEvent = ! $isRemote && $employeeShift->is_flexible;
            $isOutsideReferenceLocation = null;
            $referenceLocationIds = [];

            if (! $isRemote) {
                $locations = $this->scheduleLocations($employeeShift);
                if ($locations->isEmpty()) {
                    return response()->json([
                        'message' => $isFlexibleEvent
                            ? 'Lokasi absen Fleksibel belum diatur. Hubungi HR.'
                            : 'Lokasi kantor belum diatur.',
                    ], 400);
                }

                $match = $this->allowedAttendanceLocationResolver->resolve($locations, (float) $request->lat, (float) $request->lng);
                if ($match === null) {
                    if ($isFlexibleEvent) {
                        if (trim((string) $request->notes) === '') {
                            $action = $eventType === AttendanceEvent::CLOCK_IN ? 'Clock In' : 'Clock Out';
                            $message = "Alasan {$action} di luar lokasi absen wajib diisi.";

                            return response()->json(['message' => $message, 'errors' => ['notes' => [$message]]], 422);
                        }

                        $isOutsideReferenceLocation = true;
                        $referenceLocationIds = $locations->pluck('id')->sort()->values()->all();
                    } else {
                        $nearest = $this->allowedAttendanceLocationResolver->nearest($locations, (float) $request->lat, (float) $request->lng);
                        $action = $eventType === AttendanceEvent::CLOCK_IN ? 'berada di luar radius kantor' : 'harus berada di kantor untuk melakukan presensi keluar';

                        return response()->json(['message' => "Anda {$action} ({$nearest['distance']} m)."], 400);
                    }
                } else {
                    $matchedLocation = $match['location'];
                    $distance = $match['distance'];

                    if ($isFlexibleEvent) {
                        $isOutsideReferenceLocation = false;
                        $referenceLocationIds = $locations->pluck('id')->sort()->values()->all();
                    }
                }
            }

            $folder = $isRemote ? 'remote_photos' : 'attendance_photos';
            $prefix = $isRemote
                ? ($eventType === AttendanceEvent::CLOCK_IN ? 'remote_in_' : 'remote_out_')
                : ($eventType === AttendanceEvent::CLOCK_IN ? 'att_in_' : 'att_out_');
            $photoPath = $this->imageCompressor->compressAndStore($request->file('photo'), 'photo', $folder, $prefix);

            $recordedEvent = DB::transaction(function () use ($user, $eventType, $isRemote, $targetWorkDate, $windowedClockIn, $states, $employeeShift, $matchedLocation, $photoPath, $request, $distance, $isFlexibleEvent, $isOutsideReferenceLocation, $referenceLocationIds, $occurredAt, $shiftSnapshot, $hasTimezoneSnapshot) {
                User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
                $eventIsWita = (bool) ($shiftSnapshot['schedule_is_wita'] ?? $employeeShift->shift->is_wita);

                if ($windowedClockIn) {
                    // Periksa ulang jendela setelah kunci pengguna: jadwal berubah atau pengiriman bersamaan tidak boleh lolos.
                    if ($states->currentAction($user->id, $occurredAt) !== 'clock_in' || $states->windowWorkDate($user->id, $occurredAt) !== $targetWorkDate) {
                        return ['is_cooldown' => false, 'is_schedule_changed' => true];
                    }
                } elseif ($cooldownEvent = $this->blockingEvent($user->id, $eventType, $isRemote, $occurredAt)) {
                    return ['event' => $cooldownEvent, 'is_cooldown' => true];
                }

                if ($eventType === AttendanceEvent::CLOCK_OUT) {
                    // Shift yang masih menunggu Clock Out (termasuk lembur lewat tengah malam) menjadi acuan tanggal kerja.
                    // Clock Out ulang mewarisi snapshot/tanggal kerja dari Clock Out terakhir shift yang sama.
                    $pairedClockIn = app(AttendanceActionStateService::class)->clockOutTarget($user->id, $occurredAt)
                        ?? ($isRemote ? null : app(AttendanceActionStateService::class)->reClockOut($user->id, $occurredAt)['anchor'] ?? null);

                    if (! $pairedClockIn) {
                        $previousEvent = AttendanceEvent::query()
                            ->where('user_id', $user->id)
                            ->latest('occurred_at')
                            ->latest('id')
                            ->first();

                        if ($previousEvent?->event_type === AttendanceEvent::CLOCK_IN
                            && $this->canPairWithClockIn($previousEvent, $occurredAt, $employeeShift)) {
                            $pairedClockIn = $previousEvent;
                        }
                    }

                    if ($pairedClockIn) {
                        $shiftSnapshot = $this->clockOutShiftSnapshot($pairedClockIn, $employeeShift);
                        $eventIsWita = $pairedClockIn->is_wita ?? $eventIsWita;
                    }
                }

                $currentShift = EmployeeShift::with($this->employeeShiftRelations(true))
                    ->where('user_id', $user->id)
                    ->lockForUpdate()
                    ->first();
                if (! $currentShift || $currentShift->id !== $employeeShift->id || $currentShift->shift_id !== $employeeShift->shift_id || $currentShift->is_flexible !== $employeeShift->is_flexible || (bool) $currentShift->shift?->is_wita !== (bool) $employeeShift->shift->is_wita) {
                    return ['is_cooldown' => false, 'is_schedule_changed' => true];
                }
                if ($eventType === AttendanceEvent::CLOCK_IN) {
                    $shiftSnapshot = $this->attendanceShiftSnapshot($currentShift, $occurredAt, $targetWorkDate);
                    $eventIsWita = (bool) ($shiftSnapshot['schedule_is_wita'] ?? $currentShift->shift->is_wita);
                }
                if ($shiftSnapshot['schedule_incomplete'] ?? false) {
                    return ['is_cooldown' => false, 'is_schedule_incomplete' => true];
                }
                if ($eventIsWita && ! $hasTimezoneSnapshot) {
                    return ['is_cooldown' => false, 'is_schedule_changed' => true];
                }
                unset($shiftSnapshot['schedule_is_wita']);

                if (! $isRemote) {
                    if ($isFlexibleEvent) {
                        $currentLocations = $this->scheduleLocations($currentShift);
                        $currentMatch = $currentLocations->isEmpty()
                            ? null
                            : $this->allowedAttendanceLocationResolver->resolve($currentLocations, (float) $request->lat, (float) $request->lng);
                        $currentReferenceLocationIds = $currentLocations->pluck('id')->sort()->values()->all();

                        if ($currentLocations->isEmpty()
                            || $currentReferenceLocationIds !== $referenceLocationIds
                            || ($currentMatch !== null ? $currentMatch['location']->id : null) !== ($matchedLocation?->id)
                            || ($currentMatch === null) !== $isOutsideReferenceLocation) {
                            return ['is_cooldown' => false, 'is_schedule_changed' => true];
                        }
                    }
                }

                return [
                    'event' => AttendanceEvent::query()->create([
                        'user_id' => $user->id,
                        'event_type' => $eventType,
                        'type' => $isRemote ? 'DINAS_LUAR' : 'WFO',
                        'occurred_at' => $occurredAt,
                        ...($hasTimezoneSnapshot ? ['is_wita' => $eventIsWita] : []),
                        ...$shiftSnapshot,
                        'location_id' => $isRemote ? null : $matchedLocation?->id,
                        'photo' => $photoPath,
                        'latitude' => $request->lat,
                        'longitude' => $request->lng,
                        'distance_m' => $distance,
                        'approval_status' => 'PENDING',
                        'notes' => $request->notes,
                        ...($isRemote ? [] : [
                            'is_flexible' => $employeeShift->is_flexible,
                            'is_outside_reference_location' => $employeeShift->is_flexible ? $isOutsideReferenceLocation : null,
                        ]),
                    ]),
                    'is_cooldown' => false,
                ];
            });

            if ($recordedEvent['is_cooldown']) {
                Storage::disk('public')->delete($photoPath);

                return $this->cooldownResponse($recordedEvent['event']);
            }

            if ($recordedEvent['is_schedule_changed'] ?? false) {
                Storage::disk('public')->delete($photoPath);

                return response()->json(['message' => 'Jadwal presensi berubah. Muat ulang halaman dan coba lagi.'], 409);
            }

            if ($recordedEvent['is_schedule_incomplete'] ?? false) {
                Storage::disk('public')->delete($photoPath);

                return response()->json(['message' => 'Pembaruan jadwal presensi belum lengkap. Hubungi HR atau IT.'], 503);
            }

            $event = $recordedEvent['event'];

            return response()->json([
                'message' => $eventType === AttendanceEvent::CLOCK_IN ? 'Presensi masuk berhasil.' : 'Presensi keluar berhasil.',
                'data' => $event,
            ]);
        } catch (\Exception $e) {
            if ($photoPath !== null) {
                Storage::disk('public')->delete($photoPath);
            }

            Log::error("Attendance event {$eventType} error for user {$user->id}: ".$e->getMessage());

            return response()->json([
                'message' => $eventType === AttendanceEvent::CLOCK_IN ? 'Presensi masuk gagal. Silakan coba lagi.' : 'Presensi keluar gagal. Silakan coba lagi.',
            ], 500);
        }
    }

    private function activeOfficeHoliday(): ?OfficeHoliday
    {
        $employeeShift = EmployeeShift::with($this->employeeShiftRelations(true))->where('user_id', Auth::id())->first();
        $snapshot = $employeeShift?->shift ? $this->attendanceShiftSnapshot($employeeShift, now()) : [];
        $timezone = ($snapshot['schedule_is_wita'] ?? $employeeShift?->shift?->is_wita) ? 'Asia/Makassar' : 'Asia/Jakarta';

        return OfficeHoliday::query()
            ->whereDate('holiday_date', now($timezone)->toDateString())
            ->where('is_active', true)
            ->first();
    }

    /**
     * Untuk Clock Out ulang, pakai jeda yang sama dengan tombol. Aksi lain memakai jeda absensi reguler.
     */
    private function blockingEvent(int $userId, string $eventType, bool $isRemote, Carbon $now): ?AttendanceEvent
    {
        if ($eventType === AttendanceEvent::CLOCK_OUT && ! $isRemote
            && ($re = app(AttendanceActionStateService::class)->reClockOut($userId, $now))) {
            return $now->lt($re['enable_at']) ? $re['anchor'] : null;
        }

        return $this->activeCooldownEvent($userId);
    }

    private function activeCooldownEvent(int $userId): ?AttendanceEvent
    {
        return AttendanceEvent::query()
            ->where('user_id', $userId)
            ->where('occurred_at', '>', now()->subMinutes(self::EVENT_COOLDOWN_MINUTES))
            ->latest('occurred_at')
            ->first();
    }

    private function cooldownResponse(AttendanceEvent $event)
    {
        $label = $event->event_type === AttendanceEvent::CLOCK_IN ? 'Clock In' : 'Clock Out';

        return response()->json([
            'code' => 'attendance_cooldown',
            'message' => "Anda sudah {$label} pada pukul {$event->local_occurred_at->format('H:i')}.",
        ], 429);
    }

    /**
     * @return array<int, string>
     */
    private function employeeShiftRelations(bool $withShift = false): array
    {
        $relations = ['location'];

        if ($withShift) {
            $relations[] = 'shift.days';
        }

        if ($this->hasLocationAssignmentsTable()) {
            $relations[] = 'locations';
        }

        return $relations;
    }

    /**
     * @return array{work_date: string, attendance_shift_id: int, shift_start_time: ?string, shift_end_time: ?string, is_overnight: bool, attendance_location_scope: string}
     */
    private function attendanceShiftSnapshot(EmployeeShift $employeeShift, Carbon $occurredAt, ?string $forcedWorkDate = null): array
    {
        $specialPrevious = false;
        $incompleteForUser = Schema::hasTable('employee_work_schedules') && ! WorkSchedule::scheduleReadable()
            && Schema::hasColumn('employee_work_schedules', 'user_id')
            && WorkSchedule::active()->where('user_id', $employeeShift->user_id)->exists();
        if (WorkSchedule::scheduleReadable()) {
            $dates = collect(['Asia/Jakarta', 'Asia/Makassar'])->map(fn ($zone) => $occurredAt->copy()->timezone($zone)->toDateString())->when($forcedWorkDate, fn ($c) => $c->push($forcedWorkDate))->unique();
            $previousDates = $dates->map(fn ($date) => Carbon::parse($date)->subDay()->toDateString());
            $schedules = WorkSchedule::active()->where('user_id', $employeeShift->user_id)->whereIn('work_date', $dates->concat($previousDates)->unique())->get();
            $previous = $schedules->first(function ($item) use ($occurredAt) {
                $local = $occurredAt->copy()->timezone($item->is_wita ? 'Asia/Makassar' : 'Asia/Jakarta');
                return $item->work_date->toDateString() === $local->copy()->subDay()->toDateString();
            });
            $specialPrevious = $previous !== null;
            $regularLocal = $occurredAt->copy()->timezone($employeeShift->shift?->is_wita ? 'Asia/Makassar' : 'Asia/Jakarta');
            $regularPreviousDay = $employeeShift->shift?->days->first(fn ($day) => (int) $day->day_of_week === $regularLocal->copy()->subDay()->dayOfWeekIso && ! $day->is_holiday);
            $regularPreviousActive = ! $specialPrevious && $regularPreviousDay?->is_overnight && $regularPreviousDay->end_time && $regularLocal->format('H:i:s') <= $regularPreviousDay->end_time;
            $schedule = $forcedWorkDate ? $schedules->first(fn ($item) => $item->work_date->toDateString() === $forcedWorkDate) : ($previous && ! $previous->is_holiday && $previous->is_overnight && $previous->end_time
                && $occurredAt->copy()->timezone($previous->is_wita ? 'Asia/Makassar' : 'Asia/Jakarta')->format('H:i:s') <= $previous->end_time
                ? $previous
                : ($regularPreviousActive ? null : $schedules->first(fn ($item) => $item->work_date->toDateString() === $occurredAt->copy()->timezone($item->is_wita ? 'Asia/Makassar' : 'Asia/Jakarta')->toDateString())));
            if ($schedule) {
                $snapshot = [
                    'work_date' => $schedule->work_date->toDateString(),
                    'attendance_shift_id' => $schedule->shift_id,
                    'shift_start_time' => $schedule->start_time,
                    'shift_end_time' => $schedule->end_time,
                    'is_overnight' => $schedule->is_overnight,
                    'schedule_is_wita' => $schedule->is_wita,
                    'attendance_location_scope' => $this->attendanceLocationScope($employeeShift),
                ];
                if (AttendanceLocation::workLocationReady()) {
                    // Nama dari snapshot jadwal harian, bukan master, agar perubahan nama master tidak mengubah riwayat.
                    $snapshot['work_location_id'] = $schedule->work_location_id;
                    $snapshot['work_location_name_snapshot'] = $schedule->work_location_name_snapshot;
                }
                if (! Schema::hasColumns('attendance_events', ['shift_name_snapshot', 'schedule_is_holiday', 'is_wita'])) {
                    $snapshot['schedule_incomplete'] = true;
                } else {
                    $snapshot['shift_name_snapshot'] = $schedule->shift_name;
                    $snapshot['schedule_is_holiday'] = $schedule->is_holiday;
                }

                return $snapshot;
            }
        }
        $occurredAt = $occurredAt->copy()->timezone($employeeShift->shift?->is_wita ? 'Asia/Makassar' : 'Asia/Jakarta');
        $workDate = $forcedWorkDate ? Carbon::parse($forcedWorkDate, $occurredAt->timezone)->startOfDay() : $occurredAt->copy()->startOfDay();
        $shiftDay = $employeeShift->shift?->days
            ->first(fn ($day) => (int) $day->day_of_week === $workDate->dayOfWeekIso && ! $day->is_holiday);
        $previousWorkDate = $workDate->copy()->subDay();
        $previousShiftDay = $employeeShift->shift?->days
            ->first(fn ($day) => (int) $day->day_of_week === $previousWorkDate->dayOfWeekIso && ! $day->is_holiday);

        if (! $forcedWorkDate && ! $specialPrevious && $previousShiftDay?->is_overnight && $previousShiftDay->end_time
            && $occurredAt->format('H:i:s') <= $previousShiftDay->end_time) {
            $workDate = $previousWorkDate;
            $shiftDay = $previousShiftDay;
        }

        $snapshot = [
            'work_date' => $workDate->toDateString(),
            'attendance_shift_id' => $employeeShift->shift_id,
            'shift_start_time' => $shiftDay?->start_time,
            'shift_end_time' => $shiftDay?->end_time,
            'is_overnight' => (bool) $shiftDay?->is_overnight,
            'attendance_location_scope' => $this->attendanceLocationScope($employeeShift),
        ];
        if ($incompleteForUser) {
            $snapshot['schedule_incomplete'] = true;
        }

        return $snapshot;
    }

    private function canPairWithClockIn(AttendanceEvent $clockIn, Carbon $occurredAt, EmployeeShift $employeeShift): bool
    {
        $timezone = $clockIn->attendanceTimezone();
        $localClockIn = $clockIn->occurred_at->copy()->timezone($timezone);
        $localOccurredAt = $occurredAt->copy()->timezone($timezone);
        $isOvernight = (bool) ($clockIn->is_overnight ?? $employeeShift->shift?->is_overnight);

        if (! $isOvernight) {
            return $localClockIn->isSameDay($localOccurredAt);
        }

        $diffHours = $localClockIn->diffInHours($localOccurredAt, false);

        return $diffHours >= 0 && $diffHours <= 24;
    }

    /**
     * Clock Out selalu mengikuti hari kerja Clock In sebelumnya, termasuk bila melewati jam akhir shift.
     *
     * @return array{work_date: string, attendance_shift_id: int, shift_start_time: ?string, shift_end_time: ?string, is_overnight: bool, attendance_location_scope: string}
     */
    private function clockOutShiftSnapshot(AttendanceEvent $clockIn, EmployeeShift $employeeShift): array
    {
        $fallback = $this->attendanceShiftSnapshot($employeeShift, $clockIn->occurred_at);

        $snapshot = [
            'work_date' => $clockIn->work_date?->toDateString() ?? $fallback['work_date'],
            'attendance_shift_id' => $clockIn->attendance_shift_id ?? $fallback['attendance_shift_id'],
            'shift_start_time' => $clockIn->shift_start_time ?? $fallback['shift_start_time'],
            'shift_end_time' => $clockIn->shift_end_time ?? $fallback['shift_end_time'],
            'is_overnight' => $clockIn->is_overnight ?? $fallback['is_overnight'],
            'attendance_location_scope' => $clockIn->attendance_location_scope ?? $fallback['attendance_location_scope'],
        ];
        if (AttendanceLocation::workLocationReady()) {
            // Selalu dari Clock In pasangan (termasuk NULL pada event lama), tanpa fallback ke jadwal saat ini.
            $snapshot['work_location_id'] = $clockIn->work_location_id;
            $snapshot['work_location_name_snapshot'] = $clockIn->work_location_name_snapshot;
        }
        if ($clockIn->schedule_is_holiday !== null) {
            $snapshot['shift_name_snapshot'] = $clockIn->shift_name_snapshot;
            $snapshot['schedule_is_holiday'] = $clockIn->schedule_is_holiday;
            $snapshot['shift_start_time'] = $clockIn->shift_start_time;
            $snapshot['shift_end_time'] = $clockIn->shift_end_time;
            $snapshot['attendance_shift_id'] = $clockIn->attendance_shift_id;
        }

        return $snapshot;
    }

    private function attendanceLocationScope(EmployeeShift $employeeShift): string
    {
        if ($employeeShift->is_flexible) {
            return 'Fleksibel';
        }

        if ($employeeShift->is_all_locations) {
            return 'All Locations';
        }

        $selectedLocations = $this->scheduleLocations($employeeShift)
            ->pluck('name')
            ->filter()
            ->implode(', ');

        return $selectedLocations ?: '-';
    }

    /**
     * @return array{isFlexible: bool, flexibleReferenceLocations: array<int, array{latitude: float, longitude: float, radius_meters: int}>}
     */
    private function flexibleAttendanceContext(): array
    {
        $employeeShift = EmployeeShift::with($this->employeeShiftRelations())
            ->where('user_id', Auth::id())
            ->first();

        return [
            'isFlexible' => (bool) $employeeShift?->is_flexible,
            'flexibleReferenceLocations' => $employeeShift?->is_flexible
                ? $this->scheduleLocations($employeeShift)
                    ->map(fn (AttendanceLocation $location) => [
                        'latitude' => (float) $location->latitude,
                        'longitude' => (float) $location->longitude,
                        'radius_meters' => (int) $location->radius_meters,
                    ])
                    ->values()
                    ->all()
                : [],
        ];
    }

    /**
     * @return Collection<int, \App\Models\AttendanceLocation>
     */
    private function scheduleLocations(EmployeeShift $employeeShift): Collection
    {
        if ($employeeShift->is_all_locations) {
            return AttendanceLocation::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get();
        }

        if ($this->hasLocationAssignmentsTable()) {
            $locations = $employeeShift->relationLoaded('locations')
                ? $employeeShift->locations
                : $employeeShift->locations()->get();

            if ($locations->isNotEmpty()) {
                return $locations->where('is_active', true)->values();
            }
        }

        return $employeeShift->location?->is_active ? collect([$employeeShift->location]) : collect();
    }

    private function hasLocationAssignmentsTable(): bool
    {
        return Schema::hasTable('employee_shift_locations');
    }
}
