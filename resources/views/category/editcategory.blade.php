@extends('layout.app')

@section('title', 'Category Edit')

@section('content')
<div class="content">
    <div class="page-header">
        <div class="page-title">
            <h4>Edit Product Category</h4>
            <!-- <h6>Edit a product Category</h6> -->
        </div>
        <div class="page-btn">
            <a href="{{ route('category.list') }}" class="btn btn-added">
                <i class="fas fa-arrow-left me-1"></i> Back
            </a>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <form id="categoryForm">
                <input type="hidden" name="category_id" id="category_id" value="{{ $category->id ?? '' }}">
                <div class="row">
                    <div class="col-lg-12">
                        <div class="form-group">
                            <label for="category_name">Category Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="name" value="{{ $category->name }}" class="form-control" required>
                            <span class="error_name text-danger"></span>
                        </div>
                    </div>

                    <div class="col-lg-12">
                        <div class="form-group">
                            <div class="field-label-row">
                                <label for="subcategory_name_0" class="mb-0">Subcategory</label>
                                <button type="button" class="quick-add-btn" id="addSubcategoryRow">Add</button>
                            </div>
                            <div id="subcategoryRows">
                                @forelse($category->subcategories as $index => $subcategory)
                                    <div class="subcategory-row mb-2 d-flex gap-2">
                                        <input type="hidden" class="subcategory-id" value="{{ $subcategory->id }}">
                                        <input type="text" class="form-control subcategory-name"
                                            id="subcategory_name_{{ $index }}" value="{{ $subcategory->name }}"
                                            placeholder="Enter subcategory">
                                        <button type="button" class="btn btn-cancel remove-subcategory-row"
                                            aria-label="Remove subcategory">&times;</button>
                                    </div>
                                @empty
                                    <div class="subcategory-row mb-2">
                                        <input type="hidden" class="subcategory-id" value="">
                                        <input type="text" class="form-control subcategory-name"
                                            id="subcategory_name_0" placeholder="Enter subcategory">
                                    </div>
                                @endforelse
                            </div>
                            <span class="error_subcategories text-danger"></span>
                        </div>
                    </div>

                    <div class="col-lg-12">
                        <div class="form-group">
                            <label for="category_image">Category Image</label>
                            <div class="image-upload">
                                <input type="file" name="image" id="image" class="form-control" accept="image/*">
                                <div class="image-uploads">
                                    <img src="{{ env('ImagePath').'/admin/assets/img/icons/upload.svg' }}" alt="Upload Icon">
                                    <h4>Drag and drop a file to upload</h4>
                                </div>
                            </div>
                            <div id="oldImageContainer" class="category-image-preview-wrapper mt-3" @if(!$category->image) style="display:none;" @endif>
                                <img id="oldImage" src="{{ $category->image ? env('ImagePath').'/storage/' . $category->image : '' }}" alt="Category Image">
                            </div>
                            <div id="newImageContainer" class="category-image-preview-wrapper mt-3" style="display:none;">
                                <img id="imagePreview" alt="Category Image Preview">
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-12">
                        <button type="submit" class="btn btn-submit submit me-2">Submit</button>
                        <a href="{{ route('category.list') }}" class="btn btn-cancel">Cancel</a><br>
                        <span class="success_submit text-danger"></span>
                    </div>
                </div>
            </form>
        </div>
    </div>

</div>
    <div class="card mt-3">
        <div class="card-body">
            <h5 class="mb-3 fw-bold">Products in this Category</h5>
            <div class="table-responsive">
                <table class="table table-hover align-middle" id="categoryProductsTable">
                    <thead>
                        <tr>
                            <th>Product Name</th>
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
                        <tr><td colspan="9" class="text-center text-muted">Loading products...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <style>
        #categoryProductsTable th, #categoryProductsTable td {
            text-align: center !important;
            vertical-align: middle !important;
        }
    </style>
@endsection

@push('css')
<style>
    .category-image-preview-wrapper {
        width: 180px;
        height: 180px;
        border-radius: 8px;
        overflow: hidden;
        background: #f8f9fa;
    }

    .category-image-preview-wrapper img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
        border: none;
    }

    .field-label-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        flex-wrap: wrap;
        margin-bottom: 6px;
    }

    .quick-add-btn {
        border: 0;
        background: #ff9f43;
        color: #fff;
        border-radius: 8px;
        padding: 6px 14px;
        font-size: 12px;
        font-weight: 600;
        line-height: 1;
        white-space: nowrap;
    }

    .quick-add-btn:hover,
    .quick-add-btn:focus {
        background: #f38e27;
        color: #fff;
    }

    .subcategory-row {
        align-items: center;
    }

    .subcategory-row .subcategory-name {
        height: 38px;
        flex: 1 1 auto;
    }

    .remove-subcategory-row {
        width: 38px;
        height: 38px;
        min-width: 38px;
        padding: 0;
        line-height: 1;
        flex: 0 0 38px;
    }
</style>
@endpush

@push('js')
<script>
    $(document).ready(function() {
        const $categorySubmitBtn = $('#categoryForm .submit');
        const categorySubmitBtnDefaultHtml = $categorySubmitBtn.html();

        function toggleCategorySubmitLoading(isLoading) {
            if (isLoading) {
                $categorySubmitBtn
                    .prop('disabled', true)
                    .addClass('disabled')
                    .attr('aria-disabled', 'true')
                    .html(
                        '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Saving...'
                    );
            } else {
                $categorySubmitBtn
                    .prop('disabled', false)
                    .removeClass('disabled')
                    .removeAttr('aria-disabled')
                    .html(categorySubmitBtnDefaultHtml);
            }
        }

        $('#image').on('change', function(e) {
            let file = e.target.files[0];

            if (file) {
                let reader = new FileReader();

                reader.onload = function(event) {
                    $('#oldImageContainer').hide();
                    $('#newImageContainer').show();
                    $('#imagePreview').attr('src', event.target.result);
                };

                reader.readAsDataURL(file);
            } else {
                $('#newImageContainer').hide();
                @if($category->image)
                    $('#oldImageContainer').show();
                @endif
            }
        });
        $(document).on('click', '.submit', function(e) {
            e.preventDefault();
            if ($categorySubmitBtn.prop('disabled')) {
                return;
            }
            var authToken = localStorage.getItem("authToken");
            let formData = new FormData($('#categoryForm')[0]);
            const subcategories = $('#subcategoryRows .subcategory-row')
                .map(function() {
                    return {
                        id: $(this).find('.subcategory-id').val() || null,
                        name: $(this).find('.subcategory-name').val().trim()
                    };
                })
                .get()
                .filter(item => item.name);
            formData.append('subcategories', JSON.stringify(subcategories));

            $('.error_name').text('');

            $.ajax({
                url: "/api/updatecategory", // Update this with your actual route
                type: "POST",
                data: formData,
                processData: false,
                contentType: false,
                beforeSend: function() {
                    toggleCategorySubmitLoading(true);
                },
                headers: {
                    "Authorization": "Bearer " + authToken,
                },
                success: function(response) {
                    if (response.status) { // Check 'status' instead of 'success'
                       Swal.fire({
                            title: "Success!",
                            text: "Category update successfully!",
                            icon: "success",
                            confirmButtonColor: "#ff9f43",
                            confirmButtonText: "OK"
                        }).then((result) => {
                            if (result.isConfirmed) {
                                window.location.href = "{{ route('category.list') }}";
                            }
                        });

                    }
                },
                error: function(xhr) {
                    if (xhr.status === 422) {
                        let errors = xhr.responseJSON.errors;
                        $.each(errors, function(key, value) {
                            $('.error_' + key).text(value[0]);
                        });
                    }
                },
                complete: function() {
                    toggleCategorySubmitLoading(false);
                }
            });
        });

        $(document).on('click', '#addSubcategoryRow', function() {
            const lastSubcategory = $('#subcategoryRows .subcategory-row').last()
                .find('.subcategory-name').val().trim();

            if (!lastSubcategory) {
                $('.error_subcategories')
                    .text('Please fill the current subcategory before adding another.');
                $('#subcategoryRows .subcategory-row').last()
                    .find('.subcategory-name').trigger('focus');
                return;
            }

            $('.error_subcategories').text('');
            const rowIndex = $('#subcategoryRows .subcategory-row').length;
            $('#subcategoryRows').append(
                `<div class="subcategory-row mb-2 d-flex gap-2">
                    <input type="hidden" class="subcategory-id" value="">
                    <input type="text" class="form-control subcategory-name"
                        id="subcategory_name_${rowIndex}" placeholder="Enter subcategory">
                    <button type="button" class="btn btn-cancel remove-subcategory-row"
                        aria-label="Remove subcategory">&times;</button>
                </div>`
            );
            $(`#subcategory_name_${rowIndex}`).trigger('focus');
        });

        $(document).on('click', '.remove-subcategory-row', function() {
            $(this).closest('.subcategory-row').remove();
        });

        $(document).on('input', '#subcategoryRows .subcategory-name', function() {
            if ($(this).val().trim()) {
                $('.error_subcategories').text('');
            }
        });
    });
</script>
@endpush

@include('partials.draggable-columns')
@push('js')
<script>
(function() {
    var catId = {{ (int) ($category->id ?? request()->route('id') ?? 0) }};
    var authToken = localStorage.getItem('authToken');
    if (!catId) return;
    $.ajax({
        url: '/api/getAllProduct',
        type: 'GET',
        headers: { 'Authorization': 'Bearer ' + authToken },
        data: { category_id: catId, per_page: 100, page: 1, include_category: 0 },
        success: function(res) {
            var items = Array.isArray(res.data) ? res.data : (res.products && Array.isArray(res.products.data) ? res.products.data : []);
            var $tbody = $('#categoryProductsTable tbody');
            $tbody.empty();
            if (!items.length) {
                $tbody.html('<tr><td colspan="9" class="text-center text-muted">No products found in this category.</td></tr>');
                return;
            }
            items.forEach(function(p) {
                var brandName = p.brand ? p.brand.name : 'N/A';
                var unitName = p.unit ? p.unit.unit_name : 'N/A';
                $tbody.append(
                    '<tr>' +
                    '<td><strong>' + (p.name || 'N/A') + '</strong></td>' +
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
                window.initDraggableColumns('#categoryProductsTable', 'dc_cat_products');
            }
        }
    });
})();
</script>
@endpush
