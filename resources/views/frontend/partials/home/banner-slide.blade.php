@php
    $slideType = ($slide['type'] ?? 'image') === 'video' ? 'video' : 'image';
    $slideUrl = \App\Support\PageSettings::heroSlideMediaUrl($slide['media'] ?? '');
@endphp
@if($slideType === 'video')
    <video autoplay loop muted playsinline src="{{ $slideUrl }}"></video>
@else
    <div class="hero-banner-image" style="background-image: url('{{ $slideUrl }}');"></div>
@endif
