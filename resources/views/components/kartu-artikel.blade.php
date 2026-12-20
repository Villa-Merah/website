@props(['artikel'])

<a href="{{ route('artikel.show', $artikel) }}" {{ $attributes->merge(['class' => 'kartu group flex flex-col overflow-hidden p-0 transition hover:-translate-y-1 hover:border-kuning']) }}>
    <div class="aspect-video overflow-hidden bg-navy-gelap">
        @if ($artikel->sampul)
            <x-foto :path="$artikel->sampul" alt="" sizes="(min-width: 768px) 33vw, 100vw" class="rounded-none border-0 transition duration-500 group-hover:scale-105" />
        @else
            <div class="grid h-full place-items-center" aria-hidden="true">
                <img src="{{ asset('images/logo-villa-merah-96.webp') }}" alt="" width="64" height="64" loading="lazy" class="size-16 opacity-40">
            </div>
        @endif
    </div>
    <div class="flex grow flex-col p-5">
        <div class="flex flex-wrap items-center gap-2 text-xs">
            @if ($artikel->kategori)
                <span class="font-bold tracking-widest text-kuning uppercase">{{ $artikel->kategori }}</span>
                <span aria-hidden="true">·</span>
            @endif
            <time datetime="{{ $artikel->terbit_pada->timezone(\App\Support\WaktuLokal::ZONA)->toDateString() }}">{{ $artikel->terbit_pada->timezone(\App\Support\WaktuLokal::ZONA)->translatedFormat('d F Y') }}</time>
        </div>
        <h3 class="mt-2 text-lg group-hover:text-kuning">{{ $artikel->judul }}</h3>
        <p class="mt-2 grow text-sm">{{ $artikel->cuplikan(140) }}</p>
        <span class="mt-4 text-sm font-bold text-putih group-hover:text-kuning">Baca artikel &rarr;</span>
    </div>
</a>
