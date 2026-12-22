<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'PasarKembali')</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    @stack('styles')
</head>
<body>
@if(session()->has('user'))
    @include('partials.header')
    <div class="app-shell">
        <main class="main-content">@yield('content')</main>
        @include('partials.sidebar')
    </div>
@else
    @yield('auth-content')
@endif
<script src="{{ asset('js/app.js') }}"></script>
@stack('scripts')
</body>
</html>
