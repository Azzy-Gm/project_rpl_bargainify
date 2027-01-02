@php
    $isModel = is_object($product);
    $photoUrl = $isModel
        ? ($product->relationLoaded('images') ? $product->images->sortBy('urutan')->first()?->url : null)
        : (!empty($product['photo']) ? asset($product['photo']) : null);
    $altName = $isModel ? $product->nama : ($product['name'] ?? 'Produk');
@endphp
@if(!empty($photoUrl))
    <img class="product-image" src="{{ $photoUrl }}" alt="{{ $altName }}">
@else
    <span>Belum ada foto</span>
@endif
