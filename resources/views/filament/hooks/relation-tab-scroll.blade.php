{{--
    Setelah aksi di tab relasi (mis. Catat/Selesaikan Kendala) halaman dimuat ulang agar status project ikut
    berubah. Parameter ?gulir=tab membuat halaman langsung bergulir ke deretan tab relasi (tab aktif dibawa lewat
    parameter ?relation=), bukan kembali ke atas halaman. Sengaja parameter, bukan #hash: pindah ke URL yang hanya
    beda hash tidak memuat ulang halaman.
--}}
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const url = new URL(window.location.href);

        if (url.searchParams.get('gulir') !== 'tab') {
            return;
        }

        const tabs = document.querySelectorAll('.fi-tabs');
        const relationTabs = tabs[tabs.length - 1];

        if (relationTabs) {
            setTimeout(() => relationTabs.scrollIntoView({ block: "start", behavior: "smooth" }), 300);
        }

        url.searchParams.delete('gulir');
        history.replaceState(null, '', url.pathname + url.search + url.hash);
    });
</script>
