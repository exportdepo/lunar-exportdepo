<?php

namespace Tests\Feature;

use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Lunar\Admin\Models\Staff;
use Tests\TestCase;

/**
 * Spatial Dock (sol uygulama rayı + alt hızlı gezinme çubuğu)
 * bileşeninin, "Vitrin Blokları" ve "Yeni Vitrin Bloğu"
 * bağlantılarını içerdiğini doğrular.
 */
class SpatialDockTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
    }

    public function test_spatial_dock_contains_storefront_sections_navigation_link(): void
    {
        $staff = Staff::factory()->create(['admin' => true]);

        $this->actingAs($staff, 'staff');

        // Panelin herhangi bir sayfasını render et (spatial-dock her sayfada yüklenir)
        $response = $this->get(route('filament.lunar.pages.dashboard'));

        $response->assertOk();

        // "Vitrin Blokları" navigasyon linki spatial-dock'ta olmalı
        $storefrontSectionsUrl = route('filament.lunar.resources.storefront-sections.index');
        $response->assertSee($storefrontSectionsUrl);
        $response->assertSee('Vitrin Blokları');
    }

    public function test_spatial_dock_contains_storefront_sections_quick_action_link(): void
    {
        $staff = Staff::factory()->create(['admin' => true]);

        $this->actingAs($staff, 'staff');

        // Panelin herhangi bir sayfasını render et
        $response = $this->get(route('filament.lunar.pages.dashboard'));

        $response->assertOk();

        // "Yeni Vitrin Bloğu" hızlı ekle linki spatial-dock'ta olmalı
        $storefrontSectionsCreateUrl = route('filament.lunar.resources.storefront-sections.create');
        $response->assertSee($storefrontSectionsCreateUrl);
        $response->assertSee('Yeni Vitrin Bloğu');
    }

    public function test_spatial_dock_vitrin_bloklari_positioned_after_vitrin_slaytlari(): void
    {
        $staff = Staff::factory()->create(['admin' => true]);

        $this->actingAs($staff, 'staff');

        $response = $this->get(route('filament.lunar.pages.dashboard'));

        $response->assertOk();

        $content = $response->getContent();

        // "Vitrin Slaytları" ve "Vitrin Blokları" sırası doğru olmalı
        $vitrinSlaytlariPos = strpos($content, 'Vitrin Slaytları');
        $vitrinBloklariPos = strpos($content, 'Vitrin Blokları');

        $this->assertNotFalse($vitrinSlaytlariPos, 'Vitrin Slaytları bulunamadı');
        $this->assertNotFalse($vitrinBloklariPos, 'Vitrin Blokları bulunamadı');
        $this->assertLessThan($vitrinBloklariPos, $vitrinSlaytlariPos + 1000, 'Vitrin Blokları, Vitrin Slaytları\'ndan hemen sonra gelmeli');
    }

    public function test_spatial_dock_yeni_vitrin_blogu_positioned_after_yeni_slayt(): void
    {
        $staff = Staff::factory()->create(['admin' => true]);

        $this->actingAs($staff, 'staff');

        $response = $this->get(route('filament.lunar.pages.dashboard'));

        $response->assertOk();

        $content = $response->getContent();

        // "Yeni Slayt" ve "Yeni Vitrin Bloğu" sırası doğru olmalı
        $yeniSlaytPos = strpos($content, 'Yeni Slayt');
        $yeniVitrinBloguPos = strpos($content, 'Yeni Vitrin Bloğu');

        $this->assertNotFalse($yeniSlaytPos, 'Yeni Slayt bulunamadı');
        $this->assertNotFalse($yeniVitrinBloguPos, 'Yeni Vitrin Bloğu bulunamadı');
        $this->assertLessThan($yeniVitrinBloguPos, $yeniSlaytPos + 1000, 'Yeni Vitrin Bloğu, Yeni Slayt\'tan hemen sonra gelmeli');
    }
}