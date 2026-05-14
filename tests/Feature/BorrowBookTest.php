<?php

namespace Tests\Feature;

use App\Enums\LoanStatus;
use App\Events\BookBorrowed;
use App\Models\Book;
use App\Models\Loan;
use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class BorrowBookTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_can_borrow_an_available_book(): void
    {
        Event::fake([BookBorrowed::class]);

        $member = Member::factory()->create();
        $book = Book::factory()->create();

        $response = $this->withHeader('X-Member-Key', $member->api_key)
            ->postJson("/api/members/{$member->id}/loans", [
                'book_id' => $book->id,
            ]);

        $response->assertCreated()
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.book_id', $book->id)
            ->assertJsonPath('data.member_id', $member->id);

        $this->assertDatabaseHas('loans', [
            'book_id' => $book->id,
            'member_id' => $member->id,
            'status' => LoanStatus::Active->value,
        ]);

        Event::assertDispatched(BookBorrowed::class);
    }

    public function test_cannot_borrow_a_book_already_on_loan(): void
    {
        $book = Book::factory()->create();
        $alice = Member::factory()->create();
        $bob = Member::factory()->create();

        Loan::factory()->create([
            'book_id' => $book->id,
            'member_id' => $alice->id,
            'status' => LoanStatus::Active,
        ]);

        $response = $this->withHeader('X-Member-Key', $bob->api_key)
            ->postJson("/api/members/{$bob->id}/loans", [
                'book_id' => $book->id,
            ]);

        $response->assertStatus(409)
            ->assertJsonPath('message', 'Book is already on loan.');
    }

    public function test_missing_book_id_returns_validation_error(): void
    {
        $member = Member::factory()->create();

        $response = $this->withHeader('X-Member-Key', $member->api_key)
            ->postJson("/api/members/{$member->id}/loans", []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['book_id']);
    }

    public function test_request_without_member_key_is_rejected(): void
    {
        $member = Member::factory()->create();
        $book = Book::factory()->create();

        $response = $this->postJson("/api/members/{$member->id}/loans", [
            'book_id' => $book->id,
        ]);

        $response->assertStatus(401);
    }

    public function test_request_with_wrong_member_key_is_rejected(): void
    {
        $member = Member::factory()->create();
        $book = Book::factory()->create();

        $response = $this->withHeader('X-Member-Key', 'definitely-not-the-key')
            ->postJson("/api/members/{$member->id}/loans", [
                'book_id' => $book->id,
            ]);

        $response->assertStatus(401);
    }
}
