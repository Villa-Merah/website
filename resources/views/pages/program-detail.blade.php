@php
    $induk = $program->induk;
    // Turunan mewarisi isi program utama untuk bagian yang belum diisi sendiri.
    $d = array_merge($induk?->detail ?? [], array_filter($program->detail ?? [], fn ($nilai): bool => filled($nilai)));
    $kolom = fn (string $nama) => $program->{$nama} ?: $induk?->{$nama};
    $baris = fn (string $kunci): array => array_values(array_filter(array_map('trim', preg_split('/\R/', (string) ($d[$kunci] ?? '')) ?: [])));
    $urlWa = fn (string $pesan): ?string => $waUtama ? 'https://wa.me/'.$waUtama.'?text='.rawurlencode($pesan) : null;
    $waProgram = $urlWa('Halo Villa Merah, saya ingin tanya program '.$program->judul.'.');
    $biaya = $program->biaya ?: 'Hubungi kami';
    $info = array_filter([
        ...$program->spesifikasi(),
        'Lokasi' => $d['lokasi'] ?? null,
        'Format' => $kolom('format'),
        'Jalur seleksi' => $kolom('jalur'),
    ], fn ($nilai): bool => filled($nilai));
    $diskon = $program->diskon();
    $urlDaftar = fn (\App\Models\Program $paket): string => route('kontak', ['paket' => $paket->induk ? $paket->induk->judul.' – '.$paket->judul : $paket->judul]).'#daftar';
    $cocok = $baris('cocok');
    $fasilitas = $baris('fasilitas');
    $kurikulum = array_values(array_filter($d['kurikulum'] ?? [], fn ($m): bool => filled($m['judul'] ?? null)));
    $paketHarga = array_values(array_filter($d['paket_harga'] ?? [], fn ($p): bool => filled($p['nama'] ?? null)));
    $faq = array_values(array_filter($d['faq'] ?? [], fn ($f): bool => filled($f['tanya'] ?? null) && filled($f['jawab'] ?? null)));

    $schemaKursus = [
        '@context' => 'https://schema.org',
        '@type' => 'Course',
        'name' => $program->judul,
        'description' => $d['deskripsi'] ?? $program->ringkasan(),
        'provider' => ['@type' => 'EducationalOrganization', 'name' => 'Bimbel Gambar Villa Merah', 'url' => url('/')],
    ];
@endphp

<x-layouts.app :title="$induk ? $program->judul.' · '.$induk->judul : $program->judul" :description="str($d['deskripsi'] ?? $program->ringkasan())->limit(155)->toString()">
    <script type="application/ld+json">{!! json_encode($schemaKursus, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>

    {{-- Pembuka + kartu ringkas --}}
    <section class="mx-auto max-w-6xl px-4 pt-10 md:pt-14">
        <nav class="text-sm" aria-label="Breadcrumb">
            <ol class="flex flex-wrap items-center gap-2">
                <li><a href="{{ route('beranda') }}" class="hover:text-kuning">Beranda</a></li>
                <li aria-hidden="true">/</li>
                <li><a href="{{ route('program') }}" class="hover:text-kuning">Program</a></li>
                <li aria-hidden="true">/</li>
                @if ($induk)
                    <li><a href="{{ route('program.detail', $induk) }}" class="hover:text-kuning">{{ $induk->judul }}</a></li>
                    <li aria-hidden="true">/</li>
                @endif
                <li class="text-putih" aria-current="page">{{ $program->judul }}</li>
            </ol>
        </nav>

        <div class="mt-6 grid items-start gap-8 lg:grid-cols-[1fr_22rem]">
            <div>
                <ul class="flex flex-wrap gap-2" aria-label="Ringkasan">
                    @foreach (array_filter([$program->kategori, $kolom('untuk'), $kolom('format'), $d['angkatan'] ?? null, $program->label]) as $tag)
                        <li class="rounded-full border border-garis bg-navy-kartu px-3 py-1 text-xs font-semibold text-putih">{{ $tag }}</li>
                    @endforeach
                </ul>
                <h1 class="mt-5 text-4xl leading-tight md:text-5xl">{{ $program->judul }}</h1>
                <p class="mt-5 max-w-2xl text-lg">{{ ($program->detail['deskripsi'] ?? null) ?: ($program->ringkas ?: ($d['deskripsi'] ?? $program->ringkasan())) }}</p>
                @if ($induk)
                    <p class="mt-3 text-sm">Bagian dari program <a href="{{ route('program.detail', $induk) }}" class="font-semibold text-kuning hover:underline">{{ $induk->judul }}</a>.</p>
                @endif

                @if ($program->sorotan)
                    <p class="mt-5 inline-block rounded-xl border border-kuning/40 bg-kuning/10 px-4 py-3 text-sm font-semibold text-putih">{{ $program->sorotan }}</p>
                @endif

                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="{{ $urlDaftar($program) }}" class="btn-cta">Daftar program ini</a>
                    @if ($program->turunan->isNotEmpty())
                        <a href="#paket" class="btn-ghost">Lihat paket</a>
                    @endif
                    @if ($waProgram)
                        <a href="{{ $waProgram }}" class="btn-ghost" target="_blank" rel="noopener">Tanya via WhatsApp</a>
                    @endif
                </div>

                @if ($program->turunan->isEmpty() && ! empty($program->paket))
                    <div class="mt-8">
                        <p class="text-xs font-bold tracking-widest text-kuning uppercase">Pilihan kelas</p>
                        <ul class="mt-3 flex flex-wrap gap-2">
                            @foreach ($program->paket as $paket)
                                <li class="rounded-lg border border-garis bg-navy-gelap px-3 py-1.5 text-sm text-putih">{{ $paket }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>

            <aside class="kartu lg:sticky lg:top-24" aria-label="Biaya dan info program">
                <p class="text-sm">Biaya program</p>
                <p class="mt-1 text-3xl font-extrabold text-kuning">{{ $biaya }}</p>
                @if (filled($d['catatan_biaya'] ?? null))
                    <p class="mt-1 text-sm">{{ $d['catatan_biaya'] }}</p>
                @endif
                @if ($diskon)
                    <p class="mt-3 rounded-xl bg-kuning px-3 py-2 text-sm font-bold text-navy-gelap">Diskon spesial {{ $diskon['nominal'] }}<span class="block text-xs font-semibold">{{ $diskon['keterangan'] }}</span></p>
                @endif

                @if ($info !== [])
                    <dl class="mt-5 grid gap-3 border-t border-garis pt-5 text-sm">
                        @foreach ($info as $label => $nilai)
                            <div class="flex justify-between gap-4">
                                <dt>{{ $label }}</dt>
                                <dd class="text-right font-semibold text-putih">{{ $nilai }}</dd>
                            </div>
                        @endforeach
                    </dl>
                @endif

                <a href="{{ $urlDaftar($program) }}" class="btn-cta mt-6 w-full">Daftar Sekarang</a>
                <p class="mt-2 text-center text-xs">Biaya & jadwal terbaru dikonfirmasi admin cabang.</p>
            </aside>
        </div>
    </section>

    {{-- Brosur program --}}
    @if (! empty($program->brosur))
        <section class="mx-auto mt-16 max-w-6xl px-4" id="brosur">
            <x-section-heading label="Brosur">Info lengkap <span class="sorot">{{ $program->judul }}</span>
                <x-slot:description>Klik gambar untuk melihat ukuran penuh.</x-slot:description>
            </x-section-heading>
            <div @class(['mt-8 grid gap-5', 'sm:grid-cols-2' => count($program->brosur) > 1, 'lg:grid-cols-3' => count($program->brosur) > 2, 'max-w-md' => count($program->brosur) === 1])>
                @foreach ($program->brosur as $brosur)
                    <figure class="group">
                        <a href="{{ asset($brosur['gambar'].'-1600.webp') }}" target="_blank" rel="noopener" class="block overflow-hidden rounded-2xl border border-garis bg-navy-kartu transition hover:border-kuning"
                           aria-label="Buka brosur {{ $brosur['label'] ?? $program->judul }} ukuran penuh">
                            <x-foto :path="$brosur['gambar']" :alt="$brosur['alt'] ?? 'Brosur '.$program->judul" sizes="(min-width: 1024px) 33vw, (min-width: 640px) 50vw, 100vw" class="h-auto rounded-none border-0 transition duration-500 group-hover:scale-[1.02]" />
                        </a>
                        @if (filled($brosur['label'] ?? null))
                            <figcaption class="mt-2 text-sm font-semibold text-putih">{{ $brosur['label'] }}</figcaption>
                        @endif
                    </figure>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Pilihan paket (program turunan): kartu bertumpuk berisi brosur, spesifikasi, investasi, dan diskon. --}}
    @if ($program->turunan->isNotEmpty())
        <section class="mx-auto mt-16 max-w-6xl scroll-mt-24 px-4" id="paket">
            <x-section-heading label="Pilihan paket">Paket <span class="sorot">{{ $program->judul }}</span>
                <x-slot:description>Ketuk brosur untuk memperbesar, atau tanyakan jadwal terbaru ke admin cabang.</x-slot:description>
            </x-section-heading>

            @if ($program->turunan->count() > 1)
                <nav class="mt-6 flex flex-wrap gap-2" aria-label="Lompat ke paket">
                    @foreach ($program->turunan as $turunan)
                        <a href="#paket-{{ $turunan->kode }}" class="rounded-full border border-garis bg-navy-kartu px-4 py-2 text-sm font-semibold text-putih transition hover:border-kuning hover:text-kuning">{{ $turunan->judul }}</a>
                    @endforeach
                </nav>
            @endif

            <div class="mt-8 grid gap-6">
                @foreach ($program->turunan as $turunan)
                    @php
                        $spesifikasi = $turunan->spesifikasi();
                        $diskonPaket = $turunan->diskon();
                        $fasilitasPaket = $turunan->daftarBaris('fasilitas');
                    @endphp
                    <article id="paket-{{ $turunan->kode }}" @class(['kartu grid scroll-mt-24 gap-6 md:p-8', 'md:grid-cols-[16rem_1fr] lg:grid-cols-[18rem_1fr]' => ! empty($turunan->brosur)])>
                        @if (! empty($turunan->brosur))
                            <a href="{{ asset($turunan->brosur[0]['gambar'].'-1600.webp') }}" target="_blank" rel="noopener" class="group block self-start overflow-hidden rounded-xl border border-garis transition hover:border-kuning" aria-label="Buka brosur {{ $turunan->judul }} ukuran penuh">
                                <x-foto :path="$turunan->brosur[0]['gambar']" :alt="$turunan->brosur[0]['alt'] ?? 'Brosur '.$turunan->judul" sizes="(min-width: 768px) 18rem, 100vw" class="h-auto rounded-none border-0 transition duration-500 group-hover:scale-[1.02]" />
                            </a>
                        @endif

                        <div class="flex min-w-0 flex-col">
                            @if (filled($turunan->label))
                                <span class="self-start rounded-full bg-kuning px-3 py-1 text-xs font-extrabold text-navy-gelap uppercase">{{ $turunan->label }}</span>
                            @endif
                            <h3 class="mt-3 text-2xl md:text-3xl">{{ $turunan->judul }}</h3>
                            @if (filled($turunan->ringkas))
                                <p class="mt-2">{{ $turunan->ringkas }}</p>
                            @endif

                            @if ($spesifikasi !== [])
                                <dl class="mt-5 grid gap-x-6 gap-y-3 border-t border-garis pt-5 text-sm sm:grid-cols-2">
                                    @foreach ($spesifikasi as $label => $nilai)
                                        <div class="flex justify-between gap-3 border-b border-garis/60 pb-2">
                                            <dt>{{ $label }}</dt>
                                            <dd class="text-right font-semibold text-putih">{{ $nilai }}</dd>
                                        </div>
                                    @endforeach
                                </dl>
                            @endif

                            <div class="mt-6 flex flex-wrap items-end justify-between gap-4">
                                <div>
                                    <p class="text-xs font-bold tracking-widest text-abu uppercase">Investasi</p>
                                    <p class="text-3xl font-extrabold text-kuning">{{ $turunan->biaya ?: 'Hubungi kami' }}</p>
                                </div>
                                @if ($diskonPaket)
                                    <p class="rounded-xl bg-kuning px-4 py-2 text-navy-gelap">
                                        <span class="block text-xs font-bold uppercase">Diskon spesial</span>
                                        <span class="block text-xl font-extrabold">{{ $diskonPaket['nominal'] }}</span>
                                        <span class="block text-xs font-semibold">{{ $diskonPaket['keterangan'] }}</span>
                                    </p>
                                @endif
                            </div>

                            @if ($fasilitasPaket !== [])
                                <details class="group mt-5 rounded-xl border border-garis bg-navy-gelap/60">
                                    <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-4 py-3 text-sm font-bold text-putih">
                                        Lihat fasilitas belajar
                                        <svg class="size-4 transition group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                                    </summary>
                                    <ul class="grid gap-2 px-4 pb-4 text-sm sm:grid-cols-2">
                                        @foreach ($fasilitasPaket as $baris)
                                            <li class="flex gap-2"><span class="font-extrabold text-kuning" aria-hidden="true">✓</span><span class="text-putih">{{ $baris }}</span></li>
                                        @endforeach
                                    </ul>
                                </details>
                            @endif

                            <div class="mt-6 flex flex-wrap gap-3">
                                <a href="{{ $urlDaftar($turunan) }}" class="btn-cta">Daftar paket ini</a>
                                <a href="{{ route('program.detail', $turunan) }}" class="btn-ghost">Lihat detail</a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
            <p class="mt-4 text-sm">Biaya, jadwal, dan diskon dapat berubah. Konfirmasi ke admin cabang sebelum membayar.</p>
        </section>
    @endif

    {{-- Cocok jika kamu… --}}
    @if ($cocok !== [])
        <section class="mx-auto mt-16 max-w-6xl px-4">
            <x-section-heading label="Untuk siapa">Cocok jika <span class="sorot">kamu…</span></x-section-heading>
            <ul class="mt-8 grid gap-3 sm:grid-cols-2">
                @foreach ($cocok as $baris)
                    <li class="kartu flex gap-3 p-4">
                        <span class="mt-0.5 grid size-6 shrink-0 place-items-center rounded-full bg-kuning text-sm font-extrabold text-navy-gelap" aria-hidden="true">✓</span>
                        <span class="text-putih">{{ $baris }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    {{-- Kurikulum --}}
    @if ($kurikulum !== [])
        <section class="mx-auto mt-16 max-w-6xl px-4">
            <x-section-heading label="Kurikulum">Apa yang <span class="sorot">dipelajari</span>
                @if (filled($d['kurikulum_intro'] ?? null))
                    <x-slot:description>{{ $d['kurikulum_intro'] }}</x-slot:description>
                @endif
            </x-section-heading>
            <ol class="mt-8 grid gap-4 md:grid-cols-2">
                @foreach ($kurikulum as $modul)
                    <li class="kartu flex gap-4">
                        <span class="grid size-10 shrink-0 place-items-center rounded-lg bg-kuning font-extrabold text-navy-gelap">{{ $loop->iteration }}</span>
                        <div>
                            <h3 class="text-lg">{{ $modul['judul'] }}</h3>
                            @if (filled($modul['isi'] ?? null))
                                <p class="mt-1 text-sm">{{ $modul['isi'] }}</p>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ol>
        </section>
    @endif

    {{-- Fasilitas --}}
    @if ($fasilitas !== [])
        <section class="mx-auto mt-16 max-w-6xl px-4">
            <x-section-heading label="Fasilitas">Yang kamu <span class="sorot">dapatkan</span></x-section-heading>
            <ul class="mt-8 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($fasilitas as $baris)
                    <li class="flex gap-3 rounded-xl border border-garis bg-navy-gelap/60 p-4">
                        <span class="font-extrabold text-kuning" aria-hidden="true">✓</span>
                        <span class="text-putih">{{ $baris }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    {{-- Pilihan paket & harga --}}
    @if ($paketHarga !== [])
        <section class="mx-auto mt-16 max-w-6xl px-4">
            <x-section-heading label="Pilihan paket">Sesuaikan dengan <span class="sorot">kebutuhan</span></x-section-heading>
            <div class="mt-8 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($paketHarga as $paket)
                    <article @class(['kartu flex flex-col', 'border-kuning' => $loop->first])>
                        <div class="flex items-start justify-between gap-3">
                            <h3 class="text-xl">{{ $paket['nama'] }}</h3>
                            @if (filled($paket['label'] ?? null))
                                <span class="shrink-0 rounded-full bg-kuning px-2.5 py-0.5 text-xs font-extrabold text-navy-gelap uppercase">{{ $paket['label'] }}</span>
                            @endif
                        </div>
                        @if (filled($paket['isi'] ?? null))
                            <p class="mt-2 grow text-sm">{{ $paket['isi'] }}</p>
                        @endif
                        <p class="mt-4 text-2xl font-extrabold text-kuning">{{ $paket['harga'] ?? null ?: 'Hubungi kami' }}</p>
                        @if (filled($paket['harga'] ?? null))
                            <a href="{{ route('kontak') }}#daftar" class="btn-cta mt-4">Daftar</a>
                        @elseif ($wa = $urlWa('Halo Villa Merah, saya ingin tanya harga '.$paket['nama'].'.'))
                            <a href="{{ $wa }}" class="btn-ghost mt-4" target="_blank" rel="noopener">Tanya harga</a>
                        @endif
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    {{-- FAQ program --}}
    @if ($faq !== [])
        <section class="mx-auto mt-16 max-w-3xl px-4">
            <x-section-heading label="FAQ program">Pertanyaan <span class="sorot">umum</span></x-section-heading>
            <div class="mt-8 grid gap-3">
                @foreach ($faq as $item)
                    <details class="kartu group p-0">
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-4 p-5 font-bold text-putih">
                            {{ $item['tanya'] }}
                            <span class="grid size-8 shrink-0 place-items-center rounded-full bg-kuning text-xl text-navy-gelap transition group-open:rotate-45" aria-hidden="true">+</span>
                        </summary>
                        <p class="px-5 pb-5">{{ $item['jawab'] }}</p>
                    </details>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Testimoni --}}
    @if (filled($d['testimoni_kutipan'] ?? null))
        <section class="mx-auto mt-16 max-w-3xl px-4">
            <figure class="kartu md:p-8">
                <blockquote class="text-xl text-putih italic">“{{ $d['testimoni_kutipan'] }}”</blockquote>
                @if (filled($d['testimoni_nama'] ?? null))
                    <figcaption class="mt-4">
                        <span class="block font-bold text-kuning">{{ $d['testimoni_nama'] }}</span>
                        @if (filled($d['testimoni_keterangan'] ?? null))
                            <span class="block text-sm">{{ $d['testimoni_keterangan'] }}</span>
                        @endif
                    </figcaption>
                @endif
            </figure>
        </section>
    @endif

    {{-- Karya siswa --}}
    @if ($karya->isNotEmpty())
        <section class="mx-auto mt-16 max-w-6xl px-4">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <x-section-heading label="Karya siswa">Hasil belajar di <span class="sorot">Villa Merah</span></x-section-heading>
                <a href="{{ route('galeri') }}#karya" class="btn-ghost">Lihat galeri</a>
            </div>
            <div class="mt-8 grid grid-cols-2 gap-4 md:grid-cols-4">
                @foreach ($karya as $item)
                    <a href="{{ route('galeri') }}#karya" class="group block aspect-3/4 overflow-hidden rounded-2xl">
                        <x-foto :path="$item->gambar" :alt="$item->alt" sizes="(min-width: 768px) 25vw, 50vw" class="bg-putih transition duration-500 group-hover:scale-105" />
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Program terkait --}}
    @if ($terkait->isNotEmpty())
        <section class="mx-auto mt-16 max-w-6xl px-4">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <h2 class="text-2xl md:text-3xl">{{ $induk ? 'Pilihan kelas lain' : 'Program terkait' }}</h2>
                <a href="{{ route('program') }}" class="font-bold text-kuning hover:underline">Semua program →</a>
            </div>
            <div class="mt-6 grid gap-5 md:grid-cols-3">
                @foreach ($terkait as $item)
                    <a href="{{ route('program.detail', $item) }}" class="kartu group transition hover:-translate-y-1 hover:border-kuning">
                        <span class="text-xs font-bold tracking-widest text-kuning uppercase">{{ $item->untuk ?: $item->kategori }}</span>
                        <h3 class="mt-2 text-lg group-hover:text-kuning">{{ $item->judul }}</h3>
                        <p class="mt-2 text-sm">{{ str($item->ringkasan())->limit(90) }}</p>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    <x-cta-trial />

    {{-- Bilah bawah di HP: harga + tombol daftar selalu terlihat. --}}
    <div class="fixed inset-x-0 bottom-0 z-30 border-t border-garis bg-navy-gelap/95 px-4 py-3 backdrop-blur lg:hidden">
        <div class="mx-auto flex max-w-6xl items-center justify-between gap-3">
            <div class="min-w-0">
                <p class="truncate text-xs">{{ $program->judul }}</p>
                <p class="font-extrabold text-kuning">{{ $biaya }}</p>
            </div>
            <a href="{{ route('kontak') }}#daftar" class="btn-cta min-h-11 shrink-0 px-5 py-2">Daftar</a>
        </div>
    </div>
    <div class="h-20 lg:hidden" aria-hidden="true"></div>
</x-layouts.app>
