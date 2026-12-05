<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Daftar karyawan Master Absensi HR (PRD-014 v2.0): satu baris per user terpilih,
 * dipakai bersama oleh seluruh akun HR. Tidak terkait otorisasi Absensi Tim (attendance_view_access).
 */
class AttendanceMasterMember extends Model
{
    protected $fillable = ['user_id', 'created_by'];

    /**
     * Tabel dikirim lewat SQL manual; sebelum diterapkan fitur bersikap seperti daftar kosong.
     */
    public static function tableReady(): bool
    {
        return Schema::hasTable('attendance_master_members');
    }

    /**
     * @return array<int, int>
     */
    public static function userIds(): array
    {
        if (! self::tableReady()) {
            return [];
        }

        return self::query()->orderBy('user_id')->pluck('user_id')->map(fn ($id) => (int) $id)->all();
    }

    /**
     * Tambah anggota tanpa menyentuh anggota lain (simpan dari daftar jadwal biasa).
     * insertOrIgnore memakai constraint unik user_id: anggota lama tidak digandakan maupun ditimpa,
     * dan penambahan bersamaan dari akun HR lain tetap tersimpan.
     *
     * @param  array<int, int>  $userIds
     * @return int jumlah anggota yang benar-benar baru
     */
    public static function addMany(array $userIds, ?int $savedBy): int
    {
        $userIds = array_values(array_unique(array_map('intval', $userIds)));
        $now = now();
        $added = 0;

        foreach (array_chunk($userIds, 500) as $chunk) {
            $added += self::query()->insertOrIgnore(array_map(fn (int $id) => [
                'user_id' => $id,
                'created_by' => $savedBy,
                'created_at' => $now,
                'updated_at' => $now,
            ], $chunk));
        }

        return $added;
    }

    /**
     * Terapkan hasil mode "Lihat & Edit" sebagai selisih terhadap daftar yang dimuat saat edit dimulai:
     * hanya anggota awal yang dilepas centangnya yang dikeluarkan, pilihan baru ditambahkan.
     * Anggota yang ditambahkan akun HR lain setelah edit dimulai tidak ikut terhapus.
     *
     * @param  array<int, int>  $baseIds  anggota saat mode edit dibuka
     * @param  array<int, int>  $selectedIds  pilihan aktif saat disimpan
     * @return array{added: int, removed: int}
     */
    public static function applyEdit(array $baseIds, array $selectedIds, ?int $savedBy): array
    {
        $selectedIds = array_values(array_unique(array_map('intval', $selectedIds)));
        $removeIds = array_values(array_diff(array_unique(array_map('intval', $baseIds)), $selectedIds));

        return DB::transaction(function () use ($removeIds, $selectedIds, $savedBy): array {
            $removed = $removeIds === [] ? 0 : self::query()->whereIn('user_id', $removeIds)->delete();

            return ['added' => self::addMany($selectedIds, $savedBy), 'removed' => $removed];
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
