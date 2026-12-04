<x-app title="Detail Pengajuan (HR)">

    @php
        $typeValue = $item->type;
        if ($typeValue instanceof \App\Enums\LeaveType) {
            $typeValue = $typeValue->value;
        }
        $typeValue = (string) $typeValue;
        $isTypeCuti = ($typeValue === 'CUTI');
        $isTypeSakit = ($typeValue === 'SAKIT');
        $isTypeIzin = ($typeValue === 'IZIN');
        $isTypeCutiKhusus = ($typeValue === 'CUTI_KHUSUS');
        $isTypeDinasLuar = ($typeValue === 'DINAS_LUAR');
        $showDeductOptions = ($isTypeCuti || $isTypeCutiKhusus || $isTypeDinasLuar);

        // Status
        $status = $item->status;
        $statusClass = 'apv-badge--gray';
        $statusLabel = $item->status_label ?? $status;
        $statusIcon = '';

        if ($status === \App\Models\LeaveRequest::STATUS_APPROVED) {
            $statusClass = 'apv-badge--success';
            $roleVal = $item->user->role instanceof \App\Enums\UserRole ? $item->user->role->value : $item->user->role;
            $isOwnerHRD = in_array(strtoupper((string)$roleVal), ['HRD', 'HR MANAGER']);
            $statusLabel = $isOwnerHRD ? 'Disetujui' : 'Disetujui HRD';
            $statusIcon = '<svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>';
        } elseif ($status === \App\Models\LeaveRequest::STATUS_REJECTED) {
            $statusClass = 'apv-badge--error';
            $statusLabel = 'Ditolak';
            $statusIcon = '<svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>';
        } elseif ($status === \App\Models\LeaveRequest::PENDING_SUPERVISOR) {
            $statusClass = 'apv-badge--warning';
            $statusLabel = 'Menunggu Atasan';
            $statusIcon = '<svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>';
        } elseif ($status === \App\Models\LeaveRequest::PENDING_HR) {
            $statusClass = 'apv-badge--teal';
            $statusLabel = 'Verifikasi HRD';
            $statusIcon = '<svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>';
        } elseif ($status === \App\Models\LeaveRequest::STATUS_CANCELLED) {
            $statusClass = 'apv-badge--gray';
            $statusLabel = 'Dibatalkan';
        }

        // Type badge
        $typeClass = 'apv-type--default';
        if (in_array($typeValue, [\App\Enums\LeaveType::CUTI->value, \App\Enums\LeaveType::CUTI_KHUSUS->value])) {
            $typeClass = 'apv-type--cuti';
        } elseif ($typeValue === \App\Enums\LeaveType::SAKIT->value) {
            $typeClass = 'apv-type--sakit';
        } elseif (in_array($typeValue, [\App\Enums\LeaveType::IZIN_TELAT->value, \App\Enums\LeaveType::IZIN_PULANG_AWAL->value, \App\Enums\LeaveType::IZIN_TENGAH_KERJA->value, \App\Enums\LeaveType::IZIN->value])) {
            $typeClass = 'apv-type--izin';
        } elseif ($typeValue === \App\Enums\LeaveType::DINAS_LUAR->value) {
            $typeClass = 'apv-type--dinas';
        }

        // Leave balance
        $balance = $item->user->leave_balance ?? 0;

        // Duration (hari kerja efektif sesuai role karyawan)
        $start = $item->start_date;
        $end = $item->end_date ?? $start;
        $days = app(\App\Services\LeaveBalanceService::class)->calculateEffectiveDaysForLeave($item);
        $formattedDays = rtrim(rtrim(number_format($days, 1), '0'), '.');
        $durationLabel = $formattedDays == 1 ? '1 hari' : $formattedDays . ' hari';
        $automaticDeductionTotal = $automaticLeavePlan['total'] ?? 0;
        $automaticDeductionLabel = rtrim(rtrim(number_format($automaticDeductionTotal, 1, ',', '.'), '0'), ',');
        $automaticUncoveredDates = $automaticLeavePlan['uncovered_dates'] ?? [];
        $automaticUncoveredDateLabel = collect($automaticUncoveredDates)
            ->map(fn ($date) => \Carbon\Carbon::parse($date)->format('d/m/y'))
            ->implode(', ');
        $currentNetDeduction = app(\App\Services\LeaveBalanceService::class)->currentNetDeductionForLeave($item);
        $defaultDeductionMode = old('deduction_mode_edit');
        if ($defaultDeductionMode === null) {
            if ($item->deduct_um) {
                $defaultDeductionMode = 'MEAL_ALLOWANCE';
            } elseif (abs($currentNetDeduction - 0.5) < 0.0001) {
                $defaultDeductionMode = 'LEAVE_BALANCE_HALF_DAY';
            } else {
                $defaultDeductionMode = ($currentNetDeduction > 0 || $isTypeCuti) ? 'LEAVE_BALANCE' : 'NONE';
            }
        }

        // Time labels
        $startTimeLabel = $item->start_time ? $item->start_time->format('H:i') : null;
        $endTimeLabel = $item->end_time ? $item->end_time->format('H:i') : null;

        // Bukti pendukung (attachments + kolom photo legacy)
        $evidenceFiles = $item->evidenceFiles();
        $hasEvidence = count($evidenceFiles) > 0;

        // H-7 Warning
        $showShortNoticeWarning = false;
        $shortNoticeDaysDiff = 0;
        if ($isTypeCuti && $item->start_date && $item->created_at) {
            $s = $item->start_date->copy()->startOfDay();
            $submitted = $item->created_at->copy()->startOfDay();
            $shortNoticeDaysDiff = $submitted->diffInDays($s, false);
            $showShortNoticeWarning = ($shortNoticeDaysDiff < 7 && $shortNoticeDaysDiff >= 0);
        }

        // Action logic
        $user = auth()->user();
        $isHrStaff = $user->isHR();
        $canHrEdit = $isHrStaff && $item->canBeCorrectedBy($user);
        $canAdjustApprovedDate = $canHrEdit
            && $item->status === \App\Models\LeaveRequest::STATUS_APPROVED
            && $isTypeCuti
            && $item->start_date->isSameDay($item->end_date);
        $isRejectedOrBatal = in_array($item->status, [\App\Models\LeaveRequest::STATUS_REJECTED, \App\Models\LeaveRequest::STATUS_CANCELLED], true);

        $applicantRoleVal = $item->user->role instanceof \App\Enums\UserRole ? $item->user->role->value : $item->user->role;
        $applicantRole = strtoupper((string) $applicantRoleVal);
        $actorRoleVal = $user->role instanceof \App\Enums\UserRole ? $user->role->value : $user->role;
        $actorRole = strtoupper((string) $actorRoleVal);
        $needsHrdOnly = in_array($applicantRole, ['HRD', 'HR STAFF'], true)
            || ($applicantRole === 'MANAGER' && $isTypeCuti);
        $needsHrStaffNonCutiPermission = $applicantRole === 'MANAGER'
            && ! $isTypeCuti
            && ! (bool) ($user->hr_staff_can_approve_non_cuti ?? false);
        $isHrdMaster = $actorRole === 'HRD';
    @endphp

    <x-slot name="header">
        <div class="section-header-inline">
            <div class="section-icon icon-navy">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
            </div>
            <div>
                <h1 class="section-title">Detail Pengajuan</h1>
                <p class="section-subtitle">Verifikasi dan proses pengajuan izin & cuti</p>
            </div>
        </div>
    </x-slot>

    <div class="apv-detail-page">

        {{-- Back Button --}}
        <button type="button" class="back-btn" onclick="sessionStorage.setItem('hrLeaveForceRefreshOnBack', '1'); history.back();">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            <span class="back-btn-text">Kembali</span>
        </button>

        {{-- Flash Messages --}}
        @if (session('success'))
            <div class="apv-alert apv-alert--success">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="apv-alert apv-alert--error">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <circle cx="12" cy="12" r="10"/>
                    <line x1="12" y1="8" x2="12" y2="12"/>
                    <line x1="12" y1="16" x2="12.01" y2="16"/>
                </svg>
                {{ $errors->first() }}
            </div>
        @endif

        <div class="apv-detail-body">

            {{-- Employee Header Card --}}
            <div class="apv-card">
                <div class="apv-card-header">
                    <div class="apv-avatar apv-avatar--lg">{{ substr($item->user->name, 0, 1) }}</div>
                    <div class="apv-card-header-info">
                        <h2 class="apv-employee-name">{{ $item->user->name }}</h2>
                        <div class="apv-employee-meta">
                            <span class="apv-role-chip">{{ $item->user->role }}</span>
                            <span class="apv-meta-dot">•</span>
                            <span>{{ $item->user->position->name ?? '-' }}</span>
                            <span class="apv-meta-dot">•</span>
                            <span>{{ $item->user->division->name ?? '-' }}</span>
                        </div>
                    </div>
                </div>
                <div class="apv-card-header-footer">
                    <span class="apv-badge {{ $statusClass }}">
                        {!! $statusIcon !!}
                        {{ $statusLabel }}
                    </span>
                    <span class="apv-submit-time">Diajukan {{ $item->created_at->translatedFormat('j F Y, H:i') }}</span>
                </div>
            </div>

            {{-- Balance Chip (for Cuti types) --}}
            @if($isTypeCuti || $typeValue === 'CUTI_KHUSUS')
            <div class="hr-balance-chip {{ $balance > 0 ? 'hr-balance--ok' : 'hr-balance--low' }}">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
                <span>Sisa Cuti: <strong>{{ $balance }} hari</strong></span>
            </div>
            @endif

            {{-- Detail Pengajuan Card --}}
            <div class="apv-card">
                <div class="apv-section-title">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    Detail Pengajuan
                </div>

                <div class="apv-detail-row">
                    <span class="apv-detail-label">Jenis Pengajuan</span>
                    <span class="apv-type {{ $typeClass }}">
                        @if($typeValue === 'CUTI')
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        @elseif($typeValue === 'CUTI_KHUSUS')
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                        @elseif($typeValue === 'SAKIT')
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/></svg>
                        @else
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        @endif
                        {{ $item->type_label ?? $item->type }}
                    </span>
                </div>

                @if($typeValue === 'CUTI_KHUSUS' && $item->special_leave_category)
                    @php
                        $catMap = [
                            'NIKAH_KARYAWAN'   => 'Menikah (3 Hari)',
                            'ISTRI_MELAHIRKAN' => 'Istri Melahirkan (2 Hari)',
                            'ISTRI_KEGUGURAN'  => 'Istri Keguguran (2 Hari)',
                            'KHITANAN_ANAK'    => 'Khitanan Anak (2 Hari)',
                            'PEMBAPTISAN_ANAK' => 'Pembaptisan Anak (2 Hari)',
                            'NIKAH_ANAK'       => 'Pernikahan Anak (2 Hari)',
                            'DEATH_EXTENDED'   => 'Kematian Adik/Kakak/Ipar (2 Hari)',
                            'DEATH_CORE'       => 'Kematian Inti (2 Hari)',
                            'DEATH_HOUSE'      => 'Kematian Anggota Rumah (1 Hari)',
                            'HAJI'             => 'Ibadah Haji (40 Hari)',
                            'UMROH'            => 'Ibadah Umroh (14 Hari)',
                            'CUTI_MELAHIRKAN'  => 'Cuti Melahirkan (90 Hari)',
                        ];
                        $catLabel = $catMap[$item->special_leave_category] ?? $item->special_leave_category;
                    @endphp
                    <div class="apv-detail-row">
                        <span class="apv-detail-label">Detail Cuti Khusus</span>
                        <span class="apv-cuti-khusus-badge">{{ $catLabel }}</span>
                    </div>
                @endif

                <div class="apv-detail-row">
                    <span class="apv-detail-label">Periode Izin</span>
                    <div class="apv-date-display">
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                        <span>{{ $start->translatedFormat('l, j F Y') }}</span>
                        @if($end->ne($start))
                            <span class="apv-date-sep">-</span>
                            <span>{{ $end->translatedFormat('l, j F Y') }}</span>
                        @endif
                    </div>
                </div>

                @if($startTimeLabel)
                <div class="apv-detail-row">
                    <span class="apv-detail-label">
                        @if($endTimeLabel) Jam Izin
                        @elseif($typeValue === 'IZIN_TELAT') Estimasi Jam Tiba
                        @elseif($typeValue === 'IZIN_PULANG_AWAL') Jam Pulang Awal
                        @else Jam Mulai @endif
                    </span>
                    <span class="apv-time-display">{{ $startTimeLabel }}{{ $endTimeLabel ? ' - ' . $endTimeLabel : '' }}</span>
                </div>
                @endif

                <div class="apv-detail-row">
                    <span class="apv-detail-label">Durasi</span>
                    <span class="apv-duration-badge">
                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        {{ $durationLabel }}
                    </span>
                </div>

                @if($showShortNoticeWarning)
                <div class="apv-warning-banner">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                    <div>
                        <span class="apv-warning-title">Pengajuan Mendadak</span>
                        <span class="apv-warning-text">H-{{ $shortNoticeDaysDiff }} (kurang dari H-7) - Potong Uang Makan</span>
                    </div>
                </div>
                @endif
            </div>

            {{-- Card: Alasan & Keterangan --}}
            <div class="apv-card">
                <div class="apv-section-title">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                    </svg>
                    Alasan & Keterangan
                </div>

                <div class="apv-reason-box">
                    {{ $item->reason }}
                </div>

                @if($item->substitute_pic)
                <div class="apv-detail-row apv-detail-row--full" style="margin-top: 12px;">
                    <span class="apv-detail-label">PIC Pengganti</span>
                    <div class="apv-pic-box">
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/>
                            <circle cx="12" cy="7" r="4"/>
                        </svg>
                        <span>{{ $item->substitute_pic }}</span>
                        @if($item->substitute_phone)
                            <span class="apv-pic-phone">{{ $item->substitute_phone }}</span>
                        @endif
                    </div>
                </div>
                @endif
            </div>

            {{-- Card: Bukti & Lokasi --}}
            @if($hasEvidence || ($item->latitude && $item->longitude))
            <div class="apv-card">
                <div class="apv-section-title">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                    Bukti & Lokasi
                </div>

                @if($hasEvidence)
                <div class="apv-detail-row apv-detail-row--full">
                    <span class="apv-detail-label">Bukti Pendukung ({{ count($evidenceFiles) }} file)</span>
                    <div class="apv-evidence-list {{ count($evidenceFiles) > 1 ? 'apv-evidence-list--vertical' : '' }}">
                    @foreach($evidenceFiles as $evidence)
                        @php
                            $evidenceUrl = $evidence['is_legacy']
                                ? route('leave-requests.supporting-file', $item)
                                : route('leave-requests.attachment-file', [$item, $evidence['attachment_id']]);
                            $evidenceExt = strtolower(pathinfo($evidence['name'], PATHINFO_EXTENSION));
                        @endphp
                        @if($evidence['is_image'])
                        <button type="button" class="apv-photo-preview" data-image-viewer-src="{{ $evidenceUrl }}" data-image-viewer-alt="Bukti Izin" style="cursor:pointer; width:100%; padding:0; text-align:left; background:transparent; margin-bottom:8px;">
                            <img src="{{ $evidenceUrl }}" alt="Bukti Izin">
                            <div class="apv-photo-overlay">
                                <svg width="20" height="20" fill="none" stroke="#fff" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                </svg>
                                <span>Lihat Foto</span>
                            </div>
                        </button>
                        @else
                        <a href="{{ $evidenceUrl }}" target="_blank" class="apv-photo-preview" style="text-decoration:none; margin-bottom:8px;">
                            <div class="apv-file-preview">
                                <svg width="36" height="36" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8m-4-6l6 6m-6-6v6h6"/>
                                </svg>
                                <strong>{{ strtoupper($evidenceExt) }}</strong>
                                <span>{{ $evidence['original_name'] }}</span>
                            </div>
                            <div class="apv-photo-overlay">
                                <svg width="20" height="20" fill="none" stroke="#fff" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                                </svg>
                                <span>Buka / Unduh File</span>
                            </div>
                        </a>
                        @endif
                    @endforeach
                    </div>
                </div>
                @endif

                @if($item->latitude && $item->longitude)
                <div class="apv-detail-row apv-detail-row--full">
                    <span class="apv-detail-label">Lokasi Pengajuan <span class="apv-accuracy">(±{{ (int)$item->accuracy_m }}m)</span></span>
                    <div class="apv-map-container">
                        <iframe src="https://www.google.com/maps?q={{ $item->latitude }},{{ $item->longitude }}&z=16&output=embed" loading="lazy" allowfullscreen></iframe>
                    </div>
                    <a href="https://www.google.com/maps/search/?api=1&query={{ $item->latitude }},{{ $item->longitude }}" target="_blank" class="apv-link-map">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/>
                            <circle cx="12" cy="10" r="3"/>
                        </svg>
                        Buka di Google Maps
                    </a>
                </div>
                @endif
            </div>
            @endif

            {{-- Card: Riwayat Approval --}}
            @php $hrEditActions = $item->approvalActions->where('action', 'HR_EDIT')->sortByDesc('acted_at')->values(); @endphp
            @if($item->approved_by || $item->notes_hrd || $item->notes || $item->deduct_um || $hrEditActions->isNotEmpty())
            <div class="apv-card">
                <div class="apv-section-title">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    Riwayat Approval & Catatan
                </div>

                @if($item->approved_by && $item->approver)
                <div class="apv-detail-row apv-detail-row--full">
                    <span class="apv-detail-label">Diputuskan Oleh</span>
                    <div class="apv-approver-box">
                        <div class="apv-avatar">{{ substr($item->approver?->name ?? '-', 0, 1) }}</div>
                        <div class="apv-approver-info">
                            <span class="apv-approver-name">{{ $item->approver?->name ?? '-' }}</span>
                            @if($item->approved_at)
                                <span class="apv-approver-time">{{ $item->approved_at->translatedFormat('j F Y, H:i') }}</span>
                            @endif
                        </div>
                    </div>
                </div>
                @endif

                @if($item->deduct_um)
                <div class="hr-note-box hr-note--warning">
                    <div class="hr-note-header">
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true" data-icon="meal-allowance-wallet">
                            <rect x="3" y="5" width="18" height="14" rx="2" stroke-width="2"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9h18M15 14h3"/>
                        </svg>
                        Potong Uang Makan (UM)
                    </div>
                    <div class="hr-note-content">
                        {!! nl2br(e($item->notes_hrd ?? 'Potong UM')) !!}
                    </div>
                </div>
                @endif

                @if($item->notes_hrd && !$item->deduct_um)
                    @php
                        if ($item->status == \App\Models\LeaveRequest::STATUS_REJECTED) {
                            $noteVariant = 'error';
                            $noteLabel = 'Alasan Penolakan';
                        } else {
                            $noteVariant = 'info';
                            $noteLabel = 'Catatan HRD';
                        }
                    @endphp
                <div class="hr-note-box hr-note--{{ $noteVariant }}">
                    <div class="hr-note-header">
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z"/>
                        </svg>
                        {{ $noteLabel }}
                    </div>
                    <div class="hr-note-content">{{ $item->notes_hrd }}</div>
                </div>
                @endif

                @foreach($hrEditActions as $editAction)
                <div class="hr-note-box hr-note--info" data-hr-edit-history>
                    <div class="hr-note-header">
                        Edit HR · {{ $editAction->actor_name }} · {{ $editAction->acted_at->translatedFormat('j F Y, H:i') }}
                    </div>
                    <div class="hr-note-content">
                        <strong>Alasan Perubahan:</strong>
                        {!! $editAction->notes ? nl2br(e($editAction->notes)) : '<em>Tidak diisi (edit keterangan)</em>' !!}
                    </div>
                </div>
                @endforeach

                @if($item->notes)
                <div class="hr-note-box hr-note--system">
                    <div class="hr-note-header">
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        Catatan Sistem
                    </div>
                    <div class="hr-note-content">{!! nl2br(e($item->notes)) !!}</div>
                </div>
                @endif
            </div>
            @endif


        </div>
    </div>

    {{-- FIXED ACTION BAR --}}
    <div class="apv-action-bar">
        <div class="apv-action-dock">
            <div class="apv-action-main">
            @if($item->status === \App\Models\LeaveRequest::STATUS_CANCELLED)
                <div class="apv-action-secondary">
                    <button type="button" data-modal-target="modal-edit-hr" class="apv-action-btn apv-action-btn--secondary">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                        </svg>
                        Edit
                    </button>
                    <div class="apv-status-notice apv-status-notice--gray">
                        Pengajuan Sudah Dibatalkan
                    </div>
                </div>
            @elseif($canAdjustApprovedDate)
                <div class="apv-action-secondary">
                    <button type="button" data-modal-target="modal-edit-hr" class="apv-action-btn apv-action-btn--secondary">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                        </svg>
                        Edit
                    </button>
                    <button type="button" data-modal-target="modal-adjust-approved-date" class="apv-action-btn apv-action-btn--secondary">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                        Ubah Tanggal
                    </button>
                    <button type="button" data-modal-target="modal-delete" class="apv-action-btn apv-action-btn--danger">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                        </svg>
                        Batalkan
                    </button>
                </div>
            @elseif($canHrEdit)
                {{-- Edit & Batal --}}
                <div class="apv-action-secondary">
                    <button type="button" data-modal-target="modal-edit-hr" class="apv-action-btn apv-action-btn--secondary">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                        </svg>
                        Edit
                    </button>
                    @if(!$isRejectedOrBatal)
                        <button type="button" data-modal-target="modal-delete" class="apv-action-btn apv-action-btn--danger">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                            </svg>
                            Batalkan
                        </button>
                    @endif
                </div>

                {{-- Primary actions --}}
                @if($canApprove && ($item->status === \App\Models\LeaveRequest::PENDING_HR || $singleStageFinal))
                    <div class="apv-action-primary-row">
                        <button type="button" data-modal-target="modal-reject" class="apv-action-btn apv-action-btn--outline-danger">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                            Tolak
                        </button>
                        <button type="button" data-modal-target="modal-approve" class="apv-action-btn apv-action-btn--primary">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                            </svg>
                            Terima
                        </button>
                    </div>
                @elseif($canApproveAsSupervisor && $item->status === \App\Models\LeaveRequest::PENDING_SUPERVISOR)
                    <div class="apv-action-primary-row">
                        <button type="button" data-modal-target="modal-supervisor-reject" class="apv-action-btn apv-action-btn--outline-danger">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                            Tolak
                        </button>
                        <button type="button" data-modal-target="modal-supervisor-approve" class="apv-action-btn apv-action-btn--primary">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                            </svg>
                            Setujui
                        </button>
                    </div>
                @elseif($singleStageFinal && in_array($item->status, [\App\Models\LeaveRequest::PENDING_SUPERVISOR, \App\Models\LeaveRequest::PENDING_HR], true))
                    <div class="apv-status-notice apv-status-notice--gray">
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        Pengajuan ini diputuskan final oleh atasan langsung dalam satu tahap.
                    </div>
                @elseif($item->status === \App\Models\LeaveRequest::PENDING_SUPERVISOR)
                    <div class="apv-status-notice apv-status-notice--gray">
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        Menunggu atasan mengetahui pengajuan ini.
                    </div>
                @elseif($isHrStaff && $item->status === \App\Models\LeaveRequest::PENDING_HR && $needsHrdOnly && !$isHrdMaster)
                    <div class="apv-status-notice apv-status-notice--info">
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        Pengajuan dari {{ $item->user->role }} hanya dapat disetujui oleh HRD.
                    </div>
                @elseif($isHrStaff && $item->status === \App\Models\LeaveRequest::PENDING_HR && $needsHrStaffNonCutiPermission && !$isHrdMaster)
                    <div class="apv-status-notice apv-status-notice--info">
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        Akun HR STAFF ini belum diberi akses approve/reject pengajuan non-CUTI dari Manager.
                    </div>
                @endif
            @elseif(!$isRejectedOrBatal && $item->canBeCorrectedBy($user))
                {{-- Non-HR edit & batal --}}
                <div class="apv-action-secondary">
                    <button type="button" data-modal-target="modal-edit-hr" class="apv-action-btn apv-action-btn--secondary">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                        </svg>
                        Edit
                    </button>
                    <button type="button" data-modal-target="modal-delete" class="apv-action-btn apv-action-btn--danger">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                        </svg>
                        Batalkan
                    </button>
                </div>

                @if($canApprove && ($item->status === \App\Models\LeaveRequest::PENDING_HR || $singleStageFinal))
                    <div class="apv-action-primary-row">
                        <button type="button" data-modal-target="modal-reject" class="apv-action-btn apv-action-btn--outline-danger">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                            Tolak
                        </button>
                        <button type="button" data-modal-target="modal-approve" class="apv-action-btn apv-action-btn--primary">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                            </svg>
                            Terima
                        </button>
                    </div>
                @elseif($canApproveAsSupervisor && $item->status === \App\Models\LeaveRequest::PENDING_SUPERVISOR)
                    <div class="apv-action-primary-row">
                        <button type="button" data-modal-target="modal-supervisor-reject" class="apv-action-btn apv-action-btn--outline-danger">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                            Tolak
                        </button>
                        <button type="button" data-modal-target="modal-supervisor-approve" class="apv-action-btn apv-action-btn--primary">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                            </svg>
                            Setujui
                        </button>
                    </div>
                @elseif($singleStageFinal && in_array($item->status, [\App\Models\LeaveRequest::PENDING_SUPERVISOR, \App\Models\LeaveRequest::PENDING_HR], true))
                    <div class="apv-status-notice apv-status-notice--gray">
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        Pengajuan ini diputuskan final oleh atasan langsung dalam satu tahap.
                    </div>
                @elseif($item->status === \App\Models\LeaveRequest::PENDING_SUPERVISOR)
                    <div class="apv-status-notice apv-status-notice--gray">
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        Menunggu atasan mengetahui pengajuan ini.
                    </div>
                @elseif($isHrStaff && $item->status === \App\Models\LeaveRequest::PENDING_HR && $needsHrdOnly && !$isHrdMaster)
                    <div class="apv-status-notice apv-status-notice--info">
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        Pengajuan dari {{ $item->user->role }} hanya dapat disetujui oleh HRD.
                    </div>
                @elseif($isHrStaff && $item->status === \App\Models\LeaveRequest::PENDING_HR && $needsHrStaffNonCutiPermission && !$isHrdMaster)
                    <div class="apv-status-notice apv-status-notice--info">
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        Akun HR STAFF ini belum diberi akses approve/reject pengajuan non-CUTI dari Manager.
                    </div>
                @endif
            @else
                <div class="apv-status-notice apv-status-notice--gray">
                    {{ $statusLabel }}
                </div>
            @endif
        </div>
        </div>
    </div>


    @if($canAdjustApprovedDate)
    <x-modal id="modal-adjust-approved-date" title="Ubah Tanggal Cuti" type="form">
        <form action="{{ route('hr.leave.adjust-date', $item) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="edit-form-group">
                <label class="edit-form-label">Tanggal Sebelumnya</label>
                <input type="text" class="edit-form-input" value="{{ $item->start_date->locale('id')->translatedFormat('l, j F Y') }} ({{ $durationLabel }})" disabled>
            </div>
            <div class="edit-form-group">
                <label for="new_date" class="edit-form-label">Tanggal Baru</label>
                <input type="date" id="new_date" name="new_date" class="edit-form-input" value="{{ old('new_date') }}" required>
                @error('new_date')
                    <small class="form-error">{{ $message }}</small>
                @enderror
            </div>
            <div class="edit-form-group">
                <label for="change_reason" class="edit-form-label">Alasan Perubahan</label>
                <textarea id="change_reason" name="change_reason" rows="3" class="edit-form-textarea" placeholder="Contoh: Permintaan karyawan melalui WhatsApp" required>{{ old('change_reason') }}</textarea>
                @error('change_reason')
                    <small class="form-error">{{ $message }}</small>
                @enderror
            </div>
            <p class="form-helper">Saldo cuti akan dihitung ulang mengikuti hari kerja pada tanggal baru.</p>

            <div class="edit-modal-footer">
                <button type="button" data-modal-close="true" class="edit-btn-cancel">Batal</button>
                <button type="submit" class="edit-btn-save">Simpan Perubahan</button>
            </div>
        </form>
    </x-modal>
    @endif


    {{-- MODAL: Edit HR --}}
    <x-modal id="modal-edit-hr" title="Edit Data Pengajuan" type="form" style="max-width: 720px;">
        <form action="{{ route('hr.leave.update', $item->id) }}" method="POST" id="form-edit-hr" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <div class="edit-modal-content">
                <div class="edit-status-message">
                    <span class="edit-status-icon" aria-hidden="true">
                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </span>
                    <div>
                        <strong>Status pengajuan tetap</strong>
                        <p>Perubahan hanya disimpan; status pengajuan tetap seperti semula.</p>
                    </div>
                </div>
                <div class="edit-section">
                    <div class="edit-section-header">
                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        <span>Informasi Utama</span>
                    </div>
                    <div class="edit-form-group">
                        <label class="edit-form-label">Jenis Pengajuan</label>
                        <select name="type" id="edit_type" class="edit-form-select">
                            @foreach(\App\Enums\LeaveType::cases() as $type)
                                <option value="{{ $type->value }}" @selected(old('type', $typeValue) == $type->value)>{{ $type->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="edit-form-group" id="edit_special_wrapper" style="display: none;">
                        <label class="edit-form-label">Kategori Cuti Khusus</label>
                        <select name="special_leave_detail" class="edit-form-select">
                            <option value="">-- Pilih Kategori --</option>
                            @php
                                $specialList = [
                                    'NIKAH_KARYAWAN' => 'Menikah', 'ISTRI_MELAHIRKAN' => 'Istri Melahirkan',
                                    'ISTRI_KEGUGURAN' => 'Istri Keguguran', 'KHITANAN_ANAK' => 'Khitanan Anak',
                                    'PEMBAPTISAN_ANAK' => 'Pembaptisan Anak', 'NIKAH_ANAK' => 'Pernikahan Anak',
                                    'DEATH_CORE' => 'Kematian Inti', 'DEATH_EXTENDED' => 'Kematian Saudara/Ipar',
                                    'DEATH_HOUSE' => 'Kematian Anggota Rumah', 'HAJI' => 'Ibadah Haji', 'UMROH' => 'Ibadah Umroh',
                                    'CUTI_MELAHIRKAN' => 'Cuti Melahirkan'
                                ];
                            @endphp
                            @foreach($specialList as $code => $label)
                                <option value="{{ $code }}" @selected($item->special_leave_category == $code)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="edit-form-row">
                        <div class="edit-form-group">
                            <label class="edit-form-label">Tanggal Mulai</label>
                            <input type="date" name="start_date" class="edit-form-input" value="{{ old('start_date', $item->start_date->format('Y-m-d')) }}" required>
                        </div>
                        <div class="edit-form-group">
                            <label class="edit-form-label">Tanggal Selesai</label>
                            <input type="date" name="end_date" class="edit-form-input" value="{{ old('end_date', $item->end_date->format('Y-m-d')) }}" required>
                        </div>
                    </div>
                </div>

                <div class="edit-section edit-section--time">
                    <div class="edit-section-header">
                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>Detail Waktu</span>
                    </div>
                    <div class="edit-form-row">
                        <div class="edit-form-group">
                            <label class="edit-form-label">Jam Mulai <span class="edit-optional">(opsional)</span></label>
                            <input type="time" name="start_time" class="edit-form-input" value="{{ $item->start_time ? $item->start_time->format('H:i') : '' }}">
                        </div>
                        <div class="edit-form-group">
                            <label class="edit-form-label">Jam Selesai <span class="edit-optional">(opsional)</span></label>
                            <input type="time" name="end_time" class="edit-form-input" value="{{ $item->end_time ? $item->end_time->format('H:i') : '' }}">
                        </div>
                    </div>
                </div>

                <div class="edit-section edit-section--substitute">
                    <div class="edit-section-header">
                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        <span>Penugasan Pengganti</span>
                    </div>
                    <div class="edit-form-row">
                        <div class="edit-form-group">
                            <label class="edit-form-label">PIC Pengganti</label>
                            <input type="text" name="substitute_pic" class="edit-form-input" placeholder="Nama pengganti" value="{{ $item->substitute_pic }}">
                        </div>
                        <div class="edit-form-group">
                            <label class="edit-form-label">No. HP PIC</label>
                            <input type="text" name="substitute_phone" class="edit-form-input" placeholder="08xxxxxxxxxx" value="{{ $item->substitute_phone }}">
                        </div>
                    </div>
                </div>

                <div class="edit-section edit-section--notes">
                    <div class="edit-section-header">
                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z"/></svg>
                        <span>Catatan</span>
                    </div>
                    <div class="edit-form-row">
                        <div class="edit-form-group">
                            <label class="edit-form-label">Alasan Karyawan</label>
                            <textarea name="reason" rows="3" class="edit-form-textarea" placeholder="Jelaskan alasan pengajuan...">{{ $item->reason }}</textarea>
                        </div>
                        <div class="edit-form-group">
                            <label class="edit-form-label">Catatan HRD <span class="edit-optional">(internal)</span></label>
                            <textarea name="notes_hrd" rows="3" class="edit-form-textarea" placeholder="Catatan untuk karyawan...">{{ $item->notes_hrd }}</textarea>
                        </div>
                    </div>
                </div>

                <div class="apv-status-notice apv-status-notice--info edit-balance-notice">
                    <span>Saldo Cuti Aktual</span>
                    <strong>{{ $leaveBalanceLabel }}</strong>
                </div>

                @if($dailyTreatmentDays->isNotEmpty())
                    @include('hr.leave_requests._daily_treatments', ['radioPrefix' => 'edit-daily'])
                @else
                <div class="edit-section edit-section--warning">
                    <div class="edit-section-header">
                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="12" cy="12" r="9" stroke-width="2"/>
                            <path stroke-linecap="round" stroke-width="2" d="M8 12h8"/>
                        </svg>
                        <span>Jenis Potongan</span>
                    </div>
                    <div class="edit-form-group">
                        <label class="edit-checkbox-wrapper">
                            <input type="radio" name="deduction_mode_edit" value="NONE" {{ $defaultDeductionMode === 'NONE' ? 'checked' : '' }} required>
                            <span>Tanpa Potongan</span>
                        </label>
                        <small style="display: block; margin: 4px 0 12px 24px; color: var(--text-muted, #6B7280); font-size: 12px;">
                            Tidak memotong saldo cuti maupun uang makan.
                        </small>

                        <label class="edit-checkbox-wrapper">
                            <input type="radio" name="deduction_mode_edit" value="LEAVE_BALANCE" {{ $defaultDeductionMode === 'LEAVE_BALANCE' ? 'checked' : '' }} required>
                            <span>Potong Cuti</span>
                        </label>
                        <small style="display: block; margin: 4px 0 12px 24px; color: var(--text-muted, #6B7280); font-size: 12px;">
                            Saldo dipotong otomatis berdasarkan hari kerja efektif pada tanggal yang dipilih.
                        </small>

                        <label class="edit-checkbox-wrapper">
                            <input type="radio" name="deduction_mode_edit" value="LEAVE_BALANCE_HALF_DAY" {{ $defaultDeductionMode === 'LEAVE_BALANCE_HALF_DAY' ? 'checked' : '' }} required>
                            <span>Potong Cuti Setengah Hari (0,5)</span>
                        </label>
                        <small style="display: block; margin: 4px 0 12px 24px; color: var(--text-muted, #6B7280); font-size: 12px;">
                            Saldo cuti karyawan dipotong sebesar 0,5 hari.
                        </small>

                        <label class="edit-checkbox-wrapper">
                            <input type="radio" name="deduction_mode_edit" value="MEAL_ALLOWANCE" {{ $defaultDeductionMode === 'MEAL_ALLOWANCE' ? 'checked' : '' }} required>
                            <span>Potong UM (Uang Makan)</span>
                        </label>
                        <small style="display: block; margin-top: 4px; color: #92400e; font-size: 12px; margin-left: 24px;">
                            Tidak memotong saldo cuti. Potongan cuti lama pada pengajuan ini akan dikembalikan.
                        </small>
                    </div>
                </div>
                @endif

                <div class="edit-section edit-section--upload">
                    <div class="edit-section-header">
                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        <span>Lampiran</span>
                    </div>
                    <div class="edit-upload-area">
                        <input type="file" name="photos[]" id="edit_photo" class="edit-upload-input" accept="image/*,.pdf" multiple data-max-file-size="8388608" data-max-file-label="8 MB">
                        <label for="edit_photo" class="edit-upload-label">
                            <svg width="24" height="24" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/></svg>
                            <span>Klik untuk upload beberapa file atau drag file ke sini</span>
                            <small>JPG, PNG, PDF (maks. 3 file, masing-masing max 8MB)</small>
                        </label>
                        <div id="edit_photo_preview" class="edit-upload-preview" hidden></div>
                        @if($hasEvidence)
                        <div class="edit-current-file">
                            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            Lampiran tersimpan: {{ count($evidenceFiles) }} file
                        </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="edit-section edit-section--notes">
                <div class="edit-form-group" style="padding: 0 20px;">
                    <label class="edit-form-label" for="edit_reason">
                        Alasan Perubahan <span class="edit-optional" id="edit_reason_hint">(wajib bila tanggal atau perlakuan potongan berubah)</span>
                    </label>
                    <textarea name="edit_reason" id="edit_reason" rows="2" maxlength="1000" class="edit-form-textarea" placeholder="Jelaskan alasan perubahan. Hanya terlihat di riwayat HR.">{{ old('edit_reason') }}</textarea>
                    @error('edit_reason')
                        <small style="color: var(--error, #EF4444);">{{ $message }}</small>
                    @enderror
                </div>
            </div>

            <div class="edit-modal-footer">
                <span class="edit-footer-hint">Pastikan data sudah sesuai sebelum disimpan.</span>
                <button type="button" data-modal-close="true" class="edit-btn-cancel">Batal</button>
                <button type="submit" class="edit-btn-save">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </x-modal>

    {{-- MODAL: Delete / Cancel --}}
    <x-modal id="modal-delete" title="Yakin Ingin Membatalkan?" variant="danger" type="form">
        <form action="{{ route('leave-requests.destroy', $item->id) }}" method="POST">
            @csrf
            @method('DELETE')
            <p style="margin:0; color:var(--text-secondary, #374151);">
                Pengajuan ini akan dibatalkan dan tidak akan diproses lebih lanjut.
            </p>
            <p style="margin:8px 0 0 0; font-size:0.85rem; color:var(--text-muted, #6B7280);">
                Data tetap tersimpan sebagai riwayat.
            </p>
            <div style="margin-top:20px; display:flex; justify-content:flex-end; gap:10px;">
                <button type="button" data-modal-close="true" class="edit-btn-cancel" style="padding:8px 16px;">Batal</button>
                <button type="submit" class="edit-btn-danger" style="padding:8px 16px;">Ya, Batalkan</button>
            </div>
        </form>
    </x-modal>

    {{-- MODAL: Reject --}}
    <x-modal id="modal-reject" title="Tolak Pengajuan Ini?" variant="danger" type="form">
        <form action="{{ route('hr.leave.reject', $item) }}" method="POST" style="width:100%;">
            @csrf
            <p style="margin:0 0 12px 0; color:var(--text-secondary, #374151);">
                Berikan alasan penolakan agar karyawan dapat memahami keputusannya.
            </p>
            <div class="edit-form-group">
                <label class="edit-form-label">Alasan Penolakan <span style="color:var(--error, #EF4444)">*</span></label>
                <textarea name="notes_hrd" rows="3" class="edit-form-textarea" placeholder="Contoh: Kuota cuti tahunan sudah habis / Dokumen tidak lengkap." required></textarea>
            </div>
            <div style="margin-top:20px; display:flex; justify-content:flex-end; gap:10px;">
                <button type="button" data-modal-close="true" class="edit-btn-cancel" style="padding:8px 16px;">Batal</button>
                <button type="submit" class="edit-btn-danger" style="padding:8px 16px;">Ya, Tolak</button>
            </div>
        </form>
    </x-modal>

    {{-- MODAL: Approve --}}
    <x-modal id="modal-approve" title="Terima Pengajuan Ini?" variant="success" type="form">
        <form action="{{ route('hr.leave.approve', $item) }}" method="POST" style="width:100%;">
            @csrf
            <p style="margin:0 0 12px 0; color:var(--text-secondary, #374151);">
                Pengajuan akan disetujui dan diproses sesuai kebijakan yang berlaku.
            </p>

            @if($dailyTreatmentDays->isNotEmpty())
                @if($isTypeIzin)
                <div class="edit-form-group" style="margin-bottom:15px; background:var(--gray-50, #F5F7FA); padding:12px; border-radius:10px; border:1px solid var(--border-light, #E5E7EB);">
                    <label class="edit-checkbox-wrapper">
                        <input type="checkbox" name="auto_deduct_leave" value="1" id="auto_deduct_leave" onchange="toggleAutomaticLeaveDeduction()">
                        <span>Potong Cuti Otomatis</span>
                    </label>
                    <small style="display:block; margin-top:8px; color:var(--text-muted, #6B7280); font-size:12px; margin-left:24px;">
                        Estimasi potongan otomatis: {{ $automaticDeductionLabel }} hari. Minggu tidak dipotong; Sabtu mengikuti pola kerja karyawan.
                    </small>
                    @if($automaticUncoveredDates)
                    <small style="display:block; margin-top:6px; color:var(--error, #EF4444); font-size:12px; margin-left:24px;">
                        {{ $automaticUncoveredDateLabel }} tidak dipotong karena saldo cuti habis.
                    </small>
                    @endif
                </div>
                @endif
                <div id="approve-daily-treatments">
                    <p style="margin:0 0 8px; color:var(--text-secondary, #374151); font-size:12px; font-weight:600;">Potong Cuti Manual</p>
                    @include('hr.leave_requests._daily_treatments', ['radioPrefix' => 'approve-daily'])
                </div>
            @else
            @if($isTypeSakit)
            <div class="edit-form-group" style="margin-bottom: 15px; background: var(--gray-50, #F5F7FA); padding: 12px; border-radius: 10px; border: 1px solid var(--border-light, #E5E7EB);">
                <label class="edit-checkbox-wrapper">
                    <input type="checkbox" name="deduct_leave_sakit" value="1" id="deduct_leave_sakit" onclick="toggleSakitOptions()">
                    <span>Potong Cuti?</span>
                </label>
                <div id="sakit-deduct-options" style="display:none; margin-top: 10px; margin-left: 24px;">
                    <label class="edit-radio-wrapper">
                        <input type="radio" name="deduct_amount_sakit" value="1">
                        <span>Potong Cuti (Full)</span>
                    </label>
                    <label class="edit-radio-wrapper">
                        <input type="radio" name="deduct_amount_sakit" value="0.5">
                        <span>Potong Cuti Setengah Hari (0.5)</span>
                    </label>
                </div>
                @if($balance <= 0)
                <div id="sakit-um-notice" style="margin-top: 8px; margin-left: 24px; display:none;">
                    <small style="color: var(--error, #EF4444); font-size: 12px;">* Saldo cuti habis, pilih Potong UM jika potongan uang makan berlaku.</small>
                </div>
                @endif
                <small style="display: block; margin-top: 8px; color: var(--text-muted, #6B7280); font-size: 12px; margin-left: 24px;">
                    Opsional. Kosongkan jika tidak ada potongan cuti maupun UM.
                </small>
            </div>
            @endif

            @if($isTypeSakit)
            <div class="edit-form-group" style="margin-bottom: 15px; background: rgba(245, 158, 11, 0.08); padding: 12px; border-radius: 10px; border: 1px solid rgba(245, 158, 11, 0.25);">
                <label class="edit-checkbox-wrapper">
                    <input type="checkbox" name="deduct_um" value="1" id="deduct_um_sakit" onclick="toggleSakitUmOption()">
                    <span style="color: #92400e;">Potong UM (Uang Makan)</span>
                </label>
                <small style="display: block; margin-top: 4px; color: #92400e; font-size: 12px; margin-left: 24px;">
                    Centang jika potongan uang makan berlaku untuk pengajuan sakit ini.
                </small>
            </div>
            @endif

            @if($isTypeIzin)
            <div class="edit-form-group" style="margin-bottom: 15px; background: var(--gray-50, #F5F7FA); padding: 12px; border-radius: 10px; border: 1px solid var(--border-light, #E5E7EB);">
                <label class="edit-checkbox-wrapper">
                    <input type="checkbox" name="deduct_leave_izin" value="1" id="deduct_leave_izin" onclick="toggleIzinOptions()">
                    <span>Potong Cuti?</span>
                </label>
                <div id="izin-deduct-options" style="display:none; margin-top: 10px; margin-left: 24px;">
                    <label class="edit-radio-wrapper">
                        <input type="radio" name="deduct_amount_izin" value="1">
                        <span>Potong Cuti (Full)</span>
                    </label>
                    <label class="edit-radio-wrapper">
                        <input type="radio" name="deduct_amount_izin" value="0.5">
                        <span>Potong Cuti Setengah Hari (0.5)</span>
                    </label>
                </div>
                @if($balance <= 0)
                <div id="izin-um-notice" style="margin-top: 8px; margin-left: 24px;">
                    <small style="color: var(--error, #EF4444); font-size: 12px;">* Saldo cuti habis, pilih Potong UM jika potongan uang makan berlaku.</small>
                </div>
                @endif
                <small style="display: block; margin-top: 8px; color: var(--text-muted, #6B7280); font-size: 12px; margin-left: 24px;">
                    Opsional. Kosongkan jika tidak ada potongan cuti maupun UM.
                </small>
            </div>
            @endif

            @if($isTypeIzin)
            <div class="edit-form-group" style="margin-bottom: 15px; background: rgba(245, 158, 11, 0.08); padding: 12px; border-radius: 10px; border: 1px solid rgba(245, 158, 11, 0.25);">
                <label class="edit-checkbox-wrapper">
                    <input type="checkbox" name="deduct_um" value="1" id="deduct_um_izin" onclick="toggleIzinUmOption()">
                    <span style="color: #92400e;">Potong UM (Uang Makan)</span>
                </label>
                <small style="display: block; margin-top: 4px; color: #92400e; font-size: 12px; margin-left: 24px;">
                    Centang jika potongan uang makan berlaku untuk pengajuan izin ini.
                </small>
            </div>
            @endif
            @endif

            <div class="edit-form-group">
                <label class="edit-form-label">Catatan HRD (Opsional)</label>
                <textarea name="notes_hrd" rows="2" class="edit-form-textarea" placeholder="Contoh: Potong uang makan."></textarea>
                <small style="font-size:11px; color:var(--text-muted, #6B7280);">Karyawan dapat melihat catatan ini.</small>
            </div>

            <div style="margin-top:20px; display:flex; justify-content:flex-end; gap:10px;">
                <button type="button" data-modal-close="true" class="edit-btn-cancel" style="padding:8px 16px;">Batal</button>
                <button type="submit" class="edit-btn-success" style="padding:8px 16px;">Ya, Terima</button>
            </div>
        </form>
    </x-modal>

    @if($canApproveAsSupervisor && $item->status === \App\Models\LeaveRequest::PENDING_SUPERVISOR)
    {{-- MODAL: Supervisor Approve --}}
    <x-modal id="modal-supervisor-approve" title="Setujui Pengajuan Ini?" variant="success" type="form">
        <form action="{{ route('approval.approve', $item) }}" method="POST" style="width:100%;">
            @csrf
            <p style="margin:0 0 12px 0; color:var(--text-secondary, #374151);">
                Anda akan menyetujui pengajuan dari <strong>{{ $item->user->name }}</strong> sebagai atasan langsung.
            </p>
            <div class="edit-form-group">
                <label class="edit-form-label">Catatan Atasan (Opsional)</label>
                <textarea name="notes" rows="2" class="edit-form-textarea" placeholder="Contoh: Disetujui."></textarea>
            </div>
            <div style="margin-top:20px; display:flex; justify-content:flex-end; gap:10px;">
                <button type="button" data-modal-close="true" class="edit-btn-cancel" style="padding:8px 16px;">Batal</button>
                <button type="submit" class="edit-btn-success" style="padding:8px 16px;">Ya, Setujui</button>
            </div>
        </form>
    </x-modal>

    {{-- MODAL: Supervisor Reject --}}
    <x-modal id="modal-supervisor-reject" title="Tolak Pengajuan Ini?" variant="danger" type="form">
        <form action="{{ route('approval.reject', $item) }}" method="POST" style="width:100%;">
            @csrf
            <p style="margin:0 0 12px 0; color:var(--text-secondary, #374151);">
                Anda akan menolak pengajuan dari <strong>{{ $item->user->name }}</strong>.
            </p>
            <div style="margin-top:20px; display:flex; justify-content:flex-end; gap:10px;">
                <button type="button" data-modal-close="true" class="edit-btn-cancel" style="padding:8px 16px;">Batal</button>
                <button type="submit" class="edit-btn-danger" style="padding:8px 16px;">Ya, Tolak</button>
            </div>
        </form>
    </x-modal>
    @endif


    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const automaticLeavePlan = @json($automaticLeavePlan ?? ['decisions' => [], 'uncovered_dates' => []]);

            window.toggleAutomaticLeaveDeduction = function() {
                const checkbox = document.getElementById('auto_deduct_leave');
                const manualTreatments = document.getElementById('approve-daily-treatments');
                if (!checkbox || !manualTreatments) return;

                manualTreatments.querySelectorAll('select').forEach((select) => {
                    const date = select.name.match(/\[([^\]]+)\]/)?.[1];
                    if (checkbox.checked && date && automaticLeavePlan.decisions[date]) {
                        select.value = automaticLeavePlan.decisions[date];
                    }

                    const marker = select.parentElement.querySelector('[data-auto-deduction-marker]');
                    if (marker && date) {
                        marker.hidden = !checkbox.checked || !automaticLeavePlan.uncovered_dates.includes(date);
                    }
                });
            };

            document.querySelectorAll('#approve-daily-treatments select').forEach((select) => {
                select.addEventListener('change', () => {
                    const checkbox = document.getElementById('auto_deduct_leave');
                    if (!checkbox || !checkbox.checked) return;

                    checkbox.checked = false;
                    window.toggleAutomaticLeaveDeduction();
                });
            });

            // Toggle SAKIT deduct options
            window.toggleSakitOptions = function() {
                const checkbox = document.getElementById('deduct_leave_sakit');
                const optionsDiv = document.getElementById('sakit-deduct-options');
                const noticeDiv = document.getElementById('sakit-um-notice');
                const umCheckbox = document.getElementById('deduct_um_sakit');
                if (checkbox && optionsDiv) {
                    optionsDiv.style.display = checkbox.checked ? 'block' : 'none';
                }
                if (noticeDiv) {
                    noticeDiv.style.display = checkbox && checkbox.checked ? 'block' : 'none';
                }
                if (checkbox && checkbox.checked && umCheckbox) {
                    umCheckbox.checked = false;
                }
            };

            window.toggleSakitUmOption = function() {
                const umCheckbox = document.getElementById('deduct_um_sakit');
                const cutiCheckbox = document.getElementById('deduct_leave_sakit');
                const optionsDiv = document.getElementById('sakit-deduct-options');
                const noticeDiv = document.getElementById('sakit-um-notice');
                if (umCheckbox && umCheckbox.checked && cutiCheckbox) {
                    cutiCheckbox.checked = false;
                    if (optionsDiv) {
                        optionsDiv.style.display = 'none';
                    }
                    if (noticeDiv) {
                        noticeDiv.style.display = 'none';
                    }
                }
            };

            // Toggle IZIN deduct options
            window.toggleIzinOptions = function() {
                const checkbox = document.getElementById('deduct_leave_izin');
                const optionsDiv = document.getElementById('izin-deduct-options');
                const umCheckbox = document.getElementById('deduct_um_izin');
                if (checkbox && optionsDiv) {
                    optionsDiv.style.display = checkbox.checked ? 'block' : 'none';
                }
                if (checkbox && checkbox.checked && umCheckbox) {
                    umCheckbox.checked = false;
                }
            };

            window.toggleIzinUmOption = function() {
                const umCheckbox = document.getElementById('deduct_um_izin');
                const cutiCheckbox = document.getElementById('deduct_leave_izin');
                const optionsDiv = document.getElementById('izin-deduct-options');
                if (umCheckbox && umCheckbox.checked && cutiCheckbox) {
                    cutiCheckbox.checked = false;
                    if (optionsDiv) {
                        optionsDiv.style.display = 'none';
                    }
                }
            };

            // Edit modal: type select toggle special leave
            const typeSelect = document.getElementById('edit_type');
            const specialWrapper = document.getElementById('edit_special_wrapper');
            if (typeSelect && specialWrapper) {
                typeSelect.addEventListener('change', function() {
                    specialWrapper.style.display = this.value === 'CUTI_KHUSUS' ? 'block' : 'none';
                });
                if (typeSelect.value === 'CUTI_KHUSUS') {
                    specialWrapper.style.display = 'block';
                }
            }

            // Edit HR: sesuaikan pilihan per tanggal dengan rentang yang dipilih.
            const editForm = document.getElementById('form-edit-hr');
            const startDate = editForm?.querySelector('[name="start_date"]');
            const endDate = editForm?.querySelector('[name="end_date"]');
            const treatmentBody = editForm?.querySelector('[data-daily-treatment-table] tbody');
            if (startDate && endDate && treatmentBody && treatmentBody.rows.length) {
                const savedTreatments = @json(old('daily_treatments', []));
                const rowsByDate = new Map();
                Array.from(treatmentBody.rows).forEach((row) => {
                    const date = row.querySelector('select')?.name.match(/\[([^\]]+)\]/)?.[1];
                    if (date) rowsByDate.set(date, row);
                });
                const templateRow = treatmentBody.rows[0].cloneNode(true);

                const syncEditDates = () => {
                    const isOffSpv = typeSelect?.value === 'OFF_SPV';
                    endDate.readOnly = isOffSpv;
                    if (isOffSpv) endDate.value = startDate.value;
                    if (!startDate.value || !endDate.value || startDate.value > endDate.value) return;

                    const first = new Date(`${startDate.value}T00:00:00Z`);
                    const last = new Date(`${endDate.value}T00:00:00Z`);
                    if (Number.isNaN(first.getTime()) || Number.isNaN(last.getTime())) return;

                    const visibleDates = new Set();
                    for (const date = new Date(first); date <= last; date.setUTCDate(date.getUTCDate() + 1)) {
                        const dateKey = date.toISOString().slice(0, 10);
                        visibleDates.add(dateKey);
                        let row = rowsByDate.get(dateKey);
                        if (!row) {
                            row = templateRow.cloneNode(true);
                            const dateCell = row.cells[0];
                            const isSunday = date.getUTCDay() === 0;
                            const dateLabel = `${dateKey.slice(8, 10)}/${dateKey.slice(5, 7)}/${dateKey.slice(2, 4)}`;
                            dateCell.textContent = dateLabel;
                            dateCell.style.color = isSunday ? 'var(--error, #EF4444)' : '';
                            if (isSunday) {
                                const sundayLabel = document.createElement('small');
                                sundayLabel.style.cssText = 'display:block; margin-top:3px; font-size:11px; font-weight:400;';
                                sundayLabel.textContent = 'Hari Minggu';
                                dateCell.appendChild(sundayLabel);
                            }

                            const select = row.querySelector('select');
                            select.id = `edit-daily-${dateKey.replace(/-/g, '')}-treatment`;
                            select.name = `daily_treatments[${dateKey}]`;
                            select.setAttribute('aria-label', `${dateLabel} - Perlakuan`);
                            const placeholder = document.createElement('option');
                            placeholder.value = '';
                            placeholder.textContent = '-- Pilih perlakuan --';
                            placeholder.disabled = true;
                            select.prepend(placeholder);
                            select.value = savedTreatments[dateKey] ?? '';

                            const marker = row.querySelector('[data-auto-deduction-marker]');
                            if (marker) marker.dataset.autoDeductionMarker = dateKey;
                            rowsByDate.set(dateKey, row);
                        }
                        treatmentBody.appendChild(row);
                    }

                    rowsByDate.forEach((row, dateKey) => {
                        if (!visibleDates.has(dateKey)) row.remove();
                    });
                };

                startDate.addEventListener('input', syncEditDates);
                startDate.addEventListener('change', syncEditDates);
                endDate.addEventListener('input', syncEditDates);
                endDate.addEventListener('change', syncEditDates);
                typeSelect?.addEventListener('change', syncEditDates);
                syncEditDates();
            }

            // Alasan perubahan wajib bila tanggal atau perlakuan potongan berubah.
            const reasonField = document.getElementById('edit_reason');
            if (editForm && reasonField) {
                const initial = new FormData(editForm);
                const watched = (name) => name === 'start_date' || name === 'end_date'
                    || name.startsWith('daily_treatments[') || name === 'deduction_mode_edit' || name === 'deduct_um_edit';
                const updateReasonRequired = () => {
                    const now = new FormData(editForm);
                    const keys = new Set([...initial.keys(), ...now.keys()]);
                    reasonField.required = [...keys].some((key) => watched(key) && initial.get(key) !== now.get(key));
                };
                editForm.addEventListener('input', updateReasonRequired);
                editForm.addEventListener('change', updateReasonRequired);
                updateReasonRequired();
            }

            // Edit modal: file upload preview
            const photoInput = document.getElementById('edit_photo');
            const photoPreview = document.getElementById('edit_photo_preview');
            if (photoInput) {
                photoInput.addEventListener('change', function() {
                    const label = this.nextElementSibling;
                    if (label && label.classList.contains('edit-upload-label')) {
                        const span = label.querySelector('span');
                        if (span) span.textContent = this.files.length
                            ? `${this.files.length} file dipilih`
                            : 'Klik untuk upload beberapa file atau drag file ke sini';
                    }

                    if (!photoPreview) return;

                    photoPreview.innerHTML = '';
                    Array.from(this.files).forEach((file) => {
                        const item = document.createElement('div');
                        item.className = 'edit-upload-preview-item';

                        if (file.type.startsWith('image/')) {
                            const image = document.createElement('img');
                            image.src = URL.createObjectURL(file);
                            image.alt = file.name;
                            item.appendChild(image);
                        } else {
                            const name = document.createElement('span');
                            name.textContent = file.name;
                            item.appendChild(name);
                        }

                        photoPreview.appendChild(item);
                    });
                    photoPreview.hidden = this.files.length === 0;
                });
            }
        });
    </script>

    <style>
        /* ========================================== */
        /* PAGE LAYOUT                                */
        /* ========================================== */
        .apv-detail-page {
            display: flex;
            flex-direction: column;
            gap: 12px;
            padding-bottom: 160px;
        }
        @media (min-width: 768px) {
            .apv-detail-page {
                padding-bottom: 120px;
            }
        }
        @media (min-width: 1024px) {
            .apv-detail-page {
                padding-bottom: 100px;
            }
        }
        .apv-detail-body {
            display: flex;
            flex-direction: column;
            gap: 12px;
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
        .section-icon svg { width: 16px; height: 16px; }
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
        /* ALERTS                                     */
        /* ========================================== */
        .apv-alert {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 16px;
            border-radius: 12px;
            font-size: 13px;
            font-weight: 500;
        }
        .apv-alert--success {
            background: rgba(34, 197, 94, 0.08);
            border: 1px solid rgba(34, 197, 94, 0.25);
            color: #16a34a;
        }
        .apv-alert--error {
            background: rgba(239, 68, 68, 0.08);
            border: 1px solid rgba(239, 68, 68, 0.25);
            color: #dc2626;
        }

        /* ========================================== */
        /* BACK BUTTON (KIMI.md pattern)              */
        /* ========================================== */
        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            height: 36px;
            padding: 0 12px 0 10px;
            background: var(--white, #fff);
            border: 1px solid var(--border-light, #E5E7EB);
            border-radius: 10px;
            color: var(--text-muted, #6B7280);
            text-decoration: none;
            transition: all 0.15s ease;
            flex-shrink: 0;
            box-shadow: 0 1px 2px rgba(0,0,0,0.04);
            align-self: flex-start;
            cursor: pointer;
            font-family: inherit;
            font-size: 0.75rem;
            font-weight: 600;
        }
        .back-btn:hover {
            border-color: var(--primary, #145DA0);
            color: var(--primary, #145DA0);
            background: var(--gray-50, #F5F7FA);
        }
        .back-btn:hover svg { transform: translateX(-2px); }
        .back-btn svg { transition: transform 0.2s ease; flex-shrink: 0; }

        /* ========================================== */
        /* CARDS                                      */
        /* ========================================== */
        .apv-card {
            background: var(--white, #FFFFFF);
            border-radius: 16px;
            padding: 20px;
            border: 1px solid var(--border-light, #E5E7EB);
            box-shadow: 0 1px 3px rgba(0,0,0,0.04);
        }
        .apv-section-title {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.875rem;
            font-weight: 700;
            color: var(--text-primary, #111827);
            margin-bottom: 16px;
            padding-bottom: 12px;
            border-bottom: 1px solid var(--border-light, #E5E7EB);
        }
        .apv-section-title svg {
            color: var(--primary, #145DA0);
            flex-shrink: 0;
        }

        /* ========================================== */
        /* CARD HEADER (Employee)                     */
        /* ========================================== */
        .apv-card-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 16px;
        }
        .apv-avatar {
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
        .apv-avatar--lg {
            width: 52px;
            height: 52px;
            font-size: 1.25rem;
            border-radius: 12px;
        }
        .apv-card-header-info {
            flex: 1;
            min-width: 0;
            display: flex;
            flex-direction: column;
            gap: 4px;
        }
        .apv-employee-name {
            margin: 0;
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--text-primary, #111827);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .apv-employee-meta {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 4px;
            font-size: 0.75rem;
            color: var(--text-muted, #6B7280);
        }
        .apv-role-chip {
            background: var(--gray-50, #F5F7FA);
            color: var(--text-muted, #6B7280);
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 0.65rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }
        .apv-meta-dot { color: var(--border-light, #E5E7EB); }

        .apv-card-header-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-top: 14px;
            border-top: 1px solid var(--border-light, #E5E7EB);
            gap: 8px;
            flex-wrap: wrap;
        }
        .apv-submit-time {
            font-size: 0.75rem;
            color: var(--text-muted, #6B7280);
        }

        /* ========================================== */
        /* BALANCE CHIP                               */
        /* ========================================== */
        .hr-balance-chip {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 14px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 600;
            width: fit-content;
        }
        .hr-balance--ok {
            background: rgba(34, 197, 94, 0.08);
            color: #15803d;
            border: 1px solid rgba(34, 197, 94, 0.25);
        }
        .hr-balance--low {
            background: rgba(239, 68, 68, 0.08);
            color: #b91c1c;
            border: 1px solid rgba(239, 68, 68, 0.25);
        }

        /* ========================================== */
        /* BADGES                                     */
        /* ========================================== */
        .apv-badge {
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
            flex-shrink: 0;
        }
        .apv-badge--success { background: rgba(34, 197, 94, 0.1); color: #15803d; }
        .apv-badge--error   { background: rgba(239, 68, 68, 0.1); color: #b91c1c; }
        .apv-badge--warning { background: rgba(245, 158, 11, 0.1); color: #a16207; }
        .apv-badge--teal    { background: rgba(20, 184, 166, 0.1); color: #0f766e; border: 1px solid rgba(20, 184, 166, 0.2); }
        .apv-badge--gray    { background: #F8FAFC; color: var(--text-secondary, #374151); }

        /* Type badge */
        .apv-type {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 5px 10px;
            border-radius: 8px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        .apv-type--default { background: #F8FAFC; color: var(--text-secondary, #374151); }
        .apv-type--cuti    { background: rgba(59, 130, 246, 0.1); color: var(--info, #3B82F6); }
        .apv-type--sakit   { background: rgba(245, 158, 11, 0.1); color: #b45309; }
        .apv-type--izin    { background: rgba(20, 93, 160, 0.08); color: var(--primary, #145DA0); }
        .apv-type--dinas   { background: rgba(147, 51, 234, 0.1); color: var(--purple, #9333EA); }

        .apv-cuti-khusus-badge {
            font-size: 0.75rem;
            font-weight: 600;
            background: rgba(59, 130, 246, 0.1);
            color: var(--info, #3B82F6);
            padding: 5px 10px;
            border-radius: 8px;
        }
        .apv-duration-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            background: var(--gray-50, #F5F7FA);
            padding: 4px 10px;
            border-radius: 8px;
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--text-secondary, #6B7280);
        }

        /* ========================================== */
        /* DETAIL ROWS                                */
        /* ========================================== */
        .apv-detail-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid var(--border-light, #E5E7EB);
            gap: 12px;
        }
        .apv-detail-row:last-child { border-bottom: none; padding-bottom: 0; }
        .apv-detail-row:first-child { padding-top: 0; }
        .apv-detail-row--full {
            flex-direction: column;
            align-items: flex-start;
            gap: 8px;
        }
        .apv-detail-label {
            font-size: 0.6875rem;
            font-weight: 600;
            color: var(--text-muted, #6B7280);
            text-transform: uppercase;
            letter-spacing: 0.04em;
            flex-shrink: 0;
        }

        /* ========================================== */
        /* DATE & TIME                                */
        /* ========================================== */
        .apv-date-display {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 6px;
            font-size: 0.875rem;
            font-weight: 600;
            color: var(--text-primary, #111827);
        }
        .apv-date-display svg { color: var(--text-muted, #6B7280); flex-shrink: 0; }
        .apv-date-sep { color: var(--text-muted, #6B7280); font-weight: 400; }
        .apv-time-display {
            font-size: 0.875rem;
            font-weight: 600;
            color: var(--text-primary, #111827);
        }

        /* ========================================== */
        /* WARNING BANNER                             */
        /* ========================================== */
        .apv-warning-banner {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            background: rgba(245, 158, 11, 0.08);
            border: 1px solid rgba(245, 158, 11, 0.25);
            border-radius: 10px;
            padding: 12px 14px;
            margin-top: 8px;
        }
        .apv-warning-banner svg { color: #d97706; flex-shrink: 0; margin-top: 2px; }
        .apv-warning-title {
            display: block;
            font-size: 0.75rem;
            font-weight: 700;
            color: #92400e;
            margin-bottom: 2px;
        }
        .apv-warning-text {
            font-size: 0.8125rem;
            font-weight: 600;
            color: #92400e;
        }

        /* ========================================== */
        /* REASON BOX                                 */
        /* ========================================== */
        .apv-reason-box {
            background: var(--gray-50, #F5F7FA);
            border: 1px solid var(--border-light, #E5E7EB);
            border-radius: 10px;
            padding: 14px;
            font-size: 0.875rem;
            color: var(--text-primary, #111827);
            line-height: 1.7;
            width: 100%;
            box-sizing: border-box;
        }

        /* ========================================== */
        /* PIC BOX                                    */
        /* ========================================== */
        .apv-pic-box {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.875rem;
            font-weight: 500;
            color: var(--text-primary, #111827);
            flex-wrap: wrap;
        }
        .apv-pic-box svg { color: var(--text-muted, #6B7280); flex-shrink: 0; }
        .apv-pic-phone { font-size: 0.75rem; color: var(--text-muted, #6B7280); }

        /* ========================================== */
        /* APPROVER BOX                               */
        /* ========================================== */
        .apv-approver-box {
            display: flex;
            align-items: center;
            gap: 10px;
            width: 100%;
        }
        .apv-approver-info {
            display: flex;
            flex-direction: column;
            gap: 2px;
        }
        .apv-approver-name {
            font-size: 0.875rem;
            font-weight: 600;
            color: var(--text-primary, #111827);
        }
        .apv-approver-time { font-size: 0.75rem; color: var(--text-muted, #6B7280); }

        /* ========================================== */
        /* HR NOTE BOXES                              */
        /* ========================================== */
        .hr-note-box {
            border-radius: 10px;
            padding: 14px 16px;
            border: 1px solid;
            margin-top: 10px;
        }
        .hr-note-header {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            margin-bottom: 8px;
        }
        .hr-note-content {
            font-size: 0.8125rem;
            line-height: 1.6;
        }
        .hr-note--warning {
            background: rgba(245, 158, 11, 0.06);
            border-color: rgba(245, 158, 11, 0.2);
        }
        .hr-note--warning .hr-note-header { color: #92400e; }
        .hr-note--warning .hr-note-content { color: #92400e; }
        .hr-note--error {
            background: rgba(239, 68, 68, 0.06);
            border-color: rgba(239, 68, 68, 0.2);
        }
        .hr-note--error .hr-note-header { color: #b91c1c; }
        .hr-note--error .hr-note-content { color: #b91c1c; }
        .hr-note--info {
            background: rgba(59, 130, 246, 0.06);
            border-color: rgba(59, 130, 246, 0.2);
        }
        .hr-note--info .hr-note-header { color: #1d4ed8; }
        .hr-note--info .hr-note-content { color: #1e3a8a; }
        .hr-note--system {
            background: rgba(245, 158, 11, 0.04);
            border-color: rgba(245, 158, 11, 0.15);
        }
        .hr-note--system .hr-note-header { color: #a16207; }
        .hr-note--system .hr-note-content { color: #92400e; }

        /* ========================================== */
        /* PHOTO                                      */
        /* ========================================== */
        .apv-photo-preview {
            position: relative;
            width: 100%;
            border-radius: 12px;
            overflow: hidden;
            border: 1px solid var(--border-light, #E5E7EB);
            cursor: pointer;
        }
        .apv-photo-preview img {
            width: 100%;
            height: auto;
            display: block;
            max-height: 300px;
            object-fit: cover;
        }
        .apv-file-preview {
            min-height: 180px;
            padding: 24px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 8px;
            background: var(--gray-100, #F8FAFC);
            color: var(--text-muted, #6B7280);
            text-align: center;
        }
        .apv-file-preview strong {
            color: var(--primary, #145DA0);
            font-size: 0.8rem;
        }
        .apv-file-preview span {
            max-width: 100%;
            color: var(--text-secondary, #374151);
            font-size: 0.75rem;
            overflow-wrap: anywhere;
        }
        .apv-photo-overlay {
            position: absolute;
            inset: 0;
            background: rgba(0,0,0,0.4);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 4px;
            opacity: 0;
            transition: opacity 0.2s;
        }
        .apv-photo-preview:hover .apv-photo-overlay { opacity: 1; }
        .apv-photo-overlay span { color: #fff; font-size: 0.75rem; font-weight: 600; }
        .apv-evidence-list { display: grid; gap: 8px; }
        .apv-evidence-list--vertical {
            max-height: 360px;
            overflow-y: auto;
            padding-right: 4px;
        }
        .apv-evidence-list--vertical .apv-photo-preview { margin-bottom: 0 !important; }
        .apv-evidence-list--vertical .apv-photo-preview img {
            height: 112px;
            max-height: none;
            object-fit: cover;
        }
        .apv-evidence-list--vertical .apv-file-preview { min-height: 112px; }

        /* ========================================== */
        /* MAP                                        */
        /* ========================================== */
        .apv-map-container {
            position: relative;
            padding-bottom: 56.25%;
            height: 0;
            overflow: hidden;
            border-radius: 12px;
            border: 1px solid var(--border-light, #E5E7EB);
            width: 100%;
            box-sizing: border-box;
        }
        .apv-map-container iframe {
            position: absolute;
            top: 0; left: 0;
            width: 100%; height: 100%;
            border: 0;
        }
        .apv-link-map {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 0.8125rem;
            font-weight: 600;
            color: var(--primary, #145DA0);
            text-decoration: none;
            margin-top: 8px;
        }
        .apv-link-map:hover { color: var(--primary-dark, #0A3D62); }
        .apv-link-map svg { flex-shrink: 0; }
        .apv-accuracy { font-weight: 400; color: var(--text-muted, #6B7280); }

        /* ========================================== */
        /* FIXED ACTION BAR                           */
        /* ========================================== */
        .apv-action-bar {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            z-index: 50;
            background: transparent;
            border: none;
            box-shadow: none;
            padding: 0;
            pointer-events: none;
            transition: left 0.35s cubic-bezier(0.4, 0, 0.2, 1),
                        right 0.35s cubic-bezier(0.4, 0, 0.2, 1),
                        bottom 0.35s ease;
        }
        .apv-action-dock {
            background: var(--white, #FFFFFF);
            border-top: 1px solid var(--border-light, #E5E7EB);
            border-radius: 18px 18px 0 0;
            box-shadow: 0 -4px 20px rgba(0,0,0,0.06);
            padding: 12px 16px calc(12px + env(safe-area-inset-bottom));
            pointer-events: auto;
        }
        .apv-action-main {
            display: flex;
            flex-direction: column;
            gap: 8px;
            max-width: 1200px;
            margin: 0 auto;
        }
        .apv-action-secondary {
            display: flex;
            gap: 8px;
            justify-content: center;
        }
        .apv-action-secondary .apv-action-btn {
            flex: 1;
        }
        .apv-action-primary-row {
            display: flex;
            flex-direction: row;
            gap: 8px;
            order: -1;
        }
        .apv-action-primary-row .apv-action-btn {
            min-width: 0;
            justify-content: center;
            flex: 1;
        }

        .apv-action-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 11px 18px;
            border-radius: 10px;
            font-size: 13.5px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
            border: none;
            text-decoration: none;
            font-family: inherit;
            min-height: 44px;
        }
        .apv-action-btn--primary {
            background: linear-gradient(135deg, var(--primary-dark, #0A3D62), var(--primary, #145DA0));
            color: var(--white, #FFFFFF);
            box-shadow: 0 2px 8px rgba(10, 61, 98, 0.2);
        }
        .apv-action-btn--primary:hover {
            box-shadow: 0 4px 12px rgba(10, 61, 98, 0.3);
            transform: translateY(-1px);
        }
        .apv-action-btn--secondary {
            background: var(--gray-50, #F5F7FA);
            color: var(--text-secondary, #6B7280);
            border: 1.5px solid var(--border-light, #E5E7EB);
        }
        .apv-action-btn--secondary:hover { background: var(--gray-100, #E5E7EB); }
        .apv-action-btn--danger {
            background: rgba(239, 68, 68, 0.08);
            color: var(--error, #EF4444);
            border: 1.5px solid rgba(239, 68, 68, 0.2);
        }
        .apv-action-btn--danger:hover { background: rgba(239, 68, 68, 0.15); }
        .apv-action-btn--outline-danger {
            background: rgba(239, 68, 68, 0.06);
            color: var(--error, #EF4444);
            border: 1.5px solid rgba(239, 68, 68, 0.4);
        }
        .apv-action-btn--outline-danger:hover { background: rgba(239, 68, 68, 0.12); }

        .apv-status-notice {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 10px 16px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 500;
            width: 100%;
        }
        .apv-status-notice--gray {
            background: var(--gray-50, #F5F7FA);
            color: var(--text-secondary, #6B7280);
            border: 1px solid var(--border-light, #E5E7EB);
        }
        .apv-status-notice--info {
            background: rgba(59, 130, 246, 0.06);
            color: #1d4ed8;
            border: 1px solid rgba(59, 130, 246, 0.15);
        }

        /* ========================================== */
        /* EDIT MODAL STYLES                          */
        /* ========================================== */
        .edit-modal-content {
            max-height: 70vh;
            overflow-y: auto;
            padding-right: 4px;
        }
        #modal-approve .modal-card {
            width: min(560px, calc(100vw - 32px));
            max-width: 560px;
        }
        .edit-section {
            background: var(--white, #FFFFFF);
            border: 1px solid var(--border-light, #E5E7EB);
            border-radius: 12px;
            padding: 16px;
            margin-bottom: 12px;
        }
        .edit-section:last-child { margin-bottom: 0; }
        .edit-section-header {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
            font-weight: 600;
            color: var(--text-secondary, #374151);
            margin-bottom: 14px;
            padding-bottom: 10px;
            border-bottom: 1px solid var(--border-light, #E5E7EB);
        }
        .edit-section-header svg { color: var(--text-muted, #6B7280); }
        .edit-section--warning {
            background: rgba(245, 158, 11, 0.04);
            border-color: rgba(245, 158, 11, 0.2);
        }
        .edit-section--warning .edit-section-header { color: #92400e; border-bottom-color: rgba(245, 158, 11, 0.15); }
        .edit-section--warning .edit-section-header svg { color: #d97706; }
        .edit-section--upload { background: var(--gray-50, #F5F7FA); }
        .edit-section--notes .edit-form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }

        .edit-form-group { margin-bottom: 14px; }
        .edit-form-group:last-child { margin-bottom: 0; }
        .edit-form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px;
        }
        .edit-form-label {
            display: block;
            font-size: 12px;
            font-weight: 600;
            color: var(--text-secondary, #374151);
            margin-bottom: 6px;
        }
        .edit-optional { font-weight: 400; color: var(--text-muted, #9CA3AF); }
        .edit-form-input,
        .edit-form-select,
        .edit-form-textarea {
            width: 100%;
            padding: 10px 12px;
            border: 1.5px solid var(--border-light, #E5E7EB);
            border-radius: 10px;
            font-size: 14px;
            color: var(--text-primary, #111827);
            background: var(--white, #FFFFFF);
            transition: all 0.2s ease;
            font-family: inherit;
            box-sizing: border-box;
            outline: none;
        }
        .edit-form-input:focus,
        .edit-form-select:focus,
        .edit-form-textarea:focus {
            border-color: var(--primary, #145DA0);
            box-shadow: 0 0 0 4px rgba(20, 93, 160, 0.1);
        }
        .edit-form-textarea { resize: vertical; min-height: 80px; }

        .edit-checkbox-wrapper {
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
        }
        .edit-checkbox-wrapper span {
            font-weight: 600;
            color: var(--text-primary, #1f2937);
            font-size: 14px;
        }
        .edit-radio-wrapper {
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            margin-bottom: 4px;
        }
        .edit-radio-wrapper span {
            font-weight: 500;
            color: var(--text-primary, #1f2937);
            font-size: 14px;
        }

        .edit-upload-area { position: relative; }
        .edit-upload-input {
            position: absolute;
            width: 100%;
            height: 100%;
            opacity: 0;
            cursor: pointer;
        }
        .edit-upload-label {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 24px;
            border: 2px dashed var(--border-light, #E5E7EB);
            border-radius: 10px;
            background: var(--white, #FFFFFF);
            cursor: pointer;
            transition: all 0.2s;
            text-align: center;
        }
        .edit-upload-label:hover {
            border-color: var(--primary, #145DA0);
            background: rgba(20, 93, 160, 0.04);
        }
        .edit-upload-label svg { color: var(--text-muted, #6B7280); }
        .edit-upload-label span { font-size: 14px; font-weight: 500; color: var(--text-secondary, #374151); }
        .edit-upload-label small { font-size: 12px; color: var(--text-muted, #9CA3AF); }
        .edit-current-file {
            display: flex;
            align-items: center;
            gap: 6px;
            margin-top: 10px;
            padding: 8px 12px;
            background: rgba(34, 197, 94, 0.08);
            border-radius: 6px;
            font-size: 12px;
            color: #15803d;
        }

        .edit-modal-footer {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 20px;
            padding-top: 16px;
            border-top: 1px solid var(--border-light, #E5E7EB);
        }
        .edit-btn-cancel {
            padding: 10px 20px;
            border: 1.5px solid var(--border-light, #E5E7EB);
            background: var(--white, #FFFFFF);
            border-radius: 10px;
            font-size: 14px;
            font-weight: 500;
            color: var(--text-secondary, #374151);
            cursor: pointer;
            transition: all 0.2s;
            font-family: inherit;
        }
        .edit-btn-cancel:hover { background: var(--gray-50, #F5F7FA); border-color: var(--text-muted, #9CA3AF); }
        .edit-btn-save {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 10px 20px;
            border: none;
            background: linear-gradient(135deg, var(--primary-dark, #0A3D62), var(--primary, #145DA0));
            border-radius: 10px;
            font-size: 14px;
            font-weight: 600;
            color: var(--white, #FFFFFF);
            cursor: pointer;
            transition: all 0.2s;
            font-family: inherit;
        }
        .edit-btn-save:hover { box-shadow: 0 4px 12px rgba(20, 93, 160, 0.3); }
        .edit-btn-success {
            padding: 8px 16px;
            border: none;
            background: var(--success, #22C55E);
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            color: var(--white, #FFFFFF);
            cursor: pointer;
            font-family: inherit;
        }
        .edit-btn-success:hover { background: #16a34a; }
        .edit-btn-danger {
            padding: 8px 16px;
            border: none;
            background: var(--error, #EF4444);
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            color: var(--white, #FFFFFF);
            cursor: pointer;
            font-family: inherit;
        }
        .edit-btn-danger:hover { background: #dc2626; }

        /* ========================================== */
        /* RESPONSIVE                                 */
        /* ========================================== */
        @media (min-width: 640px) {
            .apv-action-main {
                flex-direction: row;
                flex-wrap: wrap;
                align-items: center;
                gap: 12px;
                width: 100%;
            }
            .apv-action-secondary,
            .apv-action-primary-row {
                display: contents;
            }
            .apv-action-secondary .apv-action-btn,
            .apv-action-primary-row .apv-action-btn {
                width: auto;
                flex: 1 1 0;
                min-width: 0;
                padding: 12px 8px;
                font-size: 14px;
            }
            .apv-action-main .apv-status-notice {
                flex: 1 1 100%;
            }
            .apv-action-btn {
                padding: 12px 24px;
                font-size: 14px;
            }
        }

        @media (min-width: 1025px) {
            .apv-action-bar {
                left: calc(var(--sidebar-width) + 12px);
                right: 0;
                bottom: 16px;
                padding: 0 16px;
            }
            .app.sidebar-collapsed .apv-action-bar {
                left: 0;
            }
            .apv-action-dock {
                border: 1px solid var(--border-light, #E5E7EB);
                border-radius: 18px;
                box-shadow: 0 -4px 20px rgba(0,0,0,0.06), 0 1px 3px rgba(0,0,0,0.04);
                padding: 10px;
                max-width: 1200px;
                margin: 0 auto;
            }
        }

        @media (max-width: 640px) {
            .edit-form-row { grid-template-columns: 1fr; }
            .edit-section--notes .edit-form-row { grid-template-columns: 1fr; }
        }

        /* Tampilan khusus modal edit HR; modal lain tetap menggunakan gaya semula. */
        #modal-edit-hr .modal-card {
            max-width: 880px;
            max-height: calc(100vh - 32px);
            max-height: min(900px, calc(100dvh - 32px));
            border-radius: 18px;
            box-shadow: 0 20px 60px rgba(10, 35, 55, 0.22);
        }
        #modal-edit-hr .modal-header {
            padding: 16px 24px;
            border-bottom: 1px solid #E5EAF0;
            flex-shrink: 0;
        }
        #modal-edit-hr .modal-title {
            color: var(--primary-dark, #0A3D62);
            font-size: 18px;
        }
        #modal-edit-hr .modal-close {
            width: 44px;
            height: 44px;
            color: var(--text-muted, #6B7280);
        }
        #modal-edit-hr .modal-body {
            display: flex;
            flex: 1 1 auto;
            flex-direction: column;
            min-height: 0;
            padding: 0;
            overflow: hidden;
        }
        #modal-edit-hr .modal-body + div { display: none; }
        #form-edit-hr {
            display: flex;
            flex: 1 1 auto;
            flex-direction: column;
            min-height: 0;
            margin: 0;
        }
        #form-edit-hr .edit-modal-content {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            align-content: start;
            gap: 14px;
            flex: 1 1 auto;
            min-height: 0;
            max-height: none;
            padding: 20px 24px 24px;
            overflow-y: auto;
            overscroll-behavior: contain;
            background: var(--gray-50, #F5F7FA);
        }
        #form-edit-hr .edit-modal-content > * { min-width: 0; }
        #form-edit-hr .edit-status-message {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 13px 15px;
            border: 1px solid #CFE2F0;
            border-radius: 12px;
            background: #EDF6FC;
            color: var(--primary-dark, #0A3D62);
            line-height: 1.5;
        }
        #form-edit-hr .edit-status-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            flex: 0 0 30px;
            height: 30px;
            border-radius: 9px;
            background: #DCEEF9;
            color: var(--primary, #145DA0);
        }
        #form-edit-hr .edit-status-message strong { display: block; font-size: 13px; }
        #form-edit-hr .edit-status-message p { margin: 2px 0 0; font-size: 12px; }
        #form-edit-hr .edit-section {
            min-width: 0;
            margin: 0;
            padding: 18px;
            border: 1px solid #E5EAF0;
            border-radius: 12px;
            background: #FFF;
        }
        #form-edit-hr .edit-section--warning {
            border-color: rgba(245, 158, 11, 0.25);
            background: #FFFCF5;
        }
        #form-edit-hr .edit-section-header {
            gap: 10px;
            margin-bottom: 16px;
            padding-bottom: 12px;
            border-bottom-color: #EDF0F4;
            color: var(--text-primary, #111827);
            font-size: 14px;
            font-weight: 700;
        }
        #form-edit-hr .edit-section-header svg {
            flex: 0 0 18px;
            color: var(--primary, #145DA0);
        }
        #form-edit-hr .edit-section--warning .edit-section-header svg { color: #D97706; }
        #form-edit-hr .edit-form-row { gap: 14px; }
        #form-edit-hr .edit-form-group { min-width: 0; }
        #form-edit-hr .edit-form-label { margin-bottom: 7px; font-size: 12px; }
        #form-edit-hr .edit-form-input,
        #form-edit-hr .edit-form-select,
        #form-edit-hr .edit-form-textarea {
            min-width: 0;
            min-height: 44px;
            border: 1px solid #D8E0E8;
            border-radius: 9px;
        }
        #form-edit-hr .edit-form-textarea { min-height: 86px; }
        #form-edit-hr .edit-form-input:focus,
        #form-edit-hr .edit-form-select:focus,
        #form-edit-hr .edit-form-textarea:focus {
            border-color: var(--primary, #145DA0);
            box-shadow: 0 0 0 3px rgba(20, 93, 160, 0.13);
        }
        #form-edit-hr .edit-balance-notice {
            justify-content: space-between;
            gap: 12px;
            margin: 0;
            padding: 12px 16px;
            border-color: #D6E6F1;
            background: #EDF6FC;
            color: var(--primary-dark, #0A3D62);
        }
        #form-edit-hr .edit-balance-notice strong { white-space: nowrap; }
        #form-edit-hr .edit-upload-label {
            padding: 18px;
            border-color: #C9D7E4;
            background: #FAFCFE;
        }
        #form-edit-hr .edit-upload-preview {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(96px, 1fr));
            gap: 10px;
            margin-top: 12px;
        }
        #form-edit-hr .edit-upload-preview-item {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 96px;
            overflow: hidden;
            border: 1px solid #D8E0E8;
            border-radius: 9px;
            background: #FAFCFE;
        }
        #form-edit-hr .edit-upload-preview-item img {
            width: 100%;
            height: 96px;
            object-fit: cover;
        }
        #form-edit-hr .edit-upload-preview-item span {
            padding: 10px;
            overflow-wrap: anywhere;
            text-align: center;
            color: var(--text-secondary, #374151);
            font-size: 11px;
        }
        #form-edit-hr .edit-upload-input:focus-visible + .edit-upload-label {
            outline: 3px solid rgba(20, 93, 160, 0.4);
            outline-offset: 2px;
        }
        #form-edit-hr .edit-current-file { overflow-wrap: anywhere; }
        #form-edit-hr .edit-modal-footer {
            align-items: center;
            flex: 0 0 auto;
            gap: 10px;
            margin: 0;
            padding: 14px 24px;
            border-top: 1px solid #E5EAF0;
            background: #FFF;
        }
        #form-edit-hr .edit-footer-hint {
            margin-right: auto;
            color: var(--text-muted, #6B7280);
            font-size: 12px;
        }
        #form-edit-hr .edit-btn-cancel,
        #form-edit-hr .edit-btn-save {
            justify-content: center;
            min-height: 44px;
            white-space: nowrap;
        }
        #modal-edit-hr .modal-close:focus-visible,
        #form-edit-hr .edit-btn-cancel:focus-visible,
        #form-edit-hr .edit-btn-save:focus-visible {
            outline: 3px solid rgba(20, 93, 160, 0.5);
            outline-offset: 2px;
        }
        @media (min-width: 820px) {
            #form-edit-hr .edit-modal-content { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            #form-edit-hr .edit-modal-content > * { grid-column: 1 / -1; }
            #form-edit-hr .edit-modal-content > .edit-section--time,
            #form-edit-hr .edit-modal-content > .edit-section--substitute { grid-column: auto; }
        }
        @media (max-width: 640px) {
            #modal-edit-hr.modal-backdrop { padding: 12px; padding-bottom: calc(12px + env(safe-area-inset-bottom)); }
            #modal-edit-hr .modal-card {
                max-height: calc(100vh - 24px - env(safe-area-inset-bottom));
                max-height: calc(100dvh - 24px - env(safe-area-inset-bottom));
                border-radius: 14px;
            }
            #modal-edit-hr .modal-header { padding: 12px 16px; }
            #modal-edit-hr .modal-title { font-size: 16px; }
            #form-edit-hr .edit-modal-content { gap: 12px; padding: 16px; }
            #form-edit-hr .edit-section { padding: 15px; }
            #form-edit-hr .edit-modal-footer { padding: 12px 16px; }
            #form-edit-hr .edit-footer-hint { display: none; }
            #form-edit-hr .edit-btn-save { flex: 1; }
        }
        @media (max-width: 480px) {
            #form-edit-hr [data-daily-treatment-table] table { table-layout: fixed; }
            #form-edit-hr [data-daily-treatment-table] th:first-child { width: 88px !important; }
            #form-edit-hr [data-daily-treatment-table] th,
            #form-edit-hr [data-daily-treatment-table] td { padding: 8px !important; }
        }
        @media (prefers-reduced-motion: reduce) {
            #modal-edit-hr .modal-card { animation: none; }
            #modal-edit-hr *, #modal-edit-hr *::before, #modal-edit-hr *::after { transition: none; }
        }
    </style>

</x-app>
