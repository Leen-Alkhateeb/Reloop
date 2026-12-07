<?php

namespace App\Http\Controllers\Api;

use App\Models\CommunityReport;
use App\Models\SupportRequest;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AdminReportController extends AdminApiController
{
    public function index(Request $request): JsonResponse
    {
        $term = $this->searchTerm($request);
        $filters = $request->validate([
            'status' => ['sometimes', Rule::in(['all', 'open', 'resolved', 'dismissed'])],
        ]);

        $communityReports = DB::table('community_reports')
            ->leftJoin('users as reporter', 'reporter.id', '=', 'community_reports.reporter_id')
            ->select([
                'community_reports.id',
                DB::raw("'community' as source"),
                'reporter.name as reporter',
                'reporter.email as reporter_email',
                'community_reports.reportable_type',
                'community_reports.reportable_id',
                DB::raw('NULL as subject'),
                'community_reports.reason',
                'community_reports.status',
                'community_reports.created_at',
            ]);
        $supportReports = DB::table('support_requests')
            ->select([
                'id',
                DB::raw("'support' as source"),
                'name as reporter',
                'email as reporter_email',
                DB::raw("'Support request' as reportable_type"),
                'id as reportable_id',
                'subject',
                'message as reason',
                'status',
                'created_at',
            ]);

        $reports = DB::query()
            ->fromSub($communityReports->unionAll($supportReports), 'reports')
            ->when($term, function ($query, string $term): void {
                $query->where(function ($query) use ($term): void {
                    $query->where('reporter', 'like', "%{$term}%")
                        ->orWhere('reporter_email', 'like', "%{$term}%")
                        ->orWhere('subject', 'like', "%{$term}%")
                        ->orWhere('reason', 'like', "%{$term}%");
                });
            })
            ->when(isset($filters['status']) && $filters['status'] !== 'all', function ($query) use ($filters): void {
                $query->where('status', $filters['status']);
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->orderBy('source')
            ->paginate($this->pageSize($request))
            ->withQueryString();

        return $this->paginated($reports, fn (object $report): array => $this->serializeRow($report));
    }

    public function update(Request $request, string $report): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['open', 'resolved', 'dismissed'])],
        ]);

        if (preg_match('/^support-(\d+)$/D', $report, $matches) === 1) {
            $supportRequest = SupportRequest::query()->findOrFail((int) $matches[1]);
            $before = $supportRequest->status;
            $supportRequest->update($data);
            $this->audit('support.request.status.changed', $supportRequest, [
                'before' => $before,
                'after' => $data['status'],
            ]);

            return response()->json([
                'data' => $this->serializeSupportRequest($supportRequest->refresh()),
                'message' => __('admin.report_status_updated'),
            ]);
        }

        $communityReport = CommunityReport::query()->findOrFail($report);
        $before = $communityReport->status;
        $communityReport->update($data);
        $this->audit('community.report.status.changed', $communityReport, [
            'before' => $before,
            'after' => $data['status'],
        ]);

        return response()->json([
            'data' => $this->serializeCommunityReport($communityReport->refresh()->load('reporter:id,name,email')),
            'message' => __('admin.report_status_updated'),
        ]);
    }

    private function serializeRow(object $report): array
    {
        return $report->source === 'support'
            ? $this->serializeSupportRequestRow($report)
            : [
                'id' => (int) $report->id,
                'reporter' => $report->reporter,
                'reporter_email' => $report->reporter_email,
                'reportable_type' => class_basename($report->reportable_type),
                'reportable_id' => $report->reportable_id,
                'reason' => $report->reason,
                'status' => $report->status,
                'created_at' => $report->created_at ? Carbon::parse($report->created_at)->toIso8601String() : null,
            ];
    }

    private function serializeSupportRequestRow(object $report): array
    {
        return [
            'id' => 'support-'.$report->id,
            'reporter' => $report->reporter,
            'reporter_email' => $report->reporter_email,
            'reportable_type' => __('admin.support_request'),
            'reportable_id' => $report->reportable_id,
            'reason' => $report->subject.': '.$report->reason,
            'status' => $report->status,
            'created_at' => $report->created_at ? Carbon::parse($report->created_at)->toIso8601String() : null,
        ];
    }

    private function serializeSupportRequest(SupportRequest $supportRequest): array
    {
        return [
            'id' => 'support-'.$supportRequest->id,
            'reporter' => $supportRequest->name,
            'reporter_email' => $supportRequest->email,
            'reportable_type' => __('admin.support_request'),
            'reportable_id' => $supportRequest->id,
            'reason' => $supportRequest->subject.': '.$supportRequest->message,
            'status' => $supportRequest->status,
            'created_at' => $supportRequest->created_at?->toIso8601String(),
        ];
    }

    private function serializeCommunityReport(CommunityReport $report): array
    {
        return [
            'id' => $report->id,
            'reporter' => $report->reporter?->name,
            'reporter_email' => $report->reporter?->email,
            'reportable_type' => class_basename($report->reportable_type),
            'reportable_id' => $report->reportable_id,
            'reason' => $report->reason,
            'status' => $report->status,
            'created_at' => $report->created_at?->toIso8601String(),
        ];
    }
}
