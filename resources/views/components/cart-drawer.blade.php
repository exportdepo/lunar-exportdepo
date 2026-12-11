{{--
    ExportDepo sepet çekmecesi (drawer) kabuğu.

    İçerik Livewire `CartDrawer` bileşeni tarafından sağlanır:
    - Sepet satırları, toplamlar, CTA'lar
    - `cart-updated` olayında hem satırlar hem başlık (Sepetim (N ürün)) otomatik yenilenir
    - header + mobile-dock butonları `$store.cartDrawer.toggle()` ile tetikler
--}}
<livewire:storefront.cart-drawer />