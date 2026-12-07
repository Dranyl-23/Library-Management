@props([
    'eyebrow' => 'Library Notice',
    'preheader' => null,
    'level' => 'info',
])
@php
    $frontendUrl = rtrim((string) config('app.frontend_url', config('app.url', 'http://localhost:5173')), '/');
    try {
        $publicInfo = app(\App\Services\PolicyService::class)->publicInfo();
    } catch (\Throwable) {
        $publicInfo = (array) config('library.public_info', []);
    }
    $libraryName = (string) ($publicInfo['library_name'] ?? config('app.name', 'Folio'));
    $libraryAddress = (string) ($publicInfo['address'] ?? '');
@endphp
<x-mail::layout :preheader="$preheader" :level="$level">
<x-slot:header>
<x-mail::header :url="$frontendUrl" :eyebrow="$eyebrow" :level="$level">
{{ config('app.name', 'Folio') }}
</x-mail::header>
</x-slot:header>

{!! $slot !!}

@isset($subcopy)
<x-slot:subcopy>
<x-mail::subcopy>
{!! $subcopy !!}
</x-mail::subcopy>
</x-slot:subcopy>
@endisset

<x-slot:footer>
<x-mail::footer :url="$frontendUrl" :library-name="$libraryName" :library-address="$libraryAddress">
© {{ date('Y') }} {{ $libraryName }}. All rights reserved.
</x-mail::footer>
</x-slot:footer>
</x-mail::layout>
