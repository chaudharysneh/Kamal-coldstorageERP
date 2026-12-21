@extends('layout.app')

@section('title', 'Import Customers')

@section('content')
<div class="content">
    <div class="page-header">
        <div class="page-title">
            <h4>Import Customers</h4>
            <h6>Upload CSV, XLS, or XLSX files, preview the rows, then import.</h6>
        </div>
        <div class="back-button">
            <a href="{{ route('customer.list') }}" class="btn btn-cancel">
                <i class="fa-solid fa-arrow-left"></i> Back
            </a>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <form id="customerImportForm" action="{{ route('customer.import.upload') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="row">
                    <div class="col-lg-10 col-md-12 col-12">
                        <div class="alert alert-light border mb-3">
                            <strong>File columns:</strong>
                            Name, E-mail, Phone No., Address, TIN
                            <div class="mt-2 mb-0">
                                Receivable Balance and Payable Balance columns are ignored. Opening balances are not imported.
                            </div>
                            <div class="mt-2 mb-0">
                                <strong>Shared customers:</strong>
                                Each customer is stored once and shown in every branch
                                ({{ implode(', ', $branch_labels ?? []) }}).
                                Balance, loyalty points, and other details stay the same everywhere.
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-8 col-md-10 col-12">
                        <div class="form-group">
                            <label>Upload Customer File <span class="text-danger">*</span></label>
                            <div class="image-upload">
                                <input type="file" id="customerImportFile" name="file" accept=".csv,.xls,.xlsx" required>
                                <div class="image-uploads">
                                    <img src="{{ env('ImagePath') . 'admin/assets/img/icons/upload.svg' }}" alt="Upload Icon">
                                    <h4 id="customerImportFileName">Drag and drop a file to upload</h4>
                                </div>
                            </div>
                            <div class="text-danger mt-1" id="customerImportFileError"></div>
                            @if ($errors->any())
                                <div class="text-danger mt-1">{{ $errors->first() }}</div>
                            @endif
                        </div>
                    </div>

                    <div class="col-12">
                        <button type="submit" class="btn btn-submit me-2" id="customerImportSubmit">
                            Preview Import
                        </button>
                        <a href="{{ route('customer.list') }}" class="btn btn-cancel">Cancel</a>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('js')
<script>
$(document).ready(function() {
    @if(session('import_error'))
        Swal.fire({
            icon: 'error',
            title: 'Preview Unavailable',
            text: @json(session('import_error')),
            confirmButtonColor: '#ff9f43'
        });
    @endif

    $('#customerImportFile').on('change', function() {
        const fileName = this.files && this.files.length ? this.files[0].name : 'Drag and drop a file to upload';
        $('#customerImportFileName').text(fileName);
        $('#customerImportFileError').text('');
    });

    $('#customerImportForm').on('submit', function(e) {
        const fileInput = $('#customerImportFile')[0];
        if (!fileInput.files.length) {
            e.preventDefault();
            $('#customerImportFileError').text('Please select a CSV or Excel file.');
            return;
        }

        const $button = $('#customerImportSubmit');
        $button.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Uploading...');
    });
});
</script>
@endpush
