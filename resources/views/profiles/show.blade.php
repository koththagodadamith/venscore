@extends('layouts.app')

@php
    use App\Services\ScoringService;
    use App\Support\DisplayFormat;

    $criterionOrder = ['cost' => 1, 'quality' => 2, 'lead_time' => 3, 'warranty' => 4];
    $orderedCriteria = $profile
        ? $profile->criteria->sortBy(fn ($c) => $criterionOrder[$c->code] ?? 99)->values()
        : collect();
    $totalWeight = $profile ? $profile->criteria->sum('weight') : 0;
    $validationErrors = $profile
        ? app(ScoringService::class)->validateProfile(
            $profile->criteria->toArray(),
            $profile->qualityLevels->pluck('evidence_anchor', 'level')->all()
        )
        : [];
@endphp

@section('content')
<div class="page-heading profile-heading">
    <div>
        <div class="eyebrow">{{ $round->round_code }} / Scoring profile</div>
        <h1>Review the scoring profile</h1>
        <p class="lede">Review criterion weights, scoring ranges and item-specific quality anchors before evaluation.</p>
    </div>
    @if($profile)
        <span class="badge {{ $profile->status }} large-badge">Version {{ $profile->version }} · {{ ucfirst($profile->status) }}</span>
    @endif
</div>

<div class="round-context-strip">
    <div>
        <strong>{{ Str::limit($round->item_specification, 88) }}</strong>
        <span class="muted"> · {{ DisplayFormat::number($round->quantity) }} {{ $round->unit }} · {{ strtoupper($round->currency) }}</span>
    </div>
    <a class="text-link small" href="{{ route('rounds.show', $round) }}">Back to round</a>
</div>

@if($profile)
    <section class="panel profile-panel">
        <div class="panel-heading">
            <div>
                <div class="eyebrow">Scoring configuration</div>
                <h2>Criteria weights and scoring bounds</h2>
            </div>
            <span class="count-pill">Version {{ $profile->version }}</span>
        </div>

        <div class="table-wrap">
            <table class="criteria-table">
                <thead>
                    <tr>
                        <th>Criterion</th>
                        <th class="num">Weight</th>
                        <th class="num">Lower bound</th>
                        <th class="num">Upper bound</th>
                    </tr>
                </thead>
                <tbody>
                @foreach($orderedCriteria as $criterion)
                    <tr>
                        <td>
                            <span class="criteria-name">{{ $criterion->label }}</span>
                            <div class="criteria-meta">
                                <span class="direction-pill {{ $criterion->direction }}">{{ DisplayFormat::directionLabel($criterion->direction) }}</span>
                                <span class="unit-tag">Unit: {{ DisplayFormat::criterionUnit($criterion->code, $round->currency) }}</span>
                            </div>
                        </td>
                        <td class="num weight-cell">{{ DisplayFormat::percent($criterion->weight) }}</td>
                        <td class="num bound-cell">{{ DisplayFormat::criterionBound($criterion->lower_bound, $criterion->code, $round->currency) }}</td>
                        <td class="num bound-cell">{{ DisplayFormat::criterionBound($criterion->upper_bound, $criterion->code, $round->currency) }}</td>
                    </tr>
                @endforeach
                </tbody>
                <tfoot>
                    <tr class="criteria-total-row">
                        <td>Total weight</td>
                        <td class="num">{{ DisplayFormat::percent($totalWeight) }}</td>
                        <td colspan="2" class="muted small" style="font-weight: 500;">Target total: 100% across all four criteria</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        @if(empty($validationErrors))
            <div class="validation-banner validation-banner--valid" role="status">
                <div class="validation-banner__main">
                    <span class="badge approved">Valid profile</span>
                    <strong>Total weight: {{ DisplayFormat::percent($totalWeight) }} / 100%</strong>
                    <span>All scoring bounds (lower &lt; upper) and 5 quality anchors satisfy validation rules.</span>
                </div>
            </div>
        @else
            <div class="validation-banner validation-banner--invalid" role="alert">
                <div class="validation-banner__main">
                    <span class="badge excluded">Validation issues</span>
                    <strong>Total weight: {{ DisplayFormat::percent($totalWeight) }} / 100%</strong>
                </div>
                <ul>
                    @foreach($validationErrors as $validationError)
                        <li>{{ $validationError }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <h3>Quality anchors — item-specific evidence</h3>
        <div class="anchor-list">
            @foreach($profile->qualityLevels->sortBy('level') as $level)
                <div>
                    <strong>Level {{ $level->level }}</strong>
                    <span>{{ $level->evidence_anchor }}</span>
                </div>
            @endforeach
        </div>

        @if($profile->status === 'draft' && auth()->user()->hasRole('reviewer'))
            <div class="reviewer-action-bar">
                <div class="reviewer-action-bar__copy">
                    <strong>Reviewer approval decision</strong>
                    <span>Approve and lock this scoring profile to allow evaluation, or return it to the Buyer for edits.</span>
                </div>
                <div class="reviewer-action-bar__buttons">
                    <form method="POST" action="{{ route('profiles.return', $profile) }}">
                        @csrf
                        <button class="button outline" type="submit">Return for changes</button>
                    </form>
                    <form method="POST" action="{{ route('profiles.approve', $profile) }}">
                        @csrf
                        <button class="button primary" type="submit">Approve and lock version</button>
                    </form>
                </div>
            </div>
        @elseif($profile->status === 'approved')
            <p class="approval-record">
                <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                <span>Approved by {{ $profile->approver?->name }} on {{ $profile->approved_at?->format('d M Y, H:i') }}. This version is locked and immutable.</span>
            </p>
        @elseif($profile->status === 'returned')
            <p class="validation-note">This profile version was returned for changes. The Buyer can submit an updated draft below.</p>
        @endif
    </section>
@endif

@if(!$profile || ($profile && $profile->status !== 'approved' && auth()->user()->hasRole('buyer')))
    <section class="panel profile-panel">
        <div class="panel-heading">
            <div>
                <div class="eyebrow">Buyer preparation</div>
                <h2>Create a profile draft</h2>
            </div>
            <span class="count-pill">Weights must total 100%</span>
        </div>
        <form method="POST" action="{{ route('profiles.store', $round) }}" class="stack">
            @csrf
            <div class="table-wrap">
                <table class="criteria-table">
                    <thead>
                        <tr>
                            <th>Criterion</th>
                            <th>Weight (%)</th>
                            <th>Lower bound</th>
                            <th>Upper bound</th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach(['cost' => 'Delivered cost', 'quality' => 'Quality', 'lead_time' => 'Promised lead time', 'warranty' => 'Warranty'] as $code => $label)
                        @php($direction = in_array($code, ['cost', 'lead_time']) ? 'cost' : 'benefit')
                        <tr>
                            <td>
                                <input type="hidden" name="label[{{ $code }}]" value="{{ $label }}">
                                <span class="criteria-name">{{ $label }}</span>
                                <div class="criteria-meta">
                                    <span class="direction-pill {{ $direction }}">{{ DisplayFormat::directionLabel($direction) }}</span>
                                    <span class="unit-tag">Unit: {{ DisplayFormat::criterionUnit($code, $round->currency) }}</span>
                                </div>
                            </td>
                            <td><input name="weight[{{ $code }}]" type="number" step="0.01" min="0" value="{{ old('weight.'.$code, ['cost' => 40, 'quality' => 30, 'lead_time' => 20, 'warranty' => 10][$code]) }}" required></td>
                            <td><input name="lower_bound[{{ $code }}]" type="number" step="0.000001" value="{{ old('lower_bound.'.$code, ['cost' => 90000, 'quality' => 1, 'lead_time' => 2, 'warranty' => 0][$code]) }}" required></td>
                            <td><input name="upper_bound[{{ $code }}]" type="number" step="0.000001" value="{{ old('upper_bound.'.$code, ['cost' => 120000, 'quality' => 5, 'lead_time' => 8, 'warranty' => 24][$code]) }}" required></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <h3>Quality anchors — item-specific evidence</h3>
            <div class="form-grid">
                @for($i = 1; $i <= 5; $i++)
                    <label>Level {{ $i }}<textarea name="anchors[{{ $i }}]" rows="2" required>{{ old('anchors.'.$i, ['Basic acceptable', 'Some desirable features', 'Agreed intermediate set', 'Most desirable features', 'All agreed desirable features'][$i - 1]) }}</textarea></label>
                @endfor
            </div>
            <div class="form-actions">
                <button class="button primary" type="submit">Save draft profile</button>
            </div>
        </form>
    </section>
@endif
@endsection
