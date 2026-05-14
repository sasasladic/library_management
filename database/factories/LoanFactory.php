<?php

namespace Database\Factories;

use App\Enums\LoanStatus;
use App\Models\Book;
use App\Models\Loan;
use App\Models\Member;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Loan>
 */
class LoanFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $borrowedAt = now();

        return [
            'book_id' => Book::factory(),
            'member_id' => Member::factory(),
            'status' => LoanStatus::Active,
            'borrowed_at' => $borrowedAt,
            'due_at' => (clone $borrowedAt)->addDays(14),
            'returned_at' => null,
            'extended_at' => null,
        ];
    }

    public function extended(): static
    {
        return $this->state(fn () => [
            'status' => LoanStatus::Extended,
            'extended_at' => now(),
            'due_at' => now()->addDays(14),
        ]);
    }

    public function returned(): static
    {
        return $this->state(fn () => [
            'status' => LoanStatus::Returned,
            'returned_at' => now(),
        ]);
    }

    public function overdue(): static
    {
        return $this->state(fn () => [
            'status' => LoanStatus::Overdue,
            'borrowed_at' => now()->subDays(30),
            'due_at' => now()->subDays(16),
        ]);
    }
}
