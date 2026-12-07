@props([
    'url',
    'eyebrow' => 'Library Notice',
])
{{ strtoupper(trim($slot) ?: 'FOLIO') }} — {{ strtoupper($eyebrow) }}
{{ $url }}
================================================================
