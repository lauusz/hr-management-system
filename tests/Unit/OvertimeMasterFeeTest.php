<?php

use App\Http\Controllers\Concerns\BuildsOvertimeMasterRecap;

function overtimeFees(int $weekdayMinutes, int $sundayMinutes): array
{
    $probe = new class
    {
        use BuildsOvertimeMasterRecap;

        public function fees(int $w, int $s): array
        {
            return self::overtimeFees($w, $s);
        }
    };

    return $probe->fees($weekdayMinutes, $sundayMinutes);
}

it('menghitung fee Senin–Sabtu Rp8.000/jam dan Minggu Rp15.000/jam', function () {
    expect(overtimeFees(150, 60))->toBe(['weekdays_fee' => 20000, 'sunday_fee' => 15000, 'total_fee' => 35000]);
});

it('membulatkan per kelompok hari setelah menit dijumlahkan, lalu menjumlahkan keduanya', function () {
    // 1 mnt × 8000/60 = 133,33 → 133 ; 1 mnt × 15000/60 = 250 ; 7 mnt × 8000/60 = 933,33 → 933
    expect(overtimeFees(1, 1))->toBe(['weekdays_fee' => 133, 'sunday_fee' => 250, 'total_fee' => 383]);
    expect(overtimeFees(7, 0)['weekdays_fee'])->toBe(933);
    expect(overtimeFees(0, 0))->toBe(['weekdays_fee' => 0, 'sunday_fee' => 0, 'total_fee' => 0]);
});
