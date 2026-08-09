<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class BidsTableSeeder extends Seeder
{

    /**
     * Auto generated seed file
     *
     * @return void
     */
    public function run()
    {
        

        \DB::table('bids')->delete();
        
        \DB::table('bids')->insert(array (
            0 => 
            array (
                'id' => 47,
                'auction_id' => 12,
                'user_id' => 5,
                'user_name' => 'Muhammad Luthfur Rahman',
                'user_email' => 'tphr2a@dpremiumhomes.com',
                'amount' => '1647000.00',
                'created_at' => '2026-06-16 11:48:53',
                'updated_at' => '2026-06-16 11:48:53',
            ),
        ));
        
        
    }
}