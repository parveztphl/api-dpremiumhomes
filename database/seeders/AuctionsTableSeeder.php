<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class AuctionsTableSeeder extends Seeder
{

    /**
     * Auto generated seed file
     *
     * @return void
     */
    public function run()
    {
        

        \DB::table('auctions')->delete();
        
        \DB::table('auctions')->insert(array (
            0 => 
            array (
                'id' => 12,
                'user_id' => 1,
                'user_email' => 'tpgv1a@dpremiumhomes.com',
                'user_name' => 'Md Sumon Ahmed',
                'property_name' => 'The Premium Green Valley',
                'property_slug' => 'the-premium-green-valley',
                'property_image' => 'https://api.dpremiumhomes.com/assets/Property/gvProp3.png',
                'location' => 'Ashulia Model Town',
                'beds' => 2,
                'size' => 1565,
                'type' => 'Pre Construction',
                'flat_no' => '1A',
                'paid_amount' => '1646667.00',
                'starting_bid' => '1647000.00',
                'reserve_price' => '1000000000.00',
                'duration_days' => 7,
                'start_date' => '2026-06-16',
                'end_date' => '2026-06-23',
                'status' => 'active',
                'winner_user_id' => NULL,
                'winner_user_name' => NULL,
                'winner_user_email' => NULL,
                'winning_bid' => NULL,
                'platform_fee_percent' => '5.00',
                'created_at' => '2026-06-16 11:25:53',
                'updated_at' => '2026-06-16 11:25:53',
                'deleted_at' => NULL,
            ),
            1 => 
            array (
                'id' => 13,
                'user_id' => 5,
                'user_email' => 'tphr2a@dpremiumhomes.com',
                'user_name' => 'Muhammad Luthfur Rahman',
                'property_name' => 'The Premium Harmony Residence',
                'property_slug' => 'the-premium-harmony-residence',
                'property_image' => 'https://api.dpremiumhomes.com/assets/Property/hgProp1.png',
                'location' => 'Ashulia Model Town',
                'beds' => 2,
                'size' => 1630,
                'type' => 'Pre Construction',
                'flat_no' => '2A',
                'paid_amount' => '1700000.00',
                'starting_bid' => '1700000.00',
                'reserve_price' => '1000000000.00',
                'duration_days' => 7,
                'start_date' => '2026-06-16',
                'end_date' => '2026-06-23',
                'status' => 'cancelled',
                'winner_user_id' => NULL,
                'winner_user_name' => NULL,
                'winner_user_email' => NULL,
                'winning_bid' => NULL,
                'platform_fee_percent' => '5.00',
                'created_at' => '2026-06-16 11:26:55',
                'updated_at' => '2026-06-16 11:47:14',
                'deleted_at' => NULL,
            ),
        ));
        
        
    }
}