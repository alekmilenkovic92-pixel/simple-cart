<?php

namespace App\Livewire;

use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class Products extends Component
{
    /**
     * Desired quantities keyed by product_id.
     *
     * @var array<int,int>
     */
    public array $qty = [];

    public function mount(): void
    {
        // default desired quantity = 1 for all products shown
        foreach (Product::select('id')->get() as $p) {
            $this->qty[$p->id] = 1;
        }
    }

    public function increment(int $productId): void
    {
        $this->qty[$productId] = ($this->qty[$productId] ?? 1) + 1;
    }

    public function decrement(int $productId): void
    {
        $current = (int) ($this->qty[$productId] ?? 1);
        $this->qty[$productId] = max(1, $current - 1);
    }

    public function addToCart(int $productId): void
    {
        $user = Auth::user();
        assert($user instanceof User);

        $product = Product::findOrFail($productId);

        $stock = (int) $product->quantity;

        // How many user wants to add from UI input
        $qtyToAdd = max(1, (int) ($this->qty[$productId] ?? 1));

        // If no stock at all
        if ($stock <= 0) {
            session()->flash('cart_message', "{$product->name} is out of stock.");
            $this->qty[$productId] = 1;
            return;
        }

        $cart = $user->getOrCreateCart();

        $item = $cart->items()->where('product_id', $product->id)->first();

        $currentQty = (int) ($item?->quantity ?? 0);

        // Already at max
        if ($currentQty >= $stock) {
            session()->flash('cart_message', "You already reached the limit of item of {$product->name} in your cart. You have {$stock}");
            $this->qty[$productId] = 1;
            return;
        }

        // Only allow up to remaining stock
        $remaining = $stock - $currentQty;
        $qtyActuallyAdded = min($qtyToAdd, $remaining);

        if ($item) {
            $item->update(['quantity' => $currentQty + $qtyActuallyAdded]);
        } else {
            $cart->items()->create([
                'product_id' => $product->id,
                'quantity' => $qtyActuallyAdded,
            ]);
        }

        $newTotal = $currentQty + $qtyActuallyAdded;

        // Message if they tried to add more than available
        if ($qtyActuallyAdded < $qtyToAdd) {
            session()->flash(
                'cart_message',
                "Only {$qtyActuallyAdded} of {$product->name} added. You now have reached the limit of {$product->name}:{$stock}"
            );
        } else {
            session()->flash('cart_message', "Added {$qtyToAdd} items of {$product->name} to cart. Total {$product->name} ({$newTotal}/{$stock})");
        }

        // reset UI qty back to 1 after add (nice UX)
        $this->qty[$productId] = 1;

        // tell navbar badge to refresh
        $this->dispatch('cart-updated');
    }


    public function render()
    {
        return view('livewire.products', [
            'products' => Product::orderBy('name')->get(),
        ]);
    }
}
