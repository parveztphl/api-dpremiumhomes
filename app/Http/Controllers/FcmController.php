<?php

namespace App\Http\Controllers;

use App\Models\FcmToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class FcmController extends Controller
{
    /**
     * POST /fcm.php?action=register-token
     * POST /api/fcm/register-token
     * 
     * Register or update a device FCM token with optional user_id
     */
    public function registerToken(Request $request): JsonResponse
    {
        // Support both query param (?action=register-token) and standard REST API route
        $action = $request->query('action');
        if ($action !== null && $action !== 'register-token') {
            return response()->json(['error' => 'invalid action'], 400);
        }

        // Fix: ইউজার লগইন না থাকলে অ্যান্ড্রয়েড অ্যাপ থেকে খালি স্ট্রিং ("") আসে।
        // সেটিকে null এ রূপান্তর করা হলো যাতে integer ভ্যালিডেশন ফেইল না করে।
        $userId = $request->input('user_id');
        if ($userId === '' || $userId === 'null' || !is_numeric($userId)) {
            $userId = null;
        } else {
            $userId = (int) $userId;
        }
        $request->merge(['user_id' => $userId]);

        $validator = Validator::make($request->all(), [
            'fcm_token' => 'required|string',
            'user_id'   => 'nullable|integer',
            'platform'  => 'nullable|string|max:50'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error'    => 'validation_failed',
                'messages' => $validator->errors()
            ], 400);
        }

        $data = $validator->validated();

        // টোকেনটি সেভ অথবা আপডেট করা (একই ডিভাইসের টোকেনে নতুন ইউজার আইডি সিঙ্ক হবে)
        FcmToken::updateOrCreate(
            ['fcm_token' => $data['fcm_token']],
            [
                'user_id'  => $data['user_id'] ?? null,
                'platform' => $data['platform'] ?? 'android'
            ]
        );

        return response()->json([
            'status'  => 'ok',
            'message' => 'Token registered successfully'
        ]);
    }
}