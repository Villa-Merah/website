@php
    $statistikTerisi = collect($kelulusan['statistik'] ?? [])->filter(fn (array $statistik): bool => filled($statistik['nilai'] ?? null));
@endphp

<x-layouts.app title="Data Kelulusan Alumni" description="Daftar alumni Bimbel Gambar Villa Merah yang diterima FSRD ITB, ISI, ITS, UI, UNPAR, dan kampus seni, desain, serta arsitektur di dalam dan luar negeri.">
    <section class="mx-auto max-w-6xl px-4 pt-14 md:pt-20">
        <x-section-heading label="Data kelulusan" as="h1">
            Alumni Villa Merah <span class="sorot">diterima</span> di kampus impiannya.
            @if (filled($kelulusan['periode'] ?? null))
                <x-slot:description>Rekap kelulusan seleksi {{ $kelulusan['periode'] }}.</x-slot:description>
            @endif
        </x-section-heading>

        @if ($statistikTerisi->isNotEmpty())
            <dl class="mt-10 grid grid-cols-2 gap-4 lg:grid-cols-4">
                @foreach ($statistikTerisi as $statistik)
                    <div class="kartu p-5">
                        <dt class="text-sm">{{ $statistik['label'] }}</dt>
                        <dd class="mt-2 text-4xl font-extrabold text-kuning">{{ $statistik['nilai'] }}</dd>
                    </div>
                @endforeach
            </dl>
        @endif

        {{-- Filter: GET biasa, tetap jalan tanpa JavaScript. --}}
        <form method="GET" action="{{ route('kelulusan') }}" class="mt-10 grid gap-4" role="search">
            <div class="flex flex-wrap gap-2" aria-label="Kelompok penerimaan">
                <a href="{{ route('kelulusan', array_filter(['cari' => $cari])) }}" @class(['rounded-full border px-4 py-2 text-sm font-semibold transition', 'border-kuning bg-kuning text-navy-gelap' => ! $kelompok, 'border-garis bg-navy-kartu text-putih hover:border-kuning' => $kelompok]) @if (! $kelompok) aria-current="true" @endif>
                    Semua <span class="opacity-70">({{ $jumlahSemua }})</span>
                </a>
                @foreach (\App\Models\Alumni::KELOMPOK as $nama)
                    @if (($jumlahPerKelompok[$nama] ?? 0) > 0)
                        <a href="{{ route('kelulusan', array_filter(['kelompok' => $nama, 'cari' => $cari])) }}" @class(['rounded-full border px-4 py-2 text-sm font-semibold transition', 'border-kuning bg-kuning text-navy-gelap' => $kelompok === $nama, 'border-garis bg-navy-kartu text-putih hover:border-kuning' => $kelompok !== $nama]) @if ($kelompok === $nama) aria-current="true" @endif>
                            {{ $nama }} <span class="opacity-70">({{ $jumlahPerKelompok[$nama] }})</span>
                        </a>
                    @endif
                @endforeach
            </div>
            <div class="flex max-w-xl gap-2">
                @if ($kelompok)
                    <input type="hidden" name="kelompok" value="{{ $kelompok }}">
                @endif
                <label for="cari" class="sr-only">Cari nama, sekolah, atau kampus</label>
                <input id="cari" name="cari" type="search" value="{{ $cari }}" placeholder="Cari nama, sekolah, atau kampus" class="input">
                <button type="submit" class="btn-cta shrink-0">Cari</button>
            </div>
        </form>
    </section>

    <section class="mx-auto mt-10 max-w-6xl px-4">
        @forelse ($hasil as $namaKelompok => $daftar)
            <div class="mt-10 first:mt-0">
                <h2 class="text-xl md:text-2xl">{{ $namaKelompok }} <span class="text-base font-semibold text-abu">({{ $daftar->count() }})</span></h2>
                <div class="mt-4 overflow-x-auto rounded-xl border border-garis">
                    <table class="w-full min-w-xl text-left text-sm">
                        <caption class="sr-only">Alumni diterima: {{ $namaKelompok }}</caption>
                        <thead class="bg-kuning text-navy-gelap">
                            <tr>
                                @foreach (['Nama', 'Sekolah', 'Kampus', 'Jurusan'] as $kolom)
                                    <th scope="col" class="px-4 py-3 font-extrabold">{{ $kolom }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-garis">
                            @foreach ($daftar as $orang)
                                <tr class="bg-navy-gelap/60">
                                    <th scope="row" class="bg-navy-kartu px-4 py-3 font-bold text-putih">{{ $orang->nama }}</th>
                                    <td class="px-4 py-3">{{ $orang->sekolah ?: '–' }}</td>
                                    <td class="px-4 py-3 font-semibold text-putih">{{ $orang->kampus }}</td>
                                    <td class="px-4 py-3">{{ $orang->jurusan }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @empty
            <div class="kartu text-center">
                <p class="text-putih">Tidak ada data yang cocok dengan pencarian "{{ $cari }}".</p>
                <a href="{{ route('kelulusan') }}" class="btn-ghost mt-4">Tampilkan semua</a>
            </div>
        @endforelse
    </section>

    <x-cta-trial />
</x-layouts.app>
