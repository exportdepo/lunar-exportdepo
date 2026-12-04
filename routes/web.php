<?php

use App\Http\Controllers\SitemapController;
use App\Http\Controllers\StripeWebhookController;
use App\Livewire\Storefront\AboutPage;
use App\Livewire\Storefront\Auth\AccountOrdersPage;
use App\Livewire\Storefront\Auth\AccountPage;
use App\Livewire\Storefront\Auth\ForgotPasswordPage;
use App\Livewire\Storefront\Auth\LoginPage;
use App\Livewire\Storefront\Auth\RegisterPage;
use App\Livewire\Storefront\Auth\ResetPasswordPage;
use App\Livewire\Storefront\CartPage;
use App\Livewire\Storefront\CheckoutPage;
use App\Livewire\Storefront\CollectionPage;
use App\Livewire\Storefront\ContactPage;
use App\Livewire\Storefront\FaqPage;
use App\Livewire\Storefront\HomePage;
use App\Livewire\Storefront\OrderStatusPage;
use App\Livewire\Storefront\PrivacyPage;
use App\Livewire\Storefront\ProductPage;
use App\Livewire\Storefront\ProductsPage;
use App\Livewire\Storefront\ReturnsPage;
use App\Livewire\Storefront\WishlistPage;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Storefront ana sayfa
Route::get('/', HomePage::class)->name('home');
Route::get('/urunler', ProductsPage::class)->name('products.index');
Route::get('/koleksiyon/{slug}', CollectionPage::class)->name('collection.show');
Route::get('/urun/{slug}', ProductPage::class)->name('product.show');
Route::get('/sepet', CartPage::class)->name('cart');
Route::get('/istek-listesi', WishlistPage::class)->name('wishlist');

// Kurumsal sayfalar
Route::get('/hakkimizda', AboutPage::class)->name('about');
Route::get('/iletisim', ContactPage::class)->name('contact');
Route::get('/gizlilik', PrivacyPage::class)->name('privacy');
Route::get('/iade-degisim', ReturnsPage::class)->name('returns');
Route::get('/sss', FaqPage::class)->name('faq');
Route::get('/checkout', CheckoutPage::class)->name('checkout');
Route::get('/siparis/{reference}', OrderStatusPage::class)
    ->name('order.show')
    ->where('reference', '[A-Za-z0-9]+');

// Misafir auth rotaları. Giriş yapılmışsa 'guest' middleware /hesabim'a
// yönlendirir (Livewire page component'lerinde mount'tan redirect dönmek
// MissingLayoutException -> 500 ürettiği için kontrol middleware'dadır).
// Eski `/login` alışkanlığı için kalıcı yönlendirme (çift-slash hatalarını önler).
Route::permanentRedirect('/login', '/giris');
Route::middleware('guest')->group(function () {
    Route::get('/giris', LoginPage::class)->name('login');
    Route::get('/kayit', RegisterPage::class)->name('register');
    Route::get('/sifremi-unuttum', ForgotPasswordPage::class)->name('password.request');
});
Route::get('/sifre-sifirlama/{token}', ResetPasswordPage::class)->name('password.reset');

// Giriş gerektiren rotalar
Route::middleware('auth')->group(function () {
    Route::get('/hesabim', AccountPage::class)->name('account');
    Route::get('/hesabim/siparislerim', AccountOrdersPage::class)->name('account.orders');
    Route::post('/cikis', function (Request $request) {
        Auth::logout();
        session()->invalidate();
        session()->regenerateToken();

        return redirect('/');
    })->name('logout');
});

Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');

Route::post('/stripe/webhook', StripeWebhookController::class)
    ->withoutMiddleware([ValidateCsrfToken::class])
    ->name('stripe.webhook');
