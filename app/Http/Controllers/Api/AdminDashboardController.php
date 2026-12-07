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
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

class AdminDashboardController extends AdminApiController
{
    public function __invoke(): JsonResponse
    {
        $dashboardData = Cache::remember('admin-dashboard-v3-'.app()->getLocale(), now()->addSeconds(15), function (): array {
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
            ->whereHas('aiAnalyses')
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

        $firstMonth = CarbonImmutable::now()->startOfMonth()->subMonths(5);
        $months = collect(range(0, 5))->map(fn (int $monthsAgo) => $firstMonth->addMonths($monthsAgo));
        $monthExpression = match (DB::connection()->getDriverName()) {
            'sqlite' => "strftime('%Y-%m', created_at)",
            'pgsql' => "to_char(created_at, 'YYYY-MM')",
            default => "DATE_FORMAT(created_at, '%Y-%m')",
        };
        $activityCounts = collect([
            'users' => DB::table('users')->where('created_at', '>=', $firstMonth)->selectRaw("{$monthExpression} as month_key, COUNT(*) as total")->groupByRaw($monthExpression)->pluck('total', 'month_key'),
            'listings' => DB::table('products')->where('created_at', '>=', $firstMonth)->selectRaw("{$monthExpression} as month_key, COUNT(*) as total")->groupByRaw($monthExpression)->pluck('total', 'month_key'),
            'orders' => DB::table('orders')->where('created_at', '>=', $firstMonth)->selectRaw("{$monthExpression} as month_key, COUNT(*) as total")->groupByRaw($monthExpression)->pluck('total', 'month_key'),
            'inspections' => DB::table('submissions')
                ->where('created_at', '>=', $firstMonth)
                ->whereExists(fn ($query) => $query->selectRaw('1')->from('ai_analyses')->whereColumn('ai_analyses.submission_id', 'submissions.id'))
                ->selectRaw("{$monthExpression} as month_key, COUNT(*) as total")
                ->groupByRaw($monthExpression)
                ->pluck('total', 'month_key'),
        ]);
        $monthlyActivity = $months->map(function (CarbonImmutable $month) use ($activityCounts): array {
            $key = $month->format('Y-m');

            return [
                'label' => $month->format('M'),
                'users' => $activityCounts->get('users')->get($key, 0),
                'listings' => $activityCounts->get('listings')->get($key, 0),
                'orders' => $activityCounts->get('orders')->get($key, 0),
                'inspections' => $activityCounts->get('inspections')->get($key, 0),
            ];
        })->values();

        $orderStatuses = Order::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->orderBy('status')
            ->get()
            ->map(fn (Order $order): array => ['status' => $order->status, 'count' => (int) $order->total])
            ->values();
        $governorateKeys = ['amman', 'zarqa', 'irbid', 'balqa'];
        $governorateCounts = collect(array_fill_keys($governorateKeys, 0));
        $unknownGovernorateCount = 0;
        Order::query()
            ->whereIn('governorate', $governorateKeys)
            ->selectRaw('governorate, COUNT(*) as total')
            ->groupBy('governorate')
            ->pluck('total', 'governorate')
            ->each(fn ($count, string $key) => $governorateCounts->put($key, (int) $count));

        $governorateFromAddress = static function (?string $address): ?string {
            $address = mb_strtolower($address ?? '');
            $aliases = [
                'amman' => ['amman', 'عمان'],
                'zarqa' => ['zarqa', 'الزرقاء', 'زرقاء'],
                'irbid' => ['irbid', 'إربد', 'اربد'],
                'balqa' => ['balqa', 'al-balqa', 'البلقاء', 'salt', 'السلط'],
            ];

            foreach ($aliases as $key => $terms) {
                foreach ($terms as $term) {
                    if (str_contains($address, $term)) {
                        return $key;
                    }
                }
            }

            return null;
        };
        Order::query()
            ->whereNull('governorate')
            ->select('shipping_address')
            ->cursor()
            ->each(function (Order $order) use ($governorateFromAddress, $governorateCounts, &$unknownGovernorateCount): void {
                $key = $governorateFromAddress($order->shipping_address);
                if ($key !== null) {
                    $governorateCounts->put($key, $governorateCounts->get($key) + 1);
                } else {
                    $unknownGovernorateCount++;
                }
            });
        $ordersByGovernorate = collect($governorateKeys)
            ->map(fn (string $key): array => [
                'label' => __('ui.governorate_'.$key),
                'count' => $governorateCounts->get($key),
            ])
            ->push([
                'label' => __('ui.governorate_unknown'),
                'count' => $unknownGovernorateCount,
            ])
            ->values();
        $inspectionStatuses = Submission::query()
            ->whereHas('aiAnalyses')
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->orderBy('status')
            ->get()
            ->map(fn (Submission $submission): array => ['status' => $submission->status, 'count' => (int) $submission->total])
            ->values();
        $listingsByCategory = Product::query()
            ->selectRaw('category_id, COUNT(*) as total')
            ->with('category:id,name_en,name_ar')
            ->groupBy('category_id')
            ->orderByDesc('total')
            ->get()
            ->map(fn (Product $product): array => [
                'label' => $product->category?->localized_name ?? __('admin.uncategorized'),
                'count' => (int) $product->total,
            ])
            ->values();

        $salesMonthExpression = match (DB::connection()->getDriverName()) {
            'sqlite' => "strftime('%Y-%m', sales.completed_at)",
            'pgsql' => "to_char(sales.completed_at, 'YYYY-MM')",
            default => "DATE_FORMAT(sales.completed_at, '%Y-%m')",
        };
        $adjustments = DB::table('sale_financial_adjustments')
            ->select('sale_financial_record_id')->selectRaw('SUM(sale_delta) as sale_delta')->groupBy('sale_financial_record_id');
        $monthlySalesByKey = DB::table('sale_financial_records as sales')
            ->leftJoinSub($adjustments, 'adjustments', fn ($join) => $join->on('adjustments.sale_financial_record_id', '=', 'sales.id'))
            ->where('sales.completed_at', '>=', $firstMonth)
            ->selectRaw("{$salesMonthExpression} as month_key, SUM(sales.sale_amount + COALESCE(adjustments.sale_delta, 0)) as amount")
            ->groupByRaw($salesMonthExpression)->pluck('amount', 'month_key');
        $monthlySales = collect(range(0, 5))->map(function (int $monthsAgo) use ($firstMonth, $monthlySalesByKey): array {
            $month = $firstMonth->addMonths($monthsAgo);
            $amount = (float) $monthlySalesByKey->get($month->format('Y-m'), 0);

            return ['label' => $month->format('M'), 'amount' => round($amount, 2)];
        })->values();

        return [
            'data' => [
                'stats' => [
                    'users' => User::count(),
                    'listings' => Product::count(),
                    'orders' => Order::count(),
                    'inspections' => Submission::whereHas('aiAnalyses')->count(),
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
                'monthly_sales' => $monthlySales,
                'monthly_activity' => $monthlyActivity,
                'order_statuses' => $orderStatuses,
                'orders_by_governorate' => $ordersByGovernorate,
                'inspection_statuses' => $inspectionStatuses,
                'listings_by_category' => $listingsByCategory,
                'recent_inspections' => $recentInspections,
                'recent_activity' => $recentActivity,
            ],
        ];
        });

        return response()->json($dashboardData);
    }
}
