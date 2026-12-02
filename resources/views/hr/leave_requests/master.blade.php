<x-app title="Master Izin / Cuti">

    <x-slot name="header">
        <div class="section-header-inline">
            <div class="section-icon icon-navy">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
            </div>
            <div>
                <h1 class="section-title">Master Izin &amp; Cuti</h1>
                <p class="section-subtitle">Riwayat pengajuan izin dan cuti seluruh karyawan</p>
            </div>
        </div>
    </x-slot>

    {{-- Flash Messages --}}
    @if(session('success'))
        <div class="lm-alert lm-alert--success">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="lm-alert lm-alert--error">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="10"/>
                <line x1="12" y1="8" x2="12" y2="12"/>
                <line x1="12" y1="16" x2="12.01" y2="16"/>
            </svg>
            {{ session('error') }}
        </div>
    @endif

    @php
        $statusLabels = [
            \App\Models\LeaveRequest::PENDING_SUPERVISOR => 'Menunggu Supervisor',
            \App\Models\LeaveRequest::PENDING_HR => 'Menunggu HRD',
            \App\Models\LeaveRequest::STATUS_APPROVED => 'Disetujui',
            \App\Models\LeaveRequest::STATUS_REJECTED => 'Ditolak',
            \App\Models\LeaveRequest::STATUS_CANCELLED => 'Dibatalkan',
            'CANCEL_REQ' => 'Pengajuan Batal',
        ];
        $indonesianDayAbbreviations = [
            0 => 'Min',
            1 => 'Sen',
            2 => 'Sel',
            3 => 'Rab',
            4 => 'Kam',
            5 => 'Jum',
            6 => 'Sab',
        ];
        $formatIndonesianShortDate = static function ($date) use ($indonesianDayAbbreviations): string {
            return $indonesianDayAbbreviations[$date->dayOfWeek].', '.$date->format('d/m/Y');
        };
        $hasAdvancedFilter = (bool) (($typeFilter ?? null) || ($status ?? null) || ($submittedRange ?? null) || ($periodRange ?? null) || ($pt_id ?? null));
        $activeFilterCount = collect([$typeFilter, $status, $submittedRange, $periodRange, $pt_id])->filter()->count();
    @endphp

    {{-- Unified Master Toolbar --}}
    <div class="lm-toolbar">
        <form method="GET" action="{{ route('hr.leave.master') }}" id="filterForm">
            <div class="lm-toolbar-row">
                <div class="lm-search-input-wrap">
                    <svg class="lm-search-icon" width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <input type="search" name="q" value="{{ $q ?? '' }}" placeholder="Cari nama karyawan..." autocomplete="off" class="lm-search-input" aria-label="Cari nama karyawan" data-leave-live-search>
                </div>

                <button type="button" class="lm-btn-toggle-filter {{ $hasAdvancedFilter ? 'active' : '' }}" onclick="toggleFilterPanel()" aria-controls="filterPanel" aria-expanded="{{ $hasAdvancedFilter ? 'true' : 'false' }}">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
                    </svg>
                    Filter
                    <span id="leave-filter-badge" class="lm-filter-badge" @unless($hasAdvancedFilter) hidden @endunless>{{ $activeFilterCount }}</span>
                </button>

                <a href="{{ route('hr.leave.master') }}" id="leave-reset" class="lm-btn-reset" @if(! (($q ?? null) || $hasAdvancedFilter)) hidden @endif>
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                    Reset
                </a>

                <details class="lm-export-menu" data-leave-export-menu>
                    <summary class="lm-btn-secondary" data-leave-export-trigger>
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                        </svg>
                        Export
                        <svg class="lm-export-chevron" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m6 9 6 6 6-6"/>
                        </svg>
                    </summary>
                    <div class="lm-export-dropdown">
                        <a href="{{ route('hr.leave.master.export', request()->query()) }}" data-leave-export-all>
                            <span>Export semua data</span>
                            <small>Unduh data sesuai filter aktif</small>
                        </a>
                        <a href="{{ route('hr.leave.master.export-cuti') }}" data-leave-export-cuti>
                            <span>Export Cuti</span>
                            <small>Unduh rekap cuti tahun {{ now()->year }}</small>
                        </a>
                    </div>
                </details>

                <a href="{{ route('hr.leave.manual.create') }}" class="lm-btn-primary">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    Tambah Data
                </a>
            </div>

            <div class="lm-filter-panel" id="filterPanel" style="{{ $hasAdvancedFilter ? '' : 'display: none;' }}">
                <div class="lm-filter-grid">
                    <div class="lm-filter-group">
                        <label class="lm-filter-label" for="submitted_range">Tanggal Pengajuan</label>
                        <input type="text"
                            id="submitted_range"
                            name="submitted_range"
                            value="{{ $submittedRange ?? '' }}"
                            placeholder="Pilih rentang tanggal"
                            class="lm-filter-input"
                            autocomplete="off">
                    </div>

                    <div class="lm-filter-group">
                        <label class="lm-filter-label" for="period_range">Periode Izin</label>
                        <input type="text"
                            id="period_range"
                            name="period_range"
                            value="{{ $periodRange ?? '' }}"
                            placeholder="Pilih rentang periode"
                            class="lm-filter-input"
                            autocomplete="off">
                    </div>

                    <div class="lm-filter-group">
                        <label class="lm-filter-label" for="type">Jenis</label>
                        <select name="type" id="type" class="lm-filter-input">
                            <option value="">Semua Jenis</option>
                            @foreach($typeOptions as $case)
                                @php
                                    $val = $case->value;
                                    $lbl = ($val === \App\Enums\LeaveType::CUTI_KHUSUS->value) ? 'Cuti Khusus' : $case->label();
                                @endphp
                                <option value="{{ $val }}" @selected($typeFilter === $val)>{{ $lbl }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="lm-filter-group">
                        <label class="lm-filter-label" for="status">Status</label>
                        <select name="status" id="status" class="lm-filter-input">
                            <option value="">Semua Status</option>
                            @foreach($statusOptions as $opt)
                                <option value="{{ $opt }}" @selected($status === $opt)>
                                    {{ $statusLabels[$opt] ?? $opt }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="lm-filter-group">
                        <label class="lm-filter-label" for="pt_id">PT</label>
                        <select name="pt_id" id="pt_id" class="lm-filter-input">
                            <option value="">Semua PT</option>
                            @foreach($pts as $pt)
                                <option value="{{ $pt->id }}" @selected($pt_id == $pt->id)>{{ $pt->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="lm-filter-actions">
                        <button type="submit" class="lm-btn-apply">Terapkan Filter</button>
                    </div>
                </div>
            </div>
        </form>
    </div>

    {{-- Results Summary Bar --}}
    <div class="lm-results-bar" data-leave-stats>
        @if($items->total())
            <span>Menampilkan <strong>{{ $items->firstItem() }}–{{ $items->lastItem() }}</strong> dari <strong>{{ $items->total() }}</strong> pengajuan</span>
        @else
            <span>Tidak ada hasil</span>
        @endif
    </div>

    {{-- Master Table --}}
    <div class="lm-table-card" data-leave-results aria-live="polite">
        <div class="lm-table-scroll">
            <table class="lm-table">
                <thead>
                    <tr>
                        <th>Karyawan</th>
                        <th>Periode Izin</th>
                        <th>Jenis</th>
                        <th>Status</th>
                        <th>Tgl Pengajuan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($items as $row)
                        @php
                            $st = $row->status;
                            $badgeClass = 'lm-badge--neutral';
                            $statusLabel = $row->status_label ?? $statusLabels[$st] ?? $st;

                            if ($st === \App\Models\LeaveRequest::STATUS_APPROVED) {
                                $badgeClass = 'lm-badge--success';
                            } elseif ($st === \App\Models\LeaveRequest::STATUS_REJECTED) {
                                $badgeClass = 'lm-badge--error';
                            } elseif ($st === \App\Models\LeaveRequest::PENDING_SUPERVISOR) {
                                $badgeClass = 'lm-badge--warning';
                                $statusLabel = 'Menunggu Atasan';
                            } elseif ($st === \App\Models\LeaveRequest::PENDING_HR) {
                                $roleVal = $row->user->role instanceof \App\Enums\UserRole ? $row->user->role->value : $row->user->role;
                                $isHRStaff = in_array(strtoupper((string) $roleVal), ['HR STAFF']);
                                if ($isHRStaff) {
                                    $badgeClass = 'lm-badge--warning';
                                    $statusLabel = 'Menunggu Persetujuan';
                                } else {
                                    $badgeClass = 'lm-badge--teal';
                                    $statusLabel = 'Atasan Mengetahui';
                                }
                            }

                            $typeClass = 'lm-type--default';
                            $typeLabel = \Illuminate\Support\Str::contains($row->type_label, 'Cuti Khusus') ? 'Cuti Khusus' : $row->type_label;
                            if (in_array($row->type?->value, [\App\Enums\LeaveType::CUTI->value, \App\Enums\LeaveType::CUTI_KHUSUS->value])) {
                                $typeClass = 'lm-type--cuti';
                            } elseif ($row->type?->value === \App\Enums\LeaveType::SAKIT->value) {
                                $typeClass = 'lm-type--sakit';
                            } elseif (in_array($row->type?->value, [\App\Enums\LeaveType::IZIN_TELAT->value, \App\Enums\LeaveType::IZIN_PULANG_AWAL->value, \App\Enums\LeaveType::IZIN_TENGAH_KERJA->value, \App\Enums\LeaveType::IZIN->value])) {
                                $typeClass = 'lm-type--izin';
                            } elseif ($row->type?->value === \App\Enums\LeaveType::DINAS_LUAR->value) {
                                $typeClass = 'lm-type--dinas';
                            }

                            $summary = $summaries[$row->id] ?? ['deductions' => [], 'approval' => null];

                            $roleMeta = collect([
                                $row->user->position?->name,
                                $row->user->division?->name,
                            ])->filter()->implode(' · ');
                            $ptName = $row->user->profile?->pt?->name;
                            $timeLabel = $row->start_time
                                ? $row->start_time->format('H:i').($row->end_time ? '–'.$row->end_time->format('H:i') : '')
                                : null;

                            $periodText = $formatIndonesianShortDate($row->start_date);
                            if ($row->end_date && $row->end_date->ne($row->start_date)) {
                                $periodText .= ' s/d '.$formatIndonesianShortDate($row->end_date);
                            }
                            $submittedText = $row->created_at
                                ? $formatIndonesianShortDate($row->created_at).' · '.$row->created_at->format('H:i')
                                : '-';
                            $substituteText = collect([$row->substitute_pic, $row->substitute_phone])->filter()->implode(' · ');
                            $evidencePayload = collect($row->evidenceFiles())->map(function (array $file) use ($row): array {
                                $url = $file['is_legacy']
                                    ? route('leave-requests.supporting-file', $row)
                                    : route('leave-requests.attachment-file', ['leave_request' => $row->id, 'attachment' => $file['attachment_id']]);

                                return [
                                    'name' => $file['original_name'],
                                    'is_image' => (bool) $file['is_image'],
                                    'url' => $url,
                                ];
                            })->values()->all();

                            $modalPayload = [
                                'employee' => $row->user->name,
                                'meta' => collect([$roleMeta !== '' ? $roleMeta : null, $ptName])->filter()->implode(' · '),
                                'type_label' => $typeLabel,
                                'type_class' => $typeClass,
                                'status_label' => $statusLabel,
                                'status_class' => $badgeClass,
                                'period' => $periodText,
                                'time' => $timeLabel,
                                'submitted' => $submittedText,
                                'approval' => $summary['approval'],
                                'deductions' => $summary['deductions'],
                                'substitute' => $substituteText !== '' ? $substituteText : null,
                                'reason' => filled($row->reason) ? trim((string) $row->reason) : null,
                                'notes' => filled($row->notes) ? trim((string) $row->notes) : null,
                                'notes_hrd' => filled($row->notes_hrd) ? trim((string) $row->notes_hrd) : null,
                                'evidence' => $evidencePayload,
                                'detail_url' => route('hr.leave.show', $row),
                            ];
                        @endphp

                        <tr class="lm-row"
                            tabindex="0"
                            role="button"
                            aria-haspopup="dialog"
                            aria-controls="leaveDetailModal"
                            data-leave-detail="{{ json_encode($modalPayload, JSON_UNESCAPED_UNICODE) }}">
                            <td class="lm-td lm-td--employee">
                                <span class="lm-employee-name">{{ $row->user->name }}</span>
                                @if($roleMeta !== '' || $ptName)
                                    <div class="lm-employee-meta">
                                        @if($roleMeta !== '')
                                            <span>{{ $roleMeta }}</span>
                                        @endif
                                        @if($roleMeta !== '' && $ptName)
                                            <span class="lm-meta-sep">·</span>
                                        @endif
                                        @if($ptName)
                                            <span class="lm-employee-pt">{{ $ptName }}</span>
                                        @endif
                                    </div>
                                @endif
                            </td>

                            <td class="lm-td lm-td--period" data-label="Periode Izin">
                                <div class="lm-date-cell">
                                    <span class="lm-date-main">{{ $formatIndonesianShortDate($row->start_date) }}</span>
                                    @if($row->end_date && $row->end_date->ne($row->start_date))
                                        <span class="lm-date-range">s/d {{ $formatIndonesianShortDate($row->end_date) }}</span>
                                    @endif
                                    @if($timeLabel)
                                        <span class="lm-date-time">{{ $timeLabel }}</span>
                                    @endif
                                </div>
                            </td>

                            <td class="lm-td lm-td--type" data-label="Jenis">
                                <div class="lm-type-cell">
                                    <span class="lm-type {{ $typeClass }}">{{ $typeLabel }}</span>
                                    @foreach($summary['deductions'] as $deduction)
                                        <span class="lm-deduction-note {{ $deduction['type'] === 'leave' ? 'lm-deduction-note--leave' : 'lm-deduction-note--meal-allowance' }}" data-leave-deduction="{{ $deduction['type'] }}">{{ $deduction['text'] }}</span>
                                    @endforeach
                                </div>
                            </td>

                            <td class="lm-td lm-td--status" data-label="Status">
                                <span class="lm-badge {{ $badgeClass }}">{{ $statusLabel }}</span>
                                @if($summary['approval'])
                                    <div class="lm-approver-hint" data-leave-approval>{{ $summary['approval'] }}</div>
                                @endif
                            </td>

                            <td class="lm-td lm-td--submitted" data-label="Tgl Pengajuan">
                                <div class="lm-submitted-date">{{ $row->created_at ? $formatIndonesianShortDate($row->created_at) : '-' }}</div>
                                @if($row->created_at)
                                    <div class="lm-submitted-time">{{ $row->created_at->format('H:i') }}</div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr class="lm-row-empty">
                            <td colspan="5">
                                <p class="lm-empty-title">Belum ada data pengajuan</p>
                                <p class="lm-empty-desc">Coba ubah kata kunci pencarian atau filter yang dipilih.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Pagination --}}
    <div data-leave-pagination>
        @if($items->hasPages())
            <div class="lm-pagination">
                <x-pagination :items="$items" />
            </div>
        @endif
    </div>

    {{-- Instant Detail Modal --}}
    <div class="lm-modal" id="leaveDetailModal" hidden>
        <div class="lm-modal__backdrop" data-leave-modal-close></div>
        <section class="lm-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="lm-modal-employee">
            <div class="lm-modal__header">
                <div class="lm-modal__title-wrap">
                    <p class="lm-modal__eyebrow">Detail Pengajuan</p>
                    <h2 id="lm-modal-employee"></h2>
                    <p id="lm-modal-meta" class="lm-modal__meta" hidden></p>
                </div>
                <button type="button" class="lm-modal__close" data-leave-modal-close aria-label="Tutup detail pengajuan">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-width="2" d="m6 6 12 12M18 6 6 18"/>
                    </svg>
                </button>
            </div>

            <div class="lm-modal__body">
                <div class="lm-modal__badges">
                    <span id="lm-modal-type" class="lm-type"></span>
                    <span id="lm-modal-status" class="lm-badge"></span>
                </div>

                <div class="lm-modal__grid">
                    <div class="lm-modal__field">
                        <span class="lm-modal__label">Periode Izin</span>
                        <strong id="lm-modal-period" class="lm-modal__value"></strong>
                        <span id="lm-modal-time" class="lm-modal__sub" hidden></span>
                    </div>

                    <div class="lm-modal__field">
                        <span class="lm-modal__label">Tanggal Pengajuan</span>
                        <strong id="lm-modal-submitted" class="lm-modal__value"></strong>
                    </div>

                    <div class="lm-modal__field" id="lm-modal-approver-wrap" hidden>
                        <span id="lm-modal-approver-label" class="lm-modal__label"></span>
                        <strong id="lm-modal-approver" class="lm-modal__value"></strong>
                    </div>

                    <div class="lm-modal__field" id="lm-modal-substitute-wrap" hidden>
                        <span class="lm-modal__label">PIC Pengganti</span>
                        <strong id="lm-modal-substitute" class="lm-modal__value"></strong>
                    </div>

                    <div class="lm-modal__field lm-modal__field--full" id="lm-modal-deductions-wrap" hidden>
                        <span class="lm-modal__label">Perlakuan Potongan</span>
                        <div id="lm-modal-deductions" class="lm-modal__deductions"></div>
                    </div>
                </div>

                <div class="lm-modal__section" id="lm-modal-reason-wrap" hidden>
                    <span class="lm-modal__label">Alasan / Keterangan</span>
                    <p id="lm-modal-reason" class="lm-modal__text"></p>
                </div>

                <div class="lm-modal__section" id="lm-modal-notes-wrap" hidden>
                    <span class="lm-modal__label">Catatan Sistem</span>
                    <p id="lm-modal-notes" class="lm-modal__text"></p>
                </div>

                <div class="lm-modal__section" id="lm-modal-notes-hrd-wrap" hidden>
                    <span class="lm-modal__label">Catatan HRD</span>
                    <p id="lm-modal-notes-hrd" class="lm-modal__text"></p>
                </div>

                <div class="lm-modal__section" id="lm-modal-evidence-wrap" hidden>
                    <span class="lm-modal__label">Bukti Pendukung</span>
                    <div id="lm-modal-evidence" class="lm-modal__evidence"></div>
                </div>
            </div>

            <div class="lm-modal__footer">
                <button type="button" class="lm-btn-secondary" data-leave-modal-close>Tutup</button>
                <a href="#" id="lm-modal-full-link" class="lm-btn-primary" target="_blank" rel="noopener noreferrer">Detail</a>
            </div>
        </section>
    </div>

    @include('hr._master_ajax')
    <script src="{{ asset('vendor/flatpickr/4.6.13/flatpickr.min.js') }}"></script>
    <script>
        MasterAjax.init({
            form: '#filterForm',
            search: '[data-leave-live-search]',
            regions: ['[data-leave-results]', '[data-leave-stats]', '[data-leave-pagination]'],
            links: '[data-leave-pagination] a[href]',
            reset: '#leave-reset',
            sync: ['#leave-reset', '#leave-filter-badge', '[data-leave-export-all]'],
            onUpdate() {
                const panel = document.getElementById('filterPanel');
                const btn = document.querySelector('.lm-btn-toggle-filter');
                const isOpen = panel.style.display !== 'none';
                btn?.classList.toggle('active', isOpen || !document.getElementById('leave-filter-badge').hidden);
                btn?.setAttribute('aria-expanded', String(isOpen));
            },
        });

        document.addEventListener('DOMContentLoaded', function() {
            flatpickr("#submitted_range", {
                mode: "range",
                dateFormat: "Y-m-d",
                allowInput: true,
                locale: { rangeSeparator: " sampai " }
            });

            flatpickr("#period_range", {
                mode: "range",
                dateFormat: "Y-m-d",
                allowInput: true,
                locale: { rangeSeparator: " sampai " }
            });
        });

        (function () {
            const modal = document.getElementById('leaveDetailModal');
            if (!modal) return;

            const elEmployee = document.getElementById('lm-modal-employee');
            const elMeta = document.getElementById('lm-modal-meta');
            const elType = document.getElementById('lm-modal-type');
            const elStatus = document.getElementById('lm-modal-status');
            const elPeriod = document.getElementById('lm-modal-period');
            const elTime = document.getElementById('lm-modal-time');
            const elSubmitted = document.getElementById('lm-modal-submitted');
            const elApproverWrap = document.getElementById('lm-modal-approver-wrap');
            const elApproverLabel = document.getElementById('lm-modal-approver-label');
            const elApprover = document.getElementById('lm-modal-approver');
            const elSubstituteWrap = document.getElementById('lm-modal-substitute-wrap');
            const elSubstitute = document.getElementById('lm-modal-substitute');
            const elDeductionsWrap = document.getElementById('lm-modal-deductions-wrap');
            const elDeductions = document.getElementById('lm-modal-deductions');
            const elReasonWrap = document.getElementById('lm-modal-reason-wrap');
            const elReason = document.getElementById('lm-modal-reason');
            const elNotesWrap = document.getElementById('lm-modal-notes-wrap');
            const elNotes = document.getElementById('lm-modal-notes');
            const elNotesHrdWrap = document.getElementById('lm-modal-notes-hrd-wrap');
            const elNotesHrd = document.getElementById('lm-modal-notes-hrd');
            const elEvidenceWrap = document.getElementById('lm-modal-evidence-wrap');
            const elEvidence = document.getElementById('lm-modal-evidence');
            const elFullLink = document.getElementById('lm-modal-full-link');

            let activeTrigger = null;

            function openModal(row) {
                let data;
                try {
                    data = JSON.parse(row.dataset.leaveDetail || '{}');
                } catch (e) {
                    return;
                }

                activeTrigger = row;
                elEmployee.textContent = data.employee || '-';

                if (data.meta) {
                    elMeta.textContent = data.meta;
                    elMeta.hidden = false;
                } else {
                    elMeta.hidden = true;
                }

                elType.className = 'lm-type ' + (data.type_class || 'lm-type--default');
                elType.textContent = data.type_label || '-';

                elStatus.className = 'lm-badge ' + (data.status_class || 'lm-badge--neutral');
                elStatus.textContent = data.status_label || '-';

                elPeriod.textContent = data.period || '-';
                if (data.time) {
                    elTime.textContent = 'Jam: ' + data.time;
                    elTime.hidden = false;
                } else {
                    elTime.hidden = true;
                }

                elSubmitted.textContent = data.submitted || '-';

                if (data.approval) {
                    elApproverLabel.textContent = 'Tahap Approval';
                    elApprover.textContent = data.approval;
                    elApproverWrap.hidden = false;
                } else {
                    elApproverWrap.hidden = true;
                }

                if (data.substitute) {
                    elSubstitute.textContent = data.substitute;
                    elSubstituteWrap.hidden = false;
                } else {
                    elSubstituteWrap.hidden = true;
                }

                elDeductions.replaceChildren();
                if (Array.isArray(data.deductions) && data.deductions.length > 0) {
                    data.deductions.forEach((item) => {
                        const span = document.createElement('span');
                        span.className = 'lm-deduction-note ' + (item.type === 'leave' ? 'lm-deduction-note--leave' : 'lm-deduction-note--meal-allowance');
                        span.textContent = item.text;
                        elDeductions.append(span);
                    });
                    elDeductionsWrap.hidden = false;
                } else {
                    elDeductionsWrap.hidden = true;
                }

                if (data.reason) {
                    elReason.textContent = data.reason;
                    elReasonWrap.hidden = false;
                } else {
                    elReasonWrap.hidden = true;
                }

                if (data.notes) {
                    elNotes.textContent = data.notes;
                    elNotesWrap.hidden = false;
                } else {
                    elNotesWrap.hidden = true;
                }

                if (data.notes_hrd) {
                    elNotesHrd.textContent = data.notes_hrd;
                    elNotesHrdWrap.hidden = false;
                } else {
                    elNotesHrdWrap.hidden = true;
                }

                elEvidence.replaceChildren();
                if (Array.isArray(data.evidence) && data.evidence.length > 0) {
                    data.evidence.forEach((file) => {
                        if (file.is_image) {
                            // Foto: thumbnail yang membuka image viewer layout (zoom/rotasi/tutup sama dengan halaman Detail).
                            const label = file.name || 'Bukti Izin';
                            const button = document.createElement('button');
                            button.type = 'button';
                            button.className = 'lm-evidence-thumb';
                            button.dataset.imageViewerSrc = file.url;
                            button.dataset.imageViewerAlt = label;
                            button.setAttribute('aria-label', 'Lihat foto ' + label);
                            const img = document.createElement('img');
                            img.src = file.url;
                            img.alt = label;
                            button.append(img);
                            elEvidence.append(button);
                            return;
                        }

                        const link = document.createElement('a');
                        link.href = file.url;
                        link.target = '_blank';
                        link.rel = 'noopener noreferrer';
                        link.className = 'lm-evidence-chip';
                        link.textContent = file.name || 'Lihat Lampiran';
                        elEvidence.append(link);
                    });
                    elEvidenceWrap.hidden = false;
                } else {
                    elEvidenceWrap.hidden = true;
                }

                elFullLink.href = data.detail_url || '#';

                modal.hidden = false;
                document.body.style.overflow = 'hidden';
                modal.querySelector('.lm-modal__close')?.focus();
            }

            function closeModal() {
                modal.hidden = true;
                document.body.style.overflow = '';
                activeTrigger?.focus();
            }

            document.addEventListener('click', function (event) {
                const exportMenu = document.querySelector('[data-leave-export-menu]');
                if (exportMenu && exportMenu.open && !exportMenu.contains(event.target)) {
                    exportMenu.removeAttribute('open');
                }

                if (event.target.closest('[data-leave-modal-close]')) {
                    closeModal();
                    return;
                }

                if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
                    return;
                }
                if (event.target.closest('a, button, input, select, summary, details')) {
                    return;
                }
                const row = event.target.closest('tr[data-leave-detail]');
                if (row && window.getSelection()?.toString() === '') {
                    openModal(row);
                }
            });

            document.addEventListener('keydown', function (event) {
                // Saat fullscreen foto terbuka, Escape hanya menutup viewer; modal Detail tetap terbuka.
                if (event.key === 'Escape' && !modal.hidden && document.getElementById('projectImageViewer')?.hidden !== false) {
                    closeModal();
                    return;
                }
                if ((event.key === 'Enter' || event.key === ' ') && document.activeElement?.matches('tr[data-leave-detail]')) {
                    event.preventDefault();
                    openModal(document.activeElement);
                }
            });
        })();

        window.addEventListener("pageshow", function (event) {
            var shouldRefresh = sessionStorage.getItem('hrLeaveForceRefreshOnBack') === '1';
            var historyTraversal = event.persisted ||
                (typeof window.performance != "undefined" && window.performance.navigation.type === 2);

            if (shouldRefresh && historyTraversal) {
                sessionStorage.removeItem('hrLeaveForceRefreshOnBack');
                window.location.reload();
            }
        });

        function toggleFilterPanel() {
            const panel = document.getElementById('filterPanel');
            const btn = document.querySelector('.lm-btn-toggle-filter');
            const badge = document.getElementById('leave-filter-badge');

            if (panel.style.display === 'none') {
                panel.style.display = '';
                btn.classList.add('active');
                btn.setAttribute('aria-expanded', 'true');
            } else {
                panel.style.display = 'none';
                btn.classList.toggle('active', !badge.hidden);
                btn.setAttribute('aria-expanded', 'false');
            }
        }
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
            margin: 0; font-size: 1rem; font-weight: 800; color: var(--text-primary);
            letter-spacing: -0.01em; line-height: 1.25;
        }
        .section-subtitle { margin: 0; font-size: 0.8125rem; color: var(--text-muted); font-weight: 500; line-height: 1.35; }
        .icon-navy { background: rgba(10, 61, 98, 0.08); color: var(--primary-dark); }

        /* ========== ALERTS ========== */
        .lm-alert {
            display: flex; align-items: center; gap: 10px; padding: 10px 14px;
            border-radius: 10px; margin-bottom: 12px; font-size: 13px; font-weight: 500;
        }
        .lm-alert--success { background: rgba(34, 197, 94, 0.08); border: 1px solid rgba(34, 197, 94, 0.25); color: #16a34a; }
        .lm-alert--error   { background: rgba(239, 68, 68, 0.08); border: 1px solid rgba(239, 68, 68, 0.25); color: #dc2626; }

        /* ========== UNIFIED TOOLBAR ========== */
        .lm-toolbar {
            background: var(--white); border: 1px solid var(--border); border-radius: 12px;
            padding: 10px; margin-bottom: 10px; box-sizing: border-box;
        }
        .lm-toolbar-row { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
        .lm-search-input-wrap { position: relative; flex: 1 1 100%; min-width: 0; }
        .lm-search-icon {
            position: absolute; left: 12px; top: 50%; transform: translateY(-50%);
            color: var(--text-light); pointer-events: none;
        }
        .lm-search-input {
            width: 100%; box-sizing: border-box; height: 38px; padding: 0 12px 0 36px;
            border: 1.5px solid var(--border); border-radius: 10px; font-size: 13px;
            color: var(--text-primary); background: var(--white); outline: none; font-family: inherit;
            transition: border-color .15s ease, box-shadow .15s ease;
        }
        .lm-search-input:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(20, 93, 160, 0.1); }
        .lm-search-input::placeholder { color: var(--text-light); }

        .lm-btn-toggle-filter,
        .lm-btn-reset,
        .lm-btn-secondary,
        .lm-btn-primary {
            display: inline-flex; align-items: center; justify-content: center; gap: 6px;
            height: 38px; padding: 0 14px; box-sizing: border-box; border-radius: 10px;
            font-size: 13px; font-weight: 600; white-space: nowrap; text-decoration: none;
            font-family: inherit; cursor: pointer; flex: 1 1 auto; transition: all .15s ease;
        }
        .lm-btn-toggle-filter,
        .lm-btn-reset,
        .lm-btn-secondary {
            background: var(--white); color: var(--text-muted); border: 1.5px solid var(--border);
        }
        .lm-btn-toggle-filter:hover,
        .lm-btn-secondary:hover { border-color: var(--primary); color: var(--primary); }
        .lm-btn-toggle-filter.active { background: var(--primary); border-color: var(--primary); color: #fff; }
        .lm-btn-toggle-filter.active svg { stroke: #fff; }
        .lm-filter-badge {
            background: var(--error); color: #fff; font-size: 10px; font-weight: 700;
            padding: 1px 6px; border-radius: 10px; min-width: 18px; text-align: center;
        }
        .lm-btn-toggle-filter.active .lm-filter-badge { background: rgba(255,255,255,0.3); }
        .lm-btn-reset:hover { background: var(--danger-light); border-color: #fecaca; color: var(--error); }
        .lm-btn-primary {
            background: linear-gradient(135deg, var(--primary-dark), var(--primary)); color: #fff; border: none;
            box-shadow: 0 2px 8px rgba(10, 61, 98, 0.2);
        }
        .lm-btn-primary:hover { box-shadow: 0 4px 14px rgba(10, 61, 98, 0.3); }

        /* Export Dropdown */
        .lm-export-menu { position: relative; flex: 1 1 auto; }
        .lm-export-menu > summary { list-style: none; width: 100%; }
        .lm-export-menu > summary::-webkit-details-marker { display: none; }
        .lm-export-chevron { transition: transform .15s ease; }
        .lm-export-menu[open] .lm-export-chevron { transform: rotate(180deg); }
        .lm-export-dropdown {
            position: absolute; z-index: 30; top: calc(100% + 6px); right: 0; min-width: 224px;
            padding: 6px; background: var(--white); border: 1px solid var(--border); border-radius: 10px;
            box-shadow: 0 14px 30px rgba(15, 23, 42, 0.14);
        }
        .lm-export-dropdown a {
            display: flex; flex-direction: column; gap: 2px; padding: 8px 10px;
            color: var(--text-primary); text-decoration: none; border-radius: 8px;
        }
        .lm-export-dropdown a:hover { color: var(--primary); background: rgba(20, 93, 160, 0.06); }
        .lm-export-dropdown span { font-size: 13px; font-weight: 600; }
        .lm-export-dropdown small { color: var(--text-muted); font-size: 11px; }

        /* ========== FILTER PANEL ========== */
        .lm-filter-panel {
            margin-top: 10px; padding-top: 10px; border-top: 1px solid var(--border-light);
        }
        .lm-filter-grid { display: grid; grid-template-columns: 1fr; gap: 10px; }
        .lm-filter-group { display: flex; flex-direction: column; gap: 4px; min-width: 0; }
        .lm-filter-label {
            font-size: 11px; font-weight: 600; color: var(--text-muted);
            text-transform: uppercase; letter-spacing: 0.04em;
        }
        .lm-filter-input {
            width: 100%; box-sizing: border-box; height: 36px; padding: 0 10px;
            border: 1.5px solid var(--border); border-radius: 9px; font-size: 13px;
            color: var(--text-primary); background: var(--white); outline: none; font-family: inherit;
            transition: border-color .15s ease, box-shadow .15s ease;
        }
        .lm-filter-input:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(20, 93, 160, 0.1); }
        .lm-filter-actions { display: flex; align-items: flex-end; justify-content: flex-end; }
        .lm-btn-apply {
            display: inline-flex; align-items: center; justify-content: center;
            height: 36px; padding: 0 18px; width: 100%; box-sizing: border-box;
            background: var(--primary); color: #fff; border: none; border-radius: 9px;
            font-size: 13px; font-weight: 600; cursor: pointer; font-family: inherit;
            transition: background .15s ease;
        }
        .lm-btn-apply:hover { background: var(--primary-dark); }

        /* ========== RESULTS BAR ========== */
        .lm-results-bar { margin: 4px 2px 8px; font-size: 12px; color: var(--text-muted); }
        .lm-results-bar strong { color: var(--text-secondary); font-weight: 700; }

        /* ========== TABLE (mobile-first: kartu ringkas) ========== */
        .lm-table-card { background: transparent; }
        .lm-table { width: 100%; border-collapse: collapse; }
        .lm-table thead { display: none; }
        .lm-table tbody { display: flex; flex-direction: column; gap: 8px; }
        .lm-row {
            display: grid; grid-template-columns: 1fr 1fr; gap: 8px 12px;
            background: var(--white); border: 1px solid var(--border); border-radius: 12px;
            padding: 12px; box-sizing: border-box; cursor: pointer;
            transition: border-color .15s ease, background .15s ease;
        }
        .lm-row:hover { border-color: rgba(20, 93, 160, 0.35); }
        .lm-row:focus-visible { outline: 2px solid var(--primary); outline-offset: 2px; }
        .lm-td { display: block; min-width: 0; }
        .lm-td[data-label]::before {
            content: attr(data-label); display: block; font-size: 10px; font-weight: 600;
            text-transform: uppercase; letter-spacing: .04em; color: var(--text-light); margin-bottom: 2px;
        }
        .lm-td--employee { grid-column: 1 / -1; }

        .lm-employee-name {
            display: inline-block; font-size: 14px; font-weight: 700; color: var(--text-primary);
            line-height: 1.3;
        }
        .lm-row:hover .lm-employee-name { color: var(--primary); }
        .lm-employee-meta {
            display: flex; flex-wrap: wrap; align-items: center; gap: 4px;
            margin-top: 2px; font-size: 11.5px; color: var(--text-muted); line-height: 1.35;
        }
        .lm-meta-sep { color: var(--text-light); }
        .lm-employee-pt { color: var(--text-secondary); font-weight: 500; }

        .lm-date-cell { line-height: 1.35; font-variant-numeric: tabular-nums; }
        .lm-date-main { display: block; font-size: 13px; font-weight: 600; color: var(--text-primary); white-space: nowrap; }
        .lm-date-range { display: block; font-size: 11.5px; color: var(--text-muted); margin-top: 1px; white-space: nowrap; }
        .lm-date-time { display: block; font-size: 11.5px; color: var(--primary); font-weight: 600; margin-top: 1px; }

        .lm-type-cell { display: flex; flex-direction: column; align-items: flex-start; gap: 3px; }
        .lm-type {
            display: inline-flex; align-items: center; padding: 3px 9px; border-radius: 6px;
            font-size: 12px; font-weight: 600; line-height: 1.3; white-space: nowrap;
        }
        .lm-type--default { background: var(--gray-100); color: var(--text-secondary); }
        .lm-type--cuti    { background: rgba(59, 130, 246, 0.1); color: #1d4ed8; }
        .lm-type--sakit   { background: rgba(245, 158, 11, 0.12); color: #b45309; }
        .lm-type--izin    { background: rgba(20, 93, 160, 0.08); color: var(--primary); }
        .lm-type--dinas   { background: rgba(147, 51, 234, 0.1); color: #7c3aed; }

        .lm-deduction-note { font-size: 11px; font-weight: 600; line-height: 1.25; overflow-wrap: anywhere; }
        .lm-deduction-note--leave { color: var(--error); }
        .lm-deduction-note--meal-allowance { color: #ea580c; }

        .lm-badge {
            display: inline-flex; align-items: center; padding: 3px 9px; border-radius: 9999px;
            font-size: 10.5px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.03em;
            white-space: nowrap; line-height: 1.3;
        }
        .lm-badge--success { background: rgba(34, 197, 94, 0.12); color: #15803d; }
        .lm-badge--error   { background: rgba(239, 68, 68, 0.12); color: #b91c1c; }
        .lm-badge--warning { background: rgba(245, 158, 11, 0.14); color: #a16207; }
        .lm-badge--teal    { background: rgba(20, 184, 166, 0.12); color: #0f766e; }
        .lm-badge--neutral { background: var(--gray-100); color: var(--text-muted); }

        .lm-approver-hint { font-size: 11px; color: var(--text-muted); margin-top: 3px; line-height: 1.3; overflow-wrap: anywhere; }
        .lm-approver-hint strong { color: var(--text-secondary); font-weight: 600; }

        .lm-submitted-date { font-size: 12.5px; color: var(--text-secondary); font-variant-numeric: tabular-nums; white-space: nowrap; }
        .lm-submitted-time { font-size: 11.5px; color: var(--text-muted); font-variant-numeric: tabular-nums; margin-top: 1px; }

        .lm-row-empty {
            display: block; background: var(--white); border: 1px solid var(--border); border-radius: 12px;
        }
        .lm-row-empty td { display: block; text-align: center; padding: 36px 20px; }
        .lm-empty-title { font-size: 14px; font-weight: 600; color: var(--text-secondary); margin: 0 0 4px; }
        .lm-empty-desc { font-size: 12.5px; color: var(--text-muted); margin: 0; }

        .lm-pagination { margin-top: 16px; }

        /* ========== INSTANT DETAIL MODAL ========== */
        .lm-modal {
            position: fixed; z-index: 1100; inset: 0; display: grid; place-items: center; padding: 16px;
        }
        .lm-modal[hidden] { display: none; }
        .lm-modal__backdrop {
            position: absolute; inset: 0; background: rgba(15, 23, 42, 0.52); backdrop-filter: blur(2px);
        }
        .lm-modal__dialog {
            position: relative; width: min(100%, 560px); max-height: min(86vh, 680px);
            display: flex; flex-direction: column; overflow: hidden;
            border-radius: 16px; background: var(--white);
            box-shadow: 0 24px 60px rgba(15, 23, 42, 0.26);
        }
        .lm-modal__header {
            display: flex; align-items: flex-start; justify-content: space-between; gap: 12px;
            padding: 16px 20px; border-bottom: 1px solid var(--border-light);
        }
        .lm-modal__title-wrap { min-width: 0; }
        .lm-modal__eyebrow {
            margin: 0 0 2px; color: var(--text-muted); font-size: 11px; font-weight: 700;
            letter-spacing: .05em; text-transform: uppercase;
        }
        .lm-modal__header h2 {
            margin: 0; color: var(--text-primary); font-size: 17px; font-weight: 800; line-height: 1.3;
        }
        .lm-modal__meta {
            margin: 3px 0 0; color: var(--text-muted); font-size: 12px; line-height: 1.35;
        }
        .lm-modal__close {
            display: flex; align-items: center; justify-content: center; width: 34px; height: 34px;
            flex: 0 0 auto; padding: 0; border: 1px solid var(--border); border-radius: 8px;
            background: var(--white); color: var(--text-muted); cursor: pointer; transition: all .15s ease;
        }
        .lm-modal__close:hover { color: var(--error); border-color: #fecaca; background: var(--danger-light); }

        .lm-modal__body {
            overflow-y: auto; padding: 16px 20px; display: flex; flex-direction: column; gap: 14px;
        }
        .lm-modal__badges { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
        .lm-modal__grid {
            display: grid; grid-template-columns: 1fr; gap: 10px;
            padding: 12px; border-radius: 10px; background: var(--gray-50); border: 1px solid var(--border-light);
        }
        .lm-modal__field { display: flex; flex-direction: column; gap: 2px; min-width: 0; }
        .lm-modal__field[hidden] { display: none; }
        .lm-modal__label {
            font-size: 10.5px; font-weight: 700; text-transform: uppercase; letter-spacing: .04em;
            color: var(--text-muted);
        }
        .lm-modal__value {
            font-size: 13px; font-weight: 600; color: var(--text-primary); line-height: 1.4;
            font-variant-numeric: tabular-nums;
        }
        .lm-modal__sub { font-size: 12px; font-weight: 600; color: var(--primary); }
        .lm-modal__deductions { display: flex; flex-direction: column; gap: 3px; margin-top: 2px; }
        .lm-modal__section { display: flex; flex-direction: column; gap: 4px; }
        .lm-modal__section[hidden] { display: none; }
        .lm-modal__text {
            margin: 0; padding: 10px 12px; border-radius: 8px; background: var(--gray-50);
            border: 1px solid var(--border-light); color: var(--text-secondary);
            font-size: 13px; line-height: 1.5; white-space: pre-wrap; overflow-wrap: anywhere;
        }
        .lm-modal__evidence { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 2px; }
        .lm-evidence-chip {
            display: inline-flex; align-items: center; gap: 6px; padding: 6px 10px; border-radius: 8px;
            background: rgba(20, 93, 160, 0.06); border: 1px solid rgba(20, 93, 160, 0.18);
            color: var(--primary); font-size: 12px; font-weight: 600; text-decoration: none;
            max-width: 100%; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;
        }
        .lm-evidence-chip:hover { background: rgba(20, 93, 160, 0.12); }
        .lm-evidence-thumb {
            width: 96px; height: 96px; padding: 0; overflow: hidden; cursor: zoom-in;
            border-radius: 8px; border: 1px solid rgba(20, 93, 160, 0.18); background: rgba(20, 93, 160, 0.06);
        }
        .lm-evidence-thumb:hover, .lm-evidence-thumb:focus-visible { border-color: var(--primary); }
        .lm-evidence-thumb img { display: block; width: 100%; height: 100%; object-fit: cover; }

        .lm-modal__footer {
            display: flex; align-items: center; justify-content: flex-end; gap: 8px;
            padding: 12px 20px; border-top: 1px solid var(--border-light); background: var(--white);
        }
        .lm-modal__footer .lm-btn-secondary,
        .lm-modal__footer .lm-btn-primary { flex: 0 0 auto; height: 36px; }

        /* ========== TABLET (640px+) ========== */
        @media (min-width: 640px) {
            .lm-search-input-wrap { flex: 1 1 240px; }
            .lm-btn-toggle-filter,
            .lm-btn-reset,
            .lm-export-menu,
            .lm-btn-primary { flex: 0 0 auto; }
            .lm-filter-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .lm-btn-apply { width: auto; }
            .lm-row { grid-template-columns: repeat(4, minmax(0, 1fr)); align-items: start; }
            .lm-td--employee { grid-column: 1 / -1; }
            .lm-modal__grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .lm-modal__field--full { grid-column: 1 / -1; }
        }

        /* ========== MEDIUM (768px+) ========== */
        @media (min-width: 768px) {
            .lm-filter-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        }

        /* ========== DESKTOP (1024px+): tabel master padat & jelas ========== */
        @media (min-width: 1024px) {
            .lm-filter-grid { grid-template-columns: repeat(5, minmax(0, 1fr)) auto; align-items: end; }

            .lm-table-card {
                background: var(--white); border: 1px solid var(--border); border-radius: 12px;
                box-shadow: 0 1px 2px rgba(0,0,0,0.03);
            }
            .lm-table-scroll { overflow-x: auto; border-radius: 12px; }
            .lm-table { display: table; width: 100%; min-width: 820px; }
            .lm-table thead { display: table-header-group; }
            .lm-table tbody { display: table-row-group; }
            .lm-table th {
                padding: 10px 14px; text-align: left; white-space: nowrap;
                font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .04em;
                color: var(--text-muted); background: var(--gray-50); border-bottom: 1px solid var(--border);
            }
            .lm-row {
                display: table-row; background: transparent; border: none; border-radius: 0; padding: 0;
            }
            .lm-row:hover { background: rgba(20, 93, 160, 0.03); }
            .lm-row + .lm-row .lm-td { border-top: 1px solid var(--border-light); }
            .lm-td { display: table-cell; padding: 10px 14px; vertical-align: middle; }
            .lm-td[data-label]::before { display: none; }
            .lm-td--employee { min-width: 240px; max-width: 340px; }
            .lm-td--period { white-space: nowrap; }
            .lm-td--submitted { white-space: nowrap; }

            .lm-row-empty { display: table-row; border: none; }
            .lm-row-empty td { display: table-cell; }
        }
    </style>
    @endpush

</x-app>
