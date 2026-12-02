<x-app title="Detail Jadwal Kerja">
    <x-slot name="header">
        <div class="section-header-inline">
            <div class="section-icon icon-navy" aria-hidden="true">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
            </div>
            <div>
                <h1 class="section-title">Detail Jadwal Kerja</h1>
            </div>
        </div>
    </x-slot>

    @php
        $monthLabel = \Carbon\Carbon::parse($month . '-01')->locale('id')->translatedFormat('F Y');
        $isInactive = $aktif === 'nonaktif';
        $uniqueEmployees = $rows->pluck('user_id')->unique()->count();
        $uniqueDates = $rows->pluck('work_date')->map->toDateString()->unique()->count();
        $scopeQuery = ['month' => $month, 'group_id' => $groupId];
    @endphp

    <div class="ws-page">
        @if(session('success'))
            <div class="ws-alert ws-alert--success alert-success" role="status">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div role="alert" class="ws-alert ws-alert--error">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <circle cx="12" cy="12" r="10" stroke-width="2"/>
                    <line x1="12" y1="8" x2="12" y2="12" stroke-width="2" stroke-linecap="round"/>
                    <line x1="12" y1="16" x2="12.01" y2="16" stroke-width="2" stroke-linecap="round"/>
                </svg>
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        @if(! $lifecycleReady)
            <div role="alert" class="ws-alert ws-alert--error">
                <span>Edit dan Nonaktifkan belum tersedia.</span>
            </div>
        @endif

        {{-- Top Bar --}}
        <div class="ws-top-bar">
            <a class="ws-back-btn" href="{{ route('hr.work-schedules.index', ['month' => $month]) }}" data-ws-back>
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                <span>Kembali</span>
            </a>

            <div class="ws-mode-switch" role="group" aria-label="Filter status jadwal">
                <a class="ws-mode-btn {{ $isInactive ? '' : 'is-current' }}" data-ws-preview-tab href="{{ route('hr.work-schedules.preview', $scopeQuery) }}">Aktif</a>
                <a class="ws-mode-btn {{ $isInactive ? 'is-current' : '' }}" data-ws-preview-tab href="{{ route('hr.work-schedules.preview', $scopeQuery + ['aktif' => 'nonaktif']) }}">Nonaktif</a>
            </div>
        </div>

        {{-- Swappable AJAX Content --}}
        <div id="ws-preview-content" class="ws-preview-content" aria-live="polite" aria-busy="false">
            {{-- Group Header & Stats Card --}}
            <section class="ws-hero-card">
                <div class="ws-hero-top">
                    <div class="ws-hero-info">
                        <div class="ws-hero-title-row">
                            <h2 class="ws-hero-title">{{ $groupName }}</h2>
                            <span class="ws-period-pill">{{ $monthLabel }}</span>
                            @if($isInactive)
                                <span class="ws-status ws-status--gray">
                                    <span class="ws-status-dot" aria-hidden="true"></span>
                                    Nonaktif
                                </span>
                            @endif
                        </div>
                    </div>

                    @if($lifecycleReady && ! $isInactive && $scopeCount > 0)
                        <div class="ws-hero-actions">
                            <a class="ws-btn ws-btn--edit" href="{{ route('hr.work-schedules.edit', $scopeQuery + ['return' => 'preview']) }}">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                </svg>
                                <span>Edit Semua</span>
                            </a>
                            <button type="button" class="ws-btn ws-btn--danger" data-ws-deactivate
                                data-group-id="{{ $groupId }}" data-ids="" data-fingerprint="{{ $scopeFingerprint }}"
                                data-title="{{ $groupName }} · {{ $monthLabel }}"
                                data-employees="{{ $scopeEmployees }}" data-dates="{{ $scopeDates }}" data-records="{{ $scopeCount }}">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>
                                </svg>
                                <span>Nonaktifkan Semua</span>
                            </button>
                        </div>
                    @endif
                </div>

                <div class="ws-stats-strip">
                    <div class="ws-stat">
                        <span class="ws-stat-label">Karyawan</span>
                        <strong class="ws-stat-val">{{ $uniqueEmployees }}</strong>
                    </div>
                    <div class="ws-stat">
                        <span class="ws-stat-label">Hari</span>
                        <strong class="ws-stat-val">{{ $uniqueDates }}</strong>
                    </div>
                    <div class="ws-stat">
                        <span class="ws-stat-label">Pola</span>
                        <strong class="ws-stat-val">{{ count($blocks) }}</strong>
                    </div>
                </div>
            </section>

            {{-- Pattern Blocks --}}
            <section class="ws-section" aria-label="Pola Jadwal">
                <div class="ws-section-head">
                    <h3 class="ws-section-heading">Pola Jadwal</h3>
                    <span class="ws-count-pill">{{ count($blocks) }} pola</span>
                </div>

                @if(empty($blocks))
                    <div class="ws-empty">
                        {{ $isInactive ? 'Tidak ada jadwal nonaktif.' : 'Belum ada jadwal aktif.' }}
                    </div>
                @else
                    <div class="ws-pattern-list">
                        @foreach($blocks as $block)
                            @php
                                $sample = $block['sample'];
                                $time = $sample->start_time ? substr($sample->start_time, 0, 5).'–'.substr($sample->end_time, 0, 5) : '—';
                                $locationSnap = $sample->work_location_name_snapshot ?? null;
                            @endphp
                            <article class="ws-p-card {{ $isInactive ? 'is-inactive' : '' }}">
                                <div class="ws-p-head">
                                    <div class="ws-p-date-wrap">
                                        <span class="ws-p-dates">{{ $block['label'] }}</span>
                                        <span class="ws-p-days">{{ $block['date_count'] }} hari</span>
                                    </div>
                                    <span class="ws-status {{ $sample->is_holiday ? 'ws-status--gray' : 'ws-status--success' }}">
                                        <span class="ws-status-dot" aria-hidden="true"></span>
                                        {{ $sample->is_holiday ? 'Libur' : 'Kerja' }}{{ $sample->is_overnight ? ' · Lintas Hari' : '' }}
                                    </span>
                                </div>

                                <div class="ws-p-shift">
                                    <span class="ws-p-shift-name">{{ $sample->shift_name }}</span>
                                    @if(! $sample->is_holiday)
                                        <span class="ws-p-time">
                                            <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                            </svg>
                                            {{ $time }} {{ $sample->is_wita ? 'WITA' : 'WIB' }}
                                        </span>
                                    @endif
                                    @if($locationSnap)
                                        <span class="ws-p-loc">
                                            <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 21s7-4.35 7-11a7 7 0 10-14 0c0 6.65 7 11 7 11z"/>
                                                <circle cx="12" cy="10" r="2.5" stroke-width="2"/>
                                            </svg>
                                            {{ $locationSnap }}
                                        </span>
                                    @endif
                                </div>

                                <div class="ws-p-users-wrap">
                                    <span class="ws-p-users-label">Karyawan ({{ count($block['names']) }})</span>
                                    <div class="ws-p-users" aria-label="Daftar karyawan">
                                        @foreach($block['names'] as $empName)
                                            <span class="ws-user-tag">{{ $empName }}</span>
                                        @endforeach
                                    </div>
                                </div>

                                @if($lifecycleReady && ! $isInactive)
                                    <div class="ws-p-foot">
                                        <a class="ws-btn ws-btn--edit ws-btn--sm"
                                            href="{{ route('hr.work-schedules.edit', $scopeQuery + ['ids' => implode(',', $block['ids']), 'return' => 'preview']) }}"
                                            aria-label="Edit Jadwal {{ $block['label'] }}">
                                            <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                            </svg>
                                            <span>Edit</span>
                                        </a>
                                        <button type="button" class="ws-btn ws-btn--danger ws-btn--sm" data-ws-deactivate
                                            data-group-id="{{ $groupId }}" data-ids="{{ implode(',', $block['ids']) }}" data-fingerprint="{{ $block['fingerprint'] }}"
                                            data-title="{{ $groupName }} · {{ $block['label'] }}"
                                            data-employees="{{ count($block['names']) }}" data-dates="{{ $block['date_count'] }}" data-records="{{ $block['record_count'] }}"
                                            aria-label="Nonaktifkan {{ $block['label'] }}">
                                            <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>
                                            </svg>
                                            <span>Nonaktifkan</span>
                                        </button>
                                    </div>
                                @endif
                            </article>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>
    </div>

    @if($lifecycleReady)
        @include('hr.work-schedules._deactivate_dialog', ['month' => $month, 'return' => 'preview'])
    @endif

    <script>
        (() => {
            // Tombol Kembali: kembali ke halaman terakhir bila berasal dari /hr/work-schedules (menjaga filter & posisi scroll).
            document.querySelectorAll('[data-ws-back]').forEach((btn) => {
                btn.addEventListener('click', (event) => {
                    if (window.history.length > 1 && document.referrer) {
                        try {
                            const ref = new URL(document.referrer);
                            if (ref.origin === window.location.origin && ref.pathname === '/hr/work-schedules') {
                                event.preventDefault();
                                window.history.back();
                            }
                        } catch (_) {}
                    }
                });
            });

            // AJAX switch Aktif / Nonaktif tanpa reload penuh.
            const content = document.getElementById('ws-preview-content');
            const tabs = document.querySelectorAll('[data-ws-preview-tab]');
            if (content && tabs.length) {
                let controller = null;
                tabs.forEach((tab) => {
                    tab.addEventListener('click', async (event) => {
                        if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
                        event.preventDefault();
                        if (tab.classList.contains('is-current')) return;

                        controller?.abort();
                        controller = new AbortController();
                        content.style.opacity = '0.55';
                        content.setAttribute('aria-busy', 'true');

                        try {
                            const res = await fetch(tab.href, {
                                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                                signal: controller.signal,
                            });
                            if (!res.ok) { window.location.href = tab.href; return; }
                            const doc = new DOMParser().parseFromString(await res.text(), 'text/html');
                            const nextContent = doc.getElementById('ws-preview-content');
                            if (nextContent) {
                                content.innerHTML = nextContent.innerHTML;
                                tabs.forEach((t) => t.classList.toggle('is-current', t === tab));
                                window.history.replaceState(null, '', tab.href);
                            } else {
                                window.location.href = tab.href;
                            }
                        } catch (err) {
                            if (err.name !== 'AbortError') window.location.href = tab.href;
                        } finally {
                            content.style.opacity = '';
                            content.setAttribute('aria-busy', 'false');
                        }
                    });
                });
            }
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

        /* Layout */
        .ws-page {
            display: flex;
            flex-direction: column;
            gap: 16px;
            max-width: 980px;
        }
        .ws-preview-content {
            display: flex;
            flex-direction: column;
            gap: 16px;
            transition: opacity 0.15s ease;
        }

        /* Alerts */
        .ws-alert {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            padding: 12px 14px;
            border-radius: 12px;
            font-size: 0.8125rem;
            font-weight: 500;
            line-height: 1.45;
        }
        .ws-alert svg { flex-shrink: 0; margin-top: 1px; }
        .ws-alert--success {
            background: rgba(34, 197, 94, 0.08);
            border: 1px solid rgba(34, 197, 94, 0.25);
            color: #15803d;
        }
        .ws-alert--error {
            background: rgba(239, 68, 68, 0.08);
            border: 1px solid rgba(239, 68, 68, 0.25);
            color: #b91c1c;
        }

        /* Top Bar */
        .ws-top-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
        }
        .ws-back-btn {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 8px 14px;
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: 10px;
            color: var(--primary-dark);
            font-size: 0.8125rem;
            font-weight: 600;
            text-decoration: none;
            transition: background 0.15s ease, border-color 0.15s ease;
        }
        .ws-back-btn:hover {
            background: var(--gray-100);
            border-color: rgba(20, 93, 160, 0.35);
        }
        .ws-mode-switch {
            display: inline-grid;
            grid-template-columns: 1fr 1fr;
            gap: 4px;
            background: var(--gray-50);
            padding: 4px;
            border-radius: 10px;
            border: 1px solid var(--border);
        }
        .ws-mode-btn {
            padding: 6px 14px;
            border-radius: 7px;
            font-size: 0.8125rem;
            font-weight: 600;
            color: var(--text-muted);
            text-decoration: none;
            text-align: center;
            transition: background 0.15s ease, color 0.15s ease, box-shadow 0.15s ease;
        }
        .ws-mode-btn.is-current {
            background: var(--white);
            color: var(--primary-dark);
            box-shadow: 0 1px 3px rgba(10, 61, 98, 0.1);
        }

        /* Group Hero Card */
        .ws-hero-card {
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: 14px;
            overflow: hidden;
        }
        .ws-hero-top {
            display: flex;
            flex-direction: column;
            gap: 12px;
            padding: 16px;
        }
        .ws-hero-title-row {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
        }
        .ws-hero-title {
            margin: 0;
            font-size: 1.0625rem;
            font-weight: 700;
            color: var(--text-primary);
            line-height: 1.3;
        }
        .ws-period-pill {
            display: inline-flex;
            align-items: center;
            padding: 4px 10px;
            border-radius: 9999px;
            background: rgba(10, 61, 98, 0.07);
            color: var(--primary-dark);
            font-size: 0.75rem;
            font-weight: 600;
        }
        .ws-hero-actions {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
        }

        /* Stats Strip */
        .ws-stats-strip {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            border-top: 1px solid var(--border-light);
            background: var(--gray-100);
        }
        .ws-stat {
            display: flex;
            flex-direction: column;
            gap: 2px;
            padding: 12px 14px;
            border-right: 1px solid var(--border-light);
        }
        .ws-stat:last-child {
            border-right: 0;
        }
        .ws-stat-label {
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--text-muted);
        }
        .ws-stat-val {
            font-size: 1.125rem;
            font-weight: 700;
            color: var(--text-primary);
            line-height: 1.2;
        }

        /* Buttons */
        .ws-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            min-height: 38px;
            padding: 8px 14px;
            border-radius: 9px;
            font-family: inherit;
            font-size: 0.8125rem;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            white-space: nowrap;
            transition: background 0.15s ease, border-color 0.15s ease;
        }
        .ws-btn--sm {
            min-height: 34px;
            padding: 6px 12px;
            font-size: 0.75rem;
        }
        .ws-btn--edit {
            background: var(--white);
            border: 1px solid var(--border);
            color: var(--primary-dark);
        }
        .ws-btn--edit:hover {
            background: rgba(20, 93, 160, 0.06);
            border-color: rgba(20, 93, 160, 0.35);
        }
        .ws-btn--danger {
            background: var(--white);
            border: 1px solid rgba(239, 68, 68, 0.3);
            color: #b91c1c;
        }
        .ws-btn--danger:hover {
            background: rgba(239, 68, 68, 0.06);
            border-color: rgba(239, 68, 68, 0.5);
        }

        /* Status Pill */
        .ws-status {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            border-radius: 9999px;
            font-size: 0.6875rem;
            font-weight: 700;
            white-space: nowrap;
            flex-shrink: 0;
        }
        .ws-status-dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: currentColor;
        }
        .ws-status--success { background: rgba(34, 197, 94, 0.12); color: #15803d; }
        .ws-status--gray    { background: var(--gray-50); color: var(--text-secondary); }

        /* Section */
        .ws-section {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .ws-section-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 0 2px;
        }
        .ws-section-heading {
            margin: 0;
            font-size: 0.9375rem;
            font-weight: 700;
            color: var(--text-primary);
        }
        .ws-count-pill {
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--text-muted);
            background: var(--white);
            border: 1px solid var(--border);
            padding: 3px 10px;
            border-radius: 9999px;
        }

        /* Pattern Cards */
        .ws-pattern-list {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .ws-p-card {
            display: flex;
            flex-direction: column;
            gap: 12px;
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 15px 16px;
        }
        .ws-p-card.is-inactive {
            opacity: 0.85;
        }

        .ws-p-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
        }
        .ws-p-date-wrap {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
        }
        .ws-p-dates {
            font-size: 0.9375rem;
            font-weight: 700;
            color: var(--text-primary);
            line-height: 1.3;
        }
        .ws-p-days {
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--text-muted);
            background: var(--gray-50);
            padding: 2px 8px;
            border-radius: 6px;
        }

        .ws-p-shift {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px 14px;
            padding: 9px 12px;
            background: var(--gray-100);
            border-radius: 10px;
            font-size: 0.8125rem;
        }
        .ws-p-shift-name {
            font-weight: 700;
            color: var(--primary-dark);
        }
        .ws-p-time,
        .ws-p-loc {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            color: var(--text-secondary);
            font-weight: 500;
        }
        .ws-p-time svg,
        .ws-p-loc svg {
            color: var(--primary);
            flex-shrink: 0;
        }

        .ws-p-users-wrap {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }
        .ws-p-users-label {
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--text-muted);
        }
        .ws-p-users {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }
        .ws-user-tag {
            display: inline-flex;
            align-items: center;
            padding: 4px 10px;
            border-radius: 8px;
            background: var(--gray-50);
            border: 1px solid var(--border-light);
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--text-secondary);
            line-height: 1.3;
        }

        .ws-p-foot {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 8px;
            padding-top: 10px;
            border-top: 1px solid var(--border-light);
        }

        .ws-empty {
            text-align: center;
            padding: 36px 20px;
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: 14px;
            font-size: 0.875rem;
            color: var(--text-muted);
        }

        @media (min-width: 768px) {
            .ws-page,
            .ws-preview-content {
                gap: 18px;
            }
            .ws-hero-top {
                flex-direction: row;
                align-items: center;
                justify-content: space-between;
                padding: 18px 20px;
            }
            .ws-hero-title {
                font-size: 1.1875rem;
            }
            .ws-hero-actions {
                display: flex;
                flex-shrink: 0;
            }
            .ws-stat {
                padding: 14px 20px;
            }
            .ws-stat-val {
                font-size: 1.25rem;
            }
            .ws-p-card {
                padding: 18px 20px;
            }
        }
    </style>
</x-app>
