@extends('admin.layouts.app')

@section('title', 'Edit Profil Admin - Bargainify')

@section('content')
  <div class="container px-6 mx-auto grid pb-16">
    <h2 class="my-6 text-2xl font-semibold text-gray-700 dark:text-gray-200">
      Edit Profil Admin
    </h2>

    @if (session('success'))
      <div
        class="px-4 py-3 mb-6 text-sm font-medium text-green-700 bg-green-100 rounded-lg dark:bg-green-700 dark:text-green-100"
      >
        {{ session('success') }}
      </div>
    @endif

    @if ($errors->any())
      <div
        class="px-4 py-3 mb-6 text-sm font-medium text-red-700 bg-red-100 rounded-lg dark:bg-red-700 dark:text-red-100"
      >
        {{ $errors->first() }}
      </div>
    @endif

    <div class="px-6 py-6 mb-8 bg-white rounded-lg shadow-md dark:bg-gray-800">
      <form
        method="POST"
        action="{{ route('admin.profile.update') }}"
        enctype="multipart/form-data"
        class="space-y-5"
      >
        @csrf
        @method('PUT')

        <div class="flex items-center space-x-4">
          @if ($admin->fto_profile)
            <img
              src="{{ asset('storage/' . $admin->fto_profile) }}"
              alt="Foto profil {{ $admin->nama }}"
              class="object-cover w-16 h-16 rounded-full border border-gray-200 dark:border-gray-600"
            />
          @else
            <span
              class="inline-flex items-center justify-center w-16 h-16 text-xl font-bold text-purple-700 bg-purple-100 rounded-full dark:bg-purple-700 dark:text-purple-100"
            >
              {{ strtoupper(mb_substr($admin->nama ?? 'A', 0, 1)) }}
            </span>
          @endif
          <label class="block text-sm">
            <span class="text-gray-700 dark:text-gray-400">Foto Profil (opsional, maks. 2 MB)</span>
            <input
              type="file"
              name="fto_profile"
              accept="image/jpeg,image/png,image/webp"
              class="block w-full mt-1 text-sm text-gray-600 dark:text-gray-300"
            />
          </label>
        </div>

        <label class="block text-sm">
          <span class="text-gray-700 dark:text-gray-400">Nama Lengkap</span>
          <input
            type="text"
            name="nama"
            value="{{ old('nama', $admin->nama) }}"
            required
            class="block w-full mt-1 text-sm dark:border-gray-600 dark:bg-gray-700 focus:border-purple-400 focus:outline-none focus:shadow-outline-purple dark:text-gray-300 dark:focus:shadow-outline-gray form-input rounded-md"
          />
        </label>

        <div class="grid gap-4 md:grid-cols-2">
          <label class="block text-sm">
            <span class="text-gray-700 dark:text-gray-400">Email</span>
            <input
              type="email"
              name="email"
              value="{{ old('email', $admin->email) }}"
              required
              class="block w-full mt-1 text-sm dark:border-gray-600 dark:bg-gray-700 focus:border-purple-400 focus:outline-none focus:shadow-outline-purple dark:text-gray-300 dark:focus:shadow-outline-gray form-input rounded-md"
            />
          </label>

          <label class="block text-sm">
            <span class="text-gray-700 dark:text-gray-400">No. Telepon</span>
            <input
              type="text"
              name="telp"
              value="{{ old('telp', $admin->telp) }}"
              required
              class="block w-full mt-1 text-sm dark:border-gray-600 dark:bg-gray-700 focus:border-purple-400 focus:outline-none focus:shadow-outline-purple dark:text-gray-300 dark:focus:shadow-outline-gray form-input rounded-md"
            />
          </label>
        </div>

        <label class="block text-sm">
          <span class="text-gray-700 dark:text-gray-400">Alamat</span>
          <textarea
            name="alamat"
            rows="3"
            required
            class="block w-full mt-1 text-sm dark:text-gray-300 dark:border-gray-600 dark:bg-gray-700 form-textarea focus:border-purple-400 focus:outline-none focus:shadow-outline-purple dark:focus:shadow-outline-gray rounded-md"
          >{{ old('alamat', $admin->alamat) }}</textarea>
        </label>

        <div class="pt-4 border-t dark:border-gray-700">
          <h4 class="mb-3 text-sm font-semibold text-gray-700 dark:text-gray-300">
            Ubah Password (opsional)
          </h4>
          <div class="grid gap-4 md:grid-cols-2">
            <label class="block text-sm">
              <span class="text-gray-700 dark:text-gray-400">Password Baru</span>
              <input
                type="password"
                name="password"
                autocomplete="new-password"
                placeholder="Kosongkan jika tidak diubah"
                class="block w-full mt-1 text-sm dark:border-gray-600 dark:bg-gray-700 focus:border-purple-400 focus:outline-none focus:shadow-outline-purple dark:text-gray-300 dark:focus:shadow-outline-gray form-input rounded-md"
              />
            </label>

            <label class="block text-sm">
              <span class="text-gray-700 dark:text-gray-400">Konfirmasi Password Baru</span>
              <input
                type="password"
                name="password_confirmation"
                autocomplete="new-password"
                placeholder="Ulangi password baru"
                class="block w-full mt-1 text-sm dark:border-gray-600 dark:bg-gray-700 focus:border-purple-400 focus:outline-none focus:shadow-outline-purple dark:text-gray-300 dark:focus:shadow-outline-gray form-input rounded-md"
              />
            </label>
          </div>
        </div>

        <div class="flex justify-end space-x-3 pt-2">
          <a
            href="{{ route('admin.dashboard') }}"
            class="px-4 py-2 text-sm font-medium leading-5 text-gray-700 transition-colors duration-150 bg-white border border-gray-300 rounded-lg dark:bg-gray-800 dark:text-gray-300 dark:border-gray-600 hover:bg-gray-100 focus:outline-none focus:shadow-outline-purple"
          >
            Kembali
          </a>
          <button
            type="submit"
            class="px-4 py-2 text-sm font-medium leading-5 text-white transition-colors duration-150 bg-purple-600 border border-transparent rounded-lg active:bg-purple-600 hover:bg-purple-700 focus:outline-none focus:shadow-outline-purple"
          >
            Simpan Profil
          </button>
        </div>
      </form>
    </div>
  </div>
@endsection
