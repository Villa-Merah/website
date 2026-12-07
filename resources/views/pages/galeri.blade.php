@use('App\Models\Pengaturan')

<x-layouts.app title="Galeri Karya Siswa" description="Galeri karya siswa dan kegiatan Bimbel Gambar Villa Merah: gambar narasi (gambar suasana), komposisi, perspektif arsitektur, Art Camp, dan kelas online.">
    <section class="mx-auto max-w-6xl px-4 pt-14 md:pt-20">
        <x-section-heading label="Galeri" as="h1">
            Karya dan <span class="sorot">suasana belajar</span> di Villa Merah.
            <x-slot:description>Semua karya ditampilkan dengan izin siswa.</x-slot:description>
        </x-section-heading>
    </section>

    @foreach ($kategori as $bagian)
        <section id="{{ $bagian->jangkar() }}" class="mx-auto mt-14 max-w-6xl scroll-mt-24 px-4">
            <h2 class="text-2xl">{{ $bagian->nama }}</h2>
            @if (filled($bagian->deskripsi))
                <p class="mt-2 max-w-2xl">{{ $bagian->deskripsi }}</p>
            @endif

            @if ($bagian->tata_letak === 'mozaik')
                <div class="mt-6 grid gap-4 md:grid-cols-3">
                    @foreach ($bagian->foto as $foto)
                        {{-- Pola per dua foto: lebar-sempit, lalu sempit-lebar --}}
                        @php($lebar = in_array($loop->index % 4, [0, 3]))
                        <figure @class(['group relative aspect-video overflow-hidden rounded-2xl md:aspect-auto md:h-96', 'md:col-span-2' => $lebar])>
                            <x-foto :path="$foto->gambar" :alt="$foto->alt" :sizes="$lebar ? '(min-width: 768px) 66vw, 100vw' : '(min-width: 768px) 33vw, 100vw'" class="transition duration-500 group-hover:scale-105" />
                            <figcaption class="absolute inset-x-3 bottom-3 w-fit rounded-lg border border-garis bg-navy-gelap/85 px-3 py-1.5 text-sm font-semibold text-putih backdrop-blur">{{ $bagian->keterangan_foto ?: $foto->judul }}</figcaption>
                        </figure>
                    @endforeach
                </div>
            @else
                <div class="mt-6 columns-1 gap-4 sm:columns-2 lg:columns-3">
                    @foreach ($bagian->foto as $foto)
                        <figure class="mb-4 break-inside-avoid">
                            <x-foto :path="$foto->gambar" :alt="$foto->alt" sizes="(min-width: 1024px) 33vw, (min-width: 640px) 50vw, 100vw" class="h-auto bg-putih" />
                            <figcaption class="mt-2 text-sm font-semibold text-putih">{{ $bagian->keterangan_foto ?: $foto->judul }}</figcaption>
                        </figure>
                    @endforeach
                </div>
            @endif
        </section>
    @endforeach

    <section class="mx-auto mt-14 max-w-6xl px-4">
        <div class="kartu flex flex-wrap items-center justify-between gap-4">
            <p class="text-putih">Lihat video proses belajar dan karya terbaru di kanal kami.</p>
            <div class="flex flex-wrap gap-3">
                @foreach (['YouTube', 'Instagram'] as $kanal)
                    @if ($url = Pengaturan::sosial($kanal))
                        <a href="{{ $url }}" class="btn-ghost" target="_blank" rel="noopener">{{ $kanal }}</a>
                    @endif
                @endforeach
            </div>
        </div>
    </section>

    <x-cta-trial />
</x-layouts.app>
