{{-- Pratinjau dan hapus foto profil --}}
<script>
    const inputFoto = document.getElementById('foto');
    const pratinjau = document.getElementById('pratinjau-foto');
    const hapus = document.getElementById('hapus-foto');
    const hapusFlag = document.getElementById('input-hapus-foto');
    const ikonDefault = `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8.5" r="3.5"/><path d="M5 19.5a7 7 0 0 1 14 0"/></svg>`;

    inputFoto.addEventListener('change', () => {
        const berkas = inputFoto.files[0];
        if (!berkas) return;
        pratinjau.innerHTML = `<img src="${URL.createObjectURL(berkas)}" alt="Foto profil baru">`;
        hapus.hidden = false;
        hapusFlag.value = '0';
    });

    hapus.addEventListener('click', () => {
        pratinjau.innerHTML = ikonDefault;
        inputFoto.value = '';
        hapus.hidden = true;
        hapusFlag.value = '1';
    });
</script>
