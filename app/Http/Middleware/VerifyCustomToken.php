<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;
use App\Models\User;

class VerifyCustomToken
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if (!$token) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        try {
            // The token is a base64 encoded JSON string
            $decoded = json_decode(base64_decode($token), true);

            if (!$decoded || !isset($decoded['id'])) {
                return response()->json(['message' => 'Invalid token.'], 401);
            }

            if (isset($decoded['exp']) && $decoded['exp'] < time()) {
                return response()->json(['message' => 'Token expired.'], 401);
            }

            // Create a mock user in memory so auth()->id() works in controllers
            $user = new User();
            $user->id = $decoded['id'];
            if (isset($decoded['email'])) {
                $user->email = $decoded['email'];
            }
            if (isset($decoded['name'])) {
                $user->name = $decoded['name'];
            }

            // Set the authenticated user for this request lifecycle
            Auth::setUser($user);

        } catch (\Exception $e) {
            return response()->json(['message' => 'Invalid token format.'], 401);
        }

        return $next($request);
    }
}
