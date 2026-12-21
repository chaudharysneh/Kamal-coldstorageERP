<div class="modal fade" id="productImageDimensionsModal" tabindex="-1" aria-labelledby="productImageDimensionsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="productImageDimensionsModalLabel">
                    <i class="fa-solid fa-ruler-combined me-1"></i> Add Dimensions &amp; Logo to Image
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="color: #fff; font-size: 18px; line-height: 1; display: flex; align-items: center; justify-content: center; opacity: 1;">&times;</button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-lg-7 d-flex align-items-center justify-content-center bg-light rounded p-2" style="min-height: 420px;">
                        <canvas id="dimEditorCanvas" style="max-width: 100%; max-height: 520px; border-radius: 6px; box-shadow: 0 2px 12px rgba(0,0,0,0.12);"></canvas>
                    </div>
                    <div class="col-lg-5" style="max-height: 540px; overflow-y: auto;">
                        <div class="card mb-2">
                            <div class="card-body p-2">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <div class="form-check form-switch mb-0">
                                        <input class="form-check-input" type="checkbox" id="dimShowLogo" checked>
                                        <label class="form-check-label fw-bold" for="dimShowLogo">Show Logo</label>
                                    </div>
                                    <select id="dimLogoPosition" class="form-select form-select-sm" style="width: auto;">
                                        <option value="top-left" selected>Top Left</option>
                                        <option value="top-right">Top Right</option>
                                        <option value="bottom-left">Bottom Left</option>
                                        <option value="bottom-right">Bottom Right</option>
                                    </select>
                                </div>
                                <div class="row g-2 align-items-center">
                                    <div class="col-6">
                                        <label class="form-label mb-0" style="font-size: 11px;">Logo Size</label>
                                        <input type="range" class="form-range" id="dimLogoSize" min="8" max="35" value="18">
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label mb-0" style="font-size: 11px;">Custom Logo (optional)</label>
                                        <input type="file" class="form-control form-control-sm" id="dimCustomLogo" accept="image/*">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="card mb-2">
                            <div class="card-body p-2">
                                <label class="form-label fw-bold mb-1" style="font-size: 12px;">Arrow &amp; Text Style</label>
                                <div class="d-flex gap-2 align-items-center">
                                    <select id="dimTheme" class="form-select form-select-sm">
                                        <option value="dark" selected>Dark (for Light Background)</option>
                                        <option value="light">Light / White (for Dark Background)</option>
                                    </select>
                                    <input type="range" class="form-range" id="dimFontScale" min="60" max="150" value="100" title="Text Size" style="width: 110px;">
                                </div>
                            </div>
                        </div>

                        <div class="card mb-2">
                            <div class="card-body p-2">
                                <div class="form-check form-switch mb-1">
                                    <input class="form-check-input" type="checkbox" id="dimEnableWidth" checked>
                                    <label class="form-check-label fw-bold" for="dimEnableWidth" style="font-size: 12px;">Width (Horizontal)</label>
                                </div>
                                <div class="row g-2 align-items-center">
                                    <div class="col-5">
                                        <input type="text" class="form-control form-control-sm" id="dimWidthText" placeholder="e.g. 2.2 Inches" value="2.2 Inches">
                                    </div>
                                    <div class="col-3">
                                        <select id="dimWidthPos" class="form-select form-select-sm">
                                            <option value="top" selected>Top</option>
                                            <option value="bottom">Bottom</option>
                                        </select>
                                    </div>
                                    <div class="col-4">
                                        <input type="range" class="form-range" id="dimWidthOffset" min="5" max="45" value="14" title="Position">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="card mb-2">
                            <div class="card-body p-2">
                                <div class="form-check form-switch mb-1">
                                    <input class="form-check-input" type="checkbox" id="dimEnableHeight" checked>
                                    <label class="form-check-label fw-bold" for="dimEnableHeight" style="font-size: 12px;">Height (Vertical)</label>
                                </div>
                                <div class="row g-2 align-items-center">
                                    <div class="col-5">
                                        <input type="text" class="form-control form-control-sm" id="dimHeightText" placeholder="e.g. 2.4 Inches" value="2.4 Inches">
                                    </div>
                                    <div class="col-3">
                                        <select id="dimHeightPos" class="form-select form-select-sm">
                                            <option value="right" selected>Right</option>
                                            <option value="left">Left</option>
                                        </select>
                                    </div>
                                    <div class="col-4">
                                        <input type="range" class="form-range" id="dimHeightOffset" min="5" max="45" value="16" title="Position">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="card mb-2">
                            <div class="card-body p-2">
                                <div class="form-check form-switch mb-1">
                                    <input class="form-check-input" type="checkbox" id="dimEnableLength">
                                    <label class="form-check-label fw-bold" for="dimEnableLength" style="font-size: 12px;">Length (Vertical / Extra)</label>
                                </div>
                                <div class="row g-2 align-items-center">
                                    <div class="col-5">
                                        <input type="text" class="form-control form-control-sm" id="dimLengthText" placeholder="e.g. 15 इंच" value="15 इंच">
                                    </div>
                                    <div class="col-3">
                                        <select id="dimLengthPos" class="form-select form-select-sm">
                                            <option value="right" selected>Right</option>
                                            <option value="left">Left</option>
                                        </select>
                                    </div>
                                    <div class="col-4">
                                        <input type="range" class="form-range" id="dimLengthOffset" min="5" max="45" value="26" title="Position">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary btn-sm" id="dimApplyBtn">
                    <i class="fa-solid fa-check me-1"></i> Apply to This Image
                </button>
            </div>
        </div>
    </div>
</div>
