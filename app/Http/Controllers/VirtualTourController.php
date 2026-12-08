<?php

namespace App\Http\Controllers;

use App\Models\VirtualTour;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class VirtualTourController extends Controller
{
    /**
     * Legacy action-based handler: /virtual-tour.php?action=...
     */
    public function handleAction(Request $request)
    {
        $action = $request->query('action', '');

        switch ($action) {
            case 'get-all-tours':
                return $this->getAllTours();
            case 'get-tour-by-id':
                $id = $request->query('id');
                if (!$id) return response()->json(["success" => false, "message" => "Tour ID not specified!"]);
                return $this->show($id);
            default:
                return response()->json(["success" => false, "message" => "Invalid action specified!"]);
        }
    }

    /**
     * Get all tours — first try DB, then fallback to JSON
     */
    private function getAllTours()
    {
        $tours = VirtualTour::all();
        
        if ($tours->isEmpty()) {
            // Fallback to JSON file
            $path = storage_path('app/json/virtualtour.json');
            if (File::exists($path)) {
                $data = json_decode(File::get($path), true);
                $allTours = $data['virtualTours'] ?? $data['tours'] ?? [];
                
                foreach ($allTours as &$tour) {
                    $image = $tour['image'] ?? '';
                    if (!empty($image) && strpos($image, 'http') !== 0) {
                        $tour['image'] = rtrim(config('app.url'), '/') . '/' . ltrim($image, '/');
                    }
                }
                
                return response()->json([
                    "success" => true,
                    "message" => "All tours loaded successfully.",
                    "tours" => $allTours
                ]);
            }
        }

        return response()->json([
            "success" => true,
            "message" => "All tours loaded successfully.",
            "tours" => $tours
        ]);
    }

    public function index()
    {
        return $this->getAllTours();
    }

    public function show($id)
    {
        $virtualTour = VirtualTour::find($id);
        
        if (!$virtualTour) {
            // Try from JSON fallback
            $path = storage_path('app/json/virtualtour.json');
            if (File::exists($path)) {
                $data = json_decode(File::get($path), true);
                $allTours = $data['virtualTours'] ?? $data['tours'] ?? [];
                $found = collect($allTours)->firstWhere('id', $id);
                if ($found) {
                    return response()->json([
                        "success" => true,
                        "message" => "Tour loaded successfully.",
                        "tour" => $found
                    ]);
                }
            }
            return response()->json(["success" => false, "message" => "Tour not found!"], 404);
        }

        return response()->json([
            "success" => true,
            "message" => "Tour loaded successfully.",
            "tour" => $virtualTour
        ]);
    }

    public function store(Request $request)
    {
        $virtualTour = VirtualTour::create($request->all());
        return response()->json(["success" => true, "virtualTour" => $virtualTour], 201);
    }

    public function update(Request $request, $id)
    {
        $virtualTour = VirtualTour::updateOrCreate(
            ['id' => $id],
            $request->all()
        );
        return response()->json(["success" => true, "virtualTour" => $virtualTour]);
    }

    public function destroy($id)
    {
        $virtualTour = VirtualTour::find($id);
        if (!$virtualTour) return response()->json(["success" => false, "message" => "Not found"], 404);
        $virtualTour->delete();
        return response()->json(["success" => true]);
    }

    public function getVrExperiences()
{
    $tours = VirtualTour::all();

    $data = $tours->map(function ($item) {
        return [
            'id'           => $item->id,
            'project_name' => $item->title,
            'location'     => $item->tag ?? $item->description ?? '',
            'link'         => $item->link ?? '',
        ];
    });

    return response()->json([
        'success' => true,
        'data'    => $data,
    ]);
}

}
