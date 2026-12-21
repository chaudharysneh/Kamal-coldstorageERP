<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', $setting->name ?? 'Online Store')</title>
    @php
        $tilesDesktopCss = max(1, min(5, (int) ($tilesDesktop ?? $setting->online_store_tiles_desktop ?? 5) ?: 5));
        $tilesMobileCss = max(1, min(5, (int) ($tilesMobile ?? $setting->online_store_tiles_mobile ?? 2) ?: 2));
    @endphp
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --os-blue: #2563eb;
            --os-blue-dark: #1d4ed8;
            --os-pink: #fb7185;
            --os-text: #111827;
            --os-muted: #6b7280;
            --os-line: #e5e7eb;
            --os-bg: #ffffff;
            --os-tiles-mobile: {{ $tilesMobileCss }};
            --os-tiles-desktop: {{ $tilesDesktopCss }};
        }
        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; }
        body {
            font-family: Inter, system-ui, -apple-system, Segoe UI, sans-serif;
            color: var(--os-text);
            background: var(--os-bg);
        }
        a { color: inherit; }
        .os-wrap { max-width: 1100px; margin: 0 auto; padding: 24px 16px 110px; }
        @media (min-width: 768px) { .os-wrap { padding: 32px 24px 120px; } }
        .os-header { display: flex; align-items: flex-start; justify-content: space-between; gap: 16px; margin-bottom: 18px; }
        .os-title { font-size: 28px; line-height: 1.15; font-weight: 800; letter-spacing: .01em; margin: 0 0 10px; text-transform: uppercase; }
        @media (max-width: 767px) { .os-title { font-size: 22px; } }
        .os-meta { display: flex; align-items: flex-start; gap: 8px; color: var(--os-muted); font-size: 13px; margin: 4px 0; }
        .os-meta i { color: var(--os-blue); margin-top: 2px; }
        .os-phone {
            display: inline-flex; align-items: center; gap: 8px;
            border: 1px solid var(--os-line); border-radius: 999px;
            padding: 8px 14px; margin-top: 10px; font-weight: 600; text-decoration: none;
        }
        .os-logo { width: 92px; height: 92px; object-fit: contain; flex-shrink: 0; }
        @media (max-width: 767px) { .os-logo { width: 72px; height: 72px; } }
        .os-search {
            width: 100%; height: 46px; border: 1px solid var(--os-line); border-radius: 999px;
            padding: 0 18px 0 42px; font-size: 15px; outline: none;
            background: #fff url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='18' height='18' fill='%239ca3af' viewBox='0 0 16 16'%3E%3Cpath d='M11.742 10.344a6.5 6.5 0 1 0-1.397 1.398h-.001l3.85 3.85a1 1 0 0 0 1.415-1.414l-3.85-3.85zm-5.242.656a5 5 0 1 1 0-10 5 5 0 0 1 0 10z'/%3E%3C/svg%3E") no-repeat 16px center;
        }
        .os-search:focus { border-color: var(--os-blue); box-shadow: 0 0 0 3px rgba(37,99,235,.12); }
        .os-cats { display: flex; gap: 8px; overflow-x: auto; padding: 14px 0 8px; -webkit-overflow-scrolling: touch; }
        .os-cats::-webkit-scrollbar { height: 0; }
        .os-chip {
            flex: 0 0 auto; border: 1px solid var(--os-line); background: #fff; color: #374151;
            border-radius: 999px; padding: 8px 14px; font-size: 13px; font-weight: 600; cursor: pointer;
        }
        .os-chip.active { border-color: var(--os-pink); color: var(--os-pink); background: #fff1f2; }
        .os-grid {
            display: grid;
            grid-template-columns: repeat(var(--os-tiles-mobile, 2), minmax(0, 1fr));
            gap: 14px 8px;
            margin-top: 10px;
        }
        @media (min-width: 768px) {
            .os-grid {
                grid-template-columns: repeat(var(--os-tiles-desktop, 5), minmax(0, 1fr));
                gap: 22px 16px;
            }
        }
        .os-card { min-width: 0; display: flex; flex-direction: column; }
        .os-thumb {
            background: #f3f4f6; border-radius: 8px; aspect-ratio: 1; display: flex; align-items: center; justify-content: center; overflow: hidden;
        }
        .os-thumb img { width: 100%; height: 100%; object-fit: cover; }
        .os-name {
            margin: 8px 0 2px; font-size: 13px; font-weight: 700; line-height: 1.25;
            display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical;
            overflow: hidden; min-height: 0; word-break: break-word;
        }
        .os-sku {
            color: #9ca3af; font-size: 10px; text-transform: uppercase; letter-spacing: .02em;
            white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
        }
        .os-row {
            display: flex; flex-direction: column; align-items: stretch; gap: 8px;
            margin-top: auto; padding-top: 8px;
        }
        .os-price-wrap { min-width: 0; }
        .os-price { font-weight: 800; font-size: 14px; color: #111827; }
        .os-unit { display: none; font-size: 10px; color: #9ca3af; font-weight: 500; }
        .os-price-block {
            display: flex; flex-wrap: wrap; align-items: baseline; gap: 2px 6px; line-height: 1.25;
        }
        .os-price-block .os-off {
            color: #16a34a; font-weight: 800; font-size: 11px; letter-spacing: .01em;
        }
        .os-price-block .os-mrp {
            color: #9ca3af; font-weight: 600; font-size: 11px;
            text-decoration: line-through; text-decoration-thickness: 1.5px;
        }
        .os-price-block .os-price { width: 100%; margin-top: 1px; }
        .os-price-block.is-preview .os-off { font-size: 15px; }
        .os-price-block.is-preview .os-mrp { font-size: 16px; font-weight: 600; }
        .os-price-block.is-preview .os-preview-price { font-size: 24px; width: auto; margin-top: 0; }
        .os-preview-unit { display: block; }
        .os-add {
            border: 1px solid var(--os-blue); color: var(--os-blue); background: #fff; border-radius: 999px;
            height: 30px; padding: 0 10px; font-weight: 700; font-size: 12px; cursor: pointer;
            width: 100%; display: inline-flex; align-items: center; justify-content: center;
        }
        .os-qty {
            display: inline-flex; align-items: center; justify-content: space-between;
            border: 1px solid var(--os-blue); border-radius: 999px; overflow: hidden; height: 30px; width: 100%;
        }
        .os-qty button { width: 32px; border: 0; background: #fff; color: var(--os-blue); font-size: 16px; cursor: pointer; }
        .os-qty span { min-width: 22px; text-align: center; font-weight: 700; font-size: 13px; flex: 1; }

        /* Dense mobile (3–5 tiles): tighter type, hide SKU */
        @media (max-width: 767px) {
            .os-grid[data-tiles-m="3"],
            .os-grid[data-tiles-m="4"],
            .os-grid[data-tiles-m="5"] { gap: 12px 6px; }
            .os-grid[data-tiles-m="3"] .os-name,
            .os-grid[data-tiles-m="4"] .os-name,
            .os-grid[data-tiles-m="5"] .os-name { font-size: 11px; }
            .os-grid[data-tiles-m="3"] .os-sku,
            .os-grid[data-tiles-m="4"] .os-sku,
            .os-grid[data-tiles-m="5"] .os-sku { display: none; }
            .os-grid[data-tiles-m="3"] .os-price,
            .os-grid[data-tiles-m="4"] .os-price,
            .os-grid[data-tiles-m="5"] .os-price { font-size: 12px; }
            .os-grid[data-tiles-m="3"] .os-price-block .os-off,
            .os-grid[data-tiles-m="3"] .os-price-block .os-mrp,
            .os-grid[data-tiles-m="4"] .os-price-block .os-off,
            .os-grid[data-tiles-m="4"] .os-price-block .os-mrp,
            .os-grid[data-tiles-m="5"] .os-price-block .os-off,
            .os-grid[data-tiles-m="5"] .os-price-block .os-mrp { font-size: 9px; }
            .os-grid[data-tiles-m="3"] .os-add,
            .os-grid[data-tiles-m="4"] .os-add,
            .os-grid[data-tiles-m="5"] .os-add { height: 28px; font-size: 11px; padding: 0 6px; }
        }

        /* Desktop: price + button side by side when space allows */
        @media (min-width: 768px) {
            .os-name { font-size: 14px; min-height: 36px; }
            .os-sku { font-size: 11px; display: block; }
            .os-row {
                flex-direction: row; align-items: flex-end; justify-content: space-between; gap: 8px;
            }
            .os-add, .os-qty { width: auto; }
            .os-price { font-size: 15px; }
            .os-price-block .os-price { width: auto; }
            .os-price-block .os-off, .os-price-block .os-mrp { font-size: 12px; }
            .os-unit { display: block; }
            .os-grid[data-tiles-d="4"] .os-name,
            .os-grid[data-tiles-d="5"] .os-name { font-size: 13px; min-height: 34px; }
            .os-grid[data-tiles-d="5"] .os-row {
                flex-direction: column; align-items: stretch;
            }
            .os-grid[data-tiles-d="5"] .os-add,
            .os-grid[data-tiles-d="5"] .os-qty { width: 100%; }
        }
        .os-empty { text-align: center; color: var(--os-muted); padding: 40px 10px; }
        .os-cartbar {
            position: fixed; left: 50%; transform: translateX(-50%); bottom: 16px; z-index: 20;
            display: none; align-items: stretch; background: var(--os-blue); color: #fff;
            border-radius: 999px; min-width: min(92vw, 420px); box-shadow: 0 10px 24px rgba(37,99,235,.35); overflow: hidden;
        }
        .os-cartbar.show { display: flex; }
        .os-cartbar a, .os-cartbar .os-cart-sum {
            color: #fff; text-decoration: none; padding: 12px 18px; font-weight: 700; font-size: 14px;
            display: flex; align-items: center; justify-content: center; gap: 8px;
        }
        .os-cartbar .os-cart-sum { flex: 1; border-right: 1px solid rgba(255,255,255,.25); }
        .os-badge { background: #fff; color: var(--os-blue); border-radius: 999px; font-size: 11px; font-weight: 800; padding: 1px 6px; }
        .os-card-box { background: #fff; border: 1px solid var(--os-line); border-radius: 12px; padding: 16px; }
        .os-form input, .os-form textarea {
            width: 100%; border: 1px solid var(--os-line); border-radius: 8px; padding: 10px 12px; font-size: 14px; margin-bottom: 10px;
        }
        .os-place {
            width: 100%; background: var(--os-blue); color: #fff; border: 0; border-radius: 8px; height: 46px;
            font-weight: 700; font-size: 15px; cursor: pointer;
        }
        .os-place:disabled { opacity: .6; cursor: not-allowed; }
        .os-cod { text-align: center; color: var(--os-muted); font-size: 12px; margin-top: 6px; }
        .os-back { display: inline-block; margin-bottom: 14px; color: var(--os-blue); text-decoration: none; font-weight: 600; font-size: 14px; }
        .os-layout { display: grid; gap: 16px; }
        @media (min-width: 900px) { .os-layout { grid-template-columns: 1.2fr .8fr; align-items: start; } }
        .os-muted { color: var(--os-muted); }
        .os-remove { color: #ef4444; font-size: 12px; cursor: pointer; background: none; border: 0; padding: 0; }
        .os-card { cursor: pointer; }
        .os-card .os-add,
        .os-card .os-qty,
        .os-card .os-qty button { cursor: pointer; }
        .os-preview-open { overflow: hidden; }
        .os-preview {
            position: fixed; inset: 0; z-index: 40; display: none;
            align-items: flex-end; justify-content: center;
            background: rgba(15, 23, 42, .45);
            padding: 0;
        }
        .os-preview.show { display: flex; }
        .os-preview-sheet {
            width: min(100%, 520px); max-height: min(92vh, 720px);
            background: #fff; border-radius: 18px 18px 0 0;
            box-shadow: 0 -12px 40px rgba(15, 23, 42, .22);
            overflow: hidden; display: flex; flex-direction: column;
            animation: osPreviewIn .22s ease;
        }
        @media (min-width: 640px) {
            .os-preview { align-items: center; padding: 24px; }
            .os-preview-sheet { border-radius: 16px; max-height: min(88vh, 680px); }
        }
        @keyframes osPreviewIn {
            from { transform: translateY(18px); opacity: .6; }
            to { transform: translateY(0); opacity: 1; }
        }
        .os-preview-head {
            display: flex; align-items: center; justify-content: space-between;
            gap: 10px; padding: 12px 14px; border-bottom: 1px solid var(--os-line);
            flex-shrink: 0;
        }
        .os-preview-head strong { font-size: 14px; font-weight: 700; }
        .os-preview-close {
            width: 34px; height: 34px; border: 0; border-radius: 999px;
            background: #f3f4f6; color: #374151; font-size: 18px; line-height: 1; cursor: pointer;
        }
        .os-preview-body { overflow-y: auto; padding: 14px 16px 18px; -webkit-overflow-scrolling: touch; }
        .os-preview-thumb {
            position: relative;
            width: 100%; aspect-ratio: 1; border-radius: 12px; background: #f3f4f6;
            display: flex; align-items: center; justify-content: center; overflow: hidden; margin-bottom: 10px;
            touch-action: none; user-select: none;
        }
        .os-preview-thumb img.os-gallery-img {
            width: 100%; height: 100%; object-fit: contain; background: #f3f4f6;
            transform-origin: center center; will-change: transform;
            cursor: zoom-in; -webkit-user-drag: none; transition: transform .18s ease;
        }
        .os-preview-thumb video.os-gallery-video {
            width: 100%; height: 100%; object-fit: contain; background: #000;
            display: block;
        }
        .os-gallery-thumbs button.is-video {
            position: relative; width: 54px; height: 54px; padding: 0;
            background: #0f172a; overflow: hidden;
        }
        .os-gallery-thumbs button.is-video video {
            width: 100%; height: 100%; object-fit: cover; display: block; pointer-events: none;
        }
        .os-gallery-thumb-play {
            position: absolute; inset: 0; display: flex; align-items: center; justify-content: center;
            background: rgba(15, 23, 42, .35); color: #fff; font-size: 12px; pointer-events: none;
        }
        .os-gallery-thumb-play span {
            width: 24px; height: 24px; border-radius: 999px; background: rgba(37, 99, 235, .95);
            display: inline-flex; align-items: center; justify-content: center; padding-left: 1px;
        }
        .os-preview-thumb img.os-gallery-img.zoomed {
            cursor: grab; transition: none;
        }
        .os-gallery-nav {
            position: absolute; top: 50%; transform: translateY(-50%);
            width: 34px; height: 34px; border: 0; border-radius: 999px;
            background: rgba(17, 24, 39, .55); color: #fff; font-size: 18px; line-height: 1;
            display: none; align-items: center; justify-content: center; cursor: pointer; z-index: 2;
        }
        .os-gallery-nav.show { display: inline-flex; }
        .os-gallery-prev { left: 8px; }
        .os-gallery-next { right: 8px; }
        .os-gallery-counter {
            position: absolute; top: 8px; right: 8px; z-index: 2;
            background: rgba(17, 24, 39, .7); color: #fff; font-size: 11px; font-weight: 700;
            padding: 3px 8px; border-radius: 999px; display: none;
        }
        .os-gallery-counter.show { display: inline-flex; }
        .os-gallery-zoom-btn {
            position: absolute; top: 8px; left: 8px; z-index: 2;
            width: 32px; height: 32px; border: 0; border-radius: 999px;
            background: rgba(17, 24, 39, .7); color: #fff; font-size: 14px; cursor: pointer;
            display: inline-flex; align-items: center; justify-content: center;
        }
        .os-gallery-dots {
            display: flex; justify-content: center; gap: 6px; margin: 0 0 12px; min-height: 10px;
        }
        .os-gallery-dots button {
            width: 8px; height: 8px; border-radius: 999px; border: 0; padding: 0;
            background: #d1d5db; cursor: pointer;
        }
        .os-gallery-dots button.active { background: var(--os-blue); }
        .os-gallery-thumbs {
            display: flex; gap: 8px; overflow-x: auto; padding: 0 2px 12px;
            -webkit-overflow-scrolling: touch;
        }
        .os-gallery-thumbs:empty { display: none; }
        .os-gallery-thumbs button {
            flex: 0 0 auto; width: 54px; height: 54px; padding: 0; border-radius: 8px;
            border: 2px solid transparent; background: #f3f4f6; overflow: hidden; cursor: pointer;
        }
        .os-gallery-thumbs button.active { border-color: var(--os-blue); }
        .os-gallery-thumbs img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .os-preview-name { font-size: 20px; font-weight: 800; line-height: 1.25; margin: 0 0 6px; text-transform: uppercase; }
        .os-preview-sku { color: #9ca3af; font-size: 12px; text-transform: uppercase; letter-spacing: .04em; margin-bottom: 10px; }
        .os-preview-price { font-size: 22px; font-weight: 800; }
        .os-preview-unit { display: block; font-size: 12px; color: #9ca3af; font-weight: 500; margin-top: 2px; }
        .os-preview-stock { margin-top: 10px; font-size: 13px; color: var(--os-muted); }
        .os-preview-stock.in { color: #059669; font-weight: 600; }
        .os-preview-stock.out { color: #dc2626; font-weight: 600; }
        .os-preview-desc {
            margin-top: 16px; padding-top: 14px; border-top: 1px solid var(--os-line);
        }
        .os-preview-desc-title {
            font-size: 13px; font-weight: 800; color: #111827; margin-bottom: 6px;
            text-transform: uppercase; letter-spacing: .03em;
        }
        .os-preview-desc p {
            margin: 0; font-size: 14px; line-height: 1.55; color: #4b5563; white-space: pre-wrap;
            word-break: break-word;
        }
        .os-preview-foot {
            display: flex; align-items: center; justify-content: space-between; gap: 12px;
            padding: 12px 16px calc(12px + env(safe-area-inset-bottom, 0px));
            border-top: 1px solid var(--os-line); background: #fff; flex-shrink: 0;
        }
        .os-preview-foot .os-add { height: 40px; padding: 0 18px; font-size: 14px; }
        .os-preview-foot .os-qty { height: 40px; }
        .os-preview-foot .os-qty button { width: 36px; font-size: 18px; }
        .os-preview-foot .os-qty span { min-width: 28px; font-size: 15px; }
    </style>
    @yield('head')
</head>
<body>
    @yield('content')
</body>
</html>
