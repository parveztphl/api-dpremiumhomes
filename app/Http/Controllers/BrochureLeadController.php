<?php

namespace App\Http\Controllers;

use App\Models\BrochureLead;
use Illuminate\Http\Request;

class BrochureLeadController extends Controller
{
    public function index()
    {
        $leads = BrochureLead::orderBy('created_at', 'desc')->get();
        return response()->json(['success' => true, 'leads' => $leads]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'required|string|min:11',
            'property_id' => 'nullable',
        ]);

        $lead = BrochureLead::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Brochure lead saved successfully',
            'lead' => $lead
        ], 201);
    }

    public function export(Request $request)
    {
        $request->validate([
            'start_id' => 'required|integer',
            'end_id' => 'required|integer|gte:start_id',
        ]);

        $leads = BrochureLead::whereBetween('id', [$request->start_id, $request->end_id])
            ->orderBy('id', 'asc')
            ->get();

        // Mark them as exported
        if ($leads->count() > 0) {
            BrochureLead::whereIn('id', $leads->pluck('id'))->update(['is_exported' => true]);
        }

        return response()->json([
            'success' => true,
            'leads' => $leads
        ]);
    }

        public function markExported(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'integer|exists:brochure_leads,id',
        ]);

        BrochureLead::whereIn('id', $request->ids)->update(['is_exported' => true]);

        return response()->json([
            'success' => true,
            'message' => 'Leads marked as exported successfully'
        ]);
    }
}
