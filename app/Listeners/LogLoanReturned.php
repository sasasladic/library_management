<?php

namespace App\Listeners;

use App\Events\BookReturned;
use Illuminate\Support\Facades\Log;

class LogLoanReturned
{
    public function handle(BookReturned $event): void
    {
        Log::info('Book returned', [
            'loan_id' => $event->loan->id,
            'member_id' => $event->loan->member_id,
            'book_id' => $event->loan->book_id,
            'returned_at' => $event->loan->returned_at?->toIso8601String(),
        ]);
    }
}
