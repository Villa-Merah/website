{{-- Pita penutup kuning selebar layar; footer menempel langsung di bawahnya (lihat layout). Teks & foto: $teksTrial dari AppServiceProvider. --}}
@php
    $adaGambar = filled($teksTrial['gambar'] ?? null);
@endphp
<section class="cta-penutup relative mt-24 overflow-hidden bg-kuning text-navy-gelap">
    <div class="absolute -top-24 -right-24 size-80 rounded-full border-[40px] border-navy-gelap/10" aria-hidden="true"></div>
    <div class="absolute -bottom-32 left-1/3 size-64 rounded-full border-[32px] border-navy-gelap/5" aria-hidden="true"></div>
    <div @class([
        'relative mx-auto flex max-w-6xl flex-col gap-8 px-4 py-16 md:flex-row md:items-center md:justify-between md:py-20',
        'lg:gap-14' => $adaGambar,
    ])>
        <div class="max-w-2xl">
            @if (filled($teksTrial['label'] ?? null))
                <p class="text-sm font-bold tracking-widest uppercase">{{ $teksTrial['label'] }}</p>
            @endif
            <h2 class="mt-3 text-3xl text-navy-gelap md:text-5xl">{{ $teksTrial['judul'] ?? '' }}</h2>
            @if (filled($teksTrial['deskripsi'] ?? null))
                <p class="mt-4 text-lg font-medium">{{ $teksTrial['deskripsi'] }}</p>
            @endif
            @if ($adaGambar)
                <a href="{{ route('kontak') }}#daftar" class="mt-8 inline-flex min-h-14 items-center justify-center rounded-xl bg-navy-gelap px-8 py-3 text-lg font-bold text-putih shadow-xl shadow-navy-gelap/20 transition hover:-translate-y-0.5 hover:bg-navy-terang">{{ $teksTrial['tombol'] ?? '' }}</a>
            @endif
        </div>
        @if ($adaGambar)
            <div class="aspect-4/3 w-full shrink-0 md:w-[45%] lg:w-[42%]">
                <x-foto :path="$teksTrial['gambar']" :alt="$teksTrial['alt'] ?? ''" sizes="(min-width: 768px) 45vw, 100vw" class="rotate-1 shadow-2xl shadow-navy-gelap/25" />
            </div>
        @else
            <a href="{{ route('kontak') }}#daftar" class="inline-flex min-h-14 shrink-0 items-center justify-center rounded-xl bg-navy-gelap px-8 py-3 text-lg font-bold text-putih shadow-xl shadow-navy-gelap/20 transition hover:-translate-y-0.5 hover:bg-navy-terang">{{ $teksTrial['tombol'] ?? '' }}</a>
        @endif
    </div>
</section>
