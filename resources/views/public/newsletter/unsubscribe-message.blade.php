@extends('layouts.public')

@section('seo_title', $title . ' - AGC Assessors')

@section('content')

<section class="pt-32 pb-32">
    <article class="max-w-[720px] mx-auto px-6 md:px-0 text-center">
        <h1 class="font-headline text-[32px] md:text-[40px] leading-[1.15] tracking-tight text-[#1E293B] mb-6">{{ $title }}</h1>
        <p class="text-[18px] text-[#64748B] leading-relaxed mb-10 max-w-lg mx-auto">{{ $message }}</p>

        @isset($confirmAction)
            <form action="{{ $confirmAction }}" method="POST">
                @csrf
                <button type="submit" class="btn-primary text-[16px] px-8 py-4">{{ __('messages.newsletter.unsubscribe_form_submit') }}</button>
            </form>
        @endisset
    </article>
</section>

@endsection
