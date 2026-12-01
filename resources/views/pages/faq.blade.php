@php
    $schemaFaq = [
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => $faq->flatten()->map(fn ($item) => [
            '@type' => 'Question',
            'name' => $item->tanya,
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => \App\Support\TeksFaq::polos($item->jawab)],
        ])->values()->all(),
    ];
@endphp

<x-layouts.app title="FAQ Jalur Masuk PTN & Portofolio Seni" description="Jawaban seputar SNBP, SNBT, Seleksi Mandiri, dan portofolio seni & desain untuk calon mahasiswa FSRD, DKV, dan Arsitektur.">
    <script type="application/ld+json">{!! json_encode($schemaFaq, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>

    <section class="mx-auto max-w-3xl px-4 pt-14 md:pt-20">
        <x-section-heading label="FAQ" as="h1">
            Semua yang perlu kamu tahu sebelum <span class="sorot">daftar PTN</span>.
            <x-slot:description>Jalur masuk, jadwal, biaya, sampai portofolio seni & desain, dijawab singkat dan jelas.</x-slot:description>
        </x-section-heading>

        @if ($faq->count() > 1)
            <nav class="mt-8 flex flex-wrap gap-2" aria-label="Kategori FAQ">
                @foreach ($faq->keys() as $kategori)
                    <a href="#{{ str($kategori)->slug() }}" class="rounded-full border border-garis bg-navy-kartu px-4 py-2 text-sm font-semibold text-putih transition hover:border-kuning hover:text-kuning">{{ $kategori }} <span class="text-abu">({{ $faq[$kategori]->count() }})</span></a>
                @endforeach
            </nav>
        @endif
    </section>

    @foreach ($faq as $kategori => $daftar)
        <section id="{{ str($kategori)->slug() }}" class="mx-auto mt-14 max-w-3xl scroll-mt-24 px-4">
            <h2 class="text-2xl md:text-3xl">{{ $kategori }}</h2>
            <div class="mt-6 grid gap-3">
                @foreach ($daftar as $item)
                    <details class="kartu group p-0">
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-4 p-5 font-bold text-putih">
                            {{ $item->tanya }}
                            <span class="grid size-8 shrink-0 place-items-center rounded-full bg-kuning text-xl text-navy-gelap transition group-open:rotate-45" aria-hidden="true">+</span>
                        </summary>
                        <div class="isi-faq px-5 pb-5">{!! \App\Support\TeksFaq::html($item->jawab) !!}</div>
                    </details>
                @endforeach
            </div>
        </section>
    @endforeach

    <section class="mx-auto mt-10 max-w-3xl px-4">
        <p class="rounded-xl border border-garis bg-navy-gelap/60 p-4 text-sm">
            <strong class="text-putih">Catatan:</strong> jadwal, persyaratan, kuota, dan biaya dapat berubah setiap tahun. Selalu cek informasi resmi dari panitia SNPMB dan perguruan tinggi tujuan.
        </p>
        <div class="kartu mt-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-putih">Pertanyaanmu belum terjawab?</p>
            <a href="{{ route('kontak') }}" class="btn-ghost">Tanya tim Villa Merah</a>
        </div>
    </section>

    <x-cta-trial />
</x-layouts.app>
