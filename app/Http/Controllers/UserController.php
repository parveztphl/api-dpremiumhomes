<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use App\Models\UserReferralCode;
use App\Models\Wallet;
use App\Models\WalletTransaction;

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
     * Legacy action-based handler: /get-user.php?action=...
     */
    public function handleAction(Request $request)
    {
        $action = $request->query('action', '') ?: $request->input('action', '');

        switch ($action) {
            case 'authenticate-user':
                return $this->authenticateUser($request);
            case 'get-all-users':
                return $this->getAllUsers();
            case 'get-user-by-id':
                return $this->getUserById($request);
            case 'get-user-by-email':
                return $this->getUserByEmail($request);
            case 'get-users-by-property':
                return $this->getUsersByProperty($request);
            case 'get-user-flats':
                return $this->getUserFlats($request);
            default:
                return $this->respond(["success" => false, "message" => "Invalid action specified!"]);
        }
    }

    public function authenticateUser(Request $request)
    {
        $email = $request->input('email') ?? $request->query('email');
        $password = $request->input('password') ?? $request->query('password');

        if (!$email || !$password) {
            return $this->respond(["success" => false, "message" => "Email and password are required!"]);
        }

        $allUsers = $this->getUsersData()['users'] ?? [];
        $authenticatedUser = null;

        foreach ($allUsers as $user) {
            if (isset($user['email']) && strtolower($user['email']) === strtolower($email)) {
                if (isset($user['password']) && $user['password'] === $password) {
                    $authenticatedUser = $user;
                    break;
                } else {
                    return $this->respond(["success" => false, "message" => "Invalid password!"]);
                }
            }
        }

        if (!$authenticatedUser) {
            return $this->respond(["success" => false, "message" => "User not found!"]);
        }

        unset($authenticatedUser['password']);

        // Generate token (matching old format)
        $token = base64_encode(json_encode([
            'id' => $authenticatedUser['id'] ?? null,
            'email' => $authenticatedUser['email'] ?? null,
            'name' => $authenticatedUser['name'] ?? null,
            'exp' => time() + (7 * 24 * 60 * 60)
        ]));

        return $this->respond([
            "success" => true,
            "message" => "Authentication successful.",
            "token" => $token,
            "user" => $authenticatedUser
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

        $allUsers = $this->getUsersData()['users'] ?? [];
        $foundUser = collect($allUsers)->firstWhere('id', $userId);

        if (!$foundUser) return $this->respond(["success" => false, "message" => "User not found!"]);
        unset($foundUser['password']);

        return $this->respond(["success" => true, "message" => "User flats loaded successfully.", "user" => $foundUser]);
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
}
