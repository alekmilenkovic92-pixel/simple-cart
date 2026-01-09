<div class="max-w-4xl mx-auto py-8">
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-bold">Your Cart</h1>
        <a href="{{ route('products') }}" class="text-sm underline">Back to products</a>
    </div>
    @if (session()->has('cart_message'))
    <div class="mb-4 rounded border border-blue-200 bg-blue-50 px-4 py-3 text-blue-800">
        {{ session('cart_message') }}
    </div>
    @endif
    @if($items->isEmpty())
    <div class="p-6 border rounded bg-white">
        Your cart is empty.
    </div>
    @else
    <div class="space-y-4">
        @foreach($items as $item)
        <div class="border rounded p-4 bg-white flex items-center justify-between gap-4">
            <div>
                <div class="font-semibold">{{ $item->product->name }}</div>
                <div class="text-sm text-gray-600">
                    €{{ number_format($item->product->price, 2) }} each
                </div>
            </div>

            <div class="flex items-center gap-3">
                <input
                    type="number"
                    min="1"
                    class="w-20 border rounded px-2 py-1"
                    wire:model.defer="quantities.{{ $item->id }}" />

                <button
                    class="px-3 py-1 rounded bg-gray-800 text-white"
                    wire:click="updateQuantity({{ $item->id }})">
                    Update
                </button>

                <button
                    class="px-3 py-1 rounded bg-red-600 text-white"
                    wire:click="removeItem({{ $item->id }})">
                    Remove
                </button>
            </div>
        </div>
        @endforeach
    </div>

    <div class="mt-6 text-right font-semibold">
        Total: €{{ number_format($total, 2) }}
    </div>
    @endif
    <div class="mt-6 flex items-center justify-between">
        <div class="font-semibold">
            Total: €{{ number_format($total, 2) }}
        </div>

        <button
            wire:click="placeOrder"
            class="px-4 py-2 rounded bg-green-600 text-white hover:bg-green-700">
            Place order
        </button>
    </div>
</div>