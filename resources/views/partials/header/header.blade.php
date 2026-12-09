{{-- Susunan header: kiri = logo, tengah = home + search, kanan = notifikasi + profil --}}
<header class="header">
    <div class="header-kiri">
        @include('partials.header.logo')
    </div>
    <div class="header-tengah">
        @include('partials.header.home-link')
        @include('partials.header.search')
    </div>
    <div class="header-kanan">
        @include('partials.header.notifikasi')
        @include('partials.header.profil')
    </div>
</header>
