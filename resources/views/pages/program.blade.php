@php
    // Kategori → metode (urutan Offline, Online, Hybrid; tanpa metode di akhir) → program utama (Reguler/Intensif) beserta turunannya.
    $urutanMetode = array_keys(\App\Models\Program::METODE);
    $perKategori = $program->groupBy('kategori')->map(fn ($daftar) => $daftar
        ->groupBy(fn ($item): string => (string) $item->metode)
        ->sortBy(fn ($grup, string $metode): int => ($posisi = array_search($metode, $urutanMetode, true)) === false ? 99 : $posisi));
    $urlWa = fn (string $pesan): ?string => $waUtama ? 'https://wa.me/'.$waUtama.'?text='.rawurlencode($pesan) : null;
@endphp

<x-layouts.app title="Program Bimbel" description="Program bimbel gambar Villa Merah untuk Seni Rupa & Desain dan Arsitektur: bandingkan jalur seleksi, format belajar, durasi, dan biaya.">
    {{-- Pembuka --}}
    <section class="mx-auto max-w-6xl px-4 pt-14 md:pt-20">
        <x-section-heading label="Semua program" as="h1">
            {{ $halaman['judul_awal'] ?? 'Program sesuai' }} <span class="sorot">{{ $halaman['judul_sorot'] ?? 'kelas, jurusan, dan jalurmu.' }}</span>
            @if (filled($halaman['deskripsi'] ?? null))
                <x-slot:description>{{ $halaman['deskripsi'] }}</x-slot:description>
            @endif
        </x-section-heading>

        @if (filled($halaman['konsultasi_judul'] ?? null) && $urlWa('x'))
            <div class="kartu mt-8 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="font-bold text-putih">{{ $halaman['konsultasi_judul'] }}</p>
                    @if (filled($halaman['konsultasi_isi'] ?? null))
                        <p class="mt-1 text-sm">{{ $halaman['konsultasi_isi'] }}</p>
                    @endif
                </div>
                <a href="{{ $urlWa('Halo Villa Merah, saya ingin konsultasi pemilihan program.') }}" class="btn-cta shrink-0" target="_blank" rel="noopener">Chat WhatsApp</a>
            </div>
        @endif

        <nav class="mt-8 flex flex-wrap gap-2" aria-label="Lompat ke kategori">
            @foreach ($perKategori->keys() as $kategori)
                <a href="#{{ str($kategori)->slug() }}" class="rounded-full border border-garis bg-navy-kartu px-4 py-2 text-sm font-semibold text-putih transition hover:border-kuning hover:text-kuning">{{ $kategori }}</a>
            @endforeach
            @if (! empty($halaman['panduan']))
                <a href="#panduan" class="rounded-full border border-garis bg-navy-kartu px-4 py-2 text-sm font-semibold text-putih transition hover:border-kuning hover:text-kuning">Panduan memilih</a>
            @endif
        </nav>
    </section>

    {{-- Tabel perbandingan per kategori, dikelompokkan per metode belajar --}}
    @foreach ($perKategori as $kategori => $perMetode)
        <section id="{{ str($kategori)->slug() }}" class="mx-auto mt-14 max-w-6xl scroll-mt-24 px-4">
            <div class="flex flex-wrap items-baseline gap-3">
                <h2 class="text-2xl md:text-3xl">{{ $kategori }}</h2>
                <span class="text-sm text-abu">{{ $perMetode->flatten(1)->count() }} program</span>
            </div>

            {{-- Kelas tatap muka (Offline) tampil tanpa judul metode; Online dan Hybrid diberi judul dan pintasan. --}}
            @if ($perMetode->count() > 1 && $perMetode->keys()->reject(fn (string $metode): bool => in_array($metode, ['', 'Offline'], true))->isNotEmpty())
                <nav class="mt-4 flex flex-wrap gap-2" aria-label="Metode belajar {{ $kategori }}">
                    @foreach ($perMetode->keys()->reject(fn (string $metode): bool => in_array($metode, ['', 'Offline'], true)) as $metode)
                        <a href="#{{ str($kategori.' '.$metode)->slug() }}" class="rounded-full border border-garis px-3 py-1.5 text-xs font-bold text-abu transition hover:border-kuning hover:text-kuning">{{ $metode }}</a>
                    @endforeach
                </nav>
            @endif

            @foreach ($perMetode as $metode => $daftar)
                <div @if ($metode !== '') id="{{ str($kategori.' '.$metode)->slug() }}" @endif class="mt-6 scroll-mt-24">
                    @if (! in_array($metode, ['', 'Offline'], true))
                        <h3 class="flex flex-wrap items-baseline gap-x-2 text-lg md:text-xl">
                            <span class="text-kuning">{{ $metode }}</span>
                            <span class="text-sm font-semibold text-abu">({{ \App\Models\Program::METODE[$metode] ?? '' }})</span>
                        </h3>
                    @endif

                    <div class="mt-3 overflow-x-auto rounded-xl border border-garis">
                        <table class="w-full min-w-3xl table-fixed text-left text-sm">
                            <caption class="sr-only">Perbandingan program {{ $kategori }} {{ $metode }}</caption>
                            <colgroup>
                                <col class="w-[24%]"><col class="w-[14%]"><col class="w-[15%]"><col class="w-[16%]"><col class="w-[12%]"><col class="w-[12%]"><col class="w-[7%]">
                            </colgroup>
                            <thead class="bg-kuning text-navy-gelap">
                                <tr>
                                    @foreach (['Program', 'Untuk', 'Jalur seleksi', 'Format', 'Durasi', 'Biaya', ''] as $kolom)
                                        <th scope="col" class="px-4 py-3 font-extrabold">{{ $kolom }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-garis">
                                @foreach ($daftar->flatMap(fn ($utama) => [$utama, ...$utama->turunan]) as $item)
                                    <tr @class(['bg-navy-gelap/60' => ! $item->adalahTurunan(), 'bg-navy-gelap/30' => $item->adalahTurunan()])>
                                        <th scope="row" @class(['px-4 py-3 text-putih', 'bg-navy-kartu font-bold' => ! $item->adalahTurunan(), 'bg-navy-kartu/50 pl-8 font-semibold' => $item->adalahTurunan()])>
                                            @if ($item->adalahTurunan())
                                                <span class="text-kuning" aria-hidden="true">↳</span>
                                            @elseif (filled($item->jenis))
                                                <span class="mb-1 block text-[0.7rem] font-extrabold tracking-widest text-kuning uppercase">{{ $item->jenis }}</span>
                                            @endif
                                            {{ $item->judul }}
                                            @if (filled($item->label))
                                                <span class="ml-1 rounded-full bg-kuning px-2 py-0.5 text-[0.7rem] font-extrabold text-navy-gelap uppercase">{{ $item->label }}</span>
                                            @endif
                                        </th>
                                        <td class="px-4 py-3">{{ $item->untuk ?: ($item->adalahTurunan() ? '' : '–') }}</td>
                                        <td class="px-4 py-3">{{ $item->jalur ?: ($item->adalahTurunan() ? '' : '–') }}</td>
                                        <td class="px-4 py-3">{{ $item->format ?: ($item->adalahTurunan() ? '' : '–') }}</td>
                                        <td class="px-4 py-3">{{ $item->durasi ?: ($item->adalahTurunan() ? '' : '–') }}</td>
                                        <td class="px-4 py-3 font-semibold text-putih">{{ $item->biaya ?: 'Hubungi kami' }}</td>
                                        <td class="px-4 py-3 text-right"><a href="{{ route('program.detail', $item) }}" class="font-bold whitespace-nowrap text-kuning hover:underline">Detail →</a></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endforeach
        </section>
    @endforeach

    {{-- Detail program --}}
    <section class="mx-auto mt-16 max-w-6xl px-4">
        <h2 class="text-2xl md:text-3xl">Detail program</h2>
        <div class="mt-6 grid gap-6 md:grid-cols-2">
            @foreach ($program as $item)
                <article id="{{ $item->kode }}" class="kartu flex scroll-mt-24 flex-col">
                    <span class="text-xs font-bold tracking-widest text-kuning uppercase">{{ implode(' · ', array_filter([$item->kategori, $item->labelMetode()])) }}</span>
                    <h3 class="mt-2 text-2xl">{{ $item->judul }}</h3>
                    <p class="mt-3">{{ $item->ringkasan() }}</p>

                    @if ($item->sorotan)
                        <p class="mt-5 rounded-xl border border-kuning/40 bg-kuning/10 px-4 py-3 text-sm font-semibold text-putih">{{ $item->sorotan }}</p>
                    @endif

                    <ul class="mt-5 flex grow flex-wrap content-start gap-2">
                        @if ($item->turunan->isNotEmpty())
                            @foreach ($item->turunan as $turunan)
                                <li><a href="{{ route('program.detail', $turunan) }}" class="block rounded-lg border border-garis bg-navy-gelap px-3 py-1.5 text-sm text-putih transition hover:border-kuning hover:text-kuning">{{ $turunan->judul }}</a></li>
                            @endforeach
                        @else
                            @foreach ($item->paket ?? [] as $paket)
                                <li class="rounded-lg border border-garis bg-navy-gelap px-3 py-1.5 text-sm text-putih">{{ $paket }}</li>
                            @endforeach
                        @endif
                    </ul>

                    <div class="mt-6 flex flex-wrap gap-3">
                        <a href="{{ route('program.detail', $item) }}" class="btn-cta">Lihat detail</a>
                        @if ($wa = $urlWa('Halo Villa Merah, saya ingin bertanya tentang program '.$item->judul.'.'))
                            <a href="{{ $wa }}" class="btn-ghost" target="_blank" rel="noopener">Tanya via WhatsApp</a>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
        <p class="mt-6 text-sm">* Program Beasiswa: syarat dan ketentuan berlaku, info lengkap lewat admin.</p>
    </section>

    {{-- Panduan memilih --}}
    @if (! empty($halaman['panduan']))
        <section id="panduan" class="mx-auto mt-16 max-w-6xl scroll-mt-24 px-4">
            <x-section-heading label="Panduan singkat">Mana yang <span class="sorot">cocok untukku</span>?</x-section-heading>
            <dl class="mt-8 grid gap-4 sm:grid-cols-2">
                @foreach ($halaman['panduan'] as $baris)
                    <div class="kartu p-5">
                        <dt class="text-xs font-bold tracking-widest text-kuning uppercase">{{ $baris['kondisi'] }}</dt>
                        <dd class="mt-2 text-putih">{{ $baris['isi'] }}</dd>
                    </div>
                @endforeach
            </dl>
            @if ($wa = $urlWa('Halo Villa Merah, saya ingin rekomendasi program yang cocok.'))
                <div class="mt-6 flex flex-wrap items-center gap-3">
                    <p>Masih ragu? Ceritakan tujuanmu, kami rekomendasikan program yang tepat.</p>
                    <a href="{{ $wa }}" class="btn-ghost" target="_blank" rel="noopener">Konsultasi via WhatsApp</a>
                </div>
            @endif
        </section>
    @endif

    <x-cta-trial />
</x-layouts.app>
