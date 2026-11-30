@use('App\Models\Pengaturan')
@use('App\Support\Persetujuan')
@if (Persetujuan::bannerAktif())
    @php
        $izin = Persetujuan::dari();
        $cookie = Pengaturan::ambil('cookie', []);
    @endphp

    {{-- Banner persetujuan cookie (opt-in). Tampil otomatis jika pengunjung belum memilih. --}}
    <div data-cookie-banner
         data-versi="{{ Persetujuan::versi() }}"
         data-url-catat="{{ route('persetujuan-cookie') }}"
         @class(['fixed inset-x-0 bottom-0 z-50 p-3 sm:p-4', 'hidden' => $izin['sudah_memilih']])
         role="dialog" aria-modal="false" aria-labelledby="judul-cookie" aria-describedby="teks-cookie">
        <div class="mx-auto max-w-4xl rounded-2xl border border-garis bg-navy-kartu p-5 shadow-2xl shadow-navy-gelap sm:p-6">
            <div data-cookie-ringkas>
                <p id="judul-cookie" class="text-lg font-extrabold text-putih">{{ $cookie['judul'] ?? 'Kami menggunakan cookie' }}</p>
                <p id="teks-cookie" class="mt-2 text-sm">
                    {{ $cookie['teks'] ?? 'Cookie membantu kami memahami cara situs dipakai dan menampilkan iklan yang relevan. Kamu bebas memilih.' }}
                    <a href="{{ route('privasi') }}" class="font-semibold text-kuning underline underline-offset-4">Kebijakan Privasi</a>
                </p>
                <div class="mt-4 flex flex-wrap gap-2">
                    <button type="button" class="btn-cta min-h-11 px-5 py-2 text-sm" data-cookie-aksi="semua">Terima semua</button>
                    <button type="button" class="btn-ghost min-h-11 px-5 py-2 text-sm" data-cookie-aksi="tolak">Tolak</button>
                    <button type="button" class="btn-ghost min-h-11 px-5 py-2 text-sm" data-cookie-aksi="atur" aria-expanded="false" aria-controls="cookie-detail">Atur pilihan</button>
                </div>
            </div>

            <form id="cookie-detail" class="mt-5 hidden border-t border-garis pt-5" data-cookie-detail>
                <fieldset class="grid gap-3">
                    <legend class="sr-only">Kategori cookie</legend>
                    <label class="flex items-start gap-3 rounded-xl border border-garis bg-navy-gelap/60 p-4">
                        <input type="checkbox" checked disabled class="mt-1 size-4 accent-kuning">
                        <span>
                            <span class="block font-bold text-putih">Wajib</span>
                            <span class="block text-sm">Agar situs dan form pendaftaran berfungsi (sesi, keamanan). Selalu aktif.</span>
                        </span>
                    </label>
                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-garis bg-navy-gelap/60 p-4 has-checked:border-kuning">
                        <input type="checkbox" name="analitik" value="1" @checked($izin['analitik']) class="mt-1 size-4 accent-kuning">
                        <span>
                            <span class="block font-bold text-putih">Analitik</span>
                            <span class="block text-sm">Google Analytics / Tag Manager: menghitung kunjungan dan halaman yang populer secara anonim.</span>
                        </span>
                    </label>
                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-garis bg-navy-gelap/60 p-4 has-checked:border-kuning">
                        <input type="checkbox" name="pemasaran" value="1" @checked($izin['pemasaran']) class="mt-1 size-4 accent-kuning">
                        <span>
                            <span class="block font-bold text-putih">Pemasaran</span>
                            <span class="block text-sm">Meta (Facebook/Instagram) dan TikTok: mengukur iklan dan menampilkan iklan Villa Merah yang relevan.</span>
                        </span>
                    </label>
                </fieldset>
                <button type="submit" class="btn-cta mt-4 min-h-11 px-5 py-2 text-sm">Simpan pilihan</button>
            </form>
        </div>
    </div>
@endif
