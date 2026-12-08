<?php

namespace App\Http\Controllers;

use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class ReviewController extends Controller
{
    /**
     * Legacy action-based handler: /reviews.php?action=...
     */
    public function handleAction(Request $request)
    {
        $action = $request->query('action', '');

        switch ($action) {
            case 'get-all-reviews':
                return $this->getAllReviews();
            case 'get-review-by-id':
                $id = $request->query('id');
                if (!$id) return response()->json(["success" => false, "message" => "Review ID not specified!"]);
                return $this->show($id);
            // The old reviews.php also handled slides — support that too
            case 'get-all-slides':
                $sliderController = new \App\Http\Controllers\SliderController();
                return $sliderController->index();
            default:
                return response()->json(["success" => false, "message" => "Invalid action specified!"]);
        }
    }

    /**
     * Get all reviews — first try DB, then fallback to JSON
     */
    private function getAllReviews()
    {
        $reviews = Review::all();
        
        if ($reviews->isEmpty()) {
            // Fallback to JSON file
            $path = storage_path('app/json/review.json');
            if (File::exists($path)) {
                $data = json_decode(File::get($path), true);
                $allReviews = $data['review'] ?? $data['reviews'] ?? [];
                
                return response()->json([
                    "success" => true,
                    "message" => "All reviews loaded successfully.",
                    "reviews" => $allReviews
                ]);
            }
        }

        return response()->json([
            "success" => true,
            "message" => "All reviews loaded successfully.",
            "reviews" => $reviews
        ]);
    }

    public function index()
    {
        return $this->getAllReviews();
    }

    public function show($id)
    {
        $review = Review::find($id);
        if (!$review) return response()->json(["success" => false, "message" => "Not found"], 404);
        return response()->json([
            "success" => true,
            "message" => "Review loaded successfully.",
            "review" => $review
        ]);
    }

    public function store(Request $request)
    {
        $review = Review::create($request->all());
        return response()->json(["success" => true, "review" => $review], 201);
    }

    public function update(Request $request, $id)
    {
        // updateOrCreate handles both: existing DB rows AND JSON-fallback items
        // that haven't been persisted to the DB yet.
        $review = Review::updateOrCreate(
            ['id' => $id],
            $request->all()
        );
        return response()->json(["success" => true, "review" => $review]);
    }

    public function destroy($id)
    {
        $review = Review::find($id);
        if (!$review) return response()->json(["success" => false, "message" => "Not found"], 404);
        $review->delete();
        return response()->json(["success" => true]);
    }

    public function getClientReviews()
{
    $reviews = Review::all();

    $data = $reviews->map(function ($item) {
        return [
            'id'          => $item->id,
            'client_name' => $item->name,
            'profession'  => $item->role,
            'video_title' => $item->review ?? $item->project ?? '',
            'video_link'  => $item->videoUrl ?? '',
        ];
    });

    return response()->json([
        'success' => true,
        'data'    => $data,
    ]);
}

}
