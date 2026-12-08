<?php

namespace App\Http\Controllers;

use App\Models\Investment;
use Illuminate\Http\Request;

class InvestmentController extends Controller
{
    // Insert investment data
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'contact_number' => 'required|string|max:50',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string',
            'socialLink' => 'nullable|string|max:255',
            'timeline' => 'nullable|string|max:255',
            'investmentInterest' => 'nullable|string|max:255',
            'contactMathod' => 'nullable|string|max:255',
            'discussion_availability' => 'nullable|string|max:255',
            'termsAgreement' => 'required|boolean',
        ]);

        $investment = Investment::create([
            'name' => $validated['name'],
            'contact_number' => $validated['contact_number'],
            'email' => $validated['email'] ?? null,
            'address' => $validated['address'] ?? null,
            'social_link' => $validated['socialLink'] ?? null,
            'timeline' => $validated['timeline'] ?? null,
            'investment_interest' => $validated['investmentInterest'] ?? null,
            'contact_method' => $validated['contactMathod'] ?? 'Phone Call',
            'discussion_availability' => $validated['discussion_availability'] ?? null,
            'terms_agreement' => $validated['termsAgreement'],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Investment information submitted successfully.',
            'data' => $investment,
        ], 201);
    }

    // Get all investment data
    public function index()
    {
        $investments = Investment::latest()->get();

        return response()->json([
            'success' => true,
            'data' => $investments,
        ]);
    }

    // Get single investment data
    public function show($id)
    {
        $investment = Investment::findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $investment,
        ]);
    }
}