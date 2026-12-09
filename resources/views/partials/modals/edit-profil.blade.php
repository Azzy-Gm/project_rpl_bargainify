{{-- Pop up Edit Profil. Terbuka lagi otomatis kalau validasi gagal --}}
<dialog id="modal-edit-profil" class="modal" {{ $errors->profil->any() ? 'data-auto-open' : '' }}>
    <div class="modal-kepala">
        <h2>Edit Profil</h2>
        <button type="button" class="modal-tutup" data-modal-close aria-label="Tutup">&times;</button>
    </div>

    <form method="POST" action="{{ route('profil.update') }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        @php
    $fotoSaatIni = auth()->user()->foto
        ? asset('storage/' . auth()->user()->foto)
        : asset('images/avatar-default.svg');
        @endphp
        <div class="foto-edit">
            <img id="preview-foto" src="{{ $fotoSaatIni }}" alt="Foto profil">
            <div>
                <button type="button" class="btn" id="tombol-pilih-foto">Pilih Foto</button>
                <input type="file" id="profil-foto" name="foto" accept="image/png,image/jpeg,image/webp" hidden>
                <small>JPG, PNG, atau WebP. Maksimal 2 MB.</small>
            </div>
        </div>
        <p class="error" id="error-foto" {{ $errors->profil->has('foto') ? '' : 'hidden' }}>{{ $errors->profil->first('foto') }}</p>

        <label for="profil-name">Nama</label>
        <input type="text" id="profil-name" name="name" value="{{ old('name', auth()->user()->name) }}" required>
        @error('name', 'profil') <p class="error">{{ $message }}</p> @enderror

        <label for="profil-alamat">Alamat</label>
        <textarea id="profil-alamat" name="alamat" rows="3">{{ old('alamat', auth()->user()->alamat) }}</textarea>
        @error('alamat', 'profil') <p class="error">{{ $message }}</p> @enderror

        <label for="profil-telp">No. Telepon</label>
        <input type="tel" id="profil-telp" name="no_telp" value="{{ old('no_telp', auth()->user()->no_telp) }}">
        @error('no_telp', 'profil') <p class="error">{{ $message }}</p> @enderror

        <label for="profil-email">Email</label>
        <input type="email" id="profil-email" name="email" value="{{ old('email', auth()->user()->email) }}" required>
        @error('email', 'profil') <p class="error">{{ $message }}</p> @enderror

        <div class="modal-aksi">
            <button type="button" class="btn btn-bahaya" data-modal-open="modal-hapus-akun">Hapus Akun</button>
            <button type="submit" class="btn btn-utama">Simpan Akun</button>
        </div>
    </form>
</dialog>
