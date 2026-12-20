document.addEventListener('click', async (e) => {
    const btn = e.target.closest('button[data-action]');
    if (!btn || btn.dataset.busy) return;

    const isLike  = btn.dataset.action === 'like';
    const svg     = btn.querySelector('svg');
    const label   = btn.querySelector('.action-label');
    const countEl = btn.querySelector('.like-count');

    const wasActive = svg.classList.contains('fill-current');
    const oldCount  = countEl ? parseInt(countEl.textContent, 10) || 0 : 0;

    function apply(active, count) {
        svg.classList.toggle('fill-current', active);
        svg.classList.toggle('fill-none', !active);
        if (label) label.textContent = active ? label.dataset.on : label.dataset.off;
        if (countEl && count !== null) countEl.textContent = count;
    }

    // change the appearance right away
    apply(!wasActive, isLike ? Math.max(oldCount + (wasActive ? -1 : 1), 0) : null);
    btn.dataset.busy = '1';
    btn.classList.add('opacity-70');

    try {
        const res = await fetch(btn.dataset.url, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Accept': 'application/json',
            },
        });

        if (res.status === 401) {
            window.location = '/login';
            return;
        }
        if (!res.ok) throw new Error('failed');

        const data = await res.json();
        apply(data.active, isLike ? data.like_count : null); // sync w server
    } catch (err) {
        apply(wasActive, isLike ? oldCount : null);          // cancel when failed
        alert('Something went wrong.');
    } finally {
        delete btn.dataset.busy;
        btn.classList.remove('opacity-70');
    }
});