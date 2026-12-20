// Restikey Pelaminan - main.js

// 1. Filter galeri berdasarkan kategori
var tombolFilter = document.querySelectorAll('.filter-btn');
var itemGaleri = document.querySelectorAll('.galeri-item');

tombolFilter.forEach(function (tombol) {
    tombol.addEventListener('click', function () {
        var kategori = tombol.getAttribute('data-filter');

        tombolFilter.forEach(function (t) { t.classList.remove('aktif'); });
        tombol.classList.add('aktif');

        itemGaleri.forEach(function (item) {
            var cocok = kategori === 'semua' || item.getAttribute('data-kategori') === kategori;
            item.classList.toggle('sembunyi', !cocok);
        });
    });
});

// 3. Ganti foto utama saat foto kecil diklik (halaman detail layanan)
var fotoUtama = document.getElementById('foto-utama');
var fotoKecil = document.querySelectorAll('.foto-kecil');
fotoKecil.forEach(function (tombol) {
    tombol.addEventListener('click', function () {
        var sumber = tombol.getAttribute('data-foto');
        var gambar = fotoUtama.querySelector('img');
        if (!gambar) {
            gambar = document.createElement('img');
            fotoUtama.innerHTML = '';
            fotoUtama.appendChild(gambar);
        }
        gambar.src = sumber;
        fotoKecil.forEach(function (t) { t.classList.remove('aktif'); });
        tombol.classList.add('aktif');
    });
});

// 4. Sorot chip kategori aktif saat diklik atau di-scroll (halaman layanan)
var chipsKategori = document.querySelectorAll('.ly-chip-baris .ly-chip');
if (chipsKategori.length > 0) {
    var setChipAktif = function (hash) {
        if (!hash) return;
        chipsKategori.forEach(function (chip) {
            chip.classList.toggle('ly-chip-isi', chip.getAttribute('href') === hash);
        });
    };

    if (window.location.hash) {
        setChipAktif(window.location.hash);
    }

    chipsKategori.forEach(function (chip) {
        chip.addEventListener('click', function () {
            setChipAktif(chip.getAttribute('href'));
        });
    });

    var bagianKategori = document.querySelectorAll('.ly-bagian[id]');
    if ('IntersectionObserver' in window && bagianKategori.length > 0) {
        var pengamat = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    setChipAktif('#' + entry.target.id);
                }
            });
        }, { rootMargin: '-30% 0px -55% 0px' });

        bagianKategori.forEach(function (bagian) {
            pengamat.observe(bagian);
        });
    }
}

// 5. Kalender ketersediaan & pratinjau pesan WhatsApp (halaman booking)
var kalenderGrid = document.getElementById('bk-kalender-grid');
if (kalenderGrid) {
    var namaBulan = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    var inputNama = document.getElementById('bk-nama');
    var inputTanggal = document.getElementById('bk-tanggal');
    var inputTanggalIso = document.getElementById('bk-tanggal-iso');
    var cekLayanan = document.querySelectorAll('input[name="layanan[]"]');
    var prevNama = document.querySelector('[data-prev="nama"]');
    var prevLayanan = document.querySelector('[data-prev="layanan"]');
    var prevTanggal = document.querySelector('[data-prev="tanggal"]');
    var linkWa = document.getElementById('bk-link-wa');
    var labelBulan = document.getElementById('bk-bulan-label');
    var btnPrevBulan = document.getElementById('bk-prev-bulan');
    var btnNextBulan = document.getElementById('bk-next-bulan');
    var waNomor = kalenderGrid.getAttribute('data-wa-nomor') || '';
    var tanggalPenuh = [];
    try {
        var penuhAttr = kalenderGrid.getAttribute('data-penuh');
        if (penuhAttr) {
            var parsed = JSON.parse(penuhAttr);
            if (Array.isArray(parsed)) tanggalPenuh = parsed;
        }
    } catch (e) {}

    var hariIni = new Date();
    hariIni.setHours(0, 0, 0, 0);
    var tahunTampil = hariIni.getFullYear();
    var bulanTampil = hariIni.getMonth();
    var tanggalTerpilihIso = inputTanggalIso ? inputTanggalIso.value : '';
    var wadahRincianHarga = document.getElementById('bk-harga-rincian');
    var elTotalHarga = document.getElementById('bk-harga-total');
    var elCatatanHarga = document.getElementById('bk-harga-catatan');
    var selectPelaminan = document.getElementById('bk-pelaminan');
    var selectPaketList = document.querySelectorAll('.bk-paket-select');

    var formatRupiah = function (angka) {
        return 'Rp ' + Math.round(angka).toLocaleString('id-ID');
    };

    var hitungLayananTerpilih = function () {
        var daftar = [];
        var total = 0;
        var adaKonsultasi = false;

        cekLayanan.forEach(function (cb) {
            var slug = cb.value;
            var bungkusSub = document.querySelector('[data-paket-bungkus="' + slug + '"]');
            if (bungkusSub) {
                bungkusSub.classList.toggle('d-none', !cb.checked);
            }
            if (!cb.checked) return;

            var namaKat = cb.getAttribute('data-nama') || slug;
            var namaDetail = '';
            var hargaAttr = cb.getAttribute('data-harga-default') || '';
            var jumlahPaket = parseInt(cb.getAttribute('data-jumlah-paket') || '0', 10);
            var adalahMulai = jumlahPaket > 1;

            if (slug === 'pelaminan' && selectPelaminan) {
                if (selectPelaminan.value !== '') {
                    var optPel = selectPelaminan.options[selectPelaminan.selectedIndex];
                    namaDetail = optPel ? (optPel.getAttribute('data-nama-paket') || '') : '';
                    hargaAttr = optPel ? (optPel.getAttribute('data-harga') || '') : '';
                    adalahMulai = false;
                } else {
                    namaDetail = jumlahPaket > 1 ? 'Model belum dipilih' : (cb.getAttribute('data-paket-default') || '');
                }
            } else {
                var selSub = document.querySelector('.bk-paket-select[data-slug="' + slug + '"]');
                if (selSub && selSub.selectedIndex >= 0) {
                    var optSub = selSub.options[selSub.selectedIndex];
                    namaDetail = optSub ? (optSub.getAttribute('data-nama-paket') || '') : '';
                    hargaAttr = optSub ? (optSub.getAttribute('data-harga') || '') : '';
                    adalahMulai = false;
                } else {
                    namaDetail = cb.getAttribute('data-paket-default') || '';
                }
            }

            var hargaNum = hargaAttr !== '' && !isNaN(Number(hargaAttr)) ? Number(hargaAttr) : null;
            var hargaTeks = 'Hubungi pemilik';
            if (hargaNum !== null && hargaNum > 0) {
                total += hargaNum;
                hargaTeks = (adalahMulai ? 'Mulai ' : '') + formatRupiah(hargaNum);
            } else {
                adaKonsultasi = true;
            }

            daftar.push({
                nama: namaDetail && namaDetail !== namaKat ? (namaKat + ' — ' + namaDetail) : namaKat,
                hargaTeks: hargaTeks,
                adalahMulai: adalahMulai
            });
        });

        return {
            daftar: daftar,
            total: total,
            adaKonsultasi: adaKonsultasi
        };
    };

    var perbaruiRingkasanHarga = function () {
        var hasil = hitungLayananTerpilih();

        if (wadahRincianHarga) {
            wadahRincianHarga.innerHTML = '';
            if (hasil.daftar.length === 0) {
                var kosong = document.createElement('p');
                kosong.className = 'bk-harga-kosong mb-0';
                kosong.textContent = 'Pilih layanan di atas untuk melihat rincian dan total harga.';
                wadahRincianHarga.appendChild(kosong);
            } else {
                hasil.daftar.forEach(function (item) {
                    var baris = document.createElement('div');
                    baris.className = 'bk-harga-item';

                    var kiri = document.createElement('span');
                    kiri.className = 'bk-harga-nama';
                    kiri.textContent = item.nama;

                    var kanan = document.createElement('span');
                    kanan.className = 'bk-harga-nominal';
                    kanan.textContent = item.hargaTeks;

                    baris.appendChild(kiri);
                    baris.appendChild(kanan);
                    wadahRincianHarga.appendChild(baris);
                });
            }
        }

        if (elTotalHarga) {
            var adaMulai = hasil.daftar.some(function (i) { return i.adalahMulai; });
            elTotalHarga.textContent = hasil.total > 0
                ? (adaMulai ? 'Mulai ' : '') + formatRupiah(hasil.total)
                : 'Rp 0';
        }

        if (elCatatanHarga) {
            elCatatanHarga.classList.toggle('d-none', !hasil.adaKonsultasi);
        }

        return hasil;
    };

    var perbaruiPratinjau = function () {
        var nama = inputNama && inputNama.value.trim() !== '' ? inputNama.value.trim() : '[Nama lengkap]';
        var hasilHarga = perbaruiRingkasanHarga();
        var terpilih = [];
        cekLayanan.forEach(function (cb) {
            if (cb.checked) {
                terpilih.push(cb.getAttribute('data-nama') || cb.value);
            }
        });
        var layananTeks = terpilih.length > 0 ? terpilih.join(', ') : '[Layanan]';
        if (hasilHarga.total > 0) {
            layananTeks += ' (perkiraan total ' + formatRupiah(hasilHarga.total) + ')';
        }
        var tanggalTeks = inputTanggal && inputTanggal.value.trim() !== '' ? inputTanggal.value.trim() : '[Tanggal acara]';

        if (prevNama) prevNama.textContent = nama;
        if (prevLayanan) prevLayanan.textContent = layananTeks;
        if (prevTanggal) prevTanggal.textContent = tanggalTeks;

        if (linkWa && linkWa.getAttribute('data-terkunci') !== '1') {
            var pesan = 'Halo Restikey Pelaminan, saya ' + nama +
                ' ingin booking ' + layananTeks +
                ' untuk acara tanggal ' + tanggalTeks +
                '. Mohon konfirmasinya.';
            linkWa.href = 'https://wa.me/' + encodeURIComponent(waNomor) + '?text=' + encodeURIComponent(pesan);
        }
    };

    var gambarKalender = function () {
        if (labelBulan) {
            labelBulan.textContent = namaBulan[bulanTampil] + ' ' + tahunTampil;
        }
        kalenderGrid.innerHTML = '';

        var awalBulan = new Date(tahunTampil, bulanTampil, 1);
        var jumlahHari = new Date(tahunTampil, bulanTampil + 1, 0).getDate();
        // Konversi Minggu=0..Sabtu=6 menjadi Senin=0..Minggu=6
        var offset = (awalBulan.getDay() + 6) % 7;

        for (var i = 0; i < offset; i++) {
            var kosong = document.createElement('span');
            kosong.setAttribute('aria-hidden', 'true');
            kalenderGrid.appendChild(kosong);
        }

        for (var d = 1; d <= jumlahHari; d++) {
            var tglObj = new Date(tahunTampil, bulanTampil, d);
            var mm = String(bulanTampil + 1).padStart(2, '0');
            var dd = String(d).padStart(2, '0');
            var iso = tahunTampil + '-' + mm + '-' + dd;

            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'bk-tgl';
            btn.textContent = String(d);

            if (tglObj < hariIni) {
                btn.classList.add('lewat');
                btn.disabled = true;
            } else if (tanggalPenuh.indexOf(iso) !== -1) {
                btn.classList.add('penuh');
                btn.disabled = true;
                btn.title = 'Tanggal sudah dipesan';
            } else if (iso === tanggalTerpilihIso) {
                btn.classList.add('pilihan');
            }

            (function (tanggalAngka, isoStr, tombol) {
                tombol.addEventListener('click', function () {
                    if (tombol.disabled) return;
                    tanggalTerpilihIso = isoStr;
                    if (inputTanggalIso) inputTanggalIso.value = isoStr;
                    if (inputTanggal) inputTanggal.value = tanggalAngka + ' ' + namaBulan[bulanTampil] + ' ' + tahunTampil;
                    gambarKalender();
                    perbaruiPratinjau();
                    muatStatusItemTanggal();
                });
            })(d, iso, btn);

            kalenderGrid.appendChild(btn);
        }
    };

    if (btnPrevBulan) {
        btnPrevBulan.addEventListener('click', function () {
            bulanTampil--;
            if (bulanTampil < 0) {
                bulanTampil = 11;
                tahunTampil--;
            }
            gambarKalender();
        });
    }

    if (btnNextBulan) {
        btnNextBulan.addEventListener('click', function () {
            bulanTampil++;
            if (bulanTampil > 11) {
                bulanTampil = 0;
                tahunTampil++;
            }
            gambarKalender();
        });
    }

    if (inputTanggal) {
        inputTanggal.addEventListener('click', function () {
            kalenderGrid.scrollIntoView({ behavior: 'smooth', block: 'center' });
        });
    }

    var bukaKunciWa = function () {
        if (linkWa && linkWa.getAttribute('data-terkunci') === '1') {
            linkWa.removeAttribute('data-terkunci');
        }
        perbaruiPratinjau();
    };

    var formBooking = document.getElementById('form-booking');

    var reqSeqPenuh = 0;
    var reqSeqItemTanggal = 0;

    // Simpan teks asli setiap option agar tanda "Sudah dipesan" bisa dipasang/dihapus dengan bersih
    var simpanLabelAsliSelect = function (sel) {
        if (!sel) return;
        Array.prototype.forEach.call(sel.options, function (opt) {
            if (!opt.hasAttribute('data-label-asli')) {
                opt.setAttribute('data-label-asli', opt.textContent);
            }
        });
    };
    simpanLabelAsliSelect(selectPelaminan);
    selectPaketList.forEach(simpanLabelAsliSelect);

    var terapkanStatusItemDropdown = function (daftarKonf, daftarTung) {
        var setKonf = {};
        var setTung = {};
        (daftarKonf || []).forEach(function (id) { setKonf[String(id)] = true; });
        (daftarTung || []).forEach(function (id) { setTung[String(id)] = true; });

        var perbaruiSatuSelect = function (sel) {
            if (!sel) return;
            simpanLabelAsliSelect(sel);
            Array.prototype.forEach.call(sel.options, function (opt) {
                var val = String(opt.value || '');
                var asli = opt.getAttribute('data-label-asli') || opt.textContent;
                if (val !== '' && setKonf[val]) {
                    opt.textContent = asli + ' — Sudah dipesan';
                } else if (val !== '' && setTung[val]) {
                    opt.textContent = asli + ' — Menunggu konfirmasi';
                } else {
                    opt.textContent = asli;
                }
            });
        };

        perbaruiSatuSelect(selectPelaminan);
        selectPaketList.forEach(perbaruiSatuSelect);
    };

    var muatStatusItemTanggal = function () {
        var seqSaatIni = ++reqSeqItemTanggal;
        if (!tanggalTerpilihIso) {
            terapkanStatusItemDropdown([], []);
            return;
        }
        fetch('api/tanggal-penuh.php?tanggal=' + encodeURIComponent(tanggalTerpilihIso), { credentials: 'same-origin' })
            .then(function (res) {
                if (!res.ok) throw new Error('Gagal memuat status layanan');
                return res.json();
            })
            .then(function (data) {
                if (seqSaatIni !== reqSeqItemTanggal) return;
                if (data && data.ok) {
                    terapkanStatusItemDropdown(data.item_dikonfirmasi || [], data.item_menunggu || []);
                }
            })
            .catch(function () {
                // Abaikan bila gagal memuat status item
            });
    };

    var kumpulkanIdLayananTerpilih = function () {
        var ids = [];
        cekLayanan.forEach(function (cb) {
            if (!cb.checked) return;
            var slug = cb.value;
            if (slug === 'pelaminan') {
                if (selectPelaminan && selectPelaminan.value !== '') {
                    ids.push(selectPelaminan.value);
                }
            } else {
                var selSub = document.querySelector('.bk-paket-select[data-slug="' + slug + '"]');
                if (selSub && selSub.value !== '') {
                    ids.push(selSub.value);
                }
            }
        });
        return ids;
    };

    var muatTanggalPenuh = function () {
        var ids = kumpulkanIdLayananTerpilih();
        var seqSaatIni = ++reqSeqPenuh;

        if (ids.length === 0) {
            tanggalPenuh = [];
            gambarKalender();
            return;
        }

        var params = ids.map(function (id) {
            return 'layanan[]=' + encodeURIComponent(id);
        }).join('&');

        fetch('api/tanggal-penuh.php?' + params, { credentials: 'same-origin' })
            .then(function (res) {
                if (!res.ok) throw new Error('Gagal memuat tanggal penuh');
                return res.json();
            })
            .then(function (data) {
                if (seqSaatIni !== reqSeqPenuh) return;
                if (data && Array.isArray(data.tanggal_penuh)) {
                    tanggalPenuh = data.tanggal_penuh;
                    if (tanggalTerpilihIso && tanggalPenuh.indexOf(tanggalTerpilihIso) !== -1) {
                        tanggalTerpilihIso = '';
                        if (inputTanggalIso) inputTanggalIso.value = '';
                        if (inputTanggal) inputTanggal.value = '';
                        perbaruiPratinjau();
                        terapkanStatusItemDropdown([], []);
                    }
                    gambarKalender();
                }
            })
            .catch(function () {
                // Pertahankan data kalender terakhir bila gagal terhubung ke server
            });
    };

    if (selectPelaminan) {
        selectPelaminan.addEventListener('change', function () {
            if (selectPelaminan.value !== '') {
                cekLayanan.forEach(function (cb) {
                    if (cb.value === 'pelaminan') cb.checked = true;
                });
            }
            bukaKunciWa();
            muatTanggalPenuh();
        });
    }

    selectPaketList.forEach(function (sel) {
        sel.addEventListener('change', function () {
            bukaKunciWa();
            muatTanggalPenuh();
        });
    });

    if (formBooking) {
        formBooking.addEventListener('submit', function (e) {
            var adaLayanan = false;
            var pelaminanDicentang = false;
            cekLayanan.forEach(function (cb) {
                if (cb.checked) {
                    adaLayanan = true;
                    if (cb.value === 'pelaminan') pelaminanDicentang = true;
                }
            });
            if (!adaLayanan) {
                e.preventDefault();
                alert('Silakan pilih minimal satu layanan yang dipesan.');
                var daftarCek = document.querySelector('.bk-cek-daftar');
                if (daftarCek) daftarCek.scrollIntoView({ behavior: 'smooth', block: 'center' });
                return;
            }
            if (pelaminanDicentang && selectPelaminan && selectPelaminan.value === '') {
                e.preventDefault();
                alert('Silakan pilih model pelaminan terlebih dahulu.');
                selectPelaminan.scrollIntoView({ behavior: 'smooth', block: 'center' });
                selectPelaminan.focus();
                return;
            }
            if (!inputTanggalIso || inputTanggalIso.value.trim() === '') {
                e.preventDefault();
                alert('Silakan pilih tanggal acara terlebih dahulu dari kalender di sebelah kanan.');
                kalenderGrid.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        });
    }

    var alertBooking = document.querySelector('.bk-kartu .bk-alert');
    if (alertBooking) {
        alertBooking.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    if (inputNama) inputNama.addEventListener('input', bukaKunciWa);
    cekLayanan.forEach(function (cb) {
        cb.addEventListener('change', function () {
            bukaKunciWa();
            muatTanggalPenuh();
        });
    });

    gambarKalender();
    perbaruiPratinjau();
    if (kumpulkanIdLayananTerpilih().length > 0) {
        muatTanggalPenuh();
    }
    if (tanggalTerpilihIso) {
        muatStatusItemTanggal();
    }
}

// 6. Accordion FAQ (halaman faq.php)
var faqAccordion = document.getElementById('fq-accordion');
if (faqAccordion) {
    var faqItems = faqAccordion.querySelectorAll('.fq-item');
    faqItems.forEach(function (item) {
        var tombol = item.querySelector('.fq-tanya');
        var jawab = item.querySelector('.fq-jawab');
        var ikon = item.querySelector('.fq-ikon');
        if (!tombol || !jawab) return;

        tombol.addEventListener('click', function () {
            var sedangBuka = item.classList.contains('terbuka');
            if (sedangBuka) {
                item.classList.remove('terbuka');
                tombol.setAttribute('aria-expanded', 'false');
                jawab.hidden = true;
                if (ikon) ikon.textContent = '+';
            } else {
                item.classList.add('terbuka');
                tombol.setAttribute('aria-expanded', 'true');
                jawab.hidden = false;
                if (ikon) ikon.innerHTML = '&minus;';
            }
        });
    });
}

// 7. Tombol salin alamat pada bagian lokasi (index.php & tentang.php)
document.querySelectorAll('.tt-salin-btn').forEach(function (tombol) {
    tombol.addEventListener('click', function () {
        var teksAlamat = tombol.getAttribute('data-alamat') || '';
        var label = tombol.querySelector('span');
        if (!teksAlamat || !label) return;

        var teksAsli = label.textContent;
        function tampilBerhasil() {
            tombol.classList.add('tersalin');
            label.textContent = 'Alamat disalin';
            window.setTimeout(function () {
                tombol.classList.remove('tersalin');
                label.textContent = teksAsli;
            }, 2200);
        }

        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(teksAlamat).then(tampilBerhasil).catch(function () {
                window.prompt('Salin alamat berikut:', teksAlamat);
            });
        } else {
            var temp = document.createElement('textarea');
            temp.value = teksAlamat;
            temp.setAttribute('readonly', '');
            temp.style.position = 'fixed';
            temp.style.left = '-9999px';
            document.body.appendChild(temp);
            temp.select();
            try {
                document.execCommand('copy');
                tampilBerhasil();
            } catch (err) {
                window.prompt('Salin alamat berikut:', teksAlamat);
            }
            document.body.removeChild(temp);
        }
    });
});

// 8. Lightbox Gallery Our Wedding (halaman index.php)
var owModalEl = document.getElementById('owLightboxModal');
if (owModalEl) {
    var owTriggers = Array.prototype.slice.call(document.querySelectorAll('.ow-frame-tombol'));
    var owImg = document.getElementById('owLightboxImg');
    var owCaption = document.getElementById('owLightboxCaption');
    var owCounter = document.getElementById('owLightboxCounter');
    var owPrev = document.getElementById('owLightboxPrev');
    var owNext = document.getElementById('owLightboxNext');
    var owIndexAktif = 0;

    function tampilkanOw(index) {
        if (!owTriggers.length || !owImg) return;
        owIndexAktif = (index + owTriggers.length) % owTriggers.length;
        var el = owTriggers[owIndexAktif];
        var src = el.getAttribute('data-ow-src') || '';
        var caption = el.getAttribute('data-ow-caption') || '';

        owImg.src = src;
        owImg.alt = caption;
        if (owCaption) owCaption.textContent = caption;
        if (owCounter) owCounter.textContent = (owIndexAktif + 1) + ' / ' + owTriggers.length;
        if (owPrev) owPrev.style.display = owTriggers.length > 1 ? '' : 'none';
        if (owNext) owNext.style.display = owTriggers.length > 1 ? '' : 'none';
    }

    owModalEl.addEventListener('show.bs.modal', function (event) {
        var trigger = event.relatedTarget;
        var idx = trigger ? parseInt(trigger.getAttribute('data-ow-index') || '0', 10) : 0;
        tampilkanOw(isNaN(idx) ? 0 : idx);
    });

    if (owPrev) {
        owPrev.addEventListener('click', function () {
            tampilkanOw(owIndexAktif - 1);
        });
    }
    if (owNext) {
        owNext.addEventListener('click', function () {
            tampilkanOw(owIndexAktif + 1);
        });
    }

    document.addEventListener('keydown', function (event) {
        if (!owModalEl.classList.contains('show')) return;
        if (event.key === 'ArrowLeft') tampilkanOw(owIndexAktif - 1);
        if (event.key === 'ArrowRight') tampilkanOw(owIndexAktif + 1);
    });
}

// 9. Transisi header transparan -> solid saat scroll (beranda)
var lkHeaderBeranda = document.querySelector('.lk-header-beranda');
if (lkHeaderBeranda) {
    var perbaruiHeaderScroll = function () {
        lkHeaderBeranda.classList.toggle('is-scrolled', window.scrollY > 36);
    };
    perbaruiHeaderScroll();
    window.addEventListener('scroll', perbaruiHeaderScroll, { passive: true });
}

// 10. Slider interaktif Cara Pesan pada panel gelap beranda
var lkSlider = document.getElementById('lk-steps-slider');
if (lkSlider) {
    var lkSlides = Array.prototype.slice.call(lkSlider.querySelectorAll('.lk-quote-slide'));
    var lkDots = Array.prototype.slice.call(lkSlider.querySelectorAll('.lk-quote-dot'));
    var lkIndex = 0;
    var lkTimer = null;

    var setLkSlide = function (idx) {
        if (!lkSlides.length) return;
        lkIndex = (idx + lkSlides.length) % lkSlides.length;
        lkSlides.forEach(function (slide, i) {
            var aktif = i === lkIndex;
            slide.classList.toggle('is-active', aktif);
            slide.setAttribute('aria-hidden', aktif ? 'false' : 'true');
        });
        lkDots.forEach(function (dot, i) {
            var aktif = i === lkIndex;
            dot.classList.toggle('is-active', aktif);
            dot.setAttribute('aria-selected', aktif ? 'true' : 'false');
        });
    };

    var mulaiAuto = function () {
        if (lkSlides.length <= 1 || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        hentikanAuto();
        lkTimer = window.setInterval(function () {
            setLkSlide(lkIndex + 1);
        }, 5500);
    };

    var hentikanAuto = function () {
        if (lkTimer) {
            window.clearInterval(lkTimer);
            lkTimer = null;
        }
    };

    lkDots.forEach(function (dot, i) {
        dot.addEventListener('click', function () {
            setLkSlide(i);
            mulaiAuto();
        });
    });

    lkSlider.addEventListener('mouseenter', hentikanAuto);
    lkSlider.addEventListener('mouseleave', mulaiAuto);
    lkSlider.addEventListener('focusin', hentikanAuto);
    lkSlider.addEventListener('focusout', mulaiAuto);

    setLkSlide(0);
    mulaiAuto();
}
