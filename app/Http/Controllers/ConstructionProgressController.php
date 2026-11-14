<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use \Illuminate\Support\Facades\Http;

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

        // Flexible search by property_id, slug, or property_name
        $found = collect($progressList)->first(function ($item) use ($id) {
            if ((string) ($item['property_id'] ?? '') === (string) $id) {
                return true;
            }
            if (isset($item['property_name'])) {
                $itemSlug = \Illuminate\Support\Str::slug($item['property_name']);
                $searchSlug = \Illuminate\Support\Str::slug($id);
                if ($itemSlug === $searchSlug) {
                    return true;
                }
            }
            return false;
        });

        // Fallback: If not found directly, check user.json to map $id to a property name
        if (!$found) {
            $userPath = storage_path('app/json/user.json');
            if (File::exists($userPath)) {
                $userData = json_decode(File::get($userPath), true);
                $users = $userData['users'] ?? [];
                foreach ($users as $u) {
                    foreach ($u['savedProperties'] ?? [] as $sp) {
                        if ((string)($sp['id'] ?? '') === (string)$id || ($sp['slug'] ?? '') === $id) {
                            $propName = $sp['name'] ?? '';
                            if ($propName) {
                                $found = collect($progressList)->first(function ($item) use ($propName) {
                                    return \Illuminate\Support\Str::slug($item['property_name'] ?? '') === \Illuminate\Support\Str::slug($propName);
                                });
                                if ($found) break 2;
                            }
                        }
                    }
                }
            }
        }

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
        
        $average = $sum / $count;
        
        return number_format($average, 2) . "%";
    }

    public function getProjects()
{
    $apiUrl = 'https://thepremiumhomesltd.com/TPHL-ERP/public/api-projects.php?action=all';

    $response = file_get_contents($apiUrl);

    if ($response === false) {
        return [];
    }

    $data = json_decode($response, true);

    if (
        !is_array($data) ||
        empty($data['success']) ||
        !isset($data['projects']) ||
        !is_array($data['projects'])
    ) {
        return [];
    }

    return array_map(function ($project) {
        return [
            'id'=> $project['id'] ?? '',
            'name'     => $project['name'] ?? '',
            'slug'     => $project['slug'] ?? '',
            'location' => $project['location'] ?? '',
            'image'   => $project['image'] ?? '',
        ];
    }, $data['projects']);
}


    public function getAllProjectsProgress(){
        $path = storage_path('app/json/construction_progress.json');
        $data = json_decode(File::get($path), true);
        $progressList = $data['construction_progress'] ?? [];

        $projects = $this->getProjects();
        $mergedData = [];
        foreach ($progressList as $progressItem) {
            $projectId = $progressItem['property_id'];

            // Find matching project
            $project = collect($projects)->firstWhere('id', $projectId);

            if ($project) {
                $mergedData[] = array_merge($progressItem, [
                    'project_name' => $project['name'],
                    'project_slug' => $project['slug'],
                    'project_location' => $project['location'],
                    'project_image' => $project['image'],
                ]);
            }
        }
        $processedData = array_map(function ($item) {
            $categories = $item['work_category_progress'] ?? [];
            $item['overall_progress'] = $this->calculateOverallProgress($categories);
            return $item;
        }, $mergedData);

        return response()->json([
            "success" => true,
            "message" => "Construction progress loaded successfully.",
            "data" => $processedData
        ], 200, [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }

    private function buildDefaultAmenityIcons()
    {
        return [
            'swimming' => 'https://api.dpremiumhomes.com/storage/uploads/amenities/swimming_pool.png',
            'pool' => 'https://api.dpremiumhomes.com/storage/uploads/amenities/swimming_pool.png',
            'gym' => 'https://api.dpremiumhomes.com/storage/uploads/amenities/gym.png',
            'fitness' => 'https://api.dpremiumhomes.com/storage/uploads/amenities/gym.png',
            'security' => 'https://api.dpremiumhomes.com/storage/uploads/amenities/security.png',
            'cctv' => 'https://api.dpremiumhomes.com/storage/uploads/amenities/security.png',
            'lift' => 'https://api.dpremiumhomes.com/storage/uploads/amenities/lift.png',
            'elevator' => 'https://api.dpremiumhomes.com/storage/uploads/amenities/lift.png',
            'play' => 'https://api.dpremiumhomes.com/storage/uploads/amenities/kids_zone.png',
            'kids' => 'https://api.dpremiumhomes.com/storage/uploads/amenities/kids_zone.png',
            'garden' => 'https://api.dpremiumhomes.com/storage/uploads/amenities/garden.png',
            'rooftop' => 'https://api.dpremiumhomes.com/storage/uploads/amenities/garden.png',
            'generator' => 'https://api.dpremiumhomes.com/storage/uploads/amenities/generator.png',
            'electricity' => 'https://api.dpremiumhomes.com/storage/uploads/amenities/generator.png',
            'backup' => 'https://api.dpremiumhomes.com/storage/uploads/amenities/generator.png',
            'power' => 'https://api.dpremiumhomes.com/storage/uploads/amenities/generator.png',
            'fire' => 'https://api.dpremiumhomes.com/storage/uploads/amenities/fire_safety.png',
            'safety' => 'https://api.dpremiumhomes.com/storage/uploads/amenities/fire_safety.png',
            'hall' => 'https://api.dpremiumhomes.com/storage/uploads/amenities/community_hall.png',
            'community' => 'https://api.dpremiumhomes.com/storage/uploads/amenities/community_hall.png',
            'banquet' => 'https://api.dpremiumhomes.com/storage/uploads/amenities/community_hall.png',
            'convention' => 'https://api.dpremiumhomes.com/storage/uploads/amenities/community_hall.png',
            'parking' => 'https://api.dpremiumhomes.com/storage/uploads/amenities/parking.png',
            'car' => 'https://api.dpremiumhomes.com/storage/uploads/amenities/parking.png',
        ];
    }

    private function buildAmenitiesList($p){
        $defaultIcons = $this->buildDefaultAmenityIcons();

        $baseUrl = 'https://thepremiumhomesltd.com/TPHL-ERP';

        $formatImg = function ($img) use ($baseUrl) {
            if (empty($img)) return null;
            if (str_starts_with($img, 'http://') || str_starts_with($img, 'https://')) {
                return $img;
            }
            return "{$baseUrl}/public/uploads/projects/" . ltrim($img, '/');
        };

        $findIcon = function($name) use ($defaultIcons) {
            $lower = strtolower($name);
            foreach ($defaultIcons as $key => $icon) {
                if (strpos($lower, $key) !== false) {
                    return $icon;
                }
            }
            return 'https://api.dpremiumhomes.com/storage/uploads/amenities/security.png';
        };

        $amenities = [];
        $idCounter = 1;

        if (!empty($p['amenities']) && is_array($p['amenities'])) {
            foreach ($p['amenities'] as $am) {
                if (is_array($am)) {
                    $name = $am['name'] ?? 'Amenity';
                    $img = !empty($am['img']) ? $formatImg($am['img']) : (!empty($am['image']) ? $formatImg($am['image']) : $findIcon($name));
                    $amenities[] = [
                        'id' => (int)($am['id'] ?? $idCounter++),
                        'name' => (string)$name,
                        'image' => (string)$img,
                        'img' => (string)$img,
                    ];
                } elseif (is_string($am) && trim($am) !== '') {
                    $name = trim($am);
                    $icon = $findIcon($name);
                    $amenities[] = [
                        'id' => $idCounter++,
                        'name' => $name,
                        'image' => $icon,
                        'img' => $icon,
                    ];
                }
            }
        }

        if (empty($amenities)) {
            if (!empty($p['swimming_pool'])) {
                $amenities[] = [
                    'id' => $idCounter++,
                    'name' => 'Rooftop Swimming Pool',
                    'image' => $defaultIcons['swimming'],
                    'img' => $defaultIcons['swimming'],
                ];
            }

            $amenities[] = [
                'id' => $idCounter++,
                'name' => 'Modern Fitness Gym',
                'image' => $defaultIcons['gym'],
                'img' => $defaultIcons['gym'],
            ];

            $amenities[] = [
                'id' => $idCounter++,
                'name' => '24/7 Security & CCTV',
                'image' => $defaultIcons['security'],
                'img' => $defaultIcons['security'],
            ];

            if (!empty($p['passenger_lift']) || !empty($p['cargo_lift'])) {
                $pLift = (int)($p['passenger_lift'] ?? 1);
                $cLift = (int)($p['cargo_lift'] ?? 0);
                $liftText = ($cLift > 0) ? "Passenger & Cargo Lifts ({$pLift}+{$cLift})" : "High-Speed Passenger Lift ({$pLift})";
                $amenities[] = [
                    'id' => $idCounter++,
                    'name' => $liftText,
                    'image' => $defaultIcons['lift'],
                    'img' => $defaultIcons['lift'],
                ];
            } else {
                $amenities[] = [
                    'id' => $idCounter++,
                    'name' => 'High-Speed Passenger Lift',
                    'image' => $defaultIcons['lift'],
                    'img' => $defaultIcons['lift'],
                ];
            }

            $amenities[] = [
                'id' => $idCounter++,
                'name' => 'Kids Play Zone',
                'image' => $defaultIcons['play'],
                'img' => $defaultIcons['play'],
            ];

            if (!empty($p['rooftop_gardening'])) {
                $amenities[] = [
                    'id' => $idCounter++,
                    'name' => 'Landscaped Rooftop Garden',
                    'image' => $defaultIcons['garden'],
                    'img' => $defaultIcons['garden'],
                ];
            }

            if (!empty($p['electricity_backup'])) {
                $amenities[] = [
                    'id' => $idCounter++,
                    'name' => '100% Standby Power Backup',
                    'image' => $defaultIcons['generator'],
                    'img' => $defaultIcons['generator'],
                ];
            }

            if (!empty($p['car_parking'])) {
                $amenities[] = [
                    'id' => $idCounter++,
                    'name' => 'Car Parking',
                    'image' => $defaultIcons['parking'],
                    'img' => $defaultIcons['parking'],
                ];
            }

            $amenities[] = [
                'id' => $idCounter++,
                'name' => 'Fire Fighting & Smoke Detectors',
                'image' => $defaultIcons['fire'],
                'img' => $defaultIcons['fire'],
            ];

            if (!empty($p['convention'])) {
                $amenities[] = [
                    'id' => $idCounter++,
                    'name' => 'Community & Banquet Hall',
                    'image' => $defaultIcons['convention'],
                    'img' => $defaultIcons['convention'],
                ];
            }
        }

        return $amenities;
    }
    
public function getProjectBySlug($slug)
{
    $baseUrl = rtrim(env('ERP_SYSTEM_URL', env('ERP_API_URL', 'https://thepremiumhomesltd.com/TPHL-ERP')), '/');

    try {
        $response = \Illuminate\Support\Facades\Http::timeout(10)
            ->get("{$baseUrl}/public/api-projects.php", [
                'action' => 'find-by-slug',
                'slug' => $slug,
            ]);

        if ($response->successful()) {
            $data = $response->json();

            return $data['project'] ?? $data['data'] ?? null;
        }

        return null;
    } catch (\Throwable $e) {
        return null;
    }
}


    public function getCamerasByProjectId($projectId)
    {
        if (empty($projectId)) {
            return [];
        }

        $baseUrl = rtrim(env('ERP_LOCAL_URL', 'https://thepremiumhomesltd.com/TPHL-ERP'), '/');
        $apiUrl = "{$baseUrl}/public/api-cameras.php";

        try {
            $response = \Illuminate\Support\Facades\Http::timeout(5)
                ->get($apiUrl, [
                    'project_id' => $projectId,
                ]);

            if ($response->successful()) {
                $data = $response->json();
                return $data['cameras'] ?? [];
            }

            return [];
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function getSingleProjectProgress($slug){
        // Get project by slug first
        $project = $this->getProjectBySlug($slug);

        if (!$project) {
            return response()->json([
                'success' => false,
                'message' => 'Project not found.',
                'data' => null,
            ], 404);
        }

        $cameras = $this->getCamerasByProjectId($project['id'] ?? null);

        $path = storage_path('app/json/construction_progress.json');
        $progressList = [];

        if (file_exists($path)) {
            $data = json_decode(file_get_contents($path), true);
            if (is_array($data)) {
                $progressList = $data['construction_progress'] ?? [];
            }
        }

        $projectProgress = collect($progressList)
            ->filter(function ($item) use ($project) {
                return (string) ($item['property_id'] ?? '') ===
                       (string) ($project['id'] ?? '');
            })
            ->map(function ($item) use ($project, $cameras) {
                $categories = $item['work_category_progress'] ?? [];

                $item['property_id'] = $item['property_id'] ?? $project['id'] ?? 0;
                $item['property_name'] = $item['property_name'] ?? $project['name'] ?? '';
                $item['lastUpdatedDate'] = $item['lastUpdatedDate'] ?? date('Y-m-d');
                $item['lastMonthTarget'] = (string)($item['lastMonthTarget'] ?? '0');
                $item['lastMonthAchieved'] = (string)($item['lastMonthAchieved'] ?? '0');
                $item['totalProgress'] = (string)($item['totalProgress'] ?? '0');

                $item['project_name'] = $project['name'] ?? '';
                $item['project_slug'] = $project['slug'] ?? '';
                $item['project_location'] = $project['location'] ?? '';
                $item['project_image'] = $project['image']
                    ?? $project['image1']
                    ?? null;

                $item['amenities'] = $this->buildAmenitiesList($project);

                $item['overall_progress'] =
                    $this->calculateOverallProgress($categories);
                $item['cameras'] = $cameras;
                $item['location'] = $project['location'] ?? '';
                $item['land_area'] = collect($project['specifications'] ?? [])
        ->firstWhere('label', 'Land Area')['value'] ?? null;
                $item['total_share'] = collect($project['specifications'] ?? [])
        ->firstWhere('label', 'Total Share')['value'] ?? null;
                $item['buildingType'] = $project['buildingType'] ?? '';
                $item['buildingFace'] = $project['buildingFace'] ?? '';
                $item['frontRoad'] = $project['frontRoad'] ?? '';
                $item['cargoLift'] = $project['cargoLift'] ?? '';
                $item['passengerLift'] = $project['passengerLift'] ?? '';
                $item['carParking'] = $project['carParking'] ?? '';
                $item['electricityBackup'] = $project['electricityBackup'] ?? '';
                $item['convention'] = $project['convention'] ?? '';
                $item['rooftopGardening'] = $project['rooftopGardening'] ?? '';
                $item['swimmingPool'] = $project['swimmingPool'] ?? '';
                $item['unitPerFloor'] = $project['unitPerFloor'] ?? '';
                $item['suiteSizes'] = $project['suiteSizes'] ?? '';
                $item['hotelOperation'] = $project['hotelOperation'] ?? '';
                $item['constructionStart'] = $project['constructionStart'] ?? '';
                $item['handover'] = $project['handover'] ?? '';
                $item['delivery'] = $project['delivery'] ?? '';
            
                return $item;
            })
            ->values();

        if ($projectProgress->isEmpty()) {
            $defaultCategories = [
                'structural_work' => '0%',
                'plaster_work'    => '0%',
                'brick_work'      => '0%',
                'electrical_work' => '0%',
                'plumbing_work'   => '0%',
                'tiles_work'      => '0%',
                'paint_work'      => '0%',
            ];

            $defaultItem = [
                'property_id' => $project['id'] ?? 0,
                'property_name' => $project['name'] ?? '',
                'lastUpdatedDate' => date('Y-m-d'),
                'lastMonthTarget' => '0',
                'lastMonthAchieved' => '0',
                'totalProgress' => '0',
                'work_category_progress' => $defaultCategories,
                'project_name' => $project['name'] ?? '',
                'project_slug' => $project['slug'] ?? '',
                'project_location' => $project['location'] ?? '',
                'project_image' => $project['image'] ?? $project['image1'] ?? null,
                'amenities' => $this->buildAmenitiesList($project),
                'overall_progress' => '0%',
                'cameras' => $cameras,
                'location' => $project['location'] ?? '',
                'land_area' => collect($project['specifications'] ?? [])
                    ->firstWhere('label', 'Land Area')['value'] ?? null,
                'total_share' => collect($project['specifications'] ?? [])
                    ->firstWhere('label', 'Total Share')['value'] ?? null,
                'buildingType' => $project['buildingType'] ?? '',
                'buildingFace' => $project['buildingFace'] ?? '',
                'frontRoad' => $project['frontRoad'] ?? '',
                'cargoLift' => $project['cargoLift'] ?? '',
                'passengerLift' => $project['passengerLift'] ?? '',
                'carParking' => $project['carParking'] ?? '',
                'electricityBackup' => $project['electricityBackup'] ?? '',
                'convention' => $project['convention'] ?? '',
                'rooftopGardening' => $project['rooftopGardening'] ?? '',
                'swimmingPool' => $project['swimmingPool'] ?? '',
                'unitPerFloor' => $project['unitPerFloor'] ?? '',
                'suiteSizes' => $project['suiteSizes'] ?? '',
                'hotelOperation' => $project['hotelOperation'] ?? '',
                'constructionStart' => $project['constructionStart'] ?? '',
                'handover' => $project['handover'] ?? '',
                'delivery' => $project['delivery'] ?? '',
            ];

            $projectProgress = collect([$defaultItem]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Construction progress loaded successfully.',
            'data' => $projectProgress,
            'cameras' => $cameras,
        ], 200, [], JSON_UNESCAPED_SLASHES);
    }

  
}
