<x-app title="Form Pengajuan Lembur">
    <x-slot name="header">
        <div class="section-header-inline">
            <div class="section-icon icon-navy">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <div>
                <h1 class="section-title">Pengajuan Lembur</h1>
                <p class="section-subtitle">Isi data lembur Anda di bawah ini</p>
            </div>
        </div>
    </x-slot>

    <div class="otc-page">
        <div class="otc-top-bar">
            <a href="{{ route('overtime-requests.index') }}" class="otc-back-btn" aria-label="Kembali ke daftar lembur">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                <span>Kembali ke Riwayat</span>
            </a>

            @if (! empty($zoneLabel))
                <span class="otc-zone-pill">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    Waktu setempat ({{ $zoneLabel }})
                </span>
            @endif
        </div>

        @if (session('error'))
            <div class="otc-alert otc-alert--error" role="alert">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        <form action="{{ route('overtime-requests.store') }}" method="POST" enctype="multipart/form-data" class="otc-form">
            @csrf

            {{-- Langkah 1: Tanggal & Waktu --}}
            <section class="otc-card">
                <div class="otc-card-head">
                    <span class="otc-step-num">1</span>
                    <div>
                        <h2 class="otc-card-title">Tanggal &amp; Waktu</h2>
                        @if (! empty($zoneLabel))
                            <p class="otc-card-sub">Jam diisi dalam waktu setempat ({{ $zoneLabel }}); zona final mengikuti tanggal lembur.</p>
                        @endif
                    </div>
                </div>

                <div class="otc-field">
                    <label for="overtime_date" class="otc-label">
                        Tanggal Lembur <span class="otc-required">*</span>
                    </label>
                    <div class="otc-input-wrap">
                        <svg class="otc-input-icon" width="17" height="17" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                        <input type="text" name="overtime_date" id="overtime_date"
                            class="otc-input otc-input--icon @error('overtime_date') otc-input--error @enderror"
                            value="{{ old('overtime_date') }}" placeholder="Pilih tanggal lembur" autocomplete="off" required>
                    </div>
                    @error('overtime_date')
                        <div class="otc-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="otc-time-grid">
                    @foreach (['start_time' => 'Jam Mulai Lembur', 'end_time' => 'Jam Selesai Lembur'] as $field => $label)
                        @php
                            $oldTime = old($field);
                            $oldTime = is_string($oldTime) && preg_match('/^(?:[01][0-9]|2[0-3]):(?:00|30)$/', $oldTime) ? $oldTime : '';
                            $pickerPrompt = 'Pilih ' . strtolower($label);
                        @endphp
                        <div class="otc-field">
                            <label class="otc-label" for="{{ $field }}_button">
                                {{ $label }} <span class="otc-required">*</span>
                            </label>
                            <input type="hidden" name="{{ $field }}" id="{{ $field }}" value="{{ $oldTime }}">
                            <button type="button" id="{{ $field }}_button"
                                class="otc-input otc-time-button @error($field) otc-input--error @enderror"
                                data-time-field="{{ $field }}"
                                data-picker-title="{{ $pickerPrompt }}"
                                aria-haspopup="dialog"
                                @error($field) aria-invalid="true" aria-describedby="{{ $field }}_error" @enderror>
                                {{ $oldTime ?: $pickerPrompt }}
                            </button>
                            @error($field)
                                <div class="otc-error" id="{{ $field }}_error">{{ $message }}</div>
                            @enderror
                        </div>
                    @endforeach
                </div>

                <div class="otc-field">
                    @php
                        $breakOptions = [0 => 'Tanpa istirahat', 30 => '30 menit', 60 => '1 jam', 90 => '1 jam 30 menit', 120 => '2 jam', 150 => '2 jam 30 menit', 180 => '3 jam', 210 => '3 jam 30 menit', 240 => '4 jam', 270 => '4 jam 30 menit', 300 => '5 jam'];
                        $oldBreak = (string) old('break_duration_minutes', '0');
                        $oldBreakLabel = $breakOptions[(int) $oldBreak] ?? 'Tanpa istirahat';
                    @endphp
                    <label class="otc-label" for="break_duration_minutes_button">Durasi Istirahat</label>
                    <select name="break_duration_minutes" id="break_duration_minutes" class="otc-sr-only" @error('break_duration_minutes') aria-invalid="true" aria-describedby="break_duration_minutes_error" @enderror>
                        @foreach ([0 => 'Tanpa istirahat', 30 => '30 menit', 60 => '1 jam', 90 => '1 jam 30 menit', 120 => '2 jam', 150 => '2 jam 30 menit', 180 => '3 jam', 210 => '3 jam 30 menit', 240 => '4 jam', 270 => '4 jam 30 menit', 300 => '5 jam'] as $minutes => $label)
                            <option value="{{ $minutes }}" @selected((string) old('break_duration_minutes', '0') === (string) $minutes)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <button type="button" id="break_duration_minutes_button"
                        class="otc-input otc-time-button @error('break_duration_minutes') otc-input--error @enderror"
                        aria-haspopup="dialog"
                        @error('break_duration_minutes') aria-invalid="true" aria-describedby="break_duration_minutes_error" @enderror>
                        {{ $oldBreakLabel }}
                    </button>
                    @error('break_duration_minutes')
                        <div class="otc-error" id="break_duration_minutes_error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="otc-total">
                    <div class="otc-total-label">Durasi Lembur</div>
                    <div id="otc-total-value" class="otc-total-value" aria-live="polite">0 jam</div>
                </div>

                {{-- Dialog Picker Jam --}}
                <dialog id="otc-time-picker" class="otc-time-picker" aria-labelledby="otc-time-picker-title">
                    <h2 id="otc-time-picker-title">Pilih jam mulai lembur</h2>
                    <div class="otc-picker-columns">
                        <div class="otc-wheel-col">
                            <label class="otc-wheel-label" for="otc-picker-hour">Jam</label>
                            <select id="otc-picker-hour" size="5" aria-label="Jam" class="otc-sr-only">
                                @for ($hour = 0; $hour < 24; $hour++)
                                    <option value="{{ sprintf('%02d', $hour) }}">{{ sprintf('%02d', $hour) }}</option>
                                @endfor
                            </select>
                            <div class="otc-wheel-stage">
                                <div class="otc-wheel-highlight" aria-hidden="true"></div>
                                <div class="otc-wheel-scroller" id="otc-wheel-hour" data-wheel-for="otc-picker-hour" tabindex="0" role="listbox" aria-label="Pilih Jam"></div>
                            </div>
                        </div>
                        <div class="otc-wheel-col">
                            <label class="otc-wheel-label" for="otc-picker-minute">Menit</label>
                            <select id="otc-picker-minute" size="5" aria-label="Menit" class="otc-sr-only">
                                <option value="00">00</option>
                                <option value="30">30</option>
                            </select>
                            <div class="otc-wheel-stage">
                                <div class="otc-wheel-highlight" aria-hidden="true"></div>
                                <div class="otc-wheel-scroller" id="otc-wheel-minute" data-wheel-for="otc-picker-minute" tabindex="0" role="listbox" aria-label="Pilih Menit"></div>
                            </div>
                        </div>
                    </div>
                    <div class="otc-picker-actions">
                        <button type="button" id="otc-picker-cancel" class="otc-picker-btn-cancel">Batal</button>
                        <button type="button" id="otc-picker-save" class="otc-picker-btn-save">Pilih</button>
                    </div>
                </dialog>

                {{-- Dialog Picker Istirahat --}}
                <dialog id="otc-break-picker" class="otc-time-picker" aria-labelledby="otc-break-picker-title">
                    <h2 id="otc-break-picker-title">Pilih durasi istirahat</h2>
                    <div class="otc-wheel-col">
                        <div class="otc-wheel-stage">
                            <div class="otc-wheel-highlight" aria-hidden="true"></div>
                            <div class="otc-wheel-scroller" id="otc-wheel-break" tabindex="0" role="listbox" aria-label="Pilih Durasi Istirahat"></div>
                        </div>
                    </div>
                    <div class="otc-picker-actions">
                        <button type="button" id="otc-break-picker-save" class="otc-picker-btn-save">Pilih</button>
                    </div>
                </dialog>
            </section>

            {{-- Langkah 2: Keterangan & Bukti --}}
            <section class="otc-card">
                <div class="otc-card-head">
                    <span class="otc-step-num">2</span>
                    <div>
                        <h2 class="otc-card-title">Keterangan &amp; Bukti</h2>
                        <p class="otc-card-sub">Jelaskan pekerjaan lembur dan lampirkan bukti bila ada.</p>
                    </div>
                </div>

                <div class="otc-field">
                    <label for="description" class="otc-label">
                        Keterangan Pekerjaan <span class="otc-required">*</span>
                    </label>
                    <textarea name="description" id="description" rows="4"
                        class="otc-textarea @error('description') otc-input--error @enderror"
                        placeholder="Jelaskan pekerjaan yang dilakukan..." required>{{ old('description') }}</textarea>
                    @error('description')
                        <div class="otc-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="otc-field">
                    <label for="photoInput" class="otc-label">
                        Bukti Pendukung <span class="otc-label-opt">(opsional, disarankan)</span>
                    </label>
                    <div class="lrc-upload" id="uploadBox">
                        <input type="file" name="photos[]" id="photoInput" class="lrc-upload__input"
                            accept=".jpg,.jpeg,.png,.webp,.heic,.heif,.pdf,.doc,.docx,.xls,.xlsx"
                            data-max-file-size="8388608" data-max-file-label="8 MB" multiple>
                        <div class="lrc-upload__content">
                            <div class="lrc-upload__icon" aria-hidden="true">
                                <svg width="22" height="22" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/>
                                </svg>
                            </div>
                            <span class="lrc-upload__title">Klik untuk pilih file</span>
                            <span class="lrc-upload__desc">JPG, PNG, PDF, DOCX, XLSX · Maks 3 file (8 MB/file)</span>
                        </div>
                    </div>
                    <div id="photoError" role="alert" class="otc-error" style="display:none;"></div>
                    @if ($errors->has('photos') || $errors->has('photos.*') || $errors->has('photo'))
                        <div class="otc-error" role="alert">{{ $errors->first('photos') ?: ($errors->first('photos.*') ?: $errors->first('photo')) }}</div>
                    @endif
                    <div id="photoListContainer" class="otc-file-list" style="display:none;"></div>
                </div>
            </section>

            {{-- Submit Bar --}}
            <div class="otc-submit-wrap">
                <a href="{{ route('overtime-requests.index') }}" class="otc-btn-cancel">Batal</a>
                <button type="submit" class="otc-btn-submit" id="btn-submit">
                    <span id="btn-text">Ajukan Lembur</span>
                    <span id="btn-spinner" class="otc-spinner" role="status" aria-hidden="true" style="display:none;"></span>
                </button>
            </div>
        </form>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.querySelector('form');
            const btnSubmit = document.getElementById('btn-submit');
            const btnText = document.getElementById('btn-text');
            const btnSpinner = document.getElementById('btn-spinner');

            const picker = document.getElementById('otc-time-picker');
            const hour = document.getElementById('otc-picker-hour');
            const minute = document.getElementById('otc-picker-minute');
            let activeButton;

            const ITEM_HEIGHT = 44;
            const hourValues = Array.from({ length: 24 }, function(_, i) { return String(i).padStart(2, '0'); });
            const minuteValues = ['00', '30'];

            function createInfiniteWheel(scrollerId, selectEl, values, cycles, labels) {
                const scroller = document.getElementById(scrollerId);
                if (!scroller || !scroller.appendChild) return null;

                const len = values.length;
                const midCycle = Math.floor(cycles / 2);
                const total = len * cycles;
                const items = [];
                scroller.innerHTML = '';

                for (let i = 0; i < total; i++) {
                    const val = values[i % len];
                    const label = labels ? labels[i % len] : val;
                    const item = document.createElement('button');
                    item.type = 'button';
                    item.className = 'otc-wheel-item';
                    item.dataset.wheelIndex = String(i);
                    item.dataset.wheelValue = val;
                    item.setAttribute('role', 'option');
                    item.textContent = label;
                    item.addEventListener('click', function() {
                        setFromValue(val);
                    });
                    scroller.appendChild(item);
                    items.push(item);
                }

                let settleTimer = null;
                let isAdjusting = false;

                function updateVisuals(activeIndex) {
                    for (let i = 0; i < items.length; i++) {
                        const dist = Math.abs(i - activeIndex);
                        const el = items[i];
                        el.classList.toggle('is-selected', dist === 0);
                        el.classList.toggle('is-near', dist === 1);
                        el.setAttribute('aria-selected', dist === 0 ? 'true' : 'false');
                    }
                }

                function setFromValue(val) {
                    clearTimeout(settleTimer);
                    let valIdx = values.indexOf(val);
                    if (valIdx === -1) valIdx = 0;
                    const targetIndex = midCycle * len + valIdx;
                    selectEl.value = values[valIdx];
                    updateVisuals(targetIndex);
                    isAdjusting = true;
                    scroller.scrollTo({ top: targetIndex * ITEM_HEIGHT, behavior: 'instant' });
                    isAdjusting = false;
                }

                scroller.addEventListener('scroll', function() {
                    if (isAdjusting) return;
                    let idx = Math.round(scroller.scrollTop / ITEM_HEIGHT);
                    if (idx < 0) idx = 0;
                    if (idx >= total) idx = total - 1;

                    const valIdx = ((idx % len) + len) % len;
                    selectEl.value = values[valIdx];

                    if (cycles > 1 && (idx < len * 2 || idx >= len * (cycles - 2))) {
                        const recenteredIdx = midCycle * len + valIdx;
                        isAdjusting = true;
                        scroller.scrollTop += (recenteredIdx - idx) * ITEM_HEIGHT;
                        idx = recenteredIdx;
                        isAdjusting = false;
                    }

                    updateVisuals(idx);

                    clearTimeout(settleTimer);
                    settleTimer = setTimeout(function() {
                        const settledValIdx = values.indexOf(selectEl.value);
                        const finalIdx = midCycle * len + (settledValIdx >= 0 ? settledValIdx : 0);
                        if (Math.abs(scroller.scrollTop - finalIdx * ITEM_HEIGHT) > 1) {
                            isAdjusting = true;
                            scroller.scrollTop = finalIdx * ITEM_HEIGHT;
                            updateVisuals(finalIdx);
                            isAdjusting = false;
                        }
                    }, 120);
                }, { passive: true });

                return { setFromValue: setFromValue };
            }

            const hourWheel = createInfiniteWheel('otc-wheel-hour', hour, hourValues, 7);
            const minuteWheel = createInfiniteWheel('otc-wheel-minute', minute, minuteValues, 1);
            const pickerTitle = document.getElementById('otc-time-picker-title');

            document.querySelectorAll('[data-time-field]').forEach(function(button) {
                button.addEventListener('click', function() {
                    activeButton = button;
                    const value = document.getElementById(button.dataset.timeField).value;
                    hour.value = value ? value.slice(0, 2) : String(new Date().getHours()).padStart(2, '0');
                    minute.value = value ? value.slice(3) : '00';
                    if (pickerTitle) {
                        pickerTitle.textContent = button.dataset.pickerTitle || (button.dataset.timeField === 'end_time' ? 'Pilih jam selesai lembur' : 'Pilih jam mulai lembur');
                    }
                    picker.showModal();
                    if (hourWheel && minuteWheel) {
                        hourWheel.setFromValue(hour.value);
                        minuteWheel.setFromValue(minute.value);
                    } else {
                        hour.focus();
                    }
                });
            });
            document.getElementById('otc-picker-cancel')?.addEventListener('click', function() {
                picker.close();
            });
            picker.addEventListener?.('click', function(e) {
                if (e.target === picker) {
                    picker.close();
                }
            });
            document.getElementById('otc-picker-save').addEventListener('click', function() {
                const value = hour.value + ':' + minute.value;
                document.getElementById(activeButton.dataset.timeField).value = value;
                activeButton.textContent = value;
                updateOvertimeTotal();
                picker.close();
            });

            const breakPicker = document.getElementById('otc-break-picker');
            const breakSelect = document.getElementById('break_duration_minutes');
            const breakButton = document.getElementById('break_duration_minutes_button');
            const breakSave = document.getElementById('otc-break-picker-save');
            const breakValues = ['0', '30', '60', '90', '120', '150', '180', '210', '240', '270', '300'];
            const breakLabels = ['Tanpa istirahat', '30 menit', '1 jam', '1 jam 30 menit', '2 jam', '2 jam 30 menit', '3 jam', '3 jam 30 menit', '4 jam', '4 jam 30 menit', '5 jam'];
            const pendingBreak = { value: breakSelect ? (breakSelect.value || '0') : '0' };
            const breakWheel = createInfiniteWheel('otc-wheel-break', pendingBreak, breakValues, 1, breakLabels);

            function updateOvertimeTotal() {
                const total = document.getElementById('otc-total-value');
                const start = document.getElementById('start_time').value;
                const end = document.getElementById('end_time').value;
                if (!start || !end) {
                    total.textContent = '0 jam';
                    total.classList?.toggle?.('otc-total-value--error', false);
                    return;
                }
                const timePattern = /^(?:[01]\d|2[0-3]):(?:00|30)$/;
                if (!timePattern.test(start) || !timePattern.test(end)) {
                    total.textContent = 'Jam lembur tidak valid.';
                    total.classList?.toggle?.('otc-total-value--error', true);
                    return;
                }
                if (start === end) {
                    total.textContent = 'Jam selesai lembur tidak boleh sama dengan jam mulai.';
                    total.classList?.toggle?.('otc-total-value--error', true);
                    return;
                }
                const startMinutes = Number(start.slice(0, 2)) * 60 + Number(start.slice(3));
                const endMinutes = Number(end.slice(0, 2)) * 60 + Number(end.slice(3));
                const duration = endMinutes - startMinutes + (endMinutes < startMinutes ? 1440 : 0);
                const breakValue = breakSelect ? breakSelect.value : '0';
                if (breakValue !== '' && !breakValues.includes(breakValue)) {
                    total.textContent = 'Durasi istirahat tidak valid.';
                    total.classList?.toggle?.('otc-total-value--error', true);
                    return;
                }
                const breakMinutes = Number(breakValue || '0');
                if (breakMinutes >= duration) {
                    total.textContent = 'Istirahat harus lebih singkat dari durasi lembur.';
                    total.classList?.toggle?.('otc-total-value--error', true);
                    return;
                }
                const workingMinutes = duration - breakMinutes;
                const hours = Math.floor(workingMinutes / 60);
                const minutes = workingMinutes % 60;
                total.classList?.toggle?.('otc-total-value--error', false);
                total.textContent = [hours ? hours + ' jam' : '', minutes ? minutes + ' menit' : ''].filter(Boolean).join(' ');
            }

            updateOvertimeTotal();

            breakButton?.addEventListener('click', function() {
                pendingBreak.value = breakSelect && breakSelect.value ? String(breakSelect.value) : '0';
                breakPicker?.showModal();
                if (breakWheel) {
                    breakWheel.setFromValue(pendingBreak.value);
                }
            });
            breakPicker?.addEventListener?.('click', function(e) {
                if (e.target === breakPicker) {
                    breakPicker.close();
                }
            });
            breakSave?.addEventListener('click', function() {
                if (breakSelect) {
                    breakSelect.value = pendingBreak.value;
                }
                if (breakButton) {
                    const idx = breakValues.indexOf(pendingBreak.value);
                    breakButton.textContent = idx >= 0 ? breakLabels[idx] : 'Tanpa istirahat';
                }
                updateOvertimeTotal();
                breakPicker?.close();
            });

            const dateInput = document.getElementById('overtime_date');
            if (typeof flatpickr === 'function' && dateInput) {
                flatpickr(dateInput, {
                    mode: 'single',
                    dateFormat: 'Y-m-d',
                    allowInput: true,
                    disableMobile: true,
                });
            }

            if (form) {
                form.addEventListener('submit', function(e) {
                    const missing = Array.from(document.querySelectorAll('[data-time-field]')).find(function(button) {
                        return !document.getElementById(button.dataset.timeField).value;
                    });
                    if (missing) {
                        e.preventDefault();
                        missing.focus();
                        alert('Silakan pilih jam mulai dan jam selesai lembur.');
                        return;
                    }
                    if (btnSubmit.disabled) {
                        e.preventDefault();
                        return;
                    }
                    btnSubmit.disabled = true;
                    btnText.innerText = 'Memproses...';
                    if (btnSpinner) btnSpinner.style.display = 'inline-block';
                });
            }
        });
    </script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const input = document.getElementById('photoInput');
            const listContainer = document.getElementById('photoListContainer');
            const errorEl = document.getElementById('photoError');
            if (!input || !listContainer) return;

            const MAX_FILES = 3;
            const MAX_SIZE = parseInt(input.getAttribute('data-max-file-size') || '8388608', 10);
            const dt = new DataTransfer();

            function formatFileSize(bytes) {
                if (bytes === 0) return '0 B';
                const k = 1024;
                const sizes = ['B', 'KB', 'MB', 'GB'];
                const i = Math.floor(Math.log(bytes) / Math.log(k));
                return parseFloat((bytes / Math.pow(k, i)).toFixed(1)) + ' ' + sizes[i];
            }

            function showError(msg) {
                if (!errorEl) return;
                errorEl.textContent = msg || '';
                errorEl.style.display = msg ? 'block' : 'none';
            }

            function renderList() {
                listContainer.innerHTML = '';
                const files = Array.from(dt.files);
                if (!files.length) {
                    listContainer.style.display = 'none';
                    return;
                }
                listContainer.style.display = 'flex';

                files.forEach(function(file, idx) {
                    const item = document.createElement('div');
                    item.className = 'lrc-preview';

                    if (file.type && file.type.startsWith('image/')) {
                        const img = document.createElement('img');
                        img.alt = 'Preview';
                        img.className = 'lrc-preview__thumb';
                        img.src = URL.createObjectURL(file);
                        img.onload = function() { URL.revokeObjectURL(img.src); };
                        item.appendChild(img);
                    }

                    const info = document.createElement('div');
                    info.className = 'lrc-file-info';
                    const nameSpan = document.createElement('span');
                    nameSpan.className = 'lrc-file-info__name';
                    nameSpan.textContent = file.name;
                    const sizeSpan = document.createElement('span');
                    sizeSpan.className = 'lrc-file-info__size';
                    sizeSpan.textContent = 'Ukuran: ' + formatFileSize(file.size);
                    info.appendChild(nameSpan);
                    info.appendChild(sizeSpan);
                    item.appendChild(info);

                    const removeBtn = document.createElement('button');
                    removeBtn.type = 'button';
                    removeBtn.className = 'lrc-preview__remove';
                    removeBtn.setAttribute('aria-label', 'Hapus file');
                    removeBtn.innerHTML = '<svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>';
                    removeBtn.addEventListener('click', function() {
                        const kept = Array.from(dt.files).filter(function(_, i) { return i !== idx; });
                        dt.items.clear();
                        kept.forEach(function(f) { dt.items.add(f); });
                        input.files = dt.files;
                        showError('');
                        renderList();
                    });
                    item.appendChild(removeBtn);

                    listContainer.appendChild(item);
                });
            }

            input.addEventListener('change', function() {
                showError('');
                const incoming = Array.from(this.files);
                for (const file of incoming) {
                    if (dt.files.length >= MAX_FILES) {
                        showError('Maksimal ' + MAX_FILES + ' file bukti pendukung.');
                        break;
                    }
                    if (file.size > MAX_SIZE) {
                        showError('File "' + file.name + '" melebihi 8 MB.');
                        continue;
                    }
                    dt.items.add(file);
                }
                this.files = dt.files;
                renderList();
            });
        });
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
        .section-subtitle {
            margin: 2px 0 0;
            font-size: 0.8125rem;
            color: var(--text-muted);
            font-weight: 500;
            line-height: 1.3;
        }

        .otc-sr-only {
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

        /* Page container */
        .otc-page {
            display: flex;
            flex-direction: column;
            gap: 16px;
            max-width: 760px;
        }

        /* Top bar */
        .otc-top-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
        }
        .otc-back-btn {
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
        .otc-back-btn:hover {
            background: var(--gray-100);
            border-color: rgba(20, 93, 160, 0.35);
        }
        .otc-zone-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 11px;
            border-radius: 9999px;
            background: rgba(10, 61, 98, 0.06);
            color: var(--primary-dark);
            font-size: 0.75rem;
            font-weight: 600;
        }
        .otc-zone-pill svg {
            color: var(--primary);
            flex-shrink: 0;
        }

        /* Alert */
        .otc-alert {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            padding: 12px 14px;
            border-radius: 12px;
            font-size: 0.8125rem;
            font-weight: 500;
            line-height: 1.45;
        }
        .otc-alert svg {
            flex-shrink: 0;
            margin-top: 1px;
        }
        .otc-alert--error {
            background: rgba(239, 68, 68, 0.08);
            border: 1px solid rgba(239, 68, 68, 0.25);
            color: #b91c1c;
        }

        /* Form & Cards */
        .otc-form {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }
        .otc-card {
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 18px 16px;
            display: flex;
            flex-direction: column;
            gap: 16px;
        }
        .otc-card-head {
            display: flex;
            align-items: flex-start;
            gap: 11px;
            padding-bottom: 12px;
            border-bottom: 1px solid var(--border-light);
        }
        .otc-step-num {
            width: 26px;
            height: 26px;
            border-radius: 8px;
            background: rgba(10, 61, 98, 0.08);
            color: var(--primary-dark);
            font-size: 0.8125rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .otc-card-title {
            margin: 0;
            font-size: 0.9375rem;
            font-weight: 700;
            color: var(--text-primary);
            line-height: 1.3;
        }
        .otc-card-sub {
            margin: 2px 0 0;
            font-size: 0.75rem;
            color: var(--text-muted);
            line-height: 1.4;
        }

        /* Fields */
        .otc-field {
            display: flex;
            flex-direction: column;
            gap: 6px;
            min-width: 0;
        }
        .otc-label {
            font-size: 0.8125rem;
            font-weight: 600;
            color: var(--text-secondary);
        }
        .otc-label-opt {
            font-weight: 500;
            color: var(--text-muted);
        }
        .otc-required {
            color: var(--error);
        }

        .otc-input-wrap {
            position: relative;
        }
        .otc-input-icon {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
            pointer-events: none;
        }

        .otc-input,
        .otc-textarea {
            width: 100%;
            border: 1px solid var(--border);
            border-radius: 10px;
            background: var(--white);
            color: var(--text-primary);
            font-family: inherit;
            font-size: 0.875rem;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        .otc-input {
            min-height: 44px;
            padding: 10px 12px;
        }
        .otc-input--icon {
            padding-left: 38px;
        }
        .otc-textarea {
            padding: 11px 12px;
            resize: vertical;
            min-height: 104px;
            line-height: 1.5;
        }
        .otc-input:focus,
        .otc-textarea:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(20, 93, 160, 0.12);
        }
        .otc-input--error {
            border-color: var(--error);
        }
        .otc-error {
            font-size: 0.75rem;
            font-weight: 500;
            color: #b91c1c;
        }

        /* Time Grid & Buttons */
        .otc-time-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
        }
        .otc-time-button {
            text-align: left;
            cursor: pointer;
            font-weight: 600;
            background: var(--white);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .otc-time-button:hover {
            border-color: rgba(20, 93, 160, 0.45);
            background: var(--gray-100);
        }

        /* Total Duration Banner */
        .otc-total {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 13px 16px;
            border-radius: 12px;
            background: rgba(10, 61, 98, 0.05);
            border: 1px solid rgba(20, 93, 160, 0.16);
        }
        .otc-total-label {
            font-size: 0.8125rem;
            font-weight: 600;
            color: var(--text-secondary);
        }
        .otc-total-value {
            font-size: 1.125rem;
            font-weight: 700;
            color: var(--primary-dark);
            text-align: right;
            line-height: 1.3;
        }
        .otc-total-value--error {
            font-size: 0.8125rem;
            font-weight: 600;
            color: #b91c1c;
        }

        /* Upload Area */
        .lrc-upload {
            position: relative;
            border: 1.5px dashed var(--border);
            border-radius: 12px;
            background: var(--gray-100);
            padding: 20px 14px;
            text-align: center;
            transition: border-color 0.15s ease, background 0.15s ease;
            cursor: pointer;
        }
        .lrc-upload:hover {
            border-color: var(--primary);
            background: rgba(20, 93, 160, 0.03);
        }
        .lrc-upload__input {
            position: absolute;
            inset: 0;
            opacity: 0;
            width: 100%;
            height: 100%;
            cursor: pointer;
        }
        .lrc-upload__content {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 5px;
            pointer-events: none;
        }
        .lrc-upload__icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            background: rgba(10, 61, 98, 0.08);
            color: var(--primary);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 2px;
        }
        .lrc-upload__title {
            font-size: 0.8125rem;
            font-weight: 700;
            color: var(--primary-dark);
        }
        .lrc-upload__desc {
            font-size: 0.75rem;
            color: var(--text-muted);
        }

        .otc-file-list {
            display: flex;
            flex-direction: column;
            gap: 8px;
            margin-top: 4px;
        }
        .lrc-preview {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 9px 11px;
            background: var(--gray-100);
            border: 1px solid var(--border);
            border-radius: 10px;
        }
        .lrc-preview__thumb {
            width: 46px;
            height: 46px;
            object-fit: cover;
            border-radius: 8px;
            flex-shrink: 0;
        }
        .lrc-file-info {
            flex: 1;
            min-width: 0;
            display: flex;
            flex-direction: column;
            gap: 2px;
        }
        .lrc-file-info__name {
            font-size: 0.8125rem;
            font-weight: 600;
            color: var(--text-primary);
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .lrc-file-info__size {
            font-size: 0.75rem;
            color: var(--text-muted);
        }
        .lrc-preview__remove {
            width: 30px;
            height: 30px;
            border-radius: 8px;
            border: 1px solid var(--border);
            background: var(--white);
            color: var(--text-muted);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            flex-shrink: 0;
        }
        .lrc-preview__remove:hover {
            border-color: rgba(239, 68, 68, 0.4);
            color: #b91c1c;
            background: rgba(239, 68, 68, 0.06);
        }

        /* Submit Bar */
        .otc-submit-wrap {
            display: flex;
            flex-direction: column-reverse;
            gap: 10px;
            padding-top: 2px;
        }
        .otc-btn-cancel {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 44px;
            padding: 10px 18px;
            border-radius: 12px;
            border: 1px solid var(--border);
            background: var(--white);
            color: var(--text-secondary);
            font-size: 0.875rem;
            font-weight: 600;
            text-decoration: none;
            transition: background 0.15s ease;
        }
        .otc-btn-cancel:hover {
            background: var(--gray-100);
        }
        .otc-btn-submit {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 46px;
            padding: 11px 24px;
            border: 0;
            border-radius: 12px;
            background: linear-gradient(135deg, var(--primary-dark), var(--primary));
            color: #fff;
            font-family: inherit;
            font-size: 0.9375rem;
            font-weight: 700;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(10, 61, 98, 0.22);
            transition: transform 0.15s ease, box-shadow 0.15s ease, opacity 0.15s ease;
        }
        .otc-btn-submit:hover:not(:disabled) {
            transform: translateY(-1px);
            box-shadow: 0 6px 18px rgba(10, 61, 98, 0.3);
        }
        .otc-btn-submit:disabled {
            opacity: 0.7;
            cursor: not-allowed;
        }
        .otc-spinner {
            width: 16px;
            height: 16px;
            border: 2px solid rgba(255, 255, 255, 0.35);
            border-top-color: #fff;
            border-radius: 50%;
            animation: otc-spin 0.7s linear infinite;
        }
        @keyframes otc-spin {
            to { transform: rotate(360deg); }
        }

        /* Wheel Picker Dialog */
        .otc-time-picker {
            width: min(360px, calc(100vw - 32px));
            padding: 20px;
            border: 1px solid var(--border);
            border-radius: 18px;
            background: var(--white);
            box-shadow: 0 20px 50px rgba(10, 61, 98, 0.22);
        }
        .otc-time-picker::backdrop {
            background: rgba(15, 23, 42, 0.45);
            backdrop-filter: blur(2px);
        }
        .otc-time-picker h2 {
            margin: 0 0 14px;
            font-size: 0.9375rem;
            font-weight: 700;
            color: var(--text-primary);
            text-align: center;
        }
        .otc-picker-columns {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
        }
        .otc-wheel-col {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }
        .otc-wheel-label {
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--text-muted);
            text-align: center;
        }
        .otc-wheel-stage {
            position: relative;
            height: 220px;
            overflow: hidden;
            border-radius: 12px;
            background: var(--gray-100);
            border: 1px solid var(--border-light);
        }
        .otc-wheel-highlight {
            position: absolute;
            left: 6px;
            right: 6px;
            top: 50%;
            height: 44px;
            transform: translateY(-50%);
            border-radius: 9px;
            background: rgba(20, 93, 160, 0.1);
            border: 1px solid rgba(20, 93, 160, 0.2);
            pointer-events: none;
        }
        .otc-wheel-scroller {
            position: relative;
            height: 100%;
            overflow-y: auto;
            scroll-snap-type: y mandatory;
            padding: 88px 0;
            scrollbar-width: none;
        }
        .otc-wheel-scroller::-webkit-scrollbar {
            display: none;
        }
        .otc-wheel-item {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            height: 44px;
            border: 0;
            background: transparent;
            font-family: inherit;
            font-size: 0.9375rem;
            font-weight: 500;
            color: var(--text-light);
            cursor: pointer;
            scroll-snap-align: center;
            transition: color 0.12s ease, font-size 0.12s ease;
        }
        .otc-wheel-item.is-near {
            color: var(--text-muted);
        }
        .otc-wheel-item.is-selected {
            color: var(--primary-dark);
            font-size: 1.0625rem;
            font-weight: 700;
        }
        .otc-picker-actions {
            display: flex;
            gap: 8px;
            margin-top: 16px;
        }
        .otc-picker-btn-cancel {
            flex: 1;
            min-height: 42px;
            border: 1px solid var(--border);
            border-radius: 10px;
            background: var(--white);
            color: var(--text-secondary);
            font-family: inherit;
            font-size: 0.875rem;
            font-weight: 600;
            cursor: pointer;
        }
        .otc-picker-btn-save {
            flex: 1.4;
            min-height: 42px;
            border: 0;
            border-radius: 10px;
            background: var(--primary);
            color: #fff;
            font-family: inherit;
            font-size: 0.875rem;
            font-weight: 700;
            cursor: pointer;
        }
        .otc-picker-btn-save:hover {
            background: var(--primary-dark);
        }

        @media (max-width: 359px) {
            .otc-time-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (min-width: 640px) {
            .otc-card {
                padding: 22px 24px;
            }
            .otc-submit-wrap {
                flex-direction: row;
                justify-content: flex-end;
                align-items: center;
            }
            .otc-btn-submit {
                min-width: 190px;
            }
        }
    </style>

    <link rel="stylesheet" href="{{ asset('vendor/flatpickr/4.6.13/flatpickr.min.css') }}">
    <script src="{{ asset('vendor/flatpickr/4.6.13/flatpickr.min.js') }}"></script>
</x-app>
