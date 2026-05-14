<?php

namespace App\Actions;

use App\Enums\LoanStatus;
use App\Events\BookBorrowed;
use App\Exceptions\DomainException;
use App\Models\Book;
use App\Models\Loan;
use App\Models\Member;
use Illuminate\Support\Facades\DB;

/**
 * Lend a book to a member.
 *
 * Concurrency contract: the entire check + write happens inside a single
 * DB transaction with a row-level lock (SELECT ... FOR UPDATE) on the book.
 * A second concurrent borrow of the same book blocks on the lock until the
 * first transaction commits, then sees the active loan and is rejected with
 * a 409. This is the answer to "what stops two members borrowing the same
 * book at the same time".
 *
 * The BookBorrowed event is dispatched via DB::afterCommit() so that listeners
 * (especially queued ones that read the loan back from the DB) never observe
 * an uncommitted row.
 */
class BorrowBookAction
{
    public function execute(Member $member, int $bookId): Loan
    {
        return DB::transaction(function () use ($member, $bookId): Loan {
            $book = Book::query()
                ->whereKey($bookId)
                ->lockForUpdate()
                ->first();

            if (! $book) {
                throw new DomainException('Book not found.', 404);
            }

            $hasActiveLoan = Loan::query()
                ->where('book_id', $book->id)
                ->whereIn('status', LoanStatus::onLoan())
                ->lockForUpdate()
                ->exists();

            if ($hasActiveLoan) {
                throw new DomainException('Book is already on loan.', 409);
            }

            $now = now();

            $loan = Loan::query()->create([
                'book_id' => $book->id,
                'member_id' => $member->id,
                'status' => LoanStatus::Active,
                'borrowed_at' => $now,
                'due_at' => $now->copy()->addDays(14),
            ]);

            DB::afterCommit(fn () => BookBorrowed::dispatch($loan));

            return $loan;
        });
    }
}
