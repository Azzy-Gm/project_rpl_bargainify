@extends('layouts.app')
@section('title', 'Notifikasi - BukanMarket')
@section('content')
<div class="narrow-page notifications-page">
    <div class="page-heading"><div><p class="eyebrow">PEMBARUAN AKTIVITAS</p><h1>Notifikasi</h1></div><span class="role-chip">Mode {{ ucfirst(session('role')) }}</span></div>
    @forelse($grouped as $heading => $items)
        <h3 class="notification-group-title">{{ $heading }}</h3>
        @foreach($items as $item)
            @include('partials.notif-item', ['item' => $item])
        @endforeach
    @empty
        <div class="empty-state">Belum ada notifikasi untuk peran ini. Aktivitas penawaran dan pembayaran akan muncul di sini.</div>
    @endforelse
</div>
@endsection
@push('styles')<link rel="stylesheet" href="{{ asset('css/notifications.css') }}">@endpush
