{{-- Kerangka halaman Login & Register --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Masuk') - Bargainify</title>
    <link rel="stylesheet" href="{{ asset('css/base.css') }}">
    <link rel="stylesheet" href="{{ asset('css/auth.css') }}">
</head>
<body class="halaman-auth">
    <main class="kartu-auth">
        <img src="{{ asset('images/logo.svg') }}" alt="Logo Bargainify" class="logo-auth">
        @include('partials.alert')
        @yield('content')
    </main>
</body>
</html>
