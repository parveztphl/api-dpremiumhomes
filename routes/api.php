<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\AdminAuthController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\SliderController;
use App\Http\Controllers\VirtualTourController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\ProgressController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\AuctionController;
use App\Http\Controllers\FaqController;
use App\Http\Controllers\AboutSettingController;
use App\Http\Controllers\ConstructionProgressController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\UserPaymentController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\ProjectNoticeController;
use App\Http\Controllers\WishlistController;
use App\Http\Controllers\InvestmentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\SocialAuthController;
use App\Http\Controllers\ConsultationBookingController;
use App\Http\Controllers\PromotionBannerController;

// ============================================================================
// LEGACY ROUTES — Exactly mirror the old PHP API endpoints
// These are used by the frontend via .env variables
// ============================================================================

// --- Projects: /projects.php?action=... ---
Route::match(['get', 'post'], '/projects.php', [ProjectController::class, 'handleAction']);

// --- Users: /get-user.php?action=... ---
Route::match(['get', 'post'], '/get-user.php', [UserController::class, 'handleAction']);

// --- Blogs: /blogs.php?action=... ---
Route::get('/blogs.php', [BlogController::class, 'handleAction']);

// --- Slides: /slides.php?action=... ---
Route::get('/slides.php', [SliderController::class, 'handleAction']);

// --- Virtual Tours: /virtual-tour.php?action=... ---
Route::get('/virtual-tour.php', [VirtualTourController::class, 'handleAction']);

// --- Reviews: /reviews.php?action=... ---
Route::get('/reviews.php', [ReviewController::class, 'handleAction']);

// --- Contact Form: /contact.php ---
Route::post('/contact.php', [ContactController::class, 'handleContact']);

// --- Wishlist & Account Delete (Protected) ---
Route::middleware('auth.bearer')->group(function () {
    Route::match(['get', 'post'], '/get-favourites.php', function (Request $request) {
        // Placeholder — will be implemented when wishlist logic is needed
        return response()->json(["success" => true, "favourites" => []], 200);
    });

    Route::post('/account-delete-request.php', function (Request $request) {
        // Placeholder — will be implemented when account delete logic is needed
        return response()->json(["success" => true, "message" => "Delete request submitted."], 200);
    });
});


// ============================================================================
// CLEAN REST ROUTES — For admin panel CRUD operations
// ============================================================================

// --- Users REST Routes ---
Route::post('/login', [UserController::class, 'authenticateUser']);

Route::middleware('auth.bearer')->group(function () {
    Route::post('/logout', [UserController::class, 'logout']);
    Route::get('/users', [UserController::class, 'getAllUsers']);
    Route::get('/users/{id}/flats', [UserController::class, 'getUserFlats']);
    Route::get('/users/email/{email}', [UserController::class, 'getUserByEmail']);
    Route::get('/users/property/{propertyId}', [UserController::class, 'getUsersByProperty']);
    Route::get('/users/{id}', [UserController::class, 'getUserById']);
    // Route::get('/users/{id}/wishlist', function ($id) {
    //     return response()->json(["success" => true, "wishlist" => []], 200);
    // });

    // --- Leads (Protected Read) ---
    Route::get('/leads', [LeadController::class, 'index']);
});

// --- Leads & Contacts (Public Submit) ---
Route::post('/leads', [LeadController::class, 'store']);
Route::post('/contacts', [ContactController::class, 'handleContact']);

// Public read endpoints (also used by api.js)
Route::get('/blogs', [BlogController::class, 'index']);
Route::get('/blogs/{blog}', [BlogController::class, 'show']);

Route::get('/sliders', [SliderController::class, 'index']);
Route::get('/sliders/{slider}', [SliderController::class, 'show']);

Route::get('/promotion-banners', [PromotionBannerController::class, 'index']);
Route::get('/promotion-banners/{id}', [PromotionBannerController::class, 'show']);

Route::get('/virtual-tours', [VirtualTourController::class, 'index']);
Route::get('/virtual-tours/{virtual_tour}', [VirtualTourController::class, 'show']);

Route::get('/reviews', [ReviewController::class, 'index']);
Route::get('/reviews/{review}', [ReviewController::class, 'show']);

Route::get('/progress', [ProgressController::class, 'index']);
Route::get('/progress/{progress}', [ProgressController::class, 'show']);

Route::get('/construction-progress', [ConstructionProgressController::class, 'index']);
Route::get('/construction-progress/{id}', [ConstructionProgressController::class, 'show']);

Route::get('/notifications', [NotificationController::class, 'index']);

Route::get('/faqs', [FaqController::class, 'index']);
Route::get('/about-settings', [AboutSettingController::class, 'index']);

Route::get('/projects', [ProjectController::class, 'index']);
Route::get('/projects/get-property-by-id', [ProjectController::class, 'getProjectById']);
Route::get('/projects/{slug}', [ProjectController::class, 'show']);

// ============================================================================
// AUCTION ROUTES — Public read endpoints & protected write/user endpoints
// ============================================================================
Route::get('/get-all-auctions', [AuctionController::class, 'getAllAuctions']);
Route::get('/get-auction-by-id', [AuctionController::class, 'getAuctionById']);
Route::get('/auctions', [AuctionController::class, 'getAllAuctions']);

Route::middleware('auth.bearer')->group(function () {
    Route::post('/create-auction', [AuctionController::class, 'createAuction']);
    Route::post('/place-bid', [AuctionController::class, 'placeBid']);
    Route::get('/get-auction-history', [AuctionController::class, 'getAuctionHistory']);
    Route::get('/get-user-auctions', [AuctionController::class, 'getUserAuctions']);
    Route::post('/update-auction', [AuctionController::class, 'updateAuction']);
    Route::post('/cancel-auction', [AuctionController::class, 'cancelAuction']);

    // --- Auctions REST Routes (Protected) ---
    Route::get('/auctions/history', [AuctionController::class, 'getAuctionHistory']);
    Route::post('/auctions', [AuctionController::class, 'createAuction']);
    Route::post('/auctions/{id}/bids', [AuctionController::class, 'placeBid']);
    Route::put('/auctions/{id}', [AuctionController::class, 'updateAuction']);
    Route::put('/auctions/{id}/cancel', [AuctionController::class, 'cancelAuction']);
    Route::get('/users/{id}/auctions', [AuctionController::class, 'getUserAuctions']);
});

Route::get('/auctions/{id}', [AuctionController::class, 'getAuctionById']);

// Admin Auth
Route::post('/admin/login', [AdminAuthController::class, 'login']);

// Brochure Leads (Public Route)
Route::post('/brochure-leads', [App\Http\Controllers\BrochureLeadController::class, 'store']);

// Admin Protected Routes
use App\Http\Controllers\UploadController;

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/upload', [UploadController::class, 'upload']);
    Route::post('/admin/logout', [AdminAuthController::class, 'logout']);
    Route::get('/admin/user', function (Request $request) {
        return $request->user();
    });
    
    // CRUD Endpoints for Admin Panel
    Route::post('/blogs', [BlogController::class, 'store']);
    Route::put('/blogs/{blog}', [BlogController::class, 'update']);
    Route::delete('/blogs/{blog}', [BlogController::class, 'destroy']);

    Route::post('/sliders', [SliderController::class, 'store']);
    Route::put('/sliders/{slider}', [SliderController::class, 'update']);
    Route::delete('/sliders/{slider}', [SliderController::class, 'destroy']);

    Route::get('/admin/promotion-banners', [PromotionBannerController::class, 'adminIndex']);
    Route::post('/promotion-banners', [PromotionBannerController::class, 'store']);
    Route::match(['put', 'post'], '/promotion-banners/{id}', [PromotionBannerController::class, 'update']);
    Route::patch('/promotion-banners/{id}/toggle-status', [PromotionBannerController::class, 'toggleStatus']);
    Route::delete('/promotion-banners/{id}', [PromotionBannerController::class, 'destroy']);

    Route::post('/virtual-tours', [VirtualTourController::class, 'store']);
    Route::put('/virtual-tours/{virtual_tour}', [VirtualTourController::class, 'update']);
    Route::delete('/virtual-tours/{virtual_tour}', [VirtualTourController::class, 'destroy']);

    Route::post('/reviews', [ReviewController::class, 'store']);
    Route::put('/reviews/{review}', [ReviewController::class, 'update']);
    Route::delete('/reviews/{review}', [ReviewController::class, 'destroy']);

    Route::post('/progress', [ProgressController::class, 'store']);
    Route::put('/progress/{progress}', [ProgressController::class, 'update']);
    Route::delete('/progress/{progress}', [ProgressController::class, 'destroy']);

    Route::post('/faqs', [App\Http\Controllers\FaqController::class, 'store']);
    Route::put('/faqs/{id}', [App\Http\Controllers\FaqController::class, 'update']);
    Route::delete('/faqs/{id}', [App\Http\Controllers\FaqController::class, 'destroy']);

    Route::post('/admin/about-settings', [AboutSettingController::class, 'update']);

    Route::get('/brochure-leads', [App\Http\Controllers\BrochureLeadController::class, 'index']);
    Route::post('/brochure-leads/export', [App\Http\Controllers\BrochureLeadController::class, 'export']);
    Route::post('/brochure-leads/mark-exported', [App\Http\Controllers\BrochureLeadController::class, 'markExported']);

    // Auction Admin Endpoints
    Route::get('/admin/get-all-auctions', [AuctionController::class, 'adminGetAllAuctions']);
    Route::get('/admin/get-auction-winners', [AuctionController::class, 'adminGetWinners']);
    
    // Auctions Admin REST
    Route::get('/admin/auctions', [AuctionController::class, 'adminGetAllAuctions']);
    Route::get('/admin/auctions/winners', [AuctionController::class, 'adminGetWinners']);

    // Contact Admin Endpoints
    Route::get('/admin/get-all-contacts', [ContactController::class, 'getAllContacts']);
    Route::post('/admin/delete-contact', [ContactController::class, 'deleteContact']);

    // Contact Admin REST
    Route::get('/admin/contacts', [ContactController::class, 'getAllContacts']);
    Route::delete('/admin/contacts/{id}', [ContactController::class, 'deleteContact']);
});

// ============================================================================
// TPHL FORMS ROUTES
// ============================================================================
Route::get('/public-forms/{slug}', [App\Http\Controllers\ThplFormPublicController::class, 'show']);
Route::post('/public-forms/{slug}/submit', [App\Http\Controllers\ThplFormPublicController::class, 'submit']);
Route::post('/tphl-forms/register', [App\Http\Controllers\ThplFormAuthController::class, 'register']);
Route::post('/tphl-forms/login', [App\Http\Controllers\ThplFormAuthController::class, 'login']);

Route::middleware('auth:form_users')->group(function () {
    Route::post('/tphl-forms/logout', [App\Http\Controllers\ThplFormAuthController::class, 'logout']);
    Route::get('/tphl-forms/me', [App\Http\Controllers\ThplFormAuthController::class, 'me']);
    
    Route::apiResource('tphl-forms/forms', App\Http\Controllers\ThplFormController::class);
    Route::get('/tphl-forms/forms/{id}/responses', [App\Http\Controllers\ThplFormController::class, 'responses']);
    Route::post('/tphl-forms/forms/{id}/responses/export', [App\Http\Controllers\ThplFormController::class, 'exportResponses']);
    Route::get('/tphl-forms/responses/{responseId}/file', [App\Http\Controllers\ThplFormController::class, 'downloadFile']);
});

// ============================================================================
// PUBLIC ROUTES — Registration, OTP, Public Forms & Read-Only Content
// ============================================================================
Route::post('/investments', [InvestmentController::class, 'store']);

Route::post('/register', [AuthController::class, 'register']);
Route::post('/verify-otp', [AuthController::class, 'verifyOtp']);
Route::post('/resend-otp', [AuthController::class, 'resendOtp']);
Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
Route::post('/forgot-password/verify-otp', [AuthController::class, 'verifyForgotPasswordOtp']);
Route::post('/reset-password', [AuthController::class, 'resetPassword']);
Route::post('/auth/social-login', [SocialAuthController::class, 'login'])->middleware('throttle:20,1');

// Construction Progress API
Route::get('/constructions/projects-progress',[ConstructionProgressController::class,'getAllProjectsProgress']);
Route::get('/constructions/projects-progress/{slug}',[ConstructionProgressController::class,'getSingleProjectProgress']);

Route::get('/single-project', [ProjectController::class, 'getSingleProjectProxy']);

Route::get('/cameras', function (Request $request) {
    return Http::get('https://thepremiumhomesltd.com/TPHL-ERP/api-all-cameras.php', $request->query())->json();
});

Route::get('/client-reviews', [ReviewController::class, 'getClientReviews']);
Route::get('/vr-experiences', [VirtualTourController::class, 'getVrExperiences']);

Route::get('/all-projects', [ProjectController::class, 'getAllProjectsProxy']);

Route::post('/consultancy-bookings', [ConsultationBookingController::class, 'createConsultancyBooking']);

// ============================================================================
// PROTECTED ROUTES — Bearer Token Required
// ============================================================================
Route::middleware('auth.bearer')->group(function () {
    // --- User Payment Dynamic Info ---
    Route::get('/user-payment-info', [UserPaymentController::class, 'getClientPaymentInfo']);
    Route::get('/project-expenses', [UserPaymentController::class, 'getProjectExpenses']);

    // --- Project Notices ---
    Route::post("/project-notices", [ProjectNoticeController::class, 'store']);
    Route::get("/projects/{projectId}/notices", [ProjectNoticeController::class, 'index']);
    Route::patch("/project-notices/{id}/pin", [ProjectNoticeController::class, 'togglePin']);
    Route::delete("/project-notices/{id}", [ProjectNoticeController::class, 'destroy']);
    Route::post("/project-notices/{id}/reaction", [ProjectNoticeController::class, 'react']);
    Route::post("/project-notices/{id}/view", [ProjectNoticeController::class, 'recordView']);

    // --- Wishlist ---
    Route::get("/users/{userId}/wishlist", [WishlistController::class, 'index']);
    Route::post("/users/{userId}/wishlist", [WishlistController::class, 'store']);
    Route::delete("/users/{userId}/wishlist/{propertyId}", [WishlistController::class, 'destroy']);

    // --- Referrals & User Management ---
    Route::post('/change-password', [AuthController::class, 'changePassword']);
    Route::post('/profile/photo', [AuthController::class, 'updateProfilePhoto']);
    Route::get("/users/{userId}/referral-details", [UserController::class, 'getReferralDetails']);
    Route::delete('/users/{id}', [AuthController::class, 'delete']);
    Route::get('/guest-users', [UserController::class, 'getGuestUsers']);

    // --- Investments (Read) ---
    Route::get('/investments', [InvestmentController::class, 'index']);
    Route::get('/investments/{id}', [InvestmentController::class, 'show']);

    // --- ERP User Progress, Payments & Profile Update ---
    Route::get('/user-project-progress', function (Request $request) {
        return Http::get('https://thepremiumhomesltd.com/TPHL-ERP/api-user-project-progress.php', $request->query())->json();
    });

    Route::get('/user-payments', function (Request $request) {
        return Http::get('https://thepremiumhomesltd.com/TPHL-ERP/api-user-payments.php', $request->query())->json();
    });

    Route::post('/update-user-data', function (Request $request) {
        if ($request->hasFile('image')) {
            $file = $request->file('image');
            return Http::attach('image', file_get_contents($file->getRealPath()), $file->getClientOriginalName())
                ->post('https://thepremiumhomesltd.com/TPHL-ERP/api-update-user-data.php', $request->except('image'))
                ->json();
        }

        return Http::post('https://thepremiumhomesltd.com/TPHL-ERP/api-update-user-data.php', $request->all())->json();
    });

    // --- Brochure Leads & Consultancy Bookings (Read) ---
    Route::get('/get-brochure-leads', [App\Http\Controllers\BrochureLeadController::class, 'index']);
    Route::get('/consultancy-bookings', [ConsultationBookingController::class, 'getConsultancyBooking']);

    // --- Polls ---
    $erpUrl = env('ERP_SYSTEM_URL', 'https://thepremiumhomesltd.com/TPHL-ERP');
    Route::prefix('polls')->group(function () use ($erpUrl) {
        Route::post('/', function (Request $request) use ($erpUrl) {
            $http = Http::asMultipart();
            if ($request->hasFile('image')) {
                $file = $request->file('image');
                $http->attach('image', file_get_contents($file->getRealPath()), $file->getClientOriginalName());
            }
            $data = $request->input('data');
            if (is_array($data)) $data = json_encode($data);
            $res = $http->post("{$erpUrl}/api/polls", ['data' => $data]);
            return response($res->body(), $res->status())->header('Content-Type', 'application/json');
        });

        Route::get('/', function (Request $request) use ($erpUrl) {
            $res = Http::get("{$erpUrl}/api/polls", $request->query());
            return response($res->body(), $res->status())->header('Content-Type', 'application/json');
        });

        Route::get('/{id}', function (Request $request, $id) use ($erpUrl) {
            $res = Http::get("{$erpUrl}/api/polls/{$id}", $request->query());
            return response($res->body(), $res->status())->header('Content-Type', 'application/json');
        });

        Route::get('/project/{projectId}', function (Request $request, $projectId) use ($erpUrl) {
            $res = Http::get("{$erpUrl}/api/polls/project/{$projectId}", $request->query());
            return response($res->body(), $res->status())->header('Content-Type', 'application/json');
        });

        Route::post('/vote', function (Request $request) use ($erpUrl) {
            $res = Http::post("{$erpUrl}/api/polls/vote", $request->all());
            return response($res->body(), $res->status())->header('Content-Type', 'application/json');
        });

        Route::post('/update/{id}', function (Request $request, $id) use ($erpUrl) {
            $res = Http::post("{$erpUrl}/api/polls/update/{$id}", $request->all());
            return response($res->body(), $res->status())->header('Content-Type', 'application/json');
        });

        Route::post('/delete/{id}', function ($id) use ($erpUrl) {
            $res = Http::post("{$erpUrl}/api/polls/delete/{$id}");
            return response($res->body(), $res->status())->header('Content-Type', 'application/json');
        });
    });
});