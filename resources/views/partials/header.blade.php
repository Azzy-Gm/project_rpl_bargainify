@php
    $hasUnread = \Illuminate\Support\Facades\Auth::check()
        ? \App\Models\Notification::where('user_id', \Illuminate\Support\Facades\Auth::id())->where('is_read', false)->exists()
        : false;
@endphp
<header class="topbar">
    <a class="brand" href="{{ route('home') }}"><span>Bargainify</span></a>
    <a class="home-icon" href="{{ route('home') }}" aria-label="Beranda" title="Beranda">@include('partials.icons.home')</a>
    <form class="search-form" action="{{ route('home') }}" method="GET">
        <input type="search" name="q" placeholder="Cari produk..." value="{{ request('q') }}">
        <button type="submit">Cari</button>
    </form>
    <a class="header-icon" href="{{ route('notifications') }}" aria-label="Notifikasi" title="Notifikasi">@include('partials.icons.bell')
        @if($hasUnread)<i class="header-dot"></i>@endif
    </a>
    <a class="profile-shortcut" href="{{ route('profile') }}" aria-label="Profil">
        @if(session('user.photo'))<img src="{{ asset('storage/'.session('user.photo')) }}" alt="Foto profil">
        @else<span class="avatar">@include('partials.icons.user')</span>@endif
    </a>
</header>
