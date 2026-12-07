<?php

namespace App\Http\Controllers\Api;

use App\Models\PointTransaction;
use App\Models\Reward;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminRewardController extends AdminApiController
{
    public function index(Request $request): JsonResponse
    {
        $term = $this->searchTerm($request);
        $filters = $request->validate([
            'active' => ['sometimes', Rule::in(['all', '1', '0'])],
        ]);

        $rewards = Reward::query()
            ->when($term, function ($query, string $term): void {
                $query->where(function ($query) use ($term): void {
                    $query->where('name', 'like', "%{$term}%")
                        ->orWhere('name_ar', 'like', "%{$term}%")
                        ->orWhere('description', 'like', "%{$term}%");
                });
            })
            ->when(isset($filters['active']) && $filters['active'] !== 'all', function ($query) use ($filters): void {
                $query->where('is_active', $filters['active'] === '1');
            })
            ->latest()
            ->paginate($this->pageSize($request))
            ->withQueryString();

        return $this->paginated($rewards, fn (Reward $reward): array => $this->serialize($reward));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate($this->rules());
        $data['is_active'] = $data['is_active'] ?? true;

        $reward = Reward::create($data);
        $this->audit('reward.created', $reward, $data);

        return response()->json([
            'data' => $this->serialize($reward),
            'message' => __('admin.reward_saved'),
        ], 201);
    }

    public function show(Reward $reward): JsonResponse
    {
        return response()->json(['data' => $this->serialize($reward)]);
    }

    public function update(Request $request, Reward $reward): JsonResponse
    {
        $data = $request->validate($this->rules($reward));
        $before = $reward->only(array_keys($data));
        $reward->update($data);
        $this->audit('reward.updated', $reward, ['before' => $before, 'after' => $data]);

        return response()->json([
            'data' => $this->serialize($reward->refresh()),
            'message' => __('admin.reward_updated'),
        ]);
    }

    public function destroy(Reward $reward): JsonResponse
    {
        $hasRedemptions = PointTransaction::query()
            ->where('reference_type', $reward->getMorphClass())
            ->where('reference_id', $reward->id)
            ->exists();
        abort_if($hasRedemptions, 409, __('admin.reward_in_use'));

        $id = $reward->id;
        $this->audit('reward.deleted', $reward);
        $reward->delete();

        return response()->json(['data' => ['id' => $id], 'message' => __('admin.reward_deleted')]);
    }

    private function rules(?Reward $reward = null): array
    {
        return [
            'name' => [$reward ? 'sometimes' : 'required', 'string', 'max:255'],
            'name_ar' => ['sometimes', 'nullable', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string', 'max:4000'],
            'description_ar' => ['sometimes', 'nullable', 'string', 'max:4000'],
            'points_cost' => [$reward ? 'sometimes' : 'required', 'integer', 'min:1', 'max:10000000'],
            'benefit_type' => ['sometimes', 'string', 'in:standard,device_discount,repair_discount,membership_bronze,membership_silver,membership_gold'],
            'discount_percent' => ['sometimes', 'nullable', 'integer', 'between:1,100'],
            'stock' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:10000000'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    private function serialize(Reward $reward): array
    {
        return [
            'id' => $reward->id,
            'name' => $reward->name,
            'name_ar' => $reward->name_ar,
            'localized_name' => $reward->localized_name,
            'description' => $reward->description,
            'description_ar' => $reward->description_ar,
            'localized_description' => $reward->localized_description,
            'points_cost' => $reward->points_cost,
            'benefit_type' => $reward->benefit_type,
            'discount_percent' => $reward->discount_percent,
            'stock' => $reward->stock,
            'is_active' => $reward->is_active,
            'created_at' => $reward->created_at?->toIso8601String(),
        ];
    }
}
