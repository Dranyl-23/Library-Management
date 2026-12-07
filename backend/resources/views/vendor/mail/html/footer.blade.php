@props([
    'url' => '',
    'libraryName' => 'Folio Library',
    'libraryAddress' => '',
])
<tr>
<td>
<table class="footer" align="center" width="600" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td class="footer-cell" align="center">
@if (! empty($url))
<div class="footer-links">
<a href="{{ $url }}/catalog" target="_blank" rel="noopener">Browse Catalog</a>
&nbsp;&middot;&nbsp;
<a href="{{ $url }}/policies" target="_blank" rel="noopener">Policies &amp; Hours</a>
&nbsp;&middot;&nbsp;
<a href="{{ $url }}/login" target="_blank" rel="noopener">Member Portal</a>
</div>
@endif
@if (! empty($libraryAddress))
<p>{{ $libraryName }} &middot; {{ $libraryAddress }}</p>
@endif
{{ Illuminate\Mail\Markdown::parse($slot) }}
</td>
</tr>
</table>
</td>
</tr>
