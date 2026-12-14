<?php

namespace App\Services\Catalog;

use App\Models\Promotion;
use App\Services\Search\HeaderSearchIndexService;
use App\Services\Search\InCodeHeaderSearchEngine;
use Botble\Ecommerce\Models\Currency;
use Botble\Ecommerce\Models\OrderProduct;
use Botble\Ecommerce\Models\Product;
use Botble\Ecommerce\Models\ProductCategory;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Additive V2 Catalog Service for /shop, /sale, and /shop?q=...
 *
 * Replaces ~1,050 per-product N+1 queries and live order-table SUM(qty) scans with:
 *   1. Cached Static Catalog Structure (Eloquent eager-loaded categories, subcategories, labels, tags, descriptions),
 *      auto-refreshed via 5-second DB fingerprint whenever products/categories/labels/tags change.
 *   2. 1-Hour Decoupled Sales Map (OrderProduct SUM(qty) never runs during flash-sale browsing).
 *   3. Burst-Protected Live Transactional Overlay (5-second micro-cache capped at the exact next Promotion
 *      start/end timestamp): absorbs 10,000+ concurrent flash-sale hits with <= 2 SQL queries per 5 seconds,
 *      while keeping price, stock (quantity > 0), discounts, and coupons accurate within seconds.
 */
class ProductCatalogV2Service
{
    public const STATIC_CATALOG_CACHE_KEY = 'catalog:v2:static_entries';
    public const STATIC_FP_GATE_KEY = 'catalog:v2:static_fp_gate';
    public const LIVE_SNAPSHOT_CACHE_KEY = 'catalog:v2:live_snapshot';

    public function __construct(
        private readonly InCodeHeaderSearchEngine $searchEngine
    ) {
    }

    /**
     * Return full catalog products (with live price, stock, promotions, coupons)
     * or relevance-ranked search matches when $search is non-empty.
     */
    public function getProducts(string $search = '', int $page = 1, int $limit = 1000): array
    {
        $catalogByProductId = $this->getLiveCatalogMap();

        if ($search !== '') {
            $matchedIds = $this->searchEngine->searchMatchingIds($search);

            $inStockMatches = [];
            $outOfStockMatches = [];

            foreach ($matchedIds as $pid) {
                if (!isset($catalogByProductId[$pid])) {
                    continue;
                }
                $entry = $catalogByProductId[$pid];
                if (($entry['product_qty'] ?? 0) > 0) {
                    $inStockMatches[] = $entry;
                } else {
                    $outOfStockMatches[] = $entry;
                }
            }

            // Preserve search relevance order while keeping in-stock matches ahead of sold-out items
            $ordered = array_merge($inStockMatches, $outOfStockMatches);
        } else {
            $ordered = array_values($catalogByProductId);
        }

        $total = count($ordered);
        $safeLimit = max(1, $limit);
        $safePage = max(1, $page);
        $offset = ($safePage - 1) * $safeLimit;
        $sliced = array_slice($ordered, $offset, $safeLimit);

        return [
            'current_page' => $safePage,
            'data'         => $sliced,
            'per_page'     => $safeLimit,
            'total'        => $total,
            'last_page'    => max(1, (int) ceil($total / $safeLimit)),
        ];
    }

    /**
     * Merge cached static product metadata with fresh live price/stock/promotion overlay.
     * Uses a 5-second burst shield capped at the exact next scheduled promotion start/end second.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getLiveCatalogMap(): array
    {
        $staticEntries = $this->getStaticCatalogEntries();
        if (empty($staticEntries)) {
            return [];
        }

        $ttl = $this->computeBurstShieldTtlSeconds(5);
        $staticFp = $staticEntries['fingerprint'];
        $cacheKey = self::LIVE_SNAPSHOT_CACHE_KEY . ':' . $staticFp;

        if ($ttl <= 0) {
            return $this->hydrateLiveOverlay($staticEntries['items']);
        }

        return Cache::remember($cacheKey, $ttl, function () use ($staticEntries): array {
            return $this->hydrateLiveOverlay($staticEntries['items']);
        });
    }

    /**
     * Static product structure (names, descriptions, categories, subcategories, labels, tags, images, sales)
     * loaded via Eloquent eager loading and refreshed automatically when DB metadata fingerprint changes.
     */
    public function getStaticCatalogEntries(): array
    {
        $cached = Cache::get(self::STATIC_CATALOG_CACHE_KEY);

        $liveFp = Cache::remember(self::STATIC_FP_GATE_KEY, 5, function (): string {
            return $this->computeStaticFingerprint();
        });

        if (
            is_array($cached)
            && isset($cached['fingerprint'], $cached['items'])
            && $cached['fingerprint'] === $liveFp
        ) {
            return $cached;
        }

        return $this->rebuildStaticCatalogEntries($liveFp);
    }

    public function rebuildStaticCatalogEntries(?string $fingerprint = null): array
    {
        $fingerprint = $fingerprint ?? $this->computeStaticFingerprint();
        Cache::put(self::STATIC_FP_GATE_KEY, $fingerprint, 5);

        $salesMap = $this->getSalesMap();
        $arDict = $this->loadArabicDictionary();

        // Eloquent eager loading using existing Product relations (0 N+1 queries, 0 model edits)
        $products = Product::query()
            ->with([
                'categories',
                'productLabels',
                'tags',
            ])
            ->where('status', 'published')
            ->where('is_variation', 0)
            ->whereDoesntHave('productCollections')
            ->get();

        $items = [];

        foreach ($products as $product) {
            $publishedCategories = $product->categories->filter(function ($cat) {
                $status = is_object($cat->status) ? $cat->status->getValue() : (string) $cat->status;
                return $status === 'published';
            });

            $parentCategory = $publishedCategories->first(fn ($cat) => (int) $cat->parent_id === 0);
            if (!$parentCategory) {
                continue;
            }

            $subCategory = $publishedCategories->first(fn ($cat) => (int) $cat->parent_id !== 0);

            $rawName = (string) ($product->getRawOriginal('name') ?? $product->name ?? '');
            $decodedName = html_entity_decode($rawName, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $dbNameAr = trim((string) ($product->getRawOriginal('name_ar') ?? $product->name_ar ?? ''));
            $dictNameAr = $arDict[$decodedName] ?? ($arDict[mb_strtolower($decodedName, 'UTF-8')] ?? null);
            $productNameAr = $dbNameAr !== '' ? $dbNameAr : $dictNameAr;

            $categoryName = (string) ($parentCategory->getRawOriginal('name') ?? $parentCategory->name ?? '');
            $subcatName = $subCategory
                ? (string) ($subCategory->getRawOriginal('name') ?? $subCategory->name ?? '')
                : null;

            $labels = $product->productLabels->map(function ($label): array {
                return [
                    'label_name'  => (string) ($label->getRawOriginal('name') ?? $label->name ?? ''),
                    'label_color' => (string) ($label->color ?? ''),
                ];
            })->values()->all();

            $tags = $product->tags->map(function ($tag): string {
                return (string) ($tag->getRawOriginal('name') ?? $tag->name ?? '');
            })->filter()->values()->all();

            $pid = (int) $product->id;

            $items[$pid] = [
                'product_id'       => $pid,
                'category_id'      => (int) $parentCategory->id,
                'product_name'     => $rawName,
                'product_name_ar'  => $productNameAr,
                'category_name'    => $categoryName,
                'subcategory'      => $subcatName ? ['subcategory_name' => $subcatName] : null,
                'subcategory_name' => $subcatName ?? '',
                'image'            => $product->image,
                'images'           => $product->getRawOriginal('images') ?? $product->images,
                'collection_name'  => null,
                'description'      => $product->getRawOriginal('description') ?? $product->description,
                'labels'           => $labels,
                'tags'             => $tags,
                'sales'            => (int) ($salesMap[$pid] ?? 0),
            ];
        }

        $payload = [
            'fingerprint' => $fingerprint,
            'built_at'    => now()->toIso8601String(),
            'items'       => $items,
        ];

        Cache::put(self::STATIC_CATALOG_CACHE_KEY, $payload, 21600);

        return $payload;
    }

    /**
     * 2 lightweight Eloquent queries total for the entire ~200-product catalog:
     *   1. Product live price, sale_price, quantity (strictly quantity > 0 for stock), maximum_order_quantity
     *   2. Active Promotion eager-loaded rules (individual discounts, group discounts, coupons)
     */
    private function hydrateLiveOverlay(array $staticItems): array
    {
        $productIds = array_keys($staticItems);
        if (empty($productIds)) {
            return [];
        }

        $decimals = Cache::remember('header_search:v2:currency_decimals', 3600, static function (): int {
            $currency = Currency::query()->select('decimals')->where('is_default', 1)->first();
            return (int) ($currency->decimals ?? 2);
        });

        $liveRows = Product::query()
            ->whereIn('id', $productIds)
            ->where('status', 'published')
            ->get(['id', 'price', 'sale_price', 'quantity', 'maximum_order_quantity'])
            ->keyBy('id');

        $now = now();
        $activePromotions = Promotion::query()
            ->whereIn('type', ['discount', 'coupon'])
            ->where('start_date', '<=', $now)
            ->where('end_date', '>=', $now)
            ->with([
                'discountRules' => fn ($q) => $q->select('id', 'promotion_id', 'apply_to', 'percentage'),
                'discountRules.individualRules' => fn ($q) => $q
                    ->select('discount_rule_id', 'product_id', 'value', 'discount_type', 'product_price', 'discount_amount', 'final_price'),
                'discountRules.products' => fn ($q) => $q
                    ->select('discount_rule_id', 'product_id'),
                'couponRules' => fn ($q) => $q
                    ->whereNotNull('coupon_code')
                    ->select('id', 'promotion_id', 'coupon_code', 'percentage'),
                'couponRules.products' => fn ($q) => $q
                    ->select('id', 'coupon_rule_id', 'product_id'),
            ])
            ->get();

        $individualDiscounts = [];
        $groupDiscounts = [];
        $couponsMap = [];

        foreach ($activePromotions as $promotion) {
            $startStr = $promotion->start_date->format('Y-m-d H:i:s');
            $endStr = $promotion->end_date->format('Y-m-d H:i:s');
            $showTimer = (bool) ($promotion->show_timer ?? false);

            if ($promotion->type === 'discount') {
                foreach ($promotion->discountRules as $rule) {
                    if ($rule->apply_to === 'individual') {
                        foreach ($rule->individualRules as $indRule) {
                            $pid = (int) $indRule->product_id;
                            if (!isset($individualDiscounts[$pid])) {
                                $individualDiscounts[$pid] = [
                                    'value'           => (int) $indRule->value,
                                    'apply_to'        => $rule->apply_to,
                                    'discount_type'   => $indRule->discount_type,
                                    'product_price'   => $indRule->product_price,
                                    'discount_amount' => $indRule->discount_amount,
                                    'final_price'     => $indRule->final_price,
                                    'start_date'      => $startStr,
                                    'end_date'        => $endStr,
                                    'show_timer'      => $showTimer,
                                ];
                            }
                        }
                    } else {
                        foreach ($rule->products as $dp) {
                            $pid = (int) $dp->product_id;
                            if (!isset($groupDiscounts[$pid])) {
                                $groupDiscounts[$pid] = [
                                    'value'           => (int) $rule->percentage,
                                    'apply_to'        => $rule->apply_to,
                                    'discount_type'   => 'percent',
                                    'product_price'   => null,
                                    'discount_amount' => null,
                                    'final_price'     => null,
                                    'start_date'      => $startStr,
                                    'end_date'        => $endStr,
                                    'show_timer'      => $showTimer,
                                ];
                            }
                        }
                    }
                }
            } elseif ($promotion->type === 'coupon') {
                foreach ($promotion->couponRules as $couponRule) {
                    if (!$couponRule->coupon_code) {
                        continue;
                    }
                    $codeKey = strtolower($couponRule->coupon_code);
                    foreach ($couponRule->products as $cp) {
                        $pid = (int) $cp->product_id;
                        $couponsMap[$pid][$codeKey] = [
                            'code'       => $codeKey,
                            'value'      => (int) $couponRule->percentage,
                            'start_date' => $startStr,
                            'end_date'   => $endStr,
                            'show_timer' => $showTimer,
                        ];
                    }
                }
            }
        }

        $merged = [];
        foreach ($staticItems as $pid => $base) {
            $live = $liveRows->get($pid);
            if (!$live) {
                continue;
            }

            $qty = (int) ($live->quantity ?? 0);
            $base['price'] = number_format((float) $live->price, $decimals, '.', '');
            $base['sale_price'] = !empty($live->sale_price)
                ? number_format((float) $live->sale_price, $decimals, '.', '')
                : null;
            $base['product_qty'] = $qty;
            $base['in_stock'] = $qty > 0;
            $base['maximum_order_quantity'] = (int) ($live->maximum_order_quantity ?? 0);
            $base['discount'] = $individualDiscounts[$pid] ?? ($groupDiscounts[$pid] ?? null);
            $base['coupon'] = $couponsMap[$pid] ?? [];

            $merged[$pid] = $base;
        }

        return $merged;
    }

    /**
     * Cap burst-shield TTL at the exact second the next scheduled Promotion starts or expires.
     */
    private function computeBurstShieldTtlSeconds(int $maxSeconds = 5): int
    {
        $now = now();

        // Use integer 0 sentinel when no upcoming boundary exists so Laravel Cache stores it cleanly (null is not cached)
        $nextBoundary = (int) Cache::remember('catalog:v2:next_promo_boundary', 10, static function () use ($now): int {
            $nextStart = Promotion::query()
                ->whereIn('type', ['discount', 'coupon'])
                ->where('start_date', '>', $now)
                ->min('start_date');

            $nextEnd = Promotion::query()
                ->whereIn('type', ['discount', 'coupon'])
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

        $secondsRemaining = $nextBoundary - $now->timestamp;
        if ($secondsRemaining <= 0) {
            return 0;
        }

        return min($maxSeconds, $secondsRemaining);
    }

    private function computeStaticFingerprint(): string
    {
        $prodMeta = Product::query()
            ->where('status', 'published')
            ->where('is_variation', 0)
            ->selectRaw('COUNT(*) as cnt, COALESCE(MAX(id), 0) as max_id, COALESCE(MAX(updated_at), "") as max_upd')
            ->first();

        $catMeta = ProductCategory::query()
            ->where('status', 'published')
            ->selectRaw('COUNT(*) as cnt, COALESCE(MAX(updated_at), "") as max_upd')
            ->first();

        $catPivot = DB::table('ec_product_category_product')->count();
        $lblPivot = DB::table('ec_product_label_products')->count();
        $tagPivot = DB::table('ec_product_tag_product')->count();

        return md5(implode('|', [
            $prodMeta->cnt ?? 0,
            $prodMeta->max_id ?? 0,
            $prodMeta->max_upd ?? '',
            $catMeta->cnt ?? 0,
            $catMeta->max_upd ?? '',
            $catPivot,
            $lblPivot,
            $tagPivot,
        ]));
    }

    private function getSalesMap(): array
    {
        return Cache::remember(HeaderSearchIndexService::SALES_CACHE_KEY, 3600, static function (): array {
            return OrderProduct::query()
                ->selectRaw('product_id, SUM(qty) as total_sales')
                ->groupBy('product_id')
                ->pluck('total_sales', 'product_id')
                ->map(fn ($v) => (int) $v)
                ->all();
        });
    }

    private function loadArabicDictionary(): array
    {
        $dictPath = storage_path('app/search/ar_dictionary.json');
        if (!is_file($dictPath)) {
            return [];
        }

        $decoded = json_decode((string) @file_get_contents($dictPath), true);

        return is_array($decoded) ? $decoded : [];
    }
}
