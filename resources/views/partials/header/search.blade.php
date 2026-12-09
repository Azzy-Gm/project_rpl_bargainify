<form action="{{ route('home') }}" method="GET" class="search" role="search">
    <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari produk..." aria-label="Cari produk">
    <button type="submit">Cari</button>
</form>
