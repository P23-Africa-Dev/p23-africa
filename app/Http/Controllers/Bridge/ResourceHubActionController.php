<?php

namespace App\Http\Controllers\Bridge;

use App\Bridge\BridgeActor;
use App\Bridge\BridgeUpload;
use App\Bridge\RecordSerializer;
use App\Http\Controllers\Controller;
use App\Models\Blog;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Content › Resource Hub — blogs/resources and their categories.
 * Mirrors Admin\BlogController and Admin\CategoryController.
 */
class ResourceHubActionController extends Controller
{
    private const IMAGE_MIMES = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/svg+xml'];

    private const BLOG_TRANSLATABLE = ['title', 'subtitle', 'content_1', 'content_2'];

    private const CATEGORY_TRANSLATABLE = ['name', 'description'];

    public function storeBlog(Request $request): JsonResponse
    {
        $data = $this->validateBlog($request);
        $actor = BridgeActor::fromRequest($request);

        $data['user_id'] = $actor->authorId();
        if ($data['user_id'] === null) {
            return response()->json(['message' => 'The P23 Africa website has no user account to attribute this resource to.'], 422);
        }
        $data['image_path'] = $request->filled('image') ? BridgeUpload::store($request->input('image'), 'image', 'blogs', self::IMAGE_MIMES, 5048) : null;
        $data['pdf_path'] = $request->filled('pdf') ? BridgeUpload::store($request->input('pdf'), 'pdf', 'blogs/pdfs', ['application/pdf'], 10240) : null;
        $createdAt = $data['created_at'] ?? null;
        unset($data['created_at']);

        $blog = Blog::create($data);
        if ($createdAt) {
            $blog->created_at = $createdAt;
            $blog->save();
        }
        $blog->syncTranslations((array) $request->input('translations', []), self::BLOG_TRANSLATABLE);

        $actor->log('Created blog/resource', $blog, ['title' => $blog->title]);

        return $this->respond('blogs', $blog->id, 201);
    }

    public function updateBlog(Request $request, int $id): JsonResponse
    {
        $blog = Blog::query()->findOrFail($id);
        $data = $this->validateBlog($request) + $request->validate([
            'remove_image' => 'nullable|boolean',
            'remove_pdf' => 'nullable|boolean',
        ]);
        $remove = ['image_path' => $request->boolean('remove_image'), 'pdf_path' => $request->boolean('remove_pdf')];
        unset($data['remove_image'], $data['remove_pdf']);

        $oldFiles = [];
        foreach (['image_path' => ['image', 'blogs', self::IMAGE_MIMES, 5048], 'pdf_path' => ['pdf', 'blogs/pdfs', ['application/pdf'], 10240]] as $column => [$field, $dir, $mimes, $max]) {
            if ($request->filled($field)) {
                $data[$column] = BridgeUpload::store($request->input($field), $field, $dir, $mimes, $max);
                $oldFiles[] = $blog->{$column};
            } elseif ($remove[$column] && $blog->{$column}) {
                $data[$column] = null;
                $oldFiles[] = $blog->{$column};
            }
        }

        if (! empty($data['created_at'])) {
            $blog->created_at = $data['created_at'];
        }
        unset($data['created_at']);

        $blog->update($data);
        $blog->syncTranslations((array) $request->input('translations', []), self::BLOG_TRANSLATABLE);
        array_map([BridgeUpload::class, 'delete'], $oldFiles);

        BridgeActor::fromRequest($request)->log('Updated blog/resource', $blog, ['title' => $blog->title]);

        return $this->respond('blogs', $id);
    }

    public function destroyBlog(Request $request, int $id): JsonResponse
    {
        $blog = Blog::query()->findOrFail($id);
        $title = $blog->title;
        BridgeUpload::delete($blog->image_path);
        $blog->delete();

        BridgeActor::fromRequest($request)->log('Deleted blog/resource', properties: ['title' => $title, 'blog_id' => $id]);

        return response()->json(['deleted' => [$id]]);
    }

    public function storeCategory(Request $request): JsonResponse
    {
        $data = $this->validateCategory($request);
        $category = Category::create($data);
        $category->syncTranslations((array) $request->input('translations', []), self::CATEGORY_TRANSLATABLE);

        BridgeActor::fromRequest($request)->log('Created resource category', $category, ['name' => $category->name]);

        return $this->respond('categories', $category->id, 201);
    }

    public function updateCategory(Request $request, int $id): JsonResponse
    {
        $category = Category::query()->findOrFail($id);
        $category->update($this->validateCategory($request));
        $category->syncTranslations((array) $request->input('translations', []), self::CATEGORY_TRANSLATABLE);

        BridgeActor::fromRequest($request)->log('Updated resource category', $category, ['name' => $category->name]);

        return $this->respond('categories', $id);
    }

    public function destroyCategory(Request $request, int $id): JsonResponse
    {
        $category = Category::query()->findOrFail($id);
        $name = $category->name;
        $category->delete();

        BridgeActor::fromRequest($request)->log('Deleted resource category', properties: ['name' => $name, 'category_id' => $id]);

        // Blogs in this category are left as-is (the old database decides
        // whether category_id is nulled); the next reconcile picks that up.
        return response()->json(['deleted' => [$id]]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateBlog(Request $request): array
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'subtitle' => 'nullable|string|max:999',
            'content_1' => 'required|string',
            'content_2' => 'nullable|string',
            'image' => 'nullable|array',
            'pdf' => 'nullable|array',
            'created_at' => 'nullable|date',
            'category_id' => 'nullable|exists:categories,id',
            'translations' => 'nullable|array',
        ]);

        unset($data['image'], $data['pdf'], $data['translations']);

        return $data;
    }

    /**
     * @return array{name: string, description: ?string}
     */
    private function validateCategory(Request $request): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'translations' => 'nullable|array',
        ]);

        return ['name' => $data['name'], 'description' => $data['description'] ?? null];
    }

    private function respond(string $resource, int $id, int $status = 200): JsonResponse
    {
        return response()->json(['data' => RecordSerializer::fetch($resource, [$id])[$id] ?? null], $status);
    }
}
