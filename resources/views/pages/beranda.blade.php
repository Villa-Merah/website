<x-layouts.app>
    {{-- Hero: video latar di bawah header transparan (lihat layout & resources/js/app.js). --}}
    @php
        $ikonPoin = fn (string $poin): string => match (true) {
            str($poin)->lower()->contains(['cabang', 'online', 'kota']) => 'lokasi',
            str($poin)->lower()->contains(['siswa', 'kelas kecil', 'pengajar']) => 'orang',
            default => 'pensil',
        };
        // Bagian akhir judul/keterangan: tanpa spasi bila diawali tanda baca (mis. ".").
        $sambungJudul = fn (?string $akhir): string => blank($akhir) ? '' : (preg_match('/^[.,!?:;)]/', $akhir) ? $akhir : ' '.$akhir);
    @endphp
    @php
        // Video latar: unggahan admin (Pengaturan Situs → Pembuka → Video latar), atau video bawaan.
        $videoUnggahan = filled($hero['video'] ?? null);
        $jenisVideo = fn (string $path): string => str_ends_with(strtolower($path), '.webm') ? 'video/webm' : 'video/mp4';
        $videoDesktop = $videoUnggahan ? asset('storage/'.$hero['video']) : asset('videos/hero-2-1080.mp4');
        $videoHp = filled($hero['video_hp'] ?? null) ? asset('storage/'.$hero['video_hp']) : ($videoUnggahan ? null : asset('videos/hero-2-720.mp4'));
        $posterVideo = filled($hero['poster'] ?? null) ? asset('storage/'.$hero['poster']) : ($videoUnggahan ? null : asset('videos/hero-2-poster.webp'));
    @endphp
    <section class="relative isolate -mt-24 overflow-hidden" data-hero>
        <div class="absolute inset-0 -z-10 bg-navy-gelap" aria-hidden="true">
            @if ($posterVideo)
                <img src="{{ $posterVideo }}" alt="" width="1600" height="900" fetchpriority="high" class="size-full object-cover">
            @endif
            {{-- Diputar oleh JS, kecuali mode hemat data atau "kurangi gerakan" aktif. --}}
            <video class="absolute inset-0 size-full object-cover motion-reduce:hidden" muted loop playsinline preload="none" @if ($posterVideo) poster="{{ $posterVideo }}" @endif data-hero-video>
                @if ($videoHp)
                    <source src="{{ $videoHp }}" type="{{ $jenisVideo($videoHp) }}" media="(max-width: 767px)">
                @endif
                <source src="{{ $videoDesktop }}" type="{{ $jenisVideo($videoDesktop) }}">
            </video>
            {{-- Gelap di sisi teks (kiri bawah), video lebih terlihat di kanan atas. --}}
            <div class="absolute inset-0 bg-linear-to-tr from-navy-gelap via-navy-gelap/75 to-navy-terang/10 max-md:via-navy-gelap/80 max-md:to-navy-gelap/45"></div>
            <div class="absolute inset-x-0 top-0 h-32 bg-linear-to-b from-navy-gelap/70 to-transparent"></div>
            <div class="absolute inset-x-0 bottom-0 h-32 bg-linear-to-t from-navy-gelap to-transparent"></div>
        </div>

        {{-- Hero memenuhi satu layar: 100svh + bagian yang tertutup header (-mt-24 dikurangi tinggi header ±1.75rem) + tumpukan section gedung (-mt-10 / md:-mt-14). --}}
        <div class="mx-auto flex min-h-[calc(100svh+4.25rem)] max-w-6xl flex-col justify-center gap-10 px-4 pt-36 pb-32 md:min-h-[calc(100svh+5.25rem)] md:pb-40 lg:flex-row lg:items-center lg:justify-between">
            <div class="max-w-4xl">
                <span class="label md:px-4 md:py-1.5 md:text-sm">{{ $hero['label'] ?? '' }}</span>
                <h1 class="mt-5 text-[2.6rem] leading-[1.05] sm:text-6xl lg:text-7xl xl:text-[5rem]">
                    {{ $hero['judul_awal'] ?? '' }} <span class="sorot">{{ $hero['judul_sorot'] ?? '' }}</span> {{ $hero['judul_akhir'] ?? '' }}
                </h1>
                <p class="mt-6 max-w-2xl text-xl text-putih/85 md:text-2xl">{{ $hero['deskripsi'] ?? '' }}</p>

                <ul class="mt-8 flex flex-wrap gap-2">
                    @foreach ($hero['poin'] ?? [] as $poin)
                        <li class="inline-flex items-center gap-2 rounded-full border border-garis bg-navy-gelap/50 py-1.5 pr-4 pl-1.5 text-sm font-semibold md:py-2 md:pr-5 md:text-base text-putih backdrop-blur">
                            <span class="grid size-7 place-items-center rounded-full bg-kuning text-navy-gelap" aria-hidden="true">
                                @switch($ikonPoin($poin))
                                    @case('lokasi')
                                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s-7-5.6-7-11a7 7 0 0 1 14 0c0 5.4-7 11-7 11Z"/><circle cx="12" cy="10" r="2.5"/></svg>
                                        @break
                                    @case('orang')
                                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0M16 4.5a3.5 3.5 0 0 1 0 7M18 14a6.5 6.5 0 0 1 3.5 6"/></svg>
                                        @break
                                    @default
                                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20l1-4L16.5 4.5a2.1 2.1 0 0 1 3 3L8 19l-4 1Z"/><path d="M14.5 6.5l3 3"/></svg>
                                @endswitch
                            </span>
                            {{ $poin }}
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="grid w-full max-w-72 gap-3">
                @if (filled($hero['kartu_label'] ?? null))
                    <div class="kartu bg-navy-kartu/80 p-4 shadow-2xl shadow-navy-gelap backdrop-blur">
                        <p class="text-xs font-bold tracking-widest text-kuning uppercase">{{ $hero['kartu_label'] }}</p>
                        <p class="mt-1 text-sm text-putih">{{ $hero['kartu_isi'] ?? '' }}</p>
                    </div>
                @endif
            </div>
        </div>

        {{-- Penanda scroll --}}
        <a href="#sejarah" class="absolute bottom-20 left-1/2 hidden -translate-x-1/2 flex-col items-center gap-1 text-xs font-semibold text-putih/70 transition hover:text-kuning md:flex" aria-label="Gulir ke bagian berikutnya">
            <span>Gulir</span>
            <svg class="size-5 motion-safe:animate-bounce" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M6 13l6 6 6-6"/></svg>
        </a>

        {{-- Tombol jeda video (WCAG 2.2.2) --}}
        <button type="button" class="absolute right-4 bottom-16 hidden md:bottom-20 size-11 place-items-center rounded-full border border-garis bg-navy-gelap/70 text-putih backdrop-blur transition hover:border-kuning hover:text-kuning" aria-label="Jeda video latar" aria-pressed="false" data-hero-jeda>
            <svg class="size-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" data-ikon-jeda><path d="M7 5h3.5v14H7zM13.5 5H17v14h-3.5z"/></svg>
            <svg class="ml-0.5 hidden size-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" data-ikon-putar><path d="M8 5.14v13.72a1 1 0 0 0 1.5.86l11-6.86a1 1 0 0 0 0-1.72l-11-6.86A1 1 0 0 0 8 5.14Z"/></svg>
        </button>
    </section>


    {{-- 2. PUTIH: gedung bersejarah --}}
    {{-- Sudut atas membulat dan sedikit menumpuk hero agar peralihan navy ke putih tidak terpotong datar. --}}
    <section id="sejarah" class="section-terang relative z-10 -mt-10 rounded-t-[2rem] pt-24 pb-20 md:-mt-14 md:rounded-t-[3rem] md:pt-28 md:pb-24">
        <div class="mx-auto grid max-w-6xl gap-24 px-4">
            <div class="grid items-center gap-10 lg:grid-cols-2 lg:gap-16">
                <div class="aspect-square md:aspect-4/3">
                    @if (filled($sejarah['gambar'] ?? null))
                        <x-foto :path="$sejarah['gambar']" :alt="$sejarah['alt'] ?? ''" sizes="(min-width: 1024px) 50vw, 100vw" class="object-[50%_35%] shadow-2xl shadow-navy-gelap/25" />
                    @endif
                </div>
                <div>
                    <span class="label">{{ $sejarah['label'] ?? '' }}</span>
                    <h2 class="mt-4 text-3xl md:text-4xl">{{ $sejarah['judul'] ?? '' }}</h2>
                    <p class="mt-4 text-lg">{{ $sejarah['isi'] ?? '' }}</p>
                </div>
            </div>
        </div>
    </section>

    @php
        $statistikTerisi = collect($kelulusan['statistik'] ?? [])->filter(fn (array $statistik): bool => filled($statistik['nilai'] ?? null));
        $testimoniTerisi = $testimoni->filter(fn ($item): bool => filled($item['kutipan']));
    @endphp
    {{-- 3. NAVY: bukti (testimoni + data kelulusan) --}}
    <section class="py-20 md:py-24">
        <div class="mx-auto grid max-w-6xl gap-24 px-4">
            <div>
                <div class="flex flex-wrap items-end justify-between gap-6">
                    <x-section-heading :label="$teksTestimoni['label'] ?? ''">
                        {{ $teksTestimoni['judul_awal'] ?? '' }} <span class="sorot">{{ $teksTestimoni['judul_sorot'] ?? '' }}</span>{{ $sambungJudul($teksTestimoni['judul_akhir'] ?? '') }}
                    </x-section-heading>
                    @if (filled($teksTestimoni['tombol'] ?? null))
                        <a href="{{ route('testimoni') }}" class="btn-ghost">{{ $teksTestimoni['tombol'] }}</a>
                    @endif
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

            <div id="kelulusan" class="scroll-mt-24">
                <div class="flex flex-wrap items-end justify-between gap-6">
                    <x-section-heading label="Data kelulusan">
                        Alumni Villa Merah <span class="sorot">diterima</span> di kampus impiannya.
                        <x-slot:description>Rekap kelulusan seleksi {{ $kelulusan['periode'] ?? '' }}.</x-slot:description>
                    </x-section-heading>
                    <a href="{{ route('kelulusan') }}" class="btn-ghost">Data lengkap</a>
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

                @php
                    $kampusTujuan = array_filter($kelulusan['kampus'] ?? []);
                @endphp

                {{-- Infografis: dihitung otomatis dari data Alumni (lihat App\Support\InfografisKelulusan). --}}
                @if ($infografis['total'] > 0)
                    <div class="mt-10 grid gap-5 lg:grid-cols-2">
                        <x-grafik-batang judul="Kampus tujuan terbanyak" :data="$infografis['kampus']" :total="$infografis['total']" />
                        <div class="grid content-start gap-5">
                            <x-grafik-batang judul="Jalur penerimaan" :data="$infografis['jalur']" :total="$infografis['total']" />
                            <x-grafik-batang judul="Rumpun jurusan" :data="$infografis['rumpun']" :total="$infografis['total']" />
                        </div>
                    </div>
                    <p class="mt-3 text-xs text-abu">Dihitung dari {{ $infografis['total'] }} penerimaan; satu siswa bisa diterima di lebih dari satu kampus.</p>
                @endif

                <div @class(['mt-10 grid gap-8', 'lg:grid-cols-[0.8fr_1.2fr]' => $kampusTujuan !== [] && $infografis['total'] === 0])>
                    @if ($kampusTujuan !== [] && $infografis['total'] === 0)
                        <div>
                            <h3 class="text-lg">Kampus tujuan alumni</h3>
                            <ul class="mt-4 flex flex-wrap gap-2">
                                @foreach ($kampusTujuan as $kampus)
                                    <li class="rounded-lg border border-garis bg-navy-kartu px-3 py-1.5 text-sm font-semibold text-putih">{{ $kampus }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="overflow-x-auto rounded-xl border border-garis bg-navy-kartu shadow-sm">
                        <table class="w-full min-w-md text-left text-sm">
                            <caption class="sr-only">Daftar alumni yang diterima</caption>
                            <thead class="bg-kuning text-navy-gelap">
                                <tr>
                                    @foreach (['Nama', 'Sekolah', 'Kampus', 'Jurusan'] as $kolom)
                                        <th scope="col" class="px-4 py-3 font-extrabold">{{ $kolom }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-garis">
                                @foreach ($alumni as $orang)
                                    <tr>
                                        <th scope="row" class="px-4 py-3 font-bold text-putih">{{ $orang->nama }}</th>
                                        <td class="px-4 py-3">{{ $orang->sekolah ?: '–' }}</td>
                                        <td class="px-4 py-3 font-semibold text-putih">{{ $orang->kampus }}</td>
                                        <td class="px-4 py-3">{{ $orang->jurusan }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                @if ($jumlahPenerimaan > $alumni->count())
                    <a href="{{ route('kelulusan') }}" class="btn-cta mt-6">Lihat semua {{ $jumlahPenerimaan }} penerimaan &rarr;</a>
                @endif
            </div>
        </div>
    </section>

    {{-- 3b. NAVY: pilih program, menyambung bagian bukti, sebelum "Kenapa Villa Merah" --}}
    <section id="mulai" class="pb-20 md:pb-24">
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

    {{-- 4. PUTIH: kenapa Villa Merah --}}
    <section class="section-terang py-20 md:py-24">
        <div class="mx-auto grid max-w-6xl gap-24 px-4">
            <div>
                <x-section-heading :label="$alasan['label'] ?? null">
                    {{ $alasan['judul_awal'] ?? '' }} <span class="sorot">{{ $alasan['judul_sorot'] ?? '' }}</span> {{ $alasan['judul_akhir'] ?? '' }}
                </x-section-heading>

                <div class="mt-12 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    @php
                        // Foto bawaan per urutan kartu bila admin belum mengunggah foto sendiri.
                        $fotoAlasanBawaan = ['kelas-papan-figur', 'artcamp-materi-utbk', 'artcamp-membuat-maket', 'kelas-proporsi-wajah', 'kelas-latihan-mandiri', 'kelas-gambar-figur'];
                    @endphp
                    @foreach (array_values($alasan['item'] ?? []) as $nomor => $kartu)
                        <div class="kartu flex flex-col overflow-hidden p-0">
                            <div class="relative aspect-[4/3]">
                                <x-foto
                                    :path="filled($kartu['gambar'] ?? null) ? $kartu['gambar'] : 'images/'.$fotoAlasanBawaan[$nomor % count($fotoAlasanBawaan)]"
                                    :alt="($kartu['alt'] ?? null) ?: $kartu['judul']"
                                    sizes="(min-width: 1024px) 25vw, (min-width: 640px) 50vw, 100vw"
                                    class="absolute inset-0 rounded-none! border-0!"
                                />
                                <span class="absolute left-4 top-4 grid size-10 place-items-center rounded-lg bg-kuning font-extrabold text-navy-gelap shadow-lg">{{ $nomor + 1 }}</span>
                            </div>
                            <div class="p-6">
                                <h3 class="text-lg">{{ $kartu['judul'] }}</h3>
                                <p class="mt-2 text-sm">{{ $kartu['isi'] }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- Slider foto kegiatan (Galeri kategori "Kegiatan" yang tampil di beranda). Diatur resources/js/app.js. --}}
                @if ($galeriKegiatan->isNotEmpty())
                    @php
                        $rasioSlider = array_key_exists($alasan['slider_rasio'] ?? '', \App\Models\Galeri::RASIO_SLIDER) ? $alasan['slider_rasio'] : '21/9';
                        $rasioSliderHp = array_key_exists($alasan['slider_rasio_hp'] ?? '', \App\Models\Galeri::RASIO_SLIDER) ? $alasan['slider_rasio_hp'] : '16/9';
                        $fokusSlider = array_key_exists($alasan['slider_fokus'] ?? '', \App\Models\Galeri::FOKUS_SLIDER) ? $alasan['slider_fokus'] : 'center';
                    @endphp
                    <div class="relative mt-5" style="--rasio-slider: {{ $rasioSlider }}; --rasio-slider-hp: {{ $rasioSliderHp }}; --fokus-slider: {{ $fokusSlider }}" data-slider aria-roledescription="carousel" aria-label="Foto kegiatan Villa Merah">
                        <div class="flex snap-x snap-mandatory overflow-x-auto rounded-2xl [scrollbar-width:none] [&::-webkit-scrollbar]:hidden" data-slider-track tabindex="0">
                            @foreach ($galeriKegiatan as $foto)
                                <figure class="relative aspect-(--rasio-slider-hp) w-full shrink-0 snap-start md:aspect-(--rasio-slider)" data-slide aria-roledescription="slide" aria-label="{{ $loop->iteration }} dari {{ $loop->count }}">
                                    <x-foto :path="$foto->gambar" :alt="$foto->alt" sizes="(min-width: 1152px) 1152px, 100vw" :eager="false" class="rounded-none border-0 object-(--fokus-slider)" />
                                    @if (filled($foto->judul))
                                        <figcaption class="absolute bottom-4 left-4 rounded-lg bg-kuning px-3 py-1.5 text-sm font-bold text-navy-gelap shadow-lg">{{ $foto->judul }}</figcaption>
                                    @endif
                                </figure>
                            @endforeach
                        </div>

                        @if ($galeriKegiatan->count() > 1)
                            <button type="button" class="absolute top-1/2 left-3 grid size-11 -translate-y-1/2 place-items-center rounded-full bg-navy-gelap/70 text-white backdrop-blur transition hover:bg-kuning hover:text-navy-gelap" data-slider-sebelumnya aria-label="Foto sebelumnya">
                                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg>
                            </button>
                            <button type="button" class="absolute top-1/2 right-3 grid size-11 -translate-y-1/2 place-items-center rounded-full bg-navy-gelap/70 text-white backdrop-blur transition hover:bg-kuning hover:text-navy-gelap" data-slider-berikutnya aria-label="Foto berikutnya">
                                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>
                            </button>
                            <div class="mt-4 flex justify-center gap-2">
                                @foreach ($galeriKegiatan as $foto)
                                    <button type="button" class="h-2.5 w-2.5 rounded-full bg-navy-gelap/20 transition-all aria-[current=true]:w-7 aria-[current=true]:bg-kuning" data-slider-titik aria-label="Foto {{ $loop->iteration }}" @if ($loop->first) aria-current="true" @endif></button>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </section>

    {{-- 5. NAVY: visual (karya siswa + Art Camp) --}}
    <section class="py-20 md:py-24">
        <div class="mx-auto grid max-w-6xl gap-24 px-4">
            <div>
                <div class="flex flex-wrap items-end justify-between gap-6">
                    <x-section-heading :label="$teksKarya['label'] ?? ''">
                        {{ $teksKarya['judul_awal'] ?? '' }} <span class="sorot">{{ $teksKarya['judul_sorot'] ?? '' }}</span>{{ $sambungJudul($teksKarya['judul_akhir'] ?? '') }}
                    </x-section-heading>
                    @if (filled($teksKarya['tombol'] ?? null))
                        <a href="{{ route('galeri') }}" class="btn-ghost">{{ $teksKarya['tombol'] }}</a>
                    @endif
                </div>
                <div class="mt-12 grid grid-cols-2 gap-4 md:grid-cols-4">
                    @foreach ($karya as $item)
                        <a href="{{ route('galeri') }}#karya" class="group block aspect-3/4 overflow-hidden rounded-2xl">
                            <x-foto :path="$item->gambar" :alt="$item->alt" sizes="(min-width: 768px) 25vw, 50vw" class="bg-putih transition duration-500 group-hover:scale-105" />
                        </a>
                    @endforeach
                </div>
                @if (filled($teksKarya['keterangan_awal'] ?? null) || filled($teksKarya['keterangan_tebal'] ?? null) || filled($teksKarya['keterangan_akhir'] ?? null))
                    <p class="mt-4 text-sm">{{ $teksKarya['keterangan_awal'] ?? '' }} <span class="font-semibold text-putih">{{ $teksKarya['keterangan_tebal'] ?? '' }}</span>{{ $sambungJudul($teksKarya['keterangan_akhir'] ?? '') }}</p>
                @endif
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

    {{-- 6. PUTIH: artikel + FAQ, lalu pita CTA kuning --}}
    <section class="section-terang py-20 md:py-24">
        <div class="mx-auto grid max-w-6xl gap-24 px-4">
            <div id="panduan" class="scroll-mt-24">
                <div class="flex flex-wrap items-end justify-between gap-6">
                    <x-section-heading :label="$teksPanduan['label'] ?? ''">
                        {{ $teksPanduan['judul_awal'] ?? '' }} <span class="sorot">{{ $teksPanduan['judul_sorot'] ?? '' }}</span>{{ $sambungJudul($teksPanduan['judul_akhir'] ?? '') }}
                        @if (filled($teksPanduan['deskripsi'] ?? null))
                            <x-slot:description>{{ $teksPanduan['deskripsi'] }}</x-slot:description>
                        @endif
                    </x-section-heading>
                    @if ($artikel->isNotEmpty() && filled($teksPanduan['tombol'] ?? null))
                        <a href="{{ route('artikel.index') }}" class="btn-ghost">{{ $teksPanduan['tombol'] }}</a>
                    @endif
                </div>

                @if ($artikel->isNotEmpty())
                    <div class="mt-12 grid gap-5 md:grid-cols-3">
                        @foreach ($artikel as $item)
                            <x-kartu-artikel :artikel="$item" />
                        @endforeach
                    </div>
                @else
                    {{-- Belum ada artikel terbit: arahkan ke peta jalur masuk yang sudah ada. --}}
                    <div class="kartu mt-12 flex flex-col gap-6 md:flex-row md:items-center md:justify-between md:p-8">
                        <div class="max-w-xl">
                            <p class="text-xs font-bold tracking-widest text-kuning uppercase">Mulai dari sini</p>
                            <h3 class="mt-2 text-xl md:text-2xl">Peta jalur masuk: kapan portofolio, kapan tes gambar?</h3>
                            <p class="mt-2">SNBP, SNBT, dan seleksi mandiri punya bentuk penilaian yang berbeda. Kenali dulu sebelum mulai latihan.</p>
                        </div>
                        <a href="{{ route('jalur-masuk') }}" class="btn-cta shrink-0">Baca peta jalur masuk</a>
                    </div>
                @endif
            </div>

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
