<x-layouts.app>
    {{-- Hero --}}
    <section class="relative isolate -mt-px overflow-hidden">
        {{-- Video latar: diam (poster) bagi yang memilih kurangi gerakan. --}}
        <div class="absolute inset-0 -z-10" aria-hidden="true">
            <img src="{{ asset('videos/hero-poster.webp') }}" alt="" width="1600" height="900" fetchpriority="high" class="size-full object-cover">
            <video class="absolute inset-0 size-full object-cover motion-reduce:hidden" autoplay muted loop playsinline preload="auto" poster="{{ asset('videos/hero-poster.webp') }}">
                <source src="{{ asset('videos/hero-720.mp4') }}" type="video/mp4" media="(max-width: 767px)">
                <source src="{{ asset('videos/hero-1080.mp4') }}" type="video/mp4">
            </video>
            <div class="absolute inset-0 bg-linear-to-r from-navy-gelap/95 via-navy-gelap/75 to-navy-terang/40"></div>
            <div class="absolute inset-x-0 bottom-0 h-40 bg-linear-to-t from-navy-gelap to-transparent"></div>
        </div>

        <div class="mx-auto flex min-h-[min(78svh,52rem)] max-w-6xl flex-col justify-center gap-10 px-4 pt-16 pb-14 md:pt-24 lg:flex-row lg:items-end lg:justify-between">
        <div class="max-w-2xl">
            <span class="label">{{ $hero['label'] ?? '' }}</span>
            <h1 class="mt-5 text-4xl leading-[1.08] sm:text-5xl lg:text-6xl">
                {{ $hero['judul_awal'] ?? '' }} <span class="sorot">{{ $hero['judul_sorot'] ?? '' }}</span> {{ $hero['judul_akhir'] ?? '' }}
            </h1>
            <p class="mt-6 max-w-xl text-lg">
                {{ $hero['deskripsi'] ?? '' }}
            </p>
            <div class="mt-8 flex flex-wrap gap-3">
                <a href="{{ route('kontak') }}#daftar" class="btn-cta">Daftar Trial Class</a>
                <a href="{{ route('program') }}" class="btn-ghost">Lihat Program</a>
            </div>
            <ul class="mt-10 grid gap-3 text-sm sm:grid-cols-3">
                @foreach ($hero['poin'] ?? [] as $poin)
                    <li class="flex items-center gap-2"><span class="size-2 rounded-full bg-kuning" aria-hidden="true"></span>{{ $poin }}</li>
                @endforeach
            </ul>
        </div>

        <div class="grid w-full max-w-80 gap-3">
            <div class="grid grid-cols-3 gap-3 max-sm:hidden">
                @foreach (array_slice(array_values($hero['foto'] ?? []), 0, 3) as $foto)
                    <div class="aspect-square overflow-hidden rounded-xl border border-garis shadow-xl shadow-navy-gelap">
                        <x-foto :path="$foto['gambar']" :alt="$foto['alt']" sizes="100px" />
                    </div>
                @endforeach
            </div>
            @if (filled($hero['kartu_label'] ?? null))
                <div class="kartu bg-navy-kartu/85 p-4 shadow-2xl shadow-navy-gelap backdrop-blur">
                    <p class="text-xs font-bold tracking-widest text-kuning uppercase">{{ $hero['kartu_label'] }}</p>
                    <p class="mt-1 text-sm text-putih">{{ $hero['kartu_isi'] ?? '' }}</p>
                </div>
            @endif
        </div>
        </div>
    </section>

    {{-- 1. NAVY: pilih jalur, langsung setelah hero --}}
    <section class="pt-10 pb-20 md:pb-24">
        <div class="mx-auto max-w-6xl px-4">
            <x-section-heading :label="$pilihan['label'] ?? null" class="mx-auto text-center">
                {{ $pilihan['judul'] ?? '' }}
                @if (filled($pilihan['deskripsi'] ?? null))
                    <x-slot:description>{{ $pilihan['deskripsi'] }}</x-slot:description>
                @endif
            </x-section-heading>

            <div class="mt-12 grid gap-5 md:grid-cols-3">
                {{-- Kartu pertama disorot kuning sebagai program utama. --}}
                @foreach (array_values($pilihan['item'] ?? []) as $kartu)
                    <a href="{{ route('program') }}{{ filled($kartu['program'] ?? null) ? '#'.$kartu['program'] : '' }}"
                       @class(['kartu group flex flex-col transition hover:-translate-y-1', 'border-kuning bg-kuning shadow-2xl shadow-kuning/15' => $loop->first, 'hover:border-kuning' => ! $loop->first])>
                        <span @class(['text-xs font-bold tracking-widest uppercase', 'text-navy-gelap/70' => $loop->first, 'text-kuning' => ! $loop->first])>{{ $kartu['label'] }}</span>
                        <h3 @class(['mt-3 text-2xl', 'text-navy-gelap' => $loop->first])>{{ $kartu['judul'] }}</h3>
                        <p @class(['mt-3 grow', 'font-medium text-navy-gelap/85' => $loop->first])>{{ $kartu['isi'] }}</p>
                        <span @class(['mt-6 font-bold', 'text-navy-gelap' => $loop->first, 'text-putih group-hover:text-kuning' => ! $loop->first])>Lihat program &rarr;</span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 2. PUTIH: edukasi (jalur masuk + kenapa Villa Merah) --}}
    <section class="section-terang py-20 md:py-24">
        <div class="mx-auto grid max-w-6xl gap-24 px-4">
            <div class="grid gap-10 lg:grid-cols-[0.8fr_1.2fr]">
                <div>
                    <x-section-heading label="Penting dipahami">
                        Bentuk tes ditentukan <span class="sorot">jalur masuk</span>, bukan kampusnya.
                        <x-slot:description>Salah persiapan berarti waktu terbuang. Kenali dulu jalurmu.</x-slot:description>
                    </x-section-heading>
                    <a href="{{ route('jalur-masuk') }}" class="btn-ghost mt-8">Pelajari jalur masuk lengkap</a>
                </div>

                <ol class="grid gap-4 sm:grid-cols-2">
                    @foreach ($jalur as $nomor => $item)
                        <li class="kartu p-5">
                            <span class="grid size-9 place-items-center rounded-lg bg-kuning text-sm font-extrabold text-navy-gelap">0{{ $nomor + 1 }}</span>
                            <p class="mt-3 font-bold text-putih">{{ $item->nama }}</p>
                            <p class="mt-1 text-sm">{{ $item->penilaian }}</p>
                        </li>
                    @endforeach
                </ol>
            </div>

            <div>
                <x-section-heading :label="$alasan['label'] ?? null">
                    {{ $alasan['judul_awal'] ?? '' }} <span class="sorot">{{ $alasan['judul_sorot'] ?? '' }}</span> {{ $alasan['judul_akhir'] ?? '' }}
                </x-section-heading>

                <div class="mt-12 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach (array_values($alasan['item'] ?? []) as $nomor => $kartu)
                        <div class="kartu">
                            <span class="grid size-10 place-items-center rounded-lg bg-kuning font-extrabold text-navy-gelap">{{ $nomor + 1 }}</span>
                            <h3 class="mt-4 text-lg">{{ $kartu['judul'] }}</h3>
                            <p class="mt-2 text-sm">{{ $kartu['isi'] }}</p>
                        </div>
                    @endforeach
                </div>

                @if ($fotoKegiatan)
                    <div class="mt-5 aspect-21/9 max-md:aspect-video">
                        <x-foto :path="$fotoKegiatan->gambar" :alt="$fotoKegiatan->alt" sizes="(min-width: 1152px) 1152px, 100vw" />
                    </div>
                @endif
            </div>
        </div>
    </section>

    {{-- 3. NAVY: visual (karya siswa + Art Camp) --}}
    <section class="py-20 md:py-24">
        <div class="mx-auto grid max-w-6xl gap-24 px-4">
            <div>
                <div class="flex flex-wrap items-end justify-between gap-6">
                    <x-section-heading label="Karya siswa">
                        Dari coretan pertama sampai <span class="sorot">portofolio</span>.
                    </x-section-heading>
                    <a href="{{ route('galeri') }}" class="btn-ghost">Lihat galeri</a>
                </div>
                <div class="mt-12 grid grid-cols-2 gap-4 md:grid-cols-4">
                    @foreach ($karya as $item)
                        <a href="{{ route('galeri') }}#karya" class="group block aspect-3/4 overflow-hidden rounded-2xl">
                            <x-foto :path="$item->gambar" :alt="$item->alt" sizes="(min-width: 768px) 25vw, 50vw" class="bg-putih transition duration-500 group-hover:scale-105" />
                        </a>
                    @endforeach
                </div>
                <p class="mt-4 text-sm">Contoh karya <span class="font-semibold text-putih">gambar bercerita</span> siswa Villa Merah.</p>
            </div>

            <div>
                <div class="flex flex-wrap items-end justify-between gap-6">
                    <x-section-heading label="Art Camp">
                        Belajar, berkarya, dan <span class="sorot">kenal jalur masuk</span> dalam satu acara.
                        <x-slot:description>Sosialisasi SNPMB, try out skolastik, workshop maket dan melukis, serta sharing bersama seniman.</x-slot:description>
                    </x-section-heading>
                    <a href="{{ route('galeri') }}#art-camp" class="btn-ghost">Foto Art Camp</a>
                </div>
                <div class="mt-12 grid gap-4 md:grid-cols-3 md:grid-rows-2">
                    @foreach ($artCamp->values() as $urutan => $foto)
                        <figure @class(['group relative overflow-hidden rounded-2xl', 'aspect-video md:col-span-2 md:row-span-2 md:aspect-auto' => $urutan === 0, 'aspect-video' => $urutan > 0])>
                            <x-foto :path="$foto->gambar" :alt="$foto->alt" :sizes="$urutan === 0 ? '(min-width: 768px) 66vw, 100vw' : '(min-width: 768px) 33vw, 100vw'" class="transition duration-500 group-hover:scale-105" />
                            <figcaption class="absolute bottom-3 left-3 rounded-lg bg-kuning px-3 py-1.5 text-sm font-bold text-navy-gelap shadow-lg">{{ $foto->judul }}</figcaption>
                        </figure>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- 4. PUTIH: bukti (data kelulusan + testimoni) --}}
    @php
        $statistikTerisi = collect($kelulusan['statistik'] ?? [])->filter(fn (array $statistik): bool => filled($statistik['nilai'] ?? null));
        $testimoniTerisi = $testimoni->filter(fn ($item): bool => filled($item['kutipan']));
    @endphp
    <section id="kelulusan" class="section-terang py-20 md:py-24">
        <div class="mx-auto grid max-w-6xl gap-24 px-4">
            <div>
                <div class="flex flex-wrap items-end justify-between gap-6">
                    <x-section-heading label="Data kelulusan">
                        Alumni Villa Merah <span class="sorot">diterima</span> di kampus impiannya.
                        <x-slot:description>Rekap kelulusan seleksi {{ $kelulusan['periode'] ?? '' }}.</x-slot:description>
                    </x-section-heading>
                    <a href="{{ route('testimoni') }}" class="btn-ghost">Cerita alumni</a>
                </div>

                {{-- Angka yang belum diisi di admin tidak ditampilkan. --}}
                @if ($statistikTerisi->isNotEmpty())
                    <dl class="mt-12 grid grid-cols-2 gap-4 lg:grid-cols-4">
                        @foreach ($statistikTerisi as $statistik)
                            <div class="kartu p-5">
                                <dt class="text-sm">{{ $statistik['label'] }}</dt>
                                <dd class="mt-2 text-4xl font-extrabold text-putih">{{ $statistik['nilai'] }}</dd>
                                <span class="mt-3 block h-1 w-10 rounded-full bg-kuning" aria-hidden="true"></span>
                            </div>
                        @endforeach
                    </dl>
                @endif

                <div class="mt-10 grid gap-8 lg:grid-cols-[0.8fr_1.2fr]">
                    <div>
                        <h3 class="text-lg">Kampus tujuan alumni</h3>
                        <ul class="mt-4 flex flex-wrap gap-2">
                            @foreach ($kelulusan['kampus'] ?? [] as $kampus)
                                <li class="rounded-lg border border-garis bg-navy-kartu px-3 py-1.5 text-sm font-semibold text-putih">{{ $kampus }}</li>
                            @endforeach
                        </ul>
                    </div>

                    <div class="overflow-x-auto rounded-xl border border-garis bg-navy-kartu shadow-sm">
                        <table class="w-full min-w-md text-left text-sm">
                            <caption class="sr-only">Daftar alumni yang diterima</caption>
                            <thead class="bg-kuning text-navy-gelap">
                                <tr>
                                    @foreach (['Nama', 'Kampus', 'Jurusan', 'Jalur', 'Tahun'] as $kolom)
                                        <th scope="col" class="px-4 py-3 font-extrabold">{{ $kolom }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-garis">
                                @foreach ($alumni as $orang)
                                    <tr>
                                        <th scope="row" class="px-4 py-3 font-bold text-putih">{{ $orang->nama }}</th>
                                        <td class="px-4 py-3">{{ $orang->kampus }}</td>
                                        <td class="px-4 py-3">{{ $orang->jurusan }}</td>
                                        <td class="px-4 py-3">{{ $orang->jalur }}</td>
                                        <td class="px-4 py-3">{{ $orang->tahun }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div>
                <div class="flex flex-wrap items-end justify-between gap-6">
                    <x-section-heading label="Kata alumni">
                        Mereka sudah sampai di <span class="sorot">kampus impian</span>.
                    </x-section-heading>
                    <a href="{{ route('testimoni') }}" class="btn-ghost">Semua testimoni</a>
                </div>
                <div class="mt-12 grid gap-5 md:grid-cols-3">
                    @foreach ($video as $item)
                        <x-youtube :id="$item->youtube_id" :judul="$item->judul" :label="$item->label" />
                    @endforeach
                </div>

                {{-- Testimoni tanpa kutipan tidak ditampilkan di beranda. --}}
                @if ($testimoniTerisi->isNotEmpty())
                    <div class="mt-5 grid gap-5 md:grid-cols-3">
                        @foreach ($testimoniTerisi as $item)
                            @include('pages.partials.kartu-testimoni', ['testimoni' => $item])
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </section>

    {{-- 5. NAVY: penutup (gedung, artikel, FAQ) lalu pita CTA kuning --}}
    <section class="py-20 md:py-24">
        <div class="mx-auto grid max-w-6xl gap-24 px-4">
            <div class="grid items-center gap-10 lg:grid-cols-2 lg:gap-16">
                <div class="aspect-square md:aspect-4/3">
                    @if (filled($sejarah['gambar'] ?? null))
                        <x-foto :path="$sejarah['gambar']" :alt="$sejarah['alt'] ?? ''" sizes="(min-width: 1024px) 50vw, 100vw" class="object-[50%_35%]" />
                    @endif
                </div>
                <div>
                    <span class="label">{{ $sejarah['label'] ?? '' }}</span>
                    <h2 class="mt-4 text-3xl md:text-4xl">{{ $sejarah['judul'] ?? '' }}</h2>
                    <p class="mt-4 text-lg">{{ $sejarah['isi'] ?? '' }}</p>
                </div>
            </div>

            @if ($artikel->isNotEmpty())
                <div>
                    <div class="flex flex-wrap items-end justify-between gap-6">
                        <x-section-heading label="Artikel">
                            Info terbaru seputar <span class="sorot">jalur masuk</span> dan portofolio.
                        </x-section-heading>
                        <a href="{{ route('artikel.index') }}" class="btn-ghost">Semua artikel</a>
                    </div>
                    <div class="mt-12 grid gap-5 md:grid-cols-3">
                        @foreach ($artikel as $item)
                            <x-kartu-artikel :artikel="$item" />
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="mx-auto w-full max-w-3xl">
                <x-section-heading label="FAQ" class="mx-auto text-center">Pertanyaan yang sering muncul</x-section-heading>
                <div class="mt-10 grid gap-3">
                    @foreach ($faq as $item)
                        <details class="kartu group p-0">
                            <summary class="flex cursor-pointer list-none items-center justify-between gap-4 p-5 font-bold text-putih">
                                {{ $item->tanya }}
                                <span class="grid size-8 shrink-0 place-items-center rounded-full bg-kuning text-xl text-navy-gelap transition group-open:rotate-45" aria-hidden="true">+</span>
                            </summary>
                            <p class="px-5 pb-5">{{ $item->jawab }}</p>
                        </details>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    <x-cta-trial />
</x-layouts.app>
