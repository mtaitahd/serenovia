@extends('admin.layout')
@php($publicBasePath = preg_replace('#/public$#', '', rtrim(request()->getBasePath(), '/')))
@section('title', $tour->exists ? 'Edit safari package' : 'New safari package')
@section('content')
    @php($currentGalleryImage = $galleryImages->firstWhere('path', $tour->image_path))
    @php($selectedCategoryIds = old('category_ids', $tour->categories->pluck('id')->all()))
    @php($selectedActivities = old('package_details.activities', $tour->package_details['activities'] ?? []))
    @php($selectedRelatedRules = old('package_details.related_tour_rules', $tour->package_details['related_tour_rules'] ?? ['tour_type', 'budget', 'categories']))
    <div class="page-heading"><div><span class="eyebrow">EXPERIENCE CATALOGUE</span><h1>{{ $tour->exists ? 'Edit package' : 'Create a safari package' }}</h1><p>Your changes save automatically as a draft while you work. Complete the required fields before publishing.</p></div><a class="button secondary" href="{{ route('admin.tours.index') }}">← All packages</a></div>
    <form class="admin-form package-builder" data-published-edit="{{ $tour->exists && $tour->status === 'published' ? 'true' : 'false' }}" data-recovery-user="{{ auth()->id() }}" data-recovery-version="{{ $tour->updated_at?->toISOString() ?? 'new' }}" data-max-upload-files="{{ ini_get('max_file_uploads') }}" data-max-post-size="{{ ini_get('post_max_size') }}" method="POST" enctype="multipart/form-data" action="{{ $tour->exists ? route('admin.tours.update', $tour) : route('admin.tours.store') }}">
        @csrf @if($tour->exists) @method('PUT')<input type="hidden" name="tour_id" value="{{ $tour->id }}"> @endif
        <input type="hidden" id="gallery_image_id" name="gallery_image_id" value="{{ old('gallery_image_id', $currentGalleryImage?->id) }}"><input type="hidden" name="itinerary_days_present" value="1">
        <div class="builder-progress"><p data-recovery-status role="status" style="font-size:12px">Preparing form recovery…</p>
            <div class="builder-progress-top"><div><span class="eyebrow">SAFARI BUILDER</span><strong id="builder-step-title">Step 1 of 4 · Package Information</strong></div><span id="builder-progress-label">25% complete</span></div>
            <div class="builder-progress-track"><span id="builder-progress-fill"></span></div>
            <nav class="builder-steps" aria-label="Package setup steps">
                <button type="button" class="is-current" data-step-jump="1"><i>01</i><span>Package Info</span></button><button type="button" data-step-jump="2"><i>02</i><span>Pricing &amp; Setup</span></button><button type="button" data-step-jump="3"><i>03</i><span>Itinerary</span></button><button type="button" data-step-jump="4"><i>04</i><span>SEO &amp; Publish</span></button>
            </nav>
        </div>
        <section class="builder-panel" data-builder-step="1">
            <div class="builder-panel-heading"><span class="eyebrow">01 / THE EXPERIENCE</span><h2>Start with the journey</h2><p>Give this safari a clear name, destination and a strong cover photo.</p></div>
            <div class="form-grid">
                <div class="field"><label for="title">PACKAGE TITLE (PUBLIC NAME) *</label><input id="title" name="title" value="{{ old('title', $tour->title) }}" required placeholder="e.g. 3-Day Serengeti and Ngorongoro Safari from Moshi"><small>This is the package name shown to visitors on the website. Keep it natural; do not add “by Serenovia” here.</small>@error('title')<small class="field-error">{{ $message }}</small>@enderror</div>
                <div class="field"><label for="destination_id">DESTINATION</label><select id="destination_id" name="destination_id"><option value="">Choose a destination</option>@foreach($destinations as $destination)<option value="{{ $destination->id }}" @selected(old('destination_id', $tour->destination_id) == $destination->id)>{{ $destination->name }} · {{ $destination->country }}</option>@endforeach</select>@error('destination_id')<small class="field-error">{{ $message }}</small>@enderror</div>
                <div class="field"><label for="starting_point">STARTING POINT</label><select id="starting_point" name="starting_point"><option value="">Choose a starting point</option>@foreach($startingPoints as $point)<option value="{{ $point }}" @selected(old('starting_point', $tour->starting_point) === $point)>{{ $point }}</option>@endforeach</select>@error('starting_point')<small class="field-error">{{ $message }}</small>@enderror</div>
                <div class="field"><label for="ending_point">ENDING POINT</label><select id="ending_point" name="ending_point"><option value="">Choose an ending point</option>@foreach($endingPoints as $point)<option value="{{ $point }}" @selected(old('ending_point', $tour->ending_point) === $point)>{{ $point }}</option>@endforeach</select>@error('ending_point')<small class="field-error">{{ $message }}</small>@enderror</div>
                <div class="field"><label for="tour_type">JOURNEY TYPE</label><select id="tour_type" name="tour_type">@foreach(['safari','mountain','island','cultural','day trip'] as $type)<option value="{{ $type }}" @selected(old('tour_type', $tour->tour_type ?: 'safari') === $type)>{{ ucwords($type) }}</option>@endforeach</select></div>
                <div class="field"><label for="duration_days">DAYS *</label><input id="duration_days" name="duration_days" type="number" min="1" max="365" value="{{ old('duration_days', $tour->duration_days ?: 1) }}" required>@error('duration_days')<small class="field-error">{{ $message }}</small>@enderror</div>
                <div class="field"><label for="duration_nights">NIGHTS *</label><input id="duration_nights" name="duration_nights" type="number" min="0" max="365" value="{{ old('duration_nights', $tour->duration_nights ?? 0) }}" required>@error('duration_nights')<small class="field-error">{{ $message }}</small>@enderror</div>
                <div class="field full"><label>HERO / COVER PHOTOGRAPH</label><div class="cover-picker-card">
                    <div class="cover-preview" id="cover-preview">@if($tour->image_path)<img src="{{ asset($tour->image_path) }}" alt="Current package cover">@else<span>Choose a photo that captures this journey</span>@endif</div>
                    <div class="cover-picker-actions"><button type="button" class="button" data-open-gallery-picker>Select from photo gallery</button><label class="button secondary file-choice" for="cover-upload">Upload a new photo</label><input class="visually-hidden" id="cover-upload" type="file" name="image" accept="image/jpeg,image/png,image/webp"><small>Choose a gallery photo or upload a hero image for this safari. It also fills itinerary cards when day photos are missing.</small></div>

            </div>@error('image')<small class="field-error">{{ $message }}</small>@enderror @error('gallery_image_id')<small class="field-error">{{ $message }}</small>@enderror</div>
            </div>
<details class="field full package-optional"><summary>Subtitle &amp; categories <small>Optional</small></summary><div class="form-grid">                <div class="field full"><label for="package-subtitle">PACKAGE SUBTITLE</label><input id="package-subtitle" name="package_details[subtitle]" maxlength="255" value="{{ old('package_details.subtitle', $tour->package_details['subtitle'] ?? '') }}" placeholder="For example: The Whiskey Route — Kilimanjaro trekking">@error('package_details.subtitle')<small class="field-error">{{ $message }}</small>@enderror</div>
                <div class="field full"><label>PACKAGE CATEGORIES</label><div class="category-choice-grid">@forelse($categories as $category)<label class="category-choice"><input type="checkbox" name="category_ids[]" value="{{ $category->id }}" @checked(in_array($category->id, $selectedCategoryIds))><span><b>{{ $category->name }}</b><small>{{ $category->description ?: 'Use this label to group similar journeys.' }}</small></span></label>@empty<a class="text-link" href="{{ route('admin.tour-categories.index') }}">Add your first category</a>@endforelse</div>@error('category_ids.*')<small class="field-error">{{ $message }}</small>@enderror</div></div></details>
            <div class="field full"><div class="itinerary-builder-heading"><div><label>ACTIVITIES</label><small>Select every activity included in this package.</small></div></div><label class="checkbox-row" style="margin:8px 0"><input type="checkbox" id="select-all-package-activities"> Select all activities</label><div class="category-choice-grid">@foreach(\App\Models\TourPackage::ACTIVITY_OPTIONS as $activityKey => $activityLabel)<label class="category-choice"><input type="checkbox" name="package_details[activities][]" value="{{ $activityKey }}" data-package-activity @checked(in_array($activityKey, $selectedActivities, true))><span><b>{{ $activityLabel }}</b></span></label>@endforeach</div>@error('package_details.activities.*')<small class="field-error">{{ $message }}</small>@enderror</div>
            <div class="builder-actions"><span class="builder-save-note">You can return to earlier steps before saving.</span><button type="button" class="button builder-next" data-next-step="2">Continue to pricing <span>→</span></button></div>
        </section>
        <section class="builder-panel" data-builder-step="2" hidden>
            <div class="builder-panel-heading"><span class="eyebrow">02 / PRICING & DETAILS</span><h2>Set the trip details</h2><p>Share a starting price and the practical details guests need.</p></div>
            <div class="form-grid">
                <div class="field"><label for="tour_code">TOUR CODE</label><input id="tour_code" name="tour_code" maxlength="40" value="{{ old('tour_code', $tour->tour_code) }}" placeholder="e.g. SER-TZ-03">@error('tour_code')<small class="field-error">{{ $message }}</small>@enderror</div>
                @foreach(\App\Models\TourPackage::PRACTICAL_FIELDS as $key => $label)
                    @php($value = old('practical_details.'.$key, $tour->practical_details[$key] ?? null))
                    <div class="field">
                        <label for="practical-{{ $key }}">{{ strtoupper($label) }}</label>
                        @if($key === 'activity_level')
                            <select id="practical-{{ $key }}" name="practical_details[{{ $key }}]"><option value="">Not specified</option>@foreach(['Easy', 'Moderate', 'Challenging', 'Strenuous'] as $level)<option @selected($value === $level)>{{ $level }}</option>@endforeach</select>
                        @elseif(in_array($key, ['min_group_size', 'minimum_age'], true))
                            <input id="practical-{{ $key }}" name="practical_details[{{ $key }}]" type="number" min="{{ $key === 'minimum_age' ? 0 : 1 }}" max="{{ $key === 'minimum_age' ? 120 : 500 }}" value="{{ $value }}">
                        @else
                            <input id="practical-{{ $key }}" name="practical_details[{{ $key }}]" maxlength="180" value="{{ $value }}">
                        @endif
                        @error('practical_details.'.$key)<small class="field-error">{{ $message }}</small>@enderror
                    </div>
                @endforeach
                <div class="field"><label for="price_from">STARTING PRICE</label><input id="price_from" name="price_from" type="number" min="0" step="0.01" value="{{ old('price_from', $tour->price_from) }}" placeholder="Leave blank for a custom quote">@error('price_from')<small class="field-error">{{ $message }}</small>@enderror</div>
                <div class="field"><label for="currency">CURRENCY</label><select id="currency" name="currency">@foreach(['USD','TZS','EUR','GBP'] as $currency)<option value="{{ $currency }}" @selected(old('currency', $tour->currency ?: 'USD') === $currency)>{{ $currency }}</option>@endforeach</select></div>
                <div class="field"><label for="max_group_size">MAXIMUM GROUP SIZE</label><input id="max_group_size" name="max_group_size" type="number" min="1" max="500" value="{{ old('max_group_size', $tour->max_group_size) }}" placeholder="No limit set"></div>
                <div class="field full"><label for="inclusions">WHAT IS INCLUDED</label><textarea id="inclusions" name="inclusions" rows="5" placeholder="List one inclusion per line">{{ old('inclusions', $tour->inclusions) }}</textarea></div>
                <div class="field full"><label for="exclusions">WHAT IS NOT INCLUDED</label><textarea id="exclusions" name="exclusions" rows="5" placeholder="List one exclusion per line">{{ old('exclusions', $tour->exclusions) }}</textarea></div>
            </div>
            <div class="builder-actions"><button type="button" class="button secondary builder-back" data-previous-step="1">← Back</button><button type="button" class="button builder-next" data-next-step="3">Continue to itinerary <span>→</span></button></div>
        </section>
        <section class="builder-panel" data-builder-step="3" hidden>
            <div class="builder-panel-heading"><span class="eyebrow">03 / STORY & ROUTE</span><h2>Bring the route to life</h2><p>Explain what makes the journey memorable and what guests can expect each day.</p></div>
            <div class="form-grid">
                <div class="field full"><label for="description">OVERVIEW</label><textarea id="description" name="description" class="form-control tinymce-editor" data-rich-notepad data-notepad="true" rows="8" maxlength="30000">{{ old('description', $tour->description) }}</textarea><small id="overview-editor-status" aria-live="polite" hidden>Loading the rich-text editor…</small>@error('description')<small class="field-error">{{ $message }}</small>@enderror<small>Describe the route, standout experiences, pace and the guests it suits. This is the main package story shown on the public page.</small></div>
                <div class="field full itinerary-field">
                    <div class="itinerary-builder-heading"><div><label>ADD YOUR TOUR DAYS</label><small>Set the trip length in Basics. Each day gets its own title and activity notes here.</small></div><button type="button" class="button secondary small" id="add-itinerary-day">＋ Add a day</button></div>
                    <div class="itinerary-map-choice"><label class="checkbox-row"><input type="hidden" name="route_map_enabled" value="0"><input type="checkbox" name="route_map_enabled" value="1" @checked(old('route_map_enabled', $tour->route_map_enabled))><span><b>Need a route map?</b><small>Show an animated journey through pinned itinerary stops. Journey type Mountain uses a walking person; Safari uses a moving car.</small></span></label></div>
                    <div class="itinerary-day-list" id="itinerary-day-list" data-initial-days="{{ json_encode(old('itinerary_days', $tour->itinerary_days ?? [])) }}" data-saved-photos="{{ json_encode(collect($tour->itinerary_days ?? [])->mapWithKeys(fn ($day) => [$day['id'] => $day['images'] ?? []])) }}" data-photo-base="{{ asset('/') }}" data-initial-itinerary="{{ old('itinerary', $tour->itinerary) }}"></div>
<template id="itinerary-day-template"><article class="itinerary-day-card"><header><span data-day-number>DAY 1</span><button type="button" class="text-button" data-remove-itinerary-day>Remove day</button></header><div class="field"><label data-day-title-label>DAY TITLE / LOCATION</label><input data-itinerary-title data-day-field="title" type="text" maxlength="180" placeholder="For example: Serengeti game drive"><small>Name the main destination or activity for this day.</small></div><div class="field"><label data-day-details-label>DAY ACTIVITIES &amp; DESCRIPTION</label><textarea data-itinerary-details data-day-field="details" data-rich-notepad data-notepad="true" rows="5" placeholder="Describe transfers, activities, scenery and the day's highlights."></textarea><small>Explain what guests do and experience today. Add route, altitude, distance, walking time, meals, habitat and overnight camp where relevant.</small></div>@include('admin.tours.day-media')</article></template>
                    <textarea class="visually-hidden" id="itinerary" name="itinerary" tabindex="-1" aria-hidden="true">{{ old('itinerary', $tour->itinerary) }}</textarea>
                    @if($errors->has('itinerary_days.*'))<small class="field-error">{{ collect($errors->get('itinerary_days.*'))->flatten()->first() }}</small>@endif
                    @error('itinerary')<small class="field-error">{{ $message }}</small>@enderror
                </div>
                <div class="field full"><div class="accommodation-plan-heading"><div><label>STAYS BY DAY & COMFORT LEVEL</label><small>Choose the property for each itinerary day. Its photos come from the stay’s Gallery selection in Manage stays. Leave blank when no stay applies.</small></div><a class="text-link" href="{{ route('admin.accommodations.index') }}" target="_blank" rel="noopener">Manage stays</a></div>
                    <div class="accommodation-plan-list" id="accommodation-plan-list">
                        @foreach($selectedPlan as $index => $plan)
                            <div class="accommodation-plan-row">
                                <label><span>DAY</span><select name="accommodation_plan[{{ $index }}][day_number]" data-plan-day data-day-options='@json($dayOptions)'>@foreach($dayOptions as $day)@if($day <= max(1,(int)old('duration_days',$tour->duration_days ?: 1)))<option value="{{ $day }}" @selected((int)($plan['day_number'] ?? 1)===$day)>Day {{ $day }}</option>@endif @endforeach</select></label>
                                <label><span>COMFORT</span><select name="accommodation_plan[{{ $index }}][tier]"><option value="budget" @selected(($plan['tier'] ?? '')==='budget')>Budget</option><option value="mid_range" @selected(($plan['tier'] ?? 'mid_range')==='mid_range')>Mid-range</option><option value="luxury" @selected(($plan['tier'] ?? '')==='luxury')>Luxury</option></select></label>
                                <label class="plan-stay-select"><span>ACCOMMODATION</span><select name="accommodation_plan[{{ $index }}][accommodation_id]"><option value="">No stay selected</option>@foreach($accommodations as $stay)<option value="{{ $stay->id }}" data-tier="{{ $stay->tier }}" @selected((int)($plan['accommodation_id'] ?? 0)===$stay->id)>{{ $stay->name }}{{ $stay->destination ? ' · '.$stay->destination->name : '' }}</option>@endforeach</select></label>
                                <button type="button" class="text-button plan-remove" data-remove-plan-row aria-label="Remove stay row">Remove</button>
                            </div>
                        @endforeach
                    </div>
                    <button type="button" class="button secondary small" id="add-accommodation-plan">＋ Add a stay for another day or level</button>
                    <template id="accommodation-plan-template"><div class="accommodation-plan-row"><label><span>DAY</span><select data-plan-day data-day-options='@json($dayOptions)'></select></label><label><span>COMFORT</span><select data-plan-tier><option value="budget">Budget</option><option value="mid_range" selected>Mid-range</option><option value="luxury">Luxury</option></select></label><label class="plan-stay-select"><span>ACCOMMODATION</span><select data-plan-stay><option value="">No stay selected</option>@foreach($accommodations as $stay)<option value="{{ $stay->id }}" data-tier="{{ $stay->tier }}">{{ $stay->name }}{{ $stay->destination ? ' · '.$stay->destination->name : '' }}</option>@endforeach</select></label><button type="button" class="text-button plan-remove" data-remove-plan-row aria-label="Remove stay row">Remove</button></div></template>
                    @error('accommodation_plan.*.accommodation_id')<small class="field-error">{{ $message }}</small>@enderror
                </div>
                @include('admin.tours.package-content')
            </div>
            <div class="builder-actions"><button type="button" class="button secondary builder-back" data-previous-step="2">← Back</button><button type="button" class="button builder-next" data-next-step="4">Review package <span>→</span></button></div>
        </section>
        <section class="builder-panel" data-builder-step="4" hidden>
            <div class="builder-panel-heading"><span class="eyebrow">04 / SEO &amp; PUBLISH</span><h2>SEO &amp; Publish</h2><p>Set the Google search details, related tour rules, and publication status for this package.</p></div>
            <div class="package-review-card"><div id="review-cover" class="review-cover">@if($tour->image_path)<img src="{{ asset($tour->image_path) }}" alt="">@endif</div><div><span class="eyebrow">PACKAGE PREVIEW</span><h3 id="review-title">{{ $tour->title ?: 'Your safari package' }}</h3><p id="review-summary">{{ $tour->summary ?: 'Your short introduction will appear here.' }}</p><span id="review-duration">{{ $tour->duration_days ?: 1 }} days · {{ $tour->duration_nights ?? 0 }} nights</span></div></div>
            <section class="package-optional" id="package-search-settings">
                <h3>SEO Settings</h3>
                <p><strong>Package Title</strong> is the public package name. These Meta fields control the search title and description shown for this package.</p>
                <div class="form-grid">
                    <div class="field"><label for="package-meta-title">META TITLE</label><input id="package-meta-title" name="package_details[meta_title]" maxlength="120" value="{{ old('package_details.meta_title', old('package_details.seo_title', $tour->package_details['meta_title'] ?? $tour->package_details['seo_title'] ?? '')) }}" placeholder="Leave blank to generate from the package title"><small>Search result headline for this package. Aim for 50–60 characters. Leave blank to generate it from the public package title.</small>@error('package_details.meta_title')<small class="field-error">{{ $message }}</small>@enderror</div>
                    <div class="field"><label for="package-meta-keywords">META KEYWORDS</label><input id="package-meta-keywords" name="package_details[meta_keywords]" maxlength="500" value="{{ old('package_details.meta_keywords', $tour->package_details['meta_keywords'] ?? '') }}" placeholder="Kilimanjaro, Rongai Route, 6-day climb"><small>Add a few specific search phrases separated by commas, such as destination, route and trip length.</small>@error('package_details.meta_keywords')<small class="field-error">{{ $message }}</small>@enderror</div>
                    <div class="field full"><label for="package-meta-description">META DESCRIPTION</label><textarea id="package-meta-description" name="package_details[meta_description]" maxlength="500" rows="4" placeholder="Describe the destination, activities and what makes this package useful">{{ old('package_details.meta_description', $tour->package_details['meta_description'] ?? '') }}</textarea><small>Write a clear, package-specific search summary in about 150–160 characters. Mention the destination and main experience. Leave blank to use the short introduction or overview.</small>@error('package_details.meta_description')<small class="field-error">{{ $message }}</small>@enderror</div>
                    <div class="field full"><label class="checkbox-row"><input type="hidden" name="package_details[noindex]" value="0"><input type="checkbox" name="package_details[noindex]" value="1" @checked((bool) old('package_details.noindex', $tour->package_details['noindex'] ?? false))> Exclude from Google and sitemap (noindex)</label><small>Use this for a published package that should stay accessible by link but not appear in search results.</small></div>
                    <div class="field full"><label for="summary">SHORT INTRODUCTION (OPTIONAL)</label><textarea id="summary" name="summary" maxlength="500" rows="4" placeholder="Briefly introduce this specific safari package">{{ old('summary', $tour->summary) }}</textarea><small>Give visitors a short, inviting summary of this trip. It appears on the package page and can supply the search description when Meta Description is blank.</small></div>
                    <div class="field"><label for="slug">PAGE ADDRESS</label><input id="slug" name="slug" value="{{ old('slug', $tour->slug) }}" placeholder="Leave blank to create from package title"><small>Keep an existing published address unchanged unless you plan a redirect.</small>@error('slug')<small class="field-error">{{ $message }}</small>@enderror</div>
                </div>
                <small>The page address is created from the package title. Keep published addresses unchanged unless you also arrange a redirect.</small>
            </section>
            <section class="package-optional" style="margin-top:1rem">
                <h3>Related Tours</h3>
                <p>Automatically group published packages with the same duration and every selected rule below.</p>
                <div class="category-choice-grid">
                    <label class="category-choice"><input type="checkbox" name="package_details[related_tour_rules][]" value="tour_type" @checked(in_array('tour_type', $selectedRelatedRules, true))><span><b>Same tour type</b><small>For example, show mountain climbs with other mountain climbs.</small></span></label>
                    <label class="category-choice"><input type="checkbox" name="package_details[related_tour_rules][]" value="budget" @checked(in_array('budget', $selectedRelatedRules, true))><span><b>Similar price and currency</b><small>Match packages priced within roughly 30% of this package.</small></span></label>
                    <label class="category-choice"><input type="checkbox" name="package_details[related_tour_rules][]" value="categories" @checked(in_array('categories', $selectedRelatedRules, true))><span><b>Share a selected category</b><small>Match other packages that share at least one category.</small></span></label>
                </div>
                @error('package_details.related_tour_rules.*')<small class="field-error">{{ $message }}</small>@enderror
            </section>
            @include('admin.tours.seo-preview')
            <div class="form-grid review-options">
                <div class="field"><label for="status">VISIBILITY</label><select id="status" name="status"><option value="draft" @selected(old('status', $tour->status ?: 'draft') === 'draft')>Save as draft</option><option value="published" @selected(old('status', $tour->status) === 'published')>Publish on the website</option></select>@error('status')<small class="field-error">{{ $message }}</small>@enderror</div>
                <div class="field"><label class="checkbox-row"><input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $tour->is_featured))> Feature this package on the home page</label><small>Featured packages appear in the homepage safari section.</small></div>
            </div>
            <p data-package-save-status role="status" style="font-size:14px"></p><div class="builder-actions"><button type="button" class="button secondary builder-back" data-previous-step="3">← Back</button><button class="button" type="submit">{{ $tour->exists ? 'Save package' : 'Create package' }} </button></div>
        </section>
    </form>
    <dialog class="admin-dialog gallery-picker-dialog" id="gallery-picker-dialog" aria-labelledby="gallery-picker-title">
        <div class="dialog-heading"><div><span class="eyebrow">YOUR PHOTO LIBRARY</span><h2 id="gallery-picker-title">Choose a cover image</h2><p>Search and select any photo saved in your gallery.</p></div><button type="button" class="dialog-close" data-close-dialog aria-label="Close">×</button></div>
        <div class="gallery-picker-tools"><input id="gallery-picker-search" type="search" placeholder="Search image titles"><select id="gallery-picker-category"><option value="">All collections</option>@foreach($galleryImages->pluck('category')->unique()->sort() as $category)<option value="{{ $category }}">{{ $category }}</option>@endforeach</select><a class="button secondary" href="{{ route('admin.gallery.index') }}" target="_blank" rel="noopener">Manage gallery</a></div>
        @if($galleryImages->isEmpty())<div class="picker-empty"><strong>No gallery photos yet.</strong>Add photos in the Gallery manager, then return here to choose one.</div>@else
            <div class="gallery-picker-grid" id="gallery-picker-grid">@foreach($galleryImages as $galleryImage)<button type="button" class="gallery-picker-item" data-image-id="{{ $galleryImage->id }}" data-image-url="{{ asset($galleryImage->path) }}" data-image-name="{{ $galleryImage->title ?: 'Safari photograph' }}" data-image-category="{{ $galleryImage->category }}"><img src="{{ asset($galleryImage->path) }}" alt="{{ $galleryImage->alt_text }}" loading="lazy"><span>{{ $galleryImage->title ?: 'Untitled photograph' }}</span><small>{{ $galleryImage->category }}</small></button>@endforeach</div><div class="picker-empty" id="gallery-picker-empty" hidden>No photos match this search.</div>
        @endif
        <div class="dialog-footer"><span id="gallery-picker-selection">No cover selected</span><div><button type="button" class="button secondary" data-close-dialog>Cancel</button><button type="button" class="button" id="gallery-picker-confirm" disabled>Use this photo</button></div></div>
    </dialog>
@include('admin.tours.day-gallery-dialog')
@endsection
@push('styles')
<link rel="stylesheet" href="{{ $publicBasePath }}/css/admin-package-simplified.css?v=1">
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
<link rel="stylesheet" href="{{ $publicBasePath }}/css/itinerary-map.css?v=1">
@endpush
@push('styles')
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ $publicBasePath }}/css/admin-package-notepad.css?v=2">
@endpush
@push('scripts')
<style>
.package-builder .server-invalid{border-color:#c62828!important;box-shadow:0 0 0 3px #c6282826!important;background:#fffafa!important}.package-builder .field-error{display:block;color:#b42318;font-weight:600;margin-top:.35rem}
.package-alert-dialog{position:fixed;inset:0;margin:auto;border:0;border-radius:16px;padding:2rem;max-width:min(440px,calc(100vw - 32px));text-align:center;box-shadow:0 24px 90px #10182855}.package-alert-dialog::backdrop{background:#10182880}.package-alert-dialog h2{margin:.6rem 0;font-size:1.25rem}.package-alert-dialog p{color:#596579;line-height:1.55}.package-alert-icon{margin:auto;border:3px solid #dc3545;color:#dc3545;border-radius:50%;width:48px;height:48px;font-size:30px;font-weight:700;line-height:42px}
.package-save-dialog{padding:1.5rem}.package-save-check{margin:auto;border-radius:50%;width:54px;height:54px;background:#e8f7ee;color:#18864b;font-size:34px;font-weight:700;line-height:54px}.package-save-dialog h2{color:#173426}
</style>
<script>
document.addEventListener('DOMContentLoaded',()=>{
 const f=document.querySelector('.package-builder'); if(!f)return;
 const status=f.querySelector('[data-recovery-status]'); const token=f.querySelector('[name=_token]')?.value;
 let timer, busy=false, queued=false, changed=false, last='';
 const snapshot=()=>{window.tinymce?.triggerSave();return [...new FormData(f)].filter(([k,v])=>!['_token','_method','image'].includes(k)&&!(v instanceof File)).map(([k,v])=>[k,v]).toString()};
 async function save(){ if(busy||!changed)return; const sig=snapshot(); if(sig===last)return; if(f.dataset.publishedEdit==='true'){last=sig;if(status)status.textContent='Changes backed up automatically in this browser. Click Save package to apply them.';return;} busy=true;
  try{const data=new FormData(f);data.delete('_method');data.delete('image');data.delete('gallery_image_id');data.delete('category_ids[]');data.set('_token',token);const response=await fetch(@json(route('admin.tours.autosave')),{method:'POST',body:data,headers:{'X-Requested-With':'XMLHttpRequest','Accept':'application/json'}});const result=await response.json();if(!response.ok)throw new Error(result.message||'Automatic save failed.');
   if(!f.querySelector('[name=tour_id]')){const id=document.createElement('input');id.type='hidden';id.name='tour_id';id.value=result.id;f.append(id);f.action=result.update_url;const method=document.createElement('input');method.type='hidden';method.name='_method';method.value='PUT';f.append(method);}
   last=sig; if(status)status.textContent='Saved automatically as a draft. Continue editing; use Save package when ready to finish.';
  }catch(e){if(status)status.textContent=e.message||'Automatic save could not reach the server. Keep this page open; your browser recovery is still active.';}finally{busy=false;if(queued){queued=false;save();}}
 }
 f.addEventListener('input',()=>{changed=true;queued=true;clearTimeout(timer);timer=setTimeout(save,900)},true);
 f.addEventListener('change',()=>{changed=true;queued=true;clearTimeout(timer);timer=setTimeout(save,300)},true);
 f.addEventListener('submit',()=>clearTimeout(timer),true);
 window.savePackageAutoDraft=async()=>{changed=true;clearTimeout(timer);await save();return status?.textContent?.startsWith('Saved automatically')||status?.textContent?.startsWith('Changes backed up automatically')||false;};
 let currentStep=1;
 f.addEventListener('package-builder-step',async event=>{const step=Number(event.detail?.step);if(!step||step===currentStep){currentStep=step||currentStep;return;}currentStep=step;const saved=await window.savePackageAutoDraft();const popup=document.createElement('dialog');popup.className='package-alert-dialog '+(saved?'package-save-dialog':'');popup.innerHTML=saved?'<div class="package-save-check">✓</div><h2>Changes saved automatically</h2><p>Your work is backed up. Click Save package to finish and apply changes.</p>':'<div class="package-alert-icon">!</div><h2>Draft not saved yet</h2><p>The server could not confirm the automatic save. Keep this page open and try again.</p><button type="button" class="button">Close</button>';document.body.append(popup);popup.querySelector('button')?.addEventListener('click',()=>popup.close());popup.addEventListener('close',()=>popup.remove(),{once:true});popup.showModal();if(saved)setTimeout(()=>{if(popup.open)popup.close();},1300);});
 // Reveal the actual invalid field and mark it, instead of showing an unexplained banner.
 f.querySelectorAll('.field-error').forEach(error=>{const field=error.closest('.field')?.querySelector('input:not([type=hidden]),select,textarea');if(field){field.classList.add('server-invalid');field.setAttribute('aria-invalid','true');}});
 f.addEventListener('input',e=>{if(e.target.matches('.server-invalid')){e.target.classList.remove('server-invalid');e.target.removeAttribute('aria-invalid');}},true);
 f.addEventListener('invalid',e=>{const el=e.target;if(!el.matches('input,select,textarea'))return;el.classList.add('server-invalid');const label=el.labels?.[0]?.textContent?.trim()||el.name;const dialog=document.createElement('dialog');dialog.className='package-alert-dialog';dialog.innerHTML='<div class="package-alert-icon">!</div><h2>Required information is missing</h2><p></p><button type="button" class="button">Go to field</button>';dialog.querySelector('p').textContent=(label?label+': ':'')+(el.validationMessage||'Please complete this field.');document.body.append(dialog);dialog.querySelector('button').onclick=()=>dialog.close();dialog.addEventListener('close',()=>dialog.remove(),{once:true});dialog.showModal();},true);
 const errors=[...f.querySelectorAll('.field-error')]; if(errors.length){const dialog=document.createElement('dialog');dialog.className='package-alert-dialog';dialog.innerHTML='<div class="package-alert-icon">!</div><h2>Please review the highlighted fields</h2><p>Required information is missing or invalid. The affected fields are marked in red.</p><button type="button" class="button">Review fields</button>';document.body.append(dialog);dialog.querySelector('button').onclick=()=>dialog.close();dialog.addEventListener('click',e=>{if(e.target===dialog)dialog.close()});dialog.showModal();}
});
</script>
<dialog class="route-location-dialog" id="route-location-dialog" aria-label="Choose itinerary location"><div class="route-location-heading"><div><h2>Pin this day’s location</h2><p>Move the map and click the destination. You can also enter coordinates in the day form.</p></div><button type="button" class="button secondary small" data-close-route-map>Close</button></div><div id="admin-day-location-map"></div><p data-route-map-status aria-live="polite">Click a place to select it.</p><button type="button" class="button" data-save-route-pin disabled>Use this location</button></dialog>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin="" defer></script>
<script src="{{ $publicBasePath }}/js/admin-itinerary-media.js?v=6" defer></script>
<script src="{{ $publicBasePath }}/js/admin-package-builder.js?v=11" defer></script>
<script src="{{ $publicBasePath }}/js/admin-package-content.js?v=1" defer></script>
<script src="{{ $publicBasePath }}/js/admin-day-gallery.js?v=4" defer></script>
<script src="{{ $publicBasePath }}/js/admin-package-recovery.js?v=5" defer></script>
<script src="{{ $publicBasePath }}/js/admin-package-notepad.js?v=1" defer></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.querySelector('.package-builder');
    if (!form) return;
    const textarea = document.getElementById('description');
    if (!textarea) return;
    const editorStatus = document.getElementById('overview-editor-status');
    if (editorStatus) {
        editorStatus.textContent = 'Loading the rich-text editor…';
        editorStatus.hidden = false;
    }

    const queuedDayEditors = new WeakSet();
    let dayEditorObserver = null;

    function initRichEditor(target, baseUrl) {
        if (!target || target.dataset.richEditorLoading === 'true' || window.tinymce?.get(target.id)) return;
        target.dataset.richEditorLoading = 'true';
        const config = Object.assign({
            target: target,
            base_url: baseUrl,
            setup: function (editor) {
                editor.on('input change undo redo', function () {
                    editor.save();
                    target.dispatchEvent(new Event('input', { bubbles: true }));
                    target.dispatchEvent(new Event('change', { bubbles: true }));
                });
                editor.on('init', function () {
                    if (target === textarea && editorStatus) editorStatus.hidden = true;
                    if (!target.closest('[data-builder-step]')?.hidden) editor.fire('ResizeEditor');
                });
            }
        }, @include('admin.partials.tinymce-notepad'));

        window.tinymce.init(config).catch(function () {
            delete target.dataset.richEditorLoading;
            if (target === textarea && editorStatus) {
                editorStatus.textContent = 'The rich-text editor could not start. You can still type in this field.';
                editorStatus.hidden = false;
            }
        });
    }

    function watchDayEditor(target, baseUrl) {
        if (!target || queuedDayEditors.has(target)) return;
        queuedDayEditors.add(target);
        if (!dayEditorObserver) {
            if (!('IntersectionObserver' in window)) {
                form.querySelectorAll('textarea[data-rich-notepad]').forEach(function (field) { initRichEditor(field, baseUrl); });
                return;
            }
            dayEditorObserver = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (!entry.isIntersecting) return;
                    dayEditorObserver.unobserve(entry.target);
                    initRichEditor(entry.target, baseUrl);
                });
            }, { rootMargin: '180px 0px' });
        }
        dayEditorObserver.observe(target);
    }

    function startPackageEditors(baseUrl) {
        if (!window.tinymce) return;
        initRichEditor(textarea, baseUrl);
        form.querySelectorAll('textarea[data-rich-notepad]').forEach(function (field) { watchDayEditor(field, baseUrl); });
        const itinerary = document.getElementById('itinerary-day-list');
        if (itinerary) {
            new MutationObserver(function () {
                itinerary.querySelectorAll('textarea[data-rich-notepad]').forEach(function (field) { watchDayEditor(field, baseUrl); });
            }).observe(itinerary, { childList: true, subtree: true });
        }
    }

    function loadTinyMceFrom(candidates, index) {
        if (window.tinymce) {
            startPackageEditors(new URL(candidates[Math.max(0, index - 1)], window.location.href).href.replace(/\/tinymce\.min\.js(?:\?.*)?$/, ''));
            return;
        }
        if (index >= candidates.length) {
            if (editorStatus) {
                editorStatus.textContent = 'The rich-text editor files could not be found. You can still type in this field.';
                editorStatus.hidden = false;
            }
            return;
        }

        const script = document.createElement('script');
        const url = new URL(candidates[index], window.location.href);
        url.searchParams.set('v', '5');
        script.src = url.href;
        script.onload = function () { startPackageEditors(url.href.replace(/\/tinymce\.min\.js(?:\?.*)?$/, '')); };
        script.onerror = function () { script.remove(); loadTinyMceFrom(candidates, index + 1); };
        document.head.appendChild(script);
    }

    const basePath = @json(rtrim($publicBasePath, '/'));
    loadTinyMceFrom([
        basePath + '/js/tinymce/tinymce.min.js',
        '/js/tinymce/tinymce.min.js',
        '/serenova/js/tinymce/tinymce.min.js',
        '/serenovia/js/tinymce/tinymce.min.js'
    ].filter((url, index, all) => url && all.indexOf(url) === index), 0);

    form.addEventListener('package-builder-step', function (event) {
        if (Number(event.detail?.step) === 3) {
            requestAnimationFrame(function () {
                window.tinymce?.get('description')?.fire('ResizeEditor');
                form.querySelectorAll('textarea[data-rich-notepad]').forEach(function (field) {
                    if (!window.tinymce?.get(field.id) && dayEditorObserver) dayEditorObserver.observe(field);
                });
            });
        }
    });
    form.addEventListener('submit', function () { window.tinymce?.triggerSave(); }, true);
    window.addEventListener('package-recovery-ready', function () {
        const editor = window.tinymce?.get('description');
        if (textarea && editor?.initialized) editor.setContent(textarea.value || '');
    });
});
</script>
@endpush

