@php
    // A block saved before the Size and Alignment choices has neither: it keeps the full width it always had.
    $size = (string) ($payload['size'] ?? 'full');
    $align = (string) ($payload['align'] ?? 'left');

    $sizeClasses = match ($size) {
        'natural' => 'w-fit max-w-full',
        'small' => 'w-full max-w-xs',
        'medium' => 'w-full max-w-lg',
        'large' => 'w-full max-w-3xl',
        default => 'w-full',
    };

    $alignClasses = match ($align) {
        'center' => 'mx-auto',
        'right' => 'ml-auto',
        default => 'mr-auto',
    };

    $captionAlign = match ($align) {
        'center' => 'text-center',
        'right' => 'text-right',
        default => 'text-left',
    };

    // The library keeps each image's own size; stating it lets the page reserve the space before it loads.
    $assetId = (int) ($payload['asset_id'] ?? 0);
    $asset = $assetId > 0 ? \Filagora\Cms\Support\Models::class('media_asset')::query()->find($assetId) : null;
    $width = $asset?->width();
    $height = $asset?->height();
@endphp

<x-cms.headings :payload="$payload" tone="text-[#251b12]" />

@if(!empty($payload['url']))
    <figure class="mt-4 {{ $sizeClasses }} {{ $alignClasses }}">
        <img src="{{ $payload['url'] }}" alt="{{ (string) ($payload['alt'] ?? '') }}"
            @if($width && $height) width="{{ $width }}" height="{{ $height }}" @endif
            class="h-auto max-w-full rounded-lg border border-[#d8d1c8] {{ $size === 'natural' ? '' : 'w-full' }}">
        @if(!empty($payload['caption']))
            <figcaption class="mt-2 text-sm text-[#5c4a3d] {{ $captionAlign }}">@cmsMarkdownInline($payload['caption'])</figcaption>
        @endif
    </figure>
@endif
