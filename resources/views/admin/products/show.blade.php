@extends('admin.layouts.app')

@section('title', 'Detail Produk - Bargainify')

@section('content')
  <div class="container px-6 mx-auto grid pb-16">
    <h2 class="my-6 text-2xl font-semibold text-gray-700 dark:text-gray-200">
      Detail Produk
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
        {{ $product->nama }} - {{ $product->kategori }}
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
            <path d="M9 2a1 1 0 000 2h2a1 1 0 100-2H9z"></path>
          </svg>
        </div>
        <div>
          <p class="mb-2 text-sm font-medium text-gray-600 dark:text-gray-400">
            ID Produk (prod_id)
          </p>
          <p class="text-lg font-semibold text-gray-700 dark:text-gray-200">
            #{{ $product->prod_id }}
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
            Status (sts_prod)
          </p>
          <p class="text-lg font-semibold text-gray-700 dark:text-gray-200">
            {{ $product->sts_prod }}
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
            Harga (harga)
          </p>
          <p class="text-lg font-semibold text-gray-700 dark:text-gray-200">
            Rp {{ number_format((float) $product->harga, 0, ',', '.') }}
          </p>
        </div>
      </div>

      <div class="flex items-center p-4 bg-white rounded-lg shadow-xs dark:bg-gray-800">
        <div
          class="p-3 mr-4 text-teal-500 bg-teal-100 rounded-full dark:text-teal-100 dark:bg-teal-500"
        >
          <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
            <path d="M10 9a3 3 0 100-6 3 3 0 000 6z"></path>
          </svg>
        </div>
        <div>
          <p class="mb-2 text-sm font-medium text-gray-600 dark:text-gray-400">
            Seller (seller_id)
          </p>
          <p class="text-lg font-semibold text-gray-700 dark:text-gray-200">
            {{ $product->seller_id }}
            @if ($product->relationLoaded('seller') && $product->seller)
              <span class="text-sm font-normal text-gray-500 dark:text-gray-400">
                ({{ $product->seller->nama }})
              </span>
            @endif
          </p>
        </div>
      </div>
    </div>

    <!-- Description Card -->
    <h4 class="mb-4 text-lg font-semibold text-gray-600 dark:text-gray-300">
      Deskripsi
    </h4>
    <div class="grid gap-6 mb-4 md:grid-cols-1">
      <div class="min-w-0 p-4 bg-white rounded-lg shadow-xs dark:bg-gray-800">
        <h4 class="mb-4 font-semibold text-gray-600 dark:text-gray-300">
          Spesifikasi &amp; Kondisi ({{ $product->kondisi }} &middot; Nego: {{ $product->opsi_nego ? 'Ya' : 'Tidak' }})
        </h4>
        <p class="text-gray-600 dark:text-gray-400">
          {{ $product->deskripsi }}
        </p>
      </div>
    </div>

    @if ($product->sts_prod === 'draft')
      <div class="flex items-center justify-end space-x-3 mb-8">
        <form method="POST" action="{{ route('admin.products.reject', $product->prod_id) }}">
          @csrf
          @method('PATCH')
          <button
            type="submit"
            class="px-4 py-2 text-sm font-medium leading-5 text-gray-700 transition-colors duration-150 bg-white border border-gray-300 rounded-lg dark:bg-gray-800 dark:text-gray-300 dark:border-gray-600 hover:bg-gray-100 focus:outline-none focus:shadow-outline-purple"
          >
            Decline Product
          </button>
        </form>

        <form method="POST" action="{{ route('admin.products.approve', $product->prod_id) }}">
          @csrf
          @method('PATCH')
          <button
            type="submit"
            class="px-4 py-2 text-sm font-medium leading-5 text-white transition-colors duration-150 bg-purple-600 border border-transparent rounded-lg active:bg-purple-600 hover:bg-purple-700 focus:outline-none focus:shadow-outline-purple"
          >
            Accept Product
          </button>
        </form>
      </div>
    @endif
  </div>
@endsection
