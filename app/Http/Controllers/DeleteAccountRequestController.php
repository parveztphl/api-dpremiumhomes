<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class DeleteAccountRequestController extends Controller
{
    public function index()
    {
        $requests = \App\Models\DeleteAccountRequest::orderBy('created_at', 'desc')->get();
        
        // We will fetch user details from user.json
        $path = storage_path('app/json/user.json');
        $users = [];
        if (\Illuminate\Support\Facades\File::exists($path)) {
            $content = \Illuminate\Support\Facades\File::get($path);
            $decoded = json_decode($content, true);
            $users = $decoded['users'] ?? [];
        }

        $requestsWithUsers = $requests->map(function($request) use ($users) {
            $user = collect($users)->firstWhere('id', $request->user_id);
            return [
                'id' => $request->id,
                'user_id' => $request->user_id,
                'status' => $request->status,
                'created_at' => $request->created_at,
                'user' => $user ? [
                    'name' => $user['name'] ?? null,
                    'email' => $user['email'] ?? null,
                    'phone' => $user['phone'] ?? null,
                ] : null
            ];
        });

        return response()->json(['success' => true, 'requests' => $requestsWithUsers]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'userId' => 'required|integer'
        ]);

        \App\Models\DeleteAccountRequest::create([
            'user_id' => $validated['userId'],
            'status' => 'pending'
        ]);

        return response()->json(['success' => true, 'message' => 'Delete request submitted successfully'], 201);
    }

    public function destroy($id)
    {
        $deleteRequest = \App\Models\DeleteAccountRequest::find($id);
        if ($deleteRequest) {
            $deleteRequest->delete();
            return response()->json(['success' => true, 'message' => 'Request deleted successfully']);
        }
        return response()->json(['success' => false, 'message' => 'Request not found'], 404);
    }
}
