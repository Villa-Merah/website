@use('App\Models\Pengaturan')

<x-layouts.app title="Galeri Karya Siswa" description="Galeri karya siswa dan kegiatan Bimbel Gambar Villa Merah: gambar narasi (gambar suasana), komposisi, perspektif arsitektur, Art Camp, dan kelas online.">
    <section class="mx-auto max-w-6xl px-4 pt-14 md:pt-20">
        <x-section-heading label="Galeri" as="h1">
            Karya dan <span class="sorot">suasana belajar</span> di Villa Merah.
            <x-slot:description>Semua karya ditampilkan dengan izin siswa.</x-slot:description>
        </x-section-heading>
    </section>

    @if ($galeri->has('kegiatan'))
        <section id="kegiatan" class="mx-auto mt-14 max-w-6xl px-4">
            <h2 class="text-2xl">Kegiatan Kelas</h2>
            <div class="mt-6 grid gap-4 md:grid-cols-3">
                @foreach ($galeri['kegiatan'] as $foto)
                    {{-- Pola per dua foto: lebar-sempit, lalu sempit-lebar --}}
                    @php($lebar = in_array($loop->index % 4, [0, 3]))
                    <figure @class(['group relative aspect-video overflow-hidden rounded-2xl md:aspect-auto md:h-96', 'md:col-span-2' => $lebar])>
                        <x-foto :path="$foto->gambar" :alt="$foto->alt" :sizes="$lebar ? '(min-width: 768px) 66vw, 100vw' : '(min-width: 768px) 33vw, 100vw'" class="transition duration-500 group-hover:scale-105" />
                        <figcaption class="absolute inset-x-3 bottom-3 w-fit rounded-lg border border-garis bg-navy-gelap/85 px-3 py-1.5 text-sm font-semibold text-putih backdrop-blur">{{ $foto->judul }}</figcaption>
                    </figure>
                @endforeach
            </div>
        </section>
    @endif

    @if ($galeri->has('karya'))
        <section id="karya" class="mx-auto mt-14 max-w-6xl px-4">
            <h2 class="text-2xl">Karya Siswa</h2>
            <p class="mt-2 max-w-2xl">Gambar Narasi (Gambar Suasana): satu cerita utuh dalam satu bidang gambar, lengkap dengan tokoh, suasana, perspektif, dan pesan. Bentuk ini termasuk yang diujikan di tes gambar.</p>
            <div class="mt-6 columns-1 gap-4 sm:columns-2 lg:columns-3">
                @foreach ($galeri['karya'] as $karya)
                    <figure class="mb-4 break-inside-avoid">
                        <x-foto :path="$karya->gambar" :alt="$karya->alt" sizes="(min-width: 1024px) 33vw, (min-width: 640px) 50vw, 100vw" class="h-auto bg-putih" />
                        <figcaption class="mt-2 text-sm font-semibold text-putih">Gambar Narasi (Suasana)</figcaption>
                    </figure>
                @endforeach
            </div>
        </section>
    @endif

    @if ($galeri->has('art_camp'))
        <section id="art-camp" class="mx-auto mt-14 max-w-6xl px-4">
            <h2 class="text-2xl">Art Camp</h2>
            <p class="mt-2 max-w-2xl">Sosialisasi jalur masuk, try out skolastik, workshop maket dan melukis, serta sharing bersama seniman, dalam satu acara.</p>
            <div class="mt-6 columns-1 gap-4 sm:columns-2 lg:columns-3">
                @foreach ($galeri['art_camp'] as $foto)
                    <figure class="mb-4 break-inside-avoid">
                        <x-foto :path="$foto->gambar" :alt="$foto->alt" sizes="(min-width: 1024px) 33vw, (min-width: 640px) 50vw, 100vw" class="h-auto" />
                        <figcaption class="mt-2 text-sm font-semibold text-putih">{{ $foto->judul }}</figcaption>
                    </figure>
                @endforeach
            </div>
        </section>
    @endif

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
