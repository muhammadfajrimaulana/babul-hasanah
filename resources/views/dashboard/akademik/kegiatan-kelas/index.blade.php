@extends('layouts.admin')

@section('title', 'Kegiatan Kelas - Akademik')

@section('content')
    @php
        $inputCls = 'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-semibold text-slate-700 shadow-sm transition placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/10 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200';
        $labelCls = 'mb-1.5 block text-[11px] font-bold text-slate-600 dark:text-slate-300';
        $cardCls = 'rounded-2xl border border-slate-200/80 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900';
    @endphp

    <script>
        window.kegiatanKelasPageData = {
            kegiatan: {{ \Illuminate\Support\Js::from($kegiatanData) }},
            absensi: {{ \Illuminate\Support\Js::from($absensiData) }},
            rekapBulanan: {{ \Illuminate\Support\Js::from($rekapBulanan) }},
            jenjang: {{ \Illuminate\Support\Js::from($daftarJenjang) }},
            kelasOptions: {{ \Illuminate\Support\Js::from($kelasOptions) }},
            guruOptions: {{ \Illuminate\Support\Js::from($guruOptions) }},
            mapelOptions: {{ \Illuminate\Support\Js::from($mapelOptions) }},
            jenisKegiatan: {{ \Illuminate\Support\Js::from($jenisKegiatan) }},
            tahunAjaran: {{ \Illuminate\Support\Js::from($tahunAjaran) }},
            jenjangAdmin: {{ \Illuminate\Support\Js::from($jenjangAdmin) }},
            bolehUbah: {{ \Illuminate\Support\Js::from((bool) $bolehUbah) }},
            galatMuat: {{ \Illuminate\Support\Js::from($galatMuat) }},
            today: {{ \Illuminate\Support\Js::from($today) }},
            tabAwal: {{ \Illuminate\Support\Js::from(request('tab', 'daftar')) }},
            old: {{ \Illuminate\Support\Js::from(old()) }},
            errors: {{ \Illuminate\Support\Js::from($errors->toArray()) }},
            urls: {
                store: {{ \Illuminate\Support\Js::from(route('admin.akademik.kegiatan-kelas.store')) }},
                rekap: {{ \Illuminate\Support\Js::from(route('admin.akademik.kegiatan-kelas.absensi.rekap')) }},
            }
        };

        function kegiatanKelasPage(sumber) {
            return {
                sumber,
                memuat: true,
                galatMuat: sumber.galatMuat || '',
                semua: sumber.kegiatan || [],
                semuaAbsensi: sumber.absensi || [],
                rekapBulanan: sumber.rekapBulanan || [],
                jenjangList: sumber.jenjang || [],
                kelasOptions: sumber.kelasOptions || [],
                guruOptions: sumber.guruOptions || [],
                mapelOptions: sumber.mapelOptions || [],
                tab: ['daftar', 'absensi'].includes(sumber.tabAwal) ? sumber.tabAwal : 'daftar',

                // filter kegiatan
                filterJenjang: sumber.jenjangAdmin || '',
                filterKelas: '',
                filterMapel: '',
                cari: '',
                filterLanjut: false,
                filterStatus: '',
                filterJenis: '',
                filterTanggal: '',
                filterKehadiran: '',

                // filter absensi
                absenDari: sumber.today || '',
                absenSampai: sumber.today || '',
                absenGuru: '',
                absenJenjang: sumber.jenjangAdmin || '',
                absenKelas: '',
                absenStatus: '',
                absenCari: '',

                // sort
                sortKey: 'tanggal',
                sortDir: 'desc',

                // pagination
                perPage: 8,
                pageKegiatan: 1,
                pageAbsensi: 1,

                // modal kegiatan
                modalKegiatan: false,
                modeKegiatan: 'tambah',
                menyimpan: false,
                form: {},

                // modal absensi
                modalAbsensi: false,
                menyimpanAbsensi: false,
                absensiTarget: null,
                formAbsensi: {},

                // modal riwayat
                modalRiwayat: false,
                riwayatLoading: false,
                riwayatRows: [],
                riwayatJudul: '',

                // modal detail
                modalDetail: false,
                detailItem: null,

                errors: sumber.errors || {},

                mulai() {
                    setTimeout(() => { this.memuat = false; }, 280);
                    this.resetFormKegiatan();
                    this.resetFormAbsensi();
                    this.applyOld();
                    this.$watch('tab', (v) => this.syncUrl());
                    this.$watch('filterJenjang', () => { this.filterKelas = ''; this.pageKegiatan = 1; });
                    this.$watch('absenJenjang', () => { this.absenKelas = ''; this.pageAbsensi = 1; });
                },

                syncUrl() {
                    const url = new URL(window.location.href);
                    url.searchParams.set('tab', this.tab);
                    window.history.replaceState({}, '', url);
                },

                setTab(tab) { this.tab = tab; this.syncUrl(); },

                applyOld() {
                    const old = this.sumber.old || {};
                    if (old._form === 'kegiatan') {
                        this.modeKegiatan = old.id ? 'edit' : 'tambah';
                        this.form = {
                            id: old.id || null,
                            judul: old.judul || '',
                            jenis: old.jenis || 'Ujian',
                            tahun_ajaran: old.tahun_ajaran || this.sumber.tahunAjaran || '',
                            semua_kelas: old.semua_kelas === '1' || old.semua_kelas === 1 || old.semua_kelas === true,
                            target_jenjang: Array.isArray(old.target_jenjang) ? old.target_jenjang : (old.target_jenjang ? [old.target_jenjang] : []),
                            target_kelas: Array.isArray(old.target_kelas) ? old.target_kelas : (old.target_kelas ? [old.target_kelas] : []),
                            mata_pelajaran_id: old.mata_pelajaran_id || '',
                            kategori_label: old.kategori_label || '',
                            penanggung_jawab_guru_id: old.penanggung_jawab_guru_id || '',
                            penanggung_jawab_nama: old.penanggung_jawab_nama || '',
                            tanggal: old.tanggal || this.sumber.today || '',
                            jam_mulai: old.jam_mulai || '',
                            jam_selesai: old.jam_selesai || '',
                            lokasi: old.lokasi || '',
                            deskripsi: old.deskripsi || '',
                            wajib_absensi_guru: old.wajib_absensi_guru === '0' ? false : true,
                        };
                        this.modalKegiatan = true;
                    }
                    if (old._form === 'absensi') {
                        const kegiatan = this.semua.find(k => String(k.id) === String(old.kegiatan_id));
                        if (kegiatan) {
                            this.bukaAbsensi(kegiatan, old);
                        } else {
                            this.tab = 'absensi';
                        }
                    }
                },

                resetFormKegiatan() {
                    this.form = {
                        id: null, judul: '', jenis: 'Ujian', tahun_ajaran: this.sumber.tahunAjaran || '',
                        semua_kelas: false, target_jenjang: this.sumber.jenjangAdmin ? [this.sumber.jenjangAdmin] : [],
                        target_kelas: [], mata_pelajaran_id: '', kategori_label: '',
                        penanggung_jawab_guru_id: '', penanggung_jawab_nama: '',
                        tanggal: this.sumber.today || '', jam_mulai: '08:00', jam_selesai: '10:00',
                        lokasi: '', deskripsi: '', wajib_absensi_guru: true,
                    };
                },

                resetFormAbsensi() {
                    this.absensiTarget = null;
                    this.formAbsensi = {
                        kegiatan_id: '', guru_id: '', status: 'hadir', jam_masuk: '', jam_selesai: '',
                        guru_pengganti_id: '', catatan: '',
                    };
                },

                // ---------- options ----------
                get kelasFilterOptions() {
                    const slug = this.filterJenjang;
                    return this.kelasOptions.filter(k => !slug || k.jenjang === slug);
                },
                get kelasFormOptions() {
                    const slugs = this.form.semua_kelas ? this.jenjangList.map(j => j.slug) : (this.form.target_jenjang || []);
                    return this.kelasOptions.filter(k => slugs.includes(k.jenjang));
                },
                get kelasAbsenOptions() {
                    const slug = this.absenJenjang;
                    return this.kelasOptions.filter(k => !slug || k.jenjang === slug);
                },

                // ---------- stats ----------
                get stats() {
                    const list = this.filteredForStats();
                    const today = this.sumber.today;
                    const total = list.length;
                    const hariIni = list.filter(k => k.tanggal === today && k.status !== 'dibatalkan').length;
                    const mendatang = list.filter(k => k.status === 'mendatang').length;
                    const selesai = list.filter(k => k.status === 'selesai').length;
                    const guruIds = [...new Set(list.filter(k => k.penanggung_jawab_guru_id).map(k => k.penanggung_jawab_guru_id))];
                    const wajibHariIni = list.filter(k => k.tanggal === today && k.wajib_absensi_guru && k.status !== 'dibatalkan' && k.penanggung_jawab_guru_id);
                    const hadirHariIni = wajibHariIni.filter(k => !!k.absensi_status).length;
                    const totalGuruHariIni = wajibHariIni.length;
                    return { total, hariIni, mendatang, selesai, hadirHariIni, totalGuruHariIni, belumAbsen: Math.max(0, totalGuruHariIni - hadirHariIni) };
                },

                filteredForStats() {
                    // stats mengikuti tahun ajaran + hak akses (data sudah di-scope) + filter jenjang admin saja
                    return this.semua.filter(k => this.cocokJenjangKegiatan(k, this.filterJenjang || (this.sumber.jenjangAdmin || '')));
                },

                // ---------- filtering ----------
                cocokJenjangKegiatan(k, jenjang) {
                    if (!jenjang) return true;
                    return k.semua_kelas || (k.jenjang_slugs || []).includes(jenjang);
                },

                get kegiatanTersaring() {
                    let list = this.semua.slice();
                    const q = this.cari.trim().toLowerCase();
                    if (this.filterJenjang) list = list.filter(k => this.cocokJenjangKegiatan(k, this.filterJenjang));
                    if (this.filterKelas) {
                        const kelasObj = this.kelasOptions.find(x => x.nama === this.filterKelas);
                        const jenjangKelas = kelasObj ? kelasObj.jenjang : '';
                        list = list.filter(k =>
                            k.semua_kelas ||
                            (k.kelas_namas || []).includes(this.filterKelas) ||
                            (k.targets || []).some(t => t.kelas_nama === this.filterKelas) ||
                            (jenjangKelas && (k.targets || []).some(t => t.jenjang === jenjangKelas && !t.kelas_nama && !t.kelas_id))
                        );
                    }
                    if (this.filterMapel) list = list.filter(k => String(k.mata_pelajaran_id || '') === String(this.filterMapel));
                    if (this.filterStatus) list = list.filter(k => k.status === this.filterStatus);
                    if (this.filterJenis) list = list.filter(k => k.jenis === this.filterJenis);
                    if (this.filterTanggal) list = list.filter(k => k.tanggal === this.filterTanggal);
                    if (this.filterKehadiran) {
                        if (this.filterKehadiran === '__belum__') list = list.filter(k => k.wajib_absensi_guru && !k.absensi_status && k.status !== 'dibatalkan');
                        else if (this.filterKehadiran === '__tidak_wajib__') list = list.filter(k => !k.wajib_absensi_guru);
                        else list = list.filter(k => k.absensi_status === this.filterKehadiran);
                    }
                    if (q) {
                        list = list.filter(k => [k.judul, k.jenis, k.kategori, k.penanggung_jawab_nama, k.jenjang_label, k.kelas_label, k.lokasi, k.status_label].join(' ').toLowerCase().includes(q));
                    }
                    list.sort((a, b) => {
                        let va = a[this.sortKey] ?? '', vb = b[this.sortKey] ?? '';
                        let cmp = String(va).localeCompare(String(vb), 'id', { numeric: true });
                        return this.sortDir === 'asc' ? cmp : -cmp;
                    });
                    return list;
                },

                get totalHalamanKegiatan() { return Math.max(1, Math.ceil(this.kegiatanTersaring.length / this.perPage)); },
                get kegiatanTampil() {
                    const p = Math.min(this.pageKegiatan, this.totalHalamanKegiatan);
                    this.pageKegiatan = p;
                    const start = (p - 1) * this.perPage;
                    return this.kegiatanTersaring.slice(start, start + this.perPage);
                },
                get kegiatanDari() { return this.kegiatanTersaring.length ? ((this.pageKegiatan - 1) * this.perPage) + 1 : 0; },
                get kegiatanSampai() { return Math.min(this.pageKegiatan * this.perPage, this.kegiatanTersaring.length); },

                // ---------- jenjang cards ----------
                get ringkasanJenjang() {
                    return this.jenjangList.map(j => {
                        const jumlah = this.semua.filter(k => k.semua_kelas || (k.jenjang_slugs || []).includes(j.slug)).length;
                        return { ...j, jumlah, terpilih: this.filterJenjang === j.slug };
                    });
                },
                pilihJenjang(slug) {
                    if (this.sumber.jenjangAdmin) return;
                    this.filterJenjang = this.filterJenjang === slug ? '' : slug;
                    this.filterKelas = '';
                    this.pageKegiatan = 1;
                },

                // ---------- absensi ----------
                get absensiTersaring() {
                    let list = this.semuaAbsensi.slice();
                    if (this.absenDari) list = list.filter(r => (r.tanggal || '') >= this.absenDari);
                    if (this.absenSampai) list = list.filter(r => (r.tanggal || '') <= this.absenSampai);
                    if (this.absenGuru) list = list.filter(r => String(r.guru_id) === String(this.absenGuru));
                    if (this.absenJenjang) list = list.filter(r => r.semua_kelas || (r.jenjang_slugs || []).includes(this.absenJenjang));
                    if (this.absenKelas) list = list.filter(r => r.kelas_label === this.absenKelas);
                    if (this.absenStatus) list = list.filter(r => r.status === this.absenStatus);
                    const q = this.absenCari.trim().toLowerCase();
                    if (q) list = list.filter(r => [r.guru_nama, r.kegiatan_judul, r.kategori, r.kelas_label, r.status_label].join(' ').toLowerCase().includes(q));
                    return list;
                },
                get totalHalamanAbsensi() { return Math.max(1, Math.ceil(this.absensiTersaring.length / this.perPage)); },
                get absensiTampil() {
                    const p = Math.min(this.pageAbsensi, this.totalHalamanAbsensi);
                    this.pageAbsensi = p;
                    const start = (p - 1) * this.perPage;
                    return this.absensiTersaring.slice(start, start + this.perPage);
                },
                get ringkasanAbsensi() {
                    const list = this.absensiTersaring;
                    const hitung = (s) => list.filter(r => r.status === s).length;
                    return { hadir: hitung('hadir'), terlambat: hitung('terlambat'), izin: hitung('izin'), sakit: hitung('sakit'), alpa: hitung('alpa'), digantikan: hitung('digantikan') };
                },

                // ---------- actions ----------
                resetFilter() {
                    if (!this.sumber.jenjangAdmin) this.filterJenjang = '';
                    this.filterKelas = ''; this.filterMapel = ''; this.cari = ''; this.filterStatus = ''; this.filterJenis = ''; this.filterTanggal = ''; this.filterKehadiran = '';
                    this.pageKegiatan = 1;
                },
                setSort(key) {
                    if (this.sortKey === key) this.sortDir = this.sortDir === 'asc' ? 'desc' : 'asc';
                    else { this.sortKey = key; this.sortDir = 'asc'; }
                },
                sortIcon(key) {
                    if (this.sortKey !== key) return 'fa-sort text-slate-300';
                    return this.sortDir === 'asc' ? 'fa-sort-up text-emerald-600' : 'fa-sort-down text-emerald-600';
                },

                bukaTambah() {
                    if (!this.sumber.bolehUbah) return;
                    this.errors = {}; this.modeKegiatan = 'tambah'; this.resetFormKegiatan(); this.modalKegiatan = true;
                },
                bukaEdit(item) {
                    if (!this.sumber.bolehUbah) return;
                    this.errors = {}; this.modeKegiatan = 'edit';
                    this.form = {
                        id: item.id, judul: item.judul, jenis: item.jenis, tahun_ajaran: this.sumber.tahunAjaran,
                        semua_kelas: !!item.semua_kelas,
                        target_jenjang: [...new Set((item.targets || []).map(t => t.jenjang).filter(Boolean))],
                        target_kelas: (item.targets || []).map(t => t.jenjang + '|' + (t.kelas_id || 'all') + '|' + (t.kelas_nama || '')),
                        mata_pelajaran_id: item.mata_pelajaran_id || '', kategori_label: item.kategori_label || '',
                        penanggung_jawab_guru_id: item.penanggung_jawab_guru_id || '',
                        penanggung_jawab_nama: item.penanggung_jawab_is_guru ? '' : (item.penanggung_jawab_nama || ''),
                        tanggal: item.tanggal || '', jam_mulai: item.jam_mulai || '', jam_selesai: item.jam_selesai || '',
                        lokasi: item.lokasi === '-' ? '' : (item.lokasi || ''),
                        deskripsi: item.deskripsi || '', wajib_absensi_guru: !!item.wajib_absensi_guru,
                    };
                    this.modalKegiatan = true;
                },
                tutupKegiatan() { if (!this.menyimpan) this.modalKegiatan = false; },
                submitKegiatan(e) { if (this.menyimpan) { e.preventDefault(); return; } this.menyimpan = true; },

                bukaDetail(item) { this.detailItem = item; this.modalDetail = true; },

                bukaAbsensi(item, preset = null) {
                    if (!this.sumber.bolehUbah) return;
                    this.errors = {};
                    this.absensiTarget = item;
                    const p = preset || {};
                    this.formAbsensi = {
                        kegiatan_id: item.id,
                        guru_id: p.guru_id || item.penanggung_jawab_guru_id || '',
                        status: p.status || item.absensi_status || 'hadir',
                        jam_masuk: p.jam_masuk || (item.absensi_jam_masuk && item.absensi_jam_masuk !== '-' ? item.absensi_jam_masuk : ''),
                        jam_selesai: p.jam_selesai || (item.absensi_jam_selesai && item.absensi_jam_selesai !== '-' ? item.absensi_jam_selesai : ''),
                        guru_pengganti_id: p.guru_pengganti_id || item.absensi_guru_pengganti_id || '',
                        catatan: p.catatan || item.absensi_catatan || '',
                    };
                    if (this.formAbsensi.status === 'hadir' && !this.formAbsensi.jam_masuk) {
                        this.formAbsensi.jam_masuk = this.waktuSekarang();
                    }
                    this.modalAbsensi = true;
                },
                tutupAbsensi() { if (!this.menyimpanAbsensi) this.modalAbsensi = false; },
                submitAbsensi(e) { if (this.menyimpanAbsensi) { e.preventDefault(); return; } this.menyimpanAbsensi = true; },
                waktuSekarang() {
                    const d = new Date();
                    return String(d.getHours()).padStart(2,'0') + ':' + String(d.getMinutes()).padStart(2,'0');
                },
                onStatusAbsensiChange() {
                    if (this.formAbsensi.status === 'hadir' && !this.formAbsensi.jam_masuk) this.formAbsensi.jam_masuk = this.waktuSekarang();
                    if (!['terlambat'].includes(this.formAbsensi.status)) { /* keep jam masuk */ }
                    if (this.formAbsensi.status !== 'digantikan') this.formAbsensi.guru_pengganti_id = '';
                },
                get menitTerlambatHitung() {
                    if (this.formAbsensi.status !== 'terlambat' || !this.formAbsensi.jam_masuk || !this.absensiTarget) return null;
                    const [jh,jm] = (this.absensiTarget.jam_mulai || '00:00').split(':').map(Number);
                    const [mh,mm] = (this.formAbsensi.jam_masuk || '00:00').split(':').map(Number);
                    const diff = (mh*60+mm) - (jh*60+jm);
                    return diff > 0 ? diff : 0;
                },

                async bukaRiwayat(row) {
                    this.riwayatJudul = row.guru_nama + ' — ' + row.kegiatan_judul;
                    this.riwayatRows = [];
                    this.riwayatLoading = true;
                    this.modalRiwayat = true;
                    try {
                        const url = `{{ url('/admin/akademik/kegiatan-kelas') }}/${row.kegiatan_id}/absensi/${row.guru_id}/riwayat`;
                        const res = await fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
                        const json = await res.json();
                        this.riwayatRows = json.data || [];
                    } catch (e) {
                        this.riwayatRows = [];
                    } finally {
                        this.riwayatLoading = false;
                    }
                },

                eksporUrl() {
                    const params = new URLSearchParams();
                    if (this.absenDari) params.set('dari', this.absenDari);
                    if (this.absenSampai) params.set('sampai', this.absenSampai);
                    if (this.absenGuru) params.set('guru_id', this.absenGuru);
                    if (this.absenStatus) params.set('status', this.absenStatus);
                    if (this.absenJenjang) params.set('jenjang', this.absenJenjang);
                    return this.sumber.urls.rekap + '?' + params.toString();
                },

                // ---------- display helpers ----------
                iconJenis(jenis) {
                    return ({ 'Ujian': 'fa-file-pen', 'Acara': 'fa-bullhorn', 'Praktikum': 'fa-flask-vial', 'Hafalan': 'fa-book-quran', 'Rapat': 'fa-users', 'Lainnya': 'fa-circle-info' })[jenis] || 'fa-calendar-check';
                },
                warnaJenis(jenis) {
                    return ({ 'Ujian': 'bg-rose-50 text-rose-600', 'Acara': 'bg-amber-50 text-amber-600', 'Praktikum': 'bg-sky-50 text-sky-600', 'Hafalan': 'bg-emerald-50 text-emerald-700', 'Rapat': 'bg-violet-50 text-violet-600', 'Lainnya': 'bg-slate-100 text-slate-600' })[jenis] || 'bg-slate-100 text-slate-600';
                },
                badgeStatus(status) {
                    return ({
                        'mendatang': 'bg-sky-50 text-sky-700 ring-sky-200',
                        'berlangsung': 'bg-emerald-50 text-emerald-700 ring-emerald-200',
                        'selesai': 'bg-slate-100 text-slate-600 ring-slate-200',
                        'dibatalkan': 'bg-rose-50 text-rose-700 ring-rose-200',
                    })[status] || 'bg-slate-100 text-slate-600 ring-slate-200';
                },
                badgeAbsensi(status) {
                    return ({
                        'hadir': 'bg-emerald-50 text-emerald-700 ring-emerald-200',
                        'terlambat': 'bg-amber-50 text-amber-700 ring-amber-200',
                        'izin': 'bg-blue-50 text-blue-700 ring-blue-200',
                        'sakit': 'bg-blue-50 text-blue-700 ring-blue-200',
                        'alpa': 'bg-rose-50 text-rose-700 ring-rose-200',
                        'digantikan': 'bg-violet-50 text-violet-700 ring-violet-200',
                    })[status] || 'bg-slate-50 text-slate-500 ring-slate-200';
                },
                labelAbsensi(status) {
                    return ({ hadir:'Hadir', terlambat:'Terlambat', izin:'Izin', sakit:'Sakit', alpa:'Alpa', digantikan:'Digantikan' })[status] || status;
                },
                inisial(nama) {
                    return (nama || '?').trim().split(/\s+/).slice(0,2).map(p => p[0]).join('').toUpperCase();
                },
                formatTanggalLabel(iso) {
                    if (!iso) return '-';
                    const d = new Date(iso + 'T00:00:00');
                    if (isNaN(d)) return iso;
                    return d.toLocaleDateString('id-ID', { day:'2-digit', month:'short', year:'numeric' });
                }
            };
        }
    </script>
    <div class="space-y-5 pb-8" x-data="kegiatanKelasPage(window.kegiatanKelasPageData)" x-init="mulai()">

        @if (session('success'))
            <div role="status" class="flex items-start gap-2.5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3.5 text-xs font-bold text-emerald-800 shadow-sm dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300">
                <i class="fa-solid fa-circle-check mt-0.5 shrink-0 text-emerald-600 dark:text-emerald-400"></i>
                <span class="flex-1">{{ session('success') }}</span>
            </div>
        @endif
        @if (session('warning'))
            <div role="status" class="flex items-start gap-2.5 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3.5 text-xs font-bold text-amber-800 shadow-sm dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-300">
                <i class="fa-solid fa-triangle-exclamation mt-0.5 shrink-0"></i>
                <span class="flex-1">{{ session('warning') }}</span>
            </div>
        @endif
        @if (session('error'))
            <div role="alert" class="flex items-start gap-2.5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-xs font-bold text-rose-800 shadow-sm dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300">
                <i class="fa-solid fa-circle-exclamation mt-0.5 shrink-0"></i>
                <span class="flex-1">{{ session('error') }}</span>
            </div>
        @endif
        @if ($errors->any())
            <div role="alert" class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-xs text-rose-800 shadow-sm dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300">
                <p class="font-black">Periksa kembali isian Anda.</p>
                <ul class="mt-1 list-inside list-disc space-y-0.5 font-medium">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- HEADER --}}
        <section class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <div class="min-w-0">
                <nav aria-label="Breadcrumb" class="flex items-center gap-1.5 text-[11px] font-bold text-slate-400 dark:text-slate-500">
                    <span>{{ $peranLabel }}</span>
                    <i class="fa-solid fa-chevron-right text-[8px]" aria-hidden="true"></i>
                    <span class="text-emerald-700 dark:text-emerald-400">Kegiatan Kelas</span>
                </nav>
                <h1 class="mt-1 text-2xl font-black tracking-tight text-slate-900 dark:text-white sm:text-3xl">Kegiatan Kelas</h1>
                <p class="mt-1 text-xs font-medium text-slate-500 dark:text-slate-400">Kelola kegiatan belajar di semua kelas.</p>
            </div>
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                <form method="POST" action="{{ route('admin.tahun-ajaran') }}" class="relative w-full sm:w-auto">
                    @csrf
                    <label for="tahun-ajaran-kegiatan" class="sr-only">Tahun Ajaran</label>
                    <i class="fa-regular fa-calendar pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-[11px] text-emerald-600 dark:text-emerald-400"></i>
                    <select id="tahun-ajaran-kegiatan" name="tahun_ajaran" onchange="this.form.submit()" class="h-11 w-full cursor-pointer appearance-none rounded-xl border border-slate-200 bg-white pl-9 pr-9 text-xs font-black text-slate-700 shadow-sm transition hover:border-emerald-300 focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/10 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 sm:min-w-44">
                        @foreach ($tahunPilihan as $tahun)
                            <option value="{{ $tahun }}" @selected($tahun === $tahunAjaran)>TA {{ $tahun }}</option>
                        @endforeach
                    </select>
                    <i class="fa-solid fa-chevron-down pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2 text-[9px] text-slate-400"></i>
                </form>
                @if ($bolehUbah)
                    <a href="{{ route('admin.akademik.kegiatan-kelas.create') }}" class="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 text-xs font-black text-white shadow-lg shadow-emerald-950/15 transition hover:bg-emerald-700 focus:outline-none focus-visible:ring-4 focus-visible:ring-emerald-500/25 active:scale-[0.98]">
                        <i class="fa-solid fa-plus"></i> Tambah Kegiatan
                    </a>
                @endif
            </div>
        </section>

        {{-- SKELETON --}}
        <div x-show="memuat" class="space-y-4" aria-hidden="true">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-5">
                @for ($i = 0; $i < 5; $i++)
                    <div class="flex animate-pulse items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <div class="h-11 w-11 shrink-0 rounded-xl bg-slate-200 dark:bg-slate-800"></div>
                        <div class="min-w-0 flex-1 space-y-2">
                            <div class="h-2.5 w-24 rounded bg-slate-200 dark:bg-slate-800"></div>
                            <div class="h-6 w-14 rounded bg-slate-200 dark:bg-slate-800"></div>
                        </div>
                    </div>
                @endfor
            </div>
            <div class="h-20 animate-pulse rounded-2xl border border-slate-200/80 bg-white dark:border-slate-800 dark:bg-slate-900"></div>
            <div class="h-72 animate-pulse rounded-2xl border border-slate-200/80 bg-white dark:border-slate-800 dark:bg-slate-900"></div>
        </div>

        <div x-show="!memuat && galatMuat" x-cloak role="alert" class="flex items-start gap-3 rounded-2xl border border-rose-200 bg-rose-50 p-4 text-xs text-rose-800 dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300">
            <i class="fa-solid fa-triangle-exclamation mt-0.5 text-sm"></i>
            <div><p class="font-black">Gagal memuat data kegiatan</p><p class="mt-0.5 font-medium" x-text="galatMuat"></p></div>
        </div>

        <div x-show="!memuat && !galatMuat" x-cloak class="space-y-5">

            {{-- STATISTIK --}}
            <section aria-label="Statistik kegiatan" class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-5">
                <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400"><i class="fa-solid fa-calendar-check text-sm"></i></span>
                    <div class="min-w-0"><p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Total Kegiatan</p><p class="mt-0.5 text-2xl font-black leading-none text-slate-900 dark:text-white" x-text="stats.total"></p></div>
                </div>
                <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-teal-50 text-teal-600 dark:bg-teal-500/10 dark:text-teal-400"><i class="fa-solid fa-clock text-sm"></i></span>
                    <div class="min-w-0"><p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Kegiatan Hari Ini</p><p class="mt-0.5 text-2xl font-black leading-none text-slate-900 dark:text-white" x-text="stats.hariIni"></p></div>
                </div>
                <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-orange-50 text-orange-500 dark:bg-orange-500/10 dark:text-orange-400"><i class="fa-solid fa-hourglass-half text-sm"></i></span>
                    <div class="min-w-0"><p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Kegiatan Mendatang</p><p class="mt-0.5 text-2xl font-black leading-none text-slate-900 dark:text-white" x-text="stats.mendatang"></p></div>
                </div>
                <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400"><i class="fa-solid fa-circle-check text-sm"></i></span>
                    <div class="min-w-0"><p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Selesai</p><p class="mt-0.5 text-2xl font-black leading-none text-slate-900 dark:text-white" x-text="stats.selesai"></p></div>
                </div>
                <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-sky-50 text-sky-600 dark:bg-sky-500/10 dark:text-sky-400"><i class="fa-solid fa-user-check text-sm"></i></span>
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Guru Hadir Hari Ini</p>
                        <p class="mt-0.5 text-2xl font-black leading-none text-slate-900 dark:text-white">
                            <span x-text="stats.hadirHariIni"></span><span class="text-base text-slate-400">/</span><span x-text="stats.totalGuruHariIni"></span>
                        </p>
                        <p class="mt-0.5 text-[10px] font-semibold text-slate-400" x-text="stats.belumAbsen + ' guru belum diabsen'"></p>
                    </div>
                </div>
            </section>

            {{-- FILTER --}}
            <section class="{{ $cardCls }} p-4">
                <div class="grid grid-cols-1 gap-3 md:grid-cols-12 md:items-end">
                    <div class="md:col-span-2">
                        <label class="sr-only" for="f-jenjang">Jenjang</label>
                        <div class="relative">
                            <i class="fa-solid fa-layer-group pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-[11px] text-slate-400"></i>
                            <select id="f-jenjang" x-model="filterJenjang" @change="pageKegiatan=1" @disabled($jenjangAdmin) class="h-11 w-full cursor-pointer appearance-none rounded-xl border border-slate-200 bg-white pl-9 pr-9 text-xs font-bold text-slate-700 shadow-sm transition hover:border-emerald-300 focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/10 disabled:cursor-not-allowed disabled:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">
                                @unless($jenjangAdmin)<option value="">Semua Jenjang</option>@endunless
                                @foreach($daftarJenjang as $j)<option value="{{ $j['slug'] }}">{{ $j['kode'] }}</option>@endforeach
                            </select>
                            <i class="fa-solid fa-chevron-down pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2 text-[9px] text-slate-400"></i>
                        </div>
                    </div>
                    <div class="md:col-span-2">
                        <label class="sr-only" for="f-kelas">Kelas</label>
                        <div class="relative">
                            <i class="fa-solid fa-chalkboard pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-[11px] text-slate-400"></i>
                            <select id="f-kelas" x-model="filterKelas" @change="pageKegiatan=1" class="h-11 w-full cursor-pointer appearance-none rounded-xl border border-slate-200 bg-white pl-9 pr-9 text-xs font-bold text-slate-700 shadow-sm transition hover:border-emerald-300 focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/10 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">
                                <option value="">Semua Kelas</option>
                                <template x-for="k in kelasFilterOptions" :key="k.id"><option :value="k.nama" x-text="k.nama"></option></template>
                            </select>
                            <i class="fa-solid fa-chevron-down pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2 text-[9px] text-slate-400"></i>
                        </div>
                    </div>
                    <div class="md:col-span-2">
                        <label class="sr-only" for="f-mapel">Mata Pelajaran</label>
                        <div class="relative">
                            <i class="fa-solid fa-book pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-[11px] text-slate-400"></i>
                            <select id="f-mapel" x-model="filterMapel" @change="pageKegiatan=1" class="h-11 w-full cursor-pointer appearance-none rounded-xl border border-slate-200 bg-white pl-9 pr-9 text-xs font-bold text-slate-700 shadow-sm transition hover:border-emerald-300 focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/10 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">
                                <option value="">Semua Mata Pelajaran</option>
                                <template x-for="m in mapelOptions" :key="m.id"><option :value="m.id" x-text="m.nama"></option></template>
                            </select>
                            <i class="fa-solid fa-chevron-down pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2 text-[9px] text-slate-400"></i>
                        </div>
                    </div>
                    <div class="md:col-span-4">
                        <label class="sr-only" for="f-cari">Cari kegiatan</label>
                        <div class="relative">
                            <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-[11px] text-slate-400"></i>
                            <input id="f-cari" type="search" x-model="cari" @input="pageKegiatan=1" placeholder="Cari kegiatan..." autocomplete="off" class="h-11 w-full rounded-xl border border-slate-200 bg-white pl-9 pr-3 text-xs font-semibold text-slate-700 shadow-sm transition placeholder:text-slate-400 hover:border-emerald-300 focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/10 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">
                        </div>
                    </div>
                    <div class="flex justify-end md:col-span-2">
                        <button type="button" @click="filterLanjut = !filterLanjut" :aria-expanded="filterLanjut" class="relative inline-flex h-11 w-full items-center justify-center gap-2 rounded-xl border px-3.5 text-xs font-black transition focus:outline-none focus-visible:ring-4 focus-visible:ring-emerald-500/20 md:w-auto" :class="filterLanjut || filterStatus || filterJenis || filterTanggal || filterKehadiran ? 'border-emerald-300 bg-emerald-50 text-emerald-700' : 'border-slate-200 bg-white text-slate-600 hover:border-emerald-300 hover:text-emerald-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300'">
                            <i class="fa-solid fa-sliders text-[11px]"></i> Filter
                            <span x-show="filterStatus || filterJenis || filterTanggal || filterKehadiran" class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                        </button>
                    </div>
                </div>
                <div x-show="filterLanjut" x-cloak x-transition class="mt-4 grid grid-cols-1 gap-3 border-t border-slate-100 pt-4 dark:border-slate-800 sm:grid-cols-2 lg:grid-cols-5">
                    <div><label class="{{ $labelCls }}">Tanggal</label><input type="date" x-model="filterTanggal" @change="pageKegiatan=1" class="{{ $inputCls }}"></div>
                    <div><label class="{{ $labelCls }}">Jenis kegiatan</label><select x-model="filterJenis" @change="pageKegiatan=1" class="{{ $inputCls }}"><option value="">Semua jenis</option>@foreach($jenisKegiatan as $j)<option value="{{ $j }}">{{ $j }}</option>@endforeach</select></div>
                    <div><label class="{{ $labelCls }}">Status</label><select x-model="filterStatus" @change="pageKegiatan=1" class="{{ $inputCls }}"><option value="">Semua status</option><option value="mendatang">Mendatang</option><option value="berlangsung">Berlangsung</option><option value="selesai">Selesai</option><option value="dibatalkan">Dibatalkan</option></select></div>
                    <div><label class="{{ $labelCls }}">Kehadiran guru</label><select x-model="filterKehadiran" @change="pageKegiatan=1" class="{{ $inputCls }}"><option value="">Semua</option><option value="__belum__">Belum diabsen</option><option value="hadir">Hadir</option><option value="terlambat">Terlambat</option><option value="izin">Izin</option><option value="sakit">Sakit</option><option value="alpa">Alpa</option><option value="digantikan">Digantikan</option><option value="__tidak_wajib__">Tidak wajib absensi</option></select></div>
                    <div class="flex items-end"><button type="button" @click="resetFilter()" class="inline-flex h-10 w-full items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 text-[11px] font-black text-slate-600 transition hover:border-rose-200 hover:bg-rose-50 hover:text-rose-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300"><i class="fa-solid fa-rotate-left text-[10px]"></i> Reset Filter</button></div>
                </div>
            </section>
            {{-- RINGKASAN JENJANG --}}
            <section aria-label="Ringkasan per jenjang">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-xs font-black uppercase tracking-wider text-slate-500 dark:text-slate-400">Ringkasan Jenjang</h2>
                    <span class="text-[10px] font-bold text-slate-400">Geser untuk melihat jenjang lain</span>
                </div>
                <div class="custom-scrollbar mt-2 flex snap-x gap-3 overflow-x-auto pb-2">
                    <template x-for="j in ringkasanJenjang" :key="j.slug">
                        <button type="button" @click="pilihJenjang(j.slug)" :aria-pressed="j.terpilih" class="group relative min-w-[14.5rem] flex-1 snap-start rounded-2xl border p-4 text-left shadow-sm transition hover:-translate-y-0.5 hover:shadow-md focus:outline-none focus-visible:ring-4 focus-visible:ring-emerald-500/20" :class="j.terpilih ? 'border-emerald-500 bg-emerald-50 dark:border-emerald-400/70 dark:bg-emerald-500/10' : 'border-slate-200/80 bg-white hover:border-emerald-300 dark:border-slate-800 dark:bg-slate-900 dark:hover:border-emerald-500/40'">
                            <span x-show="j.terpilih" x-cloak class="absolute right-3 top-3 rounded-full bg-emerald-600 px-2 py-0.5 text-[9px] font-black text-white">Aktif</span>
                            <div class="flex items-start gap-3">
                                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl text-sm" :style="'background-color:' + j.warna + '1f; color:' + j.warna">
                                    <i class="fa-solid" :class="j.ikon"></i>
                                </span>
                                <div class="min-w-0 pr-8">
                                    <p class="truncate text-sm font-black text-slate-900 dark:text-white" x-text="j.kode"></p>
                                    <p class="mt-0.5 truncate text-[10px] font-semibold text-slate-400 dark:text-slate-500" x-text="j.nama"></p>
                                    <p class="mt-2 text-[11px] font-bold text-slate-600 dark:text-slate-300"><span x-text="j.jumlah"></span> Kegiatan</p>
                                </div>
                            </div>
                            <i class="fa-solid fa-chevron-right absolute bottom-4 right-4 text-[10px] text-slate-300 transition group-hover:text-emerald-500"></i>
                        </button>
                    </template>
                </div>
            </section>

            {{-- TABS --}}
            <section class="{{ $cardCls }} overflow-hidden">
                <div class="flex items-center gap-1 border-b border-slate-200 px-4 pt-3 dark:border-slate-800">
                    <button type="button" @click="setTab('daftar')" class="relative px-4 py-3 text-xs font-black transition" :class="tab==='daftar' ? 'text-emerald-700 dark:text-emerald-400' : 'text-slate-500 hover:text-slate-700 dark:text-slate-400'">
                        Daftar Kegiatan
                        <span x-show="tab==='daftar'" class="absolute inset-x-2 bottom-0 h-0.5 rounded-full bg-emerald-600"></span>
                    </button>
                    <button type="button" @click="setTab('absensi')" class="relative px-4 py-3 text-xs font-black transition" :class="tab==='absensi' ? 'text-emerald-700 dark:text-emerald-400' : 'text-slate-500 hover:text-slate-700 dark:text-slate-400'">
                        Absensi Guru Mengajar
                        <span x-show="tab==='absensi'" class="absolute inset-x-2 bottom-0 h-0.5 rounded-full bg-emerald-600"></span>
                    </button>
                </div>

                {{-- TAB DAFTAR --}}
                <div x-show="tab==='daftar'" class="p-4 sm:p-5">
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-left text-xs">
                            <thead>
                                <tr class="border-b border-slate-200 text-[10px] font-black uppercase tracking-wider text-slate-400 dark:border-slate-800">
                                    <th class="px-3 py-3"><button type="button" @click="setSort('judul')" class="inline-flex items-center gap-1.5 hover:text-emerald-700">Kegiatan <i class="fa-solid" :class="sortIcon('judul')"></i></button></th>
                                    <th class="px-3 py-3">Jenjang / Kelas</th>
                                    <th class="px-3 py-3">Penanggung Jawab</th>
                                    <th class="px-3 py-3"><button type="button" @click="setSort('tanggal')" class="inline-flex items-center gap-1.5 hover:text-emerald-700">Jadwal <i class="fa-solid" :class="sortIcon('tanggal')"></i></button></th>
                                    <th class="px-3 py-3">Lokasi</th>
                                    <th class="px-3 py-3">Status</th>
                                    <th class="px-3 py-3">Kehadiran Guru</th>
                                    <th class="px-3 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                <template x-if="kegiatanTampil.length === 0">
                                    <tr>
                                        <td colspan="8" class="px-3 py-14 text-center">
                                            <div class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-slate-100 text-slate-400 dark:bg-slate-800"><i class="fa-regular fa-calendar-xmark text-xl"></i></div>
                                            <p class="mt-3 text-sm font-black text-slate-700 dark:text-slate-200">Belum ada kegiatan untuk filter ini</p>
                                            <p class="mt-1 text-[11px] font-medium text-slate-400">Coba ubah filter atau tambahkan kegiatan baru.</p>
                                        </td>
                                    </tr>
                                </template>
                                <template x-for="item in kegiatanTampil" :key="item.id">
                                    <tr class="transition hover:bg-slate-50/80 dark:hover:bg-slate-800/40">
                                        <td class="px-3 py-3">
                                            <div class="flex items-start gap-3">
                                                <span class="mt-0.5 grid h-9 w-9 shrink-0 place-items-center rounded-xl text-sm" :class="warnaJenis(item.jenis)"><i class="fa-solid" :class="iconJenis(item.jenis)"></i></span>
                                                <div class="min-w-0">
                                                    <p class="font-black text-slate-800 dark:text-slate-100" x-text="item.judul"></p>
                                                    <p class="mt-0.5 text-[10px] font-semibold text-slate-400" x-text="item.kategori"></p>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-3 py-3">
                                            <p class="font-bold text-slate-700 dark:text-slate-200" x-text="item.jenjang_label"></p>
                                            <p class="mt-0.5 text-[10px] font-semibold text-slate-400" x-text="item.kelas_label"></p>
                                        </td>
                                        <td class="px-3 py-3">
                                            <div class="flex items-center gap-2.5">
                                                <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-emerald-100 text-[10px] font-black text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300" x-text="inisial(item.penanggung_jawab_nama)"></span>
                                                <span class="font-semibold text-slate-700 dark:text-slate-200" x-text="item.penanggung_jawab_nama"></span>
                                            </div>
                                        </td>
                                        <td class="px-3 py-3 whitespace-nowrap">
                                            <p class="flex items-center gap-1.5 font-semibold text-slate-700 dark:text-slate-200"><i class="fa-regular fa-calendar text-[10px] text-slate-400"></i><span x-text="item.tanggal_label"></span></p>
                                            <p class="mt-0.5 text-[10px] font-semibold text-slate-400" x-text="item.jam_label"></p>
                                        </td>
                                        <td class="px-3 py-3">
                                            <p class="flex items-center gap-1.5 font-medium text-slate-600 dark:text-slate-300"><i class="fa-solid fa-location-dot text-[10px] text-slate-400"></i><span x-text="item.lokasi || '-'"></span></p>
                                        </td>
                                        <td class="px-3 py-3">
                                            <span class="inline-flex items-center rounded-full px-2.5 py-1 text-[10px] font-black ring-1 ring-inset" :class="badgeStatus(item.status)" x-text="item.status_label"></span>
                                        </td>
                                        <td class="px-3 py-3">
                                            <template x-if="!item.wajib_absensi_guru"><span class="text-xs font-semibold text-slate-400">-</span></template>
                                            <template x-if="item.wajib_absensi_guru && item.absensi_status">
                                                <span class="inline-flex items-center rounded-full px-2.5 py-1 text-[10px] font-black ring-1 ring-inset" :class="badgeAbsensi(item.absensi_status)" x-text="labelAbsensi(item.absensi_status)"></span>
                                            </template>
                                            <template x-if="item.wajib_absensi_guru && !item.absensi_status">
                                                <span class="inline-flex items-center rounded-full border border-dashed border-slate-300 px-2.5 py-1 text-[10px] font-black text-slate-400 dark:border-slate-600">Belum Diabsen</span>
                                            </template>
                                        </td>
                                        <td class="px-3 py-3">
                                            <div class="flex items-center justify-end gap-1.5">
                                                <button type="button" @click="bukaDetail(item)" class="grid h-8 w-8 place-items-center rounded-lg border border-slate-200 text-slate-500 transition hover:border-emerald-200 hover:bg-emerald-50 hover:text-emerald-700 dark:border-slate-700 dark:text-slate-400" title="Lihat detail"><i class="fa-regular fa-eye text-[11px]"></i></button>
                                                @if ($bolehUbah)
                                                <a :href="`{{ url('/admin/akademik/kegiatan-kelas') }}/${item.id}/edit`" class="grid h-8 w-8 place-items-center rounded-lg border border-slate-200 text-slate-500 transition hover:border-emerald-200 hover:bg-emerald-50 hover:text-emerald-700 dark:border-slate-700 dark:text-slate-400" title="Edit"><i class="fa-solid fa-pen text-[11px]"></i></a>
                                                <button type="button" x-show="item.wajib_absensi_guru && !item.absensi_status && !item.is_dibatalkan" @click="bukaAbsensi(item)" class="inline-flex h-8 items-center gap-1.5 rounded-lg bg-emerald-600 px-2.5 text-[10px] font-black text-white transition hover:bg-emerald-700" title="Absen Guru">
                                                    <i class="fa-solid fa-user-check text-[10px]"></i><span class="hidden sm:inline">Absen Guru</span>
                                                </button>
                                                <div class="relative" x-data="{open:false}">
                                                    <button type="button" @click="open=!open" @click.outside="open=false" class="grid h-8 w-8 place-items-center rounded-lg border border-slate-200 text-slate-500 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-400" title="Aksi lainnya"><i class="fa-solid fa-ellipsis-vertical text-[11px]"></i></button>
                                                    <div x-show="open" x-cloak x-transition class="absolute right-0 z-20 mt-1 w-44 rounded-xl border border-slate-200 bg-white p-1 shadow-lg dark:border-slate-700 dark:bg-slate-900">
                                                        <form method="POST" :action="`{{ url('/admin/akademik/kegiatan-kelas') }}/${item.id}/duplikat`">@csrf
                                                            <button type="submit" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-[11px] font-semibold text-slate-700 hover:bg-slate-50 dark:text-slate-200 dark:hover:bg-slate-800"><i class="fa-regular fa-copy w-3.5"></i> Duplikat</button>
                                                        </form>
                                                        <form method="POST" :action="`{{ url('/admin/akademik/kegiatan-kelas') }}/${item.id}/batalkan`" x-show="!item.is_dibatalkan" onsubmit="return confirm('Batalkan kegiatan ini? Status akan menjadi Dibatalkan.')">@csrf
                                                            <button type="submit" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-[11px] font-semibold text-amber-700 hover:bg-amber-50 dark:text-amber-300 dark:hover:bg-amber-500/10"><i class="fa-solid fa-ban w-3.5"></i> Batalkan Kegiatan</button>
                                                        </form>
                                                        <form method="POST" :action="`{{ url('/admin/akademik/kegiatan-kelas') }}/${item.id}`" x-show="!item.ada_absensi" onsubmit="return confirm('Hapus kegiatan ini? Tindakan tidak dapat dibatalkan.')">@csrf @method('DELETE')
                                                            <button type="submit" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-[11px] font-semibold text-rose-600 hover:bg-rose-50 dark:text-rose-300 dark:hover:bg-rose-500/10"><i class="fa-regular fa-trash-can w-3.5"></i> Hapus</button>
                                                        </form>
                                                        <p x-show="item.ada_absensi" class="px-3 py-2 text-[10px] font-medium text-slate-400">Kegiatan yang sudah ada absensinya tidak bisa dihapus.</p>
                                                    </div>
                                                </div>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>

                    {{-- FOOTER TABEL --}}
                    <div class="mt-4 flex flex-col gap-3 border-t border-slate-100 pt-4 dark:border-slate-800 sm:flex-row sm:items-center sm:justify-between">
                        <p class="text-[11px] font-semibold text-slate-500">
                            Menampilkan <span class="font-black text-slate-700 dark:text-slate-200" x-text="kegiatanDari"></span> - <span class="font-black text-slate-700 dark:text-slate-200" x-text="kegiatanSampai"></span> dari <span class="font-black text-slate-700 dark:text-slate-200" x-text="kegiatanTersaring.length"></span> kegiatan
                        </p>
                        <div class="flex items-center gap-1.5">
                            <button type="button" @click="if(pageKegiatan>1) pageKegiatan--" :disabled="pageKegiatan<=1" class="grid h-9 w-9 place-items-center rounded-lg border border-slate-200 text-slate-500 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-slate-700"><i class="fa-solid fa-chevron-left text-[10px]"></i></button>
                            <template x-for="p in totalHalamanKegiatan" :key="'pg-'+p">
                                <button type="button" @click="pageKegiatan=p" class="grid h-9 w-9 place-items-center rounded-lg text-[11px] font-black transition" :class="p===pageKegiatan ? 'bg-emerald-600 text-white shadow-sm' : 'border border-slate-200 text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300'" x-text="p"></button>
                            </template>
                            <button type="button" @click="if(pageKegiatan<totalHalamanKegiatan) pageKegiatan++" :disabled="pageKegiatan>=totalHalamanKegiatan" class="grid h-9 w-9 place-items-center rounded-lg border border-slate-200 text-slate-500 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-slate-700"><i class="fa-solid fa-chevron-right text-[10px]"></i></button>
                        </div>
                    </div>
                </div>
                {{-- TAB ABSENSI --}}
                <div x-show="tab==='absensi'" x-cloak class="space-y-4 p-4 sm:p-5">
                    <div class="grid grid-cols-2 gap-2 sm:grid-cols-3 xl:grid-cols-6">
                        <div class="rounded-xl border border-emerald-100 bg-emerald-50/70 px-3 py-2.5 dark:border-emerald-500/20 dark:bg-emerald-500/10"><p class="text-[10px] font-black uppercase tracking-wider text-emerald-700/70 dark:text-emerald-300">Hadir</p><p class="mt-1 text-lg font-black text-emerald-700 dark:text-emerald-300" x-text="ringkasanAbsensi.hadir"></p></div>
                        <div class="rounded-xl border border-amber-100 bg-amber-50/70 px-3 py-2.5 dark:border-amber-500/20 dark:bg-amber-500/10"><p class="text-[10px] font-black uppercase tracking-wider text-amber-700/70 dark:text-amber-300">Terlambat</p><p class="mt-1 text-lg font-black text-amber-700 dark:text-amber-300" x-text="ringkasanAbsensi.terlambat"></p></div>
                        <div class="rounded-xl border border-blue-100 bg-blue-50/70 px-3 py-2.5 dark:border-blue-500/20 dark:bg-blue-500/10"><p class="text-[10px] font-black uppercase tracking-wider text-blue-700/70 dark:text-blue-300">Izin</p><p class="mt-1 text-lg font-black text-blue-700 dark:text-blue-300" x-text="ringkasanAbsensi.izin"></p></div>
                        <div class="rounded-xl border border-sky-100 bg-sky-50/70 px-3 py-2.5 dark:border-sky-500/20 dark:bg-sky-500/10"><p class="text-[10px] font-black uppercase tracking-wider text-sky-700/70 dark:text-sky-300">Sakit</p><p class="mt-1 text-lg font-black text-sky-700 dark:text-sky-300" x-text="ringkasanAbsensi.sakit"></p></div>
                        <div class="rounded-xl border border-rose-100 bg-rose-50/70 px-3 py-2.5 dark:border-rose-500/20 dark:bg-rose-500/10"><p class="text-[10px] font-black uppercase tracking-wider text-rose-700/70 dark:text-rose-300">Alpa</p><p class="mt-1 text-lg font-black text-rose-700 dark:text-rose-300" x-text="ringkasanAbsensi.alpa"></p></div>
                        <div class="rounded-xl border border-violet-100 bg-violet-50/70 px-3 py-2.5 dark:border-violet-500/20 dark:bg-violet-500/10"><p class="text-[10px] font-black uppercase tracking-wider text-violet-700/70 dark:text-violet-300">Digantikan</p><p class="mt-1 text-lg font-black text-violet-700 dark:text-violet-300" x-text="ringkasanAbsensi.digantikan"></p></div>
                    </div>

                    <div class="rounded-2xl border border-slate-200/80 bg-slate-50/60 p-4 dark:border-slate-800 dark:bg-slate-950/30">
                        <div class="grid grid-cols-1 gap-3 md:grid-cols-12 md:items-end">
                            <div class="md:col-span-2"><label class="{{ $labelCls }}">Dari tanggal</label><input type="date" x-model="absenDari" @change="pageAbsensi=1" class="{{ $inputCls }}"></div>
                            <div class="md:col-span-2"><label class="{{ $labelCls }}">Sampai tanggal</label><input type="date" x-model="absenSampai" @change="pageAbsensi=1" class="{{ $inputCls }}"></div>
                            <div class="md:col-span-2"><label class="{{ $labelCls }}">Guru</label><select x-model="absenGuru" @change="pageAbsensi=1" class="{{ $inputCls }}"><option value="">Semua guru</option><template x-for="g in guruOptions" :key="g.id"><option :value="g.id" x-text="g.nama"></option></template></select></div>
                            <div class="md:col-span-2"><label class="{{ $labelCls }}">Jenjang</label><select x-model="absenJenjang" @change="pageAbsensi=1" @disabled($jenjangAdmin) class="{{ $inputCls }}">@unless($jenjangAdmin)<option value="">Semua jenjang</option>@endunless @foreach($daftarJenjang as $j)<option value="{{ $j['slug'] }}">{{ $j['kode'] }}</option>@endforeach</select></div>
                            <div class="md:col-span-2"><label class="{{ $labelCls }}">Status kehadiran</label><select x-model="absenStatus" @change="pageAbsensi=1" class="{{ $inputCls }}"><option value="">Semua status</option><option value="hadir">Hadir</option><option value="terlambat">Terlambat</option><option value="izin">Izin</option><option value="sakit">Sakit</option><option value="alpa">Alpa</option><option value="digantikan">Digantikan</option></select></div>
                            <div class="md:col-span-2 flex gap-2">
                                <a :href="eksporUrl()" class="inline-flex h-11 w-full items-center justify-center gap-2 rounded-xl border border-emerald-200 bg-white px-3 text-[11px] font-black text-emerald-700 transition hover:bg-emerald-50 dark:border-emerald-500/30 dark:bg-slate-900 dark:text-emerald-300">
                                    <i class="fa-solid fa-file-export"></i> Ekspor Rekap
                                </a>
                            </div>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full text-left text-xs">
                            <thead>
                                <tr class="border-b border-slate-200 text-[10px] font-black uppercase tracking-wider text-slate-400 dark:border-slate-800">
                                    <th class="px-3 py-3">Guru</th>
                                    <th class="px-3 py-3">Kegiatan / Mata Pelajaran</th>
                                    <th class="px-3 py-3">Kelas</th>
                                    <th class="px-3 py-3">Tanggal & Jam Jadwal</th>
                                    <th class="px-3 py-3">Jam Masuk</th>
                                    <th class="px-3 py-3">Jam Selesai</th>
                                    <th class="px-3 py-3">Status Kehadiran</th>
                                    <th class="px-3 py-3">Catatan</th>
                                    <th class="px-3 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                <template x-if="absensiTampil.length === 0">
                                    <tr><td colspan="9" class="px-3 py-12 text-center text-sm font-semibold text-slate-400">Belum ada data absensi untuk filter ini.</td></tr>
                                </template>
                                <template x-for="row in absensiTampil" :key="row.id">
                                    <tr class="transition hover:bg-slate-50/80 dark:hover:bg-slate-800/40">
                                        <td class="px-3 py-3">
                                            <div class="flex items-center gap-2.5">
                                                <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-sky-100 text-[10px] font-black text-sky-700 dark:bg-sky-500/15 dark:text-sky-300" x-text="inisial(row.guru_nama)"></span>
                                                <span class="font-semibold text-slate-700 dark:text-slate-200" x-text="row.guru_nama"></span>
                                            </div>
                                        </td>
                                        <td class="px-3 py-3"><p class="font-bold text-slate-800 dark:text-slate-100" x-text="row.kegiatan_judul"></p><p class="mt-0.5 text-[10px] font-semibold text-slate-400" x-text="row.kategori"></p></td>
                                        <td class="px-3 py-3"><p class="font-semibold text-slate-700 dark:text-slate-200" x-text="row.kelas_label"></p><p class="mt-0.5 text-[10px] text-slate-400" x-text="row.jenjang_label"></p></td>
                                        <td class="px-3 py-3 whitespace-nowrap"><p class="font-semibold text-slate-700 dark:text-slate-200" x-text="row.tanggal_label"></p><p class="mt-0.5 text-[10px] text-slate-400" x-text="row.jam_jadwal"></p></td>
                                        <td class="px-3 py-3 font-semibold text-slate-600 dark:text-slate-300" x-text="row.jam_masuk || '-' "></td>
                                        <td class="px-3 py-3 font-semibold text-slate-600 dark:text-slate-300" x-text="row.jam_selesai || '-' "></td>
                                        <td class="px-3 py-3"><span class="inline-flex items-center rounded-full px-2.5 py-1 text-[10px] font-black ring-1 ring-inset" :class="badgeAbsensi(row.status)" x-text="labelAbsensi(row.status)"></span></td>
                                        <td class="px-3 py-3 max-w-[180px] truncate text-slate-500" :title="row.catatan" x-text="row.catatan || '-' "></td>
                                        <td class="px-3 py-3">
                                            <div class="flex items-center justify-end gap-1.5">
                                                @if ($bolehUbah)
                                                <button type="button" @click="const k = semua.find(x=>x.id===row.kegiatan_id); if(k) bukaAbsensi(k, row)" class="inline-flex h-8 items-center gap-1.5 rounded-lg border border-slate-200 px-2.5 text-[10px] font-black text-slate-600 transition hover:border-emerald-200 hover:bg-emerald-50 hover:text-emerald-700 dark:border-slate-700 dark:text-slate-300">Ubah</button>
                                                @endif
                                                <button type="button" @click="bukaRiwayat(row)" class="inline-flex h-8 items-center gap-1.5 rounded-lg border border-slate-200 px-2.5 text-[10px] font-black text-slate-600 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300">Riwayat</button>
                                            </div>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>

                    {{-- REKAP BULANAN --}}
                    <div class="rounded-2xl border border-slate-200/80 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <h3 class="text-sm font-black text-slate-900 dark:text-white">Rekap Bulanan per Guru</h3>
                                <p class="mt-0.5 text-[11px] font-medium text-slate-400">Persentase kehadiran efektif (hadir, terlambat, digantikan) bulan ini.</p>
                            </div>
                        </div>
                        <div class="mt-4 space-y-3">
                            <template x-if="rekapBulanan.length === 0">
                                <p class="text-[11px] font-medium text-slate-400">Belum ada data guru.</p>
                            </template>
                            <template x-for="r in rekapBulanan" :key="r.guru_id">
                                <div class="grid grid-cols-12 items-center gap-3">
                                    <div class="col-span-12 sm:col-span-3">
                                        <p class="truncate text-[11px] font-bold text-slate-700 dark:text-slate-200" x-text="r.nama"></p>
                                        <p class="text-[10px] text-slate-400" x-text="r.total + ' catatan bulan ini'"></p>
                                    </div>
                                    <div class="col-span-9 sm:col-span-7">
                                        <div class="h-2.5 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                                            <div class="h-full rounded-full bg-emerald-500 transition-all" :style="'width:' + r.persen + '%'"></div>
                                        </div>
                                    </div>
                                    <div class="col-span-3 sm:col-span-2 text-right">
                                        <span class="text-[11px] font-black text-slate-700 dark:text-slate-200" x-text="r.persen + '%'"></span>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
            </section>
        {{-- MODAL DETAIL --}}
        <div x-show="modalDetail" x-cloak class="fixed inset-0 z-[70] flex items-center justify-center p-4" aria-modal="true" role="dialog">
            <div class="absolute inset-0 bg-slate-900/50" @click="modalDetail=false"></div>
            <div x-transition class="relative w-full max-w-2xl overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4 dark:border-slate-800">
                    <div>
                        <p class="text-[10px] font-black uppercase tracking-wider text-emerald-600">Detail Kegiatan</p>
                        <h3 class="mt-0.5 text-base font-black text-slate-900 dark:text-white" x-text="detailItem?.judul || '-' "></h3>
                    </div>
                    <button type="button" @click="modalDetail=false" class="grid h-9 w-9 place-items-center rounded-xl text-slate-400 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800"><i class="fa-solid fa-xmark"></i></button>
                </div>
                <div class="space-y-4 px-5 py-5 text-xs">
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div class="rounded-xl bg-slate-50 p-3 dark:bg-slate-800/60"><p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Jenis / Kategori</p><p class="mt-1 font-semibold text-slate-800 dark:text-slate-100" x-text="detailItem?.kategori || '-' "></p></div>
                        <div class="rounded-xl bg-slate-50 p-3 dark:bg-slate-800/60"><p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Jenjang / Kelas</p><p class="mt-1 font-semibold text-slate-800 dark:text-slate-100" x-text="(detailItem?.jenjang_label || '-') + ' / ' + (detailItem?.kelas_label || '-')"></p></div>
                        <div class="rounded-xl bg-slate-50 p-3 dark:bg-slate-800/60"><p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Penanggung Jawab</p><p class="mt-1 font-semibold text-slate-800 dark:text-slate-100" x-text="detailItem?.penanggung_jawab_nama || '-' "></p></div>
                        <div class="rounded-xl bg-slate-50 p-3 dark:bg-slate-800/60"><p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Jadwal</p><p class="mt-1 font-semibold text-slate-800 dark:text-slate-100" x-text="(detailItem?.tanggal_label || '-') + ' • ' + (detailItem?.jam_label || '-')"></p></div>
                        <div class="rounded-xl bg-slate-50 p-3 dark:bg-slate-800/60"><p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Lokasi</p><p class="mt-1 font-semibold text-slate-800 dark:text-slate-100" x-text="detailItem?.lokasi || '-' "></p></div>
                        <div class="rounded-xl bg-slate-50 p-3 dark:bg-slate-800/60"><p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Status</p><p class="mt-1"><span class="inline-flex rounded-full px-2.5 py-1 text-[10px] font-black ring-1 ring-inset" :class="badgeStatus(detailItem?.status)" x-text="detailItem?.status_label || '-' "></span></p></div>
                    </div>
                    <div class="rounded-xl bg-slate-50 p-3 dark:bg-slate-800/60"><p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Deskripsi</p><p class="mt-1 whitespace-pre-line font-medium text-slate-700 dark:text-slate-200" x-text="detailItem?.deskripsi || 'Tidak ada deskripsi.'"></p></div>
                </div>
            </div>
        </div>

        {{-- MODAL ABSENSI --}}
        <div x-show="modalAbsensi" x-cloak class="fixed inset-0 z-[70] flex items-center justify-center p-4" aria-modal="true" role="dialog">
            <div class="absolute inset-0 bg-slate-900/50" @click="tutupAbsensi()"></div>
            <div x-transition class="relative w-full max-w-2xl overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-start justify-between gap-4 bg-gradient-to-r from-emerald-800 to-emerald-600 px-5 py-4 text-white">
                    <div>
                        <p class="text-[10px] font-black uppercase tracking-[0.18em] text-emerald-100/80">Kehadiran Guru</p>
                        <h3 class="mt-1 text-lg font-black">Absensi Guru Mengajar</h3>
                        <p class="mt-0.5 text-[11px] text-emerald-100/80">Catat kehadiran guru untuk kegiatan kelas.</p>
                    </div>
                    <button type="button" @click="tutupAbsensi()" class="grid h-9 w-9 place-items-center rounded-xl bg-white/10 text-white hover:bg-white/20"><i class="fa-solid fa-xmark"></i></button>
                </div>
                <form method="POST" :action="`{{ url('/admin/akademik/kegiatan-kelas') }}/${formAbsensi.kegiatan_id}/absensi`" enctype="multipart/form-data" @submit="submitAbsensi($event)">
                    @csrf
                    <input type="hidden" name="_form" value="absensi">
                    <input type="hidden" name="kegiatan_id" :value="formAbsensi.kegiatan_id">
                    <div class="max-h-[70vh] space-y-4 overflow-y-auto px-5 py-5">
                        <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4 dark:border-slate-800 dark:bg-slate-800/40">
                            <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Info Kegiatan</p>
                            <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div><p class="text-[10px] font-bold text-slate-400">Nama kegiatan</p><p class="mt-0.5 text-xs font-semibold text-slate-800 dark:text-slate-100" x-text="absensiTarget?.judul || '-' "></p></div>
                                <div><p class="text-[10px] font-bold text-slate-400">Kelas</p><p class="mt-0.5 text-xs font-semibold text-slate-800 dark:text-slate-100" x-text="(absensiTarget?.jenjang_label || '-') + ' / ' + (absensiTarget?.kelas_label || '-')"></p></div>
                                <div><p class="text-[10px] font-bold text-slate-400">Tanggal</p><p class="mt-0.5 text-xs font-semibold text-slate-800 dark:text-slate-100" x-text="absensiTarget?.tanggal_label || '-' "></p></div>
                                <div><p class="text-[10px] font-bold text-slate-400">Jam jadwal / Lokasi</p><p class="mt-0.5 text-xs font-semibold text-slate-800 dark:text-slate-100" x-text="(absensiTarget?.jam_label || '-') + ' • ' + (absensiTarget?.lokasi || '-')"></p></div>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label class="{{ $labelCls }}">Guru</label>
                                <select name="guru_id" x-model="formAbsensi.guru_id" required class="{{ $inputCls }}">
                                    <option value="">Pilih guru</option>
                                    <template x-for="g in guruOptions" :key="g.id"><option :value="g.id" x-text="g.nama"></option></template>
                                </select>
                            </div>
                            <div>
                                <label class="{{ $labelCls }}">Status kehadiran</label>
                                <select name="status" x-model="formAbsensi.status" @change="onStatusAbsensiChange()" required class="{{ $inputCls }}">
                                    <option value="hadir">Hadir</option>
                                    <option value="terlambat">Terlambat</option>
                                    <option value="izin">Izin</option>
                                    <option value="sakit">Sakit</option>
                                    <option value="alpa">Alpa</option>
                                    <option value="digantikan">Digantikan</option>
                                </select>
                            </div>
                            <div>
                                <label class="{{ $labelCls }}">Jam masuk</label>
                                <input type="time" name="jam_masuk" x-model="formAbsensi.jam_masuk" class="{{ $inputCls }}">
                            </div>
                            <div>
                                <label class="{{ $labelCls }}">Jam selesai</label>
                                <input type="time" name="jam_selesai" x-model="formAbsensi.jam_selesai" class="{{ $inputCls }}">
                            </div>
                        </div>

                        <div x-show="formAbsensi.status === 'terlambat'" class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-[11px] font-semibold text-amber-800">
                            Keterlambatan: <span class="font-black" x-text="(menitTerlambatHitung ?? 0) + ' menit'"></span> dari jadwal mulai.
                        </div>

                        <div x-show="formAbsensi.status === 'digantikan'">
                            <label class="{{ $labelCls }}">Guru Pengganti <span class="text-rose-500">*</span></label>
                            <select name="guru_pengganti_id" x-model="formAbsensi.guru_pengganti_id" :required="formAbsensi.status === 'digantikan'" class="{{ $inputCls }}">
                                <option value="">Pilih guru pengganti</option>
                                <template x-for="g in guruOptions.filter(x => String(x.id) !== String(formAbsensi.guru_id))" :key="'gp-'+g.id"><option :value="g.id" x-text="g.nama"></option></template>
                            </select>
                        </div>

                        <div x-show="formAbsensi.status === 'izin' || formAbsensi.status === 'sakit'">
                            <label class="{{ $labelCls }}">Bukti (opsional, PDF/JPG/PNG maks 2MB)</label>
                            <input type="file" name="bukti" accept=".pdf,.jpg,.jpeg,.png" class="block w-full text-[11px] text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-emerald-50 file:px-3 file:py-2 file:text-[11px] file:font-bold file:text-emerald-700 hover:file:bg-emerald-100">
                        </div>

                        <div>
                            <label class="{{ $labelCls }}">Catatan</label>
                            <textarea name="catatan" x-model="formAbsensi.catatan" rows="3" placeholder="Catatan tambahan (opsional)" class="{{ $inputCls }}"></textarea>
                        </div>
                    </div>
                    <div class="flex flex-col gap-3 border-t border-slate-200 bg-slate-50 px-5 py-4 dark:border-slate-800 dark:bg-slate-900/60 sm:flex-row sm:items-center sm:justify-between">
                        <p class="flex items-center gap-2 text-[10px] font-medium text-slate-400"><i class="fa-solid fa-circle-info text-emerald-500"></i> Perubahan absensi tercatat dalam riwayat aktivitas.</p>
                        <div class="flex items-center gap-2">
                            <button type="button" @click="tutupAbsensi()" class="inline-flex h-10 items-center justify-center rounded-xl border border-slate-200 bg-white px-4 text-[11px] font-black text-slate-600 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">Batal</button>
                            <button type="submit" :disabled="menyimpanAbsensi" class="inline-flex h-10 items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 text-[11px] font-black text-white transition hover:bg-emerald-700 disabled:opacity-60">
                                <i class="fa-solid" :class="menyimpanAbsensi ? 'fa-spinner fa-spin' : 'fa-floppy-disk'"></i>
                                <span x-text="menyimpanAbsensi ? 'Menyimpan...' : 'Simpan Absensi'"></span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        {{-- MODAL TAMBAH/EDIT KEGIATAN --}}
        <div x-show="modalKegiatan" x-cloak class="fixed inset-0 z-[70] flex items-center justify-center p-4" aria-modal="true" role="dialog">
            <div class="absolute inset-0 bg-slate-900/50" @click="tutupKegiatan()"></div>
            <div x-transition class="relative w-full max-w-3xl overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-start justify-between gap-4 bg-gradient-to-r from-emerald-800 to-emerald-600 px-5 py-4 text-white">
                    <div>
                        <p class="text-[10px] font-black uppercase tracking-[0.18em] text-emerald-100/80" x-text="modeKegiatan==='edit' ? 'Perbarui Kegiatan' : 'Kegiatan Baru'"></p>
                        <h3 class="mt-1 text-lg font-black" x-text="modeKegiatan==='edit' ? 'Edit Kegiatan Kelas' : 'Tambah Kegiatan Kelas'"></h3>
                        <p class="mt-0.5 text-[11px] text-emerald-100/80">Lengkapi informasi kegiatan agar tampil di jadwal kelas.</p>
                    </div>
                    <button type="button" @click="tutupKegiatan()" class="grid h-9 w-9 place-items-center rounded-xl bg-white/10 text-white hover:bg-white/20"><i class="fa-solid fa-xmark"></i></button>
                </div>
                <form method="POST" :action="modeKegiatan==='edit' ? `{{ url('/admin/akademik/kegiatan-kelas') }}/${form.id}` : sumber.urls.store" @submit="submitKegiatan($event)">
                    @csrf
                    <template x-if="modeKegiatan==='edit'"><input type="hidden" name="_method" value="PUT"></template>
                    <input type="hidden" name="_form" value="kegiatan">
                    <input type="hidden" name="id" :value="form.id">
                    <div class="max-h-[72vh] space-y-4 overflow-y-auto px-5 py-5">
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <label class="{{ $labelCls }}">Nama kegiatan <span class="text-rose-500">*</span></label>
                                <input type="text" name="judul" x-model="form.judul" required maxlength="180" placeholder="Contoh: Ujian Tengah Semester" class="{{ $inputCls }}">
                            </div>
                            <div>
                                <label class="{{ $labelCls }}">Jenis kegiatan <span class="text-rose-500">*</span></label>
                                <select name="jenis" x-model="form.jenis" required class="{{ $inputCls }}">
                                    @foreach($jenisKegiatan as $j)<option value="{{ $j }}">{{ $j }}</option>@endforeach
                                </select>
                            </div>
                            <div>
                                <label class="{{ $labelCls }}">Tahun ajaran <span class="text-rose-500">*</span></label>
                                <select name="tahun_ajaran" x-model="form.tahun_ajaran" required class="{{ $inputCls }}">
                                    @foreach($tahunPilihan as $tahun)<option value="{{ $tahun }}">{{ $tahun }}</option>@endforeach
                                </select>
                            </div>
                        </div>

                        <div class="rounded-2xl border border-slate-200 p-4 dark:border-slate-800">
                            <div class="flex items-center justify-between gap-3">
                                <div>
                                    <p class="text-[11px] font-black text-slate-700 dark:text-slate-200">Target Jenjang & Kelas</p>
                                    <p class="mt-0.5 text-[10px] text-slate-400">Pilih jenjang/kelas yang mengikuti kegiatan ini.</p>
                                </div>
                                <label class="inline-flex items-center gap-2 text-[11px] font-bold text-slate-700 dark:text-slate-200">
                                    <input type="checkbox" name="semua_kelas" value="1" x-model="form.semua_kelas" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                                    Semua Kelas
                                </label>
                            </div>
                            <div x-show="!form.semua_kelas" class="mt-3 space-y-3">
                                <div>
                                    <label class="{{ $labelCls }}">Jenjang</label>
                                    <div class="flex flex-wrap gap-2">
                                        @foreach($daftarJenjang as $j)
                                            <label class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2 text-[11px] font-semibold text-slate-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">
                                                <input type="checkbox" name="target_jenjang[]" value="{{ $j['slug'] }}" x-model="form.target_jenjang" @if($jenjangAdmin) disabled @endif class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                                                {{ $j['kode'] }}
                                            </label>
                                        @endforeach
                                    </div>
                                    @if($jenjangAdmin)
                                        <p class="mt-1.5 text-[10px] font-medium text-slate-400">Jenjang dikunci sesuai akun Admin Jenjang Anda.</p>
                                    @endif
                                </div>
                                <div>
                                    <label class="{{ $labelCls }}">Kelas (pilih satu/lebih, atau kosongkan untuk semua kelas di jenjang terpilih)</label>
                                    <div class="grid max-h-40 grid-cols-2 gap-2 overflow-y-auto rounded-xl border border-slate-200 bg-slate-50/60 p-3 dark:border-slate-800 dark:bg-slate-950/30 sm:grid-cols-3">
                                        <template x-if="kelasFormOptions.length === 0">
                                            <p class="col-span-full text-[11px] font-medium text-slate-400">Pilih jenjang terlebih dahulu.</p>
                                        </template>
                                        <template x-for="k in kelasFormOptions" :key="'fk-'+k.id">
                                            <label class="inline-flex items-center gap-2 text-[11px] font-semibold text-slate-700 dark:text-slate-200">
                                                <input type="checkbox" name="target_kelas[]" :value="k.jenjang + '|' + k.id + '|' + k.nama" x-model="form.target_kelas" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                                                <span x-text="k.nama"></span>
                                            </label>
                                        </template>
                                    </div>
                                </div>
                            </div>
                            <div x-show="form.semua_kelas" class="mt-3 rounded-xl bg-emerald-50 px-3 py-2.5 text-[11px] font-semibold text-emerald-800 dark:bg-emerald-500/10 dark:text-emerald-300">
                                Kegiatan ini akan berlaku untuk semua jenjang dan semua kelas.
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label class="{{ $labelCls }}">Mata pelajaran / kategori</label>
                                <select name="mata_pelajaran_id" x-model="form.mata_pelajaran_id" class="{{ $inputCls }}">
                                    <option value="">Pilih mata pelajaran (opsional)</option>
                                    <template x-for="m in mapelOptions" :key="m.id"><option :value="m.id" x-text="m.nama"></option></template>
                                </select>
                            </div>
                            <div>
                                <label class="{{ $labelCls }}">Label kategori (jika bukan mapel)</label>
                                <input type="text" name="kategori_label" x-model="form.kategori_label" maxlength="120" placeholder="Contoh: Asrama / Umum" class="{{ $inputCls }}">
                            </div>
                            <div>
                                <label class="{{ $labelCls }}">Penanggung jawab (guru)</label>
                                <select name="penanggung_jawab_guru_id" x-model="form.penanggung_jawab_guru_id" class="{{ $inputCls }}">
                                    <option value="">Pilih guru (opsional)</option>
                                    <template x-for="g in guruOptions" :key="'pj-'+g.id"><option :value="g.id" x-text="g.nama"></option></template>
                                </select>
                            </div>
                            <div>
                                <label class="{{ $labelCls }}">Nama penanggung jawab / tim</label>
                                <input type="text" name="penanggung_jawab_nama" x-model="form.penanggung_jawab_nama" maxlength="150" placeholder="Isi jika tim atau bukan dari daftar guru" class="{{ $inputCls }}">
                            </div>
                            <div>
                                <label class="{{ $labelCls }}">Tanggal <span class="text-rose-500">*</span></label>
                                <input type="date" name="tanggal" x-model="form.tanggal" required class="{{ $inputCls }}">
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="{{ $labelCls }}">Jam mulai <span class="text-rose-500">*</span></label>
                                    <input type="time" name="jam_mulai" x-model="form.jam_mulai" required class="{{ $inputCls }}">
                                </div>
                                <div>
                                    <label class="{{ $labelCls }}">Jam selesai <span class="text-rose-500">*</span></label>
                                    <input type="time" name="jam_selesai" x-model="form.jam_selesai" required class="{{ $inputCls }}">
                                </div>
                            </div>
                            <div>
                                <label class="{{ $labelCls }}">Lokasi</label>
                                <input type="text" name="lokasi" x-model="form.lokasi" maxlength="150" placeholder="Contoh: Aula / Ruang 8A" class="{{ $inputCls }}">
                            </div>
                            <div class="flex items-end">
                                <label class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-3 text-[11px] font-bold text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                    <input type="checkbox" name="wajib_absensi_guru" value="1" x-model="form.wajib_absensi_guru" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                                    Wajib absensi guru
                                </label>
                            </div>
                            <div class="sm:col-span-2">
                                <label class="{{ $labelCls }}">Deskripsi</label>
                                <textarea name="deskripsi" x-model="form.deskripsi" rows="3" placeholder="Catatan tambahan kegiatan (opsional)" class="{{ $inputCls }}"></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="flex flex-col-reverse gap-2 border-t border-slate-200 bg-slate-50 px-5 py-4 dark:border-slate-800 dark:bg-slate-900/60 sm:flex-row sm:justify-end">
                        <button type="button" @click="tutupKegiatan()" class="inline-flex h-10 items-center justify-center rounded-xl border border-slate-200 bg-white px-4 text-[11px] font-black text-slate-600 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">Batal</button>
                        <button type="submit" :disabled="menyimpan" class="inline-flex h-10 items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 text-[11px] font-black text-white transition hover:bg-emerald-700 disabled:opacity-60">
                            <i class="fa-solid" :class="menyimpan ? 'fa-spinner fa-spin' : 'fa-floppy-disk'"></i>
                            <span x-text="menyimpan ? 'Menyimpan...' : (modeKegiatan==='edit' ? 'Simpan Perubahan' : 'Simpan Kegiatan')"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- MODAL RIWAYAT ABSENSI --}}
        <div x-show="modalRiwayat" x-cloak class="fixed inset-0 z-[70] flex items-center justify-center p-4" aria-modal="true" role="dialog">
            <div class="absolute inset-0 bg-slate-900/50" @click="modalRiwayat=false"></div>
            <div x-transition class="relative w-full max-w-2xl overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4 dark:border-slate-800">
                    <div>
                        <p class="text-[10px] font-black uppercase tracking-wider text-emerald-600">Riwayat Perubahan</p>
                        <h3 class="mt-0.5 text-sm font-black text-slate-900 dark:text-white" x-text="riwayatJudul"></h3>
                    </div>
                    <button type="button" @click="modalRiwayat=false" class="grid h-9 w-9 place-items-center rounded-xl text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800"><i class="fa-solid fa-xmark"></i></button>
                </div>
                <div class="max-h-[65vh] overflow-y-auto px-5 py-4">
                    <div x-show="riwayatLoading" class="py-8 text-center text-[11px] font-semibold text-slate-400"><i class="fa-solid fa-spinner fa-spin mr-2"></i>Memuat riwayat...</div>
                    <div x-show="!riwayatLoading && riwayatRows.length === 0" class="py-8 text-center text-[11px] font-semibold text-slate-400">Belum ada riwayat perubahan.</div>
                    <div class="space-y-3" x-show="!riwayatLoading && riwayatRows.length > 0">
                        <template x-for="(log, idx) in riwayatRows" :key="idx">
                            <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3 dark:border-slate-800 dark:bg-slate-800/40">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <p class="text-[11px] font-black text-slate-700 dark:text-slate-200" x-text="log.user"></p>
                                    <p class="text-[10px] font-semibold text-slate-400" x-text="log.waktu"></p>
                                </div>
                                <p class="mt-1 text-[10px] font-semibold text-slate-500" x-text="log.aksi"></p>
                                <div class="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-2" x-show="log.sebelum || log.sesudah">
                                    <div class="rounded-lg bg-white p-2 text-[10px] dark:bg-slate-900"><p class="font-black text-slate-400">Sebelum</p><pre class="mt-1 whitespace-pre-wrap font-sans text-slate-600 dark:text-slate-300" x-text="log.sebelum ? JSON.stringify(log.sebelum, null, 2) : '-' "></pre></div>
                                    <div class="rounded-lg bg-white p-2 text-[10px] dark:bg-slate-900"><p class="font-black text-emerald-600">Sesudah</p><pre class="mt-1 whitespace-pre-wrap font-sans text-slate-600 dark:text-slate-300" x-text="log.sesudah ? JSON.stringify(log.sesudah, null, 2) : '-' "></pre></div>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </div>

    </div>
@endsection
