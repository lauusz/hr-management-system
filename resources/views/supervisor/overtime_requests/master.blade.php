<x-app title="Daftar Lembur Bawahan">
    <x-slot name="header">
        <div class="section-header-inline">
            <div class="section-icon icon-navy">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                </svg>
            </div>
            <div>
                <h1 class="section-title">Daftar Lembur</h1>
                <p class="section-subtitle">Riwayat pengajuan lembur staf di bawah supervisi Anda</p>
            </div>
        </div>
    </x-slot>

    @if (session('success'))
        <div class="som-alert som-alert--success">
            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="som-alert som-alert--error">
            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="10"/>
                <line x1="12" y1="8" x2="12" y2="12"/>
                <line x1="12" y1="16" x2="12.01" y2="16"/>
            </svg>
            {{ session('error') }}
        </div>
    @endif

    {{-- ============================================== --}}
    {{-- FILTER CARD                                  --}}
    {{-- ============================================== --}}
    @php
        $monthNames = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        $startMonth = $periodMonth === 1 ? 12 : $periodMonth - 1;
        $startYear = $periodMonth === 1 ? $periodYear - 1 : $periodYear;
        $periodText = '26 '.$monthNames[$startMonth - 1].($startYear !== $periodYear ? ' '.$startYear : '').'–25 '.$monthNames[$periodMonth - 1].' '.$periodYear;
        $activeFilterCount = (int) $dateFilterActive + (int) request()->filled('status');
        $hasAdvancedFilter = $activeFilterCount > 0;
        $statusLabels = [
            \App\Models\OvertimeRequest::STATUS_PENDING_SUPERVISOR => 'Menunggu Approval',
            \App\Models\OvertimeRequest::STATUS_APPROVED_SUPERVISOR => 'Disetujui',
            \App\Models\OvertimeRequest::STATUS_APPROVED_HRD => 'Disetujui',
            \App\Models\OvertimeRequest::STATUS_REJECTED => 'Ditolak',
            \App\Models\OvertimeRequest::STATUS_CANCELLED => 'Dibatalkan',
        ];
    @endphp
    <div class="lm-filter-card">
        <form method="GET" action="{{ route('supervisor.overtime-requests.master') }}" id="filterForm">
            <div class="lm-search-row">
                <div class="lm-search-input-wrap">
                    <svg class="lm-search-icon" width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <input type="hidden" name="user_id" id="som-user-id" value="{{ $selectedUserId ?? '' }}">
                    <input type="search" id="q" name="q" value="{{ request('q') }}" placeholder="Cari nama karyawan..." autocomplete="off" class="lm-search-input" aria-label="Cari nama karyawan">
                </div>
                <a href="{{ route('supervisor.overtime-requests.master') }}" id="searchReset" class="lm-btn-reset" @if(trim((string) request('q')) === '' && empty($selectedUserId) && !$hasAdvancedFilter) hidden @endif>
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    Reset
                </a>
                <button type="button" id="filterToggle" class="lm-btn-toggle-filter {{ $hasAdvancedFilter ? 'active' : '' }}" aria-controls="filterPanel" aria-expanded="{{ $hasAdvancedFilter ? 'true' : 'false' }}">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
                    Filter
                    <span id="filterBadge" class="lm-filter-badge" @if(!$hasAdvancedFilter) hidden @endif>{{ $activeFilterCount }}</span>
                </button>
            </div>
            <div class="lm-filter-panel" id="filterPanel" @if(!$hasAdvancedFilter) hidden @endif>
                <div class="lm-filter-grid">
                    <div class="lm-filter-group">
                        <label class="lm-filter-label" for="date_mode">Tanggal Lembur</label>
                        <select name="date_mode" id="date_mode" class="lm-filter-input">
                            <option value="period" @selected($dateMode === 'period')>Berdasarkan Periode</option>
                            <option value="manual" @selected($dateMode === 'manual')>Rentang Manual</option>
                        </select>
                        <div data-date-mode-panel="period" @if($dateMode !== 'period') hidden @endif>
                            <div class="lm-period-selects">
                                <select name="period_month" id="period_month" class="lm-filter-input" aria-label="Bulan periode" @disabled($dateMode !== 'period')>
                                    @foreach($monthNames as $i => $monthName)
                                        <option value="{{ $i + 1 }}" @selected($periodMonth === $i + 1)>{{ $monthName }}</option>
                                    @endforeach
                                </select>
                                <select name="period_year" id="period_year" class="lm-filter-input" aria-label="Tahun periode" @disabled($dateMode !== 'period')>
                                    @for($y = 2020; $y <= max(now()->year + 1, $periodYear); $y++)
                                        <option value="{{ $y }}" @selected($periodYear === $y)>{{ $y }}</option>
                                    @endfor
                                </select>
                            </div>
                            <p class="lm-period-range" id="lm-period-range">{{ $periodText }}</p>
                        </div>
                        <div data-date-mode-panel="manual" @if($dateMode !== 'manual') hidden @endif>
                            <input type="text" id="date_range" name="date_range" value="{{ $overtimeDateRange ?? '' }}" placeholder="Pilih rentang tanggal" class="lm-filter-input" autocomplete="off" aria-label="Rentang tanggal lembur" @disabled($dateMode !== 'manual')>
                        </div>
                    </div>
                    <div class="lm-filter-group">
                        <label class="lm-filter-label" for="status">Status</label>
                        <select name="status" id="status" class="lm-filter-input">
                            <option value="">Semua Status</option>
                            @foreach($statusOptions as $opt)
                                <option value="{{ $opt }}" @selected(request('status') === $opt)>{{ $statusLabels[$opt] ?? $opt }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="lm-filter-actions"><button type="submit" class="lm-btn-apply">Terapkan Filter</button></div>
                </div>
            </div>
        </form>
    </div>

    {{-- ============================================== --}}
    {{-- TABLE CARD                                   --}}
    {{-- ============================================== --}}
    <div data-supervisor-overtime-results aria-live="polite" aria-busy="false">

    @if($dateError ?? null)
        <p class="som-date-error" role="alert">{{ $dateError }}</p>
    @endif

    @if($approvedRecap ?? null)
        @php
            $formatRecap = fn (int $m) => intdiv($m, 60) > 0
                ? intdiv($m, 60).' jam'.($m % 60 ? ' '.($m % 60).' menit' : '')
                : ($m ? $m.' menit' : '0 jam');
            // Versi singkat untuk mobile (26j 30m, 38j, 30m, 0j); versi lengkap tetap untuk desktop dan pembaca layar.
            $formatShort = fn (int $m) => intdiv($m, 60) > 0
                ? intdiv($m, 60).'j'.($m % 60 ? ' '.($m % 60).'m' : '')
                : ($m ? $m.'m' : '0j');
            $duration = fn (int $m) => new \Illuminate\Support\HtmlString('<span class="som-dur-full">'.e($formatRecap($m)).'</span><span class="som-dur-short" aria-hidden="true">'.e($formatShort($m)).'</span>');
        @endphp
        <h2 class="som-section-heading som-section-heading--recap">Total Lembur Disetujui</h2>
        <div class="som-card som-card--table som-card--recap">
            <div class="som-table-wrapper">
                <table class="som-recap-table">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Total Lembur</th>
                            <th>Total Jam Senin–Sabtu</th>
                            <th>Total Jam Minggu</th>
                            <th>Grand Total (Jam)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($approvedRecap as $row)
                            <tr class="som-recap-row">
                                <td class="som-recap-name" data-label="Nama">
                                    <a href="{{ request()->fullUrlWithQuery(['user_id' => $row['user_id'], 'q' => $row['name'], 'page' => null, 'recap_page' => null]) }}" class="som-recap-link" data-recap-employee data-user-id="{{ $row['user_id'] }}" data-name="{{ $row['name'] }}">
                                        <span>{{ $row['name'] }}</span>
                                        <svg class="som-recap-chevron" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                    </a>
                                </td>
                                <td class="som-recap-count" data-label="Total Lembur">{{ $row['count'] }}<span class="som-recap-unit" aria-hidden="true">x</span></td>
                                <td class="som-recap-weekdays" data-label="Sen–Sab">{{ $duration($row['weekdays']) }}</td>
                                <td class="som-recap-sunday" data-label="Minggu">{{ $duration($row['sunday']) }}</td>
                                <td class="som-recap-total" data-label="Grand Total"><span class="som-recap-total-pill">{{ $duration($row['total']) }}</span></td>
                            </tr>
                        @empty
                            <tr class="som-recap-empty-row"><td colspan="5" class="som-recap-empty">Tidak ada lembur Disetujui pada rentang dan pencarian ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($approvedRecap->hasPages())
            <div class="som-pagination som-pagination--recap">
                <x-pagination :items="$approvedRecap" :preserve-query="true" />
            </div>
        @endif
    @endif

    <h2 class="som-section-heading">Riwayat Lembur</h2>

    <div class="som-card som-card--table">
        <div class="som-table-wrapper">
            <table class="som-table">
                <thead>
                    <tr>
                        <th style="width: 50px;">#</th>
                        <th>Karyawan</th>
                        <th>Tgl Pengajuan</th>
                        <th>Tgl Lembur</th>
                        <th>Durasi</th>
                        <th>Status</th>
                        <th style="width: 90px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($overtimes as $i => $overtime)
                        @php
                            $st = $overtime->status;
                            $badgeClass = 'som-badge--gray';
                            $statusLabel = $overtime->status_label;
                            $statusIcon = '';

                            if (in_array($st, [\App\Models\OvertimeRequest::STATUS_APPROVED_SUPERVISOR, \App\Models\OvertimeRequest::STATUS_APPROVED_HRD])) {
                                $badgeClass = 'som-badge--success';
                                $statusIcon = '<svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>';
                            } elseif ($st === \App\Models\OvertimeRequest::STATUS_REJECTED) {
                                $badgeClass = 'som-badge--error';
                                $statusIcon = '<svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>';
                            } elseif ($st === \App\Models\OvertimeRequest::STATUS_PENDING_SUPERVISOR) {
                                $badgeClass = 'som-badge--warning';
                                $statusIcon = '<svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>';
                            } elseif ($st === \App\Models\OvertimeRequest::STATUS_CANCELLED) {
                                $badgeClass = 'som-badge--gray';
                                $statusIcon = '<svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>';
                            }
                        @endphp
                        <tr class="som-data-row">
                            <td class="som-row-number som-text-muted som-text-center">
                                {{ $overtimes->firstItem() + $i }}
                            </td>
                            <td class="som-row-employee">
                                <div class="som-employee">
                                    <div class="som-employee-avatar">{{ substr($overtime->user->name, 0, 1) }}</div>
                                    <div class="som-employee-info">
                                        <span class="som-employee-name">{{ $overtime->user->name }}</span>
                                        <span class="som-employee-role">{{ $overtime->user->position->name ?? 'Staff' }}</span>
                                    </div>
                                </div>
                            </td>
                            <td class="som-row-submitted som-text-muted">
                                {{ $overtime->created_at->translatedFormat('j F Y') }}
                                <div class="som-text-muted som-text-xs">{{ $overtime->created_at->format('H:i') }}</div>
                            </td>
                            <td class="som-row-overtime">
                                <span class="som-text-date">{{ $overtime->overtime_date->translatedFormat('j F Y') }}</span>
                                <div class="som-text-muted som-text-xs">{{ $overtime->start_time->format('H:i') }} - {{ $overtime->end_time->format('H:i') }} {{ $overtime->zone_label }}</div>
                            </td>
                            <td class="som-row-duration">
                                <span class="som-duration">{{ $overtime->duration_human }}</span>
                            </td>
                            <td class="som-row-status">
                                <span class="som-badge {{ $badgeClass }}">
                                    {!! $statusIcon !!}
                                    {{ $statusLabel }}
                                </span>
                            </td>
                            <td class="som-row-action som-text-right">
                                <a href="{{ route('supervisor.overtime-requests.show', $overtime->id) }}" class="som-action-link">
                                    Detail
                                    <svg class="som-action-chevron" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/></svg>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr class="som-empty-row">
                            <td colspan="7" class="som-empty-cell">
                                <div class="som-empty">
                                    <div class="som-empty-icon">
                                        <svg width="40" height="40" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                    </div>
                                    <h3 class="som-empty-title">Belum Ada Data</h3>
                                    <p class="som-empty-desc">Belum ada riwayat lembur dari bawahan Anda.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($overtimes->hasPages())
        <div class="som-pagination">
            <x-pagination :items="$overtimes" :preserve-query="true" />
        </div>
    @endif
    </div>

    <link rel="stylesheet" href="{{ asset('vendor/flatpickr/4.6.13/flatpickr.min.css') }}">
    <script src="{{ asset('vendor/flatpickr/4.6.13/flatpickr.min.js') }}"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            flatpickr("#date_range", {
                mode: "range",
                dateFormat: "Y-m-d",
                allowInput: true,
                locale: { rangeSeparator: " to " }
            });
        });
    </script>
    @include('hr._master_ajax')
    <script data-supervisor-overtime-search>
        (() => {
            const form = document.getElementById('filterForm');
            const panel = document.getElementById('filterPanel');
            const toggle = document.getElementById('filterToggle');
            const badge = document.getElementById('filterBadge');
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
            const rangeText = document.getElementById('lm-period-range');
            const monthNames = @json($monthNames);
            const updatePeriodText = () => {
                const m = Number(monthSelect.value), y = Number(yearSelect.value);
                if (!m || !y) return;
                const startMonth = m === 1 ? 12 : m - 1, startYear = m === 1 ? y - 1 : y;
                rangeText.textContent = `26 ${monthNames[startMonth - 1]}${startYear !== y ? ' ' + startYear : ''}–25 ${monthNames[m - 1]} ${y}`;
            };
            const applyDateMode = () => {
                form.querySelectorAll('[data-date-mode-panel]').forEach((p) => {
                    const active = p.dataset.dateModePanel === modeSelect.value;
                    p.hidden = !active;
                    p.querySelectorAll('select, input').forEach((control) => { control.disabled = !active; });
                });
                updatePeriodText();
            };
            modeSelect.addEventListener('change', applyDateMode);
            monthSelect.addEventListener('change', updatePeriodText);
            yearSelect.addEventListener('change', updatePeriodText);

            const ajax = MasterAjax.init({
                form: '#filterForm',
                search: '#q',
                regions: ['[data-supervisor-overtime-results]'],
                links: '[data-supervisor-overtime-results] .som-pagination a[href]',
                reset: '#searchReset',
                viewportLoader: true,
                sync: ['#searchReset', '#filterBadge'],
                onUpdate() {
                    applyDateMode(); // setelah Reset, kontrol disalin dari server
                    toggle.classList.toggle('active', !panel.hidden || !badge.hidden);
                },
            });

            // Nama pada rekap memilih karyawan tepat (user_id); mengetik manual melepas pilihan.
            const userIdInput = document.getElementById('som-user-id');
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
        })();
    </script>

    <style>
        .lm-filter-card { margin-bottom: 16px; background: var(--white); border: 1px solid var(--border-light); border-radius: 16px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,.04); }
        .lm-search-row { display: flex; flex-direction: column; gap: 10px; padding: 16px; }
        .lm-search-input-wrap { position: relative; flex: 1; }
        .lm-search-icon { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--text-light); }
        .lm-search-input { width: 100%; padding: 10px 14px 10px 42px; border: 1.5px solid var(--border); border-radius: 12px; font: inherit; font-size: 13px; color: var(--text-primary); outline: none; }
        .lm-search-input:focus, .lm-filter-input:focus { border-color: var(--primary); box-shadow: 0 0 0 4px rgba(20,93,160,.1); }
        .lm-search-input::placeholder { color: var(--text-light); }
        .lm-btn-reset, .lm-btn-toggle-filter { display: inline-flex; align-items: center; justify-content: center; gap: 6px; padding: 10px 16px; background: var(--white); color: var(--text-muted); border: 1.5px solid var(--border); border-radius: 12px; font: inherit; font-size: 13px; cursor: pointer; text-decoration: none; white-space: nowrap; }
        .lm-btn-reset[hidden], .lm-filter-panel[hidden], .lm-filter-badge[hidden], .lm-search-error[hidden] { display: none; }
        .lm-btn-reset:hover { background: var(--danger-light); border-color: #fecaca; color: var(--danger); }
        .lm-btn-toggle-filter:hover { border-color: var(--primary); color: var(--primary); }
        .lm-btn-toggle-filter.active { background: var(--primary); border-color: var(--primary); color: #fff; }
        .lm-filter-badge { background: var(--error); color: #fff; font-size: 10px; font-weight: 700; padding: 2px 6px; border-radius: 10px; }
        .lm-filter-panel { background: var(--gray-50); border-top: 1px solid var(--border-light); padding: 14px 16px; }
        .lm-filter-grid { display: flex; flex-direction: column; gap: 14px; }
        .lm-filter-group { display: flex; flex-direction: column; gap: 6px; }
        .lm-filter-label { font-size: 11px; font-weight: 600; color: var(--text-muted); text-transform: uppercase; letter-spacing: .04em; }
        .lm-filter-input { width: 100%; padding: 10px 14px; border: 1.5px solid var(--border); border-radius: 10px; font: inherit; font-size: 13px; color: var(--text-primary); background: var(--white); outline: none; }
        .lm-filter-actions { display: flex; justify-content: flex-end; }
        .lm-btn-apply { padding: 10px 20px; background: var(--primary); color: #fff; border: none; border-radius: 10px; font: inherit; font-size: 13px; font-weight: 600; cursor: pointer; }
        .lm-btn-apply:hover { background: var(--primary-dark); }
        .lm-period-selects { display: grid; grid-template-columns: 2fr 1fr; gap: 8px; margin-top: 6px; }
        .lm-period-range { margin: 6px 0 0; color: var(--text-muted); font-size: 12px; font-weight: 500; }
        .lm-filter-group > [data-date-mode-panel] { margin-top: 2px; }
        .lm-filter-group > [data-date-mode-panel][hidden] { display: none; }
        .som-section-heading { margin: 0 0 10px; color: var(--text-primary, #111827); font-size: 14px; font-weight: 800; }
        .som-date-error { margin: 0 0 16px; padding: 10px 14px; color: #b91c1c; font-size: 13px; font-weight: 600; background: rgba(239, 68, 68, 0.08); border: 1px solid rgba(239, 68, 68, 0.25); border-radius: 12px; }
        .som-recap-table { width: 100%; border-collapse: collapse; }
        .som-recap-table th { padding: 10px 14px; color: var(--text-muted, #6B7280); font-size: 11px; font-weight: 700; text-align: left; text-transform: uppercase; letter-spacing: 0.05em; background: var(--gray-50, #F5F7FA); border-bottom: 1px solid var(--border, #E5E7EB); }
        .som-recap-table td { padding: 10px 14px; color: var(--text-primary, #1f2937); font-size: 13px; font-weight: 600; border-bottom: 1px solid var(--border-light, #E5E7EB); }
        .som-recap-table tbody tr:last-child td { border-bottom: none; }
        .som-recap-table th:nth-child(n+2), .som-recap-table td:nth-child(n+2) { text-align: center; white-space: nowrap; font-variant-numeric: tabular-nums; }
        .som-recap-table td:last-child { font-weight: 800; }
        .som-recap-name { min-width: 120px; overflow-wrap: anywhere; }
        .som-recap-link { color: inherit; text-decoration: none; }
        .som-recap-link:hover, .som-recap-link:focus-visible { color: #145da0; text-decoration: underline; outline: none; }
        .som-recap-chevron, .som-recap-unit, .som-action-chevron { display: none; }
        .som-recap-empty { color: var(--text-muted, #6B7280) !important; font-weight: 500 !important; text-align: center !important; }
        .som-pagination.som-pagination--recap { margin: -4px 0 16px; }
        /* Tablet rekap: card tetap putih dengan scroll horizontal bila perlu. */
        @media (max-width: 1024px) {
            .som-card.som-card--recap { background: var(--white, #FFFFFF); border: 1px solid var(--border-light, #E5E7EB); border-radius: 16px; box-shadow: 0 1px 3px rgba(0,0,0,0.04); overflow: hidden; }
            .som-card--recap .som-table-wrapper { overflow-x: auto; -webkit-overflow-scrolling: touch; }
        }
        .som-dur-short { display: none; }
        @media (max-width: 640px) {
            .som-dur-short { display: inline; white-space: nowrap; }
            .som-dur-full { position: absolute; width: 1px; height: 1px; margin: -1px; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border: 0; }
            .som-card.som-card--recap { background: transparent; border: 0; border-radius: 0; box-shadow: none; overflow: visible; }
            .som-card--recap .som-table-wrapper { overflow: visible; }
            .som-recap-table { display: block; }
            .som-recap-table thead { position: absolute; width: 1px; height: 1px; overflow: hidden; clip-path: inset(50%); white-space: nowrap; }
            .som-recap-table tbody { display: flex; flex-direction: column; gap: 10px; }
            .som-recap-table tbody .som-recap-row {
                display: grid;
                grid-template-columns: repeat(3, minmax(0, 1fr));
                grid-template-areas: "name name total" "count weekdays sunday";
                gap: 10px 8px;
                align-items: center;
                padding: 14px;
                background: var(--white, #FFFFFF);
                border: 1px solid var(--border, #E5E7EB);
                border-radius: 14px;
                box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
            }
            .som-recap-table tbody .som-recap-row td {
                display: block;
                min-width: 0;
                padding: 0;
                border: 0;
                font-size: 13px;
            }
            .som-recap-table tbody .som-recap-row .som-recap-name {
                grid-area: name;
                min-width: 0;
                width: auto;
                text-align: left;
            }
            .som-recap-link {
                display: inline-flex;
                align-items: center;
                gap: 6px;
                min-height: 36px;
                font-size: 14px;
                font-weight: 700;
                color: var(--text-primary, #111827);
                line-height: 1.3;
                overflow-wrap: anywhere;
            }
            .som-recap-chevron {
                display: inline-block;
                flex-shrink: 0;
                color: var(--text-light, #9CA3AF);
            }
            .som-recap-table tbody .som-recap-row .som-recap-total {
                grid-area: total;
                justify-self: end;
                text-align: right;
            }
            .som-recap-total::before {
                content: attr(data-label);
                display: block;
                margin-bottom: 3px;
                font-size: 9.5px;
                font-weight: 700;
                letter-spacing: 0.04em;
                text-transform: uppercase;
                color: var(--text-muted, #6B7280);
            }
            .som-recap-total-pill {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                padding: 4px 10px;
                border-radius: 999px;
                background: rgba(20, 93, 160, 0.1);
                color: var(--primary-dark, #0A3D62);
                font-size: 12.5px;
                font-weight: 800;
                white-space: nowrap;
            }
            .som-recap-table tbody .som-recap-row .som-recap-count { grid-area: count; }
            .som-recap-table tbody .som-recap-row .som-recap-weekdays { grid-area: weekdays; }
            .som-recap-table tbody .som-recap-row .som-recap-sunday { grid-area: sunday; }
            .som-recap-table tbody .som-recap-row .som-recap-count,
            .som-recap-table tbody .som-recap-row .som-recap-weekdays,
            .som-recap-table tbody .som-recap-row .som-recap-sunday {
                padding: 8px 6px;
                background: var(--gray-100, #F8FAFC);
                border: 1px solid #EEF2F6;
                border-radius: 10px;
                text-align: center;
                font-size: 13px;
                font-weight: 700;
                color: var(--text-primary, #111827);
                white-space: nowrap;
            }
            .som-recap-count::before,
            .som-recap-weekdays::before,
            .som-recap-sunday::before {
                content: attr(data-label);
                display: block;
                margin-bottom: 3px;
                font-size: 9.5px;
                font-weight: 700;
                letter-spacing: 0.03em;
                text-transform: uppercase;
                color: var(--text-muted, #6B7280);
            }
            .som-recap-unit { display: inline; }
            .som-recap-empty-row { display: block; }
            .som-recap-empty-row .som-recap-empty {
                display: block;
                padding: 20px 16px;
                background: var(--white, #FFFFFF);
                border: 1px solid var(--border, #E5E7EB);
                border-radius: 14px;
                font-size: 13px;
            }
            .som-pagination.som-pagination--recap { margin: 4px 0 16px; }
        }
        .lm-search-error { color: #b91c1c; font-size: 13px; margin: 0 0 12px; }
        @media (min-width: 480px) {
            .lm-search-row { flex-direction: row; align-items: center; flex-wrap: wrap; padding: 16px 20px; } .lm-search-input-wrap { min-width: 260px; }
            .lm-filter-panel { padding: 16px 20px; } .lm-filter-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 14px 16px; align-items: start; } .lm-filter-actions { grid-column: 1 / -1; }
        }
        @media (min-width: 768px) { .lm-filter-grid { grid-template-columns: repeat(3, 1fr); } }
        /* ========================================== */
        /* ALERTS                                     */
        /* ========================================== */
        .som-alert {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 16px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-size: 13px;
            font-weight: 500;
        }
        .som-alert--success {
            background: rgba(34, 197, 94, 0.08);
            border: 1px solid rgba(34, 197, 94, 0.25);
            color: #16a34a;
        }
        .som-alert--error {
            background: rgba(239, 68, 68, 0.08);
            border: 1px solid rgba(239, 68, 68, 0.25);
            color: #dc2626;
        }

        /* ========================================== */
        /* SECTION HEADER (x-slot)                    */
        /* ========================================== */
        .section-header-inline {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .section-icon {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .section-icon svg {
            width: 16px;
            height: 16px;
        }
        .section-title {
            margin: 0;
            font-size: 1rem;
            font-weight: 800;
            color: var(--text-primary, #111827);
            letter-spacing: -0.01em;
            line-height: 1.25;
        }
        .section-subtitle {
            margin: 0;
            font-size: 0.8125rem;
            color: var(--text-muted, #6B7280);
            font-weight: 500;
            line-height: 1.35;
        }
        .icon-navy { background: rgba(10, 61, 98, 0.08); color: var(--primary-dark, #0A3D62); }
        /* ========================================== */
        /* CARDS                                      */
        /* ========================================== */
        .som-card {
            background: var(--white, #FFFFFF);
            border-radius: 16px;
            border: 1px solid var(--border-light, #E5E7EB);
            box-shadow: 0 1px 3px rgba(0,0,0,0.04);
            overflow: hidden;
            margin-bottom: 16px;
        }
        .som-card--table {
            padding: 0;
        }

        /* ========================================== */
        /* TABLE                                      */
        /* ========================================== */
        .som-table-wrapper {
            width: 100%;
            overflow-x: auto;
        }
        .som-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 800px;
        }
        .som-table thead th {
            background: var(--gray-50, #F5F7FA);
            padding: 14px 16px;
            text-align: left;
            font-size: 11px;
            font-weight: 700;
            color: var(--text-muted, #6B7280);
            text-transform: uppercase;
            letter-spacing: 0.05em;
            border-bottom: 1px solid var(--border, #E5E7EB);
            white-space: nowrap;
        }
        .som-table tbody td {
            padding: 14px 16px;
            border-bottom: 1px solid var(--border-light, #E5E7EB);
            font-size: 13.5px;
            color: var(--text-primary, #1f2937);
            vertical-align: middle;
        }
        .som-table tbody tr:last-child td { border-bottom: none; }
        .som-table tbody tr:hover td { background: var(--gray-50, #F5F7FA); }
        .som-table tbody tr { transition: background 0.15s ease; }

        /* ========================================== */
        /* BADGES                                     */
        /* ========================================== */
        .som-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 5px 10px;
            border-radius: 9999px;
            font-size: 0.6875rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            white-space: nowrap;
        }
        .som-badge--success { background: rgba(34, 197, 94, 0.1); color: #15803d; }
        .som-badge--error   { background: rgba(239, 68, 68, 0.1); color: #b91c1c; }
        .som-badge--warning { background: rgba(245, 158, 11, 0.1); color: #a16207; }
        .som-badge--gray    { background: var(--gray-50, #F8FAFC); color: var(--text-secondary, #374151); }

        .som-duration {
            display: inline-flex;
            align-items: center;
            padding: 3px 8px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 500;
            background: var(--gray-50, #F5F7FA);
            color: var(--text-secondary, #374151);
            border: 1px solid var(--border-light, #E5E7EB);
        }

        /* ========================================== */
        /* EMPLOYEE CELL                              */
        /* ========================================== */
        .som-employee {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .som-employee-avatar {
            width: 36px;
            height: 36px;
            border-radius: 8px;
            background: rgba(20, 93, 160, 0.08);
            color: var(--primary, #145DA0);
            font-size: 0.875rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .som-employee-info {
            display: flex;
            flex-direction: column;
            gap: 1px;
            min-width: 0;
        }
        .som-employee-name {
            font-size: 0.875rem;
            font-weight: 600;
            color: var(--text-primary, #111827);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .som-employee-role {
            font-size: 12px;
            color: var(--text-muted, #6B7280);
        }

        /* ========================================== */
        /* ACTION LINK                                */
        /* ========================================== */
        .som-action-link {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 6px 14px;
            border: 1.5px solid var(--border, #E5E7EB);
            background: var(--white, #FFFFFF);
            color: var(--primary, #145DA0);
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.2s ease;
        }
        .som-action-link:hover {
            background: var(--gray-50, #F5F7FA);
            border-color: var(--primary, #145DA0);
        }

        /* ========================================== */
        /* EMPTY STATE                                */
        /* ========================================== */
        .som-empty-cell {
            padding: 0 !important;
        }
        .som-empty {
            text-align: center;
            padding: 48px 24px;
        }
        .som-empty-icon {
            width: 72px;
            height: 72px;
            margin: 0 auto 16px;
            background: var(--gray-50, #F5F7FA);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--text-light, #9CA3AF);
        }
        .som-empty-title {
            font-size: 0.9375rem;
            font-weight: 600;
            color: var(--text-secondary, #374151);
            margin: 0 0 6px;
        }
        .som-empty-desc {
            font-size: 0.8125rem;
            color: var(--text-muted, #6B7280);
            margin: 0 auto;
            max-width: 280px;
            line-height: 1.5;
        }

        /* ========================================== */
        /* PAGINATION                                 */
        /* ========================================== */
        .som-pagination {
            margin-top: 24px;
        }

        /* ========================================== */
        /* UTILITY                                    */
        /* ========================================== */
        .som-text-muted { color: var(--text-muted, #6B7280); font-size: 13px; }
        .som-text-center { text-align: center; }
        .som-text-right { text-align: right; }
        .som-text-date { font-weight: 600; color: var(--text-primary, #1f2937); font-size: 13.5px; }
        .som-text-xs { font-size: 11px; margin-top: 2px; }

        /* ========================================== */
        /* RESPONSIVE                                 */
        /* ========================================== */
        @media (min-width: 768px) {
            .som-table tbody td {
                padding: 16px;
            }
            .som-table thead th {
                padding: 16px;
            }
        }

        @media (max-width: 1024px) {
            .lm-search-input, .lm-filter-input { font-size: 16px; }
            .lm-btn-reset, .lm-btn-toggle-filter, .lm-btn-apply { min-height: 44px; }
            .som-section-heading {
                display: flex;
                align-items: center;
                gap: 8px;
                margin: 18px 0 10px;
                font-size: 13.5px;
                font-weight: 800;
                color: var(--primary-dark, #0A3D62);
                letter-spacing: -0.01em;
            }
            .som-section-heading::before {
                content: '';
                width: 3px;
                height: 14px;
                border-radius: 999px;
                background: var(--primary, #145DA0);
                flex-shrink: 0;
            }
            .som-section-heading--recap { margin-top: 4px; }
            .som-card--table { background: transparent; border: 0; border-radius: 0; box-shadow: none; overflow: visible; }
            .som-table-wrapper { overflow: visible; }
            .som-table { display: block; min-width: 0; }
            .som-table thead { position: absolute; width: 1px; height: 1px; overflow: hidden; clip-path: inset(50%); white-space: nowrap; }
            .som-table tbody { display: flex; flex-direction: column; gap: 10px; }
            .som-table tbody .som-data-row {
                display: grid;
                position: relative;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                grid-template-areas: "employee employee" "status status" "overtime submitted" "duration action";
                gap: 10px;
                padding: 14px;
                background: var(--white, #fff);
                border: 1px solid var(--border, #E5E7EB);
                border-radius: 14px;
                box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05);
            }
            .som-table tbody td { display: block; min-width: 0; padding: 0; border: 0; overflow-wrap: anywhere; }
            .som-table tbody tr:hover td { background: transparent; }
            .som-row-number {
                position: absolute;
                top: 14px;
                right: 14px;
                padding: 2px 7px;
                border-radius: 999px;
                background: var(--gray-50, #F5F7FA);
                border: 1px solid var(--border, #E5E7EB);
                font-size: 11px;
                font-weight: 700;
                color: var(--text-muted, #6B7280);
                line-height: 1.4;
            }
            .som-row-number::before { content: '#'; }
            .som-row-employee { grid-area: employee; padding-right: 44px !important; }
            .som-row-status { grid-area: status; margin-top: -2px; }
            .som-row-overtime { grid-area: overtime; }
            .som-row-submitted { grid-area: submitted; }
            .som-row-overtime, .som-row-submitted {
                padding: 9px 11px;
                background: var(--gray-100, #F8FAFC);
                border: 1px solid #EEF2F6;
                border-radius: 10px;
            }
            .som-row-duration { grid-area: duration; align-self: center; }
            .som-row-action { grid-area: action; align-self: end; display: flex; justify-content: flex-end; }
            .som-row-overtime::before, .som-row-submitted::before, .som-row-duration::before {
                display: block; margin-bottom: 4px; color: var(--text-muted, #6B7280);
                font-size: 10px; font-weight: 700; letter-spacing: .04em; text-transform: uppercase;
            }
            .som-row-overtime::before { content: 'Tgl Lembur'; }
            .som-row-submitted::before { content: 'Tgl Pengajuan'; }
            .som-row-duration::before { content: 'Durasi'; }
            .som-employee-avatar { width: 38px; height: 38px; border-radius: 10px; font-size: 0.9rem; }
            .som-employee-name { font-size: 0.9rem; font-weight: 700; line-height: 1.3; white-space: normal; overflow: visible; overflow-wrap: anywhere; }
            .som-employee-role { font-size: 12px; overflow-wrap: anywhere; }
            .som-row-overtime .som-text-date { display: block; font-size: 13px; font-weight: 700; line-height: 1.3; }
            .som-row-submitted { font-size: 13px; font-weight: 600; color: var(--text-secondary, #374151); line-height: 1.3; }
            .som-text-xs { font-size: 11.5px; margin-top: 3px; font-weight: 500; }
            .som-duration {
                padding: 4px 10px;
                border-radius: 8px;
                font-size: 12.5px;
                font-weight: 700;
                background: rgba(20, 93, 160, 0.07);
                color: var(--primary-dark, #0A3D62);
                border-color: rgba(20, 93, 160, 0.14);
            }
            .som-badge { max-width: 100%; padding: 4px 10px; font-size: 11px; white-space: normal; overflow-wrap: anywhere; }
            .som-badge svg { flex-shrink: 0; }
            .som-action-link {
                gap: 5px;
                min-height: 40px;
                padding: 8px 14px;
                border-radius: 10px;
                border-color: rgba(20, 93, 160, 0.25);
                background: rgba(20, 93, 160, 0.04);
                font-size: 12.5px;
                font-weight: 700;
            }
            .som-action-link:active { transform: scale(0.98); }
            .som-action-chevron { display: inline-block; flex-shrink: 0; }
            .som-empty-row { display: block; }
            .som-empty { background: var(--white, #fff); border: 1px solid var(--border, #E5E7EB); border-radius: 14px; padding: 36px 20px; }
        }

        @media (max-width: 640px) {
            .lm-filter-card { border-radius: 14px; margin-bottom: 14px; }
            .lm-search-row { flex-direction: row; flex-wrap: wrap; align-items: center; gap: 8px; padding: 12px; }
            .lm-search-input-wrap { flex: 1 1 175px; min-width: 0; }
            .lm-search-icon { left: 12px; }
            .lm-search-input { padding: 10px 12px 10px 38px; border-radius: 10px; }
            .lm-btn-reset, .lm-btn-toggle-filter { padding: 10px 14px; border-radius: 10px; font-weight: 600; flex: 0 0 auto; }
            .lm-filter-panel { padding: 12px; }
            .lm-filter-grid { gap: 12px; }
            .lm-period-range {
                display: inline-flex;
                align-items: center;
                margin-top: 8px;
                padding: 5px 10px;
                border-radius: 8px;
                background: rgba(20, 93, 160, 0.06);
                color: var(--primary-dark, #0A3D62);
                font-size: 12px;
                font-weight: 600;
            }
            .lm-filter-actions { width: 100%; }
            .lm-btn-apply { width: 100%; border-radius: 10px; }
            .som-alert { padding: 10px 12px; font-size: 12.5px; margin-bottom: 12px; }
            .som-pagination { margin-top: 16px; }
            .section-title { font-size: 0.95rem; }
            .section-subtitle { font-size: 0.75rem; }
        }

        @media (max-width: 360px) {
            .som-table tbody .som-data-row {
                grid-template-areas: "employee employee" "status status" "overtime overtime" "submitted submitted" "duration action";
            }
        }

    </style>
</x-app>
