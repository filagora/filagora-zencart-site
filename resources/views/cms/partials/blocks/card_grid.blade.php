@php
    $cards = is_array($payload['cards'] ?? null) ? $payload['cards'] : [];

    // A card has no alt text of its own, so it takes the library image's; one query for the whole grid.
    $assetIds = collect($cards)->map(fn ($card): int => is_array($card) ? (int) ($card['image_asset_id'] ?? 0) : 0)->filter()->unique();
    // Cards need more air under a heading or sub-heading than they do on their own.
    $hasHeading = trim((string) ($payload['heading'] ?? '')) !== '' || trim((string) ($payload['title'] ?? $payload['subheading'] ?? '')) !== '';

    $altTexts = $assetIds->isEmpty() ? collect() : \Filagora\Cms\Support\Models::class('media_asset')::query()->whereKey($assetIds->all())->pluck('alt_text', 'id');
@endphp

<x-cms.headings :payload="$payload" tone="text-[#251b12]" />

@if($cards !== [])
    <div class="{{ $hasHeading ? 'mt-10' : 'mt-4' }} grid gap-4 md:grid-cols-2">
        @foreach($cards as $card)
            @php
                $title = is_array($card) ? (string) ($card['title'] ?? '') : '';
                $body = is_array($card) ? (string) ($card['body'] ?? '') : '';
                $url = is_array($card) ? (string) ($card['url'] ?? '') : '';
                $image = is_array($card) ? (string) ($card['image_url'] ?? '') : '';
                $alt = is_array($card) ? (string) ($altTexts[(int) ($card['image_asset_id'] ?? 0)] ?? '') : '';
            @endphp
            <article class="rounded-lg border border-[#d8d1c8] bg-[#ececed] p-4">
                @if($image !== '')
                    <img src="{{ $image }}" alt="{{ $alt }}" class="mb-3 aspect-[4/3] w-full rounded-lg border border-[#d8d1c8] bg-white object-contain" data-card-image>
                @endif
                @if($title !== '')
                    <h3 class="text-lg font-bold text-[#251b12]">{{ $title }}</h3>
                @endif
                @if($body !== '')
                    <div class="mt-2 text-sm leading-relaxed text-[#5c4a3d] cms-markdown">@cmsMarkdown($body)</div>
                @endif
                @if($url !== '')
                    <p class="mt-3">
                        <a href="{{ $url }}"{!! \App\Support\BlockLinks::attributes($url) !!} class="text-sm font-semibold text-[#8f3f1f] hover:text-[#6f2f16]">Learn more</a>
                    </p>
                @endif
            </article>
        @endforeach
    </div>
@endif

