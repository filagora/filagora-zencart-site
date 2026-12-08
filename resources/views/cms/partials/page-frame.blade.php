@php
    // The editor's choices for this page; a value this site does not know draws the normal look.
    $frameClasses = [
        'cms-page-frame',
        'cms-page-frame--bg-white' => $page->background_style === \Filagora\Cms\Support\PageAppearance::BACKGROUND_WHITE,
        'cms-page-frame--bg-none' => $page->background_style === \Filagora\Cms\Support\PageAppearance::BACKGROUND_NONE,
        'cms-page-frame--border-none' => $page->border_style === \Filagora\Cms\Support\PageAppearance::BORDER_NONE,
    ];
@endphp

<section class="cms-page-shell">
    <div @class($frameClasses)>
        @if(filled($page->page_heading))
            <h1 class="text-3xl font-black text-[#20170f]">{{ $page->page_heading }}</h1>
        @endif

        @if($page->excerpt)
            <p class="mt-4 leading-relaxed text-[#5c4a3d]">{{ $page->excerpt }}</p>
        @endif

        @if($page->tags->isNotEmpty())
            <p class="mt-4 text-sm text-[#5c4a3d]">
                @foreach($page->tags as $tag)
                    <a href="{{ route('cms.pages.tag', ['tagSlug' => $tag->slug]) }}" class="font-semibold text-[#8f3f1f] hover:text-[#6f2f16]">#{{ $tag->name }}</a>
                @endforeach
            </p>
        @endif

        <div class="cms-page-stack mt-8">
            @forelse($page->blocks as $block)
                <section>
                    {{-- The name prints until the editor gives the block a heading or sub-heading of its own. --}}
                    @if($block->name && blank($block->data['heading'] ?? null) && blank($block->data['subheading'] ?? null))
                        <h2 class="text-xl font-bold text-[#251b12]">{{ $block->name }}</h2>
                    @endif
                    @include('cms.partials.block', ['block' => $block])
                </section>
            @empty
                <p class="text-[#5c4a3d]">No content blocks yet.</p>
            @endforelse
        </div>
    </div>
</section>
