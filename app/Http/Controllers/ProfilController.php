<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Storage;

class ProfilController extends Controller
{
    public function update(Request $request)
    {
        $user = $request->user();

        $data = $request->validateWithBag('profil', [
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'name' => ['required', 'string', 'max:100'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'no_telp' => ['nullable', 'regex:/^[0-9+\- ]{8,20}$/'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
        ], [
            'foto.image' => 'File harus berupa gambar.',
            'foto.mimes' => 'Format foto harus JPG, PNG, atau WebP.',
            'foto.max' => 'Ukuran foto maksimal 2 MB.',
            'foto.uploaded' => 'Foto gagal diunggah. Pastikan ukurannya maksimal 2 MB.',
            'no_telp.regex' => 'Nomor telepon tidak valid.',
            'email.unique' => 'Email sudah dipakai akun lain.',
        ]);

        // Foto hanya diganti kalau user memilih file baru
        unset($data['foto']);
        if ($request->hasFile('foto')) {
            if ($user->foto) {
                Storage::disk('public')->delete($user->foto); // hapus foto lama
            }
            $data['foto'] = $request->file('foto')->store('foto-profil', 'public');
        }

        $user->forceFill($data)->save();

        return back()->with('status', 'Profil berhasil diperbarui.');
    }

    public function destroy(Request $request)
    {
        $request->validateWithBag('hapus', [
            'password' => ['required', 'current_password'],
        ], [
            'password.current_password' => 'Password salah.',
        ]);

        $user = $request->user();

        // Hapus file foto supaya tidak tertinggal di storage
        if ($user->foto) {
            Storage::disk('public')->delete($user->foto);
        }

        Auth::logout();
        $user->delete();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Akun sudah dihapus.');
    }
}