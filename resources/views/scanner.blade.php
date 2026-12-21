<!DOCTYPE html>
<html>
<head>
    <title>Scan Device</title>

    <meta name="csrf-token" content="{{ csrf_token() }}">

    <script src="https://unpkg.com/html5-qrcode"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <style>
        body { text-align: center; font-family: Arial; }
        #reader { width: 300px; margin: auto; }
    </style>
</head>

<body>

<h3>Scan QR to Connect</h3>

<div id="reader"></div>
<button type="button" id="scannerFlipBtn" style="margin-top:12px;padding:8px 14px;">Flip Camera</button>

<script>
let html5QrCode;
let scannerFacingMode = 'environment';
let scannerFlipBusy = false;

// 🔊 SOUND
function playSound() {
    let audio = new Audio('https://actions.google.com/sounds/v1/cartoon/clang_and_wobble.ogg');
    audio.play();
}

// SCAN SUCCESS
function onScanSuccess(decodedText) {

    playSound();

    $.post('/api/connect-device', {
        code: decodedText,
        device_name: 'Mobile Scanner'
    }, function() {
        alert("Connected ✅");
    });

    html5QrCode.stop();
}

function stopScanner() {
    if (!html5QrCode) return Promise.resolve();
    const instance = html5QrCode;
    html5QrCode = null;
    return instance.stop().catch(function() {});
}

// START SCANNER
function startScanner(cameraConfig) {
    html5QrCode = new Html5Qrcode("reader");
    return html5QrCode.start(
        cameraConfig || { facingMode: scannerFacingMode },
        { fps: 10, qrbox: 250 },
        onScanSuccess
    );
}

document.getElementById('scannerFlipBtn').addEventListener('click', function() {
    if (scannerFlipBusy) return;
    scannerFlipBusy = true;
    scannerFacingMode = scannerFacingMode === 'environment' ? 'user' : 'environment';
    stopScanner().then(function() {
        return startScanner({ facingMode: { ideal: scannerFacingMode } });
    }).finally(function() {
        scannerFlipBusy = false;
    });
});

startScanner();
</script>

</body>
</html>