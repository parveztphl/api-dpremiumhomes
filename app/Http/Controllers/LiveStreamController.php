<?php

namespace App\Http\Controllers;

use App\Models\LiveStream;
use App\Services\NotificationService;
use App\Utils\AgoraTokenBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class LiveStreamController extends Controller
{
    private string $appId = '0565c043a17547d880634319d077a69e';
    private string $appCertificate = 'c76ffc10f9d44919851da25c3f00cdb3';

    /**
     * GET /api/live-streams — List all live streams (public)
     */
    public function index(): JsonResponse
    {
        $live = LiveStream::live()->orderBy('started_at', 'desc')->get();
        return response()->json(['success' => true, 'streams' => $live]);
    }

    /**
     * GET /api/live-streams/{id} — Get stream details + audience token (public)
     */
    public function show($id): JsonResponse
    {
        $stream = LiveStream::find($id);
        if (!$stream) {
            return response()->json(['success' => false, 'message' => 'Stream not found.'], 404);
        }

        // Generate audience token
        $uid = 0; // 0 means SDK generates random UID
        $role = AgoraTokenBuilder::ROLE_SUBSCRIBER;
        $expireTs = time() + 3600; // 1 hour
        $token = AgoraTokenBuilder::buildTokenWithUid(
            $this->appId, $this->appCertificate,
            $stream->channel_name, $uid, $role, $expireTs
        );

        return response()->json([
            'success' => true,
            'stream' => $stream,
            'agora' => [
                'appId' => $this->appId,
                'channel' => $stream->channel_name,
                'token' => $token,
                'uid' => $uid,
            ],
        ]);
    }

    /**
     * POST /api/live-streams — Start a new stream (admin only)
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'thumbnail' => 'nullable|string',
        ]);

        $channelName = 'live_' . Str::random(12);
        $hostUid = rand(100000, 999999);

        $stream = LiveStream::create([
            'title' => $request->title,
            'description' => $request->description,
            'thumbnail' => $request->thumbnail,
            'channel_name' => $channelName,
            'host_uid' => $hostUid,
            'host_name' => $request->user()?->name ?? $request->input('host_name', 'Admin'),
            'status' => 'live',
            'started_at' => now(),
        ]);

        // Generate host token
        $role = AgoraTokenBuilder::ROLE_PUBLISHER;
        $expireTs = time() + 7200; // 2 hours
        $token = AgoraTokenBuilder::buildTokenWithUid(
            $this->appId, $this->appCertificate,
            $channelName, $hostUid, $role, $expireTs
        );

        try {
            NotificationService::push(
                type: 'stream_live',
                title: '🔴 Live Now!',
                message: ($stream->host_name ?? 'Host') . " is streaming: {$stream->title}",
                link: "/live-streams/{$stream->channel_name}",
                requiresAuth: true,
            );
        } catch (\Exception $e) {}

        return response()->json([
            'success' => true,
            'message' => 'Stream started successfully.',
            'stream' => $stream,
            'agora' => [
                'appId' => $this->appId,
                'channel' => $channelName,
                'token' => $token,
                'uid' => $hostUid,
            ],
        ], 201);
    }

    /**
     * PUT /api/live-streams/{id}/end — End a stream (admin only)
     */
    public function end($id): JsonResponse
    {
        $stream = LiveStream::find($id);
        if (!$stream) {
            return response()->json(['success' => false, 'message' => 'Stream not found.'], 404);
        }
        if ($stream->status === 'ended') {
            return response()->json(['success' => false, 'message' => 'Stream already ended.'], 422);
        }

        $stream->update([
            'status' => 'ended',
            'ended_at' => now(),
        ]);

        return response()->json(['success' => true, 'message' => 'Stream ended.']);
    }

    /**
     * POST /api/live-streams/token — Generate token for audience or host
     */
    public function generateToken(Request $request): JsonResponse
    {
        $request->validate([
            'channel_name' => 'required|string',
            'role' => 'nullable|string|in:host,audience',
            'uid' => 'nullable|integer',
        ]);

        $uid = $request->input('uid', 0);
        $role = $request->input('role', 'audience') === 'host'
            ? AgoraTokenBuilder::ROLE_PUBLISHER
            : AgoraTokenBuilder::ROLE_SUBSCRIBER;
        $expireTs = time() + 3600;

        $token = AgoraTokenBuilder::buildTokenWithUid(
            $this->appId, $this->appCertificate,
            $request->channel_name, $uid, $role, $expireTs
        );

        return response()->json([
            'success' => true,
            'token' => $token,
            'appId' => $this->appId,
            'channel' => $request->channel_name,
            'uid' => $uid,
        ]);
    }

    /**
     * PATCH /api/live-streams/{id}/viewers — Update viewer count
     */
    public function updateViewers(Request $request, $id): JsonResponse
    {
        $stream = LiveStream::find($id);
        if (!$stream) {
            return response()->json(['success' => false, 'message' => 'Not found.'], 404);
        }

        $action = $request->input('action', 'join'); // 'join' or 'leave'
        if ($action === 'join') {
            $stream->increment('viewer_count');
        } else {
            $stream->decrement('viewer_count');
            if ($stream->viewer_count < 0) $stream->update(['viewer_count' => 0]);
        }

        return response()->json(['success' => true, 'viewer_count' => $stream->fresh()->viewer_count]);
    }
}
