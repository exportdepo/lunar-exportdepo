<?php

namespace Tests\Feature;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Tests\Concerns\SeedsLunarDefaults;
use Tests\TestCase;

/**
 * ExportDepo vitrine PWA altyapısının sözleşmesini doğrular.
 *
 * Kapsam: manifest.json alanları ve ikonları, sw.js ön önbellek /
 * ağa-özel yollar / çevrimdışı gezinme yedeği ve storefront layout'undaki
 * PWA meta etiketleri. Veritabanına yazım yapmadığıyla phpunit.xml içindeki
 * `:memory:` izolasyonu bozulmaz.
 */
class PwaManifestTest extends TestCase
{
    use SeedsLunarDefaults;

    protected function setUp(): void
    {
        parent::setUp();

        // Header (cart-indicator vb.) Lunar varsayılanlarına bağlıdır.
        $this->seedLunarDefaults();
    }

    public function test_manifest_has_required_pwa_fields(): void
    {
        $manifest = json_decode(file_get_contents(public_path('manifest.json')), true);

        $this->assertIsArray($manifest, 'manifest.json geçerli bir JSON nesnesi olmalı.');
        $this->assertSame('ExportDepo', $manifest['name']);
        $this->assertSame('ExportDepo', $manifest['short_name']);
        $this->assertSame('/', $manifest['start_url']);
        $this->assertSame('/', $manifest['scope']);
        $this->assertSame('standalone', $manifest['display']);
        $this->assertSame('#0f172a', $manifest['background_color']);
        $this->assertSame('#0f172a', $manifest['theme_color']);
    }

    public function test_manifest_icons_contain_required_pngs(): void
    {
        $manifest = json_decode(file_get_contents(public_path('manifest.json')), true);
        $icons = $manifest['icons'] ?? [];

        $this->assertIsArray($icons);
        $this->assertNotEmpty($icons, 'manifest.json en az bir ikon içermeli.');

        $byPurpose = [];
        foreach ($icons as $icon) {
            $byPurpose[$icon['purpose'] ?? 'any'][] = $icon;
        }

        $this->assertArrayHasKey('any', $byPurpose, 'Icons listesinde `any` amacıyla ikon olmalı.');
        $this->assertArrayHasKey('maskable', $byPurpose, 'Icons listesinde `maskable` amacıyla ikon olmalı.');

        $anySrcs = array_column($byPurpose['any'], 'src');
        $this->assertContains('/icons/icon-192.png', $anySrcs);
        $this->assertContains('/icons/icon-512.png', $anySrcs);

        $maskableSrcs = array_column($byPurpose['maskable'], 'src');
        $this->assertContains('/icons/icon-512-maskable.png', $maskableSrcs);

        // İkon dosyalarının public/ altında gerçekten mevcut olduğundan emin ol.
        foreach ([
            '/icons/icon-192.png',
            '/icons/icon-512.png',
            '/icons/icon-512-maskable.png',
        ] as $iconPath) {
            $this->assertFileExists(public_path($iconPath), $iconPath.' ikon dosyası mevcut olmalı.');
        }
    }

    public function test_service_worker_precaches_only_offline_html(): void
    {
        $sw = file_get_contents(public_path('sw.js'));

        $this->assertStringContainsString("'/offline.html'", $sw, 'sw.js offline.html\'ı ön önbelleğe almalı.');
        $this->assertStringContainsString('PRECACHE_URLS', $sw);
        $this->assertStringContainsString('caches.open', $sw);
        $this->assertStringContainsString('cache.addAll', $sw);
    }

    public function test_service_worker_keeps_network_only_paths_out_of_cache(): void
    {
        $sw = file_get_contents(public_path('sw.js'));

        // GET dışı istekler ve ağa-özel yollar önbelleğe alınmaz (doğrudan ağdan).
        $this->assertStringContainsString("request.method !== 'GET'", $sw);
        foreach (['/exportdepo', '/livewire', '/checkout', '/api'] as $prefix) {
            $this->assertStringContainsString($prefix, $sw, 'sw.js '.$prefix.' yolunu ağa-özel (Network-Only) tutmalı.');
        }
    }

    public function test_service_worker_falls_back_to_offline_html_on_navigation_failure(): void
    {
        $sw = file_get_contents(public_path('sw.js'));

        $this->assertStringContainsString("request.mode === 'navigate'", $sw);
        $this->assertStringContainsString('caches.match(OFFLINE_URL)', $sw);
    }

    public function test_storefront_layout_includes_pwa_meta_tags(): void
    {
        $xpath = $this->parseHtml($this->get('/')->assertOk()->getContent());

        $this->assertNotNull(
            $this->firstNode($xpath, '//link[@rel="manifest" and @href="/manifest.json"]'),
            'Layout <head> içinde manifest bağlantısı olmalı.'
        );
        $this->assertNotNull(
            $this->firstNode($xpath, '//meta[@name="theme-color" and @content="#0f172a"]'),
            'Layout <head> içinde tema-rengi (#0f172a) olmalı.'
        );
        $this->assertNotNull(
            $this->firstNode($xpath, '//link[@rel="apple-touch-icon" and @href="/icons/icon-192.png"]'),
            'Layout <head> içinde apple-touch-icon olmalı.'
        );
    }

    public function test_storefront_layout_registers_service_worker(): void
    {
        $content = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString(
            "navigator.serviceWorker.register('/sw.js')",
            $content,
            'Layout </body> öncesinde servis çalışanı kaydı olmalı.'
        );
    }

    public function test_android_apk_download_file_exists(): void
    {
        $this->assertFileExists(
            public_path('downloads/exportdepo.apk'),
            'public/downloads/exportdepo.apk dosyası mevcut olmalı.'
        );
    }

    public function test_storefront_homepage_renders_android_apk_download_link(): void
    {
        $xpath = $this->parseHtml($this->get('/')->assertOk()->getContent());

        $link = $this->firstNode($xpath, '//a[@href="/downloads/exportdepo.apk" and @download="ExportDepo.apk"]');

        $this->assertNotNull(
            $link,
            'Anasayfada /downloads/exportdepo.apk indirme bağlantısı render edilmeli.'
        );

        $attrNames = [];
        foreach ($link->attributes as $attr) {
            $attrNames[] = $attr->nodeName;
        }

        $this->assertNotContains(
            'wire:navigate',
            $attrNames,
            'APK indirme bağlantısında wire:navigate olmamalı.'
        );

        $this->assertNotNull(
            $this->firstNode($xpath, '//div[contains(@class, "flex-wrap") and contains(@class, "items-center") and contains(@class, "gap-2")]//a[@href="/downloads/exportdepo.apk" and @download="ExportDepo.apk"]'),
            'APK indirme bağlantısı alt şeridin rozet grubunda (Kapıda Ödeme / Türkiye — TRY yanında) yer almalı.'
        );

        $this->assertNull(
            $this->firstNode($xpath, '//div[@id="footer-tabpanel-3"]//a[@href="/downloads/exportdepo.apk"]'),
            'APK bağlantısı artık orta Bento ızgarasındaki ayrı sütununda olmamalı.'
        );

        $this->assertStringContainsString(
            __('storefront.footer.download.eyebrow'),
            $link->textContent,
            'İndirme rozetinde eyebrow metni ("'.__('storefront.footer.download.eyebrow').'") olmalı.'
        );
        $this->assertStringContainsString(
            __('storefront.footer.download.label'),
            $link->textContent,
            'İndirme rozetinde label metni ("'.__('storefront.footer.download.label').'") olmalı.'
        );
    }

    public function test_assetlinks_json_validates_android_twa(): void
    {
        $assetlinksPath = public_path('.well-known/assetlinks.json');

        $this->assertFileExists($assetlinksPath, '.well-known/assetlinks.json dosyası mevcut olmalı.');

        $assetlinks = json_decode(file_get_contents($assetlinksPath), true);

        $this->assertIsArray($assetlinks, '.well-known/assetlinks.json geçerli bir JSON dizisi olmalı.');
        $this->assertNotEmpty($assetlinks);

        $target = $assetlinks[0]['target'] ?? null;

        $this->assertIsArray($target, 'assetlinks içinde `target` nesnesi olmalı.');
        $this->assertSame('android_app', $target['namespace']);
        $this->assertSame('com.exportdepo.app', $target['package_name']);

        $fingerprints = $target['sha256_cert_fingerprints'] ?? [];
        $this->assertIsArray($fingerprints);
        $this->assertContains(
            'D6:46:F2:9B:86:13:85:C2:FF:D3:59:99:8E:42:3A:EC:77:AF:53:73:C5:39:7C:3F:D1:1B:B1:01:41:E7:E4:26',
            $fingerprints,
            'SHA-256 sertifika parmak izi eşleşmeli.'
        );
    }

    private function parseHtml(string $html): DOMXPath
    {
        $document = new DOMDocument;

        // Alpine'ın `@` önekli nitelikleri HTML ayrıştırıcı tarafından düşürülür.
        $html = preg_replace('/(\s)@([a-zA-Z][\w.:-]*)=/', '$1data-a11y-$2=', $html) ?? $html;

        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8" ?>'.$html, LIBXML_NOWARNING | LIBXML_NOERROR);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return new DOMXPath($document);
    }

    private function firstNode(DOMXPath $xpath, string $query): ?DOMElement
    {
        $nodes = $xpath->query($query);

        if ($nodes === false || $nodes->length === 0) {
            return null;
        }

        $node = $nodes->item(0);

        return $node instanceof DOMElement ? $node : null;
    }
}
