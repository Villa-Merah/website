@use('App\Models\Promo')
@php
    $pratinjau = auth()->check() && request()->filled('promo_pratinjau');
    $promo = match (true) {
        $pratinjau => Promo::query()->find(request()->integer('promo_pratinjau')),
        session()->has('pendaftaran_wa_url') => null, // baru saja mendaftar: jangan ganggu
        default => Promo::untukHalaman(request()->route()?->getName()),
    };
@endphp

@if ($promo)
    {{-- Pop-up promo, diatur di Admin → Promo & Pop-up --}}
    <dialog data-promo
            data-id="{{ $promo->id }}"
            data-kunci="promo-{{ $promo->id }}-{{ $promo->updated_at?->timestamp }}"
            data-pemicu="{{ $pratinjau ? 'langsung' : $promo->pemicu }}"
            data-tunda="{{ $promo->tunda_detik }}"
            data-scroll="{{ $promo->scroll_persen }}"
            data-frekuensi="{{ $pratinjau ? 'selalu' : $promo->frekuensi }}"
            data-hari="{{ $promo->frekuensi_hari }}"
            data-url-catat="{{ route('promo.catat', $promo) }}"
            data-pratinjau="{{ $pratinjau ? '1' : '0' }}"
            data-nama="{{ $promo->nama_internal }}"
            aria-labelledby="judul-promo"
            class="m-auto w-[calc(100%-2rem)] max-w-lg overflow-hidden rounded-3xl border border-garis bg-navy-kartu p-0 text-abu shadow-2xl backdrop:bg-navy-gelap/80 backdrop:backdrop-blur-sm max-sm:mb-0 max-sm:w-full max-sm:max-w-none max-sm:rounded-b-none">
        <div class="relative">
            <button type="button" data-promo-tutup
                    class="absolute top-3 right-3 z-10 grid size-10 place-items-center rounded-full bg-navy-gelap/80 text-putih transition hover:bg-navy-gelap hover:text-kuning"
                    aria-label="Tutup penawaran">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" d="M6 6l12 12M18 6 6 18"/></svg>
            </button>

            @if ($promo->gambar)
                <div class="aspect-video bg-navy-gelap">
                    <x-foto :path="$promo->gambar" alt="" sizes="(min-width: 640px) 512px, 100vw" class="rounded-none border-0" />
                </div>
            @endif

            <div class="p-6 sm:p-7">
                @if ($pratinjau)
                    <p class="mb-3 rounded-lg bg-putih/10 px-3 py-1.5 text-xs text-putih">Mode pratinjau admin · status: {{ $promo->status() }} · tidak dihitung di statistik</p>
                @endif

                @if ($promo->label)
                    <span class="label">{{ $promo->label }}</span>
                @endif
                <h2 id="judul-promo" class="mt-3 text-2xl leading-tight sm:text-3xl">{{ $promo->judul }}</h2>
                @if ($promo->deskripsi)
                    <p class="mt-3 whitespace-pre-line">{{ $promo->deskripsi }}</p>
                @endif

                @if ($promo->hitung_mundur && $promo->selesai_pada)
                    <p class="mt-4 rounded-xl border border-kuning/40 bg-kuning/10 px-4 py-3 text-sm text-putih">
                        Berakhir <time datetime="{{ $promo->selesai_pada->toAtomString() }}" data-promo-hitung="{{ $promo->selesai_pada->toAtomString() }}" class="font-bold text-kuning">{{ $promo->selesai_pada->timezone(\App\Support\WaktuLokal::ZONA)->translatedFormat('d F Y, H:i') }} WIB</time>
                    </p>
                @endif

                <div class="mt-6 flex flex-wrap items-center gap-3">
                    <a href="{{ $promo->urlTujuan() }}" data-promo-klik class="btn-cta grow sm:grow-0"
                       @if (in_array($promo->tujuan, ['whatsapp', 'url'], true)) target="_blank" rel="noopener" @endif>{{ $promo->tombol_teks }}</a>
                    <button type="button" data-promo-tutup class="text-sm font-semibold text-abu underline underline-offset-4 hover:text-putih">Nanti saja</button>
                </div>
            </div>
        </div>
    </dialog>
@endif
