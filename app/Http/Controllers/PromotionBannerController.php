<?php

namespace App\Http\Controllers;

use App\Models\PromotionBanner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class PromotionBannerController extends Controller
{
    private function getBaseUrl(): string
    {
        $baseUrl = rtrim(config('app.url'), '/');
        if (str_contains(request()->getHost(), 'dpremiumhomes.com') || request()->secure()) {
            $baseUrl = str_replace('http://', 'https://', $baseUrl);
        }
        return $baseUrl;
    }

    private function resolveMediaUrl(?string $value): ?string
    {
        if (empty($value)) {
            return $value;
        }

        $baseUrl = $this->getBaseUrl();

        if (str_contains($value, 'http://127.0.0.1:8000')) {
            $value = str_replace('http://127.0.0.1:8000', $baseUrl, $value);
        }

        if (!str_starts_with($value, 'http://') && !str_starts_with($value, 'https://')) {
            return $baseUrl . '/' . ltrim($value, '/');
        }

        return $value;
    }

    private function formatBanner(PromotionBanner $banner): PromotionBanner
    {
        $banner->image = $this->resolveMediaUrl($banner->image);
        $banner->mobile_image = $this->resolveMediaUrl($banner->mobile_image);
        return $banner;
    }

    /**
     * Parse target_routes / exclude_routes whether sent as array, JSON string, or CSV string.
     */
    private function parseRoutesInput($input): ?array
    {
        if ($input === null || $input === '') {
            return null;
        }

        if (is_string($input)) {
            $decoded = json_decode($input, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $input = $decoded;
            } else {
                $input = array_map('trim', explode(',', $input));
            }
        }

        if (!is_array($input)) {
            return null;
        }

        $cleaned = [];
        foreach ($input as $route) {
            if (is_string($route) && trim($route) !== '') {
                $cleaned[] = trim($route);
            }
        }

        return array_values(array_unique($cleaned));
    }

    /**
     * Handle optional file upload or string URL for image / mobile_image.
     */
    private function handleMediaField(Request $request, string $field, ?string $existingPath = null): ?string
    {
        if ($request->hasFile($field)) {
            $this->deleteLocalUpload($existingPath);

            $file = $request->file($field);
            $dir = public_path('uploads/promotion-banners');
            if (!File::exists($dir)) {
                File::makeDirectory($dir, 0755, true);
            }

            $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move($dir, $filename);

            return '/uploads/promotion-banners/' . $filename;
        }

        if ($request->has($field)) {
            $val = $request->input($field);
            return ($val === null || $val === '') ? null : (string) $val;
        }

        return $existingPath;
    }

    private function deleteLocalUpload(?string $path): void
    {
        if (empty($path)) {
            return;
        }

        // Only delete files we own inside public/uploads/promotion-banners
        $relative = $path;
        if (str_contains($path, '/uploads/promotion-banners/')) {
            $relative = substr($path, strpos($path, '/uploads/promotion-banners/'));
        }

        if (str_starts_with($relative, '/uploads/promotion-banners/')) {
            $fullPath = public_path(ltrim($relative, '/'));
            if (file_exists($fullPath)) {
                @unlink($fullPath);
            }
        }
    }

    /**
     * Public: GET /api/promotion-banners
     * Query params:
     *   - route (or path): e.g. /projects, /property/green-valley, /
     *   - display_type: banner | popup | floating
     *   - position: top | bottom | hero_below | center
     */
    public function index(Request $request)
    {
        $query = PromotionBanner::currentlyActive()
            ->orderBy('priority', 'desc')
            ->orderBy('id', 'desc');

        if ($request->filled('display_type')) {
            $query->where('display_type', $request->query('display_type'));
        }

        if ($request->filled('position')) {
            $query->where('position', $request->query('position'));
        }

        $banners = $query->get();

        $route = $request->query('route', $request->query('path'));
        if ($route !== null && $route !== '') {
            $banners = $banners->filter(fn (PromotionBanner $b) => $b->matchesRoute($route))->values();
        }

        $banners->transform(fn (PromotionBanner $b) => $this->formatBanner($b));

        return response()->json([
            'success' => true,
            'count'   => $banners->count(),
            'banners' => $banners,
        ]);
    }

    /**
     * Public: GET /api/promotion-banners/{id}
     */
    public function show($id)
    {
        $banner = PromotionBanner::find($id);
        if (!$banner) {
            return response()->json(['success' => false, 'message' => 'Promotion banner not found'], 404);
        }

        return response()->json([
            'success' => true,
            'banner'  => $this->formatBanner($banner),
        ]);
    }

    /**
     * Admin: GET /api/admin/promotion-banners
     * Lists all banners (active & inactive) with optional filters.
     */
    public function adminIndex(Request $request)
    {
        $query = PromotionBanner::orderBy('priority', 'desc')->orderBy('id', 'desc');

        if ($request->filled('status')) {
            $status = strtolower($request->query('status'));
            if ($status === 'active' || $status === '1' || $status === 'true') {
                $query->where('is_active', true);
            } elseif ($status === 'inactive' || $status === '0' || $status === 'false') {
                $query->where('is_active', false);
            }
        }

        if ($request->filled('display_type')) {
            $query->where('display_type', $request->query('display_type'));
        }

        if ($request->filled('position')) {
            $query->where('position', $request->query('position'));
        }

        if ($request->filled('search')) {
            $term = $request->query('search');
            $query->where(function ($q) use ($term) {
                $q->where('title', 'like', "%{$term}%")
                  ->orWhere('subtitle', 'like', "%{$term}%")
                  ->orWhere('badge', 'like', "%{$term}%");
            });
        }

        $banners = $query->get()->transform(fn (PromotionBanner $b) => $this->formatBanner($b));

        return response()->json([
            'success' => true,
            'count'   => $banners->count(),
            'banners' => $banners,
        ]);
    }

    /**
     * Admin: POST /api/promotion-banners
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title'            => 'required|string|max:255',
            'subtitle'         => 'nullable|string|max:255',
            'badge'            => 'nullable|string|max:100',
            'description'      => 'nullable|string',
            'image'            => $request->hasFile('image') ? 'file|mimes:jpeg,png,jpg,gif,svg,webp|max:10240' : 'nullable|string',
            'mobile_image'     => $request->hasFile('mobile_image') ? 'file|mimes:jpeg,png,jpg,gif,svg,webp|max:10240' : 'nullable|string',
            'cta_text'         => 'nullable|string|max:120',
            'cta_link'         => 'nullable|string|max:500',
            'open_in_new_tab'  => 'nullable|boolean',
            'display_type'     => 'nullable|string|in:banner,popup,floating',
            'position'         => 'nullable|string|in:top,bottom,hero_below,center',
            'is_active'        => 'nullable|boolean',
            'priority'         => 'nullable|integer',
            'start_at'         => 'nullable|date',
            'end_at'           => 'nullable|date|after_or_equal:start_at',
            'delay_seconds'    => 'nullable|integer|min:0|max:300',
            'is_dismissible'   => 'nullable|boolean',
            'background_color' => 'nullable|string|max:50',
            'text_color'       => 'nullable|string|max:50',
        ]);

        $targetRoutes = $this->parseRoutesInput($request->input('target_routes'));
        $excludeRoutes = $this->parseRoutesInput($request->input('exclude_routes'));

        $banner = PromotionBanner::create([
            'title'            => $validated['title'],
            'subtitle'         => $validated['subtitle'] ?? null,
            'badge'            => $validated['badge'] ?? null,
            'description'      => $validated['description'] ?? null,
            'image'            => $this->handleMediaField($request, 'image'),
            'mobile_image'     => $this->handleMediaField($request, 'mobile_image'),
            'cta_text'         => $validated['cta_text'] ?? null,
            'cta_link'         => $validated['cta_link'] ?? null,
            'open_in_new_tab'  => $request->boolean('open_in_new_tab', false),
            'display_type'     => $validated['display_type'] ?? 'banner',
            'position'         => $validated['position'] ?? 'top',
            'target_routes'    => $targetRoutes ?? ['*'],
            'exclude_routes'   => $excludeRoutes ?? [],
            'is_active'        => $request->has('is_active') ? $request->boolean('is_active') : true,
            'priority'         => $validated['priority'] ?? 0,
            'start_at'         => $validated['start_at'] ?? null,
            'end_at'           => $validated['end_at'] ?? null,
            'delay_seconds'    => $validated['delay_seconds'] ?? 0,
            'is_dismissible'   => $request->has('is_dismissible') ? $request->boolean('is_dismissible') : true,
            'background_color' => $validated['background_color'] ?? null,
            'text_color'       => $validated['text_color'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Promotion banner created successfully.',
            'banner'  => $this->formatBanner($banner),
        ], 201);
    }

    /**
     * Admin: PUT/POST /api/promotion-banners/{id}
     */
    public function update(Request $request, $id)
    {
        $banner = PromotionBanner::find($id);
        if (!$banner) {
            return response()->json(['success' => false, 'message' => 'Promotion banner not found'], 404);
        }

        $validated = $request->validate([
            'title'            => 'sometimes|required|string|max:255',
            'subtitle'         => 'nullable|string|max:255',
            'badge'            => 'nullable|string|max:100',
            'description'      => 'nullable|string',
            'image'            => $request->hasFile('image') ? 'file|mimes:jpeg,png,jpg,gif,svg,webp|max:10240' : 'nullable|string',
            'mobile_image'     => $request->hasFile('mobile_image') ? 'file|mimes:jpeg,png,jpg,gif,svg,webp|max:10240' : 'nullable|string',
            'cta_text'         => 'nullable|string|max:120',
            'cta_link'         => 'nullable|string|max:500',
            'open_in_new_tab'  => 'nullable|boolean',
            'display_type'     => 'nullable|string|in:banner,popup,floating',
            'position'         => 'nullable|string|in:top,bottom,hero_below,center',
            'is_active'        => 'nullable|boolean',
            'priority'         => 'nullable|integer',
            'start_at'         => 'nullable|date',
            'end_at'           => 'nullable|date',
            'delay_seconds'    => 'nullable|integer|min:0|max:300',
            'is_dismissible'   => 'nullable|boolean',
            'background_color' => 'nullable|string|max:50',
            'text_color'       => 'nullable|string|max:50',
        ]);

        $updateData = collect($validated)->except(['image', 'mobile_image'])->toArray();

        if ($request->hasFile('image') || $request->has('image')) {
            $updateData['image'] = $this->handleMediaField($request, 'image', $banner->getRawOriginal('image'));
        }

        if ($request->hasFile('mobile_image') || $request->has('mobile_image')) {
            $updateData['mobile_image'] = $this->handleMediaField($request, 'mobile_image', $banner->getRawOriginal('mobile_image'));
        }

        if ($request->has('target_routes')) {
            $updateData['target_routes'] = $this->parseRoutesInput($request->input('target_routes')) ?? ['*'];
        }

        if ($request->has('exclude_routes')) {
            $updateData['exclude_routes'] = $this->parseRoutesInput($request->input('exclude_routes')) ?? [];
        }

        if ($request->has('is_active')) {
            $updateData['is_active'] = $request->boolean('is_active');
        }

        if ($request->has('open_in_new_tab')) {
            $updateData['open_in_new_tab'] = $request->boolean('open_in_new_tab');
        }

        if ($request->has('is_dismissible')) {
            $updateData['is_dismissible'] = $request->boolean('is_dismissible');
        }

        $banner->update($updateData);

        return response()->json([
            'success' => true,
            'message' => 'Promotion banner updated successfully.',
            'banner'  => $this->formatBanner($banner->fresh()),
        ]);
    }

    /**
     * Admin: PATCH /api/promotion-banners/{id}/toggle-status
     */
    public function toggleStatus($id)
    {
        $banner = PromotionBanner::find($id);
        if (!$banner) {
            return response()->json(['success' => false, 'message' => 'Promotion banner not found'], 404);
        }

        $banner->is_active = !$banner->is_active;
        $banner->save();

        return response()->json([
            'success'   => true,
            'message'   => $banner->is_active ? 'Promotion banner activated.' : 'Promotion banner deactivated.',
            'is_active' => $banner->is_active,
            'banner'    => $this->formatBanner($banner),
        ]);
    }

    /**
     * Admin: DELETE /api/promotion-banners/{id}
     */
    public function destroy($id)
    {
        $banner = PromotionBanner::find($id);
        if (!$banner) {
            return response()->json(['success' => false, 'message' => 'Promotion banner not found'], 404);
        }

        $this->deleteLocalUpload($banner->getRawOriginal('image'));
        $this->deleteLocalUpload($banner->getRawOriginal('mobile_image'));

        $banner->delete();

        return response()->json([
            'success' => true,
            'message' => 'Promotion banner deleted successfully.',
        ]);
    }
}
