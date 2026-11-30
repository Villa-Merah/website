<x-layouts.app title="Testimoni Alumni" description="Testimoni alumni Bimbel Gambar Villa Merah yang diterima di FSRD ITB, ISI, dan kampus seni, desain, serta arsitektur lainnya.">
    <section class="mx-auto max-w-6xl px-4 pt-14 md:pt-20">
        <x-section-heading label="Testimoni" as="h1">
            Cerita mereka yang sudah <span class="sorot">sampai tujuan</span>.
        </x-section-heading>
    </section>

    <section id="video" class="mx-auto mt-12 max-w-6xl px-4">
        <h2 class="text-2xl">Testimoni Video</h2>
        <div class="mt-6 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($video as $item)
                <x-youtube :id="$item->youtube_id" :judul="$item->judul" :label="$item->label" />
            @endforeach
        </div>
        <div class="kartu mt-6 flex flex-wrap items-center justify-between gap-4">
            <p class="text-putih">Video lainnya ada di kanal YouTube resmi Villa Merah.</p>
            <a href="{{ \App\Models\Pengaturan::sosial('YouTube') }}" class="btn-ghost" target="_blank" rel="noopener">Buka YouTube</a>
        </div>
    </section>

    <section class="mx-auto mt-14 max-w-6xl px-4">
        <h2 class="text-2xl">Kata Alumni</h2>
        <div class="mt-6 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($testimoni as $item)
                @include('pages.partials.kartu-testimoni', ['testimoni' => $item])
            @endforeach
        </div>
    </section>

    <x-cta-trial />
</x-layouts.app>
