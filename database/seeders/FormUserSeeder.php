<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class FormUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        \App\Models\FormUser::create([
            'name' => 'Form Admin',
            'email' => 'form@admin.com',
            'password' => \Illuminate\Support\Facades\Hash::make('password'),
            'role' => 'form_creator',
        ]);
    }
}
