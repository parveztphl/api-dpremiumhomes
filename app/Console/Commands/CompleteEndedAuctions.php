<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Auction;
use Carbon\Carbon;

class CompleteEndedAuctions extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:complete-ended-auctions';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Complete ended auctions and determine the winner';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $today = Carbon::today()->toDateString();

        // Get all active auctions where the end_date is strictly before today
        $auctions = Auction::where('status', 'active')
            ->whereDate('end_date', '<', $today)
            ->with('highestBid')
            ->get();

        $count = 0;

        foreach ($auctions as $auction) {
            $highestBid = $auction->highestBid;

            // Check if there is a reserve price and if the highest bid met it
            $meetsReserve = true;
            if ($auction->reserve_price && $highestBid && $highestBid->amount < $auction->reserve_price) {
                $meetsReserve = false;
            }

            if ($highestBid && $meetsReserve) {
                $refCode = $highestBid->referral_code;
                $refStatus = 'none';
                $refAmount = null;
                
                if (!empty($refCode)) {
                    $settingsPath = storage_path('app/json/settings.json');
                    $pct = 1.0;
                    if (\Illuminate\Support\Facades\File::exists($settingsPath)) {
                        $content = \Illuminate\Support\Facades\File::get($settingsPath);
                        $settingsData = json_decode($content, true);
                        $pct = (float)($settingsData['referral_percentage'] ?? 1.0);
                    }
                    $refStatus = 'pending';
                    $refAmount = (float)$highestBid->amount * ($pct / 100);
                }

                $auction->update([
                    'status' => 'completed',
                    'winner_user_id' => $highestBid->user_id,
                    'winner_user_name' => $highestBid->user_name,
                    'winner_user_email' => $highestBid->user_email,
                    'winning_bid' => $highestBid->amount,
                    'referral_code_used' => $refCode,
                    'referral_amount' => $refAmount,
                    'referral_status' => $refStatus,
                ]);
            } else {
                // No bids placed or reserve price not met
                $auction->update([
                    'status' => 'completed',
                    'referral_status' => 'none',
                ]);
            }

            $count++;
        }

        $this->info("Completed {$count} ended auctions.");
    }
}
