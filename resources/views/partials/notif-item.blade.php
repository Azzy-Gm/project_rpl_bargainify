@php
    $isModel = is_object($item);
    $notifId = $isModel ? $item->ntf_id : $item['id'];
    $title = $isModel ? $item->judul : $item['name'];
    $message = $isModel ? $item->pesan : $item['text'];
    $time = $isModel ? (optional($item->created_at)->diffForHumans() ?? '-') : ($item['time'] ?? '-');
    $isRead = $isModel ? (bool) $item->is_read : (bool) ($item['read'] ?? false);
@endphp
<form method="POST" action="{{ route('notifications.read', $notifId) }}" class="notif-item">
    @csrf
    <button class="notif-click" type="submit">
        <span class="avatar">{{ strtoupper(mb_substr($title, 0, 1)) }}</span>
        <span class="notif-copy"><b>{{ $title }}</b> {{ $message }}<small>{{ $time }}</small></span>
        @unless($isRead)<i class="unread-dot"></i>@endunless
    </button>
</form>
