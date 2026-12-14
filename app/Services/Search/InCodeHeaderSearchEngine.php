<?php

namespace App\Services\Search;

use App\Models\Promotion;
use Botble\Ecommerce\Models\Currency;
use Botble\Ecommerce\Models\Product;
use Illuminate\Support\Facades\Cache;

class InCodeHeaderSearchEngine
{
    /**
     * Tier base weights:
     *   t1: Product Name (EN / AR / Name Synonyms)
     *   t2: Exact SKU / Barcode (0 typos)
     *   t3: Fragrance Notes (Top/Heart/Base EN/AR) & Olfactory Family
     *   t4: Category, Subcategory, Collection, Labels, Tags, Size, Occasion
     */
    private const TIER_WEIGHTS = [
        't1' => ['phrase' => 130.0, 'exact' => 95.0, 'prefix' => 80.0, 'skeleton' => 72.0, 'fuzzy1' => 62.0, 'fuzzy2' => 52.0],
        't2' => ['phrase' => 110.0, 'exact' => 100.0, 'prefix' => 85.0, 'skeleton' => 0.0,  'fuzzy1' => 0.0,  'fuzzy2' => 0.0],
        't3' => ['phrase' => 58.0,  'exact' => 50.0, 'prefix' => 38.0, 'skeleton' => 35.0, 'fuzzy1' => 28.0, 'fuzzy2' => 0.0],
        't4' => ['phrase' => 46.0,  'exact' => 40.0, 'prefix' => 30.0, 'skeleton' => 28.0, 'fuzzy1' => 24.0, 'fuzzy2' => 0.0],
    ];

    private const MIN_SCORE_THRESHOLD = 26.0;

    public function __construct(
        private readonly HeaderSearchIndexService $indexService
    ) {
    }

    /**
     * Stage-1 only search returning all matching product IDs ordered by relevance + sales rank.
     * Used by GET|POST /api/v2/all-products when ?q= / search is provided on /shop?q=...
     *
     * @return int[]
     */
    public function searchMatchingIds(string $rawKeyword): array
    {
        $scored = $this->scoreCatalog($rawKeyword);

        return array_values(array_map(static fn (array $row): int => (int) $row['product_id'], $scored));
    }

    /**
     * Two-stage search for Header Suggestions:
     *  - Stage 1: Score static cached text index in RAM (< 2ms, 0 SQL queries) to pick top candidate IDs.
     *  - Stage 2: Hydrate 100% LIVE price, stock, active promotion, and coupons from MySQL via Primary Key
     *             for ONLY those top candidate IDs (< 2ms), sort in-stock first, and return top $limit items.
     */
    public function suggest(string $rawKeyword, int $limit = 8): array
    {
        $scored = $this->scoreCatalog($rawKeyword);
        $totalMatched = count($scored);

        if ($totalMatched === 0) {
            return [
                'total' => 0,
                'data'  => [],
            ];
        }

        $candidatePool = array_slice($scored, 0, max($limit + 6, 14));

        // ── STAGE 2: 100% Live MySQL Price, Stock & Promotion Hydration ───────────
        $hydrated = $this->hydrateLiveTransactionalData($candidatePool);
        $finalItems = array_slice($hydrated, 0, $limit);

        return [
            'total' => $totalMatched,
            'data'  => $finalItems,
        ];
    }

    /**
     * Run Stage-1 in-memory relevance scoring across the static cached index (0 SQL queries).
     */
    private function scoreCatalog(string $rawKeyword): array
    {
        $normalizedPhrase = SearchNormalizer::normalizeText($rawKeyword);
        $queryTokens = SearchNormalizer::tokenize($rawKeyword, true);

        if ($normalizedPhrase === '' || empty($queryTokens)) {
            return [];
        }

        // Precompute skeleton & allowed typos per query token once
        $compiledQueryTokens = [];
        foreach ($queryTokens as $tok) {
            $len = mb_strlen($tok, 'UTF-8');
            $compiledQueryTokens[] = [
                'token'    => $tok,
                'len'      => $len,
                'skeleton' => SearchNormalizer::phoneticSkeleton($tok),
                'maxTypos' => SearchNormalizer::allowedTyposForLength($len),
            ];
        }

        $indexItems = $this->indexService->getIndex();
        $tokenCount = count($compiledQueryTokens);
        $minRequiredTokens = $tokenCount <= 2 ? $tokenCount : (int) ceil($tokenCount * 0.6);

        $scored = [];

        foreach ($indexItems as $productId => $entry) {
            $idx = $entry['index'];
            $meta = $entry['meta'];

            $phraseBonus = $this->scorePhraseMatch($normalizedPhrase, $idx);
            $matchedTokens = 0;
            $tokenScoreSum = 0.0;
            $matchedInTier1 = false;

            foreach ($compiledQueryTokens as $qt) {
                $bestForToken = 0.0;
                $hitT1 = false;

                foreach (self::TIER_WEIGHTS as $tierKey => $weights) {
                    // Skip lower tiers when current best score already exceeds the max possible token score of this tier
                    if ($bestForToken >= $weights['exact']) {
                        continue;
                    }
                    $allowFuzzyInTier = ($tierKey === 't1') || ($qt['len'] >= 5);
                    $tierScore = $this->scoreTokenAgainstTier($qt, $idx[$tierKey], $weights, $allowFuzzyInTier, $tierKey === 't1');
                    if ($tierScore > $bestForToken) {
                        $bestForToken = $tierScore;
                        if ($tierKey === 't1') {
                            $hitT1 = true;
                        }
                    }
                }

                if ($bestForToken > 0.0) {
                    $matchedTokens++;
                    $tokenScoreSum += $bestForToken;
                    if ($hitT1) {
                        $matchedInTier1 = true;
                    }
                }
            }

            if ($matchedTokens === 0 && $phraseBonus === 0.0) {
                continue;
            }

            // Multi-word precision rule:
            // Require matching the required number of query tokens, EXCEPT when at least one token
            // strongly matched Tier 1 (Product Name) — e.g. "ابو شيخ" or "تن شيخ" where "شيخ" is in the title.
            if ($tokenCount > 1 && $matchedTokens < $minRequiredTokens && $phraseBonus === 0.0 && !$matchedInTier1) {
                continue;
            }

            $totalScore = $phraseBonus + $tokenScoreSum;

            if ($tokenCount > 1) {
                if ($matchedTokens === $tokenCount) {
                    // Full coverage bonus ("bin sheikh", "بم شيخ", "muskh and rozez", "roses oud")
                    $totalScore *= 1.45;
                } else {
                    // Partial token match penalty so full matches always dominate, while keeping strong Tier-1 partial hits alive
                    $penaltyFactor = $matchedInTier1 ? 0.65 : 0.55;
                    $totalScore *= ($penaltyFactor * ($matchedTokens / $tokenCount));
                }
            }

            if ($totalScore < self::MIN_SCORE_THRESHOLD) {
                continue;
            }

            // Add historical popularity tie-breaker (bounded 0..15 pts)
            $salesBoost = min(15.0, log1p(max(0, (int) $meta['sales'])) * 2.5);

            $scored[] = [
                'product_id' => $productId,
                'text_score' => $totalScore,
                'base_rank'  => $totalScore + $salesBoost,
                'meta'       => $meta,
            ];
        }

        if (empty($scored)) {
            return [];
        }

        // Relative relevance cutoff: when strong Product Name matches exist (e.g. >= 95 pts),
        // prune weak peripheral hits (< 35% of top text score) so "total" reflects true matches.
        $maxTextScore = max(array_column($scored, 'text_score'));
        if ($maxTextScore >= 95.0) {
            $dynamicFloor = max(self::MIN_SCORE_THRESHOLD, $maxTextScore * 0.35);
            $scored = array_values(array_filter(
                $scored,
                static fn (array $row): bool => $row['text_score'] >= $dynamicFloor
            ));
        }

        usort($scored, static fn (array $a, array $b): int => $b['base_rank'] <=> $a['base_rank']);

        return $scored;
    }

    /**
     * Exact / substring phrase check across tiers (rewards exact perfume title matches).
     */
    private function scorePhraseMatch(string $normalizedQuery, array $idx): float
    {
        if (mb_strlen($normalizedQuery, 'UTF-8') < 2) {
            return 0.0;
        }

        foreach ($idx['t1']['phrases'] as $p) {
            if ($p === $normalizedQuery) {
                return self::TIER_WEIGHTS['t1']['phrase'];
            }
            if (str_starts_with($p, $normalizedQuery . ' ') || str_starts_with($p, $normalizedQuery)) {
                return self::TIER_WEIGHTS['t1']['phrase'] * 0.75;
            }
        }

        foreach ($idx['t2']['phrases'] as $skuPhrase) {
            if ($skuPhrase === $normalizedQuery) {
                return self::TIER_WEIGHTS['t2']['phrase'];
            }
        }

        return 0.0;
    }

    /**
     * Score a single query token against a tier using fast hash lookups first,
     * falling back to bounded UTF-8 Damerau-Levenshtein only when exact/prefix/skeleton miss.
     */
    private function scoreTokenAgainstTier(
        array $qt,
        array $tierIdx,
        array $weights,
        bool $allowFuzzy = true,
        bool $isPrimaryNameTier = false
    ): float {
        $qTok = $qt['token'];
        $qLen = $qt['len'];
        $tokensMap = $tierIdx['tokens'];

        if (empty($tokensMap)) {
            return 0.0;
        }

        // 1. O(1) Exact token match
        if (isset($tokensMap[$qTok])) {
            return $weights['exact'];
        }

        // 2. Prefix autocomplete match (e.g. "zum" -> "zumar", "عود" prefix)
        if ($qLen >= 2 && $weights['prefix'] > 0.0) {
            foreach ($tokensMap as $indexedTok => $_) {
                $indexedTokStr = (string) $indexedTok;
                if (str_starts_with($indexedTokStr, $qTok)) {
                    $iLen = mb_strlen($indexedTokStr, 'UTF-8');
                    // Slight ratio scaling so closer prefix lengths score higher
                    $ratio = min(1.0, $qLen / max(1, $iLen));
                    return $weights['prefix'] * (0.85 + 0.15 * $ratio);
                }
            }
        }

        // 3. O(1) Perfume Phonetic Skeleton match ("sheikh"->"shk", "muskh"->"msk", "rozez"->"rs")
        $qSkel = $qt['skeleton'];
        if ($qSkel !== '' && $weights['skeleton'] > 0.0 && isset($tierIdx['skeletons'][$qSkel])) {
            return $weights['skeleton'];
        }

        // 4. Bounded UTF-8 Damerau-Levenshtein typo tolerance:
        //    - Standard: 1 edit for 3-5 chars, 2 edits for 6+ chars
        //    - Primary Product Name Tier (t1): also allow 1 edit on 2-char tokens (e.g. "بم" -> "بن", "كف" -> "كاف", "bn" -> "bin")
        //      against short 2-3 char title words sharing the first letter.
        $maxTypos = $allowFuzzy ? $qt['maxTypos'] : 0;
        if ($allowFuzzy && $isPrimaryNameTier && $qLen === 2) {
            $maxTypos = 1;
        }
        if ($maxTypos > 0 && $weights['fuzzy2'] <= 0.0) {
            $maxTypos = 1;
        }
        if ($maxTypos > 0 && $weights['fuzzy1'] > 0.0) {
            $bestDist = $maxTypos + 1;

            foreach ($tokensMap as $indexedTok => $_) {
                $indexedTokStr = (string) $indexedTok;
                $iLen = mb_strlen($indexedTokStr, 'UTF-8');

                if ($qLen === 2) {
                    // For 2-char query tokens in Tier 1, only fuzzy-match 2-3 char title tokens with the same starting letter
                    if ($iLen < 2 || $iLen > 3) {
                        continue;
                    }
                    if (mb_substr($qTok, 0, 1, 'UTF-8') !== mb_substr($indexedTokStr, 0, 1, 'UTF-8')) {
                        continue;
                    }
                } else {
                    if ($iLen < 3 || abs($qLen - $iLen) > $maxTypos) {
                        continue;
                    }
                    // Require same first character ONLY for short 3-char tokens to avoid false positives
                    if ($qLen === 3 && mb_substr($qTok, 0, 1, 'UTF-8') !== mb_substr($indexedTokStr, 0, 1, 'UTF-8')) {
                        continue;
                    }
                }

                $dist = SearchNormalizer::damerauLevenshteinUtf8($qTok, $indexedTokStr, $maxTypos);
                if ($dist < $bestDist) {
                    $bestDist = $dist;
                    if ($bestDist === 1) {
                        break; // Optimal fuzzy hit found
                    }
                }
            }

            if ($bestDist <= $maxTypos) {
                if ($bestDist === 1) {
                    return $weights['fuzzy1'];
                }
                if ($bestDist === 2) {
                    return $weights['fuzzy2'];
                }
            }
        }

        return 0.0;
    }

    /**
     * Fetch 100% LIVE price, stock, active discount, and active coupons via Primary-Key Eloquent lookup
     * for ONLY the shortlisted candidate product IDs (typically 8-14 rows -> ~1.5ms total).
     */
    private function hydrateLiveTransactionalData(array $candidates): array
    {
        $candidateIds = array_values(array_map(static fn (array $c): int => (int) $c['product_id'], $candidates));
        if (empty($candidateIds)) {
            return [];
        }

        $decimals = Cache::remember('header_search:v2:currency_decimals', 3600, static function (): int {
            $currency = Currency::query()->select('decimals')->where('is_default', 1)->first();
            return (int) ($currency->decimals ?? 2);
        });

        // 1. Clustered Primary-Key Eloquent lookup for live price & stock (excludes any product unpublished 1s ago)
        $liveProducts = Product::query()
            ->whereIn('id', $candidateIds)
            ->where('status', 'published')
            ->get(['id', 'price', 'sale_price', 'quantity', 'maximum_order_quantity'])
            ->keyBy('id');

        // 2. Eager-loaded live active promotions & coupons scoped strictly to $candidateIds
        $now = now();
        $activePromotions = Promotion::query()
            ->whereIn('type', ['discount', 'coupon'])
            ->where('start_date', '<=', $now)
            ->where('end_date', '>=', $now)
            ->where(function ($q) use ($candidateIds) {
                $q->whereHas('discountRules.individualRules', fn ($sq) => $sq->whereIn('product_id', $candidateIds))
                  ->orWhereHas('discountRules.products', fn ($sq) => $sq->whereIn('product_id', $candidateIds))
                  ->orWhereHas('couponRules.products', fn ($sq) => $sq->whereIn('product_id', $candidateIds));
            })
            ->with([
                'discountRules' => fn ($q) => $q->select('id', 'promotion_id', 'apply_to', 'percentage'),
                'discountRules.individualRules' => fn ($q) => $q
                    ->whereIn('product_id', $candidateIds)
                    ->select('discount_rule_id', 'product_id', 'value', 'discount_type', 'product_price', 'discount_amount', 'final_price'),
                'discountRules.products' => fn ($q) => $q
                    ->whereIn('product_id', $candidateIds)
                    ->select('discount_rule_id', 'product_id'),
                'couponRules' => fn ($q) => $q
                    ->whereNotNull('coupon_code')
                    ->select('id', 'promotion_id', 'coupon_code', 'percentage'),
                'couponRules.products' => fn ($q) => $q
                    ->whereIn('product_id', $candidateIds)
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

        // 3. Merge live price/stock/promotion onto candidates & re-rank live in-stock items first
        $enriched = [];
        foreach ($candidates as $candidate) {
            $pid = (int) $candidate['product_id'];
            $live = $liveProducts->get($pid);
            if (!$live) {
                continue; // Unpublished since index build -> safely omitted
            }

            $qty = (int) ($live->quantity ?? 0);
            $inStock = $qty > 0;
            $rawStockStatus = $inStock ? 'in_stock' : 'out_of_stock';

            $discount = $individualDiscounts[$pid] ?? ($groupDiscounts[$pid] ?? null);
            $priceFormatted = number_format((float) $live->price, $decimals, '.', '');
            $salePriceFormatted = !empty($live->sale_price)
                ? number_format((float) $live->sale_price, $decimals, '.', '')
                : null;

            $meta = $candidate['meta'];
            $finalRank = $candidate['base_rank'] + ($inStock ? 25.0 : 0.0);

            $enriched[] = [
                '_rank' => $finalRank,
                'item'  => [
                    'id'               => $pid,
                    'product_id'       => $pid,
                    'name'             => $meta['name'],
                    'product_name'     => $meta['product_name'],
                    'product_name_ar'  => $meta['product_name_ar'],
                    'price'            => $priceFormatted,
                    'sale_price'       => $salePriceFormatted,
                    'product_qty'      => $qty,
                    'stock_status'     => $rawStockStatus,
                    'in_stock'         => $inStock,
                    'image'            => $meta['image'],
                    'product_image'    => $meta['image'],
                    'images'           => $meta['images'],
                    'collection_name'  => $meta['collection_name'],
                    'category_id'      => $meta['category_id'],
                    'category_name'    => $meta['category_name'],
                    'subcategory'      => $meta['subcategory'],
                    'subcategory_name' => $meta['subcategory_name'],
                    'permalink'        => $meta['permalink'],
                    'discount'         => $discount,
                    'coupon'           => $couponsMap[$pid] ?? [],
                    'url_path'         => $meta['url_path'],
                ],
            ];
        }

        usort($enriched, static fn (array $a, array $b): int => $b['_rank'] <=> $a['_rank']);

        return array_values(array_map(static fn (array $row): array => $row['item'], $enriched));
    }
}
