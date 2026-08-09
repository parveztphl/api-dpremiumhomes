<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FcmService
{
    /**
     * Notify about an auction (new or sold) via the Cloud Function HTTP endpoint.
     */
    public static function notifyAuction(string $type, string $title, string $body, $auctionId = ''): bool
    {
        $dbUrl = env('FIREBASE_DATABASE_URL');
        $secret = env('FCM_SHARED_SECRET'); // Still can use this or FIREBASE_AUTH as auth for REST API, but wait... let's just use the URL
        
        if (empty($dbUrl)) {
            Log::warning('FIREBASE_DATABASE_URL not set. Skipping push.');
            return false;
        }

        try {
            // Write directly to RTDB via REST API
            // The Cloud Function triggered by this path will handle the FCM Push
            $postUrl = rtrim($dbUrl, '/') . '/auction_notifications.json';

            $response = Http::timeout(10)->post($postUrl, [
                'type'       => $type,
                'title'      => $title,
                'body'       => $body,
                'auction_id' => (string) $auctionId,
                'timestamp'  => time(),
            ]);

            if ($response->successful()) {
                return true;
            }

            Log::error('FCM Push Failed via RTDB', ['status' => $response->status(), 'body' => $response->body()]);
            return false;
        } catch (\Exception $e) {
            Log::error('FCM Push Exception via RTDB', ['message' => $e->getMessage()]);
            return false;
        }
    }
}
