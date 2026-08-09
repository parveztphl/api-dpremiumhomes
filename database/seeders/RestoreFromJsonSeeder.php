<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class RestoreFromJsonSeeder extends Seeder
{
    public function run(): void
    {
        $this->restoreReviews();
        $this->restoreBlogs();
    }

    private function restoreReviews(): void
    {
        // Only seed if table is empty
        if (DB::table('reviews')->count() > 0) {
            $this->command->info('Reviews table already has data — skipping.');
            return;
        }

        $path = storage_path('app/json/review.json');
        if (!File::exists($path)) {
            $this->command->warn('review.json not found — skipping reviews restore.');
            return;
        }

        $data = json_decode(File::get($path), true);
        $reviews = $data['review'] ?? $data['reviews'] ?? [];

        foreach ($reviews as $r) {
            DB::table('reviews')->insert([
                'id'        => $r['id'] ?? null,
                'name'      => $r['name'] ?? '',
                'role'      => $r['role'] ?? null,
                'rating'    => $r['rating'] ?? 5,
                'videoUrl'  => $r['videoUrl'] ?? null,
                'review'    => $r['review'] ?? null,
                'date'      => $r['date'] ?? null,
                'project'   => $r['project'] ?? null,
                'image'     => $r['image'] ?? null,
                'deleted_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->command->info('✅ Restored ' . count($reviews) . ' reviews from JSON.');
    }

    private function restoreBlogs(): void
    {
        // Only seed if table is empty
        if (DB::table('blogs')->count() > 0) {
            $this->command->info('Blogs table already has data — skipping.');
            return;
        }

        $path = storage_path('app/json/blog.json');
        if (!File::exists($path)) {
            $this->command->warn('blog.json not found — skipping blogs restore.');
            return;
        }

        $data = json_decode(File::get($path), true);
        $blogs = $data['blogs'] ?? $data['blog'] ?? [];

        foreach ($blogs as $b) {
            $image = $b['image'] ?? null;
            // Ensure full URL if stored as relative path
            if ($image && !str_starts_with($image, 'http')) {
                $image = rtrim(config('app.url'), '/') . '/' . ltrim($image, '/');
            }

            DB::table('blogs')->insert([
                'id'              => $b['id'] ?? null,
                'title'           => $b['title'] ?? '',
                'slug'            => $b['slug'] ?? '',
                'title2'          => $b['title2'] ?? null,
                'title3'          => $b['title3'] ?? null,
                'title4'          => $b['title4'] ?? null,
                'title5'          => $b['title5'] ?? null,
                'title6'          => $b['title6'] ?? null,
                'title7'          => $b['title7'] ?? null,
                'title8'          => $b['title8'] ?? null,
                'title9'          => $b['title9'] ?? null,
                'title10'         => $b['title10'] ?? null,
                'metaTitle'       => $b['metaTitle'] ?? null,
                'metaDescription' => $b['metaDescription'] ?? null,
                'category'        => $b['category'] ?? null,
                'author'          => $b['author'] ?? null,
                'date'            => $b['date'] ?? null,
                'image'           => $image,
                'excerpt'         => $b['excerpt'] ?? null,
                'excerpt2'        => $b['excerpt2'] ?? null,
                'excerpt3'        => $b['excerpt3'] ?? null,
                'excerpt4'        => $b['excerpt4'] ?? null,
                'excerpt5'        => $b['excerpt5'] ?? null,
                'excerpt6'        => $b['excerpt6'] ?? null,
                'excerpt7'        => $b['excerpt7'] ?? null,
                'excerpt8'        => $b['excerpt8'] ?? null,
                'excerpt9'        => $b['excerpt9'] ?? null,
                'excerpt10'       => $b['excerpt10'] ?? null,
                'comments'        => $b['comments'] ?? 0,
                'readTime'        => $b['readTime'] ?? null,
                'description'     => $b['description'] ?? null,
                'content'         => $b['content'] ?? null,
                'deleted_at'      => null,
                'created_at'      => now(),
                'updated_at'      => now(),
            ]);
        }

        $this->command->info('✅ Restored ' . count($blogs) . ' blogs from JSON.');
    }
}
