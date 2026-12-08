<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class AdminUsersTableSeeder extends Seeder
{

    /**
     * Auto generated seed file
     *
     * @return void
     */
    public function run()
    {
        

        \DB::table('admin_users')->delete();
        
        \DB::table('admin_users')->insert(array (
            0 => 
            array (
                'id' => 1,
                'name' => 'Admin',
                'email' => 'admin@premiumhomes.com',
                'password' => '$2y$12$uAcoWFtoSXyGv3BWsX9At.4yiqPJR/kcaeo81Xz7ar1nmPCbrCqXu',
                'remember_token' => NULL,
                'created_at' => '2026-06-16 09:41:23',
                'updated_at' => '2026-06-16 09:41:23',
            ),
        ));
        
        
    }
}