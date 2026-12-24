@php $stats = collect($section->setting('stats', [])); @endphp

@if($stats->isNotEmpty() && $section->setting('stats_design') === 'band')
<section class="stats-band w-full bg-[#00346f] text-white" aria-labelledby="stats-heading">
    <h2 id="stats-heading" class="sr-only">{{ __('messages.stats.title') }}</h2>
    <div class="w-full max-w-[1280px] mx-auto px-6 md:px-8 py-6 md:py-7 grid grid-cols-2 md:flex gap-y-6">
        @foreach($stats as $stat)
            <div class="md:flex-1 pr-3 max-md:even:border-l max-md:even:pl-5 md:not-first:border-l md:not-first:pl-7 border-white/25">
                <p class="font-headline text-[24px] md:text-[clamp(26px,2.7vw,38px)] leading-none font-semibold whitespace-nowrap">{{ data_get($stat, 'value') }}</p>
                <p class="mt-2 text-[15px] md:text-[16px] leading-snug text-[#d7e4f5]">{{ data_get($stat, 'label.' . app()->getLocale()) ?: data_get($stat, 'label.ca') }}</p>
            </div>
        @endforeach
    </div>
</section>
@elseif($stats->isNotEmpty())
<section class="w-full max-w-[1280px] mx-auto px-6 md:px-8 py-8 md:py-10" aria-labelledby="stats-heading">
    <h2 id="stats-heading" class="sr-only">{{ __('messages.stats.title') }}</h2>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 bg-white rounded-[2rem] border border-[#E2E8F0]/50 p-8 md:p-10 shadow-[0_2px_20px_-4px_rgba(0,0,0,0.05)]">
        @foreach($stats as $stat)
            <div class="flex flex-col items-center text-center">
                <p class="font-headline text-[44px] md:text-[56px] leading-none text-[#00346f] font-semibold">{{ data_get($stat, 'value') }}</p>
                <p class="mt-3 max-w-[14rem] text-[16px] text-[#64748B] font-light">{{ data_get($stat, 'label.' . app()->getLocale()) ?: data_get($stat, 'label.ca') }}</p>
            </div>
        @endforeach
    </div>
</section>
@endif
