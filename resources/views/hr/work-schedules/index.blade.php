<x-app title="Jadwal Kerja">

    <x-slot name="header">
        <div class="section-header-inline">
            <div class="section-icon icon-navy">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
            </div>
            <div>
                <h1 class="section-title">Jadwal Kerja</h1>
            </div>
        </div>
    </x-slot>

    @php
        $monthCarbon = \Carbon\Carbon::parse($month . '-01')->locale('id');
        $monthLabel = $monthCarbon->translatedFormat('F Y');
        $monthStart = $month . '-01';
        $monthEnd = $monthCarbon->copy()->endOfMonth()->toDateString();

        $currentYear = (int) now()->year;
        $selectedYear = (int) ($monthCarbon->year ?: $currentYear);
        $selectedMonthNum = $monthCarbon->format('m');

        $monthOptions = [
            '01' => 'Januari',
            '02' => 'Februari',
            '03' => 'Maret',
            '04' => 'April',
            '05' => 'Mei',
            '06' => 'Juni',
            '07' => 'Juli',
            '08' => 'Agustus',
            '09' => 'September',
            '10' => 'Oktober',
            '11' => 'November',
            '12' => 'Desember',
        ];

        $yearOptions = collect(range($currentYear - 2, $currentYear + 3))
            ->push($selectedYear)
            ->unique()
            ->sort()
            ->values();

        $initialRanges = old('ranges', [['start' => '', 'end' => '', 'shift' => '']]);

        $totalSchedules = $schedules->count();
        $totalScheduledUsers = $schedules->pluck('user_id')->unique()->count();
        $totalWorkingDays = $schedules->where('is_holiday', false)->count();
        $totalHolidayDays = $schedules->where('is_holiday', true)->count();
    @endphp

    {{-- Alerts --}}
    @if(session('success'))
        <div class="lm-alert lm-alert--success alert-success" role="status">
            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if($errors->any())
        <div role="alert" class="lm-alert lm-alert--error">
            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <circle cx="12" cy="12" r="10" stroke-width="2"/>
                <line x1="12" y1="8" x2="12" y2="12" stroke-width="2" stroke-linecap="round"/>
                <line x1="12" y1="16" x2="12.01" y2="16" stroke-width="2" stroke-linecap="round"/>
            </svg>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    @unless($schemaReady)
        <div role="alert" class="lm-alert lm-alert--error">
            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
            </svg>
            <span>Pembaruan Jadwal Kerja belum lengkap. Hubungi HR atau IT.</span>
        </div>
    @endunless

    @if($schemaReady && ! $lifecycleReady)
        <div role="alert" class="lm-alert lm-alert--error"><span>Edit dan Nonaktifkan belum tersedia: pembaruan struktur Jadwal Kerja (status dan riwayat) belum diterapkan.</span></div>
    @endif

    @php
        $builderOpen = $errors->any() || session('work_schedule_conflicts') || filled(old('group_name')) || ! empty(old('users'));
    @endphp

    {{-- Top Bar: Period Filter & Actions --}}
    <div class="ws-top-card">
        <form method="GET" action="{{ route('hr.work-schedules.index') }}" class="ws-month-form" id="ws-month-form">
            <input type="hidden" name="month" id="ws-month-input" value="{{ $month }}">

            <div class="ws-period-controls">
                <div class="ws-month-field">
                    <label for="ws-month-select" class="ws-field-label">Bulan</label>
                    <select id="ws-month-select" class="ws-select ws-select--month" aria-label="Pilih Bulan">
                        @foreach($monthOptions as $num => $label)
                            <option value="{{ $num }}" @selected($selectedMonthNum === (string) $num)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="ws-month-field">
                    <label for="ws-year-select" class="ws-field-label">Tahun</label>
                    <select id="ws-year-select" class="ws-select ws-select--year" aria-label="Pilih Tahun">
                        @foreach($yearOptions as $yr)
                            <option value="{{ $yr }}" @selected($selectedYear === (int) $yr)>{{ $yr }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="ws-month-submit">
                    <button type="submit" class="ws-btn ws-btn--primary">Lihat</button>
                </div>
            </div>

            <div class="ws-related-links">
                <a href="{{ route('hr.schedules.index') }}" class="ws-link-chip">Jadwal Reguler</a>
                <a href="{{ route('hr.shifts.index') }}" class="ws-link-chip">Master Shift</a>
                @if($schemaReady)
                    <button type="button" id="ws-toggle-builder" class="ws-btn ws-btn--submit ws-btn--compact" aria-expanded="{{ $builderOpen ? 'true' : 'false' }}" aria-controls="ws-builder-form">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 4v16m8-8H4"/>
                        </svg>
                        <span>Tambah Jadwal</span>
                    </button>
                @endif
            </div>
        </form>
    </div>

    {{-- Stats Summary --}}
    <div class="lm-stats">
        <div class="lm-stat">
            <div class="lm-stat-value">{{ $totalSchedules }}</div>
            <div class="lm-stat-label">Jadwal ({{ $monthLabel }})</div>
        </div>
        <div class="lm-stat-divider"></div>
        <div class="lm-stat">
            <div class="lm-stat-value lm-stat-value--primary">{{ $totalScheduledUsers }}</div>
            <div class="lm-stat-label">Karyawan</div>
        </div>
        <div class="lm-stat-divider"></div>
        <div class="lm-stat">
            <div class="lm-stat-value lm-stat-value--success">{{ $totalWorkingDays }}</div>
            <div class="lm-stat-label">Kerja</div>
        </div>
        <div class="lm-stat-divider"></div>
        <div class="lm-stat">
            <div class="lm-stat-value lm-stat-value--neutral">{{ $totalHolidayDays }}</div>
            <div class="lm-stat-label">Libur</div>
        </div>
    </div>

    @if($schemaReady)
        {{-- Main Builder Card (Collapsible) --}}
        <form method="POST" action="{{ route('hr.work-schedules.store') }}" class="ws-card ws-form-card" id="ws-builder-form" @unless($builderOpen) hidden @endunless>
            @csrf
            <input type="hidden" name="month" value="{{ $month }}">

            @if(session('work_schedule_conflicts'))
                <dialog id="ws-conflict-dialog" class="ws-conflict-dialog" aria-modal="true" aria-labelledby="ws-conflict-title" aria-describedby="ws-conflict-description" data-signature="{{ session('work_schedule_conflicts.signature') }}">
                    <h2 id="ws-conflict-title">Ganti Jadwal?</h2>
                    <p id="ws-conflict-description">Jadwal lama dinonaktifkan dan diganti. Data lama tetap tersimpan.</p>
                    <div class="ws-conflict-list" tabindex="0" aria-label="Jadwal yang akan diganti">
                        <ul>@foreach(session('work_schedule_conflicts.dates') as $conflict)<li>{{ $conflict }}</li>@endforeach</ul>
                    </div>
                    <div class="ws-conflict-actions">
                        <button type="button" id="ws-conflict-cancel" class="ws-btn ws-btn--outline" autofocus>Batal</button>
                        <button type="button" id="ws-conflict-confirm" class="ws-btn ws-btn--submit">Simpan Perubahan</button>
                    </div>
                </dialog>
            @endif

            <div class="ws-card-header">
                <div class="ws-card-header-left">
                    <h2 class="ws-card-title">Tambah Jadwal — {{ $monthLabel }}</h2>
                </div>
                <button type="button" id="ws-close-builder" class="ws-btn-ghost">Tutup</button>
            </div>

            <div class="ws-builder-grid">
                {{-- Step 1: Pilih Karyawan --}}
                <div class="ws-step-section">
                    <div class="ws-step-header">
                        <div class="ws-step-title-wrap">
                            <span class="ws-step-number">1</span>
                            <label class="ws-step-title" for="ws-user-search">Karyawan</label>
                        </div>
                        <span class="ws-selected-badge" id="ws-selected-count" aria-live="polite">{{ $selectedUsers->count() }} dipilih</span>
                    </div>

                    {{-- Kontrak POST tetap users[]: select tersembunyi diisi JS dari pilihan (ID); dipulihkan dari old('users'). --}}
                    <select id="work-users" name="users[]" multiple required class="ws-sr-only" tabindex="-1" aria-hidden="true">
                        @foreach($selectedUsers as $user)
                            <option value="{{ $user->id }}" selected>{{ $user->name }}</option>
                        @endforeach
                    </select>

                    <div class="ws-user-picker">
                        <div class="ws-user-picker-toolbar">
                            <div class="ws-user-search-wrap ws-combo">
                                <div class="ws-input-box">
                                    <svg class="ws-user-search-icon" width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                    </svg>
                                    <input
                                        type="search"
                                        id="ws-user-search"
                                        placeholder="Cari nama karyawan…"
                                        autocomplete="off"
                                        role="combobox"
                                        aria-autocomplete="list"
                                        aria-expanded="false"
                                        aria-controls="ws-user-suggestions"
                                        data-suggest-url="{{ route('hr.work-schedules.employees') }}"
                                        class="ws-user-search-input">
                                </div>
                                <ul id="ws-user-suggestions" class="ws-suggest" role="listbox" aria-label="Saran karyawan" aria-multiselectable="true" hidden></ul>
                            </div>
                            <div class="ws-user-bulk-btns">
                                <button type="button" id="ws-select-all-users" class="ws-btn-ghost">Pilih Semua</button>
                                <button type="button" id="ws-clear-all-users" class="ws-btn-ghost ws-btn-ghost--danger" @if($selectedUsers->isEmpty()) hidden @endif>Reset</button>
                            </div>
                        </div>
                        <p id="ws-user-status" class="ws-suggest-status" role="status" aria-live="polite" hidden></p>
                        <ul id="ws-user-chips" class="ws-chips" aria-label="Karyawan terpilih"></ul>
                    </div>
                </div>

                {{-- Step 2: Rentang Tanggal & Shift --}}
                <div class="ws-step-section">
                    <div class="ws-step-header">
                        <div class="ws-step-title-wrap">
                            <span class="ws-step-number">2</span>
                            <h3 class="ws-step-title">Kelompok &amp; Rentang</h3>
                        </div>
                        <button type="button" id="work-add" class="ws-btn ws-btn--outline">
                            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                            </svg>
                            Tambah rentang
                        </button>
                    </div>

                    <label class="ws-field-label" for="work-group-name">Nama Kelompok</label>
                    <input type="text" id="work-group-name" name="group_name" value="{{ old('group_name') }}" maxlength="255" required class="ws-input" placeholder="Nama kelompok">

                    @if($workLocationReady)
                        {{-- Satu lokasi kerja untuk semua karyawan dan rentang dalam kelompok ini. --}}
                        <label class="ws-field-label" for="work-location-search">Lokasi</label>
                        <input type="hidden" id="work-location-id" name="work_location_id" value="{{ $selectedLocation?->id }}">
                        <div class="ws-combo ws-location-combo">
                            <input type="search" id="work-location-search" value="{{ $selectedLocation?->name }}"
                                placeholder="Cari lokasi (opsional)…" autocomplete="off" class="ws-input"
                                role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="work-location-suggestions"
                                aria-describedby="work-location-status" data-suggest-url="{{ route('hr.work-schedules.locations') }}">
                            <button type="button" id="work-location-clear" class="ws-btn-ghost" @unless($selectedLocation) hidden @endunless>Kosongkan</button>
                            <ul id="work-location-suggestions" class="ws-suggest" role="listbox" aria-label="Saran lokasi" hidden></ul>
                        </div>
                        <p id="work-location-status" class="ws-suggest-status" role="status" aria-live="polite">{{ $selectedLocation ? 'Terpilih: '.$selectedLocation->name : 'Tanpa lokasi' }}</p>
                        @error('work_location_id')
                            <p class="ws-field-note ws-field-note--error" role="alert">{{ $message }}</p>
                        @enderror
                    @endif

                    <div id="work-ranges" class="ws-ranges-list">
                        @foreach($initialRanges as $index => $range)
                            @php
                                $startVal = $range['start'] ?? '';
                                $endVal = $range['end'] ?? '';
                                $rangeDisplayVal = '';
                                if ($startVal !== '' && $endVal !== '') {
                                    $rangeDisplayVal = $startVal === $endVal
                                        ? $startVal
                                        : ($startVal . ' sampai ' . $endVal);
                                } elseif ($startVal !== '') {
                                    $rangeDisplayVal = $startVal;
                                }
                            @endphp
                            <div class="work-range ws-range-row">
                                <div class="ws-range-field ws-range-field--dates">
                                    <label class="ws-field-label">
                                        Rentang Tanggal
                                        <input
                                            type="text"
                                            value="{{ $rangeDisplayVal }}"
                                            placeholder="Pilih rentang tanggal"
                                            autocomplete="off"
                                            required
                                            class="ws-input ws-range-picker">
                                    </label>
                                    <input
                                        type="hidden"
                                        name="ranges[{{ $index }}][start]"
                                        value="{{ $startVal }}"
                                        class="ws-range-start">
                                    <input
                                        type="hidden"
                                        name="ranges[{{ $index }}][end]"
                                        value="{{ $endVal }}"
                                        class="ws-range-end">
                                </div>

                                <div class="ws-range-field ws-range-field--shift">
                                    <label class="ws-field-label">
                                        Shift
                                        <select name="ranges[{{ $index }}][shift]" required class="ws-select">
                                            <option value="">Pilih Shift / Libur</option>
                                            <option value="holiday" @selected(($range['shift'] ?? '') === 'holiday')>Libur</option>
                                            @foreach($shifts as $shift)
                                                <option value="{{ $shift->id }}" @selected(($range['shift'] ?? '') == $shift->id)>{{ $shift->name }}</option>
                                            @endforeach
                                        </select>
                                    </label>
                                </div>

                                <div class="ws-range-action">
                                    <button type="button" class="work-remove ws-btn-remove" title="Hapus rentang ini">
                                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                        </svg>
                                        Hapus
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="ws-form-footer">
                        <button type="submit" id="ws-save-schedule" class="ws-btn ws-btn--submit">
                            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                            </svg>
                            Simpan Jadwal
                        </button>
                    </div>
                </div>
            </div>
        </form>

        {{-- Saved Schedules Table Card --}}
        <div class="ws-card ws-saved-card">
            <div class="ws-saved-header">
                <h2 class="ws-card-title">Jadwal Tersimpan · {{ $monthLabel }}</h2>

                <div class="ws-saved-filters">
                    <div class="ws-saved-search-wrap">
                        <svg class="ws-user-search-icon" width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                        <input
                            type="search"
                            id="ws-table-search"
                            name="schedule_q"
                            value="{{ $scheduleSearch ?? '' }}"
                            placeholder="Cari kelompok / karyawan / shift…"
                            autocomplete="off"
                            data-saved-schedule-live-search
                            class="ws-user-search-input">
                    </div>
                    <select id="ws-table-aktif" name="aktif" class="ws-select ws-select--compact" aria-label="Filter aktif atau nonaktif">
                        <option value="aktif" @selected(($aktif ?? 'aktif') === 'aktif')>Aktif</option>
                        <option value="nonaktif" @selected(($aktif ?? 'aktif') === 'nonaktif')>Nonaktif</option>
                    </select>
                    <select id="ws-table-status" name="status" class="ws-select ws-select--compact" aria-label="Filter kerja atau libur">
                        <option value="">Semua Status</option>
                        <option value="kerja" @selected(($statusFilter ?? '') === 'kerja')>Kerja</option>
                        <option value="libur" @selected(($statusFilter ?? '') === 'libur')>Libur</option>
                    </select>
                </div>
            </div>

            <div class="lm-table-wrap" data-saved-schedule-results aria-live="polite" aria-busy="false">
                <table class="lm-data-table" id="ws-saved-table">
                    <thead>
                        <tr>
                            <th>Kelompok</th>
                            <th>Karyawan</th>
                            <th>Tanggal</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($schedules->groupBy(fn ($schedule) => $schedule->work_schedule_group_id ?? 'ungrouped') as $groupId => $groupSchedules)
                            @php
                                $groupName = $groupSchedules->first()->group?->name ?? 'Tanpa Kelompok';
                                $employeeCount = $groupSchedules->pluck('user_id')->unique()->count();
                                $dateCount = $groupSchedules->map(fn ($schedule) => $schedule->work_date->toDateString())->unique()->count();
                            @endphp
                            <tr>
                                <td data-label="Kelompok"><div class="lm-employee-name">{{ $groupName }}</div></td>
                                <td data-label="Karyawan">{{ $employeeCount }} karyawan</td>
                                <td data-label="Tanggal">{{ $dateCount }} tanggal</td>
                                @php($scope = $groupScopes[$groupId] ?? null)
                                <td data-label="Status"><span class="lm-badge {{ $aktif === 'nonaktif' ? 'lm-badge--holiday' : 'lm-badge--success' }}">{{ $aktif === 'nonaktif' ? 'Nonaktif' : 'Aktif' }}</span></td>
                                <td data-label="Aksi" class="ws-row-actions">
                                    <div class="ws-action-group">
                                        <a href="{{ route('hr.work-schedules.preview', ['month' => $month, 'group_id' => $groupId] + ($aktif === 'nonaktif' ? ['aktif' => 'nonaktif'] : [])) }}"
                                            class="ws-action-btn ws-action-btn--detail">
                                            <span>Detail</span>
                                        </a>
                                        @if($lifecycleReady && $aktif === 'aktif' && $scope)
                                            <a href="{{ route('hr.work-schedules.edit', ['month' => $month, 'group_id' => $groupId, 'return' => 'index']) }}"
                                                class="ws-action-btn ws-action-btn--edit"
                                                aria-label="Edit kelompok {{ $groupName }}">
                                                <span>Edit</span>
                                            </a>
                                            <button type="button" class="ws-action-btn ws-action-btn--danger" data-ws-deactivate
                                                data-group-id="{{ $groupId }}" data-ids="" data-fingerprint="{{ $scope['fingerprint'] }}"
                                                data-title="{{ $groupName }} · {{ $monthLabel }}"
                                                data-employees="{{ $scope['employees'] }}" data-dates="{{ $scope['dates'] }}" data-records="{{ $scope['records'] }}"
                                                aria-label="Nonaktifkan kelompok {{ $groupName }}">
                                                <span>Nonaktifkan</span>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5">
                                    <div class="lm-empty">
                                        <div class="lm-empty-title">
                                            {{ ($scheduleSearch !== '' || in_array($statusFilter, ['kerja', 'libur'], true)) ? 'Tidak ada jadwal yang cocok.' : 'Belum ada jadwal khusus bulan ini.' }}
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($lifecycleReady)
            @include('hr.work-schedules._deactivate_dialog', ['month' => $month, 'return' => 'index'])
        @endif
    @endif

    <link rel="stylesheet" href="{{ asset('vendor/flatpickr/4.6.13/flatpickr.min.css') }}">
    <script src="{{ asset('vendor/flatpickr/4.6.13/flatpickr.min.js') }}"></script>
    <script>
        (() => {
            const monthForm = document.getElementById('ws-month-form');
            const monthInput = document.getElementById('ws-month-input');
            const monthSelect = document.getElementById('ws-month-select');
            const yearSelect = document.getElementById('ws-year-select');

            if (monthInput && monthSelect && yearSelect) {
                const syncPeriodValue = () => {
                    monthInput.value = `${yearSelect.value}-${monthSelect.value.padStart(2, '0')}`;
                };
                monthForm?.addEventListener('submit', syncPeriodValue);
                monthSelect.addEventListener('change', () => { syncPeriodValue(); monthForm?.submit(); });
                yearSelect.addEventListener('change', () => { syncPeriodValue(); monthForm?.submit(); });
            }

            const toggleBuilderBtn = document.getElementById('ws-toggle-builder');
            const closeBuilderBtn = document.getElementById('ws-close-builder');
            const builderForm = document.getElementById('ws-builder-form');
            if (toggleBuilderBtn && builderForm) {
                const setBuilderOpen = (open) => {
                    builderForm.hidden = !open;
                    toggleBuilderBtn.setAttribute('aria-expanded', String(open));
                    if (open) {
                        builderForm.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                    }
                };
                toggleBuilderBtn.addEventListener('click', () => setBuilderOpen(builderForm.hidden));
                closeBuilderBtn?.addEventListener('click', () => setBuilderOpen(false));
            }
        })();
    </script>

    @if($schemaReady)
        <script>
            (() => {
                const conflictDialog = document.getElementById('ws-conflict-dialog');
                if (conflictDialog) {
                    const form = document.getElementById('ws-builder-form');
                    const cancel = document.getElementById('ws-conflict-cancel');
                    const confirm = document.getElementById('ws-conflict-confirm');
                    let submitting = false;

                    conflictDialog.addEventListener('cancel', (event) => {
                        if (submitting) event.preventDefault();
                    });
                    conflictDialog.addEventListener('click', (event) => {
                        if (event.target === conflictDialog && !submitting) conflictDialog.close();
                    });
                    conflictDialog.addEventListener('close', () => {
                        document.getElementById('ws-save-schedule')?.focus();
                    });
                    cancel.addEventListener('click', () => conflictDialog.close());
                    confirm.addEventListener('click', () => {
                        if (submitting || !form.reportValidity()) return;
                        submitting = true;
                        confirm.disabled = true;
                        cancel.disabled = true;
                        for (const [name, value] of [['replace', '1'], ['conflict_confirmation', conflictDialog.dataset.signature]]) {
                            const input = document.createElement('input');
                            input.type = 'hidden';
                            input.name = name;
                            input.value = value;
                            form.appendChild(input);
                        }
                        form.requestSubmit();
                    });
                    conflictDialog.showModal();
                }

                // 1. Dynamic Date Ranges Builder with Flatpickr Range (consistent with /hr/leave/master)
                const container = document.getElementById('work-ranges');
                const addBtn = document.getElementById('work-add');
                const monthStart = @json($monthStart);
                const monthEnd = @json($monthEnd);

                if (container && addBtn) {
                    let next = Math.max(
                        ...Array.from(container.querySelectorAll('input[name], select[name]'), (el) => {
                            const match = el.name.match(/\[(\d+)\]/);
                            return match ? Number(match[1]) : 0;
                        }),
                        0
                    ) + 1;

                    const syncHiddenRangeFromText = (row) => {
                        const pickerInput = row.querySelector('.ws-range-picker');
                        const startInput = row.querySelector('.ws-range-start');
                        const endInput = row.querySelector('.ws-range-end');
                        if (!pickerInput || !startInput || !endInput) return;

                        const raw = pickerInput.value.trim();
                        if (!raw) {
                            startInput.value = '';
                            endInput.value = '';
                            return;
                        }

                        const parts = raw.split(/\s+sampai\s+|\s+to\s+/i).map((s) => s.trim()).filter(Boolean);
                        startInput.value = parts[0] || '';
                        endInput.value = parts[1] || parts[0] || '';
                    };

                    const initRangePicker = (row) => {
                        const pickerInput = row.querySelector('.ws-range-picker');
                        const startInput = row.querySelector('.ws-range-start');
                        const endInput = row.querySelector('.ws-range-end');
                        if (!pickerInput || !startInput || !endInput) return;

                        pickerInput.addEventListener('input', () => syncHiddenRangeFromText(row));
                        pickerInput.addEventListener('change', () => syncHiddenRangeFromText(row));

                        if (typeof window.flatpickr === 'function') {
                            const startVal = startInput.value.trim();
                            const endVal = endInput.value.trim();
                            const defaultDates = startVal && endVal
                                ? (startVal === endVal ? [startVal] : [startVal, endVal])
                                : (startVal ? [startVal] : undefined);

                            window.flatpickr(pickerInput, {
                                mode: 'range',
                                dateFormat: 'Y-m-d',
                                minDate: monthStart,
                                maxDate: monthEnd,
                                defaultDate: defaultDates,
                                allowInput: true,
                                locale: { rangeSeparator: ' sampai ' },
                                onChange(selectedDates, _dateStr, instance) {
                                    if (selectedDates.length === 2) {
                                        startInput.value = instance.formatDate(selectedDates[0], 'Y-m-d');
                                        endInput.value = instance.formatDate(selectedDates[1], 'Y-m-d');
                                    } else if (selectedDates.length === 1) {
                                        const single = instance.formatDate(selectedDates[0], 'Y-m-d');
                                        startInput.value = single;
                                        endInput.value = single;
                                    } else {
                                        startInput.value = '';
                                        endInput.value = '';
                                    }
                                },
                                onClose(selectedDates, _dateStr, instance) {
                                    if (selectedDates.length === 1) {
                                        const single = instance.formatDate(selectedDates[0], 'Y-m-d');
                                        startInput.value = single;
                                        endInput.value = single;
                                        pickerInput.value = single;
                                    }
                                },
                            });
                        }
                    };

                    const updateRemoveButtonsState = () => {
                        const rows = container.querySelectorAll('.work-range');
                        rows.forEach((row) => {
                            const btn = row.querySelector('.work-remove');
                            if (btn) {
                                btn.disabled = rows.length <= 1;
                                btn.classList.toggle('is-disabled', rows.length <= 1);
                            }
                        });
                    };

                    // Keep a clean template before Flatpickr mutates DOM inputs
                    const rowTemplate = container.firstElementChild?.cloneNode(true);

                    Array.from(container.querySelectorAll('.work-range')).forEach((row) => {
                        initRangePicker(row);
                    });

                    addBtn.addEventListener('click', () => {
                        const sourceRow = rowTemplate || container.firstElementChild;
                        if (!sourceRow) return;
                        const row = sourceRow.cloneNode(true);
                        row.querySelectorAll('input, select').forEach((el) => {
                            if (el.name) {
                                el.name = el.name.replace(/ranges\[\d+\]/, `ranges[${next}]`);
                            }
                            el.value = '';
                        });
                        container.appendChild(row);
                        initRangePicker(row);
                        next++;
                        updateRemoveButtonsState();
                    });

                    container.addEventListener('click', (event) => {
                        const removeBtn = event.target.closest('.work-remove');
                        if (removeBtn && container.children.length > 1) {
                            const row = removeBtn.closest('.work-range');
                            const pickerInput = row?.querySelector('.ws-range-picker');
                            if (pickerInput && pickerInput._flatpickr) {
                                pickerInput._flatpickr.destroy();
                            }
                            row?.remove();
                            updateRemoveButtonsState();
                        }
                    });

                    document.getElementById('ws-builder-form')?.addEventListener('submit', () => {
                        container.querySelectorAll('.work-range').forEach((row) => {
                            const startInput = row.querySelector('.ws-range-start');
                            const endInput = row.querySelector('.ws-range-end');
                            if (startInput && endInput && (!startInput.value || !endInput.value)) {
                                syncHiddenRangeFromText(row);
                            }
                        });
                    });

                    updateRemoveButtonsState();
                }

                // 2. Pencarian AJAX karyawan (banyak) dan lokasi (satu) — terpisah dari filter tabel jadwal tersimpan.
                // Satu helper combobox: debounce, abort permintaan usang, klik/sentuh/keyboard, status memuat/kosong/gagal.
                function createSuggest({ input, list, status, onPick, isSelected = () => false, idle = '' }) {
                    let timer = null;
                    let controller = null;
                    let token = 0;
                    let items = [];
                    let active = -1;
                    let last = { q: null, hasMore: true, data: [] };

                    const setStatusText = (text) => {
                        status.textContent = text;
                        if (status.id === 'ws-user-status') {
                            status.hidden = text === '';
                        }
                    };
                    const setOpen = (open) => {
                        list.hidden = !open;
                        input.setAttribute('aria-expanded', String(open));
                        if (!open) input.removeAttribute('aria-activedescendant');
                    };
                    const setActive = (index) => {
                        active = index;
                        list.querySelectorAll('[role="option"]').forEach((el, i) => el.classList.toggle('is-active', i === index));
                        const el = list.querySelectorAll('[role="option"]')[index];
                        if (el) {
                            input.setAttribute('aria-activedescendant', el.id);
                            el.scrollIntoView({ block: 'nearest' });
                        } else {
                            input.removeAttribute('aria-activedescendant');
                        }
                    };
                    const render = () => {
                        list.replaceChildren(...items.map((item, i) => {
                            const selectedNow = isSelected(item);
                            const li = document.createElement('li');
                            li.id = `${list.id}-${item.id}`;
                            li.setAttribute('role', 'option');
                            li.setAttribute('aria-selected', String(selectedNow));
                            li.className = 'ws-suggest-item' + (selectedNow ? ' is-selected' : '');
                            li.dataset.index = String(i);
                            const nameSpan = document.createElement('span');
                            nameSpan.className = 'ws-suggest-name';
                            nameSpan.textContent = item.name;
                            li.append(nameSpan);
                            if (selectedNow) {
                                const check = document.createElement('span');
                                check.className = 'ws-suggest-check';
                                check.textContent = 'Dipilih';
                                li.append(check);
                            }
                            return li;
                        }));
                        setOpen(items.length > 0);
                        setActive(-1);
                    };
                    const pick = (index) => {
                        const item = items[index];
                        if (!item) return;
                        onPick(item);
                        render();
                        setActive(index);
                    };

                    async function fetchItems(q, all = false) {
                        controller?.abort();
                        const current = new AbortController();
                        controller = current;
                        const mine = ++token;
                        const url = new URL(input.dataset.suggestUrl, window.location.origin);
                        if (q !== '') url.searchParams.set('q', q);
                        if (all) url.searchParams.set('all', '1');
                        const response = await fetch(url, {
                            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                            credentials: 'same-origin',
                            signal: current.signal,
                        });
                        if (!response.ok) throw new Error('HTTP ' + response.status);
                        const json = await response.json();
                        // Respons dari ketikan sebelumnya diabaikan.
                        if (mine !== token) throw new DOMException('stale', 'AbortError');
                        return { data: json.data || [], hasMore: !!json.has_more };
                    }

                    async function search() {
                        const q = input.value.trim();
                        setStatusText('Memuat…');
                        try {
                            const result = await fetchItems(q);
                            last = { q, ...result };
                            items = result.data;
                            render();
                            setStatusText(items.length ? (result.hasMore ? `Menampilkan ${items.length} hasil teratas.` : '') : 'Tidak ada hasil.');
                        } catch (error) {
                            if (error.name === 'AbortError') return;
                            items = [];
                            setOpen(false);
                            setStatusText('Gagal memuat. Coba lagi.');
                        }
                    }

                    input.addEventListener('input', () => {
                        clearTimeout(timer);
                        timer = setTimeout(search, 250);
                    });
                    input.addEventListener('focus', () => {
                        if (items.length) setOpen(true);
                    });
                    input.addEventListener('keydown', (event) => {
                        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                            if (list.hidden && items.length) setOpen(true);
                            if (!items.length) return;
                            event.preventDefault();
                            const step = event.key === 'ArrowDown' ? 1 : -1;
                            setActive((active + step + items.length) % items.length);
                        } else if (event.key === 'Enter') {
                            // Enter tidak pernah mengirim form dari kolom pencarian.
                            event.preventDefault();
                            if (active >= 0) pick(active);
                            else if (items.length === 1) pick(0);
                        } else if (event.key === 'Escape') {
                            setOpen(false);
                        }
                    });
                    // mousedown mempertahankan fokus input; click bekerja untuk mouse dan sentuhan.
                    list.addEventListener('mousedown', (event) => event.preventDefault());
                    list.addEventListener('click', (event) => {
                        const option = event.target.closest('[role="option"]');
                        if (option) pick(Number(option.dataset.index));
                    });
                    document.addEventListener('click', (event) => {
                        if (!input.closest('.ws-combo')?.contains(event.target)) setOpen(false);
                    });

                    return {
                        rerender: () => { if (items.length && !list.hidden) render(); },
                        reset: () => { items = []; setOpen(false); setStatusText(idle); },
                        // Seluruh hasil untuk teks aktif: pakai hasil terakhir bila tidak terpotong, selain itu ambil lengkap.
                        async all() {
                            const q = input.value.trim();
                            if (last.q === q && !last.hasMore) return last.data;
                            setStatusText('Memuat…');
                            const result = await fetchItems(q, true);
                            setStatusText('');
                            return result.data;
                        },
                        setStatus: (text) => { setStatusText(text); },
                    };
                }

                const usersSelect = document.getElementById('work-users');
                const userSearch = document.getElementById('ws-user-search');
                if (usersSelect && userSearch) {
                    const chips = document.getElementById('ws-user-chips');
                    const countBadge = document.getElementById('ws-selected-count');
                    const clearAllBtn = document.getElementById('ws-clear-all-users');
                    // Pilihan berdasarkan ID; dipulihkan dari option old('users') yang dirender server.
                    const selected = new Map(Array.from(usersSelect.options, (opt) => [String(opt.value), opt.textContent]));

                    const sync = () => {
                        usersSelect.replaceChildren(...Array.from(selected, ([id, name]) => {
                            const opt = new Option(name, id, true, true);
                            return opt;
                        }));
                        chips.replaceChildren(...Array.from(selected, ([id, name]) => {
                            const li = document.createElement('li');
                            li.className = 'ws-chip';
                            const label = document.createElement('span');
                            label.textContent = name;
                            const remove = document.createElement('button');
                            remove.type = 'button';
                            remove.className = 'ws-chip-remove';
                            remove.dataset.userId = id;
                            remove.setAttribute('aria-label', `Hapus ${name}`);
                            remove.textContent = '×';
                            li.append(label, remove);
                            return li;
                        }));
                        if (countBadge) countBadge.textContent = `${selected.size} dipilih`;
                        if (clearAllBtn) clearAllBtn.hidden = selected.size === 0;
                        userSuggest.rerender();
                    };

                    const userSuggest = createSuggest({
                        input: userSearch,
                        list: document.getElementById('ws-user-suggestions'),
                        status: document.getElementById('ws-user-status'),
                        isSelected: (item) => selected.has(String(item.id)),
                        onPick: (item) => {
                            const key = String(item.id);
                            if (selected.has(key)) selected.delete(key);
                            else selected.set(key, item.name);
                            sync();
                        },
                    });

                    chips.addEventListener('click', (event) => {
                        const button = event.target.closest('.ws-chip-remove');
                        if (!button) return;
                        selected.delete(button.dataset.userId);
                        sync();
                        userSearch.focus();
                    });

                    document.getElementById('ws-select-all-users')?.addEventListener('click', async (event) => {
                        const button = event.currentTarget;
                        button.disabled = true;
                        try {
                            const all = await userSuggest.all();
                            all.forEach((item) => selected.set(String(item.id), item.name));
                            sync();
                            userSuggest.setStatus(`${all.length} karyawan ditambahkan.`);
                        } catch (error) {
                            if (error.name !== 'AbortError') userSuggest.setStatus('Gagal memuat. Coba lagi.');
                        } finally {
                            button.disabled = false;
                        }
                    });

                    document.getElementById('ws-clear-all-users')?.addEventListener('click', () => {
                        selected.clear();
                        sync();
                    });

                    sync();
                }

                const locationSearch = document.getElementById('work-location-search');
                const locationId = document.getElementById('work-location-id');
                if (locationSearch && locationId) {
                    const clearButton = document.getElementById('work-location-clear');
                    const locationStatus = document.getElementById('work-location-status');
                    let pickedName = locationId.value ? locationSearch.value : '';

                    const setLocation = (item) => {
                        locationId.value = item ? String(item.id) : '';
                        pickedName = item ? item.name : '';
                        locationSearch.value = pickedName;
                        clearButton.hidden = !item;
                        locationSuggest.reset();
                        locationStatus.textContent = item ? `Terpilih: ${item.name}` : 'Tanpa lokasi kerja';
                    };

                    const locationSuggest = createSuggest({
                        input: locationSearch,
                        list: document.getElementById('work-location-suggestions'),
                        status: locationStatus,
                        idle: 'Tanpa lokasi kerja',
                        isSelected: (item) => String(item.id) === locationId.value,
                        onPick: (item) => setLocation(item),
                    });

                    // Teks diubah setelah memilih: ID dikosongkan sampai hasil lain dipilih.
                    locationSearch.addEventListener('input', () => {
                        if (locationId.value && locationSearch.value !== pickedName) {
                            locationId.value = '';
                            pickedName = '';
                            clearButton.hidden = true;
                        }
                    });
                    clearButton?.addEventListener('click', () => {
                        setLocation(null);
                        locationSearch.focus();
                    });
                }

                // 3. Pencarian & filter tabel Jadwal tersimpan (schedule_q, Aktif/Nonaktif, Status).
                const savedResults = document.querySelector('[data-saved-schedule-results]');
                const tableSearch = document.querySelector('[data-saved-schedule-live-search]');
                const tableStatus = document.getElementById('ws-table-status');
                const tableAktif = document.getElementById('ws-table-aktif');
                const indexBaseUrl = @json(route('hr.work-schedules.index'));
                const displayedMonth = @json($month);

                if (savedResults) {
                    let savedTimer;
                    let savedRequest;

                    async function loadSavedResults() {
                        const url = new URL(indexBaseUrl, window.location.origin);
                        url.searchParams.set('month', displayedMonth);
                        const scheduleQVal = (tableSearch?.value || '').trim();
                        if (scheduleQVal !== '') url.searchParams.set('schedule_q', scheduleQVal);
                        if ((tableAktif?.value || '') === 'nonaktif') url.searchParams.set('aktif', 'nonaktif');
                        const statusVal = (tableStatus?.value || '').trim();
                        if (statusVal !== '') url.searchParams.set('status', statusVal);

                        savedRequest?.abort();
                        const currentRequest = new AbortController();
                        savedRequest = currentRequest;
                        savedResults.classList.add('is-loading');
                        savedResults.setAttribute('aria-busy', 'true');

                        try {
                            const response = await fetch(url, {
                                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                                signal: currentRequest.signal,
                            });
                            if (!response.ok) throw new Error('Pencarian jadwal gagal');
                            const documentResult = new DOMParser().parseFromString(await response.text(), 'text/html');
                            const nextSavedResults = documentResult.querySelector('[data-saved-schedule-results]');
                            if (nextSavedResults) savedResults.innerHTML = nextSavedResults.innerHTML;
                            window.history.replaceState(null, '', url);
                        } catch (error) {
                            if (error.name !== 'AbortError') console.error(error);
                        } finally {
                            if (savedRequest === currentRequest) {
                                savedResults.classList.remove('is-loading');
                                savedResults.setAttribute('aria-busy', 'false');
                            }
                        }
                    }

                    tableSearch?.addEventListener('input', () => {
                        clearTimeout(savedTimer);
                        savedTimer = setTimeout(loadSavedResults, 350);
                    });
                    tableSearch?.addEventListener('keydown', (event) => {
                        if (event.key === 'Enter') {
                            event.preventDefault();
                            clearTimeout(savedTimer);
                            loadSavedResults();
                        }
                    });
                    tableAktif?.addEventListener('change', () => { clearTimeout(savedTimer); loadSavedResults(); });
                    tableStatus?.addEventListener('change', () => { clearTimeout(savedTimer); loadSavedResults(); });
                }
            })();
        </script>
    @endif

    <style>
        .ws-row-actions {
            white-space: nowrap;
        }
        .ws-action-group {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            align-items: center;
        }
        .ws-action-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            min-height: 32px;
            padding: 5px 11px;
            border-radius: 8px;
            font-family: inherit;
            font-size: 0.75rem;
            font-weight: 600;
            line-height: 1.35;
            cursor: pointer;
            text-decoration: none;
            white-space: nowrap;
            box-sizing: border-box;
            border: 1.5px solid transparent;
            transition: all 0.15s ease;
        }
        .ws-action-btn svg {
            flex-shrink: 0;
        }
        .ws-action-btn--detail {
            background: rgba(20, 93, 160, 0.08);
            border-color: rgba(20, 93, 160, 0.24);
            color: var(--primary, #145da0);
        }
        .ws-action-btn--detail:hover {
            background: rgba(20, 93, 160, 0.14);
            border-color: var(--primary, #145da0);
            color: var(--primary-dark, #0a3d62);
        }
        .ws-action-btn--edit {
            background: var(--white, #fff);
            border-color: var(--border, #cbd5e1);
            color: var(--text-secondary, #334155);
        }
        .ws-action-btn--edit:hover {
            background: var(--gray-50, #f8fafc);
            border-color: var(--primary, #145da0);
            color: var(--primary, #145da0);
        }
        .ws-action-btn--danger {
            background: #fef2f2;
            border-color: #fecaca;
            color: #dc2626;
        }
        .ws-action-btn--danger:hover {
            background: #fee2e2;
            border-color: #fca5a5;
            color: #b91c1c;
        }
        .ws-conflict-dialog {
            width: min(560px, calc(100% - 32px));
            max-height: min(80vh, 720px);
            border: 1px solid var(--border-light, #e2e8f0);
            border-radius: 16px;
            padding: 24px;
            color: var(--text-primary, #0f172a);
            box-shadow: 0 20px 50px rgba(15, 23, 42, 0.25);
        }
        .ws-conflict-dialog::backdrop { background: rgba(15, 23, 42, 0.55); }
        .ws-conflict-dialog h2 { margin: 0 0 8px; font-size: 1.1rem; }
        .ws-conflict-dialog p { margin: 0 0 16px; color: var(--text-secondary, #475569); }
        .ws-conflict-list { max-height: 45vh; overflow-y: auto; }
        .ws-conflict-list ul { margin: 0; padding-left: 22px; }
        .ws-conflict-list li { margin-bottom: 8px; overflow-wrap: anywhere; }
        .ws-conflict-actions { display: flex; justify-content: flex-end; gap: 8px; margin-top: 20px; }
        /* ========================================== */
        /* SECTION HEADER                             */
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
        .icon-navy {
            background: rgba(10, 61, 98, 0.08);
            color: var(--primary-dark, #0a3d62);
        }
        .section-title {
            margin: 0;
            font-size: 1rem;
            font-weight: 800;
            color: var(--text-primary, #0f172a);
            letter-spacing: -0.01em;
            line-height: 1.25;
        }
        .section-subtitle {
            margin: 0;
            font-size: 0.8125rem;
            color: var(--text-muted, #64748b);
            font-weight: 500;
            line-height: 1.35;
        }

        /* ========================================== */
        /* ALERTS                                     */
        /* ========================================== */
        .lm-alert {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 16px;
            border-radius: 12px;
            margin-bottom: 16px;
            font-size: 13px;
            font-weight: 600;
        }
        .lm-alert--success {
            background: rgba(34, 197, 94, 0.08);
            border: 1px solid rgba(34, 197, 94, 0.25);
            color: #15803d;
        }
        .lm-alert--error {
            background: rgba(239, 68, 68, 0.08);
            border: 1px solid rgba(239, 68, 68, 0.25);
            color: #dc2626;
        }

        /* ========================================== */
        /* TOP BAR & STATS                            */
        /* ========================================== */
        .ws-top-card {
            background: var(--white, #fff);
            border: 1px solid var(--border-light, #e2e8f0);
            border-radius: 16px;
            padding: 14px 16px;
            margin-bottom: 16px;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        }
        .ws-month-form {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        .ws-period-controls {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            align-items: end;
        }
        .ws-month-field {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }
        .ws-month-submit {
            grid-column: 1 / -1;
            display: flex;
        }
        .ws-month-submit .ws-btn {
            width: 100%;
        }
        .ws-select--month {
            min-width: 150px;
        }
        .ws-select--year {
            min-width: 110px;
        }
        .ws-related-links {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            align-items: center;
        }
        .ws-link-chip {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 12px;
            border-radius: 10px;
            border: 1px solid var(--border, #cbd5e1);
            background: var(--gray-50, #f8fafc);
            color: var(--text-secondary, #334155);
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.18s ease;
        }
        .ws-link-chip:hover {
            border-color: var(--primary, #145da0);
            color: var(--primary, #145da0);
            background: rgba(20, 93, 160, 0.05);
        }

        .lm-stats {
            display: flex;
            align-items: stretch;
            gap: 1px;
            background: var(--border-light, #e2e8f0);
            border-radius: 16px;
            overflow: hidden;
            margin-bottom: 16px;
            border: 1px solid var(--border-light, #e2e8f0);
        }
        .lm-stat {
            flex: 1;
            background: var(--white, #fff);
            padding: 12px 8px;
            text-align: center;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 4px;
            min-width: 0;
        }
        .lm-stat-value {
            font-size: 1.125rem;
            font-weight: 800;
            color: var(--text-primary, #0f172a);
            line-height: 1;
        }
        .lm-stat-value--primary { color: var(--primary, #145da0); }
        .lm-stat-value--success { color: #16a34a; }
        .lm-stat-value--neutral { color: #d97706; }
        .lm-stat-label {
            font-size: 0.625rem;
            font-weight: 700;
            color: var(--text-muted, #64748b);
            text-transform: uppercase;
            letter-spacing: 0.03em;
            line-height: 1.2;
        }
        .lm-stat-divider { display: none; }

        /* ========================================== */
        /* CARDS & BUILDER                            */
        /* ========================================== */
        .ws-card {
            background: var(--white, #fff);
            border: 1px solid var(--border-light, #e2e8f0);
            border-radius: 14px;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
            margin-bottom: 20px;
            overflow: visible;
        }
        .ws-card-header {
            padding: 16px 20px;
            border-bottom: 1px solid var(--border-light, #e2e8f0);
            border-radius: 13px 13px 0 0;
            display: flex;
            flex-direction: column;
            gap: 10px;
            background: linear-gradient(180deg, rgba(248, 250, 252, 0.9), rgba(255, 255, 255, 1));
        }
        .ws-card-title {
            margin: 0;
            font-size: 0.95rem;
            font-weight: 800;
            color: var(--text-primary, #0f172a);
        }
        .ws-card-subtitle {
            margin: 2px 0 0;
            font-size: 0.8rem;
            color: var(--text-muted, #64748b);
        }
        .ws-period-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            align-self: flex-start;
            padding: 6px 12px;
            border-radius: 999px;
            background: rgba(20, 93, 160, 0.08);
            color: var(--primary, #145da0);
            font-size: 0.75rem;
            font-weight: 700;
        }

        .ws-builder-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 20px;
            padding: 18px 20px;
        }

        .ws-step-section {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        .ws-step-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }
        .ws-step-title-wrap {
            display: flex;
            align-items: flex-start;
            gap: 10px;
        }
        .ws-step-number {
            width: 26px;
            height: 26px;
            border-radius: 8px;
            background: var(--primary-dark, #0a3d62);
            color: #fff;
            font-size: 0.75rem;
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            margin-top: 1px;
        }
        .ws-step-title {
            margin: 0;
            display: block;
            font-size: 0.875rem;
            font-weight: 700;
            color: var(--text-primary, #0f172a);
        }
        .ws-step-desc {
            margin: 2px 0 0;
            font-size: 0.75rem;
            color: var(--text-muted, #64748b);
        }
        .ws-selected-badge {
            display: inline-flex;
            align-items: center;
            padding: 4px 10px;
            border-radius: 999px;
            background: rgba(20, 93, 160, 0.1);
            color: var(--primary, #145da0);
            font-size: 0.75rem;
            font-weight: 700;
            white-space: nowrap;
        }

        /* Screen-reader / hidden select for form submission */
        .ws-sr-only {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            margin: -1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
            border: 0;
        }

        /* Employee Picker */
        [data-saved-schedule-results] {
            transition: opacity 0.15s ease;
        }
        [data-saved-schedule-results].is-loading {
            opacity: 0.55;
            pointer-events: none;
        }
        .ws-user-picker {
            border: 1px solid var(--border, #cbd5e1);
            border-radius: 12px;
            overflow: visible;
            background: var(--white, #fff);
        }
        .ws-user-picker-toolbar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
            padding: 10px 12px;
            background: var(--gray-50, #f8fafc);
            border-radius: 11px;
        }
        .ws-user-picker:has(.ws-chips:not(:empty)) .ws-user-picker-toolbar,
        .ws-user-picker:has(.ws-suggest-status:not([hidden])) .ws-user-picker-toolbar {
            border-bottom: 1px solid var(--border-light, #e2e8f0);
            border-radius: 11px 11px 0 0;
        }
        .ws-user-search-wrap {
            position: relative;
            flex: 1 1 220px;
            min-width: 0;
        }
        .ws-input-box {
            position: relative;
        }
        .ws-user-search-icon {
            position: absolute;
            left: 11px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted, #64748b);
            pointer-events: none;
        }
        .ws-user-search-input {
            width: 100%;
            box-sizing: border-box;
            height: 38px;
            padding: 0 12px 0 34px;
            border: 1px solid var(--border, #cbd5e1);
            border-radius: 9px;
            font-size: 0.8125rem;
            color: var(--text-primary, #0f172a);
            background: var(--white, #fff);
            outline: none;
            font-family: inherit;
        }
        .ws-user-search-input:focus {
            border-color: var(--primary, #145da0);
            box-shadow: 0 0 0 3px rgba(20, 93, 160, 0.1);
        }
        .ws-user-bulk-btns {
            display: flex;
            gap: 6px;
            flex-shrink: 0;
        }
        .ws-btn-ghost {
            height: 38px;
            padding: 0 12px;
            border-radius: 9px;
            border: 1px solid var(--border, #cbd5e1);
            background: var(--white, #fff);
            color: var(--text-secondary, #334155);
            font-size: 0.78rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.15s ease;
            white-space: nowrap;
        }
        .ws-btn-ghost:hover {
            border-color: var(--primary, #145da0);
            color: var(--primary, #145da0);
        }
        .ws-btn-ghost--danger:hover {
            border-color: #fecaca;
            background: #fef2f2;
            color: #dc2626;
        }

        /* Saran pencarian (floating di bawah input) dan chip pilihan */
        .ws-combo { position: relative; }
        .ws-location-combo { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }
        .ws-location-combo .ws-input { flex: 1 1 220px; min-width: 0; }
        .ws-btn-ghost[hidden] { display: none; }
        .ws-suggest {
            position: absolute;
            top: calc(100% + 4px);
            left: 0;
            right: 0;
            z-index: 40;
            list-style: none;
            margin: 0;
            padding: 4px;
            max-height: 240px;
            overflow-y: auto;
            border: 1px solid var(--border, #cbd5e1);
            border-radius: 10px;
            background: var(--white, #fff);
            box-shadow: 0 12px 28px rgba(15, 23, 42, 0.14);
        }
        .ws-suggest[hidden] { display: none; }
        .ws-suggest-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 8px 10px;
            border-radius: 8px;
            font-size: 0.8125rem;
            font-weight: 600;
            color: var(--text-primary, #0f172a);
            cursor: pointer;
            overflow-wrap: anywhere;
        }
        .ws-suggest-item:hover,
        .ws-suggest-item.is-active { background: rgba(20, 93, 160, 0.08); }
        .ws-suggest-item.is-active { outline: 2px solid var(--primary, #145da0); outline-offset: -2px; }
        .ws-suggest-item.is-selected { background: rgba(20, 93, 160, 0.06); color: var(--primary-dark, #0a3d62); }
        .ws-suggest-name { min-width: 0; }
        .ws-suggest-check {
            flex-shrink: 0;
            padding: 2px 7px;
            border-radius: 999px;
            background: rgba(20, 93, 160, 0.12);
            color: var(--primary-dark, #0a3d62);
            font-size: 0.6875rem;
            font-weight: 700;
        }
        .ws-suggest-status { margin: 0; padding: 6px 12px 0; font-size: 0.75rem; color: var(--text-muted, #64748b); }
        .ws-suggest-status[hidden] { display: none; }
        .ws-chips { list-style: none; display: flex; flex-wrap: wrap; gap: 6px; margin: 0; padding: 10px 12px; max-height: 180px; overflow-y: auto; }
        .ws-chips:empty { display: none; }
        .ws-chip {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            max-width: 100%;
            padding: 3px 4px 3px 10px;
            border-radius: 999px;
            background: rgba(20, 93, 160, 0.08);
            border: 1px solid rgba(20, 93, 160, 0.25);
            color: var(--primary-dark, #0a3d62);
            font-size: 0.78rem;
            font-weight: 600;
        }
        .ws-chip span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .ws-chip-remove {
            width: 22px;
            height: 22px;
            flex-shrink: 0;
            border: 0;
            border-radius: 999px;
            background: transparent;
            color: inherit;
            font-size: 1rem;
            line-height: 1;
            cursor: pointer;
        }
        .ws-chip-remove:hover { background: rgba(20, 93, 160, 0.15); }
        .ws-chip-remove:focus-visible { outline: 2px solid var(--primary, #145da0); outline-offset: 1px; }

        /* Info Banner */
        .ws-info-banner {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            padding: 12px 14px;
            border-radius: 12px;
            background: rgba(20, 93, 160, 0.06);
            border: 1px solid rgba(20, 93, 160, 0.16);
            color: var(--primary-dark, #0a3d62);
            font-size: 0.78rem;
            line-height: 1.45;
        }
        .ws-info-banner svg {
            flex-shrink: 0;
            margin-top: 1px;
            color: var(--primary, #145da0);
        }
        .ws-info-banner p {
            margin: 0;
        }

        /* Date Ranges List */
        .ws-ranges-list {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .ws-range-row {
            display: grid;
            grid-template-columns: 1fr;
            gap: 10px;
            padding: 12px;
            border-radius: 12px;
            border: 1px solid var(--border-light, #e2e8f0);
            background: var(--gray-50, #f8fafc);
            align-items: end;
        }
        .ws-field-label {
            display: flex;
            flex-direction: column;
            gap: 5px;
            font-size: 0.72rem;
            font-weight: 700;
            color: var(--text-secondary, #334155);
            text-transform: uppercase;
            letter-spacing: 0.03em;
        }
        .ws-field-note { margin: -4px 0 0; color: var(--text-muted, #64748b); font-size: 0.75rem; }
        .ws-field-note--error { color: #b91c1c; font-weight: 600; }
        .ws-input,
        .ws-select {
            width: 100%;
            min-height: 40px;
            padding: 8px 12px;
            border: 1.5px solid var(--border, #cbd5e1);
            border-radius: 10px;
            background: var(--white, #fff);
            color: var(--text-primary, #0f172a);
            font-size: 0.84rem;
            font-weight: 500;
            outline: none;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
            box-sizing: border-box;
        }
        .ws-input:focus,
        .ws-select:focus {
            border-color: var(--primary, #145da0);
            box-shadow: 0 0 0 3px rgba(20, 93, 160, 0.1);
        }
        .ws-input--month {
            max-width: 220px;
        }
        .ws-select--compact {
            width: auto;
            min-width: 145px;
        }

        /* Buttons */
        .ws-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            min-height: 40px;
            padding: 9px 16px;
            border-radius: 10px;
            font-size: 0.8125rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.18s ease;
            border: none;
            text-decoration: none;
            white-space: nowrap;
        }
        .ws-btn--primary {
            background: var(--primary, #145da0);
            color: #fff;
        }
        .ws-btn--primary:hover {
            background: var(--primary-dark, #0a3d62);
        }
        .ws-btn--outline {
            background: var(--white, #fff);
            color: var(--primary, #145da0);
            border: 1.5px solid rgba(20, 93, 160, 0.35);
        }
        .ws-btn--outline:hover {
            background: rgba(20, 93, 160, 0.06);
            border-color: var(--primary, #145da0);
        }
        .ws-btn--submit {
            background: linear-gradient(135deg, var(--primary-dark, #0a3d62), var(--primary, #145da0));
            color: #fff;
            padding: 11px 22px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(10, 61, 98, 0.22);
        }
        .ws-btn--submit:hover {
            box-shadow: 0 6px 18px rgba(10, 61, 98, 0.3);
            transform: translateY(-1px);
        }
        .ws-btn-remove {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            width: 100%;
            min-height: 40px;
            padding: 8px 12px;
            border-radius: 10px;
            border: 1px solid #fecaca;
            background: #fef2f2;
            color: #dc2626;
            font-size: 0.78rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .ws-btn-remove:hover:not(:disabled) {
            background: #fee2e2;
            border-color: #fca5a5;
        }
        .ws-btn-remove.is-disabled {
            opacity: 0.45;
            cursor: not-allowed;
        }

        .ws-form-footer {
            display: flex;
            flex-direction: column;
            gap: 10px;
            padding-top: 12px;
            border-top: 1px solid var(--border-light, #e2e8f0);
            margin-top: 4px;
        }
        .ws-form-hint {
            font-size: 0.75rem;
            color: var(--text-muted, #64748b);
        }

        /* ========================================== */
        /* SAVED TABLE                                */
        /* ========================================== */
        .ws-saved-header {
            padding: 16px 20px;
            border-bottom: 1px solid var(--border-light, #e2e8f0);
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        .ws-saved-filters {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            align-items: center;
        }
        .ws-saved-search-wrap {
            position: relative;
            flex: 1;
            min-width: 200px;
        }

        .lm-table-wrap {
            overflow-x: auto;
        }
        .lm-data-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 680px;
        }
        .lm-data-table th {
            text-align: left;
            padding: 13px 16px;
            font-size: 0.6875rem;
            font-weight: 700;
            color: var(--text-muted, #64748b);
            text-transform: uppercase;
            letter-spacing: 0.05em;
            background: var(--gray-50, #f8fafc);
            border-bottom: 1px solid var(--border-light, #e2e8f0);
        }
        .lm-data-table td {
            padding: 13px 16px;
            border-bottom: 1px solid var(--border-light, #e2e8f0);
            vertical-align: middle;
            font-size: 0.8125rem;
            color: var(--text-primary, #0f172a);
        }
        .lm-data-table tr:last-child td {
            border-bottom: none;
        }
        .lm-data-table tbody tr:hover td {
            background: var(--gray-50, #f8fafc);
        }

        .ws-date-cell {
            display: flex;
            flex-direction: column;
            gap: 2px;
        }
        .ws-date-main {
            font-weight: 700;
            color: var(--text-primary, #0f172a);
        }
        .ws-date-sub {
            font-size: 0.72rem;
            color: var(--text-muted, #64748b);
        }

        .lm-employee {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .lm-employee-avatar {
            width: 34px;
            height: 34px;
            border-radius: 10px;
            background: rgba(20, 93, 160, 0.08);
            color: var(--primary, #145da0);
            font-size: 0.78rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .lm-employee-name {
            font-size: 0.8125rem;
            font-weight: 600;
            color: var(--text-primary, #0f172a);
        }

        .ws-shift-pill {
            display: inline-flex;
            align-items: center;
            padding: 4px 10px;
            border-radius: 8px;
            background: rgba(20, 93, 160, 0.08);
            color: var(--primary, #145da0);
            font-size: 0.75rem;
            font-weight: 700;
        }
        .ws-time-cell {
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
        }
        .ws-time-badge {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 0.78rem;
            font-weight: 600;
            padding: 3px 8px;
            border-radius: 6px;
            background: var(--gray-100, #f1f5f9);
            color: var(--text-primary, #0f172a);
        }
        .ws-overnight-tag {
            font-size: 0.68rem;
            font-weight: 700;
            padding: 2px 7px;
            border-radius: 999px;
            background: rgba(124, 58, 237, 0.1);
            color: #6d28d9;
        }
        .ws-status-group {
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
        }
        .lm-badge {
            display: inline-flex;
            align-items: center;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 0.6875rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.03em;
        }
        .lm-badge--success {
            background: rgba(34, 197, 94, 0.12);
            color: #15803d;
        }
        .lm-badge--holiday {
            background: rgba(245, 158, 11, 0.14);
            color: #b45309;
        }
        .ws-tz-badge {
            font-size: 0.68rem;
            font-weight: 700;
            padding: 3px 7px;
            border-radius: 6px;
            background: var(--gray-100, #f1f5f9);
            color: var(--text-secondary, #475569);
        }
        .ws-text-muted {
            color: var(--text-muted, #94a3b8);
        }

        .lm-empty {
            text-align: center;
            padding: 36px 20px;
        }
        .lm-empty-icon {
            width: 54px;
            height: 54px;
            border-radius: 14px;
            background: var(--gray-50, #f8fafc);
            color: var(--text-muted, #94a3b8);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 10px;
        }
        .lm-empty-title {
            font-size: 0.9rem;
            font-weight: 700;
            color: var(--text-primary, #0f172a);
            margin-bottom: 4px;
        }
        .lm-empty-sub {
            font-size: 0.78rem;
            color: var(--text-muted, #64748b);
            max-width: 420px;
            margin: 0 auto;
        }

        /* ========================================== */
        /* RESPONSIVE BREAKPOINTS                     */
        /* ========================================== */
        @media (min-width: 640px) {
            .ws-month-form {
                flex-direction: row;
                align-items: flex-end;
                justify-content: space-between;
            }
            .ws-period-controls {
                display: flex;
                align-items: flex-end;
                gap: 10px;
            }
            .ws-month-submit {
                grid-column: auto;
            }
            .ws-month-submit .ws-btn {
                width: auto;
            }
            .ws-card-header {
                flex-direction: row;
                align-items: center;
                justify-content: space-between;
            }
            .ws-range-row {
                grid-template-columns: 1.5fr 1.2fr auto;
            }
            .ws-btn-remove {
                width: auto;
            }
            .ws-form-footer {
                flex-direction: row;
                align-items: center;
                justify-content: space-between;
            }
            .ws-saved-header {
                flex-direction: row;
                align-items: center;
                justify-content: space-between;
            }
        }

        @media (min-width: 768px) {
            .section-icon {
                width: 40px;
                height: 40px;
                border-radius: 12px;
            }
            .section-title {
                font-size: 1.2rem;
            }
            .lm-stats {
                border-radius: 14px;
            }
            .lm-stat {
                padding: 16px 14px;
            }
            .lm-stat-value {
                font-size: 1.4rem;
            }
            .lm-stat-label {
                font-size: 0.72rem;
            }
        }

        /* Compact & Mobile-first Refinements */
        #ws-builder-form[hidden] {
            display: none !important;
        }
        .ws-btn--compact {
            min-height: 36px;
            padding: 7px 14px;
            font-size: 0.8125rem;
            border-radius: 10px;
        }
        .ws-form-footer {
            justify-content: flex-end;
        }
        @media (max-width: 720px) {
            #ws-saved-table thead {
                display: none;
            }
            #ws-saved-table,
            #ws-saved-table tbody,
            #ws-saved-table tr,
            #ws-saved-table td {
                display: block;
                width: 100%;
            }
            #ws-saved-table tbody {
                display: flex;
                flex-direction: column;
                gap: 10px;
                padding: 12px;
            }
            #ws-saved-table tr {
                background: var(--white);
                border: 1px solid var(--border);
                border-radius: 12px;
                padding: 12px;
            }
            #ws-saved-table td {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 10px;
                padding: 5px 0;
                border: 0 !important;
                text-align: right;
            }
            #ws-saved-table td::before {
                content: attr(data-label);
                font-size: 0.75rem;
                font-weight: 600;
                color: var(--text-muted);
                text-align: left;
                flex-shrink: 0;
            }
            #ws-saved-table td[colspan] {
                display: block;
                text-align: center;
                padding: 8px 0;
            }
            #ws-saved-table td[colspan]::before {
                display: none;
            }
            #ws-saved-table td.ws-row-actions {
                padding-top: 10px;
                margin-top: 6px;
                border-top: 1px solid var(--border-light) !important;
                justify-content: flex-end;
            }
            #ws-saved-table td.ws-row-actions::before {
                display: none;
            }
        }
    </style>

</x-app>
