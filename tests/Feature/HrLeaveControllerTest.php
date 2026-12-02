<?php

use App\Enums\LeaveType;
use App\Enums\UserRole;
use App\Models\EmployeeProfile;
use App\Models\LeaveBalanceTransaction;
use App\Models\LeaveRequest;
use App\Models\LeaveRequestDay;
use App\Models\Pt;
use App\Models\User;
use App\Services\LeaveBalanceService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

use function Pest\Laravel\actingAs;

// âš ï¸ PERINGATAN: JANGAN gunakan LazilyRefreshDatabase / RefreshDatabase
// karena akan men-trigger migrate:fresh yang menghapus SEMUA data.

pest()->extend(Tests\TestCase::class)
    ->in('Feature');

describe('HrLeaveController', function () {
    // =====================================================================
    // INDEX
    // =====================================================================
    describe('index', function () {
        it('HRD can access index', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);

            actingAs($hrd, 'web');

            $response = $this->get(route('hr.leave.index'));

            $response->assertStatus(200);
        });

        it('HR Staff can access index', function () {
            $hrStaff = User::factory()->create(['role' => UserRole::HR_STAFF]);

            actingAs($hrStaff, 'web');

            $response = $this->get(route('hr.leave.index'));

            $response->assertStatus(200);
        });

        it('employee cannot access index', function () {
            $employee = User::factory()->create(['role' => UserRole::EMPLOYEE]);

            actingAs($employee, 'web');

            $response = $this->get(route('hr.leave.index'));

            $response->assertStatus(403);
        });

        it('supervisor cannot access index', function () {
            $supervisor = User::factory()->create(['role' => UserRole::SUPERVISOR]);

            actingAs($supervisor, 'web');

            $response = $this->get(route('hr.leave.index'));

            $response->assertStatus(403);
        });

        it('shows PENDING_HR leaves', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create();

            LeaveRequest::factory()->forUser($employee)->create(['status' => LeaveRequest::PENDING_HR]);
            LeaveRequest::factory()->forUser($employee)->create(['status' => LeaveRequest::STATUS_APPROVED]);

            actingAs($hrd, 'web');

            $response = $this->get(route('hr.leave.index'));

            $response->assertStatus(200);
            expect($response->viewData('leaves')->total())->toBeGreaterThanOrEqual(1);
        });

        it('keeps the supervisor and shows the assigned approver on a request card', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $supervisor = User::factory()->create([
                'name' => 'Supervisor Kartu HR',
                'role' => UserRole::SUPERVISOR,
            ]);
            $approver = User::factory()->create([
                'name' => 'Approver Kartu HR',
                'role' => UserRole::EMPLOYEE,
            ]);
            $employee = User::factory()->create([
                'role' => UserRole::EMPLOYEE,
                'direct_supervisor_id' => $supervisor->id,
                'approver_id' => $approver->id,
            ]);
            LeaveRequest::factory()->forUser($employee)->create([
                'status' => LeaveRequest::PENDING_SUPERVISOR,
            ]);

            actingAs($hrd, 'web');

            $this->get(route('hr.leave.index'))
                ->assertOk()
                ->assertSee('Atasan: Supervisor Kartu HR')
                ->assertSee('Approver: Approver Kartu HR');
        });

        it('index filters by submitted_today', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create();

            // Yesterday's leave
            LeaveRequest::factory()->forUser($employee)->create([
                'status' => LeaveRequest::PENDING_HR,
                'created_at' => now()->subDay(),
            ]);
            // Today's leave
            LeaveRequest::factory()->forUser($employee)->create([
                'status' => LeaveRequest::PENDING_HR,
                'created_at' => now(),
            ]);

            actingAs($hrd, 'web');

            $response = $this->get(route('hr.leave.index', ['submitted_today' => true]));

            $response->assertStatus(200);
            expect($response->viewData('leaves')->total())->toBe(1);
        });

        it('index filters by period_today', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create();

            // Leave that includes today
            LeaveRequest::factory()->forUser($employee)->create([
                'status' => LeaveRequest::PENDING_HR,
                'start_date' => now()->subDays(2)->toDateString(),
                'end_date' => now()->addDays(2)->toDateString(),
            ]);
            // Leave that doesn't include today
            LeaveRequest::factory()->forUser($employee)->create([
                'status' => LeaveRequest::PENDING_HR,
                'start_date' => now()->addDays(5)->toDateString(),
                'end_date' => now()->addDays(7)->toDateString(),
            ]);

            actingAs($hrd, 'web');

            $response = $this->get(route('hr.leave.index', ['period_today' => true]));

            $response->assertStatus(200);
            expect($response->viewData('leaves')->total())->toBe(1);
        });

        it('unauthenticated redirected to login', function () {
            $response = $this->get(route('hr.leave.index'));

            $response->assertRedirect('/login');
        });
    });

    // =====================================================================
    // MASTER
    // =====================================================================
    describe('master', function () {
        it('HRD can access master page', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);

            actingAs($hrd, 'web');

            $response = $this->get(route('hr.leave.master'));

            $response->assertStatus(200);
        });

        it('master renders the live search DOM contract without a search button', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);

            actingAs($hrd, 'web');

            $response = $this->get(route('hr.leave.master'));

            $response->assertStatus(200);

            $dom = new DOMDocument;
            $previousState = libxml_use_internal_errors(true);
            $dom->loadHTML($response->getContent());
            libxml_clear_errors();
            libxml_use_internal_errors($previousState);
            $xpath = new DOMXPath($dom);

            expect($xpath->query('//*[@data-leave-live-search and @aria-label="Cari nama karyawan"]')->length)->toBe(1)
                ->and($xpath->query('//*[@data-leave-stats]')->length)->toBe(1)
                ->and($xpath->query('//*[@data-leave-results]')->length)->toBe(1)
                ->and($xpath->query('//*[@data-leave-pagination]')->length)->toBe(1)
                ->and($xpath->query('//button[contains(concat(" ", normalize-space(@class), " "), " lm-btn-search ")]')->length)->toBe(0);
        });

        it('master shows all statuses', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create();

            LeaveRequest::factory()->forUser($employee)->create(['status' => LeaveRequest::PENDING_HR]);
            LeaveRequest::factory()->forUser($employee)->create(['status' => LeaveRequest::STATUS_APPROVED]);
            LeaveRequest::factory()->forUser($employee)->create(['status' => LeaveRequest::STATUS_REJECTED]);
            LeaveRequest::factory()->forUser($employee)->create(['status' => 'BATAL']);

            actingAs($hrd, 'web');

            $response = $this->get(route('hr.leave.master'));

            $response->assertStatus(200);
            expect($response->viewData('items')->total())->toBe(4);
        });

        it('master filters by status', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create();

            LeaveRequest::factory()->forUser($employee)->create(['status' => LeaveRequest::PENDING_HR]);
            LeaveRequest::factory()->forUser($employee)->create(['status' => LeaveRequest::STATUS_APPROVED]);

            actingAs($hrd, 'web');

            $response = $this->get(route('hr.leave.master', ['status' => 'APPROVED']));

            $response->assertStatus(200);
            expect($response->viewData('items')->total())->toBe(1);
        });

        it('master filters by type', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create();

            LeaveRequest::factory()->forUser($employee)->create(['type' => LeaveType::CUTI]);
            LeaveRequest::factory()->forUser($employee)->create(['type' => LeaveType::SAKIT]);

            actingAs($hrd, 'web');

            $response = $this->get(route('hr.leave.master', ['type' => 'CUTI']));

            $response->assertStatus(200);
            expect($response->viewData('items')->total())->toBe(1);
        });

        it('master filters by search query', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee1 = User::factory()->create(['name' => 'John Doe']);
            $employee2 = User::factory()->create(['name' => 'Jane Smith']);

            LeaveRequest::factory()->forUser($employee1)->create();
            LeaveRequest::factory()->forUser($employee2)->create();

            actingAs($hrd, 'web');

            $response = $this->get(route('hr.leave.master', ['q' => 'John']));

            $response->assertStatus(200);
            expect($response->viewData('items')->total())->toBe(1);
        });

        it('master disables pagination only when the name filter is active', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $matchingEmployee = User::factory()->create(['name' => 'Karyawan Banyak Riwayat']);
            $otherEmployee = User::factory()->create(['name' => 'Karyawan Lain']);

            LeaveRequest::factory()->count(25)->forUser($matchingEmployee)->create();
            LeaveRequest::factory()->forUser($otherEmployee)->create();

            actingAs($hrd, 'web');

            $filteredResponse = $this->get(route('hr.leave.master', ['q' => 'Banyak Riwayat']));
            $filteredResponse->assertOk();
            $filteredItems = $filteredResponse->viewData('items');

            $unfilteredResponse = $this->get(route('hr.leave.master'));
            $unfilteredResponse->assertOk();
            $unfilteredItems = $unfilteredResponse->viewData('items');

            expect($filteredItems->count())->toBe(25)
                ->and($filteredItems->total())->toBe(25)
                ->and($filteredItems->hasPages())->toBeFalse()
                ->and($unfilteredItems->count())->toBe(20)
                ->and($unfilteredItems->total())->toBe(26)
                ->and($unfilteredItems->hasPages())->toBeTrue();
        });

        it('master search ignores punctuation differences in employee names', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $matchingEmployee = User::factory()->create(['name' => 'MOH. AINUL YAQIN']);
            $otherEmployee = User::factory()->create(['name' => 'MOHAMMAD FAJAR']);

            LeaveRequest::factory()->forUser($matchingEmployee)->create();
            LeaveRequest::factory()->forUser($otherEmployee)->create();

            actingAs($hrd, 'web');

            $response = $this->get(route('hr.leave.master', ['q' => 'mohainul']));

            $response->assertOk();
            expect($response->viewData('items')->total())->toBe(1)
                ->and($response->viewData('items')->first()->user_id)->toBe($matchingEmployee->id);
        });

        it('master filters by PT', function () {
            $pt1 = Pt::factory()->create(['name' => 'PT Alpha']);
            $pt2 = Pt::factory()->create(['name' => 'PT Beta']);
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $emp1 = User::factory()->create();
            $emp2 = User::factory()->create();

            EmployeeProfile::create(['user_id' => $emp1->id, 'pt_id' => $pt1->id, 'kategori' => 'KONTRAK']);
            EmployeeProfile::create(['user_id' => $emp2->id, 'pt_id' => $pt2->id, 'kategori' => 'KONTRAK']);

            LeaveRequest::factory()->forUser($emp1)->create();
            LeaveRequest::factory()->forUser($emp2)->create();

            actingAs($hrd, 'web');

            $response = $this->get(route('hr.leave.master', ['pt_id' => $pt1->id]));

            $response->assertStatus(200);
            expect($response->viewData('items')->total())->toBe(1);
        });

        it('master formats submission and leave period dates with Indonesian abbreviated days', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create(['name' => 'Karyawan Format Tanggal']);

            LeaveRequest::factory()->forUser($employee)->create([
                'created_at' => '2026-02-14 08:15:00',
                'start_date' => '2026-02-14',
                'end_date' => '2026-02-15',
            ]);

            actingAs($hrd, 'web');

            $this->get(route('hr.leave.master'))
                ->assertOk()
                ->assertSee('Sab, 14/02/2026')
                ->assertSee('Min, 15/02/2026')
                ->assertSee('08:15')
                ->assertDontSee('14 Februari 2026')
                ->assertDontSee('15 Februari 2026');
        });

        it('master shows potong cuti below the type when a leave deduction is recorded', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create(['name' => 'Karyawan Dengan Potong Cuti']);
            $leave = LeaveRequest::factory()->forUser($employee)->approved()->izin()->create();

            LeaveBalanceTransaction::create([
                'user_id' => $employee->id,
                'leave_request_id' => $leave->id,
                'transaction_type' => LeaveBalanceTransaction::DEDUCT,
                'amount' => 1,
                'balance_before' => 12,
                'balance_after' => 11,
                'description' => 'Potong saldo cuti',
                'idempotency_key' => "TEST:MASTER:DEDUCT:{$leave->id}",
                'created_by' => $hrd->id,
            ]);

            actingAs($hrd, 'web');

            $response = $this->get(route('hr.leave.master'));
            $response->assertOk();

            $dom = new DOMDocument;
            $previousState = libxml_use_internal_errors(true);
            $dom->loadHTML($response->getContent());
            libxml_clear_errors();
            libxml_use_internal_errors($previousState);
            $xpath = new DOMXPath($dom);
            $row = $xpath->query('//tr[.//*[normalize-space()="Karyawan Dengan Potong Cuti"]]')->item(0);
            $deductionNote = $xpath->query('.//*[@data-leave-deduction="leave"]', $row)->item(0);

            expect($row)->not->toBeNull()
                ->and($deductionNote)->not->toBeNull()
                ->and($deductionNote->getAttribute('class'))->toContain('lm-deduction-note--leave')
                ->and(trim($xpath->evaluate('string(.//*[@data-leave-deduction="leave"])', $row)))->toBe('Potong cuti 1 hari');
        });

        it('master shows potong um below the type when meal allowance deduction is recorded', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create(['name' => 'Karyawan Dengan Potong UM']);

            LeaveRequest::factory()->forUser($employee)->approved()->sakit()->create([
                'deduct_um' => true,
            ]);

            actingAs($hrd, 'web');

            $response = $this->get(route('hr.leave.master'));
            $response->assertOk();

            $dom = new DOMDocument;
            $previousState = libxml_use_internal_errors(true);
            $dom->loadHTML($response->getContent());
            libxml_clear_errors();
            libxml_use_internal_errors($previousState);
            $xpath = new DOMXPath($dom);
            $row = $xpath->query('//tr[.//*[normalize-space()="Karyawan Dengan Potong UM"]]')->item(0);
            $deductionNote = $xpath->query('.//*[@data-leave-deduction="meal-allowance"]', $row)->item(0);

            expect($row)->not->toBeNull()
                ->and($deductionNote)->not->toBeNull()
                ->and($deductionNote->getAttribute('class'))->toContain('lm-deduction-note--meal-allowance')
                ->and(trim($xpath->evaluate('string(.//*[@data-leave-deduction="meal-allowance"])', $row)))->toBe('Potong UM');
        });

        it('master shows the full request period and lists cuti and UM dates with commas', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create(['name' => 'Karyawan Potongan Campuran']);
            $leave = LeaveRequest::factory()->forUser($employee)->approved()->izin()->create([
                'start_date' => '2026-09-01',
                'end_date' => '2026-09-08',
                'deduct_um' => false,
            ]);
            app(\App\Services\LeaveRequestDayService::class)->syncDateRange($leave);
            app(\App\Services\LeaveRequestDayService::class)->saveDecisions($leave, [
                '2026-09-01' => 'NONE',
                '2026-09-02' => 'NONE',
                '2026-09-03' => 'LEAVE_BALANCE_1',
                '2026-09-04' => 'LEAVE_BALANCE_0_5',
                '2026-09-05' => 'NONE',
                '2026-09-06' => 'NONE',
                '2026-09-07' => 'MEAL_ALLOWANCE',
                '2026-09-08' => 'MEAL_ALLOWANCE',
            ], $hrd->id);
            \App\Models\LeaveBalanceTransaction::create([
                'user_id' => $employee->id, 'leave_request_id' => $leave->id,
                'transaction_type' => \App\Models\LeaveBalanceTransaction::DEDUCT, 'amount' => 1.5,
                'balance_before' => 12, 'balance_after' => 10.5, 'description' => 'Potong',
                'idempotency_key' => "TEST:MASTER:MIXED:{$leave->id}", 'created_by' => $hrd->id,
            ]);

            actingAs($hrd, 'web');

            $response = $this->get(route('hr.leave.master', ['q' => 'Karyawan Potongan Campuran']));
            $response->assertOk();

            $dom = new DOMDocument;
            $previousState = libxml_use_internal_errors(true);
            $dom->loadHTML($response->getContent());
            libxml_clear_errors();
            libxml_use_internal_errors($previousState);
            $xpath = new DOMXPath($dom);
            $row = $xpath->query('//tr[.//*[normalize-space()="Karyawan Potongan Campuran"]]')->item(0);
            $periodStart = trim($xpath->evaluate('string(.//*[contains(concat(" ", normalize-space(@class), " "), " lm-date-main ")])', $row));
            $periodEnd = trim($xpath->evaluate('string(.//*[contains(concat(" ", normalize-space(@class), " "), " lm-date-range ")])', $row));
            $leaveDeduction = trim($xpath->evaluate('string(.//*[@data-leave-deduction="leave"])', $row));
            $mealAllowanceDeduction = trim($xpath->evaluate('string(.//*[@data-leave-deduction="meal-allowance"])', $row));

            expect($row)->not->toBeNull()
                ->and($periodStart)->toBe('Sel, 01/09/2026')
                ->and($periodEnd)->toBe('s/d Sel, 08/09/2026')
                ->and($leaveDeduction)->toBe('Potong cuti 1,5 hari · 03/09/26, 04/09/26')
                ->and($leaveDeduction)->not->toContain('s/d')
                ->and($mealAllowanceDeduction)->toBe('Potong UM · 07/09/26, 08/09/26')
                ->and($mealAllowanceDeduction)->not->toContain('s/d');
        });

        it('master keeps comma-separated deduction dates chronological across months', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create(['name' => 'Karyawan Potongan Lintas Bulan']);
            $leave = LeaveRequest::factory()->forUser($employee)->approved()->izin()->create([
                'start_date' => '2026-09-30',
                'end_date' => '2026-10-02',
            ]);
            app(\App\Services\LeaveRequestDayService::class)->syncDateRange($leave);
            app(\App\Services\LeaveRequestDayService::class)->saveDecisions($leave, [
                '2026-09-30' => 'LEAVE_BALANCE_1',
                '2026-10-01' => 'LEAVE_BALANCE_1',
                '2026-10-02' => 'MEAL_ALLOWANCE',
            ], $hrd->id);
            \App\Models\LeaveBalanceTransaction::create([
                'user_id' => $employee->id, 'leave_request_id' => $leave->id,
                'transaction_type' => \App\Models\LeaveBalanceTransaction::DEDUCT, 'amount' => 2,
                'balance_before' => 12, 'balance_after' => 10, 'description' => 'Potong',
                'idempotency_key' => "TEST:MASTER:MIXED:{$leave->id}", 'created_by' => $hrd->id,
            ]);

            actingAs($hrd, 'web');

            $response = $this->get(route('hr.leave.master', ['q' => 'Karyawan Potongan Lintas Bulan']));
            $response->assertOk();

            $dom = new DOMDocument;
            $previousState = libxml_use_internal_errors(true);
            $dom->loadHTML($response->getContent());
            libxml_clear_errors();
            libxml_use_internal_errors($previousState);
            $xpath = new DOMXPath($dom);
            $row = $xpath->query('//tr[.//*[normalize-space()="Karyawan Potongan Lintas Bulan"]]')->item(0);

            expect(trim($xpath->evaluate('string(.//*[@data-leave-deduction="leave"])', $row)))
                ->toBe('Potong cuti 2 hari · 30/09/26, 01/10/26');
        });

        it('master does not show a deduction note when no deduction is recorded', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create(['name' => 'Karyawan Tanpa Potongan']);

            LeaveRequest::factory()->forUser($employee)->approved()->izin()->create([
                'deduct_um' => false,
            ]);

            actingAs($hrd, 'web');

            $response = $this->get(route('hr.leave.master'));
            $response->assertOk();

            $dom = new DOMDocument;
            $previousState = libxml_use_internal_errors(true);
            $dom->loadHTML($response->getContent());
            libxml_clear_errors();
            libxml_use_internal_errors($previousState);
            $xpath = new DOMXPath($dom);
            $row = $xpath->query('//tr[.//*[normalize-space()="Karyawan Tanpa Potongan"]]')->item(0);

            expect($row)->not->toBeNull()
                ->and($xpath->query('.//*[@data-leave-deduction]', $row)->length)->toBe(0);
        });
    });

    // =====================================================================
    // SHOW
    // =====================================================================
    describe('show', function () {
        it('HRD can view leave details', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create();
            $leave = LeaveRequest::factory()->forUser($employee)->create();

            actingAs($hrd, 'web');

            $response = $this->get(route('hr.leave.show', $leave->id));

            $response->assertStatus(200);
            expect($response->viewData('item')->id)->toBe($leave->id);
        });

        it('shows one compact daily treatment radio group for every date', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create(['role' => UserRole::EMPLOYEE]);
            $leave = LeaveRequest::factory()->forUser($employee)->create([
                'status' => LeaveRequest::PENDING_HR,
                'type' => LeaveType::IZIN->value,
                'start_date' => '2026-09-01',
                'end_date' => '2026-09-03',
            ]);

            actingAs($hrd, 'web');

            $this->get(route('hr.leave.show', $leave))
                ->assertOk()
                ->assertSee('Perlakuan per Tanggal')
                ->assertSee('name="daily_treatments[2026-09-01]"', false)
                ->assertSee('name="daily_treatments[2026-09-02]"', false)
                ->assertSee('name="daily_treatments[2026-09-03]"', false)
                ->assertSee('value="NONE"', false)
                ->assertSee('value="MEAL_ALLOWANCE"', false)
                ->assertSee('value="LEAVE_BALANCE_1"', false)
                ->assertSee('value="LEAVE_BALANCE_0_5"', false);
        });

        it('marks Sunday below its date in red in manual leave treatments', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create(['role' => UserRole::EMPLOYEE]);
            $leave = LeaveRequest::factory()->forUser($employee)->create([
                'status' => LeaveRequest::PENDING_HR,
                'type' => LeaveType::IZIN->value,
                'start_date' => '2026-06-05',
                'end_date' => '2026-06-07',
            ]);

            actingAs($hrd, 'web');

            $this->get(route('hr.leave.show', $leave))
                ->assertOk()
                ->assertSee('<td style="padding:10px 12px; font-weight:600; white-space:nowrap; color:var(--error, #EF4444);">', false)
                ->assertSeeInOrder(['05/06/26', '06/06/26', '07/06/26', 'Hari Minggu']);
        });

        it('shows the short notice warning without the word termasuk', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create();

            $leave = LeaveRequest::factory()->forUser($employee)->cuti()->create([
                'created_at' => '2026-09-01 08:00:00',
                'start_date' => '2026-09-03',
                'end_date' => '2026-09-03',
            ]);

            actingAs($hrd, 'web');

            $this->get(route('hr.leave.show', $leave))
                ->assertOk()
                ->assertSee('H-2 (kurang dari H-7) - Potong Uang Makan')
                ->assertDontSee('Termasuk Potong Uang Makan');
        });

        it('shows edit-only HR controls for every terminal status', function (string $status) {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create();
            $leave = LeaveRequest::factory()->forUser($employee)->create([
                'status' => $status,
                'type' => LeaveType::CUTI->value,
                'start_date' => '2026-08-03',
                'end_date' => '2026-08-03',
            ]);

            actingAs($hrd, 'web');

            $response = $this->get(route('hr.leave.show', $leave));
            $response->assertOk();

            $html = $response->getContent();
            expect(str_contains($html, 'data-modal-target="modal-edit-hr"'))->toBeTrue()
                ->and(str_contains($html, 'Intervensi HR'))->toBeFalse()
                ->and((bool) preg_match('/data-modal-target="modal-edit-hr"[^>]*>.*?\bEdit\b.*?<\/button>/s', $html))->toBeTrue()
                ->and(str_contains($html, 'Simpan Perubahan'))->toBeTrue()
                ->and(str_contains($html, 'Simpan & Setujui'))->toBeFalse()
                ->and(str_contains($html, 'tidak mengubah status pengajuan'))->toBeTrue();
        })->with([
            LeaveRequest::STATUS_APPROVED,
            LeaveRequest::STATUS_REJECTED,
            LeaveRequest::STATUS_CANCELLED,
        ]);

        it('shows image rotation controls', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create();
            $leave = LeaveRequest::factory()->forUser($employee)->create([
                'photo' => 'bukti.jpg',
            ]);

            actingAs($hrd, 'web');

            $response = $this->get(route('hr.leave.show', $leave->id));

            $response->assertStatus(200)
                ->assertSee('data-image-viewer-src=', false)
                ->assertDontSee('id="docModal"', false)
                ->assertSee('aria-label="Putar gambar ke kiri"', false)
                ->assertSee('aria-label="Putar gambar ke kanan"', false);
        });

        it('shows global image viewer controls', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create();
            $leave = LeaveRequest::factory()->forUser($employee)->create([
                'photo' => 'bukti.jpg',
            ]);

            actingAs($hrd, 'web');

            $response = $this->get(route('hr.leave.show', $leave->id));

            $response->assertStatus(200)
                ->assertSee('id="projectImageViewer"', false)
                ->assertSee('aria-label="Putar gambar ke kiri"', false)
                ->assertSee('aria-label="Putar gambar ke kanan"', false)
                ->assertSee('data-image-viewer-action="reset"', false);
        });

        it('shows UM deduction option for SAKIT even when leave balance is available', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create(['leave_balance' => 5]);
            $leave = LeaveRequest::factory()->forUser($employee)->create([
                'type' => LeaveType::SAKIT->value,
                'status' => LeaveRequest::PENDING_HR,
            ]);

            actingAs($hrd, 'web');

            $response = $this->get(route('hr.leave.show', $leave->id));

            $response->assertStatus(200)
                ->assertSee('name="daily_treatments[', false)
                ->assertSee('value="MEAL_ALLOWANCE"', false);
        });

        it('shows UM deduction option for IZIN even when leave balance is available', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create(['leave_balance' => 5]);
            $leave = LeaveRequest::factory()->forUser($employee)->create([
                'type' => LeaveType::IZIN->value,
                'status' => LeaveRequest::PENDING_HR,
            ]);

            actingAs($hrd, 'web');

            $response = $this->get(route('hr.leave.show', $leave->id));

            $response->assertStatus(200)
                ->assertSee('name="daily_treatments[', false)
                ->assertSee('value="MEAL_ALLOWANCE"', false);
        });

        it('shows all manual deduction choices in CUTI intervention', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create(['leave_balance' => 5]);
            $leave = LeaveRequest::factory()->forUser($employee)->create([
                'type' => LeaveType::CUTI->value,
                'status' => LeaveRequest::PENDING_HR,
            ]);

            actingAs($hrd, 'web');

            $this->get(route('hr.leave.show', $leave))
                ->assertOk()
                ->assertSee('name="daily_treatments[', false)
                ->assertSee('value="NONE"', false)
                ->assertSee('value="LEAVE_BALANCE_1"', false)
                ->assertSee('value="LEAVE_BALANCE_0_5"', false)
                ->assertSee('value="MEAL_ALLOWANCE"', false);
        });

        it('selects the half-day deduction option for an existing half-day ledger', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create(['leave_balance' => 10]);
            $leave = LeaveRequest::factory()->forUser($employee)->create([
                'type' => LeaveType::IZIN->value,
                'status' => LeaveRequest::STATUS_APPROVED,
            ]);
            app(LeaveBalanceService::class)->deductLeaveBalanceForLeave($leave, 0.5);

            actingAs($hrd, 'web');

            $this->get(route('hr.leave.show', $leave))
                ->assertOk()
                ->assertSee('value="LEAVE_BALANCE_0_5"', false);

            $day = $leave->days()->sole();
            expect($day->treatment)->toBe(LeaveRequestDay::LEAVE_BALANCE)
                ->and((float) $day->deduction_amount)->toBe(0.5);
        });

        it('shows a clear wallet icon for meal allowance deduction', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create();
            $leave = LeaveRequest::factory()->forUser($employee)->create([
                'deduct_um' => true,
            ]);

            actingAs($hrd, 'web');

            $this->get(route('hr.leave.show', $leave))
                ->assertOk()
                ->assertSee('data-icon="meal-allowance-wallet"', false);
        });

        it('shows the current employee leave balance in HR intervention', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create(['leave_balance' => 5.5]);
            $leave = LeaveRequest::factory()->forUser($employee)->create();

            actingAs($hrd, 'web');

            $this->get(route('hr.leave.show', $leave))
                ->assertOk()
                ->assertSee('Saldo Cuti Aktual')
                ->assertSee('5,5 hari');
        });

        it('shows Belum dapat cuti when the employee has no balance or approved CUTI history', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create(['leave_balance' => 0]);
            EmployeeProfile::create([
                'user_id' => $employee->id,
                'tgl_bergabung' => now()->subYears(2)->toDateString(),
                'kategori' => 'KONTRAK',
            ]);
            $leave = LeaveRequest::factory()->forUser($employee)->create([
                'type' => LeaveType::IZIN->value,
            ]);

            actingAs($hrd, 'web');

            $this->get(route('hr.leave.show', $leave))
                ->assertOk()
                ->assertSee('Saldo Cuti Aktual')
                ->assertSee('Belum dapat cuti');
        });

        it('shows zero leave balance when the employee cuti is exhausted', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create(['leave_balance' => 0]);
            LeaveRequest::factory()->forUser($employee)->create([
                'type' => LeaveType::CUTI->value,
                'status' => LeaveRequest::STATUS_APPROVED,
            ]);
            $leave = LeaveRequest::factory()->forUser($employee)->create([
                'type' => LeaveType::IZIN->value,
            ]);

            actingAs($hrd, 'web');

            $this->get(route('hr.leave.show', $leave))
                ->assertOk()
                ->assertSee('Saldo Cuti Aktual')
                ->assertSee('0 hari');
        });

        it('employee cannot view leave in HR page', function () {
            $employee = User::factory()->create();
            $leave = LeaveRequest::factory()->forUser($employee)->create();

            actingAs($employee, 'web');

            $response = $this->get(route('hr.leave.show', $leave->id));

            $response->assertStatus(403);
        });

        it('returns 404 for non-existent leave', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);

            actingAs($hrd, 'web');

            $response = $this->get(route('hr.leave.show', 99999));

            $response->assertStatus(404);
        });
    });

    // =====================================================================
    // APPROVE
    // =====================================================================
    describe('approve', function () {
        it('HRD can approve PENDING_HR leave', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create(['role' => UserRole::EMPLOYEE]);
            $leave = LeaveRequest::factory()->forUser($employee)->create([
                'status' => LeaveRequest::PENDING_HR,
                'type' => LeaveType::IZIN->value,
            ]);

            actingAs($hrd, 'web');

            $response = $this->post(route('hr.leave.approve', $leave->id), ['deduct_um' => '1']);

            $response->assertRedirect()
                ->assertSessionHas('success', 'Pengajuan berhasil disetujui.');
            $leave->refresh();
            expect($leave->status)->toBe(LeaveRequest::STATUS_APPROVED)
                ->and($leave->approved_by)->toBe($hrd->id)
                ->and($leave->approved_at)->toBeTruthy();
        });

        it('approves mixed daily treatments and deducts the exact daily total', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create([
                'role' => UserRole::EMPLOYEE,
                'leave_balance' => 5,
            ]);
            $leave = LeaveRequest::factory()->forUser($employee)->create([
                'status' => LeaveRequest::PENDING_HR,
                'type' => LeaveType::IZIN->value,
                'start_date' => '2026-09-01',
                'end_date' => '2026-09-04',
            ]);

            actingAs($hrd, 'web');

            $this->post(route('hr.leave.approve', $leave), [
                'daily_treatments' => [
                    '2026-09-01' => 'MEAL_ALLOWANCE',
                    '2026-09-02' => 'LEAVE_BALANCE_1',
                    '2026-09-03' => 'LEAVE_BALANCE_0_5',
                    '2026-09-04' => 'NONE',
                ],
            ])->assertRedirect()->assertSessionHas('success');

            $leave->refresh();
            $employee->refresh();
            $days = $leave->days()->orderBy('leave_date')->get();

            expect($leave->status)->toBe(LeaveRequest::STATUS_APPROVED)
                ->and($leave->type)->toBe(LeaveType::IZIN)
                ->and($leave->deduct_um)->toBeTrue()
                ->and((float) $employee->leave_balance)->toBe(3.5)
                ->and($days->pluck('treatment')->all())->toBe([
                    LeaveRequestDay::MEAL_ALLOWANCE,
                    LeaveRequestDay::LEAVE_BALANCE,
                    LeaveRequestDay::LEAVE_BALANCE,
                    LeaveRequestDay::NONE,
                ])
                ->and(app(LeaveBalanceService::class)->currentNetDeductionForLeave($leave))->toBe(1.5);
        });

        it('shows automatic leave deduction estimate while preserving manual daily choices for IZIN', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create([
                'role' => UserRole::EMPLOYEE,
                'leave_balance' => 10,
            ]);
            $leave = LeaveRequest::factory()->forUser($employee)->create([
                'status' => LeaveRequest::PENDING_HR,
                'type' => LeaveType::IZIN->value,
                'start_date' => '2026-06-05',
                'end_date' => '2026-06-08',
            ]);

            actingAs($hrd, 'web');

            $this->get(route('hr.leave.show', $leave))
                ->assertOk()
                ->assertSee('name="auto_deduct_leave"', false)
                ->assertSee('Potong Cuti Manual')
                ->assertSee('Estimasi potongan otomatis: 2,5 hari')
                ->assertSee('name="daily_treatments[2026-06-07]"', false);
        });

        it('shows the last uncovered date when automatic IZIN deduction exceeds the balance', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create([
                'role' => UserRole::EMPLOYEE,
                'leave_balance' => 12,
            ]);
            $leave = LeaveRequest::factory()->forUser($employee)->create([
                'status' => LeaveRequest::PENDING_HR,
                'type' => LeaveType::IZIN->value,
                'start_date' => '2026-06-03',
                'end_date' => '2026-06-18',
            ]);

            actingAs($hrd, 'web');

            $this->get(route('hr.leave.show', $leave))
                ->assertOk()
                ->assertSee('Estimasi potongan otomatis: 12 hari')
                ->assertSee('18/06/26 tidak dipotong karena saldo cuti habis');
        });

        it('automatically deducts IZIN by skipping Sunday and counting Saturday as half a day', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create([
                'role' => UserRole::EMPLOYEE,
                'leave_balance' => 10,
            ]);
            $leave = LeaveRequest::factory()->forUser($employee)->create([
                'status' => LeaveRequest::PENDING_HR,
                'type' => LeaveType::IZIN->value,
                'start_date' => '2026-06-05',
                'end_date' => '2026-06-08',
            ]);

            actingAs($hrd, 'web');

            $this->post(route('hr.leave.approve', $leave), [
                'auto_deduct_leave' => '1',
            ])->assertRedirect()->assertSessionHas('success');

            $leave->refresh();
            $employee->refresh();
            $days = $leave->days()->orderBy('leave_date')->get();

            expect($leave->status)->toBe(LeaveRequest::STATUS_APPROVED)
                ->and($leave->type)->toBe(LeaveType::IZIN)
                ->and((float) $employee->leave_balance)->toBe(7.5)
                ->and($days->pluck('treatment')->all())->toBe([
                    LeaveRequestDay::LEAVE_BALANCE,
                    LeaveRequestDay::LEAVE_BALANCE,
                    LeaveRequestDay::NONE,
                    LeaveRequestDay::LEAVE_BALANCE,
                ])
                ->and($days->pluck('deduction_amount')->map(fn (float $amount) => round($amount, 1))->all())->toBe([1.0, 0.5, 0.0, 1.0])
                ->and(app(LeaveBalanceService::class)->currentNetDeductionForLeave($leave))->toBe(2.5);
        });

        it('automatically deducts IZIN chronologically only until the leave balance is exhausted', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create([
                'role' => UserRole::EMPLOYEE,
                'leave_balance' => 12,
            ]);
            $leave = LeaveRequest::factory()->forUser($employee)->create([
                'status' => LeaveRequest::PENDING_HR,
                'type' => LeaveType::IZIN->value,
                'start_date' => '2026-06-03',
                'end_date' => '2026-06-18',
            ]);

            actingAs($hrd, 'web');

            $this->post(route('hr.leave.approve', $leave), [
                'auto_deduct_leave' => '1',
            ])->assertRedirect()->assertSessionHas('success');

            $days = $leave->days()->orderBy('leave_date')->get()->keyBy(
                fn (LeaveRequestDay $day) => $day->leave_date->toDateString(),
            );

            expect($leave->fresh()->status)->toBe(LeaveRequest::STATUS_APPROVED)
                ->and((float) $employee->fresh()->leave_balance)->toBe(0.0)
                ->and(app(LeaveBalanceService::class)->currentNetDeductionForLeave($leave))->toBe(12.0)
                ->and((float) $days['2026-06-06']->deduction_amount)->toBe(0.5)
                ->and((float) $days['2026-06-13']->deduction_amount)->toBe(0.5)
                ->and($days['2026-06-18']->treatment)->toBe(LeaveRequestDay::NONE)
                ->and((float) $days['2026-06-18']->deduction_amount)->toBe(0.0);
        });

        it('rejects an incomplete daily treatment selection atomically', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create([
                'role' => UserRole::EMPLOYEE,
                'leave_balance' => 5,
            ]);
            $leave = LeaveRequest::factory()->forUser($employee)->create([
                'status' => LeaveRequest::PENDING_HR,
                'type' => LeaveType::IZIN->value,
                'start_date' => '2026-09-01',
                'end_date' => '2026-09-02',
            ]);

            actingAs($hrd, 'web');

            $this->from(route('hr.leave.show', $leave))
                ->post(route('hr.leave.approve', $leave), [
                    'daily_treatments' => [
                        '2026-09-01' => 'LEAVE_BALANCE_1',
                    ],
                ])
                ->assertRedirect(route('hr.leave.show', $leave))
                ->assertSessionHasErrors('daily_treatments');

            expect($leave->fresh()->status)->toBe(LeaveRequest::PENDING_HR)
                ->and((float) $employee->fresh()->leave_balance)->toBe(5.0)
                ->and($leave->days()->count())->toBe(0);
        });

        it('approves IZIN without cuti or UM deduction', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create([
                'role' => UserRole::EMPLOYEE,
                'leave_balance' => 5,
            ]);
            $leave = LeaveRequest::factory()->forUser($employee)->create([
                'status' => LeaveRequest::PENDING_HR,
                'type' => LeaveType::IZIN->value,
            ]);

            actingAs($hrd, 'web');

            $response = $this->post(route('hr.leave.approve', $leave->id));

            $response->assertRedirect();
            $leave->refresh();
            $employee->refresh();
            expect($leave->status)->toBe(LeaveRequest::STATUS_APPROVED)
                ->and($leave->deduct_um)->toBeFalse()
                ->and((float) $employee->leave_balance)->toBe(5.0);
        });

        it('changes approved IZIN to CUTI when HRD selects Potong Cuti', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create([
                'role' => UserRole::EMPLOYEE,
                'leave_balance' => 5,
            ]);
            $leave = LeaveRequest::factory()->forUser($employee)->create([
                'status' => LeaveRequest::PENDING_HR,
                'type' => LeaveType::IZIN->value,
            ]);

            actingAs($hrd, 'web');

            $this->post(route('hr.leave.approve', $leave->id), [
                'deduct_leave_izin' => '1',
                'deduct_amount_izin' => '1',
            ])->assertRedirect();

            $leave->refresh();
            $employee->refresh();

            expect($leave->status)->toBe(LeaveRequest::STATUS_APPROVED)
                ->and($leave->type)->toBe(LeaveType::CUTI)
                ->and((float) $employee->leave_balance)->toBe(4.0)
                ->and(LeaveBalanceTransaction::where('leave_request_id', $leave->id)
                    ->where('transaction_type', LeaveBalanceTransaction::DEDUCT)
                    ->exists())->toBeTrue();
        });

        it('changes approved SAKIT to CUTI when HRD selects Potong Cuti', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create([
                'role' => UserRole::EMPLOYEE,
                'leave_balance' => 5,
            ]);
            $leave = LeaveRequest::factory()->forUser($employee)->create([
                'status' => LeaveRequest::PENDING_HR,
                'type' => LeaveType::SAKIT->value,
            ]);

            actingAs($hrd, 'web');

            $this->post(route('hr.leave.approve', $leave->id), [
                'deduct_leave_sakit' => '1',
                'deduct_amount_sakit' => '1',
            ])->assertRedirect();

            $leave->refresh();
            $employee->refresh();

            expect($leave->status)->toBe(LeaveRequest::STATUS_APPROVED)
                ->and($leave->type)->toBe(LeaveType::CUTI)
                ->and((float) $employee->leave_balance)->toBe(4.0)
                ->and(LeaveBalanceTransaction::where('leave_request_id', $leave->id)
                    ->where('transaction_type', LeaveBalanceTransaction::DEDUCT)
                    ->exists())->toBeTrue();
        });

        it('rejects SAKIT approval when both cuti and UM deductions are selected', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create(['role' => UserRole::EMPLOYEE]);
            $leave = LeaveRequest::factory()->forUser($employee)->create([
                'status' => LeaveRequest::PENDING_HR,
                'type' => LeaveType::SAKIT->value,
            ]);

            actingAs($hrd, 'web');

            $response = $this->post(route('hr.leave.approve', $leave->id), [
                'deduct_leave_sakit' => '1',
                'deduct_amount_sakit' => '1',
                'deduct_um' => '1',
            ]);

            $response->assertRedirect()
                ->assertSessionHas('error', 'Pilih salah satu: Potong Cuti atau Potong UM.');
            $leave->refresh();
            expect($leave->status)->toBe(LeaveRequest::PENDING_HR);
        });

        it('HRD can approve PENDING_HR CUTI with balance deduction', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create([
                'role' => UserRole::EMPLOYEE,
                'leave_balance' => 12,
            ]);
            EmployeeProfile::create(['user_id' => $employee->id, 'tgl_bergabung' => now()->subYears(2)->toDateString(), 'kategori' => 'KONTRAK']);
            $leave = LeaveRequest::factory()->forUser($employee)->create([
                'status' => LeaveRequest::PENDING_HR,
                'type' => LeaveType::CUTI->value,
                'start_date' => now()->addDays(5)->toDateString(),
                'end_date' => now()->addDays(6)->toDateString(),
            ]);

            actingAs($hrd, 'web');

            $this->post(route('hr.leave.approve', $leave->id), ['deduct_leave' => '1']);

            $leave->refresh();
            $employee->refresh();
            expect($leave->status)->toBe(LeaveRequest::STATUS_APPROVED)
                ->and($employee->leave_balance)->toBeLessThan(12);
        });

        it('HRD can approve CUTI with UM deduction without deducting leave balance', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create([
                'role' => UserRole::EMPLOYEE,
                'leave_balance' => 12,
            ]);
            EmployeeProfile::create([
                'user_id' => $employee->id,
                'tgl_bergabung' => now()->subYears(2)->toDateString(),
                'kategori' => 'KONTRAK',
            ]);
            $leave = LeaveRequest::factory()->forUser($employee)->create([
                'status' => LeaveRequest::PENDING_HR,
                'type' => LeaveType::CUTI->value,
                'start_date' => '2026-07-01',
                'end_date' => '2026-07-02',
            ]);

            actingAs($hrd, 'web');

            $this->post(route('hr.leave.approve', $leave->id), ['deduct_um' => '1']);

            $leave->refresh();
            $employee->refresh();
            expect($leave->status)->toBe(LeaveRequest::STATUS_APPROVED)
                ->and($leave->type)->toBe(LeaveType::IZIN)
                ->and($leave->deduct_um)->toBeTrue()
                ->and((float) $employee->leave_balance)->toBe(12.0);
            expect(LeaveBalanceTransaction::where('leave_request_id', $leave->id)
                ->where('transaction_type', LeaveBalanceTransaction::DEDUCT)
                ->exists())->toBeFalse();
        });

        it('HRD final approve deletes duplicate pending overlaps', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create(['role' => UserRole::EMPLOYEE]);

            $leave = LeaveRequest::factory()->forUser($employee)->create([
                'status' => LeaveRequest::PENDING_HR,
                'type' => LeaveType::IZIN->value,
                'start_date' => '2026-06-10',
                'end_date' => '2026-06-12',
            ]);

            $duplicate = LeaveRequest::factory()->forUser($employee)->create([
                'status' => LeaveRequest::PENDING_SUPERVISOR,
                'type' => LeaveType::IZIN->value,
                'start_date' => '2026-06-11',
                'end_date' => '2026-06-13',
            ]);

            $differentType = LeaveRequest::factory()->forUser($employee)->create([
                'status' => LeaveRequest::PENDING_HR,
                'type' => LeaveType::CUTI->value,
                'start_date' => '2026-06-11',
                'end_date' => '2026-06-12',
            ]);

            actingAs($hrd, 'web');

            $this->post(route('hr.leave.approve', $leave->id), ['deduct_um' => '1']);

            $leave->refresh();
            expect($leave->status)->toBe(LeaveRequest::STATUS_APPROVED)
                ->and(LeaveRequest::find($duplicate->id))->toBeNull()
                ->and(LeaveRequest::find($differentType->id))->not->toBeNull();
        });

        it('HRD cannot approve own leave request', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $leave = LeaveRequest::factory()->forUser($hrd)->create([
                'status' => LeaveRequest::PENDING_HR,
                'type' => LeaveType::IZIN->value,
            ]);

            actingAs($hrd, 'web');

            $response = $this->post(route('hr.leave.approve', $leave->id));

            $response->assertSessionHas('error', 'Etika Profesi: Anda tidak dapat menyetujui pengajuan Anda sendiri.');
        });

        it('HR Staff can approve PENDING_HR CUTI for employee', function () {
            $hrStaff = User::factory()->create(['role' => UserRole::HR_STAFF]);
            $employee = User::factory()->create();
            $leave = LeaveRequest::factory()->forUser($employee)->create([
                'status' => LeaveRequest::PENDING_HR,
                'type' => LeaveType::CUTI->value,
            ]);

            actingAs($hrStaff, 'web');

            $this->post(route('hr.leave.approve', $leave->id), ['deduct_um' => '1']);

            $leave->refresh();
            expect($leave->status)->toBe(LeaveRequest::STATUS_APPROVED);
        });

        it('HR Staff CAN approve non-CUTI PENDING_HR', function () {
            $hrStaff = User::factory()->create(['role' => UserRole::HR_STAFF]);
            $employee = User::factory()->create();
            $leave = LeaveRequest::factory()->forUser($employee)->create([
                'status' => LeaveRequest::PENDING_HR,
                'type' => LeaveType::IZIN->value,
            ]);

            actingAs($hrStaff, 'web');

            $this->post(route('hr.leave.approve', $leave->id), ['deduct_um' => '1']);

            $leave->refresh();
            expect($leave->status)->toBe(LeaveRequest::STATUS_APPROVED);
        });

        // --- MANAGER tests ---
        it('HR Staff CANNOT approve MANAGER CUTI even when HR Staff flag is true', function () {
            $hrStaff = User::factory()->create([
                'role' => UserRole::HR_STAFF,
                'hr_staff_can_approve_non_cuti' => true,
            ]);
            $manager = User::factory()->create([
                'role' => UserRole::MANAGER,
            ]);
            $leave = LeaveRequest::factory()->forUser($manager)->create([
                'status' => LeaveRequest::PENDING_HR,
                'type' => LeaveType::CUTI->value,
            ]);

            actingAs($hrStaff, 'web');

            $response = $this->post(route('hr.leave.approve', $leave->id));
            $response->assertRedirect();
            $response->assertSessionHas('error');
        });

        it('HR Staff CAN approve MANAGER non-CUTI when HR Staff flag is true', function () {
            $hrStaff = User::factory()->create([
                'role' => UserRole::HR_STAFF,
                'hr_staff_can_approve_non_cuti' => true,
            ]);
            $manager = User::factory()->create([
                'role' => UserRole::MANAGER,
                'hr_staff_can_approve_non_cuti' => false,
            ]);
            $leave = LeaveRequest::factory()->forUser($manager)->create([
                'status' => LeaveRequest::PENDING_HR,
                'type' => LeaveType::SAKIT->value,
            ]);

            actingAs($hrStaff, 'web');

            $this->post(route('hr.leave.approve', $leave->id), ['deduct_um' => '1']);

            $leave->refresh();
            expect($leave->status)->toBe(LeaveRequest::STATUS_APPROVED);
        });

        it('HR Staff CANNOT approve MANAGER non-CUTI when HR Staff flag is false', function () {
            $hrStaff = User::factory()->create([
                'role' => UserRole::HR_STAFF,
                'hr_staff_can_approve_non_cuti' => false,
            ]);
            $manager = User::factory()->create([
                'role' => UserRole::MANAGER,
                'hr_staff_can_approve_non_cuti' => true,
            ]);
            $leave = LeaveRequest::factory()->forUser($manager)->create([
                'status' => LeaveRequest::PENDING_HR,
                'type' => LeaveType::IZIN->value,
            ]);

            actingAs($hrStaff, 'web');

            $response = $this->post(route('hr.leave.approve', $leave->id));
            $response->assertRedirect();
            $response->assertSessionHas('error');
        });

        // --- SUPERVISOR tests ---
        it('Manager acknowledgment allows HR Staff to approve SUPERVISOR CUTI without special flag', function () {
            $manager = User::factory()->create([
                'role' => UserRole::MANAGER,
            ]);
            $hrStaff = User::factory()->create([
                'role' => UserRole::HR_STAFF,
                'hr_staff_can_approve_non_cuti' => false,
            ]);
            $supervisor = User::factory()->create([
                'role' => UserRole::SUPERVISOR,
                'direct_supervisor_id' => null,
                'manager_id' => $manager->id,
            ]);
            $leave = LeaveRequest::factory()->forUser($supervisor)->create([
                'status' => LeaveRequest::PENDING_SUPERVISOR,
                'type' => LeaveType::CUTI->value,
            ]);

            actingAs($manager, 'web');
            $this->post(route('approval.ack', $leave->id));

            $leave->refresh();
            expect($leave->status)->toBe(LeaveRequest::PENDING_HR)
                ->and($leave->supervisor_ack_at)->not->toBeNull();

            actingAs($hrStaff, 'web');

            $this->post(route('hr.leave.approve', $leave->id), ['deduct_um' => '1']);

            $leave->refresh();
            expect($leave->status)->toBe(LeaveRequest::STATUS_APPROVED);
        });

        it('HR Staff CAN approve SUPERVISOR non-CUTI without special flag', function () {
            $hrStaff = User::factory()->create([
                'role' => UserRole::HR_STAFF,
                'hr_staff_can_approve_non_cuti' => false,
            ]);
            $supervisor = User::factory()->create([
                'role' => UserRole::SUPERVISOR,
                'hr_staff_can_approve_non_cuti' => false,
            ]);
            $leave = LeaveRequest::factory()->forUser($supervisor)->create([
                'status' => LeaveRequest::PENDING_HR,
                'type' => LeaveType::IZIN->value,
            ]);

            actingAs($hrStaff, 'web');

            $this->post(route('hr.leave.approve', $leave->id), ['deduct_um' => '1']);

            $leave->refresh();
            expect($leave->status)->toBe(LeaveRequest::STATUS_APPROVED);
        });

        it('HR Staff CAN reject SUPERVISOR leave after Manager acknowledgment', function () {
            $hrStaff = User::factory()->create([
                'role' => UserRole::HR_STAFF,
                'hr_staff_can_approve_non_cuti' => false,
            ]);
            $supervisor = User::factory()->create([
                'role' => UserRole::SUPERVISOR,
                'hr_staff_can_approve_non_cuti' => true,
            ]);
            $leave = LeaveRequest::factory()->forUser($supervisor)->create([
                'status' => LeaveRequest::PENDING_HR,
                'type' => LeaveType::SAKIT->value,
            ]);

            actingAs($hrStaff, 'web');

            $this->post(route('hr.leave.reject', $leave->id), [
                'notes_hrd' => 'Pengajuan belum sesuai kebijakan.',
            ]);

            $leave->refresh();
            expect($leave->status)->toBe(LeaveRequest::STATUS_REJECTED);
        });

        it('HRD can still approve MANAGER and SUPERVISOR CUTI', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $manager = User::factory()->create([
                'role' => UserRole::MANAGER,
                'hr_staff_can_approve_non_cuti' => false,
            ]);
            $supervisor = User::factory()->create([
                'role' => UserRole::SUPERVISOR,
                'hr_staff_can_approve_non_cuti' => false,
            ]);
            $leaveManager = LeaveRequest::factory()->forUser($manager)->create([
                'status' => LeaveRequest::PENDING_HR,
                'type' => LeaveType::CUTI->value,
            ]);
            $leaveSupervisor = LeaveRequest::factory()->forUser($supervisor)->create([
                'status' => LeaveRequest::PENDING_HR,
                'type' => LeaveType::CUTI->value,
            ]);

            actingAs($hrd, 'web');

            $this->post(route('hr.leave.approve', $leaveManager->id));
            $leaveManager->refresh();
            expect($leaveManager->status)->toBe(LeaveRequest::STATUS_APPROVED);

            $this->post(route('hr.leave.approve', $leaveSupervisor->id));
            $leaveSupervisor->refresh();
            expect($leaveSupervisor->status)->toBe(LeaveRequest::STATUS_APPROVED);
        });

        it('EMPLOYEE approval behavior unchanged for HR Staff', function () {
            $hrStaff = User::factory()->create(['role' => UserRole::HR_STAFF]);

            $employee = User::factory()->create(['role' => UserRole::EMPLOYEE]);
            $leaveEmployeeCuti = LeaveRequest::factory()->forUser($employee)->create([
                'status' => LeaveRequest::PENDING_HR,
                'type' => LeaveType::CUTI_KHUSUS->value,
            ]);
            $leaveEmployeeIzin = LeaveRequest::factory()->forUser($employee)->create([
                'status' => LeaveRequest::PENDING_HR,
                'type' => LeaveType::IZIN->value,
            ]);

            actingAs($hrStaff, 'web');

            $this->post(route('hr.leave.approve', $leaveEmployeeCuti->id));
            $leaveEmployeeCuti->refresh();
            expect($leaveEmployeeCuti->status)->toBe(LeaveRequest::STATUS_APPROVED);

            $this->post(route('hr.leave.approve', $leaveEmployeeIzin->id), ['deduct_um' => '1']);
            $leaveEmployeeIzin->refresh();
            expect($leaveEmployeeIzin->status)->toBe(LeaveRequest::STATUS_APPROVED);
        });

        it('cannot approve already approved leave', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create();
            $leave = LeaveRequest::factory()->forUser($employee)->create([
                'status' => LeaveRequest::STATUS_APPROVED,
            ]);

            actingAs($hrd, 'web');

            $response = $this->post(route('hr.leave.approve', $leave->id));

            $response->assertRedirect();
            $response->assertSessionHas('error');
        });

        it('cannot approve rejected leave', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create();
            $leave = LeaveRequest::factory()->forUser($employee)->create([
                'status' => LeaveRequest::STATUS_REJECTED,
            ]);

            actingAs($hrd, 'web');

            $response = $this->post(route('hr.leave.approve', $leave->id));

            $response->assertRedirect();
            $response->assertSessionHas('error');
        });

        it('approve saves notes_hrd', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create();
            $leave = LeaveRequest::factory()->forUser($employee)->create([
                'status' => LeaveRequest::PENDING_HR,
            ]);

            actingAs($hrd, 'web');

            $this->post(route('hr.leave.approve', $leave->id), [
                'notes_hrd' => 'Disetujui dengan catatan khusus',
                'deduct_um' => '1',
            ]);

            $leave->refresh();
            expect($leave->notes_hrd)->toBe('Disetujui dengan catatan khusus');
        });

        it('employee cannot approve', function () {
            $employee = User::factory()->create();
            $other = User::factory()->create();
            $leave = LeaveRequest::factory()->forUser($other)->create([
                'status' => LeaveRequest::PENDING_HR,
            ]);

            actingAs($employee, 'web');

            $response = $this->post(route('hr.leave.approve', $leave->id));

            $response->assertStatus(403);
        });

        it('final HR approval of CUTI sent twice only deducts balance once', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create([
                'role' => UserRole::EMPLOYEE,
                'leave_balance' => 12,
            ]);
            $leave = LeaveRequest::factory()->forUser($employee)->create([
                'status' => LeaveRequest::PENDING_HR,
                'type' => LeaveType::CUTI->value,
                'start_date' => '2026-06-15',
                'end_date' => '2026-06-16',
            ]);

            $this->actingAs($hrd, 'web');

            // Request pertama: approve & potong saldo
            $response1 = $this->post(route('hr.leave.approve', $leave->id));
            $response1->assertRedirect();
            $leave->refresh();
            $employee->refresh();
            expect($leave->status)->toBe(LeaveRequest::STATUS_APPROVED)
                ->and((float) $employee->leave_balance)->toBe(10.0);

            // Request kedua (kalah race): tidak boleh memotong saldo lagi
            $this->post(route('hr.leave.approve', $leave->id));
            $leave->refresh();
            $employee->refresh();
            expect($leave->status)->toBe(LeaveRequest::STATUS_APPROVED)
                ->and((float) $employee->leave_balance)->toBe(10.0)
                ->and(LeaveBalanceTransaction::where('user_id', $employee->id)
                    ->where('transaction_type', LeaveBalanceTransaction::OPENING_BALANCE)
                    ->count())->toBe(1)
                ->and(LeaveBalanceTransaction::where('user_id', $employee->id)
                    ->where('transaction_type', LeaveBalanceTransaction::DEDUCT)
                    ->count())->toBe(1);
        });

        it('stale PENDING_HR instance does not approve when DB moved back to PENDING_SUPERVISOR', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create([
                'role' => UserRole::EMPLOYEE,
                'leave_balance' => 12,
            ]);
            $leave = LeaveRequest::factory()->forUser($employee)->create([
                'status' => LeaveRequest::PENDING_HR,
                'type' => LeaveType::CUTI->value,
                'start_date' => '2026-06-15',
                'end_date' => '2026-06-16',
            ]);

            // Race: instance $leave masih PENDING_HR, tapi DB sudah PENDING_SUPERVISOR.
            LeaveRequest::where('id', $leave->id)->update(['status' => LeaveRequest::PENDING_SUPERVISOR]);

            $this->actingAs($hrd, 'web');

            $controller = app(\App\Http\Controllers\HrLeaveController::class);
            $request = new \Illuminate\Http\Request;
            $response = $controller->approve($request, $leave);

            expect($response)->toBeInstanceOf(\Illuminate\Http\RedirectResponse::class)
                ->and($response->getTargetUrl())->toBe(route('hr.leave.index'))
                ->and(session('error'))->toBe('Status pengajuan sudah berubah.');

            $leave->refresh();
            $employee->refresh();
            expect($leave->status)->toBe(LeaveRequest::PENDING_SUPERVISOR)
                ->and((float) $employee->leave_balance)->toBe(12.0)
                ->and(LeaveBalanceTransaction::where('user_id', $employee->id)->count())->toBe(0);
        });
    });

    // =====================================================================
    // REJECT
    // =====================================================================
    describe('reject', function () {
        it('HRD can reject PENDING_HR leave', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create(['leave_balance' => 12]);
            $leave = LeaveRequest::factory()->forUser($employee)->create([
                'status' => LeaveRequest::PENDING_HR,
                'type' => LeaveType::CUTI->value,
            ]);

            actingAs($hrd, 'web');

            $response = $this->post(route('hr.leave.reject', $leave->id), [
                'notes_hrd' => 'Ditolak karena alasan',
            ]);

            $response->assertRedirect();
            $leave->refresh();
            expect($leave->status)->toBe(LeaveRequest::STATUS_REJECTED)
                ->and($leave->notes_hrd)->toBe('Ditolak karena alasan');
        });

        it('HRD cannot reject own leave', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $leave = LeaveRequest::factory()->forUser($hrd)->create([
                'status' => LeaveRequest::PENDING_HR,
            ]);

            actingAs($hrd, 'web');

            $response = $this->post(route('hr.leave.reject', $leave->id), [
                'notes_hrd' => 'Tolak sendiri',
            ]);

            $response->assertSessionHas('error');
        });

        it('rejects without notes_hrd returns error', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create();
            $leave = LeaveRequest::factory()->forUser($employee)->create([
                'status' => LeaveRequest::PENDING_HR,
            ]);

            actingAs($hrd, 'web');

            $response = $this->post(route('hr.leave.reject', $leave->id), []);

            $response->assertSessionHasErrors(['notes_hrd']);
        });

        it('cannot reject already rejected leave', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create();
            $leave = LeaveRequest::factory()->forUser($employee)->create([
                'status' => LeaveRequest::STATUS_REJECTED,
            ]);

            actingAs($hrd, 'web');

            $response = $this->post(route('hr.leave.reject', $leave->id), [
                'notes_hrd' => 'Tolak',
            ]);

            $response->assertRedirect();
            $response->assertSessionHas('error');
        });

        it('employee cannot reject', function () {
            $employee = User::factory()->create();
            $other = User::factory()->create();
            $leave = LeaveRequest::factory()->forUser($other)->create([
                'status' => LeaveRequest::PENDING_HR,
            ]);

            actingAs($employee, 'web');

            $response = $this->post(route('hr.leave.reject', $leave->id), [
                'notes_hrd' => 'Tolak',
            ]);

            $response->assertStatus(403);
        });

        it('stale leave model inside reject does not overwrite APPROVED status', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create(['leave_balance' => 12]);
            $leave = LeaveRequest::factory()->forUser($employee)->create([
                'status' => LeaveRequest::PENDING_HR,
                'type' => LeaveType::CUTI->value,
                'start_date' => '2026-06-15',
                'end_date' => '2026-06-16',
            ]);

            // Race: instance $leave masih PENDING_HR, tapi DB sudah APPROVED & saldo dipotong.
            LeaveRequest::where('id', $leave->id)->update(['status' => LeaveRequest::STATUS_APPROVED]);

            actingAs($hrd, 'web');

            $controller = app(\App\Http\Controllers\HrLeaveController::class);
            $request = new \Illuminate\Http\Request(['notes_hrd' => 'Ditolak karena alasan']);
            $response = $controller->reject($request, $leave);

            expect($response)->toBeInstanceOf(\Illuminate\Http\RedirectResponse::class)
                ->and($response->getTargetUrl())->toBe(route('hr.leave.index'))
                ->and(session('error'))->toBe('Status pengajuan sudah berubah.');

            $leave->refresh();
            expect($leave->status)->toBe(LeaveRequest::STATUS_APPROVED);
        });

        it('rejecting PENDING_HR CUTI does not change balance or ledger', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create(['leave_balance' => 12]);
            $leave = LeaveRequest::factory()->forUser($employee)->create([
                'status' => LeaveRequest::PENDING_HR,
                'type' => LeaveType::CUTI->value,
                'start_date' => '2026-06-15',
                'end_date' => '2026-06-16',
            ]);

            actingAs($hrd, 'web');

            $response = $this->post(route('hr.leave.reject', $leave->id), [
                'notes_hrd' => 'Ditolak karena alasan',
            ]);

            $response->assertRedirect(route('hr.leave.index'));
            $leave->refresh();
            $employee->refresh();
            expect($leave->status)->toBe(LeaveRequest::STATUS_REJECTED)
                ->and((float) $employee->leave_balance)->toBe(12.0)
                ->and(LeaveBalanceTransaction::where('user_id', $employee->id)->count())->toBe(0);
        });
    });

    // =====================================================================
    // MANUAL CREATE (create_manual / store_manual)
    // =====================================================================
    describe('create_manual', function () {
        it('HRD can access manual create page', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);

            actingAs($hrd, 'web');

            $response = $this->get(route('hr.leave.manual.create'));

            $response->assertStatus(200);
            $response->assertSee('Form Entri Manual');
            $response->assertSee('Langkah 1 dari 4');
            $response->assertSee('manual-form-shell', false);
            $response->assertSee('manual-form-actions', false);
            expect($response->viewData('employees'))->toBeTruthy();
        });

        it('employee cannot access manual create', function () {
            $employee = User::factory()->create();

            actingAs($employee, 'web');

            $response = $this->get(route('hr.leave.manual.create'));

            $response->assertStatus(403);
        });
    });

    describe('store_manual', function () {
        it('HRD can create manual leave request', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create();

            actingAs($hrd, 'web');

            $response = $this->post(route('hr.leave.manual.store'), [
                'user_id' => $employee->id,
                'type' => LeaveType::IZIN->value,
                'start_date' => now()->addDays(1)->toDateString(),
                'end_date' => now()->addDays(2)->toDateString(),
                'reason' => 'Manual entry by HR',
                'status' => LeaveRequest::STATUS_APPROVED,
            ]);

            $response->assertRedirect(route('hr.leave.master'));

            $leave = LeaveRequest::where('user_id', $employee->id)->first();
            expect($leave)->toBeTruthy()
                ->and($leave->status)->toBe(LeaveRequest::STATUS_APPROVED)
                ->and($leave->days()->count())->toBe(2);
        });

        it('manual create sets supervisor_ack_at when not PENDING_SUPERVISOR', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create();

            actingAs($hrd, 'web');

            $this->post(route('hr.leave.manual.store'), [
                'user_id' => $employee->id,
                'type' => LeaveType::IZIN->value,
                'start_date' => now()->addDays(1)->toDateString(),
                'end_date' => now()->addDays(1)->toDateString(),
                'reason' => 'Manual',
                'status' => LeaveRequest::STATUS_APPROVED,
            ]);

            $leave = LeaveRequest::where('user_id', $employee->id)->first();
            expect($leave->supervisor_ack_at)->toBeTruthy();
        });

        it('manual create with PENDING_SUPERVISOR does not set supervisor_ack_at', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create(['direct_supervisor_id' => User::factory()->create()->id]);

            actingAs($hrd, 'web');

            $this->post(route('hr.leave.manual.store'), [
                'user_id' => $employee->id,
                'type' => LeaveType::IZIN->value,
                'start_date' => now()->addDays(1)->toDateString(),
                'end_date' => now()->addDays(1)->toDateString(),
                'reason' => 'Manual',
                'status' => LeaveRequest::PENDING_SUPERVISOR,
            ]);

            $leave = LeaveRequest::where('user_id', $employee->id)->first();
            expect($leave->supervisor_ack_at)->toBeNull();
        });

        it('manual APPROVED CUTI deducts balance and writes ledger', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create([
                'role' => UserRole::EMPLOYEE,
                'leave_balance' => 12,
            ]);

            actingAs($hrd, 'web');

            $response = $this->post(route('hr.leave.manual.store'), [
                'user_id' => $employee->id,
                'type' => LeaveType::CUTI->value,
                'start_date' => '2026-06-15',
                'end_date' => '2026-06-16',
                'reason' => 'Manual CUTI',
                'status' => LeaveRequest::STATUS_APPROVED,
            ]);

            $response->assertRedirect(route('hr.leave.master'));

            $leave = LeaveRequest::where('user_id', $employee->id)->first();
            $employee->refresh();
            expect($leave)->toBeTruthy()
                ->and($leave->status)->toBe(LeaveRequest::STATUS_APPROVED)
                ->and((float) $employee->leave_balance)->toBe(10.0);

            $deduct = LeaveBalanceTransaction::where('transaction_type', LeaveBalanceTransaction::DEDUCT)
                ->where('leave_request_id', $leave->id)
                ->first();
            expect($deduct)->not->toBeNull()
                ->and((float) $deduct->amount)->toBe(2.0);
        });

        it('manual APPROVED non-CUTI does not deduct balance', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create([
                'role' => UserRole::EMPLOYEE,
                'leave_balance' => 12,
            ]);

            actingAs($hrd, 'web');

            $this->post(route('hr.leave.manual.store'), [
                'user_id' => $employee->id,
                'type' => LeaveType::SAKIT->value,
                'start_date' => '2026-06-15',
                'end_date' => '2026-06-16',
                'reason' => 'Manual SAKIT',
                'status' => LeaveRequest::STATUS_APPROVED,
            ]);

            $leave = LeaveRequest::where('user_id', $employee->id)->first();
            $employee->refresh();
            expect($leave->status)->toBe(LeaveRequest::STATUS_APPROVED)
                ->and((float) $employee->leave_balance)->toBe(12.0)
                ->and(LeaveBalanceTransaction::where('leave_request_id', $leave->id)->count())->toBe(0);
        });

        it('manual APPROVED CUTI with insufficient balance rolls back leave and ledger', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create([
                'role' => UserRole::EMPLOYEE,
                'leave_balance' => 1,
            ]);

            actingAs($hrd, 'web');

            $response = $this->post(route('hr.leave.manual.store'), [
                'user_id' => $employee->id,
                'type' => LeaveType::CUTI->value,
                'start_date' => '2026-06-15',
                'end_date' => '2026-06-16',
                'reason' => 'Manual CUTI insufficient',
                'status' => LeaveRequest::STATUS_APPROVED,
            ]);

            $response->assertRedirect()
                ->assertSessionHas('error');

            $employee->refresh();
            expect((float) $employee->leave_balance)->toBe(1.0)
                ->and(LeaveRequest::where('user_id', $employee->id)->count())->toBe(0)
                ->and(LeaveBalanceTransaction::where('user_id', $employee->id)->count())->toBe(0);
        });

        it('manual APPROVED CUTI with insufficient balance cleans up uploaded photo', function () {
            Storage::fake('public');

            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create([
                'role' => UserRole::EMPLOYEE,
                'leave_balance' => 1,
            ]);

            actingAs($hrd, 'web');

            $response = $this->post(route('hr.leave.manual.store'), [
                'user_id' => $employee->id,
                'type' => LeaveType::CUTI->value,
                'start_date' => '2026-06-15',
                'end_date' => '2026-06-16',
                'reason' => 'Manual CUTI insufficient with photo',
                'status' => LeaveRequest::STATUS_APPROVED,
                'photo' => UploadedFile::fake()->image('bukti.jpg'),
            ]);

            $response->assertRedirect()
                ->assertSessionHas('error');

            $files = Storage::disk('public')->allFiles('leave_photos');
            expect($files)->toBeEmpty();
        });

        it('validates required user_id', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);

            actingAs($hrd, 'web');

            $response = $this->post(route('hr.leave.manual.store'), [
                'type' => LeaveType::IZIN->value,
                'start_date' => now()->addDays(1)->toDateString(),
                'end_date' => now()->addDays(1)->toDateString(),
            ]);

            $response->assertSessionHasErrors(['user_id']);
        });

        it('validates end_date after start_date', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create();

            actingAs($hrd, 'web');

            $response = $this->post(route('hr.leave.manual.store'), [
                'user_id' => $employee->id,
                'type' => LeaveType::IZIN->value,
                'start_date' => now()->addDays(5)->toDateString(),
                'end_date' => now()->addDays(1)->toDateString(),
            ]);

            $response->assertSessionHasErrors(['end_date']);
        });
    });

    // =====================================================================
    // UPDATE
    // =====================================================================
    describe('update', function () {
        it('manual intervention refunds the existing cuti deduction when Potong UM is selected', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create([
                'role' => UserRole::EMPLOYEE,
                'leave_balance' => 10,
            ]);
            $leave = LeaveRequest::factory()->forUser($employee)->create([
                'status' => LeaveRequest::STATUS_APPROVED,
                'type' => LeaveType::CUTI->value,
                'start_date' => '2026-08-03',
                'end_date' => '2026-08-03',
            ]);
            app(LeaveBalanceService::class)->deductLeaveBalanceForLeave($leave);

            actingAs($hrd, 'web');

            $this->put(route('hr.leave.update', $leave), [
                'edit_reason' => 'Koreksi data uji',
                'type' => LeaveType::CUTI->value,
                'start_date' => '2026-08-03',
                'end_date' => '2026-08-03',
                'deduction_mode_edit' => 'MEAL_ALLOWANCE',
            ])->assertSessionHas('success');

            expect($leave->fresh()->deduct_um)->toBeTrue()
                ->and((float) $employee->fresh()->leave_balance)->toBe(10.0)
                ->and(app(LeaveBalanceService::class)->currentNetDeductionForLeave($leave))->toBe(0.0);
        });

        it('pending edit records Potong Cuti choice without deducting balance', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create([
                'role' => UserRole::EMPLOYEE,
                'leave_balance' => 10,
            ]);
            $leave = LeaveRequest::factory()->forUser($employee)->create([
                'status' => LeaveRequest::PENDING_HR,
                'type' => LeaveType::IZIN->value,
                'start_date' => '2026-08-03',
                'end_date' => '2026-08-03',
            ]);

            actingAs($hrd, 'web');

            $this->put(route('hr.leave.update', $leave), [
                'edit_reason' => 'Koreksi data uji',
                'type' => LeaveType::IZIN->value,
                'start_date' => '2026-08-03',
                'end_date' => '2026-08-03',
                'deduction_mode_edit' => 'LEAVE_BALANCE',
            ])->assertSessionHas('success');

            expect($leave->fresh()->type)->toBe(LeaveType::IZIN)
                ->and($leave->fresh()->status)->toBe(LeaveRequest::PENDING_HR)
                ->and($leave->fresh()->deduct_um)->toBeFalse()
                ->and((float) $employee->fresh()->leave_balance)->toBe(10.0)
                ->and(app(LeaveBalanceService::class)->currentNetDeductionForLeave($leave))->toBe(0.0);
        });

        it('edits an approved request with mixed daily treatments and reconciles its ledger', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create([
                'role' => UserRole::EMPLOYEE,
                'leave_balance' => 5,
            ]);
            $leave = LeaveRequest::factory()->forUser($employee)->approved()->izin()->create([
                'start_date' => '2026-09-01',
                'end_date' => '2026-09-02',
            ]);
            app(\App\Services\LeaveRequestDayService::class)->syncDateRange($leave);

            actingAs($hrd, 'web');

            $this->put(route('hr.leave.update', $leave), [
                'edit_reason' => 'Koreksi data uji',
                'type' => LeaveType::IZIN->value,
                'start_date' => '2026-09-01',
                'end_date' => '2026-09-02',
                'reason' => 'Koreksi perlakuan harian',
                'daily_treatments' => [
                    '2026-09-01' => 'LEAVE_BALANCE_1',
                    '2026-09-02' => 'MEAL_ALLOWANCE',
                ],
            ])->assertRedirect(route('hr.leave.show', $leave))
                ->assertSessionHas('success');

            $leave->refresh();
            $employee->refresh();

            expect($leave->status)->toBe(LeaveRequest::STATUS_APPROVED)
                ->and($leave->type)->toBe(LeaveType::IZIN)
                ->and($leave->deduct_um)->toBeTrue()
                ->and((float) $employee->leave_balance)->toBe(4.0)
                ->and(app(LeaveBalanceService::class)->currentNetDeductionForLeave($leave))->toBe(1.0);
        });

        it('pending half-day edit never deducts balance even when saved repeatedly', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create([
                'role' => UserRole::EMPLOYEE,
                'leave_balance' => 10,
            ]);
            $leave = LeaveRequest::factory()->forUser($employee)->create([
                'status' => LeaveRequest::PENDING_HR,
                'type' => LeaveType::IZIN->value,
                'start_date' => '2026-08-03',
                'end_date' => '2026-08-03',
            ]);

            actingAs($hrd, 'web');

            $payload = [
                'type' => LeaveType::IZIN->value,
                'start_date' => '2026-08-03',
                'end_date' => '2026-08-03',
                'deduction_mode_edit' => 'LEAVE_BALANCE_HALF_DAY',
                'edit_reason' => 'Koreksi data uji',
            ];

            $this->put(route('hr.leave.update', $leave), $payload)
                ->assertSessionHas('success');
            $this->put(route('hr.leave.update', $leave), $payload)
                ->assertSessionHas('success');

            expect($leave->fresh()->type)->toBe(LeaveType::IZIN)
                ->and($leave->fresh()->status)->toBe(LeaveRequest::PENDING_HR)
                ->and($leave->fresh()->deduct_um)->toBeFalse()
                ->and((float) $employee->fresh()->leave_balance)->toBe(10.0)
                ->and(app(LeaveBalanceService::class)->currentNetDeductionForLeave($leave))->toBe(0.0);
        });

        it('manual intervention refunds the existing cuti deduction when Tanpa Potongan is selected', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create([
                'role' => UserRole::EMPLOYEE,
                'leave_balance' => 10,
            ]);
            $leave = LeaveRequest::factory()->forUser($employee)->create([
                'status' => LeaveRequest::STATUS_APPROVED,
                'type' => LeaveType::CUTI->value,
                'start_date' => '2026-08-03',
                'end_date' => '2026-08-03',
            ]);
            app(LeaveBalanceService::class)->deductLeaveBalanceForLeave($leave);

            actingAs($hrd, 'web');

            $this->put(route('hr.leave.update', $leave), [
                'edit_reason' => 'Koreksi data uji',
                'type' => LeaveType::CUTI->value,
                'start_date' => '2026-08-03',
                'end_date' => '2026-08-03',
                'deduction_mode_edit' => 'NONE',
            ])->assertSessionHas('success');

            expect($leave->fresh()->deduct_um)->toBeFalse()
                ->and((float) $employee->fresh()->leave_balance)->toBe(10.0)
                ->and(app(LeaveBalanceService::class)->currentNetDeductionForLeave($leave))->toBe(0.0);
        });

        it('HRD edit on pending leave only saves changes without approving or deducting balance', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create([
                'role' => UserRole::EMPLOYEE,
                'leave_balance' => 5,
            ]);
            $leave = LeaveRequest::factory()->forUser($employee)->create([
                'status' => LeaveRequest::PENDING_HR,
                'type' => LeaveType::IZIN->value,
                'start_date' => '2026-09-04',
                'end_date' => '2026-09-05',
                'reason' => 'Original reason',
            ]);

            actingAs($hrd, 'web');

            $response = $this->put(route('hr.leave.update', $leave->id), [
                'edit_reason' => 'Koreksi data uji',
                'type' => LeaveType::IZIN->value,
                'start_date' => '2026-09-04',
                'end_date' => '2026-09-05',
                'reason' => 'Updated reason',
                'daily_treatments' => [
                    '2026-09-04' => 'LEAVE_BALANCE_1',
                    '2026-09-05' => 'MEAL_ALLOWANCE',
                ],
            ]);

            $response->assertRedirect(route('hr.leave.show', $leave));
            $leave->refresh();
            $employee->refresh();

            expect($leave->reason)->toBe('Updated reason')
                ->and($leave->status)->toBe(LeaveRequest::PENDING_HR)
                ->and($leave->approved_by)->toBeNull()
                ->and($leave->approved_at)->toBeNull()
                ->and($leave->deduct_um)->toBeTrue()
                ->and((float) $employee->leave_balance)->toBe(5.0)
                ->and(app(LeaveBalanceService::class)->currentNetDeductionForLeave($leave))->toBe(0.0)
                ->and($leave->days()->orderBy('leave_date')->pluck('treatment')->all())->toBe([
                    LeaveRequestDay::LEAVE_BALANCE,
                    LeaveRequestDay::MEAL_ALLOWANCE,
                ]);
        });

        it('applies edited daily deductions only when HR performs the separate approval', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create([
                'role' => UserRole::EMPLOYEE,
                'leave_balance' => 5,
            ]);
            $leave = LeaveRequest::factory()->forUser($employee)->create([
                'status' => LeaveRequest::PENDING_HR,
                'type' => LeaveType::IZIN->value,
                'start_date' => '2026-09-04',
                'end_date' => '2026-09-05',
            ]);
            $dailyTreatments = [
                '2026-09-04' => 'LEAVE_BALANCE_1',
                '2026-09-05' => 'MEAL_ALLOWANCE',
            ];

            actingAs($hrd, 'web');

            $this->put(route('hr.leave.update', $leave), [
                'edit_reason' => 'Koreksi data uji',
                'type' => LeaveType::IZIN->value,
                'start_date' => '2026-09-04',
                'end_date' => '2026-09-05',
                'daily_treatments' => $dailyTreatments,
            ])->assertSessionHas('success');

            expect($leave->fresh()->status)->toBe(LeaveRequest::PENDING_HR)
                ->and((float) $employee->fresh()->leave_balance)->toBe(5.0);

            $this->post(route('hr.leave.approve', $leave), [
                'daily_treatments' => $dailyTreatments,
            ])->assertSessionHas('success');

            expect($leave->fresh()->status)->toBe(LeaveRequest::STATUS_APPROVED)
                ->and($leave->fresh()->approved_by)->toBe($hrd->id)
                ->and((float) $employee->fresh()->leave_balance)->toBe(4.0)
                ->and(app(LeaveBalanceService::class)->currentNetDeductionForLeave($leave))->toBe(1.0);
        });

        it('HR Staff can edit their own request without self-approving it', function () {
            $hrStaff = User::factory()->create(['role' => UserRole::HR_STAFF]);
            $leave = LeaveRequest::factory()->forUser($hrStaff)->create([
                'status' => LeaveRequest::PENDING_HR,
                'type' => LeaveType::IZIN->value,
            ]);

            actingAs($hrStaff, 'web');

            $response = $this->put(route('hr.leave.update', $leave->id), [
                'edit_reason' => 'Koreksi data uji',
                'type' => LeaveType::IZIN->value,
                'start_date' => now()->addDays(2)->toDateString(),
                'end_date' => now()->addDays(2)->toDateString(),
                'status' => LeaveRequest::STATUS_APPROVED,
                'reason' => 'Trying to self-approve',
            ]);

            $response->assertRedirect();
            $leave->refresh();
            expect($leave->status)->toBe(LeaveRequest::PENDING_HR)
                ->and($leave->reason)->toBe('Trying to self-approve')
                ->and($leave->approved_by)->toBeNull()
                ->and($leave->approved_at)->toBeNull();
        });

        it('ignores approval status and audit payload during edit', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create();
            $leave = LeaveRequest::factory()->forUser($employee)->create([
                'status' => LeaveRequest::PENDING_HR,
                'type' => LeaveType::IZIN->value,
            ]);

            actingAs($hrd, 'web');

            $this->put(route('hr.leave.update', $leave->id), [
                'edit_reason' => 'Koreksi data uji',
                'type' => LeaveType::IZIN->value,
                'start_date' => now()->addDays(2)->toDateString(),
                'end_date' => now()->addDays(2)->toDateString(),
                'status' => LeaveRequest::STATUS_APPROVED,
                'approved_by' => $hrd->id,
                'approved_at' => now()->toDateTimeString(),
            ]);

            $leave->refresh();
            expect($leave->status)->toBe(LeaveRequest::PENDING_HR)
                ->and($leave->approved_by)->toBeNull()
                ->and($leave->approved_at)->toBeNull();
        });

        it('pending CUTI edit does not deduct balance before separate approval', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create([
                'role' => UserRole::EMPLOYEE,
                'leave_balance' => 12,
            ]);
            EmployeeProfile::create(['user_id' => $employee->id, 'tgl_bergabung' => now()->subYears(2)->toDateString(), 'kategori' => 'KONTRAK']);
            $leave = LeaveRequest::factory()->forUser($employee)->create([
                'status' => LeaveRequest::PENDING_HR,
                'type' => LeaveType::CUTI->value,
                'start_date' => now()->addDays(5)->toDateString(),
                'end_date' => now()->addDays(6)->toDateString(),
            ]);

            actingAs($hrd, 'web');

            $this->put(route('hr.leave.update', $leave->id), [
                'edit_reason' => 'Koreksi data uji',
                'type' => LeaveType::CUTI->value,
                'start_date' => now()->addDays(5)->toDateString(),
                'end_date' => now()->addDays(6)->toDateString(),
                'status' => LeaveRequest::STATUS_APPROVED,
            ]);

            $leave->refresh();
            $employee->refresh();
            expect($leave->status)->toBe(LeaveRequest::PENDING_HR)
                ->and((float) $employee->leave_balance)->toBe(12.0)
                ->and(LeaveBalanceTransaction::where('leave_request_id', $leave->id)->exists())->toBeFalse();
        });

        it('can update an APPROVED leave request', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create();
            $leave = LeaveRequest::factory()->forUser($employee)->create([
                'status' => LeaveRequest::STATUS_APPROVED,
                'reason' => 'Original reason',
                'notes' => '[System] Intervensi final oleh admin (HR STAFF); status APPROVED → APPROVED.',
                'approved_by' => $employee->id,
                'approved_at' => '2026-08-01 09:00:00',
            ]);

            actingAs($hrd, 'web');

            $response = $this->put(route('hr.leave.update', $leave->id), [
                'edit_reason' => 'Koreksi data uji',
                'type' => LeaveType::IZIN->value,
                'start_date' => now()->addDays(2)->toDateString(),
                'end_date' => now()->addDays(2)->toDateString(),
                'reason' => 'Updated reason',
            ]);

            $response->assertRedirect();
            $leave->refresh();
            expect($leave->status)->toBe(LeaveRequest::STATUS_APPROVED)
                ->and($leave->reason)->toBe('Updated reason')
                ->and($leave->approved_by)->toBe($employee->id)
                ->and($leave->approved_at?->format('Y-m-d H:i:s'))->toBe('2026-08-01 09:00:00');
            expect((string) $leave->notes)
                ->toContain("[System] Diperbarui oleh HR ({$hrd->name}) pada ".now()->format('d M Y H:i'))
                ->not->toContain('→');
        });

        it('preserves every terminal status while editing its data', function (string $status) {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create();
            $leave = LeaveRequest::factory()->forUser($employee)->create([
                'status' => $status,
                'type' => LeaveType::IZIN->value,
                'reason' => 'Sebelum intervensi',
            ]);

            actingAs($hrd, 'web');

            $this->put(route('hr.leave.update', $leave->id), [
                'edit_reason' => 'Koreksi data uji',
                'type' => LeaveType::IZIN->value,
                'start_date' => '2026-08-03',
                'end_date' => '2026-08-03',
                'reason' => 'Setelah intervensi',
            ])->assertSessionHas('success');

            expect($leave->fresh()->status)->toBe($status)
                ->and($leave->fresh()->reason)->toBe('Setelah intervensi');
        })->with([
            LeaveRequest::STATUS_REJECTED,
            LeaveRequest::STATUS_CANCELLED,
            'CANCEL_REQ',
        ]);

        it('can edit every leave type without changing terminal status', function (LeaveType $type) {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create([
                'role' => $type === LeaveType::OFF_SPV ? UserRole::SUPERVISOR : UserRole::EMPLOYEE,
                'leave_balance' => 12,
            ]);
            $date = $type === LeaveType::OFF_SPV ? '2026-08-01' : '2026-08-03';
            $leave = LeaveRequest::factory()->forUser($employee)->create([
                'status' => LeaveRequest::STATUS_REJECTED,
                'type' => LeaveType::IZIN->value,
            ]);

            actingAs($hrd, 'web');

            $this->put(route('hr.leave.update', $leave), [
                'edit_reason' => 'Koreksi data uji',
                'type' => $type->value,
                'start_date' => $date,
                'end_date' => $date,
                'reason' => 'Intervensi semua tipe',
                'special_leave_detail' => $type === LeaveType::CUTI_KHUSUS ? 'MENIKAH' : null,
            ])->assertSessionHas('success');

            expect($leave->fresh()->status)->toBe(LeaveRequest::STATUS_REJECTED)
                ->and($leave->fresh()->type)->toBe($type);
        })->with(LeaveType::cases());

        it('allows a past CUTI date and adds one employee-visible H-7 warning', function () {
            \Carbon\Carbon::withTestNow('2026-08-10 09:00:00', function () {
                $hrd = User::factory()->create(['role' => UserRole::HRD]);
                $employee = User::factory()->create([
                    'role' => UserRole::EMPLOYEE,
                    'leave_balance' => 12,
                ]);
                $leave = LeaveRequest::factory()->forUser($employee)->create([
                    'status' => LeaveRequest::STATUS_REJECTED,
                    'type' => LeaveType::CUTI->value,
                    'notes' => '[Warning] Perubahan oleh HR dilakukan kurang dari H-7.',
                ]);

                actingAs($hrd, 'web');

                $this->put(route('hr.leave.update', $leave->id), [
                'edit_reason' => 'Koreksi data uji',
                    'type' => LeaveType::CUTI->value,
                    'start_date' => '2026-08-08',
                    'end_date' => '2026-08-08',
                    'reason' => 'Koreksi tanggal lampau',
                ])->assertSessionHas('success');

                $leave->refresh();
                expect($leave->status)->toBe(LeaveRequest::STATUS_REJECTED)
                    ->and(substr_count((string) $leave->notes, '[Warning] Perubahan oleh HR dilakukan kurang dari H-7.'))->toBe(1);
            });
        });

        it('allows pending CUTI edit with insufficient balance because deduction waits for approval', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create([
                'role' => UserRole::EMPLOYEE,
                'leave_balance' => 1,
            ]);
            EmployeeProfile::create(['user_id' => $employee->id, 'tgl_bergabung' => now()->subYears(2)->toDateString(), 'kategori' => 'KONTRAK']);
            $leave = LeaveRequest::factory()->forUser($employee)->create([
                'status' => LeaveRequest::PENDING_HR,
                'type' => LeaveType::CUTI->value,
                'start_date' => now()->addDays(5)->toDateString(),
                'end_date' => now()->addDays(5)->toDateString(),
                'reason' => 'Original reason',
            ]);

            actingAs($hrd, 'web');

            $response = $this->put(route('hr.leave.update', $leave->id), [
                'edit_reason' => 'Koreksi data uji',
                'type' => LeaveType::CUTI->value,
                'start_date' => now()->addDays(5)->toDateString(),
                'end_date' => now()->addDays(10)->toDateString(),
                'reason' => 'Extended reason',
            ]);

            $response->assertSessionHas('success');
            $leave->refresh();
            expect($leave->reason)->toBe('Extended reason')
                ->and($leave->end_date->format('Y-m-d'))->toBe(now()->addDays(10)->toDateString())
                ->and($leave->status)->toBe(LeaveRequest::PENDING_HR)
                ->and((float) $employee->fresh()->leave_balance)->toBe(1.0)
                ->and(LeaveBalanceTransaction::where('leave_request_id', $leave->id)->exists())->toBeFalse();
        });

        it('allows HR update when CUTI balance sufficient', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create([
                'role' => UserRole::EMPLOYEE,
                'leave_balance' => 12,
            ]);
            EmployeeProfile::create(['user_id' => $employee->id, 'tgl_bergabung' => now()->subYears(2)->toDateString(), 'kategori' => 'KONTRAK']);
            $leave = LeaveRequest::factory()->forUser($employee)->create([
                'status' => LeaveRequest::PENDING_HR,
                'type' => LeaveType::CUTI->value,
                'start_date' => now()->addDays(5)->toDateString(),
                'end_date' => now()->addDays(5)->toDateString(),
                'reason' => 'Original reason',
            ]);

            actingAs($hrd, 'web');

            $response = $this->put(route('hr.leave.update', $leave->id), [
                'edit_reason' => 'Koreksi data uji',
                'type' => LeaveType::CUTI->value,
                'start_date' => now()->addDays(5)->toDateString(),
                'end_date' => now()->addDays(6)->toDateString(),
                'reason' => 'Extended reason',
            ]);

            $response->assertSessionHas('success');
            $leave->refresh();
            expect($leave->reason)->toBe('Extended reason')
                ->and($leave->end_date->format('Y-m-d'))->toBe(now()->addDays(6)->toDateString())
                ->and($leave->status)->toBe(LeaveRequest::PENDING_HR)
                ->and((float) $employee->fresh()->leave_balance)->toBe(12.0);
        });
    });

    describe('adjust approved date', function () {
        it('shows approved date adjustment action and form to HR', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create(['role' => UserRole::EMPLOYEE]);
            $leave = LeaveRequest::factory()->forUser($employee)->cuti()->approved()->create([
                'start_date' => '2026-07-18',
                'end_date' => '2026-07-18',
            ]);

            actingAs($hrd, 'web');

            $this->get(route('hr.leave.show', $leave))
                ->assertOk()
                ->assertSee('Ubah Tanggal')
                ->assertSee('name="new_date"', false)
                ->assertSee(route('hr.leave.adjust-date', $leave), false);
        });

        it('HRD moves approved saturday leave to monday and adjusts balance', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create([
                'role' => UserRole::EMPLOYEE,
                'leave_balance' => 10,
            ]);
            $approvedAt = now()->subDay()->startOfSecond();
            $leave = LeaveRequest::factory()->forUser($employee)->cuti()->approved()->create([
                'start_date' => '2026-07-18',
                'end_date' => '2026-07-18',
                'approved_by' => $hrd->id,
                'approved_at' => $approvedAt,
            ]);
            app(\App\Services\LeaveBalanceService::class)->deductLeaveBalanceForLeave($leave);

            actingAs($hrd, 'web');

            $response = $this->put(route('hr.leave.adjust-date', $leave), [
                'new_date' => '2026-07-20',
                'change_reason' => 'Permintaan karyawan melalui WhatsApp',
            ]);

            $response->assertRedirect(route('hr.leave.show', $leave));
            $response->assertSessionHas('success');

            $leave->refresh();
            expect($leave->start_date->toDateString())->toBe('2026-07-20')
                ->and($leave->end_date->toDateString())->toBe('2026-07-20')
                ->and($leave->status)->toBe(LeaveRequest::STATUS_APPROVED)
                ->and($leave->approved_by)->toBe($hrd->id)
                ->and($leave->approved_at->equalTo($approvedAt))->toBeTrue()
                ->and((float) $employee->fresh()->leave_balance)->toBe(9.0)
                ->and($leave->notes)->toContain('Permintaan karyawan melalui WhatsApp');

            expect($leave->days()->count())->toBe(1)
                ->and($leave->days()->first()->leave_date->toDateString())->toBe('2026-07-20')
                ->and($leave->days()->first()->treatment)->toBe(LeaveRequestDay::LEAVE_BALANCE)
                ->and((float) $leave->days()->first()->deduction_amount)->toBe(1.0);
        });

        it('rejects approved date change without deduct ledger', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create([
                'role' => UserRole::EMPLOYEE,
                'leave_balance' => 9.5,
            ]);
            $leave = LeaveRequest::factory()->forUser($employee)->cuti()->approved()->create([
                'start_date' => '2026-07-18',
                'end_date' => '2026-07-18',
            ]);

            actingAs($hrd, 'web');

            $response = $this->put(route('hr.leave.adjust-date', $leave), [
                'new_date' => '2026-07-20',
                'change_reason' => 'Permintaan karyawan',
            ]);

            $response->assertSessionHas('error', fn (string $message) => str_contains($message, 'Data pemotongan cuti belum tersedia'));
            expect($leave->fresh()->start_date->toDateString())->toBe('2026-07-18')
                ->and((float) $employee->fresh()->leave_balance)->toBe(9.5);
        });

        it('rejects employee access to approved date change', function () {
            $employee = User::factory()->create(['role' => UserRole::EMPLOYEE]);
            $leave = LeaveRequest::factory()->forUser($employee)->cuti()->approved()->create([
                'start_date' => '2026-07-18',
                'end_date' => '2026-07-18',
            ]);

            actingAs($employee, 'web');

            $this->put(route('hr.leave.adjust-date', $leave), [
                'new_date' => '2026-07-20',
                'change_reason' => 'Permintaan sendiri',
            ])->assertStatus(403);
        });

        it('rejects overlapping approved date change without mutating balance', function () {
            $hrd = User::factory()->create(['role' => UserRole::HRD]);
            $employee = User::factory()->create([
                'role' => UserRole::EMPLOYEE,
                'leave_balance' => 10,
            ]);
            $leave = LeaveRequest::factory()->forUser($employee)->cuti()->approved()->create([
                'start_date' => '2026-07-18',
                'end_date' => '2026-07-18',
            ]);
            LeaveRequest::factory()->forUser($employee)->cuti()->approved()->create([
                'start_date' => '2026-07-20',
                'end_date' => '2026-07-20',
            ]);
            app(\App\Services\LeaveBalanceService::class)->deductLeaveBalanceForLeave($leave);

            actingAs($hrd, 'web');

            $response = $this->put(route('hr.leave.adjust-date', $leave), [
                'new_date' => '2026-07-20',
                'change_reason' => 'Permintaan karyawan',
            ]);

            $response->assertSessionHas('error');
            expect($leave->fresh()->start_date->toDateString())->toBe('2026-07-18')
                ->and((float) $employee->fresh()->leave_balance)->toBe(9.5);
        });
    });

    // =====================================================================
    // UNAUTHENTICATED
    // =====================================================================
    describe('auth', function () {
        it('unauthenticated for show', function () {
            $response = $this->get(route('hr.leave.show', 1));

            $response->assertRedirect('/login');
        });

        it('unauthenticated for approve', function () {
            $response = $this->post(route('hr.leave.approve', 1));

            $response->assertRedirect('/login');
        });

        it('unauthenticated for reject', function () {
            $response = $this->post(route('hr.leave.reject', 1));

            $response->assertRedirect('/login');
        });

        it('unauthenticated for manual create', function () {
            $response = $this->get(route('hr.leave.manual.create'));

            $response->assertRedirect('/login');
        });

        it('unauthenticated for manual store', function () {
            $response = $this->post(route('hr.leave.manual.store'), []);

            $response->assertRedirect('/login');
        });
    });
});
