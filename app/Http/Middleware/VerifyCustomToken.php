<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

class VerifyCustomToken
{
    private const LEGACY_TOKEN_TTL = 7 * 24 * 60 * 60;

    /**
     * Handle an incoming request.
     *
     * Supports both Laravel Sanctum bearer tokens (MySQL users & admins)
     * and legacy ERP base64 JSON bearer tokens.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if (!$token) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated. Bearer token is required.',
            ], 401);
        }

        // 1. Try Laravel Sanctum personal access token first (format: "<id>|<plainTextToken>")
        if (str_contains($token, '|')) {
            $accessToken = PersonalAccessToken::findToken($token);
            if ($accessToken) {
                if ($accessToken->expires_at && $accessToken->expires_at->isPast()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Token expired.',
                    ], 401);
                }

                $tokenable = $accessToken->tokenable;
                if (!$tokenable) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Invalid token.',
                    ], 401);
                }

                $accessToken->forceFill(['last_used_at' => now()])->save();

                if (method_exists($tokenable, 'withAccessToken')) {
                    $tokenable->withAccessToken($accessToken);
                }

                Auth::setUser($tokenable);
                $request->setUserResolver(fn () => $tokenable);

                return $next($request);
            }

            return response()->json([
                'success' => false,
                'message' => 'Invalid token.',
            ], 401);
        }

        // 2. Fallback: legacy ERP base64-encoded JSON token
        // ponytail: unsigned base64 token kept for ERP backwards compatibility; upgrade to HMAC/Sanctum when ERP clients re-login
        $raw = base64_decode($token, true);
        $decoded = $raw !== false ? json_decode($raw, true) : null;

        if (!is_array($decoded) || empty($decoded['id'])) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid token.',
            ], 401);
        }

        if (isset($decoded['exp']) && $decoded['exp'] < time()) {
            return response()->json([
                'success' => false,
                'message' => 'Token expired.',
            ], 401);
        }

        if (self::isLegacyTokenRevoked($token, $decoded)) {
            return response()->json([
                'success' => false,
                'message' => 'Token has been revoked.',
            ], 401);
        }

        $user = new User();
        $user->id = $decoded['id'];
        if (isset($decoded['email'])) {
            $user->email = $decoded['email'];
        }
        if (isset($decoded['name'])) {
            $user->name = $decoded['name'];
        }

        Auth::setUser($user);
        $request->setUserResolver(fn () => $user);

        return $next($request);
    }

    public static function revokeLegacyToken(string $token, array $decoded, bool $allDevices = false): void
    {
        $ttl = isset($decoded['exp'])
            ? max(1, (int) $decoded['exp'] - time())
            : self::LEGACY_TOKEN_TTL;

        Cache::put('revoked_legacy_token:' . hash('sha256', $token), true, $ttl);

        if ($allDevices && !empty($decoded['id'])) {
            Cache::put('revoked_legacy_user:' . $decoded['id'], microtime(true), self::LEGACY_TOKEN_TTL);
        }
    }

    private static function isLegacyTokenRevoked(string $token, array $decoded): bool
    {
        if (Cache::has('revoked_legacy_token:' . hash('sha256', $token))) {
            return true;
        }

        $revokedAt = Cache::get('revoked_legacy_user:' . $decoded['id']);
        if ($revokedAt !== null) {
            $issuedAt = isset($decoded['iat'])
                ? (float) $decoded['iat']
                : (isset($decoded['exp']) ? (float) ((int) $decoded['exp'] - self::LEGACY_TOKEN_TTL) : 0.0);

            if ($issuedAt <= (float) $revokedAt) {
                return true;
            }
        }

        return false;
    }
}
