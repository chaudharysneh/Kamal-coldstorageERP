/**
 * Preferred camera for this browser/device.
 * Saved in localStorage so POS barcode, product scan, and face scan reuse the same webcam.
 * Also exposes mobile/back/flip helpers used by all camera UIs.
 */
(function (window) {
    'use strict';

    var STORAGE_KEY = 'erpPreferredCameraId';
    var LEGACY_KEYS = ['posScannerCameraId', 'plScannerCameraId'];

    function safeGet(key) {
        try {
            return localStorage.getItem(key) || '';
        } catch (e) {
            return '';
        }
    }

    function safeSet(key, value) {
        try {
            if (value) localStorage.setItem(key, value);
            else localStorage.removeItem(key);
        } catch (e) {}
    }

    function getId() {
        var id = safeGet(STORAGE_KEY);
        if (id) return id;
        for (var i = 0; i < LEGACY_KEYS.length; i++) {
            id = safeGet(LEGACY_KEYS[i]);
            if (id) {
                safeSet(STORAGE_KEY, id);
                return id;
            }
        }
        return '';
    }

    function setId(id, opts) {
        opts = opts || {};
        id = String(id || '').trim();
        if (!id) {
            if (opts.clear) {
                safeSet(STORAGE_KEY, '');
                LEGACY_KEYS.forEach(function (k) { safeSet(k, ''); });
            }
            return;
        }
        if (!opts.force && getId()) {
            return;
        }
        safeSet(STORAGE_KEY, id);
        LEGACY_KEYS.forEach(function (k) { safeSet(k, id); });
    }

    function rememberIfEmpty(id) {
        if (!getId() && id) setId(id, { force: true });
    }

    function isMobile() {
        var ua = navigator.userAgent || navigator.vendor || '';
        if (/Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(ua)) {
            return true;
        }
        try {
            return (navigator.maxTouchPoints > 1) && Math.min(screen.width, screen.height) < 900;
        } catch (e) {
            return false;
        }
    }

    function deviceIdOf(device) {
        if (!device) return '';
        return String(device.id || device.deviceId || '').trim();
    }

    function labelOf(device) {
        return String((device && (device.label || device.name)) || '').toLowerCase();
    }

    function isBackLabel(label) {
        return /back|rear|environment|world|wide|trás|atras|arrière/.test(String(label || '').toLowerCase());
    }

    function isFrontLabel(label) {
        return /front|user|face|selfie|facial|frontal/.test(String(label || '').toLowerCase());
    }

    function scoreLabel(label, index) {
        var l = String(label || '').toLowerCase();
        var score = 0;
        // Prefer external USB webcams over laptop built-in
        if (/usb|external|logitech|webcam|hd\s*pro|c920|c270|life\s*cam|microsoft\s*life/.test(l)) score += 120;
        if (/back|rear|environment|world|wide/.test(l)) score += 40;
        if (/integrated|built[\s-]?in|internal|facetime|laptop|pc\s*camera|iris|realtek/.test(l)) score -= 100;
        if (/front|user|face|selfie/.test(l)) score -= 40;
        if (!l) score += index;
        return score;
    }

    function pickBackId(devices) {
        if (!devices || !devices.length) return null;
        var i;
        for (i = 0; i < devices.length; i++) {
            if (isBackLabel(labelOf(devices[i]))) return deviceIdOf(devices[i]);
        }
        // Many phones list rear camera last before labels resolve
        if (isMobile() && devices.length > 1) {
            return deviceIdOf(devices[devices.length - 1]);
        }
        return deviceIdOf(devices[0]);
    }

    function pickFrontId(devices) {
        if (!devices || !devices.length) return null;
        var i;
        for (i = 0; i < devices.length; i++) {
            if (isFrontLabel(labelOf(devices[i]))) return deviceIdOf(devices[i]);
        }
        return deviceIdOf(devices[0]);
    }

    function resolveId(devices) {
        if (!devices || !devices.length) return null;
        var preferred = getId();
        if (preferred) {
            for (var i = 0; i < devices.length; i++) {
                var did = deviceIdOf(devices[i]);
                if (did === preferred) return preferred;
            }
        }
        var ranked = devices.map(function (device, index) {
            return {
                id: deviceIdOf(device),
                score: scoreLabel(device.label, index)
            };
        }).filter(function (d) { return !!d.id; });
        ranked.sort(function (a, b) { return b.score - a.score; });
        return ranked.length ? ranked[0].id : null;
    }

    /**
     * Camera for barcode / product capture:
     * - Mobile: always prefer back camera (ignore saved laptop webcam id)
     * - Desktop: prefer saved / external webcam
     * - Face scan: pass { preferFront: true }
     */
    function resolveScanId(devices, opts) {
        opts = opts || {};
        if (!devices || !devices.length) return null;
        if (opts.preferFront) {
            return pickFrontId(devices) || resolveId(devices);
        }
        if (isMobile()) {
            return pickBackId(devices);
        }
        return resolveId(devices) || pickBackId(devices);
    }

    function nextCameraId(devices, currentId) {
        if (!devices || devices.length < 2) return null;
        var ids = devices.map(deviceIdOf).filter(Boolean);
        if (!ids.length) return null;
        var idx = ids.indexOf(String(currentId || ''));
        if (idx < 0) return ids[0];
        return ids[(idx + 1) % ids.length];
    }

    function flipFacingMode(current) {
        return current === 'user' ? 'environment' : 'user';
    }

    function currentDeviceIdFromStream(mediaStream) {
        try {
            var track = mediaStream && mediaStream.getVideoTracks && mediaStream.getVideoTracks()[0];
            var settings = track && track.getSettings ? track.getSettings() : {};
            return settings.deviceId || '';
        } catch (e) {
            return '';
        }
    }

    function listCameras() {
        if (window.Html5Qrcode && typeof Html5Qrcode.getCameras === 'function') {
            return Html5Qrcode.getCameras().then(function (cams) {
                return (cams || []).map(function (c) {
                    return { id: c.id, label: c.label || ('Camera ' + String(c.id).slice(-4)) };
                });
            });
        }
        if (!navigator.mediaDevices || !navigator.mediaDevices.enumerateDevices) {
            return Promise.resolve([]);
        }
        return navigator.mediaDevices.enumerateDevices().then(function (devices) {
            return (devices || [])
                .filter(function (d) { return d.kind === 'videoinput'; })
                .map(function (d, i) {
                    return {
                        id: d.deviceId,
                        label: d.label || ('Camera ' + (i + 1))
                    };
                });
        });
    }

    /** Ensure labels are available (needs a prior permission grant). */
    function ensurePermissionThenList() {
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            return listCameras();
        }
        return navigator.mediaDevices.getUserMedia({ video: true, audio: false })
            .then(function (stream) {
                try {
                    stream.getTracks().forEach(function (t) { t.stop(); });
                } catch (e) {}
                return listCameras();
            })
            .catch(function () {
                return listCameras();
            });
    }

    /**
     * getUserMedia video constraints.
     * opts.preferFront — face scan
     * opts.forceFacing — always use facingMode (ignore saved device id); good for mobile flip
     * opts.facingMode — 'user' | 'environment'
     */
    function videoConstraints(extra) {
        extra = extra || {};
        var forceFacing = !!extra.forceFacing || (isMobile() && !extra.preferFront && !extra.deviceId);
        var facing = extra.facingMode || (extra.preferFront ? 'user' : 'environment');
        var id = forceFacing ? '' : getId();
        var base = {
            width: extra.width || { ideal: 1280 },
            height: extra.height || { ideal: 720 }
        };
        if (id && !forceFacing) {
            base.deviceId = { exact: id };
        } else {
            base.facingMode = facing;
        }
        return base;
    }

    function fillSelect(selectEl, cameras, selectedId) {
        if (!selectEl) return;
        var $sel = window.jQuery ? window.jQuery(selectEl) : null;
        var html = '<option value="">Auto (prefer external webcam)</option>';
        (cameras || []).forEach(function (cam, i) {
            var label = cam.label || ('Camera ' + (i + 1));
            html += '<option value="' + String(cam.id).replace(/"/g, '&quot;') + '">' +
                String(label).replace(/</g, '&lt;') + '</option>';
        });
        if ($sel && $sel.length) {
            $sel.html(html);
            $sel.val(selectedId || getId() || '');
        } else {
            selectEl.innerHTML = html;
            selectEl.value = selectedId || getId() || '';
        }
    }

    window.PreferredCamera = {
        STORAGE_KEY: STORAGE_KEY,
        getId: getId,
        setId: setId,
        rememberIfEmpty: rememberIfEmpty,
        resolveId: resolveId,
        resolveScanId: resolveScanId,
        pickBackId: pickBackId,
        pickFrontId: pickFrontId,
        nextCameraId: nextCameraId,
        flipFacingMode: flipFacingMode,
        deviceIdOf: deviceIdOf,
        currentDeviceIdFromStream: currentDeviceIdFromStream,
        isMobile: isMobile,
        isBackLabel: isBackLabel,
        isFrontLabel: isFrontLabel,
        listCameras: listCameras,
        ensurePermissionThenList: ensurePermissionThenList,
        videoConstraints: videoConstraints,
        fillSelect: fillSelect,
        scoreLabel: scoreLabel
    };
})(window);
