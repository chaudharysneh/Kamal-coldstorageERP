<script>
(function () {
    var input = document.getElementById('product_video');
    var preview = document.getElementById('productVideoPreview');
    var removeInput = document.getElementById('remove_video');
    if (!input || !preview) return;

    var objectUrl = null;

    function clearObjectUrl() {
        if (objectUrl) {
            URL.revokeObjectURL(objectUrl);
            objectUrl = null;
        }
    }

    function renderPreview(src, isExisting) {
        clearObjectUrl();
        preview.innerHTML = '';
        if (!src) return;
        var video = document.createElement('video');
        video.src = src;
        video.controls = true;
        video.playsInline = true;
        video.preload = 'metadata';
        preview.appendChild(video);
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'btn btn-sm btn-outline-danger btn-remove-video';
        btn.innerHTML = '<i class="fa-solid fa-trash"></i> Remove video';
        btn.addEventListener('click', function () {
            input.value = '';
            clearObjectUrl();
            preview.innerHTML = '';
            if (removeInput) removeInput.value = '1';
            $('.error_video').text('');
        });
        preview.appendChild(btn);
        if (removeInput && !isExisting) removeInput.value = '0';
    }

    input.addEventListener('change', function () {
        $('.error_video').text('');
        var file = input.files && input.files[0];
        if (!file) {
            renderPreview(null);
            return;
        }
        if (file.size > 100 * 1024 * 1024) {
            $('.error_video').text('Video must be 100MB or smaller.');
            input.value = '';
            renderPreview(null);
            return;
        }
        if (removeInput) removeInput.value = '0';
        objectUrl = URL.createObjectURL(file);
        renderPreview(objectUrl, false);
    });

    window.ProductVideoUpload = {
        setExisting: function (url) {
            if (removeInput) removeInput.value = '0';
            input.value = '';
            renderPreview(url || null, true);
        },
        clear: function () {
            input.value = '';
            if (removeInput) removeInput.value = '0';
            renderPreview(null);
        }
    };
})();
</script>
