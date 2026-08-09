<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class SlidersTableSeeder extends Seeder
{

    /**
     * Auto generated seed file
     *
     * @return void
     */
    public function run()
    {
        

        \DB::table('sliders')->delete();
        
        \DB::table('sliders')->insert(array (
            0 => 
            array (
                'id' => 1,
                'type' => 'video',
                'title' => NULL,
                'subtitle' => NULL,
                'image' => NULL,
                'video' => 'https://res.cloudinary.com/dc2z5xfu0/video/upload/Drone_Shoot_Video_Generation_xxrjrq.mp4',
                'link' => NULL,
                'created_at' => '2026-06-16 09:41:23',
                'updated_at' => '2026-06-16 09:41:23',
            ),
            1 => 
            array (
                'id' => 2,
                'type' => 'image',
                'title' => 'THE PREMIUM SMART CITY',
                'subtitle' => 'Premium Living Await You',
                'image' => 'http://127.0.0.1:8000/assets/Slide-images/slideThree.png',
                'video' => NULL,
                'link' => NULL,
                'created_at' => '2026-06-16 09:41:23',
                'updated_at' => '2026-06-16 09:41:23',
            ),
            2 => 
            array (
                'id' => 3,
                'type' => 'image',
                'title' => 'THE PREMIUM ROYAL CITY',
                'subtitle' => 'Modern Urban Living',
                'image' => 'http://127.0.0.1:8000/assets/Slide-images/slideSeven.png',
                'video' => NULL,
                'link' => NULL,
                'created_at' => '2026-06-16 09:41:23',
                'updated_at' => '2026-06-16 09:41:23',
            ),
            3 => 
            array (
                'id' => 4,
                'type' => 'image',
                'title' => 'ASHULIA MODEL TOWN',
                'subtitle' => 'Your Dream Home',
                'image' => 'http://127.0.0.1:8000/assets/Slide-images/slideOne.png',
                'video' => NULL,
                'link' => NULL,
                'created_at' => '2026-06-16 09:41:23',
                'updated_at' => '2026-06-16 09:41:23',
            ),
            4 => 
            array (
                'id' => 5,
                'type' => 'image',
                'title' => 'MODERN LIVING',
                'subtitle' => 'Contemporary Lifestyle',
                'image' => 'http://127.0.0.1:8000/assets/Slide-images/slideFour.png',
                'video' => NULL,
                'link' => NULL,
                'created_at' => '2026-06-16 09:41:23',
                'updated_at' => '2026-06-16 09:41:23',
            ),
        ));
        
        
    }
}