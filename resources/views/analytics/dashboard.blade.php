@extends($layout ?? BaseHelper::getAdminMasterLayoutTemplate())

@section('content')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fira+Code:wght@400;500;600;700&family=Fira+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

<style>
    .uae-analytics,
    .ag-modal {
        --ag-bg: #0b1120;
        --ag-surface: #111827;
        --ag-surface-raised: #172033;
        --ag-surface-hover: rgba(255, 255, 255, 0.03);
        --ag-border: rgba(148, 163, 184, 0.14);
        --ag-border-strong: rgba(148, 163, 184, 0.28);
        --ag-text: #f1f5f9;
        --ag-text-secondary: #cbd5e1;
        --ag-text-muted: #94a3b8;
        --ag-accent: #3b82f6;
        --ag-accent-light: #60a5fa;
        --ag-emerald: #10b981;
        --ag-emerald-text: #34d399;
        --ag-amber: #f59e0b;
        --ag-amber-text: #fbbf24;
        --ag-red: #ef4444;
        --ag-red-text: #f87171;
        --ag-purple-text: #c084fc;
        --ag-font-sans: 'Fira Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
        --ag-font-mono: 'Fira Code', ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;

        color: var(--ag-text);
        font-family: var(--ag-font-sans);
    }

    .uae-analytics {
        background-color: var(--ag-bg);
        border: 1px solid var(--ag-border);
        border-radius: 10px;
        min-height: 86vh;
    }

    .ag-modal .modal-content {
        background-color: #111827 !important;
        color: #f1f5f9 !important;
        border: 1px solid rgba(148, 163, 184, 0.28) !important;
        border-radius: 10px !important;
        box-shadow: 0 24px 56px rgba(0, 0, 0, 0.72) !important;
    }
    .ag-modal .modal-header,
    .ag-modal .modal-footer {
        background-color: #0b1120 !important;
        color: #f1f5f9 !important;
    }
    .ag-modal .modal-body {
        background-color: #111827 !important;
        color: #f1f5f9 !important;
    }

    .ag-mono {
        font-family: var(--ag-font-mono) !important;
        font-variant-numeric: tabular-nums;
    }

    /* Cards */
    .ag-card {
        background-color: var(--ag-surface) !important;
        border: 1px solid var(--ag-border) !important;
        border-radius: 8px !important;
        box-shadow: none !important;
    }

    .ag-card-header {
        background: transparent !important;
        border-bottom: 1px solid var(--ag-border) !important;
        padding: 0.72rem 1rem;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
    }

    .ag-card-title {
        color: var(--ag-text) !important;
        font-weight: 600;
        font-size: 0.85rem;
        letter-spacing: -0.01em;
        margin: 0;
    }

    .ag-card-meta {
        color: var(--ag-text-muted);
        font-size: 0.74rem;
    }

    /* Controls & Inputs */
    .ag-input {
        background-color: var(--ag-bg) !important;
        color: var(--ag-text) !important;
        border: 1px solid var(--ag-border-strong) !important;
        border-radius: 6px !important;
        font-size: 0.78rem !important;
        padding: 0.32rem 0.6rem !important;
        line-height: 1.35;
    }
    .ag-input::placeholder {
        color: var(--ag-text-muted) !important;
        opacity: 0.75;
    }
    .ag-input:focus {
        outline: none !important;
        border-color: var(--ag-accent-light) !important;
        box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.22) !important;
    }

    .ag-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.35rem;
        background: var(--ag-surface-raised) !important;
        color: var(--ag-text-secondary) !important;
        border: 1px solid var(--ag-border-strong) !important;
        border-radius: 6px !important;
        padding: 0.3rem 0.62rem !important;
        font-size: 0.75rem !important;
        font-weight: 500 !important;
        line-height: 1.35;
        cursor: pointer;
        white-space: nowrap;
        transition: background-color 0.16s ease, border-color 0.16s ease, color 0.16s ease;
    }
    .ag-btn:hover {
        background: rgba(59, 130, 246, 0.1) !important;
        border-color: rgba(96, 165, 250, 0.45) !important;
        color: var(--ag-text) !important;
    }
    .ag-btn:focus-visible {
        outline: 2px solid var(--ag-accent-light);
        outline-offset: 1px;
    }
    .ag-btn.active {
        background: rgba(59, 130, 246, 0.18) !important;
        color: #93c5fd !important;
        border-color: var(--ag-accent) !important;
    }
    .ag-btn-primary {
        background: var(--ag-accent) !important;
        color: #ffffff !important;
        border-color: var(--ag-accent) !important;
        font-weight: 600 !important;
    }
    .ag-btn-primary:hover {
        background: #2563eb !important;
        border-color: #2563eb !important;
        color: #ffffff !important;
    }

    .ag-segmented {
        display: inline-flex;
        background: var(--ag-bg);
        border: 1px solid var(--ag-border);
        border-radius: 7px;
        padding: 2px;
        gap: 2px;
    }
    .ag-seg-btn {
        background: transparent;
        color: var(--ag-text-muted);
        border: none;
        border-radius: 5px;
        padding: 0.25rem 0.55rem;
        font-size: 0.74rem;
        font-weight: 600;
        cursor: pointer;
        transition: background-color 0.15s ease, color 0.15s ease;
    }
    .ag-seg-btn:hover {
        color: var(--ag-text);
    }
    .ag-seg-btn.active {
        background: var(--ag-surface-raised);
        color: var(--ag-text);
        box-shadow: inset 0 0 0 1px var(--ag-border-strong);
    }

    /* Underline Navigation Tabs (No glowing pills) */
    .ag-tabs {
        display: flex;
        flex-wrap: wrap;
        gap: 0.25rem;
        border-bottom: 1px solid var(--ag-border);
        margin-bottom: 1rem;
        padding: 0;
        list-style: none;
    }
    .ag-tab-link {
        display: inline-flex;
        align-items: center;
        gap: 0.42rem;
        background: transparent !important;
        border: none !important;
        border-bottom: 2px solid transparent !important;
        border-radius: 0 !important;
        color: var(--ag-text-muted) !important;
        font-size: 0.81rem !important;
        font-weight: 500 !important;
        padding: 0.58rem 0.85rem !important;
        margin-bottom: -1px;
        cursor: pointer;
        transition: color 0.16s ease, border-color 0.16s ease;
    }
    .ag-tab-link:hover {
        color: var(--ag-text) !important;
    }
    .ag-tab-link.active {
        color: var(--ag-text) !important;
        font-weight: 600 !important;
        border-bottom-color: var(--ag-accent) !important;
    }
    .ag-tab-link:focus-visible {
        outline: 2px solid var(--ag-accent-light);
        outline-offset: -2px;
    }

    /* KPI Cards & Hover Formula Popovers */
    .ag-kpi {
        position: relative;
        overflow: visible !important;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        min-height: 112px;
        padding: 0.85rem 1rem !important;
        cursor: pointer;
        transition: border-color 0.16s ease, background-color 0.16s ease;
    }
    .ag-kpi:hover,
    .ag-kpi:focus-within {
        border-color: var(--ag-border-strong) !important;
        background-color: #131c2e !important;
        z-index: 45;
    }
    .ag-kpi:focus-visible {
        outline: 2px solid var(--ag-accent-light);
        outline-offset: 1px;
    }
    .ag-kpi-label {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.35rem;
        font-size: 0.71rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: var(--ag-text-muted);
        margin-bottom: 0.35rem;
    }
    .ag-kpi-info {
        color: var(--ag-text-muted);
        opacity: 0.65;
        flex-shrink: 0;
        transition: opacity 0.15s ease, color 0.15s ease;
    }
    .ag-kpi:hover .ag-kpi-info {
        opacity: 1;
        color: var(--ag-accent-light);
    }
    .ag-kpi-val {
        font-family: var(--ag-font-mono);
        font-variant-numeric: tabular-nums;
        font-size: 1.28rem;
        font-weight: 700;
        color: var(--ag-text);
        line-height: 1.2;
        letter-spacing: -0.02em;
    }
    .ag-kpi-sub {
        border-top: 1px solid rgba(148, 163, 184, 0.1);
        padding-top: 0.45rem;
        margin-top: 0.55rem;
        font-size: 0.72rem;
        color: var(--ag-text-muted);
        line-height: 1.35;
    }
    .ag-kpi-sub strong {
        color: var(--ag-text-secondary);
        font-weight: 600;
    }

    .ag-popover {
        visibility: hidden;
        opacity: 0;
        pointer-events: none;
        position: absolute;
        top: calc(100% + 6px);
        left: 0;
        width: 330px;
        max-width: 88vw;
        background: #0f172a !important;
        border: 1px solid var(--ag-border-strong) !important;
        border-radius: 8px;
        padding: 0.72rem 0.85rem;
        box-shadow: 0 14px 32px rgba(0, 0, 0, 0.55);
        z-index: 1080;
        transform: translateY(3px);
        transition: opacity 0.16s ease, transform 0.16s ease, visibility 0.16s ease;
    }
    .ag-popover.align-end {
        left: auto;
        right: 0;
    }
    .ag-kpi:hover .ag-popover,
    .ag-kpi:focus-within .ag-popover {
        visibility: visible;
        opacity: 1;
        pointer-events: auto;
        transform: translateY(0);
    }
    .ag-pop-block {
        padding-bottom: 0.48rem;
        margin-bottom: 0.48rem;
        border-bottom: 1px solid var(--ag-border);
    }
    .ag-pop-block:last-child {
        padding-bottom: 0;
        margin-bottom: 0;
        border-bottom: none;
    }
    .ag-pop-title {
        font-size: 0.71rem;
        font-weight: 600;
        color: var(--ag-text);
        margin-bottom: 0.2rem;
    }
    .ag-pop-eq {
        font-family: var(--ag-font-mono);
        font-size: 0.67rem;
        color: #93c5fd;
        background: rgba(15, 23, 42, 0.9);
        border: 1px solid var(--ag-border);
        border-radius: 4px;
        padding: 0.25rem 0.42rem;
        margin: 0.2rem 0;
        display: block;
        word-break: break-word;
    }
    .ag-pop-note {
        font-size: 0.68rem;
        color: var(--ag-text-muted);
        line-height: 1.35;
    }

    /* Compact Fixed-Width Tables (Eliminates Desktop Horizontal Scroll) */
    .ag-table-wrap {
        max-height: 470px;
        overflow-y: auto;
        overflow-x: hidden;
    }
    @media (max-width: 767.98px) {
        .ag-table-wrap {
            overflow-x: auto;
        }
        .ag-table {
            min-width: 600px;
        }
    }
    .ag-table-wrap::-webkit-scrollbar {
        width: 6px;
        height: 6px;
    }
    .ag-table-wrap::-webkit-scrollbar-track {
        background: var(--ag-bg);
    }
    .ag-table-wrap::-webkit-scrollbar-thumb {
        background: rgba(148, 163, 184, 0.32);
        border-radius: 3px;
    }

    .ag-table {
        width: 100%;
        table-layout: fixed;
        border-collapse: collapse;
        color: var(--ag-text-secondary);
        font-size: 0.78rem;
        margin-bottom: 0;
    }
    .ag-table thead th {
        position: sticky;
        top: 0;
        z-index: 10;
        background-color: var(--ag-surface-raised) !important;
        color: var(--ag-text-muted) !important;
        border-bottom: 1px solid var(--ag-border-strong) !important;
        font-size: 0.68rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        padding: 0.52rem 0.65rem !important;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .ag-table tbody td {
        padding: 0.5rem 0.65rem !important;
        border-bottom: 1px solid rgba(148, 163, 184, 0.08) !important;
        vertical-align: middle;
        overflow: hidden;
    }
    .ag-table tbody tr {
        transition: background-color 0.14s ease;
    }
    .ag-table tbody tr:hover {
        background-color: var(--ag-surface-hover) !important;
    }

    .ag-cell-title {
        color: var(--ag-text);
        font-weight: 600;
        font-size: 0.79rem;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .ag-cell-sub {
        color: var(--ag-text-muted);
        font-size: 0.7rem;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        margin-top: 1px;
    }
    .ag-fail-reason {
        margin-top: 0.26rem;
        font-size: 0.69rem;
        line-height: 1.32;
        color: #fca5a5;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        word-break: break-word;
    }

    /* High-contrast Semantic Badges (Immune to Tabler .bg-* !important) */
    .ret-badge {
        display: inline-flex;
        align-items: center;
        font-size: 0.67rem !important;
        font-weight: 600 !important;
        padding: 2px 7px !important;
        border-radius: 4px !important;
        letter-spacing: 0.02em;
        white-space: nowrap;
        line-height: 1.3;
    }
    .ret-badge-completed {
        background: rgba(16, 185, 129, 0.15) !important;
        color: var(--ag-emerald-text) !important;
        border: 1px solid rgba(16, 185, 129, 0.35) !important;
    }
    .ret-badge-processing {
        background: rgba(59, 130, 246, 0.15) !important;
        color: #93c5fd !important;
        border: 1px solid rgba(59, 130, 246, 0.35) !important;
    }
    .ret-badge-cancelled {
        background: rgba(245, 158, 11, 0.15) !important;
        color: var(--ag-amber-text) !important;
        border: 1px solid rgba(245, 158, 11, 0.35) !important;
    }
    .ret-badge-returned {
        background: rgba(168, 85, 247, 0.15) !important;
        color: var(--ag-purple-text) !important;
        border: 1px solid rgba(168, 85, 247, 0.35) !important;
    }
    .ret-badge-failed {
        background: rgba(239, 68, 68, 0.15) !important;
        color: var(--ag-red-text) !important;
        border: 1px solid rgba(239, 68, 68, 0.35) !important;
    }
    .ret-badge-neutral {
        background: rgba(148, 163, 184, 0.12) !important;
        color: var(--ag-text-secondary) !important;
        border: 1px solid rgba(148, 163, 184, 0.24) !important;
    }

    /* Filter Dropdown Menus */
    .ag-dropdown-wrap {
        position: relative;
    }
    .ag-dropdown-menu {
        display: none;
        position: absolute;
        top: calc(100% + 5px);
        right: 0;
        z-index: 1060;
        width: 280px;
        background: #0f172a !important;
        border: 1px solid var(--ag-border-strong) !important;
        border-radius: 8px;
        padding: 0.75rem;
        box-shadow: 0 14px 32px rgba(0, 0, 0, 0.55);
    }
    .ag-dropdown-menu.show {
        display: block;
    }
    .ag-dropdown-label {
        display: block;
        font-size: 0.67rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: var(--ag-text-muted);
        margin-bottom: 0.35rem;
    }

    /* Progress Bars */
    .ag-bar-track {
        height: 4px;
        background: rgba(148, 163, 184, 0.12);
        border-radius: 2px;
        overflow: hidden;
    }
    .ag-bar-fill {
        height: 100%;
        border-radius: 2px;
    }

    /* 7x24 Heatmap (No horizontal scroll on desktop, no layout-shifting scale) */
    .ag-heatmap {
        display: grid;
        grid-template-columns: 34px repeat(24, minmax(0, 1fr));
        gap: 2px;
        align-items: center;
    }
    .ag-hm-hour {
        font-family: var(--ag-font-mono);
        font-size: 0.6rem;
        color: var(--ag-text-muted);
        text-align: center;
    }
    .ag-hm-day {
        font-size: 0.69rem;
        font-weight: 500;
        color: var(--ag-text-secondary);
        padding-right: 4px;
        text-align: right;
    }
    .ag-hm-cell {
        height: 21px;
        border-radius: 3px;
        cursor: pointer;
        border: 1px solid rgba(255, 255, 255, 0.03);
        transition: border-color 0.15s ease, filter 0.15s ease;
    }
    .ag-hm-cell:hover {
        border-color: #f8fafc;
        filter: brightness(1.2);
    }

    /* Definitions Strip */
    .ag-defs-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
        gap: 0.6rem;
    }
    .ag-def-box {
        background: var(--ag-bg);
        border: 1px solid var(--ag-border);
        border-radius: 6px;
        padding: 0.55rem 0.75rem;
    }
    .ag-def-term {
        font-size: 0.73rem;
        font-weight: 600;
        color: var(--ag-text);
        margin-bottom: 2px;
    }
    .ag-def-desc {
        font-size: 0.7rem;
        color: var(--ag-text-muted);
        line-height: 1.35;
        margin: 0;
    }

    /* Modal Stat Boxes */
    .ag-modal-stat {
        background: var(--ag-bg);
        border: 1px solid var(--ag-border);
        border-radius: 6px;
        padding: 0.65rem 0.8rem;
        height: 100%;
    }

    /* Skeleton Loader */
    @keyframes ag-pulse {
        0%, 100% { opacity: 0.35; }
        50% { opacity: 0.7; }
    }
    .ag-skeleton {
        animation: ag-pulse 1.5s infinite ease-in-out;
        background: rgba(148, 163, 184, 0.12);
        border-radius: 4px;
    }

    .ag-emerald { color: var(--ag-emerald-text) !important; }
    .ag-amber { color: var(--ag-amber-text) !important; }
    .ag-red { color: var(--ag-red-text) !important; }
    .ag-accent { color: var(--ag-accent-light) !important; }
    .ag-muted { color: var(--ag-text-muted) !important; }
    .fs-8 { font-size: 0.79rem !important; }
    .fs-9 { font-size: 0.71rem !important; }

    @media (prefers-reduced-motion: reduce) {
        .ag-skeleton { animation: none; }
        .ag-btn, .ag-tab-link, .ag-kpi, .ag-popover, .ag-table tbody tr, .ag-hm-cell {
            transition: none !important;
        }
    }
</style>

<div class="container-fluid uae-analytics py-3 px-3 px-md-4">
    <!-- Compact Executive Header & Date Controls -->
    <div class="d-flex flex-column flex-xl-row align-items-xl-center justify-content-between gap-2 mb-3 pb-3" style="border-bottom: 1px solid var(--ag-border);">
        <div class="d-flex align-items-baseline gap-2">
            <h1 class="mb-0 fw-bold text-white" style="font-size: 1.08rem; letter-spacing: -0.01em;">UAE Store Analytics</h1>
            <span class="ag-mono ag-muted" style="font-size: 0.73rem;">AED · GST (UTC+4)</span>
        </div>

        <form id="uaeAnalyticsDateForm" class="d-flex flex-wrap align-items-center gap-2">
            <div class="ag-segmented" role="group" aria-label="Date range presets">
                <button type="button" class="ag-seg-btn uae-preset-btn" data-days="7">7D</button>
                <button type="button" class="ag-seg-btn uae-preset-btn active" data-days="30">30D</button>
                <button type="button" class="ag-seg-btn uae-preset-btn" data-days="90">90D</button>
                <button type="button" class="ag-seg-btn uae-preset-btn" data-days="365">1Y</button>
                <button type="button" class="ag-seg-btn uae-preset-btn" data-days="all">All</button>
            </div>

            <div class="d-flex align-items-center gap-1">
                <label for="startDateInput" class="visually-hidden">Start date</label>
                <input type="date" id="startDateInput" name="start_date" class="ag-input ag-mono" value="{{ $startDateStr }}" required>
                <span class="ag-muted fs-9">–</span>
                <label for="endDateInput" class="visually-hidden">End date</label>
                <input type="date" id="endDateInput" name="end_date" class="ag-input ag-mono" value="{{ $endDateStr }}" required>
            </div>

            <button type="submit" class="ag-btn ag-btn-primary">Apply</button>

            <div class="ag-dropdown-wrap" id="uaeExportDropdownWrap">
                <button type="button" class="ag-btn" onclick="window.UaeAnalytics.toggleExportMenu(event)" aria-label="Export CSV dataset">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                    <span>Export</span>
                </button>
                <div class="ag-dropdown-menu" id="uaeExportDropdownMenu" style="width: 225px;" onclick="event.stopPropagation()">
                    <span class="ag-dropdown-label">CSV Dataset</span>
                    <div class="d-flex flex-column gap-1">
                        <button type="button" class="ag-btn justify-content-start" onclick="window.UaeAnalytics.triggerExport('orders')">Orders &amp; Revenue</button>
                        <button type="button" class="ag-btn justify-content-start" onclick="window.UaeAnalytics.triggerExport('products')">Products &amp; Ratings</button>
                        <button type="button" class="ag-btn justify-content-start" onclick="window.UaeAnalytics.triggerExport('campaigns')">Campaigns &amp; Promotions</button>
                        <button type="button" class="ag-btn justify-content-start" onclick="window.UaeAnalytics.triggerExport('coupons')">Coupon Codes</button>
                        <button type="button" class="ag-btn justify-content-start" onclick="window.UaeAnalytics.triggerExport('customer_retention')">Customer Retention</button>
                        <button type="button" class="ag-btn justify-content-start" onclick="window.UaeAnalytics.triggerExport('failed_payments')">Failed Payment Leads</button>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <!-- Persistent Top 5 KPI Strip -->
    <div id="unit-kpis" class="mb-3">
        <div class="row g-2">
            @for ($i = 0; $i < 5; $i++)
            <div class="col-xl col-md-4 col-sm-6">
                <div class="card ag-card p-3" style="min-height: 112px;">
                    <div class="ag-skeleton mb-2" style="height: 11px; width: 52%;"></div>
                    <div class="ag-skeleton mb-3" style="height: 24px; width: 72%;"></div>
                    <div class="ag-skeleton" style="height: 11px; width: 84%;"></div>
                </div>
            </div>
            @endfor
        </div>
    </div>

    <!-- Underline Navigation Tabs -->
    <ul class="nav ag-tabs" id="uaeAnalyticsTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link ag-tab-link active" id="tab-btn-overview" data-bs-toggle="pill" data-bs-target="#tab-overview" type="button" role="tab">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
                <span>Overview</span>
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link ag-tab-link" id="tab-btn-products" data-bs-toggle="pill" data-bs-target="#tab-products" type="button" role="tab">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>
                <span>Products &amp; Baskets</span>
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link ag-tab-link" id="tab-btn-coupons" data-bs-toggle="pill" data-bs-target="#tab-coupons" type="button" role="tab">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg>
                <span>Coupons &amp; Promotions</span>
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link ag-tab-link" id="tab-btn-retention" data-bs-toggle="pill" data-bs-target="#tab-retention" type="button" role="tab">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                <span>Customer Retention</span>
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link ag-tab-link" id="tab-btn-audit" data-bs-toggle="pill" data-bs-target="#tab-audit" type="button" role="tab">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                <span>Failed Payments &amp; Orders</span>
            </button>
        </li>
    </ul>

    <!-- Tab Content -->
    <div class="tab-content" id="uaeAnalyticsTabsContent">
        <div class="tab-pane fade show active" id="tab-overview" role="tabpanel"><div id="unit-overview"></div></div>
        <div class="tab-pane fade" id="tab-products" role="tabpanel"><div id="unit-products"></div></div>
        <div class="tab-pane fade" id="tab-coupons" role="tabpanel"><div id="unit-coupons"></div></div>
        <div class="tab-pane fade" id="tab-retention" role="tabpanel"><div id="unit-customer-retention"></div></div>
        <div class="tab-pane fade" id="tab-audit" role="tabpanel"><div id="unit-orders-audit"></div></div>
    </div>
</div>

<!-- Customer Past Orders Modal -->
<div class="modal fade ag-modal" id="customerOrdersModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header py-2 px-3" style="border-bottom: 1px solid rgba(148,163,184,0.18);">
                <div>
                    <h5 class="modal-title fw-bold text-white mb-0" style="font-size: 0.95rem;" id="customerOrdersModalLabel">Customer Order History</h5>
                    <span class="ag-muted fs-9" id="customerOrdersSubTitle">Order &amp; payment history</span>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3" id="customerOrdersModalBody" style="background-color: #111827; color: #f1f5f9;"></div>
            <div class="modal-footer py-2 px-3" style="border-top: 1px solid rgba(148,163,184,0.18);">
                <span class="ag-muted fs-9 me-auto">LTV and AOV count valid orders only (excluding cancelled, returned, and failed checkouts).</span>
                <button type="button" class="ag-btn" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Product Cross-Sell Companion Modal -->
<div class="modal fade ag-modal" id="productAffinityModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header py-2 px-3" style="border-bottom: 1px solid rgba(148,163,184,0.18);">
                <div>
                    <h5 class="modal-title fw-bold text-white mb-0" style="font-size: 0.95rem;" id="productAffinityModalLabel">Companion Products</h5>
                    <span class="ag-muted fs-9" id="productAffinitySubTitle">Co-purchased items in valid orders</span>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3" id="productAffinityModalBody" style="background-color: #111827; color: #f1f5f9;"></div>
            <div class="modal-footer py-2 px-3" style="border-top: 1px solid rgba(148,163,184,0.18);">
                <button type="button" class="ag-btn" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>

<script>
(function () {
function initUaeAnalytics() {
    const dbBounds = {
        earliest: "{{ $earliestDateStr }}",
        latest: "{{ $latestDateStr }}"
    };

    // Derive same-origin base path from current browser location so local/subfolder/ngrok sessions never hit a mismatched APP_URL
    const baseAnalyticsPath = window.location.pathname.replace(/\/+$/, '');
    const endpoints = {
        'kpis': baseAnalyticsPath + '/ajax/kpis',
        'overview': baseAnalyticsPath + '/ajax/overview',
        'products': baseAnalyticsPath + '/ajax/products',
        'product-affinity-base': baseAnalyticsPath + '/ajax/product-affinity',
        'coupons': baseAnalyticsPath + '/ajax/coupons',
        'customer-retention': baseAnalyticsPath + '/ajax/customer-retention',
        'customer-search': baseAnalyticsPath + '/ajax/customer-search',
        'customer-orders-base': baseAnalyticsPath + '/ajax/customer-orders',
        'orders-audit': baseAnalyticsPath + '/ajax/orders-audit',
        'export': baseAnalyticsPath + '/export'
    };

    const charts = {
        overviewTrend: null,
        gatewayDoughnut: null,
        hourlyCurve: null,
        retentionTrend: null
    };

    const svgInfo = `<svg class="ag-kpi-info" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>`;
    const svgExt = `<svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="margin-left:2px;opacity:0.7;"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>`;
    const svgFilter = `<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="4" y1="21" x2="4" y2="14"/><line x1="4" y1="10" x2="4" y2="3"/><line x1="12" y1="21" x2="12" y2="12"/><line x1="12" y1="8" x2="12" y2="3"/><line x1="20" y1="21" x2="20" y2="16"/><line x1="20" y1="12" x2="20" y2="3"/><line x1="1" y1="14" x2="7" y2="14"/><line x1="9" y1="8" x2="15" y2="8"/><line x1="17" y1="16" x2="23" y2="16"/></svg>`;

    function escHtml(val) {
        if (val === null || val === undefined) return '';
        return String(val)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function formatLocalYmd(dateObj) {
        return [
            dateObj.getFullYear(),
            String(dateObj.getMonth() + 1).padStart(2, '0'),
            String(dateObj.getDate()).padStart(2, '0')
        ].join('-');
    }

    function shortPaymentLabel(label) {
        const s = String(label || '').toLowerCase();
        if (s.includes('cod') || s.includes('cash')) return 'COD';
        if (s.includes('paytabs')) return 'PayTabs';
        if (s.includes('payfort')) return 'PayFort';
        if (s.includes('tabby')) return 'Tabby';
        if (s.includes('tamara')) return 'Tamara';
        if (s.includes('apple')) return 'Apple Pay';
        if (s.includes('card')) return 'Card';
        return label || '-';
    }

    function resolveOrderStatusBadgeClass(orderStatus, category) {
        const os = String(orderStatus || '').toLowerCase();
        if (os === 'completed' || os === 'delivered') return 'ret-badge-completed';
        if (['processing', 'shipped', 'delivering', 'packed', 'in transit', 'out for delivery', 'confirmed', 'picked', 'allocated', 'scheduled'].includes(os)) return 'ret-badge-processing';
        if (os === 'cancelled' || os === 'canceled') return 'ret-badge-cancelled';
        if (os === 'returned' || os === 'partial_returned') return 'ret-badge-returned';
        if (category === 'valid') return 'ret-badge-completed';
        return 'ret-badge-failed';
    }

    function resolvePaymentStatusBadgeClass(paymentStatus) {
        const ps = String(paymentStatus || '').toLowerCase();
        if (ps === 'completed' || ps === 'paid') return 'ret-badge-completed';
        if (ps === 'pending') return 'ret-badge-cancelled';
        if (ps === 'failed' || ps === 'refunded') return 'ret-badge-failed';
        return 'ret-badge-neutral';
    }

    function showModalById(id) {
        const el = document.getElementById(id);
        if (!el) return;
        if (window.bootstrap && window.bootstrap.Modal) {
            let m = window.bootstrap.Modal.getInstance(el);
            if (!m) m = new window.bootstrap.Modal(el);
            m.show();
        } else if (window.jQuery && typeof window.jQuery(el).modal === 'function') {
            window.jQuery(el).modal('show');
        }
    }

    function getDateParams() {
        return new URLSearchParams({
            start_date: document.getElementById('startDateInput')?.value || '',
            end_date: document.getElementById('endDateInput')?.value || ''
        });
    }

    const defaultSkeleton = `
        <div class="row g-2 mb-3">
            ${Array(4).fill(0).map(() => `
                <div class="col-md-3 col-sm-6">
                    <div class="card ag-card p-3" style="min-height: 112px;">
                        <div class="ag-skeleton mb-2" style="height: 11px; width: 52%;"></div>
                        <div class="ag-skeleton mb-3" style="height: 22px; width: 70%;"></div>
                        <div class="ag-skeleton" style="height: 11px; width: 82%;"></div>
                    </div>
                </div>
            `).join('')}
        </div>
        <div class="card ag-card p-3">
            <div class="ag-skeleton mb-3" style="height: 16px; width: 28%;"></div>
            <div class="ag-skeleton" style="height: 260px; width: 100%;"></div>
        </div>
    `;

    document.addEventListener('click', function (e) {
        document.querySelectorAll('.ag-dropdown-menu.show').forEach(menu => {
            if (!menu.parentElement.contains(e.target)) {
                menu.classList.remove('show');
            }
        });
    });

    const engine = {
        loadedUnits: {},
        renderers: {},
        tabUnits: {
            'tab-overview': ['overview'],
            'tab-products': ['products'],
            'tab-coupons': ['coupons'],
            'tab-retention': ['customer-retention'],
            'tab-audit': ['orders-audit']
        },
        fetchUnit: function (unitKey) {
            const container = document.getElementById('unit-' + unitKey);
            if (!container) return;
            if (unitKey !== 'kpis') {
                container.innerHTML = defaultSkeleton;
            }

            const url = (unitKey === 'customer-retention')
                ? (endpoints['customer-retention'] + '?' + getDateParams().toString() + '&scope=' + retentionState.scope + '&min_orders=' + retentionState.minOrders)
                : (endpoints[unitKey] + '?' + getDateParams().toString());

            fetch(url, {
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            })
            .then(r => {
                if (!r.ok) throw new Error('HTTP ' + r.status);
                return r.json();
            })
            .then(res => {
                this.loadedUnits[unitKey] = true;
                if (this.renderers[unitKey]) {
                    this.renderers[unitKey](res, container);
                }
            })
            .catch(err => {
                container.innerHTML = `
                    <div class="card ag-card p-3 d-flex flex-row align-items-center justify-content-between">
                        <span class="ag-red fs-8">Failed to load ${escHtml(unitKey)} (${escHtml(err.message)}).</span>
                        <button type="button" class="ag-btn" onclick="window.UaeAnalytics.reloadUnit('${escHtml(unitKey)}')">Retry</button>
                    </div>
                `;
            });
        },
        fetchTab: function (tabId) {
            (this.tabUnits[tabId] || []).forEach(u => {
                if (!this.loadedUnits[u]) this.fetchUnit(u);
            });
        },
        fetchAll: function () {
            this.loadedUnits = {};
            this.fetchUnit('kpis');
            const activePane = document.querySelector('#uaeAnalyticsTabsContent .tab-pane.active');
            this.fetchTab(activePane ? activePane.id : 'tab-overview');
        }
    };

    // =========================================================================
    //  UNIT 1: PERSISTENT TOP 5 KPI CARDS
    // =========================================================================
    engine.renderers['kpis'] = function (res, container) {
        const d = res?.data || {};
        container.innerHTML = `
            <div class="row g-2">
                <div class="col-xl col-md-4 col-sm-6">
                    <div class="card ag-card ag-kpi h-100" tabindex="0">
                        <div>
                            <div class="ag-kpi-label"><span>Net Valid Revenue</span>${svgInfo}</div>
                            <div class="ag-kpi-val">${escHtml(d.net_revenue_formatted || '0.00 AED')}</div>
                        </div>
                        <div class="ag-kpi-sub">
                            <div class="d-flex align-items-center justify-content-between gap-1 mb-1">
                                <span>Gross Revenue:</span>
                                <strong class="ag-mono text-white">${escHtml(d.gross_revenue_ex_tax_charges_formatted || '0.00 AED')}</strong>
                            </div>
                            <div class="d-flex align-items-center justify-content-between gap-1">
                                <span>Discounts:</span>
                                <strong class="ag-mono">${escHtml(d.total_discount_formatted || '0.00 AED')}</strong>
                            </div>
                        </div>
                        <div class="ag-popover">
                            <div class="ag-pop-block">
                                <div class="ag-pop-title">Net Valid Revenue (${escHtml(d.net_revenue_formatted)})</div>
                                <code class="ag-pop-eq">SUM(ec_orders.amount) on Valid Orders</code>
                                <div class="ag-pop-note">Excludes cancelled, returned, trash, draft, and failed checkouts.${d.botble_gross_paid_formatted ? ` Botble gross completed payments (incl. returned/cancelled): ${escHtml(d.botble_gross_paid_formatted)}.` : ''}</div>
                            </div>
                            <div class="ag-pop-block">
                                <div class="ag-pop-title">Gross Revenue — Excl. Taxes &amp; Charges (${escHtml(d.gross_revenue_ex_tax_charges_formatted || '0.00 AED')})</div>
                                <code class="ag-pop-eq">SUM(amount &minus; tax_amount &minus; shipping_amount &minus; service_amount &minus; cod_charge)</code>
                                <div class="ag-pop-note">Pure product revenue excluding all 5% VAT (${escHtml(d.valid_tax_formatted || '0.00 AED')}) and shipping/service/COD charges (${escHtml(d.valid_other_charges_formatted || '0.00 AED')}).</div>
                            </div>
                            <div class="ag-pop-block">
                                <div class="ag-pop-title">Discounts Applied (${escHtml(d.total_discount_formatted || '0.00 AED')})</div>
                                <code class="ag-pop-eq">COALESCE(NULLIF(o.discount_amount, 0), SUM(op.discount_amount))</code>
                                <div class="ag-pop-note">Paid items only (excludes free sample vials). Coupons: ${escHtml(d.coupon_discount_formatted || '0.00 AED')} · Item promos: ${escHtml(d.item_promo_discount_formatted || '0.00 AED')}.</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl col-md-4 col-sm-6">
                    <div class="card ag-card ag-kpi h-100" tabindex="0">
                        <div>
                            <div class="ag-kpi-label"><span>Valid Orders</span>${svgInfo}</div>
                            <div class="ag-kpi-val">${escHtml(d.valid_orders_formatted || '0')}</div>
                        </div>
                        <div class="ag-kpi-sub"><strong>${d.approval_rate_pct || 0}%</strong> of ${escHtml(d.total_attempts_formatted || '0')} attempts</div>
                        <div class="ag-popover">
                            <div class="ag-pop-block">
                                <div class="ag-pop-title">Checkout Completion (${d.approval_rate_pct || 0}%)</div>
                                <code class="ag-pop-eq">(${escHtml(d.valid_orders_formatted)} &divide; ${escHtml(d.total_attempts_formatted)}) &times; 100</code>
                                <div class="ag-pop-note">Includes completed, delivered, shipped, packed, in-transit, or paid orders.</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl col-md-4 col-sm-6">
                    <div class="card ag-card ag-kpi h-100" tabindex="0">
                        <div>
                            <div class="ag-kpi-label"><span>Avg. Order Value</span>${svgInfo}</div>
                            <div class="ag-kpi-val">${escHtml(d.aov_formatted || '0.00 AED')}</div>
                        </div>
                        <div class="ag-kpi-sub"><strong>${d.avg_units_per_order || 0}</strong> paid units/order (${escHtml(d.total_units_sold_formatted || '0')} sold)</div>
                        <div class="ag-popover">
                            <div class="ag-pop-block">
                                <div class="ag-pop-title">Average Order Value (${escHtml(d.aov_formatted)})</div>
                                <code class="ag-pop-eq">${escHtml(d.net_revenue_formatted)} &divide; ${escHtml(d.valid_orders_formatted)} orders</code>
                                <div class="ag-pop-note">Paid units exclude ${escHtml(d.gift_units_sold_formatted || '0')} complimentary sample vials.</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl col-md-6 col-sm-6">
                    <div class="card ag-card ag-kpi h-100" tabindex="0">
                        <div>
                            <div class="ag-kpi-label"><span>Active Buyers</span>${svgInfo}</div>
                            <div class="ag-kpi-val">${escHtml(d.unique_buyers_formatted || '0')}</div>
                        </div>
                        <div class="ag-kpi-sub"><strong>${escHtml(d.returning_buyers_formatted || '0')}</strong> (${d.returning_share_pct || 0}%) repeat buyers</div>
                        <div class="ag-popover align-end">
                            <div class="ag-pop-block">
                                <div class="ag-pop-title">Returning Buyer Share (${d.returning_share_pct || 0}%)</div>
                                <code class="ag-pop-eq">(${escHtml(d.returning_buyers_formatted)} &divide; ${escHtml(d.unique_buyers_formatted)}) &times; 100</code>
                                <div class="ag-pop-note">Customers active in this date range with 2+ valid lifetime orders.</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl col-md-6 col-sm-12">
                    <div class="card ag-card ag-kpi h-100" tabindex="0">
                        <div>
                            <div class="ag-kpi-label"><span>Cancelled &amp; Returned</span>${svgInfo}</div>
                            <div class="ag-kpi-val">${escHtml(d.cancel_return_total_formatted || '0')}</div>
                        </div>
                        <div class="ag-kpi-sub"><strong>${d.cancelled_count || 0}</strong> canc. · <strong>${d.returned_count || 0}</strong> ret. (${d.cancel_return_rate_pct || 0}%)</div>
                        <div class="ag-popover align-end">
                            <div class="ag-pop-block">
                                <div class="ag-pop-title">Excluded Order Volume (${d.cancel_return_rate_pct || 0}%)</div>
                                <code class="ag-pop-eq">(${d.cancelled_count || 0} + ${d.returned_count || 0}) &divide; ${escHtml(d.total_attempts_formatted)}</code>
                                <div class="ag-pop-note">Excluded value: ${escHtml(d.cancel_return_value_formatted || '0 AED')}, plus ${d.failed_count || 0} unpaid gateway attempts.</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        `;
    };

    // =========================================================================
    //  UNIT 2: OVERVIEW — TREND, OUTCOMES, GATEWAYS, EMIRATES & HEATMAP
    // =========================================================================
    engine.renderers['overview'] = function (res, container) {
        const d = res?.data || {};
        const trend = d.revenue_trend || {};
        const funnel = d.checkout_funnel || {};
        const gateways = d.gateways || [];
        const emirates = d.emirates || [];
        const langs = d.languages || [];
        const ti = d.time_intelligence || {};
        const maxCell = ti.max_cell_orders || 1;

        container.innerHTML = `
            <div class="row g-3 mb-3">
                <div class="col-lg-7">
                    <div class="card ag-card h-100">
                        <div class="ag-card-header">
                            <h2 class="ag-card-title">Revenue &amp; Orders Trend <span class="ag-card-meta fw-normal">(${escHtml(trend.granularity || 'daily')})</span></h2>
                            <span class="ag-mono ag-emerald fw-semibold fs-8">${escHtml(trend.total_formatted || '0.00 AED')}</span>
                        </div>
                        <div class="card-body p-3">
                            <div style="position: relative; height: 245px; width: 100%;">
                                <canvas id="uaeOverviewTrendCanvas"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="card ag-card h-100">
                        <div class="ag-card-header">
                            <h2 class="ag-card-title">Checkout Outcomes</h2>
                            <span class="ag-mono ag-muted fs-9">Net approval ${funnel.approval_rate || 0}%</span>
                        </div>
                        <div class="card-body p-3 d-flex flex-column justify-content-between gap-2">
                            ${(funnel.stages || []).map(st => `
                                <div>
                                    <div class="d-flex align-items-baseline justify-content-between fs-8 mb-1">
                                        <div class="text-truncate pe-2">
                                            <span class="text-white fw-medium">${escHtml(st.label)}</span>
                                            <span class="ag-muted fs-9 ms-1">· ${escHtml(st.note)}</span>
                                        </div>
                                        <div class="ag-mono text-nowrap">
                                            <span class="text-white fw-semibold">${escHtml(st.count_formatted)}</span>
                                            <span class="ag-muted fs-9 ms-1">(${st.pct}%)</span>
                                        </div>
                                    </div>
                                    <div class="ag-bar-track">
                                        <div class="ag-bar-fill" style="width: ${Math.max(st.pct, 1.5)}%; background-color: ${st.color};"></div>
                                    </div>
                                </div>
                            `).join('')}
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-lg-5">
                    <div class="card ag-card h-100">
                        <div class="ag-card-header">
                            <h2 class="ag-card-title">Payment Gateways</h2>
                        </div>
                        <div class="card-body p-3">
                            <div class="row align-items-center g-3">
                                <div class="col-sm-4">
                                    <div style="position: relative; height: 130px; width: 100%;">
                                        <canvas id="uaeGatewayDoughnutCanvas"></canvas>
                                    </div>
                                </div>
                                <div class="col-sm-8">
                                    ${gateways.length === 0 ? '<div class="ag-muted fs-8">No payment records in range.</div>' : ''}
                                    ${gateways.map((gw, i) => `
                                        <div class="${i < gateways.length - 1 ? 'mb-2 pb-2' : ''}" style="${i < gateways.length - 1 ? 'border-bottom: 1px solid var(--ag-border);' : ''}">
                                            <div class="d-flex justify-content-between align-items-center fs-8">
                                                <span class="text-white fw-medium d-inline-flex align-items-center gap-2">
                                                    <span style="width:7px;height:7px;border-radius:50%;background:${gw.color};display:inline-block;"></span>
                                                    ${escHtml(shortPaymentLabel(gw.name))}
                                                </span>
                                                <span class="ag-mono text-white fw-semibold">${escHtml(gw.valid_revenue_formatted)}</span>
                                            </div>
                                            <div class="d-flex justify-content-between align-items-center fs-9 ag-muted ag-mono mt-1">
                                                <span>${escHtml(gw.valid_orders_formatted)} orders (${gw.share_pct}%)</span>
                                                <span>${gw.approval_rate_pct}% appr.${gw.failed_orders > 0 ? ` · ${gw.failed_orders} fail` : ''}${gw.returned_orders > 0 ? ` · ${gw.returned_orders} ret` : ''}</span>
                                            </div>
                                        </div>
                                    `).join('')}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="card ag-card h-100">
                        <div class="ag-card-header">
                            <h2 class="ag-card-title">UAE Emirates Breakdown</h2>
                        </div>
                        <div class="card-body p-3 d-flex flex-column justify-content-between gap-2">
                            ${emirates.length === 0 ? '<div class="ag-muted fs-8">No address records in range.</div>' : ''}
                            ${emirates.slice(0, 7).map(em => `
                                <div>
                                    <div class="d-flex justify-content-between align-items-center fs-8 mb-1">
                                        <span class="text-white fw-medium">${escHtml(em.name)}</span>
                                        <span class="ag-mono fs-9 ag-muted">
                                            <strong class="text-white">${escHtml(em.orders_formatted)}</strong> (${em.share_pct}%) · <span class="ag-emerald">${escHtml(em.revenue_formatted)}</span>
                                        </span>
                                    </div>
                                    <div class="ag-bar-track">
                                        <div class="ag-bar-fill" style="width: ${Math.max(em.share_pct, 2)}%; background-color: var(--ag-accent);"></div>
                                    </div>
                                </div>
                            `).join('')}
                        </div>
                    </div>
                </div>

                <div class="col-lg-3">
                    <div class="card ag-card h-100">
                        <div class="ag-card-header">
                            <h2 class="ag-card-title">Storefront Locale</h2>
                        </div>
                        <div class="card-body p-3 d-flex flex-column gap-2">
                            ${langs.map(lg => `
                                <div class="ag-def-box">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="fw-semibold text-white fs-8">${escHtml(lg.name)}</span>
                                        <span class="ag-mono ag-accent fs-9 fw-semibold">${lg.share_pct}%</span>
                                    </div>
                                    <div class="ag-mono ag-emerald fw-semibold fs-8">${escHtml(lg.revenue_formatted)}</div>
                                    <div class="ag-muted fs-9 ag-mono mt-1">${lg.orders.toLocaleString()} orders · AOV ${escHtml(lg.aov_formatted)}</div>
                                </div>
                            `).join('')}
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-3">
                <div class="col-lg-7">
                    <div class="card ag-card h-100">
                        <div class="ag-card-header">
                            <h2 class="ag-card-title">Buying Heatmap (UAE Time)</h2>
                            <span class="ag-mono ag-muted fs-9">Peak: ${escHtml(ti.best_day || 'Friday')} · ${escHtml(ti.peak_hour || '8 PM')}</span>
                        </div>
                        <div class="card-body p-3">
                            <div class="ag-heatmap">
                                <div></div>
                                ${Array.from({length: 24}, (_, h) => `<div class="ag-hm-hour">${h}</div>`).join('')}
                                ${(ti.matrix || []).map(day => `
                                    <div class="ag-hm-day">${escHtml(day.short_name)}</div>
                                    ${(day.hours || []).map(cell => {
                                        const ratio = maxCell > 0 ? (cell.orders / maxCell) : 0;
                                        let bg = 'rgba(148, 163, 184, 0.06)';
                                        if (ratio > 0.75) bg = 'rgba(16, 185, 129, 0.82)';
                                        else if (ratio > 0.45) bg = 'rgba(59, 130, 246, 0.68)';
                                        else if (ratio > 0.2) bg = 'rgba(59, 130, 246, 0.36)';
                                        else if (cell.orders > 0) bg = 'rgba(59, 130, 246, 0.16)';
                                        const tip = `${day.day_name} ${cell.hour}:00 — ${cell.orders} orders · ${cell.revenue.toLocaleString()} AED`;
                                        return `<div class="ag-hm-cell" style="background:${bg};" title="${escHtml(tip)}"></div>`;
                                    }).join('')}
                                `).join('')}
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="card ag-card h-100">
                        <div class="ag-card-header">
                            <h2 class="ag-card-title">Hourly Order Distribution</h2>
                        </div>
                        <div class="card-body p-3">
                            <div style="position: relative; height: 205px; width: 100%;">
                                <canvas id="uaeHourlyCurveCanvas"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        `;

        const tCanvas = document.getElementById('uaeOverviewTrendCanvas');
        if (tCanvas && (trend.labels || []).length > 0) {
            if (charts.overviewTrend) charts.overviewTrend.destroy();
            charts.overviewTrend = new Chart(tCanvas.getContext('2d'), {
                type: 'line',
                data: {
                    labels: trend.labels,
                    datasets: [
                        {
                            label: 'Revenue (AED)',
                            data: trend.revenue || [],
                            borderColor: '#3b82f6',
                            backgroundColor: 'rgba(59, 130, 246, 0.1)',
                            borderWidth: 2,
                            fill: true,
                            tension: 0.3,
                            pointRadius: 2,
                            yAxisID: 'y'
                        },
                        {
                            label: 'Valid Orders',
                            data: trend.orders || [],
                            borderColor: '#10b981',
                            backgroundColor: 'transparent',
                            borderWidth: 1.8,
                            borderDash: [4, 3],
                            tension: 0.3,
                            pointRadius: 2,
                            yAxisID: 'y1'
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: { labels: { color: '#cbd5e1', boxWidth: 10, font: { family: "'Fira Sans', sans-serif", size: 11 } } }
                    },
                    scales: {
                        x: { ticks: { color: '#94a3b8', font: { family: "'Fira Code', monospace", size: 10 } }, grid: { color: 'rgba(148,163,184,0.06)' } },
                        y: { position: 'left', beginAtZero: true, ticks: { color: '#60a5fa', font: { family: "'Fira Code', monospace", size: 10 } }, grid: { color: 'rgba(148,163,184,0.08)' } },
                        y1: { position: 'right', beginAtZero: true, ticks: { color: '#34d399', font: { family: "'Fira Code', monospace", size: 10 } }, grid: { drawOnChartArea: false } }
                    }
                }
            });
        }

        const gCanvas = document.getElementById('uaeGatewayDoughnutCanvas');
        if (gCanvas && gateways.length > 0) {
            if (charts.gatewayDoughnut) charts.gatewayDoughnut.destroy();
            charts.gatewayDoughnut = new Chart(gCanvas.getContext('2d'), {
                type: 'doughnut',
                data: {
                    labels: gateways.map(g => shortPaymentLabel(g.name)),
                    datasets: [{
                        data: gateways.map(g => g.valid_orders),
                        backgroundColor: gateways.map(g => g.color),
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '72%',
                    plugins: { legend: { display: false } }
                }
            });
        }

        const hCanvas = document.getElementById('uaeHourlyCurveCanvas');
        if (hCanvas && (ti.hourly_curve || []).length > 0) {
            if (charts.hourlyCurve) charts.hourlyCurve.destroy();
            charts.hourlyCurve = new Chart(hCanvas.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: ti.hourly_curve.map(c => c.label),
                    datasets: [{
                        label: 'Valid Orders',
                        data: ti.hourly_curve.map(c => c.orders),
                        backgroundColor: 'rgba(59, 130, 246, 0.72)',
                        borderRadius: 2
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        x: { ticks: { color: '#94a3b8', font: { family: "'Fira Code', monospace", size: 9 }, maxRotation: 45 }, grid: { display: false } },
                        y: { beginAtZero: true, ticks: { color: '#94a3b8', font: { family: "'Fira Code', monospace", size: 10 } }, grid: { color: 'rgba(148,163,184,0.08)' } }
                    }
                }
            });
        }
    };

    // =========================================================================
    //  UNIT 3: PRODUCTS, BASKETS & REVIEWS (5-COLUMN ZERO-SCROLL TABLE)
    // =========================================================================
    const prodState = { list: [], sort: 'net_revenue', search: '' };

    function renderProductsRowsHtml() {
        let rows = prodState.list.slice();
        const q = prodState.search.trim().toLowerCase();
        if (q !== '') {
            rows = rows.filter(p =>
                (p.name && p.name.toLowerCase().includes(q)) ||
                (p.sku && p.sku.toLowerCase().includes(q))
            );
        }
        rows.sort((a, b) => {
            if (prodState.sort === 'units_sold') return b.units_sold - a.units_sold;
            if (prodState.sort === 'valid_orders') return b.valid_orders - a.valid_orders;
            if (prodState.sort === 'friction_pct') return b.friction_pct - a.friction_pct;
            if (prodState.sort === 'rating') return (b.rating || 0) - (a.rating || 0);
            return b.net_revenue - a.net_revenue;
        });

        if (rows.length === 0) {
            return `<tr><td colspan="5" class="text-center py-4 ag-muted">No matching products.</td></tr>`;
        }

        return rows.map((p, idx) => {
            const subParts = [`SKU: ${p.sku}`];
            if (p.rating) subParts.push(`★ ${p.rating} (${p.reviews_count})`);
            if (p.gift_units > 0) subParts.push(`+${p.gift_units} gift`);
            return `
                <tr>
                    <td>
                        <div class="ag-cell-title" title="${escHtml(p.name)}"><span class="ag-mono ag-muted me-1">${idx + 1}.</span>${escHtml(p.name)}</div>
                        <div class="ag-cell-sub ag-mono">${escHtml(subParts.join(' · '))}</div>
                    </td>
                    <td class="text-center ag-mono">
                        <div class="fw-semibold text-white">${p.units_sold.toLocaleString()}</div>
                        <div class="ag-cell-sub">${p.valid_orders.toLocaleString()} ord</div>
                    </td>
                    <td class="text-end ag-mono">
                        <div class="fw-semibold ag-emerald">${escHtml(p.net_revenue_formatted)}</div>
                        <div class="ag-cell-sub">${escHtml(p.avg_price_formatted)}/u</div>
                    </td>
                    <td class="text-center">
                        <span class="ret-badge ${p.friction_pct > 35 ? 'ret-badge-failed' : 'ret-badge-neutral'} ag-mono">${p.friction_pct}%</span>
                    </td>
                    <td class="text-end">
                        ${p.product_id ? `<button type="button" class="ag-btn" onclick="window.UaeAnalytics.openProductAffinity(${p.product_id})">Pairs</button>` : '-'}
                    </td>
                </tr>
            `;
        }).join('');
    }

    engine.renderers['products'] = function (res, container) {
        const d = res?.data || {};
        const k = d.kpis || {};
        prodState.list = d.products || [];
        const bundles = d.bundles || [];

        container.innerHTML = `
            <div class="row g-2 mb-3">
                <div class="col-xl-3 col-sm-6">
                    <div class="card ag-card ag-kpi h-100" tabindex="0">
                        <div>
                            <div class="ag-kpi-label"><span>Paid Units Sold</span>${svgInfo}</div>
                            <div class="ag-kpi-val">${escHtml(k.units_sold_formatted || '0')}</div>
                        </div>
                        <div class="ag-kpi-sub">+ <strong>${escHtml(k.gift_units_formatted || '0')}</strong> free gift/sample units</div>
                        <div class="ag-popover">
                            <div class="ag-pop-block">
                                <div class="ag-pop-title">Paid Units Sold (${escHtml(k.units_sold_formatted)})</div>
                                <code class="ag-pop-eq">SUM(qty) WHERE is_gift = 0 on Valid Orders</code>
                                <div class="ag-pop-note">Complimentary 3ML sample vials (is_gift = 1) are tracked separately below.</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-3 col-sm-6">
                    <div class="card ag-card ag-kpi h-100" tabindex="0">
                        <div>
                            <div class="ag-kpi-label"><span>Active SKUs Sold</span>${svgInfo}</div>
                            <div class="ag-kpi-val">${k.unique_products_sold || 0}</div>
                        </div>
                        <div class="ag-kpi-sub">Of <strong>${k.total_catalog_products || 0}</strong> published products</div>
                        <div class="ag-popover">
                            <div class="ag-pop-block">
                                <div class="ag-pop-title">Catalog Sell-Through</div>
                                <code class="ag-pop-eq">COUNT(DISTINCT product_id) WHERE is_gift = 0</code>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-3 col-sm-6">
                    <div class="card ag-card ag-kpi h-100" tabindex="0">
                        <div>
                            <div class="ag-kpi-label"><span>Multi-Item Baskets</span>${svgInfo}</div>
                            <div class="ag-kpi-val">${k.multi_basket_rate_pct || 0}%</div>
                        </div>
                        <div class="ag-kpi-sub"><strong>${escHtml(k.multi_item_orders_formatted || '0')}</strong> of ${escHtml(k.total_valid_baskets_formatted || '0')} valid orders</div>
                        <div class="ag-popover align-end">
                            <div class="ag-pop-block">
                                <div class="ag-pop-title">Multi-Item Basket Rate (${k.multi_basket_rate_pct || 0}%)</div>
                                <code class="ag-pop-eq">(${escHtml(k.multi_item_orders_formatted)} &divide; ${escHtml(k.total_valid_baskets_formatted)}) &times; 100</code>
                                <div class="ag-pop-note">Orders containing 2+ paid units (excludes free sample vials).</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-3 col-sm-6">
                    <div class="card ag-card ag-kpi h-100" tabindex="0">
                        <div>
                            <div class="ag-kpi-label"><span>Customer Rating</span>${svgInfo}</div>
                            <div class="ag-kpi-val">${k.avg_rating || 0} / 5</div>
                        </div>
                        <div class="ag-kpi-sub"><strong>${escHtml(k.total_reviews_formatted || '0')}</strong> published reviews</div>
                        <div class="ag-popover align-end">
                            <div class="ag-pop-block">
                                <div class="ag-pop-title">Storefront Review Score</div>
                                <code class="ag-pop-eq">AVG(ec_reviews.star) WHERE status = 'published'</code>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-3">
                <div class="col-lg-8">
                    <div class="card ag-card h-100">
                        <div class="ag-card-header">
                            <h2 class="ag-card-title">Product Performance</h2>
                            <div class="d-flex align-items-center gap-2">
                                <input type="text" class="ag-input" style="width: 175px;" placeholder="Filter product or SKU..." aria-label="Filter products" oninput="window.UaeAnalytics.filterProducts(this.value)">
                                <div class="ag-dropdown-wrap">
                                    <button type="button" class="ag-btn" onclick="window.UaeAnalytics.toggleMenu(event, 'uaeProdSortMenu')">${svgFilter}<span>Sort</span></button>
                                    <div class="ag-dropdown-menu" id="uaeProdSortMenu" style="width: 205px;" onclick="event.stopPropagation()">
                                        <span class="ag-dropdown-label">Sort By</span>
                                        <div class="d-flex flex-column gap-1">
                                            <button type="button" class="ag-btn justify-content-start active" data-prod-sort="net_revenue" onclick="window.UaeAnalytics.sortProducts('net_revenue')">Net Revenue</button>
                                            <button type="button" class="ag-btn justify-content-start" data-prod-sort="units_sold" onclick="window.UaeAnalytics.sortProducts('units_sold')">Paid Units Sold</button>
                                            <button type="button" class="ag-btn justify-content-start" data-prod-sort="valid_orders" onclick="window.UaeAnalytics.sortProducts('valid_orders')">Order Count</button>
                                            <button type="button" class="ag-btn justify-content-start" data-prod-sort="friction_pct" onclick="window.UaeAnalytics.sortProducts('friction_pct')">Cancel / Return %</button>
                                            <button type="button" class="ag-btn justify-content-start" data-prod-sort="rating" onclick="window.UaeAnalytics.sortProducts('rating')">Review Rating</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="ag-table-wrap">
                            <table class="ag-table">
                                <colgroup>
                                    <col style="width: 42%;">
                                    <col style="width: 15%;">
                                    <col style="width: 21%;">
                                    <col style="width: 11%;">
                                    <col style="width: 11%;">
                                </colgroup>
                                <thead>
                                    <tr>
                                        <th>Product</th>
                                        <th class="text-center">Sold</th>
                                        <th class="text-end">Revenue</th>
                                        <th class="text-center">Canc/Ret</th>
                                        <th class="text-end">Pairs</th>
                                    </tr>
                                </thead>
                                <tbody id="uaeProductsTbody">${renderProductsRowsHtml()}</tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="card ag-card h-100">
                        <div class="ag-card-header">
                            <h2 class="ag-card-title">Top Co-Purchased Pairs</h2>
                        </div>
                        <div class="card-body p-3 ag-table-wrap" style="max-height: 470px;">
                            ${bundles.length === 0 ? '<div class="ag-muted fs-8">No multi-product pairs in range.</div>' : ''}
                            <div class="d-flex flex-column gap-2">
                                ${bundles.map((b, idx) => `
                                    <div class="ag-def-box">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <span class="ag-mono ag-accent fs-9 fw-semibold">#${idx + 1} · ${b.co_orders} co-orders</span>
                                            <span class="ag-mono ag-emerald fw-semibold fs-8">${escHtml(b.pair_revenue_formatted)}</span>
                                        </div>
                                        <div class="text-white fw-medium fs-8 text-truncate" title="${escHtml(b.product_a)}">${escHtml(b.product_a)}</div>
                                        <div class="ag-muted fs-9 text-truncate" title="${escHtml(b.product_b)}">+ ${escHtml(b.product_b)}</div>
                                    </div>
                                `).join('')}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        `;
    };

    // =========================================================================
    //  UNIT 4: COUPONS, DISCOUNTS & CAMPAIGN TIMELINE (6-COLUMN ZERO-SCROLL)
    // =========================================================================
    const campState = {
        lifetime: [],
        period: [],
        scope: 'lifetime',
        typeFilter: 'all',
        includeSamples: false,
        sort: 'net_revenue',
        search: ''
    };

    function resolvePromoTypeBadgeHtml(promoType, label) {
        if (promoType === 'bogo') return `<span class="ret-badge ret-badge-completed">${escHtml(label)}</span>`;
        if (promoType === 'foc') return `<span class="ret-badge ret-badge-processing">${escHtml(label)}</span>`;
        if (promoType === 'coupon') return `<span class="ret-badge ret-badge-cancelled">${escHtml(label)}</span>`;
        if (promoType === 'sample') return `<span class="ret-badge ret-badge-neutral">${escHtml(label)}</span>`;
        return `<span class="ret-badge ret-badge-returned">${escHtml(label)}</span>`;
    }

    function getFilteredCampaignRows() {
        const src = campState.scope === 'period' ? campState.period : campState.lifetime;
        let rows = (src || []).slice();

        if (!campState.includeSamples) {
            rows = rows.filter(r => !r.is_sample);
        }
        if (campState.typeFilter === 'sale') {
            rows = rows.filter(r => r.promo_type === 'sale');
        } else if (campState.typeFilter === 'gift') {
            rows = rows.filter(r => r.promo_type === 'bogo' || r.promo_type === 'foc');
        } else if (campState.typeFilter === 'coupon') {
            rows = rows.filter(r => r.promo_type === 'coupon');
        }

        const q = campState.search.trim().toLowerCase();
        if (q !== '') {
            rows = rows.filter(r =>
                (r.display_name && r.display_name.toLowerCase().includes(q)) ||
                (r.campaign && r.campaign.toLowerCase().includes(q)) ||
                (r.promo_type_label && r.promo_type_label.toLowerCase().includes(q)) ||
                (r.start_date && r.start_date.includes(q)) ||
                (r.end_date && r.end_date.includes(q))
            );
        }

        rows.sort((a, b) => {
            if (campState.sort === 'orders_per_day') return (b.orders_per_day - a.orders_per_day) || (b.valid_orders - a.valid_orders);
            if (campState.sort === 'valid_orders') return (b.valid_orders - a.valid_orders) || (b.net_revenue - a.net_revenue);
            if (campState.sort === 'recent') return (b.last_ts - a.last_ts) || (b.net_revenue - a.net_revenue);
            if (campState.sort === 'aov') return (b.aov - a.aov) || (b.net_revenue - a.net_revenue);
            return (b.net_revenue - a.net_revenue) || (b.valid_orders - a.valid_orders);
        });

        return rows;
    }

    function renderCampaignsRowsHtml() {
        const rows = getFilteredCampaignRows();
        const cntEl = document.getElementById('uaeCampaignsCountMeta');
        if (cntEl) {
            cntEl.innerText = `${rows.length} promotion${rows.length === 1 ? '' : 's'}`;
        }
        if (rows.length === 0) {
            return `<tr><td colspan="6" class="text-center py-4 ag-muted">No tagged campaigns matched this filter.</td></tr>`;
        }

        return rows.map(r => {
            const unitsSummary = (r.paid_units > 0 && r.gift_units > 0)
                ? `${r.paid_units.toLocaleString()} paid · ${r.gift_units.toLocaleString()} free`
                : (r.gift_units > 0 ? `${r.gift_units.toLocaleString()} free units` : `${r.paid_units.toLocaleString()} paid units`);
            const dateDisplay = (r.start_date === r.end_date)
                ? escHtml(r.start_date)
                : `${escHtml(r.start_date)} &rarr; ${escHtml(r.end_date)}`;
            const showRawSub = r.campaign && r.display_name && r.campaign.toLowerCase() !== r.display_name.toLowerCase();

            return `
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-1 flex-wrap">
                            <span class="ag-cell-title" title="${escHtml(r.display_name)}">${escHtml(r.display_name)}</span>
                            ${resolvePromoTypeBadgeHtml(r.promo_type, r.promo_type_label)}
                        </div>
                        ${showRawSub ? `<div class="ag-cell-sub ag-mono" title="${escHtml(r.campaign)}">${escHtml(r.campaign)}</div>` : ''}
                    </td>
                    <td class="ag-mono">
                        <div class="text-white fs-9">${dateDisplay}</div>
                        <div class="ag-cell-sub">${r.active_days} active day${r.active_days === 1 ? '' : 's'}</div>
                    </td>
                    <td class="text-center ag-mono">
                        <div class="fw-semibold text-white">${r.valid_orders.toLocaleString()}</div>
                        <div class="ag-cell-sub ag-accent">${r.orders_per_day}/day</div>
                    </td>
                    <td class="text-center ag-mono">
                        <div class="text-white fs-9">${escHtml(unitsSummary)}</div>
                        <div class="ag-cell-sub ag-amber" title="Line discount or free gift retail value">${escHtml(r.discount_value_formatted)}</div>
                    </td>
                    <td class="text-end ag-mono">
                        <div class="fw-semibold ag-emerald">${escHtml(r.net_revenue_formatted)}</div>
                        <div class="ag-cell-sub" title="Gross product revenue excluding VAT and fees">Gross: ${escHtml(r.gross_revenue_formatted)}</div>
                    </td>
                    <td class="text-end ag-mono">
                        <div class="text-white fw-medium">${escHtml(r.aov_formatted)}</div>
                        <div class="ag-cell-sub">${r.non_valid_orders.toLocaleString()} canc/fail</div>
                    </td>
                </tr>
            `;
        }).join('');
    }

    engine.renderers['coupons'] = function (res, container) {
        const d = res?.data || {};
        const k = d.kpis || {};
        const coupons = d.coupons || [];
        campState.lifetime = d.campaigns_lifetime || [];
        campState.period = d.campaigns_period || [];

        container.innerHTML = `
            <div class="row g-2 mb-3">
                <div class="col-xl-3 col-sm-6">
                    <div class="card ag-card ag-kpi h-100" tabindex="0">
                        <div>
                            <div class="ag-kpi-label"><span>Discounted Orders</span>${svgInfo}</div>
                            <div class="ag-kpi-val">${k.coupon_order_share_pct || 0}%</div>
                        </div>
                        <div class="ag-kpi-sub"><strong>${escHtml(k.coupon_orders_formatted || '0')}</strong> orders (${escHtml(k.coupon_code_orders_formatted || '0')} code · ${escHtml(k.item_promo_orders_formatted || '0')} promo)</div>
                        <div class="ag-popover">
                            <div class="ag-pop-block">
                                <div class="ag-pop-title">Discounted Order Share (${k.coupon_order_share_pct || 0}%)</div>
                                <code class="ag-pop-eq">(${escHtml(k.coupon_orders_formatted)} &divide; ${escHtml(k.total_valid_orders_formatted)}) &times; 100</code>
                                <div class="ag-pop-note">Coupon code share alone: ${k.coupon_code_share_pct || 0}% (${escHtml(k.coupon_code_orders_formatted || '0')} valid orders).</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-3 col-sm-6">
                    <div class="card ag-card ag-kpi h-100" tabindex="0">
                        <div>
                            <div class="ag-kpi-label"><span>Total Discount Given</span>${svgInfo}</div>
                            <div class="ag-kpi-val">${escHtml(k.total_discount_given_formatted || '0.00 AED')}</div>
                        </div>
                        <div class="ag-kpi-sub">Codes: <strong>${escHtml(k.coupon_discount_given_formatted || '0.00 AED')}</strong> · Promos: <strong>${escHtml(k.item_promo_discount_given_formatted || '0.00 AED')}</strong></div>
                        <div class="ag-popover">
                            <div class="ag-pop-block">
                                <div class="ag-pop-title">Total Discount Given</div>
                                <code class="ag-pop-eq">COALESCE(NULLIF(o.discount_amount, 0), SUM(op.discount_amount))</code>
                                <div class="ag-pop-note">Sums line-item markdowns on paid items (is_gift = 0) when order-level discount_amount is 0.</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-3 col-sm-6">
                    <div class="card ag-card ag-kpi h-100" tabindex="0">
                        <div>
                            <div class="ag-kpi-label"><span>Coupon Net Revenue</span>${svgInfo}</div>
                            <div class="ag-kpi-val">${escHtml(k.coupon_net_revenue_formatted || '0.00 AED')}</div>
                        </div>
                        <div class="ag-kpi-sub"><strong>${k.coupon_revenue_share_pct || 0}%</strong> of net revenue (${escHtml(k.coupon_code_orders_formatted || '0')} uses)</div>
                        <div class="ag-popover align-end">
                            <div class="ag-pop-block">
                                <div class="ag-pop-title">Coupon Revenue Share (${k.coupon_revenue_share_pct || 0}%)</div>
                                <code class="ag-pop-eq">${escHtml(k.coupon_net_revenue_formatted)} &divide; ${escHtml(k.total_valid_revenue_formatted)}</code>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-3 col-sm-6">
                    <div class="card ag-card ag-kpi h-100" tabindex="0">
                        <div>
                            <div class="ag-kpi-label"><span>Coupon Basket AOV</span>${svgInfo}</div>
                            <div class="ag-kpi-val">${escHtml(k.coupon_aov_formatted || '0.00 AED')}</div>
                        </div>
                        <div class="ag-kpi-sub">No-coupon AOV: <strong>${escHtml(k.no_coupon_aov_formatted || '0.00 AED')}</strong></div>
                        <div class="ag-popover align-end">
                            <div class="ag-pop-block">
                                <div class="ag-pop-title">Coupon vs. No-Coupon AOV</div>
                                <code class="ag-pop-eq">Coupon = ${escHtml(k.coupon_net_revenue_formatted)} &divide; ${escHtml(k.coupon_code_orders_formatted)}<br>No-Coupon = ${escHtml(k.no_coupon_revenue_formatted)} &divide; ${escHtml(k.no_coupon_orders_formatted)}</code>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card ag-card mb-3">
                <div class="ag-card-header">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <h2 class="ag-card-title me-1">Promotion &amp; Campaign Timeline</h2>
                        <div class="ag-segmented">
                            <button type="button" class="ag-seg-btn ${campState.scope === 'lifetime' ? 'active' : ''}" data-camp-scope="lifetime" onclick="window.UaeAnalytics.setCampaignScope('lifetime')">All-Time History</button>
                            <button type="button" class="ag-seg-btn ${campState.scope === 'period' ? 'active' : ''}" data-camp-scope="period" onclick="window.UaeAnalytics.setCampaignScope('period')">In Date Range</button>
                        </div>
                        <div class="ag-segmented">
                            <button type="button" class="ag-seg-btn ${campState.typeFilter === 'all' ? 'active' : ''}" data-camp-type="all" onclick="window.UaeAnalytics.setCampaignType('all')">All</button>
                            <button type="button" class="ag-seg-btn ${campState.typeFilter === 'sale' ? 'active' : ''}" data-camp-type="sale" onclick="window.UaeAnalytics.setCampaignType('sale')">Sales</button>
                            <button type="button" class="ag-seg-btn ${campState.typeFilter === 'gift' ? 'active' : ''}" data-camp-type="gift" onclick="window.UaeAnalytics.setCampaignType('gift')">BOGO &amp; Gifts</button>
                            <button type="button" class="ag-seg-btn ${campState.typeFilter === 'coupon' ? 'active' : ''}" data-camp-type="coupon" onclick="window.UaeAnalytics.setCampaignType('coupon')">Coupons</button>
                        </div>
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <span class="ag-card-meta ag-mono" id="uaeCampaignsCountMeta">0 promotions</span>
                        <input type="text" class="ag-input" style="width: 175px;" placeholder="Filter campaign or date..." aria-label="Filter campaigns" value="${escHtml(campState.search)}" oninput="window.UaeAnalytics.filterCampaigns(this.value)">
                        <div class="ag-dropdown-wrap">
                            <button type="button" class="ag-btn" onclick="window.UaeAnalytics.toggleMenu(event, 'uaeCampSortMenu')">${svgFilter}<span>Sort &amp; Options</span></button>
                            <div class="ag-dropdown-menu" id="uaeCampSortMenu" style="width: 225px;" onclick="event.stopPropagation()">
                                <span class="ag-dropdown-label">Sort Promotions By</span>
                                <div class="d-flex flex-column gap-1 mb-2">
                                    <button type="button" class="ag-btn justify-content-start ${campState.sort === 'net_revenue' ? 'active' : ''}" data-camp-sort="net_revenue" onclick="window.UaeAnalytics.sortCampaigns('net_revenue')">Net Valid Revenue</button>
                                    <button type="button" class="ag-btn justify-content-start ${campState.sort === 'orders_per_day' ? 'active' : ''}" data-camp-sort="orders_per_day" onclick="window.UaeAnalytics.sortCampaigns('orders_per_day')">Orders / Day Velocity</button>
                                    <button type="button" class="ag-btn justify-content-start ${campState.sort === 'valid_orders' ? 'active' : ''}" data-camp-sort="valid_orders" onclick="window.UaeAnalytics.sortCampaigns('valid_orders')">Valid Orders Count</button>
                                    <button type="button" class="ag-btn justify-content-start ${campState.sort === 'recent' ? 'active' : ''}" data-camp-sort="recent" onclick="window.UaeAnalytics.sortCampaigns('recent')">Most Recent Active Date</button>
                                    <button type="button" class="ag-btn justify-content-start ${campState.sort === 'aov' ? 'active' : ''}" data-camp-sort="aov" onclick="window.UaeAnalytics.sortCampaigns('aov')">Basket AOV</button>
                                </div>
                                <span class="ag-dropdown-label pt-2" style="border-top: 1px solid var(--ag-border);">Auto-Samples</span>
                                <button type="button" class="ag-btn w-100 justify-content-between ${campState.includeSamples ? 'active' : ''}" id="uaeCampSamplesBtn" onclick="window.UaeAnalytics.toggleCampaignSamples()">
                                    <span>Include 3ML Samples</span>
                                    <span class="ag-mono fs-9" id="uaeCampSamplesState">${campState.includeSamples ? 'ON' : 'OFF'}</span>
                                </button>
                            </div>
                        </div>
                        <button type="button" class="ag-btn" onclick="window.UaeAnalytics.triggerExport('campaigns')">Export CSV</button>
                    </div>
                </div>
                <div class="ag-table-wrap">
                    <table class="ag-table">
                        <colgroup>
                            <col style="width: 28%;">
                            <col style="width: 19%;">
                            <col style="width: 13%;">
                            <col style="width: 13%;">
                            <col style="width: 15%;">
                            <col style="width: 12%;">
                        </colgroup>
                        <thead>
                            <tr>
                                <th>Campaign &amp; Type</th>
                                <th>Active Date Range</th>
                                <th class="text-center">Valid Orders</th>
                                <th class="text-center">Units &amp; Value</th>
                                <th class="text-end">Order Revenue</th>
                                <th class="text-end">Basket AOV</th>
                            </tr>
                        </thead>
                        <tbody id="uaeCampaignsTbody">${renderCampaignsRowsHtml()}</tbody>
                    </table>
                </div>
            </div>

            <div class="card ag-card">
                <div class="ag-card-header">
                    <h2 class="ag-card-title">Coupon Code Performance</h2>
                    <span class="ag-card-meta ag-mono">${coupons.length} active codes</span>
                </div>
                <div class="ag-table-wrap">
                    <table class="ag-table">
                        <colgroup>
                            <col style="width: 32%;">
                            <col style="width: 12%;">
                            <col style="width: 13%;">
                            <col style="width: 14%;">
                            <col style="width: 16%;">
                            <col style="width: 13%;">
                        </colgroup>
                        <thead>
                            <tr>
                                <th>Coupon &amp; Promotion Rule</th>
                                <th class="text-center">Valid Uses</th>
                                <th class="text-center">Canc / Unpaid</th>
                                <th class="text-end">Discount</th>
                                <th class="text-end">Net Revenue</th>
                                <th class="text-end">Coupon AOV</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${coupons.length === 0 ? `<tr><td colspan="6" class="text-center py-4 ag-muted">No coupon codes redeemed in this period.</td></tr>` : ''}
                            ${coupons.map(c => `
                                <tr>
                                    <td>
                                        <div class="ag-cell-title ag-mono ag-accent">${escHtml(c.code)}</div>
                                        <div class="ag-cell-sub" title="${escHtml(c.rule_label)}">${escHtml(c.rule_label)} · ${c.effective_discount_pct}% eff.</div>
                                    </td>
                                    <td class="text-center ag-mono fw-semibold text-white">${c.valid_orders.toLocaleString()}</td>
                                    <td class="text-center ag-mono ag-muted">${c.non_valid_orders.toLocaleString()}</td>
                                    <td class="text-end ag-mono ag-amber">${escHtml(c.discount_given_formatted)}</td>
                                    <td class="text-end ag-mono fw-semibold ag-emerald">${escHtml(c.net_revenue_formatted)}</td>
                                    <td class="text-end ag-mono text-white">${escHtml(c.aov_formatted)}</td>
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>
                </div>
            </div>
        `;
    };

    // =========================================================================
    //  UNIT 5: CUSTOMER RETENTION & UNIVERSAL SEARCH (6-COLUMN ZERO-SCROLL)
    // =========================================================================
    const retentionState = {
        scope: 'lifetime',
        minOrders: 2,
        activityFilter: 'all',
        paymentFilter: 'all',
        sortBy: 'ltv_spend',
        tableFilter: '',
        showDefinitions: false,
        lastPayload: null,
        searchQuery: '',
        searchResults: null,
        searchLoading: false,
        searchTimer: null,
        modalOrdersCache: null,
        modalFilter: 'all'
    };

    function resolveTierBadgeHtml(tier, validOrders) {
        const t = String(tier || '');
        if (t.includes('VIP') || validOrders >= 5) return `<span class="ret-badge ret-badge-completed">${escHtml(t || 'VIP 5+')}</span>`;
        if (t.includes('Inactive')) return `<span class="ret-badge ret-badge-cancelled">${escHtml(t)}</span>`;
        if (t.includes('Loyal') || validOrders >= 3) return `<span class="ret-badge ret-badge-processing">${escHtml(t || 'Loyal 3-4')}</span>`;
        return `<span class="ret-badge ret-badge-neutral">${escHtml(t || 'Repeat 2')}</span>`;
    }

    function getRetentionActiveFilterCount() {
        let cnt = 0;
        if (retentionState.minOrders !== 2) cnt++;
        if (retentionState.activityFilter !== 'all') cnt++;
        if (retentionState.paymentFilter !== 'all') cnt++;
        if (retentionState.sortBy !== 'ltv_spend') cnt++;
        return cnt;
    }

    function renderUniversalSearchHtml() {
        const box = document.getElementById('universalCustomerSearchResults');
        if (!box) return;
        if (retentionState.searchLoading) {
            box.innerHTML = `<div class="py-3 text-center ag-muted fs-8">Searching customer records...</div>`;
            return;
        }
        if (retentionState.searchResults === null) {
            box.innerHTML = '';
            return;
        }
        const list = retentionState.searchResults || [];
        if (list.length === 0) {
            box.innerHTML = `<div class="p-3 mt-2 rounded ag-def-box text-center ag-muted fs-8">No customer matched "<strong class="text-white">${escHtml(retentionState.searchQuery)}</strong>".</div>`;
            return;
        }
        box.innerHTML = `
            <div class="mt-2 rounded overflow-hidden" style="border: 1px solid var(--ag-border-strong); background: var(--ag-bg);">
                <div class="d-flex align-items-center justify-content-between px-3 py-2" style="border-bottom: 1px solid var(--ag-border);">
                    <span class="fs-9 fw-semibold text-white">${list.length} matching customer${list.length === 1 ? '' : 's'}</span>
                    <button type="button" class="ag-btn py-0 px-2" onclick="window.UaeRetention.clearSearch()">Clear</button>
                </div>
                <div class="ag-table-wrap" style="max-height: 260px;">
                    <table class="ag-table">
                        <colgroup>
                            <col style="width: 38%;">
                            <col style="width: 13%;">
                            <col style="width: 18%;">
                            <col style="width: 19%;">
                            <col style="width: 12%;">
                        </colgroup>
                        <thead>
                            <tr>
                                <th>Customer</th>
                                <th class="text-center">Valid</th>
                                <th class="text-end">LTV / AOV</th>
                                <th>Latest Order</th>
                                <th class="text-end">History</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${list.map(c => {
                                const bHtml = c.valid_orders >= 2
                                    ? `<span class="ret-badge ret-badge-completed ms-1">${c.valid_orders}x</span>`
                                    : (c.valid_orders === 1 ? `<span class="ret-badge ret-badge-neutral ms-1">1x</span>` : `<span class="ret-badge ret-badge-failed ms-1">0</span>`);
                                return `
                                    <tr>
                                        <td>
                                            <div class="ag-cell-title" title="${escHtml(c.name)}">${escHtml(c.name)} ${bHtml}</div>
                                            <div class="ag-cell-sub ag-mono">${escHtml(c.phone)} · ${escHtml(c.city)}</div>
                                        </td>
                                        <td class="text-center ag-mono fw-semibold text-white">${c.valid_orders}</td>
                                        <td class="text-end ag-mono">
                                            <div class="fw-semibold text-white">${escHtml(c.ltv_spend_formatted)}</div>
                                            <div class="ag-cell-sub">${escHtml(c.aov_formatted)} avg</div>
                                        </td>
                                        <td class="ag-mono">
                                            <div class="text-white fs-9">${escHtml(c.last_order_date)}</div>
                                            <div class="ag-cell-sub">${escHtml(c.last_order_code || '')}</div>
                                        </td>
                                        <td class="text-end">
                                            <button type="button" class="ag-btn" onclick="window.UaeAnalytics.openCustomerOrders('${escHtml(c.customer_key)}')">View (${c.total_records})</button>
                                        </td>
                                    </tr>
                                `;
                            }).join('')}
                        </tbody>
                    </table>
                </div>
            </div>
        `;
    }

    function renderRepeatCustomersRowsHtml() {
        const d = retentionState.lastPayload;
        if (!d) return '';
        const isPeriod = d.scope === 'period';
        let rows = (d.top_customers || []).slice();

        if (retentionState.activityFilter === 'active') rows = rows.filter(r => r.days_since_last === null || r.days_since_last <= 120);
        if (retentionState.activityFilter === 'inactive') rows = rows.filter(r => r.days_since_last !== null && r.days_since_last > 120);

        if (retentionState.paymentFilter !== 'all') {
            rows = rows.filter(r => {
                const p = String(r.preferred_payment || '').toLowerCase();
                if (retentionState.paymentFilter === 'cod') return p.includes('cod') || p.includes('cash');
                if (retentionState.paymentFilter === 'tabby') return p.includes('tabby');
                if (retentionState.paymentFilter === 'tamara') return p.includes('tamara');
                if (retentionState.paymentFilter === 'card') return p.includes('card') || p.includes('paytabs') || p.includes('payfort') || p.includes('apple');
                return true;
            });
        }

        const q = retentionState.tableFilter.trim().toLowerCase();
        if (q !== '') {
            rows = rows.filter(r =>
                (r.name && r.name.toLowerCase().includes(q)) ||
                (r.phone && r.phone.toLowerCase().includes(q)) ||
                (r.email && r.email.toLowerCase().includes(q)) ||
                (r.city && r.city.toLowerCase().includes(q))
            );
        }

        rows.sort((a, b) => {
            if (retentionState.sortBy === 'lifetime_orders') return (b.lifetime_orders - a.lifetime_orders) || (b.ltv_spend - a.ltv_spend);
            if (retentionState.sortBy === 'aov') return (b.aov - a.aov) || (b.ltv_spend - a.ltv_spend);
            if (retentionState.sortBy === 'last_order_date') return String(b.last_order_date).localeCompare(String(a.last_order_date));
            return (b.ltv_spend - a.ltv_spend) || (b.lifetime_orders - a.lifetime_orders);
        });

        const badge = document.getElementById('retVisibleRowsBadge');
        if (badge) badge.innerText = `${rows.length} shown`;

        if (rows.length === 0) {
            return `<tr><td colspan="6" class="text-center py-4 ag-muted">No repeat customers matched the active filters.</td></tr>`;
        }

        return rows.map((r, i) => {
            const notes = [];
            if (r.cancelled_orders > 0) notes.push(`${r.cancelled_orders} canc`);
            if (r.returned_orders > 0) notes.push(`${r.returned_orders} ret`);
            return `
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <span class="ag-cell-title" title="${escHtml(r.name)}"><span class="ag-mono ag-muted me-1">${i + 1}.</span>${escHtml(r.name)}</span>
                            ${resolveTierBadgeHtml(r.tier, r.lifetime_orders)}
                        </div>
                        <div class="ag-cell-sub ag-mono">${escHtml(r.phone)} · ${escHtml(r.city)}</div>
                    </td>
                    <td class="text-center ag-mono">
                        <div class="fw-semibold text-white">${r.lifetime_orders}</div>
                        ${isPeriod ? `<div class="ag-cell-sub ag-accent">${r.period_orders} in range</div>` : (notes.length > 0 ? `<div class="ag-cell-sub">${escHtml(notes.join(', '))}</div>` : '')}
                    </td>
                    <td class="text-end ag-mono">
                        <div class="fw-semibold ag-emerald">${escHtml(r.ltv_spend_formatted)}</div>
                        ${isPeriod ? `<div class="ag-cell-sub">${escHtml(r.period_spend_formatted)}</div>` : ''}
                    </td>
                    <td class="text-end ag-mono text-white">${escHtml(r.aov_formatted)}</td>
                    <td class="ag-mono">
                        <div class="text-white fs-9">${escHtml(r.last_order_date)} · <span class="ag-muted">${escHtml(shortPaymentLabel(r.preferred_payment))}</span></div>
                        <div class="ag-cell-sub">${r.avg_cycle_days !== null ? `~${r.avg_cycle_days}d cycle` : ''}${r.days_since_last !== null ? ` · ${r.days_since_last}d ago` : ''}</div>
                    </td>
                    <td class="text-end">
                        <button type="button" class="ag-btn" onclick="window.UaeAnalytics.openCustomerOrders('${escHtml(r.customer_key)}')">View</button>
                    </td>
                </tr>
            `;
        }).join('');
    }

    engine.renderers['customer-retention'] = function (res, container) {
        const d = res?.data || {};
        retentionState.lastPayload = d;
        const k = d.kpis || {};
        const trend = d.trend || {};
        const freq = d.frequency_buckets || [];
        const repPayments = d.repeat_payment_methods || [];
        const isLifetime = d.scope === 'lifetime';
        const activeFilters = getRetentionActiveFilterCount();

        container.innerHTML = `
            <div class="card ag-card mb-3">
                <div class="card-body p-2 px-3">
                    <div class="row g-2 align-items-center">
                        <div class="col-xl-6 col-lg-7">
                            <div class="d-flex gap-2">
                                <input type="text" id="universalCustomerSearchInput" class="ag-input flex-grow-1" placeholder="Search any customer by name, phone (05... / 9715...), email, or order #..." aria-label="Search customer" value="${escHtml(retentionState.searchQuery)}" oninput="window.UaeRetention.onSearchInput(this.value)" onkeydown="if(event.key==='Enter'){event.preventDefault();window.UaeRetention.runSearch();}">
                                <button class="ag-btn ag-btn-primary" type="button" onclick="window.UaeRetention.runSearch()">Search</button>
                            </div>
                        </div>
                        <div class="col-xl-6 col-lg-5 d-flex flex-wrap align-items-center justify-content-lg-end gap-2">
                            <div class="ag-segmented">
                                <button type="button" class="ag-seg-btn ${isLifetime ? 'active' : ''}" onclick="window.UaeRetention.setScope('lifetime')">Lifetime</button>
                                <button type="button" class="ag-seg-btn ${!isLifetime ? 'active' : ''}" onclick="window.UaeRetention.setScope('period')">Selected Dates</button>
                            </div>
                            <button type="button" class="ag-btn" onclick="window.UaeRetention.toggleDefs()"><span id="uaeDefsBtnTxt">${retentionState.showDefinitions ? 'Hide Guide' : 'Metric Guide'}</span></button>
                            <button type="button" class="ag-btn" onclick="window.UaeAnalytics.triggerExport('customer_retention')">Export CSV</button>
                        </div>
                    </div>
                    <div id="universalCustomerSearchResults"></div>
                </div>
            </div>

            <div id="uaeDefsPanel" class="card ag-card mb-3" style="display: ${retentionState.showDefinitions ? 'block' : 'none'};">
                <div class="card-body p-3">
                    <div class="ag-defs-grid">
                        <div class="ag-def-box"><div class="ag-def-term">Valid Order</div><p class="ag-def-desc">Delivered, completed, shipped, packed, or paid order. Excludes cancelled, returned, and unpaid attempts.</p></div>
                        <div class="ag-def-box"><div class="ag-def-term">Customer Tiers</div><p class="ag-def-desc">Repeat (2 valid orders), Loyal (3–4), VIP (5+), Inactive (&gt;120 days since last order).</p></div>
                        <div class="ag-def-box"><div class="ag-def-term">Total Spend (LTV)</div><p class="ag-def-desc">Cumulative AED spent by a customer across all valid orders.</p></div>
                        <div class="ag-def-box"><div class="ag-def-term">Avg. Order (AOV)</div><p class="ag-def-desc">Total Valid Spend &divide; Valid Orders for that customer or segment.</p></div>
                    </div>
                </div>
            </div>

            <div class="row g-2 mb-3">
                <div class="col-xl-3 col-sm-6">
                    <div class="card ag-card ag-kpi h-100" tabindex="0">
                        <div>
                            <div class="ag-kpi-label"><span>Repeat Customer Rate</span>${svgInfo}</div>
                            <div class="ag-kpi-val">${k.repeat_rate_pct || 0}%</div>
                        </div>
                        <div class="ag-kpi-sub"><strong>${k.repeat_buyers_formatted || 0}</strong> of ${k.total_buyers_formatted || 0} buyers (${k.repeat_order_share_pct || 0}% of orders)</div>
                        <div class="ag-popover">
                            <div class="ag-pop-block">
                                <div class="ag-pop-title">Repeat Customer Rate (${k.repeat_rate_pct || 0}%)</div>
                                <code class="ag-pop-eq">(${k.repeat_buyers_formatted || 0} &divide; ${k.total_buyers_formatted || 0}) &times; 100</code>
                            </div>
                            <div class="ag-pop-block">
                                <div class="ag-pop-title">Repeat Order Share (${k.repeat_order_share_pct || 0}%)</div>
                                <code class="ag-pop-eq">(${k.repeat_buyer_orders_formatted || 0} &divide; ${k.total_valid_orders_formatted || 0}) &times; 100</code>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-3 col-sm-6">
                    <div class="card ag-card ag-kpi h-100" tabindex="0">
                        <div>
                            <div class="ag-kpi-label"><span>Repeat Buyer Revenue</span>${svgInfo}</div>
                            <div class="ag-kpi-val">${escHtml(k.repeat_revenue_formatted || '0.00 AED')}</div>
                        </div>
                        <div class="ag-kpi-sub"><strong>${k.repeat_revenue_share_pct || 0}%</strong> of revenue · AOV <strong>${escHtml(k.repeat_aov_formatted || '0 AED')}</strong></div>
                        <div class="ag-popover">
                            <div class="ag-pop-block">
                                <div class="ag-pop-title">Repeat Revenue Share (${k.repeat_revenue_share_pct || 0}%)</div>
                                <code class="ag-pop-eq">${escHtml(k.repeat_revenue_formatted)} &divide; ${escHtml(k.total_revenue_formatted)}</code>
                                <div class="ag-pop-note">1st-time buyer AOV: ${escHtml(k.first_time_aov_formatted || '0 AED')}.</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-3 col-sm-6">
                    <div class="card ag-card ag-kpi h-100" tabindex="0">
                        <div>
                            <div class="ag-kpi-label"><span>Repeat Buyer Avg. LTV</span>${svgInfo}</div>
                            <div class="ag-kpi-val">${escHtml(k.repeat_avg_ltv_formatted || '0.00 AED')}</div>
                        </div>
                        <div class="ag-kpi-sub">Store LTV: <strong>${escHtml(k.store_avg_ltv_formatted || '0 AED')}</strong> · Cycle: <strong>~${k.avg_repurchase_days || 0}d</strong></div>
                        <div class="ag-popover align-end">
                            <div class="ag-pop-block">
                                <div class="ag-pop-title">Repeat Avg. LTV (${escHtml(k.repeat_avg_ltv_formatted)})</div>
                                <code class="ag-pop-eq">${escHtml(k.repeat_revenue_formatted)} &divide; ${k.repeat_buyers_formatted} buyers</code>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-3 col-sm-6">
                    <div class="card ag-card ag-kpi h-100" tabindex="0">
                        <div>
                            <div class="ag-kpi-label"><span>Loyal &amp; VIP Buyers (3+)</span>${svgInfo}</div>
                            <div class="ag-kpi-val">${k.vip_buyers_formatted || 0}</div>
                        </div>
                        <div class="ag-kpi-sub"><strong>${k.vip_revenue_share_pct || 0}%</strong> of revenue · Top: <strong>${k.max_orders_single_buyer || 0} orders</strong></div>
                        <div class="ag-popover align-end">
                            <div class="ag-pop-block">
                                <div class="ag-pop-title">3+ Order Revenue Share</div>
                                <code class="ag-pop-eq">${escHtml(k.vip_revenue_formatted)} &divide; ${escHtml(k.total_revenue_formatted)} = ${k.vip_revenue_share_pct}%</code>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-lg-7">
                    <div class="card ag-card h-100">
                        <div class="ag-card-header">
                            <h2 class="ag-card-title">First-Time vs. Repeat Orders <span class="ag-card-meta fw-normal">(${escHtml(trend.granularity || 'monthly')})</span></h2>
                            <span class="ag-card-meta ag-mono">${escHtml(k.total_valid_orders_formatted || '0')} orders</span>
                        </div>
                        <div class="card-body p-3">
                            <div style="position: relative; height: 235px; width: 100%;"><canvas id="uaeRetentionTrendCanvas"></canvas></div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-5">
                    <div class="card ag-card h-100">
                        <div class="ag-card-header"><h2 class="ag-card-title">Purchase Frequency &amp; Gateways</h2></div>
                        <div class="card-body p-3 d-flex flex-column justify-content-between gap-2">
                            <div class="d-flex flex-column gap-2">
                                ${freq.map(fb => `
                                    <div>
                                        <div class="d-flex justify-content-between fs-9 mb-1">
                                            <span class="text-white fw-medium">${escHtml(fb.label)}</span>
                                            <span class="ag-mono ag-muted"><strong class="text-white">${fb.buyers.toLocaleString()}</strong> (${fb.buyer_pct}%) · ${fb.revenue_pct}% rev</span>
                                        </div>
                                        <div class="ag-bar-track"><div class="ag-bar-fill" style="width:${Math.max(fb.buyer_pct, 2)}%;background:var(--ag-accent);"></div></div>
                                    </div>
                                `).join('')}
                            </div>
                            <div class="pt-2" style="border-top: 1px solid var(--ag-border);">
                                <div class="ag-dropdown-label mb-1">Repeat Buyer Gateways</div>
                                <div class="d-flex flex-wrap gap-1">
                                    ${repPayments.slice(0, 5).map(pm => `<span class="ret-badge ret-badge-neutral ag-mono">${escHtml(shortPaymentLabel(pm.name))} ${pm.percentage}%</span>`).join('')}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card ag-card">
                <div class="ag-card-header">
                    <div class="d-flex align-items-baseline gap-2">
                        <h2 class="ag-card-title">Top Repeat Customers</h2>
                        <span class="ag-card-meta ag-mono" id="retVisibleRowsBadge">${(d.top_customers || []).length} shown</span>
                        <span class="ag-card-meta">of ${(d.total_matching_repeat_customers || 0).toLocaleString()}</span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <input type="text" id="retLeaderboardSearchInput" class="ag-input" style="width: 185px;" placeholder="Filter name, phone, Emirate..." aria-label="Filter repeat customers" value="${escHtml(retentionState.tableFilter)}" oninput="window.UaeRetention.filterTable(this.value)">
                        <div class="ag-dropdown-wrap">
                            <button type="button" class="ag-btn" onclick="window.UaeAnalytics.toggleMenu(event, 'uaeRetFilterMenu')">
                                ${svgFilter}<span>Filter &amp; Sort</span>
                                <span id="uaeRetFilterBadge" class="ag-mono px-1 rounded" style="display:${activeFilters > 0 ? 'inline-block' : 'none'};background:var(--ag-accent);color:#fff;font-size:0.65rem;">${activeFilters}</span>
                            </button>
                            <div class="ag-dropdown-menu" id="uaeRetFilterMenu" onclick="event.stopPropagation()">
                                <div class="mb-2">
                                    <span class="ag-dropdown-label">Minimum Valid Orders</span>
                                    <div class="d-flex flex-wrap gap-1">
                                        <button type="button" class="ag-btn ${d.min_orders === 2 ? 'active' : ''}" onclick="window.UaeRetention.setMinOrders(2)">2+ All</button>
                                        <button type="button" class="ag-btn ${d.min_orders === 3 ? 'active' : ''}" onclick="window.UaeRetention.setMinOrders(3)">3+ Loyal</button>
                                        <button type="button" class="ag-btn ${d.min_orders === 5 ? 'active' : ''}" onclick="window.UaeRetention.setMinOrders(5)">5+ VIP</button>
                                    </div>
                                </div>
                                <div class="mb-2">
                                    <span class="ag-dropdown-label">Recency</span>
                                    <div class="d-flex flex-wrap gap-1">
                                        <button type="button" class="ag-btn ${retentionState.activityFilter === 'all' ? 'active' : ''}" data-uae-act="all" onclick="window.UaeRetention.setActivity('all')">All</button>
                                        <button type="button" class="ag-btn ${retentionState.activityFilter === 'active' ? 'active' : ''}" data-uae-act="active" onclick="window.UaeRetention.setActivity('active')">Active (&le;120d)</button>
                                        <button type="button" class="ag-btn ${retentionState.activityFilter === 'inactive' ? 'active' : ''}" data-uae-act="inactive" onclick="window.UaeRetention.setActivity('inactive')">Inactive (&gt;120d)</button>
                                    </div>
                                </div>
                                <div class="mb-2">
                                    <span class="ag-dropdown-label">Gateway</span>
                                    <div class="d-flex flex-wrap gap-1">
                                        <button type="button" class="ag-btn ${retentionState.paymentFilter === 'all' ? 'active' : ''}" data-uae-pay="all" onclick="window.UaeRetention.setPayment('all')">All</button>
                                        <button type="button" class="ag-btn ${retentionState.paymentFilter === 'cod' ? 'active' : ''}" data-uae-pay="cod" onclick="window.UaeRetention.setPayment('cod')">COD</button>
                                        <button type="button" class="ag-btn ${retentionState.paymentFilter === 'card' ? 'active' : ''}" data-uae-pay="card" onclick="window.UaeRetention.setPayment('card')">PayTabs</button>
                                        <button type="button" class="ag-btn ${retentionState.paymentFilter === 'tabby' ? 'active' : ''}" data-uae-pay="tabby" onclick="window.UaeRetention.setPayment('tabby')">Tabby</button>
                                        <button type="button" class="ag-btn ${retentionState.paymentFilter === 'tamara' ? 'active' : ''}" data-uae-pay="tamara" onclick="window.UaeRetention.setPayment('tamara')">Tamara</button>
                                    </div>
                                </div>
                                <div class="mb-2">
                                    <span class="ag-dropdown-label">Sort By</span>
                                    <div class="d-flex flex-wrap gap-1">
                                        <button type="button" class="ag-btn ${retentionState.sortBy === 'ltv_spend' ? 'active' : ''}" data-uae-sort="ltv_spend" onclick="window.UaeRetention.setSort('ltv_spend')">LTV Spend</button>
                                        <button type="button" class="ag-btn ${retentionState.sortBy === 'lifetime_orders' ? 'active' : ''}" data-uae-sort="lifetime_orders" onclick="window.UaeRetention.setSort('lifetime_orders')">Orders</button>
                                        <button type="button" class="ag-btn ${retentionState.sortBy === 'aov' ? 'active' : ''}" data-uae-sort="aov" onclick="window.UaeRetention.setSort('aov')">AOV</button>
                                        <button type="button" class="ag-btn ${retentionState.sortBy === 'last_order_date' ? 'active' : ''}" data-uae-sort="last_order_date" onclick="window.UaeRetention.setSort('last_order_date')">Recent</button>
                                    </div>
                                </div>
                                <div class="pt-2 d-flex justify-content-between align-items-center" style="border-top: 1px solid var(--ag-border);">
                                    <button type="button" class="ag-btn" onclick="window.UaeRetention.resetFilters()">Reset</button>
                                    <button type="button" class="ag-btn ag-btn-primary" onclick="document.getElementById('uaeRetFilterMenu').classList.remove('show')">Done</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="ag-table-wrap">
                    <table class="ag-table">
                        <colgroup>
                            <col style="width: 32%;">
                            <col style="width: 11%;">
                            <col style="width: 16%;">
                            <col style="width: 14%;">
                            <col style="width: 18%;">
                            <col style="width: 9%;">
                        </colgroup>
                        <thead>
                            <tr>
                                <th>Customer</th>
                                <th class="text-center">Orders</th>
                                <th class="text-end">LTV Spend</th>
                                <th class="text-end">Avg. Order</th>
                                <th>Last Order &amp; Cycle</th>
                                <th class="text-end">History</th>
                            </tr>
                        </thead>
                        <tbody id="uaeRepeatCustomersTbody">${renderRepeatCustomersRowsHtml()}</tbody>
                    </table>
                </div>
            </div>
        `;

        if (retentionState.searchResults !== null) renderUniversalSearchHtml();

        const rCanvas = document.getElementById('uaeRetentionTrendCanvas');
        if (rCanvas && (trend.labels || []).length > 0) {
            if (charts.retentionTrend) charts.retentionTrend.destroy();
            charts.retentionTrend = new Chart(rCanvas.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: trend.labels,
                    datasets: [
                        { label: 'Repeat Orders', data: trend.returning_orders || [], backgroundColor: 'rgba(16, 185, 129, 0.78)', borderRadius: 2, stack: 'ord' },
                        { label: 'First-Time Orders', data: trend.new_orders || [], backgroundColor: 'rgba(59, 130, 246, 0.42)', borderRadius: 2, stack: 'ord' }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: { labels: { color: '#cbd5e1', boxWidth: 10, font: { family: "'Fira Sans', sans-serif", size: 11 } } },
                        tooltip: {
                            callbacks: {
                                afterBody: function (items) {
                                    if (!items?.length) return '';
                                    const idx = items[0].dataIndex;
                                    return [
                                        'Repeat Rev: ' + ((trend.returning_revenue?.[idx]) || 0).toLocaleString() + ' AED',
                                        '1st-Time Rev: ' + ((trend.new_revenue?.[idx]) || 0).toLocaleString() + ' AED'
                                    ];
                                }
                            }
                        }
                    },
                    scales: {
                        x: { stacked: true, ticks: { color: '#94a3b8', font: { family: "'Fira Code', monospace", size: 10 } }, grid: { color: 'rgba(148,163,184,0.05)' } },
                        y: { stacked: true, beginAtZero: true, ticks: { color: '#94a3b8', font: { family: "'Fira Code', monospace", size: 10 } }, grid: { color: 'rgba(148,163,184,0.08)' } }
                    }
                }
            });
        }
    };

    // =========================================================================
    //  UNIT 6: FAILED PAYMENTS & RECENT ORDERS (6-COLUMN ZERO-SCROLL TABLE)
    // =========================================================================
    const auditState = { orders: [], filter: 'failed', search: '' };

    function renderAuditRowsHtml() {
        let rows = auditState.orders.slice();
        if (auditState.filter !== 'all') {
            rows = rows.filter(o => o.category === auditState.filter);
        }
        const q = auditState.search.trim().toLowerCase();
        if (q !== '') {
            rows = rows.filter(o =>
                (o.code && o.code.toLowerCase().includes(q)) ||
                (o.customer_name && o.customer_name.toLowerCase().includes(q)) ||
                (o.customer_phone && o.customer_phone.toLowerCase().includes(q)) ||
                (o.emirate && o.emirate.toLowerCase().includes(q)) ||
                (o.payment_channel && o.payment_channel.toLowerCase().includes(q)) ||
                (o.failure_reason && o.failure_reason.toLowerCase().includes(q))
            );
        }
        if (rows.length === 0) {
            return `<tr><td colspan="6" class="text-center py-4 ag-muted">No orders matched this filter in the selected period.</td></tr>`;
        }
        return rows.map(o => `
            <tr>
                <td class="ag-mono">
                    <a href="${escHtml(o.admin_url)}" target="_blank" class="ag-accent fw-semibold text-decoration-none">${escHtml(o.code)}${svgExt}</a>
                    <div class="ag-cell-sub">${escHtml(o.date_formatted)}</div>
                </td>
                <td>
                    <div class="ag-cell-title" title="${escHtml(o.customer_name)}">${escHtml(o.customer_name)}</div>
                    <div class="ag-cell-sub ag-mono">${escHtml(o.customer_phone)} · ${escHtml(o.emirate)}</div>
                </td>
                <td>
                    <div class="text-truncate fs-8" style="color: var(--ag-text-secondary);" title="${escHtml(o.items_summary)}">${escHtml(o.items_summary)}</div>
                </td>
                <td>
                    <div class="d-flex flex-wrap align-items-center gap-1">
                        <span class="text-white fs-9 fw-medium">${escHtml(shortPaymentLabel(o.payment_channel))}</span>
                        <span class="ret-badge ${resolvePaymentStatusBadgeClass(o.payment_status)}">${escHtml(o.payment_status)}</span>
                        <span class="ret-badge ${resolveOrderStatusBadgeClass(o.order_status, o.category)} text-uppercase">${escHtml(o.order_status)}</span>
                    </div>
                    ${o.failure_reason ? `<div class="ag-fail-reason" title="${escHtml(o.failure_reason)}">${escHtml(o.failure_reason)}</div>` : ''}
                </td>
                <td class="text-end ag-mono fw-semibold ${o.is_valid ? 'ag-emerald' : 'text-white'}">${escHtml(o.amount_formatted)}</td>
                <td class="text-end">
                    <button type="button" class="ag-btn" onclick="window.UaeAnalytics.openCustomerOrders('${escHtml(o.customer_key)}')">View</button>
                </td>
            </tr>
        `).join('');
    }

    engine.renderers['orders-audit'] = function (res, container) {
        const d = res?.data || {};
        const k = d.kpis || {};
        auditState.orders = d.orders || [];
        if (auditState.filter === 'failed' && auditState.orders.filter(o => o.category === 'failed').length === 0) {
            auditState.filter = 'all';
        }

        container.innerHTML = `
            <div class="row g-2 mb-3">
                <div class="col-xl-3 col-sm-6">
                    <div class="card ag-card ag-kpi h-100" tabindex="0">
                        <div>
                            <div class="ag-kpi-label"><span>Failed Gateway Checkouts</span>${svgInfo}</div>
                            <div class="ag-kpi-val">${escHtml(k.failed_count_formatted || '0')}</div>
                        </div>
                        <div class="ag-kpi-sub">Unpaid value: <strong>${escHtml(k.failed_value_formatted || '0.00 AED')}</strong></div>
                        <div class="ag-popover">
                            <div class="ag-pop-block">
                                <div class="ag-pop-title">Failed Payment Leads</div>
                                <code class="ag-pop-eq">payments.status = 'failed' (excludes trash test orders)</code>
                                <div class="ag-pop-note">Declined or abandoned Tabby, Tamara, or PayTabs checkouts.</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-3 col-sm-6">
                    <div class="card ag-card ag-kpi h-100" tabindex="0">
                        <div>
                            <div class="ag-kpi-label"><span>High-Value Failed (&ge;500 AED)</span>${svgInfo}</div>
                            <div class="ag-kpi-val">${escHtml(k.high_value_failed_count_formatted || '0')}</div>
                        </div>
                        <div class="ag-kpi-sub">Value: <strong>${escHtml(k.high_value_failed_value_formatted || '0.00 AED')}</strong></div>
                        <div class="ag-popover">
                            <div class="ag-pop-block">
                                <div class="ag-pop-title">Priority Recovery Baskets</div>
                                <code class="ag-pop-eq">Failed Checkouts WHERE amount &ge; 500 AED</code>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-3 col-sm-6">
                    <div class="card ag-card ag-kpi h-100" tabindex="0">
                        <div>
                            <div class="ag-kpi-label"><span>Cancelled Orders</span>${svgInfo}</div>
                            <div class="ag-kpi-val">${escHtml(k.cancelled_count_formatted || '0')}</div>
                        </div>
                        <div class="ag-kpi-sub">Value: <strong>${escHtml(k.cancelled_value_formatted || '0.00 AED')}</strong></div>
                        <div class="ag-popover align-end">
                            <div class="ag-pop-block">
                                <div class="ag-pop-title">Cancelled Orders</div>
                                <code class="ag-pop-eq">status = 'cancelled' AND payment != 'failed'</code>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-3 col-sm-6">
                    <div class="card ag-card ag-kpi h-100" tabindex="0">
                        <div>
                            <div class="ag-kpi-label"><span>Returned Orders</span>${svgInfo}</div>
                            <div class="ag-kpi-val">${escHtml(k.returned_count_formatted || '0')}</div>
                        </div>
                        <div class="ag-kpi-sub">Value: <strong>${escHtml(k.returned_value_formatted || '0.00 AED')}</strong></div>
                        <div class="ag-popover align-end">
                            <div class="ag-pop-block">
                                <div class="ag-pop-title">Returned Orders</div>
                                <code class="ag-pop-eq">COUNT(ec_orders) WHERE status = 'returned'</code>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card ag-card">
                <div class="ag-card-header">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <h2 class="ag-card-title me-1">Recent Orders &amp; Recovery Leads</h2>
                        <div class="ag-segmented">
                            <button type="button" class="ag-seg-btn ${auditState.filter === 'failed' ? 'active' : ''}" data-audit-cat="failed" onclick="window.UaeAnalytics.setAuditFilter('failed')">Failed</button>
                            <button type="button" class="ag-seg-btn ${auditState.filter === 'all' ? 'active' : ''}" data-audit-cat="all" onclick="window.UaeAnalytics.setAuditFilter('all')">All</button>
                            <button type="button" class="ag-seg-btn ${auditState.filter === 'valid' ? 'active' : ''}" data-audit-cat="valid" onclick="window.UaeAnalytics.setAuditFilter('valid')">Valid</button>
                            <button type="button" class="ag-seg-btn ${auditState.filter === 'cancelled' ? 'active' : ''}" data-audit-cat="cancelled" onclick="window.UaeAnalytics.setAuditFilter('cancelled')">Cancelled</button>
                            <button type="button" class="ag-seg-btn ${auditState.filter === 'returned' ? 'active' : ''}" data-audit-cat="returned" onclick="window.UaeAnalytics.setAuditFilter('returned')">Returned</button>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <input type="text" class="ag-input" style="width: 210px;" placeholder="Filter order #, phone, reason..." aria-label="Filter recent orders" oninput="window.UaeAnalytics.filterAudit(this.value)">
                        <button type="button" class="ag-btn" onclick="window.UaeAnalytics.triggerExport('failed_payments')">Export Failed</button>
                    </div>
                </div>
                <div class="ag-table-wrap">
                    <table class="ag-table">
                        <colgroup>
                            <col style="width: 14%;">
                            <col style="width: 20%;">
                            <col style="width: 20%;">
                            <col style="width: 28%;">
                            <col style="width: 11%;">
                            <col style="width: 7%;">
                        </colgroup>
                        <thead>
                            <tr>
                                <th>Order</th>
                                <th>Customer</th>
                                <th>Items</th>
                                <th>Payment, Status &amp; Failure Reason</th>
                                <th class="text-end">Amount</th>
                                <th class="text-end">History</th>
                            </tr>
                        </thead>
                        <tbody id="uaeAuditTbody">${renderAuditRowsHtml()}</tbody>
                    </table>
                </div>
            </div>
        `;
    };

    // =========================================================================
    //  MODALS (5-COLUMN ZERO-SCROLL ORDER HISTORY TABLE)
    // =========================================================================
    function renderCustomerOrdersModalBody() {
        const res = retentionState.modalOrdersCache;
        const bodyEl = document.getElementById('customerOrdersModalBody');
        if (!res || !bodyEl) return;
        const c = res.customer || {};
        const s = res.summary || {};
        let list = res.orders || [];
        if (retentionState.modalFilter === 'valid') list = list.filter(o => o.category === 'valid');
        if (retentionState.modalFilter === 'cancelled_returned') list = list.filter(o => o.category === 'cancelled' || o.category === 'returned');
        if (retentionState.modalFilter === 'failed') list = list.filter(o => o.category === 'failed');

        bodyEl.innerHTML = `
            <div class="row g-2 mb-3">
                <div class="col-md-3 col-6"><div class="ag-modal-stat"><div class="ag-dropdown-label mb-1">Total Spend (LTV)</div><div class="fw-bold text-white ag-mono" style="font-size:1.1rem;">${escHtml(s.ltv_spend_formatted)}</div><div class="ag-muted fs-9 mt-1">Valid orders spend</div></div></div>
                <div class="col-md-3 col-6"><div class="ag-modal-stat"><div class="ag-dropdown-label mb-1">Avg. Order (AOV)</div><div class="fw-bold text-white ag-mono" style="font-size:1.1rem;">${escHtml(s.aov_formatted)}</div><div class="ag-muted fs-9 mt-1">Prefers ${escHtml(shortPaymentLabel(s.preferred_payment))}</div></div></div>
                <div class="col-md-3 col-6"><div class="ag-modal-stat"><div class="ag-dropdown-label mb-1">Valid Orders</div><div class="fw-bold text-white ag-mono" style="font-size:1.1rem;">${s.valid_orders}</div><div class="ag-muted fs-9 mt-1">${s.avg_cycle_days !== null ? `~${s.avg_cycle_days}d avg cycle` : escHtml(s.first_order_date)}</div></div></div>
                <div class="col-md-3 col-6"><div class="ag-modal-stat"><div class="ag-dropdown-label mb-1">Excluded Records</div><div class="d-flex flex-wrap gap-1 my-1"><span class="ret-badge ret-badge-cancelled">${s.cancelled_orders} Canc</span><span class="ret-badge ret-badge-returned">${s.returned_orders} Ret</span><span class="ret-badge ret-badge-failed">${s.failed_attempts} Fail</span></div><div class="ag-muted fs-9">${escHtml(c.city)}</div></div></div>
            </div>
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2 pb-2" style="border-bottom: 1px solid var(--ag-border);">
                <div class="ag-segmented">
                    <button type="button" class="ag-seg-btn ${retentionState.modalFilter === 'all' ? 'active' : ''}" onclick="window.UaeRetention.setModalFilter('all')">All (${s.total_records})</button>
                    <button type="button" class="ag-seg-btn ${retentionState.modalFilter === 'valid' ? 'active' : ''}" onclick="window.UaeRetention.setModalFilter('valid')">Valid (${s.valid_orders})</button>
                    <button type="button" class="ag-seg-btn ${retentionState.modalFilter === 'cancelled_returned' ? 'active' : ''}" onclick="window.UaeRetention.setModalFilter('cancelled_returned')">Canc/Ret (${(s.cancelled_orders || 0) + (s.returned_orders || 0)})</button>
                    <button type="button" class="ag-seg-btn ${retentionState.modalFilter === 'failed' ? 'active' : ''}" onclick="window.UaeRetention.setModalFilter('failed')">Failed (${s.failed_attempts})</button>
                </div>
                <div class="ag-muted fs-9 ag-mono">${escHtml(c.phone)}${c.email && c.email !== '-' ? ' · ' + escHtml(c.email) : ''}</div>
            </div>
            ${list.length === 0 ? `<div class="text-center py-4 ag-muted fs-8">No orders in this category.</div>` : `
                <div class="ag-table-wrap" style="max-height: 410px;">
                    <table class="ag-table">
                        <colgroup>
                            <col style="width: 17%;">
                            <col style="width: 35%;">
                            <col style="width: 18%;">
                            <col style="width: 17%;">
                            <col style="width: 13%;">
                        </colgroup>
                        <thead>
                            <tr>
                                <th>Order &amp; Date</th>
                                <th>Items Purchased</th>
                                <th>Delivery</th>
                                <th>Payment &amp; Status</th>
                                <th class="text-end">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${list.map(ord => `
                                <tr>
                                    <td class="ag-mono">
                                        <a href="${escHtml(ord.admin_url)}" target="_blank" class="ag-accent fw-semibold text-decoration-none">${escHtml(ord.code)}${svgExt}</a>
                                        <div class="ag-cell-sub">${escHtml(ord.date_formatted)}</div>
                                        ${ord.coupon_code ? `<div class="mt-1"><span class="ret-badge ret-badge-cancelled">${escHtml(ord.coupon_code)}</span></div>` : ''}
                                    </td>
                                    <td>
                                        ${(ord.items || []).map(it => `<div class="text-truncate fs-9 mb-1" title="${escHtml(it.name)}"><span class="ag-accent ag-mono fw-semibold">${it.qty}x</span> <span class="text-white">${escHtml(it.name)}</span> ${it.is_gift ? '<span class="ret-badge ret-badge-neutral ms-1">Gift</span>' : `<span class="ag-muted ag-mono">(${escHtml(it.price_formatted)})</span>`}</div>`).join('') || '<span class="ag-muted fs-9">-</span>'}
                                    </td>
                                    <td>
                                        <div class="text-white fs-8">${escHtml(ord.city)}</div>
                                        <div class="ag-cell-sub" title="${escHtml(ord.shipping_address)}">${escHtml(ord.shipping_address)}</div>
                                    </td>
                                    <td>
                                        <div class="d-flex flex-wrap align-items-center gap-1">
                                            <span class="text-white fs-9">${escHtml(shortPaymentLabel(ord.payment_channel))}</span>
                                            <span class="ret-badge ${resolvePaymentStatusBadgeClass(ord.payment_status)}">${escHtml(ord.payment_status)}</span>
                                        </div>
                                        <div class="mt-1">
                                            <span class="ret-badge ${resolveOrderStatusBadgeClass(ord.order_status, ord.category)} text-uppercase">${escHtml(ord.order_status)}</span>
                                        </div>
                                        ${ord.failure_reason ? `<div class="ag-fail-reason" title="${escHtml(ord.failure_reason)}">${escHtml(ord.failure_reason)}</div>` : ''}
                                    </td>
                                    <td class="text-end ag-mono fw-semibold ${ord.is_valid_revenue ? 'ag-emerald' : 'ag-muted text-decoration-line-through'}">${escHtml(ord.amount_formatted)}</td>
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>
                </div>
            `}
        `;
    }

    window.UaeRetention = {
        setScope: function (sc) {
            if (retentionState.scope === sc) return;
            retentionState.scope = sc;
            engine.fetchUnit('customer-retention');
        },
        toggleDefs: function () {
            retentionState.showDefinitions = !retentionState.showDefinitions;
            const p = document.getElementById('uaeDefsPanel');
            const b = document.getElementById('uaeDefsBtnTxt');
            if (p) p.style.display = retentionState.showDefinitions ? 'block' : 'none';
            if (b) b.innerText = retentionState.showDefinitions ? 'Hide Guide' : 'Metric Guide';
        },
        setMinOrders: function (m) {
            if (retentionState.minOrders === m) return;
            retentionState.minOrders = m;
            engine.fetchUnit('customer-retention');
        },
        syncDropdownBadges: function () {
            const cnt = getRetentionActiveFilterCount();
            const b = document.getElementById('uaeRetFilterBadge');
            if (b) { b.style.display = cnt > 0 ? 'inline-block' : 'none'; b.innerText = String(cnt); }
            document.querySelectorAll('[data-uae-act]').forEach(el => el.classList.toggle('active', el.getAttribute('data-uae-act') === retentionState.activityFilter));
            document.querySelectorAll('[data-uae-pay]').forEach(el => el.classList.toggle('active', el.getAttribute('data-uae-pay') === retentionState.paymentFilter));
            document.querySelectorAll('[data-uae-sort]').forEach(el => el.classList.toggle('active', el.getAttribute('data-uae-sort') === retentionState.sortBy));
        },
        setActivity: function (v) { retentionState.activityFilter = v; this.syncDropdownBadges(); document.getElementById('uaeRepeatCustomersTbody').innerHTML = renderRepeatCustomersRowsHtml(); },
        setPayment: function (v) { retentionState.paymentFilter = v; this.syncDropdownBadges(); document.getElementById('uaeRepeatCustomersTbody').innerHTML = renderRepeatCustomersRowsHtml(); },
        setSort: function (v) { retentionState.sortBy = v; this.syncDropdownBadges(); document.getElementById('uaeRepeatCustomersTbody').innerHTML = renderRepeatCustomersRowsHtml(); },
        filterTable: function (v) { retentionState.tableFilter = v || ''; document.getElementById('uaeRepeatCustomersTbody').innerHTML = renderRepeatCustomersRowsHtml(); },
        resetFilters: function () {
            const refetch = retentionState.minOrders !== 2;
            retentionState.minOrders = 2; retentionState.activityFilter = 'all'; retentionState.paymentFilter = 'all'; retentionState.sortBy = 'ltv_spend'; retentionState.tableFilter = '';
            const inp = document.getElementById('retLeaderboardSearchInput'); if (inp) inp.value = '';
            if (refetch) engine.fetchUnit('customer-retention');
            else { this.syncDropdownBadges(); document.getElementById('uaeRepeatCustomersTbody').innerHTML = renderRepeatCustomersRowsHtml(); }
        },
        onSearchInput: function (val) {
            retentionState.searchQuery = val || '';
            clearTimeout(retentionState.searchTimer);
            if (retentionState.searchQuery.trim().length < 2) { retentionState.searchResults = null; retentionState.searchLoading = false; renderUniversalSearchHtml(); return; }
            retentionState.searchTimer = setTimeout(() => this.runSearch(), 300);
        },
        runSearch: function () {
            const inp = document.getElementById('universalCustomerSearchInput');
            const q = (inp ? inp.value : retentionState.searchQuery).trim();
            retentionState.searchQuery = q;
            if (q.length < 2) { retentionState.searchResults = null; renderUniversalSearchHtml(); return; }
            retentionState.searchLoading = true; renderUniversalSearchHtml();
            fetch(endpoints['customer-search'] + '?q=' + encodeURIComponent(q), { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
                .then(r => r.json())
                .then(res => { retentionState.searchLoading = false; retentionState.searchResults = res?.results || []; renderUniversalSearchHtml(); })
                .catch(() => { retentionState.searchLoading = false; retentionState.searchResults = []; renderUniversalSearchHtml(); });
        },
        clearSearch: function () {
            retentionState.searchQuery = ''; retentionState.searchResults = null;
            const inp = document.getElementById('universalCustomerSearchInput'); if (inp) inp.value = '';
            renderUniversalSearchHtml();
        },
        setModalFilter: function (f) { retentionState.modalFilter = f; renderCustomerOrdersModalBody(); }
    };

    window.UaeAnalytics = {
        reloadUnit: function (u) { engine.fetchUnit(u); },
        toggleMenu: function (ev, menuId) {
            if (ev) ev.stopPropagation();
            const m = document.getElementById(menuId);
            if (m) m.classList.toggle('show');
        },
        toggleExportMenu: function (ev) { this.toggleMenu(ev, 'uaeExportDropdownMenu'); },
        triggerExport: function (type) {
            document.getElementById('uaeExportDropdownMenu')?.classList.remove('show');
            const url = new URL(endpoints['export'], window.location.origin);
            url.searchParams.set('type', type);
            url.searchParams.set('start_date', document.getElementById('startDateInput')?.value || '');
            url.searchParams.set('end_date', document.getElementById('endDateInput')?.value || '');
            if (type === 'customer_retention') {
                url.searchParams.set('scope', retentionState.scope);
                url.searchParams.set('min_orders', String(retentionState.minOrders));
            }
            if (type === 'campaigns') {
                url.searchParams.set('scope', campState.scope);
                url.searchParams.set('include_samples', campState.includeSamples ? '1' : '0');
            }
            window.location.href = url.toString();
        },
        setCampaignScope: function (sc) {
            campState.scope = sc;
            document.querySelectorAll('[data-camp-scope]').forEach(b => b.classList.toggle('active', b.getAttribute('data-camp-scope') === sc));
            const tb = document.getElementById('uaeCampaignsTbody'); if (tb) tb.innerHTML = renderCampaignsRowsHtml();
        },
        setCampaignType: function (tp) {
            campState.typeFilter = tp;
            document.querySelectorAll('[data-camp-type]').forEach(b => b.classList.toggle('active', b.getAttribute('data-camp-type') === tp));
            const tb = document.getElementById('uaeCampaignsTbody'); if (tb) tb.innerHTML = renderCampaignsRowsHtml();
        },
        filterCampaigns: function (v) {
            campState.search = v || '';
            const tb = document.getElementById('uaeCampaignsTbody'); if (tb) tb.innerHTML = renderCampaignsRowsHtml();
        },
        sortCampaigns: function (s) {
            campState.sort = s;
            document.querySelectorAll('[data-camp-sort]').forEach(b => b.classList.toggle('active', b.getAttribute('data-camp-sort') === s));
            const tb = document.getElementById('uaeCampaignsTbody'); if (tb) tb.innerHTML = renderCampaignsRowsHtml();
            document.getElementById('uaeCampSortMenu')?.classList.remove('show');
        },
        toggleCampaignSamples: function () {
            campState.includeSamples = !campState.includeSamples;
            document.getElementById('uaeCampSamplesBtn')?.classList.toggle('active', campState.includeSamples);
            const st = document.getElementById('uaeCampSamplesState'); if (st) st.innerText = campState.includeSamples ? 'ON' : 'OFF';
            const tb = document.getElementById('uaeCampaignsTbody'); if (tb) tb.innerHTML = renderCampaignsRowsHtml();
        },
        filterProducts: function (v) { prodState.search = v || ''; const tb = document.getElementById('uaeProductsTbody'); if (tb) tb.innerHTML = renderProductsRowsHtml(); },
        sortProducts: function (s) {
            prodState.sort = s;
            document.querySelectorAll('[data-prod-sort]').forEach(b => b.classList.toggle('active', b.getAttribute('data-prod-sort') === s));
            const tb = document.getElementById('uaeProductsTbody'); if (tb) tb.innerHTML = renderProductsRowsHtml();
            document.getElementById('uaeProdSortMenu')?.classList.remove('show');
        },
        setAuditFilter: function (cat) {
            auditState.filter = cat;
            document.querySelectorAll('[data-audit-cat]').forEach(b => b.classList.toggle('active', b.getAttribute('data-audit-cat') === cat));
            const tb = document.getElementById('uaeAuditTbody'); if (tb) tb.innerHTML = renderAuditRowsHtml();
        },
        filterAudit: function (v) { auditState.search = v || ''; const tb = document.getElementById('uaeAuditTbody'); if (tb) tb.innerHTML = renderAuditRowsHtml(); },
        openCustomerOrders: function (customerKey) {
            retentionState.modalFilter = 'all';
            retentionState.modalOrdersCache = null;
            document.getElementById('customerOrdersModalLabel').innerText = 'Customer Order History';
            document.getElementById('customerOrdersSubTitle').innerText = 'Loading...';
            document.getElementById('customerOrdersModalBody').innerHTML = `<div class="text-center py-5 ag-muted fs-8">Loading customer history...</div>`;
            showModalById('customerOrdersModal');

            fetch(endpoints['customer-orders-base'] + '/' + encodeURIComponent(customerKey), { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
                .then(r => r.json())
                .then(res => {
                    retentionState.modalOrdersCache = res;
                    const c = res.customer || {};
                    document.getElementById('customerOrdersModalLabel').innerText = `${c.name || 'Customer'}${c.id ? ' (#' + c.id + ')' : ''}`;
                    document.getElementById('customerOrdersSubTitle').innerText = `${c.phone || '-'} · ${c.city || 'UAE'} · Joined ${c.registered_at || '-'}`;
                    renderCustomerOrdersModalBody();
                })
                .catch(err => {
                    document.getElementById('customerOrdersModalBody').innerHTML = `<div class="ag-red fs-8 p-3">Failed to load customer orders (${escHtml(err.message)}).</div>`;
                });
        },
        openProductAffinity: function (productId) {
            document.getElementById('productAffinityModalLabel').innerText = 'Companion Products';
            document.getElementById('productAffinityModalBody').innerHTML = `<div class="text-center py-5 ag-muted fs-8">Loading co-purchased items...</div>`;
            showModalById('productAffinityModal');

            fetch(endpoints['product-affinity-base'] + '/' + productId + '?' + getDateParams().toString(), { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
                .then(r => r.json())
                .then(res => {
                    const p = res.product || {};
                    const list = res.companions || [];
                    document.getElementById('productAffinityModalLabel').innerText = p.name || 'Companion Products';
                    document.getElementById('productAffinitySubTitle').innerText = `SKU: ${p.sku || '-'} · ${p.total_orders || 0} valid orders in range`;
                    document.getElementById('productAffinityModalBody').innerHTML = list.length === 0
                        ? `<div class="text-center py-4 ag-muted fs-8">No multi-item companion purchases found in this date range.</div>`
                        : `<div class="ag-table-wrap" style="max-height: 360px;">
                            <table class="ag-table">
                                <colgroup>
                                    <col style="width: 44%;">
                                    <col style="width: 14%;">
                                    <col style="width: 15%;">
                                    <col style="width: 11%;">
                                    <col style="width: 16%;">
                                </colgroup>
                                <thead><tr><th>Companion Product</th><th class="text-center">Co-Orders</th><th class="text-center">Attach %</th><th class="text-center">Units</th><th class="text-end">Revenue</th></tr></thead>
                                <tbody>
                                    ${list.map(c => `<tr><td><div class="ag-cell-title" title="${escHtml(c.name)}">${escHtml(c.name)}</div></td><td class="text-center ag-mono text-white">${c.co_orders}</td><td class="text-center"><span class="ret-badge ret-badge-processing ag-mono">${c.attach_rate_pct}%</span></td><td class="text-center ag-mono">${c.units}</td><td class="text-end ag-mono ag-emerald">${escHtml(c.revenue_formatted)}</td></tr>`).join('')}
                                </tbody>
                            </table>
                           </div>`;
                });
        }
    };

    document.querySelectorAll('#uaeAnalyticsTabs button[data-bs-toggle="pill"]').forEach(btn => {
        btn.addEventListener('shown.bs.tab', function (e) {
            const pane = (e.target.getAttribute('data-bs-target') || '').replace('#', '');
            if (pane) engine.fetchTab(pane);
        });
        btn.addEventListener('click', function () {
            const pane = (this.getAttribute('data-bs-target') || '').replace('#', '');
            if (pane) engine.fetchTab(pane);
        });
    });

    document.querySelectorAll('.uae-preset-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            document.querySelectorAll('.uae-preset-btn').forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            const days = this.getAttribute('data-days');
            const startInp = document.getElementById('startDateInput');
            const endInp = document.getElementById('endDateInput');
            if (!startInp || !endInp) return;

            endInp.value = dbBounds.latest;
            if (days === 'all') {
                startInp.value = dbBounds.earliest;
            } else {
                const parts = dbBounds.latest.split('-').map(Number);
                const d = new Date(parts[0], parts[1] - 1, parts[2]);
                d.setDate(d.getDate() - (parseInt(days, 10) - 1));
                startInp.value = formatLocalYmd(d);
            }
            engine.fetchAll();
        });
    });

    document.getElementById('uaeAnalyticsDateForm')?.addEventListener('submit', function (e) {
        e.preventDefault();
        document.querySelectorAll('.uae-preset-btn').forEach(b => b.classList.remove('active'));
        engine.fetchAll();
    });

    engine.fetchAll();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initUaeAnalytics);
} else {
    initUaeAnalytics();
}
})();
</script>
@endsection
