@extends('admin.layouts.app')

@section('title', 'Dashboard Administrasi - Bargainify')

@section('content')
  <div class="container px-6 mx-auto grid">
    <h2 class="my-6 text-2xl font-semibold text-gray-700 dark:text-gray-200">
      Dashboard Administrasi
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

    <!-- Report Table -->
    <div class="min-h-screen" id="rprtList">
      <h3 class="py-4 font-semibold dark:text-gray-200">
        Laporan
      </h3>
      <div class="w-full overflow-hidden rounded-lg shadow-xs">
        <div class="w-full overflow-x-auto">
          <table class="w-full whitespace-no-wrap">
            <thead>
              <tr
                class="text-xs font-semibold tracking-wide text-left text-gray-500 uppercase border-b dark:border-gray-700 bg-gray-50 dark:text-gray-400 dark:bg-gray-800"
              >
                <th class="px-4 py-3">ID Laporan</th>
                <th class="px-4 py-3">ID Transaksi</th>
                <th class="px-4 py-3">Pelapor (pel_id)</th>
                <th class="px-4 py-3">Kategori</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3">Tanggal</th>
                <th class="px-4 py-3 text-right">Detail</th>
              </tr>
            </thead>
            <tbody class="bg-white divide-y dark:divide-gray-700 dark:bg-gray-800">
              @forelse ($reports as $report)
                <tr class="text-gray-700 dark:text-gray-400">
                  <td class="px-4 py-3 text-sm font-semibold">#{{ $report->rep_id }}</td>
                  <td class="px-4 py-3 text-sm">#{{ $report->trans_id }}</td>
                  <td class="px-4 py-3 text-sm">{{ $report->pel_id }}</td>
                  <td class="px-4 py-3 text-sm">{{ $report->kategori }}</td>
                  <td class="px-4 py-3 text-xs">
                    @php
                      $reportBadge = match ($report->sts_laporan) {
                          'resolved' => 'text-green-700 bg-green-100 dark:bg-green-700 dark:text-green-100',
                          'rejected' => 'text-red-700 bg-red-100 dark:bg-red-700 dark:text-red-100',
                          'in_review' => 'text-blue-700 bg-blue-100 dark:bg-blue-700 dark:text-blue-100',
                          default => 'text-orange-700 bg-orange-100 dark:text-white dark:bg-orange-600',
                      };
                    @endphp
                    <span class="px-2 py-1 font-semibold leading-tight rounded-full {{ $reportBadge }}">
                      {{ $report->sts_laporan }}
                    </span>
                  </td>
                  <td class="px-4 py-3 text-sm">
                    {{ optional($report->created_at)->format('Y-m-d') ?? '-' }}
                  </td>
                  <td class="px-4 py-3 text-sm text-right">
                    <a
                      href="{{ route('admin.reports.show', $report->rep_id) }}"
                      class="inline-flex items-center justify-center p-2 text-purple-600 rounded-md hover:bg-gray-100 dark:text-purple-300 dark:hover:bg-gray-700 focus:outline-none focus:shadow-outline-purple"
                      aria-label="Lihat detail laporan"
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
                    Belum ada data laporan.
                  </td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
        @if (method_exists($reports, 'links'))
          <div
            class="grid px-4 py-3 text-xs font-semibold tracking-wide text-gray-500 uppercase border-t dark:border-gray-700 bg-gray-50 sm:grid-cols-9 dark:text-gray-400 dark:bg-gray-800"
          >
            <span class="flex items-center col-span-3">
              Showing {{ $reports->firstItem() ?? 0 }}-{{ $reports->lastItem() ?? 0 }} of {{ $reports->total() }}
            </span>
            <span class="col-span-2"></span>
            <span class="flex col-span-4 mt-2 sm:mt-auto sm:justify-end">
              {{ $reports->fragment('rprtList')->links() }}
            </span>
          </div>
        @endif
      </div>
    </div>

    <!-- Product Table -->
    <div class="min-h-screen" id="prodList">
      <h3 class="py-4 font-semibold dark:text-gray-200">
        Produk
      </h3>
      <div class="w-full overflow-hidden rounded-lg shadow-xs">
        <div class="w-full overflow-x-auto">
          <table class="w-full whitespace-no-wrap">
            <thead>
              <tr
                class="text-xs font-semibold tracking-wide text-left text-gray-500 uppercase border-b dark:border-gray-700 bg-gray-50 dark:text-gray-400 dark:bg-gray-800"
              >
                <th class="px-4 py-3">ID Produk</th>
                <th class="px-4 py-3">Produk &amp; Kategori</th>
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
                  <td class="px-4 py-3">
                    <div>
                      <p class="font-semibold text-sm">{{ $product->nama }}</p>
                      <p class="text-xs text-gray-600 dark:text-gray-400">
                        {{ $product->kategori }}
                      </p>
                    </div>
                  </td>
                  <td class="px-4 py-3 text-sm">
                    Rp {{ number_format((float) $product->harga, 0, ',', '.') }}
                  </td>
                  <td class="px-4 py-3 text-sm">{{ $product->kondisi }}</td>
                  <td class="px-4 py-3 text-sm">{{ $product->opsi_nego ? 'Ya' : 'Tidak' }}</td>
                  <td class="px-4 py-3 text-xs">
                    @php
                      $productBadge = match ($product->sts_prod) {
                          'active', 'sold' => 'text-green-700 bg-green-100 dark:bg-green-700 dark:text-green-100',
                          'rejected' => 'text-red-700 bg-red-100 dark:bg-red-700 dark:text-red-100',
                          default => 'text-orange-700 bg-orange-100 dark:text-white dark:bg-orange-600',
                      };
                    @endphp
                    <span class="px-2 py-1 font-semibold leading-tight rounded-full {{ $productBadge }}">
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
                    Belum ada data produk.
                  </td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
        @if (method_exists($products, 'links'))
          <div
            class="grid px-4 py-3 text-xs font-semibold tracking-wide text-gray-500 uppercase border-t dark:border-gray-700 bg-gray-50 sm:grid-cols-9 dark:text-gray-400 dark:bg-gray-800"
          >
            <span class="flex items-center col-span-3">
              Showing {{ $products->firstItem() ?? 0 }}-{{ $products->lastItem() ?? 0 }} of {{ $products->total() }}
            </span>
            <span class="col-span-2"></span>
            <span class="flex col-span-4 mt-2 sm:mt-auto sm:justify-end">
              {{ $products->fragment('prodList')->links() }}
            </span>
          </div>
        @endif
      </div>
    </div>

    <!-- User Table -->
    <div class="min-h-screen" id="userList">
      <h3 class="py-4 font-semibold dark:text-gray-200">
        Pengguna
      </h3>
      <div class="w-full overflow-hidden rounded-lg shadow-xs">
        <div class="w-full overflow-x-auto">
          <table class="w-full whitespace-no-wrap">
            <thead>
              <tr
                class="text-xs font-semibold tracking-wide text-left text-gray-500 uppercase border-b dark:border-gray-700 bg-gray-50 dark:text-gray-400 dark:bg-gray-800"
              >
                <th class="px-4 py-3">ID User</th>
                <th class="px-4 py-3">Pengguna</th>
                <th class="px-4 py-3">Telepon</th>
                <th class="px-4 py-3">Role</th>
                <th class="px-4 py-3">Dibuat Pada</th>
                <th class="px-4 py-3 text-right">Detail</th>
              </tr>
            </thead>
            <tbody class="bg-white divide-y dark:divide-gray-700 dark:bg-gray-800">
              @forelse ($users as $user)
                <tr class="text-gray-700 dark:text-gray-400">
                  <td class="px-4 py-3 text-sm font-semibold">{{ $user->user_id }}</td>
                  <td class="px-4 py-3">
                    <div class="flex items-center text-sm">
                      <div class="relative hidden w-8 h-8 mr-3 rounded-full md:block">
                        <img
                          class="object-cover w-full h-full rounded-full"
                          src="{{ $user->fto_profile ? asset($user->fto_profile) : 'https://ui-avatars.com/api/?name=' . urlencode($user->nama) . '&background=7e3af2&color=fff' }}"
                          alt="{{ $user->nama }}"
                          loading="lazy"
                        />
                        <div class="absolute inset-0 rounded-full shadow-inner" aria-hidden="true"></div>
                      </div>
                      <div>
                        <p class="font-semibold">{{ $user->nama }}</p>
                        <p class="text-xs text-gray-600 dark:text-gray-400">
                          {{ $user->email }}
                        </p>
                      </div>
                    </div>
                  </td>
                  <td class="px-4 py-3 text-sm">{{ $user->telp }}</td>
                  <td class="px-4 py-3 text-xs">
                    <span
                      class="px-2 py-1 font-semibold leading-tight rounded-full {{ $user->role === 'admin' ? 'text-purple-700 bg-purple-100 dark:bg-purple-700 dark:text-purple-100' : 'text-green-700 bg-green-100 dark:bg-green-700 dark:text-green-100' }}"
                    >
                      {{ $user->role }}
                    </span>
                  </td>
                  <td class="px-4 py-3 text-sm">
                    {{ optional($user->created_at)->format('Y-m-d') ?? '-' }}
                  </td>
                  <td class="px-4 py-3 text-sm text-right">
                    <a
                      href="{{ route('admin.users.show', $user->user_id) }}"
                      class="inline-flex items-center justify-center p-2 text-purple-600 rounded-md hover:bg-gray-100 dark:text-purple-300 dark:hover:bg-gray-700 focus:outline-none focus:shadow-outline-purple"
                      aria-label="Lihat detail pengguna"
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
                    Belum ada data pengguna.
                  </td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
        @if (method_exists($users, 'links'))
          <div
            class="grid px-4 py-3 text-xs font-semibold tracking-wide text-gray-500 uppercase border-t dark:border-gray-700 bg-gray-50 sm:grid-cols-9 dark:text-gray-400 dark:bg-gray-800"
          >
            <span class="flex items-center col-span-3">
              Showing {{ $users->firstItem() ?? 0 }}-{{ $users->lastItem() ?? 0 }} of {{ $users->total() }}
            </span>
            <span class="col-span-2"></span>
            <span class="flex col-span-4 mt-2 sm:mt-auto sm:justify-end">
              {{ $users->fragment('userList')->links() }}
            </span>
          </div>
        @endif
      </div>
    </div>

    <!-- Transaction Table -->
    <div class="min-h-screen" id="tranList">
      <h3 class="py-4 font-semibold dark:text-gray-200">
        Transaksi
      </h3>
      <div class="w-full overflow-hidden rounded-lg shadow-xs">
        <div class="w-full overflow-x-auto">
          <table class="w-full whitespace-no-wrap">
            <thead>
              <tr
                class="text-xs font-semibold tracking-wide text-left text-gray-500 uppercase border-b dark:border-gray-700 bg-gray-50 dark:text-gray-400 dark:bg-gray-800"
              >
                <th class="px-4 py-3">ID Transaksi</th>
                <th class="px-4 py-3">Buyer (buyer_id)</th>
                <th class="px-4 py-3">Seller (seller_id)</th>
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
                  <td class="px-4 py-3 text-sm">{{ $transaction->buyer_id }}</td>
                  <td class="px-4 py-3 text-sm">{{ $transaction->seller_id }}</td>
                  <td class="px-4 py-3 text-sm">{{ $transaction->no_va ?? '-' }}</td>
                  <td class="px-4 py-3 text-sm">
                    Rp {{ number_format((float) $transaction->total_byr, 0, ',', '.') }}
                  </td>
                  <td class="px-4 py-3 text-xs">
                    @php
                      $transBadge = match ($transaction->sts_trans) {
                          'paid', 'completed' => 'text-green-700 bg-green-100 dark:bg-green-700 dark:text-green-100',
                          'cancelled', 'refunded' => 'text-red-700 bg-red-100 dark:bg-red-700 dark:text-red-100',
                          default => 'text-orange-700 bg-orange-100 dark:text-white dark:bg-orange-600',
                      };
                    @endphp
                    <span class="px-2 py-1 font-semibold leading-tight rounded-full {{ $transBadge }}">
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
                  <td colspan="8" class="px-4 py-6 text-sm text-center text-gray-500 dark:text-gray-400">
                    Belum ada data transaksi.
                  </td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
        @if (method_exists($transactions, 'links'))
          <div
            class="grid px-4 py-3 text-xs font-semibold tracking-wide text-gray-500 uppercase border-t dark:border-gray-700 bg-gray-50 sm:grid-cols-9 dark:text-gray-400 dark:bg-gray-800"
          >
            <span class="flex items-center col-span-3">
              Showing {{ $transactions->firstItem() ?? 0 }}-{{ $transactions->lastItem() ?? 0 }} of {{ $transactions->total() }}
            </span>
            <span class="col-span-2"></span>
            <span class="flex col-span-4 mt-2 sm:mt-auto sm:justify-end">
              {{ $transactions->fragment('tranList')->links() }}
            </span>
          </div>
        @endif
      </div>
    </div>
  </div>
@endsection
