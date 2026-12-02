<?php

use App\Http\Controllers\Admin\BankInterTransferController;
use App\Http\Controllers\Admin\AccountExpenseController;
use App\Http\Controllers\Admin\AccountHeadController;
use App\Http\Controllers\Admin\AccountHeadTypeController;
use App\Http\Controllers\Admin\ApiReceivedBrandController;
use App\Http\Controllers\Admin\ApiContentController;
use App\Http\Controllers\Admin\ApiProcessedController;
use App\Http\Controllers\Admin\ApiReceivedImageController;
use App\Http\Controllers\Admin\ApiSettingsController;
use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CouponController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\CustomerLedgerController;
use App\Http\Controllers\Admin\CustomerPaymentController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\FinancialReportController;
use App\Http\Controllers\Admin\FooterLinkController;
use App\Http\Controllers\Admin\HomeBannerController;
use App\Http\Controllers\Admin\HomeFeatureController;
use App\Http\Controllers\Admin\HomepageController;
use App\Http\Controllers\Admin\HomeSliderController;
use App\Http\Controllers\Admin\PageController;
use App\Http\Controllers\Admin\NewsletterSubscriberController;
use App\Models\User;
use App\Http\Controllers\Admin\FrontendBuildController;
use App\Http\Controllers\Admin\CacheClearController;
use App\Http\Controllers\Admin\DatabaseResetController;
use App\Http\Controllers\Admin\MigrationController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\OrderTransferSettingController;
use App\Http\Controllers\Admin\PaymentBankController;
use App\Http\Controllers\Admin\ProductBulkController;
use App\Http\Controllers\Admin\ProductBulkKa2dController;
use App\Http\Controllers\Admin\ProductBulkL2dController;
use App\Http\Controllers\Admin\ProductBulkManualController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ShippingChargeController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\ShippingSettingsController;
use App\Http\Controllers\Admin\ShopPageBrandController;
use App\Http\Controllers\Admin\ShopPageController;
use App\Http\Controllers\Admin\ShopPageProductController;
use App\Http\Controllers\Admin\WatermarkSettingsController;
use App\Http\Controllers\Admin\SslCommerzSettingsController;
use App\Http\Controllers\Admin\StorageLinkController;
use App\Http\Controllers\Admin\TerminalController;
use App\Http\Controllers\Admin\TransactionController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\WishlistController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('admin.guest')->group(function () {
        Route::get('login', [AuthController::class, 'showLogin'])->name('login');
        Route::post('login', [AuthController::class, 'login'])->name('login.submit');
    });

    Route::middleware(['auth', 'admin', 'admin.activity'])->group(function () {
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');

        Route::middleware('admin.feature:dashboard')->group(function () {
            Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        });

        Route::middleware('admin.feature:homepage')->group(function () {
            Route::get('homepage', [HomepageController::class, 'index'])->name('homepage.index');
            Route::resource('homepage/sliders', HomeSliderController::class)->except(['show'])->names('homepage.sliders')->parameters(['sliders' => 'slider']);
            Route::resource('homepage/banners', HomeBannerController::class)->except(['show'])->names('homepage.banners')->parameters(['banners' => 'banner']);
            Route::resource('homepage/features', HomeFeatureController::class)->except(['show'])->names('homepage.features')->parameters(['features' => 'feature']);
            Route::resource('homepage/footer-links', FooterLinkController::class)->except(['show'])->names('homepage.footer-links')->parameters(['footer-links' => 'footerLink']);
            Route::resource('pages', PageController::class)->except(['show'])->names('pages');
            Route::get('newsletter', [NewsletterSubscriberController::class, 'index'])->name('newsletter.index');
            Route::delete('newsletter/{newsletterSubscriber}', [NewsletterSubscriberController::class, 'destroy'])->name('newsletter.destroy');
        });

        Route::middleware('admin.feature:products')->group(function () {
            Route::delete('products/batch', [ProductController::class, 'destroyBatch'])->name('products.destroy-batch');
            Route::get('products/bulk', [ProductBulkController::class, 'create'])->name('products.bulk.create');
            Route::post('products/bulk', [ProductBulkController::class, 'store'])->name('products.bulk.store');
            Route::get('products/bulk/calculate-prices', [ProductBulkController::class, 'calculatePrices'])->name('products.bulk.calculate-prices');
            Route::get('products/bulk-l2d', [ProductBulkL2dController::class, 'create'])->name('products.bulk-l2d.create');
            Route::post('products/bulk-l2d', [ProductBulkL2dController::class, 'store'])->name('products.bulk-l2d.store');
            Route::get('products/bulk-l2d/calculate-prices', [ProductBulkL2dController::class, 'calculatePrices'])->name('products.bulk-l2d.calculate-prices');
            Route::get('products/bulk-ka2d', [ProductBulkKa2dController::class, 'create'])->name('products.bulk-ka2d.create');
            Route::post('products/bulk-ka2d', [ProductBulkKa2dController::class, 'store'])->name('products.bulk-ka2d.store');
            Route::get('products/bulk-ka2d/calculate-prices', [ProductBulkKa2dController::class, 'calculatePrices'])->name('products.bulk-ka2d.calculate-prices');
            Route::get('products/bulk-manual', [ProductBulkManualController::class, 'create'])->name('products.bulk-manual.create');
            Route::post('products/bulk-manual', [ProductBulkManualController::class, 'store'])->name('products.bulk-manual.store');
            Route::resource('products', ProductController::class)->except(['show']);
        });

        Route::middleware('admin.feature:products')->group(function () {
            Route::get('shipping-charges', [ShippingChargeController::class, 'index'])->name('shipping-charges.index');
            Route::post('shipping-charges', [ShippingChargeController::class, 'store'])->name('shipping-charges.store');
            Route::put('shipping-charges/conversion-rate', [ShippingChargeController::class, 'updateConversionRate'])->name('shipping-charges.conversion-rate');
            Route::put('shipping-charges/gbp-conversion-rate', [ShippingChargeController::class, 'updateGbpConversionRate'])->name('shipping-charges.gbp-conversion-rate');
            Route::put('shipping-charges/karachi-settings', [ShippingChargeController::class, 'updateKarachiSettings'])->name('shipping-charges.karachi-settings');
            Route::put('shipping-charges/{shippingCharge}', [ShippingChargeController::class, 'update'])->name('shipping-charges.update');
            Route::delete('shipping-charges/{shippingCharge}', [ShippingChargeController::class, 'destroy'])->name('shipping-charges.destroy');
        });

        Route::middleware('admin.feature:categories')->group(function () {
            Route::post('categories/sync-received', [CategoryController::class, 'syncFromReceived'])->name('categories.sync-received');
            Route::resource('categories', CategoryController::class)->except(['show']);
        });

        Route::middleware('admin.feature:users')->group(function () {
            Route::resource('users', UserController::class)->except(['show']);
        });

        Route::middleware('admin.feature:activity_logs')->group(function () {
            Route::get('activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index');
        });

        Route::middleware('admin.feature:customers')->group(function () {
            Route::bind('customer', fn (string $value) => User::customers()->findOrFail($value));
            Route::resource('customers', CustomerController::class)->except(['show']);
            Route::get('customers/{customer}/orders-for-payment', [CustomerPaymentController::class, 'customerOrders'])->name('customers.orders-for-payment');
            Route::get('customer-ledgers', [CustomerLedgerController::class, 'index'])->name('customer-ledgers.index');
            Route::get('customer-ledgers/{customer}', [CustomerLedgerController::class, 'show'])->name('customer-ledgers.show');
        });

        Route::middleware('admin.feature:roles')->group(function () {
            Route::resource('roles', RoleController::class)->except(['show']);
            Route::patch('roles/{role}/status', [RoleController::class, 'toggleStatus'])->name('roles.status');
        });

        Route::middleware('admin.feature:transactions')->group(function () {
            Route::get('transactions', [TransactionController::class, 'index'])->name('transactions.index');
            Route::get('transactions/{transaction}', [TransactionController::class, 'show'])->name('transactions.show');
            Route::post('transactions/{transaction}/approve', [TransactionController::class, 'approve'])->name('transactions.approve');
            Route::post('transactions/{transaction}/reject', [TransactionController::class, 'reject'])->name('transactions.reject');
        });

        Route::middleware('admin.feature:account_heads')->group(function () {
            Route::get('bank-payments/create', [CustomerPaymentController::class, 'create'])->name('bank-payments.create');
            Route::post('bank-payments', [CustomerPaymentController::class, 'store'])->name('bank-payments.store');
            Route::get('payment-banks/{paymentBank}/customer-payments', [CustomerPaymentController::class, 'bankPayments'])->name('payment-banks.customer-payments');
            Route::get('bank-inter-transfers', [BankInterTransferController::class, 'index'])->name('bank-inter-transfers.index');
            Route::get('bank-inter-transfers/create', [BankInterTransferController::class, 'create'])->name('bank-inter-transfers.create');
            Route::post('bank-inter-transfers', [BankInterTransferController::class, 'store'])->name('bank-inter-transfers.store');
        });

        Route::middleware('admin.feature:payment_banks')->group(function () {
            Route::get('payment-banks', [PaymentBankController::class, 'index'])->name('payment-banks.index');
            Route::post('payment-banks', [PaymentBankController::class, 'store'])->name('payment-banks.store');
            Route::put('payment-banks/{paymentBank}', [PaymentBankController::class, 'update'])->name('payment-banks.update');
            Route::delete('payment-banks/{paymentBank}', [PaymentBankController::class, 'destroy'])->name('payment-banks.destroy');
        });

        Route::middleware('admin.feature:api_settings')->group(function () {
            Route::get('api-settings', [ApiSettingsController::class, 'index'])->name('api-settings.index');
            Route::put('api-settings/webhook', [ApiSettingsController::class, 'updateWebhook'])->name('api-settings.webhook');
            Route::post('api-settings/sources', [ApiSettingsController::class, 'storeSource'])->name('api-settings.sources.store');
            Route::post('api-settings/sources/generate', [ApiSettingsController::class, 'generateSource'])->name('api-settings.sources.generate');
            Route::put('api-settings/sources/{source}', [ApiSettingsController::class, 'updateSource'])->name('api-settings.sources.update');
            Route::delete('api-settings/sources/{source}', [ApiSettingsController::class, 'destroySource'])->name('api-settings.sources.destroy');
        });

        Route::middleware('admin.feature:api_content')->group(function () {
            Route::get('content', [ApiContentController::class, 'index'])->name('content.index');
            Route::post('content/repair-images', [ApiContentController::class, 'repairImages'])->name('content.repair-images');
            Route::post('content/batch/process', [ApiContentController::class, 'processBatch'])->name('content.process-batch');
            Route::post('content/process-batch', [ApiContentController::class, 'processBatch']);
            Route::post('content/batch/delete', [ApiContentController::class, 'destroyBatch'])->name('content.destroy-batch');
            Route::get('content/{item}', [ApiContentController::class, 'show'])->whereNumber('item')->name('content.show');
            Route::put('content/{item}', [ApiContentController::class, 'update'])->whereNumber('item')->name('content.update');
            Route::post('content/{item}/delete', [ApiContentController::class, 'destroy'])->whereNumber('item')->name('content.destroy');
            Route::post('content/{item}/reimport', [ApiContentController::class, 'reimport'])->whereNumber('item')->name('content.reimport');
            Route::post('content/{item}/process', [ApiContentController::class, 'process'])->whereNumber('item')->name('content.process');
            Route::post('content/{item}/reject', [ApiContentController::class, 'reject'])->whereNumber('item')->name('content.reject');
        });

        Route::middleware('admin.feature:api_brands')->group(function () {
            Route::post('api-brands/sync', [ApiReceivedBrandController::class, 'syncFromReceived'])->name('api-brands.sync');
            Route::resource('api-brands', ApiReceivedBrandController::class)->except(['show'])->parameters(['api-brands' => 'apiBrand']);
        });

        Route::middleware('admin.feature:api_processed')->group(function () {
            Route::get('processed', [ApiProcessedController::class, 'index'])->name('processed.index');
            Route::get('processed/live/all', [ApiProcessedController::class, 'liveIndex'])->name('processed.live');
            Route::delete('processed/live/{item}', [ApiProcessedController::class, 'destroyLive'])->name('processed.destroy-live');
            Route::post('processed/live-batch', [ApiProcessedController::class, 'liveBatch'])->name('processed.live-batch');
            Route::post('processed/download-images', [ApiProcessedController::class, 'downloadImages'])->name('processed.download-images');
            Route::post('processed/download-filtered', [ApiProcessedController::class, 'downloadFiltered'])->name('processed.download-filtered');
            Route::get('received-images/{item}/processed', [ApiReceivedImageController::class, 'processed'])->name('received-images.processed');
            Route::delete('processed/batch', [ApiProcessedController::class, 'destroyBatch'])->name('processed.destroy-batch');
            Route::post('processed/purge-manual-products', [ApiProcessedController::class, 'purgeManualProducts'])->name('processed.purge-manual-products');
            Route::get('processed/{item}/download-image', [ApiProcessedController::class, 'downloadImage'])->whereNumber('item')->name('processed.download-image');
            Route::get('processed/{item}', [ApiProcessedController::class, 'show'])->whereNumber('item')->name('processed.show');
            Route::put('processed/{item}', [ApiProcessedController::class, 'update'])->whereNumber('item')->name('processed.update');
            Route::post('processed/{item}/live', [ApiProcessedController::class, 'live'])->whereNumber('item')->name('processed.live-item');
            Route::delete('processed/{item}', [ApiProcessedController::class, 'destroy'])->whereNumber('item')->name('processed.destroy');
        });

        Route::middleware('admin.feature:account_heads')->group(function () {
            Route::resource('account-heads', AccountHeadController::class)->except(['show'])->parameters(['account-heads' => 'accountHead']);
            Route::resource('account-types', AccountHeadTypeController::class)->except(['show'])->parameters(['account-types' => 'accountType']);
            Route::resource('account-expenses', AccountExpenseController::class)->except(['show'])->parameters(['account-expenses' => 'expense']);
        });

        Route::middleware('admin.feature:orders')->group(function () {
            Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
            Route::get('orders/create', [OrderController::class, 'create'])->name('orders.create');
            Route::post('orders', [OrderController::class, 'store'])->name('orders.store');
            Route::get('orders/transfer-settings', [OrderTransferSettingController::class, 'edit'])->name('orders.transfer-settings.edit');
            Route::get('orders/transfer-scripts', [OrderTransferSettingController::class, 'scripts'])->name('orders.transfer-settings.scripts');
            Route::put('orders/transfer-settings', [OrderTransferSettingController::class, 'update'])->name('orders.transfer-settings.update');
            Route::post('orders/transfer-settings/generate', [OrderTransferSettingController::class, 'generate'])->name('orders.transfer-settings.generate');
            Route::get('orders/{order}/edit', [OrderController::class, 'edit'])->name('orders.edit');
            Route::get('orders/{order}/invoice', [OrderController::class, 'invoice'])->name('orders.invoice');
            Route::get('orders/{order}/invoice/download', [OrderController::class, 'invoiceDownload'])->name('orders.invoice.download');
            Route::put('orders/{order}', [OrderController::class, 'update'])->name('orders.update');
            Route::get('orders/{order}', [OrderController::class, 'show'])->name('orders.show');
            Route::patch('orders/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.status');
            Route::patch('orders/{order}/receiver-status', [OrderController::class, 'updateReceiverStatus'])->name('orders.receiver-status');
            Route::post('orders/{order}/approve', [OrderController::class, 'approve'])->name('orders.approve');
            Route::post('orders/{order}/retransfer', [OrderController::class, 'retransfer'])->name('orders.retransfer');
            Route::post('orders/{order}/payments', [OrderController::class, 'storePayment'])->name('orders.payments.store');
            Route::delete('orders/{order}', [OrderController::class, 'destroy'])->name('orders.destroy');

            Route::get('wishlists', [WishlistController::class, 'index'])->name('wishlists.index');
            Route::delete('wishlists/{wishlist}', [WishlistController::class, 'destroy'])->name('wishlists.destroy');
        });

        Route::middleware('admin.feature:coupons')->group(function () {
            Route::resource('coupons', CouponController::class)->except(['show']);
        });

        Route::middleware('admin.feature:shop_page')->group(function () {
            Route::get('shop-page', [ShopPageController::class, 'edit'])->name('shop-page.edit');
            Route::put('shop-page', [ShopPageController::class, 'update'])->name('shop-page.update');
            Route::get('shop-page/products', [ShopPageProductController::class, 'edit'])->name('shop-page.products.edit');
            Route::put('shop-page/products', [ShopPageProductController::class, 'update'])->name('shop-page.products.update');
            Route::get('shop-page/brands', [ShopPageBrandController::class, 'edit'])->name('shop-page.brands.edit');
            Route::put('shop-page/brands', [ShopPageBrandController::class, 'update'])->name('shop-page.brands.update');
        });

        Route::middleware('admin.feature:reports')->group(function () {
            Route::get('reports', [FinancialReportController::class, 'index'])->name('reports.index');
            Route::get('reports/profit-loss', [FinancialReportController::class, 'profitLoss'])->name('reports.profit-loss');
            Route::get('reports/sales', [FinancialReportController::class, 'sales'])->name('reports.sales');
            Route::get('reports/balance-sheet', [FinancialReportController::class, 'balanceSheet'])->name('reports.balance-sheet');
            Route::get('reports/ledger', [FinancialReportController::class, 'ledger'])->name('reports.ledger');
            Route::get('reports/bank-balances', [FinancialReportController::class, 'bankBalances'])->name('reports.bank-balances');
        });

        Route::middleware('admin.feature:shipping')->group(function () {
            Route::get('shipping', [ShippingSettingsController::class, 'edit'])->name('shipping.edit');
            Route::put('shipping', [ShippingSettingsController::class, 'update'])->name('shipping.update');
        });

        Route::middleware('admin.feature:settings')->group(function () {
            Route::get('settings', fn () => redirect()->route('admin.settings.branding.edit'))->name('settings.edit');

            foreach (array_keys(SettingsController::SECTIONS) as $section) {
                $routeKey = str_replace('-', '_', $section);

                Route::get("settings/{$section}", fn () => app(SettingsController::class)->edit($section))
                    ->name("settings.{$routeKey}.edit");
                Route::put("settings/{$section}", fn (Request $request) => app(SettingsController::class)->update($request, $section))
                    ->name("settings.{$routeKey}.update");
            }

            Route::get('settings/watermark', [WatermarkSettingsController::class, 'edit'])->name('settings.watermark.edit');
            Route::post('settings/watermark/logo', [WatermarkSettingsController::class, 'uploadLogo'])->name('settings.watermark.logo');
            Route::put('settings/watermark/logo-scale', [WatermarkSettingsController::class, 'updateLogoScale'])->name('settings.watermark.logo-scale');

            Route::get('ssl-settings', [SslCommerzSettingsController::class, 'edit'])->name('ssl-settings.edit');
            Route::put('ssl-settings', [SslCommerzSettingsController::class, 'update'])->name('ssl-settings.update');
        });

        Route::middleware('admin.feature:terminal')->group(function () {
            Route::get('terminal', [TerminalController::class, 'index'])->name('terminal.index');
        });

        Route::middleware('admin.feature:storage_link')->group(function () {
            Route::get('storage-link', [StorageLinkController::class, 'index'])->name('storage-link.index');
            Route::post('storage-link', [StorageLinkController::class, 'store'])->name('storage-link.store');
        });

        Route::middleware('admin.feature:database_migration')->group(function () {
            Route::get('migration', [MigrationController::class, 'index'])->name('migration.index');
            Route::post('migration', [MigrationController::class, 'store'])->name('migration.store');
        });

        Route::middleware('admin.feature:cache_clear')->group(function () {
            Route::get('cache-clear', [CacheClearController::class, 'index'])->name('cache-clear.index');
            Route::post('cache-clear', [CacheClearController::class, 'store'])->name('cache-clear.store');
        });

        Route::middleware('admin.feature:database_reset')->group(function () {
            Route::get('database-reset', [DatabaseResetController::class, 'index'])->name('database-reset.index');
            Route::post('database-reset', [DatabaseResetController::class, 'store'])->name('database-reset.store');
        });

        Route::middleware('admin.feature:npm_build')->group(function () {
            Route::get('frontend-build', [FrontendBuildController::class, 'index'])->name('frontend-build.index');
            Route::post('frontend-build', [FrontendBuildController::class, 'store'])->name('frontend-build.store');
            Route::post('frontend-build/upload', [FrontendBuildController::class, 'upload'])->name('frontend-build.upload');
        });
    });
});
