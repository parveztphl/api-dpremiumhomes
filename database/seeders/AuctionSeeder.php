<?php

namespace Database\Seeders;

use App\Models\Auction;
use App\Models\Bid;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class AuctionSeeder extends Seeder
{
    public function run(): void
    {
        $today = Carbon::today();

        // ─── Bidder pool ─────────────────────────────────────────────
        $bidders = [
            ['user_id' => 101, 'user_name' => 'Rafiq Ahmed',    'user_email' => 'rafiq@example.com'],
            ['user_id' => 102, 'user_name' => 'Nasreen Akter',  'user_email' => 'nasreen@example.com'],
            ['user_id' => 103, 'user_name' => 'Kamal Hossain',  'user_email' => 'kamal@example.com'],
            ['user_id' => 104, 'user_name' => 'Fatema Begum',   'user_email' => 'fatema@example.com'],
            ['user_id' => 105, 'user_name' => 'Shafiq Rahman',  'user_email' => 'shafiq@example.com'],
            ['user_id' => 106, 'user_name' => 'Anika Islam',    'user_email' => 'anika@example.com'],
            ['user_id' => 107, 'user_name' => 'Imran Khan',     'user_email' => 'imran@example.com'],
            ['user_id' => 108, 'user_name' => 'Taslima Nahar',  'user_email' => 'taslima@example.com'],
            ['user_id' => 109, 'user_name' => 'Jahangir Alam',  'user_email' => 'jahangir@example.com'],
            ['user_id' => 110, 'user_name' => 'Roksana Parvin', 'user_email' => 'roksana@example.com'],
        ];

        // ─── 3 Hot Auctions (Live, many bids) ───────────────────────
        $hotAuctions = [
            [
                'user_id'        => 1,
                'user_email'     => 'seller1@premiumall.com',
                'user_name'      => 'Mohammad Hasan',
                'property_name'  => 'Premium Heights — Gulshan 2',
                'property_slug'  => 'premium-heights-gulshan-2',
                'property_image' => 'https://images.unsplash.com/photo-1545324418-cc1a3fa10c00?w=800',
                'location'       => 'Gulshan 2, Dhaka',
                'beds'           => 4,
                'size'           => 2200,
                'type'           => 'Ready Flats',
                'flat_no'        => 'A-12B',
                'paid_amount'    => 5000000.00,
                'starting_bid'   => 5500000.00,
                'reserve_price'  => 7000000.00,
                'duration_days'  => 14,
                'start_date'     => $today->copy()->subDays(5)->toDateString(),
                'end_date'       => $today->copy()->addDays(9)->toDateString(),
                'status'         => 'active',
            ],
            [
                'user_id'        => 2,
                'user_email'     => 'seller2@premiumall.com',
                'user_name'      => 'Ayesha Siddiqua',
                'property_name'  => 'Skyline Residences — Banani',
                'property_slug'  => 'skyline-residences-banani',
                'property_image' => 'https://images.unsplash.com/photo-1512917774080-9991f1c4c750?w=800',
                'location'       => 'Banani, Dhaka',
                'beds'           => 3,
                'size'           => 1750,
                'type'           => 'Ready Flats',
                'flat_no'        => 'C-7A',
                'paid_amount'    => 4200000.00,
                'starting_bid'   => 4500000.00,
                'reserve_price'  => 6000000.00,
                'duration_days'  => 10,
                'start_date'     => $today->copy()->subDays(3)->toDateString(),
                'end_date'       => $today->copy()->addDays(7)->toDateString(),
                'status'         => 'active',
            ],
            [
                'user_id'        => 3,
                'user_email'     => 'seller3@premiumall.com',
                'user_name'      => 'Rezaul Karim',
                'property_name'  => 'Lake View Tower — Dhanmondi',
                'property_slug'  => 'lake-view-tower-dhanmondi',
                'property_image' => 'https://images.unsplash.com/photo-1580587771525-78b9dba3b914?w=800',
                'location'       => 'Dhanmondi 27, Dhaka',
                'beds'           => 3,
                'size'           => 1600,
                'type'           => 'Pre Construction',
                'flat_no'        => 'B-5C',
                'paid_amount'    => 3800000.00,
                'starting_bid'   => 4000000.00,
                'reserve_price'  => 5500000.00,
                'duration_days'  => 12,
                'start_date'     => $today->copy()->subDays(4)->toDateString(),
                'end_date'       => $today->copy()->addDays(8)->toDateString(),
                'status'         => 'active',
            ],
        ];

        foreach ($hotAuctions as $index => $auctionData) {
            $auction = Auction::create($auctionData);

            // 8-12 bids per hot auction
            $startAmount = (float) $auctionData['starting_bid'];
            $bidCount    = rand(8, 12);
            $currentBid  = $startAmount;

            for ($i = 0; $i < $bidCount; $i++) {
                $bidder     = $bidders[array_rand($bidders)];
                $currentBid += rand(50000, 200000);

                Bid::create([
                    'auction_id' => $auction->id,
                    'user_id'    => $bidder['user_id'],
                    'user_name'  => $bidder['user_name'],
                    'user_email' => $bidder['user_email'],
                    'amount'     => $currentBid,
                    'created_at' => $today->copy()->subDays(rand(0, 4))->addHours(rand(1, 23)),
                    'updated_at' => now(),
                ]);
            }
        }

        // ─── 2 Live Auctions (some bids) ────────────────────────────
        $liveAuctions = [
            [
                'user_id'        => 4,
                'user_email'     => 'seller4@premiumall.com',
                'user_name'      => 'Nazmul Haque',
                'property_name'  => 'Green Valley Apartments — Uttara',
                'property_slug'  => 'green-valley-apartments-uttara',
                'property_image' => 'https://images.unsplash.com/photo-1502672260266-1c1ef2d93688?w=800',
                'location'       => 'Uttara Sector 7, Dhaka',
                'beds'           => 3,
                'size'           => 1500,
                'type'           => 'Pre Construction',
                'flat_no'        => 'D-3A',
                'paid_amount'    => 3500000.00,
                'starting_bid'   => 3700000.00,
                'reserve_price'  => null,
                'duration_days'  => 7,
                'start_date'     => $today->copy()->subDays(2)->toDateString(),
                'end_date'       => $today->copy()->addDays(5)->toDateString(),
                'status'         => 'active',
            ],
            [
                'user_id'        => 5,
                'user_email'     => 'seller5@premiumall.com',
                'user_name'      => 'Sumaiya Akter',
                'property_name'  => 'Royal Orchid — Bashundhara R/A',
                'property_slug'  => 'royal-orchid-bashundhara',
                'property_image' => 'https://images.unsplash.com/photo-1560448204-e02f11c3d0e2?w=800',
                'location'       => 'Bashundhara R/A, Dhaka',
                'beds'           => 2,
                'size'           => 1100,
                'type'           => 'Ready Flats',
                'flat_no'        => 'E-9B',
                'paid_amount'    => 2800000.00,
                'starting_bid'   => 3000000.00,
                'reserve_price'  => 4000000.00,
                'duration_days'  => 7,
                'start_date'     => $today->copy()->subDays(1)->toDateString(),
                'end_date'       => $today->copy()->addDays(6)->toDateString(),
                'status'         => 'active',
            ],
        ];

        foreach ($liveAuctions as $auctionData) {
            $auction = Auction::create($auctionData);

            $startAmount = (float) $auctionData['starting_bid'];
            $bidCount    = rand(3, 5);
            $currentBid  = $startAmount;

            for ($i = 0; $i < $bidCount; $i++) {
                $bidder     = $bidders[array_rand($bidders)];
                $currentBid += rand(50000, 150000);

                Bid::create([
                    'auction_id' => $auction->id,
                    'user_id'    => $bidder['user_id'],
                    'user_name'  => $bidder['user_name'],
                    'user_email' => $bidder['user_email'],
                    'amount'     => $currentBid,
                    'created_at' => $today->copy()->subDays(rand(0, 1))->addHours(rand(1, 23)),
                    'updated_at' => now(),
                ]);
            }
        }

        // ─── 2 Upcoming Auctions (0 bids, future start) ─────────────
        $upcomingAuctions = [
            [
                'user_id'        => 6,
                'user_email'     => 'seller6@premiumall.com',
                'user_name'      => 'Tanjil Mahmud',
                'property_name'  => 'Crescent Bay — Cox\'s Bazar',
                'property_slug'  => 'crescent-bay-coxs-bazar',
                'property_image' => 'https://images.unsplash.com/photo-1600596542815-ffad4c1539a9?w=800',
                'location'       => 'Kolatoli, Cox\'s Bazar',
                'beds'           => 2,
                'size'           => 1200,
                'type'           => 'Pre Construction',
                'flat_no'        => null,
                'paid_amount'    => 2000000.00,
                'starting_bid'   => 2200000.00,
                'reserve_price'  => 3000000.00,
                'duration_days'  => 14,
                'start_date'     => $today->copy()->addDays(5)->toDateString(),
                'end_date'       => $today->copy()->addDays(19)->toDateString(),
                'status'         => 'pending',
            ],
            [
                'user_id'        => 7,
                'user_email'     => 'seller7@premiumall.com',
                'user_name'      => 'Farah Naz',
                'property_name'  => 'Pearl Residences — Chattogram',
                'property_slug'  => 'pearl-residences-chattogram',
                'property_image' => 'https://images.unsplash.com/photo-1600585154340-be6161a56a0c?w=800',
                'location'       => 'Agrabad, Chattogram',
                'beds'           => 3,
                'size'           => 1800,
                'type'           => 'Pre Construction',
                'flat_no'        => null,
                'paid_amount'    => 3200000.00,
                'starting_bid'   => 3500000.00,
                'reserve_price'  => null,
                'duration_days'  => 10,
                'start_date'     => $today->copy()->addDays(10)->toDateString(),
                'end_date'       => $today->copy()->addDays(20)->toDateString(),
                'status'         => 'pending',
            ],
        ];

        foreach ($upcomingAuctions as $auctionData) {
            Auction::create($auctionData);
        }

        // ─── 2 Completed Auctions (with winner) ─────────────────────
        $completedAuctions = [
            [
                'user_id'           => 8,
                'user_email'        => 'seller8@premiumall.com',
                'user_name'         => 'Shahriar Kabir',
                'property_name'     => 'Sunset Heights — Mirpur DOHS',
                'property_slug'     => 'sunset-heights-mirpur-dohs',
                'property_image'    => 'https://images.unsplash.com/photo-1600607687939-ce8a6c25118c?w=800',
                'location'          => 'Mirpur DOHS, Dhaka',
                'beds'              => 4,
                'size'              => 2400,
                'type'              => 'Ready Flats',
                'flat_no'           => 'F-2A',
                'paid_amount'       => 6000000.00,
                'starting_bid'      => 6500000.00,
                'reserve_price'     => 8000000.00,
                'duration_days'     => 10,
                'start_date'        => $today->copy()->subDays(15)->toDateString(),
                'end_date'          => $today->copy()->subDays(5)->toDateString(),
                'status'            => 'completed',
                'winner_user_id'    => 103,
                'winner_user_name'  => 'Kamal Hossain',
                'winner_user_email' => 'kamal@example.com',
                'winning_bid'       => 8550000.00,
            ],
            [
                'user_id'           => 9,
                'user_email'        => 'seller9@premiumall.com',
                'user_name'         => 'Nusrat Jahan',
                'property_name'     => 'Riviera Gardens — Mohammadpur',
                'property_slug'     => 'riviera-gardens-mohammadpur',
                'property_image'    => 'https://images.unsplash.com/photo-1600566753190-17f0baa2a6c3?w=800',
                'location'          => 'Mohammadpur, Dhaka',
                'beds'              => 3,
                'size'              => 1400,
                'type'              => 'Ready Flats',
                'flat_no'           => 'G-11C',
                'paid_amount'       => 3500000.00,
                'starting_bid'      => 3800000.00,
                'reserve_price'     => 5000000.00,
                'duration_days'     => 7,
                'start_date'        => $today->copy()->subDays(12)->toDateString(),
                'end_date'          => $today->copy()->subDays(5)->toDateString(),
                'status'            => 'completed',
                'winner_user_id'    => 107,
                'winner_user_name'  => 'Imran Khan',
                'winner_user_email' => 'imran@example.com',
                'winning_bid'       => 5200000.00,
            ],
        ];

        foreach ($completedAuctions as $auctionData) {
            $auction = Auction::create($auctionData);

            // Seed bids for completed auctions (including the winning bid)
            $startAmount = (float) $auctionData['starting_bid'];
            $winAmount   = (float) $auctionData['winning_bid'];
            $bidCount    = rand(5, 8);
            $increment   = ($winAmount - $startAmount) / $bidCount;
            $currentBid  = $startAmount;

            for ($i = 0; $i < $bidCount; $i++) {
                $isLast = ($i === $bidCount - 1);
                $bidder = $isLast
                    ? ['user_id' => $auctionData['winner_user_id'], 'user_name' => $auctionData['winner_user_name'], 'user_email' => $auctionData['winner_user_email']]
                    : $bidders[array_rand($bidders)];

                $currentBid = $isLast ? $winAmount : $currentBid + $increment;

                Bid::create([
                    'auction_id' => $auction->id,
                    'user_id'    => $bidder['user_id'],
                    'user_name'  => $bidder['user_name'],
                    'user_email' => $bidder['user_email'],
                    'amount'     => round($currentBid, 2),
                    'created_at' => $today->copy()->subDays(rand(6, 14))->addHours(rand(1, 23)),
                    'updated_at' => now(),
                ]);
            }
        }
    }
}
