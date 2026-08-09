<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class ReviewsTableSeeder extends Seeder
{

    /**
     * Auto generated seed file
     *
     * @return void
     */
    public function run()
    {
        

        \DB::table('reviews')->delete();
        
        \DB::table('reviews')->insert(array (
            0 => 
            array (
                'id' => 1,
                'name' => 'Rj Kibria ',
                'role' => 'Business Owner',
                'rating' => 5,
                'videoUrl' => 'https://www.youtube.com/embed/qM5_UKR-vzk',
                'review' => 'The professionalism and transparency throughout the entire process was impressive. Premium Homes truly lives up to its name.',
                'date' => 'December 2023',
                'project' => 'The Premium Floral Haven',
                'created_at' => '2026-06-16 09:41:24',
                'updated_at' => '2026-06-16 09:41:24',
                'image' => NULL,
                'deleted_at' => NULL,
            ),
            1 => 
            array (
                'id' => 2,
                'name' => 'Md. Chowdhury',
                'role' => 'Property Investor',
                'rating' => 5,
                'videoUrl' => 'https://www.youtube.com/embed/k0a-Wvr-S10?si=O6-56ynjC2P06twC',
                'review' => 'The Premium Homes exceeded all our expectations. The quality of construction and attention to detail is remarkable. Our family couldn\'t be happier!',
                'date' => 'March 2024',
                'project' => 'The Premium Green Valley',
                'created_at' => '2026-06-16 09:41:24',
                'updated_at' => '2026-06-16 09:41:24',
                'image' => NULL,
                'deleted_at' => NULL,
            ),
        ));
        
        
    }
}