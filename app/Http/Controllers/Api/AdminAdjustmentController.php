<?php

namespace App\Http\Controllers\Api;

use App\Models\PointTransaction;
use App\Models\Profile;
use App\Models\SaleFinancialAdjustment;
use App\Models\SaleFinancialRecord;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminAdjustmentController extends AdminApiController
{
    public function wallet(Request $request): JsonResponse
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'points' => ['required', 'integer', 'min:-100000', 'max:100000', 'not_in:0'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        [$transaction, $balanceBefore] = DB::transaction(function () use ($data): array {
            $profile = Profile::query()
                ->where('user_id', $data['user_id'])
                ->lockForUpdate()
                ->firstOrFail();
            $balanceBefore = (int) $profile->points_balance;
            $balanceAfter = $balanceBefore + (int) $data['points'];

            if ($balanceAfter < 0) {
                throw ValidationException::withMessages([
                    'points' => __('admin.adjustment_cannot_make_wallet_negative'),
                ]);
            }

            $profile->update(['points_balance' => $balanceAfter]);
            $transaction = PointTransaction::create([
                'user_id' => $profile->user_id,
                'type' => 'adjustment',
                'points' => $data['points'],
                'balance_after' => $balanceAfter,
                'description' => $data['reason'],
            ]);

            $this->audit('wallet.adjustment.created', $transaction, [
                'points' => (int) $data['points'],
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'reason' => $data['reason'],
            ]);

            return [$transaction, $balanceBefore];
        });

        return response()->json([
            'data' => [
                'transaction_id' => $transaction->id,
                'user_id' => $transaction->user_id,
                'points' => $transaction->points,
                'balance_before' => $balanceBefore,
                'balance_after' => $transaction->balance_after,
                'reason' => $transaction->description,
            ],
            'message' => __('admin.wallet_adjustment_saved'),
        ], 201);
    }

    public function sale(Request $request, SaleFinancialRecord $sale): JsonResponse
    {
        $data = $request->validate([
            'sale_delta' => ['required', 'numeric', 'between:-99999999.99,99999999.99', 'decimal:0,2'],
            'commission_delta' => ['required', 'numeric', 'between:-99999999.99,99999999.99', 'decimal:0,2'],
            'seller_net_delta' => ['required', 'numeric', 'between:-99999999.99,99999999.99', 'decimal:0,2'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $adjustment = DB::transaction(function () use ($request, $sale, $data): SaleFinancialAdjustment {
            $lockedSale = SaleFinancialRecord::query()
                ->whereKey($sale->id)
                ->lockForUpdate()
                ->firstOrFail();
            $previous = $lockedSale->adjustments()->lockForUpdate()->get();

            $saleDelta = $this->toCents($data['sale_delta']);
            $commissionDelta = $this->toCents($data['commission_delta']);
            $sellerNetDelta = $this->toCents($data['seller_net_delta']);

            if ($saleDelta !== $commissionDelta + $sellerNetDelta) {
                throw ValidationException::withMessages([
                    'sale_delta' => __('admin.adjustment_amounts_must_balance'),
                ]);
            }

            $totals = [
                'sale_amount' => $this->toCents($lockedSale->sale_amount)
                    + $previous->sum(fn (SaleFinancialAdjustment $item): int => $this->toCents($item->sale_delta))
                    + $saleDelta,
                'commission_amount' => $this->toCents($lockedSale->commission_amount)
                    + $previous->sum(fn (SaleFinancialAdjustment $item): int => $this->toCents($item->commission_delta))
                    + $commissionDelta,
                'seller_net_amount' => $this->toCents($lockedSale->seller_net_amount)
                    + $previous->sum(fn (SaleFinancialAdjustment $item): int => $this->toCents($item->seller_net_delta))
                    + $sellerNetDelta,
            ];

            if (min($totals) < 0) {
                throw ValidationException::withMessages([
                    'sale_delta' => __('admin.adjustment_cannot_make_sale_negative'),
                ]);
            }

            $adjustment = $lockedSale->adjustments()->create([
                'admin_id' => $request->user()->id,
                'sale_delta' => $this->fromCents($saleDelta),
                'commission_delta' => $this->fromCents($commissionDelta),
                'seller_net_delta' => $this->fromCents($sellerNetDelta),
                'reason' => $data['reason'],
            ]);

            $this->audit('sale_financial.adjustment.created', $adjustment, [
                'sale_delta' => $adjustment->sale_delta,
                'commission_delta' => $adjustment->commission_delta,
                'seller_net_delta' => $adjustment->seller_net_delta,
                'reason' => $adjustment->reason,
                'sale_financial_record_id' => $lockedSale->id,
            ]);

            return $adjustment;
        });

        return response()->json([
            'data' => [
                'id' => $adjustment->id,
                'sale_financial_record_id' => $adjustment->sale_financial_record_id,
                'sale_delta' => (string) $adjustment->sale_delta,
                'commission_delta' => (string) $adjustment->commission_delta,
                'seller_net_delta' => (string) $adjustment->seller_net_delta,
                'reason' => $adjustment->reason,
            ],
            'message' => __('admin.sale_adjustment_saved'),
        ], 201);
    }

    private function toCents(string|int|float $value): int
    {
        $value = trim((string) $value);
        $negative = str_starts_with($value, '-');
        $value = ltrim($value, '+-');
        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');
        $cents = ((int) $whole * 100) + (int) str_pad(substr($fraction, 0, 2), 2, '0');

        return $negative ? -$cents : $cents;
    }

    private function fromCents(int $cents): string
    {
        $sign = $cents < 0 ? '-' : '';
        $absolute = abs($cents);

        return $sign.intdiv($absolute, 100).'.'.str_pad((string) ($absolute % 100), 2, '0', STR_PAD_LEFT);
    }
}
