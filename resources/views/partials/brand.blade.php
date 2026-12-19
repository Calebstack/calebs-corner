@php($size = $size ?? 38)
<a class="co-brand" href="{{ $href ?? route('home') }}">
    @include('partials.logo', ['size' => $size])
    <span class="co-brand-text">Caleb's Corner<small>{{ $tag ?? 'Personal HQ' }}</small></span>
</a>
