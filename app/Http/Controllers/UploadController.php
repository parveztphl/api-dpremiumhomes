<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class UploadController extends Controller
{
    public function upload(Request $request)
    {
        if ($request->hasFile('file') && !$request->file('file')->isValid()) {
            \Log::error('File upload invalid error code: ' . $request->file('file')->getError());
        }

        $request->validate([
            'file' => 'required|file|mimes:jpeg,png,jpg,gif,svg,webp,mp4,mov,avi,mkv,webm|max:102400', // 100MB max
            'folder' => 'nullable|string'
        ]);

        $file = $request->file('file');
        $folder = $request->input('folder', 'premium-homes');

        $mime = $file->getMimeType();
        $resourceType = str_starts_with($mime, 'video/') ? 'video' : 'image';

        // Images and Slider videos upload directly to Laravel storage
        if ($resourceType === 'image' || $folder === 'slider') {
            try {
                $path = $file->store($folder, 'public');
                return response()->json([
                    'success' => true,
                    'url' => asset('storage/' . $path),
                    'resource_type' => $resourceType
                ]);
            } catch (\Exception $e) {
                return response()->json([
                    'success' => false,
                    'message' => 'Upload error: ' . $e->getMessage()
                ], 500);
            }
        }

        // Videos upload to Cloudinary
        $cloudName = env('CLOUDINARY_CLOUD_NAME');
        $apiKey = env('CLOUDINARY_API_KEY');
        $apiSecret = env('CLOUDINARY_API_SECRET');

        if (!$cloudName || !$apiKey || !$apiSecret) {
            return response()->json(['success' => false, 'message' => 'Cloudinary credentials missing'], 500);
        }

        $timestamp = time();

        $paramsToSign = [
            'folder' => $folder,
            'timestamp' => $timestamp,
        ];
        ksort($paramsToSign);

        $signatureString = '';
        foreach ($paramsToSign as $key => $value) {
            $signatureString .= ($signatureString ? '&' : '') . "{$key}={$value}";
        }
        $signatureString .= $apiSecret;
        $signature = sha1($signatureString);

        $url = "https://api.cloudinary.com/v1_1/{$cloudName}/{$resourceType}/upload";

        try {
            $response = Http::attach(
                'file', file_get_contents($file->getRealPath()), $file->getClientOriginalName()
            )->post($url, [
                'api_key' => $apiKey,
                'timestamp' => $timestamp,
                'signature' => $signature,
                'folder' => $folder,
            ]);

            if ($response->successful()) {
                $data = $response->json();
                return response()->json([
                    'success' => true,
                    'url' => $data['secure_url'],
                    'resource_type' => $resourceType
                ]);
            }

            \Log::error('Cloudinary API error', ['response' => $response->json(), 'status' => $response->status()]);

            return response()->json([
                'success' => false,
                'message' => 'Cloudinary API error',
                'error' => $response->json()
            ], 400);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Upload error: ' . $e->getMessage()
            ], 500);
        }
    }
}
