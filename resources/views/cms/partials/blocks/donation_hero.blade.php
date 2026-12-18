@php
    $eyebrow = trim((string) ($payload['eyebrow'] ?? ''));
    $title = trim((string) ($payload['title'] ?? ''));
    $body = trim((string) ($payload['body'] ?? ''));
    $note = trim((string) ($payload['note'] ?? ''));
    // A block saved before the side panel could be edited has none of these keys and keeps the old wording; one an editor blanked hides it.
    $asideHeading = array_key_exists('aside_heading', $payload) ? trim((string) $payload['aside_heading']) : 'Why It Matters';
    $asideIcon = array_key_exists('aside_icon_class', $payload) ? trim((string) $payload['aside_icon_class']) : 'fa-solid fa-heart';
    $asideText = array_key_exists('aside_text', $payload) ? trim((string) $payload['aside_text']) : 'Community support, documentation, and core development all benefit directly.';
@endphp

<section class="cms-block-pad bg-[color:var(--color-site-panel)] pb-12 pt-6 sm:pb-16 sm:pt-8">
    <div class="cms-page-shell !max-w-[1140px] !py-0">
        <div class="grid gap-10 lg:grid-cols-[minmax(0,1.45fr)_minmax(280px,0.95fr)] lg:items-center">
            <div>
                @if($eyebrow !== '')
                    <p class="ui-eyebrow">{{ $eyebrow }}</p>
                @endif

                <x-cms.headings :payload="$payload" :hero="true" title-class="mt-5 max-w-[13ch] text-[clamp(2.9rem,8vw,5rem)] font-black text-[#0f2133]" tone="text-[#0f2133]" />

                @if($body !== '')
                    <div class="mt-5 max-w-3xl text-[1.08rem] leading-8 text-[#435060] sm:text-[1.2rem] cms-markdown">
                        @cmsMarkdown($body)
                    </div>
                @endif
            </div>

            <aside class="border-t border-[#d9cbc2] pt-6 lg:border-l lg:border-t-0 lg:pl-8 lg:pt-0">
                @if($asideHeading !== '')
                    <p class="text-sm font-extrabold uppercase tracking-[0.14em] text-[#933c1f]">{{ $asideHeading }}</p>
                @endif
                @if($note !== '')
                    <div class="mt-4 text-base leading-7 text-[#435060] cms-markdown">
                        @cmsMarkdown($note)
                    </div>
                @endif
                @if($asideIcon !== '' || $asideText !== '')
                    <div class="mt-6 flex items-start gap-4">
                        @if($asideIcon !== '')
                            <span class="mt-1 inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#933c1f] text-white">
                                <i class="{{ $asideIcon }}" aria-hidden="true"></i>
                            </span>
                        @endif
                        @if($asideText !== '')
                            <p class="text-sm font-semibold leading-6 text-[#435060]">{{ $asideText }}</p>
                        @endif
                    </div>
                @endif
            </aside>
        </div>
    </div>
</section>
