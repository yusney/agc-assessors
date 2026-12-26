@extends('layouts.public')

@section('seo_title', __('messages.news.seo_title'))
@section('seo_description', __('messages.news.seo_description'))

@section('content')

@php $moreUrl = url(App\Support\LocalizedUrl::path('/actualitat')); @endphp

{{-- Header --}}
<section class="w-full px-6 md:px-8 max-w-[1280px] mx-auto py-16 md:py-20">
    <h1 class="font-headline text-[48px] font-semibold text-[#00346f] mb-3 tracking-tight leading-none">
        {{ __('messages.news.title') }}
    </h1>
    <p class="text-[18px] text-[#424751] max-w-2xl leading-relaxed font-light">
        {{ __('messages.news.subtitle') }}
    </p>
</section>

{{-- Grid --}}
<section class="w-full px-6 md:px-8 max-w-[1280px] mx-auto pt-12 pb-24"
         x-data="newsList()">
    @if(empty($news))
        <p class="text-[#64748B] text-center py-16">{{ __('messages.news.empty') }}</p>
    @else
    <div id="news-grid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-12">
        @foreach($news as $article)
            @include('public.news._article-card', ['article' => $article])
        @endforeach
    </div>

    @if($has_more)
    {{-- A real link, so older articles stay reachable without JavaScript --}}
    <div class="mt-16 flex flex-col items-center gap-4" x-show="hasMore">
        <a href="{{ $moreUrl }}?page={{ $page + 1 }}"
           class="btn-outline justify-center"
           :aria-busy="loading"
           @click.prevent="loadMore($el)">
            <span x-show="!loading">{{ __('messages.news.load_more') }}</span>
            <span x-show="loading" x-cloak>{{ __('messages.news.loading') }}</span>
        </a>
    </div>
    @endif
    @endif
</section>

<script>
function newsList() {
    return {
        page: {{ $page }},
        hasMore: {{ $has_more ? 'true' : 'false' }},
        loading: false,

        async loadMore(link) {
            if (this.loading) return;
            this.loading = true;

            try {
                const response = await fetch(`{{ $moreUrl }}?page=${this.page + 1}`, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                    },
                });

                if (!response.ok) throw new Error('Network response was not ok');

                const data = await response.json();
                const grid = document.getElementById('news-grid');
                const shown = grid.children.length;

                grid.insertAdjacentHTML('beforeend', data.html);
                this.page++;
                this.hasMore = data.has_more ?? false;
                link.href = `{{ $moreUrl }}?page=${this.page + 1}`;

                // Keyboard and screen reader users continue at the first new article.
                grid.children[shown]?.querySelector('h2 a')?.focus({ preventScroll: true });
            } catch (error) {
                window.location.assign(link.href);
            } finally {
                this.loading = false;
            }
        },
    };
}
</script>

@endsection
