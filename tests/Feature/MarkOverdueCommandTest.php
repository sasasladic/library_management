<?php

namespace Tests\Feature;

use App\Enums\LoanStatus;
use App\Events\LoanMarkedOverdue;
use App\Models\Loan;
use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class MarkOverdueCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_marks_past_due_loans_overdue_and_emits_event(): void
    {
        Event::fake([LoanMarkedOverdue::class]);

        $member = Member::factory()->create();

        $past = Loan::factory()->create([
            'member_id' => $member->id,
            'status' => LoanStatus::Active,
            'borrowed_at' => now()->subDays(30),
            'due_at' => now()->subDays(2),
        ]);

        $stillOnTime = Loan::factory()->create([
            'member_id' => $member->id,
            'status' => LoanStatus::Active,
            'due_at' => now()->addDays(3),
        ]);

        $this->artisan('loans:mark-overdue')->assertSuccessful();

        $this->assertSame(LoanStatus::Overdue, $past->fresh()->status);
        $this->assertSame(LoanStatus::Active, $stillOnTime->fresh()->status);

        Event::assertDispatchedTimes(LoanMarkedOverdue::class, 1);
    }

    public function test_extended_loans_past_due_are_marked_overdue(): void
    {
        $member = Member::factory()->create();
        $loan = Loan::factory()->extended()->create([
            'member_id' => $member->id,
            'due_at' => now()->subDay(),
        ]);

        $this->artisan('loans:mark-overdue')->assertSuccessful();

        $this->assertSame(LoanStatus::Overdue, $loan->fresh()->status);
    }
}
