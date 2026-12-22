@extends('layouts.app')

@section('content')
<div class="narrow-wide">
    <div class="page-heading">
        <div>
            <div class="eyebrow">{{ $round->round_code }} / Offer capture</div>
            <h1>Capture a supplier quotation</h1>
            <p class="lede">Unknown evidence stays pending. Confirmed zero is a valid known amount.</p>
        </div>
    </div>
    <form method="POST" action="{{ route('offers.store', $round) }}" enctype="multipart/form-data" class="stack">
        @csrf
        <div class="form-grid two">
            <fieldset>
                <legend>Supplier and commercial terms</legend>
                <label>Supplier
                    <select name="supplier_id" required>
                        <option value="">Choose supplier</option>
                        @foreach($suppliers as $supplier)
                            <option value="{{ $supplier->id }}" @selected(old('supplier_id') == $supplier->id)>{{ $supplier->supplier_code }} · {{ $supplier->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Quotation reference<input name="quotation_reference" value="{{ old('quotation_reference') }}"></label>
                <label>Unit price excluding separate costs<input name="unit_price" type="number" min="0" step="0.000001" value="{{ old('unit_price') }}" required></label>
                <div class="inline-fields">
                    <label>Tax amount<input name="tax_amount" type="number" min="0" step="0.000001" value="{{ old('tax_amount', '0') }}"></label>
                    <label class="checkbox align-bottom"><input type="checkbox" name="tax_confirmed" value="1" @checked(old('tax_confirmed'))> Confirmed</label>
                </div>
                <div class="inline-fields">
                    <label>Freight amount<input name="freight_amount" type="number" min="0" step="0.000001" value="{{ old('freight_amount', '0') }}"></label>
                    <label class="checkbox align-bottom"><input type="checkbox" name="freight_confirmed" value="1" @checked(old('freight_confirmed'))> Confirmed</label>
                </div>
                <label class="checkbox"><input type="checkbox" name="quantity_confirmed" value="1" @checked(old('quantity_confirmed'))> Quoted quantity matches round</label>
            </fieldset>
            <fieldset>
                <legend>Evidence and fulfilment</legend>
                <label>Quality level
                    <select name="quality_level"><option value="">Unknown</option>@for($i = 1; $i <= 5; $i++)<option value="{{ $i }}" @selected(old('quality_level') == $i)>{{ $i }}</option>@endfor</select>
                </label>
                <label>Quoted lead time (calendar days)<input name="lead_time_days" type="number" min="0" value="{{ old('lead_time_days') }}"></label>
                <label>Warranty (months)<input name="warranty_months" type="number" min="0" step="0.01" value="{{ old('warranty_months') }}"></label>
                <label>Mandatory specification
                    <select name="specification_status"><option value="unknown">Unknown / needs evidence</option><option value="pass">Pass</option><option value="fail">Confirmed fail</option></select>
                </label>
                <label>Commercial terms
                    <select name="commercial_terms_status"><option value="unknown">Unknown / needs confirmation</option><option value="pass">Confirmed</option></select>
                </label>
                <label>Evidence document (private)<input type="file" name="evidence" accept=".pdf,.png,.jpg,.jpeg,.doc,.docx"><span class="help">PDF, image or document · max 5 MB</span></label>
            </fieldset>
        </div>
        <div class="panel stack">
            <label>Notes<textarea name="notes" rows="3">{{ old('notes') }}</textarea></label>
            <div class="form-actions">
                <a class="button outline" href="{{ route('rounds.show', $round) }}">Return to round</a>
                <button class="button primary" type="submit">Save revision</button>
            </div>
        </div>
    </form>
</div>
@endsection
