@php
    $isModel = is_object($product);
    $photo = $isModel
        ? ($product->relationLoaded('images') ? $product->images->sortBy('urutan')->first()?->url_foto : null)
        : ($product['photo'] ?? null);
    $altName = $isModel ? $product->nama : ($product['name'] ?? 'Produk');
@endphp
@if(!empty($photo))
    <img class="product-image" src="{{ asset($photo) }}" alt="{{ $altName }}">
@else
    <span>Belum ada foto</span>
@endif
