<div class="hc-photos">
    @foreach($slides as $index => $slide)
        <div :class="{ 'is-active': active === {{ $index }}, 'is-previous': previous === {{ $index }} }" @class(['hc-image', 'is-active' => $index === 0])>
            <img src="{{ $slide['image'] }}" @if($slide['srcset']) srcset="{{ $slide['srcset'] }}" sizes="100vw" @endif {!! $index === 0 ? 'fetchpriority="high"' : 'loading="lazy"' !!} alt="">
        </div>
    @endforeach
</div>

<div class="hc-container">
    <div class="hc-topline">
        <{{ $heading }} class="hc-heading">{{ $section->localized('title') }}</{{ $heading }}>
        @if($hasControls)
            <div class="hc-controls">
                <span class="hc-count" x-text="`${active + 1} / ${count}`">1 / {{ $slides->count() }}</span>
                <button type="button" x-on:click="go(active - 1)" aria-label="{{ __('messages.home.carousel_previous') }}" class="hc-button">
                    <span class="material-symbols-outlined" aria-hidden="true">chevron_left</span>
                </button>
                <button type="button" x-on:click="go(active + 1)" aria-label="{{ __('messages.home.carousel_next') }}" class="hc-button">
                    <span class="material-symbols-outlined" aria-hidden="true">chevron_right</span>
                </button>
                @include('public.home-sections.carousel.toggle')
            </div>
        @endif
    </div>
    <div class="hc-stack">
        @foreach($slides as $index => $slide)
            <div :class="{ 'is-active': active === {{ $index }}, 'is-previous': previous === {{ $index }} }" @class(['hc-text', 'is-active' => $index === 0])>
                @if($slide['title'])<{{ $slideHeading }} class="hc-title">{{ $slide['title'] }}</{{ $slideHeading }}>@endif
                <div class="hc-details">
                    @if($slide['body'])<p class="hc-body">{{ $slide['body'] }}</p>@endif
                    @include('public.home-sections.carousel.cta')
                </div>
            </div>
        @endforeach
    </div>
</div>
