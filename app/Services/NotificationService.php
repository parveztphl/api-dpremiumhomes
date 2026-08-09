<?php

namespace App\Services;

use App\Models\Notification;

class NotificationService
{
    /**
     * Push a notification to the database.
     */
    public static function push(
        string $type,
        string $title,
        string $message,
        string $link = '/notifications',
        bool $requiresAuth = false,
        ?string $image = null,
    ): void {
        try {
            Notification::create([
                'type'          => $type,
                'title'         => $title,
                'message'       => $message,
                'image'         => $image,
                'link'          => $link,
                'requires_auth' => $requiresAuth,
            ]);

            self::cleanup();
        } catch (\Exception $e) {
            // Notification failures must never break the main operation
        }
    }

    /**
     * Keep only the latest 50 notifications — delete the oldest overflow.
     */
    private static function cleanup(): void
    {
        try {
            $count = Notification::count();
            if ($count > 50) {
                $idsToDelete = Notification::orderBy('created_at', 'asc')
                    ->limit($count - 50)
                    ->pluck('id');
                Notification::whereIn('id', $idsToDelete)->delete();
            }
        } catch (\Exception $e) {
            // Cleanup failures are non-critical
        }
    }
}
