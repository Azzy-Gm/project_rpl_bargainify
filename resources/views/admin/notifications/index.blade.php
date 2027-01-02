@extends('admin.layouts.app')

@section('title', 'Notifikasi Admin - Bargainify')

@section('content')
  <div class="container px-6 mx-auto grid pb-16">
    <div class="flex flex-wrap items-center justify-between gap-4 my-6">
      <h2 class="text-2xl font-semibold text-gray-700 dark:text-gray-200">
        Notifikasi
      </h2>
      @if ($unreadCount > 0)
        <form method="POST" action="{{ route('admin.notifications.read-all') }}">
          @csrf
          @method('PATCH')
          <button
            type="submit"
            class="px-4 py-2 text-sm font-medium leading-5 text-white transition-colors duration-150 bg-purple-600 border border-transparent rounded-lg active:bg-purple-600 hover:bg-purple-700 focus:outline-none focus:shadow-outline-purple"
          >
            Tandai semua sudah dibaca
          </button>
        </form>
      @endif
    </div>

    @if (session('success'))
      <div
        class="px-4 py-3 mb-6 text-sm font-medium text-green-700 bg-green-100 rounded-lg dark:bg-green-700 dark:text-green-100"
      >
        {{ session('success') }}
      </div>
    @endif

    <div class="w-full overflow-hidden rounded-lg shadow-xs bg-white dark:bg-gray-800 divide-y dark:divide-gray-700">
      @forelse ($notifications as $notification)
        <div
          class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 px-5 py-4 {{ $notification->is_read ? '' : 'bg-purple-50 dark:bg-gray-700' }}"
        >
          <div class="min-w-0 flex-1">
            <div class="flex items-center gap-2 mb-1">
              <span
                class="px-2 py-0.5 text-xs font-semibold uppercase rounded-full bg-purple-100 text-purple-700 dark:bg-purple-700 dark:text-purple-100"
              >
                {{ $notification->tipe_ntf }}
              </span>
              @unless ($notification->is_read)
                <span
                  class="px-2 py-0.5 text-xs font-semibold rounded-full bg-red-100 text-red-700 dark:bg-red-600 dark:text-red-100"
                >
                  Belum dibaca
                </span>
              @endunless
              <span class="text-xs text-gray-500 dark:text-gray-400">
                {{ optional($notification->created_at)->diffForHumans() ?? '-' }}
              </span>
            </div>
            <p class="text-sm font-semibold text-gray-800 dark:text-gray-100">
              {{ $notification->judul }}
            </p>
            <p class="text-sm text-gray-600 dark:text-gray-300 mt-0.5">
              {{ $notification->pesan }}
            </p>
          </div>
          <div class="flex items-center gap-2 flex-shrink-0">
            <form method="POST" action="{{ route('admin.notifications.read', $notification->ntf_id) }}">
              @csrf
              @method('PATCH')
              <button
                type="submit"
                class="px-3 py-1.5 text-xs font-medium text-purple-700 bg-purple-100 rounded-md hover:bg-purple-200 dark:bg-purple-700 dark:text-purple-100 dark:hover:bg-purple-600 focus:outline-none focus:shadow-outline-purple"
              >
                {{ $notification->trans_id ? 'Lihat Transaksi' : ($notification->is_read ? 'Sudah dibaca' : 'Tandai dibaca') }}
              </button>
            </form>
          </div>
        </div>
      @empty
        <div class="px-6 py-10 text-sm text-center text-gray-500 dark:text-gray-400">
          Belum ada notifikasi.
        </div>
      @endforelse
    </div>

    @if ($notifications->hasPages())
      <div class="mt-4">
        {{ $notifications->links() }}
      </div>
    @endif
  </div>
@endsection
