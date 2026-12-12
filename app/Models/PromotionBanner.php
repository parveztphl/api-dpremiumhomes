<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class PromotionBanner extends Model
{
    use HasFactory;

    protected $table = 'promotion_banners';

    protected $fillable = [
        'title',
        'subtitle',
        'badge',
        'description',
        'image',
        'mobile_image',
        'cta_text',
        'cta_link',
        'open_in_new_tab',
        'display_type',
        'position',
        'target_routes',
        'exclude_routes',
        'is_active',
        'priority',
        'start_at',
        'end_at',
        'delay_seconds',
        'is_dismissible',
        'background_color',
        'text_color',
    ];

    protected $casts = [
        'target_routes'   => 'array',
        'exclude_routes'  => 'array',
        'is_active'       => 'boolean',
        'open_in_new_tab' => 'boolean',
        'is_dismissible'  => 'boolean',
        'priority'        => 'integer',
        'delay_seconds'   => 'integer',
        'start_at'        => 'datetime',
        'end_at'          => 'datetime',
    ];

    /**
     * Scope: active and currently within schedule window (if start_at / end_at set).
     */
    public function scopeCurrentlyActive($query)
    {
        $now = now();

        return $query
            ->where('is_active', true)
            ->where(function ($q) use ($now) {
                $q->whereNull('start_at')->orWhere('start_at', '<=', $now);
            })
            ->where(function ($q) use ($now) {
                $q->whereNull('end_at')->orWhere('end_at', '>=', $now);
            });
    }

    /**
     * Normalize a frontend route path for consistent matching.
     */
    public static function normalizeRoute(?string $route): string
    {
        if ($route === null) {
            return '/';
        }

        $route = trim($route);
        if ($route === '' || $route === '*') {
            return $route === '*' ? '*' : '/';
        }

        // Strip query string / hash if provided
        $path = parse_url($route, PHP_URL_PATH);
        $route = $path !== null ? $path : $route;

        if ($route !== '*' && !str_starts_with($route, '/')) {
            $route = '/' . $route;
        }

        if ($route !== '/' && $route !== '*') {
            $route = rtrim($route, '/');
        }

        return strtolower($route);
    }

    /**
     * Check whether a single route pattern matches a normalized path.
     */
    protected static function patternMatches(string $pattern, string $normalizedPath): bool
    {
        $normalizedPattern = self::normalizeRoute($pattern);

        if ($normalizedPattern === '*' || $normalizedPattern === '/*') {
            return true;
        }

        if ($normalizedPattern === $normalizedPath) {
            return true;
        }

        return Str::is($normalizedPattern, $normalizedPath);
    }

    /**
     * Determine whether this banner should be displayed on the given frontend route.
     */
    public function matchesRoute(string $route): bool
    {
        $normalizedPath = self::normalizeRoute($route);

        // Exclusions always win
        $excludeRoutes = is_array($this->exclude_routes) ? $this->exclude_routes : [];
        foreach ($excludeRoutes as $pattern) {
            if (is_string($pattern) && trim($pattern) !== '' && self::patternMatches($pattern, $normalizedPath)) {
                return false;
            }
        }

        // Empty/null target_routes defaults to all routes
        $targetRoutes = is_array($this->target_routes) ? array_filter($this->target_routes, fn ($r) => is_string($r) && trim($r) !== '') : [];
        if (empty($targetRoutes)) {
            return true;
        }

        foreach ($targetRoutes as $pattern) {
            if (self::patternMatches($pattern, $normalizedPath)) {
                return true;
            }
        }

        return false;
    }
}
