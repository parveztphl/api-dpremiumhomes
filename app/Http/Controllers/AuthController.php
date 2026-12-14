<?php

namespace App\Http\Controllers;

use App\Mail\VerifyOtpMail;
use App\Models\EmailVerification;
use App\Models\User;
use App\Services\ErpClientService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    /**
     * Register a new user and send a 6-digit OTP to their email.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function register(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string', 'min:8'],
            'purposes' => ['nullable', 'string', 'max:255'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $email = strtolower(trim($request->email));

        $user = User::create([
            'name' => trim($request->name),
            'email' => $email,
            'phone' => trim($request->phone),
            'password' => $request->password,
            'purposes' => $request->input('purposes'),
            'is_client' => false,
            'is_verified' => false,
            'email_verified_at' => null,
        ]);

        // Generate 6-digit OTP
        $otp = (string) random_int(100000, 999999);

        // Invalidate any previous OTP records for this email
        EmailVerification::where('email', $email)->delete();

        // Store hashed OTP valid for 10 minutes
        EmailVerification::create([
            'email' => $email,
            'otp' => Hash::make($otp),
            'expires_at' => Carbon::now()->addMinutes(10),
        ]);

        // Send OTP email
        $this->sendOtpEmail($user->email, $otp);

        return response()->json([
            'success' => true,
            'message' => 'Registration successful. A 6-digit verification code has been sent to your email.',
            'data' => [
                'email' => $user->email,
            ],
        ], 201);
    }

    /**
     * Verify the 6-digit OTP, mark user as verified, and return an auth token.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function verifyOtp(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'email' => ['required', 'string', 'email'],
            'otp' => ['required', 'digits:6'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $email = strtolower(trim($request->email));

        // 1. Find user by email
        $user = User::where('email', $email)->first();
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User not found.',
            ], 404);
        }

        // 2. Find latest active OTP record for email
        $verification = EmailVerification::where('email', $email)
            ->latest('id')
            ->first();

        if (!$verification) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid or expired verification code.',
            ], 400);
        }

        // 3. Check expiration
        if (Carbon::now()->isAfter($verification->expires_at)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid or expired verification code.',
            ], 400);
        }

        // 4. Verify OTP against hashed value
        if (!Hash::check((string) $request->otp, $verification->otp)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid or expired verification code.',
            ], 400);
        }

        // 5. Update user verification status
        $user->is_verified = true;
        $user->email_verified_at = Carbon::now();
        $user->save();

        // 6. Delete OTP records so it cannot be reused
        EmailVerification::where('email', $email)->delete();

        // 7. Generate authentication token
        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Email verified successfully!',
            'data' => [
                'token' => $token,
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'profile_photo' => $user->profile_photo ? asset('storage/' . $user->profile_photo) : null,
                    'is_client' => (bool) $user->is_client,
                    'isClient' => (bool) $user->is_client,
                    'is_verified' => (bool) $user->is_verified,
                    'isVerified' => (bool) $user->is_verified,
                ],
            ],
        ], 200);
    }

    /**
     * Resend a new OTP with cooldown rate limiting.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function resendOtp(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'email' => ['required', 'string', 'email'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $email = strtolower(trim($request->email));

        // 1. Find user and check if verified
        $user = User::where('email', $email)->first();
        if (!$user || $user->is_verified) {
            return response()->json([
                'success' => false,
                'message' => 'User not found or already verified.',
            ], 400);
        }

        // 2. Cooldown check: 60 seconds
        $recentOtp = EmailVerification::where('email', $email)
            ->where('created_at', '>=', Carbon::now()->subSeconds(60))
            ->first();

        if ($recentOtp) {
            return response()->json([
                'success' => false,
                'message' => 'Please wait before requesting a new verification code.',
            ], 429);
        }

        // 3. Delete previous OTPs
        EmailVerification::where('email', $email)->delete();

        // 4. Generate new 6-digit OTP
        $otp = (string) random_int(100000, 999999);

        // 5. Store hashed OTP valid for 10 minutes
        EmailVerification::create([
            'email' => $email,
            'otp' => Hash::make($otp),
            'expires_at' => Carbon::now()->addMinutes(10),
        ]);

        // 6. Send OTP email
        $this->sendOtpEmail($user->email, $otp);

        return response()->json([
            'success' => true,
            'message' => 'A new verification code has been sent to your email.',
        ], 200);
    }

    /**
     * Send a 6-digit password reset OTP to the registered email.
     */
    public function forgotPassword(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'email' => ['required', 'string', 'email'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $email = strtolower(trim($request->email));

        $user = User::where('email', $email)->first();
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User not found.',
            ], 404);
        }

        // Cooldown check: 60 seconds
        $existing = DB::table('password_reset_tokens')->where('email', $email)->first();
        if ($existing && $existing->created_at && Carbon::parse($existing->created_at)->gte(Carbon::now()->subSeconds(60))) {
            return response()->json([
                'success' => false,
                'message' => 'Please wait before requesting a new password reset code.',
            ], 429);
        }

        $otp = (string) random_int(100000, 999999);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $email],
            [
                'token' => Hash::make($otp),
                'created_at' => Carbon::now(),
            ]
        );

        $this->sendOtpEmail($user->email, $otp, 'Your Password Reset Code - The Premium Homes LTD');

        return response()->json([
            'success' => true,
            'message' => 'A 6-digit password reset code has been sent to your email.',
            'data' => [
                'email' => $user->email,
            ],
        ], 200);
    }

    /**
     * Verify the 6-digit password reset OTP before resetting the password.
     */
    public function verifyForgotPasswordOtp(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'email' => ['required', 'string', 'email'],
            'otp' => ['required', 'digits:6'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $email = strtolower(trim($request->email));
        $result = $this->validatePasswordResetOtp($email, (string) $request->otp);
        if ($result instanceof JsonResponse) {
            return $result;
        }

        return response()->json([
            'success' => true,
            'message' => 'OTP verified successfully. You may now reset your password.',
            'data' => [
                'email' => $email,
            ],
        ], 200);
    }

    /**
     * Verify the 6-digit OTP and directly update the user's password.
     */
    public function resetPassword(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'email' => ['required', 'string', 'email'],
            'otp' => ['required', 'digits:6'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $email = strtolower(trim($request->email));
        $result = $this->validatePasswordResetOtp($email, (string) $request->otp);
        if ($result instanceof JsonResponse) {
            return $result;
        }

        /** @var User $user */
        $user = $result;
        $user->password = $request->password;
        $user->save();

        // Invalidate OTP and revoke existing auth tokens
        DB::table('password_reset_tokens')->where('email', $email)->delete();
        $user->tokens()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Password has been reset successfully.',
        ], 200);
    }

    /**
     * Change the authenticated user's password after verifying their current password.
     */
    public function changePassword(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:6', 'confirmed', 'different:current_password'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $user = $request->user();

        if (empty($user->password) || !Hash::check($request->current_password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Current password is incorrect.',
            ], 400);
        }

        $user->password = $request->password;
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Password changed successfully.',
        ], 200);
    }

    /**
     * Logout the authenticated user by revoking their current Sanctum token (or all tokens if all_devices=true).
     */
    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($request->boolean('all_devices')) {
            $user->tokens()->delete();
        } else {
            $user->currentAccessToken()?->delete();
        }

        return response()->json([
            'success' => true,
            'message' => 'Logged out successfully.',
        ], 200);
    }

    /**
     * Upload and update a user's profile photo (by user_id input or authenticated user).
     */
    public function updateProfilePhoto(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'user_id' => ['required', 'string'],
            'photo' => ['required', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $authUser = $request->user();
        $userId = trim((string) $request->input('user_id'));

        $user = User::find($userId);

        if ($user) {
            if ($authUser instanceof User && $authUser->exists && (string) $authUser->id !== (string) $user->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized to update another user\'s profile photo.',
                ], 403);
            }
        } else {
            // Fallback for ERP clients (e.g., numeric lead_id / onboard_client id)
            $erpEmail = null;
            $erpName = null;
            $erpPhone = null;

            $resolved = ErpClientService::resolveClient($userId);
            if (!empty($resolved['lead_id']) || !empty($resolved['onboard_client']) || !empty($resolved['static_user'])) {
                $erpEmail = $resolved['email'] ?: null;
                $erpName = $resolved['name'] ?: null;
                $erpPhone = $resolved['phone'] ?: null;
            }

            // Also support ERP clients authenticated via remote ERP HTTP API token
            if (
                empty($erpEmail)
                && $authUser instanceof User
                && !$authUser->exists
                && (string) $authUser->id === $userId
                && !empty($authUser->email)
            ) {
                $erpEmail = $authUser->email;
                $erpName = $authUser->name ?: $erpName;
            }

            if (empty($erpEmail)) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not found.',
                ], 404);
            }

            // Enforce ownership for non-admin authenticated users
            if ($authUser instanceof User) {
                $sameId = (string) $authUser->id === $userId;
                $sameEmail = !empty($authUser->email)
                    && strtolower(trim($authUser->email)) === strtolower(trim($erpEmail));
                if (!$sameId && !$sameEmail) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Unauthorized to update another user\'s profile photo.',
                    ], 403);
                }
            }

            $normalizedEmail = strtolower(trim($erpEmail));
            $user = User::whereRaw('LOWER(email) = ?', [$normalizedEmail])->first();
            if (!$user) {
                $user = User::create([
                    'name' => $erpName ?: 'Client',
                    'email' => $normalizedEmail,
                    'phone' => $erpPhone ?: null,
                    'password' => null,
                    'is_client' => true,
                    'is_verified' => true,
                    'email_verified_at' => now(),
                ]);
            }
        }

        $oldPhoto = $user->profile_photo;

        $path = $request->file('photo')->store('profile-photos', 'public');

        $user->profile_photo = $path;
        $user->save();

        if ($oldPhoto && Storage::disk('public')->exists($oldPhoto)) {
            Storage::disk('public')->delete($oldPhoto);
        }

        return response()->json([
            'success' => true,
            'message' => 'Profile photo updated successfully.',
            'data' => [
                'user_id' => $userId,
                'profile_photo' => $path,
                'profile_photo_url' => asset('storage/' . $path),
            ],
        ], 200);
    }

    /**
     * Validate user existence, OTP expiry (10 minutes), and OTP hash for password reset.
     */
    private function validatePasswordResetOtp(string $email, string $otp): User|JsonResponse
    {
        $user = User::where('email', $email)->first();
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User not found.',
            ], 404);
        }

        $record = DB::table('password_reset_tokens')->where('email', $email)->first();
        if (
            !$record
            || !$record->created_at
            || Carbon::now()->isAfter(Carbon::parse($record->created_at)->addMinutes(10))
            || !Hash::check($otp, $record->token)
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid or expired password reset code.',
            ], 400);
        }

        return $user;
    }

    /**
     * Send OTP email using form_smtp if configured, otherwise fallback to default mailer.
     *
     * @param string $recipientEmail
     * @param string $otp
     * @param string|null $customSubject
     * @return void
     */
    private function sendOtpEmail(string $recipientEmail, string $otp, ?string $customSubject = null): void
    {
        try {
            $mailerName = (!app()->runningUnitTests() && config('mail.mailers.form_smtp') && env('FORM_MAIL_USERNAME'))
                ? 'form_smtp'
                : config('mail.default');

            Mail::mailer($mailerName)->to($recipientEmail)->send(new VerifyOtpMail($otp, 'The Premium Homes LTD', $customSubject));
        } catch (\Throwable $e) {
            Log::error('OTP email sending failed: ' . $e->getMessage());
        }
    }

    public function delete(Request $request, $id): JsonResponse
{
    $user = User::find($id);

    if (!$user) {
        return response()->json([
            'success' => false,
            'message' => 'User not found.',
        ], 404);
    }

    // Delete related email verification records
    if (!empty($user->email)) {
        EmailVerification::where('email', $user->email)->delete();
    }

    // Delete the user
    $user->delete();

    return response()->json([
        'success' => true,
        'message' => 'User deleted successfully.',
    ], 200);
}
}

