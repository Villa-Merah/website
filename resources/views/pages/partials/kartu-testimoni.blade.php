<figure class="kartu flex flex-col">
    <svg class="size-8 text-kuning" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M9.6 6C6.5 7.4 4.5 10 4.5 13.6V18h5.4v-5.4H7.2c0-2 1-3.6 3.3-4.7L9.6 6Zm9 0c-3.1 1.4-5.1 4-5.1 7.6V18h5.4v-5.4h-2.7c0-2 1-3.6 3.3-4.7L18.6 6Z"/></svg>
    <blockquote class="mt-4 grow">
        @if ($testimoni['kutipan'])
            <p>{{ $testimoni['kutipan'] }}</p>
        @else
            <p class="text-abu/70 italic">[TODO: salin kutipan asli dari bimbelgambar.id/testimoni]</p>
        @endif
    </blockquote>
    <figcaption class="mt-6 flex items-center gap-3 border-t border-garis pt-4">
        <span class="grid size-11 shrink-0 place-items-center rounded-full bg-navy-gelap font-bold text-kuning" aria-hidden="true">{{ str($testimoni['nama'])->substr(0, 1) }}</span>
        <span>
            <span class="block font-bold text-putih">{{ $testimoni['nama'] }}</span>
            <span class="block text-sm text-kuning">{{ $testimoni['hasil'] }}</span>
        </span>
    </figcaption>
</figure>
