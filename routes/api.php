<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DeviceTypeController;
use App\Http\Controllers\BrandController;
use App\Http\Controllers\ConditionController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\VariantController;
use App\Http\Controllers\PartController;
use App\Http\Controllers\FileController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\FeatureController;
use App\Http\Controllers\TagController;
use App\Http\Controllers\CustomerController;

Route::middleware('api')->prefix('v1')->group(function () {
   // Brand Routes
    Route::get('brands', [BrandController::class, 'index']);
    Route::get('brands/{brand}', [BrandController::class, 'show']);

    // Feature and tag CRUD routes from the BestRepair API
    Route::get('features', [FeatureController::class, 'index']);
    Route::get('features/{feature}', [FeatureController::class, 'show']);
    Route::get('tags', [TagController::class, 'index']);
    Route::get('tags/{tag}', [TagController::class, 'show']);

    // Condition Routes
    Route::get('conditions', [ConditionController::class, 'index']);
    Route::get('conditions/{condition}', [ConditionController::class, 'show']);

    // Product Routes
    Route::get('products', [ProductController::class, 'index']);
    Route::get('products/{product}', [ProductController::class, 'show']);
    Route::post('products/calculate', [ProductController::class, 'calculatePrice']);
    Route::post('pricing/calculate', [ProductController::class, 'calculatePrice']);

    // Variant Routes
    Route::get('variants', [VariantController::class, 'index']);
    Route::get('variants/{variant}', [VariantController::class, 'show']);

    // Part Routes
    Route::get('parts', [PartController::class, 'index']);
    Route::get('parts/{part}', [PartController::class, 'show']);

    // File Routes
    Route::get('files', [FileController::class, 'index']);

    // Admin Routes
    Route::post('admin/login', [AdminController::class, 'login']);
    Route::middleware('auth:sanctum')->apiResource('admin/customers', CustomerController::class);

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::apiResource('brands', BrandController::class)->only(['store', 'update', 'destroy']);
        Route::apiResource('features', FeatureController::class)->only(['store', 'update', 'destroy']);
        Route::apiResource('tags', TagController::class)->only(['store', 'update', 'destroy']);
        Route::apiResource('conditions', ConditionController::class)->only(['store', 'update', 'destroy']);
        Route::apiResource('products', ProductController::class)->only(['store', 'update', 'destroy']);
        Route::apiResource('variants', VariantController::class)->only(['store', 'update', 'destroy']);
        Route::apiResource('parts', PartController::class)->only(['store', 'update', 'destroy']);
        Route::post('files', [FileController::class, 'store']);
        Route::delete('files', [FileController::class, 'destroy']);
    });

    // Analytics Ingestion Routes (Public)
    Route::prefix('analytics')->group(function () {
        Route::post('requests', [\App\Http\Controllers\Api\AnalyticsIngestionController::class, 'storeRequest']);
        Route::post('events', [\App\Http\Controllers\Api\AnalyticsIngestionController::class, 'storeEvent']);
    });

    // Diagnostics Ingestion Routes (Public)
    Route::prefix('diagnostics')->middleware('throttle:diagnostics')->group(function () {
        Route::post('hardware', [\App\Http\Controllers\Api\DiagnosticController::class, 'storeHardware']);
        Route::post('cosmetic', [\App\Http\Controllers\Api\DiagnosticController::class, 'storeCosmetic']);
    });

    // Protected Catalog Routes (Repairs & Accessories)
    Route::middleware('auth:sanctum')->group(function () {
        Route::apiResource('repair-categories', \App\Http\Controllers\Api\RepairCategoryController::class)->only(['index', 'show']);
        Route::apiResource('repair-subcategories', \App\Http\Controllers\Api\RepairSubcategoryController::class)->only(['index', 'show']);
        Route::apiResource('repair-prices', \App\Http\Controllers\Api\RepairPriceController::class)->only(['index', 'show']);
        
        Route::apiResource('accessory-categories', \App\Http\Controllers\Api\AccessoryCategoryController::class)->only(['index', 'show']);
        Route::apiResource('accessories', \App\Http\Controllers\Api\AccessoryController::class)->only(['index', 'show']);
    });


    // Laptop trade-in (Public: customers have no account; the token in decide opens only their own request)
    Route::prefix('laptop-trade-in')->controller(\App\Http\Controllers\LaptopTradeInController::class)->group(function () {
        Route::get('options', 'options')->middleware('throttle:laptop-read');
        Route::post('estimate', 'estimate')->middleware('throttle:laptop-read');
        Route::post('requests', 'store')->middleware('throttle:laptop-submit');
        Route::post('requests/{id}/decision', 'decide')->whereNumber('id')->middleware('throttle:laptop-read');
    });

    // Trade-in Request Routes (Protected)
    Route::middleware('auth:sanctum')->group(function () {
        Route::apiResource('trade-in-requests', \App\Http\Controllers\TradeInRequestController::class);
    });

    // Analytics Admin Routes (Protected)
    Route::middleware('auth:sanctum')->prefix('admin/analytics')->group(function () {
        Route::get('performance', [\App\Http\Controllers\Api\Admin\AnalyticsQueryController::class, 'performance']);
        Route::get('traffic', [\App\Http\Controllers\Api\Admin\AnalyticsQueryController::class, 'traffic']);
        Route::get('endpoints/top', [\App\Http\Controllers\Api\Admin\AnalyticsQueryController::class, 'topEndpoints']);
        Route::get('tradeins/summary', [\App\Http\Controllers\Api\Admin\AnalyticsQueryController::class, 'tradeinsSummary']);
        Route::get('tradeins/demand', [\App\Http\Controllers\Api\Admin\AnalyticsQueryController::class, 'tradeinsDemand']);
        Route::get('tradeins/conditions', [\App\Http\Controllers\Api\Admin\AnalyticsQueryController::class, 'tradeinsConditions']);
        Route::get('geography', [\App\Http\Controllers\Api\Admin\AnalyticsQueryController::class, 'geography']);
        Route::get('devices', [\App\Http\Controllers\Api\Admin\AnalyticsQueryController::class, 'devices']);
    });

    // Audit Logs Routes (Protected, Super Admin Only)
    // EnsureFrontendRequestsAreStateful allows the Filament web session cookie to satisfy auth:sanctum
    Route::middleware([\Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful::class, 'auth:sanctum', \App\Http\Middleware\EnsureSuperAdmin::class])->prefix('admin/audit-logs')->group(function () {
        Route::get('summary', [\App\Http\Controllers\Api\Admin\AuditLogController::class, 'summary']);
        Route::get('export', [\App\Http\Controllers\Api\Admin\AuditLogController::class, 'export']);
        Route::get('/', [\App\Http\Controllers\Api\Admin\AuditLogController::class, 'index']);
        Route::get('{uuid}', [\App\Http\Controllers\Api\Admin\AuditLogController::class, 'show']);
        Route::delete('{uuid}', [\App\Http\Controllers\Api\Admin\AuditLogController::class, 'destroy']);
    });
});

// Reviewed labels for the training project (machine-to-machine, a key of its own)
Route::prefix('v1/grading/export')->middleware(['throttle:grading-export', \App\Http\Middleware\EnsureGradingExportKey::class])->group(function () {
    Route::get('labels', [\App\Http\Controllers\Grading\GradingExportController::class, 'labels']);
    Route::get('drawing/{split}', [\App\Http\Controllers\Grading\GradingExportController::class, 'drawing'])->whereIn('split', ['test', 'train', 'val']);
});

// Vendor B2B API (machine-to-machine, Passport Client Credentials Grant)
Route::prefix('v1/vendor')->middleware(['vendor.context', 'throttle:vendor-api'])->group(function () {
    Route::get('products', [\App\Http\Controllers\Api\V1\Vendor\ProductController::class, 'index']);
    Route::get('products/{product}/variants', [\App\Http\Controllers\Api\V1\Vendor\VariantController::class, 'index']);
    Route::get('parts', [\App\Http\Controllers\Api\V1\Vendor\PartController::class, 'index']);
    Route::post('calculate', [\App\Http\Controllers\Api\V1\Vendor\CalculateController::class, 'store']);
    Route::get('questionnaires/trade-in', [\App\Http\Controllers\Api\V1\Vendor\QuestionnaireController::class, 'tradeIn']);
});

// Embeddable widget API (public embed key, no OAuth secret exposed to the browser)
Route::prefix('v1/vendor/public')->middleware(['embed.context', 'throttle:vendor-api'])->group(function () {
    Route::get('products', [\App\Http\Controllers\Api\V1\Vendor\ProductController::class, 'index']);
    Route::get('products/{product}/variants', [\App\Http\Controllers\Api\V1\Vendor\VariantController::class, 'index']);
    Route::get('parts', [\App\Http\Controllers\Api\V1\Vendor\PartController::class, 'index']);
    Route::post('calculate', [\App\Http\Controllers\Api\V1\Vendor\CalculateController::class, 'store']);
    Route::get('questionnaires/trade-in', [\App\Http\Controllers\Api\V1\Vendor\QuestionnaireController::class, 'tradeIn']);
});
