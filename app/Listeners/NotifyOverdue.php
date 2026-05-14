<?php

namespace App\Listeners;

use App\Events\LoanMarkedOverdue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

class NotifyOverdue implements ShouldQueue
{
    public function handle(LoanMarkedOverdue $event): void
    {
        Log::warning('Overdue notification queued', [
            'loan_id' => $event->loan->id,
            'member_id' => $event->loan->member_id,
            'book_id' => $event->loan->book_id,
            'due_at' => $event->loan->due_at?->toIso8601String(),
        ]);
    }
}
