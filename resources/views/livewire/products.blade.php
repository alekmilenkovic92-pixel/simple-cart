<div class="max-w-5xl mx-auto py-8">
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-bold">Products</h1>

        <a href="{{ route('cart') }}" wire:navigate class="text-sm underline">
            View cart
        </a>
    </div>
    @if (session()->has('cart_message'))
    <div class="mb-4 rounded border border-blue-200 bg-blue-50 px-4 py-3 text-blue-800">
        {{ session('cart_message') }}
    </div>
    @endif
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
        @foreach($products as $product)
        <div class="border rounded-lg p-4 bg-white">
            <div class="font-semibold text-lg">{{ $product->name }}</div>
            <div class="text-gray-700 mt-1">€{{ number_format($product->price, 2) }}</div>
            <div class="text-sm text-gray-500 mt-1">Stock: {{ $product->quantity }}</div>
            <div class="mt-4 flex items-center gap-2">
                <button
                    type="button"
                    wire:click="decrement({{ $product->id }})"
                    class="px-3 py-2 rounded border">-</button>

                <input
                    type="number"
                    min="1"
                    class="w-16 border rounded px-2 py-2 text-center"
                    wire:model.live="qty.{{ $product->id }}" />

                <button
                    type="button"
                    wire:click="increment({{ $product->id }})"
                    class="px-3 py-2 rounded border">+</button>

                <button
                    type="button"
                    wire:click="addToCart({{ $product->id }})"
                    class="ml-auto bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700 disabled:opacity-50"
                    @disabled($product->quantity <= 0)>
                        Add
                </button>
            </div>

            @if($product->quantity <= 0)
                <div class="text-xs text-red-600 mt-2">Out of stock
        </div>
        @endif
    </div>
    @endforeach
</div>
</div>