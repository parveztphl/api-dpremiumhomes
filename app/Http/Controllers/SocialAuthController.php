<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class SocialAuthController extends Controller
{
    private const GOOGLE_TOKENINFO_URL = 'https://oauth2.googleapis.com/tokeninfo';
    private const GOOGLE_ISSUERS = [
        'accounts.google.com',
        'https://accounts.google.com',
    ];

    /**
     * Authenticate or auto-register a verified Google or Facebook user
     * and issue a Laravel Sanctum bearer token for Web & Mobile access.
     */
    public function login(Request $request): JsonResponse
    {
        $input = [
            'provider' => strtolower(trim((string) $request->input('provider', ''))),
            'token' => trim((string) (
                $request->input('token')
                ?? $request->input('id_token')
                ?? $request->input('access_token')
                ?? ''
            )),
        ];

        $validator = Validator::make($input, [
            'provider' => ['required', 'string', 'in:google,facebook'],
            'token' => ['required', 'string', 'min:10'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $provider = $input['provider'];
        $token = $input['token'];

        $verification = $provider === 'google'
            ? $this->verifyGoogleToken($token)
            : $this->verifyFacebookToken($token);

        if (!$verification['ok']) {
            return response()->json([
                'success' => false,
                'message' => $verification['message'],
            ], $verification['status']);
        }

        $profile = $verification['profile'];
        $providerColumn = $provider === 'google' ? 'google_id' : 'facebook_id';

        $resolution = DB::transaction(function () use ($provider, $providerColumn, $profile): array {
            $user = User::where($providerColumn, $profile['provider_id'])->first();

            if (!$user && !empty($profile['email'])) {
                $user = User::whereRaw('LOWER(email) = ?', [$profile['email']])->first();
            }

            if ($user) {
                if (!empty($user->{$providerColumn}) && (string) $user->{$providerColumn} !== $profile['provider_id']) {
                    return [
                        'conflict' => true,
                        'message' => "This email is already linked to another {$provider} account.",
                    ];
                }

                if (empty($user->{$providerColumn})) {
                    $user->{$providerColumn} = $profile['provider_id'];
                }

                if (empty($user->name) && !empty($profile['name'])) {
                    $user->name = $profile['name'];
                }

                if (empty($user->avatar) && !empty($profile['avatar'])) {
                    $user->avatar = $profile['avatar'];
                }

                if (empty($user->email) && !empty($profile['email'])) {
                    $emailTaken = User::whereRaw('LOWER(email) = ?', [$profile['email']])
                        ->where('id', '!=', $user->id)
                        ->exists();
                    if (!$emailTaken) {
                        $user->email = $profile['email'];
                    }
                }

                if (!$user->is_verified) {
                    $user->is_verified = true;
                }

                if (!$user->email_verified_at) {
                    $user->email_verified_at = now();
                }

                if ($user->isDirty()) {
                    $user->save();
                }

                return [
                    'conflict' => false,
                    'user' => $user,
                    'is_new_user' => false,
                ];
            }

            $user = User::create([
                'name' => $profile['name'],
                'avatar' => $profile['avatar'],
                'email' => $profile['email'],
                $providerColumn => $profile['provider_id'],
                'phone' => null,
                'password' => null,
                'is_client' => false,
                'is_verified' => true,
                'email_verified_at' => now(),
            ]);

            return [
                'conflict' => false,
                'user' => $user,
                'is_new_user' => true,
            ];
        });

        if (!empty($resolution['conflict'])) {
            return response()->json([
                'success' => false,
                'message' => $resolution['message'],
            ], 409);
        }

        /** @var User $user */
        $user = $resolution['user'];
        $sanctumToken = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Authentication successful.',
            'token' => $sanctumToken,
            'is_new_user' => $resolution['is_new_user'],
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'avatar' => $user->avatar,
                'profile_photo' => $user->profile_photo ? asset('storage/' . $user->profile_photo) : $user->avatar,
                'provider' => $provider,
                'is_client' => (bool) $user->is_client,
                'isClient' => (bool) $user->is_client,
                'is_verified' => (bool) $user->is_verified,
                'isVerified' => (bool) $user->is_verified,
            ],
        ], 200);
    }

    /**
     * Verify a Google ID token server-side via Google's tokeninfo endpoint.
     *
     * @return array{ok: bool, status?: int, message?: string, profile?: array<string, mixed>}
     */
    private function verifyGoogleToken(string $idToken): array
    {
        $allowedClientIds = config('services.google.client_ids', []);
        if (empty($allowedClientIds)) {
            Log::error('SocialAuthController: GOOGLE_CLIENT_IDS is not configured.');
            return [
                'ok' => false,
                'status' => 500,
                'message' => 'Google login is not configured on the server.',
            ];
        }

        try {
            // ponytail: remote tokeninfo call adds ~100ms per login; upgrade to cached Google JWKS RSA verification if login volume grows
            $response = Http::timeout(8)->get(self::GOOGLE_TOKENINFO_URL, [
                'id_token' => $idToken,
            ]);
        } catch (\Throwable $e) {
            Log::warning('SocialAuthController: Google tokeninfo request failed: ' . $e->getMessage());
            return [
                'ok' => false,
                'status' => 502,
                'message' => 'Unable to verify Google token at the moment.',
            ];
        }

        if (!$response->successful()) {
            return [
                'ok' => false,
                'status' => 401,
                'message' => 'Invalid or expired Google token.',
            ];
        }

        $payload = $response->json();
        if (!is_array($payload) || empty($payload['sub'])) {
            return [
                'ok' => false,
                'status' => 401,
                'message' => 'Invalid Google token payload.',
            ];
        }

        if (!in_array((string) ($payload['aud'] ?? ''), $allowedClientIds, true)) {
            return [
                'ok' => false,
                'status' => 401,
                'message' => 'Google token audience mismatch.',
            ];
        }

        if (!in_array((string) ($payload['iss'] ?? ''), self::GOOGLE_ISSUERS, true)) {
            return [
                'ok' => false,
                'status' => 401,
                'message' => 'Invalid Google token issuer.',
            ];
        }

        if (empty($payload['exp']) || !is_numeric($payload['exp']) || (int) $payload['exp'] <= time()) {
            return [
                'ok' => false,
                'status' => 401,
                'message' => 'Google token has expired.',
            ];
        }

        $emailVerified = $payload['email_verified'] ?? false;
        $email = isset($payload['email']) ? strtolower(trim((string) $payload['email'])) : '';

        if (($emailVerified !== true && $emailVerified !== 'true') || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return [
                'ok' => false,
                'status' => 401,
                'message' => 'Google account email is not verified.',
            ];
        }

        $fallbackName = explode('@', $email)[0] ?: 'Google User';
        $name = trim((string) ($payload['name'] ?? '')) ?: $fallbackName;

        return [
            'ok' => true,
            'profile' => [
                'provider_id' => (string) $payload['sub'],
                'email' => $email,
                'name' => $name,
                'avatar' => !empty($payload['picture']) ? (string) $payload['picture'] : null,
            ],
        ];
    }

    /**
     * Verify a Facebook user access token server-side via Graph API debug_token + /me.
     *
     * @return array{ok: bool, status?: int, message?: string, profile?: array<string, mixed>}
     */
    private function verifyFacebookToken(string $accessToken): array
    {
        $appId = trim((string) config('services.facebook.app_id', ''));
        $appSecret = trim((string) config('services.facebook.app_secret', ''));
        $graphVersion = trim((string) config('services.facebook.graph_version', 'v19.0')) ?: 'v19.0';

        if ($appId === '' || $appSecret === '') {
            Log::error('SocialAuthController: FACEBOOK_APP_ID or FACEBOOK_APP_SECRET is not configured.');
            return [
                'ok' => false,
                'status' => 500,
                'message' => 'Facebook login is not configured on the server.',
            ];
        }

        try {
            $debugResponse = Http::timeout(8)->get("https://graph.facebook.com/{$graphVersion}/debug_token", [
                'input_token' => $accessToken,
                'access_token' => "{$appId}|{$appSecret}",
            ]);
        } catch (\Throwable $e) {
            Log::warning('SocialAuthController: Facebook debug_token request failed: ' . $e->getMessage());
            return [
                'ok' => false,
                'status' => 502,
                'message' => 'Unable to verify Facebook token at the moment.',
            ];
        }

        if (!$debugResponse->successful()) {
            return [
                'ok' => false,
                'status' => 401,
                'message' => 'Invalid or expired Facebook token.',
            ];
        }

        $debugData = $debugResponse->json('data');
        if (
            !is_array($debugData)
            || ($debugData['is_valid'] ?? false) !== true
            || (string) ($debugData['app_id'] ?? '') !== $appId
            || empty($debugData['user_id'])
        ) {
            return [
                'ok' => false,
                'status' => 401,
                'message' => 'Invalid Facebook token.',
            ];
        }

        $expiresAt = (int) ($debugData['expires_at'] ?? 0);
        if ($expiresAt > 0 && $expiresAt <= time()) {
            return [
                'ok' => false,
                'status' => 401,
                'message' => 'Facebook token has expired.',
            ];
        }

        try {
            $profileResponse = Http::timeout(8)->get("https://graph.facebook.com/{$graphVersion}/me", [
                'fields' => 'id,name,email,picture.type(large)',
                'access_token' => $accessToken,
                'appsecret_proof' => hash_hmac('sha256', $accessToken, $appSecret),
            ]);
        } catch (\Throwable $e) {
            Log::warning('SocialAuthController: Facebook /me request failed: ' . $e->getMessage());
            return [
                'ok' => false,
                'status' => 502,
                'message' => 'Unable to fetch Facebook profile at the moment.',
            ];
        }

        if (!$profileResponse->successful()) {
            return [
                'ok' => false,
                'status' => 401,
                'message' => 'Unable to fetch verified Facebook profile.',
            ];
        }

        $profile = $profileResponse->json();
        if (
            !is_array($profile)
            || empty($profile['id'])
            || (string) $profile['id'] !== (string) $debugData['user_id']
        ) {
            return [
                'ok' => false,
                'status' => 401,
                'message' => 'Facebook profile verification failed.',
            ];
        }

        $rawEmail = isset($profile['email']) ? strtolower(trim((string) $profile['email'])) : '';
        $email = ($rawEmail !== '' && filter_var($rawEmail, FILTER_VALIDATE_EMAIL)) ? $rawEmail : null;
        $name = trim((string) ($profile['name'] ?? '')) ?: 'Facebook User';
        $avatar = !empty($profile['picture']['data']['url'])
            ? (string) $profile['picture']['data']['url']
            : null;

        return [
            'ok' => true,
            'profile' => [
                'provider_id' => (string) $profile['id'],
                'email' => $email,
                'name' => $name,
                'avatar' => $avatar,
            ],
        ];
    }
}
