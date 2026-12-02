<x-app title="Izin / Cuti Saya">
    <x-slot name="header">
        <div class="section-header-inline">
            <div class="section-icon icon-navy">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
            </div>
            <div>
                <h1 class="section-title">Riwayat Pengajuan</h1>
                <p class="section-subtitle">Pantau status pengajuan izin dan cuti Anda</p>
            </div>
        </div>
    </x-slot>

    @php
        $hasActiveFilter = collect([$submittedRange ?? null, $typeFilter ?? null, $statusFilter ?? null])->filter()->isNotEmpty();
        $activeFilterCount = collect([$submittedRange ?? null, $typeFilter ?? null, $statusFilter ?? null])->filter()->count();
    @endphp

    <div class="lr-page">
        @if (session('success'))
            <div class="lr-alert lr-alert--success" role="status">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if (session('ok'))
            <div class="lr-alert lr-alert--success" role="status">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>{{ session('ok') }}</span>
            </div>
        @endif

        @if (session('error'))
            <div class="lr-alert lr-alert--error" role="alert">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                </svg>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        {{-- Top Action Bar --}}
        <div class="lr-top-bar">
            <div class="lr-top-actions-mobile">
                <button type="button"
                    class="lr-btn-toggle {{ $hasActiveFilter ? 'is-active' : '' }}"
                    onclick="toggleLeaveFilterPanel()"
                    aria-controls="leaveFilterPanel"
                    aria-expanded="{{ $hasActiveFilter ? 'true' : 'false' }}">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
                    </svg>
                    <span>Filter</span>
                    @if($activeFilterCount)
                        <span class="lr-filter-badge">{{ $activeFilterCount }}</span>
                    @endif
                </button>

                @if($hasActiveFilter)
                    <a href="{{ route('leave-requests.index') }}" class="lr-btn-reset-pill">Reset</a>
                @endif
            </div>

            <div class="lr-top-context">
                @if($hasActiveFilter)
                    <span class="lr-context-pill">
                        {{ $activeFilterCount }} filter aktif
                    </span>
                    <a href="{{ route('leave-requests.index') }}" class="lr-reset-link">Reset filter</a>
                @else
                    <span class="lr-context-text">Semua riwayat izin &amp; cuti Anda</span>
                @endif
            </div>

            <a href="{{ route('leave-requests.create') }}" class="lr-btn-primary">
                <svg width="17" height="17" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 4v16m8-8H4"/>
                </svg>
                <span>Buat Pengajuan</span>
            </a>
        </div>

        {{-- Filter Bar --}}
        <form method="GET"
              action="{{ route('leave-requests.index') }}"
              id="leaveFilterPanel"
              class="lr-filter-card {{ $hasActiveFilter ? 'is-open' : '' }}">
            <div class="lr-filter-grid">
                <div class="lr-field">
                    <label for="submitted_range">Tanggal Pengajuan</label>
                    <input type="text"
                        id="submitted_range"
                        name="submitted_range"
                        value="{{ $submittedRange ?? '' }}"
                        placeholder="Pilih rentang tanggal"
                        class="lr-input"
                        autocomplete="off">
                </div>

                <div class="lr-field">
                    <label for="lr_filter_type">Jenis Pengajuan</label>
                    <select name="type" id="lr_filter_type" class="lr-input">
                        <option value="">Semua Jenis</option>
                        @foreach($typeOptions as $case)
                            @php
                                $val = $case->value;
                                $lbl = ($val === \App\Enums\LeaveType::CUTI_KHUSUS->value) ? 'Cuti Khusus' : $case->label();
                            @endphp
                            <option value="{{ $val }}" @selected($typeFilter === $val)>
                                {{ $lbl }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="lr-field">
                    <label for="lr_filter_status">Status</label>
                    <select name="status" id="lr_filter_status" class="lr-input">
                        <option value="">Semua Status</option>
                        @foreach($statusOptions as $val => $lbl)
                            <option value="{{ $val }}" @selected($statusFilter === $val)>
                                {{ $lbl }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="lr-filter-actions">
                <button type="submit" class="lr-btn-filter">Terapkan</button>
                @if($hasActiveFilter)
                    <a href="{{ route('leave-requests.index') }}" class="lr-btn-reset">Reset</a>
                @endif
            </div>
        </form>

        {{-- Ringkasan Statistik --}}
        <section class="lr-summary" aria-label="Ringkasan Pengajuan Izin dan Cuti">
            <div class="lr-summary-item">
                <span class="lr-summary-label">Total</span>
                <strong class="lr-summary-value">{{ $stats['total'] ?? $items->total() }}</strong>
            </div>
            <div class="lr-summary-item">
                <span class="lr-summary-label">Disetujui</span>
                <strong class="lr-summary-value lr-summary-value--success">{{ $stats['approved'] ?? 0 }}</strong>
            </div>
            <div class="lr-summary-item">
                <span class="lr-summary-label">Menunggu</span>
                <strong class="lr-summary-value lr-summary-value--warning">{{ $stats['pending'] ?? 0 }}</strong>
            </div>
            <div class="lr-summary-item">
                <span class="lr-summary-label">Ditolak</span>
                <strong class="lr-summary-value lr-summary-value--error">{{ $stats['rejected'] ?? 0 }}</strong>
            </div>
        </section>

        {{-- Daftar Pengajuan --}}
        <section class="lr-section" aria-label="Daftar Pengajuan Izin dan Cuti">
            <div class="lr-section-head">
                <h2 class="lr-section-heading">Daftar Pengajuan</h2>
                <span class="lr-count-pill">{{ $items->total() }} data</span>
            </div>

            @if($items->isEmpty())
                <div class="lr-empty">
                    <div class="lr-empty-icon" aria-hidden="true">
                        <svg width="28" height="28" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                        </svg>
                    </div>
                    <h3 class="lr-empty-title">Belum ada pengajuan</h3>
                    <p class="lr-empty-desc">
                        @if($hasActiveFilter)
                            Tidak ada pengajuan yang sesuai dengan filter yang dipilih.
                        @else
                            Ajukan izin atau cuti baru dengan menekan tombol "Buat Pengajuan" di atas.
                        @endif
                    </p>
                </div>
            @else
                <div class="lr-list">
                    @foreach($items as $row)
                        @php
                            $st = $row->status;
                            $badgeClass = 'lr-status--gray';
                            $statusLabel = $st;

                            if ($st === \App\Models\LeaveRequest::STATUS_APPROVED) {
                                $badgeClass = 'lr-status--success';
                                $roleVal = $row->user->role instanceof \App\Enums\UserRole ? $row->user->role->value : $row->user->role;
                                $isOwnerHRD = in_array(strtoupper((string) $roleVal), ['HRD', 'HR MANAGER']);
                                $statusLabel = $isOwnerHRD ? 'Disetujui' : 'Disetujui HRD';
                            } elseif ($st === \App\Models\LeaveRequest::STATUS_REJECTED) {
                                $badgeClass = 'lr-status--error';
                                $statusLabel = 'Ditolak';
                            } elseif ($st === \App\Models\LeaveRequest::PENDING_SUPERVISOR) {
                                $badgeClass = 'lr-status--warning';
                                $statusLabel = 'Menunggu Atasan';
                            } elseif ($st === \App\Models\LeaveRequest::PENDING_HR) {
                                $roleVal = $row->user->role instanceof \App\Enums\UserRole ? $row->user->role->value : $row->user->role;
                                $isHRStaff = in_array(strtoupper((string) $roleVal), ['HR STAFF']);
                                if ($isHRStaff) {
                                    $badgeClass = 'lr-status--warning';
                                    $statusLabel = 'Menunggu Persetujuan';
                                } else {
                                    $badgeClass = 'lr-status--info';
                                    $statusLabel = 'Atasan Mengetahui';
                                }
                            } elseif ($st === \App\Models\LeaveRequest::STATUS_CANCELLED) {
                                $badgeClass = 'lr-status--gray';
                                $statusLabel = 'Dibatalkan';
                            }

                            $typeLabel = \Illuminate\Support\Str::contains($row->type_label, 'Cuti Khusus') ? 'Cuti Khusus' : $row->type_label;

                            $typeClass = 'lr-type--default';
                            if (in_array($row->type->value, [\App\Enums\LeaveType::CUTI->value, \App\Enums\LeaveType::CUTI_KHUSUS->value])) {
                                $typeClass = 'lr-type--cuti';
                            } elseif ($row->type->value === \App\Enums\LeaveType::SAKIT->value) {
                                $typeClass = 'lr-type--sakit';
                            } elseif (in_array($row->type->value, [\App\Enums\LeaveType::IZIN_TELAT->value, \App\Enums\LeaveType::IZIN_PULANG_AWAL->value, \App\Enums\LeaveType::IZIN_TENGAH_KERJA->value, \App\Enums\LeaveType::IZIN->value])) {
                                $typeClass = 'lr-type--izin';
                            }

                            $supervisorName = $row->user->directSupervisor?->name ?? $row->user->manager?->name;
                            $approverName = $row->user->assignedApprover?->name;
                        @endphp

                        <a href="{{ route('leave-requests.show', $row) }}"
                           class="lr-row"
                           aria-label="Lihat detail {{ $typeLabel }} tanggal {{ $row->start_date->translatedFormat('j F Y') }}">
                            <div class="lr-date-chip" aria-hidden="true">
                                <span class="lr-date-day">{{ $row->start_date->format('d') }}</span>
                                <span class="lr-date-month">{{ $row->start_date->translatedFormat('M') }}</span>
                            </div>

                            <div class="lr-row-body">
                                <div class="lr-row-top">
                                    <span class="lr-type {{ $typeClass }}">{{ $typeLabel }}</span>
                                    <span class="lr-status {{ $badgeClass }}">
                                        <span class="lr-status-dot" aria-hidden="true"></span>
                                        {{ $statusLabel }}
                                    </span>
                                </div>

                                <div class="lr-row-date">
                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                    </svg>
                                    <span>
                                        {{ $row->start_date->translatedFormat('l, j F Y') }}
                                        @if($row->end_date && $row->end_date->ne($row->start_date))
                                            – {{ $row->end_date->translatedFormat('l, j F Y') }}
                                        @endif
                                    </span>
                                </div>

                                @if($row->reason)
                                    <p class="lr-row-note">{{ Str::limit($row->reason, 120) }}</p>
                                @endif

                                <div class="lr-row-meta">
                                    @if($supervisorName || $approverName)
                                        <div class="lr-approval-inline">
                                            @if($supervisorName)
                                                <span>Atasan: {{ $supervisorName }}</span>
                                            @endif
                                            @if($approverName)
                                                <span>Approver: {{ $approverName }}</span>
                                            @endif
                                        </div>
                                    @endif
                                    <span class="lr-submitted">
                                        Diajukan {{ $row->created_at->translatedFormat('j M Y') }} · {{ $row->created_at->format('H:i') }}
                                    </span>
                                </div>
                            </div>

                            <div class="lr-row-chevron" aria-hidden="true">
                                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                </svg>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        </section>

        @if($items->hasPages())
            <div class="lr-pagination">
                <x-pagination :items="$items" />
            </div>
        @endif
    </div>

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
        .lr-page {
            display: flex;
            flex-direction: column;
            gap: 16px;
            max-width: 980px;
        }

        /* Alerts */
        .lr-alert {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            padding: 12px 14px;
            border-radius: 12px;
            font-size: 0.8125rem;
            font-weight: 500;
            line-height: 1.45;
        }
        .lr-alert svg {
            flex-shrink: 0;
            margin-top: 1px;
        }
        .lr-alert--success {
            background: rgba(34, 197, 94, 0.08);
            border: 1px solid rgba(34, 197, 94, 0.25);
            color: #15803d;
        }
        .lr-alert--error {
            background: rgba(239, 68, 68, 0.08);
            border: 1px solid rgba(239, 68, 68, 0.25);
            color: #b91c1c;
        }

        /* Top Action Bar */
        .lr-top-bar {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .lr-top-actions-mobile {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .lr-top-context {
            display: none;
            align-items: center;
            gap: 10px;
        }
        .lr-context-text {
            font-size: 0.8125rem;
            font-weight: 500;
            color: var(--text-muted);
        }
        .lr-context-pill {
            display: inline-flex;
            align-items: center;
            padding: 5px 11px;
            border-radius: 9999px;
            background: rgba(10, 61, 98, 0.08);
            color: var(--primary-dark);
            font-size: 0.75rem;
            font-weight: 600;
        }
        .lr-reset-link {
            font-size: 0.8125rem;
            font-weight: 600;
            color: var(--primary);
            text-decoration: none;
        }
        .lr-reset-link:hover {
            text-decoration: underline;
        }

        .lr-btn-toggle {
            flex: 1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            min-height: 40px;
            padding: 8px 14px;
            background: var(--white);
            color: var(--primary-dark);
            border: 1px solid var(--border);
            border-radius: 10px;
            font-family: inherit;
            font-size: 0.8125rem;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.15s ease, border-color 0.15s ease, color 0.15s ease;
        }
        .lr-btn-toggle.is-active {
            background: rgba(10, 61, 98, 0.08);
            border-color: var(--primary);
            color: var(--primary-dark);
        }
        .lr-filter-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 18px;
            height: 18px;
            padding: 0 5px;
            border-radius: 9999px;
            background: var(--primary);
            color: #fff;
            font-size: 0.6875rem;
            font-weight: 700;
        }
        .lr-btn-reset-pill {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 40px;
            padding: 8px 14px;
            border-radius: 10px;
            border: 1px solid var(--border);
            background: var(--white);
            color: var(--text-secondary);
            font-size: 0.8125rem;
            font-weight: 600;
            text-decoration: none;
        }

        .lr-btn-primary {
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
        .lr-btn-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(10, 61, 98, 0.28);
        }

        /* Filter Card */
        .lr-filter-card {
            display: none;
            flex-direction: column;
            gap: 12px;
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 14px;
        }
        .lr-filter-card.is-open {
            display: flex;
        }
        .lr-filter-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 10px;
        }
        .lr-field {
            display: flex;
            flex-direction: column;
            gap: 4px;
            min-width: 0;
        }
        .lr-field label {
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--text-muted);
        }
        .lr-input {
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
        .lr-input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(20, 93, 160, 0.12);
        }
        .lr-filter-actions {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .lr-btn-filter {
            flex: 1;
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
            white-space: nowrap;
            transition: background 0.15s ease;
        }
        .lr-btn-filter:hover {
            background: var(--primary-dark);
        }
        .lr-btn-reset {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 40px;
            padding: 9px 14px;
            border: 1px solid var(--border);
            border-radius: 10px;
            background: var(--white);
            color: var(--text-secondary);
            font-size: 0.8125rem;
            font-weight: 600;
            text-decoration: none;
            white-space: nowrap;
        }
        .lr-btn-reset:hover {
            background: var(--gray-100);
        }

        /* Summary Strip */
        .lr-summary {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: 14px;
            overflow: hidden;
        }
        .lr-summary-item {
            display: flex;
            flex-direction: column;
            gap: 4px;
            padding: 13px 16px;
            border-bottom: 1px solid var(--border-light);
            border-right: 1px solid var(--border-light);
        }
        .lr-summary-item:nth-child(2n) {
            border-right: 0;
        }
        .lr-summary-item:nth-last-child(-n+2) {
            border-bottom: 0;
        }
        .lr-summary-label {
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--text-muted);
        }
        .lr-summary-value {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--text-primary);
            line-height: 1.2;
        }
        .lr-summary-value--success { color: #15803d; }
        .lr-summary-value--warning { color: #b45309; }
        .lr-summary-value--error   { color: #b91c1c; }

        /* Section */
        .lr-section {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .lr-section-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 0 2px;
        }
        .lr-section-heading {
            margin: 0;
            font-size: 0.9375rem;
            font-weight: 700;
            color: var(--text-primary);
        }
        .lr-count-pill {
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--text-muted);
            background: var(--white);
            border: 1px solid var(--border);
            padding: 3px 10px;
            border-radius: 9999px;
        }

        /* List Items (Mobile-first cards) */
        .lr-list {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .lr-row {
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
        .lr-row:hover {
            border-color: rgba(20, 93, 160, 0.35);
            box-shadow: 0 4px 12px rgba(10, 61, 98, 0.06);
        }
        .lr-row:focus-visible {
            outline: 3px solid rgba(20, 93, 160, 0.3);
            outline-offset: 2px;
        }

        .lr-date-chip {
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
        .lr-date-day {
            font-size: 1rem;
            font-weight: 700;
            line-height: 1.1;
        }
        .lr-date-month {
            font-size: 0.6875rem;
            font-weight: 600;
            text-transform: uppercase;
            color: var(--primary);
            margin-top: 1px;
        }

        .lr-row-body {
            flex: 1;
            min-width: 0;
            display: flex;
            flex-direction: column;
            gap: 7px;
        }
        .lr-row-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            flex-wrap: wrap;
        }

        /* Leave type chip */
        .lr-type {
            display: inline-flex;
            align-items: center;
            padding: 4px 10px;
            border-radius: 8px;
            font-size: 0.75rem;
            font-weight: 700;
            line-height: 1.25;
        }
        .lr-type--cuti    { background: rgba(10, 61, 98, 0.08); color: var(--primary-dark); }
        .lr-type--sakit   { background: rgba(239, 68, 68, 0.09); color: #b91c1c; }
        .lr-type--izin    { background: rgba(245, 158, 11, 0.12); color: #a16207; }
        .lr-type--default { background: var(--gray-50); color: var(--text-secondary); }

        /* Status pill */
        .lr-status {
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
        .lr-status-dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: currentColor;
            flex-shrink: 0;
        }
        .lr-status--success { background: rgba(34, 197, 94, 0.12); color: #15803d; }
        .lr-status--warning { background: rgba(245, 158, 11, 0.14); color: #a16207; }
        .lr-status--info    { background: rgba(20, 93, 160, 0.1);  color: var(--primary); }
        .lr-status--error   { background: rgba(239, 68, 68, 0.12); color: #b91c1c; }
        .lr-status--gray    { background: var(--gray-50); color: var(--text-secondary); }

        .lr-row-date {
            display: flex;
            align-items: flex-start;
            gap: 6px;
            font-size: 0.875rem;
            font-weight: 600;
            color: var(--text-primary);
            line-height: 1.4;
        }
        .lr-row-date svg {
            flex-shrink: 0;
            color: var(--primary);
            margin-top: 2px;
        }

        .lr-row-note {
            margin: 0;
            font-size: 0.8125rem;
            color: var(--text-secondary);
            line-height: 1.45;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .lr-row-meta {
            display: flex;
            flex-direction: column;
            gap: 4px;
            padding-top: 8px;
            border-top: 1px solid var(--border-light);
        }
        .lr-approval-inline {
            display: flex;
            flex-wrap: wrap;
            gap: 2px 14px;
            font-size: 0.75rem;
            color: var(--text-muted);
            line-height: 1.4;
        }
        .lr-submitted {
            font-size: 0.75rem;
            color: var(--text-light);
        }

        .lr-row-chevron {
            display: none;
            color: var(--text-light);
            align-self: center;
            flex-shrink: 0;
            transition: transform 0.15s ease, color 0.15s ease;
        }
        .lr-row:hover .lr-row-chevron {
            color: var(--primary);
            transform: translateX(2px);
        }

        /* Empty state */
        .lr-empty {
            text-align: center;
            padding: 44px 20px;
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: 14px;
        }
        .lr-empty-icon {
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
        .lr-empty-title {
            margin: 0 0 6px;
            font-size: 0.9375rem;
            font-weight: 700;
            color: var(--text-primary);
        }
        .lr-empty-desc {
            margin: 0 auto;
            max-width: 320px;
            font-size: 0.8125rem;
            color: var(--text-muted);
            line-height: 1.5;
        }

        .lr-pagination {
            margin-top: 4px;
        }

        /* Tablet & Desktop Refinements */
        @media (min-width: 640px) {
            .lr-summary {
                grid-template-columns: repeat(4, 1fr);
            }
            .lr-summary-item {
                border-bottom: 0;
                border-right: 1px solid var(--border-light);
                padding: 15px 20px;
            }
            .lr-summary-item:nth-child(2n) {
                border-right: 1px solid var(--border-light);
            }
            .lr-summary-item:last-child {
                border-right: 0;
            }
            .lr-summary-value {
                font-size: 1.375rem;
            }
        }

        @media (min-width: 768px) {
            .lr-page {
                gap: 18px;
            }
            .lr-top-bar {
                flex-direction: row;
                align-items: center;
                justify-content: space-between;
            }
            .lr-top-actions-mobile {
                display: none;
            }
            .lr-top-context {
                display: flex;
            }

            /* Always visible single-row filter bar on desktop */
            .lr-filter-card {
                display: flex;
                flex-direction: row;
                align-items: flex-end;
                gap: 12px;
                padding: 14px 16px;
            }
            .lr-filter-grid {
                flex: 1;
                grid-template-columns: repeat(3, 1fr);
                gap: 12px;
            }
            .lr-filter-actions {
                flex-shrink: 0;
            }
            .lr-btn-filter {
                flex: none;
                padding: 9px 22px;
            }

            /* Unified sleek list container on desktop */
            .lr-list {
                gap: 0;
                background: var(--white);
                border: 1px solid var(--border);
                border-radius: 14px;
                overflow: hidden;
            }
            .lr-row {
                border: 0;
                border-radius: 0;
                border-bottom: 1px solid var(--border-light);
                padding: 16px 20px;
                gap: 16px;
                align-items: center;
                box-shadow: none;
            }
            .lr-row:last-child {
                border-bottom: 0;
            }
            .lr-row:hover {
                background: var(--gray-100);
                box-shadow: none;
            }
            .lr-date-chip {
                width: 52px;
                min-height: 52px;
            }
            .lr-row-meta {
                flex-direction: row;
                align-items: center;
                justify-content: space-between;
                gap: 12px;
                padding-top: 6px;
            }
            .lr-row-chevron {
                display: flex;
            }
        }
    </style>

    <link rel="stylesheet" href="{{ asset('vendor/flatpickr/4.6.13/flatpickr.min.css') }}">
    <script src="{{ asset('vendor/flatpickr/4.6.13/flatpickr.min.js') }}"></script>
    <script>
        function toggleLeaveFilterPanel() {
            const panel = document.getElementById('leaveFilterPanel');
            const button = document.querySelector('.lr-btn-toggle');
            if (!panel || !button) return;

            const isOpen = panel.classList.toggle('is-open');
            button.classList.toggle('is-active', isOpen);
            button.setAttribute('aria-expanded', String(isOpen));
        }

        if (typeof flatpickr === 'function') {
            flatpickr("#submitted_range", {
                mode: "range",
                dateFormat: "Y-m-d",
                allowInput: true,
                locale: { rangeSeparator: " sampai " }
            });
        }
    </script>
</x-app>
