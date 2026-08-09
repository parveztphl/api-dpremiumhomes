<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class VerifyErpApiKey
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        $apiKey = $request->header('X-API-KEY');

        // Check if the API key is missing or invalid
        if (!$apiKey || $apiKey !== env('ERP_API_KEY')) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. Invalid or missing API key.'
            ], 401);
        }

        return $next($request);
    }
}
