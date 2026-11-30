@use('Filament\Forms\Components\RichEditor\RichContentRenderer')

<x-layouts.app title="Kebijakan Privasi" description="Kebijakan privasi dan penggunaan cookie Bimbel Gambar Villa Merah: data apa yang dikumpulkan, untuk apa, dan hak kamu atas data pribadi.">
    <article class="mx-auto max-w-3xl px-4 pt-14 md:pt-20">
        <x-section-heading label="Privasi" as="h1">Kebijakan Privasi &amp; Cookie</x-section-heading>
        @if ($diperbarui)
            <p class="mt-4 text-sm">Terakhir diperbarui {{ \Illuminate\Support\Carbon::parse($diperbarui)->translatedFormat('d F Y') }}</p>
        @endif

        <div class="isi-artikel mt-10">
            {!! RichContentRenderer::make($isi)->toHtml() !!}
        </div>

        @if (\App\Support\Persetujuan::bannerAktif())
            <div class="kartu mt-12 flex flex-wrap items-center justify-between gap-4">
                <p class="text-putih">Ingin mengubah pilihan cookie kamu?</p>
                <a href="#" class="btn-cta" data-buka-cookie>Pengaturan cookie</a>
            </div>
        @endif
    </article>
</x-layouts.app>
