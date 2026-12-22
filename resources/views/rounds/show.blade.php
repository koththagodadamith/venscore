@extends('layouts.app')

@section('content')
<div class="page-heading">
    <div>
        <div class="eyebrow">Quotation rounds / {{ $round->round_code }}</div>
        <h1>{{ $round->item_specification }}</h1>
        <p class="lede">{{ \App\Support\DisplayFormat::number($round->quantity) }} {{ $round->unit }} · {{ $round->currency }} · <span class="badge {{ $round->status }}">{{ ucfirst($round->status) }}</span> @if($round->is_locked)<span class="badge info">Terms locked</span>@endif</p>
    </div>
    @if(auth()->user()->hasRole('buyer') && !$round->is_locked)
        <a class="button primary" href="{{ route('offers.create', $round) }}">
            <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            <span>Add offer revision</span>
        </a>
    @endif
</div>

<div class="summary-grid">
    <div>
        <div class="stat-top">
            <span>Tax basis</span>
            <span class="stat-icon" aria-hidden="true">
                <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
            </span>
        </div>
        <strong>{{ Str::headline($round->tax_basis) }}</strong>
    </div>
    <div>
        <div class="stat-top">
            <span>Minimum warranty</span>
            <span class="stat-icon" aria-hidden="true">
                <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
            </span>
        </div>
        <strong>{{ \App\Support\DisplayFormat::unitValue($round->minimum_warranty_months, 'month', 'months') }}</strong>
    </div>
    <div>
        <div class="stat-top">
            <span>Specification evidence</span>
            <span class="stat-icon" aria-hidden="true">
                <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
            </span>
        </div>
        <strong>{{ $round->required_specification_evidence ?: 'Not specified' }}</strong>
    </div>
</div>

<section class="panel">
    <div class="panel-heading">
        <div><div class="eyebrow">Supplier submissions</div><h2>Offer revisions</h2></div>
        <span class="count-pill">Latest revision per supplier is evaluated</span>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Supplier</th><th>Revision</th><th class="num">Delivered total</th><th>Quality / lead</th><th>Warranty</th><th>State</th></tr></thead>
            <tbody>
            @forelse($round->offers as $offer)
                <tr>
                    <td><strong>{{ $offer->supplier->name }}</strong><span class="subline">{{ $offer->quotation_reference ?: 'No quotation reference' }}</span></td>
                    <td><span class="badge info">v{{ $offer->revision }}</span></td>
                    <td class="num">{{ $offer->delivered_total !== null ? \App\Support\DisplayFormat::currency($offer->delivered_total, $round->currency) : 'Calculated at evaluation' }}</td>
                    <td>{{ $offer->quality_level !== null ? 'Level '.$offer->quality_level : '—' }} / {{ $offer->lead_time_days !== null ? \App\Support\DisplayFormat::unitValue($offer->lead_time_days, 'day', 'days') : '—' }}</td>
                    <td>{{ $offer->warranty_months !== null ? \App\Support\DisplayFormat::unitValue($offer->warranty_months, 'month', 'months') : 'Unknown' }}</td>
                    <td>
                        <span class="badge {{ $offer->specification_status === 'fail' ? 'excluded' : ($offer->specification_status === 'pass' ? 'approved' : 'pending') }}">{{ ucfirst($offer->specification_status) }}</span>
                        @if($offer->evidence->count())<span class="subline"><a class="text-link" href="{{ route('evidence.download', $offer->evidence->first()) }}">Evidence</a></span>@endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6"><div class="empty"><h3>No offers yet</h3><p>Capture the first supplier quotation and its evidence.</p></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>

<div class="split">
    <section class="panel">
        <div class="panel-heading">
            <div><div class="eyebrow">Scoring configuration</div><h2>Scoring profile</h2></div>
            <a class="button outline small-button" href="{{ route('profiles.show', $round) }}">{{ $round->profiles->count() ? 'Open profile' : 'Create profile' }}</a>
        </div>
        @if($round->profiles->first())
            <div class="run-item">
                <span>Latest version <strong>v{{ $round->profiles->first()->version }}</strong></span>
                <span class="badge {{ $round->profiles->first()->status }}">{{ ucfirst($round->profiles->first()->status) }}</span>
            </div>
        @else
            <p class="muted">Four criteria and five quality anchors are required before evaluation.</p>
        @endif
    </section>
    <section class="panel">
        <div class="panel-heading">
            <div><div class="eyebrow">Evaluation runs</div><h2>Saved runs</h2></div>
            @if(auth()->user()->hasRole('buyer') && $round->profiles->where('status', 'approved')->count() && $round->offers->count())
                <form method="POST" action="{{ route('evaluations.store', $round) }}">@csrf<button class="button primary small-button" type="submit">Run evaluation</button></form>
            @endif
        </div>
        @if($round->evaluations->count())
            <div class="run-list">
                @foreach($round->evaluations as $run)
                    <div class="run-item">
                        <div>
                            <a class="text-link" href="{{ route('evaluations.show', $run) }}">RUN-{{ $run->id }}</a>
                            <span class="subline">{{ $run->created_at->format('d M Y') }}</span>
                        </div>
                        @if($run->latestDecision?->action)
                            <span class="badge {{ $run->latestDecision->action }}">{{ ucfirst($run->latestDecision->action) }}</span>
                        @else
                            <span class="badge">Saved</span>
                        @endif
                    </div>
                @endforeach
            </div>
        @else
            <p class="muted">No evaluation run saved.</p>
        @endif
    </section>
</div>
@endsection
