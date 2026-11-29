{{-- Buka dan tutup dialog --}}
<script>
    document.addEventListener('click', (e) => {
        const buka = e.target.closest('[data-buka]');
        if (buka) document.getElementById(buka.dataset.buka)?.showModal();

        e.target.closest('[data-tutup]')?.closest('dialog').close();

        // Klik latar gelap ikut menutup
        if (e.target.matches('dialog[open]')) {
            const kotak = e.target.getBoundingClientRect();
            const diLuar = e.clientX < kotak.left || e.clientX > kotak.right || e.clientY < kotak.top || e.clientY > kotak.bottom;
            if (diLuar) e.target.close();
        }
    });
</script>
