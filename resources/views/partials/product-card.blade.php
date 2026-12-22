<a class="product-card" href="{{ route('product.detail', $product['id']) }}">
    <div class="product-photo">
        @include('partials.product-image', ['product' => $product])
        @if($product['sold'])<b class="sold-label">Sold Out</b>@endif
    </div>
    <div class="product-info">
        <strong>Rp {{ number_format($product['price'], 0, ',', '.') }}</strong>
        <span>{{ $product['name'] }}</span>
        <small>⌖ {{ $product['location'] }}</small>
    </div>
</a>
