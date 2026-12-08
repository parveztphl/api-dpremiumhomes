<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Services\ErpClientService;

class SyncOnboardClientLinks extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'erp:sync-onboard-links {--force : Overwrite existing non-null links}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sync camera links, money receipt links, and purchase details links from user.json into ERP onboard_clients table';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info("Starting sync between user.json and ERP onboard_clients...");

        $staticUsers = ErpClientService::getStaticUsers();
        if (empty($staticUsers)) {
            $this->error("user.json not found or contains no users.");
            return 1;
        }

        try {
            $onboardClients = DB::connection('erp_db')->table('onboard_clients')->get();
        } catch (\Exception $e) {
            $this->error("Failed to connect to erp_db: " . $e->getMessage());
            return 1;
        }

        $this->info("Found " . $onboardClients->count() . " records in onboard_clients.");

        $updatedCount = 0;
        $force = $this->option('force');

        foreach ($onboardClients as $client) {
            $leadId = $client->lead_id;
            $email = strtolower(trim($client->login_email ?: $client->email));
            
            // Get phone from leads table if lead_id exists
            $phone = '';
            if ($leadId) {
                $lead = DB::connection('erp_db')->table('leads')->where('id', $leadId)->first();
                if ($lead) {
                    $phone = preg_replace('/[^0-9]/', '', $lead->phone ?: ($lead->phone_number ?? ''));
                }
            }

            // Find matching static user
            $matchedUser = collect($staticUsers)->first(function ($u) use ($email, $phone, $leadId) {
                if ($email && strtolower(trim($u['email'] ?? '')) === $email) return true;
                if ($phone && strlen($phone) >= 8) {
                    $uPhone = preg_replace('/[^0-9]/', '', $u['phone'] ?? '');
                    if ($uPhone && (str_ends_with($uPhone, substr($phone, -8)) || str_ends_with($phone, substr($uPhone, -8)))) {
                        return true;
                    }
                }
                return false;
            });

            if ($matchedUser && !empty($matchedUser['savedProperties'][0])) {
                $sp = $matchedUser['savedProperties'][0];
                $updates = [];

                if (($force || empty($client->cameraLink1)) && !empty($sp['videoLink'])) {
                    $updates['cameraLink1'] = $sp['videoLink'];
                }
                if (($force || empty($client->cameraLink2)) && !empty($sp['videoLink2'])) {
                    $updates['cameraLink2'] = $sp['videoLink2'];
                }
                if (($force || empty($client->moneyReceiptLink)) && !empty($sp['moneyReceiptLink'])) {
                    $updates['moneyReceiptLink'] = $sp['moneyReceiptLink'];
                }
                if (($force || empty($client->purchaseDetailsLink)) && !empty($sp['purchaseDetailsLink'])) {
                    $updates['purchaseDetailsLink'] = $sp['purchaseDetailsLink'];
                }

                if (!empty($updates)) {
                    DB::connection('erp_db')->table('onboard_clients')
                        ->where('id', $client->id)
                        ->update($updates);
                    $updatedCount++;
                }
            }
        }

        $this->info("Successfully synced $updatedCount onboard_clients records with links from user.json.");
        return 0;
    }
}
