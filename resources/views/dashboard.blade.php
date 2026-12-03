<x-app title="Dashboard">
  <div class="dashboard">

    @php
      $roleItemCount = 0;
      if (auth()->user()->isSupervisor() || auth()->user()->isManager()) $roleItemCount++;
      if (auth()->user()->isHR()) $roleItemCount += 8;
      if (auth()->user()->isManager() && !auth()->user()->isHR()) $roleItemCount++;
      $masaKerja = auth()->user()->profile?->masa_kerja ?? '-';
      $heroDivision = auth()->user()->division?->name ?? 'Tanpa Divisi';
      $receivedAssets = $receivedAssets ?? collect();
      $assetConditionLabels = [
        'GOOD' => 'Baik',
        'NEED_REPAIR' => 'Perlu Service',
        'DAMAGED' => 'Rusak',
      ];
      $latestAttendanceEvent = $latestAttendanceEvent ?? null;
      $todayAttendanceEvents = $todayAttendanceEvents ?? collect();
      $isAttendanceCooldownActive = $latestAttendanceEvent?->occurred_at->gt(now()->subMinutes(5));
      $cooldownLabel = $latestAttendanceEvent?->event_type === App\Models\AttendanceEvent::CLOCK_IN ? 'Clock In' : 'Clock Out';
      $cooldownMessage = $latestAttendanceEvent ? "Anda sudah {$cooldownLabel} pada pukul {$latestAttendanceEvent->local_occurred_at->format('H:i')}." : null;
      $hour = now()->hour;
      $greeting = $hour < 12 ? 'Selamat Pagi' : ($hour < 15 ? 'Selamat Siang' : ($hour < 18 ? 'Selamat Sore' : 'Selamat Malam'));
    @endphp

    {{-- ============================================ --}}
    {{-- HERO & RINGKASAN PROFIL                      --}}
    {{-- ============================================ --}}
    <div class="dash-hero-group">
      <div class="hero">
        <div class="hero-content">
          <div class="hero-top">
            <div class="hero-greeting">
              <span class="hero-salute">{{ $greeting }},</span>
              <span class="hero-name">{{ auth()->user()->name }}</span>
            </div>
            <span class="hero-role-badge">{{ $heroDivision }}</span>
          </div>
          <div class="hero-date">
            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
            </svg>
            <span>{{ now()->translatedFormat('l, j F Y') }}</span>
          </div>
        </div>
      </div>

      <div class="summary-bar">
        <div class="summary-item">
          <div class="summary-icon icon-navy" aria-hidden="true">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
            </svg>
          </div>
          <div class="summary-meta">
            <div class="summary-label">Sisa Cuti</div>
            <div class="summary-value">
              {{ rtrim(rtrim(sprintf('%.1f', auth()->user()->leave_balance ?? 0), '0'), '.') }}
              <span class="summary-unit">hari</span>
            </div>
          </div>
        </div>

        <div class="summary-item">
          <div class="summary-icon icon-teal" aria-hidden="true">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
            </svg>
          </div>
          <div class="summary-meta">
            <div class="summary-label">Divisi</div>
            <div class="summary-value">{{ auth()->user()->division?->name ?? '-' }}</div>
          </div>
        </div>

        <div class="summary-item summary-item--mobile-wide">
          <div class="summary-icon icon-blue" aria-hidden="true">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
            </svg>
          </div>
          <div class="summary-meta">
            <div class="summary-label">Masa Kerja</div>
            <div class="summary-value">{{ $masaKerja }}</div>
          </div>
        </div>
      </div>
    </div>

    {{-- ============================================ --}}
    {{-- PRESENSI HARI INI                            --}}
    {{-- ============================================ --}}
    <section class="dash-section attendance-section">
      @php
        $actionState = $actionState ?? ['mode' => 'fallback', 'enabled' => true, 'action' => null, 'label' => '', 'hint' => null, 'change_at' => null];
        $dashAction = $actionState['mode'] === 'fallback' ? 'open' : $actionState['action'];
        $dashCooldownAttrs = $isAttendanceCooldownActive && $dashAction && $dashAction !== 'clock_in' && empty($actionState['reclock_out'])
          ? 'data-attendance-cooldown data-attendance-cooldown-until="'.e($latestAttendanceEvent->occurred_at->copy()->addMinutes(5)->toIso8601String()).'" data-attendance-cooldown-message="'.e($cooldownMessage).'"'
          : '';
        $clockInTime = $actionState['clock_in_time'] ?? null;
        $clockOutTime = $actionState['clock_out_time'] ?? null;
      @endphp

      <div class="attendance-card">
        <div class="attendance-head">
          <div>
            <h2 class="section-title">ABSEN</h2>
            <p class="section-subtitle">Catat kehadiran hari ini</p>
          </div>
          <p class="attendance-schedule">
            <span>Jadwal kerja:</span>
            <strong>{{ $actionState['schedule_text'] ?? 'Belum tersedia' }}</strong>
          </p>
        </div>

        <div class="attendance-body">
          <dl class="attendance-times" aria-label="Jam presensi">
            <div class="attendance-time-card attendance-time-card--in {{ filled($clockInTime) ? 'is-recorded' : 'is-empty' }}">
              <div class="attendance-time-card__header">
                <span class="attendance-time-card__icon" aria-hidden="true">
                  <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/>
                  </svg>
                </span>
                <dt>Jam masuk:</dt>
              </div>
              <dd>{{ $clockInTime ?? '—' }}</dd>
            </div>

            <div class="attendance-time-card attendance-time-card--out {{ filled($clockOutTime) ? 'is-recorded' : 'is-empty' }}">
              <div class="attendance-time-card__header">
                <span class="attendance-time-card__icon" aria-hidden="true">
                  <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                  </svg>
                </span>
                <dt>Jam keluar:</dt>
              </div>
              <dd>{{ $clockOutTime ?? '—' }}</dd>
            </div>
          </dl>

          <div class="attendance-action-grid" @if($actionState['change_at']) data-attendance-change-at="{{ $actionState['change_at'] }}" @endif>
            @if($dashAction === 'open')
              <a class="action-card attendance-action-card attendance-action-card--open" href="{{ route('attendance.dashboard') }}" aria-label="Buka Presensi">
                <span class="attendance-action-card__label">Buka Presensi</span>
                @if($actionState['hint'])<span class="attendance-action-card__description">{{ $actionState['hint'] }}</span>@endif
              </a>
            @elseif($dashAction)
              <a class="action-card attendance-action-card attendance-action-card--{{ $dashAction === 'clock_in' ? 'clock-in' : 'clock-out' }}" href="{{ $dashAction === 'clock_in' ? route('attendance.clockIn.form') : route('attendance.clockOut.form') }}" aria-label="{{ $actionState['label'] }}" {!! $dashCooldownAttrs !!}>
                <span class="attendance-action-card__label">{{ $actionState['label'] }}</span>
              </a>
            @else
              <button type="button" class="action-card attendance-action-card attendance-action-card--disabled" disabled aria-disabled="true" aria-label="{{ $actionState['label'] }}">
                <span class="attendance-action-card__label">{{ $actionState['label'] }}</span>
                @if($actionState['hint'])<span class="attendance-action-card__description">{{ $actionState['hint'] }}</span>@endif
              </button>
            @endif
          </div>
        </div>
      </div>
    </section>

    <x-modal id="attendance-cooldown-modal" title="Absensi Sudah Tercatat" variant="info" type="info" cancelLabel="Tutup">
      <p id="attendance-cooldown-message" style="margin:0; color:var(--text-muted);"></p>
    </x-modal>

    {{-- ============================================ --}}
    {{-- AKSI CEPAT                                   --}}
    {{-- ============================================ --}}
    <section class="dash-section">
      <div class="section-header">
        <h2 class="section-title">Aksi Cepat</h2>
        <p class="section-subtitle">Fitur yang sering digunakan</p>
      </div>

      <div class="action-grid">
        <a class="quick-card" href="{{ route('leave-requests.create') }}">
          <div class="quick-card__icon icon-navy" aria-hidden="true">
            <svg width="19" height="19" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
            </svg>
          </div>
          <div class="quick-card__body">
            <span class="quick-card__name">Buat Izin</span>
            <span class="quick-card__desc">Ajukan izin / cuti</span>
          </div>
        </a>

        <a class="quick-card" href="{{ route('leave-requests.index') }}">
          <div class="quick-card__icon icon-teal" aria-hidden="true">
            <svg width="19" height="19" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
            </svg>
          </div>
          <div class="quick-card__body">
            <span class="quick-card__name">Riwayat Izin</span>
            <span class="quick-card__desc">Pantau status</span>
          </div>
        </a>

        <a class="quick-card" href="{{ route('remote-attendance.index') }}">
          <div class="quick-card__icon icon-purple" aria-hidden="true">
            <svg width="19" height="19" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
            </svg>
          </div>
          <div class="quick-card__body">
            <span class="quick-card__name">Dinas Luar</span>
            <span class="quick-card__desc">Remote attendance</span>
          </div>
        </a>

        <a class="quick-card" href="{{ route('overtime-requests.index') }}">
          <div class="quick-card__icon icon-orange" aria-hidden="true">
            <svg width="19" height="19" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
          </div>
          <div class="quick-card__body">
            <span class="quick-card__name">Lembur</span>
            <span class="quick-card__desc">Ajukan lembur</span>
          </div>
        </a>
      </div>
    </section>

    {{-- ============================================ --}}
    {{-- AKSES ROLE                                   --}}
    {{-- ============================================ --}}
    @if(auth()->user()->isHR() || auth()->user()->isSupervisor() || auth()->user()->isManager())
      <section class="dash-section">
        <div class="section-header">
          <div class="section-header-row">
            <h2 class="section-title">Akses Role</h2>
            @if(auth()->user()->isHR())
              <span class="role-pill role-pill-hrd">HRD</span>
            @elseif(auth()->user()->isSupervisor())
              <span class="role-pill role-pill-supervisor">Supervisor</span>
            @else
              <span class="role-pill role-pill-manager">Manager</span>
            @endif
          </div>
          <p class="section-subtitle">Menu sesuai tanggung jawab Anda</p>
        </div>

        <div class="menu-grid role-grid" id="roleGrid">
          @if(auth()->user()->isSupervisor() || auth()->user()->isManager())
            <a class="menu-card" href="{{ route('approval.index') }}">
              <div class="menu-card__icon icon-yellow" aria-hidden="true">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                </svg>
              </div>
              <div class="menu-card__body">
                <span class="menu-card__name">Mengetahui Pengajuan</span>
                <span class="menu-card__desc">Approve izin / lembur</span>
              </div>
              <svg class="menu-card__chevron" width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
              </svg>
            </a>
          @endif

          @if(auth()->user()->isHR())
            <a class="menu-card" href="{{ route('hr.leave.index') }}">
              <div class="menu-card__icon icon-navy" aria-hidden="true">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                </svg>
              </div>
              <div class="menu-card__body">
                <span class="menu-card__name">Approval Izin/Cuti</span>
                <span class="menu-card__desc">Verifikasi pengajuan</span>
              </div>
              <svg class="menu-card__chevron" width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
              </svg>
            </a>

            <a class="menu-card" href="{{ route('hr.approval_attendance.index') }}">
              <div class="menu-card__icon icon-teal" aria-hidden="true">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
              </div>
              <div class="menu-card__body">
                <span class="menu-card__name">Approval Absensi</span>
                <span class="menu-card__desc">Verifikasi absensi</span>
              </div>
              <svg class="menu-card__chevron" width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
              </svg>
            </a>

            <a class="menu-card" href="{{ route('hr.overtime-requests.master') }}">
              <div class="menu-card__icon icon-orange" aria-hidden="true">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
              </div>
              <div class="menu-card__body">
                <span class="menu-card__name">Daftar Lembur</span>
                <span class="menu-card__desc">Pencocokan absensi lembur</span>
              </div>
              <svg class="menu-card__chevron" width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
              </svg>
            </a>

            <a class="menu-card" href="{{ route('hr.employees.index') }}">
              <div class="menu-card__icon icon-blue" aria-hidden="true">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                </svg>
              </div>
              <div class="menu-card__body">
                <span class="menu-card__name">Data Karyawan</span>
                <span class="menu-card__desc">Kelola data karyawan</span>
              </div>
              <svg class="menu-card__chevron" width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
              </svg>
            </a>

            <a class="menu-card" href="{{ route('hr.attendances.index') }}">
              <div class="menu-card__icon icon-green" aria-hidden="true">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                </svg>
              </div>
              <div class="menu-card__body">
                <span class="menu-card__name">Rekap Absensi</span>
                <span class="menu-card__desc">Monitor kehadiran</span>
              </div>
              <svg class="menu-card__chevron" width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
              </svg>
            </a>

            <a class="menu-card" href="{{ route('hr.loan_requests.index') }}">
              <div class="menu-card__icon icon-amber" aria-hidden="true">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                </svg>
              </div>
              <div class="menu-card__body">
                <span class="menu-card__name">Approval Pinjaman</span>
                <span class="menu-card__desc">Kelola pengajuan hutang</span>
              </div>
              <svg class="menu-card__chevron" width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
              </svg>
            </a>

            <a class="menu-card" href="{{ route('hr.organization') }}">
              <div class="menu-card__icon icon-purple" aria-hidden="true">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                </svg>
              </div>
              <div class="menu-card__body">
                <span class="menu-card__name">Organisasi</span>
                <span class="menu-card__desc">Divisi &amp; jabatan</span>
              </div>
              <svg class="menu-card__chevron" width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
              </svg>
            </a>

            <a class="menu-card" href="{{ route('hr.supervisors.index') }}">
              <div class="menu-card__icon icon-teal" aria-hidden="true">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                </svg>
              </div>
              <div class="menu-card__body">
                <span class="menu-card__name">Data Supervisor</span>
                <span class="menu-card__desc">Kelola supervisor</span>
              </div>
              <svg class="menu-card__chevron" width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
              </svg>
            </a>
          @endif

          @if(auth()->user()->isManager() && !auth()->user()->isHR())
            <a class="menu-card" href="{{ route('hr.employees.index') }}">
              <div class="menu-card__icon icon-blue" aria-hidden="true">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                </svg>
              </div>
              <div class="menu-card__body">
                <span class="menu-card__name">Data Karyawan</span>
                <span class="menu-card__desc">Kelola data karyawan</span>
              </div>
              <svg class="menu-card__chevron" width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
              </svg>
            </a>
          @endif
        </div>

        @if($roleItemCount > 4)
          <button type="button" class="expand-btn" id="roleExpandBtn" aria-expanded="false">
            <span class="expand-more">
              <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
              </svg>
              Lihat semua menu
            </span>
            <span class="expand-less">
              <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"/>
              </svg>
              Sembunyikan
            </span>
          </button>
        @endif
      </section>
    @endif

    {{-- ============================================ --}}
    {{-- PENGATURAN                                   --}}
    {{-- ============================================ --}}
    <section class="dash-section">
      <div class="section-header">
        <h2 class="section-title">Pengaturan</h2>
        <p class="section-subtitle">Kelola akun dan preferensi</p>
      </div>
      <div class="menu-grid settings-grid">
        <a class="menu-card" href="{{ route('settings.password') }}">
          <div class="menu-card__icon icon-gray" aria-hidden="true">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>
            </svg>
          </div>
          <div class="menu-card__body">
            <span class="menu-card__name">Ubah Password</span>
            <span class="menu-card__desc">Ganti password akun</span>
          </div>
          <svg class="menu-card__chevron" width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
          </svg>
        </a>

        <a class="menu-card" href="{{ route('employee.loan_requests.index') }}">
          <div class="menu-card__icon icon-gray" aria-hidden="true">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
            </svg>
          </div>
          <div class="menu-card__body">
            <span class="menu-card__name">Pengajuan Hutang</span>
            <span class="menu-card__desc">Riwayat pengajuan hutang</span>
          </div>
          <svg class="menu-card__chevron" width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
          </svg>
        </a>
      </div>
    </section>

    {{-- ============================================ --}}
    {{-- ASET PERUSAHAAN                              --}}
    {{-- ============================================ --}}
    <section class="dash-section">
      <div class="section-header">
        <h2 class="section-title">Aset Perusahaan yang Diterima</h2>
        <p class="section-subtitle">Informasi asset kantor yang sedang tercatat atas nama Anda</p>
      </div>

      @if($receivedAssets->isEmpty())
        <div class="asset-empty">
          Belum ada asset perusahaan yang tercatat atas nama Anda.
        </div>
      @else
        <div class="received-asset-grid">
          @foreach($receivedAssets as $asset)
            @php
              $brandModel = trim(($asset->brand ?: '') . ' ' . ($asset->model ?: ''));
              $condLabel = $assetConditionLabels[$asset->condition_status] ?? $asset->condition_status;
              $condClass = match ($asset->condition_status) {
                'GOOD' => 'asset-cond--good',
                'NEED_REPAIR' => 'asset-cond--warn',
                'DAMAGED' => 'asset-cond--bad',
                default => 'asset-cond--gray',
              };
            @endphp
            <article class="received-asset-card">
              <div class="received-asset-top">
                <div class="received-asset-icon icon-navy" aria-hidden="true">
                  <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                  </svg>
                </div>
                <div class="received-asset-title">
                  <div class="received-asset-name">{{ $asset->name }}</div>
                  <div class="received-asset-code">{{ $asset->asset_code }} &middot; {{ $asset->category->name ?? 'Tanpa kategori' }}</div>
                </div>
                <span class="asset-cond {{ $condClass }}">{{ $condLabel }}</span>
              </div>

              <div class="received-asset-info">
                <div>
                  <span>Brand / Model</span>
                  <strong>{{ $brandModel !== '' ? $brandModel : '-' }}</strong>
                </div>
                <div>
                  <span>Serial Number</span>
                  <strong>{{ $asset->serial_number ?: '-' }}</strong>
                </div>
                <div>
                  <span>Email Laptop</span>
                  <strong>{{ $asset->email_laptop ?: '-' }}</strong>
                </div>
                <div>
                  <span>Kondisi</span>
                  <strong>{{ $condLabel }}</strong>
                </div>
              </div>
            </article>
          @endforeach
        </div>
      @endif
    </section>

  </div>

  <style>
    /* ============================================= */
    /* DASHBOARD ROOT                                */
    /* ============================================= */
    .dashboard {
      display: flex;
      flex-direction: column;
      gap: 20px;
      max-width: 1040px;
      padding-bottom: 12px;
    }

    .topbar {
      margin-bottom: 14px;
    }

    /* ============================================= */
    /* ICON TINTS                                    */
    /* ============================================= */
    .icon-navy   { background: rgba(10, 61, 98, 0.08);   color: var(--primary-dark); }
    .icon-teal   { background: rgba(13, 148, 136, 0.1);  color: #0F766E; }
    .icon-blue   { background: rgba(20, 93, 160, 0.1);   color: var(--primary); }
    .icon-purple { background: rgba(124, 58, 237, 0.09); color: #6D28D9; }
    .icon-orange { background: rgba(234, 88, 12, 0.09);  color: #C2410C; }
    .icon-yellow { background: rgba(217, 119, 6, 0.11);  color: #B45309; }
    .icon-green  { background: rgba(22, 163, 74, 0.1);   color: #15803D; }
    .icon-amber  { background: rgba(212, 175, 55, 0.16); color: #9A7B11; }
    .icon-gray   { background: var(--gray-50);           color: var(--text-secondary); }

    /* ============================================= */
    /* HERO + SUMMARY                                */
    /* ============================================= */
    .dash-hero-group {
      display: flex;
      flex-direction: column;
      gap: 12px;
    }

    .hero {
      position: relative;
      background: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary) 65%, var(--primary-light) 100%);
      border-radius: 16px;
      overflow: hidden;
      box-shadow: 0 4px 14px rgba(10, 61, 98, 0.14);
    }

    .hero::before {
      content: '';
      position: absolute;
      inset: 0;
      background: radial-gradient(ellipse 75% 60% at 92% 10%, rgba(212, 175, 55, 0.14) 0%, transparent 70%);
      pointer-events: none;
    }

    .hero-content {
      position: relative;
      z-index: 1;
      padding: 18px 18px;
      display: flex;
      flex-direction: column;
      gap: 8px;
    }

    .hero-top {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 10px;
      flex-wrap: wrap;
    }

    .hero-greeting {
      font-size: 1rem;
      font-weight: 700;
      color: #fff;
      line-height: 1.35;
      letter-spacing: -0.01em;
    }

    .hero-salute {
      font-weight: 500;
      color: rgba(255, 255, 255, 0.88);
    }

    .hero-name {
      font-weight: 700;
      color: #fff;
    }

    .hero-role-badge {
      display: inline-flex;
      align-items: center;
      padding: 4px 10px;
      border-radius: 9999px;
      background: rgba(255, 255, 255, 0.16);
      border: 1px solid rgba(255, 255, 255, 0.22);
      color: #fff;
      font-size: 0.75rem;
      font-weight: 600;
      white-space: nowrap;
    }

    .hero-date {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      font-size: 0.8125rem;
      font-weight: 500;
      color: rgba(255, 255, 255, 0.82);
    }

    .hero-date svg {
      flex-shrink: 0;
      opacity: 0.85;
    }

    /* Summary Bar */
    .summary-bar {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      background: var(--white);
      border: 1px solid var(--border);
      border-radius: 14px;
      overflow: hidden;
    }

    .summary-item {
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 13px 14px;
      border-bottom: 1px solid var(--border-light);
      border-right: 1px solid var(--border-light);
      min-width: 0;
    }

    .summary-item:nth-child(2) {
      border-right: 0;
    }

    .summary-item--mobile-wide {
      grid-column: 1 / -1;
      border-right: 0;
      border-bottom: 0;
    }

    .summary-icon {
      width: 34px;
      height: 34px;
      border-radius: 10px;
      display: flex;
      align-items: center;
      justify-content: center;
      flex-shrink: 0;
    }

    .summary-meta {
      min-width: 0;
      flex: 1;
    }

    .summary-label {
      font-size: 0.75rem;
      font-weight: 600;
      color: var(--text-muted);
      line-height: 1.25;
    }

    .summary-value {
      font-size: 0.9375rem;
      font-weight: 700;
      color: var(--text-primary);
      line-height: 1.3;
      margin-top: 2px;
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
    }

    .summary-unit {
      font-size: 0.75rem;
      font-weight: 600;
      color: var(--text-muted);
    }

    /* ============================================= */
    /* SECTIONS                                      */
    /* ============================================= */
    .dash-section {
      display: flex;
      flex-direction: column;
      gap: 10px;
    }

    .section-header {
      display: flex;
      flex-direction: column;
      gap: 2px;
      padding: 0 2px;
    }

    .section-header-row {
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .section-title {
      margin: 0;
      font-size: 0.9375rem;
      font-weight: 700;
      color: var(--text-primary);
      letter-spacing: -0.01em;
      line-height: 1.3;
    }

    .section-subtitle {
      margin: 0;
      font-size: 0.8125rem;
      color: var(--text-muted);
      font-weight: 500;
      line-height: 1.35;
    }

    .role-pill {
      display: inline-flex;
      align-items: center;
      padding: 2px 9px;
      border-radius: 9999px;
      font-size: 0.6875rem;
      font-weight: 700;
      letter-spacing: 0.02em;
    }
    .role-pill-hrd        { background: rgba(10, 61, 98, 0.1);  color: var(--primary-dark); }
    .role-pill-supervisor { background: rgba(245, 158, 11, 0.14); color: #a16207; }
    .role-pill-manager    { background: rgba(20, 93, 160, 0.1); color: var(--primary); }

    /* ============================================= */
    /* ATTENDANCE CARD                               */
    /* ============================================= */
    .attendance-card {
      background: var(--white);
      border: 1px solid var(--border);
      border-radius: 16px;
      padding: 16px;
      display: flex;
      flex-direction: column;
      gap: 14px;
    }

    .attendance-head {
      display: flex;
      flex-direction: column;
      gap: 8px;
    }

    .attendance-schedule {
      margin: 0;
      display: inline-flex;
      align-items: center;
      gap: 6px;
      flex-wrap: wrap;
      font-size: 0.75rem;
      color: var(--text-muted);
      background: var(--gray-100);
      border: 1px solid var(--border-light);
      padding: 6px 11px;
      border-radius: 9999px;
      width: fit-content;
    }

    .attendance-schedule strong {
      color: var(--primary-dark);
      font-weight: 700;
    }

    .attendance-body {
      display: flex;
      flex-direction: column;
      gap: 12px;
    }

    .attendance-times {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 10px;
      margin: 0;
    }

    .attendance-time-card {
      display: flex;
      flex-direction: column;
      gap: 6px;
      padding: 12px 14px;
      border-radius: 12px;
      background: var(--gray-100);
      border: 1px solid var(--border-light);
      min-width: 0;
    }

    .attendance-time-card--in.is-recorded {
      background: rgba(34, 197, 94, 0.06);
      border-color: rgba(34, 197, 94, 0.22);
    }

    .attendance-time-card--out.is-recorded {
      background: rgba(20, 93, 160, 0.06);
      border-color: rgba(20, 93, 160, 0.2);
    }

    .attendance-time-card__header {
      display: flex;
      align-items: center;
      gap: 6px;
    }

    .attendance-time-card__icon {
      display: inline-flex;
      color: var(--text-muted);
    }

    .attendance-time-card--in.is-recorded .attendance-time-card__icon {
      color: #15803d;
    }

    .attendance-time-card--out.is-recorded .attendance-time-card__icon {
      color: var(--primary);
    }

    .attendance-time-card dt {
      margin: 0;
      font-size: 0.75rem;
      font-weight: 600;
      color: var(--text-muted);
    }

    .attendance-time-card dd {
      margin: 0;
      font-size: 1.125rem;
      font-weight: 700;
      color: var(--text-primary);
      line-height: 1.25;
      font-variant-numeric: tabular-nums;
    }

    .attendance-time-card.is-empty dd {
      color: var(--text-light);
    }

    .attendance-action-grid {
      display: flex;
      flex-direction: column;
      gap: 8px;
    }

    .attendance-action-card {
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      gap: 3px;
      width: 100%;
      min-height: 48px;
      padding: 12px 18px;
      border-radius: 12px;
      border: 1px solid transparent;
      font-family: inherit;
      text-decoration: none;
      text-align: center;
      cursor: pointer;
      transition: transform 0.15s ease, box-shadow 0.15s ease, background 0.15s ease;
    }

    .attendance-action-card__label {
      font-size: 0.9375rem;
      font-weight: 700;
      line-height: 1.2;
    }

    .attendance-action-card__description {
      font-size: 0.75rem;
      font-weight: 500;
      opacity: 0.9;
      line-height: 1.3;
    }

    /* Keep attendance action colors above generic action card style */
    .attendance-action-grid .attendance-action-card--clock-in {
      background: #15803d;
      color: #fff;
      box-shadow: 0 4px 12px rgba(21, 128, 61, 0.22);
    }
    .attendance-action-grid .attendance-action-card--clock-in:hover {
      background: #166534;
      transform: translateY(-1px);
    }

    .attendance-action-grid .attendance-action-card--clock-out {
      background: linear-gradient(135deg, var(--primary-dark), var(--primary));
      color: #fff;
      box-shadow: 0 4px 12px rgba(10, 61, 98, 0.22);
    }
    .attendance-action-grid .attendance-action-card--clock-out:hover {
      box-shadow: 0 6px 16px rgba(10, 61, 98, 0.3);
      transform: translateY(-1px);
    }

    .attendance-action-grid .attendance-action-card--open {
      background: linear-gradient(135deg, var(--primary-dark), var(--primary));
      color: #fff;
      box-shadow: 0 4px 12px rgba(10, 61, 98, 0.2);
    }
    .attendance-action-grid .attendance-action-card--open:hover {
      transform: translateY(-1px);
      box-shadow: 0 6px 16px rgba(10, 61, 98, 0.28);
    }

    .attendance-action-grid .attendance-action-card--disabled {
      background: var(--gray-100);
      border-color: var(--border);
      color: var(--text-muted);
      cursor: not-allowed;
      box-shadow: none;
    }

    /* ============================================= */
    /* QUICK ACTIONS                                 */
    /* ============================================= */
    .action-grid {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 10px;
    }

    .quick-card {
      display: flex;
      flex-direction: column;
      align-items: flex-start;
      gap: 10px;
      padding: 14px;
      background: var(--white);
      border: 1px solid var(--border);
      border-radius: 14px;
      text-decoration: none;
      color: inherit;
      transition: border-color 0.15s ease, transform 0.15s ease, box-shadow 0.15s ease;
    }

    .quick-card:hover {
      border-color: rgba(20, 93, 160, 0.35);
      box-shadow: 0 4px 12px rgba(10, 61, 98, 0.06);
      transform: translateY(-1px);
    }

    .quick-card:focus-visible,
    .menu-card:focus-visible {
      outline: 3px solid rgba(20, 93, 160, 0.3);
      outline-offset: 2px;
    }

    .quick-card__icon {
      width: 38px;
      height: 38px;
      border-radius: 10px;
      display: flex;
      align-items: center;
      justify-content: center;
      flex-shrink: 0;
    }

    .quick-card__body {
      display: flex;
      flex-direction: column;
      gap: 2px;
      min-width: 0;
    }

    .quick-card__name {
      font-size: 0.875rem;
      font-weight: 700;
      color: var(--text-primary);
      line-height: 1.3;
    }

    .quick-card__desc {
      font-size: 0.75rem;
      color: var(--text-muted);
      line-height: 1.35;
    }

    /* ============================================= */
    /* COMPACT MENU CARDS (ROLE & SETTINGS)          */
    /* ============================================= */
    .menu-grid {
      display: grid;
      grid-template-columns: 1fr;
      gap: 8px;
    }

    .menu-card {
      display: flex;
      align-items: center;
      gap: 12px;
      padding: 12px 14px;
      background: var(--white);
      border: 1px solid var(--border);
      border-radius: 12px;
      text-decoration: none;
      color: inherit;
      transition: border-color 0.15s ease, background 0.15s ease, box-shadow 0.15s ease;
    }

    .menu-card:hover {
      border-color: rgba(20, 93, 160, 0.35);
      background: var(--gray-100);
    }

    .menu-card__icon {
      width: 34px;
      height: 34px;
      border-radius: 9px;
      display: flex;
      align-items: center;
      justify-content: center;
      flex-shrink: 0;
    }

    .menu-card__body {
      flex: 1;
      min-width: 0;
      display: flex;
      flex-direction: column;
      gap: 1px;
    }

    .menu-card__name {
      font-size: 0.8125rem;
      font-weight: 700;
      color: var(--text-primary);
      line-height: 1.3;
    }

    .menu-card__desc {
      font-size: 0.75rem;
      color: var(--text-muted);
      line-height: 1.3;
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
    }

    .menu-card__chevron {
      color: var(--text-light);
      flex-shrink: 0;
      transition: transform 0.15s ease, color 0.15s ease;
    }

    .menu-card:hover .menu-card__chevron {
      color: var(--primary);
      transform: translateX(2px);
    }

    /* Mobile role collapse */
    .role-grid .menu-card:nth-child(n+5) {
      display: none;
    }
    .role-grid.is-expanded .menu-card:nth-child(n+5) {
      display: flex;
    }

    .expand-btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 6px;
      width: 100%;
      min-height: 40px;
      padding: 8px 14px;
      background: var(--white);
      border: 1px solid var(--border);
      border-radius: 10px;
      font-family: inherit;
      font-size: 0.8125rem;
      font-weight: 600;
      color: var(--primary);
      cursor: pointer;
    }
    .expand-btn:hover {
      background: var(--gray-100);
    }
    .expand-btn .expand-more,
    .expand-btn .expand-less {
      display: inline-flex;
      align-items: center;
      gap: 6px;
    }
    .expand-btn .expand-less {
      display: none;
    }
    .expand-btn[aria-expanded="true"] .expand-more {
      display: none;
    }
    .expand-btn[aria-expanded="true"] .expand-less {
      display: inline-flex;
    }

    /* ============================================= */
    /* RECEIVED ASSETS                               */
    /* ============================================= */
    .asset-empty {
      padding: 18px 16px;
      background: var(--white);
      border: 1px dashed var(--border);
      border-radius: 14px;
      font-size: 0.8125rem;
      color: var(--text-muted);
      text-align: center;
    }

    .received-asset-grid {
      display: grid;
      grid-template-columns: 1fr;
      gap: 10px;
    }

    .received-asset-card {
      background: var(--white);
      border: 1px solid var(--border);
      border-radius: 14px;
      padding: 14px 16px;
      display: flex;
      flex-direction: column;
      gap: 12px;
    }

    .received-asset-top {
      display: flex;
      align-items: center;
      gap: 12px;
    }

    .received-asset-icon {
      width: 36px;
      height: 36px;
      border-radius: 10px;
      display: flex;
      align-items: center;
      justify-content: center;
      flex-shrink: 0;
    }

    .received-asset-title {
      flex: 1;
      min-width: 0;
    }

    .received-asset-name {
      font-size: 0.875rem;
      font-weight: 700;
      color: var(--text-primary);
      line-height: 1.3;
    }

    .received-asset-code {
      font-size: 0.75rem;
      color: var(--text-muted);
      margin-top: 1px;
    }

    .asset-cond {
      font-size: 0.6875rem;
      font-weight: 700;
      padding: 4px 9px;
      border-radius: 9999px;
      white-space: nowrap;
      flex-shrink: 0;
    }
    .asset-cond--good { background: rgba(34, 197, 94, 0.12); color: #15803d; }
    .asset-cond--warn { background: rgba(245, 158, 11, 0.14); color: #a16207; }
    .asset-cond--bad  { background: rgba(239, 68, 68, 0.12); color: #b91c1c; }
    .asset-cond--gray { background: var(--gray-50); color: var(--text-secondary); }

    .received-asset-info {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 10px 14px;
      padding-top: 10px;
      border-top: 1px solid var(--border-light);
    }

    .received-asset-info > div {
      display: flex;
      flex-direction: column;
      gap: 2px;
      min-width: 0;
    }

    .received-asset-info span {
      font-size: 0.6875rem;
      font-weight: 600;
      color: var(--text-muted);
    }

    .received-asset-info strong {
      font-size: 0.8125rem;
      font-weight: 600;
      color: var(--text-primary);
      overflow-wrap: anywhere;
    }

    /* ============================================= */
    /* TABLET & DESKTOP (640px+)                     */
    /* ============================================= */
    @media (min-width: 640px) {
      .summary-bar {
        grid-template-columns: repeat(3, 1fr);
      }
      .summary-item {
        border-bottom: 0;
        border-right: 1px solid var(--border-light);
        padding: 15px 18px;
      }
      .summary-item:nth-child(2) {
        border-right: 1px solid var(--border-light);
      }
      .summary-item--mobile-wide {
        grid-column: auto;
        border-right: 0;
      }
      .settings-grid {
        grid-template-columns: repeat(2, 1fr);
      }
    }

    @media (min-width: 768px) {
      .dashboard {
        gap: 22px;
      }

      .hero-content {
        padding: 22px 26px;
        gap: 6px;
      }

      .hero-greeting {
        font-size: 1.1875rem;
      }

      .attendance-card {
        padding: 18px 22px;
        gap: 16px;
      }

      .attendance-head {
        flex-direction: row;
        align-items: center;
        justify-content: space-between;
      }

      .attendance-body {
        display: grid;
        grid-template-columns: 1.35fr 1fr;
        align-items: stretch;
        gap: 14px;
      }

      .attendance-action-grid {
        justify-content: center;
      }

      .attendance-action-card {
        height: 100%;
        min-height: 68px;
      }

      .action-grid {
        grid-template-columns: repeat(4, 1fr);
        gap: 12px;
      }

      .quick-card {
        padding: 16px;
      }

      .role-grid {
        grid-template-columns: repeat(3, 1fr);
        gap: 10px;
      }

      .role-grid .menu-card:nth-child(n+5) {
        display: flex;
      }

      .expand-btn {
        display: none;
      }

      .received-asset-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 12px;
      }
    }
  </style>

  @if($roleItemCount > 4)
  <script>
    (function() {
      const btn = document.getElementById('roleExpandBtn');
      const grid = document.getElementById('roleGrid');
      if (!btn || !grid) return;
      btn.addEventListener('click', function() {
        const expanded = grid.classList.toggle('is-expanded');
        btn.setAttribute('aria-expanded', expanded);
      });
    })();
  </script>
  @endif

  <script>
    // Muat ulang saat change_at tercapai atau halaman dipulihkan dari cache (kembali dari formulir).
    (() => {
      const changeAt = document.querySelector('[data-attendance-change-at]')?.dataset.attendanceChangeAt;
      // wait > 0 mencegah loop muat ulang bila jam perangkat mendahului server.
      const wait = changeAt ? new Date(changeAt).getTime() - Date.now() : 0;
      if (wait > 0 && wait < 2147483647) setTimeout(() => location.reload(), wait + 1000);
      window.addEventListener('pageshow', (e) => { if (e.persisted) location.reload(); });
    })();

    document.querySelectorAll('[data-attendance-cooldown]').forEach((action) => {
      action.addEventListener('click', (event) => {
        if (new Date(action.dataset.attendanceCooldownUntil).getTime() <= Date.now()) return;

        event.preventDefault();
        document.getElementById('attendance-cooldown-message').textContent = action.dataset.attendanceCooldownMessage;
        document.getElementById('attendance-cooldown-modal').style.display = 'flex';
      });
    });
  </script>
</x-app>
