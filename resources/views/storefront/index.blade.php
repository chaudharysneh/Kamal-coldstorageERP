@extends('storefront.layout')
@section('title', $setting->name)

@section('content')
<div class="os-wrap">
    <div class="os-header">
        <div>
            <h1 class="os-title">{{ $setting->name }}</h1>
            @if ($setting->address)
                <div class="os-meta"><span>📍</span><span>{{ $setting->address }}</span></div>
            @endif
            @if ($setting->email)
                <div class="os-meta"><span>✉️</span><span>{{ $setting->email }}</span></div>
            @endif
            @if ($setting->phone)
                <a class="os-phone" href="tel:{{ $setting->phone }}">📞 {{ $setting->phone }}</a>
            @endif
        </div>
        @if ($setting->logo_url)
            <img class="os-logo" src="{{ $setting->logo_url }}" alt="{{ $setting->name }}">
        @endif
    </div>

    <input type="search" class="os-search" id="osSearch" placeholder="Search for an item" autocomplete="off">

    <div class="os-cats" id="osCats">
        <button type="button" class="os-chip active" data-id="0">All</button>
        @foreach ($categories as $cat)
            <button type="button" class="os-chip" data-id="{{ $cat->id }}">{{ $cat->name }}</button>
        @endforeach
    </div>

    <div class="os-grid" id="osGrid" data-tiles-m="{{ (int) ($tilesMobile ?? 2) }}" data-tiles-d="{{ (int) ($tilesDesktop ?? 5) }}"></div>
    <div class="os-empty" id="osEmpty" style="display:none;">No items found.</div>
</div>

<div class="os-cartbar" id="osCartBar">
    <div class="os-cart-sum"><span id="osBarCount">0 ITEMS</span> · <span id="osBarTotal"></span></div>
    <a href="{{ route('storefront.cart', $slug) }}">🛒 View cart</a>
</div>

<div class="os-preview" id="osPreview" aria-hidden="true">
    <div class="os-preview-sheet" role="dialog" aria-modal="true" aria-labelledby="osPreviewTitle">
        <div class="os-preview-head">
            <strong>Product preview</strong>
            <button type="button" class="os-preview-close" id="osPreviewClose" aria-label="Close preview">&times;</button>
        </div>
        <div class="os-preview-body" id="osPreviewBody"></div>
        <div class="os-preview-foot" id="osPreviewFoot"></div>
    </div>
</div>

<script>
(function () {
    const slug = @json($slug);
    const currency = @json($currency);
    const position = @json($currencyPosition);
    const productsUrl = @json(route('storefront.products', $slug));
    const key = 'os_cart_' + slug;
    const browseKey = 'os_browse_' + slug;
    let categoryId = 0;
    let timer = null;
    let catalog = [];
    let previewProduct = null;
    let pendingPreviewId = null;
    let galleryIndex = 0;
    let galleryBound = false;

    function readBrowseState() {
        try { return JSON.parse(localStorage.getItem(browseKey) || '{}') || {}; } catch (e) { return {}; }
    }
    function saveBrowseState(extra) {
        const searchEl = document.getElementById('osSearch');
        const state = Object.assign({
            search: searchEl ? searchEl.value.trim() : '',
            categoryId: Number(categoryId) || 0,
            previewId: previewProduct ? previewProduct.id : null,
        }, extra || {});
        try { localStorage.setItem(browseKey, JSON.stringify(state)); } catch (e) {}
        // Keep URL in sync so refresh / share / back also restore
        try {
            const url = new URL(window.location.href);
            if (state.search) url.searchParams.set('q', state.search);
            else url.searchParams.delete('q');
            if (state.categoryId) url.searchParams.set('cat', String(state.categoryId));
            else url.searchParams.delete('cat');
            if (state.previewId) url.searchParams.set('p', String(state.previewId));
            else url.searchParams.delete('p');
            window.history.replaceState({}, '', url.pathname + url.search + url.hash);
        } catch (e) {}
    }
    function restoreBrowseState() {
        const url = new URL(window.location.href);
        const fromUrl = {
            search: url.searchParams.get('q') || '',
            categoryId: Number(url.searchParams.get('cat') || 0) || 0,
            previewId: url.searchParams.get('p') ? Number(url.searchParams.get('p')) : null,
        };
        const saved = readBrowseState();
        const search = fromUrl.search || saved.search || '';
        const cat = fromUrl.categoryId || saved.categoryId || 0;
        const previewId = fromUrl.previewId || saved.previewId || null;

        const searchEl = document.getElementById('osSearch');
        if (searchEl && search) searchEl.value = search;
        categoryId = cat;
        document.querySelectorAll('.os-chip').forEach(function (c) {
            c.classList.toggle('active', Number(c.getAttribute('data-id') || 0) === categoryId);
        });
        pendingPreviewId = previewId;
    }

    const MIN_SCALE = 1;
    const MAX_SCALE = 4;
    const TAP_ZOOM = 2;
    let zoomScale = 1;
    let panX = 0;
    let panY = 0;
    let dragStart = null;
    let touchStartX = null;
    let pinch = null;
    let suppressClickZoom = false;

    function money(n, compact) {
        const num = Number(n) || 0;
        const v = compact && Number.isInteger(num) ? String(num) : num.toFixed(2);
        return position === 'right' ? v + currency : currency + v;
    }

    /** Flipkart-style: ↓68%  ~~MRP~~  ₹sale */
    function priceBlockHtml(p, variant) {
        const sale = Number(p.price) || 0;
        const mrp = Number(p.mrp) || 0;
        const showMrp = mrp > sale && sale > 0;
        const pct = showMrp ? Math.round(((mrp - sale) / mrp) * 100) : 0;
        const compact = variant === 'card';
        const cls = variant === 'preview' ? 'os-price-block is-preview' : 'os-price-block';
        let html = '<div class="'+cls+'">';
        if (showMrp && pct > 0) {
            html += '<span class="os-off">↓'+pct+'%</span>';
            html += '<span class="os-mrp">'+money(mrp, compact)+'</span>';
        }
        html += '<span class="'+(variant === 'preview' ? 'os-preview-price' : 'os-price')+'">'+money(sale, compact)+'</span>';
        html += '</div>';
        if (variant === 'preview') {
            html += '<span class="os-preview-unit">per Pcs</span>';
        }
        return html;
    }
    function cart() {
        try { return JSON.parse(localStorage.getItem(key) || '{}') || {}; } catch (e) { return {}; }
    }
    function saveCart(data) { localStorage.setItem(key, JSON.stringify(data)); renderBar(); refreshProductUi(); }
    function qtyOf(id) { return Number((cart()[id] || {}).qty || 0); }

    function productImages(p) {
        if (!p) return [];
        if (Array.isArray(p.images) && p.images.length) {
            return p.images.filter(Boolean);
        }
        return p.image ? [p.image] : [];
    }

    /** Unified gallery: images + optional video as one media list */
    function productMedia(p) {
        const items = productImages(p).map(function (src) {
            return { type: 'image', src: src };
        });
        if (p && p.video) {
            items.push({ type: 'video', src: p.video });
        }
        return items;
    }

    function setQty(product, qty) {
        const data = cart();
        qty = Math.max(0, Number(qty) || 0);
        const img = productImages(product)[0] || product.image || '';
        if (qty <= 0) delete data[product.id];
        else data[product.id] = { id: product.id, name: product.name, sku: product.sku, price: product.price, image: img, qty: qty };
        saveCart(data);
    }

    function actionHtml(q, prefix) {
        prefix = prefix || '';
        if (q > 0) {
            return '<div class="os-qty"><button type="button" data-act="dec" data-scope="'+prefix+'">−</button><span>'+q+'</span><button type="button" data-act="inc" data-scope="'+prefix+'">+</button></div>';
        }
        return '<button type="button" class="os-add" data-act="add" data-scope="'+prefix+'">+Add</button>';
    }

    function placeholderSvg(size) {
        const s = size || 70;
        return '<svg width="'+s+'" height="'+s+'" viewBox="0 0 64 64" fill="none"><rect x="12" y="18" width="28" height="36" rx="4" fill="#d1d5db"/><rect x="24" y="10" width="28" height="36" rx="4" fill="#9ca3af"/></svg>';
    }

    function thumbHtml(p, size) {
        const imgs = productImages(p);
        if (imgs[0]) return '<img src="'+escapeHtml(imgs[0])+'" alt="">';
        return placeholderSvg(size);
    }

    function isZoomed() { return zoomScale > 1.05; }

    function applyZoomTransform() {
        const img = document.getElementById('osGalleryImg');
        const zoomBtn = document.getElementById('osGalleryZoomBtn');
        if (!img) return;
        if (zoomScale <= MIN_SCALE) {
            img.style.transform = '';
        } else {
            img.style.transform = 'translate('+panX+'px, '+panY+'px) scale('+zoomScale+')';
        }
        img.classList.toggle('zoomed', isZoomed());
        if (zoomBtn) zoomBtn.textContent = isZoomed() ? '−' : '+';
        if (zoomBtn) zoomBtn.setAttribute('aria-label', isZoomed() ? 'Zoom out' : 'Zoom in');
    }

    function resetZoom() {
        zoomScale = MIN_SCALE;
        panX = 0;
        panY = 0;
        pinch = null;
        dragStart = null;
        applyZoomTransform();
    }

    function setZoomScale(next, keepPan) {
        zoomScale = Math.max(MIN_SCALE, Math.min(MAX_SCALE, next));
        if (zoomScale <= MIN_SCALE) {
            panX = 0;
            panY = 0;
        } else if (!keepPan) {
            panX = 0;
            panY = 0;
        }
        applyZoomTransform();
    }

    function touchDistance(a, b) {
        const dx = a.clientX - b.clientX;
        const dy = a.clientY - b.clientY;
        return Math.sqrt(dx * dx + dy * dy);
    }

    function showGalleryImage(index) {
        const media = productMedia(previewProduct);
        const counter = document.getElementById('osGalleryCounter');
        const prev = document.getElementById('osGalleryPrev');
        const next = document.getElementById('osGalleryNext');
        const zoomBtn = document.getElementById('osGalleryZoomBtn');
        const dots = document.getElementById('osGalleryDots');
        const thumbs = document.getElementById('osGalleryThumbs');
        const stage = document.getElementById('osGalleryStage');

        if (!media.length) {
            resetZoom();
            if (counter) counter.classList.remove('show');
            if (prev) prev.classList.remove('show');
            if (next) next.classList.remove('show');
            if (zoomBtn) zoomBtn.style.display = '';
            if (dots) dots.innerHTML = '';
            if (thumbs) thumbs.innerHTML = '';
            return;
        }

        galleryIndex = ((index % media.length) + media.length) % media.length;
        const item = media[galleryIndex];
        const isVideo = item.type === 'video';

        if (stage) {
            const wrap = document.getElementById('osGalleryImgWrap');
            if (wrap) wrap.remove();
            let img = document.getElementById('osGalleryImg');
            let vid = document.getElementById('osGalleryVideo');
            if (isVideo) {
                if (img) img.remove();
                if (!vid) {
                    vid = document.createElement('video');
                    vid.id = 'osGalleryVideo';
                    vid.className = 'os-gallery-video';
                    vid.controls = true;
                    vid.playsInline = true;
                    vid.setAttribute('playsinline', '');
                    vid.preload = 'metadata';
                    stage.insertBefore(vid, document.getElementById('osGalleryNext'));
                }
                if (vid.getAttribute('src') !== item.src) {
                    vid.src = item.src;
                }
            } else {
                if (vid) {
                    try { vid.pause(); } catch (e) {}
                    vid.remove();
                }
                if (!img) {
                    img = document.createElement('img');
                    img.id = 'osGalleryImg';
                    img.className = 'os-gallery-img';
                    img.draggable = false;
                    stage.insertBefore(img, document.getElementById('osGalleryNext'));
                }
                img.src = item.src;
                img.alt = (previewProduct && previewProduct.name) || 'Product image';
            }
        }

        resetZoom();
        if (zoomBtn) zoomBtn.style.display = isVideo ? 'none' : '';
        if (counter) {
            counter.textContent = (galleryIndex + 1) + ' / ' + media.length;
            counter.classList.toggle('show', media.length > 1);
        }
        if (prev) prev.classList.toggle('show', media.length > 1);
        if (next) next.classList.toggle('show', media.length > 1);
        if (dots) {
            dots.innerHTML = media.length > 1
                ? media.map(function (_, i) {
                    return '<button type="button" data-gallery-dot="'+i+'" class="'+(i === galleryIndex ? 'active' : '')+'" aria-label="Media '+(i+1)+'"></button>';
                }).join('')
                : '';
        }
        if (thumbs) {
            thumbs.innerHTML = media.length > 1
                ? media.map(function (m, i) {
                    if (m.type === 'video') {
                        return '<button type="button" data-gallery-thumb="'+i+'" class="is-video '+(i === galleryIndex ? 'active' : '')+'" aria-label="Video">'
                            + '<video src="'+escapeHtml(m.src)+'#t=0.1" muted playsinline preload="metadata"></video>'
                            + '<span class="os-gallery-thumb-play"><span>▶</span></span></button>';
                    }
                    return '<button type="button" data-gallery-thumb="'+i+'" class="'+(i === galleryIndex ? 'active' : '')+'"><img src="'+escapeHtml(m.src)+'" alt=""></button>';
                }).join('')
                : '';
        }
    }

    function bindGalleryControls() {
        if (galleryBound) return;
        galleryBound = true;
        const root = document.getElementById('osPreview');
        if (!root) return;

        function stageEl() { return document.getElementById('osGalleryStage'); }
        function imgEl() { return document.getElementById('osGalleryImg'); }

        root.addEventListener('click', function (e) {
            if (!previewProduct) return;
            const prev = e.target.closest('#osGalleryPrev');
            const next = e.target.closest('#osGalleryNext');
            const zoomBtn = e.target.closest('#osGalleryZoomBtn');
            const dot = e.target.closest('[data-gallery-dot]');
            const thumb = e.target.closest('[data-gallery-thumb]');
            if (prev) { e.preventDefault(); showGalleryImage(galleryIndex - 1); return; }
            if (next) { e.preventDefault(); showGalleryImage(galleryIndex + 1); return; }
            if (zoomBtn) {
                if (document.getElementById('osGalleryVideo')) return;
                e.preventDefault();
                setZoomScale(isZoomed() ? MIN_SCALE : TAP_ZOOM);
                return;
            }
            if (dot) { showGalleryImage(Number(dot.getAttribute('data-gallery-dot'))); return; }
            if (thumb) { showGalleryImage(Number(thumb.getAttribute('data-gallery-thumb'))); return; }

            if (!e.target.closest('#osGalleryStage')) return;
            if (e.target.closest('#osGalleryVideo, video')) return;
            if (suppressClickZoom || e.target.closest('.os-gallery-nav, #osGalleryZoomBtn')) return;
            if (e.detail !== 1 || isZoomed()) return;
            const stage = stageEl();
            if (!stage) return;
            if (stage._osZoomTimer) clearTimeout(stage._osZoomTimer);
            stage._osZoomTimer = setTimeout(function () {
                if (!suppressClickZoom && !isZoomed() && previewProduct) setZoomScale(TAP_ZOOM);
            }, 220);
        });

        root.addEventListener('dblclick', function (e) {
            if (!e.target.closest('#osGalleryStage')) return;
            if (e.target.closest('.os-gallery-nav, #osGalleryZoomBtn')) return;
            const stage = stageEl();
            if (stage && stage._osZoomTimer) clearTimeout(stage._osZoomTimer);
            e.preventDefault();
            setZoomScale(isZoomed() ? MIN_SCALE : TAP_ZOOM);
        });

        root.addEventListener('pointerdown', function (e) {
            if (e.pointerType === 'touch') return;
            if (!e.target.closest('#osGalleryStage') || !isZoomed()) return;
            const el = imgEl();
            if (!el) return;
            dragStart = { x: e.clientX - panX, y: e.clientY - panY };
            try { el.setPointerCapture(e.pointerId); } catch (err) {}
        });
        root.addEventListener('pointermove', function (e) {
            if (e.pointerType === 'touch') return;
            if (!isZoomed() || !dragStart) return;
            panX = e.clientX - dragStart.x;
            panY = e.clientY - dragStart.y;
            applyZoomTransform();
        });
        root.addEventListener('pointerup', function () { dragStart = null; });
        root.addEventListener('pointercancel', function () { dragStart = null; });

        root.addEventListener('touchstart', function (e) {
            if (!e.target.closest('#osGalleryStage')) return;
            const stage = stageEl();
            if (stage && stage._osZoomTimer) clearTimeout(stage._osZoomTimer);
            if (e.touches.length === 2) {
                suppressClickZoom = true;
                touchStartX = null;
                dragStart = null;
                pinch = {
                    startDist: touchDistance(e.touches[0], e.touches[1]),
                    startScale: zoomScale
                };
                return;
            }
            if (e.touches.length === 1) {
                if (isZoomed()) {
                    dragStart = {
                        x: e.touches[0].clientX - panX,
                        y: e.touches[0].clientY - panY
                    };
                    touchStartX = null;
                } else {
                    touchStartX = e.touches[0].clientX;
                    dragStart = null;
                }
            }
        }, { passive: true });

        root.addEventListener('touchmove', function (e) {
            if (!e.target.closest('#osGalleryStage') && !pinch && !dragStart) return;
            if (e.touches.length === 2 && pinch) {
                e.preventDefault();
                const dist = touchDistance(e.touches[0], e.touches[1]);
                setZoomScale(pinch.startScale * (dist / pinch.startDist), true);
                return;
            }
            if (e.touches.length === 1 && isZoomed() && dragStart) {
                e.preventDefault();
                panX = e.touches[0].clientX - dragStart.x;
                panY = e.touches[0].clientY - dragStart.y;
                applyZoomTransform();
            }
        }, { passive: false });

        root.addEventListener('touchend', function (e) {
            if (!previewProduct) return;
            if (pinch && e.touches.length < 2) {
                pinch = null;
                if (zoomScale < 1.08) setZoomScale(MIN_SCALE);
                setTimeout(function () { suppressClickZoom = false; }, 300);
            }
            if (e.touches.length === 0) dragStart = null;

            const imgs = productImages(previewProduct);
            if (touchStartX === null || imgs.length < 2 || isZoomed()) {
                if (e.touches.length === 0) touchStartX = null;
                return;
            }
            if (!e.target.closest('#osGalleryStage')) {
                touchStartX = null;
                return;
            }
            const dx = e.changedTouches[0].clientX - touchStartX;
            touchStartX = null;
            if (Math.abs(dx) > 50) showGalleryImage(dx < 0 ? galleryIndex + 1 : galleryIndex - 1);
        });

        root.addEventListener('touchcancel', function () {
            pinch = null;
            dragStart = null;
            touchStartX = null;
            suppressClickZoom = false;
        });

        root.addEventListener('wheel', function (e) {
            if (!previewProduct || !e.target.closest('#osGalleryStage')) return;
            e.preventDefault();
            setZoomScale(zoomScale + (e.deltaY < 0 ? 0.15 : -0.15), true);
        }, { passive: false });
    }

    function renderBar() {
        const data = cart();
        let count = 0, total = 0;
        Object.values(data).forEach(function (row) {
            count += Number(row.qty) || 0;
            total += (Number(row.price) || 0) * (Number(row.qty) || 0);
        });
        const bar = document.getElementById('osCartBar');
        if (count > 0) {
            bar.classList.add('show');
            document.getElementById('osBarCount').textContent = count + (count === 1 ? ' ITEM' : ' ITEMS');
            document.getElementById('osBarTotal').textContent = money(total);
        } else {
            bar.classList.remove('show');
        }
    }

    function cardHtml(p) {
        const q = qtyOf(p.id);
        return '<div class="os-card" data-id="'+p.id+'" role="button" tabindex="0" aria-label="Preview '+escapeHtml(p.name)+'">'+
            '<div class="os-thumb">'+thumbHtml(p)+'</div>'+
            '<div class="os-name">'+escapeHtml(p.name)+'</div>'+
            (p.sku ? '<div class="os-sku">'+escapeHtml(p.sku)+'</div>' : '')+
            '<div class="os-row"><div class="os-price-wrap">'+priceBlockHtml(p, 'card')+'</div>'+actionHtml(q, 'card')+'</div></div>';
    }

    function escapeHtml(s) {
        return String(s || '').replace(/[&<>"']/g, function (c) {
            return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]);
        });
    }

    function stockHtml(p) {
        const qty = Number(p.quantity);
        if (isNaN(qty)) return '';
        if (qty <= 0) return '<div class="os-preview-stock out">Out of stock</div>';
        return '<div class="os-preview-stock in">In stock · '+qty+' pcs</div>';
    }

    function galleryHtml(p) {
        const media = productMedia(p);
        const item = media[galleryIndex] || media[0] || null;
        const multi = media.length > 1;
        let main = '<div id="osGalleryImgWrap">'+placeholderSvg(120)+'</div>';
        if (item && item.type === 'video') {
            main = '<video src="'+escapeHtml(item.src)+'" class="os-gallery-video" id="osGalleryVideo" controls playsinline preload="metadata"></video>';
        } else if (item) {
            main = '<img src="'+escapeHtml(item.src)+'" alt="'+escapeHtml(p.name || '')+'" class="os-gallery-img" id="osGalleryImg" draggable="false">';
        }
        return ''+
            '<div class="os-preview-thumb" id="osGalleryStage">'+
                '<button type="button" class="os-gallery-zoom-btn" id="osGalleryZoomBtn" aria-label="Zoom in"'+(item && item.type === 'video' ? ' style="display:none"' : '')+'>+</button>'+
                '<span class="os-gallery-counter'+(multi ? ' show' : '')+'" id="osGalleryCounter">'+(media.length ? ((galleryIndex + 1) + ' / ' + media.length) : '0 / 0')+'</span>'+
                '<button type="button" class="os-gallery-nav os-gallery-prev'+(multi ? ' show' : '')+'" id="osGalleryPrev" aria-label="Previous">‹</button>'+
                main+
                '<button type="button" class="os-gallery-nav os-gallery-next'+(multi ? ' show' : '')+'" id="osGalleryNext" aria-label="Next">›</button>'+
            '</div>'+
            '<div class="os-gallery-dots" id="osGalleryDots"></div>'+
            '<div class="os-gallery-thumbs" id="osGalleryThumbs"></div>';
    }

    function renderPreview(keepGallery) {
        if (!previewProduct) return;
        const p = previewProduct;
        const q = qtyOf(p.id);
        const media = productMedia(p);
        if (!keepGallery) galleryIndex = 0;
        else if (galleryIndex >= media.length) galleryIndex = 0;

        document.getElementById('osPreviewBody').innerHTML =
            galleryHtml(p)+
            '<h2 class="os-preview-name" id="osPreviewTitle">'+escapeHtml(p.name)+'</h2>'+
            (p.sku ? '<div class="os-preview-sku">ITEM CODE : '+escapeHtml(p.sku)+'</div>' : '')+
            priceBlockHtml(p, 'preview')+
            stockHtml(p)+
            (p.description ? '<div class="os-preview-desc"><div class="os-preview-desc-title">Description</div><p>'+escapeHtml(p.description).replace(/\n/g, '<br>')+'</p></div>' : '');
        document.getElementById('osPreviewFoot').innerHTML = actionHtml(q, 'preview');
        bindGalleryControls();
        showGalleryImage(galleryIndex);
    }

    function openPreview(product) {
        previewProduct = product;
        galleryIndex = 0;
        resetZoom();
        renderPreview(false);
        const modal = document.getElementById('osPreview');
        modal.classList.add('show');
        modal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('os-preview-open');
        saveBrowseState({ previewId: product.id });
    }

    function closePreview() {
        previewProduct = null;
        resetZoom();
        const modal = document.getElementById('osPreview');
        modal.classList.remove('show');
        modal.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('os-preview-open');
        saveBrowseState({ previewId: null });
    }

    function refreshProductUi() {
        const grid = document.getElementById('osGrid');
        if (grid && catalog.length) {
            const cards = grid.querySelectorAll('.os-card');
            cards.forEach(function (card) {
                const product = catalog.find(function (p) { return String(p.id) === card.getAttribute('data-id'); });
                if (product) card.outerHTML = cardHtml(product);
            });
        }
        if (previewProduct) {
            const latest = catalog.find(function (p) { return String(p.id) === String(previewProduct.id); }) || previewProduct;
            previewProduct = latest;
            // Only refresh footer qty without rebuilding gallery (avoids flicker / index reset)
            document.getElementById('osPreviewFoot').innerHTML = actionHtml(qtyOf(previewProduct.id), 'preview');
            const stock = document.querySelector('.os-preview-stock');
            const nextStock = stockHtml(previewProduct);
            if (stock && nextStock) stock.outerHTML = nextStock;
            else if (!stock && nextStock) {
                document.getElementById('osPreviewBody').insertAdjacentHTML('beforeend', nextStock);
            }
        }
    }

    async function load() {
        const params = new URLSearchParams();
        const q = document.getElementById('osSearch').value.trim();
        if (q) params.set('search', q);
        if (categoryId) params.set('category_id', categoryId);
        saveBrowseState(previewProduct ? { previewId: previewProduct.id } : { previewId: pendingPreviewId });
        const res = await fetch(productsUrl + (params.toString() ? '?' + params.toString() : ''));
        const json = await res.json();
        catalog = json.products || [];
        const grid = document.getElementById('osGrid');
        const empty = document.getElementById('osEmpty');
        grid.innerHTML = catalog.map(cardHtml).join('');
        empty.style.display = catalog.length ? 'none' : 'block';
        if (previewProduct) {
            const latest = catalog.find(function (p) { return String(p.id) === String(previewProduct.id); });
            if (latest) {
                previewProduct = latest;
                renderPreview();
            }
        } else if (pendingPreviewId) {
            const reopen = catalog.find(function (p) { return String(p.id) === String(pendingPreviewId); });
            pendingPreviewId = null;
            if (reopen) openPreview(reopen);
        }
    }

    function applyQtyAct(product, act) {
        const current = qtyOf(product.id);
        if (act === 'add' || act === 'inc') setQty(product, current + 1);
        if (act === 'dec') setQty(product, current - 1);
    }

    document.getElementById('osGrid').addEventListener('click', function (ev) {
        const card = ev.target.closest('.os-card');
        if (!card) return;
        const product = catalog.find(function (p) { return String(p.id) === card.getAttribute('data-id'); });
        if (!product) return;

        const actBtn = ev.target.closest('[data-act]');
        if (actBtn) {
            ev.preventDefault();
            ev.stopPropagation();
            applyQtyAct(product, actBtn.getAttribute('data-act'));
            return;
        }
        openPreview(product);
    });

    document.getElementById('osGrid').addEventListener('keydown', function (ev) {
        if (ev.key !== 'Enter' && ev.key !== ' ') return;
        const card = ev.target.closest('.os-card');
        if (!card || ev.target.closest('[data-act]')) return;
        ev.preventDefault();
        const product = catalog.find(function (p) { return String(p.id) === card.getAttribute('data-id'); });
        if (product) openPreview(product);
    });

    document.getElementById('osPreviewFoot').addEventListener('click', function (ev) {
        const actBtn = ev.target.closest('[data-act]');
        if (!actBtn || !previewProduct) return;
        applyQtyAct(previewProduct, actBtn.getAttribute('data-act'));
    });

    document.getElementById('osPreviewClose').addEventListener('click', closePreview);
    document.getElementById('osPreview').addEventListener('click', function (ev) {
        if (ev.target.id === 'osPreview') closePreview();
    });
    document.addEventListener('keydown', function (ev) {
        if (!previewProduct) return;
        if (ev.key === 'Escape') {
            if (isZoomed()) { resetZoom(); return; }
            closePreview();
            return;
        }
        if (ev.key === 'ArrowLeft') showGalleryImage(galleryIndex - 1);
        if (ev.key === 'ArrowRight') showGalleryImage(galleryIndex + 1);
    });

    document.getElementById('osSearch').addEventListener('input', function () {
        clearTimeout(timer);
        timer = setTimeout(load, 250);
    });
    document.getElementById('osCats').addEventListener('click', function (ev) {
        const chip = ev.target.closest('.os-chip');
        if (!chip) return;
        document.querySelectorAll('.os-chip').forEach(function (c) { c.classList.remove('active'); });
        chip.classList.add('active');
        categoryId = Number(chip.getAttribute('data-id') || 0);
        load();
    });

    restoreBrowseState();
    renderBar();
    load();
})();
</script>
@endsection
