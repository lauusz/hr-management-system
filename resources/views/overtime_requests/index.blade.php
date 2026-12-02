<x-app title="Riwayat Lembur Saya">
    <x-slot name="header">
        <div class="section-header-inline">
            <div class="section-icon icon-navy">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <div>
                <h1 class="section-title">Riwayat Lembur</h1>
                <p class="section-subtitle">Pantau rekap dan status pengajuan lembur Anda</p>
            </div>
        </div>
    </x-slot>

    @php
        // Format sama dengan Master Lembur: jam + menit tanpa pembulatan, 0 jam bila kosong.
        $formatRecap = fn (int $m) => intdiv($m, 60) > 0
            ? intdiv($m, 60).' jam'.($m % 60 ? ' '.($m % 60).' menit' : '')
            : ($m ? $m.' menit' : '0 jam');
        $isManual = $filter['mode'] === 'manual';
    @endphp

    <div class="ot-page">
        @if (session('success'))
            <div class="ot-alert ot-alert--success" role="status">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if (session('error'))
            <div class="ot-alert ot-alert--error" role="alert">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                </svg>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        {{-- Top Action Bar --}}
        <div class="ot-top-bar">
            <div class="ot-period-pill">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
                @if($filter['error'] === null)
                    <span>{{ $filter['start']->translatedFormat('d M Y') }} – {{ $filter['end']->translatedFormat('d M Y') }} <span class="ot-tz">(WIB)</span></span>
                @else
                    <span>Filter tanggal belum valid</span>
                @endif
            </div>

            <a href="{{ route('overtime-requests.create') }}" class="ot-btn-primary">
                <svg width="17" height="17" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 4v16m8-8H4"/>
                </svg>
                <span>Ajukan Lembur</span>
            </a>
        </div>

        {{-- Filter Periode / Rentang Tanggal --}}
        {{-- Form GET tanpa parameter page: mengganti filter selalu kembali ke halaman 1. --}}
        <form method="GET" action="{{ route('overtime-requests.index') }}" class="ot-filter-card" id="otFilter">
            <input type="hidden" name="date_mode" id="ot_date_mode" value="{{ $isManual ? 'manual' : 'period' }}">

            <div class="ot-mode-switch" role="group" aria-label="Mode filter tanggal">
                <button type="button"
                    class="ot-mode-btn {{ ! $isManual ? 'is-active' : '' }}"
                    data-ot-switch="period"
                    aria-pressed="{{ ! $isManual ? 'true' : 'false' }}">
                    Periode (26–25)
                </button>
                <button type="button"
                    class="ot-mode-btn {{ $isManual ? 'is-active' : '' }}"
                    data-ot-switch="manual"
                    aria-pressed="{{ $isManual ? 'true' : 'false' }}">
                    Rentang Tanggal
                </button>
            </div>

            <div class="ot-filter-fields" data-ot-mode="period" @if($isManual) hidden @endif>
                <div class="ot-field">
                    <label for="ot_period_month">Bulan</label>
                    <select name="period_month" id="ot_period_month" class="ot-input" @disabled($isManual)>
                        @foreach($monthOptions as $value => $label)
                            <option value="{{ $value }}" @selected($value === (int) $filter['month'])>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="ot-field">
                    <label for="ot_period_year">Tahun</label>
                    <select name="period_year" id="ot_period_year" class="ot-input" @disabled($isManual)>
                        @foreach($yearOptions as $year)
                            <option value="{{ $year }}" @selected($year === (int) $filter['year'])>{{ $year }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="ot-filter-fields" data-ot-mode="manual" @unless($isManual) hidden @endunless>
                <div class="ot-field">
                    <label for="ot_start_date">Dari Tanggal</label>
                    <input type="date" name="start_date" id="ot_start_date" value="{{ $startDate }}" class="ot-input" @disabled(! $isManual)>
                </div>
                <div class="ot-field">
                    <label for="ot_end_date">Sampai Tanggal</label>
                    <input type="date" name="end_date" id="ot_end_date" value="{{ $endDate }}" class="ot-input" @disabled(! $isManual)>
                </div>
            </div>

            <button type="submit" class="ot-btn-filter">Terapkan</button>
        </form>

        {{-- Ringkasan Lembur Disetujui --}}
        @if($filter['error'] !== null)
            <div class="ot-alert ot-alert--error" role="alert">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>{{ $filter['error'] }}</span>
            </div>
        @else
            <section class="ot-summary" aria-label="Ringkasan Lembur Disetujui">
                <div class="ot-summary-head">
                    <span class="ot-summary-title">Ringkasan Lembur Disetujui</span>
                    <span class="ot-summary-sub">{{ $filter['start']->translatedFormat('d M Y') }} – {{ $filter['end']->translatedFormat('d M Y') }}</span>
                </div>
                <div class="ot-summary-grid">
                    <div class="ot-summary-item ot-summary-item--total">
                        <span class="ot-summary-label">Total Disetujui</span>
                        <strong class="ot-summary-value ot-summary-value--total">{{ $formatRecap($approvedSummary['total']) }}</strong>
                    </div>
                    <div class="ot-summary-item">
                        <span class="ot-summary-label">Senin – Sabtu</span>
                        <strong class="ot-summary-value">{{ $formatRecap($approvedSummary['weekdays']) }}</strong>
                    </div>
                    <div class="ot-summary-item">
                        <span class="ot-summary-label">Minggu</span>
                        <strong class="ot-summary-value">{{ $formatRecap($approvedSummary['sunday']) }}</strong>
                    </div>
                </div>
            </section>
        @endif

        {{-- Daftar Pengajuan --}}
        <section class="ot-section" aria-label="Daftar Pengajuan Lembur">
            <div class="ot-section-head">
                <h2 class="ot-section-heading">Daftar Pengajuan</h2>
                <span class="ot-count-pill">{{ $overtimes->total() }} data</span>
            </div>

            @if($overtimes->isEmpty())
                <div class="ot-empty">
                    <div class="ot-empty-icon" aria-hidden="true">
                        <svg width="28" height="28" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <h3 class="ot-empty-title">Belum ada pengajuan lembur</h3>
                    <p class="ot-empty-desc">Tidak ada pengajuan pada periode ini. Tekan tombol "Ajukan Lembur" untuk membuat pengajuan baru.</p>
                </div>
            @else
                <div class="ot-list">
                    @foreach($overtimes as $overtime)
                        @php
                            $st = $overtime->status;
                            $badgeClass = 'ot-status--gray';
                            if (in_array($st, [\App\Models\OvertimeRequest::STATUS_APPROVED_SUPERVISOR, \App\Models\OvertimeRequest::STATUS_APPROVED_HRD])) {
                                $badgeClass = 'ot-status--success';
                            } elseif ($st === \App\Models\OvertimeRequest::STATUS_REJECTED) {
                                $badgeClass = 'ot-status--error';
                            } elseif ($st === \App\Models\OvertimeRequest::STATUS_PENDING_SUPERVISOR) {
                                $badgeClass = 'ot-status--warning';
                            }
                        @endphp

                        <a href="{{ route('overtime-requests.show', $overtime) }}"
                           class="ot-row"
                           aria-label="Lihat detail lembur {{ $overtime->overtime_date->translatedFormat('j F Y') }}">
                            <div class="ot-date-chip" aria-hidden="true">
                                <span class="ot-date-day">{{ $overtime->overtime_date->format('d') }}</span>
                                <span class="ot-date-month">{{ $overtime->overtime_date->translatedFormat('M') }}</span>
                            </div>

                            <div class="ot-row-body">
                                <div class="ot-row-top">
                                    <div class="ot-row-date">
                                        {{ $overtime->overtime_date->translatedFormat('l, j F Y') }}
                                    </div>
                                    <span class="ot-status {{ $badgeClass }}">
                                        <span class="ot-status-dot" aria-hidden="true"></span>
                                        {{ $overtime->status_label }}
                                    </span>
                                </div>

                                <div class="ot-time-strip">
                                    <span class="ot-time-range">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                        {{ $overtime->start_time->format('H:i') }} – {{ $overtime->end_time->format('H:i') }} {{ $overtime->zone_label }}
                                    </span>
                                    <span class="ot-duration-chip">{{ $overtime->duration_human }}</span>
                                    @if((int) ($overtime->break_minutes ?? 0) > 0)
                                        <span class="ot-break-tag">Istirahat {{ $overtime->break_human }}</span>
                                    @endif
                                </div>

                                @if($overtime->description)
                                    <p class="ot-row-note">{{ Str::limit($overtime->description, 120) }}</p>
                                @endif

                                <div class="ot-row-meta">
                                    @include('overtime_requests._approval_status', [
                                        'overtime' => $overtime,
                                        'compact' => true,
                                        'showTitle' => false,
                                        'class' => 'ot-approval-inline',
                                    ])
                                    <span class="ot-submitted">Diajukan {{ $overtime->created_at->diffForHumans() }}</span>
                                </div>
                            </div>

                            <div class="ot-row-chevron" aria-hidden="true">
                                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                </svg>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        </section>

        @if($overtimes->hasPages())
            <div class="ot-pagination">
                <x-pagination :items="$overtimes" />
            </div>
        @endif
    </div>

    <script>
        (() => {
            const form = document.getElementById('otFilter');
            const modeInput = document.getElementById('ot_date_mode');
            if (!form || !modeInput) return;

            const buttons = form.querySelectorAll('[data-ot-switch]');
            const groups = form.querySelectorAll('[data-ot-mode]');

            const syncMode = (mode) => {
                modeInput.value = mode;
                buttons.forEach((btn) => {
                    const active = btn.dataset.otSwitch === mode;
                    btn.classList.toggle('is-active', active);
                    btn.setAttribute('aria-pressed', active ? 'true' : 'false');
                });
                groups.forEach((group) => {
                    const active = group.dataset.otMode === mode;
                    group.hidden = !active;
                    group.querySelectorAll('select, input').forEach((el) => {
                        el.disabled = !active;
                    });
                });
            };

            buttons.forEach((btn) => {
                btn.addEventListener('click', () => syncMode(btn.dataset.otSwitch));
            });
        })();
    </script>

    <style>
        /* Header slot */
        .section-header-inline {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .section-icon {
            width: 34px;
            height: 34px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .icon-navy {
            background: rgba(10, 61, 98, 0.08);
            color: var(--primary-dark);
        }
        .section-title {
            margin: 0;
            font-size: 1rem;
            font-weight: 700;
            color: var(--text-primary);
            letter-spacing: -0.01em;
            line-height: 1.25;
        }
        .section-subtitle {
            margin: 2px 0 0;
            font-size: 0.8125rem;
            color: var(--text-muted);
            font-weight: 500;
            line-height: 1.3;
        }

        /* Page layout */
        .ot-page {
            display: flex;
            flex-direction: column;
            gap: 16px;
            max-width: 980px;
        }

        /* Alerts */
        .ot-alert {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            padding: 12px 14px;
            border-radius: 12px;
            font-size: 0.8125rem;
            font-weight: 500;
            line-height: 1.45;
        }
        .ot-alert svg {
            flex-shrink: 0;
            margin-top: 1px;
        }
        .ot-alert--success {
            background: rgba(34, 197, 94, 0.08);
            border: 1px solid rgba(34, 197, 94, 0.25);
            color: #15803d;
        }
        .ot-alert--error {
            background: rgba(239, 68, 68, 0.08);
            border: 1px solid rgba(239, 68, 68, 0.25);
            color: #b91c1c;
        }

        /* Top Action Bar */
        .ot-top-bar {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .ot-period-pill {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            font-size: 0.8125rem;
            font-weight: 600;
            color: var(--primary-dark);
            background: rgba(10, 61, 98, 0.06);
            padding: 7px 12px;
            border-radius: 9999px;
            width: fit-content;
            max-width: 100%;
        }
        .ot-period-pill svg {
            flex-shrink: 0;
            color: var(--primary);
        }
        .ot-tz {
            color: var(--text-muted);
            font-weight: 500;
        }
        .ot-btn-primary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 44px;
            padding: 10px 18px;
            background: linear-gradient(135deg, var(--primary-dark), var(--primary));
            color: #fff;
            border-radius: 12px;
            font-size: 0.875rem;
            font-weight: 600;
            text-decoration: none;
            white-space: nowrap;
            box-shadow: 0 4px 12px rgba(10, 61, 98, 0.2);
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }
        .ot-btn-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(10, 61, 98, 0.28);
        }

        /* Filter Card */
        .ot-filter-card {
            display: flex;
            flex-direction: column;
            gap: 12px;
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 14px;
        }
        .ot-mode-switch {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 4px;
            background: var(--gray-50);
            padding: 4px;
            border-radius: 10px;
            border: 1px solid var(--border-light);
        }
        .ot-mode-btn {
            border: 0;
            background: transparent;
            color: var(--text-muted);
            font-family: inherit;
            font-size: 0.8125rem;
            font-weight: 600;
            padding: 8px 10px;
            border-radius: 8px;
            cursor: pointer;
            transition: background 0.15s ease, color 0.15s ease, box-shadow 0.15s ease;
            white-space: nowrap;
        }
        .ot-mode-btn.is-active {
            background: var(--white);
            color: var(--primary-dark);
            box-shadow: 0 1px 3px rgba(10, 61, 98, 0.1);
        }
        .ot-filter-fields {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
        }
        .ot-filter-fields[hidden] {
            display: none;
        }
        .ot-field {
            display: flex;
            flex-direction: column;
            gap: 4px;
            min-width: 0;
        }
        .ot-field label {
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--text-muted);
        }
        .ot-input {
            width: 100%;
            min-height: 40px;
            padding: 8px 10px;
            border: 1px solid var(--border);
            border-radius: 10px;
            background: var(--white);
            color: var(--text-primary);
            font-family: inherit;
            font-size: 0.875rem;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        .ot-input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(20, 93, 160, 0.12);
        }
        .ot-btn-filter {
            min-height: 40px;
            padding: 9px 18px;
            border: 0;
            border-radius: 10px;
            background: var(--primary);
            color: #fff;
            font-family: inherit;
            font-size: 0.875rem;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.15s ease;
            white-space: nowrap;
        }
        .ot-btn-filter:hover {
            background: var(--primary-dark);
        }

        /* Summary Card */
        .ot-summary {
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: 14px;
            overflow: hidden;
        }
        .ot-summary-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            flex-wrap: wrap;
            padding: 11px 16px;
            background: var(--gray-100);
            border-bottom: 1px solid var(--border-light);
        }
        .ot-summary-title {
            font-size: 0.8125rem;
            font-weight: 700;
            color: var(--primary-dark);
        }
        .ot-summary-sub {
            font-size: 0.75rem;
            font-weight: 500;
            color: var(--text-muted);
        }
        .ot-summary-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
        }
        .ot-summary-item {
            display: flex;
            flex-direction: column;
            gap: 4px;
            padding: 14px 16px;
            border-top: 1px solid var(--border-light);
        }
        .ot-summary-item:nth-child(2) {
            border-right: 1px solid var(--border-light);
        }
        .ot-summary-item--total {
            grid-column: 1 / -1;
            flex-direction: row;
            align-items: center;
            justify-content: space-between;
            border-top: 0;
            background: rgba(34, 197, 94, 0.05);
            padding: 14px 16px;
        }
        .ot-summary-label {
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--text-muted);
        }
        .ot-summary-value {
            font-size: 1.0625rem;
            font-weight: 700;
            color: var(--text-primary);
            line-height: 1.25;
        }
        .ot-summary-value--total {
            font-size: 1.25rem;
            color: #15803d;
        }

        /* List Section */
        .ot-section {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .ot-section-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 0 2px;
        }
        .ot-section-heading {
            margin: 0;
            font-size: 0.9375rem;
            font-weight: 700;
            color: var(--text-primary);
        }
        .ot-count-pill {
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--text-muted);
            background: var(--white);
            border: 1px solid var(--border);
            padding: 3px 10px;
            border-radius: 9999px;
        }

        /* List Items (Mobile-first cards) */
        .ot-list {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .ot-row {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 14px;
            text-decoration: none;
            color: inherit;
            transition: border-color 0.15s ease, background 0.15s ease, box-shadow 0.15s ease;
        }
        .ot-row:hover {
            border-color: rgba(20, 93, 160, 0.35);
            box-shadow: 0 4px 12px rgba(10, 61, 98, 0.06);
        }
        .ot-row:focus-visible {
            outline: 3px solid rgba(20, 93, 160, 0.3);
            outline-offset: 2px;
        }

        .ot-date-chip {
            width: 46px;
            min-height: 48px;
            border-radius: 10px;
            background: rgba(10, 61, 98, 0.06);
            color: var(--primary-dark);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            padding: 4px;
        }
        .ot-date-day {
            font-size: 1rem;
            font-weight: 700;
            line-height: 1.1;
        }
        .ot-date-month {
            font-size: 0.6875rem;
            font-weight: 600;
            text-transform: uppercase;
            color: var(--primary);
            margin-top: 1px;
        }

        .ot-row-body {
            flex: 1;
            min-width: 0;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        .ot-row-top {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 8px;
            flex-wrap: wrap;
        }
        .ot-row-date {
            font-size: 0.875rem;
            font-weight: 700;
            color: var(--text-primary);
            line-height: 1.35;
        }

        /* Status pill */
        .ot-status {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            border-radius: 9999px;
            font-size: 0.6875rem;
            font-weight: 700;
            line-height: 1.2;
            white-space: nowrap;
            flex-shrink: 0;
        }
        .ot-status-dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: currentColor;
            flex-shrink: 0;
        }
        .ot-status--success {
            background: rgba(34, 197, 94, 0.12);
            color: #15803d;
        }
        .ot-status--warning {
            background: rgba(245, 158, 11, 0.14);
            color: #a16207;
        }
        .ot-status--error {
            background: rgba(239, 68, 68, 0.12);
            color: #b91c1c;
        }
        .ot-status--gray {
            background: var(--gray-50);
            color: var(--text-secondary);
        }

        /* Time & Duration Strip */
        .ot-time-strip {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 6px 10px;
            background: var(--gray-100);
            padding: 7px 10px;
            border-radius: 9px;
            font-size: 0.8125rem;
        }
        .ot-time-range {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-weight: 600;
            color: var(--text-secondary);
        }
        .ot-time-range svg {
            color: var(--primary);
            flex-shrink: 0;
        }
        .ot-duration-chip {
            font-size: 0.75rem;
            font-weight: 700;
            color: var(--primary-dark);
            background: rgba(10, 61, 98, 0.08);
            padding: 2px 8px;
            border-radius: 6px;
        }
        .ot-break-tag {
            font-size: 0.75rem;
            color: var(--text-muted);
        }

        .ot-row-note {
            margin: 0;
            font-size: 0.8125rem;
            color: var(--text-secondary);
            line-height: 1.45;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .ot-row-meta {
            display: flex;
            flex-direction: column;
            gap: 4px;
            padding-top: 8px;
            border-top: 1px solid var(--border-light);
        }
        .ot-approval-inline {
            margin: 0 !important;
            font-size: 0.75rem !important;
            line-height: 1.4 !important;
            color: var(--text-muted);
            display: flex;
            flex-wrap: wrap;
            gap: 2px 14px;
        }
        .ot-submitted {
            font-size: 0.75rem;
            color: var(--text-light);
        }

        .ot-row-chevron {
            display: none;
            color: var(--text-light);
            align-self: center;
            flex-shrink: 0;
            transition: transform 0.15s ease, color 0.15s ease;
        }
        .ot-row:hover .ot-row-chevron {
            color: var(--primary);
            transform: translateX(2px);
        }

        /* Empty state */
        .ot-empty {
            text-align: center;
            padding: 44px 20px;
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: 14px;
        }
        .ot-empty-icon {
            width: 56px;
            height: 56px;
            margin: 0 auto 14px;
            border-radius: 50%;
            background: rgba(10, 61, 98, 0.06);
            color: var(--primary);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .ot-empty-title {
            margin: 0 0 6px;
            font-size: 0.9375rem;
            font-weight: 700;
            color: var(--text-primary);
        }
        .ot-empty-desc {
            margin: 0 auto;
            max-width: 320px;
            font-size: 0.8125rem;
            color: var(--text-muted);
            line-height: 1.5;
        }

        .ot-pagination {
            margin-top: 4px;
        }

        /* Tablet & Desktop Refinements */
        @media (min-width: 640px) {
            .ot-top-bar {
                flex-direction: row;
                align-items: center;
                justify-content: space-between;
            }
            .ot-summary-grid {
                grid-template-columns: repeat(3, 1fr);
            }
            .ot-summary-item {
                border-top: 0;
                border-right: 1px solid var(--border-light);
                padding: 16px 20px;
            }
            .ot-summary-item--total {
                grid-column: auto;
                flex-direction: column;
                align-items: flex-start;
                justify-content: flex-start;
                order: 3;
                border-right: 0;
            }
            .ot-summary-item:nth-child(2) {
                order: 1;
            }
            .ot-summary-item:nth-child(3) {
                order: 2;
            }
            .ot-summary-value {
                font-size: 1.25rem;
            }
            .ot-summary-value--total {
                font-size: 1.375rem;
            }
        }

        @media (min-width: 768px) {
            .ot-page {
                gap: 18px;
            }
            .ot-filter-card {
                flex-direction: row;
                align-items: flex-end;
                gap: 12px;
                padding: 14px 16px;
            }
            .ot-mode-switch {
                flex: 0 0 auto;
                align-self: flex-end;
            }
            .ot-filter-fields {
                flex: 1;
            }
            .ot-btn-filter {
                flex-shrink: 0;
                padding: 9px 22px;
            }

            /* Unified sleek list container on desktop */
            .ot-list {
                gap: 0;
                background: var(--white);
                border: 1px solid var(--border);
                border-radius: 14px;
                overflow: hidden;
            }
            .ot-row {
                border: 0;
                border-radius: 0;
                border-bottom: 1px solid var(--border-light);
                padding: 16px 20px;
                gap: 16px;
                align-items: center;
                box-shadow: none;
            }
            .ot-row:last-child {
                border-bottom: 0;
            }
            .ot-row:hover {
                background: var(--gray-100);
                box-shadow: none;
            }
            .ot-date-chip {
                width: 52px;
                min-height: 52px;
            }
            .ot-time-strip {
                background: transparent;
                padding: 0;
            }
            .ot-row-meta {
                flex-direction: row;
                align-items: center;
                justify-content: space-between;
                gap: 12px;
                padding-top: 6px;
            }
            .ot-row-chevron {
                display: flex;
            }
        }
    </style>
</x-app>
