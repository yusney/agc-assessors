@if(!empty($offices))
@php $officesUrl = LaravelLocalization::getLocalizedURL(app()->getLocale(), '/oficines'); @endphp
<section class="w-full max-w-[1280px] mx-auto px-6 md:px-8 pt-4 pb-16 md:pb-20" id="oficines" aria-label="{{ __('messages.offices.carousel_label') }}">

    {{-- Section header: title left, optional CTA right (same pattern as news_highlight) --}}
    <div class="flex flex-col md:flex-row justify-between items-end mb-10 gap-6">
        <div class="max-w-2xl">
            <{{ $headingTag ?? 'h2' }} class="font-headline text-[36px] md:text-[48px] text-[#1E293B] mb-4 tracking-tight font-semibold leading-none">
                {{ $section->localized('title') }}
            </{{ $headingTag ?? 'h2' }}>
            @if($section->localized('subtitle'))
                <p class="text-[20px] text-[#64748B] font-light">{{ $section->localized('subtitle') }}</p>
            @endif
        </div>

        @if($section->localized('cta_label') && $section->cta_url)
            <a href="{{ $officesUrl }}"
               class="hidden md:inline-flex items-center text-[#1E293B] font-medium text-[15px] hover:text-[#00346f] transition-colors pb-1 border-b-2 border-transparent hover:border-[#00346f]">
                {{ $section->localized('cta_label') }}
                <span class="material-symbols-outlined ml-1 text-[20px]">&#xe5c8;</span>
            </a>
        @endif
    </div>

    {{-- Leaflet map — only offices with lat+lng --}}
    @php
        $officesForMap = array_values(array_filter(array_map(function ($o) {
            if ($o->lat() === null || $o->lng() === null) return null;
            return [
                'id'      => $o->id(),
                'name'    => $o->name()->get(app()->getLocale()),
                'address' => $o->address()->get(app()->getLocale()),
                'lat'     => $o->lat(),
                'lng'     => $o->lng(),
                'slug'    => $o->publicSlug(app()->getLocale()),
            ];
        }, $offices)));
    @endphp

    @if(!empty($officesForMap))
    @vite('resources/js/map.js')

    <div id="offices-map-home" class="relative z-0 isolate w-full rounded-2xl overflow-hidden mb-10" style="min-height: 400px;"></div>

    <script>
    document.addEventListener('DOMContentLoaded', function () { whenMapVisible('offices-map-home', function (L) {
        var offices = @json($officesForMap);
        var baseUrl  = @json($officesUrl);
        var map = L.map('offices-map-home', { scrollWheelZoom: false });

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
            maxZoom: 19
        }).addTo(map);

        var directionsLabel = @json(__('messages.offices.directions'));
        var seeOfficeLabel  = @json(__('messages.offices.see_office'));

        // Build the popup via DOM API (textContent) so office name/address with
        // quotes, apostrophes, or HTML chars cannot break the popup HTML or
        // inject markup.
        function buildPopup(o) {
            var wrapper = document.createElement('div');
            wrapper.style.minWidth = '200px';
            wrapper.style.fontFamily = 'inherit';

            var name = document.createElement('strong');
            name.style.cssText = 'color:#00346f;font-size:14px;display:block;margin-bottom:4px';
            name.textContent = o.name;
            wrapper.appendChild(name);

            var address = document.createElement('span');
            address.style.cssText = 'color:#64748B;font-size:13px;display:block;margin-bottom:10px';
            address.textContent = o.address;
            wrapper.appendChild(address);

            var actions = document.createElement('div');
            actions.style.cssText = 'display:flex;gap:6px;align-items:center;flex-wrap:wrap';

            var dirLink = document.createElement('a');
            dirLink.href = 'https://www.google.com/maps/dir/?api=1&destination=' + o.lat + ',' + o.lng;
            dirLink.target = '_blank';
            dirLink.rel = 'noopener';
            dirLink.style.cssText = 'color:#64748B;font-size:12px;font-weight:600;text-decoration:none;border:1px solid #E2E8F0;padding:4px 10px;border-radius:6px;white-space:nowrap';
            dirLink.textContent = directionsLabel;
            dirLink.addEventListener('mouseover', function () { dirLink.style.borderColor = '#00346f'; dirLink.style.color = '#00346f'; });
            dirLink.addEventListener('mouseout',  function () { dirLink.style.borderColor = '#E2E8F0'; dirLink.style.color = '#64748B'; });
            actions.appendChild(dirLink);

            var seeLink = document.createElement('a');
            seeLink.href = baseUrl + '/' + o.slug;
            seeLink.style.cssText = 'color:#fff;font-size:12px;font-weight:600;text-decoration:none;background:#00346f;padding:4px 10px;border-radius:6px;white-space:nowrap';
            seeLink.textContent = seeOfficeLabel;
            seeLink.addEventListener('mouseover', function () { seeLink.style.background = '#00B4D8'; });
            seeLink.addEventListener('mouseout',  function () { seeLink.style.background = '#00346f'; });
            actions.appendChild(seeLink);

            wrapper.appendChild(actions);
            return wrapper;
        }

        var markers = offices.map(function (o) {
            var m = L.marker([o.lat, o.lng]).addTo(map);
            m.bindPopup(buildPopup(o));
            m.on('mouseover', function () { m.openPopup(); });
            return m;
        });

        if (markers.length === 1) {
            map.setView([offices[0].lat, offices[0].lng], 14);
        } else if (markers.length > 1) {
            var group = L.featureGroup(markers);
            map.fitBounds(group.getBounds().pad(0.2));
        } else {
            map.setView([41.3879, 2.16992], 7);
        }
    }); });
    </script>
    @endif

    {{-- Office cards: native horizontal scroll, the buttons move one full view --}}
    @php $carouselOffices = array_slice($offices, 0, (int) $section->setting('limit', 6)); @endphp

    <div x-data="officesCarousel({{ count($carouselOffices) }})" role="group" aria-label="{{ __('messages.offices.carousel_label') }}">
        <ul x-ref="track" x-on:scroll.passive="update()" data-offices-track
            class="relative flex gap-4 md:gap-6 overflow-x-auto snap-x snap-mandatory hide-scrollbar">
            @foreach($carouselOffices as $office)
            <li class="snap-start shrink-0 basis-[88%] md:basis-[calc((100%-24px)/2)] lg:basis-[calc((100%-48px)/3)] flex flex-col
                       bg-white rounded-2xl border border-[#E2E8F0] hover:border-[#00346f] transition-colors duration-300 p-6">
                <h3 class="font-headline text-[20px] font-semibold text-[#00346f] mb-4">
                    {{ $office->name()->get(app()->getLocale()) }}
                </h3>

                <div class="flex flex-col gap-2 mb-6 text-[15px] text-[#475569] leading-snug">
                    <p class="flex items-start gap-2.5">
                        <span class="material-symbols-outlined text-[#00346f] text-[20px] shrink-0" aria-hidden="true">&#xe0c8;</span>
                        <span>{{ $office->address()->get(app()->getLocale()) }}, {{ $office->city()->get(app()->getLocale()) }}</span>
                    </p>
                    @if($office->phone())
                        <a href="tel:{{ preg_replace('/[^+\d]/', '', $office->phone()) }}" class="flex items-center gap-2.5 py-0.5 hover:text-[#00346f] transition-colors">
                            <span class="material-symbols-outlined text-[#00346f] text-[20px] shrink-0" aria-hidden="true">&#xe0b0;</span>
                            {{ $office->phone() }}
                        </a>
                    @endif
                    @if($office->email())
                        <a href="mailto:{{ $office->email() }}" class="flex items-center gap-2.5 py-0.5 min-w-0 hover:text-[#00346f] transition-colors">
                            <span class="material-symbols-outlined text-[#00346f] text-[20px] shrink-0" aria-hidden="true">&#xe0be;</span>
                            <span class="min-w-0 break-words">{{ $office->email() }}</span>
                        </a>
                    @endif
                </div>

                <div class="mt-auto flex flex-wrap gap-2.5">
                @php
                    $cardLocale = $activeLocale ?? (string) config('app.locale');
                    $cardDefault = \Mcamara\LaravelLocalization\Facades\LaravelLocalization::getDefaultLocale();
                    $cardHref = $cardLocale === $cardDefault && config('laravellocalization.hideDefaultLocaleInURL')
                        ? '/oficines/' . $office->publicSlug($cardLocale)
                        : '/' . $cardLocale . '/oficines/' . $office->publicSlug($cardLocale);
                @endphp
                    <a href="{{ $cardHref }}"
                       class="grow inline-flex items-center justify-center min-h-11 px-4 rounded-full bg-[#00346f] text-white text-[15px] font-semibold whitespace-nowrap hover:bg-[#00264f] transition-colors">
                        {{ __('messages.offices.see_office') }}
                        <span class="sr-only">{{ $office->name()->get(app()->getLocale()) }}</span>
                    </a>
                    @if($office->lat() !== null && $office->lng() !== null)
                        <a href="https://www.google.com/maps/dir/?api=1&destination={{ $office->lat() }},{{ $office->lng() }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="grow inline-flex items-center justify-center gap-1 min-h-11 px-4 rounded-full border border-[#CBD5E1] text-[#00346f] text-[15px] font-semibold whitespace-nowrap hover:border-[#00346f] transition-colors">
                            {{ __('messages.offices.directions') }}
                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">&#xf8ce;</span>
                        </a>
                    @endif
                </div>
            </li>
            @endforeach
        </ul>

        <div x-show="!(atStart && atEnd)" style="display: none" class="flex items-center justify-center gap-5 mt-8">
            @foreach([['prev', -1, 'atStart', '&#xe408;'], ['next', 1, 'atEnd', '&#xe409;']] as [$name, $direction, $limit, $icon])
                @if($name === 'next')
                    <span class="min-w-[72px] text-center text-[15px] font-medium text-[#475569] tabular-nums" aria-live="polite" x-text="position"></span>
                @endif
                <button type="button" data-offices-nav="{{ $name }}"
                        x-on:click="move({{ $direction }})"
                        :disabled="{{ $limit }}"
                        aria-label="{{ __('messages.offices.carousel_'.$name) }}"
                        class="w-12 h-12 flex items-center justify-center rounded-full bg-[#00346f] text-white hover:bg-[#00264f] transition-colors
                               disabled:bg-[#E2E8F0] disabled:text-[#94A3B8] disabled:cursor-default
                               focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#00B4D8] focus-visible:ring-offset-2">
                    <span class="material-symbols-outlined text-[24px]" aria-hidden="true">{!! $icon !!}</span>
                </button>
            @endforeach
        </div>
    </div>

    {{-- Mobile CTA --}}
    @if($section->localized('cta_label') && $section->cta_url)
        <div class="mt-10 text-center md:hidden">
            <a href="{{ $officesUrl }}" class="btn-outline w-full justify-center">
                {{ $section->localized('cta_label') }}
            </a>
        </div>
    @endif

</section>
@endif