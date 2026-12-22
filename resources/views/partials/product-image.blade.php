@if(!empty($product['photo']))
    <img class="product-image" src="{{ asset($product['photo']) }}" alt="{{ $product['name'] }}">
@else
    <span>Foto Dummy</span>
@endif
