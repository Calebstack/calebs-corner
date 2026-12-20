@php($size = $size ?? 38)
<a class="co-brand" href="{{ $href ?? route('home') }}">
    @include('partials.logo', ['size' => $size])
    <span class="co-brand-text">
        <span class="co-brand-name" data-text="Caleb's Corner">Caleb's Corner</span>
        <small>{{ $tag ?? 'Personal HQ' }}</small>
    </span>
</a>
