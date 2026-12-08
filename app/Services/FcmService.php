<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FcmService
{
    /**
     * Notify about an auction (new, live, sold, cancelled) via RTDB/Cloud Function
     * 
     * @param string $type ('auction_new' | 'auction_sold' | 'auction_cancelled')
     * @param string $title
     * @param string $body
     * @param string|int $auctionId
     * @return bool
     */
    public static function notifyAuction(string $type, string $title, string $body, $auctionId = ''): bool
    {
        $dbUrl = env('FIREBASE_DATABASE_URL');
        
        if (empty($dbUrl)) {
            Log::warning('FIREBASE_DATABASE_URL not set in .env. Skipping auction push.');
            return false;
        }

        try {
            // Write directly to Firebase Realtime Database via REST API
            // The Cloud Function (sendAuctionPushTrigger) catches this and sends the FCM push
            $postUrl = rtrim($dbUrl, '/') . '/auction_notifications.json';

            $response = Http::timeout(10)->post($postUrl, [
                'type'       => (string) $type,
                'title'      => (string) $title,
                'body'       => (string) $body,
                'auction_id' => (string) $auctionId,
                'timestamp'  => time(),
            ]);

            if ($response->successful()) {
                return true;
            }

            Log::error('FCM Auction Push Failed via RTDB', [
                'status' => $response->status(),
                'body'   => $response->body()
            ]);
            return false;
        } catch (\Exception $e) {
            Log::error('FCM Auction Push Exception via RTDB', ['message' => $e->getMessage()]);
            return false;
        }
    }

    /**
     * Notify only users who own flats in a specific project about a notice/announcement.
     * Calls the Cloud Function HTTP endpoint (sendProjectNoticePush) with shared secret.
     * 
     * @param string|int $projectId
     * @param string $projectName
     * @param string $title
     * @param string $message
     * @param string $projectImage
     * @return bool
     */
    public static function notifyProjectNotice(
        $projectId,
        string $projectName,
        string $title,
        string $message,
        string $projectImage = ''
    ): bool {
        // Cloud Function Endpoint URL
        $functionUrl = env(
            'FCM_PROJECT_NOTICE_URL'
        );
        $secret = env('FCM_SHARED_SECRET');

        // Optional RTDB Logging (যদি Realtime Database-এও হিস্ট্রি রাখতে চান)
        $dbUrl = env('FIREBASE_DATABASE_URL');
        if (!empty($dbUrl)) {
            try {
                Http::timeout(5)->post(rtrim($dbUrl, '/') . '/project_notifications.json', [
                    'type'          => 'project_notice',
                    'project_id'    => (string) $projectId,
                    'project_name'  => (string) $projectName,
                    'title'         => (string) $title,
                    'body'          => (string) $message,
                    'project_image' => (string) $projectImage,
                    'timestamp'     => time(),
                ]);
            } catch (\Exception $ignored) {}
        }

        if (empty($functionUrl)) {
            Log::warning('FCM_PROJECT_NOTICE_URL not set. Skipping project notice push.');
            return false;
        }

        try {
            // Call Cloud Function directly with shared secret authentication
            $response = Http::withHeaders([
                'x-tphl-secret' => $secret,
                'Content-Type'  => 'application/json',
            ])->timeout(10)->post($functionUrl, [
                'secret'        => $secret,
                'project_id'    => (string) $projectId,
                'project_name'  => (string) $projectName,
                'title'         => (string) $title,
                'body'          => (string) $message,
                'project_image' => (string) $projectImage,
            ]);

            if ($response->successful()) {
                Log::info("FCM Project notice push sent for project {$projectId}");
                return true;
            }

            Log::error('FCM Project Notice Push Failed', [
                'status' => $response->status(),
                'body'   => $response->body()
            ]);
            return false;
        } catch (\Exception $e) {
            Log::error('FCM Project Notice Push Exception', ['message' => $e->getMessage()]);
            return false;
        }
    }
}