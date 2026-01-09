<?php

namespace App\Livewire;

use App\Models\CartItem;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use App\Jobs\SendLowStockEmail;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class Cart extends Component
{
    /**
     * Holds editable quantities keyed by cart_item_id.
     *
     * @var array<int,int>
     */
    public array $quantities = [];

    /**
     * Input: none
     * Output: void
     * Side effects: initializes $quantities from DB for current user cart
     */
    public function mount(): void
    {
        $user = Auth::user();
        assert($user instanceof User);

        $cart = $user->cart()->with('items.product')->first();

        if (! $cart) {
            return;
        }

        foreach ($cart->items as $item) {
            $this->quantities[$item->id] = $item->quantity;
        }
    }

    /**
     * Input: int $cartItemId
     * Output: void
     * Side effects: updates item quantity in DB and local state, with stock checks
     */
    public function updateQuantity(int $cartItemId): void
    {
        $user = Auth::user();
        assert($user instanceof User);

        $cart = $user->getOrCreateCart();

        $item = $cart->items()
            ->with('product:id,name,quantity') // load stock + name
            ->whereKey($cartItemId)
            ->firstOrFail();

        $requested = (int) ($this->quantities[$cartItemId] ?? 1);
        $requested = max(1, $requested);

        $stock = (int) $item->product->quantity;

        // If product is out of stock now, force to 0? (or 1, but that would violate stock)
        // Since your cart input min=1, best UX is: clamp to max 1..stock, but if stock=0, remove.
        if ($stock <= 0) {
            $item->delete();
            unset($this->quantities[$cartItemId]);

            session()->flash('cart_message', "{$item->product->name} is out of stock and was removed from your cart.");
            $this->dispatch('cart-updated');
            return;
        }

        $finalQty = min($requested, $stock);

        $item->update(['quantity' => $finalQty]);
        $this->quantities[$cartItemId] = $finalQty;

        if ($finalQty < $requested) {
            session()->flash(
                'cart_message',
                "Quantity adjusted. {$item->product->name} has only {$stock} in stock, so your cart was set to {$finalQty}/{$stock}."
            );
        } else {
            session()->flash(
                'cart_message',
                "Updated {$item->product->name} quantity to {$finalQty}/{$stock}."
            );
        }

        // refresh navbar badge
        $this->dispatch('cart-updated');
    }


    /**
     * Input: int $cartItemId
     * Output: void
     * Side effects: removes item from cart in DB, updates local state
     */
    public function removeItem(int $cartItemId): void
    {
        $user = Auth::user();
        assert($user instanceof User);

        $cart = $user->getOrCreateCart();

        $cart->items()->whereKey($cartItemId)->delete();
        unset($this->quantities[$cartItemId]);

        $this->dispatch('cart-updated');
    }

    /**
     * Input: none
     * Output: \Illuminate\View\View
     */
    public function render()
    {
        $user = Auth::user();
        assert($user instanceof User);

        $cart = $user->cart()->with('items.product')->first();

        $items = $cart?->items ?? collect();

        $total = $items->sum(fn($item) => $item->quantity * (float) $item->product->price);

        return view('livewire.cart', [
            'items' => $items,
            'total' => $total,
        ]);
    }
    public function placeOrder(): void
    {

        $user = Auth::user();
        assert($user instanceof User);

        $cart = $user->cart()->with('items.product')->first();

        if (! $cart || $cart->items->isEmpty()) {
            session()->flash('cart_message', 'Choose some products before placing an order.');
            return;
        }

        $threshold = 5;

        try {
            DB::transaction(function () use ($user, $cart, $threshold) {
                $productIds = $cart->items->pluck('product_id')->all();

                $products = Product::whereIn('id', $productIds)
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                foreach ($cart->items as $item) {
                    $product = $products[$item->product_id] ?? null;

                    if (! $product) {
                        throw new \RuntimeException('One of the products in your cart no longer exists.');
                    }

                    if ((int) $item->quantity > (int) $product->quantity) {
                        throw new \RuntimeException("Not enough stock for {$product->name}. Available: {$product->quantity}.");
                    }
                }

                $order = Order::create([
                    'user_id' => $user->id,
                    'status'  => 'paid',
                    'total'   => 0,
                ]);

                $total = 0;

                foreach ($cart->items as $item) {
                    $product = $products[$item->product_id];

                    $qty = (int) $item->quantity;
                    $unitPrice = (float) $product->price;

                    $order->items()->create([
                        'product_id' => $product->id,
                        'quantity'   => $qty,
                        'unit_price' => $unitPrice,
                    ]);

                    $total += $qty * $unitPrice;

                    $product->quantity = (int) $product->quantity - $qty;
                    $product->save();

                    if ((int) $product->quantity < $threshold && $product->low_stock_notified_at === null) {
                        $product->low_stock_notified_at = now();
                        $product->save();
                        Log::info('LowStock job sending mail', [
                            'to' => config('mail.admin_email'),
                            'product' => $product->name,
                            'qty' => (int) $product->quantity,
                            'mailer' => config('mail.default'),
                        ]);
                        SendLowStockEmail::dispatch($product->id);
                    }
                }

                $order->update(['total' => $total]);

                $cart->items()->delete();
                $this->quantities = [];
            });

            // ✅ only runs if transaction COMMITTED successfully
            session()->flash('cart_message', '✅ Order placed successfully!');
            $this->dispatch('cart-updated');
        } catch (\Throwable $e) {
            // log the real error for debugging
            report($e);

            // user-friendly message
            session()->flash('cart_message', '❌ Order failed: ' . $e->getMessage());

            // optional: keep badge consistent if anything changed earlier
            $this->dispatch('cart-updated');
        }
    }
}
