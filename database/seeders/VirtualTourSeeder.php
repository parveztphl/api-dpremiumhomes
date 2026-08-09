<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\VirtualTour;

class VirtualTourSeeder extends Seeder
{
    public function run(): void
    {
        $appUrl = config('app.url') ?: 'http://127.0.0.1:8000';

        $tours = [
            [
                'tag' => 'Virtual Tour',
                'status' => true,
                'title' => 'Condominium Project - The Premium Smart city',
                'description' => "Step inside Condominium without leaving your home. Our immersive 360° virtual tour lets you walk every corridor, lobby, and sky-terrace of this landmark smart city rising in the heart of Ashulia Model Town — Dhaka's most forward-looking urban address. Every detail, every finish, rendered true to life.",
                'image' => $appUrl . '/storage/virtual-tours/bannerSix.png',
                'btnLabel' => 'Virtual Tour',
                'link' => 'https://kuula.co/share/collection/7MXRz?logo=-1&info=0&fs=0&vr=1&zoom=1&thumbs=-1&inst=0',
                'reverse' => false,
            ],
            [
                'tag' => 'Virtual Tour',
                'status' => true,
                'title' => 'The Premium Royal City',
                'description' => "Step inside The Royal City without leaving your home. Our immersive 360° virtual tour lets you walk every corridor, lobby, and sky-terrace of this landmark smart city rising in the heart of Ashulia Model Town — Dhaka's most forward-looking urban address. Every detail, every finish, rendered true to life.",
                'image' => $appUrl . '/storage/virtual-tours/bannerSeven.png',
                'btnLabel' => 'Virtual Tour',
                'link' => 'https://kuula.co/share/collection/7MVzn?logo=-1&info=0&fs=0&vr=0&zoom=1&sd=1&thumbs=-1&inst=0',
                'reverse' => false,
            ],
        ];

        foreach ($tours as $tour) {
            VirtualTour::updateOrCreate(
                ['title' => $tour['title']],
                $tour
            );
        }

        $this->command->info("Seeded " . count($tours) . " virtual tours.");
    }
}
