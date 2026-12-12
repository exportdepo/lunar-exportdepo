<?php

namespace App\Livewire\Storefront;

use Livewire\Attributes\On;
use Livewire\Component;
use Lunar\Facades\CartSession;

class MobileDockCart extends Component
{
    public int $count = 0;

    public int $total = 0;

    public function mount(): void
    {
        $this->refreshCart();
    }

    #[On('cart-updated')]
    public function refreshCart(?int $count = null): void
    {
        // Eğer count parametresi geldiyse, veritabanı sorgusu yapmadan doğrudan kullan
        if ($count !== null) {
            $this->count = $count;
            $this->total = $count > 0 ? 0 : 0; // total will be 0 when cart is empty, otherwise will be updated on next full refresh

            return;
        }

        $cart = CartSession::current();

        if (! $cart) {
            $this->count = 0;
            $this->total = 0;

            return;
        }

        $cart->refresh();
        $cart->recalculate();

        // Toplam adet: satır bazında quantity toplamı (Cart::count() satır sayısını döndürür, adet toplamı değil)
        $this->count = (int) $cart->lines()->sum('quantity');
        $this->total = (int) ($cart->total?->value ?? 0);
    }

    public function render()
    {
        return view('livewire.storefront.mobile-dock-cart');
    }
}
