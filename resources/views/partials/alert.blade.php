@if (session('status'))
    <div class="alert" id="alert-status" role="status">{{ session('status') }}</div>
    <script>
        setTimeout(() => {
            const el = document.getElementById('alert-status');
            el.classList.add('hilang')
            setTimeout(() => el.remove(), 400);
        }, 3000);
    </script>
@endif
