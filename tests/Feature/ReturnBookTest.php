<?php

namespace Tests\Feature;

use App\Enums\LoanStatus;
use App\Events\BookReturned;
use App\Models\Book;
use App\Models\Loan;
use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class ReturnBookTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_can_return_an_active_loan(): void
    {
        Event::fake([BookReturned::class]);

        $member = Member::factory()->create();
        $book = Book::factory()->create();
        $loan = Loan::factory()->create([
            'book_id' => $book->id,
            'member_id' => $member->id,
            'status' => LoanStatus::Active,
        ]);

        $response = $this->withHeader('X-Member-Key', $member->api_key)
            ->postJson("/api/members/{$member->id}/loans/{$loan->id}/return");

        $response->assertOk()
            ->assertJsonPath('data.status', 'returned');

        $this->assertDatabaseHas('loans', [
            'id' => $loan->id,
            'status' => LoanStatus::Returned->value,
        ]);
        $this->assertNotNull($loan->fresh()->returned_at);

        Event::assertDispatched(BookReturned::class);
    }

    public function test_returning_an_already_returned_loan_fails(): void
    {
        $member = Member::factory()->create();
        $loan = Loan::factory()->returned()->create([
            'member_id' => $member->id,
        ]);

        $response = $this->withHeader('X-Member-Key', $member->api_key)
            ->postJson("/api/members/{$member->id}/loans/{$loan->id}/return");

        $response->assertStatus(409);
    }

    public function test_overdue_loan_can_be_returned(): void
    {
        $member = Member::factory()->create();
        $loan = Loan::factory()->overdue()->create([
            'member_id' => $member->id,
        ]);

        $response = $this->withHeader('X-Member-Key', $member->api_key)
            ->postJson("/api/members/{$member->id}/loans/{$loan->id}/return");

        $response->assertOk()
            ->assertJsonPath('data.status', 'returned');
    }

    public function test_cannot_return_another_members_loan(): void
    {
        $alice = Member::factory()->create();
        $bob = Member::factory()->create();
        $loan = Loan::factory()->create([
            'member_id' => $alice->id,
            'status' => LoanStatus::Active,
        ]);

        $response = $this->withHeader('X-Member-Key', $bob->api_key)
            ->postJson("/api/members/{$bob->id}/loans/{$loan->id}/return");

        $response->assertStatus(404);
    }
}
