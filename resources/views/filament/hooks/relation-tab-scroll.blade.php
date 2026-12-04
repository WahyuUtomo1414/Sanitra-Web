{{--
    Setelah aksi di tab relasi (mis. Catat/Selesaikan Kendala) halaman dimuat ulang agar status project ikut
    berubah. URL berakhiran #tab-relasi membuat halaman langsung bergulir ke deretan tab relasi (tab aktif
    dibawa lewat parameter ?relation=), bukan kembali ke atas halaman.
--}}
<script>
    document.addEventListener('DOMContentLoaded', () => {
        if (window.location.hash !== '#tab-relasi') {
            return;
        }

        const tabs = document.querySelectorAll('.fi-tabs');
        const relationTabs = tabs[tabs.length - 1];

        if (relationTabs) {
            setTimeout(() => relationTabs.scrollIntoView({ block: "start", behavior: "smooth" }), 300);
        }

        history.replaceState(null, '', window.location.pathname + window.location.search);
    });
</script>
