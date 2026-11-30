@props(['nama' => null, 'path' => null, 'alt', 'sizes' => '(min-width: 1024px) 50vw, 100vw', 'eager' => false])

@php
    // Varian {dasar}-800.webp dan -1600.webp. "nama" = file di public/images,
    // "path" = path dasar dari database (mis. images/karya-x atau storage/galeri/abc).
    $dasar = $path ?? "images/{$nama}";

    $varian = collect([800, 1600])->mapWithKeys(function (int $ukuran) use ($dasar) {
        $file = "{$dasar}-{$ukuran}.webp";
        [$lebar, $tinggi] = (is_file(public_path($file)) ? getimagesize(public_path($file)) : false) ?: [$ukuran, $ukuran];

        return [$ukuran => ['url' => asset($file), 'lebar' => $lebar, 'tinggi' => $tinggi]];
    });
    $kecil = $varian[800];
@endphp

<img
    src="{{ $kecil['url'] }}"
    srcset="{{ $varian->map(fn ($item) => "{$item['url']} {$item['lebar']}w")->implode(', ') }}"
    sizes="{{ $sizes }}"
    width="{{ $kecil['lebar'] }}"
    height="{{ $kecil['tinggi'] }}"
    alt="{{ $alt }}"
    loading="{{ $eager ? 'eager' : 'lazy' }}"
    @if ($eager) fetchpriority="high" @endif
    decoding="async"
    {{ $attributes->merge(['class' => 'h-full w-full rounded-2xl border border-garis object-cover']) }}
>
