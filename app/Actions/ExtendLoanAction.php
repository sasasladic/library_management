<?php

namespace App\Actions;

use App\Enums\LoanStatus;
use App\Events\LoanExtended;
use App\Models\Loan;
use App\Services\LoanStateMachine;
use Illuminate\Support\Facades\DB;

/**
 * Extend a loan by another 14 days. Allowed only from Active. Once extended
 * a loan stays in the Extended state until returned or marked overdue; a
 * second extension request is therefore rejected by the state machine.
 */
class ExtendLoanAction
{
    public function __construct(private readonly LoanStateMachine $stateMachine) {}

    public function execute(Loan $loan): Loan
    {
        return DB::transaction(function () use ($loan): Loan {
            $loan = Loan::query()
                ->whereKey($loan->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->stateMachine->assertCanTransition($loan->status, LoanStatus::Extended);

            $now = now();

            $loan->update([
                'status' => LoanStatus::Extended,
                'extended_at' => $now,
                'due_at' => $loan->due_at->copy()->addDays(14),
            ]);

            DB::afterCommit(fn () => LoanExtended::dispatch($loan));

            return $loan;
        });
    }
}
