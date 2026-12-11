
document.addEventListener('click', async (e) => {
    const btn = e.target.closest('button[data-action]');
    if (!btn) return;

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

    if (!res.ok) {
        alert('Something went wrong.');
        return;
    }

    const data = await res.json();
    const svg = btn.querySelector('svg');

    svg.classList.toggle('fill-current', data.active);
    svg.classList.toggle('fill-none', !data.active);

    if (btn.dataset.action === 'like') {
        btn.querySelector('.like_count').textContent = data.like_count;
    }
});
