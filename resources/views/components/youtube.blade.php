@props(['id', 'judul', 'label' => null])

{{-- Embed ringan: hanya thumbnail sampai diklik, lalu diganti iframe youtube-nocookie --}}
<figure {{ $attributes->merge(['class' => 'kartu flex flex-col p-0 overflow-hidden']) }}>
    <button type="button"
            class="group relative block aspect-video w-full overflow-hidden bg-navy-gelap"
            data-youtube="{{ $id }}"
            data-youtube-title="{{ $judul }}"
            aria-label="Putar video: {{ $judul }}">
        <img src="https://i.ytimg.com/vi/{{ $id }}/hqdefault.jpg" alt="" width="480" height="360" loading="lazy" decoding="async"
             class="h-full w-full object-cover opacity-80 transition duration-500 group-hover:scale-105 group-hover:opacity-100">
        <span class="absolute inset-0 grid place-items-center" aria-hidden="true">
            <span class="grid size-16 place-items-center rounded-full bg-kuning text-navy-gelap shadow-xl transition group-hover:scale-110">
                <svg class="ml-1 size-7" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5.14v13.72a1 1 0 0 0 1.5.86l11-6.86a1 1 0 0 0 0-1.72l-11-6.86A1 1 0 0 0 8 5.14Z"/></svg>
            </span>
        </span>
    </button>
    <figcaption class="flex grow flex-col gap-1 p-5">
        @if ($label)
            <span class="text-xs font-bold tracking-widest text-kuning uppercase">{{ $label }}</span>
        @endif
        <span class="font-bold text-putih">{{ $judul }}</span>
    </figcaption>
</figure>
