@props(['judul', 'data', 'total'])

{{--
    Grafik batang horizontal satu warna (kuning) untuk infografis.
    Satu seri = tanpa legenda; angka & persentase ditulis langsung di samping batang.
    Hover/fokus menyorot baris (tooltip berupa teks yang selalu terlihat).
--}}
@php
    $maks = max(1, collect($data)->max('nilai'));
@endphp

<figure {{ $attributes->merge(['class' => 'kartu p-5']) }}>
    <figcaption class="text-sm font-bold tracking-widest text-kuning uppercase">{{ $judul }}</figcaption>
    <ul class="mt-4 grid gap-2.5" role="list">
        @foreach ($data as $baris)
            @php
                $persen = $total > 0 ? round($baris['nilai'] / $total * 100) : 0;
            @endphp
            <li class="group grid grid-cols-[minmax(0,8.5rem)_1fr_4.5rem] items-center gap-3 rounded-md px-1 py-0.5 transition hover:bg-navy-gelap/60 focus-visible:bg-navy-gelap/60" tabindex="0"
                aria-label="{{ $baris['label'] }}: {{ $baris['nilai'] }} penerimaan, {{ $persen }} persen">
                <span class="truncate text-sm text-putih" title="{{ $baris['label'] }}">{{ $baris['label'] }}</span>
                <span class="h-3 overflow-hidden rounded-r bg-navy-gelap/70" aria-hidden="true">
                    <span class="block h-full rounded-r bg-kuning transition-[filter] group-hover:brightness-110" style="width: {{ max(2, round($baris['nilai'] / $maks * 100)) }}%"></span>
                </span>
                <span class="text-right text-sm font-bold text-putih tabular-nums">{{ $baris['nilai'] }} <span class="text-xs font-normal text-abu">{{ $persen }}%</span></span>
            </li>
        @endforeach
    </ul>
</figure>
