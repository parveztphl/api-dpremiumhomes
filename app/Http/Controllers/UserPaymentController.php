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
        $clientName = $clientInfo['name'] ?? '';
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
            $erpApiUrl = config('services.erp.url') ?: env('ERP_SYSTEM_URL', env('ERP_API_URL', 'http://127.0.0.1/TPHL-ERP'));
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
                        'user_id'      => $leadId ?: $userId,
                        'lead_id'      => $leadId ?: $userId,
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
                    'user_id' => $leadId ?: $userId,
                    'lead_id' => $leadId ?: $userId,
                    'phone'   => $phone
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

            // Ensure bookings match this client's saved properties (prevents phone collision with other users)
            if (!empty($dynamicSavedProps) && !empty($allBookings)) {
                $allowedFlats = [];
                foreach ($dynamicSavedProps as $dsp) {
                    $cleanFlat = strtoupper(preg_replace('/[^A-Z0-9]/i', '', $dsp['flatNo'] ?? ''));
                    if ($cleanFlat !== '') {
                        $allowedFlats[] = $cleanFlat;
                    }
                }
                if (!empty($allowedFlats)) {
                    $filteredBookings = [];
                    foreach ($allBookings as $b) {
                        $bFlat = strtoupper(preg_replace('/[^A-Z0-9]/i', '', $b['project_info']['flat_name'] ?? $b['project_info']['flat_no'] ?? ''));
                        if (in_array($bFlat, $allowedFlats)) {
                            $filteredBookings[] = $b;
                        }
                    }
                    if (!empty($filteredBookings)) {
                        $allBookings = $filteredBookings;
                    }
                }
            }

            // Enrich bookings with live ERP database discount and due adjustments
            foreach ($allBookings as &$booking) {
                $bkId = $booking['booking_id'] ?? null;
                $discountSum = (float)($booking['payment_info']['approved_emi_discount'] ?? 0);

                if ($bkId) {
                    try {
                        $dbDiscount = (float) \Illuminate\Support\Facades\DB::connection('erp_db')->table('lead_payments')
                            ->where('booking_id', $bkId)
                            ->where('verification_status', '!=', 'rejected')
                            ->sum(\Illuminate\Support\Facades\DB::raw("CASE WHEN COALESCE(is_emi_discount, 0) = 1 THEN amount ELSE bulk_emi_discount END"));
                        if ($dbDiscount > 0) {
                            $discountSum = $dbDiscount;
                        }
                    } catch (\Exception $ex) {
                        \Log::warning("Failed to query erp_db for booking $bkId: " . $ex->getMessage());
                    }
                }

                if ($discountSum > 0) {
                    $booking['payment_info']['approved_emi_discount'] = $discountSum;
                    $booking['payment_info']['total_emi_discount_amount'] = $discountSum;
                    $totPrice = (float)($booking['payment_info']['total_price'] ?? 0);
                    $totPaid = (float)($booking['payment_info']['total_paid'] ?? 0);
                    $totPayable = (float)($booking['payment_info']['total_payable'] ?? ($totPrice - ($booking['payment_info']['discount_amount'] ?? 0)));
                    $booking['payment_info']['total_due'] = max(0, $totPayable - $totPaid - $discountSum);

                    if (isset($booking['payment_info']['emi_info'])) {
                        $emiInfo = &$booking['payment_info']['emi_info'];
                        $emiInfo['approved_emi_discount'] = $discountSum;
                        $emiInfo['total_emi_discount_amount'] = $discountSum;

                        $cfPaid = (float)($emiInfo['verified_emi_amount_paid'] ?? 0);
                        $flatId = $booking['project_info']['flat_id'] ?? 0;
                        $fullFlatPrice = $totPrice;
                        try {
                            $flatRow = \Illuminate\Support\Facades\DB::connection('erp_db')->table('flats')->where('id', $flatId)->first();
                            if ($flatRow && (float)$flatRow->price_value > 0) $fullFlatPrice = (float)$flatRow->price_value;
                        } catch (\Exception $e) {}

                        $lsTarget = (float)($booking['payment_info']['land_share_info']['total_land_share_amount'] ?? 0);
                        $dcTarget = (float)($booking['payment_info']['development_charge_info']['total_development_charge_target'] ?? 0);
                        $cfTarget = max(0, $fullFlatPrice - ($lsTarget + $dcTarget));
                        $emiInfo['remaining_construction_fee'] = max(0, $cfTarget - $cfPaid - $discountSum);

                        // If individual discount rows exist in erp_db, append any missing rows
                        if ($bkId) {
                            try {
                                $existingPaymentIds = collect($emiInfo['emi_history'] ?? [])->pluck('payment_id')->map(fn($id) => (int)$id)->toArray();
                                $missingPayments = \Illuminate\Support\Facades\DB::connection('erp_db')->table('lead_payments as lp')
                                    ->leftJoin('emi_schedules as es', 'lp.id', '=', 'es.lead_payment_id')
                                    ->where('lp.booking_id', $bkId)
                                    ->whereIn('lp.payment_type', ['emi', 'emi_due_settlement'])
                                    ->where('lp.verification_status', '!=', 'rejected')
                                    ->whereNotIn('lp.id', $existingPaymentIds)
                                    ->select('lp.id', 'lp.amount', 'lp.payment_date', 'lp.payment_type', 'lp.verification_status', 'lp.is_emi_discount', 'es.emi_no', 'es.due_date', 'es.emi_amount as target_amount')
                                    ->orderBy('lp.payment_date', 'asc')
                                    ->orderBy('lp.id', 'asc')
                                    ->get();

                                foreach ($missingPayments as $mp) {
                                    $emiInfo['emi_history'][] = [
                                        "payment_id" => (string)$mp->id,
                                        "payment_type" => $mp->payment_type,
                                        "target_amount" => $mp->emi_no ? (float)$mp->target_amount : 0,
                                        "amount_paid" => (float)$mp->amount,
                                        "due_amount" => $mp->emi_no ? max(0, (float)$mp->target_amount - (float)$mp->amount) : 0,
                                        "payment_date" => $mp->payment_date ?: 'N/A',
                                        "emi_number" => $mp->emi_no ? (int)$mp->emi_no : null,
                                        "due_date" => $mp->due_date ?: 'N/A',
                                        "verification_status" => $mp->verification_status,
                                        "is_discount" => (!empty($mp->is_emi_discount) && (int)$mp->is_emi_discount === 1)
                                    ];
                                }
                            } catch (\Exception $e) {}
                        }

                        // Check if discount entries exist in emi_history
                        $hasDiscInHistory = collect($emiInfo['emi_history'] ?? [])->contains(fn($h) => !empty($h['is_discount']));
                        if (!$hasDiscInHistory) {
                            $remDisc = $discountSum;
                            $perEmi = (float)($emiInfo['per_emi_amount'] ?? 0);
                            $totDueEmi = (float)($emiInfo['due_emi_amount'] ?? 0);
                            $completedCnt = (int)($emiInfo['total_verified_emi_count'] ?? count($emiInfo['emi_history'] ?? []));

                            // 1. Settle prior due
                            foreach ($emiInfo['emi_history'] as &$eh) {
                                if ($remDisc <= 0) break;
                                $dueAmt = (float)($eh['due_amount'] ?? 0);
                                if ($dueAmt > 0) {
                                    $settle = min($remDisc, $dueAmt);
                                    $eh['due_amount'] = max(0, $dueAmt - $settle);
                                    $remDisc -= $settle;
                                    $totDueEmi = max(0, $totDueEmi - $settle);
                                    $emiInfo['emi_history'][] = [
                                        "payment_id" => "disc_settle_" . ($eh['payment_id'] ?? 'due'),
                                        "payment_type" => "emi_due_settlement",
                                        "target_amount" => 0,
                                        "amount_paid" => $settle,
                                        "due_amount" => 0,
                                        "payment_date" => $eh['payment_date'] ?? date('Y-m-d'),
                                        "emi_number" => $eh['emi_number'] ?? null,
                                        "due_date" => $eh['due_date'] ?? 'N/A',
                                        "verification_status" => "verified",
                                        "is_discount" => true
                                    ];
                                }
                            }
                            unset($eh);

                            // 2. Sequential EMIs
                            while ($remDisc > 0 && $perEmi > 0) {
                                $nextNo = $completedCnt + 1;
                                if ($remDisc >= $perEmi) {
                                    $paid = $perEmi;
                                    $due = 0;
                                    $remDisc -= $perEmi;
                                    $completedCnt++;
                                } else {
                                    $paid = $remDisc;
                                    $due = $perEmi - $paid;
                                    $totDueEmi += $due;
                                    $remDisc = 0;
                                    $completedCnt++;
                                }
                                $emiInfo['emi_history'][] = [
                                    "payment_id" => "disc_emi_" . $nextNo,
                                    "payment_type" => "emi",
                                    "target_amount" => $perEmi,
                                    "amount_paid" => $paid,
                                    "due_amount" => $due,
                                    "payment_date" => date('Y-m-d'),
                                    "emi_number" => $nextNo,
                                    "due_date" => "N/A",
                                    "verification_status" => "verified",
                                    "is_discount" => true
                                ];
                            }

                            $emiInfo['total_verified_emi_count'] = $completedCnt;
                            $unverifiedCnt = (int)($emiInfo['total_unverified_emi_count'] ?? 0);
                            $emiInfo['number_of_emis_paid'] = $completedCnt + $unverifiedCnt;
                            $emiInfo['current_running_emi_number'] = $completedCnt + $unverifiedCnt + 1;
                            $emiInfo['due_emi_amount'] = $totDueEmi;
                        } else {
                            // If discount rows already present, update live counts if erp_db accessible
                            if ($bkId) {
                                try {
                                    $completedCnt = (int) \Illuminate\Support\Facades\DB::connection('erp_db')->table('emi_schedules as es')
                                        ->join('lead_payments as lp', 'es.lead_payment_id', '=', 'lp.id')
                                        ->where('lp.booking_id', $bkId)
                                        ->where('lp.verification_status', 'verified')
                                        ->count();
                                    if ($completedCnt > 0) {
                                        $emiInfo['total_verified_emi_count'] = $completedCnt;
                                        $unverifiedCnt = (int)($emiInfo['total_unverified_emi_count'] ?? 0);
                                        $emiInfo['number_of_emis_paid'] = $completedCnt + $unverifiedCnt;
                                        $emiInfo['current_running_emi_number'] = $completedCnt + $unverifiedCnt + 1;
                                    }
                                    $totalDueEmi = (float) \Illuminate\Support\Facades\DB::connection('erp_db')->table('lead_payments')
                                        ->where('booking_id', $bkId)
                                        ->where('verification_status', 'verified')
                                        ->sum('due_emi_amount');
                                    $emiInfo['due_emi_amount'] = $totalDueEmi;
                                } catch (\Exception $e) {}
                            }
                        }
                        unset($emiInfo);
                    }
                }
            }
            unset($booking);

            // Sync dynamicSavedProps and booking project_info with live calculated totals and owned-flat sizes
            foreach ($dynamicSavedProps as &$sp) {
                $matchedBkIndex = null;
                foreach ($allBookings as $bkIdx => $b) {
                    $bProj = strtolower(trim($b['project_info']['project_name'] ?? ''));
                    $sProj = strtolower(trim($sp['name'] ?? ''));
                    $bFlat = strtoupper(preg_replace('/[^A-Z0-9]/i', '', $b['project_info']['flat_name'] ?? $b['project_info']['flat_no'] ?? ''));
                    $sFlat = strtoupper(preg_replace('/[^A-Z0-9]/i', '', $sp['flatNo'] ?? ''));
                    if (($bFlat && $sFlat && $bFlat === $sFlat) || ($bProj && $sProj && $bProj === $sProj)) {
                        $matchedBkIndex = $bkIdx;
                        if ($bFlat && $sFlat && $bFlat === $sFlat) {
                            break;
                        }
                    }
                }
                if ($matchedBkIndex === null && isset($allBookings[0])) {
                    $matchedBkIndex = 0;
                }
                $matchedBk = $matchedBkIndex !== null ? $allBookings[$matchedBkIndex] : null;

                if ($matchedBk) {
                    $pInfo = $matchedBk['payment_info'] ?? [];
                    $eInfo = $pInfo['emi_info'] ?? [];
                    $projInfo = $matchedBk['project_info'] ?? [];

                    // Bidirectional owned-flat size sync (booking.project_info <-> savedProperties)
                    $bkSqft = (float) preg_replace('/[^\d.]/', '', (string) ($projInfo['sqft'] ?? $projInfo['size_sqft'] ?? $projInfo['flat_size'] ?? 0));
                    $spSqft = (float) preg_replace('/[^\d.]/', '', (string) ($sp['size_sqft'] ?? $sp['sqft'] ?? $sp['flatSize'] ?? 0));
                    $resolvedSqft = $bkSqft > 0 ? $bkSqft : ($spSqft > 0 ? $spSqft : 0);

                    if ($resolvedSqft > 0) {
                        $cleanNum = floor($resolvedSqft) == $resolvedSqft ? (int) $resolvedSqft : $resolvedSqft;
                        $sp['flatSize'] = (string) $resolvedSqft . ' sqft';
                        $sp['size_sqft'] = $cleanNum;
                        $sp['sqft'] = $cleanNum;

                        if ($bkSqft <= 0 && $matchedBkIndex !== null) {
                            $allBookings[$matchedBkIndex]['project_info']['sqft'] = $cleanNum;
                            $allBookings[$matchedBkIndex]['project_info']['size_sqft'] = $cleanNum;
                            $allBookings[$matchedBkIndex]['project_info']['flat_size'] = (string) $resolvedSqft . ' sqft';
                        } elseif ($matchedBkIndex !== null) {
                            $allBookings[$matchedBkIndex]['project_info']['size_sqft'] = $cleanNum;
                            $allBookings[$matchedBkIndex]['project_info']['flat_size'] = (string) $resolvedSqft . ' sqft';
                        }
                    }

                    $disc = (float)($pInfo['approved_emi_discount'] ?? 0);
                    if ($disc > 0) {
                        $sp['approved_emi_discount'] = number_format($disc);
                        $sp['total_emi_discount_amount'] = number_format($disc);
                    } else {
                        if (!isset($sp['approved_emi_discount'])) $sp['approved_emi_discount'] = '0';
                        if (!isset($sp['total_emi_discount_amount'])) $sp['total_emi_discount_amount'] = '0';
                    }
                    if (isset($pInfo['total_due'])) {
                        $sp['due_payment'] = number_format((float)$pInfo['total_due']);
                    }
                    if (isset($pInfo['total_paid'])) {
                        $sp['partial_payment'] = number_format((float)$pInfo['total_paid']);
                    }
                    if (isset($pInfo['total_price'])) {
                        $sp['price'] = number_format((float)$pInfo['total_price']);
                    }
                    if (isset($pInfo['total_payable'])) {
                        $sp['total_payable'] = number_format((float)$pInfo['total_payable']);
                    }
                    if (isset($eInfo['number_of_emis_paid'])) {
                        $sp['emi_completed'] = (string)$eInfo['number_of_emis_paid'];
                    }
                    if (isset($eInfo['total_emi_amount_paid'])) {
                        $sp['total_emi_paid'] = number_format((float)$eInfo['total_emi_amount_paid']);
                    }
                } else {
                    if (!isset($sp['approved_emi_discount'])) {
                        $sp['approved_emi_discount'] = '0';
                    }
                    if (!isset($sp['total_emi_discount_amount'])) {
                        $sp['total_emi_discount_amount'] = '0';
                    }
                }
            }
            unset($sp);

            // Ensure client identity is accurate from resolved client
            if ($clientInfoPayload) {
                if (!empty($clientName)) $clientInfoPayload['client_name'] = $clientName;
                if (!empty($leadId)) $clientInfoPayload['lead_id'] = (string)$leadId;
                if (!empty($phone)) $clientInfoPayload['phone'] = $phone;
                if (!empty($email)) $clientInfoPayload['email'] = $email;
            } else {
                $clientInfoPayload = [
                    'lead_id'     => (string)$leadId,
                    'client_name' => $clientName,
                    'phone'       => $phone,
                    'email'       => $email,
                    'company'     => '',
                    'designation' => ''
                ];
            }

            // Construct the unified data object
            $data = [
                'success' => true,
                'message' => 'Dynamic payment data loaded.',
                'data' => [
                    [
                        'client_info' => $clientInfoPayload,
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
                                        
                                        $clientFlatSqft = (float)($booking['project_info']['sqft'] ?? $booking['project_info']['size_sqft'] ?? 0);

                                        // Fallback to savedProperties if sqft not found in booking (match flatNo first, then project name)
                                        if ($clientFlatSqft <= 0 && !empty($dynamicSavedProps)) {
                                            $bkFlatNorm = strtoupper(preg_replace('/[^A-Z0-9]/i', '', $booking['project_info']['flat_name'] ?? $booking['project_info']['flat_no'] ?? ''));
                                            $matchedProp = collect($dynamicSavedProps)->first(function ($spItem) use ($bkProjectName, $bkFlatNorm) {
                                                $spFlatNorm = strtoupper(preg_replace('/[^A-Z0-9]/i', '', $spItem['flatNo'] ?? ''));
                                                if ($bkFlatNorm !== '' && $spFlatNorm === $bkFlatNorm) {
                                                    return true;
                                                }
                                                return strtolower(trim($spItem['name'] ?? '')) === strtolower(trim($bkProjectName));
                                            });
                                            if ($matchedProp) {
                                                $rawFallbackSize = $matchedProp['size_sqft'] ?? $matchedProp['sqft'] ?? $matchedProp['flatSize'] ?? '';
                                                $clientFlatSqft = (float)preg_replace('/[^0-9.]/', '', (string)$rawFallbackSize);
                                            }
                                        }

                                        if ($clientFlatSqft > 0) {
                                            $cleanSqftNum = floor($clientFlatSqft) == $clientFlatSqft ? (int) $clientFlatSqft : $clientFlatSqft;
                                            $data['data'][0]['bookings'][$index]['project_info']['sqft'] = $cleanSqftNum;
                                            $data['data'][0]['bookings'][$index]['project_info']['size_sqft'] = $cleanSqftNum;
                                            $data['data'][0]['bookings'][$index]['project_info']['flat_size'] = (string) $clientFlatSqft . ' sqft';
                                        }

                                        $costPerSqft = (float)($summary['cost_per_sqft'] ?? 0);
                                        $costPerShare = $clientFlatSqft > 0
                                            ? round($costPerSqft * $clientFlatSqft, 2)
                                            : round((float)($summary['cost_per_share'] ?? 0), 2);
                                        $clientTotalExpense = round($costPerShare + $clientLandShare + $clientDevCharge, 2);

                                        // Inject project_expenses directly into the booking object
                                        $data['data'][0]['bookings'][$index]['project_expenses'] = [
                                            'total_project_expense' => round((float)($summary['total_expense'] ?? 0), 2),
                                            'cost_per_share' => $costPerShare,
                                            'cost_per_sqft' => round($costPerSqft, 2),
                                            'client_land_share_amount' => round($clientLandShare, 2),
                                            'client_development_charge' => round($clientDevCharge, 2),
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
        $clientName = $clientInfo['name'] ?? '';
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
            $erpApiUrl = config('services.erp.url') ?: env('ERP_SYSTEM_URL', env('ERP_API_URL', 'http://127.0.0.1/TPHL-ERP'));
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
                        
                        $costPerShare = $clientFlatSqft > 0
                            ? round($costPerSqft * $clientFlatSqft, 2)
                            : round((float)($data['data']['summary']['cost_per_share'] ?? 0), 2);
                        $clientTotalExpense = round($costPerShare + ($clientLandShare ?? 0) + ($clientDevCharge ?? 0), 2);

                        if (!isset($data['data']['summary'])) {
                            $data['data']['summary'] = [];
                        }
                        
                        $data['data']['summary']['cost_per_share'] = $costPerShare;
                        $data['data']['summary']['client_total_expense'] = $clientTotalExpense;
                        $data['data']['summary']['client_land_share'] = round($clientLandShare ?? 0, 2);
                        $data['data']['summary']['client_development_charge'] = round($clientDevCharge ?? 0, 2);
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



