<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class ConstructionProgressController extends Controller
{
    public function index()
    {
        $path = storage_path('app/json/construction_progress.json');
        
        if (!File::exists($path)) {
            return response()->json([
                "success" => false, 
                "message" => "Construction progress data not found."
            ], 404);
        }

        $content = File::get($path);
        $data = json_decode($content, true);

        $processedData = array_map(function ($item) {
            $categories = $item['work_category_progress'] ?? [];
            $item['overall_progress'] = $this->calculateOverallProgress($categories);
            return $item;
        }, $data['construction_progress'] ?? []);

        return response()->json([
            "success" => true,
            "message" => "Construction progress loaded successfully.",
            "data" => $processedData
        ], 200, [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }

    public function show($id)
    {
        $path = storage_path('app/json/construction_progress.json');
        
        if (!File::exists($path)) {
            return response()->json([
                "success" => false, 
                "message" => "Construction progress data not found."
            ], 404);
        }

        $content = File::get($path);
        $data = json_decode($content, true);
        
        $progressList = $data['construction_progress'] ?? [];
        $found = collect($progressList)->firstWhere('property_id', $id);

        if (!$found) {
            return response()->json([
                "success" => false, 
                "message" => "Construction progress for property not found."
            ], 404);
        }

        $found['overall_progress'] = $this->calculateOverallProgress($found['work_category_progress'] ?? []);

        return response()->json([
            "success" => true,
            "message" => "Construction progress loaded successfully.",
            "data" => $found
        ], 200, [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }

    private function calculateOverallProgress($workCategories)
    {
        if (empty($workCategories)) {
            return "0%";
        }

        $sum = 0;
        $count = count($workCategories);
        
        foreach ($workCategories as $value) {
            $num = (float) str_replace('%', '', $value);
            $sum += $num;
        }

        if ($count == 0) return "0%";
        
        $average = round($sum / $count, 2);
        return $average . "%";
    }
}
