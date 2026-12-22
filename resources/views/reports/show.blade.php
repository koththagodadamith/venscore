@extends('layouts.app')

@section('content')
@php($snapshot = $evaluation->snapshot ?? [])
@php($snapshotOffers = collect(data_get($snapshot, 'offers', []))->keyBy('offer_id'))
@php($savedCriteria = collect(data_get($snapshot, 'profile.criteria', [])))
@php($latestDecisionLabel = $evaluation->latestDecision?->selected_offer_id ? $evaluation->scores->firstWhere('offer_id', $evaluation->latestDecision->selected_offer_id)?->supplier_label : null)
<div class="page-heading print-hide">
    <div>
        <div class="eyebrow">Reports / {{ $evaluation->round->round_code }} / RUN-{{ $evaluation->id }}</div>
        <h1>Supplier comparison report</h1>
        <p class="lede">Historical snapshot · approved profile v{{ $evaluation->profile->version }} · saved {{ $evaluation->created_at->format('d M Y, H:i') }}</p>
    </div>
    <button class="button primary" onclick="window.print()">
        <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
        <span>Print / save PDF</span>
    </button>
</div>

<section class="report-sheet">
    <div class="report-brand">
        <x-application-logo class="report-logo" />
        <span class="muted small">{{ $evaluation->round->round_code }} · RUN-{{ $evaluation->id }}</span>
    </div>
    <div class="report-meta-box">
        <p><strong>Item:</strong> {{ $evaluation->round->item_specification }} · <strong>Quantity:</strong> {{ \App\Support\DisplayFormat::number($evaluation->round->quantity) }} {{ $evaluation->round->unit }} · <strong>Currency:</strong> {{ $evaluation->round->currency }}</p>
        <p><strong>Profile v{{ data_get($snapshot, 'profile.version', $evaluation->profile->version) }}</strong> · @foreach($savedCriteria->isNotEmpty() ? $savedCriteria : $evaluation->profile->criteria as $c){{ $c['label'] ?? $c->label }} {{ \App\Support\DisplayFormat::percent($c['weight'] ?? $c->weight) }}@if(!$loop->last), @endif @endforeach</p>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Supplier</th><th class="num">Delivered total</th><th>Quality / days</th><th>Warranty</th><th class="num">Score / 100</th><th class="num">Rank</th></tr></thead>
            <tbody>
            @foreach($evaluation->scores->sortBy(fn($s) => $s->rank ?? 999) as $score)
                <tr>
                    @php($savedOffer = $snapshotOffers->get($score->offer_id, []))
                    @php($savedRaw = $savedOffer['raw_values'] ?? [])
                    <td><strong>{{ $score->supplier_label }}</strong><span class="subline">Offer v{{ $savedOffer['revision'] ?? $score->offer->revision }}</span></td>
                    <td class="num">{{ isset($savedRaw['cost']) ? \App\Support\DisplayFormat::currency($savedRaw['cost'], $evaluation->round->currency) : '—' }}</td>
                    <td>{{ array_key_exists('quality', $savedRaw) && $savedRaw['quality'] !== null ? 'Level '.$savedRaw['quality'] : '—' }} / {{ array_key_exists('lead_time', $savedRaw) && $savedRaw['lead_time'] !== null ? \App\Support\DisplayFormat::unitValue($savedRaw['lead_time'], 'day', 'days') : '—' }}</td>
                    <td>{{ array_key_exists('warranty', $savedRaw) && $savedRaw['warranty'] !== null ? \App\Support\DisplayFormat::unitValue($savedRaw['warranty'], 'month', 'months') : 'Unknown' }}</td>
                    <td class="num"><strong>{{ $score->total_score !== null ? number_format((float)$score->total_score, 2) : '—' }}</strong></td>
                    <td class="num">{{ $score->rank ?: '—' }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    @if($evaluation->latestDecision)
        <p class="decision-callout"><strong>Decision:</strong> {{ ucfirst($evaluation->latestDecision->action) }}@if($latestDecisionLabel) · {{ $latestDecisionLabel }}@endif · Revision {{ $evaluation->latestDecision->revision }}<br><span>Reviewer: {{ $evaluation->latestDecision->reviewer->name }} · {{ $evaluation->latestDecision->created_at->format('d M Y, H:i') }}</span></p>
        <p><strong>Reason:</strong> {{ $evaluation->latestDecision->reason }}</p>
    @else
        <p class="decision-callout">No reviewer decision has been saved for this run.</p>
    @endif
    <h2>Eligibility and saved contributions</h2>
    @foreach($evaluation->scores->sortBy(fn($s) => $s->rank ?? 999) as $score)
        @php($savedOffer = $snapshotOffers->get($score->offer_id, []))
        <p class="report-evidence-row"><strong>{{ $score->supplier_label }}</strong> · <span class="badge {{ $score->eligibility }}">{{ ucfirst($score->eligibility) }}</span>@if($score->rank) · Rank {{ $score->rank }}@endif
            @if($score->eligibility_reason)<br><span class="muted">{{ $score->eligibility_reason }}</span>@endif
            @if(!empty($savedOffer['contributions']))<br><span class="muted">@foreach($savedOffer['contributions'] as $code => $value){{ Str::headline($code) }} {{ number_format((float)$value, 2) }}@if(!$loop->last) · @endif @endforeach</span>@endif
        </p>
    @endforeach
    <h2>Saved evidence</h2>
    <p class="muted">The report preserves the evaluated offer revision, raw values, eligibility reasons, contributions, six-decimal totals and approved profile snapshot. Current supplier/profile edits cannot change this report.</p>
    <div class="report-actions print-hide"><a class="button outline" href="{{ route('evaluations.show', $evaluation) }}">Return to comparison</a></div>
</section>
@endsection
