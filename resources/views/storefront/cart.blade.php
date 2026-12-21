@extends('storefront.layout')
@section('title', 'Cart — ' . $setting->name)

@section('content')
<div class="os-wrap">
    <a class="os-back" href="{{ route('storefront.index', $slug) }}">← Continue shopping</a>
    <div class="os-layout">
        <div class="os-card-box">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
                <h2 style="margin:0;font-size:18px;">Order Summary</h2>
                <span class="os-muted" id="osItemLabel">0 items</span>
            </div>
            <div id="osCartList"></div>
        </div>
        <div>
            <div class="os-card-box os-form" style="margin-bottom:12px;">
                <h2 style="margin:0 0 12px;font-size:18px;">Delivery Address</h2>
                <input type="text" id="osName" placeholder="Your name" maxlength="191">
                <input type="tel" id="osPhone" placeholder="Mobile number" maxlength="15" inputmode="numeric">
                <textarea id="osAddress" rows="3" placeholder="Delivery address" maxlength="1000"></textarea>
            </div>
            <div class="os-card-box">
                <h2 style="margin:0 0 12px;font-size:18px;">Price Details</h2>
                <div style="display:flex;justify-content:space-between;margin:6px 0;"><span class="os-muted">Sub Total</span><span id="osSub">₹0.00</span></div>
                <div style="display:flex;justify-content:space-between;margin:6px 0;"><span class="os-muted">Discounts</span><span>- ₹0.00</span></div>
                <hr style="border:0;border-top:1px solid #e5e7eb;margin:10px 0;">
                <div style="display:flex;justify-content:space-between;font-weight:800;margin-bottom:14px;"><span>To Pay</span><span id="osPay">₹0.00</span></div>
                <button type="button" class="os-place" id="osPlace">Place Order</button>
                <div class="os-cod">COD ( Cash On Delivery )</div>
                <div id="osErr" style="color:#dc2626;font-size:13px;margin-top:8px;"></div>
            </div>
        </div>
    </div>
</div>
<script>
(function () {
    const slug = @json($slug);
    const currency = @json($currency);
    const position = @json($currencyPosition);
    const placeUrl = @json(route('storefront.place', $slug));
    const csrf = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    const key = 'os_cart_' + slug;

    function money(n) {
        const v = (Number(n) || 0).toFixed(2);
        return position === 'right' ? v + currency : currency + v;
    }
    function cart() {
        try { return JSON.parse(localStorage.getItem(key) || '{}') || {}; } catch (e) { return {}; }
    }
    function save(data) { localStorage.setItem(key, JSON.stringify(data)); render(); }

    function render() {
        const data = cart();
        const rows = Object.values(data);
        const list = document.getElementById('osCartList');
        let total = 0, count = 0;
        if (!rows.length) {
            list.innerHTML = '<p class="os-muted">Your cart is empty.</p>';
        } else {
            list.innerHTML = rows.map(function (row) {
                const line = (Number(row.price) || 0) * (Number(row.qty) || 0);
                total += line; count += Number(row.qty) || 0;
                return '<div style="display:flex;gap:12px;align-items:center;padding:10px 0;border-bottom:1px solid #f3f4f6;" data-id="'+row.id+'">'+
                    '<div style="width:54px;height:54px;background:#f3f4f6;border-radius:8px;overflow:hidden;flex-shrink:0;">'+(row.image ? '<img src="'+row.image+'" style="width:100%;height:100%;object-fit:cover;">' : '')+'</div>'+
                    '<div style="flex:1;min-width:0;"><div style="font-weight:700;">'+escapeHtml(row.name)+'</div><div style="color:#2563eb;font-weight:700;margin-top:4px;">'+money(row.price)+'</div><button type="button" class="os-remove" data-act="remove">Remove</button></div>'+
                    '<div class="os-qty"><button type="button" data-act="dec">−</button><span>'+row.qty+'</span><button type="button" data-act="inc">+</button></div></div>';
            }).join('');
        }
        document.getElementById('osItemLabel').textContent = count + (count === 1 ? ' item' : ' items');
        document.getElementById('osSub').textContent = money(total);
        document.getElementById('osPay').textContent = money(total);
    }
    function escapeHtml(s) {
        return String(s || '').replace(/[&<>"']/g, function (c) {
            return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]);
        });
    }

    document.getElementById('osCartList').addEventListener('click', function (ev) {
        const row = ev.target.closest('[data-id]');
        const act = ev.target.getAttribute('data-act');
        if (!row || !act) return;
        const data = cart();
        const id = row.getAttribute('data-id');
        if (!data[id]) return;
        if (act === 'inc') data[id].qty += 1;
        if (act === 'dec') data[id].qty = Math.max(0, Number(data[id].qty) - 1);
        if (act === 'remove' || data[id].qty <= 0) delete data[id];
        save(data);
    });

    document.getElementById('osPlace').addEventListener('click', async function () {
        const err = document.getElementById('osErr');
        err.textContent = '';
        const data = cart();
        const items = Object.values(data).map(function (row) { return { id: row.id, qty: row.qty }; });
        if (!items.length) { err.textContent = 'Your cart is empty.'; return; }
        const name = document.getElementById('osName').value.trim();
        const phone = document.getElementById('osPhone').value.trim();
        const address = document.getElementById('osAddress').value.trim();
        if (!name || !phone || !address) { err.textContent = 'Please fill name, mobile and address.'; return; }
        this.disabled = true;
        try {
            const res = await fetch(placeUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body: JSON.stringify({ customer_name: name, customer_phone: phone, customer_address: address, items: items })
            });
            const json = await res.json();
            if (!json.status) { err.textContent = json.message || 'Could not place order.'; this.disabled = false; return; }
            localStorage.removeItem(key);
            window.location.href = json.redirect;
        } catch (e) {
            err.textContent = 'Something went wrong. Please try again.';
            this.disabled = false;
        }
    });

    render();
})();
</script>
@endsection
