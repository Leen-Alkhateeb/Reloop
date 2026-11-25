<?php

namespace App\Http\Controllers\Api;

use App\Models\CommunityReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminReportController extends AdminApiController
{
    public function index(Request $request): JsonResponse
    {
        $term = $this->searchTerm($request);
        $filters = $request->validate([
            'status' => ['sometimes', Rule::in(['all', 'open', 'resolved', 'dismissed'])],
        ]);

        $reports = CommunityReport::query()
            ->with('reporter:id,name')
            ->when($term, function ($query, string $term): void {
                $query->where(function ($query) use ($term): void {
                    $query->where('reason', 'like', "%{$term}%")
                        ->orWhereHas('reporter', fn ($reporter) => $reporter->where('name', 'like', "%{$term}%"));
                });
            })
            ->when(isset($filters['status']) && $filters['status'] !== 'all', function ($query) use ($filters): void {
                $query->where('status', $filters['status']);
            })
            ->latest()
            ->paginate($this->pageSize($request))
            ->withQueryString();

        return $this->paginated($reports, fn (CommunityReport $report): array => $this->serialize($report));
    }

    public function update(Request $request, CommunityReport $report): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['open', 'resolved', 'dismissed'])],
        ]);
        $before = $report->status;
        $report->update($data);
        $this->audit('community.report.status.changed', $report, [
            'before' => $before,
            'after' => $data['status'],
        ]);

        return response()->json([
            'data' => $this->serialize($report->refresh()->load('reporter:id,name')),
            'message' => __('admin.report_status_updated'),
        ]);
    }

    private function serialize(CommunityReport $report): array
    {
        return [
            'id' => $report->id,
            'reporter' => $report->reporter?->name,
            'reportable_type' => class_basename($report->reportable_type),
            'reportable_id' => $report->reportable_id,
            'reason' => $report->reason,
            'status' => $report->status,
            'created_at' => $report->created_at?->toIso8601String(),
        ];
    }
}
