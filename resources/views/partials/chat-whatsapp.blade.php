{{--
    Live chat WhatsApp: tombol mengambang + panel chat. Pesan dikirim lewat tautan wa.me,
    jadi klik tetap tercatat (dashboard, Pixel, CAPI) dan diberi kode VM oleh resources/js/app.js.
--}}
@php
    $cabangChat = collect($cabangSitus)->filter(fn ($item) => filled($item['wa']))->values();
    $topikChat = [
        'Biaya & paket program' => 'Halo Admin Villa Merah, saya ingin tanya biaya dan paket program.',
        'Jadwal trial class' => 'Halo Admin Villa Merah, saya ingin ikut trial class akhir pekan ini. Jadwalnya kapan saja?',
        'Program online' => 'Halo Admin Villa Merah, saya ingin tanya program online.',
        'Pilih jurusan' => 'Halo Admin Villa Merah, saya ingin konsultasi memilih jurusan dan program yang cocok.',
    ];
@endphp

@if ($cabangChat->isNotEmpty())
    <div class="fixed right-4 bottom-4 z-40 flex flex-col items-end gap-3 sm:right-6 sm:bottom-6" data-chat-wa>
        <section id="panel-chat-wa" class="hidden w-[min(22rem,calc(100vw-2rem))] origin-bottom-right overflow-hidden rounded-2xl border border-garis bg-navy-gelap shadow-2xl shadow-black/40" role="dialog" aria-labelledby="judul-chat-wa" data-chat-panel>
            <header class="flex items-center gap-3 bg-linear-to-br from-navy-terang to-navy-gelap px-4 py-3">
                <span class="relative shrink-0">
                    <img src="{{ asset('images/logo-villa-merah-512.png') }}" alt="" width="40" height="40" class="size-10 rounded-full bg-putih object-contain p-1">
                    <span class="absolute right-0 bottom-0 size-3 rounded-full border-2 border-navy-gelap bg-kuning" aria-hidden="true"></span>
                </span>
                <div class="min-w-0 flex-1">
                    <p id="judul-chat-wa" class="font-bold text-putih">Admin Villa Merah</p>
                    <p class="text-xs leading-snug text-abu">{{ $jamLayanan ? 'Layanan '.$jamLayanan : 'Biasanya membalas dalam beberapa menit' }}</p>
                </div>
                <button type="button" class="grid size-11 shrink-0 place-items-center rounded-lg text-abu hover:text-kuning" aria-label="Tutup chat" data-chat-tutup>
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
                </button>
            </header>

            <div class="max-h-[calc(100svh-17rem)] space-y-4 overflow-y-auto px-4 pt-4 pb-3">
                <p class="max-w-[85%] rounded-2xl rounded-tl-sm border border-garis bg-navy-kartu px-3 py-2 text-sm text-putih">
                    Halo! Ada yang bisa kami bantu? Pilih topik atau tulis pertanyaanmu, lalu lanjutkan chat di WhatsApp.
                </p>

                <div class="flex flex-wrap gap-2" aria-label="Topik cepat">
                    @foreach ($topikChat as $topik => $pesan)
                        <button type="button" class="min-h-9 rounded-full border border-garis px-3 py-1.5 text-xs font-semibold text-abu transition hover:border-kuning hover:text-kuning" data-chat-topik="{{ $pesan }}">{{ $topik }}</button>
                    @endforeach
                </div>

                @if ($cabangChat->count() > 1)
                    <fieldset>
                        <legend class="mb-2 text-xs font-bold tracking-wider text-abu uppercase">Chat dengan cabang</legend>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($cabangChat as $item)
                                <label class="flex min-h-10 cursor-pointer items-center rounded-full border border-garis px-3 py-1.5 text-xs font-semibold text-abu transition has-checked:border-kuning has-checked:bg-kuning has-checked:text-navy-gelap has-focus-visible:outline-2 has-focus-visible:outline-kuning">
                                    <input type="radio" name="cabang_chat" value="{{ $item['wa'] }}" class="sr-only" @checked($loop->first) data-chat-cabang>
                                    <span>{{ $item['nama'] }}</span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                @else
                    <input type="hidden" name="cabang_chat" value="{{ $cabangChat->first()['wa'] }}" data-chat-cabang>
                @endif

            </div>

            <div class="space-y-2 border-t border-garis px-4 pt-3 pb-4">
                <div>
                    <label for="pesan-chat-wa" class="sr-only">Pesan</label>
                    <textarea id="pesan-chat-wa" rows="2" maxlength="500" class="w-full resize-none rounded-xl border border-garis bg-navy-kartu px-3 py-2 text-sm text-putih placeholder:text-abu/70 focus:border-kuning focus:outline-none" placeholder="Tulis pertanyaanmu…" data-chat-pesan></textarea>
                </div>

                <a href="https://wa.me/{{ $cabangChat->first()['wa'] }}" class="btn-cta w-full" target="_blank" rel="noopener" data-chat-kirim>
                    <svg class="size-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12.04 2a9.9 9.9 0 0 0-8.5 14.98L2 22l5.17-1.5A9.9 9.9 0 1 0 12.04 2Zm0 18.1a8.2 8.2 0 0 1-4.2-1.15l-.3-.18-3.07.9.92-2.98-.2-.31a8.2 8.2 0 1 1 6.85 3.72Zm4.5-6.14c-.25-.12-1.46-.72-1.69-.8-.23-.08-.39-.12-.55.12-.17.25-.64.8-.78.96-.14.17-.29.19-.53.06a6.7 6.7 0 0 1-3.32-2.9c-.25-.43.25-.4.72-1.33.08-.16.04-.3-.02-.43l-.75-1.8c-.2-.48-.4-.41-.55-.42h-.47a.9.9 0 0 0-.65.3 2.75 2.75 0 0 0-.86 2.04 4.77 4.77 0 0 0 1 2.53 10.9 10.9 0 0 0 4.17 3.68c1.55.67 2.16.73 2.94.61.47-.07 1.46-.6 1.67-1.17.2-.58.2-1.07.14-1.17-.06-.1-.22-.17-.47-.29Z"/></svg>
                    Lanjut chat di WhatsApp
                </a>
                <p class="text-center text-xs text-abu">Kamu akan diarahkan ke aplikasi WhatsApp.</p>
            </div>
        </section>

        <div class="flex items-center gap-3">
            <button type="button" class="hidden rounded-xl border border-garis bg-navy-gelap px-3 py-2 text-sm font-semibold text-putih shadow-lg" data-chat-sapaan>
                Ada pertanyaan? <span class="text-kuning">Chat admin</span>
            </button>
            <button type="button" class="relative grid size-14 place-items-center rounded-full bg-kuning text-navy-gelap shadow-lg shadow-black/30 transition hover:-translate-y-0.5 hover:brightness-105" aria-label="Buka live chat WhatsApp" aria-expanded="false" aria-controls="panel-chat-wa" data-chat-tombol>
                <svg class="size-7" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" data-chat-ikon-buka><path d="M12.04 2a9.9 9.9 0 0 0-8.5 14.98L2 22l5.17-1.5A9.9 9.9 0 1 0 12.04 2Zm0 18.1a8.2 8.2 0 0 1-4.2-1.15l-.3-.18-3.07.9.92-2.98-.2-.31a8.2 8.2 0 1 1 6.85 3.72Zm4.5-6.14c-.25-.12-1.46-.72-1.69-.8-.23-.08-.39-.12-.55.12-.17.25-.64.8-.78.96-.14.17-.29.19-.53.06a6.7 6.7 0 0 1-3.32-2.9c-.25-.43.25-.4.72-1.33.08-.16.04-.3-.02-.43l-.75-1.8c-.2-.48-.4-.41-.55-.42h-.47a.9.9 0 0 0-.65.3 2.75 2.75 0 0 0-.86 2.04 4.77 4.77 0 0 0 1 2.53 10.9 10.9 0 0 0 4.17 3.68c1.55.67 2.16.73 2.94.61.47-.07 1.46-.6 1.67-1.17.2-.58.2-1.07.14-1.17-.06-.1-.22-.17-.47-.29Z"/></svg>
                <svg class="hidden size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" aria-hidden="true" data-chat-ikon-tutup><path d="M6 6l12 12M18 6 6 18"/></svg>
            </button>
        </div>
    </div>
@endif
