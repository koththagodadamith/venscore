@extends('layouts.app')

@section('content')
<div class="narrow">
    <div class="page-heading">
        <div>
            <div class="eyebrow">Quotation rounds / New round</div>
            <h1>Create a quotation round</h1>
            <p class="lede">Define the shared purchasing terms suppliers will be compared against.</p>
        </div>
    </div>
    <form method="POST" action="{{ route('rounds.store') }}" class="stack">
        @csrf
        <div class="form-grid two">
            <fieldset>
                <legend>Purchase requirement</legend>
                <label>Round code<input name="round_code" value="{{ old('round_code', 'QR-'.str_pad((int)(\App\Models\QuotationRound::max('id') + 1), 3, '0', STR_PAD_LEFT)) }}" required></label>
                <label>Item and mandatory specification<textarea name="item_specification" required>{{ old('item_specification') }}</textarea></label>
                <div class="form-grid">
                    <label>Quantity<input name="quantity" type="number" step="0.0001" min="0.0001" value="{{ old('quantity', '1') }}" required></label>
                    <label>Unit<input name="unit" value="{{ old('unit', 'unit') }}" required></label>
                </div>
                <label>Currency<input name="currency" maxlength="3" value="{{ old('currency', 'LKR') }}" required></label>
            </fieldset>
            <fieldset>
                <legend>Comparable terms</legend>
                <label>Tax basis<select name="tax_basis"><option value="separate_confirmed_total_tax">Separate confirmed total tax</option><option value="included_in_unit_price">Included in unit price</option></select></label>
                <label>Minimum warranty (months)<input name="minimum_warranty_months" type="number" min="0" step="0.01" value="{{ old('minimum_warranty_months', '0') }}" required></label>
                <label>Required specification evidence<input name="required_specification_evidence" value="{{ old('required_specification_evidence', 'Authorised document reference') }}"></label>
                <p class="form-note">Purchase terms lock when the first profile is approved. A changed requirement starts a new round.</p>
            </fieldset>
        </div>
        <div class="form-actions">
            <a class="button outline" href="{{ route('rounds.index') }}">Cancel</a>
            <button class="button primary" type="submit">Save round</button>
        </div>
    </form>
</div>
@endsection
