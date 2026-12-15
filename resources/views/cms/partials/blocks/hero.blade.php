@php
    $backgroundUrl = trim((string) ($payload['background_image_url'] ?? ''));
    $hasBackground = $backgroundUrl !== '';
    $ink = $hasBackground ? 'text-white' : 'text-[#20170f]';
@endphp

<section @class(['relative mt-4 overflow-hidden rounded-xl px-5 py-6', 'border border-[#d8d1c8] bg-[#ececed]' => ! $hasBackground, 'bg-cover bg-center' => $hasBackground])@if($hasBackground) style="background-image: url('{{ $backgroundUrl }}')"@endif>
    @if($hasBackground)
        <div class="absolute inset-0 bg-black/50" aria-hidden="true"></div>
    @endif
    <div class="relative">
        <x-cms.headings :payload="$payload" title-class="text-2xl font-black {{ $ink }}" tone="{{ $ink }}" />
        @if(!empty($payload['body']))
            <div class="mt-3 leading-relaxed {{ $hasBackground ? 'text-white/90 cms-markdown--on-dark' : 'text-[#5c4a3d]' }} cms-markdown">@cmsMarkdown($payload['body'])</div>
        @endif
        @if(!empty($payload['cta_label']) && !empty($payload['cta_url']))
            <p class="mt-4">
                <a href="{{ $payload['cta_url'] }}"{!! \App\Support\BlockLinks::attributes($payload['cta_url']) !!} class="font-semibold {{ $hasBackground ? 'text-white underline' : 'text-[#8f3f1f] hover:text-[#6f2f16]' }}">{{ $payload['cta_label'] }}</a>
            </p>
        @endif
    </div>
</section>
