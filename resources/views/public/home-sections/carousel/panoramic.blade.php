@foreach($slides as $index => $slide)
    <div :class="{ 'is-active': active === {{ $index }}, 'is-previous': previous === {{ $index }} }" @class(['hc-image', 'is-active' => $index === 0])>
        <img src="{{ $slide['image'] }}" @if($slide['srcset']) srcset="{{ $slide['srcset'] }}" sizes="100vw" @endif {!! $index === 0 ? 'fetchpriority="high"' : 'loading="lazy"' !!} alt="">
    </div>
@endforeach
<div class="hc-shade"></div>

<div class="hc-container">
    <{{ $heading }} class="hc-heading">{{ $section->localized('title') }}</{{ $heading }}>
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

    @if($hasControls)
        <div class="hc-controls">
            <div class="hc-tabs">
                @foreach($slides as $index => $slide)
                    <button type="button" x-on:click="go({{ $index }})" :aria-pressed="active === {{ $index }}" :class="{ 'is-active': active === {{ $index }}, 'is-previous': previous === {{ $index }} }" @class(['hc-tab', 'is-active' => $index === 0])>
                        <span class="hc-bar"><span></span></span>
                        <span class="hc-label">{{ $slide['label'] ?: $index + 1 }}</span>
                    </button>
                @endforeach
            </div>
            @include('public.home-sections.carousel.toggle')
        </div>
    @endif
</div>
