<?php

namespace App\Http\Controllers\Api;

use App\Models\Order;
use App\Models\SaleFinancialRecord;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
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
            ->with(['user:id,name,email', 'seller:id,name', 'product:id,name_en,name_ar'])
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
        $readOrderIds = DB::table('admin_order_reads')
            ->where('admin_id', $request->user()->id)
            ->whereIn('order_id', $orders->getCollection()->modelKeys())
            ->pluck('order_id')
            ->map(fn ($orderId): string => (string) $orderId)
            ->all();

        return $this->paginated($orders, fn (Order $order): array => [
            'id' => $order->id,
            'order_number' => $order->order_number,
            'buyer' => $order->user?->name,
            'buyer_email' => $order->user?->email,
            'buyer_phone' => $order->buyer_phone,
            'seller' => $order->seller?->name,
            'product' => $order->product?->localized_name,
            'quantity' => $order->quantity,
            'unit_price' => $order->unit_price,
            'discount_percent' => $order->discount_percent,
            'total' => $order->total,
            'status' => $order->status,
            'shipping_address' => $order->shipping_address,
            'governorate' => $order->governorate
                ? __('ui.governorate_'.$order->governorate)
                : null,
            'approved_at' => $order->approved_at?->toIso8601String(),
            'is_read' => in_array((string) $order->id, $readOrderIds, true),
            'created_at' => $order->created_at?->toIso8601String(),
        ]);
    }

    public function markReviewed(Request $request, Order $order): JsonResponse
    {
        $data = $request->validate([
            'is_read' => ['sometimes', 'boolean'],
        ]);
        $isRead = (bool) ($data['is_read'] ?? true);
        $now = now();
        $readKey = [
            'admin_id' => $request->user()->id,
            'order_id' => $order->id,
        ];

        if ($isRead) {
            DB::table('admin_order_reads')->upsert(
                [[
                    'admin_id' => $request->user()->id,
                    'order_id' => $order->id,
                    'read_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]],
                ['admin_id', 'order_id'],
                ['read_at', 'updated_at']
            );
        } else {
            DB::table('admin_order_reads')->where($readKey)->delete();
        }

        $this->audit(
            $isRead ? 'marketplace.order.reviewed' : 'marketplace.order.unread',
            $order,
            ['is_read' => $isRead],
        );

        return response()->json([
            'message' => __($isRead ? 'admin.order_marked_reviewed' : 'admin.order_marked_unread'),
            'is_read' => $isRead,
        ]);
    }

    public function sendNote(Request $request, Order $order): JsonResponse
    {
        $data = $request->validate([
            'note' => ['required', 'string', 'max:2000'],
        ]);
        $buyer = $order->user()->with('profile')->firstOrFail();
        $locale = $buyer->profile?->locale;
        $locale = in_array($locale, ['ar', 'en'], true) ? $locale : 'en';

        $buyer->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'marketplace_order_note',
            'data' => [
                'title' => __('ui.order_note_notification_title', ['order_number' => $order->order_number], $locale),
                'body' => $data['note'],
                'url' => route('user.orders.show', $order),
                'order_id' => $order->id,
                'order_number' => $order->order_number,
            ],
        ]);
        $this->audit('marketplace.order.note_sent', $order, ['buyer_id' => $buyer->id]);

        return response()->json(['message' => __('admin.order_note_sent')]);
    }

    public function approve(Order $order): JsonResponse
    {
        $approved = DB::transaction(function () use ($order): bool {
            $lockedOrder = Order::query()
                ->with('user.profile')
                ->whereKey($order->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedOrder->approved_at) {
                return false;
            }

            abort_if($lockedOrder->status !== 'pending', 422, __('admin.order_not_approvable'));

            $approvedAt = now();
            $lockedOrder->forceFill(['approved_at' => $approvedAt])->save();
            $locale = $lockedOrder->user->profile?->locale;
            $locale = in_array($locale, ['ar', 'en'], true) ? $locale : 'en';
            $lockedOrder->user->notifications()->create([
                'id' => (string) Str::uuid(),
                'type' => 'marketplace_order_approved',
                'data' => [
                    'title' => __('ui.order_approval_notification_title', [], $locale),
                    'body' => __('ui.order_approval_notification_body', [], $locale),
                    'url' => route('user.orders.show', $lockedOrder),
                    'order_id' => $lockedOrder->id,
                    'order_number' => $lockedOrder->order_number,
                ],
            ]);

            $this->audit('marketplace.order.approved', $lockedOrder, [
                'approved_at' => $approvedAt->toIso8601String(),
            ]);

            return true;
        });

        return response()->json([
            'message' => $approved ? __('admin.order_approved_message') : __('admin.order_already_approved'),
            'approved' => true,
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
