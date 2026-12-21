{{-- Video upload lives inside the existing Image / media box (no separate form section) --}}
<style>
    .product-video-upload { margin-top: 10px; }
    .product-video-drop {
        border: 1px dashed #cbd5e1; border-radius: 8px; padding: 10px 12px;
        background: #f8fafc; cursor: pointer; text-align: center;
    }
    .product-video-drop h4 {
        margin: 0; font-size: 12px; font-weight: 600; color: #475569;
    }
    .product-video-drop:hover { border-color: #94a3b8; background: #f1f5f9; }
    .product-video-preview-inner {
        position: relative; display: inline-block; max-width: 100%;
        border: 1px solid #e5e7eb; border-radius: 8px; overflow: hidden; background: #111;
    }
    .product-video-preview-inner video {
        display: block; max-width: 220px; max-height: 140px; width: 100%; background: #000;
    }
    .product-video-remove {
        position: absolute; top: 6px; right: 6px; width: 26px; height: 26px;
        border: 0; border-radius: 999px; background: rgba(220,38,38,.92); color: #fff;
        font-size: 14px; line-height: 1; cursor: pointer;
    }
</style>
<div class="product-video-upload">
    <input type="file" name="video" id="product_video" accept="video/mp4,video/webm,video/quicktime" style="display:none;">
    <input type="hidden" name="remove_video" id="remove_video" value="0">
    <div class="product-video-drop" id="productVideoDrop" role="button" tabindex="0">
        <h4><i class="fa-solid fa-video me-1"></i> Add video (optional, mp4/webm)</h4>
    </div>
    <div class="product-video-preview" id="productVideoPreview" style="display:none;margin-top:8px;"></div>
    <span class="error_video text-danger"></span>
</div>
<script>
(function () {
    function renderVideoPreview(src) {
        var box = document.getElementById('productVideoPreview');
        if (!box || !src) return;
        box.style.display = 'block';
        box.innerHTML =
            '<div class="product-video-preview-inner">' +
                '<video src="' + src + '" controls playsinline preload="metadata"></video>' +
                '<button type="button" class="product-video-remove" id="productVideoRemoveBtn" title="Remove video">&times;</button>' +
            '</div>';
        var rm = document.getElementById('productVideoRemoveBtn');
        if (rm) {
            rm.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                var input = document.getElementById('product_video');
                var flag = document.getElementById('remove_video');
                if (input) input.value = '';
                if (flag) flag.value = '1';
                box.style.display = 'none';
                box.innerHTML = '';
            });
        }
    }

    window.ProductVideoMedia = {
        renderServerVideo: function (url) {
            var flag = document.getElementById('remove_video');
            if (flag) flag.value = '0';
            if (url) renderVideoPreview(url);
        },
        clear: function () {
            var input = document.getElementById('product_video');
            var flag = document.getElementById('remove_video');
            var box = document.getElementById('productVideoPreview');
            if (input) input.value = '';
            if (flag) flag.value = '0';
            if (box) { box.style.display = 'none'; box.innerHTML = ''; }
        }
    };

    document.addEventListener('DOMContentLoaded', function () {
        var drop = document.getElementById('productVideoDrop');
        var input = document.getElementById('product_video');
        if (!drop || !input) return;

        function openPicker() { input.click(); }
        drop.addEventListener('click', openPicker);
        drop.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); openPicker(); }
        });

        input.addEventListener('change', function () {
            var file = input.files && input.files[0];
            var flag = document.getElementById('remove_video');
            if (!file) return;
            if (flag) flag.value = '0';
            var url = URL.createObjectURL(file);
            renderVideoPreview(url);
        });
    });
})();
</script>
