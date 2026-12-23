<{{ $heading }} class="hc-heading">{{ $section->localized('title') }}</{{ $heading }}>
<div class="hc-panels-row">
    @foreach($slides as $index => $slide)
        <div :class="{ 'is-active': active === {{ $index }}, 'is-previous': previous === {{ $index }} }" @class(['hc-panel', 'is-active' => $index === 0])>
            <img src="{{ $slide['image'] }}" @if($slide['srcset']) srcset="{{ $slide['srcset'] }}" sizes="100vw" @endif {!! $index === 0 ? 'fetchpriority="high"' : 'loading="lazy"' !!} alt="">
            <div class="hc-shade"></div>
            <div :class="{ 'is-active': active === {{ $index }}, 'is-previous': previous === {{ $index }} }" @class(['hc-text', 'is-active' => $index === 0])>
                @if($slide['title'])<{{ $slideHeading }} class="hc-title">{{ $slide['title'] }}</{{ $slideHeading }}>@endif
                @if($slide['body'])<p class="hc-body">{{ $slide['body'] }}</p>@endif
                @include('public.home-sections.carousel.cta')
            </div>
            @if($hasControls)
                <button type="button" x-on:click="go({{ $index }})" class="hc-open"><span>{{ $slide['label'] ?: $index + 1 }}</span></button>
            @endif
        </div>
    @endforeach
</div>
@if($hasControls)
    @include('public.home-sections.carousel.toggle')
@endif
