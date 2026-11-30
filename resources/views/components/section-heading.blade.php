@props(['label' => null, 'as' => 'h2'])

<div {{ $attributes->merge(['class' => 'max-w-3xl']) }}>
    @if ($label)
        <span class="label">{{ $label }}</span>
    @endif
    <{{ $as }} class="mt-4 text-3xl md:text-4xl">{{ $slot }}</{{ $as }}>
    @isset($description)
        <p class="mt-4 text-lg">{{ $description }}</p>
    @endisset
</div>
