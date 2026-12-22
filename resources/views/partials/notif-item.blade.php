<form method="POST" action="{{ route('notifications.read', $item['id']) }}" class="notif-item">
    @csrf
    <button class="notif-click" type="submit">
        <span class="avatar">{{ strtoupper(mb_substr($item['name'], 0, 1)) }}</span>
        <span class="notif-copy"><b>{{ $item['name'] }}</b> {{ $item['text'] }}<small>{{ $item['time'] }}</small></span>
        <span class="notif-thumb">Foto<br>Dummy</span>
        @unless($item['read'])<i class="unread-dot"></i>@endunless
    </button>
</form>
