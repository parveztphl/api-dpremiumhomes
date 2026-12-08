<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use App\Models\Blog;

class BlogSeeder extends Seeder
{
    public function run(): void
    {
        $path = storage_path('app/json/data.json');
        if (!File::exists($path)) {
            $this->command->error("JSON file not found at: {$path}");
            return;
        }

        $data = json_decode(File::get($path), true);
        $allBlogs = $data['allBlogs'] ?? [];

        foreach ($allBlogs as $blog) {
            $date = null;
            if (!empty($blog['date'])) {
                $parsedDate = strtotime($blog['date']);
                if ($parsedDate !== false) {
                    $date = date('Y-m-d', $parsedDate);
                }
            }

            Blog::updateOrCreate(
                ['slug' => trim($blog['slug'] ?? uniqid())],
                [
                    'title'           => $blog['title'] ?? null,
                    'title2'          => $blog['title2'] ?? null,
                    'title3'          => $blog['title3'] ?? null,
                    'title4'          => $blog['title4'] ?? null,
                    'title5'          => $blog['title5'] ?? null,
                    'title6'          => $blog['title6'] ?? null,
                    'title7'          => $blog['title7'] ?? null,
                    'title8'          => $blog['title8'] ?? null,
                    'title9'          => $blog['title9'] ?? null,
                    'title10'         => $blog['title10'] ?? null,
                    'metaTitle'       => $blog['metaTitle'] ?? null,
                    'metaDescription' => $blog['metaDescription'] ?? null,
                    'category'        => $blog['category'] ?? null,
                    'author'          => $blog['author'] ?? null,
                    'date'            => $date,
                    'image'           => $blog['image'] ?? null,
                    'excerpt'         => $blog['excerpt'] ?? null,
                    'excerpt2'        => $blog['excerpt2'] ?? null,
                    'excerpt3'        => $blog['excerpt3'] ?? null,
                    'excerpt4'        => $blog['excerpt4'] ?? null,
                    'excerpt5'        => $blog['excerpt5'] ?? null,
                    'excerpt6'        => $blog['excerpt6'] ?? null,
                    'excerpt7'        => $blog['excerpt7'] ?? null,
                    'excerpt8'        => $blog['excerpt8'] ?? null,
                    'excerpt9'        => $blog['excerpt9'] ?? null,
                    'excerpt10'       => $blog['excerpt10'] ?? null,
                    'comments'        => $blog['comments'] ?? 0,
                    'readTime'        => $blog['readTime'] ?? null,
                    'description'     => $blog['description'] ?? null,
                    'content'         => $blog['content'] ?? null,
                ]
            );
        }

        $this->command->info("Seeded " . count($allBlogs) . " blogs from data.json");
    }
}
