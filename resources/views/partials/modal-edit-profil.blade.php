<div class="modal-backdrop" id="editModal" @unless($errors->has('confirm_password')) hidden @endunless>
    <section class="modal-card" role="dialog" aria-modal="true" aria-labelledby="editTitle">
        <button type="button" class="modal-close" data-close-modal aria-label="Tutup">×</button>
        <h2 id="editTitle">Edit Profil</h2>
        <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="stack-form">
            @csrf
            <label>Ubah foto profil<input type="file" name="photo" accept="image/*" data-photo-input></label>
            <img class="photo-preview" data-photo-preview alt="Pratinjau foto" hidden>
            <label>Nama<input name="name" value="{{ session('user.name') }}" required></label>
            <label>No. Telepon<input name="phone" value="{{ session('user.phone') }}" required></label>
            <label>Alamat<input name="address" value="{{ session('user.address') }}" required></label>
            <label>Email<input type="email" name="email" value="{{ session('user.email') }}" required></label>
            <label>Password baru<input type="password" name="new_password" minlength="6" placeholder="Kosongkan jika tidak diganti"></label>
            <button class="primary-btn" type="submit">Simpan Perubahan</button>
        </form>
        <div class="delete-account-area">
            <h3>Hapus Akun</h3>
            <p>Tindakan ini menghapus akun demo dari session browser ini.</p>
            <button type="button" class="danger-btn" data-show-delete @if($errors->has('confirm_password')) hidden @endif>Hapus Akun</button>
            <form method="POST" action="{{ route('profile.delete') }}" class="delete-confirm stack-form" data-delete-confirm @unless($errors->has('confirm_password')) hidden @endunless>
                @csrf
                <label>Masukkan password untuk konfirmasi<input type="password" name="confirm_password" required></label>
                @error('confirm_password')<div class="alert">{{ $message }}</div>@enderror
                <div class="delete-actions">
                    <button class="outline-btn" type="button" data-cancel-delete>Batal</button>
                    <button class="danger-btn" type="submit">Konfirmasi Hapus Akun</button>
                </div>
            </form>
        </div>
    </section>
</div>
