<?php

namespace App\Listeners;

use App\Events\BookBorrowed;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

class SendBorrowConfirmation implements ShouldQueue
{
    public function handle(BookBorrowed $event): void
    {
        $loan = $event->loan;

        Log::info('Borrow confirmation queued', [
            'loan_id' => $loan->id,
            'member_id' => $loan->member_id,
            'book_id' => $loan->book_id,
            'due_at' => $loan->due_at?->toIso8601String(),
        ]);
    }
}
