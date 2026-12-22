@extends('layouts.app')
@section('title', 'Profil')
@section('content')
<div class="profile-page narrow-page">
    <p class="eyebrow">AKUN SAYA</p><h1>Profil</h1>
    @if(session('success'))<div class="success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert">{{ $errors->first() }}</div>@endif
    <section class="profile-card">
        @if(session('user.photo'))<img class="profile-photo" src="{{ asset('storage/'.session('user.photo')) }}" alt="Foto profil">
        @else<span class="profile-photo profile-initial">{{ strtoupper(mb_substr(session('user.name'), 0, 1)) }}</span>@endif
        <h2>{{ session('user.name') }}</h2><p>{{ session('user.email') }}</p>
        <div class="profile-details"><div><small>Alamat</small><b>{{ session('user.address') }}</b></div><div><small>No. Telepon</small><b>{{ session('user.phone') }}</b></div><div><small>Peran demo</small><b>{{ ucfirst(session('role')) }}</b></div></div>
        <div class="profile-actions"><button type="button" class="primary-btn" data-open-modal>Edit Profil</button><form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" class="outline-btn">Logout</button></form></div>
    </section>
    <form method="POST" action="{{ route('role.switch') }}" class="role-switch-form">@csrf<button class="text-btn" type="submit">⇄ Ganti Peran (Buyer/Seller)</button></form>
</div>
@include('partials.modal-edit-profil')
@endsection
@push('styles')<link rel="stylesheet" href="{{ asset('css/profile.css') }}">@endpush
@push('scripts')<script src="{{ asset('js/profile.js') }}"></script>@endpush
