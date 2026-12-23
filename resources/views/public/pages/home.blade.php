@extends('layouts.public')

@section('seo_title', __('messages.home.seo_title'))
@section('seo_description', __('messages.home.seo_description'))

@section('content')
@php
    // One <h1> per page: the first hero or, without one, the first section that
    // actually shows a title (some sections render nothing when empty).
    $hero = $sections->firstWhere('type', 'hero');
    $hasHeading = false;
@endphp
@foreach($sections as $section)
    @continue(! view()->exists('public.home-sections.' . $section->type))
    @php
        $isHeading = $hero ? $section->is($hero) : ! $hasHeading;
        $html = view('public.home-sections.' . $section->type, [
            'section'    => $section,
            'services'   => $services,
            'news'       => $news,
            'offices'    => $offices,
            'mapsApiKey' => $mapsApiKey,
            'headingTag' => $isHeading ? 'h1' : 'h2',
        ])->render();
        $hasHeading = $hasHeading || str_contains($html, '<h1');
    @endphp
    {!! $html !!}
@endforeach

@endsection
