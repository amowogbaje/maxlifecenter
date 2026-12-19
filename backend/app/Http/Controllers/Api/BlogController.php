<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BlogResource;
use App\Http\Resources\CategoryResource;
use App\Models\Blog;
use App\Models\Category;
use Illuminate\Http\Request;

class BlogController extends Controller
{
    /** Read the ?limit query param safely (1..50). */
    private function limit(Request $request, int $default): int
    {
        return max(1, min(50, (int) $request->query('limit', $default)));
    }

    /** Published posts with the relations the resource needs. */
    private function posts()
    {
        return Blog::published()->with(['categories', 'admin']);
    }

    // List posts, optionally filtered by ?category=slug and ?featured=1
    public function index(Request $request)
    {
        $query = $this->posts();

        if ($request->filled('category')) {
            $slug = (string) $request->query('category');
            $query->whereHas('categories', fn ($q) => $q->where('categories.slug', $slug));
        }

        if ($request->boolean('featured')) {
            $query->where('featured', true);
        }

        $posts = $query->latest()->take($this->limit($request, 10))->get();

        return response()->json(BlogResource::collection($posts));
    }

    // Search posts. Accepts ?query= (what the frontend sends) or ?q=
    public function search(Request $request)
    {
        $term = trim((string) ($request->query('query') ?? $request->query('q', '')));

        if ($term === '') {
            return response()->json([]);
        }

        // Escape LIKE wildcards typed by the visitor.
        $like = '%' . addcslashes($term, '\\%_') . '%';

        $posts = $this->posts()
            ->where(function ($q) use ($like) {
                $q->where('title', 'like', $like)
                    ->orWhere('body', 'like', $like);
            })
            ->latest()
            ->take($this->limit($request, 10))
            ->get();

        return response()->json(BlogResource::collection($posts));
    }

    // Single post by slug
    public function show(string $slug)
    {
        $post = $this->posts()->where('slug', $slug)->first();

        if (! $post) {
            return response()->json(['message' => 'Post not found.'], 404);
        }

        return response()->json(new BlogResource($post));
    }

    // Related posts (same category), published only
    public function related(Request $request, int $id)
    {
        $post = Blog::published()->with('categories')->find($id);

        if (! $post) {
            return response()->json(['message' => 'Post not found.'], 404);
        }

        $categoryIds = $post->categories->pluck('id');

        if ($categoryIds->isEmpty()) {
            return response()->json([]);
        }

        $related = $this->posts()
            ->whereHas('categories', fn ($q) => $q->whereIn('categories.id', $categoryIds))
            ->where('blogs.id', '!=', $id)
            ->latest()
            ->take($this->limit($request, 3))
            ->get();

        return response()->json(BlogResource::collection($related));
    }

    // A single category by slug (404 if unknown)
    public function category(string $slug)
    {
        $category = Category::where('slug', $slug)->first();

        if (! $category) {
            return response()->json(['message' => 'Category not found.'], 404);
        }

        return response()->json(new CategoryResource($category));
    }

    // Published posts in a category
    public function postsByCategory(Request $request, string $slug)
    {
        $category = Category::where('slug', $slug)->first();

        if (! $category) {
            return response()->json(['message' => 'Category not found.'], 404);
        }

        $posts = $this->posts()
            ->whereHas('categories', fn ($q) => $q->where('categories.id', $category->id))
            ->latest()
            ->take($this->limit($request, 10))
            ->get();

        return response()->json(BlogResource::collection($posts));
    }

    public function allSlugs()
    {
        return response()->json(Blog::published()->pluck('slug'));
    }

    public function allCategorySlugs()
    {
        return response()->json(Category::pluck('slug'));
    }
}
