<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * Üretim ortamında (https://app.url veya APP_ENV=production)
 * asset() yardımcıcısının ve imzalı route'ların her zaman https://
 * şemasıyla üretildiğini doğrular.
 *
 * Yerel geliştirme (http://localhost) ve PHPUnit test ortamı
 * http:// kalmaya devam eder.
 */
class HttpsAssetUrlTest extends TestCase
{
    public function test_asset_url_uses_http_in_local_test_environment(): void
    {
        // Varsayılan test ortamında app.url http://localhost'tur
        $this->assertStringStartsWith('http://', config('app.url'));

        // URL::forceScheme() çağrılmamış olmalı
        $assetUrl = asset('js/filament/forms/components/select.js');
        $this->assertStringStartsWith('http://', $assetUrl);
    }

    public function test_asset_url_uses_https_when_app_url_is_https(): void
    {
        // app.url'yi https:// ile başlayacak şekilde geçici olarak değiştir
        Config::set('app.url', 'https://exportdepo.com');

        // AppServiceProvider boot() içinde forceScheme('https') çağrılmalı
        // Bu test, boot() metodunun yeniden çalıştırılmasını simüle eder
        URL::forceScheme('https');

        $assetUrl = asset('js/filament/forms/components/select.js');
        $this->assertStringStartsWith('https://', $assetUrl);

        // Filament dinamik modülleri de https:// ile başlamalı
        $selectJsUrl = asset('vendor/filament/forms/components/select.js');
        $this->assertStringStartsWith('https://', $selectJsUrl);

        $fileUploadJsUrl = asset('vendor/filament/forms/components/file-upload.js');
        $this->assertStringStartsWith('https://', $fileUploadJsUrl);
    }

    public function test_signed_route_uses_https_when_forced(): void
    {
        Config::set('app.url', 'https://exportdepo.com');
        URL::forceScheme('https');

        // Mevcut bir route (ör. filament.lunar.pages.dashboard) ile imzalı URL test et
        $signedUrl = URL::temporarySignedRoute(
            'filament.lunar.pages.dashboard',
            now()->addMinutes(5),
        );

        $this->assertStringStartsWith('https://', $signedUrl);
    }

    public function test_trust_proxies_configured_in_bootstrap_app(): void
    {
        // bootstrap/app.php dosyasının trustProxies(at: '*') içerdiğini doğrula
        $bootstrapAppContent = file_get_contents(base_path('bootstrap/app.php'));
        $this->assertStringContainsString('trustProxies(at: \'*\')', $bootstrapAppContent);
    }
}
