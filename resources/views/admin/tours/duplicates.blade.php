@extends('admin.layout')
@section('title', 'Duplicate packages')
@section('content')
<div class="page-heading"><div><span class="eyebrow">CATALOGUE CLEANUP</span><h1>Duplicate packages</h1><p>Review matching package title, destination, journey type, and duration. Published packages are kept by default.</p></div><a class="button secondary" href="{{ route('admin.tours.index') }}">Back to packages</a></div>
<section class="panel">
    @if($groups->isEmpty())
        <div class="empty-state"><strong>No duplicate packages found.</strong>Your catalogue has no packages matching the duplicate check.</div>
    @else
        <p class="duplicate-count">{{ $groups->count() }} duplicate group{{ $groups->count() === 1 ? '' : 's' }} found.</p>
        @foreach($groups as $group)
            <article class="duplicate-group">
                <header><div><span class="eyebrow">MATCHING PACKAGE GROUP</span><h2>{{ $group['items']->first()->title }}</h2><p>{{ $group['items']->first()->destination?->name ?? 'No destination' }} · {{ ucfirst($group['items']->first()->tour_type) }} · {{ $group['items']->first()->duration_days }} days / {{ $group['items']->first()->duration_nights }} nights</p></div><span class="duplicate-badge">{{ $group['items']->count() }} copies</span></header>
                <div class="duplicate-table-wrap"><table class="data-table"><thead><tr><th>PACKAGE RECORD</th><th>STATUS</th><th>CREATED</th><th>ACTION</th></tr></thead><tbody>
                    @foreach($group['items'] as $tour)
                        <tr><td><span class="table-title">{{ $tour->title }}</span><span class="table-sub">ID {{ $tour->id }} · {{ $tour->slug }}</span></td><td><span class="status-pill {{ $tour->status }}">{{ $tour->status }}</span></td><td>{{ $tour->created_at?->format('d M Y, H:i') }}</td><td>
                            @if($tour->id === $group['keep_id'])
                                <span class="duplicate-keep">Keep this package</span>
                            @else
                                <div class="row-actions"><a class="text-button" data-admin-popup href="{{ route('admin.tours.edit', $tour) }}">Edit</a><form method="POST" action="{{ route('admin.tours.destroy-duplicate', $tour) }}" onsubmit="return confirm('@if($tour->status === 'published')This is published. Deleting it removes its live page and URL. Continue?@else Permanently delete this duplicate draft?@endif')">@csrf @method('DELETE')@if($tour->status === 'published')<input type="hidden" name="confirm_published" value="1">@endif<button class="text-button duplicate-delete" type="submit">Delete duplicate</button></form></div>
                            @endif
                        </td></tr>
                    @endforeach
                </tbody></table></div>
            </article>
        @endforeach
    @endif
</section>
<style>
.duplicate-count{color:#667085;margin:0 0 1rem}.duplicate-group{border:1px solid #e4e7ec;border-radius:12px;margin:1rem 0 1.4rem;overflow:hidden}.duplicate-group>header{display:flex;align-items:center;justify-content:space-between;gap:1rem;padding:1rem 1.25rem;background:#f8faf8}.duplicate-group h2{font-size:1.05rem;margin:.3rem 0}.duplicate-group header p{margin:0;color:#667085}.duplicate-badge{background:#fff0e9;color:#a54825;border-radius:20px;padding:.4rem .7rem;font-size:.8rem;font-weight:700;white-space:nowrap}.duplicate-table-wrap{overflow-x:auto}.duplicate-keep{display:inline-block;color:#18764a;background:#e9f6ee;border-radius:20px;padding:.4rem .65rem;font-size:.8rem;font-weight:700}.duplicate-delete{color:#b42318!important}
</style>
@endsection
