<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Member;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $members = [
            ['name' => 'Alice Reader', 'email' => 'alice@example.com', 'api_key' => str_pad('alicekey', 64, '0')],
            ['name' => 'Bob Bookworm', 'email' => 'bob@example.com', 'api_key' => str_pad('bobkey', 64, '0')],
            ['name' => 'Carol Page', 'email' => 'carol@example.com', 'api_key' => str_pad('carolkey', 64, '0')],
        ];

        foreach ($members as $member) {
            Member::query()->create($member);
        }

        Member::factory()->count(2)->create();

        Book::factory()->count(20)->create();
    }
}
