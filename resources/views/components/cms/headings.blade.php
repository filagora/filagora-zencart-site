{{--
    A content block's heading (h1) and sub-heading (h2). A blank one draws nothing.

    A type that already had a `title` uses it as one of the two (`hero` says it is the heading, as on the
    page heroes). `title-class` is the look that title has in this block; `tone` colours a heading added
    beside it, or both headings of a block that has no title of its own.
--}}
@props(['payload', 'hero' => false, 'titleClass' => '', 'tone' => ''])

@php
    $heading = trim((string) ($payload[$hero ? 'title' : 'heading'] ?? ''));
    $subheading = trim((string) ($hero ? ($payload['subheading'] ?? '') : ($payload['title'] ?? $payload['subheading'] ?? '')));

    $headingClass = $hero ? $titleClass : trim('mb-3 text-4xl font-black sm:text-5xl '.$tone);
    $subheadingClass = ! $hero && array_key_exists('title', $payload) ? $titleClass : trim(($hero ? 'mt-4 ' : '').'mb-3 text-4xl font-black '.$tone);

    // Blank or `default` leaves a heading where the block's design puts it.
    $align = match ((string) ($payload['heading_align'] ?? '')) {
        'left' => 'w-full !text-left mr-auto',
        'center' => 'w-full !text-center mx-auto',
        'right' => 'w-full !text-right ml-auto',
        default => '',
    };
@endphp

@if($heading !== '')
    <h1 {{ $attributes->class([$headingClass, $align]) }}>{{ $heading }}</h1>
@endif
@if($subheading !== '')
    <h2 {{ $attributes->class([$subheadingClass, $align]) }}>{{ $subheading }}</h2>
@endif
