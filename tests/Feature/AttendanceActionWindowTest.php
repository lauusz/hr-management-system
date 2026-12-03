<?php

use App\Models\AttendanceEvent;
use App\Models\AttendanceLocation;
use App\Models\EmployeeShift;
use App\Models\Shift;
use App\Models\ShiftDay;
use App\Models\User;
use App\Services\Attendance\AttendanceActionStateService;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\InstallsAttendanceEventSchema;
use Tests\Support\InstallsFlexibleScheduleSchema;

use function Pest\Laravel\actingAs;

pest()->extend(Tests\TestCase::class)->in('Feature');

uses(InstallsAttendanceEventSchema::class);
uses(InstallsFlexibleScheduleSchema::class);

beforeEach(function () {
    $this->installAttendanceEventSchema();
    $this->installFlexibleScheduleSchema();
    Storage::fake('public');

    $this->user = User::factory()->create();
    $location = AttendanceLocation::factory()->create(['latitude' => -6.2, 'longitude' => 106.816666, 'radius_meters' => 100]);
    $shift = Shift::factory()->create(['is_active' => true]);
    foreach ([1, 2, 3, 4, 5] as $day) {
        ShiftDay::factory()->create(['shift_id' => $shift->id, 'day_of_week' => $day, 'start_time' => '08:30:00', 'end_time' => '17:30:00', 'is_holiday' => false]);
    }
    EmployeeShift::factory()->create(['user_id' => $this->user->id, 'shift_id' => $shift->id, 'location_id' => $location->id]);

    // Clock In Senin yang belum ditutup; shift yang diuji Selasa 2031-04-22 pukul 08.30 WIB.
    AttendanceEvent::factory()->forUser($this->user)->create([
        'occurred_at' => Carbon::parse('2031-04-21 08:25:00', 'Asia/Jakarta'),
        'work_date' => '2031-04-21',
        'shift_start_time' => '08:30:00',
        'shift_end_time' => '17:30:00',
        'is_overnight' => false,
    ]);
    actingAs($this->user, 'web');
});

afterEach(fn () => Carbon::setTestNow());

function actionAt(string $time): array
{
    return app(AttendanceActionStateService::class)->resolve(test()->user->id, Carbon::parse("2031-04-22 $time", 'Asia/Jakarta'));
}

it('switches Clock In → Clock Out exactly at H+2, ignoring the old open Clock In', function (string $time, ?string $action) {
    expect(actionAt($time)['action'])->toBe($action);
})->with([
    ['06:29:59', 'clock_out'],
    ['06:30:00', 'clock_in'],
    ['08:30:00', 'clock_in'],
    ['10:29:59', 'clock_in'],
    ['10:30:00', 'clock_out'],
]);

it('rejects a stale Clock Out form from the old shift once the new window opens', function () {
    Carbon::setTestNow(Carbon::parse('2031-04-21 18:00:00', 'Asia/Jakarta'));
    $staleKey = app(AttendanceActionStateService::class)->windowKey($this->user->id);

    Carbon::setTestNow(Carbon::parse('2031-04-22 08:30:00', 'Asia/Jakarta'));

    $this->postJson(route('attendance.clockOut'), [
        'photo' => UploadedFile::fake()->image('o.jpg', 800, 600), 'lat' => -6.2, 'lng' => 106.816666, 'accuracy' => 10,
        'window_key' => $staleKey,
    ])->assertStatus(409)->assertJsonPath('message', 'Jadwal presensi berubah. Muat ulang halaman dan coba lagi.');

    expect(AttendanceEvent::where('user_id', $this->user->id)->where('event_type', AttendanceEvent::CLOCK_OUT)->count())->toBe(0);
});

it('rejects Clock In submitted after the button switched to Clock Out', function () {
    Carbon::setTestNow(Carbon::parse('2031-04-22 10:29:00', 'Asia/Jakarta'));
    $key = app(AttendanceActionStateService::class)->windowKey($this->user->id);

    Carbon::setTestNow(Carbon::parse('2031-04-22 10:30:00', 'Asia/Jakarta'));

    $this->postJson(route('attendance.clockIn'), [
        'photo' => UploadedFile::fake()->image('i.jpg', 800, 600), 'lat' => -6.2, 'lng' => 106.816666, 'accuracy' => 10,
        'window_key' => $key,
    ])->assertStatus(409);
});

it('stores a Clock In inside the previous-day window under the new shift work_date, and accepts a repeat in the same window', function () {
    ShiftDay::query()->update(['start_time' => '00:30:00', 'end_time' => '08:30:00']);
    $payload = fn () => ['photo' => UploadedFile::fake()->image('i.jpg', 800, 600), 'lat' => -6.2, 'lng' => 106.816666, 'accuracy' => 10];

    Carbon::setTestNow(Carbon::parse('2031-04-21 23:00:00', 'Asia/Jakarta'));
    $this->postJson(route('attendance.clockIn'), $payload())->assertOk();

    $event = AttendanceEvent::where('user_id', $this->user->id)->where('shift_start_time', '00:30:00')->sole();
    expect($event->work_date->toDateString())->toBe('2031-04-22');

    Carbon::setTestNow(Carbon::parse('2031-04-21 23:30:00', 'Asia/Jakarta'));
    $this->postJson(route('attendance.clockIn'), $payload())->assertOk();
    expect(AttendanceEvent::where('user_id', $this->user->id)->where('shift_start_time', '00:30:00')->whereDate('work_date', '2031-04-22')->count())->toBe(2);
});
