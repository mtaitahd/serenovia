<?php

namespace App\Http\Controllers;

use App\Models\TourPackage;
use App\Models\TourCategory;
use App\Models\Country;
use App\Models\Destination;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class TourController extends Controller
{
    public function index(Request $request): View
    {
        $query = TourPackage::with(['destination', 'categories', 'accommodations'])
            ->publiclyVisible()->latest('published_at')->orderByDesc('id');
        if ($request->filled('q')) {
            $term = '%'.$request->string('q')->trim()->limit(100, '').'%';
            $query->where(fn ($search) => $search->where('title', 'like', $term)
                ->orWhereHas('destination', fn ($place) => $place->where('name', 'like', $term)->orWhere('country', 'like', $term)));
        }
        if ($request->filled('country')) {
            $countryName = Country::where('slug', (string) $request->string('country'))->where('is_active', true)->value('name');
            $query->whereHas('destination', fn ($destinationQuery) => $destinationQuery->where('country', $countryName ?? '__no_matching_country__'));
        }
        if ($request->filled('destination')) $query->where('destination_id', $request->integer('destination'));
        if ($request->filled('type')) $query->where('tour_type', (string) $request->string('type'));
        if ($request->integer('max_days') > 0) $query->where('duration_days', '<=', $request->integer('max_days'));
        if ($request->integer('min_days') > 0) $query->where('duration_days', '>=', $request->integer('min_days'));
        $lengths = TourPackage::publiclyVisible()->selectRaw('MIN(duration_days) as shortest, MAX(duration_days) as longest')->first();
        $durations = array_intersect(['2-5', '6-9', '10+'], (array) $request->query('duration', []));
        if ($durations) {
            $query->where(function ($range) use ($durations) {
                if (in_array('2-5', $durations)) $range->orWhereBetween('duration_days', [2, 5]);
                if (in_array('6-9', $durations)) $range->orWhereBetween('duration_days', [6, 9]);
                if (in_array('10+', $durations)) $range->orWhere('duration_days', '>=', 10);
            });
        }
        $priceBounds = TourPackage::publiclyVisible()->whereNotNull('price_from')
            ->selectRaw('currency, MIN(price_from) AS lowest, MAX(price_from) AS highest')
            ->groupBy('currency')->orderBy('currency')->get()->mapWithKeys(fn ($row) => [
                $row->currency => ['min' => floor($row->lowest), 'max' => ceil($row->highest)],
            ]);
        $currencies = $priceBounds->keys();
        $priceCurrency = (string) $request->string('price_currency');
        if (!$currencies->containsStrict($priceCurrency)) {
            $priceCurrency = $currencies->containsStrict('USD') ? 'USD' : $currencies->first();
        }
        $minPrice = $request->query('min_price');
        $maxPrice = $request->query('max_price');
        $minPrice = is_numeric($minPrice) && $minPrice >= 0 ? $minPrice : null;
        $maxPrice = is_numeric($maxPrice) && $maxPrice >= 0 ? $maxPrice : null;
        if ($priceCurrency && ($minPrice !== null || $maxPrice !== null)) {
            $query->where('currency', $priceCurrency)->whereNotNull('price_from');
            if ($minPrice !== null) $query->where('price_from', '>=', $minPrice);
            if ($maxPrice !== null) $query->where('price_from', '<=', $maxPrice);
        }
        if ($request->filled('category')) $query->whereHas('categories', fn ($q) => $q->where('tour_categories.slug', (string) $request->string('category')));
        if ($request->filled('comfort')) $query->whereHas('accommodations', fn ($q) => $q->where('tour_package_accommodations.tier', (string) $request->string('comfort')));

        $tours = $query->paginate(9)->withQueryString();
        abort_if($request->integer('page', 1) < 1 || $tours->currentPage() > $tours->lastPage(), 404);

        return view('tours.index', [
            'tours' => $tours,
            'currencies' => $currencies,
            'priceBounds' => $priceBounds,
            'priceCurrency' => $priceCurrency,
            'minPrice' => $minPrice,
            'maxPrice' => $maxPrice,
            'durations' => $durations,
            'lengthBounds' => ['days' => ['min' => (int) ($lengths->shortest ?? 1), 'max' => (int) ($lengths->longest ?? 1)]],
            'destinations' => Destination::where('status', 'published')->orderBy('sort_order')->orderBy('name')->get(),
            'countries' => Country::where('is_active', true)->withCount(['tours as published_tours_count' => fn ($tourQuery) => $tourQuery->where('tour_packages.status', 'published')])->orderBy('sort_order')->orderBy('name')->get(),
            'categories' => TourCategory::where('is_active', true)->withCount(['packages' => fn ($q) => $q->where('status', 'published')])->orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    public function show(TourPackage|string $slug): View|RedirectResponse
    {
        if ($slug instanceof TourPackage) {
            $tour = TourPackage::publiclyVisible()->whereKey($slug->id)->first();
        } else {
            $tour = TourPackage::publiclyVisible()->where('slug', $slug)->first();
        }
        if (! $tour && is_string($slug)) {
            $tour = TourPackage::publiclyVisible()->get()->first(
                fn (TourPackage $candidate) => in_array($slug, $candidate->package_details['legacy_slugs'] ?? [], true)
            );
            if ($tour) return redirect()->route('tours.show', $tour->slug, 301);
        }
        abort_unless($tour, 404);

        return $this->details($tour);
    }

    public function details(TourPackage $tour, bool $preview = false): View
    {
        $tour->loadMissing(['destination', 'categories', 'accommodations.destination']);
        $photoIds = $tour->accommodations->flatMap(fn ($stay) => $stay->gallery_photo_ids ?? [])->unique();

        return view('tours.show', [
            'tour' => $tour,
            'tourPreview' => $preview,
            'stayPhotos' => \App\Models\GalleryImage::whereIn('id', $photoIds)->pluck('path', 'id'),
            'itineraryDays' => \App\Support\SafariDays::sections($tour),
            'faqs' => !empty($tour->package_details['faqs'])
                ? collect($tour->package_details['faqs'])->map(fn ($faq) => (object) $faq)
                : \App\Models\Faq::where('is_active', true)->orderBy('sort_order')->take(6)->get(),
            'itineraryOptions' => TourPackage::whereIn('id', $tour->package_details['itinerary_option_ids'] ?? [])->publiclyVisible()->orderBy('duration_days')->get(),
            'related' => $this->relatedTours($tour),
        ]);
    }

    private function relatedTours(TourPackage $tour)
    {
        $rules = $tour->package_details['related_tour_rules'] ?? ['tour_type', 'budget', 'categories'];
        $categoryIds = $tour->categories->pluck('id')->all();
        $query = TourPackage::with('destination')
            ->publiclyVisible()
            ->where('id', '!=', $tour->id)
            ->where('duration_days', (int) $tour->duration_days);

        if (in_array('tour_type', $rules, true)) {
            $query->where('tour_type', $tour->tour_type);
        }
        if (in_array('budget', $rules, true) && $tour->price_from !== null) {
            $price = (float) $tour->price_from;
            $query->where('currency', $tour->currency)
                ->whereBetween('price_from', [max(0, $price * 0.7), $price * 1.3]);
        }
        if (in_array('categories', $rules, true) && $categoryIds) {
            $query->whereHas('categories', fn ($categories) => $categories->whereIn('tour_categories.id', $categoryIds));
        }

        return $query
            ->when($tour->price_from !== null, fn ($related) => $related->orderByRaw('ABS(price_from - ?)', [(float) $tour->price_from]))
            ->latest('published_at')->orderByDesc('id')->limit(3)->get();
    }
}
