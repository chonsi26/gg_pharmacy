<?php

use App\Http\Controllers\AdminChartController;
use App\Http\Controllers\AdminCustomerLookupController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminFinancialsController;
use App\Http\Controllers\AdminInventoryController;
use App\Http\Controllers\AdminNotificationsController;
use App\Http\Controllers\AdminOrdersController;
use App\Http\Controllers\AdminReportsController;
use App\Http\Controllers\AdminSettingsController;
use App\Http\Controllers\AdminStaffRequestsController;
use App\Http\Controllers\AdminSearchController;
use App\Http\Controllers\AdminStocksController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OtpController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\StaffExpiryController;
use App\Http\Controllers\StaffInventoryController;
use App\Http\Controllers\StaffNotificationsController;
use App\Http\Controllers\StaffOrdersController;
use App\Http\Controllers\StaffCustomerLookupController;
use App\Http\Controllers\StaffReportsController;
use App\Http\Controllers\StaffSettingsController;
use App\Http\Controllers\StaffSearchController;
use App\Http\Controllers\StaffStocksController;
use App\Http\Controllers\StoreInfoController;
use App\Http\Controllers\UserNotificationsController;
use App\Http\Controllers\WishlistsController;
use App\Http\Middleware\LogAdminActivity;
use App\Http\Middleware\LogStaffActivity;
use App\Http\Middleware\PreventBackHistory;
use App\Http\Middleware\RequireRegisterPassword;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\OrderSmsController;


// Every route below is served with no-cache headers so a stale CSRF token
// is never shown after login/logout (prevents "419 Page Expired").
Route::middleware(PreventBackHistory::class)->group(function () {

// ── Public ────────────────────────────────────────────────────────────────────
Route::get('/', [HomeController::class, 'index'])->name('home');
// Live suggestions for the storefront search bar (JSON).
Route::get('/search/suggest', [HomeController::class, 'suggest'])->name('home.search.suggest');
Route::get('/product/{product}', [ProductController::class, 'show'])->name('product.show');
Route::get('/store-info', [StoreInfoController::class, 'index'])->name('store.info');

// ── Cart (AJAX; guests get a 401 + {status:'guest'} instead of a redirect) ─────
Route::post('/cart/add',   [CartController::class, 'add'])->name('cart.add');
Route::get('/cart/count',  [CartController::class, 'count'])->name('cart.count');

// ── Cart page (view + manage items; requires login — guests never have rows) ──
Route::middleware('auth')->group(function () {
    Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
    // Must be registered before '/cart/{cart}' so "selected" isn't swallowed
    // by the {cart} route-model-binding wildcard.
    Route::delete('/cart/selected', [CartController::class, 'destroySelected'])->name('cart.destroySelected');
    Route::put('/cart/{cart}',      [CartController::class, 'update'])->name('cart.update');
    Route::delete('/cart/{cart}',   [CartController::class, 'destroy'])->name('cart.destroy');
});

// ── Orders (auth only; "Buy Now" and cart "Checkout" both land here) ──────────
Route::middleware('auth')->group(function () {
    Route::post('/order/buy-now',  [OrderController::class, 'reviewBuyNow'])->name('order.buyNow');
    Route::post('/order/checkout', [OrderController::class, 'reviewCheckout'])->name('order.checkout');
    Route::get('/orders',          [OrderController::class, 'index'])->name('order.myorders');
    Route::get('/orders/live',     [OrderController::class, 'live'])->middleware('throttle:120,1')->name('order.live');
    Route::post('/orders',         [OrderController::class, 'store'])->name('order.store');
    Route::post('/order/review/discard', [OrderController::class, 'discardReview'])->name('order.review.discard');
    Route::get('/orders/{order}/track', [OrderController::class, 'track'])->name('order.track');
    Route::get('/orders/{order}/track/live', [OrderController::class, 'trackLive'])->middleware('throttle:120,1')->name('order.track.live');
    Route::put('/orders/{order}/cancel', [OrderController::class, 'cancel'])->name('order.cancel');
    Route::post('/orders/{order}/proof-of-payment', [OrderController::class, 'uploadProofOfPayment'])->name('order.proof.upload');
    Route::post('/orders/items/{orderItem}/prescription', [OrderController::class, 'uploadPrescription'])->name('order.prescription.upload');
});

// ── Authentication ────────────────────────────────────────────────────────────
Route::middleware('guest')->group(function () {
    Route::post('/login',    [AuthController::class, 'login'])->name('login');
    Route::post('/register', [AuthController::class, 'register'])->name('register');

    // OTP verification after registration (AJAX, JSON)
    Route::post('/otp/verify', [OtpController::class, 'verify'])->middleware('throttle:10,1')->name('otp.verify');
    Route::post('/otp/resend', [OtpController::class, 'resend'])->middleware('throttle:5,10')->name('otp.resend');

    // Forgot password: phone -> OTP SMS -> enter code -> choose new password (AJAX, JSON)
    Route::post('/forgot-password/send',   [PasswordResetController::class, 'sendCode'])  ->middleware('throttle:5,10')->name('forgot.send');
    Route::post('/forgot-password/resend', [PasswordResetController::class, 'resend'])    ->middleware('throttle:5,10')->name('forgot.resend');
    Route::post('/forgot-password/verify', [PasswordResetController::class, 'verifyCode'])->middleware('throttle:10,1')->name('forgot.verify');
    Route::post('/forgot-password/reset',  [PasswordResetController::class, 'reset'])     ->middleware('throttle:10,1')->name('forgot.reset');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// ── Profile (auth only) ───────────────────────────────────────────────────────
Route::middleware('auth')->group(function () {
    Route::get('/profile',              [ProfileController::class, 'show'])           ->name('profile');
    Route::put('/profile',              [ProfileController::class, 'update'])         ->name('profile.update');
    Route::put('/profile/password',     [ProfileController::class, 'updatePassword']) ->name('profile.password');
});

// ── Wishlist (auth only; toggle/destroy are AJAX and return JSON) ─────────────
Route::middleware('auth')->group(function () {
    Route::get('/wishlists',                      [WishlistsController::class, 'index'])  ->name('wishlists.index');
    Route::post('/wishlists/{product}/toggle',    [WishlistsController::class, 'toggle']) ->name('wishlists.toggle');
    Route::delete('/wishlists/{product}',         [WishlistsController::class, 'destroy'])->name('wishlists.destroy');
});

// ── Customer notifications bell (auth only; JSON) ─────────────────────────────
// 'read-all' is a literal segment, registered before the {notification} wildcard.
Route::middleware('auth')->group(function () {
    Route::get('/notifications',                     [UserNotificationsController::class, 'index'])      ->name('notifications.index');
    Route::put('/notifications/read-all',            [UserNotificationsController::class, 'markAllRead'])->name('notifications.readAll');
    Route::put('/notifications/{notification}/read', [UserNotificationsController::class, 'markRead'])   ->name('notifications.read');
});

// ── Admin ─────────────────────────────────────────────────────────────────────
// LogAdminActivity records every successful create/update/delete/approve/login/logout
// made below into the `logs` table (shown in Settings → Activity Log).
Route::prefix('admin')->name('admin.')->middleware(LogAdminActivity::class)->group(function () {

    // Guest-only: login & register screens
    Route::middleware('guest:admin')->group(function () {
        Route::get('/login',    [AdminController::class, 'showLogin'])->name('login');
        Route::post('/login',   [AdminController::class, 'login'])->name('login');

        // Register gate: one shared password must be entered before the form is reachable.
        Route::get('/register-access',  [AdminController::class, 'showRegisterGate'])->name('register.gate');
        Route::post('/register-access', [AdminController::class, 'unlockRegister'])
            ->middleware('throttle:5,1')
            ->name('register.unlock');

        Route::middleware(RequireRegisterPassword::class)->group(function () {
            Route::get('/register', [AdminController::class, 'showRegister'])->name('register');
            Route::post('/register',[AdminController::class, 'register'])->name('register');
        });
    });

    Route::post('/logout', [AdminController::class, 'logout'])
        ->middleware('auth:admin')
        ->name('logout');

    // Auth-only: dashboard & inventory
    Route::middleware('auth:admin')->group(function () {
        Route::get('/', [AdminController::class, 'index'])->name('dashboard');
        // ── Header search (AdminSearchController) ────────────────────────
        // 'suggest' feeds the live dropdown (JSON); the bare route is the results page.
        Route::get('/search', [AdminSearchController::class, 'index'])->name('search');
        Route::get('/search/suggest', [AdminSearchController::class, 'suggest'])->name('search.suggest');
        // ── Notifications bell (AdminNotificationsController, JSON) ───────
        // 'read-all' is a literal segment, registered before the {notification} wildcard.
        Route::get('/notifications', [AdminNotificationsController::class, 'index'])->name('notifications');
        Route::get('/notifications/view', [AdminNotificationsController::class, 'viewAll'])->name('notifications.view');
        Route::get('/notifications/all', [AdminNotificationsController::class, 'all'])->name('notifications.all');
        Route::put('/notifications/read-all', [AdminNotificationsController::class, 'markAllRead'])->name('notifications.readAll');
        Route::put('/notifications/{notification}/read', [AdminNotificationsController::class, 'markRead'])->name('notifications.read');
        // ── Dashboard charts (AdminChartController, JSON) ─────────────────
        Route::get('/charts/sales', [AdminChartController::class, 'weeklySales'])->name('charts.sales');
        Route::get('/charts/order-status', [AdminChartController::class, 'orderStatus'])->name('charts.orderStatus');
        Route::get('/charts/revenue-by-product', [AdminChartController::class, 'revenueByProduct'])->name('charts.revenueByProduct');
        Route::get('/charts/recent-transactions', [AdminChartController::class, 'recentTransactions'])->name('charts.recentTransactions');
        // ── Inventory / Products (AdminInventoryController) ──────────────
        Route::get('/inventory', [AdminInventoryController::class, 'index'])->name('inventory');
        Route::get('/inventory/search', [AdminInventoryController::class, 'search'])->name('inventory.search');
        Route::get('/inventory/sort', [AdminInventoryController::class, 'sort'])->name('inventory.sort');
        Route::get('/inventory/{product}', [AdminInventoryController::class, 'show'])->name('inventory.show');
        Route::post('/inventory', [AdminInventoryController::class, 'store'])->name('inventory.store');
        // Wipes products + stocks + orders + order items + carts + wishlists + sliders.
        Route::post('/inventory/reset', [AdminInventoryController::class, 'reset'])->name('inventory.reset');
        // Enable or disable every product at once (sets is_active on all products).
        Route::post('/inventory/set-active', [AdminInventoryController::class, 'setAllActive'])->name('inventory.setActive');
        Route::put('/inventory/{product}', [AdminInventoryController::class, 'update'])->name('inventory.update');
        Route::put('/inventory/{product}/badge', [AdminInventoryController::class, 'updateBadge'])->name('inventory.badge');
        // Clears products.old_price (the "reset" link beside Selling Price in the Edit modal).
        Route::delete('/inventory/{product}/old-price', [AdminInventoryController::class, 'resetOldPrice'])->name('inventory.oldPrice.reset');
        Route::delete('/inventory/{product}', [AdminInventoryController::class, 'destroy'])->name('inventory.destroy');
        // ── Categories (managed from the inventory screen's Category modal) ──
        Route::post('/inventory/categories', [AdminInventoryController::class, 'storeCategory'])->name('inventory.categories.store');
        Route::put('/inventory/categories/{category}', [AdminInventoryController::class, 'updateCategory'])->name('inventory.categories.update');
        Route::delete('/inventory/categories/{category}', [AdminInventoryController::class, 'destroyCategory'])->name('inventory.categories.destroy');
        // ── Brands (managed from the inventory screen's Brand modal) ──────
        Route::post('/inventory/brands', [AdminInventoryController::class, 'storeBrand'])->name('inventory.brands.store');
        Route::put('/inventory/brands/{brand}', [AdminInventoryController::class, 'updateBrand'])->name('inventory.brands.update');
        Route::delete('/inventory/brands/{brand}', [AdminInventoryController::class, 'destroyBrand'])->name('inventory.brands.destroy');
        Route::get('/orders', [AdminController::class, 'orders'])->name('orders');
        // ── Orders (AdminOrdersController) ───────────────────────────────
        Route::get('/orders/data', [AdminOrdersController::class, 'data'])->name('orders.data');
        Route::get('/orders/signature', [AdminOrdersController::class, 'signature'])->name('orders.signature');
        Route::get('/orders/products', [AdminOrdersController::class, 'products'])->name('orders.products');
        Route::get('/orders/customers', [AdminOrdersController::class, 'customers'])->name('orders.customers');
        // Add Order modal: does this phone number already belong to an account?
        Route::get('/orders/customers/by-phone', [AdminCustomerLookupController::class, 'byPhone'])->name('orders.customers.byPhone');
        Route::post('/orders', [AdminOrdersController::class, 'store'])->name('orders.store');
        Route::put('/orders/{order}/confirm', [AdminOrdersController::class, 'confirm'])->name('orders.confirm');
        Route::put('/orders/{order}/ready', [AdminOrdersController::class, 'ready'])->name('orders.ready');
        Route::put('/orders/{order}/complete', [AdminOrdersController::class, 'complete'])->name('orders.complete');
        Route::put('/orders/{order}/cancel', [AdminOrdersController::class, 'cancel'])->name('orders.cancel');
        Route::post('/orders/{order}/refund', [AdminOrdersController::class, 'refund'])->name('orders.refund');
        // Wipes the orders + order_items tables (database rows only). Must be registered
        // before the {order} wildcard so "reset" isn't swallowed by route-model binding.
        Route::delete('/orders/reset', [AdminOrdersController::class, 'reset'])->name('orders.reset');
        Route::delete('/orders/{order}', [AdminOrdersController::class, 'destroy'])->name('orders.destroy');
        Route::get('/staffs', [AdminController::class, 'staffs'])->name('staffs');
        Route::get('/staffs/search', [AdminController::class, 'searchStaffs'])->name('staffs.search');
        // ── Staff registration requests (AdminStaffRequestsController, JSON) ──
        // Literal 'requests' segments are registered before the {staff} wildcard routes.
        Route::get('/staffs/requests', [AdminStaffRequestsController::class, 'index'])->name('staffs.requests');
        Route::put('/staffs/requests/{staff}/approve', [AdminStaffRequestsController::class, 'approve'])->name('staffs.requests.approve');
        Route::delete('/staffs/requests/{staff}', [AdminStaffRequestsController::class, 'reject'])->name('staffs.requests.reject');
        Route::post('/staffs', [AdminController::class, 'storeStaff'])->name('staffs.store');
        Route::put('/staffs/{staff}', [AdminController::class, 'updateStaff'])->name('staffs.update');
        Route::delete('/staffs/{staff}', [AdminController::class, 'destroyStaff'])->name('staffs.destroy');
        Route::get('/stocks', [AdminController::class, 'stocks'])->name('stocks');
        Route::post('/stocks', [AdminStocksController::class, 'store'])->name('stocks.store');
        Route::put('/stocks/{stock}', [AdminStocksController::class, 'update'])->name('stocks.update');
        Route::delete('/stocks/{stock}', [AdminStocksController::class, 'destroy'])->name('stocks.destroy');
        // Wipes every row in the stocks table (database only, no files).
        Route::post('/stocks/reset', [AdminStocksController::class, 'reset'])->name('stocks.reset');
        Route::put('/stocks/{stock}/activate', [AdminStocksController::class, 'activate'])->name('stocks.activate');
        Route::get('/stocks/products', [AdminStocksController::class, 'products'])->name('stocks.products');
        Route::get('/stocks/products/{product}/available', [AdminStocksController::class, 'availableStocks'])->name('stocks.products.available');
        Route::get('/reports', [AdminReportsController::class, 'index'])->name('reports');
        Route::get('/reports/data', [AdminReportsController::class, 'data'])->name('reports.data');
        Route::get('/expiry', [AdminController::class, 'expiry'])->name('expiry');
        Route::get('/pharmacy', [AdminController::class, 'pharmacy'])->name('pharmacy');
        Route::put('/pharmacy/settings', [AdminController::class, 'updateSettings'])->name('pharmacy.settings.update');
        Route::get('/pharmacy_full_width_banners', [AdminController::class, 'pharmacy_full_width_banners'])->name('pharmacy_full_width_banners');
        Route::post('/pharmacy_full_width_banners', [AdminController::class, 'storeFullWidthBanner'])->name('pharmacy_full_width_banners.store');
        Route::put('/pharmacy_full_width_banners/{fullWidthBanner}', [AdminController::class, 'updateFullWidthBanner'])->name('pharmacy_full_width_banners.update');
        Route::delete('/pharmacy_full_width_banners/{fullWidthBanner}', [AdminController::class, 'destroyFullWidthBanner'])->name('pharmacy_full_width_banners.destroy');
        Route::post('/pharmacy_card_images', [AdminController::class, 'storeCardImage'])->name('pharmacy_card_images.store');
        Route::put('/pharmacy_card_images/{cardImage}', [AdminController::class, 'updateCardImage'])->name('pharmacy_card_images.update');
        Route::delete('/pharmacy_card_images/{cardImage}', [AdminController::class, 'destroyCardImage'])->name('pharmacy_card_images.destroy');
        Route::post('/pharmacy_blogs', [AdminController::class, 'storeBlog'])->name('pharmacy_blogs.store');
        Route::put('/pharmacy_blogs/{blog}', [AdminController::class, 'updateBlog'])->name('pharmacy_blogs.update');
        Route::delete('/pharmacy_blogs/{blog}', [AdminController::class, 'destroyBlog'])->name('pharmacy_blogs.destroy');
        Route::get('/pharmacy_sections', [AdminController::class, 'pharmacy_sections'])->name('pharmacy_sections');
        Route::post('/pharmacy_sections', [AdminController::class, 'storeSection'])->name('pharmacy_sections.store');
        Route::put('/pharmacy_sections/{section}', [AdminController::class, 'updateSection'])->name('pharmacy_sections.update');
        Route::delete('/pharmacy_sections/{section}', [AdminController::class, 'destroySection'])->name('pharmacy_sections.destroy');
        Route::get('/pharmacy_promo_banners', [AdminController::class, 'pharmacy_promo_banners'])->name('pharmacy_promo_banners');
        Route::post('/pharmacy_promo_banners', [AdminController::class, 'storePromoBanner'])->name('pharmacy_promo_banners.store');
        Route::put('/pharmacy_promo_banners/{promoBanner}', [AdminController::class, 'updatePromoBanner'])->name('pharmacy_promo_banners.update');
        Route::delete('/pharmacy_promo_banners/{promoBanner}', [AdminController::class, 'destroyPromoBanner'])->name('pharmacy_promo_banners.destroy');
        Route::get('/pharmacy_sliders', [AdminController::class, 'pharmacy_sliders'])->name('pharmacy_sliders');
        Route::post('/pharmacy_sliders', [AdminController::class, 'storeSlider'])->name('pharmacy_sliders.store');
        Route::put('/pharmacy_sliders/{slider}', [AdminController::class, 'updateSlider'])->name('pharmacy_sliders.update');
        Route::delete('/pharmacy_sliders/{slider}', [AdminController::class, 'destroySlider'])->name('pharmacy_sliders.destroy');
        Route::post('/pharmacy_media', [AdminController::class, 'storeMedia'])->name('pharmacy_media.store');
        Route::put('/pharmacy_media/{media}', [AdminController::class, 'updateMedia'])->name('pharmacy_media.update');
        Route::delete('/pharmacy_media/{media}', [AdminController::class, 'destroyMedia'])->name('pharmacy_media.destroy');
        Route::get('/pharmacy_categories', [AdminController::class, 'pharmacy_categories'])->name('pharmacy_categories');
        Route::post('/pharmacy_categories', [AdminController::class, 'storeCategory'])->name('pharmacy_categories.store');
        Route::put('/pharmacy_categories/{category}', [AdminController::class, 'updateCategory'])->name('pharmacy_categories.update');
        Route::delete('/pharmacy_categories/{category}', [AdminController::class, 'destroyCategory'])->name('pharmacy_categories.destroy');
        Route::get('/pharmacy_brands', [AdminController::class, 'pharmacy_brands'])->name('pharmacy_brands');
        Route::post('/pharmacy_brands', [AdminController::class, 'storeBrand'])->name('pharmacy_brands.store');
        Route::put('/pharmacy_brands/{brand}', [AdminController::class, 'updateBrand'])->name('pharmacy_brands.update');
        Route::delete('/pharmacy_brands/{brand}', [AdminController::class, 'destroyBrand'])->name('pharmacy_brands.destroy');
        Route::get('/pharmacy_payment_accounts', [AdminController::class, 'pharmacy_payment_accounts'])->name('pharmacy_payment_accounts');
        Route::post('/pharmacy_payment_accounts', [AdminController::class, 'storePaymentAccount'])->name('pharmacy_payment_accounts.store');
        Route::put('/pharmacy_payment_accounts/{paymentAccount}', [AdminController::class, 'updatePaymentAccount'])->name('pharmacy_payment_accounts.update');
        Route::delete('/pharmacy_payment_accounts/{paymentAccount}', [AdminController::class, 'destroyPaymentAccount'])->name('pharmacy_payment_accounts.destroy');
        Route::get('/financials', [AdminController::class, 'financials'])->name('financials');
        // ── Financials (CRUD used by the Financial Records page) ─────────
        Route::get('/financials/data', [AdminFinancialsController::class, 'index'])->name('financials.data');
        Route::post('/financials', [AdminFinancialsController::class, 'store'])->name('financials.store');
        Route::put('/financials/{financial}', [AdminFinancialsController::class, 'update'])->name('financials.update');
        Route::delete('/financials/{financial}', [AdminFinancialsController::class, 'destroy'])->name('financials.destroy');
        Route::get('/profile', [AdminController::class, 'profile'])->name('profile');
        Route::put('/profile', [AdminController::class, 'updateProfile'])->name('profile.update');
        Route::post('/profile/photo', [AdminController::class, 'updatePhoto'])->name('profile.photo');
        Route::put('/profile/password', [AdminController::class, 'updatePassword'])->name('profile.password');
        Route::get('/settings', [AdminController::class, 'settings'])->name('settings');
        // ── Activity Log feed (AdminSettingsController, JSON) ─────────────
        Route::get('/settings/logs', [AdminSettingsController::class, 'logs'])->name('settings.logs');
    });
});

// ── Staff ─────────────────────────────────────────────────────────────────────
// LogStaffActivity records every successful create/update/delete/approve/login/logout
// made in the staff portal into the staff_logs table (Settings → Activity Log).
Route::prefix('staff')->name('staff.')->middleware(LogStaffActivity::class)->group(function () {

    // Guest-only: login & register screens
    Route::middleware('guest:staff')->group(function () {
        Route::get('/login',     [StaffController::class, 'showLogin'])->name('login');
        Route::post('/login',    [StaffController::class, 'login'])->name('login.submit');

        Route::get('/register',  [StaffController::class, 'showRegister'])->name('register');
        Route::post('/register', [StaffController::class, 'register'])->name('register.submit');
    });

    Route::post('/logout', [StaffController::class, 'logout'])
        ->middleware('auth:staff')
        ->name('logout');

    // Auth-only
    Route::middleware('auth:staff')->group(function () {
        Route::get('/', [StaffController::class, 'dashboard'])->name('dashboard');

        // ── Profile (StaffController) ────────────────────────────────────
        Route::get('/profile',          [StaffController::class, 'profile'])->name('profile');
        Route::put('/profile',          [StaffController::class, 'updateProfile'])->name('profile.update');
        Route::post('/profile/photo',   [StaffController::class, 'updatePhoto'])->name('profile.photo');
        Route::put('/profile/password', [StaffController::class, 'updatePassword'])->name('profile.password');

        // ── Header search (StaffSearchController) — products only ────────
        // 'suggest' feeds the live dropdown (JSON); the bare route is the results page.
        Route::get('/search',         [StaffSearchController::class, 'index'])->name('search');
        Route::get('/search/suggest', [StaffSearchController::class, 'suggest'])->name('search.suggest');

        // ── Notifications bell (StaffNotificationsController, JSON) ──────
        // 'view', 'all' and 'read-all' are literal segments, registered before
        // the {notification} wildcard.
        Route::get('/notifications',          [StaffNotificationsController::class, 'index'])->name('notifications');
        Route::get('/notifications/view',     [StaffNotificationsController::class, 'viewAll'])->name('notifications.view');
        Route::get('/notifications/all',      [StaffNotificationsController::class, 'all'])->name('notifications.all');
        Route::put('/notifications/read-all', [StaffNotificationsController::class, 'markAllRead'])->name('notifications.readAll');
        Route::put('/notifications/{notification}/read', [StaffNotificationsController::class, 'markRead'])->name('notifications.read');

        // ── Dashboard charts (JSON) ───────────────────────────────────
        Route::get('/charts/sales',               [StaffController::class, 'weeklySales'])->name('charts.sales');
        Route::get('/charts/order-status',        [StaffController::class, 'orderStatus'])->name('charts.orderStatus');
        Route::get('/charts/revenue-by-product',  [StaffController::class, 'revenueByProduct'])->name('charts.revenueByProduct');
        Route::get('/charts/recent-transactions', [StaffController::class, 'recentTransactions'])->name('charts.recentTransactions');

        // ── Inventory / Products (StaffInventoryController) ──────────────
        // Literal segments (search, sort, categories, brands) are registered
        // before the {product} wildcard so they are never swallowed by it.
        Route::get('/inventory', [StaffInventoryController::class, 'index'])->name('inventory');
        Route::get('/inventory/search', [StaffInventoryController::class, 'search'])->name('inventory.search');
        Route::get('/inventory/sort', [StaffInventoryController::class, 'sort'])->name('inventory.sort');
        Route::get('/inventory/{product}', [StaffInventoryController::class, 'show'])->name('inventory.show');
        Route::post('/inventory', [StaffInventoryController::class, 'store'])->name('inventory.store');
        // Enable or disable every product at once (sets is_active on all products).
        Route::post('/inventory/set-active', [StaffInventoryController::class, 'setAllActive'])->name('inventory.setActive');
        Route::put('/inventory/{product}', [StaffInventoryController::class, 'update'])->name('inventory.update');
        Route::put('/inventory/{product}/badge', [StaffInventoryController::class, 'updateBadge'])->name('inventory.badge');
        // Clears products.old_price (the "reset" link beside Selling Price in the Edit modal).
        Route::delete('/inventory/{product}/old-price', [StaffInventoryController::class, 'resetOldPrice'])->name('inventory.oldPrice.reset');
        Route::delete('/inventory/{product}', [StaffInventoryController::class, 'destroy'])->name('inventory.destroy');
        // ── Categories (managed from the inventory screen's Category modal) ──
        Route::post('/inventory/categories', [StaffInventoryController::class, 'storeCategory'])->name('inventory.categories.store');
        Route::put('/inventory/categories/{category}', [StaffInventoryController::class, 'updateCategory'])->name('inventory.categories.update');
        Route::delete('/inventory/categories/{category}', [StaffInventoryController::class, 'destroyCategory'])->name('inventory.categories.destroy');
        // ── Brands (managed from the inventory screen's Brand modal) ──────
        Route::post('/inventory/brands', [StaffInventoryController::class, 'storeBrand'])->name('inventory.brands.store');
        Route::put('/inventory/brands/{brand}', [StaffInventoryController::class, 'updateBrand'])->name('inventory.brands.update');
        Route::delete('/inventory/brands/{brand}', [StaffInventoryController::class, 'destroyBrand'])->name('inventory.brands.destroy');

        // ── Orders / Sales Records (StaffOrdersController) ───────────────
        // 'data' is registered before the {order} wildcard routes.
        Route::get('/orders', [StaffOrdersController::class, 'index'])->name('orders');
        Route::get('/orders/data', [StaffOrdersController::class, 'data'])->name('orders.data');
        Route::get('/orders/signature', [StaffOrdersController::class, 'signature'])->name('orders.signature');
        Route::get('/orders/products', [StaffOrdersController::class, 'products'])->name('orders.products');
        Route::get('/orders/customers', [StaffOrdersController::class, 'customers'])->name('orders.customers');
        // Add Order modal: does this phone number already belong to an account?
        Route::get('/orders/customers/by-phone', [StaffCustomerLookupController::class, 'byPhone'])->name('orders.customers.byPhone');
        Route::post('/orders', [StaffOrdersController::class, 'store'])->name('orders.store');
        Route::put('/orders/{order}/confirm', [StaffOrdersController::class, 'confirm'])->name('orders.confirm');
        Route::put('/orders/{order}/ready', [StaffOrdersController::class, 'ready'])->name('orders.ready');
        Route::put('/orders/{order}/complete', [StaffOrdersController::class, 'complete'])->name('orders.complete');
        Route::put('/orders/{order}/cancel', [StaffOrdersController::class, 'cancel'])->name('orders.cancel');
        Route::post('/orders/{order}/refund', [StaffOrdersController::class, 'refund'])->name('orders.refund');
        Route::delete('/orders/{order}', [StaffOrdersController::class, 'destroy'])->name('orders.destroy');

        // ── Stocks (StaffStocksController) ───────────────────────────────
        // Same screen + endpoints as the admin stocks page.
        Route::get('/stocks', [StaffStocksController::class, 'index'])->name('stocks');
        Route::post('/stocks', [StaffStocksController::class, 'store'])->name('stocks.store');
        Route::put('/stocks/{stock}', [StaffStocksController::class, 'update'])->name('stocks.update');
        Route::delete('/stocks/{stock}', [StaffStocksController::class, 'destroy'])->name('stocks.destroy');
        Route::put('/stocks/{stock}/activate', [StaffStocksController::class, 'activate'])->name('stocks.activate');
        Route::get('/stocks/products', [StaffStocksController::class, 'products'])->name('stocks.products');
        Route::get('/stocks/products/{product}/available', [StaffStocksController::class, 'availableStocks'])->name('stocks.products.available');

        // ── Reports (StaffReportsController) ─────────────────────────────
        // Same screen + endpoints as the admin reports page.
        Route::get('/reports', [StaffReportsController::class, 'index'])->name('reports');
        Route::get('/reports/data', [StaffReportsController::class, 'data'])->name('reports.data');

        // ── Expiry Tracking (StaffExpiryController) ──────────────────────
        // Same screen as the admin expiry page.
        Route::get('/expiry', [StaffExpiryController::class, 'index'])->name('expiry');

        // ── Settings (StaffSettingsController) ───────────────────────────
        Route::get('/settings', [StaffSettingsController::class, 'index'])->name('settings');
        // ── Activity Log feed (StaffSettingsController, JSON) ─────────────
        Route::get('/settings/logs', [StaffSettingsController::class, 'logs'])->name('settings.logs');
    });
    Route::middleware(['auth', 'throttle:10,1'])->group(function () {
    Route::post('/orders/{order}/sms', [OrderSmsController::class, 'store']);
    Route::get('/orders/{order}/sms', [OrderSmsController::class, 'show']);
});
});

});