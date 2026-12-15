<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class ErpClientService
{
    /**
     * Cache for user.json contents
     */
    protected static $staticUsersCache = null;

    /**
     * Get all users from static user.json
     */
    public static function getStaticUsers(): array
    {
        if (self::$staticUsersCache !== null) {
            return self::$staticUsersCache;
        }

        $path = storage_path('app/json/user.json');
        if (!File::exists($path)) {
            return [];
        }

        $content = File::get($path);
        $data = json_decode($content, true);
        self::$staticUsersCache = $data['users'] ?? [];

        return self::$staticUsersCache;
    }

    /**
     * Find static user by ID, email, or phone
     */
    public static function findStaticUser($identifier)
    {
        $users = self::getStaticUsers();
        if (empty($users) || empty($identifier)) {
            return null;
        }

        $cleanId = is_numeric($identifier) ? (int)$identifier : null;
        $cleanPhone = preg_replace('/[^0-9]/', '', (string)$identifier);
        $cleanEmail = is_string($identifier) && filter_var($identifier, FILTER_VALIDATE_EMAIL) ? strtolower(trim($identifier)) : null;

        return collect($users)->first(function ($u) use ($cleanId, $cleanPhone, $cleanEmail, $identifier) {
            if ($cleanId !== null && isset($u['id']) && (int)$u['id'] === $cleanId) {
                return true;
            }
            if ($cleanEmail !== null && isset($u['email']) && strtolower(trim($u['email'])) === $cleanEmail) {
                return true;
            }
            if ($cleanPhone !== null && strlen($cleanPhone) >= 8) {
                $uPhone = preg_replace('/[^0-9]/', '', $u['phone'] ?? $u['phone_number'] ?? '');
                if ($uPhone && (str_ends_with($uPhone, substr($cleanPhone, -8)) || str_ends_with($cleanPhone, substr($uPhone, -8)))) {
                    return true;
                }
            }
            return false;
        });
    }

    /**
     * Resolve client identity across ERP DB and user.json
     * Supports: ERP lead_id, onboard_clients id, legacy user.json ID (e.g. 319), phone, or email
     */
    public static function resolveClient($identifier): array
    {
        $result = [
            'lead_id'        => null,
            'lead'           => null,
            'onboard_client' => null,
            'static_user'    => null,
            'name'           => '',
            'phone'          => '',
            'email'          => '',
        ];

        if (empty($identifier)) {
            return $result;
        }

        // 1. Check if identifier is in user.json (e.g. legacy id 319)
        $staticUser = self::findStaticUser($identifier);
        if ($staticUser) {
            $result['static_user'] = $staticUser;
            $result['name'] = $staticUser['name'] ?? '';
            $result['phone'] = $staticUser['phone'] ?? $staticUser['phone_number'] ?? '';
            $result['email'] = $staticUser['email'] ?? '';
        }

        $cleanPhone = preg_replace('/[^0-9]/', '', $result['phone'] ?: (string)$identifier);
        $email = $result['email'] ?: (is_string($identifier) && filter_var($identifier, FILTER_VALIDATE_EMAIL) ? strtolower(trim($identifier)) : null);

        // 2. Look up onboard_clients in ERP database
        try {
            $onboardQuery = DB::connection('erp_db')->table('onboard_clients');
            if ($email) {
                $emailLower = strtolower(trim($email));
                $onboardQuery->where(function ($q) use ($emailLower) {
                    $q->whereRaw('LOWER(login_email) = ?', [$emailLower])
                      ->orWhereRaw('LOWER(email) = ?', [$emailLower]);
                })
                ->orderByRaw('LOWER(login_email) = ? DESC', [$emailLower])
                ->orderByDesc('updated_at')
                ->orderByDesc('id');
            } elseif (strlen($cleanPhone) >= 8) {
                // Find lead by phone first, then find onboard
                $leadByPhone = DB::connection('erp_db')->table('leads')
                    ->where(function ($q) use ($cleanPhone) {
                        $q->where('phone', 'like', '%' . substr($cleanPhone, -8) . '%')
                          ->orWhere('phone_number', 'like', '%' . substr($cleanPhone, -8) . '%');
                    })
                    ->orderBy('id', 'desc')
                    ->first();
                if ($leadByPhone) {
                    $onboardQuery->where('lead_id', $leadByPhone->id);
                } else {
                    $onboardQuery->whereRaw('0 = 1');
                }
            } elseif (is_numeric($identifier) && !$staticUser) {
                $onboardQuery->where(function ($q) use ($identifier) {
                    $q->where('lead_id', (int)$identifier)
                      ->orWhere('id', (int)$identifier)
                      ->orWhere('lead_booking_id', (int)$identifier);
                });
            } else {
                $onboardQuery->whereRaw('0 = 1');
            }

            $onboardClient = $onboardQuery->first();
            if ($onboardClient) {
                $result['onboard_client'] = $onboardClient;
                if ($onboardClient->lead_id) {
                    $result['lead_id'] = (int)$onboardClient->lead_id;
                }
                if (!empty($onboardClient->login_email)) {
                    $result['email'] = $onboardClient->login_email;
                }
            }
        } catch (\Exception $e) {
            \Log::warning("ErpClientService: Failed to query onboard_clients: " . $e->getMessage());
        }

        // 3. Look up leads in ERP database if lead_id not yet known
        try {
            if (!$result['lead_id']) {
                // First try matching lead by phone if available (e.g. from staticUser)
                if (strlen($cleanPhone) >= 8) {
                    $leadByPhone = DB::connection('erp_db')->table('leads')
                        ->where(function ($q) use ($cleanPhone) {
                            $q->where('phone', 'like', '%' . substr($cleanPhone, -8) . '%')
                              ->orWhere('phone_number', 'like', '%' . substr($cleanPhone, -8) . '%');
                        })
                        ->orderBy('id', 'desc')
                        ->first();
                    if ($leadByPhone) {
                        $result['lead'] = $leadByPhone;
                        $result['lead_id'] = (int)$leadByPhone->id;
                    }
                }

                // If not found by phone, and identifier is numeric and NOT a staticUser id
                if (!$result['lead_id'] && is_numeric($identifier) && !$staticUser) {
                    $leadExists = DB::connection('erp_db')->table('leads')->where('id', (int)$identifier)->first();
                    if ($leadExists) {
                        $result['lead'] = $leadExists;
                        $result['lead_id'] = (int)$leadExists->id;
                    }
                }
            } else {
                $result['lead'] = DB::connection('erp_db')->table('leads')->where('id', $result['lead_id'])->first();
            }

            if ($result['lead']) {
                $l = $result['lead'];
                if (empty($result['name'])) $result['name'] = $l->full_name ?? '';
                if (empty($result['phone'])) $result['phone'] = $l->phone ?: ($l->phone_number ?? '');
                if (empty($result['email'])) $result['email'] = $l->email ?? '';
            }
        } catch (\Exception $e) {
            \Log::warning("ErpClientService: Failed to query leads: " . $e->getMessage());
        }

        // 3.5. If not resolved via local ERP DB, query ERP REST API
        if (!$result['lead_id'] && !$result['onboard_client']) {
            try {
                $erpApiUrl = config('services.erp.url') ?: env('ERP_SYSTEM_URL', env('ERP_API_URL', 'https://thepremiumhomesltd.com/TPHL-ERP'));
                $erpApiKey = env('ERP_API_KEY', 'tphl_erp_key_9f8e7d6c5b4a392817065');

                $res = \Illuminate\Support\Facades\Http::withHeaders([
                    'x-api-key' => $erpApiKey
                ])->timeout(8)->get(rtrim($erpApiUrl, '/') . '/api/client-details', [
                    'identifier' => $identifier
                ]);

                if ($res->successful()) {
                    $apiData = $res->json();
                    if (!empty($apiData['success']) && !empty($apiData['client'])) {
                        $c = $apiData['client'];
                        $result['lead_id'] = (int)($c['lead_id'] ?? $c['id']);
                        $result['name'] = $c['name'] ?: $result['name'];
                        $result['phone'] = $c['phone'] ?: $result['phone'];
                        $result['email'] = $c['email'] ?: $result['email'];
                        $result['api_client'] = $c;
                    }
                }
            } catch (\Exception $apiEx) {
                \Log::warning("ErpClientService: ERP API client-details failed: " . $apiEx->getMessage());
            }
        }

        return $result;
    }

    /**
     * Apply unified active-booking filter (excludes deleted, cancelled, refunded, and transferred units)
     */
    protected static function applyActiveBookingFilter($query, string $alias = '')
    {
        $prefix = $alias !== '' ? ($alias . '.') : '';
        return $query
            ->whereNull($prefix . 'deleted_at')
            ->whereRaw("LOWER(COALESCE({$prefix}booking_status, '')) NOT IN ('cancelled', 'canceled', 'refunded', 'transferred')")
            ->whereRaw("({$prefix}landshare_status IS NULL OR LOWER({$prefix}landshare_status) NOT IN ('cancelled', 'canceled', 'refunded'))")
            ->whereRaw("({$prefix}transfer_status IS NULL OR {$prefix}transfer_status = 0)")
            ->whereRaw("NOT EXISTS (SELECT 1 FROM client_refund_requests crr WHERE crr.booking_id = {$prefix}id AND LOWER(COALESCE(crr.status, '')) IN ('approved', 'refunded', 'paid', 'completed'))");
    }

    /**
     * Build dynamic savedProperties array for a client
     * Guarantees 100% preservation of camera links, Google Sheets, Google Drive, and live financial totals
     */
    public static function buildDynamicSavedProperties($leadId, $phone = null, $email = null): array
    {
        $savedProperties = [];

        // 1. Get bookings from ERP DB if leadId exists
        $bookings = collect();
        if ($leadId) {
            try {
                $bkQuery = DB::connection('erp_db')->table('lead_bookings')
                    ->where('lead_id', (int)$leadId);
                self::applyActiveBookingFilter($bkQuery);
                $bookings = $bkQuery
                    ->orderByRaw("(booking_status = 'completed') DESC, id DESC")
                    ->get();
            } catch (\Exception $e) {
                \Log::warning("ErpClientService: Failed to get bookings for lead $leadId: " . $e->getMessage());
            }
        }

        // Check if current lead has a completed/paid booking, or if phone has a better completed booking
        $hasPaidOrCompleted = $bookings->contains(function ($bk) {
            return ($bk->booking_status ?? '') === 'completed' || strtolower($bk->payment_status ?? '') === 'paid';
        });

        if ((!$hasPaidOrCompleted || $bookings->isEmpty()) && $phone) {
            try {
                $cleanPhone = preg_replace('/[^0-9]/', '', $phone);
                if (strlen($cleanPhone) >= 8) {
                    $last8 = substr($cleanPhone, -8);
                    $phoneBkQuery = DB::connection('erp_db')->table('lead_bookings as lb')
                        ->join('leads as l', 'lb.lead_id', '=', 'l.id')
                        ->where(function ($q) use ($last8) {
                            $q->where('l.phone', 'LIKE', "%{$last8}%")
                              ->orWhere('l.phone_number', 'LIKE', "%{$last8}%");
                        });
                    self::applyActiveBookingFilter($phoneBkQuery, 'lb');
                    $phoneBookings = $phoneBkQuery
                        ->orderByRaw("(lb.booking_status = 'completed') DESC, (lb.payment_status = 'paid') DESC, lb.id DESC")
                        ->select('lb.*')
                        ->get();

                    $completedPhoneBk = $phoneBookings->first(function ($pb) {
                        return ($pb->booking_status ?? '') === 'completed' || strtolower($pb->payment_status ?? '') === 'paid';
                    });

                    if ($completedPhoneBk && !$hasPaidOrCompleted) {
                        $bookings = collect([$completedPhoneBk]);
                    } elseif ($bookings->isEmpty()) {
                        $bookings = $phoneBookings;
                    }
                }
            } catch (\Exception $e) {
                \Log::warning("ErpClientService: Failed to get bookings by phone: " . $e->getMessage());
            }
        }

        // If local bookings DB failed or empty, try ERP REST API
        if ($bookings->isEmpty() && ($leadId || $email || $phone)) {
            try {
                $erpApiUrl = config('services.erp.url') ?: env('ERP_SYSTEM_URL', env('ERP_API_URL', 'https://thepremiumhomesltd.com/TPHL-ERP'));
                $erpApiKey = env('ERP_API_KEY', 'tphl_erp_key_9f8e7d6c5b4a392817065');

                $res = \Illuminate\Support\Facades\Http::withHeaders([
                    'x-api-key' => $erpApiKey
                ])->timeout(8)->get(rtrim($erpApiUrl, '/') . '/api/client-details', [
                    'identifier' => $leadId ?: ($email ?: $phone)
                ]);

                if ($res->successful()) {
                    $apiData = $res->json();
                    if (!empty($apiData['success']) && !empty($apiData['client']['savedProperties'])) {
                        $fallbackProps = $apiData['client']['savedProperties'];
                        $erpBaseUrl = rtrim(env('ERP_SYSTEM_URL', 'https://thepremiumhomesltd.com/TPHL-ERP'), '/');
                        $staticFallbackUser = ($leadId ? self::findStaticUser($leadId) : null)
                            ?? ($email ? self::findStaticUser($email) : null)
                            ?? ($phone ? self::findStaticUser($phone) : null);
                        $staticFallbackProps = $staticFallbackUser['savedProperties'] ?? [];

                        foreach ($fallbackProps as &$prop) {
                            if (isset($prop['image']) && str_contains($prop['image'], 'api.dpremiumhomes.com/assets/Property/')) {
                                $filename = basename(parse_url($prop['image'], PHP_URL_PATH));
                                $prop['image'] = $erpBaseUrl . "/public/uploads/projects/" . $filename;
                            }

                            $rawSize = $prop['flatSize'] ?? $prop['size_sqft'] ?? $prop['sqft'] ?? '';
                            if (empty($rawSize) && !empty($staticFallbackProps)) {
                                $propFlat = strtoupper(preg_replace('/[^A-Z0-9]/i', '', $prop['flatNo'] ?? ''));
                                $matchedStatic = collect($staticFallbackProps)->first(function ($sp) use ($prop, $propFlat) {
                                    $spFlat = strtoupper(preg_replace('/[^A-Z0-9]/i', '', $sp['flatNo'] ?? ''));
                                    if ($propFlat && $spFlat && $propFlat === $spFlat) {
                                        return true;
                                    }
                                    return !empty($prop['name']) && strtolower(trim($sp['name'] ?? '')) === strtolower(trim($prop['name']));
                                }) ?? ($staticFallbackProps[0] ?? null);

                                if ($matchedStatic) {
                                    $rawSize = $matchedStatic['flatSize'] ?? $matchedStatic['size_sqft'] ?? $matchedStatic['sqft'] ?? '';
                                }
                            }

                            $cVal = preg_replace('/[^\d.]/', '', (string) $rawSize);
                            if ($cVal !== '' && is_numeric($cVal) && (float) $cVal > 0) {
                                $numSqft = (float) $cVal;
                                $prop['flatSize'] = (string) $numSqft . ' sqft';
                                $prop['size_sqft'] = floor($numSqft) == $numSqft ? (int) $numSqft : $numSqft;
                                $prop['sqft'] = $prop['size_sqft'];
                            } else {
                                $prop['flatSize'] = (string) ($prop['flatSize'] ?? '');
                                $prop['size_sqft'] = null;
                                $prop['sqft'] = null;
                            }
                        }
                        unset($prop);
                        return $fallbackProps;
                    }
                }
            } catch (\Exception $apiEx) {
                \Log::warning("ErpClientService: ERP API buildDynamicSavedProperties failed: " . $apiEx->getMessage());
            }
        }

        // 2. Get onboard_clients records for links
        $onboardRecords = collect();
        try {
            $onboardRecords = DB::connection('erp_db')->table('onboard_clients')
                ->where(function ($q) use ($leadId, $email) {
                    if ($leadId) $q->where('lead_id', (int)$leadId);
                    if ($email) $q->orWhere('email', $email)->orWhere('login_email', $email);
                })
                ->get();
        } catch (\Exception $e) {
            \Log::warning("ErpClientService: Failed to get onboard records: " . $e->getMessage());
        }

        // 3. Fallback static user from user.json for links & extra metadata
        $matchedStaticUser = null;
        if ($leadId) {
            $matchedStaticUser = self::findStaticUser($leadId);
        }
        if (!$matchedStaticUser && $email) {
            $matchedStaticUser = self::findStaticUser($email);
        }
        if (!$matchedStaticUser && $phone) {
            $matchedStaticUser = self::findStaticUser($phone);
        }

        // If no bookings in ERP DB, but static user exists, return static savedProperties directly
        if ($bookings->isEmpty() && $matchedStaticUser && !empty($matchedStaticUser['savedProperties'])) {
            return $matchedStaticUser['savedProperties'];
        }

        // 4. Construct savedProperties per booking
        foreach ($bookings as $booking) {
            $project = null;
            $flat = null;
            try {
                $project = DB::connection('erp_db')->table('projects')->where('id', $booking->project_id)->first();
                $flat = DB::connection('erp_db')->table('flats')->where('id', $booking->flat_id)->first();
            } catch (\Exception $e) {
                \Log::warning("ErpClientService: Failed to fetch project/flat: " . $e->getMessage());
            }

            // Calculate live payments from lead_payments
            $flatPrice = $flat ? (float)$flat->price_value : 0;
            if ($flatPrice <= 0) {
                $flatPrice = (float)$booking->agreement_value;
            }
            $discountAmount = (float)$booking->discount_amount;
            $totalPayable = $flatPrice - $discountAmount;

            $totalPaid = 0;
            $bookingMoneyPaid = 0;
            $landSharePaid = 0;
            $devChargePaid = 0;
            $emiPaid = 0;
            $totalServiceFee = 0;
            $bulkEmiDiscount = 0;

            try {
                $payments = DB::connection('erp_db')->table('lead_payments')
                    ->where('booking_id', $booking->id)
                    ->where(function ($q) {
                        $q->whereNull('is_trashed')->orWhere('is_trashed', 0);
                    })
                    ->whereIn('payment_status', ['paid', 'partially_paid', 'pending'])
                    ->where(function ($q) {
                        $q->where('verification_status', '!=', 'rejected')
                          ->orWhereNull('verification_status');
                    })
                    ->get();

                foreach ($payments as $p) {
                    if ($p->verification_status !== 'rejected') {
                        $amt = (float)$p->amount;
                        $isDisc = (!empty($p->is_emi_discount) && (int)$p->is_emi_discount === 1);
                        if ($isDisc) {
                            $bulkEmiDiscount += $amt;
                        } else {
                            $totalPaid += $amt;
                            if ($p->payment_type === 'booking_money') $bookingMoneyPaid += $amt;
                            if (in_array($p->payment_type, ['booking_money', 'registration', 'mutation_cost', 'land_share'])) {
                                $landSharePaid += $amt;
                            }
                            if ($p->payment_type === 'development_charge') $devChargePaid += $amt;
                            if (in_array($p->payment_type, ['emi', 'emi_due_settlement'])) {
                                $emiPaid += $amt;
                                $totalServiceFee += (float)($p->service_fee ?? 0);
                            }
                        }
                        $bulkEmiDiscount += (float)($p->bulk_emi_discount ?? 0);
                    }
                }
            } catch (\Exception $e) {
                \Log::warning("ErpClientService: Failed to fetch payments: " . $e->getMessage());
            }

            $totalDue = max(0, $totalPayable - $totalPaid - $bulkEmiDiscount);

            // Find onboard record for this booking/flat
            $onboard = $onboardRecords->first(function ($o) use ($booking) {
                return ($o->lead_booking_id && (int)$o->lead_booking_id === (int)$booking->id)
                    || ($o->flat_id && (int)$o->flat_id === (int)$booking->flat_id);
            }) ?? $onboardRecords->first();

            // Match static property if available for fallback links
            $matchedProp = null;
            if ($matchedStaticUser && !empty($matchedStaticUser['savedProperties'])) {
                $matchedProp = collect($matchedStaticUser['savedProperties'])->first(function ($sp) use ($project, $flat) {
                    if ($project && strtolower(trim($sp['name'] ?? '')) === strtolower(trim($project->name ?? ''))) {
                        return true;
                    }
                    if ($flat && strtoupper(preg_replace('/[^A-Z0-9]/i', '', $sp['flatNo'] ?? '')) === strtoupper(preg_replace('/[^A-Z0-9]/i', '', $flat->flat_name ?? ''))) {
                        return true;
                    }
                    return false;
                }) ?? $matchedStaticUser['savedProperties'][0];
            }

            // Links: onboard_clients -> fallback to user.json -> empty
            $videoLink = !empty($onboard->cameraLink1) ? $onboard->cameraLink1 : ($matchedProp['videoLink'] ?? '');
            $videoLink2 = !empty($onboard->cameraLink2) ? $onboard->cameraLink2 : ($matchedProp['videoLink2'] ?? '');
            $moneyReceiptLink = !empty($onboard->moneyReceiptLink) ? $onboard->moneyReceiptLink : ($matchedProp['moneyReceiptLink'] ?? '');
            $purchaseDetailsLink = !empty($onboard->purchaseDetailsLink) ? $onboard->purchaseDetailsLink : ($matchedProp['purchaseDetailsLink'] ?? '');

            // Image URL formatting
            $image = '';
            if ($project && !empty($project->image)) {
                $erpBaseUrl = rtrim(env('ERP_SYSTEM_URL', 'https://thepremiumhomesltd.com/TPHL-ERP'), '/');
                $image = str_starts_with($project->image, 'http')
                    ? $project->image
                    : $erpBaseUrl . "/public/uploads/projects/" . $project->image;
            }
            if (empty($image)) {
                $image = $matchedProp['image'] ?? '';
            }

            // Format flatSize without trailing zeros (e.g. 1630.0000 -> 1630 sqft, 1630.5000 -> 1630.5 sqft)
            $rawSqft = null;
            foreach ([$flat->sqft ?? null, $flat->flat_size ?? null, $flat->size ?? null, $booking->sqft ?? null, $booking->flat_size ?? null, $matchedProp['flatSize'] ?? null, $matchedProp['size_sqft'] ?? null, $matchedProp['sqft'] ?? null] as $candidateSize) {
                $cleanCandidate = preg_replace('/[^\d.]/', '', (string) ($candidateSize ?? ''));
                if ($cleanCandidate !== '' && is_numeric($cleanCandidate) && (float) $cleanCandidate > 0) {
                    $rawSqft = $cleanCandidate;
                    break;
                }
            }

            $numericSqft = null;
            if ($rawSqft !== null) {
                $floatSqft = (float) $rawSqft;
                $numericSqft = floor($floatSqft) == $floatSqft ? (int) $floatSqft : $floatSqft;
                $flatSizeFormatted = (string) $floatSqft . ' sqft';
            } else {
                $flatSizeFormatted = !empty($matchedProp['flatSize']) ? (string) $matchedProp['flatSize'] : '';
            }

            $flatBedrooms = $flat->bedrooms ?? $flat->beds ?? $matchedProp['bedrooms'] ?? $matchedProp['beds'] ?? null;
            $flatBathrooms = $flat->bathrooms ?? $flat->baths ?? $matchedProp['bathrooms'] ?? $matchedProp['baths'] ?? null;
            $flatBalcony = $flat->balcony ?? $flat->balconies ?? $matchedProp['balcony'] ?? $matchedProp['balconies'] ?? null;

            $savedProperties[] = [
                "id"                   => (int)($project->id ?? $booking->project_id),
                "slug"                 => $project->slug ?? '',
                "name"                 => $project->name ?? '',
                "location"             => $matchedProp['location'] ?? '',
                "image"                => $image,
                "flatNo"               => $flat->flat_name ?? '',
                "flatSize"             => $flatSizeFormatted,
                "size_sqft"            => $numericSqft,
                "sqft"                 => $numericSqft,
                "bedrooms"             => $flatBedrooms !== null && $flatBedrooms !== '' ? (int) $flatBedrooms : null,
                "bathrooms"            => $flatBathrooms !== null && $flatBathrooms !== '' ? (int) $flatBathrooms : null,
                "balcony"              => $flatBalcony !== null && $flatBalcony !== '' ? (int) $flatBalcony : null,
                "price"                => number_format($flatPrice),
                "total_payable"        => number_format($totalPayable),
                "partial_payment"      => number_format($totalPaid),
                "due_payment"          => number_format($totalDue),
                "discount"             => $discountAmount ? number_format($discountAmount) : '',
                "approved_emi_discount"=> $bulkEmiDiscount ? number_format($bulkEmiDiscount) : '0',
                "total_emi_discount_amount"=> $bulkEmiDiscount ? number_format($bulkEmiDiscount) : '0',
                "emi_per_month"        => $matchedProp['emi_per_month'] ?? '',
                "total_emi_paid"       => $emiPaid ? number_format($emiPaid) : ($matchedProp['total_emi_paid'] ?? ''),
                "remaining_emi"        => $matchedProp['remaining_emi'] ?? '',
                "emi_duration"         => $matchedProp['emi_duration'] ?? '',
                "emi_completed"        => $matchedProp['emi_completed'] ?? '',
                "emi_remaining"        => $matchedProp['emi_remaining'] ?? '',
                "next_emi_date"        => $matchedProp['next_emi_date'] ?? '',
                "booking_money"        => $bookingMoneyPaid ? number_format($bookingMoneyPaid) : ($matchedProp['booking_money'] ?? ''),
                "land_share"           => $landSharePaid ? number_format($landSharePaid) : ($matchedProp['land_share'] ?? ''),
                "development_charges"  => $devChargePaid ? number_format($devChargePaid) : ($matchedProp['development_charges'] ?? ''),
                "construction_cost"    => $matchedProp['construction_cost'] ?? '',
                "service_charges"      => $totalServiceFee ? number_format($totalServiceFee) : ($matchedProp['service_charges'] ?? ''),
                "videoLink"            => $videoLink,
                "videoLink2"           => $videoLink2,
                "moneyReceiptLink"     => $moneyReceiptLink,
                "purchaseDetailsLink"  => $purchaseDetailsLink,
                "estimatedDate"        => $matchedProp['estimatedDate'] ?? '2028',
            ];
        }

        // If no booking was processed but static properties exist
        if (empty($savedProperties) && $matchedStaticUser && !empty($matchedStaticUser['savedProperties'])) {
            $savedProperties = $matchedStaticUser['savedProperties'];
        }

        // Sanitize any wrong image paths that leaked from ERP API or user.json, and clean flatSize formatting
        if (!empty($savedProperties)) {
            $erpBaseUrl = rtrim(env('ERP_SYSTEM_URL', 'https://thepremiumhomesltd.com/TPHL-ERP'), '/');
            foreach ($savedProperties as &$prop) {
                if (isset($prop['image']) && str_contains($prop['image'], 'api.dpremiumhomes.com/assets/Property/')) {
                    $filename = basename(parse_url($prop['image'], PHP_URL_PATH));
                    $prop['image'] = $erpBaseUrl . "/public/uploads/projects/" . $filename;
                }

                $rawPropSize = $prop['flatSize'] ?? $prop['size_sqft'] ?? $prop['sqft'] ?? '';
                $cVal = preg_replace('/[^\d.]/', '', (string)$rawPropSize);
                if ($cVal !== '' && is_numeric($cVal) && (float)$cVal > 0) {
                    $numVal = (float)$cVal;
                    $prop['flatSize'] = (string)$numVal . ' sqft';
                    $prop['size_sqft'] = floor($numVal) == $numVal ? (int)$numVal : $numVal;
                    $prop['sqft'] = $prop['size_sqft'];
                } else {
                    if (!array_key_exists('size_sqft', $prop)) {
                        $prop['size_sqft'] = null;
                    }
                    if (!array_key_exists('sqft', $prop)) {
                        $prop['sqft'] = null;
                    }
                }
            }
            unset($prop);
        }

        return $savedProperties;
    }
}
