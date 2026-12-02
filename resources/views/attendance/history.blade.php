<x-app title="Riwayat Absensi">
    <x-slot name="header">
        <div class="section-header-inline">
            <div class="section-icon icon-navy">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <div>
                <h1 class="section-title">Riwayat Absensi</h1>
                <p class="section-subtitle">Catatan riwayat kehadiran harian Anda</p>
            </div>
        </div>
    </x-slot>

    @php
        $rangeLabel = $filter['error'] === null
            ? $filter['start']->translatedFormat('j M Y')
                .($filter['start']->isSameDay($filter['end']) ? '' : ' – '.$filter['end']->translatedFormat('j M Y'))
            : null;

        $totalDays = $sessions->count();
        $completeDays = $sessions->filter(
            fn ($s) => $s->clock_ins->isNotEmpty()
                && $s->clock_outs->isNotEmpty()
                && ! $s->has_rejected
                && ! $s->has_pending
        )->count();
        $attentionDays = max(0, $totalDays - $completeDays);
    @endphp

    <div class="ah-page">
        {{-- Top Action Bar --}}
        <div class="ah-top-bar">
            <div class="ah-period-pill" aria-live="polite">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
                @if($rangeLabel)
                    <span>{{ $rangeLabel }}</span>
                @else
                    <span>Filter tanggal belum valid</span>
                @endif
            </div>

            <a href="{{ route('attendance.dashboard') }}" class="ah-btn-back">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                <span>Kembali ke Presensi</span>
            </a>
        </div>

        {{-- Filter Periode / Rentang Tanggal --}}
        @include('attendance.partials.history-filter')

        {{-- Ringkasan & Daftar Riwayat --}}
        @if($filter['error'] === null)
            @if($totalDays > 0)
                <section class="ah-summary" aria-label="Ringkasan Kehadiran">
                    <div class="ah-summary-item">
                        <span class="ah-summary-label">Total Tercatat</span>
                        <strong class="ah-summary-value">{{ $totalDays }} <span class="ah-summary-unit">hari</span></strong>
                    </div>
                    <div class="ah-summary-item">
                        <span class="ah-summary-label">Absen Lengkap</span>
                        <strong class="ah-summary-value ah-summary-value--success">{{ $completeDays }} <span class="ah-summary-unit">hari</span></strong>
                    </div>
                    <div class="ah-summary-item ah-summary-item--wide">
                        <span class="ah-summary-label">Perlu Perhatian</span>
                        <strong class="ah-summary-value {{ $attentionDays > 0 ? 'ah-summary-value--warning' : '' }}">{{ $attentionDays }} <span class="ah-summary-unit">hari</span></strong>
                    </div>
                </section>
            @endif

            <section class="ah-section" aria-label="Daftar Riwayat Absensi">
                <div class="ah-section-head">
                    <h2 class="ah-section-heading">Catatan Kehadiran</h2>
                    <span class="ah-count-pill">{{ $totalDays }} hari</span>
                </div>

                @if($sessions->isEmpty())
                    <div class="ah-empty">
                        <div class="ah-empty-icon" aria-hidden="true">
                            <svg width="28" height="28" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                        </div>
                        <h3 class="ah-empty-title">Belum Ada Riwayat Absensi</h3>
                        <p class="ah-empty-desc">Tidak ditemukan catatan absensi pada rentang tanggal yang dipilih.</p>
                        @unless($isDefaultFilter)
                            <a href="{{ route('attendance.history') }}" class="ah-empty-btn">Lihat Periode Berjalan</a>
                        @endunless
                    </div>
                @else
                    <div class="ah-list">
                        @foreach($sessions as $session)
                            @include('attendance.partials.history-session-card', ['session' => $session])
                        @endforeach
                    </div>
                @endif
            </section>
        @endif
    </div>

    {{-- Modal Bukti Kehadiran (mengikuti modal /hr/attendances) --}}
    @include('attendance.partials.history-modal')

    {{-- Penampil foto layar penuh (zoom & geser) --}}
    <x-image-viewer />

    @include('attendance.partials.history-styles')
    @include('attendance.partials.history-scripts')
</x-app>
