<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Catalog\LiveProductStatusV2Service;
use App\Services\Catalog\ProductCatalogV2Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CatalogSearchV2Controller extends Controller
{
    public function __construct(
        private readonly ProductCatalogV2Service $catalogService,
        private readonly LiveProductStatusV2Service $liveStatusService
    ) {
    }

    /**
     * GET|POST /api/v2/all-products
     *
     * Additive V2 replacement for /api/allProducts:
     *  - When search/q is empty (/shop & /sale): serves Eloquent eager-loaded catalog
     *    with 5-second flash-sale burst protection and exact-second promotion boundary expiry.
     *  - When search/q is provided (/shop?q=... from Header Search Enter / View All):
     *    ranks matches via InCodeHeaderSearchEngine (typo-tolerant + Arabic + notes + synonyms).
     */
    public function allProducts(Request $request): JsonResponse
    {
        $search = trim((string) $request->input('search', $request->query('q', '')));
        $page = max(1, (int) $request->input('page', 1));
        $limit = max(1, min(2000, (int) $request->input('limit', 1000)));

        $payload = $this->catalogService->getProducts($search, $page, $limit);

        return response()
            ->json($payload)
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    /**
     * POST /api/v2/products/live-status
     *
     * Additive V2 replacement for /api/products/live-status:
     *  - Always reads 100% live MySQL quantity & price via 1 Primary-Key Eloquent query (0s stock delay).
     *  - Eliminates ~240+ per-product Promotion N+1 queries via eager-loaded promotion-boundary map.
     */
    public function liveStatus(Request $request): JsonResponse
    {
        $productIds = $request->input('product_ids');

        if (empty($productIds)) {
            $rawBody = $request->getContent();
            if ($rawBody !== '') {
                $decoded = json_decode($rawBody, true);
                $productIds = is_array($decoded) ? ($decoded['product_ids'] ?? null) : null;
            }
        }

        if (empty($productIds) || !is_array($productIds)) {
            return response()
                ->json([], 200)
                ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        }

        $data = $this->liveStatusService->getLiveStatus($productIds);

        return response()
            ->json($data, 200)
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }
}
