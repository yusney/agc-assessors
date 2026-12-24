@php
    $locale = app()->getLocale();
    $heading = $headingTag ?? 'h2';
    $slideHeading = $heading === 'h1' ? 'h2' : 'h3';
    $interval = min(30, max(3, (int) ($section->setting('carousel_interval') ?? 6)));
    $autoplay = (bool) ($section->setting('carousel_autoplay') ?? true);

    $slides = $items->map(function (array $item) use ($locale): array {
        $text = fn (string $field): string => trim((string) (data_get($item, "{$field}.{$locale}") ?: data_get($item, "{$field}.ca")));
        $url = trim((string) data_get($item, 'cta_url'));

        if ($url !== '' && ! preg_match('~^(https?://|mailto:|tel:|#)~i', $url)) {
            $url = preg_match('~[:\\\\]|^//~', $url)
                ? ''
                : \App\Support\LocalizedUrl::path(\App\Support\LocalizedUrl::withoutLocale($url));
        }

        return [
            'title' => $text('title'),
            'label' => $text('eyebrow') ?: $text('title'),
            'body' => $text('body'),
            'cta' => $url === '' ? '' : $text('cta_label'),
            'url' => $url,
            'image' => $item['_resolved_image'],
            'srcset' => $item['_srcset'],
        ];
    });
    $hasControls = $slides->count() > 1;
    // The light panels only change the colours of the panels.
    $layout = $design === 'panels-light' ? 'panels' : $design;
@endphp

<section
    x-data="heroCarousel({ count: {{ $slides->count() }}, interval: {{ $interval }}, autoplay: {{ $autoplay ? 'true' : 'false' }} })"
    :class="{ 'is-started': started, 'is-playing': playing, 'has-moved': previous !== -1 }"
    x-on:focusin="pauseForKeyboard($event)"
    aria-label="{{ $section->localized('title') }}"
    style="--hc-interval: {{ $interval }}s; --hc-others: {{ $slides->count() - 1 }}"
    @class(['hc', 'hc-'.$layout, 'hc-panels-light' => $design === 'panels-light'])
>
    @include('public.home-sections.carousel.' . $layout)
</section>
