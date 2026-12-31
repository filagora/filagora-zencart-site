@php
    $body = trim((string) ($payload['body'] ?? ''));
    $items = collect(is_array($payload['items'] ?? null) ? $payload['items'] : [])
        ->filter(fn ($item): bool => is_array($item) && trim((string) ($item['name'] ?? '')) !== '' && trim((string) ($item['quote'] ?? '')) !== '')
        ->shuffle() // a different order each visit, so the row does not look stale
        ->values();
    $hasHeading = trim((string) ($payload['title'] ?? '')) !== '' || filled($payload['heading'] ?? null);
    // Read at draw time, so a photo's alt text follows the media library without the page being saved again.
    $photoAlts = \Filagora\Cms\Support\Models::class('media_asset')::query()
        ->whereKey($items->pluck('image_asset_id')->filter()->all())
        ->pluck('alt_text', 'id');
@endphp

@if($items->isNotEmpty() || $hasHeading || $body !== '')
    <section class="cms-block-pad bg-[#f2efe3] py-12 sm:py-16" data-testimonial-slider>
        <div class="cms-page-shell !max-w-[1140px] !py-0">
            <div class="mb-8 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div class="min-w-0 flex-1">
                    @if($hasHeading)
                        <x-cms.headings :payload="$payload" title-class="text-4xl font-black text-[#0f2133]" tone="text-[#0f2133]" />
                    @endif
                    @if($body !== '')
                        <div class="mt-2 max-w-3xl text-[1rem] leading-7 text-[#4b5968] cms-markdown">@cmsMarkdown($body)</div>
                    @endif
                </div>
                {{-- Shown by the script once there is more than one screenful to move through. --}}
                <div class="flex shrink-0 items-center gap-2" data-testimonial-arrows hidden>
                    <button type="button" data-testimonial-prev class="inline-flex h-11 w-11 items-center justify-center rounded-full border border-[#c8bcaa] bg-[#f8f5ea] text-[#1f2937] transition hover:bg-[#ede6d8] disabled:cursor-default disabled:opacity-40 disabled:hover:bg-[#f8f5ea] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#8f3f1f]" aria-label="Previous testimonial">
                        <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
                    </button>
                    <button type="button" data-testimonial-next class="inline-flex h-11 w-11 items-center justify-center rounded-full border border-[#c8bcaa] bg-[#f8f5ea] text-[#1f2937] transition hover:bg-[#ede6d8] disabled:cursor-default disabled:opacity-40 disabled:hover:bg-[#f8f5ea] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#8f3f1f]" aria-label="Next testimonial">
                        <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                    </button>
                </div>
            </div>

            {{-- A row that scrolls and snaps, so it also swipes on a phone and works from the keyboard. --}}
            @if($items->isNotEmpty())
            <div class="relative flex snap-x snap-mandatory gap-4 overflow-x-auto scroll-smooth pb-2 [-ms-overflow-style:none] [scrollbar-width:none] [&::-webkit-scrollbar]:hidden" data-testimonial-track tabindex="0" role="region" aria-label="Testimonials">
                @foreach($items as $item)
                    @php
                        $name = trim((string) $item['name']);
                        $role = trim((string) ($item['role'] ?? ''));
                        $quote = trim((string) $item['quote']);
                        $photo = trim((string) ($item['image_url'] ?? ''));
                        $photoAlt = trim((string) ($photoAlts[$item['image_asset_id'] ?? 0] ?? ''));
                        $stars = max(0, min(5, (int) ($item['stars'] ?? 5)));
                        $cardBackground = match ((string) ($item['card_background'] ?? '')) {
                            'white' => 'bg-white',
                            'none' => 'bg-transparent',
                            default => 'bg-[#F2F2F2]',
                        };
                        $initials = collect(preg_split('/\s+/u', $name, -1, PREG_SPLIT_NO_EMPTY))->take(2)->map(fn ($word): string => mb_strtoupper(mb_substr((string) $word, 0, 1)))->implode('');
                    @endphp
                    <article class="w-full shrink-0 snap-start md:w-[calc((100%-1rem)/2)] xl:w-[calc((100%-2rem)/3)]" data-testimonial-card>
                        <div class="flex h-full flex-col rounded-3xl border border-[#d7cfc2] {{ $cardBackground }} p-6">
                            <div class="flex items-center gap-4">
                                @if($photo !== '')
                                    <img src="{{ $photo }}" alt="{{ $photoAlt }}" class="h-14 w-14 shrink-0 rounded-full object-cover" loading="lazy" decoding="async">
                                @else
                                    <span class="inline-flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-[#933c1f] text-lg font-bold text-white" aria-hidden="true" data-testimonial-initials>{{ $initials }}</span>
                                @endif
                                <div class="min-w-0">
                                    <h3 class="text-xl font-bold text-[#111f2f] [overflow-wrap:anywhere]">{{ $name }}</h3>
                                    @if($role !== '')
                                        <p class="text-sm text-[#4b5563] [overflow-wrap:anywhere]">{{ $role }}</p>
                                    @endif
                                </div>
                            </div>

                            @if($stars > 0)
                                <p class="mt-4 flex items-center gap-1 text-[#9a3b02]" data-testimonial-stars>
                                    @for($s = 0; $s < $stars; $s++)
                                        <i class="fa-solid fa-star text-sm" aria-hidden="true"></i>
                                    @endfor
                                    <span class="sr-only">{{ $stars }} out of 5 stars</span>
                                </p>
                            @endif

                            <blockquote class="mt-4 text-[1rem] leading-7 text-[#3c342d] [overflow-wrap:anywhere] cms-markdown">@cmsMarkdown($quote)</blockquote>
                        </div>
                    </article>
                @endforeach
            </div>
            @endif
        </div>
    </section>
@endif
