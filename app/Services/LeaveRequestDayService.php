<?php

namespace App\Services;

use App\Enums\LeaveType;
use App\Models\LeaveRequest;
use App\Models\LeaveRequestDay;
use App\Models\User;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class LeaveRequestDayService
{
    public function __construct(
        protected LeaveBalanceService $leaveBalanceService,
    ) {}

    /**
     * Sinkronkan baris detail dengan rentang parent tanpa menimpa keputusan yang sudah ada.
     *
     * @return Collection<int, LeaveRequestDay>
     */
    public function syncDateRange(LeaveRequest $leave): Collection
    {
        if (! Schema::hasTable('leave_request_days')) {
            return collect();
        }

        $leave->loadMissing('user');

        $startDate = $leave->start_date->toDateString();
        $endDate = $leave->end_date->toDateString();
        $hadDetails = $leave->days()->exists();

        $leave->days()
            ->where(function ($query) use ($startDate, $endDate) {
                $query->whereDate('leave_date', '<', $startDate)
                    ->orWhereDate('leave_date', '>', $endDate);
            })
            ->delete();

        foreach (CarbonPeriod::create($startDate, $endDate) as $date) {
            $dateString = $date->toDateString();
            [$treatment, $amount] = $this->defaultDecision($leave, $dateString);

            $existing = LeaveRequestDay::query()
                ->where('leave_request_id', $leave->id)
                ->whereDate('leave_date', $dateString)
                ->first();

            if (! $existing) {
                LeaveRequestDay::create([
                    'leave_request_id' => $leave->id,
                    'leave_date' => $dateString,
                    'treatment' => $treatment,
                    'deduction_amount' => $amount,
                ]);
            } elseif ($this->isUndecidedDefault($leave, $existing)
                && ($existing->treatment !== $treatment || abs($existing->deduction_amount - $amount) > 0.0001)) {
                $existing->update(['treatment' => $treatment, 'deduction_amount' => $amount]);
            }
        }

        $days = $leave->days()->orderBy('leave_date')->get();

        if (! $hadDetails) {
            $this->applyLegacyDecision($leave, $days);
            $days = $leave->days()->orderBy('leave_date')->get();
        }

        return $days;
    }

    /**
     * Detail harian untuk tampilan tanpa menulis ke database.
     * Pengajuan pending memakai default terbaru untuk hari yang belum diputuskan;
     * status lain memakai perilaku sync yang sudah ada.
     *
     * @return Collection<int, LeaveRequestDay>
     */
    public function previewDateRange(LeaveRequest $leave): Collection
    {
        if (! Schema::hasTable('leave_request_days')) {
            return collect();
        }

        if (! in_array($leave->status, [LeaveRequest::PENDING_SUPERVISOR, LeaveRequest::PENDING_HR], true)) {
            return $this->syncDateRange($leave);
        }

        $leave->loadMissing('user');
        $existing = $leave->days()->get()->keyBy(fn (LeaveRequestDay $day): string => $day->leave_date->toDateString());
        $days = collect();

        foreach (CarbonPeriod::create($leave->start_date->toDateString(), $leave->end_date->toDateString()) as $date) {
            $dateString = $date->toDateString();
            $day = $existing->get($dateString)
                ?? new LeaveRequestDay(['leave_request_id' => $leave->id, 'leave_date' => $dateString]);

            if (! $day->exists || $this->isUndecidedDefault($leave, $day)) {
                [$treatment, $amount] = $this->defaultDecision($leave, $dateString);
                $day->treatment = $treatment;
                $day->deduction_amount = $amount;
            }

            $days->push($day);
        }

        return $days;
    }

    /**
     * Sinkronkan detail lalu potong saldo dari detail yang sama dalam satu transaksi.
     * Dipakai persetujuan otomatis (mis. final oleh atasan untuk pemohon HRD).
     */
    public function syncAndDeductAnnualLeave(LeaveRequest $leave): float
    {
        if (! Schema::hasTable('leave_request_days')) {
            return $this->leaveBalanceService->deductLeaveBalanceForLeave($leave);
        }

        return DB::transaction(function () use ($leave) {
            $days = $this->syncDateRange($leave);

            if (! $this->leaveBalanceService->isAnnualLeave($leave)) {
                return 0.0;
            }

            $total = round((float) $days->where('treatment', LeaveRequestDay::LEAVE_BALANCE)->sum('deduction_amount'), 2);

            return $this->leaveBalanceService->deductLeaveBalanceForLeave($leave, $total);
        });
    }

    /** Default sistem yang belum pernah diputuskan HR pada pengajuan yang masih pending. */
    private function isUndecidedDefault(LeaveRequest $leave, LeaveRequestDay $day): bool
    {
        return in_array($leave->status, [LeaveRequest::PENDING_SUPERVISOR, LeaveRequest::PENDING_HR], true)
            && $day->decided_at === null
            && in_array($day->treatment, [LeaveRequestDay::NONE, LeaveRequestDay::LEAVE_BALANCE], true);
    }

    /**
     * Simpan keputusan final HR dan kembalikan target total potong cuti.
     *
     * @param  array<string, string>  $decisions
     */
    public function saveDecisions(LeaveRequest $leave, array $decisions, int $actorId): float
    {
        if (! Schema::hasTable('leave_request_days')) {
            throw new RuntimeException('Penyimpanan perlakuan per tanggal belum tersedia.');
        }

        return DB::transaction(function () use ($leave, $decisions, $actorId) {
            $days = $this->syncDateRange($leave)->keyBy(
                fn (LeaveRequestDay $day): string => $day->leave_date->toDateString(),
            );

            $expectedDates = $days->keys()->sort()->values()->all();
            $submittedDates = collect(array_keys($decisions))->sort()->values()->all();

            if ($submittedDates !== $expectedDates) {
                throw ValidationException::withMessages([
                    'daily_treatments' => 'Pilihan perlakuan harus diisi untuk seluruh tanggal pengajuan.',
                ]);
            }

            $total = 0.0;
            foreach ($days as $date => $day) {
                [$treatment, $amount] = $this->parseDecision($decisions[$date]);

                $day->update([
                    'treatment' => $treatment,
                    'deduction_amount' => $amount,
                    'decided_by' => $actorId,
                    'decided_at' => now(),
                ]);

                if ($treatment === LeaveRequestDay::LEAVE_BALANCE) {
                    $total += $amount;
                }
            }

            return round($total, 2);
        });
    }

    /**
     * @return array{decisions: array<string, string>, total: float, uncovered_dates: array<int, string>}
     */
    public function automaticLeavePlan(LeaveRequest $leave, User $user): array
    {
        $remainingBalance = max(0.0, (float) $user->leave_balance);
        $decisions = [];
        $uncoveredDates = [];
        $total = 0.0;

        foreach (CarbonPeriod::create($leave->start_date, $leave->end_date) as $date) {
            $dateString = $date->toDateString();
            $amount = $this->leaveBalanceService->calculateEffectiveDaysForUser($user, $date, $date);

            if ($amount > 0 && $remainingBalance >= $amount) {
                $decisions[$dateString] = $amount === 0.5
                    ? 'LEAVE_BALANCE_0_5'
                    : 'LEAVE_BALANCE_1';
                $remainingBalance = round($remainingBalance - $amount, 2);
                $total += $amount;
            } else {
                $decisions[$dateString] = 'NONE';

                if ($amount > 0) {
                    $uncoveredDates[] = $dateString;
                }
            }
        }

        return [
            'decisions' => $decisions,
            'total' => round($total, 2),
            'uncovered_dates' => $uncoveredDates,
        ];
    }

    public function saveAutomaticLeaveDecisions(LeaveRequest $leave, int $actorId): float
    {
        return DB::transaction(function () use ($leave, $actorId) {
            $lockedUser = User::lockForUpdate()->findOrFail($leave->user_id);
            $plan = $this->automaticLeavePlan($leave, $lockedUser);

            return $this->saveDecisions($leave, $plan['decisions'], $actorId);
        });
    }

    /**
     * @return array{0: string, 1: float}
     */
    private function defaultDecision(LeaveRequest $leave, string $date): array
    {
        $type = $leave->type instanceof LeaveType ? $leave->type->value : (string) $leave->type;

        if ($type !== LeaveType::CUTI->value) {
            return [LeaveRequestDay::NONE, 0.0];
        }

        $amount = $this->leaveBalanceService->calculateEffectiveDaysForUser(
            $leave->user,
            $date,
            $date,
        );

        return $amount > 0
            ? [LeaveRequestDay::LEAVE_BALANCE, $amount]
            : [LeaveRequestDay::NONE, 0.0];
    }

    /**
     * Petakan keputusan lama tingkat-pengajuan ke detail tanggal saat pertama kali dibuka.
     * Hasil ini hanya jembatan kompatibilitas; setelah HR menyimpan pilihan, detail tanggal
     * menjadi sumber keputusan yang dipertahankan oleh sync berikutnya.
     *
     * @param  Collection<int, LeaveRequestDay>  $days
     */
    private function applyLegacyDecision(LeaveRequest $leave, Collection $days): void
    {
        $remainingDeduction = $this->leaveBalanceService->currentNetDeductionForLeave($leave);
        $hasMealAllowance = (bool) $leave->deduct_um;

        if ($remainingDeduction <= 0 && ! $hasMealAllowance) {
            return;
        }

        foreach ($days as $day) {
            $day->update([
                'treatment' => LeaveRequestDay::NONE,
                'deduction_amount' => 0,
            ]);
        }

        foreach ($days as $day) {
            if ($remainingDeduction <= 0) {
                break;
            }

            $amount = min(1.0, $remainingDeduction);
            $day->update([
                'treatment' => LeaveRequestDay::LEAVE_BALANCE,
                'deduction_amount' => $amount,
            ]);
            $remainingDeduction = round($remainingDeduction - $amount, 2);
        }

        if ($hasMealAllowance) {
            foreach ($days->where('treatment', LeaveRequestDay::NONE) as $day) {
                $day->update([
                    'treatment' => LeaveRequestDay::MEAL_ALLOWANCE,
                    'deduction_amount' => 0,
                ]);
            }
        }
    }

    /**
     * @return array{0: string, 1: float}
     */
    private function parseDecision(string $decision): array
    {
        return match ($decision) {
            'NONE' => [LeaveRequestDay::NONE, 0.0],
            'MEAL_ALLOWANCE' => [LeaveRequestDay::MEAL_ALLOWANCE, 0.0],
            'LEAVE_BALANCE_1' => [LeaveRequestDay::LEAVE_BALANCE, 1.0],
            'LEAVE_BALANCE_0_5' => [LeaveRequestDay::LEAVE_BALANCE, 0.5],
            default => throw ValidationException::withMessages([
                'daily_treatments' => 'Pilihan perlakuan tanggal tidak valid.',
            ]),
        };
    }
}
