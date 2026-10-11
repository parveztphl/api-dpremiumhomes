<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class UserPaymentController extends Controller
{
    /**
     * Get Client Payment Information
     * Fetches static user from JSON and dynamic payment data from ERP API
     */
    public function getClientPaymentInfo(Request $request)
    {
        $userId = $request->query('user_id') ?? $request->query('userId');
        
        if (!$userId) {
            return response()->json([
                "success" => false, 
                "message" => "User ID not specified!"
            ], 400);
        }

        // 1. Resolve client dynamically across ERP database and user.json
        $clientInfo = \App\Services\ErpClientService::resolveClient($userId);
        $leadId     = $clientInfo['lead_id'];
        $phone      = $clientInfo['phone'];
        $email      = $clientInfo['email'];
        $staticUser = $clientInfo['static_user'];

        if (!$leadId && !$phone && !$staticUser) {
            return response()->json([
                "success" => false, 
                "message" => "User not found in App Database!"
            ], 404);
        }

        // 2. Build dynamic saved properties from ERP bookings & onboard_clients links
        $dynamicSavedProps = \App\Services\ErpClientService::buildDynamicSavedProperties($leadId, $phone, $email);

        try {
            $erpApiUrl = env('ERP_SYSTEM_URL', env('ERP_API_URL', 'http://127.0.0.1/TPHL-ERP'));
            $erpApiKey = env('ERP_API_KEY', 'tphl_erp_key_9f8e7d6c5b4a392817065');

            $allBookings = [];
            $clientInfoPayload = null;
            $apiFailed = false;
            $rawBodyLast = '';

            // Try to fetch by iterating over each known property
            if (!empty($dynamicSavedProps)) {
                foreach ($dynamicSavedProps as $prop) {
                    $projectName = $prop['name'] ?? '';
                    $flatName = $prop['flatNo'] ?? '';
                    
                    $response = \Illuminate\Support\Facades\Http::withHeaders([
                        'x-api-key' => $erpApiKey
                    ])->get($erpApiUrl . '/api/client-payment-info', [
                        'phone'        => $phone,
                        'project_name' => $projectName,
                        'flat_name'    => $flatName
                    ]);
                    
                    if ($response->successful()) {
                        $rawBodyLast = $response->body();
                        $resData = json_decode($rawBodyLast, true);
                        if ($resData && isset($resData['success']) && $resData['success'] === true && !empty($resData['data'])) {
                            if (!$clientInfoPayload && isset($resData['data'][0]['client_info'])) {
                                $clientInfoPayload = $resData['data'][0]['client_info'];
                            }
                            foreach ($resData['data'] as $dataItem) {
                                if (!empty($dataItem['bookings']) && is_array($dataItem['bookings'])) {
                                    foreach ($dataItem['bookings'] as $b) {
                                        $exists = false;
                                        foreach($allBookings as $existingB) {
                                            if ($existingB['booking_id'] == $b['booking_id']) {
                                                $exists = true; break;
                                            }
                                        }
                                        if (!$exists) $allBookings[] = $b;
                                    }
                                }
                            }
                        }
                    } else {
                        $apiFailed = true;
                        $rawBodyLast = $response->body();
                    }
                }
            } else {
                // Fallback to searching by just phone if no saved properties found yet
                $response = \Illuminate\Support\Facades\Http::withHeaders([
                    'x-api-key' => $erpApiKey
                ])->get($erpApiUrl . '/api/client-payment-info', [
                    'phone' => $phone
                ]);
                if ($response->successful()) {
                    $rawBodyLast = $response->body();
                    $resData = json_decode($rawBodyLast, true);
                    if ($resData && isset($resData['success']) && $resData['success'] === true && !empty($resData['data'])) {
                        if (isset($resData['data'][0]['client_info'])) {
                            $clientInfoPayload = $resData['data'][0]['client_info'];
                        }
                        foreach ($resData['data'] as $dataItem) {
                            if (!empty($dataItem['bookings']) && is_array($dataItem['bookings'])) {
                                foreach ($dataItem['bookings'] as $b) {
                                    $allBookings[] = $b;
                                }
                            }
                        }
                    }
                } else {
                    $apiFailed = true;
                    $rawBodyLast = $response->body();
                }
            }

            if (!$clientInfoPayload && $apiFailed) {
                return response()->json([
                    "success" => false,
                    "message" => "ERP returned invalid response or user not found",
                    "raw_response" => $rawBodyLast
                ]);
            }

            // Construct the unified data object
            $data = [
                'success' => true,
                'message' => 'Dynamic payment data loaded.',
                'data' => [
                    [
                        'client_info' => $clientInfoPayload ?: [],
                        'bookings' => $allBookings
                    ]
                ]
            ];
            
            // Inject live dynamic savedProperties and update timestamp
            if (isset($data['data'][0]['client_info'])) {
                $data['data'][0]['client_info']['savedProperties'] = $dynamicSavedProps;
                $data['data'][0]['client_info']['lastUpdated'] = date('Y-m-d');

                    // Fetch and inject project expenses for EACH booking
                    try {
                        if (!empty($data['data'][0]['bookings']) && is_array($data['data'][0]['bookings'])) {
                            foreach ($data['data'][0]['bookings'] as $index => $booking) {
                                $bkProjectName = $booking['project_info']['project_name'] ?? '';
                                if (!$bkProjectName) continue;

                                $expRes = \Illuminate\Support\Facades\Http::withHeaders([
                                    'x-api-key' => $erpApiKey
                                ])->get($erpApiUrl . '/api/project-expenses', [
                                    'project_name' => $bkProjectName
                                ]);

                                if ($expRes->successful()) {
                                    $expData = $expRes->json();
                                    if (!empty($expData['data']['summary'])) {
                                        $summary = $expData['data']['summary'];
                                        
                                        $clientLandShare = (float)($booking['payment_info']['land_share_info']['total_land_share_amount'] ?? 0);
                                        $clientDevCharge = (float)($booking['payment_info']['development_charge_info']['total_development_charge_target'] ?? 0);
                                        
                                        $clientFlatSqft = (float)($booking['project_info']['sqft'] ?? 0);

                                        // Fallback to savedProperties if sqft not found in booking
                                        if ($clientFlatSqft <= 0 && !empty($dynamicSavedProps)) {
                                            $matchedProp = collect($dynamicSavedProps)->firstWhere('name', $bkProjectName);
                                            if ($matchedProp && !empty($matchedProp['flatSize'])) {
                                                $clientFlatSqft = (float)preg_replace('/[^0-9.]/', '', $matchedProp['flatSize']);
                                            }
                                        }

                                        $costPerSqft = (float)($summary['cost_per_sqft'] ?? 0);
                                        $clientTotalExpense = $costPerSqft * $clientFlatSqft;

                                        // Inject project_expenses directly into the booking object
                                        $data['data'][0]['bookings'][$index]['project_expenses'] = [
                                            'total_project_expense' => $summary['total_expense'] ?? 0,
                                            'cost_per_share' => $summary['cost_per_share'] ?? 0,
                                            'cost_per_sqft' => $costPerSqft,
                                            'client_land_share_amount' => $clientLandShare,
                                            'client_development_charge' => $clientDevCharge,
                                            'client_flat_sqft' => $clientFlatSqft,
                                            'client_total_expense' => $clientTotalExpense,
                                        ];
                                    }
                                }
                            }
                        }
                    } catch (\Exception $ex) {
                        \Log::error("Failed to fetch project expenses for payment info: " . $ex->getMessage());
                    }
                }
                
                return response()->json($data, 200, [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);


        } catch (\Exception $e) {
            \Log::error("ERP API Exception: " . $e->getMessage());
            return response()->json([
                "success" => false,
                "message" => "An error occurred while connecting to ERP.",
                "error" => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Helper to get static user from JSON
     */
    private function getStaticUserById($id)
    {
        $path = storage_path('app/json/user.json');
        if (!\Illuminate\Support\Facades\File::exists($path)) {
            return null;
        }
        $content = \Illuminate\Support\Facades\File::get($path);
        $allUsers = json_decode($content, true)['users'] ?? [];
        
        $foundUser = collect($allUsers)->firstWhere('id', $id);
        if ($foundUser) {
            unset($foundUser['password']);
        }
        return $foundUser;
    }

    /**
     * Get Project Expenses
     * Fetches dynamic expense breakdown from ERP API based on user's project
     */
    public function getProjectExpenses(Request $request)
    {
        $userId = $request->query('user_id') ?? $request->query('userId');
        
        if (!$userId) {
            return response()->json([
                "success" => false, 
                "message" => "User ID not specified!"
            ], 400);
        }

        // 1. Resolve client dynamically across ERP database and user.json
        $clientInfo = \App\Services\ErpClientService::resolveClient($userId);
        $leadId     = $clientInfo['lead_id'];
        $phone      = $clientInfo['phone'];
        $email      = $clientInfo['email'];
        $staticUser = $clientInfo['static_user'];

        if (!$leadId && !$phone && !$staticUser) {
            return response()->json([
                "success" => false, 
                "message" => "User not found in App Database!"
            ], 404);
        }

        $dynamicSavedProps = \App\Services\ErpClientService::buildDynamicSavedProperties($leadId, $phone, $email);

        $projectNames = [];
        if (!empty($dynamicSavedProps)) {
            foreach ($dynamicSavedProps as $prop) {
                if (!empty($prop['name']) && !in_array($prop['name'], $projectNames)) {
                    $projectNames[] = $prop['name'];
                }
            }
        }

        if (empty($projectNames)) {
            return response()->json([
                "success" => false, 
                "message" => "No project assigned to this user!"
            ], 400);
        }

        try {
            $erpApiUrl = env('ERP_SYSTEM_URL', env('ERP_API_URL', 'http://127.0.0.1/TPHL-ERP'));
            $erpApiKey = env('ERP_API_KEY', 'tphl_erp_key_9f8e7d6c5b4a392817065');

            $allProjectExpenses = [];

            foreach ($projectNames as $projectName) {
                $response = \Illuminate\Support\Facades\Http::withHeaders([
                    'x-api-key' => $erpApiKey
                ])->get($erpApiUrl . '/api/project-expenses', [
                    'project_name' => $projectName
                ]);

                if ($response->successful()) {
                    $rawBody = $response->body();
                    $data = json_decode($rawBody, true);
                    
                    if ($data !== null && isset($data['success']) && $data['success'] !== false) {
                        
                        // Extract project ID if provided by ERP
                        $projectId = $data['data']['project_id'] ?? null;
                        
                        // Clean up the duplicate data from ERP's data object if we want it strictly at the top
                        if (isset($data['data']['project_id'])) unset($data['data']['project_id']);
                        if (isset($data['data']['project_name'])) unset($data['data']['project_name']);

                        // --- Calculate SQFT and Client Expense ---
                        // Fetch project details for this specific project
                        $totalShare = 0;
                        $totalSqft = 0;
                        $costPerSqft = 0;
                        $clientTotalExpense = 0;
                        
                        // Extract metrics directly from ERP API response
                        $totalShare = (float)($data['data']['summary']['total_share'] ?? 0);
                        $totalSqft = (float)($data['data']['summary']['total_sqft'] ?? 0);
                        $costPerSqft = (float)($data['data']['summary']['cost_per_sqft'] ?? 0);
                        $totalExpense = (float)($data['data']['summary']['total_expense'] ?? 0);
                        
                        $clientFlatSqft = 0;
                        $clientLandShare = 0;
                        $clientDevCharge = 0;
                        $flatName = '';
                        
                        if (!empty($dynamicSavedProps)) {
                            $matchedProp = collect($dynamicSavedProps)->firstWhere('name', $projectName);
                            if ($matchedProp) {
                                if (!empty($matchedProp['flatSize'])) {
                                    $clientFlatSqft = (float)preg_replace('/[^0-9.]/', '', $matchedProp['flatSize']);
                                }
                                $flatName = $matchedProp['flatNo'] ?? '';
                            }
                        }

                        // Fetch live land_share and development charge from client-payment-info API
                        try {
                            if ($phone) {
                                $cRes = \Illuminate\Support\Facades\Http::withHeaders([
                                    'x-api-key' => $erpApiKey
                                ])->get($erpApiUrl . '/api/client-payment-info', [
                                    'phone' => $phone,
                                    'project_name' => $projectName,
                                    'flat_name' => $flatName
                                ]);
                                
                                if ($cRes->successful()) {
                                    $cData = $cRes->json();
                                    if (!empty($cData['data'][0]['bookings']) && is_array($cData['data'][0]['bookings'])) {
                                        foreach ($cData['data'][0]['bookings'] as $booking) {
                                            if (isset($booking['project_info']['project_name']) && 
                                                strtolower(trim($booking['project_info']['project_name'])) === strtolower(trim($projectName))) {
                                                
                                                $clientLandShare = (float)($booking['payment_info']['land_share_info']['total_land_share_amount'] ?? 0);
                                                $clientDevCharge = (float)($booking['payment_info']['development_charge_info']['total_development_charge_target'] ?? 0);
                                                
                                                // Also take actual sqft from ERP flat table if available
                                                $erpSqft = (float)($booking['project_info']['sqft'] ?? 0);
                                                if ($erpSqft > 0) {
                                                    $clientFlatSqft = $erpSqft;
                                                }
                                                
                                                break;
                                            }
                                        }
                                    }
                                }
                            }
                        } catch (\Exception $e) {
                            \Log::error("Failed to fetch client payment info for land share: " . $e->getMessage());
                        }
                        
                        $clientTotalExpense = $costPerSqft * $clientFlatSqft;

                        if (!isset($data['data']['summary'])) {
                            $data['data']['summary'] = [];
                        }
                        
                        $data['data']['summary']['client_total_expense'] = $clientTotalExpense;
                        $data['data']['summary']['client_land_share'] = $clientLandShare ?? 0;
                        $data['data']['summary']['client_development_charge'] = $clientDevCharge ?? 0;
                                                // Restructure so project info is at the very top of each item
                        $formattedProjectData = [
                            'project_id'   => $projectId,
                            'project_name' => $projectName,
                            'success'      => $data['success'],
                            'data'         => $data['data']
                        ];
                        
                        $allProjectExpenses[] = $formattedProjectData;
                    }
                } else {
                    \Log::error("ERP API Failed for project {$projectName}: " . $response->body());
                }
            }

            return response()->json([
                "success" => true,
                "message" => "Project expenses loaded successfully",
                "projects" => $allProjectExpenses
            ], 200, [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

        } catch (\Exception $e) {
            \Log::error("ERP API Exception: " . $e->getMessage());
            return response()->json([
                "success" => false,
                "message" => "An error occurred while connecting to ERP.",
                "error" => $e->getMessage()
            ], 500);
        }
    }
}



