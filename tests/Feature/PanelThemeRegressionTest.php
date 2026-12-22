<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Filament panel tema CSS'inin (resources/css/filament/exportdepo/theme.css)
 * derilen çıktısındaki kritik açılır menü / katman / opaklık kurallarının
 * korunduğundan emin olan regresyon testi.
 *
 * Kapsanan kurallar:
 * - Tüm açılır yüzeyler (.fi-dropdown-panel, tarih/renk seçici panelleri,
 *   Ctrl+K sonuçları, spatial-dock hızlı ekle menüsü, modal penceresi)
 *   yüksek opaklıkta: açık mod #fffffff7 (rgba(255,255,255,0.97)),
 *   koyu mod #0f172af5 (rgba(15,23,42,0.96)).
 * - İç içe backdrop-filter çakışması yok.
 * - Tüm açılır yüzeyler Katman 50 (z-index: 50) → kardeş form alanlarının
 *   açık menünün üzerine binmesi engellenir, modal katmanı bozulmaz.
 * - Klavyeli odak gösterge (outline: 2px) ve seçenek metni kontrastı var.
 */
class PanelThemeRegressionTest extends TestCase
{
    public function test_compiled_panel_theme_contains_opaque_overlay_rules(): void
    {
        $manifestPath = public_path('build_2/manifest.json');
        $this->assertFileExists($manifestPath, 'Vite build_2 manifesti bulunamadı; önce npm run build çalıştırılmalı.');

        $manifest = json_decode(file_get_contents($manifestPath), true);
        $this->assertIsArray($manifest);

        $themeEntry = $manifest['resources/css/filament/exportdepo/theme.css'] ?? null;
        $this->assertNotNull($themeEntry);
        $this->assertStringContainsString('assets/theme-', $themeEntry['file'] ?? '');

        $themeCssPath = public_path("build_2/{$themeEntry['file']}");
        $this->assertFileExists($themeCssPath, 'Derlenen panel tema CSS dosyası bulunamadı.');

        $css = file_get_contents($themeCssPath);
        $this->assertIsString($css);
        $this->assertNotEmpty($css);

        // Tüm açılır yüzeyler tek kuralla tanımlanmış ve Katman 50'te.
        $this->assertStringContainsString('.fi-dropdown-panel,.fi-fo-date-time-picker-panel,.fi-fo-color-picker-panel,.fi-global-search-results-ctn,#spatial-quick-popover', $css);
        $this->assertStringContainsString('z-index:50!important', $css);

        // Açık Mod: yüksek opak beyaz/slate yüzü (asla yarı opak gradient).
        $this->assertStringContainsString('background:#fffffff7!important', $css);
        $this->assertStringContainsString('border:1px solid #0f172a1a!important', $css);
        $this->assertStringContainsString('box-shadow:0 20px 40px -12px #0f172a33!important', $css);

        // Koyu Mod: Spatial Koyu Cam uyumlu yüksek opak koyu slate yüzü.
        $this->assertStringContainsString('background:#0f172af5!important', $css);
        $this->assertStringContainsString('border:1px solid #ffffff1f!important', $css);
        $this->assertStringContainsString('box-shadow:0 24px 48px -16px #000000b3!important', $css);

        // İç içe backdrop-filter blur'ı açılır panellerden kaldırıldı.
        $this->assertStringContainsString('-webkit-backdrop-filter:none!important', $css);

        // Modal penceresi de opak, modal katmanını (z-50) bozmaz.
        $this->assertStringContainsString('.fi-modal-window{-webkit-backdrop-filter:none!important', $css);
        $this->assertStringContainsString('.dark .fi-modal-window{', $css);

        // WCAG 2.2: klavyeli odak göstergesi (indigo-500) her iki temada da.
        $this->assertStringContainsString('outline:2px solid #6366f1f2!important', $css);
    }
}
