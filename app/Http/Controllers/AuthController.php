<?php

namespace App\Http\Controllers;

use App\Mail\VerifyOtpMail;
use App\Models\EmailVerification;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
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
     * Send OTP email using form_smtp if configured, otherwise fallback to default mailer.
     *
     * @param string $recipientEmail
     * @param string $otp
     * @return void
     */
    private function sendOtpEmail(string $recipientEmail, string $otp): void
    {
        try {
            $mailerName = (!app()->runningUnitTests() && config('mail.mailers.form_smtp') && env('FORM_MAIL_USERNAME'))
                ? 'form_smtp'
                : config('mail.default');

            Mail::mailer($mailerName)->to($recipientEmail)->send(new VerifyOtpMail($otp));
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

