<?php

namespace App\Services\Catalog;

use App\Models\Promotion;
use Botble\Ecommerce\Models\Currency;
use Botble\Ecommerce\Models\Product;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Additive V2 Live Status Service (POST /api/v2/products/live-status).
 *
 * Replaces the ~240-360 per-product N+1 Promotion::whereHas SQL loop in legacy getProductsLiveStatus() with:
 *   1. 100% Real-Time Primary-Key Eloquent Lookup on `ec_products` (NEVER cached — 0s stock/price delay).
 *   2. Eloquent Eager-Loaded Active Discount Map cached with exact-second Promotion boundary expiry
 *      + 5s promotions version fingerprint (0 Promotion SQL queries during traffic bursts).
 */
class LiveProductStatusV2Service
{
    public const DISCOUNT_FP_GATE_KEY = 'live_status:v2:promo_fp_gate';
    public const DISCOUNT_MAP_CACHE_PREFIX = 'live_status:v2:discount_map:';

    /**
     * @param  array<int|string>  $rawProductIds
     * @return array<int, array<string, mixed>>
     */
    public function getLiveStatus(array $rawProductIds): array
    {
        $productIds = array_values(array_unique(array_filter(
            array_map(static fn ($id): int => (int) $id, $rawProductIds),
            static fn (int $id): bool => $id > 0
        )));

        if (empty($productIds)) {
            return [];
        }

        // Cap batch size defensively
        if (count($productIds) > 500) {
            $productIds = array_slice($productIds, 0, 500);
        }

        $decimals = Cache::remember('header_search:v2:currency_decimals', 3600, static function (): int {
            $currency = Currency::query()->select('decimals')->where('is_default', 1)->first();
            return (int) ($currency->decimals ?? 2);
        });

        // 1. 100% Real-time Primary-Key lookup on ec_products (never cached -> 0s stock/price staleness)
        $products = Product::query()
            ->whereIn('id', $productIds)
            ->where('status', 'published')
            ->get(['id', 'quantity', 'price', 'sale_price', 'maximum_order_quantity']);

        if ($products->isEmpty()) {
            return [];
        }

        // 2. Active promotion discount map (0 SQL queries on warm burst, exact-second boundary expiry)
        $discountMap = $this->getActiveDiscountMap();

        $result = [];
        foreach ($products as $prod) {
            $pid = (int) $prod->id;

            $result[] = [
                'product_id'             => $pid,
                'product_qty'            => (int) ($prod->quantity ?? 0),
                'price'                  => number_format((float) $prod->price, $decimals, '.', ''),
                'sale_price'             => $prod->sale_price,
                'maximum_order_quantity' => $prod->maximum_order_quantity,
                'discount'               => $discountMap[$pid] ?? null,
            ];
        }

        return $result;
    }

    /**
     * Build or retrieve `product_id => discountPayload` for all currently active discount promotions.
     *
     * @return array<int, array<string, mixed>>
     */
    private function getActiveDiscountMap(): array
    {
        $promoFp = Cache::remember(self::DISCOUNT_FP_GATE_KEY, 5, function (): string {
            return $this->computePromotionsFingerprint();
        });

        $ttl = $this->computePromoBoundaryTtlSeconds(300);
        if ($ttl <= 0) {
            return $this->buildActiveDiscountMap();
        }

        return Cache::remember(
            self::DISCOUNT_MAP_CACHE_PREFIX . $promoFp,
            $ttl,
            fn (): array => $this->buildActiveDiscountMap()
        );
    }

    /**
     * Single Eloquent eager-loaded query fetching all currently active 'discount' promotions.
     *
     * @return array<int, array<string, mixed>>
     */
    private function buildActiveDiscountMap(): array
    {
        $now = now();

        $activePromotions = Promotion::query()
            ->where('type', 'discount')
            ->where('start_date', '<=', $now)
            ->where('end_date', '>=', $now)
            ->with([
                'discountRules' => fn ($q) => $q->select('id', 'promotion_id', 'apply_to', 'percentage'),
                'discountRules.individualRules' => fn ($q) => $q
                    ->select('discount_rule_id', 'product_id', 'value', 'discount_type', 'final_price', 'product_price'),
                'discountRules.products' => fn ($q) => $q
                    ->select('discount_rule_id', 'product_id'),
            ])
            ->get();

        $individualDiscounts = [];
        $groupDiscounts = [];

        foreach ($activePromotions as $promotion) {
            $startStr = $promotion->start_date->format('Y-m-d H:i:s');
            $endStr = $promotion->end_date->format('Y-m-d H:i:s');
            $showTimer = (bool) ($promotion->show_timer ?? false);

            foreach ($promotion->discountRules as $rule) {
                if ($rule->apply_to === 'individual') {
                    foreach ($rule->individualRules as $indRule) {
                        $pid = (int) $indRule->product_id;
                        // Preserve first-matched priority matching legacy ->first() behavior
                        if (!isset($individualDiscounts[$pid])) {
                            $individualDiscounts[$pid] = [
                                'value'         => (int) $indRule->value,
                                'discount_type' => $indRule->discount_type,
                                'final_price'   => $indRule->final_price,
                                'start_date'    => $startStr,
                                'end_date'      => $endStr,
                                'show_timer'    => $showTimer,
                            ];
                        }
                    }
                } else {
                    foreach ($rule->products as $dp) {
                        $pid = (int) $dp->product_id;
                        if (!isset($groupDiscounts[$pid])) {
                            $groupDiscounts[$pid] = [
                                'value'         => (int) $rule->percentage,
                                'discount_type' => 'percent',
                                'start_date'    => $startStr,
                                'end_date'      => $endStr,
                                'show_timer'    => $showTimer,
                            ];
                        }
                    }
                }
            }
        }

        // Individual discount takes precedence over group discount (exact parity with legacy getProductsLiveStatus)
        return $individualDiscounts + $groupDiscounts;
    }

    /**
     * Detect any admin create/edit/delete across promotions and discount rule tables.
     */
    private function computePromotionsFingerprint(): string
    {
        $promoMeta = Promotion::withDeleted()
            ->where('type', 'discount')
            ->selectRaw('COUNT(*) as cnt, COALESCE(MAX(updated_at), "") as max_upd')
            ->first();

        $ruleCnt = DB::table('discount_rules')->count();
        $indCnt = DB::table('discount_individual_rules')->count();
        $grpCnt = DB::table('discount_products')->count();

        return md5(implode('|', [
            $promoMeta->cnt ?? 0,
            $promoMeta->max_upd ?? '',
            $ruleCnt,
            $indCnt,
            $grpCnt,
        ]));
    }

    /**
     * Cap cache TTL at the exact second the next discount Promotion starts or expires.
     */
    private function computePromoBoundaryTtlSeconds(int $maxSeconds = 300): int
    {
        $now = now();

        $nextBoundary = (int) Cache::remember('live_status:v2:next_discount_boundary', 10, static function () use ($now): int {
            $nextStart = Promotion::query()
                ->where('type', 'discount')
                ->where('start_date', '>', $now)
                ->min('start_date');

            $nextEnd = Promotion::query()
                ->where('type', 'discount')
                ->where('start_date', '<=', $now)
                ->where('end_date', '>', $now)
                ->min('end_date');

            $candidates = array_filter([
                $nextStart ? strtotime((string) $nextStart) : null,
                $nextEnd ? strtotime((string) $nextEnd) : null,
            ]);

            return !empty($candidates) ? (int) min($candidates) : 0;
        });

        if ($nextBoundary <= 0) {
            return $maxSeconds;
        }

        $remaining = $nextBoundary - $now->timestamp;

        return $remaining <= 0 ? 0 : min($maxSeconds, $remaining);
    }
}
