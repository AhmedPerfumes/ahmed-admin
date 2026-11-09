<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Botble\Location\Models\Country;
use Illuminate\Http\Request;

class CountryApiController extends Controller
{
    /**
     * Get all published store countries for website country switcher dropdowns.
     * Optionally prioritizes a specific country if ?current=code is passed.
     */
    public function getCountries(Request $request)
    {
        $query = Country::where('status', 'published');

        if ($current = $request->query('current')) {
            $current = strtolower(trim($current));
            $query->orderByRaw("CASE WHEN LOWER(code) = ? OR LOWER(name) = ? THEN 0 ELSE 1 END", [$current, $current]);
        }

        $countries = $query->orderBy('order', 'asc')
            ->select('id', 'name', 'code', 'link', 'order', 'is_default')
            ->get();

        $response = response()->json([
            'status' => true,
            'data'   => $countries,
        ])
        ->header('Cache-Control', 'public, max-age=86400, s-maxage=172800')
        ->setEtag(md5($countries->toJson()));

        if ($response->isNotModified($request)) {
            return $response;
        }

        return $response;
    }
}
