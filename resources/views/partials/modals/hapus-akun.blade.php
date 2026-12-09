{{-- Konfirmasi + password sebelum akun dihapus (sesuai activity diagram) --}}
<dialog id="modal-hapus-akun" class="modal" {{ $errors->hapus->any() ? 'data-auto-open' : '' }}>
    <div class="modal-kepala">
        <h2>Hapus Akun?</h2>
        <button type="button" class="modal-tutup" data-modal-close aria-label="Tutup">&times;</button>
    </div>
    <p>Akun yang sudah dihapus tidak bisa dikembalikan. Masukkan password untuk konfirmasi.</p>

    <form method="POST" action="{{ route('profil.destroy') }}">
        @csrf
        @method('DELETE')

        <label for="hapus-password">Password</label>
        <input type="password" id="hapus-password" name="password" required>
        @error('password', 'hapus') <p class="error">{{ $message }}</p> @enderror

        <div class="modal-aksi">
            <button type="button" class="btn" data-modal-close>Batal</button>
            <button type="submit" class="btn btn-bahaya">Ya, Hapus</button>
        </div>
    </form>
</dialog>
