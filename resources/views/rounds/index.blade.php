@extends('layouts.app')

@section('content')
<div class="page-heading">
    <div>
        <div class="eyebrow">Quotation management</div>
        <h1>Quotation rounds</h1>
        <p class="lede">One specified item, one common quantity and one comparison basis per round.</p>
    </div>
    @if(auth()->user()->hasRole('buyer'))
        <a class="button primary" href="{{ route('rounds.create') }}">
            <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            <span>Create quotation round</span>
        </a>
    @endif
</div>

<section class="panel">
    <div class="panel-heading">
        <div><div class="eyebrow">Purchasing work</div><h2>All quotation rounds</h2></div>
        <span class="count-pill">{{ $rounds->total() }} records</span>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Round</th><th>Purchasing requirement</th><th>Status</th><th class="num">Offers</th><th>Profile</th><th>Action</th></tr></thead>
            <tbody>
            @forelse($rounds as $round)
                <tr>
                    <td><strong>{{ $round->round_code }}</strong><span class="subline">{{ $round->currency }} · {{ \App\Support\DisplayFormat::number($round->quantity) }} {{ $round->unit }}</span></td>
                    <td>{{ Str::limit($round->item_specification, 60) }}</td>
                    <td><span class="badge {{ $round->status }}">{{ ucfirst($round->status) }}</span></td>
                    <td class="num">{{ $round->offers_count }}</td>
                    <td><span class="badge {{ $round->profiles_count ? 'info' : '' }}">{{ $round->profiles_count ? 'Versioned' : 'Not started' }}</span></td>
                    <td><a class="button outline small-button" href="{{ route('rounds.show', $round) }}">Open round</a></td>
                </tr>
            @empty
                <tr><td colspan="6"><div class="empty"><h3>No quotation rounds</h3><p>Start by defining the common terms suppliers will be compared against.</p></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination">{{ $rounds->links() }}</div>
</section>
@endsection
