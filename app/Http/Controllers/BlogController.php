<?php

namespace App\Http\Controllers;

use App\Models\Blog;
use Illuminate\Http\Request;

class BlogController extends Controller
{
    /**
     * Legacy action-based handler: /blogs.php?action=...
     */
    public function handleAction(Request $request)
    {
        $action = $request->query('action', '');

        switch ($action) {
            case 'get-all-blogs':
                return $this->index();

            case 'get-blog-by-id':
                $id = $request->query('id');
                if (!$id) {
                    return response()->json(["success" => false, "message" => "Blog ID not specified!"]);
                }
                return $this->show($id);

            case 'get-blog-by-slug':
                $slug = $request->query('slug', '');
                if (!$slug) {
                    return response()->json(["success" => false, "message" => "Blog slug not specified!"]);
                }
                return $this->show($slug);

            default:
                return response()->json(["success" => false, "message" => "Invalid action specified!"]);
        }
    }

    /**
     * Ensure image URL is always a fully-qualified URL.
     * Old DB records store paths like /assets/blogs/foo.jpg — prepend APP_URL.
     * New uploads via UploadController already store full http:// URLs.
     */
    private function resolveImageUrl(?string $image): string
    {
        if (empty($image)) return '';
        if (str_starts_with($image, 'http://') || str_starts_with($image, 'https://')) {
            return $image;
        }
        return rtrim(config('app.url'), '/') . '/' . ltrim($image, '/');
    }

    private function transformBlog($blog)
    {
        $data = is_array($blog) ? $blog : $blog->toArray();
        $data['image'] = $this->resolveImageUrl($data['image'] ?? '');
        return $data;
    }

    public function index()
    {
        $blogs = Blog::all()->map(fn($b) => $this->transformBlog($b));
        return response()->json([
            "success" => true,
            "message" => "All blogs loaded successfully.",
            "blogs" => $blogs
        ]);
    }

    public function show($slugOrId)
    {
        $slugOrId = trim($slugOrId);

        // Try exact slug match
        $blog = Blog::where('slug', $slugOrId)->first();

        // Try with TRIM (handles trailing whitespace in DB)
        if (!$blog) {
            $blog = Blog::whereRaw("TRIM(slug) = ?", [$slugOrId])->first();
        }

        // Try by ID
        if (!$blog && is_numeric($slugOrId)) {
            $blog = Blog::find($slugOrId);
        }

        if (!$blog) {
            return response()->json(["success" => false, "message" => "Blog not found!"], 404);
        }

        return response()->json([
            "success" => true,
            "message" => "Blog loaded successfully.",
            "blog" => $this->transformBlog($blog)
        ]);
    }

    public function store(Request $request)
    {
        $blog = Blog::create($request->all());
        return response()->json(["success" => true, "blog" => $blog], 201);
    }

    public function update(Request $request, $id)
    {
        $blog = Blog::find($id);
        if (!$blog) return response()->json(["success" => false, "message" => "Not found"], 404);
        $blog->update($request->all());
        return response()->json(["success" => true, "blog" => $blog]);
    }

    public function destroy($id)
    {
        $blog = Blog::find($id);
        if (!$blog) return response()->json(["success" => false, "message" => "Not found"], 404);
        $blog->delete();
        return response()->json(["success" => true]);
    }
}
