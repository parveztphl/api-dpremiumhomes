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
     * Register a new device FCM token
     */
    public function registerToken(Request $request): JsonResponse
    {
        // Support both query param action and normal post
        if ($request->query('action') !== 'register-token' && !$request->is('api/fcm/register-token')) {
            return response()->json(['error' => 'invalid action'], 400);
        }

        $validator = Validator::make($request->all(), [
            'fcm_token' => 'required|string',
            'user_id'   => 'nullable|integer',
            'platform'  => 'nullable|string'
        ]);

        if ($validator->fails()) {
            return response()->json(['error' => 'no_token'], 400);
        }

        $data = $validator->validated();

        FcmToken::updateOrCreate(
            ['fcm_token' => $data['fcm_token']],
            [
                'user_id'  => $data['user_id'] ?? null,
                'platform' => $data['platform'] ?? 'android'
            ]
        );

        return response()->json(['status' => 'ok']);
    }
}
