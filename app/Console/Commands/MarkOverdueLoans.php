<?php

namespace App\Console\Commands;

use App\Enums\LoanStatus;
use App\Events\LoanMarkedOverdue;
use App\Models\Loan;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('loans:mark-overdue')]
#[Description('Flip Active/Extended loans past their due_at to the Overdue status and emit LoanMarkedOverdue.')]
class MarkOverdueLoans extends Command
{
    public function handle(): int
    {
        $now = now();
        $candidates = Loan::query()
            ->whereIn('status', [LoanStatus::Active, LoanStatus::Extended])
            ->where('due_at', '<', $now)
            ->cursor();

        $marked = 0;

        foreach ($candidates as $loan) {
            DB::transaction(function () use ($loan, &$marked): void {
                $fresh = Loan::query()
                    ->whereKey($loan->id)
                    ->lockForUpdate()
                    ->first();

                if (! $fresh || ! in_array($fresh->status, [LoanStatus::Active, LoanStatus::Extended], true)) {
                    return;
                }

                $fresh->update(['status' => LoanStatus::Overdue]);

                DB::afterCommit(fn () => LoanMarkedOverdue::dispatch($fresh));
                $marked++;
            });
        }

        $this->info("Marked {$marked} loan(s) as overdue.");

        return self::SUCCESS;
    }
}
