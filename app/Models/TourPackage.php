<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class TourPackage extends Model
{
    use \App\Models\Concerns\StablePublicSlug;

    public const ACTIVITY_OPTIONS = [
        'game_drive' => 'Game Drive Safari',
        'mountain_climbing' => 'Mountain Climbing, Hiking & Trekking',
        'beach_island' => 'Beach Holidays & Island Escapes',
        'cultural_village' => 'Cultural & Village Tours',
        'gorilla_trekking' => 'Gorilla Trekking',
        'bird_watching' => 'Bird Watching Safari',
        'hot_air_balloon' => 'Hot Air Balloon Safari',
        'diving' => 'Diving',
        'wellness' => 'Wellness & Spa Retreats',
        'fishing' => 'Fishing Excursion',
        'photography' => 'Photography Tour',
        'chimpanzee_trekking' => 'Chimpanzee Trekking',
        'primate_trekking' => 'Primate Trekking',
        'snorkeling' => 'Snorkeling',
        'sightseeing' => 'Sightseeing Tour',
        'fly_in_safari' => 'Fly-In / Fly-Out Safari',
        'day_trip' => 'Day Trip',
        'airport_transfer' => 'Airport Transfer',
    ];

    public function scopePubliclyVisible($query)
    {
        $query->where('status', 'published');
        return $query->where(fn ($q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()));
    }

    public const PRACTICAL_FIELDS = [
        'min_group_size' => 'Minimum group size',
        'minimum_age' => 'Minimum age',
        'activity_level' => 'Activity level',
        'stay_style' => 'Accommodation style',
        'transport' => 'Transport',
        'meals' => 'Meals included',
        'guide' => 'Guide',
        'activities' => 'Additional activity notes',
        'arrival' => 'Getting there',
    ];

    protected $fillable = [
        'title', 'slug', 'destination_id', 'starting_point', 'ending_point', 'tour_type', 'duration_days', 'duration_nights',
        'price_from', 'currency', 'max_group_size', 'summary', 'description', 'itinerary', 'tour_code', 'practical_details', 'package_details',
        'itinerary_days', 'route_map_enabled', 'inclusions', 'exclusions', 'image_path', 'is_featured', 'status', 'published_at',
    ];

    protected function casts(): array
    {
        return [
            'is_featured' => 'boolean',
            'route_map_enabled' => 'boolean',
            'itinerary_days' => 'array',
            'practical_details' => 'array',
            'package_details' => 'array',
            'published_at' => 'datetime',
            'price_from' => 'decimal:2',
        ];
    }

    public function searchDescription(): string
    {
        foreach ([$this->package_details['meta_description'] ?? '', $this->summary, $this->description] as $index => $candidate) {
            $plain = preg_replace('/<[^>]*>/', ' ', (string) $candidate);
            $plain = html_entity_decode($plain, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $plain = trim(preg_replace('/[\s\x{00a0}]+/u', ' ', $plain));
            if ($plain !== '') return $index === 0 ? $plain : \Illuminate\Support\Str::limit($plain, 160);
        }
        return $this->title.' with Serenovia Africa Safaris.';
    }

    public function searchTitle(string $brand): string
    {
        $custom = trim((string) ($this->package_details['meta_title'] ?? $this->package_details['seo_title'] ?? ''));
        $title = $custom !== '' ? $custom : trim($this->title);

        // Keep the operator name in the generated title suffix, not duplicated in the package name.
        $title = preg_replace('/\bSerenovia\s+Africa(?:n)?\s+Safaris?\b/i', '', $title);
        $title = trim(preg_replace('/\s*[|\x{2013}\x{2014}-]\s*$/u', '', trim($title)));

        if ($custom === '') {
            if ($this->duration_days && ! preg_match('/\b\d+(?:\s*[-\x{2013}]\s*\d+)?\s*[- ]?\s*days?\b/iu', $title)) {
                $title = $this->duration_days.'-Day '.$title;
            }

            $destination = trim((string) $this->destination?->name);
            if ($destination !== '' && ! str_contains(mb_strtolower($title), mb_strtolower($destination))) {
                $title .= ' – '.$destination;
            }

            [$typeLabel, $typePattern] = match (mb_strtolower(trim($this->tour_type))) {
                'safari' => ['Safari', '/\b(safari|game[\s-]?drive)\b/i'],
                'mountain' => ['Kilimanjaro Climbing', '/\b(climb(?:ing)?|trek(?:king)?|hike)\b/i'],
                'island' => ['Island Holiday', '/\b(island|beach|zanzibar|holiday)\b/i'],
                'cultural' => ['Cultural Tour', '/\b(cultural|culture|village|heritage)\b/i'],
                'day trip' => ['Day Trip', '/\bday\s*(trip|tour)\b/i'],
                default => [trim(ucwords(str_replace(['_', '-'], ' ', $this->tour_type))), null],
            };
            if ($typeLabel !== '' && ($typePattern === null
                ? ! str_contains(mb_strtolower($title), mb_strtolower($typeLabel))
                : ! preg_match($typePattern, $title))) {
                $title .= ' '.$typeLabel;
            }

            $startingPoint = trim((string) $this->starting_point);
            if ($startingPoint !== '' && ! str_contains(mb_strtolower($title), mb_strtolower($startingPoint))) {
                $title .= ' from '.$startingPoint;
            }
        }

        if ($brand !== '' && ! str_contains(mb_strtolower($title), mb_strtolower($brand))) {
            $title .= ' | '.$brand;
        }

        return $title;
    }

    public function destination(): BelongsTo
    {
        return $this->belongsTo(Destination::class);
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(TourCategory::class, 'tour_package_tour_category');
    }

    public function accommodations(): BelongsToMany
    {
        return $this->belongsToMany(Accommodation::class, 'tour_package_accommodations')
            ->withPivot(['day_number', 'tier'])->withTimestamps();
    }
}
