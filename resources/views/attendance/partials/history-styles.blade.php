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
    .ah-page {
        display: flex;
        flex-direction: column;
        gap: 16px;
        max-width: 980px;
    }

    /* Top Action Bar */
    .ah-top-bar {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }
    .ah-period-pill {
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
    .ah-period-pill svg {
        flex-shrink: 0;
        color: var(--primary);
    }
    .ah-btn-back {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        min-height: 42px;
        padding: 9px 16px;
        background: var(--white);
        color: var(--primary-dark);
        border: 1px solid var(--border);
        border-radius: 12px;
        font-size: 0.8125rem;
        font-weight: 600;
        text-decoration: none;
        white-space: nowrap;
        transition: background 0.15s ease, border-color 0.15s ease;
    }
    .ah-btn-back:hover {
        background: var(--gray-100);
        border-color: rgba(20, 93, 160, 0.35);
    }

    /* Filter Card (konsisten dengan /overtime-requests) */
    .ah-filter-card {
        display: flex;
        flex-direction: column;
        gap: 12px;
        background: var(--white);
        border: 1px solid var(--border);
        border-radius: 14px;
        padding: 14px;
    }
    .ah-mode-switch {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 4px;
        background: var(--gray-50);
        padding: 4px;
        border-radius: 10px;
        border: 1px solid var(--border-light);
    }
    .ah-mode-btn {
        border: 0;
        background: transparent;
        color: var(--text-muted);
        font-family: inherit;
        font-size: 0.8125rem;
        font-weight: 600;
        padding: 8px 10px;
        border-radius: 8px;
        cursor: pointer;
        white-space: nowrap;
        transition: background 0.15s ease, color 0.15s ease, box-shadow 0.15s ease;
    }
    .ah-mode-btn.is-active {
        background: var(--white);
        color: var(--primary-dark);
        box-shadow: 0 1px 3px rgba(10, 61, 98, 0.1);
    }
    .ah-filter-fields {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 10px;
    }
    .ah-filter-fields[hidden] {
        display: none;
    }
    .ah-field {
        display: flex;
        flex-direction: column;
        gap: 4px;
        min-width: 0;
    }
    .ah-field label {
        font-size: 0.75rem;
        font-weight: 600;
        color: var(--text-muted);
    }
    .ah-input {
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
    .ah-input:focus {
        outline: none;
        border-color: var(--primary);
        box-shadow: 0 0 0 3px rgba(20, 93, 160, 0.12);
    }
    .ah-btn-filter {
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
    .ah-btn-filter:hover {
        background: var(--primary-dark);
    }

    /* Alert */
    .ah-alert {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        padding: 12px 14px;
        border-radius: 12px;
        font-size: 0.8125rem;
        font-weight: 500;
        line-height: 1.45;
    }
    .ah-alert svg {
        flex-shrink: 0;
        margin-top: 1px;
    }
    .ah-alert--error {
        background: rgba(239, 68, 68, 0.08);
        border: 1px solid rgba(239, 68, 68, 0.25);
        color: #b91c1c;
    }

    /* Summary Strip */
    .ah-summary {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        background: var(--white);
        border: 1px solid var(--border);
        border-radius: 14px;
        overflow: hidden;
    }
    .ah-summary-item {
        display: flex;
        flex-direction: column;
        gap: 4px;
        padding: 13px 16px;
        border-bottom: 1px solid var(--border-light);
        border-right: 1px solid var(--border-light);
    }
    .ah-summary-item:nth-child(2) {
        border-right: 0;
    }
    .ah-summary-item--wide {
        grid-column: 1 / -1;
        border-right: 0;
        border-bottom: 0;
        flex-direction: row;
        align-items: center;
        justify-content: space-between;
    }
    .ah-summary-label {
        font-size: 0.75rem;
        font-weight: 600;
        color: var(--text-muted);
    }
    .ah-summary-value {
        font-size: 1.1875rem;
        font-weight: 700;
        color: var(--text-primary);
        line-height: 1.2;
    }
    .ah-summary-unit {
        font-size: 0.75rem;
        font-weight: 600;
        color: var(--text-muted);
    }
    .ah-summary-value--success { color: #15803d; }
    .ah-summary-value--warning { color: #b45309; }

    /* Section */
    .ah-section {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }
    .ah-section-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 0 2px;
    }
    .ah-section-heading {
        margin: 0;
        font-size: 0.9375rem;
        font-weight: 700;
        color: var(--text-primary);
    }
    .ah-count-pill {
        font-size: 0.75rem;
        font-weight: 600;
        color: var(--text-muted);
        background: var(--white);
        border: 1px solid var(--border);
        padding: 3px 10px;
        border-radius: 9999px;
    }

    /* Session Cards */
    .ah-list {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }
    .ah-card {
        display: flex;
        flex-direction: column;
        gap: 12px;
        background: var(--white);
        border: 1px solid var(--border);
        border-radius: 14px;
        padding: 14px;
    }

    .ah-card-head {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 10px;
        flex-wrap: wrap;
    }
    .ah-card-head-left {
        display: flex;
        align-items: center;
        gap: 11px;
        min-width: 0;
        flex: 1;
    }
    .ah-date-chip {
        width: 44px;
        min-height: 46px;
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
    .ah-date-day {
        font-size: 1rem;
        font-weight: 700;
        line-height: 1.1;
    }
    .ah-date-month {
        font-size: 0.6875rem;
        font-weight: 600;
        text-transform: uppercase;
        color: var(--primary);
        margin-top: 1px;
    }
    .ah-card-title-wrap {
        min-width: 0;
        flex: 1;
    }
    .ah-card-date {
        margin: 0;
        font-size: 0.875rem;
        font-weight: 700;
        color: var(--text-primary);
        line-height: 1.3;
    }
    .ah-card-sub {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 6px 8px;
        margin-top: 4px;
    }
    .ah-type {
        display: inline-flex;
        align-items: center;
        padding: 2px 8px;
        border-radius: 6px;
        font-size: 0.6875rem;
        font-weight: 700;
    }
    .ah-type--office   { background: rgba(10, 61, 98, 0.08);   color: var(--primary-dark); }
    .ah-type--remote   { background: rgba(124, 58, 237, 0.09); color: #6D28D9; }
    .ah-type--flexible { background: rgba(13, 148, 136, 0.1);  color: #0F766E; }

    .ah-shift-inline {
        font-size: 0.75rem;
        color: var(--text-muted);
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        max-width: 100%;
    }

    /* Status Pill */
    .ah-status {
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
    .ah-status-dot {
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: currentColor;
        flex-shrink: 0;
    }
    .ah-status--success { background: rgba(34, 197, 94, 0.12); color: #15803d; }
    .ah-status--warning { background: rgba(245, 158, 11, 0.14); color: #a16207; }
    .ah-status--error   { background: rgba(239, 68, 68, 0.12); color: #b91c1c; }
    .ah-status--gray    { background: var(--gray-50); color: var(--text-secondary); }

    /* Endpoints (Masuk & Pulang) */
    .ah-points {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }
    .ah-point {
        position: relative;
        display: flex;
        flex-direction: column;
        gap: 6px;
        text-align: left;
        width: 100%;
        padding: 11px 12px;
        border-radius: 12px;
        border: 1px solid var(--border-light);
        background: var(--gray-100);
        font-family: inherit;
        cursor: pointer;
        transition: border-color 0.15s ease, background 0.15s ease;
    }
    .ah-point:hover {
        border-color: rgba(20, 93, 160, 0.35);
    }
    .ah-point:focus-visible {
        outline: 3px solid rgba(20, 93, 160, 0.28);
        outline-offset: 2px;
    }
    .ah-point--in.is-recorded {
        background: rgba(34, 197, 94, 0.05);
        border-color: rgba(34, 197, 94, 0.22);
    }
    .ah-point--out.is-recorded {
        background: rgba(20, 93, 160, 0.05);
        border-color: rgba(20, 93, 160, 0.2);
    }

    .ah-point-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 6px;
    }
    .ah-point-label {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-size: 0.75rem;
        font-weight: 600;
        color: var(--text-muted);
    }
    .ah-point--in.is-recorded .ah-point-label svg { color: #15803d; }
    .ah-point--out.is-recorded .ah-point-label svg { color: var(--primary); }

    .ah-count-badge {
        font-size: 0.6875rem;
        font-weight: 700;
        padding: 1px 6px;
        border-radius: 9999px;
        background: rgba(10, 61, 98, 0.09);
        color: var(--primary-dark);
    }

    .ah-time-stack {
        display: flex;
        flex-direction: column;
        gap: 4px;
    }
    .ah-time-row {
        display: flex;
        align-items: baseline;
        flex-wrap: wrap;
        gap: 4px 6px;
    }
    .ah-time-val {
        font-size: 1.0625rem;
        font-weight: 700;
        color: var(--text-primary);
        font-variant-numeric: tabular-nums;
        line-height: 1.2;
    }
    .ah-time-val--empty {
        color: var(--text-light);
    }
    .ah-tz {
        font-size: 0.6875rem;
        font-weight: 600;
        color: var(--text-muted);
    }
    .ah-mini-badge {
        font-size: 0.625rem;
        font-weight: 700;
        padding: 2px 6px;
        border-radius: 9999px;
    }
    .ah-mini-badge--success { background: rgba(34, 197, 94, 0.14); color: #15803d; }
    .ah-mini-badge--warning { background: rgba(245, 158, 11, 0.16); color: #a16207; }
    .ah-mini-badge--error   { background: rgba(239, 68, 68, 0.14); color: #b91c1c; }

    .ah-point-loc {
        display: flex;
        align-items: center;
        gap: 4px;
        font-size: 0.75rem;
        color: var(--text-muted);
        min-width: 0;
    }
    .ah-point-loc svg {
        flex-shrink: 0;
    }
    .ah-point-loc-text {
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .ah-point-empty {
        display: flex;
        flex-direction: column;
        gap: 2px;
    }
    .ah-point-empty-label {
        font-size: 0.75rem;
        color: var(--text-light);
    }

    .ah-point-indicators {
        display: flex;
        align-items: center;
        gap: 6px;
        margin-top: auto;
        color: var(--text-light);
    }
    .ah-indicator-icon {
        display: inline-flex;
    }

    /* Notes */
    .ah-notes {
        display: flex;
        flex-direction: column;
        gap: 8px;
    }
    .ah-note {
        padding: 9px 12px;
        border-radius: 10px;
        background: var(--gray-100);
        border-left: 3px solid var(--primary);
        font-size: 0.8125rem;
    }
    .ah-note--hrd {
        background: rgba(245, 158, 11, 0.08);
        border-left-color: #d97706;
    }
    .ah-note strong {
        display: block;
        font-size: 0.75rem;
        font-weight: 700;
        color: var(--text-primary);
        margin-bottom: 2px;
    }
    .ah-note p {
        margin: 0;
        color: var(--text-secondary);
        line-height: 1.45;
        overflow-wrap: anywhere;
    }

    /* Card Footer */
    .ah-card-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding-top: 10px;
        border-top: 1px solid var(--border-light);
    }
    .ah-duration-chip {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-size: 0.75rem;
        font-weight: 600;
        color: var(--primary-dark);
        background: rgba(10, 61, 98, 0.06);
        padding: 4px 10px;
        border-radius: 8px;
    }
    .ah-footer-muted {
        font-size: 0.75rem;
        color: var(--text-light);
    }
    .ah-btn-evidence {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 7px 12px;
        border-radius: 9px;
        border: 1px solid var(--border);
        background: var(--white);
        color: var(--primary);
        font-family: inherit;
        font-size: 0.75rem;
        font-weight: 700;
        cursor: pointer;
        white-space: nowrap;
        transition: background 0.15s ease, border-color 0.15s ease;
    }
    .ah-btn-evidence:hover {
        background: rgba(20, 93, 160, 0.06);
        border-color: rgba(20, 93, 160, 0.35);
    }

    /* Empty State */
    .ah-empty {
        text-align: center;
        padding: 44px 20px;
        background: var(--white);
        border: 1px solid var(--border);
        border-radius: 14px;
    }
    .ah-empty-icon {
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
    .ah-empty-title {
        margin: 0 0 6px;
        font-size: 0.9375rem;
        font-weight: 700;
        color: var(--text-primary);
    }
    .ah-empty-desc {
        margin: 0 auto;
        max-width: 320px;
        font-size: 0.8125rem;
        color: var(--text-muted);
        line-height: 1.5;
    }
    .ah-empty-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        margin-top: 14px;
        padding: 9px 16px;
        border-radius: 10px;
        background: var(--primary);
        color: #fff;
        font-size: 0.8125rem;
        font-weight: 600;
        text-decoration: none;
    }
    .ah-empty-btn:hover {
        background: var(--primary-dark);
    }

    /* ========================================== */
    /* MODAL BUKTI KEHADIRAN                      */
    /* ========================================== */
    #attendance-evidence-modal .modal-card { max-width: 1040px; width: 100%; }
    .attendance-evidence-meta { display: flex; align-items: center; gap: 8px; margin-bottom: 16px; color: var(--text-primary); }
    .attendance-evidence-meta strong { font-size: 1rem; font-weight: 800; color: var(--text-primary); }
    .attendance-evidence-meta span { padding: 3px 10px; color: #15803d; font-size: 11px; font-weight: 700; background: rgba(34, 197, 94, 0.12); border-radius: 999px; }

    .attendance-evidence-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
    .attendance-evidence-panel { min-width: 0; padding: 14px; background: var(--gray-100); border: 1px solid var(--border); border-radius: 12px; }
    .attendance-evidence-panel h4 { margin: 0 0 10px; color: var(--text-secondary); font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; }
    .attendance-evidence-list { display: grid; gap: 14px; }
    .attendance-evidence-entry { padding-top: 14px; border-top: 1px solid var(--border); }
    .attendance-evidence-entry:first-child { padding-top: 0; border-top: 0; }
    .attendance-evidence-entry-time { margin: 0 0 8px; color: #15803d; font-size: 12px; font-weight: 700; }
    .attendance-evidence-notes { margin: 0 0 10px; color: var(--text-secondary); font-size: 12px; overflow-wrap: anywhere; white-space: pre-wrap; background: #fff; padding: 8px 10px; border-radius: 8px; border: 1px solid var(--border); }
    .attendance-evidence-notes--hrd { background: #fffbeb; border-color: #fde68a; color: #78350f; border-left: 3px solid #d97706; }

    .attendance-evidence-subgrid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
    .attendance-evidence-block h5 { margin: 0 0 6px; font-size: 11px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.03em; }

    .attendance-evidence-photo-btn { display: block; position: relative; width: 100%; padding: 0; border: 1px solid var(--border); border-radius: 8px; overflow: hidden; background: var(--gray-50); cursor: pointer; text-align: left; }
    .attendance-evidence-photo { display: block; width: 100%; height: min(30vh, 220px); object-fit: cover; }
    .attendance-evidence-photo-hint { position: absolute; bottom: 6px; right: 6px; background: rgba(15, 23, 42, 0.78); color: #fff; font-size: 10px; font-weight: 600; padding: 2px 7px; border-radius: 4px; pointer-events: none; }

    .attendance-evidence-coordinates { margin: -2px 0 6px; color: var(--text-muted); font-family: monospace; font-size: 11px; word-break: break-all; }
    .attendance-evidence-photo-spacer { visibility: hidden; }
    .attendance-evidence-map { display: block; width: 100%; height: min(30vh, 220px); border: 0; border-radius: 8px; background: var(--gray-50); }
    .attendance-evidence-empty { display: flex; align-items: center; justify-content: center; min-height: 120px; margin: 0; color: var(--text-light); font-size: 13px; font-style: italic; text-align: center; }

    @media (max-width: 767px) {
        .attendance-evidence-grid { grid-template-columns: 1fr; gap: 14px; }
        .attendance-evidence-subgrid { grid-template-columns: 1fr; gap: 10px; }
        .attendance-evidence-photo-spacer { display: none; }
        .attendance-evidence-photo,
        .attendance-evidence-map { height: 180px; }
    }

    /* Tablet & Desktop */
    @media (min-width: 640px) {
        .ah-top-bar {
            flex-direction: row;
            align-items: center;
            justify-content: space-between;
        }
        .ah-summary {
            grid-template-columns: repeat(3, 1fr);
        }
        .ah-summary-item {
            border-bottom: 0;
            border-right: 1px solid var(--border-light);
            padding: 15px 20px;
        }
        .ah-summary-item:nth-child(2) {
            border-right: 1px solid var(--border-light);
        }
        .ah-summary-item--wide {
            grid-column: auto;
            flex-direction: column;
            align-items: flex-start;
            justify-content: flex-start;
            border-right: 0;
        }
        .ah-summary-value {
            font-size: 1.25rem;
        }
    }

    @media (min-width: 768px) {
        .ah-page {
            gap: 18px;
        }
        .ah-filter-card {
            flex-direction: row;
            align-items: flex-end;
            gap: 12px;
            padding: 14px 16px;
        }
        .ah-mode-switch {
            flex: 0 0 auto;
            align-self: flex-end;
        }
        .ah-filter-fields {
            flex: 1;
        }
        .ah-btn-filter {
            flex-shrink: 0;
            padding: 9px 22px;
        }
        .ah-card {
            padding: 18px 20px;
            gap: 14px;
        }
        .ah-date-chip {
            width: 48px;
            min-height: 48px;
        }
        .ah-point {
            padding: 12px 14px;
        }
        .ah-time-val {
            font-size: 1.1875rem;
        }
    }
</style>
