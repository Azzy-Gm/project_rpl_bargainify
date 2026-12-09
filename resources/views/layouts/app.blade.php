{{-- Kerangka halaman setelah login --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Home') - Bargainify</title>
    <link rel="stylesheet" href="{{ asset('css/base.css') }}">
    <link rel="stylesheet" href="{{ asset('css/header.css') }}">
    <link rel="stylesheet" href="{{ asset('css/modal.css') }}">
    @stack('styles')
</head>
<body>
    @include('partials.header.header')

    <main class="konten">
        @include('partials.alert')
        @yield('content')
    </main>

    @include('partials.modals.edit-profil')
    @include('partials.modals.hapus-akun')

    <script src="{{ asset('js/app.js') }}"></script>
    @stack('scripts')
</body>
</html>
