<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /**
     * Get latest notifications (public — no auth required).
     */
    public function index(): JsonResponse
    {
        $notifications = Notification::orderBy('created_at', 'desc')
            ->limit(50)
            ->get()
            ->map(fn ($n) => [
                'id'           => $n->id,
                'type'         => $n->type,
                'title'        => $n->title,
                'message'      => $n->message,
                'image'        => $n->image,
                'link'         => $n->link,
                'requiresAuth' => $n->requires_auth,
                'timestamp'    => $n->created_at->getTimestampMs(),
            ]);

        return response()->json($notifications);
    }

    /**
     * Admin: Send a custom message notification.
     */
    public function sendMessage(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title'   => 'required|string|max:100',
            'message' => 'required|string|max:500',
            'image'   => 'nullable|url|max:500',
        ]);

        NotificationService::push(
            type: 'admin_message',
            title: $validated['title'],
            message: $validated['message'],
            link: '/notifications',
            requiresAuth: false,
            image: $validated['image'] ?? null,
        );

        return response()->json(['success' => true, 'message' => 'Notification sent to all users.']);
    }

    /**
     * Admin: Delete a notification.
     */
    public function destroy(int $id): JsonResponse
    {
        $notification = Notification::find($id);

        if (!$notification) {
            return response()->json(['success' => false, 'message' => 'Notification not found.'], 404);
        }

        $notification->delete();

        return response()->json(['success' => true, 'message' => 'Notification deleted.']);
    }
}
