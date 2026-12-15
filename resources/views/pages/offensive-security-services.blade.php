@extends('layouts.portfolio')

@section('title', content('page_offensive_security_services', 'title'))

@section('content')

@include('pages.partials.security-service-group', [
    'theme' => 'offensive',
    'eyebrow' => content('page_offensive_security_services', 'eyebrow'),
    'title' => content('page_offensive_security_services', 'title_2'),
    'summary' => content('page_offensive_security_services', 'summary'),
    'heroIcon' => content('page_offensive_security_services', 'hero_icon'),
    'heroImage' => content('page_offensive_security_services', 'hero_image'),
    'heroImageAlt' => content('page_offensive_security_services', 'hero_image_alt'),
    'services' => content_items('page_offensive_security_services_items'),
    'switchHref' => null,
    'switchLabel' => null,
    'ctaTitle' => content('page_offensive_security_services', 'cta_title'),
    'ctaText' => content('page_offensive_security_services', 'cta_text'),
])

@endsection
