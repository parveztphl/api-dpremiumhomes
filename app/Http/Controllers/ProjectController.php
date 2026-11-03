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

        // Extract size
        $firstSqft = null;
        if (!empty($p['floor_wise_unit_meta'])) {
            $meta = is_string($p['floor_wise_unit_meta']) 
                ? json_decode($p['floor_wise_unit_meta'], true) 
                : $p['floor_wise_unit_meta'];

            if (is_array($meta)) {
                foreach ($meta as $floorType => $floorUnits) {
                    if (is_array($floorUnits)) {
                        foreach ($floorUnits as $u) {
                            $uSqft = $u['sqft'] ?? $u['size'] ?? null;
                            if ($uSqft && !$firstSqft) {
                                $firstSqft = $uSqft;
                                break 2;
                            }
                        }
                    }
                }
            }
        }

        // Beds
        $beds = $p['beds'] ?? null;
        if ($beds === null) {
            $beds = (int)($p['unit_per_floor'] ?? $p['apartment_count'] ?? 2);
            if ($beds <= 0) $beds = 2;
        }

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

        // Type, Price, Status
        $type = $p['type'] ?? $p['types'] ?? $p['building_type'] ?? 'Pre Construction';
        $price = $p['price'] ?? $p['price_range'] ?? '42.00 Lakh';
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
            'size' => (string)$size,
            'type' => (string)$type,
            'price' => (string)$price,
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
        $beds = isset($u['bedrooms']) && $u['bedrooms'] !== '' && $u['bedrooms'] !== null ? (string)$u['bedrooms'] : '';
        $baths = isset($u['bathrooms']) && $u['bathrooms'] !== '' && $u['bathrooms'] !== null ? (string)$u['bathrooms'] : '';
        $balc = isset($u['balcony']) && $u['balcony'] !== '' && $u['balcony'] !== null ? (string)$u['balcony'] : '';

        $planImg = !empty($u['floor_plan_image']) ? $formatImg($u['floor_plan_image']) : (!empty($u['image']) ? $formatImg($u['image']) : $mainImage);

        return [
            'id' => (int)($u['id'] ?? $id),
            'name' => (string)$displayName,
            'unit_name' => (string)($u['unit_name'] ?? $displayName),
            'flatNo' => (string)$displayName,
            'size' => number_format($numSqft) . " sqft",
            'sqft' => (int)$numSqft,
            'bedrooms' => $beds,
            'bathrooms' => $baths,
            'balcony' => $balc,
            'status' => (string)($u['status'] ?? 'Available'),
            'price' => (string)($u['price'] ?? ''),
            'facing' => (string)($u['facing'] ?? 'South-East'),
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
                if (count($subNames) > 1 && !preg_match('/^unit/i', $rawName)) {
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
        $unit_per_floor = $p['unitPerFloor'];

        $building_face      = (string)($p['buildingFace'] ?? '');
        $suite_sizes        = (string)($p['suiteSizes'] ?? '');
        $hotel_operation    = (string)($p['hotelOperation'] ?? '');
        $construction_start = (string)($p['constructionStart'] ?? '');
        $handover           = (string)($p['handover'] ?? '');
        $delivery           = (string)($p['delivery'] ?? '');


        $mapImage = !empty($p['mapImage']) ? $formatImg($p['mapImage']) : "";
        $brochure = !empty($p['brochureLink']) ? (str_starts_with($p['brochureLink'], 'http') ? $p['brochureLink'] : "{$baseUrl}/public/uploads/brochures/" . ltrim($p['brochureLink'], '/')) : '';

        $price = $p['price_range'] ?? $p['price'] ?? '50 Lac - 1.2 Crore BDT';
        $types = $p['types'] ?? $p['type'] ?? 'Single Project / Luxury Residential';
        $saleStatus = $p['project_sale_status'] ?? $p['status'] ?? 'On Sale';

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
            'description' => $this->cleanDescription($p['description'] ?? ''),
            'location' => $locationObj,
            'community' => $communityObj,
            'images' => array_values($images),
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
            'specifications' => array_values($specifications),
            'building_face' =>$building_face,
            'suite_sizes'=>$suite_sizes,
            'hotel_operation' =>$hotel_operation,
            'construction_start'=>$construction_start,
            'handover'=>$handover,
            'delivery'=>$delivery,
            'floor_wise_unit_meta' => array_values($units),
            'units' => array_values($units),
            'project_map_location' => (string)($p['project_map_location'] ?? 'https://maps.google.com/?q=23.8759,90.3795'),
            'map_link' => (string)($p['map_link'] ?? $p['project_map_location'] ?? 'https://maps.google.com/?q=23.8759,90.3795'),
            'map_image' => (string)$mapImage,
            'latitude' => (string)($p['latitude'] ?? '23.8759'),
            'longitude' => (string)($p['longitude'] ?? '90.3795'),
            'brochure_link' => (string)$brochure,
            'video_tour_url' => (string)($p['video_tour_url'] ?? ''),
            'contact_phone' => (string)($p['contact_phone'] ?? '+8801700000000'),
            'contact_email' => (string)($p['contact_email'] ?? 'sales@thepremiumhomesltd.com'),
            'created_at' => !empty($p['created_at']) ? date('c', strtotime($p['created_at'])) : date('c'),
            'updated_at' => !empty($p['updated_at']) ? date('c', strtotime($p['updated_at'])) : date('c'),
            // Compatibility fields
            'beds' => (int)($p['beds'] ?? ($units[0]['bedrooms'] ?? 3)),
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

        $price = $p['price_range'] ?? $p['price'] ?? '50 Lac - 1.2 Crore BDT';
        $types = $p['types'] ?? $p['type'] ?? 'Single Project / Luxury Residential';
        $saleStatus = $p['project_sale_status'] ?? $p['status'] ?? 'On Sale';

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
            'description' => $this->cleanDescription($p['description'] ?? ''),
            'location' => $locationObj,
            'community' => $communityObj,
            'images' => array_values($images),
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
            'specifications' => array_values($specifications),
            'floor_wise_unit_meta' => array_values($units),
            'units' => array_values($units),
            'project_map_location' => (string)($p['project_map_location'] ?? 'https://maps.google.com/?q=23.8759,90.3795'),
            'map_link' => (string)($p['map_link'] ?? $p['project_map_location'] ?? 'https://maps.google.com/?q=23.8759,90.3795'),
            'map_image' => (string)$mapImage,
            'latitude' => (string)($p['latitude'] ?? '23.8759'),
            'longitude' => (string)($p['longitude'] ?? '90.3795'),
            'brochure_link' => (string)$brochure,
            'video_tour_url' => (string)($p['video_tour_url'] ?? ''),
            'contact_phone' => (string)($p['contact_phone'] ?? '+8801700000000'),
            'contact_email' => (string)($p['contact_email'] ?? 'sales@thepremiumhomesltd.com'),
            'created_at' => !empty($p['created_at']) ? date('c', strtotime($p['created_at'])) : date('c'),
            'updated_at' => !empty($p['updated_at']) ? date('c', strtotime($p['updated_at'])) : date('c'),
            // Compatibility fields
            'beds' => (int)($p['beds'] ?? ($units[0]['bedrooms'] ?? 3)),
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
}


