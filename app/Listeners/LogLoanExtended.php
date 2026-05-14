<?php

namespace App\Listeners;

use App\Events\LoanExtended;
use Illuminate\Support\Facades\Log;

class LogLoanExtended
{
    public function handle(LoanExtended $event): void
    {
        Log::info('Loan extended', [
            'loan_id' => $event->loan->id,
            'member_id' => $event->loan->member_id,
            'book_id' => $event->loan->book_id,
            'new_due_at' => $event->loan->due_at?->toIso8601String(),
        ]);
    }
}
