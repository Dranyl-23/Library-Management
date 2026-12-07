@props([
    'items' => [],
])
@if (! empty($items))
----------------------------------------------------------------
@foreach ($items as $item)
{{ strtoupper($item['label']) }}: {{ $item['value'] }}
@endforeach
----------------------------------------------------------------
@endif
