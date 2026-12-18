@php
    $eyebrow = trim((string) ($payload['eyebrow'] ?? ''));
    $benefits = is_array($payload['benefits'] ?? null) ? $payload['benefits'] : [];
    $ctaLabel = trim((string) ($payload['cta_label'] ?? ''));
    $ctaUrl = trim((string) ($payload['cta_url'] ?? ''));
    $versionBadge = trim((string) ($payload['badge'] ?? ''));
    $checksumLabel = trim((string) ($payload['meta_label'] ?? 'SHA256'));
    $checksumValue = trim((string) ($payload['meta_value'] ?? ''));
    $checksumHelpLabel = trim((string) ($payload['meta_help_label'] ?? 'verify file integrity'));
    $checksumHelpUrl = trim((string) ($payload['meta_help_url'] ?? ''));
    $secondaryLinkLabel = trim((string) ($payload['secondary_link_label'] ?? ''));
    $secondaryLinkUrl = trim((string) ($payload['secondary_link_url'] ?? ''));
    // The picture chosen for this block, or the site's product box when none is.
    $chosenImageUrl = trim((string) ($payload['image_url'] ?? ''));
    $imageUrl = $chosenImageUrl !== '' ? $chosenImageUrl : $productBoxImageUrl;
    $imageAlt = $chosenImageUrl === ''
        ? ($productBoxImageAlt ?: 'Download Zen Cart')
        : trim((string) ($payload['image_alt'] ?? ''));
@endphp

<section class="overflow-hidden">
    <div>
        <div class="mx-auto w-full max-w-[1140px] px-4">
            <div class="cms-block-pad py-12 sm:py-16">
                <div class="grid grid-cols-1 gap-y-10 lg:grid-cols-12 lg:items-center lg:gap-x-12">
                    <div class="lg:col-span-8">
                        <div class="flex flex-col items-start gap-5">
                            <div class="ui-section-title w-full motion-safe:animate-[home-fade-in-up_.7s_ease-out_both] motion-reduce:animate-none">
                                @if($eyebrow !== '')
                                    <p class="ui-eyebrow mb-2">{{ $eyebrow }}</p>
                                @endif
                                <x-cms.headings :payload="$payload" :hero="true" title-class="text-4xl font-black sm:text-5xl text-[#0f2133]" tone="text-[#0f2133]" />
                                @if(!empty($payload['body']))
                                    <div class="ui-section-desc cms-markdown">@cmsMarkdown($payload['body'])</div>
                                @endif
                            </div>

                            @if($benefits !== [])
                                <div class="ui-checklist-wrap motion-safe:animate-[home-fade-in-up_.7s_ease-out_both] motion-reduce:animate-none">
                                    <ul class="ui-checklist">
                                        @foreach($benefits as $item)
                                            @php
                                                $text = is_array($item) ? (string) ($item['text'] ?? '') : (string) $item;
                                            @endphp
                                            @if(trim($text) !== '')
                                                <li>
                                                    <i class="fa-solid fa-circle-check"></i>
                                                    {{ $text }}
                                                </li>
                                            @endif
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            @if($ctaLabel !== '' && $ctaUrl !== '')
                                <a class="ui-btn-primary motion-safe:animate-[home-fade-in-up_.7s_ease-out_both] motion-reduce:animate-none" href="{{ $ctaUrl }}"{!! \App\Support\BlockLinks::attributes($ctaUrl) !!}>
                                    {{ $ctaLabel }}
                                    @if($versionBadge !== '')
                                        <span class="version-badge">{{ $versionBadge }}</span>
                                    @endif
                                    <i class="fa-solid fa-arrow-right-long"></i>
                                </a>
                            @endif

                            @if($checksumValue !== '')
                                <p>
                                    {{ $checksumLabel }}: {{ $checksumValue }}<br>
                                    @if($checksumHelpUrl !== '')
                                        Tip: Use the SHA checksum shown to <a class="font-semibold text-[#8f3f1f] hover:underline focus-visible:underline" href="{{ $checksumHelpUrl }}"{!! \App\Support\BlockLinks::attributes($checksumHelpUrl) !!}>{{ $checksumHelpLabel }}</a>
                                    @endif
                                </p>
                            @endif

                            @if($secondaryLinkLabel !== '' && $secondaryLinkUrl !== '')
                                <p><a class="font-semibold text-[#8f3f1f] hover:underline focus-visible:underline" href="{{ $secondaryLinkUrl }}"{!! \App\Support\BlockLinks::attributes($secondaryLinkUrl) !!}>{{ $secondaryLinkLabel }}</a></p>
                            @endif
                        </div>
                    </div>
                    <div class="motion-safe:animate-[home-fade-in-up_.7s_ease-out_both] motion-reduce:animate-none lg:col-span-4">
                        <div>
                            @if ($imageUrl)
                                <img src="{{ $imageUrl }}" alt="{{ $imageAlt }}" class="rounded-2xl">
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
