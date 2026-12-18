@php
    $ctaLabel = trim((string) ($payload['cta_label'] ?? ''));
    $ctaUrl = trim((string) ($payload['cta_url'] ?? ''));
    $iconClass = trim((string) ($payload['icon_class'] ?? 'fa-solid fa-users-gear'));
    $imageUrl = trim((string) ($payload['image_url'] ?? ''));
    // A block saved before the Button icon class box keeps the icon the button always had; a cleared box means none.
    $ctaIcon = array_key_exists('cta_icon_class', $payload) ? trim((string) $payload['cta_icon_class']) : 'fa-solid fa-comments';
@endphp

<section class="cms-block-pad bg-[#ddd] py-12 sm:py-16">
    <div class="mx-auto w-full max-w-[1140px] px-4">
        <div class="flex justify-center">
            <div class="w-full lg:w-10/12">
                <div class="overflow-hidden rounded-2xl border border-black/10 shadow-lg motion-safe:animate-[home-fade-in-up_.7s_ease-out_both] motion-reduce:animate-none">
                    <div class="grid grid-cols-1 md:grid-cols-12">
                        <div class="flex items-center justify-center bg-[#212529] p-10 md:col-span-4">
                            @if($imageUrl !== '')
                                <img src="{{ $imageUrl }}" alt="{{ (string) ($payload['image_alt'] ?? '') }}" class="max-h-56 w-full object-contain" loading="lazy" decoding="async">
                            @else
                                <i class="{{ $iconClass }} fa-5x text-[#933c1f]"></i>
                            @endif
                        </div>
                        <div class="bg-white p-10 md:col-span-8">
                            <x-cms.headings :payload="$payload" title-class="mb-3 text-4xl font-black" />
                            @if(!empty($payload['body']))
                                <div class="mb-4 text-[#6c757d] cms-markdown">@cmsMarkdown($payload['body'])</div>
                            @endif
                            @if($ctaLabel !== '' && $ctaUrl !== '')
                                <a href="{{ $ctaUrl }}"{!! \App\Support\BlockLinks::attributes($ctaUrl) !!} class="ui-btn-primary">
                                    {{ $ctaLabel }}
                                    @if($ctaIcon !== '')
                                        <i class="{{ $ctaIcon }} ml-2"></i>
                                    @endif
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
