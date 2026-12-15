@php
    $driveVideo = preg_match('~^https://drive\.google\.com/file/d/([a-zA-Z0-9_-]+)(?:/|$)~', $heroVideo, $driveMatch);
    $autoplayVideo = ! empty($heroVideoAutoplay);
    $backgroundVideo = ! empty($heroVideoBackground);
@endphp
@if ($driveVideo)
    <iframe src="https://drive.google.com/file/d/{{ $driveMatch[1] }}/preview"
            title="{{ $heroCaption ?? 'Career video' }}"
            allow="autoplay; fullscreen" allowfullscreen></iframe>
@elseif ($backgroundVideo)
    {{-- Muted autoplay is the only kind browsers allow without a click; visitors can turn sound on. --}}
    <video autoplay muted loop playsinline preload="auto" data-hero-background aria-label="{{ $heroCaption ?? 'Career video' }}">
        <source src="{{ asset($heroVideo) }}">
    </video>
@else
    <video controls playsinline @if ($autoplayVideo) autoplay muted loop @endif preload="{{ $autoplayVideo ? 'auto' : 'metadata' }}" aria-label="{{ $heroCaption ?? 'Career video' }}">
        <source src="{{ asset($heroVideo) }}">
        Your browser does not support video playback.
    </video>
@endif
