{{--
    Helper grafik admin berbasis Chart.js.
    Dipakai bersama oleh halaman Kelola Guru, Kelola Kelas, Jadwal Kelas, dan Nilai Tugas
    agar warna, legend, tooltip, dan reaksi dark mode tetap konsisten.
--}}
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    window.GrafikAdmin = (function () {
        const daftar = {};
        let pengamat = null;

        const petaTerang = {
            '#17402f': '#6ee7b7',
            '#b08d3e': '#fcd34d',
            '#2563eb': '#60a5fa',
            '#12a67a': '#34d399',
            '#e11d48': '#fb7185',
            '#0e9f8e': '#2dd4bf',
            '#9cb49d': '#cbd5e1',
            '#8b5cc6': '#c4b5fd',
            '#b45309': '#fbbf24',
            '#047857': '#34d399',
            '#059669': '#34d399',
            '#0f5c43': '#34d399',
            '#64748b': '#94a3b8',
            '#94a3b8': '#cbd5e1',
            '#f59e0b': '#fbbf24',
        };

        function tema() {
            let gelap = document.documentElement.classList.contains('dark');
            if (!gelap) {
                try {
                    gelap = localStorage.getItem('darkMode') === 'true';
                } catch (e) {
                    gelap = false;
                }
            }

            return {
                gelap,
                tick: gelap ? '#94a3b8' : '#64748b',
                grid: gelap ? '#334155' : '#f1f5f9',
                legend: gelap ? '#cbd5e1' : '#334155',
            };
        }

        function warna(hex, gelap) {
            if (!gelap) return hex;
            return petaTerang[String(hex || '').toLowerCase()] || hex;
        }

        function legend(t, opsi) {
            opsi = opsi || {};
            const labels = Object.assign(
                { boxWidth: 10, padding: 14, font: { size: 10 }, color: t.legend },
                opsi.labels || {}
            );
            return Object.assign({ position: 'bottom' }, opsi, { labels });
        }

        function tooltip(tambahan) {
            return Object.assign({
                backgroundColor: 'rgba(15, 23, 42, 0.9)',
                titleColor: '#ffffff',
                bodyColor: '#ffffff',
                padding: 10,
                cornerRadius: 8,
            }, tambahan || {});
        }

        function pasangPengamat() {
            if (pengamat || !window.MutationObserver) return;

            pengamat = new MutationObserver(function () {
                Object.keys(daftar).forEach(function (kunci) {
                    const item = daftar[kunci];
                    if (!item.kanvas || !item.kanvas.isConnected) return;
                    if (item.chart) item.chart.destroy();
                    item.chart = typeof Chart === 'undefined'
                        ? null
                        : new Chart(item.kanvas, item.buat(tema()));
                });
            });

            pengamat.observe(document.documentElement, {
                attributes: true,
                attributeFilter: ['class'],
            });
        }

        function gambar(kunci, kanvas, buat) {
            if (!kanvas) return null;

            const lama = daftar[kunci];
            if (lama && lama.chart) lama.chart.destroy();

            const item = { kanvas, buat, chart: null };
            daftar[kunci] = item;

            if (typeof Chart === 'undefined') return null;

            item.chart = new Chart(kanvas, buat(tema()));
            pasangPengamat();

            return item.chart;
        }

        function hapus(kunci) {
            const item = daftar[kunci];
            if (item && item.chart) item.chart.destroy();
            delete daftar[kunci];
        }

        return { tema, warna, legend, tooltip, gambar, hapus };
    })();
</script>
