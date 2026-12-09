@php
    $foto = auth()->user()->foto
        ? asset('storage/' . auth()->user()->foto)
        : asset('images/avatar-default.svg');
@endphp

<div class="dropdown">
    <button type="button" class="avatar" data-dropdown-toggle="menu-profil" aria-label="Menu profil" aria-expanded="false">
        <img src="{{ $foto }}" alt="Foto profil">
    </button>
    <div class="dropdown-menu" id="menu-profil" hidden>
        <p class="dropdown-judul">{{ auth()->user()->name }}</p>
        <button type="button" class="dropdown-item" data-modal-open="modal-edit-profil">Edit Profil</button>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="dropdown-item bahaya">Logout</button>
        </form>
    </div>
</div>
