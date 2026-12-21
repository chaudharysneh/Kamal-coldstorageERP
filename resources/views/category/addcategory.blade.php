@extends('layout.app')

@section('title', 'Category Add')

@section('content')
<style>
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

<div class="content">
    <div class="page-header">
        <div class="page-title">
            <h4>Add Product Category</h4>
            <!-- <h6>Create new product Category</h6> -->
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
                <div class="row">
                    <!-- <div class="col-12"> -->
                    <div class="col-lg-12">
                        <div class="form-group">
                            <label for="category_name">Category Name <span class="text-danger">*</span> </label>
                            <input type="text" name="name" id="name" class="form-control" required>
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
                                <div class="subcategory-row mb-2">
                                    <input type="text" class="form-control subcategory-name"
                                        id="subcategory_name_0" placeholder="Enter subcategory">
                                </div>
                            </div>
                            <span class="error_subcategory_id text-danger"></span>
                        </div>
                    </div>
                    <!-- </div> -->
                    <!-- <div class="col-12"> -->
                    <div class="col-lg-12">
                        <div class="form-group">
                            <label for="category_image">Category Image</label>
                            <div class="image-upload">
                                <input type="file" name="image" id="image" class="form-control" accept="image/*">
                                <div class="image-uploads">
                                    <img src="{{ env('ImagePath').'admin/assets/img/icons/upload.svg' }}" alt="Upload Icon">
                                    <h4>Drag and drop a file to upload</h4>
                                </div>
                            </div>
                            <div class="image-preview" style="margin-top: 10px;"></div>
                            <span class="error_image text-danger"></span>
                        </div>
                        <!-- </div> -->
                    </div>

                    <div class="col-lg-12">
                        <button type="submit" class="btn btn-submit submit me-2">Submit</button>
                        <a href="{{route('category.list')}}" class="btn btn-cancel">Cancel</a></br>
                        <span class="success_submit text-danger"></span>
                    </div>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
@push('js')
<script>
    document.getElementById("image").addEventListener("change", function(event) {
        var file = event.target.files[0]; // Get the selected file
        var previewDiv = document.querySelector(".image-preview"); // Select the preview div
        
        if (file) {
            var reader = new FileReader(); // Create a FileReader to read the file
            reader.onload = function(e) {
                previewDiv.innerHTML = `<img src="${e.target.result}" alt="Preview" style="max-width: 100px; max-height: 100px; border-radius: 5px; box-shadow: 2px 2px 10px rgba(0,0,0,0.1);">`;
            };
            reader.readAsDataURL(file); // Read file as data URL
        } else {
            previewDiv.innerHTML = ""; // Clear preview if no file is selected
        }
    });
    $(document).ready(function() {
        const selectedSubAdminId = localStorage.getItem("selectedSubAdminId");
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

        $(document).on('click', '.submit', function(e) {
            e.preventDefault();
            if ($categorySubmitBtn.prop('disabled')) {
                return;
            }
            var authToken = localStorage.getItem("authToken");
            let formData = new FormData($('#categoryForm')[0]);
            const subcategories = $('#subcategoryRows .subcategory-name')
                .map(function() {
                    return $(this).val().trim();
                })
                .get()
                .filter(Boolean);
            formData.append('subcategories', JSON.stringify(subcategories));
            if (selectedSubAdminId) {
                formData.append("sub_admin_id", selectedSubAdminId);
            }
            $('.error_name').text('');

            $.ajax({
                url: "/api/addcategory", // Update this with your actual route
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
                    if (response.status) {
                        Swal.fire({
                            title: "Success!",
                            text: "Category added successfully!",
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

                // error: function(xhr) {
                //     if (xhr.status === 422) {
                //         let errors = xhr.responseJSON.errors;
                //         $.each(errors, function(key, value) {
                //             $('.error_' + key).text(value[0]);
                //         });
                //     }
                // }
                error: function(xhr) {
                    if (xhr.status === 422) {
                        let errors = xhr.responseJSON.errors;
                        // Clear all error texts first
                        $('.error_name, .error_image').text('');

                        $.each(errors, function(key, value) {
                            // For image array errors like images.0, images.1 etc, map them to 'images'
                            let errorKey = key.split('.')[0]; // Take 'images' from 'images.0'

                            // Append errors if multiple messages for same field
                            let errorMsg = value.join(' ');

                            $('.error_' + errorKey).text(errorMsg);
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
                $('.error_subcategory_id')
                    .text('Please fill the current subcategory before adding another.');
                $('#subcategoryRows .subcategory-row').last()
                    .find('.subcategory-name').trigger('focus');
                return;
            }

            $('.error_subcategory_id').text('');
            const rowIndex = $('#subcategoryRows .subcategory-row').length;
            $('#subcategoryRows').append(
                `<div class="subcategory-row mb-2 d-flex gap-2">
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
                $('.error_subcategory_id').text('');
            }
        });
    });
</script>
@endpush
