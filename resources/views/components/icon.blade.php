@props(['name'])
@php($path = \App\Support\Icon::path($name))
@if ($path)
<svg {{ $attributes->class(['icon']) }} xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" fill="currentColor" aria-hidden="true" focusable="false"><path d="{{ $path }}"/></svg>
@endif
