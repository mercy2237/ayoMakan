@props(['url', 'label' => 'View more'])

<div class="mt-8 text-center">
    <a id="view-more" href="{{ $url }}"
       class="inline-block rounded-lg border border-green-900 px-6 py-2 text-sm font-medium text-green-900 transition hover:bg-green-900 hover:text-white">
        {{ $label }}
    </a>
</div>

@once
<script>
    (function () {
        var moreBtn = document.getElementById('view-more');
        if (moreBtn) {
            moreBtn.addEventListener('click', function () {
                try { sessionStorage.setItem('keepScroll', String(window.scrollY)); } catch (e) {}
            });
        }
        try {
            var savedY = sessionStorage.getItem('keepScroll');
            if (savedY !== null) {
                sessionStorage.removeItem('keepScroll');
                window.scrollTo(0, parseInt(savedY, 10));
            }
        } catch (e) {}
    })();
</script>
@endonce