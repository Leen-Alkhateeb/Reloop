<?php

namespace App\Http\Controllers\Api;

use App\Models\AuditLog;
use App\Models\CollectionPoint;
use App\Models\Order;
use App\Models\Product;
use App\Models\Reward;
use App\Models\SaleFinancialRecord;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class AdminDashboardController extends AdminApiController
{
    public function __invoke(): JsonResponse
    {
        $financial = SaleFinancialRecord::query()
            ->selectRaw(
                'COALESCE(SUM(sale_amount), 0) + '.
                    '(SELECT COALESCE(SUM(sale_delta), 0) FROM sale_financial_adjustments) as sales, '.
                'COALESCE(SUM(commission_amount), 0) + '.
                    '(SELECT COALESCE(SUM(commission_delta), 0) FROM sale_financial_adjustments) as commission, '.
                'COALESCE(SUM(seller_net_amount), 0) + '.
                    '(SELECT COALESCE(SUM(seller_net_delta), 0) FROM sale_financial_adjustments) as seller_net'
            )
            ->first();

        $recentInspections = Submission::query()
            ->with(['user:id,name', 'category:id,name_en,name_ar'])
            ->latest()
            ->limit(8)
            ->get()
            ->map(fn (Submission $submission): array => [
                'id' => $submission->id,
                'title' => $submission->title,
                'status' => $submission->status,
                'user' => $submission->user?->name,
                'category' => $submission->category?->localized_name,
                'created_at' => $submission->created_at?->toIso8601String(),
            ]);

        $recentActivity = AuditLog::query()
            ->with('actor:id,name')
            ->latest()
            ->limit(8)
            ->get()
            ->map(fn (AuditLog $log): array => [
                'id' => $log->id,
                'action' => $log->action,
                'actor' => $log->actor?->name,
                'subject_type' => class_basename($log->subject_type ?? ''),
                'subject_id' => $log->subject_id,
                'created_at' => $log->created_at?->toIso8601String(),
            ]);

        return response()->json([
            'data' => [
                'stats' => [
                    'users' => User::count(),
                    'listings' => Product::count(),
                    'orders' => Order::count(),
                    'inspections' => Submission::count(),
                    'rewards' => Reward::count(),
                    'active_rewards' => Reward::where('is_active', true)->count(),
                    'hubs' => CollectionPoint::count(),
                    'verified_hubs' => CollectionPoint::where('is_active', true)
                        ->where('is_verified', true)
                        ->where('is_demo', false)
                        ->count(),
                    'completed_sales' => SaleFinancialRecord::count(),
                ],
                'financial' => [
                    'sales' => (string) $financial->sales,
                    'commission' => (string) $financial->commission,
                    'seller_net' => (string) $financial->seller_net,
                ],
                'recent_inspections' => $recentInspections,
                'recent_activity' => $recentActivity,
            ],
        ]);
    }
}
