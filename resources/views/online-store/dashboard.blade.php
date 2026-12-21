@extends('layout.app')

@section('title', 'Online Store Dashboard')

@section('content')
<style>
    .page-wrapper > .content {
        padding: 20px 24px !important;
    }
    .os-stat-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
        margin-bottom: 18px;
    }
    @media (min-width: 992px) {
        .os-stat-grid { grid-template-columns: repeat(5, minmax(0, 1fr)); }
    }
    .os-stat {
        background: #fff;
        border: 1px solid #eef0f4;
        border-radius: 12px;
        padding: 14px 16px;
    }
    .os-stat .label { font-size: 12px; color: #667085; font-weight: 600; margin-bottom: 4px; }
    .os-stat .value { font-size: 22px; font-weight: 700; color: #092C4C; line-height: 1.2; }
    #onlineStoreQrWrap {
        padding: 12px;
        background: #fff;
        border: 1px solid #e6eaf0;
        border-radius: 10px;
        display: inline-block;
    }
    .os-recent-table td, .os-recent-table th { font-size: 13px; vertical-align: middle; }
</style>
<div class="content">
<div class="page-header">
    <div class="page-title">
        <h4>Online Store</h4>
        <h6>Dashboard · turn on your store, share the link, and track orders</h6>
    </div>
    <div class="page-btn d-flex flex-wrap gap-2">
        @if (!empty($storeEnabled) && !empty($storeUrl))
            <a class="btn btn-outline-secondary" href="{{ $storeUrl }}" target="_blank" rel="noopener">Open store</a>
        @endif
        <a class="btn btn-submit" href="{{ route('online-store.list') }}">Manage Orders</a>
    </div>
</div>

<div class="os-stat-grid">
    <div class="os-stat">
        <div class="label">New orders</div>
        <div class="value">{{ $stats['new'] }}</div>
    </div>
    <div class="os-stat">
        <div class="label">Converted</div>
        <div class="value">{{ $stats['converted'] }}</div>
    </div>
    <div class="os-stat">
        <div class="label">Cancelled</div>
        <div class="value">{{ $stats['cancelled'] }}</div>
    </div>
    <div class="os-stat">
        <div class="label">Store amount</div>
        <div class="value">₹{{ number_format($stats['revenue'], 2) }}</div>
    </div>
    <div class="os-stat">
        <div class="label">Items listed</div>
        <div class="value">{{ $stats['products'] }}</div>
    </div>
</div>

<div class="card mb-3">
    <div class="card-body">
        <h5 class="mb-3" style="font-weight:700;">Store settings</h5>
        <div class="row">
            <div class="col-lg-12 mb-3">
                <p class="text-muted small mb-0">Turn this on to share a public store link. Customers can search, add items, and place Cash on Delivery orders.</p>
            </div>
            <div class="col-lg-7 col-md-12">
                <div class="row">
                    <div class="col-lg-5 col-sm-6 col-6">
                        <div class="form-group">
                            <label>Online Store</label>
                            <select id="online_store_enabled" name="online_store_enabled" class="form-select">
                                <option value="0" {{ empty($storeEnabled) ? 'selected' : '' }}>Off</option>
                                <option value="1" {{ !empty($storeEnabled) ? 'selected' : '' }}>On</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-lg-7 col-sm-6 col-12">
                        <div class="form-group">
                            <label>Store link name</label>
                            <input type="text" id="online_store_slug" class="form-control" maxlength="80"
                                placeholder="your-store-name" value="{{ $storeSlug }}">
                            <small class="text-muted">Used in the public URL. Letters, numbers and dashes only.</small>
                        </div>
                    </div>
                    @php
                        $tilesDesktop = (int) ($setting->online_store_tiles_desktop ?? 5);
                        $tilesMobile = (int) ($setting->online_store_tiles_mobile ?? 2);
                        $tilesDesktop = max(1, min(5, $tilesDesktop ?: 5));
                        $tilesMobile = max(1, min(5, $tilesMobile ?: 2));
                    @endphp
                    <div class="col-lg-6 col-sm-6 col-6">
                        <div class="form-group">
                            <label>Desktop tiles per row</label>
                            <select id="online_store_tiles_desktop" class="form-select">
                                @for ($i = 1; $i <= 5; $i++)
                                    <option value="{{ $i }}" {{ $tilesDesktop === $i ? 'selected' : '' }}>{{ $i }} product{{ $i > 1 ? 's' : '' }}</option>
                                @endfor
                            </select>
                            <small class="text-muted">How many products in one row on desktop / tablet.</small>
                        </div>
                    </div>
                    <div class="col-lg-6 col-sm-6 col-6">
                        <div class="form-group">
                            <label>Mobile tiles per row</label>
                            <select id="online_store_tiles_mobile" class="form-select">
                                @for ($i = 1; $i <= 5; $i++)
                                    <option value="{{ $i }}" {{ $tilesMobile === $i ? 'selected' : '' }}>{{ $i }} product{{ $i > 1 ? 's' : '' }}</option>
                                @endfor
                            </select>
                            <small class="text-muted">How many products in one row on mobile phones.</small>
                        </div>
                    </div>
                    <div class="col-12" id="onlineStoreShareBox" style="{{ !empty($storeEnabled) && !empty($storeSlug) ? '' : 'display:none;' }}">
                        <div class="form-group mb-0">
                            <label>Share link</label>
                            <div class="input-group">
                                <input type="text" id="online_store_url" class="form-control" readonly value="{{ $storeUrl }}">
                                <button type="button" class="btn btn-outline-secondary" id="copyOnlineStoreUrl">Copy</button>
                                <a class="btn btn-success" id="shareOnlineStoreWa" target="_blank" rel="noopener"
                                    href="{{ !empty($shareText) ? 'https://wa.me/?text=' . rawurlencode($shareText) : '#' }}">WhatsApp</a>
                            </div>
                            <textarea id="online_store_share_text" class="form-control mt-2" rows="5" readonly>{{ $shareText }}</textarea>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-5 col-md-12" id="onlineStoreQrBox" style="{{ !empty($storeEnabled) && !empty($storeUrl) ? '' : 'display:none;' }}">
                <div class="form-group mb-0">
                    <label>Store QR code</label>
                    <p class="text-muted small mb-2">Print or place this QR anywhere. Customers can scan it to open your Online Store.</p>
                    <div class="d-flex flex-wrap align-items-center gap-3">
                        <div id="onlineStoreQrWrap">
                            <canvas id="online_store_qr" width="180" height="180"></canvas>
                        </div>
                        <div>
                            <button type="button" class="btn btn-submit" id="downloadOnlineStoreQr">
                                <i class="fas fa-download me-1"></i> Download QR
                            </button>
                            <div class="text-muted small mt-2">PNG image · high quality for print</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-12 mt-3">
                <a href="javascript:void(0);" class="btn btn-submit me-2" id="saveOnlineStoreSettings">Save Online Store</a>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
            <h5 class="mb-0" style="font-weight:700;">Recent orders</h5>
            <a href="{{ route('online-store.list') }}" class="btn btn-sm btn-outline-secondary">View all</a>
        </div>
        @if ($recentOrders->isEmpty())
            <p class="text-muted mb-0">No online orders yet.</p>
        @else
            <div class="table-responsive">
                <table class="table table-sm os-recent-table mb-0">
                    <thead>
                        <tr>
                            <th>Order</th>
                            <th>Customer</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recentOrders as $order)
                            <tr>
                                <td>{{ $order->order_number }}</td>
                                <td>{{ $order->customer_name }}<br><small class="text-muted">{{ $order->customer_phone }}</small></td>
                                <td>₹{{ number_format((float) $order->total_amount, 2) }}</td>
                                <td><span class="badge bg-secondary">{{ ucfirst($order->status) }}</span></td>
                                <td class="text-end">
                                    <a class="btn btn-sm btn-outline-secondary" href="{{ route('online-store.view', $order->id) }}">View</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
</div>
@endsection

@push('js')
<script src="https://cdn.jsdelivr.net/npm/qrcode/build/qrcode.min.js"></script>
<script>
    $(document).ready(function() {
        const authToken = localStorage.getItem('authToken');
        const selectedSubAdminId = localStorage.getItem('selectedSubAdminId');

        function renderOnlineStoreQr(storeUrl) {
            const canvas = document.getElementById('online_store_qr');
            if (!canvas || !storeUrl) return;
            if (typeof QRCode === 'undefined' || typeof QRCode.toCanvas !== 'function') return;
            QRCode.toCanvas(canvas, storeUrl, {
                width: 180,
                margin: 1,
                errorCorrectionLevel: 'M',
                color: { dark: '#111827', light: '#ffffff' }
            }, function(err) {
                if (err) console.error('Online store QR failed', err);
            });
        }

        function refreshOnlineStoreShareBox(enabled, slug, shareText) {
            const box = $("#onlineStoreShareBox");
            const qrBox = $("#onlineStoreQrBox");
            const urlInput = $("#online_store_url");
            const wa = $("#shareOnlineStoreWa");
            if (!enabled || !slug) {
                box.hide();
                qrBox.hide();
                urlInput.val('');
                $("#online_store_share_text").val('');
                wa.attr('href', '#');
                return;
            }
            const url = window.location.origin + '/store/' + slug;
            urlInput.val(url);
            const text = shareText || [
                'Hello!',
                'Now place orders from your home and get attractive discounts.',
                'Check out my Online Store now.',
                url
            ].join('\n');
            $("#online_store_share_text").val(text);
            wa.attr('href', 'https://wa.me/?text=' + encodeURIComponent(text));
            box.show();
            qrBox.show();
            renderOnlineStoreQr(url);
        }

        refreshOnlineStoreShareBox(
            $("#online_store_enabled").val() === '1',
            $("#online_store_slug").val(),
            $("#online_store_share_text").val()
        );

        $("#online_store_enabled, #online_store_slug").on("change input", function() {
            refreshOnlineStoreShareBox(
                $("#online_store_enabled").val() === '1',
                $("#online_store_slug").val(),
                $("#online_store_share_text").val()
            );
        });

        $("#copyOnlineStoreUrl").on("click", function() {
            const url = $("#online_store_url").val();
            if (!url) return;
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(url);
            } else {
                $("#online_store_url").trigger('select');
                document.execCommand('copy');
            }
            Swal.fire({ title: "Copied", text: "Store link copied.", icon: "success", timer: 1200, showConfirmButton: false });
        });

        $("#downloadOnlineStoreQr").on("click", function() {
            const storeUrl = ($("#online_store_url").val() || '').trim();
            if (!storeUrl) {
                Swal.fire("Error!", "Save Online Store first to generate the QR.", "error");
                return;
            }
            if (typeof QRCode === 'undefined' || typeof QRCode.toDataURL !== 'function') {
                Swal.fire("Error!", "QR library not loaded. Refresh the page and try again.", "error");
                return;
            }
            const slug = ($("#online_store_slug").val() || 'online-store').replace(/[^a-zA-Z0-9_-]+/g, '-');
            QRCode.toDataURL(storeUrl, {
                width: 720,
                margin: 2,
                errorCorrectionLevel: 'M',
                color: { dark: '#111827', light: '#ffffff' }
            }, function(err, dataUrl) {
                if (err || !dataUrl) {
                    Swal.fire("Error!", "Could not generate QR image.", "error");
                    return;
                }
                const link = document.createElement('a');
                link.href = dataUrl;
                link.download = 'online-store-qr-' + slug + '.png';
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
            });
        });

        $("#saveOnlineStoreSettings").on("click", function(e) {
            e.preventDefault();
            const $button = $(this);
            const defaultHtml = $button.html();
            $button.addClass("disabled").attr("aria-disabled", "true").html(
                '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Saving...'
            );
            const data = {
                online_store_enabled: $("#online_store_enabled").val(),
                online_store_slug: $("#online_store_slug").val(),
                online_store_tiles_desktop: $("#online_store_tiles_desktop").val(),
                online_store_tiles_mobile: $("#online_store_tiles_mobile").val(),
            };
            if (selectedSubAdminId) data.selectedSubAdminId = selectedSubAdminId;

            $.ajax({
                url: "{{ route('online-store-settings.update') }}",
                type: "POST",
                headers: {
                    "Authorization": "Bearer " + authToken,
                    "X-CSRF-TOKEN": "{{ csrf_token() }}"
                },
                data: data,
                success: function(response) {
                    if (response.store_url) $("#online_store_url").val(response.store_url);
                    if (response.settings && response.settings.online_store_slug) {
                        $("#online_store_slug").val(response.settings.online_store_slug);
                    }
                    refreshOnlineStoreShareBox(
                        $("#online_store_enabled").val() === '1',
                        $("#online_store_slug").val(),
                        response.share_text || ''
                    );
                    Swal.fire({
                        title: "Success!",
                        text: response.message || "Online Store settings saved.",
                        icon: "success",
                        confirmButtonColor: "#ff9f43",
                    }).then(function() { window.location.reload(); });
                },
                error: function(xhr) {
                    Swal.fire("Error!", (xhr.responseJSON && xhr.responseJSON.message) || "Something went wrong!", "error");
                },
                complete: function() {
                    $button.removeClass("disabled").removeAttr("aria-disabled").html(defaultHtml);
                }
            });
        });
    });
</script>
@endpush
