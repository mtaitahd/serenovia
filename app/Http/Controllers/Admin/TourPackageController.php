<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Destination;
use App\Models\Accommodation;
use App\Models\GalleryImage;
use App\Models\TourCategory;
use App\Models\TourPackage;
use App\Models\SiteSetting;
use App\Support\PublicImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TourPackageController extends Controller
{
    public function autosave(Request $request)
    {
        $tour = $request->filled('tour_id') ? TourPackage::findOrFail($request->integer('tour_id')) : new TourPackage();
        if ($tour->exists && $tour->status === 'published') {
            return response()->json(['ok' => true, 'local_only' => true, 'id' => $tour->id, 'message' => 'Published packages are backed up locally until Save package is submitted.']);
        }
        $input = $request->except(['_token', 'tour_id', 'image', 'gallery_image_id', 'category_ids', 'accommodation_plan']);
        if ($request->boolean('itinerary_days_present') && ! array_key_exists('itinerary_days', $input)) $input['itinerary_days'] = [];
        $allowed = ['title','destination_id','starting_point','ending_point','tour_type','duration_days','duration_nights','price_from','currency','max_group_size','summary','description','itinerary','inclusions','exclusions','tour_code','practical_details','package_details','itinerary_days','route_map_enabled','is_featured'];
        $data = array_intersect_key($input, array_flip($allowed));
        if (isset($data['title'])) $data['title'] = Str::limit(trim((string) $data['title']), 180, '');
        if (isset($data['tour_type'])) $data['tour_type'] = Str::limit((string) $data['tour_type'], 60, '');
        if (isset($data['currency'])) $data['currency'] = strtoupper(substr((string) $data['currency'], 0, 3));
        foreach (['destination_id','duration_days','duration_nights','max_group_size'] as $field) {
            if (isset($data[$field]) && $data[$field] !== '') $data[$field] = max($field === 'destination_id' ? 1 : 0, (int) $data[$field]);
            elseif (array_key_exists($field, $data)) $data[$field] = null;
        }
        $data['title'] = $data['title'] ?? trim((string) $tour->title) ?: 'Untitled safari package';
        $data['tour_type'] = $data['tour_type'] ?: 'safari';
        $data['duration_days'] = $data['duration_days'] ?: 1;
        $data['duration_nights'] = $data['duration_nights'] ?? 0;
        $data['currency'] = $data['currency'] ?: 'USD';
        if (! $tour->exists && ($duplicate = $this->duplicatePackage($data))) {
            return response()->json(['ok' => false, 'message' => 'A package with this title, destination, type and duration already exists.', 'existing_id' => $duplicate->id], 409);
        }
        if (! $tour->exists || $tour->status === 'draft') $data['status'] = 'draft';
        if (! $tour->exists) $data['slug'] = 'draft-'.Str::lower(Str::random(12));
        $tour->fill($data);
        $tour->save();
        return response()->json(['ok' => true, 'id' => $tour->id, 'update_url' => route('admin.tours.update', $tour), 'message' => 'Draft saved automatically.']);
    }

    public function index(Request $request): View
    {
        $createdOrder = strtolower((string) $request->query('created_order', 'desc'));
        if (! in_array($createdOrder, ['asc', 'desc'], true)) $createdOrder = 'desc';

        $query = TourPackage::with(['destination', 'categories'])
            ->orderBy('created_at', $createdOrder)
            ->orderByDesc('id');
        if ($request->filled('status')) $query->where('status', (string) $request->string('status'));
        if ($request->filled('destination')) $query->where('destination_id', $request->integer('destination'));
        if ($request->filled('category')) $query->whereHas('categories', fn ($q) => $q->where('tour_categories.id', $request->integer('category')));
        if ($request->filled('q')) $query->where('title', 'like', '%'.(string) $request->string('q').'%');
        return view('admin.tours.index', [
            'tours' => $query->paginate(12)->withQueryString(),
            'createdOrder' => $createdOrder,
            'destinations' => Destination::orderBy('sort_order')->orderBy('name')->get(),
            'startingPoints' => $this->routePoints('starting_points', ['Moshi', 'Arusha', 'Kilimanjaro International Airport']),
            'endingPoints' => $this->routePoints('ending_points', ['Moshi', 'Arusha', 'Zanzibar']),
            'categories' => TourCategory::orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    public function duplicates(): View
    {
        $groups = TourPackage::with('destination')->orderBy('id')->get()
            ->groupBy(fn (TourPackage $tour) => $this->duplicateIdentity($tour))
            ->filter(fn ($items) => $items->count() > 1)
            ->map(function ($items) {
                $keep = $items->firstWhere('status', 'published') ?? $items->first();
                return ['items' => $items->values(), 'keep_id' => $keep->id];
            })->values();

        return view('admin.tours.duplicates', compact('groups'));
    }

    public function destroyDuplicate(Request $request, TourPackage $tour): RedirectResponse
    {
        $identity = $this->duplicateIdentity($tour);
        $matching = TourPackage::query()->get()->filter(fn (TourPackage $item) => $this->duplicateIdentity($item) === $identity);
        abort_unless($matching->count() > 1, 404);
        if ($tour->status === 'published' && ! $request->boolean('confirm_published')) {
            return back()->with('error', 'Confirm that you want to remove this published duplicate and its public URL.');
        }

        $imagePath = $tour->image_path;
        $tour->delete();
        if ($imagePath && ! TourPackage::where('image_path', $imagePath)->exists() && ! GalleryImage::where('path', $imagePath)->exists()) {
            PublicImage::delete($imagePath);
        }

        return redirect()->route('admin.tours.duplicates')->with('success', 'Duplicate package deleted.');
    }

    public function create(Request $request): View
    {
        $selectedPlan = $request->session()->getOldInput('accommodation_plan');
        if (! is_array($selectedPlan) || $selectedPlan === []) {
            $selectedPlan = [['day_number' => 1, 'tier' => 'mid_range', 'accommodation_id' => '']];
        }

        return view('admin.tours.form', [
            'tour' => new TourPackage(),
            'selectedPlan' => $selectedPlan,
            'dayOptions' => $this->packageDayOptions($selectedPlan),
            'destinations' => Destination::orderBy('sort_order')->orderBy('name')->get(),
            'startingPoints' => $this->routePoints('starting_points', ['Moshi', 'Arusha', 'Kilimanjaro International Airport']),
            'endingPoints' => $this->routePoints('ending_points', ['Moshi', 'Arusha', 'Zanzibar']),
            'galleryImages' => GalleryImage::latest()->get(),
            'itineraryOptions' => TourPackage::orderBy('title')->get(['id', 'title', 'duration_days', 'status']),
            'categories' => TourCategory::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(),
            'accommodations' => Accommodation::where('status', 'published')->with('destination')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        if ($duplicate = $this->duplicatePackage($data)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['title' => 'A package with the same title, destination, type and duration already exists. Open the existing package and edit it instead.']);
        }
        $image = $data['image'] ?? null;
        $galleryImageId = $data['gallery_image_id'] ?? null;
        unset($data['image'], $data['gallery_image_id'], $data['category_ids'], $data['accommodation_plan']);

        $data['slug'] = $this->slug($data['slug'] ?? '', $data['title']);
        $data['published_at'] = $data['status'] === 'published' ? ($data['published_at'] ?? now()) : null;
        if ($image) {
            $data['image_path'] = PublicImage::store($image, 'tours');
        } elseif ($galleryImageId) {
            $galleryImage = GalleryImage::findOrFail($galleryImageId);
            $data['image_path'] = PublicImage::copy($galleryImage->path, 'tours');
        }
        DB::transaction(function () use ($data, $request): void {
            $tour = TourPackage::create($data);
            $this->syncPackageOptions($request, $tour);
        });

        return redirect()->route('admin.tours.index')->with('success', 'Safari package created.')->with('package_saved_action', $request->url());
    }

    public function edit(Request $request, TourPackage $tour): View
    {
        $tour->load(['categories', 'accommodations']);
        $selectedPlan = $request->session()->getOldInput('accommodation_plan');
        if (! is_array($selectedPlan)) {
            $selectedPlan = $tour->accommodations->map(fn ($stay) => [
                'day_number' => $stay->pivot->day_number,
                'tier' => $stay->pivot->tier,
                'accommodation_id' => $stay->id,
            ])->all();
        }
        if ($selectedPlan === []) {
            $selectedPlan = [['day_number' => 1, 'tier' => 'mid_range', 'accommodation_id' => '']];
        }

        return view('admin.tours.form', [
            'tour' => $tour,
            'selectedPlan' => $selectedPlan,
            'dayOptions' => $this->packageDayOptions($selectedPlan),
            'destinations' => Destination::orderBy('sort_order')->orderBy('name')->get(),
            'startingPoints' => $this->routePoints('starting_points', ['Moshi', 'Arusha', 'Kilimanjaro International Airport'], $tour->starting_point),
            'endingPoints' => $this->routePoints('ending_points', ['Moshi', 'Arusha', 'Zanzibar'], $tour->ending_point),
            'galleryImages' => GalleryImage::latest()->get(),
            'itineraryOptions' => TourPackage::orderBy('title')->get(['id', 'title', 'duration_days', 'status']),
            'categories' => TourCategory::where(fn ($query) => $query->where('is_active', true)->orWhereHas('packages', fn ($packages) => $packages->whereKey($tour->id)))->orderBy('sort_order')->orderBy('name')->get(),
            'accommodations' => Accommodation::where(fn ($query) => $query->where('status', 'published')->orWhereHas('packages', fn ($packages) => $packages->whereKey($tour->id)))->with('destination')->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, TourPackage $tour): RedirectResponse
    {
        $data = $this->validated($request, $tour);
        if ($duplicate = $this->duplicatePackage($data, $tour->id)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['title' => 'Another package already uses this title, destination, type and duration.']);
        }
        $repairPublishedDraftSlug = $tour->status === 'published' && Str::startsWith($tour->slug, 'draft-');
        $publishingAutosavedDraft = $tour->status === 'draft' && ($data['status'] ?? null) === 'published' && Str::startsWith($tour->slug, 'draft-');
        if ($tour->status === 'published' && ! $repairPublishedDraftSlug && !empty($data['slug']) && \Illuminate\Support\Str::slug($data['slug']) !== $tour->slug) {
            throw \Illuminate\Validation\ValidationException::withMessages(['slug' => 'Keep the published page address unchanged to protect existing links.']);
        }
        if ($repairPublishedDraftSlug) {
            $details = array_merge($tour->package_details ?? [], $data['package_details'] ?? []);
            $details['legacy_slugs'] = array_values(array_unique([...(array) ($details['legacy_slugs'] ?? []), $tour->slug]));
            $data['package_details'] = $details;
            $data['slug'] = '';
        } elseif ($publishingAutosavedDraft) {
            $data['slug'] = '';
        } elseif ($tour->status === 'published' || (blank($data['slug'] ?? null) && filled($tour->slug))) {
            $data['slug'] = $tour->slug;
        }
        $image = $data['image'] ?? null;
        $galleryImageId = $data['gallery_image_id'] ?? null;
        unset($data['image'], $data['gallery_image_id'], $data['category_ids'], $data['accommodation_plan']);

        $data['slug'] = $this->slug($data['slug'] ?? '', $data['title'], $tour->id);
        $data['published_at'] = $data['status'] === 'published' ? ($data['published_at'] ?? $tour->published_at ?? now()) : null;
        $previousImage = $tour->image_path;
        if ($image) {
            $data['image_path'] = PublicImage::store($image, 'tours');
        } elseif ($galleryImageId) {
            $galleryImage = GalleryImage::findOrFail($galleryImageId);
            if ($galleryImage->path !== $tour->image_path) {
                $data['image_path'] = PublicImage::copy($galleryImage->path, 'tours');
            }
        }
        DB::transaction(function () use ($tour, $data, $request): void {
            $tour->update($data);
            $this->syncPackageOptions($request, $tour);
        });
        if (isset($data['image_path']) && $previousImage !== $data['image_path']
            && ! GalleryImage::where('path', $previousImage)->exists()
            && ! TourPackage::where('image_path', $previousImage)->exists()) {
            PublicImage::delete($previousImage);
        }

        return redirect()->route('admin.tours.index')->with('success', 'Safari package updated.')->with('package_saved_action', $request->url());
    }

    public function destroy(TourPackage $tour): RedirectResponse
    {
        PublicImage::delete($tour->image_path);
        $tour->delete();

        return back()->with('success', 'Safari package deleted.');
    }

    private function validated(Request $request, ?TourPackage $tour = null): array
    {
        if (is_string($request->input('tour_code'))) {
            $request->merge(['tour_code' => strtoupper(trim($request->input('tour_code'))) ?: null]);
        }
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'slug' => ['nullable', 'string', 'max:190', Rule::unique('tour_packages', 'slug')->ignore($tour?->id)],
            'destination_id' => ['nullable', 'exists:destinations,id'],
            'starting_point' => ['nullable', 'string', 'max:255'],
            'ending_point' => ['nullable', 'string', 'max:255'],
            'tour_type' => ['required', 'string', 'max:60'],
            'duration_days' => ['required', 'integer', 'min:1', 'max:365'],
            'duration_nights' => ['required', 'integer', 'min:0', 'max:365'],
            'price_from' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'currency' => ['required', 'string', 'size:3'],
            'max_group_size' => ['nullable', 'integer', 'min:1', 'max:500'],
            'tour_code' => ['nullable', 'string', 'max:40', 'regex:/^[A-Z0-9][A-Z0-9-]*$/', Rule::unique('tour_packages', 'tour_code')->ignore($tour?->id)],
            'practical_details' => ['nullable', 'array:'.implode(',', array_keys(TourPackage::PRACTICAL_FIELDS))],
            'practical_details.min_group_size' => ['nullable', 'integer', 'between:1,500', ...($request->filled('max_group_size') ? ['lte:max_group_size'] : [])],
            'practical_details.minimum_age' => ['nullable', 'integer', 'between:0,120'],
            'practical_details.activity_level' => ['nullable', Rule::in(['Easy', 'Moderate', 'Challenging', 'Strenuous'])],
            'practical_details.stay_style' => ['nullable', 'string', 'max:180'],
            'practical_details.transport' => ['nullable', 'string', 'max:180'],
            'practical_details.meals' => ['nullable', 'string', 'max:180'],
            'practical_details.guide' => ['nullable', 'string', 'max:180'],
            'practical_details.activities' => ['nullable', 'string', 'max:180'],
            'practical_details.arrival' => ['nullable', 'string', 'max:180'],
            'package_details' => ['nullable', 'array:subtitle,meta_title,seo_title,meta_description,meta_keywords,noindex,activities,related_tour_rules,faqs,itinerary_option_ids'],
            'package_details.subtitle' => ['nullable', 'string', 'max:255'],
            'package_details.meta_title' => ['nullable', 'string', 'max:120'],
            'package_details.seo_title' => ['nullable', 'string', 'max:120'],
            'package_details.meta_description' => ['nullable', 'string', 'max:500'],
            'package_details.meta_keywords' => ['nullable', 'string', 'max:500'],
            'package_details.noindex' => ['nullable', 'boolean'],
            'package_details.activities' => ['nullable', 'array', 'max:18'],
            'package_details.activities.*' => ['string', Rule::in(array_keys(TourPackage::ACTIVITY_OPTIONS))],
            'package_details.related_tour_rules' => ['nullable', 'array', 'max:3'],
            'package_details.related_tour_rules.*' => ['string', Rule::in(['tour_type', 'budget', 'categories'])],
            'package_details.faqs' => ['nullable', 'array', 'max:30'],
            'package_details.faqs.*' => ['array:question,answer'],
            'package_details.faqs.*.question' => ['nullable', 'required_with:package_details.faqs.*.answer', 'string', 'max:500'],
            'package_details.faqs.*.answer' => ['nullable', 'required_with:package_details.faqs.*.question', 'string', 'max:5000'],
            'package_details.itinerary_option_ids' => ['nullable', 'array', 'max:12'],
            'package_details.itinerary_option_ids.*' => ['integer', 'distinct', Rule::exists('tour_packages', 'id'), ...($tour ? [Rule::notIn([$tour->id])] : [])],
            'summary' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:30000'],
            'itinerary' => ['nullable', 'string', 'max:30000'],
            'route_map_enabled' => ['nullable', 'boolean'],
            'itinerary_days' => ['nullable', 'array', 'max:365'],
            'itinerary_days_present' => ['nullable', 'boolean'],
            'itinerary_days.*.id' => ['required', 'uuid', 'distinct'],
            'itinerary_days.*.title' => ['nullable', 'string', 'max:180'],
            'itinerary_days.*.details' => ['nullable', 'string', 'max:12000'],
            'itinerary_days.*.location' => ['nullable', 'string', 'max:180'],
            'itinerary_days.*.meals' => ['nullable', 'string', 'max:500'],
            'itinerary_days.*.altitude' => ['nullable', 'string', 'max:240'],
            'itinerary_days.*.habitat' => ['nullable', 'string', 'max:240'],
            'itinerary_days.*.overnight_camp' => ['nullable', 'string', 'max:180'],
            'itinerary_days.*.distance' => ['nullable', 'string', 'max:120'],
            'itinerary_days.*.walking_time' => ['nullable', 'string', 'max:120'],
            'itinerary_days.*.latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:itinerary_days.*.longitude'],
            'itinerary_days.*.longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:itinerary_days.*.latitude'],
            'itinerary_days.*.gallery_ids' => ['nullable', 'array', 'max:6'],
            'itinerary_days.*.gallery_ids.*' => ['integer', 'exists:gallery_images,id'],
            'itinerary_days.*.transport_gallery_ids' => ['nullable', 'array', 'max:5'],
            'itinerary_days.*.transport_gallery_ids.*' => ['integer', 'exists:gallery_images,id'],
            'itinerary_days.*.uploads' => ['nullable', 'array', 'max:6'],
            'itinerary_days.*.uploads.*' => ['image', 'mimes:jpeg,jpg,png,webp', 'max:8192'],
            'itinerary_days.*.remove_images' => ['nullable', 'array'],
            'itinerary_days.*.remove_images.*' => ['string', 'max:255'],
            'inclusions' => ['nullable', 'string', 'max:12000'],
            'exclusions' => ['nullable', 'string', 'max:12000'],
            'image' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:8192'],
            'gallery_image_id' => ['nullable', 'integer', 'exists:gallery_images,id'],
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer', 'exists:tour_categories,id'],
            'accommodation_plan' => ['nullable', 'array'],
            'accommodation_plan.*.day_number' => ['required', 'integer', 'min:1', 'max:365'],
            'accommodation_plan.*.tier' => ['required', Rule::in(['budget', 'mid_range', 'luxury'])],
            'accommodation_plan.*.accommodation_id' => ['nullable', 'integer', 'exists:accommodations,id'],
            'status' => ['required', Rule::in(['draft', 'published'])],
            'is_featured' => ['nullable', 'boolean'],
            'published_at' => ['nullable', 'date'],
                ]) + ['is_featured' => $request->boolean('is_featured')];
        $data['route_map_enabled'] = $request->boolean('route_map_enabled');
        if ($request->boolean('itinerary_days_present') && ! array_key_exists('itinerary_days', $data)) $data['itinerary_days'] = [];
        if (array_key_exists('itinerary_days', $data)) {
            $data['itinerary_days'] = collect($data['itinerary_days'] ?? [])->filter(function ($day): bool {
                foreach (['title','details','location','meals','altitude','habitat','overnight_camp','distance','walking_time','latitude','longitude'] as $field) {
                    if (trim(strip_tags((string) ($day[$field] ?? ''))) !== '') return true;
                }
                return ! empty($day['gallery_ids']) || ! empty($day['transport_gallery_ids']) || ! empty($day['uploads']);
            })->values()->all();
            if (count($data['itinerary_days'] ?? []) > (int)$data['duration_days']) {
                throw \Illuminate\Validation\ValidationException::withMessages(['itinerary' => 'The number of itinerary days cannot exceed the safari duration.']);
            }
            $savedDays = collect($tour?->itinerary_days ?? [])->keyBy('id');
            foreach ($data['itinerary_days'] ?? [] as $index => $day) {
                $saved = $savedDays->get($day['id'], []);
                $remaining = count(array_diff($saved['images'] ?? [], $day['remove_images'] ?? []));
                $added = count(array_unique($day['gallery_ids'] ?? [])) + count($day['uploads'] ?? []);
                if ($added && $remaining + $added > 5) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['itinerary' => 'Day '.($index + 1).' can have up to five photos.']);
                }
            }
            $data['itinerary_days'] = \App\Support\SafariDays::prepare($data['itinerary_days'] ?? [], $tour);
        }
        if (array_key_exists('package_details', $data)) {
            $details = $data['package_details'] ?? [];
            $details['activities'] = array_values(array_unique($details['activities'] ?? []));
            $details['related_tour_rules'] = array_values(array_unique($details['related_tour_rules'] ?? []));
            $details['noindex'] = (bool) ($details['noindex'] ?? false);
            $details['faqs'] = array_values(array_filter($details['faqs'] ?? [], fn ($faq) => trim($faq['question'] ?? '') !== '' && trim($faq['answer'] ?? '') !== ''));
            $details['itinerary_option_ids'] = array_map('intval', $details['itinerary_option_ids'] ?? []);
            $data['package_details'] = $details;
        }
        return $data;
    }

    private function syncPackageOptions(Request $request, TourPackage $tour): void
    {
        $tour->categories()->sync($request->input('category_ids', []));
        $assignments = [];
        foreach ((array) $request->input('accommodation_plan', []) as $item) {
            $accommodationId = $item['accommodation_id'] ?? null;
            if (! $accommodationId) continue;
            $assignments[] = [
                'tour_package_id' => $tour->id,
                'accommodation_id' => (int) $accommodationId,
                'day_number' => (int) $item['day_number'],
                'tier' => $item['tier'],
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }
        DB::transaction(function () use ($tour, $assignments): void {
            DB::table('tour_package_accommodations')->where('tour_package_id', $tour->id)->delete();
            if ($assignments !== []) DB::table('tour_package_accommodations')->insert($assignments);
        });
    }

    private function slug(string $slug, string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug(trim($slug) !== '' ? $slug : $title) ?: 'safari-package';
        $candidate = $base;
        $suffix = 2;

        while (TourPackage::query()
            ->where('slug', $candidate)
            ->when($ignoreId, fn ($query) => $query->where('id', '<>', $ignoreId))
            ->exists()) {
            $candidate = $base.'-'.$suffix++;
        }

        return $candidate;
    }

    private function duplicatePackage(array $data, ?int $ignoreId = null): ?TourPackage
    {
        $title = trim((string) ($data['title'] ?? ''));
        if ($title === '' || mb_strtolower($title) === 'untitled safari package') return null;

        return TourPackage::query()
            ->whereRaw('LOWER(title) = ?', [mb_strtolower($title)])
            ->where('tour_type', $data['tour_type'] ?? 'safari')
            ->where('duration_days', (int) ($data['duration_days'] ?? 1))
            ->where('duration_nights', (int) ($data['duration_nights'] ?? 0))
            ->when(array_key_exists('destination_id', $data), function ($query) use ($data) {
                $data['destination_id'] === null
                    ? $query->whereNull('destination_id')
                    : $query->where('destination_id', $data['destination_id']);
            })
            ->when($ignoreId, fn ($query) => $query->where('id', '<>', $ignoreId))
            ->first();
    }

    private function duplicateIdentity(TourPackage $tour): string
    {
        return implode('|', [
            Str::slug(mb_strtolower(trim($tour->title))),
            $tour->destination_id ?? 'none',
            mb_strtolower(trim((string) $tour->tour_type)),
            (int) $tour->duration_days,
            (int) $tour->duration_nights,
        ]);
    }

    private function routePoints(string $key, array $fallback, ?string $current = null): array
    {
        $points = json_decode(SiteSetting::get($key, ''), true);
        $points = is_array($points) ? $points : $fallback;
        if ($current && ! in_array($current, $points, true)) $points[] = $current;

        return array_values(array_unique(array_filter($points, fn ($point) => is_string($point) && trim($point) !== '')));
    }

    private function packageDayOptions(array $selectedPlan = []): array
    {
        $configured = json_decode(SiteSetting::get('package_day_options', ''), true);
        $configured = is_array($configured) ? $configured : range(1, 10);
        $savedSelections = collect($selectedPlan)->pluck('day_number')->filter()->all();

        return collect($configured)->merge($savedSelections)
            ->map(fn ($day) => (int) $day)
            ->filter(fn ($day) => $day >= 1 && $day <= 365)
            ->unique()->sort()->values()->all();
    }
}
