<!-- Face Scan Modal -->
<div class="modal fade" id="faceScanModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Scan Face</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" onclick="stopFaceScan()">x</button>
            </div>
            <div class="modal-body text-center" style="position: relative;">
                <div id="faceScanStatus" class="mb-2 text-warning">Loading face detection models...</div>
                <div class="d-flex align-items-center justify-content-center gap-2 mb-2 flex-wrap">
                    <label class="small text-muted mb-0" for="faceScanCameraSelect">Camera</label>
                    <select id="faceScanCameraSelect" class="form-select form-select-sm" style="max-width: 320px;">
                        <option value="">Loading cameras…</option>
                    </select>
                    <button type="button" class="btn btn-outline-secondary btn-sm" id="faceScanFlipBtn" title="Flip camera">
                        <i class="fas fa-sync-alt me-1"></i> Flip Camera
                    </button>
                </div>
                <div style="position: relative; display: inline-block; max-width: 100%; width: 100%;">
                    <video id="faceVideo" autoplay muted playsinline style="width: 100%; max-width: 400px; border-radius: 8px; background: #000;"></video>
                    <canvas id="faceCanvas" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%;"></canvas>
                </div>
                <small class="text-muted d-block mt-2">Front camera by default — use Flip Camera or the dropdown to switch.</small>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" onclick="stopFaceScan()">Cancel</button>
            </div>
        </div>
    </div>
</div>

@push('js')
<script src="https://cdn.jsdelivr.net/npm/@vladmandic/face-api/dist/face-api.min.js"></script>
<script>
    let faceStream = null;
    let faceDetectionInterval = null;
    let faceCountdownInterval = null;
    let faceScanPlayHandler = null;
    let modelsLoaded = false;
    let faceScanBusy = false;
    let faceCameraList = [];
    let faceCameraIndex = 0;
    let faceFacingMode = 'user';
    let faceFlipBusy = false;

    async function loadModels() {
        if (modelsLoaded) return true;
        const MODEL_URL = 'https://cdn.jsdelivr.net/npm/@vladmandic/face-api/model/';
        try {
            await faceapi.nets.ssdMobilenetv1.loadFromUri(MODEL_URL);
            await faceapi.nets.faceLandmark68Net.loadFromUri(MODEL_URL);
            await faceapi.nets.faceRecognitionNet.loadFromUri(MODEL_URL);
            modelsLoaded = true;
            return true;
        } catch (e) {
            console.error("Failed to load face models", e);
            $('#faceScanStatus').text('Failed to load models. Try again.');
            return false;
        }
    }

    function clearFaceTimers() {
        if (faceDetectionInterval) {
            clearInterval(faceDetectionInterval);
            faceDetectionInterval = null;
        }
        if (faceCountdownInterval) {
            clearInterval(faceCountdownInterval);
            faceCountdownInterval = null;
        }
    }

    function stopFaceTracksOnly() {
        if (faceStream) {
            faceStream.getTracks().forEach(track => track.stop());
            faceStream = null;
        }
        const video = document.getElementById('faceVideo');
        if (video) {
            if (faceScanPlayHandler) {
                video.removeEventListener('play', faceScanPlayHandler);
                faceScanPlayHandler = null;
            }
            video.srcObject = null;
        }
        const canvas = document.getElementById('faceCanvas');
        if (canvas) {
            const ctx = canvas.getContext('2d');
            ctx.clearRect(0, 0, canvas.width, canvas.height);
        }
    }

    function stopFaceScan() {
        clearFaceTimers();
        stopFaceTracksOnly();
        faceScanBusy = false;
    }

    async function listFaceCameras() {
        if (window.PreferredCamera && typeof PreferredCamera.ensurePermissionThenList === 'function') {
            return PreferredCamera.ensurePermissionThenList();
        }
        if (!navigator.mediaDevices || !navigator.mediaDevices.enumerateDevices) {
            return [];
        }
        try {
            const warm = await navigator.mediaDevices.getUserMedia({ video: true, audio: false });
            warm.getTracks().forEach(t => t.stop());
        } catch (e) {}
        const devices = await navigator.mediaDevices.enumerateDevices();
        return (devices || [])
            .filter(d => d.kind === 'videoinput')
            .map((d, i) => ({ id: d.deviceId, label: d.label || ('Camera ' + (i + 1)) }));
    }

    async function fillFaceCameraSelect() {
        const $sel = $('#faceScanCameraSelect');
        if (!$sel.length) return [];
        $sel.prop('disabled', true);
        try {
            const cameras = await listFaceCameras();
            if (window.PreferredCamera) {
                PreferredCamera.fillSelect($sel[0], cameras);
            } else {
                let html = '<option value="">Auto</option>';
                cameras.forEach(function(cam, i) {
                    html += '<option value="' + cam.id + '">' + (cam.label || ('Camera ' + (i + 1))) + '</option>';
                });
                $sel.html(html);
            }
            $sel.prop('disabled', false);
            return cameras;
        } catch (e) {
            $sel.html('<option value="">Could not list cameras</option>').prop('disabled', false);
            return [];
        }
    }

    function selectedFaceCameraId() {
        return String($('#faceScanCameraSelect').val() || '').trim();
    }

    function saveFaceCameraChoice(deviceId) {
        if (!deviceId) return;
        if (window.PreferredCamera) {
            PreferredCamera.setId(deviceId, { force: true });
        } else {
            try { localStorage.setItem('erpPreferredCameraId', deviceId); } catch (e) {}
        }
    }

    async function openFaceCameraStream(deviceId, facingOverride) {
        const facing = facingOverride || faceFacingMode || 'user';
        const attempts = [];
        if (deviceId) {
            attempts.push({ video: { deviceId: { exact: deviceId }, width: { ideal: 640 }, height: { ideal: 480 } }, audio: false });
            attempts.push({ video: { deviceId: { ideal: deviceId }, width: { ideal: 640 }, height: { ideal: 480 } }, audio: false });
        }
        attempts.push({ video: { facingMode: facing, width: { ideal: 640 }, height: { ideal: 480 } }, audio: false });
        if (facing !== 'user') {
            attempts.push({ video: { facingMode: 'user', width: { ideal: 640 }, height: { ideal: 480 } }, audio: false });
        }
        attempts.push({ video: true, audio: false });

        let lastError = null;
        for (let i = 0; i < attempts.length; i++) {
            try {
                return await navigator.mediaDevices.getUserMedia(attempts[i]);
            } catch (e) {
                lastError = e;
            }
        }
        throw lastError || new Error('Unable to open camera');
    }

    function beginFaceDetectionLoop(video) {
        clearFaceTimers();
        const canvas = document.getElementById('faceCanvas');
        const statusEl = $('#faceScanStatus');
        statusEl.removeClass('text-danger text-success').addClass('text-warning').text('Please look at the camera...');

        setTimeout(() => {
            if (!$('#faceScanModal').hasClass('show')) return;
            const displaySize = { width: video.offsetWidth, height: video.offsetHeight };
            faceapi.matchDimensions(canvas, displaySize);

            let countdown = 5;
            faceCountdownInterval = setInterval(() => {
                if (!$('#faceScanModal').hasClass('show')) {
                    clearFaceTimers();
                    return;
                }
                statusEl.text('Please position your face. Scanning in ' + countdown + '...');
                countdown--;
                if (countdown < 0) {
                    clearInterval(faceCountdownInterval);
                    faceCountdownInterval = null;
                    statusEl.text('Scanning now... Please hold still.');

                    faceDetectionInterval = setInterval(async () => {
                        if (!$('#faceScanModal').hasClass('show') || !video.srcObject) return;
                        try {
                            const detections = await faceapi.detectSingleFace(video).withFaceLandmarks().withFaceDescriptor();
                            if (!detections) return;

                            const resizedDetections = faceapi.resizeResults(detections, displaySize);
                            canvas.getContext('2d').clearRect(0, 0, canvas.width, canvas.height);
                            faceapi.draw.drawDetections(canvas, resizedDetections);

                            const captureCanvas = document.createElement('canvas');
                            captureCanvas.width = video.videoWidth;
                            captureCanvas.height = video.videoHeight;
                            captureCanvas.getContext('2d').drawImage(video, 0, 0);
                            const faceDataUrl = captureCanvas.toDataURL('image/jpeg');

                            stopFaceScan();
                            $('#faceScanModal').modal('hide');

                            Swal.fire({
                                title: "Face Captured",
                                text: "Processing...",
                                icon: "info",
                                allowOutsideClick: false,
                                didOpen: () => { Swal.showLoading(); }
                            });

                            const embeddingArray = Array.from(detections.descriptor);
                            if (typeof window.onFaceCaptured === 'function') {
                                window.onFaceCaptured(embeddingArray, faceDataUrl);
                            }
                        } catch (err) {
                            console.warn('Face detect', err);
                        }
                    }, 500);
                }
            }, 1000);
        }, 400);
    }

    async function startFaceScan(opts) {
        opts = opts || {};
        const video = document.getElementById('faceVideo');
        if (!video) return;

        clearFaceTimers();
        stopFaceTracksOnly();
        faceScanBusy = true;
        $('#faceScanStatus').removeClass('text-danger text-success').addClass('text-warning').text('Starting camera...');

        try {
            if (!opts.skipList) {
                faceCameraList = await fillFaceCameraSelect();
            }
            let deviceId = opts.deviceId || selectedFaceCameraId();
            // Face scan defaults to front camera; saved preferred is only used when user picks it.
            if (!deviceId && !opts.forceFacing && window.PreferredCamera && !PreferredCamera.isMobile()) {
                deviceId = PreferredCamera.getId() || '';
                if (deviceId) $('#faceScanCameraSelect').val(deviceId);
            }
            if (!deviceId && faceCameraList && faceCameraList.length && window.PreferredCamera && PreferredCamera.pickFrontId) {
                deviceId = PreferredCamera.pickFrontId(faceCameraList) || '';
                if (deviceId && $('#faceScanCameraSelect option[value="' + deviceId + '"]').length) {
                    $('#faceScanCameraSelect').val(deviceId);
                }
            }
            faceCameraIndex = Math.max(0, (faceCameraList || []).findIndex(function(d) {
                return (d.id || d.deviceId) === deviceId;
            }));

            faceStream = await openFaceCameraStream(opts.forceFacing ? '' : deviceId, opts.facingMode);
            try {
                const track = faceStream.getVideoTracks && faceStream.getVideoTracks()[0];
                const settings = track && track.getSettings ? track.getSettings() : {};
                if (settings.deviceId) {
                    saveFaceCameraChoice(settings.deviceId);
                    if ($('#faceScanCameraSelect option[value="' + settings.deviceId + '"]').length) {
                        $('#faceScanCameraSelect').val(settings.deviceId);
                    }
                }
            } catch (e) {}

            video.srcObject = faceStream;
            faceScanPlayHandler = function() {
                beginFaceDetectionLoop(video);
            };
            video.addEventListener('play', faceScanPlayHandler);
            await video.play().catch(function() {});
            if (video.readyState >= 2) {
                beginFaceDetectionLoop(video);
            }
        } catch (err) {
            $('#faceScanStatus').removeClass('text-warning').addClass('text-danger').text('Camera access denied or unavailable. Try another camera.');
            console.error(err);
            faceScanBusy = false;
        }
    }

    $(document).ready(function() {
        $('#faceScanModal').on('hidden.bs.modal', function () {
            stopFaceScan();
        });

        $(document).on('change', '#faceScanCameraSelect', function() {
            const cameraId = $(this).val() || '';
            if (cameraId) saveFaceCameraChoice(cameraId);
            else if (window.PreferredCamera) PreferredCamera.setId('', { clear: true });
            if ($('#faceScanModal').hasClass('show')) {
                startFaceScan({ skipList: true, deviceId: cameraId });
            }
        });

        $(document).on('click', '#faceScanFlipBtn', async function(e) {
            e.preventDefault();
            if (faceFlipBusy || !$('#faceScanModal').hasClass('show')) return;
            faceFlipBusy = true;
            const $btn = $(this);
            $btn.prop('disabled', true);
            try {
                if (!faceCameraList.length) {
                    faceCameraList = await listFaceCameras();
                }
                if (faceCameraList.length >= 2) {
                    faceCameraIndex = (faceCameraIndex + 1) % faceCameraList.length;
                    const next = faceCameraList[faceCameraIndex];
                    const nextId = next && (next.id || next.deviceId);
                    if (nextId) {
                        saveFaceCameraChoice(nextId);
                        $('#faceScanCameraSelect').val(nextId);
                        await startFaceScan({ skipList: true, deviceId: nextId });
                        return;
                    }
                }
                faceFacingMode = faceFacingMode === 'user' ? 'environment' : 'user';
                await startFaceScan({ skipList: true, forceFacing: true, facingMode: faceFacingMode });
            } finally {
                faceFlipBusy = false;
                $btn.prop('disabled', false);
            }
        });

        $(document).on('click', '.btn-open-face-scan', async function() {
            window.faceScanTarget = $(this).data('target') || 'pos_match';
            faceFacingMode = 'user';
            $('#faceScanModal').modal('show');
            $('#faceScanStatus').removeClass('text-success text-danger').addClass('text-warning').text('Loading face detection models...');
            if (await loadModels()) {
                startFaceScan();
            }
        });
    });
</script>
@endpush
