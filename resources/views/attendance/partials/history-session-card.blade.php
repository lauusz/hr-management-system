{{--
    Kartu satu hari kerja pada halaman Riwayat Absensi.
    @param object $session  Hasil AttendanceHistoryService::getHistory()
--}}
@php
    $sessionKey = $session->work_date->format('Ymd');
    $shortDate = $session->work_date->format('d/m/y');
    $inEvents = $session->clock_ins;
    $outEvents = $session->clock_outs;
    $inFirst = $inEvents->first();
    $outLast = $outEvents->last();

    $isDinasLuar = ($inFirst?->type === 'DINAS_LUAR') || ($outLast?->type === 'DINAS_LUAR');
    $isFlexible = (bool) ($inFirst?->is_flexible || $outLast?->is_flexible);

    [$typeLabel, $typeClass] = match (true) {
        $isDinasLuar => ['Dinas Luar', 'ah-type--remote'],
        $isFlexible => ['Fleksibel', 'ah-type--flexible'],
        default => ['Di Kantor', 'ah-type--office'],
    };

    [$statusLabel, $statusClass] = match (true) {
        $session->has_rejected => ['Ada yang Ditolak', 'ah-status--error'],
        $session->has_pending => ['Menunggu Persetujuan', 'ah-status--warning'],
        $inEvents->isEmpty() => ['Tanpa Absen Masuk', 'ah-status--gray'],
        $outEvents->isEmpty() => ['Belum Absen Pulang', 'ah-status--gray'],
        default => ['Lengkap', 'ah-status--success'],
    };

    $workMinutes = ($inFirst && $outLast)
        ? (int) abs($inFirst->occurred_at->diffInMinutes($outLast->occurred_at))
        : null;
    $workDurationText = $workMinutes !== null
        ? trim((intdiv($workMinutes, 60) > 0 ? intdiv($workMinutes, 60).' jam ' : '').($workMinutes % 60).' menit')
        : null;
    $titleId = 'ah-session-'.$sessionKey;
@endphp

<article class="ah-card" aria-labelledby="{{ $titleId }}">
    {{-- Header: Date chip + Full Date + Type & Status --}}
    <div class="ah-card-head">
        <div class="ah-card-head-left">
            <div class="ah-date-chip" aria-hidden="true">
                <span class="ah-date-day">{{ $session->work_date->format('d') }}</span>
                <span class="ah-date-month">{{ $session->work_date->translatedFormat('M') }}</span>
            </div>
            <div class="ah-card-title-wrap">
                <h3 id="{{ $titleId }}" class="ah-card-date">
                    {{ $session->work_date->translatedFormat('l, j F Y') }}
                </h3>
                <div class="ah-card-sub">
                    <span class="ah-type {{ $typeClass }}">{{ $typeLabel }}</span>
                    <span class="ah-shift-inline" title="{{ $session->shift_name }}">
                        Shift {{ $session->shift_name }}@if($session->work_schedule !== '-') · {{ $session->work_schedule }}@endif
                    </span>
                </div>
            </div>
        </div>

        <span class="ah-status {{ $statusClass }}">
            <span class="ah-status-dot" aria-hidden="true"></span>
            {{ $statusLabel }}
        </span>
    </div>

    {{-- Body: Absen Masuk & Absen Pulang --}}
    <div class="ah-points">
        @include('attendance.partials.history-endpoint', ['events' => $inEvents, 'kind' => 'in', 'sessionKey' => $sessionKey])
        @include('attendance.partials.history-endpoint', ['events' => $outEvents, 'kind' => 'out', 'sessionKey' => $sessionKey])
    </div>

    {{-- Catatan Alasan & Catatan HRD --}}
    @if($session->user_notes->isNotEmpty() || $session->hrd_notes->isNotEmpty())
        <div class="ah-notes">
            @foreach($session->user_notes as $note)
                <div class="ah-note">
                    <strong>Keterangan Anda</strong>
                    <p>{{ $note }}</p>
                </div>
            @endforeach
            @foreach($session->hrd_notes as $hrdNote)
                <div class="ah-note ah-note--hrd">
                    <strong>Catatan dari HRD</strong>
                    <p>{{ $hrdNote }}</p>
                </div>
            @endforeach
        </div>
    @endif

    {{-- Footer: Lama Kerja & Tombol Bukti --}}
    <div class="ah-card-footer">
        <div class="ah-card-footer-info">
            @if($workDurationText)
                <span class="ah-duration-chip">
                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    Lama kerja {{ $workDurationText }}
                </span>
            @else
                <span class="ah-footer-muted">{{ $shortDate }}</span>
            @endif
        </div>

        <button type="button"
            class="ah-btn-evidence"
            data-open-evidence="{{ $sessionKey }}"
            data-focus-side="in"
            aria-label="Lihat bukti kehadiran tanggal {{ $shortDate }}">
            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
            </svg>
            <span>Lihat Bukti</span>
        </button>
    </div>

    {{-- Template HTML Pre-Rendered untuk Modal Bukti Kehadiran (Sesuai Modal /hr/attendances) --}}
    <template id="evidence-template-{{ $sessionKey }}" data-date="{{ $shortDate }}">
        <div class="attendance-evidence-grid">
            {{-- PANEL CLOCK IN --}}
            <section class="attendance-evidence-panel" id="evidence-panel-in-{{ $sessionKey }}">
                <h4>CLOCK IN</h4>
                <div class="attendance-evidence-list">
                    @forelse($inEvents as $event)
                        @php
                            $typeText = $event->type === 'DINAS_LUAR' ? 'Dinas Luar' : ($event->is_flexible ? 'Fleksibel' : null);
                            $hasCoords = $event->latitude !== null && $event->longitude !== null;
                            $coords = $hasCoords ? $event->latitude.', '.$event->longitude : null;
                            $hasPhoto = $event->photo && ! $event->photo_deleted_at;
                            $photoUrl = $hasPhoto ? asset('storage/'.$event->photo) : null;
                        @endphp
                        <section class="attendance-evidence-entry">
                            <p class="attendance-evidence-entry-time">
                                {{ $event->local_occurred_at->format('H:i') }} · {{ $event->local_occurred_at->format('d/m/y') }}@if($typeText) · {{ $typeText }}@endif
                            </p>
                            @if($event->notes)
                                <p class="attendance-evidence-notes">Alasan: {{ $event->notes }}</p>
                            @endif
                            @if($event->hrd_note)
                                <p class="attendance-evidence-notes attendance-evidence-notes--hrd">Catatan HRD: {{ $event->hrd_note }}</p>
                            @endif

                            <div class="attendance-evidence-subgrid">
                                <section class="attendance-evidence-block">
                                    <h5>FOTO</h5>
                                    @if($hasCoords)
                                        <p class="attendance-evidence-coordinates attendance-evidence-photo-spacer" aria-hidden="true">{{ $coords }}</p>
                                    @endif
                                    @if($hasPhoto)
                                        <button type="button"
                                            class="attendance-evidence-photo-btn"
                                            data-image-viewer-src="{{ $photoUrl }}"
                                            data-image-viewer-alt="Foto Clock In {{ $event->local_occurred_at->format('d/m/y H:i') }}"
                                            aria-label="Perbesar foto Clock In">
                                            <img class="attendance-evidence-photo" src="{{ $photoUrl }}" alt="Foto Clock In" loading="lazy">
                                            <span class="attendance-evidence-photo-hint">Ketuk untuk perbesar</span>
                                        </button>
                                    @else
                                        <p class="attendance-evidence-empty">Foto tidak tersedia.</p>
                                    @endif
                                </section>

                                <section class="attendance-evidence-block">
                                    <h5>LOKASI</h5>
                                    @if($hasCoords)
                                        <p class="attendance-evidence-coordinates">{{ $coords }}</p>
                                        <iframe class="attendance-evidence-map"
                                            title="Peta lokasi Clock In"
                                            loading="lazy"
                                            referrerpolicy="no-referrer-when-downgrade"
                                            data-src="https://www.google.com/maps?q={{ urlencode($coords) }}&z=16&output=embed"></iframe>
                                    @else
                                        <p class="attendance-evidence-empty">Lokasi tidak tersedia.</p>
                                    @endif
                                </section>
                            </div>
                        </section>
                    @empty
                        <p class="attendance-evidence-empty">Belum ada data absensi.</p>
                    @endforelse
                </div>
            </section>

            {{-- PANEL CLOCK OUT --}}
            <section class="attendance-evidence-panel" id="evidence-panel-out-{{ $sessionKey }}">
                <h4>CLOCK OUT</h4>
                <div class="attendance-evidence-list">
                    @forelse($outEvents as $event)
                        @php
                            $typeText = $event->type === 'DINAS_LUAR' ? 'Dinas Luar' : ($event->is_flexible ? 'Fleksibel' : null);
                            $hasCoords = $event->latitude !== null && $event->longitude !== null;
                            $coords = $hasCoords ? $event->latitude.', '.$event->longitude : null;
                            $hasPhoto = $event->photo && ! $event->photo_deleted_at;
                            $photoUrl = $hasPhoto ? asset('storage/'.$event->photo) : null;
                        @endphp
                        <section class="attendance-evidence-entry">
                            <p class="attendance-evidence-entry-time">
                                {{ $event->local_occurred_at->format('H:i') }} · {{ $event->local_occurred_at->format('d/m/y') }}@if($typeText) · {{ $typeText }}@endif
                            </p>
                            @if($event->notes)
                                <p class="attendance-evidence-notes">Alasan: {{ $event->notes }}</p>
                            @endif
                            @if($event->hrd_note)
                                <p class="attendance-evidence-notes attendance-evidence-notes--hrd">Catatan HRD: {{ $event->hrd_note }}</p>
                            @endif

                            <div class="attendance-evidence-subgrid">
                                <section class="attendance-evidence-block">
                                    <h5>FOTO</h5>
                                    @if($hasCoords)
                                        <p class="attendance-evidence-coordinates attendance-evidence-photo-spacer" aria-hidden="true">{{ $coords }}</p>
                                    @endif
                                    @if($hasPhoto)
                                        <button type="button"
                                            class="attendance-evidence-photo-btn"
                                            data-image-viewer-src="{{ $photoUrl }}"
                                            data-image-viewer-alt="Foto Clock Out {{ $event->local_occurred_at->format('d/m/y H:i') }}"
                                            aria-label="Perbesar foto Clock Out">
                                            <img class="attendance-evidence-photo" src="{{ $photoUrl }}" alt="Foto Clock Out" loading="lazy">
                                            <span class="attendance-evidence-photo-hint">Ketuk untuk perbesar</span>
                                        </button>
                                    @else
                                        <p class="attendance-evidence-empty">Foto tidak tersedia.</p>
                                    @endif
                                </section>

                                <section class="attendance-evidence-block">
                                    <h5>LOKASI</h5>
                                    @if($hasCoords)
                                        <p class="attendance-evidence-coordinates">{{ $coords }}</p>
                                        <iframe class="attendance-evidence-map"
                                            title="Peta lokasi Clock Out"
                                            loading="lazy"
                                            referrerpolicy="no-referrer-when-downgrade"
                                            data-src="https://www.google.com/maps?q={{ urlencode($coords) }}&z=16&output=embed"></iframe>
                                    @else
                                        <p class="attendance-evidence-empty">Lokasi tidak tersedia.</p>
                                    @endif
                                </section>
                            </div>
                        </section>
                    @empty
                        <p class="attendance-evidence-empty">Belum ada data absensi.</p>
                    @endforelse
                </div>
            </section>
        </div>
    </template>
</article>
