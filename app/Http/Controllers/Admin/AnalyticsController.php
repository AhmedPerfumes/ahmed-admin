<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AnalyticsController extends Controller
{
    private const TZ = 'Asia/Dubai';
    private const CURRENCY = 'AED';
    private const MAX_DATE_RANGE_DAYS = 3650; // Up to 10 years for full historical UAE reporting

    private const EXCLUDED_ORDER_STATUSES = [
        'trash',
        'cancelled',
        'canceled',
        'draft',
        'returned',
    ];

    private const VALID_FULFILLMENT_STATUSES = [
        'completed',
        'processing',
        'shipped',
        'delivering',
        'delivered',
        'confirmed',
        'allocated',
        'picked',
        'packed',
        'in transit',
        'out for delivery',
        'scheduled',
        'on hold',
        'exception',
        'partial_returned',
    ];

    private const IGNORED_COUPON_TOKENS = [
        '', '0', '1', '0000', '-', '.', '_', 'no', 'none', 'non', 'yes', 'null', 'nil', 'n/a', 'na',
    ];

    /**
     * Authorize access for Superusers, analytics.dashboard, or ecommerce.report.index roles.
     */
    private function authorizeAnalytics(): void
    {
        $user = auth()->user();
        abort_unless(
            $user && (
                (method_exists($user, 'isSuperUser') && $user->isSuperUser())
                || $user->hasAnyPermission(['analytics.dashboard', 'ecommerce.report.index'])
            ),
            403
        );
    }

    /**
     * Resolve smart default date window (anchors to latest order date if DB is a historical snapshot).
     */
    private function resolveDefaultAnchorDate(): Carbon
    {
        $now = Carbon::now(self::TZ);
        $maxCreated = DB::table('ec_orders')
            ->whereNotIn('status', ['trash', 'draft'])
            ->max('created_at');
        if (!$maxCreated) {
            return $now;
        }

        $latest = Carbon::parse($maxCreated, self::TZ);
        if ($latest->gt($now) || $latest->diffInDays($now) > 14) {
            return $latest;
        }

        return $now;
    }

    /**
     * Parse and validate date range from request.
     * Returns [startDate, endDate, startDateStr, endDateStr].
     */
    private function parseDateRange(Request $request): array
    {
        $anchor = null;
        $rawStart = $request->get('start_date');
        $rawEnd = $request->get('end_date');

        if (empty($rawStart) || empty($rawEnd)) {
            $anchor = $this->resolveDefaultAnchorDate();
        }

        $endDateStr = !empty($rawEnd) ? $rawEnd : $anchor->format('Y-m-d');
        $startDateStr = !empty($rawStart) ? $rawStart : $anchor->copy()->subDays(29)->format('Y-m-d');

        try {
            $startDate = Carbon::parse($startDateStr, self::TZ)->startOfDay();
        } catch (\Exception $e) {
            $anchor = $anchor ?: $this->resolveDefaultAnchorDate();
            $startDate = $anchor->copy()->subDays(29)->startOfDay();
            $startDateStr = $startDate->format('Y-m-d');
        }

        try {
            $endDate = Carbon::parse($endDateStr, self::TZ)->endOfDay();
        } catch (\Exception $e) {
            $anchor = $anchor ?: $this->resolveDefaultAnchorDate();
            $endDate = $anchor->copy()->endOfDay();
            $endDateStr = $endDate->format('Y-m-d');
        }

        if ($startDate->gt($endDate)) {
            $startDate = $endDate->copy()->subDays(29)->startOfDay();
            $startDateStr = $startDate->format('Y-m-d');
        }

        if ($startDate->diffInDays($endDate) > self::MAX_DATE_RANGE_DAYS) {
            $startDate = $endDate->copy()->subDays(self::MAX_DATE_RANGE_DAYS)->startOfDay();
            $startDateStr = $startDate->format('Y-m-d');
        }

        return [$startDate, $endDate, $startDateStr, $endDateStr];
    }

    /**
     * Format money consistently in AED.
     */
    private function money(float $amount): string
    {
        return number_format($amount, 2) . ' ' . self::CURRENCY;
    }

    /**
     * Decode pre-encoded HTML entities stored in catalog names (e.g. "Oud &amp; Roses").
     */
    private function cleanText(?string $text): string
    {
        return trim(html_entity_decode((string) $text, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    /**
     * Normalize payment channel slug into clean human-readable label.
     */
    private function formatPaymentChannelLabel(?string $channel): string
    {
        $ch = strtolower(trim((string) $channel));
        return match ($ch) {
            'cod', 'cash_on_delivery' => 'Cash on Delivery (COD)',
            'paytabs' => 'Card (PayTabs)',
            'payfort', 'aps' => 'Card (PayFort)',
            'tabby', 'tabby_installments' => 'Tabby',
            'tamara' => 'Tamara',
            'apple_pay', 'applepay' => 'Apple Pay',
            'card', 'credit_card', 'stripe', 'visa', 'mastercard' => 'Credit / Debit Card',
            '' => 'Unassigned',
            default => ucfirst(str_replace('_', ' ', $ch)),
        };
    }

    /**
     * Extract gateway failure description from payments.description (always null for COD or paid orders).
     */
    private function resolvePaymentFailureReason(?string $channel, ?string $paymentStatus, ?string $description, bool $isValid): ?string
    {
        if ($isValid) {
            return null;
        }
        $ch = strtolower(trim((string) $channel));
        if ($ch === '' || $ch === 'cod' || $ch === 'cash_on_delivery') {
            return null;
        }
        $ps = strtolower(trim((string) $paymentStatus));
        if ($ps === 'completed') {
            return null;
        }
        $desc = $this->cleanText($description);
        if ($desc === '') {
            return null;
        }
        if (in_array(strtolower($desc), ['authorised', 'authorized', 'closed', 'fully_captured'], true)) {
            return null;
        }

        return $desc;
    }

    /**
     * Normalize UAE Emirate / City name cleanly.
     */
    private function normalizeUaeEmirate(?string $city, ?string $state): string
    {
        $raw = trim((string) ($state ?: $city));
        if ($raw === '') {
            $raw = trim((string) $city);
        }
        if ($raw === '') {
            return 'Other (UAE)';
        }

        $low = strtolower($raw);
        if (str_contains($low, 'dubai') || str_contains($low, 'ras al khor') || str_contains($low, 'deira') || str_contains($low, 'jumeirah')) {
            return 'Dubai';
        }
        if (str_contains($low, 'al ain') || str_contains($low, 'alain')) {
            return 'Al Ain';
        }
        if (str_contains($low, 'abu dhabi') || str_contains($low, 'abudhabi') || str_contains($low, 'mussafah') || str_contains($low, 'khalifa')) {
            return 'Abu Dhabi';
        }
        if (str_contains($low, 'sharjah')) {
            return 'Sharjah';
        }
        if (str_contains($low, 'ajman') || str_contains($low, 'rashideya')) {
            return 'Ajman';
        }
        if (str_contains($low, 'ras al kh') || str_contains($low, 'rak')) {
            return 'Ras Al Khaimah';
        }
        if (str_contains($low, 'fujairah') || str_contains($low, 'dibba')) {
            return 'Fujairah';
        }
        if (str_contains($low, 'umm al q') || str_contains($low, 'uaq')) {
            return 'Umm Al Quwain';
        }

        return ucwords($low);
    }

    /**
     * Determine whether an ec_orders + payments record represents a valid revenue order.
     * Supports standard Botble statuses plus live UAE WMS/courier statuses.
     */
    private function isValidOrder(?string $orderStatus, ?string $paymentStatus): bool
    {
        $os = strtolower(trim((string) $orderStatus));
        $ps = strtolower(trim((string) $paymentStatus));

        if (in_array($os, self::EXCLUDED_ORDER_STATUSES, true)) {
            return false;
        }

        return in_array($os, self::VALID_FULFILLMENT_STATUSES, true)
            || $ps === 'completed';
    }

    /**
     * Apply identical valid-order filtering to a query builder on ec_orders (as `o`) + payments (as `p`).
     */
    private function applyValidOrderQuery($query)
    {
        return $query
            ->whereRaw('COALESCE(o.is_finished, 1) = 1')
            ->whereNotIn('o.status', self::EXCLUDED_ORDER_STATUSES)
            ->where(function ($w) {
                $w->whereIn('o.status', self::VALID_FULFILLMENT_STATUSES)
                  ->orWhere('p.status', 'completed');
            });
    }

    /**
     * Compute VAT-inclusive line revenue on ec_order_product, returning 0 for free sample gifts.
     */
    private function resolveLineRevenue(object $item, int $qty): float
    {
        if (intval($item->is_gift ?? 0) === 1) {
            return 0.0;
        }
        if (isset($item->gross_amount) && $item->gross_amount !== null) {
            return max(0.0, floatval($item->gross_amount));
        }

        $calc = (floatval($item->price ?? 0) * $qty)
            - abs(floatval($item->discount_amount ?? 0))
            + floatval($item->tax_amount ?? 0);

        return max(0.0, $calc);
    }

    /**
     * Load known UAE coupon rule definitions across ec_discounts, coupon_rules + promotions, and active_coupon.
     */
    private function loadKnownCouponRules(): array
    {
        $rules = [];

        if (Schema::hasTable('ec_discounts')) {
            foreach (DB::table('ec_discounts')->select('code', 'title', 'value', 'type_option')->get() as $dr) {
                $cKey = strtoupper(trim((string) ($dr->code ?? '')));
                if ($cKey !== '') {
                    $rules[$cKey] = [
                        'title' => $dr->title,
                        'is_percent' => ($dr->type_option === 'percentage'),
                        'value' => rtrim(rtrim((string) $dr->value, '0'), '.'),
                    ];
                }
            }
        }

        if (Schema::hasTable('coupon_rules')) {
            $crQuery = DB::table('coupon_rules as cr');
            if (Schema::hasTable('promotions')) {
                $crQuery->leftJoin('promotions as pr', 'pr.id', '=', 'cr.promotion_id')
                    ->select('cr.coupon_code', 'cr.coupon_type', 'cr.percentage', 'cr.amount', 'pr.name as promo_name');
            } else {
                $crQuery->select('cr.coupon_code', 'cr.coupon_type', 'cr.percentage', 'cr.amount');
            }
            foreach ($crQuery->get() as $cr) {
                $cKey = strtoupper(trim((string) ($cr->coupon_code ?? '')));
                if ($cKey !== '' && !isset($rules[$cKey])) {
                    $isPct = ($cr->coupon_type === 'percent');
                    $val = $isPct
                        ? rtrim(rtrim((string) $cr->percentage, '0'), '.')
                        : rtrim(rtrim((string) $cr->amount, '0'), '.');
                    $rules[$cKey] = [
                        'title' => $cr->promo_name ?? null,
                        'is_percent' => $isPct,
                        'value' => $val,
                    ];
                }
            }
        }

        if (Schema::hasTable('active_coupon')) {
            $acRows = DB::table('active_coupon')
                ->select('couponCode', 'promotionName', 'baseOn', 'value')
                ->whereNotNull('couponCode')
                ->groupBy('couponCode', 'promotionName', 'baseOn', 'value')
                ->get();
            foreach ($acRows as $ac) {
                $cKey = strtoupper(trim((string) ($ac->couponCode ?? '')));
                if ($cKey !== '' && (!isset($rules[$cKey]) || empty($rules[$cKey]['title']))) {
                    $base = strtolower(trim((string) ($ac->baseOn ?? '')));
                    $isPct = str_starts_with($base, 'p');
                    $rules[$cKey] = [
                        'title' => trim((string) ($ac->promotionName ?? '')) ?: null,
                        'is_percent' => $isPct,
                        'value' => rtrim(rtrim((string) ($ac->value ?? ''), '0'), '.'),
                    ];
                }
            }
        }

        return $rules;
    }

    /**
     * Normalize and validate a checkout coupon_code, stripping unvalidated form typos / OTP digits.
     */
    private function normalizeCouponCode(?string $rawCode, array $knownRules = []): string
    {
        $clean = trim((string) $rawCode);
        if ($clean === '') {
            return '';
        }
        $low = strtolower($clean);
        if (in_array($low, self::IGNORED_COUPON_TOKENS, true)) {
            return '';
        }
        $upper = strtoupper($clean);
        if (isset($knownRules[$upper])) {
            return $upper;
        }
        // Pure numeric entries (e.g. OTPs like "4042", "5303") or single-char strings are not promo codes
        if (ctype_digit($clean) || mb_strlen($clean) < 2) {
            return '';
        }

        return $upper;
    }

    /**
     * Dashboard shell — zero heavy queries on initial HTML load.
     */
    public function index(Request $request)
    {
        $this->authorizeAnalytics();

        [$startDate, $endDate, $startDateStr, $endDateStr] = $this->parseDateRange($request);

        $bounds = DB::table('ec_orders')
            ->whereNotIn('status', ['trash', 'draft'])
            ->selectRaw('MIN(created_at) as min_dt, MAX(created_at) as max_dt')
            ->first();

        $earliestDateStr = ($bounds && $bounds->min_dt)
            ? Carbon::parse($bounds->min_dt, self::TZ)->format('Y-m-d')
            : Carbon::now(self::TZ)->subYear()->format('Y-m-d');

        $latestDateStr = ($bounds && $bounds->max_dt)
            ? Carbon::parse($bounds->max_dt, self::TZ)->format('Y-m-d')
            : $endDateStr;

        return view('analytics.dashboard', compact(
            'startDateStr',
            'endDateStr',
            'earliestDateStr',
            'latestDateStr'
        ));
    }

    // =========================================================================
    //  UNIT 1: PERSISTENT TOP KPI CARDS (LIVE UAE TABLES)
    // =========================================================================
    public function ajaxKpis(Request $request)
    {
        $this->authorizeAnalytics();
        [$startDate, $endDate] = $this->parseDateRange($request);

        $knownRules = $this->loadKnownCouponRules();

        $orders = DB::table('ec_orders as o')
            ->leftJoin('payments as p', 'p.id', '=', 'o.payment_id')
            ->whereRaw('COALESCE(o.is_finished, 1) = 1')
            ->whereNotIn('o.status', ['trash', 'draft'])
            ->whereBetween('o.created_at', [$startDate, $endDate])
            ->select(
                'o.id',
                'o.user_id',
                'o.amount',
                'o.tax_amount',
                'o.shipping_amount',
                'o.service_amount',
                'o.cod_charge',
                'o.discount_amount',
                'o.coupon_code',
                'o.status as order_status',
                'p.status as payment_status'
            )
            ->get();

        $totalAttempts = 0;
        $validOrders = 0;
        $validRevenue = 0.0;
        $validGrossExTaxCharges = 0.0;
        $validTaxTotal = 0.0;
        $validOtherChargesTotal = 0.0;
        $validDiscount = 0.0;
        $couponDiscount = 0.0;
        $itemPromoDiscount = 0.0;
        $cancelledCount = 0;
        $returnedCount = 0;
        $failedCount = 0;
        $cancelledReturnedValue = 0.0;
        $validOrderIds = [];
        $validOrderMeta = [];
        $activeUserIds = [];

        foreach ($orders as $row) {
            $os = strtolower(trim((string) $row->order_status));
            $ps = strtolower(trim((string) $row->payment_status));
            if ($os === 'draft' || $os === 'trash') {
                continue;
            }

            $totalAttempts++;
            $amt = floatval($row->amount);

            if ($this->isValidOrder($os, $ps)) {
                $oid = intval($row->id);
                $normCode = $this->normalizeCouponCode($row->coupon_code ?? '', $knownRules);
                $ordTax = max(0.0, floatval($row->tax_amount ?? 0));
                $ordOtherCharges = max(0.0, floatval($row->shipping_amount ?? 0))
                    + max(0.0, floatval($row->service_amount ?? 0))
                    + max(0.0, floatval($row->cod_charge ?? 0));
                $ordGrossEx = max(0.0, $amt - $ordTax - $ordOtherCharges);

                $validOrders++;
                $validRevenue += $amt;
                $validGrossExTaxCharges += $ordGrossEx;
                $validTaxTotal += $ordTax;
                $validOtherChargesTotal += $ordOtherCharges;
                $validOrderIds[] = $oid;
                $validOrderMeta[$oid] = [
                    'order_disc' => abs(floatval($row->discount_amount ?? 0)),
                    'has_coupon' => ($normCode !== ''),
                ];
                if (intval($row->user_id) > 0) {
                    $activeUserIds[intval($row->user_id)] = true;
                }
            } elseif ($ps === 'failed') {
                $failedCount++;
            } elseif ($os === 'returned') {
                $returnedCount++;
                $cancelledReturnedValue += $amt;
            } elseif ($os === 'cancelled' || $os === 'canceled') {
                $cancelledCount++;
                $cancelledReturnedValue += $amt;
            } else {
                $failedCount++;
            }
        }

        $totalPaidUnitsSold = 0;
        $totalGiftUnitsSold = 0;
        $itemDiscountByOrder = [];
        if (!empty($validOrderIds)) {
            foreach (array_chunk($validOrderIds, 2000) as $chunk) {
                $opRows = DB::table('ec_order_product')
                    ->whereIn('order_id', $chunk)
                    ->groupBy('order_id')
                    ->selectRaw('
                        order_id,
                        SUM(CASE WHEN COALESCE(is_gift, 0) = 0 THEN qty ELSE 0 END) as paid_qty,
                        SUM(CASE WHEN COALESCE(is_gift, 0) = 1 THEN qty ELSE 0 END) as gift_qty,
                        SUM(CASE WHEN COALESCE(is_gift, 0) = 0 THEN COALESCE(discount_amount, 0) ELSE 0 END) as paid_disc
                    ')
                    ->get();
                foreach ($opRows as $opRow) {
                    $totalPaidUnitsSold += intval($opRow->paid_qty);
                    $totalGiftUnitsSold += intval($opRow->gift_qty);
                    $itemDiscountByOrder[intval($opRow->order_id)] = abs(floatval($opRow->paid_disc));
                }
            }
        }

        foreach ($validOrderMeta as $oid => $meta) {
            $effDisc = $meta['order_disc'] > 0
                ? $meta['order_disc']
                : ($itemDiscountByOrder[$oid] ?? 0.0);
            $validDiscount += $effDisc;
            if ($meta['has_coupon']) {
                $couponDiscount += $effDisc;
            } else {
                $itemPromoDiscount += $effDisc;
            }
        }

        // Botble Gross Paid Revenue reference (excluding trashed test orders)
        $botbleGrossPaid = floatval(
            DB::table('ec_orders as o')
                ->join('payments as p', 'p.id', '=', 'o.payment_id')
                ->whereNotIn('o.status', ['trash', 'draft'])
                ->where('p.status', 'completed')
                ->whereDate('p.created_at', '>=', $startDate->format('Y-m-d'))
                ->whereDate('p.created_at', '<=', $endDate->format('Y-m-d'))
                ->sum(DB::raw('COALESCE(p.amount, 0) - COALESCE(p.refunded_amount, 0)'))
        );

        // Determine how many active buyers in this range are lifetime repeat buyers (2+ valid lifetime orders)
        $uniqueBuyers = count($activeUserIds);
        $returningBuyersInPeriod = 0;
        if ($uniqueBuyers > 0) {
            foreach (array_chunk(array_keys($activeUserIds), 2000) as $uChunk) {
                $repQuery = DB::table('ec_orders as o')
                    ->leftJoin('payments as p', 'p.id', '=', 'o.payment_id')
                    ->whereIn('o.user_id', $uChunk);
                $repRows = $this->applyValidOrderQuery($repQuery)
                    ->groupBy('o.user_id')
                    ->havingRaw('COUNT(o.id) >= 2')
                    ->select('o.user_id')
                    ->get();
                $returningBuyersInPeriod += $repRows->count();
            }
        }

        $aov = $validOrders > 0 ? round($validRevenue / $validOrders, 2) : 0.0;
        $avgUnitsPerOrder = $validOrders > 0 ? round($totalPaidUnitsSold / $validOrders, 2) : 0.0;
        $approvalRatePct = $totalAttempts > 0 ? round(($validOrders / $totalAttempts) * 100, 1) : 0.0;
        $returningSharePct = $uniqueBuyers > 0 ? round(($returningBuyersInPeriod / $uniqueBuyers) * 100, 1) : 0.0;
        $cancelReturnTotal = $cancelledCount + $returnedCount;
        $cancelReturnRatePct = $totalAttempts > 0 ? round(($cancelReturnTotal / $totalAttempts) * 100, 1) : 0.0;

        return response()->json([
            'status' => 'success',
            'data' => [
                'net_revenue' => round($validRevenue, 2),
                'net_revenue_formatted' => $this->money($validRevenue),
                'gross_revenue_ex_tax_charges' => round($validGrossExTaxCharges, 2),
                'gross_revenue_ex_tax_charges_formatted' => $this->money($validGrossExTaxCharges),
                'valid_tax_formatted' => $this->money($validTaxTotal),
                'valid_other_charges_formatted' => $this->money($validOtherChargesTotal),
                'botble_gross_paid_formatted' => $this->money($botbleGrossPaid),
                'total_discount' => round($validDiscount, 2),
                'total_discount_formatted' => $this->money($validDiscount),
                'coupon_discount_formatted' => $this->money($couponDiscount),
                'item_promo_discount_formatted' => $this->money($itemPromoDiscount),
                'valid_orders' => $validOrders,
                'valid_orders_formatted' => number_format($validOrders),
                'total_attempts' => $totalAttempts,
                'total_attempts_formatted' => number_format($totalAttempts),
                'approval_rate_pct' => $approvalRatePct,
                'aov' => $aov,
                'aov_formatted' => $this->money($aov),
                'total_units_sold' => $totalPaidUnitsSold,
                'total_units_sold_formatted' => number_format($totalPaidUnitsSold),
                'gift_units_sold' => $totalGiftUnitsSold,
                'gift_units_sold_formatted' => number_format($totalGiftUnitsSold),
                'avg_units_per_order' => $avgUnitsPerOrder,
                'unique_buyers' => $uniqueBuyers,
                'unique_buyers_formatted' => number_format($uniqueBuyers),
                'returning_buyers' => $returningBuyersInPeriod,
                'returning_buyers_formatted' => number_format($returningBuyersInPeriod),
                'returning_share_pct' => $returningSharePct,
                'cancelled_count' => $cancelledCount,
                'returned_count' => $returnedCount,
                'failed_count' => $failedCount,
                'cancel_return_total' => $cancelReturnTotal,
                'cancel_return_total_formatted' => number_format($cancelReturnTotal),
                'cancel_return_rate_pct' => $cancelReturnRatePct,
                'cancel_return_value_formatted' => $this->money($cancelledReturnedValue),
            ],
        ]);
    }

    // =========================================================================
    //  UNIT 2: OVERVIEW — TREND, CHECKOUT FUNNEL, GATEWAYS, EMIRATES & HEATMAP
    // =========================================================================
    public function ajaxOverview(Request $request)
    {
        $this->authorizeAnalytics();
        [$startDate, $endDate] = $this->parseDateRange($request);
        $daysDiff = $startDate->diffInDays($endDate);
        $granularity = $daysDiff <= 1 ? 'hourly' : ($daysDiff > 120 ? 'monthly' : 'daily');

        $orders = DB::table('ec_orders as o')
            ->leftJoin('payments as p', 'p.id', '=', 'o.payment_id')
            ->whereRaw('COALESCE(o.is_finished, 1) = 1')
            ->whereNotIn('o.status', ['trash', 'draft'])
            ->whereBetween('o.created_at', [$startDate, $endDate])
            ->select(
                'o.id',
                'o.amount',
                'o.status as order_status',
                'o.lang',
                'o.created_at',
                'p.payment_channel',
                'p.status as payment_status'
            )
            ->orderBy('o.created_at', 'ASC')
            ->get();

        $totalAttempts = 0;
        $paymentApprovedCount = 0; // valid + returned
        $validOrdersCount = 0;
        $gatewayFailedCount = 0;
        $cancelledCount = 0;
        $returnedCount = 0;
        $totalValidRevenue = 0.0;

        $trendMap = [];
        $gatewayStats = [];
        $langStats = [
            'English (EN)' => ['orders' => 0, 'revenue' => 0.0],
            'Arabic (AR)' => ['orders' => 0, 'revenue' => 0.0],
        ];

        $validOrderAmounts = [];
        $daysMap = [
            1 => 'Sunday',
            2 => 'Monday',
            3 => 'Tuesday',
            4 => 'Wednesday',
            5 => 'Thursday',
            6 => 'Friday',
            7 => 'Saturday',
        ];

        $matrix = [];
        foreach ($daysMap as $dow => $dName) {
            $matrix[$dow] = [
                'day_index' => $dow,
                'day_name' => $dName,
                'short_name' => substr($dName, 0, 3),
                'hours' => [],
            ];
            for ($h = 0; $h < 24; $h++) {
                $matrix[$dow]['hours'][$h] = [
                    'hour' => $h,
                    'orders' => 0,
                    'attempts' => 0,
                    'revenue' => 0.0,
                ];
            }
        }
        $hourlyTotals = array_fill(0, 24, ['orders' => 0, 'attempts' => 0, 'revenue' => 0.0]);
        $dayTotals = array_fill(1, 7, ['orders' => 0, 'revenue' => 0.0]);
        $maxCellOrders = 1;

        foreach ($orders as $row) {
            $os = strtolower(trim((string) $row->order_status));
            $ps = strtolower(trim((string) $row->payment_status));
            if ($os === 'draft' || $os === 'trash') {
                continue;
            }

            $totalAttempts++;
            $amt = floatval($row->amount);
            $dt = $row->created_at ? Carbon::parse($row->created_at, self::TZ) : null;
            $dow = $dt ? ($dt->dayOfWeek + 1) : 1; // 1=Sun .. 7=Sat
            $hod = $dt ? $dt->hour : 0;

            if (isset($matrix[$dow]['hours'][$hod])) {
                $matrix[$dow]['hours'][$hod]['attempts']++;
                $hourlyTotals[$hod]['attempts']++;
            }

            $gwLabel = $this->formatPaymentChannelLabel($row->payment_channel ?: ($os === 'cancelled' || $os === 'canceled' ? '' : 'cod'));
            if (!isset($gatewayStats[$gwLabel])) {
                $gatewayStats[$gwLabel] = [
                    'name' => $gwLabel,
                    'valid_orders' => 0,
                    'valid_revenue' => 0.0,
                    'failed_orders' => 0,
                    'returned_orders' => 0,
                    'cancelled_orders' => 0,
                ];
            }

            $isValid = $this->isValidOrder($os, $ps);
            if ($isValid) {
                $validOrdersCount++;
                $paymentApprovedCount++;
                $totalValidRevenue += $amt;
                $validOrderAmounts[intval($row->id)] = $amt;

                $gatewayStats[$gwLabel]['valid_orders']++;
                $gatewayStats[$gwLabel]['valid_revenue'] += $amt;

                $langKey = strtolower(trim((string) $row->lang)) === 'ar' ? 'Arabic (AR)' : 'English (EN)';
                $langStats[$langKey]['orders']++;
                $langStats[$langKey]['revenue'] += $amt;

                if ($dt) {
                    $tKey = $granularity === 'hourly'
                        ? $dt->format('H:00')
                        : ($granularity === 'monthly' ? $dt->format('Y-m') : $dt->format('Y-m-d'));

                    if (!isset($trendMap[$tKey])) {
                        $trendMap[$tKey] = ['orders' => 0, 'revenue' => 0.0];
                    }
                    $trendMap[$tKey]['orders']++;
                    $trendMap[$tKey]['revenue'] += $amt;

                    $matrix[$dow]['hours'][$hod]['orders']++;
                    $matrix[$dow]['hours'][$hod]['revenue'] += $amt;
                    if ($matrix[$dow]['hours'][$hod]['orders'] > $maxCellOrders) {
                        $maxCellOrders = $matrix[$dow]['hours'][$hod]['orders'];
                    }
                    $hourlyTotals[$hod]['orders']++;
                    $hourlyTotals[$hod]['revenue'] += $amt;
                    $dayTotals[$dow]['orders']++;
                    $dayTotals[$dow]['revenue'] += $amt;
                }
            } elseif ($os === 'returned') {
                $returnedCount++;
                $paymentApprovedCount++;
                $gatewayStats[$gwLabel]['returned_orders']++;
            } elseif ($ps === 'failed') {
                $gatewayFailedCount++;
                $gatewayStats[$gwLabel]['failed_orders']++;
            } elseif ($os === 'cancelled' || $os === 'canceled') {
                $cancelledCount++;
                $gatewayStats[$gwLabel]['cancelled_orders']++;
            } else {
                $gatewayFailedCount++;
                $gatewayStats[$gwLabel]['failed_orders']++;
            }
        }

        ksort($trendMap);

        // UAE Emirates Breakdown (deduplicated per valid order)
        $emirateMap = [];
        if (!empty($validOrderAmounts)) {
            $orderCityByOrder = [];
            foreach (array_chunk(array_keys($validOrderAmounts), 2000) as $oChunk) {
                $addrRows = DB::table('ec_order_addresses')
                    ->whereIn('order_id', $oChunk)
                    ->select('order_id', 'city', 'state', 'type')
                    ->get();
                foreach ($addrRows as $ar) {
                    $oid = intval($ar->order_id);
                    if (!isset($orderCityByOrder[$oid]) || $ar->type === 'shipping_address') {
                        $orderCityByOrder[$oid] = $this->normalizeUaeEmirate($ar->city, $ar->state);
                    }
                }
            }

            foreach ($validOrderAmounts as $oid => $amt) {
                $em = $orderCityByOrder[$oid] ?? 'Other (UAE)';
                if (!isset($emirateMap[$em])) {
                    $emirateMap[$em] = ['orders' => 0, 'revenue' => 0.0];
                }
                $emirateMap[$em]['orders']++;
                $emirateMap[$em]['revenue'] += $amt;
            }
        }

        uasort($emirateMap, fn ($a, $b) => $b['revenue'] <=> $a['revenue']);
        $formattedEmirates = [];
        foreach (array_slice($emirateMap, 0, 8, true) as $emName => $emData) {
            $emAov = $emData['orders'] > 0 ? round($emData['revenue'] / $emData['orders'], 2) : 0.0;
            $formattedEmirates[] = [
                'name' => $emName,
                'orders' => $emData['orders'],
                'orders_formatted' => number_format($emData['orders']),
                'revenue' => round($emData['revenue'], 2),
                'revenue_formatted' => $this->money($emData['revenue']),
                'aov_formatted' => $this->money($emAov),
                'share_pct' => $validOrdersCount > 0 ? round(($emData['orders'] / $validOrdersCount) * 100, 1) : 0.0,
            ];
        }

        // Format Gateways (exclude Unassigned if 0 valid orders and 0 failed)
        $palette = ['#38bdf8', '#10b981', '#a855f7', '#f59e0b', '#ec4899', '#64748b'];
        uasort($gatewayStats, fn ($a, $b) => $b['valid_revenue'] <=> $a['valid_revenue']);
        $formattedGateways = [];
        $gIdx = 0;
        foreach ($gatewayStats as $gw) {
            if ($gw['name'] === 'Unassigned' && $gw['valid_orders'] === 0) {
                continue;
            }
            $denom = $gw['valid_orders'] + $gw['failed_orders'];
            $approvalPct = $denom > 0 ? round(($gw['valid_orders'] / $denom) * 100, 1) : 0.0;
            $formattedGateways[] = [
                'name' => $gw['name'],
                'valid_orders' => $gw['valid_orders'],
                'valid_orders_formatted' => number_format($gw['valid_orders']),
                'valid_revenue' => round($gw['valid_revenue'], 2),
                'valid_revenue_formatted' => $this->money($gw['valid_revenue']),
                'failed_orders' => $gw['failed_orders'],
                'returned_orders' => $gw['returned_orders'],
                'approval_rate_pct' => $approvalPct,
                'share_pct' => $validOrdersCount > 0 ? round(($gw['valid_orders'] / $validOrdersCount) * 100, 1) : 0.0,
                'color' => $palette[$gIdx % count($palette)],
            ];
            $gIdx++;
        }

        // Format Languages
        $formattedLanguages = [];
        foreach ($langStats as $lName => $lData) {
            $formattedLanguages[] = [
                'name' => $lName,
                'orders' => $lData['orders'],
                'revenue_formatted' => $this->money($lData['revenue']),
                'aov_formatted' => $this->money($lData['orders'] > 0 ? $lData['revenue'] / $lData['orders'] : 0),
                'share_pct' => $validOrdersCount > 0 ? round(($lData['orders'] / $validOrdersCount) * 100, 1) : 0.0,
            ];
        }

        // 24-Hour Curve & Best Day
        $hourlyCurve = [];
        $peakHour = '8 PM';
        $maxHourOrders = -1;
        for ($h = 0; $h < 24; $h++) {
            $ords = $hourlyTotals[$h]['orders'];
            $rev = round($hourlyTotals[$h]['revenue'], 2);
            $label = ($h === 0 ? '12 AM' : ($h < 12 ? $h . ' AM' : ($h === 12 ? '12 PM' : ($h - 12) . ' PM')));
            if ($ords > $maxHourOrders) {
                $maxHourOrders = $ords;
                $peakHour = $label;
            }
            $hourlyCurve[] = [
                'hour' => $h,
                'label' => $label,
                'orders' => $ords,
                'revenue' => $rev,
            ];
        }

        $bestDayDow = 6;
        $maxDayRev = -1;
        foreach ($dayTotals as $dow => $dtStat) {
            if ($dtStat['revenue'] > $maxDayRev) {
                $maxDayRev = $dtStat['revenue'];
                $bestDayDow = $dow;
            }
        }

        // Order Checkout Outcome Stages
        $topBase = max(1, $totalAttempts);
        $funnelStages = [
            [
                'label' => 'Checkout Attempts',
                'count' => $totalAttempts,
                'count_formatted' => number_format($totalAttempts),
                'pct' => 100.0,
                'color' => '#3b82f6',
                'note' => 'All completed checkout submissions',
            ],
            [
                'label' => 'Confirmed / Paid',
                'count' => $paymentApprovedCount,
                'count_formatted' => number_format($paymentApprovedCount),
                'pct' => round(($paymentApprovedCount / $topBase) * 100, 1),
                'color' => '#60a5fa',
                'note' => 'Approved gateway or confirmed COD',
            ],
            [
                'label' => 'Net Valid Orders',
                'count' => $validOrdersCount,
                'count_formatted' => number_format($validOrdersCount),
                'pct' => round(($validOrdersCount / $topBase) * 100, 1),
                'color' => '#10b981',
                'note' => 'Delivered, completed, packed, or in transit',
            ],
            [
                'label' => 'Gateway Declined / Unpaid',
                'count' => $gatewayFailedCount,
                'count_formatted' => number_format($gatewayFailedCount),
                'pct' => round(($gatewayFailedCount / $topBase) * 100, 1),
                'color' => '#ef4444',
                'note' => 'Tabby, Tamara, or PayTabs unpaid checkouts',
            ],
            [
                'label' => 'Cancelled & Returned',
                'count' => $cancelledCount + $returnedCount,
                'count_formatted' => number_format($cancelledCount + $returnedCount),
                'pct' => round((($cancelledCount + $returnedCount) / $topBase) * 100, 1),
                'color' => '#f59e0b',
                'note' => number_format($cancelledCount) . ' cancelled · ' . number_format($returnedCount) . ' returned',
            ],
        ];

        return response()->json([
            'status' => 'success',
            'data' => [
                'revenue_trend' => [
                    'granularity' => $granularity,
                    'labels' => array_keys($trendMap),
                    'revenue' => array_map(fn ($v) => round($v, 2), array_column($trendMap, 'revenue')),
                    'orders' => array_column($trendMap, 'orders'),
                    'total_formatted' => $this->money($totalValidRevenue),
                ],
                'checkout_funnel' => [
                    'approval_rate' => $totalAttempts > 0 ? round(($validOrdersCount / $totalAttempts) * 100, 1) : 0.0,
                    'stages' => $funnelStages,
                ],
                'gateways' => $formattedGateways,
                'emirates' => $formattedEmirates,
                'languages' => $formattedLanguages,
                'time_intelligence' => [
                    'matrix' => array_values(array_map(function ($d) {
                        $d['hours'] = array_values($d['hours']);
                        return $d;
                    }, $matrix)),
                    'max_cell_orders' => $maxCellOrders,
                    'hourly_curve' => $hourlyCurve,
                    'peak_hour' => $peakHour,
                    'best_day' => $daysMap[$bestDayDow] ?? 'Friday',
                ],
            ],
        ]);
    }

    // =========================================================================
    //  UNIT 3: PRODUCTS, MARKET BASKET PAIRS & REVIEWS
    // =========================================================================
    public function ajaxProducts(Request $request)
    {
        $this->authorizeAnalytics();
        [$startDate, $endDate] = $this->parseDateRange($request);

        $rows = DB::table('ec_order_product as op')
            ->join('ec_orders as o', 'o.id', '=', 'op.order_id')
            ->leftJoin('payments as p', 'p.id', '=', 'o.payment_id')
            ->whereRaw('COALESCE(o.is_finished, 1) = 1')
            ->whereBetween('o.created_at', [$startDate, $endDate])
            ->whereNotIn('o.status', ['trash', 'draft'])
            ->select(
                'op.order_id',
                'op.product_id',
                'op.product_name',
                'op.qty',
                'op.price',
                'op.tax_amount',
                'op.discount_amount',
                'op.gross_amount',
                'op.is_gift',
                'o.status as order_status',
                'p.status as payment_status'
            )
            ->get();

        $prodStats = [];
        $orderBaskets = [];
        $totalPaidUnitsSold = 0;
        $totalGiftUnits = 0;
        $validOrderPaidItemCounts = [];
        $allValidBasketIds = [];

        foreach ($rows as $r) {
            $pid = intval($r->product_id);
            $key = $pid > 0 ? (string) $pid : ('name:' . trim((string) $r->product_name));
            $os = strtolower(trim((string) $r->order_status));
            $ps = strtolower(trim((string) $r->payment_status));
            $qty = max(1, intval($r->qty));
            $isGift = intval($r->is_gift ?? 0) === 1;
            $lineRev = $this->resolveLineRevenue($r, $qty);

            if (!isset($prodStats[$key])) {
                $prodStats[$key] = [
                    'product_id' => $pid > 0 ? $pid : null,
                    'name' => $r->product_name ?: ('Product #' . $pid),
                    'valid_orders_map' => [],
                    'paid_orders_map' => [],
                    'units_sold' => 0,
                    'paid_units' => 0,
                    'gift_units' => 0,
                    'net_revenue' => 0.0,
                    'cancel_return_units' => 0,
                ];
            }

            if ($this->isValidOrder($os, $ps)) {
                $oid = intval($r->order_id);
                $allValidBasketIds[$oid] = true;
                $prodStats[$key]['valid_orders_map'][$oid] = true;
                $prodStats[$key]['units_sold'] += $qty;

                if ($isGift) {
                    $prodStats[$key]['gift_units'] += $qty;
                    $totalGiftUnits += $qty;
                } else {
                    $prodStats[$key]['paid_orders_map'][$oid] = true;
                    $prodStats[$key]['paid_units'] += $qty;
                    $prodStats[$key]['net_revenue'] += $lineRev;
                    $totalPaidUnitsSold += $qty;
                    $validOrderPaidItemCounts[$oid] = ($validOrderPaidItemCounts[$oid] ?? 0) + $qty;

                    if ($pid > 0) {
                        $orderBaskets[$oid][$pid] = [
                            'id' => $pid,
                            'name' => $r->product_name,
                            'rev' => ($orderBaskets[$oid][$pid]['rev'] ?? 0.0) + $lineRev,
                        ];
                    }
                }
            } elseif (($os === 'cancelled' || $os === 'canceled' || $os === 'returned') && !$isGift) {
                $prodStats[$key]['cancel_return_units'] += $qty;
            }
        }

        // Enrich with SKU, stock, and customer review ratings
        $productIds = array_values(array_filter(array_column($prodStats, 'product_id')));
        $catalogMeta = [];
        $reviewMeta = [];

        if (!empty($productIds)) {
            foreach (array_chunk(array_unique($productIds), 1000) as $pChunk) {
                $pRows = DB::table('ec_products')
                    ->whereIn('id', $pChunk)
                    ->select('id', 'name', 'sku', 'stock_status', 'views')
                    ->get();
                foreach ($pRows as $pr) {
                    $catalogMeta[intval($pr->id)] = $pr;
                }

                $revRows = DB::table('ec_reviews')
                    ->whereIn('product_id', $pChunk)
                    ->where('status', 'published')
                    ->groupBy('product_id')
                    ->selectRaw('product_id, COUNT(*) as cnt, AVG(star) as avg_star')
                    ->get();
                foreach ($revRows as $rv) {
                    $reviewMeta[intval($rv->product_id)] = [
                        'cnt' => intval($rv->cnt),
                        'avg' => round(floatval($rv->avg_star), 2),
                    ];
                }
            }
        }

        // Store-wide review average
        $overallRev = DB::table('ec_reviews')
            ->where('status', 'published')
            ->selectRaw('COUNT(*) as total_reviews, COALESCE(AVG(star), 0) as avg_rating')
            ->first();

        $formattedProducts = [];
        $uniqueProductsSold = 0;
        foreach ($prodStats as $ps) {
            $vOrders = count($ps['paid_orders_map']) > 0 ? count($ps['paid_orders_map']) : count($ps['valid_orders_map']);
            if (count($ps['paid_orders_map']) > 0) {
                $uniqueProductsSold++;
            }
            // Hide pure complimentary sample vials (0 paid units) from commercial Top Products leaderboard
            if ($ps['paid_units'] === 0) {
                continue;
            }

            $pid = $ps['product_id'];
            $cat = $pid ? ($catalogMeta[$pid] ?? null) : null;
            $rev = $pid ? ($reviewMeta[$pid] ?? null) : null;

            $totalHandledUnits = $ps['paid_units'] + $ps['cancel_return_units'];
            $frictionPct = $totalHandledUnits > 0
                ? round(($ps['cancel_return_units'] / $totalHandledUnits) * 100, 1)
                : 0.0;

            $avgPrice = $ps['paid_units'] > 0 ? round($ps['net_revenue'] / $ps['paid_units'], 2) : 0.0;

            $formattedProducts[] = [
                'product_id' => $pid,
                'name' => $this->cleanText(($cat && !empty($cat->name)) ? $cat->name : $ps['name']),
                'sku' => ($cat && !empty($cat->sku)) ? $cat->sku : '-',
                'stock_status' => ($cat && !empty($cat->stock_status)) ? $cat->stock_status : 'in_stock',
                'valid_orders' => $vOrders,
                'units_sold' => $ps['paid_units'],
                'gift_units' => $ps['gift_units'],
                'net_revenue' => round($ps['net_revenue'], 2),
                'net_revenue_formatted' => $this->money($ps['net_revenue']),
                'avg_price_formatted' => $this->money($avgPrice),
                'cancel_return_units' => $ps['cancel_return_units'],
                'friction_pct' => $frictionPct,
                'rating' => $rev ? $rev['avg'] : null,
                'reviews_count' => $rev ? $rev['cnt'] : 0,
            ];
        }

        usort($formattedProducts, fn ($a, $b) => $b['net_revenue'] <=> $a['net_revenue']);
        $topProducts = array_slice($formattedProducts, 0, 150);

        // Compute Frequently Bought Together Pairs from multi-product paid baskets
        $pairCounts = [];
        $multiItemOrders = 0;
        foreach ($validOrderPaidItemCounts as $oid => $uCnt) {
            if ($uCnt >= 2) {
                $multiItemOrders++;
            }
        }

        foreach ($orderBaskets as $oid => $itemsMap) {
            if (count($itemsMap) < 2) {
                continue;
            }
            $items = array_values($itemsMap);
            usort($items, fn ($a, $b) => $a['id'] <=> $b['id']);
            $n = min(count($items), 8); // cap combinatorics on huge wholesale baskets
            for ($i = 0; $i < $n; $i++) {
                for ($j = $i + 1; $j < $n; $j++) {
                    $pKey = $items[$i]['id'] . '_' . $items[$j]['id'];
                    if (!isset($pairCounts[$pKey])) {
                        $pairCounts[$pKey] = [
                            'product_a' => $this->cleanText($items[$i]['name']),
                            'product_b' => $this->cleanText($items[$j]['name']),
                            'co_orders' => 0,
                            'pair_revenue' => 0.0,
                        ];
                    }
                    $pairCounts[$pKey]['co_orders']++;
                    $pairCounts[$pKey]['pair_revenue'] += ($items[$i]['rev'] + $items[$j]['rev']);
                }
            }
        }

        usort($pairCounts, fn ($a, $b) => ($b['co_orders'] <=> $a['co_orders']) ?: ($b['pair_revenue'] <=> $a['pair_revenue']));
        $topBundles = array_map(function ($b) {
            $b['pair_revenue_formatted'] = $this->money($b['pair_revenue']);
            return $b;
        }, array_slice($pairCounts, 0, 10));

        $totalValidBaskets = count($allValidBasketIds);
        $multiBasketRatePct = $totalValidBaskets > 0 ? round(($multiItemOrders / $totalValidBaskets) * 100, 1) : 0.0;

        return response()->json([
            'status' => 'success',
            'data' => [
                'kpis' => [
                    'units_sold' => $totalPaidUnitsSold,
                    'units_sold_formatted' => number_format($totalPaidUnitsSold),
                    'gift_units' => $totalGiftUnits,
                    'gift_units_formatted' => number_format($totalGiftUnits),
                    'unique_products_sold' => $uniqueProductsSold,
                    'total_catalog_products' => intval(DB::table('ec_products')->where('status', 'published')->where('is_variation', 0)->count()),
                    'multi_item_orders' => $multiItemOrders,
                    'multi_item_orders_formatted' => number_format($multiItemOrders),
                    'total_valid_baskets_formatted' => number_format($totalValidBaskets),
                    'multi_basket_rate_pct' => $multiBasketRatePct,
                    'avg_rating' => round(floatval($overallRev->avg_rating ?? 0), 2),
                    'total_reviews' => intval($overallRev->total_reviews ?? 0),
                    'total_reviews_formatted' => number_format(intval($overallRev->total_reviews ?? 0)),
                ],
                'products' => $topProducts,
                'bundles' => $topBundles,
            ],
        ]);
    }

    /**
     * Product Cross-Sell Companion Drilldown Modal
     */
    public function ajaxProductAffinity(Request $request, int $productId)
    {
        $this->authorizeAnalytics();
        [$startDate, $endDate] = $this->parseDateRange($request);

        $affQuery = DB::table('ec_order_product as op')
            ->join('ec_orders as o', 'o.id', '=', 'op.order_id')
            ->leftJoin('payments as p', 'p.id', '=', 'o.payment_id')
            ->where('op.product_id', $productId)
            ->whereRaw('COALESCE(op.is_gift, 0) = 0')
            ->whereBetween('o.created_at', [$startDate, $endDate]);

        $orderIds = $this->applyValidOrderQuery($affQuery)
            ->distinct()
            ->pluck('op.order_id')
            ->toArray();

        $totalTargetOrders = count($orderIds);
        $companions = [];

        if (!empty($orderIds)) {
            foreach (array_chunk($orderIds, 2000) as $chunk) {
                $coRows = DB::table('ec_order_product')
                    ->whereIn('order_id', $chunk)
                    ->where('product_id', '!=', $productId)
                    ->whereNotNull('product_id')
                    ->whereRaw('COALESCE(is_gift, 0) = 0')
                    ->select('order_id', 'product_id', 'product_name', 'qty', 'price', 'tax_amount', 'discount_amount', 'gross_amount', 'is_gift')
                    ->get();
                foreach ($coRows as $cr) {
                    $cid = intval($cr->product_id);
                    $qty = max(1, intval($cr->qty));
                    if (!isset($companions[$cid])) {
                        $companions[$cid] = [
                            'product_id' => $cid,
                            'name' => $cr->product_name,
                            'orders_map' => [],
                            'units' => 0,
                            'revenue' => 0.0,
                        ];
                    }
                    $companions[$cid]['orders_map'][intval($cr->order_id)] = true;
                    $companions[$cid]['units'] += $qty;
                    $companions[$cid]['revenue'] += $this->resolveLineRevenue($cr, $qty);
                }
            }
        }

        $list = [];
        foreach ($companions as $c) {
            $coCnt = count($c['orders_map']);
            $list[] = [
                'product_id' => $c['product_id'],
                'name' => $this->cleanText($c['name']),
                'co_orders' => $coCnt,
                'attach_rate_pct' => $totalTargetOrders > 0 ? round(($coCnt / $totalTargetOrders) * 100, 1) : 0.0,
                'units' => $c['units'],
                'revenue_formatted' => $this->money($c['revenue']),
            ];
        }

        usort($list, fn ($a, $b) => $b['co_orders'] <=> $a['co_orders']);

        $prod = DB::table('ec_products')->where('id', $productId)->select('id', 'name', 'sku')->first();

        return response()->json([
            'status' => 'success',
            'product' => [
                'id' => $productId,
                'name' => $this->cleanText($prod->name ?? ('Product #' . $productId)),
                'sku' => $prod->sku ?? '-',
                'total_orders' => $totalTargetOrders,
            ],
            'companions' => array_slice($list, 0, 15),
        ]);
    }

    // =========================================================================
    //  UNIT 4: COUPONS, DISCOUNTS & PROMOTIONS ROI
    // =========================================================================
    public function ajaxCoupons(Request $request)
    {
        $this->authorizeAnalytics();
        [$startDate, $endDate] = $this->parseDateRange($request);

        $orders = DB::table('ec_orders as o')
            ->leftJoin('payments as p', 'p.id', '=', 'o.payment_id')
            ->whereRaw('COALESCE(o.is_finished, 1) = 1')
            ->whereBetween('o.created_at', [$startDate, $endDate])
            ->whereNotIn('o.status', ['trash', 'draft'])
            ->select(
                'o.id',
                'o.amount',
                'o.sub_total',
                'o.discount_amount',
                'o.coupon_code',
                'o.discount_description',
                'o.status as order_status',
                'p.status as payment_status'
            )
            ->get();

        $orderIds = $orders->pluck('id')->map(fn ($id) => intval($id))->toArray();
        $itemDiscountByOrder = [];
        if (!empty($orderIds)) {
            $wantedOrderMap = array_fill_keys($orderIds, true);
            $opRows = DB::table('ec_order_product')
                ->whereBetween('order_id', [min($orderIds), max($orderIds)])
                ->whereRaw('COALESCE(is_gift, 0) = 0')
                ->where('discount_amount', '>', 0)
                ->groupBy('order_id')
                ->selectRaw('order_id, SUM(COALESCE(discount_amount, 0)) as sum_disc')
                ->get();
            foreach ($opRows as $opRow) {
                $oid = intval($opRow->order_id);
                if (isset($wantedOrderMap[$oid])) {
                    $itemDiscountByOrder[$oid] = abs(floatval($opRow->sum_disc));
                }
            }
        }

        $discountRules = $this->loadKnownCouponRules();

        $totalValidOrders = 0;
        $totalValidRevenue = 0.0;
        $discountedValidOrders = 0;
        $couponCodeValidOrders = 0;
        $itemPromoOnlyValidOrders = 0;
        $couponValidRevenue = 0.0;
        $noCouponValidOrders = 0;
        $noCouponValidRevenue = 0.0;
        $totalDiscountGiven = 0.0;
        $couponDiscountGiven = 0.0;
        $itemPromoDiscountGiven = 0.0;

        $couponsMap = [];

        foreach ($orders as $row) {
            $oid = intval($row->id);
            $os = strtolower(trim((string) $row->order_status));
            $ps = strtolower(trim((string) $row->payment_status));
            $isValid = $this->isValidOrder($os, $ps);
            $amt = floatval($row->amount);
            $ordDisc = abs(floatval($row->discount_amount ?? 0));
            $disc = $ordDisc > 0 ? $ordDisc : ($itemDiscountByOrder[$oid] ?? 0.0);
            $upperCode = $this->normalizeCouponCode($row->coupon_code ?? '', $discountRules);
            // Ignore unverified 1-off text typed into coupon field when it isn't a known code and gave 0 discount
            if ($upperCode !== '' && !isset($discountRules[$upperCode]) && $disc <= 0) {
                $upperCode = '';
            }
            $hasCode = ($upperCode !== '');

            if ($isValid) {
                $totalValidOrders++;
                $totalValidRevenue += $amt;
                $totalDiscountGiven += $disc;

                if ($hasCode || $disc > 0) {
                    $discountedValidOrders++;
                }

                if ($hasCode) {
                    $couponCodeValidOrders++;
                    $couponValidRevenue += $amt;
                    $couponDiscountGiven += $disc;
                } else {
                    $noCouponValidOrders++;
                    $noCouponValidRevenue += $amt;
                    if ($disc > 0) {
                        $itemPromoOnlyValidOrders++;
                        $itemPromoDiscountGiven += $disc;
                    }
                }
            }

            if ($hasCode) {
                if (!isset($couponsMap[$upperCode])) {
                    $rule = $discountRules[$upperCode] ?? null;
                    $ruleLabel = $rule
                        ? ($rule['title'] ?: ($rule['is_percent'] ? ($rule['value'] . '% Off') : ($rule['value'] . ' AED Off')))
                        : 'Promo Code';

                    $couponsMap[$upperCode] = [
                        'code' => $upperCode,
                        'rule_label' => $ruleLabel,
                        'valid_orders' => 0,
                        'non_valid_orders' => 0,
                        'discount_given' => 0.0,
                        'net_revenue' => 0.0,
                    ];
                }

                if ($isValid) {
                    $couponsMap[$upperCode]['valid_orders']++;
                    $couponsMap[$upperCode]['discount_given'] += $disc;
                    $couponsMap[$upperCode]['net_revenue'] += $amt;
                } else {
                    $couponsMap[$upperCode]['non_valid_orders']++;
                }
            }
        }

        $couponList = [];
        foreach ($couponsMap as $c) {
            $aov = $c['valid_orders'] > 0 ? round($c['net_revenue'] / $c['valid_orders'], 2) : 0.0;
            $gross = $c['net_revenue'] + $c['discount_given'];
            $effDiscPct = $gross > 0 ? round(($c['discount_given'] / $gross) * 100, 1) : 0.0;

            $couponList[] = [
                'code' => $c['code'],
                'rule_label' => $c['rule_label'],
                'valid_orders' => $c['valid_orders'],
                'non_valid_orders' => $c['non_valid_orders'],
                'discount_given' => round($c['discount_given'], 2),
                'discount_given_formatted' => $this->money($c['discount_given']),
                'net_revenue' => round($c['net_revenue'], 2),
                'net_revenue_formatted' => $this->money($c['net_revenue']),
                'aov' => $aov,
                'aov_formatted' => $this->money($aov),
                'effective_discount_pct' => $effDiscPct,
            ];
        }

        usort($couponList, fn ($a, $b) => ($b['net_revenue'] <=> $a['net_revenue']) ?: ($b['valid_orders'] <=> $a['valid_orders']));

        $discountedSharePct = $totalValidOrders > 0 ? round(($discountedValidOrders / $totalValidOrders) * 100, 1) : 0.0;
        $couponCodeSharePct = $totalValidOrders > 0 ? round(($couponCodeValidOrders / $totalValidOrders) * 100, 1) : 0.0;
        $couponRevSharePct = $totalValidRevenue > 0 ? round(($couponValidRevenue / $totalValidRevenue) * 100, 1) : 0.0;
        $couponAov = $couponCodeValidOrders > 0 ? round($couponValidRevenue / $couponCodeValidOrders, 2) : 0.0;
        $noCouponAov = $noCouponValidOrders > 0 ? round($noCouponValidRevenue / $noCouponValidOrders, 2) : 0.0;

        $campaignsBundle = $this->buildCampaignsTimelineDataset($startDate, $endDate, $discountRules);

        return response()->json([
            'status' => 'success',
            'data' => [
                'kpis' => [
                    'coupon_orders' => $discountedValidOrders,
                    'coupon_orders_formatted' => number_format($discountedValidOrders),
                    'coupon_code_orders' => $couponCodeValidOrders,
                    'coupon_code_orders_formatted' => number_format($couponCodeValidOrders),
                    'item_promo_orders' => $itemPromoOnlyValidOrders,
                    'item_promo_orders_formatted' => number_format($itemPromoOnlyValidOrders),
                    'total_valid_orders_formatted' => number_format($totalValidOrders),
                    'coupon_order_share_pct' => $discountedSharePct,
                    'coupon_code_share_pct' => $couponCodeSharePct,
                    'total_discount_given' => round($totalDiscountGiven, 2),
                    'total_discount_given_formatted' => $this->money($totalDiscountGiven),
                    'coupon_discount_given_formatted' => $this->money($couponDiscountGiven),
                    'item_promo_discount_given_formatted' => $this->money($itemPromoDiscountGiven),
                    'coupon_net_revenue' => round($couponValidRevenue, 2),
                    'coupon_net_revenue_formatted' => $this->money($couponValidRevenue),
                    'total_valid_revenue_formatted' => $this->money($totalValidRevenue),
                    'coupon_revenue_share_pct' => $couponRevSharePct,
                    'coupon_aov' => $couponAov,
                    'coupon_aov_formatted' => $this->money($couponAov),
                    'no_coupon_orders_formatted' => number_format($noCouponValidOrders),
                    'no_coupon_revenue_formatted' => $this->money($noCouponValidRevenue),
                    'no_coupon_aov' => $noCouponAov,
                    'no_coupon_aov_formatted' => $this->money($noCouponAov),
                ],
                'coupons' => $couponList,
                'campaigns_lifetime' => $campaignsBundle['lifetime'],
                'campaigns_period' => $campaignsBundle['period'],
            ],
        ]);
    }

    /**
     * Build Campaign & Promotion Timeline performance across all-time and selected date range
     * from ec_order_product.campaign + ec_orders + promotions.
     */
    private function buildCampaignsTimelineDataset(Carbon $startDate, Carbon $endDate, array $knownCouponRules = []): array
    {
        $promoMetaByKey = [];
        if (Schema::hasTable('promotions')) {
            $pRows = DB::table('promotions')
                ->whereRaw('COALESCE(isDeleted, 0) = 0')
                ->select('name', 'type', 'start_date', 'end_date')
                ->orderBy('id', 'DESC')
                ->get();
            foreach ($pRows as $pr) {
                $pName = trim((string) ($pr->name ?? ''));
                if ($pName === '') {
                    continue;
                }
                $k1 = mb_strtolower($pName, 'UTF-8');
                if (!isset($promoMetaByKey[$k1])) {
                    $promoMetaByKey[$k1] = [
                        'title' => $pName,
                        'type' => strtolower((string) $pr->type),
                    ];
                }
            }
        }

        $campLines = DB::table('ec_order_product')
            ->whereNotNull('campaign')
            ->whereRaw("TRIM(campaign) != ''")
            ->groupBy('order_id', 'campaign', 'is_gift')
            ->selectRaw('
                order_id,
                TRIM(campaign) as raw_campaign,
                COALESCE(is_gift, 0) as is_gift,
                SUM(qty) as units,
                SUM(COALESCE(discount_amount, 0)) as line_disc
            ')
            ->get();

        if ($campLines->isEmpty()) {
            return ['lifetime' => [], 'period' => []];
        }

        $taggedOrderMap = [];
        foreach ($campLines as $clRow) {
            $taggedOrderMap[intval($clRow->order_id)] = true;
        }
        $minTaggedId = min(array_keys($taggedOrderMap));
        $maxTaggedId = max(array_keys($taggedOrderMap));

        $ordersById = [];
        $oRows = DB::table('ec_orders as o')
            ->leftJoin('payments as p', 'p.id', '=', 'o.payment_id')
            ->whereBetween('o.id', [$minTaggedId, $maxTaggedId])
            ->whereRaw('COALESCE(o.is_finished, 1) = 1')
            ->whereNotIn('o.status', ['trash', 'draft'])
            ->select(
                'o.id',
                'o.amount',
                'o.tax_amount',
                'o.shipping_amount',
                'o.service_amount',
                'o.cod_charge',
                'o.coupon_code',
                'o.status as order_status',
                'o.created_at',
                'p.status as payment_status'
            )
            ->get();
        foreach ($oRows as $or) {
            $oidKey = intval($or->id);
            if (isset($taggedOrderMap[$oidKey])) {
                $ordersById[$oidKey] = $or;
            }
        }

        $startTs = $startDate->timestamp;
        $endTs = $endDate->timestamp;

        $buckets = [
            'lifetime' => [],
            'period' => [],
        ];

        foreach ($campLines as $cl) {
            $oid = intval($cl->order_id);
            $ord = $ordersById[$oid] ?? null;
            if (!$ord) {
                continue;
            }

            $rawCamp = $this->cleanText($cl->raw_campaign);
            if ($rawCamp === '') {
                continue;
            }
            $cKey = mb_strtolower($rawCamp, 'UTF-8');

            $os = strtolower(trim((string) $ord->order_status));
            $ps = strtolower(trim((string) $ord->payment_status));
            $isValid = $this->isValidOrder($os, $ps);
            $ordTs = $ord->created_at ? strtotime($ord->created_at) : null;
            $inPeriod = ($ordTs !== null && $ordTs >= $startTs && $ordTs <= $endTs);

            $amt = floatval($ord->amount);
            $ordTax = max(0.0, floatval($ord->tax_amount ?? 0));
            $ordCharges = max(0.0, floatval($ord->shipping_amount ?? 0))
                + max(0.0, floatval($ord->service_amount ?? 0))
                + max(0.0, floatval($ord->cod_charge ?? 0));
            $ordGrossEx = max(0.0, $amt - $ordTax - $ordCharges);

            $isGiftLine = intval($cl->is_gift) === 1;
            $units = max(0, intval($cl->units));
            $lineDisc = abs(floatval($cl->line_disc));
            $ordCouponUpper = strtoupper(trim((string) ($ord->coupon_code ?? '')));

            $scopesToUpdate = ['lifetime'];
            if ($inPeriod) {
                $scopesToUpdate[] = 'period';
            }

            foreach ($scopesToUpdate as $sc) {
                if (!isset($buckets[$sc][$cKey])) {
                    $buckets[$sc][$cKey] = [
                        'key' => $cKey,
                        'raw_name' => $rawCamp,
                        'valid_orders_map' => [],
                        'non_valid_orders_map' => [],
                        'net_revenue' => 0.0,
                        'gross_revenue' => 0.0,
                        'paid_units' => 0,
                        'gift_units' => 0,
                        'discount_value' => 0.0,
                        'coupon_match_orders' => 0,
                        'min_valid_ts' => null,
                        'max_valid_ts' => null,
                        'min_any_ts' => null,
                        'max_any_ts' => null,
                    ];
                }

                $entry = &$buckets[$sc][$cKey];

                if ($ordTs !== null) {
                    if ($entry['min_any_ts'] === null || $ordTs < $entry['min_any_ts']) {
                        $entry['min_any_ts'] = $ordTs;
                    }
                    if ($entry['max_any_ts'] === null || $ordTs > $entry['max_any_ts']) {
                        $entry['max_any_ts'] = $ordTs;
                    }
                }

                if ($isValid) {
                    if (!isset($entry['valid_orders_map'][$oid])) {
                        $entry['valid_orders_map'][$oid] = true;
                        $entry['net_revenue'] += $amt;
                        $entry['gross_revenue'] += $ordGrossEx;
                        if ($ordCouponUpper !== '' && $ordCouponUpper === strtoupper($rawCamp)) {
                            $entry['coupon_match_orders']++;
                        }
                    }
                    if ($isGiftLine) {
                        $entry['gift_units'] += $units;
                    } else {
                        $entry['paid_units'] += $units;
                    }
                    $entry['discount_value'] += $lineDisc;

                    if ($ordTs !== null) {
                        if ($entry['min_valid_ts'] === null || $ordTs < $entry['min_valid_ts']) {
                            $entry['min_valid_ts'] = $ordTs;
                        }
                        if ($entry['max_valid_ts'] === null || $ordTs > $entry['max_valid_ts']) {
                            $entry['max_valid_ts'] = $ordTs;
                        }
                    }
                } else {
                    $entry['non_valid_orders_map'][$oid] = true;
                }
                unset($entry);
            }
        }

        $result = ['lifetime' => [], 'period' => []];
        foreach (['lifetime', 'period'] as $sc) {
            $rows = [];
            foreach ($buckets[$sc] as $cKey => $b) {
                $validCnt = count($b['valid_orders_map']);
                $nonValidCnt = count($b['non_valid_orders_map']);
                if ($validCnt === 0 && $nonValidCnt === 0) {
                    continue;
                }

                $minTs = $b['min_valid_ts'] ?? $b['min_any_ts'];
                $maxTs = $b['max_valid_ts'] ?? $b['max_any_ts'];
                $startDt = $minTs ? Carbon::createFromTimestamp($minTs, self::TZ) : null;
                $endDt = $maxTs ? Carbon::createFromTimestamp($maxTs, self::TZ) : null;
                $startStr = $startDt ? $startDt->format('Y-m-d') : '-';
                $endStr = $endDt ? $endDt->format('Y-m-d') : '-';
                $activeDays = ($startDt && $endDt)
                    ? max(1, $startDt->copy()->startOfDay()->diffInDays($endDt->copy()->startOfDay()) + 1)
                    : 1;

                $promoMeta = $promoMetaByKey[$cKey] ?? null;
                $upperRaw = strtoupper($b['raw_name']);
                $isSample = str_contains($cKey, 'free_sample') || str_contains($cKey, 'sample_');

                if ($isSample) {
                    $promoType = 'sample';
                    $promoTypeLabel = '3ML Sample';
                } elseif (
                    ($promoMeta && in_array($promoMeta['type'], ['bogo', 'buy_x_get_y'], true))
                    || str_contains($cKey, 'bogo')
                    || preg_match('/(?:^|[\s_-])b\d+g(?:\d+|o)(?:$|[\s_-])|buy[_\s]+\d+[_\s]+get[_\s]+\d+/i', $cKey)
                ) {
                    $promoType = 'bogo';
                    $promoTypeLabel = 'BOGO';
                } elseif (
                    ($promoMeta && $promoMeta['type'] === 'foc')
                    || str_contains($cKey, 'foc')
                    || str_contains($cKey, 'free_gift')
                    || ($b['gift_units'] > 0 && $b['paid_units'] === 0)
                ) {
                    $promoType = 'foc';
                    $promoTypeLabel = 'Free Gift (FOC)';
                } elseif (
                    isset($knownCouponRules[$upperRaw])
                    || $b['coupon_match_orders'] > 0
                    || ($promoMeta && $promoMeta['type'] === 'coupon')
                ) {
                    $promoType = 'coupon';
                    $promoTypeLabel = 'Coupon';
                } else {
                    $promoType = 'sale';
                    $promoTypeLabel = $activeDays <= 2 ? 'Flash Sale' : 'Sale Discount';
                }

                $displayName = $promoMeta['title'] ?? $b['raw_name'];
                $ordersPerDay = round($validCnt / $activeDays, 1);
                $aov = $validCnt > 0 ? round($b['net_revenue'] / $validCnt, 2) : 0.0;

                $rows[] = [
                    'campaign' => $b['raw_name'],
                    'display_name' => $displayName,
                    'promo_type' => $promoType,
                    'promo_type_label' => $promoTypeLabel,
                    'is_sample' => $isSample,
                    'start_date' => $startStr,
                    'end_date' => $endStr,
                    'last_ts' => $maxTs ?? 0,
                    'active_days' => $activeDays,
                    'valid_orders' => $validCnt,
                    'non_valid_orders' => $nonValidCnt,
                    'orders_per_day' => $ordersPerDay,
                    'paid_units' => $b['paid_units'],
                    'gift_units' => $b['gift_units'],
                    'discount_value' => round($b['discount_value'], 2),
                    'discount_value_formatted' => $this->money($b['discount_value']),
                    'gross_revenue' => round($b['gross_revenue'], 2),
                    'gross_revenue_formatted' => $this->money($b['gross_revenue']),
                    'net_revenue' => round($b['net_revenue'], 2),
                    'net_revenue_formatted' => $this->money($b['net_revenue']),
                    'aov' => $aov,
                    'aov_formatted' => $this->money($aov),
                ];
            }

            usort($rows, fn ($a, $b) => ($b['net_revenue'] <=> $a['net_revenue']) ?: ($b['valid_orders'] <=> $a['valid_orders']));
            $result[$sc] = $rows;
        }

        return $result;
    }

    // =========================================================================
    //  UNIT 5: CUSTOMER RETENTION, VIP REPEAT BUYERS & UNIVERSAL LOOKUP
    // =========================================================================
    private function buildCustomerRetentionDataset(string $scope, Carbon $startDate, Carbon $endDate, int $minOrders = 2, int $topLimit = 150): array
    {
        $isPeriod = ($scope === 'period');
        $startTs = $startDate->timestamp;
        $endTs = $endDate->timestamp;

        $rawOrders = DB::table('ec_orders as o')
            ->leftJoin('payments as p', 'p.id', '=', 'o.payment_id')
            ->whereRaw('COALESCE(o.is_finished, 1) = 1')
            ->whereNotIn('o.status', ['trash', 'draft'])
            ->select(
                'o.id',
                'o.user_id',
                'o.amount',
                'o.status as order_status',
                'o.created_at',
                'p.payment_channel',
                'p.status as payment_status'
            )
            ->orderBy('o.created_at', 'ASC')
            ->orderBy('o.id', 'ASC')
            ->get();

        $customers = [];
        $validOrderEvents = [];

        foreach ($rawOrders as $row) {
            $uid = intval($row->user_id);
            $cKey = $uid > 0 ? (string) $uid : ('order:' . $row->id);

            if (!isset($customers[$cKey])) {
                $customers[$cKey] = [
                    'key' => $cKey,
                    'user_id' => $uid,
                    'lifetime_orders' => 0,
                    'lifetime_spend' => 0.0,
                    'period_orders' => 0,
                    'period_spend' => 0.0,
                    'cancelled_orders' => 0,
                    'returned_orders' => 0,
                    'first_order_ts' => null,
                    'last_order_ts' => null,
                    'first_order_at' => null,
                    'last_order_at' => null,
                    'last_order_id' => intval($row->id),
                    'payment_counts' => [],
                ];
            }

            $os = strtolower(trim((string) $row->order_status));
            if ($os === 'cancelled' || $os === 'canceled') {
                $customers[$cKey]['cancelled_orders']++;
                continue;
            }
            if ($os === 'returned') {
                $customers[$cKey]['returned_orders']++;
                continue;
            }

            if (!$this->isValidOrder($os, $row->payment_status)) {
                continue;
            }

            $amt = floatval($row->amount);
            $ts = $row->created_at ? strtotime($row->created_at) : null;
            $isFirstEverForCustomer = ($customers[$cKey]['lifetime_orders'] === 0);

            $customers[$cKey]['lifetime_orders']++;
            $customers[$cKey]['lifetime_spend'] += $amt;
            $customers[$cKey]['last_order_id'] = intval($row->id);

            if ($ts) {
                if ($customers[$cKey]['first_order_ts'] === null || $ts < $customers[$cKey]['first_order_ts']) {
                    $customers[$cKey]['first_order_ts'] = $ts;
                    $customers[$cKey]['first_order_at'] = $row->created_at;
                }
                if ($customers[$cKey]['last_order_ts'] === null || $ts >= $customers[$cKey]['last_order_ts']) {
                    $customers[$cKey]['last_order_ts'] = $ts;
                    $customers[$cKey]['last_order_at'] = $row->created_at;
                }
            }

            $paySlug = strtolower(trim((string) ($row->payment_channel ?: 'cod')));
            $customers[$cKey]['payment_counts'][$paySlug] = ($customers[$cKey]['payment_counts'][$paySlug] ?? 0) + 1;

            $inPeriod = ($ts !== null && $ts >= $startTs && $ts <= $endTs);
            if ($inPeriod) {
                $customers[$cKey]['period_orders']++;
                $customers[$cKey]['period_spend'] += $amt;
            }

            if (!$isPeriod || $inPeriod) {
                $validOrderEvents[] = [
                    'cKey' => $cKey,
                    'amount' => $amt,
                    'ts' => $ts,
                    'is_first_ever' => $isFirstEverForCustomer,
                    'pay_slug' => $paySlug,
                ];
            }
        }

        $totalBuyers = 0;
        $repeatBuyers = 0;
        $vipBuyers = 0;
        $totalValidOrders = 0;
        $repeatBuyerOrders = 0;
        $oneTimeBuyerOrders = 0;
        $totalRevenue = 0.0;
        $repeatRevenue = 0.0;
        $oneTimeRevenue = 0.0;
        $vipRevenue = 0.0;
        $repeatLifetimeLtvSum = 0.0;

        $repurchaseIntervals = [];
        $maxOrdersBySingle = 0;

        $freqBuckets = [
            '1 Order (One-Time)' => ['count' => 0, 'revenue' => 0.0],
            '2 Orders' => ['count' => 0, 'revenue' => 0.0],
            '3 Orders' => ['count' => 0, 'revenue' => 0.0],
            '4-5 Orders' => ['count' => 0, 'revenue' => 0.0],
            '6+ Orders (VIP)' => ['count' => 0, 'revenue' => 0.0],
        ];

        $qualifyingRepeatCustomers = [];

        foreach ($customers as $cKey => $c) {
            if ($c['lifetime_orders'] <= 0) {
                continue;
            }
            if ($isPeriod && $c['period_orders'] <= 0) {
                continue;
            }

            $activeOrders = $isPeriod ? $c['period_orders'] : $c['lifetime_orders'];
            $activeSpend = $isPeriod ? $c['period_spend'] : $c['lifetime_spend'];
            $lifeOrders = $c['lifetime_orders'];
            $lifeSpend = $c['lifetime_spend'];

            $totalBuyers++;
            $totalValidOrders += $activeOrders;
            $totalRevenue += $activeSpend;

            if ($lifeOrders > $maxOrdersBySingle) {
                $maxOrdersBySingle = $lifeOrders;
            }

            if ($lifeOrders >= 2) {
                $repeatBuyers++;
                $repeatBuyerOrders += $activeOrders;
                $repeatRevenue += $activeSpend;
                $repeatLifetimeLtvSum += $lifeSpend;

                if ($c['first_order_ts'] && $c['last_order_ts'] && $lifeOrders > 1) {
                    $spanDays = max(0, ($c['last_order_ts'] - $c['first_order_ts']) / 86400.0);
                    $repurchaseIntervals[] = $spanDays / ($lifeOrders - 1);
                }
            } else {
                $oneTimeBuyerOrders += $activeOrders;
                $oneTimeRevenue += $activeSpend;
            }

            if ($lifeOrders >= 3) {
                $vipBuyers++;
                $vipRevenue += $activeSpend;
            }

            if ($lifeOrders === 1) {
                $freqBuckets['1 Order (One-Time)']['count']++;
                $freqBuckets['1 Order (One-Time)']['revenue'] += $activeSpend;
            } elseif ($lifeOrders === 2) {
                $freqBuckets['2 Orders']['count']++;
                $freqBuckets['2 Orders']['revenue'] += $activeSpend;
            } elseif ($lifeOrders === 3) {
                $freqBuckets['3 Orders']['count']++;
                $freqBuckets['3 Orders']['revenue'] += $activeSpend;
            } elseif ($lifeOrders <= 5) {
                $freqBuckets['4-5 Orders']['count']++;
                $freqBuckets['4-5 Orders']['revenue'] += $activeSpend;
            } else {
                $freqBuckets['6+ Orders (VIP)']['count']++;
                $freqBuckets['6+ Orders (VIP)']['revenue'] += $activeSpend;
            }

            if ($lifeOrders >= $minOrders) {
                $qualifyingRepeatCustomers[] = $c;
            }
        }

        $trendMap = [];
        $repeatPayCounts = [];
        $daysDiff = $startDate->diffInDays($endDate);

        foreach ($validOrderEvents as $ev) {
            $c = $customers[$ev['cKey']];
            $isRepeatOrder = !$ev['is_first_ever'];

            if ($ev['ts']) {
                if ($isPeriod) {
                    $tKey = ($daysDiff <= 1)
                        ? Carbon::createFromTimestamp($ev['ts'], self::TZ)->format('H:00')
                        : ($daysDiff > 120
                            ? Carbon::createFromTimestamp($ev['ts'], self::TZ)->format('Y-m')
                            : Carbon::createFromTimestamp($ev['ts'], self::TZ)->format('Y-m-d'));
                } else {
                    $tKey = Carbon::createFromTimestamp($ev['ts'], self::TZ)->format('Y-m');
                }

                if (!isset($trendMap[$tKey])) {
                    $trendMap[$tKey] = [
                        'new_orders' => 0,
                        'returning_orders' => 0,
                        'new_revenue' => 0.0,
                        'returning_revenue' => 0.0,
                    ];
                }

                if ($isRepeatOrder) {
                    $trendMap[$tKey]['returning_orders']++;
                    $trendMap[$tKey]['returning_revenue'] += $ev['amount'];
                } else {
                    $trendMap[$tKey]['new_orders']++;
                    $trendMap[$tKey]['new_revenue'] += $ev['amount'];
                }
            }

            if ($c['lifetime_orders'] >= 2) {
                $label = $this->formatPaymentChannelLabel($ev['pay_slug']);
                $repeatPayCounts[$label] = ($repeatPayCounts[$label] ?? 0) + 1;
            }
        }

        ksort($trendMap);
        if (!$isPeriod && count($trendMap) > 18) {
            $trendMap = array_slice($trendMap, -18, 18, true);
        }
        arsort($repeatPayCounts);

        usort($qualifyingRepeatCustomers, function ($a, $b) use ($isPeriod) {
            if ($isPeriod && $b['period_spend'] !== $a['period_spend']) {
                return $b['period_spend'] <=> $a['period_spend'];
            }
            if ($b['lifetime_spend'] !== $a['lifetime_spend']) {
                return $b['lifetime_spend'] <=> $a['lifetime_spend'];
            }
            return $b['lifetime_orders'] <=> $a['lifetime_orders'];
        });

        $totalMatchingRepeat = count($qualifyingRepeatCustomers);
        $slicedCustomers = $topLimit > 0 ? array_slice($qualifyingRepeatCustomers, 0, $topLimit) : $qualifyingRepeatCustomers;

        $userIds = [];
        $lastOrderIds = [];
        foreach ($slicedCustomers as $sc) {
            if ($sc['user_id'] > 0) $userIds[] = $sc['user_id'];
            if ($sc['last_order_id'] > 0) $lastOrderIds[] = $sc['last_order_id'];
        }

        $customerProfiles = [];
        if (!empty($userIds)) {
            foreach (array_chunk(array_unique($userIds), 1000) as $uChunk) {
                foreach (DB::table('ec_customers')->whereIn('id', $uChunk)->select('id', 'name', 'email', 'phone', 'created_at')->get() as $r) {
                    $customerProfiles[intval($r->id)] = $r;
                }
            }
        }

        $addressByOrder = [];
        if (!empty($lastOrderIds)) {
            foreach (array_chunk(array_unique($lastOrderIds), 1000) as $oChunk) {
                foreach (DB::table('ec_order_addresses')->whereIn('order_id', $oChunk)->select('order_id', 'name', 'phone', 'email', 'city', 'state', 'type')->get() as $ar) {
                    $oid = intval($ar->order_id);
                    if (!isset($addressByOrder[$oid]) || $ar->type === 'shipping_address') {
                        $addressByOrder[$oid] = $ar;
                    }
                }
            }
        }

        $nowTs = Carbon::now(self::TZ)->timestamp;
        $formattedTopCustomers = [];
        foreach ($slicedCustomers as $idx => $sc) {
            $prof = $sc['user_id'] > 0 ? ($customerProfiles[$sc['user_id']] ?? null) : null;
            $addr = $addressByOrder[$sc['last_order_id']] ?? null;

            $name = trim((string) ($prof->name ?? $addr->name ?? 'Guest Customer'));
            $phone = trim((string) ($prof->phone ?? $addr->phone ?? ''));
            $email = trim((string) ($prof->email ?? $addr->email ?? ''));
            $city = $addr ? $this->normalizeUaeEmirate($addr->city, $addr->state) : 'UAE';

            $payCounts = $sc['payment_counts'];
            arsort($payCounts);
            $topPaySlug = array_key_first($payCounts) ?: 'cod';
            $preferredPayment = $this->formatPaymentChannelLabel($topPaySlug);

            $ltvSpend = round($sc['lifetime_spend'], 2);
            $lifeOrders = $sc['lifetime_orders'];
            $aov = $lifeOrders > 0 ? round($ltvSpend / $lifeOrders, 2) : 0.0;

            $avgCycleDays = null;
            if ($sc['first_order_ts'] && $sc['last_order_ts'] && $lifeOrders > 1) {
                $avgCycleDays = round(max(0, ($sc['last_order_ts'] - $sc['first_order_ts']) / 86400.0) / ($lifeOrders - 1), 1);
            }

            $daysSinceLast = $sc['last_order_ts']
                ? intval(floor(max(0, ($nowTs - $sc['last_order_ts']) / 86400.0)))
                : null;

            if ($lifeOrders >= 5) {
                $tier = 'VIP (5+)';
            } elseif ($daysSinceLast !== null && $daysSinceLast > 120) {
                $tier = 'Inactive >120d';
            } elseif ($lifeOrders >= 3) {
                $tier = 'Loyal (3-4)';
            } else {
                $tier = 'Repeat (2)';
            }

            $formattedTopCustomers[] = [
                'rank' => $idx + 1,
                'customer_key' => $sc['key'],
                'customer_id' => $sc['user_id'] > 0 ? $sc['user_id'] : null,
                'name' => $name ?: 'Customer',
                'phone' => $phone ?: '-',
                'email' => $email ?: '-',
                'city' => $city,
                'lifetime_orders' => $lifeOrders,
                'ltv_spend' => $ltvSpend,
                'ltv_spend_formatted' => $this->money($ltvSpend),
                'aov' => $aov,
                'aov_formatted' => $this->money($aov),
                'period_orders' => $sc['period_orders'],
                'period_spend' => round($sc['period_spend'], 2),
                'period_spend_formatted' => $this->money($sc['period_spend']),
                'cancelled_orders' => $sc['cancelled_orders'],
                'returned_orders' => $sc['returned_orders'],
                'preferred_payment' => $preferredPayment,
                'first_order_date' => $sc['first_order_at'] ? Carbon::parse($sc['first_order_at'])->timezone(self::TZ)->format('Y-m-d') : '-',
                'last_order_date' => $sc['last_order_at'] ? Carbon::parse($sc['last_order_at'])->timezone(self::TZ)->format('Y-m-d') : '-',
                'days_since_last' => $daysSinceLast,
                'avg_cycle_days' => $avgCycleDays,
                'tier' => $tier,
            ];
        }

        $repeatRatePct = $totalBuyers > 0 ? round(($repeatBuyers / $totalBuyers) * 100, 1) : 0.0;
        $repeatOrderSharePct = $totalValidOrders > 0 ? round(($repeatBuyerOrders / $totalValidOrders) * 100, 1) : 0.0;
        $repeatRevSharePct = $totalRevenue > 0 ? round(($repeatRevenue / $totalRevenue) * 100, 1) : 0.0;
        $vipRevSharePct = $totalRevenue > 0 ? round(($vipRevenue / $totalRevenue) * 100, 1) : 0.0;

        $repeatAov = $repeatBuyerOrders > 0 ? round($repeatRevenue / $repeatBuyerOrders, 2) : 0.0;
        $firstTimeAov = $oneTimeBuyerOrders > 0 ? round($oneTimeRevenue / $oneTimeBuyerOrders, 2) : 0.0;
        $storeAvgLtv = $totalBuyers > 0 ? round($totalRevenue / $totalBuyers, 2) : 0.0;
        $repeatAvgLtv = $repeatBuyers > 0 ? round($repeatLifetimeLtvSum / $repeatBuyers, 2) : 0.0;
        $avgRepurchaseDays = !empty($repurchaseIntervals)
            ? round(array_sum($repurchaseIntervals) / count($repurchaseIntervals), 1)
            : 0.0;

        $totalRepeatPayEvents = array_sum($repeatPayCounts);
        $formattedRepeatPayments = [];
        foreach ($repeatPayCounts as $pName => $cnt) {
            $formattedRepeatPayments[] = [
                'name' => $pName,
                'count' => $cnt,
                'percentage' => $totalRepeatPayEvents > 0 ? round(($cnt / $totalRepeatPayEvents) * 100, 1) : 0,
            ];
        }

        $formattedFreq = [];
        foreach ($freqBuckets as $bLabel => $bData) {
            $formattedFreq[] = [
                'label' => $bLabel,
                'buyers' => $bData['count'],
                'buyer_pct' => $totalBuyers > 0 ? round(($bData['count'] / $totalBuyers) * 100, 1) : 0,
                'revenue' => round($bData['revenue'], 2),
                'revenue_formatted' => $this->money($bData['revenue']),
                'revenue_pct' => $totalRevenue > 0 ? round(($bData['revenue'] / $totalRevenue) * 100, 1) : 0,
            ];
        }

        return [
            'scope' => $isPeriod ? 'period' : 'lifetime',
            'min_orders' => $minOrders,
            'date_range' => [
                'start' => $startDate->format('Y-m-d'),
                'end' => $endDate->format('Y-m-d'),
            ],
            'kpis' => [
                'total_buyers' => $totalBuyers,
                'total_buyers_formatted' => number_format($totalBuyers),
                'repeat_buyers' => $repeatBuyers,
                'repeat_buyers_formatted' => number_format($repeatBuyers),
                'one_time_buyers' => max(0, $totalBuyers - $repeatBuyers),
                'one_time_buyers_formatted' => number_format(max(0, $totalBuyers - $repeatBuyers)),
                'repeat_rate_pct' => $repeatRatePct,
                'total_valid_orders' => $totalValidOrders,
                'total_valid_orders_formatted' => number_format($totalValidOrders),
                'repeat_buyer_orders' => $repeatBuyerOrders,
                'repeat_buyer_orders_formatted' => number_format($repeatBuyerOrders),
                'one_time_buyer_orders' => $oneTimeBuyerOrders,
                'one_time_buyer_orders_formatted' => number_format($oneTimeBuyerOrders),
                'repeat_order_share_pct' => $repeatOrderSharePct,
                'total_revenue' => round($totalRevenue, 2),
                'total_revenue_formatted' => $this->money($totalRevenue),
                'repeat_revenue' => round($repeatRevenue, 2),
                'repeat_revenue_formatted' => $this->money($repeatRevenue),
                'one_time_revenue' => round($oneTimeRevenue, 2),
                'one_time_revenue_formatted' => $this->money($oneTimeRevenue),
                'repeat_revenue_share_pct' => $repeatRevSharePct,
                'repeat_aov' => $repeatAov,
                'repeat_aov_formatted' => $this->money($repeatAov),
                'first_time_aov' => $firstTimeAov,
                'first_time_aov_formatted' => $this->money($firstTimeAov),
                'store_avg_ltv' => $storeAvgLtv,
                'store_avg_ltv_formatted' => $this->money($storeAvgLtv),
                'repeat_avg_ltv' => $repeatAvgLtv,
                'repeat_avg_ltv_formatted' => $this->money($repeatAvgLtv),
                'avg_repurchase_days' => $avgRepurchaseDays,
                'vip_buyers' => $vipBuyers,
                'vip_buyers_formatted' => number_format($vipBuyers),
                'vip_revenue' => round($vipRevenue, 2),
                'vip_revenue_formatted' => $this->money($vipRevenue),
                'vip_revenue_share_pct' => $vipRevSharePct,
                'max_orders_single_buyer' => $maxOrdersBySingle,
            ],
            'trend' => [
                'granularity' => $isPeriod ? ($daysDiff <= 1 ? 'hourly' : ($daysDiff > 120 ? 'monthly' : 'daily')) : 'monthly',
                'labels' => array_keys($trendMap),
                'new_orders' => array_column($trendMap, 'new_orders'),
                'returning_orders' => array_column($trendMap, 'returning_orders'),
                'new_revenue' => array_map(fn ($v) => round($v, 2), array_column($trendMap, 'new_revenue')),
                'returning_revenue' => array_map(fn ($v) => round($v, 2), array_column($trendMap, 'returning_revenue')),
            ],
            'frequency_buckets' => $formattedFreq,
            'repeat_payment_methods' => $formattedRepeatPayments,
            'total_matching_repeat_customers' => $totalMatchingRepeat,
            'top_customers' => $formattedTopCustomers,
        ];
    }

    public function ajaxCustomerRetention(Request $request)
    {
        $this->authorizeAnalytics();
        [$startDate, $endDate] = $this->parseDateRange($request);
        $scope = $request->get('scope', 'lifetime') === 'period' ? 'period' : 'lifetime';
        $minOrders = max(2, min(20, intval($request->get('min_orders', 2))));

        return response()->json([
            'status' => 'success',
            'data' => $this->buildCustomerRetentionDataset($scope, $startDate, $endDate, $minOrders, 150),
        ]);
    }

    /**
     * Universal Customer Search (Any UAE Customer — Repeat, 1-Time, Cancelled, or Guest)
     */
    public function ajaxCustomerSearch(Request $request)
    {
        $this->authorizeAnalytics();

        $q = trim((string) $request->get('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json(['status' => 'success', 'query' => $q, 'results' => []]);
        }

        $cleanCode = ltrim($q, '#');
        $digits = preg_replace('/[^\d]/', '', $q);
        $phoneTail = (strlen($digits) >= 7) ? substr($digits, -9) : $digits;

        $matchedUserIds = [];
        $guestOrderIds = [];

        $custIds = DB::table('ec_customers')
            ->where(function ($sub) use ($q, $digits, $phoneTail) {
                $sub->where('name', 'LIKE', '%' . $q . '%')
                    ->orWhere('email', 'LIKE', '%' . $q . '%')
                    ->orWhere('phone', 'LIKE', '%' . $q . '%');
                if ($phoneTail !== '' && strlen($phoneTail) >= 4) {
                    $sub->orWhere('phone', 'LIKE', '%' . $phoneTail . '%');
                }
                if ($digits !== '' && ctype_digit($q)) {
                    $sub->orWhere('id', intval($q));
                }
            })
            ->limit(30)
            ->pluck('id')
            ->toArray();

        foreach ($custIds as $cid) {
            $matchedUserIds[intval($cid)] = true;
        }

        $orderMatches = DB::table('ec_orders')
            ->whereRaw('COALESCE(is_finished, 1) = 1')
            ->whereNotIn('status', ['trash', 'draft'])
            ->where(function ($sub) use ($q, $cleanCode) {
                $sub->where('code', 'LIKE', '%' . $q . '%')
                    ->orWhere('code', 'LIKE', '%' . $cleanCode . '%');
                if (ctype_digit($cleanCode)) {
                    $sub->orWhere('id', intval($cleanCode));
                }
            })
            ->select('id', 'user_id')
            ->limit(20)
            ->get();

        foreach ($orderMatches as $om) {
            if (intval($om->user_id) > 0) {
                $matchedUserIds[intval($om->user_id)] = true;
            } else {
                $guestOrderIds[intval($om->id)] = true;
            }
        }

        if (count($matchedUserIds) < 25) {
            $addrOrderIds = DB::table('ec_order_addresses')
                ->where(function ($sub) use ($q, $phoneTail) {
                    $sub->where('name', 'LIKE', '%' . $q . '%')
                        ->orWhere('phone', 'LIKE', '%' . $q . '%')
                        ->orWhere('email', 'LIKE', '%' . $q . '%');
                    if ($phoneTail !== '' && strlen($phoneTail) >= 5) {
                        $sub->orWhere('phone', 'LIKE', '%' . $phoneTail . '%');
                    }
                })
                ->orderByDesc('id')
                ->limit(30)
                ->pluck('order_id')
                ->toArray();

            if (!empty($addrOrderIds)) {
                foreach (DB::table('ec_orders')->whereIn('id', array_unique($addrOrderIds))->whereRaw('COALESCE(is_finished, 1) = 1')->whereNotIn('status', ['trash', 'draft'])->select('id', 'user_id')->get() as $lo) {
                    if (intval($lo->user_id) > 0) {
                        $matchedUserIds[intval($lo->user_id)] = true;
                    } else {
                        $guestOrderIds[intval($lo->id)] = true;
                    }
                }
            }
        }

        $userIds = array_slice(array_keys($matchedUserIds), 0, 25);
        $gOrderIds = array_slice(array_keys($guestOrderIds), 0, 10);

        if (empty($userIds) && empty($gOrderIds)) {
            return response()->json(['status' => 'success', 'query' => $q, 'results' => []]);
        }

        $profiles = [];
        if (!empty($userIds)) {
            foreach (DB::table('ec_customers')->whereIn('id', $userIds)->select('id', 'name', 'email', 'phone', 'created_at')->get() as $pr) {
                $profiles[intval($pr->id)] = $pr;
            }
        }

        $ordersQuery = DB::table('ec_orders as o')
            ->leftJoin('payments as p', 'p.id', '=', 'o.payment_id')
            ->whereRaw('COALESCE(o.is_finished, 1) = 1')
            ->whereNotIn('o.status', ['trash', 'draft'])
            ->select('o.id', 'o.code', 'o.user_id', 'o.amount', 'o.status as order_status', 'o.created_at', 'p.payment_channel', 'p.status as payment_status')
            ->where(function ($w) use ($userIds, $gOrderIds) {
                if (!empty($userIds)) $w->whereIn('o.user_id', $userIds);
                if (!empty($gOrderIds)) $w->orWhereIn('o.id', $gOrderIds);
            })
            ->orderByDesc('o.id')
            ->get();

        $statsByKey = [];
        foreach ($userIds as $uid) {
            $pr = $profiles[$uid] ?? null;
            $statsByKey[(string) $uid] = [
                'customer_key' => (string) $uid,
                'customer_id' => $uid,
                'name' => ($pr?->name ?: null) ?? ('Customer #' . $uid),
                'phone' => ($pr?->phone ?: null) ?? '-',
                'email' => ($pr?->email ?: null) ?? '-',
                'registered_at' => ($pr && $pr->created_at) ? Carbon::parse($pr->created_at)->timezone(self::TZ)->format('Y-m-d') : '-',
                'valid_orders' => 0,
                'total_records' => 0,
                'cancelled_orders' => 0,
                'returned_orders' => 0,
                'failed_orders' => 0,
                'ltv_spend' => 0.0,
                'last_order_id' => null,
                'last_order_date' => '-',
                'last_order_code' => null,
            ];
        }

        $latestOrderIds = [];
        foreach ($ordersQuery as $ord) {
            $uid = intval($ord->user_id);
            $k = $uid > 0 ? (string) $uid : ('order:' . $ord->id);

            if (!isset($statsByKey[$k])) {
                $statsByKey[$k] = [
                    'customer_key' => $k,
                    'customer_id' => $uid > 0 ? $uid : null,
                    'name' => 'Guest Customer',
                    'phone' => '-',
                    'email' => '-',
                    'registered_at' => '-',
                    'valid_orders' => 0,
                    'total_records' => 0,
                    'cancelled_orders' => 0,
                    'returned_orders' => 0,
                    'failed_orders' => 0,
                    'ltv_spend' => 0.0,
                    'last_order_id' => null,
                    'last_order_date' => '-',
                    'last_order_code' => null,
                ];
            }

            $statsByKey[$k]['total_records']++;
            if ($statsByKey[$k]['last_order_id'] === null) {
                $statsByKey[$k]['last_order_id'] = intval($ord->id);
                $statsByKey[$k]['last_order_code'] = $ord->code ?: ('#' . $ord->id);
                $statsByKey[$k]['last_order_date'] = $ord->created_at ? Carbon::parse($ord->created_at)->timezone(self::TZ)->format('Y-m-d') : '-';
                $latestOrderIds[] = intval($ord->id);
            }

            $os = strtolower(trim((string) $ord->order_status));
            if ($os === 'cancelled' || $os === 'canceled') {
                $statsByKey[$k]['cancelled_orders']++;
            } elseif ($os === 'returned') {
                $statsByKey[$k]['returned_orders']++;
            } elseif ($this->isValidOrder($os, $ord->payment_status)) {
                $statsByKey[$k]['valid_orders']++;
                $statsByKey[$k]['ltv_spend'] += floatval($ord->amount);
            } else {
                $statsByKey[$k]['failed_orders']++;
            }
        }

        $addrMap = [];
        if (!empty($latestOrderIds)) {
            foreach (DB::table('ec_order_addresses')->whereIn('order_id', array_unique($latestOrderIds))->select('order_id', 'name', 'phone', 'email', 'city', 'state', 'type')->get() as $ar) {
                $oid = intval($ar->order_id);
                if (!isset($addrMap[$oid]) || $ar->type === 'shipping_address') {
                    $addrMap[$oid] = $ar;
                }
            }
        }

        $results = [];
        foreach ($statsByKey as $item) {
            $addr = $item['last_order_id'] ? ($addrMap[$item['last_order_id']] ?? null) : null;
            if (($item['name'] === 'Guest Customer' || $item['name'] === '') && $addr && !empty($addr->name)) {
                $item['name'] = $addr->name;
            }
            if ($item['phone'] === '-' && $addr && !empty($addr->phone)) {
                $item['phone'] = $addr->phone;
            }
            if ($item['email'] === '-' && $addr && !empty($addr->email)) {
                $item['email'] = $addr->email;
            }
            $item['city'] = $addr ? $this->normalizeUaeEmirate($addr->city, $addr->state) : 'UAE';

            $ltv = round($item['ltv_spend'], 2);
            $aov = $item['valid_orders'] > 0 ? round($ltv / $item['valid_orders'], 2) : 0.0;
            $item['ltv_spend'] = $ltv;
            $item['ltv_spend_formatted'] = $this->money($ltv);
            $item['aov'] = $aov;
            $item['aov_formatted'] = $this->money($aov);
            $results[] = $item;
        }

        usort($results, fn ($a, $b) => ($b['valid_orders'] <=> $a['valid_orders']) ?: ($b['total_records'] <=> $a['total_records']));

        return response()->json([
            'status' => 'success',
            'query' => $q,
            'count' => count($results),
            'results' => $results,
        ]);
    }

    /**
     * Fetch complete Past Orders & Line Items History for ANY UAE Customer.
     */
    public function ajaxCustomerOrders(Request $request, string $customerKey)
    {
        $this->authorizeAnalytics();

        $isGuestOrder = str_starts_with($customerKey, 'order:');
        $customerProfile = null;

        $baseQuery = DB::table('ec_orders as o')
            ->leftJoin('payments as p', 'p.id', '=', 'o.payment_id')
            ->whereRaw('COALESCE(o.is_finished, 1) = 1')
            ->whereNotIn('o.status', ['trash', 'draft'])
            ->select(
                'o.id',
                'o.code',
                'o.user_id',
                'o.amount',
                'o.discount_amount',
                'o.coupon_code',
                'o.status as order_status',
                'o.created_at',
                'p.payment_channel',
                'p.status as payment_status',
                'p.description as payment_description',
                'p.charge_id'
            )
            ->orderByDesc('o.id');

        if ($isGuestOrder) {
            $ordersRaw = $baseQuery->where('o.id', intval(substr($customerKey, 6)))->get();
        } else {
            $customerId = intval($customerKey);
            $customerProfile = DB::table('ec_customers')->where('id', $customerId)->select('id', 'name', 'email', 'phone', 'created_at')->first();
            $ordersRaw = $baseQuery->where('o.user_id', $customerId)->get();
        }

        if (!$customerProfile && $ordersRaw->isEmpty()) {
            return response()->json(['status' => 'error', 'message' => 'Customer not found.'], 404);
        }

        $orderIds = $ordersRaw->pluck('id')->map(fn ($id) => intval($id))->toArray();

        $itemsByOrder = [];
        $addressesByOrder = [];
        if (!empty($orderIds)) {
            foreach (DB::table('ec_order_product')->whereIn('order_id', $orderIds)->select('order_id', 'product_id', 'product_name', 'qty', 'price', 'tax_amount', 'discount_amount', 'gross_amount', 'is_gift')->get() as $pr) {
                $qty = max(1, intval($pr->qty));
                $isGift = intval($pr->is_gift ?? 0) === 1;
                $lineGross = $this->resolveLineRevenue($pr, $qty);
                $unitPaid = !$isGift ? round($lineGross / $qty, 2) : 0.0;
                $itemsByOrder[intval($pr->order_id)][] = [
                    'product_id' => $pr->product_id,
                    'name' => $this->cleanText($pr->product_name),
                    'qty' => $qty,
                    'price_formatted' => $isGift ? 'Free' : $this->money($unitPaid),
                    'is_gift' => $isGift,
                ];
            }
            foreach (DB::table('ec_order_addresses')->whereIn('order_id', $orderIds)->select('order_id', 'name', 'phone', 'email', 'city', 'state', 'address', 'type')->get() as $ar) {
                $oid = intval($ar->order_id);
                if (!isset($addressesByOrder[$oid]) || $ar->type === 'shipping_address') {
                    $addressesByOrder[$oid] = $ar;
                }
            }
        }

        $validOrders = 0;
        $cancelledOrders = 0;
        $returnedOrders = 0;
        $failedAttempts = 0;
        $ltvSpend = 0.0;
        $payChannelCounts = [];
        $validTimestamps = [];

        $latestAddr = !empty($orderIds) ? ($addressesByOrder[$orderIds[0]] ?? reset($addressesByOrder)) : null;

        $formattedOrders = [];
        foreach ($ordersRaw as $ord) {
            $oid = intval($ord->id);
            $os = strtolower(trim((string) $ord->order_status));
            $ps = strtolower(trim((string) $ord->payment_status));
            $isValid = $this->isValidOrder($os, $ps);
            $amt = floatval($ord->amount);

            if ($isValid) {
                $validOrders++;
                $ltvSpend += $amt;
                $pSlug = strtolower(trim((string) ($ord->payment_channel ?: 'cod')));
                $payChannelCounts[$pSlug] = ($payChannelCounts[$pSlug] ?? 0) + 1;
                if ($ord->created_at) $validTimestamps[] = strtotime($ord->created_at);
                $categoryBadge = 'valid';
            } elseif ($os === 'cancelled' || $os === 'canceled') {
                $cancelledOrders++;
                $categoryBadge = 'cancelled';
            } elseif ($os === 'returned') {
                $returnedOrders++;
                $categoryBadge = 'returned';
            } else {
                $failedAttempts++;
                $categoryBadge = 'failed';
            }

            $addr = $addressesByOrder[$oid] ?? null;
            $items = $itemsByOrder[$oid] ?? [];
            $cleanCoupon = $this->normalizeCouponCode($ord->coupon_code ?? '');

            $formattedOrders[] = [
                'id' => $oid,
                'code' => $ord->code ?: ('#' . $oid),
                'admin_url' => $request->getBaseUrl() . '/admin/ecommerce/orders/edit/' . $oid,
                'date_formatted' => $ord->created_at ? Carbon::parse($ord->created_at)->timezone(self::TZ)->format('Y-m-d H:i') : '-',
                'date_human' => $ord->created_at ? Carbon::parse($ord->created_at)->timezone(self::TZ)->diffForHumans() : '-',
                'amount' => round($amt, 2),
                'amount_formatted' => $this->money($amt),
                'coupon_code' => $cleanCoupon !== '' ? $cleanCoupon : null,
                'order_status' => $os ?: ($isValid ? 'completed' : 'pending'),
                'payment_channel' => $this->formatPaymentChannelLabel($ord->payment_channel),
                'payment_status' => $ps ?: 'N/A',
                'failure_reason' => $this->resolvePaymentFailureReason($ord->payment_channel, $ps, $ord->payment_description ?? null, $isValid),
                'is_valid_revenue' => $isValid,
                'category' => $categoryBadge,
                'city' => $addr ? $this->normalizeUaeEmirate($addr->city, $addr->state) : '-',
                'shipping_address' => ($addr && !empty($addr->address)) ? $addr->address : '-',
                'items_count' => array_sum(array_column($items, 'qty')) ?: count($items),
                'items' => $items,
            ];
        }

        sort($validTimestamps);
        $firstValidDate = !empty($validTimestamps) ? Carbon::createFromTimestamp($validTimestamps[0], self::TZ)->format('Y-m-d') : '-';
        $lastValidDate = !empty($validTimestamps) ? Carbon::createFromTimestamp(end($validTimestamps), self::TZ)->format('Y-m-d') : '-';

        $avgCycleDays = null;
        if (count($validTimestamps) > 1) {
            $avgCycleDays = round(max(0, (end($validTimestamps) - $validTimestamps[0]) / 86400.0) / (count($validTimestamps) - 1), 1);
        }

        arsort($payChannelCounts);
        $topPay = !empty($payChannelCounts) ? $this->formatPaymentChannelLabel(array_key_first($payChannelCounts)) : '-';
        $aov = $validOrders > 0 ? round($ltvSpend / $validOrders, 2) : 0.0;

        return response()->json([
            'status' => 'success',
            'customer' => [
                'customer_key' => $customerKey,
                'id' => $customerProfile?->id ?? null,
                'name' => ($customerProfile?->name ?: null) ?? ($latestAddr?->name ?: 'Guest Customer'),
                'phone' => ($customerProfile?->phone ?: null) ?? ($latestAddr?->phone ?: '-'),
                'email' => ($customerProfile?->email ?: null) ?? ($latestAddr?->email ?: '-'),
                'city' => $latestAddr ? $this->normalizeUaeEmirate($latestAddr->city, $latestAddr->state) : 'UAE',
                'registered_at' => ($customerProfile && $customerProfile->created_at)
                    ? Carbon::parse($customerProfile->created_at)->timezone(self::TZ)->format('Y-m-d')
                    : '-',
            ],
            'summary' => [
                'ltv_spend_formatted' => $this->money($ltvSpend),
                'aov_formatted' => $this->money($aov),
                'valid_orders' => $validOrders,
                'cancelled_orders' => $cancelledOrders,
                'returned_orders' => $returnedOrders,
                'failed_attempts' => $failedAttempts,
                'total_records' => count($formattedOrders),
                'preferred_payment' => $topPay,
                'first_order_date' => $firstValidDate,
                'last_order_date' => $lastValidDate,
                'avg_cycle_days' => $avgCycleDays,
            ],
            'orders' => $formattedOrders,
        ]);
    }

    // =========================================================================
    //  UNIT 6: FAILED PAYMENTS RECOVERY LEADS & RECENT ORDERS AUDIT
    // =========================================================================
    public function ajaxOrdersAudit(Request $request)
    {
        $this->authorizeAnalytics();
        [$startDate, $endDate] = $this->parseDateRange($request);

        $allOrders = DB::table('ec_orders as o')
            ->leftJoin('payments as p', 'p.id', '=', 'o.payment_id')
            ->whereRaw('COALESCE(o.is_finished, 1) = 1')
            ->whereBetween('o.created_at', [$startDate, $endDate])
            ->whereNotIn('o.status', ['trash', 'draft'])
            ->select(
                'o.id',
                'o.code',
                'o.user_id',
                'o.amount',
                'o.coupon_code',
                'o.status as order_status',
                'o.created_at',
                'p.payment_channel',
                'p.status as payment_status',
                'p.description as payment_description'
            )
            ->orderByDesc('o.id')
            ->get();

        $failedCount = 0;
        $failedValue = 0.0;
        $highValueFailedCount = 0;
        $highValueFailedValue = 0.0;
        $cancelledCount = 0;
        $cancelledValue = 0.0;
        $returnedCount = 0;
        $returnedValue = 0.0;

        foreach ($allOrders as $r) {
            $os = strtolower(trim((string) $r->order_status));
            $ps = strtolower(trim((string) $r->payment_status));
            $amt = floatval($r->amount);

            if ($this->isValidOrder($os, $ps)) {
                continue;
            }
            if ($os === 'returned') {
                $returnedCount++;
                $returnedValue += $amt;
            } elseif ($ps === 'failed') {
                $failedCount++;
                $failedValue += $amt;
                if ($amt >= 500) {
                    $highValueFailedCount++;
                    $highValueFailedValue += $amt;
                }
            } elseif ($os === 'cancelled' || $os === 'canceled') {
                $cancelledCount++;
                $cancelledValue += $amt;
            } else {
                $failedCount++;
                $failedValue += $amt;
                if ($amt >= 500) {
                    $highValueFailedCount++;
                    $highValueFailedValue += $amt;
                }
            }
        }

        // Slice top 200 recent orders for interactive filtering & inspection
        $recentSlice = $allOrders->take(200);
        $sliceIds = $recentSlice->pluck('id')->map(fn ($id) => intval($id))->toArray();
        $sliceUserIds = $recentSlice->pluck('user_id')->filter(fn ($id) => intval($id) > 0)->unique()->values()->toArray();

        $custMap = [];
        if (!empty($sliceUserIds)) {
            foreach (DB::table('ec_customers')->whereIn('id', $sliceUserIds)->select('id', 'name', 'phone', 'email')->get() as $c) {
                $custMap[intval($c->id)] = $c;
            }
        }

        $addrMap = [];
        $itemsSummaryMap = [];
        if (!empty($sliceIds)) {
            foreach (DB::table('ec_order_addresses')->whereIn('order_id', $sliceIds)->select('order_id', 'name', 'phone', 'email', 'city', 'state', 'type')->get() as $ar) {
                $oid = intval($ar->order_id);
                if (!isset($addrMap[$oid]) || $ar->type === 'shipping_address') {
                    $addrMap[$oid] = $ar;
                }
            }
            foreach (DB::table('ec_order_product')->whereIn('order_id', $sliceIds)->orderByRaw('COALESCE(is_gift, 0) ASC')->select('order_id', 'product_name', 'qty', 'is_gift')->get() as $pr) {
                $oid = intval($pr->order_id);
                if (intval($pr->is_gift ?? 0) === 1) {
                    continue;
                }
                $itemsSummaryMap[$oid][] = intval($pr->qty) . 'x ' . $this->cleanText($pr->product_name);
            }
        }

        $formattedRecent = [];
        foreach ($recentSlice as $ord) {
            $oid = intval($ord->id);
            $uid = intval($ord->user_id);
            $os = strtolower(trim((string) $ord->order_status));
            $ps = strtolower(trim((string) $ord->payment_status));
            $isValid = $this->isValidOrder($os, $ps);

            if ($isValid) {
                $cat = 'valid';
            } elseif ($os === 'returned') {
                $cat = 'returned';
            } elseif ($ps === 'failed') {
                $cat = 'failed';
            } elseif ($os === 'cancelled' || $os === 'canceled') {
                $cat = 'cancelled';
            } else {
                $cat = 'failed';
            }

            $cProf = $uid > 0 ? ($custMap[$uid] ?? null) : null;
            $addr = $addrMap[$oid] ?? null;
            $itemsList = $itemsSummaryMap[$oid] ?? [];

            $formattedRecent[] = [
                'id' => $oid,
                'code' => $ord->code ?: ('#' . $oid),
                'admin_url' => $request->getBaseUrl() . '/admin/ecommerce/orders/edit/' . $oid,
                'customer_key' => $uid > 0 ? (string) $uid : ('order:' . $oid),
                'customer_name' => ($cProf?->name ?: null) ?? ($addr?->name ?: 'Guest'),
                'customer_phone' => ($cProf?->phone ?: null) ?? ($addr?->phone ?: '-'),
                'customer_email' => ($cProf?->email ?: null) ?? ($addr?->email ?: '-'),
                'emirate' => $addr ? $this->normalizeUaeEmirate($addr->city, $addr->state) : 'UAE',
                'date_formatted' => $ord->created_at ? Carbon::parse($ord->created_at)->timezone(self::TZ)->format('Y-m-d H:i') : '-',
                'amount' => round(floatval($ord->amount), 2),
                'amount_formatted' => $this->money(floatval($ord->amount)),
                'payment_channel' => $this->formatPaymentChannelLabel($ord->payment_channel),
                'payment_status' => $ps ?: 'N/A',
                'failure_reason' => $this->resolvePaymentFailureReason($ord->payment_channel, $ps, $ord->payment_description ?? null, $isValid),
                'order_status' => $os ?: ($isValid ? 'completed' : 'pending'),
                'category' => $cat,
                'is_valid' => $isValid,
                'items_summary' => !empty($itemsList) ? implode(', ', array_slice($itemsList, 0, 3)) . (count($itemsList) > 3 ? ' +' . (count($itemsList) - 3) . ' more' : '') : '-',
            ];
        }

        return response()->json([
            'status' => 'success',
            'data' => [
                'kpis' => [
                    'failed_count' => $failedCount,
                    'failed_count_formatted' => number_format($failedCount),
                    'failed_value_formatted' => $this->money($failedValue),
                    'high_value_failed_count' => $highValueFailedCount,
                    'high_value_failed_count_formatted' => number_format($highValueFailedCount),
                    'high_value_failed_value_formatted' => $this->money($highValueFailedValue),
                    'cancelled_count' => $cancelledCount,
                    'cancelled_count_formatted' => number_format($cancelledCount),
                    'cancelled_value_formatted' => $this->money($cancelledValue),
                    'returned_count' => $returnedCount,
                    'returned_count_formatted' => number_format($returnedCount),
                    'returned_value_formatted' => $this->money($returnedValue),
                ],
                'orders' => $formattedRecent,
            ],
        ]);
    }

    // =========================================================================
    //  STREAMING CSV EXPORTS (UTF-8 BOM FOR EXCEL)
    // =========================================================================
    public function export(Request $request)
    {
        $this->authorizeAnalytics();
        [$startDate, $endDate] = $this->parseDateRange($request);
        $exportType = $request->get('type', 'orders');
        $retentionScope = $request->get('scope', 'lifetime') === 'period' ? 'period' : 'lifetime';

        $filename = ($exportType === 'customer_retention' && $retentionScope === 'lifetime')
            ? sprintf('uae_analytics_customer_retention_lifetime_%s.csv', Carbon::now(self::TZ)->format('Ymd'))
            : sprintf('uae_analytics_%s_%s_to_%s.csv', $exportType, $startDate->format('Ymd'), $endDate->format('Ymd'));

        return response()->streamDownload(function () use ($exportType, $retentionScope, $startDate, $endDate, $request) {
            $handle = fopen('php://output', 'w');
            fputs($handle, "\xEF\xBB\xBF");

            switch ($exportType) {
                case 'orders':
                    $this->exportOrders($handle, $startDate, $endDate, false);
                    break;
                case 'failed_payments':
                    $this->exportOrders($handle, $startDate, $endDate, true);
                    break;
                case 'products':
                    $res = $this->ajaxProducts($request)->getData(true);
                    fputcsv($handle, ['Product ID', 'Product Name', 'SKU', 'Valid Orders', 'Units Sold', 'Gift Units', 'Net Revenue (AED)', 'Cancel/Return Units', 'Friction Rate (%)', 'Rating', 'Reviews']);
                    foreach ($res['data']['products'] ?? [] as $p) {
                        fputcsv($handle, [$p['product_id'] ?: '-', $p['name'], $p['sku'], $p['valid_orders'], $p['units_sold'], $p['gift_units'], number_format($p['net_revenue'], 2, '.', ''), $p['cancel_return_units'], $p['friction_pct'] . '%', $p['rating'] ?? '-', $p['reviews_count']]);
                    }
                    break;
                case 'coupons':
                    $res = $this->ajaxCoupons($request)->getData(true);
                    fputcsv($handle, ['Coupon Code', 'Rule', 'Valid Orders', 'Cancelled/Failed Orders', 'Total Discount Given (AED)', 'Net Revenue (AED)', 'Avg Order Value (AED)', 'Effective Discount (%)']);
                    foreach ($res['data']['coupons'] ?? [] as $c) {
                        fputcsv($handle, [$c['code'], $c['rule_label'], $c['valid_orders'], $c['non_valid_orders'], number_format($c['discount_given'], 2, '.', ''), number_format($c['net_revenue'], 2, '.', ''), number_format($c['aov'], 2, '.', ''), $c['effective_discount_pct'] . '%']);
                    }
                    break;
                case 'campaigns':
                    $campScope = $request->get('scope', 'lifetime') === 'period' ? 'period' : 'lifetime';
                    $incSamples = intval($request->get('include_samples', 0)) === 1;
                    $bundle = $this->buildCampaignsTimelineDataset($startDate, $endDate, $this->loadKnownCouponRules());
                    fputcsv($handle, ['Campaign Name', 'Raw Tag', 'Promotion Type', 'First Order Date', 'Last Order Date', 'Active Days', 'Valid Orders', 'Orders / Day', 'Canc / Failed Orders', 'Paid Units', 'Free Gift Units', 'Discount / Gift Value (AED)', 'Gross Revenue Ex-Tax & Fees (AED)', 'Net Valid Revenue (AED)', 'Basket AOV (AED)']);
                    foreach ($bundle[$campScope] ?? [] as $cm) {
                        if (!$incSamples && !empty($cm['is_sample'])) {
                            continue;
                        }
                        fputcsv($handle, [
                            $cm['display_name'],
                            $cm['campaign'],
                            $cm['promo_type_label'],
                            $cm['start_date'],
                            $cm['end_date'],
                            $cm['active_days'],
                            $cm['valid_orders'],
                            $cm['orders_per_day'],
                            $cm['non_valid_orders'],
                            $cm['paid_units'],
                            $cm['gift_units'],
                            number_format($cm['discount_value'], 2, '.', ''),
                            number_format($cm['gross_revenue'], 2, '.', ''),
                            number_format($cm['net_revenue'], 2, '.', ''),
                            number_format($cm['aov'], 2, '.', ''),
                        ]);
                    }
                    break;
                case 'customer_retention':
                    $minOrders = max(2, intval($request->get('min_orders', 2)));
                    $dataset = $this->buildCustomerRetentionDataset($retentionScope, $startDate, $endDate, $minOrders, 0);
                    fputcsv($handle, ['Rank', 'Customer ID', 'Customer Name', 'Phone', 'Email', 'Emirate / City', 'Tier', 'Valid Lifetime Orders', 'Total Spend LTV (AED)', 'Avg Order Value AOV (AED)', 'Orders in Range', 'Spend in Range (AED)', 'Preferred Payment', 'First Order Date', 'Last Order Date', 'Avg Cycle (Days)', 'Cancelled Orders', 'Returned Orders']);
                    foreach ($dataset['top_customers'] as $r) {
                        fputcsv($handle, [$r['rank'], $r['customer_id'] ?: 'Guest', $r['name'], $r['phone'] !== '-' ? ("\t" . $r['phone']) : '-', $r['email'], $r['city'], $r['tier'], $r['lifetime_orders'], number_format($r['ltv_spend'], 2, '.', ''), number_format($r['aov'], 2, '.', ''), $r['period_orders'], number_format($r['period_spend'], 2, '.', ''), $r['preferred_payment'], $r['first_order_date'], $r['last_order_date'], $r['avg_cycle_days'] ?? '-', $r['cancelled_orders'], $r['returned_orders']]);
                    }
                    break;
                default:
                    fputcsv($handle, ['Error', 'Unknown export dataset']);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ]);
    }

    private function exportOrders($handle, Carbon $startDate, Carbon $endDate, bool $onlyFailedLeads): void
    {
        fputcsv($handle, [
            'Order Code',
            'Order ID',
            'Date (UAE GST)',
            'Amount (AED)',
            'Discount (AED)',
            'Coupon Code',
            'Order Status',
            'Payment Gateway',
            'Payment Status',
            'Payment Failure Reason',
            'Valid Revenue Order',
            'Customer Name',
            'Customer Phone',
            'Customer Email',
            'Emirate / City',
        ]);

        $orders = DB::table('ec_orders as o')
            ->leftJoin('payments as p', 'p.id', '=', 'o.payment_id')
            ->leftJoin('ec_customers as c', 'c.id', '=', 'o.user_id')
            ->whereRaw('COALESCE(o.is_finished, 1) = 1')
            ->whereBetween('o.created_at', [$startDate, $endDate])
            ->whereNotIn('o.status', ['trash', 'draft'])
            ->select(
                'o.id',
                'o.code',
                'o.amount',
                'o.discount_amount',
                'o.coupon_code',
                'o.status as order_status',
                'o.created_at',
                'p.payment_channel',
                'p.status as payment_status',
                'p.description as payment_description',
                'c.name as cust_name',
                'c.phone as cust_phone',
                'c.email as cust_email'
            )
            ->orderByDesc('o.id')
            ->get();

        $orderIds = $orders->pluck('id')->map(fn ($id) => intval($id))->toArray();
        $addrMap = [];
        $itemDiscountByOrder = [];
        if (!empty($orderIds)) {
            foreach (array_chunk($orderIds, 2000) as $chunk) {
                foreach (DB::table('ec_order_addresses')->whereIn('order_id', $chunk)->select('order_id', 'name', 'phone', 'email', 'city', 'state', 'type')->get() as $ar) {
                    $oid = intval($ar->order_id);
                    if (!isset($addrMap[$oid]) || $ar->type === 'shipping_address') {
                        $addrMap[$oid] = $ar;
                    }
                }
                $opDiscs = DB::table('ec_order_product')
                    ->whereIn('order_id', $chunk)
                    ->whereRaw('COALESCE(is_gift, 0) = 0')
                    ->where('discount_amount', '>', 0)
                    ->groupBy('order_id')
                    ->selectRaw('order_id, SUM(COALESCE(discount_amount, 0)) as sum_disc')
                    ->get();
                foreach ($opDiscs as $od) {
                    $itemDiscountByOrder[intval($od->order_id)] = abs(floatval($od->sum_disc));
                }
            }
        }

        foreach ($orders as $ord) {
            $oid = intval($ord->id);
            $os = strtolower(trim((string) $ord->order_status));
            $ps = strtolower(trim((string) $ord->payment_status));
            $isValid = $this->isValidOrder($os, $ps);

            if ($onlyFailedLeads && ($isValid || $os === 'returned' || $os === 'cancelled' || $os === 'canceled')) {
                continue;
            }

            $addr = $addrMap[$oid] ?? null;
            $phone = ($ord->cust_phone ?: null) ?? ($addr?->phone ?: '');
            $ordDisc = abs(floatval($ord->discount_amount ?? 0));
            $effDisc = $ordDisc > 0 ? $ordDisc : ($itemDiscountByOrder[$oid] ?? 0.0);

            fputcsv($handle, [
                $ord->code ?: ('#' . $ord->id),
                $ord->id,
                $ord->created_at ? Carbon::parse($ord->created_at)->timezone(self::TZ)->format('Y-m-d H:i:s') : '-',
                number_format(floatval($ord->amount), 2, '.', ''),
                number_format($effDisc, 2, '.', ''),
                $ord->coupon_code ?: '-',
                $os,
                $this->formatPaymentChannelLabel($ord->payment_channel),
                $ps ?: '-',
                $this->resolvePaymentFailureReason($ord->payment_channel, $ps, $ord->payment_description ?? null, $isValid) ?? '',
                $isValid ? 'Yes' : 'No',
                $ord->cust_name ?: ($addr->name ?? 'Guest'),
                $phone !== '' ? ("\t" . $phone) : '-',
                $ord->cust_email ?: ($addr->email ?? '-'),
                $addr ? $this->normalizeUaeEmirate($addr->city, $addr->state) : 'UAE',
            ]);
        }
    }
}
