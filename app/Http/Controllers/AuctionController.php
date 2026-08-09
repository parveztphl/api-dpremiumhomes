<?php

namespace App\Http\Controllers;

use App\Models\Auction;
use App\Models\Bid;
use App\Services\NotificationService;
use App\Services\FcmService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class AuctionController extends Controller
{
    // ─── Helpers ──────────────────────────────────────────────────────

    /**
     * Format a single auction for public API responses.
     */
    private function formatAuction(Auction $auction): array
    {
        $auction->loadCount('bids');
        $auction->load('highestBid');

        $timeLeft = null;
        if (in_array($auction->status, ['active', 'pending'])) {
            $end = Carbon::parse($auction->end_date)->endOfDay();
            if ($end->isFuture()) {
                $timeLeft = Carbon::now()->diff($end)->forHumans(['parts' => 3, 'join' => ', ']);
            } else {
                $timeLeft = 'Ended';
            }
        }

        $data = [
            'id'             => $auction->id,
            'user_id'        => $auction->user_id,
            'user_name'      => $auction->user_name,
            'property_name'  => $auction->property_name,
            'property_slug'  => $auction->property_slug,
            'property_image' => $auction->property_image,
            'location'       => $auction->location,
            'beds'           => $auction->beds,
            'size'           => $auction->size,
            'type'           => $auction->type,
            'flat_no'        => $auction->flat_no,
            'paid_amount'    => $auction->paid_amount,
            'starting_bid'   => $auction->starting_bid,
            'reserve_price'  => $auction->reserve_price,
            'duration_days'  => $auction->duration_days,
            'start_date'     => $auction->start_date->toDateString(),
            'end_date'       => $auction->end_date->toDateString(),
            'status'         => $auction->status,
            'highest_bid'    => $auction->highestBid?->amount ?? null,
            'total_bids'     => $auction->bids_count,
            'time_left'      => $timeLeft,
            'referral_status'=> $auction->referral_status,
            'referral_code_used' => $auction->referral_code_used,
            'referral_amount'=> $auction->referral_amount ? (float)$auction->referral_amount : null,
            'referral_message'=> $auction->referral_message,
        ];

        if ($auction->status === 'completed') {
            $data['winner_user_id']    = $auction->winner_user_id;
            $data['winner_user_name']  = $auction->winner_user_name;
            $data['winner_user_email'] = $auction->winner_user_email;
            $data['winning_bid']       = $auction->winning_bid;
        }

        return $data;
    }

    /**
     * Helper to fetch user data from the local user.json file
     */
    private function getUserFromJson($userId)
    {
        $path = storage_path('app/json/user.json');
        if (!\Illuminate\Support\Facades\File::exists($path)) {
            return null;
        }
        $content = \Illuminate\Support\Facades\File::get($path);
        $data = json_decode($content, true);
        return collect($data['users'] ?? [])->firstWhere('id', $userId);
    }

    /**
     * Format amount in Lakh for display.
     */
    private function formatLakh(float $amount): string
    {
        $lakh = $amount / 100000;

        return number_format($lakh, 2) . ' Lakh';
    }

    // ─── Public Endpoints ────────────────────────────────────────────

    /**
     * GET /api/get-all-auctions
     */
    public function getAllAuctions(): JsonResponse
    {
        $hot = Auction::hot()->live()->take(5)->get()->map(fn ($a) => $this->formatAuction($a));

        $live = Auction::live()->latest('start_date')->get()->map(fn ($a) => $this->formatAuction($a));

        $upcoming = Auction::upcoming()->orderBy('start_date')->get()->map(fn ($a) => $this->formatAuction($a));

        $completed = Auction::completed()
            ->latest('end_date')
            ->take(10)
            ->get()
            ->map(fn ($a) => $this->formatAuction($a));

        return response()->json([
            'success'   => true,
            'hot'       => $hot->values(),
            'live'      => $live->values(),
            'upcoming'  => $upcoming->values(),
            'completed' => $completed->values(),
        ]);
    }

    /**
     * GET /api/get-auction-by-id?id={id}
     */
    public function getAuctionById(Request $request, $id = null): JsonResponse
    {
        $id = $id ?? $request->query('id');

        if (! $id) {
            return response()->json(['success' => false, 'message' => 'Auction ID is required.'], 400);
        }

        $auction = Auction::with('bids')->find($id);

        if (! $auction) {
            return response()->json(['success' => false, 'message' => 'Auction not found.'], 404);
        }

        $highestBidAmount = $auction->bids->first()?->amount;

        $bidHistory = $auction->bids->map(function ($bid) use ($highestBidAmount) {
            return [
                'id'         => $bid->id,
                'user_id'    => $bid->user_id,
                'user_name'  => $bid->user_name,
                'user_email' => $bid->user_email,
                'amount'     => $bid->amount,
                'created_at' => $bid->created_at->toDateTimeString(),
                'is_highest' => (float) $bid->amount === (float) $highestBidAmount,
            ];
        });

        $auctionData = $this->formatAuction($auction);
        $auctionData['bids'] = $bidHistory->values();

        return response()->json([
            'success' => true,
            'auction' => $auctionData,
        ]);
    }

    /**
     * POST /api/create-auction
     */
    public function createAuction(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'user_id'        => 'required|integer',
            'user_email'     => 'required|email',
            'user_name'      => 'required|string|max:255',
            'property_name'  => 'required|string|max:255',
            'property_slug'  => 'nullable|string|max:255',
            'property_image' => 'nullable|string|max:500',
            'location'       => 'nullable|string|max:255',
            'beds'           => 'nullable|integer|min:0',
            'size'           => 'nullable|integer|min:0',
            'type'           => 'nullable|string|in:Pre Construction,Ready Flats',
            'flat_no'        => 'nullable|string|max:50',
            'paid_amount'    => 'required|numeric|min:0',
            'starting_bid'   => 'required|numeric|min:0',
            'reserve_price'  => 'nullable|numeric|min:0',
            'duration_days'  => 'required|integer|min:1|max:90',
            'start_date'     => 'required|date',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $data = $validator->validated();

        // Override user_name and user_email with real data if user exists
        $realUser = $this->getUserFromJson($data['user_id']);
        if ($realUser) {
            $data['user_name'] = $realUser['name'] ?? $data['user_name'];
            $data['user_email'] = $realUser['email'] ?? $data['user_email'];
        }

        // Prevent duplicate: check if this property already has a pending/active auction
        $existing = Auction::where('user_id', $data['user_id'])
            ->where('property_slug', $data['property_slug'])
            ->whereIn('status', ['pending', 'active'])
            ->first();

        if ($existing) {
            return response()->json([
                'success' => false,
                'message' => 'This property already has an active auction. Please edit the existing one instead.',
                'existing_auction_id' => $existing->id,
            ], 422);
        }

        // starting_bid must be >= paid_amount
        if ((float) $data['starting_bid'] < (float) $data['paid_amount']) {
            return response()->json([
                'success' => false,
                'message' => 'Starting bid must be equal to or greater than the paid amount.',
            ], 422);
        }

        $startDate = Carbon::parse($data['start_date']);
        $endDate   = $startDate->copy()->addDays((int) $data['duration_days']);

        $status = $startDate->lte(Carbon::today()) ? 'active' : 'pending';

        $auction = Auction::create(array_merge($data, [
            'end_date' => $endDate->toDateString(),
            'status'   => $status,
        ]));

        try {
            $isLive = $status === 'active';
            NotificationService::push(
                type: $isLive ? 'auction_live' : 'auction_upcoming',
                title: $isLive ? '🔨 Auction LIVE!' : '📢 Upcoming Auction',
                message: $auction->property_name . ($auction->flat_no ? ", Flat {$auction->flat_no}" : '') . ($isLive ? ' — bidding is open!' : " — starts {$auction->start_date->format('M d')}"),
                link: "/dashboard/auction/bid/{$auction->id}",
                requiresAuth: true,
                image: $auction->property_image,
            );

            // FCM Push
            FcmService::notifyAuction(
                'auction_new',
                '🏠 New Auction Live',
                $auction->property_name . ($auction->location ? ' · ' . $auction->location : '') . ' is now up for auction.',
                $auction->id
            );
        } catch (\Exception $e) {
            // Don't fail the auction creation if notification fails
        }

        return response()->json([
            'success' => true,
            'message' => 'Auction created successfully.',
            'auction' => $this->formatAuction($auction->fresh()),
        ], 201);
    }

    /**
     * POST /api/update-auction
     * Edit auction before it goes live (pending status only).
     */
    public function updateAuction(Request $request, $id = null): JsonResponse
    {
        if ($id) {
            $request->merge(['auction_id' => $id]);
        }
        $validator = Validator::make($request->all(), [
            'auction_id'     => 'required|integer|exists:auctions,id',
            'user_id'        => 'required|integer',
            'starting_bid'   => 'nullable|numeric|min:0',
            'reserve_price'  => 'nullable|numeric|min:0',
            'duration_days'  => 'nullable|integer|min:1|max:90',
            'start_date'     => 'nullable|date',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => 'Validation failed.', 'errors' => $validator->errors()], 422);
        }

        $data = $validator->validated();
        $auction = Auction::find($data['auction_id']);

        if ((int) $auction->user_id !== (int) $data['user_id']) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
        }

        if ($auction->status !== 'pending') {
            return response()->json(['success' => false, 'message' => 'Cannot edit an auction that is already live or completed.'], 422);
        }

        if (isset($data['starting_bid'])) $auction->starting_bid = $data['starting_bid'];
        if (isset($data['reserve_price'])) $auction->reserve_price = $data['reserve_price'];
        if (isset($data['duration_days'])) $auction->duration_days = $data['duration_days'];
        if (isset($data['start_date'])) {
            $auction->start_date = $data['start_date'];
            $auction->end_date = Carbon::parse($data['start_date'])->addDays($auction->duration_days)->toDateString();
            
            // Recalculate status based on the new start date
            $auction->status = Carbon::parse($data['start_date'])->lte(Carbon::today()) ? 'active' : 'pending';
        }

        $auction->save();

        return response()->json(['success' => true, 'message' => 'Auction updated.', 'auction' => $this->formatAuction($auction->fresh())]);
    }

    /**
     * POST /api/cancel-auction
     * User can cancel/stop their own auction.
     */
    public function cancelAuction(Request $request, $id = null): JsonResponse
    {
        if ($id) {
            $request->merge(['auction_id' => $id]);
        }
        $validator = Validator::make($request->all(), [
            'auction_id' => 'required|integer|exists:auctions,id',
            'user_id'    => 'required|integer',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => 'Validation failed.'], 422);
        }

        $auction = Auction::find($request->auction_id);

        if ((int) $auction->user_id !== (int) $request->user_id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
        }

        if (in_array($auction->status, ['completed', 'cancelled'])) {
            return response()->json(['success' => false, 'message' => 'Auction is already ' . $auction->status . '.'], 422);
        }

        $auction->update(['status' => 'cancelled']);

        try {
            $title = '❌ Auction Cancelled';
            $body = $auction->property_name . ($auction->location ? ' · ' . $auction->location : '') . ' has been cancelled.';

            \App\Services\NotificationService::push(
                type: 'auction_cancelled',
                title: $title,
                message: $body,
                link: "/dashboard/auction/bid/{$auction->id}",
                requiresAuth: true,
                image: $auction->property_image,
            );

            \App\Services\FcmService::notifyAuction(
                'auction_cancelled',
                $title,
                $body,
                $auction->id
            );
        } catch (\Exception $e) {}

        return response()->json(['success' => true, 'message' => 'Auction cancelled successfully.']);
    }

    /**
     * GET /api/get-user-auctions?user_id={id}
     * Returns user's auctions (pending/active) for the dashboard to check duplicates.
     */
    public function getUserAuctions(Request $request, $userId = null): JsonResponse
    {
        $userId = $userId ?? $request->query('user_id');
        if (! $userId) {
            return response()->json(['success' => false, 'message' => 'user_id required.'], 400);
        }

        $auctions = Auction::where('user_id', $userId)
            ->whereIn('status', ['pending', 'active'])
            ->get()
            ->map(fn ($a) => $this->formatAuction($a));

        return response()->json(['success' => true, 'auctions' => $auctions->values()]);
    }

    /**
     * POST /api/place-bid
     */
    public function placeBid(Request $request, $id = null): JsonResponse
    {
        if ($id) {
            $request->merge(['auction_id' => $id]);
        }
        $validator = Validator::make($request->all(), [
            'auction_id'    => 'required|integer|exists:auctions,id',
            'user_id'       => 'required|integer',
            'user_name'     => 'required|string|max:255',
            'user_email'    => 'required|email',
            'amount'        => 'required|numeric|min:0',
            'referral_code' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $data = $validator->validated();

        // Override user_name and user_email with real data if user exists
        $realUser = $this->getUserFromJson($data['user_id']);
        if ($realUser) {
            $data['user_name'] = $realUser['name'] ?? $data['user_name'];
            $data['user_email'] = $realUser['email'] ?? $data['user_email'];
        }

        // Validate referral code if provided
        if (!empty($data['referral_code'])) {
            $referrer = \App\Models\UserReferralCode::where('referral_code', $data['referral_code'])->first();
            if (!$referrer) {
                return response()->json([
                    'success' => false,
                    'message' => 'The referral code provided is invalid.',
                ], 422);
            }
            if ((int)$referrer->user_id === (int)$data['user_id']) {
                return response()->json([
                    'success' => false,
                    'message' => 'You cannot use your own referral code.',
                ], 422);
            }
        }

        $auction = Auction::find($data['auction_id']);

        // Must be live
        $today = now()->toDateString();
        if (
            $auction->status !== 'active' ||
            $auction->start_date->toDateString() > $today ||
            $auction->end_date->toDateString() < $today
        ) {
            return response()->json([
                'success' => false,
                'message' => 'This auction is not currently live.',
            ], 422);
        }

        // Can't bid on own auction
        if ((int) $auction->user_id === (int) $data['user_id']) {
            return response()->json([
                'success' => false,
                'message' => 'You cannot bid on your own auction.',
            ], 422);
        }

        // Each user can only bid once per auction
        $hasBidden = Bid::where('auction_id', $data['auction_id'])
            ->where('user_id', $data['user_id'])
            ->exists();

        if ($hasBidden) {
            return response()->json([
                'success' => false,
                'message' => 'You have already placed a bid on this auction. Each user can only bid once.',
            ], 422);
        }

        // Bid must be higher than current highest bid (or >= starting_bid if first bid)
        $highestBid = $auction->highestBid;
        $minAmount  = $highestBid ? (float) $highestBid->amount : (float) $auction->starting_bid;

        if ($highestBid && (float) $data['amount'] <= $minAmount) {
            return response()->json([
                'success' => false,
                'message' => 'Your bid must be higher than the current highest bid of ' . number_format($minAmount, 2) . '.',
            ], 422);
        }

        if (! $highestBid && (float) $data['amount'] < $minAmount) {
            return response()->json([
                'success' => false,
                'message' => 'Your bid must be at least the starting bid of ' . number_format($minAmount, 2) . '.',
            ], 422);
        }

        $bid = Bid::create($data);

        return response()->json([
            'success' => true,
            'message' => 'Bid placed successfully.',
            'bid'     => $bid,
        ], 201);
    }

    /**
     * GET /api/get-auction-history
     */
    public function getAuctionHistory(): JsonResponse
    {
        $auctions = Auction::completed()
            ->with(['bids' => fn ($q) => $q->orderByDesc('amount')])
            ->latest('end_date')
            ->get();

        $completedAuctions = $auctions->map(function (Auction $auction) {
            $bids    = $auction->bids;
            $winner  = $bids->first();
            $runners = $bids->slice(1, 3)->values();

            $endedAt = $auction->end_date
                ? Carbon::parse($auction->end_date)->diffForHumans()
                : null;

            $winnerData = null;
            if ($winner) {
                // Time before end is the difference from bid placement to auction end
                $timeBefore = '';
                if ($winner->created_at && $auction->end_date) {
                    $end  = Carbon::parse($auction->end_date)->endOfDay();
                    $diff = $winner->created_at->diff($end);
                    $timeBefore = sprintf(
                        '%02d:%02d:%02d before end',
                        $diff->h + ($diff->days * 24),
                        $diff->i,
                        $diff->s
                    );
                }

                $winnerData = [
                    'name'   => $winner->user_name,
                    'amount' => $this->formatLakh((float) $winner->amount),
                    'time'   => $timeBefore,
                ];
            }

            return [
                'id'        => $auction->id,
                'name'      => $auction->property_name,
                'location'  => $auction->location,
                'beds'      => $auction->beds,
                'size'      => $auction->size,
                'image'     => $auction->property_image,
                'endedAt'   => $endedAt,
                'winner'    => $winnerData,
                'runnersUp' => $runners->map(fn ($b) => [
                    'name'   => $b->user_name,
                    'amount' => $this->formatLakh((float) $b->amount),
                ])->values(),
            ];
        });

        return response()->json([
            'success'            => true,
            'completedAuctions'  => $completedAuctions->values(),
        ]);
    }

    // ─── Admin Endpoints ─────────────────────────────────────────────

    /**
     * GET /api/admin/get-all-auctions
     */
    public function adminGetAllAuctions(): JsonResponse
    {
        $auctions = Auction::withCount('bids')
            ->with(['highestBid', 'bids' => fn ($q) => $q->orderByDesc('amount')])
            ->latest()
            ->get()
            ->map(function ($a) {
                $formatted = $this->formatAuction($a);
                $formatted['seller_name'] = $a->user_name;
                $formatted['seller_email'] = $a->user_email;
                $formatted['winning_bid'] = $a->winning_bid;

                $formatted['referred_by_name'] = null;
                if ($a->referral_code_used) {
                    $refRecord = \Illuminate\Support\Facades\DB::table('user_referral_codes')
                        ->join('users', 'user_referral_codes.user_id', '=', 'users.id')
                        ->where('user_referral_codes.referral_code', $a->referral_code_used)
                        ->select('users.name')
                        ->first();
                    if ($refRecord) {
                        $formatted['referred_by_name'] = $refRecord->name;
                    }
                }

                $formatted['bids'] = $a->bids->map(fn ($b) => [
                    'id'         => $b->id,
                    'user_name'  => $b->user_name,
                    'user_email' => $b->user_email,
                    'amount'     => $b->amount,
                    'created_at' => $b->created_at->toDateTimeString(),
                ]);
                return $formatted;
            });

        return response()->json([
            'success'  => true,
            'auctions' => $auctions->values(),
        ]);
    }

    /**
     * GET /api/admin/get-auction-winners
     */
    public function adminGetWinners(): JsonResponse
    {
        $auctions = Auction::completed()
            ->with('bids')
            ->latest('end_date')
            ->get();

        $winners = $auctions->map(function (Auction $auction) {
            return [
                'id'                => $auction->id,
                'property_name'     => $auction->property_name,
                'property_slug'     => $auction->property_slug,
                'property_image'    => $auction->property_image,
                'location'          => $auction->location,
                'beds'              => $auction->beds,
                'size'              => $auction->size,
                'type'              => $auction->type,
                'flat_no'           => $auction->flat_no,
                'paid_amount'       => $auction->paid_amount,
                'starting_bid'      => $auction->starting_bid,
                'winning_bid'       => $auction->winning_bid,
                'winner_user_id'    => $auction->winner_user_id,
                'winner_user_name'  => $auction->winner_user_name,
                'winner_user_email' => $auction->winner_user_email,
                'start_date'        => $auction->start_date->toDateString(),
                'end_date'          => $auction->end_date->toDateString(),
                'total_bids'        => $auction->bids->count(),
                'bids'              => $auction->bids->map(fn ($b) => [
                    'id'         => $b->id,
                    'user_name'  => $b->user_name,
                    'user_email' => $b->user_email,
                    'amount'     => $b->amount,
                    'created_at' => $b->created_at->toDateTimeString(),
                ])->values(),
            ];
        });

        return response()->json([
            'success' => true,
            'winners' => $winners->values(),
        ]);
    }

    /**
     * POST /api/admin/auctions/{id}/close
     */
    public function closeAuction(Request $request, $id): JsonResponse
    {
        $auction = Auction::with('bids')->find($id);
        
        if (!$auction) {
            return response()->json(['success' => false, 'message' => 'Auction not found.'], 404);
        }

        if ($auction->status === 'completed') {
            return response()->json(['success' => false, 'message' => 'Auction is already completed.'], 400);
        }

        $auction->status = 'completed';
        
        // Find winner
        $highestBid = $auction->bids->sortByDesc('amount')->first();
        if ($highestBid) {
            $auction->winning_bid = $highestBid->amount;
            $auction->winner_user_id = $highestBid->user_id;
            $auction->winner_user_name = $highestBid->user_name;
            $auction->winner_user_email = $highestBid->user_email;

            if (!empty($highestBid->referral_code)) {
                $pct = $this->getReferralPercentage();
                $auction->referral_code_used = $highestBid->referral_code;
                $auction->referral_amount = (float)$highestBid->amount * ($pct / 100);
                $auction->referral_status = 'pending';
            } else {
                $auction->referral_status = 'none';
            }
        } else {
            $auction->referral_status = 'none';
        }

        $auction->save();

        try {
            if ($highestBid) {
                $title = '🔨 Auction Sold!';
                $body = $auction->property_name . ' sold for ৳ ' . number_format($highestBid->amount) . '. See the results!';
                $type = 'auction_sold';
            } else {
                $title = '🏁 Auction Ended';
                $body = $auction->property_name . ' has ended without any bids.';
                $type = 'auction_completed';
            }

            \App\Services\NotificationService::push(
                type: $type,
                title: $title,
                message: $body,
                link: "/dashboard/auction/bid/{$auction->id}",
                requiresAuth: true,
                image: $auction->property_image,
            );

            \App\Services\FcmService::notifyAuction(
                $type,
                $title,
                $body,
                $auction->id
            );
        } catch (\Exception $e) {}

        return response()->json([
            'success' => true,
            'message' => 'Auction closed successfully.',
            'auction' => $this->formatAuction($auction->fresh())
        ]);
    }

    private function getReferralPercentage(): float
    {
        $path = storage_path('app/json/settings.json');
        if (!\Illuminate\Support\Facades\File::exists($path)) {
            return 1.0;
        }
        $content = \Illuminate\Support\Facades\File::get($path);
        $data = json_decode($content, true);
        return (float)($data['referral_percentage'] ?? 1.0);
    }

    public function getSettings(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'settings' => [
                'referral_percentage' => $this->getReferralPercentage()
            ]
        ]);
    }

    public function saveSettings(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'referral_percentage' => 'required|numeric|min:0|max:100',
        ]);

        $path = storage_path('app/json/settings.json');
        $data = [];
        if (\Illuminate\Support\Facades\File::exists($path)) {
            $content = \Illuminate\Support\Facades\File::get($path);
            $data = json_decode($content, true) ?: [];
        }

        $data['referral_percentage'] = (float)$validated['referral_percentage'];
        \Illuminate\Support\Facades\File::put($path, json_encode($data, JSON_PRETTY_PRINT));

        return response()->json([
            'success' => true,
            'message' => 'Settings updated successfully.',
            'settings' => $data
        ]);
    }

    public function processReferral(Request $request, $id): JsonResponse
    {
        $auction = Auction::find($id);
        if (!$auction) {
            return response()->json(['success' => false, 'message' => 'Auction not found.'], 404);
        }

        if ($auction->status !== 'completed') {
            return response()->json(['success' => false, 'message' => 'Auction must be completed to process referrals.'], 400);
        }

        if ($auction->referral_status !== 'pending') {
            return response()->json(['success' => false, 'message' => 'There is no pending referral for this auction.'], 400);
        }

        $validated = $request->validate([
            'action'  => 'required|string|in:send,reject',
            'message' => 'required_if:action,reject|nullable|string|max:1000',
        ]);

        $action = $validated['action'];
        $message = $validated['message'] ?? null;

        // Find the referrer user via user_referral_codes table
        $referrerRecord = \App\Models\UserReferralCode::where('referral_code', $auction->referral_code_used)->first();
        if (!$referrerRecord) {
            return response()->json(['success' => false, 'message' => 'Referral code owner not found.'], 404);
        }

        $referrerUserId = $referrerRecord->user_id;

        if ($action === 'send') {
            $auction->referral_status = 'sent';
            $auction->referral_message = null;

            // Update wallet balance
            $wallet = \App\Models\Wallet::firstOrCreate(
                ['user_id' => $referrerUserId],
                ['balance' => 0.00]
            );
            $wallet->balance = (float)$wallet->balance + (float)$auction->referral_amount;
            $wallet->save();

            // Log wallet transaction
            \App\Models\WalletTransaction::create([
                'user_id'    => $referrerUserId,
                'auction_id' => $auction->id,
                'amount'     => $auction->referral_amount,
                'status'     => 'approved',
                'message'    => null,
            ]);

        } else {
            // Reject referral payout
            $auction->referral_status = 'rejected';
            $auction->referral_message = $message;

            // Log transaction
            \App\Models\WalletTransaction::create([
                'user_id'    => $referrerUserId,
                'auction_id' => $auction->id,
                'amount'     => $auction->referral_amount,
                'status'     => 'rejected',
                'message'    => $message,
            ]);
        }

        $auction->save();

        return response()->json([
            'success' => true,
            'message' => 'Referral processed successfully.',
            'auction' => $this->formatAuction($auction->fresh())
        ]);
    }
}
