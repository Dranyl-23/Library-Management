@php
    try {
        $publicInfo = app(\App\Services\PolicyService::class)->publicInfo();
    } catch (\Throwable) {
        $publicInfo = (array) config('library.public_info', []);
    }
    $libraryName = (string) ($publicInfo['library_name'] ?? config('app.name', 'Folio'));
    $resolvedEyebrow = $eyebrow ?? match ($level ?? 'info') {
        'success' => 'Confirmed',
        'error' => 'Action Required',
        default => 'Library Notice',
    };
@endphp
<x-mail::message :eyebrow="$resolvedEyebrow" :preheader="$preheader ?? null" :level="$level ?? 'info'">
{{-- Greeting --}}
@if (! empty($greeting))
# {{ $greeting }}
@else
@if (($level ?? 'info') === 'error')
# @lang('Whoops!')
@else
# @lang('Hello!')
@endif
@endif

{{-- Intro Lines --}}
@foreach ($introLines as $line)
{{ $line }}

@endforeach

{{-- Structured Metadata Summary Card --}}
@if (! empty($details))
<x-mail::details :items="$details" />
@endif

{{-- Optional Callout Note --}}
@if (! empty($callout['body']))
<x-mail::panel :title="$callout['title'] ?? null">
{{ $callout['body'] }}
</x-mail::panel>
@endif

{{-- Action Button --}}
@isset($actionText)
<?php
    $color = match ($level ?? 'info') {
        'success', 'error' => $level,
        default => 'primary',
    };
?>
<x-mail::button :url="$actionUrl" :color="$color">
{{ $actionText }}
</x-mail::button>
@endisset

{{-- Outro Lines --}}
@foreach ($outroLines as $line)
{{ $line }}

@endforeach

{{-- Salutation --}}
<div class="salutation">
@if (! empty($salutation))
{!! nl2br(e($salutation)) !!}
@else
@lang('Regards,')<br>
<strong>{{ $libraryName }}</strong>
@endif
</div>

{{-- Subcopy --}}
@isset($actionText)
<x-slot:subcopy>
@lang(
    "If you're having trouble clicking the \":actionText\" button, copy and paste the URL below into your web browser:",
    [
        'actionText' => $actionText,
    ]
)<br>
<span class="break-all">[{{ $displayableActionUrl }}]({{ $actionUrl }})</span>
</x-slot:subcopy>
@endisset
</x-mail::message>
