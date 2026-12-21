<style>
    .rate-actions { display:flex; flex-wrap:wrap; align-items:center; gap:4px; margin-top:4px; }
    .text-center .rate-actions { justify-content:center; }
    .rate-actions .btn {
        font-size:12px; line-height:1.4; padding:2px 6px; border-radius:5px;
        font-weight:600; white-space:nowrap; text-decoration:none;
    }
    .rate-actions .second-rate-edit { color:#914500; background:#fff5e9; border:1px solid #ffc88d; }
    .second-rate-edit { transition: all 0.15s ease; }
    .second-rate-edit:hover, .second-rate-edit:focus-visible {
        background: #ff9f43 !important; color: #fff !important; border-color: #ff9f43 !important;
    }
    .second-rate-edit:active { transform: scale(0.96); }
    #secondRateModal.show { backdrop-filter: blur(4px); background: rgba(15, 23, 42, 0.35); }
    .rate-actions .second-rate-edit:hover, .rate-actions .second-rate-edit:focus-visible,
    #generateSecondRate, #saveSecondRate { color:#1b2850; background:#ff9f43; border-color:#ff9f43; }
    .rate-actions .second-rate-print { color:#1b2850; background:#f5f7fb; border:1px solid #d5dce8; }
    .rate-actions .second-rate-print:hover, #generateSecondRate:hover, #saveSecondRate:hover {
        color:white; background:#1b2850; border-color:#1b2850;
    }
</style>
@if (!$quick)
<div class="modal fade" id="secondRateModal" tabindex="-1" aria-labelledby="secondRateTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" id="secondRateForm">
            <div class="modal-header">
                <h5 class="modal-title" id="secondRateTitle">Rate 2</h5>
                <button type="button" data-bs-dismiss="modal" aria-label="Close" style="width:32px;height:32px;border-radius:50%;border:0;background:#ef4444;color:#fff;font-size:18px;font-weight:700;line-height:1;display:inline-flex;align-items:center;justify-content:center;cursor:pointer;">&times;</button>
            </div>
            <div class="modal-body">
                <p id="secondRateProduct" class="text-muted"></p>
                <div class="row g-3">
                    <div class="col-6">
                        <label for="quDetailsRate2Price" class="form-label">Rate 2 price</label>
                        <input id="quDetailsRate2Price" class="form-control" type="number" min="0" step="0.01" required>
                    </div>
                    <div class="col-6">
                        <label for="quDetailsRate2PurchasePrice" class="form-label">Rate 2 Purchase Price</label>
                        <input id="quDetailsRate2PurchasePrice" class="form-control" type="number" min="0" step="0.01" placeholder="Optional">
                    </div>
                    <div class="col-6">
                        <label for="quDetailsRate2Mrp" class="form-label">Rate 2 MRP</label>
                        <input id="quDetailsRate2Mrp" class="form-control" type="number" min="0" step="0.01" placeholder="Optional">
                    </div>
                    <div class="col-6">
                        <label for="quDetailsRate2Qty" class="form-label">Rate 2 Qty</label>
                        <input id="quDetailsRate2Qty" class="form-control" type="number" min="0" step="0.01" placeholder="0">
                    </div>
@endif
                    <div class="{{ $quick ? 'col-md-4' : 'col-12' }}">
                        <label for="secondRateCode" class="form-label mb-1">Rate 2 barcode</label>
                        <div class="input-group input-group-sm">
                            <input id="secondRateCode" class="form-control" readonly placeholder="Optional">
                            <button type="button" id="generateSecondRate" class="btn btn-outline-primary">Generate</button>
                        </div>
                        <small class="text-danger" role="alert" id="secondRateError"></small>
                    </div>
@if (!$quick)
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary" id="saveSecondRate">Save Rate 2</button>
            </div>
        </form>
    </div>
</div>
@endif

@push('js')
<script>
window.productRate2 = (function ($) {
    const quick = @json($quick);
    const editable = {{ app('hasPermission')(1, 'edit') ? 'true' : 'false' }};
    const headers = { Authorization: 'Bearer ' + localStorage.getItem('authToken'), Accept: 'application/json' };
    const save = $(quick ? '#quDetailsSaveBtn' : '#saveSecondRate');
    const generate = $('#generateSecondRate');
    const error = $('#secondRateError');
    let current, generated, version = 0;

    function find(product) {
        let rates = product.selling_prices || [];
        if (typeof rates === 'string') {
            try { rates = JSON.parse(rates); } catch (_) { rates = []; }
        }
        if (!Array.isArray(rates)) rates = [];
        return rates.find(r => /^rate\s*2$/i.test(r?.name?.trim()))
            || rates.find(r => r?.name && !/wholesale|^rate\s*1$/i.test(r.name.trim()))
            || { name: 'Rate 2' };
    }

    function summary(product) {
        if (product.item_type === 'variant' || Number(product.isDeleted)) return '';
        const rate = find(product);
        const hasPrice = rate.price != null && rate.price !== '';
        const label = hasPrice ? 'Rate 2 · ' + Number(rate.price).toFixed(2) : '+ Rate 2';
        const code = /^\d{5}$/.test(rate.barcode) ? rate.barcode : '';
        const id = Number(product.id);
        const action = editable
            ? `<button type="button" class="btn second-rate-edit" data-id="${id}">${label}</button>`
            : hasPrice ? label : '';
        const print = code ? `<button type="button" class="btn btn-sm btn-outline-secondary px-1 py-0 second-rate-print" data-id="${id}" data-code="${code}" title="Print Rate 2 barcode"><i class="fas fa-print me-1"></i>${code}</button>` : '';
        return action || print ? `<div class="rate-actions">${action}${print}</div>` : '';
    }

    function reset() {
        version++;
        current = generated = null;
        error.text('');
        $('#secondRateCode').val('');
        generate.show().prop('disabled', true);
        save.prop('disabled', true);
    }

    function fill(product, barcodes) {
        reset();
        current = product;
        const rate = find(product);
        $('#secondRateProduct').text(product.name + ' · Rate 1 ' + Number(product.price).toFixed(2));
        $('#quDetailsRate2Price').val(rate.price ?? '').data('rate2-name', rate.name);
        $('#quDetailsRate2PurchasePrice').val(rate.purchase_price ?? '');
        $('#quDetailsRate2Mrp').val(rate.mrp ?? '');
        $('#quDetailsRate2Qty').val(rate.qty ?? '');
        $('#secondRateCode').val(rate.barcode || '');
        generate.toggle(!rate.barcode).prop('disabled', false);
        generate.data('codes', String(barcodes ?? product.barcode ?? '').split(',').map(s => s.trim()).filter(Boolean));
        save.prop('disabled', false);
    }

    generate.on('click', async function () {
        const price = $('#quDetailsRate2Price')[0];
        if (!price.value || !price.checkValidity()) {
            error.text('Enter a valid Rate 2 price first.');
            price.focus();
            return;
        }
        const token = version;
        const exclude = generate.data('codes');
        const count = exclude.length ? 1 : 2;
        error.text('');
        generate.add(save).prop('disabled', true);
        try {
            const response = await $.ajax({ url: '/api/products/generate-barcodes', method: 'POST', headers, data: { count, exclude } });
            if (version !== token) return;
            const codes = response.barcodes || [];
            if (codes.length !== count) throw new Error();
            generated = { rate2_barcode: codes[count - 1] };
            if (count === 2) generated.rate2_primary_barcode = codes[0];
            $('#secondRateCode').val(generated.rate2_barcode);
        } catch (_) {
            if (version === token) error.text('Could not generate a barcode. Try again.');
        } finally {
            if (version === token) generate.add(save).prop('disabled', false);
        }
    });

    $(document).on('click', '.second-rate-edit', async function (event) {
        event.stopPropagation();
        if (quick) {
            $(this).closest('tr').find('.qu-more-btn').trigger('click');
            return;
        }
        reset();
        const token = version;
        const id = this.dataset.id;
        try {
            const result = await $.ajax({ url: '/api/product-view/' + id, headers });
            if (token !== version) return;
            fill(result.product);
            bootstrap.Modal.getOrCreateInstance(document.getElementById('secondRateModal')).show();
        } catch (_) {
            alert('Could not load the product.');
        }
    });

    $('#secondRateForm').on('submit', async function (event) {
        event.preventDefault();
        if (!current || save.prop('disabled')) return;
        const token = version;
        save.add(generate).prop('disabled', true);
        try {
            const data = {
                product_id: current.id,
                rate2_price: $('#quDetailsRate2Price').val(),
                rate2_purchase_price: $('#quDetailsRate2PurchasePrice').val(),
                rate2_mrp: $('#quDetailsRate2Mrp').val(),
                rate2_qty: $('#quDetailsRate2Qty').val(),
                rate2_name: find(current).name, ...generated
            };
            const response = await $.ajax({ url: '/api/quick-update-product', method: 'POST', headers, data });
            if (token !== version) return;
            if (!response.status) throw new Error();
            bootstrap.Modal.getInstance(document.getElementById('secondRateModal')).hide();
            $(document).trigger('product-rate-saved', [response.data]);
        } catch (xhr) {
            if (token === version) error.text(xhr.responseJSON?.message || 'Could not save Rate 2.');
        } finally {
            if (token === version) save.add(generate).prop('disabled', false);
        }
    });

    $(document).on('click', '.second-rate-print', async function (event) {
        event.stopPropagation();
        const { id, code } = this.dataset;
        const tab = window.open('', '_blank');
        if (!tab) return alert('Allow pop-ups to open the barcode PDF.');
        try {
            const result = await $.ajax({ url: '/api/product-barcode-pdf/' + id, headers, data: { barcode: code, copies: 1, mobile: 1 } });
            if (!result.file_url) throw new Error();
            tab.location.replace(result.file_url);
        } catch (_) {
            tab.close();
            alert('Could not open the barcode PDF.');
        }
    });
    return { summary, fill, reset, generated: () => generated };
})(jQuery);
</script>
@endpush
