<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class WishlistController extends Controller
{
    public function index($userId)
    {
            // if (auth()->id() != $userId) {
            //     return response()->json(['success' => false, 'message' => 'Unauthorized access'], 403);
            // }

        $wishlists = \App\Models\Wishlist::where('user_id', $userId)->pluck('property_id')->toArray();
        $favouriteIds = array_values(array_unique($wishlists));

        $wishlistItems = [];
        if (!empty($favouriteIds)) {
            $baseUrl = rtrim(env('ERP_API_URL', 'https://tphl-api.thepremiumhomesltd.com'), '/');
            try {
                $response = \Illuminate\Support\Facades\Http::timeout(10)->get("{$baseUrl}/api/v1/projects");
                if ($response->successful()) {
                    $data = $response->json();
                    $projects = $data['projects'] ?? (is_array($data) ? $data : []);
                    
                    if (is_array($projects)) {
                        foreach ($projects as $project) {
                            if (isset($project['id']) && in_array($project['id'], $favouriteIds)) {
                                $wishlistItems[] = [
                                    'id' => $project['id'],
                                    'name' => $project['name'] ?? '',
                                    'slug' => $project['slug'] ?? '',
                                    'image' => $project['image'] ?? '',
                                    'location' => $project['location'] ?? null,
                                    'types' => $project['types'] ?? '',
                                    'description' => $project['description'] ?? ''
                                ];
                            }
                        }
                    }
                }
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::error('Wishlist ERP Fetch Error: ' . $e->getMessage());
            }
        }

        return response()->json([
            'success' => true,
            'favouriteIds' => $favouriteIds,
            'wishlistItems' => $wishlistItems
        ]);
    }

    public function store(Request $request, $userId)
    {
        // if (auth()->id() != $userId) {
        //     return response()->json(['success' => false, 'message' => 'Unauthorized access'], 403);
        // }

        $validated = $request->validate([
            'propertyId' => 'required'
        ]);

        \App\Models\Wishlist::firstOrCreate([
            'user_id' => $userId,
            'property_id' => $validated['propertyId']
        ]);

        // Return updated list
        $wishlists = \App\Models\Wishlist::where('user_id', $userId)->pluck('property_id')->toArray();

        return response()->json([
            'success' => true,
            'message' => 'Added to wishlist',
            'favouriteIds' => array_values(array_unique($wishlists))
        ]);
    }

    public function destroy($userId, $propertyId)
    {
            // if (auth()->id() != $userId) {
            //     return response()->json(['success' => false, 'message' => 'Unauthorized access'], 403);
            // }

        \App\Models\Wishlist::where('user_id', $userId)
            ->where('property_id', $propertyId)
            ->delete();

        $wishlists = \App\Models\Wishlist::where('user_id', $userId)->pluck('property_id')->toArray();

        return response()->json([
            'success' => true,
            'message' => 'Removed from wishlist',
            'favouriteIds' => array_values(array_unique($wishlists))
        ]);
    }

    public function clear($userId)
    {
        // if (auth()->id() != $userId) {
        //     return response()->json(['success' => false, 'message' => 'Unauthorized access'], 403);
        // }

        \App\Models\Wishlist::where('user_id', $userId)->delete();

        return response()->json([
            'success' => true,
            'message' => 'Wishlist cleared',
            'favouriteIds' => []
        ]);
    }
}
