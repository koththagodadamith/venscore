@extends('layouts.app')

@section('content')
<div class="narrow">
    <div class="page-heading">
        <div>
            <div class="eyebrow">Supplier management</div>
            <h1>{{ $supplier->exists ? 'Edit supplier' : 'Add supplier' }}</h1>
            <p class="lede">Keep supplier codes stable; referenced historical offers are never deleted.</p>
        </div>
    </div>
    <form method="POST" action="{{ $supplier->exists ? route('suppliers.update', $supplier) : route('suppliers.store') }}" class="panel stack">
        @csrf
        @if($supplier->exists) @method('PUT') @endif
        <div class="panel-heading">
            <div>
                <div class="eyebrow">Supplier record</div>
                <h2>{{ $supplier->exists ? $supplier->name : 'New supplier details' }}</h2>
            </div>
        </div>
        <div class="form-grid">
            <label>Supplier code<input name="supplier_code" value="{{ old('supplier_code', $supplier->supplier_code) }}" required></label>
            <label>Supplier name<input name="name" value="{{ old('name', $supplier->name) }}" required></label>
            <label>Contact name<input name="contact_name" value="{{ old('contact_name', $supplier->contact_name) }}"></label>
            <label>Contact email<input name="contact_email" type="email" value="{{ old('contact_email', $supplier->contact_email) }}"></label>
            <label>Contact phone<input name="contact_phone" value="{{ old('contact_phone', $supplier->contact_phone) }}"></label>
        </div>
        @if($supplier->exists)
            <label class="checkbox"><input type="checkbox" name="is_active" value="1" {{ $supplier->is_active ? 'checked' : '' }}> Active supplier</label>
        @endif
        <div class="form-actions">
            <a class="button outline" href="{{ route('suppliers.index') }}">Cancel</a>
            <button class="button primary" type="submit">Save supplier</button>
        </div>
    </form>
</div>
@endsection
