@props([
    'items' => [],
])
@if (! empty($items))
<table class="details-card" width="100%" cellpadding="0" cellspacing="0" role="presentation">
@foreach ($items as $index => $item)
<tr>
<td class="{{ $index === count($items) - 1 ? 'details-row-last' : 'details-row' }}">
<div class="details-label">{{ $item['label'] }}</div>
<div class="details-value">{{ $item['value'] }}</div>
</td>
</tr>
@endforeach
</table>
@endif
