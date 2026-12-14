<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Search\InCodeHeaderSearchEngine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HeaderSearchV2Controller extends Controller
{
    public function __construct(
        private readonly InCodeHeaderSearchEngine $searchEngine
    ) {
    }

    /**
     * GET /api/v2/search-suggestions?keyword=...&locale=en|ar&limit=8
     *
     * Additive V2 Header Search endpoint:
     *  - Stage 1 searches cached static text/routing index in RAM (0 SQL table scans).
     *  - Stage 2 hydrates 100% live MySQL price, stock, and active promotions for the top matched IDs.
     *  - Always returns Cache-Control: no-store so price/stock/promotions are never stale.
     */
    public function suggestions(Request $request): JsonResponse
    {
        $keyword = trim((string) $request->query('keyword', $request->input('keyword', '')));
        $limit = max(1, min(15, (int) $request->query('limit', 8)));

        if (mb_strlen($keyword, 'UTF-8') < 2) {
            return response()
                ->json([
                    'success' => true,
                    'total'   => 0,
                    'data'    => [],
                ])
                ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        }

        $result = $this->searchEngine->suggest($keyword, $limit);

        return response()
            ->json([
                'success' => true,
                'total'   => $result['total'],
                'data'    => $result['data'],
            ])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }
}
