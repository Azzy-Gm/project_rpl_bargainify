<form method="POST" action="{{ route('order.cancel', $id) }}" onsubmit="return confirm('Batalkan pesanan ini?')">
    @csrf
    <button class="danger-btn block-btn" type="submit">Batalkan Pesanan</button>
</form>
