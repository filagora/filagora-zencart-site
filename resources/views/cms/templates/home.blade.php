@extends('layouts.main')

@section('title', $page->seo_title ?: $page->displayTitle())
@section('meta_description', \App\Support\MetaDescription::forPage($page))
@section('main_class', '')

@section('content')
    @php
        $homeBlockTypes = [
            'home_hero',
            'home_value_grid',
            'home_included_grid',
            'home_deploy_steps',
            'home_feature_columns',
            'home_compare_section',
        ];
        // These block types set no width or side spacing, expecting a page frame around them.
        $containedBlockTypes = ['raw_html', 'hero', 'image', 'gallery', 'card_grid', 'feature_list', 'embed', 'divider'];
        $blockTypes = app(\Filagora\Cms\BlockTypes\BlockTypeRegistry::class);
        $hasHomeBlocks = $page->blocks->contains(fn ($block): bool => in_array($blockTypes->normalize($block->type), $homeBlockTypes, true));
        $statStripBlock = $page->blocks->first(fn ($block): bool => $blockTypes->is($block->type, 'stat_strip'));
    @endphp

    <div class="cms-blocks" data-home-motion-root>
        @if($hasHomeBlocks)
            @foreach($page->blocks as $block)
                @php($blockType = $blockTypes->normalize($block->type))
                @if(in_array($blockType, $containedBlockTypes, true))
                    <div class="cms-block mx-auto w-full max-w-[1320px] px-6 md:px-10" data-home-contained-block="{{ $blockType }}">
                        @include('cms.partials.block', ['block' => $block])
                    </div>
                @else
                    <div class="cms-block">
                        @include('cms.partials.block', ['block' => $block])
                    </div>
                @endif
            @endforeach
        @else
            @include('partials.home.sections.intro')

            @if($statStripBlock !== null)
                @include('cms.partials.block', ['block' => $statStripBlock])
            @else
                @include('partials.home.sections.why')
            @endif

            @include('partials.home.sections.included')
            @include('partials.home.sections.deploy')
            @include('partials.home.sections.advantage_core')
            @include('partials.home.sections.advantage_plugins')
            @include('partials.home.sections.compare')
        @endif
    </div>
@endsection
