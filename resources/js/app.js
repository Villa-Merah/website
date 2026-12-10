// Menu navigasi mobile
const menuButton = document.querySelector('[data-menu-button]');
const menu = document.querySelector('[data-menu]');

// Kedip tombol menu dihentikan setelah pengunjung pernah membuka menu.
const hentikanKedipMenu = () => {
    menuButton?.classList.remove('menu-kedip');
    menuButton?.querySelector('[data-menu-penanda]')?.remove();
};

try {
    if (localStorage.getItem('vm_menu_dibuka') === '1') {
        hentikanKedipMenu();
    }
} catch {}

menuButton?.addEventListener('click', () => {
    hentikanKedipMenu();
    try {
        localStorage.setItem('vm_menu_dibuka', '1');
    } catch {}

    const isOpen = menuButton.getAttribute('aria-expanded') === 'true';
    menuButton.setAttribute('aria-expanded', String(!isOpen));
    menu.classList.toggle('hidden', isOpen);
});

// Dropdown navbar (Program): klik untuk buka/tutup, Esc atau klik di luar untuk menutup.
document.querySelectorAll('[data-dropdown]').forEach((dropdown) => {
    const tombol = dropdown.querySelector('[data-dropdown-tombol]');
    const atur = (terbuka) => {
        dropdown.classList.toggle('terbuka', terbuka);
        tombol.setAttribute('aria-expanded', String(terbuka));
        if (!terbuka && dropdown.contains(document.activeElement)) {
            document.activeElement.blur();
        }
    };

    tombol.addEventListener('click', () => atur(tombol.getAttribute('aria-expanded') !== 'true'));
    dropdown.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            atur(false);
        }
    });
    document.addEventListener('click', (event) => {
        if (!dropdown.contains(event.target)) {
            atur(false);
        }
    });
});

// Banner persetujuan cookie (opt-in) + Google Consent Mode, Meta & TikTok consent
const banner = document.querySelector('[data-cookie-banner]');

const terapkanPersetujuan = ({ analitik, pemasaran }) => {
    window.gtag?.('consent', 'update', {
        analytics_storage: analitik ? 'granted' : 'denied',
        ad_storage: pemasaran ? 'granted' : 'denied',
        ad_user_data: pemasaran ? 'granted' : 'denied',
        ad_personalization: pemasaran ? 'granted' : 'denied',
    });
    window.fbq?.('consent', pemasaran ? 'grant' : 'revoke');
    if (window.ttq) {
        pemasaran ? window.ttq.grantConsent() : window.ttq.revokeConsent();
    }
    window.dataLayer?.push({ event: 'persetujuan_cookie', analitik, pemasaran });
};

const simpanPersetujuan = (pilihan) => {
    const nilai = JSON.stringify({ v: banner.dataset.versi, ...pilihan, t: Date.now() });
    const enamBulan = 60 * 60 * 24 * 180;
    document.cookie = `vm_consent=${encodeURIComponent(nilai)}; Max-Age=${enamBulan}; Path=/; SameSite=Lax${location.protocol === 'https:' ? '; Secure' : ''}`;

    terapkanPersetujuan(pilihan);

    fetch(banner.dataset.urlCatat, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content,
        },
        body: JSON.stringify({ analitik: pilihan.analitik, pemasaran: pilihan.pemasaran }),
        keepalive: true,
    }).catch(() => {});

    banner.classList.add('hidden');
};

if (banner) {
    const detail = banner.querySelector('[data-cookie-detail]');
    const tombolAtur = banner.querySelector('[data-cookie-aksi="atur"]');

    banner.querySelector('[data-cookie-aksi="semua"]').addEventListener('click', () => simpanPersetujuan({ analitik: true, pemasaran: true }));
    banner.querySelector('[data-cookie-aksi="tolak"]').addEventListener('click', () => simpanPersetujuan({ analitik: false, pemasaran: false }));
    tombolAtur.addEventListener('click', () => {
        const terbuka = detail.classList.toggle('hidden') === false;
        tombolAtur.setAttribute('aria-expanded', String(terbuka));
    });
    detail.addEventListener('submit', (event) => {
        event.preventDefault();
        simpanPersetujuan({ analitik: detail.analitik.checked, pemasaran: detail.pemasaran.checked });
    });

    // Link "Pengaturan cookie" di footer membuka banner lagi.
    document.querySelectorAll('[data-buka-cookie]').forEach((tautan) => {
        tautan.addEventListener('click', (event) => {
            event.preventDefault();
            banner.classList.remove('hidden');
            detail.classList.remove('hidden');
            tombolAtur.setAttribute('aria-expanded', 'true');
            banner.querySelector('[data-cookie-aksi="semua"]').focus();
        });
    });
}

// Pop-up promo: pemicu (langsung/tunda/scroll/keluar), frekuensi, hitung mundur, statistik
const promo = document.querySelector('[data-promo]');

if (promo) {
    const d = promo.dataset;
    const sesi = (() => { try { return window.sessionStorage; } catch { return null; } })();
    const lokal = (() => { try { return window.localStorage; } catch { return null; } })();
    let sudahTampil = false;

    const catat = (aksi) => {
        const data = new FormData();
        data.append('aksi', aksi);
        data.append('pratinjau', d.pratinjau);
        data.append('_token', document.querySelector('meta[name="csrf-token"]')?.content);
        navigator.sendBeacon?.(d.urlCatat, data);
    };

    const bolehTampil = () => {
        if (d.frekuensi === 'selalu') return true;
        if (d.frekuensi === 'sesi') return !sesi?.getItem(d.kunci);
        const terakhir = Number(lokal?.getItem(d.kunci) || 0);
        if (d.frekuensi === 'sekali') return !terakhir;
        return Date.now() - terakhir > Number(d.hari) * 86400000;
    };

    const tandaiTampil = () => {
        sesi?.setItem(d.kunci, '1');
        lokal?.setItem(d.kunci, String(Date.now()));
    };

    const tampilkan = () => {
        if (sudahTampil || !bolehTampil()) return;
        // Tunggu banner cookie selesai dipilih agar tidak menumpuk.
        const bannerCookie = document.querySelector('[data-cookie-banner]');
        if (bannerCookie && !bannerCookie.classList.contains('hidden')) {
            setTimeout(tampilkan, 1500);
            return;
        }
        sudahTampil = true;
        tandaiTampil();
        promo.showModal();
        catat('tampil');
        window.dataLayer?.push({ event: 'view_promotion', ecommerce: { items: [{ promotion_id: d.id, promotion_name: d.nama }] } });
    };

    const tutup = () => {
        promo.close();
        catat('tutup');
    };

    promo.querySelectorAll('[data-promo-tutup]').forEach((tombol) => tombol.addEventListener('click', tutup));
    promo.addEventListener('cancel', () => catat('tutup')); // tombol ESC
    promo.addEventListener('click', (event) => { if (event.target === promo) tutup(); }); // klik di luar kotak
    promo.querySelector('[data-promo-klik]')?.addEventListener('click', () => {
        promo.close();
        catat('klik');
        window.dataLayer?.push({ event: 'select_promotion', ecommerce: { items: [{ promotion_id: d.id, promotion_name: d.nama }] } });
    });

    if (d.pemicu === 'langsung') {
        tampilkan();
    } else if (d.pemicu === 'tunda') {
        setTimeout(tampilkan, Number(d.tunda) * 1000);
    } else if (d.pemicu === 'scroll') {
        const cekScroll = () => {
            const persen = (window.scrollY + window.innerHeight) / document.documentElement.scrollHeight * 100;
            if (persen >= Number(d.scroll)) {
                window.removeEventListener('scroll', cekScroll);
                tampilkan();
            }
        };
        window.addEventListener('scroll', cekScroll, { passive: true });
    } else if (d.pemicu === 'keluar') {
        document.addEventListener('mouseout', (event) => { if (!event.relatedTarget && event.clientY <= 0) tampilkan(); });
        // Di HP tidak ada "mouse keluar": tampilkan setelah 30 detik sebagai gantinya.
        if (window.matchMedia('(pointer: coarse)').matches) setTimeout(tampilkan, 30000);
    }

    // Hitung mundur ke tanggal selesai promo yang sebenarnya.
    const hitung = promo.querySelector('[data-promo-hitung]');
    if (hitung) {
        const selesai = new Date(hitung.dataset.promoHitung).getTime();
        const perbarui = () => {
            const sisa = Math.max(0, selesai - Date.now());
            const hari = Math.floor(sisa / 86400000);
            const jam = Math.floor((sisa % 86400000) / 3600000);
            const menit = Math.floor((sisa % 3600000) / 60000);
            const detik = Math.floor((sisa % 60000) / 1000);
            hitung.textContent = sisa === 0 ? 'hari ini' : `dalam ${hari ? `${hari} hari ` : ''}${String(jam).padStart(2, '0')}:${String(menit).padStart(2, '0')}:${String(detik).padStart(2, '0')}`;
        };
        perbarui();
        setInterval(perbarui, 1000);
    }
}

// Video YouTube: muat iframe hanya saat diklik
document.querySelectorAll('[data-youtube]').forEach((button) => {
    button.addEventListener('click', () => {
        const iframe = document.createElement('iframe');
        iframe.src = `https://www.youtube-nocookie.com/embed/${button.dataset.youtube}?autoplay=1&rel=0`;
        iframe.title = button.dataset.youtubeTitle;
        iframe.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture';
        iframe.allowFullscreen = true;
        iframe.className = 'aspect-video w-full';
        button.replaceWith(iframe);
    });
});

// Tombol share artikel: catat klik ke server + event analytics
const shareBox = document.querySelector('[data-share]');

if (shareBox) {
    const token = document.querySelector('meta[name="csrf-token"]')?.content;
    const status = document.querySelector('[data-share-status]');

    shareBox.querySelectorAll('[data-share-platform]').forEach((tombol) => {
        tombol.addEventListener('click', async () => {
            const platform = tombol.dataset.sharePlatform;
            const data = new FormData();
            data.append('platform', platform);
            data.append('_token', token);
            navigator.sendBeacon?.(shareBox.dataset.shareUrl, data);

            window.dataLayer?.push({ event: 'share', method: platform, content_type: 'artikel' });
            window.gtag?.('event', 'share', { method: platform, content_type: 'artikel' });

            if (tombol.dataset.shareCopy) {
                try {
                    await navigator.clipboard.writeText(tombol.dataset.shareCopy);
                    status.textContent = 'Tautan disalin.';
                } catch {
                    status.textContent = tombol.dataset.shareCopy;
                }
            }
        });
    });
}

// Setelah form pendaftaran terkirim, lanjut otomatis ke WhatsApp cabang
const whatsappRedirect = document.querySelector('[data-wa-redirect]');

if (whatsappRedirect) {
    setTimeout(() => {
        window.location.href = whatsappRedirect.getAttribute('href');
    }, 2500);
}

// Hero beranda: video latar, tombol jeda, dan header transparan di posisi teratas
const heroVideo = document.querySelector('[data-hero-video]');
const tombolJeda = document.querySelector('[data-hero-jeda]');
const header = document.querySelector('[data-header]');

if (heroVideo) {
    const hematData = navigator.connection?.saveData === true;
    const kurangiGerakan = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (!hematData && !kurangiGerakan) {
        heroVideo.play().then(() => {
            tombolJeda?.classList.replace('hidden', 'grid');
        }).catch(() => {});
    }

    tombolJeda?.addEventListener('click', () => {
        const dijeda = !heroVideo.paused;
        dijeda ? heroVideo.pause() : heroVideo.play();
        tombolJeda.setAttribute('aria-pressed', String(dijeda));
        tombolJeda.setAttribute('aria-label', dijeda ? 'Putar video latar' : 'Jeda video latar');
        tombolJeda.querySelector('[data-ikon-jeda]').classList.toggle('hidden', dijeda);
        tombolJeda.querySelector('[data-ikon-putar]').classList.toggle('hidden', !dijeda);
    });
}

if (header && document.querySelector('[data-hero]')) {
    const perbaruiHeader = () => {
        const menuTerbuka = menuButton?.getAttribute('aria-expanded') === 'true';
        header.classList.toggle('header-transparan', window.scrollY < 24 && !menuTerbuka);
    };

    perbaruiHeader();
    window.addEventListener('scroll', perbaruiHeader, { passive: true });
    menuButton?.addEventListener('click', perbaruiHeader);
}

// Slider foto (mis. foto kegiatan di beranda): tombol, titik, geser jari, dan putar otomatis.
document.querySelectorAll('[data-slider]').forEach((slider) => {
    const track = slider.querySelector('[data-slider-track]');
    const slides = [...slider.querySelectorAll('[data-slide]')];
    const titik = [...slider.querySelectorAll('[data-slider-titik]')];

    if (slides.length < 2) {
        return;
    }

    const aktifSekarang = () => Math.round(track.scrollLeft / track.clientWidth);

    const keSlide = (indeks) => {
        const tujuan = (indeks + slides.length) % slides.length;
        track.scrollTo({ left: slides[tujuan].offsetLeft, behavior: 'smooth' });
    };

    let tungguScroll;
    track.addEventListener('scroll', () => {
        clearTimeout(tungguScroll);
        tungguScroll = setTimeout(() => {
            const aktif = aktifSekarang();
            titik.forEach((tombol, i) => tombol.setAttribute('aria-current', String(i === aktif)));
        }, 80);
    }, { passive: true });

    slider.querySelector('[data-slider-sebelumnya]')?.addEventListener('click', () => keSlide(aktifSekarang() - 1));
    slider.querySelector('[data-slider-berikutnya]')?.addEventListener('click', () => keSlide(aktifSekarang() + 1));
    titik.forEach((tombol, i) => tombol.addEventListener('click', () => keSlide(i)));

    track.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowRight') {
            event.preventDefault();
            keSlide(aktifSekarang() + 1);
        } else if (event.key === 'ArrowLeft') {
            event.preventDefault();
            keSlide(aktifSekarang() - 1);
        }
    });

    // Putar otomatis tiap 5 detik; berhenti saat disentuh/di-hover/difokus atau saat tidak terlihat.
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }

    let dijeda = false;
    let terlihat = false;
    ['mouseenter', 'focusin', 'touchstart'].forEach((nama) => slider.addEventListener(nama, () => { dijeda = true; }, { passive: true }));
    ['mouseleave', 'focusout'].forEach((nama) => slider.addEventListener(nama, () => { dijeda = false; }));
    new IntersectionObserver(([entri]) => { terlihat = entri.isIntersecting; }, { threshold: 0.4 }).observe(slider);

    setInterval(() => {
        if (!dijeda && terlihat && !document.hidden) {
            keSlide(aktifSekarang() + 1);
        }
    }, 5000);
});

// Sumber kunjungan pertama di sesi ini (utm_source atau domain perujuk luar), dipakai saat klik WhatsApp.
try {
    if (!sessionStorage.getItem('vm_sumber')) {
        const utm = new URLSearchParams(location.search).get('utm_source');
        let host = '';
        try {
            host = document.referrer ? new URL(document.referrer).hostname : '';
        } catch {}
        const luar = host && host !== location.hostname ? host.replace(/^(www\.|m\.|l\.|lm\.)/, '') : '';
        sessionStorage.setItem('vm_sumber', utm || luar || 'langsung');
    }
} catch {}

// Tanpa 0/O dan 1/I supaya kode mudah dibaca ulang admin. Harus sama dengan KlikWhatsapp::POLA_KODE.
const HURUF_KODE_WA = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';

function buatKodeWa() {
    const acak = crypto.getRandomValues(new Uint8Array(5));

    return `VM-${Array.from(acak, (angka) => HURUF_KODE_WA[angka % HURUF_KODE_WA.length]).join('')}`;
}

function sisipkanKodeWa(href, kode) {
    const url = new URL(href);
    // Klik ulang: ganti kode lama, jangan menumpuk.
    const pesan = (url.searchParams.get('text') || '').replace(/\s*Kode saya: VM-[2-9A-HJ-NP-Z]{5}$/, '').trim();

    const awal = pesan || 'Halo Admin Villa Merah, saya ingin bertanya.';
    url.searchParams.set('text', `${awal}\n\nKode saya: ${kode}`);

    // searchParams menulis spasi sebagai "+"; WhatsApp lebih konsisten dengan %20.
    return url.toString().replace(/\+/g, '%20');
}

// Klik tautan WhatsApp (wa.me/<nomor>): catat ke dashboard + event "Contact" Pixel & CAPI (ID sama = tidak dobel).
const urlKlikWa = document.querySelector('meta[name="url-klik-wa"]')?.content;

document.addEventListener('click', (event) => {
    const tautan = event.target.closest?.('a[href*="wa.me/"]');
    const nomor = tautan?.href.match(/wa\.me\/(\d{8,15})/)?.[1];

    if (!tautan || !nomor || !urlKlikWa) {
        return;
    }

    // Kode unik di pesan chat (mis. "VM-7K3QP"): admin bisa mencocokkan chat dengan halaman & kampanye asalnya.
    const kode = buatKodeWa();
    tautan.href = sisipkanKodeWa(tautan.href, kode);

    const eventId = `wa-${Date.now().toString(36)}-${Math.random().toString(36).slice(2, 10)}`;
    window.fbq?.('track', 'Contact', {}, { eventID: eventId });
    window.dataLayer?.push({ event: 'klik_whatsapp', nomor_cabang: nomor });

    let sumber = '';
    try {
        sumber = sessionStorage.getItem('vm_sumber') || '';
    } catch {}

    const data = new FormData();
    data.append('_token', document.querySelector('meta[name="csrf-token"]')?.content ?? '');
    data.append('nomor', nomor);
    data.append('halaman', location.pathname);
    data.append('sumber', sumber === 'langsung' ? '' : sumber);
    data.append('event_id', eventId);
    data.append('kode', kode);

    // sendBeacon tetap terkirim walau halaman berpindah ke WhatsApp.
    if (!navigator.sendBeacon?.(urlKlikWa, data)) {
        fetch(urlKlikWa, { method: 'POST', body: data, keepalive: true }).catch(() => {});
    }
});

// Live chat WhatsApp: panel mengambang. Tautan "Lanjut chat" memakai wa.me, jadi pelacakan klik di atas tetap berjalan.
const chatWa = document.querySelector('[data-chat-wa]');

if (chatWa) {
    const tombolChat = chatWa.querySelector('[data-chat-tombol]');
    const panelChat = chatWa.querySelector('[data-chat-panel]');
    const pesanChat = chatWa.querySelector('[data-chat-pesan]');
    const kirimChat = chatWa.querySelector('[data-chat-kirim]');
    const sapaanChat = chatWa.querySelector('[data-chat-sapaan]');
    const PESAN_AWAL = 'Halo Admin Villa Merah, saya ingin bertanya.';

    const nomorTerpilih = () => (chatWa.querySelector('[data-chat-cabang]:checked') ?? chatWa.querySelector('input[type="hidden"][data-chat-cabang]'))?.value;

    const perbaruiTautan = () => {
        const pesan = pesanChat.value.trim() || PESAN_AWAL;
        kirimChat.href = `https://wa.me/${nomorTerpilih()}?text=${encodeURIComponent(pesan)}`;
    };

    const sembunyikanSapaan = () => {
        sapaanChat?.classList.add('hidden');
        try {
            sessionStorage.setItem('vm_sapaan_chat', '1');
        } catch {}
    };

    const aturChat = (buka) => {
        panelChat.classList.toggle('hidden', !buka);
        tombolChat.setAttribute('aria-expanded', String(buka));
        tombolChat.setAttribute('aria-label', buka ? 'Tutup live chat WhatsApp' : 'Buka live chat WhatsApp');
        tombolChat.querySelector('[data-chat-ikon-buka]').classList.toggle('hidden', buka);
        tombolChat.querySelector('[data-chat-ikon-tutup]').classList.toggle('hidden', !buka);

        if (buka) {
            sembunyikanSapaan();
            pesanChat.focus({ preventScroll: true });
        }
    };

    tombolChat.addEventListener('click', () => aturChat(panelChat.classList.contains('hidden')));
    chatWa.querySelector('[data-chat-tutup]').addEventListener('click', () => {
        aturChat(false);
        tombolChat.focus();
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !panelChat.classList.contains('hidden')) {
            aturChat(false);
            tombolChat.focus();
        }
    });

    chatWa.querySelectorAll('[data-chat-topik]').forEach((topik) => {
        topik.addEventListener('click', () => {
            pesanChat.value = topik.dataset.chatTopik;
            perbaruiTautan();
            pesanChat.focus();
        });
    });

    pesanChat.addEventListener('input', perbaruiTautan);
    chatWa.querySelectorAll('[data-chat-cabang]').forEach((pilihan) => pilihan.addEventListener('change', perbaruiTautan));

    // Enter = kirim, Shift+Enter = baris baru.
    pesanChat.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) {
            event.preventDefault();
            perbaruiTautan();
            kirimChat.click();
        }
    });

    kirimChat.addEventListener('click', perbaruiTautan);
    perbaruiTautan();

    // Sapaan kecil sekali per sesi, setelah pengunjung sempat membaca halaman.
    let sapaanSudah = false;
    try {
        sapaanSudah = sessionStorage.getItem('vm_sapaan_chat') === '1';
    } catch {}

    if (sapaanChat && !sapaanSudah) {
        setTimeout(() => {
            if (panelChat.classList.contains('hidden')) {
                sapaanChat.classList.remove('hidden');
                setTimeout(sembunyikanSapaan, 12000);
            }
        }, 10000);
        sapaanChat.addEventListener('click', () => aturChat(true));
    }
}
