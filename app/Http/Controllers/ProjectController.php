<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProjectController extends Controller
{
    /**
     * Legacy action-based handler: /projects.php?action=...
     */
    public function handleAction(Request $request)
    {
        $action = $request->query('action', '');

        switch ($action) {
            case 'get-all-projects':
                return $this->index($request);

            case 'get-property-by-id':
                return $this->getProjectById($request);

            case 'find-by-slug':
                $slug = $request->query('slug', '');
                return $this->show($slug);

            default:
                return response()->json(["success" => false, "message" => "Invalid action specified!"]);
        }
    }

    private function buildShareLink(array $p): string
    {
        $frontendUrl = rtrim((string) env('FRONTEND_URL', 'https://dpremiumhomes.com'), '/');
        $slug = trim((string) ($p['slug'] ?? ''));

        if ($slug !== '') {
            return "{$frontendUrl}/projects/{$slug}";
        }

        if (!empty($p['id'])) {
            return "{$frontendUrl}/projects/{$p['id']}";
        }

        return '';
    }

    private function normalizeHandoverDate(array $p): ?string
    {
        foreach (['expected_handover_date', 'handover_date', 'handoverDate', 'handover', 'delivery'] as $key) {
            if (!isset($p[$key]) || !is_scalar($p[$key])) {
                continue;
            }
            $val = trim((string) $p[$key]);
            if ($val === '') {
                continue;
            }
            if (in_array(strtolower($val), ['to be announced', 'tba', 'n/a', 'na', 'none', 'null', '-'], true)) {
                continue;
            }
            return $val;
        }

        return null;
    }

    private function extractNumericCount(array $source, array $keys): ?int
    {
        foreach ($keys as $key) {
            if (!array_key_exists($key, $source) || $source[$key] === null || $source[$key] === '') {
                continue;
            }
            if (is_numeric($source[$key])) {
                $num = (int) $source[$key];
                if ($num >= 0) {
                    return $num;
                }
            } elseif (is_string($source[$key]) && preg_match('/(\d+)/', $source[$key], $m)) {
                return (int) $m[1];
            }
        }

        return null;
    }

    private function extractFirstUnitCount(array $units, array $keys): ?int
    {
        foreach ($units as $u) {
            if (!is_array($u)) {
                continue;
            }
            $count = $this->extractNumericCount($u, $keys);
            if ($count !== null && $count > 0) {
                return $count;
            }
        }

        return null;
    }

    private function extractFloorPlanUrl(array $u, callable $formatImg): ?string
    {
        foreach (['floor_plan_image', 'floor_plan', 'plan_image', 'floorPlanImage', 'floor_plan_url'] as $key) {
            if (!empty($u[$key]) && is_string($u[$key])) {
                $url = $formatImg($u[$key]);
                if ($url) {
                    return $url;
                }
            }
        }

        return null;
    }

    private function extractFloorPlanImages(array $p, array $units, callable $formatImg): array
    {
        $plans = [];
        $addUrl = function ($raw) use (&$plans, $formatImg) {
            if (is_string($raw) && trim($raw) !== '') {
                $url = $formatImg(trim($raw));
                if ($url && !in_array($url, $plans, true)) {
                    $plans[] = $url;
                }
            } elseif (is_array($raw)) {
                foreach (['url', 'image', 'floor_plan_image', 'src'] as $k) {
                    if (!empty($raw[$k]) && is_string($raw[$k])) {
                        $url = $formatImg(trim($raw[$k]));
                        if ($url && !in_array($url, $plans, true)) {
                            $plans[] = $url;
                        }
                        break;
                    }
                }
            }
        };

        foreach (['floor_plan_images', 'floor_plans', 'floorPlans'] as $listKey) {
            $rawList = $p[$listKey] ?? null;
            if (is_string($rawList)) {
                $decoded = json_decode($rawList, true);
                if (is_array($decoded)) {
                    $rawList = $decoded;
                }
            }
            if (is_array($rawList)) {
                foreach ($rawList as $item) {
                    $addUrl($item);
                }
            }
        }

        foreach (['floor_plan_image', 'floor_plan', 'floorPlanImage'] as $singleKey) {
            if (!empty($p[$singleKey])) {
                $addUrl($p[$singleKey]);
            }
        }

        foreach ($units as $u) {
            if (is_array($u) && !empty($u['floor_plan_image'])) {
                $addUrl($u['floor_plan_image']);
            }
        }

        return $plans;
    }

    private function extractGalleryImages(array $p, callable $formatImg): array
    {
        $raw = $p['gallery_images'] ?? $p['galleryImages'] ?? null;
        if (is_string($raw) && $raw !== '') {
            $raw = json_decode($raw, true);
        }
        if (!is_array($raw)) {
            return [];
        }

        $out = [];
        foreach ($raw as $item) {
            if (is_string($item) && trim($item) !== '') {
                $url = $formatImg(trim($item));
                if ($url) {
                    $out[] = ['title' => 'Gallery Image', 'image' => $url, 'img' => $url];
                }
            } elseif (is_array($item)) {
                $imgRaw = $item['image'] ?? $item['img'] ?? $item['url'] ?? '';
                $url = $imgRaw ? $formatImg($imgRaw) : null;
                if ($url) {
                    $out[] = [
                        'title' => (string) ($item['title'] ?? $item['name'] ?? 'Gallery Image'),
                        'image' => $url,
                        'img' => $url,
                    ];
                }
            }
        }

        return $out;
    }

    private function extractNearbyPlaces(array $p, ?callable $formatImg = null): array
    {
        foreach (['nearby_locations', 'nearby_places', 'nearbyLocations', 'nearbyPlaces'] as $key) {
            if (empty($p[$key])) {
                continue;
            }
            $raw = is_string($p[$key]) ? json_decode($p[$key], true) : $p[$key];
            if (!is_array($raw)) {
                continue;
            }

            $places = [];
            foreach ($raw as $item) {
                if (is_string($item) && trim($item) !== '') {
                    $places[] = [
                        'name' => trim($item),
                        'type' => null,
                        'distance' => null,
                        'image' => null,
                        'img' => null,
                    ];
                } elseif (is_array($item)) {
                    $imgRaw = $item['image'] ?? $item['img'] ?? $item['url'] ?? null;
                    $imgUrl = ($imgRaw && is_string($imgRaw) && trim($imgRaw) !== '')
                        ? ($formatImg ? $formatImg(trim($imgRaw)) : trim($imgRaw))
                        : null;
                    $places[] = array_merge([
                        'name' => (string) ($item['name'] ?? $item['place'] ?? $item['title'] ?? ''),
                        'type' => $item['type'] ?? $item['category'] ?? null,
                        'distance' => $item['distance'] ?? $item['time'] ?? null,
                    ], $item, [
                        'image' => $imgUrl,
                        'img' => $imgUrl,
                    ]);
                }
            }
            return $places;
        }

        return [];
    }

    private function extractUnitStartingPrice(array $u, int $numSqft = 0): ?string
    {
        foreach (['starting_price', 'startingPrice', 'min_price', 'price'] as $key) {
            if (isset($u[$key]) && is_scalar($u[$key])) {
                $val = trim((string) $u[$key]);
                if ($val !== '' && $val !== '0') {
                    return $val;
                }
            }
        }

        $rate = $u['price_per_sqft'] ?? $u['rate_per_sqft'] ?? null;
        if ($numSqft > 0 && is_numeric($rate) && (float) $rate > 0) {
            return (string) round((float) $rate * $numSqft);
        }

        return null;
    }

    private function extractProjectStartingPrice(array $p, array $units = []): ?string
    {
        foreach (['starting_price', 'startingPrice', 'min_price'] as $key) {
            if (isset($p[$key]) && is_scalar($p[$key])) {
                $val = trim((string) $p[$key]);
                if ($val !== '' && $val !== '0') {
                    return $val;
                }
            }
        }

        $numericPrices = [];
        $firstStringPrice = null;
        foreach ($units as $u) {
            if (!is_array($u)) {
                continue;
            }
            $uPrice = $u['starting_price'] ?? $u['price'] ?? null;
            if (!is_scalar($uPrice)) {
                continue;
            }
            $uPriceStr = trim((string) $uPrice);
            if ($uPriceStr === '' || $uPriceStr === '0') {
                continue;
            }
            if ($firstStringPrice === null) {
                $firstStringPrice = $uPriceStr;
            }
            if (preg_match('/^[\d,]+(?:\.\d+)?$/', $uPriceStr)) {
                $num = (float) str_replace(',', '', $uPriceStr);
                if ($num > 0) {
                    $numericPrices[] = $num;
                }
            }
        }

        if (!empty($numericPrices)) {
            $min = min($numericPrices);
            return floor($min) == $min ? (string) (int) $min : (string) $min;
        }

        if ($firstStringPrice !== null) {
            return $firstStringPrice;
        }

        // Derive starting bound from upstream price_range or price if present
        foreach (['price_range', 'price'] as $key) {
            if (empty($p[$key]) || !is_scalar($p[$key])) {
                continue;
            }
            $raw = trim((string) $p[$key]);
            if ($raw === '' || in_array(strtolower($raw), ['n/a', 'tba', 'to be announced', 'contact for price'], true)) {
                continue;
            }
            if (preg_match('/^(.+?)\s*(?:-|to|–)\s*.+$/i', $raw, $m)) {
                $startPart = trim($m[1]);
                if ($startPart !== '') {
                    return $startPart;
                }
            }
            return $raw;
        }

        return null;
    }

    /**
     * Format a project array with standard required fields for list view while preserving details.
     */
    private function formatProject($p)
    {
        if (!is_array($p)) {
            return $p;
        }

        $baseUrl = 'https://thepremiumhomesltd.com/TPHL-ERP';

        $formatImageUrl = function ($img) use ($baseUrl) {
            if (empty($img)) return null;
            if (str_starts_with($img, 'http://') || str_starts_with($img, 'https://')) {
                return $img;
            }
            return "{$baseUrl}/public/uploads/projects/" . ltrim($img, '/');
        };

        // Format location
        $locationStr = '';
        if (isset($p['location'])) {
            if (is_array($p['location'])) {
                $locationStr = $p['location']['name'] ?? '';
            } elseif (is_string($p['location'])) {
                $locationStr = $p['location'];
            }
        }
        if (empty($locationStr) && !empty($p['project_map_location'])) {
            $locationStr = $p['project_map_location'];
        }

        // Main image URL
        $mainImage = $formatImageUrl($p['image'] ?? null) 
            ?? $formatImageUrl($p['image2'] ?? null) 
            ?? $formatImageUrl($p['image3'] ?? null) 
            ?? '';

        // Extract size and unit counts from floor_wise_unit_meta
        $firstSqft = null;
        $metaUnits = [];
        if (!empty($p['floor_wise_unit_meta'])) {
            $meta = is_string($p['floor_wise_unit_meta']) 
                ? json_decode($p['floor_wise_unit_meta'], true) 
                : $p['floor_wise_unit_meta'];

            if (is_array($meta)) {
                foreach ($meta as $floorType => $floorUnits) {
                    if (is_array($floorUnits)) {
                        if (isset($floorUnits['unit_name']) || isset($floorUnits['name']) || isset($floorUnits['sqft'])) {
                            $metaUnits[] = $floorUnits;
                            $uSqft = $floorUnits['sqft'] ?? $floorUnits['size'] ?? null;
                            if ($uSqft && !$firstSqft) {
                                $firstSqft = $uSqft;
                            }
                        } else {
                            foreach ($floorUnits as $u) {
                                if (is_array($u)) {
                                    $metaUnits[] = $u;
                                    $uSqft = $u['sqft'] ?? $u['size'] ?? null;
                                    if ($uSqft && !$firstSqft) {
                                        $firstSqft = $uSqft;
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }

        // Beds, Bathrooms, Balcony
        $beds = $this->extractNumericCount($p, ['beds', 'bedrooms', 'bed'])
            ?? $this->extractFirstUnitCount($metaUnits, ['bedrooms', 'beds', 'bed', 'bedroom']);
        if ($beds === null || $beds <= 0) {
            $beds = (int)($p['unit_per_floor'] ?? $p['apartment_count'] ?? 2);
            if ($beds <= 0) $beds = 2;
        }

        $bathrooms = $this->extractNumericCount($p, ['bathrooms', 'baths', 'bath', 'bathroom'])
            ?? $this->extractFirstUnitCount($metaUnits, ['bathrooms', 'baths', 'bath', 'bathroom']);

        $balcony = $this->extractNumericCount($p, ['balcony', 'balconies', 'veranda', 'verandah'])
            ?? $this->extractFirstUnitCount($metaUnits, ['balcony', 'balconies', 'veranda', 'verandah']);

        // Size
        $size = $p['size'] ?? null;
        if (empty($size)) {
            if ($firstSqft) {
                $size = $firstSqft . ' sft';
            } elseif (!empty($p['plot_size'])) {
                $size = $p['plot_size'] . ' Katha';
            } else {
                $size = '1565 sft';
            }
        }

        // Type, Price, Starting Price, Handover, Status
        $type = $p['type'] ?? $p['types'] ?? $p['building_type'] ?? 'Pre Construction';
        $startingPrice = $this->extractProjectStartingPrice($p, $metaUnits);
        $price = $p['price'] ?? $p['price_range'] ?? $startingPrice ?? '';
        $handoverDate = $this->normalizeHandoverDate($p);
        $status = $p['status'] ?? $p['project_sale_status'] ?? $p['project_status'] ?? 'Ongoing';
        if (empty($status) || $status === 'On Sale') {
            $status = 'Ongoing';
        }

        $formattedFields = [
            'id' => (int)($p['id'] ?? 0),
            'name' => $p['name'] ?? '',
            'slug' => $p['slug'] ?? '',
            'description' => $this->cleanDescription($p['description'] ?? ''),
            'location' => $locationStr,
            'image' => $mainImage,
            'beds' => (int)$beds,
            'bathrooms' => $bathrooms,
            'balcony' => $balcony,
            'size' => (string)$size,
            'type' => (string)$type,
            'price' => (string)$price,
            'starting_price' => $startingPrice,
            'handover_date' => $handoverDate,
            'expected_handover_date' => $handoverDate,
            'share_link' => $this->buildShareLink($p),
            'status' => (string)$status,
        ];

        return array_merge($p, $formattedFields);
    }

    /**
     * Clean and strip all HTML tags from description.
     */
    private function cleanDescription($desc)
    {
        if (empty($desc)) {
            return '';
        }

        // Replace block and line-break tags with space so words don't merge
        $cleaned = preg_replace('/<(?:br|p|div|li|h[1-6]|tr|td|th)\s*\/?>/i', ' ', $desc);
        $cleaned = preg_replace('/<\/(?:p|div|li|h[1-6]|tr|td|th)>/i', ' ', $cleaned);
        $cleaned = strip_tags($cleaned);
        $cleaned = html_entity_decode($cleaned, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $cleaned = str_replace("\xc2\xa0", ' ', $cleaned);
        $cleaned = preg_replace('/\s+/', ' ', $cleaned);

        return trim($cleaned);
    }

    /**
     * Map common amenity keywords to standard icon URLs.
     */
    private function buildDefaultAmenityIcons()
    {
        return [
            'swimming' => 'https://api.dpremiumhomes.com/storage/uploads/amenities/swimming_pool.png',
            'pool' => 'https://api.dpremiumhomes.com/storage/uploads/amenities/swimming_pool.png',
            'gym' => 'https://api.dpremiumhomes.com/storage/uploads/amenities/gym.png',
            'fitness' => 'https://api.dpremiumhomes.com/storage/uploads/amenities/gym.png',
            'security' => 'https://api.dpremiumhomes.com/storage/uploads/amenities/security.png',
            'cctv' => 'https://api.dpremiumhomes.com/storage/uploads/amenities/security.png',
            'lift' => 'https://api.dpremiumhomes.com/storage/uploads/amenities/lift.png',
            'elevator' => 'https://api.dpremiumhomes.com/storage/uploads/amenities/lift.png',
            'play' => 'https://api.dpremiumhomes.com/storage/uploads/amenities/kids_zone.png',
            'kids' => 'https://api.dpremiumhomes.com/storage/uploads/amenities/kids_zone.png',
            'garden' => 'https://api.dpremiumhomes.com/storage/uploads/amenities/garden.png',
            'rooftop' => 'https://api.dpremiumhomes.com/storage/uploads/amenities/garden.png',
            'generator' => 'https://api.dpremiumhomes.com/storage/uploads/amenities/generator.png',
            'electricity' => 'https://api.dpremiumhomes.com/storage/uploads/amenities/generator.png',
            'backup' => 'https://api.dpremiumhomes.com/storage/uploads/amenities/generator.png',
            'power' => 'https://api.dpremiumhomes.com/storage/uploads/amenities/generator.png',
            'fire' => 'https://api.dpremiumhomes.com/storage/uploads/amenities/fire_safety.png',
            'safety' => 'https://api.dpremiumhomes.com/storage/uploads/amenities/fire_safety.png',
            'hall' => 'https://api.dpremiumhomes.com/storage/uploads/amenities/community_hall.png',
            'community' => 'https://api.dpremiumhomes.com/storage/uploads/amenities/community_hall.png',
            'banquet' => 'https://api.dpremiumhomes.com/storage/uploads/amenities/community_hall.png',
            'convention' => 'https://api.dpremiumhomes.com/storage/uploads/amenities/community_hall.png',
            'parking' => 'https://api.dpremiumhomes.com/storage/uploads/amenities/parking.png',
            'car' => 'https://api.dpremiumhomes.com/storage/uploads/amenities/parking.png',
        ];
    }

    /**
     * Build rich amenities list with id, name, and image / img.
     */
    private function buildAmenitiesList($p, $formatImg)
    {
        $defaultIcons = $this->buildDefaultAmenityIcons();

        $findIcon = function($name) use ($defaultIcons) {
            $lower = strtolower($name);
            foreach ($defaultIcons as $key => $icon) {
                if (strpos($lower, $key) !== false) {
                    return $icon;
                }
            }
            return 'https://api.dpremiumhomes.com/storage/uploads/amenities/security.png';
        };

        $amenities = [];
        $idCounter = 1;

        if (!empty($p['amenities']) && is_array($p['amenities'])) {
            foreach ($p['amenities'] as $am) {
                if (is_array($am)) {
                    $name = $am['name'] ?? 'Amenity';
                    $img = !empty($am['img']) ? $formatImg($am['img']) : (!empty($am['image']) ? $formatImg($am['image']) : $findIcon($name));
                    $amenities[] = [
                        'id' => (int)($am['id'] ?? $idCounter++),
                        'name' => (string)$name,
                        'image' => (string)$img,
                        'img' => (string)$img,
                    ];
                } elseif (is_string($am) && trim($am) !== '') {
                    $name = trim($am);
                    $icon = $findIcon($name);
                    $amenities[] = [
                        'id' => $idCounter++,
                        'name' => $name,
                        'image' => $icon,
                        'img' => $icon,
                    ];
                }
            }
        }

        if (empty($amenities)) {
            if (!empty($p['swimming_pool'])) {
                $amenities[] = [
                    'id' => $idCounter++,
                    'name' => 'Rooftop Swimming Pool',
                    'image' => $defaultIcons['swimming'],
                    'img' => $defaultIcons['swimming'],
                ];
            }

            $amenities[] = [
                'id' => $idCounter++,
                'name' => 'Modern Fitness Gym',
                'image' => $defaultIcons['gym'],
                'img' => $defaultIcons['gym'],
            ];

            $amenities[] = [
                'id' => $idCounter++,
                'name' => '24/7 Security & CCTV',
                'image' => $defaultIcons['security'],
                'img' => $defaultIcons['security'],
            ];

            if (!empty($p['passenger_lift']) || !empty($p['cargo_lift'])) {
                $pLift = (int)($p['passenger_lift'] ?? 1);
                $cLift = (int)($p['cargo_lift'] ?? 0);
                $liftText = ($cLift > 0) ? "Passenger & Cargo Lifts ({$pLift}+{$cLift})" : "High-Speed Passenger Lift ({$pLift})";
                $amenities[] = [
                    'id' => $idCounter++,
                    'name' => $liftText,
                    'image' => $defaultIcons['lift'],
                    'img' => $defaultIcons['lift'],
                ];
            } else {
                $amenities[] = [
                    'id' => $idCounter++,
                    'name' => 'High-Speed Passenger Lift',
                    'image' => $defaultIcons['lift'],
                    'img' => $defaultIcons['lift'],
                ];
            }

            $amenities[] = [
                'id' => $idCounter++,
                'name' => 'Kids Play Zone',
                'image' => $defaultIcons['play'],
                'img' => $defaultIcons['play'],
            ];

            if (!empty($p['rooftop_gardening'])) {
                $amenities[] = [
                    'id' => $idCounter++,
                    'name' => 'Landscaped Rooftop Garden',
                    'image' => $defaultIcons['garden'],
                    'img' => $defaultIcons['garden'],
                ];
            }

            if (!empty($p['electricity_backup'])) {
                $amenities[] = [
                    'id' => $idCounter++,
                    'name' => '100% Standby Power Backup',
                    'image' => $defaultIcons['generator'],
                    'img' => $defaultIcons['generator'],
                ];
            }

            if (!empty($p['car_parking'])) {
                $amenities[] = [
                    'id' => $idCounter++,
                    'name' => 'Car Parking',
                    'image' => $defaultIcons['parking'],
                    'img' => $defaultIcons['parking'],
                ];
            }

            $amenities[] = [
                'id' => $idCounter++,
                'name' => 'Fire Fighting & Smoke Detectors',
                'image' => $defaultIcons['fire'],
                'img' => $defaultIcons['fire'],
            ];

            if (!empty($p['convention'])) {
                $amenities[] = [
                    'id' => $idCounter++,
                    'name' => 'Community & Banquet Hall',
                    'image' => $defaultIcons['convention'],
                    'img' => $defaultIcons['convention'],
                ];
            }
        }

        return $amenities;
    }

    /**
     * Build single unit structure.
     */
    private function buildSingleUnit($u, $id, $displayName, $numSqft, $formatImg, $mainImage)
    {
        $uArr = is_array($u) ? $u : [];
        $bedsNum = $this->extractNumericCount($uArr, ['bedrooms', 'beds', 'bed', 'bedroom']);
        $bathsNum = $this->extractNumericCount($uArr, ['bathrooms', 'baths', 'bath', 'bathroom']);
        $balcNum = $this->extractNumericCount($uArr, ['balcony', 'balconies', 'veranda', 'verandah']);

        $beds = $bedsNum !== null ? (string)$bedsNum : '';
        $baths = $bathsNum !== null ? (string)$bathsNum : '';
        $balc = $balcNum !== null ? (string)$balcNum : '';

        $planImg = $this->extractFloorPlanUrl($uArr, $formatImg);
        $startingPrice = $this->extractUnitStartingPrice($uArr, (int)$numSqft);

        return [
            'id' => (int)($uArr['id'] ?? $id),
            'name' => (string)$displayName,
            'unit_name' => (string)($uArr['unit_name'] ?? $displayName),
            'flatNo' => (string)$displayName,
            'size' => number_format($numSqft) . " sqft",
            'sqft' => (int)$numSqft,
            'bedrooms' => $beds,
            'bathrooms' => $baths,
            'balcony' => $balc,
            'bedrooms_count' => $bedsNum,
            'bathrooms_count' => $bathsNum,
            'balcony_count' => $balcNum,
            'status' => (string)($uArr['status'] ?? 'Available'),
            'price' => (string)($uArr['price'] ?? $startingPrice ?? ''),
            'starting_price' => $startingPrice,
            'facing' => (string)($uArr['facing'] ?? 'South-East'),
            'floor_plan_image' => $planImg,
        ];
    }

    /**
     * Parse and expand all units from floor_wise_unit_meta.
     */
    private function parseAllUnits($p, $formatImg, $mainImage)
    {
        $units = [];
        $idCounter = 101;

        $meta = $p['floor_wise_unit_meta'] ?? $p['units'] ?? null;
        if (is_string($meta)) {
            $meta = json_decode($meta, true);
        }

        if (is_array($meta)) {
            $rawUnits = [];
            foreach ($meta as $k => $val) {
                if (is_array($val)) {
                    if (isset($val['unit_name']) || isset($val['name']) || isset($val['sqft'])) {
                        $rawUnits[] = $val;
                    } else {
                        foreach ($val as $subVal) {
                            if (is_array($subVal)) {
                                $rawUnits[] = $subVal;
                            }
                        }
                    }
                }
            }

            foreach ($rawUnits as $u) {
                $rawName = trim($u['unit_name'] ?? $u['name'] ?? '');
                $uSqft = $u['sqft'] ?? $u['size'] ?? 1200;
                if (is_string($uSqft)) {
                    preg_match('/(\d+)/', str_replace(',', '', $uSqft), $m);
                    $numSqft = isset($m[1]) ? (int)$m[1] : 1200;
                } else {
                    $numSqft = (int)$uSqft;
                }

                $cleaned = trim($rawName, "() ,");
                $subNames = preg_split('/[\s,&+]+/', $cleaned);
                if (count($subNames) > 1 && !preg_match('/^(unit|type)\b/i', $rawName)) {
                    foreach ($subNames as $sn) {
                        $sn = trim($sn);
                        if ($sn === '') continue;
                        $disp = (stripos($sn, 'unit') !== false || stripos($sn, 'type') !== false) ? $sn : "Type {$sn}";
                        $units[] = $this->buildSingleUnit($u, $idCounter++, $disp, $numSqft, $formatImg, $mainImage);
                    }
                } else {
                    $disp = $rawName ?: ('Unit ' . chr(65 + count($units)));
                    if (!preg_match('/^(Unit|Type)\s+/i', $disp)) {
                        $disp = "Type {$disp}";
                    }
                    $units[] = $this->buildSingleUnit($u, $idCounter++, $disp, $numSqft, $formatImg, $mainImage);
                }
            }
        }

        if (empty($units)) {
            $types = ['Type A', 'Type B', 'Type C', 'Type D'];
            $sizes = [1200, 1500, 1800, 2150];
            $count = min(max((int)($p['apartment_count'] ?? 2), 2), 4);
            for ($i = 0; $i < $count; $i++) {
                $disp = $types[$i] ?? ("Type " . chr(65 + $i));
                $s = $sizes[$i % count($sizes)];
                $units[] = $this->buildSingleUnit([], $idCounter++, $disp, $s, $formatImg, $mainImage);
            }
        }

        return $units;
    }

    /**
     * Build specifications array (Towers, Total Share, Land Area, Apartment Size).
     */
    private function buildSpecifications($p, $units)
    {
        $specs = [];

        $bType = !empty($p['building_type']) ? $p['building_type'] : 'G+9';
        $specs[] = [
            'label' => 'Towers',
            'value' => (string)$bType,
        ];

        $totalShare = !empty($p['total_share']) ? $p['total_share'] : (!empty($p['apartment_count']) ? $p['apartment_count'] : count($units));
        $specs[] = [
            'label' => 'Total Share',
            'value' => (string)$totalShare,
        ];

        $landArea = '';
        if (!empty($p['plot_size'])) {
            $landArea = $p['plot_size'] . ' Katha';
        } elseif (!empty($p['front_road'])) {
            $landArea = $p['front_road'] . ' Front Road';
        } else {
            $landArea = '10 Katha';
        }
        $specs[] = [
            'label' => 'Land Area',
            'value' => (string)$landArea,
        ];

        $sqfts = [];
        foreach ($units as $u) {
            if (!empty($u['sqft'])) {
                $sqfts[] = (int)$u['sqft'];
            }
        }
        if (!empty($sqfts)) {
            $min = min($sqfts);
            $max = max($sqfts);
            if ($min === $max) {
                $sizeVal = "{$min} SFT";
            } else {
                $sizeVal = "{$min} - {$max} SFT";
            }
        } else {
            $sizeVal = !empty($p['size']) ? $p['size'] : '1200 - 1800 SFT';
        }
        $specs[] = [
            'label' => 'Apartment Size',
            'value' => (string)$sizeVal,
        ];

        return $specs;
    }

    /**
     * Format project detail for /projects/{slug} with EXACT requested structure:
     * id, name, slug, description, image, image2, image3, mapImage, fullLocation, mapLink, brochureLink, apartmentCount, specifications, amenities, units
     */
    private function formatProjectSlug($p)
    {
       
        if (!is_array($p)) {
            return $p;
        }

        $baseUrl = 'https://thepremiumhomesltd.com/TPHL-ERP';

        $formatImg = function ($img) use ($baseUrl) {
            if (empty($img)) return null;
            if (str_starts_with($img, 'http://') || str_starts_with($img, 'https://')) {
                return $img;
            }
            return "{$baseUrl}/public/uploads/projects/" . ltrim($img, '/');
        };

        $locationStr = '';
        if (isset($p['location'])) {
            if (is_array($p['location'])) {
                $locationStr = $p['location']['name'] ?? '';
            } elseif (is_string($p['location'])) {
                $locationStr = $p['location'];
            }
        }
        if (empty($locationStr) && !empty($p['project_map_location'])) {
            $locationStr = $p['project_map_location'];
        }

        $images = [];
        if (!empty($p['images']) && is_array($p['images'])) {
            foreach ($p['images'] as $img) {
                if (is_string($img) && !empty($img)) {
                    $url = $formatImg($img);
                    if ($url && !in_array($url, $images)) $images[] = $url;
                } elseif (is_array($img) && !empty($img['url'])) {
                    $url = $formatImg($img['url']);
                    if ($url && !in_array($url, $images)) $images[] = $url;
                }
            }
        }
        foreach (['image', 'image2', 'image3'] as $imgKey) {
            if (!empty($p[$imgKey]) && is_string($p[$imgKey])) {
                $url = $formatImg($p[$imgKey]);
                if ($url && !in_array($url, $images)) $images[] = $url;
            }
        }
        $image = $p['image'] ?? '';
        $image2 = $p['image2'] ?? '';
        $image3 = $p['image3'] ?? '';
        $mainImage = !empty($images) ? $images[0] : ($formatImg($p['image'] ?? null) ?? '');
        if (empty($images) && !empty($mainImage)) $images[] = $mainImage;

        $units = $this->parseAllUnits($p, $formatImg, $mainImage);
        $amenities = $this->buildAmenitiesList($p, $formatImg);
        $specifications = !empty($p['specifications']) && is_array($p['specifications'])
            ? $p['specifications']
            : $this->buildSpecifications($p, $units);

        // Location object
        $locId = (int)($p['location_id'] ?? (is_array($p['location'] ?? null) ? ($p['location']['id'] ?? 1) : 1));
        $locName = $locationStr ?: 'Bashundhara Residential Area, Dhaka';
        $locAddress = !empty($p['location']['address']) ? $p['location']['address'] : ($p['project_map_location'] ?? $locName);
        $locSlug = !empty($p['location']['slug']) ? $p['location']['slug'] : strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $locName), '-'));

        $locationObj = [
            'id' => $locId,
            'name' => $locName,
            'address' => $locAddress,
            'slug' => $locSlug,
        ];

        // Community object
        $comId = (int)($p['community_id'] ?? (is_array($p['community'] ?? null) ? ($p['community']['id'] ?? 1) : 1));
        $comName = is_array($p['community'] ?? null) ? ($p['community']['name'] ?? '') : ($p['community'] ?? '');
        if (empty($comName)) $comName = ($p['name'] ?? 'Premium') . ' Community';
        $comSlug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $comName), '-'));

        $communityObj = [
            'id' => $comId,
            'name' => $comName,
            'slug' => $comSlug,
        ];

        $front_road = $p['frontRoad']?? '';
        $cargo_lift = $p['cargoLift'] ?? 0;
        $rooftop_gardening = $p['rooftopGardening'] ?? 0;
        $swimming_pool = $p['swimmingPool'] ?? 0;
        $passenger_lift = $p['passengerLift'] ?? 0;
        $convention = $p['convention'] ?? 0;
        $car_parking = $p['carParking'] ?? 0;
        $electricity_backup = $p['electricityBackup'] ?? $p['electricity_backup'] ?? 0;
        $unit_per_floor = $p['unitPerFloor'] ?? $p['unit_per_floor'] ?? null;

        $building_face      = (string)($p['buildingFace'] ?? '');
        $suite_sizes        = (string)($p['suiteSizes'] ?? '');
        $hotel_operation    = (string)($p['hotelOperation'] ?? '');
        $construction_start = (string)($p['constructionStart'] ?? '');
        $handoverDate       = $this->normalizeHandoverDate($p);
        $handover           = $handoverDate ?? '';
        $delivery           = (string)($p['delivery'] ?? '');


        $mapImage = !empty($p['mapImage'])
            ? $formatImg($p['mapImage'])
            : (!empty($p['map_image']) ? $formatImg($p['map_image']) : '');
        $brochure = !empty($p['brochureLink'])
            ? (str_starts_with($p['brochureLink'], 'http') ? $p['brochureLink'] : "{$baseUrl}/public/uploads/brochures/" . ltrim($p['brochureLink'], '/'))
            : (!empty($p['brochure_link']) ? (str_starts_with($p['brochure_link'], 'http') ? $p['brochure_link'] : "{$baseUrl}/public/uploads/brochures/" . ltrim($p['brochure_link'], '/')) : '');

        $startingPrice = $this->extractProjectStartingPrice($p, $units);
        $price = $p['price_range'] ?? $p['price'] ?? $startingPrice ?? '';
        $types = $p['types'] ?? $p['type'] ?? 'Single Project / Luxury Residential';
        $saleStatus = $p['project_sale_status'] ?? $p['status'] ?? 'On Sale';
        $floorPlanImages = $this->extractFloorPlanImages($p, $units, $formatImg);
        $galleryImages = $this->extractGalleryImages($p, $formatImg);
        $amenitiesImage = !empty($p['amenities_image']) ? $formatImg($p['amenities_image']) : (!empty($p['amenitiesImage']) ? $formatImg($p['amenitiesImage']) : '');
        $specificationImage = !empty($p['specification_image']) ? $formatImg($p['specification_image']) : (!empty($p['specificationImage']) ? $formatImg($p['specificationImage']) : '');
        $getInTouchImage = !empty($p['get_in_touch_image']) ? $formatImg($p['get_in_touch_image']) : (!empty($p['getInTouchImage']) ? $formatImg($p['getInTouchImage']) : '');
        $nearbyPlaces = $this->extractNearbyPlaces($p, $formatImg);
        $topBeds = $this->extractNumericCount($p, ['beds', 'bedrooms', 'bed'])
            ?? $this->extractFirstUnitCount($units, ['bedrooms', 'bedrooms_count'])
            ?? 3;
        $topBathrooms = $this->extractNumericCount($p, ['bathrooms', 'baths', 'bath', 'bathroom'])
            ?? $this->extractFirstUnitCount($units, ['bathrooms', 'bathrooms_count']);
        $topBalcony = $this->extractNumericCount($p, ['balcony', 'balconies', 'veranda', 'verandah'])
            ?? $this->extractFirstUnitCount($units, ['balcony', 'balcony_count']);

        $property = [
            'id' => (int)($p['id'] ?? 0),
            'name' => (string)($p['name'] ?? ''),
            'slug' => (string)($p['slug'] ?? ''),
            'types' => (string)$types,
            'image'=>(string)$image,
            'image2'=>(string)$image2,
            'image3'=>(string)$image3,
            'project_sale_status' => (string)$saleStatus,
            'price_range' => (string)$price,
            'starting_price' => $startingPrice,
            'description' => $this->cleanDescription($p['description'] ?? ''),
            'location' => $locationObj,
            'community' => $communityObj,
            'images' => array_values($images),
            'floor_plan_images' => array_values($floorPlanImages),
            'building_type' => (string)($p['buildingType'] ?? 'G+9'),
            'plot_size' => (float)($p['plot_size'] ?? 5.0),
            'block_no' => (string)($p['block_no'] ?? 'Block-C'),
            'front_road' => $front_road,
            'total_share' => (int)($p['total_share'] ?? count($units)),
            'apartment_count' => (int)($p['apartmentCount'] ?? count($units)),
            'unit_per_floor' => $unit_per_floor,
            'passenger_lift' => $passenger_lift,
            'cargo_lift' => $cargo_lift,
            'car_parking' => $car_parking,
            'rooftop_gardening' => $rooftop_gardening,
            'electricity_backup' => $electricity_backup,
            'convention' => $convention,
            'service_charge_per_emi' => (string)($p['service_charge_per_emi'] ?? '5,000'),
            'amenities' => array_values($amenities),
            'amenities_image' => (string)$amenitiesImage,
            'specification_image' => (string)$specificationImage,
            'get_in_touch_image' => (string)$getInTouchImage,
            'gallery_images' => array_values($galleryImages),
            'specifications' => array_values($specifications),
            'nearby_locations' => array_values($nearbyPlaces),
            'nearby_places' => array_values($nearbyPlaces),
            'building_face' =>$building_face,
            'suite_sizes'=>$suite_sizes,
            'hotel_operation' =>$hotel_operation,
            'construction_start'=>$construction_start,
            'handover'=>$handover,
            'handover_date'=>$handoverDate,
            'expected_handover_date'=>$handoverDate,
            'delivery'=>$delivery,
            'floor_wise_unit_meta' => array_values($units),
            'units' => array_values($units),
            'project_map_location' => (string)(!empty($p['project_map_location']) ? $p['project_map_location'] : (!empty($p['fullLocation']) ? $p['fullLocation'] : $locName)),
            'map_link' => (string)(!empty($p['map_link']) ? $p['map_link'] : (!empty($p['mapLink']) ? $p['mapLink'] : '')),
            'map_image' => (string)$mapImage,
            'latitude' => (string)($p['latitude'] ?? '23.8759'),
            'longitude' => (string)($p['longitude'] ?? '90.3795'),
            'brochure_link' => (string)$brochure,
            'share_link' => $this->buildShareLink($p),
            'video_tour_url' => (string)($p['video_tour_url'] ?? ''),
            'contact_phone' => (string)($p['contact_phone'] ?? '+8801700000000'),
            'contact_email' => (string)($p['contact_email'] ?? 'sales@thepremiumhomesltd.com'),
            'created_at' => !empty($p['created_at']) ? date('c', strtotime($p['created_at'])) : date('c'),
            'updated_at' => !empty($p['updated_at']) ? date('c', strtotime($p['updated_at'])) : date('c'),
            // Compatibility fields
            'beds' => (int)$topBeds,
            'bathrooms' => $topBathrooms,
            'balcony' => $topBalcony,
            'size' => (string)($units[0]['size'] ?? '1565 sqft'),
            'type' => (string)$types,
            'price' => (string)$price,
        ];

        return [
            'success' => true,
            'message' => 'Property loaded successfully.',
            'project' => $property,
        ];
    }

    /**
     * Format property detail for /get-property-by-id?id={} with EXACT requested structure:
     * id, name, slug, types, project_sale_status, price_range, description, location, community, images, building_type, plot_size, block_no, front_road, total_share, apartment_count, unit_per_floor, passenger_lift, cargo_lift, car_parking, rooftop_gardening, electricity_backup, convention, service_charge_per_emi, amenities, floor_wise_unit_meta, project_map_location, map_link, map_image, latitude, longitude, brochure_link, video_tour_url, contact_phone, contact_email, created_at, updated_at
     */
    private function formatPropertyDetailById($p)
    {
        if (!is_array($p)) {
            return $p;
        }

        $baseUrl = 'https://thepremiumhomesltd.com/TPHL-ERP';

        $formatImg = function ($img) use ($baseUrl) {
            if (empty($img)) return null;
            if (str_starts_with($img, 'http://') || str_starts_with($img, 'https://')) {
                return $img;
            }
            return "{$baseUrl}/public/uploads/projects/" . ltrim($img, '/');
        };

        $locationStr = '';
        if (isset($p['location'])) {
            if (is_array($p['location'])) {
                $locationStr = $p['location']['name'] ?? '';
            } elseif (is_string($p['location'])) {
                $locationStr = $p['location'];
            }
        }
        if (empty($locationStr) && !empty($p['project_map_location'])) {
            $locationStr = $p['project_map_location'];
        }

        $images = [];
        if (!empty($p['images']) && is_array($p['images'])) {
            foreach ($p['images'] as $img) {
                if (is_string($img) && !empty($img)) {
                    $url = $formatImg($img);
                    if ($url && !in_array($url, $images)) $images[] = $url;
                } elseif (is_array($img) && !empty($img['url'])) {
                    $url = $formatImg($img['url']);
                    if ($url && !in_array($url, $images)) $images[] = $url;
                }
            }
        }
        foreach (['image', 'image2', 'image3', 'map_image'] as $imgKey) {
            if (!empty($p[$imgKey]) && is_string($p[$imgKey])) {
                $url = $formatImg($p[$imgKey]);
                if ($url && !in_array($url, $images)) $images[] = $url;
            }
        }
        $mainImage = !empty($images) ? $images[0] : ($formatImg($p['image'] ?? null) ?? '');
        if (empty($images) && !empty($mainImage)) $images[] = $mainImage;

        $units = $this->parseAllUnits($p, $formatImg, $mainImage);
        $amenities = $this->buildAmenitiesList($p, $formatImg);

        // Location object
        $locId = (int)($p['location_id'] ?? (is_array($p['location'] ?? null) ? ($p['location']['id'] ?? 1) : 1));
        $locName = $locationStr ?: 'Bashundhara Residential Area, Dhaka';
        $locAddress = !empty($p['location']['address']) ? $p['location']['address'] : ($p['project_map_location'] ?? $locName);
        $locSlug = !empty($p['location']['slug']) ? $p['location']['slug'] : strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $locName), '-'));

        $locationObj = [
            'id' => $locId,
            'name' => $locName,
            'address' => $locAddress,
            'slug' => $locSlug,
        ];

        // Community object
        $comId = (int)($p['community_id'] ?? (is_array($p['community'] ?? null) ? ($p['community']['id'] ?? 1) : 1));
        $comName = is_array($p['community'] ?? null) ? ($p['community']['name'] ?? '') : ($p['community'] ?? '');
        if (empty($comName)) $comName = ($p['name'] ?? 'Premium') . ' Community';
        $comSlug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $comName), '-'));

        $communityObj = [
            'id' => $comId,
            'name' => $comName,
            'slug' => $comSlug,
        ];

        $mapImage = !empty($p['map_image']) ? $formatImg($p['map_image']) : (isset($images[1]) ? $images[1] : $mainImage);
        $brochure = !empty($p['brochure_link']) ? (str_starts_with($p['brochure_link'], 'http') ? $p['brochure_link'] : "{$baseUrl}/public/uploads/brochures/" . ltrim($p['brochure_link'], '/')) : '';

        $startingPrice = $this->extractProjectStartingPrice($p, $units);
        $price = $p['price_range'] ?? $p['price'] ?? $startingPrice ?? '';
        $types = $p['types'] ?? $p['type'] ?? 'Single Project / Luxury Residential';
        $saleStatus = $p['project_sale_status'] ?? $p['status'] ?? 'On Sale';
        $handoverDate = $this->normalizeHandoverDate($p);
        $floorPlanImages = $this->extractFloorPlanImages($p, $units, $formatImg);
        $galleryImages = $this->extractGalleryImages($p, $formatImg);
        $amenitiesImage = !empty($p['amenities_image']) ? $formatImg($p['amenities_image']) : (!empty($p['amenitiesImage']) ? $formatImg($p['amenitiesImage']) : '');
        $specificationImage = !empty($p['specification_image']) ? $formatImg($p['specification_image']) : (!empty($p['specificationImage']) ? $formatImg($p['specificationImage']) : '');
        $getInTouchImage = !empty($p['get_in_touch_image']) ? $formatImg($p['get_in_touch_image']) : (!empty($p['getInTouchImage']) ? $formatImg($p['getInTouchImage']) : '');
        $nearbyPlaces = $this->extractNearbyPlaces($p, $formatImg);
        $topBeds = $this->extractNumericCount($p, ['beds', 'bedrooms', 'bed'])
            ?? $this->extractFirstUnitCount($units, ['bedrooms', 'bedrooms_count'])
            ?? 3;
        $topBathrooms = $this->extractNumericCount($p, ['bathrooms', 'baths', 'bath', 'bathroom'])
            ?? $this->extractFirstUnitCount($units, ['bathrooms', 'bathrooms_count']);
        $topBalcony = $this->extractNumericCount($p, ['balcony', 'balconies', 'veranda', 'verandah'])
            ?? $this->extractFirstUnitCount($units, ['balcony', 'balcony_count']);

        $specifications = !empty($p['specifications']) && is_array($p['specifications'])
            ? $p['specifications']
            : $this->buildSpecifications($p, $units);

        $towers = null;

        foreach ($specifications as $specification) {
            if (isset($specification['label']) && $specification['label'] === 'Towers') {
                $towers = $specification['value'];
                break;
            }
        }

        $property = [
            'id' => (int)($p['id'] ?? 0),
            'name' => (string)($p['name'] ?? ''),
            'slug' => (string)($p['slug'] ?? ''),
            'types' => (string)$types,
            'project_sale_status' => (string)$saleStatus,
            'price_range' => (string)$price,
            'starting_price' => $startingPrice,
            'description' => $this->cleanDescription($p['description'] ?? ''),
            'location' => $locationObj,
            'community' => $communityObj,
            'images' => array_values($images),
            'floor_plan_images' => array_values($floorPlanImages),
            'building_type' => (string)($towers ?? $p['building_type'] ?? 'G+9'),
            'plot_size' => (float)($p['plot_size'] ?? 5.0),
            'block_no' => (string)($p['block_no'] ?? 'Block-C'),
            'front_road' => (string)($p['front_road'] ?? '40 Feet'),
            'total_share' => (int)($p['total_share'] ?? count($units)),
            'apartment_count' => (int)($p['apartment_count'] ?? count($units)),
            'unit_per_floor' => (int)($p['unit_per_floor'] ?? count($units)),
            'passenger_lift' => (int)($p['passenger_lift'] ?? 1),
            'cargo_lift' => (int)($p['cargo_lift'] ?? 0),
            'car_parking' => (int)($p['car_parking'] ?? 1),
            'rooftop_gardening' => (int)($p['rooftop_gardening'] ?? 1),
            'electricity_backup' => (int)($p['electricity_backup'] ?? 1),
            'convention' => (int)($p['convention'] ?? 0),
            'service_charge_per_emi' => (string)($p['service_charge_per_emi'] ?? '5,000'),
            'amenities' => array_values($amenities),
            'amenities_image' => (string)$amenitiesImage,
            'specification_image' => (string)$specificationImage,
            'get_in_touch_image' => (string)$getInTouchImage,
            'gallery_images' => array_values($galleryImages),
            'specifications' => array_values($specifications),
            'nearby_locations' => array_values($nearbyPlaces),
            'nearby_places' => array_values($nearbyPlaces),
            'handover_date' => $handoverDate,
            'expected_handover_date' => $handoverDate,
            'floor_wise_unit_meta' => array_values($units),
            'units' => array_values($units),
            'project_map_location' => (string)(!empty($p['project_map_location']) ? $p['project_map_location'] : (!empty($p['fullLocation']) ? $p['fullLocation'] : $locName)),
            'map_link' => (string)(!empty($p['map_link']) ? $p['map_link'] : (!empty($p['mapLink']) ? $p['mapLink'] : '')),
            'map_image' => (string)$mapImage,
            'latitude' => (string)($p['latitude'] ?? '23.8759'),
            'longitude' => (string)($p['longitude'] ?? '90.3795'),
            'brochure_link' => (string)$brochure,
            'share_link' => $this->buildShareLink($p),
            'video_tour_url' => (string)($p['video_tour_url'] ?? ''),
            'contact_phone' => (string)($p['contact_phone'] ?? '+8801700000000'),
            'contact_email' => (string)($p['contact_email'] ?? 'sales@thepremiumhomesltd.com'),
            'created_at' => !empty($p['created_at']) ? date('c', strtotime($p['created_at'])) : date('c'),
            'updated_at' => !empty($p['updated_at']) ? date('c', strtotime($p['updated_at'])) : date('c'),
            // Compatibility fields
            'beds' => (int)$topBeds,
            'bathrooms' => $topBathrooms,
            'balcony' => $topBalcony,
            'size' => (string)($units[0]['size'] ?? '1565 sqft'),
            'type' => (string)$types,
            'price' => (string)$price,
        ];

        return [
            'success' => true,
            'message' => 'Property loaded successfully.',
            'property' => $property,
        ];
    }

    public function index(Request $request)
    {
        $baseUrl = rtrim(env('ERP_SYSTEM_URL', env('ERP_API_URL', 'https://thepremiumhomesltd.com/TPHL-ERP')), '/');
        
        try {
            $response = \Illuminate\Support\Facades\Http::timeout(10)->get("{$baseUrl}/public/api-projects.php?action=all");
            
            if ($response->successful()) {
                $data = $response->json();
                $rawProjects = $data['projects'] ?? (is_array($data) ? $data : []);

                if (is_array($rawProjects)) {
                    // Filter out projects where is_common == 1
                    $filteredProjects = [];
                    foreach ($rawProjects as $p) {
                        $isCommon = isset($p['is_common']) ? $p['is_common'] : 0;
                        if ((string)$isCommon !== '1' && $isCommon !== true) {
                            $filteredProjects[] = $p;
                        }
                    }

                    // Priority sorting
                    usort($filteredProjects, function($a, $b) {
                        $priorityA = 0;
                        if ((stripos($a['name'] ?? '', 'bashundhara') !== false) || 
                            (isset($a['location']['name']) && stripos($a['location']['name'], 'bashundhara') !== false) || 
                            (isset($a['community']['name']) && stripos($a['community']['name'], 'bashundhara') !== false)) {
                            $priorityA = 2;
                        } elseif (strtolower(trim($a['project_sale_status'] ?? '')) === 'on sale') {
                            $priorityA = 1;
                        }

                        $priorityB = 0;
                        if ((stripos($b['name'] ?? '', 'bashundhara') !== false) || 
                            (isset($b['location']['name']) && stripos($b['location']['name'], 'bashundhara') !== false) || 
                            (isset($b['community']['name']) && stripos($b['community']['name'], 'bashundhara') !== false)) {
                            $priorityB = 2;
                        } elseif (strtolower(trim($b['project_sale_status'] ?? '')) === 'on sale') {
                            $priorityB = 1;
                        }

                        if ($priorityA !== $priorityB) {
                            return $priorityB <=> $priorityA;
                        }

                        $timeA = isset($a['created_at']) ? strtotime($a['created_at']) : (isset($a['id']) ? $a['id'] : 0);
                        $timeB = isset($b['created_at']) ? strtotime($b['created_at']) : (isset($b['id']) ? $b['id'] : 0);
                        return $timeB <=> $timeA;
                    });

                    $formattedProjects = array_map([$this, 'formatProject'], $filteredProjects);

                    return response()->json([
                        "success" => true,
                        "projects" => $formattedProjects
                    ]);
                }
            }

            return response()->json([
                "success" => true,
                "projects" => []
            ]);
        } catch (\Exception $e) {
            \Log::error("Failed to load projects: " . $e->getMessage());
            return response()->json(["success" => false, "message" => "Failed to load projects. Error: " . $e->getMessage()]);
        }
    }

    public function show($slug)
    {
        $baseUrl = rtrim(env('ERP_SYSTEM_URL', env('ERP_API_URL', 'https://thepremiumhomesltd.com/TPHL-ERP')), '/');

        try {
            $response = \Illuminate\Support\Facades\Http::timeout(10)->get("{$baseUrl}/public/api-projects.php?action=find-by-slug&slug={$slug}");
            if ($response->successful()) {
                $data = $response->json();
                
                // Safely unwrap project data
                $rawProject = $data;
                while (is_array($rawProject) && isset($rawProject['project']) && is_array($rawProject['project'])) {
                    $rawProject = $rawProject['project'];
                }
                if (is_array($rawProject) && isset($rawProject['data']) && is_array($rawProject['data'])) {
                    $rawProject = $rawProject['data'];
                }

                if (is_array($rawProject) && isset($rawProject['id'])) {
                    return response()->json($this->formatProjectSlug($rawProject));
                }
            }

            // Fallback: search in all projects
            $allResponse = \Illuminate\Support\Facades\Http::timeout(10)->get("{$baseUrl}/public/api-projects.php?action=all");
            if ($allResponse->successful()) {
                $allData = $allResponse->json();
                $projectsList = $allData['projects'] ?? (is_array($allData) ? $allData : []);
                $found = collect($projectsList)->first(function ($item) use ($slug) {
                    return isset($item['slug']) && $item['slug'] === $slug;
                });

                if ($found) {
                    return response()->json($this->formatProjectSlug($found));
                }
            }
        } catch (\Exception $e) {
            \Log::error("Failed to load project: " . $e->getMessage());
        }

        return response()->json(["success" => false, "message" => "Project not found."]);
    }

    public function getProjectById(Request $request)
    {
        $id = $request->query('id');
        if (!$id) {
            return response()->json(["success" => false, "message" => "Property ID not specified!"]);
        }

        $baseUrl = rtrim(env('ERP_SYSTEM_URL', env('ERP_API_URL', 'https://thepremiumhomesltd.com/TPHL-ERP')), '/');

        try {
            $response = \Illuminate\Support\Facades\Http::timeout(10)->get("{$baseUrl}/public/api-projects.php?action=find&id={$id}");
            
            if ($response->successful()) {
                $data = $response->json();
                $rawProject = $data;
                while (is_array($rawProject) && (isset($rawProject['property']) || isset($rawProject['project'])) && (is_array($rawProject['property'] ?? null) || is_array($rawProject['project'] ?? null))) {
                    $rawProject = $rawProject['property'] ?? $rawProject['project'];
                }
                if (is_array($rawProject) && isset($rawProject['data']) && is_array($rawProject['data'])) {
                    $rawProject = $rawProject['data'];
                }

                // If find returned only id/name/slug or is missing location/price/images, fetch from all projects list fallback
                if (!is_array($rawProject) || empty($rawProject['location']) || empty($rawProject['images'])) {
                    $allResponse = \Illuminate\Support\Facades\Http::timeout(10)->get("{$baseUrl}/public/api-projects.php?action=all");
                    if ($allResponse->successful()) {
                        $allData = $allResponse->json();
                        $projectsList = $allData['projects'] ?? (is_array($allData) ? $allData : []);
                        $foundProperty = collect($projectsList)->first(function ($item) use ($id) {
                            return isset($item['id']) && $item['id'] == $id;
                        });

                        if ($foundProperty) {
                            return response()->json($this->formatPropertyDetailById($foundProperty));
                        }
                    }
                }
                
                if (is_array($rawProject) && isset($rawProject['id'])) {
                    return response()->json($this->formatPropertyDetailById($rawProject));
                }
            }
            
            // Fallback: search in all projects
            $allResponse = \Illuminate\Support\Facades\Http::timeout(10)->get("{$baseUrl}/public/api-projects.php?action=all");
            if ($allResponse->successful()) {
                $allData = $allResponse->json();
                $projectsList = $allData['projects'] ?? (is_array($allData) ? $allData : []);
                $foundProperty = collect($projectsList)->first(function ($item) use ($id) {
                    return isset($item['id']) && $item['id'] == $id;
                });

                if ($foundProperty) {
                    return response()->json($this->formatPropertyDetailById($foundProperty));
                }
            }
        } catch (\Exception $e) {
            \Log::error("Failed to connect to ERP API: " . $e->getMessage());
            return response()->json(["success" => false, "message" => "Failed to connect to ERP API. " . $e->getMessage()]);
        }

        return response()->json(["success" => false, "message" => "Property not found!"]);
    }

    /**
     * Enrich an upstream ERP project payload (/all-projects or /single-project)
     * with starting_price, handover_date, bathrooms, balcony, floor plans, nearby places, and share_link.
     */
    private function enrichErpProjectPayload(array $item, bool $includeUnits = false): array
    {
        $baseUrl = rtrim(env('ERP_SYSTEM_URL', env('ERP_API_URL', 'https://thepremiumhomesltd.com/TPHL-ERP')), '/');
        $formatImg = function ($img) use ($baseUrl) {
            if (empty($img) || !is_string($img)) {
                return null;
            }
            if (str_starts_with($img, 'http://') || str_starts_with($img, 'https://')) {
                return $img;
            }
            return "{$baseUrl}/public/uploads/projects/" . ltrim($img, '/');
        };

        $rawUnits = [];
        if (isset($item['units']) && is_array($item['units'])) {
            $rawUnits = $item['units'];
        } elseif (!empty($item['floor_wise_unit_meta'])) {
            $meta = is_string($item['floor_wise_unit_meta'])
                ? json_decode($item['floor_wise_unit_meta'], true)
                : $item['floor_wise_unit_meta'];
            if (is_array($meta)) {
                foreach ($meta as $val) {
                    if (is_array($val)) {
                        if (isset($val['unit_name']) || isset($val['name']) || isset($val['sqft'])) {
                            $rawUnits[] = $val;
                        } else {
                            foreach ($val as $sub) {
                                if (is_array($sub)) {
                                    $rawUnits[] = $sub;
                                }
                            }
                        }
                    }
                }
            }
        }

        if ($includeUnits && !empty($item['units']) && is_array($item['units'])) {
            $enrichedUnits = [];
            foreach ($item['units'] as $u) {
                if (!is_array($u)) {
                    $enrichedUnits[] = $u;
                    continue;
                }
                $sqftVal = (int) preg_replace('/[^\d]/', '', (string) ($u['sqft'] ?? $u['size'] ?? 0));
                $bedsNum = $this->extractNumericCount($u, ['bedrooms', 'beds', 'bed', 'bedroom']);
                $bathsNum = $this->extractNumericCount($u, ['bathrooms', 'baths', 'bath', 'bathroom']);
                $balcNum = $this->extractNumericCount($u, ['balcony', 'balconies', 'veranda', 'verandah']);
                $uStartPrice = $this->extractUnitStartingPrice($u, $sqftVal);
                $uPlanImg = $this->extractFloorPlanUrl($u, $formatImg);

                $enrichedUnits[] = array_merge($u, [
                    'bedrooms' => $u['bedrooms'] ?? ($bedsNum !== null ? (string) $bedsNum : ''),
                    'bathrooms' => $u['bathrooms'] ?? ($bathsNum !== null ? (string) $bathsNum : ''),
                    'balcony' => $u['balcony'] ?? ($balcNum !== null ? (string) $balcNum : ''),
                    'bedrooms_count' => $bedsNum,
                    'bathrooms_count' => $bathsNum,
                    'balcony_count' => $balcNum,
                    'starting_price' => $uStartPrice,
                    'floor_plan_image' => $uPlanImg,
                ]);
            }
            $item['units'] = $enrichedUnits;
            $rawUnits = $enrichedUnits;
        }

        $handoverDate = $this->normalizeHandoverDate($item);
        $startingPrice = $this->extractProjectStartingPrice($item, $rawUnits);
        $beds = $this->extractNumericCount($item, ['beds', 'bedrooms', 'bed'])
            ?? $this->extractFirstUnitCount($rawUnits, ['bedrooms', 'beds', 'bedrooms_count']);
        $bathrooms = $this->extractNumericCount($item, ['bathrooms', 'baths', 'bath', 'bathroom'])
            ?? $this->extractFirstUnitCount($rawUnits, ['bathrooms', 'baths', 'bathrooms_count']);
        $balcony = $this->extractNumericCount($item, ['balcony', 'balconies', 'veranda', 'verandah'])
            ?? $this->extractFirstUnitCount($rawUnits, ['balcony', 'balconies', 'balcony_count']);

        $item['starting_price'] = $startingPrice;
        $item['handover_date'] = $handoverDate;
        $item['expected_handover_date'] = $handoverDate;
        $item['beds'] = $beds;
        $item['bathrooms'] = $bathrooms;
        $item['balcony'] = $balcony;
        $item['share_link'] = $this->buildShareLink($item);

        if ($includeUnits) {
            $item['floor_plan_images'] = $this->extractFloorPlanImages($item, $rawUnits, $formatImg);
            $item['gallery_images'] = $this->extractGalleryImages($item, $formatImg);
            $item['amenities_image'] = !empty($item['amenities_image']) ? $formatImg($item['amenities_image']) : (!empty($item['amenitiesImage']) ? $formatImg($item['amenitiesImage']) : '');
            $item['specification_image'] = !empty($item['specification_image']) ? $formatImg($item['specification_image']) : (!empty($item['specificationImage']) ? $formatImg($item['specificationImage']) : '');
            $item['get_in_touch_image'] = !empty($item['get_in_touch_image']) ? $formatImg($item['get_in_touch_image']) : (!empty($item['getInTouchImage']) ? $formatImg($item['getInTouchImage']) : '');
            $nearby = $this->extractNearbyPlaces($item, $formatImg);
            $item['nearby_locations'] = $nearby;
            $item['nearby_places'] = $nearby;
        }

        return $item;
    }

    /**
     * GET /api/all-projects — Proxies ERP api-all-projects.php with normalized missing fields.
     */
    public function getAllProjectsProxy(Request $request)
    {
        $baseUrl = rtrim(env('ERP_SYSTEM_URL', env('ERP_API_URL', 'https://thepremiumhomesltd.com/TPHL-ERP')), '/');
        $response = \Illuminate\Support\Facades\Http::timeout(10)->get("{$baseUrl}/api-all-projects.php", $request->query());
        $payload = $response->json();

        if (is_array($payload) && isset($payload['data']) && is_array($payload['data'])) {
            $payload['data'] = array_map(
                fn ($p) => is_array($p) ? $this->enrichErpProjectPayload($p, false) : $p,
                $payload['data']
            );
        }

        return response()->json($payload ?? ['success' => false, 'message' => 'Failed to load projects.'], $response->status());
    }

    /**
     * GET /api/single-project — Proxies ERP api-single-project.php with normalized missing fields.
     */
    public function getSingleProjectProxy(Request $request)
    {
        $baseUrl = rtrim(env('ERP_SYSTEM_URL', env('ERP_API_URL', 'https://thepremiumhomesltd.com/TPHL-ERP')), '/');
        $response = \Illuminate\Support\Facades\Http::timeout(10)->get("{$baseUrl}/api-single-project.php", $request->query());
        $payload = $response->json();

        if (is_array($payload) && isset($payload['data']) && is_array($payload['data'])) {
            $payload['data'] = $this->enrichErpProjectPayload($payload['data'], true);
        }

        return response()->json($payload ?? ['success' => false, 'message' => 'Failed to load project.'], $response->status());
    }
}


