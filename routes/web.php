<?php
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\VendorController as AdminVendorController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\PromotionController as AdminPromotionController;
use App\Http\Controllers\Delivery\DeliveryController;
use App\Http\Controllers\ProfileController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Vendor\DashboardController as VendorDashboardController;
use App\Http\Controllers\Vendor\PromotionController;
use App\Http\Controllers\Vendor\ShopProfileController;
use App\Http\Controllers\Client\CartController;
use App\Http\Controllers\StoreController;
use App\Http\Controllers\Client\CheckoutController;
use App\Http\Controllers\Client\InvoiceController;
use App\Http\Controllers\PromotionDetailsController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\CatalogueController;
use App\Http\Controllers\Client\OrderController;
use App\Http\Controllers\Vendor\OrderController as VendorOrderController;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/deals', [CatalogueController::class, 'index'])->name('catalogue.index');

// Delivery, cash on delivery and contact information
Route::view('/help', 'help')->name('help');

// US-18: vendor public store page (approved shops only)
Route::get('/stores/{vendor:slug}', [StoreController::class, 'show'])->name('stores.show');

// US-17: promotion details page
Route::get('/promotions/{promotion:slug}', [PromotionDetailsController::class, 'show'])->name('promotions.show');

// Breeze sends everyone to /dashboard after login.
// This sends each role on to its own dashboard.

Route::get('/dashboard', function (Request $request) {
    return match ($request->user()->role->value) {
        'admin'    => redirect()->route('admin.dashboard'),
        'vendor'   => redirect()->route('vendor.dashboard'),
        'delivery' => redirect()->route('delivery.dashboard'),
        default    => redirect()->route('client.dashboard'),
    };
})->middleware(['auth', 'verified'])->name('dashboard');
Route::middleware(['auth', 'verified', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {

    // US-29: dashboard with the sales report
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
    // Category management
    Route::resource('categories', CategoryController::class)->except(['show']);
    // US-07 Vendor approvals
    Route::get('/vendors', [AdminVendorController::class, 'index'])->name('vendors.index');
    Route::patch('/vendors/{vendor}/approve', [AdminVendorController::class, 'approve'])->name('vendors.approve');
    Route::patch('/vendors/{vendor}/reject', [AdminVendorController::class, 'reject'])->name('vendors.reject');
    Route::patch('/vendors/{vendor}/suspend', [AdminVendorController::class, 'suspend'])->name('vendors.suspend');
    Route::patch('/categories/{category}/toggle', [CategoryController::class, 'toggle'])->name('categories.toggle');

    // US-08 / US-10 Users and delivery managers
    Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
    Route::patch('/users/{user}/suspend', [AdminUserController::class, 'suspend'])->name('users.suspend');
    Route::patch('/users/{user}/reactivate', [AdminUserController::class, 'reactivate'])->name('users.reactivate');
    Route::get('/users/delivery-managers/create', [AdminUserController::class, 'createDeliveryManager'])->name('users.delivery-managers.create');
    Route::post('/users/delivery-managers', [AdminUserController::class, 'storeDeliveryManager'])->name('users.delivery-managers.store');

    // US-19 Block or feature any promotion
    Route::get('/promotions', [AdminPromotionController::class, 'index'])->name('promotions.index');
    Route::patch('/promotions/{promotion}/block', [AdminPromotionController::class, 'block'])->name('promotions.block');
    Route::patch('/promotions/{promotion}/unblock', [AdminPromotionController::class, 'unblock'])->name('promotions.unblock');
    Route::patch('/promotions/{promotion}/feature', [AdminPromotionController::class, 'feature'])->name('promotions.feature');
    Route::patch('/promotions/{promotion}/unfeature', [AdminPromotionController::class, 'unfeature'])->name('promotions.unfeature');
    Route::patch('/promotions/{promotion}/order', [AdminPromotionController::class, 'order'])->name('promotions.order');

    // US-26 All orders and delivery assignment
    Route::get('/orders', [AdminOrderController::class, 'index'])->name('orders.index');
    Route::patch('/orders/{order}/assign', [AdminOrderController::class, 'assign'])->name('orders.assign');
});

Route::middleware(['auth', 'verified', 'role:vendor'])->prefix('vendor')->name('vendor.')->group(function () {
    // US-29: dashboard with the sales report
    Route::get('/dashboard', [VendorDashboardController::class, 'index'])->name('dashboard');

    // US-11: Store profile
    Route::get('/shop', [ShopProfileController::class, 'edit'])->name('shop.edit');
    Route::patch('/shop', [ShopProfileController::class, 'update'])->name('shop.update');

    // US-12: Create promotions
    Route::get('/promotions/create', [PromotionController::class, 'create'])->name('promotions.create');
    Route::post('/promotions', [PromotionController::class, 'store'])->name('promotions.store');

    // US-13: Manage promotions
    Route::get('/promotions', [PromotionController::class, 'index'])->name('promotions.index');
    Route::get('/promotions/{promotion}/edit', [PromotionController::class, 'edit'])->name('promotions.edit');
    Route::patch('/promotions/{promotion}', [PromotionController::class, 'update'])->name('promotions.update');
    Route::delete('/promotions/{promotion}', [PromotionController::class, 'destroy'])->name('promotions.destroy');

    // US-25: my order items
    Route::get('/orders', [VendorOrderController::class, 'index'])->name('orders.index');
});

Route::middleware(['auth', 'verified', 'role:client'])->prefix('client')->name('client.')->group(function () {
    Route::view('/dashboard', 'client.dashboard')->name('dashboard');

    // US-22: Order history and tracking
    Route::get('/orders/{order?}', [OrderController::class, 'index'])
        ->whereNumber('order')
        ->name('orders.index');

    // US-24: Cancel pending order
    Route::patch('/orders/{order}/cancel', [OrderController::class, 'cancel'])
        ->whereNumber('order')
        ->name('orders.cancel');
});

// US-23: View and print invoice (the order's customer, or any admin)
Route::middleware(['auth', 'verified', 'role:client,admin'])->group(function () {
    Route::get('/client/invoices/{invoice}', [InvoiceController::class, 'show'])->name('client.invoices.show');
});

// US-20: Multi-vendor shopping cart
Route::middleware(['auth', 'verified', 'role:client'])->group(function () {
    Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
    Route::post('/cart', [CartController::class, 'store'])->name('cart.store');
    Route::patch('/cart/{cartItem}', [CartController::class, 'update'])->name('cart.update');
    Route::delete('/cart/{cartItem}', [CartController::class, 'destroy'])->name('cart.destroy');

    // US-21: Checkout
    Route::get('/checkout', [CheckoutController::class, 'create'])->name('checkout.create');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
});

Route::middleware(['auth', 'verified', 'role:delivery'])->prefix('delivery')->name('delivery.')->group(function () {
    // US-27: my deliveries, Pending → Shipped → Delivered
    Route::get('/dashboard', [DeliveryController::class, 'index'])->name('dashboard');
    Route::patch('/deliveries/{delivery}/ship', [DeliveryController::class, 'ship'])->name('deliveries.ship');
    Route::patch('/deliveries/{delivery}/deliver', [DeliveryController::class, 'deliver'])->name('deliveries.deliver');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
