@extends('layouts.app')

@section('content')
<div class="page-heading">
    <div>
        <div class="eyebrow">Workspace overview</div>
        <h1>Quotation evaluation workspace</h1>
        <p class="lede">Follow every purchasing decision from shared requirements to an authorised, evidence-backed outcome.</p>
    </div>
    @if(auth()->user()->hasRole('buyer'))
        <a class="button primary" href="{{ route('rounds.create') }}">
            <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            <span>Create quotation round</span>
        </a>
    @endif
</div>

<div class="stat-grid" aria-label="Workspace summary">
    <div class="stat">
        <div class="stat-top">
            <span>Open quotation rounds</span>
            <span class="stat-icon" aria-hidden="true">
                <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/><path d="M9 12h6"/><path d="M9 16h4"/></svg>
            </span>
        </div>
        <strong>{{ $rounds->total() }}</strong>
    </div>
    <div class="stat">
        <div class="stat-top">
            <span>Recent evaluation runs</span>
            <span class="stat-icon" aria-hidden="true">
                <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
            </span>
        </div>
        <strong>{{ $runs->count() }}</strong>
    </div>
    <div class="stat">
        <div class="stat-top">
            <span>Current access</span>
            <span class="stat-icon" aria-hidden="true">
                <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
            </span>
        </div>
        <strong>{{ ucfirst(auth()->user()->role) }}</strong>
    </div>
</div>

<section class="panel">
    <div class="panel-heading">
        <div>
            <div class="eyebrow">Active purchasing work</div>
            <h2>Quotation rounds</h2>
        </div>
        <a class="button outline small-button" href="{{ route('rounds.index') }}">View all rounds</a>
    </div>
    @if($rounds->count())
        <div class="table-wrap">
            <table>
                <thead><tr><th>Round</th><th>Item</th><th>Status</th><th class="num">Offers</th><th class="num">Evaluations</th><th>Action</th></tr></thead>
                <tbody>
                @foreach($rounds as $round)
                    <tr>
                        <td><strong>{{ $round->round_code }}</strong><span class="subline">{{ $round->currency }} · {{ \App\Support\DisplayFormat::number($round->quantity) }} {{ $round->unit }}</span></td>
                        <td>{{ Str::limit($round->item_specification, 52) }}</td>
                        <td><span class="badge {{ $round->status }}">{{ ucfirst($round->status) }}</span></td>
                        <td class="num">{{ $round->offers_count }}</td>
                        <td class="num">{{ $round->evaluations_count }}</td>
                        <td><a class="button outline small-button" href="{{ route('rounds.show', $round) }}">Open</a></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div class="empty"><h3>No rounds yet</h3><p>Create the first quotation round to start capturing offers.</p></div>
    @endif
</section>

<section class="panel">
    <div class="panel-heading">
        <div>
            <div class="eyebrow">Immutable audit trail</div>
            <h2>Recent evaluations</h2>
        </div>
    </div>
    @if($runs->count())
        <div class="table-wrap">
            <table>
                <thead><tr><th>Run</th><th>Round</th><th>Saved</th><th>Decision</th><th>Action</th></tr></thead>
                <tbody>
                @foreach($runs as $run)
                    <tr>
                        <td><strong>RUN-{{ $run->id }}</strong></td>
                        <td>{{ $run->round->round_code }}</td>
                        <td>{{ $run->created_at->format('d M Y, H:i') }}</td>
                        <td>
                            @if($run->latestDecision?->action)
                                <span class="badge {{ $run->latestDecision->action }}">{{ ucfirst($run->latestDecision->action) }}</span>
                            @else
                                <span class="badge">Awaiting reviewer</span>
                            @endif
                        </td>
                        <td><a class="button outline small-button" href="{{ route('evaluations.show', $run) }}">Review run</a></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div class="empty"><p>No evaluation runs have been saved.</p></div>
    @endif
</section>
@endsection
