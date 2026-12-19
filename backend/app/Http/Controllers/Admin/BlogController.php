<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\Slugger;
use App\Http\Controllers\Controller;
use App\Models\Blog;
use App\Models\Category;
use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class BlogController extends Controller
{
    public function __construct(protected AuditLogService $auditLog)
    {
    }

    public function index(Request $request)
    {
        $query = Blog::query()->latest();

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('body', 'like', "%{$search}%");
            });
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $blogs = $query->paginate(9)->withQueryString();
        $blogs->getCollection()->transform(function ($blog) {
            $blog->image = $blog->image ? asset($blog->image) : null;

            return $blog;
        });

        return view('admin.blogs.index', [
            'page_title' => 'Blog Posts',
            'blogs'      => $blogs,
        ]);
    }

    public function create()
    {
        return view('admin.blogs.create', ['page_title' => 'Create a Blog']);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title'        => ['required', 'string', 'max:191'],
            'body'         => ['required', 'json'],
            'image'        => ['nullable', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:2040'],
            'status'       => ['required', 'in:draft,published'],
            'categories'   => ['nullable', 'array'],
            'categories.*' => ['string', 'max:191'],
        ]);

        try {
            $imagePath = $request->hasFile('image')
                ? $this->uploadAFile($request->file('image'), 'thumbnail')
                : null;

            $blog = Blog::create([
                'admin_id' => auth('admin')->id(),
                'title'    => $validated['title'],
                'slug'     => Slugger::slug($validated['title'], Blog::class),
                'body'     => json_decode($validated['body'], true),
                'image'    => $imagePath,
                'status'   => $validated['status'],
            ]);

            $blog->categories()->sync($this->resolveCategoryIds($validated['categories'] ?? []));

            $this->auditLog->log(
                'create_blog',
                $blog,
                ['new' => $blog->toArray()],
                'Created new blog post: ' . $blog->title
            );

            return back()->with('success', 'Blog post created successfully.');
        } catch (\Throwable $e) {
            Log::error('Blog creation failed', [
                'admin_id' => auth('admin')->id(),
                'request'  => $request->except(['image']),
                'error'    => $e->getMessage(),
                'trace'    => $e->getTraceAsString(),
            ]);

            return back()->withInput()->with('error', 'Failed to create blog post, please try again later.');
        }
    }

    public function edit(Blog $blog)
    {
        return view('admin.blogs.edit', ['page_title' => 'Edit Blog Post', 'blog' => $blog]);
    }

    public function update(Request $request, Blog $blog)
    {
        $validated = $request->validate([
            'title'        => ['required', 'string', 'max:191'],
            'body'         => ['required', 'json'],
            'image'        => ['nullable', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:2040'],
            'status'       => ['required', 'in:draft,published'],
            'categories'   => ['nullable', 'array'],
            'categories.*' => ['string', 'max:191'],
        ]);

        try {
            $oldData = $blog->toArray();

            $data = [
                'title'  => $validated['title'],
                'body'   => json_decode($validated['body'], true),
                'status' => $validated['status'],
            ];

            // Keep the public URL stable: only regenerate the slug when the
            // title actually changed (previously every save produced "title-2").
            if ($validated['title'] !== $blog->title) {
                $data['slug'] = Slugger::slug($validated['title'], Blog::class);
            }

            if ($request->hasFile('image')) {
                $this->deleteFile($blog->image);
                $data['image'] = $this->uploadAFile($request->file('image'), 'thumbnail');
            }

            $blog->update($data);

            // Always sync so that removing every category actually saves.
            $blog->categories()->sync($this->resolveCategoryIds($validated['categories'] ?? []));

            $this->auditLog->log(
                'update_blog',
                $blog,
                ['old' => $oldData, 'new' => $blog->fresh()->toArray()],
                'Updated blog post: ' . $blog->title
            );

            return back()->with('success', 'Blog post updated successfully.');
        } catch (\Throwable $e) {
            Log::error('Blog update failed', [
                'blog_id'  => $blog->id,
                'admin_id' => auth('admin')->id(),
                'request'  => $request->except(['image']),
                'error'    => $e->getMessage(),
                'trace'    => $e->getTraceAsString(),
            ]);

            return back()->withInput()->with('error', 'Something went wrong while updating the post.');
        }
    }

    /**
     * Turn the submitted category values (existing IDs or new names) into IDs.
     */
    private function resolveCategoryIds(array $categories): array
    {
        $ids = [];

        foreach ($categories as $category) {
            if (is_numeric($category)) {
                $ids[] = (int) $category;
                continue;
            }

            $name = trim($category);
            if ($name === '') {
                continue;
            }

            $existing = Category::where('title', $name)->first();

            $ids[] = ($existing ?? Category::create([
                'title' => $name,
                'slug'  => Slugger::slug($name, Category::class),
            ]))->id;
        }

        return array_values(array_unique($ids));
    }

    /**
     * Move an uploaded image into public/{folder}. The extension comes from the
     * file content (not the client's file name) so scripts can't be uploaded.
     */
    private function uploadAFile(UploadedFile $file, string $folder = 'uploads'): string
    {
        $filename = time() . '_' . Str::random(12) . '.' . ($file->extension() ?: 'bin');
        $file->move(public_path($folder), $filename);

        return $folder . '/' . $filename;
    }

    private function deleteFile(?string $relativePath): void
    {
        if (! $relativePath) {
            return;
        }

        // Only ever delete inside public/thumbnail.
        $full = realpath(public_path($relativePath));
        $base = realpath(public_path('thumbnail'));

        if ($full && $base && str_starts_with($full, $base . DIRECTORY_SEPARATOR) && is_file($full)) {
            @unlink($full);
        }
    }
}
