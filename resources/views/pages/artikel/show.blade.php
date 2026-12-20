@use('Filament\Forms\Components\RichEditor\RichContentRenderer')
@use('App\Models\Artikel')

@php
    $url = route('artikel.show', $artikel);
    $gambar = $artikel->sampul ? asset($artikel->sampul.'-1600.webp') : null;
    $diperbarui = $artikel->updated_at->greaterThan($artikel->terbit_pada->copy()->addDay());
    $faq = collect($artikel->faq ?? [])->filter(fn ($item) => filled($item['tanya'] ?? null) && filled($item['jawab'] ?? null))->values();
    $sumber = collect($artikel->sumber ?? [])->filter(fn ($item) => filled($item['url'] ?? null))->values();

    $jsonLd = [[
        '@context' => 'https://schema.org',
        '@type' => 'Article',
        'headline' => $artikel->judulSeo(),
        'description' => $artikel->deskripsiSeo(),
        'image' => $gambar ? [$gambar] : null,
        'datePublished' => $artikel->terbit_pada->timezone(\App\Support\WaktuLokal::ZONA)->toAtomString(),
        'dateModified' => $artikel->updated_at->timezone(\App\Support\WaktuLokal::ZONA)->toAtomString(),
        'inLanguage' => 'id-ID',
        'mainEntityOfPage' => $url,
        'keywords' => collect([$artikel->kata_kunci, ...($artikel->tag ?? [])])->filter()->implode(', ') ?: null,
        'author' => $artikel->penulis_nama
            ? array_filter(['@type' => 'Person', 'name' => $artikel->penulis_nama, 'jobTitle' => $artikel->penulis_peran, 'description' => $artikel->penulis_bio])
            : ['@type' => 'Organization', 'name' => 'Bimbel Gambar Villa Merah'],
        'reviewedBy' => $artikel->peninjau_nama ? ['@type' => 'Person', 'name' => $artikel->peninjau_nama] : null,
        'citation' => $sumber->map(fn ($item) => ['@type' => 'CreativeWork', 'name' => $item['judul'] ?? $item['url'], 'url' => $item['url']])->all() ?: null,
        'publisher' => ['@type' => 'EducationalOrganization', 'name' => 'Bimbel Gambar Villa Merah', 'url' => url('/')],
    ], [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => route('beranda')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Artikel', 'item' => route('artikel.index')],
            ['@type' => 'ListItem', 'position' => 3, 'name' => $artikel->judul, 'item' => $url],
        ],
    ]];
    $jsonLd[0] = array_filter($jsonLd[0], fn ($nilai) => $nilai !== null);

    if ($faq->isNotEmpty()) {
        $jsonLd[] = [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => $faq->map(fn ($item) => ['@type' => 'Question', 'name' => $item['tanya'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item['jawab']]])->all(),
        ];
    }

    $teksShare = $artikel->judul;
    $tautanShare = [
        'whatsapp' => 'https://wa.me/?text='.rawurlencode($teksShare.' '.$url),
        'facebook' => 'https://www.facebook.com/sharer/sharer.php?u='.rawurlencode($url),
        'x' => 'https://twitter.com/intent/tweet?text='.rawurlencode($teksShare).'&url='.rawurlencode($url),
        'linkedin' => 'https://www.linkedin.com/sharing/share-offsite/?url='.rawurlencode($url),
        'telegram' => 'https://t.me/share/url?url='.rawurlencode($url).'&text='.rawurlencode($teksShare),
    ];
@endphp

<x-layouts.app :title="$artikel->judulSeo()" :description="$artikel->deskripsiSeo()" :image="$gambar" type="article"
               :noindex="$artikel->noindex" :keywords="collect([$artikel->kata_kunci, ...($artikel->tag ?? [])])->filter()->implode(', ')" :json-ld="$jsonLd">
    <x-slot:meta>
        <meta property="article:published_time" content="{{ $artikel->terbit_pada->timezone(\App\Support\WaktuLokal::ZONA)->toAtomString() }}">
        <meta property="article:modified_time" content="{{ $artikel->updated_at->timezone(\App\Support\WaktuLokal::ZONA)->toAtomString() }}">
        @if ($artikel->kategori)
            <meta property="article:section" content="{{ $artikel->kategori }}">
        @endif
        @foreach ($artikel->tag ?? [] as $tag)
            <meta property="article:tag" content="{{ $tag }}">
        @endforeach
    </x-slot:meta>

    <article class="mx-auto max-w-3xl px-4 pt-14 md:pt-20">
        <nav class="text-sm" aria-label="Breadcrumb">
            <a href="{{ route('artikel.index') }}" class="font-semibold text-kuning hover:underline">&larr; Semua artikel</a>
        </nav>

        <header class="mt-6">
            @if ($artikel->kategori)
                <span class="label">{{ $artikel->kategori }}</span>
            @endif
            <h1 class="mt-4 text-3xl leading-tight md:text-5xl">{{ $artikel->judul }}</h1>
            <p class="mt-4 flex flex-wrap gap-x-3 gap-y-1 text-sm">
                @if ($artikel->penulis_nama)
                    <span>Oleh <a href="#penulis" class="font-semibold text-putih hover:text-kuning">{{ $artikel->penulis_nama }}</a></span>
                    <span aria-hidden="true">·</span>
                @endif
                <time datetime="{{ $artikel->terbit_pada->timezone(\App\Support\WaktuLokal::ZONA)->toAtomString() }}">{{ $artikel->terbit_pada->timezone(\App\Support\WaktuLokal::ZONA)->translatedFormat('d F Y') }}</time>
                @if ($diperbarui)
                    <span aria-hidden="true">·</span>
                    <span>Diperbarui <time datetime="{{ $artikel->updated_at->timezone(\App\Support\WaktuLokal::ZONA)->toAtomString() }}">{{ $artikel->updated_at->timezone(\App\Support\WaktuLokal::ZONA)->translatedFormat('d F Y') }}</time></span>
                @endif
                @if ($artikel->peninjau_nama)
                    <span aria-hidden="true">·</span>
                    <span>Ditinjau oleh <span class="font-semibold text-putih">{{ $artikel->peninjau_nama }}</span></span>
                @endif
            </p>
        </header>

        @if ($artikel->sampul)
            <div class="mt-8 aspect-video">
                <x-foto :path="$artikel->sampul" :alt="$artikel->judul" sizes="(min-width: 768px) 768px, 100vw" eager />
            </div>
        @endif

        @if ($artikel->tldr)
            <aside class="mt-8 rounded-2xl border border-kuning/50 bg-kuning/10 p-5" aria-label="Ringkasan">
                <p class="text-xs font-bold tracking-widest text-kuning uppercase">Ringkasan singkat</p>
                <p class="mt-2 text-lg text-putih">{{ $artikel->tldr }}</p>
            </aside>
        @endif

        <div class="isi-artikel mt-10">
            {!! RichContentRenderer::make($artikel->isi)->fileAttachmentsDisk('public')->fileAttachmentsVisibility('public')->toHtml() !!}
        </div>

        @if ($faq->isNotEmpty())
            <section class="mt-14" aria-labelledby="judul-faq">
                <h2 id="judul-faq" class="text-2xl">Pertanyaan yang sering ditanyakan</h2>
                <div class="mt-6 grid gap-3">
                    @foreach ($faq as $item)
                        <details class="kartu group p-0">
                            <summary class="flex cursor-pointer list-none items-center justify-between gap-4 p-5 font-bold text-putih">
                                {{ $item['tanya'] }}
                                <span class="text-2xl text-kuning transition group-open:rotate-45" aria-hidden="true">+</span>
                            </summary>
                            <p class="px-5 pb-5">{{ $item['jawab'] }}</p>
                        </details>
                    @endforeach
                </div>
            </section>
        @endif

        @if ($sumber->isNotEmpty())
            <section class="mt-14" aria-labelledby="judul-sumber">
                <h2 id="judul-sumber" class="text-xl">Sumber &amp; referensi</h2>
                <ol class="mt-4 list-decimal space-y-2 pl-6 text-sm">
                    @foreach ($sumber as $item)
                        <li><a href="{{ $item['url'] }}" class="text-kuning underline underline-offset-4" target="_blank" rel="noopener">{{ $item['judul'] ?? $item['url'] }}</a></li>
                    @endforeach
                </ol>
            </section>
        @endif

        {{-- Share --}}
        <section class="mt-14 border-t border-garis pt-8" aria-labelledby="judul-share">
            <h2 id="judul-share" class="text-lg">Bagikan artikel ini</h2>
            <div class="mt-4 flex flex-wrap gap-2" data-share data-share-url="{{ route('artikel.bagikan', $artikel) }}">
                @foreach ($tautanShare as $platform => $link)
                    <a href="{{ $link }}" target="_blank" rel="noopener" data-share-platform="{{ $platform }}"
                       class="btn-ghost min-h-11 px-4 py-2 text-sm">{{ Artikel::PLATFORM_SHARE[$platform] }}</a>
                @endforeach
                <button type="button" data-share-platform="salin" data-share-copy="{{ $url }}" class="btn-ghost min-h-11 px-4 py-2 text-sm">Salin tautan</button>
            </div>
            <p class="mt-3 text-xs" data-share-status aria-live="polite"></p>
        </section>

        @if ($artikel->penulis_nama)
            <section id="penulis" class="kartu mt-10 flex gap-4" aria-label="Tentang penulis">
                <span class="grid size-14 shrink-0 place-items-center rounded-full bg-kuning text-xl font-extrabold text-navy-gelap" aria-hidden="true">{{ str($artikel->penulis_nama)->substr(0, 1) }}</span>
                <div>
                    <p class="text-xs font-bold tracking-widest text-kuning uppercase">Tentang penulis</p>
                    <p class="mt-1 text-lg font-bold text-putih">{{ $artikel->penulis_nama }}</p>
                    @if ($artikel->penulis_peran)
                        <p class="text-sm">{{ $artikel->penulis_peran }}</p>
                    @endif
                    @if ($artikel->penulis_bio)
                        <p class="mt-3 text-sm">{{ $artikel->penulis_bio }}</p>
                    @endif
                </div>
            </section>
        @endif
    </article>

    @if ($lainnya->isNotEmpty())
        <section class="mx-auto mt-20 max-w-6xl px-4">
            <h2 class="text-2xl">Artikel lainnya</h2>
            <div class="mt-6 grid gap-5 md:grid-cols-3">
                @foreach ($lainnya as $item)
                    <x-kartu-artikel :artikel="$item" />
                @endforeach
            </div>
        </section>
    @endif

    <x-cta-trial />
</x-layouts.app>
