@extends('admin.layouts.app')

@section('title', 'Detail Pengguna - Bargainify')

@section('content')
  <div class="container px-6 mx-auto grid pb-16">
    <h2 class="my-6 text-2xl font-semibold text-gray-700 dark:text-gray-200">
      Detail Pengguna
    </h2>

    @if (session('success'))
      <div
        class="px-4 py-3 mb-6 text-sm font-medium text-green-700 bg-green-100 rounded-lg dark:bg-green-700 dark:text-green-100"
      >
        {{ session('success') }}
      </div>
    @endif

    @if (session('error'))
      <div
        class="px-4 py-3 mb-6 text-sm font-medium text-red-700 bg-red-100 rounded-lg dark:bg-red-700 dark:text-red-100"
      >
        {{ session('error') }}
      </div>
    @endif

    <!-- Judul -->
    <div class="px-4 py-3 mb-8 bg-white rounded-lg shadow-md dark:bg-gray-800">
      <h4 class="text-lg font-semibold text-gray-600 dark:text-gray-300">
        {{ $user->nama }} ({{ $user->email }})
      </h4>
    </div>

    <!-- Information cards -->
    <h4 class="mb-4 text-lg font-semibold text-gray-600 dark:text-gray-300">
      Informasi
    </h4>
    <div class="grid gap-6 mb-8 md:grid-cols-2 xl:grid-cols-4">
      <div class="flex items-center p-4 bg-white rounded-lg shadow-xs dark:bg-gray-800">
        <div
          class="p-3 mr-4 text-orange-500 bg-orange-100 rounded-full dark:text-orange-100 dark:bg-orange-500"
        >
          <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
            <path d="M10 9a3 3 0 100-6 3 3 0 000 6z"></path>
          </svg>
        </div>
        <div>
          <p class="mb-2 text-sm font-medium text-gray-600 dark:text-gray-400">
            ID User (user_id)
          </p>
          <p class="text-lg font-semibold text-gray-700 dark:text-gray-200">
            {{ $user->user_id }}
          </p>
        </div>
      </div>

      <div class="flex items-center p-4 bg-white rounded-lg shadow-xs dark:bg-gray-800">
        <div
          class="p-3 mr-4 text-green-500 bg-green-100 rounded-full dark:text-green-100 dark:bg-green-500"
        >
          <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
            <path d="M10 18a8 8 0 100-16 8 8 0 000 16z"></path>
          </svg>
        </div>
        <div>
          <p class="mb-2 text-sm font-medium text-gray-600 dark:text-gray-400">
            Role
          </p>
          <p class="text-lg font-semibold text-gray-700 dark:text-gray-200">
            {{ $user->role }}
          </p>
        </div>
      </div>

      <div class="flex items-center p-4 bg-white rounded-lg shadow-xs dark:bg-gray-800">
        <div
          class="p-3 mr-4 text-blue-500 bg-blue-100 rounded-full dark:text-blue-100 dark:bg-blue-500"
        >
          <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
            <path d="M4 4h12v12H4z"></path>
          </svg>
        </div>
        <div>
          <p class="mb-2 text-sm font-medium text-gray-600 dark:text-gray-400">
            Telepon (telp)
          </p>
          <p class="text-lg font-semibold text-gray-700 dark:text-gray-200">
            {{ $user->telp }}
          </p>
        </div>
      </div>

      <div class="flex items-center p-4 bg-white rounded-lg shadow-xs dark:bg-gray-800">
        <div
          class="p-3 mr-4 text-teal-500 bg-teal-100 rounded-full dark:text-teal-100 dark:bg-teal-500"
        >
          <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
            <path d="M2 6a2 2 0 012-2h12a2 2 0 012 2v8a2 2 0 01-2 2H4a2 2 0 01-2-2V6z"></path>
          </svg>
        </div>
        <div>
          <p class="mb-2 text-sm font-medium text-gray-600 dark:text-gray-400">
            Terdaftar
          </p>
          <p class="text-lg font-semibold text-gray-700 dark:text-gray-200">
            {{ optional($user->created_at)->format('Y-m-d') ?? '-' }}
          </p>
        </div>
      </div>
    </div>

    <!-- Biodata Card -->
    <h4 class="mb-4 text-lg font-semibold text-gray-600 dark:text-gray-300">
      Biodata
    </h4>
    <div class="grid gap-6 mb-8 md:grid-cols-1">
      <div class="min-w-0 p-4 bg-white rounded-lg shadow-xs dark:bg-gray-800">
        <div class="flex items-center mb-4">
          <div class="relative w-12 h-12 mr-4 rounded-full">
            <img
              class="object-cover w-full h-full rounded-full"
              src="{{ $user->fto_profile ? asset($user->fto_profile) : 'https://ui-avatars.com/api/?name=' . urlencode($user->nama) . '&background=7e3af2&color=fff' }}"
              alt="Foto profil {{ $user->nama }}"
              loading="lazy"
            />
            <div class="absolute inset-0 rounded-full shadow-inner" aria-hidden="true"></div>
          </div>
          <div>
            <p class="font-semibold text-gray-700 dark:text-gray-200">
              {{ $user->nama }}
            </p>
            <p class="text-sm text-gray-600 dark:text-gray-400">
              {{ $user->email }}
            </p>
          </div>
        </div>
        <div class="grid gap-4 text-sm text-gray-600 dark:text-gray-400 md:grid-cols-2">
          <div>
            <p class="font-semibold text-gray-700 dark:text-gray-300">No. Telepon</p>
            <p>{{ $user->telp }}</p>
          </div>
          <div>
            <p class="font-semibold text-gray-700 dark:text-gray-300">Role</p>
            <p>{{ $user->role }}</p>
          </div>
          <div class="md:col-span-2">
            <p class="font-semibold text-gray-700 dark:text-gray-300">Alamat</p>
            <p>{{ $user->alamat }}</p>
          </div>
          <div>
            <p class="font-semibold text-gray-700 dark:text-gray-300">Dibuat Pada</p>
            <p>{{ optional($user->created_at)->format('Y-m-d') ?? '-' }}</p>
          </div>
        </div>
      </div>
    </div>

    <div class="flex justify-end mb-8">
      <form
        method="POST"
        action="{{ route('admin.users.destroy', $user->user_id) }}"
        onsubmit="return confirm('Yakin ingin menghapus akun pengguna ini?');"
      >
        @csrf
        @method('DELETE')
        <button
          type="submit"
          class="px-4 py-2 text-sm font-medium leading-5 text-white transition-colors duration-150 bg-purple-600 border border-transparent rounded-lg active:bg-purple-600 hover:bg-purple-700 focus:outline-none focus:shadow-outline-purple"
        >
          Hapus User
        </button>
      </form>
    </div>

    <!-- Daftar Produk Table -->
    <div class="mb-8">
      <h4 class="mb-4 text-lg font-semibold text-gray-600 dark:text-gray-300">
        Daftar Produk
      </h4>
      <div class="w-full overflow-hidden rounded-lg shadow-xs">
        <div class="w-full overflow-x-auto">
          <table class="w-full whitespace-no-wrap">
            <thead>
              <tr
                class="text-xs font-semibold tracking-wide text-left text-gray-500 uppercase border-b dark:border-gray-700 bg-gray-50 dark:text-gray-400 dark:bg-gray-800"
              >
                <th class="px-4 py-3">ID Produk</th>
                <th class="px-4 py-3">Nama Produk</th>
                <th class="px-4 py-3">Harga</th>
                <th class="px-4 py-3">Kondisi</th>
                <th class="px-4 py-3">Opsi Nego</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3 text-right">Detail</th>
              </tr>
            </thead>
            <tbody class="bg-white divide-y dark:divide-gray-700 dark:bg-gray-800">
              @forelse ($products as $product)
                <tr class="text-gray-700 dark:text-gray-400">
                  <td class="px-4 py-3 text-sm font-semibold">#{{ $product->prod_id }}</td>
                  <td class="px-4 py-3 text-sm">{{ $product->nama }}</td>
                  <td class="px-4 py-3 text-sm">
                    Rp {{ number_format((float) $product->harga, 0, ',', '.') }}
                  </td>
                  <td class="px-4 py-3 text-sm">{{ $product->kondisi }}</td>
                  <td class="px-4 py-3 text-sm">{{ $product->opsi_nego ? 'Ya' : 'Tidak' }}</td>
                  <td class="px-4 py-3 text-xs">
                    <span
                      class="px-2 py-1 font-semibold leading-tight text-green-700 bg-green-100 rounded-full dark:bg-green-700 dark:text-green-100"
                    >
                      {{ $product->sts_prod }}
                    </span>
                  </td>
                  <td class="px-4 py-3 text-sm text-right">
                    <a
                      href="{{ route('admin.products.show', $product->prod_id) }}"
                      class="inline-flex items-center justify-center p-2 text-purple-600 rounded-md hover:bg-gray-100 dark:text-purple-300 dark:hover:bg-gray-700 focus:outline-none focus:shadow-outline-purple"
                      aria-label="Lihat detail produk"
                      title="Lihat detail"
                    >
                      <svg class="w-4 h-4 fill-current" aria-hidden="true" viewBox="0 0 20 20">
                        <path
                          d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z"
                          clip-rule="evenodd"
                          fill-rule="evenodd"
                        ></path>
                      </svg>
                    </a>
                  </td>
                </tr>
              @empty
                <tr class="text-gray-700 dark:text-gray-400">
                  <td colspan="7" class="px-4 py-6 text-sm text-center text-gray-500 dark:text-gray-400">
                    Pengguna belum memiliki produk.
                  </td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Riwayat Transaksi Table -->
    <div class="mb-8">
      <h4 class="mb-4 text-lg font-semibold text-gray-600 dark:text-gray-300">
        Riwayat Transaksi
      </h4>
      <div class="w-full overflow-hidden rounded-lg shadow-xs">
        <div class="w-full overflow-x-auto">
          <table class="w-full whitespace-no-wrap">
            <thead>
              <tr
                class="text-xs font-semibold tracking-wide text-left text-gray-500 uppercase border-b dark:border-gray-700 bg-gray-50 dark:text-gray-400 dark:bg-gray-800"
              >
                <th class="px-4 py-3">ID Transaksi</th>
                <th class="px-4 py-3">No. VA</th>
                <th class="px-4 py-3">Total Bayar</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3">Batas Bayar</th>
                <th class="px-4 py-3 text-right">Detail</th>
              </tr>
            </thead>
            <tbody class="bg-white divide-y dark:divide-gray-700 dark:bg-gray-800">
              @forelse ($transactions as $transaction)
                <tr class="text-gray-700 dark:text-gray-400">
                  <td class="px-4 py-3 text-sm font-semibold">#{{ $transaction->trans_id }}</td>
                  <td class="px-4 py-3 text-sm">{{ $transaction->no_va ?? '-' }}</td>
                  <td class="px-4 py-3 text-sm">
                    Rp {{ number_format((float) $transaction->total_byr, 0, ',', '.') }}
                  </td>
                  <td class="px-4 py-3 text-xs">
                    <span
                      class="px-2 py-1 font-semibold leading-tight text-green-700 bg-green-100 rounded-full dark:bg-green-700 dark:text-green-100"
                    >
                      {{ $transaction->sts_trans }}
                    </span>
                  </td>
                  <td class="px-4 py-3 text-sm">
                    {{ optional($transaction->batas_byr)->format('Y-m-d H:i') ?? '-' }}
                  </td>
                  <td class="px-4 py-3 text-sm text-right">
                    <a
                      href="{{ route('admin.transactions.show', $transaction->trans_id) }}"
                      class="inline-flex items-center justify-center p-2 text-purple-600 rounded-md hover:bg-gray-100 dark:text-purple-300 dark:hover:bg-gray-700 focus:outline-none focus:shadow-outline-purple"
                      aria-label="Lihat detail transaksi"
                      title="Lihat detail"
                    >
                      <svg class="w-4 h-4 fill-current" aria-hidden="true" viewBox="0 0 20 20">
                        <path
                          d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z"
                          clip-rule="evenodd"
                          fill-rule="evenodd"
                        ></path>
                      </svg>
                    </a>
                  </td>
                </tr>
              @empty
                <tr class="text-gray-700 dark:text-gray-400">
                  <td colspan="6" class="px-4 py-6 text-sm text-center text-gray-500 dark:text-gray-400">
                    Pengguna belum memiliki riwayat transaksi.
                  </td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
@endsection
