<?php

namespace App\Providers;

use App\PaymentTypes\StripePayment;
use App\Support\RelationManagers\MediaRelationManager;
use App\Support\WishlistManager;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Livewire\Mechanisms\ComponentRegistry;
use Lunar\Admin\LunarPanelManager;
use Lunar\Facades\Payments;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Filament 4 + Lunar 1.x compatibility shim.
        //
        // Filament's routes are loaded by FilamentServiceProvider's
        // packageBooted() which calls Filament::getPanels() to discover
        // all registered panels. If the Lunar panel is not yet registered
        // with Filament at that point, the /lunar/* routes are never
        // created. We register the panel here in register() (which runs
        // for every provider before any boot() runs) so the panel is
        // guaranteed to exist before Filament boots.
        if (! class_exists(LunarPanelManager::class)) {
            return;
        }

        // Replace the default LunarPanelManager binding with our
        // CleanLunarPanelManager subclass so the dashboard widgets
        // list is overridden (Apex Charts views crash on Windows).
        $this->app->scoped('lunar-panel', function ($app) {
            return new CleanLunarPanelManager;
        });
        $this->app->alias('lunar-panel', LunarPanelManager::class);

        $this->app->afterResolving(LunarPanelManager::class, function (LunarPanelManager $manager) {
            $this->safeRegister($manager);
        });

        // Force resolve and register now, while we are still in the
        // register phase and before any boot() that loads routes.
        if ($this->app->resolved(LunarPanelManager::class)) {
            $this->safeRegister($this->app->make(LunarPanelManager::class));
        } else {
            try {
                $this->safeRegister($this->app->make(LunarPanelManager::class));
            } catch (\Throwable $e) {
                // ignore
            }
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Force HTTPS scheme for asset URLs and signed routes in production
        // or when app.url is explicitly configured with https://
        // Local development (http://localhost) and PHPUnit tests remain on HTTP.
        if ($this->app->isProduction() || str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        $this->registerMediaRelationManagerComponent();

        Payments::extend('stripe', fn ($app) => $app->make(StripePayment::class));

        // Filament paneli için BODY_END üzerinden uzamsal (spatial) docku render eder.
        // Yalnızca yetkilendirilmiş personel (auth('staff')) tarafından görünür.
        FilamentView::registerRenderHook(
            PanelsRenderHook::BODY_END,
            fn () => view('filament.components.spatial-dock'),
        );

        // Misafirken oturumda oluşturulan istek listesini, kullanıcı giriş
        // yaptığında hesabına taşı; çıkışta oturum listesini temizle.
        // Yalnızca vitrin (web) guard'ı için geçerlidir, personel panelini etkilemez.
        Event::listen(Login::class, function (Login $event): void {
            if ($event->guard === 'web' && $event->user) {
                WishlistManager::mergeSessionIntoUser((int) $event->user->getAuthIdentifier());
            }
        });

        Event::listen(Logout::class, function (Logout $event): void {
            if ($event->guard === 'web') {
                WishlistManager::clearSession();
            }
        });

        // Last-ditch attempt to register the panel after every provider
        // has booted, in case the early registration failed silently.
        if (class_exists(LunarPanelManager::class)) {
            $this->app->booted(function () {
                $this->safeRegister(app(LunarPanelManager::class));
            });
        }
    }

    /**
     * Ürün medya sekmesindeki ilişki yöneticisi bileşenini Livewire'a kaydeder.
     *
     * Filament, panel kurulurken ilişki yöneticilerini
     * `Resource::getRelations()` listesinden kaydeder (Panel\Concerns\HasComponents
     * -> registerLivewireComponents). Lunar'ın ProductResource'ı bu metodu
     * override etmediği için taban sınıfın `[]` değeri kullanılır ve hiçbir ürün
     * ilişki yöneticisi kaydedilmez. Sayfa ilk render'da bileşeni çözebildiği
     * için hata görünmez; ancak "Düzenle"/"Oluştur" gibi tablo eylemleri
     * `livewire/update` isteğinde gönderildiğinde ComponentNotFoundException
     * -> LivewireReleaseTokenMismatchException -> 419 Page Expired dönüyor.
     *
     * Bileşen adı Livewire'ın kendi türetmesiyle alınır; ad kayması olmaz.
     */
    private function registerMediaRelationManagerComponent(): void
    {
        if (! class_exists(MediaRelationManager::class)) {
            return;
        }

        Livewire::component(
            app(ComponentRegistry::class)->getName(MediaRelationManager::class),
            MediaRelationManager::class,
        );
    }

    private function safeRegister(LunarPanelManager $manager): void
    {
        try {
            $manager->register();
        } catch (\Throwable $e) {
            Log::warning('LunarPanelManager register failed: '.$e->getMessage());
        }
    }
}
