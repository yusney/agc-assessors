@php
    $footer = \AGC\Infrastructure\Persistence\Eloquent\Models\SiteSetting::get('footer', []);
    $locale = app()->getLocale();
    $description = is_array($footer['description'] ?? null)
        ? ($footer['description'][$locale] ?? $footer['description']['ca'] ?? '')
        : ($footer['description'] ?? '');
    // The standard notice follows the current year and the page language; a custom text is kept as written.
    $copyright = trim((string) ($footer['copyright'] ?? ''));
    if ($copyright === '' || preg_match('/^© \d{4} AGC Assessors\. Tots els drets reservats\.?$/u', $copyright)) {
        $copyright = '© ' . now()->year . ' AGC Assessors. ' . __('messages.footer.rights');
    }
    $phone     = $footer['phone'] ?? null;
    $emailAddr = $footer['email'] ?? null;
    $navLinks   = $footer['nav_links'] ?? [];
    $legalLinks = $footer['legal_links'] ?? [];
@endphp

<footer class="bg-[#ededf5] w-full pt-16 pb-8 border-t border-[#d9d9e1]">
    <div class="max-w-[1280px] mx-auto px-6 md:px-8">

        {{-- Main grid — 3 columns --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-10 md:gap-12 mb-12">

            {{-- Col 1: Brand --}}
            <div class="space-y-5">
                <img src="{{ asset('images/logo.webp') }}"
                     alt="AGC Assessors"
                     width="800" height="424" class="h-9 w-auto object-contain">

                @if($description)
                <p class="text-[14px] text-[#56657a] leading-relaxed max-w-xs">
                    {{ $description }}
                </p>
                @endif
            </div>

            {{-- Col 2: Navigation --}}
            <div>
                <h2 class="text-[12px] font-semibold uppercase tracking-[0.15em] text-[#56657a] mb-5">
                    {{ __('messages.footer.links') }}
                </h2>
                <nav class="flex flex-col gap-3">
                    @foreach($navLinks as $link)
                        @php $label = $link['label_' . $locale] ?? $link['label_ca'] ?? ''; @endphp
                        @if($label && !empty($link['url']))
                        <a href="{{ App\Support\LocalizedUrl::link($link['url']) }}"
                           class="text-[15px] text-[#56657a] font-medium hover:text-[#00346f] tracking-[0.02em] transition-colors duration-300">
                            {{ $label }}
                        </a>
                        @endif
                    @endforeach
                </nav>
            </div>

            {{-- Col 3: Contact + Legal + Social --}}
            <div class="space-y-6">
                {{-- Contact --}}
                <div>
                    <h2 class="text-[12px] font-semibold uppercase tracking-[0.15em] text-[#56657a] mb-5">
                        {{ __('messages.footer.contact') }}
                    </h2>
                    <div class="space-y-3.5">
                        @if($phone)
                        <a href="tel:{{ $phone }}"
                           class="flex items-center gap-3 text-[14px] text-[#0f172a] hover:text-[#00346f] transition-colors duration-300 group w-fit">
                            <span class="material-symbols-outlined text-[#00346f] text-[18px] group-hover:-translate-y-0.5 transition-transform">&#xe0b0;</span>
                            <span>{{ $phone }}</span>
                        </a>
                        @endif

                        @if($emailAddr)
                        <a href="mailto:{{ $emailAddr }}"
                           class="flex items-center gap-3 text-[14px] text-[#0f172a] hover:text-[#00346f] transition-colors duration-300 group w-fit">
                            <span class="material-symbols-outlined text-[#00346f] text-[18px] group-hover:-translate-y-0.5 transition-transform">&#xe0be;</span>
                            <span>{{ $emailAddr }}</span>
                        </a>
                        @endif
                    </div>
                </div>

                {{-- Social icons --}}
                @php
                    $socials = collect(\AGC\Infrastructure\Persistence\Eloquent\Models\SiteSetting::get('social_networks', []))
                        ->filter(fn($n) => !empty($n['is_active']) && !empty($n['url']));
                @endphp
                @if($socials->isNotEmpty())
                <div class="flex items-center gap-4">
                    @foreach($socials->take(3) as $network)
                    <a href="{{ $network['url'] }}" target="_blank" rel="noopener noreferrer"
                       class="text-[#56657a] hover:text-[#00346f] transition-all duration-300 hover:-translate-y-0.5"
                       aria-label="{{ ucfirst($network['platform']) }}">
                        @include('public.components.social-icon', ['platform' => $network['platform'], 'size' => 'text-[18px]'])
                    </a>
                    @endforeach
                </div>
                @endif
            </div>
        </div>

        {{-- Bottom bar: copyright + legal links --}}
        <div class="pt-8 border-t border-[#d9d9e1] flex flex-col md:flex-row items-center justify-between gap-4">
            <p class="text-[13px] text-[#56657a]">
                {{ $copyright }}
            </p>

            <nav class="flex flex-wrap items-center gap-x-6 gap-y-2 justify-center md:justify-end">
                @foreach($legalLinks as $link)
                    @php $label = $link['label_' . $locale] ?? $link['label_ca'] ?? ''; @endphp
                    @if($label && !empty($link['url']))
                    <a href="{{ App\Support\LocalizedUrl::link($link['url']) }}"
                       class="text-[13px] text-[#56657a] hover:text-[#00346f] transition-colors duration-300">
                        {{ $label }}
                    </a>
                    @endif
                @endforeach
                <a href="{{ App\Support\LocalizedUrl::to('/newsletter/unsubscribe') }}"
                   class="text-[13px] text-[#56657a] hover:text-[#00346f] transition-colors duration-300">
                    {{ __('messages.footer.newsletter_unsubscribe') }}
                </a>
            </nav>
        </div>
    </div>
</footer>
