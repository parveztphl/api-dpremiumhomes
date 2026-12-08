<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

class LeadController extends Controller
{
    /**
     * Create a new lead.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'profession' => 'nullable|string|max:255',
            'phone' => 'required|string|max:20',

            'visiting_hour' => 'required|in:morning,afternoon,evening',

            'booking_time' => 'required|in:1 week,2 weeks,3 weeks,4 weeks',
            'area' => 'required|in:Jalshiri,Asulia,Bashundhara,RoyalCity,SmartCity',
        ]);

        print_r($validated); // Debugging line to check the validated data

        $lead = Lead::create([
            'id' => Str::uuid(),
            'name' => $validated['name'],
            'profession' => $validated['profession'] ?? null,
            'phone' => $validated['phone'],
            'visiting_hour' => $validated['visiting_hour'],
            'booking_time' => $validated['booking_time'],
            'area' => $validated['area'],
        ]);

        return response()->json([
            'message' => 'Lead created successfully.',
            'data' => $lead,
        ], 201);
    }

    /**
     * Get all leads.
     */
    public function index(): JsonResponse
    {
        $leads = Lead::latest()->get();

        return response()->json([
            'message' => 'Leads retrieved successfully.',
            'data' => $leads,
        ]);
    }
}