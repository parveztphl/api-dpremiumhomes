<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class FaqsTableSeeder extends Seeder
{

    /**
     * Auto generated seed file
     *
     * @return void
     */
    public function run()
    {
        

        \DB::table('faqs')->delete();
        
        \DB::table('faqs')->insert(array (
            0 => 
            array (
                'id' => 1,
                'category' => 'General',
                'question' => 'What kind of properties does Premium Homes Ltd. develop?',
                'answer' => 'We develop residential apartments and land-based projects.',
                'created_at' => '2026-06-17 11:05:45',
                'updated_at' => '2026-06-17 11:05:45',
            ),
            1 => 
            array (
                'id' => 2,
                'category' => 'General',
                'question' => 'Where are your current projects located?',
                'answer' => 'Our current projects are located in prime locations across Dhaka, including Ashulia, Bashundhara, Gulshan, and Uttara areas.',
                'created_at' => '2026-06-17 11:05:45',
                'updated_at' => '2026-06-17 11:05:45',
            ),
            2 => 
            array (
                'id' => 3,
                'category' => 'General',
                'question' => 'How long has Premium Homes been in business?',
                'answer' => 'Premium Homes Ltd. has been serving clients for over 15 years, delivering quality real estate solutions.',
                'created_at' => '2026-06-17 11:05:45',
                'updated_at' => '2026-06-17 11:05:45',
            ),
            3 => 
            array (
                'id' => 4,
                'category' => 'Booking & Payment',
                'question' => 'What is the booking process?',
                'answer' => 'The booking process involves selecting your preferred property, submitting required documents, and making an initial payment.',
                'created_at' => '2026-06-17 11:05:45',
                'updated_at' => '2026-06-17 11:05:45',
            ),
            4 => 
            array (
                'id' => 5,
                'category' => 'Booking & Payment',
                'question' => 'What payment methods do you accept?',
                'answer' => 'We accept bank transfers, cheques, and flexible installment plans tailored to your needs.',
                'created_at' => '2026-06-17 11:05:45',
                'updated_at' => '2026-06-17 11:05:45',
            ),
            5 => 
            array (
                'id' => 6,
                'category' => 'Booking & Payment',
                'question' => 'Can I get a payment plan customized to my budget?',
                'answer' => 'Absolutely! We offer flexible payment plans that can be tailored to match your financial requirements and timeline.',
                'created_at' => '2026-06-17 11:05:45',
                'updated_at' => '2026-06-17 11:05:45',
            ),
            6 => 
            array (
                'id' => 7,
                'category' => 'Legal & Documentation',
                'question' => 'What documents are required for booking?',
                'answer' => 'You will need a valid national ID, passport-sized photographs, and proof of address.',
                'created_at' => '2026-06-17 11:05:45',
                'updated_at' => '2026-06-17 11:05:45',
            ),
            7 => 
            array (
                'id' => 8,
                'category' => 'Legal & Documentation',
                'question' => 'Is the land legally registered?',
                'answer' => 'Yes, all our properties are legally registered with proper documentation and clear titles.',
                'created_at' => '2026-06-17 11:05:45',
                'updated_at' => '2026-06-17 11:05:45',
            ),
            8 => 
            array (
                'id' => 9,
                'category' => 'Legal & Documentation',
                'question' => 'How long does the documentation process take?',
                'answer' => 'The documentation process typically takes 7-10 business days, depending on the verification requirements.',
                'created_at' => '2026-06-17 11:05:45',
                'updated_at' => '2026-06-17 11:05:45',
            ),
        ));
        
        
    }
}