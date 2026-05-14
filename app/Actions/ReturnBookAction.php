<?php

namespace App\Actions;

use App\Enums\LoanStatus;
use App\Events\BookReturned;
use App\Models\Loan;
use App\Services\LoanStateMachine;
use Illuminate\Support\Facades\DB;

class ReturnBookAction
{
    public function __construct(private readonly LoanStateMachine $stateMachine) {}

    public function execute(Loan $loan): Loan
    {
        return DB::transaction(function () use ($loan): Loan {
            $loan = Loan::query()
                ->whereKey($loan->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->stateMachine->assertCanTransition($loan->status, LoanStatus::Returned);

            $loan->update([
                'status' => LoanStatus::Returned,
                'returned_at' => now(),
            ]);

            DB::afterCommit(fn () => BookReturned::dispatch($loan));

            return $loan;
        });
    }
}
