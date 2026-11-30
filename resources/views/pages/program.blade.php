<x-layouts.app title="Program Bimbel" description="Program bimbel gambar Villa Merah: Seni Rupa & Desain kelas XII, Intensif SNBP/SNBT/Mandiri, Minat Seni X–XI, Arsitektur, kelas online, dan SD–SMP.">
    <section class="mx-auto max-w-6xl px-4 pt-14 md:pt-20">
        <x-section-heading label="Program" as="h1">
            Program sesuai <span class="sorot">kelas, jurusan, dan jalurmu</span>.
            <x-slot:description>Tatap muka, hybrid, atau online. Biaya dan jadwal terbaru diinfokan admin cabang setelah kamu mendaftar.</x-slot:description>
        </x-section-heading>

        <nav class="mt-8 flex flex-wrap gap-2" aria-label="Lompat ke program">
            @foreach ($program as $item)
                <a href="#{{ $item['kode'] }}" class="rounded-full border border-garis px-4 py-2 text-sm font-semibold text-putih hover:border-kuning hover:text-kuning">{{ $item['judul'] }}</a>
            @endforeach
        </nav>
    </section>

    <section class="mx-auto mt-12 grid max-w-6xl gap-6 px-4 md:grid-cols-2">
        @foreach ($program as $item)
            <article id="{{ $item['kode'] }}" class="kartu flex flex-col">
                <span class="text-xs font-bold tracking-widest text-kuning uppercase">{{ $item['kategori'] }}</span>
                <h2 class="mt-2 text-2xl">{{ $item['judul'] }}</h2>
                <p class="mt-3">{{ $item['ringkas'] }}</p>

                @if ($item['sorotan'])
                    <p class="mt-5 rounded-xl border border-kuning/40 bg-kuning/10 px-4 py-3 text-sm font-semibold text-putih">{{ $item['sorotan'] }}</p>
                @endif

                <ul class="mt-5 flex grow flex-wrap content-start gap-2">
                    @foreach ($item['paket'] ?? [] as $paket)
                        <li class="rounded-lg border border-garis bg-navy-gelap px-3 py-1.5 text-sm text-putih">{{ $paket }}</li>
                    @endforeach
                </ul>

                <a href="{{ route('kontak') }}#daftar" class="btn-cta mt-6 w-full sm:w-fit">Tanya program ini</a>
            </article>
        @endforeach
    </section>

    <p class="mx-auto mt-6 max-w-6xl px-4 text-sm">* Program Beasiswa: syarat dan ketentuan berlaku, info lengkap lewat admin.</p>

    <x-cta-trial />
</x-layouts.app>
