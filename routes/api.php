<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ProductCategoryController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\BlogController;
use App\Http\Controllers\Api\ContactController;
use App\Http\Controllers\Api\ProductReviewController as ApiProductReviewController;
use App\Http\Controllers\Api\FaqApiController;
use App\Http\Controllers\Api\CartController;
use Botble\Ecommerce\Http\Controllers\PrebookingApiController;
use App\Http\Controllers\Api\TabbyCronController;
use App\Http\Controllers\SmsaController;
use App\Http\Controllers\Api\AiRecommendation;
use App\Http\Controllers\Api\HeaderSearchV2Controller;
use App\Http\Controllers\Api\CatalogSearchV2Controller;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/
// Auth Routes
Route::middleware(['customLogs', 'restrict.domains'])->group(function () {
    Route::post('/signup', [AuthController::class, 'signup']);

    Route::post('/verifyOTP', [AuthController::class, 'verifyOTP']);

    Route::post('/sendOTP', [AuthController::class, 'sendOTP']);

    // WhatsApp-first OTP Channel Routes (preserves legacy /signup, /sendOTP, /verifyOTP untouched)
    Route::post('/otp/signup', [AuthController::class, 'signupOtpChannel']);
    Route::post('/otp/send', [AuthController::class, 'sendOtpChannel']);
    Route::post('/otp/verify', [AuthController::class, 'verifyOtpChannel']);

    Route::post('/signin', [AuthController::class, 'signin']);

    Route::post('/refresh', [AuthController::class, 'refresh']);

    // Protected Customer Account Module Routes
    Route::middleware(['jwt.auth'])->group(function () {
        Route::get('/signout', [AuthController::class, 'signout']);
        Route::get('/customer', [AuthController::class, 'getCustomer']);
        Route::post('/customerDetails', [OrderController::class, 'customerDetails']);
        Route::post('/customerUpdate', [OrderController::class, 'customerUpdate']);
        Route::post('/customerAddressDetails', [OrderController::class, 'customerAddressDetails']);
        Route::post('/customerAddressUpdate', [OrderController::class, 'customerAddressUpdate']);
        Route::post('/customerAddressDelete', [OrderController::class, 'customerAddressDelete']);
        Route::get('/customerOrders', [OrderController::class, 'customerOrders']);
        Route::post('/customerOrderDetails', [OrderController::class, 'customerOrderDetails']);
        Route::post('/customerCouponDetails', [OrderController::class, 'customerCouponDetails']);
        Route::post('/customerPasswordCheck', [OrderController::class, 'customerPasswordCheck']);
        Route::post('/storeOrder', [OrderController::class, 'storeOrder']);

        // Multi-Device Sessions Routes
        Route::get('/sessions', [AuthController::class, 'getSessions']);
        Route::post('/sessions/revoke', [AuthController::class, 'revokeSession']);
        Route::post('/sessions/revoke-others', [AuthController::class, 'revokeOtherSessions']);

        // Customer Reviews
        Route::get('/customerReviews', [ApiProductReviewController::class, 'customerReviews']);
        Route::post('/customerReviews/{id}/update', [ApiProductReviewController::class, 'updateCustomerReview']);
        Route::put('/customerReviews/{id}', [ApiProductReviewController::class, 'updateCustomerReview']);
    });


    Route::post('/submitReview', [AuthController::class, 'submitReview']);



    // Product Category Routes
    Route::withoutMiddleware('customLogs')->post('/productCategories', [ProductCategoryController::class, 'getProductCategories']);
    Route::withoutMiddleware('customLogs')->post('/productCategoriesTemp', [ProductCategoryController::class, 'getProductCategoriesTemp']);
    Route::withoutMiddleware('customLogs')->post('/productCategorySEO', [ProductCategoryController::class, 'getProductCategorySEO']);

    // Product Routes
    Route::withoutMiddleware('customLogs')->post('/products', [ProductController::class, 'getProducts']);

// Inside the middleware group in routes/api.php
Route::get('/search-suggestions', [ProductController::class, 'getSearchSuggestions']);

    // All Product Routes
    Route::withoutMiddleware('customLogs')->post('/allProducts', [ProductController::class, 'getAllProducts']);
    Route::withoutMiddleware('customLogs')->get('/getBestSelling', [ProductController::class, 'getBestSellingStructured']);
    Route::withoutMiddleware('customLogs')->post('/exportProducts', [ProductController::class, 'getExportProducts']);
    Route::withoutMiddleware('customLogs')->post('/productSEO', [ProductController::class, 'getProductSEO']);

    // Order Routes
    Route::withoutMiddleware('restrict.domains')->get('/tabbyPaymentRedirect', [OrderController::class, 'tabbyPaymentRedirect'])->name('payment.tabby.redirect');
    Route::get('/tabbyAllPayments', [TabbyCronController::class, 'tabbyAllPayments']);
    Route::withoutMiddleware('restrict.domains')->post('/payTabsPaymentRedirect', [OrderController::class, 'payTabsPaymentRedirect']);
    Route::withoutMiddleware('restrict.domains')->post('/payTabsCallback', [OrderController::class, 'payTabsCallback']);
    Route::post('/trackOrder', [OrderController::class, 'trackOrder']);
    Route::post('/orderDetails', [OrderController::class, 'orderDetails']);
    Route::post('/validateCoupon', [OrderController::class, 'validateCoupon']);

    // Blog Routes
    Route::withoutMiddleware('customLogs')->post('/blogs', [BlogController::class, 'getBlogs']);
    Route::withoutMiddleware('customLogs')->post('/getBlogDetails', [BlogController::class, 'getBlogDetails']);
    Route::withoutMiddleware('customLogs')->post('/blogSEO', [BlogController::class, 'getBlogSEO']);

    //News Article Routes
    Route::withoutMiddleware('customLogs')->post('/news-articles', [BlogController::class, 'getNewsArticles']);

    // Contact Route
    Route::post('/contact', [ContactController::class, 'contact']);
    Route::post('/feedback', [ContactController::class, 'feedback']);
    Route::post('/campaign', [ContactController::class, 'campaign']);

    Route::get('/getFilters', [ProductController::class, 'getFilters']);


    // Address to get all reviews for a specific product
    Route::get('/products/{product}/reviews', [ApiProductReviewController::class, 'index']);
    Route::withoutMiddleware(['customLogs', 'restrict.domains'])->get('/external/product-reviews', [ApiProductReviewController::class, 'getProductReviewsByIdentifiers']);
    // Address to submit a new review
    Route::post('/reviews', [ApiProductReviewController::class, 'store']);
    Route::post('/checkOrderReviews', [ApiProductReviewController::class, 'checkOrderReviews']);
    Route::withoutMiddleware('restrict.domains')->match(['get', 'post'], '/orderReviewDetails', [ApiProductReviewController::class, 'getOrderReviewDetails']);
    Route::withoutMiddleware(['customLogs', 'restrict.domains'])->match(['get', 'post'], '/sendOrderReviewReminders', [ApiProductReviewController::class, 'sendOrderReviewReminders']);
    Route::withoutMiddleware(['customLogs', 'restrict.domains'])->match(['get', 'post'], '/sendWhatsAppReviewReminders', [ApiProductReviewController::class, 'sendWhatsAppReviewReminders']);


    Route::get('/freeGiftProducts', [ProductController::class, 'freeGiftProducts']);

    Route::get('/bogoProducts', [ProductController::class, 'bogoProducts']);

    Route::get('/getCoupons', [OrderController::class, 'getCoupons']);

    //FAQ API Routes
    Route::prefix('faqs')->group(function () {
        Route::get('/', [FaqApiController::class, 'faqs']); // all faqs
        Route::get('/categories', [FaqApiController::class, 'categories']); // faqs grouped by category
    });

    Route::post('/getCart', [CartController::class, 'getCart']);
    Route::post('/addUpdateCart', [CartController::class, 'addUpdateCart']);
    Route::post('/removeFromCart', [CartController::class, 'removeFromCart']);

    Route::withoutMiddleware('restrict.domains')->post('/tamaraPaymentResponse', [OrderController::class, 'tamaraPaymentResponse']);
    Route::withoutMiddleware('restrict.domains')->any('/tamaraPaymentWebhook', [OrderController::class, 'tamaraPaymentWebhook']);

    Route::post('prebooking/submit', [PrebookingApiController::class, 'submit'])->name('api.prebooking.submit');

    Route::withoutMiddleware('customLogs')->post('/products/live-status', [ProductController::class, 'getProductsLiveStatus']);

    Route::withoutMiddleware('restrict.domains')->get('smsa/check-status', [SmsaController::class, 'checkDeliveryStatus'])->name('smsa.check_status');

    Route::withoutMiddleware('restrict.domains')->get('products/recommendation', [AiRecommendation::class, 'syncAiRecommendations']);

    // Additive V2 Header Search, Peak-Sale Catalog & Live-Status Routes (legacy endpoints remain untouched)
    Route::withoutMiddleware('customLogs')->get('/v2/search-suggestions', [HeaderSearchV2Controller::class, 'suggestions']);
    Route::withoutMiddleware('customLogs')->match(['get', 'post'], '/v2/all-products', [CatalogSearchV2Controller::class, 'allProducts']);
    Route::withoutMiddleware('customLogs')->post('/v2/products/live-status', [CatalogSearchV2Controller::class, 'liveStatus']);
});
