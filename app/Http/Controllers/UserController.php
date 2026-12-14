<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use App\Models\UserReferralCode;
use App\Models\Wallet;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Services\ErpClientService;

class UserController extends Controller
{
    private function getUsersData()
    {
        $path = storage_path('app/json/user.json');
        if (!File::exists($path)) {
            return ['users' => []];
        }
        $content = File::get($path);
        return json_decode($content, true);
    }

    private function respond($data, $status = 200)
    {
        return response()->json($data, $status, [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }

    /**
     * Resolve a user's profile photo URL from local storage, avatar URL, ERP fields, or matching MySQL user.
     */
    private function resolveProfilePhotoUrl(?string $photo = null, ?string $fallback = null, ?string $email = null, $userId = null): ?string
    {
        $formatUrl = function (?string $raw): ?string {
            if (empty($raw) || !is_string($raw)) {
                return null;
            }
            $raw = trim($raw);
            if ($raw === '') {
                return null;
            }
            if (str_starts_with($raw, 'http://') || str_starts_with($raw, 'https://')) {
                return $raw;
            }
            if (str_starts_with($raw, 'profile-photos/') || str_starts_with($raw, '/profile-photos/')) {
                return asset('storage/' . ltrim($raw, '/'));
            }
            if (str_starts_with($raw, 'storage/') || str_starts_with($raw, '/storage/')) {
                return asset(ltrim($raw, '/'));
            }
            $erpBaseUrl = rtrim(env('ERP_SYSTEM_URL', 'https://thepremiumhomesltd.com/TPHL-ERP'), '/');
            return $erpBaseUrl . '/' . ltrim($raw, '/');
        };

        if ($url = $formatUrl($photo)) {
            return $url;
        }
        if ($url = $formatUrl($fallback)) {
            return $url;
        }

        // Check local users table by ID or email for uploaded profile_photo / social avatar
        try {
            $localUser = null;
            if (!empty($userId)) {
                $localUser = User::find($userId);
            }
            if (!$localUser && !empty($email)) {
                $localUser = User::whereRaw('LOWER(email) = ?', [strtolower(trim($email))])->first();
            }
            if ($localUser) {
                return $formatUrl($localUser->profile_photo) ?? $formatUrl($localUser->avatar);
            }
        } catch (\Throwable $e) {
            // Ignore lookup errors and return null
        }

        return null;
    }

    /**
     * Legacy action-based handler: /get-user.php?action=...
     */
    public function handleAction(Request $request)
    {
        $action = $request->query('action', '') ?: $request->input('action', '');

        if ($action === 'authenticate-user') {
            return $this->authenticateUser($request);
        }

        return app(\App\Http\Middleware\VerifyCustomToken::class)->handle($request, function ($req) use ($action) {
            switch ($action) {
                case 'get-all-users':
                    return $this->getAllUsers();
                case 'get-user-by-id':
                    return $this->getUserById($req);
                case 'get-user-by-email':
                    return $this->getUserByEmail($req);
                case 'get-users-by-property':
                    return $this->getUsersByProperty($req);
                case 'get-user-flats':
                    return $this->getUserFlats($req);
                default:
                    return $this->respond(["success" => false, "message" => "Invalid action specified!"]);
            }
        });
    }

    public function authenticateUser(Request $request)
{
    // =========================================================
    // 1. Get email and password from request
    // =========================================================

    $email = trim(
        $request->input('email')
        ?? $request->json('email')
        ?? $request->query('email')
        ?? ''
    );

    $password =
        $request->input('password')
        ?? $request->json('password')
        ?? $request->query('password')
        ?? '';

    // Fallback for raw JSON body
    if (!$email || !$password) {
        $raw = json_decode($request->getContent(), true) ?: [];

        if (empty($email) && !empty($raw['email'])) {
            $email = trim($raw['email']);
        }

        if (empty($password) && !empty($raw['password'])) {
            $password = $raw['password'];
        }
    }

    if (!$email || !$password) {
        return $this->respond([
            "success" => false,
            "message" => "Email and password are required!"
        ]);
    }

    $emailLower = strtolower(trim($email));


    // =========================================================
    // 2. Load JSON user
    //    We load this early because JSON savedProperties can
    //    also be used with MySQL / ERP users.
    // =========================================================

    $allJsonUsers = $this->getUsersData()['users'] ?? [];

    $jsonUser = collect($allJsonUsers)->first(function ($user) use ($emailLower) {
        return isset($user['email'])
            && strtolower(trim($user['email'])) === $emailLower;
    });


    // =========================================================
    // 3. FIRST PRIORITY: MySQL users table
    // =========================================================

    $dbUser = User::whereRaw('LOWER(email) = ?', [$emailLower])->first();

    if ($dbUser) {

        // -----------------------------------------------------
        // Verify MySQL password
        // -----------------------------------------------------

        if (!empty($dbUser->password) && Hash::check($password, $dbUser->password)) {

            // -------------------------------------------------
            // Email verification check
            // -------------------------------------------------

            if (!$dbUser->is_verified) {
                return $this->respond([
                    "success" => false,
                    "message" => "Please verify your email before logging in."
                ], 403);
            }

            // -------------------------------------------------
            // Generate Laravel Sanctum token
            // -------------------------------------------------

            $token = $dbUser->createToken('auth_token')->plainTextToken;

            // -------------------------------------------------
            // Get savedProperties from JSON if available
            // -------------------------------------------------


            // -------------------------------------------------
            // Prepare user response
            // -------------------------------------------------

            $userData = [
                'id' => $dbUser->id,
                'name' => $dbUser->name,
                'email' => $dbUser->email,
                'phone' => $dbUser->phone,
                'profile_photo' => $this->resolveProfilePhotoUrl($dbUser->profile_photo, $dbUser->avatar),

                'is_client' => (bool) $dbUser->is_client,
                'isClient' => (bool) $dbUser->is_client,

                'is_verified' => (bool) $dbUser->is_verified,
                'isVerified' => (bool) $dbUser->is_verified,
            ];

            return $this->respond([
                "success" => true,
                "message" => "Authentication successful.",
                "token" => $token,
                "user" => $userData
            ]);
        }

        // If MySQL user exists but password is wrong,
        // continue with ERP / JSON legacy authentication.
        //
        // As discussed, normally this user will not exist
        // in those sources, so no conflict is expected.
    }


    // =========================================================
    // 4. SECOND PRIORITY: ERP onboard_clients table
    // =========================================================

    try {

        $onboardMatches = DB::connection('erp_db')
            ->table('onboard_clients')
            ->where(function ($query) use ($emailLower) {
                $query
                    ->whereRaw('LOWER(login_email) = ?', [$emailLower])
                    ->orWhereRaw('LOWER(email) = ?', [$emailLower]);
            })
            ->orderByRaw('LOWER(login_email) = ? DESC', [$emailLower])
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get();

        if ($onboardMatches->isNotEmpty()) {

            // -------------------------------------------------
            // Verify ERP password across matching accounts
            // -------------------------------------------------

            $onboard = null;
            $isPasswordValid = false;

            foreach ($onboardMatches as $candidate) {
                $candPass = $candidate->password ?? '';
                if (($candPass !== '' && password_verify($password, $candPass)) || (isset($candidate->password) && $candPass === $password)) {
                    $onboard = $candidate;
                    $isPasswordValid = true;
                    break;
                }
            }

            if (!$isPasswordValid || !$onboard) {
                return $this->respond([
                    "success" => false,
                    "message" => "Invalid password!"
                ]);
            }


            // -------------------------------------------------
            // Resolve lead ID
            // -------------------------------------------------

            $leadId = $onboard->lead_id ?? null;

            if (!$leadId && !empty($onboard->lead_booking_id)) {

                $booking = DB::connection('erp_db')
                    ->table('lead_bookings')
                    ->where('id', $onboard->lead_booking_id)
                    ->first();

                if ($booking) {
                    $leadId = $booking->lead_id;
                }
            }


            // -------------------------------------------------
            // Get lead information
            // -------------------------------------------------

            $lead = null;

            if ($leadId) {
                $lead = DB::connection('erp_db')
                    ->table('leads')
                    ->where('id', $leadId)
                    ->first();
            }

            $phone = $lead
                ? ($lead->phone ?: $lead->phone_number)
                : '';

            $userName = $lead
                ? $lead->full_name
                : ($onboard->login_email ?: $onboard->email);


            // -------------------------------------------------
            // Build dynamic savedProperties
            // -------------------------------------------------

            $savedProperties = ErpClientService::buildDynamicSavedProperties(
                $leadId,
                $phone,
                $onboard->login_email ?: $onboard->email
            );


            // -------------------------------------------------
            // If dynamic properties are empty, use JSON
            // -------------------------------------------------

            if (empty($savedProperties) && $jsonUser) {
                $savedProperties = $jsonUser['savedProperties'] ?? [];
            }


            // -------------------------------------------------
            // Build authenticated user
            // -------------------------------------------------

            $onboardEmail = $onboard->login_email ?: $onboard->email;
            $onboardId = (int) ($leadId ?: $onboard->id);
            $authenticatedUser = [
                'id' => $onboardId,

                'email' => $onboardEmail,

                'name' => $userName,

                'phone' => $phone,

                'profile_photo' => $this->resolveProfilePhotoUrl(
                    $onboard->profile_photo ?? $onboard->lead_image ?? $onboard->image ?? null,
                    $jsonUser['profile_photo'] ?? $jsonUser['image'] ?? null,
                    $onboardEmail,
                    $onboardId
                ),

                'savedProperties' => $savedProperties,

                'lastUpdated' => date('Y-m-d')
            ];


            // -------------------------------------------------
            // Generate legacy token
            // -------------------------------------------------

            $token = base64_encode(json_encode([
                'id' => $authenticatedUser['id'],
                'email' => $authenticatedUser['email'],
                'name' => $authenticatedUser['name'],
                'iat' => microtime(true),
                'exp' => time() + (7 * 24 * 60 * 60)
            ]));


            return $this->respond([
                "success" => true,
                "message" => "Authentication successful.",
                "token" => $token,
                "user" => $authenticatedUser
            ]);
        }

    } catch (\Exception $e) {

        \Log::warning(
            "UserController authenticateUser local ERP DB failed: "
            . $e->getMessage()
        );
    }


    // =========================================================
    // 5. THIRD PRIORITY: ERP REST API
    // =========================================================

    try {

        $erpApiUrl = env(
            'ERP_SYSTEM_URL',
            env(
                'ERP_API_URL',
                'https://thepremiumhomesltd.com/TPHL-ERP'
            )
        );

        $erpApiKey = env(
            'ERP_API_KEY',
            'tphl_erp_key_9f8e7d6c5b4a392817065'
        );


        $response = \Illuminate\Support\Facades\Http
            ::withHeaders([
                'x-api-key' => $erpApiKey
            ])
            ->timeout(8)
            ->post(
                rtrim($erpApiUrl, '/') . '/api/client-authenticate',
                [
                    'email' => $emailLower,
                    'password' => $password
                ]
            );


        // -----------------------------------------------------
        // Successful ERP API authentication
        // -----------------------------------------------------

        if ($response->successful()) {

            $resData = $response->json();

            if (
                !empty($resData['success'])
                && !empty($resData['client'])
            ) {

                $authenticatedUser = $resData['client'];


                // -------------------------------------------------
                // Find static JSON user
                // -------------------------------------------------

                $staticUser =
                    ErpClientService::findStaticUser($emailLower)
                    ?? ErpClientService::findStaticUser(
                        $authenticatedUser['phone'] ?? ''
                    )
                    ?? ErpClientService::findStaticUser(
                        $authenticatedUser['id'] ?? ''
                    );


                // -------------------------------------------------
                // Enrich savedProperties
                // -------------------------------------------------

                if (
                    $staticUser
                    && !empty($staticUser['savedProperties'])
                ) {

                    // If ERP API didn't provide savedProperties
                    if (empty($authenticatedUser['savedProperties'])) {

                        $authenticatedUser['savedProperties'] =
                            $staticUser['savedProperties'];

                    } else {

                        // Merge missing property information
                        $staticProps =
                            $staticUser['savedProperties'];

                        foreach (
                            $authenticatedUser['savedProperties']
                            as &$property
                        ) {

                            $matchedProperty = collect($staticProps)
                                ->first(function ($staticProperty) use ($property) {

                                    $propertyFlat =
                                        strtoupper(
                                            preg_replace(
                                                '/[^A-Z0-9]/i',
                                                '',
                                                $property['flatNo'] ?? ''
                                            )
                                        );

                                    $staticFlat =
                                        strtoupper(
                                            preg_replace(
                                                '/[^A-Z0-9]/i',
                                                '',
                                                $staticProperty['flatNo'] ?? ''
                                            )
                                        );

                                    return $propertyFlat
                                        && $staticFlat
                                        && $propertyFlat === $staticFlat;
                                })
                                ?? ($staticProps[0] ?? null);


                            if ($matchedProperty) {

                                if (
                                    empty($property['videoLink'])
                                    && !empty($matchedProperty['videoLink'])
                                ) {
                                    $property['videoLink'] =
                                        $matchedProperty['videoLink'];
                                }


                                if (
                                    empty($property['videoLink2'])
                                    && !empty($matchedProperty['videoLink2'])
                                ) {
                                    $property['videoLink2'] =
                                        $matchedProperty['videoLink2'];
                                }


                                if (
                                    empty($property['moneyReceiptLink'])
                                    && !empty($matchedProperty['moneyReceiptLink'])
                                ) {
                                    $property['moneyReceiptLink'] =
                                        $matchedProperty['moneyReceiptLink'];
                                }


                                if (
                                    empty($property['purchaseDetailsLink'])
                                    && !empty($matchedProperty['purchaseDetailsLink'])
                                ) {
                                    $property['purchaseDetailsLink'] =
                                        $matchedProperty['purchaseDetailsLink'];
                                }


                                if (
                                    empty($property['image'])
                                    && !empty($matchedProperty['image'])
                                ) {
                                    $property['image'] =
                                        $matchedProperty['image'];
                                }


                                if (
                                    empty($property['location'])
                                    && !empty($matchedProperty['location'])
                                ) {
                                    $property['location'] =
                                        $matchedProperty['location'];
                                }


                                if (
                                    empty($property['estimatedDate'])
                                    && !empty($matchedProperty['estimatedDate'])
                                ) {
                                    $property['estimatedDate'] =
                                        $matchedProperty['estimatedDate'];
                                }

                                if (
                                    empty($property['flatSize'])
                                    && !empty($matchedProperty['flatSize'])
                                ) {
                                    $property['flatSize'] =
                                        $matchedProperty['flatSize'];
                                }

                                foreach (['bedrooms', 'bathrooms', 'balcony'] as $roomKey) {
                                    if (
                                        (!isset($property[$roomKey]) || $property[$roomKey] === '' || $property[$roomKey] === null)
                                        && isset($matchedProperty[$roomKey])
                                        && $matchedProperty[$roomKey] !== ''
                                    ) {
                                        $property[$roomKey] = (int) $matchedProperty[$roomKey];
                                    }
                                }
                            }
                        }

                        unset($property);
                    }
                }
                
                // Force sanitize any wrong image paths that leaked from ERP API or user.json and normalize flatSize/size_sqft
                if (isset($authenticatedUser['savedProperties'])) {
                    $erpBaseUrl = rtrim(env('ERP_SYSTEM_URL', 'https://thepremiumhomesltd.com/TPHL-ERP'), '/');
                    foreach ($authenticatedUser['savedProperties'] as &$sProp) {
                        if (isset($sProp['image']) && str_contains($sProp['image'], 'api.dpremiumhomes.com/assets/Property/')) {
                            $filename = basename(parse_url($sProp['image'], PHP_URL_PATH));
                            $sProp['image'] = $erpBaseUrl . "/public/uploads/projects/" . $filename;
                        }

                        $rawSize = $sProp['flatSize'] ?? $sProp['size_sqft'] ?? $sProp['sqft'] ?? '';
                        $cleanVal = preg_replace('/[^\d.]/', '', (string) $rawSize);
                        if ($cleanVal !== '' && is_numeric($cleanVal) && (float) $cleanVal > 0) {
                            $numVal = (float) $cleanVal;
                            $sProp['flatSize'] = (string) $numVal . ' sqft';
                            $sProp['size_sqft'] = floor($numVal) == $numVal ? (int) $numVal : $numVal;
                            $sProp['sqft'] = $sProp['size_sqft'];
                        } else {
                            if (!array_key_exists('size_sqft', $sProp)) {
                                $sProp['size_sqft'] = null;
                            }
                            if (!array_key_exists('sqft', $sProp)) {
                                $sProp['sqft'] = null;
                            }
                        }
                    }
                    unset($sProp);
                }


                // Ensure profile_photo is always included on ERP API login response
                $authenticatedUser['profile_photo'] = $this->resolveProfilePhotoUrl(
                    $authenticatedUser['profile_photo'] ?? $authenticatedUser['lead_image'] ?? $authenticatedUser['image'] ?? null,
                    $authenticatedUser['avatar'] ?? null,
                    $authenticatedUser['email'] ?? $emailLower,
                    $authenticatedUser['id'] ?? null
                );

                // -------------------------------------------------
                // Generate legacy ERP token
                // -------------------------------------------------

                $token = base64_encode(json_encode([
                    'id' => $authenticatedUser['id'] ?? null,
                    'email' => $authenticatedUser['email'] ?? null,
                    'name' => $authenticatedUser['name'] ?? null,
                    'iat' => microtime(true),
                    'exp' => time() + (7 * 24 * 60 * 60)
                ]));


                return $this->respond([
                    "success" => true,
                    "message" => "Authentication successful.",
                    "token" => $token,
                    "user" => $authenticatedUser
                ]);
            }

        } elseif ($response->status() === 401) {

            $resData = $response->json();

            return $this->respond([
                "success" => false,
                "message" => $resData['message'] ?? "Invalid password!"
            ]);
        }

    } catch (\Exception $apiException) {

        \Log::warning(
            "UserController authenticateUser ERP API failed: "
            . $apiException->getMessage()
        );
    }


    // =========================================================
    // 6. FOURTH PRIORITY: Static user.json (DISABLED)
    // =========================================================
    // Fallback to user.json has been disabled.
    /*
    if ($jsonUser) {

        if (
            isset($jsonUser['password'])
            && $jsonUser['password'] === $password
        ) {

            // Never return password to frontend
            unset($jsonUser['password']);


            // -------------------------------------------------
            // Generate legacy token
            // -------------------------------------------------

            $token = base64_encode(json_encode([
                'id' => $jsonUser['id'] ?? null,
                'email' => $jsonUser['email'] ?? null,
                'name' => $jsonUser['name'] ?? null,
                'exp' => time() + (7 * 24 * 60 * 60)
            ]));


            return $this->respond([
                "success" => true,
                "message" => "Authentication successful.",
                "token" => $token,
                "user" => $jsonUser
            ]);
        }

        return $this->respond([
            "success" => false,
            "message" => "Invalid password!"
        ]);
    }
    */


    // =========================================================
    // 7. No password-based user matched
    // =========================================================

    if ($dbUser && empty($dbUser->password) && ($dbUser->google_id || $dbUser->facebook_id)) {
        $providers = array_values(array_filter([
            $dbUser->google_id ? 'Google' : null,
            $dbUser->facebook_id ? 'Facebook' : null,
        ]));
        $providerText = !empty($providers) ? implode(' or ', $providers) : 'social login';

        return $this->respond([
            "success" => false,
            "message" => "This account uses {$providerText}. Please continue with {$providerText}."
        ], 400);
    }

    return $this->respond([
        "success" => false,
        "message" => "User not found!"
    ]);
}

    public function getAllUsers()
    {
        $allUsers = $this->getUsersData()['users'] ?? [];
        $usersWithoutPasswords = array_map(function($user) {
            unset($user['password']);
            return $user;
        }, $allUsers);

        return $this->respond([
            "success" => true,
            "message" => "All users loaded successfully.",
            "users" => array_values($usersWithoutPasswords)
        ]);
    }

    public function getUserById(Request $request, $id = null)
    {
        $id = $id ?? $request->query('id') ?? 0;
        if (!$id) return $this->respond(["success" => false, "message" => "User ID not specified!"]);

        // Try ErpClientService first
        $resolved = ErpClientService::resolveClient($id);
        if (!empty($resolved['lead_id']) || !empty($resolved['static_user'])) {
            $leadId = $resolved['lead_id'];
            $props = ErpClientService::buildDynamicSavedProperties($leadId, $resolved['phone'], $resolved['email']);
            
            $resolvedId = (int)($leadId ?: ($resolved['static_user']['id'] ?? $id));
            $userData = [
                'id'              => $resolvedId,
                'name'            => $resolved['name'],
                'phone'           => $resolved['phone'],
                'email'           => $resolved['email'],
                'profile_photo'   => $this->resolveProfilePhotoUrl(
                    $resolved['static_user']['profile_photo'] ?? $resolved['static_user']['image'] ?? null,
                    null,
                    $resolved['email'] ?? null,
                    $resolvedId
                ),
                'savedProperties' => $props,
                'lastUpdated'     => date('Y-m-d')
            ];

            return $this->respond(["success" => true, "message" => "User loaded successfully.", "user" => $userData]);
        }

        $allUsers = $this->getUsersData()['users'] ?? [];
        $foundUser = collect($allUsers)->firstWhere('id', $id);

        if (!$foundUser) return $this->respond(["success" => false, "message" => "User not found!"]);
        unset($foundUser['password']);

        return $this->respond(["success" => true, "message" => "User loaded successfully.", "user" => $foundUser]);
    }

    public function getUserByEmail(Request $request, $email = null)
    {
        $email = $email ?? $request->query('email') ?? '';
        if (!$email) return $this->respond(["success" => false, "message" => "Email not specified!"]);

        $resolved = ErpClientService::resolveClient($email);
        if (!empty($resolved['lead_id']) || !empty($resolved['static_user'])) {
            $leadId = $resolved['lead_id'];
            $props = ErpClientService::buildDynamicSavedProperties($leadId, $resolved['phone'], $resolved['email']);

            $resolvedId = (int)($leadId ?: ($resolved['static_user']['id'] ?? 0));
            $userData = [
                'id'              => $resolvedId,
                'name'            => $resolved['name'],
                'phone'           => $resolved['phone'],
                'email'           => $resolved['email'],
                'profile_photo'   => $this->resolveProfilePhotoUrl(
                    $resolved['static_user']['profile_photo'] ?? $resolved['static_user']['image'] ?? null,
                    null,
                    $resolved['email'] ?? $email,
                    $resolvedId
                ),
                'savedProperties' => $props,
                'lastUpdated'     => date('Y-m-d')
            ];

            return $this->respond(["success" => true, "message" => "User loaded successfully.", "user" => $userData]);
        }

        $allUsers = $this->getUsersData()['users'] ?? [];
        $foundUser = collect($allUsers)->first(function ($user) use ($email) {
            return isset($user['email']) && strtolower($user['email']) === strtolower($email);
        });

        if (!$foundUser) return $this->respond(["success" => false, "message" => "User not found!"]);
        unset($foundUser['password']);

        return $this->respond(["success" => true, "message" => "User loaded successfully.", "user" => $foundUser]);
    }

    public function getUsersByProperty(Request $request, $propertyId = null)
    {
        $propertyId = $propertyId ?? $request->query('property_id') ?? $request->query('propertyId') ?? 0;
        if (!$propertyId) return $this->respond(["success" => false, "message" => "Property ID not specified!"]);

        $allUsers = $this->getUsersData()['users'] ?? [];
        $propertyUsers = [];
        
        foreach ($allUsers as $user) {
            $savedProperties = $user['savedProperties'] ?? [];
            $hasProperty = false;
            foreach ($savedProperties as $prop) {
                if (is_array($prop) && isset($prop['id']) && $prop['id'] == $propertyId) {
                    $hasProperty = true;
                    break;
                } elseif (is_scalar($prop) && $prop == $propertyId) {
                    $hasProperty = true;
                    break;
                }
            }
            if ($hasProperty) {
                unset($user['password']);
                $propertyUsers[] = $user;
            }
        }

        return $this->respond([
            "success" => true,
            "message" => "Users for property loaded successfully.",
            "propertyId" => (int)$propertyId,
            "users" => $propertyUsers
        ]);
    }

    public function getUserFlats(Request $request, $userId = null)
    {
        $userId = $userId ?? $request->query('user_id') ?? $request->query('userId') ?? 0;
        if (!$userId) return $this->respond(["success" => false, "message" => "User ID not specified!"]);

        $resolved = ErpClientService::resolveClient($userId);
        if (!empty($resolved['lead_id']) || !empty($resolved['static_user'])) {
            $leadId = $resolved['lead_id'];
            $props = ErpClientService::buildDynamicSavedProperties($leadId, $resolved['phone'], $resolved['email']);

            $userData = [
                'id'              => (int)($leadId ?: ($resolved['static_user']['id'] ?? $userId)),
                'name'            => $resolved['name'],
                'phone'           => $resolved['phone'],
                'email'           => $resolved['email'],
                'savedProperties' => $props,
                'lastUpdated'     => date('Y-m-d')
            ];

            return $this->respond(["success" => true, "message" => "User flats loaded successfully.", "user" => $userData]);
        }

        $allUsers = $this->getUsersData()['users'] ?? [];
        $foundUser = collect($allUsers)->firstWhere('id', $userId);

        if (!$foundUser) return $this->respond(["success" => false, "message" => "User not found!"]);
        unset($foundUser['password']);

        return $this->respond(["success" => true, "message" => "User flats loaded successfully.", "user" => $foundUser]);
    }

    public function getGuestUsers(Request $request)
    {
        $allUsers = User::where('is_client', false)->get()->toArray();
        $guestUsers = array_filter($allUsers, function ($user) {
            return isset($user['is_client']) && $user['is_client'] === false;
        });

        // Remove passwords
        $guestUsers = array_map(function ($user) {
            unset($user['password']);
            $user['profile_photo'] = $this->resolveProfilePhotoUrl($user['profile_photo'] ?? null, $user['avatar'] ?? null);
            return $user;
        }, $guestUsers);

        return $this->respond([
            "success" => true,
            "message" => "Guest users loaded successfully.",
            "users" => array_values($guestUsers)
        ]);
    }

    public function getReferralDetails(Request $request, $id = null)
    {
        $id = $id ?? $request->query('id') ?? 0;
        if (!$id) return $this->respond(["success" => false, "message" => "User ID not specified!"], 400);

        $allUsers = $this->getUsersData()['users'] ?? [];
        $user = collect($allUsers)->firstWhere('id', $id);
        if (!$user) {
            return $this->respond(["success" => false, "message" => "User not found!"], 404);
        }

        // 1. Get or create user referral code
        $refRecord = UserReferralCode::where('user_id', $id)->first();
        if (!$refRecord) {
            // Auto generate code: e.g. REF-SUMON1
            $initials = '';
            if (!empty($user['name'])) {
                $cleanName = preg_replace('/[^a-zA-Z\s]/', '', $user['name']);
                $words = explode(' ', $cleanName);
                foreach ($words as $w) {
                    if (!empty($w)) $initials .= strtoupper($w[0]);
                }
            }
            if (empty($initials)) $initials = 'USR';
            $code = 'REF-' . $initials . $id;
            
            // Ensure uniqueness
            $tries = 0;
            $originalCode = $code;
            while (UserReferralCode::where('referral_code', $code)->exists() && $tries < 100) {
                $code = $originalCode . rand(10, 99);
                $tries++;
            }

            $refRecord = UserReferralCode::create([
                'user_id' => $id,
                'referral_code' => $code
            ]);
        }

        // 2. Get or create wallet
        $wallet = Wallet::firstOrCreate(
            ['user_id' => $id],
            ['balance' => 0.00]
        );

        // 3. Get transactions with auction details
        $transactions = WalletTransaction::where('user_id', $id)
            ->with('auction')
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($tx) {
                return [
                    'id' => $tx->id,
                    'amount' => (float)$tx->amount,
                    'status' => $tx->status,
                    'message' => $tx->message,
                    'date' => $tx->created_at->toDateTimeString(),
                    'auction_id' => $tx->auction_id,
                    'auction_name' => $tx->auction?->property_name ?? 'Unknown Property',
                    'property_slug' => $tx->auction?->property_slug,
                    'property_image' => $tx->auction?->property_image,
                    'referred_friend' => $tx->auction?->winner_user_name ?? 'Anonymous Friend',
                ];
            });

        // 4. Calculate referred clients and pending referrals
        $code = $refRecord->referral_code;

        $referred_clients_count = \App\Models\Bid::where('referral_code', $code)
            ->where('user_id', '!=', $id)
            ->distinct('user_id')
            ->count('user_id');

        $winning_user_ids = \App\Models\Auction::where('referral_code_used', $code)
            ->where('status', 'completed')
            ->pluck('winner_user_id')
            ->toArray();

        $pending_referrals_count = \App\Models\Bid::where('referral_code', $code)
            ->where('user_id', '!=', $id)
            ->whereNotIn('user_id', $winning_user_ids)
            ->distinct('user_id')
            ->count('user_id');

        return $this->respond([
            "success" => true,
            "referral_code" => $refRecord->referral_code,
            "wallet_balance" => (float)$wallet->balance,
            "referred_clients_count" => $referred_clients_count,
            "pending_referrals_count" => $pending_referrals_count,
            "transactions" => $transactions
        ]);
    }

    public function logout(Request $request)
    {
        $allDevices = $request->boolean('all_devices', false);
        $token = $request->bearerToken();

        if ($token && str_contains($token, '|')) {
            $user = $request->user();
            if ($allDevices) {
                $user?->tokens()->delete();
            } else {
                $user?->currentAccessToken()?->delete();
            }
        } elseif ($token) {
            $raw = base64_decode($token, true);
            $decoded = $raw !== false ? json_decode($raw, true) : null;
            if (is_array($decoded)) {
                \App\Http\Middleware\VerifyCustomToken::revokeLegacyToken($token, $decoded, $allDevices);
            }
        }

        return $this->respond([
            'success' => true,
            'message' => $allDevices
                ? 'Logged out from all devices successfully.'
                : 'Logged out successfully.',
        ]);
    }
}
