@extends('layout.app')

@section('title', 'Category View')

@section('content')
<div class="content">
    <div class="page-header">
        <div class="page-title">
            <h4>Category Details</h4>
            <h6>View category and its products</h6>
        </div>
        <div class="page-btn">
            <a href="/edit-category/{{ $category->id }}" class="btn btn-added">
                <i class="fas fa-edit me-1"></i> Edit
            </a>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-4 col-6">
                    <small class="text-muted d-block">Category Name</small>
                    <strong>{{ $category->name ?? 'N/A' }}</strong>
                </div>
                <div class="col-md-4 col-6">
                    <small class="text-muted d-block">Status</small>
                    <span class="badge {{ ($category->status ?? 1) ? 'bg-success' : 'bg-secondary' }}">
                        {{ ($category->status ?? 1) ? 'Active' : 'Inactive' }}
                    </span>
                </div>
                <div class="col-md-4 col-12">
                    <small class="text-muted d-block">Description</small>
                    <strong>{{ $category->description ?? 'N/A' }}</strong>
                </div>
                @php
                    $subcategories = \App\Models\Subcategory::where('category_id', $category->id)->get();
                @endphp
                <div class="col-12">
                    <small class="text-muted d-block mb-1">Subcategories</small>
                    @if ($subcategories->count())
                        <div class="d-flex flex-wrap gap-2">
                            @foreach ($subcategories as $sub)
                                <span class="badge px-2 py-1" style="background:#fff5e9;border:1px solid #ffc88d;color:#914500;font-size:12px;">
                                    {{ $sub->name }}
                                </span>
                            @endforeach
                        </div>
                    @else
                        <strong class="text-muted">N/A</strong>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <h5 class="mb-3 fw-bold">Products in this Category</h5>
            <div class="table-responsive">
                <table class="table table-hover align-middle" id="categoryViewProductsTable">
                    <thead>
                        <tr>
                            <th>Product Name</th>
                            <th>Subcategory</th>
                            <th>SKU</th>
                            <th>Barcode</th>
                            <th>Brand</th>
                            <th>Unit</th>
                            <th>Qty</th>
                            <th>Price</th>
                            <th>MRP</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr><td colspan="10" class="text-center text-muted">Loading products...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<style>
    #categoryViewProductsTable th, #categoryViewProductsTable td {
        text-align: center !important;
        vertical-align: middle !important;
    }
</style>

@include('partials.draggable-columns')
@endsection

@push('js')
<script>
(function() {
    var catId = {{ (int) $category->id }};
    var authToken = localStorage.getItem('authToken');
    $.ajax({
        url: '/api/getAllProduct',
        type: 'GET',
        headers: { 'Authorization': 'Bearer ' + authToken },
        data: { category_id: catId, per_page: 100, page: 1, include_category: 0 },
        success: function(res) {
            var items = Array.isArray(res.data) ? res.data : (res.products && Array.isArray(res.products.data) ? res.products.data : []);
            var $tbody = $('#categoryViewProductsTable tbody');
            $tbody.empty();
            if (!items.length) {
                $tbody.html('<tr><td colspan="10" class="text-center text-muted">No products found in this category.</td></tr>');
                return;
            }
            items.forEach(function(p) {
                var subName = p.subcategory ? p.subcategory.name : 'N/A';
                var brandName = p.brand ? p.brand.name : 'N/A';
                var unitName = p.unit ? p.unit.unit_name : 'N/A';
                $tbody.append(
                    '<tr>' +
                    '<td><strong>' + (p.name || 'N/A') + '</strong></td>' +
                    '<td>' + subName + '</td>' +
                    '<td>' + (p.SKU || '-') + '</td>' +
                    '<td>' + (p.barcode || '-') + '</td>' +
                    '<td>' + brandName + '</td>' +
                    '<td>' + unitName + '</td>' +
                    '<td>' + Number(p.quantity || 0).toFixed(2) + '</td>' +
                    '<td>₹' + Number(p.price || 0).toFixed(2) + '</td>' +
                    '<td>' + (p.mrp ? '₹' + Number(p.mrp).toFixed(2) : '-') + '</td>' +
                    '<td><a href="/product-view/' + p.id + '" class="btn btn-sm btn-added">View</a></td>' +
                    '</tr>'
                );
            });
            if (typeof window.initDraggableColumns === 'function') {
                window.initDraggableColumns('#categoryViewProductsTable', 'dc_cat_view_products');
            }
        }
    });
})();
</script>
@endpush
