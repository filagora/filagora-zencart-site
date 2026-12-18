@php
    $eyebrow = trim((string) ($payload['eyebrow'] ?? ''));
    $title = trim((string) ($payload['title'] ?? ''));
    $body = trim((string) ($payload['body'] ?? ''));
    $backLabel = trim((string) ($payload['back_label'] ?? ''));
    $backUrl = trim((string) ($payload['back_url'] ?? ''));
    // A block saved before the icon could be chosen keeps the left arrow; a blank class shows none.
    $backIcon = array_key_exists('back_icon_class', $payload) ? trim((string) $payload['back_icon_class']) : 'fa-solid fa-arrow-left';
    $backIconOnRight = ($payload['back_icon_position'] ?? 'left') === 'right';
@endphp

<section class="cms-block-pad bg-[color:var(--color-site-panel)] py-12 sm:py-16">
    <div class="cms-page-shell !max-w-[1140px] !py-0">
        <div class="mx-auto flex max-w-4xl flex-col items-center text-center">
            @if($eyebrow !== '')
                <p class="ui-eyebrow">{{ $eyebrow }}</p>
            @endif
            <x-cms.headings :payload="$payload" :hero="true" title-class="mt-5 text-[clamp(2.9rem,8vw,5rem)] font-black text-[#0f2133]" tone="text-[#0f2133]" />
            @if($body !== '')
                <div class="mt-5 max-w-3xl text-[1.08rem] leading-8 text-[#435060] sm:text-[1.2rem] cms-markdown">
                    @cmsMarkdown($body)
                </div>
            @endif
            @if($backLabel !== '' && $backUrl !== '')
                <a href="{{ $backUrl }}"{!! \App\Support\BlockLinks::attributes($backUrl) !!} class="mt-6 inline-flex items-center text-sm font-bold text-[#933c1f] hover:underline focus-visible:underline">
                    @if($backIcon !== '' && ! $backIconOnRight)
                        <i class="{{ $backIcon }} mr-2" aria-hidden="true"></i>
                    @endif
                    {{ $backLabel }}
                    @if($backIcon !== '' && $backIconOnRight)
                        <i class="{{ $backIcon }} ml-2" aria-hidden="true"></i>
                    @endif
                </a>
            @endif
        </div>
    </div>
</section>
