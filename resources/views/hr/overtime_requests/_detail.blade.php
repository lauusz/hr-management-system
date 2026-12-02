@php
    $st = $overtimeRequest->status;
    $statusClass = 'hov-badge--gray';
    $statusLabel = $overtimeRequest->hrd_status_label;

    if ($st === \App\Models\OvertimeRequest::STATUS_APPROVED_HRD || $st === \App\Models\OvertimeRequest::STATUS_APPROVED_SUPERVISOR) {
        $statusClass = 'hov-badge--success';
    } elseif ($st === \App\Models\OvertimeRequest::STATUS_REJECTED) {
        $statusClass = 'hov-badge--error';
    } elseif ($st === \App\Models\OvertimeRequest::STATUS_PENDING_SUPERVISOR) {
        $statusClass = 'hov-badge--warning';
    }

    $mapping = $overtimeRequest->user?->overtimeApproverAssignment;
    $currentActions = $overtimeRequest->currentApprovalActions();
    $supervisorAction = $currentActions->firstWhere('decision_slot', 'SUPERVISOR');
    $supervisorName = $supervisorAction?->actor_name ?? $mapping?->supervisor?->name ?? 'Belum ditentukan';
    $managerName = $mapping?->manager?->name ?? 'Belum ditentukan';
    $isPendingSpv = $st === \App\Models\OvertimeRequest::STATUS_PENDING_SUPERVISOR;
    $isApproved = in_array($st, [\App\Models\OvertimeRequest::STATUS_APPROVED_SUPERVISOR, \App\Models\OvertimeRequest::STATUS_APPROVED_HRD], true);
    $isRejected = $st === \App\Models\OvertimeRequest::STATUS_REJECTED;

    $roleLabel = $overtimeRequest->user->role instanceof \App\Enums\UserRole
        ? $overtimeRequest->user->role->label()
        : $overtimeRequest->user->role;
    $employeeMeta = collect([
        $overtimeRequest->user->position?->name,
        $overtimeRequest->user->division?->name,
        $roleLabel,
    ])->filter()->implode(' · ');

    $spvStateLabel = $isApproved
        ? 'Disetujui'
        : ($isRejected ? 'Ditolak' : ($isPendingSpv ? 'Menunggu' : null));
    $spvStateClass = $isApproved ? 'is-approved' : ($isRejected ? 'is-rejected' : 'is-pending');
@endphp

<div class="hov-detail {{ ($modal ?? false) ? 'hov-detail--modal' : 'hov-detail--page' }}">

    @unless($modal ?? false)
        <a href="{{ route('hr.overtime-requests.master') }}" class="hov-back-btn" aria-label="Kembali ke daftar">
            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            Kembali
        </a>
    @endunless

    @if (session('success'))
        <div class="hov-alert hov-alert--success">{{ session('success') }}</div>
    @endif

    @if (session('error'))
        <div class="hov-alert hov-alert--error">{{ session('error') }}</div>
    @endif

    @if ($errors->any())
        <div class="hov-alert hov-alert--error">{{ $errors->first() }}</div>
    @endif

    <div class="hov-sheet">
        {{-- Header: Karyawan & Status --}}
        <header class="hov-head">
            <div class="hov-head-main">
                <h2 class="hov-name">{{ $overtimeRequest->user->name }}</h2>
                @if($employeeMeta !== '')
                    <p class="hov-meta">{{ $employeeMeta }}</p>
                @endif
            </div>
            <div class="hov-head-side">
                <span class="hov-badge {{ $statusClass }}">{{ $statusLabel }}</span>
                <span class="hov-submitted">Diajukan {{ $overtimeRequest->created_at->translatedFormat('j M Y, H:i') }}</span>
            </div>
        </header>

        {{-- Ringkasan Jadwal & Persetujuan --}}
        <dl class="hov-info-grid">
            <div class="hov-info-item">
                <dt>Tanggal Lembur</dt>
                <dd>{{ $overtimeRequest->overtime_date->translatedFormat('l, j F Y') }}</dd>
            </div>

            <div class="hov-info-item">
                <dt>Waktu Lembur</dt>
                <dd>
                    <span>{{ $overtimeRequest->start_time->format('H:i') }} – {{ $overtimeRequest->end_time->format('H:i') }} {{ $overtimeRequest->zone_label }}</span>
                    @if((int) $overtimeRequest->break_minutes > 0)
                        <span class="hov-info-sub">Istirahat {{ $overtimeRequest->break_human }}</span>
                    @endif
                </dd>
            </div>

            <div class="hov-info-item">
                <dt>Total Durasi</dt>
                <dd class="hov-duration">{{ $overtimeRequest->duration_human }}</dd>
            </div>

            <div class="hov-info-item">
                <dt>Supervisor</dt>
                <dd>
                    <span>{{ $supervisorName }}</span>
                    @if($spvStateLabel)
                        <span class="hov-spv-state {{ $spvStateClass }}">· {{ $spvStateLabel }}</span>
                    @endif
                </dd>
            </div>

            <div class="hov-info-item">
                <dt>Mengetahui (Manager)</dt>
                <dd>{{ $managerName }}</dd>
            </div>
        </dl>

        {{-- Keterangan Pekerjaan --}}
        <section class="hov-block">
            <h3 class="hov-label">Keterangan Pekerjaan</h3>
            <p class="hov-description">{{ $overtimeRequest->description ?: '-' }}</p>
        </section>

        {{-- Bukti Pendukung --}}
        <section class="hov-block">
            <div class="hov-label-row">
                <h3 class="hov-label">Bukti Pendukung</h3>
                @if($overtimeRequest->attachments->isNotEmpty())
                    <span class="hov-count">{{ $overtimeRequest->attachments->count() }} file</span>
                @endif
            </div>

            @if ($overtimeRequest->attachments->isNotEmpty())
                <div class="hov-attachments">
                    @foreach ($overtimeRequest->attachments as $attachment)
                        @php
                            $attachmentUrl = route('overtime-requests.attachments.show', [$overtimeRequest, $attachment]);
                            $isImage = str_starts_with(strtolower((string) $attachment->mime_type), 'image/');
                        @endphp
                        <a href="{{ $attachmentUrl }}" target="_blank" rel="noopener noreferrer" class="hov-attachment-item">
                            @if ($isImage)
                                <img src="{{ $attachmentUrl }}" alt="{{ $attachment->original_name }}" loading="lazy" class="hov-attachment-thumb">
                            @else
                                <span class="hov-attachment-ext" aria-hidden="true">{{ strtoupper(pathinfo((string) $attachment->original_name, PATHINFO_EXTENSION) ?: 'FILE') }}</span>
                            @endif
                            <span class="hov-attachment-name">{{ $attachment->original_name }}</span>
                            <span class="hov-attachment-link">Buka ↗</span>
                        </a>
                    @endforeach
                </div>
            @else
                <p class="hov-empty-note">Tidak ada bukti pendukung yang dilampirkan.</p>
            @endif
        </section>

        {{-- Alasan Penolakan --}}
        @if($isRejected && $overtimeRequest->rejection_note)
            <section class="hov-block">
                <h3 class="hov-label hov-label--danger">Alasan Penolakan</h3>
                <p class="hov-rejection-text">{{ $overtimeRequest->rejection_note }}</p>
            </section>
        @endif

        {{-- Catatan Sistem --}}
        @if($overtimeRequest->system_note)
            <section class="hov-block">
                <h3 class="hov-label">Catatan Sistem</h3>
                <p class="hov-system-text">{{ $overtimeRequest->system_note }}</p>
            </section>
        @endif

        {{-- Edit & Aksi --}}
        @php
            $canEdit = $overtimeRequest->user_id !== auth()->id() && $isPendingSpv;
            $canCancel = ($isPendingSpv || $isApproved) && ((int) $overtimeRequest->user_id !== (int) auth()->id() || $isPendingSpv);
        @endphp

        @if($canEdit || $canCancel)
            <div class="hov-actions-area">
                @if($canEdit)
                    @include('overtime_requests._edit_form', ['overtime' => $overtimeRequest])
                @endif

                @if($canCancel)
                    <form method="POST" action="{{ route('overtime-requests.destroy', $overtimeRequest) }}" @if($modal ?? false) target="_top" data-overtime-cancel @endif onsubmit="return confirm('Batalkan pengajuan lembur ini?')" class="hov-cancel-form">
                        @csrf
                        @method('DELETE')
                        <label class="hov-cancel-label" for="cancel_reason">Alasan pembatalan</label>
                        <textarea id="cancel_reason" name="cancel_reason" class="hov-cancel-textarea" rows="2" maxlength="255" required>{{ old('cancel_reason') }}</textarea>
                        <button type="submit" class="hov-cancel-btn">Batalkan Lembur</button>
                    </form>
                @endif
            </div>
        @endif
    </div>
</div>

<style>
    .hov-detail { display: flex; flex-direction: column; gap: 12px; color: #111827; }
    .hov-detail--page { max-width: 760px; }

    .hov-back-btn {
        display: inline-flex; align-items: center; gap: 6px; align-self: flex-start;
        height: 34px; padding: 0 12px; border-radius: 8px;
        border: 1px solid #d1d5db; background: #fff; color: #374151;
        font-size: 13px; font-weight: 600; text-decoration: none;
    }
    .hov-back-btn:hover { border-color: #145da0; color: #145da0; }

    .hov-alert {
        padding: 10px 12px; border-radius: 8px; font-size: 13px; font-weight: 500;
    }
    .hov-alert--success { background: #ecfdf5; border: 1px solid #bbf7d0; color: #15803d; }
    .hov-alert--error   { background: #fef2f2; border: 1px solid #fecaca; color: #b91c1c; }

    .hov-sheet { background: #fff; }
    .hov-detail--page .hov-sheet {
        border: 1px solid #e5e7eb; border-radius: 12px; padding: 20px;
    }

    /* Header */
    .hov-head {
        display: flex; flex-wrap: wrap; align-items: flex-start; justify-content: space-between;
        gap: 10px 16px; padding-bottom: 14px; border-bottom: 1px solid #e5e7eb;
    }
    .hov-head-main { min-width: 0; flex: 1 1 220px; }
    .hov-name { margin: 0; font-size: 17px; font-weight: 700; color: #111827; line-height: 1.3; }
    .hov-meta { margin: 3px 0 0; font-size: 12.5px; color: #6b7280; line-height: 1.4; }
    .hov-head-side { display: flex; flex-direction: column; align-items: flex-end; gap: 4px; flex-shrink: 0; }
    .hov-submitted { font-size: 11.5px; color: #6b7280; font-variant-numeric: tabular-nums; }

    .hov-badge {
        display: inline-flex; align-items: center; padding: 3px 9px; border-radius: 9999px;
        font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.03em; white-space: nowrap;
    }
    .hov-badge--success { background: rgba(34, 197, 94, 0.12); color: #15803d; }
    .hov-badge--error   { background: rgba(239, 68, 68, 0.12); color: #b91c1c; }
    .hov-badge--warning { background: rgba(245, 158, 11, 0.14); color: #a16207; }
    .hov-badge--gray    { background: #f3f4f6; color: #4b5563; }

    /* Info Grid */
    .hov-info-grid {
        display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px 16px;
        margin: 0; padding: 14px 0; border-bottom: 1px solid #e5e7eb;
    }
    .hov-info-item { min-width: 0; }
    .hov-info-item dt {
        font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.04em;
        color: #6b7280; margin-bottom: 2px;
    }
    .hov-info-item dd {
        margin: 0; font-size: 13.5px; font-weight: 600; color: #111827; line-height: 1.4;
        font-variant-numeric: tabular-nums; overflow-wrap: anywhere;
    }
    .hov-info-sub { display: block; font-size: 12px; font-weight: 500; color: #6b7280; margin-top: 1px; }
    .hov-duration { color: #0a3d62 !important; font-weight: 700 !important; }
    .hov-spv-state { font-size: 12px; font-weight: 600; }
    .hov-spv-state.is-approved { color: #15803d; }
    .hov-spv-state.is-rejected { color: #b91c1c; }
    .hov-spv-state.is-pending  { color: #a16207; }

    /* Content Blocks */
    .hov-block { padding: 14px 0; border-bottom: 1px solid #e5e7eb; }
    .hov-block:last-child { border-bottom: none; padding-bottom: 0; }
    .hov-label-row { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-bottom: 6px; }
    .hov-label {
        margin: 0 0 6px; font-size: 11px; font-weight: 700; text-transform: uppercase;
        letter-spacing: 0.04em; color: #6b7280;
    }
    .hov-label-row .hov-label { margin-bottom: 0; }
    .hov-label--danger { color: #b91c1c; }
    .hov-count { font-size: 11.5px; font-weight: 600; color: #6b7280; }

    .hov-description {
        margin: 0; font-size: 13.5px; color: #1f2937; line-height: 1.6;
        white-space: pre-line; overflow-wrap: anywhere;
    }
    .hov-rejection-text {
        margin: 0; padding: 10px 12px; border-radius: 8px;
        background: #fef2f2; border: 1px solid #fecaca; color: #991b1b;
        font-size: 13px; line-height: 1.55; white-space: pre-line; overflow-wrap: anywhere;
    }
    .hov-system-text {
        margin: 0; padding: 10px 12px; border-radius: 8px;
        background: #f8fafc; border: 1px solid #e5e7eb; color: #475569;
        font-size: 12.5px; line-height: 1.55; white-space: pre-line; overflow-wrap: anywhere;
    }

    /* Attachments */
    .hov-attachments { display: flex; flex-direction: column; gap: 6px; }
    .hov-attachment-item {
        display: flex; align-items: center; gap: 10px; padding: 7px 10px;
        border: 1px solid #e5e7eb; border-radius: 8px; background: #f9fafb;
        text-decoration: none; color: #111827; transition: border-color .15s ease, background .15s ease;
    }
    .hov-attachment-item:hover { border-color: #145da0; background: #f0f6fc; }
    .hov-attachment-thumb {
        width: 38px; height: 38px; border-radius: 6px; object-fit: cover; flex-shrink: 0;
        border: 1px solid #e5e7eb; background: #fff;
    }
    .hov-attachment-ext {
        width: 38px; height: 38px; border-radius: 6px; flex-shrink: 0;
        display: inline-flex; align-items: center; justify-content: center;
        background: #e5e7eb; color: #374151; font-size: 10px; font-weight: 700;
    }
    .hov-attachment-name {
        flex: 1; min-width: 0; font-size: 13px; font-weight: 600;
        white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
    }
    .hov-attachment-link { font-size: 12px; font-weight: 600; color: #145da0; flex-shrink: 0; }
    .hov-empty-note { margin: 0; font-size: 12.5px; color: #9ca3af; }

    /* Edit & Cancel Actions */
    .hov-actions-area {
        padding-top: 14px; display: flex; flex-direction: column; gap: 12px;
    }
    .hov-actions-area .overtime-edit {
        margin: 0 !important; padding: 10px 12px; border: 1px solid #e5e7eb; border-radius: 8px; background: #f9fafb;
    }
    .hov-actions-area .overtime-edit summary {
        font-size: 13px; font-weight: 600; color: #145da0; cursor: pointer;
    }
    .hov-actions-area .overtime-edit-form { max-width: 100% !important; font-size: 12.5px; color: #374151; }
    .hov-actions-area .overtime-edit-form label { display: flex; flex-direction: column; gap: 4px; font-weight: 600; }
    .hov-actions-area .overtime-edit-form input,
    .hov-actions-area .overtime-edit-form textarea {
        padding: 7px 10px; border: 1px solid #d1d5db; border-radius: 7px; font: inherit; color: #111827; background: #fff;
    }
    .hov-actions-area .overtime-edit-form button[type="submit"] {
        align-self: flex-start; padding: 8px 14px; border: none; border-radius: 8px;
        background: #145da0; color: #fff; font: inherit; font-weight: 600; cursor: pointer;
    }
    .hov-actions-area .overtime-edit-form button[type="submit"]:hover { background: #0a3d62; }

    .hov-cancel-form { display: flex; flex-direction: column; align-items: flex-end; gap: 6px; margin: 0; }
    .hov-cancel-label { align-self: stretch; font-size: 13px; font-weight: 600; color: #374151; }
    .hov-cancel-textarea {
        box-sizing: border-box; width: 100%; padding: 8px 10px; border: 1px solid #d1d5db; border-radius: 8px;
        font: inherit; font-size: 13px; resize: vertical;
    }
    .hov-cancel-btn {
        padding: 8px 14px; border: 1px solid #fecaca; border-radius: 8px;
        background: #fff; color: #dc2626; font: inherit; font-size: 13px; font-weight: 600;
        cursor: pointer; transition: background .15s ease;
    }
    .hov-cancel-btn:hover { background: #fef2f2; }

    /* Section Header (when used on standalone show page) */
    .section-header-inline { display: flex; align-items: center; gap: 10px; }
    .section-icon { width: 32px; height: 32px; border-radius: 8px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
    .section-icon svg { width: 16px; height: 16px; }
    .section-title { margin: 0; font-size: 1rem; font-weight: 800; color: var(--text-primary, #111827); letter-spacing: -0.01em; line-height: 1.25; }
    .section-subtitle { margin: 0; font-size: 0.8125rem; color: var(--text-muted, #6b7280); font-weight: 500; line-height: 1.35; }
    .icon-navy { background: rgba(10, 61, 98, 0.08); color: var(--primary-dark, #0A3D62); }

    @media (max-width: 520px) {
        .hov-head-side { align-items: flex-start; }
        .hov-info-grid { grid-template-columns: 1fr; gap: 10px; }
    }
</style>
