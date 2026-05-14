<?php

namespace Tests\Feature;

use App\Actions\BorrowBookAction;
use App\Exceptions\DomainException;
use App\Models\Book;
use App\Models\Loan;
use App\Models\Member;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Proves the pessimistic lock in BorrowBookAction actually serializes concurrent
 * borrows of the same book.
 *
 * We use real OS-level concurrency via pcntl_fork: two child processes each call
 * the BorrowBookAction for the same book at the same time. Exactly one must
 * succeed and exactly one must fail with our DomainException. Because each fork
 * gets its own DB connection (forks re-establish PDO handles), the InnoDB row
 * lock is the only mechanism that can serialize them.
 *
 * Uses DatabaseMigrations (not RefreshDatabase) because RefreshDatabase wraps
 * the test method in a transaction that child processes cannot see.
 */
class ConcurrencyTest extends TestCase
{
    use DatabaseMigrations;

    public function test_only_one_concurrent_borrow_succeeds(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            $this->markTestSkipped('Concurrency test requires MySQL.');
        }

        if (! function_exists('pcntl_fork')) {
            $this->markTestSkipped('pcntl extension not available.');
        }

        $book = Book::factory()->create();
        $alice = Member::factory()->create();
        $bob = Member::factory()->create();

        // Disconnect so each forked child gets its own fresh PDO connection.
        DB::disconnect();

        $resultsFile = tempnam(sys_get_temp_dir(), 'concurrency-');

        $children = [];
        foreach ([$alice->id, $bob->id] as $memberId) {
            $pid = pcntl_fork();

            if ($pid === -1) {
                $this->fail('pcntl_fork failed');
            }

            if ($pid === 0) {
                // Child: small delay so both arrive at the lock around the same time.
                usleep(50_000);
                try {
                    $member = Member::query()->findOrFail($memberId);
                    app(BorrowBookAction::class)->execute($member, $book->id);
                    file_put_contents($resultsFile, "ok:{$memberId}\n", FILE_APPEND);
                } catch (DomainException $e) {
                    file_put_contents($resultsFile, "conflict:{$memberId}\n", FILE_APPEND);
                } catch (\Throwable $e) {
                    file_put_contents($resultsFile, "error:{$memberId}:{$e->getMessage()}\n", FILE_APPEND);
                }
                exit(0);
            }

            $children[] = $pid;
        }

        foreach ($children as $pid) {
            pcntl_waitpid($pid, $status);
        }

        $output = file_get_contents($resultsFile);
        @unlink($resultsFile);

        $lines = array_filter(explode("\n", trim($output)));
        $oks = array_filter($lines, fn ($l) => str_starts_with($l, 'ok:'));
        $conflicts = array_filter($lines, fn ($l) => str_starts_with($l, 'conflict:'));

        $this->assertCount(1, $oks, 'Expected exactly one successful borrow, got: '.implode(', ', $lines));
        $this->assertCount(1, $conflicts, 'Expected exactly one conflict, got: '.implode(', ', $lines));
        $this->assertSame(1, Loan::query()->where('book_id', $book->id)->count());
    }

    public function test_action_throws_409_on_already_borrowed_book(): void
    {
        $book = Book::factory()->create();
        $alice = Member::factory()->create();
        $bob = Member::factory()->create();

        app(BorrowBookAction::class)->execute($alice, $book->id);

        $this->expectException(DomainException::class);
        app(BorrowBookAction::class)->execute($bob, $book->id);
    }
}
