<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\File;

class ProjectController extends Controller
{
    /**
     * Legacy action-based handler: /projects.php?action=...
     */
    public function handleAction(Request $request)
    {
        $action = $request->query('action', '');

        switch ($action) {
            case 'get-all-projects':
                return $this->index($request);

            case 'get-property-by-id':
                return $this->getProjectById($request);

            default:
                return response()->json(["success" => false, "message" => "Invalid action specified!"]);
        }
    }

    public function index(Request $request)
    {
        $baseUrl = rtrim(env('ERP_API_URL', 'https://tphl-api.thepremiumhomesltd.com'), '/');
        
        // Proxy to ERP API
        try {
            $response = Http::timeout(10)->get("{$baseUrl}/api/v1/projects");
            
            if ($response->successful()) {
                $data = $response->json();
                
                if (isset($data['projects']) && is_array($data['projects'])) {
                    usort($data['projects'], function($a, $b) {
                        // Priority Check for A
                        $priorityA = 0;
                        if ((stripos($a['name'] ?? '', 'bashundhara') !== false) || 
                            (isset($a['location']['name']) && stripos($a['location']['name'], 'bashundhara') !== false) || 
                            (isset($a['community']['name']) && stripos($a['community']['name'], 'bashundhara') !== false)) {
                            $priorityA = 2;
                        } elseif (strtolower(trim($a['project_sale_status'] ?? '')) === 'on sale') {
                            $priorityA = 1;
                        }

                        // Priority Check for B
                        $priorityB = 0;
                        if ((stripos($b['name'] ?? '', 'bashundhara') !== false) || 
                            (isset($b['location']['name']) && stripos($b['location']['name'], 'bashundhara') !== false) || 
                            (isset($b['community']['name']) && stripos($b['community']['name'], 'bashundhara') !== false)) {
                            $priorityB = 2;
                        } elseif (strtolower(trim($b['project_sale_status'] ?? '')) === 'on sale') {
                            $priorityB = 1;
                        }

                        // Sort by priority descending (higher priority comes first)
                        if ($priorityA !== $priorityB) {
                            return $priorityB <=> $priorityA;
                        }

                        // Fallback to sorting by created_at or id descending
                        $timeA = isset($a['created_at']) ? strtotime($a['created_at']) : (isset($a['id']) ? $a['id'] : 0);
                        $timeB = isset($b['created_at']) ? strtotime($b['created_at']) : (isset($b['id']) ? $b['id'] : 0);
                        return $timeB <=> $timeA;
                    });
                }
                
                return response()->json($data);
            }

            return response()->json($response->json());
        } catch (\Exception $e) {
            return response()->json(["success" => false, "message" => "Failed to load projects."]);
        }
    }

    public function show($slug)
    {
        $baseUrl = rtrim(env('ERP_API_URL', 'https://tphl-api.thepremiumhomesltd.com'), '/');

        // Proxy to ERP API by slug
        try {
            $response = Http::timeout(10)->get("{$baseUrl}/api/v1/project/find-by-slug/{$slug}");
            return response()->json($response->json());
        } catch (\Exception $e) {
            return response()->json(["success" => false, "message" => "Failed to load project."]);
        }
    }

    public function getProjectById(Request $request)
    {
        $id = $request->query('id');
        if (!$id) {
            return response()->json(["success" => false, "message" => "Property ID not specified!"]);
        }

        $baseUrl = rtrim(env('ERP_API_URL', 'https://tphl-api.thepremiumhomesltd.com'), '/');

        try {
            // First try the specific endpoint we found!
            $response = Http::timeout(10)->get("{$baseUrl}/api/v1/project/find/{$id}");
            
            if ($response->successful()) {
                // Return exactly what the ERP API returns (or adjust based on its format)
                $data = $response->json();
                return response()->json([
                    "success" => true,
                    "message" => "Property loaded successfully.",
                    // If the ERP API wraps it in 'data', adjust accordingly. Assuming it returns the project directly or inside 'data'
                    "property" => $data['data'] ?? $data
                ]);
            }
            
            // Fallback if the endpoint fails (e.g. 404), maybe it's not deployed yet: try fetching all and finding it
            $allResponse = Http::timeout(10)->get("{$baseUrl}/api/v1/projects");
            if ($allResponse->successful()) {
                $projects = $allResponse->json();
                
                // Find the project by ID using loose comparison
                $foundProperty = collect($projects)->first(function ($item) use ($id) {
                    return isset($item['id']) && $item['id'] == $id;
                });

                if ($foundProperty) {
                    return response()->json([
                        "success" => true,
                        "message" => "Property loaded successfully.",
                        "property" => $foundProperty
                    ]);
                }
            }
        } catch (\Exception $e) {
            return response()->json(["success" => false, "message" => "Failed to connect to ERP API. " . $e->getMessage()]);
        }

        return response()->json(["success" => false, "message" => "Property not found!"]);
    }
}
