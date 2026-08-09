<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ThplForm;
use App\Models\ThplFormResponse;

class ThplFormPublicController extends Controller
{
    public function show($slug)
    {
        $form = ThplForm::where('slug', $slug)->firstOrFail();
        
        // Hide sensitive info if any, we just need fields_json and campaign_name
        return response()->json([
            'campaign_name' => $form->campaign_name,
            'description' => $form->description,
            'header_image' => $form->header_image,
            'slug' => $form->slug,
            'fields_json' => $form->fields_json,
        ]);
    }

    public function submit(Request $request, $slug)
    {
        $form = ThplForm::where('slug', $slug)->firstOrFail();

        $request->validate([
            'data_json' => 'required|array',
        ]);

        $response = ThplFormResponse::create([
            'thpl_form_id' => $form->id,
            'data_json' => $request->data_json,
            'is_exported' => false,
        ]);

        return response()->json(['message' => 'Response submitted successfully'], 201);
    }
}
