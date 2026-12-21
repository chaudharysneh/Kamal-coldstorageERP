<div class="col-lg-3 col-sm-6 col-12">
    <div class="form-group">
        <label class="form-label-icon" for="is_rent_available{{ $suffix }}"><i class="fa-solid fa-calendar-days"></i> Rental</label>
        <label class="rent-switch" for="is_rent_available{{ $suffix }}">
            Available for Rent
            <input type="checkbox" role="switch" id="is_rent_available{{ $suffix }}" @if(!$suffix) name="is_rent_available" @endif value="1">
        </label>
    </div>
</div>
<div class="col-lg-3 col-sm-6 col-12 rental-fields" style="display:none">
    <div class="form-group">
        <label class="form-label-icon" for="rent_period{{ $suffix }}"><i class="fa-solid fa-clock"></i> Rent Type</label>
        <select class="select" id="rent_period{{ $suffix }}" @if(!$suffix) name="rent_period" @endif>
            <option value="">Select rent type</option>
            @foreach(['hour','day','week','month','year'] as $period)
                <option value="{{ $period }}">{{ ucfirst($period) }}</option>
            @endforeach
        </select>
        <span class="error_rent_period text-danger"></span>
    </div>
</div>
<div class="col-lg-3 col-sm-6 col-12 rental-fields" style="display:none">
    <div class="form-group">
        <label class="form-label-icon" for="rent_price{{ $suffix }}"><i class="fa-solid fa-indian-rupee-sign"></i> Rent Price</label>
        <input type="number" id="rent_price{{ $suffix }}" @if(!$suffix) name="rent_price" @endif class="form-control decimal-2" placeholder="0.00" min="0" step="0.01">
        <span class="error_rent_price text-danger"></span>
    </div>
</div>
