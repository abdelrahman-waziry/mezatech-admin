<?php

use App\Http\Controllers\Api\V1\Vendor\CalculateController;
use App\Http\Controllers\Api\V1\Vendor\PartController;
use App\Http\Controllers\Api\V1\Vendor\ProductController;
use App\Http\Controllers\Api\V1\Vendor\QuestionnaireController;
use App\Http\Controllers\Api\V1\Vendor\VariantController;
use App\Http\Controllers\TradeInPhotoController;
use App\Http\Controllers\Vendor\Auth\RegisteredVendorController;
use App\Http\Controllers\Vendor\Auth\VendorLoginController;
use App\Http\Controllers\Vendor\CredentialController;
use App\Http\Controllers\Vendor\DashboardController;
use App\Http\Middleware\EnsureVendorIsActive;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Health check endpoint for Wasmer
Route::get('/health', function () {
    return response()->json(['status' => 'healthy'], 200);
});

Route::get('/docs', function () {
    return view('swagger');
});

// Cosmetic Grading moved from the admin to the Data Hub. Old links keep working.
Route::get('/admin/cosmetic-grading/{path}', function (Request $request, string $path) {
    $query = $request->getQueryString();

    return redirect('/hub/cosmetic-grading/'.$path.($query === null ? '' : '?'.$query));
})->where('path', '(photos|review|batches)(/.*)?');

// Checks the staff member's access to the request itself.
Route::get('/trade-in-photos/{photo}', TradeInPhotoController::class)->name('trade-in-photos.show');

Route::middleware('guest:vendor')->group(function () {
    Route::get('/register-vendor', [RegisteredVendorController::class, 'create'])->name('vendor.register');
    Route::post('/register-vendor', [RegisteredVendorController::class, 'store']);
    Route::get('/vendor-login', [VendorLoginController::class, 'create'])->name('vendor.login');
    Route::post('/vendor-login', [VendorLoginController::class, 'store']);
});

Route::middleware('auth:vendor')->prefix('vendor')->name('vendor.')->group(function () {
    Route::post('/logout', [VendorLoginController::class, 'destroy'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/embed-key', [DashboardController::class, 'generateEmbedKey'])->name('embed-key.store');
    Route::post('/credentials', [CredentialController::class, 'store'])->name('credentials.store');

    // The dashboard's live widget preview: the same endpoints as /api/v1/vendor/public, but authenticated by
    // the session, so it works before an embed key exists and whatever the allowed origins are.
    Route::prefix('widget-preview')->middleware([EnsureVendorIsActive::class, 'throttle:vendor-api'])->group(function () {
        Route::get('/products', [ProductController::class, 'index']);
        Route::get('/products/{product}/variants', [VariantController::class, 'index']);
        Route::get('/parts', [PartController::class, 'index']);
        Route::get('/questionnaires/trade-in', [QuestionnaireController::class, 'tradeIn']);
        // The widget sends no CSRF token. Calculating a price stores nothing, so there is nothing to forge.
        Route::post('/calculate', [CalculateController::class, 'store'])->withoutMiddleware(ValidateCsrfToken::class);
    });
});

