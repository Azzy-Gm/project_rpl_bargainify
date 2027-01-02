@extends('admin.layouts.app')

@section('title', 'Detail Laporan - Bargainify')

@section('content')
  @php
    $tx = $report->transaction;
    $isBuyerReporter = $tx && (int) $report->pel_id === (int) $tx->buyer_id;
    $reportedParty = $tx ? ($isBuyerReporter ? $tx->seller : $tx->buyer) : null;
  @endphp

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

    @if ($errors->any())
      <div
        class="px-4 py-3 mb-6 text-sm font-medium text-red-700 bg-red-100 rounded-lg dark:bg-red-700 dark:text-red-100"
      >
        @foreach ($errors->all() as $error)
          <div>{{ $error }}</div>
        @endforeach
      </div>
    @endif

    <div class="px-4 py-3 mb-8 bg-white rounded-lg shadow-md dark:bg-gray-800">
      <h4 class="text-lg font-semibold text-gray-600 dark:text-gray-300">
        Laporan Sengketa #{{ $report->rep_id }} - {{ $report->kategori }}
      </h4>
      @if ($tx?->bid?->product)
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
          Produk: {{ $tx->bid->product->nama }}
        </p>
      @endif
    </div>

    <h4 class="mb-4 text-lg font-semibold text-gray-600 dark:text-gray-300">
      Informasi
    </h4>
    <div class="grid gap-6 mb-8 md:grid-cols-2 xl:grid-cols-4">
      <div class="flex items-center p-4 bg-white rounded-lg shadow-xs dark:bg-gray-800">
        <div class="p-3 mr-4 text-orange-500 bg-orange-100 rounded-full dark:text-orange-100 dark:bg-orange-500">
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
        <div class="p-3 mr-4 text-green-500 bg-green-100 rounded-full dark:text-green-100 dark:bg-green-500">
          <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
            <path d="M10 18a8 8 0 100-16 8 8 0 000 16z"></path>
          </svg>
        </div>
        <div>
          <p class="mb-2 text-sm font-medium text-gray-600 dark:text-gray-400">
            Status Laporan
          </p>
          <p class="text-lg font-semibold text-gray-700 dark:text-gray-200 uppercase">
            {{ $report->sts_laporan }}
          </p>
        </div>
      </div>

      <div class="flex items-center p-4 bg-white rounded-lg shadow-xs dark:bg-gray-800">
        <div class="p-3 mr-4 text-blue-500 bg-blue-100 rounded-full dark:text-blue-100 dark:bg-blue-500">
          <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
            <path d="M4 4h12v12H4z"></path>
          </svg>
        </div>
        <div>
          <p class="mb-2 text-sm font-medium text-gray-600 dark:text-gray-400">
            Transaksi & Status
          </p>
          <p class="text-lg font-semibold text-gray-700 dark:text-gray-200">
            <a
              href="{{ route('admin.transactions.show', $report->trans_id) }}"
              class="text-purple-600 hover:underline dark:text-purple-300"
            >
              #{{ $report->trans_id }}
            </a>
            @if ($tx)
              <span class="text-xs font-medium text-gray-500 dark:text-gray-400">({{ strtoupper($tx->sts_trans) }})</span>
            @endif
          </p>
        </div>
      </div>

      <div class="flex items-center p-4 bg-white rounded-lg shadow-xs dark:bg-gray-800">
        <div class="p-3 mr-4 text-teal-500 bg-teal-100 rounded-full dark:text-teal-100 dark:bg-teal-500">
          <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
            <path d="M10 9a3 3 0 100-6 3 3 0 000 6z"></path>
          </svg>
        </div>
        <div>
          <p class="mb-2 text-sm font-medium text-gray-600 dark:text-gray-400">
            Nominal Transaksi
          </p>
          <p class="text-lg font-semibold text-gray-700 dark:text-gray-200">
            Rp {{ number_format((float) ($tx?->total_byr ?? 0), 0, ',', '.') }}
          </p>
        </div>
      </div>
    </div>

    <div class="grid gap-6 mb-8 md:grid-cols-2">
      <div class="min-w-0 p-4 bg-white rounded-lg shadow-xs dark:bg-gray-800">
        <p class="text-sm font-medium text-gray-500 dark:text-gray-400 mb-1">Pelapor ({{ $isBuyerReporter ? 'Buyer' : 'Seller' }})</p>
        <p class="text-base font-semibold text-gray-700 dark:text-gray-200">
          <a href="{{ route('admin.users.show', $report->pel_id) }}" class="text-purple-600 hover:underline dark:text-purple-300">
            {{ $report->pelapor?->nama ?? ('User #'.$report->pel_id) }}
          </a>
        </p>
        <p class="text-xs text-gray-500 dark:text-gray-400">{{ $report->pelapor?->email ?? '-' }}</p>
      </div>

      <div class="min-w-0 p-4 bg-white rounded-lg shadow-xs dark:bg-gray-800">
        <p class="text-sm font-medium text-gray-500 dark:text-gray-400 mb-1">Pihak Terlapor ({{ $isBuyerReporter ? 'Seller' : 'Buyer' }})</p>
        <p class="text-base font-semibold text-gray-700 dark:text-gray-200">
          @if ($reportedParty)
            <a href="{{ route('admin.users.show', $reportedParty->user_id) }}" class="text-purple-600 hover:underline dark:text-purple-300">
              {{ $reportedParty->nama }}
            </a>
          @else
            -
          @endif
        </p>
        <p class="text-xs text-gray-500 dark:text-gray-400">{{ $reportedParty?->email ?? '-' }}</p>
      </div>
    </div>

    <h4 class="mb-4 text-lg font-semibold text-gray-600 dark:text-gray-300">
      Deskripsi
    </h4>
    <div class="grid gap-6 mb-6 md:grid-cols-1">
      <div class="min-w-0 p-4 bg-white rounded-lg shadow-xs dark:bg-gray-800">
        <h4 class="mb-2 font-semibold text-gray-600 dark:text-gray-300">
          Kronologi ({{ $report->kategori }})
        </h4>
        <p class="text-gray-600 dark:text-gray-400 whitespace-pre-line">
          {{ $report->kronologi }}
        </p>

        @php
          $evidenceUrls = $report->evidence_urls;
        @endphp
        @if (count($evidenceUrls) > 0)
          <div class="mt-4">
            <p class="mb-2 text-sm font-semibold text-gray-600 dark:text-gray-300">
              Bukti Foto Laporan ({{ count($evidenceUrls) }})
            </p>
            <div class="grid gap-4 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-5">
              @foreach ($evidenceUrls as $idx => $evidenceUrl)
                <a
                  href="{{ $evidenceUrl }}"
                  target="_blank"
                  rel="noopener noreferrer"
                  class="block overflow-hidden rounded-lg border border-gray-200 dark:border-gray-700 hover:border-purple-500 transition-colors"
                  title="Klik untuk membuka ukuran penuh"
                >
                  <img
                    src="{{ $evidenceUrl }}"
                    alt="Bukti foto laporan #{{ $report->rep_id }} ({{ $idx + 1 }})"
                    class="w-full h-36 object-cover"
                  />
                </a>
              @endforeach
            </div>
            <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">
              Klik gambar untuk membuka ukuran penuh di tab baru.
            </p>
          </div>
        @endif

        @if ($report->kep_admin)
          <div class="mt-4 pt-4 border-t dark:border-gray-700">
            <p class="mb-1 text-sm font-semibold text-gray-600 dark:text-gray-300">
              Keputusan Admin (kep_admin)
            </p>
            <p class="text-sm text-gray-600 dark:text-gray-400 whitespace-pre-line">
              {{ $report->kep_admin }}
            </p>
            @if ($report->admin)
              <p class="text-xs text-gray-500 dark:text-gray-400 mt-2">
                Ditangani oleh: {{ $report->admin->nama }}
              </p>
            @endif
          </div>
        @endif
      </div>
    </div>

    @if ($report->kategori === 'Penjual Tidak Mengonfirmasi Jadwal Pengiriman' && in_array($report->sts_laporan, ['open', 'in_review'], true))
      <div class="px-4 py-3 mb-6 text-sm font-medium text-orange-700 bg-orange-100 rounded-lg dark:bg-orange-700 dark:text-orange-100">
        Laporan ini berkaitan dengan <strong>Penjual Tidak Mengonfirmasi Jadwal Pengiriman</strong>.
        Jika Anda memilih <strong>Selesaikan: Refund &amp; Batalkan Transaksi</strong>, dana escrow akan dikembalikan (<code>refunded</code>),
        jadwal <code>pending_approval</code> diubah menjadi <code>rejected</code>, dan status produk dikembalikan menjadi <code>active</code>.
      </div>
    @endif

    @if (in_array($report->sts_laporan, ['open', 'in_review'], true))
      <form method="POST" action="{{ route('admin.reports.resolve', $report->rep_id) }}" class="mb-8">
        @csrf
        @method('PATCH')
        <div class="p-4 mb-4 bg-white rounded-lg shadow-xs dark:bg-gray-800">
          <label for="kep_admin" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
            Catatan / Alasan Keputusan Admin (kep_admin) <span class="text-red-600">*</span>
          </label>
          <textarea
            id="kep_admin"
            name="kep_admin"
            rows="4"
            required
            class="block w-full text-sm dark:text-gray-300 dark:border-gray-600 dark:bg-gray-700 form-textarea focus:border-purple-400 focus:outline-none focus:shadow-outline-purple rounded-md"
            placeholder="Tuliskan alasan atau keputusan penyelesaian sengketa..."
          >{{ old('kep_admin', $report->kep_admin) }}</textarea>
        </div>

        <div class="flex flex-wrap justify-end gap-3">
          <button
            type="submit"
            name="decision"
            value="rejected"
            onclick="return confirm('Tolak laporan ini? Transaksi akan tetap berjalan normal.')"
            class="px-4 py-2 text-sm font-medium leading-5 text-gray-700 transition-colors duration-150 bg-white border border-gray-300 rounded-lg dark:bg-gray-800 dark:text-gray-300 dark:border-gray-600 hover:bg-gray-100 focus:outline-none focus:shadow-outline-purple"
          >
            Tolak Laporan
          </button>
          <button
            type="submit"
            name="decision"
            value="resolved"
            onclick="return confirm('Selesaikan laporan tanpa refund (tindakan lain / dana tetap diteruskan)?')"
            class="px-4 py-2 text-sm font-medium leading-5 text-white transition-colors duration-150 bg-purple-600 border border-transparent rounded-lg active:bg-purple-600 hover:bg-purple-700 focus:outline-none focus:shadow-outline-purple"
          >
            Selesaikan — Tindakan Lain
          </button>
          <button
            type="submit"
            name="decision"
            value="resolved_refund"
            onclick="return confirm('Selesaikan laporan dengan REFUND & BATALKAN TRANSAKSI? Status transaksi menjadi refunded, jadwal pending_approval menjadi rejected, dan produk kembali active.')"
            class="px-4 py-2 text-sm font-medium leading-5 text-white transition-colors duration-150 bg-red-600 border border-transparent rounded-lg active:bg-red-600 hover:bg-red-700 focus:outline-none focus:shadow-outline-red"
          >
            Selesaikan: Refund &amp; Batalkan Transaksi
          </button>
        </div>
      </form>
    @endif
  </div>
@endsection
