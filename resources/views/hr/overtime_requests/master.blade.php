<x-app :title="$pageTitle ?? 'Daftar Lembur'">
    <x-slot name="header">
        <div class="section-header-inline">
            <div class="section-icon icon-navy">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                </svg>
            </div>
            <div>
                <h1 class="section-title">Master Lembur</h1>
                <p class="section-subtitle">Rekap dan riwayat pengajuan lembur seluruh karyawan</p>
            </div>
        </div>
    </x-slot>

    @if (session('success'))
        <div class="hom-alert hom-alert--success">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="hom-alert hom-alert--error">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="10"/>
                <line x1="12" y1="8" x2="12" y2="12"/>
                <line x1="12" y1="16" x2="12.01" y2="16"/>
            </svg>
            {{ session('error') }}
        </div>
    @endif

    <div id="hom-cancel-success" class="hom-alert hom-alert--success" role="status" hidden></div>

    @php
        $monthNames = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        $startMonth = $periodMonth === 1 ? 12 : $periodMonth - 1;
        $startYear = $periodMonth === 1 ? $periodYear - 1 : $periodYear;
        $periodText = '26 '.$monthNames[$startMonth - 1].($startYear !== $periodYear ? ' '.$startYear : '').'–25 '.$monthNames[$periodMonth - 1].' '.$periodYear;
        $activeFilterCount = (int) $dateFilterActive + (int) !empty($status) + (int) !empty($selectedPtId) + (int) !empty($selectedPositionId) + (int) filled($selectedLocation);
        $hasAdvancedFilter = $activeFilterCount > 0;
        $statusLabels = [
            \App\Models\OvertimeRequest::STATUS_PENDING_SUPERVISOR => 'Menunggu Persetujuan SPV',
            \App\Models\OvertimeRequest::STATUS_APPROVED_SUPERVISOR => 'Disetujui',
            \App\Models\OvertimeRequest::STATUS_APPROVED_HRD => 'Disetujui',
            \App\Models\OvertimeRequest::STATUS_REJECTED => 'Ditolak',
            \App\Models\OvertimeRequest::STATUS_CANCELLED => 'Dibatalkan',
        ];
    @endphp

    {{-- Unified Master Toolbar --}}
    <div class="hom-toolbar">
        <form method="GET" action="{{ route('hr.overtime-requests.master') }}" id="hom-filter-form">
            <div class="hom-toolbar-row">
                <div class="hom-search-wrap">
                    <svg class="hom-search-icon" width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <input type="hidden" name="user_id" id="hom-user-id" value="{{ $selectedUserId ?? '' }}">
                    <input type="search" id="q" name="q" value="{{ $q ?? '' }}" placeholder="Cari nama karyawan..." autocomplete="off" class="hom-search-input" aria-label="Cari nama karyawan" data-overtime-live-search>
                </div>

                <button type="button" id="hom-filter-toggle" class="hom-btn-toggle {{ $hasAdvancedFilter ? 'active' : '' }}" aria-controls="hom-filter-panel" aria-expanded="{{ $hasAdvancedFilter ? 'true' : 'false' }}">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
                    </svg>
                    Filter
                    <span id="hom-filter-badge" class="hom-filter-badge" @unless($hasAdvancedFilter) hidden @endunless>{{ $activeFilterCount }}</span>
                </button>

                <a href="{{ route('hr.overtime-requests.master') }}" id="hom-search-reset" class="hom-btn-reset" @if(trim((string) ($q ?? '')) === '' && empty($selectedUserId) && !$hasAdvancedFilter) hidden @endif>
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                    Reset
                </a>
            </div>

            <div class="hom-filter-panel" id="hom-filter-panel" @unless($hasAdvancedFilter) hidden @endunless>
                <div class="hom-filter-grid">
                    {{-- Kiri: mode tanggal di atas kontrol tanggal aktif; kanan: filter lain sejajar. --}}
                    <div class="hom-filter-group hom-filter-group--date">
                    <div class="hom-filter-field">
                        <label for="date_mode">Mode Tanggal</label>
                        <select name="date_mode" id="date_mode" class="hom-input">
                            <option value="period" @selected($dateMode === 'period')>Berdasarkan Periode</option>
                            <option value="manual" @selected($dateMode === 'manual')>Rentang Manual</option>
                        </select>
                    </div>

                    <div class="hom-filter-field" data-date-mode-panel="period" @if($dateMode !== 'period') hidden @endif>
                        <label for="period_month">Periode Lembur</label>
                        <div class="hom-period-selects">
                            <select name="period_month" id="period_month" class="hom-input" aria-label="Bulan periode" @disabled($dateMode !== 'period')>
                                @foreach($monthNames as $i => $monthName)
                                    <option value="{{ $i + 1 }}" @selected($periodMonth === $i + 1)>{{ $monthName }}</option>
                                @endforeach
                            </select>
                            <select name="period_year" id="period_year" class="hom-input" aria-label="Tahun periode" @disabled($dateMode !== 'period')>
                                @for($y = 2020; $y <= max(now()->year + 1, $periodYear); $y++)
                                    <option value="{{ $y }}" @selected($periodYear === $y)>{{ $y }}</option>
                                @endfor
                            </select>
                        </div>
                        <p class="hom-period-range" id="hom-period-range">{{ $periodText }}</p>
                    </div>

                    <div class="hom-filter-field" data-date-mode-panel="manual" @if($dateMode !== 'manual') hidden @endif>
                        <label for="overtime_date_range">Rentang Tanggal</label>
                        <input type="text" id="overtime_date_range" name="overtime_date_range" value="{{ $overtimeDateRange ?? '' }}" placeholder="Pilih rentang tanggal..." class="hom-input" autocomplete="off" aria-label="Rentang tanggal lembur" @disabled($dateMode !== 'manual')>
                    </div>
                    </div>

                    <div class="hom-filter-group hom-filter-group--others">
                    <div class="hom-filter-field">
                        <label for="status">Status</label>
                        <select name="status" id="status" class="hom-input">
                            <option value="">Semua Status</option>
                            @foreach($statusOptions as $opt)
                                <option value="{{ $opt }}" @selected($status === $opt)>{{ $statusLabels[$opt] ?? $opt }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="hom-filter-field">
                        <label for="pt_id">PT</label>
                        <select name="pt_id" id="pt_id" class="hom-input">
                            <option value="">Semua PT</option>
                            @foreach($ptOptions as $pt)
                                <option value="{{ $pt->id }}" @selected((int) $selectedPtId === $pt->id)>{{ $pt->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="hom-filter-field">
                        <label for="position_id">Jabatan</label>
                        <select name="position_id" id="position_id" class="hom-input">
                            <option value="">Semua Jabatan</option>
                            @foreach($positionOptions as $position)
                                <option value="{{ $position->id }}" @selected((int) $selectedPositionId === $position->id)>{{ $position->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="hom-filter-field">
                        <label for="work_location_id">Lokasi Kerja</label>
                        <select name="work_location_id" id="work_location_id" class="hom-input">
                            <option value="">Semua Lokasi</option>
                            @foreach($locationOptions as $locationOption)
                                <option value="{{ $locationOption->id }}" @selected((int) $selectedLocation === $locationOption->id)>{{ $locationOption->name }}{{ $locationOption->is_active ? '' : ' (nonaktif)' }}</option>
                            @endforeach
                        </select>
                    </div>
                    </div>

                    <div class="hom-filter-actions">
                        <button type="submit" class="hom-btn-apply">Terapkan Filter</button>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <div data-overtime-results aria-live="polite" aria-busy="false">

    @if($dateError ?? null)
        <p class="hom-date-error" role="alert">{{ $dateError }}</p>
    @endif

    @if($approvedRecap ?? null)
        @php
            $formatRecap = fn (int $m) => intdiv($m, 60) > 0
                ? intdiv($m, 60).' jam'.($m % 60 ? ' '.($m % 60).' menit' : '')
                : ($m ? $m.' menit' : '0 jam');
            $formatRupiah = fn (int $n) => 'Rp'.number_format($n, 0, ',', '.');
        @endphp
        @if($approvedSummary ?? null)
            <div class="hom-section-bar">
                <h2 class="hom-section-heading">Total Pengajuan Lembur</h2>
            </div>
            <div class="hom-recap-card hom-summary-card">
                <div class="hom-summary-item">
                    <span class="hom-summary-label">Total Senin–Sabtu</span>
                    <strong class="hom-summary-value">{{ $formatRecap($approvedSummary['weekdays']) }}</strong>
                </div>
                <div class="hom-summary-item">
                    <span class="hom-summary-label">Total Minggu</span>
                    <strong class="hom-summary-value">{{ $formatRecap($approvedSummary['sunday']) }}</strong>
                </div>
                <div class="hom-summary-item hom-summary-item--grand">
                    <span class="hom-summary-label">Grand Total</span>
                    <strong class="hom-summary-value hom-summary-value--total">{{ $formatRecap($approvedSummary['total']) }}</strong>
                </div>
            </div>
        @endif
        <div class="hom-section-bar">
            <h2 class="hom-section-heading">Total Lembur Disetujui</h2>
            <span class="hom-section-meta">
                @if($dateMode === 'period')
                    Periode <strong>{{ $periodText }}</strong>
                @elseif(filled($overtimeDateRange ?? null))
                    Rentang <strong>{{ $overtimeDateRange }}</strong>
                @endif
            </span>
        </div>

        <div class="hom-recap-card">
            <div class="hom-table-wrapper">
                <table class="hom-recap-table">
                    <thead>
                        <tr>
                            <th>Karyawan</th>
                            <th>Senin–Sabtu</th>
                            <th>Minggu</th>
                            <th>Grand Total</th>
                            <th>Total Fee Senin–Sabtu</th>
                            <th>Total Fee Minggu</th>
                            <th>Grand Total Fee</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($approvedRecap as $row)
                            <tr>
                                <td class="hom-recap-name">
                                    <a href="{{ request()->fullUrlWithQuery(['user_id' => $row['user_id'], 'q' => $row['name'], 'page' => null, 'recap_page' => null]) }}" class="hom-recap-link" data-recap-employee data-user-id="{{ $row['user_id'] }}" data-name="{{ $row['name'] }}">{{ $row['name'] }}</a>
                                </td>
                                <td>{{ $formatRecap($row['weekdays']) }}</td>
                                <td>{{ $formatRecap($row['sunday']) }}</td>
                                <td class="hom-recap-grand">{{ $formatRecap($row['total']) }}</td>
                                <td>{{ $formatRupiah($row['weekdays_fee']) }}</td>
                                <td>{{ $formatRupiah($row['sunday_fee']) }}</td>
                                <td class="hom-recap-grand">
                                    <span class="hom-copy-wrap">
                                        {{ $formatRupiah($row['total_fee']) }}
                                        {{-- Nilai salin: angka Indonesia tanpa Rp, mis. 100.000 --}}
                                        <button type="button" class="hom-copy-btn" data-copy-fee="{{ number_format($row['total_fee'], 0, ',', '.') }}" title="Salin Grand Total Fee" aria-label="Salin Grand Total Fee">
                                            <svg class="hom-icon-copy" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <rect x="9" y="9" width="11" height="11" rx="2" stroke-width="2"/>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15V6a2 2 0 012-2h9"/>
                                            </svg>
                                            <svg class="hom-icon-check" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/>
                                            </svg>
                                        </button>
                                        <span class="sr-only" role="status"></span>
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="hom-recap-empty">Tidak ada lembur Disetujui pada rentang dan pencarian ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($approvedRecap->hasPages())
            <div class="hom-pagination hom-pagination--recap">
                <x-pagination :items="$approvedRecap" />
            </div>
        @endif
    @endif

    <div class="hom-section-bar">
        <h2 class="hom-section-heading">Riwayat Lembur</h2>
        <span class="hom-section-meta">
            @if($overtimes->total())
                Menampilkan <strong>{{ $overtimes->firstItem() }}–{{ $overtimes->lastItem() }}</strong> dari <strong>{{ $overtimes->total() }}</strong> pengajuan
            @else
                Tidak ada hasil
            @endif
        </span>
    </div>

    {{-- Master History Table --}}
    <div class="hom-table-card">
        <div class="hom-table-scroll">
            <table class="hom-table">
                <thead>
                    <tr>
                        <th>Karyawan</th>
                        <th>Tanggal</th>
                        <th>Waktu &amp; Durasi</th>
                        <th>Status</th>
                        <th>Clock Out</th>
                        <th><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody>
                    @php $shortMonths = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des']; @endphp
                    @forelse($overtimes as $overtime)
                        @php
                            $recap = $recapData[$overtime->id] ?? null;
                            // Tanggal log ditampilkan hanya bila ada log di luar tanggal kerja (mis. lewat tengah malam).
                            $overtimeDay = $overtime->overtime_date->toDateString();
                            $crossesDate = collect($recap['clock_ins'] ?? [])->concat($recap['clock_outs'] ?? [])
                                ->contains(fn ($time) => $time->toDateString() !== $overtimeDay);
                            $formatLog = fn ($time) => ($crossesDate ? $time->format('d/m/Y').' ' : '').\App\Services\OvertimeTimezone::format($time);
                            $clockInTimes = collect($recap['clock_ins'] ?? [])->map($formatLog)->values();
                            $clockOutTimes = collect($recap['clock_outs'] ?? [])->map($formatLog)->values();

                            $st = $overtime->status;
                            $badgeClass = 'hom-badge--gray';
                            $statusLabel = $overtime->hrd_status_label;

                            if (in_array($st, [\App\Models\OvertimeRequest::STATUS_APPROVED_HRD, \App\Models\OvertimeRequest::STATUS_APPROVED_SUPERVISOR], true)) {
                                $badgeClass = 'hom-badge--success';
                            } elseif ($st === \App\Models\OvertimeRequest::STATUS_REJECTED) {
                                $badgeClass = 'hom-badge--error';
                            } elseif ($st === \App\Models\OvertimeRequest::STATUS_PENDING_SUPERVISOR) {
                                $badgeClass = 'hom-badge--warning';
                            }
                        @endphp
                        <tr class="hom-row">
                            <td class="hom-td hom-td--employee">
                                <button type="button" class="hom-employee-name hom-employee-name--button" data-overtime-attendance
                                    aria-haspopup="dialog" aria-controls="overtime-attendance-modal"
                                    data-overtime-attendance-name="{{ $overtime->user->name }}"
                                    data-overtime-attendance-date="{{ $overtime->overtime_date->translatedFormat('j F Y') }}"
                                    data-overtime-attendance-clock-ins="{{ json_encode($clockInTimes) }}"
                                    data-overtime-attendance-clock-outs="{{ json_encode($clockOutTimes) }}">{{ $overtime->user->name }}</button>
                                <div class="hom-employee-role">{{ $overtime->user->division->name ?? '-' }}</div>
                                <div class="hom-employee-role">Jam kerja: {{ $recap['work_schedule'] ?? '—' }}</div>
                                <div class="hom-employee-role">Lokasi: {{ $recap['work_location'] ?? '-' }}</div>
                            </td>

                            <td class="hom-td hom-td--date" data-label="Tanggal">
                                <span class="hom-text-date">{{ $overtime->overtime_date->day }} {{ $shortMonths[$overtime->overtime_date->month - 1] }} {{ $overtime->overtime_date->year }}</span>
                            </td>

                            <td class="hom-td hom-td--time" data-label="Waktu &amp; Durasi">
                                <div class="hom-time-line">
                                    <span class="hom-text-date">{{ $overtime->start_time->format('H:i') }}–{{ $overtime->end_time->format('H:i') }} {{ $overtime->zone_label }}</span>
                                    <span class="hom-duration-pill">{{ $overtime->duration_human }}</span>
                                </div>
                                @if((int) $overtime->break_minutes > 0)
                                    <span class="hom-break-note">Istirahat: {{ $overtime->break_human }}</span>
                                @endif
                            </td>

                            <td class="hom-td hom-td--status" data-label="Status">
                                <button type="button" class="hom-badge hom-badge-btn {{ $badgeClass }}" data-overtime-approval
                                    aria-haspopup="dialog" aria-controls="hom-approval-modal"
                                    aria-label="{{ $statusLabel }} — lihat persetujuan lembur {{ $overtime->user->name }}">{{ $statusLabel }}</button>
                                <template data-overtime-approval-template>
                                    <div class="hom-approval-meta">
                                        <strong>{{ $overtime->user->name }}</strong>
                                        <span>{{ $overtime->overtime_date->translatedFormat('j F Y') }}</span>
                                    </div>
                                    <div class="hom-approval-status">Status: <span class="hom-badge {{ $badgeClass }}">{{ $statusLabel }}</span></div>
                                    @include('overtime_requests._approval_status', ['overtime' => $overtime, 'showTitle' => false])
                                    @php
                                        // Riwayat lintas putaran dari relasi yang sudah di-eager-load (urut id = kronologis).
                                        $historyActions = $overtime->approvalActions;
                                        $actionLabels = ['APPROVE' => 'Disetujui', 'REJECT' => 'Ditolak', 'RESET' => 'Persetujuan diulang', 'CANCEL' => 'Dibatalkan'];
                                        // Pembatalan sebelum action CANCEL ada: ambil catatan dari system_note agar tidak tampil ganda.
                                        $legacyCancel = $st === \App\Models\OvertimeRequest::STATUS_CANCELLED && ! $historyActions->contains('action', 'CANCEL');
                                        $legacyCancelNote = $legacyCancel
                                            ? collect(preg_split('/\R/', (string) $overtime->system_note))->filter(fn ($line) => str_contains($line, 'Dibatalkan oleh'))->implode("\n")
                                            : '';
                                    @endphp
                                    @if($st === \App\Models\OvertimeRequest::STATUS_REJECTED && $overtime->rejection_note && ! $historyActions->contains('action', 'REJECT'))
                                        <div class="hom-approval-note">Catatan: {{ $overtime->rejection_note }}</div>
                                    @endif
                                    <section class="hom-history" aria-label="Riwayat Tindakan">
                                        <h3 class="hom-history-title">Riwayat Tindakan</h3>
                                        @if($historyActions->isEmpty() && ! $legacyCancel)
                                            <p class="hom-history-empty">Belum ada tindakan tercatat.</p>
                                        @else
                                            <ol class="hom-history-list">
                                                @foreach($historyActions as $action)
                                                    <li class="hom-history-item">
                                                        <div class="hom-history-head">
                                                            <strong>{{ $actionLabels[$action->action] ?? $action->action }}</strong>
                                                            @if($action->acted_at)
                                                                <time datetime="{{ $action->acted_at->toIso8601String() }}">{{ $action->acted_at->format('d M Y H:i') }}</time>
                                                            @endif
                                                        </div>
                                                        <div class="hom-history-actor">{{ $action->actor_name }} ({{ \App\Enums\UserRole::tryFrom((string) $action->actor_role)?->label() ?? $action->actor_role }})</div>
                                                        <div class="hom-history-note {{ filled($action->notes) ? '' : 'hom-history-note--missing' }}">{{ filled($action->notes) ? $action->notes : 'Keterangan tidak tercatat' }}</div>
                                                    </li>
                                                @endforeach
                                                @if($legacyCancel)
                                                    <li class="hom-history-item">
                                                        <div class="hom-history-head"><strong>Dibatalkan</strong></div>
                                                        <div class="hom-history-note {{ $legacyCancelNote !== '' ? '' : 'hom-history-note--missing' }}">{{ $legacyCancelNote !== '' ? $legacyCancelNote : 'Rincian pembatalan tidak tercatat.' }}</div>
                                                    </li>
                                                @endif
                                            </ol>
                                        @endif
                                    </section>
                                </template>
                            </td>

                            <td class="hom-td hom-td--clockout" data-label="Clock Out">
                                @if($recap && $recap['clock_out'])
                                    @php $clockOutClass = ['match' => 'hom-clockout--match', 'short' => 'hom-clockout--short'][$recap['status_slug']] ?? ''; @endphp
                                    <button type="button" class="hom-clockout-btn {{ $clockOutClass }}"
                                        data-overtime-attendance aria-haspopup="dialog" aria-controls="overtime-attendance-modal"
                                        data-overtime-attendance-name="{{ $overtime->user->name }}"
                                        data-overtime-attendance-date="{{ $overtime->overtime_date->translatedFormat('j F Y') }}"
                                        data-overtime-attendance-clock-ins="{{ json_encode($clockInTimes) }}"
                                        data-overtime-attendance-clock-outs="{{ json_encode($clockOutTimes) }}"
                                        title="{{ $recap['status'] }} — klik untuk lihat absensi"
                                        aria-label="Clock Out {{ \App\Services\OvertimeTimezone::format($recap['clock_out']) }}, {{ $recap['status'] }}">
                                        {{ \App\Services\OvertimeTimezone::format($recap['clock_out']) }}
                                    </button>
                                @else
                                    <button type="button" class="hom-clockout-btn hom-clockout--empty"
                                        data-overtime-attendance aria-haspopup="dialog" aria-controls="overtime-attendance-modal"
                                        data-overtime-attendance-name="{{ $overtime->user->name }}"
                                        data-overtime-attendance-date="{{ $overtime->overtime_date->translatedFormat('j F Y') }}"
                                        data-overtime-attendance-clock-ins="{{ json_encode($clockInTimes) }}"
                                        data-overtime-attendance-clock-outs="{{ json_encode($clockOutTimes) }}"
                                        title="Cek absensi">
                                        —
                                    </button>
                                @endif
                            </td>

                            <td class="hom-td hom-td--action">
                                <a href="{{ route('hr.overtime-requests.show', $overtime->id) }}" class="hom-btn-detail" data-overtime-detail aria-haspopup="dialog" aria-controls="hom-detail-modal">
                                    Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr class="hom-row-empty">
                            <td colspan="6">
                                <p class="hom-empty-title">Belum ada data lembur</p>
                                <p class="hom-empty-desc">Belum ada pengajuan lembur yang sesuai dengan filter yang dipilih.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($overtimes->hasPages())
        <div class="hom-pagination">
            <x-pagination :items="$overtimes" />
        </div>
    @endif
    </div>

    <dialog id="hom-detail-modal" aria-labelledby="hom-detail-modal-title">
        <div class="hom-detail-modal-header">
            <h2 id="hom-detail-modal-title">Detail Pengajuan Lembur</h2>
            <button type="button" id="hom-detail-modal-close" aria-label="Tutup detail lembur">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <iframe id="hom-detail-frame" title="Detail pengajuan lembur"></iframe>
    </dialog>

    <dialog id="hom-approval-modal" aria-labelledby="hom-approval-modal-title">
        <div class="hom-detail-modal-header">
            <h2 id="hom-approval-modal-title">Persetujuan Lembur</h2>
            <button type="button" id="hom-approval-modal-close" aria-label="Tutup persetujuan lembur">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <div id="hom-approval-modal-body" class="hom-approval-modal-body"></div>
    </dialog>

    <x-modal id="overtime-attendance-modal" title="Absensi Karyawan" type="info" variant="info" cancelLabel="Tutup">
        <div class="hom-attendance-modal-meta">
            <strong id="overtime-attendance-name"></strong>
            <span id="overtime-attendance-date"></span>
        </div>
        <p id="overtime-attendance-empty" class="hom-attendance-modal-empty" hidden>Tidak ada data absensi untuk tanggal ini.</p>
        <div class="hom-attendance-modal-times">
            <section>
                <span>Clock In</span>
                <div id="overtime-attendance-clock-in"></div>
            </section>
            <section>
                <span>Clock Out</span>
                <div id="overtime-attendance-clock-out"></div>
            </section>
        </div>
    </x-modal>

    <script src="{{ asset('vendor/flatpickr/4.6.13/flatpickr.min.js') }}"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            flatpickr("#overtime_date_range", {
                mode: "range",
                dateFormat: "Y-m-d",
                minDate: "2020-01-01",
                locale: { rangeSeparator: " sampai " }
            });
        });
    </script>
    <script data-overtime-detail-modal>
        (() => {
            const dialog = document.getElementById('hom-detail-modal');
            const frame = document.getElementById('hom-detail-frame');
            const closeButton = document.getElementById('hom-detail-modal-close');
            let opener = null;
            let refreshOnClose = false;

            document.addEventListener('click', (event) => {
                const link = event.target.closest('a[data-overtime-detail]');
                if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || typeof dialog.showModal !== 'function') return;
                event.preventDefault();
                opener = link;
                refreshOnClose = false;
                const url = new URL(link.href, window.location.origin);
                url.searchParams.set('modal', '1');
                frame.src = url.toString();
                dialog.showModal();
            });

            closeButton.addEventListener('click', () => dialog.close());
            dialog.addEventListener('click', (event) => {
                if (event.target === dialog) dialog.close();
            });
            frame.addEventListener('load', () => {
                if (!dialog.open || frame.getAttribute('src') === 'about:blank') return;
                try {
                    const content = frame.contentDocument;
                    if (content.querySelector('.hov-alert--success')) refreshOnClose = true;
                    content.addEventListener('keydown', (event) => {
                        if (event.key === 'Escape') dialog.close();
                    });
                    content.addEventListener('submit', async (event) => {
                        const form = event.target.closest('form[data-overtime-cancel]');
                        if (!form || event.defaultPrevented) return;
                        event.preventDefault();
                        const button = form.querySelector('button[type="submit"]');
                        if (button.disabled) return;
                        button.disabled = true;
                        try {
                            const response = await fetch(form.action, {
                                method: 'POST',
                                body: new FormData(form),
                                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                            });
                            const data = await response.json().catch(() => ({}));
                            if (!response.ok) throw new Error(data.message || 'Pembatalan lembur gagal.');
                            if (!data.message) throw new Error('Respons pembatalan tidak valid. Silakan periksa status pengajuan.');
                            const success = document.getElementById('hom-cancel-success');
                            success.textContent = data.message;
                            success.hidden = false;
                            refreshOnClose = false;
                            if (dialog.open && frame.contentDocument === content) dialog.close();
                            document.dispatchEvent(new Event('overtime-refresh-results'));
                        } catch (error) {
                            let alert = content.querySelector('[data-overtime-cancel-error]');
                            if (!alert) {
                                alert = content.createElement('div');
                                alert.className = 'hov-alert hov-alert--error';
                                alert.setAttribute('data-overtime-cancel-error', '');
                                alert.setAttribute('role', 'alert');
                                form.before(alert);
                            }
                            alert.textContent = error.message || 'Pembatalan lembur gagal. Silakan coba lagi.';
                            button.disabled = false;
                        }
                    });
                } catch (error) {
                    // Dokumen dari luar origin aplikasi tidak dapat dibaca.
                }
            });
            dialog.addEventListener('close', () => {
                frame.src = 'about:blank';
                if (refreshOnClose) window.location.reload();
                else opener?.focus();
            });
        })();
    </script>
    <script data-overtime-approval-modal>
        (() => {
            const dialog = document.getElementById('hom-approval-modal');
            const body = document.getElementById('hom-approval-modal-body');
            let opener = null;

            // Delegasi: baris tabel diganti oleh filter/pagination AJAX.
            document.addEventListener('click', (event) => {
                const chip = event.target.closest('button[data-overtime-approval]');
                const template = chip?.parentElement.querySelector('template[data-overtime-approval-template]');
                if (!template || typeof dialog.showModal !== 'function') return;
                opener = chip;
                body.replaceChildren(template.content.cloneNode(true));
                dialog.showModal();
            });

            document.getElementById('hom-approval-modal-close').addEventListener('click', () => dialog.close());
            dialog.addEventListener('click', (event) => {
                if (event.target === dialog) dialog.close();
            });
            dialog.addEventListener('close', () => {
                body.replaceChildren();
                if (opener?.isConnected) opener.focus();
                opener = null;
            });
        })();
    </script>
    <script data-overtime-attendance-modal>
        (() => {
            const modal = document.getElementById('overtime-attendance-modal');
            if (!modal) return;

            document.addEventListener('click', (event) => {
                const trigger = event.target.closest('[data-overtime-attendance]');
                if (!trigger) return;

                document.getElementById('overtime-attendance-name').textContent = trigger.dataset.overtimeAttendanceName;
                document.getElementById('overtime-attendance-date').textContent = trigger.dataset.overtimeAttendanceDate;
                const clockIns = JSON.parse(trigger.dataset.overtimeAttendanceClockIns || '[]');
                const clockOuts = JSON.parse(trigger.dataset.overtimeAttendanceClockOuts || '[]');
                const isEmpty = !clockIns.length && !clockOuts.length;
                document.getElementById('overtime-attendance-empty').hidden = !isEmpty;
                document.querySelector('#overtime-attendance-modal .hom-attendance-modal-times').style.display = isEmpty ? 'none' : '';
                renderOvertimeAttendanceTimes('overtime-attendance-clock-in', clockIns);
                renderOvertimeAttendanceTimes('overtime-attendance-clock-out', clockOuts);
                modal.style.display = 'flex';
                document.body.style.overflow = 'hidden';
            });

            function renderOvertimeAttendanceTimes(id, times) {
                const container = document.getElementById(id);
                container.replaceChildren();

                (times.length ? times : ['Belum tercatat']).forEach((time) => {
                    const value = document.createElement('strong');
                    value.textContent = time;
                    container.append(value);
                });
            }
        })();
    </script>
    <script data-overtime-copy-fee>
        (() => {
            async function copyText(text) {
                if (navigator.clipboard?.writeText && window.isSecureContext) {
                    await navigator.clipboard.writeText(text);
                    return;
                }
                // Fallback untuk akses HTTP non-secure (mis. intranet).
                const active = document.activeElement;
                const area = document.createElement('textarea');
                area.value = text;
                area.setAttribute('readonly', '');
                area.style.cssText = 'position:fixed;opacity:0';
                document.body.append(area);
                area.select();
                const ok = document.execCommand('copy');
                area.remove();
                active?.focus?.();
                if (!ok) throw new Error('copy failed');
            }

            // Delegasi di document: tetap jalan setelah isi tabel dimuat ulang (cari/filter/paginasi).
            document.addEventListener('click', async (event) => {
                const button = event.target.closest('[data-copy-fee]');
                if (!button) return;

                try {
                    await copyText(button.dataset.copyFee);
                } catch {
                    return;
                }

                const announce = button.nextElementSibling;
                announce.textContent = 'Tersalin';
                button.classList.add('is-copied');
                clearTimeout(button.copyTimer);
                button.copyTimer = setTimeout(() => {
                    announce.textContent = '';
                    button.classList.remove('is-copied');
                }, 2000);
            });
        })();
    </script>
    @include('hr._master_ajax')
    <script data-overtime-live-search>
        (() => {
            const form = document.getElementById('hom-filter-form');
            const panel = document.getElementById('hom-filter-panel');
            const toggle = document.getElementById('hom-filter-toggle');
            const badge = document.getElementById('hom-filter-badge');
            if (!form || !panel || !toggle || !badge) return;

            toggle.addEventListener('click', () => {
                panel.hidden = !panel.hidden;
                toggle.setAttribute('aria-expanded', String(!panel.hidden));
                toggle.classList.toggle('active', !panel.hidden || !badge.hidden);
            });

            // Mode tanggal: hanya input mode aktif yang tampil dan ikut terkirim.
            const modeSelect = document.getElementById('date_mode');
            const monthSelect = document.getElementById('period_month');
            const yearSelect = document.getElementById('period_year');
            const rangeText = document.getElementById('hom-period-range');
            const monthNames = @json($monthNames);
            const updatePeriodText = () => {
                const m = Number(monthSelect.value), y = Number(yearSelect.value);
                if (!m || !y) return;
                const startMonth = m === 1 ? 12 : m - 1, startYear = m === 1 ? y - 1 : y;
                rangeText.textContent = `26 ${monthNames[startMonth - 1]}${startYear !== y ? ' ' + startYear : ''}–25 ${monthNames[m - 1]} ${y}`;
            };
            const applyDateMode = () => {
                form.querySelectorAll('[data-date-mode-panel]').forEach((panel) => {
                    const active = panel.dataset.dateModePanel === modeSelect.value;
                    panel.hidden = !active;
                    panel.querySelectorAll('select, input').forEach((control) => { control.disabled = !active; });
                });
                updatePeriodText();
            };
            modeSelect.addEventListener('change', applyDateMode);
            monthSelect.addEventListener('change', updatePeriodText);
            yearSelect.addEventListener('change', updatePeriodText);

            const ajax = MasterAjax.init({
                form: '#hom-filter-form',
                search: '[data-overtime-live-search]',
                regions: ['[data-overtime-results]'],
                links: '[data-overtime-results] .hom-pagination a[href]',
                reset: '#hom-search-reset',
                viewportLoader: true,
                sync: ['#hom-search-reset', '#hom-filter-badge'],
                onUpdate() {
                    applyDateMode(); // setelah Reset, kontrol disalin dari server
                    toggle.classList.toggle('active', !panel.hidden || !badge.hidden);
                },
            });

            // Nama pada rekap memilih karyawan tepat (user_id); mengetik manual melepas pilihan.
            const userIdInput = document.getElementById('hom-user-id');
            const searchInput = document.getElementById('q');
            searchInput.addEventListener('input', () => { userIdInput.value = ''; });
            document.addEventListener('click', (event) => {
                const link = event.target.closest('a[data-recap-employee]');
                if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || !ajax) return;
                event.preventDefault();
                searchInput.value = link.dataset.name;
                userIdInput.value = link.dataset.userId;
                ajax.load(new URL(link.href, window.location.href));
            });

            document.addEventListener('overtime-refresh-results', () => ajax?.refresh());
        })();
    </script>

    @push('styles')
    <link rel="stylesheet" href="{{ asset('vendor/flatpickr/4.6.13/flatpickr.min.css') }}">
    <style>
        /* ========== HEADER (x-slot) ========== */
        .section-header-inline { display: flex; align-items: center; gap: 10px; }
        .section-icon {
            width: 32px; height: 32px; border-radius: 8px;
            display: flex; align-items: center; justify-content: center; flex-shrink: 0;
        }
        .section-icon svg { width: 16px; height: 16px; }
        .section-title {
            margin: 0; font-size: 1rem; font-weight: 800; color: var(--text-primary, #111827);
            letter-spacing: -0.01em; line-height: 1.25;
        }
        .section-subtitle { margin: 0; font-size: 0.8125rem; color: var(--text-muted, #6B7280); font-weight: 500; line-height: 1.35; }
        .icon-navy { background: rgba(10, 61, 98, 0.08); color: var(--primary-dark, #0A3D62); }

        /* Label .sr-only (header Aksi) diposisikan absolut; ancestor relatif menjaganya di area hasil, bukan memanjangkan scroll halaman. */
        [data-overtime-results] { position: relative; }

        .sr-only {
            position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px;
            overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border: 0;
        }

        /* ========== ALERTS ========== */
        .hom-alert {
            display: flex; align-items: center; gap: 10px; padding: 10px 14px;
            border-radius: 10px; margin-bottom: 12px; font-size: 13px; font-weight: 500;
        }
        .hom-alert--success { background: rgba(34, 197, 94, 0.08); border: 1px solid rgba(34, 197, 94, 0.25); color: #16a34a; }
        .hom-alert--error   { background: rgba(239, 68, 68, 0.08); border: 1px solid rgba(239, 68, 68, 0.25); color: #dc2626; }
        .hom-date-error {
            margin: 0 0 12px; padding: 10px 14px; color: #b91c1c; font-size: 13px; font-weight: 600;
            background: rgba(239, 68, 68, 0.08); border: 1px solid rgba(239, 68, 68, 0.25); border-radius: 10px;
        }
        .hom-btn-reset[hidden], .hom-filter-panel[hidden], .hom-filter-badge[hidden], #hom-cancel-success[hidden] { display: none; }

        /* ========== UNIFIED TOOLBAR ========== */
        .hom-toolbar {
            background: var(--white, #fff); border: 1px solid var(--border, #e5e7eb); border-radius: 12px;
            padding: 10px; margin-bottom: 12px; box-sizing: border-box;
        }
        .hom-toolbar-row { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
        .hom-search-wrap { position: relative; flex: 1 1 100%; min-width: 0; }
        .hom-search-icon {
            position: absolute; top: 50%; left: 12px; color: var(--text-light, #9ca3af);
            pointer-events: none; transform: translateY(-50%);
        }
        .hom-search-input {
            width: 100%; box-sizing: border-box; height: 38px; padding: 0 12px 0 36px;
            border: 1.5px solid var(--border, #d1d5db); border-radius: 10px; font-size: 13px;
            color: var(--text-primary, #111827); background: var(--white, #fff); outline: none; font-family: inherit;
            transition: border-color .15s ease, box-shadow .15s ease;
        }
        .hom-search-input:focus,
        .hom-input:focus { border-color: var(--primary, #145da0); box-shadow: 0 0 0 3px rgba(20, 93, 160, 0.1); }
        .hom-search-input::placeholder { color: var(--text-light, #9ca3af); }

        .hom-btn-toggle,
        .hom-btn-reset {
            display: inline-flex; align-items: center; justify-content: center; gap: 6px;
            height: 38px; padding: 0 14px; box-sizing: border-box; border-radius: 10px;
            font-size: 13px; font-weight: 600; white-space: nowrap; text-decoration: none;
            font-family: inherit; cursor: pointer; flex: 1 1 auto; transition: all .15s ease;
            background: var(--white, #fff); color: var(--text-muted, #6b7280); border: 1.5px solid var(--border, #d1d5db);
        }
        .hom-btn-toggle:hover { border-color: var(--primary, #145da0); color: var(--primary, #145da0); }
        .hom-btn-toggle.active { background: var(--primary, #145da0); border-color: var(--primary, #145da0); color: #fff; }
        .hom-btn-toggle.active svg { stroke: #fff; }
        .hom-filter-badge {
            min-width: 18px; padding: 1px 6px; color: #fff; font-size: 10px; font-weight: 700;
            text-align: center; background: var(--error, #dc2626); border-radius: 10px;
        }
        .hom-btn-toggle.active .hom-filter-badge { background: rgba(255, 255, 255, 0.3); }
        .hom-btn-reset:hover { color: #dc2626; background: #fef2f2; border-color: #fecaca; }

        /* ========== FILTER PANEL ========== */
        .hom-filter-panel {
            margin-top: 10px; padding-top: 10px; border-top: 1px solid var(--border-light, #e5e7eb);
        }
        .hom-filter-grid { display: grid; grid-template-columns: minmax(0, 1fr); gap: 10px; }
        .hom-filter-group { display: grid; grid-template-columns: minmax(0, 1fr); gap: 10px; align-content: start; min-width: 0; }
        .hom-filter-field { display: flex; flex-direction: column; gap: 4px; min-width: 0; }
        .hom-filter-field[hidden] { display: none; }
        .hom-filter-field label {
            color: var(--text-muted, #6b7280); font-size: 11px; font-weight: 600;
            letter-spacing: 0.04em; text-transform: uppercase;
        }
        .hom-input {
            width: 100%; box-sizing: border-box; height: 36px; padding: 0 10px;
            border: 1.5px solid var(--border, #d1d5db); border-radius: 9px; font-size: 13px;
            color: var(--text-primary, #111827); background: var(--white, #fff); outline: none; font-family: inherit;
            transition: border-color .15s ease, box-shadow .15s ease;
        }
        .hom-period-selects { display: grid; grid-template-columns: 2fr 1fr; gap: 8px; }
        .hom-period-range { margin: 4px 0 0; color: var(--text-muted, #6b7280); font-size: 11.5px; font-weight: 500; }
        .hom-filter-actions { display: flex; align-items: flex-end; justify-content: flex-end; grid-column: 1 / -1; }
        .hom-btn-apply {
            display: inline-flex; align-items: center; justify-content: center;
            height: 36px; padding: 0 18px; width: 100%; box-sizing: border-box;
            background: var(--primary, #145da0); color: #fff; border: none; border-radius: 9px;
            font-size: 13px; font-weight: 600; cursor: pointer; font-family: inherit;
            transition: background .15s ease;
        }
        .hom-btn-apply:hover { background: var(--primary-dark, #0d4a83); }

        /* ========== SECTION BAR ========== */
        .hom-section-bar {
            display: flex; flex-wrap: wrap; align-items: baseline; justify-content: space-between;
            gap: 4px 12px; margin: 14px 2px 8px;
        }
        .hom-section-bar:first-child { margin-top: 2px; }
        .hom-section-heading {
            margin: 0; color: var(--text-primary, #111827); font-size: 13.5px; font-weight: 800;
            letter-spacing: -0.01em;
        }
        .hom-section-meta { font-size: 12px; color: var(--text-muted, #6b7280); }
        .hom-section-meta strong { color: var(--text-secondary, #374151); font-weight: 700; }

        /* ========== RECAP TABLE ========== */
        .hom-recap-card {
            background: var(--white, #fff); border: 1px solid var(--border, #e5e7eb); border-radius: 12px;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03); overflow: hidden; margin-bottom: 12px;
        }
        .hom-table-wrapper { width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; }
        .hom-summary-card { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .hom-summary-item { display: flex; flex-direction: column; gap: 4px; padding: 12px 14px; min-width: 0; }
        .hom-summary-item + .hom-summary-item { border-left: 1px solid var(--border, #e5e7eb); }
        .hom-summary-label { font-size: 11.5px; font-weight: 600; color: var(--text-muted, #6b7280); }
        .hom-summary-value { font-size: 15px; font-weight: 800; color: var(--text-primary, #111827); font-variant-numeric: tabular-nums; overflow-wrap: anywhere; text-align: center; }
        .hom-summary-value--total { color: var(--primary-dark, #0A3D62); }
        .hom-recap-table { width: 100%; border-collapse: collapse; }
        .hom-recap-table th {
            padding: 9px 14px; color: var(--text-muted, #6B7280); font-size: 11px; font-weight: 700;
            text-align: left; text-transform: uppercase; letter-spacing: 0.04em;
            background: var(--gray-50, #F5F7FA); border-bottom: 1px solid var(--border, #E5E7EB);
            white-space: nowrap;
        }
        .hom-recap-table td {
            padding: 9px 14px; color: var(--text-primary, #1f2937); font-size: 13px; font-weight: 600;
            border-bottom: 1px solid var(--border-light, #E5E7EB);
        }
        .hom-recap-table tbody tr:last-child td { border-bottom: none; }
        .hom-recap-table tbody tr:hover td { background: rgba(20, 93, 160, 0.03); }
        .hom-recap-table th:nth-child(n+2),
        .hom-recap-table td:nth-child(n+2) { text-align: center; white-space: nowrap; font-variant-numeric: tabular-nums; }
        .hom-recap-table td:nth-child(4), .hom-recap-table td:last-child { font-weight: 800; color: var(--primary-dark, #0A3D62); }
        .hom-recap-table tbody tr td.hom-recap-grand, .hom-summary-item--grand { background: rgba(34, 197, 94, 0.05); }
        .hom-recap-table tbody tr td.hom-recap-grand, .hom-summary-item--grand .hom-summary-value--total { color: #15803d; font-weight: 700; }
        .hom-copy-wrap { display: inline-flex; align-items: center; gap: 6px; }
        .hom-copy-btn { display: inline-flex; padding: 3px; border: 0; border-radius: 4px; background: transparent; color: #15803d; cursor: pointer; opacity: 0.7; }
        .hom-copy-btn:hover, .hom-copy-btn:focus-visible, .hom-copy-btn.is-copied { opacity: 1; background: rgba(34, 197, 94, 0.15); }
        .hom-copy-btn .hom-icon-check, .hom-copy-btn.is-copied .hom-icon-copy { display: none; }
        .hom-copy-btn.is-copied .hom-icon-check { display: block; }
        .hom-recap-table .hom-recap-name { min-width: 140px; }
        .hom-recap-name { overflow-wrap: anywhere; }
        .hom-recap-link { color: inherit; text-decoration: none; }
        .hom-recap-link:hover,
        .hom-recap-link:focus-visible { color: var(--primary, #145da0); text-decoration: underline; outline: none; }
        .hom-recap-empty { color: var(--text-muted, #6B7280) !important; font-weight: 500 !important; text-align: center !important; padding: 20px 14px !important; }
        .hom-pagination { margin-top: 14px; }
        .hom-pagination.hom-pagination--recap { margin: -2px 0 14px; }

        /* ========== HISTORY TABLE (mobile-first: kartu ringkas) ========== */
        .hom-table-card { background: transparent; }
        .hom-table { width: 100%; border-collapse: collapse; }
        .hom-table thead { display: none; }
        .hom-table tbody { display: flex; flex-direction: column; gap: 8px; }
        .hom-row {
            display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px 12px;
            background: var(--white, #fff); border: 1px solid var(--border, #e5e7eb); border-radius: 12px;
            padding: 12px; box-sizing: border-box;
        }
        .hom-td { display: block; min-width: 0; }
        .hom-td[data-label]::before {
            content: attr(data-label); display: block; font-size: 10px; font-weight: 600;
            text-transform: uppercase; letter-spacing: .04em; color: var(--text-light, #9ca3af); margin-bottom: 2px;
        }
        .hom-td--employee { grid-column: 1 / -1; }
        .hom-td--action   { grid-column: 1 / -1; }

        .hom-employee-name {
            font-size: 14px; font-weight: 700; color: var(--text-primary, #111827); line-height: 1.3;
        }
        .hom-employee-name--button {
            padding: 0; border: 0; background: transparent; font: inherit; font-weight: 700;
            text-align: left; cursor: pointer;
        }
        .hom-employee-name--button:hover,
        .hom-employee-name--button:focus-visible { color: var(--primary, #145da0); text-decoration: underline; outline: none; }
        .hom-employee-role { font-size: 11.5px; color: var(--text-muted, #6B7280); margin-top: 1px; line-height: 1.35; }

        .hom-text-date { font-weight: 600; color: var(--text-primary, #1f2937); font-size: 13px; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .hom-time-line { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; }
        .hom-duration-pill {
            display: inline-flex; align-items: center; padding: 2px 7px; border-radius: 6px;
            background: rgba(20, 93, 160, 0.08); color: var(--primary-dark, #0A3D62);
            font-size: 11.5px; font-weight: 700; white-space: nowrap;
        }
        .hom-break-note { display: block; margin-top: 2px; color: var(--text-muted, #6B7280); font-size: 11px; font-weight: 500; }

        .hom-badge {
            display: inline-flex; align-items: center; padding: 3px 9px; border-radius: 9999px;
            font-size: 10.5px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.03em;
            white-space: nowrap; line-height: 1.3;
        }
        .hom-badge--success { background: rgba(34, 197, 94, 0.12); color: #15803d; }
        .hom-badge--error   { background: rgba(239, 68, 68, 0.12); color: #b91c1c; }
        .hom-badge--warning { background: rgba(245, 158, 11, 0.14); color: #a16207; }
        .hom-badge--info    { background: rgba(59, 130, 246, 0.12); color: #1d4ed8; }
        .hom-badge--gray    { background: var(--gray-100, #f3f4f6); color: var(--text-muted, #6b7280); }

        /* Chip status: tombol pembuka modal Persetujuan Lembur */
        .hom-badge-btn { border: 0; font-family: inherit; cursor: pointer; }
        .hom-badge-btn:hover { filter: brightness(0.95); }
        .hom-badge-btn:focus-visible { outline: 2px solid var(--primary, #145da0); outline-offset: 2px; }

        .hom-clockout-btn {
            display: inline-flex; align-items: center; justify-content: center;
            padding: 3px 9px; border-radius: 6px; border: 1px solid transparent;
            background: var(--gray-50, #f8fafc); color: var(--text-primary, #1f2937);
            font-family: inherit; font-size: 12.5px; font-weight: 700; font-variant-numeric: tabular-nums;
            cursor: pointer; white-space: nowrap; transition: all .15s ease;
        }
        .hom-clockout-btn:hover { border-color: var(--primary, #145da0); }
        .hom-clockout-btn.hom-clockout--match { background: rgba(34, 197, 94, 0.1); color: #15803d; }
        .hom-clockout-btn.hom-clockout--short { background: rgba(239, 68, 68, 0.1); color: #b91c1c; }
        .hom-clockout-btn.hom-clockout--empty { background: transparent; color: var(--text-light, #9ca3af); font-weight: 500; }
        .hom-clockout-btn.hom-clockout--empty:hover { background: var(--gray-50, #f8fafc); color: var(--primary, #145da0); }

        .hom-btn-detail {
            display: inline-flex; align-items: center; justify-content: center; width: 100%;
            height: 32px; padding: 0 12px; box-sizing: border-box; border-radius: 8px;
            border: 1.5px solid var(--border, #d1d5db); background: var(--white, #fff); color: var(--text-secondary, #374151);
            font-size: 12.5px; font-weight: 600; text-decoration: none; transition: all .15s ease;
        }
        .hom-btn-detail:hover { background: var(--primary, #145da0); border-color: var(--primary, #145da0); color: #fff; }

        .hom-row-empty {
            display: block; background: var(--white, #fff); border: 1px solid var(--border, #e5e7eb); border-radius: 12px;
        }
        .hom-row-empty td { display: block; text-align: center; padding: 36px 20px; }
        .hom-empty-title { font-size: 14px; font-weight: 600; color: var(--text-secondary, #374151); margin: 0 0 4px; }
        .hom-empty-desc { font-size: 12.5px; color: var(--text-muted, #6B7280); margin: 0; }

        /* ========== MODALS ========== */
        #hom-detail-modal {
            width: min(620px, calc(100% - 28px));
            max-width: none;
            height: min(620px, 86vh);
            max-height: calc(100% - 28px);
            padding: 0;
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            background: #ffffff;
            box-shadow: 0 24px 48px -12px rgba(15, 23, 42, 0.25);
            overflow: hidden;
        }
        #hom-detail-modal[open] { display: flex; flex-direction: column; }
        #hom-detail-modal::backdrop { background: rgba(15, 23, 42, 0.48); backdrop-filter: blur(2px); }
        .hom-detail-modal-header {
            display: flex; align-items: center; justify-content: space-between; gap: 12px;
            padding: 14px 20px; background: #ffffff; border-bottom: 1px solid #e5e7eb;
        }
        .hom-detail-modal-header h2 { margin: 0; font-size: 15px; font-weight: 700; color: #111827; line-height: 1.3; }
        .hom-detail-modal-header button {
            display: inline-flex; align-items: center; justify-content: center; width: 32px; height: 32px;
            padding: 0; border: 1px solid #e5e7eb; border-radius: 8px; background: #ffffff;
            color: #6b7280; cursor: pointer; transition: all 0.15s ease; flex-shrink: 0;
        }
        .hom-detail-modal-header button:hover { background: #fef2f2; border-color: #fecaca; color: #dc2626; }
        #hom-detail-frame { width: 100%; min-height: 0; flex: 1; border: 0; background: #ffffff; }

        #hom-approval-modal {
            width: min(440px, calc(100% - 28px)); max-width: none; padding: 0;
            border: 1px solid #e5e7eb; border-radius: 14px; background: #ffffff;
            box-shadow: 0 24px 48px -12px rgba(15, 23, 42, 0.25); overflow: hidden;
        }
        #hom-approval-modal::backdrop { background: rgba(15, 23, 42, 0.48); backdrop-filter: blur(2px); }
        .hom-approval-modal-body { padding: 16px 20px 18px; color: #374151; font-size: 13px; overflow-wrap: anywhere; }
        .hom-approval-meta { display: flex; flex-wrap: wrap; align-items: baseline; justify-content: space-between; gap: 4px 12px; margin-bottom: 10px; color: #111827; }
        .hom-approval-meta span { color: #6b7280; font-size: 12px; }
        .hom-approval-status { display: flex; align-items: center; gap: 8px; }
        .hom-approval-note { margin-top: 4px; padding: 8px 10px; color: #b91c1c; background: rgba(239, 68, 68, 0.08); border-radius: 8px; line-height: 1.4; }
        .hom-history { margin-top: 14px; padding-top: 12px; border-top: 1px solid #e5e7eb; }
        .hom-history-title { margin: 0 0 8px; font-size: 12px; font-weight: 700; color: #111827; text-transform: uppercase; letter-spacing: 0.04em; }
        .hom-history-empty { margin: 0; color: #6b7280; font-size: 12.5px; }
        .hom-history-list { display: flex; flex-direction: column; gap: 8px; margin: 0; padding: 0; list-style: none; max-height: 50vh; overflow-y: auto; }
        .hom-history-item { padding: 8px 10px; border: 1px solid #e5e7eb; border-radius: 8px; background: #f9fafb; }
        .hom-history-head { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 2px 8px; color: #111827; }
        .hom-history-head time { color: #6b7280; font-size: 12px; font-variant-numeric: tabular-nums; }
        .hom-history-actor { margin-top: 2px; color: #374151; font-size: 12.5px; }
        .hom-history-note { margin-top: 4px; color: #111827; white-space: pre-line; line-height: 1.45; }
        .hom-history-note--missing { color: #6b7280; font-style: italic; }

        #overtime-attendance-modal .modal-card { max-width: 520px; }
        .hom-attendance-modal-meta { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 16px; color: #111827; }
        .hom-attendance-modal-meta span { padding: 3px 8px; color: #176b42; font-size: 11px; font-weight: 700; background: #e9f8ef; border-radius: 999px; }
        .hom-attendance-modal-times { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
        .hom-attendance-modal-times section { padding: 16px; border: 1px solid #e2e8f0; border-radius: 12px; background: #f8fafc; }
        .hom-attendance-modal-times span { display: block; margin-bottom: 6px; color: #64748b; font-size: 12px; font-weight: 700; text-transform: uppercase; }
        .hom-attendance-modal-times strong { display: block; color: #111827; font-size: 20px; overflow-wrap: anywhere; }
        .hom-attendance-modal-times strong + strong { margin-top: 6px; }
        .hom-attendance-modal-empty { margin: 0; padding: 16px; color: #64748b; font-size: 14px; text-align: center; background: #f8fafc; border-radius: 12px; }
        .hom-attendance-modal-empty[hidden] { display: none; }

        @media (max-width: 480px) {
            .hom-attendance-modal-times { grid-template-columns: 1fr; }
            .hom-recap-table th, .hom-recap-table td { padding: 8px 6px; font-size: 11.5px; white-space: normal !important; }
            .hom-recap-table .hom-recap-name { min-width: 0; }
            .hom-recap-table th { font-size: 10px; letter-spacing: 0; }
            .hom-summary-item { padding: 10px 8px; }
            .hom-summary-label { font-size: 10.5px; }
            .hom-summary-value { font-size: 13px; }
        }

        /* ========== TABLET (640px+) ========== */
        @media (min-width: 640px) {
            .hom-search-wrap { flex: 1 1 240px; }
            .hom-btn-toggle,
            .hom-btn-reset { flex: 0 0 auto; }
            .hom-filter-group--others { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .hom-btn-apply { width: auto; }
            .hom-row { grid-template-columns: repeat(4, minmax(0, 1fr)) auto; align-items: start; }
            .hom-td--employee { grid-column: 1 / -1; }
            .hom-td--action { grid-column: auto; align-self: center; }
            .hom-btn-detail { width: auto; }
        }

        /* ========== DESKTOP (1024px+): tabel master padat & jelas ========== */
        @media (min-width: 1024px) {
            /* Grup tanggal di kiri; label grup kanan sejajar dengan label Mode Tanggal (align start). */
            .hom-filter-grid { grid-template-columns: minmax(220px, 280px) minmax(0, 1fr); align-items: start; column-gap: 14px; }

            .hom-table-card {
                background: var(--white, #fff); border: 1px solid var(--border, #e5e7eb); border-radius: 12px;
                box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03);
            }
            .hom-table-scroll { overflow-x: auto; border-radius: 12px; }
            .hom-table { display: table; width: 100%; min-width: 860px; }
            .hom-table thead { display: table-header-group; }
            .hom-table tbody { display: table-row-group; }
            .hom-table th {
                padding: 10px 14px; text-align: left; white-space: nowrap;
                font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .04em;
                color: var(--text-muted, #6b7280); background: var(--gray-50, #f5f7fa);
                border-bottom: 1px solid var(--border, #e5e7eb);
            }
            .hom-row {
                display: table-row; background: transparent; border: none; border-radius: 0; padding: 0;
            }
            .hom-row:hover { background: rgba(20, 93, 160, 0.03); }
            .hom-row + .hom-row .hom-td { border-top: 1px solid var(--border-light, #e5e7eb); }
            .hom-td { display: table-cell; padding: 10px 14px; vertical-align: middle; }
            .hom-td[data-label]::before { display: none; }
            .hom-td--employee { min-width: 200px; max-width: 260px; }
            .hom-td--date { white-space: nowrap; }
            .hom-td--time { white-space: nowrap; }
            .hom-td--clockout { white-space: nowrap; }
            .hom-td--action { width: 1%; white-space: nowrap; text-align: right; }

            .hom-row-empty { display: table-row; border: none; }
            .hom-row-empty td { display: table-cell; }
        }

        /* Desktop lebar: Status, PT, Jabatan, Lokasi Absen dalam satu baris. */
        @media (min-width: 1280px) {
            .hom-filter-group--others { grid-template-columns: repeat(4, minmax(0, 1fr)); }
        }
    </style>
    @endpush
</x-app>
