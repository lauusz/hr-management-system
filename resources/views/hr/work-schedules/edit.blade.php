<x-app title="Edit Jadwal Kerja">
    <x-slot name="header">
        <div class="section-header-inline">
            <div class="section-icon icon-navy" aria-hidden="true">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                </svg>
            </div>
            <div>
                <h1 class="section-title">Edit Jadwal Kerja</h1>
            </div>
        </div>
    </x-slot>

    @php
        $monthLabel = \Carbon\Carbon::parse($month.'-01')->locale('id')->translatedFormat('F Y');
        $groupName = $group?->name ?? 'Tanpa Kelompok';
        $employeeCount = $records->pluck('user_id')->unique()->count();
        $dateCount = $records->pluck('work_date')->map->toDateString()->unique()->count();
        $returnTo = $returnTo ?? 'preview';
        $back = $backUrl ?? ($returnTo === 'index'
            ? route('hr.work-schedules.index', ['month' => $month])
            : route('hr.work-schedules.preview', ['month' => $month, 'group_id' => $groupId]));
        $shiftKey = fn ($record) => $record->shift_id ? (string) $record->shift_id : 'holiday';
        $describe = fn ($record) => $record->shift_name.' ('.($record->is_holiday ? 'Libur' : substr($record->start_time, 0, 5).'–'.substr($record->end_time, 0, 5)).($record->is_wita ? ' WITA' : ' WIB').($record->is_overnight ? ', lintas hari' : '').')';
    @endphp

    <div class="ws-page">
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

        {{-- Top Bar --}}
        <div class="ws-top-bar">
            <a class="ws-back-btn" href="{{ $back }}" data-ws-back>
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                <span>Kembali</span>
            </a>

            <span class="ws-period-pill">{{ $groupName }} · {{ $monthLabel }}</span>
        </div>

        <form method="POST" action="{{ route('hr.work-schedules.update') }}" class="ws-form" id="ws-edit-form">
            @csrf
            <input type="hidden" name="month" value="{{ $month }}">
            <input type="hidden" name="group_id" value="{{ $groupId }}">
            <input type="hidden" name="ids" value="{{ $idsParam }}">
            <input type="hidden" name="fingerprint" value="{{ $fingerprint }}">
            <input type="hidden" name="return" value="{{ $returnTo }}">

            {{-- Controls Card: Group Name, Location, Bulk Shift --}}
            <section class="ws-card ws-controls-card">
                <div class="ws-controls-grid">
                    @if($group)
                        <div class="ws-field">
                            <label class="ws-label" for="ws-edit-group-name">Nama Kelompok</label>
                            <input
                                type="text"
                                id="ws-edit-group-name"
                                name="group_name"
                                maxlength="255"
                                required
                                value="{{ old('group_name', $group->name) }}"
                                class="ws-input"
                                placeholder="Nama kelompok">
                        </div>
                    @endif

                    @if($workLocationReady)
                        <div class="ws-field">
                            <label class="ws-label" for="ws-edit-location-search">Lokasi</label>
                            <input type="hidden" id="ws-edit-location-id" name="work_location_id" value="{{ $currentLocation['id'] ?? '' }}">
                            <input type="hidden" id="ws-edit-location-changed" name="work_location_changed" value="{{ old('work_location_changed') ? 1 : 0 }}">
                            <div class="ws-combo">
                                <input type="search" id="ws-edit-location-search" value="{{ $currentLocation['name'] ?? '' }}"
                                    placeholder="Cari lokasi…" autocomplete="off" class="ws-input"
                                    role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="ws-edit-location-suggestions"
                                    aria-describedby="ws-edit-location-status" data-suggest-url="{{ route('hr.work-schedules.locations') }}">
                                <button type="button" id="ws-edit-location-clear" class="ws-btn-ghost" @unless($currentLocation || $locationMixed) hidden @endunless>Kosongkan</button>
                                <ul id="ws-edit-location-suggestions" class="ws-suggest" role="listbox" aria-label="Saran lokasi" hidden></ul>
                            </div>
                            <p id="ws-edit-location-status" class="ws-suggest-status" role="status" aria-live="polite">{{ $currentLocation ? $currentLocation['name'] : ($locationMixed ? 'Lokasi beragam' : 'Tanpa lokasi') }}</p>
                            @error('work_location_id')
                                <p class="ws-suggest-status ws-suggest-status--error" role="alert">{{ $message }}</p>
                            @enderror
                        </div>
                    @endif

                    <div class="ws-field ws-field--highlight">
                        <label class="ws-label" for="ws-edit-bulk-shift">Ubah Semua Shift</label>
                        <select id="ws-edit-bulk-shift" class="ws-input">
                            <option value="">— Pilih shift —</option>
                            <option value="holiday">Libur</option>
                            @foreach($shifts as $shift)
                                <option value="{{ $shift->id }}">{{ $shift->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </section>

            {{-- Rows Card --}}
            <section class="ws-card ws-table-card">
                <div class="ws-table-head">
                    <div class="ws-table-title-wrap">
                        <h2 class="ws-card-title">Rincian Jadwal</h2>
                        <span class="ws-meta-inline">{{ $employeeCount }} karyawan · {{ $dateCount }} tanggal</span>
                    </div>

                    <div class="ws-summary-bar" aria-live="polite">
                        <span class="ws-pill ws-pill--changed"><strong id="ws-count-changed">0</strong> Diubah</span>
                        <span class="ws-pill ws-pill--removed"><strong id="ws-count-removed">0</strong> Nonaktif</span>
                        <span class="ws-pill ws-pill--kept"><strong id="ws-count-kept">{{ count($records) }}</strong> Tetap</span>
                        <span id="ws-edit-summary" class="ws-sr-only"></span>
                    </div>
                </div>

                <div class="ws-table-wrap">
                    <table class="ws-table">
                        <thead>
                            <tr>
                                <th>Karyawan</th>
                                <th>Tanggal</th>
                                <th>Saat Ini</th>
                                <th>Shift Baru</th>
                                <th>Status</th>
                                <th class="ws-th-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($records as $record)
                                @php
                                    $key = $shiftKey($record);
                                    $empName = $record->user?->name ?? '—';
                                    $dateCarbon = $record->work_date->copy()->locale('id');
                                    $dayName = $dateCarbon->translatedFormat('l');
                                    $dateFormatted = $dateCarbon->translatedFormat('d M Y');
                                    $timeRange = $record->is_holiday
                                        ? 'Libur'
                                        : substr((string) $record->start_time, 0, 5).'–'.substr((string) $record->end_time, 0, 5).' '.($record->is_wita ? 'WITA' : 'WIB');
                                @endphp
                                <tr data-ws-row data-current="{{ $key }}" data-current-label="{{ $describe($record) }}" class="ws-row">
                                    <td data-label="Karyawan">
                                        <span class="ws-emp-name">{{ $empName }}</span>
                                    </td>
                                    <td data-label="Tanggal">
                                        <div class="ws-date-cell">
                                            <span class="ws-date-full">{{ $dateFormatted }}</span>
                                            <span class="ws-date-day">{{ $dayName }}</span>
                                        </div>
                                    </td>
                                    <td data-label="Saat Ini">
                                        <div class="ws-current-cell">
                                            <span class="ws-shift-tag {{ $record->is_holiday ? 'is-holiday' : '' }}">{{ $record->shift_name }}</span>
                                            @unless($record->is_holiday)
                                                <span class="ws-time-text">{{ $timeRange }}</span>
                                            @endunless
                                        </div>
                                    </td>
                                    <td data-label="Shift Baru">
                                        <select
                                            name="rows[{{ $record->id }}][shift]"
                                            class="ws-input ws-input--sm ws-edit-shift"
                                            aria-label="Shift baru {{ $empName }} {{ $record->work_date->format('d/m/Y') }}">
                                            <option value="holiday" @selected(old('rows.'.$record->id.'.shift', $key) === 'holiday')>Libur</option>
                                            @foreach($shifts as $shift)
                                                <option value="{{ $shift->id }}" @selected((string) old('rows.'.$record->id.'.shift', $key) === (string) $shift->id)>{{ $shift->name }}</option>
                                            @endforeach
                                            @unless($key === 'holiday' || $shifts->contains('id', $record->shift_id))
                                                <option value="{{ $key }}" selected>{{ $record->shift_name }} (nonaktif)</option>
                                            @endunless
                                        </select>
                                    </td>
                                    <td data-label="Status">
                                        <span class="ws-row-badge ws-edit-change">Tetap</span>
                                    </td>
                                    <td data-label="Aksi" class="ws-td-right">
                                        <input type="hidden" name="rows[{{ $record->id }}][include]" value="0">
                                        <label class="ws-toggle-btn">
                                            <input
                                                type="checkbox"
                                                name="rows[{{ $record->id }}][include]"
                                                value="1"
                                                class="ws-edit-include ws-sr-only"
                                                checked
                                                aria-label="Pertahankan jadwal {{ $empName }} {{ $record->work_date->format('d/m/Y') }}">
                                            <span data-toggle-label>Nonaktifkan</span>
                                        </label>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- Action Footer --}}
            <div class="ws-submit-bar">
                <a class="ws-btn ws-btn--outline" href="{{ $back }}" data-ws-back>Batal</a>
                <button type="submit" class="ws-btn ws-btn--submit" id="ws-edit-submit">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                    <span>Simpan</span>
                </button>
            </div>
        </form>
    </div>

    <script>
        (() => {
            const form = document.getElementById('ws-edit-form');
            const rows = Array.from(form.querySelectorAll('[data-ws-row]'));
            const summary = document.getElementById('ws-edit-summary');
            const countChangedEl = document.getElementById('ws-count-changed');
            const countRemovedEl = document.getElementById('ws-count-removed');
            const countKeptEl = document.getElementById('ws-count-kept');

            const refresh = () => {
                let changed = 0, removed = 0;
                rows.forEach((row) => {
                    const select = row.querySelector('.ws-edit-shift');
                    const include = row.querySelector('.ws-edit-include').checked;
                    const badge = row.querySelector('.ws-edit-change');
                    const toggleLabel = row.querySelector('[data-toggle-label]');
                    const toggleBtn = row.querySelector('.ws-toggle-btn');

                    select.disabled = !include;
                    row.classList.remove('is-changed', 'is-removed');
                    badge.classList.remove('ws-row-badge--changed', 'ws-row-badge--removed');
                    toggleBtn?.classList.toggle('is-restore', !include);

                    if (!include) {
                        removed++;
                        row.classList.add('is-removed');
                        badge.classList.add('ws-row-badge--removed');
                        badge.textContent = 'Nonaktif';
                        if (toggleLabel) toggleLabel.textContent = 'Aktifkan';
                        return;
                    }

                    if (toggleLabel) toggleLabel.textContent = 'Nonaktifkan';

                    if (select.value !== row.dataset.current) {
                        changed++;
                        row.classList.add('is-changed');
                        badge.classList.add('ws-row-badge--changed');
                        badge.textContent = `→ ${select.selectedOptions[0].textContent}`;
                    } else {
                        badge.textContent = 'Tetap';
                    }
                });

                const kept = rows.length - changed - removed;
                if (countChangedEl) countChangedEl.textContent = String(changed);
                if (countRemovedEl) countRemovedEl.textContent = String(removed);
                if (countKeptEl) countKeptEl.textContent = String(kept);
                if (summary) summary.textContent = `${changed} diubah · ${removed} nonaktif · ${kept} tetap`;
            };

            form.addEventListener('change', refresh);
            document.getElementById('ws-edit-bulk-shift')?.addEventListener('change', (event) => {
                if (!event.target.value) return;
                rows.forEach((row) => {
                    const select = row.querySelector('.ws-edit-shift');
                    if (row.querySelector('.ws-edit-include').checked && Array.from(select.options).some((o) => o.value === event.target.value)) {
                        select.value = event.target.value;
                    }
                });
                refresh();
            });
            form.addEventListener('submit', () => {
                document.getElementById('ws-edit-submit').disabled = true;
            });

            // Tombol Kembali / Batal: kembali ke halaman terakhir (index atau detail) bila same-origin.
            document.querySelectorAll('[data-ws-back]').forEach((btn) => {
                btn.addEventListener('click', (event) => {
                    if (window.history.length > 1 && document.referrer) {
                        try {
                            const ref = new URL(document.referrer);
                            if (ref.origin === window.location.origin && (ref.pathname === '/hr/work-schedules' || ref.pathname === '/hr/work-schedules/preview')) {
                                event.preventDefault();
                                window.history.back();
                            }
                        } catch (_) {}
                    }
                });
            });

            refresh();
        })();

        // Nama Lokasi (AJAX combobox)
        (() => {
            const input = document.getElementById('ws-edit-location-search');
            if (!input) return;
            const idInput = document.getElementById('ws-edit-location-id');
            const changed = document.getElementById('ws-edit-location-changed');
            const list = document.getElementById('ws-edit-location-suggestions');
            const status = document.getElementById('ws-edit-location-status');
            const clearBtn = document.getElementById('ws-edit-location-clear');
            let picked = idInput.value ? input.value : '';
            let items = [];
            let active = -1;
            let timer = null;
            let controller = null;
            let token = 0;

            const setOpen = (open) => {
                list.hidden = !open;
                input.setAttribute('aria-expanded', String(open));
                if (!open) input.removeAttribute('aria-activedescendant');
            };
            const setActive = (index) => {
                active = index;
                const options = list.querySelectorAll('[role="option"]');
                options.forEach((el, i) => el.classList.toggle('is-active', i === index));
                if (options[index]) {
                    input.setAttribute('aria-activedescendant', options[index].id);
                    options[index].scrollIntoView({ block: 'nearest' });
                } else {
                    input.removeAttribute('aria-activedescendant');
                }
            };
            const render = () => {
                list.replaceChildren(...items.map((item, i) => {
                    const li = document.createElement('li');
                    const selectedNow = String(item.id) === idInput.value;
                    li.id = `${list.id}-${item.id}`;
                    li.setAttribute('role', 'option');
                    li.setAttribute('aria-selected', String(selectedNow));
                    li.className = 'ws-suggest-item' + (selectedNow ? ' is-selected' : '');
                    li.dataset.index = String(i);
                    li.textContent = item.name;
                    return li;
                }));
                setOpen(items.length > 0);
                setActive(-1);
            };
            const setLocation = (item) => {
                idInput.value = item ? String(item.id) : '';
                changed.value = '1';
                picked = item ? item.name : '';
                input.value = picked;
                clearBtn.hidden = !item;
                items = [];
                setOpen(false);
                status.textContent = item ? item.name : 'Lokasi akan dikosongkan';
            };

            async function search() {
                const q = input.value.trim();
                controller?.abort();
                const current = new AbortController();
                controller = current;
                const mine = ++token;
                status.textContent = 'Memuat…';
                try {
                    const url = new URL(input.dataset.suggestUrl, window.location.origin);
                    if (q !== '') url.searchParams.set('q', q);
                    const response = await fetch(url, {
                        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        credentials: 'same-origin',
                        signal: current.signal,
                    });
                    if (!response.ok) throw new Error('HTTP ' + response.status);
                    const json = await response.json();
                    if (mine !== token) return;
                    items = json.data || [];
                    render();
                    status.textContent = items.length ? '' : 'Tidak ada hasil.';
                } catch (error) {
                    if (error.name === 'AbortError') return;
                    items = [];
                    setOpen(false);
                    status.textContent = 'Gagal memuat.';
                }
            }

            input.addEventListener('input', () => {
                if (input.value !== picked) {
                    idInput.value = '';
                    changed.value = '0';
                }
                clearTimeout(timer);
                timer = setTimeout(search, 250);
            });
            input.addEventListener('focus', () => { if (items.length) setOpen(true); });
            input.addEventListener('keydown', (event) => {
                if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                    if (list.hidden && items.length) setOpen(true);
                    if (!items.length) return;
                    event.preventDefault();
                    setActive((active + (event.key === 'ArrowDown' ? 1 : -1) + items.length) % items.length);
                } else if (event.key === 'Enter') {
                    event.preventDefault();
                    if (active >= 0) setLocation(items[active]);
                    else if (items.length === 1) setLocation(items[0]);
                } else if (event.key === 'Escape') {
                    setOpen(false);
                }
            });
            list.addEventListener('mousedown', (event) => event.preventDefault());
            list.addEventListener('click', (event) => {
                const option = event.target.closest('[role="option"]');
                if (option) setLocation(items[Number(option.dataset.index)]);
            });
            document.addEventListener('click', (event) => {
                if (!input.closest('.ws-combo')?.contains(event.target)) setOpen(false);
            });
            clearBtn.addEventListener('click', () => {
                setLocation(null);
                input.focus();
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
        .ws-sr-only {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            margin: -1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
            border: 0;
        }

        /* Page & Form */
        .ws-page {
            display: flex;
            flex-direction: column;
            gap: 16px;
            max-width: 1040px;
        }
        .ws-form {
            display: flex;
            flex-direction: column;
            gap: 16px;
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
        .ws-period-pill {
            display: inline-flex;
            align-items: center;
            padding: 6px 12px;
            border-radius: 9999px;
            background: rgba(10, 61, 98, 0.06);
            color: var(--primary-dark);
            font-size: 0.8125rem;
            font-weight: 600;
        }

        /* Cards */
        .ws-card {
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: 14px;
        }
        .ws-controls-card {
            padding: 16px;
        }
        .ws-controls-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 12px;
        }

        /* Fields */
        .ws-field {
            display: flex;
            flex-direction: column;
            gap: 5px;
            min-width: 0;
        }
        .ws-field--highlight {
            padding: 11px 12px;
            border-radius: 10px;
            background: rgba(10, 61, 98, 0.04);
            border: 1px solid rgba(20, 93, 160, 0.15);
        }
        .ws-label {
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--text-muted);
        }
        .ws-input {
            width: 100%;
            min-height: 40px;
            padding: 8px 11px;
            border: 1px solid var(--border);
            border-radius: 10px;
            background: var(--white);
            color: var(--text-primary);
            font-family: inherit;
            font-size: 0.875rem;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        .ws-input--sm {
            min-height: 36px;
            padding: 6px 10px;
            font-size: 0.8125rem;
        }
        .ws-input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(20, 93, 160, 0.12);
        }
        .ws-input:disabled {
            background: var(--gray-50);
            color: var(--text-light);
            cursor: not-allowed;
        }

        /* Location Combobox */
        .ws-combo {
            position: relative;
            display: flex;
            gap: 6px;
            align-items: center;
        }
        .ws-btn-ghost {
            min-height: 40px;
            padding: 0 11px;
            border: 1px solid var(--border);
            border-radius: 10px;
            background: var(--white);
            color: var(--text-muted);
            font-family: inherit;
            font-size: 0.75rem;
            font-weight: 600;
            cursor: pointer;
            white-space: nowrap;
        }
        .ws-btn-ghost:hover {
            background: var(--gray-100);
            color: var(--text-primary);
        }
        .ws-suggest {
            position: absolute;
            top: calc(100% + 4px);
            left: 0;
            right: 0;
            z-index: 40;
            margin: 0;
            padding: 4px;
            list-style: none;
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: 10px;
            box-shadow: 0 10px 24px rgba(10, 61, 98, 0.12);
            max-height: 220px;
            overflow-y: auto;
        }
        .ws-suggest[hidden] { display: none; }
        .ws-suggest-item {
            padding: 8px 10px;
            border-radius: 7px;
            font-size: 0.8125rem;
            color: var(--text-primary);
            cursor: pointer;
        }
        .ws-suggest-item:hover,
        .ws-suggest-item.is-active {
            background: rgba(20, 93, 160, 0.08);
            color: var(--primary-dark);
        }
        .ws-suggest-item.is-selected {
            font-weight: 700;
        }
        .ws-suggest-status {
            margin: 0;
            font-size: 0.75rem;
            color: var(--text-muted);
        }
        .ws-suggest-status--error {
            color: #b91c1c;
        }

        /* Table Card */
        .ws-table-card {
            overflow: hidden;
        }
        .ws-table-head {
            display: flex;
            flex-direction: column;
            gap: 10px;
            padding: 14px 16px;
            border-bottom: 1px solid var(--border-light);
            background: var(--gray-100);
        }
        .ws-table-title-wrap {
            display: flex;
            align-items: baseline;
            flex-wrap: wrap;
            gap: 8px;
        }
        .ws-card-title {
            margin: 0;
            font-size: 0.9375rem;
            font-weight: 700;
            color: var(--text-primary);
        }
        .ws-meta-inline {
            font-size: 0.75rem;
            font-weight: 500;
            color: var(--text-muted);
        }

        .ws-summary-bar {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }
        .ws-pill {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 3px 9px;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        .ws-pill--changed { background: rgba(20, 93, 160, 0.1); color: var(--primary-dark); }
        .ws-pill--removed { background: rgba(239, 68, 68, 0.1); color: #b91c1c; }
        .ws-pill--kept    { background: var(--white); border: 1px solid var(--border); color: var(--text-muted); }

        /* Table */
        .ws-table-wrap {
            width: 100%;
            overflow-x: auto;
        }
        .ws-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.8125rem;
        }
        .ws-table th {
            padding: 11px 14px;
            text-align: left;
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--text-muted);
            border-bottom: 1px solid var(--border-light);
            white-space: nowrap;
        }
        .ws-th-right,
        .ws-td-right {
            text-align: right;
        }
        .ws-table td {
            padding: 11px 14px;
            border-bottom: 1px solid var(--border-light);
            vertical-align: middle;
        }
        .ws-table tbody tr:last-child td {
            border-bottom: 0;
        }
        .ws-row.is-changed {
            background: rgba(20, 93, 160, 0.035);
        }
        .ws-row.is-removed {
            background: rgba(239, 68, 68, 0.035);
        }
        .ws-row.is-removed .ws-emp-name {
            text-decoration: line-through;
            color: var(--text-light);
        }

        .ws-emp-name {
            font-weight: 600;
            color: var(--text-primary);
        }
        .ws-date-cell {
            display: flex;
            flex-direction: column;
            gap: 1px;
        }
        .ws-date-full {
            font-weight: 600;
            color: var(--text-primary);
            white-space: nowrap;
        }
        .ws-date-day {
            font-size: 0.75rem;
            color: var(--text-muted);
        }

        .ws-current-cell {
            display: flex;
            flex-direction: column;
            gap: 2px;
        }
        .ws-shift-tag {
            font-weight: 600;
            color: var(--primary-dark);
        }
        .ws-shift-tag.is-holiday {
            color: var(--text-muted);
        }
        .ws-time-text {
            font-size: 0.75rem;
            color: var(--text-muted);
            white-space: nowrap;
        }

        .ws-row-badge {
            display: inline-flex;
            align-items: center;
            padding: 3px 9px;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
            background: var(--gray-50);
            color: var(--text-muted);
            white-space: nowrap;
        }
        .ws-row-badge--changed {
            background: rgba(20, 93, 160, 0.1);
            color: var(--primary-dark);
        }
        .ws-row-badge--removed {
            background: rgba(239, 68, 68, 0.1);
            color: #b91c1c;
        }

        .ws-toggle-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 6px 11px;
            border-radius: 8px;
            border: 1px solid rgba(239, 68, 68, 0.3);
            background: var(--white);
            color: #b91c1c;
            font-size: 0.75rem;
            font-weight: 600;
            cursor: pointer;
            white-space: nowrap;
            transition: background 0.15s ease, border-color 0.15s ease;
        }
        .ws-toggle-btn:hover {
            background: rgba(239, 68, 68, 0.06);
        }
        .ws-toggle-btn.is-restore {
            border-color: rgba(20, 93, 160, 0.35);
            color: var(--primary);
        }
        .ws-toggle-btn.is-restore:hover {
            background: rgba(20, 93, 160, 0.06);
        }

        /* Submit Bar */
        .ws-submit-bar {
            display: flex;
            flex-direction: column-reverse;
            gap: 10px;
        }
        .ws-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            min-height: 44px;
            padding: 10px 20px;
            border-radius: 12px;
            font-family: inherit;
            font-size: 0.875rem;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: background 0.15s ease, transform 0.15s ease, box-shadow 0.15s ease;
        }
        .ws-btn--outline {
            background: var(--white);
            border: 1px solid var(--border);
            color: var(--text-secondary);
        }
        .ws-btn--outline:hover {
            background: var(--gray-100);
        }
        .ws-btn--submit {
            border: 0;
            background: linear-gradient(135deg, var(--primary-dark), var(--primary));
            color: #fff;
            box-shadow: 0 4px 12px rgba(10, 61, 98, 0.2);
        }
        .ws-btn--submit:hover:not(:disabled) {
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(10, 61, 98, 0.28);
        }
        .ws-btn:disabled {
            opacity: 0.65;
            cursor: not-allowed;
        }

        /* Mobile Card Table */
        @media (max-width: 767px) {
            .ws-table-wrap {
                overflow: visible;
            }
            .ws-table thead {
                display: none;
            }
            .ws-table,
            .ws-table tbody,
            .ws-table tr,
            .ws-table td {
                display: block;
                width: 100%;
            }
            .ws-table tbody {
                display: flex;
                flex-direction: column;
                gap: 10px;
                padding: 12px;
            }
            .ws-table tr {
                border: 1px solid var(--border);
                border-radius: 12px;
                padding: 12px;
                background: var(--white);
            }
            .ws-table td {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 10px;
                padding: 5px 0;
                border: 0;
                text-align: right;
            }
            .ws-table td::before {
                content: attr(data-label);
                font-size: 0.75rem;
                font-weight: 600;
                color: var(--text-muted);
                text-align: left;
                flex-shrink: 0;
            }
            .ws-date-cell,
            .ws-current-cell {
                align-items: flex-end;
            }
            .ws-table td[data-label="Shift Baru"] {
                flex-direction: column;
                align-items: stretch;
                gap: 4px;
                padding-top: 8px;
            }
            .ws-table td[data-label="Aksi"] {
                padding-top: 10px;
                margin-top: 6px;
                border-top: 1px solid var(--border-light);
                justify-content: flex-end;
            }
            .ws-table td[data-label="Aksi"]::before {
                display: none;
            }
        }

        /* Tablet & Desktop */
        @media (min-width: 640px) {
            .ws-submit-bar {
                flex-direction: row;
                justify-content: flex-end;
                align-items: center;
            }
            .ws-btn--submit {
                min-width: 150px;
            }
        }

        @media (min-width: 768px) {
            .ws-page,
            .ws-form {
                gap: 18px;
            }
            .ws-controls-card {
                padding: 18px 20px;
            }
            .ws-controls-grid {
                grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
                align-items: start;
                gap: 14px;
            }
            .ws-table-head {
                flex-direction: row;
                align-items: center;
                justify-content: space-between;
                padding: 14px 18px;
            }
        }
    </style>
</x-app>
