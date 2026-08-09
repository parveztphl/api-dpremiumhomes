<?php

namespace Database\Seeders;

use App\Models\Faq;
use Illuminate\Database\Seeder;

class FaqSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $faqData = [
            'General' => [
                [
                    'question' => 'What kind of properties does Premium Homes Ltd. develop?',
                    'answer' => 'We develop residential apartments and land-based projects.'
                ],
                [
                    'question' => 'Where are your current projects located?',
                    'answer' => 'Our current projects are located in prime locations across Dhaka, including Ashulia, Bashundhara, Gulshan, and Uttara areas.'
                ],
                [
                    'question' => 'How long has Premium Homes been in business?',
                    'answer' => 'Premium Homes Ltd. has been serving clients for over 15 years, delivering quality real estate solutions.'
                ]
            ],
            'Booking & Payment' => [
                [
                    'question' => 'What is the booking process?',
                    'answer' => 'The booking process involves selecting your preferred property, submitting required documents, and making an initial payment.'
                ],
                [
                    'question' => 'What payment methods do you accept?',
                    'answer' => 'We accept bank transfers, cheques, and flexible installment plans tailored to your needs.'
                ],
                [
                    'question' => 'Can I get a payment plan customized to my budget?',
                    'answer' => 'Absolutely! We offer flexible payment plans that can be tailored to match your financial requirements and timeline.'
                ]
            ],
            'Legal & Documentation' => [
                [
                    'question' => 'What documents are required for booking?',
                    'answer' => 'You will need a valid national ID, passport-sized photographs, and proof of address.'
                ],
                [
                    'question' => 'Is the land legally registered?',
                    'answer' => 'Yes, all our properties are legally registered with proper documentation and clear titles.'
                ],
                [
                    'question' => 'How long does the documentation process take?',
                    'answer' => 'The documentation process typically takes 7-10 business days, depending on the verification requirements.'
                ]
            ]
        ];

        foreach ($faqData as $category => $faqs) {
            foreach ($faqs as $faq) {
                Faq::create([
                    'category' => $category,
                    'question' => $faq['question'],
                    'answer' => $faq['answer']
                ]);
            }
        }
    }
}
