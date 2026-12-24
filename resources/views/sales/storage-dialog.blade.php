<style>
    a.storage-launch {
        display:inline-flex; align-items:center; gap:7px; padding:8px 13px; min-height:36px;
        background:#1b2850; color:#fff!important; border-radius:8px; white-space:nowrap;
        font-size:13px; line-height:1.4; font-weight:600; text-decoration:none!important;
    }
    a.storage-launch i {color:#ffab53}
    a.storage-launch:hover {background:#304574}
    #storageDialog {
        width:min(960px,96vw); max-width:none; padding:0; border:0; margin:auto;
        background:#f7f8fb; border-radius:14px; box-shadow:0 18px 70px #10193640;
        max-height:94vh; max-height:94dvh; overflow:hidden;
    }
    #storageDialog::backdrop {background:rgba(16,25,54,.47)}
    #storageDialog .storage-bar {display:flex;align-items:center;gap:10px;padding:12px 18px;background:#1b2850;color:white;font-weight:600;font-size:16px}
    #storageDialog .storage-bar i {color:#ffab53;font-size:20px}
    #storageDialog button {margin-left:auto;background:#ffffff1c;border:0;color:white;border-radius:7px;width:34px;height:34px;font-size:24px;line-height:1}
    #storageDialog iframe {display:block;width:100%;height:70vh;height:min(680px,78dvh);border:0}
    body:has(#storageDialog[open]) {overflow:hidden}
    @media(max-width:600px){#storageDialog iframe{height:calc(92dvh - 58px)}}
</style>
<dialog id="storageDialog" aria-labelledby="storageDialogTitle" data-reader="{{ route('storage.reader', [], false) }}">
    <div class="storage-bar">
        <i class="fas fa-qrcode" aria-hidden="true"></i>
        <span id="storageDialogTitle">Scan QR / Outward</span>
        <button type="button" aria-label="Close scanner">&times;</button>
    </div>
    <iframe title="Storage scan, stock and outward history" allow="camera 'self'; autoplay 'self'"></iframe>
</dialog>
<script>
(() => {
    const dialog = document.getElementById('storageDialog');
    const frame = dialog.querySelector('iframe');
    const open = url => {
        dialog.querySelector('#storageDialogTitle').textContent = url.endsWith('#print')
            ? 'Print QR labels' : url.endsWith('#history') ? 'Storage history' : 'Scan QR / Outward';
        frame.src = url;
        dialog.showModal();
    };
    window.openStorageLabelPrint = orderId => {
        open('/storage-orders/' + encodeURIComponent(orderId) + '#print');
    };
    document.addEventListener('click', event => {
        const link = event.target.closest('[data-storage-open]');
        if (!link || event.ctrlKey || event.metaKey || event.shiftKey) return;
        event.preventDefault();
        open(link.classList.contains('storage-launch') ? dialog.dataset.reader : link.href);
    });
    dialog.querySelector('button').onclick = () => dialog.close();
    dialog.addEventListener('close', () => frame.src = 'about:blank');
    window.addEventListener('message', e => {
        if (e.origin !== location.origin || e.source !== frame.contentWindow) return;
        if (e.data === 'storage-outward-saved') window.dispatchEvent(new Event(e.data));
    });
    const url = new URL(location.href);
    if (url.searchParams.get('storage') === 'scan') {
        url.searchParams.delete('storage');
        history.replaceState(history.state, '', url);
        open(dialog.dataset.reader);
    }
})();
</script>
