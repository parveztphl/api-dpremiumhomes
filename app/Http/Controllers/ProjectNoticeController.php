<?php

namespace App\Http\Controllers;

use App\Models\ProjectNotice;
use App\Models\ProjectNoticeView;
use App\Models\ProjectNoticeReaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ProjectNoticeController extends Controller
{
    /**
     * GET /projects/{projectId}/notices
     * GET /api/project-notices
     */
    public function index(Request $request, $projectId = null)
    {
        try {
            // URL প্যারামিটার না থাকলে Query string থেকে project_id নেওয়া
            $projectId = $projectId ?? $request->query('project_id') ?? $request->query('projectId') ?? $request->input('project_id');
            $userId = $request->query('user_id') ?? $request->query('userId');

            $query = ProjectNotice::withCount([
                'views',
                'reactions as likes_count' => function ($q) {
                    $q->where('reaction_type', 'like');
                },
                'reactions as loves_count' => function ($q) {
                    $q->where('reaction_type', 'love');
                },
                'reactions as claps_count' => function ($q) {
                    $q->where('reaction_type', 'clap');
                },
            ]);

            // যদি projectId থাকে তবে ফিল্টার হবে, না থাকলে অ্যাডমিন প্যানেলে সব নোটিশ আসবে
            if (!empty($projectId)) {
                $query->where('project_id', $projectId);
            }

            $notices = $query->orderByDesc('is_pinned')->orderByDesc('created_at')->get();

            if ($userId) {
                $userReactions = ProjectNoticeReaction::whereIn('project_notice_id', $notices->pluck('id'))
                    ->where('user_id', (string) $userId)
                    ->pluck('reaction_type', 'project_notice_id');

                $notices->each(function ($notice) use ($userReactions) {
                    $notice->user_reaction = $userReactions->get($notice->id, null);
                });
            } else {
                $notices->each(function ($notice) {
                    $notice->user_reaction = null;
                });
            }

            return response()->json([
                'success' => true,
                'notices' => $notices,
                'data'    => $notices
            ]);
        } catch (\Throwable $e) {
            Log::error('ProjectNoticeController index error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch notices: ' . $e->getMessage(),
                'notices' => []
            ], 500);
        }
    }

    /**
     * POST /projects/notices
     */
    public function store(Request $request)
    {
        $request->validate([
            'project_id'  => 'required|integer',
            'title'       => 'nullable|string|max:255',
            'description' => 'required|string',
            'image'       => 'nullable|image|max:5120',
            'is_pinned'   => 'nullable|boolean',
            'author_name' => 'nullable|string|max:255',
            'author'      => 'nullable|string|max:255',
            'author_role' => 'nullable|string|max:100',
        ]);

        $imagePath = null;
        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/project_notices'), $filename);
            $imagePath = '/uploads/project_notices/' . $filename;
        }

        $authorName = trim((string) (
            $request->input('author_name')
            ?? (is_string($request->input('author')) ? $request->input('author') : null)
            ?? $request->user()?->name
            ?? ''
        )) ?: 'The Premium Homes Management';

        $authorRole = trim((string) ($request->input('author_role') ?? '')) ?: null;

        $notice = ProjectNotice::create([
            'project_id'  => $request->project_id,
            'title'       => $request->title,
            'description' => $request->description,
            'image'       => $imagePath,
            'is_pinned'   => $request->boolean('is_pinned', false),
            'author_name' => $authorName,
            'author_role' => $authorRole,
        ]);

        // 🔥 Safe Push Notification Trigger (যেকোনো PHP ভার্সন সাপোর্টেড)
        try {
            $projectName = 'Project Announcement';
            $projectImage = $imagePath ? $imagePath : '';

            // Safe Project Check without direct dependency
            if (class_exists('\\App\\Models\\Project')) {
                try {
                    $project = \App\Models\Project::find($notice->project_id);
                    if ($project) {
                        $projectName = !empty($project->name) ? $project->name : $projectName;
                        if (empty($projectImage) && !empty($project->image)) {
                            $projectImage = $project->image;
                        }
                    }
                } catch (\Throwable $ignored) {}
            }

            $noticeTitle = !empty($notice->title) ? $notice->title : "New Notice from " . $projectName;
            $noticeBody  = !empty($notice->description) ? $notice->description : 'New announcement posted.';

            // Safe call to FcmService
            if (class_exists('\\App\\Services\\FcmService') && method_exists('\\App\\Services\\FcmService', 'notifyProjectNotice')) {
                \App\Services\FcmService::notifyProjectNotice(
                    $notice->project_id,
                    $projectName,
                    $noticeTitle,
                    $noticeBody,
                    $projectImage
                );
            }
        } catch (\Throwable $e) {
            Log::error('Project Notice Push Notification Failed: ' . $e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => 'Notice created successfully',
            'notice'  => $notice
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

    public function togglePin(Request $request, $id)
    {
        $notice = ProjectNotice::find($id);
        if (!$notice) {
            return response()->json(['success' => false, 'message' => 'Notice not found'], 404);
        }

        $notice->is_pinned = $request->has('is_pinned')
            ? $request->boolean('is_pinned')
            : !$notice->is_pinned;
        $notice->save();

        return response()->json([
            'success'   => true,
            'message'   => $notice->is_pinned ? 'Notice pinned successfully.' : 'Notice unpinned successfully.',
            'is_pinned' => (bool) $notice->is_pinned,
            'notice'    => $notice,
        ]);
    }

    public function recordView(Request $request, $id)
    {
        $notice = ProjectNotice::find($id);
        if (!$notice) {
            return response()->json(['success' => false, 'message' => 'Notice not found'], 404);
        }

        $userId = $request->input('userId') ?? $request->input('userid');
        $ipAddress = $userId ? null : $request->ip();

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
                'user_id'           => $userId,
                'ip_address'        => $ipAddress
            ]);
        }

        return response()->json([
            'success'     => true,
            'views_count' => $notice->views()->count()
        ]);
    }

    public function react(Request $request, $id)
    {
        $request->validate([
            'user_id'       => 'required|string|max:100',
            'reaction_type' => 'required|in:like,love,clap',
        ]);

        $notice = ProjectNotice::find($id);
        if (!$notice) {
            return response()->json(['success' => false, 'message' => 'Notice not found'], 404);
        }

        $userId = (string) ($request->input('user_id') ?? $request->input('userId'));
        $reactionType = $request->input('reaction_type');

        $reaction = ProjectNoticeReaction::where('project_notice_id', $id)
            ->where('user_id', $userId)
            ->first();

        $action = 'added';
        if ($reaction) {
            if ($reaction->reaction_type === $reactionType) {
                $reaction->delete();
                $action = 'removed';
                $currentUserReaction = null;
            } else {
                $reaction->update(['reaction_type' => $reactionType]);
                $action = 'changed';
                $currentUserReaction = $reactionType;
            }
        } else {
            ProjectNoticeReaction::create([
                'project_notice_id' => $id,
                'user_id'           => $userId,
                'reaction_type'     => $reactionType,
            ]);
            $currentUserReaction = $reactionType;
        }

        $counts = [
            'likes_count' => ProjectNoticeReaction::where('project_notice_id', $id)->where('reaction_type', 'like')->count(),
            'loves_count' => ProjectNoticeReaction::where('project_notice_id', $id)->where('reaction_type', 'love')->count(),
            'claps_count' => ProjectNoticeReaction::where('project_notice_id', $id)->where('reaction_type', 'clap')->count(),
        ];

        return response()->json([
            'success'       => true,
            'action'        => $action,
            'user_reaction' => $currentUserReaction,
            'counts'        => $counts,
        ]);
    }
}