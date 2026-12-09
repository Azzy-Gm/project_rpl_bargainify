<div class="dropdown">
    <button type="button" class="tombol-ikon" data-dropdown-toggle="menu-notifikasi" aria-label="Notifikasi" aria-expanded="false">
        <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M6 9a6 6 0 0 1 12 0c0 6 2 8 2 8H4s2-2 2-8M10 21h4"/>
        </svg>
    </button>
    <div class="dropdown-menu" id="menu-notifikasi" hidden>
        <p class="dropdown-judul">Notifikasi</p>
        {{-- Nanti diganti dengan @foreach data notifikasi dari database --}}
        <p class="dropdown-kosong">Belum ada notifikasi.</p>
    </div>
</div>
