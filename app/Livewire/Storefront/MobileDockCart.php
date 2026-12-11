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
    public function refreshCart(): void
    {
        $cart = CartSession::current();

        if (! $cart) {
            $this->count = 0;
            $this->total = 0;

            return;
        }

        $cart->refresh();
        $cart->recalculate();

        $this->count = (int) $cart->count();
        $this->total = (int) ($cart->total?->value ?? 0);
    }

    public function render()
    {
        return view('livewire.storefront.mobile-dock-cart');
    }
}
