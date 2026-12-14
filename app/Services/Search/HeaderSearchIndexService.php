<?php

namespace App\Services\Search;

use Botble\Ecommerce\Models\OrderProduct;
use Botble\Ecommerce\Models\Product;
use Botble\Ecommerce\Models\ProductCategory;
use Botble\Slug\Models\Slug;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class HeaderSearchIndexService
{
    public const INDEX_CACHE_KEY = 'header_search:v2:static_index';
    public const FINGERPRINT_GATE_KEY = 'header_search:v2:fp_gate';
    public const SALES_CACHE_KEY = 'header_search:v2:sales_map';

    /**
     * Return the up-to-date static text & routing search index.
     * Re-validates a lightweight DB version fingerprint at most once every 5 seconds
     * so newly published, edited, recategorized, or deleted products appear automatically.
     *
     * NOTE: Price, stock, and promotions are intentionally NOT cached here;
     * they are hydrated live from MySQL for the top matched IDs on every search.
     */
    public function getIndex(): array
    {
        $cached = Cache::get(self::INDEX_CACHE_KEY);

        $liveFingerprint = Cache::remember(self::FINGERPRINT_GATE_KEY, 5, function (): string {
            return $this->computeDatabaseFingerprint();
        });

        if (
            is_array($cached)
            && isset($cached['fingerprint'], $cached['items'])
            && $cached['fingerprint'] === $liveFingerprint
        ) {
            return $cached['items'];
        }

        return $this->rebuildIndex($liveFingerprint);
    }

    /**
     * Force an immediate rebuild of the static search index.
     */
    public function rebuildIndex(?string $fingerprint = null): array
    {
        $fingerprint = $fingerprint ?? $this->computeDatabaseFingerprint();
        Cache::put(self::FINGERPRINT_GATE_KEY, $fingerprint, 5);

        $arDictionary = $this->loadArabicDictionary();
        $synonymMap = $this->buildSynonymExpansionMap();
        $salesMap = $this->getSalesMap();

        $slugsMap = Slug::query()
            ->where('reference_type', Product::class)
            ->pluck('key', 'reference_id');

        // Eager-load all static taxonomy & fragrance relations via existing Eloquent relations
        // Exclude productCollections items (internal FOC/gift rows, matching legacy whereNull('ec_product_collections.name'))
        $products = Product::query()
            ->with([
                'categories',
                'productCollections',
                'productLabels',
                'tags',
                'fragranceNote',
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

            // Require at least one published parent category so orphan/internal items stay hidden
            $parentCategory = $publishedCategories->first(fn ($cat) => (int) $cat->parent_id === 0);
            if (!$parentCategory) {
                continue;
            }

            $subCategory = $publishedCategories->first(fn ($cat) => (int) $cat->parent_id !== 0);

            $rawName = (string) ($product->getRawOriginal('name') ?? $product->name ?? '');
            $cleanDisplayName = html_entity_decode($rawName, ENT_QUOTES | ENT_HTML5, 'UTF-8');

            $dbNameAr = trim((string) ($product->getRawOriginal('name_ar') ?? $product->name_ar ?? ''));
            $dictNameAr = $this->lookupArabic($arDictionary, $cleanDisplayName)
                ?? $this->lookupArabic($arDictionary, $rawName);
            $displayNameAr = $dbNameAr !== '' ? html_entity_decode($dbNameAr, ENT_QUOTES | ENT_HTML5, 'UTF-8') : $dictNameAr;

            // Image array & primary display image matching legacy frontend expectations
            $imgList = $this->extractImages($product->getRawOriginal('images') ?? $product->images, $product->image);
            $displayImage = $imgList[0] ?? ($product->image ?? null);

            // Category, subcategory, and URL routing path
            $categoryName = (string) ($parentCategory->getRawOriginal('name') ?? $parentCategory->name ?? '');
            $subcatName = $subCategory
                ? (string) ($subCategory->getRawOriginal('name') ?? $subCategory->name ?? '')
                : '';

            $categorySlug = $this->slugifyForRoute($categoryName !== '' ? $categoryName : 'shop');
            if ($subcatName !== '') {
                $subcatSlug = $this->slugifyForRoute($subcatName);
            } else {
                $fallbacks = ['gift-sets', 'hair-mist', 'extrait-de-parfum'];
                $subcatSlug = in_array($categorySlug, $fallbacks, true) ? $categorySlug : 'online-exclusive';
            }

            $productSlug = $this->slugifyForRoute($rawName);
            $permalinkKey = (string) ($slugsMap[$product->id] ?? $productSlug);
            $urlPath = "/shop/{$categorySlug}/{$subcatSlug}/{$productSlug}";

            $firstCollection = $product->productCollections->first();
            $collectionName = $firstCollection
                ? (string) ($firstCollection->getRawOriginal('name') ?? $firstCollection->name ?? '')
                : null;

            // Gather searchable texts per weighted tier
            // Tier 1: Product Names (EN + AR + dictionary AR)
            $tier1Texts = array_filter([
                $cleanDisplayName,
                $dbNameAr,
                $dictNameAr,
            ]);

            // Tier 2: Exact identifiers (SKU / Barcode)
            $tier2Texts = array_filter([
                (string) ($product->sku ?? ''),
                (string) ($product->barcode ?? ''),
            ]);

            // Tier 3: Fragrance notes & olfactory family (EN + AR + ar.json translations)
            $noteStrings = array_filter([
                (string) ($product->getRawOriginal('note_1') ?? $product->note_1 ?? ''),
                (string) ($product->getRawOriginal('note_2') ?? $product->note_2 ?? ''),
                (string) ($product->getRawOriginal('note_3') ?? $product->note_3 ?? ''),
                (string) ($product->getRawOriginal('fragrance_notes') ?? $product->fragrance_notes ?? ''),
                (string) ($product->getRawOriginal('fragrance_notes_ar') ?? $product->fragrance_notes_ar ?? ''),
                (string) ($product->getRawOriginal('olfactory_family') ?? $product->olfactory_family ?? ''),
                (string) ($product->getRawOriginal('itemFamily') ?? $product->itemFamily ?? ''),
                (string) ($product->getRawOriginal('product_family') ?? $product->product_family ?? ''),
            ]);

            foreach ($product->fragranceNote as $fn) {
                $noteStrings[] = (string) ($fn->top_note ?? '');
                $noteStrings[] = (string) ($fn->heart_note ?? '');
                $noteStrings[] = (string) ($fn->base_note ?? '');
                $noteStrings[] = (string) ($fn->top_note_ar ?? '');
                $noteStrings[] = (string) ($fn->heart_note_ar ?? '');
                $noteStrings[] = (string) ($fn->base_note_ar ?? '');
                $noteStrings[] = (string) ($fn->itemFamily ?? '');
            }

            // Enrich English note lines with ar.json translations if available
            $enrichedNotes = $noteStrings;
            foreach ($noteStrings as $ns) {
                $arNote = $this->lookupArabic($arDictionary, trim(strip_tags($ns)));
                if ($arNote) {
                    $enrichedNotes[] = $arNote;
                }
            }

            // Tier 4: Categories, Subcategories, Collections, Labels, Tags, Size, Occasion
            $labelNames = $product->productLabels
                ->map(fn ($l) => (string) ($l->getRawOriginal('name') ?? $l->name ?? ''))
                ->filter()
                ->all();

            $tagNames = $product->tags
                ->map(fn ($t) => (string) ($t->getRawOriginal('name') ?? $t->name ?? ''))
                ->filter()
                ->all();

            $tier4Texts = array_filter(array_merge(
                [
                    $categoryName,
                    $this->lookupArabic($arDictionary, $categoryName),
                    $subcatName,
                    $this->lookupArabic($arDictionary, $subcatName),
                    $collectionName,
                    (string) ($product->getRawOriginal('size') ?? $product->size ?? ''),
                    (string) ($product->getRawOriginal('occasion') ?? $product->occasion ?? ''),
                    (string) ($product->getRawOriginal('fragrance_type') ?? $product->fragrance_type ?? ''),
                ],
                $labelNames,
                $tagNames
            ));

            $productId = (int) $product->id;

            $items[$productId] = [
                'meta' => [
                    'id'               => $productId,
                    'product_id'       => $productId,
                    'name'             => $cleanDisplayName,
                    'product_name'     => $rawName,
                    'product_name_ar'  => $displayNameAr,
                    'image'            => $displayImage,
                    'images'           => $imgList,
                    'category_id'      => (int) $parentCategory->id,
                    'category_name'    => $categoryName,
                    'subcategory_name' => $subcatName,
                    'subcategory'      => $subcatName !== '' ? ['subcategory_name' => $subcatName] : null,
                    'collection_name'  => $collectionName,
                    'permalink'        => ['key' => $permalinkKey],
                    'url_path'         => $urlPath,
                    'sales'            => (int) ($salesMap[$productId] ?? 0),
                ],
                'index' => [
                    't1' => $this->compileTierIndex($tier1Texts, $synonymMap, true),
                    't2' => $this->compileTierIndex($tier2Texts, [], false),
                    't3' => $this->compileTierIndex($enrichedNotes, $synonymMap, true),
                    't4' => $this->compileTierIndex($tier4Texts, $synonymMap, true),
                ],
            ];
        }

        // Cache for 6 hours; version fingerprint check refreshes within <= 5s on any product/category edit
        Cache::put(self::INDEX_CACHE_KEY, [
            'fingerprint' => $fingerprint,
            'built_at'    => now()->toIso8601String(),
            'items'       => $items,
        ], 21600);

        return $items;
    }

    /**
     * Sub-millisecond fingerprint covering published products, categories, and category assignments.
     */
    public function computeDatabaseFingerprint(): string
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

        $pivotCount = DB::table('ec_product_category_product')->count();

        $dictPath = storage_path('app/search/ar_dictionary.json');
        $dictMtime = is_file($dictPath) ? (int) @filemtime($dictPath) : 0;

        return md5(implode('|', [
            $prodMeta->cnt ?? 0,
            $prodMeta->max_id ?? 0,
            $prodMeta->max_upd ?? '',
            $catMeta->cnt ?? 0,
            $catMeta->max_upd ?? '',
            $pivotCount,
            $dictMtime,
        ]));
    }

    /**
     * Pre-compile normalized phrases, exact token hash-map, and phonetic skeleton hash-map for a field tier.
     */
    private function compileTierIndex(array $texts, array $synonymMap, bool $expandSynonyms): array
    {
        $phrases = [];
        $tokenSet = [];
        $skeletonSet = [];

        foreach ($texts as $raw) {
            $norm = SearchNormalizer::normalizeText((string) $raw);
            if ($norm === '') {
                continue;
            }
            $phrases[] = $norm;

            foreach (SearchNormalizer::tokenize($norm, false) as $tok) {
                $tokenSet[$tok] = true;
                $skel = SearchNormalizer::phoneticSkeleton($tok);
                if ($skel !== '') {
                    $skeletonSet[$skel] = true;
                }
            }
        }

        if ($expandSynonyms && !empty($synonymMap) && !empty($phrases)) {
            // Snapshot original tokens/phrases BEFORE expansion so synonym groups never chain transitively
            $baseTokenSet = $tokenSet;
            $joinedBlob = ' ' . implode(' ', $phrases) . ' ';
            foreach ($synonymMap as $trigger => $expansions) {
                if (isset($baseTokenSet[$trigger]) || str_contains($joinedBlob, ' ' . $trigger . ' ')) {
                    foreach ($expansions as $synPhrase) {
                        $phrases[] = $synPhrase;
                        foreach (SearchNormalizer::tokenize($synPhrase, false) as $synTok) {
                            $tokenSet[$synTok] = true;
                            $skel = SearchNormalizer::phoneticSkeleton($synTok);
                            if ($skel !== '') {
                                $skeletonSet[$skel] = true;
                            }
                        }
                    }
                }
            }
        }

        return [
            'phrases'   => array_values(array_unique($phrases)),
            'tokens'    => $tokenSet,      // associative [token => true] for O(1) lookup
            'skeletons' => $skeletonSet,   // associative [skeleton => true] for O(1) lookup
        ];
    }

    /**
     * Build symmetrical trigger -> sibling phrases map from config/search_synonyms.php.
     */
    private function buildSynonymExpansionMap(): array
    {
        $groups = config('search_synonyms.groups', []);
        $map = [];

        foreach ($groups as $group) {
            $normalizedGroup = [];
            foreach ($group as $term) {
                $n = SearchNormalizer::normalizeText((string) $term);
                if ($n !== '') {
                    $normalizedGroup[] = $n;
                }
            }
            $normalizedGroup = array_values(array_unique($normalizedGroup));

            foreach ($normalizedGroup as $term) {
                foreach ($normalizedGroup as $sibling) {
                    if ($sibling !== $term) {
                        $map[$term][$sibling] = true;
                    }
                }
                // Also register stripped-article Arabic trigger if applicable
                $stripped = SearchNormalizer::stripArabicDefiniteArticle($term);
                if ($stripped !== $term) {
                    foreach ($normalizedGroup as $sibling) {
                        $map[$stripped][$sibling] = true;
                    }
                }
            }
        }

        return array_map(static fn (array $set): array => array_keys($set), $map);
    }

    /**
     * Historical sales rank map cached for 1 hour so order tables are never queried during search.
     */
    private function getSalesMap(): array
    {
        return Cache::remember(self::SALES_CACHE_KEY, 3600, function (): array {
            return OrderProduct::query()
                ->selectRaw('product_id, SUM(qty) as total_sales')
                ->groupBy('product_id')
                ->pluck('total_sales', 'product_id')
                ->map(fn ($v) => (int) $v)
                ->all();
        });
    }

    /**
     * Load synced flat EN->AR translation dictionary (extracted from Next.js messages/ar.json).
     */
    private function loadArabicDictionary(): array
    {
        $dictPath = storage_path('app/search/ar_dictionary.json');
        if (!is_file($dictPath)) {
            return [];
        }

        $decoded = json_decode((string) @file_get_contents($dictPath), true);

        return is_array($decoded) ? $decoded : [];
    }

    private function lookupArabic(array $dictionary, ?string $englishKey): ?string
    {
        if ($englishKey === null || $englishKey === '' || empty($dictionary)) {
            return null;
        }

        $trimmed = trim($englishKey);
        if (isset($dictionary[$trimmed])) {
            return trim($dictionary[$trimmed]);
        }

        $lower = mb_strtolower($trimmed, 'UTF-8');

        return isset($dictionary[$lower]) ? trim($dictionary[$lower]) : null;
    }

    private function extractImages(mixed $rawImages, ?string $fallbackImage): array
    {
        $imgList = [];
        if (!empty($rawImages)) {
            $decoded = is_string($rawImages) ? json_decode($rawImages, true) : $rawImages;
            if (is_string($decoded)) {
                $decoded = json_decode($decoded, true);
            }
            if (is_array($decoded)) {
                $imgList = array_values(array_filter($decoded));
            } elseif (is_string($rawImages)) {
                $imgList = [$rawImages];
            }
        }

        if (empty($imgList) && !empty($fallbackImage)) {
            $imgList = [$fallbackImage];
        }

        return $imgList;
    }

    private function slugifyForRoute(string $str): string
    {
        $str = str_replace('&amp;', '&', $str);
        $str = preg_replace('/[^\w\s-]/', '', $str);
        $str = trim((string) preg_replace('/\s+/', ' ', (string) $str));

        return strtolower(str_replace(' ', '-', $str));
    }
}
