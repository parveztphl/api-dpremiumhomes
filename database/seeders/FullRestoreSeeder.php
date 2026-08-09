<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;

class FullRestoreSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedAdmin();
        $this->seedSliders();
        $this->call(BlogSeeder::class);
        $this->call(RestoreFromJsonSeeder::class);
        $this->call(VirtualTourSeeder::class);
    }

    private function seedAdmin(): void
    {
        DB::table('admin_users')->updateOrInsert(
            ['email' => 'admin@premiumhomes.com'],
            [
                'name' => 'Admin',
                'password' => Hash::make('admin123'),
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
        $this->command->info('✅ Admin user seeded (admin@premiumhomes.com / admin123)');
    }

    private function seedSliders(): void
    {
        $path = storage_path('app/json/slider.json');
        if (!File::exists($path)) {
            $this->command->warn('slider.json not found — skipping.');
            return;
        }

        $data = json_decode(File::get($path), true);
        $slides = $data['slides'] ?? [];
        $appUrl = rtrim(config('app.url'), '/');

        foreach ($slides as $slide) {
            $image = $slide['image'] ?? null;
            $video = $slide['video'] ?? null;

            // Fix relative image paths
            if ($image && !str_starts_with($image, 'http')) {
                $image = $appUrl . '/' . ltrim($image, '/');
            }

            DB::table('sliders')->insert([
                'title'      => $slide['title'] ?? null,
                'subtitle'   => $slide['subtitle'] ?? null,
                'image'      => $image,
                'video'      => $video,
                'type'       => $slide['type'] ?? 'image',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->command->info('✅ Seeded ' . count($slides) . ' sliders from slider.json');
    }
}
