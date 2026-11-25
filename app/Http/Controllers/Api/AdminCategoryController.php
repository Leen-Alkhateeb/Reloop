<?php

namespace App\Http\Controllers\Api;

use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminCategoryController extends AdminApiController
{
    public function index(Request $request): JsonResponse
    {
        $term = $this->searchTerm($request);
        $filters = $request->validate([
            'active' => ['sometimes', Rule::in(['all', '1', '0'])],
        ]);

        $categories = Category::query()
            ->with('parent:id,name_en,name_ar')
            ->withCount(['products', 'submissions'])
            ->when($term, function ($query, string $term): void {
                $query->where(function ($query) use ($term): void {
                    $query->where('name_en', 'like', "%{$term}%")
                        ->orWhere('name_ar', 'like', "%{$term}%")
                        ->orWhere('slug', 'like', "%{$term}%");
                });
            })
            ->when(isset($filters['active']) && $filters['active'] !== 'all', function ($query) use ($filters): void {
                $query->where('is_active', $filters['active'] === '1');
            })
            ->latest()
            ->paginate($this->pageSize($request))
            ->withQueryString();

        return $this->paginated($categories, fn (Category $category): array => $this->serialize($category));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate($this->rules());
        $data['is_active'] = $data['is_active'] ?? true;

        $category = Category::create($data);
        $this->audit('category.created', $category, $data);

        return response()->json([
            'data' => $this->serialize($category->loadCount(['products', 'submissions'])),
            'message' => __('admin.category_saved'),
        ], 201);
    }

    public function show(Category $category): JsonResponse
    {
        return response()->json([
            'data' => $this->serialize($category->load(['parent:id,name_en,name_ar'])
                ->loadCount(['products', 'submissions'])),
        ]);
    }

    public function update(Request $request, Category $category): JsonResponse
    {
        $data = $request->validate($this->rules($category));
        $this->validateParent($data['parent_id'] ?? null, $category);

        $before = $category->only(array_keys($data));
        $category->update($data);
        $this->audit('category.updated', $category, ['before' => $before, 'after' => $data]);

        return response()->json([
            'data' => $this->serialize($category->refresh()
                ->load('parent:id,name_en,name_ar')
                ->loadCount(['products', 'submissions'])),
            'message' => __('admin.category_updated'),
        ]);
    }

    public function destroy(Category $category): JsonResponse
    {
        abort_if(
            $category->products()->exists() || $category->submissions()->exists(),
            409,
            __('admin.category_in_use')
        );

        $id = $category->id;
        $this->audit('category.deleted', $category);
        $category->delete();

        return response()->json(['data' => ['id' => $id], 'message' => __('admin.category_deleted')]);
    }

    private function rules(?Category $category = null): array
    {
        return [
            'name_en' => [$category ? 'sometimes' : 'required', 'string', 'max:255'],
            'name_ar' => [$category ? 'sometimes' : 'required', 'string', 'max:255'],
            'slug' => $category
                ? ['sometimes', 'string', 'alpha_dash', Rule::unique('categories', 'slug')->ignore($category->id)]
                : ['required', 'string', 'alpha_dash', Rule::unique('categories', 'slug')],
            'icon' => ['sometimes', 'nullable', 'string', 'max:64'],
            'base_points' => [$category ? 'sometimes' : 'required', 'integer', 'min:0', 'max:100000'],
            'is_active' => ['sometimes', 'boolean'],
            'parent_id' => ['sometimes', 'nullable', 'integer', 'exists:categories,id'],
        ];
    }

    private function validateParent(?int $parentId, Category $category): void
    {
        if ($parentId === null) {
            return;
        }

        $visited = [];
        $parent = Category::find($parentId);

        while ($parent !== null) {
            if ($parent->id === $category->id || isset($visited[$parent->id])) {
                throw ValidationException::withMessages([
                    'parent_id' => __('validation.different', ['attribute' => 'parent category', 'other' => 'itself']),
                ]);
            }

            $visited[$parent->id] = true;
            $parent = $parent->parent;
        }
    }

    private function serialize(Category $category): array
    {
        return [
            'id' => $category->id,
            'name_en' => $category->name_en,
            'name_ar' => $category->name_ar,
            'localized_name' => $category->localized_name,
            'slug' => $category->slug,
            'icon' => $category->icon,
            'base_points' => $category->base_points,
            'is_active' => $category->is_active,
            'parent' => $category->parent ? [
                'id' => $category->parent->id,
                'name_en' => $category->parent->name_en,
                'name_ar' => $category->parent->name_ar,
            ] : null,
            'products_count' => $category->products_count ?? 0,
            'submissions_count' => $category->submissions_count ?? 0,
            'created_at' => $category->created_at?->toIso8601String(),
        ];
    }
}
