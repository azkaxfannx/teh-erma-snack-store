{{-- Ketikan SEBELUM Livewire siap tidak boleh hilang (heuristic STANDAR BF butir 10). Di koneksi lambat form sudah
     terlihat dan bisa diisi sementara script Livewire (disisipkan sebelum </body>) masih diunduh; saat Livewire start,
     wire:model dan x-model memasang nilai dari state server yang masih kosong dan MENIMPA isi kolom (terbukti 16 Okt
     2026: nama dan nomor WhatsApp yang diketik selama script ditahan 3 detik jadi kosong). Skrip ini jalan di <head>,
     mencatat isi kolom yang diubah di dalam komponen Livewire, lalu memulihkannya begitu livewire:initialized. --}}
<script>
    (function () {
        var awal = new Map();
        function catat(e) {
            var el = e.target;
            if (!el || !el.closest || !el.closest('[wire\\:snapshot], [wire\\:id]')) return;
            if (el.type === 'checkbox' || el.type === 'radio') awal.set(el, { centang: el.checked });
            else if ('value' in el) awal.set(el, { nilai: el.value });
        }
        document.addEventListener('input', catat, true);
        document.addEventListener('change', catat, true);
        document.addEventListener('livewire:initialized', function () {
            document.removeEventListener('input', catat, true);
            document.removeEventListener('change', catat, true);
            awal.forEach(function (isi, el) {
                if (!el.isConnected) return;
                if ('centang' in isi) {
                    if (el.checked === isi.centang) return;
                    el.checked = isi.centang;
                } else {
                    if (el.value === isi.nilai) return;
                    el.value = isi.nilai;
                }
                el.dispatchEvent(new Event('input', { bubbles: true }));
                el.dispatchEvent(new Event('change', { bubbles: true }));
            });
            awal.clear();
        });
    })();
</script>
