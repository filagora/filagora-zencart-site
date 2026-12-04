<footer class="border-t border-[var(--color-site-line)] bg-[color:var(--color-site-bg)] text-[color:var(--color-site-ink)]">
    <div class="mx-auto max-w-[1220px] px-6 py-12 md:px-10 md:py-14">
        <div class="mb-8 flex flex-col gap-3 md:flex-row md:items-end md:justify-between">
            <div class="max-w-[540px]">
                <p class="ui-eyebrow">Built for Independent Commerce</p>
            </div>
        </div>

        <div class="grid gap-8 md:grid-cols-2 xl:grid-cols-12">
            @if(($footerGithubBlockHtml ?? '') !== '')
                {!! $footerGithubBlockHtml !!}
            @elseif(($footerGithubBlock ?? null) !== null)
                <section class="xl:col-span-4">
                    @include('cms.partials.block', ['block' => $footerGithubBlock])
                </section>
            @endif

            <section class="xl:col-span-2">
                <h3 class="ui-footer-heading">{{ $footerUsefulMenuTitle ?? 'Useful Links' }}</h3>
                <ul class="ui-footer-link-list mt-4">
                    @foreach(($footerUsefulMenuItems ?? []) as $item)
                        @continue(!is_string($item['url'] ?? null) || $item['url'] === '')
                        <li>
                            <a
                                class="transition hover:text-[color:var(--color-site-ink)]"
                                href="{{ $item['url'] }}"
                                target="{{ $item['target'] ?? '_self' }}"
                                @if(($item['target'] ?? '_self') === '_blank') rel="noopener noreferrer" @endif
                            >
                                {{ $item['label'] ?? 'Untitled' }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>

            <section class="xl:col-span-2">
                <h3 class="ui-footer-heading">{{ $footerLegalMenuTitle ?? 'Legal' }}</h3>
                <ul class="ui-footer-link-list mt-4">
                    @foreach(($footerLegalMenuItems ?? []) as $item)
                        @continue(!is_string($item['url'] ?? null) || $item['url'] === '')
                        <li>
                            <a
                                class="transition hover:text-[color:var(--color-site-ink)]"
                                href="{{ $item['url'] }}"
                                target="{{ $item['target'] ?? '_self' }}"
                                @if(($item['target'] ?? '_self') === '_blank') rel="noopener noreferrer" @endif
                            >
                                {{ $item['label'] ?? 'Untitled' }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>

            @if(($footerNewsletterBlockHtml ?? '') !== '')
                {!! $footerNewsletterBlockHtml !!}
            @elseif(($footerNewsletterBlock ?? null) !== null)
                <section class="xl:col-span-4">
                    @include('cms.partials.block', ['block' => $footerNewsletterBlock])
                </section>
            @endif
        </div>
    </div>

    <div class="border-t border-[var(--color-site-line)] bg-[color:var(--color-site-panel)]">
        <div class="mx-auto max-w-[1220px] px-6 py-5 md:px-10">
            <p class="text-[13px] leading-relaxed text-[color:var(--color-site-muted)]">
                Content and Graphics Copyright (c) 2003 - {{ date('Y') }} Zen Ventures, LLC - all rights reserved
                Zen Cart<sup>TM</sup> is a  Trademark of Zen Ventures, LLC
            </p>
        </div>
    </div>
    @include('partials.spam_trap_link')
</footer>

@if(($cookieConsentWorkflowEnabled ?? true) === true)
    @include('partials.cookie_consent')
@endif
