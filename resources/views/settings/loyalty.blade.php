@extends('layout.app')

@section('title', 'Loyalty Points')

@section('content')
@php
    $row = $loyalty;
    $enabled = (bool) ($row->is_enabled ?? false);
    $earnAmount = (float) ($row->earn_amount ?? 10);
    $minInvoice = $row->min_invoice_amount;
    $expiryEnabled = (bool) ($row->expiry_enabled ?? false);
    $expiryDays = $row->expiry_days;
    $currency = $settings->currency_symbol ?? '₹';
@endphp
<style>
    .loyalty-intro {
        background: #fff;
        border-radius: 12px;
        padding: 48px 24px 40px;
        text-align: center;
        border: 1px solid #eaecf0;
    }
    .loyalty-intro-icon {
        width: 72px;
        height: 72px;
        margin: 0 auto 16px;
        border-radius: 50%;
        background: #eef6ff;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #3b82f6;
        font-size: 30px;
        box-shadow: 0 0 0 8px #f5f9ff;
    }
    .loyalty-intro h3 { font-weight: 700; color: #1f2937; margin-bottom: 6px; font-size: 22px; }
    .loyalty-intro p { color: #6b7280; margin-bottom: 28px; }
    .loyalty-steps {
        display: flex;
        justify-content: center;
        gap: 36px;
        flex-wrap: wrap;
        margin: 8px 0 28px;
    }
    .loyalty-step-dot {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        background: #f3f4f6;
        color: #6b7280;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 8px;
    }
    .loyalty-step-label { font-size: 13px; color: #667085; max-width: 170px; }
    .loyalty-enable {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        padding: 14px 16px;
        border: 1px solid #eaecf0;
        border-radius: 10px;
        background: #fafbfc;
        margin-bottom: 20px;
    }
    .loyalty-field-label { font-weight: 600; color: #344054; margin-bottom: 6px; font-size: 13px; }
    .loyalty-help { font-size: 12px; color: #667085; margin-top: 6px; margin-bottom: 0; }
    .loyalty-conv {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }
    .loyalty-conv .input-group { max-width: 200px; }
    .loyalty-conv .eq {
        background: #f2f4f7;
        border-radius: 8px;
        padding: 8px 14px;
        font-weight: 600;
        color: #475467;
        white-space: nowrap;
    }
    .loyalty-section-title {
        font-size: 16px;
        font-weight: 700;
        color: #1f2937;
        margin-bottom: 16px;
        padding-bottom: 10px;
        border-bottom: 1px solid #eaecf0;
    }
    .loyalty-save {
        background: #ff9f43;
        color: #fff;
        border: 0;
        border-radius: 8px;
        padding: 8px 22px;
        font-weight: 600;
    }
    .loyalty-save:hover { background: #e8892d; color: #fff; }
    .loyalty-setup-btn {
        background: #ff9f43;
        color: #fff;
        border: 0;
        border-radius: 24px;
        padding: 10px 28px;
        font-weight: 700;
    }
    .loyalty-setup-btn:hover { background: #e8892d; color: #fff; }
</style>

<div class="content">
    <div class="page-header">
        <div class="page-title">
            <h4>Loyalty Points</h4>
            <h6>Reward customers on every sale and let them redeem points on the bill</h6>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <div id="loyaltyIntro" class="loyalty-intro" style="{{ $enabled ? 'display:none;' : '' }}">
        <div class="loyalty-intro-icon"><i class="fas fa-thumbs-up"></i></div>
        <h3>Encourage customer loyalty</h3>
        <p>Keep your customers coming back with points on every sale.</p>
        <div class="loyalty-steps">
            <div>
                <div class="loyalty-step-dot">1</div>
                <div class="loyalty-step-label">Setup value for loyalty points</div>
            </div>
            <div>
                <div class="loyalty-step-dot">2</div>
                <div class="loyalty-step-label">Reward customers on every sale</div>
            </div>
            <div>
                <div class="loyalty-step-dot">3</div>
                <div class="loyalty-step-label">Use points as discount on the bill</div>
            </div>
        </div>
        <button type="button" class="btn loyalty-setup-btn" id="loyaltySetupNow">Set Up Now</button>
    </div>

    <form id="loyaltyForm" action="{{ route('setting.loyalty.save') }}" method="POST" style="{{ $enabled ? '' : 'display:none;' }}">
        @csrf
        <div class="card">
            <div class="card-body">
                <div class="loyalty-enable">
                    <div>
                        <div style="font-weight:700;color:#1f2937;">Enable Loyalty Points</div>
                        <div class="loyalty-help">Award and redeem points on sale bills for selected customers.</div>
                    </div>
                    <div class="status-toggle d-flex justify-content-between align-items-center">
                        <input type="checkbox" id="is_enabled" name="is_enabled" class="check" value="1" {{ $enabled ? 'checked' : '' }}>
                        <label for="is_enabled" class="checktoggle">checkbox</label>
                    </div>
                </div>

                <h5 class="loyalty-section-title">Reward Setup</h5>
                <div class="row">
                    <div class="col-lg-7 col-xl-6">
                        <label class="loyalty-field-label">Loyalty Point Conversion <span class="text-danger">*</span></label>
                        <div class="loyalty-conv mb-2">
                            <div class="input-group">
                                <span class="input-group-text">{{ $currency }}</span>
                                <input type="number" step="0.01" min="0.01" class="form-control" name="earn_amount" id="earn_amount" value="{{ $earnAmount }}" required>
                            </div>
                            <span class="eq">= 1 Point</span>
                        </div>
                        <p class="loyalty-help">Award 1 loyalty point for every {{ $currency }}<span id="earnHelpAmt">{{ number_format($earnAmount, 0) }}</span> spent. When redeeming on a bill, 1 point always equals {{ $currency }}1.</p>

                        <label class="loyalty-field-label mt-3">Minimum Value of Invoice for Earning Points</label>
                        <input type="number" step="0.01" min="0" class="form-control" name="min_invoice_amount" id="min_invoice_amount" value="{{ $minInvoice }}" placeholder="Enter Amount">
                        <p class="loyalty-help">Customers must spend this amount on a bill to earn points. Leave empty for no minimum.</p>

                        <div class="form-check mt-3">
                            <input class="form-check-input" type="checkbox" name="expiry_enabled" id="expiry_enabled" value="1" {{ $expiryEnabled ? 'checked' : '' }}>
                            <label class="form-check-label loyalty-field-label mb-0" for="expiry_enabled">Set Point Expiry</label>
                        </div>
                        <div id="expiryDaysWrap" class="mt-2" style="{{ $expiryEnabled ? '' : 'display:none;' }}">
                            <input type="number" min="1" max="3650" class="form-control" name="expiry_days" id="expiry_days" value="{{ $expiryDays }}" placeholder="Expiry in days">
                        </div>
                    </div>
                </div>

                <div class="text-end mt-4">
                    <button type="submit" class="btn loyalty-save"><i class="fas fa-check me-1"></i> Save</button>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection

@push('js')
<script>
    (function() {
        const intro = document.getElementById('loyaltyIntro');
        const form = document.getElementById('loyaltyForm');
        document.getElementById('loyaltySetupNow')?.addEventListener('click', function() {
            intro.style.display = 'none';
            form.style.display = '';
            document.getElementById('is_enabled').checked = false;
        });
        document.getElementById('expiry_enabled')?.addEventListener('change', function() {
            document.getElementById('expiryDaysWrap').style.display = this.checked ? '' : 'none';
        });
        document.getElementById('earn_amount')?.addEventListener('input', function() {
            const n = parseFloat(this.value);
            document.getElementById('earnHelpAmt').textContent = Number.isFinite(n) ? n : '10';
        });
    })();
</script>
@endpush
