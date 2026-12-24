<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="forum-authenticated" content="{{ auth()->check() ? '1' : '0' }}">
    @auth
        @if(filled(config('webpush.vapid.public_key')))
            <meta name="vapid-public-key" content="{{ config('webpush.vapid.public_key') }}">
        @endif
    @endauth
    @php
        // A page that has no description of its own (or sets an empty one, as a CMS
        // page without an SEO description does) falls back to the site default.
        $metaDescriptionContent = trim((string) $__env->yieldContent('meta_description'));
        if ($metaDescriptionContent === '') {
            $metaDescriptionContent = 'Official site for the popular Zen Cart e-commerce shopping cart software.';
        }
        $titleContent = trim((string) $__env->yieldContent('title', config('app.name', 'Forum')));
        // Pages name their canonical URL; CMS pages carry it in their structured data.
        $canonicalContent = trim((string) $__env->yieldContent('canonical'));
        if ($canonicalContent === '' && isset($structuredData) && is_array($structuredData)) {
            $canonicalContent = (string) (array_is_list($structuredData) ? ($structuredData[0]['url'] ?? '') : ($structuredData['url'] ?? ''));
        }
    @endphp
    {{-- Inline @section values are already escaped; e(..., false) escapes anything raw
         (a block-form @section) without double-encoding what already is. --}}
    <meta name="description" content="{!! e($metaDescriptionContent, false) !!}">
    @if($canonicalContent !== '')
        <link rel="canonical" href="{!! e($canonicalContent, false) !!}">
    @endif
    {{-- What a shared link shows: the page's own title and description with the site's image.
         The image must stay out of /images/, which robots.txt closes to the crawlers that fetch it. --}}
    <meta property="og:site_name" content="{{ config('app.name') }}">
    <meta property="og:type" content="website">
    <meta property="og:title" content="{!! e($titleContent, false) !!}">
    <meta property="og:description" content="{!! e($metaDescriptionContent, false) !!}">
    @if($canonicalContent !== '')
        <meta property="og:url" content="{!! e($canonicalContent, false) !!}">
    @endif
    <meta property="og:image" content="{{ asset('assets/images/social-preview.jpg') }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="Zen Cart: the art of e-commerce">
    <meta name="twitter:card" content="summary_large_image">
    {{--
        Google Fonts + Font Awesome used to be CSS @import lines inside
        app.css, which chains them as sequential blocking requests behind
        the main stylesheet. As <link>s here they're discovered from the
        initial HTML and fetched in parallel with app.css instead. See
        docs/homepage-performance-fixes-plan.md, Stage 1.
        The preconnects go through EarlyHints so they are also sent as a Link
        header, which Cloudflare replays to the browser as a 103 Early Hints.
    --}}
    {{ app(\App\Support\EarlyHints::class)->preconnect('https://fonts.googleapis.com') }}
    {{ app(\App\Support\EarlyHints::class)->preconnect('https://fonts.gstatic.com', crossorigin: true) }}
    {{ app(\App\Support\EarlyHints::class)->preconnect('https://cdnjs.cloudflare.com') }}
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,100..1000;1,9..40,100..1000&family=Open+Sans:ital,wght@0,300..800;1,300..800&display=swap">
    {{--
        Font Awesome specifically deferred (preload + swap-to-stylesheet on
        load) rather than a plain blocking <link> like Google Fonts above:
        Lighthouse flagged its 17.2 KiB all.min.css as still render-blocking
        even loaded in parallel with app.css. Icons are decorative, not
        above-the-fold text, so a brief delay before they appear is an
        acceptable trade for not blocking first paint. The onload swap needs
        'unsafe-inline' in script-src, already present. See
        docs/homepage-performance-fixes-plan.md, Stage 1 addendum.
    --}}
    <link rel="preload" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css" as="style" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css"></noscript>
    <title>@yield('title', config('app.name', 'Forum'))</title>
    @if(isset($structuredData))
        @foreach(array_is_list($structuredData) ? $structuredData : [$structuredData] as $structuredDataDocument)
            <script type="application/ld+json">{!! json_encode($structuredDataDocument, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
        @endforeach
    @endif
    @if (file_exists(public_path('build/manifest.json')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
    @livewireStyles
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    @stack('head')
</head>
<body>
@php
    $previewSession = app(\Filagora\Cms\Preview\PreviewSession::class);
    $previewItems = $previewSession->items();
@endphp
@if($previewItems !== [])
    <div role="status" style="background:#7c2d12;color:#fff;padding:8px 16px;font:600 14px/1.4 system-ui,sans-serif;text-align:center">
        Previewing unpublished changes{{ $previewSession->expiresAt() ? ' (link expires ' . $previewSession->expiresAt()->format('j M Y H:i') . ')' : '' }}.
        Without <code>?{{ \Filagora\Cms\Preview\PreviewUrl::parameter() }}=</code> in the address, visitors see the published site.
        @foreach($previewItems as $previewItem)
            <span style="background:rgba(255,255,255,.18);border-radius:4px;padding:2px 8px;margin:0 4px">{{ $previewItem['label'] }}@if($previewItem['active']) &middot; {{ $previewItem['active'] }}@endif</span>
        @endforeach
        <a data-preview-skip href="{{ \App\Support\CmsPreviewLinks::live(request()) }}" style="margin-left:8px;color:#fff;text-decoration:underline;font:inherit">View live version</a>
        <button type="button" onclick="navigator.clipboard.writeText(window.location.href).then(() => { this.textContent = 'Copied' })" style="margin-left:8px;background:#fff;color:#7c2d12;border:0;border-radius:4px;padding:2px 10px;font:inherit;cursor:pointer">Copy link</button>
    </div>
@endif
@include('partials.form_submit_lock_overlay')
<a href="#main-content" class="skip-link rounded-md bg-[#0f2133] px-3 py-2 text-sm font-semibold text-white" style="position:fixed;left:0.75rem;top:0.75rem;z-index:2000;transform:translateY(-160%);opacity:0;pointer-events:none;">Skip to main content</a>
<main id="main-content" tabindex="-1" class="@yield('main_class', 'bg-white')">
    @yield('above_header')
    @hasSection('guest_intro')
        @include('partials.site_guest_intro')
    @endif
    @include('partials.site_header')

    @yield('content')

    @include('partials.site_footer')
</main>
@hasSection('back_to_top')
    @include('partials.back_to_top')
@endif
@stack('modals')
@stack('scripts')
</body>
</html>
