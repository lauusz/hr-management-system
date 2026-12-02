<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class AttendanceLocation extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'address',
        'latitude',
        'longitude',
        'radius_meters',
        'is_active',
    ];

    protected $casts = [
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
        'is_active' => 'boolean',
    ];

    private static ?bool $workLocationReady = null;

    /**
     * Pilihan Lokasi Kerja (penempatan jadwal) aktif hanya setelah ketiga FK work_location_id menunjuk ke
     * attendance_locations (database/deployment/2026_11_27_lokasi_kerja_pakai_lokasi_absensi.sql). Sebelum itu,
     * ID lama dari master `locations` tidak boleh ditafsirkan sebagai lokasi absensi.
     */
    public static function workLocationReady(): bool
    {
        return self::$workLocationReady ??= Schema::hasColumns('employee_work_schedules', ['work_location_id', 'work_location_name_snapshot'])
            && Schema::hasColumns('attendance_events', ['work_location_id', 'work_location_name_snapshot'])
            && collect(['employee_work_schedule_groups', 'employee_work_schedules', 'attendance_events'])->every(
                fn (string $table) => collect(Schema::getForeignKeys($table))->contains(
                    fn (array $fk) => $fk['columns'] === ['work_location_id'] && $fk['foreign_table'] === 'attendance_locations'
                )
            );
    }

    public function schedules(){
        return $this->hasMany(EmployeeShift::class, 'location_id');
    }

    public function attendances(){
        return $this->hasMany(Attendance::class, 'location_id');
    }
}
