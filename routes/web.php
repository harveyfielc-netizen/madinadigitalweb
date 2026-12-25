<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\AboutController;
use App\Http\Controllers\MidtransController;
use App\Http\Controllers\OrderTrackingController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\AccountOrderController;
use App\Http\Controllers\Auth\CustomerAuthController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\BankTransferController;
use App\Http\Controllers\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Admin\ContactMessageController as AdminContactController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\ProductionController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\OrderFileController;
use App\Http\Controllers\Admin\UserController;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');
Route::get('/tentang-kami', [AboutController::class, 'index'])->name('about');
Route::view('/cara-pemesanan', 'pages.how-to-order')->name('how-to-order');
Route::get('/produk', [ProductController::class, 'index'])->name('products.index');
Route::get('/produk/{slug}', [ProductController::class, 'show'])->name('products.show');
Route::get('/keranjang', [CartController::class, 'index'])->name('cart.index');
Route::post('/keranjang/tambah/{product}', [CartController::class, 'store'])->name('cart.store');
Route::patch('/keranjang/jumlah/{key}', [CartController::class, 'updateQuantity'])->name('cart.update');
Route::post('/keranjang/hapus/{key}', [CartController::class, 'destroy'])->name('cart.destroy');
Route::middleware('guest')->group(function () {
    Route::get('/daftar', [CustomerAuthController::class, 'showRegister'])->name('register');
    Route::post('/daftar', [CustomerAuthController::class, 'register'])->middleware('throttle:6,1')->name('register.submit');
    Route::get('/masuk', [CustomerAuthController::class, 'showLogin'])->name('login');
    Route::post('/masuk', [CustomerAuthController::class, 'login'])->middleware('throttle:6,1')->name('login.submit');
    Route::get('/lupa-password', [PasswordResetController::class, 'showForgot'])->name('password.request');
    Route::post('/lupa-password', [PasswordResetController::class, 'sendLink'])->middleware('throttle:6,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showReset'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:6,1')->name('password.update');
});



Route::middleware('auth')->group(function () {
    Route::post('/keluar', [CustomerAuthController::class, 'logout'])->name('logout');
    Route::get('/verifikasi-email', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/verifikasi-email/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('/verifikasi-email/kirim-ulang', [EmailVerificationController::class, 'send'])
        ->middleware('throttle:6,1')->name('verification.send');
    // Checkout wajib login.
    Route::get('/checkout', [CheckoutController::class, 'index'])->middleware('verified')->name('checkout.index');
    Route::post('/checkout', [CheckoutController::class, 'store'])->middleware('verified')->name('checkout.store');
    Route::get('/akun/profil', [ProfileController::class, 'index'])->name('account.profile');
    Route::patch('/akun/profil', [ProfileController::class, 'updateProfile'])->name('account.profile.update');
    Route::post('/akun/alamat', [ProfileController::class, 'storeAddress'])->name('account.addresses.store');
    Route::patch('/akun/alamat/{address}/utama', [ProfileController::class, 'setDefaultAddress'])->name('account.addresses.default');
    Route::delete('/akun/alamat/{address}', [ProfileController::class, 'destroyAddress'])->name('account.addresses.destroy');
    Route::get('/akun/pesanan', [AccountOrderController::class, 'index'])->name('account.orders');
    Route::get('/akun/pesanan/{order:order_number}', [AccountOrderController::class, 'show'])->name('account.orders.show');
    Route::get('/akun/pesanan/{order:order_number}/invoice', [AccountOrderController::class, 'invoice'])->name('account.orders.invoice');
    Route::post('/akun/pesanan/{order:order_number}/bukti-transfer', [BankTransferController::class, 'submitProof'])->middleware('throttle:5,1')->name('bank-transfer.proof');
    Route::post('/akun/pesanan/{order:order_number}/bayar-midtrans', [MidtransController::class, 'pay'])->middleware('throttle:5,1')->name('midtrans.pay');
    Route::get('/midtrans/selesai', [MidtransController::class, 'finish'])->name('midtrans.finish');
});
Route::post('/midtrans/notifikasi', [MidtransController::class, 'notification'])->name('midtrans.notification');
Route::get('/cek-pesanan', [OrderTrackingController::class, 'index'])->name('orders.track');
Route::post('/cek-pesanan', [OrderTrackingController::class, 'show'])->middleware('throttle:5,1')->name('orders.track.submit');
Route::get('/kontak', [ContactController::class, 'index'])->name('contact');
Route::post('/kontak', [ContactController::class, 'store'])->name('contact.store');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AdminAuthController::class, 'login'])->middleware('throttle:6,1')->name('login.submit');
    Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');
    Route::middleware(['admin'])->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::middleware('role:owner')->group(function () { Route::resource('pengguna', UserController::class)->except(['show'])->parameters(['pengguna' => 'user'])->names('users'); });
        Route::middleware('role:owner,admin_cs')->group(function () {
            Route::resource('produk', AdminProductController::class)->except(['show']);
            Route::get('/pesan-kontak', [AdminContactController::class, 'index'])->name('contacts.index');
            Route::patch('/pesan-kontak/{contactMessage}/baca', [AdminContactController::class, 'toggleRead'])->name('contacts.read');
            Route::delete('/pesan-kontak/{contactMessage}', [AdminContactController::class, 'destroy'])->name('contacts.destroy');
        });
        Route::middleware('role:owner,admin_cs,finance,production')->group(function () { Route::get('/file-pesanan/{file}', [OrderFileController::class, 'download'])->name('orders.files.download'); });
        Route::middleware('role:owner,admin_cs,finance')->group(function () { Route::get('/pesanan', [AdminOrderController::class, 'index'])->name('orders.index'); Route::get('/pesanan/{order}/invoice', [AdminOrderController::class, 'invoice'])->name('orders.invoice'); Route::get('/pesanan/{order}/bukti-transfer', [BankTransferController::class, 'downloadProof'])->name('orders.payment-proof'); });
        Route::middleware('role:owner,admin_cs')->group(function () { Route::patch('/pesanan/{order}/total', [AdminOrderController::class, 'updateTotals'])->name('orders.total'); });
        Route::middleware('role:owner,finance')->group(function () { Route::patch('/pesanan/{order}/verifikasi-pembayaran', [AdminOrderController::class, 'verifyPayment'])->name('orders.payment.verify'); });
        Route::middleware('role:owner,admin_cs,production')->group(function () { Route::patch('/pesanan/{order}/status', [AdminOrderController::class, 'updateStatus'])->name('orders.status'); Route::patch('/pesanan/{order}/resi', [AdminOrderController::class, 'updateTracking'])->name('orders.tracking'); Route::get('/produksi', [ProductionController::class, 'index'])->name('production.index'); });
        Route::middleware('role:owner,finance')->group(function () { Route::patch('/item-pesanan/{item}/biaya', [AdminOrderController::class, 'updateCosts'])->name('orders.costs'); Route::get('/laporan', [ReportController::class, 'index'])->name('reports.index'); });
    });
});
