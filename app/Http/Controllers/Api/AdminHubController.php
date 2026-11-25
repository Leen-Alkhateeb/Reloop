<?php

namespace App\Http\Controllers\Api;

use App\Models\CollectionPoint;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminHubController extends AdminApiController
{
    public function index(Request $request): JsonResponse
    {
        $term = $this->searchTerm($request);
        $filters = $request->validate([
            'active' => ['sometimes', Rule::in(['all', '1', '0'])],
            'verified' => ['sometimes', Rule::in(['all', '1', '0'])],
            'demo' => ['sometimes', Rule::in(['all', '1', '0'])],
        ]);

        $hubs = CollectionPoint::query()
            ->when($term, function ($query, string $term): void {
                $query->where(function ($query) use ($term): void {
                    $query->where('name', 'like', "%{$term}%")
                        ->orWhere('city', 'like', "%{$term}%")
                        ->orWhere('address', 'like', "%{$term}%");
                });
            })
            ->when(isset($filters['active']) && $filters['active'] !== 'all', function ($query) use ($filters): void {
                $query->where('is_active', $filters['active'] === '1');
            })
            ->when(isset($filters['verified']) && $filters['verified'] !== 'all', function ($query) use ($filters): void {
                $query->where('is_verified', $filters['verified'] === '1');
            })
            ->when(isset($filters['demo']) && $filters['demo'] !== 'all', function ($query) use ($filters): void {
                $query->where('is_demo', $filters['demo'] === '1');
            })
            ->latest()
            ->paginate($this->pageSize($request))
            ->withQueryString();

        return $this->paginated($hubs, fn (CollectionPoint $hub): array => $this->serialize($hub));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate($this->rules());
        $this->validateCoordinates($data);
        $data['is_active'] = $data['is_active'] ?? true;
        $data['is_demo'] = $data['is_demo'] ?? false;
        $data['is_verified'] = $data['is_verified'] ?? false;

        $hub = CollectionPoint::create($data);
        $this->audit('hub.created', $hub, $data);

        return response()->json([
            'data' => $this->serialize($hub),
            'message' => __('admin.hub_saved'),
        ], 201);
    }

    public function show(CollectionPoint $hub): JsonResponse
    {
        return response()->json(['data' => $this->serialize($hub)]);
    }

    public function update(Request $request, CollectionPoint $hub): JsonResponse
    {
        $data = $request->validate($this->rules($hub));
        $this->validateCoordinates($data, $hub);
        $before = $hub->only(array_keys($data));
        $hub->update($data);
        $this->audit('hub.updated', $hub, ['before' => $before, 'after' => $data]);

        return response()->json([
            'data' => $this->serialize($hub->refresh()),
            'message' => __('admin.hub_updated'),
        ]);
    }

    public function destroy(CollectionPoint $hub): JsonResponse
    {
        abort_if($hub->submissions()->exists(), 409, __('admin.hub_in_use'));

        $id = $hub->id;
        $this->audit('hub.deleted', $hub);
        $hub->delete();

        return response()->json(['data' => ['id' => $id], 'message' => __('admin.hub_deleted')]);
    }

    private function rules(?CollectionPoint $hub = null): array
    {
        $required = $hub ? 'sometimes' : 'required';

        return [
            'name' => [$required, 'string', 'max:255'],
            'city' => [$required, 'string', 'max:255'],
            'address' => [$required, 'string', 'max:255'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:20'],
            'working_hours' => ['sometimes', 'nullable', 'string', 'max:255'],
            'latitude' => ['sometimes', 'nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['sometimes', 'nullable', 'numeric', 'between:-180,180'],
            'is_active' => ['sometimes', 'boolean'],
            'is_demo' => ['sometimes', 'boolean'],
            'is_verified' => ['sometimes', 'boolean'],
        ];
    }

    private function validateCoordinates(array $data, ?CollectionPoint $hub = null): void
    {
        $latitude = array_key_exists('latitude', $data) ? $data['latitude'] : $hub?->latitude;
        $longitude = array_key_exists('longitude', $data) ? $data['longitude'] : $hub?->longitude;
        $isVerified = $data['is_verified'] ?? $hub?->is_verified ?? false;

        if (($latitude === null) !== ($longitude === null)) {
            throw ValidationException::withMessages([
                'latitude' => __('admin.coordinates_must_be_paired'),
                'longitude' => __('admin.coordinates_must_be_paired'),
            ]);
        }

        if ($isVerified && ($latitude === null || $longitude === null)) {
            throw ValidationException::withMessages([
                'is_verified' => __('admin.verified_hub_requires_coordinates'),
            ]);
        }
    }

    private function serialize(CollectionPoint $hub): array
    {
        return [
            'id' => $hub->id,
            'name' => $hub->name,
            'city' => $hub->city,
            'address' => $hub->address,
            'latitude' => $hub->latitude,
            'longitude' => $hub->longitude,
            'phone' => $hub->phone,
            'working_hours' => $hub->working_hours,
            'is_active' => $hub->is_active,
            'is_demo' => $hub->is_demo,
            'is_verified' => $hub->is_verified,
            'created_at' => $hub->created_at?->toIso8601String(),
        ];
    }
}
