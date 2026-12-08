<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\BrochureLead;
use App\Models\ThplForm;
use App\Models\ThplFormResponse;

class ErpIntegrationController extends Controller
{
    // ==========================================
    // Brochure Leads ERP Endpoints
    // ==========================================

    public function getBrochureLeads()
    {
        $leads = BrochureLead::orderBy('created_at', 'desc')->get();
        return response()->json(['success' => true, 'leads' => $leads]);
    }

    public function exportBrochureLeads(Request $request)
    {
        $request->validate([
            'start_id' => 'required|integer',
            'end_id' => 'required|integer|gte:start_id',
        ]);

        $leads = BrochureLead::whereBetween('id', [$request->start_id, $request->end_id])
            ->orderBy('id', 'asc')
            ->get();

        if ($leads->count() > 0) {
            BrochureLead::whereIn('id', $leads->pluck('id'))->update(['is_exported' => true]);
        }

        return response()->json([
            'success' => true,
            'leads' => $leads
        ]);
    }

    // ==========================================
    // TPHL Forms ERP Endpoints
    // ==========================================

    public function getForms()
    {
        $forms = ThplForm::orderBy('created_at', 'desc')->get();
        return response()->json(['success' => true, 'forms' => $forms]);
    }

    public function getFormResponses($id)
    {
        $form = ThplForm::findOrFail($id);
        $responses = ThplFormResponse::where('thpl_form_id', $form->id)
            ->orderBy('created_at', 'desc')
            ->get();
            
        return response()->json([
            'success' => true, 
            'form' => $form->campaign_name,
            'responses' => $responses
        ]);
    }

    public function exportFormResponses(Request $request, $id)
    {
        $form = ThplForm::findOrFail($id);

        $request->validate([
            'response_ids' => 'required|array',
            'response_ids.*' => 'exists:thpl_form_responses,id'
        ]);

        ThplFormResponse::whereIn('id', $request->response_ids)
            ->where('thpl_form_id', $form->id)
            ->update(['is_exported' => true]);

        return response()->json([
            'success' => true,
            'message' => 'Responses marked as exported successfully.'
        ]);
    }
}
