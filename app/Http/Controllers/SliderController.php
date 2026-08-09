<?php

namespace App\Http\Controllers;

use App\Models\Slider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class SliderController extends Controller
{
    /**
     * Legacy action-based handler: /slides.php?action=...
     */
    public function handleAction(Request $request)
    {
        $action = $request->query('action', '');

        switch ($action) {
            case 'get-all-slides':
                return $this->getAllSlides();
            case 'get-slide-by-id':
                $id = $request->query('id');
                if (!$id) return response()->json(["success" => false, "message" => "Slide ID not specified!"]);
                return $this->show($id);
            default:
                return response()->json(["success" => false, "message" => "Invalid action specified!"]);
        }
    }

    /**
     * Get all slides — first try DB, then fallback to JSON
     */
    private function getAllSlides()
    {
        $sliders = Slider::all();
        
        if ($sliders->isEmpty()) {
            // Fallback to JSON file
            $path = storage_path('app/json/slider.json');
            if (File::exists($path)) {
                $data = json_decode(File::get($path), true);
                $baseUrl = $data['baseUrl'] ?? '';
                $slides = $data['slides'] ?? [];
                
                // Store relative paths in database
                foreach ($slides as $slideData) {
                    $image = $slideData['image'] ?? '';
                    if (!empty($image) && strpos($image, 'http') !== 0) {
                        $image = rtrim(config('app.url'), '/') . '/' . ltrim($image, '/');
                    }
                    
                    Slider::create([
                        'title' => $slideData['title'] ?? '',
                        'subtitle' => $slideData['subtitle'] ?? '',
                        'image' => $image,
                        'video' => $slideData['video'] ?? '',
                        'type' => $slideData['type'] ?? 'image',
                        'link' => $slideData['link'] ?? ''
                    ]);
                }
                
                // Fetch the newly inserted sliders from DB
                $sliders = Slider::all();
            }
        }

        // Dynamically prepend the current APP_URL to relative image paths
        $sliders->transform(function ($slider) {
            if (!empty($slider->image)) {
                // Force replace any old hardcoded 127.0.0.1 URLs
                if (str_contains($slider->image, 'http://127.0.0.1:8000')) {
                    $slider->image = str_replace('http://127.0.0.1:8000', rtrim(config('app.url'), '/'), $slider->image);
                }
                
                // Prepend APP_URL if it's a relative path
                if (strpos($slider->image, 'http') !== 0) {
                    $slider->image = rtrim(config('app.url'), '/') . '/' . ltrim($slider->image, '/');
                }
            }
            return $slider;
        });

        return response()->json([
            "success" => true,
            "message" => "All slides loaded successfully.",
            "slides" => $sliders
        ]);
    }

    public function index()
    {
        return $this->getAllSlides();
    }

    public function show($id)
    {
        $slider = Slider::find($id);
        if (!$slider) return response()->json(["success" => false, "message" => "Not found"], 404);
        return response()->json(["success" => true, "slider" => $slider]);
    }

    public function store(Request $request)
    {
        $slider = Slider::create($request->all());
        return response()->json(["success" => true, "slider" => $slider], 201);
    }

    public function update(Request $request, $id)
    {
        $slider = Slider::find($id);
        if (!$slider) return response()->json(["success" => false, "message" => "Not found"], 404);
        $slider->update($request->all());
        return response()->json(["success" => true, "slider" => $slider]);
    }

    public function destroy($id)
    {
        $slider = Slider::find($id);
        if (!$slider) return response()->json(["success" => false, "message" => "Not found"], 404);
        $slider->delete();
        return response()->json(["success" => true]);
    }
}
