@extends('layouts.app')

@section('content')
<div class="page-heading">
    <div>
        <div class="eyebrow">Supplier management</div>
        <h1>Suppliers</h1>
        <p class="lede">Stable supplier references preserve historical quotation evidence across every revision and evaluation.</p>
    </div>
    @if(auth()->user()->hasRole('buyer'))
        <a class="button primary" href="{{ route('suppliers.create') }}">
            <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            <span>Add supplier</span>
        </a>
    @endif
</div>

<form class="searchbar" method="GET" role="search">
    <div class="search-input-wrap">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
        <input name="search" value="{{ request('search') }}" placeholder="Search supplier code or name" aria-label="Search suppliers">
    </div>
    <button class="button secondary" type="submit">Search</button>
</form>

<section class="panel">
    <div class="panel-heading">
        <div><div class="eyebrow">Supplier directory</div><h2>Registered suppliers</h2></div>
        <span class="count-pill">{{ $suppliers->total() }} records</span>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Code</th><th>Supplier</th><th>Contact</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
            @forelse($suppliers as $supplier)
                <tr>
                    <td><strong>{{ $supplier->supplier_code }}</strong></td>
                    <td>{{ $supplier->name }}</td>
                    <td>{{ $supplier->contact_name ?: '—' }}<span class="subline">{{ $supplier->contact_email ?: 'No email' }}</span></td>
                    <td><span class="badge {{ $supplier->is_active ? 'active' : 'inactive' }}">{{ $supplier->is_active ? 'Active' : 'Inactive' }}</span></td>
                    <td>
                        @if(auth()->user()->hasRole('buyer'))
                            <a class="button outline small-button" href="{{ route('suppliers.edit', $supplier) }}">Edit supplier</a>
                        @else
                            <span class="muted small">View only</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5"><div class="empty"><h3>No suppliers found</h3><p>Add a supplier before capturing an offer.</p></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination">{{ $suppliers->links() }}</div>
</section>
@endsection
