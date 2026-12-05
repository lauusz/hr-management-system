<?php

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use App\Models\AttendanceMasterMember;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Simpan Daftar Master Absensi dari /hr/schedules (PRD-014 v2.2).
 * mode=add  : dari daftar jadwal biasa, menambahkan karyawan terpilih ke daftar tersimpan.
 * mode=edit : dari "Lihat & Edit", menerapkan pelepasan/penambahan terhadap daftar saat edit dibuka.
 * Hanya mengubah keanggotaan Master Absensi; jadwal karyawan tidak disentuh.
 */
class AttendanceMasterMemberController extends Controller
{
    private const BAG = 'attendanceMaster';

    public function update(Request $request)
    {
        abort_unless($request->user()->isHR(), 403);

        if (! AttendanceMasterMember::tableReady()) {
            throw ValidationException::withMessages([
                'member_ids' => 'Daftar Master Absensi belum dapat disimpan karena tabel database belum tersedia. Hubungi admin sistem.',
            ])->errorBag(self::BAG);
        }

        $activeUser = Rule::exists('users', 'id')->where('status', User::STATUS_ACTIVE);
        $validated = $request->validateWithBag(self::BAG, [
            'mode' => ['required', Rule::in(['add', 'edit'])],
            'member_ids' => ['nullable', 'array'],
            'member_ids.*' => ['required', 'integer', 'distinct', $activeUser],
            'base_ids' => ['nullable', 'array'],
            'base_ids.*' => ['required', 'integer', 'distinct'],
            'clear' => ['nullable', 'boolean'],
        ], [
            'mode.required' => 'Jenis penyimpanan Daftar Master Absensi tidak dikenali. Muat ulang halaman, lalu coba lagi.',
            'mode.in' => 'Jenis penyimpanan Daftar Master Absensi tidak dikenali. Muat ulang halaman, lalu coba lagi.',
            'member_ids.array' => 'Format daftar karyawan tidak valid.',
            'member_ids.*.integer' => 'ID karyawan tidak valid.',
            'member_ids.*.distinct' => 'Karyawan yang sama dikirim lebih dari sekali.',
            'member_ids.*.exists' => 'Sebagian karyawan tidak ditemukan atau sudah tidak aktif. Muat ulang halaman, lalu pilih kembali.',
            'base_ids.array' => 'Data awal Daftar Master Absensi tidak valid. Muat ulang halaman, lalu coba lagi.',
            'base_ids.*.integer' => 'Data awal Daftar Master Absensi tidak valid. Muat ulang halaman, lalu coba lagi.',
            'base_ids.*.distinct' => 'Data awal Daftar Master Absensi tidak valid. Muat ulang halaman, lalu coba lagi.',
        ]);

        $ids = array_map('intval', $validated['member_ids'] ?? []);
        $savedBy = $request->user()->id;

        if ($validated['mode'] === 'add') {
            // Daftar biasa tidak pernah mengosongkan atau mengeluarkan anggota.
            if ($ids === []) {
                throw ValidationException::withMessages([
                    'member_ids' => 'Pilih minimal satu karyawan untuk ditambahkan ke Daftar Master Absensi.',
                ])->errorBag(self::BAG);
            }

            $added = AttendanceMasterMember::addMany($ids, $savedBy);
            $message = $added > 0
                ? $added.' karyawan ditambahkan ke Daftar Master Absensi.'
                : 'Karyawan terpilih sudah ada di Daftar Master Absensi.';
        } else {
            // Mode edit: pengosongan wajib eksplisit agar daftar tidak terhapus tanpa sengaja.
            if ($ids === [] && ! $request->boolean('clear')) {
                throw ValidationException::withMessages([
                    'member_ids' => 'Pilih minimal satu karyawan, atau konfirmasi untuk mengosongkan Daftar Master Absensi.',
                ])->errorBag(self::BAG);
            }

            $result = AttendanceMasterMember::applyEdit($validated['base_ids'] ?? [], $ids, $savedBy);
            $message = 'Daftar Master Absensi diperbarui: '.$result['added'].' ditambahkan, '.$result['removed'].' dikeluarkan.';
        }

        $total = AttendanceMasterMember::query()
            ->whereIn('user_id', User::active()->select('id'))
            ->count();

        return redirect()->route('hr.schedules.index')
            ->with('success', $message.' Total anggota: '.$total.' karyawan.');
    }
}
