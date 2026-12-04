<?php

namespace App\Http\Controllers\Concerns;

use App\Models\OvertimeRequest;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Filter tanggal (periode 26–25 / rentang manual) dan rekap Total Lembur Disetujui
 * yang dipakai bersama Master Lembur HR dan SPV.
 */
trait BuildsOvertimeMasterRecap
{
    /**
     * Hitung rentang tanggal efektif dari mode aktif saja (period/manual).
     * Tanpa parameter tanggal: periode 26–25 yang mencakup hari ini (Asia/Jakarta).
     * URL lama yang hanya membawa overtime_date_range diperlakukan sebagai manual.
     * Input eksplisit yang tidak valid mengisi 'error' dan tidak menghasilkan rentang.
     */
    private function resolveDateFilter(Request $request, string $rangeKey = 'overtime_date_range', array $separators = [' sampai ', ' - ']): array
    {
        $now = Carbon::now('Asia/Jakarta');
        $today = $now->copy()->startOfMonth()->addMonths($now->day >= 26 ? 1 : 0); // bulan periode berjalan
        $filter = [
            'mode' => 'period', 'month' => $today->month, 'year' => $today->year, 'manual' => '',
            'start' => null, 'end' => null, 'is_range' => true, 'error' => null, 'is_default' => false,
        ];
        $text = fn (string $key) => is_string($v = $request->input($key)) ? trim($v) : ($v === null ? '' : null);

        $manual = $text($rangeKey);
        $filter['manual'] = $manual ?? '';
        $mode = $text('date_mode');
        if ($mode === '') {
            $mode = $manual !== '' && $manual !== null ? 'manual' : 'period';
        }
        if (! in_array($mode, ['period', 'manual'], true)) {
            $filter['error'] = 'Mode tanggal tidak valid.';

            return $filter;
        }
        $filter['mode'] = $mode;

        if ($mode === 'period') {
            $month = $text('period_month');
            $year = $text('period_year');
            if ($month !== '' || $year !== '') {
                $m = filter_var($month, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 12]]);
                $y = filter_var($year, FILTER_VALIDATE_INT, ['options' => ['min_range' => 2000, 'max_range' => 2100]]);
                if ($m === false || $y === false) {
                    $filter['error'] = 'Pilih bulan dan tahun periode yang valid.';

                    return $filter;
                }
                $filter['month'] = $m;
                $filter['year'] = $y;
            }
            $filter['is_default'] = $filter['month'] === $today->month && $filter['year'] === $today->year;
            $end = Carbon::create($filter['year'], $filter['month'], 25)->startOfDay();
            $filter['end'] = $end;
            $filter['start'] = $end->copy()->startOfMonth()->subMonth()->day(26);

            return $filter;
        }

        if ($manual === null || $manual === '') {
            $filter['error'] = 'Pilih tanggal atau rentang tanggal lembur.';

            return $filter;
        }
        $separator = collect($separators)->first(fn ($sep) => str_contains($manual, $sep)) ?? $separators[0];
        $parts = explode($separator, $manual);
        $days = array_map(fn ($part) => $this->parseDate($part), $parts);
        if (count($days) > 2 || in_array(null, $days, true)) {
            $filter['error'] = 'Tanggal lembur tidak valid.';
        } elseif (count($days) === 2 && $days[0]->gt($days[1])) {
            $filter['error'] = 'Tanggal akhir tidak boleh lebih awal dari tanggal awal.';
        } else {
            $filter['start'] = $days[0];
            $filter['end'] = $days[1] ?? $days[0];
            $filter['is_range'] = count($days) === 2;
        }

        return $filter;
    }

    private function parseDate(string $date): ?Carbon
    {
        $date = trim($date);
        try {
            $day = Carbon::createFromFormat('!Y-m-d', $date);
        } catch (\Throwable) {
            return null;
        }

        return $day && $day->format('Y-m-d') === $date ? $day : null;
    }

    /**
     * Fee lembur dari total menit bersih per kelompok hari: Senin–Sabtu Rp8.000/jam, Minggu Rp15.000/jam,
     * proporsional per menit, dibulatkan ke rupiah penuh per kelompok lalu dijumlahkan.
     */
    private static function overtimeFees(int $weekdayMinutes, int $sundayMinutes): array
    {
        $weekdayFee = (int) round($weekdayMinutes * 8000 / 60);
        $sundayFee = (int) round($sundayMinutes * 15000 / 60);

        return ['weekdays_fee' => $weekdayFee, 'sunday_fee' => $sundayFee, 'total_fee' => $weekdayFee + $sundayFee];
    }

    /**
     * Total lembur Disetujui per karyawan (per user_id) pada rentang efektif: jumlah pengajuan, Senin–Sabtu, Minggu, dan grand total (menit).
     * Satu query pengajuan (+ eager load nama), diagregasi di PHP, diurutkan menurut nama, dipaginasi lewat `recap_page`
     * agar independen dari pagination riwayat.
     */
    private function approvedRecap(?string $search, Carbon $start, Carbon $end, ?int $userId = null, ?int $supervisorId = null, ?callable $scope = null): LengthAwarePaginator
    {
        $rows = OvertimeRequest::with('user:id,name')
            ->whereIn('status', [OvertimeRequest::STATUS_APPROVED_SUPERVISOR, OvertimeRequest::STATUS_APPROVED_HRD])
            ->whereDate('overtime_date', '>=', $start->toDateString())
            ->whereDate('overtime_date', '<=', $end->toDateString())
            ->when($scope, fn ($query) => $scope($query)) // filter tambahan halaman pemanggil (mis. PT/Jabatan/Lokasi HR), sebelum agregasi
            ->when($supervisorId, fn ($query) => $query->whereHas('user', fn ($user) => $user->where('direct_supervisor_id', $supervisorId))) // batas bawahan langsung diterapkan sebelum pencarian dan agregasi
            ->when($userId, fn ($query) => $query->where('user_id', $userId))
            ->when(! $userId && $search !== null, fn ($query) => $query->whereHas('user', fn ($user) => $user->where('name', 'like', '%'.$search.'%')))
            ->get(['id', 'user_id', 'overtime_date', 'duration_minutes', 'break_minutes']);

        $totals = $rows->groupBy('user_id')->map(function ($group, $userId) {
            $sunday = $group->filter(fn ($o) => $o->overtime_date->isSunday())->sum(fn ($o) => $o->working_duration_minutes);
            $weekdays = $group->reject(fn ($o) => $o->overtime_date->isSunday())->sum(fn ($o) => $o->working_duration_minutes);

            return [
                'user_id' => (int) $userId,
                'name' => $group->first()->user?->name ?? '-',
                'count' => $group->count(), // tiap pengajuan dihitung sekali
                'sunday' => $sunday,
                'weekdays' => $weekdays,
                'total' => $sunday + $weekdays,
            ] + self::overtimeFees($weekdays, $sunday);
        })->sort(fn ($a, $b) => strcasecmp($a['name'], $b['name']) ?: $a['user_id'] <=> $b['user_id'])->values();

        $perPage = 15;
        $page = min(max(1, LengthAwarePaginator::resolveCurrentPage('recap_page')), max(1, (int) ceil($totals->count() / $perPage)));

        return (new LengthAwarePaginator($totals->forPage($page, $perPage)->values(), $totals->count(), $perPage, $page, [
            'path' => LengthAwarePaginator::resolveCurrentPath(),
            'pageName' => 'recap_page',
        ]))->withQueryString();
    }
}
