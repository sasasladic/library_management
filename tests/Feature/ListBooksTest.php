<?php

namespace Tests\Feature;

use App\Enums\LoanStatus;
use App\Models\Book;
use App\Models\Loan;
use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ListBooksTest extends TestCase
{
    use RefreshDatabase;

    public function test_books_list_exposes_availability(): void
    {
        $availableBook = Book::factory()->create(['title' => 'Available One']);
        $borrowedBook = Book::factory()->create(['title' => 'Borrowed One']);
        $member = Member::factory()->create();

        Loan::factory()->create([
            'book_id' => $borrowedBook->id,
            'member_id' => $member->id,
            'status' => LoanStatus::Active,
        ]);

        $response = $this->getJson('/api/books');

        $response->assertOk();

        $byId = collect($response->json('data'))->keyBy('id');
        $this->assertTrue($byId[$availableBook->id]['available']);
        $this->assertFalse($byId[$borrowedBook->id]['available']);
    }

    public function test_books_listing_is_paginated(): void
    {
        Book::factory()->count(55)->create();

        $response = $this->getJson('/api/books');

        $response->assertOk()
            ->assertJsonStructure([
                'data',
                'links' => ['first', 'last', 'prev', 'next'],
                'meta' => ['current_page', 'per_page', 'total', 'last_page'],
            ])
            ->assertJsonPath('meta.per_page', 50)
            ->assertJsonCount(50, 'data');
    }

    public function test_books_listing_does_not_run_n_plus_one_queries(): void
    {
        $member = Member::factory()->create();
        $books = Book::factory()->count(10)->create();

        Loan::factory()->create([
            'book_id' => $books->first()->id,
            'member_id' => $member->id,
            'status' => LoanStatus::Active,
        ]);

        DB::enableQueryLog();

        $this->getJson('/api/books')->assertOk();

        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $this->assertLessThanOrEqual(
            3,
            count($queries),
            'GET /api/books should issue a constant number of queries, not one-per-book. Got: '.count($queries),
        );
    }
}
