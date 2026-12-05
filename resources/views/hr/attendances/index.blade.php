<x-app :title="auth()->user()->isHR() ? 'Master Absensi' : 'Absensi Tim'">

    <x-slot name="header">
        <div class="section-header-inline">
            <div class="section-icon icon-navy">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <div>
                <h1 class="section-title">{{ auth()->user()->isHR() ? 'Master Absensi' : 'Absensi Tim' }}</h1>
                <p class="section-subtitle">{{ auth()->user()->isHR() ? 'Riwayat absensi kehadiran seluruh karyawan' : 'Riwayat absensi kehadiran karyawan tim' }}</p>
            </div>
        </div>
    </x-slot>

    @php
        // Mode baca saja untuk supervisor (/supervisor/attendances): tanpa kolom Aksi, koreksi, dan catatan HRD.
        $readOnly = (bool) ($team ?? false);
        $indexUrl = route($readOnly ? 'supervisor.attendances.index' : 'hr.attendances.index');
        $evidenceOf = fn ($event) => [
            'time' => $event->local_occurred_at->format('H:i'),
            'date' => $event->local_occurred_at->format('d/m/y'),
            'type' => $event->type,
            'is_flexible' => $event->is_flexible === true,
            // Supervisor hanya membaca alasan absensi Fleksibel; catatan HRD tidak ditampilkan.
            'notes' => $readOnly && $event->is_flexible !== true ? '' : ($event->notes ?? ''),
            'hrd_note' => $readOnly ? '' : ($event->hrd_note ?? ''),
            'photo' => $event->photo && ! $event->photo_deleted_at ? asset('storage/'.$event->photo) : '',
            'latitude' => $event->latitude ?? '',
            'longitude' => $event->longitude ?? '',
        ];
        // Master Absensi HR: pasangan anggota Daftar Master Absensi + tanggal tanpa sesi (baris tampilan saja).
        $missingMembers = $missing_members ?? collect();
        $masterListEmpty = ! $readOnly && ($master_list_empty ?? false);
        $hasDateFilter = request()->filled('date_start') || request()->filled('date_end');
        $hasAdvancedFilter = $hasDateFilter;
        $activeFilterCount = $hasDateFilter ? 1 : 0;
        $rangeValue = ($date_start ?? '') === ($date_end ?? '')
            ? ($date_start ?? '')
            : trim(($date_start ?? '').' to '.($date_end ?? ''));
        $periodStartLabel = ! empty($date_start) ? \Carbon\Carbon::parse($date_start)->translatedFormat('j M Y') : '';
        $periodEndLabel = ! empty($date_end) ? \Carbon\Carbon::parse($date_end)->translatedFormat('j M Y') : '';
        $periodDisplay = $periodStartLabel === $periodEndLabel
            ? $periodStartLabel
            : trim($periodStartLabel.' – '.$periodEndLabel);
    @endphp

    {{-- Unified Master Toolbar --}}
    <div class="att-toolbar">
        <form method="GET" action="{{ $indexUrl }}" id="attendance-filter-form">
            <div class="att-toolbar-row">
                <div class="attendance-search-input-wrap">
                    <svg class="attendance-search-icon" width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <input type="search"
                        name="q"
                        value="{{ $q ?? '' }}"
                        placeholder="Cari nama karyawan..."
                        autocomplete="off"
                        class="attendance-search-input"
                        aria-label="Cari nama karyawan"
                        data-attendance-live-search>
                </div>

                <button type="button" class="attendance-btn-toggle-filter {{ $hasAdvancedFilter ? 'active' : '' }}" onclick="toggleAttendanceFilterPanel()" aria-controls="attendance-filter-panel" aria-expanded="{{ $hasAdvancedFilter ? 'true' : 'false' }}">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
                    </svg>
                    Filter
                    <span id="attendance-filter-badge" class="attendance-filter-badge" @unless($hasAdvancedFilter) hidden @endunless>{{ $activeFilterCount }}</span>
                </button>

                <a href="{{ $indexUrl }}" id="attendance-reset" class="attendance-btn-reset" @if(! (($q ?? null) || $hasAdvancedFilter)) hidden @endif>
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                    Reset
                </a>

                @if(auth()->user()->isHR())
                    <a href="{{ route('hr.attendance-access.index') }}" class="attendance-access-link">
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                        </svg>
                        Atur Akses Absensi
                    </a>
                @endif
            </div>

            <div class="attendance-filter-panel" id="attendance-filter-panel" style="{{ $hasAdvancedFilter ? '' : 'display: none;' }}">
                <div class="attendance-filter-grid">
                    <div class="attendance-filter-group">
                        <label class="attendance-filter-label" for="date_range">Rentang Tanggal</label>
                        <input type="text"
                            id="date_range"
                            name="date_range"
                            value="{{ $rangeValue }}"
                            placeholder="Pilih tanggal..."
                            autocomplete="off"
                            class="attendance-filter-input">
                        <input type="hidden" name="date_start" id="date_start" value="{{ $date_start ?? '' }}">
                        <input type="hidden" name="date_end" id="date_end" value="{{ $date_end ?? '' }}">
                    </div>

                    <div class="attendance-filter-actions">
                        <button type="submit" class="attendance-btn-apply">Terapkan Filter</button>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <div data-attendance-results aria-live="polite" aria-busy="false">
        <div class="att-results-bar">
            <span>
                Menampilkan <strong>{{ $items->count() }}</strong> data absensi
                @if($missingMembers->isNotEmpty())
                    · <strong>{{ $missingMembers->count() }}</strong> baris tanpa log
                @endif
                @if($periodDisplay !== '')
                    · Periode <strong>{{ $periodDisplay }}</strong>
                @endif
            </span>
        </div>

        <div class="att-table-card">
            <div class="att-table-scroll">
                <table class="att-table {{ $readOnly ? 'att-table--readonly' : '' }}">
                    <thead>
                        <tr>
                            <th class="attendance-name-column">Karyawan</th>
                            <th class="attendance-date-column">Tanggal</th>
                            <th class="attendance-time-column">Clock In</th>
                            <th class="attendance-time-column">Clock Out</th>
                            <th class="attendance-media-column">Bukti</th>
                            @unless($readOnly)
                            <th class="attendance-action-cell">Aksi</th>
                            @endunless
                        </tr>
                    </thead>

                    <tbody>
                        {{-- Satu urutan untuk sesi dan baris tanpa log (lihat HRAttendanceController: work_date terbaru dulu). --}}
                        @forelse(($rows ?? $items->map(fn ($session) => (object) ['missing' => false, 'session' => $session])) as $row)
                        {{-- Pasangan karyawan dalam cakupan (Daftar Master Absensi / akses Absensi Tim) + tanggal tanpa sesi: hanya tampilan, tanpa aksi koreksi. --}}
                        @if($row->missing)
                        <tr class="att-row att-row--missing" data-attendance-missing-member="{{ $row->user->id }}" data-attendance-missing-date="{{ $row->work_date->toDateString() }}">
                            <td class="att-td att-td--employee attendance-name-column">
                                <div class="user-info">
                                    <span class="att-employee-name">{{ $row->user->name }}</span>
                                    @if($row->user->position?->name)
                                    <div class="att-employee-meta"><span class="user-work-schedule">{{ $row->user->position->name }}</span></div>
                                    @endif
                                </div>
                            </td>
                            <td class="att-td attendance-date-column" data-label="Tanggal"><span class="att-date">{{ $row->work_date->format('d/m/y') }}</span></td>
                            <td class="att-td attendance-time attendance-time-column" data-label="Clock In"><span class="att-dash" data-attendance-missing-time="in">-</span></td>
                            <td class="att-td attendance-time attendance-time-column" data-label="Clock Out"><span class="att-dash" data-attendance-missing-time="out">-</span></td>
                            <td class="att-td attendance-media-column" data-label="Bukti"><span class="att-dash">—</span></td>
                            @unless($readOnly)
                            <td class="att-td att-td--action attendance-action-cell" data-label="Aksi"><span class="att-dash">—</span></td>
                            @endunless
                        </tr>
                        @continue
                        @endif
                        @php
                            $session = $row->session;
                            $actionEvents = $session->events;
                            $hasEvidence = $actionEvents->contains(fn ($event) => $event->is_flexible === true || (! $readOnly && ($event->notes || $event->hrd_note)) || ($event->photo && ! $event->photo_deleted_at) || ($event->latitude !== null && $event->longitude !== null));
                            $thumbnailEvent = $actionEvents->first(fn ($event) => $event->photo && ! $event->photo_deleted_at);
                            $clockInEvidence = $session->clock_ins->map($evidenceOf)->values();
                            $clockOutEvidence = $session->clock_outs->map($evidenceOf)->values();
                        @endphp
                        {{-- Supervisor (mobile): ketukan di kartu membuka modal Bukti; datanya dibaca dari baris. --}}
                        <tr class="att-row" data-attendance-session="{{ $session->user->id }}|{{ $session->work_date->toDateString() }}" @if($readOnly) data-attendance-card data-attendance-evidence-name="{{ $session->user->name }}"
                            data-attendance-evidence-date="{{ $session->work_date->format('d/m/y') }}"
                            data-attendance-evidence-in="{{ json_encode($clockInEvidence) }}"
                            data-attendance-evidence-out="{{ json_encode($clockOutEvidence) }}" @endif>
                            <td class="att-td att-td--employee attendance-name-column">
                                <div class="user-info">
                                    <span class="att-employee-name">{{ $session->user->name }}</span>
                                    <div class="att-employee-meta">
                                        @if(filled($session->attendance_location_scope) && $session->attendance_location_scope !== '-')
                                            <span class="user-attendance-location">{{ $session->attendance_location_scope }}</span>
                                            <span class="att-meta-sep">·</span>
                                        @endif
                                        <span class="user-work-schedule">{{ $session->work_schedule }}
                                            @if(auth()->user()->isHR() && $actionEvents->isNotEmpty())
                                            <button type="button" class="schedule-snapshot-edit" data-attendance-snapshot
                                                title="Edit Snapshot Jadwal" aria-label="Edit Snapshot Jadwal {{ $session->user->name }}"
                                                data-attendance-snapshot-url="{{ route('hr.attendances.schedule_snapshot', $actionEvents->first()) }}"
                                                data-attendance-snapshot-save-url="{{ route('hr.attendances.schedule_snapshot.update', $actionEvents->first()) }}">
                                                <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16.5 3.5a2.1 2.1 0 013 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                                            </button>
                                            @endif
                                        </span>
                                    </div>
                                </div>
                            </td>

                            <td class="att-td attendance-date-column" data-label="Tanggal">
                                <span class="att-date">{{ $session->work_date->format('d/m/y') }}</span>
                            </td>

                            <td class="att-td attendance-time attendance-time-column" data-label="Clock In">
                                <div class="attendance-time-stack">
                                    @forelse($session->clock_ins as $event)
                                        @if(isset($session->late_event_ids[$event->id]))
                                            <span class="att-time-pill att-time-pill--off-schedule">{{ $event->local_occurred_at->format('H:i') }}<span class="sr-only"> Terlambat</span></span>
                                        @else
                                            <span class="att-time-pill att-time-pill--in">{{ $event->local_occurred_at->format('H:i') }}</span>
                                        @endif
                                    @empty
                                        <span class="att-dash">—</span>
                                    @endforelse
                                </div>
                            </td>

                            <td class="att-td attendance-time attendance-time-column" data-label="Clock Out">
                                <div class="attendance-time-stack">
                                    @forelse($session->clock_outs as $event)
                                        @if(isset($session->early_event_ids[$event->id]))
                                            <span class="att-time-pill att-time-pill--off-schedule">{{ $event->local_occurred_at->format('H:i') }}<span class="sr-only"> Pulang lebih awal</span></span>
                                        @else
                                            <span class="att-time-pill att-time-pill--out">{{ $event->local_occurred_at->format('H:i') }}</span>
                                        @endif
                                    @empty
                                        <span class="att-dash">—</span>
                                    @endforelse
                                </div>
                            </td>

                            <td class="att-td attendance-media-column" data-label="Bukti">
                                @if($hasEvidence)
                                <button type="button" class="attendance-photo-trigger" data-attendance-evidence
                                    @unless($readOnly)
                                    data-attendance-evidence-name="{{ $session->user->name }}"
                                    data-attendance-evidence-date="{{ $session->work_date->format('d/m/y') }}"
                                    data-attendance-evidence-in="{{ json_encode($clockInEvidence) }}"
                                    data-attendance-evidence-out="{{ json_encode($clockOutEvidence) }}"
                                    @endunless
                                    aria-label="Lihat bukti kehadiran {{ $session->user->name }}">
                                    @if($thumbnailEvent?->photo)
                                    <img src="{{ asset('storage/'.$thumbnailEvent->photo) }}" alt="">
                                    @else
                                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 21s7-5.25 7-11a7 7 0 10-14 0c0 5.75 7 11 7 11z"/><circle cx="12" cy="10" r="2"/></svg>
                                    @endif
                                </button>
                                @else
                                <span class="att-dash">—</span>
                                @endif
                            </td>

                            @unless($readOnly)
                            <td class="att-td att-td--action attendance-action-cell" data-label="Aksi">
                                @if(auth()->user()->isHR() && $actionEvents->isNotEmpty())
                                <details class="clock-side-move">
                                    <summary aria-label="Opsi koreksi tipe event">⋮</summary>
                                    <div class="clock-side-move__menu">
                                        @foreach($actionEvents as $event)
                                        @php($isClockIn = $event->event_type === App\Models\AttendanceEvent::CLOCK_IN)
                                        @php($eventLabel = $isClockIn ? 'Clock In' : 'Clock Out')
                                        @php($destinationLabel = $isClockIn ? 'Clock Out' : 'Clock In')
                                        <div class="clock-side-move__event">
                                            <span class="clock-side-move__event-label">{{ $eventLabel }} · {{ $event->local_occurred_at->format('H:i') }}</span>
                                            <button type="button" class="clock-side-move__button" data-attendance-move
                                                data-attendance-move-url="{{ route('hr.attendances.move_event_type', $event) }}"
                                                data-attendance-move-name="{{ $session->user->name }}"
                                                data-attendance-move-source="{{ $eventLabel }} pukul {{ $event->local_occurred_at->format('H:i') }} tanggal {{ $event->local_occurred_at->format('d/m/Y') }}"
                                                data-attendance-move-from="{{ $event->event_type }}"
                                                data-attendance-move-to="{{ $isClockIn ? App\Models\AttendanceEvent::CLOCK_OUT : App\Models\AttendanceEvent::CLOCK_IN }}"
                                                data-attendance-move-destination="{{ $destinationLabel }}">Pindahkan ke {{ $destinationLabel }}</button>
                                        </div>
                                        @endforeach
                                    </div>
                                </details>
                                @else
                                <span class="att-dash">—</span>
                                @endif
                            </td>
                            @endunless
                        </tr>
                        @empty
                        @if($masterListEmpty)
                        <tr class="att-row-empty" data-attendance-master-empty>
                            <td colspan="6">
                                <p class="att-empty-title">Daftar Master Absensi belum diatur</p>
                                <p class="att-empty-desc">Pilih karyawan di <a href="{{ route('hr.schedules.index') }}">Master Jadwal Karyawan</a>, lalu klik <strong>Simpan Daftar Master Absensi</strong>.</p>
                            </td>
                        </tr>
                        @else
                        <tr class="att-row-empty">
                            <td colspan="{{ $readOnly ? 5 : 6 }}">
                                <p class="att-empty-title">Tidak ada data absensi</p>
                                <p class="att-empty-desc">Belum ada event absensi pada periode atau pencarian yang dipilih.</p>
                            </td>
                        </tr>
                        @endif
                        @endforelse

                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <x-modal id="attendance-evidence-modal" title="Bukti Kehadiran" type="info" variant="info" cancelLabel="Tutup">
        <div class="attendance-evidence-meta">
            <strong id="attendance-evidence-name"></strong>
            <span id="attendance-evidence-date"></span>
        </div>
        <div class="attendance-evidence-grid">
            @foreach(['in' => 'Clock In', 'out' => 'Clock Out'] as $side => $label)
            <section class="attendance-evidence-panel">
                <h4>{{ $label }}</h4>
                <div id="attendance-evidence-{{ $side }}-list" class="attendance-evidence-list"></div>
            </section>
            @endforeach
        </div>
    </x-modal>

    @unless($readOnly)
    <x-modal id="moveClockSideModal" title="Pindahkan Bukti Absensi?" type="form" variant="warning">
        <p style="margin:0; color:#64748b;"><span id="moveClockSideSource" style="font-weight:700; color:#1e293b;"></span> milik <span id="moveClockSideUserName" style="font-weight:700; color:#1e293b;"></span> akan dipindahkan ke <span id="moveClockSideDestination" style="font-weight:700; color:#1e293b;"></span>. Waktu pencatatan tidak berubah.</p>
        <form id="moveClockSideForm" method="POST" style="display:flex; justify-content:flex-end; gap:10px; margin-top:20px;">
            @csrf
            <input id="moveClockSideInput" type="hidden" name="event_type">
            <input id="moveClockSideFromInput" type="hidden" name="from_event_type">
            <button type="button" class="modal-btn modal-btn-secondary" data-modal-close="true">Batal</button>
            <button type="submit" class="modal-btn modal-btn-primary">Ya, Pindahkan</button>
        </form>
    </x-modal>

    <x-modal id="scheduleSnapshotModal" title="Koreksi Jadwal Absensi" type="form" variant="warning">
        <div id="scheduleSnapshotBody" style="font-size:13px; color:#334155; max-height:60vh; overflow:auto;"></div>
        <form id="scheduleSnapshotForm" method="POST" style="margin-top:14px;">
            @csrf
            <input type="hidden" id="scheduleSnapshotSourceId" name="source_schedule_id">
            <input type="hidden" id="scheduleSnapshotSourceFingerprint" name="source_fingerprint">
            <div id="scheduleSnapshotWorkSchedule" style="margin-bottom:10px; padding:10px; border:1px dashed #cbd5e1; border-radius:8px; font-size:13px;"></div>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px; margin-bottom:10px;">
                <label style="font-size:12px; font-weight:700;">Jam mulai
                    <input id="scheduleSnapshotStart" type="time" name="start_time" style="display:block; width:100%; margin-top:4px; border:1px solid #cbd5e1; border-radius:8px; padding:8px; font:inherit;">
                </label>
                <label style="font-size:12px; font-weight:700;">Jam selesai
                    <input id="scheduleSnapshotEnd" type="time" name="end_time" style="display:block; width:100%; margin-top:4px; border:1px solid #cbd5e1; border-radius:8px; padding:8px; font:inherit;">
                </label>
                <label style="font-size:12px; font-weight:700;">Zona waktu
                    <select id="scheduleSnapshotWita" name="is_wita" required style="display:block; width:100%; margin-top:4px; border:1px solid #cbd5e1; border-radius:8px; padding:8px; font:inherit;">
                        <option value="">Pilih…</option><option value="0">WIB</option><option value="1">WITA</option>
                    </select>
                </label>
                <label style="font-size:12px; font-weight:700;">Lintas hari
                    <select id="scheduleSnapshotOvernight" name="is_overnight" required style="display:block; width:100%; margin-top:4px; border:1px solid #cbd5e1; border-radius:8px; padding:8px; font:inherit;">
                        <option value="">Pilih…</option><option value="0">Tidak</option><option value="1">Ya (selesai hari berikutnya)</option>
                    </select>
                </label>
                <label style="font-size:12px; font-weight:700;">Hari libur
                    <select id="scheduleSnapshotHoliday" name="is_holiday" required style="display:block; width:100%; margin-top:4px; border:1px solid #cbd5e1; border-radius:8px; padding:8px; font:inherit;">
                        <option value="">Pilih…</option><option value="0">Tidak</option><option value="1">Ya</option>
                    </select>
                </label>
                <label style="font-size:12px; font-weight:700;">Nama shift
                    <input id="scheduleSnapshotShiftName" type="text" name="shift_name" maxlength="100" style="display:block; width:100%; margin-top:4px; border:1px solid #cbd5e1; border-radius:8px; padding:8px; font:inherit;">
                </label>
            </div>
            <label for="scheduleSnapshotReason" style="display:block; font-size:12px; font-weight:700; margin-bottom:4px;">Alasan koreksi (wajib)</label>
            <textarea id="scheduleSnapshotReason" name="reason" rows="2" maxlength="500" required style="width:100%; border:1px solid #cbd5e1; border-radius:8px; padding:8px; font:inherit;"></textarea>
            <p id="scheduleSnapshotError" role="alert" style="display:none; color:#b91c1c; font-size:12px; margin:8px 0 0;"></p>
            <div style="display:flex; justify-content:flex-end; gap:10px; margin-top:16px;">
                <button type="button" class="modal-btn modal-btn-secondary" data-modal-close="true">Batal</button>
                <button type="submit" id="scheduleSnapshotSubmit" class="modal-btn modal-btn-primary" disabled>Simpan Koreksi</button>
            </div>
        </form>
    </x-modal>
    @endunless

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

        /* ========== UNIFIED TOOLBAR ========== */
        .att-toolbar {
            background: var(--white); border: 1px solid var(--border); border-radius: 12px;
            padding: 10px; margin-bottom: 10px; box-sizing: border-box;
        }
        .att-toolbar-row { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
        .attendance-search-input-wrap { position: relative; flex: 1 1 100%; min-width: 0; }
        .attendance-search-icon {
            position: absolute; top: 50%; left: 12px; color: var(--text-light);
            pointer-events: none; transform: translateY(-50%);
        }
        .attendance-search-input {
            width: 100%; box-sizing: border-box; height: 38px; padding: 0 12px 0 36px;
            border: 1.5px solid var(--border); border-radius: 10px; font-size: 13px;
            color: var(--text-primary); background: var(--white); outline: none; font-family: inherit;
            transition: border-color .15s ease, box-shadow .15s ease;
        }
        .attendance-search-input:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(20, 93, 160, 0.1); }
        .attendance-search-input::placeholder { color: var(--text-light); }

        .attendance-btn-toggle-filter,
        .attendance-btn-reset,
        .attendance-access-link {
            display: inline-flex; align-items: center; justify-content: center; gap: 6px;
            height: 38px; padding: 0 14px; box-sizing: border-box; border-radius: 10px;
            font-size: 13px; font-weight: 600; white-space: nowrap; text-decoration: none;
            font-family: inherit; cursor: pointer; flex: 1 1 auto; transition: all .15s ease;
        }
        .attendance-btn-toggle-filter,
        .attendance-btn-reset {
            background: var(--white); color: var(--text-muted); border: 1.5px solid var(--border);
        }
        .attendance-btn-toggle-filter:hover { border-color: var(--primary); color: var(--primary); }
        .attendance-btn-toggle-filter.active { background: var(--primary); border-color: var(--primary); color: #fff; }
        .attendance-btn-toggle-filter.active svg { stroke: #fff; }
        .attendance-filter-badge {
            min-width: 18px; padding: 1px 6px; color: #fff; font-size: 10px; font-weight: 700;
            text-align: center; background: var(--error); border-radius: 10px;
        }
        .attendance-btn-toggle-filter.active .attendance-filter-badge { background: rgba(255, 255, 255, 0.3); }
        .attendance-btn-reset:hover { color: var(--error); background: var(--danger-light); border-color: #fecaca; }

        .attendance-access-link {
            background: var(--white); color: var(--primary); border: 1.5px solid rgba(20, 93, 160, 0.35);
        }
        .attendance-access-link:hover { background: rgba(20, 93, 160, 0.06); border-color: var(--primary); }

        /* ========== FILTER PANEL ========== */
        .attendance-filter-panel {
            margin-top: 10px; padding-top: 10px; border-top: 1px solid var(--border-light);
        }
        .attendance-filter-grid { display: grid; grid-template-columns: 1fr; gap: 10px; }
        .attendance-filter-group { display: flex; flex-direction: column; gap: 4px; min-width: 0; }
        .attendance-filter-label {
            color: var(--text-muted); font-size: 11px; font-weight: 600;
            letter-spacing: 0.04em; text-transform: uppercase;
        }
        .attendance-filter-input {
            width: 100%; box-sizing: border-box; height: 36px; padding: 0 10px;
            border: 1.5px solid var(--border); border-radius: 9px; font-size: 13px;
            color: var(--text-primary); background: var(--white); outline: none; font-family: inherit;
            transition: border-color .15s ease, box-shadow .15s ease;
        }
        .attendance-filter-input:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(20, 93, 160, 0.1); }
        .attendance-filter-actions { display: flex; align-items: flex-end; justify-content: flex-end; }
        .attendance-btn-apply {
            display: inline-flex; align-items: center; justify-content: center;
            height: 36px; padding: 0 18px; width: 100%; box-sizing: border-box;
            background: var(--primary); color: #fff; border: none; border-radius: 9px;
            font-size: 13px; font-weight: 600; cursor: pointer; font-family: inherit;
            transition: background .15s ease;
        }
        .attendance-btn-apply:hover { background: var(--primary-dark); }

        /* ========== RESULTS BAR ========== */
        .att-results-bar { margin: 4px 2px 8px; font-size: 12px; color: var(--text-muted); }
        .att-results-bar strong { color: var(--text-secondary); font-weight: 700; }

        /* ========== TABLE (mobile-first: kartu ringkas) ========== */
        /* Ikat posisi label aksesibilitas ke area hasil agar dokumen tidak ikut bergulir. */
        [data-attendance-results] { position: relative; }
        .att-row--missing .att-employee-name { color: #475569; }
        .att-table-card { background: transparent; }
        .att-table { width: 100%; border-collapse: collapse; }
        .att-table thead { display: none; }
        .att-table tbody { display: flex; flex-direction: column; gap: 8px; }
        .att-row {
            display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px 12px;
            background: var(--white); border: 1px solid var(--border); border-radius: 12px;
            padding: 12px; box-sizing: border-box;
        }
        .att-td { display: block; min-width: 0; }
        .att-td[data-label]::before {
            content: attr(data-label); display: block; font-size: 10px; font-weight: 600;
            text-transform: uppercase; letter-spacing: .04em; color: var(--text-light); margin-bottom: 3px;
        }
        .att-td--employee { grid-column: 1 / -1; }

        .user-info { display: flex; flex-direction: column; gap: 2px; min-width: 0; }
        .att-employee-name { font-size: 14px; font-weight: 700; color: var(--text-primary); line-height: 1.3; }
        .att-employee-meta {
            display: flex; flex-wrap: wrap; align-items: center; gap: 4px;
            font-size: 11.5px; color: var(--text-muted); line-height: 1.35;
        }
        .att-meta-sep { color: var(--text-light); }
        .user-attendance-location { color: var(--text-secondary); font-weight: 500; }
        .user-work-schedule { display: inline-flex; align-items: center; gap: 2px; color: var(--text-muted); font-weight: 500; }
        .schedule-snapshot-edit {
            display: inline-flex; width: 24px; height: 24px; align-items: center; justify-content: center;
            border: 0; border-radius: 6px; background: transparent; color: var(--text-light);
            cursor: pointer; vertical-align: middle; transition: all .15s ease;
        }
        .schedule-snapshot-edit:hover,
        .schedule-snapshot-edit:focus-visible { background: rgba(20, 93, 160, 0.08); color: var(--primary); outline: none; }

        .att-date { font-size: 13px; font-weight: 600; color: var(--text-secondary); font-variant-numeric: tabular-nums; white-space: nowrap; }
        .att-dash { color: var(--text-light); font-size: 13px; }

        .attendance-time { font-weight: 600; white-space: nowrap; }
        .attendance-time-stack { display: flex; flex-direction: column; align-items: flex-start; gap: 4px; }
        .att-time-pill {
            display: inline-flex; align-items: center; padding: 2px 8px; border-radius: 6px;
            font-size: 12.5px; font-weight: 700; font-variant-numeric: tabular-nums; line-height: 1.35;
        }
        .att-time-pill--in  { background: rgba(34, 197, 94, 0.1); color: #15803d; }
        .att-time-pill--out { background: rgba(20, 93, 160, 0.08); color: var(--primary-dark); }
        .att-time-pill--off-schedule { background: rgba(239, 68, 68, 0.12); color: #b91c1c; }
        .sr-only { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border: 0; }

        .attendance-photo-trigger {
            display: inline-flex; align-items: center; justify-content: center;
            width: 38px; height: 38px; padding: 0; overflow: hidden; vertical-align: middle;
            cursor: pointer; background: var(--gray-50); color: var(--primary);
            border: 1.5px solid var(--border); border-radius: 9px; transition: all .15s ease;
        }
        .attendance-photo-trigger img { width: 100%; height: 100%; object-fit: cover; }
        .attendance-photo-trigger:hover { border-color: var(--primary); box-shadow: 0 2px 8px rgba(20, 93, 160, 0.16); }
        .attendance-photo-trigger:focus-visible { outline: 2px solid var(--primary); outline-offset: 2px; }

        .clock-side-move { position: relative; display: inline-flex; }
        .clock-side-move summary {
            display: inline-flex; width: 28px; height: 28px; align-items: center; justify-content: center;
            border-radius: 7px; color: var(--text-muted); cursor: pointer; font-size: 17px;
            font-weight: 700; line-height: 1; list-style: none; transition: all .15s ease;
        }
        .clock-side-move summary::-webkit-details-marker { display: none; }
        .clock-side-move summary:hover,
        .clock-side-move summary:focus-visible { background: var(--gray-100); color: var(--primary); outline: none; }
        .clock-side-move__menu {
            position: absolute; z-index: 30; top: 50%; right: calc(100% + 6px); left: auto;
            width: 220px; padding: 4px; transform: translateY(-50%);
            border: 1px solid var(--border); border-radius: 10px; background: var(--white);
            box-shadow: 0 12px 28px rgba(15, 23, 42, .14); text-align: left;
        }
        .clock-side-move__event { padding: 6px; border-top: 1px solid var(--border-light); }
        .clock-side-move__event:first-child { border-top: 0; }
        .clock-side-move__event-label { display: block; padding: 2px 4px 5px; color: var(--text-muted); font-size: 11px; font-weight: 700; }
        .clock-side-move__button {
            width: 100%; text-align: left; border: 0; border-radius: 6px; background: transparent;
            color: var(--text-secondary); padding: 7px 10px; font: inherit; font-size: 12px;
            font-weight: 600; white-space: nowrap; cursor: pointer; transition: all .15s ease;
        }
        .clock-side-move__button:hover,
        .clock-side-move__button:focus-visible { background: rgba(20, 93, 160, 0.08); color: var(--primary); outline: none; }

        .att-row-empty {
            display: block; background: var(--white); border: 1px solid var(--border); border-radius: 12px;
        }
        .att-row-empty td { display: block; text-align: center; padding: 36px 20px; }
        .att-empty-title { font-size: 14px; font-weight: 600; color: var(--text-secondary); margin: 0 0 4px; }
        .att-empty-desc { font-size: 12.5px; color: var(--text-muted); margin: 0; }

        /* ========== EVIDENCE MODAL ========== */
        #attendance-evidence-modal .modal-card { max-width: 1040px; width: 100%; }
        .attendance-evidence-meta { display: flex; align-items: center; gap: 8px; margin-bottom: 16px; color: #111827; }
        .attendance-evidence-meta strong { font-size: 1rem; font-weight: 800; color: #111827; }
        .attendance-evidence-meta span { padding: 3px 10px; color: #176b42; font-size: 11px; font-weight: 700; background: #e9f8ef; border-radius: 999px; }
        .attendance-evidence-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
        .attendance-evidence-panel { min-width: 0; padding: 14px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; }
        .attendance-evidence-panel h4 { margin: 0 0 10px; color: #334155; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; }
        .attendance-evidence-list { display: grid; gap: 14px; }
        .attendance-evidence-entry { padding-top: 14px; border-top: 1px solid #e2e8f0; }
        .attendance-evidence-entry:first-child { padding-top: 0; border-top: 0; }
        .attendance-evidence-entry-time { margin: 0 0 8px; color: #176b42; font-size: 12px; font-weight: 700; }
        .attendance-evidence-subgrid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
        .attendance-evidence-block h5 { margin: 0 0 6px; font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 0.03em; }
        .attendance-evidence-photo-btn { display: block; position: relative; width: 100%; padding: 0; border: 1px solid #cbd5e1; border-radius: 8px; overflow: hidden; background: #e2e8f0; cursor: pointer; text-align: left; }
        .attendance-evidence-photo-btn:focus-visible { outline: 2px solid #145da0; outline-offset: 2px; }
        .attendance-evidence-photo { display: block; width: 100%; height: min(30vh, 220px); object-fit: cover; }
        .attendance-evidence-photo-hint { position: absolute; bottom: 6px; right: 6px; background: rgba(15, 23, 42, 0.78); color: #fff; font-size: 10px; font-weight: 600; padding: 2px 7px; border-radius: 4px; pointer-events: none; }
        .attendance-evidence-map { display: block; width: 100%; height: min(30vh, 220px); border: 0; border-radius: 8px; background: #e2e8f0; }
        .attendance-evidence-coordinates { margin: -2px 0 6px; color: #64748b; font-family: monospace; font-size: 11px; word-break: break-all; }
        .evidence-maps-button { display: inline-block; padding: 4px 8px; border: 1px solid #2563eb; border-radius: 6px; color: #2563eb; font: 600 12px sans-serif; text-decoration: none; }
        .attendance-evidence-photo-spacer { visibility: hidden; }
        .attendance-evidence-empty { display: flex; align-items: center; justify-content: center; min-height: 120px; margin: 0; color: #94a3b8; font-size: 13px; font-style: italic; text-align: center; }
        .attendance-evidence-notes { margin: 0 0 10px; color: #334155; font-size: 12px; overflow-wrap: anywhere; white-space: pre-wrap; background: #fff; padding: 8px 10px; border-radius: 8px; border: 1px solid #e2e8f0; }
        .attendance-evidence-notes--hrd { background: #fffbeb; border-color: #fde68a; color: #78350f; border-left: 3px solid #d97706; }

        /* ========== TABLET (640px+) ========== */
        @media (min-width: 640px) {
            .attendance-search-input-wrap { flex: 1 1 240px; }
            .attendance-btn-toggle-filter,
            .attendance-btn-reset,
            .attendance-access-link { flex: 0 0 auto; }
            .attendance-filter-grid { grid-template-columns: minmax(0, 320px) auto; align-items: end; }
            .attendance-btn-apply { width: auto; }
            .att-row { grid-template-columns: repeat(5, minmax(0, 1fr)); align-items: start; }
            .att-table--readonly .att-row { grid-template-columns: repeat(4, minmax(0, 1fr)); }
            .att-td--employee { grid-column: 1 / -1; }
        }

        /* Supervisor, di bawah 1024px (kartu): seluruh kartu dapat diketuk. */
        @media (max-width: 1023px) {
            .att-table--readonly .att-row { cursor: pointer; }
        }

        /* ========== DESKTOP (1024px+): tabel master padat & jelas ========== */
        @media (min-width: 1024px) {
            .att-table-card {
                background: var(--white); border: 1px solid var(--border); border-radius: 12px;
                box-shadow: 0 1px 2px rgba(0,0,0,0.03);
            }
            .att-table-scroll { overflow: visible; }
            .att-table { display: table; width: 100%; }
            .att-table thead { display: table-header-group; }
            .att-table tbody { display: table-row-group; }
            .att-table th {
                padding: 10px 14px; text-align: left; white-space: nowrap;
                font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .04em;
                color: var(--text-muted); background: var(--gray-50); border-bottom: 1px solid var(--border);
            }
            .att-table th:first-child { border-top-left-radius: 11px; }
            .att-table th:last-child { border-top-right-radius: 11px; }
            .att-row {
                display: table-row; background: transparent; border: none; border-radius: 0; padding: 0;
            }
            .att-row:hover { background: rgba(20, 93, 160, 0.03); }
            .att-row + .att-row .att-td { border-top: 1px solid var(--border-light); }
            .att-td { display: table-cell; padding: 10px 14px; vertical-align: middle; }
            .att-td[data-label]::before { display: none; }
            .attendance-name-column { min-width: 260px; }
            .attendance-date-column { width: 110px; white-space: nowrap; }
            .attendance-time-column { width: 110px; }
            .attendance-media-column { width: 84px; text-align: center !important; }
            .attendance-action-cell { width: 64px; text-align: center !important; }

            .att-row-empty { display: table-row; border: none; }
            .att-row-empty td { display: table-cell; }

            /* Desktop: selector lebih spesifik agar mengalahkan max-width 420px inline dari komponen x-modal yang dirender setelah @stack('styles'). */
            #attendance-evidence-modal.modal-backdrop { padding: 24px; }
            #attendance-evidence-modal.modal-backdrop .modal-card { width: 100%; max-width: 1100px; max-height: calc(100vh - 48px); max-height: calc(100dvh - 48px); }
            #attendance-evidence-modal.modal-backdrop .modal-body { flex: 1 1 auto; min-height: 0; overflow-x: hidden; }
            #attendance-evidence-modal .attendance-evidence-grid { gap: 20px; }
            #attendance-evidence-modal .attendance-evidence-subgrid { gap: 14px; }
        }

        @media (max-width: 767px) {
            .attendance-evidence-grid { grid-template-columns: 1fr; gap: 14px; }
            .attendance-evidence-subgrid { grid-template-columns: 1fr; gap: 10px; }
            .attendance-evidence-photo-spacer { display: none; }
            .attendance-evidence-photo,
            .attendance-evidence-map { height: 180px; }
        }
    </style>
    @endpush

    @include('hr._master_ajax')
    <script src="{{ asset('vendor/flatpickr/4.6.13/flatpickr.min.js') }}"></script>
    <script>
        (function () {
            const ajax = MasterAjax.init({
                form: '#attendance-filter-form',
                search: '[data-attendance-live-search]',
                regions: ['[data-attendance-results]'],
                reset: '#attendance-reset',
                sync: ['#attendance-reset', '#attendance-filter-badge'],
                onUpdate() {
                    initializeAttendanceEvidenceButtons();
                    @unless($readOnly)
                    initializeAttendanceMoveButtons();
                    @endunless
                    const panel = document.getElementById('attendance-filter-panel');
                    const btn = document.querySelector('.attendance-btn-toggle-filter');
                    const isOpen = panel.style.display !== 'none';
                    btn?.classList.toggle('active', isOpen || !document.getElementById('attendance-filter-badge').hidden);
                    btn?.setAttribute('aria-expanded', String(isOpen));
                },
            });

            // Dipakai setelah koreksi berhasil: muat ulang URL aktif (filter tetap).
            window.refreshAttendanceResults = () => ajax?.refresh();
        })();

        function toggleAttendanceFilterPanel() {
            const panel = document.getElementById('attendance-filter-panel');
            const button = document.querySelector('.attendance-btn-toggle-filter');
            const badge = document.getElementById('attendance-filter-badge');

            if (panel.style.display === 'none') {
                panel.style.display = '';
                button.classList.add('active');
                button.setAttribute('aria-expanded', 'true');
            } else {
                panel.style.display = 'none';
                button.classList.toggle('active', !badge.hidden);
                button.setAttribute('aria-expanded', 'false');
            }
        }

        @unless($readOnly)
        function closeOtherAttendanceActionMenus(currentMenu = null) {
            document.querySelectorAll('details.clock-side-move[open]').forEach(function(menu) {
                if (menu !== currentMenu) menu.removeAttribute('open');
            });
        }

        document.addEventListener('toggle', function(event) {
            const menu = event.target;

            if (!(menu instanceof HTMLDetailsElement) || !menu.classList.contains('clock-side-move') || !menu.open) return;

            closeOtherAttendanceActionMenus(menu);
        }, true);

        document.addEventListener('click', function(event) {
            if (!event.target.closest('details.clock-side-move')) closeOtherAttendanceActionMenus();
        });

        function openMoveClockSideModal(url, name, source, destinationLabel, fromType, toType) {
            document.getElementById('moveClockSideForm').action = url;
            document.getElementById('moveClockSideInput').value = toType;
            document.getElementById('moveClockSideFromInput').value = fromType;
            document.getElementById('moveClockSideUserName').innerText = name;
            document.getElementById('moveClockSideSource').innerText = source;
            document.getElementById('moveClockSideDestination').innerText = destinationLabel;
            closeOtherAttendanceActionMenus();
            document.getElementById('moveClockSideModal').style.display = 'flex';
            document.body.style.overflow = 'hidden';
        }

        const scheduleSnapshotState = { saveUrl: '', payload: null };

        const scheduleSnapshotMonths = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

        function scheduleSnapshotDate(isoDate) {
            const [year, month, day] = String(isoDate).split('-').map(Number);
            return `${day} ${scheduleSnapshotMonths[month - 1]} ${year}`;
        }

        function scheduleSnapshotLine(label, value) {
            const row = document.createElement('div');
            const strong = document.createElement('strong');
            strong.textContent = label + ': ';
            row.append(strong, document.createTextNode(value));
            return row;
        }

        function scheduleSnapshotBlock(title, lines) {
            const block = document.createElement('section');
            block.style.cssText = 'margin-top:10px; padding:10px; border:1px solid #e2e8f0; border-radius:8px;';
            const heading = document.createElement('h4');
            heading.style.cssText = 'margin:0 0 4px; font-size:13px;';
            heading.textContent = title;
            block.append(heading, ...lines);
            return block;
        }

        function scheduleSnapshotDescribe(d) {
            const zone = d.is_wita === null ? 'zona waktu belum tercatat' : (d.is_wita ? 'WITA' : 'WIB');
            const lines = [
                scheduleSnapshotLine('Shift', d.shift || '-'),
                scheduleSnapshotLine('Jam', d.start && d.end ? `${d.start}–${d.end} ${zone}` : `belum tercatat (${zone})`),
            ];
            if (d.is_overnight === true) lines.push(scheduleSnapshotLine('Keterangan', 'Selesai pada hari berikutnya'));
            if (d.is_holiday === true) lines.push(scheduleSnapshotLine('Keterangan', 'Hari libur'));
            if (d.is_holiday === null) lines.push(scheduleSnapshotLine('Keterangan', 'Status libur belum tercatat'));
            return lines;
        }

        function scheduleSnapshotMessage(text) {
            const box = document.getElementById('scheduleSnapshotError');
            box.textContent = text || '';
            box.style.display = text ? 'block' : 'none';
        }

        const scheduleSnapshotValue = v => v === null || v === undefined ? '' : (v === true ? '1' : (v === false ? '0' : String(v)));

        function fillScheduleSnapshotForm(form) {
            document.getElementById('scheduleSnapshotStart').value = form.start_time || '';
            document.getElementById('scheduleSnapshotEnd').value = form.end_time || '';
            document.getElementById('scheduleSnapshotWita').value = scheduleSnapshotValue(form.is_wita);
            document.getElementById('scheduleSnapshotOvernight').value = scheduleSnapshotValue(form.is_overnight);
            document.getElementById('scheduleSnapshotHoliday').value = scheduleSnapshotValue(form.is_holiday);
            document.getElementById('scheduleSnapshotShiftName').value = form.shift_name || '';
        }

        function renderScheduleSnapshotWorkSchedule(schedule) {
            const box = document.getElementById('scheduleSnapshotWorkSchedule');
            box.replaceChildren();
            const title = document.createElement('strong');
            title.textContent = 'Jadwal Kerja';
            box.append(title);

            if (!schedule) {
                const none = document.createElement('p');
                none.style.margin = '4px 0 0';
                none.textContent = 'Belum ada Jadwal Kerja untuk tanggal ini. Isi manual.';
                box.append(none);
                return;
            }

            const zone = schedule.is_wita ? 'WITA' : 'WIB';
            const lines = [
                scheduleSnapshotLine('Shift', schedule.shift_name || '-'),
                scheduleSnapshotLine('Jam', schedule.start_time && schedule.end_time ? `${schedule.start_time}–${schedule.end_time} ${zone}` : `belum tercatat (${zone})`),
            ];
            if (schedule.is_overnight) lines.push(scheduleSnapshotLine('Keterangan', 'Selesai pada hari berikutnya'));
            if (schedule.is_holiday) lines.push(scheduleSnapshotLine('Keterangan', 'Hari libur'));
            if (schedule.group) lines.push(scheduleSnapshotLine('Kelompok', schedule.group));
            const hint = document.createElement('p');
            hint.style.cssText = 'color:#64748b; margin:4px 0 6px;';
            hint.textContent = 'Hanya mengisi form; belum disimpan.';
            const use = document.createElement('button');
            use.type = 'button';
            use.className = 'modal-btn modal-btn-secondary';
            use.textContent = 'Gunakan Jadwal Kerja';
            use.addEventListener('click', function() {
                fillScheduleSnapshotForm({ start_time: schedule.start_time, end_time: schedule.end_time, is_wita: schedule.is_wita, is_overnight: schedule.is_overnight, is_holiday: schedule.is_holiday, shift_name: schedule.shift_name });
                document.getElementById('scheduleSnapshotSourceId').value = schedule.id;
                document.getElementById('scheduleSnapshotSourceFingerprint').value = schedule.fingerprint;
            });
            box.append(...lines, hint, use);
        }

        function renderScheduleSnapshot(data) {
            const body = document.getElementById('scheduleSnapshotBody');
            body.replaceChildren();
            body.append(scheduleSnapshotLine('Karyawan', data.employee || '-'), scheduleSnapshotLine('Tanggal kerja', scheduleSnapshotDate(data.work_date)));

            const typeLabel = type => type === 'CLOCK_IN' ? 'Masuk' : 'Pulang';
            const summary = data.events.map(event => `${typeLabel(event.type)} ${event.time}`);
            const joined = summary.length > 1 ? `${summary.slice(0, -1).join(', ')} dan ${summary[summary.length - 1]}` : summary[0];
            const scope = document.createElement('p');
            scope.style.margin = '6px 0 0';
            scope.textContent = `Berlaku untuk ${data.events.length} log: ${joined}`;
            body.append(scope);

            const keys = new Set(data.events.map(event => JSON.stringify(event.snapshot)));
            if (keys.size === 1) {
                body.append(scheduleSnapshotBlock('Jadwal saat ini', scheduleSnapshotDescribe(data.events[0].snapshot)));
            } else {
                const lines = [];
                data.events.forEach(function(event) {
                    const title = document.createElement('div');
                    title.style.cssText = 'margin-top:6px; font-weight:700;';
                    title.textContent = `${typeLabel(event.type)} ${event.time}`;
                    lines.push(title, ...scheduleSnapshotDescribe(event.snapshot));
                });
                const warn = document.createElement('p');
                warn.style.cssText = 'color:#b45309; margin:0 0 4px;';
                warn.textContent = 'Jadwal tiap log berbeda. Isian berlaku untuk semua log.';
                body.append(scheduleSnapshotBlock('Jadwal saat ini', [warn, ...lines]));
            }

            const note = document.createElement('p');
            note.style.cssText = 'color:#64748b; margin:10px 0 0;';
            note.textContent = 'Jam absen, bukti, dan approval tidak berubah. Isian menjadi acuan report.';
            body.append(note);

            fillScheduleSnapshotForm(data.form);
            document.getElementById('scheduleSnapshotSourceId').value = '';
            document.getElementById('scheduleSnapshotSourceFingerprint').value = '';
            renderScheduleSnapshotWorkSchedule(data.schedule);

            scheduleSnapshotMessage('');
            document.getElementById('scheduleSnapshotSubmit').disabled = false;
        }

        async function openScheduleSnapshotModal(url, saveUrl) {
            scheduleSnapshotState.saveUrl = saveUrl;
            scheduleSnapshotState.payload = null;
            document.getElementById('scheduleSnapshotReason').value = '';
            document.getElementById('scheduleSnapshotSubmit').disabled = true;
            document.getElementById('scheduleSnapshotBody').textContent = 'Memuat…';
            document.getElementById('scheduleSnapshotWorkSchedule').replaceChildren();
            scheduleSnapshotMessage('');
            closeOtherAttendanceActionMenus();
            document.getElementById('scheduleSnapshotModal').style.display = 'flex';
            document.body.style.overflow = 'hidden';

            try {
                const response = await fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
                if (!response.ok) throw new Error('Gagal memuat data snapshot jadwal.');
                scheduleSnapshotState.payload = await response.json();
                renderScheduleSnapshot(scheduleSnapshotState.payload);
            } catch (error) {
                document.getElementById('scheduleSnapshotBody').textContent = '';
                scheduleSnapshotMessage(error.message || 'Gagal memuat data snapshot jadwal.');
            }
        }

        function initializeAttendanceSnapshotButtons() {
            document.querySelectorAll('[data-attendance-snapshot]').forEach(function(button) {
                if (button.dataset.attendanceSnapshotInitialized) return;

                button.dataset.attendanceSnapshotInitialized = 'true';
                button.addEventListener('click', function() {
                    openScheduleSnapshotModal(this.dataset.attendanceSnapshotUrl, this.dataset.attendanceSnapshotSaveUrl);
                });
            });
        }

        function initializeAttendanceMoveButtons() {
            initializeAttendanceSnapshotButtons();
            document.querySelectorAll('[data-attendance-move]').forEach(function(button) {
                if (button.dataset.attendanceMoveInitialized) return;

                button.dataset.attendanceMoveInitialized = 'true';
                button.addEventListener('click', function() {
                    openMoveClockSideModal(
                        this.dataset.attendanceMoveUrl,
                        this.dataset.attendanceMoveName,
                        this.dataset.attendanceMoveSource,
                        this.dataset.attendanceMoveDestination,
                        this.dataset.attendanceMoveFrom,
                        this.dataset.attendanceMoveTo,
                    );
                });
            });
        }
        @endunless

        function openAttendanceEvidence(source) {
            document.getElementById('attendance-evidence-name').textContent = source.dataset.attendanceEvidenceName;
            document.getElementById('attendance-evidence-date').textContent = source.dataset.attendanceEvidenceDate;

            ['in', 'out'].forEach(function(side) {
                const key = `attendanceEvidence${side === 'in' ? 'In' : 'Out'}`;
                renderAttendanceEvidenceEntries(side, JSON.parse(source.dataset[key] || '[]'));
            });

            @unless($readOnly)
            closeOtherAttendanceActionMenus();
            @endunless
            document.getElementById('attendance-evidence-modal').style.display = 'flex';
            document.body.style.overflow = 'hidden';
        }

        function initializeAttendanceEvidenceButtons() {
            document.querySelectorAll('[data-attendance-evidence]').forEach(function(button) {
                if (button.dataset.attendanceEvidenceInitialized) return;

                button.dataset.attendanceEvidenceInitialized = 'true';
                button.addEventListener('click', function() {
                    openAttendanceEvidence(this.closest('[data-attendance-card]') ?? this);
                });
            });
        }

        @if($readOnly)
        // Mobile: ketukan di mana saja pada kartu membuka modal Bukti. Delegasi di document agar tetap
        // berfungsi setelah daftar dimuat ulang; tombol/tautan di dalam kartu menangani kliknya sendiri.
        document.addEventListener('click', function(event) {
            const card = event.target.closest('[data-attendance-card]');
            if (!card || event.target.closest('a, button, summary') || !window.matchMedia('(max-width: 1023px)').matches) return;

            openAttendanceEvidence(card);
        });
        @endif

        function renderAttendanceEvidenceEntries(side, entries) {
            const list = document.getElementById(`attendance-evidence-${side}-list`);
            list.replaceChildren();

            if (!entries.length) {
                const empty = document.createElement('p');
                empty.className = 'attendance-evidence-empty';
                empty.textContent = 'Belum ada data absensi.';
                list.append(empty);

                return;
            }

            entries.forEach(function(entry) {
                const wrapper = document.createElement('section');
                wrapper.className = 'attendance-evidence-entry';
                const time = document.createElement('p');
                time.className = 'attendance-evidence-entry-time';
                const type = entry.type === 'DINAS_LUAR' ? 'Dinas Luar' : (entry.is_flexible ? 'Fleksibel' : '');
                time.textContent = `${entry.time} · ${entry.date}${type ? ` · ${type}` : ''}`;
                const evidence = document.createElement('div');
                evidence.className = 'attendance-evidence-subgrid';

                const photo = document.createElement('section');
                photo.className = 'attendance-evidence-block';
                const photoTitle = document.createElement('h5');
                photoTitle.textContent = 'Foto';
                photo.append(photoTitle);
                if (entry.photo) {
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.className = 'attendance-evidence-photo-btn';
                    button.dataset.imageViewerSrc = entry.photo;
                    button.dataset.imageViewerAlt = `Foto ${side === 'in' ? 'Clock In' : 'Clock Out'} ${entry.date} ${entry.time}`;
                    button.setAttribute('aria-label', 'Perbesar foto kehadiran');
                    const image = document.createElement('img');
                    image.className = 'attendance-evidence-photo';
                    image.src = entry.photo;
                    image.alt = 'Foto kehadiran';
                    // Foto gagal dimuat: modal tetap menampilkan detail lain.
                    image.addEventListener('error', function() {
                        const missing = document.createElement('p');
                        missing.className = 'attendance-evidence-empty';
                        missing.textContent = 'Foto tidak tersedia.';
                        button.replaceWith(missing);
                    });
                    button.append(image);
                    const hint = document.createElement('span');
                    hint.className = 'attendance-evidence-photo-hint';
                    hint.textContent = 'Ketuk untuk perbesar';
                    button.append(hint);
                    photo.append(button);
                } else {
                    const empty = document.createElement('p');
                    empty.className = 'attendance-evidence-empty';
                    empty.textContent = 'Foto tidak tersedia.';
                    photo.append(empty);
                }

                const location = document.createElement('section');
                location.className = 'attendance-evidence-block';
                const locationTitle = document.createElement('h5');
                locationTitle.textContent = 'Lokasi';
                location.append(locationTitle);
                if (entry.latitude !== '' && entry.longitude !== '') {
                    const coordinates = `${entry.latitude}, ${entry.longitude}`;
                    const label = document.createElement('p');
                    label.className = 'attendance-evidence-coordinates';
                    label.textContent = coordinates;
                    const link = document.createElement('a');
                    link.className = 'evidence-maps-button';
                    link.href = `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(coordinates)}`;
                    link.target = '_blank';
                    link.rel = 'noopener noreferrer';
                    link.textContent = 'Buka di Google Maps';
                    label.append(' ', link);
                    const spacer = label.cloneNode(true);
                    spacer.classList.add('attendance-evidence-photo-spacer');
                    spacer.setAttribute('aria-hidden', 'true');
                    spacer.setAttribute('inert', '');
                    spacer.querySelector('a').removeAttribute('href');
                    photoTitle.after(spacer);
                    const map = document.createElement('iframe');
                    map.className = 'attendance-evidence-map';
                    map.title = 'Peta lokasi kehadiran';
                    map.loading = 'lazy';
                    map.referrerPolicy = 'no-referrer-when-downgrade';
                    map.src = `https://www.google.com/maps?q=${encodeURIComponent(coordinates)}&z=16&output=embed`;
                    location.append(label, map);
                } else {
                    const empty = document.createElement('p');
                    empty.className = 'attendance-evidence-empty';
                    empty.textContent = 'Lokasi tidak tersedia.';
                    location.append(empty);
                }

                evidence.append(photo, location);
                wrapper.append(time);
                if (entry.is_flexible || entry.notes) {
                    const notes = document.createElement('p');
                    notes.className = 'attendance-evidence-notes';
                    notes.textContent = `Alasan: ${entry.notes || '-'}`;
                    wrapper.append(notes);
                }
                if (entry.hrd_note) {
                    const notes = document.createElement('p');
                    notes.className = 'attendance-evidence-notes attendance-evidence-notes--hrd';
                    notes.textContent = `Catatan HRD: ${entry.hrd_note}`;
                    wrapper.append(notes);
                }
                wrapper.append(evidence);
                list.append(wrapper);
            });
        }

        document.addEventListener('DOMContentLoaded', function() {
            // --- Flatpickr Logic ---
            const rangeInput = document.getElementById('date_range');
            const startHidden = document.getElementById('date_start');
            const endHidden = document.getElementById('date_end');

            if (typeof flatpickr === 'function' && rangeInput) {
                flatpickr(rangeInput, {
                    mode: "range",
                    dateFormat: "Y-m-d",
                    allowInput: true,
                    onChange: function(selectedDates) {
                        if (!selectedDates.length) {
                            startHidden.value = "";
                            endHidden.value = "";
                            return;
                        }
                        startHidden.value = flatpickr.formatDate(selectedDates[0], "Y-m-d");
                        endHidden.value = flatpickr.formatDate(selectedDates[selectedDates.length - 1], "Y-m-d");
                    }
                });
            }

            initializeAttendanceEvidenceButtons();
            @unless($readOnly)
            initializeAttendanceMoveButtons();

            document.getElementById('scheduleSnapshotForm')?.addEventListener('submit', async function(event) {
                event.preventDefault();

                const payload = scheduleSnapshotState.payload;
                const submitButton = document.getElementById('scheduleSnapshotSubmit');
                if (!payload || submitButton.disabled) return;
                submitButton.disabled = true;
                scheduleSnapshotMessage('');
                let status = 0;

                try {
                    const body = new FormData(event.target);
                    body.set('fingerprint', payload.fingerprint);
                    payload.event_ids.forEach(id => body.append('event_ids[]', id));

                    const response = await fetch(scheduleSnapshotState.saveUrl, {
                        method: 'POST',
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        body,
                    });
                    status = response.status;
                    const result = await response.json().catch(() => ({}));
                    if (!response.ok) throw new Error(result.message || Object.values(result.errors || {}).flat()[0] || 'Koreksi snapshot jadwal gagal.');

                    document.getElementById('scheduleSnapshotModal').style.display = 'none';
                    document.body.style.overflow = '';
                    await window.refreshAttendanceResults?.();
                } catch (error) {
                    scheduleSnapshotMessage(error.message || 'Koreksi snapshot jadwal gagal.');
                    // 409 = modal basi: tetap nonaktif sampai HR memuat ulang.
                    submitButton.disabled = status === 409;
                }
            });

            const moveForm = document.getElementById('moveClockSideForm');
            moveForm?.addEventListener('submit', async function(event) {
                event.preventDefault();

                const submitButton = moveForm.querySelector('button[type="submit"]');
                submitButton.disabled = true;

                try {
                    const response = await fetch(moveForm.action, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: new FormData(moveForm),
                    });
                    const payload = await response.json();
                    if (!response.ok) throw new Error(payload.message || 'Perubahan tipe event gagal.');

                    document.getElementById('moveClockSideModal').style.display = 'none';
                    document.body.style.overflow = '';
                    await window.refreshAttendanceResults?.();
                } catch (error) {
                    window.logAttendanceMessage?.(error.message || 'Perubahan tipe event gagal.');
                    window.alert(error.message || 'Perubahan tipe event gagal.');
                } finally {
                    submitButton.disabled = false;
                }
            });
            @endunless
        });
    </script>

</x-app>
