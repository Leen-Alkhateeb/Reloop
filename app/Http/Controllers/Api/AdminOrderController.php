<?php

namespace App\Http\Controllers\Api;

use App\Models\Order;
use App\Models\SaleFinancialRecord;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminOrderController extends AdminApiController
{
    public function index(Request $request): JsonResponse
    {
        $term = $this->searchTerm($request);
        $filters = $request->validate([
            'status' => ['sometimes', Rule::in(['all', 'pending', 'paid', 'completed', 'cancelled'])],
        ]);

        $orders = Order::query()
            ->with(['user:id,name', 'seller:id,name', 'product:id,name_en,name_ar'])
            ->when($term, function ($query, string $term): void {
                $query->where(function ($query) use ($term): void {
                    $query->where('order_number', 'like', "%{$term}%")
                        ->orWhereHas('product', fn ($product) => $product->where('name_en', 'like', "%{$term}%"));
                });
            })
            ->when(isset($filters['status']) && $filters['status'] !== 'all', function ($query) use ($filters): void {
                $query->where('status', $filters['status']);
            })
            ->latest()
            ->paginate($this->pageSize($request))
            ->withQueryString();

        return $this->paginated($orders, fn (Order $order): array => [
            'id' => $order->id,
            'order_number' => $order->order_number,
            'buyer' => $order->user?->name,
            'seller' => $order->seller?->name,
            'product' => $order->product?->localized_name,
            'quantity' => $order->quantity,
            'total' => $order->total,
            'status' => $order->status,
            'created_at' => $order->created_at?->toIso8601String(),
        ]);
    }

    public function sales(Request $request): JsonResponse
    {
        $term = $this->searchTerm($request);
        $sales = SaleFinancialRecord::query()
            ->with(['order:id,order_number', 'seller:id,name', 'adjustments'])
            ->when($term, function ($query, string $term): void {
                $query->where(function ($query) use ($term): void {
                    $query->whereHas('order', fn ($order) => $order->where('order_number', 'like', "%{$term}%"))
                        ->orWhereHas('seller', fn ($seller) => $seller->where('name', 'like', "%{$term}%"));
                });
            })
            ->latest('completed_at')
            ->paginate($this->pageSize($request))
            ->withQueryString();

        return $this->paginated($sales, function (SaleFinancialRecord $record): array {
            $adjustments = $record->adjustments;

            return [
                'id' => $record->id,
                'order_number' => $record->order?->order_number,
                'seller' => $record->seller?->name,
                'sale_amount' => (string) $record->sale_amount,
                'commission_amount' => (string) $record->commission_amount,
                'seller_net_amount' => (string) $record->seller_net_amount,
                'commission_rate' => (string) $record->commission_rate,
                'adjusted_sale_amount' => (string) ($record->sale_amount + $adjustments->sum('sale_delta')),
                'adjusted_commission_amount' => (string) ($record->commission_amount + $adjustments->sum('commission_delta')),
                'adjusted_seller_net_amount' => (string) ($record->seller_net_amount + $adjustments->sum('seller_net_delta')),
                'completed_at' => $record->completed_at?->toIso8601String(),
                'adjustments' => $adjustments->map(fn ($adjustment): array => [
                    'id' => $adjustment->id,
                    'sale_delta' => (string) $adjustment->sale_delta,
                    'commission_delta' => (string) $adjustment->commission_delta,
                    'seller_net_delta' => (string) $adjustment->seller_net_delta,
                    'reason' => $adjustment->reason,
                    'created_at' => $adjustment->created_at?->toIso8601String(),
                ])->values(),
            ];
        });
    }
}
