<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ThplForm;
use App\Models\ThplFormResponse;
use Illuminate\Support\Str;

class ThplFormController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user('form_users') ?? auth('form_users')->user();
        $forms = ThplForm::where('form_user_id', $user->id)->get();
        return response()->json($forms);
    }

    public function store(Request $request)
    {
        $request->validate([
            'campaign_name' => 'required|string',
            'description' => 'nullable|string',
            'header_image' => 'nullable|image|max:5120',
            'fields_json' => 'nullable',
        ]);
        
        $fields = $request->fields_json;
        if (is_string($fields)) {
            $fields = json_decode($fields, true);
        }

        $imagePath = null;
        if ($request->hasFile('header_image')) {
            $imagePath = $request->file('header_image')->store('forms', 'public');
        }

        $slug = Str::slug($request->campaign_name) . '-' . uniqid();

        $user = $request->user('form_users') ?? auth('form_users')->user();
        $form = ThplForm::create([
            'form_user_id' => $user->id,
            'campaign_name' => $request->campaign_name,
            'description' => $request->description,
            'header_image' => $imagePath,
            'slug' => $slug,
            'fields_json' => $fields ?? [],
        ]);

        return response()->json($form, 201);
    }

    public function show(Request $request, $id)
    {
        $form = ThplForm::where('id', $id)->where('form_user_id', ($request->user('form_users') ?? auth('form_users')->user())->id)->firstOrFail();
        return response()->json($form);
    }

    public function update(Request $request, $id)
    {
        $form = ThplForm::where('id', $id)->where('form_user_id', ($request->user('form_users') ?? auth('form_users')->user())->id)->firstOrFail();
        
        $request->validate([
            'campaign_name' => 'sometimes|string',
            'description' => 'nullable|string',
            'header_image' => 'nullable|image|max:5120',
            'fields_json' => 'sometimes',
        ]);

        if ($request->has('campaign_name')) {
            $form->campaign_name = $request->campaign_name;
        }
        
        // Always allow unsetting description by passing empty string or null, or we can just update if present
        if ($request->has('description')) {
            $form->description = $request->description;
        }

        if ($request->hasFile('header_image')) {
            $imagePath = $request->file('header_image')->store('forms', 'public');
            $form->header_image = $imagePath;
        }

        if ($request->has('fields_json')) {
            $fields = $request->fields_json;
            if (is_string($fields)) {
                $fields = json_decode($fields, true);
            }
            $form->fields_json = $fields;
        }

        $form->save();

        return response()->json($form);
    }

    public function destroy(Request $request, $id)
    {
        $form = ThplForm::where('id', $id)->where('form_user_id', ($request->user('form_users') ?? auth('form_users')->user())->id)->firstOrFail();
        $form->delete();
        return response()->json(['message' => 'Deleted successfully']);
    }

    public function responses(Request $request, $id)
    {
        $form = ThplForm::where('id', $id)->where('form_user_id', ($request->user('form_users') ?? auth('form_users')->user())->id)->firstOrFail();
        
        $query = $form->responses();

        if ($request->has('export')) {
            if ($request->has('start_id') && $request->has('end_id')) {
                $query->whereBetween('id', [$request->start_id, $request->end_id]);
            }
            return response()->json($query->orderBy('created_at', 'desc')->get());
        }

        // Stats calculation
        $total = $query->count();
        $todayCount = (clone $query)->whereDate('created_at', now()->toDateString())->count();
        $thisWeekCount = (clone $query)->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()])->count();
        $thisMonthCount = (clone $query)->whereMonth('created_at', now()->month)->whereYear('created_at', now()->year)->count();

        // Standard paginated response for table
        $perPage = $request->input('per_page', 10);
        $responses = clone $query;
        $responses = $responses->orderBy('created_at', 'desc')->paginate($perPage);
        
        return response()->json([
            'stats' => [
                'total' => $total,
                'today' => $todayCount,
                'this_week' => $thisWeekCount,
                'this_month' => $thisMonthCount,
            ],
            'pagination' => $responses
        ]);
    }

    public function exportResponses(Request $request, $id)
    {
        $form = ThplForm::where('id', $id)->where('form_user_id', ($request->user('form_users') ?? auth('form_users')->user())->id)->firstOrFail();
        
        $request->validate([
            'response_ids' => 'required|array',
            'response_ids.*' => 'exists:thpl_form_responses,id'
        ]);

        ThplFormResponse::whereIn('id', $request->response_ids)
            ->where('thpl_form_id', $form->id)
            ->update(['is_exported' => true]);

        return response()->json(['message' => 'Marked as exported successfully']);
    }
}
