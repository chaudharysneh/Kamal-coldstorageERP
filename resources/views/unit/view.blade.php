@extends('layout.app')

@section('title', 'Unit View')

@section('content')
<div class="content">
    <div class="page-header">
        <div class="page-title">
            <h4>Unit Details</h4>
            <h6>View unit and its products</h6>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-4 col-6">
                    <small class="text-muted d-block">Unit Name</small>
                    <strong>{{ $unit->unit_name ?? 'N/A' }}</strong>
                </div>
                <div class="col-md-4 col-6">
                    <small class="text-muted d-block">Short Name</small>
                    <strong>{{ $unit->short_name ?? 'N/A' }}</strong>
                </div>
                <div class="col-md-4 col-6">
                    <small class="text-muted d-block">Allow Decimal</small>
                    <strong>{{ ($unit->allow_decimal ?? 0) ? 'Yes' : 'No' }}</strong>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <h5 class="mb-3 fw-bold">Products in this Unit</h5>
            <div class="table-responsive">
                <table class="table table-hover align-middle" id="unitViewProductsTable">
                    <thead>
                        <tr>
                            <th>Product Name</th>
                            <th>SKU</th>
                            <th>Barcode</th>
                            <th>Category</th>
                            <th>Brand</th>
                            <th>Qty</th>
                            <th>Price</th>
                            <th>MRP</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr><td colspan="9" class="text-center text-muted">Loading products...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<style>
    #unitViewProductsTable th, #unitViewProductsTable td {
        text-align: center !important;
        vertical-align: middle !important;
    }
</style>

@include('partials.draggable-columns')
@endsection

@push('js')
<script>
(function() {
    var unitId = {{ (int) $unit->id }};
    var authToken = localStorage.getItem('authToken');
    $.ajax({
        url: '/api/getAllProduct',
        type: 'GET',
        headers: { 'Authorization': 'Bearer ' + authToken },
        data: { unit_id: unitId, per_page: 100, page: 1, include_category: 1 },
        success: function(res) {
            var items = Array.isArray(res.data) ? res.data : (res.products && Array.isArray(res.products.data) ? res.products.data : []);
            var $tbody = $('#unitViewProductsTable tbody');
            $tbody.empty();
            if (!items.length) {
                $tbody.html('<tr><td colspan="9" class="text-center text-muted">No products found in this unit.</td></tr>');
                return;
            }
            items.forEach(function(p) {
                var catName = p.category ? p.category.name : 'N/A';
                var brandName = p.brand ? p.brand.name : 'N/A';
                $tbody.append(
                    '<tr>' +
                    '<td><strong>' + (p.name || 'N/A') + '</strong></td>' +
                    '<td>' + (p.SKU || '-') + '</td>' +
                    '<td>' + (p.barcode || '-') + '</td>' +
                    '<td>' + catName + '</td>' +
                    '<td>' + brandName + '</td>' +
                    '<td>' + Number(p.quantity || 0).toFixed(2) + '</td>' +
                    '<td>₹' + Number(p.price || 0).toFixed(2) + '</td>' +
                    '<td>' + (p.mrp ? '₹' + Number(p.mrp).toFixed(2) : '-') + '</td>' +
                    '<td><a href="/product-view/' + p.id + '" class="btn btn-sm btn-added">View</a></td>' +
                    '</tr>'
                );
            });
            if (typeof window.initDraggableColumns === 'function') {
                window.initDraggableColumns('#unitViewProductsTable', 'dc_unit_view_products');
            }
        }
    });
})();
</script>
@endpush
