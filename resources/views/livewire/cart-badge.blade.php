<a href="{{ route('cart') }}" class="relative inline-flex items-center text-sm underline">
    Cart
    @if($this->count > 0)
        <span class="ml-2 inline-flex items-center justify-center min-w-6 h-6 px-2 rounded-full bg-blue-600 text-white text-xs">
            {{ $this->count }}
        </span>
    @endif
</a>
