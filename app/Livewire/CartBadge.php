<?php

namespace App\Livewire;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\Attributes\On;


class CartBadge extends Component
{
    #[Computed]
    public function count(): int
    {
        $user = Auth::user();
        assert($user instanceof User);

        return (int) ($user->cart?->items()->sum('quantity') ?? 0);
    }

    public function render()
    {
        return view('livewire.cart-badge');
    }

    #[On('cart-updated')]
        public function refreshBadge(): void {}

}
