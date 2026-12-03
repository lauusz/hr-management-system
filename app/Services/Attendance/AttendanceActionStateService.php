<?php

namespace App\Services\Attendance;

use App\Models\AttendanceEvent;
use App\Models\EmployeeShift;
use App\Models\WorkSchedule;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

/**
 * Menentukan satu tombol utama /attendance (Clock In / Clock Out) dari jadwal kerja dan event tersimpan.
 * Hanya mengatur tampilan tombol; endpoint submit tidak dibatasi (PRD-016 v1.2).
 */
class AttendanceActionStateService
{
    public const OPEN_BEFORE_HOURS = 2;

    public const CLOCK_OUT_AFTER_START_HOURS = 2;

    /** Khusus development: Clock Out ulang pada shift yang sama aktif kembali setelah jeda ini dari Clock Out terakhir. */
    public const RECLOCK_OUT_DELAY_MINUTES = 5;

    /**
     * @return array{mode: string, label: string, enabled: bool, action: ?string, hint: ?string, change_at: ?string, clock_in_time: ?string, clock_out_time: ?string}
     *                                                                                                                                                              mode: clock_in | clock_out | clock_out_recorded | fallback
     */
    public function resolve(int $userId, ?Carbon $now = null): array
    {
        $now = ($now ?? now())->copy();
        [$selected, $nextOpen, $changeAt, $employeeShift] = $this->context($userId, $now);

        $state = $this->decide($userId, $now, $selected, $nextOpen, $changeAt, $employeeShift);

        // Fallback (libur/tanpa jadwal) menampilkan jadwal hari ini; selain itu tanggal kerja shift terpilih.
        $tz = $employeeShift?->shift?->is_wita ? 'Asia/Makassar' : 'Asia/Jakarta';
        $date = $state['mode'] !== 'fallback' && $selected ? $selected['work_date'] : $now->copy()->timezone($tz)->toDateString();

        return $state + $this->times($selected) + ['schedule_text' => $this->scheduleText($userId, $employeeShift, $date)];
    }

    /**
     * Clock In yang menjadi pasangan Clock Out saat ini (shift yang masih menunggu Clock Out, termasuk lembur
     * lewat tengah malam). Null bila tidak ada, sehingga server memakai alur pasangan existing.
     */
    public function clockOutTarget(int $userId, ?Carbon $now = null): ?AttendanceEvent
    {
        [$selected] = $this->context($userId, ($now ?? now())->copy());

        return $selected ? $this->pendingClockIn($selected) : null;
    }

    /**
     * Penanda shift + tanggal kerja jendela terpilih. Disematkan ke formulir saat dibuka dan dicocokkan saat submit;
     * string kosong bila tidak ada jendela.
     */
    public function windowKey(int $userId, ?Carbon $now = null): string
    {
        [$selected] = $this->context($userId, ($now ?? now())->copy());

        return $selected ? $selected['work_date'].'|'.$selected['start']->format('H:i:s') : '';
    }

    /**
     * Tanggal kerja jendela terpilih; satu-satunya sumber work_date saat menyimpan event (null bila tidak ada jendela/fallback).
     */
    public function windowWorkDate(int $userId, ?Carbon $now = null): ?string
    {
        [$selected] = $this->context($userId, ($now ?? now())->copy());

        return $selected['work_date'] ?? null;
    }

    /**
     * Aksi tombol saat ini (clock_in | clock_out | null bila nonaktif/fallback), untuk validasi submit.
     */
    public function currentAction(int $userId, ?Carbon $now = null): ?string
    {
        return $this->resolve($userId, $now)['action'];
    }

    /** Mode fallback (libur/tanpa jadwal) mempertahankan akses dua tombol, sehingga tidak divalidasi. */
    public function isFallback(int $userId, ?Carbon $now = null): bool
    {
        return $this->resolve($userId, $now)['mode'] === 'fallback';
    }

    /**
     * Khusus development: Clock Out ulang pada shift terpilih yang sudah punya Clock Out.
     * Sumber aturan bersama untuk tombol dan validasi submit: anchor = Clock Out terakhir shift itu
     * (snapshot/tanggal kerja diwarisi), enable_at = anchor + jeda. Null di produksi atau bila belum ada Clock Out.
     *
     * @return array{anchor: AttendanceEvent, enable_at: Carbon}|null
     */
    public function reClockOut(int $userId, ?Carbon $now = null): ?array
    {
        if (! $this->reClockOutEnabled()) {
            return null;
        }

        [$selected] = $this->context($userId, ($now ?? now())->copy());

        return $selected ? $this->reClockOutFor($selected) : null;
    }

    private function reClockOutEnabled(): bool
    {
        return app()->environment('local', 'development', 'production');
    }

    private function reClockOutFor(array $instance): ?array
    {
        $last = $instance['events']->where('event_type', AttendanceEvent::CLOCK_OUT)->sortBy('occurred_at')->last();

        return $last ? ['anchor' => $last, 'enable_at' => $last->occurred_at->copy()->addMinutes(self::RECLOCK_OUT_DELAY_MINUTES)] : null;
    }

    /**
     * Shift terpilih = jendela terakhir yang sudah dibuka (H−2). Jendela baru selalu menang atas Clock In lama
     * yang belum punya Clock Out.
     *
     * @return array{0: ?array, 1: ?array, 2: ?Carbon, 3: ?EmployeeShift}
     */
    private function context(int $userId, Carbon $now): array
    {
        $employeeShift = EmployeeShift::with('shift.days')->where('user_id', $userId)->first();
        $instances = $this->instances($userId, $employeeShift, $this->recentEvents($userId, $now), $now);

        $selected = $instances->filter(fn (array $i) => $i['opens_at']->lte($now))->last();
        $nextOpen = $instances->first(fn (array $i) => $i['opens_at']->gt($now));
        $changeAt = $nextOpen['opens_at'] ?? null;

        return [$selected, $nextOpen, $changeAt, $employeeShift];
    }

    private function pendingClockIn(array $instance): ?AttendanceEvent
    {
        if ($instance['events']->contains(fn ($e) => $e->event_type === AttendanceEvent::CLOCK_OUT)) {
            return null;
        }

        return $instance['events']->where('event_type', AttendanceEvent::CLOCK_IN)->sortBy('occurred_at')->first();
    }

    private function decide(int $userId, Carbon $now, ?array $selected, ?array $nextOpen, ?Carbon $changeAt, ?EmployeeShift $employeeShift): array
    {
        // Jadwal libur/tidak tersedia: pertahankan akses existing (dua tombol).
        if (! $selected && ! $nextOpen) {
            return $this->fallback('Jadwal kerja tidak tersedia.');
        }
        if ($this->isTodayHolidayOrMissing($userId, $employeeShift, $now)
            && (! $selected || ($selected['end']->lt($now) && $selected['events']->isEmpty()))) {
            return $this->fallback('Jadwal libur atau jam kerja tidak tersedia.');
        }

        if (! $selected) {
            return $this->state('clock_in', 'Clock In', false, null, $this->hint($nextOpen['opens_at'], $nextOpen['tz']), $nextOpen['opens_at']);
        }

        $clockOut = $selected['events']->first(fn ($e) => $e->event_type === AttendanceEvent::CLOCK_OUT);

        if ($clockOut) {
            // Clock Out ulang aktif lagi setelah jeda dari Clock Out terakhir.
            if ($this->reClockOutEnabled() && ($re = $this->reClockOutFor($selected))) {
                if ($now->gte($re['enable_at'])) {
                    // reclock_out: Blade tidak boleh menempelkan cooldown reguler pada tombol ini.
                    return $this->state('clock_out', 'Clock Out', true, 'clock_out', null, $changeAt) + ['reclock_out' => true];
                }

                $next = $changeAt && $changeAt->lt($re['enable_at']) ? $changeAt : $re['enable_at'];

                return $this->state('clock_out_recorded', 'Clock Out tercatat', false, null, $this->hint($re['enable_at'], $selected['tz']), $next);
            }

            return $this->state('clock_out_recorded', 'Clock Out tercatat', false, null, null, $changeAt);
        }

        // Beralih ke Clock Out tepat jam masuk terjadwal + 2 jam (inklusif, zona shift), sudah Clock In atau belum.
        $clockOutOpensAt = $selected['start']->copy()->addHours(self::CLOCK_OUT_AFTER_START_HOURS);
        if ($now->gte($clockOutOpensAt)) {
            return $this->state('clock_out', 'Clock Out', true, 'clock_out', null, $changeAt);
        }

        // Clock In boleh diulang selama jendela masuk (H−2 s.d. H+2, eksklusif) masih terbuka.
        return $this->state('clock_in', 'Clock In', true, 'clock_in', null, $clockOutOpensAt);
    }

    /**
     * Jadwal terdaftar terbaru pada tanggal kerja (bukan snapshot event): Jadwal Kerja aktif, lalu shift reguler.
     */
    private function scheduleText(int $userId, ?EmployeeShift $employeeShift, string $date): string
    {
        $special = WorkSchedule::scheduleReadable()
            ? WorkSchedule::active()->where('user_id', $userId)->where('work_date', $date)->orderBy('id')->get()->last()
            : null;
        $row = $special ?? $employeeShift?->shift?->days->first(fn ($d) => (int) $d->day_of_week === Carbon::parse($date)->dayOfWeekIso);

        if ($row?->is_holiday) {
            return 'Libur';
        }
        if (! $row || ! $row->start_time || ! $row->end_time) {
            return 'Belum tersedia';
        }

        $isWita = $special ? $special->is_wita : $employeeShift->shift->is_wita;
        $fmt = fn (string $t) => str_replace(':', '.', substr($t, 0, 5));
        $overnight = $row->is_overnight || substr($row->end_time, 0, 5) <= substr($row->start_time, 0, 5);

        return $fmt($row->start_time).'–'.$fmt($row->end_time).($isWita ? ' WITA' : ' WIB').($overnight ? ' (lintas hari)' : '');
    }

    /** Jam masuk pertama dan jam keluar terakhir (aktual, zona shift) dari tanggal kerja shift terpilih. */
    private function times(?array $selected): array
    {
        $events = $selected['events'] ?? collect();
        $fmt = fn (?AttendanceEvent $e) => $e?->occurred_at->copy()->timezone($selected['tz'])->format('H.i');

        return [
            'clock_in_time' => $fmt($events->where('event_type', AttendanceEvent::CLOCK_IN)->sortBy('occurred_at')->first()),
            'clock_out_time' => $fmt($events->where('event_type', AttendanceEvent::CLOCK_OUT)->sortBy('occurred_at')->last()),
        ];
    }

    /** Event aktif (bukan REJECTED) pengguna pada rentang tanggal kerja yang relevan. */
    private function recentEvents(int $userId, Carbon $now): Collection
    {
        if (! Schema::hasColumn('attendance_events', 'work_date')) {
            return collect();
        }

        return AttendanceEvent::query()
            ->with(['attendanceShift', 'user.employeeShift.shift'])
            ->where('user_id', $userId)
            ->whereNotNull('work_date')
            ->where(fn ($q) => $q->whereNull('approval_status')->orWhere('approval_status', '!=', 'REJECTED'))
            ->whereBetween('work_date', [$now->copy()->subDays(3)->toDateString(), $now->copy()->addDays(3)->toDateString()])
            ->get();
    }

    /**
     * Satu instance per tanggal kerja, diurutkan menurut jam mulai. Jika sudah ada event pada tanggal itu,
     * snapshot event dipakai (bukan jadwal terbaru); jika belum, Jadwal Kerja aktif lalu shift reguler.
     *
     * @return Collection<int, array{work_date: string, start: Carbon, end: Carbon, opens_at: Carbon, tz: string, events: Collection}>
     */
    private function instances(int $userId, ?EmployeeShift $employeeShift, Collection $events, Carbon $now): Collection
    {
        $byDate = $events->groupBy(fn (AttendanceEvent $e) => $e->work_date->toDateString());
        $rows = collect();

        foreach ($this->scheduleRows($userId, $employeeShift, $now) as $date => $row) {
            $rows[$date] = $row;
        }
        foreach ($byDate as $date => $dayEvents) {
            $snap = $dayEvents->first(fn ($e) => $e->shift_start_time && $e->shift_end_time);
            if ($snap) {
                $rows[$date] = [
                    'start' => $snap->shift_start_time,
                    'end' => $snap->shift_end_time,
                    'overnight' => (bool) $snap->is_overnight,
                    'tz' => $snap->attendanceTimezone(),
                ];
            }
        }

        return $rows
            ->map(function (array $row, string $date) use ($byDate) {
                $start = Carbon::parse($date.' '.$row['start'], $row['tz']);
                $end = Carbon::parse($date.' '.$row['end'], $row['tz']);
                if ($row['overnight'] || $end->lte($start)) {
                    $end->addDay();
                }

                return [
                    'work_date' => $date,
                    'start' => $start,
                    'end' => $end,
                    'opens_at' => $start->copy()->subHours(self::OPEN_BEFORE_HOURS),
                    'tz' => $row['tz'],
                    'events' => $byDate->get($date, collect()),
                ];
            })
            ->sortBy(fn (array $i) => $i['start']->getTimestamp())
            ->values();
    }

    /**
     * Baris jadwal per tanggal kerja (libur dan tanpa jam dilewati): Jadwal Kerja aktif menimpa shift reguler.
     *
     * @return array<string, array{start: string, end: string, overnight: bool, tz: string}>
     */
    private function scheduleRows(int $userId, ?EmployeeShift $employeeShift, Carbon $now): array
    {
        $rows = [];
        $from = $now->copy()->subDays(3)->startOfDay();
        $special = [];

        if (WorkSchedule::scheduleReadable()) {
            WorkSchedule::active()->where('user_id', $userId)
                ->whereBetween('work_date', [$from->toDateString(), $now->copy()->addDays(3)->toDateString()])
                ->get()
                ->each(function (WorkSchedule $s) use (&$special) {
                    $special[$s->work_date->toDateString()] = $s;
                });
        }

        for ($i = 0; $i <= 6; $i++) {
            $date = $from->copy()->addDays($i);
            $key = $date->toDateString();

            if (isset($special[$key])) {
                $s = $special[$key];
                if (! $s->is_holiday && $s->start_time && $s->end_time) {
                    $rows[$key] = ['start' => $s->start_time, 'end' => $s->end_time, 'overnight' => (bool) $s->is_overnight, 'tz' => $s->is_wita ? 'Asia/Makassar' : 'Asia/Jakarta'];
                }

                continue;
            }

            $day = $employeeShift?->shift?->days->first(fn ($d) => (int) $d->day_of_week === $date->dayOfWeekIso && ! $d->is_holiday);
            if ($day && $day->start_time && $day->end_time) {
                $rows[$key] = ['start' => $day->start_time, 'end' => $day->end_time, 'overnight' => (bool) $day->is_overnight, 'tz' => $employeeShift->shift->is_wita ? 'Asia/Makassar' : 'Asia/Jakarta'];
            }
        }

        return $rows;
    }

    private function isTodayHolidayOrMissing(int $userId, ?EmployeeShift $employeeShift, Carbon $now): bool
    {
        $tz = $employeeShift?->shift?->is_wita ? 'Asia/Makassar' : 'Asia/Jakarta';
        $today = $now->copy()->timezone($tz)->toDateString();

        return ! array_key_exists($today, $this->scheduleRows($userId, $employeeShift, $now));
    }

    private function hint(Carbon $at, string $tz): string
    {
        $local = $at->copy()->timezone($tz);
        $label = $local->isSameDay(now($tz)) ? $local->format('H:i') : $local->format('d/m H:i');

        return 'Aktif pukul '.$label.($tz === 'Asia/Makassar' ? ' WITA' : ' WIB');
    }

    private function state(string $mode, string $label, bool $enabled, ?string $action, ?string $hint, ?Carbon $changeAt): array
    {
        return [
            'mode' => $mode,
            'label' => $label,
            'enabled' => $enabled,
            'action' => $enabled ? $action : null,
            'hint' => $hint,
            'change_at' => $changeAt?->toIso8601String(),
        ];
    }

    private function fallback(string $reason): array
    {
        return ['mode' => 'fallback', 'label' => '', 'enabled' => true, 'action' => null, 'hint' => $reason.' Akses presensi tetap dibuka.', 'change_at' => null];
    }
}
