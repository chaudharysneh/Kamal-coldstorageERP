<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Cold storage | {{ $order->order_number ?? 'Scan QR' }}</title>
<style>
*{box-sizing:border-box}body{margin:0;background:#f4f6fa;color:#192743;font:15px/1.45 system-ui,sans-serif}
main{max-width:980px;margin:auto;padding:22px 16px}header,.row,form,.controls{display:flex;gap:12px;align-items:center;flex-wrap:wrap}
header{justify-content:space-between}h1,h2,p{margin:4px 0}h1{font-size:25px}h2{font-size:19px}
a{color:#284572}button,input,.btn{font:inherit;border:1px solid #ccd4df;background:white;padding:10px 14px;border-radius:8px;color:inherit}
button,.btn{cursor:pointer;text-decoration:none;font-weight:600}button:disabled{opacity:.45;cursor:default}
.primary{background:#192743;color:white;border-color:#192743}.accent{background:#ffac54;border-color:#ffac54;color:#241800}
section{background:white;border:1px solid #dce2ec;border-radius:14px;padding:18px;margin:16px 0}
section.active{border-color:#ed922f;box-shadow:0 0 0 2px #ffdfbd}
.muted,small{color:#53647a}.badge{background:#def5e9;color:#156147;border-radius:20px;padding:5px 11px;font-weight:600}
.sales-back{display:inline-flex;align-items:center;gap:8px}
.sales-back:hover{background:#30456e;border-color:#30456e}
.sales-back:focus-visible{outline:3px solid #e68022;outline-offset:3px}
.scan-actions{display:flex;align-items:center;flex-wrap:wrap;gap:8px}
#start{background:#192743;color:#fff;border-color:#192743;min-height:44px}
#start:hover{background:#30456e}
#scan-count{background:#def5e9;color:#095a40;border-radius:9px;padding:9px 11px;font-weight:700;font-variant-numeric:tabular-nums;white-space:nowrap}
@media(max-width:600px){.scan-actions{flex-basis:100%}#start,#scan-count{font-size:14px;padding:10px}}
#scan{flex:1;min-width:165px}#message{color:#a03c07;font-weight:600}
.camera-view{position:relative;max-width:360px;margin:10px auto;border-radius:12px;overflow:hidden}
#camera video{display:block}
#camera #qr-shaded-region{display:none!important}
.scan-frame{position:absolute;inset:0;margin:auto;width:var(--frame-size,0px);height:var(--frame-size,0px);
    pointer-events:none;color:#b2a2ff;box-shadow:0 0 0 600px #08133266;border-radius:12px;z-index:2}
.scan-frame i{position:absolute;width:18%;height:18%;border:solid currentColor;border-width:4px 0 0 4px;
    border-radius:12px 0 0;filter:drop-shadow(0 1px 2px #21134c)}
.scan-frame i:nth-child(1){top:0;left:0}
.scan-frame i:nth-child(2){top:0;right:0;transform:rotate(90deg)}
.scan-frame i:nth-child(3){bottom:0;right:0;transform:rotate(180deg)}
.scan-frame i:nth-child(4){bottom:0;left:0;transform:rotate(270deg)}
.scan-frame::after{content:"";position:absolute;left:3%;right:3%;height:2px;border-radius:2px;
    background:#e4ddff;box-shadow:0 0 3px 1px #7142ff,0 0 10px 3px #673cff99;
    top:5%;animation:scan-line 1.4s ease-in-out infinite alternate}
@keyframes scan-line{from{transform:translateY(0)}to{transform:translateY(calc(var(--frame-size) * .9 - 2px))}}
.scan-frame.paused::after{display:none}
@media(prefers-reduced-motion:reduce){.scan-frame::after{animation-duration:3s}}
.metrics{display:grid;grid-template-columns:repeat(3,1fr);background:#f3f6fa;margin:14px 0;border-radius:10px}
.metrics div{padding:12px}.metrics b{display:block;font-size:22px}.metrics div:last-child{color:#087454}
.controls{margin:16px 0}.qty{width:100px}details{border-top:1px solid #e1e6ee;padding-top:12px;overflow:auto}
.qty:disabled{background:#edf0f5;color:#46536a;opacity:1;cursor:not-allowed}
summary{cursor:pointer;font-weight:600}table{width:100%;text-align:left;border-collapse:collapse;font-size:14px;white-space:nowrap}
td,th{padding:10px;border-bottom:1px solid #eee}.grow{flex:1;min-width:160px}
#labels{display:none} @page{size:A4 portrait;margin:8mm}
@media screen {
    body{color:#1b2850;background:#f7f8fb;font-size:14px}
    main{padding:18px}
    .embedded .sales-back,.embedded header:has(.empty-order),.embedded #scanner h2{display:none}
    .embedded main{padding-top:14px}
    #scanner{border-top:3px solid #ff9f43;margin-top:10px}
    #scanner form{margin-top:12px;gap:10px}
    #scanner form>button,.accent{background:#ff9f43;border-color:#ff9f43;color:#26190d}
    #scanner form>button:hover,.accent:hover{background:#ffb467}
    #scan:focus{outline:3px solid #ff9f4330;border-color:#ed922f}
    #scan-count{color:#874100;background:#fff2df;border:1px solid #ffd29e}
    #message:empty{display:none}
    .primary,#start{background:#1b2850;border-color:#1b2850}
    .metrics{border:1px solid #e3e7ef}
    @media(max-width:600px){main{padding:10px}section{padding:12px}.metrics div{padding:9px 5px}h1{font-size:20px}}
}
@media print{
main{display:none}body{background:white;color:black}#labels{display:block}
.sheet{display:grid;grid-template-columns:repeat(3,64mm);grid-auto-rows:46mm;break-after:page}
.sheet:last-child{break-after:auto}
.label{border:.2mm dashed #999;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;padding:1mm 2mm;break-inside:avoid;font:8.5pt/1.12 Arial,sans-serif;overflow-wrap:anywhere}
.label b{font-size:9.5pt;max-width:100%}
.label img{width:26mm;height:26mm;padding:3mm;flex:none}
.label span{margin:.5mm 0}
}
#review{width:min(420px,94vw);max-height:92dvh;padding:0;border:0;border-radius:14px;color:#192743;box-shadow:0 18px 60px #10193640}
#review::backdrop{background:#10193680}
#review h2{background:#192743;color:white;border-left:5px solid #ffac54;padding:15px 20px;font-size:18px;margin:0}
#review form{display:block;padding:18px 20px}
#review dl{margin:0 0 12px}
#review dl div{display:flex;justify-content:space-between;gap:12px;padding:9px 0;border-bottom:1px solid #e5eaf0}
#review dt{color:#53647a;flex-shrink:0}
#review dd{margin:0;font-weight:600;text-align:right;overflow-wrap:anywhere}
#review .charge{background:#fff3df;padding:12px;border-radius:8px;margin-top:10px;color:#914500}
#review .charge dt{color:inherit}
#review .row{justify-content:flex-end;margin-top:18px}
#review p{overflow-wrap:anywhere}
</style>
</head>
<body>
<script>if (window.self !== window.top) document.body.classList.add('embedded');</script>
<main>
<header><div>
<h1 class="{{ isset($order) ? '' : 'empty-order' }}">{{ $order->user->name ?? (isset($order) ? 'Walk-in customer' : 'Scan storage QR') }}</h1>
@isset($order)<p class="muted">Order {{ $order->order_number }} &middot; {{ $order->created_at->format('d M Y') }}</p>@endisset
</div>
<div class="row">
<a class="btn primary sales-back" href="{{ route('sales.list') }}"><span aria-hidden="true">&larr;</span> All Sales &amp; Bills</a>
@isset($order)
@php
    $orderRemaining = array_sum(array_column($batches, 'remaining'));
    $orderTotal = array_sum(array_column($batches, 'total'));
@endphp
<span class="badge">{{ $orderRemaining <= 0 ? 'Completed' : ($orderRemaining < $orderTotal ? 'Partially Delivered' : 'Active') }}</span>
<a class="btn" target="_blank" rel="noopener" href="{{ route('sales.invoice.pdf', $order->id) }}">Original invoice PDF</a>
<button id="printAll"  class="accent">Print QR labels</button>@endisset
</div>
</header>
@if(app('hasPermission')(2, 'edit'))
<section id="scanner">
<h2>Scan QR / Outward</h2>
<p class="muted">Each scan adds one bag. Check the count before handing over stock.</p>
<form id="reader"><input id="scan" placeholder="Scan or paste label code" autocomplete="off" aria-label="Storage QR code">
{{-- <button>Add scan</button> --}}
<div class="scan-actions">
    <button type="button" id="start">Camera</button>
    <output id="scan-count" aria-live="polite" aria-atomic="true">Scanned: 0</output>
</div></form>
<div class="camera-view">
    <div id="camera"></div>
    <div class="scan-frame" hidden aria-hidden="true"><i></i><i></i><i></i><i></i></div>
</div>
<p role="status" id="message"></p>
<audio id="scan-beep" preload="auto" playsinline src="data:audio/wav;base64,{{ base64_encode(file_get_contents(public_path('rental-scan-beep.wav'))) }}"></audio>
<small id="sound-warning" role="status" hidden>Scan sound unavailable. Allow sound for this site.</small>
</section>
@endif
@foreach($batches ?? [] as $batch)
@php
    $period = collect([$batch['start'], $batch['end']])->filter()->map(fn($d) => \Carbon\Carbon::parse($d)->format('d/m/Y'))->implode(' - ');
    $left = $batch['remaining'];
@endphp
<section class="batch" data-name="{{ $batch['name'] }}" id="product-{{ $batch['id'] }}" data-product="{{ $batch['id'] }}" data-code="{{ $batch['code'] }}" data-used="{{ json_encode($batch['used']) }}" data-left="{{ $left }}" data-total="{{ $batch['total'] }}">
<div class="metrics"><div>Inward<b>{{ $batch['total'] }}</b></div><div>Outward<b>{{ $batch['total'] - $left }}</b></div><div>Remaining<b>{{ $left }}</b></div></div>
@if($left && app('hasPermission')(2, 'edit'))
<div class="controls"><label>Outward qty <input class="qty" disabled type="number" min="0" max="{{ $left }}" step="1" value="0"></label>
<button class="clear">Clear</button>
<label>Outward date &amp; time (IST) <input class="outward-at" type="datetime-local" required value="{{ now('Asia/Kolkata')->format('Y-m-d\TH:i') }}"></label>
<button class="confirm primary">Confirm Outward</button><span class="after"></span></div>
@endif
<details open @if($loop->first) id="history" @endif><summary>View History</summary>
<table><thead><tr><th>Date &amp; time</th><th>Movement</th><th>Qty</th><th>Balance</th><th>Staff</th><th>Outward invoice</th></tr></thead><tbody>
<tr><td>{{ $order->created_at->format('d M Y, h:i A') }}</td><td>Inward</td><td>+{{ $batch['total'] }}</td><td>{{ $batch['total'] }}</td><td>{{ $order->creator->name ?? 'Staff #'.$order->created_by }}</td><td>&mdash;</td></tr>
@foreach($batch['history'] as [$at, $qty, $balance, $staff, $invoice])
<tr><td>{{ $at->format('d M Y, h:i A') }}</td><td>Outward</td><td>-{{ $qty }}</td><td>{{ $balance }}</td><td>{{ $staff }}</td><td>
@if($invoice)
<a target="_blank" rel="noopener" href="{{ route('sales.invoice.pdf', $invoice->id) }}">{{ $invoice->order_number }} &middot; &#8377;{{ number_format($invoice->total_amount, 2) }} PDF</a>
@else &mdash; @endif
</td></tr>
@endforeach
</tbody></table></details>
<template><div class="label">
    <span>Order No. {{ $order->order_number }}</span>
    <b>{{ $order->user->name ?? 'Walk-in customer' }}</b>
    <img alt="QR">
    <b>{{ $batch['name'] }} ({{ $batch['total'] }})</b>
    <span>{{ $period }}</span>
</div></template>
</section>
@endforeach
</main><div id="labels"></div>
<dialog id="review" aria-labelledby="review-title" aria-describedby="review-note">
    <h2 id="review-title"></h2>
    <form method="dialog">
        <dl></dl>
        <p class="muted" id="review-note"></p>
        <label hidden>First label <input type="number" min="1" step="1"></label>
        <div class="row">
            <button value="cancel" formnovalidate autofocus>Cancel</button>
            <button value="accept" class="primary"></button>
        </div>
    </form>
</dialog>
<script>
function showReview(title, note, action, fields = [], maxLabel = 0) {
    const dialog = document.querySelector('#review');
    if (dialog.open) return Promise.resolve(false);
    dialog.querySelector('h2').textContent = title;
    dialog.querySelector('p').textContent = note;
    const list = dialog.querySelector('dl');
    list.replaceChildren();
    for (const [label, value, style] of fields) {
        const row = document.createElement('div');
        row.className = style || '';
        const key = document.createElement('dt'), detail = document.createElement('dd');
        key.textContent = label;
        detail.textContent = value;
        row.append(key, detail);
        list.append(row);
    }
    const input = dialog.querySelector('input');
    input.parentElement.hidden = input.disabled = !maxLabel;
    input.required = !!maxLabel;
    input.max = maxLabel;
    input.value = 1;
    dialog.querySelector('[value="cancel"]').hidden = !action;
    dialog.querySelector('[value="accept"]').textContent = action || 'Close';
    dialog.returnValue = 'cancel';
    return new Promise(resolve => {
        dialog.addEventListener('close', () => resolve(dialog.returnValue === 'accept'
            ? (maxLabel ? input.valueAsNumber : true) : false), {once:true});
        dialog.showModal();
        if (maxLabel) input.focus();
    });
}
let batches = [...document.querySelectorAll('.batch')];
const scan = document.querySelector('#scan'), message = document.querySelector('#message');
const reader = document.querySelector('#reader'), start = document.querySelector('#start');
let orderPath = location.pathname;
let busy = false, camera, paused = false;
let visibleCode = '', lastSeen = 0;
function onCameraRead(code) {
    if (paused || busy) return;
    const now = performance.now();
    const held = code === visibleCode && now - lastSeen < 400;
    visibleCode = code;
    lastSeen = now;
    if (!held) queueScan(code);
}
const scanFrame = document.querySelector('.scan-frame');
if (scanFrame) {
    new ResizeObserver(([entry]) => {
        const {width, height} = entry.contentRect;
        scanFrame.style.setProperty('--frame-size', Math.floor(Math.min(width, height) * 0.78) + 'px');
        scanFrame.hidden = !width || !height;
    }).observe(document.querySelector('#camera'));
}
// Start loading the decoder before the operator opens the camera.
const decoderUrl = 'https://cdnjs.cloudflare.com/ajax/libs/html5-qrcode/2.3.8/html5-qrcode.min.js';
if (start && !window.Html5Qrcode) {
    const preload = document.createElement('link');
    preload.rel = 'preload';
    preload.as = 'script';
    preload.href = decoderUrl;
    document.head.append(preload);
}
// Unlock playback on the camera tap without sounding a scan.
const scanAudio = document.querySelector('#scan-beep');
const soundWarning = document.querySelector('#sound-warning');
function beepOnRead() {
    if (!scanAudio) return;
    soundWarning.hidden = true;
    try {
        scanAudio.muted = false;
        scanAudio.currentTime = 0;
        scanAudio.play()?.catch(error => {
            if (error.name !== 'AbortError') soundWarning.hidden = false;
        });
    } catch {
        soundWarning.hidden = false;
    }
}
let scanQueue = Promise.resolve();
function queueScan(value) {
    if (busy) return;
    // A beep confirms a read. Only the quantity counter confirms a bag was added.
    if (value.trim()) beepOnRead();
    scanQueue = scanQueue.then(() => addScan(value)).catch(() => notice('Unable to read label. Please retry.'));
}
function notice(text) { if (message) message.textContent = text; }
function preview(row) {
    const count = Number(row.querySelector('.qty').value);
    const left = Number(row.dataset.left);
    const valid = Number.isInteger(count) && count > 0 && count <= left;
    row.querySelector('.after').textContent = valid ? 'After outward: ' + (left-count) : count ? 'Enter 1 to ' + left : '';
    row.querySelector('.confirm').disabled = !valid;
    const counter = document.querySelector('#scan-count');
    const current = batches.find(b => Number(b.querySelector('.qty')?.value) > 0);
    const input = current?.querySelector('.qty');
    if (counter) counter.textContent = input?.checkValidity()
        ? 'Scanned: ' + input.value + ' / ' + current.dataset.left
        : 'Scanned: 0';
}
const pending = new Set();
let lastDuplicate = '';
function matchesLabel(row, match) {
    const serial = Number(match[2]);
    return row.dataset.code === match[1] && serial > 0 && serial <= Number(row.dataset.total)
        && String(serial).padStart(2, '0') === match[2];
}
async function addScan(raw) {
    if (busy) return;
    const code = raw.trim();
    const match = /^(CS:\d+:\d+:[a-f0-9-]{36}):(\d{2,10})$/.exec(code);
    if (!match) return notice('Invalid storage label.');
    if (!batches.length) {
        notice('Loading storage order...');
        try {
            const path = '/storage-orders/' + match[1].split(':')[1];
            const response = await fetch(path, {cache:'no-store'});
            if (!response.ok || response.redirected) throw new Error('Order unavailable. Check your branch and sign-in.');
            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            const rows = [...page.querySelectorAll('.batch')];
            if (!rows.some(row => matchesLabel(row, match))) throw new Error('This label does not match the order.');
            document.querySelector('header').replaceWith(page.querySelector('header'));
            document.querySelector('main').append(...rows);
            batches = rows;
            orderPath = path;
            bindOrder();
        } catch(error) {
            return notice(error.message);
        }
    }
    const row = batches.find(b=>matchesLabel(b, match));
    if (!row) return notice('This QR belongs to a different order or product.');
    if (pending.has(code) || row.used.has(Number(match[2]))) {
        notice(lastDuplicate === code ? 'Try a different QR.' : 'Already scanned. Try again.');
        lastDuplicate = code;
        return;
    }
    const qty = row.querySelector('.qty');
    if (!qty || Number(qty.value) >= Number(row.dataset.left)) return notice('No more stock available for this product.');
    if (batches.some(b=>b!==row && Number(b.querySelector('.qty')?.value)>0)) return notice('Confirm or clear the previous product first.');
    if (!qty.checkValidity()) return notice('Correct the quantity before scanning.');
    pending.add(code);
    lastDuplicate = '';
    qty.value = pending.size;
    batches.forEach(b=>b.classList.toggle('active', b===row));
    preview(row);
    notice(row.dataset.name);
}
reader?.addEventListener('submit',event=>{event.preventDefault();queueScan(scan.value);scan.value='';scan.focus()});
start?.addEventListener('click',async()=>{
    if (paused || camera?.isScanning) {
        if (paused) camera.resume();
        else camera.pause();
        paused = !paused;
        visibleCode = '';
        scanFrame.classList.toggle('paused', paused);
        start.textContent = paused ? 'Resume camera' : 'Pause camera';
        return;
    }
    scanAudio.muted = true;
    scanAudio.play()?.then(() => {
        if (!scanAudio.muted) return;
        scanAudio.pause();
        scanAudio.currentTime = 0;
    }).catch(() => {});
    start.disabled=true;
    start.textContent='Starting…';
    try {
        if (!window.Html5Qrcode) await new Promise((resolve,reject)=>{
            const script=document.createElement('script');
            script.src=decoderUrl;
            script.onload=resolve;
            script.onerror=()=>{
                const fallback=document.createElement('script');
                fallback.src='https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js';
                fallback.onload=resolve;fallback.onerror=reject;document.head.append(fallback);
            };
            document.head.append(script);
        });
        camera=new Html5Qrcode('camera',{
            formatsToSupport:[Html5QrcodeSupportedFormats.QR_CODE],
            useBarCodeDetectorIfSupported:true
        });
        const videoConstraints = {
            facingMode:{ideal:'environment'}, width:{ideal:1280}, height:{ideal:720}, frameRate:{ideal:60}
        };
        await camera.start({facingMode:'environment'},{
            fps:60, disableFlip:true, videoConstraints,
            // Decode only the guide plus a small margin for the QR quiet zone.
            qrbox:(width,height)=>{
                const side = Math.floor(Math.min(width,height) * 0.90);
                return {width:side,height:side};
            }
        },onCameraRead);
        start.textContent='Pause camera';
        const track = document.querySelector('#camera video')?.srcObject?.getVideoTracks()[0];
        if (track?.getCapabilities?.()?.focusMode?.includes('continuous')) {
            track.applyConstraints({...videoConstraints,advanced:[{focusMode:'continuous'}]}).catch(() => {});
        }
    } catch {start.textContent='Camera';notice('Camera unavailable. Use HTTPS or localhost and allow camera access, or use a USB scanner.')}
    finally {start.disabled=false}
});
// Browsers may defer the first print until page load and return from print() early.
window.addEventListener('afterprint', () => document.querySelector('#labels').replaceChildren());
async function printRows(rows) {
    const labels=document.querySelector('#labels');
    const total=rows.reduce((sum,row)=>sum+Number(row.dataset.total),0);
    // Keep large print jobs within the browser's memory limits.
    let first=1, last=total;
    if (total>504) {
        first=await showReview('Print QR labels','Choose a starting label from 1 to '+total+'. Up to 504 labels per print job.', 'Continue', [], total);
        if (!Number.isInteger(first) || first<1 || first>total) return;
        last=Math.min(total,first+503);
        if (!await showReview('Print QR labels','Print labels '+first+' to '+last+' of '+total+'?', 'Print')) return;
    }
    labels.replaceChildren();
    const buttons = document.querySelectorAll('#printAll');
    buttons.forEach(button => button.disabled = true);
    try {
        let n=0, sheet, offset=0;
        for (const row of rows) {
            const end = offset + Number(row.dataset.total);
            const limit = Math.min(last, end);
            for (let i=Math.max(first, offset+1); i<=limit; i+=50) {
                const count = Math.min(50, limit-i+1);
                const params = new URLSearchParams({product:row.dataset.product, first:i-offset, count});
                const response = await fetch(orderPath+'?'+params, {cache:'no-store'});
                if (!response.ok) throw new Error();
                const images = await response.json();
                if (images.length !== count) throw new Error();
                for (const image of images) {
                    if (n++ % 18 === 0) {
                        sheet = document.createElement('div');
                        sheet.className = 'sheet';
                        labels.append(sheet);
                    }
                    const label = row.querySelector('template').content.cloneNode(true);
                    label.querySelector('img').src = 'data:image/png;base64,' + image;
                    sheet.append(label);
                }
            }
            offset = end;
        }
        if (document.readyState !== 'complete') {
            await new Promise(resolve => window.addEventListener('load', resolve, {once:true}));
        }
        await Promise.all([...labels.querySelectorAll('img')].map(img=>img.decode()));
        await new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve)));
        window.print();
    } catch {
        labels.replaceChildren();
        await showReview('Unable to print', 'QR images could not load. Please retry.');
    } finally {
        buttons.forEach(button => button.disabled = false);
    }
}
function bindOrder() {
document.querySelector('#printAll')?.addEventListener('click',()=>printRows(batches));
for (const row of batches) {
    row.used = new Set(JSON.parse(row.dataset.used));
    const qty=row.querySelector('.qty');
    if (!qty) continue;
    preview(row);

    row.querySelector('.clear').onclick=()=>{if (busy) return; if (Number(qty.value)) pending.clear(); lastDuplicate="";qty.value=0;preview(row);notice('');scan.focus()};
    row.querySelector('.confirm').onclick=async()=>{
        if (busy || !qty.checkValidity() || Number(qty.value)<1) return;
        if (batches.some(b=>b!==row && Number(b.querySelector('.qty')?.value)>0)) return notice('Clear other product counts before confirming.');
        const count=Number(qty.value), name=row.dataset.name;
        const customer = document.querySelector('h1').textContent;
        const date = row.querySelector('.outward-at');
        if (!date.reportValidity()) return;
        const payload = {labels:[...pending], product:row.dataset.product, quantity:count,
            remaining:row.dataset.left, outward_at:date.value};
        const send = async fields => {
            const response = await fetch(orderPath, {method:'POST', headers:{
                'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':@json(csrf_token())
            }, body:JSON.stringify({...payload, ...fields})});
            const data = await response.json();
            if (!response.ok) throw new Error(data.message || 'Outward failed.');
            return data;
        };
        busy=true;
        try {
            const quote = await send({preview:true});
            const money = value => Number(value).toLocaleString('en-IN', {style:'currency', currency:'INR'});
            const note = quote.total > 0 ? 'A separate pending invoice will be created.' : 'No additional invoice.';
            const [day, time] = payload.outward_at.split('T');
            if (!await showReview('Review outward', note, 'Confirm Outward', [
                ['Customer', customer], ['Product', name], ['Outward qty', count],
                ['Date & time', day.split('-').reverse().join('/')+' '+time+' IST'],
                ['Remaining', payload.remaining-count], ['Extra rent', money(quote.rent)],
                ['Labour Charges Outward', money(quote.labour)], ['Total', money(quote.total), 'charge']
            ])) return;
            await send({preview:false, confirmed_total:quote.total});
            if (window.parent !== window) window.parent.postMessage('storage-outward-saved', location.origin);
            history.replaceState(null,'',orderPath+'#'+row.id);
            location.reload();
        } catch(error){await showReview('Outward not confirmed', error.message+' Check history before retrying.');}
        finally { busy=false; }
    };
}
}
bindOrder();
if(location.hash==='#print' && batches.length) {
    history.replaceState(null,'',location.pathname);
    printRows(batches);
} else if(!location.hash) scan?.focus();
</script>
</body></html>
