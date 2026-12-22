@extends('layouts.app')

@section('content')
<div class="page-heading">
    <div>
        <div class="eyebrow">{{ $evaluation->round->round_code }} / Evaluation RUN-{{ $evaluation->id }} / Approved profile v{{ $evaluation->profile->version }}</div>
        <h1>Compare offers and record a decision</h1>
        <p class="lede">Saved {{ $evaluation->created_at->format('d M Y, H:i') }} · Scores shown to two decimals; six-decimal totals are retained.</p>
    </div>
    <a class="button outline" href="{{ route('reports.show', $evaluation) }}">
        <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
        <span>Open comparison report</span>
    </a>
</div>

@php($eligible = $evaluation->scores->where('eligibility', 'eligible'))
@php($snapshotOffers = collect(data_get($evaluation->snapshot, 'offers', []))->keyBy('offer_id'))
@php($latestDecisionLabel = $evaluation->latestDecision?->selected_offer_id ? $evaluation->scores->firstWhere('offer_id', $evaluation->latestDecision->selected_offer_id)?->supplier_label : null)
<div class="status-line">
    <span class="badge eligible">Eligible: {{ $eligible->count() }}</span>
    <span class="badge pending">Pending: {{ $evaluation->scores->where('eligibility', 'pending')->count() }}</span>
    <span class="badge excluded">Excluded: {{ $evaluation->scores->where('eligibility', 'excluded')->count() }}</span>
    <span class="request-key-tag">Request key: {{ $evaluation->request_key }}</span>
</div>

<section class="panel">
    <div class="panel-heading">
        <div>
            <div class="eyebrow">Comparison matrix</div>
            <h2>Offer comparison</h2>
        </div>
        <span class="count-pill">{{ $evaluation->scores->count() }} evaluated offers</span>
    </div>
    <div class="table-wrap wide-table">
        <table>
            <thead><tr><th>Supplier</th><th class="num">Delivered total</th><th>Quality / days</th><th>Warranty</th><th class="num">Score / 100</th><th class="num">Rank</th><th>State</th></tr></thead>
            <tbody>
            @foreach($evaluation->scores->sortBy(fn($s) => $s->rank ?? 999) as $score)
                <tr>
                    @php($savedOffer = $snapshotOffers->get($score->offer_id, []))
                    @php($savedRaw = $savedOffer['raw_values'] ?? [])
                    <td><strong>{{ $score->supplier_label }}</strong><span class="subline">Offer v{{ $savedOffer['revision'] ?? $score->offer->revision }}</span></td>
                    <td class="num">{{ isset($savedRaw['cost']) ? \App\Support\DisplayFormat::currency($savedRaw['cost'], $evaluation->round->currency) : '—' }}</td>
                    <td>{{ array_key_exists('quality', $savedRaw) && $savedRaw['quality'] !== null ? 'Level '.$savedRaw['quality'] : '—' }} / {{ array_key_exists('lead_time', $savedRaw) && $savedRaw['lead_time'] !== null ? \App\Support\DisplayFormat::unitValue($savedRaw['lead_time'], 'day', 'days') : '—' }}</td>
                    <td>{{ array_key_exists('warranty', $savedRaw) && $savedRaw['warranty'] !== null ? \App\Support\DisplayFormat::unitValue($savedRaw['warranty'], 'month', 'months') : 'Unknown' }}</td>
                    <td class="num"><strong>{{ $score->total_score !== null ? number_format((float)$score->total_score, 2) : '—' }}</strong><span class="subline">{{ $score->total_score !== null ? $score->total_score : 'Not scored' }}</span></td>
                    <td class="num">@if($score->rank)<span class="badge info">#{{ $score->rank }}</span>@else — @endif</td>
                    <td><span class="badge {{ $score->eligibility }}">{{ ucfirst($score->eligibility) }}</span><span class="subline">{{ $score->eligibility_reason }}</span></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</section>

<div class="split">
    <section class="panel">
        <div class="panel-heading">
            <div>
                <div class="eyebrow">Criterion contributions</div>
                <h2>Saved scoring detail</h2>
            </div>
        </div>
        @forelse($eligible->sortBy('rank') as $score)
            <div class="contribution">
                <div><strong>{{ $score->supplier_label }}</strong><span>{{ number_format((float)$score->total_score, 6) }} total</span></div>
                <p>
                    @foreach($score->contributions as $code => $value)
                        {{ Str::headline($code) }} {{ number_format((float)$value, 2) }}@if(!$loop->last) · @endif
                    @endforeach
                </p>
            </div>
        @empty
            <div class="empty"><p>No eligible offers received criterion contributions.</p></div>
        @endforelse
    </section>

    <section class="panel">
        <div class="panel-heading">
            <div>
                <div class="eyebrow">Reviewer workspace</div>
                <h2>Decision</h2>
            </div>
        </div>
        @if(auth()->user()->hasRole('reviewer'))
            <form method="POST" action="{{ route('decisions.store', $evaluation) }}" class="stack">
                @csrf
                <label>Action
                    <select name="action" required>
                        <option value="select">Select eligible offer</option>
                        <option value="defer">Defer decision</option>
                        <option value="reject">Reject evaluated set</option>
                    </select>
                </label>
                <label>Selected offer
                    <select name="selected_offer_id">
                        <option value="">Choose eligible supplier</option>
                        @foreach($eligible as $score)
                            <option value="{{ $score->offer_id }}">{{ $score->supplier_label }}{{ $score->rank ? ' · Rank '.$score->rank : '' }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Reason / rationale<textarea name="reason" rows="4" required placeholder="Required for an override, tie, single offer, deferral or rejection"></textarea></label>
                <button class="button primary">Save decision</button>
            </form>
        @else
            <p class="muted">Only a Reviewer can record the selection, deferral or rejection.</p>
        @endif

        @if($evaluation->latestDecision)
            <div class="decision-history">
                <h3>Latest decision</h3>
                <p><span class="badge {{ $evaluation->latestDecision->action }}">{{ ucfirst($evaluation->latestDecision->action) }}</span>@if($latestDecisionLabel) · <strong>{{ $latestDecisionLabel }}</strong>@endif by {{ $evaluation->latestDecision->reviewer->name }}</p>
                <p>{{ $evaluation->latestDecision->reason }}</p>
            </div>
        @endif
    </section>
</div>
@endsection
