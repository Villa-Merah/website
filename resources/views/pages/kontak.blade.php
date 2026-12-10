@use('App\Models\Pendaftaran')
@use('App\Models\Pengaturan')
@use('App\Support\PenjagaForm')

<x-layouts.app title="Kontak & Daftar Trial Class" description="Daftar trial class Bimbel Gambar Villa Merah setiap Sabtu dan Minggu. Cabang Bandung, Jakarta Selatan, Jakarta Pusat, dan kelas online.">
    <section class="mx-auto max-w-6xl px-4 pt-14 md:pt-20">
        <x-section-heading label="Kontak" as="h1">
            Daftar <span class="sorot">trial class</span> akhir pekan ini.
            <x-slot:description>Isi form singkat ini. Setelah terkirim, kamu langsung terhubung ke WhatsApp admin cabang pilihanmu untuk konfirmasi jadwal.</x-slot:description>
        </x-section-heading>
    </section>

    <section class="mx-auto mt-12 grid max-w-6xl gap-8 px-4 lg:grid-cols-[1.2fr_0.8fr]">
        <div id="daftar" class="kartu p-6 md:p-8">
            @if (session('pendaftaran_wa_url'))
                <div class="text-center" role="status">
                    <span class="mx-auto grid size-14 place-items-center rounded-full bg-kuning text-2xl font-extrabold text-navy-gelap" aria-hidden="true">✓</span>
                    <h2 class="mt-4 text-2xl">Terima kasih, {{ session('pendaftaran_nama') }}!</h2>
                    <p class="mt-2">Data kamu sudah kami terima. Sebentar lagi kamu diarahkan ke WhatsApp admin.</p>
                    <a href="{{ session('pendaftaran_wa_url') }}" class="btn-cta mt-6" data-wa-redirect>Lanjut ke WhatsApp</a>
                </div>
            @else
                <h2 class="text-2xl">Form pendaftaran</h2>

                <form method="POST" action="{{ route('daftar') }}" class="mt-6 grid gap-5" novalidate>
                    @csrf
                    <input type="hidden" name="{{ PenjagaForm::TOKEN }}" value="{{ PenjagaForm::token() }}">
                    {{-- Honeypot: tersembunyi dari pengunjung, biasanya diisi bot. --}}
                    <div class="absolute -left-[9999px] h-px w-px overflow-hidden" aria-hidden="true">
                        <label for="{{ PenjagaForm::HONEYPOT }}">Jangan diisi</label>
                        <input id="{{ PenjagaForm::HONEYPOT }}" name="{{ PenjagaForm::HONEYPOT }}" type="text" value="" tabindex="-1" autocomplete="off">
                    </div>
                    @if ($errors->hasAny([PenjagaForm::TOKEN, PenjagaForm::HONEYPOT]))
                        <p class="rounded-lg border border-kuning/50 bg-kuning/10 px-4 py-3 text-sm text-kuning" role="alert">{{ $errors->first(PenjagaForm::TOKEN) ?: $errors->first(PenjagaForm::HONEYPOT) }}</p>
                    @endif

                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="nama" class="mb-2 block text-sm font-bold text-putih">Nama lengkap</label>
                            <input id="nama" name="nama" type="text" value="{{ old('nama') }}" required autocomplete="name" class="input" @error('nama') aria-invalid="true" aria-describedby="nama-error" @enderror>
                            @error('nama') <p id="nama-error" class="mt-2 text-sm text-kuning">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="whatsapp" class="mb-2 block text-sm font-bold text-putih">Nomor WhatsApp</label>
                            <input id="whatsapp" name="whatsapp" type="tel" inputmode="tel" value="{{ old('whatsapp') }}" required autocomplete="tel" placeholder="0812 3456 7890" class="input" @error('whatsapp') aria-invalid="true" aria-describedby="whatsapp-error" @enderror>
                            @error('whatsapp') <p id="whatsapp-error" class="mt-2 text-sm text-kuning">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label for="email" class="mb-2 block text-sm font-bold text-putih">Email <span class="font-normal text-abu">(opsional, untuk akses LMS setelah terdaftar)</span></label>
                            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" placeholder="nama@email.com" class="input" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                            @error('email') <p id="email-error" class="mt-2 text-sm text-kuning">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <fieldset>
                        <legend class="mb-2 text-sm font-bold text-putih">Saya adalah</legend>
                        <div class="flex flex-wrap gap-3">
                            @foreach (Pendaftaran::PERAN as $peran)
                                <label class="flex min-h-12 cursor-pointer items-center gap-2 rounded-xl border border-garis px-4 has-checked:border-kuning has-checked:text-putih">
                                    <input type="radio" name="peran" value="{{ $peran }}" @checked(old('peran', 'Siswa') === $peran) class="accent-kuning">
                                    {{ $peran }}
                                </label>
                            @endforeach
                        </div>
                        @error('peran') <p class="mt-2 text-sm text-kuning">{{ $message }}</p> @enderror
                    </fieldset>

                    <div class="grid gap-5 sm:grid-cols-3">
                        @foreach (['kelas' => ['Kelas', Pendaftaran::KELAS], 'minat' => ['Minat jurusan', Pendaftaran::MINAT]] as $field => [$label, $pilihan])
                            <div>
                                <label for="{{ $field }}" class="mb-2 block text-sm font-bold text-putih">{{ $label }}</label>
                                <select id="{{ $field }}" name="{{ $field }}" required class="input" @error($field) aria-invalid="true" @enderror>
                                    <option value="" disabled @selected(! old($field))>Pilih</option>
                                    @foreach ($pilihan as $opsi)
                                        <option value="{{ $opsi }}" @selected(old($field) === $opsi)>{{ $opsi }}</option>
                                    @endforeach
                                </select>
                                @error($field) <p class="mt-2 text-sm text-kuning">{{ $message }}</p> @enderror
                            </div>
                        @endforeach

                        <div>
                            <label for="cabang" class="mb-2 block text-sm font-bold text-putih">Cabang</label>
                            <select id="cabang" name="cabang" required class="input" @error('cabang') aria-invalid="true" @enderror>
                                <option value="" disabled @selected(! old('cabang'))>Pilih</option>
                                @foreach ($cabang as $item)
                                    <option value="{{ $item->kode }}" @selected(old('cabang') === $item->kode)>{{ $item['nama'] }}</option>
                                @endforeach
                                <option value="online" @selected(old('cabang') === 'online')>Kelas Online</option>
                            </select>
                            @error('cabang') <p class="mt-2 text-sm text-kuning">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label for="catatan" class="mb-2 block text-sm font-bold text-putih">Catatan <span class="font-normal text-abu">(opsional)</span></label>
                        <textarea id="catatan" name="catatan" rows="3" class="input" placeholder="Contoh: kampus tujuan, jam yang cocok">{{ old('catatan', filled(request('paket')) ? 'Saya tertarik paket '.str(request('paket'))->limit(100).'.' : '') }}</textarea>
                        @error('catatan') <p class="mt-2 text-sm text-kuning">{{ $message }}</p> @enderror
                    </div>

                    <button type="submit" class="btn-cta w-full">Kirim &amp; lanjut ke WhatsApp</button>
                    <p class="text-xs">Data hanya dipakai admin Villa Merah untuk menghubungimu soal trial class.</p>
                </form>
            @endif
        </div>

        <aside class="grid content-start gap-4" aria-label="Alamat cabang">
            @foreach ($cabang as $item)
                <div class="kartu">
                    <h2 class="text-lg">{{ $item['nama'] }}</h2>
                    <p class="mt-2 text-sm">{{ $item['alamat'] }}</p>
                    <p class="mt-1 text-sm">Telp. {{ $item['telepon'] }}</p>
                    <div class="mt-4 flex flex-wrap gap-2">
                        <a href="https://wa.me/{{ $item['wa'] }}" class="btn-cta min-h-11 px-4 py-2 text-sm" target="_blank" rel="noopener">WhatsApp</a>
                        <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode('Villa Merah '.$item['alamat']) }}" class="btn-ghost min-h-11 px-4 py-2 text-sm" target="_blank" rel="noopener">Lihat peta</a>
                    </div>
                </div>
            @endforeach
            <p class="text-sm">Layanan: {{ Pengaturan::ambil('jam_layanan') }}</p>
        </aside>
    </section>
</x-layouts.app>
