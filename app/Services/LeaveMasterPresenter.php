<?php

namespace App\Services;

use App\Models\LeaveBalanceTransaction;
use App\Models\LeaveRequest;
use App\Models\LeaveRequestDay;
use Illuminate\Support\Collection;

/**
 * Data tampilan Master Izin/Cuti HR: satu sumber untuk baris daftar dan modal ringkasan.
 * Hanya membaca relasi yang sudah dimuat (user, days, leaveBalanceTransactions, approver) dan tidak menulis apa pun.
 */
class LeaveMasterPresenter
{
    public function __construct(
        protected LeaveApprovalAssignmentService $approvalService,
    ) {}

    /**
     * @param  iterable<LeaveRequest>  $leaves
     * @return array<int, array{deductions: array<int, array{type: string, text: string}>, approval: ?string}>
     */
    public function present(iterable $leaves): array
    {
        return collect($leaves)->mapWithKeys(fn (LeaveRequest $leave): array => [
            $leave->id => [
                'deductions' => $this->deductions($leave),
                'approval' => $this->approval($leave),
            ],
        ])->all();
    }

    /**
     * Potong cuti hanya dari ledger pengajuan APPROVED; potong UM hanya keterangan tanggal.
     *
     * @return array<int, array{type: string, text: string}>
     */
    private function deductions(LeaveRequest $leave): array
    {
        $isApproved = $leave->status === LeaveRequest::STATUS_APPROVED;
        $isPending = in_array($leave->status, [LeaveRequest::PENDING_SUPERVISOR, LeaveRequest::PENDING_HR], true);

        if (! $isApproved && ! $isPending) {
            return [];
        }

        $rows = $leave->days;
        $result = [];

        if ($isApproved) {
            $net = round((float) $leave->leaveBalanceTransactions->sum(fn (LeaveBalanceTransaction $transaction): float => match ($transaction->transaction_type) {
                LeaveBalanceTransaction::DEDUCT, LeaveBalanceTransaction::ADJUSTMENT => (float) $transaction->amount,
                LeaveBalanceTransaction::REFUND => -(float) $transaction->amount,
                default => 0.0,
            }), 2);

            if ($net > 0) {
                $dates = $this->dates($rows
                    ->filter(fn (LeaveRequestDay $day): bool => $day->treatment === LeaveRequestDay::LEAVE_BALANCE && (float) $day->deduction_amount > 0)
                    ->pluck('leave_date'));
                $result[] = ['type' => 'leave', 'text' => 'Potong cuti '.$this->days($net).' hari'.$this->suffix($dates)];
            }
        }

        $mealDates = $rows->where('treatment', LeaveRequestDay::MEAL_ALLOWANCE)->pluck('leave_date');
        $mealPrefix = $isPending ? 'Estimasi potong UM' : 'Potong UM';
        if ($mealDates->isNotEmpty()) {
            $result[] = ['type' => 'meal-allowance', 'text' => $mealPrefix.$this->suffix($this->dates($mealDates))];
        } elseif ($rows->isEmpty() && $leave->deduct_um) {
            $result[] = ['type' => 'meal-allowance', 'text' => $mealPrefix];
        }

        return $result;
    }

    private function approval(LeaveRequest $leave): ?string
    {
        $initialApprover = $leave->status === LeaveRequest::PENDING_SUPERVISOR && $leave->user
            ? $this->approvalService->initialApproverFor($leave->user)
            : null;
        $processed = $leave->approver?->name
            ? $leave->approver->name.($leave->approved_at ? ' · '.$leave->approved_at->format('d/m/Y') : '')
            : null;

        return match ($leave->status) {
            LeaveRequest::PENDING_SUPERVISOR => $initialApprover ? 'Menunggu: '.$initialApprover->name : 'Menunggu HR',
            LeaveRequest::PENDING_HR => 'Menunggu HR',
            LeaveRequest::STATUS_APPROVED => $processed ? 'Disetujui oleh '.$processed : null,
            LeaveRequest::STATUS_REJECTED => $processed ? 'Ditolak oleh '.$processed : null,
            default => $processed ? 'Diproses oleh '.$processed : null,
        };
    }

    private function dates(Collection $dates): string
    {
        return $dates
            ->sortBy(fn ($date) => $date->toDateString())
            ->map(fn ($date) => $date->format('d/m/y'))
            ->values()
            ->implode(', ');
    }

    private function suffix(string $dates): string
    {
        return $dates !== '' ? ' · '.$dates : '';
    }

    private function days(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, ',', ''), '0'), ',');
    }
}
