@use('Filament\Forms\Components\RichEditor\RichContentRenderer')

<x-layouts.app :title="$halaman->judulSeo()" :description="$halaman->deskripsiSeo()" :noindex="$halaman->noindex || ! $halaman->aktif">
    <article class="mx-auto max-w-3xl px-4 pt-14 md:pt-20">
        @unless ($halaman->aktif)
            <p class="mb-6 rounded-xl border border-kuning/40 bg-kuning/10 px-4 py-3 text-sm text-kuning">Pratinjau draf: halaman ini belum terbit dan hanya terlihat oleh admin.</p>
        @endunless

        <x-section-heading :label="$halaman->label ?: 'Villa Merah'" as="h1">{{ $halaman->judul }}</x-section-heading>

        <div class="isi-artikel mt-10">
            {!! RichContentRenderer::make($halaman->isi)->toHtml() !!}
        </div>
    </article>
</x-layouts.app>
