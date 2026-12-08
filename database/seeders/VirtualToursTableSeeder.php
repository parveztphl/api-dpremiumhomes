<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class VirtualToursTableSeeder extends Seeder
{

    /**
     * Auto generated seed file
     *
     * @return void
     */
    public function run()
    {
        

        \DB::table('virtual_tours')->delete();
        
        \DB::table('virtual_tours')->insert(array (
            0 => 
            array (
                'id' => 1,
                'tag' => 'Virtual Tour',
                'status' => 1,
                'title' => 'Condominium Project - The Premium Smart city',
                'description' => 'Step inside Condominium without leaving your home. Our immersive 360° virtual tour lets you walk every corridor, lobby, and sky-terrace of this landmark smart city rising in the heart of Ashulia Model Town — Dhaka\'s most forward-looking urban address. Every detail, every finish, rendered true to life.',
                'image' => 'http://127.0.0.1:8000/storage/premium-homes-assets/TSBsyDmzfagKsNYjDeM8zSrK4UvnbHDFCr2Ue7pP.png',
                'btnLabel' => 'Virtual Tour',
                'link' => 'https://kuula.co/share/collection/7MXRz?logo=-1&info=0&fs=0&vr=1&zoom=1&thumbs=-1&inst=0',
                'reverse' => 0,
                'created_at' => '2026-06-16 09:41:24',
                'updated_at' => '2026-06-16 09:43:33',
            ),
            1 => 
            array (
                'id' => 2,
                'tag' => 'Virtual Tour',
                'status' => 1,
                'title' => 'The Premium Royal City',
                'description' => 'Step inside The Royal City without leaving your home. Our immersive 360° virtual tour lets you walk every corridor, lobby, and sky-terrace of this landmark smart city rising in the heart of Ashulia Model Town — Dhaka\'s most forward-looking urban address. Every detail, every finish, rendered true to life.',
                'image' => 'http://127.0.0.1:8000/storage/premium-homes-assets/IGUjU67baYN9feep4U5DOKxECtThysO9lXfOt2MK.png',
                'btnLabel' => 'Virtual Tour',
                'link' => 'https://kuula.co/share/collection/7MVzn?logo=-1&info=0&fs=0&vr=0&zoom=1&sd=1&thumbs=-1&inst=0',
                'reverse' => 0,
                'created_at' => '2026-06-16 09:41:24',
                'updated_at' => '2026-06-16 09:43:45',
            ),
        ));
        
        
    }
}