{{--
    Filter Riwayat Absensi (pola UI konsisten dengan /overtime-requests).
    Periode Cut-off: Bulan + Tahun = bulan akhir periode 26–25. Rentang Tanggal: Tanggal Awal/Akhir inklusif.
--}}
@php $isManual = $filter['mode'] === 'manual'; @endphp

<form method="GET" action="{{ route('attendance.history') }}" class="ah-filter-card" id="attendanceHistoryFilterForm">
    <input type="hidden" name="date_mode" id="ah_date_mode" value="{{ $isManual ? 'manual' : 'period' }}">

    <div class="ah-mode-switch" role="group" aria-label="Mode filter tanggal">
        <button type="button"
            class="ah-mode-btn {{ ! $isManual ? 'is-active' : '' }}"
            data-ah-switch="period"
            aria-pressed="{{ ! $isManual ? 'true' : 'false' }}">
            Periode (26–25)
        </button>
        <button type="button"
            class="ah-mode-btn {{ $isManual ? 'is-active' : '' }}"
            data-ah-switch="manual"
            aria-pressed="{{ $isManual ? 'true' : 'false' }}">
            Rentang Tanggal
        </button>
    </div>

    <div class="ah-filter-fields" data-ah-mode="period" @if($isManual) hidden @endif>
        <div class="ah-field">
            <label for="ah_period_month">Bulan</label>
            <select name="period_month" id="ah_period_month" class="ah-input" @disabled($isManual)>
                @foreach($monthOptions as $value => $label)
                    <option value="{{ $value }}" @selected($value === (int) $filter['month'])>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="ah-field">
            <label for="ah_period_year">Tahun</label>
            <select name="period_year" id="ah_period_year" class="ah-input" @disabled($isManual)>
                @foreach($yearOptions as $year)
                    <option value="{{ $year }}" @selected($year === (int) $filter['year'])>{{ $year }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="ah-filter-fields" data-ah-mode="manual" @unless($isManual) hidden @endunless>
        <div class="ah-field">
            <label for="ah_start_date">Dari Tanggal</label>
            <input type="date" name="start_date" id="ah_start_date" value="{{ $startDate }}" class="ah-input" @disabled(! $isManual)>
        </div>
        <div class="ah-field">
            <label for="ah_end_date">Sampai Tanggal</label>
            <input type="date" name="end_date" id="ah_end_date" value="{{ $endDate }}" class="ah-input" @disabled(! $isManual)>
        </div>
    </div>

    <button type="submit" class="ah-btn-filter">Terapkan</button>
</form>

@if($filter['error'] !== null)
    <div class="ah-alert ah-alert--error" role="alert">
        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        <span>{{ $filter['error'] }}</span>
    </div>
@endif
