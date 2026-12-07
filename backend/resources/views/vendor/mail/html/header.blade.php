@props([
    'url',
    'eyebrow' => 'Library Notice',
    'level' => 'info',
])
@php
    $dotColor = match ($level) {
        'error' => '#f87171',
        'success' => '#9efc65',
        default => '#9efc65',
    };
@endphp
<tr>
<td class="brand-header">
<table width="100%" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td valign="middle" align="left">
<a href="{{ $url }}" class="brand-link" target="_blank" rel="noopener">
<table cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td valign="middle" style="padding-right:12px;">
<table cellpadding="0" cellspacing="0" role="presentation" style="width:38px;height:38px;background-color:#1b2d2d;border:1px solid #2b4242;border-radius:10px;">
<tr>
<td align="center" valign="bottom" style="padding:8px 7px 7px 7px;">
<table cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td valign="bottom" style="padding-right:3px;"><div style="width:5px;height:20px;background-color:#ffffff;border-radius:1.5px;font-size:0;line-height:0;">&nbsp;</div></td>
<td valign="bottom" style="padding-right:3px;"><div style="width:5px;height:15px;background-color:#ffffff;border-radius:1.5px;font-size:0;line-height:0;">&nbsp;</div></td>
<td valign="bottom"><div style="width:5px;height:18px;background-color:#9efc65;border-radius:1.5px;font-size:0;line-height:0;">&nbsp;</div></td>
</tr>
</table>
</td>
</tr>
</table>
</td>
<td valign="middle">
<div class="brand-wordmark">{{ trim($slot) ?: 'Folio' }}</div>
<div class="brand-tagline">Library Portal</div>
</td>
</tr>
</table>
</a>
</td>
<td class="eyebrow-col" valign="middle" align="right">
<span class="eyebrow-badge"><span style="color:{{ $dotColor }};font-size:10px;">&#9679;</span>&nbsp;&nbsp;{{ $eyebrow }}</span>
</td>
</tr>
</table>
</td>
</tr>
