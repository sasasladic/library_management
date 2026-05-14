<?php

namespace Tests\Feature;

use App\Enums\LoanStatus;
use App\Models\Loan;
use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListLoansTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_can_list_their_loans(): void
    {
        $member = Member::factory()->create();
        Loan::factory()->count(2)->create(['member_id' => $member->id, 'status' => LoanStatus::Active]);
        Loan::factory()->returned()->create(['member_id' => $member->id]);
        Loan::factory()->create(['status' => LoanStatus::Active]); // other member's loan

        $response = $this->withHeader('X-Member-Key', $member->api_key)
            ->getJson("/api/members/{$member->id}/loans");

        $response->assertOk()
            ->assertJsonCount(3, 'data');
    }

    public function test_loans_can_be_filtered_by_status(): void
    {
        $member = Member::factory()->create();
        Loan::factory()->count(2)->create(['member_id' => $member->id, 'status' => LoanStatus::Active]);
        Loan::factory()->returned()->create(['member_id' => $member->id]);

        $response = $this->withHeader('X-Member-Key', $member->api_key)
            ->getJson("/api/members/{$member->id}/loans?status=active");

        $response->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.status', 'active');
    }

    public function test_invalid_status_filter_is_rejected(): void
    {
        $member = Member::factory()->create();

        $response = $this->withHeader('X-Member-Key', $member->api_key)
            ->getJson("/api/members/{$member->id}/loans?status=bogus");

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['status']);
    }
}
