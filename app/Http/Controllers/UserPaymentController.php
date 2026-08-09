<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class UserPaymentController extends Controller
{
    /**
     * Get Client Payment Information
     * Fetches static user from JSON and dynamic payment data from ERP Database (tphl_db)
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

        // 1. Get Static User Data (if exists)
        $staticUser = $this->getStaticUserById($userId);
        
        // Initialize Response Data
        $responseData = [
            "client_info" => $staticUser ?: [], // Use static user if found, else empty array
            "bookings" => []
        ];

        $erpClient = null;

        // 2. Try to find the client in ERP database
        try {
            if ($staticUser) {
                // If user found in App DB, match with ERP by phone
                $phone = $staticUser['phone'] ?? $staticUser['phone_number'] ?? null;
                if ($phone) {
                    $cleanPhone = preg_replace('/[^0-9]/', '', $phone);
                    $erpClient = DB::connection('erp_db')->table('leads')
                        ->where('phone', 'LIKE', '%' . $cleanPhone . '%')
                        ->orWhere('phone_number', 'LIKE', '%' . $cleanPhone . '%')
                        ->first();
                }
            } else {
                // Fallback: If not found in App DB, assume the passed ID is the ERP lead_id
                $erpClient = DB::connection('erp_db')->table('leads')
                    ->where('id', $userId)
                    ->first();
                    
                // If found directly in ERP, populate client_info from ERP data
                if ($erpClient) {
                    $responseData['client_info'] = [
                        'lead_id' => $erpClient->id,
                        'client_name' => $erpClient->full_name,
                        'phone' => $erpClient->phone ?? $erpClient->phone_number,
                        'email' => $erpClient->email ?? '',
                        'company' => $erpClient->company ?? '',
                        'designation' => $erpClient->designation ?? ''
                    ];
                }
            }

            if ($erpClient) {
                // If we found an ERP client (either via phone match or direct ID), fetch details
                $responseData['client_info']['lead_id'] = $erpClient->id;
                $responseData['client_info']['company'] = $erpClient->company ?? $responseData['client_info']['company'] ?? '';
                $responseData['client_info']['designation'] = $erpClient->designation ?? $responseData['client_info']['designation'] ?? '';

                    // 3. Fetch all bookings for this client
                    $bookings = DB::connection('erp_db')->table('lead_bookings')
                        ->where('lead_id', $erpClient->id)
                        ->where('booking_status', '!=', 'cancelled')
                        ->get();

                    foreach ($bookings as $booking) {
                        $project = DB::connection('erp_db')->table('projects')->where('id', $booking->project_id)->first();
                        $flat = DB::connection('erp_db')->table('flats')->where('id', $booking->flat_id)->first();
                        
                        // Fetch agent name
                        $agentPayment = DB::connection('erp_db')->table('lead_payments')
                            ->where('booking_id', $booking->id)
                            ->where('payment_type', 'booking_money')
                            ->first();
                            
                        $agentName = "System";
                        if ($agentPayment && $agentPayment->created_by) {
                            $agent = DB::connection('erp_db')->table('users')->where('id', $agentPayment->created_by)->first();
                            $agentName = $agent ? $agent->full_name : "System";
                        }

                        // Calculate Payment Data
                        $payments = DB::connection('erp_db')->table('lead_payments')
                            ->where('booking_id', $booking->id)
                            ->whereIn('payment_status', ['paid', 'partially_paid'])
                            ->get();

                        $verifiedPayments = $payments->where('verification_status', 'verified');

                        // Base Calculations
                        $agreementValue = (float) $booking->agreement_value;
                        $discountAmount = (float) $booking->discount_amount;
                        $totalPayable = $agreementValue - $discountAmount;
                        
                        $totalPaid = $verifiedPayments->sum('amount');
                        $totalDue = $totalPayable - $totalPaid;

                        // Groups
                        $bookingMoneyPaid = $verifiedPayments->where('payment_type', 'booking_money')->sum('amount');
                        $registrationPaid = $verifiedPayments->where('payment_type', 'registration')->sum('amount');
                        $mutationCostPaid = $verifiedPayments->where('payment_type', 'mutation_cost')->sum('amount');
                        
                        $devChargePaid = $verifiedPayments->where('payment_type', 'development_charge')->sum('amount');
                        
                        $emiPaid = $verifiedPayments->whereIn('payment_type', ['emi', 'emi_due_settlement'])->sum('amount');
                        $totalDueEmi = $verifiedPayments->where('due_emi_amount', '>', 0)->sum('due_emi_amount');
                        $totalServiceFee = $verifiedPayments->whereIn('payment_type', ['emi', 'emi_due_settlement'])->sum('service_fee');

                        // Targets
                        $landShareTarget = $flat ? (float) $flat->land_share_value : 0;
                        $devChargeTarget = $flat ? (float) $flat->development_charges : 0;
                        
                        $additionalLandSharePaid = $verifiedPayments->where('payment_type', 'land_share')->sum('amount');
                        $totalLandSharePaid = $bookingMoneyPaid + $registrationPaid + $mutationCostPaid + $additionalLandSharePaid;

                        // Penalties
                        $allPayments = DB::connection('erp_db')->table('lead_payments')->where('booking_id', $booking->id)->get();
                        $penaltyCharged = $allPayments->where('verification_status', 'verified')->sum('penalty_amount');
                        $penaltyPaid = $allPayments->sum('penalty_paid');
                        $penaltyWaived = $allPayments->sum('penalty_waived');
                        
                        // Per EMI Amount Calc
                        $totalPrice = $flat ? (float) $flat->price_value : 0;
                        $constructionFee = max(0, $totalPrice - ($landShareTarget + $devChargeTarget));
                        
                        $emiStats = DB::connection('erp_db')->table('lead_payments')
                            ->where('booking_id', $booking->id)
                            ->whereNotNull('total_emi_no')
                            ->first();
                            
                        $totalEmiCount = $emiStats ? (int) $emiStats->total_emi_no : 0;
                        $perEmiAmount = ($totalEmiCount > 0) ? round($constructionFee / $totalEmiCount) : 0;

                        // Completed EMI Count
                        $completedEmiCount = DB::connection('erp_db')->table('emi_schedules')
                            ->join('lead_payments', 'emi_schedules.lead_payment_id', '=', 'lead_payments.id')
                            ->where('lead_payments.booking_id', $booking->id)
                            ->where('lead_payments.verification_status', 'verified')
                            ->count();

                        // Build Booking Object
                        $bookingData = [
                            "booking_id" => $booking->id,
                            "agent_info" => [
                                "agent_name" => $agentName
                            ],
                            "project_info" => [
                                "project_id" => $project ? $project->id : null,
                                "project_name" => $project ? $project->name : 'N/A',
                                "flat_id" => $flat ? $flat->id : null,
                                "flat_name" => $flat ? $flat->flat_name : 'N/A',
                                "floor_no" => $flat ? $flat->floor_no : 'N/A',
                                "sqft" => $flat ? $flat->sqft : 0
                            ],
                            "payment_info" => [
                                "total_agreement_value" => $agreementValue,
                                "approved_discount_amount" => $discountAmount,
                                "total_payable" => $totalPayable,
                                "total_paid" => $totalPaid,
                                "total_due" => $totalDue,
                                "booking_and_registration" => [
                                    "booking_money_paid" => $bookingMoneyPaid,
                                    "registration_paid" => $registrationPaid,
                                    "mutation_cost_paid" => $mutationCostPaid
                                ],
                                "land_share" => [
                                    "total_land_share_target" => $landShareTarget,
                                    "total_land_share_paid" => $totalLandSharePaid,
                                    "is_land_share_completed" => ($totalLandSharePaid >= $landShareTarget && $landShareTarget > 0)
                                ],
                                "development_charge" => [
                                    "total_development_charge_target" => $devChargeTarget,
                                    "development_charge_paid" => $devChargePaid,
                                    "is_dev_charge_completed" => ($devChargePaid >= $devChargeTarget && $devChargeTarget > 0)
                                ],
                                "emi_data" => [
                                    "per_emi_amount" => $perEmiAmount,
                                    "total_emi_paid" => $emiPaid,
                                    "total_service_fee_paid" => $totalServiceFee,
                                    "completed_emi_count" => $completedEmiCount,
                                    "due_emi_amount" => $totalDueEmi,
                                    "has_due_emi" => ($totalDueEmi > 0),
                                    "bulk_emi_discount_received" => $verifiedPayments->sum('bulk_emi_discount'),
                                    "penalty_info" => [
                                        "total_penalty_charged" => $penaltyCharged,
                                        "total_penalty_paid" => $penaltyPaid,
                                        "total_penalty_waived" => $penaltyWaived,
                                        "has_unpaid_penalty" => ($penaltyCharged > ($penaltyPaid + $penaltyWaived))
                                    ]
                                ]
                            ]
                        ];

                        $responseData['bookings'][] = $bookingData;
                    }
                }
            } catch (\Exception $e) {
                // Log exception if ERP database fails, return static data only
                \Log::error("ERP Database Connection Error: " . $e->getMessage());
            }

        if (empty($responseData['client_info'])) {
            return response()->json([
                "success" => false, 
                "message" => "User not found in App Database or ERP Database!"
            ], 404);
        }

        return response()->json([
            "success" => true,
            "message" => count($responseData['bookings']) > 0 ? "Dynamic payment data loaded." : "Static user data loaded.",
            "data" => [$responseData]
        ], 200, [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }

    /**
     * Helper to get static user from JSON
     */
    private function getStaticUserById($id)
    {
        $path = storage_path('app/json/user.json');
        if (!File::exists($path)) {
            return null;
        }
        $content = File::get($path);
        $allUsers = json_decode($content, true)['users'] ?? [];
        
        $foundUser = collect($allUsers)->firstWhere('id', $id);
        if ($foundUser) {
            unset($foundUser['password']);
        }
        return $foundUser;
    }
}
