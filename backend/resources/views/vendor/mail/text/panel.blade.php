@props([
    'title' => null,
])
@if (! empty($title))
[{{ strtoupper($title) }}]
@endif
{{ trim($slot) }}
