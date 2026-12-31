<!doctype html>
<html>
<head>
<meta charset="utf-8">
<style>
@page { margin: 7mm; }
body { margin:0; font: 8pt/1.2 "DejaVu Sans", sans-serif; text-align:center }
.sheet { position:relative; height:278mm }
.label { position:absolute; width:65mm; height:46mm; border:0.4pt dashed #aaa; }
.name { font-weight:bold; font-size:9pt; white-space:nowrap; overflow:hidden }
img { display:block; margin:2mm auto; width:21mm; height:21mm }
</style>
</head>
<body>
@foreach(array_chunk($labels, 18) as $page)
<div class="sheet" style="{{ $loop->first ? '' : 'page-break-before:always' }}">
@foreach($page as $index => $label)
<div class="label" style="top:{{ intdiv($index, 3) * 46 }}mm;left:{{ ($index % 3) * 65 }}mm">
    <div style="margin-top:2mm">Order No. {{ $order->order_number }}</div>
    <div class="name">{{ $order->user->name ?? 'Walk-in customer' }}</div>
    <img src="data:image/png;base64,{{ $label['qr'] }}">
    <div class="name">{{ $label['product'] }}</div>
    <div>{{ $label['dates'] }}</div>
</div>
@endforeach
</div>
@endforeach
@if($nextUrl)
<a href="{{ $nextUrl }}">Open next set of QR labels</a>
@endif
</body>
</html>
