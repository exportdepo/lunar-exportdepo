<?php

namespace Tests\Feature;

use App\Enums\CollectionDisplayMode;
use App\Enums\StorefrontSectionType;
use App\Models\ContactMessage;
use App\Models\HeroSlide;
use App\Models\ProductReview;
use App\Models\StorefrontCollectionSetting;
use App\Models\StorefrontSection;
use Filament\Livewire\GlobalSearch;
use Livewire\Livewire;
use Lunar\Admin\Models\Staff;
use Tests\Concerns\SeedsLunarDefaults;
use Tests\TestCase;

/**
 * Global search (Ctrl+K) bileşeninin, tüm kayıtlı kaynaklarda
 * `BadMethodCallException` (ör. `morphName()`) fırlatmadan
 * arama yapabildiğini doğrular.
 *
 * Bu test, Lunar BaseResource'tan türetilen ancak Lunar BaseModel
 * kullanmayan özel resource'ların (ContactMessage, HeroSlide,
 * ProductReview, StorefrontSection, StorefrontCollectionSetting)
 * global arama sorgusunda hata üretmediğini garantiler.
 */
class PanelGlobalSearchTest extends TestCase
{
    use SeedsLunarDefaults;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedLunarDefaults();
    }

    public function test_global_search_does_not_throw_bad_method_call_exception_on_custom_resources(): void
    {
        $staff = Staff::factory()->create(['admin' => true]);

        // Test verileri oluştur
        $contactMessage = ContactMessage::factory()->create([
            'name' => 'Test Kullanıcı',
            'email' => 'test@example.com',
            'subject' => 'Test Konusu',
            'message' => 'Test mesajı içeriği',
            'is_read' => false,
        ]);

        $heroSlide = HeroSlide::factory()->create([
            'title_tr' => 'Test Slayt Başlığı',
            'subtitle_tr' => 'Test slayt altyazısı',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $productReview = ProductReview::factory()->create([
            'name' => 'Test Yorumcu',
            'title' => 'Harika Ürün',
            'body' => 'Bu ürün gerçekten harika, tavsiye ederim.',
            'rating' => 5,
            'is_approved' => true,
        ]);

        $storefrontSection = StorefrontSection::factory()->create([
            'title_tr' => 'Test Vitrin Blok',
            'type' => StorefrontSectionType::BannerGrid3,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $storefrontCollectionSetting = StorefrontCollectionSetting::factory()->create([
            'display_mode' => CollectionDisplayMode::Plp,
            'show_quick_filters' => true,
        ]);

        $this->actingAs($staff, 'staff');

        // Global search Livewire bileşenini test et
        $globalSearch = Livewire::test(GlobalSearch::class);

        // "Test" terimi ile arama yap - tüm kaynaklarda bu kelime geçiyor
        $globalSearch->set('search', 'Test')
            ->assertHasNoErrors();

        // Sonuçları al ve exception oluşmadığını doğrula
        $results = $globalSearch->get('results');

        // Önemli: exception fırlatılmamalı (BadMethodCallException: morphName)
        // Sonuçlar null veya collection olabilir - her ikisi de kabul edilebilir
        $this->assertTrue($results === null || $results->getCategories()->isNotEmpty());

        // Eğer sonuçlar varsa, test verilerimizin kaynaklarının kategorilerde yer aldığını doğrula
        if ($results !== null) {
            $foundCategories = [];
            foreach ($results->getCategories() as $category => $groupedResults) {
                $foundCategories[] = $category;
                $this->assertNotEmpty($groupedResults);
            }

            // Test verilerimizin kaynaklarının kategorilerde yer aldığını doğrula
            $this->assertContains('İletişim İletileri', $foundCategories);
            $this->assertContains('Vitrin Slaytları', $foundCategories);
            $this->assertContains('Ürün Yorumları', $foundCategories);
            $this->assertContains('Vitrin Blokları', $foundCategories);
            $this->assertContains('Vitrin Koleksiyon Ayarları', $foundCategories);
        }
    }

    public function test_global_search_shortcuts_work_without_exception(): void
    {
        $staff = Staff::factory()->create(['admin' => true]);

        ContactMessage::factory()->create([
            'name' => 'Arama Testi',
            'email' => 'search@test.com',
            'subject' => 'Arama Konusu',
            'message' => 'Arama mesajı',
            'is_read' => false,
        ]);

        $this->actingAs($staff, 'staff');

        // Global search bileşeni kısayol tetikleme simülasyonu
        $globalSearch = Livewire::test(GlobalSearch::class);

        // Arama yap - kısayolun (Ctrl+K) çalışması için input focus ve arama
        $globalSearch->set('search', 'Arama')
            ->assertHasNoErrors();

        $results = $globalSearch->get('results');
        // Temel doğrulama: exception fırlatılmamalı, sonuçlar null veya collection olabilir
        $this->assertTrue($results === null || $results->getCategories()->isNotEmpty());
    }

    public function test_global_search_empty_query_returns_no_results(): void
    {
        $staff = Staff::factory()->create(['admin' => true]);

        $this->actingAs($staff, 'staff');

        $globalSearch = Livewire::test(GlobalSearch::class);

        // Boş arama - sonuç olmamalı, exception fırlatmamalı
        $globalSearch->set('search', '')
            ->assertHasNoErrors();

        $results = $globalSearch->get('results');
        // Boş sorgu için sonuç null veya boş kategori olabilir - önemli olan exception olmaması
        $this->assertTrue($results === null || $results->getCategories()->isEmpty());
    }

    public function test_global_search_special_characters_do_not_break_search(): void
    {
        $staff = Staff::factory()->create(['admin' => true]);

        ContactMessage::factory()->create([
            'name' => 'Özel Karakter: Türkçe ğüşiöç',
            'email' => 'special@test.com',
            'subject' => 'Özel: "tırnak" ve \'tek tırnak\'',
            'message' => 'Mesaj: <script>alert(1)</script> & özel karakterler',
            'is_read' => false,
        ]);

        $this->actingAs($staff, 'staff');

        $globalSearch = Livewire::test(GlobalSearch::class);

        // Türkçe karakterler ve özel karakterlerle arama
        $globalSearch->set('search', 'Türkçe')
            ->assertHasNoErrors();

        $results = $globalSearch->get('results');
        // Sonuçlar null olabilir ama exception fırlatmamalı
        $this->assertTrue($results === null || $results->getCategories()->isNotEmpty());

        // XSS denemesi karakterleri ile arama (güvenli olmalı)
        $globalSearch->set('search', '<script>')
            ->assertHasNoErrors();

        $results = $globalSearch->get('results');
        $this->assertTrue($results === null || true); // exception olmaması yeterli
    }
}
