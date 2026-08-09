<?php

namespace App\Http\Controllers;

use App\Models\ProjectNotice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

use App\Models\ProjectNoticeView;

class ProjectNoticeController extends Controller
{
    public function index($projectId)
    {
        $notices = ProjectNotice::withCount('views')
            ->where('project_id', $projectId)
            ->orderBy('created_at', 'asc')
            ->get();
        
        return response()->json([
            'success' => true,
            'notices' => $notices
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'project_id' => 'required|integer',
            'title' => 'nullable|string|max:255',
            'description' => 'required|string',
            'image' => 'nullable|image|max:5120'
        ]);

        $imagePath = null;
        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/project_notices'), $filename);
            $imagePath = '/uploads/project_notices/' . $filename;
        }

        $notice = ProjectNotice::create([
            'project_id' => $request->project_id,
            'title' => $request->title,
            'description' => $request->description,
            'image' => $imagePath
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Notice created successfully',
            'notice' => $notice
        ], 201);
    }

    public function destroy($id)
    {
        $notice = ProjectNotice::find($id);
        if (!$notice) {
            return response()->json(['success' => false, 'message' => 'Notice not found'], 404);
        }

        if ($notice->image) {
            $fullPath = public_path(ltrim($notice->image, '/'));
            if (file_exists($fullPath)) {
                @unlink($fullPath);
            }
        }

        $notice->delete();

        return response()->json(['success' => true, 'message' => 'Notice deleted successfully']);
    }

    public function recordView(Request $request, $id)
    {
        $notice = ProjectNotice::find($id);
        if (!$notice) {
            return response()->json(['success' => false, 'message' => 'Notice not found'], 404);
        }

        $userId = $request->input('userId') ?? $request->input('userid');
        $ipAddress = $userId ? null : $request->ip();

        // Check if a view by this user or IP already exists
        $existingView = ProjectNoticeView::where('project_notice_id', $id)
            ->where(function ($query) use ($userId, $ipAddress) {
                if ($userId) {
                    $query->where('user_id', $userId);
                } else {
                    $query->where('ip_address', $ipAddress);
                }
            })->first();

        if (!$existingView) {
            ProjectNoticeView::create([
                'project_notice_id' => $id,
                'user_id' => $userId,
                'ip_address' => $ipAddress
            ]);
        }

        return response()->json([
            'success' => true,
            'views_count' => $notice->views()->count()
        ]);
    }
}
