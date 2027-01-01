@extends('admin.layouts.app')

@section('title', 'Detail Laporan - Bargainify')

@section('content')
  <div class="container px-6 mx-auto grid pb-16">
    <h2 class="my-6 text-2xl font-semibold text-gray-700 dark:text-gray-200">
      Detail Laporan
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

    <div class="px-4 py-3 mb-8 bg-white rounded-lg shadow-md dark:bg-gray-800">
      <h4 class="text-lg font-semibold text-gray-600 dark:text-gray-300">
        Laporan Sengketa #{{ $report->rep_id }} - {{ $report->kategori }}
      </h4>
    </div>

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
            ID Laporan (rep_id)
          </p>
          <p class="text-lg font-semibold text-gray-700 dark:text-gray-200">
            #{{ $report->rep_id }}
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
            Status (sts_laporan)
          </p>
          <p class="text-lg font-semibold text-gray-700 dark:text-gray-200">
            {{ $report->sts_laporan }}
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
            ID Transaksi (trans_id)
          </p>
          <p class="text-lg font-semibold text-gray-700 dark:text-gray-200">
            <a
              href="{{ route('admin.transactions.show', $report->trans_id) }}"
              class="text-purple-600 hover:underline dark:text-purple-300"
            >
              #{{ $report->trans_id }}
            </a>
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
            Pelapor (pel_id)
          </p>
          <p class="text-lg font-semibold text-gray-700 dark:text-gray-200">
            <a
              href="{{ route('admin.users.show', $report->pel_id) }}"
              class="text-purple-600 hover:underline dark:text-purple-300"
            >
              {{ $report->pel_id }}
            </a>
          </p>
        </div>
      </div>
    </div>

    <h4 class="mb-4 text-lg font-semibold text-gray-600 dark:text-gray-300">
      Deskripsi
    </h4>
    <div class="grid gap-6 mb-6 md:grid-cols-1">
      <div class="min-w-0 p-4 bg-white rounded-lg shadow-xs dark:bg-gray-800">
        <h4 class="mb-4 font-semibold text-gray-600 dark:text-gray-300">
          Kronologi
        </h4>
        <p class="text-gray-600 dark:text-gray-400">
          {{ $report->kronologi }}
        </p>

        @if ($report->bfoto_laporan)
          <div class="mt-4">
            <p class="mb-2 text-sm font-semibold text-gray-600 dark:text-gray-300">
              Bukti Foto Laporan
            </p>
            <img
              src="{{ asset($report->bfoto_laporan) }}"
              alt="Bukti foto laporan #{{ $report->rep_id }}"
              class="max-w-md rounded-lg border border-gray-200 dark:border-gray-700"
            />
          </div>
        @endif

        @if ($report->kep_admin)
          <div class="mt-4 pt-4 border-t dark:border-gray-700">
            <p class="mb-1 text-sm font-semibold text-gray-600 dark:text-gray-300">
              Keputusan Admin (kep_admin)
            </p>
            <p class="text-sm text-gray-600 dark:text-gray-400">
              {{ $report->kep_admin }}
            </p>
          </div>
        @endif
      </div>
    </div>

    @if (in_array($report->sts_laporan, ['open', 'in_review'], true))
      <form method="POST" action="{{ route('admin.reports.resolve', $report->rep_id) }}" class="mb-8">
        @csrf
        @method('PATCH')
        <div class="p-4 mb-4 bg-white rounded-lg shadow-xs dark:bg-gray-800">
          <label for="kep_admin" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
            Catatan / Keputusan Admin (kep_admin)
          </label>
          <textarea
            id="kep_admin"
            name="kep_admin"
            rows="3"
            class="block w-full text-sm dark:text-gray-300 dark:border-gray-600 dark:bg-gray-700 form-textarea focus:border-purple-400 focus:outline-none focus:shadow-outline-purple rounded-md"
            placeholder="Tuliskan keputusan penyelesaian sengketa..."
          >{{ old('kep_admin', $report->kep_admin) }}</textarea>
        </div>

        <div class="flex justify-end space-x-3">
          <button
            type="submit"
            name="sts_laporan"
            value="rejected"
            class="px-4 py-2 text-sm font-medium leading-5 text-gray-700 transition-colors duration-150 bg-white border border-gray-300 rounded-lg dark:bg-gray-800 dark:text-gray-300 dark:border-gray-600 hover:bg-gray-100 focus:outline-none focus:shadow-outline-purple"
          >
            Tolak Laporan
          </button>
          <button
            type="submit"
            name="sts_laporan"
            value="resolved"
            class="px-4 py-2 text-sm font-medium leading-5 text-white transition-colors duration-150 bg-purple-600 border border-transparent rounded-lg active:bg-purple-600 hover:bg-purple-700 focus:outline-none focus:shadow-outline-purple"
          >
            Laporan Diselesaikan
          </button>
        </div>
      </form>
    @endif
  </div>
@endsection
