<?php

namespace App\Http\Controllers;

use App\Models\Faq;
use Illuminate\Http\Request;

class FaqController extends Controller
{
    /**
     * Display a listing of the FAQs grouped by category.
     */
    public function index()
    {
        // Get all FAQs
        $faqs = Faq::all();

        // Group by category to match the frontend expected structure
        $grouped = [];
        foreach ($faqs as $faq) {
            $category = $faq->category;
            if (!isset($grouped[$category])) {
                $grouped[$category] = [];
            }
            $grouped[$category][] = [
                'id' => $faq->id,
                'question' => $faq->question,
                'answer' => $faq->answer
            ];
        }

        return response()->json([
            'success' => true,
            'message' => 'FAQs loaded successfully.',
            'faqs' => $grouped
        ]);
    }

    /**
     * Store a newly created FAQ in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'category' => 'required|string|max:255',
            'question' => 'required|string|max:255',
            'answer' => 'required|string'
        ]);

        $faq = Faq::create($request->all());

        return response()->json([
            'success' => true,
            'message' => 'FAQ created successfully.',
            'faq' => $faq
        ], 201);
    }

    /**
     * Update the specified FAQ in storage.
     */
    public function update(Request $request, $id)
    {
        $faq = Faq::find($id);

        if (!$faq) {
            return response()->json([
                'success' => false,
                'message' => 'FAQ not found.'
            ], 404);
        }

        $request->validate([
            'category' => 'string|max:255',
            'question' => 'string|max:255',
            'answer' => 'string'
        ]);

        $faq->update($request->all());

        return response()->json([
            'success' => true,
            'message' => 'FAQ updated successfully.',
            'faq' => $faq
        ]);
    }

    /**
     * Remove the specified FAQ from storage.
     */
    public function destroy($id)
    {
        $faq = Faq::find($id);

        if (!$faq) {
            return response()->json([
                'success' => false,
                'message' => 'FAQ not found.'
            ], 404);
        }

        $faq->delete();

        return response()->json([
            'success' => true,
            'message' => 'FAQ deleted successfully.'
        ]);
    }
}
