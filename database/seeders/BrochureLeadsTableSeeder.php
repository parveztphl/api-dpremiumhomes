<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class BrochureLeadsTableSeeder extends Seeder
{

    /**
     * Auto generated seed file
     *
     * @return void
     */
    public function run()
    {
        

        \DB::table('brochure_leads')->delete();
        
        \DB::table('brochure_leads')->insert(array (
            0 => 
            array (
                'id' => 1,
                'name' => 't',
                'email' => 't@t.com',
                'phone' => '12345678901',
                'property_id' => NULL,
                'is_exported' => 1,
                'created_at' => '2026-06-17 11:39:08',
                'updated_at' => '2026-06-17 12:07:42',
            ),
            1 => 
            array (
                'id' => 2,
                'name' => 'The Legacy Residence',
                'email' => 'management@gmail.com',
                'phone' => '01944667441',
                'property_id' => '5',
                'is_exported' => 1,
                'created_at' => '2026-06-17 11:40:43',
                'updated_at' => '2026-06-17 12:07:42',
            ),
            2 => 
            array (
                'id' => 3,
                'name' => 'Nahian',
                'email' => 'management@gmail.com',
                'phone' => '+880 1712-34',
                'property_id' => '5',
                'is_exported' => 1,
                'created_at' => '2026-06-17 11:43:12',
                'updated_at' => '2026-06-17 12:07:42',
            ),
            3 => 
            array (
                'id' => 4,
                'name' => 'ADSasd',
                'email' => 'management@gmail.com',
                'phone' => '01944667441',
                'property_id' => '9',
                'is_exported' => 1,
                'created_at' => '2026-06-17 11:57:03',
                'updated_at' => '2026-06-17 12:07:42',
            ),
            4 => 
            array (
                'id' => 5,
                'name' => 'ADSasd76575',
                'email' => 'management@gmail.com',
                'phone' => '01944667441',
                'property_id' => '9',
                'is_exported' => 1,
                'created_at' => '2026-06-17 12:11:00',
                'updated_at' => '2026-06-17 12:14:27',
            ),
            5 => 
            array (
                'id' => 6,
                'name' => 'The Legacy Residence',
                'email' => 'management@gmail.com',
                'phone' => '01234567892',
                'property_id' => '9',
                'is_exported' => 0,
                'created_at' => '2026-06-17 12:25:33',
                'updated_at' => '2026-06-17 12:25:33',
            ),
            6 => 
            array (
                'id' => 7,
                'name' => 'The Legacy Residence',
                'email' => 'abcd@gmail.com',
                'phone' => '01944667441',
                'property_id' => '19',
                'is_exported' => 0,
                'created_at' => '2026-06-18 05:09:52',
                'updated_at' => '2026-06-18 05:09:52',
            ),
        ));
        
        
    }
}