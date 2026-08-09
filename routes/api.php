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
use App\Http\Controllers\AgoraController;
use App\Http\Controllers\LiveStreamController;
use App\Http\Controllers\DeleteAccountRequestController;
use App\Http\Controllers\WishlistController;
use App\Http\Controllers\ConstructionProgressController;
use App\Http\Controllers\UserPaymentController;

// ============================================================================
// LEGACY ROUTES — Exactly mirror the old PHP API endpoints
// These are used by the frontend via .env variables
// ============================================================================

// --- User Payment Dynamic Info ---
Route::get('/user-payment-info', [UserPaymentController::class, 'getClientPaymentInfo']);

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


// --- Account Delete Request ---
Route::post('/delete-requests', [DeleteAccountRequestController::class, 'store']);


// ============================================================================
// CLEAN REST ROUTES — For admin panel CRUD operations
// ============================================================================

// --- Users REST Routes ---
Route::get('/login', function () {
    return response()->json(['message' => 'Unauthenticated.'], 401);
})->name('login');

Route::post('/login', [UserController::class, 'authenticateUser']);
Route::get('/users', [UserController::class, 'getAllUsers']);
Route::get('/users/{id}/flats', [UserController::class, 'getUserFlats']);
Route::get('/users/email/{email}', [UserController::class, 'getUserByEmail']);
Route::get('/users/property/{propertyId}', [UserController::class, 'getUsersByProperty']);
Route::get('/users/{id}', [UserController::class, 'getUserById']);

// --- Contacts REST Routes ---
Route::post('/contacts', [ContactController::class, 'handleContact']);

// Public read endpoints (also used by api.js)
Route::get('/blogs', [BlogController::class, 'index']);
Route::get('/blogs/{blog}', [BlogController::class, 'show']);

Route::get('/sliders', [SliderController::class, 'index']);
Route::get('/sliders/{slider}', [SliderController::class, 'show']);

Route::get('/virtual-tours', [VirtualTourController::class, 'index']);
Route::get('/virtual-tours/{virtual_tour}', [VirtualTourController::class, 'show']);

Route::get('/reviews', [ReviewController::class, 'index']);
Route::get('/reviews/{review}', [ReviewController::class, 'show']);

Route::get('/progress', [ProgressController::class, 'index']);
Route::get('/progress/{progress}', [ProgressController::class, 'show']);
Route::get('/faqs', [FaqController::class, 'index']);

Route::get('/projects', [ProjectController::class, 'index']);
Route::get('/projects/get-property-by-id', [ProjectController::class, 'getProjectById']);
Route::get('/projects/{slug}', [ProjectController::class, 'show']);
Route::get('/projects/{projectId}/notices', [\App\Http\Controllers\ProjectNoticeController::class, 'index']);
Route::post('/projects/notices/{id}/view', [\App\Http\Controllers\ProjectNoticeController::class, 'recordView']);

// Agora Public Routes
Route::get('/agora/status', [AgoraController::class, 'getStatus']);
Route::get('/agora/token', [AgoraController::class, 'getToken']);

// ============================================================================
// AUCTION ROUTES — Public endpoints
// ============================================================================
Route::get('/get-all-auctions', [AuctionController::class, 'getAllAuctions']);
Route::get('/get-auction-by-id', [AuctionController::class, 'getAuctionById']);
Route::post('/create-auction', [AuctionController::class, 'createAuction']);
Route::post('/place-bid', [AuctionController::class, 'placeBid']);
Route::get('/get-auction-history', [AuctionController::class, 'getAuctionHistory']);
Route::get('/get-user-auctions', [AuctionController::class, 'getUserAuctions']);
Route::post('/update-auction', [AuctionController::class, 'updateAuction']);
Route::post('/cancel-auction', [AuctionController::class, 'cancelAuction']);

// --- Auctions REST Routes ---
Route::get('/auctions', [AuctionController::class, 'getAllAuctions']);
Route::get('/auctions/history', [AuctionController::class, 'getAuctionHistory']);
Route::get('/auctions/{id}', [AuctionController::class, 'getAuctionById']);
Route::post('/auctions', [AuctionController::class, 'createAuction']);
Route::post('/auctions/{id}/bids', [AuctionController::class, 'placeBid']);
Route::put('/auctions/{id}', [AuctionController::class, 'updateAuction']);
Route::put('/auctions/{id}/cancel', [AuctionController::class, 'cancelAuction']);
Route::get('/users/{id}/auctions', [AuctionController::class, 'getUserAuctions']);

// Admin Auth
Route::post('/admin/login', [AdminAuthController::class, 'login']);

// Brochure Leads (Public Route)
Route::post('/brochure-leads', [App\Http\Controllers\BrochureLeadController::class, 'store']);

// Live Streams (Public)
Route::get('/live-streams', [LiveStreamController::class, 'index']);
Route::get('/live-streams/{id}', [LiveStreamController::class, 'show']);
Route::post('/live-streams/token', [LiveStreamController::class, 'generateToken']);
Route::patch('/live-streams/{id}/viewers', [LiveStreamController::class, 'updateViewers']);

// Admin Protected Routes
use App\Http\Controllers\UploadController;
use App\Http\Controllers\NotificationController;

// Public notifications endpoint (no auth required)
Route::get('/notifications', [NotificationController::class, 'index']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/upload', [UploadController::class, 'upload']);
    Route::post('/admin/logout', [AdminAuthController::class, 'logout']);

    // Notifications
    Route::post('/admin/notifications/send', [NotificationController::class, 'sendMessage']);
    Route::delete('/admin/notifications/{id}', [NotificationController::class, 'destroy']);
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

    Route::get('/brochure-leads', [App\Http\Controllers\BrochureLeadController::class, 'index']);
    Route::post('/brochure-leads/export', [App\Http\Controllers\BrochureLeadController::class, 'export']);

    Route::post('/project-notices', [\App\Http\Controllers\ProjectNoticeController::class, 'store']);
    Route::delete('/project-notices/{id}', [\App\Http\Controllers\ProjectNoticeController::class, 'destroy']);

    // Auction Admin Endpoints
    Route::get('/admin/get-all-auctions', [AuctionController::class, 'adminGetAllAuctions']);
    Route::post('/admin/auctions/{id}/close', [AuctionController::class, 'closeAuction']);
    Route::get('/admin/get-auction-winners', [AuctionController::class, 'adminGetWinners']);
    
    // Auctions Admin REST
    Route::get('/admin/auctions', [AuctionController::class, 'adminGetAllAuctions']);
    Route::get('/admin/auctions/winners', [AuctionController::class, 'adminGetWinners']);

    // Agora Admin Endpoints
    Route::get('/admin/agora/token', [AgoraController::class, 'getAdminToken']);
    Route::post('/admin/agora/start', [AgoraController::class, 'startStream']);
    Route::post('/admin/agora/end', [AgoraController::class, 'endStream']);

    // Contact Admin Endpoints
    Route::get('/admin/get-all-contacts', [ContactController::class, 'getAllContacts']);
    Route::post('/admin/delete-contact', [ContactController::class, 'deleteContact']);

    // Contact Admin REST
    Route::get('/admin/contacts', [ContactController::class, 'getAllContacts']);
    Route::delete('/admin/contacts/{id}', [ContactController::class, 'deleteContact']);

    // Live Streams (Admin)
    Route::post('/live-streams', [LiveStreamController::class, 'store']);
    Route::put('/live-streams/{id}/end', [LiveStreamController::class, 'end']);

    // Account Delete Requests (Admin)
    Route::get('/delete-requests', [DeleteAccountRequestController::class, 'index']);
    Route::delete('/delete-requests/{id}', [DeleteAccountRequestController::class, 'destroy']);

});

// --- Wishlist (Uses Custom Base64 Token Middleware instead of Sanctum) ---
Route::middleware([\App\Http\Middleware\VerifyCustomToken::class])->group(function () {
    Route::get('/users/{userId}/wishlist', [WishlistController::class, 'index']);
    Route::post('/users/{userId}/wishlist', [WishlistController::class, 'store']);
    Route::delete('/users/{userId}/wishlist', [WishlistController::class, 'clear']);
    Route::delete('/users/{userId}/wishlist/{propertyId}', [WishlistController::class, 'destroy']);

    // Construction Progress
    Route::get('/construction-progress', [ConstructionProgressController::class, 'index']);
    Route::get('/construction-progress/{id}', [ConstructionProgressController::class, 'show']);
});

// ============================================================================
// TPHL FORMS ROUTES
// ============================================================================

// Form User Auth
Route::post('/tphl-forms/login', [\App\Http\Controllers\ThplFormAuthController::class, 'login']);

// Protected Form Admin Routes
Route::middleware('auth:form_users')->prefix('tphl-forms')->group(function () {
    Route::post('/logout', [\App\Http\Controllers\ThplFormAuthController::class, 'logout']);
    Route::get('/me', [\App\Http\Controllers\ThplFormAuthController::class, 'me']);
    
    Route::apiResource('forms', \App\Http\Controllers\ThplFormController::class);
    Route::get('forms/{id}/responses', [\App\Http\Controllers\ThplFormController::class, 'responses']);
    Route::post('forms/{id}/responses/export', [\App\Http\Controllers\ThplFormController::class, 'exportResponses']);
});

// Public Form Routes
Route::get('/public-forms/{slug}', [\App\Http\Controllers\ThplFormPublicController::class, 'show']);
Route::post('/public-forms/{slug}/submit', [\App\Http\Controllers\ThplFormPublicController::class, 'submit']);

// ============================================================================
// ERP INTEGRATION ROUTES
// ============================================================================

Route::middleware(\App\Http\Middleware\VerifyErpApiKey::class)->prefix('erp')->group(function () {
    // Brochure Leads
    Route::get('/brochure-leads', [\App\Http\Controllers\ErpIntegrationController::class, 'getBrochureLeads']);
    Route::post('/brochure-leads/export', [\App\Http\Controllers\ErpIntegrationController::class, 'exportBrochureLeads']);
    
    // TPHL Forms
    Route::get('/forms', [\App\Http\Controllers\ErpIntegrationController::class, 'getForms']);
    Route::get('/forms/{id}/responses', [\App\Http\Controllers\ErpIntegrationController::class, 'getFormResponses']);
    Route::post('/forms/{id}/responses/export', [\App\Http\Controllers\ErpIntegrationController::class, 'exportFormResponses']);
});
