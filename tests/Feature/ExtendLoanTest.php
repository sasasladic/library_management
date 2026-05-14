<?php

namespace Tests\Feature;

use App\Enums\LoanStatus;
use App\Events\LoanExtended;
use App\Models\Loan;
use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class ExtendLoanTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_loan_can_be_extended_once(): void
    {
        Event::fake([LoanExtended::class]);

        $member = Member::factory()->create();
        $loan = Loan::factory()->create([
            'member_id' => $member->id,
            'status' => LoanStatus::Active,
            'due_at' => now()->addDays(7),
        ]);

        $originalDueAt = $loan->due_at->copy();

        $response = $this->withHeader('X-Member-Key', $member->api_key)
            ->postJson("/api/members/{$member->id}/loans/{$loan->id}/extend");

        $response->assertOk()
            ->assertJsonPath('data.status', 'extended');

        $refreshed = $loan->fresh();
        $this->assertSame(LoanStatus::Extended, $refreshed->status);
        $this->assertNotNull($refreshed->extended_at);
        $this->assertTrue(
            $refreshed->due_at->equalTo($originalDueAt->copy()->addDays(14)),
            'Expected due_at to be 14 days after the original due date.',
        );

        Event::assertDispatched(LoanExtended::class);
    }

    public function test_already_extended_loan_cannot_be_extended_again(): void
    {
        $member = Member::factory()->create();
        $loan = Loan::factory()->extended()->create([
            'member_id' => $member->id,
        ]);

        $response = $this->withHeader('X-Member-Key', $member->api_key)
            ->postJson("/api/members/{$member->id}/loans/{$loan->id}/extend");

        $response->assertStatus(409);
    }

    public function test_returned_loan_cannot_be_extended(): void
    {
        $member = Member::factory()->create();
        $loan = Loan::factory()->returned()->create([
            'member_id' => $member->id,
        ]);

        $response = $this->withHeader('X-Member-Key', $member->api_key)
            ->postJson("/api/members/{$member->id}/loans/{$loan->id}/extend");

        $response->assertStatus(409);
    }
}
