@php
    $items = is_array($payload['items'] ?? null) ? $payload['items'] : [];
    $numbered = ($payload['list_style'] ?? 'bulleted') === 'numbered';
    // Columns fill downwards, so a numbered list reads in order. A narrow screen shows one.
    $columnClass = match ((int) ($payload['columns'] ?? 1)) {
        2 => 'sm:columns-2',
        3 => 'sm:columns-2 lg:columns-3',
        default => '',
    };
    $texts = collect($items)
        ->map(fn ($item): string => is_array($item) ? (string) ($item['text'] ?? '') : (string) $item)
        ->filter(fn (string $text): bool => trim($text) !== '');
@endphp

<x-cms.headings :payload="$payload" tone="text-[#251b12]" />

@if(!empty($payload['intro']))
    <div class="mt-4 leading-relaxed text-[#5c4a3d] cms-markdown">@cmsMarkdown($payload['intro'])</div>
@endif

@if($items !== [])
    <{{ $numbered ? 'ol' : 'ul' }} @class(['mt-3 gap-x-10 pl-6 text-[#5c4a3d]', $numbered ? 'list-decimal' : 'list-disc', $columnClass])>
        @foreach($texts as $text)
            <li class="mb-1 break-inside-avoid">{{ $text }}</li>
        @endforeach
    </{{ $numbered ? 'ol' : 'ul' }}>
@endif
