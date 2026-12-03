@extends('admin.layout')
@section('title', 'Page Cover Images')
@section('content')
<style>
    .page-cover-section { padding: 22px 0; border-bottom: 1px solid var(--line); }
    .page-cover-section h2 { margin: 0 0 6px; }
    .page-cover-current { display: block; width: 100%; max-width: 440px; height: 180px; margin: 12px 0 18px; border-radius: 12px; object-fit: cover; }
    .page-cover-gallery { display: grid; grid-template-columns: repeat(auto-fill, minmax(135px, 1fr)); gap: 12px; margin: 10px 0 18px; }
    .page-cover-choice { position: relative; display: block; overflow: hidden; padding: 6px; border: 1px solid var(--line); border-radius: 11px; background: var(--surface, #fff); cursor: pointer; transition: border-color .16s ease, box-shadow .16s ease, transform .16s ease; }
    .page-cover-choice:hover { transform: translateY(-2px); border-color: var(--accent, #b77943); }
    .page-cover-choice:has(input:checked) { border-color: var(--accent, #b77943); box-shadow: 0 0 0 2px color-mix(in srgb, var(--accent, #b77943) 30%, transparent); }
    .page-cover-choice input { position: absolute; z-index: 2; top: 11px; left: 11px; width: 20px; height: 20px; margin: 0; accent-color: var(--accent, #b77943); }
    .page-cover-choice img { display: block; width: 100%; aspect-ratio: 4 / 3; border-radius: 7px; object-fit: cover; background: #eee; }
    .page-cover-choice strong, .page-cover-choice small { display: block; overflow: hidden; padding: 0 3px; text-overflow: ellipsis; white-space: nowrap; }
    .page-cover-choice strong { margin-top: 7px; font-size: 12px; }
    .page-cover-choice small { margin-top: 2px; color: var(--muted, #777); font-size: 11px; }
    .page-cover-upload { max-width: 600px; margin-top: 8px; }
</style>
<div class="page-heading"><div><span class="eyebrow">WEBSITE CONTENT / OTHER WEBSITE PAGES</span><h1>Page cover images</h1><p>Choose one cover photo from your gallery for each page. Selected photos appear as small image cards.</p></div></div>
<form class="admin-form" method="POST" enctype="multipart/form-data" action="{{ route('admin.website-content.hero-images.update', request()->boolean('popup') ? ['popup' => 1] : []) }}">
    @csrf @method('PUT')
    @foreach($heroPages as $key => $label)
        @php
            $settingKey = $key === 'home' ? 'hero_image' : $key.'_hero_image';
            $currentImage = $siteSettings[$settingKey] ?? ($galleryImages->first()?->path ?? ($siteSettings['hero_image'] ?? ''));
            $selectedGalleryId = (string) old('hero_gallery.'.$key, $selectedHeroGalleryIds->get($key.'_hero_gallery_id', ''));
        @endphp
        <section class="page-cover-section" aria-labelledby="page-cover-title-{{ $key }}">
            <h2 id="page-cover-title-{{ $key }}">{{ $label }}</h2>
            <p>Select one image card to use as this page’s cover. The current cover is shown above.</p>
            @if($currentImage)<img class="page-cover-current" src="{{ asset($currentImage) }}" alt="Current {{ $label }} cover">@endif

            <fieldset style="border:0;padding:0;margin:0">
                <legend class="field-label">CHOOSE ONE IMAGE FROM GALLERY</legend>
                @if($galleryImages->isNotEmpty())
                    <div class="page-cover-gallery">
                        @foreach($galleryImages as $image)
                            <label class="page-cover-choice">
                                <input type="radio" name="hero_gallery[{{ $key }}]" value="{{ $image->id }}" @checked($selectedGalleryId === (string) $image->id) aria-label="Select {{ $image->title ?: 'photo '.$image->id }} for {{ $label }}">
                                <img src="{{ asset($image->path) }}" alt="{{ $image->alt_text ?: $image->title ?: 'Gallery photograph' }}" loading="lazy">
                                <strong>{{ $image->title ?: 'Photo '.$image->id }}</strong>
                                <small>{{ $image->category ?: 'Uncategorised' }}</small>
                            </label>
                        @endforeach
                    </div>
                @else
                    <p>Your photo gallery is empty. <a href="{{ route('admin.gallery.index') }}" target="_blank" rel="noopener">Add photos to the gallery</a>, then return to choose a cover.</p>
                @endif
            </fieldset>

            <div class="page-cover-upload">
                <label for="hero_upload_{{ $key }}">OR UPLOAD A NEW PHOTO</label>
                <input id="hero_upload_{{ $key }}" type="file" name="hero_uploads[{{ $key }}]" accept="image/jpeg,image/png,image/webp">
                <small>JPG, PNG or WebP, up to 8 MB. A new upload takes priority over a gallery selection. Leave both empty to keep the current cover.</small>
            </div>
            @error('hero_gallery.'.$key)<small class="field-error">{{ $message }}</small>@enderror
            @error('hero_uploads.'.$key)<small class="field-error">{{ $message }}</small>@enderror
        </section>
    @endforeach
    <p>Individual safari, destination and article covers are managed in their own edit forms.</p>
    <div class="form-actions"><button type="submit" class="button">Save page cover images</button></div>
</form>
@endsection
