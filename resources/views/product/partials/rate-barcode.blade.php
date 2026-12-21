// Registered in the same scope as the main barcode list.
$('#sellingRatesList').on('click', '.generate-rate-code', function () {
    const button = $(this);
    const row = button.closest('.selling-rate-row');
    const error = row.find('.rate-code-error').text('');
    if (!row.find('.selling-rate-price').val()) {
        error.text('Enter the selling rate first.');
        return;
    }
    button.prop('disabled', true);
    $.ajax({
        url: '/api/products/generate-barcodes',
        type: 'POST',
        headers: { Authorization: 'Bearer ' + localStorage.getItem('authToken') },
        data: { count: mainBarcodes.length ? 1 : 2, exclude: mainBarcodes }
    }).done(function (response) {
        if (!row[0].isConnected) return;
        const codes = (response.barcodes || []).map(String).filter(code => !mainBarcodes.includes(code));
        if (codes.length < (mainBarcodes.length ? 1 : 2)) {
            error.text('Could not generate a unique barcode. Try again.');
            return;
        }
        if (!mainBarcodes.length) mainBarcodes.push(codes.shift());
        const code = codes.shift();
        mainBarcodes.push(code);
        row.find('.rate-barcode').val(code);
        row.find('.selling-rate-price').prop('required', true);
        button.hide();
        renderMainChips();
    }).fail(function () {
        error.text('Could not generate a barcode. Try again.');
    }).always(function () {
        button.prop('disabled', false);
    });
});

$('#sellingRatesList').on('click', '.remove-selling-rate', function () {
    const code = $(this).closest('.selling-rate-row').find('.rate-barcode').val();
    if (code) {
        mainBarcodes = mainBarcodes.filter(value => value !== code);
        renderMainChips();
    }
});

$('#barcode_tags_container').on('click', '.remove-chip', function () {
    const code = this.dataset.barcode;
    $('.rate-barcode').filter(function () { return this.value === code; }).each(function () {
        $(this).val('');
        const row = $(this).closest('.selling-rate-row');
        row.find('.generate-rate-code').show();
        row.find('.selling-rate-price').prop('required', false);
    });
});
