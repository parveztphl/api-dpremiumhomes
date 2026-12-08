<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BrochureLeadSeeder extends Seeder
{
    public function run(): void
    {
        $file = database_path('seeders/data/brochure_leads.csv');

        if (!file_exists($file)) {
            $this->command->error('CSV file not found!');
            return;
        }

        $handle = fopen($file, 'r');

        // Read CSV header
        $header = fgetcsv($handle);

        $inserted = 0;
        $skipped = 0;

        while (($row = fgetcsv($handle)) !== false) {

            if (count($row) !== count($header)) {
                $skipped++;
                continue;
            }

            $data = array_combine($header, $row);

            // Check duplicate using email + phone
            $exists = DB::table('brochure_leads')
                ->where('email', $data['email'])
                ->where('phone', $data['phone'])
                ->exists();

            if ($exists) {
                $skipped++;
                continue;
            }

            DB::table('brochure_leads')->insert([
                'name'        => $data['name'],
                'email'       => $data['email'],
                'phone'       => $data['phone'],
                'property_id' => !empty($data['property_id'])
                    ? $data['property_id']
                    : null,
                'is_exported' => !empty($data['is_exported'])
                    ? $data['is_exported']
                    : 0,
                'created_at'  => !empty($data['created_at'])
                    ? $data['created_at']
                    : now(),
                'updated_at'  => !empty($data['updated_at'])
                    ? $data['updated_at']
                    : now(),
            ]);

            $inserted++;
        }

        fclose($handle);

        $this->command->info("Import completed!");
        $this->command->info("Inserted: {$inserted}");
        $this->command->info("Skipped duplicates: {$skipped}");
    }
}