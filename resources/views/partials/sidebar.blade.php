<aside class="sidebar">
    <a href="{{ route('home') }}" title="Beranda" aria-label="Beranda">@include('partials.icons.home')</a>
    <a href="{{ route('notifications') }}" title="Notifikasi" aria-label="Notifikasi">@include('partials.icons.bell')</a>
    <a href="{{ route('profile') }}" title="Profil" aria-label="Profil">@include('partials.icons.user')</a>
    <div class="sidebar-spacer"></div>
    <form method="POST" action="{{ route('role.switch') }}">@csrf
        <button type="submit" title="Ganti Peran Buyer/Seller" aria-label="Ganti Peran">⇄</button>
    </form>
    <small>{{ strtoupper(session('role', 'BUYER')) }}</small>
    <form method="POST" action="{{ route('logout') }}">@csrf
        <button type="submit" title="Logout" aria-label="Logout">↪</button>
    </form>
</aside>
