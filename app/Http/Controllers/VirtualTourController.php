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

    private function formatTour(VirtualTour $tour): array
    {
        $data = $tour->toArray();
        $data['project_id'] = $tour->project_id ? (int) $tour->project_id : null;
        $data['project_name'] = $tour->project_name ?: ($tour->title ?? '');
        $data['location'] = $tour->location ?? '';

        return $data;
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
                    $tour['project_id'] = isset($tour['project_id']) ? (int) $tour['project_id'] : null;
                    $tour['project_name'] = $tour['project_name'] ?? ($tour['title'] ?? '');
                    $tour['location'] = $tour['location'] ?? '';
                }
                unset($tour);
                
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
            "tours" => $tours->map(fn (VirtualTour $tour) => $this->formatTour($tour))->values()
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
            "tour" => $this->formatTour($virtualTour)
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'project_id'   => 'nullable|integer',
            'project_name' => 'nullable|string|max:255',
            'location'     => 'nullable|string|max:255',
            'tag'          => 'nullable|string|max:255',
            'status'       => 'nullable|boolean',
            'title'        => 'required|string|max:255',
            'description'  => 'nullable|string',
            'image'        => 'nullable|string|max:500',
            'btnLabel'     => 'nullable|string|max:255',
            'link'         => 'nullable|string|max:500',
            'reverse'      => 'nullable|boolean',
        ]);

        $virtualTour = VirtualTour::create($validated);
        return response()->json(["success" => true, "virtualTour" => $this->formatTour($virtualTour)], 201);
    }

    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'project_id'   => 'nullable|integer',
            'project_name' => 'nullable|string|max:255',
            'location'     => 'nullable|string|max:255',
            'tag'          => 'nullable|string|max:255',
            'status'       => 'nullable|boolean',
            'title'        => 'sometimes|string|max:255',
            'description'  => 'nullable|string',
            'image'        => 'nullable|string|max:500',
            'btnLabel'     => 'nullable|string|max:255',
            'link'         => 'nullable|string|max:500',
            'reverse'      => 'nullable|boolean',
        ]);

        $virtualTour = VirtualTour::updateOrCreate(
            ['id' => $id],
            $validated
        );
        return response()->json(["success" => true, "virtualTour" => $this->formatTour($virtualTour)]);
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
                'project_id'   => $item->project_id ? (int) $item->project_id : null,
                'project_name' => $item->project_name ?: $item->title,
                'location'     => $item->location ?? '',
                'title'        => $item->title,
                'image'        => $item->image,
                'link'         => $item->link ?? '',
            ];
        });

        return response()->json([
            'success' => true,
            'data'    => $data,
        ]);
    }

}
