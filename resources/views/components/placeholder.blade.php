@props(['label' => 'Foto'])

{{-- [TODO] Ganti placeholder ini dengan foto asli (WebP, loading="lazy", alt jelas, dengan izin siswa) --}}
<div {{ $attributes->merge(['class' => 'grid place-items-center rounded-2xl border border-dashed border-garis bg-navy-kartu/70 p-4 text-center']) }} role="img" aria-label="Tempat foto: {{ $label }}">
    <div>
        <svg class="mx-auto size-8 text-garis" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="m21 16-5-5L5 20"/></svg>
        <p class="mt-2 text-xs font-semibold text-abu">{{ $label }}</p>
        <p class="text-[10px] tracking-widest text-garis uppercase">TODO foto</p>
    </div>
</div>
