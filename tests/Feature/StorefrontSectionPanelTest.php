<?php

namespace Tests\Feature;

use App\Filament\Resources\StorefrontSectionResource;
use App\Filament\Resources\StorefrontSectionResource\Pages\ListStorefrontSections;
use App\Models\StorefrontSection;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Lunar\Admin\Models\Staff;
use Lunar\Models\Collection;
use Lunar\Models\Language;
use Tests\TestCase;

/**
 * StorefrontSectionResource (Vitrin Bloğu) panel sayfalarının yüklenmesini test eder.
 * SelectFilter nullable() hatası düzeltildiğinde sayfa 500 vermemeli.
 */
class StorefrontSectionPanelTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Language::factory()->create([
            'code' => 'tr',
            'default' => true,
        ]);

        Filament::setCurrentPanel(Filament::getPanel('lunar'));
    }

    public function test_admin_can_open_storefront_sections_index_page(): void
    {
        $staff = Staff::factory()->create(['admin' => true]);

        $response = $this->actingAs($staff, 'staff')
            ->get('/exportdepo/storefront-sections');

        $response->assertOk();
    }

    public function test_admin_can_open_storefront_sections_create_page(): void
    {
        $staff = Staff::factory()->create(['admin' => true]);

        $response = $this->actingAs($staff, 'staff')
            ->get('/exportdepo/storefront-sections/create');

        $response->assertOk();
    }

    public function test_admin_can_open_storefront_sections_edit_page(): void
    {
        $staff = Staff::factory()->create(['admin' => true]);
        $section = StorefrontSection::factory()->create();

        $response = $this->actingAs($staff, 'staff')
            ->get("/exportdepo/storefront-sections/{$section->id}/edit");

        $response->assertOk();
    }

    public function test_storefront_sections_table_filters_load_without_error(): void
    {
        $staff = Staff::factory()->create(['admin' => true]);

        // Ana Sayfa (collection_id = null) ve Koleksiyon sayfaları için section'lar oluştur
        $collection = Collection::factory()->create();

        StorefrontSection::factory()->forHomepage()->active()->create(['title_tr' => 'Ana Sayfa Slider']);
        StorefrontSection::factory()->forCollection($collection)->active()->create(['title_tr' => 'Koleksiyon Carousel']);

        // Livewire component'i test et (ListStorefrontSections)
        $page = Livewire::test(ListStorefrontSections::class)
            ->assertCanSeeTableRecords(StorefrontSection::all());

        // Filtrelerin yüklendiğini doğrula
        $page->assertSee('Koleksiyon')
            ->assertSee('Tür')
            ->assertSee('Aktiflik');
    }

    public function test_list_storefront_sections_has_create_header_action(): void
    {
        $staff = Staff::factory()->create(['admin' => true]);
        $this->actingAs($staff, 'staff');

        // Livewire component'i test et
        $page = Livewire::test(ListStorefrontSections::class);

        // Header action 'create' (CreateAction) varlığını doğrula
        $page->assertActionExists('create')
            ->assertActionVisible('create');
    }
}
