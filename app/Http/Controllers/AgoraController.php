<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use TaylanUnutmaz\AgoraTokenBuilder\RtcTokenBuilder;

class AgoraController extends Controller
{
    private $appId;
    private $appCertificate;

    public function __construct()
    {
        $this->appId = env('AGORA_APP_ID');
        $this->appCertificate = env('AGORA_APP_CERTIFICATE');
    }

    /**
     * Get token for audience (Subscriber)
     */
    public function getToken(Request $request)
    {
        $channelName = $request->input('channelName', 'premium-homes-live');
        $uid = $request->input('uid', 0); // 0 lets Agora assign a random UID
        $role = RtcTokenBuilder::RoleSubscriber;
        $expireTimeInSeconds = 86400; // 24 hours
        $currentTimestamp = now()->timestamp;
        $privilegeExpiredTs = $currentTimestamp + $expireTimeInSeconds;

        $token = RtcTokenBuilder::buildTokenWithUid($this->appId, $this->appCertificate, $channelName, $uid, $role, $privilegeExpiredTs);

        return response()->json([
            'success' => true,
            'token' => $token,
            'appId' => $this->appId,
            'channel' => $channelName
        ]);
    }

    /**
     * Get token for admin (Publisher)
     */
    public function getAdminToken(Request $request)
    {
        $channelName = $request->input('channelName', 'premium-homes-live');
        $uid = $request->input('uid', 0); 
        $role = RtcTokenBuilder::RolePublisher;
        $expireTimeInSeconds = 86400; // 24 hours
        $currentTimestamp = now()->timestamp;
        $privilegeExpiredTs = $currentTimestamp + $expireTimeInSeconds;

        $token = RtcTokenBuilder::buildTokenWithUid($this->appId, $this->appCertificate, $channelName, $uid, $role, $privilegeExpiredTs);

        return response()->json([
            'success' => true,
            'token' => $token,
            'appId' => $this->appId,
            'channel' => $channelName
        ]);
    }

    /**
     * Set stream to active
     */
    public function startStream(Request $request)
    {
        Cache::put('agora_live_stream_active', true);
        return response()->json(['success' => true, 'message' => 'Stream started']);
    }

    /**
     * Set stream to inactive
     */
    public function endStream(Request $request)
    {
        Cache::put('agora_live_stream_active', false);
        return response()->json(['success' => true, 'message' => 'Stream ended']);
    }

    /**
     * Check if stream is active
     */
    public function getStatus(Request $request)
    {
        $isLive = Cache::get('agora_live_stream_active', false);
        return response()->json(['success' => true, 'is_live' => $isLive]);
    }
}
