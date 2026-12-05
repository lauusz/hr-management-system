<?php

use App\Enums\UserRole;
use App\Models\AttendanceEvent;
use App\Models\AttendanceMasterMember;
use App\Models\EmployeeShift;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\InstallsAttendanceEventSchema;
use Tests\Support\InstallsAttendanceMasterMemberSchema;
use Tests\Support\InstallsFlexibleScheduleSchema;

uses(InstallsAttendanceEventSchema::class, InstallsAttendanceMasterMemberSchema::class, InstallsFlexibleScheduleSchema::class);

/*
 * PRD-014 v2.0 — Daftar Master Absensi dipilih HR di /hr/schedules dan menjadi cakupan /hr/attendances.
 */

beforeEach(function () {
    expect(DB::connection()->getDriverName())->toBe('sqlite');
    $this->installAttendanceEventSchema();
    $this->installAttendanceMasterMemberSchema();
    $this->installFlexibleScheduleSchema();
    if (! Schema::hasTable('overtime_approver_assignments')) {
        Schema::create('overtime_approver_assignments', function (Blueprint $table): void {
            $table->foreignId('employee_id')->primary()->constrained('users')->cascadeOnDelete();
            $table->foreignId('supervisor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('manager_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }
    if (! Schema::hasTable('attendance_view_access')) {
        Schema::create('attendance_view_access', function (Blueprint $table): void {
            $table->foreignId('viewer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('users')->cascadeOnDelete();
            $table->primary(['viewer_id', 'employee_id']);
        });
    }

    $this->hr = User::factory()->create(['role' => UserRole::HRD, 'name' => 'HRD Satu']);
    $this->andi = User::factory()->create(['name' => 'Andi Pratama']);
    $this->budi = User::factory()->create(['name' => 'Budi Santoso']);
    $this->citra = User::factory()->create(['name' => 'Citra Lestari']);

    AttendanceEvent::factory()->forUser($this->andi)->create(['event_type' => AttendanceEvent::CLOCK_IN, 'occurred_at' => '2026-12-01 08:15:00']);
    AttendanceEvent::factory()->forUser($this->andi)->clockOut()->create(['occurred_at' => '2026-12-01 17:05:00']);
    AttendanceEvent::factory()->forUser($this->citra)->create(['event_type' => AttendanceEvent::CLOCK_IN, 'occurred_at' => '2026-12-01 07:55:00']);
});

function masterPage(object $test, array $query = ['date_start' => '2026-12-01', 'date_end' => '2026-12-01'], ?User $as = null)
{
    return $test->actingAs($as ?? $test->hr)->get(route('hr.attendances.index', $query));
}

/**
 * Ambil HTML satu baris <tr> yang memuat penanda tertentu; wajib tepat satu.
 */
function masterRow($response, string $marker): string
{
    $html = $response->getContent();
    expect(substr_count($html, $marker))->toBe(1, 'Baris dengan '.$marker.' harus tepat satu');
    $start = strrpos(substr($html, 0, strpos($html, $marker)), '<tr');

    return substr($html, $start, strpos($html, '</tr>', $start) - $start);
}

/**
 * Baris tanpa log untuk pasangan karyawan + tanggal: nama, tanggal sebenarnya, Clock In/Out tepat "-",
 * tanpa teks "Belum ada absensi", dan tidak ada baris sesi untuk pasangan yang sama.
 */
function assertMissingRow($response, User $user, string $date): void
{
    $row = masterRow($response, 'data-attendance-missing-member="'.$user->id.'" data-attendance-missing-date="'.$date.'"');

    expect($row)->toContain($user->name)
        ->and($row)->toContain('<span class="att-date">'.\Carbon\Carbon::parse($date)->format('d/m/y').'</span>')
        ->and($row)->not->toContain('Belum ada absensi')
        ->and($response->getContent())->not->toContain('data-attendance-session="'.$user->id.'|'.$date.'"');
    foreach (['in' => 'Clock In', 'out' => 'Clock Out'] as $side => $label) {
        expect($row)->toContain('data-label="'.$label.'"')
            ->and(preg_match('/data-attendance-missing-time="'.$side.'">(.*?)<\/span>/s', $row, $match))->toBe(1)
            ->and($match[1])->toBe('-');
    }
}

/**
 * Baris sesi untuk pasangan karyawan + tanggal: nama, tanggal, dan jam aktual pada kolom Clock In/Out.
 */
function assertSessionRow($response, User $user, string $date, array $clockIns, array $clockOuts): void
{
    $row = masterRow($response, 'data-attendance-session="'.$user->id.'|'.$date.'"');

    expect($row)->toContain($user->name)
        ->and($row)->toContain('<span class="att-date">'.\Carbon\Carbon::parse($date)->format('d/m/y').'</span>')
        ->and($response->getContent())->not->toContain('data-attendance-missing-member="'.$user->id.'" data-attendance-missing-date="'.$date.'"');
    preg_match('/data-label="Clock In">(.*?)<\/td>/s', $row, $in);
    preg_match('/data-label="Clock Out">(.*?)<\/td>/s', $row, $out);
    foreach ([[$in[1], $clockIns], [$out[1], $clockOuts]] as [$cell, $times]) {
        preg_match_all('/(\d{2}:\d{2})/', $cell, $found);
        expect($found[1])->toBe($times);
    }
}

/**
 * Pasangan "user_id|tanggal" dari baris tanpa log, terurut.
 */
function missingPairs($response): array
{
    return $response->viewData('missing_members')
        ->map(fn ($missing) => $missing->user->id.'|'.$missing->work_date->toDateString())
        ->sort()->values()->all();
}

// Default mode=add (tombol simpan dari daftar jadwal biasa); mode edit dikirim eksplisit.
function saveMasterList(object $test, array $payload, ?User $as = null)
{
    return $test->actingAs($as ?? $test->hr)
        ->from(route('hr.schedules.index'))
        ->post(route('hr.attendance-master.update'), $payload + ['mode' => 'add']);
}

function memberIds(): array
{
    return AttendanceMasterMember::orderBy('user_id')->pluck('user_id')->map(fn ($id) => (int) $id)->all();
}

function sortedIds(User ...$users): array
{
    return collect($users)->pluck('id')->map(fn ($id) => (int) $id)->sort()->values()->all();
}

it('shows logs for selected members, a placeholder for members without logs, and hides non-members', function () {
    $eventsBefore = AttendanceEvent::count();
    saveMasterList($this, ['member_ids' => [$this->andi->id, $this->budi->id]])
        ->assertRedirect(route('hr.schedules.index'))
        ->assertSessionHas('success', '2 karyawan ditambahkan ke Daftar Master Absensi. Total anggota: 2 karyawan.');

    $response = masterPage($this)->assertOk()
        ->assertSee('Andi Pratama')
        ->assertSee('08:15')
        ->assertSee('17:05')
        ->assertSee('Budi Santoso')
        ->assertDontSee('Belum ada absensi')
        ->assertDontSee('data-attendance-missing-member="'.$this->andi->id.'"', false)
        ->assertDontSee('Citra Lestari')
        ->assertDontSee('07:55');
    assertSessionRow($response, $this->andi, '2026-12-01', ['08:15'], ['17:05']);
    assertMissingRow($response, $this->budi, '2026-12-01');

    expect($response->viewData('items')->pluck('user.id')->all())->toBe([$this->andi->id])
        ->and(missingPairs($response))->toBe([$this->budi->id.'|2026-12-01'])
        // Baris tanpa log hanya tampilan: tidak ada record absensi baru.
        ->and(AttendanceEvent::count())->toBe($eventsBefore)
        ->and(AttendanceEvent::where('user_id', $this->budi->id)->exists())->toBeFalse();
});

it('offers no correction actions on the placeholder row', function () {
    $this->addAttendanceMasterMembers($this->budi);

    masterPage($this)->assertOk()
        ->assertSee('data-attendance-missing-member="'.$this->budi->id.'"', false)
        ->assertDontSee('data-attendance-move-url', false)
        ->assertDontSee('data-attendance-snapshot-url', false)
        ->assertDontSee('data-attendance-evidence-in', false);
});

it('narrows the saved list with name search without exposing non-members', function () {
    $this->addAttendanceMasterMembers($this->andi, $this->budi);

    $search = masterPage($this, ['date_start' => '2026-12-01', 'date_end' => '2026-12-01', 'q' => 'budi'])->assertOk()
        ->assertSee('Budi Santoso')
        ->assertDontSee('Andi Pratama');
    assertMissingRow($search, $this->budi, '2026-12-01');

    masterPage($this, ['date_start' => '2026-12-01', 'date_end' => '2026-12-01', 'q' => 'andi pratama'])->assertOk()
        ->assertSee('08:15')
        ->assertDontSee('Budi Santoso');

    masterPage($this, ['date_start' => '2026-12-01', 'date_end' => '2026-12-01', 'q' => 'citra'])->assertOk()
        ->assertDontSee('Citra Lestari')
        ->assertSee('Tidak ada data absensi');
});

it('uses the date filter as the log period and shows members without logs in that period', function () {
    $this->addAttendanceMasterMembers($this->andi, $this->budi);

    $response = masterPage($this, ['date_start' => '2026-12-02', 'date_end' => '2026-12-02'])->assertOk()
        ->assertDontSee('08:15');
    expect($response->viewData('items'))->toHaveCount(0);
    assertMissingRow($response, $this->andi, '2026-12-02');
    assertMissingRow($response, $this->budi, '2026-12-02');

    // Satu sesi Andi pada 1 Desember tidak menghapus baris tanpa log Andi pada tanggal lain.
    $range = masterPage($this, ['date_start' => '2026-11-30', 'date_end' => '2026-12-02'])->assertOk();
    assertSessionRow($range, $this->andi, '2026-12-01', ['08:15'], ['17:05']);
    foreach (['2026-11-30', '2026-12-02'] as $date) {
        assertMissingRow($range, $this->andi, $date);
    }
    foreach (['2026-11-30', '2026-12-01', '2026-12-02'] as $date) {
        assertMissingRow($range, $this->budi, $date);
    }
    expect(missingPairs($range))->toHaveCount(5);
});

it('returns the same scoped results region for AJAX refreshes', function () {
    $this->addAttendanceMasterMembers($this->andi, $this->budi);

    $this->actingAs($this->hr)
        ->get(route('hr.attendances.index', ['date_start' => '2026-12-01', 'date_end' => '2026-12-01', 'q' => 'budi']), ['X-Requested-With' => 'XMLHttpRequest'])
        ->assertOk()
        ->assertSee('data-attendance-results', false)
        ->assertDontSee('Andi Pratama')
        ->assertDontSee('Citra Lestari');

    $ajax = $this->actingAs($this->hr)
        ->get(route('hr.attendances.index', ['date_start' => '2026-12-01', 'date_end' => '2026-12-02', 'q' => 'andi']), ['X-Requested-With' => 'XMLHttpRequest'])
        ->assertOk()
        ->assertDontSee('Budi Santoso');
    assertSessionRow($ajax, $this->andi, '2026-12-01', ['08:15'], ['17:05']);
    assertMissingRow($ajax, $this->andi, '2026-12-02');
    expect(missingPairs($ajax))->toBe([$this->andi->id.'|2026-12-02']);
});

it('keeps overnight sessions on their work date for selected members', function () {
    $this->addAttendanceMasterMembers($this->budi);
    $snapshot = ['shift_start_time' => '22:00:00', 'shift_end_time' => '06:00:00', 'is_overnight' => true, 'work_date' => '2026-12-01'];
    AttendanceEvent::factory()->forUser($this->budi)->create($snapshot + ['event_type' => AttendanceEvent::CLOCK_IN, 'occurred_at' => '2026-12-01 22:03:00']);
    AttendanceEvent::factory()->forUser($this->budi)->clockOut()->create($snapshot + ['occurred_at' => '2026-12-02 06:01:00']);

    $response = masterPage($this)->assertOk()
        ->assertSee('22:00–06:00 (lintas hari)')
        ->assertDontSee('data-attendance-missing-member="'.$this->budi->id.'"', false);
    expect($response->viewData('items'))->toHaveCount(1);
    assertSessionRow($response, $this->budi, '2026-12-01', ['22:03'], ['06:01']);

    // Tanggal berikutnya: sesi lintas hari tetap milik 1 Desember, Budi tampil sebagai baris tanpa log.
    $nextDay = masterPage($this, ['date_start' => '2026-12-02', 'date_end' => '2026-12-02'])->assertOk()
        ->assertDontSee('06:01');
    assertMissingRow($nextDay, $this->budi, '2026-12-02');

    // Rentang 1–2 Desember: Clock Out setelah tengah malam tetap di baris 1 Desember, 2 Desember kosong.
    $both = masterPage($this, ['date_start' => '2026-12-01', 'date_end' => '2026-12-02'])->assertOk();
    assertSessionRow($both, $this->budi, '2026-12-01', ['22:03'], ['06:01']);
    assertMissingRow($both, $this->budi, '2026-12-02');
    expect(missingPairs($both))->toBe([$this->budi->id.'|2026-12-02']);
});

it('shows guidance instead of every employee when the saved list is empty', function () {
    masterPage($this)->assertOk()
        ->assertSee('Daftar Master Absensi belum diatur')
        ->assertSee(route('hr.schedules.index'), false)
        ->assertDontSee('Andi Pratama')
        ->assertDontSee('Citra Lestari')
        ->assertDontSee('Belum ada absensi');
});

it('treats a missing table like an empty list and refuses to save', function () {
    Schema::dropIfExists('attendance_master_members');

    masterPage($this)->assertOk()->assertSee('Daftar Master Absensi belum diatur')->assertDontSee('Andi Pratama');
    $this->actingAs($this->hr)->get(route('hr.schedules.index'))->assertOk()
        ->assertSee('Daftar Master Absensi belum aktif')
        ->assertDontSee('id="attendance-master-form"', false)
        ->assertDontSee('<button type="button" class="btn-master" data-attendance-master-save>', false);
    saveMasterList($this, ['member_ids' => [$this->andi->id]])
        ->assertRedirect(route('hr.schedules.index'))
        ->assertSessionHasErrors('member_ids', null, 'attendanceMaster');
});

it('persists the list for other HR accounts and lets edit mode remove members', function () {
    $otherHr = User::factory()->create(['role' => UserRole::HR_STAFF]);

    // Pilihan dari beberapa hasil pencarian dikirim bersama sebagai satu daftar.
    saveMasterList($this, ['member_ids' => [$this->andi->id, $this->budi->id]])->assertSessionHasNoErrors();
    masterPage($this, as: $otherHr)->assertOk()->assertSee('Andi Pratama')->assertSee('Budi Santoso');

    // Reload dan akun HR lain membaca daftar yang sama.
    masterPage($this)->assertOk()->assertSee('Andi Pratama')->assertSee('Budi Santoso');

    // Mode edit: Andi sengaja dilepas, sehingga dikeluarkan.
    saveMasterList($this, ['mode' => 'edit', 'base_ids' => [$this->andi->id, $this->budi->id], 'member_ids' => [$this->budi->id]], $otherHr)
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success', 'Daftar Master Absensi diperbarui: 0 ditambahkan, 1 dikeluarkan. Total anggota: 1 karyawan.');
    expect(AttendanceMasterMember::pluck('user_id')->all())->toBe([$this->budi->id]);
    masterPage($this)->assertOk()->assertDontSee('Andi Pratama')->assertDontSee('08:15')->assertSee('Budi Santoso');

    // Simpan berulang dengan isi sama tidak menggandakan anggota.
    saveMasterList($this, ['member_ids' => [$this->budi->id, $this->citra->id]])->assertSessionHasNoErrors();
    saveMasterList($this, ['member_ids' => [$this->budi->id, $this->citra->id]])->assertSessionHasNoErrors();
    expect(AttendanceMasterMember::count())->toBe(2)
        ->and(AttendanceMasterMember::orderBy('user_id')->pluck('user_id')->all())->toBe([$this->budi->id, $this->citra->id])
        ->and(AttendanceMasterMember::first()->created_by)->toBe($this->hr->id);
});

it('shows saved members on the schedules page for review and editing', function () {
    $this->addAttendanceMasterMembers($this->budi);

    $this->actingAs($this->hr)->get(route('hr.schedules.index'))->assertOk()
        ->assertSee('Simpan Daftar Master Absensi')
        ->assertSee('Lihat &amp; Edit Daftar Master Absensi (1)', false)
        ->assertSee('const savedMasterIds = ["'.$this->budi->id.'"];', false)
        ->assertSee('id="attendance-master-form"', false)
        ->assertSee('action="'.route('hr.attendance-master.update').'"', false)
        ->assertSee('Master Absensi</span>', false)
        // Retensi pilihan PRD-018 tetap dipakai, dan mode edit daftar tidak meneruskan pilihan ke jadwal massal.
        ->assertSee('const selectedUserIds = new Set(', false)
        ->assertSee('const scheduleTargets = isEditingMaster() ? [] : Array.from(selectedUserIds);', false)
        ->assertSee('openModalButton.disabled = isEditingMaster() || selectedUserIds.size === 0;', false);

    $this->actingAs($this->hr)->get(route('hr.schedules.index', ['master' => 'in']))->assertOk()
        ->assertSee('Budi Santoso')->assertDontSee('Andi Pratama');
    $this->actingAs($this->hr)->get(route('hr.schedules.index', ['master' => 'out']))->assertOk()
        ->assertSee('Andi Pratama')->assertDontSee('Budi Santoso');
});

it('rejects invalid input without changing the saved list', function (array $payload) {
    $this->addAttendanceMasterMembers($this->andi);
    $inactive = User::factory()->create(['status' => 'INACTIVE']);
    $payload = json_decode(str_replace(['"INACTIVE_ID"', '"ANDI_ID"'], [$inactive->id, $this->andi->id], json_encode($payload)), true);

    saveMasterList($this, $payload)
        ->assertRedirect(route('hr.schedules.index'))
        ->assertSessionHasErrorsIn('attendanceMaster');

    expect(AttendanceMasterMember::pluck('user_id')->all())->toBe([$this->andi->id]);
})->with([
    'daftar biasa tanpa pilihan' => [[]],
    'daftar biasa tanpa pilihan walau clear' => [['clear' => '1']],
    'mode edit kosong tanpa konfirmasi' => [['mode' => 'edit', 'base_ids' => ['ANDI_ID']]],
    'mode tidak dikenal' => [['mode' => 'replace', 'member_ids' => ['ANDI_ID']]],
    'mode kosong' => [['mode' => '', 'member_ids' => ['ANDI_ID']]],
    'base_ids bukan angka' => [['mode' => 'edit', 'base_ids' => ['abc'], 'member_ids' => ['ANDI_ID']]],
    'ID tidak ada' => [['member_ids' => [999999]]],
    'ID bukan angka' => [['member_ids' => ['abc']]],
    'user nonaktif' => [['member_ids' => ['INACTIVE_ID']]],
    'ID ganda' => [['member_ids' => ['ANDI_ID', 'ANDI_ID']]],
    'bukan array' => [['member_ids' => 'ANDI_ID']],
]);

it('empties the list only with explicit confirmation', function () {
    $this->addAttendanceMasterMembers($this->andi);

    saveMasterList($this, ['mode' => 'edit', 'base_ids' => [$this->andi->id], 'clear' => '1'])
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success', 'Daftar Master Absensi diperbarui: 0 ditambahkan, 1 dikeluarkan. Total anggota: 0 karyawan.');

    expect(AttendanceMasterMember::count())->toBe(0);
    masterPage($this)->assertSee('Daftar Master Absensi belum diatur');
});

it('denies saving the list to non-HR users and guests', function () {
    $this->addAttendanceMasterMembers($this->andi);
    $employee = User::factory()->create(['role' => UserRole::EMPLOYEE]);
    $supervisor = User::factory()->create(['role' => UserRole::SUPERVISOR]);
    $supervisor->attendanceVisibleEmployees()->sync([$this->budi->id]);

    $this->post(route('hr.attendance-master.update'), ['member_ids' => [$this->budi->id]])->assertRedirect(route('login'));
    saveMasterList($this, ['member_ids' => [$this->budi->id]], $employee)->assertForbidden();
    saveMasterList($this, ['member_ids' => [$this->budi->id]], $supervisor)->assertForbidden();

    expect(AttendanceMasterMember::pluck('user_id')->all())->toBe([$this->andi->id]);
});

it('changes only membership: schedules and team attendance access stay untouched', function () {
    $shift = Shift::factory()->create();
    $schedule = EmployeeShift::factory()->forUser($this->andi)->forShift($shift)->create();
    $supervisor = User::factory()->create(['role' => UserRole::SUPERVISOR]);
    $supervisor->attendanceVisibleEmployees()->sync([$this->citra->id]);

    saveMasterList($this, ['member_ids' => [$this->andi->id, $this->budi->id]])->assertSessionHasNoErrors();

    expect($schedule->fresh()->shift_id)->toBe($shift->id)
        ->and(EmployeeShift::where('user_id', $this->budi->id)->exists())->toBeFalse()
        ->and(DB::table('attendance_view_access')->count())->toBe(1);

    // Absensi Tim tetap memakai akses supervisor, bukan Daftar Master Absensi.
    $this->actingAs($supervisor)->get(route('supervisor.attendances.index', ['date_start' => '2026-12-01', 'date_end' => '2026-12-01']))
        ->assertOk()
        ->assertSee('Citra Lestari')
        ->assertSee('07:55')
        ->assertDontSee('Andi Pratama')
        ->assertDontSee('Belum ada absensi')
        ->assertDontSee('Daftar Master Absensi belum diatur');
});

it('still applies bulk schedules from the schedule selection', function () {
    $shift = Shift::factory()->create(['is_active' => true]);
    $location = \App\Models\AttendanceLocation::factory()->create();
    $this->addAttendanceMasterMembers($this->citra);

    $this->actingAs($this->hr)->from(route('hr.schedules.index'))->post(route('hr.schedules.store'), [
        'user_ids' => [$this->andi->id],
        'shift_id' => $shift->id,
        'location_mode' => 'all',
    ])->assertSessionHasNoErrors()->assertRedirect(route('hr.schedules.index'));

    expect(EmployeeShift::where('user_id', $this->andi->id)->value('shift_id'))->toBe($shift->id)
        ->and(EmployeeShift::where('user_id', $this->citra->id)->exists())->toBeFalse()
        ->and(AttendanceMasterMember::pluck('user_id')->all())->toBe([$this->citra->id]);
});

it('stores exactly the three still-selected employees sent from edit mode', function () {
    $dewi = User::factory()->create(['name' => 'Dewi Anggraini']);
    $this->addAttendanceMasterMembers($this->andi, $this->budi, $this->citra, $dewi);

    // Isi form yang dikirim langsung oleh tombol: pilihan lintas pencarian, Budi sudah dilepas.
    saveMasterList($this, [
        'mode' => 'edit',
        'base_ids' => [$this->andi->id, $this->budi->id, $this->citra->id, $dewi->id],
        'member_ids' => [$this->andi->id, $this->citra->id, $dewi->id],
        'clear' => '0',
    ])->assertSessionHasNoErrors();

    expect(AttendanceMasterMember::orderBy('user_id')->pluck('user_id')->all())
        ->toBe(collect([$this->andi->id, $this->citra->id, $dewi->id])->sort()->values()->all());
});

it('loads only active saved members into edit mode and renders the selected-members controls', function () {
    $dodi = User::factory()->create(['name' => 'Dodi Saputra']);
    $inactive = User::factory()->create(['name' => 'Karyawan Keluar']);
    $this->addAttendanceMasterMembers($this->andi, $this->budi, $this->citra, $dodi, $inactive);
    $inactive->update(['status' => 'INACTIVE']);

    $expected = collect([$this->andi->id, $this->budi->id, $this->citra->id, $dodi->id])->sort()->values()
        ->map(fn ($id) => (string) $id)->all();

    $this->actingAs($this->hr)->get(route('hr.schedules.index', ['q' => 'citra']))->assertOk()
        ->assertSee('Lihat &amp; Edit Daftar Master Absensi (4)', false)
        ->assertSee('const savedMasterIds = '.json_encode($expected).';', false)
        ->assertSee('data-attendance-master-show-selected hidden', false)
        ->assertSee('<tr data-attendance-master-empty hidden>', false)
        ->assertSee('loadScheduleResults({ unfiltered: true });', false);

    // Simpan ulang daftar hasil edit (tanpa anggota nonaktif) lolos validasi.
    $ids = array_map('intval', $expected);
    saveMasterList($this, ['mode' => 'edit', 'base_ids' => $ids, 'member_ids' => $ids])->assertSessionHasNoErrors();
    expect(AttendanceMasterMember::whereIn('user_id', $ids)->count())->toBe(4);
});

it('adds employees incrementally from the regular list and removes only deliberate edits', function () {
    [$dodi, $eka, $fajar, $gita] = array_map(fn ($name) => User::factory()->create(['name' => $name]), ['Dodi Saputra', 'Eka Putri', 'Fajar Nugraha', 'Gita Ayu']);
    $a = $this->andi;
    $b = $this->budi;
    $c = $this->citra;
    $this->addAttendanceMasterMembers($a, $b, $c, $dodi);
    $original = AttendanceMasterMember::where('user_id', $a->id)->first();

    // Daftar biasa: centang E saja lalu simpan.
    saveMasterList($this, ['member_ids' => [$eka->id]])
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success', '1 karyawan ditambahkan ke Daftar Master Absensi. Total anggota: 5 karyawan.');
    expect(memberIds())->toBe(sortedIds($a, $b, $c, $dodi, $eka));

    // F dan G dari dua hasil pencarian berbeda dikirim bersama.
    saveMasterList($this, ['member_ids' => [$fajar->id, $gita->id]])->assertSessionHasNoErrors();
    expect(memberIds())->toBe(sortedIds($a, $b, $c, $dodi, $eka, $fajar, $gita));

    // Simpan ulang E: tidak bertambah dan data anggota lama tidak ditimpa.
    $ekaRow = AttendanceMasterMember::where('user_id', $eka->id)->first();
    $otherHr = User::factory()->create(['role' => UserRole::HR_STAFF]);
    saveMasterList($this, ['member_ids' => [$eka->id, $a->id]], $otherHr)
        ->assertSessionHas('success', 'Karyawan terpilih sudah ada di Daftar Master Absensi. Total anggota: 7 karyawan.');
    expect(AttendanceMasterMember::count())->toBe(7)
        ->and(AttendanceMasterMember::where('user_id', $eka->id)->first()->only(['id', 'created_by', 'created_at']))->toEqual($ekaRow->only(['id', 'created_by', 'created_at']))
        ->and(AttendanceMasterMember::where('user_id', $a->id)->first()->only(['id', 'created_by', 'created_at']))->toEqual($original->only(['id', 'created_by', 'created_at']));

    // Simpan tanpa pilihan dari daftar biasa: ditolak, daftar tetap.
    saveMasterList($this, [])->assertSessionHasErrorsIn('attendanceMaster', ['member_ids']);
    expect(memberIds())->toBe(sortedIds($a, $b, $c, $dodi, $eka, $fajar, $gita));

    // Mode edit: lepas B saja (anggota lain tetap terpilih walau tidak terlihat), hanya B dikeluarkan.
    $base = sortedIds($a, $b, $c, $dodi, $eka, $fajar, $gita);
    saveMasterList($this, ['mode' => 'edit', 'base_ids' => $base, 'member_ids' => array_values(array_diff($base, [$b->id]))])
        ->assertSessionHas('success', 'Daftar Master Absensi diperbarui: 0 ditambahkan, 1 dikeluarkan. Total anggota: 6 karyawan.');
    expect(memberIds())->toBe(sortedIds($a, $c, $dodi, $eka, $fajar, $gita));

    // Angka tombol Lihat & Edit mengikuti jumlah yang tersimpan.
    $this->actingAs($this->hr)->get(route('hr.schedules.index'))->assertOk()
        ->assertSee('Lihat &amp; Edit Daftar Master Absensi (6)', false);
});

it('keeps additions from two HR accounts, including during another account\'s edit', function () {
    $hr2 = User::factory()->create(['role' => UserRole::HR_STAFF]);
    $dodi = User::factory()->create(['name' => 'Dodi Saputra']);
    $this->addAttendanceMasterMembers($this->andi, $this->budi);

    // HR 1 membuka Lihat & Edit (base = Andi, Budi); sementara itu dua akun menambah orang berbeda.
    $base = sortedIds($this->andi, $this->budi);
    saveMasterList($this, ['member_ids' => [$this->citra->id]])->assertSessionHasNoErrors();
    saveMasterList($this, ['member_ids' => [$dodi->id]], $hr2)->assertSessionHasNoErrors();
    expect(memberIds())->toBe(sortedIds($this->andi, $this->budi, $this->citra, $dodi));

    // HR 1 menyimpan edit yang melepas Budi: tambahan akun lain tidak ikut terhapus.
    saveMasterList($this, ['mode' => 'edit', 'base_ids' => $base, 'member_ids' => [$this->andi->id]])->assertSessionHasNoErrors();
    expect(memberIds())->toBe(sortedIds($this->andi, $this->citra, $dodi));
});

it('shows every member on every date of the range, matching sessions by user and work date', function () {
    $this->addAttendanceMasterMembers($this->andi, $this->budi);
    // Andi: dua Clock In dan satu Clock Out pada 4 Desember (satu sesi), tidak ada log 5 Desember.
    AttendanceEvent::factory()->forUser($this->andi)->create(['event_type' => AttendanceEvent::CLOCK_IN, 'occurred_at' => '2026-12-04 08:02:00']);
    AttendanceEvent::factory()->forUser($this->andi)->create(['event_type' => AttendanceEvent::CLOCK_IN, 'occurred_at' => '2026-12-04 13:10:00']);
    AttendanceEvent::factory()->forUser($this->andi)->clockOut()->create(['occurred_at' => '2026-12-04 17:30:00']);
    // Citra di luar daftar tetap tidak tampil walau punya log.
    AttendanceEvent::factory()->forUser($this->citra)->create(['event_type' => AttendanceEvent::CLOCK_IN, 'occurred_at' => '2026-12-05 08:00:00']);

    $response = masterPage($this, ['date_start' => '2026-12-04', 'date_end' => '2026-12-05'])->assertOk()
        ->assertDontSee('Citra Lestari');

    assertSessionRow($response, $this->andi, '2026-12-04', ['08:02', '13:10'], ['17:30']);
    assertMissingRow($response, $this->andi, '2026-12-05');
    assertMissingRow($response, $this->budi, '2026-12-04');
    assertMissingRow($response, $this->budi, '2026-12-05');
    expect($response->viewData('items'))->toHaveCount(1)
        ->and(missingPairs($response))->toBe(collect([
            $this->andi->id.'|2026-12-05', $this->budi->id.'|2026-12-04', $this->budi->id.'|2026-12-05',
        ])->sort()->values()->all());
});

it('shows every member and date pair when the whole range has no logs', function () {
    $this->addAttendanceMasterMembers($this->andi, $this->budi);

    $response = masterPage($this, ['date_start' => '2026-12-10', 'date_end' => '2026-12-12'])->assertOk();

    expect($response->viewData('items'))->toHaveCount(0)
        ->and(missingPairs($response))->toHaveCount(6);
    foreach (['2026-12-10', '2026-12-11', '2026-12-12'] as $date) {
        assertMissingRow($response, $this->andi, $date);
        assertMissingRow($response, $this->budi, $date);
    }
});

it('treats a Clock Out only day as a session without an extra empty row', function () {
    $this->addAttendanceMasterMembers($this->budi);
    AttendanceEvent::factory()->forUser($this->budi)->clockOut()->create(['occurred_at' => '2026-12-03 17:00:00']);

    $response = masterPage($this, ['date_start' => '2026-12-03', 'date_end' => '2026-12-03'])->assertOk();

    assertSessionRow($response, $this->budi, '2026-12-03', [], ['17:00']);
    expect(missingPairs($response))->toBe([]);
});

/**
 * Urutan baris pada HTML: "S|user|tanggal" untuk sesi, "M|user|tanggal" untuk baris tanpa log.
 */
function rowOrder($response): array
{
    preg_match_all('/data-attendance-(session="(\d+)\|([\d-]+)"|missing-member="(\d+)" data-attendance-missing-date="([\d-]+)")/', $response->getContent(), $matches, PREG_SET_ORDER);

    return array_map(fn ($m) => $m[2] !== '' ? 'S|'.$m[2].'|'.$m[3] : 'M|'.$m[4].'|'.$m[5], $matches);
}

it('orders sessions and empty rows together by work date, newest first', function () {
    $this->addAttendanceMasterMembers($this->andi, $this->budi);
    $a = $this->andi->id;
    $b = $this->budi->id;
    // 5 Des: sesi Andi + baris kosong Budi; 4 Des: hanya baris kosong; 3 Des: sesi Budi + baris kosong Andi.
    AttendanceEvent::factory()->forUser($this->andi)->create(['event_type' => AttendanceEvent::CLOCK_IN, 'occurred_at' => '2026-12-05 08:00:00']);
    // Sesi 3 Desember dibuat paling akhir: urutan input terbaru tidak boleh mengalahkan tanggal kerja.
    AttendanceEvent::factory()->forUser($this->budi)->create(['event_type' => AttendanceEvent::CLOCK_IN, 'occurred_at' => '2026-12-03 08:00:00', 'created_at' => '2026-12-06 09:00:00']);

    $response = masterPage($this, ['date_start' => '2026-12-03', 'date_end' => '2026-12-05'])->assertOk();

    expect(rowOrder($response))->toBe([
        "S|$a|2026-12-05", "M|$b|2026-12-05",
        "M|$a|2026-12-04", "M|$b|2026-12-04",
        "S|$b|2026-12-03", "M|$a|2026-12-03",
    ]);
    // Tidak ada baris ganda atau hilang: tepat satu baris per pasangan karyawan + tanggal.
    expect(collect(rowOrder($response))->map(fn ($r) => substr($r, 2))->unique()->count())->toBe(6);
    assertSessionRow($response, $this->andi, '2026-12-05', ['08:00'], []);
    assertMissingRow($response, $this->budi, '2026-12-04');
});

it('orders an overnight session by its work date and keeps sessions of the same date in their existing order', function () {
    $this->addAttendanceMasterMembers($this->andi, $this->budi, $this->citra);
    $a = $this->andi->id;
    $b = $this->budi->id;
    $c = $this->citra->id;
    // Budi: shift malam 4 Des, Clock Out 5 Des 06:10 tetap milik 4 Des.
    $night = ['shift_start_time' => '22:00:00', 'shift_end_time' => '06:00:00', 'is_overnight' => true, 'work_date' => '2026-12-04'];
    AttendanceEvent::factory()->forUser($this->budi)->create($night + ['event_type' => AttendanceEvent::CLOCK_IN, 'occurred_at' => '2026-12-04 22:00:00']);
    AttendanceEvent::factory()->forUser($this->budi)->clockOut()->create($night + ['occurred_at' => '2026-12-05 06:10:00']);
    // 5 Des: Andi 08:00 dan Citra 09:30 -> urutan sesi existing (input terbaru dulu): Citra, Andi.
    AttendanceEvent::factory()->forUser($this->andi)->create(['event_type' => AttendanceEvent::CLOCK_IN, 'occurred_at' => '2026-12-05 08:00:00']);
    AttendanceEvent::factory()->forUser($this->citra)->create(['event_type' => AttendanceEvent::CLOCK_IN, 'occurred_at' => '2026-12-05 09:30:00']);

    $response = masterPage($this, ['date_start' => '2026-12-04', 'date_end' => '2026-12-05'])->assertOk();

    expect(rowOrder($response))->toBe([
        "S|$c|2026-12-05", "S|$a|2026-12-05", "M|$b|2026-12-05",
        "S|$b|2026-12-04", "M|$a|2026-12-04", "M|$c|2026-12-04",
    ]);
    assertSessionRow($response, $this->budi, '2026-12-04', ['22:00'], ['06:10']);
});

it('keeps the date order for AJAX refreshes with name search and a changed range', function () {
    $this->addAttendanceMasterMembers($this->andi, $this->budi);
    $b = $this->budi->id;
    AttendanceEvent::factory()->forUser($this->budi)->create(['event_type' => AttendanceEvent::CLOCK_IN, 'occurred_at' => '2026-12-03 08:00:00']);

    $ajax = $this->actingAs($this->hr)
        ->get(route('hr.attendances.index', ['date_start' => '2026-12-03', 'date_end' => '2026-12-05', 'q' => 'budi']), ['X-Requested-With' => 'XMLHttpRequest'])
        ->assertOk()
        ->assertDontSee('Andi Pratama');
    expect(rowOrder($ajax))->toBe(["M|$b|2026-12-05", "M|$b|2026-12-04", "S|$b|2026-12-03"]);

    $changed = $this->actingAs($this->hr)
        ->get(route('hr.attendances.index', ['date_start' => '2026-12-02', 'date_end' => '2026-12-03', 'q' => 'budi']), ['X-Requested-With' => 'XMLHttpRequest'])
        ->assertOk();
    expect(rowOrder($changed))->toBe(["S|$b|2026-12-03", "M|$b|2026-12-02"]);
});

/*
 * PRD-014 v2.5 — Absensi Tim: cakupan dari attendance_view_access, setiap karyawan pada setiap tanggal, urut work_date.
 */
function teamPage(object $test, User $viewer, array $query, bool $ajax = false)
{
    return $test->actingAs($viewer)->get(route('supervisor.attendances.index', $query), $ajax ? ['X-Requested-With' => 'XMLHttpRequest'] : []);
}

function teamViewer(User ...$employees): User
{
    $viewer = User::factory()->create(['role' => UserRole::SUPERVISOR, 'name' => 'Supervisor Tim']);
    $viewer->attendanceVisibleEmployees()->sync(collect($employees)->pluck('id')->all());

    return $viewer;
}

it('shows every permitted employee on every date for team attendance, ordered by work date (acceptance example)', function (string $masterList) {
    // Daftar Master Absensi HR tidak menentukan cakupan Supervisor: kosong atau berisi anggota lain.
    if ($masterList === 'different') {
        $this->addAttendanceMasterMembers($this->citra);
    }
    $viewer = teamViewer($this->andi, $this->budi);
    $a = $this->andi->id;
    $b = $this->budi->id;
    AttendanceEvent::factory()->forUser($this->andi)->create(['event_type' => AttendanceEvent::CLOCK_IN, 'occurred_at' => '2026-12-04 08:00:00']);
    AttendanceEvent::factory()->forUser($this->andi)->clockOut()->create(['occurred_at' => '2026-12-04 17:00:00']);
    AttendanceEvent::factory()->forUser($this->citra)->create(['event_type' => AttendanceEvent::CLOCK_IN, 'occurred_at' => '2026-12-04 07:30:00']);

    $response = teamPage($this, $viewer, ['date_start' => '2026-12-04', 'date_end' => '2026-12-05'])
        ->assertOk()
        ->assertDontSee('Citra Lestari')
        ->assertDontSee('07:30')
        ->assertDontSee('Daftar Master Absensi belum diatur');

    expect(rowOrder($response))->toBe(["M|$a|2026-12-05", "M|$b|2026-12-05", "S|$a|2026-12-04", "M|$b|2026-12-04"]);
    assertMissingRow($response, $this->andi, '2026-12-05');
    assertMissingRow($response, $this->budi, '2026-12-05');
    assertMissingRow($response, $this->budi, '2026-12-04');
    assertSessionRow($response, $this->andi, '2026-12-04', ['08:00'], ['17:00']);

    // Mencari Citra langsung tidak membuka nama maupun lognya.
    $search = teamPage($this, $viewer, ['date_start' => '2026-12-04', 'date_end' => '2026-12-05', 'q' => 'citra'])
        ->assertOk()
        ->assertDontSee('Citra Lestari');
    expect(rowOrder($search))->toBe([]);
})->with(['empty master list' => 'empty', 'different master list' => 'different']);

it('renders the five read-only columns on team rows without logs', function () {
    $viewer = teamViewer($this->budi);
    $response = teamPage($this, $viewer, ['date_start' => '2026-12-01', 'date_end' => '2026-12-01'])->assertOk();

    $row = masterRow($response, 'data-attendance-missing-member="'.$this->budi->id.'" data-attendance-missing-date="2026-12-01"');
    expect(substr_count($row, '<td'))->toBe(5)
        ->and($row)->not->toContain('attendance-action-cell')
        ->and($row)->not->toContain('data-attendance-card')
        ->and($row)->toContain('data-label="Bukti"');
    $response->assertDontSee('<th class="attendance-action-cell">', false)
        ->assertDontSee('data-attendance-move', false)
        ->assertDontSee('data-attendance-snapshot', false);
});

it('handles a one-day range and partial logs for team attendance', function () {
    $viewer = teamViewer($this->andi, $this->budi);

    $day = teamPage($this, $viewer, ['date_start' => '2026-12-01', 'date_end' => '2026-12-01'])->assertOk();
    expect(rowOrder($day))->toBe(['S|'.$this->andi->id.'|2026-12-01', 'M|'.$this->budi->id.'|2026-12-01']);
    assertSessionRow($day, $this->andi, '2026-12-01', ['08:15'], ['17:05']);
    assertMissingRow($day, $this->budi, '2026-12-01');

    $range = teamPage($this, $viewer, ['date_start' => '2026-11-30', 'date_end' => '2026-12-02'])->assertOk();
    expect(missingPairs($range))->toHaveCount(5)
        ->and(rowOrder($range))->toHaveCount(6);
    assertMissingRow($range, $this->andi, '2026-11-30');
    assertMissingRow($range, $this->andi, '2026-12-02');
    assertSessionRow($range, $this->andi, '2026-12-01', ['08:15'], ['17:05']);
});

it('shows every permitted employee and date pair when the team range has no logs', function () {
    $viewer = teamViewer($this->andi, $this->budi);
    $response = teamPage($this, $viewer, ['date_start' => '2026-11-20', 'date_end' => '2026-11-22'])->assertOk();

    expect(missingPairs($response))->toHaveCount(6)
        ->and($response->viewData('items'))->toHaveCount(0);
    foreach (['2026-11-20', '2026-11-21', '2026-11-22'] as $date) {
        assertMissingRow($response, $this->andi, $date);
        assertMissingRow($response, $this->budi, $date);
    }
});

it('keeps the team scope and date order for AJAX search and range changes', function () {
    $viewer = teamViewer($this->andi, $this->budi);
    $b = $this->budi->id;
    AttendanceEvent::factory()->forUser($this->budi)->create(['event_type' => AttendanceEvent::CLOCK_IN, 'occurred_at' => '2026-12-03 08:00:00']);

    $ajax = teamPage($this, $viewer, ['date_start' => '2026-12-03', 'date_end' => '2026-12-05', 'q' => 'budi'], true)
        ->assertOk()
        ->assertDontSee('Andi Pratama');
    expect(rowOrder($ajax))->toBe(["M|$b|2026-12-05", "M|$b|2026-12-04", "S|$b|2026-12-03"]);
    assertSessionRow($ajax, $this->budi, '2026-12-03', ['08:00'], []);

    $changed = teamPage($this, $viewer, ['date_start' => '2026-12-02', 'date_end' => '2026-12-03', 'q' => 'budi'], true)->assertOk();
    expect(rowOrder($changed))->toBe(["S|$b|2026-12-03", "M|$b|2026-12-02"]);

    teamPage($this, $viewer, ['date_start' => '2026-12-01', 'date_end' => '2026-12-01', 'q' => 'citra'], true)
        ->assertOk()
        ->assertDontSee('Citra Lestari')
        ->assertDontSee('07:55');
});

it('keeps a team overnight session on its work date without an extra empty row', function () {
    $viewer = teamViewer($this->budi);
    $night = ['shift_start_time' => '22:00:00', 'shift_end_time' => '06:00:00', 'is_overnight' => true, 'work_date' => '2026-12-04'];
    AttendanceEvent::factory()->forUser($this->budi)->create($night + ['event_type' => AttendanceEvent::CLOCK_IN, 'occurred_at' => '2026-12-04 22:00:00']);
    AttendanceEvent::factory()->forUser($this->budi)->clockOut()->create($night + ['occurred_at' => '2026-12-05 06:10:00']);

    $response = teamPage($this, $viewer, ['date_start' => '2026-12-04', 'date_end' => '2026-12-05'])->assertOk();

    expect(rowOrder($response))->toBe(['M|'.$this->budi->id.'|2026-12-05', 'S|'.$this->budi->id.'|2026-12-04']);
    assertSessionRow($response, $this->budi, '2026-12-04', ['22:00'], ['06:10']);
    assertMissingRow($response, $this->budi, '2026-12-05');

    // Rentang hanya 5 Desember: Clock Out setelah tengah malam tidak tampil sebagai kehadiran 5 Desember.
    $next = teamPage($this, $viewer, ['date_start' => '2026-12-05', 'date_end' => '2026-12-05'])->assertOk();
    expect(rowOrder($next))->toBe(['M|'.$this->budi->id.'|2026-12-05'])
        ->and($next->getContent())->not->toContain('06:10');
});

it('keeps team scopes separate per viewer and excludes inactive employees', function () {
    $first = teamViewer($this->andi);
    $second = teamViewer($this->budi, $this->citra);
    $inactive = User::factory()->create(['name' => 'Dodi Nonaktif', 'status' => 'INACTIVE']);
    $second->attendanceVisibleEmployees()->attach($inactive->id);
    $query = ['date_start' => '2026-12-01', 'date_end' => '2026-12-01'];

    $one = teamPage($this, $first, $query)->assertOk()->assertDontSee('Budi Santoso')->assertDontSee('Citra Lestari');
    expect(rowOrder($one))->toBe(['S|'.$this->andi->id.'|2026-12-01']);

    $two = teamPage($this, $second, $query)->assertOk()->assertDontSee('Andi Pratama')->assertDontSee('Dodi Nonaktif');
    expect(rowOrder($two))->toBe(['S|'.$this->citra->id.'|2026-12-01', 'M|'.$this->budi->id.'|2026-12-01']);
    assertSessionRow($two, $this->citra, '2026-12-01', ['07:55'], []);

    // Tanpa akses sama sekali tetap ditolak di route.
    $none = User::factory()->create(['role' => UserRole::SUPERVISOR]);
    teamPage($this, $none, $query)->assertForbidden();
});

it('keeps the HR master attendance scope and order after the team change', function () {
    $this->addAttendanceMasterMembers($this->budi);
    teamViewer($this->andi, $this->citra);

    $response = masterPage($this, ['date_start' => '2026-12-01', 'date_end' => '2026-12-02'])
        ->assertOk()
        ->assertDontSee('Andi Pratama')
        ->assertDontSee('Citra Lestari')
        ->assertSee('<th class="attendance-action-cell">', false);
    expect(rowOrder($response))->toBe(['M|'.$this->budi->id.'|2026-12-02', 'M|'.$this->budi->id.'|2026-12-01']);
    expect(substr_count(masterRow($response, 'data-attendance-missing-member="'.$this->budi->id.'" data-attendance-missing-date="2026-12-01"'), '<td'))->toBe(6);
});

it('renders the schedule filter reset, badge, and load error hooks used by the AJAX filter (PRD-018)', function () {
    $plain = $this->actingAs($this->hr)->get(route('hr.schedules.index'))->assertOk()->getContent();
    expect($plain)->toMatch('/data-schedule-filter-reset\s+hidden/')
        ->toMatch('/data-schedule-filter-badge\s+hidden\s*>0</')
        ->toMatch('/data-schedule-load-error\s+hidden/')
        // Terapkan Filter tidak lagi dibatasi mode edit: handler submit selalu memakai AJAX.
        ->not->toContain('if (!isEditingMaster()) return;');

    $filtered = $this->actingAs($this->hr)->get(route('hr.schedules.index', ['master' => 'out', 'q' => 'a']))->assertOk()->getContent();
    expect($filtered)->not->toMatch('/data-schedule-filter-reset\s+hidden/')
        ->toMatch('/data-schedule-filter-badge\s*>1</');
});
