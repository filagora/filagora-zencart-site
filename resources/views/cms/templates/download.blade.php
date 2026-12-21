@extends('layouts.main')

@section('title', $page->seo_title ?: $page->displayTitle())
@section('meta_description', \App\Support\MetaDescription::forPage($page))
@section('main_class', '')
@section('back_to_top', '1')

@section('content')
    <div class="cms-blocks">
    @forelse($page->blocks as $block)
        <div class="cms-block">
            @include('cms.partials.block', ['block' => $block])
        </div>
    @empty
        <section class="rounded-[22px] border border-[#e6d6c4] bg-white px-6 py-8 sm:px-10 sm:py-10">
            <h1 class="text-3xl font-black text-[#20170f]">{{ $page->displayTitle() }}</h1>
            <p class="mt-4 text-[#5c4a3d]">No content blocks yet.</p>
        </section>
    @endforelse
    </div>
@endsection
