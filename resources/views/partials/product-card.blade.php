@php
    $isModel = is_object($product);
    $id = $isModel ? $product->prod_id : $product['id'];
    $name = $isModel ? $product->nama : $product['name'];
    $price = $isModel ? (float) $product->harga : (float) $product['price'];
    $sold = $isModel ? ($product->sts_prod === 'sold') : !empty($product['sold']);
    $location = $isModel ? ($product->seller?->alamat ?? '-') : ($product['location'] ?? '-');
@endphp
<a class="product-card" href="{{ route('products.show', $id) }}">
    <div class="product-photo">
        @include('partials.product-image', ['product' => $product])
        @if($sold)<b class="sold-label">Sold Out</b>@endif
    </div>
    <div class="product-info">
        <strong>Rp {{ number_format($price, 0, ',', '.') }}</strong>
        <span>{{ $name }}</span>
        <small>⌖ {{ $location }}</small>
    </div>
</a>
