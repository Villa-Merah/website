<x-layouts.app title="Artikel" description="Artikel Bimbel Gambar Villa Merah seputar jalur masuk PTN, portofolio SNBP/SNBT, tes gambar, dan info jurusan Seni Rupa, Desain, dan Arsitektur.">
    <section class="mx-auto max-w-6xl px-4 pt-14 md:pt-20">
        <x-section-heading label="Artikel" as="h1">
            Info jalur masuk, <span class="sorot">tips portofolio</span>, dan tes gambar.
        </x-section-heading>
    </section>

    <section class="mx-auto mt-12 max-w-6xl px-4">
        @if ($artikel->isEmpty())
            <div class="kartu text-center">
                <p class="text-putih">Belum ada artikel. Nantikan tulisan pertama kami.</p>
            </div>
        @else
            <div class="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($artikel as $item)
                    <x-kartu-artikel :artikel="$item" />
                @endforeach
            </div>

            @if ($artikel->hasPages())
                <nav class="mt-10 flex items-center justify-between gap-4" aria-label="Halaman artikel">
                    @if ($artikel->onFirstPage())
                        <span></span>
                    @else
                        <a href="{{ $artikel->previousPageUrl() }}" class="btn-ghost" rel="prev">&larr; Sebelumnya</a>
                    @endif
                    <span class="text-sm">Halaman {{ $artikel->currentPage() }} dari {{ $artikel->lastPage() }}</span>
                    @if ($artikel->hasMorePages())
                        <a href="{{ $artikel->nextPageUrl() }}" class="btn-ghost" rel="next">Berikutnya &rarr;</a>
                    @else
                        <span></span>
                    @endif
                </nav>
            @endif
        @endif
    </section>

    <x-cta-trial />
</x-layouts.app>
