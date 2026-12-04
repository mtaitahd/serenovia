@php($publicBasePath = preg_replace('#/public$#', '', rtrim(request()->getBasePath(), '/')))
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#173426">
    <title>@yield('title', 'Admin') · Serenovia</title>
    <link rel="icon" type="image/png" href="{{ $publicBasePath }}/images/serenovia-mark.png?v=1">
    <link rel="apple-touch-icon" href="{{ $publicBasePath }}/images/serenovia-mark.png?v=1">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ $publicBasePath }}/css/admin.css">
    <link rel="stylesheet" href="{{ $publicBasePath }}/css/admin-sidebar.css?v=2">
    <link rel="stylesheet" href="{{ $publicBasePath }}/css/admin-components.css">
    <link rel="stylesheet" href="{{ $publicBasePath }}/css/admin-brand.css?v=3">
<link rel="stylesheet" href="{{ $publicBasePath }}/css/admin-package-builder.css?v=6">
    <link rel="stylesheet" href="{{ $publicBasePath }}/css/admin-gallery.css?v=2">
    <link rel="stylesheet" href="{{ $publicBasePath }}/css/admin-popups.css?v=2">
    <link rel="stylesheet" href="{{ $publicBasePath }}/css/admin-catalogue.css">
    <link rel="stylesheet" href="{{ $publicBasePath }}/css/admin-website-content.css?v=3">
    @if(request()->routeIs('admin.dashboard'))<link rel="stylesheet" href="{{ $publicBasePath }}/css/admin-dashboard.css?v=6">@endif
    @stack('styles')
    @if(request()->routeIs('admin.generator.*'))<link rel="stylesheet" href="{{ $publicBasePath }}/css/admin-generator.css?v=5">@endif
    <link rel="stylesheet" href="{{ $publicBasePath }}/css/ui-typography.css?v=1">
    <link rel="stylesheet" href="{{ $publicBasePath }}/css/admin-card-surfaces.css?v=1">
</head>
<body class="admin-body {{ request()->boolean('popup') ? 'admin-popup-body' : '' }} {{ request()->routeIs('admin.generator.*') ? 'generator-page' : '' }}">
    <aside class="admin-sidebar" id="admin-sidebar">
        <a class="admin-brand" href="{{ route('admin.dashboard') }}">
            <img class="admin-logo-image" src="{{ $publicBasePath }}/images/serenovia-mark.png" alt=""><span><b>SERENOVIA</b><small>ADMIN DESK</small></span>
        </a>
        <div class="sidebar-caption">WORKSPACE</div>
        <nav class="admin-navigation" aria-label="Admin navigation">
            <a href="{{ route('admin.dashboard') }}" @class(['active' => request()->routeIs('admin.dashboard')])><x-admin.icon name="dashboard" /> Overview</a>
            <a href="{{ route('admin.settings.edit') }}" data-admin-popup @class(['active' => request()->routeIs('admin.settings.*')])><x-admin.icon name="settings" /> Settings</a>
            <a href="{{ route('admin.sitemap.index') }}" data-admin-popup @class(['active' => request()->routeIs('admin.sitemap.*')])><x-admin.icon name="sitemap" /> Sitemap</a>
            @php($websiteContentActive = request()->routeIs('admin.website-content.*'))
            <button class="sidebar-group-toggle" type="button" data-sidebar-toggle="website-content" data-active="{{ $websiteContentActive ? 'true' : 'false' }}" aria-expanded="{{ $websiteContentActive ? 'true' : 'false' }}" aria-controls="sidebar-group-website-content"><x-admin.icon name="home" /><span class="sidebar-group-label">Homepage content</span><i aria-hidden="true">⌄</i></button>
            <div class="sidebar-group-links {{ $websiteContentActive ? 'is-open' : '' }}" id="sidebar-group-website-content" data-sidebar-group="website-content" aria-hidden="{{ $websiteContentActive ? 'false' : 'true' }}">
                @foreach(\App\Support\HomepageContent::sections() as $homeSectionKey => $homeSection)
                    <a href="{{ route('admin.website-content.homepage', ['section' => $homeSectionKey]) }}" @class(['active' => request()->routeIs('admin.website-content.homepage') && request('section', 'hero') === $homeSectionKey])><span>{{ $homeSection['label'] }}</span></a>
                @endforeach
                <a href="{{ route('admin.website-content.story-images') }}" data-admin-popup><span>Our Story · photos &amp; captions</span></a>
                <a href="{{ route('admin.website-content.footer') }}" data-admin-popup><span>Footer text and links</span></a>
            </div>
            <button class="sidebar-group-toggle" type="button" data-sidebar-toggle="other-pages" aria-expanded="false" aria-controls="sidebar-group-other-pages"><x-admin.icon name="pages" /><span class="sidebar-group-label">Other website pages</span><i aria-hidden="true">⌄</i></button>
            <div class="sidebar-group-links" id="sidebar-group-other-pages" data-sidebar-group="other-pages" aria-hidden="true">
                <a href="{{ route('admin.website-content.hero-images') }}" data-admin-popup><span>Page cover images</span></a>
                <a href="{{ route('admin.website-content.listing-titles') }}" data-admin-popup><span>Listing headings &amp; introductions</span></a>
                <a href="{{ route('admin.website-content.route-points') }}" data-admin-popup><span>Tour start &amp; end locations</span></a>
            </div>
            <div class="sidebar-caption nav-caption">EXPERIENCE</div>
            <a href="{{ route('admin.tours.index') }}" @class(['active' => request()->routeIs('admin.tours.*')])><x-admin.icon name="safari" /> Safari packages</a>
            <a href="{{ route('admin.generator.imports') }}" @class(['active' => request()->routeIs('admin.generator.imports', 'admin.generator.review', 'admin.generator.import-preview')])><x-admin.icon name="upload" /> Upload &amp; Preview</a>
            <a href="{{ route('admin.generator.index') }}" @class(['active' => request()->routeIs('admin.generator.index', 'admin.generator.run', 'admin.generator.preview')])><x-admin.icon name="sparkles" /> Generate Packages</a>
            <a href="{{ route('admin.tour-categories.index') }}" @class(['active' => request()->routeIs('admin.tour-categories.*')])><x-admin.icon name="categories" /> Tour categories</a>
            <a href="{{ route('admin.accommodations.index') }}" @class(['active' => request()->routeIs('admin.accommodations.*')])><x-admin.icon name="stay" /> Accommodations</a>
            <a href="{{ route('admin.package-days.index') }}" data-admin-popup @class(['active' => request()->routeIs('admin.package-days.*')])><x-admin.icon name="calendar" /> Itinerary days</a>
            <a href="{{ route('admin.countries.index') }}" @class(['active' => request()->routeIs('admin.countries.*')])><x-admin.icon name="globe" /> Countries</a>
            <a href="{{ route('admin.destinations.index') }}" @class(['active' => request()->routeIs('admin.destinations.*')])><x-admin.icon name="pin" /> Destinations</a>
            <div class="sidebar-caption nav-caption">PUBLISHING</div>
            <a href="{{ route('admin.articles.index') }}" @class(['active' => request()->routeIs('admin.articles.*')])><x-admin.icon name="journal" /> Journal &amp; articles</a>
            <a href="{{ route('admin.gallery.index') }}" @class(['active' => request()->routeIs('admin.gallery.*')])><x-admin.icon name="gallery" /> Photo gallery</a>
            <a href="{{ route('admin.faqs.index') }}" @class(['active' => request()->routeIs('admin.faqs.*')])><x-admin.icon name="help" /> FAQs</a>
            <div class="sidebar-caption nav-caption">COMMUNICATION</div>
            <a href="{{ route('admin.inquiries.index') }}" @class(['active' => request()->routeIs('admin.inquiries.*')])><x-admin.icon name="inbox" /> Enquiries <i>{{ \App\Models\Inquiry::where('status', 'new')->count() ?: '' }}</i></a>
            <a href="{{ route('home') }}" target="_blank" rel="noopener"><x-admin.icon name="external" /> View website</a>
        </nav>
        <div class="admin-user-card">
            <span class="user-avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
            <span class="user-info"><b>{{ auth()->user()->name }}</b><small>Administrator</small></span>
            <form method="POST" action="{{ route('admin.logout') }}">@csrf<button class="admin-logout-button" type="submit" aria-label="Log out" title="Log out"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 17l5-5-5-5M15 12H3"/><path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/></svg><span>Log out</span></button></form>
        </div>
    </aside>
    <main class="admin-main">
        <header class="admin-topbar">
            <div class="topbar-title"><button class="admin-menu-toggle" type="button" data-admin-menu-toggle aria-label="Toggle navigation" aria-controls="admin-sidebar" aria-expanded="false"><span></span><span></span><span></span></button><div><span class="topbar-overline">SERENOVIA AFRICA SAFARIS</span><h1>{{ request()->routeIs('admin.dashboard') ? 'Dashboard' : trim($__env->yieldContent('title', 'Admin')) }}</h1></div></div>
            <div class="topbar-actions"><a href="{{ route('home') }}" target="_blank" rel="noopener" class="site-preview"><x-admin.icon name="external" /> <span>Open website</span></a><a href="{{ route('admin.profile.edit') }}" class="topbar-profile"><span class="user-avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span><span>{{ auth()->user()->name }}</span></a></div>
        </header>
        <div class="admin-page">
            @if (session('success')) <div class="notice success">{{ session('success') }}</div> @endif
            @if (session('error')) <div class="notice error">{{ session('error') }}</div> @endif
            @if ($errors->any() && !request()->routeIs('admin.tours.create', 'admin.tours.edit')) <div class="notice error">Please check the highlighted fields and try again.</div> @endif
            @yield('content')
        </div>
    </main>
    <dialog class="admin-form-popup" id="admin-form-popup" aria-label="Admin form">
        <button class="admin-form-popup-close" type="button" data-close-admin-popup aria-label="Close">×</button>
        <iframe id="admin-form-popup-frame" title="Admin form"></iframe>
    </dialog>
    <script src="{{ $publicBasePath }}/vendor/tinymce/tinymce.min.js?v=7.2.1"></script>
    <script src="{{ $publicBasePath }}/js/admin-rich-editor.js?v=1"></script>
    <script src="{{ $publicBasePath }}/js/admin-form-popups.js?v=5" defer></script>
    <script src="{{ $publicBasePath }}/js/admin-sidebar.js?v=2" defer></script>
    @if(session('package_saved_action'))
        <script>try { localStorage.setItem('package-saved:' + @json(auth()->id()) + ':' + new URL(@json(session('package_saved_action'))).pathname, String(Date.now())); } catch {}</script>
    @endif
    @if (request()->boolean('popup') && session()->has('success'))
        <script>window.parent.postMessage({ type: 'admin-form-saved' }, window.location.origin);</script>
    @endif
    @stack('scripts')
</body>
</html>
