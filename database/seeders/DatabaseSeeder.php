<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);
        $this->call(UsersTableSeeder::class);
        $this->call(AdminUsersTableSeeder::class);
        $this->call(AuctionsTableSeeder::class);
        $this->call(BidsTableSeeder::class);
        $this->call(BlogsTableSeeder::class);
        $this->call(BrochureLeadsTableSeeder::class);
        $this->call(FaqsTableSeeder::class);
        $this->call(ProgressTableSeeder::class);
        $this->call(ReviewsTableSeeder::class);
        $this->call(SlidersTableSeeder::class);
        $this->call(VirtualToursTableSeeder::class);
    }
}
