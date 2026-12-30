<?php

namespace App\Livewire\Storefront;

use App\Livewire\Storefront\Concerns\InteractsWithWishlist;
use App\Models\ProductReview;
use App\Models\StorefrontCollectionSetting;
use App\Support\ProductCardStripResolver;
use App\Support\StorefrontPricing;
use App\Support\StorefrontRatings;
use App\Support\WishlistManager;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Lunar\Facades\CartSession;
use Lunar\Models\Attribute;
use Lunar\Models\Channel;
use Lunar\Models\Product;
use Lunar\Models\ProductOption;
use Lunar\Models\ProductOptionValue;
use Lunar\Models\ProductVariant;

#[Layout('layouts.storefront')]
class ProductPage extends Component
{
    use InteractsWithWishlist;

    public array $product = [];

    /** @var array<int, array{url: ?string}> */
    public array $images = [];

    /** @var array<int, string> */
    public array $features = [];

    /** @var array<int, array<string, mixed>> */
    public array $reviews = [];

    public ?float $ratingAverage = null;

    public int $reviewsCount = 0;

    public string $activeTab = 'description';

    /** @var array<int, array{id: int, label: string}> */
    public array $variants = [];

    /**
     * Vitrinde gösterilen seçenek grupları (Renk, Beden, Model ...).
     *
     * @var array<int, array{id: int, name: string, is_colour: bool, values: array<int, array{id: int, name: string, hex: ?string}>}>
     */
    public array $optionGroups = [];

    /**
     * Seçili seçenek değerleri: optionId => valueId (anahtarlar string'dir,
     * Livewire hydration'ında int anahtarlar string'e dönüşür).
     *
     * @var array<string, int>
     */
    public array $selectedOptionValues = [];

    /**
     * Kombinasyon matrisi: her varyantın sahip olduğu seçenek değerleri.
     * Stokta olmayan/var olmayan kombinasyonların elenmesi için kullanılır.
     *
     * @var array<int, array{id: int, stock: ?int, values: array<string, int}>}
     */
    public array $variantMatrix = [];

    public ?int $selectedVariantId = null;

    public string $slug = '';

    /**
     * Sepete eklenecek adet.
     *
     * Alan boşaltıldığında Alpine `null` gönderir. Değer nullable tutulur:
     * `int` tipinde bir özellik `null` ile güncellendiğinde Livewire özelliği
     * `unset()` eder ve sonraki okuma `PropertyNotFoundException` fırlatır
     * (500 hatası). Boş değer geçerli bir durumdur ve Türkçe bir hata
     * mesajıyla karşılanır (WCAG 3.3.1).
     */
    public ?int $quantity = 1;

    public bool $added = false;

    // Yorum formu
    public int $reviewRating = 5;

    public string $reviewTitle = '';

    public string $reviewBody = '';

    public string $reviewerName = '';

    public bool $reviewSubmitted = false;

    // Phase 4 — Marka ve Koleksiyon kırılımı
    public ?string $brandName = null;

    public ?string $brandKey = null;

    public ?int $collectionId = null;

    // Phase 4 — Ortak Öznitelik Teknik Özellikler Tablosu
    /** @var array<int, array{label: string, value: string}> */
    public array $specifications = [];

    // Phase 4 — Öncelikli şerit rozeti
    public ?array $strip = null;

    // Phase 4 — Benzer Ürünler
    /** @var array<int, array<string, mixed>> */
    public array $relatedProducts = [];

    public function mount(string $slug): void
    {
        $this->slug = $slug;
        $product = Product::with([
            'media',
            'variants.values',
            'variants.prices.currency',
            'urls',
            'collections.urls',
            'tags',
            'brand',
        ])
            ->where('status', 'published')
            ->whereHas('urls', fn ($query) => $query->where('slug', $slug))
            ->first();

        if (! $product) {
            throw (new ModelNotFoundException)->setModel(Product::class, [$slug]);
        }

        $primaryCollection = $product->collections->first();

        $media = $product->media()->orderBy('order_column')->get();

        $this->product = [
            'id' => $product->id,
            'name' => (string) ($product->translateAttribute('name') ?? ''),
            'description' => (string) ($product->translateAttribute('description') ?? ''),
            'image_url' => $media->first()?->getUrl(),
            'tags' => $product->tags->pluck('value')->all(),
            'price' => null,
            'stock' => null,
            'variant_id' => null,
            'collection' => $primaryCollection?->translateAttribute('name'),
            'collection_url' => $primaryCollection?->urls->first()?->slug,
        ];

        // Marka ve Koleksiyon kırılımı
        if ($product->brand) {
            $this->brandName = (string) $product->brand->name;
            $this->brandKey = Str::slug($product->brand->name);
        }
        if ($primaryCollection) {
            $this->collectionId = $primaryCollection->id;
        }

        $this->images = $media
            ->map(fn ($item) => ['url' => $item->getUrl()])
            ->values()
            ->all();

        $this->features = collect(
            preg_split('/\r\n|\r|\n/', (string) ($product->translateAttribute('features') ?? ''))
        )
            ->map(fn ($line) => trim($line))
            ->filter()
            ->values()
            ->all();

        $this->loadReviews($product->id);

        $this->reviewerName = (string) (auth()->user()?->name ?? '');

        $this->variants = $this->getProductVariants($product);

        // Varyasyonlu ürünlerde (Renk/Beden/Model) seçenek grupları ve kombinasyon
        // matrisi hazırlanır; varsayılan seçim stokta olan ilk kombinasyondur.
        $this->optionGroups = $this->buildOptionGroups($product);
        $this->variantMatrix = $this->buildVariantMatrix($product);

        $defaultEntry = $this->firstAvailableMatrixEntry();

        if (! empty($this->optionGroups) && $defaultEntry) {
            $this->selectedOptionValues = [];
            $this->applyMatrixEntryToSelection($defaultEntry);
            $this->selectedVariantId = $defaultEntry['id'];
            $this->updateSelectedVariant(ProductVariant::find($defaultEntry['id']));
        } else {
            $this->selectedVariantId = $product->variants->first()?->id;
            $this->updateSelectedVariant($product->variants->first());
        }

        // Phase 4 — Teknik Özellikler Tablosu
        $this->buildSpecifications($product, $primaryCollection?->id);

        // Phase 4 — Öncelikli şerit rozeti
        $this->strip = $this->resolveStrip($product);

        // Phase 4 — Benzer Ürünler
        $this->loadRelatedProducts($primaryCollection?->id, $product->id);

        $this->wishlistIds = WishlistManager::ids();
    }

    /**
     * Vitrin sekmeleri arasında geçiş.
     */
    public function selectTab(string $tab): void
    {
        $this->activeTab = in_array($tab, ['description', 'reviews', 'returns', 'specs'], true)
            ? $tab
            : 'description';
    }

    /**
     * Onaylı yorumları yükler ve ortalama puanı hesaplar.
     */
    protected function loadReviews(int $productId): void
    {
        $reviews = ProductReview::query()
            ->where('product_id', $productId)
            ->where('is_approved', true)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        $this->reviews = $reviews
            ->map(fn (ProductReview $review): array => [
                'name' => (string) $review->name,
                'rating' => (int) $review->rating,
                'title' => (string) $review->title,
                'body' => (string) $review->body,
                'date' => $review->created_at?->format('d.m.Y'),
            ])
            ->values()
            ->all();

        $this->reviewsCount = $reviews->count();
        $this->ratingAverage = $reviews->count() > 0
            ? round((float) $reviews->avg('rating'), 1)
            : null;
    }

    /**
     * Ziyaretçinin yorumunu onaya düşürür.
     */
    public function submitReview(): void
    {
        $this->validate([
            'reviewRating' => ['required', 'integer', 'min:1', 'max:5'],
            'reviewTitle' => ['nullable', 'string', 'max:150'],
            'reviewBody' => ['required', 'string', 'min:10', 'max:2000'],
            'reviewerName' => ['required', 'string', 'max:100'],
        ]);

        ProductReview::create([
            'product_id' => $this->product['id'],
            'user_id' => auth()->id(),
            'name' => $this->reviewerName,
            'rating' => $this->reviewRating,
            'title' => $this->reviewTitle !== '' ? $this->reviewTitle : null,
            'body' => $this->reviewBody,
            'is_approved' => false,
        ]);

        $this->reset('reviewTitle', 'reviewBody');
        $this->reviewRating = 5;
        $this->reviewSubmitted = true;
    }

    /**
     * Phase 4 — Hızlı satın alma aksiyonu.
     *
     * Mevcut addToCart() doğrulama ve sepete ekleme mantığını çalıştırır;
     * hata yoksa doğrudan /checkout'a yönlendirir.
     */
    public function buyNow(): void
    {
        // addToCart doğrulama mantığını tekrarla (DRY: addToCart'ı çağırıp
        // hataları yakala, sonra yönlendir)
        $this->addToCart();

        // Hata varsa Livewire hata mesajlarını gösterecek ve redirect yapmayacak.
        if ($this->getErrorBag()->any()) {
            return;
        }

        $this->redirect(route('checkout'), navigate: true);
    }

    protected function getProductVariants(Product $product): array
    {
        return $product->variants->map(fn (ProductVariant $variant): array => [
            'id' => $variant->id,
            'label' => $variant->getOption() ?: $variant->sku ?: 'Varyant '.$variant->id,
        ])->values()->all();
    }

    /**
     * Ürünün seçeneklerini vitrin gösterimine uygun gruplara dönüştürür.
     *
     * @return array<int, array{id: int, name: string, is_colour: bool, values: array<int, array{id: int, name: string, hex: ?string}>}>
     */
    protected function buildOptionGroups(Product $product): array
    {
        return $product->productOptions()
            ->with('values')
            ->get()
            ->map(function (ProductOption $option): array {
                $handle = (string) $option->handle;

                return [
                    'id' => $option->id,
                    'name' => (string) ($option->translate('name') ?: Str::headline($handle)),
                    'is_colour' => Str::contains($handle, ['renk', 'color', 'colour']),
                    'values' => $option->values
                        ->map(fn (ProductOptionValue $value): array => [
                            'id' => $value->id,
                            'name' => (string) $value->translate('name'),
                            'hex' => $value->meta['hex'] ?? null,
                        ])
                        ->values()
                        ->all(),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Her varyantın hangi seçenek değerlerine sahip olduğunu çıkarır.
     *
     * @return array<int, array{id: int, stock: ?int, values: array<string, int}>}
     */
    protected function buildVariantMatrix(Product $product): array
    {
        return $product->variants
            ->map(function (ProductVariant $variant): array {
                $values = [];

                foreach ($variant->values as $value) {
                    $values[(string) $value->product_option_id] = $value->id;
                }

                return [
                    'id' => $variant->id,
                    'stock' => $variant->stock,
                    'values' => $values,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Seçenek değeri çiftlerinden sıradan bağımsız karşılaştırma anahtarı üretir.
     *
     * @param  array<string|int, int>  $pairs
     */
    protected function matrixKey(array $pairs): string
    {
        $normalised = [];

        foreach ($pairs as $optionId => $valueId) {
            $normalised[(string) $optionId] = (int) $valueId;
        }

        ksort($normalised);

        $parts = [];

        foreach ($normalised as $optionId => $valueId) {
            $parts[] = $optionId.':'.$valueId;
        }

        return implode('|', $parts);
    }

    /**
     * Seçilen kombinasyona karşılık gelen varyant kaydını bulur.
     *
     * @return array{id: int, stock: ?int, values: array<string, int>}|null
     */
    protected function matrixEntryForSelection(): ?array
    {
        if (empty($this->selectedOptionValues)) {
            return null;
        }

        $key = $this->matrixKey($this->selectedOptionValues);

        foreach ($this->variantMatrix as $entry) {
            if ($this->matrixKey($entry['values']) === $key) {
                return $entry;
            }
        }

        return null;
    }

    /**
     * Stokta olan ilk varyant kaydını (hepsi stok dışıysa ilk kaydı) döndürür.
     *
     * @return array{id: int, stock: ?int, values: array<string, int>}|null
     */
    protected function firstAvailableMatrixEntry(): ?array
    {
        foreach ($this->variantMatrix as $entry) {
            if ($entry['stock'] === null || $entry['stock'] > 0) {
                return $entry;
            }
        }

        return $this->variantMatrix[0] ?? null;
    }

    /**
     * Seçenek değerinin seçili olup olmadığı (vitrin görünümü için).
     */
    public function isValueSelected(int $optionId, int $valueId): bool
    {
        return (int) ($this->selectedOptionValues[(string) $optionId] ?? 0) === $valueId;
    }

    /**
     * Seçenek değerinin, diğer mevcut seçimlerle birlikte stokta olup olmadığı.
     *
     * Vitrinde stokta olmayan kombinasyonlar soluk/çizili gösterilir ve
     * tıklanamaz (disabled).
     */
    public function isValueAvailable(int $optionId, int $valueId): bool
    {
        $otherSelections = [];

        foreach ($this->selectedOptionValues as $selectedOptionId => $selectedValueId) {
            if ((int) $selectedOptionId === $optionId) {
                continue;
            }

            $otherSelections[(string) $selectedOptionId] = (int) $selectedValueId;
        }

        foreach ($this->variantMatrix as $entry) {
            if (! $this->entryHasValue($entry, $optionId, $valueId)) {
                continue;
            }

            if ($entry['stock'] !== null && $entry['stock'] <= 0) {
                continue;
            }

            if ($this->entryMatchesSelection($entry, $otherSelections)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array{id: int, stock: ?int, values: array<string, int>}  $entry
     */
    protected function entryHasValue(array $entry, int $optionId, int $valueId): bool
    {
        return (int) ($entry['values'][(string) $optionId] ?? 0) === $valueId;
    }

    /**
     * Varyantın verilen tüm seçenek değerlerini içerip içermediğini kontrol eder.
     *
     * @param  array{id: int, stock: ?int, values: array<string, int>}  $entry
     * @param  array<string|int, int>  $expected
     */
    protected function entryMatchesSelection(array $entry, array $expected): bool
    {
        foreach ($expected as $optionId => $valueId) {
            if (! $this->entryHasValue($entry, (int) $optionId, (int) $valueId)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Vitrinden bir seçenek değeri seçildiğinde çağrılır.
     *
     * Seçilen kombinasyon mevcut değilse (örn. o renkte o beden üretilmemiş),
     * diğer seçenekler bu değeri içeren ilk stokta varyanta göre hizalanır;
     * böylece kullanıcı hiçbir zaman geçersiz kombinasyonda kalmaz.
     */
    public function selectOptionValue(int $optionId, int $valueId): void
    {
        $this->selectedOptionValues[(string) $optionId] = $valueId;
        $this->added = false;

        if (! $this->matrixEntryForSelection()) {
            $entry = $this->firstMatrixEntryWithValue($optionId, $valueId);

            if ($entry) {
                $this->applyMatrixEntryToSelection($entry);
            }
        }

        $this->syncSelectedVariant();
    }

    /**
     * Seçenek değerinin seçili olup olmadığı (vitrin görünümü için).
     */
    protected function firstMatrixEntryWithValue(int $optionId, int $valueId): ?array
    {
        foreach ($this->variantMatrix as $entry) {
            if (! $this->entryHasValue($entry, $optionId, $valueId)) {
                continue;
            }

            if ($entry['stock'] !== null && $entry['stock'] <= 0) {
                continue;
            }

            return $entry;
        }

        foreach ($this->variantMatrix as $entry) {
            if ($this->entryHasValue($entry, $optionId, $valueId)) {
                return $entry;
            }
        }

        return null;
    }

    /**
     * Varyant kaydındaki seçenek değerlerini mevcut seçime yazar.
     *
     * @param  array{id: int, stock: ?int, values: array<string, int>}  $entry
     */
    protected function applyMatrixEntryToSelection(array $entry): void
    {
        foreach ($entry['values'] as $optionId => $valueId) {
            $this->selectedOptionValues[(string) $optionId] = (int) $valueId;
        }
    }

    /**
     * Mevcut seçimi varyanta bağlar; kombinasyon yoksa ürünü satın alınamaz yapar.
     */
    protected function syncSelectedVariant(): void
    {
        $entry = $this->matrixEntryForSelection();

        if (! $entry) {
            $this->selectedVariantId = null;
            $this->product['variant_id'] = null;
            $this->product['price'] = null;
            $this->product['stock'] = 0;

            return;
        }

        $this->selectedVariantId = $entry['id'];
        $this->updateSelectedVariant(ProductVariant::find($entry['id']));
    }

    public function updatedSelectedVariantId(?int $variantId): void
    {
        $variant = collect($this->variants)->firstWhere('id', $variantId);

        if (! $variant) {
            return;
        }

        $this->product['variant_id'] = $variantId;
        $this->updateSelectedVariant($this->productVariant());
        $this->added = false;

        // Seçenekli üründe varyant doğrudan değiştirilirse (programatik), seçenek
        // butonlarının vurgusu da bu varyantla eşitlenir.
        if (empty($this->optionGroups)) {
            return;
        }

        foreach ($this->variantMatrix as $entry) {
            if ($entry['id'] !== $variantId) {
                continue;
            }

            $this->selectedOptionValues = [];
            $this->applyMatrixEntryToSelection($entry);

            break;
        }
    }

    public function addToCart(): void
    {
        // Boş adet (`null`) geçerli bir `int` olmadığı için doğrulama kuralları
        // önce elle karşılanır; böylece kullanıcı Türkçe bir mesaj görür
        // (WCAG 3.3.1).
        if ($this->quantity === null) {
            $this->addError('quantity', 'Lütfen geçerli bir adet girin.');

            return;
        }

        $this->validate([
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        if (! $this->product['variant_id']) {
            $this->addError('quantity', 'Bu ürün şu anda satın alınamıyor.');

            return;
        }

        $variant = $this->productVariant();

        if ($variant->stock !== null && $this->quantity > $variant->stock) {
            $this->addError('quantity', 'Seçilen adet mevcut stoktan fazla.');

            return;
        }

        $channel = $variant->product->channels()
            ->where('handle', 'web')
            ->first();

        if ($channel instanceof Channel) {
            CartSession::setChannel($channel);
        }

        CartSession::manager()->add(
            $variant,
            $this->quantity,
        );

        $this->added = true;
        $cart = CartSession::current();
        $count = $cart ? (int) $cart->lines()->sum('quantity') : 0;
        $this->dispatch('cart-updated', count: $count);
    }

    protected function productVariant()
    {
        return ProductVariant::query()
            ->whereKey($this->product['variant_id'])
            ->whereHas('product', function ($query) {
                $query
                    ->where('status', 'published')
                    ->whereHas('urls', fn ($urlQuery) => $urlQuery->where('slug', $this->slug));
            })
            ->firstOrFail();
    }

    public function updatedQuantity(): void
    {
        if (! $this->product['variant_id'] || $this->quantity === null || $this->quantity < 1) {
            return;
        }

        // Adet değişince birim fiyatı yeniden çözümle (miktar kademesi olabilir).
        $this->updateSelectedVariant($this->productVariant());
    }

    protected function updateSelectedVariant(?ProductVariant $variant): void
    {
        if (! $variant) {
            return;
        }

        // Adet boşaltıldığında fiyat hesabı için en küçük geçerli adet kullanılır;
        // alan boş olsa bile sayfa fiyatı göstermeye devam eder.
        $this->product['price'] = StorefrontPricing::forVariantInclTax($variant, $this->quantity ?? 1);
        $this->product['stock'] = $variant->stock;
        $this->product['variant_id'] = $variant->id;
    }

    /**
     * Phase 4 — Ortak Öznitelik Teknik Özellikler Tablosu.
     *
     * StorefrontCollectionSetting::filterableAttributeIdsFor($collectionId) doluysa
     * yalnızca o ID'lerdeki (attribute_type='product', filterable=true),
     * boş/null ise tüm filterable Lunar Attribute kayıtlarını alır.
     * Üründe dolu olan değerleri ['label' => ..., 'value' => ...] olarak doldurur.
     * Ürünün markası varsa en başa Marka satırını ekler.
     */
    protected function buildSpecifications(Product $product, ?int $collectionId): void
    {
        $this->specifications = [];

        // Marka varsa en başa ekle
        if ($this->brandName) {
            $this->specifications[] = [
                'label' => __('storefront.pdp.brand'),
                'value' => $this->brandName,
            ];
        }

        // İzin verilen filterable öznitelikleri çöz
        if ($collectionId !== null) {
            $allowedIds = StorefrontCollectionSetting::filterableAttributeIdsFor($collectionId);

            if ($allowedIds !== null && $allowedIds !== []) {
                $attributes = Attribute::query()
                    ->where('attribute_type', 'product')
                    ->where('filterable', true)
                    ->whereIn('id', $allowedIds)
                    ->get(['id', 'handle', 'name']);
            } else {
                $attributes = Attribute::query()
                    ->where('attribute_type', 'product')
                    ->where('filterable', true)
                    ->get(['id', 'handle', 'name']);
            }
        } else {
            $attributes = Attribute::query()
                ->where('attribute_type', 'product')
                ->where('filterable', true)
                ->get(['id', 'handle', 'name']);
        }

        foreach ($attributes as $attribute) {
            $value = $product->translateAttribute($attribute->handle);

            if ($value !== null && $value !== '') {
                $this->specifications[] = [
                    'label' => (string) $attribute->translate('name'),
                    'value' => (string) $value,
                ];
            }
        }
    }

    /**
     * Phase 4 — Öncelikli şerit rozeti.
     *
     * ProductCardStripResolver::resolve() ile ürünün tekil öncelikli şeridini hesaplar.
     */
    protected function resolveStrip(Product $product): ?array
    {
        $productData = [
            'tags' => $product->tags->pluck('value')->all(),
            'strip_labels' => [],
            'strip_labels_tr' => [],
            'strip_labels_en' => [],
            'flash_ends_at' => null,
        ];

        return (new ProductCardStripResolver)->resolve($productData, app()->getLocale());
    }

    /**
     * Phase 4 — Benzer Ürünler.
     *
     * Aynı koleksiyondaki mevcut ürün hariç, status='published' en fazla 8 ürünü
     * (media, variants.prices.currency, urls, tags) yükler; StorefrontPricing,
     * StorefrontRatings ve ProductCardStripResolver::resolve() ile 'strip' ekleyerek doldurur.
     */
    protected function loadRelatedProducts(?int $collectionId, int $currentProductId): void
    {
        if (! $collectionId) {
            $this->relatedProducts = [];

            return;
        }

        $products = Product::with([
            'media',
            'variants.prices.currency',
            'urls',
            'tags',
        ])
            ->where('status', 'published')
            ->whereHas('collections', fn ($query) => $query->where('lunar_collections.id', $collectionId))
            ->where('id', '!=', $currentProductId)
            ->limit(8)
            ->get();

        if ($products->isEmpty()) {
            $this->relatedProducts = [];

            return;
        }

        $productIds = $products->pluck('id')->all();
        $ratings = StorefrontRatings::forProducts($productIds);

        $this->relatedProducts = $products->map(function (Product $product) use ($ratings) {
            $primaryMedia = $product->media()->orderBy('order_column')->first();
            $variant = $product->variants->first();

            $price = $variant ? StorefrontPricing::forVariantInclTax($variant) : null;
            $rating = $ratings[$product->id] ?? null;

            $productData = [
                'id' => $product->id,
                'name' => (string) ($product->translateAttribute('name') ?? ''),
                'description' => (string) ($product->translateAttribute('description') ?? ''),
                'image_url' => $primaryMedia?->getUrl(),
                'price' => $price,
                'stock' => $variant?->stock,
                'url' => $product->urls->first()?->slug,
                'tags' => $product->tags->pluck('value')->all(),
                'reviews_count' => $rating['reviews_count'] ?? 0,
                'rating' => $rating['rating'] ?? null,
            ];

            $productData['strip'] = (new ProductCardStripResolver)->resolve($productData, app()->getLocale());

            return $productData;
        })->values()->all();
    }

    /**
     * Arama motorları için Product şeması (JSON-LD). Fiyat, kullanıcıya
     * gösterilen KDV dahil tutar ile tutarlıdır.
     * Onaylı yorumlar varsa AggregateRating dahil edilir.
     * Marka varsa Brand şeması eklenir.
     */
    public function getProductSchema(): array
    {
        $price = $this->product['price'] ?? null;
        $stock = $this->product['stock'] ?? null;

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => (string) $this->product['name'],
            'description' => Str::limit((string) $this->product['description'], 300) ?: null,
            'image' => array_values(array_filter(array_column($this->images, 'url'))),
            'url' => url()->current(),
        ];

        // SKU - varyant varsa varyant SKU'su, yoksa ürün ID
        if ($this->product['variant_id']) {
            $variant = ProductVariant::find($this->product['variant_id']);
            if ($variant && $variant->sku) {
                $schema['sku'] = (string) $variant->sku;
            }
        }

        // Brand
        if ($this->brandName) {
            $schema['brand'] = [
                '@type' => 'Brand',
                'name' => $this->brandName,
            ];
        }

        if (filled($price)) {
            $schema['offers'] = [
                '@type' => 'Offer',
                'price' => number_format((float) $price / 100, 2, '.', ''),
                'priceCurrency' => 'TRY',
                'availability' => ($stock !== null && $stock <= 0)
                    ? 'https://schema.org/OutOfStock'
                    : 'https://schema.org/InStock',
                'url' => url()->current(),
            ];
        }

        // AggregateRating - sadece onaylı yorum varsa
        if ($this->reviewsCount > 0 && $this->ratingAverage !== null) {
            $schema['aggregateRating'] = [
                '@type' => 'AggregateRating',
                'ratingValue' => (float) $this->ratingAverage,
                'reviewCount' => (int) $this->reviewsCount,
                'bestRating' => 5,
                'worstRating' => 1,
            ];
        }

        return array_filter($schema, fn ($value) => $value !== null && $value !== []);
    }

    /**
     * Phase 4 — BreadcrumbList şeması (JSON-LD).
     *
     * Ana Sayfa -> Koleksiyon -> (varsa Marka+Koleksiyon) -> Ürün
     * için geçerli schema.org BreadcrumbList dizisini üretir.
     */
    public function getBreadcrumbSchema(): array
    {
        $items = [
            [
                '@type' => 'ListItem',
                'position' => 1,
                'name' => __('storefront.breadcrumb.home'),
                'item' => url('/'),
            ],
        ];

        $position = 2;

        if ($this->product['collection'] && $this->product['collection_url']) {
            $collectionUrl = url('/koleksiyon/'.$this->product['collection_url']);

            // Eğer marka varsa, "Marka Koleksiyon" birleşik adıyla birleşik URL
            if ($this->brandName && $this->brandKey) {
                $collectionUrl .= '?brand['.$this->brandKey.']=1';
            }

            $items[] = [
                '@type' => 'ListItem',
                'position' => $position++,
                'name' => $this->brandName ? $this->brandName.' '.$this->product['collection'] : $this->product['collection'],
                'item' => $collectionUrl,
            ];
        }

        $items[] = [
            '@type' => 'ListItem',
            'position' => $position,
            'name' => (string) $this->product['name'],
            'item' => url()->current(),
        ];

        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $items,
        ];
    }

    public function render()
    {
        return view('livewire.storefront.product-page')->layoutData([
            'title' => (string) $this->product['name'],
            'description' => Str::limit((string) $this->product['description'], 150),
            'ogImage' => $this->product['image_url'] ?? null,
        ]);
    }
}
