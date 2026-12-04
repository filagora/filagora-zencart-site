@extends('layouts.main')

@section('title', $page->seo_title ?: $page->displayTitle())
@section('meta_description', \App\Support\MetaDescription::forPage($page))
@section('main_class', 'home-shell')
@section('back_to_top', '1')

@section('content')
    @include('cms.partials.page-frame')
@endsection
