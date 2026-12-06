<?php

namespace App\Http\Controllers\Api;

use App\Models\Submission;
use App\Services\AdminInspectionReviewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AdminInspectionController extends AdminApiController
{
    public function index(Request $request): JsonResponse
    {
        $term = $this->searchTerm($request);
        $filters = $request->validate([
            'status' => [
                'sometimes',
                Rule::in([
                    'all', 'pending_ai', 'pending_admin', 'approved', 'rejected',
                    'awaiting_dropoff', 'received', 'inspected', 'completed',
                ]),
            ],
            'category_id' => ['sometimes', 'nullable', 'integer', 'exists:categories,id'],
        ]);

        $items = Submission::query()
            ->whereHas('aiAnalyses')
            ->with([
                'user:id,name',
                'user.profile:user_id,profile_image',
                'category:id,name_en,name_ar',
                'collectionPoint:id,name,city,address',
                'aiAnalysis' => fn ($query) => $query->select(
                    'ai_analyses.id',
                    'ai_analyses.submission_id',
                    'ai_analyses.detected_item',
                    'ai_analyses.detected_condition',
                    'ai_analyses.confidence',
                    'ai_analyses.suggested_points',
                    'ai_analyses.model',
                    'ai_analyses.recommendation'
                ),
            ])
            ->withCount('images')
            ->addSelect([
                'admin_read_at' => DB::table('admin_inspection_reads')
                    ->select('read_at')
                    ->whereColumn('submission_id', 'submissions.id')
                    ->where('admin_id', $request->user()->id)
                    ->limit(1),
            ])
            ->when($term, function ($query, string $term): void {
                $query->where(function ($query) use ($term): void {
                    $query->where('title', 'like', "%{$term}%")
                        ->orWhereHas('user', fn ($user) => $user->where('name', 'like', "%{$term}%"));
                });
            })
            ->when(isset($filters['status']) && $filters['status'] !== 'all', function ($query) use ($filters): void {
                $query->where('status', $filters['status']);
            })
            ->when(! empty($filters['category_id']), function ($query) use ($filters): void {
                $query->where('category_id', $filters['category_id']);
            })
            ->latest()
            ->paginate($this->pageSize($request))
            ->withQueryString();

        return $this->paginated($items, fn (Submission $submission): array => $this->serialize($submission));
    }

    public function show(Submission $submission): JsonResponse
    {
        abort_unless($submission->aiAnalyses()->exists(), 404);
        return response()->json([
            'data' => $this->serialize($submission->load([
                'user:id,name',
                'user.profile:user_id,profile_image',
                'category:id,name_en,name_ar',
                'collectionPoint:id,name,city,address',
                'aiAnalysis' => fn ($query) => $query->select(
                    'ai_analyses.id',
                    'ai_analyses.submission_id',
                    'ai_analyses.detected_item',
                    'ai_analyses.detected_condition',
                    'ai_analyses.confidence',
                    'ai_analyses.suggested_points',
                    'ai_analyses.model',
                    'ai_analyses.recommendation',
                    'ai_analyses.summary'
                ),
                'images:id,submission_id,sort_order,mime_type,file_size',
            ])->loadCount('images')),
        ]);
    }

    public function markRead(Request $request, Submission $submission): JsonResponse
    {
        $now = now();
        DB::table('admin_inspection_reads')->upsert(
            [[
                'admin_id' => $request->user()->id,
                'submission_id' => $submission->id,
                'read_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]],
            ['admin_id', 'submission_id'],
            ['read_at', 'updated_at']
        );

        return response()->json([
            'data' => ['id' => $submission->id, 'is_read' => true],
            'message' => __('admin.inspection_marked_read'),
        ]);
    }

    public function review(
        Request $request,
        Submission $submission,
        AdminInspectionReviewService $reviewService
    ): JsonResponse {
        $data = $request->validate([
            'status' => ['required', Rule::in(['pending_admin', 'approved', 'rejected'])],
            'brand' => ['sometimes', 'nullable', 'string', 'max:100'],
            'model' => ['sometimes', 'nullable', 'string', 'max:100'],
            'device_type' => ['sometimes', 'nullable', 'string', 'max:100'],
            'condition' => ['required', Rule::in(['working', 'damaged', 'broken', 'unknown'])],
            'estimated_value' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:4000'],
        ]);

        $reviewed = $reviewService->review($request->user(), $submission, $data);

        return response()->json([
            'data' => $this->serialize($reviewed),
            'message' => __('admin.inspection_reviewed'),
        ]);
    }

    public function confirmDropOffVisit(
        Request $request,
        Submission $submission,
        AdminInspectionReviewService $reviewService
    ): JsonResponse {
        $completed = $reviewService->confirmDropOffVisit($request->user(), $submission);

        return response()->json([
            'data' => $this->serialize($completed),
            'message' => __('admin.inspection_visit_confirmed'),
        ]);
    }

    private function serialize(Submission $submission): array
    {
        return [
            'id' => $submission->id,
            'title' => $submission->title,
            'description' => $submission->description,
            'status' => $submission->status,
            'condition' => $submission->condition,
            'brand' => $submission->brand,
            'model' => $submission->model,
            'device_type' => $submission->device_type,
            'estimated_value' => $submission->estimated_value,
            'dropoff_deadline' => $submission->dropoff_deadline?->toIso8601String(),
            'rejection_reason' => $submission->rejection_reason,
            'points_awarded' => $submission->points_awarded,
            'reviewed_at' => $submission->reviewed_at?->toIso8601String(),
            'received_at' => $submission->received_at?->toIso8601String(),
            'collection_point' => $submission->collectionPoint ? [
                'id' => $submission->collectionPoint->id,
                'name' => $submission->collectionPoint->name,
                'city' => $submission->collectionPoint->city,
                'address' => $submission->collectionPoint->address,
            ] : null,
            'created_at' => $submission->created_at?->toIso8601String(),
            'user' => $submission->user ? [
                'id' => $submission->user->id,
                'name' => $submission->user->name,
                'avatar_url' => $submission->user->profile?->profile_image_url,
            ] : null,
            'category' => $submission->category ? [
                'id' => $submission->category->id,
                'name' => $submission->category->localized_name,
            ] : null,
            'images_count' => $submission->images_count ?? 0,
            'is_read' => isset($submission->admin_read_at),
            'ai_analysis' => $submission->aiAnalysis ? [
                'detected_item' => $submission->aiAnalysis->detected_item,
                'condition' => $submission->aiAnalysis->detected_condition,
                'confidence' => $submission->aiAnalysis->confidence,
                'suggested_points' => $submission->aiAnalysis->suggested_points,
                'model' => $submission->aiAnalysis->model,
                'recommendation' => $submission->aiAnalysis->recommendation,
                'summary' => $submission->aiAnalysis->summary ?? null,
            ] : null,
        ];
    }
}
