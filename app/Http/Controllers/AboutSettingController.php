<?php

namespace App\Http\Controllers;

use App\Models\AboutSetting;
use App\Models\Partner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AboutSettingController extends Controller
{
    private function getBaseUrl()
    {
        $baseUrl = rtrim(config('app.url'), '/');
        // Force HTTPS in production if .env has http:// by mistake
        if (str_contains(request()->getHost(), 'dpremiumhomes.com') || request()->secure()) {
            $baseUrl = str_replace('http://', 'https://', $baseUrl);
        }
        return $baseUrl;
    }

    public function index()
    {
        $settings = AboutSetting::first() ?? AboutSetting::create([
            'stats_clients' => '1200+',
            'stats_rating' => '4.9/5',
            'stats_satisfaction' => '98%',
            'stats_projects' => '52+'
        ]);

        if (!empty($settings->hero_image) && strpos($settings->hero_image, 'http') !== 0) {
            $settings->hero_image = $this->getBaseUrl() . '/' . ltrim($settings->hero_image, '/');
        }

        $partners = Partner::orderBy('order', 'asc')->get();
        $partners->transform(function ($partner) {
            if (!empty($partner->image_path) && strpos($partner->image_path, 'http') !== 0) {
                $partner->image_path = $this->getBaseUrl() . '/' . ltrim($partner->image_path, '/');
            }
            return $partner;
        });

        return response()->json([
            'settings' => $settings,
            'partners' => $partners
        ]);
    }

    public function update(Request $request)
    {
        $settings = AboutSetting::first() ?? new AboutSetting();

        if ($request->has('stats_clients')) $settings->stats_clients = $request->stats_clients;
        if ($request->has('stats_rating')) $settings->stats_rating = $request->stats_rating;
        if ($request->has('stats_satisfaction')) $settings->stats_satisfaction = $request->stats_satisfaction;
        if ($request->has('stats_projects')) $settings->stats_projects = $request->stats_projects;

        if ($request->hasFile('hero_image')) {
            if ($settings->hero_image && file_exists(public_path($settings->hero_image))) {
                @unlink(public_path($settings->hero_image));
            }
            $file = $request->file('hero_image');
            $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/about'), $filename);
            $settings->hero_image = '/uploads/about/' . $filename;
        }

        $settings->save();

        // Handle partners
        // Let's expect 'partners_delete' as an array of IDs to remove
        if ($request->has('partners_delete')) {
            $ids = json_decode($request->partners_delete, true) ?? [];
            foreach ($ids as $id) {
                $partner = Partner::find($id);
                if ($partner) {
                    if (file_exists(public_path($partner->image_path))) {
                        @unlink(public_path($partner->image_path));
                    }
                    $partner->delete();
                }
            }
        }

        // Handle new partners
        if ($request->hasFile('new_partners')) {
            foreach ($request->file('new_partners') as $file) {
                $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $file->move(public_path('uploads/partners'), $filename);
                Partner::create([
                    'image_path' => '/uploads/partners/' . $filename,
                    'order' => Partner::max('order') + 1
                ]);
            }
        }
        
        // Handle replacing existing partner images
        if ($request->hasFile('replace_partners')) {
            foreach ($request->file('replace_partners') as $id => $file) {
                $partner = Partner::find($id);
                if ($partner) {
                    if (file_exists(public_path($partner->image_path))) {
                        @unlink(public_path($partner->image_path));
                    }
                    $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                    $file->move(public_path('uploads/partners'), $filename);
                    $partner->image_path = '/uploads/partners/' . $filename;
                    $partner->save();
                }
            }
        }

        if (!empty($settings->hero_image) && strpos($settings->hero_image, 'http') !== 0) {
            $settings->hero_image = $this->getBaseUrl() . '/' . ltrim($settings->hero_image, '/');
        }

        $partners = Partner::orderBy('order', 'asc')->get();
        $partners->transform(function ($partner) {
            if (!empty($partner->image_path) && strpos($partner->image_path, 'http') !== 0) {
                $partner->image_path = $this->getBaseUrl() . '/' . ltrim($partner->image_path, '/');
            }
            return $partner;
        });

        return response()->json([
            'message' => 'Settings updated successfully',
            'settings' => $settings,
            'partners' => $partners
        ]);
    }
}
