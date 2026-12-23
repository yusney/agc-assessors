@if($slide['cta'])
    <a href="{{ $slide['url'] }}" class="hc-cta">
        {{ $slide['cta'] }}
        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">&#xe941;</span>
    </a>
@endif
