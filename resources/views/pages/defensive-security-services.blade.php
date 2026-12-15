@extends('layouts.portfolio')

@section('title', content('page_defensive_security_services', 'title'))

@section('content')

@include('pages.partials.security-service-group', [
    'theme' => 'defensive',
    'eyebrow' => content('page_defensive_security_services', 'eyebrow'),
    'title' => content('page_defensive_security_services', 'title_2'),
    'summary' => content('page_defensive_security_services', 'summary'),
    'heroIcon' => content('page_defensive_security_services', 'hero_icon'),
    'heroImage' => content('page_defensive_security_services', 'hero_image'),
    'heroImageAlt' => content('page_defensive_security_services', 'hero_image_alt'),
    'services' => content_items('page_defensive_security_services_items'),
    'switchHref' => null,
    'switchLabel' => null,
    'ctaTitle' => content('page_defensive_security_services', 'cta_title'),
    'ctaText' => content('page_defensive_security_services', 'cta_text'),
])

@endsection
