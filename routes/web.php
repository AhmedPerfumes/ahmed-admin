<?php
use Illuminate\Support\Facades\Route;
use Botble\Base\Facades\AdminHelper;
use App\Http\Controllers\SmsaController;
use App\Http\Controllers\DynamicSectionController;
use App\Http\Controllers\PromotionController;
use App\Http\Controllers\ProductReviewController;
use Botble\Ecommerce\Http\Controllers\ProductFragranceNoteController;


// Define a route group with a prefix
Route::prefix('admin/ecommerce/smsa')->group(function () {
    Route::get('/', [SmsaController::class, 'index'])->name('smsa.index');
    Route::get('/getData', [SmsaController::class, 'getData'])->name('smsa.data');
    Route::get('/edit/{id}', [SmsaController::class, 'edit'])->name('smsa.edit');
    Route::post('/bulkEdit', [SmsaController::class, 'bulkEdit'])->name('smsa.bulk-edit');
    Route::post('/submit', [SmsaController::class, 'submit'])->name('smsa.submit');
    Route::post('/bulkSubmit', [SmsaController::class, 'bulkSubmit'])->name('smsa.bulk-submit');
    Route::post('/bulkPrint', [SmsaController::class, 'bulkPrint'])->name('smsa.bulk-print');
    Route::get('/track/{awb}', [SmsaController::class, 'track'])->name('smsa.track');
});

Route::prefix('admin/ecommerce/dynamic')->group(function () {
    Route::get('/', [DynamicSectionController::class, 'index'])->name('dynamic.index');
    Route::post('/submit', [DynamicSectionController::class, 'submit'])->name('newsletter.submit');
    Route::delete('/admin/dynamic-section/{id}', [DynamicSectionController::class, 'destroy'])->name('dynamic-section.destroy');
});

Route::get('promotions', [PromotionController::class, 'index'])->name('promotions.index');
Route::get('promotions/create', [PromotionController::class, 'create'])->name('promotions.create');
Route::get('promotions/data', [PromotionController::class, 'data'])->name('promotions.data');
Route::post('promotions', [PromotionController::class, 'store'])->name('promotions.store');
Route::get('promotions/{promotion}/edit', [PromotionController::class, 'edit'])->name('promotions.edit');
Route::put('promotions/{promotion}', [PromotionController::class, 'update'])->name('promotions.update');
Route::delete('/promotions/bulk-delete', [PromotionController::class, 'bulkDelete'])->name('promotions.bulkDelete');
Route::delete('promotions/{promotion}', [PromotionController::class, 'destroy'])->name('promotions.destroy');

// Creates all the necessary admin pages for managing reviews under a single address
// Route::resource('/admin/product-reviews', ProductReviewController::class);
Route::get('products/get-for-tag-input', [
    'as' => 'products.get-for-tag-input',
    'uses' => '\Botble\Ecommerce\Http\Controllers\ProductController@getForTagInput', // Assumes your admin controller is named ProductController
    'permission' => 'products.index',
]);

if (is_in_admin(true)) {

    // This group ensures the routes are only for the admin panel,
    // require a user to be logged in, and gives them the correct name prefix.
    Route::group([
        'prefix' => 'admin/product-reviews',
        'as' => 'product-reviews.',
        'middleware' => ['web', 'auth'],
    ], function () {
        // ... (Your 'index', 'show', and 'destroy' routes are here) ...
        Route::match(['GET', 'POST'], '/', [
            'as' => 'index',
            'uses' => '\App\Http\Controllers\ProductReviewController@index',
            'permission' => 'product-reviews.index',
        ]);

        Route::get('/{product_review}', [
            'as' => 'show',
            'uses' => '\App\Http\Controllers\ProductReviewController@show',
            'permission' => 'product-reviews.index',
        ]);

        // v-- ADD THIS NEW ROUTE FOR THE APPROVE ACTION --v
        Route::post('/{product_review}/approve', [
            'as' => 'approve',
            'uses' => '\App\Http\Controllers\ProductReviewController@approve',
            'permission' => ['product-reviews.approve', 'product-reviews.edit'],
        ]);

        Route::post('/{product_review}/send-coupon', [
            'as' => 'send-coupon',
            'uses' => '\App\Http\Controllers\ProductReviewController@sendCoupon',
            'permission' => ['product-reviews.send-coupon', 'product-reviews.edit'],
        ]);

        Route::delete('/{product_review}', [
            'as' => 'destroy',
            'uses' => '\App\Http\Controllers\ProductReviewController@destroy',
            'permission' => 'product-reviews.destroy',
        ]);
    });

    dashboard_menu()->registerItem([
        'id' => 'cms-plugins-product-reviews',
        'priority' => 5,
        'parent_id' => 'cms-plugins-ecommerce',
        'name' => 'Product Reviews',
        'icon' => 'ti ti-star',
        'url' => route('product-reviews.index'),
        'permissions' => ['product-reviews.index'],
    ]);

}
// V V V PASTE THE NEW CODE STARTING HERE V V V

// --- START: Fragrance Profiles ---
Route::group([
    'prefix' => 'admin/product-fragrance-notes',
    'as' => 'product-fragrance-notes.',
    'middleware' => ['web', 'auth'],
], function () {
    Route::resource('', ProductFragranceNoteController::class)->parameters(['' => 'id']);
    Route::delete('items/destroy', [
        'as' => 'deletes',
        'uses' => '\Botble\Ecommerce\Http\Controllers\ProductFragranceNoteController@destroy',
        'permission' => 'products.destroy', // Reuse existing permission
    ]);
});

dashboard_menu()->registerItem([
    'id' => 'cms-plugins-product-fragrance-notes',
    'priority' => 6,
    'parent_id' => 'cms-plugins-ecommerce',
    'name' => 'Fragrance Profiles',
    'icon' => 'fa fa-vial',
    'url' => route('product-fragrance-notes.index'),
    'permissions' => ['product-fragrance-notes.index'],
]);
// --- END: Fragrance Profiles ---

// --- START: Analytics Dashboard (UAE Live Tables) ---
use App\Http\Controllers\Admin\AnalyticsController;

AdminHelper::registerRoutes(function () {
    $analyticsPermissions = ['analytics.dashboard', 'ecommerce.report.index'];

    Route::group([
        'prefix' => 'analytics',
        'as' => 'analytics.',
    ], function () use ($analyticsPermissions) {
        Route::get('/', [AnalyticsController::class, 'index'])
            ->name('dashboard')
            ->permission($analyticsPermissions);

        // Parallel AJAX Unit Endpoints
        Route::get('/ajax/kpis', [AnalyticsController::class, 'ajaxKpis'])
            ->name('ajax.kpis')
            ->permission($analyticsPermissions);
        Route::get('/ajax/overview', [AnalyticsController::class, 'ajaxOverview'])
            ->name('ajax.overview')
            ->permission($analyticsPermissions);
        Route::get('/ajax/products', [AnalyticsController::class, 'ajaxProducts'])
            ->name('ajax.products')
            ->permission($analyticsPermissions);
        Route::get('/ajax/product-affinity/{productId}', [AnalyticsController::class, 'ajaxProductAffinity'])
            ->whereNumber('productId')
            ->name('ajax.product-affinity')
            ->permission($analyticsPermissions);
        Route::get('/ajax/coupons', [AnalyticsController::class, 'ajaxCoupons'])
            ->name('ajax.coupons')
            ->permission($analyticsPermissions);
        Route::get('/ajax/customer-retention', [AnalyticsController::class, 'ajaxCustomerRetention'])
            ->name('ajax.customer-retention')
            ->permission($analyticsPermissions);
        Route::get('/ajax/customer-search', [AnalyticsController::class, 'ajaxCustomerSearch'])
            ->name('ajax.customer-search')
            ->permission($analyticsPermissions);
        Route::get('/ajax/customer-orders/{customerKey}', [AnalyticsController::class, 'ajaxCustomerOrders'])
            ->where('customerKey', '[A-Za-z0-9_:\-\+@\.]+')
            ->name('ajax.customer-orders')
            ->permission($analyticsPermissions);
        Route::get('/ajax/orders-audit', [AnalyticsController::class, 'ajaxOrdersAudit'])
            ->name('ajax.orders-audit')
            ->permission($analyticsPermissions);

        // Streaming CSV Exports
        Route::get('/export', [AnalyticsController::class, 'export'])
            ->name('export')
            ->permission($analyticsPermissions);
    });
});

dashboard_menu()->registerItem([
    'id' => 'cms-plugins-analytics-dashboard',
    'priority' => 7,
    'parent_id' => 'cms-plugins-ecommerce',
    'name' => 'Analytics Dashboard',
    'icon' => 'fa fa-chart-line',
    'url' => fn () => route('analytics.dashboard'),
    'permissions' => ['analytics.dashboard', 'ecommerce.report.index'],
]);
// --- END: Analytics Dashboard (UAE Live Tables) ---
